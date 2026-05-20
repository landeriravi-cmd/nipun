-- SaaS plan catalog for Nipun India ERP.
-- Safe to re-run: creates table if missing and seeds baseline plans idempotently.

CREATE TABLE IF NOT EXISTS `saas_plans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plan_code` VARCHAR(32) NOT NULL,
  `display_name` VARCHAR(120) NOT NULL,
  `billing_cycle` VARCHAR(16) NOT NULL DEFAULT 'monthly',
  `price_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `currency_code` VARCHAR(8) NOT NULL DEFAULT 'INR',
  `max_students` INT UNSIGNED NULL DEFAULT NULL,
  `max_staff` INT UNSIGNED NULL DEFAULT NULL,
  `feature_flags` JSON NULL DEFAULT NULL,
  `status` VARCHAR(16) NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_saas_plans_plan_code` (`plan_code`),
  KEY `idx_saas_plans_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `saas_plans`
  (`plan_code`, `display_name`, `billing_cycle`, `price_amount`, `currency_code`, `max_students`, `max_staff`, `feature_flags`, `status`)
VALUES
  ('trial', 'Trial', 'monthly', 0.00, 'INR', 300, 25, JSON_OBJECT('billing', false, 'reports', true, 'api', false), 'active'),
  ('starter', 'Starter', 'monthly', 2999.00, 'INR', 800, 60, JSON_OBJECT('billing', true, 'reports', true, 'api', false), 'active'),
  ('growth', 'Growth', 'monthly', 6999.00, 'INR', 2500, 180, JSON_OBJECT('billing', true, 'reports', true, 'api', true), 'active'),
  ('enterprise', 'Enterprise', 'yearly', 99999.00, 'INR', NULL, NULL, JSON_OBJECT('billing', true, 'reports', true, 'api', true, 'priority_support', true), 'active')
ON DUPLICATE KEY UPDATE
  `display_name` = VALUES(`display_name`),
  `billing_cycle` = VALUES(`billing_cycle`),
  `price_amount` = VALUES(`price_amount`),
  `currency_code` = VALUES(`currency_code`),
  `max_students` = VALUES(`max_students`),
  `max_staff` = VALUES(`max_staff`),
  `feature_flags` = VALUES(`feature_flags`),
  `status` = VALUES(`status`);
