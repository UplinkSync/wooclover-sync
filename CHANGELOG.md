# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 2026-07-13

### Added
- WooCommerce ↔ Clover POS sync foundation: product/order mapping table and a
  sync/webhook audit log created on activation.
- Clover REST client with OAuth access-token support and `x-api-key` fallback.
- Webhook receiver at `POST /wp-json/wcs/v1/clover-webhook`.
- "Clover Sync" admin area: Settings (with a *Test credentials* action),
  Overview, and Pending Orders pages.
- Encrypted credential storage (AES via OpenSSL, key derived from WordPress
  salts).
- Clover endpoint reference catalog (`config/clover_endpoints.yml`) covering
  cash, customers, employees, inventory, notifications, orders, payments, apps,
  and print.
- Continuous integration: PHP lint, PHPCS, secret scan, asset build, and a
  per-branch preview site.

[Unreleased]: https://github.com/UplinkSync/wooclover-sync/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/UplinkSync/wooclover-sync/releases/tag/v0.1.0
