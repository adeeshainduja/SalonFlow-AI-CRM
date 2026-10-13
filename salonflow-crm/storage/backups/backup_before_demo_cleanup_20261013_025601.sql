-- SalonFlow CRM Backup before Demo Cleanup
-- Generated: 2026-10-13 02:56:01
-- Database: salon_crm_saas

SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `ai_agents`;
CREATE TABLE `ai_agents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(40) NOT NULL,
  `system_prompt` text DEFAULT NULL,
  `model` varchar(50) NOT NULL DEFAULT 'gemini-1.5-pro',
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `config` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`config`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_agents_branch_id_foreign` (`branch_id`),
  KEY `ai_agents_tenant_id_type_index` (`tenant_id`,`type`),
  KEY `ai_agents_tenant_id_status_index` (`tenant_id`,`status`),
  CONSTRAINT `ai_agents_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ai_agents_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ai_conversations`;
CREATE TABLE `ai_conversations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `ai_agent_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `channel` varchar(30) NOT NULL DEFAULT 'chat',
  `session_id` varchar(100) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `summary` text DEFAULT NULL,
  `started_at` datetime NOT NULL,
  `ended_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_conversations_ai_agent_id_foreign` (`ai_agent_id`),
  KEY `ai_conversations_customer_id_foreign` (`customer_id`),
  KEY `ai_conversations_tenant_id_session_id_index` (`tenant_id`,`session_id`),
  KEY `ai_conversations_session_id_index` (`session_id`),
  CONSTRAINT `ai_conversations_ai_agent_id_foreign` FOREIGN KEY (`ai_agent_id`) REFERENCES `ai_agents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ai_conversations_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ai_conversations_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ai_messages`;
CREATE TABLE `ai_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ai_conversation_id` bigint(20) unsigned NOT NULL,
  `sender_type` varchar(30) NOT NULL,
  `message` text NOT NULL,
  `tokens` int(11) NOT NULL DEFAULT 0,
  `audio_url` varchar(255) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ai_messages_ai_conversation_id_created_at_index` (`ai_conversation_id`,`created_at`),
  CONSTRAINT `ai_messages_ai_conversation_id_foreign` FOREIGN KEY (`ai_conversation_id`) REFERENCES `ai_conversations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ai_tool_calls`;
CREATE TABLE `ai_tool_calls` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ai_conversation_id` bigint(20) unsigned NOT NULL,
  `tool_name` varchar(100) NOT NULL,
  `arguments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`arguments`)),
  `response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`response`)),
  `execution_status` varchar(30) NOT NULL DEFAULT 'success',
  `executed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ai_tool_calls_ai_conversation_id_tool_name_index` (`ai_conversation_id`,`tool_name`),
  CONSTRAINT `ai_tool_calls_ai_conversation_id_foreign` FOREIGN KEY (`ai_conversation_id`) REFERENCES `ai_conversations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ai_usage`;
CREATE TABLE `ai_usage` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `ai_agent_id` bigint(20) unsigned NOT NULL,
  `ai_conversation_id` bigint(20) unsigned DEFAULT NULL,
  `usage_type` varchar(40) NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `estimated_cost` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ai_usage_ai_agent_id_foreign` (`ai_agent_id`),
  KEY `ai_usage_ai_conversation_id_foreign` (`ai_conversation_id`),
  KEY `ai_usage_tenant_id_usage_type_index` (`tenant_id`,`usage_type`),
  CONSTRAINT `ai_usage_ai_agent_id_foreign` FOREIGN KEY (`ai_agent_id`) REFERENCES `ai_agents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ai_usage_ai_conversation_id_foreign` FOREIGN KEY (`ai_conversation_id`) REFERENCES `ai_conversations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ai_usage_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `appointment_resources`;
CREATE TABLE `appointment_resources` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_service_id` bigint(20) unsigned NOT NULL,
  `resource_id` bigint(20) unsigned NOT NULL,
  `quantity` smallint(5) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `appointment_resources_appointment_service_id_foreign` (`appointment_service_id`),
  KEY `appointment_resources_resource_id_foreign` (`resource_id`),
  CONSTRAINT `appointment_resources_appointment_service_id_foreign` FOREIGN KEY (`appointment_service_id`) REFERENCES `appointment_services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointment_resources_resource_id_foreign` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `appointment_services`;
CREATE TABLE `appointment_services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned DEFAULT NULL,
  `room_id` bigint(20) unsigned DEFAULT NULL,
  `resource_id` bigint(20) unsigned DEFAULT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `duration_minutes` smallint(5) unsigned NOT NULL DEFAULT 30,
  `status` varchar(30) NOT NULL DEFAULT 'Confirmed',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `appointment_services_appointment_id_foreign` (`appointment_id`),
  KEY `appointment_services_service_id_foreign` (`service_id`),
  KEY `appointment_services_staff_id_start_time_end_time_index` (`staff_id`,`start_time`,`end_time`),
  KEY `appointment_services_room_id_start_time_end_time_index` (`room_id`,`start_time`,`end_time`),
  KEY `appointment_services_resource_id_start_time_end_time_index` (`resource_id`,`start_time`,`end_time`),
  CONSTRAINT `appointment_services_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointment_services_resource_id_foreign` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE SET NULL,
  CONSTRAINT `appointment_services_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `appointment_services_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointment_services_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `appointment_services` (`id`, `appointment_id`, `service_id`, `staff_id`, `room_id`, `resource_id`, `start_time`, `end_time`, `price`, `duration_minutes`, `status`, `created_at`, `updated_at`) VALUES ('1', '1', '1', '1', NULL, NULL, '2026-10-14 14:00:00', '2026-10-14 15:00:00', '75.00', '60', 'Confirmed', '2026-10-12 14:08:06', '2026-10-12 14:08:06');

DROP TABLE IF EXISTS `appointment_status_history`;
CREATE TABLE `appointment_status_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `status_from` varchar(30) DEFAULT NULL,
  `status_to` varchar(30) NOT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `appointment_status_history_changed_by_foreign` (`changed_by`),
  KEY `appointment_status_history_appointment_id_created_at_index` (`appointment_id`,`created_at`),
  CONSTRAINT `appointment_status_history_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointment_status_history_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `appointment_status_history` (`id`, `appointment_id`, `status_from`, `status_to`, `changed_by`, `reason`, `created_at`) VALUES ('1', '1', NULL, 'Confirmed', '2', 'Initial booking creation', '2026-10-12 19:38:06');

DROP TABLE IF EXISTS `appointments`;
CREATE TABLE `appointments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `appointment_number` varchar(50) NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Pending',
  `booking_source` varchar(40) NOT NULL DEFAULT 'Reception',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `appointments_branch_id_foreign` (`branch_id`),
  KEY `appointments_customer_id_foreign` (`customer_id`),
  KEY `appointments_created_by_foreign` (`created_by`),
  KEY `appointments_tenant_id_starts_at_index` (`tenant_id`,`starts_at`),
  KEY `appointments_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `appointments_tenant_id_customer_id_index` (`tenant_id`,`customer_id`),
  KEY `appointments_tenant_id_branch_id_index` (`tenant_id`,`branch_id`),
  KEY `appointments_appointment_number_index` (`appointment_number`),
  CONSTRAINT `appointments_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `appointments_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `appointments` (`id`, `tenant_id`, `branch_id`, `customer_id`, `appointment_number`, `starts_at`, `ends_at`, `status`, `booking_source`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES ('1', '1', '1', '1', 'APT-2863C399', '2026-10-14 14:00:00', '2026-10-14 15:00:00', 'Confirmed', 'Reception', 'Customer requested organic shampoo prep.', '2', '2026-10-12 14:08:06', '2026-10-12 14:08:06');

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `entity_type` varchar(100) NOT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_tenant_id_entity_type_entity_id_index` (`tenant_id`,`entity_type`,`entity_id`),
  KEY `audit_logs_tenant_id_action_index` (`tenant_id`,`action`),
  KEY `audit_logs_tenant_id_created_at_index` (`tenant_id`,`created_at`),
  CONSTRAINT `audit_logs_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('1', '1', '1', 'user_login', 'User', '1', NULL, '{\"ip\":\"127.0.0.1\",\"user_agent\":\"GuzzleHttp\\/8\"}', '127.0.0.1', 'GuzzleHttp/8', '2026-10-12 15:21:26');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('2', '1', '2', 'user_login', 'User', '2', NULL, '{\"ip\":\"127.0.0.1\",\"user_agent\":\"GuzzleHttp\\/8\"}', '127.0.0.1', 'GuzzleHttp/8', '2026-10-12 15:21:26');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('3', '1', '1', 'user_login', 'User', '1', NULL, '{\"ip\":\"127.0.0.1\",\"user_agent\":\"GuzzleHttp\\/8\"}', '127.0.0.1', 'GuzzleHttp/8', '2026-10-12 15:21:40');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('4', '1', '2', 'user_login', 'User', '2', NULL, '{\"ip\":\"127.0.0.1\",\"user_agent\":\"GuzzleHttp\\/8\"}', '127.0.0.1', 'GuzzleHttp/8', '2026-10-12 15:21:40');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('5', '1', '1', 'pos_sale_completed', 'Sale', '1', NULL, '{\"invoice_number\":\"INV-2026-1001\",\"total_amount\":2120.8,\"paid_amount\":2134,\"items_count\":2,\"customer_id\":1}', '127.0.0.1', 'Symfony', '2026-10-12 16:11:35');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('6', '1', '1', 'user_login', 'User', '1', NULL, '{\"ip\":\"127.0.0.1\",\"user_agent\":\"Mozilla\\/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit\\/537.36 (KHTML, like Gecko) Chrome\\/155.0.0.0 Safari\\/537.36 Edg\\/155.0.0.0\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 17:53:18');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('7', '1', '1', 'user_logout', 'User', '1', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 17:55:28');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('8', '1', '3', 'user_login', 'User', '3', NULL, '{\"ip\":\"127.0.0.1\",\"user_agent\":\"Mozilla\\/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit\\/537.36 (KHTML, like Gecko) Chrome\\/155.0.0.0 Safari\\/537.36 Edg\\/155.0.0.0\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-12 17:55:37');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('9', '1', NULL, 'payroll_executed', 'PayrollRun', '1', NULL, '{\"total_net\":9440,\"staff_count\":5}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', '2026-10-13 01:27:58');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('10', '1', NULL, 'staff_updated', 'Staff', '6', '{\"id\":6,\"tenant_id\":1,\"user_id\":null,\"first_name\":\"Elena\",\"last_name\":\"Rostova\",\"email\":\"elena.rostova@salon-alpha.fake\",\"phone\":\"+15559002850\",\"job_title\":\"Senior Stylist\",\"stylist_level_id\":2,\"individual_premium\":\"15.00\",\"bio\":null,\"color_code\":\"#EC4899\",\"is_active\":true,\"created_at\":\"2026-10-12T15:53:57.000000Z\",\"updated_at\":\"2026-10-12T15:53:57.000000Z\"}', '{\"id\":6,\"tenant_id\":1,\"user_id\":null,\"first_name\":\"Elena\",\"last_name\":\"Rostova\",\"email\":\"elena.rostova@salon-alpha.fake\",\"phone\":\"+15559002850\",\"job_title\":\"Master Stylist\",\"stylist_level_id\":3,\"individual_premium\":\"0.00\",\"bio\":\"{\\\"employee_code\\\":null,\\\"address\\\":null,\\\"employment_type\\\":\\\"Full-Time\\\",\\\"working_status\\\":\\\"Active\\\",\\\"commission_type\\\":\\\"percentage\\\",\\\"commission_rate\\\":40,\\\"commission_amount\\\":0}\",\"color_code\":\"#EC4899\",\"is_active\":true,\"created_at\":\"2026-10-12T15:53:57.000000Z\",\"updated_at\":\"2026-10-13T01:38:29.000000Z\",\"branches\":[{\"id\":1,\"tenant_id\":1,\"name\":\"Alpha Downtown\",\"address\":\"100 Glamour Blvd, Suite 101, Metropolis\",\"phone\":\"+15551112223\",\"email\":\"downtown@salonalpha.fake\",\"is_main_branch\":true,\"status\":\"active\",\"created_at\":\"2026-10-12T14:08:06.000000Z\",\"updated_at\":\"2026-10-12T14:08:06.000000Z\",\"pivot\":{\"staff_id\":6,\"branch_id\":1,\"is_primary\":1,\"created_at\":\"2026-10-12T15:53:57.000000Z\",\"updated_at\":\"2026-10-13T01:38:29.000000Z\"}},{\"id\":2,\"tenant_id\":1,\"name\":\"Alpha Uptown\",\"address\":\"450 North Avenue, Uptown\",\"phone\":\"+15551112224\",\"email\":\"uptown@salonalpha.fake\",\"is_main_branch\":false,\"status\":\"active\",\"created_at\":\"2026-10-12T14:08:06.000000Z\",\"updated_at\":\"2026-10-12T14:08:06.000000Z\",\"pivot\":{\"staff_id\":6,\"branch_id\":2,\"is_primary\":0,\"created_at\":\"2026-10-13T01:38:29.000000Z\",\"updated_at\":\"2026-10-13T01:38:29.000000Z\"}}],\"stylist_level\":{\"id\":3,\"tenant_id\":1,\"name\":\"Master Stylist\",\"code\":\"MASTER\",\"default_premium\":\"30.00\",\"description\":\"Celebrity hair artisan & international styling director\",\"sort_order\":3,\"is_active\":true,\"created_at\":\"2026-10-12T15:53:57.000000Z\",\"updated_at\":\"2026-10-12T15:53:57.000000Z\"}}', '127.0.0.1', 'Symfony', '2026-10-13 01:38:29');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('11', '1', NULL, 'staff_deactivated', 'Staff', '6', '{\"is_active\":true}', '{\"is_active\":false}', '127.0.0.1', 'Symfony', '2026-10-13 01:38:43');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('12', '1', NULL, 'staff_activated', 'Staff', '6', '{\"is_active\":false}', '{\"is_active\":true}', '127.0.0.1', 'Symfony', '2026-10-13 01:38:47');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('13', '1', '1', 'finance_settings_updated', 'TenantSetting', '1', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":25,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:03:46+00:00\",\"effective_date\":\"2026-10-13\"}', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":28,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:03:46+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', '127.0.0.1', 'Symfony', '2026-10-13 02:03:46');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('14', '1', '1', 'finance_settings_updated', 'TenantSetting', '1', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":28,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:03:46+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":25,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:03:46+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', '127.0.0.1', 'Symfony', '2026-10-13 02:03:46');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('15', '1', '1', 'finance_settings_updated', 'TenantSetting', '1', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":25,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:03:46+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":28,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:04:16+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:04:16+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', '127.0.0.1', 'Symfony', '2026-10-13 02:04:16');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('16', '1', '1', 'finance_settings_updated', 'TenantSetting', '1', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":28,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:04:16+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:04:16+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":25,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:04:16+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:04:16+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', '127.0.0.1', 'Symfony', '2026-10-13 02:04:16');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('17', '1', '1', 'finance_settings_updated', 'TenantSetting', '1', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":25,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:04:16+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:04:16+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":28,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:04:43+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:04:43+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:04:16+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', '127.0.0.1', 'Symfony', '2026-10-13 02:04:43');
INSERT INTO `audit_logs` (`id`, `tenant_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`) VALUES ('18', '1', '1', 'finance_settings_updated', 'TenantSetting', '1', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":28,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:04:43+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:04:43+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:04:16+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":25,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:04:43+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:04:43+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:04:16+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', '127.0.0.1', 'Symfony', '2026-10-13 02:04:43');

DROP TABLE IF EXISTS `branch_stock`;
CREATE TABLE `branch_stock` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `current_stock` int(11) NOT NULL DEFAULT 0,
  `reserved_stock` int(11) NOT NULL DEFAULT 0,
  `alert_threshold` int(11) NOT NULL DEFAULT 5,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branch_stock_tenant_id_branch_id_product_id_unique` (`tenant_id`,`branch_id`,`product_id`),
  KEY `branch_stock_branch_id_foreign` (`branch_id`),
  KEY `branch_stock_product_id_foreign` (`product_id`),
  KEY `branch_stock_tenant_id_branch_id_index` (`tenant_id`,`branch_id`),
  CONSTRAINT `branch_stock_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `branch_stock_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `branch_stock_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `branch_stock` (`id`, `tenant_id`, `branch_id`, `product_id`, `current_stock`, `reserved_stock`, `alert_threshold`, `created_at`, `updated_at`) VALUES ('1', '1', '1', '1', '49', '0', '5', '2026-10-12 14:08:06', '2026-10-12 16:11:35');
INSERT INTO `branch_stock` (`id`, `tenant_id`, `branch_id`, `product_id`, `current_stock`, `reserved_stock`, `alert_threshold`, `created_at`, `updated_at`) VALUES ('2', '2', '3', '2', '30', '0', '5', '2026-10-12 14:08:07', '2026-10-12 14:08:07');
INSERT INTO `branch_stock` (`id`, `tenant_id`, `branch_id`, `product_id`, `current_stock`, `reserved_stock`, `alert_threshold`, `created_at`, `updated_at`) VALUES ('3', '1', '1', '3', '25', '0', '5', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `branch_stock` (`id`, `tenant_id`, `branch_id`, `product_id`, `current_stock`, `reserved_stock`, `alert_threshold`, `created_at`, `updated_at`) VALUES ('4', '1', '1', '4', '25', '0', '5', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `branch_stock` (`id`, `tenant_id`, `branch_id`, `product_id`, `current_stock`, `reserved_stock`, `alert_threshold`, `created_at`, `updated_at`) VALUES ('5', '1', '1', '5', '25', '0', '5', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `branch_stock` (`id`, `tenant_id`, `branch_id`, `product_id`, `current_stock`, `reserved_stock`, `alert_threshold`, `created_at`, `updated_at`) VALUES ('6', '1', '1', '6', '25', '0', '5', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `branch_stock` (`id`, `tenant_id`, `branch_id`, `product_id`, `current_stock`, `reserved_stock`, `alert_threshold`, `created_at`, `updated_at`) VALUES ('7', '2', '3', '7', '25', '0', '5', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `branch_stock` (`id`, `tenant_id`, `branch_id`, `product_id`, `current_stock`, `reserved_stock`, `alert_threshold`, `created_at`, `updated_at`) VALUES ('8', '2', '3', '8', '25', '0', '5', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `branch_stock` (`id`, `tenant_id`, `branch_id`, `product_id`, `current_stock`, `reserved_stock`, `alert_threshold`, `created_at`, `updated_at`) VALUES ('9', '2', '3', '9', '25', '0', '5', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `branch_stock` (`id`, `tenant_id`, `branch_id`, `product_id`, `current_stock`, `reserved_stock`, `alert_threshold`, `created_at`, `updated_at`) VALUES ('10', '2', '3', '10', '25', '0', '5', '2026-10-12 15:53:58', '2026-10-12 15:53:58');

DROP TABLE IF EXISTS `branches`;
CREATE TABLE `branches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `is_main_branch` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `branches_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `branches_status_index` (`status`),
  CONSTRAINT `branches_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `branches` (`id`, `tenant_id`, `name`, `address`, `phone`, `email`, `is_main_branch`, `status`, `created_at`, `updated_at`) VALUES ('1', '1', 'Alpha Downtown', '100 Glamour Blvd, Suite 101, Metropolis', '+15551112223', 'downtown@salonalpha.fake', '1', 'active', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `branches` (`id`, `tenant_id`, `name`, `address`, `phone`, `email`, `is_main_branch`, `status`, `created_at`, `updated_at`) VALUES ('2', '1', 'Alpha Uptown', '450 North Avenue, Uptown', '+15551112224', 'uptown@salonalpha.fake', '0', 'active', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `branches` (`id`, `tenant_id`, `name`, `address`, `phone`, `email`, `is_main_branch`, `status`, `created_at`, `updated_at`) VALUES ('3', '2', 'Beta Main Wellness Center', '77 Tranquil Way, Coastal Bay', '+15553334445', 'main@salonbeta.fake', '1', 'active', '2026-10-12 14:08:06', '2026-10-12 14:08:06');

DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `campaign_deliveries`;
CREATE TABLE `campaign_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `recipient` varchar(255) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'queued',
  `sent_at` datetime DEFAULT NULL,
  `opened_at` datetime DEFAULT NULL,
  `clicked_at` datetime DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `campaign_deliveries_customer_id_foreign` (`customer_id`),
  KEY `campaign_deliveries_campaign_id_status_index` (`campaign_id`,`status`),
  CONSTRAINT `campaign_deliveries_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_deliveries_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `campaigns`;
CREATE TABLE `campaigns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `channel` varchar(30) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `content` text NOT NULL,
  `target_audience` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`target_audience`)),
  `scheduled_at` datetime DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'draft',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `campaigns_created_by_foreign` (`created_by`),
  KEY `campaigns_tenant_id_status_index` (`tenant_id`,`status`),
  CONSTRAINT `campaigns_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campaigns_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cash_register_sessions`;
CREATE TABLE `cash_register_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `opened_at` datetime NOT NULL,
  `closed_at` datetime DEFAULT NULL,
  `opening_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `closing_balance` decimal(12,2) DEFAULT NULL,
  `actual_balance` decimal(12,2) DEFAULT NULL,
  `difference` decimal(12,2) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'open',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cash_register_sessions_branch_id_foreign` (`branch_id`),
  KEY `cash_register_sessions_user_id_foreign` (`user_id`),
  KEY `cash_register_sessions_tenant_id_branch_id_status_index` (`tenant_id`,`branch_id`,`status`),
  CONSTRAINT `cash_register_sessions_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cash_register_sessions_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cash_register_sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `commissions`;
CREATE TABLE `commissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned NOT NULL,
  `sale_item_id` bigint(20) unsigned DEFAULT NULL,
  `rate_percentage` decimal(5,2) DEFAULT NULL,
  `fixed_amount` decimal(12,2) DEFAULT NULL,
  `total_commission` decimal(12,2) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `commissions_staff_id_foreign` (`staff_id`),
  KEY `commissions_sale_id_foreign` (`sale_id`),
  KEY `commissions_sale_item_id_foreign` (`sale_item_id`),
  KEY `commissions_approved_by_foreign` (`approved_by`),
  KEY `commissions_tenant_id_staff_id_status_index` (`tenant_id`,`staff_id`,`status`),
  CONSTRAINT `commissions_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `commissions_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `commissions_sale_item_id_foreign` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `commissions_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `commissions_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `commissions` (`id`, `tenant_id`, `staff_id`, `sale_id`, `sale_item_id`, `rate_percentage`, `fixed_amount`, `total_commission`, `status`, `approved_by`, `paid_at`, `created_at`, `updated_at`) VALUES ('1', '1', '3', '1', '1', '10.00', NULL, '190.00', 'paid', NULL, '2026-10-13 01:27:58', '2026-10-12 16:11:35', '2026-10-13 01:27:58');

DROP TABLE IF EXISTS `customer_consents`;
CREATE TABLE `customer_consents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `consent_type` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content_hash` varchar(255) DEFAULT NULL,
  `agreed` tinyint(1) NOT NULL DEFAULT 1,
  `agreed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `signature_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_consents_customer_id_foreign` (`customer_id`),
  KEY `customer_consents_tenant_id_customer_id_index` (`tenant_id`,`customer_id`),
  CONSTRAINT `customer_consents_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_consents_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `customer_memberships`;
CREATE TABLE `customer_memberships` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `membership_plan_id` bigint(20) unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `price_paid` decimal(10,2) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `payment_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_memberships_customer_id_foreign` (`customer_id`),
  KEY `customer_memberships_membership_plan_id_foreign` (`membership_plan_id`),
  KEY `customer_memberships_payment_id_foreign` (`payment_id`),
  KEY `customer_memberships_tenant_id_customer_id_status_index` (`tenant_id`,`customer_id`,`status`),
  CONSTRAINT `customer_memberships_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_memberships_membership_plan_id_foreign` FOREIGN KEY (`membership_plan_id`) REFERENCES `membership_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_memberships_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_memberships_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `customer_packages`;
CREATE TABLE `customer_packages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `package_id` bigint(20) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned DEFAULT NULL,
  `total_sessions` int(11) NOT NULL DEFAULT 1,
  `used_sessions` int(11) NOT NULL DEFAULT 0,
  `remaining_sessions` int(11) NOT NULL DEFAULT 1,
  `expires_at` date DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_packages_customer_id_foreign` (`customer_id`),
  KEY `customer_packages_package_id_foreign` (`package_id`),
  KEY `customer_packages_sale_id_foreign` (`sale_id`),
  KEY `customer_packages_tenant_id_customer_id_status_index` (`tenant_id`,`customer_id`,`status`),
  CONSTRAINT `customer_packages_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_packages_package_id_foreign` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_packages_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_packages_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customer_packages` (`id`, `tenant_id`, `customer_id`, `package_id`, `sale_id`, `total_sessions`, `used_sessions`, `remaining_sessions`, `expires_at`, `status`, `created_at`, `updated_at`) VALUES ('1', '1', '1', '2', NULL, '5', '1', '4', '2027-02-09', 'active', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `customer_packages` (`id`, `tenant_id`, `customer_id`, `package_id`, `sale_id`, `total_sessions`, `used_sessions`, `remaining_sessions`, `expires_at`, `status`, `created_at`, `updated_at`) VALUES ('2', '2', '2', '4', NULL, '5', '1', '4', '2027-02-09', 'active', '2026-10-12 15:53:58', '2026-10-12 15:53:58');

DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customers_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `customers_tenant_id_phone_index` (`tenant_id`,`phone`),
  KEY `customers_tenant_id_email_index` (`tenant_id`,`email`),
  CONSTRAINT `customers_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customers` (`id`, `tenant_id`, `first_name`, `last_name`, `email`, `phone`, `gender`, `birth_date`, `notes`, `status`, `created_at`, `updated_at`) VALUES ('1', '1', 'Emma', 'Watson', 'emma.alpha@fakeclient.com', '+15559991111', 'female', NULL, NULL, 'active', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `customers` (`id`, `tenant_id`, `first_name`, `last_name`, `email`, `phone`, `gender`, `birth_date`, `notes`, `status`, `created_at`, `updated_at`) VALUES ('2', '2', 'Charlotte', 'Davis', 'charlotte.beta@fakeclient.com', '+15558882222', 'female', NULL, NULL, 'active', '2026-10-12 14:08:07', '2026-10-12 14:08:07');
INSERT INTO `customers` (`id`, `tenant_id`, `first_name`, `last_name`, `email`, `phone`, `gender`, `birth_date`, `notes`, `status`, `created_at`, `updated_at`) VALUES ('3', '1', 'zasadsvfd', 'Client', 'asadf@gmail.com', '12345', 'Female', NULL, 'eqwref', 'active', '2026-10-12 16:12:10', '2026-10-12 16:12:10');

DROP TABLE IF EXISTS `expense_categories`;
CREATE TABLE `expense_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expense_categories_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  CONSTRAINT `expense_categories_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `expenses`;
CREATE TABLE `expenses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `expense_category_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(30) NOT NULL DEFAULT 'Cash',
  `expense_date` date NOT NULL,
  `description` text NOT NULL,
  `receipt_path` varchar(255) DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expenses_branch_id_foreign` (`branch_id`),
  KEY `expenses_expense_category_id_foreign` (`expense_category_id`),
  KEY `expenses_approved_by_foreign` (`approved_by`),
  KEY `expenses_tenant_id_expense_date_index` (`tenant_id`,`expense_date`),
  CONSTRAINT `expenses_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `expenses_expense_category_id_foreign` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `expenses_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `files`;
CREATE TABLE `files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `filename` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(255) NOT NULL,
  `file_size` bigint(20) unsigned NOT NULL,
  `disk` varchar(255) NOT NULL DEFAULT 'local',
  `path` varchar(255) NOT NULL,
  `fileable_type` varchar(255) DEFAULT NULL,
  `fileable_id` bigint(20) unsigned DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `files_user_id_foreign` (`user_id`),
  KEY `files_fileable_type_fileable_id_index` (`fileable_type`,`fileable_id`),
  KEY `files_tenant_id_fileable_type_fileable_id_index` (`tenant_id`,`fileable_type`,`fileable_id`),
  CONSTRAINT `files_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `files_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `goods_receipts`;
CREATE TABLE `goods_receipts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `purchase_order_id` bigint(20) unsigned DEFAULT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `receipt_number` varchar(50) NOT NULL,
  `received_date` date NOT NULL,
  `received_by` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `goods_receipts_purchase_order_id_foreign` (`purchase_order_id`),
  KEY `goods_receipts_branch_id_foreign` (`branch_id`),
  KEY `goods_receipts_received_by_foreign` (`received_by`),
  KEY `goods_receipts_tenant_id_receipt_number_index` (`tenant_id`,`receipt_number`),
  CONSTRAINT `goods_receipts_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `goods_receipts_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `goods_receipts_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `goods_receipts_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `integration_settings`;
CREATE TABLE `integration_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `provider` varchar(50) NOT NULL,
  `credentials_encrypted` text DEFAULT NULL,
  `webhook_secret_encrypted` text DEFAULT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `integration_settings_tenant_id_provider_unique` (`tenant_id`,`provider`),
  CONSTRAINT `integration_settings_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `loyalty_movements`;
CREATE TABLE `loyalty_movements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `points` int(11) NOT NULL,
  `type` varchar(30) NOT NULL,
  `balance_after` int(11) NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `loyalty_movements_customer_id_foreign` (`customer_id`),
  KEY `loyalty_movements_tenant_id_customer_id_index` (`tenant_id`,`customer_id`),
  CONSTRAINT `loyalty_movements_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `loyalty_movements_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `loyalty_movements` (`id`, `tenant_id`, `customer_id`, `points`, `type`, `balance_after`, `reference_type`, `reference_id`, `notes`, `created_at`) VALUES ('1', '1', '1', '212', 'earn', '212', 'sale', '1', 'Points earned on sale INV-2026-1001', '2026-10-12 21:41:35');

DROP TABLE IF EXISTS `membership_plans`;
CREATE TABLE `membership_plans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_days` int(11) NOT NULL DEFAULT 30,
  `benefits_summary` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `membership_plans_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  CONSTRAINT `membership_plans_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('1', '0001_01_01_000000_create_users_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('2', '0001_01_01_000001_create_cache_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('3', '0001_01_01_000002_create_jobs_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('4', '2026_10_12_000001_add_phone_and_status_to_users_table', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('5', '2026_10_12_000002_create_saas_foundation_tables', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('6', '2026_10_12_000003_create_salon_operations_tables', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('7', '2026_10_12_000004_create_pos_and_finance_tables', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('8', '2026_10_12_000005_create_inventory_tables', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('9', '2026_10_12_000006_create_ai_and_marketing_tables', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('10', '2026_10_12_000007_create_system_admin_and_security_tables', '1');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES ('11', '2026_10_12_000008_create_dynamic_pos_pricing_and_packages_tables', '2');

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `tenant_id` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `notifications_tenant_id_read_at_index` (`tenant_id`,`read_at`),
  CONSTRAINT `notifications_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `offers`;
CREATE TABLE `offers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) NOT NULL,
  `discount_type` varchar(30) NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `min_spend` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_discount` decimal(10,2) DEFAULT NULL,
  `valid_from` datetime NOT NULL,
  `valid_until` datetime NOT NULL,
  `usage_limit` int(11) DEFAULT NULL,
  `times_used` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `offers_tenant_id_code_index` (`tenant_id`,`code`),
  KEY `offers_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  CONSTRAINT `offers_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `package_items`;
CREATE TABLE `package_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `package_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `package_items_package_id_foreign` (`package_id`),
  KEY `package_items_service_id_foreign` (`service_id`),
  KEY `package_items_tenant_id_package_id_index` (`tenant_id`,`package_id`),
  CONSTRAINT `package_items_package_id_foreign` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `package_items_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `package_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `package_items` (`id`, `tenant_id`, `package_id`, `service_id`, `quantity`, `created_at`, `updated_at`) VALUES ('1', '1', '1', '3', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `package_items` (`id`, `tenant_id`, `package_id`, `service_id`, `quantity`, `created_at`, `updated_at`) VALUES ('2', '1', '1', '5', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `package_items` (`id`, `tenant_id`, `package_id`, `service_id`, `quantity`, `created_at`, `updated_at`) VALUES ('3', '1', '2', '5', '5', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `package_items` (`id`, `tenant_id`, `package_id`, `service_id`, `quantity`, `created_at`, `updated_at`) VALUES ('4', '2', '3', '6', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `package_items` (`id`, `tenant_id`, `package_id`, `service_id`, `quantity`, `created_at`, `updated_at`) VALUES ('5', '2', '3', '8', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `package_items` (`id`, `tenant_id`, `package_id`, `service_id`, `quantity`, `created_at`, `updated_at`) VALUES ('6', '2', '4', '8', '5', '2026-10-12 15:53:58', '2026-10-12 15:53:58');

DROP TABLE IF EXISTS `package_redemptions`;
CREATE TABLE `package_redemptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `customer_package_id` bigint(20) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned DEFAULT NULL,
  `service_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned DEFAULT NULL,
  `redeemed_at` datetime NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `package_redemptions_customer_package_id_foreign` (`customer_package_id`),
  KEY `package_redemptions_sale_id_foreign` (`sale_id`),
  KEY `package_redemptions_service_id_foreign` (`service_id`),
  KEY `package_redemptions_staff_id_foreign` (`staff_id`),
  KEY `package_redemptions_tenant_id_customer_package_id_index` (`tenant_id`,`customer_package_id`),
  CONSTRAINT `package_redemptions_customer_package_id_foreign` FOREIGN KEY (`customer_package_id`) REFERENCES `customer_packages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `package_redemptions_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `package_redemptions_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `package_redemptions_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `package_redemptions_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `packages`;
CREATE TABLE `packages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(30) NOT NULL DEFAULT 'bundle',
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sessions_count` int(11) NOT NULL DEFAULT 1,
  `validity_days` int(11) NOT NULL DEFAULT 90,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `packages_tenant_id_type_is_active_index` (`tenant_id`,`type`,`is_active`),
  CONSTRAINT `packages_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `packages` (`id`, `tenant_id`, `name`, `type`, `price`, `sessions_count`, `validity_days`, `description`, `is_active`, `created_at`, `updated_at`) VALUES ('1', '1', 'Bridal Glow Luxury Package', 'bundle', '180.00', '1', '60', 'Complete bridal bundle: Balayage, Precision Cut, Hydra-Facial and Gel Nails.', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `packages` (`id`, `tenant_id`, `name`, `type`, `price`, `sessions_count`, `validity_days`, `description`, `is_active`, `created_at`, `updated_at`) VALUES ('2', '1', 'Prepaid 5-Session Hydra-Facial Treatment Package', 'prepaid', '250.00', '5', '180', 'Five prepaid luxury facial treatments. Save 25% with prepaid treatment passport.', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `packages` (`id`, `tenant_id`, `name`, `type`, `price`, `sessions_count`, `validity_days`, `description`, `is_active`, `created_at`, `updated_at`) VALUES ('3', '2', 'Bridal Glow Luxury Package', 'bundle', '180.00', '1', '60', 'Complete bridal bundle: Balayage, Precision Cut, Hydra-Facial and Gel Nails.', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `packages` (`id`, `tenant_id`, `name`, `type`, `price`, `sessions_count`, `validity_days`, `description`, `is_active`, `created_at`, `updated_at`) VALUES ('4', '2', 'Prepaid 5-Session Hydra-Facial Treatment Package', 'prepaid', '250.00', '5', '180', 'Five prepaid luxury facial treatments. Save 25% with prepaid treatment passport.', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `payment_allocations`;
CREATE TABLE `payment_allocations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` bigint(20) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `allocation_date` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_allocations_payment_id_foreign` (`payment_id`),
  KEY `payment_allocations_sale_id_foreign` (`sale_id`),
  CONSTRAINT `payment_allocations_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payment_allocations_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned NOT NULL,
  `payment_method` varchar(30) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `transaction_reference` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `payment_date` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payments_sale_id_foreign` (`sale_id`),
  KEY `payments_processed_by_foreign` (`processed_by`),
  KEY `payments_tenant_id_payment_date_index` (`tenant_id`,`payment_date`),
  CONSTRAINT `payments_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `payments` (`id`, `tenant_id`, `sale_id`, `payment_method`, `amount`, `transaction_reference`, `notes`, `processed_by`, `payment_date`, `created_at`, `updated_at`) VALUES ('1', '1', '1', 'Card', '2134.00', NULL, 'Processed by user #1', '1', '2026-10-12 16:11:35', '2026-10-12 16:11:35', '2026-10-12 16:11:35');

DROP TABLE IF EXISTS `payroll_items`;
CREATE TABLE `payroll_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payroll_run_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned NOT NULL,
  `base_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `commission_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `bonuses` decimal(12,2) NOT NULL DEFAULT 0.00,
  `deductions` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payroll_items_staff_id_foreign` (`staff_id`),
  KEY `payroll_items_payroll_run_id_staff_id_index` (`payroll_run_id`,`staff_id`),
  CONSTRAINT `payroll_items_payroll_run_id_foreign` FOREIGN KEY (`payroll_run_id`) REFERENCES `payroll_runs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payroll_items_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `payroll_items` (`id`, `payroll_run_id`, `staff_id`, `base_salary`, `commission_amount`, `bonuses`, `deductions`, `net_salary`, `notes`, `created_at`, `updated_at`) VALUES ('1', '1', '1', '1500.00', '450.00', '100.00', '110.00', '1940.00', 'Semi-monthly payroll calculation', '2026-10-13 01:27:58', '2026-10-13 01:27:58');
INSERT INTO `payroll_items` (`id`, `payroll_run_id`, `staff_id`, `base_salary`, `commission_amount`, `bonuses`, `deductions`, `net_salary`, `notes`, `created_at`, `updated_at`) VALUES ('2', '1', '3', '1500.00', '190.00', '100.00', '110.00', '1680.00', 'Semi-monthly payroll calculation', '2026-10-13 01:27:58', '2026-10-13 01:27:58');
INSERT INTO `payroll_items` (`id`, `payroll_run_id`, `staff_id`, `base_salary`, `commission_amount`, `bonuses`, `deductions`, `net_salary`, `notes`, `created_at`, `updated_at`) VALUES ('3', '1', '4', '1500.00', '450.00', '100.00', '110.00', '1940.00', 'Semi-monthly payroll calculation', '2026-10-13 01:27:58', '2026-10-13 01:27:58');
INSERT INTO `payroll_items` (`id`, `payroll_run_id`, `staff_id`, `base_salary`, `commission_amount`, `bonuses`, `deductions`, `net_salary`, `notes`, `created_at`, `updated_at`) VALUES ('4', '1', '5', '1500.00', '450.00', '100.00', '110.00', '1940.00', 'Semi-monthly payroll calculation', '2026-10-13 01:27:58', '2026-10-13 01:27:58');
INSERT INTO `payroll_items` (`id`, `payroll_run_id`, `staff_id`, `base_salary`, `commission_amount`, `bonuses`, `deductions`, `net_salary`, `notes`, `created_at`, `updated_at`) VALUES ('5', '1', '6', '1500.00', '450.00', '100.00', '110.00', '1940.00', 'Semi-monthly payroll calculation', '2026-10-13 01:27:58', '2026-10-13 01:27:58');

DROP TABLE IF EXISTS `payroll_runs`;
CREATE TABLE `payroll_runs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `total_gross` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_net` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_deductions` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'draft',
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payroll_runs_processed_by_foreign` (`processed_by`),
  KEY `payroll_runs_tenant_id_status_index` (`tenant_id`,`status`),
  CONSTRAINT `payroll_runs_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payroll_runs_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `payroll_runs` (`id`, `tenant_id`, `period_start`, `period_end`, `total_gross`, `total_net`, `total_deductions`, `status`, `processed_by`, `processed_at`, `created_at`, `updated_at`) VALUES ('1', '1', '2026-10-01', '2026-10-13', '9990.00', '9440.00', '550.00', 'finalized', '1', '2026-10-13 01:27:58', '2026-10-13 01:27:58', '2026-10-13 01:27:58');

DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `display_name` varchar(150) NOT NULL,
  `module` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_unique` (`name`),
  KEY `permissions_module_index` (`module`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('1', 'dashboard.view', 'View Dashboard', 'dashboard', 'Allows user to View Dashboard', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('2', 'appointments.view', 'View Appointments', 'appointments', 'Allows user to View Appointments', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('3', 'appointments.create', 'Create Appointments', 'appointments', 'Allows user to Create Appointments', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('4', 'appointments.update', 'Update Appointments', 'appointments', 'Allows user to Update Appointments', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('5', 'appointments.cancel', 'Cancel Appointments', 'appointments', 'Allows user to Cancel Appointments', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('6', 'customers.view', 'View Customers', 'customers', 'Allows user to View Customers', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('7', 'customers.create', 'Create Customers', 'customers', 'Allows user to Create Customers', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('8', 'customers.update', 'Update Customers', 'customers', 'Allows user to Update Customers', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('9', 'customers.delete', 'Delete Customers', 'customers', 'Allows user to Delete Customers', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('10', 'services.view', 'View Services', 'services', 'Allows user to View Services', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('11', 'services.manage', 'Manage Services & Categories', 'services', 'Allows user to Manage Services & Categories', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('12', 'staff.view', 'View Staff', 'staff', 'Allows user to View Staff', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('13', 'staff.manage', 'Manage Staff & Schedules', 'staff', 'Allows user to Manage Staff & Schedules', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('14', 'pos.access', 'Access POS Register', 'pos', 'Allows user to Access POS Register', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('15', 'pos.checkout', 'Process Checkout & Sales', 'pos', 'Allows user to Process Checkout & Sales', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('16', 'pos.refund', 'Process Refunds', 'pos', 'Allows user to Process Refunds', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('17', 'finance.view_reports', 'View Financial Reports', 'finance', 'Allows user to View Financial Reports', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('18', 'finance.expenses', 'Manage Expenses', 'finance', 'Allows user to Manage Expenses', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('19', 'finance.payroll', 'Manage Payroll & Commissions', 'finance', 'Allows user to Manage Payroll & Commissions', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('20', 'inventory.view', 'View Stock Levels', 'inventory', 'Allows user to View Stock Levels', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('21', 'inventory.manage', 'Manage Products & Purchase Orders', 'inventory', 'Allows user to Manage Products & Purchase Orders', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('22', 'inventory.adjust', 'Adjust Stock & Movements', 'inventory', 'Allows user to Adjust Stock & Movements', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('23', 'ai.configure', 'Configure AI Agents & Prompts', 'ai', 'Allows user to Configure AI Agents & Prompts', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('24', 'ai.conversations', 'View AI Conversations & Audits', 'ai', 'Allows user to View AI Conversations & Audits', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('25', 'settings.manage', 'Manage Salon Settings & Branches', 'settings', 'Allows user to Manage Salon Settings & Branches', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `permissions` (`id`, `name`, `display_name`, `module`, `description`, `created_at`, `updated_at`) VALUES ('26', 'settings.roles', 'Manage Roles & Permissions', 'settings', 'Allows user to Manage Roles & Permissions', '2026-10-12 14:08:05', '2026-10-12 14:08:05');

DROP TABLE IF EXISTS `product_categories`;
CREATE TABLE `product_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_categories_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  CONSTRAINT `product_categories_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `product_categories` (`id`, `tenant_id`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES ('1', '1', 'Hair Care', 'Organic shampoos and serums', '1', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `product_categories` (`id`, `tenant_id`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES ('2', '2', 'Essential Oils', 'Pure lavender and eucalyptus extracts', '1', '2026-10-12 14:08:07', '2026-10-12 14:08:07');
INSERT INTO `product_categories` (`id`, `tenant_id`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES ('3', '1', 'Hair Care Retail', 'Premium professional salon formulas', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `product_categories` (`id`, `tenant_id`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES ('4', '2', 'Hair Care Retail', 'Premium professional salon formulas', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `supplier_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `type` varchar(30) NOT NULL DEFAULT 'retail',
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `min_stock_alert` int(11) NOT NULL DEFAULT 5,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `products_category_id_foreign` (`category_id`),
  KEY `products_supplier_id_foreign` (`supplier_id`),
  KEY `products_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  KEY `products_tenant_id_sku_index` (`tenant_id`,`sku`),
  KEY `products_tenant_id_barcode_index` (`tenant_id`,`barcode`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `products_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `products_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `type`, `unit_price`, `cost_price`, `min_stock_alert`, `is_active`, `created_at`, `updated_at`) VALUES ('1', '1', '1', NULL, 'Organic Argan Shampoo 250ml', 'ALPHA-SHAMP-001', NULL, NULL, 'retail', '28.00', '12.00', '5', '1', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `type`, `unit_price`, `cost_price`, `min_stock_alert`, `is_active`, `created_at`, `updated_at`) VALUES ('2', '2', '2', NULL, 'Lavender Calming Oil 100ml', 'BETA-OIL-001', NULL, NULL, 'both', '45.00', '18.00', '5', '1', '2026-10-12 14:08:07', '2026-10-12 14:08:07');
INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `type`, `unit_price`, `cost_price`, `min_stock_alert`, `is_active`, `created_at`, `updated_at`) VALUES ('3', '1', '3', NULL, 'Botanical Keratin Shampoo', 'BKS-100', NULL, NULL, 'retail', '28.00', '10.00', '5', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `type`, `unit_price`, `cost_price`, `min_stock_alert`, `is_active`, `created_at`, `updated_at`) VALUES ('4', '1', '3', NULL, 'Moroccan Argan Hair Serum', 'MAHS-200', NULL, NULL, 'retail', '36.00', '12.00', '5', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `type`, `unit_price`, `cost_price`, `min_stock_alert`, `is_active`, `created_at`, `updated_at`) VALUES ('5', '1', '3', NULL, 'Illuminating Vitamin C Elixir', 'IVCE-300', NULL, NULL, 'retail', '48.00', '16.00', '5', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `type`, `unit_price`, `cost_price`, `min_stock_alert`, `is_active`, `created_at`, `updated_at`) VALUES ('6', '1', '3', NULL, 'Silk Smoothing Conditioner', 'SSC-400', NULL, NULL, 'retail', '26.00', '9.00', '5', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `type`, `unit_price`, `cost_price`, `min_stock_alert`, `is_active`, `created_at`, `updated_at`) VALUES ('7', '2', '4', NULL, 'Botanical Keratin Shampoo', 'BKS-100', NULL, NULL, 'retail', '28.00', '10.00', '5', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `type`, `unit_price`, `cost_price`, `min_stock_alert`, `is_active`, `created_at`, `updated_at`) VALUES ('8', '2', '4', NULL, 'Moroccan Argan Hair Serum', 'MAHS-200', NULL, NULL, 'retail', '36.00', '12.00', '5', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `type`, `unit_price`, `cost_price`, `min_stock_alert`, `is_active`, `created_at`, `updated_at`) VALUES ('9', '2', '4', NULL, 'Illuminating Vitamin C Elixir', 'IVCE-300', NULL, NULL, 'retail', '48.00', '16.00', '5', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `type`, `unit_price`, `cost_price`, `min_stock_alert`, `is_active`, `created_at`, `updated_at`) VALUES ('10', '2', '4', NULL, 'Silk Smoothing Conditioner', 'SSC-400', NULL, NULL, 'retail', '26.00', '9.00', '5', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');

DROP TABLE IF EXISTS `purchase_order_items`;
CREATE TABLE `purchase_order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `purchase_order_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `quantity_ordered` int(11) NOT NULL,
  `quantity_received` int(11) NOT NULL DEFAULT 0,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `purchase_order_items_product_id_foreign` (`product_id`),
  KEY `purchase_order_items_purchase_order_id_product_id_index` (`purchase_order_id`,`product_id`),
  CONSTRAINT `purchase_order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_order_items_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `purchase_orders`;
CREATE TABLE `purchase_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `supplier_id` bigint(20) unsigned NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `order_date` date NOT NULL,
  `expected_date` date DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `purchase_orders_branch_id_foreign` (`branch_id`),
  KEY `purchase_orders_supplier_id_foreign` (`supplier_id`),
  KEY `purchase_orders_created_by_foreign` (`created_by`),
  KEY `purchase_orders_tenant_id_order_number_index` (`tenant_id`,`order_number`),
  KEY `purchase_orders_tenant_id_status_index` (`tenant_id`,`status`),
  CONSTRAINT `purchase_orders_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchase_orders_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_orders_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `refunds`;
CREATE TABLE `refunds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned NOT NULL,
  `payment_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reason` text DEFAULT NULL,
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `refund_date` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `refunds_sale_id_foreign` (`sale_id`),
  KEY `refunds_payment_id_foreign` (`payment_id`),
  KEY `refunds_processed_by_foreign` (`processed_by`),
  KEY `refunds_tenant_id_sale_id_index` (`tenant_id`,`sale_id`),
  CONSTRAINT `refunds_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `refunds_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `refunds_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `refunds_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `resources`;
CREATE TABLE `resources` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `quantity` smallint(5) unsigned NOT NULL DEFAULT 1,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `resources_branch_id_foreign` (`branch_id`),
  KEY `resources_tenant_id_branch_id_is_active_index` (`tenant_id`,`branch_id`,`is_active`),
  CONSTRAINT `resources_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `resources_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `role_permission`;
CREATE TABLE `role_permission` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_permission_role_id_permission_id_unique` (`role_id`,`permission_id`),
  KEY `role_permission_permission_id_foreign` (`permission_id`),
  CONSTRAINT `role_permission_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permission_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('1', '1', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('2', '1', '2', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('3', '1', '3', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('4', '1', '4', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('5', '1', '5', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('6', '1', '6', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('7', '1', '7', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('8', '1', '8', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('9', '1', '9', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('10', '1', '10', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('11', '1', '11', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('12', '1', '12', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('13', '1', '13', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('14', '1', '14', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('15', '1', '15', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('16', '1', '16', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('17', '1', '17', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('18', '1', '18', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('19', '1', '19', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('20', '1', '20', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('21', '1', '21', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('22', '1', '22', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('23', '1', '23', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('24', '1', '24', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('25', '1', '25', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('26', '1', '26', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('27', '2', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('28', '2', '2', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('29', '2', '3', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('30', '2', '4', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('31', '2', '5', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('32', '2', '6', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('33', '2', '7', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('34', '2', '8', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('35', '2', '10', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('36', '2', '12', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('37', '2', '13', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('38', '2', '14', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('39', '2', '15', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('40', '2', '20', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('41', '2', '21', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('42', '2', '22', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('43', '3', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('44', '3', '2', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('45', '3', '3', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('46', '3', '4', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('47', '3', '5', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('48', '3', '6', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('49', '3', '7', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('50', '3', '8', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('51', '3', '10', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('52', '3', '12', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('53', '3', '14', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('54', '3', '15', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('55', '4', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('56', '4', '14', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('57', '4', '15', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('58', '4', '6', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('59', '5', '2', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('60', '5', '6', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('61', '5', '10', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('62', '6', '2', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('63', '6', '6', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('64', '6', '10', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('65', '7', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('66', '7', '17', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('67', '7', '18', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('68', '7', '19', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('69', '8', '2', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `role_permission` (`id`, `role_id`, `permission_id`, `created_at`, `updated_at`) VALUES ('70', '8', '10', '2026-10-12 14:08:05', '2026-10-12 14:08:05');

DROP TABLE IF EXISTS `role_user`;
CREATE TABLE `role_user` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_user_tenant_id_user_id_role_id_unique` (`tenant_id`,`user_id`,`role_id`),
  KEY `role_user_user_id_foreign` (`user_id`),
  KEY `role_user_role_id_foreign` (`role_id`),
  KEY `role_user_tenant_id_user_id_index` (`tenant_id`,`user_id`),
  CONSTRAINT `role_user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_user_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `role_user` (`id`, `tenant_id`, `user_id`, `role_id`, `created_at`, `updated_at`) VALUES ('1', '1', '2', '1', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `role_user` (`id`, `tenant_id`, `user_id`, `role_id`, `created_at`, `updated_at`) VALUES ('2', '2', '4', '1', '2026-10-12 14:08:07', '2026-10-12 14:08:07');

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `display_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `roles_tenant_id_name_index` (`tenant_id`,`name`),
  CONSTRAINT `roles_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `tenant_id`, `name`, `display_name`, `description`, `is_system`, `created_at`, `updated_at`) VALUES ('1', NULL, 'Salon Owner', 'Salon Owner', 'Complete administrative access to all salon operations, finance, and settings.', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `roles` (`id`, `tenant_id`, `name`, `display_name`, `description`, `is_system`, `created_at`, `updated_at`) VALUES ('2', NULL, 'Branch Manager', 'Branch Manager', 'Manage branch operations, appointments, staff schedules, and inventory.', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `roles` (`id`, `tenant_id`, `name`, `display_name`, `description`, `is_system`, `created_at`, `updated_at`) VALUES ('3', NULL, 'Receptionist', 'Receptionist', 'Handles appointment bookings, check-in, customer profiles, and checkout.', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `roles` (`id`, `tenant_id`, `name`, `display_name`, `description`, `is_system`, `created_at`, `updated_at`) VALUES ('4', NULL, 'Cashier', 'Cashier', 'POS billing, invoice management, cash register opening/closing.', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `roles` (`id`, `tenant_id`, `name`, `display_name`, `description`, `is_system`, `created_at`, `updated_at`) VALUES ('5', NULL, 'Stylist', 'Stylist', 'View scheduled clients and services, treatment notes.', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `roles` (`id`, `tenant_id`, `name`, `display_name`, `description`, `is_system`, `created_at`, `updated_at`) VALUES ('6', NULL, 'Therapist', 'Therapist', 'View treatment bookings and customer consultation records.', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `roles` (`id`, `tenant_id`, `name`, `display_name`, `description`, `is_system`, `created_at`, `updated_at`) VALUES ('7', NULL, 'Accountant', 'Accountant', 'Access financial audits, expenses, sales reconciliation, and payroll.', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');
INSERT INTO `roles` (`id`, `tenant_id`, `name`, `display_name`, `description`, `is_system`, `created_at`, `updated_at`) VALUES ('8', NULL, 'Staff', 'Staff', 'Standard employee with view-only calendar access.', '1', '2026-10-12 14:08:05', '2026-10-12 14:08:05');

DROP TABLE IF EXISTS `rooms`;
CREATE TABLE `rooms` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `capacity` smallint(5) unsigned NOT NULL DEFAULT 1,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rooms_branch_id_foreign` (`branch_id`),
  KEY `rooms_tenant_id_branch_id_is_active_index` (`tenant_id`,`branch_id`,`is_active`),
  CONSTRAINT `rooms_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rooms_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `sale_item_charges`;
CREATE TABLE `sale_item_charges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `sale_item_id` bigint(20) unsigned NOT NULL,
  `description` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity` decimal(10,2) NOT NULL DEFAULT 1.00,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_item_charges_sale_item_id_foreign` (`sale_item_id`),
  KEY `sale_item_charges_created_by_foreign` (`created_by`),
  KEY `sale_item_charges_tenant_id_sale_item_id_index` (`tenant_id`,`sale_item_id`),
  CONSTRAINT `sale_item_charges_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sale_item_charges_sale_item_id_foreign` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sale_item_charges_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sale_item_charges` (`id`, `tenant_id`, `sale_item_id`, `description`, `amount`, `quantity`, `total_amount`, `created_by`, `created_at`, `updated_at`) VALUES ('1', '1', '1', 'Extra Colour Product', '1000.00', '1.00', '1000.00', '1', '2026-10-12 16:11:35', '2026-10-12 16:11:35');
INSERT INTO `sale_item_charges` (`id`, `tenant_id`, `sale_item_id`, `description`, `amount`, `quantity`, `total_amount`, `created_by`, `created_at`, `updated_at`) VALUES ('2', '1', '1', 'Extra Processing Time', '800.00', '1.00', '800.00', '1', '2026-10-12 16:11:35', '2026-10-12 16:11:35');

DROP TABLE IF EXISTS `sale_item_options`;
CREATE TABLE `sale_item_options` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `sale_item_id` bigint(20) unsigned NOT NULL,
  `group_name` varchar(255) NOT NULL,
  `option_name` varchar(255) NOT NULL,
  `price_adjustment` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_item_options_sale_item_id_foreign` (`sale_item_id`),
  KEY `sale_item_options_tenant_id_sale_item_id_index` (`tenant_id`,`sale_item_id`),
  CONSTRAINT `sale_item_options_sale_item_id_foreign` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sale_item_options_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sale_item_options` (`id`, `tenant_id`, `sale_item_id`, `group_name`, `option_name`, `price_adjustment`, `created_at`, `updated_at`) VALUES ('1', '1', '1', 'Hair Length', 'Long Hair', '25.00', '2026-10-12 16:11:35', '2026-10-12 16:11:35');

DROP TABLE IF EXISTS `sale_items`;
CREATE TABLE `sale_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) unsigned NOT NULL,
  `tenant_id` bigint(20) unsigned DEFAULT NULL,
  `item_type` varchar(30) NOT NULL,
  `item_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `method_name` varchar(255) DEFAULT NULL,
  `stylist_name` varchar(255) DEFAULT NULL,
  `stylist_premium` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity` decimal(10,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `snapshot_details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`snapshot_details`)),
  `staff_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_items_staff_id_foreign` (`staff_id`),
  KEY `sale_items_sale_id_staff_id_index` (`sale_id`,`staff_id`),
  KEY `sale_items_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `sale_items_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sale_items_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sale_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sale_items` (`id`, `sale_id`, `tenant_id`, `item_type`, `item_id`, `name`, `method_name`, `stylist_name`, `stylist_premium`, `quantity`, `unit_price`, `discount_amount`, `tax_rate`, `tax_amount`, `subtotal`, `total_amount`, `snapshot_details`, `staff_id`, `created_at`, `updated_at`) VALUES ('1', '1', '1', 'service', '3', 'Hair Colour', 'Full Hair Colour', 'Nishani Perera', '15.00', '1.00', '1900.00', '0.00', '10.00', '190.00', '1900.00', '2090.00', '{\"item_type\":\"service\",\"name\":\"Hair Colour\",\"breakdown\":{\"service_id\":3,\"service_name\":\"Hair Colour\",\"method\":{\"id\":1,\"name\":\"Full Hair Colour\",\"price\":60,\"duration\":90},\"starting_price\":60,\"options\":[{\"group_id\":1,\"group_name\":\"Hair Length\",\"value_id\":3,\"value_name\":\"Long Hair\",\"adjustment\":25}],\"options_total\":25,\"stylist\":{\"id\":3,\"name\":\"Nishani Perera\",\"level\":\"Senior Stylist\",\"premium\":15,\"rule_applied\":\"Individual Staff Premium\"},\"stylist_premium\":15,\"custom_charges\":[{\"description\":\"Extra Colour Product\",\"amount\":1000,\"quantity\":1,\"total_amount\":1000},{\"description\":\"Extra Processing Time\",\"amount\":800,\"quantity\":1,\"total_amount\":800}],\"custom_charges_total\":1800,\"configured_price\":100,\"final_service_price\":1900,\"tax_rate\":10,\"tax_amount\":190,\"grand_total\":2090},\"method_name\":\"Full Hair Colour\",\"stylist_name\":\"Nishani Perera\",\"stylist_premium\":15}', '3', '2026-10-12 16:11:35', '2026-10-12 16:11:35');
INSERT INTO `sale_items` (`id`, `sale_id`, `tenant_id`, `item_type`, `item_id`, `name`, `method_name`, `stylist_name`, `stylist_premium`, `quantity`, `unit_price`, `discount_amount`, `tax_rate`, `tax_amount`, `subtotal`, `total_amount`, `snapshot_details`, `staff_id`, `created_at`, `updated_at`) VALUES ('2', '1', '1', 'product', '1', 'Organic Argan Shampoo 250ml', NULL, NULL, '0.00', '1.00', '28.00', '0.00', '10.00', '2.80', '28.00', '30.80', '{\"item_type\":\"product\",\"name\":\"Organic Argan Shampoo 250ml\",\"breakdown\":null,\"method_name\":null,\"stylist_name\":null,\"stylist_premium\":0}', NULL, '2026-10-12 16:11:35', '2026-10-12 16:11:35');

DROP TABLE IF EXISTS `sales`;
CREATE TABLE `sales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `appointment_id` bigint(20) unsigned DEFAULT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `change_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'completed',
  `payment_status` varchar(30) NOT NULL DEFAULT 'paid',
  `notes` text DEFAULT NULL,
  `cashier_id` bigint(20) unsigned DEFAULT NULL,
  `sale_date` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sales_branch_id_foreign` (`branch_id`),
  KEY `sales_customer_id_foreign` (`customer_id`),
  KEY `sales_appointment_id_foreign` (`appointment_id`),
  KEY `sales_cashier_id_foreign` (`cashier_id`),
  KEY `sales_tenant_id_sale_date_index` (`tenant_id`,`sale_date`),
  KEY `sales_tenant_id_invoice_number_index` (`tenant_id`,`invoice_number`),
  KEY `sales_tenant_id_payment_status_index` (`tenant_id`,`payment_status`),
  CONSTRAINT `sales_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_cashier_id_foreign` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sales` (`id`, `tenant_id`, `branch_id`, `customer_id`, `appointment_id`, `invoice_number`, `subtotal`, `discount_amount`, `tax_amount`, `total_amount`, `paid_amount`, `change_amount`, `status`, `payment_status`, `notes`, `cashier_id`, `sale_date`, `created_at`, `updated_at`) VALUES ('1', '1', '1', '1', NULL, 'INV-2026-1001', '1928.00', '0.00', '192.80', '2120.80', '2134.00', '13.20', 'completed', 'paid', 'Testing connected POS transaction', '1', '2026-10-12 16:11:35', '2026-10-12 16:11:35', '2026-10-12 16:11:35');

DROP TABLE IF EXISTS `service_categories`;
CREATE TABLE `service_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_categories_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  CONSTRAINT `service_categories_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `service_categories` (`id`, `tenant_id`, `name`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('1', '1', 'Hair Treatments', 'Precision cuts, color, and styling', '1', '1', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `service_categories` (`id`, `tenant_id`, `name`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('2', '2', 'Massage Therapies', 'Holistic and therapeutic massages', '1', '1', '2026-10-12 14:08:07', '2026-10-12 14:08:07');
INSERT INTO `service_categories` (`id`, `tenant_id`, `name`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('3', '1', 'Hair Services', 'Precision cuts, balayage, colours and blow-drys', '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_categories` (`id`, `tenant_id`, `name`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('4', '1', 'Skin & Facials', 'Hydra-radiance facials and botanical peels', '2', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_categories` (`id`, `tenant_id`, `name`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('5', '2', 'Hair Services', 'Precision cuts, balayage, colours and blow-drys', '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_categories` (`id`, `tenant_id`, `name`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('6', '2', 'Skin & Facials', 'Hydra-radiance facials and botanical peels', '2', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');

DROP TABLE IF EXISTS `service_methods`;
CREATE TABLE `service_methods` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `duration_minutes` smallint(5) unsigned NOT NULL DEFAULT 30,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_methods_service_id_foreign` (`service_id`),
  KEY `service_methods_tenant_id_service_id_is_active_index` (`tenant_id`,`service_id`,`is_active`),
  CONSTRAINT `service_methods_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_methods_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('1', '1', '3', 'Full Hair Colour', '60.00', '90', NULL, '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('2', '1', '3', 'Root Touch-Up', '40.00', '60', NULL, '2', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('3', '1', '3', 'Highlights', '75.00', '105', NULL, '3', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('4', '1', '3', 'Balayage', '100.00', '120', NULL, '4', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('5', '1', '5', 'Express Glow Facial', '45.00', '30', NULL, '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('6', '1', '5', 'Signature Deep Cleanse', '65.00', '60', NULL, '2', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('7', '1', '5', '24K Gold Luxury Infusion', '95.00', '75', NULL, '3', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('8', '2', '6', 'Full Hair Colour', '60.00', '90', NULL, '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('9', '2', '6', 'Root Touch-Up', '40.00', '60', NULL, '2', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('10', '2', '6', 'Highlights', '75.00', '105', NULL, '3', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('11', '2', '6', 'Balayage', '100.00', '120', NULL, '4', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('12', '2', '8', 'Express Glow Facial', '45.00', '30', NULL, '1', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('13', '2', '8', 'Signature Deep Cleanse', '65.00', '60', NULL, '2', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `service_methods` (`id`, `tenant_id`, `service_id`, `name`, `price`, `duration_minutes`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('14', '2', '8', '24K Gold Luxury Infusion', '95.00', '75', NULL, '3', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');

DROP TABLE IF EXISTS `service_option_groups`;
CREATE TABLE `service_option_groups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_option_groups_service_id_foreign` (`service_id`),
  KEY `service_option_groups_tenant_id_service_id_is_active_index` (`tenant_id`,`service_id`,`is_active`),
  CONSTRAINT `service_option_groups_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_option_groups_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `service_option_groups` (`id`, `tenant_id`, `service_id`, `name`, `is_required`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('1', '1', '3', 'Hair Length', '1', '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_option_groups` (`id`, `tenant_id`, `service_id`, `name`, `is_required`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('2', '1', '3', 'Hair Density', '0', '2', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_option_groups` (`id`, `tenant_id`, `service_id`, `name`, `is_required`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('3', '2', '6', 'Hair Length', '1', '1', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `service_option_groups` (`id`, `tenant_id`, `service_id`, `name`, `is_required`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('4', '2', '6', 'Hair Density', '0', '2', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');

DROP TABLE IF EXISTS `service_option_values`;
CREATE TABLE `service_option_values` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `group_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `price_adjustment` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_option_values_group_id_foreign` (`group_id`),
  KEY `service_option_values_tenant_id_group_id_is_active_index` (`tenant_id`,`group_id`,`is_active`),
  CONSTRAINT `service_option_values_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `service_option_groups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_option_values_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('1', '1', '1', 'Short Hair', '0.00', '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('2', '1', '1', 'Medium Hair', '12.00', '2', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('3', '1', '1', 'Long Hair', '25.00', '3', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('4', '1', '1', 'Extra Long Hair', '40.00', '4', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('5', '1', '2', 'Normal Density', '0.00', '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('6', '1', '2', 'Thick / Dense (+Extra Product)', '10.00', '2', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('7', '2', '3', 'Short Hair', '0.00', '1', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('8', '2', '3', 'Medium Hair', '12.00', '2', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('9', '2', '3', 'Long Hair', '25.00', '3', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('10', '2', '3', 'Extra Long Hair', '40.00', '4', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('11', '2', '4', 'Normal Density', '0.00', '1', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `service_option_values` (`id`, `tenant_id`, `group_id`, `name`, `price_adjustment`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('12', '2', '4', 'Thick / Dense (+Extra Product)', '10.00', '2', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');

DROP TABLE IF EXISTS `service_price_rules`;
CREATE TABLE `service_price_rules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned NOT NULL,
  `service_method_id` bigint(20) unsigned DEFAULT NULL,
  `stylist_level_id` bigint(20) unsigned DEFAULT NULL,
  `staff_id` bigint(20) unsigned DEFAULT NULL,
  `price_override` decimal(10,2) DEFAULT NULL,
  `premium_override` decimal(10,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_price_rules_service_id_foreign` (`service_id`),
  KEY `service_price_rules_service_method_id_foreign` (`service_method_id`),
  KEY `service_price_rules_stylist_level_id_foreign` (`stylist_level_id`),
  KEY `service_price_rules_staff_id_foreign` (`staff_id`),
  KEY `service_price_rules_tenant_id_service_id_is_active_index` (`tenant_id`,`service_id`,`is_active`),
  CONSTRAINT `service_price_rules_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_price_rules_service_method_id_foreign` FOREIGN KEY (`service_method_id`) REFERENCES `service_methods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_price_rules_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_price_rules_stylist_level_id_foreign` FOREIGN KEY (`stylist_level_id`) REFERENCES `stylist_levels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_price_rules_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_products`;
CREATE TABLE `service_products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `service_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `quantity_required` decimal(10,2) NOT NULL DEFAULT 1.00,
  `unit_of_measure` varchar(30) NOT NULL DEFAULT 'unit',
  `is_mandatory` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_products_product_id_foreign` (`product_id`),
  KEY `service_products_service_id_product_id_index` (`service_id`,`product_id`),
  CONSTRAINT `service_products_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_products_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `services`;
CREATE TABLE `services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `duration_minutes` smallint(5) unsigned NOT NULL DEFAULT 30,
  `buffer_time_before` smallint(5) unsigned NOT NULL DEFAULT 0,
  `buffer_time_after` smallint(5) unsigned NOT NULL DEFAULT 0,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `services_category_id_foreign` (`category_id`),
  KEY `services_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  KEY `services_tenant_id_category_id_index` (`tenant_id`,`category_id`),
  CONSTRAINT `services_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `services_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `services` (`id`, `tenant_id`, `category_id`, `name`, `description`, `duration_minutes`, `buffer_time_before`, `buffer_time_after`, `price`, `cost`, `is_active`, `created_at`, `updated_at`) VALUES ('1', '1', '1', 'Signature Haircut & Blowdry', 'Shampoo, cut, and signature blowout', '60', '0', '0', '75.00', '15.00', '1', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `services` (`id`, `tenant_id`, `category_id`, `name`, `description`, `duration_minutes`, `buffer_time_before`, `buffer_time_after`, `price`, `cost`, `is_active`, `created_at`, `updated_at`) VALUES ('2', '2', '2', 'Deep Tissue Aromatherapy Massage', '90-minute therapeutic massage with lavender oils', '90', '0', '0', '130.00', '30.00', '1', '2026-10-12 14:08:07', '2026-10-12 14:08:07');
INSERT INTO `services` (`id`, `tenant_id`, `category_id`, `name`, `description`, `duration_minutes`, `buffer_time_before`, `buffer_time_after`, `price`, `cost`, `is_active`, `created_at`, `updated_at`) VALUES ('3', '1', '3', 'Hair Colour', 'Full-spectrum organic salon colour treatment tailored to your tone.', '90', '0', '0', '60.00', '15.00', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `services` (`id`, `tenant_id`, `category_id`, `name`, `description`, `duration_minutes`, `buffer_time_before`, `buffer_time_after`, `price`, `cost`, `is_active`, `created_at`, `updated_at`) VALUES ('4', '1', '3', 'Precision Haircut & Style', 'Customized tailored cut, scalp cleanse and professional blow-dry finish.', '45', '0', '0', '35.00', '5.00', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `services` (`id`, `tenant_id`, `category_id`, `name`, `description`, `duration_minutes`, `buffer_time_before`, `buffer_time_after`, `price`, `cost`, `is_active`, `created_at`, `updated_at`) VALUES ('5', '1', '4', 'Hydra-Radiance Facial', 'Deep pore infusion, medical-grade antioxidant hydration and LED therapy.', '60', '0', '0', '65.00', '15.00', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `services` (`id`, `tenant_id`, `category_id`, `name`, `description`, `duration_minutes`, `buffer_time_before`, `buffer_time_after`, `price`, `cost`, `is_active`, `created_at`, `updated_at`) VALUES ('6', '2', '5', 'Hair Colour', 'Full-spectrum organic salon colour treatment tailored to your tone.', '90', '0', '0', '60.00', '15.00', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `services` (`id`, `tenant_id`, `category_id`, `name`, `description`, `duration_minutes`, `buffer_time_before`, `buffer_time_after`, `price`, `cost`, `is_active`, `created_at`, `updated_at`) VALUES ('7', '2', '5', 'Precision Haircut & Style', 'Customized tailored cut, scalp cleanse and professional blow-dry finish.', '45', '0', '0', '35.00', '5.00', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');
INSERT INTO `services` (`id`, `tenant_id`, `category_id`, `name`, `description`, `duration_minutes`, `buffer_time_before`, `buffer_time_after`, `price`, `cost`, `is_active`, `created_at`, `updated_at`) VALUES ('8', '2', '6', 'Hydra-Radiance Facial', 'Deep pore infusion, medical-grade antioxidant hydration and LED therapy.', '60', '0', '0', '65.00', '15.00', '1', '2026-10-12 15:53:58', '2026-10-12 15:53:58');

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('blij2kHadlkFa4OBXjaz8s5isPuOALyCK8rpkavg', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9444', 'eyJfdG9rZW4iOiJiWHFTaDh0bTFYRmR2MDVkcnFRZ3RyM1pCOG1HejFlN1VNQTlpWVF3IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwXC9vcGVyYXRpb25zXC9zdGFmZlwvNlwvZWRpdCIsInJvdXRlIjoib3BlcmF0aW9ucy5zdGFmZi5lZGl0In0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=', '1791855479');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('FyuTd3n1ChvTWCEKw4XuVzp5U7AtxjgozvtZycGn', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9444', 'eyJfdG9rZW4iOiI4OEVWaXpTa3hOOGkxbjZzM1B1NU1SM01UT29BeFpBT3dwV1dxRDc2IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwXC9vcGVyYXRpb25zXC9zdGFmZlwvNlwvZWRpdCIsInJvdXRlIjoib3BlcmF0aW9ucy5zdGFmZi5lZGl0In0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=', '1791855486');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('GN4DQH83eqZBQbyou75kDxcsAHw5xS0FriVDOFPW', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36 Edg/155.0.0.0', 'eyJfdG9rZW4iOiJCRnRwS0lST2doN0czYTA0ZnNxODVnbkRWTVdvUmk3UVg1aW5HdmN2IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwXC9ib29raW5nIiwicm91dGUiOiJib29raW5nLmluZGV4In0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=', '1791859568');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('IUOvAURhPtJJdWPOh2owZYatOqwFNC9EqvU3Nyao', NULL, '127.0.0.1', '', 'eyJfdG9rZW4iOiJVazNHbVZEVmg5WVVtT2lKQ2ZPeDdEd09ubGlQUXZoQ1hMRVNiNkJLIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwXC9vcGVyYXRpb25zXC9zdGFmZj90ZW5hbnRfaWQ9MiIsInJvdXRlIjoib3BlcmF0aW9ucy5zdGFmZiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', '1791855559');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('MwV88SP9vfv3Gl9p6h7irFQFmWG0SwspMoQTRKYk', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9444', 'eyJfdG9rZW4iOiJJT2lZYVRWc2FzMm95Z3ZxbGtMRDNpS0dGTjNhSHBxeUp6V2xNZ0FVIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwXC9vcGVyYXRpb25zXC9zdGFmZiIsInJvdXRlIjoib3BlcmF0aW9ucy5zdGFmZiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', '1791855468');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('QkL14nUYjXQ8fhdFp1axxb9KXgGVtV1dKAmedfzp', NULL, '127.0.0.1', '', 'eyJfdG9rZW4iOiI4UkFQTzJzODNXa1M1MnFOVmdzczBmdUF1QXlCSGdGRHdwOTI3YXp0IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwXC9vcGVyYXRpb25zXC9zdGFmZiIsInJvdXRlIjoib3BlcmF0aW9ucy5zdGFmZiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', '1791855549');

DROP TABLE IF EXISTS `staff`;
CREATE TABLE `staff` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `job_title` varchar(255) DEFAULT NULL,
  `stylist_level_id` bigint(20) unsigned DEFAULT NULL,
  `individual_premium` decimal(10,2) NOT NULL DEFAULT 0.00,
  `bio` text DEFAULT NULL,
  `color_code` varchar(20) NOT NULL DEFAULT '#4F46E5',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_user_id_foreign` (`user_id`),
  KEY `staff_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  KEY `staff_tenant_id_user_id_index` (`tenant_id`,`user_id`),
  KEY `staff_stylist_level_id_foreign` (`stylist_level_id`),
  CONSTRAINT `staff_stylist_level_id_foreign` FOREIGN KEY (`stylist_level_id`) REFERENCES `stylist_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `staff` (`id`, `tenant_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `job_title`, `stylist_level_id`, `individual_premium`, `bio`, `color_code`, `is_active`, `created_at`, `updated_at`) VALUES ('1', '1', '3', 'Sarah', 'Stylist', 'stylist@salonalpha.fake', '+15551110002', 'Master Hair Stylist', NULL, '0.00', NULL, '#10B981', '1', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `staff` (`id`, `tenant_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `job_title`, `stylist_level_id`, `individual_premium`, `bio`, `color_code`, `is_active`, `created_at`, `updated_at`) VALUES ('2', '2', NULL, 'Tom', 'Therapist', 'therapist@salonbeta.fake', '+15553330002', 'Licensed Massage Therapist', NULL, '0.00', NULL, '#6366F1', '1', '2026-10-12 14:08:07', '2026-10-12 14:08:07');
INSERT INTO `staff` (`id`, `tenant_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `job_title`, `stylist_level_id`, `individual_premium`, `bio`, `color_code`, `is_active`, `created_at`, `updated_at`) VALUES ('3', '1', NULL, 'Nishani', 'Perera', 'nishani.perera@salon-alpha.fake', '+15559001342', 'Senior Stylist', '2', '15.00', NULL, '#6366F1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff` (`id`, `tenant_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `job_title`, `stylist_level_id`, `individual_premium`, `bio`, `color_code`, `is_active`, `created_at`, `updated_at`) VALUES ('4', '1', NULL, 'Chamodi', 'Silva', 'chamodi.silva@salon-alpha.fake', '+15559008019', 'Junior Stylist', '1', '0.00', NULL, '#10B981', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff` (`id`, `tenant_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `job_title`, `stylist_level_id`, `individual_premium`, `bio`, `color_code`, `is_active`, `created_at`, `updated_at`) VALUES ('5', '1', NULL, 'Ruwani', 'Fernando', 'ruwani.fernando@salon-alpha.fake', '+15559009488', 'Master Stylist', '3', '30.00', NULL, '#F59E0B', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff` (`id`, `tenant_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `job_title`, `stylist_level_id`, `individual_premium`, `bio`, `color_code`, `is_active`, `created_at`, `updated_at`) VALUES ('6', '1', NULL, 'Elena', 'Rostova', 'elena.rostova@salon-alpha.fake', '+15559002850', 'Master Stylist', '3', '0.00', '{\"employee_code\":null,\"address\":null,\"employment_type\":\"Full-Time\",\"working_status\":\"Active\",\"commission_type\":\"percentage\",\"commission_rate\":40,\"commission_amount\":0}', '#EC4899', '1', '2026-10-12 15:53:57', '2026-10-13 01:38:47');
INSERT INTO `staff` (`id`, `tenant_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `job_title`, `stylist_level_id`, `individual_premium`, `bio`, `color_code`, `is_active`, `created_at`, `updated_at`) VALUES ('7', '2', NULL, 'Nishani', 'Perera', 'nishani.perera@salon-beta.fake', '+15559009226', 'Senior Stylist', '5', '15.00', NULL, '#6366F1', '1', '2026-10-12 15:53:57', '2026-10-13 01:37:39');
INSERT INTO `staff` (`id`, `tenant_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `job_title`, `stylist_level_id`, `individual_premium`, `bio`, `color_code`, `is_active`, `created_at`, `updated_at`) VALUES ('8', '2', NULL, 'Chamodi', 'Silva', 'chamodi.silva@salon-beta.fake', '+15559004338', 'Junior Stylist', '4', '0.00', NULL, '#10B981', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff` (`id`, `tenant_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `job_title`, `stylist_level_id`, `individual_premium`, `bio`, `color_code`, `is_active`, `created_at`, `updated_at`) VALUES ('9', '2', NULL, 'Ruwani', 'Fernando', 'ruwani.fernando@salon-beta.fake', '+15559001973', 'Master Stylist', '6', '30.00', NULL, '#F59E0B', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff` (`id`, `tenant_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `job_title`, `stylist_level_id`, `individual_premium`, `bio`, `color_code`, `is_active`, `created_at`, `updated_at`) VALUES ('10', '2', NULL, 'Elena', 'Rostova', 'elena.rostova@salon-beta.fake', '+15559009097', 'Senior Stylist', '5', '15.00', NULL, '#EC4899', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');

DROP TABLE IF EXISTS `staff_attendance`;
CREATE TABLE `staff_attendance` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `work_date` date NOT NULL,
  `clock_in` time DEFAULT NULL,
  `clock_out` time DEFAULT NULL,
  `break_minutes` smallint(5) unsigned NOT NULL DEFAULT 0,
  `status` varchar(30) NOT NULL DEFAULT 'present',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_attendance_staff_id_foreign` (`staff_id`),
  KEY `staff_attendance_branch_id_foreign` (`branch_id`),
  KEY `staff_attendance_tenant_id_staff_id_work_date_index` (`tenant_id`,`staff_id`,`work_date`),
  CONSTRAINT `staff_attendance_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_attendance_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_attendance_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `staff_branches`;
CREATE TABLE `staff_branches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_branches_staff_id_branch_id_unique` (`staff_id`,`branch_id`),
  KEY `staff_branches_branch_id_foreign` (`branch_id`),
  CONSTRAINT `staff_branches_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_branches_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `staff_branches` (`id`, `staff_id`, `branch_id`, `is_primary`, `created_at`, `updated_at`) VALUES ('1', '1', '1', '1', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `staff_branches` (`id`, `staff_id`, `branch_id`, `is_primary`, `created_at`, `updated_at`) VALUES ('2', '2', '3', '1', '2026-10-12 14:08:07', '2026-10-12 14:08:07');
INSERT INTO `staff_branches` (`id`, `staff_id`, `branch_id`, `is_primary`, `created_at`, `updated_at`) VALUES ('3', '3', '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff_branches` (`id`, `staff_id`, `branch_id`, `is_primary`, `created_at`, `updated_at`) VALUES ('4', '4', '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff_branches` (`id`, `staff_id`, `branch_id`, `is_primary`, `created_at`, `updated_at`) VALUES ('5', '5', '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff_branches` (`id`, `staff_id`, `branch_id`, `is_primary`, `created_at`, `updated_at`) VALUES ('6', '6', '1', '1', '2026-10-12 15:53:57', '2026-10-13 01:38:29');
INSERT INTO `staff_branches` (`id`, `staff_id`, `branch_id`, `is_primary`, `created_at`, `updated_at`) VALUES ('7', '7', '3', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff_branches` (`id`, `staff_id`, `branch_id`, `is_primary`, `created_at`, `updated_at`) VALUES ('8', '8', '3', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff_branches` (`id`, `staff_id`, `branch_id`, `is_primary`, `created_at`, `updated_at`) VALUES ('9', '9', '3', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff_branches` (`id`, `staff_id`, `branch_id`, `is_primary`, `created_at`, `updated_at`) VALUES ('10', '10', '3', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `staff_branches` (`id`, `staff_id`, `branch_id`, `is_primary`, `created_at`, `updated_at`) VALUES ('11', '6', '2', '0', '2026-10-13 01:38:29', '2026-10-13 01:38:29');

DROP TABLE IF EXISTS `staff_leave`;
CREATE TABLE `staff_leave` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_leave_staff_id_foreign` (`staff_id`),
  KEY `staff_leave_approved_by_foreign` (`approved_by`),
  KEY `staff_leave_tenant_id_staff_id_status_index` (`tenant_id`,`staff_id`,`status`),
  CONSTRAINT `staff_leave_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_leave_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_leave_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `staff_schedules`;
CREATE TABLE `staff_schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `day_of_week` tinyint(3) unsigned NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_working` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_schedules_staff_id_foreign` (`staff_id`),
  KEY `staff_schedules_branch_id_foreign` (`branch_id`),
  KEY `staff_schedules_tenant_id_staff_id_day_of_week_index` (`tenant_id`,`staff_id`,`day_of_week`),
  CONSTRAINT `staff_schedules_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_schedules_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_schedules_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `staff_services`;
CREATE TABLE `staff_services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned NOT NULL,
  `custom_duration_minutes` smallint(5) unsigned DEFAULT NULL,
  `custom_price` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_services_staff_id_service_id_unique` (`staff_id`,`service_id`),
  KEY `staff_services_service_id_foreign` (`service_id`),
  CONSTRAINT `staff_services_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_services_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `staff_services` (`id`, `staff_id`, `service_id`, `custom_duration_minutes`, `custom_price`, `created_at`, `updated_at`) VALUES ('1', '1', '1', NULL, NULL, '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `staff_services` (`id`, `staff_id`, `service_id`, `custom_duration_minutes`, `custom_price`, `created_at`, `updated_at`) VALUES ('2', '2', '2', NULL, NULL, '2026-10-12 14:08:07', '2026-10-12 14:08:07');

DROP TABLE IF EXISTS `stock_movements`;
CREATE TABLE `stock_movements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `type` varchar(40) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_movements_branch_id_foreign` (`branch_id`),
  KEY `stock_movements_product_id_foreign` (`product_id`),
  KEY `stock_movements_user_id_foreign` (`user_id`),
  KEY `stock_movements_tenant_id_branch_id_product_id_index` (`tenant_id`,`branch_id`,`product_id`),
  KEY `stock_movements_tenant_id_created_at_index` (`tenant_id`,`created_at`),
  CONSTRAINT `stock_movements_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stock_movements` (`id`, `tenant_id`, `branch_id`, `product_id`, `type`, `quantity`, `unit_cost`, `reference_type`, `reference_id`, `notes`, `user_id`, `created_at`, `updated_at`) VALUES ('1', '1', '1', '1', 'purchase_receipt', '50', '12.00', 'initial_seed', '1', 'Initial warehouse batch', NULL, '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `stock_movements` (`id`, `tenant_id`, `branch_id`, `product_id`, `type`, `quantity`, `unit_cost`, `reference_type`, `reference_id`, `notes`, `user_id`, `created_at`, `updated_at`) VALUES ('2', '2', '3', '2', 'purchase_receipt', '30', '18.00', 'initial_seed', '1', 'Initial spa stock', NULL, '2026-10-12 14:08:07', '2026-10-12 14:08:07');
INSERT INTO `stock_movements` (`id`, `tenant_id`, `branch_id`, `product_id`, `type`, `quantity`, `unit_cost`, `reference_type`, `reference_id`, `notes`, `user_id`, `created_at`, `updated_at`) VALUES ('3', '1', '1', '1', 'sale', '-1', '12.00', 'sale', '1', 'POS Sale: INV-2026-1001', '1', '2026-10-12 16:11:35', '2026-10-12 16:11:35');

DROP TABLE IF EXISTS `stock_reservations`;
CREATE TABLE `stock_reservations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `reference_type` varchar(50) NOT NULL,
  `reference_id` bigint(20) unsigned NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `expires_at` datetime NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_reservations_branch_id_foreign` (`branch_id`),
  KEY `stock_reservations_product_id_foreign` (`product_id`),
  KEY `stock_reservations_tenant_id_branch_id_product_id_status_index` (`tenant_id`,`branch_id`,`product_id`,`status`),
  CONSTRAINT `stock_reservations_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_reservations_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_reservations_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `stylist_levels`;
CREATE TABLE `stylist_levels` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `default_premium` decimal(10,2) NOT NULL DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stylist_levels_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  CONSTRAINT `stylist_levels_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stylist_levels` (`id`, `tenant_id`, `name`, `code`, `default_premium`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('1', '1', 'Junior Stylist', 'JUNIOR', '0.00', 'Entry-level licensed stylist / technician', '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `stylist_levels` (`id`, `tenant_id`, `name`, `code`, `default_premium`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('2', '1', 'Senior Stylist', 'SENIOR', '15.00', '5+ years experience, expert in complex balayage & cuts', '2', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `stylist_levels` (`id`, `tenant_id`, `name`, `code`, `default_premium`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('3', '1', 'Master Stylist', 'MASTER', '30.00', 'Celebrity hair artisan & international styling director', '3', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `stylist_levels` (`id`, `tenant_id`, `name`, `code`, `default_premium`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('4', '2', 'Junior Stylist', 'JUNIOR', '0.00', 'Entry-level licensed stylist / technician', '1', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `stylist_levels` (`id`, `tenant_id`, `name`, `code`, `default_premium`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('5', '2', 'Senior Stylist', 'SENIOR', '15.00', '5+ years experience, expert in complex balayage & cuts', '2', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');
INSERT INTO `stylist_levels` (`id`, `tenant_id`, `name`, `code`, `default_premium`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ('6', '2', 'Master Stylist', 'MASTER', '30.00', 'Celebrity hair artisan & international styling director', '3', '1', '2026-10-12 15:53:57', '2026-10-12 15:53:57');

DROP TABLE IF EXISTS `suppliers`;
CREATE TABLE `suppliers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact_name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `tax_id` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `suppliers_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  CONSTRAINT `suppliers_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `tax_rates`;
CREATE TABLE `tax_rates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `rate_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tax_rates_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  CONSTRAINT `tax_rates_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `tenant_settings`;
CREATE TABLE `tenant_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `key` varchar(100) NOT NULL,
  `value` longtext DEFAULT NULL,
  `group` varchar(50) NOT NULL DEFAULT 'general',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_settings_tenant_id_key_unique` (`tenant_id`,`key`),
  KEY `tenant_settings_tenant_id_group_index` (`tenant_id`,`group`),
  CONSTRAINT `tenant_settings_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tenant_settings` (`id`, `tenant_id`, `key`, `value`, `group`, `created_at`, `updated_at`) VALUES ('1', '1', 'finance_policy_configuration', '{\"currency\":\"USD\",\"financial_year_start\":1,\"default_tax_rate\":8.5,\"tax_inclusive_pricing\":false,\"invoice_prefix\":\"INV-2026-\",\"payment_terms_days\":0,\"decimal_precision\":2,\"rounding_policy\":\"half_up\",\"payment_methods\":[\"Cash\",\"Credit Card\",\"Debit Card\",\"Bank Transfer\",\"Store Credit\"],\"default_payment_status\":\"paid\",\"expense_approval_threshold\":250,\"commission_enabled\":true,\"default_commission_method\":\"percentage\",\"default_commission_rate\":25,\"commission_calculation_basis\":\"after_discount\",\"commission_trigger\":\"payment_collected\",\"commission_approval_required\":true,\"commission_payout_frequency\":\"semi_monthly\",\"refund_adjustment_policy\":\"clawback_full\",\"treatment_of_discounts\":\"deduct_from_basis\",\"treatment_of_charges\":\"commissionable\",\"treatment_of_taxes\":\"excluded_from_basis\",\"treatment_of_tips\":\"pass_through_100\",\"treatment_of_packages\":\"on_redemption\",\"payroll_method\":\"salary_plus_commission\",\"payroll_frequency\":\"monthly\",\"default_salary_type\":\"fixed_monthly\",\"attendance_required\":true,\"working_days_per_month\":26,\"overtime_multiplier\":1.5,\"standard_monthly_base\":1500,\"standard_allowance\":100,\"standard_deduction\":50,\"include_paid_commissions\":true,\"payroll_approval_levels\":2,\"revenue_recognition_basis\":\"accrual\",\"cogs_method\":\"fifo\",\"service_consumable_cost_treatment\":\"deduct_from_service_margin\",\"operational_expense_allocation\":\"pro_rata_revenue\",\"labor_cost_treatment\":\"include_in_gross_profit\",\"refund_profit_treatment\":\"reverse_in_current_period\",\"tax_profit_treatment\":\"exclude_taxes\",\"role_approve_discounts\":\"Company Admin\",\"role_override_prices\":\"Company Admin\",\"role_edit_commissions\":\"Company Admin\",\"role_approve_refunds\":\"Company Admin\",\"role_finalize_payroll\":\"Company Admin\",\"role_approve_expenses\":\"Company Admin\",\"role_change_finance_settings\":\"Company Admin\",\"last_updated_at\":\"2026-10-13T02:04:43+00:00\",\"effective_date\":\"2026-10-13\",\"rate_change_history\":[{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:04:43+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:04:16+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":28,\"new_rate\":25,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Restoring initial 25%\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"},{\"type\":\"commission_rate_change\",\"old_rate\":25,\"new_rate\":28,\"effective_date\":\"2026-10-13\",\"changed_by\":1,\"reason\":\"Testing rate change isolation\",\"timestamp\":\"2026-10-13T02:03:46+00:00\"}]}', 'finance', '2026-10-13 02:03:46', '2026-10-13 02:04:43');

DROP TABLE IF EXISTS `tenant_user`;
CREATE TABLE `tenant_user` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `is_owner` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_user_tenant_id_user_id_unique` (`tenant_id`,`user_id`),
  KEY `tenant_user_user_id_foreign` (`user_id`),
  KEY `tenant_user_status_index` (`status`),
  CONSTRAINT `tenant_user_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tenant_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tenant_user` (`id`, `tenant_id`, `user_id`, `is_owner`, `status`, `created_at`, `updated_at`) VALUES ('1', '1', '2', '1', 'active', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `tenant_user` (`id`, `tenant_id`, `user_id`, `is_owner`, `status`, `created_at`, `updated_at`) VALUES ('2', '1', '3', '0', 'active', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `tenant_user` (`id`, `tenant_id`, `user_id`, `is_owner`, `status`, `created_at`, `updated_at`) VALUES ('3', '2', '4', '1', 'active', '2026-10-12 14:08:07', '2026-10-12 14:08:07');

DROP TABLE IF EXISTS `tenants`;
CREATE TABLE `tenants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `business_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `country` varchar(10) NOT NULL DEFAULT 'US',
  `currency` varchar(10) NOT NULL DEFAULT 'USD',
  `timezone` varchar(50) NOT NULL DEFAULT 'UTC',
  `logo` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenants_name_unique` (`name`),
  KEY `tenants_email_index` (`email`),
  KEY `tenants_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tenants` (`id`, `name`, `business_name`, `email`, `phone`, `address`, `country`, `currency`, `timezone`, `logo`, `status`, `created_at`, `updated_at`) VALUES ('1', 'salon-alpha', 'Salon Alpha Luxury Spa', 'contact@salonalpha.fake', '+15551112222', '100 Glamour Boulevard, Metropolis', 'US', 'USD', 'America/New_York', NULL, 'active', '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `tenants` (`id`, `name`, `business_name`, `email`, `phone`, `address`, `country`, `currency`, `timezone`, `logo`, `status`, `created_at`, `updated_at`) VALUES ('2', 'salon-beta', 'Salon Beta Serenity Wellness', 'info@salonbeta.fake', '+15553334444', '77 Tranquil Way, Coastal Bay', 'US', 'USD', 'America/Los_Angeles', NULL, 'active', '2026-10-12 14:08:06', '2026-10-12 14:08:06');

DROP TABLE IF EXISTS `treatment_records`;
CREATE TABLE `treatment_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `appointment_id` bigint(20) unsigned DEFAULT NULL,
  `staff_id` bigint(20) unsigned DEFAULT NULL,
  `treatment_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `formula_details` text DEFAULT NULL,
  `before_photos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`before_photos`)),
  `after_photos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`after_photos`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `treatment_records_customer_id_foreign` (`customer_id`),
  KEY `treatment_records_appointment_id_foreign` (`appointment_id`),
  KEY `treatment_records_staff_id_foreign` (`staff_id`),
  KEY `treatment_records_tenant_id_customer_id_index` (`tenant_id`,`customer_id`),
  CONSTRAINT `treatment_records_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `treatment_records_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `treatment_records_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `treatment_records_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `is_super_admin` tinyint(1) NOT NULL DEFAULT 0,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_status_index` (`status`),
  KEY `users_is_super_admin_index` (`is_super_admin`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `status`, `is_super_admin`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES ('1', 'Platform Super Admin', 'superadmin@salonflow.internal', '+15550000001', 'active', '1', '2026-10-12 14:08:06', '$2y$12$.h8DzdHQaSoySwOdFEhT1.od2mXSVPt0K91YUsOccZIYG6aJYg9oK', NULL, '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `status`, `is_super_admin`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES ('2', 'Alice Alpha (Owner)', 'owner@salonalpha.fake', '+15551110001', 'active', '0', NULL, '$2y$12$/gB4d0Npz27JAOSGxt0LO.ylT6g9j0aFgptSUoTTvJLZEGBAhHGPO', NULL, '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `status`, `is_super_admin`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES ('3', 'Sarah Stylist', 'stylist@salonalpha.fake', '+15551110002', 'active', '0', NULL, '$2y$12$h8pKvmlLu0j/LBtYSsE.QOVHGfyY0IH4zWtP9CHt.qtiFYMmCuU.e', NULL, '2026-10-12 14:08:06', '2026-10-12 14:08:06');
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `status`, `is_super_admin`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES ('4', 'Bob Beta (Owner)', 'owner@salonbeta.fake', '+15553330001', 'active', '0', NULL, '$2y$12$l406e8mGVFBBlYGuA2WCNuDvSHJ7/1Pn91S43Q2ZWCmKXc9DEVkaC', NULL, '2026-10-12 14:08:07', '2026-10-12 14:08:07');

DROP TABLE IF EXISTS `waitlist_entries`;
CREATE TABLE `waitlist_entries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `branch_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned DEFAULT NULL,
  `preferred_staff_id` bigint(20) unsigned DEFAULT NULL,
  `requested_date` date NOT NULL,
  `preferred_time_range` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `waitlist_entries_branch_id_foreign` (`branch_id`),
  KEY `waitlist_entries_customer_id_foreign` (`customer_id`),
  KEY `waitlist_entries_service_id_foreign` (`service_id`),
  KEY `waitlist_entries_preferred_staff_id_foreign` (`preferred_staff_id`),
  KEY `waitlist_entries_tenant_id_branch_id_status_index` (`tenant_id`,`branch_id`,`status`),
  CONSTRAINT `waitlist_entries_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `waitlist_entries_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `waitlist_entries_preferred_staff_id_foreign` FOREIGN KEY (`preferred_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `waitlist_entries_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  CONSTRAINT `waitlist_entries_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `webhook_events`;
CREATE TABLE `webhook_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned DEFAULT NULL,
  `provider` varchar(50) NOT NULL,
  `event_name` varchar(100) NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload`)),
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `error_message` text DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `webhook_events_tenant_id_provider_status_index` (`tenant_id`,`provider`,`status`),
  CONSTRAINT `webhook_events_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
