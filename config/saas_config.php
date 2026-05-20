<?php
/**
 * SaaS defaults: product slug, trial length, plan codes.
 */

if (!defined('SAAS_PRODUCT_SLUG')) {
    define('SAAS_PRODUCT_SLUG', 'nipun-india-erp');
}
if (!defined('SAAS_TRIAL_DAYS')) {
    define('SAAS_TRIAL_DAYS', 14);
}
if (!defined('SAAS_DEFAULT_PLAN_CODE')) {
    define('SAAS_DEFAULT_PLAN_CODE', 'trial');
}
/** When true, franchise panel redirects to hold page if linked saas_organizations row is suspended/churned or trial date passed (non-active). */
if (!defined('SAAS_FRANCHISE_ENFORCE_ACCESS')) {
    define('SAAS_FRANCHISE_ENFORCE_ACCESS', true);
}
/** When false, demo landing behaviour may be relaxed (aligns with sms `config/saas.php` demo_mode). */
if (! defined('SAAS_DEMO_MODE')) {
    $__dm = getenv('DEMO_MODE');
    if ($__dm !== false && $__dm !== '') {
        define('SAAS_DEMO_MODE', filter_var($__dm, FILTER_VALIDATE_BOOLEAN));
    } else {
        define('SAAS_DEMO_MODE', false);
    }
}
/** Default list page size for admin/franchise tables (sms: `PER_PAGE` / saas.pagination). */
if (! defined('SAAS_LIST_PER_PAGE')) {
    $__pp = getenv('PER_PAGE');
    if ($__pp !== false && $__pp !== '' && is_numeric($__pp)) {
        define('SAAS_LIST_PER_PAGE', max(5, min(200, (int) $__pp)));
    } else {
        define('SAAS_LIST_PER_PAGE', 50);
    }
}
/** Max demo form submissions per browser session per hour (sliding window). */
if (!defined('SAAS_DEMO_RATE_LIMIT_MAX')) {
    define('SAAS_DEMO_RATE_LIMIT_MAX', 10);
}
if (!defined('SAAS_DEMO_RATE_LIMIT_WINDOW')) {
    define('SAAS_DEMO_RATE_LIMIT_WINDOW', 3600);
}
/** Insert a row into admin_notifications when a demo lead is saved (if that table exists). */
if (!defined('SAAS_DEMO_INAPP_ADMIN_ALERT')) {
    define('SAAS_DEMO_INAPP_ADMIN_ALERT', true);
}
/** Email your team (SMTP in mail_config.php must be valid). */
if (!defined('SAAS_DEMO_EMAIL_ADMIN')) {
    define('SAAS_DEMO_EMAIL_ADMIN', true);
}
/** Auto-reply to the person who submitted the landing demo form. */
if (!defined('SAAS_DEMO_EMAIL_VISITOR_CONFIRM')) {
    define('SAAS_DEMO_EMAIL_VISITOR_CONFIRM', true);
}
/**
 * Comma-separated addresses for demo-lead alerts.
 * Empty = uses AppConfig primary + support emails from settings.
 */
if (!defined('SAAS_DEMO_ADMIN_EMAIL_LIST')) {
    define('SAAS_DEMO_ADMIN_EMAIL_LIST', '');
}

/**
 * Daily maintenance (cron/saas-daily-maintenance.php):
 * Move tenants still in trial/provisioning past trial_ends_at to suspended, with audit + optional admin alert.
 */
if (!defined('SAAS_AUTO_SUSPEND_EXPIRED_TRIALS')) {
    define('SAAS_AUTO_SUSPEND_EXPIRED_TRIALS', true);
}
/** Notify admins when trials are about to end soon (summary notification from daily cron). */
if (!defined('SAAS_NOTIFY_ADMIN_ON_TRIAL_ENDING_SOON')) {
    define('SAAS_NOTIFY_ADMIN_ON_TRIAL_ENDING_SOON', true);
}
/** Number of days before trial_ends_at to include in expiring-soon alerts. */
if (!defined('SAAS_TRIAL_ENDING_SOON_DAYS')) {
    define('SAAS_TRIAL_ENDING_SOON_DAYS', 7);
}
/** Insert one admin_notifications row when the cron suspends at least one org (table must exist). */
if (!defined('SAAS_NOTIFY_ADMIN_ON_AUTO_SUSPEND')) {
    define('SAAS_NOTIFY_ADMIN_ON_AUTO_SUSPEND', true);
}
/** Mark pending invoices as overdue once billing period end date has passed. */
if (!defined('SAAS_AUTO_MARK_OVERDUE_BILLING')) {
    define('SAAS_AUTO_MARK_OVERDUE_BILLING', true);
}
/** Insert one admin_notifications row when the cron marks overdue invoices. */
if (!defined('SAAS_NOTIFY_ADMIN_ON_OVERDUE_BILLING')) {
    define('SAAS_NOTIFY_ADMIN_ON_OVERDUE_BILLING', true);
}
/**
 * Shared secret for HTTPS cron ping only (GET ?token=).
 * Leave empty to allow CLI runs only (recommended: set a long random string, then cPanel wget/curl nightly).
 */
if (! defined('SAAS_CRON_SECRET')) {
    $__cron = getenv('SAAS_CRON_SECRET');
    if ($__cron !== false && $__cron !== '') {
        define('SAAS_CRON_SECRET', (string) $__cron);
    } else {
        define('SAAS_CRON_SECRET', '');
    }
}
