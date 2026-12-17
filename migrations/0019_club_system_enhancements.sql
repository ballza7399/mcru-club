-- Migration: 0019_club_system_enhancements
-- Description: รองรับระบบขอจัดตั้ง/ต่ออายุชมรมแบบ 2 ขั้นตอน (อาจารย์ที่ปรึกษา -> กองพัฒฯ), แนบ PDF,
--              อาจารย์ที่ปรึกษาหลายคน, เก็บข้อมูลย้อนหลังแยกตามปีการศึกษา, บันทึกวันเวลาสมัครสมาชิก/อนุมัติ,
--              แบบฟอร์มเอกสารดาวน์โหลด และปรับปรุงสิทธิ์เจ้าหน้าที่กองพัฒฯ/อาจารย์ที่ปรึกษา

SET FOREIGN_KEY_CHECKS = 0;

-- 1. ตารางปีการศึกษา (Academic Years)
CREATE TABLE IF NOT EXISTS `academic_years` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'รหัสอ้างอิงปีการศึกษา (Primary Key)',
  `year_label` varchar(10) NOT NULL COMMENT 'ชื่อปีการศึกษา พ.ศ. เช่น 2568, 2569',
  `is_current` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'สถานะปีการศึกษาปัจจุบัน (1=ปีปัจจุบัน, 0=ปีการศึกษาอื่น/ย้อนหลัง)',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'วันและเวลาที่สร้างข้อมูลปีการศึกษา',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_year_label` (`year_label`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='ตารางเก็บข้อมูลปีการศึกษาสำหรับแยกและเรียกดูข้อมูลชมรมย้อนหลัง';

INSERT INTO `academic_years` (`year_label`, `is_current`) VALUES
('2569', 1)
ON DUPLICATE KEY UPDATE is_current = VALUES(is_current);

-- 2. เพิ่มคอลัมน์วันเวลาสมัครสมาชิกและเข้าสู่ระบบล่าสุดในตาราง users
ALTER TABLE `users`
  ADD COLUMN `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'วันและเวลาที่สมัครสมาชิกเข้าสู่ระบบ' AFTER `avatar`,
  ADD COLUMN `last_login_at` datetime NULL DEFAULT NULL COMMENT 'วันและเวลาที่เข้าสู่ระบบล่าสุด (NULL = ยังไม่เคยเข้าสู่ระบบ)' AFTER `created_at`;

-- 3. อัปเดตตาราง clubs ให้รองรับปีการศึกษา สถานะรออาจารย์ที่ปรึกษา และวันเวลาที่อนุมัติ
ALTER TABLE `clubs`
  MODIFY COLUMN `status` ENUM('pending_advisor', 'pending', 'approved', 'rejected', 'correcting') NOT NULL DEFAULT 'pending_advisor' COMMENT 'สถานะคำขอชมรม: pending_advisor=รออาจารย์ที่ปรึกษาตรวจ, pending=รอเจ้าหน้าที่กองพัฒฯอนุมัติ, approved=อนุมัติแล้ว, rejected=ปฏิเสธ, correcting=ส่งกลับแก้ไข',
  ADD COLUMN `academic_year` varchar(10) NOT NULL DEFAULT '2569' COMMENT 'ปีการศึกษาที่ชมรมเปิดใช้งานล่าสุด เช่น 2569' AFTER `status`,
  ADD COLUMN `request_type` ENUM('establishment', 'renewal') NOT NULL DEFAULT 'establishment' COMMENT 'ประเภทคำขอล่าสุด: establishment=จัดตั้งใหม่, renewal=ต่ออายุชมรม' AFTER `academic_year`,
  ADD COLUMN `advisor_approved_at` datetime NULL DEFAULT NULL COMMENT 'วันและเวลาที่อาจารย์ที่ปรึกษาอนุมัติส่งต่อ' AFTER `member_verification_comment`,
  ADD COLUMN `advisor_approved_by` int NULL DEFAULT NULL COMMENT 'FK อ้างถึง users.id อาจารย์ที่ปรึกษาผู้อนุมัติส่งต่อ' AFTER `advisor_approved_at`,
  ADD COLUMN `approved_at` datetime NULL DEFAULT NULL COMMENT 'วันและเวลาที่เจ้าหน้าที่กองพัฒนานักศึกษาอนุมัติชมรม' AFTER `advisor_approved_by`,
  ADD COLUMN `approved_by` int NULL DEFAULT NULL COMMENT 'FK อ้างถึง users.id เจ้าหน้าที่กองพัฒนานักศึกษาผู้อนุมัติชมรม' AFTER `approved_at`,
  ADD INDEX `idx_clubs_academic_year` (`academic_year`);

UPDATE `clubs` SET `approved_at` = NOW() WHERE `status` = 'approved' AND `approved_at` IS NULL;

-- 4. ตารางอาจารย์ที่ปรึกษาชมรม (รองรับอาจารย์ที่ปรึกษาหลายคนต่อชมรมและแยกตามปีการศึกษา)
CREATE TABLE IF NOT EXISTS `club_advisors` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'รหัสอ้างอิงอาจารย์ที่ปรึกษาชมรม (Primary Key)',
  `club_id` int NOT NULL COMMENT 'FK อ้างถึง clubs.id ชมรมที่รับผิดชอบ',
  `user_id` int NOT NULL COMMENT 'FK อ้างถึง users.id บัญชีอาจารย์ที่ปรึกษา',
  `academic_year` varchar(10) NOT NULL DEFAULT '2569' COMMENT 'ปีการศึกษาที่ปฏิบัติหน้าที่อาจารย์ที่ปรึกษา',
  `is_primary` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'อาจารย์ที่ปรึกษาหลัก (1=หลัก, 0=ร่วม)',
  `added_by` int NULL DEFAULT NULL COMMENT 'FK อ้างถึง users.id ผู้เพิ่มรายชื่ออาจารย์ที่ปรึกษา',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'วันและเวลาที่เพิ่มอาจารย์ที่ปรึกษาเข้าชมรม',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_club_advisor_year` (`club_id`, `user_id`, `academic_year`),
  INDEX `idx_club_advisors_user` (`user_id`),
  INDEX `idx_club_advisors_year` (`academic_year`),
  CONSTRAINT `fk_club_advisors_club` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_club_advisors_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_club_advisors_added_by` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='ตารางเชื่อมความสัมพันธ์อาจารย์ที่ปรึกษากับชมรมแยกตามปีการศึกษา (รองรับหลายคนต่อชมรม)';

-- 5. ตารางคำขอจัดตั้งชมรมใหม่และคำขอต่ออายุชมรมแยกตามปีการศึกษา (พร้อมประวัติการตรวจของอาจารย์และเจ้าหน้าที่)
CREATE TABLE IF NOT EXISTS `club_requests` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'รหัสอ้างอิงคำขอจัดตั้ง/ต่ออายุชมรม (Primary Key)',
  `club_id` int NULL DEFAULT NULL COMMENT 'FK อ้างถึง clubs.id (ใช้เชื่อมกับชมรมเมื่อต่ออายุหรือเมื่อจัดตั้งชมรมแล้ว)',
  `request_type` ENUM('establishment', 'renewal') NOT NULL DEFAULT 'establishment' COMMENT 'ประเภทคำขอ: establishment=ขอจัดตั้งชมรมใหม่, renewal=ขอต่ออายุชมรม',
  `academic_year` varchar(10) NOT NULL DEFAULT '2569' COMMENT 'ปีการศึกษาที่ยื่นคำขอ เช่น 2569',
  `submitted_by` int NOT NULL COMMENT 'FK อ้างถึง users.id นักศึกษาหรือประธานชมรมผู้ยื่นคำขอ',
  `club_name` varchar(100) NOT NULL COMMENT 'ชื่อชมรมตามคำขอ',
  `description` text NULL COMMENT 'รายละเอียดชมรมเบื้องต้น',
  `objectives` text NULL COMMENT 'วัตถุประสงค์ของชมรมเก็บในรูปแบบ JSON',
  `max_members` int NOT NULL DEFAULT 50 COMMENT 'จำนวนสมาชิกสูงสุดที่เปิดรับ',
  `club_logo` varchar(255) NULL DEFAULT NULL COMMENT 'พาธรูปภาพโลโก้ชมรม',
  `qr_code` varchar(255) NULL DEFAULT NULL COMMENT 'พาธรูปภาพ QR Code กลุ่มไลน์ชมรม',
  `document_pdf` varchar(255) NULL DEFAULT NULL COMMENT 'พาธไฟล์เอกสารคำขอรูปแบบ PDF',
  `advisor_id` int NULL DEFAULT NULL COMMENT 'FK อ้างถึง users.id อาจารย์ที่ปรึกษาที่เลือกให้ตรวจสอบ',
  `advisor_name` varchar(150) NULL DEFAULT NULL COMMENT 'ชื่อ-นามสกุลอาจารย์ที่ปรึกษาชมรม',
  `status` ENUM('pending_advisor', 'pending_staff', 'approved', 'correcting', 'rejected') NOT NULL DEFAULT 'pending_advisor' COMMENT 'สถานะคำขอ: pending_advisor=รออาจารย์ตรวจ, pending_staff=รอกองพัฒฯอนุมัติ, approved=อนุมัติแล้ว, correcting=ส่งกลับแก้ไข, rejected=ปฏิเสธ',
  `returned_by_role` ENUM('advisor', 'staff') NULL DEFAULT NULL COMMENT 'บทบาทของผู้ส่งกลับแก้ไขล่าสุด (advisor=อาจารย์, staff=เจ้าหน้าที่กองพัฒฯ)',
  `advisor_comment` text NULL COMMENT 'ข้อความแจ้งจุดแก้ไขหรือความเห็นจากอาจารย์ที่ปรึกษา',
  `advisor_reviewed_at` datetime NULL DEFAULT NULL COMMENT 'วันและเวลาที่อาจารย์ที่ปรึกษาพิจารณาเอกสาร',
  `advisor_reviewed_by` int NULL DEFAULT NULL COMMENT 'FK อ้างถึง users.id อาจารย์ที่ปรึกษาผู้พิจารณา',
  `staff_comment` text NULL COMMENT 'ข้อความแจ้งจุดแก้ไขหรือเหตุผลจากเจ้าหน้าที่กองพัฒนานักศึกษา',
  `staff_reviewed_at` datetime NULL DEFAULT NULL COMMENT 'วันและเวลาที่เจ้าหน้าที่กองพัฒนานักศึกษาพิจารณาเอกสาร',
  `staff_reviewed_by` int NULL DEFAULT NULL COMMENT 'FK อ้างถึง users.id เจ้าหน้าที่กองพัฒนานักศึกษาผู้พิจารณา',
  `approved_at` datetime NULL DEFAULT NULL COMMENT 'วันและเวลาที่อนุมัติผ่านเรียบร้อย',
  `approved_by` int NULL DEFAULT NULL COMMENT 'FK อ้างถึง users.id ผู้อนุมัติคำขอ',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'วันและเวลาที่ยื่นคำขอ',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'วันและเวลาที่ปรับปรุงคำขอล่าสุด',
  PRIMARY KEY (`id`),
  INDEX `idx_club_requests_club` (`club_id`),
  INDEX `idx_club_requests_year` (`academic_year`),
  INDEX `idx_club_requests_status` (`status`),
  INDEX `idx_club_requests_advisor` (`advisor_id`),
  INDEX `idx_club_requests_submitter` (`submitted_by`),
  CONSTRAINT `fk_club_requests_club` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `fk_club_requests_submitter` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_club_requests_advisor` FOREIGN KEY (`advisor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `fk_club_requests_advisor_rev` FOREIGN KEY (`advisor_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `fk_club_requests_staff_rev` FOREIGN KEY (`staff_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `fk_club_requests_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='ตารางเก็บคำขอจัดตั้งชมรมใหม่และคำขอต่ออายุชมรมพร้อมขั้นตอนอนุมัติและวันเวลาย้อนหลัง';

-- 6. อัปเดตตาราง club_members ให้รองรับการเก็บรายชื่อย้อนหลังแยกตามปีการศึกษา
ALTER TABLE `club_members`
  ADD COLUMN `academic_year` varchar(10) NOT NULL DEFAULT '2569' COMMENT 'ปีการศึกษาที่นักศึกษาเป็นสมาชิกชมรม เช่น 2569' AFTER `role_id`,
  ADD UNIQUE INDEX `idx_club_user_year` (`club_id` ASC, `user_id` ASC, `academic_year` ASC),
  DROP INDEX `idx_club_user`,
  ADD INDEX `idx_club_members_year` (`academic_year`);

-- 7. อัปเดตตาราง applications ให้บันทึกวันเวลาที่สมัคร (วัน/เดือน/ปี เวลา) และปีการศึกษา
ALTER TABLE `applications`
  ADD COLUMN `academic_year` varchar(10) NOT NULL DEFAULT '2569' COMMENT 'ปีการศึกษาที่นักศึกษากดสมัครเข้าชมรม' AFTER `status`,
  ADD COLUMN `applied_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'วัน/เดือน/ปี และเวลาที่นักศึกษากดสมัครเข้าชมรม (ใช้อ้างอิงป้องกันการแอบอ้าง)' AFTER `academic_year`,
  ADD INDEX `idx_applications_year` (`academic_year`),
  ADD INDEX `idx_applications_applied_at` (`applied_at`);

-- 8. ตารางไฟล์แบบฟอร์มเอกสารสำหรับดาวน์โหลด (แบบฟอร์มจัดตั้งชมรม / ต่ออายุชมรม)
CREATE TABLE IF NOT EXISTS `document_templates` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'รหัสอ้างอิงแบบฟอร์มเอกสาร (Primary Key)',
  `title` varchar(200) NOT NULL COMMENT 'ชื่อเอกสารแบบฟอร์ม เช่น แบบฟอร์มขอจัดตั้งชมรมใหม่',
  `category` ENUM('establishment', 'renewal', 'other') NOT NULL DEFAULT 'establishment' COMMENT 'หมวดหมู่เอกสาร: establishment=จัดตั้งชมรม, renewal=ต่ออายุชมรม, other=เอกสารอื่นๆ',
  `description` text NULL COMMENT 'คำอธิบายการใช้งานแบบฟอร์ม',
  `file_path` varchar(255) NOT NULL COMMENT 'พาธที่จัดเก็บไฟล์เอกสารบนเซิร์ฟเวอร์',
  `original_filename` varchar(255) NULL DEFAULT NULL COMMENT 'ชื่อไฟล์ต้นฉบับสำหรับดาวน์โหลด',
  `uploaded_by` int NULL DEFAULT NULL COMMENT 'FK อ้างถึง users.id เจ้าหน้าที่ผู้อัปโหลดเอกสาร',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'สถานะเปิดให้ดาวน์โหลด (1=เปิดใช้งาน, 0=ปิดใช้งาน)',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'วันและเวลาที่อัปโหลดเอกสาร',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'วันและเวลาที่แก้ไขล่าสุด',
  PRIMARY KEY (`id`),
  INDEX `idx_doc_templates_category` (`category`),
  CONSTRAINT `fk_doc_templates_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='ตารางเก็บแบบฟอร์มเอกสารขอจัดตั้งชมรมและต่ออายุชมรมสำหรับให้ผู้ใช้งานดาวน์โหลด';

-- 9. เพิ่มบทบาท "อาจารย์ที่ปรึกษาชมรม" (advisor) และปรับปรุงสิทธิ์การใช้งานของ Staff / Advisor
INSERT INTO `roles` (`role_key`, `role_name`, `scope`, `club_id`)
SELECT 'advisor', 'อาจารย์ที่ปรึกษาชมรม', 'system', NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `role_key` = 'advisor' AND `scope` = 'system');

INSERT INTO `permissions` (`id`, `perm_key`, `perm_name`, `scope`) VALUES
(19, 'manage_academic_years', 'จัดการปีการศึกษาและดูข้อมูลย้อนหลัง', 'system'),
(20, 'manage_document_templates', 'จัดการเอกสารแบบฟอร์มดาวน์โหลด', 'system'),
(21, 'review_advisor_requests', 'ตรวจสอบเอกสารจัดตั้ง/ต่ออายุในฐานะอาจารย์ที่ปรึกษา', 'system'),
(22, 'manage_club_advisors', 'จัดการรายชื่ออาจารย์ที่ปรึกษาชมรม', 'system')
ON DUPLICATE KEY UPDATE perm_name = VALUES(perm_name), scope = VALUES(scope);

-- ให้สิทธิ์ใหม่ทั้งหมดกับ Admin (role_id = 1)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 19), (1, 20), (1, 21), (1, 22)
ON DUPLICATE KEY UPDATE role_id = role_id;

-- ให้สิทธิ์ครบถ้วนกับเจ้าหน้าที่กองพัฒนานักศึกษา (staff) ตามขอบเขตหน้าที่
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.perm_id
FROM roles r
CROSS JOIN (
  SELECT 1 AS perm_id UNION ALL
  SELECT 2 UNION ALL
  SELECT 3 UNION ALL
  SELECT 4 UNION ALL
  SELECT 6 UNION ALL
  SELECT 7 UNION ALL
  SELECT 10 UNION ALL
  SELECT 11 UNION ALL
  SELECT 13 UNION ALL
  SELECT 18 UNION ALL
  SELECT 19 UNION ALL
  SELECT 20 UNION ALL
  SELECT 22
) p
WHERE r.role_key = 'staff'
ON DUPLICATE KEY UPDATE role_id = role_id;

-- ให้สิทธิ์สำหรับอาจารย์ที่ปรึกษาชมรม (advisor)
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.perm_id
FROM roles r
CROSS JOIN (
  SELECT 6 AS perm_id UNION ALL
  SELECT 7 UNION ALL
  SELECT 11 UNION ALL
  SELECT 21 UNION ALL
  SELECT 22
) p
WHERE r.role_key = 'advisor'
ON DUPLICATE KEY UPDATE role_id = role_id;

SET FOREIGN_KEY_CHECKS = 1;
