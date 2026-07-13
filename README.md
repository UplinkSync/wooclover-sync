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

## CI/CD pipeline

- **CI**: shared template from [`***`](https://***/***) — php lint, phpcs/phpunit via composer scripts, gitleaks secret scan, esbuild asset build, per-MR review app with the plugin active.
- **Previews**: every MR gets a disposable WordPress at `https://<branch-slug>.***`
  ("View app" on the MR; basic-auth credentials in Vault `***`).
- **Merges**: `main` is protected; merging requires a green pipeline; humans merge, agents don't.
- **GitHub**: CI-verified `main` auto-mirrors to [`github.com/irwindoug/wp-plugin-wooclover-sync`](https://github.com/irwindoug/wp-plugin-wooclover-sync).

## Contributing

Branch from `main` (Paperclip agents: `paperclip/<task-id>`), open an MR, let the pipeline
run, use the preview link to check the result. Never commit literal secrets.

Full runbook: `***` → `docs/103-detail-gitlab-github-hostinger-pipeline.md`.
