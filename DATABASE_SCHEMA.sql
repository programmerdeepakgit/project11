-- ============================================================================
-- Prakash Digital X-Ray & Ultrasound - Complete MySQL Database Schema
-- Compatible with MySQL 5.7+ / 8.0+ / MariaDB (InfinityFree Shared Hosting)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+05:30";

-- 1. Roles
CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Permissions
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(80) NOT NULL UNIQUE,
  `name` VARCHAR(120) NOT NULL,
  `module` VARCHAR(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Role Permissions
CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Admins
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `login_id` VARCHAR(60) NOT NULL UNIQUE,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `mobile` VARCHAR(20) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_admin_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Staff / Operators
CREATE TABLE IF NOT EXISTS `staff` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_id` INT UNSIGNED NOT NULL DEFAULT 2,
  `staff_code` VARCHAR(30) NOT NULL UNIQUE,
  `full_name` VARCHAR(120) NOT NULL,
  `designation` VARCHAR(120) NOT NULL DEFAULT 'Diagnostic Operator',
  `short_bio` TEXT DEFAULT NULL,
  `photo` VARCHAR(255) DEFAULT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `activation_secret_hash` VARCHAR(255) DEFAULT NULL,
  `password_hash` VARCHAR(255) DEFAULT NULL,
  `is_activated` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `show_on_website` TINYINT(1) NOT NULL DEFAULT 0,
  `display_order` INT NOT NULL DEFAULT 0,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_staff_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Patients
CREATE TABLE IF NOT EXISTS `patients` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `age` INT UNSIGNED NOT NULL,
  `gender` ENUM('Male','Female','Other') DEFAULT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_patient_mobile` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Service Categories
CREATE TABLE IF NOT EXISTS `service_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `icon` VARCHAR(60) DEFAULT 'activity',
  `description` TEXT DEFAULT NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Services
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `slug` VARCHAR(160) NOT NULL UNIQUE,
  `icon` VARCHAR(60) DEFAULT 'stethoscope',
  `image` VARCHAR(255) DEFAULT NULL,
  `short_description` VARCHAR(300) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `preparation_instructions` TEXT DEFAULT NULL,
  `important_notes` TEXT DEFAULT NULL,
  `original_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `offer_price` DECIMAL(10,2) DEFAULT NULL,
  `show_original_price` TINYINT(1) NOT NULL DEFAULT 1,
  `show_offer_price` TINYINT(1) NOT NULL DEFAULT 1,
  `is_price_approved` TINYINT(1) NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `display_order` INT NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_service_cat` FOREIGN KEY (`category_id`) REFERENCES `service_categories`(`id`),
  INDEX `idx_service_pub` (`is_published`, `deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Coupons
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(40) NOT NULL UNIQUE,
  `discount_type` ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `discount_value` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `max_discount` DECIMAL(10,2) DEFAULT NULL,
  `min_booking_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `start_date` DATE NOT NULL,
  `expiry_date` DATE NOT NULL,
  `max_usage` INT UNSIGNED DEFAULT NULL,
  `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `per_patient_limit` INT UNSIGNED NOT NULL DEFAULT 1,
  `applicable_service_ids` TEXT DEFAULT NULL COMMENT 'JSON array of service IDs or NULL for all',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Time Slots
CREATE TABLE IF NOT EXISTS `time_slots` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slot_label` VARCHAR(50) NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `max_bookings` INT UNSIGNED NOT NULL DEFAULT 4,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `display_order` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Holidays
CREATE TABLE IF NOT EXISTS `holidays` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `holiday_date` DATE NOT NULL UNIQUE,
  `reason` VARCHAR(200) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Blocked Slots
CREATE TABLE IF NOT EXISTS `blocked_slots` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `blocked_date` DATE NOT NULL,
  `time_slot_id` INT UNSIGNED DEFAULT NULL COMMENT 'NULL blocks whole date',
  `reason` VARCHAR(200) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_blocked_date` (`blocked_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Appointments
CREATE TABLE IF NOT EXISTS `appointments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `appointment_number` VARCHAR(40) NOT NULL UNIQUE,
  `patient_id` INT UNSIGNED NOT NULL,
  `appointment_date` DATE NOT NULL,
  `time_slot_id` INT UNSIGNED DEFAULT NULL,
  `time_slot_label` VARCHAR(60) NOT NULL,
  `is_instant_booking` TINYINT(1) NOT NULL DEFAULT 0,
  `booking_source` ENUM('online','offline') NOT NULL DEFAULT 'online',
  `reason_for_test` TEXT DEFAULT NULL,
  `referring_doctor` VARCHAR(150) DEFAULT NULL,
  `referral_info` VARCHAR(255) DEFAULT NULL,
  `prescription_file` VARCHAR(255) DEFAULT NULL,
  `consent_accepted` TINYINT(1) NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `coupon_id` INT UNSIGNED DEFAULT NULL,
  `coupon_code` VARCHAR(40) DEFAULT NULL,
  `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `remaining_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('unpaid','pending_verification','partial','paid','rejected') NOT NULL DEFAULT 'unpaid',
  `appointment_status` ENUM('registered','payment_pending','payment_verified','test_pending','test_completed','report_under_process','report_ready','physical_collection_required','report_delivered','closed','cancelled') NOT NULL DEFAULT 'registered',
  `report_access_pin` VARCHAR(12) NOT NULL,
  `is_closed` TINYINT(1) NOT NULL DEFAULT 0,
  `closed_at` DATETIME DEFAULT NULL,
  `closed_by_type` ENUM('admin','staff') DEFAULT NULL,
  `closed_by_id` INT UNSIGNED DEFAULT NULL,
  `operator_notes` TEXT DEFAULT NULL,
  `created_by_type` ENUM('patient','admin','staff') NOT NULL DEFAULT 'patient',
  `created_by_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_appt_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`),
  INDEX `idx_appt_date` (`appointment_date`),
  INDEX `idx_appt_status` (`appointment_status`),
  INDEX `idx_appt_pay_status` (`payment_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Appointment Services
CREATE TABLE IF NOT EXISTS `appointment_services` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT UNSIGNED NOT NULL,
  `service_id` INT UNSIGNED NOT NULL,
  `service_name` VARCHAR(160) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT `fk_as_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_as_service` FOREIGN KEY (`service_id`) REFERENCES `services`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Appointment Queue
CREATE TABLE IF NOT EXISTS `appointment_queue` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT UNSIGNED NOT NULL UNIQUE,
  `queue_date` DATE NOT NULL,
  `queue_number` INT UNSIGNED NOT NULL,
  `queue_status` ENUM('waiting','called','in_progress','completed','skipped') NOT NULL DEFAULT 'waiting',
  `called_at` DATETIME DEFAULT NULL,
  `completed_at` DATETIME DEFAULT NULL,
  UNIQUE KEY `uniq_queue_date_num` (`queue_date`, `queue_number`),
  CONSTRAINT `fk_queue_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Coupon Redemptions
CREATE TABLE IF NOT EXISTS `coupon_redemptions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `coupon_id` INT UNSIGNED NOT NULL,
  `appointment_id` INT UNSIGNED NOT NULL,
  `patient_mobile` VARCHAR(20) NOT NULL,
  `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `redeemed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_cr_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cr_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Payment Settings (Admin Only)
CREATE TABLE IF NOT EXISTS `payment_settings` (
  `id` INT UNSIGNED PRIMARY KEY DEFAULT 1,
  `upi_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `upi_id` VARCHAR(120) DEFAULT NULL,
  `payee_name` VARCHAR(120) DEFAULT 'Prakash Digital X-Ray & Ultrasound',
  `qr_code_image` VARCHAR(255) DEFAULT NULL,
  `payment_instructions` TEXT DEFAULT NULL,
  `full_advance_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `partial_advance_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `pay_at_collection_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `advance_type` ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `advance_percentage` DECIMAL(5,2) NOT NULL DEFAULT 30.00,
  `advance_fixed_amount` DECIMAL(10,2) NOT NULL DEFAULT 200.00,
  `min_advance_amount` DECIMAL(10,2) NOT NULL DEFAULT 100.00,
  `cash_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Payment Submissions (Patient UTR / Screenshot / Walk-in Proof)
CREATE TABLE IF NOT EXISTS `payment_submissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT UNSIGNED NOT NULL,
  `payment_mode` ENUM('upi','cash','other') NOT NULL DEFAULT 'upi',
  `payment_option` ENUM('full','advance','remaining') NOT NULL DEFAULT 'full',
  `claimed_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `verified_amount` DECIMAL(10,2) DEFAULT NULL,
  `utr_number` VARCHAR(100) DEFAULT NULL,
  `screenshot_file` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `rejection_reason` VARCHAR(255) DEFAULT NULL,
  `internal_notes` TEXT DEFAULT NULL,
  `reviewed_by_type` ENUM('admin','staff') DEFAULT NULL,
  `reviewed_by_id` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ps_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE,
  INDEX `idx_ps_status` (`status`),
  INDEX `idx_ps_utr` (`utr_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Verified Payments Ledger
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `payment_ref` VARCHAR(40) NOT NULL UNIQUE,
  `appointment_id` INT UNSIGNED NOT NULL,
  `submission_id` INT UNSIGNED DEFAULT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('upi','cash','other') NOT NULL DEFAULT 'upi',
  `transaction_ref` VARCHAR(100) DEFAULT NULL,
  `payment_type` ENUM('payment','refund','adjustment') NOT NULL DEFAULT 'payment',
  `notes` TEXT DEFAULT NULL,
  `recorded_by_type` ENUM('admin','staff') NOT NULL,
  `recorded_by_id` INT UNSIGNED NOT NULL,
  `paid_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pay_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE,
  INDEX `idx_pay_date` (`paid_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Receipt Versions
CREATE TABLE IF NOT EXISTS `receipt_versions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT UNSIGNED NOT NULL,
  `version_number` INT UNSIGNED NOT NULL DEFAULT 1,
  `file_path` VARCHAR(255) NOT NULL,
  `snapshot_json` LONGTEXT DEFAULT NULL,
  `generated_by_type` ENUM('patient','admin','staff') NOT NULL DEFAULT 'patient',
  `generated_by_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rv_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Reports
CREATE TABLE IF NOT EXISTS `reports` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT UNSIGNED NOT NULL,
  `report_mode` ENUM('pdf','external_link','message','physical') NOT NULL DEFAULT 'message',
  `file_path` VARCHAR(255) DEFAULT NULL,
  `original_filename` VARCHAR(255) DEFAULT NULL,
  `external_url` VARCHAR(500) DEFAULT NULL,
  `status_message` TEXT DEFAULT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `delivered_at` DATETIME DEFAULT NULL,
  `delivery_method` VARCHAR(60) DEFAULT NULL,
  `uploaded_by_type` ENUM('admin','staff') NOT NULL,
  `uploaded_by_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rep_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. Report Access Logs
CREATE TABLE IF NOT EXISTS `report_access_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT UNSIGNED DEFAULT NULL,
  `appointment_number` VARCHAR(40) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `action` ENUM('lookup_success','lookup_failed','download_pdf') NOT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ral_ip` (`ip_address`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. Appointment Status History
CREATE TABLE IF NOT EXISTS `appointment_status_history` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT UNSIGNED NOT NULL,
  `old_status` VARCHAR(60) DEFAULT NULL,
  `new_status` VARCHAR(60) NOT NULL,
  `note` TEXT DEFAULT NULL,
  `changed_by_type` ENUM('patient','admin','staff','system') NOT NULL DEFAULT 'system',
  `changed_by_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ash_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 24. Expenses (Admin Only)
CREATE TABLE IF NOT EXISTS `expenses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(160) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `expense_date` DATE NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL DEFAULT 'Cash',
  `description` TEXT DEFAULT NULL,
  `attachment` VARCHAR(255) DEFAULT NULL,
  `added_by` INT UNSIGNED NOT NULL,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_exp_date` (`expense_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 25. Doctors
CREATE TABLE IF NOT EXISTS `doctors` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(160) NOT NULL UNIQUE,
  `designation` VARCHAR(150) NOT NULL,
  `specialization` VARCHAR(150) DEFAULT NULL,
  `experience` VARCHAR(100) DEFAULT NULL,
  `availability` VARCHAR(150) DEFAULT NULL,
  `short_intro` VARCHAR(300) DEFAULT NULL,
  `detailed_intro` TEXT DEFAULT NULL,
  `photo` VARCHAR(255) DEFAULT NULL,
  `is_sample` TINYINT(1) NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 26. Doctor Qualifications
CREATE TABLE IF NOT EXISTS `doctor_qualifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `doctor_id` INT UNSIGNED NOT NULL,
  `qualification` VARCHAR(200) NOT NULL,
  `institution` VARCHAR(200) DEFAULT NULL,
  `year` VARCHAR(20) DEFAULT NULL,
  CONSTRAINT `fk_dq_doc` FOREIGN KEY (`doctor_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 27. Doctor Certifications
CREATE TABLE IF NOT EXISTS `doctor_certifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `doctor_id` INT UNSIGNED NOT NULL,
  `certification` VARCHAR(200) NOT NULL,
  `issuer` VARCHAR(200) DEFAULT NULL,
  `year` VARCHAR(20) DEFAULT NULL,
  CONSTRAINT `fk_dc_doc` FOREIGN KEY (`doctor_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 28. Gallery Categories
CREATE TABLE IF NOT EXISTS `gallery_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `cover_image` VARCHAR(255) DEFAULT NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 29. Gallery Images
CREATE TABLE IF NOT EXISTS `gallery_images` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(255) DEFAULT NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_gi_cat` FOREIGN KEY (`category_id`) REFERENCES `gallery_categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 30. Website Settings (Key-Value CMS + Email SMTP + Appointment Settings)
CREATE TABLE IF NOT EXISTS `website_settings` (
  `setting_key` VARCHAR(100) PRIMARY KEY,
  `setting_value` LONGTEXT DEFAULT NULL,
  `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 31. Hero Banners
CREATE TABLE IF NOT EXISTS `banners` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `subtitle` TEXT DEFAULT NULL,
  `badge_text` VARCHAR(100) DEFAULT NULL,
  `cta_primary_text` VARCHAR(80) DEFAULT 'Book Appointment',
  `cta_primary_link` VARCHAR(200) DEFAULT 'book.php',
  `cta_secondary_text` VARCHAR(80) DEFAULT 'Explore Services',
  `cta_secondary_link` VARCHAR(200) DEFAULT 'services.php',
  `image_path` VARCHAR(255) DEFAULT NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 32. Contact Messages
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('unread','read','replied','archived') NOT NULL DEFAULT 'unread',
  `internal_notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 33. Newsletter Subscribers
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(150) DEFAULT NULL,
  `mobile` VARCHAR(20) DEFAULT NULL,
  `unsubscribe_token` VARCHAR(64) NOT NULL UNIQUE,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `subscribed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ns_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 34. Announcements
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `subject` VARCHAR(200) NOT NULL,
  `body` TEXT NOT NULL,
  `recipients_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `sent_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 35. Notifications
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `target_role` ENUM('all','admin','staff') NOT NULL DEFAULT 'all',
  `event_type` VARCHAR(60) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `link_url` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_notif_read` (`is_read`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 36. Audit Logs
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `actor_type` ENUM('admin','staff','patient','system') NOT NULL,
  `actor_id` INT UNSIGNED DEFAULT NULL,
  `actor_name` VARCHAR(120) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(60) DEFAULT NULL,
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 37. Login Attempts (Throttling)
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `identifier` VARCHAR(120) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempted_at` DATETIME NOT NULL,
  INDEX `idx_la_id_ip` (`identifier`, `ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 38. Password Reset Tokens
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_type` ENUM('admin','staff') NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- ============================================================================

INSERT IGNORE INTO `roles` (`id`, `slug`, `name`, `description`) VALUES
(1, 'admin', 'Administrator', 'Full system access including payment, email, staff, expenses and CMS'),
(2, 'operator', 'Operator / Staff', 'Appointments, walk-in bookings, payment verification and report management');

INSERT IGNORE INTO `permissions` (`id`, `slug`, `name`, `module`) VALUES
(1, 'manage_appointments', 'Manage Appointments & Queue', 'appointments'),
(2, 'create_offline_booking', 'Create Offline Bookings', 'appointments'),
(3, 'verify_payments', 'Verify UTR & Record Payments', 'payments'),
(4, 'manage_reports', 'Upload & Deliver Reports', 'reports'),
(5, 'manage_payment_settings', 'Configure UPI & Payment Rules', 'settings'),
(6, 'manage_email_settings', 'Configure Gmail SMTP Settings', 'settings'),
(7, 'manage_expenses', 'Manage Expenses', 'expenses'),
(8, 'manage_staff', 'Manage Staff & Operators', 'staff'),
(9, 'manage_admins', 'Manage Administrators', 'admins'),
(10, 'manage_website', 'Manage Website CMS & Gallery', 'cms'),
(11, 'manage_services', 'Manage Services & Prices', 'services'),
(12, 'manage_doctors', 'Manage Doctor Profiles', 'doctors'),
(13, 'manage_coupons', 'Manage Coupons', 'coupons'),
(14, 'view_analytics', 'View Financial Analytics & Exports', 'analytics');

-- Admin gets all permissions; Operator gets 1-4
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),(1,13),(1,14),
(2,1),(2,2),(2,3),(2,4);

INSERT IGNORE INTO `payment_settings` (`id`, `upi_enabled`, `payee_name`, `payment_instructions`, `cash_enabled`) VALUES
(1, 0, 'Prakash Digital X-Ray & Ultrasound', 'UPI payment is currently disabled until configured by the centre owner. Please pay at the reception desk.', 1);

-- Service Categories (CT Scan, Ultrasound, Digital X-Ray, Pathology)
INSERT IGNORE INTO `service_categories` (`id`, `name`, `slug`, `icon`, `description`, `display_order`, `is_active`) VALUES
(1, 'Digital X-Ray', 'digital-x-ray', 'scan', 'High-resolution digital radiography for chest, spine, joints and trauma imaging.', 1, 1),
(2, 'Ultrasound', 'ultrasound', 'waves', 'Diagnostic sonography including abdomen, pelvis, obstetric and Doppler scans.', 2, 1),
(3, 'CT Scan', 'ct-scan', 'cpu', 'Computed tomography imaging for head, chest, abdomen and detailed cross-sectional views.', 3, 1),
(4, 'Pathology', 'pathology', 'flask-conical', 'Clinical laboratory blood, urine, thyroid, lipid and preventive health investigations.', 4, 1);

-- Sample Unpublished Services (Pending Owner-Approved Prices)
INSERT IGNORE INTO `services` (`id`, `category_id`, `name`, `slug`, `icon`, `short_description`, `description`, `preparation_instructions`, `important_notes`, `original_price`, `offer_price`, `is_price_approved`, `is_published`, `is_featured`, `display_order`) VALUES
(1, 1, 'Digital X-Ray (Chest PA / AP)', 'digital-x-ray-chest', 'scan', 'Clear digital chest radiograph with rapid reporting.', 'High-definition digital X-Ray imaging of the chest for respiratory and thoracic evaluation.', 'No special fasting required. Remove metallic ornaments from the chest area before the scan.', 'Sample record — publish after owner approves final price.', 500.00, 400.00, 0, 0, 1, 1),
(2, 2, 'Ultrasound Whole Abdomen', 'ultrasound-whole-abdomen', 'waves', 'Comprehensive abdominal sonography for liver, gallbladder, kidneys & spleen.', 'Non-invasive diagnostic ultrasound examination of abdominal organs.', 'Fasting for 6–8 hours prior to the scan is generally advised. Drink water as instructed for bladder evaluation.', 'Sample record — publish after owner approves final price.', 1000.00, 850.00, 0, 0, 1, 2),
(3, 3, 'CT Scan Brain / Head', 'ct-scan-brain', 'cpu', 'Detailed cross-sectional CT imaging of the cranial cavity.', 'Fast, accurate computed tomography scan for neurological and trauma assessment.', 'Remove jewelry, hairpins and eyeglasses. Inform staff if pregnant or allergic to contrast.', 'Sample record — publish after owner approves final price.', 2500.00, 2200.00, 0, 0, 1, 3),
(4, 4, 'Complete Blood Count (CBC) & Lipid Profile', 'pathology-cbc-lipid', 'flask-conical', 'Essential blood & cholesterol panel for preventive screening.', 'Laboratory pathology panel covering CBC, hemoglobin, platelets and lipid markers.', '10–12 hours overnight fasting is recommended for accurate lipid profile results.', 'Sample record — publish after owner approves final price.', 650.00, 550.00, 0, 0, 1, 4);

-- Four Unpublished Sample Doctor Profiles
INSERT IGNORE INTO `doctors` (`id`, `name`, `slug`, `designation`, `specialization`, `experience`, `availability`, `short_intro`, `detailed_intro`, `is_sample`, `is_published`, `is_active`, `display_order`) VALUES
(1, 'Sample Doctor 1 (Unpublished)', 'sample-doctor-1', 'Consultant Radiologist', 'Digital X-Ray & CT Imaging', 'Sample Profile', 'Mon–Sat, 9 AM–9 PM', 'Unpublished sample profile. Replace with verified doctor details in Admin > Doctors.', 'This is a demonstration placeholder profile. The centre owner must enter actual doctor name, verified qualifications and registration before publishing.', 1, 0, 1, 1),
(2, 'Sample Doctor 2 (Unpublished)', 'sample-doctor-2', 'Sonologist', 'Ultrasound & Doppler', 'Sample Profile', 'Mon–Sat, 9 AM–9 PM', 'Unpublished sample profile. Replace with verified doctor details in Admin > Doctors.', 'This is a demonstration placeholder profile. The centre owner must enter actual doctor name, verified qualifications and registration before publishing.', 1, 0, 1, 2),
(3, 'Sample Doctor 3 (Unpublished)', 'sample-doctor-3', 'Consultant Pathologist', 'Clinical Pathology', 'Sample Profile', 'Mon–Sat, 9 AM–9 PM', 'Unpublished sample profile. Replace with verified doctor details in Admin > Doctors.', 'This is a demonstration placeholder profile. The centre owner must enter actual doctor name, verified qualifications and registration before publishing.', 1, 0, 1, 3),
(4, 'Sample Doctor 4 (Unpublished)', 'sample-doctor-4', 'Senior Imaging Specialist', 'Diagnostic Radiology', 'Sample Profile', 'Mon–Sat, 9 AM–9 PM', 'Unpublished sample profile. Replace with verified doctor details in Admin > Doctors.', 'This is a demonstration placeholder profile. The centre owner must enter actual doctor name, verified qualifications and registration before publishing.', 1, 0, 1, 4);

-- Default Time Slots (9 AM to 9 PM, 30-min intervals)
INSERT IGNORE INTO `time_slots` (`id`, `slot_label`, `start_time`, `end_time`, `max_bookings`, `is_active`, `display_order`) VALUES
(1, '09:00 AM - 09:30 AM', '09:00:00', '09:30:00', 4, 1, 1),
(2, '09:30 AM - 10:00 AM', '09:30:00', '10:00:00', 4, 1, 2),
(3, '10:00 AM - 10:30 AM', '10:00:00', '10:30:00', 4, 1, 3),
(4, '10:30 AM - 11:00 AM', '10:30:00', '11:00:00', 4, 1, 4),
(5, '11:00 AM - 11:30 AM', '11:00:00', '11:30:00', 4, 1, 5),
(6, '11:30 AM - 12:00 PM', '11:30:00', '12:00:00', 4, 1, 6),
(7, '12:00 PM - 12:30 PM', '12:00:00', '12:30:00', 4, 1, 7),
(8, '12:30 PM - 01:00 PM', '12:30:00', '13:00:00', 4, 1, 8),
(9, '02:00 PM - 02:30 PM', '14:00:00', '14:30:00', 4, 1, 9),
(10, '02:30 PM - 03:00 PM', '14:30:00', '15:00:00', 4, 1, 10),
(11, '03:00 PM - 03:30 PM', '15:00:00', '15:30:00', 4, 1, 11),
(12, '03:30 PM - 04:00 PM', '15:30:00', '16:00:00', 4, 1, 12),
(13, '04:00 PM - 04:30 PM', '16:00:00', '16:30:00', 4, 1, 13),
(14, '04:30 PM - 05:00 PM', '16:30:00', '17:00:00', 4, 1, 14),
(15, '05:00 PM - 05:30 PM', '17:00:00', '17:30:00', 4, 1, 15),
(16, '05:30 PM - 06:00 PM', '17:30:00', '18:00:00', 4, 1, 16),
(17, '06:00 PM - 06:30 PM', '18:00:00', '18:30:00', 4, 1, 17),
(18, '06:30 PM - 07:00 PM', '18:30:00', '19:00:00', 4, 1, 18),
(19, '07:00 PM - 07:30 PM', '19:00:00', '19:30:00', 4, 1, 19),
(20, '07:30 PM - 08:00 PM', '19:30:00', '20:00:00', 4, 1, 20),
(21, '08:00 PM - 08:30 PM', '20:00:00', '20:30:00', 4, 1, 21),
(22, '08:30 PM - 09:00 PM', '20:30:00', '21:00:00', 4, 1, 22);

-- Gallery Categories
INSERT IGNORE INTO `gallery_categories` (`id`, `name`, `slug`, `display_order`) VALUES
(1, 'Centre Exterior', 'centre-exterior', 1),
(2, 'Reception', 'reception', 2),
(3, 'X-Ray Facilities', 'x-ray-facilities', 3),
(4, 'Ultrasound Facilities', 'ultrasound-facilities', 4),
(5, 'Equipment', 'equipment', 5),
(6, 'Staff', 'staff', 6),
(7, 'Other', 'other', 7);

-- Hero Banners
INSERT IGNORE INTO `banners` (`id`, `title`, `subtitle`, `badge_text`, `cta_primary_text`, `cta_primary_link`, `cta_secondary_text`, `cta_secondary_link`, `display_order`, `is_active`) VALUES
(1, 'Accurate Diagnostic Imaging & Reports You Can Trust', 'Digital X-Ray, Ultrasound, CT Scan & Pathology services in Phulwari Sharif, Patna with fast turnaround and private online report access.', 'Phulwari Sharif, Patna', 'Book Appointment', 'book.php', 'Check Report Status', 'check-report.php', 1, 1),
(2, 'Modern Digital X-Ray, Ultrasound & CT Scan Facilities', 'Patient-friendly diagnostic care beside Kotak Mahindra Bank, opposite Sushil Plaza, B Sector.', '9 AM – 9 PM Open', 'Explore Services', 'services.php', 'Call 9835455204', 'tel:9835455204', 2, 1),
(3, 'Hassle-Free Online Booking & Private Report Portal', 'Schedule your visit online, track your queue number, and download verified PDF reports securely.', 'Instant Queue & PDF', 'Book Now', 'book.php', 'View Pricing', 'pricing.php', 3, 1);

-- Website, Appointment, and Email SMTP Settings
INSERT IGNORE INTO `website_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('business_name', 'Prakash Digital X-Ray & Ultrasound', 'branding'),
('tagline', 'Digital X-Ray, Ultrasound, CT Scan & Pathology Centre', 'branding'),
('logo_path', 'assets/images/logo.svg', 'branding'),
('favicon_path', 'assets/images/favicon.svg', 'branding'),
('primary_color', '#1769AA', 'branding'),
('secondary_color', '#2589D8', 'branding'),
('dark_color', '#103B65', 'branding'),
('phone_primary', '9835455204', 'contact'),
('phone_secondary', '9835455204', 'contact'),
('whatsapp_number', '919835455204', 'contact'),
('email_public', '', 'contact'),
('address', 'Beside Kotak Mahindra Bank, Opposite Sushil Plaza, B Sector, Phulwari Sharif, Patna, Bihar 801505.', 'contact'),
('opening_hours', '9:00 AM – 9:00 PM (Provisional - Daily)', 'contact'),
('maps_lat', '25.5782826', 'contact'),
('maps_lng', '85.0788108', 'contact'),
('maps_url', 'https://www.google.com/maps/place/Prakash+Digital+X-Ray+%26+Ultrasound/@25.5782826,85.0788108', 'contact'),
('about_title', 'We Bring Diagnostic Care Closer to You with Professionalism & Accuracy', 'cms'),
('about_text', 'Prakash Digital X-Ray & Ultrasound serves patients in Phulwari Sharif, Patna with Digital X-Ray, Ultrasound/Sonography, CT Scan, and Pathology investigations. Our focus is timely imaging, clear reporting, respectful patient care, and convenient digital report access.', 'cms'),
('doctors_display_mode', 'grid', 'cms'),
('developer_credit_name', 'Programmer_Deepak', 'footer'),
('developer_credit_url', 'https://prodeepak.free.nf', 'footer'),
('appointment_prefix', 'PRX', 'appointment'),
('instant_booking_enabled', '1', 'appointment'),
('working_days', 'Mon,Tue,Wed,Thu,Fri,Sat,Sun', 'appointment'),
('slot_duration_minutes', '30', 'appointment'),
('notification_poll_seconds', '20', 'notifications'),
('smtp_enabled', '0', 'email'),
('smtp_host', 'smtp.gmail.com', 'email'),
('smtp_port', '587', 'email'),
('smtp_encryption', 'tls', 'email'),
('smtp_username', '', 'email'),
('smtp_app_password', '', 'email'),
('smtp_from_name', 'Prakash Digital X-Ray & Ultrasound', 'email'),
('smtp_from_email', '', 'email');
