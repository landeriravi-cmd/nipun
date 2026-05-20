-- SaaS billing ledger for Nipun India ERP.
-- Safe to re-run: creates billing table if missing.

CREATE TABLE IF NOT EXISTS `saas_billing_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organization_id` BIGINT UNSIGNED NOT NULL,
  `plan_code` VARCHAR(32) NOT NULL,
  `billing_type` VARCHAR(24) NOT NULL DEFAULT 'subscription',
  `transaction_type` VARCHAR(24) NOT NULL DEFAULT 'invoice',
  `reference_no` VARCHAR(120) NULL DEFAULT NULL,
  `gateway_name` VARCHAR(50) NULL DEFAULT NULL,
  `gateway_transaction_id` VARCHAR(120) NULL DEFAULT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `net_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `currency_code` VARCHAR(8) NOT NULL DEFAULT 'INR',
  `status` VARCHAR(24) NOT NULL DEFAULT 'pending',
  `period_starts_at` DATE NULL DEFAULT NULL,
  `period_ends_at` DATE NULL DEFAULT NULL,
  `paid_at` DATETIME NULL DEFAULT NULL,
  `metadata` JSON NULL DEFAULT NULL,
  `created_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_saas_billing_org_status` (`organization_id`, `status`),
  KEY `idx_saas_billing_type` (`transaction_type`, `billing_type`),
  KEY `idx_saas_billing_reference` (`reference_no`),
  KEY `idx_saas_billing_period` (`period_starts_at`, `period_ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
