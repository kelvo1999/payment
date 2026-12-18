# PHP M-Pesa + PayPal payment module (sandbox)

A PHP 8.1+ / MySQL payment module for integration into an existing application. It includes Daraja STK Push, PayPal Orders v2 create/capture, a shared payment-intent ledger, callback handling, CSRF protection, and a minimal demo checkout.

## Important integration boundary

The included checkout page is a **development demo**. Its amount field is not safe for production because a browser can alter it. Before production, replace the demo amount handling in `public/api/create-payment.php` with a trusted lookup from your existing application's order table and authenticated user/session. The server must derive the amount and order ownership; never trust a client-supplied amount, customer ID, or order status.

When an intent becomes `paid`, update your existing order/subscription using a single idempotent application service. Do not grant services from the browser return page alone. For M-Pesa, the callback is the primary asynchronous confirmation. Add a scheduled transaction-status query/reconciliation job for callbacks that are delayed or missed.

## Requirements

- PHP 8.1 or newer
- MySQL 8 / MariaDB 10.5+
- PHP extensions: `pdo_mysql`, `curl`, `openssl`, `json`
- Apache/Nginx with HTTPS for public callback endpoint in production
- Safaricom Daraja sandbox app and PayPal developer sandbox REST app

## Install on XAMPP

1. Copy the `php-mpesa-paypal` folder into `C:\xampp\htdocs\`.
2. Copy `.env.example` to `.env`.
3. Create a Daraja sandbox app and copy its consumer key and secret. Use the sandbox Lipa na M-Pesa Online shortcode `174379` and the passkey supplied by the Daraja sandbox portal.
4. Create a PayPal REST app under the Sandbox environment and copy its Client ID and Secret.
5. Import `database/schema.sql` in phpMyAdmin.
6. Edit `.env`: database details, credentials, `APP_URL`, and `KES_PER_USD`.
7. Enable `curl` and `pdo_mysql` in `php.ini`, restart Apache.
8. Visit `http://localhost/php-mpesa-paypal/public/`.

`APP_URL` is the base URL used by the code to build PayPal return URLs. For local XAMPP, use `http://localhost/php-mpesa-paypal/public`. The Daraja callback must be reachable by Safaricom. A localhost URL will not receive callbacks from the internet; use a public test host that Safaricom accepts, or deploy to a test server. Do not expose secrets or use an untrusted public request-bin.

## Daraja sandbox setup

- Create/choose an app with the Lipa na M-Pesa Online API product.
- Set `MPESA_BASE_URL=https://sandbox.safaricom.co.ke`.
- Set `MPESA_SHORTCODE=174379`, and enter the sandbox passkey and app credentials.
- The callback URL used by the sample is `APP_URL/../callbacks/mpesa.php`. Confirm the final resolved URL is publicly reachable and register/configure it as required by your Daraja app.
- The sample sends `CustomerPayBillOnline`; if your shortcode/product requires a different transaction type, configure it accordingly.

## PayPal sandbox setup

- Create a sandbox REST app and set its client ID/secret.
- `PAYPAL_BASE_URL=https://api-m.sandbox.paypal.com`.
- PayPal Orders v2 checkout uses a supported payment currency. The current Orders API currency list does not include KES; this sample uses USD by default. `KES_PER_USD` is a merchant-configured conversion rate, not a live FX feed. Lock and display the converted amount before the buyer approves checkout. Review fees, rounding and your PayPal receiving-account settings.

## Test procedure

1. Run `php tests/smoke.php` from the project directory. Resolve all failed environment checks.
2. Open the demo checkout and create a test M-Pesa payment with a Daraja sandbox test phone. Confirm the STK request is accepted by Daraja.
3. Confirm the callback endpoint receives a callback. Check `payment_intents` and `payment_events` in MySQL. A successful callback is cross-checked using Daraja STK Query before moving the intent to `paid`; failed STK should move it to `failed`.
4. Create a PayPal sandbox buyer account in the PayPal Developer Dashboard. Start checkout, sign in as the sandbox buyer, approve, and confirm the return page captures the order. Check the `payment_intents` row.
5. Test cancellation, invalid phone, invalid CSRF, repeated callback, and provider API errors.
6. Confirm the KES amount and converted PayPal amount are correct in the database and displayed to the customer.
7. Test callback replay: the same provider event key must not create a second event. Ensure your application fulfillment hook is also idempotent.

## Existing application integration

Recommended flow:

1. Customer is authenticated and selects an existing unpaid order.
2. Your backend loads the order by ID **and current user ID**, calculates its amount from the database, then creates a payment intent.
3. Payment intent stores immutable KES amount, method, provider amount/currency and exchange rate.
4. Provider callback/capture is verified server-side.
5. A single transaction updates intent and your order to paid, guarded by an idempotency key / `WHERE status <> 'paid'` condition.
6. Your application provisions the service or marks the invoice settled.

Example adapter pseudocode (adapt table and column names to your application):

```php
$order = $orders->findUnpaidForUser($orderId, $currentUserId);
if (!$order) throw new RuntimeException('Order not payable');
$amountKes = (float)$order['total_due'];
// Pass $amountKes to the payment-intent service from the server,
// never read the amount from POST/JSON.
```

## Security checklist before production

- Replace demo amount input with trusted order lookup.
- Require login and verify order ownership on create/status endpoints.
- Keep `.env` outside the public web root where possible; deny web access to it and all source/config directories.
- Use HTTPS, secure cookies, CSRF tokens, rate limiting and request logging with secrets/PII redacted.
- Add Daraja STK query reconciliation for timeouts/missed callbacks.
- Add PayPal webhook signature verification if using webhooks; this sample captures synchronously on the return route.
- Validate provider amount/currency and merchant account before fulfillment.
- Add idempotent fulfillment and refund/dispute handling.
- Never log access tokens, passkeys, client secrets, full phone numbers or unnecessary personal data.
- Set database backups and least-privilege DB credentials.
- Review provider terms, business eligibility, fees, settlement and Kenyan legal/tax obligations.

## References

- Safaricom Daraja FAQ: https://developer.safaricom.co.ke/faqs
- PayPal Orders v2: https://developer.paypal.com/api/orders/v2
- PayPal Orders integration: https://developer.paypal.com/api/rest/integration/orders-api
- PayPal currency codes: https://developer.paypal.com/api/codes/currency

## Limitations

This is a sandbox integration starter, not a certification or guarantee of production readiness. Provider credentials, account permissions, callback reachability, actual order schema and application authentication must be configured and tested in your environment. The code cannot be truthfully described as error-free without running it against your exact existing project and provider sandbox accounts.
