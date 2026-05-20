-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: May 20, 2026 at 10:39 AM
-- Server version: 11.8.6-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u629037794_NipunIndia`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_years`
--

CREATE TABLE `academic_years` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `academic_years`
--

INSERT INTO `academic_years` (`id`, `franchise_id`, `academic_year`, `starts_on`, `ends_on`, `is_current`, `is_deleted`, `created_by`, `updated_by`, `ip_address`, `device_info`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-2027', '2026-04-01', '2027-03-31', 1, 0, 1, 1, '45.112.28.25', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-19 03:55:22', '2026-05-19 03:55:27'),
(2, 19, '2027-2026', '2025-04-01', '2026-03-31', 0, 0, 19, 19, '45.112.28.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-20 02:47:21', '2026-05-20 02:47:21');

-- --------------------------------------------------------

--
-- Table structure for table `admin_notifications`
--

CREATE TABLE `admin_notifications` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'general',
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_notifications`
--

INSERT INTO `admin_notifications` (`id`, `title`, `message`, `type`, `read_at`, `created_at`) VALUES
(1, 'Student exam passed', 'kakaji passed Diploma In Computer Application (DCA) with 94.00%. Certificate pending.', 'exam_result', NULL, '2026-03-14 10:42:04'),
(2, 'Student exam passed', 'done srinu passed Diploma In Computer Application (DCA) with 45.00%. Certificate pending.', 'exam_result', NULL, '2026-03-14 12:36:03'),
(3, 'Student exam passed', 'baresh passed Diploma In Computer Application (DCA) with 40.00%. Certificate pending.', 'exam_result', NULL, '2026-03-14 12:57:39'),
(4, 'Student exam passed', 'R RAVI passed Diploma In Computer Application (DCA) with 54.00%. Certificate pending.', 'exam_result', NULL, '2026-03-14 14:47:00'),
(5, 'Student exam passed', 'MOHAN passed Diploma In Computer Application (DCA) with 40.00%. Certificate pending.', 'exam_result', NULL, '2026-03-14 15:26:36'),
(6, 'Student exam passed', 'SUDHA passed Diploma In Computer Application (DCA) with 52.00%. Certificate pending.', 'exam_result', NULL, '2026-03-14 15:40:39'),
(7, 'Student exam passed', 'suma passed Diploma In Computer Application (DCA) with 66.00%. Certificate pending.', 'exam_result', NULL, '2026-03-14 17:26:16'),
(8, 'Student exam passed', 'Karne Savitha passed Post Graduate Diploma in Computer Application (PGDCA) with 100.00%. Certificate pending.', 'exam_result', NULL, '2026-03-18 06:37:51'),
(9, 'Student exam passed', 'Ravi Landeri passed Diploma In Computer Application (DCA) with 56.00%. Certificate pending.', 'exam_result', NULL, '2026-03-18 12:09:45'),
(10, 'Student exam passed', 'Done Masnasa passed Diploma In Computer Application (DCA) with 77.00%. Certificate pending.', 'exam_result', NULL, '2026-03-18 12:22:47'),
(11, 'Student exam passed', 'M Meena passed Diploma In Computer Application (DCA) with 57.00%. Certificate pending.', 'exam_result', NULL, '2026-03-19 04:03:28'),
(12, 'Student exam passed', 'SANDY RANI passed Diploma In Computer Application (DCA) with 57.00%. Certificate pending.', 'exam_result', NULL, '2026-03-19 05:12:31'),
(13, 'Student exam passed', 'DONIPALA  KALYANI passed Post Graduate Diploma in Computer Application (PGDCA) with 96.00%. Certificate pending.', 'exam_result', NULL, '2026-03-20 06:48:46'),
(14, 'Student exam passed', 'Ramana passed Post Graduate Diploma in Computer Application (PGDCA) with 74.00%. Certificate pending.', 'exam_result', NULL, '2026-03-20 08:08:23'),
(15, 'Student exam passed', 'Anumalla Shirisha passed Post Graduate Diploma in Computer Application (PGDCA) with 92.00%. Certificate pending.', 'exam_result', NULL, '2026-03-24 06:36:55'),
(16, 'Student exam passed', 'Mohammed Amer Ahmed passed Auto cad 2D & 3D with 94.00%. Certificate pending.', 'exam_result', NULL, '2026-03-24 11:36:55'),
(17, 'Student exam passed', 'Chittyala Akhila passed Advanced Excel with 96.00%. Certificate pending.', 'exam_result', NULL, '2026-03-25 06:31:46'),
(18, 'Student exam passed', 'Suriineni Swapna passed Post Graduate Diploma in Computer Application (PGDCA) with 98.00%. Certificate pending.', 'exam_result', NULL, '2026-03-25 07:16:50'),
(19, 'Student exam passed', 'Donipala Kalyani passed Post Graduate Diploma in Computer Application (PGDCA) with 96.00%. Certificate pending.', 'exam_result', NULL, '2026-03-26 07:08:06'),
(20, 'Student exam passed', 'Karne Savitha passed Advanced Excel with 98.00%. Certificate pending.', 'exam_result', NULL, '2026-03-26 11:19:22'),
(21, 'Student exam passed', 'Mohammed Abdul Rehan passed Auto cad 2D & 3D with 100.00%. Certificate pending.', 'exam_result', NULL, '2026-03-28 10:33:10'),
(22, 'Student exam passed', 'Mohammad Ayan passed Auto cad 2D & 3D with 98.00%. Certificate pending.', 'exam_result', NULL, '2026-03-28 10:33:15'),
(23, 'Student exam passed', 'KESULA SUSHMA passed Post Graduate Diploma in Computer Application (PGDCA) with 94.00%. Certificate pending.', 'exam_result', NULL, '2026-03-29 07:25:33'),
(24, 'Student exam passed', 'Landeri Ravi passed Post Graduate Diploma in Computer Application (PGDCA) with 94.00%. Certificate pending.', 'exam_result', NULL, '2026-03-31 06:31:37'),
(25, 'Student exam passed', 'Mohammed Shahbaz Khan passed Auto cad 2D & 3D with 96.00%. Certificate pending.', 'exam_result', NULL, '2026-04-04 05:08:20'),
(26, 'Student exam passed', 'Mohammed Shahbaz Khan passed Mechanical Electrical plumbing (MEP) with 100.00%. Certificate pending.', 'exam_result', NULL, '2026-04-04 05:19:27'),
(27, 'Student exam passed', 'MUKKERA VINAY passed Post Graduate Diploma in Computer Application (PGDCA) with 72.00%. Certificate pending.', 'exam_result', NULL, '2026-04-06 09:16:02'),
(28, 'Student exam passed', 'DURGAM RAVEENA passed Post Graduate Diploma in Computer Application (PGDCA) with 76.00%. Certificate pending.', 'exam_result', NULL, '2026-04-08 05:09:37'),
(29, 'Student exam passed', 'Jadi sandhya passed Post Graduate Diploma in Computer Application (PGDCA) with 78.00%. Certificate pending.', 'exam_result', NULL, '2026-04-08 05:29:48'),
(30, 'Student exam passed', 'DURGAM BHARATHI passed Post Graduate Diploma in Computer Application (PGDCA) with 76.00%. Certificate pending.', 'exam_result', NULL, '2026-04-08 09:30:24'),
(31, 'Student exam passed', 'KOTHURI AKHIL passed Post Graduate Diploma in Computer Application (PGDCA) with 72.00%. Certificate pending.', 'exam_result', NULL, '2026-04-10 07:12:01'),
(32, 'Student exam passed', 'EPPAPALLI NISHWANTH passed Post Graduate Diploma in Computer Application (PGDCA) with 82.00%. Certificate pending.', 'exam_result', NULL, '2026-04-10 07:25:08'),
(33, 'Student exam passed', 'ULLI PRANITH passed Post Graduate Diploma in Computer Application (PGDCA) with 90.00%. Certificate pending.', 'exam_result', NULL, '2026-04-10 07:30:23'),
(34, 'Student exam passed', 'GUGLAVATH SINDHUTULANI passed Post Graduate Diploma in Computer Application (PGDCA) with 90.00%. Certificate pending.', 'exam_result', NULL, '2026-04-10 09:32:25'),
(35, 'Student exam passed', 'CHILUKA SRIDHAR passed Post Graduate Diploma in Computer Application (PGDCA) with 88.00%. Certificate pending.', 'exam_result', NULL, '2026-04-11 13:00:11'),
(36, 'Student exam passed', 'JUMBARTHI POOJITHA passed Post Graduate Diploma in Computer Application (PGDCA) with 78.00%. Certificate pending.', 'exam_result', NULL, '2026-04-15 10:22:36'),
(37, 'Student exam passed', 'CHITYALA SANDYA passed Post Graduate Diploma in Computer Application (PGDCA) with 86.00%. Certificate pending.', 'exam_result', NULL, '2026-04-15 10:33:54'),
(38, 'Student exam passed', 'chakapuram ramya passed Post Graduate Diploma in Computer Application (PGDCA) with 84.00%. Certificate pending.', 'exam_result', NULL, '2026-04-15 10:39:41'),
(39, 'Student exam passed', 'Rapala Kavyasri passed Post Graduate Diploma in Computer Application (PGDCA) with 92.00%. Certificate pending.', 'exam_result', NULL, '2026-04-19 05:14:17'),
(40, 'Student exam passed', 'Navva Abhinandhan passed Post Graduate Diploma in Computer Application (PGDCA) with 96.00%. Certificate pending.', 'exam_result', NULL, '2026-04-24 11:29:22'),
(41, 'Student exam passed', 'UTHKAM DHANURAJ passed Post Graduate Diploma in Computer Application (PGDCA) with 86.00%. Certificate pending.', 'exam_result', NULL, '2026-04-25 06:32:00'),
(42, 'Student exam passed', 'Chintakindi Madhuri passed Basic Sewing Machine Operator with 92.00%. Certificate pending.', 'exam_result', NULL, '2026-04-30 07:25:44'),
(43, 'Student exam passed', 'PULLURI PRAVANYA passed Basic Sewing Machine Operator with 90.00%. Certificate pending.', 'exam_result', NULL, '2026-04-30 08:34:43'),
(44, 'Student exam passed', 'PULLURI SOUJANYA passed Basic Sewing Machine Operator with 84.00%. Certificate pending.', 'exam_result', NULL, '2026-04-30 08:56:54'),
(45, 'Student exam passed', 'POTHARAJU MANEENDRA passed Post Graduate Diploma in Computer Application (PGDCA) with 86.00%. Certificate pending.', 'exam_result', NULL, '2026-05-01 03:15:03'),
(46, 'Student exam passed', 'Shanigarapu Akshay Kumar passed Post Graduate Diploma in Computer Application (PGDCA) with 96.00%. Certificate pending.', 'exam_result', NULL, '2026-05-01 11:10:18'),
(47, 'Student exam passed', 'POTHARAJU RUTHWIK passed Diploma In Computer Application (DCA) with 74.00%. Certificate pending.', 'exam_result', NULL, '2026-05-03 06:34:14'),
(48, 'Student exam passed', 'Godikekar Saxen passed Diploma In Computer Application (DCA) with 88.00%. Certificate pending.', 'exam_result', NULL, '2026-05-11 08:50:31'),
(49, 'Student exam passed', 'GADUPU HARINI passed Post Graduate Diploma in Computer Application (PGDCA) with 82.00%. Certificate pending.', 'exam_result', NULL, '2026-05-12 06:12:11'),
(50, 'Student exam passed', 'ISRAA UDDIN passed Post Graduate Diploma in Computer Application (PGDCA) with 82.00%. Certificate pending.', 'exam_result', NULL, '2026-05-12 07:12:26'),
(51, 'Student exam passed', 'SHANIGARAPU RAJESHWARI passed Post Graduate Diploma in Computer Application (PGDCA) with 94.00%. Certificate pending.', 'exam_result', NULL, '2026-05-14 08:29:31'),
(52, 'Student exam passed', 'ATTINENI NAGALATHA passed Post Graduate Diploma in Computer Application (PGDCA) with 96.00%. Certificate pending.', 'exam_result', NULL, '2026-05-14 08:54:33'),
(53, 'Student exam passed', 'ATTINENI RATHISHA passed Post Graduate Diploma in Computer Application (PGDCA) with 82.00%. Certificate pending.', 'exam_result', NULL, '2026-05-14 09:07:16');

-- --------------------------------------------------------

--
-- Table structure for table `ai_governance_insights`
--

CREATE TABLE `ai_governance_insights` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `insight_scope` enum('Academic','Financial','Operational','Global') DEFAULT NULL,
  `summary_text` text DEFAULT NULL,
  `criticality_level` int(11) DEFAULT NULL COMMENT '1-10',
  `action_required` tinyint(1) DEFAULT 0,
  `generated_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_teacher_lesson_plans`
--

CREATE TABLE `ai_teacher_lesson_plans` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `topic_name` varchar(255) DEFAULT NULL,
  `generated_content` text DEFAULT NULL,
  `ai_model_version` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_timetable_schedules`
--

CREATE TABLE `ai_timetable_schedules` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `day_of_week` enum('Mon','Tue','Wed','Thu','Fri','Sat') DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `room_number` varchar(20) DEFAULT NULL,
  `optimization_score` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `alumni_venture_contributions`
--

CREATE TABLE `alumni_venture_contributions` (
  `id` int(11) NOT NULL,
  `alumni_id` int(11) NOT NULL,
  `contribution_type` enum('Donation','Mentorship','Investment') DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT 0.00,
  `project_name` varchar(100) DEFAULT NULL,
  `status` enum('pending','active','completed') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `batch_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `assignment_type` enum('mcq','descriptive') NOT NULL DEFAULT 'descriptive',
  `due_date` date DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`id`, `franchise_id`, `course_id`, `batch_id`, `title`, `description`, `assignment_type`, `due_date`, `created_at`) VALUES
(1, 1, 5, NULL, 'test1', '', 'mcq', '2026-05-01', '2026-05-01 21:02:39');

-- --------------------------------------------------------

--
-- Table structure for table `assignment_questions`
--

CREATE TABLE `assignment_questions` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `options_json` text DEFAULT NULL,
  `correct_option` varchar(255) DEFAULT NULL,
  `marks` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assignment_questions`
--

INSERT INTO `assignment_questions` (`id`, `assignment_id`, `question_text`, `options_json`, `correct_option`, `marks`) VALUES
(1, 1, 'What is the main purpose of a sewing machine?', '{\"A\":\"Cooking\",\"B\":\"Stitching clothes\",\"C\":\"Washing clothes\",\"D\":\"Ironing clothes\"}', 'B', 1);

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `section_id` int(11) DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('present','absent','late','half_day') DEFAULT 'present',
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance_logs`
--

CREATE TABLE `attendance_logs` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `biometric_id` varchar(50) NOT NULL,
  `punch_time` datetime NOT NULL,
  `punch_type` enum('in','out','auto') DEFAULT 'auto',
  `device_sn` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `actor_user_id` int(11) DEFAULT NULL,
  `module_name` varchar(80) NOT NULL,
  `action_name` varchar(80) NOT NULL,
  `entity_name` varchar(80) NOT NULL,
  `entity_id` bigint(20) DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `batch_students`
--

CREATE TABLE `batch_students` (
  `id` int(11) NOT NULL,
  `batch_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `batch_students`
--

INSERT INTO `batch_students` (`id`, `batch_id`, `student_id`, `created_at`) VALUES
(1, 2, 109, '2026-04-24 16:39:34'),
(2, 1, 110, '2026-04-24 16:39:34'),
(3, 1, 111, '2026-04-24 16:39:34'),
(4, 2, 112, '2026-04-24 16:39:34'),
(5, 2, 113, '2026-04-24 16:39:34'),
(6, 2, 114, '2026-04-24 16:39:34'),
(7, 2, 115, '2026-04-24 16:39:34'),
(8, 2, 116, '2026-04-24 16:39:34'),
(9, 2, 117, '2026-04-24 16:39:34'),
(10, 2, 118, '2026-04-24 16:39:34'),
(11, 2, 119, '2026-04-24 16:39:34'),
(12, 2, 120, '2026-04-24 16:39:34'),
(13, 2, 121, '2026-04-24 16:39:34'),
(14, 2, 122, '2026-04-24 16:39:34'),
(55, 2, 123, '2026-04-25 05:10:15'),
(72, 2, 124, '2026-04-25 05:31:58'),
(88, 2, 125, '2026-04-25 05:54:20'),
(100, 2, 126, '2026-04-25 06:19:52'),
(105, 3, 127, '2026-04-25 06:25:20'),
(292, 8, 128, '2026-04-25 08:29:45'),
(296, 7, 129, '2026-04-25 08:55:38'),
(304, 7, 130, '2026-04-25 09:10:48'),
(308, 7, 131, '2026-04-25 09:20:33'),
(319, 7, 132, '2026-04-25 09:40:44'),
(324, 5, 133, '2026-04-25 09:52:09'),
(328, 5, 134, '2026-04-25 10:01:47'),
(333, 5, 135, '2026-04-25 10:24:45'),
(345, 5, 136, '2026-04-25 10:34:13'),
(352, 5, 137, '2026-04-25 10:45:58'),
(537, 8, 138, '2026-04-27 05:04:07'),
(560, 7, 139, '2026-04-27 06:03:14'),
(566, 7, 140, '2026-04-27 06:37:30'),
(578, 7, 141, '2026-04-27 06:49:23'),
(582, 7, 142, '2026-04-27 06:55:02'),
(595, 7, 143, '2026-04-27 07:16:22'),
(599, 5, 143, '2026-04-27 07:18:45'),
(654, 5, 144, '2026-04-28 05:01:44'),
(659, 7, 145, '2026-04-28 05:12:54'),
(668, 5, 146, '2026-04-28 05:29:54'),
(680, 6, 147, '2026-04-28 06:27:46'),
(704, 10, 148, '2026-04-28 10:04:25'),
(718, 7, 149, '2026-04-29 03:22:25'),
(722, 7, 150, '2026-04-29 03:26:57'),
(726, 5, 151, '2026-04-29 03:33:59'),
(730, 6, 152, '2026-04-29 03:41:27'),
(734, 6, 153, '2026-04-29 03:48:25'),
(767, 13, 154, '2026-04-29 07:55:04'),
(772, 2, 155, '2026-04-29 10:01:59'),
(812, 14, 156, '2026-04-30 04:27:32'),
(831, 13, 157, '2026-04-30 04:54:28'),
(866, 14, 158, '2026-04-30 08:21:40'),
(885, 14, 159, '2026-04-30 08:45:18'),
(975, 10, 160, '2026-04-30 10:21:29'),
(1014, 17, 161, '2026-04-30 10:46:53'),
(1026, 17, 162, '2026-04-30 10:55:19'),
(1031, 17, 163, '2026-04-30 11:02:01'),
(1036, 17, 164, '2026-04-30 11:07:50'),
(1040, 17, 165, '2026-04-30 11:11:42'),
(1053, 17, 166, '2026-04-30 11:17:21'),
(1057, 18, 167, '2026-04-30 11:19:56'),
(1061, 17, 168, '2026-04-30 11:22:23'),
(1096, 17, 169, '2026-04-30 11:26:24'),
(1101, 18, 170, '2026-04-30 11:26:29'),
(1106, 19, 171, '2026-04-30 11:27:25'),
(1114, 17, 172, '2026-04-30 11:32:15'),
(1118, 18, 173, '2026-04-30 11:34:05'),
(1122, 19, 174, '2026-04-30 11:39:20'),
(1125, 18, 175, '2026-04-30 11:39:36'),
(1130, 17, 176, '2026-04-30 11:42:14'),
(1134, 18, 177, '2026-04-30 11:45:46'),
(1138, 17, 178, '2026-04-30 11:46:08'),
(1142, 17, 179, '2026-04-30 11:49:50'),
(1146, 18, 180, '2026-04-30 11:50:50'),
(1150, 19, 181, '2026-04-30 11:51:36'),
(1154, 17, 182, '2026-04-30 11:53:34'),
(1158, 18, 183, '2026-04-30 11:56:46'),
(1162, 17, 184, '2026-04-30 11:57:15'),
(1166, 17, 185, '2026-04-30 12:01:05'),
(1170, 19, 186, '2026-04-30 12:02:34'),
(1174, 18, 187, '2026-04-30 12:03:10'),
(1178, 17, 188, '2026-04-30 12:05:27'),
(1183, 18, 189, '2026-04-30 12:08:58'),
(1194, 19, 190, '2026-04-30 12:13:13'),
(1197, 17, 191, '2026-04-30 12:15:31'),
(1201, 18, 192, '2026-04-30 12:15:51'),
(1207, 17, 193, '2026-04-30 12:20:13'),
(1212, 17, 194, '2026-04-30 12:24:39'),
(1217, 17, 195, '2026-04-30 12:27:56'),
(1244, 5, 196, '2026-05-01 04:13:23'),
(1248, 5, 197, '2026-05-01 04:21:34'),
(1252, 5, 198, '2026-05-01 04:26:26'),
(1257, 5, 199, '2026-05-01 04:38:58'),
(1262, 7, 200, '2026-05-01 04:44:48'),
(1266, 7, 201, '2026-05-01 04:49:44'),
(1270, 7, 202, '2026-05-01 04:56:42'),
(1274, 7, 203, '2026-05-01 05:02:33'),
(1278, 7, 204, '2026-05-01 05:10:13'),
(1285, 7, 205, '2026-05-01 05:18:31'),
(1290, 19, 206, '2026-05-01 05:28:41'),
(1294, 5, 207, '2026-05-01 05:32:37'),
(1298, 19, 208, '2026-05-01 05:38:26'),
(1303, 18, 209, '2026-05-01 05:41:48'),
(1309, 19, 210, '2026-05-01 05:47:09'),
(1313, 7, 211, '2026-05-01 05:53:23'),
(1317, 18, 212, '2026-05-01 05:53:43'),
(1322, 19, 213, '2026-05-01 05:56:06'),
(1329, 18, 214, '2026-05-01 06:02:53'),
(1333, 19, 215, '2026-05-01 06:05:23'),
(1337, 7, 216, '2026-05-01 06:09:11'),
(1341, 18, 217, '2026-05-01 06:12:22'),
(1345, 19, 218, '2026-05-01 06:17:08'),
(1348, 18, 219, '2026-05-01 06:21:00'),
(1352, 18, 220, '2026-05-01 06:26:00'),
(1355, 7, 221, '2026-05-01 06:26:11'),
(1360, 7, 222, '2026-05-01 06:34:58'),
(1365, 7, 223, '2026-05-01 06:36:57'),
(1369, 18, 224, '2026-05-01 06:41:27'),
(1373, 7, 225, '2026-05-01 06:45:49'),
(1378, 18, 226, '2026-05-01 06:51:56'),
(1381, 7, 227, '2026-05-01 06:54:19'),
(1388, 7, 228, '2026-05-01 07:07:23'),
(1392, 18, 229, '2026-05-01 07:09:16'),
(1396, 18, 230, '2026-05-01 07:14:43'),
(1400, 7, 231, '2026-05-01 07:15:27'),
(1404, 18, 232, '2026-05-01 07:19:35'),
(1408, 7, 233, '2026-05-01 07:22:40'),
(1412, 18, 234, '2026-05-01 07:25:37'),
(1416, 7, 235, '2026-05-01 07:30:37'),
(1420, 18, 236, '2026-05-01 07:33:32'),
(1425, 18, 237, '2026-05-01 07:44:43'),
(1429, 7, 238, '2026-05-01 07:45:40'),
(1433, 18, 239, '2026-05-01 07:50:07'),
(1443, 18, 240, '2026-05-01 07:55:03'),
(1451, 18, 241, '2026-05-01 08:00:13'),
(1455, 18, 242, '2026-05-01 08:03:43'),
(1464, 18, 243, '2026-05-01 08:06:41'),
(1489, 19, 244, '2026-05-01 08:39:37'),
(1493, 19, 245, '2026-05-01 08:50:27'),
(1497, 19, 246, '2026-05-01 08:58:23'),
(1502, 19, 247, '2026-05-01 09:08:23'),
(1508, 5, 248, '2026-05-01 09:19:23'),
(1513, 17, 249, '2026-05-01 09:21:17'),
(1517, 17, 250, '2026-05-01 09:25:10'),
(1523, 17, 251, '2026-05-01 09:28:40'),
(1527, 5, 252, '2026-05-01 09:30:17'),
(1531, 19, 253, '2026-05-01 09:31:21'),
(1535, 17, 254, '2026-05-01 09:31:52'),
(1540, 17, 255, '2026-05-01 09:35:11'),
(1552, 19, 256, '2026-05-01 09:37:28'),
(1558, 5, 257, '2026-05-01 09:40:00'),
(1562, 19, 258, '2026-05-01 09:42:23'),
(1567, 17, 259, '2026-05-01 09:43:22'),
(1572, 17, 260, '2026-05-01 09:46:47'),
(1576, 19, 261, '2026-05-01 09:47:43'),
(1580, 5, 262, '2026-05-01 09:50:20'),
(1583, 17, 263, '2026-05-01 09:51:17'),
(1589, 17, 264, '2026-05-01 09:54:25'),
(1593, 19, 265, '2026-05-01 09:54:49'),
(1598, 17, 266, '2026-05-01 09:57:23'),
(1601, 19, 267, '2026-05-01 09:58:59'),
(1608, 5, 268, '2026-05-01 09:59:27'),
(1619, 19, 269, '2026-05-01 10:03:14'),
(1625, 5, 270, '2026-05-01 10:06:01'),
(1633, 5, 271, '2026-05-01 10:10:53'),
(1639, 10, 272, '2026-05-01 10:17:05'),
(1642, 5, 273, '2026-05-01 10:17:44'),
(1655, 10, 274, '2026-05-01 11:01:22'),
(1734, 19, 275, '2026-05-01 12:09:15'),
(1738, 19, 276, '2026-05-01 12:09:53'),
(1748, 19, 277, '2026-05-01 12:16:32'),
(1752, 19, 278, '2026-05-01 12:17:29'),
(1766, 19, 279, '2026-05-01 12:24:02'),
(1812, 7, 280, '2026-05-02 04:36:11'),
(1817, 7, 281, '2026-05-02 04:44:05'),
(1823, 7, 282, '2026-05-02 05:12:24'),
(1827, 10, 283, '2026-05-02 05:13:12'),
(1843, 19, 284, '2026-05-02 05:42:13'),
(1847, 19, 285, '2026-05-02 05:47:34'),
(1852, 19, 286, '2026-05-02 05:52:45'),
(1899, 20, 287, '2026-05-02 09:53:38'),
(1902, 20, 288, '2026-05-02 09:54:55'),
(1915, 20, 289, '2026-05-02 10:05:15'),
(1923, 20, 290, '2026-05-02 10:08:17'),
(1927, 20, 291, '2026-05-02 10:11:45'),
(1931, 20, 292, '2026-05-02 10:17:01'),
(1935, 20, 293, '2026-05-02 10:17:49'),
(1939, 20, 294, '2026-05-02 10:21:05'),
(1945, 20, 295, '2026-05-02 10:30:55'),
(1949, 20, 296, '2026-05-02 10:31:52'),
(1953, 20, 297, '2026-05-02 10:34:24'),
(1957, 20, 298, '2026-05-02 10:38:10'),
(1960, 20, 299, '2026-05-02 10:38:24'),
(1965, 20, 300, '2026-05-02 10:44:31'),
(1969, 20, 301, '2026-05-02 10:45:47'),
(1973, 20, 302, '2026-05-02 10:46:29'),
(1978, 20, 303, '2026-05-02 10:49:25'),
(1982, 20, 304, '2026-05-02 10:52:54'),
(1986, 20, 305, '2026-05-02 10:55:03'),
(1990, 20, 306, '2026-05-02 10:56:55'),
(1997, 20, 307, '2026-05-02 11:02:39'),
(2001, 20, 308, '2026-05-02 11:07:22'),
(2009, 20, 309, '2026-05-02 11:10:01'),
(2013, 20, 310, '2026-05-02 11:11:27'),
(2017, 20, 311, '2026-05-02 11:14:25'),
(2021, 20, 312, '2026-05-02 11:14:43'),
(2033, 20, 313, '2026-05-02 11:16:54'),
(2040, 20, 314, '2026-05-02 11:19:36'),
(2044, 20, 315, '2026-05-02 11:21:46'),
(2048, 20, 316, '2026-05-02 11:26:09'),
(2052, 20, 317, '2026-05-02 11:31:54'),
(2061, 20, 318, '2026-05-02 11:38:30'),
(2064, 20, 319, '2026-05-02 11:38:43'),
(2097, 20, 320, '2026-05-02 11:44:36'),
(2166, 16, 321, '2026-05-04 05:11:16'),
(2173, 16, 322, '2026-05-04 05:18:05'),
(2189, 9, 323, '2026-05-04 05:26:53'),
(2208, 9, 325, '2026-05-04 05:55:58'),
(2255, 5, 328, '2026-05-04 06:50:37'),
(2260, 5, 329, '2026-05-04 06:55:59'),
(2278, 20, 332, '2026-05-04 07:16:16'),
(2285, 15, 333, '2026-05-04 07:17:06'),
(2290, 20, 334, '2026-05-04 07:20:25'),
(2295, 20, 335, '2026-05-04 07:22:34'),
(2305, 20, 337, '2026-05-04 07:27:29'),
(2312, 20, 338, '2026-05-04 07:28:14'),
(2332, 13, 107, '2026-05-04 07:34:28'),
(2333, 13, 108, '2026-05-04 07:34:28'),
(2334, 13, 89, '2026-05-04 07:34:28'),
(2340, 20, 339, '2026-05-04 07:36:27'),
(2354, 15, 340, '2026-05-04 07:37:28'),
(2362, 21, 342, '2026-05-04 08:05:36'),
(2372, 15, 343, '2026-05-04 08:13:50'),
(2375, 21, 344, '2026-05-04 08:18:20'),
(2382, 21, 345, '2026-05-04 08:40:26'),
(2386, 15, 346, '2026-05-04 08:58:45'),
(2400, 20, 348, '2026-05-04 09:12:34'),
(2404, 20, 349, '2026-05-04 09:17:57'),
(2409, 20, 350, '2026-05-04 09:25:36'),
(2418, 15, 351, '2026-05-04 09:30:14'),
(2422, 20, 352, '2026-05-04 09:34:02'),
(2426, 20, 353, '2026-05-04 09:35:09'),
(2430, 15, 354, '2026-05-04 09:40:21'),
(2433, 20, 355, '2026-05-04 09:40:59'),
(2438, 20, 356, '2026-05-04 09:44:58'),
(2441, 20, 357, '2026-05-04 09:45:18'),
(2446, 15, 358, '2026-05-04 09:49:58'),
(2449, 20, 359, '2026-05-04 09:50:08'),
(2465, 15, 360, '2026-05-04 09:58:23'),
(2469, 15, 361, '2026-05-04 10:10:14'),
(2473, 15, 362, '2026-05-04 10:19:22'),
(2484, 15, 363, '2026-05-04 10:27:19'),
(2494, 15, 365, '2026-05-04 10:35:36'),
(2503, 15, 367, '2026-05-04 10:48:44'),
(2558, 5, 370, '2026-05-05 09:28:38'),
(2562, 5, 371, '2026-05-05 09:33:22'),
(2653, 5, 372, '2026-05-06 05:18:57'),
(2657, 5, 373, '2026-05-06 05:22:56'),
(2662, 16, 374, '2026-05-06 05:52:57'),
(2665, 5, 375, '2026-05-06 05:57:18'),
(2669, 5, 376, '2026-05-06 05:59:33'),
(2673, 5, 377, '2026-05-06 06:03:23'),
(2678, 5, 378, '2026-05-06 06:41:00'),
(2684, 5, 379, '2026-05-06 07:23:16'),
(2691, 10, 380, '2026-05-06 09:45:22'),
(2698, 10, 381, '2026-05-06 10:06:07'),
(2710, 10, 382, '2026-05-06 10:23:05'),
(2717, 10, 383, '2026-05-06 10:33:41'),
(2722, 10, 384, '2026-05-06 10:47:03'),
(2759, 20, 385, '2026-05-06 11:15:43'),
(2766, 20, 386, '2026-05-06 11:26:55'),
(2770, 20, 387, '2026-05-06 11:35:18'),
(2793, 5, 388, '2026-05-06 13:13:48'),
(2797, 5, 389, '2026-05-06 13:16:38'),
(2801, 5, 390, '2026-05-06 13:19:59'),
(2878, 6, 399, '2026-05-07 02:41:26'),
(2884, 6, 400, '2026-05-07 02:47:46'),
(2888, 6, 401, '2026-05-07 02:51:04'),
(2892, 6, 402, '2026-05-07 02:54:23'),
(2896, 6, 403, '2026-05-07 02:57:44'),
(2900, 6, 404, '2026-05-07 03:00:46'),
(2904, 6, 405, '2026-05-07 03:03:53'),
(2908, 6, 406, '2026-05-07 03:06:48'),
(2912, 6, 407, '2026-05-07 03:09:33'),
(2916, 6, 408, '2026-05-07 03:12:38'),
(2920, 6, 409, '2026-05-07 03:16:13'),
(2924, 6, 410, '2026-05-07 03:19:09'),
(2928, 6, 411, '2026-05-07 03:22:08'),
(2932, 6, 412, '2026-05-07 03:25:19'),
(2936, 6, 413, '2026-05-07 03:28:11'),
(2940, 6, 414, '2026-05-07 03:30:57'),
(2944, 6, 415, '2026-05-07 03:33:29'),
(2948, 6, 416, '2026-05-07 03:36:08'),
(2952, 6, 417, '2026-05-07 03:38:45'),
(2956, 6, 418, '2026-05-07 03:42:14'),
(2960, 6, 419, '2026-05-07 03:45:21'),
(2964, 6, 420, '2026-05-07 03:47:49'),
(2968, 6, 421, '2026-05-07 03:50:10'),
(2972, 6, 422, '2026-05-07 03:52:30'),
(2976, 6, 423, '2026-05-07 03:55:05'),
(2980, 6, 424, '2026-05-07 04:01:27'),
(2984, 6, 425, '2026-05-07 04:04:16'),
(3000, 10, 426, '2026-05-07 09:47:37'),
(3010, 10, 427, '2026-05-07 10:18:44'),
(3018, 20, 428, '2026-05-08 05:43:10'),
(3028, 20, 429, '2026-05-08 05:55:03'),
(3038, 20, 430, '2026-05-08 06:18:08'),
(3055, 20, 431, '2026-05-08 09:29:21'),
(3065, 20, 432, '2026-05-08 09:45:53'),
(3076, 20, 433, '2026-05-08 10:00:20'),
(3088, 20, 434, '2026-05-08 10:11:27'),
(3145, 20, 435, '2026-05-09 07:26:46'),
(3153, 10, 436, '2026-05-09 07:27:41'),
(3166, 4, 100, '2026-05-09 07:45:21'),
(3167, 4, 83, '2026-05-09 07:45:21'),
(3168, 4, 101, '2026-05-09 07:45:21'),
(3169, 4, 80, '2026-05-09 07:45:21'),
(3170, 4, 364, '2026-05-09 07:45:21'),
(3171, 4, 86, '2026-05-09 07:45:21'),
(3172, 4, 81, '2026-05-09 07:45:21'),
(3173, 4, 94, '2026-05-09 07:45:21'),
(3174, 4, 394, '2026-05-09 07:45:21'),
(3175, 4, 331, '2026-05-09 07:45:21'),
(3176, 4, 366, '2026-05-09 07:45:21'),
(3177, 4, 95, '2026-05-09 07:45:21'),
(3178, 4, 85, '2026-05-09 07:45:21'),
(3179, 4, 396, '2026-05-09 07:45:21'),
(3180, 4, 82, '2026-05-09 07:45:21'),
(3181, 4, 391, '2026-05-09 07:45:21'),
(3182, 4, 102, '2026-05-09 07:45:21'),
(3183, 4, 92, '2026-05-09 07:45:21'),
(3184, 4, 368, '2026-05-09 07:45:21'),
(3185, 4, 347, '2026-05-09 07:45:21'),
(3186, 4, 326, '2026-05-09 07:45:21'),
(3187, 4, 392, '2026-05-09 07:45:21'),
(3188, 4, 79, '2026-05-09 07:45:21'),
(3189, 4, 330, '2026-05-09 07:45:21'),
(3190, 4, 398, '2026-05-09 07:45:21'),
(3191, 4, 397, '2026-05-09 07:45:21'),
(3192, 4, 93, '2026-05-09 07:45:21'),
(3193, 4, 127, '2026-05-09 07:45:21'),
(3197, 3, 77, '2026-05-09 07:46:12'),
(3206, 3, 86, '2026-05-09 07:51:37'),
(3207, 3, 81, '2026-05-09 07:51:37'),
(3208, 3, 391, '2026-05-09 07:51:37'),
(3226, 10, 437, '2026-05-09 09:22:52'),
(3229, 20, 438, '2026-05-09 09:27:25'),
(3266, 20, 439, '2026-05-09 10:55:58'),
(3276, 20, 440, '2026-05-09 11:15:05'),
(3288, 20, 441, '2026-05-09 11:24:14'),
(3298, 20, 442, '2026-05-09 11:33:30'),
(3326, 4, 443, '2026-05-11 07:14:40'),
(3331, 4, 444, '2026-05-11 07:24:13'),
(3335, 4, 445, '2026-05-11 07:34:38'),
(3339, 4, 446, '2026-05-11 07:46:16'),
(3343, 4, 447, '2026-05-11 08:15:22'),
(3347, 4, 448, '2026-05-11 08:34:16'),
(3358, 4, 449, '2026-05-11 08:46:58'),
(3370, 4, 450, '2026-05-11 08:57:18'),
(3374, 4, 451, '2026-05-11 09:09:02'),
(3385, 4, 452, '2026-05-11 09:32:20'),
(3389, 4, 453, '2026-05-11 09:40:06'),
(3393, 4, 454, '2026-05-11 09:49:03'),
(3397, 4, 455, '2026-05-11 09:57:36'),
(3403, 4, 456, '2026-05-11 10:07:24'),
(3407, 4, 457, '2026-05-11 10:15:13'),
(3411, 10, 458, '2026-05-11 10:19:16'),
(3422, 4, 459, '2026-05-11 10:36:04'),
(3426, 10, 460, '2026-05-11 10:41:59'),
(3429, 4, 461, '2026-05-11 10:43:18'),
(3436, 4, 462, '2026-05-11 10:49:15'),
(3440, 4, 463, '2026-05-11 10:56:50'),
(3444, 20, 464, '2026-05-11 11:21:07'),
(3460, 20, 465, '2026-05-11 11:38:27'),
(3473, 20, 466, '2026-05-11 11:47:42'),
(3493, 4, 467, '2026-05-12 05:03:45'),
(3497, 4, 468, '2026-05-12 05:12:22'),
(3504, 4, 469, '2026-05-12 05:38:42'),
(3514, 3, 470, '2026-05-12 05:59:59'),
(3523, 4, 471, '2026-05-12 06:39:12'),
(3529, 4, 472, '2026-05-12 06:58:47'),
(3534, 13, 473, '2026-05-12 07:03:32'),
(3542, 4, 474, '2026-05-12 07:07:59'),
(3551, 4, 475, '2026-05-12 07:28:31'),
(3561, 4, 476, '2026-05-12 07:37:26'),
(3567, 10, 477, '2026-05-12 09:22:00'),
(3577, 10, 478, '2026-05-12 09:29:13'),
(3615, 4, 479, '2026-05-12 10:02:35'),
(3624, 4, 480, '2026-05-12 10:10:51'),
(3628, 4, 481, '2026-05-12 10:20:54'),
(3632, 4, 482, '2026-05-12 10:30:21'),
(3636, 4, 483, '2026-05-12 10:49:16'),
(3640, 4, 484, '2026-05-12 10:58:09'),
(3675, 20, 485, '2026-05-13 04:40:16'),
(3680, 20, 486, '2026-05-13 05:42:26'),
(3695, 10, 487, '2026-05-13 06:41:15'),
(3704, 10, 488, '2026-05-13 06:59:31'),
(3709, 4, 395, '2026-05-13 07:02:15'),
(3710, 4, 341, '2026-05-13 07:02:15'),
(3711, 4, 336, '2026-05-13 07:02:15'),
(3712, 4, 327, '2026-05-13 07:02:15'),
(3713, 4, 369, '2026-05-13 07:02:15'),
(3714, 4, 393, '2026-05-13 07:02:15'),
(3715, 4, 399, '2026-05-13 07:02:15'),
(3722, 10, 489, '2026-05-13 07:12:46'),
(3853, 20, 490, '2026-05-14 04:50:07'),
(3865, 20, 491, '2026-05-14 04:58:52'),
(3875, 20, 492, '2026-05-14 05:07:40'),
(3886, 10, 493, '2026-05-14 05:18:21'),
(3896, 10, 494, '2026-05-14 05:26:57'),
(3911, 4, 495, '2026-05-14 08:36:18'),
(3949, 10, 496, '2026-05-14 10:05:53'),
(3986, 10, 497, '2026-05-15 05:11:00'),
(3998, 20, 498, '2026-05-15 05:24:58'),
(4004, 10, 499, '2026-05-15 05:46:00'),
(4012, 20, 500, '2026-05-15 05:58:47'),
(4079, 12, 501, '2026-05-15 07:48:38'),
(4083, 12, 502, '2026-05-15 07:51:37'),
(4094, 12, 503, '2026-05-15 08:04:59'),
(4103, 12, 504, '2026-05-15 08:13:53'),
(4107, 12, 505, '2026-05-15 08:18:36'),
(4111, 12, 506, '2026-05-15 08:22:05'),
(4115, 12, 507, '2026-05-15 08:26:47'),
(4119, 12, 508, '2026-05-15 08:31:28'),
(4123, 12, 509, '2026-05-15 08:37:54'),
(4127, 12, 510, '2026-05-15 08:45:28'),
(4131, 12, 511, '2026-05-15 08:49:16'),
(4135, 12, 512, '2026-05-15 08:53:08'),
(4139, 12, 513, '2026-05-15 08:58:12'),
(4143, 12, 514, '2026-05-15 09:03:10'),
(4147, 12, 515, '2026-05-15 09:07:19'),
(4154, 12, 517, '2026-05-15 09:17:04'),
(4162, 12, 518, '2026-05-15 09:28:16');

-- --------------------------------------------------------

--
-- Table structure for table `biometric_raw_logs`
--

CREATE TABLE `biometric_raw_logs` (
  `id` int(11) NOT NULL,
  `device_sn` varchar(100) DEFAULT NULL,
  `raw_data` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blockchain_credentials`
--

CREATE TABLE `blockchain_credentials` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `document_type` enum('Transcript','Certificate','ID_Card') DEFAULT NULL,
  `ipfs_hash` varchar(255) DEFAULT NULL COMMENT 'InterPlanetary File System Hash',
  `blockchain_tx_id` varchar(255) DEFAULT NULL COMMENT 'Mock Blockchain Transaction ID',
  `is_verified` tinyint(1) DEFAULT 1,
  `issued_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `branch_authorized_certificates`
--

CREATE TABLE `branch_authorized_certificates` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `title` varchar(190) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `branch_authorized_certificates`
--

INSERT INTO `branch_authorized_certificates` (`id`, `franchise_id`, `title`, `file_path`, `original_name`, `notes`, `is_active`, `uploaded_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'ravanna', 'uploads/authorized-certificates/franchise_1_20260410_134516_ravanna.pdf', '1.1.pdf', 'authorised certificate validity one year', 1, 1, '2026-04-10 08:15:16', '2026-04-10 08:15:16');

-- --------------------------------------------------------

--
-- Table structure for table `brand_sentiment_logs`
--

CREATE TABLE `brand_sentiment_logs` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `source` varchar(50) DEFAULT NULL COMMENT 'Twitter, Google, Facebook',
  `sentiment_score` decimal(5,2) DEFAULT NULL COMMENT '-1 to 1',
  `top_keywords` text DEFAULT NULL,
  `ai_alert_level` enum('low','medium','high','critical') DEFAULT 'low',
  `logged_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `campus_space_utilization_logs`
--

CREATE TABLE `campus_space_utilization_logs` (
  `id` int(11) NOT NULL,
  `room_number` varchar(50) DEFAULT NULL,
  `occupancy_rate` int(11) DEFAULT NULL COMMENT 'Percentage',
  `peak_hours` varchar(100) DEFAULT NULL,
  `ai_suggestion` text DEFAULT NULL COMMENT 'Reschedule or repurpose room',
  `recorded_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `campus_vr_metadata`
--

CREATE TABLE `campus_vr_metadata` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `area_name` varchar(100) DEFAULT NULL COMMENT 'Lab, Library, Sports Ground',
  `panorama_url` text DEFAULT NULL,
  `hotspot_coordinates` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Interactive points in VR' CHECK (json_valid(`hotspot_coordinates`)),
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `class_subjects`
--

CREATE TABLE `class_subjects` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contact_inquiries`
--

CREATE TABLE `contact_inquiries` (
  `id` int(11) NOT NULL,
  `full_name` varchar(200) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `inquiry_type` varchar(50) DEFAULT NULL,
  `subject` varchar(300) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `status` enum('new','read','responded','closed') DEFAULT 'new',
  `email_sent` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact_inquiries`
--

INSERT INTO `contact_inquiries` (`id`, `full_name`, `email`, `phone`, `inquiry_type`, `subject`, `message`, `ip_address`, `status`, `email_sent`, `created_at`) VALUES
(1, 'Rosetta Lammon', 'lammon.rosetta@yahoo.com', '7977901249', 'certificate', '[20,000+ Wp Items] WP Premium Unlimited Files - Wpdowns.com', 'More than 20,000 premium Wordpress plugins, themes and elements for your page, all unlimited - by WpDowns.com\r\nWe provide fresh and updated elements - daily updates for all our members:\r\n\r\n1. Plugins - premium Wordpress plugins for your website\r\n2. Themes - premium and fresh WP themes\r\n3. Elements - all other Wordpress addons, styles and elements:\r\n\r\nhttps://wpdowns.com/wp-files\r\n\r\nSave thousands by joining WPDowns. Forget about buying items separate, get unlimited instant access!\r\nWpdowns.com - Unlimited WP Premium Plugins', '156.239.220.251', 'new', 1, '2026-02-27 23:52:49'),
(2, 'ravi', 'khammam@gmail.com', '8297527218', 'course', 'demo', 'demo msg', '103.224.154.37', 'new', 1, '2026-03-05 10:25:30'),
(3, 'Naomi', 'sales@valdivia.bangeshop.com', '671104910', 'other', 'Naomi Valdivia', 'Hey there, \r\n\r\nI hope this email finds you well. I wanted to let you know about our new BANGE backpacks and sling bags that just released.\r\n\r\nBange is perfect for students, professionals and travelers. The backpacks and sling bags feature a built-in USB charging port, making it easy to charge your devices on the go.  Also they are waterproof and anti-theft design, making it ideal for carrying your valuables.\r\n\r\nBoth bags are made of durable and high-quality materials, and are perfect for everyday use or travel.\r\n\r\nOrder yours now at 50% OFF with FREE Shipping: http://bangeshop.com\r\n\r\nRegards,\r\n\r\nNaomi', '18.88.130.245', 'new', 1, '2026-03-14 10:56:21'),
(4, 'Darby Barrenger', 'darby.barrenger@gmail.com', '3127241389', 'admission', 'Hi nipunindia.com Owner!', 'Hi,\r\n\r\nI am a senior web developer, highly skilled and with 10+ years of collective web design and development experience, I work in one of the best web development company.\r\n\r\nMy hourly rate is $8\r\n\r\nMy expertise includes:\r\n\r\nWebsite design - custom mockups and template designs\r\nWebsite design and development - theme development, backend customisation\r\nResponsive website - on all screen sizes and devices\r\nPlugins and Extensions Development\r\nWebsite speed optimisation and SEO on-page optimisation\r\nWebsite security\r\nWebsite migration, support and maintenance\r\nIf you have a question or requirement to discuss, I would love to help and further discuss it. Please email me at e.solus@gmail.com\r\n\r\nRegards,\r\nSachin\r\ne.solus@gmail.com', '149.88.25.214', 'new', 1, '2026-03-14 22:52:19'),
(5, 'Lila Robles', 'lila.robles@gmail.com', '745799034', 'other', 'Get Free Google Traffic Fast — Even Without a Website!', 'Hi,\r\n\r\nWhy you need this: to have every campaign, affiliate offer, or project start delivering traffic and income today — without spending a dime on ads or tech headaches. Ghost Pages turns you into a stealth engine that Google absolutely trusts: you build invisible pages using a secret Google asset, and they quietly start delivering targeted visitors — while your competition is nowhere the wiser.\r\n\r\nIt’s easy, it’s fast, it’s genius: no domains, hosting, social media, or technical skills required — if you can click and copy, you can do this. Plus, it really works and scales: launch one Ghost Page and BAM — traffic flows wherever you want: affiliate links, e‑com, leads — you choose. Ready to start in minutes? Discover how and get results that might blow your mind.\r\n\r\nSee it in action: https://deluna101a.site/GhostPages\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nYou are receiving this message because we believe our offer may be relevant to you. \r\nIf you do not wish to receive further communications from us, please click here to UNSUBSCRIBE:\r\nhttps://deluna101a.site/unsub?domain=nipunindia.com \r\nAddress: Address: 1464 Lewis Street Roselle, IL 60177\r\nLooking out for you, Michael Turner.', '209.50.170.10', 'new', 1, '2026-03-17 04:49:38'),
(6, 'Mike Gragg', 'gragg.mike@gmail.com', '3814247938', 'franchise', 'How \"Mr. X\" quietly made $6,000,000 from kids\' books without writing a single word...', 'Have you ever dreamed of breaking into the book market, only to be crushed by the reality of how hard it actually is? The \"old way\" of creating children\'s books is a total grind: you need to write a compelling story, find professional illustrators, and master complex design tools. For most people, creating just one personalized book takes days or even weeks, making it impossible to build a real, scalable business. This massive barrier to entry has kept you stuck on the sidelines while a few \"insiders\" dominate one of the hottest niches in the world.\r\n\r\nhttps://bookmarket.expert/StoryHero\r\n\r\nStoryHero shatters that barrier by using advanced AI to generate fully illustrated, personalized kids\' books in just 5 minutes. You no longer need writing skills, design experience, or a massive budget to tap into a market where parents gladly pay $20, $30, or even $50 for a single book. For a one-time investment of just $17, you get the exact tools and the $6 million case study that will allow you to stop accepting mediocrity and finally start building the life of your dreams.\r\n\r\nhttps://bookmarket.expert/StoryHero\r\n\r\nYou are getting this email \r\nsince we believe \r\nthis offer \r\nmay interest you.\r\n\r\nIf you would prefer not to receive \r\nany more messages from us, \r\nsimply \r\nunsubscribe:\r\n\r\nhttps://bookmarket.expert/unsub?domain=nipunindia.com \r\nAddress: Address: 7189   Via Alessandro Manzoni 77, PV  27010\r\nLooking out for you, Mike Gragg.', '209.50.177.8', 'new', 1, '2026-03-17 12:30:30'),
(7, 'Florida', 'sales@nipunindia.com', '7847980659', 'admission', 'Quick question for you', 'Hello,\r\n\r\nJust sharing something you might find useful.\r\n\r\nWe just launched a limited offer for our FitRx™ Wireless Muscle Massager.\r\n\r\nhttps://easerelief.net\r\n\r\nIt’s rechargeable and app-controlled and works great for soothing tired muscles after long days.\r\n\r\nStock at this price is limited, so it’s worth a quick look.\r\n\r\nBest regards,\r\nFitRx™', '15.181.97.95', 'new', 1, '2026-03-20 12:32:41'),
(8, 'hello', 'nipun@gamil.com', '7013452108', 'admission', 'hello 22', '32222222', '103.224.154.37', 'new', 1, '2026-03-22 08:06:45'),
(9, 'Jayrn Smith', 'collier.ava@gmail.com', '6766291338', 'placement', '5 Steps To Uncover 6-Figures’ Found Money In Your Business', 'Hi, it’s Jayrn.\r\n\r\nWant to find \"hidden money\" in your business? Dan shares exactly how to exponentially increase your cashflow and the value of your company with these 5 Key Strategies. \r\n\r\nFind out how to find your customer \"trigger points\" so you know how to market and sell to them. And the best part is... it\'s way easier than you think!\r\n\r\nLearn More: https://marketersmentor.com/hidden-money.php?refer=nipunindia.com\r\n\r\nJayrn\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\n\r\nUnsubscribe: \r\nhttps://marketersmentor.com/unsubscribe.php?d=nipunindia.com', '154.13.94.71', 'new', 1, '2026-03-23 17:13:09'),
(10, 'Fallon', 'sales@coombes.tidbuy.com', '7788853710', 'franchise', 'Fallon Coombes', 'Morning \r\n \r\nIs your dog\'s nails getting too long? If you\'re tired of going to the vet or groomer to get them trimmed, why not try PawSafer™? \r\nWith PawSafer™, you can trim your dog\'s nails from the comfort of your own home, and it only takes a few minutes!\r\n\r\nPawSafer™ is the safest and most convenient way to trim your dog\'s nails, and it\'s very affordable. \r\n\r\nGet it while it\'s still 50% OFF + FREE Shipping\r\n\r\nBuy here: https://tidbuy.com\r\n \r\nTo your success, \r\n \r\nFallon', '161.193.4.9', 'new', 1, '2026-03-24 19:09:47'),
(11, 'PARVATI KUMARI', 'parvatikumari00741@gmail.com', '07654968144', 'certificate', 'Self Employed Tailor', 'सर जी, ये सिर्फ सर्टिफिकेट में रजिस्ट्रेशन नम्बर - N/VTC-2/2025-26/231 ही लिखा हुआ है,\r\nमैं चाहती हूं कि www.nipun.org वेबसाइट पर चेक करु अपना सर्टिफिकेट।\r\nलेकिन साइट पर डायरेक्ट सर्टिफिकेट नम्बर मांग रहा है तभी डाऊनलोड होगा!।\r\nतो कृप्या करके मुझे ये बता दीजिए सर्टिफिकेट कैसे डाऊनलोड करे और देखे।', '2409:40e5:11ec:9d33:8000::', 'new', 1, '2026-04-08 08:03:39'),
(12, 'Angelika Binder', 'binder.angelika@msn.com', '2302950239', 'admission', '$500 in 10 Minutes? Stop Overpaying \"Pros\" and Start Taking Their Profits!', 'Are you still bleeding hundreds of dollars every month on expensive tools like Ahrefs or Semrush, only to spend hours manually fixing broken code? Most entrepreneurs and freelancers get bogged down in technical grunt work while their websites sink in search rankings due to hundreds of hidden SEO issues they don’t even know exist. Meanwhile, your competitors on Fiverr are charging $500 for basic reports that don’t actually fix anything, leaving business owners frustrated and profitless.\r\n\r\nhttps://www.novaai.expert/SEO-Pilot\r\n\r\nSEOPilot is your \"unfair advantage\" that turns complex SEO audits into a breeze: the software scans and auto-fixes hundreds of problems with a single click—no technical skills required. In just 10 minutes of work, you can invoice a client for 200–500, delivering professional-grade reports that make you look like a high-end agency. While others waste thousands on monthly subscriptions, you pay a one-time $27 fee and secure a ready-to-go business that pays for itself 10x over with your very first client.\r\n\r\nhttps://www.novaai.expert/SEO-Pilot\r\n\r\n\r\nThis message is sent to you \r\nsince we believe \r\nwhat we’re offering \r\ncould be useful to you.\r\n\r\nIf you no longer wish to get \r\nany more messages from us, \r\nplease click here to \r\nunsubscribe from these emails:\r\n\r\nhttps://www.novaai.expert/unsub?domain=nipunindia.com \r\nAddress: Address: 8330   Augsburger Stra?E 22, NW  58453\r\nLooking out for you, Angelika Binder.', '216.26.255.211', 'new', 1, '2026-04-08 17:55:23'),
(13, 'Olive Ranford', 'ranford.olive@outlook.com', '666306148', 'admission', 'STOP throwing away 90% of your traffic (and money)!', 'Most marketers are trapped in a frustrating cycle: you pay for expensive clicks or spend hours on promotion, only for visitors to vanish the second they close the tab. It is heartbreaking to watch your hard-earned money and effort disappear without a trace because you are constantly fighting for attention that just doesn\'t last. You try to build lists, but engagement drops over time, and paid traffic results are always hit or miss.\r\n\r\nhttps://www.novaai.expert/ExitTrafficNetwork\r\n\r\nExit Traffic Network changes the game by capturing that \"wasted\" traffic and turning it into ongoing exposure for your links. It is a simple, hands-free system that works after the visitor has already decided to leave, making your offer the very next thing they see. You can get 100 hands-free visitors per month while you sleep, with costs as low as approximately five cents per visitor.\r\n\r\nhttps://www.novaai.expert/ExitTrafficNetwork\r\n\r\n\r\nYou are receiving this message \r\nbecause we believe \r\nthe offer we provide \r\ncould be relevant to you.\r\n\r\nIf you no longer wish to get \r\nadditional emails from us, \r\nsimply \r\nstop receiving emails:\r\n\r\nhttps://www.novaai.expert/unsub?domain=nipunindia.com \r\nAddress: Address: 3115   Ul. Darlowska 74, NA  85-723\r\nLooking out for you, Olive Ranford.', '104.207.63.23', 'new', 1, '2026-04-09 17:50:02'),
(14, 'WilliamEthes', 'jacksrenome@gmx.com', '83576434975', 'other', 'Aaaqfjfwkdjifiefowkd foekdwdeoghiejijgero jojfw', 'YyErjcwdkdjwjjwjjdwjddjwsjf ndsaKAqwdweihduncbbwebidaa iudwnishqwuvdwqihbfvweuiojsqjqioqdefiw dwqsqwijbfiewdncbhvdifqhioqsjnqw nipunindia.com', '196.196.53.110', 'new', 1, '2026-04-13 03:22:55'),
(15, 'Jayrn Smith', 'jerilyn.vue@outlook.com', '', 'admission', '[From Jayrn]The Single Marketing Number That Will Crush Your Competition', 'Hi, it’s Jayrn.\r\n\r\nEvery market has one rule: He who can spend the most to acquire a customer, wins. But here’s the question nobody answers: How do you actually do it?\r\n\r\nIn this video, Darcy Juarez walk through the single number that separates the amateurs from the market dominators—Maximum Allowable Cost Per Acquisition. \r\n\r\nGet this wrong, and you’ll bleed cash. Get it right, and you’ll buy customers at scale while your competitors are stuck Googling cheaper ad hacks.\r\n\r\nhttps://marketersmentor.com/crush-your-competition.php?refer=nipunindia.com\r\n\r\n\r\nTo multiplying your leverage,\r\nJayrn\r\n\r\nP.S.: I’m Jayrn, a digital marketer and e-commerce seller with a passion for sharing knowledge. I share proven strategies, tips, and resources to help you grow your online business.\r\n\r\n\r\n\r\nMy Blog:\r\nhttps://www.jayrn.com\r\nUnsubscribe: \r\nhttps://marketersmentor.com/unsubscribe.php?d=nipunindia.com', '200.10.35.245', 'new', 1, '2026-04-17 01:41:07'),
(16, 'Daviddup', 'no.reply.GuilhermeMertens@gmail.com', '81874544539', 'certificate', 'Make the most of your products and services with the best advertising!', 'Hi! nipunindia.com, \r\nWhile exploring web pages I discovered your site. \r\nOur system sends messages through website contact forms without relying on email. \r\nOur system supports outreach with websites . \r\nCompanies can start using the service without a large upfront investment. \r\n  \r\nReply if you would like more details. \r\n \r\nThanks for reading. \r\nContact us. \r\nTelegram - https://t.me/FeedbackFormEU \r\nWhatsApp - +375259112693 \r\nWhatsApp  https://wa.me/+375259112693', '181.214.206.14', 'new', 1, '2026-04-19 23:01:41'),
(17, 'Blythe Kirke', 'kirke.blythe27@outlook.com', '795003965', 'course', 'Stop Paying for Ads — Use My Personal Buyer Traffic Instead!', 'The biggest reason affiliate businesses fail isn\'t the product or the website — it\'s the \"traffic drought\". You’ve likely spent hundreds on tools and \"shiny objects,\" only to see zero results and explain to your skeptical family why the business still isn\'t profitable. The pain of watching your Clickbank stats stay at \"zero hops\" while your bank account bleeds from expensive Facebook ads or useless solo ads is enough to make anyone quit.\r\n\r\nhttps://www.novaai.expert/TrafficPanther\r\n\r\nTraffic Panther solves this by giving you the ultimate shortcut: you don\'t have to build an audience; you simply plug into mine. The core benefit is instant access to a \"Traffic Siphon\" that redirects real, verified buyers from Jamie Lewis\'s own YouTube channels and expired domains directly to YOUR affiliate links. For a tiny one-time fee, you bypass the need for technical skills or an ad budget and start seeing traffic that converts at 5% to 20% in seconds.\r\n\r\nhttps://www.novaai.expert/TrafficPanther\r\n\r\n\r\nYou received this notification \r\nbecause we believe \r\nthis offer \r\ncould be useful to you.\r\n\r\nIf you would prefer not to receive \r\nfurther communications from us, \r\nplease click here to \r\nstop receiving emails:\r\n\r\nhttps://www.novaai.expert/unsub?domain=nipunindia.com \r\nAddress: Address: 8963   Ul. Bankowa 36, NA  93-153\r\nLooking out for you, Blythe Kirke.', '45.3.52.107', 'new', 1, '2026-04-21 07:31:46'),
(18, 'Sonia MacMahon', 'sonia.macmahon@googlemail.com', '3365104272', 'placement', 'The \"New SEO\": Get ChatGPT and Gemini to Recommend Your Links for Free', 'Are you tired of playing a losing game with Google\'s unpredictable algorithm updates that wipe out your hard-earned rankings overnight? Traditional SEO is becoming a slow, expensive grind where big brands dominate and results take months to appear. But there is a bigger shift happening: over 200 million people every day are now asking AI tools for recommendations instead of scrolling through search results. If ChatGPT, Gemini, or Perplexity aren\'t citing your links in their answers, you are missing out on the most high-intent traffic available today.\r\n\r\nhttps://www.novaai.expert/TrafficGeneratorAI\r\n\r\nIt’s time to pivot to Traffic Generator AI, the complete blueprint for Generative Engine Optimization (GEO). This strategy reveals the 8 specific \"AI Junctions\"—trusted platforms where AI engines actively source their data—allowing you to position your links exactly where AI looks. For a one-time payment of $17, you’ll get the templates and AI prompts needed to start getting cited by major AI models within days, not months. Stop fighting for crumbs in the old search results and start dominating the AI-driven traffic era today.\r\n\r\nhttps://www.novaai.expert/TrafficGeneratorAI\r\n\r\n\r\nYou received this notification \r\nbecause we believe \r\nwhat we’re offering \r\ncould be useful to you.\r\n\r\nIf you do not wish to receive \r\nadditional emails from us, \r\nsimply \r\nunsubscribe:\r\n\r\nhttps://www.novaai.expert/unsub?domain=nipunindia.com \r\nAddress: Address: 1295   Via Nicola Mignogna 42, NA  80059\r\nLooking out for you, Sonia MacMahon.', '209.50.184.193', 'new', 1, '2026-04-21 20:01:04'),
(19, 'Steven Gerow', 'steven.gerow@hotmail.com', '883818183', 'placement', 'Scan 35+ Sources for Hot Niches and Get Complete AI-Driven Product Blueprints in Seconds', 'You know the exhausting cycle: spending hours digging through Twitter and Reddit, ending up with 47 browser tabs open and zero confidence that any of your ideas will actually sell. The brutal truth about digital products today is that success almost never depends on quality alone—it\'s about timing and topic selection. Every day you spend on manual research is a day someone else spends launching a product in a niche you haven\'t even discovered yet, leaving you to fight for the scraps once the market is already crowded.\r\n\r\nhttps://www.novaai.expert/TrendRadar\r\n\r\nTrend Radar replaces hours of guesswork with a single click, using AI to scan over 35 secret sources across the web to find breaking trends before they go viral. Instead of random data, you receive 10 fully-researched opportunities, each packed with \"Profit and Urgency\" alerts, three immediate product ideas, and a step-by-step action plan to monetize them. Whether you are a self-publisher, YouTuber, or course creator, you can now go from a fresh trend to a published product in record time, hitting the market exactly when the demand is at its peak.\r\n\r\nhttps://www.novaai.expert/TrendRadar\r\n\r\n\r\nYou are getting this email \r\nas we believe \r\nwhat we’re offering \r\nmay be relevant to you.\r\n\r\nIf you don’t want to receive \r\nfurther communications from us, \r\nyou can \r\nopt out:\r\n\r\nhttps://www.novaai.expert/unsub?domain=nipunindia.com \r\nAddress: Address: 8509   Ul. Wysockiego Piotra 42, NA  03-202\r\nLooking out for you, Steven Gerow.', '209.50.160.203', 'new', 1, '2026-04-22 08:55:54'),
(20, 'Benito', 'sales@vera.bangeshop.com', '3930173166', 'franchise', 'Benito Vera', 'Hello there, \r\n\r\nI hope you\'re doing well. I wanted to let you know about our new BANGE backpacks and sling bags that just released.\r\n\r\nThe bags are waterproof and anti-theft, and have a built-in USB cable that can recharge your phone while you\'re on the go.\r\n\r\nBoth bags are made of durable and high-quality materials, and are perfect for everyday use or travel.\r\n\r\nOrder yours now at 50% OFF with FREE Shipping: http://bangeshop.com\r\n\r\nBest regards,\r\n\r\nBenito', '18.88.12.239', 'new', 1, '2026-04-23 15:49:03'),
(21, 'Jayrn Smith', 'russ.atchison37@gmail.com', '740786036', 'franchise', '[From Jayrn] Why most people stay stuck (even working hard)', 'Hey,it’s Jayrn.\r\n\r\nThere’s a pattern I keep seeing…\r\n\r\nPeople who *work hard*, try different strategies, even invest in tools…\r\n\r\n…but still don’t see consistent results.\r\n\r\nIt’s not because they’re lazy.\r\nIt’s not because they’re unlucky.\r\n\r\nIt’s because they’re following **disconnected advice**.\r\n\r\nOne strategy here.\r\nAnother tactic there.\r\n\r\nNo real understanding of what actually drives revenue.\r\n\r\nAnd when you don’t understand the “why”…\r\n\r\nYou’re stuck guessing.\r\n\r\n---\r\n\r\nThat’s exactly where I was.\r\n\r\nUntil I started studying something different:\r\n\r\nNot surface-level tactics…\r\n\r\n…but the **actual thinking behind successful marketing campaigns**.\r\n\r\nThat’s when things finally started to click.\r\n\r\n---\r\n\r\nIf you want to see what I mean, take a look at this:\r\n\r\n������ https://marketersmentor.com/NO-BS-Letter.php?refer=nipunindia.com\r\n\r\nEven just reading the page will shift how you think about marketing.\r\n\r\nMore tomorrow.\r\n\r\n—\r\nJayrn\r\n\r\nP.S.: I’m Jayrn, a digital marketer and e-commerce seller with a passion for sharing knowledge. I share proven strategies, tips, and resources to help you grow your online business.\r\n\r\n\r\n\r\nMy Blog:\r\nhttps://www.jayrn.com\r\nUnsubscribe: \r\nhttps://marketersmentor.com/unsubscribe.php?d=nipunindia.com', '216.180.245.242', 'new', 1, '2026-04-24 18:32:35'),
(22, 'France', 'sales@maxey.tidbuy.com', '9054793071', 'franchise', 'France Maxey', 'Hi there \r\n \r\nIs your dog\'s nails getting too long? If you\'re tired of going to the vet or groomer to get them trimmed, why not try PawSafer™? \r\nWith PawSafer™, you can trim your dog\'s nails from the comfort of your own home, and it only takes a few minutes!\r\n\r\nPawSafer™ is the safest and most convenient way to trim your dog\'s nails, and it\'s very affordable. \r\n\r\nGet it while it\'s still 50% OFF + FREE Shipping\r\n\r\nBuy here: https://tidbuy.com\r\n \r\nCheers, \r\n \r\nFrance', '161.178.3.87', 'new', 1, '2026-05-14 12:07:57');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL,
  `short_description` text DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `level` varchar(50) DEFAULT NULL,
  `certificate_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `badge_label` varchar(50) DEFAULT NULL,
  `badge_variant` varchar(50) DEFAULT NULL,
  `image_class` varchar(100) DEFAULT NULL,
  `icon_class` varchar(100) DEFAULT NULL,
  `highlights` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`highlights`)),
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `school_id`, `title`, `slug`, `category`, `short_description`, `duration`, `level`, `certificate_fee`, `status`, `badge_label`, `badge_variant`, `image_class`, `icon_class`, `highlights`, `published`, `created_at`, `updated_at`) VALUES
(28, 1, '1 class', '1-class-28', 'Vocational', NULL, NULL, NULL, 0.00, 'published', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 08:02:33', '2026-05-19 10:04:22'),
(29, 1, '2 class', '2-class-1779181913', 'Academic', NULL, NULL, NULL, 0.00, 'active', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 09:11:53', '2026-05-19 09:11:53'),
(30, 1, '3 class', '3-class-1779181925', 'Academic', NULL, NULL, NULL, 0.00, 'active', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 09:12:05', '2026-05-19 09:12:05'),
(31, 1, '4 class', '4-class-1779181932', 'Academic', NULL, NULL, NULL, 0.00, 'active', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 09:12:12', '2026-05-19 09:12:12'),
(32, 1, '5 class', '5-class-1779181939', 'Academic', NULL, NULL, NULL, 0.00, 'active', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 09:12:19', '2026-05-19 09:12:19'),
(33, 1, '6 class', '6-class-1779181948', 'Academic', NULL, NULL, NULL, 0.00, 'active', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 09:12:28', '2026-05-19 09:12:28'),
(34, 1, '7 class', '7-class-1779181959', 'Academic', NULL, NULL, NULL, 0.00, 'active', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 09:12:39', '2026-05-19 09:12:39'),
(35, 1, '8 class', '8-class-1779181970', 'Academic', NULL, NULL, NULL, 0.00, 'active', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 09:12:50', '2026-05-19 09:12:50'),
(36, 1, '9 class', '9-class-1779181982', 'Academic', NULL, NULL, NULL, 0.00, 'active', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 09:13:02', '2026-05-19 09:13:02'),
(37, 1, '10 class', '10-class-1779181990', 'Academic', NULL, NULL, NULL, 0.00, 'active', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 09:13:10', '2026-05-19 09:13:10'),
(38, 1, 'MPC', 'mpc-1779181995', 'Academic', NULL, NULL, NULL, 0.00, 'active', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 09:13:15', '2026-05-19 09:13:15'),
(39, 19, '1 class', '1-class-1779192019', 'Academic', NULL, NULL, NULL, 0.00, 'published', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 12:00:19', '2026-05-19 12:00:19'),
(40, 19, 'LKG', 'lkg-1779192033', 'Academic', NULL, NULL, NULL, 0.00, 'published', NULL, NULL, NULL, NULL, NULL, 1, '2026-05-19 12:00:33', '2026-05-19 12:00:33');

-- --------------------------------------------------------

--
-- Table structure for table `course_materials`
--

CREATE TABLE `course_materials` (
  `id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `type` varchar(20) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `external_url` varchar(500) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_material_activity`
--

CREATE TABLE `course_material_activity` (
  `id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `performed_by` int(11) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_questions`
--

CREATE TABLE `course_questions` (
  `id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `question_text` text NOT NULL,
  `option_a` varchar(255) NOT NULL,
  `option_b` varchar(255) NOT NULL,
  `option_c` varchar(255) NOT NULL,
  `option_d` varchar(255) NOT NULL,
  `correct_option` char(1) NOT NULL,
  `difficulty` varchar(20) DEFAULT 'medium',
  `marks` int(11) NOT NULL DEFAULT 1,
  `explanation` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_questions`
--

INSERT INTO `course_questions` (`id`, `course_id`, `subject_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `difficulty`, `marks`, `explanation`, `created_by`, `created_at`) VALUES
(1, NULL, NULL, 'Who is known as the Father of Computer?', 'Bill Gates', 'Charles Babbage', 'Isaac Newton', 'Alan Turing', 'B', 'easy', 1, NULL, 1, '2026-03-02 07:27:16'),
(2, NULL, NULL, 'Which part of the computer is known as the \'Brain\'?', 'RAM', 'Hard Disk', 'CPU', 'Monitor', 'C', 'easy', 3, NULL, 1, '2026-03-02 07:29:53'),
(3, NULL, NULL, 'What is the full form of CPU?', 'Central Processing Unit', 'Control Processing Unit', 'Computer Processing Unit', 'Central Programming Unit', 'A', 'easy', 2, NULL, 1, '2026-03-02 07:31:56'),
(4, NULL, NULL, '1 GB (Gigabyte) is equal to how many Megabytes (MB)?', '100 MB', '1000 MB', '1024 MB', '1024 KB', 'C', 'easy', 2, NULL, 1, '2026-03-02 07:33:08'),
(5, NULL, NULL, 'Which of the following is an \'Input Device\'?', 'Printer', 'Monitor', 'Keyboard', 'Speaker', 'C', 'easy', 2, NULL, 1, '2026-03-02 07:34:08'),
(6, NULL, NULL, 'What does RAM stand for?', 'Read Access Memory', 'Random Access Memory', 'Rapid Access Memory', 'Remote Access Memory', 'B', 'easy', 2, NULL, 1, '2026-03-02 07:35:21'),
(7, NULL, NULL, 'In MS-DOS, which command is used to see the list of files?', 'CLS', 'DIR', 'MD', 'CD', 'B', 'easy', 2, NULL, 1, '2026-03-02 07:37:32'),
(8, NULL, NULL, 'MS-DOS is what type of Operating System?', 'GUI (Graphical User Interface)', 'CUI (Character User Interface)', 'Multi-touch', 'Voice-based', 'B', 'easy', 2, NULL, 1, '2026-03-02 07:40:18'),
(9, NULL, NULL, 'Which key is used to type letters in Capital?', 'Num Lock', 'Caps Lock', 'Scroll Lock', 'Ctrl Key', 'B', 'easy', 2, NULL, 1, '2026-03-02 07:42:42'),
(10, NULL, NULL, 'In MS-DOS, which command is used to create a new directory?', 'CD', 'RD', 'MD', 'DEL', 'C', 'easy', 2, NULL, 1, '2026-03-02 07:44:07'),
(11, NULL, NULL, 'MS Word & Internet Browsing\r\nWhat is the shortcut key to open a New Document in MS Word?', 'Ctrl + O', 'Ctrl + S', 'Ctrl + N', 'Ctrl + M', 'C', 'easy', 2, NULL, 1, '2026-03-02 07:46:25'),
(12, NULL, NULL, 'Which shortcut key is used to \'Bold\' the text', 'Ctrl + I', 'Ctrl + U', 'Ctrl + B', 'Ctrl + V', 'C', 'easy', 2, NULL, 1, '2026-03-02 07:48:11'),
(13, NULL, NULL, 'To save an existing file with a new name, which option do you use?', 'Save', 'Save As', 'Rename', 'Copy', 'B', 'easy', 2, NULL, 1, '2026-03-02 07:49:44'),
(14, NULL, NULL, 'What is the symbol used in every Email Address?', '#', '$', '@', '&', 'C', 'easy', 2, NULL, 1, '2026-03-02 07:51:40'),
(15, NULL, NULL, 'Which of the following is NOT a web browser?', 'Google Chrome', 'Mozilla Firefox', 'MS Word', 'Microsoft Edge', 'C', 'medium', 2, NULL, 1, '2026-03-02 07:52:52'),
(16, NULL, NULL, 'Where is the \'Cut\' or \'Copied\' text stored temporarily?', 'Hard Disk', 'RAM', 'Clipboard', 'ROM', 'C', 'easy', 2, NULL, 1, '2026-03-02 07:54:06'),
(17, NULL, NULL, 'Which function key is used for \'Spelling and Grammar\' check?', 'F1', 'F5', 'F7', 'F12', 'C', 'easy', 2, NULL, 1, '2026-03-02 07:55:15'),
(18, NULL, NULL, 'What is the shortcut key to Print a document?', 'Ctrl + P', 'Ctrl + S', 'Ctrl + V', 'Ctrl + X', 'A', 'easy', 2, NULL, 1, '2026-03-02 07:56:33'),
(19, NULL, NULL, 'Which shortcut is used to \'Undo\' the last action?', 'Ctrl + Y', 'Ctrl + Z', 'Ctrl + X', 'Ctrl + V', 'B', 'easy', 2, NULL, 1, '2026-03-02 07:57:33'),
(20, NULL, NULL, 'What is the full form of WWW?', 'World Wide Web', 'Whole World Web', 'World White Web', 'World Wide Word', 'A', 'easy', 2, NULL, 1, '2026-03-02 07:58:50'),
(21, NULL, NULL, 'The intersection of a Row and a Column in Excel is called?', 'Box', 'Cell', 'Block', 'Table', 'B', 'easy', 2, NULL, 1, '2026-03-02 08:00:13'),
(22, NULL, NULL, 'Every formula in MS Excel must begin with which sign?', '+', '@', '=', '#', 'C', 'easy', 2, NULL, 1, '2026-03-02 08:17:03'),
(23, NULL, NULL, 'Which function is used to calculate the total of values in Excel?', '=ADD()', '=TOTAL()', '=SUM()', '=COUNT()', 'C', 'easy', 2, NULL, 1, '2026-03-02 08:18:22'),
(24, NULL, NULL, 'In MS PowerPoint, a single page is called a?', 'Document', 'Sheet', 'Slide', 'Frame', 'C', 'easy', 2, NULL, 1, '2026-03-02 08:19:20'),
(25, NULL, NULL, 'Which function key is used to start a Slide Show?', 'F2', 'F5', 'F7', 'F11', 'B', 'easy', 2, NULL, 1, '2026-03-02 08:20:45'),
(26, NULL, NULL, 'What is the shortcut key to insert a New Slide in PowerPoint?', 'Ctrl + N', 'Ctrl + M', 'Ctrl + S', 'Ctrl + O', 'B', 'easy', 2, NULL, 1, '2026-03-02 08:21:57'),
(27, NULL, NULL, 'What is the file extension of an MS Excel file?', '.docx', '.xlsx', '.pptx', '.txt', 'B', 'easy', 2, NULL, 1, '2026-03-02 08:23:13'),
(28, NULL, NULL, 'Which key is used to stop or exit a PowerPoint Slide Show?', 'Enter', 'Esc', 'Tab', 'Shift', 'B', 'easy', 2, NULL, 1, '2026-03-02 08:24:30'),
(29, NULL, NULL, 'Arranging data in A-Z or Z-A order in Excel is called?', 'Filtering', 'Sorting', 'Merging', 'Wrapping', 'B', 'easy', 2, NULL, 1, '2026-03-02 08:25:47'),
(30, NULL, NULL, 'What is the longest key on the keyboard?', 'Enter Key', 'Space Bar', 'Shift Key', 'Caps Lock', 'B', 'easy', 2, NULL, 1, '2026-03-02 08:26:55'),
(31, NULL, NULL, 'What is the purpose of \'Mail Merge\' in MS Word?', 'To delete emails', 'To send the same letter to many people', 'To draw pictures', 'To set passwords', 'B', 'medium', 2, NULL, 1, '2026-03-02 08:28:46'),
(32, NULL, NULL, 'What does \'S\' stand for in HTTPS?', 'Simple', 'Secure', 'Standard', 'System', 'B', 'medium', 2, NULL, 1, '2026-03-02 08:30:16'),
(33, NULL, NULL, 'In MS-DOS, which command is used to delete a file?', 'ERASE', 'DEL', 'Both A & B', 'REMOVE', 'C', 'medium', 2, NULL, 1, '2026-03-02 08:32:29'),
(34, NULL, NULL, 'What is a \'Hyperlink\'?', 'A type of computer virus', 'A link that connects one web page to another', 'A hardware component', 'A password tool', 'B', 'medium', 2, NULL, 1, '2026-03-02 08:33:42'),
(35, NULL, NULL, 'How many Rows are there in MS Excel (2007 version onwards)?', '65,536', '1,00,000', '10,48,576', '16,384', 'C', 'medium', 2, NULL, 1, '2026-03-02 08:35:03'),
(36, NULL, NULL, 'Which shortcut is used for \'Find and Replace\'?', 'Ctrl + F', 'Ctrl + H', 'Ctrl + R', 'Ctrl + G', 'B', 'medium', 2, NULL, 1, '2026-03-02 08:36:56'),
(37, NULL, NULL, 'Which protocol is used for transferring files over the internet?', 'HTTP', 'FTP', 'HTML', 'IP', 'B', 'medium', 2, NULL, 1, '2026-03-02 08:38:27'),
(38, NULL, NULL, 'In MS Word, what does \'Landscape\' refer to?', 'Page Size', 'Page Orientation', 'Page Border', 'Font Style', 'B', 'medium', 2, NULL, 1, '2026-03-02 08:40:04'),
(39, NULL, NULL, 'In MS-DOS, which command clears the screen?', 'CLEAR', 'CLS', 'CLEAN', 'REFRESH', 'B', 'medium', 2, NULL, 1, '2026-03-02 08:41:31'),
(40, NULL, NULL, 'What is an IP Address?', 'Internet Protocol', 'Internal Process', 'Information Program', 'Input Provider', 'A', 'medium', 2, NULL, 1, '2026-03-02 08:43:03'),
(41, NULL, NULL, '. What does VLOOKUP stand for in Excel?', 'Value Lookup', 'Vertical Lookup', 'View Lookup', 'Velocity Lookup', 'B', 'medium', 2, NULL, 1, '2026-03-02 08:51:23'),
(42, NULL, NULL, 'What is the first software to load when a computer boots?', 'MS Office', 'Operating System (OS)', 'Antivirus', 'Google Chrome', 'B', 'medium', 2, NULL, 1, '2026-03-02 08:52:57'),
(43, NULL, NULL, 'In MS-DOS, Internal Commands are contained in which file', 'Format.com', 'Command.com', 'Config.sys', 'Autoexec.bat', 'B', 'hard', 2, NULL, 1, '2026-03-02 08:54:41'),
(44, NULL, NULL, 'What does \'BCC\' stand for in Email?', 'Best Carbon Copy', 'Blind Carbon Copy', 'Business Carbon Copy', 'Basic Carbon Copy', 'B', 'medium', 2, NULL, 1, '2026-03-02 08:56:20'),
(45, NULL, NULL, 'Which shortcut key increases the Font Size in MS Word?', 'Ctrl + <', 'Ctrl + ]', 'Ctrl + P', 'Ctrl + I', 'B', 'medium', 2, NULL, 1, '2026-03-02 08:57:40'),
(46, NULL, NULL, 'Which symbol is used for \'Absolute Cell Reference\' in Excel?', '#', '$', '%', '&', 'B', 'hard', 2, NULL, 1, '2026-03-02 08:59:08'),
(47, NULL, NULL, 'Which MS-DOS command is used to enter a folder?', 'CD', 'RD', 'MD', 'DIR', 'A', 'hard', 2, NULL, 1, '2026-03-02 09:00:36'),
(48, NULL, NULL, 'What is the use of \'Slide Master\' in PowerPoint?', 'To insert a new slide', 'To set a uniform design for all slides', 'To delete a slide', 'To add animations', 'B', 'hard', 2, NULL, 1, '2026-03-02 09:01:57'),
(49, NULL, NULL, 'Which command is used to completely wipe/clear a disk in DOS?', 'CLEAR', 'FORMAT', 'DELETE', 'ERASE', 'B', 'hard', 2, NULL, 1, '2026-03-02 09:03:21'),
(50, NULL, NULL, 'In Word, a red wavy line under a word indicates?', 'Grammar Error', 'Spelling Error', 'Formatting Error', 'Hyperlink', 'B', 'hard', 2, NULL, 1, '2026-03-02 09:04:54'),
(51, NULL, NULL, 'What is the brain of a computer?', 'Monitor', 'CPU', 'Keyboard', 'Mouse', 'B', 'easy', 2, NULL, 1, '2026-03-16 06:29:00'),
(52, NULL, NULL, 'Which button is used to start a computer?', 'Reset', 'Power', 'Enter', 'Shift', 'B', 'easy', 2, NULL, 1, '2026-03-16 06:31:05'),
(53, NULL, NULL, 'MS Word is an example of:', 'Hardware', 'Application Software', 'Operating System', 'Programming Language', 'B', 'easy', 2, NULL, 1, '2026-03-16 06:33:19'),
(54, NULL, NULL, 'Which symbol is used to start a formula in Excel?', '#', '=', '$', '&', 'B', 'easy', 2, NULL, 1, '2026-03-16 06:35:38'),
(55, NULL, NULL, 'Which device is used to input data into a computer?', 'Monitor', 'Printer', 'Keyboard', 'Speaker', 'C', 'easy', 2, NULL, 1, '2026-03-16 06:37:56'),
(56, NULL, NULL, 'Which device is used to display output?', 'Monitor', 'Mouse', 'Keyboard', 'Scanner', 'A', 'easy', 2, NULL, 1, '2026-03-16 06:39:48'),
(57, NULL, NULL, 'What is the shortcut key to save a document?', 'Ctrl + S', 'Ctrl + C', 'Ctrl + V', 'Ctrl + P', 'A', 'easy', 2, NULL, 1, '2026-03-16 06:42:22'),
(58, NULL, NULL, 'What is the extension of MS Excel files?', '.doc', '.xls', '.ppt', '.txt', 'B', 'easy', 2, NULL, 1, '2026-03-16 06:46:03'),
(59, NULL, NULL, 'Email is used for:', 'Typing documents', 'Sending messages over the internet', 'Playing games', 'Drawing pictures', 'B', 'easy', 2, NULL, 1, '2026-03-16 06:47:42'),
(60, NULL, NULL, 'What does WWW stand for?', 'World Wide Web', 'Web World Wide', 'World Web Window', 'Wide Web World', 'A', 'easy', 2, NULL, 1, '2026-03-16 06:49:38'),
(61, NULL, NULL, 'Mouse is a:', 'Input device', 'Output device', 'Storage device', 'Processing device', 'A', 'easy', 2, NULL, 1, '2026-03-16 06:51:54'),
(62, NULL, NULL, 'Printer is a:', 'Input device', 'Output device', 'Storage device', 'Software', 'B', 'easy', 2, NULL, 1, '2026-03-16 06:54:12'),
(63, NULL, NULL, 'RAM stands for:', 'Random Access Memory', 'Read Access Memory', 'Run Access Memory', 'Rapid Access Memory', 'A', 'easy', 2, NULL, 1, '2026-03-16 06:56:12'),
(64, NULL, NULL, 'Hard disk is used for:', 'Input', 'Storage', 'Output', 'Processing', 'B', 'easy', 2, NULL, 1, '2026-03-16 06:57:46'),
(65, NULL, NULL, 'Which software is used for creating documents?', 'MS Word', 'Excel', 'Paint', 'Chrome', 'A', 'easy', 2, NULL, 1, '2026-03-16 06:59:26'),
(66, NULL, NULL, 'Rows in Excel are:', 'Horizontal', 'Vertical', 'Diagonal', 'None', 'A', 'easy', 2, NULL, 1, '2026-03-16 07:00:37'),
(67, NULL, NULL, 'Columns in Excel are:', 'Horizontal', 'Vertical', 'Round', 'None', 'B', 'medium', 2, NULL, 1, '2026-03-16 07:01:53'),
(68, NULL, NULL, 'Example of a web browser:', 'Chrome', 'Excel', 'Word', 'Paint', 'A', 'easy', 2, NULL, 1, '2026-03-16 07:03:49'),
(69, NULL, NULL, 'OS stands for:', 'Online System', 'Operating System', 'Office System', 'Output System', 'B', 'easy', 2, NULL, 1, '2026-03-16 07:05:36'),
(70, NULL, NULL, 'Windows is an example of:', 'Hardware', 'Operating System', 'Browser', 'Device', 'B', 'easy', 2, NULL, 1, '2026-03-16 07:08:43'),
(71, NULL, NULL, 'Which key is used to copy text?', 'Ctrl + V', 'Ctrl + C', 'Ctrl + P', 'Ctrl + S', 'B', 'easy', 2, NULL, 1, '2026-03-16 07:11:16'),
(72, NULL, NULL, 'Which key is used to paste text?', 'Ctrl + C', 'Ctrl + V', 'Ctrl + X', 'Ctrl + A', 'B', 'easy', 2, NULL, 1, '2026-03-16 07:12:54'),
(73, NULL, NULL, 'What is a database?', 'Collection of data', 'Hardware device', 'Software tool', 'Internet service', 'A', 'easy', 2, NULL, 1, '2026-03-16 07:14:40'),
(74, NULL, NULL, 'Programming language example:', 'C', 'Excel', 'Word', 'Chrome', 'A', 'easy', 2, NULL, 1, '2026-03-16 07:16:11'),
(75, NULL, NULL, 'Folder is used to store:', 'Files', 'Mouse', 'Keyboard', 'Monitor', 'A', 'easy', 2, NULL, 1, '2026-03-16 07:18:45'),
(76, NULL, NULL, 'Which device connects a computer to the internet?', 'Modem', 'Printer', 'Scanner', 'Speaker', 'A', 'easy', 2, NULL, 1, '2026-03-16 07:23:38'),
(77, NULL, NULL, 'Laptop is a:', 'Portable computer', 'Desktop computer', 'Supercomputer', 'Server', 'A', 'easy', 2, NULL, 1, '2026-03-16 07:25:41'),
(78, NULL, NULL, 'Virus is:', 'Harmful program', 'Hardware device', 'Output device', 'Browser', 'A', 'easy', 2, NULL, 1, '2026-03-16 07:29:07'),
(79, NULL, NULL, 'Antivirus is used to:', 'Remove virus', 'Print documents', 'Connect internet', 'Play music', 'A', 'easy', 2, NULL, 1, '2026-03-16 07:31:37'),
(80, NULL, NULL, 'Internet is a:', 'Global network', 'Software', 'Hardware', 'Application', 'A', 'easy', 2, NULL, 1, '2026-03-16 09:05:43'),
(81, NULL, NULL, 'HTML stands for:', 'Hyper Text Markup Language', 'High Text Machine Language', 'Hyper Tool Machine Language', 'Home Text Markup Language', 'A', 'medium', 2, NULL, 1, '2026-03-16 09:07:25'),
(82, NULL, NULL, 'SQL is used for:', 'Database management', 'Drawing', 'Typing', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-16 09:08:50'),
(83, NULL, NULL, 'LAN stands for:', 'Local Area Network', 'Large Area Network', 'Long Area Network', 'Link Area Network', 'A', 'medium', 2, NULL, 1, '2026-03-16 09:10:09'),
(84, NULL, NULL, 'URL stands for:', 'Uniform Resource Locator', 'Universal Resource Link', 'Uniform Record Link', 'User Resource Link', 'A', 'medium', 2, NULL, 1, '2026-03-16 09:11:26'),
(85, NULL, NULL, 'Spreadsheet software example:', 'Excel', 'Word', 'Paint', 'Chrome', 'A', 'medium', 2, NULL, 1, '2026-03-16 09:14:21'),
(86, NULL, NULL, 'Primary memory example:', 'RAM', 'Hard Disk', 'Pen Drive', 'DVD', 'A', 'medium', 2, NULL, 1, '2026-03-16 09:16:00'),
(87, NULL, NULL, 'Which is an output device?', 'Monitor', 'Keyboard', 'Mouse', 'Scanner', 'A', 'medium', 2, NULL, 1, '2026-03-16 09:17:29'),
(88, NULL, NULL, 'C language was developed by:', 'Dennis Ritchie', 'Bill Gates', 'Steve Jobs', 'James Gosling', 'A', 'medium', 2, NULL, 1, '2026-03-16 09:19:01'),
(89, NULL, NULL, 'IP address is used for:', 'Network identification', 'Typing', 'Printing', 'Drawing', 'A', 'medium', 2, NULL, 1, '2026-03-16 09:20:51'),
(90, NULL, NULL, 'Which protocol is used on the internet?', 'TCP/IP', 'HTML', 'SQL', 'C++', 'A', 'medium', 2, NULL, 1, '2026-03-16 09:23:09'),
(91, NULL, NULL, 'C language was developed in:', '1972', '1980', '1990', '2000', 'A', 'medium', 2, NULL, 1, '2026-03-16 09:27:15'),
(92, NULL, NULL, 'Binary number system base is:', '2', '8', '10', '16', 'A', 'hard', 2, NULL, 1, '2026-03-16 09:29:38'),
(93, NULL, NULL, 'CPU consists of:', 'ALU and CU', 'RAM and ROM', 'Mouse and Keyboard', 'Monitor and Printer', 'A', 'hard', 2, NULL, 1, '2026-03-16 09:31:54'),
(94, NULL, NULL, 'Cache memory is located in:', 'CPU', 'Hard disk', 'Monitor', 'Keyboard', 'A', 'hard', 2, NULL, 1, '2026-03-16 09:36:04'),
(95, NULL, NULL, 'Compiler is used to:', 'Translate program', 'Print program', 'Save program', 'Delete program', 'A', 'hard', 2, NULL, 1, '2026-03-16 09:50:12'),
(96, NULL, NULL, 'Primary key in database is used for:', 'Unique identification', 'Deleting data', 'Printing data', 'Copying data', 'A', 'hard', 2, NULL, 1, '2026-03-16 09:52:23'),
(97, NULL, NULL, 'DBMS stands for:', 'Database Management System', 'Data Backup Management System', 'Digital Base Management System', 'Data Basic Management System', 'A', 'hard', 2, NULL, 1, '2026-03-16 09:55:40'),
(98, NULL, NULL, 'First electronic computer:', 'ENIAC', 'IBM', 'Apple', 'Dell', 'A', 'hard', 2, NULL, 1, '2026-03-16 10:03:16'),
(99, NULL, NULL, 'Which company developed Windows?', 'Microsoft', 'Apple', 'Google', 'IBM', 'A', 'hard', 2, NULL, 1, '2026-03-16 10:05:52'),
(100, NULL, NULL, 'Which language is used for web pages?', 'HTML', 'C', 'Java', 'Python', 'A', 'hard', 2, NULL, 1, '2026-03-16 10:07:41'),
(101, NULL, NULL, 'Tally is mainly used for:', 'Gaming', 'Accounting', 'Drawing', 'Programming', 'B', 'easy', 2, NULL, 1, '2026-03-16 10:25:32'),
(102, NULL, NULL, 'Who developed Tally software?', 'Microsoft', 'Tally Solutions', 'Google', 'IBM', 'B', 'easy', 2, NULL, 1, '2026-03-16 10:40:59'),
(103, NULL, NULL, 'The latest popular version of Tally is:', 'Tally 6', 'Tally 7.2', 'Tally ERP 9 / Tally Prime', 'Tally 5', 'C', 'easy', 2, NULL, 1, '2026-03-16 10:43:44'),
(104, NULL, NULL, 'In Tally, a company must be ______ before recording transactions.', 'Printed', 'Created', 'Deleted', 'Closed', 'B', 'easy', 2, NULL, 1, '2026-03-16 10:47:26'),
(105, NULL, NULL, 'Shortcut key to create a company in Tally:', 'Alt + F1', 'Alt + F3', 'Alt + F2', 'Alt + F5', 'B', 'easy', 2, NULL, 1, '2026-03-16 10:51:05'),
(106, NULL, NULL, 'Which key is used to create a ledger?', 'Alt + C', 'Ctrl + C', 'Alt + F1', 'Ctrl + F2', 'A', 'easy', 2, NULL, 1, '2026-03-16 10:53:22'),
(107, NULL, NULL, 'Tally is mainly used in:', 'Hospitals', 'Schools', 'Business Accounting', 'Gaming', 'C', 'easy', 2, NULL, 1, '2026-03-16 11:00:37'),
(108, NULL, NULL, 'The shortcut key for Quit in Tally:', 'Ctrl + Q', 'Alt + Q', 'Ctrl + Alt + Q', 'F10', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:04:22'),
(109, NULL, NULL, 'Voucher entry in Tally is used for:', 'Recording transactions', 'Deleting files', 'Printing reports', 'Playing music', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:06:23'),
(110, NULL, NULL, 'Sales voucher shortcut key:', 'F8', 'F7', 'F9', 'F5', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:09:02'),
(111, NULL, NULL, 'Purchase voucher shortcut key:', 'F9', 'F5', 'F6', 'F7', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:10:44'),
(112, NULL, NULL, 'Payment voucher shortcut key:', 'F5', 'F6', 'F7', 'F8', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:11:58'),
(113, NULL, NULL, 'Receipt voucher shortcut key:', 'F5', 'F6', 'F7', 'F8', 'B', 'easy', 2, NULL, 1, '2026-03-16 11:14:10'),
(114, NULL, NULL, 'Contra voucher shortcut key:', 'F3', 'F4', 'F5', 'F7', 'B', 'easy', 2, NULL, 1, '2026-03-16 11:15:54'),
(115, NULL, NULL, 'Journal voucher shortcut key:', 'F7', 'F6', 'F5', 'F4', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:17:27'),
(116, NULL, NULL, 'Ledger is used to:', 'Store accounting information', 'Play games', 'Print documents', 'Create images', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:22:37'),
(117, NULL, NULL, 'Group in Tally is used for:', 'Classifying ledgers', 'Printing reports', 'Deleting files', 'Creating charts', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:24:15'),
(118, NULL, NULL, 'Cash account comes under:', 'Asset', 'Liability', 'Expense', 'Income', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:25:35'),
(119, NULL, NULL, 'Purchase account comes under:', 'Income', 'Expense', 'Liability', 'Asset', 'B', 'easy', 2, NULL, 1, '2026-03-16 11:27:54'),
(120, NULL, NULL, 'Sales account comes under:', 'Income', 'Expense', 'Liability', 'Asset', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:29:33'),
(121, NULL, NULL, 'Balance Sheet shows:', 'Profit', 'Assets and Liabilities', 'Sales', 'Expenses', 'B', 'easy', 2, NULL, 1, '2026-03-16 11:31:19'),
(122, NULL, NULL, 'Profit & Loss account shows:', 'Profit or Loss', 'Assets', 'Liabilities', 'Stock', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:36:31'),
(123, NULL, NULL, 'Tally supports:', 'Single user accounting', 'Multi-user accounting', 'Both', 'None', 'C', 'easy', 2, NULL, 1, '2026-03-16 11:38:15'),
(124, NULL, NULL, 'Stock item is used for:', 'Managing inventory', 'Managing employees', 'Managing sales', 'Managing accounts', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:39:55'),
(125, NULL, NULL, 'GST stands for:', 'Goods and Services Tax', 'General Sales Tax', 'Global Service Tax', 'Government Service Tax', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:41:45'),
(126, NULL, NULL, 'Tally reports include:', 'Balance Sheet', 'Profit & Loss', 'Stock Summary', 'All of the above', 'D', 'easy', 2, NULL, 1, '2026-03-16 11:43:45'),
(127, NULL, NULL, 'Shortcut key for company information:', 'Alt + F3', 'Alt + F1', 'Ctrl + F3', 'F3', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:45:14'),
(128, NULL, NULL, 'Inventory means:', 'Stock of goods', 'Cash', 'Bank balance', 'Employees', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:48:35'),
(129, NULL, NULL, 'Tally is mainly used by:', 'Accountants', 'Doctors', 'Engineers', 'Teachers', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:51:09'),
(130, NULL, NULL, 'Backup in Tally is used for:', 'Saving company data safely', 'Printing reports', 'Creating ledger', 'Creating voucher', 'A', 'easy', 2, NULL, 1, '2026-03-16 11:52:36'),
(131, NULL, NULL, 'Default currency in Tally is:', 'Dollar', 'Rupee', 'Euro', 'Yen', 'B', 'medium', 2, NULL, 1, '2026-03-17 05:07:12'),
(132, NULL, NULL, 'Stock group is used to:', 'Classify stock items', 'Delete stock', 'Print stock', 'Create vouchers', 'A', 'medium', 2, NULL, 1, '2026-03-17 05:12:43'),
(133, NULL, NULL, 'Gateway of Tally is:', 'Main menu of Tally', 'Report page', 'Voucher page', 'Settings page', 'A', 'medium', 2, NULL, 1, '2026-03-17 05:14:00'),
(134, NULL, NULL, 'Reversing journal is used for:', 'Adjusting entries', 'Sales entry', 'Purchase entry', 'Payment entry', 'A', 'medium', 2, NULL, 1, '2026-03-17 05:15:03'),
(135, NULL, NULL, 'Cost center is used for:', 'Tracking expenses', 'Printing reports', 'Deleting data', 'Stock management', 'A', 'medium', 2, NULL, 1, '2026-03-17 05:16:40'),
(136, NULL, NULL, 'Trial balance shows:', 'Ledger balances', 'Stock details', 'Sales details', 'Purchase details', 'A', 'medium', 2, NULL, 1, '2026-03-17 05:18:44'),
(137, NULL, NULL, 'GST can be enabled in:', 'Company features', 'Voucher entry', 'Reports', 'Ledger creation', 'A', 'medium', 2, NULL, 1, '2026-03-17 05:20:10'),
(138, NULL, NULL, 'Inventory management deals with:', 'Stock control', 'Cash control', 'Bank control', 'Employee control', 'A', 'medium', 2, NULL, 1, '2026-03-17 05:21:17'),
(139, NULL, NULL, 'Bank reconciliation is used to:', 'Match bank records with books', 'Create ledger', 'Print voucher', 'Delete data', 'A', 'medium', 2, NULL, 1, '2026-03-17 05:22:32'),
(140, NULL, NULL, 'Tally ERP stands for:', 'Enterprise Resource Planning', 'Electronic Record Processing', 'Enterprise Record Program', 'Electronic Resource Program', 'A', 'medium', 2, NULL, 1, '2026-03-17 05:23:51'),
(141, NULL, NULL, 'Tally software was first introduced in:', '1986', '1995', '2000', '2010', 'A', 'hard', 2, NULL, 1, '2026-03-17 05:25:13'),
(142, NULL, NULL, 'Founder of Tally Solutions:', 'Shyam Sunder Goenka', 'Bill Gates', 'Steve Jobs', 'Larry Page', 'A', 'hard', 2, NULL, 1, '2026-03-17 05:26:12'),
(143, NULL, NULL, 'Double entry system means:', 'Two accounts affected', 'One account affected', 'Three accounts affected', 'No accounts affected', 'A', 'hard', 2, NULL, 1, '2026-03-17 05:27:20'),
(144, NULL, NULL, 'Accounting equation is:', 'Assets = Liabilities + Capital', 'Assets = Capital – Liabilities', 'Assets = Income + Expense', 'Capital = Expense + Income', 'A', 'hard', 2, NULL, 1, '2026-03-17 05:28:22'),
(145, NULL, NULL, 'Which report shows business profit?', 'Profit & Loss Account', 'Balance Sheet', 'Trial Balance', 'Ledger', 'A', 'hard', 2, NULL, 1, '2026-03-17 05:29:27'),
(146, NULL, NULL, 'Closing stock appears in:', 'Balance Sheet', 'Purchase book', 'Sales book', 'Journal', 'A', 'hard', 2, NULL, 1, '2026-03-17 05:30:43'),
(147, NULL, NULL, 'Debit means:', 'Increase in assets', 'Increase in liabilities', 'Increase in income', 'Increase in capital', 'A', 'hard', 2, NULL, 1, '2026-03-17 05:33:12'),
(148, NULL, NULL, 'Credit means:', 'Increase in liabilities', 'Increase in assets', 'Increase in expenses', 'Increase in stock', 'A', 'hard', 2, NULL, 1, '2026-03-17 05:34:40'),
(149, NULL, NULL, 'Bank account comes under:', 'Asset', 'Liability', 'Expense', 'Income', 'A', 'hard', 2, NULL, 1, '2026-03-17 05:35:43'),
(150, NULL, NULL, 'Capital account comes under:', 'Liability', 'Asset', 'Expense', 'Income', 'A', 'hard', 2, NULL, 1, '2026-03-17 05:36:49'),
(151, NULL, NULL, 'A sewing machine is used for:', 'Cooking', 'Stitching clothes', 'Painting', 'Cleaning', 'B', 'easy', 2, NULL, 1, '2026-03-17 06:34:45'),
(152, NULL, NULL, 'The main function of a needle is to:', 'Cut cloth', 'Stitch fabric', 'Measure cloth', 'Press cloth', 'B', 'easy', 2, NULL, 1, '2026-03-17 06:36:17'),
(153, NULL, NULL, 'Thread is used for:', 'Cutting', 'Stitching', 'Measuring', 'Designing', 'B', 'easy', 2, NULL, 1, '2026-03-17 06:37:14'),
(154, NULL, NULL, 'The part that holds thread is called:', 'Bobbin', 'Wheel', 'Pedal', 'Plate', 'A', 'easy', 2, NULL, 1, '2026-03-17 06:38:48'),
(155, NULL, NULL, 'Foot pedal is used to:', 'Stop machine', 'Control speed', 'Cut thread', 'Change needle', 'B', 'easy', 2, NULL, 1, '2026-03-17 06:51:27'),
(156, NULL, NULL, 'The machine needle moves in:', 'Circular motion', 'Up and down motion', 'Side to side', 'Diagonal motion', 'B', 'easy', 2, NULL, 1, '2026-03-17 07:01:37'),
(157, NULL, NULL, 'Fabric means:', 'Cloth', 'Machine', 'Thread', 'Needle', 'A', 'easy', 2, NULL, 1, '2026-03-17 07:05:33'),
(158, NULL, NULL, 'The hand wheel is used to:', 'Start machine', 'Manually move needle', 'Cut fabric', 'Measure cloth', 'B', 'easy', 2, NULL, 1, '2026-03-17 07:06:46'),
(159, NULL, NULL, 'Scissors are used for:', 'Stitching', 'Cutting fabric', 'Measuring', 'Pressing', 'B', 'easy', 2, NULL, 1, '2026-03-17 07:07:52'),
(160, NULL, NULL, 'Measuring tape is used to:', 'Cut cloth', 'Measure cloth', 'Stitch cloth', 'Press cloth', 'B', 'easy', 2, NULL, 1, '2026-03-17 07:10:02'),
(161, NULL, NULL, 'Straight stitch is used for:', 'Basic stitching', 'Decoration', 'Cutting', 'Measuring', 'A', 'easy', 2, NULL, 1, '2026-03-17 07:11:17'),
(162, NULL, NULL, 'Iron is used for:', 'Cutting', 'Stitching', 'Pressing clothes', 'Measuring', 'C', 'easy', 2, NULL, 1, '2026-03-17 07:13:25'),
(163, NULL, NULL, 'Needle size depends on:', 'Fabric type', 'Machine color', 'Thread color', 'Operator', 'A', 'easy', 2, NULL, 1, '2026-03-17 07:14:30'),
(165, NULL, NULL, 'Thread tension means:', 'Thread color', 'Tightness of thread', 'Length of thread', 'Thickness of thread', 'B', 'easy', 2, NULL, 1, '2026-03-17 07:19:51'),
(166, NULL, NULL, 'The presser foot is used to:', 'Hold fabric', 'Cut fabric', 'Measure cloth', 'Press cloth', 'A', 'easy', 2, NULL, 1, '2026-03-17 07:21:36'),
(167, NULL, NULL, 'Stitch length means:', 'Width of stitch', 'Distance between stitches', 'Thread size', 'Needle size', 'B', 'easy', 2, NULL, 1, '2026-03-17 07:23:00'),
(168, NULL, NULL, 'Sewing machine is:', 'Manual or electric', 'Only manual', 'Only electric', 'None', 'A', 'easy', 2, NULL, 1, '2026-03-17 07:24:06'),
(169, NULL, NULL, 'Bobbin is placed in:', 'Needle', 'Bobbin case', 'Pedal', 'Wheel', 'B', 'easy', 2, NULL, 1, '2026-03-17 07:29:48'),
(170, NULL, NULL, 'Thread cutter is used to:', 'Cut thread', 'Stitch cloth', 'Measure cloth', 'Press cloth', 'A', 'easy', 2, NULL, 1, '2026-03-17 09:00:10'),
(171, NULL, NULL, 'Zigzag stitch is used for:', 'Decoration', 'Cutting', 'Measuring', 'Pressing', 'A', 'easy', 2, NULL, 1, '2026-03-17 09:02:07'),
(172, NULL, NULL, 'Seam means:', 'Cut', 'Stitch line', 'Fabric', 'Thread', 'B', 'easy', 2, NULL, 1, '2026-03-17 09:20:20'),
(173, NULL, NULL, 'Hemming is used for:', 'Finishing edges', 'Cutting cloth', 'Measuring cloth', 'Stitching center', 'A', 'easy', 2, NULL, 1, '2026-03-17 09:21:37'),
(174, NULL, NULL, 'Machine oil is used for:', 'Cleaning', 'Lubrication', 'Stitching', 'Measuring', 'B', 'easy', 2, NULL, 1, '2026-03-17 09:22:55'),
(175, NULL, NULL, 'Needle should be changed when:', 'Broken or dull', 'New', 'Clean', 'Oiled', 'A', 'easy', 2, NULL, 1, '2026-03-17 09:29:31'),
(176, NULL, NULL, 'Safety rule: keep fingers away from:', 'Needle', 'Thread', 'Cloth', 'Table', 'A', 'easy', 2, NULL, 1, '2026-03-17 09:30:45'),
(177, NULL, NULL, 'Fabric types include:', 'Cotton', 'Silk', 'Wool', 'All of the above', 'D', 'easy', 2, NULL, 1, '2026-03-17 09:32:13'),
(178, NULL, NULL, 'Sewing machine speed is controlled by:', 'Pedal', 'Wheel', 'Needle', 'Thread', 'A', 'easy', 2, NULL, 1, '2026-03-17 09:33:52'),
(179, NULL, NULL, 'Stitching line should be:', 'Straight', 'Curved', 'Zigzag', 'All', 'A', 'easy', 2, NULL, 1, '2026-03-17 09:39:00'),
(180, NULL, NULL, 'Practice improves:', 'Speed and quality', 'Color', 'Size', 'Shape', 'A', 'easy', 2, NULL, 1, '2026-03-17 09:41:02'),
(181, NULL, NULL, 'Overlocking is used for:', 'Edge finishing', 'Cutting cloth', 'Measuring', 'Pressing', 'A', 'medium', 2, NULL, 1, '2026-03-17 09:42:50'),
(182, NULL, NULL, 'Seam allowance means:', 'Extra fabric for stitching', 'Fabric waste', 'Thread length', 'Needle size', 'A', 'medium', 2, NULL, 1, '2026-03-17 09:45:34'),
(183, NULL, NULL, 'Feed dog is used to:', 'Move fabric', 'Cut fabric', 'Stitch cloth', 'Press cloth', 'A', 'medium', 2, NULL, 1, '2026-03-17 09:46:53'),
(184, NULL, NULL, 'Backstitch is used to:', 'Secure stitches', 'Cut fabric', 'Measure cloth', 'Press cloth', 'A', 'medium', 2, NULL, 1, '2026-03-17 09:49:14'),
(185, NULL, NULL, 'Thread breakage occurs due to:', 'High tension', 'Low tension', 'Needle damage', 'All of the above', 'D', 'medium', 2, NULL, 1, '2026-03-17 09:52:15'),
(186, NULL, NULL, 'Needle position should be:', 'Correctly fixed', 'Loose', 'Bent', 'Broken', 'A', 'medium', 2, NULL, 1, '2026-03-17 09:54:37'),
(187, NULL, NULL, 'Bobbin winding is:', 'Filling thread', 'Cutting thread', 'Stitching', 'Pressing', 'A', 'medium', 2, NULL, 1, '2026-03-17 10:05:31'),
(188, NULL, NULL, 'Industrial machines are used for:', 'Large production', 'Home use', 'Playing', 'Learning only', 'A', 'medium', 2, NULL, 1, '2026-03-17 10:10:30'),
(189, NULL, NULL, 'Fabric grain means:', 'Direction of threads', 'Fabric color', 'Fabric size', '`Fabric type', 'A', 'medium', 2, NULL, 1, '2026-03-17 10:21:37'),
(190, NULL, NULL, 'Machine maintenance includes:', 'Cleaning and oiling', 'Cutting', 'Measuring', 'Stitching', 'A', 'medium', 2, NULL, 1, '2026-03-17 10:22:41'),
(191, NULL, NULL, 'Lock stitch is formed by:', 'Needle and bobbin thread', 'Only needle', 'Only bobbin', 'None', 'A', 'hard', 2, NULL, 1, '2026-03-17 10:23:57'),
(192, NULL, NULL, 'Shuttle is used for:', 'Carrying bobbin thread', 'Cutting fabric', 'Measuring cloth', 'Pressing cloth', 'A', 'hard', 2, NULL, 1, '2026-03-17 10:26:02'),
(193, NULL, NULL, 'Stitch tension affects:', 'Stitch quality', 'Color', 'Size', 'Shape', 'A', 'hard', 2, NULL, 1, '2026-03-17 10:28:04'),
(194, NULL, NULL, 'Skipped stitches occur due to:', 'Wrong needle', 'Loose thread', 'High speed', 'All of the above', 'D', 'hard', 2, NULL, 1, '2026-03-17 10:29:07'),
(195, NULL, NULL, 'Needle size is indicated by:', 'Number', 'Color', 'Shape', 'Length', 'A', 'hard', 2, NULL, 1, '2026-03-17 10:30:45'),
(196, NULL, NULL, 'Seam strength depends on:', 'Stitch type', 'Thread quality', 'Fabric', 'All of the above', 'D', 'hard', 2, NULL, 1, '2026-03-17 10:31:48'),
(197, NULL, NULL, 'Presser foot pressure should be:', 'Proper', 'Too high', 'Too low', 'None', 'A', 'hard', 2, NULL, 1, '2026-03-17 10:33:13'),
(198, NULL, NULL, 'Industrial sewing machines run on:', 'Electricity', 'Water', 'Gas', 'Oil', 'A', 'hard', 2, NULL, 1, '2026-03-17 10:35:02'),
(199, NULL, NULL, 'Needle breakage occurs due to:', 'Wrong use', 'High speed', 'Thick fabric', 'All of the above', 'D', 'hard', 2, NULL, 1, '2026-03-17 10:47:35'),
(200, NULL, NULL, 'Quality stitching requires:', 'Skill', 'Practice', 'Proper tools', 'All of the above', 'D', 'hard', 2, NULL, 1, '2026-03-17 10:49:35'),
(201, NULL, NULL, 'CPU stands for:', 'Central Processing Unit', 'Computer Processing Unit', 'Control Program Unit', 'Central Program Unit', 'A', 'easy', 2, NULL, 1, '2026-03-18 09:47:47'),
(202, NULL, NULL, 'Monitor is a:', 'Input device', 'Output device', 'Storage device', 'Processing device', 'B', 'easy', 2, NULL, 1, '2026-03-18 09:49:09'),
(203, NULL, NULL, 'Keyboard is used for:', 'Input', 'Output', 'Storage', 'Processing', 'A', 'easy', 2, NULL, 1, '2026-03-18 09:50:48'),
(204, NULL, NULL, 'Mouse is a:', 'Output device', 'Input device', 'Storage device', 'Software', 'B', 'easy', 2, NULL, 1, '2026-03-18 09:51:51'),
(205, NULL, NULL, 'RAM stands for:', 'Random Access Memory', 'Read Access Memory', 'Rapid Access Memory', 'Run Access Memory', 'A', 'easy', 2, NULL, 1, '2026-03-18 09:56:16'),
(206, NULL, NULL, 'Hard disk is used for:', 'Input', 'Output', 'Storage', 'Processing', 'C', 'easy', 2, NULL, 1, '2026-03-18 09:57:43'),
(207, NULL, NULL, 'Printer is a:', 'Input device', 'Output device', 'Storage device', 'Software', 'B', 'easy', 2, NULL, 1, '2026-03-18 09:58:47'),
(208, NULL, NULL, 'Scanner is used to:', 'Input images', 'Output data', 'Store data', 'Process data', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:01:57'),
(209, NULL, NULL, 'Network means:', 'Group of connected computers', 'Single computer', 'Software', 'Hardware', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:14:02'),
(210, NULL, NULL, 'LAN stands for:', 'Local Area Network', 'Large Area Network', 'Long Area Network', 'Link Area Network', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:15:35'),
(211, NULL, NULL, 'Internet is a:', 'Local network', 'Global network', 'Software', 'Device', 'B', 'easy', 2, NULL, 1, '2026-03-18 10:16:58'),
(212, NULL, NULL, 'Modem is used for:', 'Printing', 'Connecting internet', 'Storage', 'Scanning', 'B', 'easy', 2, NULL, 1, '2026-03-18 10:18:41'),
(213, NULL, NULL, 'Router is used to:', 'Print documents', 'Connect networks', 'Store data', 'Scan data', 'B', 'easy', 2, NULL, 1, '2026-03-18 10:20:08'),
(214, NULL, NULL, 'Switch is used in:', 'Networking', 'Printing', 'Storage', 'Programming', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:22:18'),
(215, NULL, NULL, 'Cable used in networking:', 'LAN cable', 'Power cable', 'USB cable', 'HDMI cable', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:23:44'),
(216, NULL, NULL, 'IP address is used for:', 'Identification in network', 'Storage', 'Printing', 'Typing', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:29:34'),
(217, NULL, NULL, 'Operating system example:', 'Windows', 'Excel', 'Paint', 'Chrome', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:30:40'),
(218, NULL, NULL, 'Software is:', 'Physical part', 'Program', 'Device', 'Cable', 'B', 'easy', 2, NULL, 1, '2026-03-18 10:32:35'),
(219, NULL, NULL, 'Hardware is:', 'Program', 'Physical parts', 'Data', 'Network', 'B', 'easy', 2, NULL, 1, '2026-03-18 10:33:34'),
(220, NULL, NULL, 'USB is used for:', 'Data transfer', 'Printing', 'Scanning', 'Processing', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:35:01'),
(221, NULL, NULL, 'Pen drive is:', 'Storage device', 'Input device', 'Output device', 'Software', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:36:12'),
(222, NULL, NULL, 'Network device example:', 'Router', 'Mouse', 'Keyboard', 'Monitor', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:38:44'),
(223, NULL, NULL, 'Wi-Fi is:', 'Wireless network', 'Cable', 'Software', 'Hardware only', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:40:04'),
(224, NULL, NULL, 'Desktop computer is:', 'Portable', 'Fixed', 'Mobile', 'Tablet', 'B', 'easy', 2, NULL, 1, '2026-03-18 10:41:17'),
(225, NULL, NULL, 'Laptop is:', 'Portable computer', 'Desktop', 'Server', 'Supercomputer', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:42:29'),
(226, NULL, NULL, 'Server is used for:', 'Providing services', 'Playing games', 'Printing', 'Typing', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:43:48'),
(227, NULL, NULL, 'Network cable connector:', 'RJ45', 'USB', 'HDMI', 'VGA', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:45:16'),
(228, NULL, NULL, 'Firewall is used for:', 'Security', 'Printing', 'Storage', 'Typing', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:46:24'),
(229, NULL, NULL, 'Antivirus is used for:', 'Virus protection', 'Storage', 'Printing', 'Network', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:47:53'),
(230, NULL, NULL, 'Bluetooth is:', 'Wireless communication', 'Cable', 'Software', 'Storage', 'A', 'easy', 2, NULL, 1, '2026-03-18 10:50:26'),
(231, NULL, NULL, 'WAN stands for:', 'Wide Area Network', 'Wireless Area Network', 'Work Area Network', 'Web Area Network', 'A', 'medium', 2, NULL, 1, '2026-03-18 10:51:39'),
(232, NULL, NULL, 'MAC address is:', 'Unique hardware address', 'IP address', 'Software address', 'Network name', 'A', 'medium', 2, NULL, 1, '2026-03-18 10:53:01'),
(233, NULL, NULL, 'DNS is used for:', 'Domain name resolution', 'Data storage', 'Printing', 'Scanning', 'A', 'medium', 2, NULL, 1, '2026-03-18 10:54:53'),
(234, NULL, NULL, 'Bandwidth means:', '`Data transfer speed', 'Storage', 'Cable', 'Software', 'A', 'medium', 2, NULL, 1, '2026-03-18 10:56:07'),
(235, NULL, NULL, 'Hub works at:', 'Physical layer', 'Data layer', 'Network layer', 'Application layer', 'A', 'medium', 2, NULL, 1, '2026-03-18 10:58:03'),
(236, NULL, NULL, 'Switch works at:', 'Data link layer', 'Physical layer', 'Network layer', 'Application layer', 'A', 'medium', 2, NULL, 1, '2026-03-18 11:03:42'),
(237, NULL, NULL, 'Router works at:', 'Network layer', 'Physical layer', 'Data link layer', 'Application layer', 'A', 'medium', 2, NULL, 1, '2026-03-18 11:21:09'),
(238, NULL, NULL, 'IPv4 address length is:', '32 bits', '16 bits', '64 bits', '128 bits', 'A', 'medium', 2, NULL, 1, '2026-03-18 11:24:11'),
(239, NULL, NULL, 'Network topology example:', 'Star', 'Circle', 'Square', 'Triangle', 'A', 'medium', 2, NULL, 1, '2026-03-18 11:25:19'),
(240, NULL, NULL, 'Gateway is used for:', 'Connecting different networks', 'Printing', 'Storage', 'Typing', 'A', 'medium', 2, NULL, 1, '2026-03-18 11:28:36'),
(241, NULL, NULL, 'IPv6 address length is:', '128 bits', '64 bits', '32 bits', '16 bits', 'A', 'hard', 2, NULL, 1, '2026-03-18 11:29:49'),
(242, NULL, NULL, 'OSI model has how many layers?', '7', '5', '6', '8', 'A', 'hard', 2, NULL, 1, '2026-03-18 11:32:40'),
(243, NULL, NULL, 'TCP is:', 'Connection-oriented protocol', 'Connectionless', 'Hardware', 'Software', 'A', 'hard', 2, NULL, 1, '2026-03-18 11:34:40'),
(244, NULL, NULL, 'UDP is:', 'Connectionless protocol', 'Connection-oriented', 'Hardware', 'Storage', 'A', 'hard', 2, NULL, 1, '2026-03-18 11:35:43'),
(245, NULL, NULL, 'DHCP is used for:', 'Automatic IP assignment', 'Data storage', 'Printing', 'Security', 'A', 'hard', 2, NULL, 1, '2026-03-18 11:36:56'),
(246, NULL, NULL, 'NAT stands for:', 'Network Address Translation', 'Network Access Tool', 'Network Address Tool', 'Network Access Translation', 'A', 'hard', 2, NULL, 1, '2026-03-18 11:38:04'),
(247, NULL, NULL, 'Ping command is used to:', 'Test network connectivity', 'Print data', 'Store data', 'Delete data', 'A', 'hard', 2, NULL, 1, '2026-03-18 11:40:09'),
(248, NULL, NULL, 'Packet is:', 'Unit of data', 'Device', 'Cable', 'Software', 'A', 'hard', 2, NULL, 1, '2026-03-18 11:41:44'),
(249, NULL, NULL, 'Data transmission modes include:', 'Simplex, Half Duplex, Full Duplex', 'Input, Output', 'Hardware, Software', 'LAN, WAN', 'A', 'hard', 2, NULL, 1, '2026-03-18 11:45:01'),
(250, NULL, NULL, 'NIC stands for:', 'Network Interface Card', 'Network Internet Card', 'Network Input Card', 'Network Internal Card', 'A', 'hard', 2, NULL, 1, '2026-03-18 11:46:23'),
(251, NULL, NULL, 'Photoshop is used for:', 'Video editing', 'Image editing', 'Audio editing', 'Programming', 'B', 'easy', 2, NULL, 1, '2026-03-20 10:06:55'),
(252, NULL, NULL, 'Photoshop is developed by:', 'Microsoft', 'Adobe', 'Google', 'Apple', 'B', 'easy', 2, NULL, 1, '2026-03-20 10:08:20'),
(253, NULL, NULL, 'Default file extension of Photoshop:', '.jpg', '.png', '.psd', '.doc', 'C', 'easy', 2, NULL, 1, '2026-03-20 10:11:15'),
(254, NULL, NULL, 'Tool used to select objects:', 'Brush Tool', 'Move Tool', 'Selection Tool', 'Eraser Tool', 'C', 'easy', 2, NULL, 1, '2026-03-20 10:12:23'),
(255, NULL, NULL, 'Shortcut to open a file:', 'Ctrl + N', 'Ctrl + O', 'Ctrl + S', 'Ctrl + P', 'B', 'easy', 2, NULL, 1, '2026-03-20 10:13:32'),
(256, NULL, NULL, 'Shortcut to save a file:', 'Ctrl + S', 'Ctrl + O', 'Ctrl + P', 'Ctrl + Z', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:14:53'),
(257, NULL, NULL, 'Brush tool is used for:', 'Painting', 'Cutting', 'Moving', 'Typing', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:15:52'),
(258, NULL, NULL, 'Eraser tool is used for:', 'Drawing', 'Deleting parts', 'Moving', 'Selecting', 'B', 'easy', 2, NULL, 1, '2026-03-20 10:17:01'),
(259, NULL, NULL, 'Move tool is used for:', 'Cutting', 'Moving objects', 'Painting', 'Typing', 'B', 'easy', 2, NULL, 1, '2026-03-20 10:18:11'),
(260, NULL, NULL, 'Zoom tool is used for:', 'Editing', 'Viewing close or far', 'Painting', 'Typing', 'B', 'easy', 2, NULL, 1, '2026-03-20 10:19:23'),
(261, NULL, NULL, 'Layers are used to:', 'Organize elements', 'Delete files', 'Print images', 'Save images', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:20:49'),
(262, NULL, NULL, 'Background layer is:', 'Editable', 'Locked by default', 'Invisible', 'Deleted', 'B', 'easy', 2, NULL, 1, '2026-03-20 10:22:28'),
(263, NULL, NULL, 'Text tool is used for:', 'Drawing', 'Writing text', 'Cutting', 'Moving', 'B', 'easy', 2, NULL, 1, '2026-03-20 10:26:56'),
(264, NULL, NULL, 'Crop tool is used for:', 'Cutting image area', 'Drawing', 'Moving', 'Coloring', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:30:47'),
(265, NULL, NULL, 'File → New is used to:', 'Open file', 'Create new file', 'Save file', 'Print file', 'B', 'easy', 2, NULL, 1, '2026-03-20 10:32:15'),
(266, NULL, NULL, 'Shortcut for undo:', 'Ctrl + Z', 'Ctrl + C', 'Ctrl + V', 'Ctrl + S', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:34:53'),
(267, NULL, NULL, 'PNG format supports:', 'Transparency', 'Audio', 'Video', 'Code', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:36:50'),
(268, NULL, NULL, 'JPG format is used for:', 'High quality images', 'Text', 'Video', 'Code', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:38:11'),
(269, NULL, NULL, 'Toolbox contains:', 'Tools', 'Images', 'Files', 'Code', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:40:04'),
(270, NULL, NULL, 'Color picker is used for:', 'Selecting colors', 'Cutting', 'Moving', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:41:33'),
(271, NULL, NULL, 'Resolution means:', 'Image clarity', 'Size', 'Color', 'Format', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:42:48'),
(272, NULL, NULL, 'Pixel is:', 'Smallest unit of image', 'Tool', 'File', 'Layer', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:43:50'),
(273, NULL, NULL, 'Gradient tool is used for:', 'Color blending', 'Cutting', 'Typing', 'Moving', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:45:44'),
(274, NULL, NULL, 'Shortcut to copy:', 'Ctrl + C', 'Ctrl + V', 'Ctrl + X', 'Ctrl + S', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:46:51'),
(275, NULL, NULL, 'Shortcut to paste:', 'Ctrl + V', 'Ctrl + C', 'Ctrl + X', 'Ctrl + Z', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:48:38'),
(276, NULL, NULL, 'Lasso tool is used for:', 'Free selection', 'Painting', 'Typing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:52:34'),
(277, NULL, NULL, 'Magic Wand tool is used for:', 'Selecting similar colors', 'Painting', 'Moving', 'Typing', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:55:29'),
(278, NULL, NULL, 'Hand tool is used for:', 'Moving canvas', 'Drawing', 'Cutting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:57:54'),
(279, NULL, NULL, 'File menu is used for:', 'File operations', 'Drawing', 'Painting', 'Typing', 'A', 'easy', 2, NULL, 1, '2026-03-20 10:59:26'),
(280, NULL, NULL, 'Image size can be changed using:', 'Image menu', 'File menu', 'Edit menu', 'Layer menu', 'A', 'easy', 2, NULL, 1, '2026-03-20 11:00:54'),
(281, NULL, NULL, 'Smart Object is used for:', 'Smart Object is used for:Non-destructive editing', 'Cutting', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-20 11:08:37'),
(282, NULL, NULL, 'Layer mask is used for:', 'Hide/show parts of layer', 'Delete layer', 'Move layer', 'Save layer', 'A', 'easy', 2, NULL, 1, '2026-03-20 11:10:20'),
(283, NULL, NULL, 'Blending modes are used for:', 'Mixing layers', 'Cutting', 'Printing', 'Saving', 'A', 'medium', 2, NULL, 1, '2026-03-20 11:11:51'),
(284, NULL, NULL, 'Adjustment layers are used for:', 'Color correction', 'Moving', 'Printing', 'Deleting', 'A', 'medium', 2, NULL, 1, '2026-03-20 11:17:07'),
(285, NULL, NULL, 'Clone Stamp tool is used for:', 'Copy pixels', 'Cut image', 'Type text', 'Move layer', 'A', 'medium', 2, NULL, 1, '2026-03-20 11:18:28'),
(286, NULL, NULL, 'Healing Brush tool is used for:', 'Removing imperfections', 'Drawing', 'Typing', 'Saving', 'A', 'medium', 2, NULL, 1, '2026-03-20 11:20:45'),
(287, NULL, NULL, 'Histogram shows:', 'Color distribution', 'File size', 'Layer name', 'Tool list', 'A', 'medium', 2, NULL, 1, '2026-03-20 11:21:40'),
(288, NULL, NULL, 'Filter gallery is used for:', 'Applying effects', 'Cutting', 'Typing', 'Saving', 'A', 'medium', 2, NULL, 1, '2026-03-20 11:22:51'),
(289, NULL, NULL, 'Smart filter is:', 'Editable filter', 'Fixed filter', 'Deleted filter', 'Hidden filter', 'A', 'medium', 2, NULL, 1, '2026-03-20 11:27:38'),
(290, NULL, NULL, 'Opacity controls:', 'Transparency', 'Size', 'Shape', 'Color', 'A', 'medium', 2, NULL, 1, '2026-03-20 11:28:35'),
(291, NULL, NULL, 'CMYK color mode is used for:', 'Printing', 'Web', 'Video', 'Audio', 'A', 'hard', 2, NULL, 1, '2026-03-20 11:30:09'),
(292, NULL, NULL, 'RGB color mode is used for:', 'Screens', 'Printing', 'Audio', 'Code', 'A', 'hard', 2, NULL, 1, '2026-03-20 11:31:59'),
(293, NULL, NULL, 'Bit depth refers to:', 'Color information', 'File size', 'Layer size', 'Tool size', 'A', 'hard', 2, NULL, 1, '2026-03-20 11:33:53'),
(294, NULL, NULL, 'DPI stands for:', 'Dots Per Inch', 'Data Per Inch', 'Display Per Image', 'Dot Pixel Image', 'A', 'hard', 2, NULL, 1, '2026-03-20 11:35:16'),
(295, NULL, NULL, 'Vector graphics are:', 'Resolution independent', 'Pixel based', 'Low quality', 'Fixed size', 'A', 'medium', 2, NULL, 1, '2026-03-20 11:37:24'),
(296, NULL, NULL, 'Raster images are:', 'Pixel based', 'Vector based', 'Code based', 'Audio based', 'A', 'hard', 2, NULL, 1, '2026-03-20 11:38:30'),
(297, NULL, NULL, 'Pen tool is used for:', 'Path creation', 'Painting', 'Typing', 'Moving', 'A', 'hard', 2, NULL, 1, '2026-03-20 11:39:32'),
(298, NULL, NULL, 'Channels panel is used for:', 'Color channels', 'Layers', 'Tools', 'Files', 'A', 'hard', 2, NULL, 1, '2026-03-20 11:40:33'),
(299, NULL, NULL, 'Liquify filter is used for:', 'Distortion effects', 'Coloring', 'Typing', 'Saving', 'A', 'hard', 2, NULL, 1, '2026-03-20 11:42:11'),
(300, NULL, NULL, 'Export for Web is used for:', 'Optimizing images', 'Printing', 'Editing', 'Drawing', 'A', 'hard', 2, NULL, 1, '2026-03-20 11:46:39'),
(301, NULL, NULL, 'Digital Marketing means:', 'Offline marketing', 'Marketing using digital platforms', 'Printing ads', 'Door-to-door marketing', 'B', 'easy', 2, NULL, 1, '2026-03-21 05:03:16'),
(302, NULL, NULL, 'Which platform is used for social media marketing?', 'Facebook', 'MS Word', 'Excel', 'Paint', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:04:51'),
(303, NULL, NULL, 'SEO stands for:', 'Search Engine Optimization', 'Social Engine Optimization', 'Search Email Optimization', 'Site Engine Operation', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:06:22'),
(304, NULL, NULL, 'Google is a:', 'Social media', 'Search engine', 'Software', 'Device', 'B', 'easy', 2, NULL, 1, '2026-03-21 05:07:23'),
(305, NULL, NULL, 'Website is used for:', 'Online presence', 'Printing', 'Drawing', 'Typing', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:08:58'),
(306, NULL, NULL, 'Email marketing is used for:', 'Sending emails to customers', 'Printing documents', 'Designing', 'Coding', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:10:50'),
(307, NULL, NULL, 'Instagram is used for:', 'Social media marketing', 'Accounting', 'Programming', 'Networking', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:11:51'),
(308, NULL, NULL, 'Keyword is:', 'Important word for search', 'Password', 'File', 'Tool', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:14:01'),
(309, NULL, NULL, 'Content marketing means:', 'Creating content to promote', 'Printing', 'Coding', 'Designing', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:14:59'),
(310, NULL, NULL, 'PPC stands for:', 'Pay Per Click', 'Pay Per Cost', 'Post Per Click', 'Pay Per Campaign', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:16:29'),
(311, NULL, NULL, 'Blog is:', 'Online article', 'Software', 'Hardware', 'Tool', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:17:54'),
(312, NULL, NULL, 'YouTube is used for:', 'Video marketing', 'Accounting', 'Coding', 'Storage', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:19:02'),
(313, NULL, NULL, 'Digital marketing works on:', 'Internet', 'Paper', 'Books', 'TV only', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:20:15'),
(314, NULL, NULL, 'Online ads are called:', 'Digital ads', 'Paper ads', 'Print ads', 'Radio ads', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:21:25'),
(315, NULL, NULL, 'Mobile marketing means:', 'Marketing on mobile devices', 'Selling mobiles', 'Repairing mobiles', 'Coding apps', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:22:30'),
(316, NULL, NULL, 'Audience means:', 'Target people', 'Devices', 'Tools', 'Software', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:38:19'),
(317, NULL, NULL, 'Facebook ads are used for:', 'Promotion', 'Coding', 'Printing', 'Designing', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:39:17'),
(318, NULL, NULL, 'Website traffic means:', 'Visitors', 'Cars', 'Tools', 'Software', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:40:06'),
(319, NULL, NULL, 'Online business uses:', 'Digital marketing', 'Manual work', 'Printing', 'Painting', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:41:09'),
(320, NULL, NULL, 'Google Ads is used for:', 'Advertising', 'Coding', 'Storage', 'Drawing', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:42:12'),
(321, NULL, NULL, 'Hashtag (#) is used in:', 'Social media', 'Excel', 'Word', 'Paint', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:43:12'),
(322, NULL, NULL, 'Influencer marketing means:', 'Promotion through influencers', 'Coding', 'Designing', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:44:19'),
(323, NULL, NULL, 'Online shopping sites use:', 'Digital marketing', 'Manual marketing', 'Printing', 'Painting', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:45:13'),
(324, NULL, NULL, 'Conversion means:', 'Visitor becomes customer', 'Visitor leaves', 'Visitor reads', 'Visitor clicks', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:46:17');
INSERT INTO `course_questions` (`id`, `course_id`, `subject_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `difficulty`, `marks`, `explanation`, `created_by`, `created_at`) VALUES
(325, NULL, NULL, 'Google search shows:', 'Results', 'Images only', 'Videos only', 'Ads only', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:47:21'),
(326, NULL, NULL, 'Social media includes:', 'Facebook, Instagram', 'Word, Excel', 'Paint, Notepad', 'Chrome only', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:48:21'),
(327, NULL, NULL, 'Content includes:', 'Text, images, videos', 'Hardware', 'Software', 'Cable', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:49:22'),
(328, NULL, NULL, 'Online promotion is:', 'Digital marketing', 'Offline marketing', 'Printing', 'Painting', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:50:25'),
(329, NULL, NULL, 'Google is used to:', 'Search information', 'Print', 'Design', 'Code', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:51:13'),
(330, NULL, NULL, 'Ads appear on:', 'Websites', 'Paper', 'Books', 'Only TV', 'A', 'easy', 2, NULL, 1, '2026-03-21 05:55:02'),
(331, NULL, NULL, 'On-page SEO includes:', 'Content optimization', 'Link building', 'Ads', 'Email', 'A', 'medium', 2, NULL, 1, '2026-03-21 05:56:03'),
(332, NULL, NULL, 'Off-page SEO includes:', 'Backlinks', 'Content writing', 'Coding', 'Designing', 'A', 'medium', 2, NULL, 1, '2026-03-21 05:57:32'),
(333, NULL, NULL, 'Bounce rate means:', 'Visitors leaving quickly', 'Visitors staying', 'Visitors buying', 'Visitors sharing', 'A', 'medium', 2, NULL, 1, '2026-03-21 05:58:17'),
(334, NULL, NULL, 'CTR stands for:', 'Click Through Rate', 'Click Traffic Rate', 'Customer Traffic Rate', 'Click Total Rate', 'A', 'medium', 2, NULL, 1, '2026-03-21 05:59:59'),
(335, NULL, NULL, 'Landing page is:', 'First page of visit', 'Last page', 'Error page', 'Login page', 'A', 'medium', 2, NULL, 1, '2026-03-21 06:01:00'),
(336, NULL, NULL, 'Google Analytics is used for:', 'Tracking website data', 'Coding', 'Designing', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-21 06:03:47'),
(337, NULL, NULL, 'Affiliate marketing means:', 'Earning commission', 'Coding', 'Designing', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-21 06:04:45'),
(338, NULL, NULL, 'Organic traffic means:', 'Free traffic', 'Paid traffic', 'Fake traffic', 'Direct traffic', 'A', 'medium', 2, NULL, 1, '2026-03-21 06:06:48'),
(339, NULL, NULL, 'Paid traffic comes from:', 'Ads', 'Search', 'Social media', 'Email', 'A', 'medium', 2, NULL, 1, '2026-03-21 06:07:52'),
(340, NULL, NULL, 'Meta tags are used for:', 'SEO', 'Coding', 'Printing', 'Designing', 'A', 'medium', 2, NULL, 1, '2026-03-21 06:09:57'),
(341, NULL, NULL, 'Google ranking depends on:', 'SEO factors', 'Color', 'Size', 'Shape', 'A', 'hard', 2, NULL, 1, '2026-03-21 06:11:02'),
(342, NULL, NULL, 'Black hat SEO is:', 'Unethical practice', 'Good practice', 'Coding', 'Designing', 'A', 'hard', 2, NULL, 1, '2026-03-21 06:11:57'),
(343, NULL, NULL, 'White hat SEO is:', 'Ethical practice', 'Illegal practice', 'Coding', 'Designing', 'A', 'hard', 2, NULL, 1, '2026-03-21 06:12:51'),
(344, NULL, NULL, 'SEM stands for:', 'Search Engine Marketing', 'Social Engine Marketing', 'Search Email Marketing', 'Site Engine Marketing', 'A', 'hard', 2, NULL, 1, '2026-03-21 06:15:54'),
(345, NULL, NULL, 'CPC stands for:', 'Cost Per Click', 'Click Per Cost', 'Cost Per Campaign', 'Click Per Campaign', 'A', 'hard', 2, NULL, 1, '2026-03-21 06:20:47'),
(346, NULL, NULL, 'ROI means:', 'Return on Investment', 'Rate of Interest', 'Return on Income', 'Rate of Investment', 'A', 'hard', 2, NULL, 1, '2026-03-21 06:21:53'),
(347, NULL, NULL, 'Conversion rate means:', 'Percentage of conversions', 'Total visitors', 'Total clicks', 'Total ads', 'A', 'hard', 2, NULL, 1, '2026-03-21 06:22:56'),
(348, NULL, NULL, 'A/B testing is used for:', 'Comparing versions', 'Coding', 'Printing', 'Designing', 'A', 'hard', 2, NULL, 1, '2026-03-21 06:27:09'),
(349, NULL, NULL, 'Remarketing means:', 'Targeting previous visitors', 'New visitors', 'Printing', 'Coding', 'A', 'hard', 2, NULL, 1, '2026-03-21 06:28:03'),
(350, NULL, NULL, 'Google algorithm is used for:', 'Ranking websites', 'Coding', 'Printing', 'Designing', 'A', 'hard', 2, NULL, 1, '2026-03-21 06:29:22'),
(351, NULL, NULL, 'DTP stands for:', 'Digital Text Processing', 'Desktop Publishing', 'Data Text Program', 'Design Tool Program', 'B', 'easy', 2, NULL, 1, '2026-03-21 07:23:08'),
(352, NULL, NULL, 'DTP is used for:', 'Designing documents', 'Programming', 'Accounting', 'Networking', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:10:46'),
(353, NULL, NULL, 'Example of DTP software:', 'MS Word', 'Adobe PageMaker', 'Excel', 'Notepad', 'B', 'easy', 2, NULL, 1, '2026-03-21 09:12:52'),
(354, NULL, NULL, 'Which software is used for DTP?', 'Photoshop', 'PageMaker', 'CorelDRAW', 'All of the above', 'D', 'easy', 2, NULL, 1, '2026-03-21 09:15:36'),
(355, NULL, NULL, 'Text tool is used for:', 'Writing text', 'Drawing', 'Cutting', 'Moving', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:16:42'),
(356, NULL, NULL, 'Image is used for:', 'Visual content', 'Audio', 'Code', 'Data', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:18:26'),
(357, NULL, NULL, 'Font means:', 'Style of text', 'Image', 'Tool', 'File', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:21:20'),
(358, NULL, NULL, 'Alignment means:', 'Position of text', 'Color', 'Size', 'Shape', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:22:32'),
(359, NULL, NULL, 'Left alignment means:', 'Text starts from left', 'Right side', 'Center', 'Bottom', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:23:30'),
(360, NULL, NULL, 'Bold text is used for:', 'Highlighting', 'Cutting', 'Moving', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:24:22'),
(361, NULL, NULL, 'Italic text is used for:', 'Style', 'Cutting', 'Moving', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:25:18'),
(362, NULL, NULL, 'Underline is used for:', 'Emphasis', 'Cutting', 'Moving', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:27:20'),
(363, NULL, NULL, 'Page layout means:', 'Arrangement of content', 'Writing text', 'Saving file', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:29:48'),
(364, NULL, NULL, 'Margin means:', 'Space around page', 'Text size', 'Image size', 'Color', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:30:43'),
(365, NULL, NULL, 'Header appears at:', 'Top of page', 'Bottom', 'Middle', 'Side', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:31:35'),
(366, NULL, NULL, 'Footer appears at:', 'Bottom', 'Top', 'Middle', 'Side', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:34:10'),
(367, NULL, NULL, 'Page number is used for:', 'Numbering pages', 'Coloring', 'Cutting', 'Moving', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:35:14'),
(368, NULL, NULL, 'Print preview shows:', 'Final output', 'Code', 'Data', 'Tool', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:38:50'),
(369, NULL, NULL, 'File → Print is used to:', 'Print document', 'Save document', 'Open document', 'Close document', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:39:55'),
(370, NULL, NULL, 'Resolution means:', 'Image quality', 'Size', 'Color', 'Shape', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:40:43'),
(371, NULL, NULL, 'Pixel is:', 'Smallest image unit', 'Tool', 'File', 'Layer', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:41:43'),
(372, NULL, NULL, 'Color mode RGB is used for:', 'Screens', 'Printing', 'Audio', 'Code', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:43:34'),
(373, NULL, NULL, 'CMYK is used for:', 'Printing', 'Screens', 'Audio', 'Code', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:44:23'),
(374, NULL, NULL, 'Zoom tool is used for:', 'View closer', 'Print', 'Save', 'Delete', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:47:58'),
(375, NULL, NULL, 'Save option is used to:', 'Store file', 'Delete file', 'Print file', 'Open file', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:48:54'),
(376, NULL, NULL, 'Shortcut to save:', 'Ctrl + S', 'Ctrl + O', 'Ctrl + P', 'Ctrl + Z', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:50:33'),
(377, NULL, NULL, 'Shortcut to open:', 'Ctrl + O', 'Ctrl + S', 'Ctrl + P', 'Ctrl + Z', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:52:08'),
(378, NULL, NULL, 'Template is:', 'Ready design', 'Tool', 'File', 'Image', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:53:07'),
(379, NULL, NULL, 'Brochure is:', 'Printed document', 'Software', 'Tool', 'Code', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:54:15'),
(380, NULL, NULL, 'Poster is used for:', 'Advertisement', 'Coding', 'Programming', 'Networking', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:55:20'),
(381, NULL, NULL, 'Bleed is:', 'Extra printing area', 'Margin', 'Text', 'Image', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:56:15'),
(382, NULL, NULL, 'Typography means:', 'Text design', 'Image design', 'Coding', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-21 09:57:50'),
(383, NULL, NULL, 'Vector graphics are:', 'Resolution independent', 'Pixel based', 'Low quality', 'Fixed size', 'A', 'medium', 2, NULL, 1, '2026-03-21 09:59:01'),
(384, NULL, NULL, 'Raster graphics are:', 'Pixel based', 'Vector based', 'Code based', 'Audio based', 'A', 'medium', 2, NULL, 1, '2026-03-21 10:00:26'),
(385, NULL, NULL, 'Leading means:', 'Space between lines', 'Space between letters', 'Margin', 'Padding', 'A', 'medium', 2, NULL, 1, '2026-03-21 10:01:41'),
(386, NULL, NULL, 'Kerning means:', 'Space between letters', 'Space between lines', 'Margin', 'Padding', 'A', 'medium', 2, NULL, 1, '2026-03-21 10:03:12'),
(387, NULL, NULL, 'Grid is used for:', 'Layout alignment', 'Coloring', 'Cutting', 'Saving', 'A', 'medium', 2, NULL, 1, '2026-03-21 10:08:56'),
(388, NULL, NULL, 'Export means:', 'Save in different format', 'Delete file', 'Open file', 'Print file', 'A', 'medium', 2, NULL, 1, '2026-03-21 10:12:00'),
(389, NULL, NULL, 'PDF is used for:', 'Sharing documents', 'Coding', 'Printing only', 'Drawing', 'A', 'medium', 2, NULL, 1, '2026-03-21 10:14:23'),
(390, NULL, NULL, 'Resolution for print is:', '300 DPI', '72 DPI', '100 DPI', '50 DPI', 'A', 'medium', 2, NULL, 1, '2026-03-21 10:15:19'),
(391, NULL, NULL, 'DPI stands for:', 'Dots Per Inch', 'Data Per Inch', 'Display Per Image', 'Dot Pixel Image', 'A', 'hard', 2, NULL, 1, '2026-03-21 10:16:32'),
(392, NULL, NULL, 'Color separation is used in:', 'Printing', 'Coding', 'Designing', 'Typing', 'A', 'hard', 2, NULL, 1, '2026-03-21 10:20:00'),
(393, NULL, NULL, 'Vector format example:', 'SVG', 'JPG', 'PNG', 'BMP', 'A', 'hard', 2, NULL, 1, '2026-03-21 10:24:14'),
(394, NULL, NULL, 'Raster format example:', 'JPG', 'SVG', 'AI', 'EPS', 'A', 'hard', 2, NULL, 1, '2026-03-21 10:25:14'),
(395, NULL, NULL, 'Prepress process is:', 'Preparing for printing', 'Coding', 'Drawing', 'Saving', 'A', 'hard', 2, NULL, 1, '2026-03-21 10:27:47'),
(396, NULL, NULL, 'Transparency in design means:', 'Opacity control', 'Color', 'Size', 'Shape', 'A', 'hard', 2, NULL, 1, '2026-03-21 10:30:25'),
(397, NULL, NULL, 'Layer is used for:', 'Organizing elements', 'Deleting files', 'Printing', 'Saving', 'A', 'hard', 2, NULL, 1, '2026-03-21 10:31:14'),
(398, NULL, NULL, 'Master page is used for:', 'Common layout', 'Editing text', 'Printing', 'Saving', 'A', 'hard', 2, NULL, 1, '2026-03-21 10:32:21'),
(399, NULL, NULL, 'Color profile is used for:', 'Color accuracy', 'Size', 'Shape', 'Tool', 'A', 'hard', 2, NULL, 1, '2026-03-21 10:33:51'),
(400, NULL, NULL, 'High resolution image gives:', 'Better quality', 'Low quality', 'No change', 'Error', 'A', 'hard', 2, NULL, 1, '2026-03-21 10:35:29'),
(401, NULL, NULL, 'Graphic designing is used for:', 'Cooking', 'Visual communication', 'Programming', 'Networking', 'B', 'easy', 2, NULL, 1, '2026-03-23 05:14:47'),
(402, NULL, NULL, 'Which software is used for graphic design?', 'Photoshop', 'CorelDRAW', 'Illustrator', 'All of the above', 'D', 'easy', 2, NULL, 1, '2026-03-23 05:15:53'),
(403, NULL, NULL, 'Pixel is:', 'Smallest unit of image', 'Tool', 'File', 'Layer', 'A', 'easy', 2, NULL, 1, '2026-03-23 05:21:31'),
(404, NULL, NULL, 'RGB color mode is used for:', 'Screens', 'Printing', 'Audio', 'Coding', 'A', 'easy', 2, NULL, 1, '2026-03-23 05:22:42'),
(405, NULL, NULL, 'CMYK color mode is used for:', 'Printing', 'Screens', 'Audio', 'Coding', 'A', 'easy', 2, NULL, 1, '2026-03-23 05:23:55'),
(406, NULL, NULL, 'Logo is:', 'Brand symbol', 'File', 'Tool', 'Code', 'A', 'easy', 2, NULL, 1, '2026-03-23 06:16:56'),
(407, NULL, NULL, 'Typography means:', 'Text design', 'Image design', 'Coding', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-23 06:27:25'),
(408, NULL, NULL, 'Color is used for:', 'Visual appeal', 'Coding', 'Printing', 'Storage', 'A', 'easy', 2, NULL, 1, '2026-03-23 06:28:17'),
(409, NULL, NULL, 'Alignment means:', 'Position of elements', 'Color', 'Size', 'Shape', 'A', 'easy', 2, NULL, 1, '2026-03-23 06:49:27'),
(410, NULL, NULL, 'Contrast means:', 'Difference between elements', 'Same color', 'Same size', 'Same shape', 'A', 'easy', 2, NULL, 1, '2026-03-23 06:50:23'),
(411, NULL, NULL, 'Balance means:', 'Equal distribution', 'Same color', 'Same size', 'Same shape', 'A', 'easy', 2, NULL, 1, '2026-03-23 06:51:51'),
(412, NULL, NULL, 'Layout means:', 'Arrangement of elements', 'Coding', 'Printing', 'Storage', 'A', 'easy', 2, NULL, 1, '2026-03-23 06:53:11'),
(413, NULL, NULL, 'Poster is used for:', 'Advertisement', 'Coding', 'Storage', 'Networking', 'A', 'easy', 2, NULL, 1, '2026-03-23 06:55:00'),
(414, NULL, NULL, 'Banner is used for:', 'Promotion', 'Coding', 'Storage', 'Programming', 'A', 'easy', 2, NULL, 1, '2026-03-23 06:56:20'),
(415, NULL, NULL, 'Image resolution means:', 'Image clarity', 'Size', 'Color', 'Shape', 'A', 'easy', 2, NULL, 1, '2026-03-23 06:57:36'),
(416, NULL, NULL, 'PNG format supports:', 'A) Transparency', 'Audio', 'Video', 'Code', 'A', 'easy', 2, NULL, 1, '2026-03-23 10:21:18'),
(417, NULL, NULL, 'JPG format is used for:', 'Images', 'Audio', 'Video', 'Code', 'A', 'easy', 2, NULL, 1, '2026-03-23 10:24:00'),
(418, NULL, NULL, 'Tool used to draw:', 'Brush tool', 'Move tool', 'Crop tool', 'Zoom tool', 'A', 'easy', 2, NULL, 1, '2026-03-23 10:25:02'),
(419, NULL, NULL, 'Crop tool is used for:', 'Cutting image', 'Drawing', 'Typing', 'Moving', 'A', 'easy', 2, NULL, 1, '2026-03-23 10:31:36'),
(420, NULL, NULL, 'Zoom tool is used for:', 'Viewing closer', 'Printing', 'Saving', 'Deleting', 'A', 'easy', 2, NULL, 1, '2026-03-23 10:33:58'),
(421, NULL, NULL, 'Layer is used for:', 'Organizing elements', 'Deleting files', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-23 10:34:52'),
(422, NULL, NULL, 'Text tool is used for:', 'Writing text', 'Drawing', 'Cutting', 'Moving', 'A', 'easy', 2, NULL, 1, '2026-03-23 10:35:56'),
(423, NULL, NULL, 'Color palette is used for:', 'Choosing colors', 'Printing', 'Saving', 'Coding', 'A', 'easy', 2, NULL, 1, '2026-03-23 10:36:46'),
(424, NULL, NULL, 'Shape tool is used for:', 'Creating shapes', 'Writing text', 'Cutting', 'Moving', 'A', 'easy', 2, NULL, 1, '2026-03-23 10:37:51'),
(425, NULL, NULL, 'File → Save is used to:', 'Store file', 'Delete file', 'Print file', 'Open file', 'A', 'easy', 2, NULL, 1, '2026-03-23 11:23:13'),
(426, NULL, NULL, 'Shortcut to save:', 'Ctrl + S', 'Ctrl + O', 'Ctrl + P', 'Ctrl + Z', 'A', 'easy', 2, NULL, 1, '2026-03-23 11:24:51'),
(427, NULL, NULL, 'Shortcut to undo:', 'Ctrl + Z', 'Ctrl + C', 'Ctrl + V', 'Ctrl + S', 'A', 'easy', 2, NULL, 1, '2026-03-23 11:25:47'),
(428, NULL, NULL, 'Vector graphics are:', 'Resolution independent', 'Pixel based', 'Low quality', 'Fixed size', 'A', 'easy', 2, NULL, 1, '2026-03-23 11:27:42'),
(429, NULL, NULL, 'Raster graphics are:', 'Pixel based', 'Vector based', 'Code based', 'Audio based', 'A', 'easy', 2, NULL, 1, '2026-03-23 11:28:31'),
(430, NULL, NULL, 'Graphic design is important for:', 'Branding', 'Coding', 'Storage', 'Networking', 'A', 'easy', 2, NULL, 1, '2026-03-23 11:29:37'),
(431, NULL, NULL, 'White space is:', 'Empty space in design', 'Color', 'Image', 'Tool', 'A', 'medium', 2, NULL, 1, '2026-03-23 11:31:17'),
(432, NULL, NULL, 'Grid system is used for:', 'Layout alignment', 'Coloring', 'Cutting', 'Saving', 'A', 'medium', 2, NULL, 1, '2026-03-23 11:34:59'),
(433, NULL, NULL, 'Opacity controls:', 'Transparency', 'Size', 'Shape', 'Color', 'A', 'medium', 2, NULL, 1, '2026-03-23 11:38:24'),
(434, NULL, NULL, 'DPI stands for:', 'Dots Per Inch', 'Data Per Inch', 'Display Per Image', 'Dot Pixel Image', 'A', 'medium', 2, NULL, 1, '2026-03-23 11:42:06'),
(435, NULL, NULL, 'Bleed is:', 'Extra printing area', 'Margin', 'Text', 'Image', 'A', 'medium', 2, NULL, 1, '2026-03-23 11:42:58'),
(436, NULL, NULL, 'Branding includes:', 'Logo and identity', 'Coding', 'Printing', 'Storage', 'A', 'medium', 2, NULL, 1, '2026-03-23 11:43:52'),
(437, NULL, NULL, 'UX means:', 'User Experience', 'User Export', 'User Example', 'User Execute', 'A', 'medium', 2, NULL, 1, '2026-03-23 11:44:50'),
(438, NULL, NULL, 'UI means:', 'User Interface', 'User Input', 'User Image', 'User Internet', 'A', 'medium', 2, NULL, 1, '2026-03-23 11:45:31'),
(439, NULL, NULL, 'Mockup is:', 'Design preview', 'Final print', 'Code', 'Tool', 'A', 'medium', 2, NULL, 1, '2026-03-23 11:46:49'),
(440, NULL, NULL, 'Infographic is:', 'Visual data representation', 'Text file', 'Code', 'Audio', 'A', 'medium', 2, NULL, 1, '2026-03-23 11:47:59'),
(441, NULL, NULL, 'Golden ratio is used for:', 'Design proportion', 'Coding', 'Printing', 'Storage', 'A', 'hard', 2, NULL, 1, '2026-03-23 11:49:01'),
(442, NULL, NULL, 'Color theory deals with:', 'Color combinations', 'Coding', 'Printing', 'Storage', 'A', 'hard', 2, NULL, 1, '2026-03-23 11:49:49'),
(443, NULL, NULL, 'Hue means:', 'Pure color', 'Brightness', 'Darkness', 'Shape', 'A', 'hard', 2, NULL, 1, '2026-03-23 11:50:31'),
(444, NULL, NULL, 'Saturation means:', 'Color intensity', 'Size', 'Shape', 'Position', 'A', 'hard', 2, NULL, 1, '2026-03-23 11:51:19'),
(445, NULL, NULL, 'Vector file example:', 'SVG', 'JPG', 'PNG', 'BMP', 'A', 'hard', 2, NULL, 1, '2026-03-23 11:52:05'),
(446, NULL, NULL, 'Raster file example:', 'JPG', 'SVG', 'AI', 'EPS', 'A', 'hard', 2, NULL, 1, '2026-03-23 11:52:57'),
(447, NULL, NULL, 'Branding consistency means:', 'Same design style', 'Different styles', 'No design', 'Random design', 'A', 'hard', 2, NULL, 1, '2026-03-23 11:53:45'),
(448, NULL, NULL, 'Kerning means:', 'Space between letters', 'Space between lines', 'Margin', 'Padding', 'A', 'hard', 2, NULL, 1, '2026-03-23 11:55:13'),
(449, NULL, NULL, 'Leading means:', 'Space between lines', 'Space between letters', 'Margin', 'Padding', 'A', 'hard', 2, NULL, 1, '2026-03-23 11:55:58'),
(450, NULL, NULL, 'High resolution means:', 'Better quality', 'Low quality', 'No change', 'Error', 'A', 'hard', 2, NULL, 1, '2026-03-23 11:56:51'),
(451, NULL, NULL, 'AutoCAD is used for:', 'Video editing', 'Drawing and drafting', 'Accounting`', 'Gaming', 'B', 'easy', 2, NULL, 1, '2026-03-24 05:05:04'),
(452, NULL, NULL, 'AutoCAD is developed by:', 'Microsoft', 'Autodesk', 'Adobe', 'Google', 'B', 'easy', 2, NULL, 1, '2026-03-24 05:07:37'),
(453, NULL, NULL, 'Command used to draw a line:', 'LINE', 'CIRCLE', 'ARC', 'MOVE', 'A', 'easy', 2, NULL, 1, '2026-03-24 05:13:40'),
(454, NULL, NULL, 'Command used to draw a circle:', 'LINE', 'RECTANGLE', 'CIRCLE', 'MOVE', 'C', 'easy', 2, NULL, 1, '2026-03-24 05:14:40'),
(455, NULL, NULL, 'Shortcut for undo:', 'Ctrl + Z', 'Ctrl + C', 'Ctrl + V', 'Ctrl + S', 'A', 'easy', 2, NULL, 1, '2026-03-24 05:15:59'),
(456, NULL, NULL, 'Zoom command is used for:', 'Drawing', 'Viewing', 'Printing', 'Saving', 'B', 'easy', 2, NULL, 1, '2026-03-24 05:17:18'),
(457, NULL, NULL, 'Move command is used to:', 'Copy object', 'Move object', 'Delete object', 'Delete object', 'B', 'easy', 2, NULL, 1, '2026-03-24 05:30:53'),
(458, NULL, NULL, 'Copy command is used to:', 'Move object', 'Duplicate object', 'Delete object', 'Rotate object', 'B', 'easy', 2, NULL, 1, '2026-03-24 05:32:06'),
(460, NULL, NULL, 'Erase command is used to:', 'Delete object', 'Draw object', 'Move object', 'Copy object', 'A', 'easy', 2, NULL, 1, '2026-03-24 05:44:32'),
(461, NULL, NULL, 'Rectangle command is used to:', 'Draw rectangle', 'Draw circle', 'Draw arc', 'Move object', 'A', 'easy', 2, NULL, 1, '2026-03-24 05:55:10'),
(462, NULL, NULL, 'Arc command is used to:', 'Draw curve', 'Draw square', 'Move object', 'Delete object', 'A', 'easy', 2, NULL, 1, '2026-03-24 05:56:25'),
(463, NULL, NULL, 'Units command is used to:', 'Set drawing units', 'Draw lines', 'Move objects', 'Delete objects', 'A', 'easy', 2, NULL, 1, '2026-03-24 06:05:16'),
(464, NULL, NULL, 'Grid helps in:', 'Alignment', 'Coloring', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-24 06:07:19'),
(465, NULL, NULL, 'Snap is used for:', 'Precision', 'Coloring', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-24 06:09:34'),
(466, NULL, NULL, 'Layer is used for:', 'Organizing drawing', 'Deleting drawing', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-24 06:25:23'),
(467, NULL, NULL, 'Trim command is used to:', 'Cut object', 'Move object', 'Copy object', 'Rotate object', 'A', 'easy', 2, NULL, 1, '2026-03-24 06:26:24'),
(468, NULL, NULL, 'Extend command is used to:', 'Extend object', 'Cut object', 'Move object', 'Copy object', 'A', 'easy', 2, NULL, 1, '2026-03-24 06:32:24'),
(469, NULL, NULL, 'Rotate command is used to:', 'Rotate object', 'Move object', 'Copy object', 'Delete object', 'A', 'easy', 2, NULL, 1, '2026-03-24 06:33:18'),
(470, NULL, NULL, 'Scale command is used to:', 'Resize object', 'Move object', 'Copy object', 'Delete object', 'A', 'easy', 2, NULL, 1, '2026-03-24 06:34:30'),
(471, NULL, NULL, 'Mirror command is used to:', 'Reflect object', 'Move object', 'Copy object', 'Delete object', 'A', 'easy', 2, NULL, 1, '2026-03-24 07:20:01'),
(472, NULL, NULL, 'Hatch command is used for:', 'Filling area', 'Drawing line', 'Moving object', 'Deleting object', 'A', 'easy', 2, NULL, 1, '2026-03-24 07:27:00'),
(473, NULL, NULL, 'Text command is used for:', 'Writing text', 'Drawing line', 'Moving object', 'Deleting object', 'A', 'easy', 2, NULL, 1, '2026-03-24 07:27:54'),
(474, NULL, NULL, 'Dimension command is used for:', 'Measuring', 'Drawing', 'Moving', 'Deleting', 'A', 'easy', 2, NULL, 1, '2026-03-24 07:29:27'),
(475, NULL, NULL, 'Pan command is used for:', 'Moving view', 'Drawing', 'Deleting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-24 07:30:31'),
(476, NULL, NULL, 'File → Save is used to:', 'Store drawing', 'Delete drawing', 'Print drawing', 'Open drawing', 'A', 'easy', 2, NULL, 1, '2026-03-24 07:32:40'),
(477, NULL, NULL, 'Shortcut to save:', 'Ctrl + S', 'Ctrl + O', 'Ctrl + P', 'Ctrl + Z', 'A', 'easy', 2, NULL, 1, '2026-03-24 07:34:19'),
(478, NULL, NULL, 'Shortcut to open:', 'Ctrl + O', 'Ctrl + S', 'Ctrl + P', 'Ctrl + Z', 'A', 'easy', 2, NULL, 1, '2026-03-24 07:35:20'),
(479, NULL, NULL, 'Object snap (OSNAP) is used for:', 'Precision drawing', 'Coloring', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-24 07:36:42'),
(480, NULL, NULL, 'Drawing area is called:', 'Workspace', 'Menu', 'Tool', 'Panel', 'A', 'easy', 2, NULL, 1, '2026-03-24 07:37:52'),
(481, NULL, NULL, 'AutoCAD file extension:', '.dwg', '.doc', '.xls', '.ppt', 'A', 'easy', 2, NULL, 1, '2026-03-24 07:38:55'),
(482, NULL, NULL, 'Polyline command is used for:', 'Multiple connected lines', 'Single line', 'Circle', 'Arc', 'A', 'medium', 2, NULL, 1, '2026-03-24 10:01:14'),
(483, NULL, NULL, 'Offset command is used to:', 'Create parallel object', 'Move object', 'Copy object', 'Delete object', 'A', 'medium', 2, NULL, 1, '2026-03-24 10:02:06'),
(484, NULL, NULL, 'Fillet command is used to:', 'Create rounded corner', 'Cut object', 'Move object', 'Copy object', 'A', 'medium', 2, NULL, 1, '2026-03-24 10:03:21'),
(485, NULL, NULL, 'Chamfer command is used to:', 'Create angled corner', 'Round corner', 'Move object', 'Delete object', 'A', 'medium', 2, NULL, 1, '2026-03-24 10:04:19'),
(486, NULL, NULL, 'Block command is used to:', 'Group objects', 'Delete object', 'Move object', 'Copy object', 'A', 'medium', 2, NULL, 1, '2026-03-24 10:05:43'),
(487, NULL, NULL, 'Explode command is used to:', 'Break block', 'Move object', 'Copy object', 'Delete object', 'A', 'medium', 2, NULL, 1, '2026-03-24 10:07:46'),
(488, NULL, NULL, 'Layout tab is used for:', 'Printing', 'Drawing', 'Editing', 'Saving', 'A', 'medium', 2, NULL, 1, '2026-03-24 10:08:28'),
(489, NULL, NULL, 'Viewport is used for:', 'Viewing drawing in layout', 'Drawing', 'Deleting', 'Saving', 'A', 'medium', 2, NULL, 1, '2026-03-24 10:09:17'),
(490, NULL, NULL, 'UCS stands for:', 'User Coordinate System', 'Unit Coordinate System', 'Universal Coordinate System', 'User Control System', 'A', 'medium', 2, NULL, 1, '2026-03-24 10:11:12'),
(491, NULL, NULL, 'Isometric view is:', '3D view', '2D view', 'Text view', 'Print view', 'A', 'medium', 2, NULL, 1, '2026-03-24 10:12:22'),
(492, NULL, NULL, 'Extrude command is used for:', 'Convert 2D to 3D', 'Draw line', 'Move object', 'Delete object', 'A', 'hard', 2, NULL, 1, '2026-03-24 10:13:09'),
(493, NULL, NULL, 'Revolve command is used for:', 'Create 3D object', 'Draw circle', 'Move object', 'Delete object', 'A', 'hard', 2, NULL, 1, '2026-03-24 10:14:58'),
(494, NULL, NULL, 'Sweep command is used for:', 'Create 3D shape along path', 'Draw line', 'Move object', 'Delete object', 'A', 'hard', 2, NULL, 1, '2026-03-24 10:35:03'),
(495, NULL, NULL, 'Loft command is used for:', 'Create 3D object between shapes', 'Draw line', 'Move object', 'Delete object', 'A', 'hard', 2, NULL, 1, '2026-03-24 10:41:05'),
(496, NULL, NULL, 'Render command is used for:', 'Realistic view', 'Drawing', 'Editing', 'Saving', 'A', 'hard', 2, NULL, 1, '2026-03-24 10:42:01'),
(497, NULL, NULL, 'Solid modeling is:', '3D modeling', '2D drawing', 'Text editing', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-24 10:44:00'),
(498, NULL, NULL, 'Wireframe model is:', 'Basic 3D structure', 'Final model', 'Print model', 'Text model', 'A', 'hard', 2, NULL, 1, '2026-03-24 10:44:52'),
(499, NULL, NULL, 'Surface modeling is:', 'Outer shape modeling', '2D drawing', 'Text editing', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-24 10:45:46'),
(500, NULL, NULL, 'Boolean operations include:', 'Union, Subtract, Intersect', 'Copy, Move', 'Trim, Extend', 'Scale, Rotate', 'A', 'hard', 2, NULL, 1, '2026-03-24 10:46:40'),
(501, NULL, NULL, '3D orbit is used for:', 'Viewing 3D object', 'Drawing', 'Editing', 'Saving', 'A', 'hard', 2, NULL, 1, '2026-03-24 10:47:33'),
(502, NULL, NULL, 'Excel is used for:', 'Video editing', 'Data management', 'Gaming', 'Drawing', 'B', 'easy', 2, NULL, 1, '2026-03-24 11:24:21'),
(503, NULL, NULL, 'Excel is developed by:', 'Google', 'Microsoft', 'Adobe', 'Apple', 'B', 'easy', 2, NULL, 1, '2026-03-24 11:25:26'),
(504, NULL, NULL, 'Default file extension of Excel:', '.doc', '.xls / .xlsx', '.ppt', '.txt', 'B', 'easy', 2, NULL, 1, '2026-03-24 11:26:31'),
(505, NULL, NULL, 'A cell is:', 'Intersection of row and column', 'Row', 'Column', 'Sheet', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:28:06'),
(506, NULL, NULL, 'Rows are:', 'Horizontal', 'Vertical', 'Diagonal', 'None', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:29:05'),
(507, NULL, NULL, 'Columns are:', 'Horizontal', 'Vertical', 'Circular', 'None', 'B', 'easy', 2, NULL, 1, '2026-03-24 11:29:53'),
(508, NULL, NULL, 'Formula in Excel starts with:', '#', '=', '$', '&', 'B', 'easy', 2, NULL, 1, '2026-03-24 11:30:38'),
(509, NULL, NULL, 'SUM function is used for:', 'Addition', 'Subtraction', 'Multiplication', 'Division', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:31:42'),
(510, NULL, NULL, 'Average function is used for:', 'Sum', 'Mean value', 'Count', 'Max', 'B', 'easy', 2, NULL, 1, '2026-03-24 11:33:44'),
(511, NULL, NULL, 'Shortcut to save:', 'Ctrl + S', 'Ctrl + O', 'Ctrl + P', 'Ctrl + Z', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:34:29'),
(512, NULL, NULL, 'Shortcut to copy:', 'Ctrl + C', 'Ctrl + V', 'Ctrl + X', 'Ctrl + Z', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:35:12'),
(513, NULL, NULL, 'Shortcut to paste:', 'Ctrl + V', 'Ctrl + C', 'Ctrl + X', 'Ctrl + Z', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:36:45'),
(514, NULL, NULL, 'Worksheet is:', 'Single page', 'File', 'Folder', 'Tool', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:43:11'),
(515, NULL, NULL, 'Workbook is:', 'Collection of sheets', 'Single sheet', 'Folder', 'File type', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:44:03'),
(516, NULL, NULL, 'Chart is used for:', 'Data visualization', 'Typing', 'Coding', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:47:10'),
(517, NULL, NULL, 'Bar chart shows:', 'Comparison', 'Text', 'Code', 'Image', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:49:36'),
(518, NULL, NULL, 'Pie chart shows:', 'Percentage', 'Text', 'Code', 'Image', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:50:47'),
(519, NULL, NULL, 'Cell reference example:', 'A1', '1A', 'AA', '11', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:51:32'),
(520, NULL, NULL, 'AutoFill is used for:', 'Filling data automatically', 'Deleting data', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:52:16'),
(521, NULL, NULL, 'Filter is used for:', 'Showing specific data', 'Deleting data', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:53:08'),
(522, NULL, NULL, 'Sort is used for:', 'Arranging data', 'Deleting data', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:54:29'),
(523, NULL, NULL, 'Conditional formatting is used for:', 'Highlighting data', 'Deleting data', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:55:38'),
(524, NULL, NULL, 'Freeze panes is used for:', 'Lock rows/columns', 'Delete rows', 'Print', 'Save', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:57:31'),
(525, NULL, NULL, 'Wrap text is used for:', 'Display full text', 'Delete text', 'Save text', 'Print text', 'A', 'easy', 2, NULL, 1, '2026-03-24 11:59:19'),
(526, NULL, NULL, 'Merge cells is used for:', 'Combine cells', 'Delete cells', 'Copy cells', 'Move cells', 'A', 'easy', 2, NULL, 1, '2026-03-24 12:00:12'),
(527, NULL, NULL, 'Data validation is used for:', 'Control input', 'Delete data', 'Save data', 'Print data', 'A', 'easy', 2, NULL, 1, '2026-03-24 12:01:25'),
(528, NULL, NULL, 'COUNT function counts:', 'Numbers', 'Text', 'Images', 'Charts', 'A', 'easy', 2, NULL, 1, '2026-03-24 12:02:18'),
(529, NULL, NULL, 'MAX function returns:', 'Highest value', 'Lowest value', 'Average', 'Count', 'A', 'easy', 2, NULL, 1, '2026-03-24 12:04:15'),
(530, NULL, NULL, 'MIN function returns:', 'Lowest value', 'Highest value', 'Average', 'Count', 'A', 'easy', 2, NULL, 1, '2026-03-24 12:05:16'),
(531, NULL, NULL, 'Excel supports:', 'Tables', 'Charts', 'Formulas', 'All of the above', 'D', 'easy', 2, NULL, 1, '2026-03-24 12:06:12'),
(534, NULL, NULL, 'VLOOKUP is used for:', 'Searching data vertically', 'Sorting data', 'Deleting data', 'Printing data', 'A', 'medium', 2, NULL, 1, '2026-03-25 04:54:31'),
(535, NULL, NULL, 'HLOOKUP is used for:', 'Searching horizontally', 'Sorting', 'Printing', 'Saving', 'A', 'medium', 2, NULL, 1, '2026-03-25 04:56:29'),
(536, NULL, NULL, 'IF function is used for:', 'Logical test', 'Sum', 'Count', 'Sort', 'A', 'medium', 2, NULL, 1, '2026-03-25 04:57:21'),
(537, NULL, NULL, 'Pivot Table is used for:', 'Data analysis', 'Printing', 'Saving', 'Drawing', 'A', 'medium', 2, NULL, 1, '2026-03-25 04:59:04'),
(538, NULL, NULL, 'INDEX function returns:', 'Value from table', 'Value from table', 'Count', 'Average', 'A', 'medium', 2, NULL, 1, '2026-03-25 04:59:56'),
(539, NULL, NULL, 'MATCH function returns:', 'Position', 'Value', 'Sum', 'Count', 'A', 'medium', 2, NULL, 1, '2026-03-25 05:01:17'),
(540, NULL, NULL, 'CONCAT function is used for:', 'Combine text', 'Delete text', 'Sort text', 'Print text', 'A', 'medium', 2, NULL, 1, '2026-03-25 05:02:33'),
(541, NULL, NULL, 'LEFT function returns:', 'Left characters', 'Right characters', 'Middle characters', 'All', 'A', 'medium', 2, NULL, 1, '2026-03-25 05:03:30'),
(542, NULL, NULL, 'RIGHT function returns:', 'Right characters', 'Left characters', 'Middle characters', 'All', 'A', 'medium', 2, NULL, 1, '2026-03-25 05:10:06'),
(543, NULL, NULL, 'TRIM function removes:', 'Extra spaces', 'Numbers', 'Text', 'Formulas', 'A', 'medium', 2, NULL, 1, '2026-03-25 05:10:50'),
(544, NULL, NULL, 'XLOOKUP is used for:', 'Advanced lookup', 'Sorting', 'Printing', 'Saving', 'A', 'hard', 2, NULL, 1, '2026-03-25 05:16:23'),
(545, NULL, NULL, 'Power Query is used for:', 'Data transformation', 'Printing', 'Saving', 'Drawing', 'A', 'hard', 2, NULL, 1, '2026-03-25 05:18:58'),
(546, NULL, NULL, 'Power Pivot is used for:', 'Data modeling', 'Printing', 'Saving', 'Drawing', 'A', 'hard', 2, NULL, 1, '2026-03-25 05:19:56'),
(547, NULL, NULL, 'What does $A$1 mean?', 'Absolute reference', 'Relative reference', 'Mixed reference', 'None', 'A', 'hard', 2, NULL, 1, '2026-03-25 05:21:31'),
(548, NULL, NULL, 'Relative reference example:', 'A1', '$A$1', 'A$1', '$A1', 'A', 'hard', 2, NULL, 1, '2026-03-25 05:23:15'),
(549, NULL, NULL, 'Macro is used for:', 'Automation', 'Printing', 'Saving', 'Drawing', 'A', 'hard', 2, NULL, 1, '2026-03-25 05:24:58'),
(550, NULL, NULL, 'VBA stands for:', 'Visual Basic for Applications', 'Virtual Basic Application', 'Visual Business Application', 'Variable Basic Application', 'A', 'hard', 2, NULL, 1, '2026-03-25 05:25:56'),
(551, NULL, NULL, 'Scenario manager is used for:', 'What-if analysis', 'Sorting', 'Printing', 'Saving', 'A', 'hard', 2, NULL, 1, '2026-03-25 05:27:13'),
(552, NULL, NULL, 'Goal Seek is used for:', 'Find input value', 'Find output', 'Sort data', 'Print data', 'A', 'hard', 2, NULL, 1, '2026-03-25 05:28:02'),
(553, NULL, NULL, 'Data model is used for:', 'Relationship between tables', 'Printing', 'Saving', 'Drawing', 'A', 'hard', 2, NULL, 1, '2026-03-25 05:31:50'),
(554, NULL, NULL, 'MEP stands for:', 'Mechanical, Electrical, Plumbing', 'Mechanical, Engineering, Power', 'Machine, Electric, Pipe', 'None', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:02:00'),
(555, NULL, NULL, 'MEP drawings are used in:', 'Building design', 'Cooking', 'Gaming', 'Accounting', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:04:16'),
(556, NULL, NULL, 'AutoCAD is used for MEP to:', 'Draft drawings', 'Play games', 'Edit videos', 'Print books', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:05:15'),
(557, NULL, NULL, 'Electrical layout shows:', 'Wiring plan', 'Furniture', 'Roads', 'Walls', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:06:07'),
(558, NULL, NULL, 'Plumbing drawing shows:', 'Water pipes', 'Furniture', 'Windows', 'Doors', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:06:57'),
(559, NULL, NULL, 'Mechanical system includes:', 'HVAC', 'Painting', 'Painting', 'Gardening', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:08:49'),
(560, NULL, NULL, 'HVAC stands for:', 'Heating, Ventilation, Air Conditioning', 'Heat Value Air Control', 'High Voltage Air Current', 'None', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:09:45'),
(561, NULL, NULL, 'Layer is used in AutoCAD for:', 'Organizing drawing', 'Deleting drawing', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:19:08'),
(562, NULL, NULL, 'Line command is used for:', 'Drawing lines', 'Drawing circles', 'Moving objects', 'Deleting objects', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:20:23'),
(563, NULL, NULL, 'Circle command is used for:', 'Drawing circle', 'Drawing line', 'Moving', 'Deleting', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:21:26'),
(564, NULL, NULL, 'Electrical symbol represents:', 'Device', 'Wall', 'Door', 'Window', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:22:33'),
(565, NULL, NULL, 'Switch is used for:', 'Controlling power', 'Water flow', 'Air flow', 'Heat', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:24:39'),
(566, NULL, NULL, 'Pipe is used in:', 'Plumbing', 'Electrical', 'Mechanical', 'Painting', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:26:11'),
(567, NULL, NULL, 'Duct is used in:', 'HVAC', 'Plumbing', 'Electrical', 'Painting', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:27:05'),
(568, NULL, NULL, 'Wire is used in:', 'Electrical', 'Plumbing', 'Mechanical', 'Painting', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:33:53'),
(569, NULL, NULL, 'Plan view shows:', 'Top view', 'Side view', 'Front view', '3D view', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:35:30'),
(570, NULL, NULL, 'Elevation shows:', 'Side view', 'Top view', 'Bottom view', 'None', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:37:41'),
(571, NULL, NULL, 'Scale is used for:', 'Measurement', 'Coloring', 'Deleting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-25 08:39:34'),
(572, NULL, NULL, 'Dimension is used for:', 'Measuring', 'Drawing', 'Deleting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:11:56'),
(573, NULL, NULL, 'Text command is used for:', 'Adding text', 'Drawing', 'Deleting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:13:18'),
(574, NULL, NULL, 'Trim command is used for:', 'Cutting objects', 'Moving objects', 'Copying objects', 'Rotating objects', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:14:49'),
(575, NULL, NULL, 'Extend command is used for:', 'Extending objects', 'Cutting', 'Moving', 'Copying', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:15:42'),
(576, NULL, NULL, 'Move command is used for:', 'Moving object', 'Deleting', 'Copying', 'Rotating', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:16:30'),
(577, NULL, NULL, 'Copy command is used for:', 'Duplicate object', 'Move object', 'Delete object', 'Rotate object', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:17:57'),
(578, NULL, NULL, 'Electrical load means:', 'Power usage', 'Water flow', 'Air flow', 'Heat', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:19:29'),
(579, NULL, NULL, 'Drainage system is part of:', 'Plumbing', 'Electrical', 'Mechanical', 'Painting', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:20:20'),
(580, NULL, NULL, 'Lighting plan shows:', 'Light positions', 'Doors', 'Windows', 'Walls', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:21:15'),
(581, NULL, NULL, 'Breaker is used in:', 'Electrical', 'Plumbing', 'Mechanical', 'Painting', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:26:49'),
(582, NULL, NULL, 'Valve is used in:', 'Plumbing', 'Electrical', 'Mechanical', 'Painting', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:27:39'),
(583, NULL, NULL, 'AutoCAD file extension:', '.dwg', '.doc', '.xls', '.ppt', 'A', 'easy', 2, NULL, 1, '2026-03-25 10:29:01'),
(584, NULL, NULL, 'Single line diagram is used in:', 'Electrical design', 'Plumbing', 'Mechanical', 'Painting', 'A', 'medium', 2, NULL, 1, '2026-03-25 10:30:58'),
(585, NULL, NULL, 'Riser diagram shows:', 'Vertical system layout', 'Horizontal layout', '3D view', 'Text', 'A', 'medium', 2, NULL, 1, '2026-03-25 10:31:50'),
(586, NULL, NULL, 'Load calculation is used for:', 'Electrical planning', 'Plumbing', 'Mechanical', 'Painting', 'A', 'medium', 2, NULL, 1, '2026-03-25 10:32:42'),
(587, NULL, NULL, 'Pipe diameter affects:', 'Water flow', 'Power', 'Air', 'Heat', 'A', 'medium', 2, NULL, 1, '2026-03-25 10:34:10'),
(588, NULL, NULL, 'Duct size affects:', 'Air flow', 'Water flow', 'Power', 'Heat', 'A', 'medium', 2, NULL, 1, '2026-03-25 10:36:16'),
(589, NULL, NULL, 'Earthing is used for:', 'Safety', 'Cooling', 'Heating', 'Plumbing', 'A', 'medium', 2, NULL, 1, '2026-03-25 10:37:29'),
(590, NULL, NULL, 'Isometric drawing is:', '3D representation', '2D plan', 'Text', 'Chart', 'A', 'medium', 2, NULL, 1, '2026-03-25 10:38:56'),
(591, NULL, NULL, 'Layer color helps in:', 'Identification', 'Deleting', 'Printing', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-25 10:40:02'),
(592, NULL, NULL, 'Annotation includes:', 'Text and dimensions', 'Lines', 'Lines', 'Colors', 'A', 'medium', 2, NULL, 1, '2026-03-25 10:40:58'),
(593, NULL, NULL, 'Block is used for:', 'Reusable objects', 'Deleting', 'Moving', 'Saving', 'A', 'medium', 2, NULL, 1, '2026-03-25 10:43:44'),
(594, NULL, NULL, 'HVAC load calculation depends on:', 'Room size and usage', 'Color', 'Shape', 'Tool', 'A', 'hard', 2, NULL, 1, '2026-03-25 10:44:39'),
(595, NULL, NULL, 'Voltage drop occurs due to:', 'Long wires', 'Short wires', 'No wires', 'Thick wires', 'A', 'hard', 2, NULL, 1, '2026-03-25 10:47:55'),
(596, NULL, NULL, 'Pipe pressure depends on:', 'Flow and height', 'Flow and height', 'Shape', 'Shape', 'A', 'hard', 2, NULL, 1, '2026-03-25 10:48:47'),
(597, NULL, NULL, 'Circuit breaker protects from:', 'Overload', 'Water', 'Air', 'Heat', 'A', 'hard', 2, NULL, 1, '2026-03-25 10:50:11'),
(598, NULL, NULL, 'Pump is used in:', 'Plumbing system', 'Electrical', 'Mechanical only', 'Painting', 'A', 'hard', 2, NULL, 1, '2026-03-25 10:51:24'),
(599, NULL, NULL, 'Chiller is used in:', 'HVAC system', 'Electrical', 'Plumbing', 'Painting', 'A', 'hard', 2, NULL, 1, '2026-03-25 10:52:23'),
(600, NULL, NULL, 'Transformer is used in:', 'Electrical system', 'Plumbing', 'Mechanical', 'Painting', 'A', 'hard', 2, NULL, 1, '2026-03-25 10:53:18'),
(601, NULL, NULL, 'BIM stands for:', 'Building Information Modeling', 'Basic Information Model', 'Building Internal Model', 'None', 'A', 'hard', 2, NULL, 1, '2026-03-25 10:54:34'),
(602, NULL, NULL, 'Coordination drawing is used for:', 'Clash detection', 'Printing', 'Saving', 'Coloring', 'A', 'hard', 2, NULL, 1, '2026-03-25 10:56:03'),
(603, NULL, NULL, 'Clash detection is used to:', 'Identify conflicts', 'Delete objects', 'Move objects', 'Save objects', 'A', 'hard', 2, NULL, 1, '2026-03-25 10:57:42'),
(604, NULL, NULL, '3ds Max is used for:', 'Accounting', '3D modeling and animation', 'Programming', 'Networking', 'B', 'easy', 2, NULL, 1, '2026-03-25 11:06:18'),
(605, NULL, NULL, '3ds Max is developed by:', 'Adobe', 'Autodesk', 'Microsoft', 'Microsoft', 'B', 'easy', 2, NULL, 1, '2026-03-25 11:07:12'),
(606, NULL, NULL, 'Default file extension of 3ds Max:', '.max', '.3ds', '.obj', '.dwg', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:08:33'),
(607, NULL, NULL, 'Which view shows top side?', 'Top view', 'Front view', 'Left view', 'Perspective', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:09:31'),
(608, NULL, NULL, 'Perspective view is used for', '3D view', '2D view', 'Text', 'Chart', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:10:27'),
(609, NULL, NULL, 'Move tool is used to:', 'Move objects', 'Delete objects', 'Rotate objects', 'Scale objects', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:11:23'),
(610, NULL, NULL, 'Rotate tool is used to:', 'Rotate objects', 'Move objects', 'Delete objects', 'Scale objects', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:12:29'),
(611, NULL, NULL, 'Scale tool is used to:', 'Resize objects', 'Move objects', 'Delete objects', 'Rotate objects', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:13:44'),
(612, NULL, NULL, 'Primitive objects include:', 'Box, Sphere', 'Text', 'Image', 'Video', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:14:29'),
(613, NULL, NULL, 'Box is a:', '3D object', 'Text', 'Tool', 'File', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:15:23'),
(614, NULL, NULL, 'Sphere is used for:', 'Round object', 'Square object', 'Flat object', 'Line', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:16:46'),
(615, NULL, NULL, 'Cylinder is:', '3D object', '2D object', 'Text', 'File', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:17:37'),
(616, NULL, NULL, 'Material is used for:', 'Applying texture', 'Moving object', 'Deleting object', 'Saving file', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:18:43'),
(617, NULL, NULL, 'Render is used for:', 'Final output', 'Drawing', 'Moving', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:19:40'),
(618, NULL, NULL, 'Camera is used for:', 'Viewing scene', 'Drawing', 'Moving', 'Deleting', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:21:16'),
(619, NULL, NULL, 'Light is used for:', 'Illumination', 'Moving', 'Deleting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:22:52'),
(620, NULL, NULL, 'Timeline is used for:', 'Animation', 'Drawing', 'Deleting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:24:29'),
(621, NULL, NULL, 'Frame means:', 'Single image', 'Video', 'Tool', 'File', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:25:35'),
(622, NULL, NULL, 'Animation is:', 'Moving images', 'Static image', 'Text', 'File', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:29:49'),
(623, NULL, NULL, 'Select tool is used for:', 'Selecting object', 'Moving', 'Deleting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:37:02'),
(624, NULL, NULL, 'Delete key is used to:', 'Remove object', 'Move object', 'Copy object', 'Save file', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:38:17'),
(625, NULL, NULL, 'Grid is used for:', 'Alignment', 'Coloring', 'Saving', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:43:58'),
(626, NULL, NULL, 'Snap is used for:', 'Precision', 'Coloring', 'Saving', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:45:05'),
(627, NULL, NULL, 'Zoom tool is used for:', 'Viewing', 'Drawing', 'Deleting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:46:12'),
(628, NULL, NULL, 'Pan tool is used for:', 'Moving view', 'Drawing', 'Deleting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:47:13'),
(629, NULL, NULL, 'File → Save is used for:', 'Store file', 'Delete file', 'Print file', 'Open file', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:48:23'),
(630, NULL, NULL, 'Shortcut to undo:', 'Ctrl + Z', 'Ctrl + C', 'Ctrl + V', 'Ctrl + S', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:49:36'),
(631, NULL, NULL, 'Copy command is used for:', 'Duplicate object', 'Move object', 'Delete object', 'Rotate object', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:50:55'),
(632, NULL, NULL, 'Layer is used for:', 'Organizing objects', 'Deleting objects', 'Printing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:52:18'),
(633, NULL, NULL, 'Viewport is:', 'Display area', 'Tool', 'File', 'Object', 'A', 'easy', 2, NULL, 1, '2026-03-25 11:53:12'),
(634, NULL, NULL, 'Editable Poly is used for:', 'Advanced modeling', 'Drawing', 'Saving', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-25 11:54:19'),
(635, NULL, NULL, 'Modifier is used to:', 'Change object shape', 'Delete object', 'Save object', 'Print object', 'A', 'medium', 2, NULL, 1, '2026-03-25 11:55:17'),
(636, NULL, NULL, 'Extrude modifier is used for:', 'Extend shape', 'Move object', 'Delete object', 'Save object', 'A', 'medium', 2, NULL, 1, '2026-03-25 11:56:56'),
(637, NULL, NULL, 'Bevel modifier is used for:', 'Add depth', 'Add depth', 'Delete', 'Save', 'A', 'medium', 2, NULL, 1, '2026-03-25 11:57:59'),
(638, NULL, NULL, 'UV mapping is used for:', 'Texture placement', 'Drawing', 'Saving', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-25 11:59:04'),
(639, NULL, NULL, 'Material editor is used for:', 'Editing materials', 'Drawing', 'Saving', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-25 12:00:38'),
(640, NULL, NULL, 'Keyframe is used for:', 'Animation', 'Drawing', 'Saving', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-25 12:01:33'),
(641, NULL, NULL, 'Path animation is:', 'Movement along path', 'Static object', 'Drawing', 'Saving', 'A', 'medium', 2, NULL, 1, '2026-03-25 12:02:52'),
(642, NULL, NULL, 'Rendering engine example:', 'V-Ray', 'Word', 'Excel', 'Paint', 'A', 'medium', 2, NULL, 1, '2026-03-25 12:03:41'),
(643, NULL, NULL, 'Environment settings control:', 'Scene lighting', 'Drawing', 'Saving', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-25 12:04:33'),
(644, NULL, NULL, 'Polygon modeling is:', '3D modeling technique', '2D drawing', 'Text editing', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-26 05:01:03'),
(645, NULL, NULL, 'NURBS modeling is:', 'Smooth surface modeling', 'Rough modeling', '2D drawing', '2D drawing', 'A', 'hard', 2, NULL, 1, '2026-03-26 05:01:50'),
(646, NULL, NULL, 'Rigging is used for:', 'Character animation', 'Drawing', 'Saving', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-26 05:02:45'),
(647, NULL, NULL, 'Skin modifier is used for:', 'Character animation', 'Drawing', 'Saving', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-26 05:04:07'),
(648, NULL, NULL, 'Ray tracing is used for:', 'Realistic rendering', 'Drawing', 'Saving', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-26 05:05:27'),
(649, NULL, NULL, 'Global illumination is:', 'Lighting technique', 'Drawing', 'Saving', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-26 05:06:36'),
(650, NULL, NULL, 'HDRI is used for:', 'Lighting and environment', 'Drawing', 'Saving', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-26 05:08:08'),
(651, NULL, NULL, 'Bump mapping is used for:', 'Surface detail', 'Drawing', 'Saving', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-26 05:09:58'),
(652, NULL, NULL, 'Render output format example:', 'JPEG', 'DOC', 'XLS', 'TXT', 'A', 'hard', 2, NULL, 1, '2026-03-26 05:12:12'),
(653, NULL, NULL, 'Scene file includes:', 'Objects, lights, camera', 'Only text', 'Only image', 'Only video', 'A', 'hard', 2, NULL, 1, '2026-03-26 05:13:12'),
(654, NULL, NULL, 'Animation means:', 'Still image', 'Moving images', 'Text', 'Sound', 'B', 'easy', 2, NULL, 1, '2026-03-26 07:20:53'),
(655, NULL, NULL, 'Animation is used in:', 'Movies', 'Games', 'Ads', 'All of the above', 'D', 'easy', 2, NULL, 1, '2026-03-26 07:26:00'),
(656, NULL, NULL, 'Frame means:', 'Single image', 'Video', 'Tool', 'File', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:22:57'),
(657, NULL, NULL, 'Timeline is used for:', 'Animation control', 'Drawing', 'Saving', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:24:05'),
(658, NULL, NULL, 'Keyframe is:', 'Important frame', 'Last frame', 'First frame', 'Empty frame', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:25:48'),
(659, NULL, NULL, 'Tweening means:', 'Automatic animation', 'Drawing', 'Saving', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:29:21'),
(660, NULL, NULL, 'Motion tween is used for:', 'Object movement', 'Coloring', 'Drawing', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:31:09'),
(661, NULL, NULL, 'Shape tween is used for:', 'Shape change', 'Movement', 'Coloring', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:33:38'),
(662, NULL, NULL, 'Stage is:', 'Working area', 'Tool', 'File', 'Menu', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:34:39'),
(663, NULL, NULL, 'Layer is used for:', 'Organizing elements', 'Deleting', 'Saving', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:38:24'),
(664, NULL, NULL, 'Brush tool is used for:', 'Drawing', 'Drawing', 'Deleting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:39:17'),
(665, NULL, NULL, 'Pencil tool is used for:', 'Drawing lines', 'Moving', 'Deleting', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:40:26'),
(666, NULL, NULL, 'Eraser tool is used for:', 'Deleting drawing', 'Moving', 'Saving', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:41:22'),
(667, NULL, NULL, 'Selection tool is used for:', 'Selecting objects', 'Drawing', 'Saving', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:42:25'),
(668, NULL, NULL, 'Fill tool is used for:', 'Coloring shapes', 'Drawing', 'Moving', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:43:24'),
(669, NULL, NULL, 'Text tool is used for:', 'Writing text', 'Drawing', 'Moving', 'Saving', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:44:30');
INSERT INTO `course_questions` (`id`, `course_id`, `subject_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `difficulty`, `marks`, `explanation`, `created_by`, `created_at`) VALUES
(670, NULL, NULL, 'Symbol is:', 'Reusable object', 'Tool', 'File', 'Image', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:45:56'),
(671, NULL, NULL, 'Library stores:', 'Symbols', 'Tools', 'Files', 'Code', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:46:51'),
(672, NULL, NULL, 'Play button is used to:', 'Preview animation', 'Save file', 'Print file', 'Delete file', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:50:23'),
(673, NULL, NULL, 'Stop button is used to:', 'Stop animation', 'Save', 'Print', 'Delete', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:53:14'),
(674, NULL, NULL, 'FPS stands for:', 'Frames Per Second', 'Files Per Second', 'Frames Per Size', 'File Per Size', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:54:42'),
(675, NULL, NULL, 'Animation speed depends on:', 'FPS', 'Color', 'Size', 'Shape', 'A', 'easy', 2, NULL, 1, '2026-03-26 09:55:44'),
(676, NULL, NULL, 'Sound can be added in:', 'Timeline', 'Brush', 'Pencil', 'Eraser', 'A', 'easy', 2, NULL, 1, '2026-03-26 10:08:07'),
(677, NULL, NULL, 'Scene is:', 'Animation part', 'Tool', 'File', 'Menu', 'A', 'easy', 2, NULL, 1, '2026-03-26 10:08:58'),
(678, NULL, NULL, 'Export is used for:', 'Saving output', 'Drawing', 'Deleting', 'Moving', 'A', 'easy', 2, NULL, 1, '2026-03-26 10:22:05'),
(679, NULL, NULL, 'File → Save is used for:', 'Store file', 'Delete file', 'Print file', 'Open file', 'A', 'easy', 2, NULL, 1, '2026-03-26 10:23:54'),
(680, NULL, NULL, 'Shortcut to undo:', 'Ctrl + Z', 'Ctrl + C', 'Ctrl + V', 'Ctrl + S', 'A', 'easy', 2, NULL, 1, '2026-03-26 10:24:54'),
(681, NULL, NULL, 'Color palette is used for:', 'Selecting colors', 'Drawing', 'Saving', 'Printing', 'A', 'easy', 2, NULL, 1, '2026-03-26 10:25:57'),
(682, NULL, NULL, 'Object can be:', 'Shape or symbol', 'Tool', 'File', 'Menu', 'A', 'easy', 2, NULL, 1, '2026-03-26 10:27:25'),
(683, NULL, NULL, 'Animation software example:', 'Adobe Animate', 'Word', 'Excel', 'Notepad', 'A', 'easy', 2, NULL, 1, '2026-03-26 10:32:58'),
(684, NULL, NULL, 'Classic tween is used for:', 'Motion animation', 'Shape animation', 'Sound', 'Text', 'A', 'medium', 2, NULL, 1, '2026-03-26 10:33:59'),
(685, NULL, NULL, 'Onion skin is used for:', 'Viewing previous frames', 'Drawing', 'Saving', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-26 10:34:58'),
(686, NULL, NULL, 'Graphic symbol is used for:', 'Animation', 'Coding', 'Printing', 'Saving', 'A', 'medium', 2, NULL, 1, '2026-03-26 10:36:50'),
(687, NULL, NULL, 'Movie clip is used for:', 'Advanced animation', 'Drawing', 'Saving', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-26 10:37:50'),
(688, NULL, NULL, 'Button symbol is used for:', 'Interaction', 'Drawing', 'Saving', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-26 10:40:13'),
(689, NULL, NULL, 'Frame rate affects:', 'Animation smoothness', 'Color', 'Size', 'Shape', 'A', 'medium', 2, NULL, 1, '2026-03-26 10:45:28'),
(690, NULL, NULL, 'Mask layer is used for:', 'Hide/reveal', 'Drawing', 'Saving', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-26 10:46:29'),
(691, NULL, NULL, 'Guide layer is used for:', 'Path animation', 'Drawing', 'Saving', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-26 10:47:22'),
(692, NULL, NULL, 'ActionScript is used for:', 'Interactivity', 'Drawing', 'Saving', 'Printing', 'A', 'medium', 2, NULL, 1, '2026-03-26 10:48:16'),
(693, NULL, NULL, 'Loop animation means:', 'Repeat animation', 'Stop animation', 'Save animation', 'Delete animation', 'A', 'medium', 2, NULL, 1, '2026-03-26 10:49:38'),
(694, NULL, NULL, 'Motion path is used for:', 'Define movement', 'Drawing', 'Saving', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-26 10:51:08'),
(695, NULL, NULL, 'Ease in/out is used for:', 'Smooth animation', 'Drawing', 'Saving', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-26 10:52:20'),
(696, NULL, NULL, 'Vector animation is:', 'Resolution independent', 'Pixel based', 'Low quality', 'Fixed size', 'A', 'hard', 2, NULL, 1, '2026-03-26 10:53:26'),
(697, NULL, NULL, 'Bitmap animation is:', 'Pixel based', 'Vector based', 'Code based', 'Audio based', 'A', 'hard', 2, NULL, 1, '2026-03-26 10:54:34'),
(698, NULL, NULL, 'Keyframe spacing affects:', 'Speed', 'Color', 'Shape', 'Size', 'A', 'hard', 2, NULL, 1, '2026-03-26 10:55:42'),
(699, NULL, NULL, 'Alpha property controls:', 'Transparency', 'Size', 'Shape', 'Color', 'A', 'hard', 2, NULL, 1, '2026-03-26 10:56:42'),
(700, NULL, NULL, 'Export formats include:', 'MP4', 'GIF', 'SWF', 'All of the above', 'D', 'hard', 2, NULL, 1, '2026-03-26 10:58:04'),
(701, NULL, NULL, 'Timeline layers can be:', 'Multiple', 'Single', 'None', 'Fixed', 'A', 'hard', 2, NULL, 1, '2026-03-26 11:00:19'),
(702, NULL, NULL, 'Scene switching is used for:', 'Multiple animations', 'Drawing', 'Saving', 'Printing', 'A', 'hard', 2, NULL, 1, '2026-03-26 11:01:24'),
(703, NULL, NULL, 'Professional animation requires:', 'Skill and practice', 'Color only', 'Size only', 'Shape only', 'A', 'hard', 2, NULL, 1, '2026-03-26 11:03:34'),
(704, NULL, NULL, 'The base of machine is called:', 'Bed', 'Wheel', 'Pedal', 'Arm', 'A', 'easy', 2, NULL, 1, '2026-03-28 05:48:43');

-- --------------------------------------------------------

--
-- Table structure for table `course_sections`
--

CREATE TABLE `course_sections` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_subjects`
--

CREATE TABLE `course_subjects` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `subject_name` varchar(255) NOT NULL,
  `subject_code` varchar(50) DEFAULT NULL,
  `max_marks` int(11) NOT NULL DEFAULT 100,
  `order_index` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `curriculum_adaptation_logs`
--

CREATE TABLE `curriculum_adaptation_logs` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `adaptation_type` enum('Reinforcement','Fast_Track','Deep_Dive') DEFAULT NULL,
  `topic_name` varchar(255) DEFAULT NULL,
  `rationale` text DEFAULT NULL,
  `applied_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `deep_audit_trails`
--

CREATE TABLE `deep_audit_trails` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action_type` varchar(100) DEFAULT NULL,
  `entity_affected` varchar(100) DEFAULT NULL,
  `before_state` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`before_state`)),
  `after_state` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`after_state`)),
  `quantum_signature` text DEFAULT NULL COMMENT 'Cryptographic Hash for Integrity',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `digital_id_access_logs`
--

CREATE TABLE `digital_id_access_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `access_point` varchar(100) DEFAULT NULL COMMENT 'Main Gate, Library, Lab',
  `qr_token_hash` varchar(255) DEFAULT NULL,
  `access_status` enum('granted','denied','flagged') DEFAULT 'granted',
  `recorded_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `edtech_api_gateway_logs`
--

CREATE TABLE `edtech_api_gateway_logs` (
  `id` int(11) NOT NULL,
  `integration_name` varchar(50) DEFAULT NULL COMMENT 'Zoom, Google Classroom, etc.',
  `api_key_id` varchar(100) DEFAULT NULL,
  `request_type` varchar(20) DEFAULT NULL,
  `status_code` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `accessed_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_marks`
--

CREATE TABLE `exam_marks` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `exam_schedule_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `marks_obtained` decimal(5,2) DEFAULT 0.00,
  `attendance_status` enum('present','absent') DEFAULT 'present',
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_papers`
--

CREATE TABLE `exam_papers` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `question_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`question_ids`)),
  `total_questions` int(11) NOT NULL,
  `total_marks` int(11) NOT NULL DEFAULT 0,
  `duration_minutes` int(11) NOT NULL DEFAULT 30,
  `instructions` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_papers`
--

INSERT INTO `exam_papers` (`id`, `title`, `course_id`, `question_ids`, `total_questions`, `total_marks`, `duration_minutes`, `instructions`, `created_by`, `created_at`) VALUES
(1, 'Diploma In Computer Application (DCA)', NULL, '[50,37,3,1,49,48,47,46,45,44,43,42,41,40,39,38,36,35,34,33,32,31,30,29,28,27,26,25,24,23,22,21,20,19,18,17,16,15,14,13,12,11,10,9,8,7,6,5,4,2]', 50, 100, 30, NULL, 1, '2026-03-02 09:09:41'),
(2, 'Post Graduate Diploma in Computer Application (PGDCA)', NULL, '[99,97,94,92,91,88,87,85,82,81,77,74,73,72,71,62,61,57,56,55,52,51,100,98,96,95,93,90,89,86,84,83,80,79,78,76,75,70,69,68,67,66,65,64,63,60,59,58,54,53]', 50, 100, 60, NULL, 1, '2026-03-18 05:58:44'),
(3, 'Auto cad 2D & 3D', NULL, '[500,498,497,496,495,494,493,492,491,489,488,485,481,479,476,475,472,471,470,468,467,462,461,455,453,451,501,499,490,487,486,484,483,482,480,478,477,474,473,469,466,465,464,463,460,458,457,456,454,452]', 50, 100, 60, NULL, 1, '2026-03-24 11:13:36'),
(4, 'Advanced Excel', NULL, '[553,552,551,549,548,547,546,543,542,541,537,536,535,531,530,529,528,527,525,524,523,522,519,518,516,511,510,509,508,506,505,504,502,550,545,544,540,539,538,534,526,521,520,517,515,514,513,512,507,503]', 50, 100, 60, NULL, 1, '2026-03-25 06:09:54'),
(5, '3DS MAX', NULL, '[653,652,651,650,649,648,647,646,645,644,643,642,641,640,639,638,637,636,635,634,633,632,631,630,629,628,627,626,625,624,623,622,621,620,619,618,617,616,615,614,613,612,611,610,609,608,607,606,605,604]', 50, 100, 60, NULL, 1, '2026-03-26 05:17:46'),
(6, 'Tally', NULL, '[150,148,145,144,140,138,137,136,133,131,130,129,128,125,123,121,119,118,115,113,111,109,108,104,103,101,149,147,146,143,142,141,139,135,134,132,127,126,124,122,120,117,116,114,112,110,107,106,105,102]', 50, 100, 60, NULL, 1, '2026-03-26 05:32:07'),
(7, 'Photoshop 2026 (version 26.x)', NULL, '[300,297,293,292,291,288,287,285,282,279,276,275,274,272,269,268,267,264,263,260,259,255,254,251,299,298,296,295,294,290,289,286,284,283,281,280,278,277,273,271,270,266,265,262,261,258,257,256,253,252]', 50, 100, 60, NULL, 1, '2026-03-26 05:37:09'),
(8, 'Mechanical Electrical plumbing (MEP)', NULL, '[603,602,601,600,598,595,594,592,591,589,588,586,585,584,581,580,579,577,576,574,573,572,571,569,566,565,555,554,599,597,596,593,590,587,583,582,578,575,570,568,567,564,563,562,561,560,559,558,557,556]', 50, 100, 60, NULL, 1, '2026-03-26 05:42:07'),
(9, 'Hardware and Networking', NULL, '[250,248,246,243,242,238,237,236,233,231,230,226,225,221,219,217,216,213,212,211,208,205,202,201,249,247,245,244,241,240,239,235,234,232,229,228,227,224,223,222,220,218,215,214,210,209,207,206,204,203]', 50, 100, 60, NULL, 1, '2026-03-26 05:48:47'),
(10, 'Graphic Designing', NULL, '[450,449,448,446,444,443,442,438,437,436,432,431,429,426,424,423,422,421,420,416,414,408,407,406,403,401,447,445,441,440,439,435,434,433,430,428,427,425,419,418,417,415,413,412,411,410,409,405,404,402]', 50, 100, 60, NULL, 1, '2026-03-26 05:51:28'),
(11, 'DTP', NULL, '[400,399,396,394,389,388,387,386,384,383,381,379,377,374,373,372,371,367,364,363,360,359,357,354,353,351,398,397,395,393,392,391,390,385,382,380,378,376,375,370,369,368,366,365,362,361,358,356,355,352]', 50, 100, 60, NULL, 1, '2026-03-26 05:59:08'),
(12, 'Digital Marketing', NULL, '[350,348,347,344,342,341,338,336,335,332,329,328,325,324,323,321,318,317,316,311,310,308,305,304,301,349,346,345,343,340,339,337,334,333,331,330,327,326,322,320,319,315,314,313,312,309,307,306,303,302]', 50, 100, 60, NULL, 1, '2026-03-26 06:03:52'),
(14, 'Junior Animate', NULL, '[703,702,701,700,699,697,696,695,694,692,691,689,688,687,684,683,682,680,679,678,677,676,675,674,673,672,669,668,667,666,664,663,662,661,660,659,658,657,654,698,693,690,686,685,681,671,670,665,656,655]', 50, 100, 60, NULL, 1, '2026-03-26 11:34:38'),
(15, 'Basic Sewing Machine Operator', NULL, '[704,199,198,195,192,191,189,188,185,184,181,179,177,175,174,172,171,166,163,162,161,160,153,151,200,197,196,194,193,190,187,186,183,182,180,178,176,173,170,169,168,167,165,159,158,157,156,155,154,152]', 50, 100, 60, NULL, 1, '2026-03-28 05:52:17');

-- --------------------------------------------------------

--
-- Table structure for table `exam_schedules`
--

CREATE TABLE `exam_schedules` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `exam_type_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `exam_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `max_marks` int(11) DEFAULT 100,
  `min_marks` int(11) DEFAULT 35,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_subject_marks`
--

CREATE TABLE `exam_subject_marks` (
  `id` int(11) NOT NULL,
  `exam_result_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `marks_obtained` int(11) NOT NULL DEFAULT 0,
  `max_marks` int(11) NOT NULL DEFAULT 0,
  `percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_types`
--

CREATE TABLE `exam_types` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `exam_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `exam_types`
--

INSERT INTO `exam_types` (`id`, `school_id`, `exam_name`, `description`, `created_at`) VALUES
(1, 1, 'test-1', '', '2026-05-15 17:36:39');

-- --------------------------------------------------------

--
-- Table structure for table `fee_adjustments`
--

CREATE TABLE `fee_adjustments` (
  `id` bigint(20) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `student_id` int(11) NOT NULL,
  `student_fee_plan_id` bigint(20) DEFAULT NULL,
  `adjustment_type` enum('debit','credit') NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(255) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_categories`
--

CREATE TABLE `fee_categories` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `franchise_id` int(11) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_discounts`
--

CREATE TABLE `fee_discounts` (
  `id` bigint(20) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `student_id` int(11) NOT NULL,
  `student_fee_plan_id` bigint(20) DEFAULT NULL,
  `discount_type` enum('scholarship','sibling','staff','promo','manual') NOT NULL DEFAULT 'manual',
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(255) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `status` enum('pending','approved','rejected','applied') NOT NULL DEFAULT 'applied',
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_payments`
--

CREATE TABLE `fee_payments` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `fee_structure_id` int(11) DEFAULT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` enum('cash','online','check','bank_transfer') DEFAULT 'cash',
  `transaction_id` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_receipts`
--

CREATE TABLE `fee_receipts` (
  `id` bigint(20) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `student_id` int(11) NOT NULL,
  `receipt_no` varchar(60) NOT NULL,
  `receipt_date` date NOT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_mode` varchar(40) DEFAULT NULL,
  `reference_no` varchar(120) DEFAULT NULL,
  `posting_status` enum('posted','cancelled','reversed') NOT NULL DEFAULT 'posted',
  `reversal_receipt_id` bigint(20) DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `fee_receipts`
--

INSERT INTO `fee_receipts` (`id`, `franchise_id`, `academic_year`, `student_id`, `receipt_no`, `receipt_date`, `total_amount`, `total_discount`, `net_amount`, `payment_mode`, `reference_no`, `posting_status`, `reversal_receipt_id`, `remarks`, `created_by`, `updated_by`, `ip_address`, `device_info`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-2027', 54, 'MIG-1-000006', '2026-03-24', 0.00, 0.00, 0.00, 'Cash', 'LEGACY-FTP-6', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-03-24 05:18:41', '2026-05-18 17:04:13'),
(2, 1, '2026-2027', 54, 'MIG-1-000007', '2026-03-24', 0.00, 0.00, 0.00, 'Cash', 'LEGACY-FTP-7', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-03-24 05:18:47', '2026-05-18 17:04:13'),
(3, 1, '2026-2027', 54, 'MIG-1-000008', '2026-03-24', 0.00, 0.00, 0.00, 'Cash', 'LEGACY-FTP-8', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-03-24 05:18:53', '2026-05-18 17:04:13'),
(4, 1, '2026-2027', 54, 'MIG-1-000009', '2026-03-24', 0.00, 0.00, 0.00, 'Cash', 'LEGACY-FTP-9', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-03-24 05:19:04', '2026-05-18 17:04:13'),
(5, 1, '2026-2027', 54, 'MIG-1-000010', '2026-03-24', 99.00, 0.00, 99.00, 'Cash', 'LEGACY-FTP-10', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-03-24 05:19:12', '2026-05-18 17:04:13'),
(6, 6, '2025-2026', 67, 'MIG-6-000011', '2025-08-01', 5000.00, 0.00, 5000.00, 'Cash', 'LEGACY-FTP-11', 'posted', NULL, 'Legacy migrated payment', 58, NULL, NULL, 'migration', '2026-03-28 09:01:57', '2026-05-18 17:04:13'),
(7, 1, '2026-2027', 61, 'MIG-1-000077', '2026-04-01', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-77', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-01 14:24:04', '2026-05-18 17:04:13'),
(8, 1, '2026-2027', 61, 'MIG-1-000078', '2026-04-01', 0.00, 0.00, 0.00, 'Cash', 'LEGACY-FTP-78', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-01 14:24:11', '2026-05-18 17:04:13'),
(9, 1, '2026-2027', 78, 'MIG-1-000084', '2026-04-06', 3000.00, 0.00, 3000.00, 'Cash', 'LEGACY-FTP-84', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-07 06:43:50', '2026-05-18 17:04:13'),
(10, 1, '2026-2027', 71, 'MIG-1-000086', '2026-04-03', 2500.00, 0.00, 2500.00, 'Cash', 'LEGACY-FTP-86', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-07 07:00:11', '2026-05-18 17:04:13'),
(11, 1, '2026-2027', 70, 'MIG-1-000087', '2026-04-02', 2500.00, 0.00, 2500.00, 'Cash', 'LEGACY-FTP-87', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-07 07:13:38', '2026-05-18 17:04:13'),
(12, 1, '2026-2027', 73, 'MIG-1-000089', '2026-04-06', 3000.00, 0.00, 3000.00, 'Cash', 'LEGACY-FTP-89', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-07 07:16:25', '2026-05-18 17:04:13'),
(13, 1, '2026-2027', 88, 'MIG-1-000091', '2026-04-08', 2500.00, 0.00, 2500.00, 'Cash', 'LEGACY-FTP-91', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-08 10:54:05', '2026-05-18 17:04:13'),
(14, 1, '2026-2027', 61, 'MIG-1-000092', '2026-04-09', 0.00, 0.00, 0.00, 'Cash', 'LEGACY-FTP-92', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-09 05:08:13', '2026-05-18 17:04:13'),
(15, 1, '2026-2027', 90, 'MIG-1-000093', '2026-04-09', 2000.00, 0.00, 2000.00, 'Cash', 'LEGACY-FTP-93', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-09 10:54:24', '2026-05-18 17:04:13'),
(16, 1, '2026-2027', 91, 'MIG-1-000094', '2026-04-07', 3000.00, 0.00, 3000.00, 'Cash', 'LEGACY-FTP-94', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-10 05:07:22', '2026-05-18 17:04:13'),
(17, 1, '2026-2027', 59, 'MIG-1-000095', '2026-04-10', 1500.00, 0.00, 1500.00, 'Cash', 'LEGACY-FTP-95', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-10 15:27:05', '2026-05-18 17:04:13'),
(18, 1, '2026-2027', 59, 'MIG-1-000096', '2026-04-10', 0.00, 0.00, 0.00, 'Cash', 'LEGACY-FTP-96', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-10 15:27:17', '2026-05-18 17:04:13'),
(19, 1, '2026-2027', 59, 'MIG-1-000097', '2026-04-10', 0.00, 0.00, 0.00, 'Cash', 'LEGACY-FTP-97', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-10 15:27:23', '2026-05-18 17:04:13'),
(20, 1, '2026-2027', 96, 'MIG-1-000098', '2026-04-11', 2000.00, 0.00, 2000.00, 'Cash', 'LEGACY-FTP-98', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-11 06:07:52', '2026-05-18 17:04:13'),
(21, 1, '2026-2027', 98, 'MIG-1-000099', '2026-04-13', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-99', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-13 09:32:33', '2026-05-18 17:04:13'),
(22, 1, '2026-2027', 103, 'MIG-1-000100', '2026-04-15', 2000.00, 0.00, 2000.00, 'Cash', 'LEGACY-FTP-100', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-16 05:33:46', '2026-05-18 17:04:13'),
(23, 1, '2026-2027', 104, 'MIG-1-000101', '2026-04-16', 1500.00, 0.00, 1500.00, 'Cash', 'LEGACY-FTP-101', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-16 05:52:34', '2026-05-18 17:04:13'),
(24, 1, '2026-2027', 105, 'MIG-1-000102', '2026-04-16', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-102', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-16 10:45:33', '2026-05-18 17:04:13'),
(25, 1, '2026-2027', 106, 'MIG-1-000103', '2026-04-16', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-103', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-17 10:04:51', '2026-05-18 17:04:13'),
(26, 1, '2026-2027', 112, 'MIG-1-000104', '2026-04-21', 3000.00, 0.00, 3000.00, 'Cash', 'LEGACY-FTP-104', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-22 07:06:59', '2026-05-18 17:04:13'),
(27, 1, '2026-2027', 113, 'MIG-1-000105', '2026-04-22', 3000.00, 0.00, 3000.00, 'Cash', 'LEGACY-FTP-105', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-22 10:19:02', '2026-05-18 17:04:13'),
(28, 1, '2026-2027', 99, 'MIG-1-000106', '2026-04-22', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-106', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-22 10:22:42', '2026-05-18 17:04:13'),
(29, 1, '2026-2027', 116, 'MIG-1-000107', '2026-04-23', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-107', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-23 06:37:42', '2026-05-18 17:04:13'),
(30, 1, '2026-2027', 117, 'MIG-1-000108', '2026-04-23', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-108', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-23 07:44:52', '2026-05-18 17:04:13'),
(31, 1, '2026-2027', 123, 'MIG-1-000109', '2026-04-25', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-109', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-25 05:12:38', '2026-05-18 17:04:13'),
(32, 1, '2026-2027', 126, 'MIG-1-000110', '2026-04-25', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-110', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-25 07:54:08', '2026-05-18 17:04:13'),
(33, 1, '2026-2027', 148, 'MIG-1-000111', '2026-04-28', 2000.00, 0.00, 2000.00, 'Cash', 'LEGACY-FTP-111', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-28 10:12:18', '2026-05-18 17:04:13'),
(34, 8, '2026-2027', 158, 'MIG-8-000112', '2026-04-30', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-112', 'posted', NULL, 'Legacy migrated payment', 73, NULL, NULL, 'migration', '2026-04-30 08:46:10', '2026-05-18 17:04:13'),
(35, 8, '2026-2027', 97, 'MIG-8-000113', '2026-04-30', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-113', 'posted', NULL, 'Legacy migrated payment', 73, NULL, NULL, 'migration', '2026-04-30 09:01:41', '2026-05-18 17:04:13'),
(36, 8, '2026-2027', 159, 'MIG-8-000114', '2026-04-30', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-114', 'posted', NULL, 'Legacy migrated payment', 73, NULL, NULL, 'migration', '2026-04-30 09:02:15', '2026-05-18 17:04:13'),
(37, 1, '2026-2027', 160, 'MIG-1-000115', '2026-04-30', 500.00, 0.00, 500.00, 'Cash', 'LEGACY-FTP-115', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-04-30 10:22:25', '2026-05-18 17:04:13'),
(38, 1, '2026-2027', 283, 'MIG-1-000116', '2026-05-02', 2500.00, 0.00, 2500.00, 'Cash', 'LEGACY-FTP-116', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-02 05:14:07', '2026-05-18 17:04:13'),
(39, 1, '2026-2027', 124, 'MIG-1-000117', '2026-05-04', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-117', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-04 04:41:48', '2026-05-18 17:04:13'),
(40, 1, '2026-2027', 301, 'MIG-1-000118', '2026-05-04', 0.00, 0.00, 0.00, 'Cash', 'LEGACY-FTP-118', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-04 06:51:17', '2026-05-18 17:04:13'),
(41, 10, '2026-2027', 333, 'MIG-10-000122', '2026-05-04', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-122', 'posted', NULL, 'Legacy migrated payment', 144, NULL, NULL, 'migration', '2026-05-04 07:21:24', '2026-05-18 17:04:13'),
(42, 10, '2026-2027', 340, 'MIG-10-000125', '2026-05-04', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-125', 'posted', NULL, 'Legacy migrated payment', 144, NULL, NULL, 'migration', '2026-05-04 07:39:22', '2026-05-18 17:04:13'),
(43, 10, '2026-2027', 343, 'MIG-10-000126', '2026-05-04', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-126', 'posted', NULL, 'Legacy migrated payment', 144, NULL, NULL, 'migration', '2026-05-04 08:17:48', '2026-05-18 17:04:13'),
(44, 10, '2026-2027', 346, 'MIG-10-000127', '2026-05-04', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-127', 'posted', NULL, 'Legacy migrated payment', 144, NULL, NULL, 'migration', '2026-05-04 09:04:26', '2026-05-18 17:04:13'),
(45, 10, '2026-2027', 351, 'MIG-10-000128', '2026-05-04', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-128', 'posted', NULL, 'Legacy migrated payment', 144, NULL, NULL, 'migration', '2026-05-04 09:31:00', '2026-05-18 17:04:13'),
(46, 10, '2026-2027', 354, 'MIG-10-000129', '2026-05-04', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-129', 'posted', NULL, 'Legacy migrated payment', 144, NULL, NULL, 'migration', '2026-05-04 09:40:52', '2026-05-18 17:04:13'),
(47, 10, '2026-2027', 358, 'MIG-10-000130', '2026-05-04', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-130', 'posted', NULL, 'Legacy migrated payment', 144, NULL, NULL, 'migration', '2026-05-04 09:50:32', '2026-05-18 17:04:13'),
(48, 10, '2026-2027', 363, 'MIG-10-000131', '2026-05-04', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-131', 'posted', NULL, 'Legacy migrated payment', 144, NULL, NULL, 'migration', '2026-05-04 10:27:43', '2026-05-18 17:04:13'),
(49, 10, '2026-2027', 365, 'MIG-10-000132', '2026-05-04', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-132', 'posted', NULL, 'Legacy migrated payment', 144, NULL, NULL, 'migration', '2026-05-04 10:35:59', '2026-05-18 17:04:13'),
(50, 10, '2026-2027', 367, 'MIG-10-000133', '2026-05-04', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-133', 'posted', NULL, 'Legacy migrated payment', 144, NULL, NULL, 'migration', '2026-05-04 10:49:21', '2026-05-18 17:04:13'),
(51, 10, '2026-2027', 374, 'MIG-10-000134', '2026-05-06', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-134', 'posted', NULL, 'Legacy migrated payment', 144, NULL, NULL, 'migration', '2026-05-06 05:53:16', '2026-05-18 17:04:13'),
(52, 1, '2026-2027', 380, 'MIG-1-000135', '2026-05-06', 2500.00, 0.00, 2500.00, 'Cash', 'LEGACY-FTP-135', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-06 09:48:39', '2026-05-18 17:04:13'),
(53, 1, '2026-2027', 381, 'MIG-1-000136', '2026-05-06', 3000.00, 0.00, 3000.00, 'Cash', 'LEGACY-FTP-136', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-06 10:07:14', '2026-05-18 17:04:13'),
(54, 1, '2026-2027', 382, 'MIG-1-000137', '2026-05-06', 2500.00, 0.00, 2500.00, 'Cash', 'LEGACY-FTP-137', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-06 10:25:32', '2026-05-18 17:04:13'),
(55, 1, '2026-2027', 383, 'MIG-1-000138', '2026-05-06', 2500.00, 0.00, 2500.00, 'Cash', 'LEGACY-FTP-138', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-06 10:35:16', '2026-05-18 17:04:13'),
(56, 1, '2026-2027', 384, 'MIG-1-000139', '2026-05-06', 2000.00, 0.00, 2000.00, 'Cash', 'LEGACY-FTP-139', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-06 10:47:32', '2026-05-18 17:04:13'),
(57, 1, '2026-2027', 311, 'MIG-1-000140', '2026-05-07', 2500.00, 0.00, 2500.00, 'Cash', 'LEGACY-FTP-140', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-07 06:51:33', '2026-05-18 17:04:13'),
(58, 1, '2026-2027', 319, 'MIG-1-000141', '2026-05-07', 2500.00, 0.00, 2500.00, 'Cash', 'LEGACY-FTP-141', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-07 06:53:06', '2026-05-18 17:04:13'),
(59, 1, '2026-2027', 426, 'MIG-1-000142', '2026-05-07', 1000.00, 0.00, 1000.00, 'Cash', 'LEGACY-FTP-142', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-07 09:52:51', '2026-05-18 17:04:13'),
(60, 1, '2026-2027', 465, 'MIG-1-000143', '2026-05-11', 2500.00, 0.00, 2500.00, 'Cash', 'LEGACY-FTP-143', 'posted', NULL, 'Legacy migrated payment', 2, NULL, NULL, 'migration', '2026-05-11 11:59:12', '2026-05-18 17:04:13'),
(61, 5, '2026-2027', 455, 'MIG-5-000144', '2026-05-13', 1500.00, 0.00, 1500.00, 'Cash', 'LEGACY-FTP-144', 'posted', NULL, 'Legacy migrated payment', 46, NULL, NULL, 'migration', '2026-05-13 11:14:46', '2026-05-18 17:04:13'),
(62, 5, '2026-2027', 495, 'MIG-5-000145', '2026-05-14', 3000.00, 0.00, 3000.00, 'UPI', 'LEGACY-FTP-145', 'posted', NULL, 'Legacy migrated payment', 46, NULL, NULL, 'migration', '2026-05-14 08:37:25', '2026-05-18 17:04:13'),
(63, 5, '2026-2027', 476, 'MIG-5-000146', '2026-05-07', 2000.00, 0.00, 2000.00, 'Cash', 'LEGACY-FTP-146', 'posted', NULL, 'Legacy migrated payment', 46, NULL, NULL, 'migration', '2026-05-14 08:40:24', '2026-05-18 17:04:13'),
(64, 1, '2026-2027', 519, 'MIG-1-000147', '2026-05-17', 500.00, 0.00, 500.00, 'Cash', 'LEGACY-FTP-147', 'posted', NULL, 'Fee: Regular Fees (category #1)', 1, NULL, NULL, 'migration', '2026-05-18 15:28:46', '2026-05-18 17:04:13');

-- --------------------------------------------------------

--
-- Table structure for table `fee_receipt_settings`
--

CREATE TABLE `fee_receipt_settings` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `prefix` varchar(20) NOT NULL DEFAULT 'FR',
  `footer_note` varchar(255) DEFAULT NULL,
  `terms_text` varchar(500) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_recovery_ai_logs`
--

CREATE TABLE `fee_recovery_ai_logs` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `total_pending` decimal(15,2) DEFAULT NULL,
  `risk_score` int(11) DEFAULT NULL COMMENT '1-100 based on history',
  `last_reminder_at` timestamp NULL DEFAULT NULL,
  `suggested_plan_type` varchar(100) DEFAULT NULL,
  `ai_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_structures`
--

CREATE TABLE `fee_structures` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `section_id` int(11) DEFAULT NULL,
  `fee_category_id` int(11) NOT NULL,
  `installment_template_id` int(11) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `priority_level` tinyint(4) NOT NULL DEFAULT 2 COMMENT '1=student override,2=section,3=class',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_structures_backup_20260518`
--

CREATE TABLE `fee_structures_backup_20260518` (
  `id` int(11) NOT NULL DEFAULT 0,
  `franchise_id` int(11) NOT NULL DEFAULT 0,
  `academic_year` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci NOT NULL DEFAULT '2026-2027',
  `school_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `periodicity` enum('one_time','monthly','quarterly','yearly') CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci DEFAULT 'yearly',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `priority_level` tinyint(4) NOT NULL DEFAULT 2,
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci DEFAULT NULL,
  `device_info` varchar(190) CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fee_transactions`
--

CREATE TABLE `fee_transactions` (
  `id` bigint(20) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `student_id` int(11) NOT NULL,
  `student_fee_plan_id` bigint(20) DEFAULT NULL,
  `receipt_id` bigint(20) DEFAULT NULL,
  `fee_category_id` int(11) DEFAULT NULL,
  `transaction_type` enum('debit','payment','discount','waiver','adjustment','reversal') NOT NULL,
  `transaction_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `installment_no` int(11) DEFAULT NULL,
  `payment_mode` varchar(40) DEFAULT NULL,
  `reference_no` varchar(120) DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `posted_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `fee_transactions`
--

INSERT INTO `fee_transactions` (`id`, `franchise_id`, `academic_year`, `student_id`, `student_fee_plan_id`, `receipt_id`, `fee_category_id`, `transaction_type`, `transaction_date`, `amount`, `installment_no`, `payment_mode`, `reference_no`, `remarks`, `posted_by`, `ip_address`, `device_info`, `created_at`) VALUES
(1, 1, '2026-2027', 54, NULL, 1, NULL, 'payment', '2026-03-24', 0.00, NULL, 'Cash', 'LEGACY-FTP-6', 'Legacy migrated payment', 2, NULL, 'migration', '2026-03-24 05:18:41'),
(2, 1, '2026-2027', 54, NULL, 2, NULL, 'payment', '2026-03-24', 0.00, NULL, 'Cash', 'LEGACY-FTP-7', 'Legacy migrated payment', 2, NULL, 'migration', '2026-03-24 05:18:47'),
(3, 1, '2026-2027', 54, NULL, 3, NULL, 'payment', '2026-03-24', 0.00, NULL, 'Cash', 'LEGACY-FTP-8', 'Legacy migrated payment', 2, NULL, 'migration', '2026-03-24 05:18:53'),
(4, 1, '2026-2027', 54, NULL, 4, NULL, 'payment', '2026-03-24', 0.00, NULL, 'Cash', 'LEGACY-FTP-9', 'Legacy migrated payment', 2, NULL, 'migration', '2026-03-24 05:19:04'),
(5, 1, '2026-2027', 54, NULL, 5, NULL, 'payment', '2026-03-24', 99.00, NULL, 'Cash', 'LEGACY-FTP-10', 'Legacy migrated payment', 2, NULL, 'migration', '2026-03-24 05:19:12'),
(6, 6, '2025-2026', 67, NULL, 6, NULL, 'payment', '2025-08-01', 5000.00, NULL, 'Cash', 'LEGACY-FTP-11', 'Legacy migrated payment', 58, NULL, 'migration', '2026-03-28 09:01:57'),
(7, 1, '2026-2027', 61, NULL, 7, NULL, 'payment', '2026-04-01', 1000.00, NULL, 'Cash', 'LEGACY-FTP-77', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-01 14:24:04'),
(8, 1, '2026-2027', 61, NULL, 8, NULL, 'payment', '2026-04-01', 0.00, NULL, 'Cash', 'LEGACY-FTP-78', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-01 14:24:11'),
(9, 1, '2026-2027', 78, NULL, 9, NULL, 'payment', '2026-04-06', 3000.00, NULL, 'Cash', 'LEGACY-FTP-84', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-07 06:43:50'),
(10, 1, '2026-2027', 71, NULL, 10, NULL, 'payment', '2026-04-03', 2500.00, NULL, 'Cash', 'LEGACY-FTP-86', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-07 07:00:11'),
(11, 1, '2026-2027', 70, NULL, 11, NULL, 'payment', '2026-04-02', 2500.00, NULL, 'Cash', 'LEGACY-FTP-87', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-07 07:13:38'),
(12, 1, '2026-2027', 73, NULL, 12, NULL, 'payment', '2026-04-06', 3000.00, NULL, 'Cash', 'LEGACY-FTP-89', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-07 07:16:25'),
(13, 1, '2026-2027', 88, NULL, 13, NULL, 'payment', '2026-04-08', 2500.00, NULL, 'Cash', 'LEGACY-FTP-91', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-08 10:54:05'),
(14, 1, '2026-2027', 61, NULL, 14, NULL, 'payment', '2026-04-09', 0.00, NULL, 'Cash', 'LEGACY-FTP-92', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-09 05:08:13'),
(15, 1, '2026-2027', 90, NULL, 15, NULL, 'payment', '2026-04-09', 2000.00, NULL, 'Cash', 'LEGACY-FTP-93', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-09 10:54:24'),
(16, 1, '2026-2027', 91, NULL, 16, NULL, 'payment', '2026-04-07', 3000.00, NULL, 'Cash', 'LEGACY-FTP-94', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-10 05:07:22'),
(17, 1, '2026-2027', 59, NULL, 17, NULL, 'payment', '2026-04-10', 1500.00, NULL, 'Cash', 'LEGACY-FTP-95', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-10 15:27:05'),
(18, 1, '2026-2027', 59, NULL, 18, NULL, 'payment', '2026-04-10', 0.00, NULL, 'Cash', 'LEGACY-FTP-96', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-10 15:27:17'),
(19, 1, '2026-2027', 59, NULL, 19, NULL, 'payment', '2026-04-10', 0.00, NULL, 'Cash', 'LEGACY-FTP-97', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-10 15:27:23'),
(20, 1, '2026-2027', 96, NULL, 20, NULL, 'payment', '2026-04-11', 2000.00, NULL, 'Cash', 'LEGACY-FTP-98', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-11 06:07:52'),
(21, 1, '2026-2027', 98, NULL, 21, NULL, 'payment', '2026-04-13', 1000.00, NULL, 'Cash', 'LEGACY-FTP-99', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-13 09:32:33'),
(22, 1, '2026-2027', 103, NULL, 22, NULL, 'payment', '2026-04-15', 2000.00, NULL, 'Cash', 'LEGACY-FTP-100', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-16 05:33:46'),
(23, 1, '2026-2027', 104, NULL, 23, NULL, 'payment', '2026-04-16', 1500.00, NULL, 'Cash', 'LEGACY-FTP-101', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-16 05:52:34'),
(24, 1, '2026-2027', 105, NULL, 24, NULL, 'payment', '2026-04-16', 1000.00, NULL, 'Cash', 'LEGACY-FTP-102', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-16 10:45:33'),
(25, 1, '2026-2027', 106, NULL, 25, NULL, 'payment', '2026-04-16', 1000.00, NULL, 'Cash', 'LEGACY-FTP-103', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-17 10:04:51'),
(26, 1, '2026-2027', 112, NULL, 26, NULL, 'payment', '2026-04-21', 3000.00, NULL, 'Cash', 'LEGACY-FTP-104', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-22 07:06:59'),
(27, 1, '2026-2027', 113, NULL, 27, NULL, 'payment', '2026-04-22', 3000.00, NULL, 'Cash', 'LEGACY-FTP-105', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-22 10:19:02'),
(28, 1, '2026-2027', 99, NULL, 28, NULL, 'payment', '2026-04-22', 1000.00, NULL, 'Cash', 'LEGACY-FTP-106', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-22 10:22:42'),
(29, 1, '2026-2027', 116, NULL, 29, NULL, 'payment', '2026-04-23', 1000.00, NULL, 'Cash', 'LEGACY-FTP-107', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-23 06:37:42'),
(30, 1, '2026-2027', 117, NULL, 30, NULL, 'payment', '2026-04-23', 1000.00, NULL, 'Cash', 'LEGACY-FTP-108', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-23 07:44:52'),
(31, 1, '2026-2027', 123, NULL, 31, NULL, 'payment', '2026-04-25', 1000.00, NULL, 'Cash', 'LEGACY-FTP-109', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-25 05:12:38'),
(32, 1, '2026-2027', 126, NULL, 32, NULL, 'payment', '2026-04-25', 1000.00, NULL, 'Cash', 'LEGACY-FTP-110', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-25 07:54:08'),
(33, 1, '2026-2027', 148, NULL, 33, NULL, 'payment', '2026-04-28', 2000.00, NULL, 'Cash', 'LEGACY-FTP-111', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-28 10:12:18'),
(34, 8, '2026-2027', 158, NULL, 34, NULL, 'payment', '2026-04-30', 1000.00, NULL, 'Cash', 'LEGACY-FTP-112', 'Legacy migrated payment', 73, NULL, 'migration', '2026-04-30 08:46:10'),
(35, 8, '2026-2027', 97, NULL, 35, NULL, 'payment', '2026-04-30', 1000.00, NULL, 'Cash', 'LEGACY-FTP-113', 'Legacy migrated payment', 73, NULL, 'migration', '2026-04-30 09:01:41'),
(36, 8, '2026-2027', 159, NULL, 36, NULL, 'payment', '2026-04-30', 1000.00, NULL, 'Cash', 'LEGACY-FTP-114', 'Legacy migrated payment', 73, NULL, 'migration', '2026-04-30 09:02:15'),
(37, 1, '2026-2027', 160, NULL, 37, NULL, 'payment', '2026-04-30', 500.00, NULL, 'Cash', 'LEGACY-FTP-115', 'Legacy migrated payment', 2, NULL, 'migration', '2026-04-30 10:22:25'),
(38, 1, '2026-2027', 283, NULL, 38, NULL, 'payment', '2026-05-02', 2500.00, NULL, 'Cash', 'LEGACY-FTP-116', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-02 05:14:07'),
(39, 1, '2026-2027', 124, NULL, 39, NULL, 'payment', '2026-05-04', 1000.00, NULL, 'Cash', 'LEGACY-FTP-117', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-04 04:41:48'),
(40, 1, '2026-2027', 301, NULL, 40, NULL, 'payment', '2026-05-04', 0.00, NULL, 'Cash', 'LEGACY-FTP-118', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-04 06:51:17'),
(41, 10, '2026-2027', 333, NULL, 41, NULL, 'payment', '2026-05-04', 1000.00, NULL, 'Cash', 'LEGACY-FTP-122', 'Legacy migrated payment', 144, NULL, 'migration', '2026-05-04 07:21:24'),
(42, 10, '2026-2027', 340, NULL, 42, NULL, 'payment', '2026-05-04', 1000.00, NULL, 'Cash', 'LEGACY-FTP-125', 'Legacy migrated payment', 144, NULL, 'migration', '2026-05-04 07:39:22'),
(43, 10, '2026-2027', 343, NULL, 43, NULL, 'payment', '2026-05-04', 1000.00, NULL, 'Cash', 'LEGACY-FTP-126', 'Legacy migrated payment', 144, NULL, 'migration', '2026-05-04 08:17:48'),
(44, 10, '2026-2027', 346, NULL, 44, NULL, 'payment', '2026-05-04', 1000.00, NULL, 'Cash', 'LEGACY-FTP-127', 'Legacy migrated payment', 144, NULL, 'migration', '2026-05-04 09:04:26'),
(45, 10, '2026-2027', 351, NULL, 45, NULL, 'payment', '2026-05-04', 1000.00, NULL, 'Cash', 'LEGACY-FTP-128', 'Legacy migrated payment', 144, NULL, 'migration', '2026-05-04 09:31:00'),
(46, 10, '2026-2027', 354, NULL, 46, NULL, 'payment', '2026-05-04', 1000.00, NULL, 'Cash', 'LEGACY-FTP-129', 'Legacy migrated payment', 144, NULL, 'migration', '2026-05-04 09:40:52'),
(47, 10, '2026-2027', 358, NULL, 47, NULL, 'payment', '2026-05-04', 1000.00, NULL, 'Cash', 'LEGACY-FTP-130', 'Legacy migrated payment', 144, NULL, 'migration', '2026-05-04 09:50:32'),
(48, 10, '2026-2027', 363, NULL, 48, NULL, 'payment', '2026-05-04', 1000.00, NULL, 'Cash', 'LEGACY-FTP-131', 'Legacy migrated payment', 144, NULL, 'migration', '2026-05-04 10:27:43'),
(49, 10, '2026-2027', 365, NULL, 49, NULL, 'payment', '2026-05-04', 1000.00, NULL, 'Cash', 'LEGACY-FTP-132', 'Legacy migrated payment', 144, NULL, 'migration', '2026-05-04 10:35:59'),
(50, 10, '2026-2027', 367, NULL, 50, NULL, 'payment', '2026-05-04', 1000.00, NULL, 'Cash', 'LEGACY-FTP-133', 'Legacy migrated payment', 144, NULL, 'migration', '2026-05-04 10:49:21'),
(51, 10, '2026-2027', 374, NULL, 51, NULL, 'payment', '2026-05-06', 1000.00, NULL, 'Cash', 'LEGACY-FTP-134', 'Legacy migrated payment', 144, NULL, 'migration', '2026-05-06 05:53:16'),
(52, 1, '2026-2027', 380, NULL, 52, NULL, 'payment', '2026-05-06', 2500.00, NULL, 'Cash', 'LEGACY-FTP-135', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-06 09:48:39'),
(53, 1, '2026-2027', 381, NULL, 53, NULL, 'payment', '2026-05-06', 3000.00, NULL, 'Cash', 'LEGACY-FTP-136', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-06 10:07:14'),
(54, 1, '2026-2027', 382, NULL, 54, NULL, 'payment', '2026-05-06', 2500.00, NULL, 'Cash', 'LEGACY-FTP-137', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-06 10:25:32'),
(55, 1, '2026-2027', 383, NULL, 55, NULL, 'payment', '2026-05-06', 2500.00, NULL, 'Cash', 'LEGACY-FTP-138', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-06 10:35:16'),
(56, 1, '2026-2027', 384, NULL, 56, NULL, 'payment', '2026-05-06', 2000.00, NULL, 'Cash', 'LEGACY-FTP-139', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-06 10:47:32'),
(57, 1, '2026-2027', 311, NULL, 57, NULL, 'payment', '2026-05-07', 2500.00, NULL, 'Cash', 'LEGACY-FTP-140', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-07 06:51:33'),
(58, 1, '2026-2027', 319, NULL, 58, NULL, 'payment', '2026-05-07', 2500.00, NULL, 'Cash', 'LEGACY-FTP-141', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-07 06:53:06'),
(59, 1, '2026-2027', 426, NULL, 59, NULL, 'payment', '2026-05-07', 1000.00, NULL, 'Cash', 'LEGACY-FTP-142', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-07 09:52:51'),
(60, 1, '2026-2027', 465, NULL, 60, NULL, 'payment', '2026-05-11', 2500.00, NULL, 'Cash', 'LEGACY-FTP-143', 'Legacy migrated payment', 2, NULL, 'migration', '2026-05-11 11:59:12'),
(61, 5, '2026-2027', 455, NULL, 61, NULL, 'payment', '2026-05-13', 1500.00, NULL, 'Cash', 'LEGACY-FTP-144', 'Legacy migrated payment', 46, NULL, 'migration', '2026-05-13 11:14:46'),
(62, 5, '2026-2027', 495, NULL, 62, NULL, 'payment', '2026-05-14', 3000.00, NULL, 'UPI', 'LEGACY-FTP-145', 'Legacy migrated payment', 46, NULL, 'migration', '2026-05-14 08:37:25'),
(63, 5, '2026-2027', 476, NULL, 63, NULL, 'payment', '2026-05-07', 2000.00, NULL, 'Cash', 'LEGACY-FTP-146', 'Legacy migrated payment', 46, NULL, 'migration', '2026-05-14 08:40:24'),
(64, 1, '2026-2027', 519, NULL, 64, NULL, 'payment', '2026-05-17', 500.00, NULL, 'Cash', 'LEGACY-FTP-147', 'Fee: Regular Fees (category #1)', 1, NULL, 'migration', '2026-05-18 15:28:46');

-- --------------------------------------------------------

--
-- Table structure for table `financial_forecasts`
--

CREATE TABLE `financial_forecasts` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `forecast_month` varchar(20) DEFAULT NULL,
  `projected_income` decimal(15,2) DEFAULT NULL,
  `projected_expense` decimal(15,2) DEFAULT NULL,
  `confidence_score` decimal(5,2) DEFAULT NULL,
  `ai_recommendation` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `franchise_applications`
--

CREATE TABLE `franchise_applications` (
  `id` int(11) NOT NULL,
  `application_number` varchar(50) NOT NULL,
  `state` varchar(100) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `mandal` varchar(100) DEFAULT NULL,
  `area_locality` varchar(200) DEFAULT NULL,
  `institute_name` varchar(255) DEFAULT NULL,
  `institute_logo` varchar(255) DEFAULT NULL,
  `registration_type` varchar(50) DEFAULT NULL,
  `ownership_type` varchar(50) DEFAULT NULL,
  `establishment_date` date DEFAULT NULL,
  `business_phone` varchar(20) DEFAULT NULL,
  `business_email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `full_address` text DEFAULT NULL,
  `post_office` varchar(100) DEFAULT NULL,
  `police_station` varchar(100) DEFAULT NULL,
  `pin_code` varchar(10) DEFAULT NULL,
  `director_name` varchar(200) DEFAULT NULL,
  `director_phone` varchar(20) DEFAULT NULL,
  `director_email` varchar(100) DEFAULT NULL,
  `director_qualification` varchar(200) DEFAULT NULL,
  `director_experience` int(11) DEFAULT 0,
  `director_photo` varchar(500) DEFAULT NULL,
  `id_proof_file` varchar(500) DEFAULT NULL,
  `address_proof_file` varchar(500) DEFAULT NULL,
  `registration_certificate` varchar(500) DEFAULT NULL,
  `exterior_photo` varchar(500) DEFAULT NULL,
  `classroom_photo` varchar(500) DEFAULT NULL,
  `trainer_count` int(11) DEFAULT 0,
  `classroom_count` int(11) DEFAULT 0,
  `lab_count` int(11) DEFAULT 0,
  `sector_preferences` text DEFAULT NULL,
  `payment_order_id` varchar(100) DEFAULT NULL,
  `payment_amount` decimal(10,2) DEFAULT 10.00,
  `payment_status` varchar(50) DEFAULT 'pending',
  `declaration_accepted` tinyint(1) DEFAULT 0,
  `status` varchar(50) DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `rejection_reason` text DEFAULT NULL,
  `allow_govt_minority_batch` tinyint(1) NOT NULL DEFAULT 0,
  `allow_govt_sc_batch` tinyint(1) NOT NULL DEFAULT 0,
  `center_head_signature` varchar(255) DEFAULT NULL,
  `school_logo` varchar(255) DEFAULT NULL,
  `school_photo` varchar(255) DEFAULT NULL,
  `affiliation_board` varchar(100) DEFAULT NULL,
  `school_type` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `franchise_applications`
--

INSERT INTO `franchise_applications` (`id`, `application_number`, `state`, `district`, `mandal`, `area_locality`, `institute_name`, `institute_logo`, `registration_type`, `ownership_type`, `establishment_date`, `business_phone`, `business_email`, `password`, `full_address`, `post_office`, `police_station`, `pin_code`, `director_name`, `director_phone`, `director_email`, `director_qualification`, `director_experience`, `director_photo`, `id_proof_file`, `address_proof_file`, `registration_certificate`, `exterior_photo`, `classroom_photo`, `trainer_count`, `classroom_count`, `lab_count`, `sector_preferences`, `payment_order_id`, `payment_amount`, `payment_status`, `declaration_accepted`, `status`, `created_at`, `updated_at`, `rejection_reason`, `allow_govt_minority_batch`, `allow_govt_sc_batch`, `center_head_signature`, `school_logo`, `school_photo`, `affiliation_board`, `school_type`) VALUES
(1, 'NIPUN-26-0001', 'Telangana', 'Jagtial', 'Korutla', 'Korutla', 'Nipun India Skill Development And Training', NULL, 'company_act', 'rented', '2025-06-26', '7013452108', 'landeri.ravi@gmail.com', '$2y$10$5Nt217LPosqcTba3sICteu287CWeuoV/pkIlN.A7hnqSC2yOOxBEq', 'Near Siddi Vinayaka Temple, Opp. Prasad Selection\r\nNew bus Stand, Korutla -505326', 'Korutla', 'Korutla', '505326', 'Ravi Landeri', '7013452108', 'landeri.ravi@gmail.com', 'Graduation', 112, 'NIPUN-26-0001/files/director_photo_2026-03-02_12-27-36.jpg', 'NIPUN-26-0001/files/id_proof_file_2026-03-02_12-27-36.jpeg', 'NIPUN-26-0001/files/address_proof_file_2026-03-02_12-27-36.jpg', 'NIPUN-26-0001/files/registration_certificate_2026-03-02_12-27-36.pdf', 'NIPUN-26-0001/files/exterior_photo_2026-03-02_12-27-36.jpeg', 'NIPUN-26-0001/files/classroom_photo_2026-03-02_12-27-36.jpeg', 4, 4, 4, 'IT/ITES,Beauty & Wellness,Digital Marketing,Other', 'FR_20260302122736_2264', 2500.00, 'pending', 1, 'approved', '2026-03-02 06:57:36', '2026-05-04 13:38:50', NULL, 0, 0, 'storage/franchise/signatures/sig_1_1777552482.png', NULL, NULL, NULL, NULL),
(2, 'NIPUN-26-0002', 'Telangana', 'Jagtial', 'Jagtial', 'rajann sircilla', 'vamshi ', NULL, 'trust_act', 'rented', '1990-01-01', '8341239748', 'admifn@nipunindia.com', '$2y$10$BZ5h4UqGjg.57P3TvXFrkeQELuP.chiEOLvCQ1FJQzRqzwg6bWsl.', 'korutla', 'korutla', 'korutla', '505326', 'Ravi Landeri', '8341239744', 'landeri.ravi@gmail.com', 'degree', 5, 'NIPUN-26-0002/files/director_photo_2026-03-14_13-57-17.jpeg', 'NIPUN-26-0002/files/id_proof_file_2026-03-14_13-57-17.jpeg', NULL, 'NIPUN-26-0002/files/registration_certificate_2026-03-14_13-57-17.jpeg', 'NIPUN-26-0002/files/exterior_photo_2026-03-14_13-57-17.jpeg', 'NIPUN-26-0002/files/classroom_photo_2026-03-14_13-57-17.jpeg', 2, 2, 2, 'IT/ITES', 'FR_20260314135717_7448', 100.00, 'pending', 1, 'rejected', '2026-03-14 08:27:17', '2026-03-14 17:04:35', 'fake', 0, 0, NULL, NULL, NULL, NULL, NULL),
(3, 'NIPUN-26-0003', 'Telangana', 'Jagtial', 'Jagtial', 'korutla', 'nipun', NULL, 'trust_act', 'rented', '1990-10-10', '8341239755', 'nipunj@gmail.com', '$2y$10$nKLF8Ijr048Bj7aSo7uJE.nlmssOR6FBd/YSC0L7nEvtxPfCFBXa.', 'korutla', 'korutla', 'korutla', '505326', 'ravi', '8341239755', 'sasas@gmail.com', 'hd', 5, 'NIPUN-26-0003/files/director_photo_2026-03-14_14-07-20.jpeg', 'NIPUN-26-0003/files/id_proof_file_2026-03-14_14-07-20.jpeg', NULL, 'NIPUN-26-0003/files/registration_certificate_2026-03-14_14-07-20.jpeg', 'NIPUN-26-0003/files/exterior_photo_2026-03-14_14-07-20.jpeg', 'NIPUN-26-0003/files/classroom_photo_2026-03-14_14-07-20.jpeg', 1, 1, 1, 'IT/ITES,Beauty & Wellness,Healthcare,Retail,Digital Marketing,Other', 'FR_20260314140720_5537', 100.00, 'pending', 1, 'rejected', '2026-03-14 08:37:20', '2026-03-22 09:59:25', 'DEMO', 0, 0, NULL, NULL, NULL, NULL, NULL),
(4, 'NIPUN-26-0004', 'Telangana', 'Rajanna Sircilla', 'Sircilla', 'RAJANNA SIRCILLA', 'SADGUN TECHNOLOGIES', NULL, 'proprietorship', 'owned', '2019-01-11', '09849586778', 'sadguntechno@gmail.com', '$2y$10$z1cv2rByOD5UWf4KJ6jZOehZmj0Gpi8RYvlbuPKKGFis0FWCA2TDm', '5-6-7/1, Vemulawada-Karimnagar Rd, Padma Nagar, Shanti Nagar, Sircilla, Telangana 505301', 'SIRCILLA', 'SIRCILLA', '505301', 'MADDIRALA SURYAVAMSHI', '09849586778', 'SURYAVAMSHI.M6@GMAIL.COM', 'PG', 7, 'NIPUN-26-0004/files/director_photo_2026-03-14_14-21-37.jpg', 'NIPUN-26-0004/files/id_proof_file_2026-03-14_14-21-37.jpg', NULL, 'NIPUN-26-0004/files/registration_certificate_2026-03-14_14-21-37.pdf', 'NIPUN-26-0004/files/exterior_photo_2026-03-14_14-21-37.jpg', 'NIPUN-26-0004/files/classroom_photo_2026-03-14_14-21-37.jpg', 5, 5, 3, 'IT/ITES,Beauty & Wellness,Healthcare,Retail,Digital Marketing,Other', 'FR_20260314142137_2899', 100.00, 'completed', 1, 'approved', '2026-03-14 08:51:37', '2026-03-14 08:53:15', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL),
(5, 'NIPUN-26-0005', 'Telangana', 'Nirmal', 'Khanapur', 'Khanapur', 'Nipun India Skill Development And Training', NULL, 'company_act', 'rented', '2025-02-26', '7013452108', 'sunskills.pmkk@gmail.com', '$2y$10$gJ61yo2MWe6XG0a0PY1bf.ofLU/FFZk3OWXP1O7TcSh4.PO/bZQuG', 'Above Airtel office, Beside Bus Stand \r\nKhanapur, Nirmal- 504203', 'Khanapur', 'Khanapur', '504203', 'Ravi Kumar', '7013452108', 'sunskills.pmkk@gmail.com', 'Post Graduate', 15, 'NIPUN-26-0005/files/director_photo_2026-03-19_21-39-24.png', 'NIPUN-26-0005/files/id_proof_file_2026-03-19_21-39-24.png', NULL, 'NIPUN-26-0005/files/registration_certificate_2026-03-19_21-39-24.png', 'NIPUN-26-0005/files/exterior_photo_2026-03-19_21-39-24.png', 'NIPUN-26-0005/files/classroom_photo_2026-03-19_21-39-24.png', 3, 3, 3, 'IT/ITES,Beauty & Wellness,Healthcare,Retail,Digital Marketing,Other', 'FR_20260319213924_2427', 100.00, 'pending', 1, 'approved', '2026-03-19 16:09:24', '2026-04-25 07:12:51', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL),
(6, 'NIPUN-26-0006', 'Telangana', 'Mancherial', 'Luxettipet', 'Near TGSRTC Bus stand, Luxettipet, Mancherial', 'M. COMPUTER SOLUTIONS', NULL, 'proprietorship', 'owned', '2022-11-14', '6301004759', 'm.cslxpt@gmail.com', '$2y$10$J.Phvhi0dNCs5IHqfqoq6e7XuZqWS2ZaUms/K7h4SiQpNVm1CCjLm', 'Near TGSRTC Bus Stand, Firdose Masjid Road, Luxettipet, Mancherial', 'Luxettipet', 'Luxettipet', '504215', 'MUHAMMAD MAZHAR HUSSAIAN', '9441602179', 'hussain.mazhar1@gmail.com', 'MA', 20, 'NIPUN-26-0006/files/director_photo_2026-03-20_10-44-44.JPG', 'NIPUN-26-0006/files/id_proof_file_2026-03-20_10-44-44.jpg', NULL, 'NIPUN-26-0006/files/registration_certificate_2026-03-20_10-44-44.pdf', 'NIPUN-26-0006/files/exterior_photo_2026-03-20_10-44-44.jpeg', 'NIPUN-26-0006/files/classroom_photo_2026-03-20_10-44-44.jpeg', 1, 1, 1, 'IT/ITES,Digital Marketing', 'FR_20260320104444_1514', 100.00, 'completed', 1, 'approved', '2026-03-20 05:14:44', '2026-05-02 16:42:23', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL),
(7, 'NIPUN-26-0007', 'Telangana', 'Peddapalli', 'Peddapalli', 'GODAVARIKHANI', 'OASIS MULTIMEDIA COMPUTER EDUCATION', NULL, 'society_act', 'owned', '2013-12-10', '09848118587', 'kamalads.g@gmail.com', '$2y$10$ZVahZ6KT/UHIItvoISGD3O/MutFL27P.xUIqj5uWZ0IUlhEvYUc/W', '16-2-281/a/4/a LB Nagar, Godavarikhani,\r\nDist. Peddapalli, Telangana', 'GODAVARIKHANI', 'I Town Police State', '505209', 'SWAPNA', '09848118587', 'kamalads.g@gmail.com', 'B.A', 10, 'NIPUN-26-0007/files/director_photo_2026-03-23_15-04-25.jpg', 'NIPUN-26-0007/files/id_proof_file_2026-03-23_15-04-25.jpg', NULL, 'NIPUN-26-0007/files/registration_certificate_2026-03-23_15-04-25.pdf', 'NIPUN-26-0007/files/exterior_photo_2026-03-23_15-04-25.jfif', 'NIPUN-26-0007/files/classroom_photo_2026-03-23_15-04-25.jfif', 4, 2, 2, 'IT/ITES,Beauty & Wellness,Digital Marketing,Other', 'FR_20260323150425_8739', 100.00, 'completed', 1, 'approved', '2026-03-23 09:34:25', '2026-03-23 09:56:00', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL),
(8, 'NIPUN-26-0008', 'Telangana', 'Rajanna Sircilla', 'Sircilla', 'RAJANNA SIRCILLA', 'HIMASHAILA TECHNOLOGIES', NULL, 'proprietorship', 'owned', '2019-01-11', '9849586778', 'himashailatech@gmail.com', '$2y$10$Thl/CKx5UrXxCOljGyCtFeyN8ttqK4EMDrdEGgjPVL2.NXeCSuBhK', '12-5-138/1,1st&2nd Floor,More Super Market,Opp:LICOffice,Gopal Nagar,Sircilla', 'SIRCILLA', 'SIRCILLA', '505301', 'MADDIRALA SURYAVAMSHI', '9849586678', 'suryavamshi.m6@gmail.com', 'PG', 7, 'NIPUN-26-0008/files/director_photo_2026-03-27_20-42-42.jpg', 'NIPUN-26-0008/files/id_proof_file_2026-03-27_20-42-42.jpeg', NULL, 'NIPUN-26-0008/files/registration_certificate_2026-03-27_20-42-42.pdf', 'NIPUN-26-0008/files/exterior_photo_2026-03-27_20-42-42.jpeg', 'NIPUN-26-0008/files/classroom_photo_2026-03-27_20-42-42.jpeg', 9, 14, 5, 'IT/ITES,Beauty & Wellness,Healthcare,Retail,Digital Marketing,Other', 'FR_20260327204242_8889', 100.00, 'completed', 1, 'approved', '2026-03-27 15:12:42', '2026-03-27 15:46:47', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL),
(9, 'NIPUN-26-0009', 'Telangana', 'Nirmal', 'Khanapur', 'khanapur', 'Lice Internet and Computer Education', NULL, 'society_act', 'rented', '2010-03-08', '7093652677', 'liceinternet@gmail.com', '$2y$10$cuxoKopiCXBtr1WviFQ3seZI8goAVcjEBLDUhkQDhn3dP.HaMqVwC', 'Near telengana statue, \r\nkhanapur ,', 'khanapur', 'khanapur', '504203', 'Dathurka laxman', '8500023363', 'liceinternet@gmail.com', '', 0, 'NIPUN-26-0009/files/director_photo_2026-04-08_13-53-31.JPG', 'NIPUN-26-0009/files/id_proof_file_2026-04-08_13-53-31.JPG', NULL, 'NIPUN-26-0009/files/registration_certificate_2026-04-08_13-53-31.JPG', 'NIPUN-26-0009/files/exterior_photo_2026-04-08_13-53-31.JPG', 'NIPUN-26-0009/files/classroom_photo_2026-04-08_13-53-31.jpeg', 2, 2, 2, 'IT/ITES', 'FR_20260408135331_3702', 100.00, 'pending', 1, 'approved', '2026-04-08 08:23:31', '2026-04-22 16:25:42', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL),
(10, 'NIPUN-26-0010', 'Telangana', 'Peddapalli', 'Peddapalli', '1-3-47, Above Sub Registrar Office, Shanthinagar,', 'BRIGHTEN SKILLS IT EDUCATIONAL SOCIETY', NULL, 'society_act', 'rented', '2024-09-28', '8297209437', 'brightenskills@gmail.com', '$2y$10$LPhMaZESoCUa8C2z43cdxuC8gJfOa/MsdbauNWdHVT76WQV.pFYla', '1-3-47, Above Sub Registrar Office, Shanthinagar, \r\nPeddapalli - 505172', 'Peddapalli', 'Peddapalli', '505172', 'Pallikonda Naresh', '8297209437', 'brightenskills@gmail.com', 'B.Tech', 10, 'NIPUN-26-0010/files/director_photo_2026-04-25_15-58-56.jpg', 'NIPUN-26-0010/files/id_proof_file_2026-04-25_15-58-56.jpeg', NULL, 'NIPUN-26-0010/files/registration_certificate_2026-04-25_15-58-56.jpeg', 'NIPUN-26-0010/files/exterior_photo_2026-04-25_15-58-56.jpeg', 'NIPUN-26-0010/files/classroom_photo_2026-04-25_15-58-56.jpeg', 5, 3, 3, 'IT/ITES,Retail,Digital Marketing,Other', 'FR_20260425155856_8161', 100.00, 'pending', 1, 'approved', '2026-04-25 10:28:56', '2026-04-26 11:34:44', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL),
(11, 'NIPUN-26-0011', 'Telangana', 'Mancherial', 'Mancherial', 'MANCHERIAL', 'AH VOCATIONAL AND TECHNICAL EDUCATION', NULL, 'Other', 'owned', '2016-01-01', '7569537291', 'ahvocandtechedu@gmail.com', '$2y$10$Ixvwzj.OY7bMrPcl0ePd7e3tqpXr.QC1OE5lJaFeRpfAotjtj2jiW', '23-65/6, AH Beauty Salon, 100 FT Road, Bhagath Singh Nagar', 'MANCHERIAL', 'MANCHERIAL', '504208', 'CHAPIDI ANUSHA', '9676958097', 'anushachapidi@gmail.com', 'B.TECH', 10, 'NIPUN-26-0011/files/director_photo_2026-04-28_23-01-06.jpg', 'NIPUN-26-0011/files/id_proof_file_2026-04-28_23-01-06.jpg', NULL, 'NIPUN-26-0011/files/registration_certificate_2026-04-28_23-01-06.pdf', 'NIPUN-26-0011/files/exterior_photo_2026-04-28_23-01-06.JPG', 'NIPUN-26-0011/files/classroom_photo_2026-04-28_23-01-06.JPG', 6, 2, 1, 'IT/ITES,Beauty & Wellness,Other', 'FR_20260428230106_3933', 100.00, 'completed', 1, 'approved', '2026-04-28 17:31:06', '2026-04-29 11:41:21', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL),
(12, 'NIPUN-26-0012', 'Telangana', 'Hyderabad', 'Ameerpet', 'Hyderabad', 'VR Technologies', NULL, 'society_act', 'rented', '2024-10-10', '9491700810', 'ttc001@gmail.com', '$2y$10$3UN02xPE.WDIZwB9pnWjv.op2OH3RYB1ZQmY//RphdhZSIb3iXsS.', 'Ameerpeta', 'Ameerpeta', 'Ameerpeta', '500 001', 'Venkat', '09491700810', 'ttc001@rediffmail.com', 'PG', 12, 'NIPUN-26-0012/files/director_photo_2026-05-05_21-22-27.jpg', 'NIPUN-26-0012/files/id_proof_file_2026-05-05_21-22-27.jpg', NULL, 'NIPUN-26-0012/files/registration_certificate_2026-05-05_21-22-27.jpg', 'NIPUN-26-0012/files/exterior_photo_2026-05-05_21-22-27.jpg', 'NIPUN-26-0012/files/classroom_photo_2026-05-05_21-22-27.jpg', 1, 2, 2, '', 'FR_20260505212227_8741', 100.00, 'completed', 1, 'approved', '2026-05-05 15:52:27', '2026-05-05 16:28:41', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL),
(13, 'NIPUN-26-0013', 'Telangana', 'Rajanna Sircilla', 'Sircilla', 'Rajannasircilla', 'Sri Sathya Sai Seva Organisations, Rajanna sircilla ', NULL, 'trust_act', 'owned', '2025-06-01', '8008496456', 'dycrsla@gmail.com', '$2y$10$USfTh9WqeVPW4C9cEz5MU.XUHNx8mkRqWAY9qcls.A7R2SYtxn9Nu', 'Sri Sathya Sai Seva Samithi, Near Old busstand, Opp. lane of old petrol pump', 'pedda bazar, sricilla', 'Sircilla', '505301', 'Balaraju G', '8008496456', 'dycrsla@gmail.com', '', 0, 'NIPUN-26-0013/files/director_photo_2026-05-05_21-27-59.jpg', 'NIPUN-26-0013/files/id_proof_file_2026-05-05_21-27-59.jpeg', NULL, 'NIPUN-26-0013/files/registration_certificate_2026-05-05_21-27-59.jpeg', 'NIPUN-26-0013/files/exterior_photo_2026-05-05_21-27-59.jpeg', 'NIPUN-26-0013/files/classroom_photo_2026-05-05_21-27-59.jpeg', 2, 1, 1, 'Other', 'FR_20260505212759_9816', 100.00, 'completed', 1, 'approved', '2026-05-05 15:57:59', '2026-05-05 16:29:11', NULL, 0, 0, 'storage/franchise/signatures/sig_13_1777998306.png', NULL, NULL, NULL, NULL),
(14, 'SCH-26-0001', 'TELANGANA', 'Jagtial', NULL, NULL, 'Nipun High School', NULL, NULL, NULL, '0000-00-00', '8341239744', 'LANDERI.RAVI@GMAIL.COM', '$2y$10$ey8FrvAJLxfyNmMVYsVSEOpk5Fb6xoYdIm9Qw9bH3GlmJdfXkGbNi', '1-2-483\r\nPrakasham Road\r\nKorutla', NULL, NULL, '505326', 'Ravi Kumar', '7013452108', NULL, NULL, 0, 'uploads/SCH-26-0001/director_photo_1778928681.jpg', NULL, NULL, NULL, NULL, NULL, 0, 0, 0, NULL, 'ORD-9EED1BD5', 5000.00, 'pending', 0, 'draft', '2026-05-16 10:51:22', '2026-05-16 10:51:22', NULL, 0, 0, NULL, 'uploads/SCH-26-0001/school_logo_1778928681.jpg', 'uploads/SCH-26-0001/school_photo_1778928681.jpg', 'State Board', 'Co-ed'),
(15, 'SCH-26-0002', 'TELANGANA', 'Jagtial', NULL, NULL, 'Nipun High School', NULL, NULL, NULL, '0000-00-00', '8341239744', 'LANDERI.RAVI@GMAIL.COM', '$2y$10$WkDuT1SvgRYl2lDIG8Vo0.x7RE1GxRuJbaPlF1XTM8.2RpzMbrwy2', '1-2-483\r\nPrakasham Road\r\nKorutla', NULL, NULL, '505326', 'Ravi Kumar', '7013452108', NULL, NULL, 0, 'uploads/uploads/director_photo_1778929069.jpg', NULL, NULL, NULL, NULL, NULL, 0, 0, 0, NULL, 'ORD-F3848AFA', 5000.00, 'pending', 0, 'draft', '2026-05-16 10:57:49', '2026-05-16 10:57:49', NULL, 0, 0, NULL, 'uploads/uploads/school_logo_1778929069.jpg', 'uploads/uploads/school_photo_1778929069.jpg', 'State Board', 'Co-ed'),
(16, 'SCH-26-0003', 'TELANGANA', 'Jagtial', NULL, NULL, 'Nipun Schools', NULL, NULL, NULL, '0000-00-00', '8341239744', 'LANDERI.RAVI1@GMAIL.COM', '$2y$10$tYyygmJJ6K2RHdJVfFfkluW6d.j78zAYVEDvUjOswOgOMBTbzuHYi', '1-2-483\r\nPrakasham Road\r\nJorutla', NULL, NULL, '505326', 'Ravi Kumar', '7013452108', NULL, NULL, 0, 'uploads/uploads/director_photo_1778929163.jpg', NULL, NULL, NULL, NULL, NULL, 0, 0, 0, NULL, 'ORD-C1C9869D', 5000.00, 'pending', 0, 'draft', '2026-05-16 10:59:23', '2026-05-16 10:59:23', NULL, 0, 0, NULL, 'uploads/uploads/school_logo_1778929163.jpg', 'uploads/uploads/school_photo_1778929163.jpg', 'State Board', 'Co-ed'),
(17, 'SCH-26-0004', 'TELANGANA', 'Jagtial', 'CBSE', 'Co-ed', 'Nipun Schools', NULL, NULL, NULL, '0000-00-00', '8341239744', 'LANDERI.RAVI@GMAIL.COM', '$2y$10$Cf6jtY9lpnaUKKKdB2bOR.zCwdgcY2FGMW7tikOttUr1kdXtHQIdu', '1-2-483\r\nPrakasham Road\r\nKorutla', NULL, NULL, '505326', 'Ravi Kumar', '7013452108', NULL, NULL, 0, 'uploads/uploads/director_photo_1778930912.jpeg', NULL, NULL, NULL, 'uploads/uploads/school_photo_1778930912.jpg', 'uploads/uploads/school_logo_1778930912.jpg', 0, 0, 0, NULL, 'ORD-15AA9ED1', 5000.00, 'pending', 0, 'approved', '2026-05-16 11:28:32', '2026-05-20 08:49:14', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL),
(18, 'SCH-26-0005', 'TELANGANA', 'Jagtial', 'State Board', 'Co-ed', 'Nipun Schools', NULL, NULL, NULL, '0000-00-00', '8341239744', 'LANDERI.RAVI2@GMAIL.COM', '$2y$10$n./X0SZq6fyq0cLZT1w6Xe12vQJUuPgf9DpelxHAhf3460hW6cAK.', '1-2-483\r\nPrakasham Road\r\nKorutla', NULL, NULL, '505326', 'Ravi Kumar', '7013452108', NULL, NULL, 0, 'uploads/uploads/director_photo_1778930989.jpg', NULL, NULL, NULL, 'uploads/uploads/school_photo_1778930989.jpg', 'uploads/uploads/school_logo_1778930989.jpg', 0, 0, 0, NULL, 'ORD-605177F7', 5000.00, 'pending', 0, 'approved', '2026-05-16 11:29:49', '2026-05-20 08:49:11', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL),
(19, 'NIPUN-26-0014', 'Telangana', 'Jagtial', 'Korutla', 'Prakasham road', 'Nipun India School', 'NIPUN-26-0014/files/institute_logo_2026-05-19_172837.webp', 'private_school', 'owned', '2025-01-01', '7013452108', 'windows.raikal@gmail.com', '$2y$10$w0BKtB6j4u0BE60cGUWWoeYRhTqHbY74UaIC/nlIFokGo.1ns14EW', 'Near siddi vinayaka temple\r\nBeside bus stand\r\nKorutla', '', '', '505326', 'Anwitha', '', '', '', 0, NULL, NULL, NULL, NULL, 'NIPUN-26-0014/files/exterior_photo_2026-05-19_172837.jpeg', NULL, 0, 0, 0, 'school', 'FR_20260519172837_2681', 100.00, 'completed', 1, 'approved', '2026-05-19 11:58:37', '2026-05-19 11:59:10', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `franchise_application_logs`
--

CREATE TABLE `franchise_application_logs` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `remarks` text DEFAULT NULL,
  `performed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `franchise_application_logs`
--

INSERT INTO `franchise_application_logs` (`id`, `application_id`, `action`, `remarks`, `performed_by`, `created_at`) VALUES
(1, 1, 'approved', NULL, 1, '2026-03-02 07:00:13'),
(2, 4, 'approved', NULL, 1, '2026-03-14 08:53:15'),
(3, 2, 'rejected', 'fake', 1, '2026-03-14 17:04:35'),
(4, 3, 'rejected', 'fake', 1, '2026-03-14 17:04:44'),
(5, 5, 'approved', NULL, 1, '2026-03-19 16:12:55'),
(6, 6, 'approved', NULL, 1, '2026-03-20 05:17:15'),
(7, 1, 'updated', NULL, 1, '2026-03-21 11:40:16'),
(8, 1, 'updated', NULL, 1, '2026-03-21 14:29:36'),
(9, 3, 'rejected_from_approved', 'DEMO', 1, '2026-03-22 09:59:25'),
(10, 7, 'approved', NULL, 1, '2026-03-23 09:56:00'),
(11, 8, 'approved', NULL, 1, '2026-03-27 15:46:47'),
(12, 5, 'updated', NULL, 1, '2026-04-06 10:40:41'),
(13, 9, 'approved', NULL, 1, '2026-04-08 08:29:15'),
(14, 9, 'updated', NULL, 1, '2026-04-09 10:21:24'),
(15, 9, 'updated', NULL, 1, '2026-04-22 16:25:42'),
(16, 5, 'updated', NULL, 1, '2026-04-25 07:12:51'),
(17, 10, 'approved', NULL, 1, '2026-04-25 13:38:39'),
(18, 10, 'updated', NULL, 1, '2026-04-26 11:34:22'),
(19, 10, 'updated', NULL, 1, '2026-04-26 11:34:44'),
(20, 11, 'approved', NULL, 1, '2026-04-29 11:41:21'),
(21, 1, 'updated', NULL, 1, '2026-04-30 07:21:36'),
(22, 12, 'approved', NULL, 1, '2026-05-05 16:28:41'),
(23, 13, 'approved', NULL, 1, '2026-05-05 16:28:46'),
(24, 18, 'approved', NULL, 1, '2026-05-20 08:49:11'),
(25, 17, 'approved', NULL, 1, '2026-05-20 08:49:14');

-- --------------------------------------------------------

--
-- Table structure for table `franchise_course_prices`
--

CREATE TABLE `franchise_course_prices` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `tuition_fee` decimal(12,2) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `franchise_course_prices`
--

INSERT INTO `franchise_course_prices` (`id`, `franchise_id`, `course_id`, `tuition_fee`, `notes`, `created_at`, `updated_at`) VALUES
(2, 1, 26, 20000.00, NULL, '2026-05-19 04:49:20', '2026-05-19 04:49:20');

-- --------------------------------------------------------

--
-- Table structure for table `franchise_enquiries`
--

CREATE TABLE `franchise_enquiries` (
  `id` int(11) NOT NULL,
  `business_name` varchar(255) NOT NULL,
  `contact_person` varchar(255) NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text NOT NULL,
  `state` varchar(100) NOT NULL,
  `district` varchar(100) DEFAULT NULL,
  `zip` varchar(10) DEFAULT NULL,
  `language` varchar(50) NOT NULL,
  `message` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `franchise_enquiries`
--

INSERT INTO `franchise_enquiries` (`id`, `business_name`, `contact_person`, `mobile`, `email`, `address`, `state`, `district`, `zip`, `language`, `message`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 'Sun skills trainings', 'Anwitha', '9154064822', 'LANDERI.RAVI@GMAIL.com', 'Near siddi vinayakabtemple\r\nBeside bus stand', 'Telangana', 'Jagtial', '505326', 'TELUGU', 'na', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '2026-05-19 10:52:57');

-- --------------------------------------------------------

--
-- Table structure for table `franchise_erp_settings`
--

CREATE TABLE `franchise_erp_settings` (
  `franchise_id` int(11) NOT NULL,
  `institution_type` enum('school','college','integrated') NOT NULL DEFAULT 'school',
  `board_affiliation` varchar(80) DEFAULT NULL,
  `university_affiliation` varchar(120) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `franchise_erp_settings`
--

INSERT INTO `franchise_erp_settings` (`franchise_id`, `institution_type`, `board_affiliation`, `university_affiliation`, `updated_by`, `updated_at`) VALUES
(1, 'school', 'CBCE', NULL, 1, '2026-05-19 07:59:24');

-- --------------------------------------------------------

--
-- Table structure for table `franchise_growth_simulations`
--

CREATE TABLE `franchise_growth_simulations` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `location_name` varchar(100) DEFAULT NULL,
  `potential_revenue` decimal(15,2) DEFAULT NULL,
  `competition_index` decimal(5,2) DEFAULT NULL,
  `growth_probability` decimal(5,2) DEFAULT NULL,
  `ai_rationale` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `franchise_payments`
--

CREATE TABLE `franchise_payments` (
  `id` int(11) NOT NULL,
  `order_id` varchar(100) NOT NULL,
  `application_number` varchar(50) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `payment_mode` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(200) DEFAULT NULL,
  `payment_time` datetime DEFAULT NULL,
  `payment_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payment_data`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `franchise_payments`
--

INSERT INTO `franchise_payments` (`id`, `order_id`, `application_number`, `amount`, `status`, `payment_mode`, `transaction_id`, `payment_time`, `payment_data`, `created_at`, `updated_at`) VALUES
(1, 'FR_20260302122736_2264', 'NIPUN-26-0001', 2500.00, 'PAID', 'ONLINE', '5448341919', '2026-03-02 12:28:00', '{\"cf_order_id\":5448341919,\"created_at\":\"2026-03-02T12:27:37+05:30\",\"customer_details\":{\"customer_id\":\"CUST_1772434656\",\"customer_name\":\"Ravi Landeri\",\"customer_email\":\"landeri.ravi@gmail.com\",\"customer_phone\":\"7013452108\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":2500,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-04-01T12:27:37+05:30\",\"order_id\":\"FR_20260302122736_2264\",\"order_meta\":{\"return_url\":\"https://nipunindia.com/pages/payment-return.php\",\"notify_url\":\"https://nipunindia.com/pages/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Franchise Registration Fee - NIPUN-26-0001\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"uG6SCllwudBi3IThOuqM\",\"payment_link\":\"https://api.cashfree.com/pg/view/sessions/checkout/web/uG6SCllwudBi3IThOuqM\",\"payments\":{\"url\":\"https://api.cashfree.com/pg/orders/FR_20260302122736_2264/payments\"},\"refunds\":{\"url\":\"https://api.cashfree.com/pg/orders/FR_20260302122736_2264/refunds\"},\"settlements\":{\"url\":\"https://api.cashfree.com/pg/orders/FR_20260302122736_2264/settlements\"},\"admin_note\":\"own center\",\"admin_last_update\":\"2026-03-02T14:51:50+05:30\",\"admin_user_id\":1}', '2026-03-02 06:58:23', '2026-03-02 09:21:50'),
(2, 'FR_20260314142137_2899', 'NIPUN-26-0004', 100.00, 'PAID', 'ONLINE', '5526891005', '2026-03-14 14:22:00', '{\"cf_order_id\":5526891005,\"created_at\":\"2026-03-14T14:21:38+05:30\",\"customer_details\":{\"customer_id\":\"CUST_1773478297\",\"customer_name\":\"MADDIRALA SURYAVAMSHI\",\"customer_email\":\"SURYAVAMSHI.M6@GMAIL.COM\",\"customer_phone\":\"09849586778\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":100,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-04-13T14:21:38+05:30\",\"order_id\":\"FR_20260314142137_2899\",\"order_meta\":{\"return_url\":\"https://nipunindia.com/pages/payment-return.php\",\"notify_url\":\"https://nipunindia.com/pages/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Franchise Registration Fee - NIPUN-26-0004\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":[],\"order_token\":\"GvgY5NaxCAnf1WUXq7DM\",\"payment_link\":\"https://api.cashfree.com/pg/view/sessions/checkout/web/GvgY5NaxCAnf1WUXq7DM\",\"payments\":{\"url\":\"https://api.cashfree.com/pg/orders/FR_20260314142137_2899/payments\"},\"refunds\":{\"url\":\"https://api.cashfree.com/pg/orders/FR_20260314142137_2899/refunds\"},\"settlements\":{\"url\":\"https://api.cashfree.com/pg/orders/FR_20260314142137_2899/settlements\"},\"admin_note\":\"Vamshi\",\"admin_last_update\":\"2026-03-14T15:41:29+05:30\",\"admin_user_id\":1}', '2026-03-14 08:52:14', '2026-03-14 10:11:29'),
(3, 'FR_20260319213924_2427', 'NIPUN-26-0005', 100.00, 'PAID', 'ONLINE', '5560756340', '2026-03-19 21:40:00', '{\"cf_order_id\":5560756340,\"created_at\":\"2026-03-19T21:39:25+05:30\",\"customer_details\":{\"customer_id\":\"CUST_1773936564\",\"customer_name\":\"Ravi Kumar\",\"customer_email\":\"sunskills.pmkk@gmail.com\",\"customer_phone\":\"7013452108\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":100,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-04-18T21:39:25+05:30\",\"order_id\":\"FR_20260319213924_2427\",\"order_meta\":{\"return_url\":\"https://nipunindia.com/pages/payment-return.php\",\"notify_url\":\"https://nipunindia.com/pages/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Franchise Registration Fee - NIPUN-26-0005\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":[],\"order_token\":\"qNVFf5IM2X96V4foorhx\",\"payment_link\":\"https://api.cashfree.com/pg/view/sessions/checkout/web/qNVFf5IM2X96V4foorhx\",\"payments\":{\"url\":\"https://api.cashfree.com/pg/orders/FR_20260319213924_2427/payments\"},\"refunds\":{\"url\":\"https://api.cashfree.com/pg/orders/FR_20260319213924_2427/refunds\"},\"settlements\":{\"url\":\"https://api.cashfree.com/pg/orders/FR_20260319213924_2427/settlements\"},\"admin_note\":\"Khanapur\",\"admin_last_update\":\"2026-03-19T21:43:40+05:30\",\"admin_user_id\":1}', '2026-03-19 16:10:55', '2026-03-19 16:13:40'),
(4, 'FR_20260320104444_1514', 'NIPUN-26-0006', 100.00, 'PAID', 'ONLINE', '5563790582', '2026-03-20 10:45:37', '{\"cf_order_id\":5563790582,\"created_at\":\"2026-03-20T10:44:45+05:30\",\"customer_details\":{\"customer_id\":\"CUST_1773983684\",\"customer_name\":\"MUHAMMAD MAZHAR HUSSAIAN\",\"customer_email\":\"hussain.mazhar1@gmail.com\",\"customer_phone\":\"9441602179\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":100,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-04-19T10:44:45+05:30\",\"order_id\":\"FR_20260320104444_1514\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Franchise Registration Fee - NIPUN-26-0006\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":[],\"order_token\":\"D6VivAGXnUjDDk8GOm7c\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/D6VivAGXnUjDDk8GOm7c\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260320104444_1514\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260320104444_1514\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260320104444_1514\\/settlements\"}}', '2026-03-20 05:15:37', '2026-03-20 05:15:37'),
(5, 'FR_20260323150425_8739', 'NIPUN-26-0007', 100.00, 'PAID', 'ONLINE', '5583904766', '2026-03-23 15:05:32', '{\"cf_order_id\":5583904766,\"created_at\":\"2026-03-23T15:04:26+05:30\",\"customer_details\":{\"customer_id\":\"CUST_1774258466\",\"customer_name\":\"SWAPNA\",\"customer_email\":\"kamalads.g@gmail.com\",\"customer_phone\":\"09848118587\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":100,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-04-22T15:04:26+05:30\",\"order_id\":\"FR_20260323150425_8739\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Franchise Registration Fee - NIPUN-26-0007\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"40xk88ESqKEQaiE8UgsC\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/40xk88ESqKEQaiE8UgsC\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260323150425_8739\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260323150425_8739\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260323150425_8739\\/settlements\"}}', '2026-03-23 09:35:32', '2026-03-23 09:35:32'),
(6, 'FR_20260327204242_8889', 'NIPUN-26-0008', 100.00, 'PAID', 'ONLINE', '5611151719', '2026-03-27 20:43:09', '{\"cf_order_id\":5611151719,\"created_at\":\"2026-03-27T20:42:43+05:30\",\"customer_details\":{\"customer_id\":\"CUST_1774624362\",\"customer_name\":\"MADDIRALA SURYAVAMSHI\",\"customer_email\":\"suryavamshi.m6@gmail.com\",\"customer_phone\":\"9849586678\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":100,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-04-26T20:42:43+05:30\",\"order_id\":\"FR_20260327204242_8889\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Franchise Registration Fee - NIPUN-26-0008\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"1eCBNxRmcWz3XvIcUtZo\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/1eCBNxRmcWz3XvIcUtZo\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260327204242_8889\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260327204242_8889\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260327204242_8889\\/settlements\"}}', '2026-03-27 15:13:09', '2026-03-27 15:13:09'),
(7, 'FR_20260408135331_3702', 'NIPUN-26-0009', 100.00, 'PAID', 'ONLINE', '5691786684', '2026-04-08 13:54:02', '{\"cf_order_id\":5691786684,\"created_at\":\"2026-04-08T13:53:31+05:30\",\"customer_details\":{\"customer_id\":\"CUST_1775636611\",\"customer_name\":\"Dathurka laxman\",\"customer_email\":\"liceinternet@gmail.com\",\"customer_phone\":\"8500023363\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":100,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-05-08T13:53:31+05:30\",\"order_id\":\"FR_20260408135331_3702\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Franchise Registration Fee - NIPUN-26-0009\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"QqsumgUKY1Wp6gTrDm5h\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/QqsumgUKY1Wp6gTrDm5h\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260408135331_3702\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260408135331_3702\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260408135331_3702\\/settlements\"}}', '2026-04-08 08:24:02', '2026-04-08 08:24:02'),
(8, 'FR_20260425155856_8161', 'NIPUN-26-0010', 100.00, 'PAID', 'ONLINE', '5810938743', '2026-04-25 15:59:39', '{\"cf_order_id\":5810938743,\"created_at\":\"2026-04-25T15:58:57+05:30\",\"customer_details\":{\"customer_id\":\"CUST_1777112936\",\"customer_name\":\"Pallikonda Naresh\",\"customer_email\":\"brightenskills@gmail.com\",\"customer_phone\":\"8297209437\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":100,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-05-25T15:58:57+05:30\",\"order_id\":\"FR_20260425155856_8161\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Franchise Registration Fee - NIPUN-26-0010\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"6QFrnqq1jj3vqzXjrJ2S\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/6QFrnqq1jj3vqzXjrJ2S\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260425155856_8161\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260425155856_8161\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260425155856_8161\\/settlements\"}}', '2026-04-25 10:29:39', '2026-04-25 10:29:39'),
(9, 'FR_20260428230106_3933', 'NIPUN-26-0011', 100.00, 'PAID', 'ONLINE', '5834391993', '2026-04-28 23:01:47', '{\"cf_order_id\":5834391993,\"created_at\":\"2026-04-28T23:01:07+05:30\",\"customer_details\":{\"customer_id\":\"CUST_1777397466\",\"customer_name\":\"CHAPIDI ANUSHA\",\"customer_email\":\"anushachapidi@gmail.com\",\"customer_phone\":\"9676958097\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":100,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-05-28T23:01:07+05:30\",\"order_id\":\"FR_20260428230106_3933\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Franchise Registration Fee - NIPUN-26-0011\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"Xd1Y9pLnAITATq1Bddlz\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/Xd1Y9pLnAITATq1Bddlz\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260428230106_3933\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260428230106_3933\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260428230106_3933\\/settlements\"}}', '2026-04-28 17:31:47', '2026-04-28 17:31:47'),
(10, 'FR_20260505212227_8741', 'NIPUN-26-0012', 100.00, 'PAID', 'ONLINE', '5888486511', '2026-05-05 21:23:08', '{\"cf_order_id\":5888486511,\"created_at\":\"2026-05-05T21:22:27+05:30\",\"customer_details\":{\"customer_id\":\"CUST_1777996347\",\"customer_name\":\"Venkat\",\"customer_email\":\"ttc001@rediffmail.com\",\"customer_phone\":\"09491700810\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":100,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-06-04T21:22:27+05:30\",\"order_id\":\"FR_20260505212227_8741\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Franchise Registration Fee - NIPUN-26-0012\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"ce9sIfqdF2p8ZLiJdJFQ\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/ce9sIfqdF2p8ZLiJdJFQ\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260505212227_8741\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260505212227_8741\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260505212227_8741\\/settlements\"}}', '2026-05-05 15:53:08', '2026-05-05 15:53:08'),
(11, 'FR_20260505212759_9816', 'NIPUN-26-0013', 100.00, 'PAID', 'ONLINE', '5888514878', '2026-05-05 21:28:42', '{\"cf_order_id\":5888514878,\"created_at\":\"2026-05-05T21:28:00+05:30\",\"customer_details\":{\"customer_id\":\"CUST_1777996679\",\"customer_name\":\"Balaraju G\",\"customer_email\":\"dycrsla@gmail.com\",\"customer_phone\":\"8008496456\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":100,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-06-04T21:28:00+05:30\",\"order_id\":\"FR_20260505212759_9816\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Franchise Registration Fee - NIPUN-26-0013\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"PkvtGMUlrjErfg7SbFbD\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/PkvtGMUlrjErfg7SbFbD\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260505212759_9816\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260505212759_9816\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260505212759_9816\\/settlements\"}}', '2026-05-05 15:58:42', '2026-05-05 15:58:42'),
(12, 'FR_20260519172837_2681', 'NIPUN-26-0014', 100.00, 'PAID', 'ONLINE', '5992644332', '2026-05-19 17:29:10', '{\"cf_order_id\":5992644332,\"created_at\":\"2026-05-19T17:28:38+05:30\",\"customer_details\":{\"customer_id\":\"NIPUN-26-0014\",\"customer_name\":null,\"customer_email\":\"windows.raikal@gmail.com\",\"customer_phone\":\"7013452108\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":100,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-06-18T17:28:38+05:30\",\"order_id\":\"FR_20260519172837_2681\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindiaedu.com\\/pages\\/payment-return.php?order_id=FR_20260519172837_2681&context=registration\",\"notify_url\":null,\"payment_methods\":null},\"order_note\":\"Nipun India ERP institution registration\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"6BUdQ5VLoTsezC8x9Gb7\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/6BUdQ5VLoTsezC8x9Gb7\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260519172837_2681\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260519172837_2681\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/FR_20260519172837_2681\\/settlements\"}}', '2026-05-19 11:59:10', '2026-05-19 11:59:10');

-- --------------------------------------------------------

--
-- Table structure for table `franchise_student_tuition`
--

CREATE TABLE `franchise_student_tuition` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `tuition_fee` decimal(12,2) NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `franchise_student_tuition`
--

INSERT INTO `franchise_student_tuition` (`id`, `franchise_id`, `student_id`, `tuition_fee`, `notes`, `updated_by`, `updated_at`) VALUES
(7, 1, 6, 9000.00, NULL, 2, '2026-03-07 10:03:52'),
(20, 1, 12, 3000.00, NULL, 2, '2026-03-07 14:14:38'),
(21, 1, 1, 5000.00, NULL, 2, '2026-03-08 13:31:03'),
(24, 1, 16, 5000.00, NULL, 2, '2026-03-17 11:00:09'),
(25, 1, 35, 5000.00, NULL, 2, '2026-03-17 11:08:06'),
(26, 1, 14, 5000.00, NULL, 2, '2026-03-17 11:11:28'),
(27, 1, 55, 5000.00, NULL, 2, '2026-03-21 14:01:25'),
(28, 1, 54, 2000.00, NULL, 2, '2026-03-24 05:04:51'),
(29, 1, 70, 2500.00, NULL, 2, '2026-04-07 07:12:57'),
(30, 1, 72, 2300.00, NULL, 2, '2026-03-31 16:05:07'),
(34, 1, 61, 3000.00, NULL, 2, '2026-04-01 14:23:51'),
(35, 1, 73, 3500.00, NULL, 2, '2026-04-07 07:15:12'),
(36, 1, 71, 2500.00, NULL, 2, '2026-04-07 06:57:16'),
(42, 1, 78, 3500.00, NULL, 2, '2026-04-07 07:19:28'),
(49, 1, 88, 2500.00, NULL, 2, '2026-04-08 10:53:41'),
(50, 1, 90, 2000.00, NULL, 2, '2026-04-09 10:53:55'),
(51, 1, 91, 3500.00, NULL, 2, '2026-04-10 05:07:00'),
(52, 1, 59, 3000.00, NULL, 2, '2026-04-10 15:26:47'),
(53, 1, 96, 4500.00, NULL, 2, '2026-04-11 06:03:03'),
(54, 1, 98, 1000.00, NULL, 2, '2026-04-13 09:32:20'),
(55, 1, 103, 3000.00, NULL, 2, '2026-04-16 05:33:22'),
(56, 1, 104, 3000.00, NULL, 2, '2026-04-16 05:52:19'),
(57, 1, 105, 3000.00, NULL, 2, '2026-04-16 10:45:18'),
(58, 1, 106, 3000.00, NULL, 2, '2026-04-17 10:04:24'),
(59, 1, 112, 3000.00, NULL, 2, '2026-04-22 07:06:45'),
(60, 1, 113, 3000.00, NULL, 2, '2026-04-22 10:18:46'),
(61, 1, 99, 1000.00, NULL, 2, '2026-04-22 10:21:03'),
(62, 1, 116, 3000.00, NULL, 2, '2026-04-23 06:37:22'),
(63, 1, 117, 3000.00, NULL, 2, '2026-04-23 07:44:38'),
(64, 1, 123, 3000.00, NULL, 2, '2026-04-25 05:10:49'),
(65, 1, 126, 2500.00, NULL, 2, '2026-04-25 07:53:53'),
(66, 6, 128, 4500.00, NULL, 58, '2026-04-27 07:33:53'),
(67, 6, 138, 4500.00, NULL, 58, '2026-04-27 07:34:14'),
(68, 1, 148, 2000.00, NULL, 2, '2026-04-28 10:12:02'),
(69, 8, 97, 1000.00, NULL, 73, '2026-04-30 09:01:30'),
(70, 8, 159, 1000.00, NULL, 73, '2026-04-30 09:02:02'),
(71, 1, 160, 2500.00, NULL, 2, '2026-04-30 10:22:09'),
(72, 1, 283, 2500.00, NULL, 2, '2026-05-02 05:13:54'),
(73, 1, 124, 3000.00, NULL, 2, '2026-05-04 04:41:30'),
(74, 1, 301, 5000.00, NULL, 2, '2026-05-04 06:50:53'),
(75, 1, 380, 2500.00, NULL, 2, '2026-05-06 09:48:10'),
(76, 1, 381, 3000.00, NULL, 2, '2026-05-06 10:06:49'),
(77, 1, 382, 2500.00, NULL, 2, '2026-05-06 10:25:22'),
(78, 1, 383, 2500.00, NULL, 2, '2026-05-06 10:35:04'),
(79, 1, 384, 3000.00, NULL, 2, '2026-05-06 10:47:21'),
(80, 1, 311, 4000.00, NULL, 2, '2026-05-07 06:50:54'),
(81, 1, 319, 4000.00, NULL, 2, '2026-05-07 06:52:40'),
(82, 1, 426, 5000.00, NULL, 2, '2026-05-07 09:51:58'),
(83, 1, 465, 4000.00, NULL, 2, '2026-05-11 11:58:56'),
(85, 5, 455, 4000.00, NULL, 46, '2026-05-13 11:14:10');

-- --------------------------------------------------------

--
-- Table structure for table `franchise_tuition_payments`
--

CREATE TABLE `franchise_tuition_payments` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) DEFAULT 0.00,
  `admission_fee` decimal(10,2) DEFAULT 0.00,
  `certification_fee` decimal(10,2) DEFAULT 0.00,
  `exam_fee` decimal(10,2) DEFAULT 0.00,
  `payment_date` date NOT NULL,
  `payment_mode` varchar(50) DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `franchise_tuition_payments`
--

INSERT INTO `franchise_tuition_payments` (`id`, `franchise_id`, `student_id`, `course_id`, `amount`, `discount`, `admission_fee`, `certification_fee`, `exam_fee`, `payment_date`, `payment_mode`, `reference`, `notes`, `created_by`, `created_at`) VALUES
(6, 1, 54, NULL, 0.00, 0.00, 100.00, 0.00, 0.00, '2026-03-24', 'Cash', NULL, NULL, 2, '2026-03-24 05:18:41'),
(7, 1, 54, NULL, 0.00, 0.00, 0.00, 100.00, 0.00, '2026-03-24', 'Cash', NULL, NULL, 2, '2026-03-24 05:18:47'),
(8, 1, 54, NULL, 0.00, 0.00, 0.00, 0.00, 100.00, '2026-03-24', 'Cash', NULL, NULL, 2, '2026-03-24 05:18:53'),
(9, 1, 54, NULL, 0.00, 1.00, 0.00, 0.00, 0.00, '2026-03-24', 'Cash', NULL, NULL, 2, '2026-03-24 05:19:04'),
(10, 1, 54, NULL, 99.00, 0.00, 0.00, 0.00, 0.00, '2026-03-24', 'Cash', NULL, NULL, 2, '2026-03-24 05:19:12'),
(11, 6, 67, NULL, 5000.00, 1200.00, 100.00, 500.00, 100.00, '2025-08-01', 'Cash', NULL, NULL, 58, '2026-03-28 09:01:57'),
(77, 1, 61, NULL, 1000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-01', 'Cash', NULL, NULL, 2, '2026-04-01 14:24:04'),
(78, 1, 61, NULL, 0.00, 500.00, 0.00, 0.00, 0.00, '2026-04-01', 'Cash', NULL, NULL, 2, '2026-04-01 14:24:11'),
(84, 1, 78, NULL, 3000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-06', 'Cash', NULL, NULL, 2, '2026-04-07 06:43:50'),
(86, 1, 71, NULL, 2500.00, 0.00, 0.00, 0.00, 0.00, '2026-04-03', 'Cash', NULL, NULL, 2, '2026-04-07 07:00:11'),
(87, 1, 70, NULL, 2500.00, 0.00, 0.00, 0.00, 0.00, '2026-04-02', 'Cash', NULL, NULL, 2, '2026-04-07 07:13:38'),
(89, 1, 73, NULL, 3000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-06', 'Cash', NULL, NULL, 2, '2026-04-07 07:16:25'),
(91, 1, 88, NULL, 2500.00, 0.00, 0.00, 0.00, 0.00, '2026-04-08', 'Cash', NULL, NULL, 2, '2026-04-08 10:54:05'),
(92, 1, 61, NULL, 0.00, 0.00, 0.00, 500.00, 0.00, '2026-04-09', 'Cash', NULL, NULL, 2, '2026-04-09 05:08:13'),
(93, 1, 90, NULL, 2000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-09', 'Cash', NULL, NULL, 2, '2026-04-09 10:54:24'),
(94, 1, 91, NULL, 3000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-07', 'Cash', NULL, NULL, 2, '2026-04-10 05:07:22'),
(95, 1, 59, NULL, 1500.00, 0.00, 0.00, 0.00, 0.00, '2026-04-10', 'Cash', NULL, NULL, 2, '2026-04-10 15:27:05'),
(96, 1, 59, NULL, 0.00, 0.00, 100.00, 100.00, 100.00, '2026-04-10', 'Cash', NULL, NULL, 2, '2026-04-10 15:27:17'),
(97, 1, 59, NULL, 0.00, 2000.00, 0.00, 0.00, 0.00, '2026-04-10', 'Cash', NULL, NULL, 2, '2026-04-10 15:27:23'),
(98, 1, 96, NULL, 2000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-11', 'Cash', NULL, NULL, 2, '2026-04-11 06:07:52'),
(99, 1, 98, NULL, 1000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-13', 'Cash', NULL, NULL, 2, '2026-04-13 09:32:33'),
(100, 1, 103, NULL, 2000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-15', 'Cash', NULL, NULL, 2, '2026-04-16 05:33:46'),
(101, 1, 104, NULL, 1500.00, 0.00, 0.00, 0.00, 0.00, '2026-04-16', 'Cash', NULL, NULL, 2, '2026-04-16 05:52:34'),
(102, 1, 105, NULL, 1000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-16', 'Cash', NULL, NULL, 2, '2026-04-16 10:45:33'),
(103, 1, 106, NULL, 1000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-16', 'Cash', NULL, NULL, 2, '2026-04-17 10:04:51'),
(104, 1, 112, NULL, 3000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-21', 'Cash', NULL, NULL, 2, '2026-04-22 07:06:59'),
(105, 1, 113, NULL, 3000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-22', 'Cash', NULL, NULL, 2, '2026-04-22 10:19:02'),
(106, 1, 99, NULL, 1000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-22', 'Cash', NULL, NULL, 2, '2026-04-22 10:22:42'),
(107, 1, 116, NULL, 1000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-23', 'Cash', NULL, NULL, 2, '2026-04-23 06:37:42'),
(108, 1, 117, NULL, 1000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-23', 'Cash', NULL, NULL, 2, '2026-04-23 07:44:52'),
(109, 1, 123, NULL, 1000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-25', 'Cash', NULL, NULL, 2, '2026-04-25 05:12:38'),
(110, 1, 126, NULL, 1000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-25', 'Cash', NULL, NULL, 2, '2026-04-25 07:54:08'),
(111, 1, 148, NULL, 2000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-28', 'Cash', NULL, NULL, 2, '2026-04-28 10:12:18'),
(112, 8, 158, NULL, 1000.00, 0.00, 0.00, 0.00, 1000.00, '2026-04-30', 'Cash', NULL, NULL, 73, '2026-04-30 08:46:10'),
(113, 8, 97, NULL, 1000.00, 0.00, 0.00, 0.00, 1000.00, '2026-04-30', 'Cash', NULL, NULL, 73, '2026-04-30 09:01:41'),
(114, 8, 159, NULL, 1000.00, 0.00, 0.00, 0.00, 0.00, '2026-04-30', 'Cash', NULL, NULL, 73, '2026-04-30 09:02:15'),
(115, 1, 160, NULL, 500.00, 0.00, 0.00, 0.00, 0.00, '2026-04-30', 'Cash', NULL, NULL, 2, '2026-04-30 10:22:25'),
(116, 1, 283, NULL, 2500.00, 0.00, 0.00, 0.00, 0.00, '2026-05-02', 'Cash', NULL, NULL, 2, '2026-05-02 05:14:07'),
(117, 1, 124, NULL, 1000.00, 0.00, 0.00, 0.00, 0.00, '2026-05-04', 'Cash', NULL, NULL, 2, '2026-05-04 04:41:48'),
(118, 1, 301, NULL, 0.00, 2000.00, 0.00, 0.00, 0.00, '2026-05-04', 'Cash', NULL, NULL, 2, '2026-05-04 06:51:17'),
(122, 10, 333, NULL, 1000.00, 0.00, 1000.00, 600.00, 200.00, '2026-05-04', 'Cash', NULL, NULL, 144, '2026-05-04 07:21:24'),
(125, 10, 340, NULL, 1000.00, 0.00, 1000.00, 600.00, 200.00, '2026-05-04', 'Cash', NULL, NULL, 144, '2026-05-04 07:39:22'),
(126, 10, 343, NULL, 1000.00, 0.00, 1000.00, 600.00, 200.00, '2026-05-04', 'Cash', NULL, NULL, 144, '2026-05-04 08:17:48'),
(127, 10, 346, NULL, 1000.00, 0.00, 1000.00, 600.00, 200.00, '2026-05-04', 'Cash', NULL, NULL, 144, '2026-05-04 09:04:26'),
(128, 10, 351, NULL, 1000.00, 0.00, 1000.00, 600.00, 200.00, '2026-05-04', 'Cash', NULL, NULL, 144, '2026-05-04 09:31:00'),
(129, 10, 354, NULL, 1000.00, 0.00, 1000.00, 800.00, 200.00, '2026-05-04', 'Cash', NULL, NULL, 144, '2026-05-04 09:40:52'),
(130, 10, 358, NULL, 1000.00, 0.00, 1000.00, 600.00, 200.00, '2026-05-04', 'Cash', NULL, NULL, 144, '2026-05-04 09:50:32'),
(131, 10, 363, NULL, 1000.00, 0.00, 1000.00, 600.00, 200.00, '2026-05-04', 'Cash', NULL, NULL, 144, '2026-05-04 10:27:43'),
(132, 10, 365, NULL, 1000.00, 0.00, 1000.00, 600.00, 200.00, '2026-05-04', 'Cash', NULL, NULL, 144, '2026-05-04 10:35:59'),
(133, 10, 367, NULL, 1000.00, 0.00, 1000.00, 600.00, 200.00, '2026-05-04', 'Cash', NULL, NULL, 144, '2026-05-04 10:49:21'),
(134, 10, 374, NULL, 1000.00, 0.00, 1000.00, 0.00, 0.00, '2026-05-06', 'Cash', NULL, NULL, 144, '2026-05-06 05:53:16'),
(135, 1, 380, NULL, 2500.00, 0.00, 0.00, 0.00, 0.00, '2026-05-06', 'Cash', NULL, NULL, 2, '2026-05-06 09:48:39'),
(136, 1, 381, NULL, 3000.00, 0.00, 0.00, 0.00, 0.00, '2026-05-06', 'Cash', NULL, NULL, 2, '2026-05-06 10:07:14'),
(137, 1, 382, NULL, 2500.00, 0.00, 0.00, 0.00, 0.00, '2026-05-06', 'Cash', NULL, NULL, 2, '2026-05-06 10:25:32'),
(138, 1, 383, NULL, 2500.00, 0.00, 0.00, 0.00, 0.00, '2026-05-06', 'Cash', NULL, NULL, 2, '2026-05-06 10:35:16'),
(139, 1, 384, NULL, 2000.00, 0.00, 0.00, 0.00, 0.00, '2026-05-06', 'Cash', NULL, NULL, 2, '2026-05-06 10:47:32'),
(140, 1, 311, NULL, 2500.00, 1500.00, 0.00, 0.00, 0.00, '2026-05-07', 'Cash', NULL, NULL, 2, '2026-05-07 06:51:33'),
(141, 1, 319, NULL, 2500.00, 1500.00, 0.00, 0.00, 0.00, '2026-05-07', 'Cash', NULL, NULL, 2, '2026-05-07 06:53:06'),
(142, 1, 426, NULL, 1000.00, 2000.00, 0.00, 0.00, 0.00, '2026-05-07', 'Cash', NULL, NULL, 2, '2026-05-07 09:52:51'),
(143, 1, 465, NULL, 2500.00, 1500.00, 0.00, 0.00, 0.00, '2026-05-11', 'Cash', NULL, NULL, 2, '2026-05-11 11:59:12'),
(144, 5, 455, NULL, 1500.00, 2500.00, 0.00, 0.00, 0.00, '2026-05-13', 'Cash', NULL, NULL, 46, '2026-05-13 11:14:46'),
(145, 5, 495, NULL, 3000.00, 0.00, 1000.00, 0.00, 0.00, '2026-05-14', 'UPI', NULL, NULL, 46, '2026-05-14 08:37:25'),
(146, 5, 476, NULL, 2000.00, 0.00, 2000.00, 0.00, 0.00, '2026-05-07', 'Cash', NULL, NULL, 46, '2026-05-14 08:40:24'),
(147, 1, 519, NULL, 500.00, 0.00, 0.00, 0.00, 0.00, '2026-05-17', 'Cash', NULL, 'Fee: Regular Fees (category #1)', 1, '2026-05-18 15:28:46');

-- --------------------------------------------------------

--
-- Table structure for table `front_office_enquiries`
--

CREATE TABLE `front_office_enquiries` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `father_name` varchar(255) DEFAULT NULL,
  `mobile` varchar(15) NOT NULL,
  `address` text DEFAULT NULL,
  `interested_course` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `source` varchar(50) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` enum('pending','follow_up','admitted','not_interested') DEFAULT 'pending',
  `counselor_name` varchar(255) DEFAULT NULL,
  `staff_member_name` varchar(255) DEFAULT NULL,
  `enquiry_date` date DEFAULT NULL,
  `follow_up_date` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `front_office_visitors`
--

CREATE TABLE `front_office_visitors` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `mobile` varchar(15) NOT NULL,
  `purpose` varchar(200) DEFAULT NULL,
  `visitor_date` date NOT NULL,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `galactic_governance_config`
--

CREATE TABLE `galactic_governance_config` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `governance_level` varchar(50) DEFAULT 'Sovereign',
  `total_modules_synced` int(11) DEFAULT 70,
  `system_integrity_score` decimal(5,2) DEFAULT NULL,
  `last_singularity_update` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `global_benchmarking_stats`
--

CREATE TABLE `global_benchmarking_stats` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `metric_name` varchar(100) DEFAULT NULL COMMENT 'PISA_Score, Financial_Stability, Innovation_Index',
  `current_value` decimal(10,2) DEFAULT NULL,
  `global_average` decimal(10,2) DEFAULT NULL,
  `percentile_rank` int(11) DEFAULT NULL,
  `last_calculated` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hostel_allotment`
--

CREATE TABLE `hostel_allotment` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `allotment_date` date NOT NULL,
  `status` enum('active','left') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hostel_rooms`
--

CREATE TABLE `hostel_rooms` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `hostel_name` varchar(100) NOT NULL,
  `room_no` varchar(20) NOT NULL,
  `room_type` enum('AC','Non-AC') DEFAULT 'Non-AC',
  `capacity` int(11) DEFAULT 1,
  `occupied` int(11) DEFAULT 0,
  `monthly_fee` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `installment_templates`
--

CREATE TABLE `installment_templates` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `name` varchar(120) NOT NULL,
  `frequency` enum('one_time','monthly','quarterly','two_installments','three_installments','custom') NOT NULL DEFAULT 'three_installments',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `installment_template_lines`
--

CREATE TABLE `installment_template_lines` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `template_id` int(11) NOT NULL,
  `installment_no` int(11) NOT NULL,
  `due_date` date DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `late_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `grace_days` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `institutional_budgets`
--

CREATE TABLE `institutional_budgets` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `allocated_amount` decimal(15,2) DEFAULT NULL,
  `spent_amount` decimal(15,2) DEFAULT 0.00,
  `fiscal_year` varchar(20) DEFAULT NULL,
  `status` enum('active','exhausted','exceeded') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `institutional_emergency_alerts`
--

CREATE TABLE `institutional_emergency_alerts` (
  `id` int(11) NOT NULL,
  `alert_type` enum('Fire','Medical','Intruder','Natural_Disaster') DEFAULT NULL,
  `severity` enum('Low','Medium','High','Critical') DEFAULT 'Low',
  `originator_id` int(11) DEFAULT NULL,
  `status` enum('Active','Resolved','False_Alarm') DEFAULT 'Active',
  `response_protocol_meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`response_protocol_meta`)),
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `institutional_knowledge_nodes`
--

CREATE TABLE `institutional_knowledge_nodes` (
  `id` int(11) NOT NULL,
  `node_type` varchar(50) DEFAULT NULL COMMENT 'Policy, Student_Project, Research, Note',
  `title` varchar(255) DEFAULT NULL,
  `content_vector` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Mock Semantic Data' CHECK (json_valid(`content_vector`)),
  `related_nodes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Links to other IDs' CHECK (json_valid(`related_nodes`)),
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `iot_energy_logs`
--

CREATE TABLE `iot_energy_logs` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `device_type` varchar(50) DEFAULT NULL COMMENT 'AC, Lighting, Server, Water_Pump',
  `consumption_kwh` decimal(10,4) DEFAULT NULL,
  `peak_load_detected` tinyint(1) DEFAULT 0,
  `energy_saving_mode` tinyint(1) DEFAULT 1,
  `recorded_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `issued_certificates`
--

CREATE TABLE `issued_certificates` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `certificate_type` enum('id_card','study_certificate','transfer_certificate','bonafide') NOT NULL,
  `certificate_no` varchar(50) DEFAULT NULL,
  `issue_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `library_books`
--

CREATE TABLE `library_books` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `book_title` varchar(200) NOT NULL,
  `author` varchar(100) DEFAULT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `total_copies` int(11) DEFAULT 1,
  `available_copies` int(11) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `library_book_issues`
--

CREATE TABLE `library_book_issues` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `school_id` bigint(20) UNSIGNED NOT NULL,
  `book_id` bigint(20) UNSIGNED NOT NULL,
  `member_type` enum('student','staff') NOT NULL,
  `member_id` bigint(20) UNSIGNED NOT NULL,
  `issue_date` date NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'issued' COMMENT 'issued | returned',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `library_issue`
--

CREATE TABLE `library_issue` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `issue_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `status` enum('issued','returned') DEFAULT 'issued',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notification_logs`
--

CREATE TABLE `notification_logs` (
  `id` int(11) NOT NULL,
  `recipient_type` varchar(50) NOT NULL,
  `recipient_id` int(11) DEFAULT NULL,
  `channels` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`channels`)),
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'queued',
  `response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`response`)),
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_modes`
--

CREATE TABLE `payment_modes` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `code` varchar(30) NOT NULL,
  `label` varchar(60) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `payment_modes`
--

INSERT INTO `payment_modes` (`id`, `franchise_id`, `code`, `label`, `is_active`, `created_at`) VALUES
(1, 1, 'cash', 'Cash', 1, '2026-05-18 17:04:13'),
(2, 6, 'cash', 'Cash', 1, '2026-05-18 17:04:13'),
(3, 8, 'cash', 'Cash', 1, '2026-05-18 17:04:13'),
(4, 10, 'cash', 'Cash', 1, '2026-05-18 17:04:13'),
(5, 5, 'cash', 'Cash', 1, '2026-05-18 17:04:13'),
(6, 5, 'upi', 'UPI', 1, '2026-05-18 17:04:13');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `permission_code` varchar(80) NOT NULL,
  `permission_name` varchar(140) NOT NULL,
  `module_name` varchar(80) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quantum_financial_ledger`
--

CREATE TABLE `quantum_financial_ledger` (
  `id` int(11) NOT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `transaction_type` enum('Income','Expense','Transfer') DEFAULT NULL,
  `quantum_hash` text DEFAULT NULL COMMENT 'Multi-layer cryptographic signature',
  `authorized_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `role_code` varchar(60) NOT NULL,
  `role_name` varchar(120) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` bigint(20) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `saas_billing_transactions`
--

CREATE TABLE `saas_billing_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organization_id` bigint(20) UNSIGNED NOT NULL,
  `plan_code` varchar(32) NOT NULL,
  `billing_type` varchar(24) NOT NULL DEFAULT 'subscription',
  `transaction_type` varchar(24) NOT NULL DEFAULT 'invoice',
  `reference_no` varchar(120) DEFAULT NULL,
  `gateway_name` varchar(50) DEFAULT NULL,
  `gateway_transaction_id` varchar(120) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency_code` varchar(8) NOT NULL DEFAULT 'INR',
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `period_starts_at` date DEFAULT NULL,
  `period_ends_at` date DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `saas_demo_leads`
--

CREATE TABLE `saas_demo_leads` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `school_name` varchar(255) NOT NULL,
  `contact_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(64) NOT NULL,
  `city` varchar(128) DEFAULT NULL,
  `role` varchar(64) DEFAULT NULL,
  `student_strength` varchar(32) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` enum('new','contacted','qualified','won','lost') NOT NULL DEFAULT 'new',
  `saas_organization_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source` varchar(64) NOT NULL DEFAULT 'landing_demo',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(512) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `saas_organizations`
--

CREATE TABLE `saas_organizations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `org_code` varchar(32) NOT NULL COMMENT 'Unique slug for future subdomain / routing',
  `display_name` varchar(255) NOT NULL,
  `plan_code` varchar(32) NOT NULL DEFAULT 'trial',
  `status` enum('provisioning','trial','active','suspended','churned') NOT NULL DEFAULT 'provisioning',
  `trial_ends_at` date DEFAULT NULL,
  `source_demo_lead_id` bigint(20) UNSIGNED DEFAULT NULL,
  `franchise_application_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'franchise_applications.id',
  `school_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'schools.id',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `saas_organizations`
--

INSERT INTO `saas_organizations` (`id`, `org_code`, `display_name`, `plan_code`, `status`, `trial_ends_at`, `source_demo_lead_id`, `franchise_application_id`, `school_id`, `created_at`, `updated_at`) VALUES
(1, 'nipun-india-skill-development-an', 'Nipun India Skill Development And Training', 'trial', 'trial', '2026-06-03', NULL, 1, NULL, '2026-05-20 08:21:23', '2026-05-20 08:21:23'),
(2, 'vamshi', 'vamshi', 'trial', 'trial', '2026-06-03', NULL, 2, NULL, '2026-05-20 08:21:23', '2026-05-20 08:21:23'),
(3, 'nipun', 'nipun', 'trial', 'trial', '2026-06-03', NULL, 3, NULL, '2026-05-20 08:21:23', '2026-05-20 08:21:23'),
(4, 'sadgun-technologies', 'SADGUN TECHNOLOGIES', 'trial', 'trial', '2026-06-03', NULL, 4, 2, '2026-05-20 08:21:23', '2026-05-20 08:21:23'),
(7, 'm-computer-solutions', 'M. COMPUTER SOLUTIONS', 'trial', 'trial', '2026-06-03', NULL, 6, 4, '2026-05-20 08:35:19', '2026-05-20 08:35:19'),
(8, 'oasis-multimedia-computer-educat', 'OASIS MULTIMEDIA COMPUTER EDUCATION', 'trial', 'trial', '2026-06-03', NULL, 7, 5, '2026-05-20 08:35:19', '2026-05-20 08:35:19'),
(9, 'himashaila-technologies', 'HIMASHAILA TECHNOLOGIES', 'trial', 'trial', '2026-06-03', NULL, 8, 6, '2026-05-20 08:35:19', '2026-05-20 08:35:19'),
(10, 'lice-internet-and-computer-educa', 'Lice Internet and Computer Education', 'trial', 'trial', '2026-06-03', NULL, 9, 7, '2026-05-20 08:35:19', '2026-05-20 08:35:19'),
(12, 'brighten-skills-it-educational-s', 'BRIGHTEN SKILLS IT EDUCATIONAL SOCIETY', 'trial', 'trial', '2026-06-03', NULL, 10, 8, '2026-05-20 08:36:22', '2026-05-20 08:36:22'),
(13, 'ah-vocational-and-technical-educ', 'AH VOCATIONAL AND TECHNICAL EDUCATION', 'trial', 'trial', '2026-06-03', NULL, 11, 9, '2026-05-20 08:36:22', '2026-05-20 08:36:22'),
(14, 'vr-technologies', 'VR Technologies', 'trial', 'trial', '2026-06-03', NULL, 12, 10, '2026-05-20 08:36:22', '2026-05-20 08:36:22'),
(15, 'sri-sathya-sai-seva-organisation', 'Sri Sathya Sai Seva Organisations, Rajanna sircilla', 'trial', 'trial', '2026-06-03', NULL, 13, 11, '2026-05-20 08:36:22', '2026-05-20 08:36:22'),
(17, 'nipun-high-school', 'Nipun High School', 'trial', 'trial', '2026-06-03', NULL, 14, NULL, '2026-05-20 08:38:59', '2026-05-20 08:38:59'),
(18, 'nipun-high-school-2', 'Nipun High School', 'trial', 'trial', '2026-06-03', NULL, 15, NULL, '2026-05-20 08:38:59', '2026-05-20 08:38:59'),
(19, 'nipun-schools', 'Nipun Schools', 'trial', 'trial', '2026-06-03', NULL, 16, NULL, '2026-05-20 08:38:59', '2026-05-20 08:38:59'),
(20, 'nipun-schools-2', 'Nipun Schools', 'trial', 'trial', '2026-06-03', NULL, 17, NULL, '2026-05-20 08:38:59', '2026-05-20 08:38:59'),
(22, 'nipun-schools-3', 'Nipun Schools', 'trial', 'trial', '2026-06-03', NULL, 18, NULL, '2026-05-20 08:42:01', '2026-05-20 08:42:01'),
(23, 'nipun-india-school', 'Nipun India School', 'trial', 'trial', '2026-06-03', NULL, 19, NULL, '2026-05-20 08:42:01', '2026-05-20 08:42:01');

-- --------------------------------------------------------

--
-- Table structure for table `saas_org_audit_log`
--

CREATE TABLE `saas_org_audit_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `organization_id` bigint(20) UNSIGNED NOT NULL,
  `admin_user_id` int(11) DEFAULT NULL,
  `action` varchar(64) NOT NULL DEFAULT 'tenant_update',
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `saas_plans`
--

CREATE TABLE `saas_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `plan_code` varchar(32) NOT NULL,
  `display_name` varchar(120) NOT NULL,
  `billing_cycle` varchar(16) NOT NULL DEFAULT 'monthly',
  `price_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency_code` varchar(8) NOT NULL DEFAULT 'INR',
  `max_students` int(10) UNSIGNED DEFAULT NULL,
  `max_staff` int(10) UNSIGNED DEFAULT NULL,
  `feature_flags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`feature_flags`)),
  `status` varchar(16) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `saas_plans`
--

INSERT INTO `saas_plans` (`id`, `plan_code`, `display_name`, `billing_cycle`, `price_amount`, `currency_code`, `max_students`, `max_staff`, `feature_flags`, `status`, `created_at`, `updated_at`) VALUES
(1, 'trial', 'Trial', 'monthly', 0.00, 'INR', 300, 25, '{\"billing\": false, \"reports\": true, \"api\": false}', 'active', '2026-05-20 04:11:44', '2026-05-20 04:11:44'),
(2, 'starter', 'Starter', 'monthly', 2999.00, 'INR', 800, 60, '{\"billing\": true, \"reports\": true, \"api\": false}', 'active', '2026-05-20 04:11:44', '2026-05-20 04:11:44'),
(3, 'growth', 'Growth', 'monthly', 6999.00, 'INR', 2500, 180, '{\"billing\": true, \"reports\": true, \"api\": true}', 'active', '2026-05-20 04:11:44', '2026-05-20 04:11:44'),
(4, 'enterprise', 'Enterprise', 'yearly', 99999.00, 'INR', NULL, NULL, '{\"billing\": true, \"reports\": true, \"api\": true, \"priority_support\": true}', 'active', '2026-05-20 04:11:44', '2026-05-20 04:11:44');

-- --------------------------------------------------------

--
-- Table structure for table `salary_payments`
--

CREATE TABLE `salary_payments` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `for_month` varchar(20) NOT NULL,
  `payment_method` enum('cash','bank_transfer','cheque') DEFAULT 'cash',
  `receipt_no` varchar(50) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `satellite_branch_sync`
--

CREATE TABLE `satellite_branch_sync` (
  `id` int(11) NOT NULL,
  `master_school_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `sync_type` varchar(50) DEFAULT NULL COMMENT 'Financial, Academic, HR',
  `last_sync_at` timestamp NULL DEFAULT current_timestamp(),
  `sync_status` enum('success','failed','syncing') DEFAULT 'success'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `scholarship_eligibility_logs`
--

CREATE TABLE `scholarship_eligibility_logs` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `merit_score` decimal(5,2) DEFAULT NULL,
  `financial_need_score` int(11) DEFAULT NULL COMMENT '1-10',
  `suggested_scholarship_percent` int(11) DEFAULT NULL,
  `ai_rationale` text DEFAULT NULL,
  `status` enum('suggested','approved','rejected') DEFAULT 'suggested',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schools`
--

CREATE TABLE `schools` (
  `id` int(11) NOT NULL,
  `school_code` varchar(50) NOT NULL,
  `school_name` varchar(255) NOT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `subscription_plan` varchar(50) DEFAULT 'basic',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `schools`
--

INSERT INTO `schools` (`id`, `school_code`, `school_name`, `contact_person`, `email`, `phone`, `address`, `city`, `state`, `pincode`, `logo_path`, `status`, `subscription_plan`, `created_at`, `updated_at`) VALUES
(1, 'NIPUN-26-0001', 'Nipun India Skill Development And Training', 'Ravi Landeri', 'landeri.ravi@gmail.com', '7013452108', 'Near Siddi Vinayaka Temple, Opp. Prasad Selection\r\nNew bus Stand, Korutla -505326', 'Jagtial', 'Telangana', '', NULL, 'active', 'basic', '2026-05-15 11:05:33', '2026-05-15 11:05:33'),
(2, 'NIPUN-26-0004', 'SADGUN TECHNOLOGIES', 'MADDIRALA SURYAVAMSHI', 'sadguntechno@gmail.com', '09849586778', '5-6-7/1, Vemulawada-Karimnagar Rd, Padma Nagar, Shanti Nagar, Sircilla, Telangana 505301', 'Rajanna Sircilla', 'Telangana', '', NULL, 'active', 'basic', '2026-05-15 11:05:33', '2026-05-15 11:05:33'),
(3, 'NIPUN-26-0005', 'Nipun India Skill Development And Training', 'Ravi Kumar', 'sunskills.pmkk@gmail.com', '7013452108', 'Above Airtel office, Beside Bus Stand \r\nKhanapur, Nirmal- 504203', 'Nirmal', 'Telangana', '', NULL, 'active', 'basic', '2026-05-15 11:05:33', '2026-05-15 11:05:33'),
(4, 'NIPUN-26-0006', 'M. COMPUTER SOLUTIONS', 'MUHAMMAD MAZHAR HUSSAIAN', 'm.cslxpt@gmail.com', '6301004759', 'Near TGSRTC Bus Stand, Firdose Masjid Road, Luxettipet, Mancherial', 'Mancherial', 'Telangana', '', NULL, 'active', 'basic', '2026-05-15 11:05:33', '2026-05-15 11:05:33'),
(5, 'NIPUN-26-0007', 'OASIS MULTIMEDIA COMPUTER EDUCATION', 'SWAPNA', 'kamalads.g@gmail.com', '09848118587', '16-2-281/a/4/a LB Nagar, Godavarikhani,\r\nDist. Peddapalli, Telangana', 'Peddapalli', 'Telangana', '', NULL, 'active', 'basic', '2026-05-15 11:05:33', '2026-05-15 11:05:33'),
(6, 'NIPUN-26-0008', 'HIMASHAILA TECHNOLOGIES', 'MADDIRALA SURYAVAMSHI', 'himashailatech@gmail.com', '9849586778', '12-5-138/1,1st&2nd Floor,More Super Market,Opp:LICOffice,Gopal Nagar,Sircilla', 'Rajanna Sircilla', 'Telangana', '', NULL, 'active', 'basic', '2026-05-15 11:05:33', '2026-05-15 11:05:33'),
(7, 'NIPUN-26-0009', 'Lice Internet and Computer Education', 'Dathurka laxman', 'liceinternet@gmail.com', '7093652677', 'Near telengana statue, \r\nkhanapur ,', 'Nirmal', 'Telangana', '', NULL, 'active', 'basic', '2026-05-15 11:05:33', '2026-05-15 11:05:33'),
(8, 'NIPUN-26-0010', 'BRIGHTEN SKILLS IT EDUCATIONAL SOCIETY', 'Pallikonda Naresh', 'brightenskills@gmail.com', '8297209437', '1-3-47, Above Sub Registrar Office, Shanthinagar, \r\nPeddapalli - 505172', 'Peddapalli', 'Telangana', '', NULL, 'active', 'basic', '2026-05-15 11:05:33', '2026-05-15 11:05:33'),
(9, 'NIPUN-26-0011', 'AH VOCATIONAL AND TECHNICAL EDUCATION', 'CHAPIDI ANUSHA', 'ahvocandtechedu@gmail.com', '7569537291', '23-65/6, AH Beauty Salon, 100 FT Road, Bhagath Singh Nagar', 'Mancherial', 'Telangana', '', NULL, 'active', 'basic', '2026-05-15 11:05:33', '2026-05-15 11:05:33'),
(10, 'NIPUN-26-0012', 'VR Technologies', 'Venkat', 'ttc001@gmail.com', '9491700810', 'Ameerpeta', 'Hyderabad', 'Telangana', '', NULL, 'active', 'basic', '2026-05-15 11:05:33', '2026-05-15 11:05:33'),
(11, 'NIPUN-26-0013', 'Sri Sathya Sai Seva Organisations, Rajanna sircilla ', 'Balaraju G', 'dycrsla@gmail.com', '8008496456', 'Sri Sathya Sai Seva Samithi, Near Old busstand, Opp. lane of old petrol pump', 'Rajanna Sircilla', 'Telangana', '', NULL, 'active', 'basic', '2026-05-15 11:05:33', '2026-05-15 11:05:33');

-- --------------------------------------------------------

--
-- Table structure for table `school_books`
--

CREATE TABLE `school_books` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `school_id` bigint(20) UNSIGNED NOT NULL COMMENT 'schoolSaasWriteSchoolId / tenant scope',
  `book_title` varchar(512) NOT NULL,
  `author` varchar(255) NOT NULL DEFAULT '',
  `isbn` varchar(64) NOT NULL DEFAULT '',
  `category` varchar(128) NOT NULL DEFAULT '',
  `total_copies` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `available_copies` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `rack_no` varchar(64) NOT NULL DEFAULT '',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_finance`
--

CREATE TABLE `school_finance` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `type` enum('income','expense') DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `transaction_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_inventory`
--

CREATE TABLE `school_inventory` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `quantity` int(11) DEFAULT 0,
  `unit` varchar(20) DEFAULT 'pcs',
  `item_status` enum('good','damaged','lost') DEFAULT 'good',
  `purchase_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_routines`
--

CREATE TABLE `school_routines` (
  `id` int(10) UNSIGNED NOT NULL,
  `school_id` int(10) UNSIGNED NOT NULL,
  `class_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `teacher_id` int(10) UNSIGNED NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room_number` varchar(40) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_sections`
--

CREATE TABLE `school_sections` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `school_sections`
--

INSERT INTO `school_sections` (`id`, `school_id`, `section_name`, `is_active`, `created_at`) VALUES
(4, 1, 'Gold', 1, '2026-05-19 05:41:31'),
(5, 1, 'Silver', 1, '2026-05-19 06:25:58'),
(6, 19, 'A', 1, '2026-05-19 12:00:52'),
(7, 19, 'B', 1, '2026-05-19 12:00:57');

-- --------------------------------------------------------

--
-- Table structure for table `school_subjects`
--

CREATE TABLE `school_subjects` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `subject_code` varchar(20) DEFAULT NULL,
  `subject_type` enum('theory','practical','both') DEFAULT 'theory',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `school_subjects`
--

INSERT INTO `school_subjects` (`id`, `school_id`, `subject_name`, `subject_code`, `subject_type`, `is_active`, `created_at`) VALUES
(5, 1, 'Telugu', 'TEl01', 'theory', 1, '2026-05-19 05:42:57');

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `security_activity_logs`
--

CREATE TABLE `security_activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `ip_address` varchar(64) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `security_activity_logs`
--

INSERT INTO `security_activity_logs` (`id`, `user_id`, `action`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES
(1, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":1,\"student_name\":\"Mohammed Zain Uddin\",\"email\":\"zainmohd685643@gmail.com\"}', '2026-03-02 07:13:42'),
(2, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":2,\"student_name\":\"Pannala Rajeshwari\",\"email\":\"surukanti.rajeshwari@gmail.com\"}', '2026-03-06 05:01:10'),
(3, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":2,\"student_name\":\"Pannala Rajeshwari\"}', '2026-03-06 05:58:17'),
(4, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":3,\"student_name\":\"Pannala Rajeshwari\",\"email\":\"surukanti.rajeshwari@gmail.com\"}', '2026-03-06 05:59:39'),
(5, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":3,\"student_name\":\"Pannala Rajeshwari\"}', '2026-03-06 06:33:11'),
(6, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":4,\"student_name\":\"Pannala Rajeshwari\",\"email\":\"surukanti.rajeshwari@gmail.com\"}', '2026-03-06 06:34:31'),
(7, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":4,\"student_name\":\"Pannala Rajeshwari\"}', '2026-03-06 06:45:15'),
(8, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":5,\"student_name\":\"Pannala Rajeshwari\",\"email\":\"surukanti.rajeshwari@gmail.com\"}', '2026-03-06 06:46:33'),
(9, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":5,\"student_name\":\"Pannala Rajeshwari\"}', '2026-03-06 07:29:34'),
(10, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":6,\"student_name\":\"Pannala Rajeshwari\",\"email\":\"surukanti.rajeshwari@gmail.com\"}', '2026-03-06 07:31:01'),
(11, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":8,\"student_name\":\"ramana\",\"email\":\"suruksanti.rajeshwari@gmail.com\"}', '2026-03-06 15:39:15'),
(12, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":8,\"student_name\":\"ramana\"}', '2026-03-06 15:39:22'),
(13, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":7,\"student_name\":\"ravu\"}', '2026-03-06 15:39:25'),
(14, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":9,\"student_name\":\"Pannala Rajeshwari\",\"email\":\"surukanti.rajesdhwari@gmail.com\"}', '2026-03-06 15:41:00'),
(15, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":9,\"student_name\":\"Pannala Rajeshwari\"}', '2026-03-06 15:41:09'),
(16, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":10,\"student_name\":\"RAVI\",\"email\":\"LANDERI.RAVIq@GMAIL.COM\"}', '2026-03-06 16:15:25'),
(17, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":10,\"student_name\":\"RAVI\"}', '2026-03-06 16:15:37'),
(18, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":11,\"student_name\":\"Ravi Landeri\",\"email\":\"landeri.ravi1@gmail.com\"}', '2026-03-06 16:17:19'),
(19, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":11,\"student_name\":\"Ravi Landeri\"}', '2026-03-06 16:59:05'),
(20, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":12,\"student_name\":\"Ravi l\",\"email\":\"landeri1@gmail.com\"}', '2026-03-06 17:00:44'),
(21, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '{\"student_id\":13,\"student_name\":\"Manasa\",\"email\":\"landeri.manasa@gmail.com\"}', '2026-03-10 05:22:23'),
(22, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":14,\"student_name\":\"Amer Ahmed\",\"email\":\"amer@gmail.com\"}', '2026-03-10 07:14:13'),
(23, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":15,\"student_name\":\"Ravi LANDER\",\"email\":\"LANDERI.RAVI1@GMAIL.COM\"}', '2026-03-13 06:12:34'),
(24, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":16,\"student_name\":\"Done Naveen\",\"email\":\"done.naveen@gmail.com\"}', '2026-03-13 07:19:52'),
(25, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":17,\"student_name\":\"Jala Nagaraju\",\"email\":\"nagaraju@gmail.com\"}', '2026-03-13 07:47:36'),
(26, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":18,\"student_name\":\"done  mounika\",\"email\":\"mounika@gmail.com\"}', '2026-03-13 12:32:14'),
(27, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":19,\"student_name\":\"Done Latha\",\"email\":\"latha@gmail.com\"}', '2026-03-13 12:43:40'),
(28, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":20,\"student_name\":\"Anil Rao\",\"email\":\"anil@gmail.com\"}', '2026-03-14 05:13:53'),
(29, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":21,\"student_name\":\"Manasa Rao\",\"email\":\"manasa@gmail.com\"}', '2026-03-14 05:16:21'),
(30, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":22,\"student_name\":\"NAGAMANI\",\"email\":\"NAG@GMAIL.COM\"}', '2026-03-14 05:30:35'),
(31, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":23,\"student_name\":\"Ghazala Navanain\",\"email\":\"ghazala@gmail.com\"}', '2026-03-14 07:33:12'),
(32, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '{\"student_id\":24,\"student_name\":\"kakaji\",\"email\":\"kak@gmail.com\"}', '2026-03-14 09:47:22'),
(33, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":25,\"student_name\":\"RAJANNA LANDERI\",\"email\":\"LAN@GMAIL.COM\"}', '2026-03-14 11:29:03'),
(34, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":26,\"student_name\":\"done srinu\",\"email\":\"land@gmail.com\"}', '2026-03-14 12:33:12'),
(35, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":27,\"student_name\":\"baresh\",\"email\":\"lande@gmail.com\"}', '2026-03-14 12:52:46'),
(36, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":28,\"student_name\":\"Ramya\",\"email\":\"lander@gmail.com\"}', '2026-03-14 13:05:06'),
(37, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":29,\"student_name\":\"R RAVI\",\"email\":\"DRAVI@GMAIL.COM\"}', '2026-03-14 14:42:36'),
(38, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":30,\"student_name\":\"MOHAN\",\"email\":\"MOHAN@GMAIL.COM\"}', '2026-03-14 15:24:34'),
(39, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":31,\"student_name\":\"SUDHA\",\"email\":\"SUDHA@GMAIL.COM\"}', '2026-03-14 15:38:33'),
(40, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":32,\"student_name\":\"navi\",\"email\":\"navi@gmail.com\"}', '2026-03-14 15:49:20'),
(41, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":33,\"student_name\":\"mani\",\"email\":\"mani@gmail.com\"}', '2026-03-14 16:58:41'),
(42, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":33,\"student_name\":\"mani\"}', '2026-03-14 17:09:04'),
(43, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":34,\"student_name\":\"suma\",\"email\":\"suma@gmail.com\"}', '2026-03-14 17:18:02'),
(44, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":35,\"student_name\":\"amma\",\"email\":\"laddu@gmail.com\"}', '2026-03-14 18:14:31'),
(45, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":1,\"student_name\":\"Mohammed Zain Uddin\"}', '2026-03-18 04:57:52'),
(46, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":17,\"student_name\":\"Jala Nagaraju\"}', '2026-03-18 04:57:55'),
(47, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":6,\"student_name\":\"Pannala Rajeshwari\"}', '2026-03-18 04:58:00'),
(48, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":26,\"student_name\":\"done srinu\"}', '2026-03-18 04:58:03'),
(49, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":35,\"student_name\":\"amma\"}', '2026-03-18 04:58:05'),
(50, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":34,\"student_name\":\"suma\"}', '2026-03-18 04:58:07'),
(51, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":32,\"student_name\":\"navi\"}', '2026-03-18 04:58:34'),
(52, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":18,\"student_name\":\"done  mounika\"}', '2026-03-18 04:58:56'),
(53, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":36,\"student_name\":\"Karne Savitha\",\"email\":\"karnesavitha38@gmail.com\"}', '2026-03-18 05:47:26'),
(54, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":12,\"student_name\":\"Ravi l\"}', '2026-03-18 05:54:33'),
(55, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":13,\"student_name\":\"Manasa\"}', '2026-03-18 05:54:38'),
(56, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":14,\"student_name\":\"Amer Ahmed\"}', '2026-03-18 05:54:41'),
(57, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":15,\"student_name\":\"Ravi LANDER\"}', '2026-03-18 05:54:44'),
(58, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":16,\"student_name\":\"Done Naveen\"}', '2026-03-18 05:54:47'),
(59, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":19,\"student_name\":\"Done Latha\"}', '2026-03-18 05:54:50'),
(60, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":20,\"student_name\":\"Anil Rao\"}', '2026-03-18 05:54:52'),
(61, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":21,\"student_name\":\"Manasa Rao\"}', '2026-03-18 05:54:54'),
(62, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":22,\"student_name\":\"NAGAMANI\"}', '2026-03-18 05:54:56'),
(63, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":23,\"student_name\":\"Ghazala Navanain\"}', '2026-03-18 05:54:58'),
(64, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":24,\"student_name\":\"kakaji\"}', '2026-03-18 05:55:00'),
(65, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":25,\"student_name\":\"RAJANNA LANDERI\"}', '2026-03-18 05:55:02'),
(66, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":27,\"student_name\":\"baresh\"}', '2026-03-18 05:55:03'),
(67, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":28,\"student_name\":\"Ramya\"}', '2026-03-18 05:55:05'),
(68, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":29,\"student_name\":\"R RAVI\"}', '2026-03-18 05:55:07'),
(69, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":30,\"student_name\":\"MOHAN\"}', '2026-03-18 05:55:09'),
(70, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '{\"student_id\":31,\"student_name\":\"SUDHA\"}', '2026-03-18 05:55:11'),
(71, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":37,\"student_name\":\"Ravi Landeri\",\"email\":\"landeri.ravi55@gmail.com\"}', '2026-03-18 12:06:08'),
(72, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":38,\"student_name\":\"Done Masnasa\",\"email\":\"done1@gmail.com\"}', '2026-03-18 12:20:27'),
(73, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":39,\"student_name\":\"mani\",\"email\":\"mani1@gmail.com\"}', '2026-03-18 13:56:24'),
(74, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":40,\"student_name\":\"M Meena\",\"email\":\"meena@gmail.com\"}', '2026-03-19 04:01:27'),
(75, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":41,\"student_name\":\"SANDY RANI\",\"email\":\"RANI@GMAIL.COM\"}', '2026-03-19 05:10:17'),
(76, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":42,\"student_name\":\"Ravi Landeri\",\"email\":\"landeri.ravia@gmail.com\"}', '2026-03-19 13:31:24'),
(77, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":43,\"student_name\":\"dsd\",\"email\":\"lkj@gmail.com\"}', '2026-03-19 16:52:28'),
(78, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":43,\"student_name\":\"dsd\"}', '2026-03-19 16:52:55'),
(79, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":44,\"student_name\":\"dsd\",\"email\":\"asas@gmail.com\"}', '2026-03-19 16:59:22'),
(80, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":44,\"student_name\":\"dsd\"}', '2026-03-19 16:59:29'),
(81, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":45,\"student_name\":\"sd\",\"email\":\"dsajd@gmail.com\"}', '2026-03-19 17:00:57'),
(82, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":45,\"student_name\":\"sd\"}', '2026-03-19 17:01:04'),
(83, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":46,\"student_name\":\"asa\",\"email\":\"aa@gmail.com\"}', '2026-03-19 17:06:06'),
(84, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":46,\"student_name\":\"asa\"}', '2026-03-19 17:06:14'),
(85, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":47,\"student_name\":\"asa\",\"email\":\"aa@gmail.com\"}', '2026-03-19 17:09:59'),
(86, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":47,\"student_name\":\"asa\"}', '2026-03-19 17:10:05'),
(87, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":48,\"student_name\":\"asa\",\"email\":\"aa@gmail.com\"}', '2026-03-19 17:13:38'),
(88, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":48,\"student_name\":\"asa\"}', '2026-03-19 17:13:42'),
(89, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":49,\"student_name\":\"asa\",\"email\":\"aa@gmail.com\"}', '2026-03-19 17:18:38'),
(90, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":49,\"student_name\":\"asa\"}', '2026-03-19 17:18:44'),
(91, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":50,\"student_name\":\"Ravi Landeri\",\"email\":\"lansderi.ravi@gmail.com\"}', '2026-03-19 17:33:50'),
(92, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":50,\"student_name\":\"Ravi Landeri\"}', '2026-03-19 17:33:55'),
(93, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":51,\"student_name\":\"Ravi Landeri\",\"email\":\"lansderi.ravi@gmail.com\"}', '2026-03-19 17:37:44'),
(94, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":51,\"student_name\":\"Ravi Landeri\"}', '2026-03-19 17:37:54'),
(95, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":52,\"student_name\":\"dsd\",\"email\":\"lansderi.ravia@gmail.com\"}', '2026-03-19 17:40:12'),
(96, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":52,\"student_name\":\"dsd\"}', '2026-03-19 17:40:57'),
(97, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":53,\"student_name\":\"dsd\",\"email\":\"lkssj@gmail.com\"}', '2026-03-19 17:41:33'),
(98, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":53,\"student_name\":\"dsd\"}', '2026-03-19 17:41:38'),
(99, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":54,\"student_name\":\"DONIPALA  KALYANI\",\"email\":\"Kalyanikalyani4956@gmail.com\"}', '2026-03-20 06:16:31'),
(100, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":55,\"student_name\":\"Ramana\",\"email\":\"asdf@gmail.com\"}', '2026-03-20 08:02:29'),
(101, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":56,\"student_name\":\"qasA\",\"email\":\"ASAS@GMAIL.COM\"}', '2026-03-23 14:58:58'),
(102, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":56,\"student_name\":\"qasA\"}', '2026-03-23 14:59:13'),
(103, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":57,\"student_name\":\"bvvbq`sfdf\",\"email\":\"asdfaa@gmail.com\"}', '2026-03-23 15:27:17'),
(104, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":57,\"student_name\":\"bvvbq`sfdf\"}', '2026-03-23 15:27:23'),
(105, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":58,\"student_name\":\"Landeri Ravi\",\"email\":\"lAND12@GMAIL.COM\"}', '2026-03-24 03:02:43'),
(106, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":59,\"student_name\":\"Anumalla Shirisha\",\"email\":\"anumallashirisha@gmail.com\"}', '2026-03-24 06:05:55'),
(107, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":60,\"student_name\":\"Mohammed Amer Ahmed\",\"email\":\"aamirahmed701@gmail.com\"}', '2026-03-24 10:49:50'),
(108, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":58,\"student_name\":\"Landeri Ravi\"}', '2026-03-25 04:36:10'),
(109, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":54,\"student_name\":\"DONIPALA  KALYANI\"}', '2026-03-25 04:36:19'),
(110, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":42,\"student_name\":\"Ravi Landeri\"}', '2026-03-25 04:36:25'),
(111, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":61,\"student_name\":\"Chittyala Akhila\",\"email\":\"akhilachityala62@gmail.com\"}', '2026-03-25 06:02:41'),
(112, 2, 'student_created', '2409:40f0:1153:ea1f:e07a:aee5:877c:c8bf', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":62,\"student_name\":\"Mohammed Abdul Rehan\",\"email\":\"rehanma0900@gamil.com\"}', '2026-03-25 06:13:29'),
(113, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":63,\"student_name\":\"Suriineni Swapna\",\"email\":\"swapnasurineni82@gmail.com\"}', '2026-03-25 07:00:28'),
(114, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":64,\"student_name\":\"Donipala Kalyani\",\"email\":\"kalyanikalyani4956@gmail.com\"}', '2026-03-26 06:45:41'),
(115, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":65,\"student_name\":\"Karne Savitha\",\"email\":\"karnesavitha38@gmail.com\"}', '2026-03-26 07:35:37'),
(116, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":66,\"student_name\":\"Mohammad Ayan\",\"email\":\"ayanmohammad701@gmail.com\"}', '2026-03-27 07:12:06'),
(117, 58, 'student_created', '117.202.210.57', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":67,\"student_name\":\"CHILUKURI ABHINAV\",\"email\":\"abhinavabhi06081@gmail.com\"}', '2026-03-28 08:53:54'),
(118, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":62,\"student_name\":\"Mohammed Abdul Rehan\"}', '2026-03-28 09:53:37'),
(119, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":68,\"student_name\":\"Mohammed Abdul Rehan\",\"email\":\"rehanma0900@gamil.com\"}', '2026-03-28 10:08:37'),
(120, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":69,\"student_name\":\"KESULA SUSHMA\",\"email\":\"kesulasushma@gmail.com\"}', '2026-03-29 07:19:22'),
(121, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":70,\"student_name\":\"Shagufta Firdous\",\"email\":\"mohammadsami39018@gmail.com\"}', '2026-03-30 05:06:01'),
(122, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":71,\"student_name\":\"Sana Maheen\",\"email\":\"sadiq12345mohd@gmail.com\"}', '2026-03-30 05:12:19'),
(123, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":72,\"student_name\":\"Landeri Ravi\",\"email\":\"landeri12@gmail.com\"}', '2026-03-31 06:15:43'),
(124, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":73,\"student_name\":\"Md Aslam\",\"email\":\"mohdaslam193a@gmail.com\"}', '2026-04-02 06:24:40'),
(125, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":74,\"student_name\":\"Mohammed Shahbaz Khan\",\"email\":\"shahbaz.eee@gmail.com\"}', '2026-04-04 04:47:18'),
(126, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":75,\"student_name\":\"Mohammed Shahbaz Khan\",\"email\":\"shahbaz0234@gmail.com\"}', '2026-04-04 04:54:14'),
(127, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":76,\"student_name\":\"Kalakota Chanakya\",\"email\":\"narendarkalakota92@gmail.com\"}', '2026-04-04 07:39:39'),
(128, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":77,\"student_name\":\"KOMPELLY SHIVA SAI\",\"email\":\"KOMPELLYSHIVASAI@GMAIL.COM\"}', '2026-04-05 06:34:55'),
(129, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":78,\"student_name\":\"Mohammad Zubier Ahmed\",\"email\":\"mohammadzubairahmed6700@gmail.com\"}', '2026-04-06 06:39:16'),
(130, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":79,\"student_name\":\"MUKKERA VINAY\",\"email\":\"MUKKERAVINAYGOUD@GMAIL.COM\"}', '2026-04-06 08:38:10'),
(131, 46, 'student_created', '2409:40f0:1009:344e:3473:b3e7:4e8d:fb25', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":80,\"student_name\":\"DASARI SUMALATHA\",\"email\":\"DDASARIDHRUVAN@GMAIL.COM\"}', '2026-04-06 09:44:24'),
(132, 46, 'student_created', '2409:40f0:1009:344e:3473:b3e7:4e8d:fb25', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":81,\"student_name\":\"DURGAM RAVEENA\",\"email\":\"DURGAMRAVEENA08@GMAIL.COM\"}', '2026-04-06 09:55:30'),
(133, 46, 'student_created', '2409:40f0:1009:344e:3473:b3e7:4e8d:fb25', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":82,\"student_name\":\"JANNARAPU SHRUTHI\",\"email\":\"JANNARAPUSHRUTHI@GMAIL.COM\"}', '2026-04-06 10:16:51'),
(134, 46, 'student_created', '2409:40f0:1009:344e:3473:b3e7:4e8d:fb25', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":83,\"student_name\":\"CHETTIPELLY VAISHALI\",\"email\":\"VASHALICHETTIPELLY@GMAIL.COM\"}', '2026-04-06 10:29:59'),
(135, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":55,\"student_name\":\"Ramana\"}', '2026-04-06 14:43:57'),
(136, 73, 'student_created', '2409:4091:c029:8a15:a001:d518:81bc:abf2', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":84,\"student_name\":\"MADDIRALA SURYAVAMSHI\",\"email\":\"SURYAVAMSHI.M6@GMAIL.COM\"}', '2026-04-07 08:24:27'),
(137, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":85,\"student_name\":\"Jadi sandhya\",\"email\":\"sandhyajadi84@gmail.com\"}', '2026-04-08 05:14:00'),
(138, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":86,\"student_name\":\"DURGAM BHARATHI\",\"email\":\"DURGAMBHARATHI@GMAIL.COM\"}', '2026-04-08 09:08:13'),
(139, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":87,\"student_name\":\"Mohammed Abdul Majid\",\"email\":\"majidmohammed27462@gmail.com\"}', '2026-04-08 09:34:10'),
(140, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":88,\"student_name\":\"Safa Firdous\",\"email\":\"zayedkhan@gmail.com\"}', '2026-04-08 10:51:38'),
(141, 73, 'student_deleted', '2409:4091:c029:8a15:3281:40f2:7045:ebe9', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":84,\"student_name\":\"MADDIRALA SURYAVAMSHI\"}', '2026-04-09 09:51:36'),
(142, 93, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":89,\"student_name\":\"Rapala Kavyasri\",\"email\":\"rapalakavyasri@gmail.com\"}', '2026-04-09 10:07:28'),
(143, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":90,\"student_name\":\"Abdul Rahman\",\"email\":\"abdulrahmanashfaq7702@gmail.com\"}', '2026-04-09 10:50:47'),
(144, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":91,\"student_name\":\"Abdul Raheem\",\"email\":\"abdulraheema335@gmail.com\"}', '2026-04-10 05:04:00'),
(145, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":92,\"student_name\":\"KOTHURI AKHIL\",\"email\":\"AKHILKOTHURI646@GMAIL.COM\"}', '2026-04-10 06:28:58'),
(146, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":93,\"student_name\":\"ULLI PRANITH\",\"email\":\"ULLIPRANEETH5@GMAIL.COM\"}', '2026-04-10 06:36:50'),
(147, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":94,\"student_name\":\"EPPAPALLI NISHWANTH\",\"email\":\"BUNNYEPPAPALLY@GMAIL.COM\"}', '2026-04-10 06:50:46'),
(148, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":95,\"student_name\":\"GUGLAVATH SINDHUTULANI\",\"email\":\"sindhuguglavath837@gmail.com\"}', '2026-04-10 09:18:29'),
(149, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":96,\"student_name\":\"Md Abbu Farhan\",\"email\":\"abbufarhan00320@gmail.com\"}', '2026-04-11 05:29:37'),
(150, 73, 'student_created', '2409:4091:c029:8a15:81fd:6bcf:252e:f9c', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"student_id\":97,\"student_name\":\"CHILUKA SRIDHAR\",\"email\":\"sridharch12345@gmail.com\"}', '2026-04-11 12:46:32'),
(151, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":98,\"student_name\":\"Ayesha Firdous\",\"email\":\"mohammednajmuddin98@gmail.com\"}', '2026-04-13 05:26:01'),
(152, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":99,\"student_name\":\"Ruheena Saba\",\"email\":\"ruheenaruhe998@gmail.com\"}', '2026-04-14 09:38:03'),
(153, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":100,\"student_name\":\"chakapuram ramya\",\"email\":\"ramyachakapurapu@gmail.com\"}', '2026-04-15 07:51:35'),
(154, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":101,\"student_name\":\"CHITYALA SANDYA\",\"email\":\"CHITYALASAMEERA@GMAIL.COM\"}', '2026-04-15 08:11:27'),
(155, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":102,\"student_name\":\"JUMBARTHI POOJITHA\",\"email\":\"LAXMIJUMBARTHI@GMAIL.COM\"}', '2026-04-15 08:19:52'),
(156, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":103,\"student_name\":\"Nabila Firdous\",\"email\":\"sajjedsayyed4@gmail.com\"}', '2026-04-16 05:32:24'),
(157, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":104,\"student_name\":\"MD Muqeem\",\"email\":\"mdazzim725@gmail.com\"}', '2026-04-16 05:51:43'),
(158, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":105,\"student_name\":\"Rajoji Siddeshwar Chari\",\"email\":\"ranjith.kumar1438@gmail.com\"}', '2026-04-16 10:04:01'),
(159, 2, 'student_created', '2409:40f0:104a:1cae:2008:3b57:b313:9204', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '{\"student_id\":106,\"student_name\":\"Godike Prashanthi\",\"email\":\"prashanthigodike18@gmail.com\"}', '2026-04-17 10:02:35'),
(160, 93, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":107,\"student_name\":\"AKULA ARCHANA\",\"email\":\"AKULAARCHANA@GMAIL.COM\"}', '2026-04-19 07:40:16'),
(161, 93, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":108,\"student_name\":\"peddi varshitha\",\"email\":\"peddivarshitha@gmail.com\"}', '2026-04-20 08:03:01'),
(162, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":109,\"student_name\":\"Bandi Varshith\",\"email\":\"vaarshithbandi@gmail.com\"}', '2026-04-21 10:37:24'),
(163, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":110,\"student_name\":\"Mahera Khanam\",\"email\":\"akbar.khan11664@gmail.com\"}', '2026-04-21 11:05:37'),
(164, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":111,\"student_name\":\"Mohammad Abuzar\",\"email\":\"abuzarmohammad029@gmail.com\"}', '2026-04-21 11:21:43'),
(165, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":112,\"student_name\":\"Abdul Aman\",\"email\":\"mnabdulaman@gmail.com\"}', '2026-04-22 07:00:25'),
(166, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":113,\"student_name\":\"MD Furqan Ahmed\",\"email\":\"furqanahmed00365@gmail.com\"}', '2026-04-22 07:30:31'),
(167, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":114,\"student_name\":\"Sumayya Kousar\",\"email\":\"mohammadvaliahmed@gmail.com\"}', '2026-04-22 10:49:00'),
(168, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":115,\"student_name\":\"Roqayya Kousar\",\"email\":\"mujahiddxn@gmail.com\"}', '2026-04-22 10:54:08'),
(169, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":116,\"student_name\":\"Katukam JashwanthTeja\",\"email\":\"srinu.katukam@gmail.com\"}', '2026-04-23 06:36:48'),
(170, 2, 'student_created', '2409:40f0:f:3731:65b4:c28:fdc3:e077', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":117,\"student_name\":\"Jagannatham Anirudh\",\"email\":\"kannayya4230@gmail.com\"}', '2026-04-23 07:43:48'),
(171, 2, 'student_created', '2409:40f0:f:3731:512b:dd6a:f40:691e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":118,\"student_name\":\"Thuniki Vani\",\"email\":\"thunikivani2@gmail.com\"}', '2026-04-23 09:16:06'),
(172, 2, 'student_created', '2409:40f0:f:3731:512b:dd6a:f40:691e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":119,\"student_name\":\"Thuniki Rishitha\",\"email\":\"tvenkatesh7163@gmail.com\"}', '2026-04-23 09:31:39'),
(173, 2, 'student_created', '2409:40f0:f:3731:512b:dd6a:f40:691e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":120,\"student_name\":\"Anugula Moksha Sri\",\"email\":\"vanajaannugula@gmail.com\"}', '2026-04-23 09:50:13'),
(174, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":121,\"student_name\":\"Navva Abhinandhan\",\"email\":\"sandhyanavva@gmail.com\"}', '2026-04-24 11:11:03'),
(175, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":122,\"student_name\":\"Boini Bharath Sai\",\"email\":\"bboinilaxmi@gmail.com\"}', '2026-04-24 11:57:44'),
(176, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":123,\"student_name\":\"Kontham Charan\",\"email\":\"charankontham0@gmail.com\"}', '2026-04-25 05:10:15'),
(177, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":124,\"student_name\":\"Bommakanti Vedang\",\"email\":\"bommakanti.raju@gmail.com\"}', '2026-04-25 05:31:58'),
(178, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":125,\"student_name\":\"Karipe Rajavarshini\",\"email\":\"rameshkaripe26@gmail.com\"}', '2026-04-25 05:54:20'),
(179, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":126,\"student_name\":\"Godikekar Saxen\",\"email\":\"ravisaritharavisaritha8@gmail.com\"}', '2026-04-25 06:19:52'),
(180, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":127,\"student_name\":\"UTHKAM DHANURAJ\",\"email\":\"DHANIGOUD77@GMAIL.COM\"}', '2026-04-25 06:25:20'),
(181, 58, 'student_created', '2001:4490:4ca1:24d5:2c02:2c8e:3853:e07a', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":128,\"student_name\":\"MOHAMMAD DOULATH KHAN\",\"email\":\"yyasmeenunnisabee@gmail.com\"}', '2026-04-25 08:29:45'),
(182, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":129,\"student_name\":\"SHAIK SUHANA\",\"email\":\"SHAIKKHYYUM0@GMAIL.COM\"}', '2026-04-25 08:55:38');
INSERT INTO `security_activity_logs` (`id`, `user_id`, `action`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES
(183, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":130,\"student_name\":\"FIRDOS BEGUM\",\"email\":\"KOMPELLYSHIVASAI@GAIL.COM\"}', '2026-04-25 09:10:48'),
(184, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":131,\"student_name\":\"RIMSHA BEGUM\",\"email\":\"UDDINABEAR268@GMAIL.COM\"}', '2026-04-25 09:20:33'),
(185, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":132,\"student_name\":\"SHAHISTHA\",\"email\":\"ANWERANWER5980@GMAIL.COM\"}', '2026-04-25 09:40:44'),
(186, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":133,\"student_name\":\"AIMAN KHANAM\",\"email\":\"MK6509685@GMAIL.COM\"}', '2026-04-25 09:52:09'),
(187, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":134,\"student_name\":\"ALISHA\",\"email\":\"SSAMEER92420@GMAIL.COM\"}', '2026-04-25 10:01:47'),
(188, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":135,\"student_name\":\"ADIBA TABASSUM\",\"email\":\"MOHAMMADCHANPASHA@GMAIL.COM\"}', '2026-04-25 10:24:45'),
(189, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":136,\"student_name\":\"AYESHA TABASSUM\",\"email\":\"AT0691429@GMAIL.COM\"}', '2026-04-25 10:34:13'),
(190, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":137,\"student_name\":\"JABENA BEGUM\",\"email\":\"UMAIZA4592@GMAIL.COM\"}', '2026-04-25 10:45:58'),
(191, 58, 'student_created', '2001:4490:4ca1:8114:217f:a297:8278:c126', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":138,\"student_name\":\"MOHAMMAD KHAMRUN UNNISA BEE\",\"email\":\"mahaboobkhanmohammadmahaboobkh@gmail.com\"}', '2026-04-27 05:04:07'),
(192, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":139,\"student_name\":\"SHAFIYA\",\"email\":\"SHAFIYANAAZ296@GMAIL.COM\"}', '2026-04-27 06:03:14'),
(193, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":140,\"student_name\":\"ZAMEEHA\",\"email\":\"SHAIKIRFAN33615@GMAIL.COM\"}', '2026-04-27 06:37:30'),
(194, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":141,\"student_name\":\"MOHAMMAD ARSHIYA FATHIMA\",\"email\":\"MDARSHIYAFATHIMA@GMAIL.COM\"}', '2026-04-27 06:49:23'),
(195, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":142,\"student_name\":\"Mahammad Arfa Fathima\",\"email\":\"FATHIMAMOHAMMEDARFA@GMAIL.COM\"}', '2026-04-27 06:55:02'),
(196, 46, 'student_created', '2409:40f0:112:93f8:8457:1ec5:6e69:1496', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":143,\"student_name\":\"ZOHA KHANAM\",\"email\":\"SAMEENAKHAN3759@GMAIL.COM\"}', '2026-04-27 07:16:22'),
(197, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":144,\"student_name\":\"MAHE AFSHAN\",\"email\":\"SHAIKHKOUSERPARVEENPRAVEEN@GMAIL.COM\"}', '2026-04-28 05:01:44'),
(198, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":145,\"student_name\":\"SIMRAN TAHINYATH\",\"email\":\"MD8310398@GMAIL.COM\"}', '2026-04-28 05:12:54'),
(199, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":146,\"student_name\":\"Ayesha\",\"email\":\"SHAIKAYESHA9452@GMAIL.COM\"}', '2026-04-28 05:29:54'),
(200, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":147,\"student_name\":\"Abdul Aslam\",\"email\":\"MR.ABDULASLAM09@GMAIL.COM\"}', '2026-04-28 06:27:46'),
(201, 2, 'student_created', '2409:40f0:104b:2149:642f:30dc:93b5:6f75', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":148,\"student_name\":\"Gajjelli Jashwanth\",\"email\":\"gajellijashwanth5312@gmail.com\"}', '2026-04-28 10:04:25'),
(202, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":149,\"student_name\":\"Maleeha Tabassum\",\"email\":\"MADEEHAMADEEHATABASSUM@GMAIL.COM\"}', '2026-04-29 03:22:25'),
(203, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":150,\"student_name\":\"Shainawaz Banu\",\"email\":\"RAHMATH786@GMAIL.COM\"}', '2026-04-29 03:26:57'),
(204, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":151,\"student_name\":\"Alisha Naaz\",\"email\":\"AFFANASIFASI67@GMAIL.COM\"}', '2026-04-29 03:33:59'),
(205, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":152,\"student_name\":\"Mohammad Yaseen\",\"email\":\"YM0614983@GMAIL.COM\"}', '2026-04-29 03:41:27'),
(206, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":153,\"student_name\":\"Shaik Nowman\",\"email\":\"SHAIKNOUMAN737@GMAIL.COM\"}', '2026-04-29 03:48:25'),
(207, 93, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":154,\"student_name\":\"POTHARAJU RUTHWIK\",\"email\":\"POTHARAJURUTHWIK@GMAIL.COM\"}', '2026-04-29 07:55:04'),
(208, 2, 'student_created', '2409:40f0:3b:181f:28b5:16b0:74c3:2b75', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":155,\"student_name\":\"Chintakindi Madhuri\",\"email\":\"ganadeep1000@gmail.com\"}', '2026-04-29 10:02:00'),
(209, 73, 'student_created', '2409:4091:c029:8a09:e8e0:3e96:ecd4:2e42', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":156,\"student_name\":\"POTHARAJU MANEENDRA\",\"email\":\"gouraiahpotharaju@gmail.com\"}', '2026-04-30 04:27:32'),
(210, 93, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":157,\"student_name\":\"CHOUKI RITHESH\",\"email\":\"CHOUKIRITHESH@GMAIL.COM\"}', '2026-04-30 04:54:28'),
(211, 73, 'student_created', '2409:4091:c029:8a09:79bf:d260:4dba:ddad', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":158,\"student_name\":\"PULLURI PRAVANYA\",\"email\":\"PRAVANYAPULLURI05@GMAIL.COM\"}', '2026-04-30 08:21:40'),
(212, 73, 'student_created', '2409:4091:c029:8a09:79bf:d260:4dba:ddad', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":159,\"student_name\":\"PULLURI SOUJANYA\",\"email\":\"VV799741@GMAIL.COM\"}', '2026-04-30 08:45:18'),
(213, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":160,\"student_name\":\"Avadutha Varun\",\"email\":\"avaduthamadhu97@gmail.com\"}', '2026-04-30 10:21:29'),
(214, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":161,\"student_name\":\"mehera khanam\",\"email\":\"meherakhanam@gmail.com\"}', '2026-04-30 10:46:53'),
(215, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":162,\"student_name\":\"afreen\",\"email\":\"afreen@gmail.com\"}', '2026-04-30 10:55:19'),
(216, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":163,\"student_name\":\"nameera muskan\",\"email\":\"nameeramuskan@gmail.com\"}', '2026-04-30 11:02:01'),
(217, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":164,\"student_name\":\"javera begum\",\"email\":\"javerabegum@gmail.com\"}', '2026-04-30 11:07:50'),
(218, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":165,\"student_name\":\"salva tabassum\",\"email\":\"salvatabassum@gmail.com\"}', '2026-04-30 11:11:42'),
(219, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":166,\"student_name\":\"md abuzar\",\"email\":\"mdabuzar@gmail.com\"}', '2026-04-30 11:17:21'),
(220, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":167,\"student_name\":\"MOHAMMED WASIF\",\"email\":\"MOHAMMEDWASIF@GMAIL.COM\"}', '2026-04-30 11:19:56'),
(221, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":168,\"student_name\":\"fouziya bhanu\",\"email\":\"fouziyabhanu@gmail.com\"}', '2026-04-30 11:22:23'),
(222, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":169,\"student_name\":\"aneesha\",\"email\":\"aneesha@gmail.com\"}', '2026-04-30 11:26:24'),
(223, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":170,\"student_name\":\"UMAMA SHIREEN\",\"email\":\"UMAMASHIREEN@GMAIL.COM\"}', '2026-04-30 11:26:29'),
(224, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":171,\"student_name\":\"MD Nowsheen\",\"email\":\"MDNowsheen@GMAil.com\"}', '2026-04-30 11:27:25'),
(225, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":172,\"student_name\":\"yasmeen sultana\",\"email\":\"yasmeensultana2@gmail.com\"}', '2026-04-30 11:32:15'),
(226, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":173,\"student_name\":\"AFRA KHANAM\",\"email\":\"AFRAKHANAM@GMAIL.COM\"}', '2026-04-30 11:34:05'),
(227, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":174,\"student_name\":\"Afeefa mefroz\",\"email\":\"Afeefamefroz@gmail.com\"}', '2026-04-30 11:39:20'),
(228, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":175,\"student_name\":\"SABA ANJUM\",\"email\":\"SABAANJUM@GMAIL.COM\"}', '2026-04-30 11:39:36'),
(229, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":176,\"student_name\":\"abdul malik\",\"email\":\"abdulmalik@gmail.com\"}', '2026-04-30 11:42:14'),
(230, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":177,\"student_name\":\"MA REHAN\",\"email\":\"MAREHAN@GMAIL.COM\"}', '2026-04-30 11:45:46'),
(231, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":178,\"student_name\":\"afifa marium\",\"email\":\"afifamarium@gmail.com\"}', '2026-04-30 11:46:08'),
(232, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":179,\"student_name\":\"sumayya parveen\",\"email\":\"sumayyaparveen@gmail.com\"}', '2026-04-30 11:49:50'),
(233, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":180,\"student_name\":\"MOHAMMED SHOAIB\",\"email\":\"MOHAMMEDSHOAIB@GMAIL.COM\"}', '2026-04-30 11:50:50'),
(234, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":181,\"student_name\":\"Abdul Azeez\",\"email\":\"Abdulazeez@gmail.com\"}', '2026-04-30 11:51:37'),
(235, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":182,\"student_name\":\"saba firdous\",\"email\":\"sabafirdous@gmail.com\"}', '2026-04-30 11:53:34'),
(236, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":183,\"student_name\":\"MOHAMMAD FAZEED\",\"email\":\"MOHAMMADFAZEED@GMAIL.COM\"}', '2026-04-30 11:56:46'),
(237, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":184,\"student_name\":\"saniya fathima\",\"email\":\"saniyafathima@gmail.com\"}', '2026-04-30 11:57:15'),
(238, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":185,\"student_name\":\"ayesha mahveen\",\"email\":\"ayeshamahveen@gmail.com\"}', '2026-04-30 12:01:05'),
(239, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":186,\"student_name\":\"Mohammed Rehanuddin\",\"email\":\"mohammedrehanuddin@gmail.com\"}', '2026-04-30 12:02:34'),
(240, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":187,\"student_name\":\"SANA THASLIMA\",\"email\":\"SANATHASLIMA@GMAIL.COM\"}', '2026-04-30 12:03:10'),
(241, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":188,\"student_name\":\"md sohail qureshi\",\"email\":\"mdsohailqureshi@gmail.com\"}', '2026-04-30 12:05:27'),
(242, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":189,\"student_name\":\"MOHAMMAD ARSHAD\",\"email\":\"MOHAMMADARSHAD@GMAIL.COM\"}', '2026-04-30 12:08:58'),
(243, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":190,\"student_name\":\"Mohammed Rayyan\",\"email\":\"mohammedreyyan@gmail.com\"}', '2026-04-30 12:13:13'),
(244, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":191,\"student_name\":\"neha saba\",\"email\":\"nehasaba@gmail.com\"}', '2026-04-30 12:15:31'),
(245, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":192,\"student_name\":\"SHAIK MUDASSIR\",\"email\":\"SHAIKMUDASSIR@GMAIL.COM\"}', '2026-04-30 12:15:51'),
(246, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":193,\"student_name\":\"shireen begum\",\"email\":\"shireenbegum@gmail.com\"}', '2026-04-30 12:20:13'),
(247, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":194,\"student_name\":\"madeeha farheen\",\"email\":\"madeehafarheen@gmail.com\"}', '2026-04-30 12:24:39'),
(248, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":195,\"student_name\":\"rimsha saba\",\"email\":\"rimshasaba@gmail.com\"}', '2026-04-30 12:27:56'),
(249, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":196,\"student_name\":\"Neha Begum\",\"email\":\"nneha74042@gmail.com\"}', '2026-05-01 04:13:23'),
(250, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":197,\"student_name\":\"Saniya mirza\",\"email\":\"shadabshaik01902@gmail.com\"}', '2026-05-01 04:21:34'),
(251, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":198,\"student_name\":\"Neha Tabassum\",\"email\":\"mdshafee0777@gmail.com\"}', '2026-05-01 04:26:26'),
(252, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":199,\"student_name\":\"Shaik Irfan\",\"email\":\"shaikirfan2935@gmail.com\"}', '2026-05-01 04:38:58'),
(253, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":200,\"student_name\":\"Sana Tabassum\",\"email\":\"9491397298@gmail.com\"}', '2026-05-01 04:44:48'),
(254, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":201,\"student_name\":\"Mohd Shanawaz\",\"email\":\"7396483358@gmail.com\"}', '2026-05-01 04:49:44'),
(255, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":202,\"student_name\":\"Saniya\",\"email\":\"96408702004@gmail.com\"}', '2026-05-01 04:56:42'),
(256, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":203,\"student_name\":\"Afsha Thaharam\",\"email\":\"8143109127@gmail.com\"}', '2026-05-01 05:02:33'),
(257, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":204,\"student_name\":\"Asma  Tabassum\",\"email\":\"9505977972@gmail.com\"}', '2026-05-01 05:10:13'),
(258, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":205,\"student_name\":\"ayesha mahereen\",\"email\":\"aliyalatifabanu@gmail.com\"}', '2026-05-01 05:18:31'),
(259, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":206,\"student_name\":\"MA . Gufran\",\"email\":\"Magufran@gmail.com\"}', '2026-05-01 05:28:41'),
(260, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":207,\"student_name\":\"Needha Naaz\",\"email\":\"officalnidakhana46@gmail.com\"}', '2026-05-01 05:32:37'),
(261, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":208,\"student_name\":\"Mohammad Sabhat\",\"email\":\"mohammadsabhat@gmail.com\"}', '2026-05-01 05:38:26'),
(262, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":209,\"student_name\":\"MD SUMAIR\",\"email\":\"PAEVEENBEGUM@GMAIL.COM\"}', '2026-05-01 05:41:49'),
(263, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":210,\"student_name\":\"Shaik moiz\",\"email\":\"shaikmoiz@gmali.com\"}', '2026-05-01 05:47:09'),
(264, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":211,\"student_name\":\"Bushra Fathima\",\"email\":\"9032463899@gmail.com\"}', '2026-05-01 05:53:23'),
(265, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":212,\"student_name\":\"MOHAMMED FASIUDDIN\",\"email\":\"MOHAMMEDFASIUDDIN@GMAIL.COM\"}', '2026-05-01 05:53:43'),
(266, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":213,\"student_name\":\"Mohammed Ayazuddin\",\"email\":\"mohammedayazuddin@gmail.com\"}', '2026-05-01 05:56:06'),
(267, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":214,\"student_name\":\"MOHAMMAD SHASI UDDIN\",\"email\":\"MOHAMMADSHASIUDDIN@GMAIL.COM\"}', '2026-05-01 06:02:53'),
(268, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":215,\"student_name\":\"Khaja Arshalanuddin\",\"email\":\"kajaarshalanuddin@gmail.com\"}', '2026-05-01 06:05:23'),
(269, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":216,\"student_name\":\"Humera Anjum\",\"email\":\"9573389422@gmail.com\"}', '2026-05-01 06:09:11'),
(270, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":217,\"student_name\":\"MOHAMMAD ABDUL SHAHED\",\"email\":\"MOHAMMADABDULSHAHED@GMAIL.COM\"}', '2026-05-01 06:12:22'),
(271, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":218,\"student_name\":\"Arman Ahmad\",\"email\":\"armanahmad@gmail.com\"}', '2026-05-01 06:17:08'),
(272, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":219,\"student_name\":\"SUMAYYA BEGUM\",\"email\":\"SUMAYYABEGUM@GMAIL.COM\"}', '2026-05-01 06:21:00'),
(273, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":220,\"student_name\":\"HUSSAIN\",\"email\":\"HUSSAIN@GMAIL.COM\"}', '2026-05-01 06:26:00'),
(274, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":221,\"student_name\":\"Faria Banu\",\"email\":\"9030620797@gmail.com\"}', '2026-05-01 06:26:11'),
(275, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":222,\"student_name\":\"Javeria Begum\",\"email\":\"9441529635@gmail.com\"}', '2026-05-01 06:34:58'),
(276, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":223,\"student_name\":\"Javeria Begum\",\"email\":\"9441529635@gmeil.com\"}', '2026-05-01 06:36:58'),
(277, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":224,\"student_name\":\"SANA SAMREEN\",\"email\":\"SANASAMREEN@GMAIL.COM\"}', '2026-05-01 06:41:27'),
(278, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":225,\"student_name\":\"Sumayya Tabassum\",\"email\":\"9959904156@gmeil.com\"}', '2026-05-01 06:45:49'),
(279, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":226,\"student_name\":\"TAHSEENA KOUSAR\",\"email\":\"TAHSEENAKOUSAR@GMAIL.COM\"}', '2026-05-01 06:51:57'),
(280, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":227,\"student_name\":\"Mohammed Saniya Begum\",\"email\":\"9951532848@gmeil.com\"}', '2026-05-01 06:54:19'),
(281, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":228,\"student_name\":\"Zameeha\",\"email\":\"9951116312@gmeil.com\"}', '2026-05-01 07:07:24'),
(282, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":229,\"student_name\":\"AAFIYA NAAZ\",\"email\":\"AAFIYANAAZ@GMAIL.COM\"}', '2026-05-01 07:09:16'),
(283, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":230,\"student_name\":\"UMME HANI\",\"email\":\"UMMEHANI@GMAIL.COM\"}', '2026-05-01 07:14:43'),
(284, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":231,\"student_name\":\"Atheef Shaik\",\"email\":\"9177393284@gmail.com\"}', '2026-05-01 07:15:27'),
(285, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":232,\"student_name\":\"MD THOUFIQ\",\"email\":\"MDTHOUFIQ@GMAIL.COM\"}', '2026-05-01 07:19:35'),
(286, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":233,\"student_name\":\"Orwa Khanam\",\"email\":\"9963151026@gmeil.com\"}', '2026-05-01 07:22:40'),
(287, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":234,\"student_name\":\"KOUSAR FATHIMA\",\"email\":\"KOUSARFATHIMA@GMAIL.COM\"}', '2026-05-01 07:25:37'),
(288, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":235,\"student_name\":\"Rimsha Maheen\",\"email\":\"9912677152@gmeil.com\"}', '2026-05-01 07:30:37'),
(289, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":236,\"student_name\":\"AYESHA SIDDIQUA\",\"email\":\"AYESHASIDDIQUA@GMAIL.COM\"}', '2026-05-01 07:33:33'),
(290, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":237,\"student_name\":\"ISHRAT FATEMA SHAIKH SHABHIR\",\"email\":\"ISHRATFATEMASHAIKHSHABHIR@GMAIL.COM\"}', '2026-05-01 07:44:43'),
(291, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":238,\"student_name\":\"Saba Parveen\",\"email\":\"9912677152saba@gmeil.com\"}', '2026-05-01 07:45:40'),
(292, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":239,\"student_name\":\"AFIFA MAHVISH\",\"email\":\"AFIFAMAHVISH@GMAI.COM\"}', '2026-05-01 07:50:07'),
(293, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":240,\"student_name\":\"SHARIQA MEHREEN\",\"email\":\"SHARIQAMEHREEN@GMAIL.COM\"}', '2026-05-01 07:55:04'),
(294, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":241,\"student_name\":\"M.D SUFIYAN\",\"email\":\"M.DSUFIYAN@GMAIL.COM\"}', '2026-05-01 08:00:14'),
(295, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":242,\"student_name\":\"SHAIK FURKHAN\",\"email\":\"SHAIKFURKHAN@GMAIL.COM\"}', '2026-05-01 08:03:43'),
(296, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":243,\"student_name\":\"ZAINAB FATHIMA\",\"email\":\"ZAINABFATHIMA@GMAIL.COM\"}', '2026-05-01 08:06:41'),
(297, 46, 'student_deleted', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":222,\"student_name\":\"Javeria Begum\"}', '2026-05-01 08:07:48'),
(298, 46, 'student_deleted', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":143,\"student_name\":\"ZOHA KHANAM\"}', '2026-05-01 08:08:35'),
(299, 46, 'student_deleted', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":228,\"student_name\":\"Zameeha\"}', '2026-05-01 08:10:24'),
(300, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":244,\"student_name\":\"Saniya Firdouse\",\"email\":\"saniyafirdouse@gmail.com\"}', '2026-05-01 08:39:37'),
(301, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":245,\"student_name\":\"Sadiya Farheen\",\"email\":\"sadiyafarheen@gmail.com\"}', '2026-05-01 08:50:28'),
(302, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":246,\"student_name\":\"Salwa Sidra\",\"email\":\"salwasidra@gmail.com\"}', '2026-05-01 08:58:23'),
(303, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":247,\"student_name\":\"Shafiya Firdous\",\"email\":\"shafiyafirdous@gmail.com\"}', '2026-05-01 09:08:23'),
(304, 46, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":248,\"student_name\":\"Arshiya Firdous\",\"email\":\"Arshiyafirdous@gmail.com\"}', '2026-05-01 09:19:23'),
(305, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":249,\"student_name\":\"shaista anees\",\"email\":\"shaistaanees@gmail.com\"}', '2026-05-01 09:21:17'),
(306, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":250,\"student_name\":\"zariya kousar\",\"email\":\"zariyakousar@gmail.com\"}', '2026-05-01 09:25:10'),
(307, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":251,\"student_name\":\"naziya firdous\",\"email\":\"naziyafirdous@gmail.com\"}', '2026-05-01 09:28:40'),
(308, 46, 'student_created', '2409:40f0:d:c1a7:a424:46a0:85dd:b199', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":252,\"student_name\":\"Fida Faiaza\",\"email\":\"Fidafaiaza@gmail.com\"}', '2026-05-01 09:30:17'),
(309, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":253,\"student_name\":\"Munazza Begum\",\"email\":\"munazzabegum@gmail.com\"}', '2026-05-01 09:31:22'),
(310, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":254,\"student_name\":\"rozi sultana\",\"email\":\"rozisultana@gmail.com\"}', '2026-05-01 09:31:52'),
(311, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":255,\"student_name\":\"shaziya\",\"email\":\"shaziya@gmail.com\"}', '2026-05-01 09:35:11'),
(312, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":256,\"student_name\":\"Irfana Begum\",\"email\":\"IrfanaBegum@gmail.com\"}', '2026-05-01 09:37:28'),
(313, 46, 'student_created', '2409:40f0:d:c1a7:a424:46a0:85dd:b199', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":257,\"student_name\":\"Ayesha Firdouse\",\"email\":\"Ayeshafirdouse@gmail.com\"}', '2026-05-01 09:40:00'),
(314, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":258,\"student_name\":\"anwari sulthana\",\"email\":\"anwarisulthana@gmail.com\"}', '2026-05-01 09:42:23'),
(315, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":259,\"student_name\":\"arshiya tabassum\",\"email\":\"arshiyatabassum@gmail.com\"}', '2026-05-01 09:43:22'),
(316, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":260,\"student_name\":\"sufiya tabassum\",\"email\":\"sufiyatabassum@gmail.com\"}', '2026-05-01 09:46:47'),
(317, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":261,\"student_name\":\"anam Basri\",\"email\":\"anamBasri@gmail.com\"}', '2026-05-01 09:47:43'),
(318, 46, 'student_created', '2409:40f0:d:c1a7:a424:46a0:85dd:b199', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":262,\"student_name\":\"Kashifa Nayyer\",\"email\":\"Kashifanayyer@gmail.com\"}', '2026-05-01 09:50:20'),
(319, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":263,\"student_name\":\"zeba farheen\",\"email\":\"zebafarheen@gmail.com\"}', '2026-05-01 09:51:18'),
(320, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":264,\"student_name\":\"nousheen anjum\",\"email\":\"nousheenanjum@gmail.com\"}', '2026-05-01 09:54:25'),
(321, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":265,\"student_name\":\"farhana\",\"email\":\"farhana@gmail.com\"}', '2026-05-01 09:54:49'),
(322, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":266,\"student_name\":\"afshan kousar\",\"email\":\"afshankousar@gmail.com\"}', '2026-05-01 09:57:23'),
(323, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":267,\"student_name\":\"mohammad praveeen begum\",\"email\":\"mohammadpraveeenbegum@gmail.com\"}', '2026-05-01 09:58:59'),
(324, 46, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":268,\"student_name\":\"MD Rizwan\",\"email\":\"mdrizwan@gmail.com\"}', '2026-05-01 09:59:27'),
(325, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":269,\"student_name\":\"safura marium\",\"email\":\"safuramarium@gmail.com\"}', '2026-05-01 10:03:14'),
(326, 46, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":270,\"student_name\":\"Sana firdouse\",\"email\":\"sanafirdouse@gmail.com\"}', '2026-05-01 10:06:01'),
(327, 46, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":271,\"student_name\":\"Areeb Aslam\",\"email\":\"Areebaslam@gmail.com\"}', '2026-05-01 10:10:53'),
(328, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":272,\"student_name\":\"Rebbas Niharika\",\"email\":\"rebbaslavanyayadav@gmail.com\"}', '2026-05-01 10:17:05'),
(329, 46, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":273,\"student_name\":\"Mohammed Rayan\",\"email\":\"mohammedrayan@gmail.com\"}', '2026-05-01 10:17:44'),
(330, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":274,\"student_name\":\"Shanigarapu Akshay Kumar\",\"email\":\"akshaynani946@gmail.com\"}', '2026-05-01 11:01:22'),
(331, 46, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":270,\"student_name\":\"Sana firdouse\"}', '2026-05-01 11:59:58'),
(332, 46, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":273,\"student_name\":\"Mohammed Rayan\"}', '2026-05-01 12:00:16'),
(333, 46, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":271,\"student_name\":\"Areeb Aslam\"}', '2026-05-01 12:00:22'),
(334, 46, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":268,\"student_name\":\"MD Rizwan\"}', '2026-05-01 12:00:34'),
(335, 46, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":262,\"student_name\":\"Kashifa Nayyer\"}', '2026-05-01 12:00:58'),
(336, 46, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":257,\"student_name\":\"Ayesha Firdouse\"}', '2026-05-01 12:01:14'),
(337, 46, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":252,\"student_name\":\"Fida Faiaza\"}', '2026-05-01 12:01:25'),
(338, 46, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":248,\"student_name\":\"Arshiya Firdous\"}', '2026-05-01 12:01:35'),
(339, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":275,\"student_name\":\"Md Rizwan\",\"email\":\"mdrizwan@gmail.com\"}', '2026-05-01 12:09:15'),
(340, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":276,\"student_name\":\"Arshiya Firdous\",\"email\":\"Arshiyafirdous@gmail.com\"}', '2026-05-01 12:09:53'),
(341, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":277,\"student_name\":\"Sana firdouse\",\"email\":\"sanafirdouse@gmail.com\"}', '2026-05-01 12:16:32'),
(342, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":278,\"student_name\":\"Fida faiaza\",\"email\":\"fidafaiaza@gmail.com\"}', '2026-05-01 12:17:29'),
(343, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":279,\"student_name\":\"Ayesha Firdouse\",\"email\":\"Ayeshafirdouse@gmail.com\"}', '2026-05-01 12:24:02'),
(344, 46, 'student_created', '2409:40f0:13:9753:9022:aa3c:651:436b', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":280,\"student_name\":\"sana\",\"email\":\"8500953904@gmail.com\"}', '2026-05-02 04:36:11'),
(345, 46, 'student_created', '2409:40f0:13:9753:9022:aa3c:651:436b', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":281,\"student_name\":\"Mahek Begum\",\"email\":\"7702421200@gmail.com\"}', '2026-05-02 04:44:05'),
(346, 46, 'student_created', '2409:40f0:13:9753:60cd:2e10:5b11:e613', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":282,\"student_name\":\"samar mahin\",\"email\":\"9398658134@gmail.com\"}', '2026-05-02 05:12:25'),
(347, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":283,\"student_name\":\"Javvaji Srinidhi\",\"email\":\"javvagilavanya@gmail.com\"}', '2026-05-02 05:13:12'),
(348, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":284,\"student_name\":\"Kashifa Nayyer\",\"email\":\"KashifaNayyer@gmail.com\"}', '2026-05-02 05:42:13'),
(349, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":285,\"student_name\":\"Areeb Aslam\",\"email\":\"Areebaslam@gmail.com\"}', '2026-05-02 05:47:34'),
(350, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":286,\"student_name\":\"Mohammed Rayan\",\"email\":\"Mohammedrayan@gmail.com\"}', '2026-05-02 05:52:45'),
(351, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":287,\"student_name\":\"MOHAMMED TALHA\",\"email\":\"MOHAMMEDTALHA@GMAIL.COM\"}', '2026-05-02 09:53:38'),
(352, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":288,\"student_name\":\"MD farhan\",\"email\":\"mdfarhan@gmail.com\"}', '2026-05-02 09:54:55'),
(353, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":289,\"student_name\":\"veluvai vedansh\",\"email\":\"veluvaisrnivasktl@gmail.com\"}', '2026-05-02 10:05:15');
INSERT INTO `security_activity_logs` (`id`, `user_id`, `action`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES
(354, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":290,\"student_name\":\"R. Navaneeth Rao\",\"email\":\"rachamadugurupa@gmail.com\"}', '2026-05-02 10:08:17'),
(355, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":291,\"student_name\":\"BADHAVENI SUSHANK\",\"email\":\"KEERTHANABADAVENI16@GMAIL.COM\"}', '2026-05-02 10:11:45'),
(356, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":292,\"student_name\":\"MD.KHAJA SUBHANUDDIN\",\"email\":\"MD.KHAJASUBHANUDDIN@GMAIL.COM\"}', '2026-05-02 10:17:01'),
(357, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":293,\"student_name\":\"M . Maneeshwar\",\"email\":\"lathamarupaka9@gmail.com\"}', '2026-05-02 10:17:49'),
(358, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":294,\"student_name\":\"GURRALA VISHNUVARDHAN\",\"email\":\"GURRALAVISHNUVARDHAN@GMAIL.COM\"}', '2026-05-02 10:21:05'),
(359, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":295,\"student_name\":\"B. HAVISH\",\"email\":\"HAVISH@GMAIL.COM\"}', '2026-05-02 10:30:55'),
(360, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":296,\"student_name\":\"Vemmulavada. Rishikumar\",\"email\":\"rajvemulawada097@gmail.com\"}', '2026-05-02 10:31:52'),
(361, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":297,\"student_name\":\"SHAIK AFAN\",\"email\":\"SHAIKAFAN@GMAIL.COM\"}', '2026-05-02 10:34:24'),
(362, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":298,\"student_name\":\"Abhigna\",\"email\":\"Abhigna@gmail.com\"}', '2026-05-02 10:38:10'),
(363, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":299,\"student_name\":\"ABDUL BASEER\",\"email\":\"ABDULBASEER@GAMIL.COM\"}', '2026-05-02 10:38:24'),
(364, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":300,\"student_name\":\"GANGA MAHI\",\"email\":\"GANGAMAHI@GMAIL.COM\"}', '2026-05-02 10:44:31'),
(365, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":301,\"student_name\":\"Gatla. Dikshith\",\"email\":\"gatlaramesh548@gmail.com\"}', '2026-05-02 10:45:47'),
(366, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":302,\"student_name\":\"Myakala Kruthik sai\",\"email\":\"myakalakruthiksai@gmail.com\"}', '2026-05-02 10:46:29'),
(367, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":303,\"student_name\":\"VEMULAVADA RISHIKA\",\"email\":\"VEMULAVADARISHIKA@gmail.com\"}', '2026-05-02 10:49:25'),
(368, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":304,\"student_name\":\"SANDARAGRI HARSHINI\",\"email\":\"SANDARAGRIHARSHINI@GMAIL.COM\"}', '2026-05-02 10:52:54'),
(369, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":305,\"student_name\":\"Adepu Lalith Chandra\",\"email\":\"shekar9492@gmail.com\"}', '2026-05-02 10:55:03'),
(370, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":306,\"student_name\":\"Md Ziyauddin\",\"email\":\"zahooruddin9177@gmail.com\"}', '2026-05-02 10:56:55'),
(371, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":307,\"student_name\":\"Goutham Chandra thokala\",\"email\":\"Gouthamchandra@gmail.com\"}', '2026-05-02 11:02:39'),
(372, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":308,\"student_name\":\"RYAPANI VIDISHA\",\"email\":\"RYAPANIVIDISHA@GMAIL.COM\"}', '2026-05-02 11:07:22'),
(373, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":309,\"student_name\":\"Davakana . Navya\",\"email\":\"davakanasavitha@gmail.com\"}', '2026-05-02 11:10:01'),
(374, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":310,\"student_name\":\"G.MEENAJA\",\"email\":\"MEENAJA@GAIL.COM\"}', '2026-05-02 11:11:27'),
(375, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":311,\"student_name\":\"Rapolu Uddish\",\"email\":\"Rapoluuddish@gmail.com\"}', '2026-05-02 11:14:25'),
(376, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":312,\"student_name\":\"N.VIGNESH\",\"email\":\"VIGNESH@GMAIL.COM\"}', '2026-05-02 11:14:43'),
(377, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":313,\"student_name\":\"Velupula Anil\",\"email\":\"velupulaanil@gmail.com\"}', '2026-05-02 11:16:54'),
(378, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":314,\"student_name\":\"Shaik Saleem\",\"email\":\"Shaiksaleem@gmail.com\"}', '2026-05-02 11:19:37'),
(379, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":315,\"student_name\":\"Ragini Sony\",\"email\":\"raginisony@gmail.com\"}', '2026-05-02 11:21:46'),
(380, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":316,\"student_name\":\"Dyavanapelly Mokshith\",\"email\":\"Shyam.teja07@gmail.com\"}', '2026-05-02 11:26:09'),
(381, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":317,\"student_name\":\"Shaik Amaan\",\"email\":\"Shaikamaan@gmail.com\"}', '2026-05-02 11:31:54'),
(382, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":318,\"student_name\":\"Rudra charith\",\"email\":\"Rudracharith@gmail.com\"}', '2026-05-02 11:38:30'),
(383, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":319,\"student_name\":\"Rapolu Uddiran\",\"email\":\"Rapoluuddiran@gmail.com\"}', '2026-05-02 11:38:43'),
(384, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":320,\"student_name\":\"Akula Haindavi\",\"email\":\"AkulaHaindavi@gmail.com\"}', '2026-05-02 11:44:36'),
(385, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":72,\"student_name\":\"Landeri Ravi\"}', '2026-05-02 11:48:43'),
(386, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":61,\"student_name\":\"Chittyala Akhila\"}', '2026-05-02 11:51:55'),
(387, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":321,\"student_name\":\"DOTHIREDDY AKSHITH REDDY\",\"email\":\"donthireddyakshithreddy@gmail.com\"}', '2026-05-04 05:11:16'),
(388, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":322,\"student_name\":\"Dodda Harsha Vardhan REddy\",\"email\":\"harshavardhanreddydodda980@gmail.com\"}', '2026-05-04 05:18:05'),
(389, 2, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":323,\"student_name\":\"M.Sidhartha\",\"email\":\"sidharthamunuguri@gmail.com\"}', '2026-05-04 05:26:53'),
(390, 2, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":324,\"student_name\":\"Arfa Begum\",\"email\":\"afoo2547@gmail.com\"}', '2026-05-04 05:39:38'),
(391, 2, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":325,\"student_name\":\"Balastu Ranadheer\",\"email\":\"balasturanadheer340@gmail.com\"}', '2026-05-04 05:55:58'),
(392, 2, 'student_deleted', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":325,\"student_name\":\"Balastu Ranadheer\"}', '2026-05-04 06:04:39'),
(393, 2, 'student_deleted', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":324,\"student_name\":\"Arfa Begum\"}', '2026-05-04 06:04:52'),
(394, 2, 'student_deleted', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":323,\"student_name\":\"M.Sidhartha\"}', '2026-05-04 06:05:06'),
(395, 46, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":326,\"student_name\":\"Lingala Rishwanth\",\"email\":\"lingalarajesh00@gmail.com\"}', '2026-05-04 06:21:49'),
(396, 46, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":327,\"student_name\":\"Ayan\",\"email\":\"mdsameer7853@gmail.com\"}', '2026-05-04 06:38:46'),
(397, 46, 'student_created', '2409:40f0:119f:5171:1903:a9d2:c394:76ac', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":328,\"student_name\":\"Sumera Nazreen\",\"email\":\"9912215042@gmail.com\"}', '2026-05-04 06:50:37'),
(398, 46, 'student_created', '2409:40f0:119f:5171:1903:a9d2:c394:76ac', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":329,\"student_name\":\"Adeeba Khanam\",\"email\":\"8008860985@gmail.com\"}', '2026-05-04 06:55:59'),
(399, 46, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":330,\"student_name\":\"Munuguri Sidhrtha\",\"email\":\"sidharthamunuguri@gmail.com\"}', '2026-05-04 07:00:02'),
(400, 46, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":331,\"student_name\":\"Fathima\",\"email\":\"ahmedsaqeer591@gmail.com\"}', '2026-05-04 07:07:18'),
(401, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":332,\"student_name\":\"Bandi  Havish\",\"email\":\"Sureshbandi22@gmail.com\"}', '2026-05-04 07:16:16'),
(402, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":333,\"student_name\":\"POLAM RISHITHA\",\"email\":\"avulasrinu351@gmail.com\"}', '2026-05-04 07:17:06'),
(403, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":334,\"student_name\":\"G . Shreesh\",\"email\":\"shreesh@gmail.com\"}', '2026-05-04 07:20:25'),
(404, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":335,\"student_name\":\"G sragvi\",\"email\":\"Sragvi@gmail.com\"}', '2026-05-04 07:22:34'),
(405, 46, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":336,\"student_name\":\"Arfa Begum\",\"email\":\"afoo2547@gmail.com\"}', '2026-05-04 07:25:47'),
(406, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":337,\"student_name\":\"Zunera Zubair\",\"email\":\"Zubairma@gmail.com\"}', '2026-05-04 07:27:29'),
(407, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":338,\"student_name\":\"Ginnela. Sirivennela\",\"email\":\"ginnela.sirivennela@gmail.com\"}', '2026-05-04 07:28:14'),
(408, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":339,\"student_name\":\"Sircilla Devansh\",\"email\":\"sircilladevansh@gmail.com\"}', '2026-05-04 07:36:27'),
(409, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":340,\"student_name\":\"BONGANI AMULYA\",\"email\":\"bonganivanitha6@gmail.com\"}', '2026-05-04 07:37:28'),
(410, 46, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":341,\"student_name\":\"Agutla Akshaya\",\"email\":\"chanduagutlachandrashekar@gmail.com\"}', '2026-05-04 07:55:12'),
(411, 93, 'student_created', '154.209.252.15', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":342,\"student_name\":\"ATTINENI RATHISHA\",\"email\":\"ATTINENIRATHISHA@GMAIL.COM\"}', '2026-05-04 08:05:36'),
(412, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":343,\"student_name\":\"MADASI SUNITHA\",\"email\":\"madasisunitha2009@gmail.com\"}', '2026-05-04 08:13:50'),
(413, 93, 'student_created', '154.209.252.15', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":344,\"student_name\":\"ATTINENI NAGALATHA\",\"email\":\"ATTINENINAGALATHA@GMAIL.COM\"}', '2026-05-04 08:18:20'),
(414, 93, 'student_created', '154.209.252.15', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":345,\"student_name\":\"SHANIGARAPU RAJESHWARI\",\"email\":\"SHANIGARAPURAJESHWARI@GMAIL.COM\"}', '2026-05-04 08:40:26'),
(415, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":346,\"student_name\":\"ThallapalliRaju\",\"email\":\"Thallapalliraju2008@gmail.com\"}', '2026-05-04 08:58:45'),
(416, 46, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":347,\"student_name\":\"Lingala Raviteja\",\"email\":\"ravitejalingala03@gmail.com\"}', '2026-05-04 09:08:07'),
(417, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":348,\"student_name\":\"Rachakonda . Jaidev\",\"email\":\"rachakondajaidev@gmail.com\"}', '2026-05-04 09:12:34'),
(418, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":349,\"student_name\":\"Chenna. vikasith\",\"email\":\"chennavikasith@gmail.com\"}', '2026-05-04 09:17:57'),
(419, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":350,\"student_name\":\"Adeema Iram\",\"email\":\"adeemairam@gmail.com\"}', '2026-05-04 09:25:36'),
(420, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":351,\"student_name\":\"Thungapalli Akshara\",\"email\":\"thungapalliakshara2010@gmail.com\"}', '2026-05-04 09:30:14'),
(421, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":352,\"student_name\":\"Erudhala koushal\",\"email\":\"KKWT73515@gmail.com\"}', '2026-05-04 09:34:02'),
(422, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":353,\"student_name\":\"Shailesh\",\"email\":\"Shailesh@gmail.com\"}', '2026-05-04 09:35:09'),
(423, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":354,\"student_name\":\"Thota Anil\",\"email\":\"thotaanil2010@gmail.com\"}', '2026-05-04 09:40:21'),
(424, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":355,\"student_name\":\"M.A . Zayan Zubair\",\"email\":\"mazayanzubair@gmail.com\"}', '2026-05-04 09:40:59'),
(425, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":356,\"student_name\":\"Ellendula Srihansith\",\"email\":\"ellendulasrihansith@gmail.com\"}', '2026-05-04 09:44:58'),
(426, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":357,\"student_name\":\"Sandaragiri harshitha\",\"email\":\"harshitha@gmail.com\"}', '2026-05-04 09:45:18'),
(427, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":358,\"student_name\":\"Rudrarapu Sri Sai Charan\",\"email\":\"srisaicharan2006@gmail.com\"}', '2026-05-04 09:49:58'),
(428, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":359,\"student_name\":\"Sandaragiri Preneeth\",\"email\":\"Sandaragiripranith@gmail.com\"}', '2026-05-04 09:50:08'),
(429, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":360,\"student_name\":\"Bekkam Hasini\",\"email\":\"bekkamhasini2009@gmail.com\"}', '2026-05-04 09:58:23'),
(430, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":361,\"student_name\":\"Elkapally Maheshwari\",\"email\":\"maheshwari2009@gmail.com\"}', '2026-05-04 10:10:14'),
(431, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":362,\"student_name\":\"Arshiya\",\"email\":\"arshiya2009@gmail.com\"}', '2026-05-04 10:19:22'),
(432, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":363,\"student_name\":\"Somodi Haritha\",\"email\":\"haritha1994@gmail.com\"}', '2026-05-04 10:27:19'),
(433, 46, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":364,\"student_name\":\"Dongari Suhas\",\"email\":\"suhasdongari@gmail.com\"}', '2026-05-04 10:32:14'),
(434, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":365,\"student_name\":\"Durgam Salma\",\"email\":\"durgamsalma2009@gmail.com\"}', '2026-05-04 10:35:36'),
(435, 46, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":366,\"student_name\":\"Gaddikoppula   Arun\",\"email\":\"gaddikoppulaarun@gmail.com\"}', '2026-05-04 10:42:24'),
(436, 144, 'student_created', '2405:201:c408:894a:99f9:4b53:a7d7:38c4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":367,\"student_name\":\"Nagapuri Sanjana\",\"email\":\"nagapurisanjana2010@gmail.com\"}', '2026-05-04 10:48:44'),
(437, 46, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":368,\"student_name\":\"Liingala  Raghu\",\"email\":\"lingalaraghu93@gmail.com\"}', '2026-05-04 10:51:56'),
(438, 46, 'student_created', '154.209.252.27', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":369,\"student_name\":\"Bachala  Sharmila\",\"email\":\"bachalasharmila@gmail.com\"}', '2026-05-04 11:01:08'),
(439, 46, 'student_created', '2409:40f0:d7:255b:f806:5774:2367:293a', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":370,\"student_name\":\"Rimsha Khanam\",\"email\":\"9398288426@gmail.com\"}', '2026-05-05 09:28:38'),
(440, 46, 'student_created', '2409:40f0:d7:255b:f806:5774:2367:293a', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":371,\"student_name\":\"Ayesha\",\"email\":\"9676053345@gmail.com\"}', '2026-05-05 09:33:22'),
(441, 46, 'student_created', '2409:40f0:122:1230:c4ca:ad67:4363:ba22', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":372,\"student_name\":\"Ayesha Tabassum\",\"email\":\"8096394115@gmail.com\"}', '2026-05-06 05:18:57'),
(442, 46, 'student_created', '2409:40f0:122:1230:c4ca:ad67:4363:ba22', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":373,\"student_name\":\"Heena Sulthana\",\"email\":\"7036785653@gmail.com\"}', '2026-05-06 05:22:56'),
(443, 144, 'student_created', '49.43.235.225', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":374,\"student_name\":\"BOLLAM RITHWIK\",\"email\":\"navaneethkumar75553@gmail.com\"}', '2026-05-06 05:52:57'),
(444, 46, 'student_created', '2409:40f0:122:1230:588d:dcb2:50a3:cc9b', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":375,\"student_name\":\"Ishrath Janhan\",\"email\":\"ishrath1905@gmail.com\"}', '2026-05-06 05:57:18'),
(445, 46, 'student_created', '2409:40f0:122:1230:588d:dcb2:50a3:cc9b', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":376,\"student_name\":\"Madeeha Khanam\",\"email\":\"9959042636@gmail.com\"}', '2026-05-06 05:59:33'),
(446, 46, 'student_created', '2409:40f0:122:1230:588d:dcb2:50a3:cc9b', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":377,\"student_name\":\"Maheen Almas\",\"email\":\"8919562741@gmail.com\"}', '2026-05-06 06:03:23'),
(447, 46, 'student_created', '2409:40f0:122:1230:c10a:196a:c753:c3a', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":378,\"student_name\":\"Sayed Ayesha Fathima\",\"email\":\"8520088654@gmail.com\"}', '2026-05-06 06:41:00'),
(448, 46, 'student_created', '2409:40f0:122:1230:1988:6e01:c7e2:d88d', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":379,\"student_name\":\"Shaik Nabeela Afreen\",\"email\":\"8497949807@gmail.com\"}', '2026-05-06 07:23:16'),
(449, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":380,\"student_name\":\"Yenjala Keerthana\",\"email\":\"bargaviyamjala@gmail.com\"}', '2026-05-06 09:45:22'),
(450, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":381,\"student_name\":\"Avunuri Varshith\",\"email\":\"avunurivarunvarshith@gmail.com\"}', '2026-05-06 10:06:07'),
(451, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":382,\"student_name\":\"Javvaji Srinidhi\",\"email\":\"javvajisrinidhi@gmail.com\"}', '2026-05-06 10:23:05'),
(452, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":382,\"student_name\":\"Javvaji Srinidhi\"}', '2026-05-06 10:28:34'),
(453, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":383,\"student_name\":\"Javvaji Srinidhi\",\"email\":\"javvajisrinidhi@gmail.com\"}', '2026-05-06 10:33:42'),
(454, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":384,\"student_name\":\"Morthad Shiva Chandana\",\"email\":\"morthadchandhu@gmail.com\"}', '2026-05-06 10:47:03'),
(455, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":385,\"student_name\":\"Shaik Afan\",\"email\":\"shaikhfaheem1110@gmail.com\"}', '2026-05-06 11:15:43'),
(456, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":386,\"student_name\":\"Myakala Kruthik sai\",\"email\":\"mkruthiksai@gmail.com\"}', '2026-05-06 11:26:55'),
(457, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":387,\"student_name\":\"Padakanti Govardhan\",\"email\":\"padakanti@gmail.com\"}', '2026-05-06 11:35:18'),
(458, 46, 'student_created', '106.215.168.254', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":388,\"student_name\":\"Mohammed Ubaid\",\"email\":\"8185882927@gmail.com\"}', '2026-05-06 13:13:48'),
(459, 46, 'student_created', '106.215.168.254', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":389,\"student_name\":\"Afifa Tahreen\",\"email\":\"9949256822@gmail.com\"}', '2026-05-06 13:16:38'),
(460, 46, 'student_created', '106.215.168.254', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":390,\"student_name\":\"Zuha Kauser\",\"email\":\"7032691125@gmail.com\"}', '2026-05-06 13:19:59'),
(461, 46, 'student_created', '2401:4900:9772:9ac7:e0:6f64:9f8a:873f', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":391,\"student_name\":\"Jella Keerthana\",\"email\":\"jellashankar824@gmail.com\"}', '2026-05-06 16:05:23'),
(462, 46, 'student_created', '2401:4900:9772:9ac7:e0:6f64:9f8a:873f', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":392,\"student_name\":\"Mudugu Shruthi\",\"email\":\"shruthimudugu@gmail.com\"}', '2026-05-06 16:17:13'),
(463, 46, 'student_created', '2401:4900:9772:9ac7:e0:6f64:9f8a:873f', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":393,\"student_name\":\"Bachala Mahimalatha\",\"email\":\"mahimabachala@gmail.com\"}', '2026-05-06 16:34:03'),
(464, 46, 'student_created', '2401:4900:9772:9ac7:e0:6f64:9f8a:873f', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":394,\"student_name\":\"Faraina\",\"email\":\"gulamnabi@gmail.com\"}', '2026-05-06 16:46:35'),
(465, 46, 'student_created', '2401:4900:9772:9ac7:1839:7933:c2d9:c967', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":395,\"student_name\":\"Afshan Mahreen\",\"email\":\"mahreenafshan96@gmail.com\"}', '2026-05-06 17:14:15'),
(466, 46, 'student_created', '2401:4900:9785:436b:205a:2000:8755:e6b', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":396,\"student_name\":\"Jadi Tejashwini\",\"email\":\"jaditajashwini@gmail.com\"}', '2026-05-06 23:28:59'),
(467, 46, 'student_created', '2401:4900:9785:436b:205a:2000:8755:e6b', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":397,\"student_name\":\"Shebbe Meharaj\",\"email\":\"shebbemeeraj@gmail.com\"}', '2026-05-06 23:38:19'),
(468, 46, 'student_created', '2401:4900:9785:436b:205a:2000:8755:e6b', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":398,\"student_name\":\"Nisha Firdose\",\"email\":\"inayathshaik1226@gmail.com\"}', '2026-05-06 23:51:55'),
(469, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":399,\"student_name\":\"Shaik Ayaan\",\"email\":\"9985077972@gmail.com\"}', '2026-05-07 02:41:26'),
(470, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":400,\"student_name\":\"Abdul Ames\",\"email\":\"9502893055@gmail.com\"}', '2026-05-07 02:47:46'),
(471, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":401,\"student_name\":\"Abdul Afan\",\"email\":\"9059656848@gmail.com\"}', '2026-05-07 02:51:04'),
(472, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":402,\"student_name\":\"Shaik Nawab\",\"email\":\"7780493439@gmail.com\"}', '2026-05-07 02:54:23'),
(473, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":403,\"student_name\":\"Sumera Sulthana\",\"email\":\"9440766481@gmai.com\"}', '2026-05-07 02:57:44'),
(474, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":404,\"student_name\":\"Shaik Ayan\",\"email\":\"7729803585@gmail.com\"}', '2026-05-07 03:00:46'),
(475, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":405,\"student_name\":\"Ataullah Khan\",\"email\":\"7659892039@gmail.com\"}', '2026-05-07 03:03:53'),
(476, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":406,\"student_name\":\"Khaja Rehan Khan\",\"email\":\"9963151026@gmail.com\"}', '2026-05-07 03:06:48'),
(477, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":407,\"student_name\":\"Reema Khanam\",\"email\":\"9866482272@gmail.com\"}', '2026-05-07 03:09:33'),
(478, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":408,\"student_name\":\"Mohammad Esa Khana\",\"email\":\"9491179177@gmail.com\"}', '2026-05-07 03:12:38'),
(479, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":409,\"student_name\":\"Mohammed Abdul Gaffar\",\"email\":\"9949125402@gmail.com\"}', '2026-05-07 03:16:13'),
(480, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":410,\"student_name\":\"Mohammad Shaheed\",\"email\":\"9441983904@gmail.com\"}', '2026-05-07 03:19:09'),
(481, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":411,\"student_name\":\"Mohammed   Shoyab\",\"email\":\"8341263904@gmail.com\"}', '2026-05-07 03:22:08'),
(482, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":412,\"student_name\":\"Mohammed  Imran Pasha\",\"email\":\"9959371849@gmail.com\"}', '2026-05-07 03:25:19'),
(483, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":413,\"student_name\":\"Mohammed  Naseer uddin\",\"email\":\"9866702107@gmail.com\"}', '2026-05-07 03:28:11'),
(484, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":414,\"student_name\":\"Saniya\",\"email\":\"9381681756@gmail.com\"}', '2026-05-07 03:30:57'),
(485, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":415,\"student_name\":\"Abdul Siraj\",\"email\":\"8367042067@gmail.com\"}', '2026-05-07 03:33:29'),
(486, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":416,\"student_name\":\"Abdul Najmus Saquib\",\"email\":\"9505216926@gmail.com\"}', '2026-05-07 03:36:08'),
(487, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":417,\"student_name\":\"Mohammad Ateeb Hussain\",\"email\":\"7382477486@gmail.com\"}', '2026-05-07 03:38:45'),
(488, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":418,\"student_name\":\"Mushahir Ahmed  Khan\",\"email\":\"8142248768@gmail.com\"}', '2026-05-07 03:42:14'),
(489, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":419,\"student_name\":\"Mohammad Soni Harshiya\",\"email\":\"8179040098@gmail.com\"}', '2026-05-07 03:45:21'),
(490, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":420,\"student_name\":\"Shaik Adnan\",\"email\":\"9704140803@gmail.com\"}', '2026-05-07 03:47:49'),
(491, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":421,\"student_name\":\"Shaik Aves\",\"email\":\"9347379766@gmail.com\"}', '2026-05-07 03:50:10'),
(492, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":422,\"student_name\":\"Shaik Irfan\",\"email\":\"7997546413@gmail.com\"}', '2026-05-07 03:52:30'),
(493, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":423,\"student_name\":\"Ayesh Safa Raheem\",\"email\":\"9441103346@gmail.com\"}', '2026-05-07 03:55:05'),
(494, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":424,\"student_name\":\"Shayeqa\",\"email\":\"9640870208@gmail.com\"}', '2026-05-07 04:01:27'),
(495, 46, 'student_created', '2401:4900:8fce:83c6:2cdf:6e46:b094:f946', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":425,\"student_name\":\"Shaik Sadhiq\",\"email\":\"9908987525@gmail.com\"}', '2026-05-07 04:04:16'),
(496, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":426,\"student_name\":\"Adlagatta Pranavi\",\"email\":\"sureshadlagatta64@gmail.com\"}', '2026-05-07 09:47:37'),
(497, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":427,\"student_name\":\"Shaik Amaan\",\"email\":\"shaikamanshaikaman091@gmail.com\"}', '2026-05-07 10:18:44'),
(498, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":428,\"student_name\":\"Amberi Vikhyath\",\"email\":\"amberivijaykumar@gmail.com\"}', '2026-05-08 05:43:10'),
(499, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":429,\"student_name\":\"Amberi Hariharan Teja\",\"email\":\"vijayswetha969@gmail.com\"}', '2026-05-08 05:55:03'),
(500, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":430,\"student_name\":\"MD Arfath\",\"email\":\"mohdateeq8008@gmail.com\"}', '2026-05-08 06:18:08'),
(501, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":431,\"student_name\":\"MA Zayan Zubair\",\"email\":\"zubairma123@gmail.com\"}', '2026-05-08 09:29:21'),
(502, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":432,\"student_name\":\"Zunera Zubair\",\"email\":\"zunerazubair@gmail.com\"}', '2026-05-08 09:45:53'),
(503, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":433,\"student_name\":\"Rapolu Uddish\",\"email\":\"rapoluuddish01@gmail.com\"}', '2026-05-08 10:00:20'),
(504, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":434,\"student_name\":\"Rapolu Uddiran\",\"email\":\"rapoluuddiran02@gmail.com\"}', '2026-05-08 10:11:27'),
(505, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":435,\"student_name\":\"Guddeti Lathika\",\"email\":\"9441782392@gmail.com\"}', '2026-05-09 07:26:46'),
(506, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":436,\"student_name\":\"Pothu Jashwanth\",\"email\":\"pothujashwanth@gmail.com\"}', '2026-05-09 07:27:41'),
(507, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":437,\"student_name\":\"B Sridhar\",\"email\":\"bodasridhar23@gmail.com\"}', '2026-05-09 09:22:52'),
(508, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":438,\"student_name\":\"Avunuri Srivastav\",\"email\":\"avunuripraveen@gmail.com\"}', '2026-05-09 09:27:25'),
(509, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":439,\"student_name\":\"Avunuri Hashwanth\",\"email\":\"9652648982@gmail.com\"}', '2026-05-09 10:55:58'),
(510, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":440,\"student_name\":\"Ponnam Harshith Goud\",\"email\":\"8688540148@gmail.com\"}', '2026-05-09 11:15:05'),
(511, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":441,\"student_name\":\"Korutla Deekshith\",\"email\":\"9440212294@gmail.com\"}', '2026-05-09 11:24:14'),
(512, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":442,\"student_name\":\"Kalagiri Varshini Reddy\",\"email\":\"9949860316@gmail.com\"}', '2026-05-09 11:33:30'),
(513, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":443,\"student_name\":\"Shifa maheen\",\"email\":\"malateef233@gmail.com\"}', '2026-05-11 07:14:40'),
(514, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":444,\"student_name\":\"Mohammed Moosa Ahmed\",\"email\":\"sm166087@gmail.com\"}', '2026-05-11 07:24:13'),
(515, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":445,\"student_name\":\"Sunke Prathiksha\",\"email\":\"sunkeprathiksha@gmail.com\"}', '2026-05-11 07:34:38'),
(516, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":446,\"student_name\":\"Komire Mani Deekshith\",\"email\":\"komerahanmanthu@gmail.com\"}', '2026-05-11 07:46:16'),
(517, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":447,\"student_name\":\"Milkuri Akshara\",\"email\":\"milkurirambabu25@gmail.com\"}', '2026-05-11 08:15:22'),
(518, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":448,\"student_name\":\"Pandena Rohith\",\"email\":\"pandenarohith128@gmail.com\"}', '2026-05-11 08:34:16');
INSERT INTO `security_activity_logs` (`id`, `user_id`, `action`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES
(519, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":449,\"student_name\":\"Mangalarapu  Arshith\",\"email\":\"manglarapuvarshithvarshith@gmail.com\"}', '2026-05-11 08:46:58'),
(520, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":450,\"student_name\":\"Erra Akshara\",\"email\":\"aksharaerra2005425@gmail.com\"}', '2026-05-11 08:57:18'),
(521, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":451,\"student_name\":\"Siliveri Raghavendra\",\"email\":\"r02408636@gmail.com\"}', '2026-05-11 09:09:02'),
(522, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":452,\"student_name\":\"Munuguri Ravya\",\"email\":\"ramumunuguri133@gmail.com\"}', '2026-05-11 09:32:20'),
(523, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":453,\"student_name\":\"Mohammed  Anas Tayyub\",\"email\":\"shaikana827@gmail.com\"}', '2026-05-11 09:40:06'),
(524, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":454,\"student_name\":\"Samperla  Harshith\",\"email\":\"rathnaiahsamperla@gmail.com\"}', '2026-05-11 09:49:03'),
(525, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":455,\"student_name\":\"Nadimatla Varshini\",\"email\":\"nidmatlarajendhar@gmail.com\"}', '2026-05-11 09:57:36'),
(526, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":456,\"student_name\":\"Suddala  Meghana\",\"email\":\"suddalameghana175@gmail.com\"}', '2026-05-11 10:07:24'),
(527, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":457,\"student_name\":\"Sidra Rusheen\",\"email\":\"ahmedmohammad9492@gmail.com\"}', '2026-05-11 10:15:13'),
(528, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":458,\"student_name\":\"Bolumalla Vaishnavi\",\"email\":\"8790133306@gmail.com\"}', '2026-05-11 10:19:16'),
(529, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":459,\"student_name\":\"K0oduri Ramya\",\"email\":\"kodurigangadhar20@gmail.com\"}', '2026-05-11 10:36:04'),
(530, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":460,\"student_name\":\"Thokala Bharath Chandra\",\"email\":\"thokalaBharathChandra@gmail.com\"}', '2026-05-11 10:41:59'),
(531, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":461,\"student_name\":\"Jobha Fatima\",\"email\":\"6302696771@gmail.com\"}', '2026-05-11 10:43:18'),
(532, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":462,\"student_name\":\"Nivarti Saichandana\",\"email\":\"9010082835@gmail.com\"}', '2026-05-11 10:49:15'),
(533, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":463,\"student_name\":\"Kondra Bhavana\",\"email\":\"6304576024@gmail.com\"}', '2026-05-11 10:56:50'),
(534, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":464,\"student_name\":\"Turaga Karan Reddy\",\"email\":\"ravikumarchari78@gmail.com\"}', '2026-05-11 11:21:07'),
(535, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":465,\"student_name\":\"Ruthu Pravasthi\",\"email\":\"RuthuPravasthi@gmail.com\"}', '2026-05-11 11:38:27'),
(536, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":466,\"student_name\":\"Thokala Goutham Chandra\",\"email\":\"9000363197@gmail.com\"}', '2026-05-11 11:47:42'),
(537, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":467,\"student_name\":\"Mengu Harshapriya\",\"email\":\"mukeshmengu4907@gmail.com\"}', '2026-05-12 05:03:45'),
(538, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":468,\"student_name\":\"Chiliveri pranavi\",\"email\":\"9391779377@gmail.com\"}', '2026-05-12 05:12:22'),
(539, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":469,\"student_name\":\"Gaddam Vaishnavi\",\"email\":\"9014005963@gmail.com\"}', '2026-05-12 05:38:42'),
(540, 46, 'student_created', '2409:40f0:3c:1efb:acae:29fe:459a:8eca', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 Edg/147.0.0.0', '{\"student_id\":470,\"student_name\":\"GADUPU HARINI\",\"email\":\"9515614931@gmail.com\"}', '2026-05-12 05:59:59'),
(541, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":471,\"student_name\":\"Gargula  Nakshathra\",\"email\":\"gsrinivas1673@gmail.com\"}', '2026-05-12 06:39:13'),
(542, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":472,\"student_name\":\"Mohammed Rayyan  Khan\",\"email\":\"7729047624@gmail.com\"}', '2026-05-12 06:58:47'),
(543, 93, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"student_id\":473,\"student_name\":\"ISRAA UDDIN\",\"email\":\"ISRAAUDDIN@GMAIL.COM\"}', '2026-05-12 07:03:32'),
(544, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":474,\"student_name\":\"Velpula Srivalli\",\"email\":\"7997634518@gmail.com\"}', '2026-05-12 07:07:59'),
(545, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":475,\"student_name\":\"Banavath  Kalyani\",\"email\":\"banavathambaji04w@gmail.com\"}', '2026-05-12 07:28:31'),
(546, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":476,\"student_name\":\"Pambala  Anshika\",\"email\":\"rajeshwarpambala3@gmail.com\"}', '2026-05-12 07:37:26'),
(547, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":477,\"student_name\":\"Mamidipelli Hemasri\",\"email\":\"rmamidipelli8@gmail.com\"}', '2026-05-12 09:22:00'),
(548, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":478,\"student_name\":\"Bathula Bhuvaneshwari\",\"email\":\"bathulabhuvaneshwari37@gmail.com\"}', '2026-05-12 09:29:13'),
(549, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":479,\"student_name\":\"Neha\",\"email\":\"9440131336@gmail.com\"}', '2026-05-12 10:02:35'),
(550, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":480,\"student_name\":\"Chettipelliy   Vaishali\",\"email\":\"9959100349@gmail.com\"}', '2026-05-12 10:10:51'),
(551, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":481,\"student_name\":\"Jannarapu  Shruthi\",\"email\":\"9100389156@gmail.com\"}', '2026-05-12 10:20:54'),
(552, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":482,\"student_name\":\"Munuguri  Neelavathi\",\"email\":\"9704453924@gmail.com\"}', '2026-05-12 10:30:21'),
(553, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":483,\"student_name\":\"Nasrin\",\"email\":\"9705068792@gmail.com\"}', '2026-05-12 10:49:16'),
(554, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":484,\"student_name\":\"Adiba\",\"email\":\"azlanshaik9777@gmail.com\"}', '2026-05-12 10:58:09'),
(555, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":485,\"student_name\":\"Gajam Abhinav\",\"email\":\"9391593915@gmail.com\"}', '2026-05-13 04:40:16'),
(556, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":486,\"student_name\":\"Sriramula Sushanth\",\"email\":\"vandhanagnani@gmail.com\"}', '2026-05-13 05:42:26'),
(557, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":487,\"student_name\":\"Gogula Sravanthi\",\"email\":\"kishangogula54@gmail.com\"}', '2026-05-13 06:41:15'),
(558, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":488,\"student_name\":\"Betthapu Raviteja\",\"email\":\"ravitejabetthapu@gmail.com\"}', '2026-05-13 06:59:31'),
(559, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":489,\"student_name\":\"Bollaveni Nishith Kumar\",\"email\":\"nishithmudhiraj12@gmail.com\"}', '2026-05-13 07:12:46'),
(560, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":490,\"student_name\":\"Surukanti Sukruth\",\"email\":\"9550891916@gmail.com\"}', '2026-05-14 04:50:07'),
(561, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":491,\"student_name\":\"Surakanti Sannihitha\",\"email\":\"8106873530@gmail.com\"}', '2026-05-14 04:58:52'),
(562, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":492,\"student_name\":\"Surakanti Anvika\",\"email\":\"9550177224@gmail.com\"}', '2026-05-14 05:07:40'),
(563, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":493,\"student_name\":\"Thota Dhanusri\",\"email\":\"9866834277@gmail.com\"}', '2026-05-14 05:18:22'),
(564, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":494,\"student_name\":\"Thota Deepthisri\",\"email\":\"7680957347@gmail.com\"}', '2026-05-14 05:26:57'),
(565, 46, 'student_created', '45.127.57.162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '{\"student_id\":495,\"student_name\":\"SHANIGARAPU CHARAN\",\"email\":\"9705165470@GMAIL.COM\"}', '2026-05-14 08:36:18'),
(566, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":496,\"student_name\":\"Chikati Prabhas\",\"email\":\"chprabhas111@gmail.com\"}', '2026-05-14 10:05:53'),
(567, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":497,\"student_name\":\"Rafiya Sultana\",\"email\":\"7386831870@gmail.com\"}', '2026-05-15 05:11:00'),
(568, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":498,\"student_name\":\"Dyavanapelly Mokshith\",\"email\":\"9949552717@gmail.com\"}', '2026-05-15 05:24:58'),
(569, 2, 'student_deleted', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":498,\"student_name\":\"Dyavanapelly Mokshith\"}', '2026-05-15 05:26:08'),
(570, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":499,\"student_name\":\"Mittapally Shanvi\",\"email\":\"9618286506@gmail.com\"}', '2026-05-15 05:46:00'),
(571, 2, 'student_created', '103.224.154.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":500,\"student_name\":\"Kondlepu Deekshitha\",\"email\":\"9949702739@gmail.com\"}', '2026-05-15 05:58:47'),
(572, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":501,\"student_name\":\"SHAIK IRFANODDIN\",\"email\":\"shaikirfanoddin506@gmail.com\"}', '2026-05-15 07:48:38'),
(573, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":502,\"student_name\":\"MD.SUFIYAAN MOHIDDIN\",\"email\":\"mdsufiyaan652@gmail.com\"}', '2026-05-15 07:51:37'),
(574, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":503,\"student_name\":\"AYESHA ALMAAS\",\"email\":\"ayeshaalmaasgn491@gmail.com\"}', '2026-05-15 08:04:59'),
(575, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":504,\"student_name\":\"NAZIMA REHA\",\"email\":\"nazimareha490@gmail.com\"}', '2026-05-15 08:13:53'),
(576, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":505,\"student_name\":\"TANIYATH RIMSHA\",\"email\":\"taniyathrimsha050@gmail.com\"}', '2026-05-15 08:18:36'),
(577, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":506,\"student_name\":\"SANIYA SULTHANA\",\"email\":\"saniyasulthana003@gmail.com\"}', '2026-05-15 08:22:05'),
(578, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":507,\"student_name\":\"MD FARJANA\",\"email\":\"mdfarjana601@gmail.com\"}', '2026-05-15 08:26:47'),
(579, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":508,\"student_name\":\"SADIYA SHABNAM\",\"email\":\"sadiyashabnam731@gmail.com\"}', '2026-05-15 08:31:28'),
(580, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":509,\"student_name\":\"MD.SUNAINA SADAF\",\"email\":\"mdsunainasadaf651@gmail.com\"}', '2026-05-15 08:37:54'),
(581, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":510,\"student_name\":\"SIMRAN UNNISA\",\"email\":\"simranunnisa827@gmail.com\"}', '2026-05-15 08:45:28'),
(582, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":511,\"student_name\":\"RUHIT FARHAN\",\"email\":\"ruhitfarhan884@gmail.com\"}', '2026-05-15 08:49:16'),
(583, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":512,\"student_name\":\"MD.SAIF ALI\",\"email\":\"mdsaifali857@gmail.com\"}', '2026-05-15 08:53:08'),
(584, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":513,\"student_name\":\"MD.FARDEEN KHAN\",\"email\":\"mdfardeenkhan665@gmail.com\"}', '2026-05-15 08:58:12'),
(585, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":514,\"student_name\":\"MD.AJMAL PASHA\",\"email\":\"mdajmalpasha024@gmail.com\"}', '2026-05-15 09:03:10'),
(586, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":515,\"student_name\":\"MD.FARROQ AHMED\",\"email\":\"mdfarroqahmed794@gmail.com\"}', '2026-05-15 09:07:19'),
(587, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":516,\"student_name\":\"MD.SHOYAB ALI\",\"email\":\"mdshoyabali586@gmail.com\"}', '2026-05-15 09:12:02'),
(588, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":517,\"student_name\":\"MD.AFROZE\",\"email\":\"mdafroze521@gmail.com\"}', '2026-05-15 09:17:04'),
(589, 144, 'student_created', '49.43.235.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', '{\"student_id\":518,\"student_name\":\"MD. AYAAN\",\"email\":\"mdayaan532@gmail.com\"}', '2026-05-15 09:28:16');

-- --------------------------------------------------------

--
-- Table structure for table `self_healing_logs`
--

CREATE TABLE `self_healing_logs` (
  `id` int(11) NOT NULL,
  `issue_detected` text DEFAULT NULL,
  `action_taken` varchar(255) DEFAULT NULL COMMENT 'Clear Cache, Restart Service, Database Re-index',
  `success_rate` decimal(5,2) DEFAULT NULL,
  `healed_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `singularity_autopilot_config`
--

CREATE TABLE `singularity_autopilot_config` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `feature_name` varchar(100) DEFAULT NULL COMMENT 'Automatic_Attendance, Fee_Reminders, AI_Scheduling',
  `is_enabled` tinyint(1) DEFAULT 1,
  `last_autopilot_action` text DEFAULT NULL,
  `last_action_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `smart_procurement_requests`
--

CREATE TABLE `smart_procurement_requests` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `current_stock` int(11) DEFAULT NULL,
  `predicted_burn_rate` decimal(10,2) DEFAULT NULL COMMENT 'Items per day',
  `suggested_order_qty` int(11) DEFAULT NULL,
  `market_best_price` decimal(15,2) DEFAULT NULL,
  `status` enum('draft','approved','ordered','received') DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `designation` varchar(50) NOT NULL,
  `department` varchar(50) DEFAULT NULL,
  `mobile` varchar(15) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `staff_role` enum('teacher','accountant','librarian','receptionist','other') DEFAULT 'teacher',
  `join_date` date DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT 0.00,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `gender` varchar(20) DEFAULT NULL,
  `qualification` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `aadhaar_no` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_attendance`
--

CREATE TABLE `staff_attendance` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('present','absent','leave') DEFAULT 'present',
  `remark` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_retention_risk_logs`
--

CREATE TABLE `staff_retention_risk_logs` (
  `id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `risk_level` enum('low','medium','high','critical') DEFAULT 'low',
  `risk_factors` text DEFAULT NULL COMMENT 'Workload, Satisfaction, Market_Value',
  `suggested_retention_action` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `section_id` int(11) DEFAULT NULL,
  `admission_no` varchar(50) DEFAULT NULL,
  `gr_no` varchar(50) DEFAULT NULL,
  `franchise_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `batch_id` int(11) DEFAULT NULL,
  `admission_date` date DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `student_name` varchar(150) NOT NULL,
  `dob` date DEFAULT NULL,
  `father_name` varchar(150) DEFAULT NULL,
  `mother_name` varchar(150) DEFAULT NULL,
  `guardian_name` varchar(150) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `guardian_contact` varchar(20) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `blood_group` varchar(32) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `religion` varchar(100) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `marital_status` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `post` varchar(150) DEFAULT NULL,
  `district` varchar(150) DEFAULT NULL,
  `state` varchar(150) DEFAULT NULL,
  `pin_code` varchar(15) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `id_proof_type` varchar(100) DEFAULT NULL,
  `id_proof_number` varchar(150) DEFAULT NULL,
  `qualification` varchar(150) DEFAULT NULL,
  `occupation` varchar(150) DEFAULT NULL,
  `inquiry_source` varchar(150) DEFAULT NULL,
  `introducer_name` varchar(150) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `document_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`document_paths`)),
  `marksheet_path` varchar(255) DEFAULT NULL,
  `certificate_path` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `batch_start_date` date DEFAULT NULL,
  `batch_end_date` date DEFAULT NULL,
  `id_card_timing` varchar(120) DEFAULT NULL,
  `id_card_path` varchar(255) DEFAULT NULL,
  `biometric_id` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_attendance`
--

CREATE TABLE `student_attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('present','absent','leave') NOT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_attendance`
--

INSERT INTO `student_attendance` (`id`, `student_id`, `course_id`, `attendance_date`, `status`, `remarks`, `created_at`) VALUES
(1, 54, 3, '2026-03-22', 'present', NULL, '2026-03-22 07:05:16'),
(2, 55, 3, '2026-03-22', 'absent', NULL, '2026-03-22 07:05:16'),
(3, 42, 1, '2026-03-22', 'present', NULL, '2026-03-22 07:05:16'),
(4, 54, 3, '2026-03-20', 'present', NULL, '2026-03-22 07:05:30'),
(5, 55, 3, '2026-03-20', 'present', NULL, '2026-03-22 07:05:30'),
(6, 42, 1, '2026-03-20', 'present', NULL, '2026-03-22 07:05:30'),
(13, 54, 3, '2026-03-21', 'present', NULL, '2026-03-22 08:17:42'),
(14, 55, 3, '2026-03-21', 'absent', NULL, '2026-03-22 08:17:42'),
(15, 42, 1, '2026-03-21', 'present', NULL, '2026-03-22 08:17:42'),
(16, 42, NULL, '2026-03-22', 'absent', NULL, '2026-03-22 08:59:25');

-- --------------------------------------------------------

--
-- Table structure for table `student_batches`
--

CREATE TABLE `student_batches` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `franchise_id` int(11) NOT NULL DEFAULT 1,
  `name` varchar(150) NOT NULL,
  `max_students` int(11) NOT NULL DEFAULT 30,
  `certification_track` varchar(40) NOT NULL DEFAULT 'private',
  `scheme_reference` varchar(180) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_batches`
--

INSERT INTO `student_batches` (`id`, `school_id`, `franchise_id`, `name`, `max_students`, `certification_track`, `scheme_reference`, `created_at`) VALUES
(1, 1, 1, 'Digital Marketing-Minority Corporation-1', 30, 'private', NULL, '2026-04-21 10:01:46'),
(2, 1, 1, 'Other', 30, 'private', NULL, '2026-04-21 10:28:51'),
(3, 3, 5, 'First Batch', 30, 'private', NULL, '2026-04-25 06:18:58'),
(4, 3, 5, 'Summer Batch 2026', 100, 'private', NULL, '2026-04-25 07:22:48'),
(5, 3, 5, 'Minority Tally-1', 30, 'state_minority_gov', 'Monority tally-1', '2026-04-25 07:41:00'),
(6, 3, 5, 'Minority Tally 2', 30, 'state_minority_gov', 'Minority Tally 2', '2026-04-25 07:41:29'),
(7, 3, 5, 'Minority Digital Marketing-1', 30, 'private', NULL, '2026-04-25 07:41:51'),
(8, 4, 6, 'PGDCA APR2026', 30, 'private', NULL, '2026-04-25 08:26:07'),
(9, 1, 1, 'summer batch', 100, 'private', NULL, '2026-04-26 05:57:38'),
(10, 1, 1, 'Summer', 30, 'private', NULL, '2026-04-28 09:48:31'),
(11, 8, 10, 'SUMMER TALLY', 30, 'private', NULL, '2026-04-29 06:04:25'),
(12, 8, 10, 'MINORITIES TALLY TRAINING', 30, 'state_minority_gov', NULL, '2026-04-29 06:04:47'),
(13, 7, 9, 'SUMMER', 30, 'private', NULL, '2026-04-29 07:52:35'),
(14, 6, 8, 'SRCL', 30, 'private', NULL, '2026-04-30 04:23:42'),
(15, 8, 10, 'SUMMER PGDCA', 30, 'private', NULL, '2026-04-30 08:53:40'),
(16, 8, 10, 'SUMMER KIDS', 30, 'private', NULL, '2026-04-30 08:55:41'),
(17, 1, 1, 'Digital Marketing-1', 30, 'state_minority_gov', NULL, '2026-04-30 10:34:55'),
(18, 1, 1, 'Digital Marketing-2', 30, 'state_minority_gov', NULL, '2026-04-30 10:35:07'),
(19, 1, 1, 'Tally Accounts-01', 30, 'state_minority_gov', NULL, '2026-04-30 10:35:35'),
(20, 1, 1, 'Summer Kids Camp', 100, 'private', NULL, '2026-05-02 09:27:46'),
(21, 7, 9, 'SUMMER BATCH', 100, 'private', NULL, '2026-05-04 07:36:34'),
(23, 8, 10, 'MINORITIES FIRE AND SAFETY TRAINING', 30, 'private', NULL, '2026-05-15 07:35:24'),
(26, 8, 10, 'FIRE AND SAFETY TRAINING', 30, 'state_minority_gov', NULL, '2026-05-15 07:37:03');

-- --------------------------------------------------------

--
-- Table structure for table `student_batch_memberships`
--

CREATE TABLE `student_batch_memberships` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL DEFAULT 1,
  `student_id` int(11) NOT NULL,
  `batch_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_batch_memberships`
--

INSERT INTO `student_batch_memberships` (`id`, `franchise_id`, `student_id`, `batch_id`, `created_at`) VALUES
(1, 1, 109, 2, '2026-04-23 17:14:44'),
(2, 1, 110, 1, '2026-04-23 17:14:44'),
(3, 1, 111, 1, '2026-04-23 17:14:44'),
(4, 1, 112, 2, '2026-04-23 17:14:44'),
(5, 1, 113, 2, '2026-04-23 17:14:44'),
(6, 1, 114, 2, '2026-04-23 17:14:44'),
(7, 1, 115, 2, '2026-04-23 17:14:44'),
(8, 1, 116, 2, '2026-04-23 17:14:44'),
(9, 1, 117, 2, '2026-04-23 17:14:44'),
(10, 1, 118, 2, '2026-04-23 17:14:44'),
(11, 1, 119, 2, '2026-04-23 17:14:44'),
(12, 1, 120, 2, '2026-04-23 17:14:44');

-- --------------------------------------------------------

--
-- Table structure for table `student_behavioral_profiles`
--

CREATE TABLE `student_behavioral_profiles` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `cognitive_score` int(11) DEFAULT NULL COMMENT 'Scale 1-100',
  `social_score` int(11) DEFAULT NULL,
  `emotional_score` int(11) DEFAULT NULL,
  `career_affinity` varchar(100) DEFAULT NULL,
  `ai_recommendation` text DEFAULT NULL,
  `last_updated` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_certificates`
--

CREATE TABLE `student_certificates` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `certificate_number` varchar(120) NOT NULL,
  `serial_number` varchar(50) DEFAULT NULL,
  `certificate_title` varchar(255) NOT NULL,
  `status` enum('issued','revoked','expired','pending') DEFAULT 'issued',
  `grade` varchar(20) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `approval_status` enum('pending','approved','rejected') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_enquiries`
--

CREATE TABLE `student_enquiries` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `franchise_id` int(11) NOT NULL,
  `student_name` varchar(255) NOT NULL,
  `father_name` varchar(255) NOT NULL,
  `mobile_number` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `interested_course` varchar(255) NOT NULL,
  `enquiry_status` enum('Enquiry','Follow-up','Coming Later','Not Interested','Joined') NOT NULL DEFAULT 'Enquiry',
  `remarks` text DEFAULT NULL,
  `enquiry_date` date NOT NULL,
  `follow_up_date` date DEFAULT NULL,
  `counselor_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_exam_attempts`
--

CREATE TABLE `student_exam_attempts` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `exam_result_id` int(11) NOT NULL,
  `exam_paper_id` int(11) NOT NULL,
  `answers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`answers`)),
  `marks_scored` int(11) NOT NULL DEFAULT 0,
  `total_marks` int(11) NOT NULL DEFAULT 0,
  `percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `status` enum('in_progress','submitted') NOT NULL DEFAULT 'submitted',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_exam_results`
--

CREATE TABLE `student_exam_results` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `exam_paper_id` int(11) DEFAULT NULL,
  `exam_title` varchar(255) NOT NULL,
  `total_marks` int(11) NOT NULL DEFAULT 100,
  `marks_scored` int(11) NOT NULL DEFAULT 0,
  `theory_marks` int(11) NOT NULL DEFAULT 0,
  `practical_marks` int(11) DEFAULT NULL,
  `total_marks_combined` int(11) NOT NULL DEFAULT 0,
  `percentage` decimal(5,2) DEFAULT 0.00,
  `grade` varchar(20) DEFAULT NULL,
  `result_status` enum('passed','failed','absent','pending') DEFAULT 'pending',
  `attempt_date` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `final_theory_marks` int(11) DEFAULT NULL,
  `final_practical_marks` int(11) DEFAULT NULL,
  `is_marks_locked` tinyint(1) DEFAULT 0,
  `unlock_until` datetime DEFAULT NULL,
  `certificate_approval_status` enum('pending','approved') DEFAULT 'pending',
  `certificate_submitted_at` datetime DEFAULT NULL,
  `certificate_approved_at` datetime DEFAULT NULL,
  `certificate_issue_locked` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_fee_installments`
--

CREATE TABLE `student_fee_installments` (
  `id` int(11) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `installment_no` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `due_date` date NOT NULL,
  `paid_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('pending','partial','paid') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_fee_installments`
--

INSERT INTO `student_fee_installments` (`id`, `franchise_id`, `student_id`, `installment_no`, `amount`, `due_date`, `paid_amount`, `status`, `created_at`) VALUES
(1, 1, 55, 1, 1666.67, '2026-04-21', 0.00, 'pending', '2026-03-21 14:02:40'),
(2, 1, 55, 2, 1666.67, '2026-05-21', 0.00, 'pending', '2026-03-21 14:02:40'),
(3, 1, 55, 3, 1666.67, '2026-06-21', 0.00, 'pending', '2026-03-21 14:02:40'),
(4, 1, 72, 1, 833.33, '2026-04-30', 833.33, 'paid', '2026-03-31 11:03:14'),
(5, 1, 72, 2, 833.33, '2026-05-31', 833.33, 'paid', '2026-03-31 11:03:14'),
(6, 1, 72, 3, 833.33, '2026-06-30', 833.33, 'paid', '2026-03-31 11:03:14'),
(7, 1, 70, 1, 833.33, '2026-04-30', 833.33, 'paid', '2026-03-31 11:06:26'),
(8, 1, 70, 2, 833.33, '2026-05-31', 833.33, 'paid', '2026-03-31 11:06:26'),
(9, 1, 70, 3, 833.33, '2026-06-30', 833.33, 'paid', '2026-03-31 11:06:26'),
(10, 1, 61, 1, 1000.00, '2026-05-01', 1000.00, 'paid', '2026-04-01 14:23:54'),
(11, 1, 61, 2, 1000.00, '2026-06-01', 500.00, 'paid', '2026-04-01 14:23:54'),
(12, 1, 61, 3, 1000.00, '2026-07-01', 0.00, 'pending', '2026-04-01 14:23:54'),
(13, 1, 73, 1, 1000.00, '2026-05-02', 1000.00, 'paid', '2026-04-02 06:49:30'),
(14, 1, 73, 2, 1000.00, '2026-06-02', 1000.00, 'paid', '2026-04-02 06:49:30'),
(15, 1, 73, 3, 1000.00, '2026-07-02', 1000.00, 'paid', '2026-04-02 06:49:30'),
(16, 1, 71, 1, 833.33, '2026-05-02', 833.33, 'paid', '2026-04-02 06:52:16'),
(17, 1, 71, 2, 833.33, '2026-06-02', 833.33, 'paid', '2026-04-02 06:52:16'),
(18, 1, 71, 3, 833.33, '2026-07-02', 833.33, 'paid', '2026-04-02 06:52:16'),
(19, 1, 78, 1, 1166.67, '2026-05-07', 1166.67, 'paid', '2026-04-07 06:43:28'),
(20, 1, 78, 2, 1166.67, '2026-06-07', 1166.67, 'paid', '2026-04-07 06:43:28'),
(21, 1, 78, 3, 1166.67, '2026-07-07', 666.66, 'paid', '2026-04-07 06:43:28'),
(22, 8, 84, 1, 333.33, '2026-05-07', 333.33, 'paid', '2026-04-07 08:26:55'),
(23, 8, 84, 2, 333.33, '2026-06-07', 166.67, 'paid', '2026-04-07 08:26:55'),
(24, 8, 84, 3, 333.33, '2026-07-07', 0.00, 'pending', '2026-04-07 08:26:55'),
(25, 1, 88, 1, 833.33, '2026-05-08', 833.33, 'paid', '2026-04-08 10:53:48'),
(26, 1, 88, 2, 833.33, '2026-06-08', 833.33, 'paid', '2026-04-08 10:53:48'),
(27, 1, 88, 3, 833.33, '2026-07-08', 833.33, 'paid', '2026-04-08 10:53:48'),
(28, 1, 90, 1, 666.67, '2026-05-09', 666.67, 'paid', '2026-04-09 10:54:10'),
(29, 1, 90, 2, 666.67, '2026-06-09', 666.67, 'paid', '2026-04-09 10:54:10'),
(30, 1, 90, 3, 666.67, '2026-07-09', 666.66, 'paid', '2026-04-09 10:54:10'),
(31, 1, 91, 1, 1166.67, '2026-05-10', 1166.67, 'paid', '2026-04-10 05:07:04'),
(32, 1, 91, 2, 1166.67, '2026-06-10', 1166.67, 'paid', '2026-04-10 05:07:04'),
(33, 1, 91, 3, 1166.67, '2026-07-10', 666.66, 'paid', '2026-04-10 05:07:04'),
(34, 1, 59, 1, 1000.00, '2026-05-10', 1000.00, 'paid', '2026-04-10 15:26:52'),
(35, 1, 59, 2, 1000.00, '2026-06-10', 500.00, 'paid', '2026-04-10 15:26:52'),
(36, 1, 59, 3, 1000.00, '2026-07-10', 1000.00, 'paid', '2026-04-10 15:26:52'),
(37, 1, 96, 1, 1500.00, '2026-05-11', 1500.00, 'paid', '2026-04-11 06:03:24'),
(38, 1, 96, 2, 1500.00, '2026-06-11', 500.00, 'partial', '2026-04-11 06:03:24'),
(39, 1, 96, 3, 1500.00, '2026-07-11', 0.00, 'pending', '2026-04-11 06:03:24'),
(40, 1, 98, 1, 333.33, '2026-05-13', 333.33, 'paid', '2026-04-13 09:32:27'),
(41, 1, 98, 2, 333.33, '2026-06-13', 333.33, 'paid', '2026-04-13 09:32:27'),
(42, 1, 98, 3, 333.33, '2026-07-13', 333.33, 'paid', '2026-04-13 09:32:27'),
(43, 1, 103, 1, 1000.00, '2026-05-16', 1000.00, 'paid', '2026-04-16 05:33:32'),
(44, 1, 103, 2, 1000.00, '2026-06-16', 1000.00, 'paid', '2026-04-16 05:33:32'),
(45, 1, 103, 3, 1000.00, '2026-07-16', 0.00, 'pending', '2026-04-16 05:33:32'),
(46, 1, 104, 1, 1000.00, '2026-05-16', 1000.00, 'paid', '2026-04-16 05:52:24'),
(47, 1, 104, 2, 1000.00, '2026-06-16', 500.00, 'paid', '2026-04-16 05:52:24'),
(48, 1, 104, 3, 1000.00, '2026-07-16', 0.00, 'pending', '2026-04-16 05:52:24'),
(49, 1, 105, 1, 1000.00, '2026-05-16', 1000.00, 'paid', '2026-04-16 10:45:26'),
(50, 1, 105, 2, 1000.00, '2026-06-16', 0.00, 'pending', '2026-04-16 10:45:26'),
(51, 1, 105, 3, 1000.00, '2026-07-16', 0.00, 'pending', '2026-04-16 10:45:26'),
(52, 1, 106, 1, 1000.00, '2026-05-17', 1000.00, 'paid', '2026-04-17 10:04:34'),
(53, 1, 106, 2, 1000.00, '2026-06-17', 0.00, 'pending', '2026-04-17 10:04:34'),
(54, 1, 106, 3, 1000.00, '2026-07-17', 0.00, 'pending', '2026-04-17 10:04:34'),
(55, 1, 112, 1, 1000.00, '2026-05-22', 1000.00, 'paid', '2026-04-22 07:06:49'),
(56, 1, 112, 2, 1000.00, '2026-06-22', 1000.00, 'paid', '2026-04-22 07:06:49'),
(57, 1, 112, 3, 1000.00, '2026-07-22', 1000.00, 'paid', '2026-04-22 07:06:49'),
(58, 1, 113, 1, 1000.00, '2026-05-22', 1000.00, 'paid', '2026-04-22 10:18:53'),
(59, 1, 113, 2, 1000.00, '2026-06-22', 1000.00, 'paid', '2026-04-22 10:18:53'),
(60, 1, 113, 3, 1000.00, '2026-07-22', 1000.00, 'paid', '2026-04-22 10:18:53'),
(61, 1, 99, 1, 333.33, '2026-05-22', 333.33, 'paid', '2026-04-22 10:22:36'),
(62, 1, 99, 2, 333.33, '2026-06-22', 333.33, 'paid', '2026-04-22 10:22:36'),
(63, 1, 99, 3, 333.33, '2026-07-22', 333.33, 'paid', '2026-04-22 10:22:36'),
(64, 1, 116, 1, 1000.00, '2026-05-23', 1000.00, 'paid', '2026-04-23 06:37:34'),
(65, 1, 116, 2, 1000.00, '2026-06-23', 0.00, 'pending', '2026-04-23 06:37:34'),
(66, 1, 116, 3, 1000.00, '2026-07-23', 0.00, 'pending', '2026-04-23 06:37:34'),
(67, 1, 117, 1, 1000.00, '2026-05-23', 1000.00, 'paid', '2026-04-23 07:44:45'),
(68, 1, 117, 2, 1000.00, '2026-06-23', 0.00, 'pending', '2026-04-23 07:44:45'),
(69, 1, 117, 3, 1000.00, '2026-07-23', 0.00, 'pending', '2026-04-23 07:44:45'),
(70, 1, 123, 1, 1000.00, '2026-05-25', 1000.00, 'paid', '2026-04-25 05:11:40'),
(71, 1, 123, 2, 1000.00, '2026-06-25', 0.00, 'pending', '2026-04-25 05:11:40'),
(72, 1, 123, 3, 1000.00, '2026-07-25', 0.00, 'pending', '2026-04-25 05:11:40'),
(73, 1, 126, 1, 833.33, '2026-05-25', 833.33, 'paid', '2026-04-25 07:54:00'),
(74, 1, 126, 2, 833.33, '2026-06-25', 166.67, 'partial', '2026-04-25 07:54:00'),
(75, 1, 126, 3, 833.33, '2026-07-25', 0.00, 'pending', '2026-04-25 07:54:00'),
(76, 1, 148, 1, 666.67, '2026-05-28', 666.67, 'paid', '2026-04-28 10:12:11'),
(77, 1, 148, 2, 666.67, '2026-06-28', 666.67, 'paid', '2026-04-28 10:12:11'),
(78, 1, 148, 3, 666.67, '2026-07-28', 666.66, 'paid', '2026-04-28 10:12:11'),
(79, 8, 97, 1, 333.33, '2026-05-30', 333.33, 'paid', '2026-04-30 09:01:34'),
(80, 8, 97, 2, 333.33, '2026-06-30', 333.33, 'paid', '2026-04-30 09:01:34'),
(81, 8, 97, 3, 333.33, '2026-07-30', 333.33, 'paid', '2026-04-30 09:01:34'),
(82, 8, 159, 1, 333.33, '2026-05-30', 333.33, 'paid', '2026-04-30 09:02:09'),
(83, 8, 159, 2, 333.33, '2026-06-30', 333.33, 'paid', '2026-04-30 09:02:09'),
(84, 8, 159, 3, 333.33, '2026-07-30', 333.33, 'paid', '2026-04-30 09:02:09'),
(85, 1, 160, 1, 833.33, '2026-05-30', 500.00, 'paid', '2026-04-30 10:22:18'),
(86, 1, 160, 2, 833.33, '2026-06-30', 0.00, 'pending', '2026-04-30 10:22:18'),
(87, 1, 160, 3, 833.33, '2026-07-30', 0.00, 'pending', '2026-04-30 10:22:18'),
(88, 1, 283, 1, 833.33, '2026-06-02', 833.33, 'paid', '2026-05-02 05:14:01'),
(89, 1, 283, 2, 833.33, '2026-07-02', 833.33, 'paid', '2026-05-02 05:14:01'),
(90, 1, 283, 3, 833.33, '2026-08-02', 833.33, 'paid', '2026-05-02 05:14:01'),
(91, 1, 124, 1, 1000.00, '2026-06-04', 1000.00, 'paid', '2026-05-04 04:41:36'),
(92, 1, 124, 2, 1000.00, '2026-07-04', 0.00, 'pending', '2026-05-04 04:41:36'),
(93, 1, 124, 3, 1000.00, '2026-08-04', 0.00, 'pending', '2026-05-04 04:41:36'),
(94, 1, 301, 1, 1666.67, '2026-06-04', 1666.67, 'paid', '2026-05-04 06:51:09'),
(95, 1, 301, 2, 1666.67, '2026-07-04', 333.33, 'partial', '2026-05-04 06:51:09'),
(96, 1, 301, 3, 1666.67, '2026-08-04', 0.00, 'pending', '2026-05-04 06:51:09'),
(97, 1, 380, 1, 833.33, '2026-06-06', 833.33, 'paid', '2026-05-06 09:48:23'),
(98, 1, 380, 2, 833.33, '2026-07-06', 833.33, 'paid', '2026-05-06 09:48:23'),
(99, 1, 380, 3, 833.33, '2026-08-06', 833.33, 'paid', '2026-05-06 09:48:23'),
(100, 1, 381, 1, 1000.00, '2026-06-06', 1000.00, 'paid', '2026-05-06 10:07:03'),
(101, 1, 381, 2, 1000.00, '2026-07-06', 1000.00, 'paid', '2026-05-06 10:07:03'),
(102, 1, 381, 3, 1000.00, '2026-08-06', 1000.00, 'paid', '2026-05-06 10:07:03'),
(103, 1, 382, 1, 833.33, '2026-06-06', 833.33, 'paid', '2026-05-06 10:25:26'),
(104, 1, 382, 2, 833.33, '2026-07-06', 833.33, 'paid', '2026-05-06 10:25:26'),
(105, 1, 382, 3, 833.33, '2026-08-06', 833.33, 'paid', '2026-05-06 10:25:26'),
(106, 1, 383, 1, 833.33, '2026-06-06', 833.33, 'paid', '2026-05-06 10:35:09'),
(107, 1, 383, 2, 833.33, '2026-07-06', 833.33, 'paid', '2026-05-06 10:35:09'),
(108, 1, 383, 3, 833.33, '2026-08-06', 833.33, 'paid', '2026-05-06 10:35:09'),
(109, 1, 384, 1, 1000.00, '2026-06-06', 1000.00, 'paid', '2026-05-06 10:47:26'),
(110, 1, 384, 2, 1000.00, '2026-07-06', 1000.00, 'paid', '2026-05-06 10:47:26'),
(111, 1, 384, 3, 1000.00, '2026-08-06', 0.00, 'pending', '2026-05-06 10:47:26'),
(112, 1, 311, 1, 1333.33, '2026-06-07', 1333.33, 'paid', '2026-05-07 06:51:22'),
(113, 1, 311, 2, 1333.33, '2026-07-07', 1333.33, 'paid', '2026-05-07 06:51:22'),
(114, 1, 311, 3, 1333.33, '2026-08-07', 1333.33, 'paid', '2026-05-07 06:51:22'),
(115, 1, 319, 1, 1333.33, '2026-06-07', 1333.33, 'paid', '2026-05-07 06:52:49'),
(116, 1, 319, 2, 1333.33, '2026-07-07', 1333.33, 'paid', '2026-05-07 06:52:49'),
(117, 1, 319, 3, 1333.33, '2026-08-07', 1333.33, 'paid', '2026-05-07 06:52:49'),
(118, 1, 426, 1, 1666.67, '2026-06-07', 1666.67, 'paid', '2026-05-07 09:52:03'),
(119, 1, 426, 2, 1666.67, '2026-07-07', 1333.33, 'paid', '2026-05-07 09:52:03'),
(120, 1, 426, 3, 1666.67, '2026-08-07', 0.00, 'pending', '2026-05-07 09:52:03'),
(121, 1, 465, 1, 833.33, '2026-06-11', 833.33, 'paid', '2026-05-11 11:58:31'),
(122, 1, 465, 2, 833.33, '2026-07-11', 833.33, 'paid', '2026-05-11 11:58:31'),
(123, 1, 465, 3, 833.33, '2026-08-11', 833.33, 'paid', '2026-05-11 11:58:31'),
(124, 5, 455, 1, 1333.33, '2026-06-13', 1333.33, 'paid', '2026-05-13 11:14:28'),
(125, 5, 455, 2, 1333.33, '2026-07-13', 1333.33, 'paid', '2026-05-13 11:14:28'),
(126, 5, 455, 3, 1333.33, '2026-08-13', 1333.33, 'paid', '2026-05-13 11:14:28');

-- --------------------------------------------------------

--
-- Table structure for table `student_fee_plans`
--

CREATE TABLE `student_fee_plans` (
  `id` bigint(20) NOT NULL,
  `franchise_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `student_id` int(11) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `section_id` int(11) DEFAULT NULL,
  `fee_structure_id` int(11) DEFAULT NULL,
  `installment_no` int(11) NOT NULL DEFAULT 1,
  `due_date` date DEFAULT NULL,
  `gross_due` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('unbilled','partially_paid','paid','overdue') NOT NULL DEFAULT 'unbilled',
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `device_info` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_gamification_xp`
--

CREATE TABLE `student_gamification_xp` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `xp_points` int(11) DEFAULT 0,
  `current_level` int(11) DEFAULT 1,
  `badges_earned` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`badges_earned`)),
  `global_rank` int(11) DEFAULT NULL,
  `last_updated` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_submissions`
--

CREATE TABLE `student_submissions` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `status` enum('pending','submitted','graded') NOT NULL DEFAULT 'pending',
  `student_answer_text` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_submissions`
--

INSERT INTO `student_submissions` (`id`, `school_id`, `assignment_id`, `student_id`, `status`, `student_answer_text`, `file_path`, `score`, `submitted_at`, `created_at`) VALUES
(1, NULL, 1, 155, 'graded', NULL, NULL, 0.00, '2026-05-01 21:03:02', '2026-05-01 21:03:02');

-- --------------------------------------------------------

--
-- Table structure for table `student_wellness_assessments`
--

CREATE TABLE `student_wellness_assessments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `stress_level_score` int(11) DEFAULT NULL COMMENT '1-100',
  `social_engagement_index` int(11) DEFAULT NULL,
  `sleep_pattern_estimate` varchar(50) DEFAULT NULL,
  `ai_wellness_note` text DEFAULT NULL,
  `intervention_required` tinyint(1) DEFAULT 0,
  `detected_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('text','number','boolean','json') DEFAULT 'text',
  `category` varchar(50) DEFAULT 'general',
  `description` text DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `category`, `description`, `is_public`, `created_at`, `updated_at`) VALUES
(1, 'company_name', 'Nipun India Skill Development And Training Private Limited', 'text', 'company', NULL, 1, '2025-10-24 13:45:26', '2025-11-07 22:37:51'),
(2, 'company_logo', 'storage/branding/logo_1774174551.png', 'text', 'company', NULL, 1, '2025-10-24 13:45:26', '2026-03-22 10:15:51'),
(3, 'company_email', 'info@nipunindia.com', 'text', 'contact', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(4, 'company_phone', '+91 94917 00810', 'text', 'contact', NULL, 1, '2025-10-24 13:45:26', '2025-11-08 00:56:19'),
(5, 'company_address', 'No.1-2-483, Prakasham Road, Korutla, Dist. Jagtial, Telangana- 505326', 'text', 'contact', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(6, 'company_tagline', 'Empowering Skills, Building Futures', 'text', 'company', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(7, 'company_description', 'Leading skill development platform with government recognition', 'text', 'company', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(8, 'business_type', 'Skill Development & Training', 'text', 'business', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(9, 'business_success_rate', '100%', 'text', 'business', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 14:51:29'),
(10, 'business_placement_rate', '95%', 'text', 'business', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 14:51:29'),
(11, 'business_total_students', '800', 'text', 'business', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(12, 'business_total_franchises', '12', 'text', 'business', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(13, 'website_url', 'https://nipunindia.com/', 'text', 'general', NULL, 1, '2025-10-24 13:45:26', '2025-11-07 22:38:16'),
(14, 'company_website', 'https://nipunindia.com', 'text', 'general', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(15, 'support_email', 'support@nipunindia.com', 'text', 'general', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(16, 'support_phone', '+91 94917 00810', 'text', 'general', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(17, 'success_rate', '95', 'text', 'general', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(18, 'total_students', '800', 'text', 'general', NULL, 1, '2025-10-24 13:45:26', '2025-10-24 13:45:26'),
(27, 'maintenance_mode', '0', 'text', 'general', NULL, 1, '2025-11-07 22:37:45', '2025-11-07 22:37:45'),
(75, 'notification_email_from_name', '', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(76, 'notification_email_from_email', '', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(77, 'smtp_host', '', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(78, 'smtp_port', '', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(79, 'smtp_username', '', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(80, 'sms_provider_name', '', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(81, 'sms_api_key', '', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(82, 'sms_sender_id', '', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(83, 'sms_gateway_url', '', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(84, 'notification_email_enabled', '0', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(85, 'notification_sms_enabled', '0', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(86, 'notification_push_enabled', '0', 'text', 'general', NULL, 1, '2025-11-07 23:41:32', '2025-11-07 23:41:32'),
(87, 'security_2fa_admin', '0', 'text', 'general', NULL, 1, '2025-11-07 23:41:50', '2025-11-07 23:41:50'),
(88, 'security_2fa_franchise', '0', 'text', 'general', NULL, 1, '2025-11-07 23:41:50', '2025-11-07 23:41:50'),
(89, 'security_login_alerts', '0', 'text', 'general', NULL, 1, '2025-11-07 23:41:50', '2025-11-07 23:41:50'),
(90, 'security_lockout_enabled', '0', 'text', 'general', NULL, 1, '2025-11-07 23:41:50', '2025-11-07 23:41:50'),
(91, 'security_session_timeout', '45', 'text', 'general', NULL, 1, '2025-11-07 23:41:50', '2025-11-07 23:41:50'),
(92, 'security_failed_attempts', '5', 'text', 'general', NULL, 1, '2025-11-07 23:41:50', '2025-11-07 23:41:50'),
(93, 'security_password_expiry', '0', 'text', 'general', NULL, 1, '2025-11-07 23:41:50', '2025-11-07 23:41:50'),
(94, 'security_backup_emails', '', 'text', 'general', NULL, 1, '2025-11-07 23:41:50', '2025-11-07 23:41:50'),
(95, 'security_token_rotated_at', '2025-11-08 05:11:50', 'text', 'general', NULL, 1, '2025-11-07 23:41:50', '2025-11-07 23:41:50');

-- --------------------------------------------------------

--
-- Table structure for table `transport_routes`
--

CREATE TABLE `transport_routes` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `route_name` varchar(100) NOT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `pickup_points` text DEFAULT NULL,
  `route_fee` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transport_vehicles`
--

CREATE TABLE `transport_vehicles` (
  `id` int(11) NOT NULL,
  `school_id` int(11) NOT NULL,
  `vehicle_no` varchar(20) NOT NULL,
  `vehicle_model` varchar(50) DEFAULT NULL,
  `driver_name` varchar(100) NOT NULL,
  `driver_mobile` varchar(15) NOT NULL,
  `status` enum('active','maintenance','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ultimate_kpi_ledger`
--

CREATE TABLE `ultimate_kpi_ledger` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `kpi_name` varchar(100) DEFAULT NULL,
  `current_value` decimal(15,2) DEFAULT NULL,
  `target_value` decimal(15,2) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `franchise_id` int(11) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `role` varchar(50) DEFAULT 'franchise',
  `status` varchar(50) DEFAULT 'active',
  `email_verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `school_id`, `franchise_id`, `username`, `email`, `password_hash`, `name`, `role`, `status`, `email_verified`, `created_at`, `updated_at`) VALUES
(1, NULL, NULL, 'admin', 'admin@nipunindia.com', '$2y$10$mokfyLX2pIaAEJ9P9UJL2uiZ2lz763OlnJPlJHsbTEq/TPdutaF92', 'Admin User', 'admin', 'active', 1, '2025-11-08 00:23:23', '2026-01-26 15:28:08'),
(2, 1, NULL, 'NIPUN-26-0001', 'landeri.ravi@gmail.com', '$2y$10$5Nt217LPosqcTba3sICteu287CWeuoV/pkIlN.A7hnqSC2yOOxBEq', NULL, 'franchise', 'active', 1, '2026-03-02 06:58:23', '2026-05-15 11:05:33'),
(26, 2, NULL, 'NIPUN-26-0004', 'sadguntechno@gmail.com', '$2y$10$z1cv2rByOD5UWf4KJ6jZOehZmj0Gpi8RYvlbuPKKGFis0FWCA2TDm', NULL, 'franchise', 'active', 1, '2026-03-14 08:52:14', '2026-05-15 11:05:33'),
(36, NULL, NULL, 'mani@gmail.com', 'mani@gmail.com', '$2y$10$f3/lMFQxcvKpICEkei2KtutffDSwJ.0Zs0u1RH7cVk62qvNBAIDSO', 'mani', 'admin', 'active', 0, '2026-03-14 16:58:41', '2026-03-14 17:02:38'),
(46, 3, NULL, 'NIPUN-26-0005', 'sunskills.pmkk@gmail.com', '$2y$10$gJ61yo2MWe6XG0a0PY1bf.ofLU/FFZk3OWXP1O7TcSh4.PO/bZQuG', NULL, 'franchise', 'active', 1, '2026-03-19 16:10:55', '2026-05-15 11:05:33'),
(58, 4, NULL, 'NIPUN-26-0006', 'm.cslxpt@gmail.com', '$2y$10$J.Phvhi0dNCs5IHqfqoq6e7XuZqWS2ZaUms/K7h4SiQpNVm1CCjLm', NULL, 'franchise', 'active', 1, '2026-03-20 05:15:37', '2026-05-15 11:05:33'),
(60, NULL, NULL, 'asdf@gmail.com', 'asdf@gmail.com', '$2y$10$9ytdP1sQGrwoRdBCJZhNW.YvKMBuflil3Agl3ivzqKQuWEdjdrWIa', 'Ramana', 'student', 'active', 0, '2026-03-20 08:02:29', '2026-03-20 08:02:29'),
(61, 5, NULL, 'NIPUN-26-0007', 'kamalads.g@gmail.com', '$2y$10$ZVahZ6KT/UHIItvoISGD3O/MutFL27P.xUIqj5uWZ0IUlhEvYUc/W', NULL, 'franchise', 'active', 1, '2026-03-23 09:35:32', '2026-05-15 11:05:33'),
(65, NULL, NULL, 'anumallashirisha@gmail.com', 'anumallashirisha@gmail.com', '$2y$10$AMGTTmKuu4ekfU1.6HpRbemX0E4BQmtOCr4fxWlihyJ1ijGsPG8hO', 'Anumalla Shirisha', 'student', 'active', 0, '2026-03-24 06:05:55', '2026-03-24 06:05:55'),
(66, NULL, NULL, 'aamirahmed701@gmail.com', 'aamirahmed701@gmail.com', '$2y$10$VGZl5OQJF1V6R2OX7PGLN.Sb2bfqPaYC8XZS0AEJQZWLaBanz0yfW', 'Mohammed Amer Ahmed', 'student', 'active', 0, '2026-03-24 10:49:50', '2026-03-24 10:49:50'),
(69, NULL, NULL, 'swapnasurineni82@gmail.com', 'swapnasurineni82@gmail.com', '$2y$10$fBjxj0q7jRxgoqAYE/ZWMeaGfthy/AhSLpvb5vE8okO4eYeBJZBBO', 'Suriineni Swapna', 'student', 'active', 0, '2026-03-25 07:00:28', '2026-03-25 07:00:28'),
(70, NULL, NULL, 'kalyanikalyani4956@gmail.com', 'kalyanikalyani4956@gmail.com', '$2y$10$9Bipj8dOqCkviy8a2D7Ltuu1KTestuKuX8.Z86xwpS310i047Be.S', 'Donipala Kalyani', 'student', 'active', 0, '2026-03-26 06:45:41', '2026-03-26 06:45:41'),
(71, NULL, NULL, 'karnesavitha38@gmail.com', 'karnesavitha38@gmail.com', '$2y$10$vUNZM8p4J.gWsHx2isOU6uCwNQmJHrd3pnNwKp6RMwTQ0s7kzIcx.', 'Karne Savitha', 'student', 'active', 0, '2026-03-26 07:35:37', '2026-03-26 07:35:37'),
(72, NULL, NULL, 'ayanmohammad701@gmail.com', 'ayanmohammad701@gmail.com', '$2y$10$0m9hUDYSdXu/Q0OQPB59AeIsdCA0MUrZkcYF5RphW2mFVla945eHy', 'Mohammad Ayan', 'student', 'active', 0, '2026-03-27 07:12:06', '2026-03-27 07:12:06'),
(73, 6, NULL, 'NIPUN-26-0008', 'himashailatech@gmail.com', '$2y$10$Thl/CKx5UrXxCOljGyCtFeyN8ttqK4EMDrdEGgjPVL2.NXeCSuBhK', NULL, 'franchise', 'active', 1, '2026-03-27 15:13:09', '2026-05-15 11:05:33'),
(74, NULL, NULL, 'abhinavabhi06081@gmail.com', 'abhinavabhi06081@gmail.com', '$2y$10$WaZp5p7z77MlDtcpVCY0bO0OGzC3Y0Z6mahD5pN/r2IyQQr5f0nMi', 'CHILUKURI ABHINAV', 'student', 'active', 0, '2026-03-28 08:53:54', '2026-03-28 08:53:54'),
(75, NULL, NULL, 'rehanma0900@gamil.com', 'rehanma0900@gamil.com', '$2y$10$4EiXfcKeeQC2.ieh5.9FGO6Ez0t11tidP9bmGd6NU4TDW5ebt2eqW', 'Mohammed Abdul Rehan', 'student', 'active', 0, '2026-03-28 10:08:37', '2026-03-28 10:08:37'),
(76, NULL, NULL, 'kesulasushma@gmail.com', 'kesulasushma@gmail.com', '$2y$10$WfCsxru5Ljxpnct.AhKo3OsOPprU.w/5VqJZsapGJs1s26CsaHNwG', 'KESULA SUSHMA', 'student', 'active', 0, '2026-03-29 07:19:22', '2026-03-29 07:19:22'),
(77, NULL, NULL, 'mohammadsami39018@gmail.com', 'mohammadsami39018@gmail.com', '$2y$10$eDpuGUrAqxBNGbltm/.4g.tXsL2gUreXUdImvh1/lH2CtYjYdMNca', 'Shagufta Firdous', 'student', 'active', 0, '2026-03-30 05:06:01', '2026-03-30 05:06:01'),
(78, NULL, NULL, 'sadiq12345mohd@gmail.com', 'sadiq12345mohd@gmail.com', '$2y$10$Qk0qtlHY99H9QOpK.GF3IefNzymEdw8L1zIqfGavnCXmS6QVtTkOa', 'Sana Maheen', 'student', 'active', 0, '2026-03-30 05:12:19', '2026-03-30 05:12:19'),
(80, NULL, NULL, 'mohdaslam193a@gmail.com', 'mohdaslam193a@gmail.com', '$2y$10$BtBW.Ek2E1l9EnW4iO31luqbRcu41Zed8Ay.EZrFCUPAp.QDjIspi', 'Md Aslam', 'student', 'active', 0, '2026-04-02 06:24:40', '2026-04-02 06:24:40'),
(81, NULL, NULL, 'shahbaz.eee@gmail.com', 'shahbaz.eee@gmail.com', '$2y$10$JF1n/9Rr8kacsbsKzait2.mZ4UNmu4iM8pWTB9Ch8IuU95oXQ6U8O', 'Mohammed Shahbaz Khan', 'student', 'active', 0, '2026-04-04 04:47:18', '2026-04-04 04:47:18'),
(82, NULL, NULL, 'shahbaz0234@gmail.com', 'shahbaz0234@gmail.com', '$2y$10$oGam5DGJX6z/HTsIw6rgWesOgpc/bW/XJb4BrJtu5F..lFFK73Pfa', 'Mohammed Shahbaz Khan', 'student', 'active', 0, '2026-04-04 04:54:14', '2026-04-04 04:54:14'),
(83, NULL, NULL, 'narendarkalakota92@gmail.com', 'narendarkalakota92@gmail.com', '$2y$10$a4pP8madmPR4bXAUvRIMFuoPk8QJEwud0nVnokTN5sEU6baS.zkeG', 'Kalakota Chanakya', 'student', 'active', 0, '2026-04-04 07:39:39', '2026-04-04 07:39:39'),
(84, NULL, NULL, 'KOMPELLYSHIVASAI@GMAIL.COM', 'KOMPELLYSHIVASAI@GMAIL.COM', '$2y$10$AiOy/8sFI.dxMxvr0ocVg.vCtmCQ0chwlCzdIG0l0kjN0lMSY7Ng.', 'KOMPELLY SHIVA SAI', 'student', 'active', 0, '2026-04-05 06:34:55', '2026-04-05 06:34:55'),
(85, NULL, NULL, 'mohammadzubairahmed6700@gmail.com', 'mohammadzubairahmed6700@gmail.com', '$2y$10$j0oFb.nT4GY7ExxY6aP/1e8CqgxoHef1pTTvcrt8/pZGHZhZ1BFu.', 'Mohammad Zubier Ahmed', 'student', 'active', 0, '2026-04-06 06:39:16', '2026-04-06 06:39:16'),
(86, NULL, NULL, 'MUKKERAVINAYGOUD@GMAIL.COM', 'MUKKERAVINAYGOUD@GMAIL.COM', '$2y$10$CVL2N7I4A0bUj812JvuZXOiPE6V/ngTz1YAIHaslTFf7KO.10RCMS', 'MUKKERA VINAY', 'student', 'active', 0, '2026-04-06 08:38:10', '2026-04-06 08:38:10'),
(87, NULL, NULL, 'DDASARIDHRUVAN@GMAIL.COM', 'DDASARIDHRUVAN@GMAIL.COM', '$2y$10$B2P5NaZtUUIO2JQTLK6rkeyiyajZ.YmseeGFm012i0AM1GJIW3umW', 'DASARI SUMALATHA', 'student', 'active', 0, '2026-04-06 09:44:24', '2026-04-06 09:44:24'),
(88, NULL, NULL, 'DURGAMRAVEENA08@GMAIL.COM', 'DURGAMRAVEENA08@GMAIL.COM', '$2y$10$ICvbBqrAULQA/FEukUxWaO7MLQKGyXy16sViuaS6UScwxgDgNwpHa', 'DURGAM RAVEENA', 'student', 'active', 0, '2026-04-06 09:55:30', '2026-04-06 09:55:30'),
(89, NULL, NULL, 'JANNARAPUSHRUTHI@GMAIL.COM', 'JANNARAPUSHRUTHI@GMAIL.COM', '$2y$10$4su6B3JWBscBzll8z6/Jh.QAAyf7GxqOZ0pFO60oKXeyMYEeKkX7S', 'JANNARAPU SHRUTHI', 'student', 'active', 0, '2026-04-06 10:16:51', '2026-04-06 10:16:51'),
(90, NULL, NULL, 'VASHALICHETTIPELLY@GMAIL.COM', 'VASHALICHETTIPELLY@GMAIL.COM', '$2y$10$RZj5rDOEbcUkxSQeYiqjqeVpfTkiI8JFOTuCJ.qdl50s.x0hl83Q2', 'CHETTIPELLY VAISHALI', 'student', 'active', 0, '2026-04-06 10:29:59', '2026-04-06 10:29:59'),
(92, NULL, NULL, 'sandhyajadi84@gmail.com', 'sandhyajadi84@gmail.com', '$2y$10$ucPjs9S4xFTqsdP.JvvzUutc2pWhPtGTWEurl8RR1jqOZIZoMLs/a', 'Jadi sandhya', 'student', 'active', 0, '2026-04-08 05:14:00', '2026-04-08 05:14:00'),
(93, 7, NULL, 'NIPUN-26-0009', 'liceinternet@gmail.com', '$2y$10$cuxoKopiCXBtr1WviFQ3seZI8goAVcjEBLDUhkQDhn3dP.HaMqVwC', NULL, 'franchise', 'active', 1, '2026-04-08 08:24:02', '2026-05-15 11:05:33'),
(94, NULL, NULL, 'DURGAMBHARATHI@GMAIL.COM', 'DURGAMBHARATHI@GMAIL.COM', '$2y$10$DExxhN8/l4/gT8Cqsmi//OkLejY2ajWDF7XX/rRy0xzsfOjZY.z3a', 'DURGAM BHARATHI', 'student', 'active', 0, '2026-04-08 09:08:13', '2026-04-08 09:08:13'),
(95, NULL, NULL, 'majidmohammed27462@gmail.com', 'majidmohammed27462@gmail.com', '$2y$10$vIQcu.Q2Mp8AzptyIa1Z/uubJh9kMBCWHoe1RAZEyKW1RXFaufFu.', 'Mohammed Abdul Majid', 'student', 'active', 0, '2026-04-08 09:34:10', '2026-04-08 09:34:10'),
(96, NULL, NULL, 'zayedkhan@gmail.com', 'zayedkhan@gmail.com', '$2y$10$MtbKjCntxxgNkgmx1I/GYeh.yYYJxsHAeQ6iLytj/gBjx45VQb4aq', 'Safa Firdous', 'student', 'active', 0, '2026-04-08 10:51:38', '2026-04-08 10:51:38'),
(97, NULL, NULL, 'rapalakavyasri@gmail.com', 'rapalakavyasri@gmail.com', '$2y$10$WyKjzIHagMd2Cl1xDiXWaOWv6oVnO6cnLa4mX1rTkaDJsCuHiUCk6', 'Rapala Kavyasri', 'student', 'active', 0, '2026-04-09 10:07:28', '2026-04-09 10:07:28'),
(98, NULL, NULL, 'abdulrahmanashfaq7702@gmail.com', 'abdulrahmanashfaq7702@gmail.com', '$2y$10$/wc7fGEO/EW2g7XWNPKxLefWvXsJFZIRIDkXIg3PIilguF38lDKN6', 'Abdul Rahman', 'student', 'active', 0, '2026-04-09 10:50:47', '2026-04-09 10:50:47'),
(99, NULL, NULL, 'abdulraheema335@gmail.com', 'abdulraheema335@gmail.com', '$2y$10$u0nqazzqAZbNNSFgpcD10Os..Q8NdSraLLakgUxwXJuUHqr9Ba0kW', 'Abdul Raheem', 'student', 'active', 0, '2026-04-10 05:04:00', '2026-04-10 05:04:00'),
(100, NULL, NULL, 'AKHILKOTHURI646@GMAIL.COM', 'AKHILKOTHURI646@GMAIL.COM', '$2y$10$1uoNl5uhR48iiYc/LSD.PuLGpTgducf5pI1JV6SHFWEFaE1c8z/tK', 'KOTHURI AKHIL', 'student', 'active', 0, '2026-04-10 06:28:58', '2026-04-10 06:28:58'),
(101, NULL, NULL, 'ULLIPRANEETH5@GMAIL.COM', 'ULLIPRANEETH5@GMAIL.COM', '$2y$10$M8./EMUn494AWyzcV46JouIvtb.PLjKa51xSLInkLQ.q9wYpjYGsC', 'ULLI PRANITH', 'student', 'active', 0, '2026-04-10 06:36:50', '2026-04-10 06:36:50'),
(102, NULL, NULL, 'BUNNYEPPAPALLY@GMAIL.COM', 'BUNNYEPPAPALLY@GMAIL.COM', '$2y$10$3m5XUA115ORkzq2Ud4iJd.X7R0UpHa.Ii5o4S9tHdLs6SWt/ZQf36', 'EPPAPALLI NISHWANTH', 'student', 'active', 0, '2026-04-10 06:50:46', '2026-04-10 06:50:46'),
(103, NULL, NULL, 'sindhuguglavath837@gmail.com', 'sindhuguglavath837@gmail.com', '$2y$10$IjO4JUAvvRQFo/kXSK8Ll.lCeFG1BUolj22cBhWVPg/ksUNtx7Y1K', 'GUGLAVATH SINDHUTULANI', 'student', 'active', 0, '2026-04-10 09:18:29', '2026-04-10 09:18:29'),
(104, NULL, NULL, 'abbufarhan00320@gmail.com', 'abbufarhan00320@gmail.com', '$2y$10$zgE6VQWd2viTh/i8yEWdOuNWR68PxK5DM4Po.jvptp9oQcOkScT9S', 'Md Abbu Farhan', 'student', 'active', 0, '2026-04-11 05:29:37', '2026-04-11 05:29:37'),
(105, NULL, NULL, 'sridharch12345@gmail.com', 'sridharch12345@gmail.com', '$2y$10$D4LPhuw1A1hAs0A9/eOike3VuPEgySpV8FkmAqkQAFcNe9iD34vi.', 'CHILUKA SRIDHAR', 'student', 'active', 0, '2026-04-11 12:46:32', '2026-04-11 12:46:32'),
(106, NULL, NULL, 'mohammednajmuddin98@gmail.com', 'mohammednajmuddin98@gmail.com', '$2y$10$I5XYYlT02HbfLTq1DtBAHehrhg4W7n9ErC2UXlcA8vvGD1QQ.mFu2', 'Ayesha Firdous', 'student', 'active', 0, '2026-04-13 05:26:01', '2026-04-13 05:26:01'),
(107, NULL, NULL, 'ruheenaruhe998@gmail.com', 'ruheenaruhe998@gmail.com', '$2y$10$FPHSpIrvAYi9wYjRXQLaw.mkwPInzeCOsvrKKpEOKF/7eiUAn4DXy', 'Ruheena Saba', 'student', 'active', 0, '2026-04-14 09:38:03', '2026-04-14 09:38:03'),
(108, NULL, NULL, 'ramyachakapurapu@gmail.com', 'ramyachakapurapu@gmail.com', '$2y$10$4S/JWQkwvBfF01PgRYmSQ.3Tks8orXO4.WQZKYzQxbCv3sT6tB5Y.', 'chakapuram ramya', 'student', 'active', 0, '2026-04-15 07:51:35', '2026-04-15 07:51:35'),
(109, NULL, NULL, 'CHITYALASAMEERA@GMAIL.COM', 'CHITYALASAMEERA@GMAIL.COM', '$2y$10$DfqVWsl6qwVzlVK/4Vd8xeR3nNk08BSAZkqe00MjnpjEBEGJ6iX0e', 'CHITYALA SANDYA', 'student', 'active', 0, '2026-04-15 08:11:27', '2026-04-15 08:11:27'),
(110, NULL, NULL, 'LAXMIJUMBARTHI@GMAIL.COM', 'LAXMIJUMBARTHI@GMAIL.COM', '$2y$10$6i5PpqtIL0YgjlVNhxyVEeJFlMQFmy81KT1TFTc9l.aggRGOnEJ1S', 'JUMBARTHI POOJITHA', 'student', 'active', 0, '2026-04-15 08:19:52', '2026-04-15 08:19:52'),
(111, NULL, NULL, 'sajjedsayyed4@gmail.com', 'sajjedsayyed4@gmail.com', '$2y$10$LcfZxj7YjzrzrBlwU14r7.5Nhw5Mz1RnSkmaMw8ztRLFNJNM1WIjW', 'Nabila Firdous', 'student', 'active', 0, '2026-04-16 05:32:24', '2026-04-16 05:32:24'),
(112, NULL, NULL, 'mdazzim725@gmail.com', 'mdazzim725@gmail.com', '$2y$10$rFDzxlak9/zA3y/HtJuhWe5LYFZhLb/.RZCAqEDXPkTPJrWRO/Fpe', 'MD Muqeem', 'student', 'active', 0, '2026-04-16 05:51:43', '2026-04-16 05:51:43'),
(113, NULL, NULL, 'ranjith.kumar1438@gmail.com', 'ranjith.kumar1438@gmail.com', '$2y$10$.0Nhynrc70rj0L5wW9t6oOY/BKxge7QA2Yhz2z4u4CIHS6bEjVlU6', 'Rajoji Siddeshwar Chari', 'student', 'active', 0, '2026-04-16 10:04:01', '2026-04-16 10:04:01'),
(114, NULL, NULL, 'prashanthigodike18@gmail.com', 'prashanthigodike18@gmail.com', '$2y$10$7mQ1i/5VWwWgzAh5w/N4mub4PCg5ONjSD5huAepAuC4GUMw9BFiq6', 'Godike Prashanthi', 'student', 'active', 0, '2026-04-17 10:02:35', '2026-04-17 10:02:35'),
(115, NULL, NULL, 'AKULAARCHANA@GMAIL.COM', 'AKULAARCHANA@GMAIL.COM', '$2y$10$pmtvXAnye9Xi7.ou5X/rHek9k/hXY0sjNXiJAlVDh4UGaWeYeAw7a', 'AKULA ARCHANA', 'student', 'active', 0, '2026-04-19 07:40:16', '2026-04-19 07:40:16'),
(116, NULL, NULL, 'peddivarshitha@gmail.com', 'peddivarshitha@gmail.com', '$2y$10$6FQG1wRXZJ2shOH1NO4pFu.U.l7A9MN1DR5M1nvJBSJq4f68cApJy', 'peddi varshitha', 'student', 'active', 0, '2026-04-20 08:03:01', '2026-04-20 08:03:01'),
(117, NULL, NULL, 'vaarshithbandi@gmail.com', 'vaarshithbandi@gmail.com', '$2y$10$eeQfYkXYhNdLk/jKQ2lLEuWy6ap1VvqWEFK2nxWZ8cF0Z32s8K9zG', 'Bandi Varshith', 'student', 'active', 0, '2026-04-21 10:37:24', '2026-04-21 10:37:24'),
(118, NULL, NULL, 'akbar.khan11664@gmail.com', 'akbar.khan11664@gmail.com', '$2y$10$z6JTJ7lPMYCMRLqMAf8agu..7MznxbX8vOfhcPAg.NsLjKEH6bAFi', 'Mahera Khanam', 'student', 'active', 0, '2026-04-21 11:05:37', '2026-04-21 11:05:37'),
(119, NULL, NULL, 'abuzarmohammad029@gmail.com', 'abuzarmohammad029@gmail.com', '$2y$10$eEKR5P6P2yBLuXFvwaMKhOITfFIV339dGPoJkD37MO2uE0zowjbFO', 'Mohammad Abuzar', 'student', 'active', 0, '2026-04-21 11:21:43', '2026-04-21 11:21:43'),
(120, NULL, NULL, 'mnabdulaman@gmail.com', 'mnabdulaman@gmail.com', '$2y$10$y.fepCX4QiAV0N67yDYyUu71Pv4cFI68VpZzXdt5obAEfOvr9S6.K', 'Abdul Aman', 'student', 'active', 0, '2026-04-22 07:00:25', '2026-04-22 07:00:25'),
(121, NULL, NULL, 'furqanahmed00365@gmail.com', 'furqanahmed00365@gmail.com', '$2y$10$.EJiMlAaaaqWQUhYZkjKBuRQfeZMJ5mnlvY0qyNCU2WB7OLKlESy6', 'MD Furqan Ahmed', 'student', 'active', 0, '2026-04-22 07:30:31', '2026-04-22 07:30:31'),
(122, NULL, NULL, 'mohammadvaliahmed@gmail.com', 'mohammadvaliahmed@gmail.com', '$2y$10$/whBVbY9nx99/6VDj7g0Lu4y.ZnEijtFXl4KmmNk81J3she87TJZS', 'Sumayya Kousar', 'student', 'active', 0, '2026-04-22 10:49:00', '2026-04-22 10:49:00'),
(123, NULL, NULL, 'mujahiddxn@gmail.com', 'mujahiddxn@gmail.com', '$2y$10$qwNmAxzso.LBA2vKUvmqW.IaSzIuEX/serfFCwrRBCXnIvXdI.75u', 'Roqayya Kousar', 'student', 'active', 0, '2026-04-22 10:54:08', '2026-04-22 10:54:08'),
(124, NULL, NULL, 'srinu.katukam@gmail.com', 'srinu.katukam@gmail.com', '$2y$10$aTCE5jpUISjuffKI67KWGeDOgy/z9gdlen1Q3Xuc6c6b4ee/cetwG', 'Katukam JashwanthTeja', 'student', 'active', 0, '2026-04-23 06:36:48', '2026-04-23 06:36:48'),
(125, NULL, NULL, 'kannayya4230@gmail.com', 'kannayya4230@gmail.com', '$2y$10$2MFNTRM6V5.vmPltVFekA.I1fpwf0jMFW45hbNP8xWpMUOSUAHGMy', 'Jagannatham Anirudh', 'student', 'active', 0, '2026-04-23 07:43:48', '2026-04-23 07:43:48'),
(126, NULL, NULL, 'thunikivani2@gmail.com', 'thunikivani2@gmail.com', '$2y$10$RQKkJHXwq1Ii/3I5I5RW.ucFw2ru32ZLG4Hh.8mhOoTjeufwcNeTe', 'Thuniki Vani', 'student', 'active', 0, '2026-04-23 09:16:06', '2026-04-23 09:16:06'),
(127, NULL, NULL, 'tvenkatesh7163@gmail.com', 'tvenkatesh7163@gmail.com', '$2y$10$kGrXNlmFC9wm4tcL3pRwLuOF13qPmnZUUmeWA7RmMnx5ID2nZGxK2', 'Thuniki Rishitha', 'student', 'active', 0, '2026-04-23 09:31:39', '2026-04-23 09:31:39'),
(128, NULL, NULL, 'vanajaannugula@gmail.com', 'vanajaannugula@gmail.com', '$2y$10$ilCJtwKJterhhEHWtFyn5eqp0FOAMS3KHIntw1Q0gntmE5VOlXt4m', 'Anugula Moksha Sri', 'student', 'active', 0, '2026-04-23 09:50:13', '2026-04-23 09:50:13'),
(129, NULL, NULL, 'sandhyanavva@gmail.com', 'sandhyanavva@gmail.com', '$2y$10$jE4ih6YtvaZCXn8jpuxkbuWMyyk8oPVNFFwCS2XBG9XLZ8U40W5NC', 'Navva Abhinandhan', 'student', 'active', 0, '2026-04-24 11:11:03', '2026-04-24 11:11:03'),
(130, NULL, NULL, 'bboinilaxmi@gmail.com', 'bboinilaxmi@gmail.com', '$2y$10$72h2zLDnHMhNp4Gtkcts2u3cGsynGl3nFztk0bNOF/Qb8nrwcxMCS', 'Boini Bharath Sai', 'student', 'active', 0, '2026-04-24 11:57:44', '2026-04-24 11:57:44'),
(131, NULL, NULL, 'charankontham0@gmail.com', 'charankontham0@gmail.com', '$2y$10$.0zM6SMwKjMgPJNq7BhJ7ew7gpGSOBGX1byHj8VHLA.DNEYxEOxqC', 'Kontham Charan', 'student', 'active', 0, '2026-04-25 05:10:15', '2026-04-25 05:10:15'),
(132, NULL, NULL, 'bommakanti.raju@gmail.com', 'bommakanti.raju@gmail.com', '$2y$10$f2XryjB3T42a5bbpmY.26uyGNELI/u9dZ3uAWt3o/HrZ/pQqIVHf2', 'Bommakanti Vedang', 'student', 'active', 0, '2026-04-25 05:31:58', '2026-04-25 05:31:58'),
(133, NULL, NULL, 'rameshkaripe26@gmail.com', 'rameshkaripe26@gmail.com', '$2y$10$7ldCE5n4gGeDH9VvsBLcp..L90ocH8fePzrn8p7u4rQz.QKNFgbJu', 'Karipe Rajavarshini', 'student', 'active', 0, '2026-04-25 05:54:20', '2026-04-25 05:54:20'),
(134, NULL, NULL, 'ravisaritharavisaritha8@gmail.com', 'ravisaritharavisaritha8@gmail.com', '$2y$10$I96yC3YqDgaQ8IFQTjwsvuOvXt6IRZ.3H5Dn23aOtCmrrN7TiJvWK', 'Godikekar Saxen', 'student', 'active', 0, '2026-04-25 06:19:52', '2026-04-25 06:19:52'),
(135, NULL, NULL, 'DHANIGOUD77@GMAIL.COM', 'DHANIGOUD77@GMAIL.COM', '$2y$10$JYLjv4L6TngDimMM0KAATujKcBq9wcRTcSYpLxLTKaxQmGmvgPQ9i', 'UTHKAM DHANURAJ', 'student', 'active', 0, '2026-04-25 06:25:20', '2026-04-25 06:25:20'),
(136, NULL, NULL, 'yyasmeenunnisabee@gmail.com', 'yyasmeenunnisabee@gmail.com', '$2y$10$Xi1YT0u4tSArJ7cke.JRL.AuovRBb3XUphsxVCHFzVtsV2Gw296yS', 'MOHAMMAD DOULATH KHAN', 'student', 'active', 0, '2026-04-25 08:29:45', '2026-04-25 08:29:45'),
(137, NULL, NULL, 'SHAIKKHYYUM0@GMAIL.COM', 'SHAIKKHYYUM0@GMAIL.COM', '$2y$10$X7AnGlofLEVoxq5/HKfCiOZhkm4s61MjumfjvgagnIJ79EHEOWigi', 'SHAIK SUHANA', 'student', 'active', 0, '2026-04-25 08:55:38', '2026-04-25 08:55:38'),
(138, NULL, NULL, 'KOMPELLYSHIVASAI@GAIL.COM', 'KOMPELLYSHIVASAI@GAIL.COM', '$2y$10$/Vj0iOZZdMIMyeApgzd.v.DLf5LvZmyX2QaCku7A2xYxPKRwF7HCi', 'FIRDOS BEGUM', 'student', 'active', 0, '2026-04-25 09:10:48', '2026-04-25 09:10:48'),
(139, NULL, NULL, 'UDDINABEAR268@GMAIL.COM', 'UDDINABEAR268@GMAIL.COM', '$2y$10$3LdBO/Da1TTh1af6lbQSd.xla2Yvsl0x3xa.XC2slRw781w2RPGpG', 'RIMSHA BEGUM', 'student', 'active', 0, '2026-04-25 09:20:33', '2026-04-25 09:20:33'),
(140, NULL, NULL, 'ANWERANWER5980@GMAIL.COM', 'ANWERANWER5980@GMAIL.COM', '$2y$10$Y8UJUCrXu6xIaNKS4TKZhOWmDduVt63r3ez14WyIwO7NZ5ZTlOHVW', 'SHAHISTHA', 'student', 'active', 0, '2026-04-25 09:40:44', '2026-04-25 09:40:44'),
(141, NULL, NULL, 'MK6509685@GMAIL.COM', 'MK6509685@GMAIL.COM', '$2y$10$c0X8H9Z2iyO.UeOAn4j7be79G7LizOMY406VZ2wXhvITT/mGhz7Su', 'AIMAN KHANAM', 'student', 'active', 0, '2026-04-25 09:52:09', '2026-04-25 09:52:09'),
(142, NULL, NULL, 'SSAMEER92420@GMAIL.COM', 'SSAMEER92420@GMAIL.COM', '$2y$10$7VqKqGUMlJMtRNdI2SFW1utEkCi/05lgeXW9vrB6x3eF0zjURSWyG', 'ALISHA', 'student', 'active', 0, '2026-04-25 10:01:47', '2026-04-25 10:01:47'),
(143, NULL, NULL, 'MOHAMMADCHANPASHA@GMAIL.COM', 'MOHAMMADCHANPASHA@GMAIL.COM', '$2y$10$PewqIl5DbR7a2eCn0IEYbOTpVMaClpPCdtADUmQ8OnBBnjk.qCrI6', 'ADIBA TABASSUM', 'student', 'active', 0, '2026-04-25 10:24:45', '2026-04-25 10:24:45'),
(144, 8, NULL, 'NIPUN-26-0010', 'brightenskills@gmail.com', '$2y$10$LPhMaZESoCUa8C2z43cdxuC8gJfOa/MsdbauNWdHVT76WQV.pFYla', NULL, 'franchise', 'active', 1, '2026-04-25 10:29:39', '2026-05-15 11:05:33'),
(145, NULL, NULL, 'AT0691429@GMAIL.COM', 'AT0691429@GMAIL.COM', '$2y$10$YpGZSppMDRB6rMKCNVu/EevjVlOJMK4dfWgbpZfFJPv/BeN8Vh9Ni', 'AYESHA TABASSUM', 'student', 'active', 0, '2026-04-25 10:34:13', '2026-04-25 10:34:13'),
(146, NULL, NULL, 'UMAIZA4592@GMAIL.COM', 'UMAIZA4592@GMAIL.COM', '$2y$10$Y6eGLRGVNRGymALR.I0n3er2t9PFUdd69LXEqsEj0QhBfUI2NZPue', 'JABENA BEGUM', 'student', 'active', 0, '2026-04-25 10:45:58', '2026-04-25 10:45:58'),
(147, NULL, NULL, 'mahaboobkhanmohammadmahaboobkh@gmail.com', 'mahaboobkhanmohammadmahaboobkh@gmail.com', '$2y$10$1Hj6NxkA3VMJbTUtr.qHpeJs.o0ViEQHkFV9Y.1.gAUU8FIrRuqx6', 'MOHAMMAD KHAMRUN UNNISA BEE', 'student', 'active', 0, '2026-04-27 05:04:07', '2026-04-27 05:04:07'),
(148, NULL, NULL, 'SHAFIYANAAZ296@GMAIL.COM', 'SHAFIYANAAZ296@GMAIL.COM', '$2y$10$LD7pjSam3yNCDOXoFJv0C.7EOmmvjEDULpxtWN8ngVJd3UyT4t0.6', 'SHAFIYA', 'student', 'active', 0, '2026-04-27 06:03:14', '2026-04-27 06:03:14'),
(149, NULL, NULL, 'SHAIKIRFAN33615@GMAIL.COM', 'SHAIKIRFAN33615@GMAIL.COM', '$2y$10$cfRqGC//K4ONhrJmzGgrYOJ8AkWzBeMl.V1hzg/yITJo6EACn7AWK', 'ZAMEEHA', 'student', 'active', 0, '2026-04-27 06:37:30', '2026-04-27 06:37:30'),
(150, NULL, NULL, 'MDARSHIYAFATHIMA@GMAIL.COM', 'MDARSHIYAFATHIMA@GMAIL.COM', '$2y$10$eKkSdYw1ja95jFFLkj9zH.V4rRk/hZCjVQ4Zmf40kx7isHCK/jci6', 'MOHAMMAD ARSHIYA FATHIMA', 'student', 'active', 0, '2026-04-27 06:49:23', '2026-04-27 06:49:23'),
(151, NULL, NULL, 'FATHIMAMOHAMMEDARFA@GMAIL.COM', 'FATHIMAMOHAMMEDARFA@GMAIL.COM', '$2y$10$mw3hwjMYfGCtUEZn3SKjMOkvGBX5h6EznTIMmiPHQTD0rPfQZW/sG', 'Mahammad Arfa Fathima', 'student', 'active', 0, '2026-04-27 06:55:02', '2026-04-27 06:55:02'),
(153, NULL, NULL, 'SHAIKHKOUSERPARVEENPRAVEEN@GMAIL.COM', 'SHAIKHKOUSERPARVEENPRAVEEN@GMAIL.COM', '$2y$10$R1IRtgjjG2U8z/Gjbi/PKeUZqcnUhqUt0JuNk2gs.QjoAls93gxxG', 'MAHE AFSHAN', 'student', 'active', 0, '2026-04-28 05:01:44', '2026-04-28 05:01:44'),
(154, NULL, NULL, 'MD8310398@GMAIL.COM', 'MD8310398@GMAIL.COM', '$2y$10$V/WzXCht/0CBMYBruQyCIuq69OnSYckQUi9nJarhm4Fk9euZig44u', 'SIMRAN TAHINYATH', 'student', 'active', 0, '2026-04-28 05:12:54', '2026-04-28 05:12:54'),
(155, NULL, NULL, 'SHAIKAYESHA9452@GMAIL.COM', 'SHAIKAYESHA9452@GMAIL.COM', '$2y$10$lNCizu/yHby/83ksjm6a8.cvmNAsPpODOiZ3QDwmI8k.pnJD8F4Va', 'Ayesha', 'student', 'active', 0, '2026-04-28 05:29:54', '2026-04-28 05:29:54'),
(156, NULL, NULL, 'MR.ABDULASLAM09@GMAIL.COM', 'MR.ABDULASLAM09@GMAIL.COM', '$2y$10$fvppt92p6mGsY60xWUB5xOCLBkcR.kL2TyHGFrLoQohKDDY1...Lm', 'Abdul Aslam', 'student', 'active', 0, '2026-04-28 06:27:46', '2026-04-28 06:27:46'),
(157, NULL, NULL, 'gajellijashwanth5312@gmail.com', 'gajellijashwanth5312@gmail.com', '$2y$10$9co5Y91CxOXxJz1OMOxam.Wk4C/oCUX1yXQnuGZZKXjTBh1j4XZoO', 'Gajjelli Jashwanth', 'student', 'active', 0, '2026-04-28 10:04:25', '2026-04-28 10:04:25'),
(158, 9, NULL, 'NIPUN-26-0011', 'ahvocandtechedu@gmail.com', '$2y$10$Ixvwzj.OY7bMrPcl0ePd7e3tqpXr.QC1OE5lJaFeRpfAotjtj2jiW', NULL, 'franchise', 'active', 1, '2026-04-28 17:31:47', '2026-05-15 11:05:33'),
(159, NULL, NULL, 'MADEEHAMADEEHATABASSUM@GMAIL.COM', 'MADEEHAMADEEHATABASSUM@GMAIL.COM', '$2y$10$ql4papASZTMlJKb6bAtxCOGt/3z4tic2DyO89By8nrdB2Q5A5fjbq', 'Maleeha Tabassum', 'student', 'active', 0, '2026-04-29 03:22:25', '2026-04-29 03:22:25'),
(160, NULL, NULL, 'RAHMATH786@GMAIL.COM', 'RAHMATH786@GMAIL.COM', '$2y$10$0.AA6m1MWavVHVnthieloOne41OrhiZ8slva1ZYj3fMi11kzfWdhK', 'Shainawaz Banu', 'student', 'active', 0, '2026-04-29 03:26:57', '2026-04-29 03:26:57'),
(161, NULL, NULL, 'AFFANASIFASI67@GMAIL.COM', 'AFFANASIFASI67@GMAIL.COM', '$2y$10$d/EmcHJuvVYHp8t6m57h3.A0ibN8nOB7BykqdkIlIfkj7lAXIdAbS', 'Alisha Naaz', 'student', 'active', 0, '2026-04-29 03:33:59', '2026-04-29 03:33:59'),
(162, NULL, NULL, 'YM0614983@GMAIL.COM', 'YM0614983@GMAIL.COM', '$2y$10$VhPY8erSUwMVENRbSIQrrec6Rkevg5FlbIXA/3spO1gqVF8BDhwUC', 'Mohammad Yaseen', 'student', 'active', 0, '2026-04-29 03:41:27', '2026-04-29 03:41:27'),
(163, NULL, NULL, 'SHAIKNOUMAN737@GMAIL.COM', 'SHAIKNOUMAN737@GMAIL.COM', '$2y$10$/TYjYl5aWK2tGuBF1seml.NJ0cZtfm9u4FCuObeaw3PVrOZ68VDNS', 'Shaik Nowman', 'student', 'active', 0, '2026-04-29 03:48:25', '2026-04-29 03:48:25'),
(164, NULL, NULL, 'POTHARAJURUTHWIK@GMAIL.COM', 'POTHARAJURUTHWIK@GMAIL.COM', '$2y$10$wwvtpQMRTt/kntSrzbGaU.O/OM.DA4H.UXp32dy.hMaeWzWKG7vxa', 'POTHARAJU RUTHWIK', 'student', 'active', 0, '2026-04-29 07:55:04', '2026-04-29 07:55:04'),
(165, NULL, NULL, 'ganadeep1000@gmail.com', 'ganadeep1000@gmail.com', '$2y$10$Pme2Ou1ofuRZxmwjpHZ7z.IJm5YbkL0zjv4j2RiH39d.oORNOLiNa', 'Chintakindi Madhuri', 'student', 'active', 0, '2026-04-29 10:02:00', '2026-04-29 10:02:00'),
(166, NULL, NULL, 'gouraiahpotharaju@gmail.com', 'gouraiahpotharaju@gmail.com', '$2y$10$8EUQqbydefluLBUUbd/iCOvO6eEE9yIHgKdsojsiJspooD9XeucDa', 'POTHARAJU MANEENDRA', 'student', 'active', 0, '2026-04-30 04:27:32', '2026-04-30 04:27:32'),
(167, NULL, NULL, 'CHOUKIRITHESH@GMAIL.COM', 'CHOUKIRITHESH@GMAIL.COM', '$2y$10$7hBASJFICKaZbsA.Dn0P3uUwJMR8tEWo4B9/mfx/tdMIQc/cQgVSW', 'CHOUKI RITHESH', 'student', 'active', 0, '2026-04-30 04:54:28', '2026-04-30 04:54:28'),
(168, NULL, NULL, 'PRAVANYAPULLURI05@GMAIL.COM', 'PRAVANYAPULLURI05@GMAIL.COM', '$2y$10$ZBMib1DU0Em4SfuFdV2XG.roTnetpc8gbEQANM.JM9.MtTHD2J.Y.', 'PULLURI PRAVANYA', 'student', 'active', 0, '2026-04-30 08:21:40', '2026-04-30 08:21:40'),
(169, NULL, NULL, 'VV799741@GMAIL.COM', 'VV799741@GMAIL.COM', '$2y$10$66MjzLJvM5FesAfGMvpgAe8Hxs8XvD284WQCWG1iWQhuEmigtACZK', 'PULLURI SOUJANYA', 'student', 'active', 0, '2026-04-30 08:45:18', '2026-04-30 08:45:18'),
(170, NULL, NULL, 'avaduthamadhu97@gmail.com', 'avaduthamadhu97@gmail.com', '$2y$10$hqrVc2aFI4VZCgBX34hF2eITmJiUmFVcdSZuox7YMtkyUW20zAjU.', 'Avadutha Varun', 'student', 'active', 0, '2026-04-30 10:21:29', '2026-04-30 10:21:29'),
(171, NULL, NULL, 'meherakhanam@gmail.com', 'meherakhanam@gmail.com', '$2y$10$v0G3gUZLYZtggY.YvoDz4.luVliUWrCZdpBPgb/M/lKAB79u2V43i', 'mehera khanam', 'student', 'active', 0, '2026-04-30 10:46:53', '2026-04-30 10:46:53'),
(172, NULL, NULL, 'afreen@gmail.com', 'afreen@gmail.com', '$2y$10$wTtUTJKm5Xsg.OjfsdKdk.Ob4jULwlYl8YAJJT233MlLVo7qErV8W', 'afreen', 'student', 'active', 0, '2026-04-30 10:55:19', '2026-04-30 10:55:19'),
(173, NULL, NULL, 'nameeramuskan@gmail.com', 'nameeramuskan@gmail.com', '$2y$10$E3Tc1jrsZ/VmZftVJnwTv.uhN5vILWuJspdotkfBCzbcYpW4xWdjq', 'nameera muskan', 'student', 'active', 0, '2026-04-30 11:02:01', '2026-04-30 11:02:01'),
(174, NULL, NULL, 'javerabegum@gmail.com', 'javerabegum@gmail.com', '$2y$10$lqLwEHdftPuVyMnIjxIGveE.gKSGHcw7zCbDlJJFrPzEuGfZ.8UiC', 'javera begum', 'student', 'active', 0, '2026-04-30 11:07:50', '2026-04-30 11:07:50'),
(175, NULL, NULL, 'salvatabassum@gmail.com', 'salvatabassum@gmail.com', '$2y$10$DKTFH9YWTxjV/0HS82ufsu6IDigVZU1xg0hNIzeCycvSXtdpxgCsO', 'salva tabassum', 'student', 'active', 0, '2026-04-30 11:11:42', '2026-04-30 11:11:42'),
(176, NULL, NULL, 'mdabuzar@gmail.com', 'mdabuzar@gmail.com', '$2y$10$/xCZ2tfVKPmSZG26Oq/ruuArzPynDdEA97DRYiKBgIwERpJDpW5JC', 'md abuzar', 'student', 'active', 0, '2026-04-30 11:17:21', '2026-04-30 11:17:21'),
(177, NULL, NULL, 'MOHAMMEDWASIF@GMAIL.COM', 'MOHAMMEDWASIF@GMAIL.COM', '$2y$10$jMaHVCaIisGFYOtC/zY9jOf556zSsKAUltU7Z.WCgdVZnVxjxmPhq', 'MOHAMMED WASIF', 'student', 'active', 0, '2026-04-30 11:19:56', '2026-04-30 11:19:56'),
(178, NULL, NULL, 'fouziyabhanu@gmail.com', 'fouziyabhanu@gmail.com', '$2y$10$1HXivfvwfP1sND9SsPodPeiwftDyGnGyHsyoWgEN2BQWWD67EMLhi', 'fouziya bhanu', 'student', 'active', 0, '2026-04-30 11:22:23', '2026-04-30 11:22:23'),
(179, NULL, NULL, 'aneesha@gmail.com', 'aneesha@gmail.com', '$2y$10$o1BP0EawubKcpOkNpIdpX.BkJtfW1UVg0YKTI8qxWKhehONpAdWUm', 'aneesha', 'student', 'active', 0, '2026-04-30 11:26:24', '2026-04-30 11:26:24'),
(180, NULL, NULL, 'UMAMASHIREEN@GMAIL.COM', 'UMAMASHIREEN@GMAIL.COM', '$2y$10$YNx5G5UEMicKawNqwbwE1u3qtuZU/v/XZVVo2fC3K0IdCDV98knuS', 'UMAMA SHIREEN', 'student', 'active', 0, '2026-04-30 11:26:29', '2026-04-30 11:26:29'),
(181, NULL, NULL, 'MDNowsheen@GMAil.com', 'MDNowsheen@GMAil.com', '$2y$10$E08O3YUNrcGm0oL20NZ9cuzW9wdapsmVR35daDBX8NqBp10QqMMOe', 'MD Nowsheen', 'student', 'active', 0, '2026-04-30 11:27:25', '2026-04-30 11:27:25'),
(182, NULL, NULL, 'yasmeensultana2@gmail.com', 'yasmeensultana2@gmail.com', '$2y$10$sk29/ngg0Hv6K4dr/0FtjekZjuybqxuSVEDPq0XaZu1VNISkdqlFa', 'yasmeen sultana', 'student', 'active', 0, '2026-04-30 11:32:15', '2026-04-30 11:32:15'),
(183, NULL, NULL, 'AFRAKHANAM@GMAIL.COM', 'AFRAKHANAM@GMAIL.COM', '$2y$10$.rZ2X3I.ip696wsJQ8f1iugGarJJdpDPUtQm68n68AMtA5IGCutW6', 'AFRA KHANAM', 'student', 'active', 0, '2026-04-30 11:34:05', '2026-04-30 11:34:05'),
(184, NULL, NULL, 'Afeefamefroz@gmail.com', 'Afeefamefroz@gmail.com', '$2y$10$b3NrqU2fo1JaW7ft3TRqDe.OoyOetMkyCbHq1oAh3A9yDoUJ3YaFq', 'Afeefa mefroz', 'student', 'active', 0, '2026-04-30 11:39:20', '2026-04-30 11:39:20'),
(185, NULL, NULL, 'SABAANJUM@GMAIL.COM', 'SABAANJUM@GMAIL.COM', '$2y$10$pXkYjJ7hSIFbgD7k7Nrz9OxxSGFG1NS6/xBL5kSw35Sh22ZYjvACa', 'SABA ANJUM', 'student', 'active', 0, '2026-04-30 11:39:36', '2026-04-30 11:39:36'),
(186, NULL, NULL, 'abdulmalik@gmail.com', 'abdulmalik@gmail.com', '$2y$10$c3N7XMN0ZNNPd7T5boHGXu6.qBjbyhGlmQJiFRfRnFh9gmvcHIJqS', 'abdul malik', 'student', 'active', 0, '2026-04-30 11:42:14', '2026-04-30 11:42:14'),
(187, NULL, NULL, 'MAREHAN@GMAIL.COM', 'MAREHAN@GMAIL.COM', '$2y$10$7JQVrVuiar3ZI5Px3mUwXent6b4deN95hDCMVijr9SIlaCk9TcHyO', 'MA REHAN', 'student', 'active', 0, '2026-04-30 11:45:46', '2026-04-30 11:45:46'),
(188, NULL, NULL, 'afifamarium@gmail.com', 'afifamarium@gmail.com', '$2y$10$NbNfu.dkUhFIZcg3EH1ooueHl4QL5Vu0MlMoKJ65dPGaNgfccOZNW', 'afifa marium', 'student', 'active', 0, '2026-04-30 11:46:08', '2026-04-30 11:46:08'),
(189, NULL, NULL, 'sumayyaparveen@gmail.com', 'sumayyaparveen@gmail.com', '$2y$10$DrhqvW0RHVrvBQaNPpxwd.ylB1qNCos0P9ifYCjSYyNpYO9vJZN5a', 'sumayya parveen', 'student', 'active', 0, '2026-04-30 11:49:50', '2026-04-30 11:49:50'),
(190, NULL, NULL, 'MOHAMMEDSHOAIB@GMAIL.COM', 'MOHAMMEDSHOAIB@GMAIL.COM', '$2y$10$7qijOWgSLafY/2UQMdk4ZObn3m7d2ZwSqdS7UxkgpC9bOE3dqAbKO', 'MOHAMMED SHOAIB', 'student', 'active', 0, '2026-04-30 11:50:50', '2026-04-30 11:50:50'),
(191, NULL, NULL, 'Abdulazeez@gmail.com', 'Abdulazeez@gmail.com', '$2y$10$9byqH1A9lbmNj4CIfH7HAuyy3LoMxRb/s92BDDILG1vo3G2Vkkmiu', 'Abdul Azeez', 'student', 'active', 0, '2026-04-30 11:51:37', '2026-04-30 11:51:37'),
(192, NULL, NULL, 'sabafirdous@gmail.com', 'sabafirdous@gmail.com', '$2y$10$yFPF0zQAknSXerP0zU1GIuf9bkh7nOI5ryfD/6ephMqrUhiPgaCy.', 'saba firdous', 'student', 'active', 0, '2026-04-30 11:53:34', '2026-04-30 11:53:34'),
(193, NULL, NULL, 'MOHAMMADFAZEED@GMAIL.COM', 'MOHAMMADFAZEED@GMAIL.COM', '$2y$10$6Zyj9uiLHE/aRXaxyNb82OfJE2eGDInPmk5aUSOqeuD4wpyIy/gSi', 'MOHAMMAD FAZEED', 'student', 'active', 0, '2026-04-30 11:56:46', '2026-04-30 11:56:46'),
(194, NULL, NULL, 'saniyafathima@gmail.com', 'saniyafathima@gmail.com', '$2y$10$Ku5gkAwIi6MAFW67NzZaaO6jM.wfTleh/F5gABgoXHLbPWWLAImSG', 'saniya fathima', 'student', 'active', 0, '2026-04-30 11:57:15', '2026-04-30 11:57:15'),
(195, NULL, NULL, 'ayeshamahveen@gmail.com', 'ayeshamahveen@gmail.com', '$2y$10$KMXyir0YYlEVFVYzw56uL.gpnYF22jMipd2OCAcvGLWfaiq2JGyWe', 'ayesha mahveen', 'student', 'active', 0, '2026-04-30 12:01:05', '2026-04-30 12:01:05'),
(196, NULL, NULL, 'mohammedrehanuddin@gmail.com', 'mohammedrehanuddin@gmail.com', '$2y$10$n1gURpjM6cvjYmSiF.G/ruFJ5wsb6Qz5eWngPQ2WdRMqKKtxmiaxC', 'Mohammed Rehanuddin', 'student', 'active', 0, '2026-04-30 12:02:34', '2026-04-30 12:02:34'),
(197, NULL, NULL, 'SANATHASLIMA@GMAIL.COM', 'SANATHASLIMA@GMAIL.COM', '$2y$10$IU8Gg7hIr33kfzBkwAyodO38LLToVFj6IymYDJ0DldlJW/rpaRGR2', 'SANA THASLIMA', 'student', 'active', 0, '2026-04-30 12:03:10', '2026-04-30 12:03:10'),
(198, NULL, NULL, 'mdsohailqureshi@gmail.com', 'mdsohailqureshi@gmail.com', '$2y$10$aLjwwMGEnbUhDwcyVT/lDOhFHjBO9z6o7aU9/3XK4n6sUJJiwRSSC', 'md sohail qureshi', 'student', 'active', 0, '2026-04-30 12:05:27', '2026-04-30 12:05:27'),
(199, NULL, NULL, 'MOHAMMADARSHAD@GMAIL.COM', 'MOHAMMADARSHAD@GMAIL.COM', '$2y$10$ppDWQ3FbJRz5Ignv7cQCeuRAh9yozZ5XzCpgVHNaD8eennmQy14tS', 'MOHAMMAD ARSHAD', 'student', 'active', 0, '2026-04-30 12:08:58', '2026-04-30 12:08:58'),
(200, NULL, NULL, 'mohammedreyyan@gmail.com', 'mohammedreyyan@gmail.com', '$2y$10$a1og7y.RDcOb4h9y.ZK2k.cSDb8KV/MgqvS6SputeJaeTue3k9vS6', 'Mohammed Rayyan', 'student', 'active', 0, '2026-04-30 12:13:13', '2026-04-30 12:13:13'),
(201, NULL, NULL, 'nehasaba@gmail.com', 'nehasaba@gmail.com', '$2y$10$jqP4ss/johesSeXPXyXtze0XsxPpWbW9rgSU188zl8/S0SmQh0fSq', 'neha saba', 'student', 'active', 0, '2026-04-30 12:15:31', '2026-04-30 12:15:31'),
(202, NULL, NULL, 'SHAIKMUDASSIR@GMAIL.COM', 'SHAIKMUDASSIR@GMAIL.COM', '$2y$10$40MOSRV2JoLfNb7uwblmie37WrwociTWT3PrPqexEOFVRvOjSOjuS', 'SHAIK MUDASSIR', 'student', 'active', 0, '2026-04-30 12:15:51', '2026-04-30 12:15:51'),
(203, NULL, NULL, 'shireenbegum@gmail.com', 'shireenbegum@gmail.com', '$2y$10$cpmb65Fvh.HxOFP8L9BOSe/I4Y7e2dtDTMHWDzGciL3G0ftR5NFJC', 'shireen begum', 'student', 'active', 0, '2026-04-30 12:20:13', '2026-04-30 12:20:13'),
(204, NULL, NULL, 'madeehafarheen@gmail.com', 'madeehafarheen@gmail.com', '$2y$10$VD1Xyqz13Y8X9GQguhMUle4ab2yzxVNTRie5yPhS81CnoWAEc1JaG', 'madeeha farheen', 'student', 'active', 0, '2026-04-30 12:24:39', '2026-04-30 12:24:39'),
(205, NULL, NULL, 'rimshasaba@gmail.com', 'rimshasaba@gmail.com', '$2y$10$u48xKbDsowNnvwnbNNXgsOVTb.7Q4EbXVVg3OZV6.U6evBlQjBEFy', 'rimsha saba', 'student', 'active', 0, '2026-04-30 12:27:56', '2026-04-30 12:27:56'),
(206, NULL, NULL, 'nneha74042@gmail.com', 'nneha74042@gmail.com', '$2y$10$JUZMpAft1BfJODmTzG4/R.NXphDc0BGg66BFspUGA/.b726dlVXgC', 'Neha Begum', 'student', 'active', 0, '2026-05-01 04:13:23', '2026-05-01 04:13:23'),
(207, NULL, NULL, 'shadabshaik01902@gmail.com', 'shadabshaik01902@gmail.com', '$2y$10$JbKFgwRVIhzvd57evndqCOyQOC9r9r3MPrYKX/C0WyseWSOG6AF4K', 'Saniya mirza', 'student', 'active', 0, '2026-05-01 04:21:34', '2026-05-01 04:21:34'),
(208, NULL, NULL, 'mdshafee0777@gmail.com', 'mdshafee0777@gmail.com', '$2y$10$pRYXlQXd2FIccZlQcDEiBuP16CSOxRYbmYCn8Rh9ld4QIOUgd6Fha', 'Neha Tabassum', 'student', 'active', 0, '2026-05-01 04:26:26', '2026-05-01 04:26:26'),
(209, NULL, NULL, 'shaikirfan2935@gmail.com', 'shaikirfan2935@gmail.com', '$2y$10$angU3Iny/YnXy9bjJ4dY4uqQ7yM2Uyqaia57xEWzflviNmx9GNV/O', 'Shaik Irfan', 'student', 'active', 0, '2026-05-01 04:38:58', '2026-05-01 04:38:58'),
(210, NULL, NULL, '9491397298@gmail.com', '9491397298@gmail.com', '$2y$10$sStXCQcKeEwKa7Hfqms14uNcoJHv4D1AxUqCkuITLgUzUvOxdztzm', 'Sana Tabassum', 'student', 'active', 0, '2026-05-01 04:44:48', '2026-05-01 04:44:48'),
(211, NULL, NULL, '7396483358@gmail.com', '7396483358@gmail.com', '$2y$10$a0x68sAfCf19R6q3Ua3k3OqtaCzg1NK/MziGNYRtLRxveRP5UPnKi', 'Mohd Shanawaz', 'student', 'active', 0, '2026-05-01 04:49:44', '2026-05-01 04:49:44'),
(212, NULL, NULL, '96408702004@gmail.com', '96408702004@gmail.com', '$2y$10$cdqn4wI23GnN2uv7G5TVxOhFoLymPSVZCv5rtpy5F/sR7vzCWrvSO', 'Saniya', 'student', 'active', 0, '2026-05-01 04:56:42', '2026-05-01 04:56:42'),
(213, NULL, NULL, '8143109127@gmail.com', '8143109127@gmail.com', '$2y$10$CmISQ8bCsEjeI9TRxv5WZesEKI0CUyan.dgMi.Hq7AJ.VwYa4r9nm', 'Afsha Thaharam', 'student', 'active', 0, '2026-05-01 05:02:33', '2026-05-01 05:02:33'),
(214, NULL, NULL, '9505977972@gmail.com', '9505977972@gmail.com', '$2y$10$CpSCjPYzJ1SVrHQcZPLwz.GKEIwdHjx8YTwz0jfP03mIBiXexgABq', 'Asma  Tabassum', 'student', 'active', 0, '2026-05-01 05:10:13', '2026-05-01 05:10:13'),
(215, NULL, NULL, 'aliyalatifabanu@gmail.com', 'aliyalatifabanu@gmail.com', '$2y$10$WLOTmSPNgVgHRZAdwMXsjOTAxY.QX1wON2i.2kO6xMECG.9OQdKei', 'ayesha mahereen', 'student', 'active', 0, '2026-05-01 05:18:31', '2026-05-01 05:18:31'),
(216, NULL, NULL, 'Magufran@gmail.com', 'Magufran@gmail.com', '$2y$10$viGYdbqT8T/XPk66KU/o/uyP8hM8gvbEUFnW8sBr3mX6MrbnT3Fka', 'MA . Gufran', 'student', 'active', 0, '2026-05-01 05:28:41', '2026-05-01 05:28:41'),
(217, NULL, NULL, 'officalnidakhana46@gmail.com', 'officalnidakhana46@gmail.com', '$2y$10$Pw51DY5hpeYICw1/0Lc2TuqRFtYx.vyE/LCrTP8oAynyUorkJVgEC', 'Needha Naaz', 'student', 'active', 0, '2026-05-01 05:32:37', '2026-05-01 05:32:37'),
(218, NULL, NULL, 'mohammadsabhat@gmail.com', 'mohammadsabhat@gmail.com', '$2y$10$4qkn2/j8vvVQKC7bS3bqCeu6fS6FtrhaF8a3dsweAmWEwqNQRQBZO', 'Mohammad Sabhat', 'student', 'active', 0, '2026-05-01 05:38:26', '2026-05-01 05:38:26'),
(219, NULL, NULL, 'PAEVEENBEGUM@GMAIL.COM', 'PAEVEENBEGUM@GMAIL.COM', '$2y$10$624GgReYhl5nTnfrCSCDJu.2wgnlkOKwLU8WvsvdkKV03YEOHamGK', 'MD SUMAIR', 'student', 'active', 0, '2026-05-01 05:41:49', '2026-05-01 05:41:49'),
(220, NULL, NULL, 'shaikmoiz@gmali.com', 'shaikmoiz@gmali.com', '$2y$10$HaYjWcxdzgpB22THheUeYOsHCTQsD4uP51tlz99SHnW27MwlLWz7C', 'Shaik moiz', 'student', 'active', 0, '2026-05-01 05:47:09', '2026-05-01 05:47:09'),
(221, NULL, NULL, '9032463899@gmail.com', '9032463899@gmail.com', '$2y$10$800uIJZkGtrvSwzc2yJNwOKe8n5eW7RLAh7wFMSJ3wpO0gbOvIsB.', 'Bushra Fathima', 'student', 'active', 0, '2026-05-01 05:53:23', '2026-05-01 05:53:23'),
(222, NULL, NULL, 'MOHAMMEDFASIUDDIN@GMAIL.COM', 'MOHAMMEDFASIUDDIN@GMAIL.COM', '$2y$10$xKweXz3ecGZ2sdPhYF5ao.eNYFRERV.k3/DRkTEAkq7M0gy29uGnW', 'MOHAMMED FASIUDDIN', 'student', 'active', 0, '2026-05-01 05:53:43', '2026-05-01 05:53:43'),
(223, NULL, NULL, 'mohammedayazuddin@gmail.com', 'mohammedayazuddin@gmail.com', '$2y$10$.NIaHDzNfIIc/bvsKWRCSuFZK5usWjylbYeFG9rjZDkHaeM47AKu2', 'Mohammed Ayazuddin', 'student', 'active', 0, '2026-05-01 05:56:06', '2026-05-01 05:56:06'),
(224, NULL, NULL, 'MOHAMMADSHASIUDDIN@GMAIL.COM', 'MOHAMMADSHASIUDDIN@GMAIL.COM', '$2y$10$N/fHehzDc.6gJA.Ei8ZCOuk2Hkfu0v3d76GIjBFlemKzJd4utWQ8K', 'MOHAMMAD SHASI UDDIN', 'student', 'active', 0, '2026-05-01 06:02:53', '2026-05-01 06:02:53'),
(225, NULL, NULL, 'kajaarshalanuddin@gmail.com', 'kajaarshalanuddin@gmail.com', '$2y$10$.u/oexFJrmZdF9Id1SwOpOEL3V.F4SWi6i93mczc6IYG4RuNZ2XG2', 'Khaja Arshalanuddin', 'student', 'active', 0, '2026-05-01 06:05:23', '2026-05-01 06:05:23'),
(226, NULL, NULL, '9573389422@gmail.com', '9573389422@gmail.com', '$2y$10$aoJhdjI2no8Au0QJUiRZQODpOscqJec5WOHoRGp7hMktMc6zTb9UG', 'Humera Anjum', 'student', 'active', 0, '2026-05-01 06:09:11', '2026-05-01 06:09:11'),
(227, NULL, NULL, 'MOHAMMADABDULSHAHED@GMAIL.COM', 'MOHAMMADABDULSHAHED@GMAIL.COM', '$2y$10$Y5ZItA7HsJQCbZRP3Rxsu.1pirsNYn8JRpMZzqzO3FfatoZn6oHSq', 'MOHAMMAD ABDUL SHAHED', 'student', 'active', 0, '2026-05-01 06:12:22', '2026-05-01 06:12:22'),
(228, NULL, NULL, 'armanahmad@gmail.com', 'armanahmad@gmail.com', '$2y$10$wLAiQCUJq7VeUTh7bryWM.3O1PpvlMrex79OmG0LRbxuZI4zF3u0a', 'Arman Ahmad', 'student', 'active', 0, '2026-05-01 06:17:08', '2026-05-01 06:17:08'),
(229, NULL, NULL, 'SUMAYYABEGUM@GMAIL.COM', 'SUMAYYABEGUM@GMAIL.COM', '$2y$10$cV3DB5JFDsE1PnTQErNEK.fF4erBj9qC/x8Fc36/wP7zeL//CBcJe', 'SUMAYYA BEGUM', 'student', 'active', 0, '2026-05-01 06:21:00', '2026-05-01 06:21:00'),
(230, NULL, NULL, 'HUSSAIN@GMAIL.COM', 'HUSSAIN@GMAIL.COM', '$2y$10$xaU49eQrpae15gufv/r0k.//evLDjT4tUt1ea8L25F1D5ipULdTxy', 'HUSSAIN', 'student', 'active', 0, '2026-05-01 06:26:00', '2026-05-01 06:26:00'),
(231, NULL, NULL, '9030620797@gmail.com', '9030620797@gmail.com', '$2y$10$y76bvz7KdItbEkXerbbXLuS/10VpNydDead/39GzddmwyZ/UZqvNy', 'Faria Banu', 'student', 'active', 0, '2026-05-01 06:26:11', '2026-05-01 06:26:11'),
(233, NULL, NULL, '9441529635@gmeil.com', '9441529635@gmeil.com', '$2y$10$Na5t41.fBCZj4Ff8X7jBmeCSm0LuZ37EFOVQ7.bfsZXFPyq8F8iM6', 'Javeria Begum', 'student', 'active', 0, '2026-05-01 06:36:58', '2026-05-01 06:36:58'),
(234, NULL, NULL, 'SANASAMREEN@GMAIL.COM', 'SANASAMREEN@GMAIL.COM', '$2y$10$JhsBzn.Qp/YrDwtqeRHrze.UCdRycvsuB915mZA9zkDiawPSjn46y', 'SANA SAMREEN', 'student', 'active', 0, '2026-05-01 06:41:27', '2026-05-01 06:41:27'),
(235, NULL, NULL, '9959904156@gmeil.com', '9959904156@gmeil.com', '$2y$10$OTRgQ6vHDSLWGyT41CloD.tVvD3PL78uzg3I3f2jj24.ca5JN97b6', 'Sumayya Tabassum', 'student', 'active', 0, '2026-05-01 06:45:49', '2026-05-01 06:45:49'),
(236, NULL, NULL, 'TAHSEENAKOUSAR@GMAIL.COM', 'TAHSEENAKOUSAR@GMAIL.COM', '$2y$10$k1aqFUxzHcERGXiO9mLd8uW2JiLmNz1MCQtJW2CwHh4JNj.Rb6JrC', 'TAHSEENA KOUSAR', 'student', 'active', 0, '2026-05-01 06:51:57', '2026-05-01 06:51:57'),
(237, NULL, NULL, '9951532848@gmeil.com', '9951532848@gmeil.com', '$2y$10$fogK0UTONNc4mDFXqcPvneACHH3Omp.ok1wjuvaTPP05h6tg0Zbee', 'Mohammed Saniya Begum', 'student', 'active', 0, '2026-05-01 06:54:19', '2026-05-01 06:54:19'),
(239, NULL, NULL, 'AAFIYANAAZ@GMAIL.COM', 'AAFIYANAAZ@GMAIL.COM', '$2y$10$hfyR0WAhhLJ20a9vXHmld.5xb0P0kP9028YM/rQLZse7L4gMdQF12', 'AAFIYA NAAZ', 'student', 'active', 0, '2026-05-01 07:09:16', '2026-05-01 07:09:16'),
(240, NULL, NULL, 'UMMEHANI@GMAIL.COM', 'UMMEHANI@GMAIL.COM', '$2y$10$X.dHxL1ufgbjJO0rlEMMjOUGh2DTbU0bRAzDpnfUeqZMuWO4hiUWq', 'UMME HANI', 'student', 'active', 0, '2026-05-01 07:14:43', '2026-05-01 07:14:43'),
(241, NULL, NULL, '9177393284@gmail.com', '9177393284@gmail.com', '$2y$10$nEukPdpGLU3FxDsv7R20kOS9EAyUKR2UrfJofVO6jwJsPnZ6dFupK', 'Atheef Shaik', 'student', 'active', 0, '2026-05-01 07:15:27', '2026-05-01 07:15:27'),
(242, NULL, NULL, 'MDTHOUFIQ@GMAIL.COM', 'MDTHOUFIQ@GMAIL.COM', '$2y$10$nBbmRAP1J8Jcwom1IcVatOZzB60l.wxf9MjUrIBgOJ/RWRFSbWFhK', 'MD THOUFIQ', 'student', 'active', 0, '2026-05-01 07:19:35', '2026-05-01 07:19:35'),
(243, NULL, NULL, '9963151026@gmeil.com', '9963151026@gmeil.com', '$2y$10$hxObKhX/fMOcHRhvI3JLHuj5oM6qYbGZWwvmItpc2eCPhTYIJLCJq', 'Orwa Khanam', 'student', 'active', 0, '2026-05-01 07:22:40', '2026-05-01 07:22:40'),
(244, NULL, NULL, 'KOUSARFATHIMA@GMAIL.COM', 'KOUSARFATHIMA@GMAIL.COM', '$2y$10$DueecORTQNryji6PnabN0.Se.lmxA2IIyAY9Xno066VAfqvK61ao2', 'KOUSAR FATHIMA', 'student', 'active', 0, '2026-05-01 07:25:37', '2026-05-01 07:25:37'),
(245, NULL, NULL, '9912677152@gmeil.com', '9912677152@gmeil.com', '$2y$10$8rAJCJTEJXfIL1tkKFvsR.KVgRdVEFirmI63rB2qbzQaA1wcngC8.', 'Rimsha Maheen', 'student', 'active', 0, '2026-05-01 07:30:37', '2026-05-01 07:30:37'),
(246, NULL, NULL, 'AYESHASIDDIQUA@GMAIL.COM', 'AYESHASIDDIQUA@GMAIL.COM', '$2y$10$EQPWWUhOOqW3rlOp8d41OuxKxR4PQs6yG.qjPr2XRoT4Jo01F2tS.', 'AYESHA SIDDIQUA', 'student', 'active', 0, '2026-05-01 07:33:33', '2026-05-01 07:33:33'),
(247, NULL, NULL, 'ISHRATFATEMASHAIKHSHABHIR@GMAIL.COM', 'ISHRATFATEMASHAIKHSHABHIR@GMAIL.COM', '$2y$10$nu0lT09Wx34/PBf6xXU9KeCaFdyJ.joyCRWZYFsvCUXHC1HH6qMRS', 'ISHRAT FATEMA SHAIKH SHABHIR', 'student', 'active', 0, '2026-05-01 07:44:43', '2026-05-01 07:44:43'),
(248, NULL, NULL, '9912677152saba@gmeil.com', '9912677152saba@gmeil.com', '$2y$10$IZMCUtrjBDQ3WGKnB1dSaOiChONFAAFDt1VGLRklYh515/HK13Ifu', 'Saba Parveen', 'student', 'active', 0, '2026-05-01 07:45:40', '2026-05-01 07:45:40'),
(249, NULL, NULL, 'AFIFAMAHVISH@GMAI.COM', 'AFIFAMAHVISH@GMAI.COM', '$2y$10$2vmiNCVnHcFEiDqSGNz1qOy1BCBttaVywSKhuOVc7CA3l.6ZI1NE6', 'AFIFA MAHVISH', 'student', 'active', 0, '2026-05-01 07:50:07', '2026-05-01 07:50:07'),
(250, NULL, NULL, 'SHARIQAMEHREEN@GMAIL.COM', 'SHARIQAMEHREEN@GMAIL.COM', '$2y$10$c4AtVlOepuglPpoKg7075uDyopK8TuRxMpnNwjBypabPiz8kqKodS', 'SHARIQA MEHREEN', 'student', 'active', 0, '2026-05-01 07:55:04', '2026-05-01 07:55:04'),
(251, NULL, NULL, 'M.DSUFIYAN@GMAIL.COM', 'M.DSUFIYAN@GMAIL.COM', '$2y$10$3ucHtoUaIJ0CJkqSrWQAyOlpHy6vz.mL5xu9XfDRiS2aOEtog97M6', 'M.D SUFIYAN', 'student', 'active', 0, '2026-05-01 08:00:14', '2026-05-01 08:00:14'),
(252, NULL, NULL, 'SHAIKFURKHAN@GMAIL.COM', 'SHAIKFURKHAN@GMAIL.COM', '$2y$10$MtpEi2FHL1yL9gJp1i/Ime7B8/TolLp1GwdhadkoRM0cNp83pHwDG', 'SHAIK FURKHAN', 'student', 'active', 0, '2026-05-01 08:03:43', '2026-05-01 08:03:43'),
(253, NULL, NULL, 'ZAINABFATHIMA@GMAIL.COM', 'ZAINABFATHIMA@GMAIL.COM', '$2y$10$Ym.5g05TnQ6z8OHz8ZznleOPQAwu7bMWENPM2FLfY6wYPal4Z0kga', 'ZAINAB FATHIMA', 'student', 'active', 0, '2026-05-01 08:06:41', '2026-05-01 08:06:41'),
(254, NULL, NULL, 'saniyafirdouse@gmail.com', 'saniyafirdouse@gmail.com', '$2y$10$FJu3gaEeQ25HYs1kLbC6rejsiYJ1BMD0.LGhJF1A6iNcKVnZAK50u', 'Saniya Firdouse', 'student', 'active', 0, '2026-05-01 08:39:37', '2026-05-01 08:39:37'),
(255, NULL, NULL, 'sadiyafarheen@gmail.com', 'sadiyafarheen@gmail.com', '$2y$10$y3C/LlB4DBz2ugf5QpDwfOwIuWc.4ygGjNMMqwipmQQt5i8RyjuCC', 'Sadiya Farheen', 'student', 'active', 0, '2026-05-01 08:50:28', '2026-05-01 08:50:28'),
(256, NULL, NULL, 'salwasidra@gmail.com', 'salwasidra@gmail.com', '$2y$10$9fjjjQBsfGJ4.FTeGOBodOgrgx4rlaJGuGDQslM.O2Vjgp9O5a/vG', 'Salwa Sidra', 'student', 'active', 0, '2026-05-01 08:58:23', '2026-05-01 08:58:23'),
(257, NULL, NULL, 'shafiyafirdous@gmail.com', 'shafiyafirdous@gmail.com', '$2y$10$R7NLT07kKWYkLJmLfOgnluN4jEyUym7lvFDYP/rpW0HmHRJqPc.b2', 'Shafiya Firdous', 'student', 'active', 0, '2026-05-01 09:08:23', '2026-05-01 09:08:23'),
(259, NULL, NULL, 'shaistaanees@gmail.com', 'shaistaanees@gmail.com', '$2y$10$fjQEpESaJNTv/DuuF.GZfuPV.TCJbU3RO2qlJlp4qfvUv.kbLId9O', 'shaista anees', 'student', 'active', 0, '2026-05-01 09:21:17', '2026-05-01 09:21:17'),
(260, NULL, NULL, 'zariyakousar@gmail.com', 'zariyakousar@gmail.com', '$2y$10$/.wZKQh614.3k1hK4aOL2O5832/WCTPJKE9qK3w.QOaVEkGlT6K96', 'zariya kousar', 'student', 'active', 0, '2026-05-01 09:25:10', '2026-05-01 09:25:10'),
(261, NULL, NULL, 'naziyafirdous@gmail.com', 'naziyafirdous@gmail.com', '$2y$10$5PJmSwV5CguRrCmQUEa0U.fYnsiQm4r/87pCWg77308ziNdis.GhW', 'naziya firdous', 'student', 'active', 0, '2026-05-01 09:28:40', '2026-05-01 09:28:40'),
(263, NULL, NULL, 'munazzabegum@gmail.com', 'munazzabegum@gmail.com', '$2y$10$dphjnyu8s3yniu8ftK778uutn1B/eK0i2pFE1W8ESiy.M8wfC27bC', 'Munazza Begum', 'student', 'active', 0, '2026-05-01 09:31:22', '2026-05-01 09:31:22'),
(264, NULL, NULL, 'rozisultana@gmail.com', 'rozisultana@gmail.com', '$2y$10$hzc4MHdn8qqSh8Ho4ZVkN.iDjWCnO9II6cRLczx6ykKnTV5mG8omC', 'rozi sultana', 'student', 'active', 0, '2026-05-01 09:31:52', '2026-05-01 09:31:52'),
(265, NULL, NULL, 'shaziya@gmail.com', 'shaziya@gmail.com', '$2y$10$dnxA.px0fKh2eb1jDZENNu7744A0tAS6AiRgeVJ9K8VZ9a0dRytyG', 'shaziya', 'student', 'active', 0, '2026-05-01 09:35:11', '2026-05-01 09:35:11'),
(266, NULL, NULL, 'IrfanaBegum@gmail.com', 'IrfanaBegum@gmail.com', '$2y$10$J66Y5R.BIYP2t7S4pMcQn.BfZM/PH8bFL/apgop6H2aoSPV4x.05W', 'Irfana Begum', 'student', 'active', 0, '2026-05-01 09:37:28', '2026-05-01 09:37:28'),
(268, NULL, NULL, 'anwarisulthana@gmail.com', 'anwarisulthana@gmail.com', '$2y$10$KXr7Pm0KkowJs.CDrls0.uOJtbyWjbLAprchkglxZfV6GcSc.WESq', 'anwari sulthana', 'student', 'active', 0, '2026-05-01 09:42:23', '2026-05-01 09:42:23'),
(269, NULL, NULL, 'arshiyatabassum@gmail.com', 'arshiyatabassum@gmail.com', '$2y$10$9w69It36pSAKpGu1JFqy4uyOOsx.0EWsItydOiHvXtLOiY5bqiICK', 'arshiya tabassum', 'student', 'active', 0, '2026-05-01 09:43:22', '2026-05-01 09:43:22'),
(270, NULL, NULL, 'sufiyatabassum@gmail.com', 'sufiyatabassum@gmail.com', '$2y$10$IFQ06A2309Y0YlG/3k2Uaub.fxJOfrArfjCxcW9Vj.1MFGo9NfnuS', 'sufiya tabassum', 'student', 'active', 0, '2026-05-01 09:46:47', '2026-05-01 09:46:47'),
(271, NULL, NULL, 'anamBasri@gmail.com', 'anamBasri@gmail.com', '$2y$10$wcmFS.a.RC/4D1Eqw3oYx.DrgUz8H2wEUe2YLCklsY/DEttn.hqKy', 'anam Basri', 'student', 'active', 0, '2026-05-01 09:47:43', '2026-05-01 09:47:43'),
(273, NULL, NULL, 'zebafarheen@gmail.com', 'zebafarheen@gmail.com', '$2y$10$lRkosgG0pqS7dPPXr5DUl.WEVsaavuC3qgFO.p7yGWCf5rklV8cDW', 'zeba farheen', 'student', 'active', 0, '2026-05-01 09:51:18', '2026-05-01 09:51:18'),
(274, NULL, NULL, 'nousheenanjum@gmail.com', 'nousheenanjum@gmail.com', '$2y$10$LfzzYKRuUAOA4/EkCogdfejXkvbhdcwUoOSoQkmITdX6Wh3UdDtKq', 'nousheen anjum', 'student', 'active', 0, '2026-05-01 09:54:25', '2026-05-01 09:54:25'),
(275, NULL, NULL, 'farhana@gmail.com', 'farhana@gmail.com', '$2y$10$rQBZczZIKe7eoGifNEbgWuNGnvv0yl0KUGErd9awhCkysHkRpRo.2', 'farhana', 'student', 'active', 0, '2026-05-01 09:54:49', '2026-05-01 09:54:49'),
(276, NULL, NULL, 'afshankousar@gmail.com', 'afshankousar@gmail.com', '$2y$10$/Z6z1EBlCrntea0yqNUI3ObJYD9PpwJTgFEIBiUTF0XqCofMtklXe', 'afshan kousar', 'student', 'active', 0, '2026-05-01 09:57:23', '2026-05-01 09:57:23'),
(277, NULL, NULL, 'mohammadpraveeenbegum@gmail.com', 'mohammadpraveeenbegum@gmail.com', '$2y$10$myBg.ht/v8qcOYRKJg.XR.Ps4YtQzSeNBxACyBOybcfMWB9MlzKiu', 'mohammad praveeen begum', 'student', 'active', 0, '2026-05-01 09:58:59', '2026-05-01 09:58:59'),
(279, NULL, NULL, 'safuramarium@gmail.com', 'safuramarium@gmail.com', '$2y$10$SqeeyiGsyuKgHb66Z2DV5u5/Y7b4/XM6jXv4oE9at8Y5cC2RuSS7i', 'safura marium', 'student', 'active', 0, '2026-05-01 10:03:14', '2026-05-01 10:03:14'),
(282, NULL, NULL, 'rebbaslavanyayadav@gmail.com', 'rebbaslavanyayadav@gmail.com', '$2y$10$RZmg.mDyM1Qs/O1G/etgYOM1aQj5IIp4UErdWTvxwo2mIaseDVNEq', 'Rebbas Niharika', 'student', 'active', 0, '2026-05-01 10:17:05', '2026-05-01 10:17:05'),
(284, NULL, NULL, 'akshaynani946@gmail.com', 'akshaynani946@gmail.com', '$2y$10$06MHO3QocJT6F8yerGsgkOnlJ5.UFwGehnzm56g.lOmrzbBhfo3s6', 'Shanigarapu Akshay Kumar', 'student', 'active', 0, '2026-05-01 11:01:22', '2026-05-01 11:01:22'),
(285, NULL, NULL, 'mdrizwan@gmail.com', 'mdrizwan@gmail.com', '$2y$10$GuNfrqVQ6wtL3P0pu2FfI.a3Ui9dspn0bsx67a.Sa92x9E7k7N3tW', 'Md Rizwan', 'student', 'active', 0, '2026-05-01 12:09:15', '2026-05-01 12:09:15'),
(286, NULL, NULL, 'Arshiyafirdous@gmail.com', 'Arshiyafirdous@gmail.com', '$2y$10$g7wEFScKPmph/10nD9QPIO.ejUf8EPQ1Zqq2KttC1GpfJfyUxL8j2', 'Arshiya Firdous', 'student', 'active', 0, '2026-05-01 12:09:53', '2026-05-01 12:09:53'),
(287, NULL, NULL, 'sanafirdouse@gmail.com', 'sanafirdouse@gmail.com', '$2y$10$4H8AH5JdYb/Vhu.GiloAAeCBbAhYO5OIkrO3.9UZ6RhUU61STYL1y', 'Sana firdouse', 'student', 'active', 0, '2026-05-01 12:16:32', '2026-05-01 12:16:32'),
(288, NULL, NULL, 'fidafaiaza@gmail.com', 'fidafaiaza@gmail.com', '$2y$10$TJQVH6GS2cIffeEohnXxM.Ib3fwD5nmruqzT5L5cIokSUfCDBFnaS', 'Fida faiaza', 'student', 'active', 0, '2026-05-01 12:17:29', '2026-05-01 12:17:29'),
(289, NULL, NULL, 'Ayeshafirdouse@gmail.com', 'Ayeshafirdouse@gmail.com', '$2y$10$S2E3xQ1.hwG.51oNTP575.yClVfF4vKd.u6by6Jjs0FknNTRS1TKy', 'Ayesha Firdouse', 'student', 'active', 0, '2026-05-01 12:24:02', '2026-05-01 12:24:02'),
(290, NULL, NULL, '8500953904@gmail.com', '8500953904@gmail.com', '$2y$10$EvNCGmI0wLQ60WItWkSsd.EQVSuxk.SUBIf6u6AaukQcFY996Zc2G', 'sana', 'student', 'active', 0, '2026-05-02 04:36:11', '2026-05-02 04:36:11'),
(291, NULL, NULL, '7702421200@gmail.com', '7702421200@gmail.com', '$2y$10$KunfiQjNNZg/WzZ.yXCIT.pPxG1OMu.3aAAEPghlCDfsqY6PjemRO', 'Mahek Begum', 'student', 'active', 0, '2026-05-02 04:44:05', '2026-05-02 04:44:05'),
(292, NULL, NULL, '9398658134@gmail.com', '9398658134@gmail.com', '$2y$10$sEZMGmhFkeOqRKR0G4gCourEVxpxmxzvYfi/gNgqRPhtE0YzXtjX6', 'samar mahin', 'student', 'active', 0, '2026-05-02 05:12:25', '2026-05-02 05:12:25'),
(293, NULL, NULL, 'javvagilavanya@gmail.com', 'javvagilavanya@gmail.com', '$2y$10$QrmX9NyekUIWixLkScV9aexXm8mrikmUBFj6ll.XsEePSVkYm6dou', 'Javvaji Srinidhi', 'student', 'active', 0, '2026-05-02 05:13:12', '2026-05-02 05:13:12'),
(294, NULL, NULL, 'KashifaNayyer@gmail.com', 'KashifaNayyer@gmail.com', '$2y$10$VsSm.YbliHkzBpF.fkK3S.N2II1jc6YP0WtjKRzTytz0lhlJjRYG6', 'Kashifa Nayyer', 'student', 'active', 0, '2026-05-02 05:42:13', '2026-05-02 05:42:13'),
(295, NULL, NULL, 'Areebaslam@gmail.com', 'Areebaslam@gmail.com', '$2y$10$7ULzF0op6u5aEtdml8x36OZmWbXdIDou0OQ335pxQF7BL.wI4.dFO', 'Areeb Aslam', 'student', 'active', 0, '2026-05-02 05:47:34', '2026-05-02 05:47:34');
INSERT INTO `users` (`id`, `school_id`, `franchise_id`, `username`, `email`, `password_hash`, `name`, `role`, `status`, `email_verified`, `created_at`, `updated_at`) VALUES
(296, NULL, NULL, 'Mohammedrayan@gmail.com', 'Mohammedrayan@gmail.com', '$2y$10$57i5hdLwE1siDREpG1ecXulsMStTNYMwEM9hZlDtE94fkpehRSXYS', 'Mohammed Rayan', 'student', 'active', 0, '2026-05-02 05:52:45', '2026-05-02 05:52:45'),
(297, NULL, NULL, 'MOHAMMEDTALHA@GMAIL.COM', 'MOHAMMEDTALHA@GMAIL.COM', '$2y$10$V4LNFf71w35KGjzBI9bfqexE/5bHSczHPysoUSflRdHmYdiqGFhA6', 'MOHAMMED TALHA', 'student', 'active', 0, '2026-05-02 09:53:38', '2026-05-02 09:53:38'),
(298, NULL, NULL, 'mdfarhan@gmail.com', 'mdfarhan@gmail.com', '$2y$10$d8OD8SjQ.kkOxZ7g/fZqi.3NPAJm8BMkngek0UW8B7/EB.n4cFKpy', 'MD farhan', 'student', 'active', 0, '2026-05-02 09:54:55', '2026-05-02 09:54:55'),
(299, NULL, NULL, 'veluvaisrnivasktl@gmail.com', 'veluvaisrnivasktl@gmail.com', '$2y$10$DYuI2XFDq06C7NBnob2KvuIodXLzWQqtLcWocr0RqbtjN3WoJDn/G', 'veluvai vedansh', 'student', 'active', 0, '2026-05-02 10:05:15', '2026-05-02 10:05:15'),
(300, NULL, NULL, 'rachamadugurupa@gmail.com', 'rachamadugurupa@gmail.com', '$2y$10$7Fddb/CwYhRwPP58334wGOfF5dNxxS4lHSEXSTHxsaF878KGP18S6', 'R. Navaneeth Rao', 'student', 'active', 0, '2026-05-02 10:08:17', '2026-05-02 10:08:17'),
(301, NULL, NULL, 'KEERTHANABADAVENI16@GMAIL.COM', 'KEERTHANABADAVENI16@GMAIL.COM', '$2y$10$/MShA3/rm5qHa3iGQ.FDHui8JcFJvRQ21ze9nAVh9LvB.Pjyf68SK', 'BADHAVENI SUSHANK', 'student', 'active', 0, '2026-05-02 10:11:45', '2026-05-02 10:11:45'),
(302, NULL, NULL, 'MD.KHAJASUBHANUDDIN@GMAIL.COM', 'MD.KHAJASUBHANUDDIN@GMAIL.COM', '$2y$10$ubhBRpG07UIkGuWP6Upy1OiUsmwVFgt9Jyyal7bfOJZV2aflrHG4O', 'MD.KHAJA SUBHANUDDIN', 'student', 'active', 0, '2026-05-02 10:17:01', '2026-05-02 10:17:01'),
(303, NULL, NULL, 'lathamarupaka9@gmail.com', 'lathamarupaka9@gmail.com', '$2y$10$NDH09ohsC3PMqB87TkrYteMGfpeD73pfkE7sBioOjcflsaSRoXq9O', 'M . Maneeshwar', 'student', 'active', 0, '2026-05-02 10:17:49', '2026-05-02 10:17:49'),
(304, NULL, NULL, 'GURRALAVISHNUVARDHAN@GMAIL.COM', 'GURRALAVISHNUVARDHAN@GMAIL.COM', '$2y$10$4XrETxtV46onnxQcLbkm/uvq5ES29.ODsqsBHi7Cg/1yWluznkxue', 'GURRALA VISHNUVARDHAN', 'student', 'active', 0, '2026-05-02 10:21:05', '2026-05-02 10:21:05'),
(305, NULL, NULL, 'HAVISH@GMAIL.COM', 'HAVISH@GMAIL.COM', '$2y$10$0hPBayY9a35yzfSJiDcn6Oio9Raf4S5Kz9gjlY2jMxFJj2GU.LhB.', 'B. HAVISH', 'student', 'active', 0, '2026-05-02 10:30:55', '2026-05-02 10:30:55'),
(306, NULL, NULL, 'rajvemulawada097@gmail.com', 'rajvemulawada097@gmail.com', '$2y$10$fjZZYWy/S4nBUCNoGWhoVe8F.EbD6SKMdwYsPtXtnljZfDmlAjHGa', 'Vemmulavada. Rishikumar', 'student', 'active', 0, '2026-05-02 10:31:52', '2026-05-02 10:31:52'),
(307, NULL, NULL, 'SHAIKAFAN@GMAIL.COM', 'SHAIKAFAN@GMAIL.COM', '$2y$10$BF.aw.SMlM6zO718.TeuweM5Wtc9xcBcxB0CUs7W3Z2Op9euFO2D6', 'SHAIK AFAN', 'student', 'active', 0, '2026-05-02 10:34:24', '2026-05-02 10:34:24'),
(308, NULL, NULL, 'Abhigna@gmail.com', 'Abhigna@gmail.com', '$2y$10$DGvSu/YSpKImctQhHGaYEuqfTcOIh7qVlyQngiMltrW/N3TiwKOse', 'Abhigna', 'student', 'active', 0, '2026-05-02 10:38:10', '2026-05-02 10:38:10'),
(309, NULL, NULL, 'ABDULBASEER@GAMIL.COM', 'ABDULBASEER@GAMIL.COM', '$2y$10$pFR7mmB51RIwBgGvp5yLWuZvRgQhMa4n0VA9U0oUKl3y14Bf1Tp1C', 'ABDUL BASEER', 'student', 'active', 0, '2026-05-02 10:38:24', '2026-05-02 10:38:24'),
(310, NULL, NULL, 'GANGAMAHI@GMAIL.COM', 'GANGAMAHI@GMAIL.COM', '$2y$10$URzHnkjmrnGBL3ylHjoyIOvJIcEZYFGgFOoqN/CQMlxbW7HttawUC', 'GANGA MAHI', 'student', 'active', 0, '2026-05-02 10:44:31', '2026-05-02 10:44:31'),
(311, NULL, NULL, 'gatlaramesh548@gmail.com', 'gatlaramesh548@gmail.com', '$2y$10$OIVo6snskiXPnHZQkdRSHOIE8OzCGW9H5i7cDs6VVzYOfhsmRK2TW', 'Gatla. Dikshith', 'student', 'active', 0, '2026-05-02 10:45:47', '2026-05-02 10:45:47'),
(312, NULL, NULL, 'myakalakruthiksai@gmail.com', 'myakalakruthiksai@gmail.com', '$2y$10$oeeBW6ChDcKrHvfjS0VWOOLITktxiYCeioUXcxat9f2ltq/P.CJ/i', 'Myakala Kruthik sai', 'student', 'active', 0, '2026-05-02 10:46:29', '2026-05-02 10:46:29'),
(313, NULL, NULL, 'VEMULAVADARISHIKA@gmail.com', 'VEMULAVADARISHIKA@gmail.com', '$2y$10$lhslR3oBPCTO06uGKw2SPuXFPiOOQaT1QY.QNpvCoBgpNhjgEoWKO', 'VEMULAVADA RISHIKA', 'student', 'active', 0, '2026-05-02 10:49:25', '2026-05-02 10:49:25'),
(314, NULL, NULL, 'SANDARAGRIHARSHINI@GMAIL.COM', 'SANDARAGRIHARSHINI@GMAIL.COM', '$2y$10$Qpynof5uJQbuvGL18jrggO/g1hjXR7S6xf5NtaiduJcR3vOyyjofa', 'SANDARAGRI HARSHINI', 'student', 'active', 0, '2026-05-02 10:52:54', '2026-05-02 10:52:54'),
(315, NULL, NULL, 'shekar9492@gmail.com', 'shekar9492@gmail.com', '$2y$10$hXgiB2uNrm5eg9.hAM2JiO7vNNEEAwpdX2Mpl0pTlbKHNSXc6T3gi', 'Adepu Lalith Chandra', 'student', 'active', 0, '2026-05-02 10:55:03', '2026-05-02 10:55:03'),
(316, NULL, NULL, 'zahooruddin9177@gmail.com', 'zahooruddin9177@gmail.com', '$2y$10$YEvLX2e2zxyAdKjX3tMdNulTGL0zAKgyEBQwIWfy6z2JhsGlly/aK', 'Md Ziyauddin', 'student', 'active', 0, '2026-05-02 10:56:55', '2026-05-02 10:56:55'),
(317, NULL, NULL, 'Gouthamchandra@gmail.com', 'Gouthamchandra@gmail.com', '$2y$10$gSv7BcWc.aKugg/8brp.AeFsIX6FTrST3XzhqWPXftCZrNBk2wQTi', 'Goutham Chandra thokala', 'student', 'active', 0, '2026-05-02 11:02:39', '2026-05-02 11:02:39'),
(318, NULL, NULL, 'RYAPANIVIDISHA@GMAIL.COM', 'RYAPANIVIDISHA@GMAIL.COM', '$2y$10$eGvljO6y0iowcnveWxbTTuIGUUXmbb9UGSS6rt4IbBATkrPhcX3Zq', 'RYAPANI VIDISHA', 'student', 'active', 0, '2026-05-02 11:07:22', '2026-05-02 11:07:22'),
(319, NULL, NULL, 'davakanasavitha@gmail.com', 'davakanasavitha@gmail.com', '$2y$10$4eaS0ZyYzC0HdCAW1PMun.xZLfw1iZq5ap.O6oPSjuEZY8r3vAPby', 'Davakana . Navya', 'student', 'active', 0, '2026-05-02 11:10:01', '2026-05-02 11:10:01'),
(320, NULL, NULL, 'MEENAJA@GAIL.COM', 'MEENAJA@GAIL.COM', '$2y$10$gganIJPa1JAXQUQxt6ieUeTh/sdDB3DPaEHAxf5lLB4t6SUGl1Ptm', 'G.MEENAJA', 'student', 'active', 0, '2026-05-02 11:11:27', '2026-05-02 11:11:27'),
(321, NULL, NULL, 'Rapoluuddish@gmail.com', 'Rapoluuddish@gmail.com', '$2y$10$Ma7sGq3ErMUv6h2r67IIVe6WAjdYItKUZQg7HoAPAQVhVC5PLPZdS', 'Rapolu Uddish', 'student', 'active', 0, '2026-05-02 11:14:25', '2026-05-02 11:14:25'),
(322, NULL, NULL, 'VIGNESH@GMAIL.COM', 'VIGNESH@GMAIL.COM', '$2y$10$M/h6FsSU6S56OdSF2fBL5OyiSWz.l94j2fRxsYW5NC5lDj9/uyZby', 'N.VIGNESH', 'student', 'active', 0, '2026-05-02 11:14:43', '2026-05-02 11:14:43'),
(323, NULL, NULL, 'velupulaanil@gmail.com', 'velupulaanil@gmail.com', '$2y$10$ooo3tHSYWftBBnodmDX4LOYw/q5dFAN4pJCgFr4xAh9QmoYdtE87K', 'Velupula Anil', 'student', 'active', 0, '2026-05-02 11:16:54', '2026-05-02 11:16:54'),
(324, NULL, NULL, 'Shaiksaleem@gmail.com', 'Shaiksaleem@gmail.com', '$2y$10$5ttY0W8RCykE9riUSDUZHeSImjvZh4BDgLZ2MArbb80eeg90hQqpK', 'Shaik Saleem', 'student', 'active', 0, '2026-05-02 11:19:37', '2026-05-02 11:19:37'),
(325, NULL, NULL, 'raginisony@gmail.com', 'raginisony@gmail.com', '$2y$10$0lXr6JzrHbxmgFMXxHGpue.FPRzxj1aA8vI1letTOZfrrnH33NaKm', 'Ragini Sony', 'student', 'active', 0, '2026-05-02 11:21:46', '2026-05-02 11:21:46'),
(326, NULL, NULL, 'Shyam.teja07@gmail.com', 'Shyam.teja07@gmail.com', '$2y$10$L7MbTboWuE8U8rYPwznzaO8adyxB6NXU/VVmn1NjNMRiIddGfs2TO', 'Dyavanapelly Mokshith', 'student', 'active', 0, '2026-05-02 11:26:09', '2026-05-02 11:26:09'),
(327, NULL, NULL, 'Shaikamaan@gmail.com', 'Shaikamaan@gmail.com', '$2y$10$XpIBoSCBkmO6rBJHAvTl9u/CndNFOinmkSTsKbUI6rVNmkrlNer0a', 'Shaik Amaan', 'student', 'active', 0, '2026-05-02 11:31:54', '2026-05-02 11:31:54'),
(328, NULL, NULL, 'Rudracharith@gmail.com', 'Rudracharith@gmail.com', '$2y$10$b0Bk3iwh80EpgUagnvYqHum/CFgJKsL.weWGfuOrFZfHgEzUZ7X6q', 'Rudra charith', 'student', 'active', 0, '2026-05-02 11:38:30', '2026-05-02 11:38:30'),
(329, NULL, NULL, 'Rapoluuddiran@gmail.com', 'Rapoluuddiran@gmail.com', '$2y$10$6qF7lltL8jWX9UZL/ZjXi..MGq2ISueoV6bbeLieamSrOM60YKiy.', 'Rapolu Uddiran', 'student', 'active', 0, '2026-05-02 11:38:43', '2026-05-02 11:38:43'),
(330, NULL, NULL, 'AkulaHaindavi@gmail.com', 'AkulaHaindavi@gmail.com', '$2y$10$Lwkk6UXJFXjgPauh2DnUq.OvqRwBRSGnS6.7.HwmPG5.3qNOMUKfm', 'Akula Haindavi', 'student', 'active', 0, '2026-05-02 11:44:36', '2026-05-02 11:44:36'),
(331, NULL, NULL, 'donthireddyakshithreddy@gmail.com', 'donthireddyakshithreddy@gmail.com', '$2y$10$I895BmoO9T3ICzF4dM9XHe.CSWfZHFoIKtV3P5GJDq.yTxA1v6bGW', 'DOTHIREDDY AKSHITH REDDY', 'student', 'active', 0, '2026-05-04 05:11:16', '2026-05-04 05:11:16'),
(332, NULL, NULL, 'harshavardhanreddydodda980@gmail.com', 'harshavardhanreddydodda980@gmail.com', '$2y$10$GuaWo5NeN0Q8/ebDZ.V3EugUfyjAhS2TGKsIkQZWFgtSIO3itgcUy', 'Dodda Harsha Vardhan REddy', 'student', 'active', 0, '2026-05-04 05:18:05', '2026-05-04 05:18:05'),
(336, NULL, NULL, 'lingalarajesh00@gmail.com', 'lingalarajesh00@gmail.com', '$2y$10$YrmTckSwRl7Mjm8BE7ertukKm1SE8Xi9twNQp0.6hSkXMDwl8YLCS', 'Lingala Rishwanth', 'student', 'active', 0, '2026-05-04 06:21:49', '2026-05-04 06:21:49'),
(337, NULL, NULL, 'mdsameer7853@gmail.com', 'mdsameer7853@gmail.com', '$2y$10$7gigXSboktQZSHXn0nsFJepE8pZsSQcFXpgBgSbB0LAlDDaZ9mq/.', 'Ayan', 'student', 'active', 0, '2026-05-04 06:38:46', '2026-05-04 06:38:46'),
(338, NULL, NULL, '9912215042@gmail.com', '9912215042@gmail.com', '$2y$10$2wmDe5rhQNaFK9LoVdyAouOrabtWRWuPSDZReM3qmxG3PqKV9h1Vi', 'Sumera Nazreen', 'student', 'active', 0, '2026-05-04 06:50:37', '2026-05-04 06:50:37'),
(339, NULL, NULL, '8008860985@gmail.com', '8008860985@gmail.com', '$2y$10$BSzqsRKInfu3PqTjuphczeY4EhiJiqJtH3ESW43CaURvgi/RD5sxO', 'Adeeba Khanam', 'student', 'active', 0, '2026-05-04 06:55:59', '2026-05-04 06:55:59'),
(340, NULL, NULL, 'sidharthamunuguri@gmail.com', 'sidharthamunuguri@gmail.com', '$2y$10$oVf8HDiZ0SkSVWOtxUczsOpp0C8.nTM5GY86LMZBiMa0Mt1pfrLQW', 'Munuguri Sidhrtha', 'student', 'active', 0, '2026-05-04 07:00:02', '2026-05-04 07:00:02'),
(341, NULL, NULL, 'ahmedsaqeer591@gmail.com', 'ahmedsaqeer591@gmail.com', '$2y$10$dWH7IXiYpIfD7mL5HvwIveNzr4ijPOK6A7hv8H.73RKjcY53pedDu', 'Fathima', 'student', 'active', 0, '2026-05-04 07:07:18', '2026-05-04 07:07:18'),
(342, NULL, NULL, 'Sureshbandi22@gmail.com', 'Sureshbandi22@gmail.com', '$2y$10$B7UYoqpl1qcijBjePTdVNuEVlDUOzPJLtJrk4rwkVyHawiJ6QrVLe', 'Bandi  Havish', 'student', 'active', 0, '2026-05-04 07:16:16', '2026-05-04 07:16:16'),
(343, NULL, NULL, 'avulasrinu351@gmail.com', 'avulasrinu351@gmail.com', '$2y$10$f/11UMznXomdiTSPqOw.Qe5dXUI2/fpg5NoesZUkyCIaEEOADDQP6', 'POLAM RISHITHA', 'student', 'active', 0, '2026-05-04 07:17:06', '2026-05-04 07:17:06'),
(344, NULL, NULL, 'shreesh@gmail.com', 'shreesh@gmail.com', '$2y$10$4ND5kIHRhSpVTEJeZ2gyaO1XWtuVb9qGu3eaksShJtWtJJmNcToAy', 'G . Shreesh', 'student', 'active', 0, '2026-05-04 07:20:25', '2026-05-04 07:20:25'),
(345, NULL, NULL, 'Sragvi@gmail.com', 'Sragvi@gmail.com', '$2y$10$V.m4lUX.RTVxwauxvjfDKuLnPD3vLHq/YhOP.ojrUvHQSKZYVOMqu', 'G sragvi', 'student', 'active', 0, '2026-05-04 07:22:34', '2026-05-04 07:22:34'),
(346, NULL, NULL, 'afoo2547@gmail.com', 'afoo2547@gmail.com', '$2y$10$chDELeT8uu.5Xjlvpm7uU.I5JmWpDJyB96iIZ7.REXf5KWTBn9lHm', 'Arfa Begum', 'student', 'active', 0, '2026-05-04 07:25:47', '2026-05-04 07:25:47'),
(347, NULL, NULL, 'Zubairma@gmail.com', 'Zubairma@gmail.com', '$2y$10$CqMJ6/4MCxPFOIsBR2vwvuLugExna4fg0N4dIbTHeIJirR4Q5mCkq', 'Zunera Zubair', 'student', 'active', 0, '2026-05-04 07:27:29', '2026-05-04 07:27:29'),
(348, NULL, NULL, 'ginnela.sirivennela@gmail.com', 'ginnela.sirivennela@gmail.com', '$2y$10$5Ra6thmKvNB6LUgbRgsAXexI5Ma5z7y5fLPn6mXAME.TAKwfGflDO', 'Ginnela. Sirivennela', 'student', 'active', 0, '2026-05-04 07:28:14', '2026-05-04 07:28:14'),
(349, NULL, NULL, 'sircilladevansh@gmail.com', 'sircilladevansh@gmail.com', '$2y$10$DyulNGdP8la2dAsA/p/WJeNncjUx.NeeHrB.9Q6pQfHCHGcPu.J1a', 'Sircilla Devansh', 'student', 'active', 0, '2026-05-04 07:36:27', '2026-05-04 07:36:27'),
(350, NULL, NULL, 'bonganivanitha6@gmail.com', 'bonganivanitha6@gmail.com', '$2y$10$QKTgXSefS4sYv1EZEr59iO6vHPbScLWy8YfHDgQvNfH8Ps8rZ97Mq', 'BONGANI AMULYA', 'student', 'active', 0, '2026-05-04 07:37:28', '2026-05-04 07:37:28'),
(351, NULL, NULL, 'chanduagutlachandrashekar@gmail.com', 'chanduagutlachandrashekar@gmail.com', '$2y$10$UprH5cUmncvsWoB0tZW2rOyYARKsRNg4w4d5qI9k0e9dHqF.LhIQC', 'Agutla Akshaya', 'student', 'active', 0, '2026-05-04 07:55:12', '2026-05-04 07:55:12'),
(352, NULL, NULL, 'ATTINENIRATHISHA@GMAIL.COM', 'ATTINENIRATHISHA@GMAIL.COM', '$2y$10$YknqTIymml7frXx.ZzhieO/9uxV5dcfwusgKD738HNm5G8d/ELn9S', 'ATTINENI RATHISHA', 'student', 'active', 0, '2026-05-04 08:05:36', '2026-05-04 08:05:36'),
(353, NULL, NULL, 'madasisunitha2009@gmail.com', 'madasisunitha2009@gmail.com', '$2y$10$vokJjXPWaCRCuG9aa/FsFuQzbL0wZ5Mz/zwo0A4CoO/N0NTVWEz0.', 'MADASI SUNITHA', 'student', 'active', 0, '2026-05-04 08:13:50', '2026-05-04 08:13:50'),
(354, NULL, NULL, 'ATTINENINAGALATHA@GMAIL.COM', 'ATTINENINAGALATHA@GMAIL.COM', '$2y$10$AsdSygeqSG6EbbONgRGZH.asGGhtd8uh5l3z4iWrzQ7v9pEgl1lqW', 'ATTINENI NAGALATHA', 'student', 'active', 0, '2026-05-04 08:18:20', '2026-05-04 08:18:20'),
(355, NULL, NULL, 'SHANIGARAPURAJESHWARI@GMAIL.COM', 'SHANIGARAPURAJESHWARI@GMAIL.COM', '$2y$10$6UD54Wt5yuVJyj7NZ.qQ.euSPm1qvR9I7jm9uVaqcDd617zHxaKq.', 'SHANIGARAPU RAJESHWARI', 'student', 'active', 0, '2026-05-04 08:40:26', '2026-05-04 08:40:26'),
(356, NULL, NULL, 'Thallapalliraju2008@gmail.com', 'Thallapalliraju2008@gmail.com', '$2y$10$8Iq4euTr8h3l6TvgH.XFD.x4DvrLH77cELjwgXVQwsGYr5qJMAbLa', 'ThallapalliRaju', 'student', 'active', 0, '2026-05-04 08:58:45', '2026-05-04 08:58:45'),
(357, NULL, NULL, 'ravitejalingala03@gmail.com', 'ravitejalingala03@gmail.com', '$2y$10$vaH8i7mbtsaGgFV3qHB1OeFr.Wgdl4NXo9ltadbKFkbH4lxHlOS4q', 'Lingala Raviteja', 'student', 'active', 0, '2026-05-04 09:08:07', '2026-05-04 09:08:07'),
(358, NULL, NULL, 'rachakondajaidev@gmail.com', 'rachakondajaidev@gmail.com', '$2y$10$lMUJmKct.wWhdTxE43vv..pMskW9iODb.JDojafJSoZ9HtuGdehrK', 'Rachakonda . Jaidev', 'student', 'active', 0, '2026-05-04 09:12:34', '2026-05-04 09:12:34'),
(359, NULL, NULL, 'chennavikasith@gmail.com', 'chennavikasith@gmail.com', '$2y$10$nTwY8.LPEtqbNLQysvFsZuLeqyPY.rFkds8OpKKG2JvhrGkg1qNIu', 'Chenna. vikasith', 'student', 'active', 0, '2026-05-04 09:17:57', '2026-05-04 09:17:57'),
(360, NULL, NULL, 'adeemairam@gmail.com', 'adeemairam@gmail.com', '$2y$10$q25OLSn05jMjvm2pJXTq7.lIxVD.U1oXrm91rvkcHusHY2x/vrcBe', 'Adeema Iram', 'student', 'active', 0, '2026-05-04 09:25:36', '2026-05-04 09:25:36'),
(361, NULL, NULL, 'thungapalliakshara2010@gmail.com', 'thungapalliakshara2010@gmail.com', '$2y$10$u7mi9816TYns3IkmY9us0etsquE93L7Z.q3WEkFxZ4iPPW1GO8GXm', 'Thungapalli Akshara', 'student', 'active', 0, '2026-05-04 09:30:14', '2026-05-04 09:30:14'),
(362, NULL, NULL, 'KKWT73515@gmail.com', 'KKWT73515@gmail.com', '$2y$10$wQuj.1yEyK5R6ro9YpoNmuZI.prr9ZWgF.PKTd3W1BVoM3OCYdPYK', 'Erudhala koushal', 'student', 'active', 0, '2026-05-04 09:34:02', '2026-05-04 09:34:02'),
(363, NULL, NULL, 'Shailesh@gmail.com', 'Shailesh@gmail.com', '$2y$10$n/64NOSYlzKOfMT2qLG23uGRnALYice2eEpB4XAeBjwRKYnx28WSa', 'Shailesh', 'student', 'active', 0, '2026-05-04 09:35:09', '2026-05-04 09:35:09'),
(364, NULL, NULL, 'thotaanil2010@gmail.com', 'thotaanil2010@gmail.com', '$2y$10$K6yn31yVtMhBxpvXrVpAW.8IEfHD9c/ALXWXAgrl3lxmdtc.7HHxq', 'Thota Anil', 'student', 'active', 0, '2026-05-04 09:40:21', '2026-05-04 09:40:21'),
(365, NULL, NULL, 'mazayanzubair@gmail.com', 'mazayanzubair@gmail.com', '$2y$10$o5rG.J4Ah4kX1FyErMGBzeUk0s0w/HdKYIgfiyOzBJVwCP/tXBh0O', 'M.A . Zayan Zubair', 'student', 'active', 0, '2026-05-04 09:40:59', '2026-05-04 09:40:59'),
(366, NULL, NULL, 'ellendulasrihansith@gmail.com', 'ellendulasrihansith@gmail.com', '$2y$10$HQDXmRmlweqInh0Um/u/f.3basricIiwfLLR.6AYcj3z42MpebbEi', 'Ellendula Srihansith', 'student', 'active', 0, '2026-05-04 09:44:58', '2026-05-04 09:44:58'),
(367, NULL, NULL, 'harshitha@gmail.com', 'harshitha@gmail.com', '$2y$10$sE3HG5VLacMX5gwEZrpQbOO/BpzR1YiXpie578M.DAmNeGPgf7nBa', 'Sandaragiri harshitha', 'student', 'active', 0, '2026-05-04 09:45:18', '2026-05-04 09:45:18'),
(368, NULL, NULL, 'srisaicharan2006@gmail.com', 'srisaicharan2006@gmail.com', '$2y$10$C2sEppBKxKaM9eusqUrWf.GeddSFxqadBEEdAQKQN5btMOknK.sYa', 'Rudrarapu Sri Sai Charan', 'student', 'active', 0, '2026-05-04 09:49:58', '2026-05-04 09:49:58'),
(369, NULL, NULL, 'Sandaragiripranith@gmail.com', 'Sandaragiripranith@gmail.com', '$2y$10$8x5oVs/3rXFYpDVVT2/2wOk9XHDN.dWAKxUGWZT1nPTqF7F6l/4w.', 'Sandaragiri Preneeth', 'student', 'active', 0, '2026-05-04 09:50:08', '2026-05-04 09:50:08'),
(370, NULL, NULL, 'bekkamhasini2009@gmail.com', 'bekkamhasini2009@gmail.com', '$2y$10$SqWBgIKb/STHnAc/Zbk.w.0PYUBp8GK659yWRXRCdZXNFr/P.CfjS', 'Bekkam Hasini', 'student', 'active', 0, '2026-05-04 09:58:23', '2026-05-04 09:58:23'),
(371, NULL, NULL, 'maheshwari2009@gmail.com', 'maheshwari2009@gmail.com', '$2y$10$KNrhA5sAIER2/HQro/6s/uGYb6fmQJreMJvKWjLX29TVGgnxgyvaO', 'Elkapally Maheshwari', 'student', 'active', 0, '2026-05-04 10:10:14', '2026-05-04 10:10:14'),
(372, NULL, NULL, 'arshiya2009@gmail.com', 'arshiya2009@gmail.com', '$2y$10$VnmHFICDmFtfPEGhyHgM7ub0Tjcfv2afT7.KgIUYfl3mgPzL1GFGG', 'Arshiya', 'student', 'active', 0, '2026-05-04 10:19:22', '2026-05-04 10:19:22'),
(373, NULL, NULL, 'haritha1994@gmail.com', 'haritha1994@gmail.com', '$2y$10$3u0PbOvYy2sEwj7KWxGHUuzygHUPEM7hoOnb1cYcUHaL55FeUvtMy', 'Somodi Haritha', 'student', 'active', 0, '2026-05-04 10:27:19', '2026-05-04 10:27:19'),
(374, NULL, NULL, 'suhasdongari@gmail.com', 'suhasdongari@gmail.com', '$2y$10$OlwW/haoXBuGzTiD3o6Xh.p9vfBRpMgv6VkIocYvQTL9q6gM2qjn2', 'Dongari Suhas', 'student', 'active', 0, '2026-05-04 10:32:14', '2026-05-04 10:32:14'),
(375, NULL, NULL, 'durgamsalma2009@gmail.com', 'durgamsalma2009@gmail.com', '$2y$10$Xo2Zgw0CwVhmjsfyJmsjieGA2xDCoh/whGynF0mDBVdo6hx0HuqeO', 'Durgam Salma', 'student', 'active', 0, '2026-05-04 10:35:36', '2026-05-04 10:35:36'),
(376, NULL, NULL, 'gaddikoppulaarun@gmail.com', 'gaddikoppulaarun@gmail.com', '$2y$10$AkLsjBis.epPJyJKboSNvecQa8xKfXPRQpusXR8PCwavm4BgHoe9S', 'Gaddikoppula   Arun', 'student', 'active', 0, '2026-05-04 10:42:24', '2026-05-04 10:42:24'),
(377, NULL, NULL, 'nagapurisanjana2010@gmail.com', 'nagapurisanjana2010@gmail.com', '$2y$10$7mvrPbJoWLJriaJQjibZvOKBKT9gSYx2OASiM7IJB8qy3wqBwgYx2', 'Nagapuri Sanjana', 'student', 'active', 0, '2026-05-04 10:48:44', '2026-05-04 10:48:44'),
(378, NULL, NULL, 'lingalaraghu93@gmail.com', 'lingalaraghu93@gmail.com', '$2y$10$xrnDQTx0UAkrFJ1wnkXfheyoNd9Hv.VCceOhNWYmKSRnNqG6OwAn6', 'Liingala  Raghu', 'student', 'active', 0, '2026-05-04 10:51:56', '2026-05-04 10:51:56'),
(379, NULL, NULL, 'bachalasharmila@gmail.com', 'bachalasharmila@gmail.com', '$2y$10$uTcgSsiyi19dhMHEv8whgeeu/ZFV6B28xcJU7bGpwBvUEmz6BEp7K', 'Bachala  Sharmila', 'student', 'active', 0, '2026-05-04 11:01:08', '2026-05-04 11:01:08'),
(380, NULL, NULL, '9398288426@gmail.com', '9398288426@gmail.com', '$2y$10$MgyRp1w/Jrq/g3PfJzDquu8zaZTazTNy8MgUO7igopTJcXkW6mmuS', 'Rimsha Khanam', 'student', 'active', 0, '2026-05-05 09:28:38', '2026-05-05 09:28:38'),
(381, NULL, NULL, '9676053345@gmail.com', '9676053345@gmail.com', '$2y$10$/qlUobNFoCTkouIMLMwvm.YVgvZ9ScMgWYzHu8/8CKobNda/neQr.', 'Ayesha', 'student', 'active', 0, '2026-05-05 09:33:22', '2026-05-05 09:33:22'),
(382, 10, NULL, 'NIPUN-26-0012', 'ttc001@gmail.com', '$2y$10$3UN02xPE.WDIZwB9pnWjv.op2OH3RYB1ZQmY//RphdhZSIb3iXsS.', NULL, 'franchise', 'active', 1, '2026-05-05 15:53:08', '2026-05-15 11:05:33'),
(383, 11, NULL, 'NIPUN-26-0013', 'dycrsla@gmail.com', '$2y$10$USfTh9WqeVPW4C9cEz5MU.XUHNx8mkRqWAY9qcls.A7R2SYtxn9Nu', NULL, 'franchise', 'active', 1, '2026-05-05 15:58:42', '2026-05-15 11:05:33'),
(384, NULL, NULL, '8096394115@gmail.com', '8096394115@gmail.com', '$2y$10$j1I6QK1Ma.CzYrfy.YWLyu3/i5dVuhO5DNhRIjK.yhtS8X9Ty0RUq', 'Ayesha Tabassum', 'student', 'active', 0, '2026-05-06 05:18:57', '2026-05-06 05:18:57'),
(385, NULL, NULL, '7036785653@gmail.com', '7036785653@gmail.com', '$2y$10$eSAYHCZVI2AlbJ5Lch2z9OIR5VMOFqXHHa8I7kAnDg81rPBFCe1Uy', 'Heena Sulthana', 'student', 'active', 0, '2026-05-06 05:22:56', '2026-05-06 05:22:56'),
(386, NULL, NULL, 'navaneethkumar75553@gmail.com', 'navaneethkumar75553@gmail.com', '$2y$10$A1K8.ejrwywn0Ga5Z5FKMe778WZTp0lMmu6oecYj.29TVMBpVM6OO', 'BOLLAM RITHWIK', 'student', 'active', 0, '2026-05-06 05:52:57', '2026-05-06 05:52:57'),
(387, NULL, NULL, 'ishrath1905@gmail.com', 'ishrath1905@gmail.com', '$2y$10$XHNY.8Eh6IqF187xFdwpQ.Yz9T0hyWycXwnxp2g8.844r9qD3jHg6', 'Ishrath Janhan', 'student', 'active', 0, '2026-05-06 05:57:18', '2026-05-06 05:57:18'),
(388, NULL, NULL, '9959042636@gmail.com', '9959042636@gmail.com', '$2y$10$PjPSSAS60KavdWKvE9B/ruq190FAMNrgsOJHYU9WjMkEp0brJwH2y', 'Madeeha Khanam', 'student', 'active', 0, '2026-05-06 05:59:33', '2026-05-06 05:59:33'),
(389, NULL, NULL, '8919562741@gmail.com', '8919562741@gmail.com', '$2y$10$8t0hxpcW1zSg4AwcQtTTIes7vXXr./.yFV90Bnsd06DtXZOr4465u', 'Maheen Almas', 'student', 'active', 0, '2026-05-06 06:03:23', '2026-05-06 06:03:23'),
(390, NULL, NULL, '8520088654@gmail.com', '8520088654@gmail.com', '$2y$10$ADXlQrck/qNRb0xq9filOufHVk0JCrRi3u.BGzuufqb.hMw8iUWTK', 'Sayed Ayesha Fathima', 'student', 'active', 0, '2026-05-06 06:41:00', '2026-05-06 06:41:00'),
(391, NULL, NULL, '8497949807@gmail.com', '8497949807@gmail.com', '$2y$10$minhPcTvITUikQH1qwDtEuUwiGXo8j7fWq2XKiUEAkkxchlUq3t6K', 'Shaik Nabeela Afreen', 'student', 'active', 0, '2026-05-06 07:23:16', '2026-05-06 07:23:16'),
(392, NULL, NULL, 'bargaviyamjala@gmail.com', 'bargaviyamjala@gmail.com', '$2y$10$UZfP4rDU3taXcudv9MODSOdpAdClfVAkjKHUGoD6pXw/Lkiaw6eb.', 'Yenjala Keerthana', 'student', 'active', 0, '2026-05-06 09:45:22', '2026-05-06 09:45:22'),
(393, NULL, NULL, 'avunurivarunvarshith@gmail.com', 'avunurivarunvarshith@gmail.com', '$2y$10$IfCx6VRFHaAJfazCARwJCeH3qmbBpdzjsSi2LtEqwrw9b3NwEsnVe', 'Avunuri Varshith', 'student', 'active', 0, '2026-05-06 10:06:07', '2026-05-06 10:11:26'),
(395, NULL, NULL, 'javvajisrinidhi@gmail.com', 'javvajisrinidhi@gmail.com', '$2y$10$LN3S5LYZqwrcXUJrK1MeMeAyvezheFuxNM8hw1wrZBgJYKASHm6ja', 'Javvaji Srinidhi', 'student', 'active', 0, '2026-05-06 10:33:42', '2026-05-06 10:33:42'),
(396, NULL, NULL, 'morthadchandhu@gmail.com', 'morthadchandhu@gmail.com', '$2y$10$S1vHorLXGfbfXUwxZZNCue0TJCU5rnC.1/NBQeAY1b36e78MRfLkC', 'Morthad Shiva Chandana', 'student', 'active', 0, '2026-05-06 10:47:03', '2026-05-06 10:47:03'),
(397, NULL, NULL, 'shaikhfaheem1110@gmail.com', 'shaikhfaheem1110@gmail.com', '$2y$10$iAYmLQKh0W8C9WNx57mhGO9OMocDU7I1unavHsL9jvUqLZne3RRvW', 'Shaik Afan', 'student', 'active', 0, '2026-05-06 11:15:43', '2026-05-06 11:15:43'),
(398, NULL, NULL, 'mkruthiksai@gmail.com', 'mkruthiksai@gmail.com', '$2y$10$af1jK5uLJrPmHPC8VfmcH.5iPhW/KQrO4Jy5OrebQ8FIm2u602Tf6', 'Myakala Kruthik sai', 'student', 'active', 0, '2026-05-06 11:26:55', '2026-05-06 11:26:55'),
(399, NULL, NULL, 'padakanti@gmail.com', 'padakanti@gmail.com', '$2y$10$/NsKJjQNgKoQiq9tVv0L0eeHO9PoaBnOTebvgPSq6KIoznemUIMg6', 'Padakanti Govardhan', 'student', 'active', 0, '2026-05-06 11:35:18', '2026-05-06 11:35:18'),
(400, NULL, NULL, '8185882927@gmail.com', '8185882927@gmail.com', '$2y$10$o78VGXxIRCU.0x5ZxI99vOM4xoodNt9enzQSwSO3mlNr4BbTEH57.', 'Mohammed Ubaid', 'student', 'active', 0, '2026-05-06 13:13:48', '2026-05-06 13:13:48'),
(401, NULL, NULL, '9949256822@gmail.com', '9949256822@gmail.com', '$2y$10$X.lpFUkenznYfTJ.PNvpVuPQVVnlW9664yapiYR8j4LAPUZTmGz2G', 'Afifa Tahreen', 'student', 'active', 0, '2026-05-06 13:16:38', '2026-05-06 13:16:38'),
(402, NULL, NULL, '7032691125@gmail.com', '7032691125@gmail.com', '$2y$10$4CHAtG2PBBGR2SiJVg/EA.C5Andz.TWFWQXDYADr8FgWHdqXXwePG', 'Zuha Kauser', 'student', 'active', 0, '2026-05-06 13:19:59', '2026-05-06 13:19:59'),
(403, NULL, NULL, 'jellashankar824@gmail.com', 'jellashankar824@gmail.com', '$2y$10$WMW2CVTDlKh6/J1HKQrwd.6HqSbgMmbmUy8GnZ19A4tt0BMpPXVDS', 'Jella Keerthana', 'student', 'active', 0, '2026-05-06 16:05:23', '2026-05-06 16:05:23'),
(404, NULL, NULL, 'shruthimudugu@gmail.com', 'shruthimudugu@gmail.com', '$2y$10$c35VucbTw4o27eWAkGkZiOyJCtloQiee.Mn7NrqbdinbeXfjPv.b2', 'Mudugu Shruthi', 'student', 'active', 0, '2026-05-06 16:17:13', '2026-05-06 16:17:13'),
(405, NULL, NULL, 'mahimabachala@gmail.com', 'mahimabachala@gmail.com', '$2y$10$BvkJbucGAck77qh7a/RsSuRZvshOkTsgO/T5fG2BfMCMiaL1eMJi6', 'Bachala Mahimalatha', 'student', 'active', 0, '2026-05-06 16:34:03', '2026-05-06 16:34:03'),
(406, NULL, NULL, 'gulamnabi@gmail.com', 'gulamnabi@gmail.com', '$2y$10$rNSpd8VuP4QS7Gk51qm3hOXnbjeFD2wX7yFOeRPfXTuTLim9L578K', 'Faraina', 'student', 'active', 0, '2026-05-06 16:46:35', '2026-05-06 16:46:35'),
(407, NULL, NULL, 'mahreenafshan96@gmail.com', 'mahreenafshan96@gmail.com', '$2y$10$W/6M2JL5CyGvTqe4MN8A.OMALJVlQDY/7.QAUH8.ZBbvJunUfcqMK', 'Afshan Mahreen', 'student', 'active', 0, '2026-05-06 17:14:15', '2026-05-06 17:14:15'),
(408, NULL, NULL, 'jaditajashwini@gmail.com', 'jaditajashwini@gmail.com', '$2y$10$.O96Kum3iVNPqK/AhIq9Luh.sO.NQEOofRv4MTfGdW4c9rrmpW5Na', 'Jadi Tejashwini', 'student', 'active', 0, '2026-05-06 23:28:59', '2026-05-06 23:28:59'),
(409, NULL, NULL, 'shebbemeeraj@gmail.com', 'shebbemeeraj@gmail.com', '$2y$10$Dkk3DVxBcSle1vMFHeVuA.VPMzQeZu5DokCCXt5yZFajWO0UkTUnC', 'Shebbe Meharaj', 'student', 'active', 0, '2026-05-06 23:38:19', '2026-05-06 23:38:19'),
(410, NULL, NULL, 'inayathshaik1226@gmail.com', 'inayathshaik1226@gmail.com', '$2y$10$UjjM358VMugpKgUYyIQIMe93.88/SMJ38k/OeDdOS9CaRrTMk5J3q', 'Nisha Firdose', 'student', 'active', 0, '2026-05-06 23:51:55', '2026-05-06 23:51:55'),
(411, NULL, NULL, '9985077972@gmail.com', '9985077972@gmail.com', '$2y$10$Wyz.j3gJFQnQkwQ0wUgR1eeYZgDpK8zY/mkFcGegJnj.VjTNh7kEC', 'Shaik Ayaan', 'student', 'active', 0, '2026-05-07 02:41:26', '2026-05-07 02:41:26'),
(412, NULL, NULL, '9502893055@gmail.com', '9502893055@gmail.com', '$2y$10$7pe5/USj2sRfr9Nks1nHBOJYBXce1yLq.ecPlWasOoKcfeNIcTzku', 'Abdul Ames', 'student', 'active', 0, '2026-05-07 02:47:46', '2026-05-07 02:47:46'),
(413, NULL, NULL, '9059656848@gmail.com', '9059656848@gmail.com', '$2y$10$VcaRboCrcTKoBqpSFzxlAeiTzTgCSP4sEJAQxa7DLU182F96eDtE2', 'Abdul Afan', 'student', 'active', 0, '2026-05-07 02:51:04', '2026-05-07 02:51:04'),
(414, NULL, NULL, '7780493439@gmail.com', '7780493439@gmail.com', '$2y$10$dPymAAmXgD5xNrCNRb3qE.v4XH3eKgFho5liS5pcl657zNWrUGInS', 'Shaik Nawab', 'student', 'active', 0, '2026-05-07 02:54:23', '2026-05-07 02:54:23'),
(415, NULL, NULL, '9440766481@gmai.com', '9440766481@gmai.com', '$2y$10$lwbqA4UdFAyPpWAwupLWjeiPZM3EVqZB7CnMNXerG5mcvDfCt5UY.', 'Sumera Sulthana', 'student', 'active', 0, '2026-05-07 02:57:44', '2026-05-07 02:57:44'),
(416, NULL, NULL, '7729803585@gmail.com', '7729803585@gmail.com', '$2y$10$p.GmeBOujF9pCEXqoRjNuOI4XiwKP9s9KjvK/0.YewcNbaI1Dqlgy', 'Shaik Ayan', 'student', 'active', 0, '2026-05-07 03:00:46', '2026-05-07 03:00:46'),
(417, NULL, NULL, '7659892039@gmail.com', '7659892039@gmail.com', '$2y$10$9t1pbOsslH7gfIOdGjAv5eo.vYwKn.Ztgd.upjMX2MAovgWug9lMW', 'Ataullah Khan', 'student', 'active', 0, '2026-05-07 03:03:53', '2026-05-07 03:03:53'),
(418, NULL, NULL, '9963151026@gmail.com', '9963151026@gmail.com', '$2y$10$m/jpzKzM/hGD2M7Mh.J7IuF74o7DiT2q8WZOjd59L4ZFmwSG/jwUG', 'Khaja Rehan Khan', 'student', 'active', 0, '2026-05-07 03:06:48', '2026-05-07 03:06:48'),
(419, NULL, NULL, '9866482272@gmail.com', '9866482272@gmail.com', '$2y$10$0lmQtW0T1vpAqdq2MZVYzO24biQ1o0iR87SMBfGdiU8wBVY9fQo1y', 'Reema Khanam', 'student', 'active', 0, '2026-05-07 03:09:33', '2026-05-07 03:09:33'),
(420, NULL, NULL, '9491179177@gmail.com', '9491179177@gmail.com', '$2y$10$w0.L6UPA3b.14LsTKvpaBu4PlqUviXeAPYKAHwdTJyhHDYFBPydHC', 'Mohammad Esa Khana', 'student', 'active', 0, '2026-05-07 03:12:38', '2026-05-07 03:12:38'),
(421, NULL, NULL, '9949125402@gmail.com', '9949125402@gmail.com', '$2y$10$XaP.Dnb0t115Wimu1L6b..nMzG5pxBlESKEPPyQbskkNUBpBjr/BW', 'Mohammed Abdul Gaffar', 'student', 'active', 0, '2026-05-07 03:16:13', '2026-05-07 03:16:13'),
(422, NULL, NULL, '9441983904@gmail.com', '9441983904@gmail.com', '$2y$10$LEgkEHNnbity.KPiDPnydeGBFzXooF6H3PSNxVik0Nawx5qvYlwtq', 'Mohammad Shaheed', 'student', 'active', 0, '2026-05-07 03:19:09', '2026-05-07 03:19:09'),
(423, NULL, NULL, '8341263904@gmail.com', '8341263904@gmail.com', '$2y$10$BzrxUqeMPInZQx.v3QMNdOskzUeN3GdrtEWMmRkQs9GQh91353E9i', 'Mohammed   Shoyab', 'student', 'active', 0, '2026-05-07 03:22:08', '2026-05-07 03:22:08'),
(424, NULL, NULL, '9959371849@gmail.com', '9959371849@gmail.com', '$2y$10$fvxhoaLL1.mAPz6fcFW.tOCPa/spGsWfsg2IFKUwnliYS11fqR1Pi', 'Mohammed  Imran Pasha', 'student', 'active', 0, '2026-05-07 03:25:19', '2026-05-07 03:25:19'),
(425, NULL, NULL, '9866702107@gmail.com', '9866702107@gmail.com', '$2y$10$B5wFXzrvKxiTj7yjjZfAQOL8PfLDZUfvOFGhSV2wzrpMcXY9bTD.S', 'Mohammed  Naseer uddin', 'student', 'active', 0, '2026-05-07 03:28:11', '2026-05-07 03:28:11'),
(426, NULL, NULL, '9381681756@gmail.com', '9381681756@gmail.com', '$2y$10$TZimi/ov1GRtpfaf/8Z7reZeX.mbPDgEIGWU85q8UQ3Rt/aH5OwtK', 'Saniya', 'student', 'active', 0, '2026-05-07 03:30:57', '2026-05-07 03:30:57'),
(427, NULL, NULL, '8367042067@gmail.com', '8367042067@gmail.com', '$2y$10$l5VlKg8TrBvcVVd3CaaKcu4dwIG0Sv6Ia8R0AZBewQwrUjO2cSCKG', 'Abdul Siraj', 'student', 'active', 0, '2026-05-07 03:33:29', '2026-05-07 03:33:29'),
(428, NULL, NULL, '9505216926@gmail.com', '9505216926@gmail.com', '$2y$10$ADtAvr4zxRrTksaABIQtKeyttPY64EvC6L7IPb0HJ8VMGCw2jKaim', 'Abdul Najmus Saquib', 'student', 'active', 0, '2026-05-07 03:36:08', '2026-05-07 03:36:08'),
(429, NULL, NULL, '7382477486@gmail.com', '7382477486@gmail.com', '$2y$10$RH24BdAv47RzIF8Ugj3HOum98lVJImPBO4EwHqaANFovxxBRlvjGu', 'Mohammad Ateeb Hussain', 'student', 'active', 0, '2026-05-07 03:38:45', '2026-05-07 03:38:45'),
(430, NULL, NULL, '8142248768@gmail.com', '8142248768@gmail.com', '$2y$10$RpqZ15PnYHf4jAkn3RzmnucjerBcRKQxJHpNcaKtHd2ytlH11lmMO', 'Mushahir Ahmed  Khan', 'student', 'active', 0, '2026-05-07 03:42:14', '2026-05-07 03:42:14'),
(431, NULL, NULL, '8179040098@gmail.com', '8179040098@gmail.com', '$2y$10$e1Gds0wm3U7WmZ1BBoktUuSSaTpWIyZVJBYd2LqrTaWD4jebuWVwq', 'Mohammad Soni Harshiya', 'student', 'active', 0, '2026-05-07 03:45:21', '2026-05-07 03:45:21'),
(432, NULL, NULL, '9704140803@gmail.com', '9704140803@gmail.com', '$2y$10$8unaY1BioCTwwsEFt76GbuqJ3AQ98niJK1tDrKow0xq/dqBf7KmBS', 'Shaik Adnan', 'student', 'active', 0, '2026-05-07 03:47:49', '2026-05-07 03:47:49'),
(433, NULL, NULL, '9347379766@gmail.com', '9347379766@gmail.com', '$2y$10$cFECYvCaU5nYu0Xhs./0NeS8ZkISKQ47GEtNSuBWJleLs6aRhkdOC', 'Shaik Aves', 'student', 'active', 0, '2026-05-07 03:50:10', '2026-05-07 03:50:10'),
(434, NULL, NULL, '7997546413@gmail.com', '7997546413@gmail.com', '$2y$10$8PFcgW7qg5gCzOIVr2c.Q.DIRIhxxfQgOPFbeuV5HLo1GsmAJLMe6', 'Shaik Irfan', 'student', 'active', 0, '2026-05-07 03:52:30', '2026-05-07 03:52:30'),
(435, NULL, NULL, '9441103346@gmail.com', '9441103346@gmail.com', '$2y$10$ELm4A7iEMvfNX1lc9GQKp.Bz6VD3vZAdT1W7.EEP7ftUxU.EA.moG', 'Ayesh Safa Raheem', 'student', 'active', 0, '2026-05-07 03:55:05', '2026-05-07 03:55:05'),
(436, NULL, NULL, '9640870208@gmail.com', '9640870208@gmail.com', '$2y$10$LNvFH6tvP8vlnJYPJ2zfAOci6Dgm9FXI8VRVTXiXV1YbI6ZVVilcy', 'Shayeqa', 'student', 'active', 0, '2026-05-07 04:01:27', '2026-05-07 04:01:27'),
(437, NULL, NULL, '9908987525@gmail.com', '9908987525@gmail.com', '$2y$10$qIOaU/QAmv2yJTeK6hZrUem60obyf0wf/AGEcRPDqAqi3xW1NgOFa', 'Shaik Sadhiq', 'student', 'active', 0, '2026-05-07 04:04:16', '2026-05-07 04:04:16'),
(438, NULL, NULL, 'sureshadlagatta64@gmail.com', 'sureshadlagatta64@gmail.com', '$2y$10$30HzHqYxN8MA4t4NflKLC.mrvYjjwwKDWYLlSryfRly/xsJfwOLcG', 'Adlagatta Pranavi', 'student', 'active', 0, '2026-05-07 09:47:37', '2026-05-07 09:47:37'),
(439, NULL, NULL, 'shaikamanshaikaman091@gmail.com', 'shaikamanshaikaman091@gmail.com', '$2y$10$Q5N.6g3win7IXaR5iBO94OSCgAL2x7w2x1.MWQd9yv6aNynU9cr8S', 'Shaik Amaan', 'student', 'active', 0, '2026-05-07 10:18:44', '2026-05-07 10:18:44'),
(440, NULL, NULL, 'amberivijaykumar@gmail.com', 'amberivijaykumar@gmail.com', '$2y$10$pNQPZsY9j41fpAHDDbtf2e3OCLhnAritJRz4X7gJZcUVdOEAe1AAO', 'Amberi Vikhyath', 'student', 'active', 0, '2026-05-08 05:43:10', '2026-05-08 05:43:10'),
(441, NULL, NULL, 'vijayswetha969@gmail.com', 'vijayswetha969@gmail.com', '$2y$10$QfFX61zGMu1z5uWIMDulwuI9fpfxC8h5cu9VKf9jICq1UBs1EQ472', 'Amberi Hariharan Teja', 'student', 'active', 0, '2026-05-08 05:55:03', '2026-05-08 05:55:03'),
(442, NULL, NULL, 'mohdateeq8008@gmail.com', 'mohdateeq8008@gmail.com', '$2y$10$yQ0E0CTMmoTyXvT8Z.1VR.ae4WcieqRah8C7p29ZNb28WCvpkpgvS', 'MD Arfath', 'student', 'active', 0, '2026-05-08 06:18:08', '2026-05-08 06:18:08'),
(443, NULL, NULL, 'zubairma123@gmail.com', 'zubairma123@gmail.com', '$2y$10$EI3POg4PYG7VweOjjb8vqOt77GTmZSKgt/Uf4T7HKbruXkkyxfrYK', 'MA Zayan Zubair', 'student', 'active', 0, '2026-05-08 09:29:21', '2026-05-08 09:29:21'),
(444, NULL, NULL, 'zunerazubair@gmail.com', 'zunerazubair@gmail.com', '$2y$10$QpAIQLXnuMSc9wJO5WjJd.GBk16FNpKR99DIK81zHZCqgaSEMH2CC', 'Zunera Zubair', 'student', 'active', 0, '2026-05-08 09:45:53', '2026-05-08 09:45:53'),
(445, NULL, NULL, 'rapoluuddish01@gmail.com', 'rapoluuddish01@gmail.com', '$2y$10$T.cPD15pmCZ8JaYSZA4hxOnI1J3onof5V8iFO5rCFBvRBgLwuTur2', 'Rapolu Uddish', 'student', 'active', 0, '2026-05-08 10:00:20', '2026-05-08 10:00:20'),
(446, NULL, NULL, 'rapoluuddiran02@gmail.com', 'rapoluuddiran02@gmail.com', '$2y$10$AKOi2/UMLxrLiTbfwJQLJeUoTZpDlrpza/g.ujV96cETE6yj0FP.e', 'Rapolu Uddiran', 'student', 'active', 0, '2026-05-08 10:11:27', '2026-05-08 10:11:27'),
(447, NULL, NULL, '9441782392@gmail.com', '9441782392@gmail.com', '$2y$10$KlfNCpSftIWQNDzm41a/2./Lszle.pZR1A9kOj5/TAwu8zy1BN1JW', 'Guddeti Lathika', 'student', 'active', 0, '2026-05-09 07:26:46', '2026-05-09 07:26:46'),
(448, NULL, NULL, 'pothujashwanth0@gmail.com', 'pothujashwanth0@gmail.com', '$2y$10$uwG2dzqRgrZcJGXQlvMa6uuTDXpBwh7DVdqsmyAxx2Y4yv64je3PG', 'Pothu Jashwanth', 'student', 'active', 0, '2026-05-09 07:27:41', '2026-05-09 09:36:56'),
(449, NULL, NULL, 'bodasridhar23@gmail.com', 'bodasridhar23@gmail.com', '$2y$10$iEX6m/44h1UumHqsmNrf3epHBEW7YYRvUKyqwFXxxDZALSleuBb4y', 'B Sridhar', 'student', 'active', 0, '2026-05-09 09:22:52', '2026-05-09 09:22:52'),
(450, NULL, NULL, 'avunuripraveen@gmail.com', 'avunuripraveen@gmail.com', '$2y$10$kiOeVDheKZmfowshBmpSteGk6JdLVXHeMy5CZTIeM0vmAD77UI5wm', 'Avunuri Srivastav', 'student', 'active', 0, '2026-05-09 09:27:25', '2026-05-09 09:27:25'),
(451, NULL, NULL, '9652648982@gmail.com', '9652648982@gmail.com', '$2y$10$HuYQemfNlLakyHXBbs2fPuaCKAFLy7iPGTf0R5fS72LOvM906QbMa', 'Avunuri Hashwanth', 'student', 'active', 0, '2026-05-09 10:55:58', '2026-05-09 10:55:58'),
(452, NULL, NULL, '8688540148@gmail.com', '8688540148@gmail.com', '$2y$10$f5peIGmtKwXTfqVOk9jsquCCzetaYlZ8da6PpPSiLlYmQDLfGKCSG', 'Ponnam Harshith Goud', 'student', 'active', 0, '2026-05-09 11:15:05', '2026-05-09 11:15:05'),
(453, NULL, NULL, '9440212294@gmail.com', '9440212294@gmail.com', '$2y$10$3MuhA2Q5bEDQOVI3Y0noO..ts0xdcwElnZjSH0KTHXAylHExCeTOK', 'Korutla Deekshith', 'student', 'active', 0, '2026-05-09 11:24:14', '2026-05-09 11:24:14'),
(454, NULL, NULL, '9949860316@gmail.com', '9949860316@gmail.com', '$2y$10$Zr8ANpBv7kz.Bm2WYAQrJOM21z7tTSELMTrZL9D75U4s0XzzXntzO', 'Kalagiri Varshini Reddy', 'student', 'active', 0, '2026-05-09 11:33:30', '2026-05-09 11:33:30'),
(455, NULL, NULL, 'malateef233@gmail.com', 'malateef233@gmail.com', '$2y$10$EXFpI3hzxSkZIhDQWNxymOwIlvy.JLxHgADEGvzgaCOQFpHkb3d6C', 'Shifa maheen', 'student', 'active', 0, '2026-05-11 07:14:40', '2026-05-11 07:14:40'),
(456, NULL, NULL, 'sm166087@gmail.com', 'sm166087@gmail.com', '$2y$10$dbEu3w9DsE7qO7O5bCegJO.R3ivZYPRLDjQjS9Oh5m5SH4..vEFIa', 'Mohammed Moosa Ahmed', 'student', 'active', 0, '2026-05-11 07:24:13', '2026-05-11 07:24:13'),
(457, NULL, NULL, 'sunkeprathiksha@gmail.com', 'sunkeprathiksha@gmail.com', '$2y$10$bdHkQF2dasON81K604FpG.DfoKD27TFD9sQes.LJQ0.Iv.ZA.K/iG', 'Sunke Prathiksha', 'student', 'active', 0, '2026-05-11 07:34:38', '2026-05-11 07:34:38'),
(458, NULL, NULL, 'komerahanmanthu@gmail.com', 'komerahanmanthu@gmail.com', '$2y$10$BWPj2kjFYjO3Q34GtbDFnuKy20gbh.x0nuXxPSnxMtCmszHyGN0FS', 'Komire Mani Deekshith', 'student', 'active', 0, '2026-05-11 07:46:16', '2026-05-11 07:46:16'),
(459, NULL, NULL, 'milkurirambabu25@gmail.com', 'milkurirambabu25@gmail.com', '$2y$10$kwp9hpyrJ6QTthS.WvEkeemYD5MyMIIR7tQKb4yrsiKDhAlKJS/qq', 'Milkuri Akshara', 'student', 'active', 0, '2026-05-11 08:15:22', '2026-05-11 08:15:22'),
(460, NULL, NULL, 'pandenarohith128@gmail.com', 'pandenarohith128@gmail.com', '$2y$10$9Pcxjebu1qRZRtlBHBdefO0L6xR0He/99yFwhEJ/6aUc.hLUCAJH6', 'Pandena Rohith', 'student', 'active', 0, '2026-05-11 08:34:16', '2026-05-11 08:34:16'),
(461, NULL, NULL, 'manglarapuvarshithvarshith@gmail.com', 'manglarapuvarshithvarshith@gmail.com', '$2y$10$yCk63aQa0TkmjPWzGmKQvOGFl9UxNV8BwydmHFRMfp3AfwAZstdqu', 'Mangalarapu  Arshith', 'student', 'active', 0, '2026-05-11 08:46:58', '2026-05-11 08:46:58'),
(462, NULL, NULL, 'aksharaerra2005425@gmail.com', 'aksharaerra2005425@gmail.com', '$2y$10$oV44asMyZPxcgw9XDXUsbej7kzTEUIeggyNFrR9CcK1LRfHJBIN/C', 'Erra Akshara', 'student', 'active', 0, '2026-05-11 08:57:18', '2026-05-11 08:57:18'),
(463, NULL, NULL, 'r02408636@gmail.com', 'r02408636@gmail.com', '$2y$10$3JA0as8fyfZ2cQLKqBjqM.MpQvuozESv2fTnuNi6ze0zRdaET8O8K', 'Siliveri Raghavendra', 'student', 'active', 0, '2026-05-11 09:09:02', '2026-05-11 09:09:02'),
(464, NULL, NULL, 'ramumunuguri133@gmail.com', 'ramumunuguri133@gmail.com', '$2y$10$GAWeRPRzyxMRnXyl1LGwtudxv96qVCOa0mns1WwqHgh971.Z6897a', 'Munuguri Ravya', 'student', 'active', 0, '2026-05-11 09:32:20', '2026-05-11 09:32:20'),
(465, NULL, NULL, 'shaikana827@gmail.com', 'shaikana827@gmail.com', '$2y$10$CO0aRJb886p9MBJiTO6.MepqWKpzmHvVeICTOdleoqfFRVABrG4GG', 'Mohammed  Anas Tayyub', 'student', 'active', 0, '2026-05-11 09:40:06', '2026-05-11 09:40:06'),
(466, NULL, NULL, 'rathnaiahsamperla@gmail.com', 'rathnaiahsamperla@gmail.com', '$2y$10$khh8tDeaEKbinZ9ZBTbCt.ypGBDM5D/Ojm6DrDB2lhHSu62Wx.qaG', 'Samperla  Harshith', 'student', 'active', 0, '2026-05-11 09:49:03', '2026-05-11 09:49:03'),
(467, NULL, NULL, 'nidmatlarajendhar@gmail.com', 'nidmatlarajendhar@gmail.com', '$2y$10$0C39dJ4OeH2jayPXifV9X.hiZImUge3GO4vqdw1hdsVwL9QjAp0Vq', 'Nadimatla Varshini', 'student', 'active', 0, '2026-05-11 09:57:36', '2026-05-11 09:57:36'),
(468, NULL, NULL, 'suddalameghana175@gmail.com', 'suddalameghana175@gmail.com', '$2y$10$nnp./UeYjn/lU/Y3RtUyVeBNHSvhyUSA1iD/GC9fPM/pEOgb5htsi', 'Suddala  Meghana', 'student', 'active', 0, '2026-05-11 10:07:24', '2026-05-11 10:07:24'),
(469, NULL, NULL, 'ahmedmohammad9492@gmail.com', 'ahmedmohammad9492@gmail.com', '$2y$10$EEWK1WxrpFagq.SHts1zheFFKG9ZI0Vvb/SZppcmucu3CxdFj.p.m', 'Sidra Rusheen', 'student', 'active', 0, '2026-05-11 10:15:13', '2026-05-11 10:15:13'),
(470, NULL, NULL, '8790133306@gmail.com', '8790133306@gmail.com', '$2y$10$9pjAdIvFr/ZuR/lDk.22VOxSI1ORJdTh3Jbx4GFQiJjmCVLexdPKO', 'Bolumalla Vaishnavi', 'student', 'active', 0, '2026-05-11 10:19:16', '2026-05-11 10:19:16'),
(471, NULL, NULL, 'kodurigangadhar20@gmail.com', 'kodurigangadhar20@gmail.com', '$2y$10$JTda5dHuNv0DsnJlfPJu3eRPVovtPpSWeVBII1NclDkcJwRiP5mIK', 'K0oduri Ramya', 'student', 'active', 0, '2026-05-11 10:36:04', '2026-05-11 10:36:04'),
(472, NULL, NULL, 'thokalaBharathChandra@gmail.com', 'thokalaBharathChandra@gmail.com', '$2y$10$t9xfWKBELdXSA9CSEOZe.ulVVIqFVtIRJoKb9e7firo.5zFiwN52a', 'Thokala Bharath Chandra', 'student', 'active', 0, '2026-05-11 10:41:59', '2026-05-11 10:41:59'),
(473, NULL, NULL, '6302696771@gmail.com', '6302696771@gmail.com', '$2y$10$PDTbSUIZ931ASwATjERvve/KuKsR/izfxurw.nJyc20ZvyoC1cdni', 'Jobha Fatima', 'student', 'active', 0, '2026-05-11 10:43:18', '2026-05-11 10:43:18'),
(474, NULL, NULL, '9010082835@gmail.com', '9010082835@gmail.com', '$2y$10$axfqCYneRuOqeR4Gyf.f3u9Sz4q4hsGlHNNTRpi6Q8I4QEo66.UKa', 'Nivarti Saichandana', 'student', 'active', 0, '2026-05-11 10:49:15', '2026-05-11 10:49:15'),
(475, NULL, NULL, '6304576024@gmail.com', '6304576024@gmail.com', '$2y$10$OETlL97lYm3HbeDebsY/EeJMT8An/KnpnwPcoPzf54cstetO6AzXG', 'Kondra Bhavana', 'student', 'active', 0, '2026-05-11 10:56:50', '2026-05-11 10:56:50'),
(476, NULL, NULL, 'ravikumarchari78@gmail.com', 'ravikumarchari78@gmail.com', '$2y$10$dhncr/pdnRnVP5p/7z06TexDvBjFCRlPFvlHlqvbXUC.d1DnYTJeK', 'Turaga Karan Reddy', 'student', 'active', 0, '2026-05-11 11:21:07', '2026-05-11 11:21:07'),
(477, NULL, NULL, 'RuthuPravasthi@gmail.com', 'RuthuPravasthi@gmail.com', '$2y$10$D6FPnJOG8ts6gtwawBoAIezBYuVdXwcLV/wfr7S3m5FB0dKPl2MhC', 'Ruthu Pravasthi', 'student', 'active', 0, '2026-05-11 11:38:27', '2026-05-11 11:38:27'),
(478, NULL, NULL, '9000363197@gmail.com', '9000363197@gmail.com', '$2y$10$rxr67n8H7OHBUFLdrbghjeLc2sW9/N.i59TnFInFv/t5ydkLseEsa', 'Thokala Goutham Chandra', 'student', 'active', 0, '2026-05-11 11:47:42', '2026-05-11 11:47:42'),
(479, NULL, NULL, 'mukeshmengu4907@gmail.com', 'mukeshmengu4907@gmail.com', '$2y$10$06uFfmz8yAWe89Dg25Q/JeREdXq/JbTHjkzj66gN8f70SEOzdp1bq', 'Mengu Harshapriya', 'student', 'active', 0, '2026-05-12 05:03:45', '2026-05-12 05:03:45'),
(480, NULL, NULL, '9391779377@gmail.com', '9391779377@gmail.com', '$2y$10$1nuIJEv.t.mHxGbokp.2puT1O8V/Mks9e.bu.Q1viVLwR3j6bUOxy', 'Chiliveri pranavi', 'student', 'active', 0, '2026-05-12 05:12:22', '2026-05-12 05:12:22'),
(481, NULL, NULL, '9014005963@gmail.com', '9014005963@gmail.com', '$2y$10$LvjC8ocKFEL/GVfDLo/UDORsoWaiPjlcSD2IXwgfP8wBIUQEMXG32', 'Gaddam Vaishnavi', 'student', 'active', 0, '2026-05-12 05:38:42', '2026-05-12 05:38:42'),
(482, NULL, NULL, '9515614931@gmail.com', '9515614931@gmail.com', '$2y$10$fHEY4g5sZ3Ao8GOtijjmnuS7L.3yH3mJieU4yM7X8IsxQxxzVdqIG', 'GADUPU HARINI', 'student', 'active', 0, '2026-05-12 05:59:59', '2026-05-12 05:59:59'),
(483, NULL, NULL, 'gsrinivas1673@gmail.com', 'gsrinivas1673@gmail.com', '$2y$10$vxeDqP3DkeLUBL2JzUrfjeH6llzkPq2p04WynBhAJMMUfNsEQJedC', 'Gargula  Nakshathra', 'student', 'active', 0, '2026-05-12 06:39:13', '2026-05-12 06:39:13'),
(484, NULL, NULL, '7729047624@gmail.com', '7729047624@gmail.com', '$2y$10$W56p3HEQeEPdPVGlpjwa..505rNk5pEW.gbfVUJbWWyMgRVqJU3mu', 'Mohammed Rayyan  Khan', 'student', 'active', 0, '2026-05-12 06:58:47', '2026-05-12 06:58:47'),
(485, NULL, NULL, 'ISRAAUDDIN@GMAIL.COM', 'ISRAAUDDIN@GMAIL.COM', '$2y$10$4y6TDS9HreIyTy.a22RdK.uAj3jje.4udMLx4Wq8xKbZrN4lovJTe', 'ISRAA UDDIN', 'student', 'active', 0, '2026-05-12 07:03:32', '2026-05-12 07:03:32'),
(486, NULL, NULL, '7997634518@gmail.com', '7997634518@gmail.com', '$2y$10$Z5fI4QWsuEpQteXCr4nmoO2HXDanNvjPM4lyayZ6efOFgfU8p5UHa', 'Velpula Srivalli', 'student', 'active', 0, '2026-05-12 07:07:59', '2026-05-12 07:07:59'),
(487, NULL, NULL, 'banavathambaji04w@gmail.com', 'banavathambaji04w@gmail.com', '$2y$10$LKFkdnsU7jHV1FSvtjiJhO1lMZwhe8ej3D2/dG9kMQImc4kORklxS', 'Banavath  Kalyani', 'student', 'active', 0, '2026-05-12 07:28:31', '2026-05-12 07:28:31'),
(488, NULL, NULL, 'rajeshwarpambala3@gmail.com', 'rajeshwarpambala3@gmail.com', '$2y$10$I0Dj.AYJ5npUdKzjw9ugGuFX1XwF7HK.ZJmBh0BCdDbVc3HhnT6a.', 'Pambala  Anshika', 'student', 'active', 0, '2026-05-12 07:37:26', '2026-05-12 07:37:26'),
(489, NULL, NULL, 'rmamidipelli8@gmail.com', 'rmamidipelli8@gmail.com', '$2y$10$kKibVirHbwieAjSP96Dj/e6aIAsO/a3iUro5FJd3FsqOVbnKNVXfe', 'Mamidipelli Hemasri', 'student', 'active', 0, '2026-05-12 09:22:00', '2026-05-12 09:22:00'),
(490, NULL, NULL, 'bathulabhuvaneshwari37@gmail.com', 'bathulabhuvaneshwari37@gmail.com', '$2y$10$o2edwjlRMUEhO1evc6crMeaPTatcTzdF6sjHFbs62dpKEG2mcu47C', 'Bathula Bhuvaneshwari', 'student', 'active', 0, '2026-05-12 09:29:13', '2026-05-12 09:29:13'),
(491, NULL, NULL, '9440131336@gmail.com', '9440131336@gmail.com', '$2y$10$kSeyQVDTsyOF/9UHci0pyO6SmOl2AUvod2w95oVXQkG12qcAmhxVW', 'Neha', 'student', 'active', 0, '2026-05-12 10:02:35', '2026-05-12 10:02:35'),
(492, NULL, NULL, '9959100349@gmail.com', '9959100349@gmail.com', '$2y$10$Jr4jhPyxIZPtToOKCHehP.49INr0pgOVWBy/2EHQaIZ32tLJWO9GO', 'Chettipelliy   Vaishali', 'student', 'active', 0, '2026-05-12 10:10:51', '2026-05-12 10:10:51'),
(493, NULL, NULL, '9100389156@gmail.com', '9100389156@gmail.com', '$2y$10$SRVx8GRO9numidv7fDSGOuJkcNbtVKkch2UtY4aIq2qhZ7uR.rMYO', 'Jannarapu  Shruthi', 'student', 'active', 0, '2026-05-12 10:20:54', '2026-05-12 10:20:54'),
(494, NULL, NULL, '9704453924@gmail.com', '9704453924@gmail.com', '$2y$10$dGgd6XK/VsCi5DCiz2YbHuY9.8dTchvZ5dkWBnRpfByZHOEkRH3gu', 'Munuguri  Neelavathi', 'student', 'active', 0, '2026-05-12 10:30:21', '2026-05-12 10:30:21'),
(495, NULL, NULL, '9705068792@gmail.com', '9705068792@gmail.com', '$2y$10$Nx5zt03BOXPY567xnqvpHeaiKu54ADAO0sZzkhlyh6ZYYmh7YuYSi', 'Nasrin', 'student', 'active', 0, '2026-05-12 10:49:16', '2026-05-12 10:49:16'),
(496, NULL, NULL, 'azlanshaik9777@gmail.com', 'azlanshaik9777@gmail.com', '$2y$10$KRpR7zBYlbS9e0vfZh4QS.vFoL0k7xWkClsLo0eih/YfIC5sRYNdS', 'Adiba', 'student', 'active', 0, '2026-05-12 10:58:09', '2026-05-12 10:58:09'),
(497, NULL, NULL, '9391593915@gmail.com', '9391593915@gmail.com', '$2y$10$dia2zf2nX8p2XO29B8XN3OEBFJm0D7oW1AEj4GB6R/rQfvI8rdTMq', 'Gajam Abhinav', 'student', 'active', 0, '2026-05-13 04:40:16', '2026-05-13 04:40:16'),
(498, NULL, NULL, 'vandhanagnani@gmail.com', 'vandhanagnani@gmail.com', '$2y$10$SzfdquUUHtm/jjSQRHcUZeRwC4Uvl6DCdEQwb2eUgLHF8uDcRpGiK', 'Sriramula Sushanth', 'student', 'active', 0, '2026-05-13 05:42:26', '2026-05-13 05:42:26'),
(499, NULL, NULL, 'kishangogula54@gmail.com', 'kishangogula54@gmail.com', '$2y$10$ED0R9yOm8bd3OI8IUdR0Heidvy6XvZvP/nK5B9.2680b5YwYsIq9m', 'Gogula Sravanthi', 'student', 'active', 0, '2026-05-13 06:41:15', '2026-05-13 06:41:15'),
(500, NULL, NULL, 'ravitejabetthapu@gmail.com', 'ravitejabetthapu@gmail.com', '$2y$10$mSpeGmIQg.5N3VP2SMI4EOCrQKVUAk.aUtNrLKOcEHR7IVB8rcOKC', 'Betthapu Raviteja', 'student', 'active', 0, '2026-05-13 06:59:31', '2026-05-13 06:59:31'),
(501, NULL, NULL, 'nishithmudhiraj12@gmail.com', 'nishithmudhiraj12@gmail.com', '$2y$10$zyqTZIZuh6vtknHx3Vpc7e/g7pDjNbYK2aG.6ZpUTtwqr6rcr4bVG', 'Bollaveni Nishith Kumar', 'student', 'active', 0, '2026-05-13 07:12:46', '2026-05-13 07:12:46'),
(502, NULL, NULL, '9550891916@gmail.com', '9550891916@gmail.com', '$2y$10$lxbp.HCDOFZctHLqYmZw5OnzpW9E5iD7bxLW3ER.ghD0BHQkmSwA6', 'Surukanti Sukruth', 'student', 'active', 0, '2026-05-14 04:50:07', '2026-05-14 04:50:07'),
(503, NULL, NULL, '8106873530@gmail.com', '8106873530@gmail.com', '$2y$10$wMk2.7Q8IrJOfN850s/gQuYhPF2m9vYKcQzVPTnDFIbWKP9putVRi', 'Surakanti Sannihitha', 'student', 'active', 0, '2026-05-14 04:58:52', '2026-05-14 04:58:52'),
(504, NULL, NULL, '9550177224@gmail.com', '9550177224@gmail.com', '$2y$10$QZmVaZ5KXqzhcD0CUBn0WenRvvUnTZUD2q66oBwAY2GJsG0TEH8by', 'Surakanti Anvika', 'student', 'active', 0, '2026-05-14 05:07:40', '2026-05-14 05:07:40'),
(505, NULL, NULL, '9866834277@gmail.com', '9866834277@gmail.com', '$2y$10$HL9Vu4tLd9Ob.u1/WJG7suar2DziHQMsMjfaQR.ZLy.Oi.SFzP9fK', 'Thota Dhanusri', 'student', 'active', 0, '2026-05-14 05:18:22', '2026-05-14 05:18:22'),
(506, NULL, NULL, '7680957347@gmail.com', '7680957347@gmail.com', '$2y$10$O3I5srytbN6e3SJOcptVuuFqpVNF54qVFUNc.yYKsG19jhw9gV.g2', 'Thota Deepthisri', 'student', 'active', 0, '2026-05-14 05:26:57', '2026-05-14 05:26:57'),
(507, NULL, NULL, '9705165470@GMAIL.COM', '9705165470@GMAIL.COM', '$2y$10$oiDA1PrpYtMHfwpleSrXtOhdI.hFjLLaD4qIlZGJvI0PqpLpeFOpK', 'SHANIGARAPU CHARAN', 'student', 'active', 0, '2026-05-14 08:36:18', '2026-05-14 08:36:18'),
(508, NULL, NULL, 'chprabhas111@gmail.com', 'chprabhas111@gmail.com', '$2y$10$Y8YS0P0mV95hXwiHrNb4aeGR4xekifUf4KVXoqheDV86fURO8K4Uu', 'Chikati Prabhas', 'student', 'active', 0, '2026-05-14 10:05:53', '2026-05-14 10:05:53'),
(509, NULL, NULL, '7386831870@gmail.com', '7386831870@gmail.com', '$2y$10$QOmzOqZHBtvP24hTl1Fa.OxEAoH8ySve/bXIZyNZvAb1ewSmACPr2', 'Rafiya Sultana', 'student', 'active', 0, '2026-05-15 05:11:00', '2026-05-15 05:11:00'),
(511, NULL, NULL, '9618286506@gmail.com', '9618286506@gmail.com', '$2y$10$nONimfsR67flVULS9Dfp7eFmGh3rQg7pSe1TONPOP/olurb3cAHv.', 'Mittapally Shanvi', 'student', 'active', 0, '2026-05-15 05:46:00', '2026-05-15 05:46:00'),
(512, NULL, NULL, '9949702739@gmail.com', '9949702739@gmail.com', '$2y$10$WHwtCT8RHfZHYgjSqbMFcOPs3AfZT4OwA884cZ4q9/2vLThGjV0ti', 'Kondlepu Deekshitha', 'student', 'active', 0, '2026-05-15 05:58:47', '2026-05-15 05:58:47'),
(513, NULL, NULL, 'shaikirfanoddin506@gmail.com', 'shaikirfanoddin506@gmail.com', '$2y$10$fJ1elfgKtZURi8fLvL/YL.xVL.QNS9W7z2T.MW95FgG2j/bORJ7Se', 'SHAIK IRFANODDIN', 'student', 'active', 0, '2026-05-15 07:48:38', '2026-05-15 07:48:38'),
(514, NULL, NULL, 'mdsufiyaan652@gmail.com', 'mdsufiyaan652@gmail.com', '$2y$10$3lpHJs2PvXcFWi6PapN4tuFbBlPbyjv3vyw4bpsrqzy2wo/Babk.S', 'MD.SUFIYAAN MOHIDDIN', 'student', 'active', 0, '2026-05-15 07:51:37', '2026-05-15 07:51:37'),
(515, NULL, NULL, 'ayeshaalmaasgn491@gmail.com', 'ayeshaalmaasgn491@gmail.com', '$2y$10$6h91hFUsKuEUDDO5undEyOP1dDocI2Cu9eX3mA3jQbelzXs1pyYRu', 'AYESHA ALMAAS', 'student', 'active', 0, '2026-05-15 08:04:59', '2026-05-15 08:04:59'),
(516, NULL, NULL, 'nazimareha490@gmail.com', 'nazimareha490@gmail.com', '$2y$10$ToN9aybr5im85qy3E1YRm.jckXWMmuCCV2EToFcnFg3XKwR3uwYO.', 'NAZIMA REHA', 'student', 'active', 0, '2026-05-15 08:13:53', '2026-05-15 08:13:53'),
(517, NULL, NULL, 'taniyathrimsha050@gmail.com', 'taniyathrimsha050@gmail.com', '$2y$10$njsEdl.Ji85fy8p2Zp9p9ua1ywP5dgjJ0odlfvVXAP1O8zW61jQou', 'TANIYATH RIMSHA', 'student', 'active', 0, '2026-05-15 08:18:36', '2026-05-15 08:18:36'),
(518, NULL, NULL, 'saniyasulthana003@gmail.com', 'saniyasulthana003@gmail.com', '$2y$10$lezKaS2IwFvbotYlhIic6e41I9WAl4PbMJiI73er3057.Kr148Wd2', 'SANIYA SULTHANA', 'student', 'active', 0, '2026-05-15 08:22:05', '2026-05-15 08:22:05'),
(519, NULL, NULL, 'mdfarjana601@gmail.com', 'mdfarjana601@gmail.com', '$2y$10$NFw2Hcq1fkjtrbOyr9h4RO2IPO.0ottR3j65aEmI9PAvHU2CZi7aO', 'MD FARJANA', 'student', 'active', 0, '2026-05-15 08:26:47', '2026-05-15 08:26:47'),
(520, NULL, NULL, 'sadiyashabnam731@gmail.com', 'sadiyashabnam731@gmail.com', '$2y$10$D6F7v4Z/dQSSaKZcQFtrPOOle3Gz0neihYKgQ.GecwrRF1TdmiKGa', 'SADIYA SHABNAM', 'student', 'active', 0, '2026-05-15 08:31:28', '2026-05-15 08:31:28'),
(521, NULL, NULL, 'mdsunainasadaf651@gmail.com', 'mdsunainasadaf651@gmail.com', '$2y$10$hvncItWLWS3y8Jv0cALDbOT0ztaOUA3UzgI5HiZfndHjO69QDxVOq', 'MD.SUNAINA SADAF', 'student', 'active', 0, '2026-05-15 08:37:54', '2026-05-15 08:37:54'),
(522, NULL, NULL, 'simranunnisa827@gmail.com', 'simranunnisa827@gmail.com', '$2y$10$iUpRVISu5qBieE7PF02.sOYVgHiibwk.MnVmQ3i2XgtVoleWSAU9W', 'SIMRAN UNNISA', 'student', 'active', 0, '2026-05-15 08:45:28', '2026-05-15 08:45:28');
INSERT INTO `users` (`id`, `school_id`, `franchise_id`, `username`, `email`, `password_hash`, `name`, `role`, `status`, `email_verified`, `created_at`, `updated_at`) VALUES
(523, NULL, NULL, 'ruhitfarhan884@gmail.com', 'ruhitfarhan884@gmail.com', '$2y$10$ML26LhYQ8BIQDVAscQQXGuiIB/dNfJ5L6UnfsG2Io6ciAPGcObJdW', 'RUHIT FARHAN', 'student', 'active', 0, '2026-05-15 08:49:16', '2026-05-15 08:49:16'),
(524, NULL, NULL, 'mdsaifali857@gmail.com', 'mdsaifali857@gmail.com', '$2y$10$axwaeHbRjrJiGK98FhvU2uFxA9PLd7/DThxi8AzHxTzVgJTZWMJW6', 'MD.SAIF ALI', 'student', 'active', 0, '2026-05-15 08:53:08', '2026-05-15 08:53:08'),
(525, NULL, NULL, 'mdfardeenkhan665@gmail.com', 'mdfardeenkhan665@gmail.com', '$2y$10$FZ8Pvb7UTtoC0lSlweNzB.ueIx8e0Zn0DpSyhRPWDTfFBi6LtdmmK', 'MD.FARDEEN KHAN', 'student', 'active', 0, '2026-05-15 08:58:12', '2026-05-15 08:58:12'),
(526, NULL, NULL, 'mdajmalpasha024@gmail.com', 'mdajmalpasha024@gmail.com', '$2y$10$cb.Yb5zomzMKPchwAWc2QOYnPPJiRqCVgXACCusQuvNJknaxk7IDi', 'MD.AJMAL PASHA', 'student', 'active', 0, '2026-05-15 09:03:10', '2026-05-15 09:03:10'),
(527, NULL, NULL, 'mdfarroqahmed794@gmail.com', 'mdfarroqahmed794@gmail.com', '$2y$10$/JAY4Q2w2HlMJUphcNNJy.RU/DgYC3.aKXVF0db2dyNBz8LwLBoi2', 'MD.FARROQ AHMED', 'student', 'active', 0, '2026-05-15 09:07:19', '2026-05-15 09:07:19'),
(528, NULL, NULL, 'mdshoyabali586@gmail.com', 'mdshoyabali586@gmail.com', '$2y$10$zE4dh7N2CcPB/wHStn0vEO2crgS9B1PJUKvSDAXratQpBLWyyc7cm', 'MD.SHOYAB ALI', 'student', 'active', 0, '2026-05-15 09:12:02', '2026-05-15 09:12:02'),
(529, NULL, NULL, 'mdafroze521@gmail.com', 'mdafroze521@gmail.com', '$2y$10$MMX7GJVwA3NCMAo3epHN6ecJPXfL0rK0SemQOjPii4vXZ/JuheZGG', 'MD.AFROZE', 'student', 'active', 0, '2026-05-15 09:17:04', '2026-05-15 09:17:04'),
(530, NULL, NULL, 'mdayaan532@gmail.com', 'mdayaan532@gmail.com', '$2y$10$6L18.52XuYVaCVgvg1fJ4eplcQvmOuubgv8Lx/9bZdhz3cZihE/xW', 'MD. AYAAN', 'student', 'active', 0, '2026-05-15 09:28:16', '2026-05-15 09:28:16'),
(532, NULL, NULL, 'SCH-26-0003', 'LANDERI.RAVI1@GMAIL.COM', '$2y$10$E8uDiExVv/JsAfpB1CWAb.xgMWPdUxy7TBnGpBMQJX2dsIqC6sjqO', NULL, 'franchise', 'active', 0, '2026-05-16 10:59:23', '2026-05-20 09:11:23'),
(533, NULL, NULL, 'SCH-26-0005', 'LANDERI.RAVI2@GMAIL.COM', '$2y$10$T9.9wgIOyjPlnMeh6O2/dukZZmScgnfbKqNlwRItv7PzkzdHY7W2C', NULL, 'franchise', 'active', 0, '2026-05-16 11:29:49', '2026-05-20 09:12:32'),
(534, NULL, NULL, 'NIPUN-26-0014', 'windows.raikal@gmail.com', '$2y$10$w0BKtB6j4u0BE60cGUWWoeYRhTqHbY74UaIC/nlIFokGo.1ns14EW', NULL, 'franchise', 'active', 1, '2026-05-19 11:59:10', '2026-05-19 11:59:10');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_accounts`
--

CREATE TABLE `wallet_accounts` (
  `id` int(11) NOT NULL,
  `school_id` int(11) DEFAULT NULL,
  `franchise_id` int(11) NOT NULL,
  `current_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(10) NOT NULL DEFAULT 'INR',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_accounts`
--

INSERT INTO `wallet_accounts` (`id`, `school_id`, `franchise_id`, `current_balance`, `currency`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 850.00, 'INR', 'active', '2026-03-02 09:37:48', '2026-05-15 11:05:33'),
(2, 3, 5, 600.00, 'INR', 'active', '2026-03-19 16:12:27', '2026-05-15 11:05:33'),
(3, 2, 4, 0.00, 'INR', 'active', '2026-03-22 09:54:32', '2026-05-15 11:05:33'),
(4, 4, 6, 0.00, 'INR', 'active', '2026-03-22 09:54:32', '2026-05-15 11:05:33'),
(6, 5, 7, 0.00, 'INR', 'active', '2026-03-23 10:35:24', '2026-05-15 11:05:33'),
(7, 6, 8, 100.00, 'INR', 'active', '2026-03-27 15:19:22', '2026-05-15 11:05:33'),
(8, 7, 9, 1100.00, 'INR', 'active', '2026-04-09 10:20:57', '2026-05-15 11:05:33'),
(9, 8, 10, 0.00, 'INR', 'active', '2026-04-26 06:06:39', '2026-05-15 11:05:33'),
(10, 11, 13, 0.00, 'INR', 'active', '2026-05-05 16:44:36', '2026-05-15 11:05:33');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_audit_logs`
--

CREATE TABLE `wallet_audit_logs` (
  `id` int(11) NOT NULL,
  `wallet_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `performed_by` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_audit_logs`
--

INSERT INTO `wallet_audit_logs` (`id`, `wallet_id`, `action`, `amount`, `performed_by`, `details`, `created_at`) VALUES
(8, 1, 'manual_credit', 5000.00, 1, 'savitha', '2026-03-25 06:12:58'),
(9, 2, 'manual_credit', 1500.00, 1, 'demo', '2026-04-05 06:14:04'),
(10, 8, 'manual_credit', 300.00, 1, '', '2026-04-09 10:21:50'),
(11, 2, 'recharge', 900.00, 46, '{\"source\":\"cashfree\",\"order_id\":\"WR_20260410124429_2036\",\"cf_order_id\":5705870299,\"payment_method\":null}', '2026-04-10 07:15:15'),
(12, 7, 'recharge', 300.00, 73, '{\"source\":\"cashfree\",\"order_id\":\"WR_20260411181731_4428\",\"cf_order_id\":5714850355,\"payment_method\":null}', '2026-04-11 12:48:24'),
(13, 2, 'manual_credit', 1000.00, 1, '', '2026-04-15 10:09:44'),
(14, 2, 'recharge', 300.00, 46, '{\"source\":\"cashfree\",\"order_id\":\"WR_20260425112043_8358\",\"cf_order_id\":5809339175,\"payment_method\":null}', '2026-04-25 05:51:05'),
(15, 7, 'recharge', 900.00, 73, '{\"source\":\"cashfree\",\"order_id\":\"WR_20260430135251_4675\",\"cf_order_id\":5846139668,\"payment_method\":null}', '2026-04-30 08:23:16'),
(16, 8, 'recharge', 1000.00, 93, '{\"source\":\"cashfree\",\"order_id\":\"WR_20260501111401_2811\",\"cf_order_id\":5853141948,\"payment_method\":null}', '2026-05-01 05:44:47'),
(17, 8, 'manual_credit', 1000.00, 1, 'Bonus', '2026-05-01 06:09:30'),
(18, 2, 'recharge', 300.00, 46, '{\"source\":\"cashfree\",\"order_id\":\"WR_20260512114323_7230\",\"cf_order_id\":5937971741,\"payment_method\":null}', '2026-05-12 06:14:33');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_recharges`
--

CREATE TABLE `wallet_recharges` (
  `id` int(11) NOT NULL,
  `wallet_id` int(11) NOT NULL,
  `cashfree_order_id` varchar(80) NOT NULL,
  `order_amount` decimal(10,2) NOT NULL,
  `order_status` varchar(30) NOT NULL DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_time` datetime DEFAULT NULL,
  `customer_email` varchar(255) DEFAULT NULL,
  `customer_phone` varchar(25) DEFAULT NULL,
  `webhook_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`webhook_payload`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_recharges`
--

INSERT INTO `wallet_recharges` (`id`, `wallet_id`, `cashfree_order_id`, `order_amount`, `order_status`, `payment_method`, `payment_time`, `customer_email`, `customer_phone`, `webhook_payload`, `created_at`, `updated_at`) VALUES
(4, 1, 'WR_20260407123857_3399', 1000.00, 'INITIATED', NULL, NULL, 'landeri.ravi@gmail.com', '7013452108', '{\"cf_order_id\":5683979164,\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/5p97uHxXe1Mb5LLn334m\",\"payment_session_id\":null}', '2026-04-07 07:08:57', '2026-04-07 07:08:57'),
(5, 1, 'WR_20260407124227_8098', 1000.00, 'INITIATED', NULL, NULL, 'landeri.ravi@gmail.com', '7013452108', '{\"cf_order_id\":5683997820,\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/Zs1vTdM79YkkTicip2xZ\",\"payment_session_id\":null}', '2026-04-07 07:12:27', '2026-04-07 07:12:27'),
(6, 2, 'WR_20260410124429_2036', 900.00, 'PAID', 'ONLINE', '2026-04-10 12:45:15', 'sunskills.pmkk@gmail.com', '7013452108', '{\"cf_order_id\":5705870299,\"created_at\":\"2026-04-10T12:44:29+05:30\",\"customer_details\":{\"customer_id\":\"FR-5\",\"customer_name\":\"Ravi Kumar\",\"customer_email\":\"sunskills.pmkk@gmail.com\",\"customer_phone\":\"7013452108\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":900,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-05-10T12:44:29+05:30\",\"order_id\":\"WR_20260410124429_2036\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php?context=wallet\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Wallet Recharge - NIPUN-26-0005\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"6mRz6BnZxb5gtVxYYFse\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/6mRz6BnZxb5gtVxYYFse\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260410124429_2036\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260410124429_2036\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260410124429_2036\\/settlements\"}}', '2026-04-10 07:14:29', '2026-04-10 07:15:15'),
(7, 1, 'WR_20260410205030_9387', 1000.00, 'INITIATED', NULL, NULL, 'landeri.ravi@gmail.com', '7013452108', '{\"cf_order_id\":5708618593,\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/CMcUMkFrcileuRjBuqIL\",\"payment_session_id\":null}', '2026-04-10 15:20:30', '2026-04-10 15:20:30'),
(8, 7, 'WR_20260411181731_4428', 300.00, 'PAID', 'ONLINE', '2026-04-11 18:18:24', 'himashailatech@gmail.com', '9849586778', '{\"cf_order_id\":5714850355,\"created_at\":\"2026-04-11T18:17:31+05:30\",\"customer_details\":{\"customer_id\":\"FR-8\",\"customer_name\":\"MADDIRALA SURYAVAMSHI\",\"customer_email\":\"himashailatech@gmail.com\",\"customer_phone\":\"9849586778\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":300,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-05-11T18:17:31+05:30\",\"order_id\":\"WR_20260411181731_4428\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php?context=wallet\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Wallet Recharge - NIPUN-26-0008\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"ZG4S1uVQMU0BonQMAKxt\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/ZG4S1uVQMU0BonQMAKxt\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260411181731_4428\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260411181731_4428\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260411181731_4428\\/settlements\"}}', '2026-04-11 12:47:31', '2026-04-11 12:48:24'),
(9, 2, 'WR_20260425111902_2225', 500.00, 'INITIATED', NULL, NULL, 'sunskills.pmkk@gmail.com', '7013452108', '{\"cf_order_id\":5809330631,\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/bo3w10QMovfSZvvQkHPG\",\"payment_session_id\":null}', '2026-04-25 05:49:02', '2026-04-25 05:49:02'),
(10, 2, 'WR_20260425112043_8358', 300.00, 'PAID', 'ONLINE', '2026-04-25 11:21:05', 'sunskills.pmkk@gmail.com', '7013452108', '{\"cf_order_id\":5809339175,\"created_at\":\"2026-04-25T11:20:43+05:30\",\"customer_details\":{\"customer_id\":\"FR-5\",\"customer_name\":\"Ravi Kumar\",\"customer_email\":\"sunskills.pmkk@gmail.com\",\"customer_phone\":\"7013452108\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":300,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-05-25T11:20:43+05:30\",\"order_id\":\"WR_20260425112043_8358\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php?context=wallet\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Wallet Recharge - NIPUN-26-0005\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"qu9ncRco5JqNaA6uPLSv\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/qu9ncRco5JqNaA6uPLSv\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260425112043_8358\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260425112043_8358\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260425112043_8358\\/settlements\"}}', '2026-04-25 05:50:43', '2026-04-25 05:51:05'),
(11, 7, 'WR_20260430135251_4675', 900.00, 'PAID', 'ONLINE', '2026-04-30 13:53:16', 'himashailatech@gmail.com', '9849586778', '{\"cf_order_id\":5846139668,\"created_at\":\"2026-04-30T13:52:52+05:30\",\"customer_details\":{\"customer_id\":\"FR-8\",\"customer_name\":\"MADDIRALA SURYAVAMSHI\",\"customer_email\":\"himashailatech@gmail.com\",\"customer_phone\":\"9849586778\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":900,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-05-30T13:52:52+05:30\",\"order_id\":\"WR_20260430135251_4675\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php?context=wallet\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Wallet Recharge - NIPUN-26-0008\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"UPNi9QbeHdGoggcvBHiD\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/UPNi9QbeHdGoggcvBHiD\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260430135251_4675\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260430135251_4675\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260430135251_4675\\/settlements\"}}', '2026-04-30 08:22:51', '2026-04-30 08:23:16'),
(12, 1, 'WR_20260430201437_1134', 1000.00, 'INITIATED', NULL, NULL, 'landeri.ravi@gmail.com', '7013452108', '{\"cf_order_id\":5848387241,\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/WyKcPj3X0Qg0kS0o22ja\",\"payment_session_id\":null}', '2026-04-30 14:44:37', '2026-04-30 14:44:37'),
(13, 8, 'WR_20260501105323_6224', 500.00, 'INITIATED', NULL, NULL, 'liceinternet@gmail.com', '7093652677', '{\"cf_order_id\":5853013939,\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/EzN11bhqS7cpszVv3BzA\",\"payment_session_id\":null}', '2026-05-01 05:23:23', '2026-05-01 05:23:23'),
(14, 8, 'WR_20260501111401_2811', 1000.00, 'PAID', 'ONLINE', '2026-05-01 11:14:47', 'liceinternet@gmail.com', '7093652677', '{\"cf_order_id\":5853141948,\"created_at\":\"2026-05-01T11:14:02+05:30\",\"customer_details\":{\"customer_id\":\"FR-9\",\"customer_name\":\"Dathurka laxman\",\"customer_email\":\"liceinternet@gmail.com\",\"customer_phone\":\"7093652677\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":1000,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-05-31T11:14:02+05:30\",\"order_id\":\"WR_20260501111401_2811\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php?context=wallet\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Wallet Recharge - NIPUN-26-0009\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"RJgD8qYbEqyl0lSWJMAh\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/RJgD8qYbEqyl0lSWJMAh\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260501111401_2811\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260501111401_2811\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260501111401_2811\\/settlements\"}}', '2026-05-01 05:44:01', '2026-05-01 05:44:47'),
(15, 2, 'WR_20260512114323_7230', 300.00, 'PAID', 'ONLINE', '2026-05-12 11:44:33', 'sunskills.pmkk@gmail.com', '7013452108', '{\"cf_order_id\":5937971741,\"created_at\":\"2026-05-12T11:43:23+05:30\",\"customer_details\":{\"customer_id\":\"FR-5\",\"customer_name\":\"Ravi Kumar\",\"customer_email\":\"sunskills.pmkk@gmail.com\",\"customer_phone\":\"7013452108\",\"customer_uid\":null},\"entity\":\"order\",\"order_amount\":300,\"order_currency\":\"INR\",\"order_expiry_time\":\"2026-06-11T11:43:23+05:30\",\"order_id\":\"WR_20260512114323_7230\",\"order_meta\":{\"return_url\":\"https:\\/\\/nipunindia.com\\/pages\\/payment-return.php?context=wallet\",\"notify_url\":\"https:\\/\\/nipunindia.com\\/pages\\/franchise-payment-webhook.php\",\"payment_methods\":null},\"order_note\":\"Wallet Recharge - NIPUN-26-0005\",\"order_splits\":[],\"order_status\":\"PAID\",\"order_tags\":null,\"order_token\":\"Z0EpaKjzX1TwfjYIkTem\",\"payment_link\":\"https:\\/\\/api.cashfree.com\\/pg\\/view\\/sessions\\/checkout\\/web\\/Z0EpaKjzX1TwfjYIkTem\",\"payments\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260512114323_7230\\/payments\"},\"refunds\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260512114323_7230\\/refunds\"},\"settlements\":{\"url\":\"https:\\/\\/api.cashfree.com\\/pg\\/orders\\/WR_20260512114323_7230\\/settlements\"}}', '2026-05-12 06:13:23', '2026-05-12 06:14:33');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_redemptions`
--

CREATE TABLE `wallet_redemptions` (
  `id` int(11) NOT NULL,
  `wallet_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `certificate_fee` decimal(10,2) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'completed',
  `notes` text DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `wallet_transactions`
--

CREATE TABLE `wallet_transactions` (
  `id` int(11) NOT NULL,
  `wallet_id` int(11) NOT NULL,
  `type` enum('recharge','redemption','adjustment') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `balance_after` decimal(10,2) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'completed',
  `reference` varchar(100) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_transactions`
--

INSERT INTO `wallet_transactions` (`id`, `wallet_id`, `type`, `amount`, `balance_after`, `status`, `reference`, `metadata`, `created_by`, `created_at`) VALUES
(42, 1, 'redemption', 300.00, 1000.00, 'completed', 'ENROLL-20260320114701-S54', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":54,\"student_name\":\"DONIPALA  KALYANI\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":35}', 2, '2026-03-20 06:17:01'),
(43, 1, 'redemption', 300.00, 700.00, 'completed', 'ENROLL-20260320133233-S55', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":55,\"student_name\":\"Ramana\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":36}', 2, '2026-03-20 08:02:33'),
(44, 1, 'redemption', 300.00, 400.00, 'completed', 'ENROLL-20260324113850-S59', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":59,\"student_name\":\"Anumalla Shirisha\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":39}', 2, '2026-03-24 06:08:50'),
(45, 1, 'redemption', 300.00, 100.00, 'completed', 'ENROLL-20260324164354-S60', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":60,\"student_name\":\"Mohammed Amer Ahmed\",\"course\":\"Auto cad 2D & 3D\",\"exam_id\":40}', 2, '2026-03-24 11:13:54'),
(46, 1, 'adjustment', 5000.00, 5100.00, 'completed', 'ADJ-2FD154', '{\"direction\":\"credit\",\"note\":\"savitha\",\"performed_by\":1}', 1, '2026-03-25 06:12:58'),
(47, 1, 'redemption', 250.00, 4850.00, 'completed', 'ENROLL-20260325114311-S61', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":61,\"student_name\":\"Chittyala Akhila\",\"course\":\"Advanced Excel\",\"exam_id\":41}', 2, '2026-03-25 06:13:11'),
(48, 1, 'redemption', 300.00, 4550.00, 'completed', 'ENROLL-20260325123111-S63', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":63,\"student_name\":\"Suriineni Swapna\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":42}', 2, '2026-03-25 07:01:11'),
(49, 1, 'redemption', 300.00, 4250.00, 'completed', 'ENROLL-20260325123254-S62', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":62,\"student_name\":\"Mohammed Abdul Rehan\",\"course\":\"Auto cad 2D & 3D\",\"exam_id\":43}', 2, '2026-03-25 07:02:54'),
(50, 1, 'redemption', 300.00, 3950.00, 'completed', 'ENROLL-20260326121700-S64', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":64,\"student_name\":\"Donipala Kalyani\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":44}', 2, '2026-03-26 06:47:00'),
(51, 1, 'redemption', 250.00, 3700.00, 'completed', 'ENROLL-20260326163012-S65', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":65,\"student_name\":\"Karne Savitha\",\"course\":\"Advanced Excel\",\"exam_id\":45}', 2, '2026-03-26 11:00:12'),
(52, 1, 'redemption', 300.00, 3400.00, 'completed', 'ENROLL-20260328153913-S68', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":68,\"student_name\":\"Mohammed Abdul Rehan\",\"course\":\"Auto cad 2D & 3D\",\"exam_id\":46}', 2, '2026-03-28 10:09:13'),
(53, 1, 'redemption', 300.00, 3100.00, 'completed', 'ENROLL-20260328154650-S66', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":66,\"student_name\":\"Mohammad Ayan\",\"course\":\"Auto cad 2D & 3D\",\"exam_id\":47}', 2, '2026-03-28 10:16:50'),
(54, 1, 'redemption', 300.00, 2800.00, 'completed', 'ENROLL-20260329125102-S69', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":69,\"student_name\":\"KESULA SUSHMA\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":48}', 2, '2026-03-29 07:21:02'),
(55, 1, 'redemption', 300.00, 2500.00, 'completed', 'ENROLL-20260331115354-S72', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":72,\"student_name\":\"Landeri Ravi\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":49}', 2, '2026-03-31 06:23:54'),
(56, 1, 'redemption', 300.00, 2200.00, 'completed', 'ENROLL-20260404102750-S74', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":74,\"student_name\":\"Mohammed Shahbaz Khan\",\"course\":\"Auto cad 2D & 3D\",\"exam_id\":50}', 2, '2026-04-04 04:57:50'),
(57, 1, 'redemption', 250.00, 1950.00, 'completed', 'ENROLL-20260404104042-S75', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":75,\"student_name\":\"Mohammed Shahbaz Khan\",\"course\":\"Mechanical Electrical Plumbing (MEP)\",\"exam_id\":51}', 2, '2026-04-04 05:10:42'),
(58, 2, 'adjustment', 1500.00, 1500.00, 'completed', 'ADJ-9A9F9F', '{\"direction\":\"credit\",\"note\":\"demo\",\"performed_by\":1}', 1, '2026-04-05 06:14:04'),
(59, 2, 'redemption', 300.00, 1200.00, 'completed', 'ENROLL-20260406140915-S79', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":79,\"student_name\":\"MUKKERA VINAY\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":52}', 46, '2026-04-06 08:39:15'),
(60, 2, 'redemption', 300.00, 900.00, 'completed', 'ENROLL-20260408100844-S81', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":81,\"student_name\":\"DURGAM RAVEENA\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":53}', 46, '2026-04-08 04:38:44'),
(61, 2, 'redemption', 300.00, 600.00, 'completed', 'ENROLL-20260408104522-S85', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":85,\"student_name\":\"Jadi sandhya\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":54}', 46, '2026-04-08 05:15:22'),
(62, 2, 'redemption', 300.00, 300.00, 'completed', 'ENROLL-20260408143929-S86', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":86,\"student_name\":\"DURGAM BHARATHI\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":55}', 46, '2026-04-08 09:09:29'),
(63, 8, 'adjustment', 300.00, 300.00, 'completed', 'ADJ-23B234', '{\"direction\":\"credit\",\"note\":\"\",\"performed_by\":1}', 1, '2026-04-09 10:21:50'),
(64, 2, 'redemption', 300.00, 0.00, 'completed', 'ENROLL-20260410122327-S92', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":92,\"student_name\":\"KOTHURI AKHIL\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":56}', 46, '2026-04-10 06:53:27'),
(65, 2, 'recharge', 900.00, 900.00, 'completed', 'WR_20260410124429_2036', '{\"source\":\"cashfree\",\"order_id\":\"WR_20260410124429_2036\",\"cf_order_id\":5705870299,\"payment_method\":null}', 46, '2026-04-10 07:15:15'),
(66, 2, 'redemption', 300.00, 600.00, 'completed', 'ENROLL-20260410124947-S94', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":94,\"student_name\":\"EPPAPALLI NISHWANTH\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":57}', 46, '2026-04-10 07:19:47'),
(67, 2, 'redemption', 300.00, 300.00, 'completed', 'ENROLL-20260410125559-S93', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":93,\"student_name\":\"ULLI PRANITH\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":58}', 46, '2026-04-10 07:25:59'),
(68, 2, 'redemption', 300.00, 0.00, 'completed', 'ENROLL-20260410144911-S95', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":95,\"student_name\":\"GUGLAVATH SINDHUTULANI\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":59}', 46, '2026-04-10 09:19:11'),
(69, 7, 'recharge', 300.00, 300.00, 'completed', 'WR_20260411181731_4428', '{\"source\":\"cashfree\",\"order_id\":\"WR_20260411181731_4428\",\"cf_order_id\":5714850355,\"payment_method\":null}', 73, '2026-04-11 12:48:24'),
(70, 7, 'redemption', 300.00, 0.00, 'completed', 'ENROLL-20260411181905-S97', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":97,\"student_name\":\"CHILUKA SRIDHAR\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":60}', 73, '2026-04-11 12:49:05'),
(71, 2, 'adjustment', 1000.00, 1000.00, 'completed', 'ADJ-983F36', '{\"direction\":\"credit\",\"note\":\"\",\"performed_by\":1}', 1, '2026-04-15 10:09:44'),
(72, 2, 'redemption', 200.00, 800.00, 'completed', 'ENROLL-20260415154428-S102', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":102,\"student_name\":\"JUMBARTHI POOJITHA\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":61}', 46, '2026-04-15 10:14:28'),
(73, 2, 'redemption', 200.00, 600.00, 'completed', 'ENROLL-20260415155430-S101', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":101,\"student_name\":\"CHITYALA SANDYA\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":62}', 46, '2026-04-15 10:24:30'),
(74, 2, 'redemption', 200.00, 400.00, 'completed', 'ENROLL-20260415160510-S100', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":100,\"student_name\":\"chakapuram ramya\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":63}', 46, '2026-04-15 10:35:10'),
(75, 8, 'redemption', 200.00, 100.00, 'completed', 'ENROLL-20260419102856-S89', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":89,\"student_name\":\"Rapala Kavyasri\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":64}', 93, '2026-04-19 04:58:56'),
(76, 1, 'redemption', 200.00, 1750.00, 'completed', 'ENROLL-20260424164219-S121', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":121,\"student_name\":\"Navva Abhinandhan\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":65}', 2, '2026-04-24 11:12:19'),
(77, 2, 'recharge', 300.00, 700.00, 'completed', 'WR_20260425112043_8358', '{\"source\":\"cashfree\",\"order_id\":\"WR_20260425112043_8358\",\"cf_order_id\":5809339175,\"payment_method\":null}', 46, '2026-04-25 05:51:05'),
(78, 2, 'redemption', 200.00, 500.00, 'completed', 'ENROLL-20260425115559-S127', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":127,\"student_name\":\"UTHKAM DHANURAJ\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":66}', 46, '2026-04-25 06:25:59'),
(79, 1, 'redemption', 300.00, 1450.00, 'completed', 'ENROLL-20260429153344-S155', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":155,\"student_name\":\"Chintakindi Madhuri\",\"course\":\"Basic Sewing Machine Operator\",\"exam_id\":67}', 2, '2026-04-29 10:03:44'),
(80, 7, 'recharge', 900.00, 900.00, 'completed', 'WR_20260430135251_4675', '{\"source\":\"cashfree\",\"order_id\":\"WR_20260430135251_4675\",\"cf_order_id\":5846139668,\"payment_method\":null}', 73, '2026-04-30 08:23:16'),
(81, 7, 'redemption', 300.00, 600.00, 'completed', 'ENROLL-20260430135422-S158', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":158,\"student_name\":\"PULLURI PRAVANYA\",\"course\":\"Sewing Machine Operator\",\"exam_id\":68}', 73, '2026-04-30 08:24:22'),
(82, 7, 'redemption', 300.00, 300.00, 'completed', 'ENROLL-20260430141718-S159', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":159,\"student_name\":\"PULLURI SOUJANYA\",\"course\":\"Sewing Machine Operator\",\"exam_id\":69}', 73, '2026-04-30 08:47:18'),
(83, 7, 'redemption', 200.00, 100.00, 'completed', 'ENROLL-20260501083939-S156', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":156,\"student_name\":\"POTHARAJU MANEENDRA\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":70}', 73, '2026-05-01 03:09:39'),
(84, 8, 'recharge', 1000.00, 1100.00, 'completed', 'WR_20260501111401_2811', '{\"source\":\"cashfree\",\"order_id\":\"WR_20260501111401_2811\",\"cf_order_id\":5853141948,\"payment_method\":null}', 93, '2026-05-01 05:44:47'),
(85, 8, 'adjustment', 1000.00, 2100.00, 'completed', 'ADJ-8F95E7', '{\"direction\":\"credit\",\"note\":\"Bonus\",\"performed_by\":1}', 1, '2026-05-01 06:09:30'),
(86, 1, 'redemption', 200.00, 1250.00, 'completed', 'ENROLL-20260501163133-S274', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":274,\"student_name\":\"Shanigarapu Akshay Kumar\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":71}', 2, '2026-05-01 11:01:33'),
(87, 1, 'redemption', 200.00, 1050.00, 'completed', 'ENROLL-20260502172348-S70', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":70,\"student_name\":\"Shagufta Firdous\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":72}', 2, '2026-05-02 11:53:48'),
(88, 8, 'redemption', 200.00, 1900.00, 'completed', 'ENROLL-20260503115028-S154', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":154,\"student_name\":\"POTHARAJU RUTHWIK\",\"course\":\"Diploma in Computer Application (DCA)\",\"exam_id\":73}', 93, '2026-05-03 06:20:28'),
(89, 1, 'redemption', 200.00, 850.00, 'completed', 'ENROLL-20260511141021-S126', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":126,\"student_name\":\"Godikekar Saxen\",\"course\":\"Diploma in Computer Application (DCA)\",\"exam_id\":74}', 2, '2026-05-11 08:40:21'),
(90, 2, 'redemption', 200.00, 300.00, 'completed', 'ENROLL-20260512113139-S470', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":470,\"student_name\":\"GADUPU HARINI\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":75}', 46, '2026-05-12 06:01:39'),
(91, 2, 'recharge', 300.00, 600.00, 'completed', 'WR_20260512114323_7230', '{\"source\":\"cashfree\",\"order_id\":\"WR_20260512114323_7230\",\"cf_order_id\":5937971741,\"payment_method\":null}', 46, '2026-05-12 06:14:33'),
(92, 8, 'redemption', 200.00, 1700.00, 'completed', 'ENROLL-20260512123402-S473', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":473,\"student_name\":\"ISRAA UDDIN\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":76}', 93, '2026-05-12 07:04:02'),
(93, 8, 'redemption', 200.00, 1500.00, 'completed', 'ENROLL-20260514134553-S345', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":345,\"student_name\":\"SHANIGARAPU RAJESHWARI\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":77}', 93, '2026-05-14 08:15:53'),
(94, 8, 'redemption', 200.00, 1300.00, 'completed', 'ENROLL-20260514134622-S344', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":344,\"student_name\":\"ATTINENI NAGALATHA\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":78}', 93, '2026-05-14 08:16:22'),
(95, 8, 'redemption', 200.00, 1100.00, 'completed', 'ENROLL-20260514134716-S342', '{\"reason\":\"Exam enrollment deduction\",\"student_id\":342,\"student_name\":\"ATTINENI RATHISHA\",\"course\":\"Post Graduate Diploma in Computer Application (PGDCA)\",\"exam_id\":79}', 93, '2026-05-14 08:17:16');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_years`
--
ALTER TABLE `academic_years`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_ay_franchise_year` (`franchise_id`,`academic_year`),
  ADD KEY `idx_ay_franchise_current` (`franchise_id`,`is_current`);

--
-- Indexes for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ai_governance_insights`
--
ALTER TABLE `ai_governance_insights`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ai_teacher_lesson_plans`
--
ALTER TABLE `ai_teacher_lesson_plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ai_timetable_schedules`
--
ALTER TABLE `ai_timetable_schedules`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `alumni_venture_contributions`
--
ALTER TABLE `alumni_venture_contributions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `assignment_questions`
--
ALTER TABLE `assignment_questions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_date` (`attendance_date`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `biometric_id` (`biometric_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `punch_time` (`punch_time`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_scope` (`franchise_id`,`module_name`,`created_at`),
  ADD KEY `idx_audit_entity` (`franchise_id`,`entity_name`,`entity_id`);

--
-- Indexes for table `batch_students`
--
ALTER TABLE `batch_students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_batch_student` (`batch_id`,`student_id`),
  ADD KEY `idx_bs_student` (`student_id`),
  ADD KEY `idx_bs_batch` (`batch_id`);

--
-- Indexes for table `biometric_raw_logs`
--
ALTER TABLE `biometric_raw_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `blockchain_credentials`
--
ALTER TABLE `blockchain_credentials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `branch_authorized_certificates`
--
ALTER TABLE `branch_authorized_certificates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bac_franchise` (`franchise_id`),
  ADD KEY `idx_bac_active` (`franchise_id`,`is_active`);

--
-- Indexes for table `brand_sentiment_logs`
--
ALTER TABLE `brand_sentiment_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `campus_space_utilization_logs`
--
ALTER TABLE `campus_space_utilization_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `campus_vr_metadata`
--
ALTER TABLE `campus_vr_metadata`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_class_title` (`franchise_id`,`title`),
  ADD KEY `idx_class_franchise_active` (`franchise_id`,`is_active`);

--
-- Indexes for table `class_subjects`
--
ALTER TABLE `class_subjects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_class` (`class_id`),
  ADD KEY `idx_subject` (`subject_id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `contact_inquiries`
--
ALTER TABLE `contact_inquiries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_school_id` (`school_id`);

--
-- Indexes for table `course_materials`
--
ALTER TABLE `course_materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_course_materials_course` (`course_id`);

--
-- Indexes for table `course_material_activity`
--
ALTER TABLE `course_material_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_material_activity` (`material_id`);

--
-- Indexes for table `course_questions`
--
ALTER TABLE `course_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_questions_course` (`course_id`),
  ADD KEY `idx_subject` (`subject_id`);

--
-- Indexes for table `course_sections`
--
ALTER TABLE `course_sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_course` (`course_id`),
  ADD KEY `idx_section` (`section_id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `course_subjects`
--
ALTER TABLE `course_subjects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_course_order` (`course_id`,`order_index`);

--
-- Indexes for table `curriculum_adaptation_logs`
--
ALTER TABLE `curriculum_adaptation_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `deep_audit_trails`
--
ALTER TABLE `deep_audit_trails`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `digital_id_access_logs`
--
ALTER TABLE `digital_id_access_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `edtech_api_gateway_logs`
--
ALTER TABLE `edtech_api_gateway_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exam_marks`
--
ALTER TABLE `exam_marks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_schedule` (`exam_schedule_id`),
  ADD KEY `idx_student` (`student_id`);

--
-- Indexes for table `exam_papers`
--
ALTER TABLE `exam_papers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_exam_papers_course` (`course_id`);

--
-- Indexes for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`),
  ADD KEY `idx_exam_type` (`exam_type_id`),
  ADD KEY `idx_class` (`class_id`);

--
-- Indexes for table `exam_subject_marks`
--
ALTER TABLE `exam_subject_marks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_result_subject` (`exam_result_id`,`subject_id`),
  ADD KEY `fk_subject_marks_subject` (`subject_id`),
  ADD KEY `idx_result` (`exam_result_id`);

--
-- Indexes for table `exam_types`
--
ALTER TABLE `exam_types`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `fee_adjustments`
--
ALTER TABLE `fee_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_fa_student` (`franchise_id`,`academic_year`,`student_id`),
  ADD KEY `idx_fa_type` (`franchise_id`,`adjustment_type`);

--
-- Indexes for table `fee_categories`
--
ALTER TABLE `fee_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`),
  ADD KEY `idx_fc_franchise_year` (`franchise_id`,`academic_year`);

--
-- Indexes for table `fee_discounts`
--
ALTER TABLE `fee_discounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_fd_student` (`franchise_id`,`academic_year`,`student_id`),
  ADD KEY `idx_fd_status` (`franchise_id`,`status`);

--
-- Indexes for table `fee_payments`
--
ALTER TABLE `fee_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `fee_receipts`
--
ALTER TABLE `fee_receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_receipt_no` (`franchise_id`,`receipt_no`),
  ADD KEY `idx_receipt_student_date` (`franchise_id`,`student_id`,`receipt_date`),
  ADD KEY `idx_receipt_year_status` (`franchise_id`,`academic_year`,`posting_status`),
  ADD KEY `idx_franchise_year_date_status` (`franchise_id`,`academic_year`,`receipt_date`,`posting_status`),
  ADD KEY `idx_franchise_student_date` (`franchise_id`,`student_id`,`receipt_date`),
  ADD KEY `idx_franchise_mode_date` (`franchise_id`,`payment_mode`,`receipt_date`);

--
-- Indexes for table `fee_receipt_settings`
--
ALTER TABLE `fee_receipt_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_fee_receipt_settings_franchise` (`franchise_id`);

--
-- Indexes for table `fee_recovery_ai_logs`
--
ALTER TABLE `fee_recovery_ai_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `fee_structures`
--
ALTER TABLE `fee_structures`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_fs_scope` (`franchise_id`,`academic_year`,`class_id`,`section_id`),
  ADD KEY `idx_fs_category` (`franchise_id`,`fee_category_id`,`is_active`);

--
-- Indexes for table `fee_transactions`
--
ALTER TABLE `fee_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ft_student` (`franchise_id`,`academic_year`,`student_id`),
  ADD KEY `idx_ft_date_type` (`franchise_id`,`transaction_date`,`transaction_type`),
  ADD KEY `idx_ft_plan` (`franchise_id`,`student_fee_plan_id`),
  ADD KEY `idx_ft_receipt` (`franchise_id`,`receipt_id`),
  ADD KEY `idx_ft_franchise_year_type_date` (`franchise_id`,`academic_year`,`transaction_type`,`transaction_date`),
  ADD KEY `idx_ft_franchise_year_student_type` (`franchise_id`,`academic_year`,`student_id`,`transaction_type`),
  ADD KEY `idx_ft_franchise_receipt` (`franchise_id`,`receipt_id`);

--
-- Indexes for table `financial_forecasts`
--
ALTER TABLE `financial_forecasts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `franchise_applications`
--
ALTER TABLE `franchise_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `application_number` (`application_number`),
  ADD KEY `idx_application_number` (`application_number`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_state` (`state`);

--
-- Indexes for table `franchise_application_logs`
--
ALTER TABLE `franchise_application_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_application` (`application_id`);

--
-- Indexes for table `franchise_course_prices`
--
ALTER TABLE `franchise_course_prices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_franchise_course` (`franchise_id`,`course_id`),
  ADD KEY `idx_course` (`course_id`),
  ADD KEY `idx_franchise` (`franchise_id`);

--
-- Indexes for table `franchise_enquiries`
--
ALTER TABLE `franchise_enquiries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `franchise_erp_settings`
--
ALTER TABLE `franchise_erp_settings`
  ADD PRIMARY KEY (`franchise_id`);

--
-- Indexes for table `franchise_growth_simulations`
--
ALTER TABLE `franchise_growth_simulations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `franchise_payments`
--
ALTER TABLE `franchise_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_application` (`application_number`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `franchise_student_tuition`
--
ALTER TABLE `franchise_student_tuition`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_franchise_student` (`franchise_id`,`student_id`),
  ADD KEY `idx_franchise` (`franchise_id`);

--
-- Indexes for table `franchise_tuition_payments`
--
ALTER TABLE `franchise_tuition_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_franchise_student` (`franchise_id`,`student_id`),
  ADD KEY `idx_payment_date` (`payment_date`);

--
-- Indexes for table `front_office_enquiries`
--
ALTER TABLE `front_office_enquiries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `front_office_visitors`
--
ALTER TABLE `front_office_visitors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `galactic_governance_config`
--
ALTER TABLE `galactic_governance_config`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `global_benchmarking_stats`
--
ALTER TABLE `global_benchmarking_stats`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hostel_allotment`
--
ALTER TABLE `hostel_allotment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_room` (`room_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `hostel_rooms`
--
ALTER TABLE `hostel_rooms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `installment_templates`
--
ALTER TABLE `installment_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_installment_template` (`franchise_id`,`academic_year`,`name`),
  ADD KEY `idx_it_franchise_year_active` (`franchise_id`,`academic_year`,`is_active`);

--
-- Indexes for table `installment_template_lines`
--
ALTER TABLE `installment_template_lines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_it_line` (`template_id`,`installment_no`),
  ADD KEY `idx_itl_franchise_template` (`franchise_id`,`template_id`);

--
-- Indexes for table `institutional_budgets`
--
ALTER TABLE `institutional_budgets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `institutional_emergency_alerts`
--
ALTER TABLE `institutional_emergency_alerts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `institutional_knowledge_nodes`
--
ALTER TABLE `institutional_knowledge_nodes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `iot_energy_logs`
--
ALTER TABLE `iot_energy_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `issued_certificates`
--
ALTER TABLE `issued_certificates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `certificate_no` (`certificate_no`),
  ADD KEY `idx_school` (`school_id`),
  ADD KEY `idx_student` (`student_id`);

--
-- Indexes for table `library_books`
--
ALTER TABLE `library_books`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `library_book_issues`
--
ALTER TABLE `library_book_issues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_lib_issues_school_status` (`school_id`,`status`),
  ADD KEY `idx_lib_issues_book` (`book_id`),
  ADD KEY `idx_lib_issues_member` (`member_type`,`member_id`);

--
-- Indexes for table `library_issue`
--
ALTER TABLE `library_issue`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_book` (`book_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payment_modes`
--
ALTER TABLE `payment_modes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_payment_mode` (`franchise_id`,`code`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_permission_code` (`permission_code`);

--
-- Indexes for table `quantum_financial_ledger`
--
ALTER TABLE `quantum_financial_ledger`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_role_code` (`franchise_id`,`role_code`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_role_permission` (`franchise_id`,`role_id`,`permission_id`);

--
-- Indexes for table `saas_billing_transactions`
--
ALTER TABLE `saas_billing_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_saas_billing_org_status` (`organization_id`,`status`),
  ADD KEY `idx_saas_billing_type` (`transaction_type`,`billing_type`),
  ADD KEY `idx_saas_billing_reference` (`reference_no`),
  ADD KEY `idx_saas_billing_period` (`period_starts_at`,`period_ends_at`);

--
-- Indexes for table `saas_demo_leads`
--
ALTER TABLE `saas_demo_leads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_saas_demo_leads_created` (`created_at`),
  ADD KEY `idx_saas_demo_leads_email` (`email`),
  ADD KEY `idx_demo_leads_status` (`status`),
  ADD KEY `idx_demo_leads_org` (`saas_organization_id`);

--
-- Indexes for table `saas_organizations`
--
ALTER TABLE `saas_organizations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_saas_org_code` (`org_code`),
  ADD KEY `idx_saas_org_status` (`status`),
  ADD KEY `idx_saas_org_lead` (`source_demo_lead_id`),
  ADD KEY `idx_saas_org_franchise` (`franchise_application_id`),
  ADD KEY `idx_saas_org_school` (`school_id`);

--
-- Indexes for table `saas_org_audit_log`
--
ALTER TABLE `saas_org_audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_saas_audit_org` (`organization_id`),
  ADD KEY `idx_saas_audit_created` (`created_at`);

--
-- Indexes for table `saas_plans`
--
ALTER TABLE `saas_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_saas_plans_plan_code` (`plan_code`),
  ADD KEY `idx_saas_plans_status` (`status`);

--
-- Indexes for table `salary_payments`
--
ALTER TABLE `salary_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_staff` (`staff_id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `satellite_branch_sync`
--
ALTER TABLE `satellite_branch_sync`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `scholarship_eligibility_logs`
--
ALTER TABLE `scholarship_eligibility_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `schools`
--
ALTER TABLE `schools`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `school_code` (`school_code`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `school_books`
--
ALTER TABLE `school_books`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_books_school` (`school_id`),
  ADD KEY `idx_school_books_title` (`book_title`(191));

--
-- Indexes for table `school_finance`
--
ALTER TABLE `school_finance`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `school_inventory`
--
ALTER TABLE `school_inventory`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `school_routines`
--
ALTER TABLE `school_routines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_routines_school` (`school_id`),
  ADD KEY `idx_school_routines_teacher_day` (`teacher_id`,`day_of_week`);

--
-- Indexes for table `school_sections`
--
ALTER TABLE `school_sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `school_subjects`
--
ALTER TABLE `school_subjects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_section_title` (`franchise_id`,`class_id`,`title`),
  ADD KEY `idx_section_franchise_class` (`franchise_id`,`class_id`);

--
-- Indexes for table `security_activity_logs`
--
ALTER TABLE `security_activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_security_action` (`action`),
  ADD KEY `idx_security_user` (`user_id`);

--
-- Indexes for table `self_healing_logs`
--
ALTER TABLE `self_healing_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `singularity_autopilot_config`
--
ALTER TABLE `singularity_autopilot_config`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `smart_procurement_requests`
--
ALTER TABLE `smart_procurement_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_staff_date` (`staff_id`,`attendance_date`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `staff_retention_risk_logs`
--
ALTER TABLE `staff_retention_risk_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_id` (`school_id`);

--
-- Indexes for table `student_attendance`
--
ALTER TABLE `student_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`student_id`,`course_id`,`attendance_date`),
  ADD KEY `idx_attendance_report` (`student_id`,`attendance_date`);

--
-- Indexes for table `student_batches`
--
ALTER TABLE `student_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_franchise_batch_name` (`franchise_id`,`name`),
  ADD KEY `idx_franchise` (`franchise_id`),
  ADD KEY `idx_school_id` (`school_id`);

--
-- Indexes for table `student_batch_memberships`
--
ALTER TABLE `student_batch_memberships`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_fr_student_batch` (`franchise_id`,`student_id`,`batch_id`),
  ADD KEY `idx_batch` (`batch_id`),
  ADD KEY `idx_student` (`student_id`),
  ADD KEY `idx_franchise` (`franchise_id`);

--
-- Indexes for table `student_behavioral_profiles`
--
ALTER TABLE `student_behavioral_profiles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_certificates`
--
ALTER TABLE `student_certificates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_certificate_number` (`certificate_number`),
  ADD UNIQUE KEY `certificate_number` (`certificate_number`),
  ADD UNIQUE KEY `unique_serial_number` (`serial_number`),
  ADD KEY `idx_student_certificate_student` (`student_id`),
  ADD KEY `idx_student_certificate_course` (`course_id`),
  ADD KEY `idx_school_id` (`school_id`);

--
-- Indexes for table `student_enquiries`
--
ALTER TABLE `student_enquiries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `franchise_id` (`franchise_id`),
  ADD KEY `mobile_number` (`mobile_number`),
  ADD KEY `idx_school_id` (`school_id`);

--
-- Indexes for table `student_exam_attempts`
--
ALTER TABLE `student_exam_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_attempt_student` (`student_id`),
  ADD KEY `fk_attempt_result` (`exam_result_id`),
  ADD KEY `fk_attempt_paper` (`exam_paper_id`);

--
-- Indexes for table `student_exam_results`
--
ALTER TABLE `student_exam_results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_student_exam_student` (`student_id`),
  ADD KEY `idx_student_exam_course` (`course_id`),
  ADD KEY `idx_student_exam_paper` (`exam_paper_id`),
  ADD KEY `idx_school_id` (`school_id`);

--
-- Indexes for table `student_fee_installments`
--
ALTER TABLE `student_fee_installments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_fee_plans`
--
ALTER TABLE `student_fee_plans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sfp_student` (`franchise_id`,`academic_year`,`student_id`),
  ADD KEY `idx_sfp_class_section` (`franchise_id`,`academic_year`,`class_id`,`section_id`),
  ADD KEY `idx_sfp_due_status` (`franchise_id`,`due_date`,`status`),
  ADD KEY `idx_sfp_franchise_year_class_section` (`franchise_id`,`academic_year`,`class_id`,`section_id`),
  ADD KEY `idx_sfp_franchise_year_student` (`franchise_id`,`academic_year`,`student_id`);

--
-- Indexes for table `student_gamification_xp`
--
ALTER TABLE `student_gamification_xp`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_submissions`
--
ALTER TABLE `student_submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school_id` (`school_id`);

--
-- Indexes for table `student_wellness_assessments`
--
ALTER TABLE `student_wellness_assessments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `idx_key` (`setting_key`),
  ADD KEY `idx_category` (`category`);

--
-- Indexes for table `transport_routes`
--
ALTER TABLE `transport_routes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`),
  ADD KEY `idx_vehicle` (`vehicle_id`);

--
-- Indexes for table `transport_vehicles`
--
ALTER TABLE `transport_vehicles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_school` (`school_id`);

--
-- Indexes for table `ultimate_kpi_ledger`
--
ALTER TABLE `ultimate_kpi_ledger`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_school_id` (`school_id`);

--
-- Indexes for table `wallet_accounts`
--
ALTER TABLE `wallet_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_wallet_franchise` (`franchise_id`),
  ADD KEY `idx_school_id` (`school_id`);

--
-- Indexes for table `wallet_audit_logs`
--
ALTER TABLE `wallet_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_wallet_audit_wallet` (`wallet_id`);

--
-- Indexes for table `wallet_recharges`
--
ALTER TABLE `wallet_recharges`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_cashfree_order` (`cashfree_order_id`),
  ADD KEY `fk_wallet_recharge_wallet` (`wallet_id`);

--
-- Indexes for table `wallet_redemptions`
--
ALTER TABLE `wallet_redemptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_wallet_redemption_wallet` (`wallet_id`),
  ADD KEY `fk_wallet_redemption_course` (`course_id`);

--
-- Indexes for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_wallet_tx_wallet` (`wallet_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_years`
--
ALTER TABLE `academic_years`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `ai_governance_insights`
--
ALTER TABLE `ai_governance_insights`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_teacher_lesson_plans`
--
ALTER TABLE `ai_teacher_lesson_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_timetable_schedules`
--
ALTER TABLE `ai_timetable_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `alumni_venture_contributions`
--
ALTER TABLE `alumni_venture_contributions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `assignment_questions`
--
ALTER TABLE `assignment_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `batch_students`
--
ALTER TABLE `batch_students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4211;

--
-- AUTO_INCREMENT for table `biometric_raw_logs`
--
ALTER TABLE `biometric_raw_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blockchain_credentials`
--
ALTER TABLE `blockchain_credentials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `branch_authorized_certificates`
--
ALTER TABLE `branch_authorized_certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `brand_sentiment_logs`
--
ALTER TABLE `brand_sentiment_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `campus_space_utilization_logs`
--
ALTER TABLE `campus_space_utilization_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `campus_vr_metadata`
--
ALTER TABLE `campus_vr_metadata`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `class_subjects`
--
ALTER TABLE `class_subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contact_inquiries`
--
ALTER TABLE `contact_inquiries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `course_materials`
--
ALTER TABLE `course_materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_material_activity`
--
ALTER TABLE `course_material_activity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_questions`
--
ALTER TABLE `course_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=705;

--
-- AUTO_INCREMENT for table `course_sections`
--
ALTER TABLE `course_sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_subjects`
--
ALTER TABLE `course_subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `curriculum_adaptation_logs`
--
ALTER TABLE `curriculum_adaptation_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `deep_audit_trails`
--
ALTER TABLE `deep_audit_trails`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `digital_id_access_logs`
--
ALTER TABLE `digital_id_access_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `edtech_api_gateway_logs`
--
ALTER TABLE `edtech_api_gateway_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_marks`
--
ALTER TABLE `exam_marks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_papers`
--
ALTER TABLE `exam_papers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_subject_marks`
--
ALTER TABLE `exam_subject_marks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT for table `exam_types`
--
ALTER TABLE `exam_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `fee_adjustments`
--
ALTER TABLE `fee_adjustments`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fee_categories`
--
ALTER TABLE `fee_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `fee_discounts`
--
ALTER TABLE `fee_discounts`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fee_payments`
--
ALTER TABLE `fee_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fee_receipts`
--
ALTER TABLE `fee_receipts`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `fee_receipt_settings`
--
ALTER TABLE `fee_receipt_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fee_recovery_ai_logs`
--
ALTER TABLE `fee_recovery_ai_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fee_structures`
--
ALTER TABLE `fee_structures`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fee_transactions`
--
ALTER TABLE `fee_transactions`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `financial_forecasts`
--
ALTER TABLE `financial_forecasts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `franchise_applications`
--
ALTER TABLE `franchise_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `franchise_application_logs`
--
ALTER TABLE `franchise_application_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `franchise_course_prices`
--
ALTER TABLE `franchise_course_prices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `franchise_enquiries`
--
ALTER TABLE `franchise_enquiries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `franchise_growth_simulations`
--
ALTER TABLE `franchise_growth_simulations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `franchise_payments`
--
ALTER TABLE `franchise_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `franchise_student_tuition`
--
ALTER TABLE `franchise_student_tuition`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=86;

--
-- AUTO_INCREMENT for table `franchise_tuition_payments`
--
ALTER TABLE `franchise_tuition_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=148;

--
-- AUTO_INCREMENT for table `front_office_enquiries`
--
ALTER TABLE `front_office_enquiries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `front_office_visitors`
--
ALTER TABLE `front_office_visitors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `galactic_governance_config`
--
ALTER TABLE `galactic_governance_config`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `global_benchmarking_stats`
--
ALTER TABLE `global_benchmarking_stats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hostel_allotment`
--
ALTER TABLE `hostel_allotment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hostel_rooms`
--
ALTER TABLE `hostel_rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `installment_templates`
--
ALTER TABLE `installment_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `installment_template_lines`
--
ALTER TABLE `installment_template_lines`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `institutional_budgets`
--
ALTER TABLE `institutional_budgets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `institutional_emergency_alerts`
--
ALTER TABLE `institutional_emergency_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `institutional_knowledge_nodes`
--
ALTER TABLE `institutional_knowledge_nodes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `iot_energy_logs`
--
ALTER TABLE `iot_energy_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `issued_certificates`
--
ALTER TABLE `issued_certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `library_books`
--
ALTER TABLE `library_books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `library_book_issues`
--
ALTER TABLE `library_book_issues`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `library_issue`
--
ALTER TABLE `library_issue`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notification_logs`
--
ALTER TABLE `notification_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_modes`
--
ALTER TABLE `payment_modes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quantum_financial_ledger`
--
ALTER TABLE `quantum_financial_ledger`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `role_permissions`
--
ALTER TABLE `role_permissions`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `saas_billing_transactions`
--
ALTER TABLE `saas_billing_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `saas_demo_leads`
--
ALTER TABLE `saas_demo_leads`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `saas_organizations`
--
ALTER TABLE `saas_organizations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `saas_org_audit_log`
--
ALTER TABLE `saas_org_audit_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `saas_plans`
--
ALTER TABLE `saas_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `salary_payments`
--
ALTER TABLE `salary_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `satellite_branch_sync`
--
ALTER TABLE `satellite_branch_sync`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `scholarship_eligibility_logs`
--
ALTER TABLE `scholarship_eligibility_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `schools`
--
ALTER TABLE `schools`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `school_books`
--
ALTER TABLE `school_books`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `school_finance`
--
ALTER TABLE `school_finance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `school_inventory`
--
ALTER TABLE `school_inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `school_routines`
--
ALTER TABLE `school_routines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `school_sections`
--
ALTER TABLE `school_sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `school_subjects`
--
ALTER TABLE `school_subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `security_activity_logs`
--
ALTER TABLE `security_activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=590;

--
-- AUTO_INCREMENT for table `self_healing_logs`
--
ALTER TABLE `self_healing_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `singularity_autopilot_config`
--
ALTER TABLE `singularity_autopilot_config`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `smart_procurement_requests`
--
ALTER TABLE `smart_procurement_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `staff_retention_risk_logs`
--
ALTER TABLE `staff_retention_risk_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=521;

--
-- AUTO_INCREMENT for table `student_attendance`
--
ALTER TABLE `student_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `student_batches`
--
ALTER TABLE `student_batches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `student_batch_memberships`
--
ALTER TABLE `student_batch_memberships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=102;

--
-- AUTO_INCREMENT for table `student_behavioral_profiles`
--
ALTER TABLE `student_behavioral_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_certificates`
--
ALTER TABLE `student_certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT for table `student_enquiries`
--
ALTER TABLE `student_enquiries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_exam_attempts`
--
ALTER TABLE `student_exam_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `student_exam_results`
--
ALTER TABLE `student_exam_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;

--
-- AUTO_INCREMENT for table `student_fee_installments`
--
ALTER TABLE `student_fee_installments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=127;

--
-- AUTO_INCREMENT for table `student_fee_plans`
--
ALTER TABLE `student_fee_plans`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_gamification_xp`
--
ALTER TABLE `student_gamification_xp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_submissions`
--
ALTER TABLE `student_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `student_wellness_assessments`
--
ALTER TABLE `student_wellness_assessments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=135;

--
-- AUTO_INCREMENT for table `transport_routes`
--
ALTER TABLE `transport_routes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transport_vehicles`
--
ALTER TABLE `transport_vehicles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ultimate_kpi_ledger`
--
ALTER TABLE `ultimate_kpi_ledger`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=535;

--
-- AUTO_INCREMENT for table `wallet_accounts`
--
ALTER TABLE `wallet_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `wallet_audit_logs`
--
ALTER TABLE `wallet_audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `wallet_recharges`
--
ALTER TABLE `wallet_recharges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `wallet_redemptions`
--
ALTER TABLE `wallet_redemptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=96;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `branch_authorized_certificates`
--
ALTER TABLE `branch_authorized_certificates`
  ADD CONSTRAINT `fk_bac_franchise` FOREIGN KEY (`franchise_id`) REFERENCES `franchise_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `course_materials`
--
ALTER TABLE `course_materials`
  ADD CONSTRAINT `fk_course_materials_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `course_material_activity`
--
ALTER TABLE `course_material_activity`
  ADD CONSTRAINT `fk_material_activity` FOREIGN KEY (`material_id`) REFERENCES `course_materials` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `course_questions`
--
ALTER TABLE `course_questions`
  ADD CONSTRAINT `fk_questions_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_questions_subject` FOREIGN KEY (`subject_id`) REFERENCES `course_subjects` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `course_subjects`
--
ALTER TABLE `course_subjects`
  ADD CONSTRAINT `fk_subjects_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_papers`
--
ALTER TABLE `exam_papers`
  ADD CONSTRAINT `fk_exam_papers_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `exam_subject_marks`
--
ALTER TABLE `exam_subject_marks`
  ADD CONSTRAINT `fk_subject_marks_result` FOREIGN KEY (`exam_result_id`) REFERENCES `student_exam_results` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_subject_marks_subject` FOREIGN KEY (`subject_id`) REFERENCES `course_subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `franchise_application_logs`
--
ALTER TABLE `franchise_application_logs`
  ADD CONSTRAINT `franchise_application_logs_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `franchise_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `library_book_issues`
--
ALTER TABLE `library_book_issues`
  ADD CONSTRAINT `fk_lib_issues_book` FOREIGN KEY (`book_id`) REFERENCES `school_books` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `student_certificates`
--
ALTER TABLE `student_certificates`
  ADD CONSTRAINT `fk_student_certificate_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_student_certificate_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_exam_attempts`
--
ALTER TABLE `student_exam_attempts`
  ADD CONSTRAINT `fk_attempt_paper` FOREIGN KEY (`exam_paper_id`) REFERENCES `exam_papers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_attempt_result` FOREIGN KEY (`exam_result_id`) REFERENCES `student_exam_results` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_attempt_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_exam_results`
--
ALTER TABLE `student_exam_results`
  ADD CONSTRAINT `fk_student_exam_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_student_exam_paper` FOREIGN KEY (`exam_paper_id`) REFERENCES `exam_papers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_student_exam_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wallet_accounts`
--
ALTER TABLE `wallet_accounts`
  ADD CONSTRAINT `fk_wallet_franchise` FOREIGN KEY (`franchise_id`) REFERENCES `franchise_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wallet_audit_logs`
--
ALTER TABLE `wallet_audit_logs`
  ADD CONSTRAINT `fk_wallet_audit_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallet_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wallet_recharges`
--
ALTER TABLE `wallet_recharges`
  ADD CONSTRAINT `fk_wallet_recharge_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallet_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wallet_redemptions`
--
ALTER TABLE `wallet_redemptions`
  ADD CONSTRAINT `fk_wallet_redemption_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_wallet_redemption_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallet_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD CONSTRAINT `fk_wallet_tx_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallet_accounts` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
