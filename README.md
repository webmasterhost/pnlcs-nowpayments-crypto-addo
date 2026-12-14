# NOWPayments Crypto Gateway Addon para PNLCS (v1.0.0)
Plugin 100% autocontenido para cobrar en USDT (Polygon/TRC20/ERC20), USDC, BTC y LTC sin editar archivos del core.

## Permisos de Puertos y Firewall
- TCP 443 Saliente: Abierto hacia api.nowpayments.io y api-sandbox.nowpayments.io.
- TCP 80 / 443 Entrante: Abierto para recibir webhooks IPN en /addons/nowpayments/webhook (en Cloudflare omitir Bot Fight Mode para esa ruta).

## Instalación
1. Copiar la carpeta NowPaymentsCryptoAddon dentro de modules/Addons/ en PNLCS.
2. Activar en Admin -> Ajustes -> Módulos / Addons y cargar API Key e IPN Secret Key.

------------------------------------------------------------------------------------------------------------------------------


# NOWPayments Crypto Gateway Addon for PNLCS (v1.0.0)

100% self-contained plugin to accept payments in **USDT (Polygon/TRC20/ERC20), USDC, BTC, and LTC** without modifying any core files.

## Port & Firewall Permissions

* **Outbound TCP 443:** Open to `api.nowpayments.io` and `api-sandbox.nowpayments.io`.
* **Inbound TCP 80 / 443:** Open to receive IPN webhooks at `/addons/nowpayments/webhook` (if using Cloudflare, skip *Bot Fight Mode* for this route).

## Installation

1. Copy the `NowPaymentsCryptoAddon` folder into `modules/Addons/` in your PNLCS installation.
2. Enable it in **Admin -> Settings -> Modules / Addons** and enter your **API Key** and **IPN Secret Key**.
