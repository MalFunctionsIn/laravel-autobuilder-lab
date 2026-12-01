# Laravel AutoBuilder Lab

A small Laravel 13 app for trying out [Laravel AutoBuilder](https://github.com/Grazulex/laravel-autobuilder), a package for building business rules (flows) visually in the browser.

It includes:

- **A demo shop** at `/demo`: place orders on the left, and see alerts written by AutoBuilder flows appear on the right. The shop itself has no alert code.
- **Four seeded flows**: *Demo: Big order alert*, *Demo: Payment webhook*, *Contact signup automation* and *Welcome new user*.
- **A dev-login shortcut** at `/dev-login`, so you can open the AutoBuilder editor without building a login page.
- **Feature tests** for the demo and the lab flows.

## Requirements

- PHP 8.3 or newer, with the `pdo_sqlite` extension
- Composer
- Git
- Node.js and npm (optional, only needed for the default welcome page at `/`)

No MySQL or Redis is needed. The app uses SQLite.

## Setup

### 1. Clone the repository

```bash
git clone https://github.com/MalFunctionsIn/laravel-autobuilder-lab.git
cd laravel-autobuilder-lab
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Create the environment file and app key

```bash
cp .env.example .env
php artisan key:generate
```

`.env.example` already sets `APP_ENV=local`, `DB_CONNECTION=sqlite` and `AUTOBUILDER_ASYNC=false`, so you don't need to change anything.

### 4. Create the database and tables

```bash
touch database/database.sqlite
php artisan migrate
```

### 5. Seed the demo flows

```bash
php artisan db:seed --class=AutoBuilderDemoSeeder
php artisan db:seed --class=AutoBuilderLabSeeder
```

### 6. Start the server

```bash
php artisan serve
```

The app is now running at http://127.0.0.1:8000.

### 7. (Optional) Build the front-end assets

Only the default welcome page at `/` needs this. The demo shop and the AutoBuilder editor work without it.

```bash
npm install
npm run build
```

## Try it

### Open the AutoBuilder editor

Go to **http://127.0.0.1:8000/dev-login**.

This logs you in as a lab user (`lab@example.test`) and opens the dashboard at `/autobuilder`. If you go to `/autobuilder` directly without logging in, you'll get a **401 Unauthorized** error, because the app has no login page.

### Test the order flow

1. Open **http://127.0.0.1:8000/demo** in a second tab.
2. Click **₹2,500**. A blue **New order** alert appears, and the order stays `pending`.
3. Click **₹12,000**. A red **Big order!** alert appears, and the order is marked `priority`.

The rule is that orders above ₹5,000 are big orders.

### Change the rule live

1. In the editor, open **Demo: Big order alert**.
2. Click the **Field Greater Than** box, change the value from `5000` to `1000`, then click **Save**.
3. Back on `/demo`, click **₹2,500** again. It's now a red **Big order!** alert.

No code change, deploy or restart is needed.

### Test the payment webhook

```bash
# Failed payment: red "Payment failed" alert
curl -X POST http://127.0.0.1:8000/autobuilder/webhook/payment \
  -H "Content-Type: application/json" \
  -d '{"order_id": 2, "status": "failed", "reason": "card declined"}'

# Successful payment: green "Payment received" alert
curl -X POST http://127.0.0.1:8000/autobuilder/webhook/payment \
  -H "Content-Type: application/json" \
  -d '{"order_id": 1, "status": "paid", "amount": 2500}'
```

Each call returns a JSON reply such as `{"received": true, "order_id": "1", "status": "paid"}`, and the alert appears on `/demo`.

### See the run history

In the editor, open a flow and click **History**. Every run is listed with its payload, variables and a log of each step.

## Reset the demo

- **Clear orders and alerts:** click **Reset demo** at the top of `/demo`.
- **Restore the demo flows** (threshold back to 5000, both flows active):

  ```bash
  php artisan db:seed --class=AutoBuilderDemoSeeder
  ```

## Run the tests

```bash
php artisan test --compact
```

## Troubleshooting

| Problem | Fix |
|---|---|
| `401 Unauthorized` on `/autobuilder` | You're not logged in. Open `/dev-login`. |
| `/dev-login` returns 404 | `APP_ENV` must be `local` or `testing`. Check `.env`, then run `php artisan config:clear`. |
| Order is saved but no alert appears | The flow is switched off. Activate it on the dashboard, or re-run the demo seeder. |
| Alerts only appear after a delay, or not at all | `AUTOBUILDER_ASYNC` is `true`, so flows run on the queue. Set it to `false` in `.env` and run `php artisan config:clear`, or start a worker with `php artisan queue:work`. |
| ₹2,500 shows a red alert straight away | The threshold is still `1000` from an earlier test. Re-run the demo seeder. |
| Webhook returns 404 | The *Demo: Payment webhook* flow is inactive, or the path in the URL isn't `payment`. |
| Webhook returns 405 | Use `POST` (`curl -X POST`), not `GET`. |
| `Unable to locate file in Vite manifest` on `/` | Run `npm install && npm run build`. |
| `database/database.sqlite` does not exist | Run `touch database/database.sqlite`, then `php artisan migrate`. |

## Notes

- `/dev-login` and `/demo` are only registered when `APP_ENV` is `local` or `testing`. They are lab shortcuts, not for production.
- Before using AutoBuilder in a real app, define the `access-autobuilder` gate. Otherwise every logged-in user can open the editor and change rules.
- In production, flows normally run on the queue (`AUTOBUILDER_ASYNC=true`), so keep a queue worker running.
