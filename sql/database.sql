-- ============================================================================
-- Integrated College Management and Student Services Portal
-- Database: college_portal_db
-- Compatible with MySQL 5.7+ / MariaDB 10.4+ (XAMPP Default)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `college_portal_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `college_portal_db`;

-- Drop tables in reverse FK dependency order if resetting
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `leave_applications`;
DROP TABLE IF EXISTS `fee_payments`;
DROP TABLE IF EXISTS `admissions`;
DROP TABLE IF EXISTS `student_profiles`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `courses`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Courses Table (Master fee & program catalog)
-- ----------------------------------------------------------------------------
CREATE TABLE `courses` (
  `course_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_code` VARCHAR(20) NOT NULL UNIQUE,
  `course_name` VARCHAR(120) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `duration_years` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `total_fee` DECIMAL(10,2) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Students Table (Core identity record)
-- ----------------------------------------------------------------------------
CREATE TABLE `students` (
  `student_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `register_no` VARCHAR(25) NOT NULL UNIQUE,
  `full_name` VARCHAR(120) NOT NULL,
  `dob` DATE NOT NULL,
  `gender` ENUM('Male','Female','Other') NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `mobile` VARCHAR(15) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `mode_of_study` ENUM('Full-Time On-Campus','Part-Time','Online / Hybrid') NOT NULL DEFAULT 'Full-Time On-Campus',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_students_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses`(`course_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Student Profiles Table (Extended personal, contact & academic details)
-- ----------------------------------------------------------------------------
CREATE TABLE `student_profiles` (
  `profile_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL UNIQUE,
  `address` TEXT NOT NULL,
  `city` VARCHAR(80) DEFAULT NULL,
  `state` VARCHAR(80) DEFAULT NULL,
  `pincode` VARCHAR(12) DEFAULT NULL,
  `blood_group` VARCHAR(10) DEFAULT NULL,
  `emergency_contact_name` VARCHAR(120) DEFAULT NULL,
  `emergency_contact_phone` VARCHAR(15) DEFAULT NULL,
  `qualifying_exam` VARCHAR(100) NOT NULL,
  `score_type` ENUM('Percentage','CGPA') NOT NULL DEFAULT 'Percentage',
  `score_value` DECIMAL(5,2) NOT NULL,
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2026-2027',
  `bio` VARCHAR(500) DEFAULT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_profiles_student`
    FOREIGN KEY (`student_id`) REFERENCES `students`(`student_id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Admissions Table (Application submissions & status tracking)
-- ----------------------------------------------------------------------------
CREATE TABLE `admissions` (
  `admission_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `application_ref` VARCHAR(30) NOT NULL UNIQUE,
  `course_id` INT UNSIGNED NOT NULL,
  `qualifying_exam` VARCHAR(100) NOT NULL,
  `score_type` ENUM('Percentage','CGPA') NOT NULL DEFAULT 'Percentage',
  `score_value` DECIMAL(5,2) NOT NULL,
  `preferred_mode` ENUM('Full-Time On-Campus','Part-Time','Online / Hybrid') NOT NULL,
  `guardian_name` VARCHAR(120) DEFAULT NULL,
  `guardian_phone` VARCHAR(15) DEFAULT NULL,
  `application_status` ENUM('Submitted','Under Review','Approved','Rejected') NOT NULL DEFAULT 'Submitted',
  `remarks` VARCHAR(300) DEFAULT 'Application received and awaiting verification.',
  `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_admissions_status` (`application_status`),
  CONSTRAINT `fk_admissions_student`
    FOREIGN KEY (`student_id`) REFERENCES `students`(`student_id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_admissions_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses`(`course_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Fee Payments Table (Simulated fee transactions & receipts)
-- ----------------------------------------------------------------------------
CREATE TABLE `fee_payments` (
  `payment_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `receipt_no` VARCHAR(30) NOT NULL UNIQUE,
  `student_id` INT UNSIGNED NOT NULL,
  `amount_paid` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('UPI','Credit/Debit Card','Net Banking','Demand Draft','Bank Transfer') NOT NULL,
  `transaction_ref` VARCHAR(60) NOT NULL,
  `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `payment_status` ENUM('Completed','Pending','Failed') NOT NULL DEFAULT 'Completed',
  `remarks` VARCHAR(255) DEFAULT 'Simulated portal fee payment',
  INDEX `idx_payments_student` (`student_id`),
  CONSTRAINT `fk_payments_student`
    FOREIGN KEY (`student_id`) REFERENCES `students`(`student_id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Leave Applications Table (Leave requests & approval workflow)
-- ----------------------------------------------------------------------------
CREATE TABLE `leave_applications` (
  `leave_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `leave_ref` VARCHAR(30) NOT NULL UNIQUE,
  `student_id` INT UNSIGNED NOT NULL,
  `register_no` VARCHAR(25) NOT NULL,
  `leave_type` ENUM('Medical Leave','Casual Leave','Academic / Event Leave','Emergency Leave','Duty Leave') NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `total_days` SMALLINT UNSIGNED NOT NULL,
  `reason` TEXT NOT NULL,
  `supporting_note` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `reviewer_remarks` VARCHAR(255) DEFAULT NULL,
  `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_leaves_student` (`student_id`),
  INDEX `idx_leaves_status` (`status`),
  CONSTRAINT `fk_leaves_student`
    FOREIGN KEY (`student_id`) REFERENCES `students`(`student_id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data
-- ============================================================================

INSERT INTO `courses` (`course_code`, `course_name`, `department`, `duration_years`, `total_fee`) VALUES
('CSE-BT', 'B.Tech Computer Science & Engineering', 'Computer Science', 4, 120000.00),
('AI-BT',  'B.Tech Artificial Intelligence & Data Science', 'Computer Science', 4, 135000.00),
('ECE-BT', 'B.Tech Electronics & Communication', 'Electrical & Electronics', 4, 110000.00),
('BCA-UG', 'Bachelor of Computer Applications (BCA)', 'Computer Applications', 3, 75000.00),
('MCA-PG', 'Master of Computer Applications (MCA)', 'Computer Applications', 2, 95000.00),
('MBA-PG', 'Master of Business Administration (MBA)', 'Management Studies', 2, 150000.00);

-- Demo password for all seeded student accounts: student123
INSERT INTO `students` (`register_no`, `full_name`, `dob`, `gender`, `email`, `mobile`, `password_hash`, `course_id`, `mode_of_study`) VALUES
('1JT24CS001', 'Aarav Sharma', '2004-05-14', 'Male',   'aarav.sharma@jyothyit.ac.in', '9876543210', '$2y$10$9OJ8dFo0P5To.V9RJNlKpObekAvebhVIciaPCFCtnYsxJ2Oyf3fl.', 1, 'Full-Time On-Campus'),
('1JT24MC002', 'Priya Nair',   '2003-11-22', 'Female', 'priya.nair@jyothyit.ac.in',   '9845012345', '$2y$10$9OJ8dFo0P5To.V9RJNlKpObekAvebhVIciaPCFCtnYsxJ2Oyf3fl.', 5, 'Full-Time On-Campus'),
('1JT24BC003', 'Rohan Verma',  '2005-02-09', 'Male',   'rohan.verma@jyothyit.ac.in',  '9765432189', '$2y$10$9OJ8dFo0P5To.V9RJNlKpObekAvebhVIciaPCFCtnYsxJ2Oyf3fl.', 4, 'Online / Hybrid');

INSERT INTO `student_profiles`
(`student_id`, `address`, `city`, `state`, `pincode`, `blood_group`, `emergency_contact_name`, `emergency_contact_phone`, `qualifying_exam`, `score_type`, `score_value`, `academic_year`, `bio`) VALUES
(1, '42 Indiranagar 100 Feet Road, Near Metro Station', 'Bengaluru', 'Karnataka', '560038', 'O+', 'Rajesh Sharma', '9876500011', 'Higher Secondary (12th CBSE)', 'Percentage', 92.40, '2026-2027', 'Interested in full-stack web engineering, cloud systems, and competitive programming.'),
(2, '18 Marine Drive Apartments, MG Road', 'Kochi', 'Kerala', '682011', 'A+', 'Meera Nair', '9845000022', 'B.Sc Computer Science', 'CGPA', 8.85, '2026-2027', 'Passionate about distributed databases, analytics, and UI design.'),
(3, '74 Civil Lines, Model Town Extension', 'Pune', 'Maharashtra', '411001', 'B+', 'Sanjay Verma', '9765400033', 'Higher Secondary (12th ISC)', 'Percentage', 86.20, '2026-2027', 'Aspiring software developer exploring PHP, JavaScript, and mobile web apps.');

INSERT INTO `admissions`
(`student_id`, `application_ref`, `course_id`, `qualifying_exam`, `score_type`, `score_value`, `preferred_mode`, `guardian_name`, `guardian_phone`, `application_status`, `remarks`, `submitted_at`) VALUES
(1, 'ADM-2026-0001', 1, 'Higher Secondary (12th CBSE)', 'Percentage', 92.40, 'Full-Time On-Campus', 'Rajesh Sharma', '9876500011', 'Approved', 'All academic documents verified. Admission confirmed.', '2026-06-15 10:30:00'),
(2, 'ADM-2026-0002', 5, 'B.Sc Computer Science', 'CGPA', 8.85, 'Full-Time On-Campus', 'Meera Nair', '9845000022', 'Approved', 'Degree certificate verified. Provisional enrollment completed.', '2026-06-20 14:15:00'),
(3, 'ADM-2026-0003', 4, 'Higher Secondary (12th ISC)', 'Percentage', 86.20, 'Online / Hybrid', 'Sanjay Verma', '9765400033', 'Under Review', 'Pending final verification of migration certificate.', '2026-07-02 09:45:00');

INSERT INTO `fee_payments`
(`receipt_no`, `student_id`, `amount_paid`, `payment_method`, `transaction_ref`, `payment_date`, `payment_status`, `remarks`) VALUES
('RCP-2026-0001', 1, 50000.00, 'Net Banking', 'TXN-SIM-20260705-A101', '2026-07-05 11:20:00', 'Completed', 'First installment - Admission & Tuition Fee'),
('RCP-2026-0002', 1, 30000.00, 'UPI',         'TXN-SIM-20260812-A204', '2026-08-12 16:45:00', 'Completed', 'Second installment - Semester I Tuition'),
('RCP-2026-0003', 2, 95000.00, 'Credit/Debit Card', 'TXN-SIM-20260710-P301', '2026-07-10 13:10:00', 'Completed', 'Full annual program fee settled'),
('RCP-2026-0004', 3, 25000.00, 'UPI',         'TXN-SIM-20260718-R401', '2026-07-18 10:05:00', 'Completed', 'Initial seat confirmation payment');

INSERT INTO `leave_applications`
(`leave_ref`, `student_id`, `register_no`, `leave_type`, `start_date`, `end_date`, `total_days`, `reason`, `supporting_note`, `status`, `reviewer_remarks`, `applied_at`) VALUES
('LVE-2026-0001', 1, '1JT24CS001', 'Medical Leave', '2026-09-08', '2026-09-10', 3, 'Suffering from viral fever; advised rest by physician.', 'Medical prescription available for verification.', 'Approved', 'Approved by Faculty Advisor.', '2026-09-07 09:00:00'),
('LVE-2026-0002', 1, '1JT24CS001', 'Academic / Event Leave', '2026-10-18', '2026-10-19', 2, 'Participating in Inter-College National Hackathon finals.', 'Team registration ID: HACK-4421', 'Pending', NULL, '2026-10-10 15:25:00'),
('LVE-2026-0003', 1, '1JT24CS001', 'Casual Leave', '2026-08-22', '2026-08-22', 1, 'Attending family function outside city.', NULL, 'Rejected', 'Lab internal assessment scheduled on this date.', '2026-08-19 18:10:00'),
('LVE-2026-0004', 2, '1JT24MC002', 'Duty Leave', '2026-10-02', '2026-10-03', 2, 'Representing department at AI Research Symposium.', 'Invitation letter submitted to HoD.', 'Approved', 'Duty leave sanctioned.', '2026-09-25 11:40:00'),
('LVE-2026-0005', 3, '1JT24BC003', 'Emergency Leave', '2026-11-04', '2026-11-05', 2, 'Urgent domestic travel required for family member hospitalization.', NULL, 'Pending', NULL, '2026-11-03 08:15:00');
