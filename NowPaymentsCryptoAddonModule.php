<?php
namespace Modules\Addons\NowPaymentsCryptoAddon;
use App\Contracts\AddonModuleInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class NowPaymentsCryptoAddonModule implements AddonModuleInterface
{
    public function getName(): string { return "nowpaymentscryptoaddon"; }
    public function getDisplayName(): string { return "NOWPayments Crypto Gateway (Community)"; }
    public function getDescription(): string { return "Pasarela autocontenida para cobrar en USDT (Polygon/TRC20/ERC20), USDC, BTC y LTC con validación IPN HMAC-SHA512 y diagnóstico de puertos."; }
    public function getVersion(): string { return "1.0.0"; }
    public function getAuthor(): string { return "PNLCS Community"; }
    public function activate(): array { return ["success" => true, "message" => "Activado. Configurá tu API Key e IPN Secret."]; }
    public function deactivate(): array { return ["success" => true, "message" => "Desactivado."]; }
    public function upgrade(string $fromVersion): array { return ["success" => true, "message" => "Actualizado."]; }
    public function sidebar(): array { return []; }
    public function config(): array {
        return [
            ["name" => "api_key", "label" => "NOWPayments API Key", "type" => "password", "required" => true],
            ["name" => "ipn_secret", "label" => "IPN Secret Key (HMAC-SHA512)", "type" => "password", "required" => true],
            ["name" => "sandbox_mode", "label" => "Modo Sandbox (Pruebas)", "type" => "yesno", "default" => "0"],
            ["name" => "pay_currency", "label" => "Moneda fija (vacío = cliente elige)", "type" => "text", "default" => ""],
        ];
    }
    public function output(Request $request): string {
        $webhookUrl = e(url("/addons/nowpayments/webhook"));
        $apiOk = false; $latency = 0; $errMsg = "";
        try {
            $t0 = microtime(true);
            $res = Http::timeout(5)->get("https://nowpayments.io");
            $latency = round((microtime(true) - $t0) * 1000);
            $apiOk = $res->successful();
            if (!$apiOk) $errMsg = "HTTP " . $res->status();
        } catch (\Throwable $e) { $errMsg = $e->getMessage(); }
        $badge = $apiOk
            ? "<span class=\"badge bg-success\">CONECTADO ({$latency} ms) — Puerto 443 Saliente OK</span>"
            : "<span class=\"badge bg-danger\">ERROR: " . e($errMsg) . " — Verificá salida TCP 443</span>";
        return "<div class=\"card\"><div class=\"card-body\"><h5>NOWPayments Crypto Gateway — Estado y Puertos</h5><p><strong>Salida TCP 443:</strong> {$badge}</p><p><strong>Webhook IPN (TCP 80/443 Entrante):</strong> <code>{$webhookUrl}</code></p><hr><ul><li><strong>TCP 443 Saliente:</strong> Requerido hacia <code>api.nowpayments.io</code>.</li><li><strong>TCP 80/443 Entrante:</strong> Requerido para IPN en <code>/addons/nowpayments/webhook</code> (omitir Bot Fight Mode en Cloudflare).</li></ul></div></div>";
    }
}
