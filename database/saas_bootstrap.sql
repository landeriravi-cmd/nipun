-- SaaS tables for Nipun India ERP (Hostinger / MySQL / MariaDB).
-- Run once on your production DB (phpMyAdmin → SQL). Safe: uses IF NOT EXISTS.

CREATE TABLE IF NOT EXISTS `saas_demo_leads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_name` VARCHAR(255) NOT NULL,
  `contact_name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(64) NOT NULL,
  `city` VARCHAR(128) NULL DEFAULT NULL,
  `role` VARCHAR(64) NULL DEFAULT NULL,
  `student_strength` VARCHAR(32) NULL DEFAULT NULL,
  `message` TEXT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'new',
  `source` VARCHAR(64) NOT NULL DEFAULT 'landing_demo',
  `saas_organization_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `user_agent` VARCHAR(512) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_demo_leads_status_created` (`status`, `created_at`),
  KEY `idx_demo_leads_source` (`source`),
  KEY `idx_demo_leads_org` (`saas_organization_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `saas_organizations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `org_code` VARCHAR(64) NOT NULL,
  `display_name` VARCHAR(255) NOT NULL DEFAULT '',
  `plan_code` VARCHAR(32) NOT NULL DEFAULT 'trial',
  `status` VARCHAR(32) NOT NULL DEFAULT 'provisioning',
  `trial_ends_at` DATE NULL DEFAULT NULL,
  `source_demo_lead_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `franchise_application_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'franchise_applications.id',
  `school_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'schools.id',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_saas_org_code` (`org_code`),
  KEY `idx_saas_org_status` (`status`),
  KEY `idx_saas_org_lead` (`source_demo_lead_id`),
  KEY `idx_saas_org_franchise` (`franchise_application_id`),
  KEY `idx_saas_org_school` (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional: in-app alerts for admins (also created elsewhere in some installs).
CREATE TABLE IF NOT EXISTS `admin_notifications` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` VARCHAR(50) DEFAULT 'general',
  `read_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_notif_type_created` (`type`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin changes to SaaS tenants (optional; logged from saas-organizations.php when table exists).
CREATE TABLE IF NOT EXISTS `saas_org_audit_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organization_id` BIGINT UNSIGNED NOT NULL,
  `admin_user_id` INT NULL DEFAULT NULL,
  `action` VARCHAR(64) NOT NULL DEFAULT 'tenant_update',
  `old_values` JSON NULL DEFAULT NULL,
  `new_values` JSON NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_saas_audit_org` (`organization_id`),
  KEY `idx_saas_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
