<?php

declare(strict_types=1);

/**
 * After a demo lead row is inserted: optional in-app alert + emails.
 * Failures are logged only; they must not break the public API response.
 *
 * @param array<string, string> $fields Trimmed lead fields (same keys as saas-api insert).
 */
function saas_demo_notify_saved(PDO $pdo, array $fields, int $leadId): void
{
    if ($leadId <= 0) {
        return;
    }

    if (defined('SAAS_DEMO_INAPP_ADMIN_ALERT') && SAAS_DEMO_INAPP_ADMIN_ALERT) {
        try {
            if (Database::getInstance()->tableExists('admin_notifications')) {
                $title = 'New SaaS demo request #' . $leadId;
                $lines = [
                    'School: ' . ($fields['school_name'] ?? ''),
                    'Contact: ' . ($fields['contact_name'] ?? ''),
                    'Email: ' . ($fields['email'] ?? ''),
                    'Phone: ' . ($fields['phone'] ?? ''),
                ];
                if (! empty($fields['city'])) {
                    $lines[] = 'City: ' . $fields['city'];
                }
                if (! empty($fields['role'])) {
                    $lines[] = 'Role: ' . $fields['role'];
                }
                if (! empty($fields['student_strength'])) {
                    $lines[] = 'Students: ' . $fields['student_strength'];
                }
                if (! empty($fields['message'])) {
                    $lines[] = 'Notes: ' . $fields['message'];
                }
                $msg = implode("\n", $lines);
                $st = $pdo->prepare('INSERT INTO admin_notifications (title, message, type) VALUES (?, ?, ?)');
                $st->execute([$title, $msg, 'saas_demo']);
            }
        } catch (Throwable $e) {
            error_log('saas_demo_notify in-app: ' . $e->getMessage());
        }
    }

    $needsMailer = (defined('SAAS_DEMO_EMAIL_ADMIN') && SAAS_DEMO_EMAIL_ADMIN)
        || (defined('SAAS_DEMO_EMAIL_VISITOR_CONFIRM') && SAAS_DEMO_EMAIL_VISITOR_CONFIRM);
    if ($needsMailer) {
        require_once __DIR__ . '/mailer.php';
    }

    if (defined('SAAS_DEMO_EMAIL_ADMIN') && SAAS_DEMO_EMAIL_ADMIN) {
        try {
            saas_demo_mail_admins($fields, $leadId);
        } catch (Throwable $e) {
            error_log('saas_demo_notify admin mail: ' . $e->getMessage());
        }
    }

    if (defined('SAAS_DEMO_EMAIL_VISITOR_CONFIRM') && SAAS_DEMO_EMAIL_VISITOR_CONFIRM) {
        try {
            saas_demo_mail_visitor_confirmation(
                $fields['email'] ?? '',
                $fields['contact_name'] ?? '',
                $fields['school_name'] ?? ''
            );
        } catch (Throwable $e) {
            error_log('saas_demo_notify visitor mail: ' . $e->getMessage());
        }
    }
}
