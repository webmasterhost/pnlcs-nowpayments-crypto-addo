<?php
use App\Events\InvoicePaid;
use App\Models\AddonSetting;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

$getNpCfg = fn(string $k, string $d = ""): string => (string) (AddonSetting::where("addon", "nowpaymentscryptoaddon")->where("setting", $k)->value("value") ?? $d);

Route::middleware(["web", "auth"])->post("/addons/nowpayments/capture/{invoice}", function (Request $request, Invoice $invoice) use ($getNpCfg) {
    $clientId = (int) (session("impersonate_client_id") ?: Auth::user()?->client_id ?: Client::where("email", Auth::user()?->email)->value("id"));
    abort_unless((int) $invoice->client_id === $clientId, 403);
    $apiKey = trim($getNpCfg("api_key"));
    if ($apiKey === "") return back()->with("error", "NOWPayments API Key no configurada.");
    $sub = $getNpCfg("sandbox_mode", "0") === "1" ? "api-sandbox" : "api";
    $payload = [
        "price_amount" => round((float) $invoice->amountDue(), 2),
        "price_currency" => strtolower((string) ($invoice->billing_currency ?: $invoice->source_currency ?: "usd")),
        "order_id" => "{$invoice->id}-" . time(),
        "order_description" => "Factura #" . ($invoice->invoice_num ?? $invoice->id),
        "ipn_callback_url" => url("/addons/nowpayments/webhook"),
        "success_url" => url("/client/invoices/{$invoice->id}?payment=success"),
        "cancel_url" => url("/client/invoices/{$invoice->id}?payment=cancelled"),
    ];
    if (trim($getNpCfg("pay_currency")) !== "") $payload["pay_currency"] = strtolower(trim($getNpCfg("pay_currency")));
    $res = Http::withHeaders(["x-api-key" => $apiKey, "Content-Type" => "application/json"])->post("https://{$sub}.nowpayments.io/v1/invoice", $payload);
    if (!$res->successful() || empty($res->json("invoice_url"))) return back()->with("error", "Error NOWPayments: " . ($res->json("message") ?? "HTTP " . $res->status()));
    return redirect()->away($res->json("invoice_url"));
})->name("addons.nowpayments.capture");

Route::post("/addons/nowpayments/webhook", function (Request $request) use ($getNpCfg) {
    $data = $request->all();
    $ipnSecret = trim($getNpCfg("ipn_secret"));
    $sig = (string) $request->header("x-nowpayments-sig", "");
    if ($ipnSecret !== "" && $sig !== "") {
        $sortFn = function (array &$a) use (&$sortFn) { ksort($a); foreach ($a as &$v) { if (is_array($v)) $sortFn($v); } };
        $sorted = $data; $sortFn($sorted);
        $expected = hash_hmac("sha512", json_encode($sorted, JSON_UNESCAPED_SLASHES), $ipnSecret);
        if (!hash_equals($expected, $sig)) return response("Invalid signature", 401);
    }
    $status = strtolower((string) ($data["payment_status"] ?? ""));
    if (!in_array($status, ["finished", "confirmed"], true)) return response("Ignored: {$status}", 200);
    $orderId = (string) ($data["order_id"] ?? "");
    $invoice = Invoice::find((int) explode("-", $orderId)[0]);
    if (!$invoice) return response("Invoice not found", 404);
    $txId = (string) ($data["payment_id"] ?? $data["invoice_id"] ?? $orderId);
    if (Transaction::where("transaction_id", $txId)->exists()) return response("Already processed", 200);
    Transaction::create([
        "client_id" => $invoice->client_id, "invoice_id" => $invoice->id, "gateway" => "nowpayments",
        "transaction_id" => $txId, "amount" => round((float) $invoice->amountDue(), 2),
        "currency" => $invoice->billing_currency ?: "USD", "status" => "completed",
        "description" => "Pago cripto NOWPayments ({$txId})",
    ]);
    $invoice->status = "Paid"; $invoice->date_paid = now(); $invoice->save();
    event(new InvoicePaid($invoice));
    return response("OK", 200);
})->name("addons.nowpayments.webhook");
