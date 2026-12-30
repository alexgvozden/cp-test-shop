# Alder & Ember

A small online shop and staff admin for a Bristol coffee, tea and brewing-gear business, built with Laravel 13, Blade, plain CSS and MySQL 8.4. Prices are stored in whole pence, include 20% VAT, and orders keep the prices they were made with. Delivery is free (standard) over £40, and customers pay on invoice.

## Run it locally

You need Docker and a MySQL 8.4 database.

```sh
docker build -t cp-test-shop .
docker run -d --name site-cp-test-shop-db -e MYSQL_DATABASE=shop -e MYSQL_USER=shop -e MYSQL_PASSWORD=shop -e MYSQL_ROOT_PASSWORD=root mysql:8.4
docker run --rm -p 8192:8080 \
  -e DATABASE_URL="mysql://shop:shop@host.docker.internal:3306/shop" \
  -e SECRET_KEY="change-me-to-a-long-random-string" \
  cp-test-shop
```

The container listens on `PORT` (default `8080`), applies migrations and, on an empty database, seeds the sample shop. A second start changes nothing. Uploaded/likely-to-grow runtime files live under `/data` (or `APP_STORAGE`), so the rest of the filesystem can be read-only.

For local development without Docker, copy `.env.example` to `.env`, run `composer install`, `php artisan key:generate`, `php artisan migrate --seed` and `php artisan serve --port=8192` (plus `php artisan queue:work` for the queued mails and `php artisan schedule:work` for the nightly stock warning).

## Sign in

- Staff: `staff@alderandember.example`
- Customer: `claire.bennett@example.com`

Both passwords come from `SEED_PASSWORD` (default `letmein-please`). Staff can open **Staff** in the header to manage orders, products, discount codes and sent mails.

## Deploy

The single image runs nginx and PHP 8.4 FPM as uid 1000; `/app/worker` runs the scheduler and `php artisan queue:work database` for order confirmation, "shipped" mails and the nightly stock warning. Set `DATABASE_URL`, `SECRET_KEY` (and optionally `PUBLIC_URL`, `PORT`); the app trusts `X-Forwarded-Proto` and `X-Forwarded-Host` from the https proxy. On GitHub, `.github/workflows/site.yml` builds the image on pull requests and pushes it to `ghcr.io/alexgvozden/cp-test-shop` on `main`.
