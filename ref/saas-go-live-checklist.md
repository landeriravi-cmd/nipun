# Nipun SaaS Go-Live Checklist

## 1. Database rollout

- Run `database/saas_bootstrap.sql`
- Run `database/saas_link_erp.sql`
- Run `database/saas_plans.sql`
- Run `database/saas_billing_transactions.sql`
- Confirm `saas_organizations`, `saas_plans`, `saas_billing_transactions`, and `saas_org_audit_log` exist

## 2. Environment setup

- Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- Set `SAAS_CRON_SECRET` for HTTP cron runs
- Review `config/saas_config.php` toggles:
  - `SAAS_AUTO_SUSPEND_EXPIRED_TRIALS`
  - `SAAS_NOTIFY_ADMIN_ON_TRIAL_ENDING_SOON`
  - `SAAS_TRIAL_ENDING_SOON_DAYS`
  - `SAAS_AUTO_MARK_OVERDUE_BILLING`
  - `SAAS_NOTIFY_ADMIN_ON_OVERDUE_BILLING`

## 3. Tenant linking

- Open `auth/admin/saas-organizations.php`
- Create or verify tenant for each live institution
- Link `franchise_application_id`
- Link `school_id` where available
- Assign correct `plan_code`
- Set lifecycle status and `trial_ends_at`

## 4. Safe pre-flight validation

- Run health check:

```bash
php scripts/system_health_check.php
```

- Run the full rollout preview console:

```bash
php scripts/saas_rollout_console.php --limit=25
php scripts/saas_rollout_console.php --limit=25 --franchise-id=123
```

- Export a rollback snapshot before any live apply:

```bash
php scripts/saas_export_snapshot.php
php scripts/saas_export_snapshot.php --output=storage/saas-snapshots/pre-live.json
```

- Compare pre/post snapshots after live apply:

```bash
php scripts/saas_snapshot_diff.php --before=storage/saas-snapshots/pre-live.json --after=storage/saas-snapshots/post-live.json
```

- Review unlinked ERP candidates and org-code collision risks:

```bash
php scripts/saas_linking_report.php
php scripts/saas_linking_report.php --json --limit=100
```

- Audit linked tenant quality after linking:

```bash
php scripts/saas_tenant_audit_report.php
php scripts/saas_tenant_audit_report.php --json --limit=100
```

- Preview bulk tenant creation from legacy franchise applications:

```bash
php scripts/saas_bulk_link_legacy.php --limit=25
php scripts/saas_bulk_link_legacy.php --franchise-id=123
```

- Execute bulk tenant creation only after reviewing the dry-run output:

```bash
php scripts/saas_bulk_link_legacy.php --apply --limit=25
php scripts/saas_rollout_console.php --limit=25 --link-apply
```

- Keep the generated snapshot file from `storage/saas-snapshots/` as the rollback reference for the apply window.
- When rollout console runs in apply mode with snapshots enabled, it now creates pre/post snapshots and prints a snapshot diff automatically.
- `saas_bulk_link_legacy.php` now saves a JSON run report under `storage/saas-runs/` for both dry-run and apply executions.

- Preview nightly automation without data changes:

```bash
php cron/saas-daily-maintenance.php --dry-run
```

- Review summary counts for:
  - `suspended_trials`
  - `expiring_trials`
  - `overdue_invoices`

## 5. Live cron setup

- Recommended CLI cron:

```bash
php /absolute/path/to/cron/saas-daily-maintenance.php
```

- Optional HTTP cron:

```text
https://your-domain.example/cron/saas-daily-maintenance.php?token=YOUR_SECRET
```

- Schedule once daily during low-traffic hours

## 6. Manual QA before launch

- Legacy unlinked franchise login still works and shows legacy warning
- Linked tenant in `trial` works until `trial_ends_at`
- Expired linked trial moves to restricted/suspended flow
- `active` tenant can use allowed modules
- `suspended` tenant sees hold/restriction behavior
- Billing-disabled plan blocks finance setup and collection tools
- Reports-disabled plan blocks exports and report data pages
- API-disabled plan returns 403 on protected API endpoint

## 7. Post-launch monitoring

- Check `admin_notifications` for cron summaries
- Review `auth/admin/saas-billing.php` for pending/overdue invoices
- Review `auth/admin/saas-organizations.php` for expiring trials and suspended tenants
- Re-run `php scripts/system_health_check.php` after first cron execution
