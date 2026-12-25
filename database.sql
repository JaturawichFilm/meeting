-- =====================================================================
-- ฐานข้อมูลระบบบันทึกผลการประชุม สำนักการแพทย์ กรุงเทพมหานคร
-- รองรับ MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.3+
-- วิธีใช้:
--   1. สร้างฐานข้อมูลใน phpMyAdmin (เลือก Collation: utf8mb4_unicode_ci)
--   2. คลิกเลือกฐานข้อมูลที่สร้างไว้ทางเมนูซ้าย
--   3. กดแท็บ Import (นำเข้า) แล้วเลือกไฟล์ database.sql นี้
-- =====================================================================

-- CREATE DATABASE IF NOT EXISTS `spb_meetings` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `spb_meetings`;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- ตารางผู้ใช้งาน (บังคับอีเมล @bangkok.go.th)
-- โครงสร้างสังกัด: สำนักงาน (department) -> ส่วน/ฝ่าย/ศูนย์ (division) -> กลุ่มงาน (work_group)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL COMMENT 'อีเมล @bangkok.go.th',
  `password_hash` VARCHAR(255) NOT NULL COMMENT 'รหัสผ่านแบบเข้ารหัส password_hash',
  `full_name` VARCHAR(150) NOT NULL COMMENT 'ชื่อ-สกุล',
  `department` VARCHAR(150) NOT NULL DEFAULT 'สำนักงานพัฒนาระบบบริการทางการแพทย์' COMMENT 'สำนักงาน',
  `division` VARCHAR(150) DEFAULT NULL COMMENT 'ส่วน / ฝ่าย / ศูนย์ (NULL สำหรับสำนักงานเลขานุการ)',
  `work_group` VARCHAR(150) DEFAULT NULL COMMENT 'กลุ่มงาน (NULL สำหรับฝ่ายที่ไม่มีกลุ่มงานย่อย)',
  `role` ENUM('staff', 'director', 'admin') NOT NULL DEFAULT 'staff' COMMENT 'สิทธิ์ผู้ใช้: staff=เจ้าหน้าที่, director=ผอ.ส่วนฯ, admin=ผู้ดูแลระบบ',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_department` (`department`),
  KEY `idx_users_division` (`division`),
  KEY `idx_users_work_group` (`work_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- ตารางบันทึกผลการประชุม (1-Page Summary)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `meetings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `doc_code` VARCHAR(32) NOT NULL COMMENT 'รหัสเอกสาร เช่น สพบ.-2569-0001',
  `meeting_date` DATE NOT NULL COMMENT 'วันที่เข้าประชุม',
  `meeting_time` TIME NOT NULL COMMENT 'เวลาเริ่มประชุม',
  `meeting_end_time` TIME DEFAULT NULL COMMENT 'เวลาสิ้นสุดประชุม (ไม่บังคับ)',
  `topic` VARCHAR(500) NOT NULL COMMENT 'หัวข้อประชุม',
  `location` VARCHAR(255) DEFAULT NULL COMMENT 'สถานที่ประชุม',
  `department` VARCHAR(150) NOT NULL DEFAULT 'สำนักงานพัฒนาระบบบริการทางการแพทย์' COMMENT 'สำนักงาน',
  `division` VARCHAR(150) DEFAULT NULL COMMENT 'ส่วน / ฝ่าย / ศูนย์',
  `work_group` VARCHAR(150) DEFAULT NULL COMMENT 'กลุ่มงาน',
  `attendee_user_id` INT UNSIGNED DEFAULT NULL COMMENT 'รหัสผู้เข้าประชุมหลัก (อ้างอิงจาก users)',
  `attendee_names` TEXT NOT NULL COMMENT 'รายชื่อผู้เข้าประชุมทั้งหมด (รองรับหลายคน)',
  `summary_1` TEXT DEFAULT NULL COMMENT 'สรุปสาระสำคัญ ข้อ 1',
  `summary_2` TEXT DEFAULT NULL COMMENT 'สรุปสาระสำคัญ ข้อ 2',
  `summary_3` TEXT DEFAULT NULL COMMENT 'สรุปสาระสำคัญ ข้อ 3',
  `summary_4` TEXT DEFAULT NULL COMMENT 'สรุปสาระสำคัญ ข้อ 4',
  `action_1` TEXT DEFAULT NULL COMMENT 'เรื่องที่ต้องดำเนินการ ข้อ 1',
  `assignee_1` VARCHAR(255) DEFAULT NULL COMMENT 'มอบหมาย / ผู้รับผิดชอบ ข้อ 1',
  `action_2` TEXT DEFAULT NULL COMMENT 'เรื่องที่ต้องดำเนินการ ข้อ 2',
  `assignee_2` VARCHAR(255) DEFAULT NULL COMMENT 'มอบหมาย / ผู้รับผิดชอบ ข้อ 2',
  `action_3` TEXT DEFAULT NULL COMMENT 'เรื่องที่ต้องดำเนินการ ข้อ 3',
  `assignee_3` VARCHAR(255) DEFAULT NULL COMMENT 'มอบหมาย / ผู้รับผิดชอบ ข้อ 3',
  `action_4` TEXT DEFAULT NULL COMMENT 'เรื่องที่ต้องดำเนินการ ข้อ 4',
  `assignee_4` VARCHAR(255) DEFAULT NULL COMMENT 'มอบหมาย / ผู้รับผิดชอบ ข้อ 4',
  `summaries_json` LONGTEXT DEFAULT NULL COMMENT 'รายการสรุปสาระสำคัญทั้งหมด (ไม่จำกัดจำนวนข้อ)',
  `actions_json` LONGTEXT DEFAULT NULL COMMENT 'รายการเรื่องที่ต้องดำเนินการ + มอบหมาย + ระยะเวลาทั้งหมด (ไม่จำกัดจำนวนข้อ)',
  `created_by` INT UNSIGNED NOT NULL COMMENT 'ผู้บันทึกข้อมูล',
  `edited_at` DATETIME DEFAULT NULL COMMENT 'วันเวลาที่แก้ไขล่าสุด',
  `deleted_at` DATETIME DEFAULT NULL COMMENT 'วันเวลาที่ลบ (Soft Delete สำหรับกู้คืน)',
  `deleted_by` INT UNSIGNED DEFAULT NULL COMMENT 'ผู้ลบรายการ',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_meetings_doc_code` (`doc_code`),
  KEY `idx_meetings_date` (`meeting_date`),
  KEY `idx_meetings_department` (`department`),
  KEY `idx_meetings_division` (`division`),
  KEY `idx_meetings_work_group` (`work_group`),
  KEY `idx_meetings_created_by` (`created_by`),
  KEY `idx_meetings_deleted_at` (`deleted_at`),
  CONSTRAINT `fk_meetings_attendee_user` FOREIGN KEY (`attendee_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_meetings_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_meetings_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- บัญชีผู้ดูแลระบบ (Admin) ตั้งต้น
-- อีเมล: admin@bangkok.go.th
-- รหัสผ่านเริ่มต้น: admin1234 (แนะนำให้เปลี่ยนรหัสผ่านในหน้าโปรไฟล์หลังเข้าสู่ระบบครั้งแรก)
-- ---------------------------------------------------------------------
INSERT INTO `users` (`email`, `password_hash`, `full_name`, `department`, `division`, `work_group`, `role`) VALUES
(
  'admin@bangkok.go.th',
  '$2y$10$7tNF01w6fHud6z/kOhAd3.IXKaicYnF4zluQaYgXAjJWv4oCfbicG',
  'ผู้ดูแลระบบ (Admin)',
  'สำนักงานพัฒนาระบบบริการทางการแพทย์',
  'ส่วนยุทธศาสตร์ฯ',
  'กลุ่มงานพัฒนาระบบบริการสุขภาพ',
  'admin'
)
ON DUPLICATE KEY UPDATE
  `role` = VALUES(`role`);
