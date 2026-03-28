# Woo-Clover Sync

Plugin skeleton for syncing WooCommerce with Clover POS.

Install & dev notes

1. Start local WordPress stack (example):

```bash
docker compose up -d
wp plugin activate woo-clover-sync
```

2. Populate Clover credentials in WP Admin → Clover Sync.

3. Activate plugin; it will create DB tables on activation.
