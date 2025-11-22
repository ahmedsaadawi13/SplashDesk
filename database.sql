-- FILE: /database.sql
-- SplashDesk Database Schema
-- MySQL 5.7+ / 8.0+ compatible
-- InnoDB engine for all tables

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- Create database
CREATE DATABASE IF NOT EXISTS `splashdesk` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `splashdesk`;

-- =====================================================
-- TENANTS & USERS
-- =====================================================

-- Tenants (Companies using the SaaS)
CREATE TABLE `tenants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_name` VARCHAR(255) NOT NULL,
  `subdomain` VARCHAR(100) NOT NULL,
  `logo` VARCHAR(255) DEFAULT NULL,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(50) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `timezone` VARCHAR(50) DEFAULT 'UTC',
  `status` ENUM('active', 'suspended', 'canceled') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subdomain` (`subdomain`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Users
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED DEFAULT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `role` ENUM('platform_admin', 'tenant_admin', 'agent', 'end_user') NOT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(50) DEFAULT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `tenant_id` (`tenant_id`),
  KEY `role` (`role`),
  KEY `status` (`status`),
  CONSTRAINT `fk_users_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SUBSCRIPTION & BILLING
-- =====================================================

-- Subscription Plans
CREATE TABLE `plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `billing_cycle` ENUM('monthly', 'yearly') DEFAULT 'monthly',
  `max_agents` INT NOT NULL DEFAULT 5,
  `max_tickets_per_month` INT NOT NULL DEFAULT 100,
  `max_storage_mb` INT NOT NULL DEFAULT 1000,
  `features` TEXT DEFAULT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tenant Subscriptions
CREATE TABLE `tenant_subscriptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `plan_id` INT UNSIGNED NOT NULL,
  `status` ENUM('trialing', 'active', 'past_due', 'canceled') DEFAULT 'active',
  `trial_ends_at` TIMESTAMP NULL DEFAULT NULL,
  `current_period_start` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `current_period_end` TIMESTAMP NOT NULL,
  `canceled_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `plan_id` (`plan_id`),
  KEY `status` (`status`),
  CONSTRAINT `fk_subscriptions_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_subscriptions_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usage Tracking
CREATE TABLE `usage_records` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `metric_type` ENUM('tickets', 'storage', 'agents') NOT NULL,
  `metric_value` INT NOT NULL DEFAULT 0,
  `period_start` DATE NOT NULL,
  `period_end` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `metric_type` (`metric_type`),
  KEY `period` (`period_start`, `period_end`),
  CONSTRAINT `fk_usage_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invoices
CREATE TABLE `invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `invoice_number` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `tax` DECIMAL(10,2) DEFAULT 0.00,
  `total` DECIMAL(10,2) NOT NULL,
  `status` ENUM('draft', 'pending', 'paid', 'overdue', 'canceled') DEFAULT 'pending',
  `due_date` DATE NOT NULL,
  `paid_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `status` (`status`),
  CONSTRAINT `fk_invoices_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `invoice_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` VARCHAR(50) DEFAULT 'credit_card',
  `transaction_id` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'completed',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `invoice_id` (`invoice_id`),
  KEY `status` (`status`),
  CONSTRAINT `fk_payments_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DEPARTMENTS & CONTACTS
-- =====================================================

-- Departments
CREATE TABLE `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email_alias` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `status` (`status`),
  CONSTRAINT `fk_departments_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Department User Assignment
CREATE TABLE `department_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_assignment` (`department_id`, `user_id`),
  KEY `department_id` (`department_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_dept_users_dept` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dept_users_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contacts (Customers)
CREATE TABLE `contacts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(50) DEFAULT NULL,
  `company` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `email` (`email`),
  UNIQUE KEY `tenant_email` (`tenant_id`, `email`),
  CONSTRAINT `fk_contacts_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TICKETS
-- =====================================================

-- Tickets
CREATE TABLE `tickets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `ticket_number` VARCHAR(50) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `contact_id` INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED DEFAULT NULL,
  `assigned_to` INT UNSIGNED DEFAULT NULL,
  `priority` ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
  `status` ENUM('new', 'open', 'pending', 'resolved', 'closed') DEFAULT 'new',
  `source` ENUM('web', 'email', 'api', 'portal') DEFAULT 'web',
  `response_due_at` TIMESTAMP NULL DEFAULT NULL,
  `resolution_due_at` TIMESTAMP NULL DEFAULT NULL,
  `first_response_at` TIMESTAMP NULL DEFAULT NULL,
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  `closed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ticket_number` (`ticket_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `contact_id` (`contact_id`),
  KEY `department_id` (`department_id`),
  KEY `assigned_to` (`assigned_to`),
  KEY `priority` (`priority`),
  KEY `status` (`status`),
  KEY `source` (`source`),
  CONSTRAINT `fk_tickets_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tickets_contact` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tickets_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tickets_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ticket Messages (Replies & Internal Notes)
CREATE TABLE `ticket_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `contact_id` INT UNSIGNED DEFAULT NULL,
  `body` TEXT NOT NULL,
  `type` ENUM('reply', 'internal_note') DEFAULT 'reply',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `user_id` (`user_id`),
  KEY `contact_id` (`contact_id`),
  KEY `type` (`type`),
  CONSTRAINT `fk_messages_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_messages_contact` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ticket Attachments
CREATE TABLE `ticket_attachments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `message_id` INT UNSIGNED DEFAULT NULL,
  `filename` VARCHAR(255) NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `file_size` INT NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `message_id` (`message_id`),
  CONSTRAINT `fk_attachments_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attachments_message` FOREIGN KEY (`message_id`) REFERENCES `ticket_messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tags
CREATE TABLE `tags` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `color` VARCHAR(7) DEFAULT '#3490dc',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_tag` (`tenant_id`, `name`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `fk_tags_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ticket Tags
CREATE TABLE `ticket_tags` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `tag_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_tag` (`ticket_id`, `tag_id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `tag_id` (`tag_id`),
  CONSTRAINT `fk_ticket_tags_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ticket_tags_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ACTIVITY LOG & NOTIFICATIONS
-- =====================================================

-- Activity Log
CREATE TABLE `activity_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `ticket_id` INT UNSIGNED DEFAULT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action_type` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `metadata` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `user_id` (`user_id`),
  KEY `action_type` (`action_type`),
  CONSTRAINT `fk_activity_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_activity_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Email Queue (Simulated)
CREATE TABLE `email_queue` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `to_email` VARCHAR(255) NOT NULL,
  `to_name` VARCHAR(255) DEFAULT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `body` TEXT NOT NULL,
  `status` ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
  `sent_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `status` (`status`),
  CONSTRAINT `fk_email_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- API
-- =====================================================

-- API Keys
CREATE TABLE `api_keys` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `key_value` VARCHAR(64) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `status` ENUM('active', 'revoked') DEFAULT 'active',
  `last_used_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key_value` (`key_value`),
  KEY `tenant_id` (`tenant_id`),
  KEY `status` (`status`),
  CONSTRAINT `fk_apikeys_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SEED DATA
-- =====================================================

-- Platform Admin User
INSERT INTO `users` (`id`, `tenant_id`, `email`, `password`, `first_name`, `last_name`, `role`, `status`) VALUES
(1, NULL, 'admin@splashdesk.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Platform', 'Admin', 'platform_admin', 'active');
-- Password: password

-- Subscription Plans
INSERT INTO `plans` (`id`, `name`, `description`, `price`, `billing_cycle`, `max_agents`, `max_tickets_per_month`, `max_storage_mb`, `features`, `status`) VALUES
(1, 'Starter', 'Perfect for small teams', 29.00, 'monthly', 5, 100, 1000, 'Email support, Basic reporting', 'active'),
(2, 'Professional', 'For growing businesses', 79.00, 'monthly', 15, 500, 5000, 'Priority support, Advanced analytics, Custom branding', 'active'),
(3, 'Enterprise', 'For large organizations', 199.00, 'monthly', 50, 2000, 20000, '24/7 support, API access, SLA guarantees, Custom integrations', 'active');

-- Tenant 1: TechCorp Solutions
INSERT INTO `tenants` (`id`, `company_name`, `subdomain`, `email`, `phone`, `address`, `timezone`, `status`) VALUES
(1, 'TechCorp Solutions', 'techcorp', 'contact@techcorp.example', '+1-555-0101', '123 Tech Street, San Francisco, CA 94105', 'America/Los_Angeles', 'active');

-- Tenant 2: Global Services Inc
INSERT INTO `tenants` (`id`, `company_name`, `subdomain`, `email`, `phone`, `address`, `timezone`, `status`) VALUES
(2, 'Global Services Inc', 'globalservices', 'info@globalservices.example', '+1-555-0202', '456 Business Ave, New York, NY 10001', 'America/New_York', 'active');

-- Subscriptions for Tenants
INSERT INTO `tenant_subscriptions` (`tenant_id`, `plan_id`, `status`, `current_period_start`, `current_period_end`) VALUES
(1, 2, 'active', '2025-01-01 00:00:00', '2025-02-01 00:00:00'),
(2, 3, 'active', '2025-01-01 00:00:00', '2025-02-01 00:00:00');

-- Users for Tenant 1
INSERT INTO `users` (`tenant_id`, `email`, `password`, `first_name`, `last_name`, `role`, `phone`, `status`) VALUES
(1, 'admin@techcorp.example', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Smith', 'tenant_admin', '+1-555-1001', 'active'),
(1, 'sarah.agent@techcorp.example', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah', 'Johnson', 'agent', '+1-555-1002', 'active'),
(1, 'mike.support@techcorp.example', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike', 'Davis', 'agent', '+1-555-1003', 'active'),
(1, 'lisa.tech@techcorp.example', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lisa', 'Brown', 'agent', '+1-555-1004', 'active');

-- Users for Tenant 2
INSERT INTO `users` (`tenant_id`, `email`, `password`, `first_name`, `last_name`, `role`, `phone`, `status`) VALUES
(2, 'admin@globalservices.example', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Robert', 'Wilson', 'tenant_admin', '+1-555-2001', 'active'),
(2, 'emily.support@globalservices.example', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Emily', 'Martinez', 'agent', '+1-555-2002', 'active'),
(2, 'david.tech@globalservices.example', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David', 'Garcia', 'agent', '+1-555-2003', 'active');

-- Departments for Tenant 1
INSERT INTO `departments` (`tenant_id`, `name`, `email_alias`, `description`, `status`) VALUES
(1, 'Technical Support', 'support@techcorp.example', 'Technical assistance and troubleshooting', 'active'),
(1, 'Sales', 'sales@techcorp.example', 'Sales inquiries and demos', 'active'),
(1, 'Billing', 'billing@techcorp.example', 'Billing and payment questions', 'active');

-- Departments for Tenant 2
INSERT INTO `departments` (`tenant_id`, `name`, `email_alias`, `description`, `status`) VALUES
(2, 'Customer Support', 'support@globalservices.example', 'General customer support', 'active'),
(2, 'Technical Team', 'tech@globalservices.example', 'Technical issues and bugs', 'active');

-- Department User Assignments for Tenant 1
INSERT INTO `department_users` (`department_id`, `user_id`) VALUES
(1, 3), -- Mike in Technical Support
(1, 4), -- Lisa in Technical Support
(2, 3), -- Sarah in Sales
(3, 4); -- Lisa in Billing

-- Department User Assignments for Tenant 2
INSERT INTO `department_users` (`department_id`, `user_id`) VALUES
(4, 6), -- Emily in Customer Support
(5, 7); -- David in Technical Team

-- Contacts for Tenant 1
INSERT INTO `contacts` (`tenant_id`, `first_name`, `last_name`, `email`, `phone`, `company`, `notes`) VALUES
(1, 'James', 'Anderson', 'james.anderson@customer1.example', '+1-555-3001', 'Customer Corp', 'Premium customer'),
(1, 'Jennifer', 'Taylor', 'jennifer.taylor@customer2.example', '+1-555-3002', 'Taylor Enterprises', 'Needs priority support'),
(1, 'William', 'Moore', 'william.moore@customer3.example', '+1-555-3003', 'Moore & Associates', NULL),
(1, 'Patricia', 'Jackson', 'patricia.jackson@customer4.example', '+1-555-3004', 'Jackson Industries', NULL),
(1, 'Michael', 'White', 'michael.white@customer5.example', '+1-555-3005', NULL, 'Individual customer');

-- Contacts for Tenant 2
INSERT INTO `contacts` (`tenant_id`, `first_name`, `last_name`, `email`, `phone`, `company`) VALUES
(2, 'Linda', 'Harris', 'linda.harris@clienta.example', '+1-555-4001', 'Client A Ltd'),
(2, 'Richard', 'Clark', 'richard.clark@clientb.example', '+1-555-4002', 'Client B Corp'),
(2, 'Barbara', 'Lewis', 'barbara.lewis@clientc.example', '+1-555-4003', 'Client C Inc');

-- Tags for Tenant 1
INSERT INTO `tags` (`tenant_id`, `name`, `color`) VALUES
(1, 'Bug', '#e3342f'),
(1, 'Feature Request', '#3490dc'),
(1, 'Billing Issue', '#f6993f'),
(1, 'Urgent', '#e3342f'),
(1, 'Documentation', '#38c172');

-- Tags for Tenant 2
INSERT INTO `tags` (`tenant_id`, `name`, `color`) VALUES
(2, 'High Priority', '#e3342f'),
(2, 'Training', '#6574cd'),
(2, 'Bug', '#f66d9b');

-- Tickets for Tenant 1
INSERT INTO `tickets` (`tenant_id`, `ticket_number`, `subject`, `description`, `contact_id`, `department_id`, `assigned_to`, `priority`, `status`, `source`, `response_due_at`, `resolution_due_at`, `first_response_at`, `created_at`) VALUES
(1, 'SD-000001', 'Cannot login to dashboard', 'I am unable to login to my account. Getting error message "Invalid credentials" even though I am using the correct password.', 1, 1, 3, 'high', 'resolved', 'email', '2025-01-15 10:00:00', '2025-01-17 10:00:00', '2025-01-15 09:30:00', '2025-01-15 08:45:00'),
(1, 'SD-000002', 'Request for bulk export feature', 'We need ability to export all tickets to CSV format for reporting purposes. This would help us analyze trends better.', 2, 1, 4, 'normal', 'open', 'web', '2025-01-16 14:00:00', '2025-01-20 14:00:00', '2025-01-16 15:00:00', '2025-01-16 14:20:00'),
(1, 'SD-000003', 'Billing discrepancy on latest invoice', 'Our latest invoice shows $500 but we expected $450 based on our plan. Please review.', 3, 3, 4, 'urgent', 'pending', 'portal', '2025-01-17 09:00:00', '2025-01-18 09:00:00', '2025-01-17 10:00:00', '2025-01-17 09:15:00'),
(1, 'SD-000004', 'Slow performance on reports page', 'The reports page takes over 30 seconds to load. This is impacting our daily operations.', 1, 1, 3, 'high', 'open', 'email', '2025-01-18 11:00:00', '2025-01-22 11:00:00', NULL, '2025-01-18 10:30:00'),
(1, 'SD-000005', 'How to add new team members?', 'I need help understanding how to add new agents to our account.', 4, 1, NULL, 'low', 'new', 'portal', '2025-01-19 13:00:00', '2025-01-23 13:00:00', NULL, '2025-01-19 13:10:00'),
(1, 'SD-000006', 'Integration with Slack', 'Is it possible to integrate SplashDesk with our Slack workspace for notifications?', 2, 1, 3, 'normal', 'open', 'api', '2025-01-20 10:00:00', '2025-01-24 10:00:00', '2025-01-20 11:00:00', '2025-01-20 09:45:00');

-- Tickets for Tenant 2
INSERT INTO `tickets` (`tenant_id`, `ticket_number`, `subject`, `description`, `contact_id`, `department_id`, `assigned_to`, `priority`, `status`, `source`, `created_at`) VALUES
(2, 'SD-000007', 'Account setup assistance needed', 'New customer needs help with initial setup and configuration.', 6, 4, 6, 'normal', 'resolved', 'email', '2025-01-15 12:00:00'),
(2, 'SD-000008', 'Application crash on mobile', 'Mobile app crashes when trying to view ticket details.', 7, 5, 7, 'urgent', 'open', 'web', '2025-01-18 15:30:00'),
(2, 'SD-000009', 'Password reset not working', 'Customer cannot reset password. Not receiving reset email.', 8, 4, 6, 'high', 'pending', 'portal', '2025-01-19 16:00:00');

-- Ticket Messages for Ticket 1 (Resolved conversation)
INSERT INTO `ticket_messages` (`ticket_id`, `user_id`, `body`, `type`, `created_at`) VALUES
(1, 3, 'Hello James, thank you for contacting us. I will help you resolve this issue. Can you please confirm which browser you are using?', 'reply', '2025-01-15 09:30:00'),
(1, NULL, 'I am using Chrome version 120. The issue happens on both my laptop and phone.', 'reply', '2025-01-15 10:15:00'),
(1, 3, 'Customer confirmed Chrome. Checking account status and password hash.', 'internal_note', '2025-01-15 10:20:00'),
(1, 3, 'I found the issue - your account had a temporary lock due to multiple failed login attempts. I have unlocked it. Please try using the password reset link I am sending to your email.', 'reply', '2025-01-15 10:45:00'),
(1, NULL, 'Perfect! I was able to reset my password and login successfully. Thank you for the quick help!', 'reply', '2025-01-15 11:00:00');

-- Ticket Messages for Ticket 2
INSERT INTO `ticket_messages` (`ticket_id`, `user_id`, `body`, `type`, `created_at`) VALUES
(2, 4, 'Hi Jennifer, thank you for your feature request. I have forwarded this to our product team for consideration. This is a great suggestion that would benefit many users.', 'reply', '2025-01-16 15:00:00'),
(2, NULL, 'Thank you! Any estimated timeline for when this might be available?', 'reply', '2025-01-16 16:30:00'),
(2, 4, 'This feature is now in our roadmap for Q2 2025. Will keep you updated on progress.', 'internal_note', '2025-01-17 09:00:00');

-- Ticket Messages for Ticket 3
INSERT INTO `ticket_messages` (`ticket_id`, `user_id`, `body`, `type`, `created_at`) VALUES
(3, 4, 'Hello William, I am reviewing your invoice now. Let me check with our billing system.', 'reply', '2025-01-17 10:00:00'),
(3, 4, 'Found discrepancy - extra user charge was applied incorrectly. Preparing adjusted invoice.', 'internal_note', '2025-01-17 11:00:00'),
(3, 4, 'You are correct - there was an error in the billing calculation. I have issued a credit of $50 to your account and updated the invoice. You should receive the corrected invoice within 24 hours.', 'reply', '2025-01-17 11:30:00');

-- Ticket Messages for Ticket 6
INSERT INTO `ticket_messages` (`ticket_id`, `user_id`, `body`, `type`, `created_at`) VALUES
(6, 3, 'Hi Jennifer, Slack integration is on our roadmap. Currently, you can use our webhook feature to send notifications to Slack. Would you like me to send you setup instructions?', 'reply', '2025-01-20 11:00:00');

-- Ticket Tags
INSERT INTO `ticket_tags` (`ticket_id`, `tag_id`) VALUES
(1, 4), -- Urgent
(2, 2), -- Feature Request
(3, 3), -- Billing Issue
(3, 4), -- Urgent
(4, 1), -- Bug
(4, 4), -- Urgent
(5, 5), -- Documentation
(6, 2); -- Feature Request

-- Activity Log for Tenant 1
INSERT INTO `activity_log` (`tenant_id`, `ticket_id`, `user_id`, `action_type`, `description`, `created_at`) VALUES
(1, 1, 3, 'ticket_created', 'Ticket created via email', '2025-01-15 08:45:00'),
(1, 1, 3, 'ticket_assigned', 'Ticket assigned to Mike Davis', '2025-01-15 09:00:00'),
(1, 1, 3, 'status_changed', 'Status changed from new to open', '2025-01-15 09:30:00'),
(1, 1, 3, 'reply_added', 'Agent replied to ticket', '2025-01-15 09:30:00'),
(1, 1, 3, 'status_changed', 'Status changed from open to resolved', '2025-01-15 11:15:00'),
(1, 2, 4, 'ticket_created', 'Ticket created via web', '2025-01-16 14:20:00'),
(1, 2, 4, 'ticket_assigned', 'Ticket assigned to Lisa Brown', '2025-01-16 14:30:00'),
(1, 2, 2, 'tag_added', 'Tag "Feature Request" added', '2025-01-16 14:35:00'),
(1, 3, 4, 'ticket_created', 'Ticket created via portal', '2025-01-17 09:15:00'),
(1, 3, 4, 'priority_changed', 'Priority changed to urgent', '2025-01-17 09:20:00'),
(1, 4, 3, 'ticket_created', 'Ticket created via email', '2025-01-18 10:30:00'),
(1, 5, NULL, 'ticket_created', 'Ticket created via portal', '2025-01-19 13:10:00'),
(1, 6, 3, 'ticket_created', 'Ticket created via API', '2025-01-20 09:45:00');

-- API Keys (DEMO/TEST KEYS - Replace in production)
INSERT INTO `api_keys` (`tenant_id`, `key_value`, `name`, `status`, `last_used_at`) VALUES
(1, 'demo_key_techcorp_0000000000000000000000000000000000000000000000000000000000', 'TechCorp Production', 'active', '2025-01-20 09:45:00'),
(2, 'demo_key_globalservices_00000000000000000000000000000000000000000000000000', 'GlobalServices API', 'active', NULL);

-- Invoices for Tenant 1
INSERT INTO `invoices` (`tenant_id`, `invoice_number`, `amount`, `tax`, `total`, `status`, `due_date`, `paid_at`, `created_at`) VALUES
(1, 'INV-2025-001', 79.00, 7.90, 86.90, 'paid', '2025-01-15', '2025-01-10 14:30:00', '2025-01-01 00:00:00'),
(1, 'INV-2025-002', 79.00, 7.90, 86.90, 'pending', '2025-02-15', NULL, '2025-02-01 00:00:00');

-- Invoices for Tenant 2
INSERT INTO `invoices` (`tenant_id`, `invoice_number`, `amount`, `tax`, `total`, `status`, `due_date`, `paid_at`, `created_at`) VALUES
(2, 'INV-2025-003', 199.00, 19.90, 218.90, 'paid', '2025-01-15', '2025-01-12 09:15:00', '2025-01-01 00:00:00');

-- Payments
INSERT INTO `payments` (`tenant_id`, `invoice_id`, `amount`, `payment_method`, `transaction_id`, `status`, `created_at`) VALUES
(1, 1, 86.90, 'credit_card', 'txn_1a2b3c4d5e6f', 'completed', '2025-01-10 14:30:00'),
(2, 3, 218.90, 'credit_card', 'txn_9z8y7x6w5v4u', 'completed', '2025-01-12 09:15:00');

-- Usage Records for Tenant 1
INSERT INTO `usage_records` (`tenant_id`, `metric_type`, `metric_value`, `period_start`, `period_end`) VALUES
(1, 'tickets', 6, '2025-01-01', '2025-01-31'),
(1, 'agents', 3, '2025-01-01', '2025-01-31'),
(1, 'storage', 45, '2025-01-01', '2025-01-31');

-- Usage Records for Tenant 2
INSERT INTO `usage_records` (`tenant_id`, `metric_type`, `metric_value`, `period_start`, `period_end`) VALUES
(2, 'tickets', 3, '2025-01-01', '2025-01-31'),
(2, 'agents', 2, '2025-01-01', '2025-01-31'),
(2, 'storage', 28, '2025-01-01', '2025-01-31');

-- Email Queue (Simulated sent emails)
INSERT INTO `email_queue` (`tenant_id`, `to_email`, `to_name`, `subject`, `body`, `status`, `sent_at`, `created_at`) VALUES
(1, 'james.anderson@customer1.example', 'James Anderson', 'Your ticket #SD-000001 has been updated', 'Hello James,\n\nYour support ticket has been updated with a new response from our team.\n\nBest regards,\nTechCorp Support', 'sent', '2025-01-15 09:31:00', '2025-01-15 09:30:00'),
(1, 'jennifer.taylor@customer2.example', 'Jennifer Taylor', 'Ticket #SD-000002 created successfully', 'Hello Jennifer,\n\nYour support ticket has been created and assigned to our team.\n\nTicket: #SD-000002\nSubject: Request for bulk export feature\n\nBest regards,\nTechCorp Support', 'sent', '2025-01-16 14:21:00', '2025-01-16 14:20:00');
