-- =====================================================
-- ZATCA Phase 2 Integration - Database Tables
-- =====================================================
-- Run this SQL to add ZATCA tables to your database
-- =====================================================

-- -----------------------------------------------------
-- Table `zatca_settings`
-- Stores ZATCA configuration for each workspace
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `zatca_settings` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `workspace_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  
  -- Business Information
  `seller_name` varchar(255) DEFAULT NULL,
  `vat_registration_number` varchar(15) DEFAULT NULL,
  `building_number` varchar(10) DEFAULT NULL,
  `street_name` varchar(255) DEFAULT NULL,
  `district` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `postal_code` varchar(10) DEFAULT NULL,
  `country_code` varchar(2) DEFAULT 'SA',
  `additional_street_address` varchar(255) DEFAULT NULL,
  
  -- ZATCA API Credentials
  `api_mode` varchar(50) DEFAULT 'sandbox',
  `certificate` text DEFAULT NULL,
  `private_key` text DEFAULT NULL,
  `secret_key` varchar(255) DEFAULT NULL,
  `compliance_request_id` varchar(255) DEFAULT NULL,
  `security_token` varchar(255) DEFAULT NULL,
  `production_csid` text DEFAULT NULL,
  `production_secret` varchar(255) DEFAULT NULL,
  
  -- Device Information
  `device_serial_number` varchar(255) DEFAULT NULL,
  `egs_unit_serial_number` varchar(255) DEFAULT NULL,
  
  -- Invoice Counter
  `invoice_counter` int(11) DEFAULT 1,
  `previous_invoice_hash` varchar(255) DEFAULT NULL,
  
  -- Status
  `is_enabled` tinyint(1) DEFAULT 0,
  `auto_submit` tinyint(1) DEFAULT 0,
  
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  
  PRIMARY KEY (`id`),
  KEY `zatca_settings_workspace_created_by_index` (`workspace_id`, `created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `zatca_invoices`
-- Stores ZATCA invoice submissions and their status
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `zatca_invoices` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` int(11) NOT NULL,
  `invoice_type` varchar(50) DEFAULT 'invoice',
  `workspace_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  
  -- ZATCA Invoice Details
  `uuid` varchar(36) NOT NULL,
  `invoice_counter` int(11) NOT NULL,
  `invoice_type_code` varchar(10) DEFAULT '388',
  `invoice_subtype` varchar(10) DEFAULT '0100000',
  
  -- Hashing & Signing
  `invoice_hash` text DEFAULT NULL,
  `previous_invoice_hash` text DEFAULT NULL,
  `signed_xml` longtext DEFAULT NULL,
  `qr_code` longtext DEFAULT NULL,
  
  -- ZATCA Response
  `status` varchar(50) DEFAULT 'pending',
  `clearance_status` varchar(50) DEFAULT NULL,
  `reporting_status` varchar(50) DEFAULT NULL,
  `zatca_response` longtext DEFAULT NULL,
  `validation_results` longtext DEFAULT NULL,
  `warning_messages` longtext DEFAULT NULL,
  `error_messages` longtext DEFAULT NULL,
  
  -- Submission Details
  `submitted_at` timestamp NULL DEFAULT NULL,
  `cleared_at` timestamp NULL DEFAULT NULL,
  `retry_count` int(11) DEFAULT 0,
  
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `zatca_invoices_uuid_unique` (`uuid`),
  KEY `zatca_invoices_invoice_id_type_index` (`invoice_id`, `invoice_type`),
  KEY `zatca_invoices_workspace_status_index` (`workspace_id`, `status`),
  KEY `zatca_invoices_uuid_index` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Add ZATCA Permission
-- -----------------------------------------------------
INSERT INTO `permissions` (`name`, `guard_name`, `module`, `created_by`, `created_at`, `updated_at`) 
SELECT 'zatca manage', 'web', 'Zatca', 0, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'zatca manage' AND `module` = 'Zatca');

-- -----------------------------------------------------
-- Grant permission to company role (if exists)
-- -----------------------------------------------------
INSERT INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT p.id, r.id 
FROM `permissions` p, `roles` r 
WHERE p.name = 'zatca manage' 
AND p.module = 'Zatca' 
AND r.name = 'company'
AND NOT EXISTS (
    SELECT 1 FROM `role_has_permissions` rhp 
    WHERE rhp.permission_id = p.id AND rhp.role_id = r.id
);

-- =====================================================
-- ZATCA Tables Installation Complete
-- =====================================================
