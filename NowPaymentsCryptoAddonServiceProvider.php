<?php
namespace Modules\Addons\NowPaymentsCryptoAddon;
use App\Models\AddonSetting;
use Illuminate\Support\ServiceProvider;

class NowPaymentsCryptoAddonServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . "/routes.php");
        if (function_exists("add_hook")) {
            add_hook("ClientAreaFooterOutput", 20, function () {
                $apiKey = AddonSetting::where("addon", "nowpaymentscryptoaddon")->where("setting", "api_key")->value("value");
                if (empty($apiKey)) return "";
                return "<script>document.addEventListener(\"DOMContentLoaded\",function(){const m=location.pathname.match(/\/client\/invoices\/(\d+)/);if(!m)return;const b=document.querySelector(\".pn-card-body\");if(!b||document.getElementById(\"np-addon-box\"))return;const c=document.querySelector(\"meta[name=csrf-token]\")?.content||\"\";const d=document.createElement(\"div\");d.id=\"np-addon-box\";d.className=\"mt-3 pt-3 border-top\";d.innerHTML=\"<form method=\\\"POST\\\" action=\\\"/addons/nowpayments/capture/\"+m[1]+\"\\\"><input type=\\\"hidden\\\" name=\\\"_token\\\" value=\\\"\"+c+\"\\\"><button type=\\\"submit\\\" class=\\\"btn btn-primary w-100\\\">Pagar con Criptomonedas (USDT / USDC / BTC / LTC)</button></form>\";b.appendChild(d);});</script>";
            });
        }
    }
}
