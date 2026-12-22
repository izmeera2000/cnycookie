# Tsiahjiuzhi

A Laravel 12 storefront for the 2027 Chinese New Year Year of the Fire Goat, styled with the EasyAdmin theme already supplied in `easyadmin`.

## Run locally

Requirements: PHP 8.2+, Composer, and the PHP SQLite extension.

```powershell
composer install
php artisan key:generate
if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite | Out-Null }
php artisan migrate --seed
php artisan serve
```

Open `http://localhost:8000`. The seed creates the cookie catalogue and three admin accounts:

- Admin page: `http://localhost:8000/admin/login`
- Accounts: `admin@luckycookie.test`, `admin2@luckycookie.test`, `admin3@luckycookie.test`
- Default password for every account: `password`

Change the `ADMIN_*`, `ADMIN_2_*`, and `ADMIN_3_*` credentials in `.env` before using a shared or production environment. Re-run `php artisan db:seed` after changing those values to update the seeded admin accounts.

### Open through WAMP

Start WAMP's Apache service and visit `http://cnycookie.test`. Apache serves this project's `public` directory directly; the Laravel source, `.env`, and vendor files are not exposed or copied into `www`. The Windows hosts file maps `cnycookie.test` to `127.0.0.1`.

## CHIP payments

Create a CHIP Collect test API key and Brand ID in the CHIP merchant portal, then set:

```dotenv
CHIP_API_URL=https://gate.chip-in.asia
CHIP_API_KEY=your_test_secret_key
CHIP_BRAND_ID=your_brand_id
CHIP_CALLBACK_URL=https://your-public-domain.example/chip/webhook
```

Use the public HTTPS address of your deployment for `CHIP_CALLBACK_URL`. CHIP success callbacks must use the default HTTP/HTTPS port (no explicit `:8000`); for local testing, expose the app through a public HTTPS tunnel and use its default-port URL. The checkout return URL can use your local `APP_URL`.

The app creates CHIP hosted checkouts in MYR, verifies payment status against CHIP's authenticated Purchases API before marking an order paid, and processes success callbacks idempotently. Redirects alone never confirm payment. CHIP test checkouts can be completed using the test card details in the [CHIP quickstart](https://docs.chip-in.asia/chip-collect/overview/quickstart).

## Store and admin

- Storefront: Home landing page, redesigned bundle page at `/bundles`, dedicated ordering guide at `/how-it-works`, searchable/category-filtered cookie catalogue, AJAX-enhanced session cart with toast feedback, checkout, order confirmation, and contact form.
- Bundles: RM 5 off when an order contains at least three items; CHIP checkout line-item discounts match the displayed total.
- Delivery: home delivery has a flat RM 8 charge by default; self-collection is free. Set `DELIVERY_FEE` in `.env` to change the charge, then run `php artisan config:clear`.
- Admin: EasyAdmin dashboard, inventory/menu management, manual face-to-face order entry with cash or your DuitNow QR, order status updates, live receipt, waybill, and order-email template previews, plus per-order PDFs for paid orders and home-delivery waybills. Face-to-face orders stay pending until an admin confirms payment.
- Face-to-face DuitNow QR payments: place your merchant QR image in `public` (for example `public/images/merchant-payment-qr.png`), set `FACE_TO_FACE_QR_IMAGE=images/merchant-payment-qr.png` in `.env`, then run `php artisan config:clear`. CHIP remains the payment provider for online storefront checkouts; it is not used for admin-entered face-to-face payments.
- Email: when CHIP confirms payment, the app emails the paid-order summary to users with the `admin` role. Configure a real Laravel mail transport in `.env` (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_FROM_ADDRESS`) to deliver to inboxes; the example `log` mailer writes messages to the Laravel log instead.
- Live alerts: the admin header shows a toast and notification badge when CHIP confirms an order. Create a Pusher Channels app, set `BROADCAST_CONNECTION=pusher` and its `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET`, and `PUSHER_APP_CLUSTER` in `.env`. For browser push notifications when a customer submits an order, create a Pusher Beams instance and set `PUSHER_BEAMS_INSTANCE_ID` and `PUSHER_BEAMS_SECRET_KEY`; admins can opt in from the Notifications menu. Push uses Beams authenticated users, so only admin devices receive order alerts. Serve the site over HTTPS (localhost is supported for development), keep both Pusher secrets server-side, then run `php artisan config:clear` and `npm install; npm run build`.
- Receipts: customers can download a PDF after CHIP confirms payment; admins can preview and open paid-order PDFs.
- Inventory is reserved while CHIP checkout is open, released if checkout creation fails, and returned to stock when an unpaid purchase is cancelled in CHIP.
- Admin access is guarded by Spatie `laravel-permission` roles. Seeded administrator users receive the `admin` role.
- `php artisan db:seed` also adds five idempotent sample orders in local/testing environments for the dashboard, order list, and PDF previews; demo orders never reserve product stock.
- The original EasyAdmin theme is left in `easyadmin`; the required theme assets are copied under `public/easyadmin` for the Laravel views.

## Checks

```powershell
php artisan test
```
