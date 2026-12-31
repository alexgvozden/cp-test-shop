# Changelog

All notable changes to this project will be documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added

- Storefront: home, categories with filters and sorting, search, product pages with options, stock and reviews.
- Basket with quantity updates, discount codes and free standard delivery over £40.
- Guest and signed-in checkout with delivery choice and "pay on invoice"; thank-you page, My orders and order pages.
- Staff admin: orders with status changes, products with stock and prices, discount codes and sent mails.
- Queued order confirmation and "shipped" mails, plus a nightly low-stock warning, written to the `sent_mails` table.
- Sample data: 5 categories, 36 products with drawn SVG pictures, 25 customers, 80 orders, 60 reviews and 3 discount codes.
- Single-container image (nginx + PHP 8.4 FPM, uid 1000) with `/app/worker` and a GitHub Actions build workflow.
- Home page: a "This season's best sellers" block with the four lines that sold the most units in the last 90 days.
- Product pages: a brew tip card that changes with the grind chosen for coffee.
- Staff admin: a customer panel on each order page (account, customer since, orders placed) and a total uses limit on discount codes.
