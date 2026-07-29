-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jul 21, 2026 at 05:45 AM
-- Server version: 11.8.8-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u883605783_vibecrm`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `username` VARCHAR(100) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Present'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_contact_meta`
--

CREATE TABLE `chat_contact_meta` (
  `owner_id` int(11) NOT NULL,
  `contact_id` int(11) NOT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_files`
--

CREATE TABLE `chat_files` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `message_id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_type` varchar(50) NOT NULL,
  `file_size` bigint(20) UNSIGNED DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_groups`
--

CREATE TABLE `chat_groups` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_by` int(11) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_group_members`
--

CREATE TABLE `chat_group_members` (
  `group_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` timestamp NULL DEFAULT current_timestamp(),
  `last_read_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_preferences`
--

CREATE TABLE `chat_preferences` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `contact_id` int(11) NOT NULL,
  `is_group` tinyint(1) DEFAULT 0,
  `is_pinned` tinyint(1) DEFAULT 0,
  `pinned_at` timestamp NULL DEFAULT NULL,
  `is_muted` tinyint(1) DEFAULT 0,
  `mute_until` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `emails`
--

CREATE TABLE `emails` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `receiver_email` varchar(255) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `body` text DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `sent_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

CREATE TABLE `email_logs` (
  `id` int(11) NOT NULL,
  `sent_by` int(11) NOT NULL,
  `to_name` varchar(100) NOT NULL,
  `to_email` varchar(100) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `status` enum('Sent','Failed') DEFAULT 'Failed',
  `sent_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_templates`
--

CREATE TABLE `email_templates` (
  `id` int(11) NOT NULL,
  `designation` varchar(100) NOT NULL,
  `email_type` varchar(50) NOT NULL,
  `subject_line` varchar(255) NOT NULL,
  `template_body` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_emails`
--

CREATE TABLE `employee_emails` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `department` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hr_candidates`
--

CREATE TABLE `hr_candidates` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leads`
--

CREATE TABLE `leads` (
  `id` int(11) NOT NULL,
  `company_name` varchar(150) NOT NULL,
  `person_name` varchar(150) NOT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `website` varchar(150) DEFAULT NULL,
  `followup` datetime DEFAULT NULL,
  `meeting_datetime` datetime DEFAULT NULL,
  `meeting_address` text DEFAULT NULL,
  `status` enum('pending','running','confirm','dead') NOT NULL DEFAULT 'pending',
  `meeting_status` varchar(50) DEFAULT 'Pending',
  `call_status` varchar(50) DEFAULT 'Call Not Received',
  `note` text DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `created_by` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leads`
--

INSERT INTO `leads` (`id`, `company_name`, `person_name`, `mobile`, `email`, `website`, `followup`, `meeting_datetime`, `meeting_address`, `status`, `note`, `remarks`, `assigned_to`, `created_by`, `created_at`) VALUES
(2, 'mahavir equipment', 'sachin panchal', '8320151919', '', '', '2026-05-06 17:00:00', '2026-04-14 17:59:00', 'Kailash Industrial Estate, 4/36, near Madhuvan Garden, near Panchal Vadi, Soni ni chali, Virat Nagar, Odhav, Ahmedabad, Gujarat 382415', 'running', 'meeting done, 2 may call and after than online meeting', '', 65, '65', '2026-05-01 06:47:17'),
(3, 'VK engineering', 'vinit mistry', '9998567342', '', '', '2026-05-02 11:11:00', '2026-04-23 14:30:00', 'odhav', 'running', 'meeting done,and 8 may client response me', '', 65, '65', '2026-05-01 09:00:40'),
(4, 'JP Consultantancy', 'Jignesh mevada', '9427277361', '', '', '2026-05-08 15:00:00', '2026-04-17 15:30:00', 'A-525, 5th floor, Ananta Square, Vasant Vihar 2, Opp. 108 GVK Emri, Nava Naroda, Ahmedabad-382330', 'running', '', 'meeting done and 7 may follow call and negotiate and interested in website', 65, '65', '2026-05-04 07:05:58'),
(5, 'Electrolights', 'Apurva mistry', '9099923905', '', '', '2026-06-17 12:00:00', '2026-05-04 15:00:00', 'FL-1 First | shapath - IV | opp. karnavati club S.G highway | ahmedabad - 380051', 'pending', 'today online meeting schedule, and 13 may physical meeting( 5pm after) and send proposal, quotation', 'Today online meeting 12 pm demo present', 65, '65', '2026-05-04 07:09:38'),
(6, 'Ahmedabad driving services', '', '97265 85975', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(7, 'OM krishna plast', '', '95101 85405', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(8, 'saheb tours and travels', '', '91571 80570', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(9, 'zain tours and travel', 'zain shipa', '6355247892', '', '', NULL, NULL, '', 'dead', '', '', 65, NULL, '2026-05-05 05:34:53'),
(10, 'AI Gov.', '', '8296735934', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(11, 'Riya fashion', '', '9824351224', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(12, 'K K design', '', '9723738964', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(13, 'wardrobe by Ankita Mheta', '', '9825464098', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(14, 'AVJ startdom india', '', '7227887088', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(15, 'Selves Furniture Concept', '', '9558443901', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(16, 'Nirav Travels Agency', '', '9925603043', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(17, 'Shivam transfer', '', '8830246855', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(18, 'TJarch Design Studio', '', '8469762054', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(19, 'A one gold', '', '70466 56283', '', '', NULL, NULL, '', 'confirm', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(20, 'MEDSERVE PHARMACY', '', '99096 24241', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(22, 'PANCHAL INTERIOR', '', '8128984472', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(24, 'SHV EVENT', '', '9724445775', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(25, 'Astha Events and Marketing Agency', '', '9924280787', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(26, 'mr. kashyap', '', '8296735934', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(27, 'Arti patel', '', '9930673593', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(28, 'INNOVATIQ ARCHITECTS', '', '9427272781', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(29, 'Smit Panchal Architects', '', '8460266393', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(30, 'Nirveen Interior Private Limited', '', '8485966852', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(32, 'STUDIO ANAND PATEL ARCHITECTS', '', '9265222498', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(33, 'DAK DESIGNS PVT. LTD.', '', '9374757400', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(34, 'Interionce Design Studio', '', '7778851950', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(35, 'Aishwaryam Filters', '', '9979512855', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(36, 'Iconic Beauty Saloon', '', '9510155450', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(37, 'DesignKaksh', '', '9408473496', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(38, 'Balaji interior', '', '7096904788', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(39, 'The Black Architects', '', '9904069234', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(40, 'KB ASSOCIATES', '', '9723456247', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(41, 'Rigved Design Studio I Best Interior', '', '8160756581', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(42, 'HomeArt Design Studio', '', '9510800213', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(43, 'RS Design Studio', '', '9033479425', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(44, 'Neha Interior', '', '8949674346', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(45, 'Decorous Visualisation Studio - Architectural Visualisation Studio', '', '9328345976', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(46, 'K B Real Estate', '', '7016003354', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(47, 'JD EVENTS & MANPOWER', '', '9228812380', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-05 05:34:53'),
(48, 'Samruddhi Pumps', 'Nirav Patel', '9687877922', '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 'naroda', 'running', '', '', 66, '66', '2026-05-05 05:43:32'),
(49, 'Asrology', 'vipul adecha', '9898404262', '', '', NULL, '2026-02-05 12:00:00', 'surendranagar', 'confirm', 'meeting done', 'meeting done, interested website', 65, '65', '2026-05-05 09:41:27'),
(50, 'Dr aditya doshi', 'aditya', '8320247033', '', '', '0000-00-00 00:00:00', '2025-11-25 15:00:00', 'B/1 kruti apartment opposite gulbai tekra passport office gujarat university ahmedabad', 'confirm', '', 'meeting done and video editing, carousel posst like social media marketing', 65, '65', '2026-05-05 09:59:01'),
(51, 'vishkha prajapati dmedo wellness pvt ltd', 'jitendra prajapati', '9425090490', '', '', '2026-05-05 15:40:00', '2025-09-04 11:00:00', 'varansi', 'dead', '', 'online meeting done', 65, '65', '2026-05-05 10:07:36'),
(52, 'Arbuda transport', 'dipak patel', '9824095556', '', '', NULL, '2025-08-20 15:39:00', 'rakhiyal ahmedabad', 'confirm', '', 'meeting done and transport CRM work', 65, '65', '2026-05-05 10:10:15'),
(53, 'ADM enterprise', 'mitesh sir', '9099543704', '', '', '2026-05-30 11:00:00', '2026-05-07 18:30:00', 'Ahmedabad', 'pending', '', '6-5-2026 meeting schedule evening and website interested time 5 to 7 pm, meeting done after follow up 30 may', 65, '65', '2026-05-06 07:05:02'),
(54, 'mahavir tours and travels', 'Ramesh makwana', '8849723893', '', '', '2026-05-07 09:00:00', NULL, 'Ahmedabad', 'pending', '', '7/6/26 meeting schedule and 8 to 9 am in meeting bcoz his son is 10 to 7 job timing', 65, '65', '2026-05-06 07:08:49'),
(55, 'New Pack chemical industries/aatma spiritual energy', 'dr vipin suthar', '9825994122', '', '', '2026-05-14 11:10:00', '2026-05-07 10:30:00', 'prahladnagar ahmedabad', 'pending', '', '7/5/26 meeting morning either evening and interested in website', 65, '65', '2026-05-06 09:55:57'),
(56, 'Rigved Design Studio I Best Interior', 'yash joshi', '8160756581', '', '', '2026-05-07 11:00:00', '0000-00-00 00:00:00', '11/139, Vidhyanagar Gate. No. 1 , Opp. Asopalav house, Near ITC Narmada, Satellite Ahmedabad - 380015', 'running', '', '', 66, '66', '2026-05-06 12:10:06'),
(57, 'JD RRS Design Studio', 'JD', '9909028131', '', '', '2026-05-07 23:00:00', '2026-05-06 11:45:00', 'Privilon, A-504, Iskcon Cross Rd, Vikram Nagar, Ahmedabad, Gujarat 380058', 'dead', '', 'meeting done', 66, '66', '2026-05-06 12:15:40'),
(58, 'Balaji interior', 'vijay sir', '7096904788', '', '', '2026-05-07 17:46:00', '2026-05-05 15:50:00', 'rajkot', 'running', '', '', 66, '66', '2026-05-06 12:17:06'),
(59, 'OTLOO REAL ESTATE LLP', 'CA Dhaval Padiya', '9099979712', '', '', '2026-05-08 11:23:00', '0000-00-00 00:00:00', 'Ahmedabad', 'running', '', '', 66, '66', '2026-05-08 05:54:10'),
(60, 'shri Ambica engg works', 'kashyap sir', '9898411431', '', '', '2026-05-18 11:30:00', '0000-00-00 00:00:00', 'opposite union bank, near indo vasc hospital, between usmanpura to vadaj, asharam road, ahmedabad', 'pending', '', 'next week ma meeting, 18 may this week and kashyap sir with meeting schedule and physical meet', 65, '65', '2026-05-12 11:05:20'),
(61, 'Arihant transport', 'abc', '9825076015', '', '', '0000-00-00 00:00:00', '2026-04-10 14:00:00', 'near vejalpur ahmedabad', 'dead', '', 'metting done but client says 4/5 days using your software after than create me', 65, '65', '2026-05-13 05:57:48'),
(62, 'AP hair salon', 'nil parekh', '8128147454', '', '', '2026-05-16 11:00:00', NULL, 'ahmedabad', 'pending', '', '3 days after followup call and after meeting schedule , 15/16 may', 65, '65', '2026-05-13 07:33:17'),
(63, 'Diva Salon & academy', 'sonal mam', '7984319861', '', '', '2026-05-30 11:00:00', NULL, 'ahmedabad', 'pending', '', '15 may meeting schedule but medical issue so reschedule meeting and 2 day audit work start so 2 days after meeting 16 may online meeting 8799559953-sonal mam', 65, '65', '2026-05-13 07:35:29'),
(64, 'Moonlight tour & travels', 'imran parekh', '6352224613', '', '', '2026-05-14 23:00:00', NULL, 'ahmedabd', 'dead', '', 'send details after meeting and 18 may 2:15 online meeting and interested in website', 65, '65', '2026-05-13 07:38:14'),
(65, 'urvi tours and travels', 'hardik', '9737045663', '', '', '2026-05-22 10:30:00', '2026-05-13 15:00:00', 'ahmedabd', 'dead', '', 'already provide it website', 65, '65', '2026-05-13 07:40:48'),
(66, 'Daksh Enterprise', 'Avi sir', '7383075496', '', '', '2026-05-19 11:00:00', NULL, 'ganesh estate, khanusa kotadi, vijapur', 'pending', '', 'send details', 65, '65', '2026-05-18 12:16:26'),
(67, 'Miga industries', 'Nilay gajja', '9879571343', '', '', '2026-05-21 11:00:00', NULL, 'F-5, 130/7, naroda GIDC phase-2,Opp. Lalji Mulji transport, modern bakery Road,naroda, ahmedabad', 'pending', '', '20 june ae followup and after meeting schedule', 65, '65', '2026-05-18 13:27:24'),
(68, 'somnath marketing', 'rajeshbhai patel', '9879537258', '', '', '2026-06-05 10:45:00', NULL, '107, Swati clover, Nr. shilag circle, ahmedabad 380054', 'pending', '', 'may follow up and meeting schedule', 65, '65', '2026-05-18 13:30:21'),
(69, 'Artocreate', 'abc', '9979543988', '', '', '2026-05-19 11:00:00', NULL, 'ahmedabad', 'dead', '', 'already work provided other company', 65, '65', '2026-05-18 13:33:45'),
(70, 'Ahmedabad driving servicess', 'dd', '97265 85975', '', '', NULL, NULL, '', 'pending', '', '', 65, NULL, '2026-05-19 05:53:25'),
(71, 'OM krishna plast', '', '95101 85405', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(72, 'saheb tours and travels', '', '91571 80570', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(73, 'zain tours and travel', '', '6355247892', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(74, 'AI Gov.', '', '8296735934', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(75, 'Riya fashion', '', '9824351224', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(76, 'K K design', '', '9723738964', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(77, 'wardrobe by Ankita Mheta', '', '9825464098', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(78, 'AVJ startdom india', '', '7227887088', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(79, 'Selves Furniture Concept', '', '9558443901', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(80, 'Nirav Travels Agency', '', '9925603043', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(81, 'Shivam transfer', '', '8830246855', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(82, 'TJarch Design Studio', '', '8469762054', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(83, 'A one gold', '', '70466 56283', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(84, 'MEDSERVE PHARMACY', '', '99096 24241', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(85, 'A one gold', '', '70466 56283', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(86, 'PANCHAL INTERIOR', '', '8128984472', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(87, 'MEDSERVE PHARMACY', '', '99096 24241', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(88, 'SHV EVENT', '', '9724445775', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(89, 'Astha Events and Marketing Agency', '', '9924280787', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(90, 'mr. kashyap', '', '8296735934', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(91, 'Arti patel', '', '9930673593', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(92, 'INNOVATIQ ARCHITECTS', '', '9427272781', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(93, 'Smit Panchal Architects', '', '8460266393', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(94, 'Nirveen Interior Private Limited', '', '8485966852', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(95, 'SHV EVENT', '', '9724445775', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(96, 'STUDIO ANAND PATEL ARCHITECTS', '', '9265222498', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(97, 'DAK DESIGNS PVT. LTD.', '', '9374757400', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(98, 'Interionce Design Studio', '', '7778851950', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(99, 'Aishwaryam Filters', '', '9979512855', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(100, 'Iconic Beauty Saloon', '', '9510155450', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(101, 'DesignKaksh', '', '9408473496', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(102, 'Balaji interior', '', '7096904788', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(103, 'The Black Architects', '', '9904069234', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(104, 'KB ASSOCIATES', '', '9723456247', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(105, 'Rigved Design Studio I Best Interior', '', '8160756581', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(106, 'HomeArt Design Studio', '', '9510800213', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(107, 'RS Design Studio', '', '9033479425', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(108, 'Neha Interior', '', '8949674346', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(109, 'Decorous Visualisation Studio - Architectural Visualisation Studio', '', '9328345976', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(110, 'K B Real Estate', '', '7016003354', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(111, 'JD EVENTS & MANPOWER', '', '9228812380', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-19 05:53:25'),
(112, 'INT PROJECTS', 'Hemant verma', '8264121648', '', '', '0000-00-00 00:00:00', '2026-05-12 17:21:00', 'Vastrapur', 'confirm', '', 'meeting done deal close', 66, '66', '2026-05-19 11:52:07'),
(113, 'kira intrilogy', 'ayush sir', '9898996496', '', 'https://www.kiraintrilogy.com/', '0000-00-00 00:00:00', '2026-05-22 17:30:00', '416, Shilp Zaveri, NKP Group of Industries, Swinagar Society, Nehru Nagar, Shyamal, Ahmedabad, Gujarat 380015', 'pending', '', 'B2B collaboration and 5 to 6 pm meeting and kira intrilogy', 65, '65', '2026-05-22 09:15:29'),
(114, 'HK industries', 'Ankit panchal', '9879871090', 'hkindustries710@gmail.com', '', '2026-05-29 11:00:00', '0000-00-00 00:00:00', 'shed No.7 &amp; 10,heritage industrial Hub, opp. khodiyar Estate , near kotak mahindra bank, kathwada, ahemdabad-382330. gujarat', 'pending', '', 'friday and saturday followup call after meeting schedule', 65, '65', '2026-05-26 07:14:39'),
(115, 'N.B Erection contractor', 'Nadir pathan', '7874004071', '', '', '2026-06-01 11:00:00', '0000-00-00 00:00:00', 'vatva GIDC ahmedabad', 'pending', '', '1 june follow up after meeting scedule and interested website and CRM', 65, '65', '2026-05-26 07:38:10'),
(116, 'chamunda engineering & fabrication', 'bharat sir', '9998591550', 'chamundaengineering03@gmai.com', '', '2026-06-03 10:20:00', NULL, 'shop No. B-8,Amarnath Estate,Opp. HP petrol pump, Nr. GEB, Naroda dehgam Road, Naroda,, Ahmedabad', 'pending', '', 'followup call and tomorrow', 65, '65', '2026-05-26 11:37:22'),
(117, 'jaydeep baman & associates', '', '9879128666', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(118, 'DA Architects', '', '8160744920', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(119, 'Axis architects', '', '8141315191', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(120, 'Dip Design', '', '9712268867', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(121, 'Sunrise Group', '', '9664749380', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(122, 'ELITE BUILDTECH', '', '9429071352', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(123, 'RajConstruction', '', '9879589574', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(124, 'Beyond', 'Beyond', '9099640643', '', '', NULL, NULL, '', 'pending', '', '', 66, NULL, '2026-05-27 11:31:24'),
(125, 'D.I.B collaborative | Architecture & Interior', '', '9924142838', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(126, 'MAJESTIC HOME DECOR', '', '8849512489', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(127, 'Mahadev pvc furniture dahod', '', '7048264528', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(128, 'The Concept Inc - Premier Architect & Interior Designers in Ahmedabad', '', '9638222606', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(129, 'Gayatri Interior Designer in Ahmedabad', '', '8460792992', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(130, 'RJ DESIGN STUDIO', '', '7405846779', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(131, 'Artisty Design Studio', '', '9898181890', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(132, 'Medallion Spaces', '', '9510397930', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(133, 'PNKH Design Studios Pvt. Ltd.', '', '9766749953', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(134, 'White Cloud Interiors', '', '9662518314', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(135, 'Atri Design Studio', '', '9825889102', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(136, 'Shiva Designing Studio, Interior Designer, Architect, Exhibition Stall Fabrication, Design,', '', '9998746661', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(137, 'ROYAL DECOR Ahmedabad I Manufacturer, Contractor of Metal Ceiling, Residential Duct Cladding, Aluminums UPVC windows', '', '9558802939', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(138, 'Snehal Joshi Architects', '', '7925432330', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(139, 'Rathore University Maninagar - Fashion | Interior | Jewellery Design Institute', '', '9913457598', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(140, 'Nafees foam & furnishing', '', '9173912753', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(141, 'Artrise Interior', '', '8866365848', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(142, 'FARHEEN, Interior Designer', '', '9879883808', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(143, 'NEST Interior Designing Studio.', '', '9409513015', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(144, 'Kuldevi interior Ahmedabad', '', '6301290896', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(145, 'Arise Interior Art', '', '8000734143', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(146, 'The Edge Design Studio and Garvi interior Solutions', '', '7875304978', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(147, 'Kaival Design', '', '9824542603', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(148, 'Tathasthu interior ( best interior designer in Ahmedabad ))', '', '9879660705', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(149, 'Yash decor', '', '8639618600', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(150, 'M.N.M Design Studio', '', '8200085612', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(151, 'DIVINE THE INTIRIOR STUDIO', '', '7043671560', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(152, 'TH Home Decore', '', '9277400773', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(153, 'Bluepearl design', '', '9898612041', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(154, 'Khaakaa Designs', '', '7600187768', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(155, 'SJH Associates', '', '9428112891', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(156, 'Deco Your Dream Interior', '', '9924912301', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(157, 'Serein Wellness', '', '8866166600', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(158, 'MAHI ENTERPRISES', '', '9924450471', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(159, 'AP Beautiful Homes Anand Colour World', '', '9328515487', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(160, 'One By Zero InfinityInteriors - Interior designer in Ahmedabad', '', '8469844661', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(161, 'MS interior design', '', '9328197456', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(162, 'Ido Design Solutions', '', '7949184478', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(163, 'Saara Spaces ( Interior Designer Studio )', '', '9099115572', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(164, 'Delta Interiors Designer & Creators', '', '9898888810', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(165, 'Aarchion studio', '', '7940308020', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(166, 'Layout Interior - Best Interior Designer in Ahmedabad | Home & Office Interior Designer in Ahmedabad', '', '7800180028', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:31:24'),
(167, 'Ramdev pvc furniture', '', '9714697697', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(168, 'Saphalya Design Studio', 'sujit sir', '96647086829624049387', '', '', NULL, '2026-06-02 14:30:00', 'setellite', 'running', '', '', 66, NULL, '2026-05-27 11:34:57'),
(169, 'Kunal Handloom House', '', '9998587986', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(170, 'RS Design Studio', 'RS Design Studio', '9033479425', '', '', NULL, NULL, '', 'dead', '', '', 66, NULL, '2026-05-27 11:34:57'),
(171, 'Fortunes Interior', 'Fortunes Interior', '8160048242', '', '', NULL, NULL, '', 'running', '', 'after 2 month connect with her', 66, NULL, '2026-05-27 11:34:57'),
(172, 'DK Creation studio (Dhaval Patel)', '', '9099399777', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(173, 'V-Maker', '', '9601151494', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(174, 'Designers Collaborative', '', '98240 59327', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(175, 'Aditya Services', '', '9909025085', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(176, 'ERP Design Studio', '', '7069631776', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(177, 'Vishwakarma Interiors', '', '9725097548', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(178, 'RJ Plast Mart & Interior', '', '8200338680', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(179, 'Vishwa Creation', '', '8530364841', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(180, 'DesignCafe Experience Centre, Ahmedabad', '', '8068065000', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(181, 'nayanam design studio', '', '9409072826', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(182, 'Sarang Interior Hub', '', '8691984964', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(183, 'Gravity Home Decor \'N\' Interior Design', '', '9408628994', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(184, 'SOBHA INTERIORS', '', '7433048964', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(185, 'Tvast Design', '', '9726400059', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(186, 'Livspace - Interior Design Studio, Ambli Bopal Road', '', '8047759102', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(187, 'SPATIOTECT - Best Architect / Interior Designer / Project Consultant in Ahmedabad', '', '8866187527', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(188, 'Ikshana Designs Architect & Interior Designer in Ahmedabad | Ar. Shrrutii Jain', '', '9328590830', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(189, 'interior designer in ahmedabad', '', '9824124062', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(190, 'Best Interior Designer & Architectural studio in Ahmedabad / USA', '', '7383270048', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(191, 'Favourite design studio', '', '9904042604', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(192, 'INT Projects Pvt Ltd', '', '8264121648', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(193, 'FurnishGlory', '', '7227998811', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(194, 'Wrapunzel Design Studio', '', '7666272885', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(195, 'Sparkle Design Studio', '', '7069854635', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(196, 'shreeji design', '', '9890048808', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(197, 'Roots Engineering and Design consultancy', '', '9327601557', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(198, 'Parul Painting & Interior Designer Ahmedabad', '', '9313585501', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(199, 'Carpenter Ramu & Interior Works', '', '8488806014', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(200, 'Rudrishi Interiors', '', '9374131686', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(201, 'ELATE ATELIER', '', '9755486149', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(202, 'Arch Designs', '', '7926589700', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(203, 'KH INTERIORS', '', '8320421166', '', '', NULL, NULL, '', 'pending', NULL, '', 66, NULL, '2026-05-27 11:34:57'),
(204, 'Ikshana Designs Architect', '| Ar. Shrrutii Jain', '9328590830', '', '', NULL, '2026-05-29 17:37:00', 'online', 'running', '', 'friday meting', 66, '66', '2026-05-27 12:07:37'),
(205, 'SMH Event & Balloon decoration', 'gaurav', '075678 35656', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(206, 'RAJVI EVENTS MANAGEMENT', 'nikul sinh', '095746 92507', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(207, 'Red Carpet Event Managers', 'ujjval', '098250 22657', '', '', '2026-06-04 12:20:00', '2026-06-04 17:00:00', 'Office no: W-522, Siddhraj Z Sqaure, Podar International School, Road, Kudasan, Gandhinagar, Gujarat 382419', 'pending', '', 'meeeting done and smm quotation send', 65, NULL, '2026-05-28 05:31:18'),
(208, 'Parfait Management & Services', 'shiv ravat', '078029 29661', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(209, 'Anchor Party Host', 'nikunj', '090238 65400', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(210, 'Vings Creation & Decoration ( Kudasan )', '', '081601 22687', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(211, 'Final Touch Event & Catering Services', '', '098984 43355', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(212, 'Dzira Luxury Weddings', '', '075676 23969', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(213, 'Zagmag decorators', 'nisar', '78741 03344', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(214, 'Vinayak Group Events', '', '099042 38980', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(215, 'Shree bahuchar event & balloon decoration', 'milan', '074052 46817', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(216, 'bm events', 'hitendrashi', '084014 44111', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(217, 'Sunrise Event & communication', '', '070485 15602', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(218, 'Resources Events & Promotions – Event Management Company in Gandhinagar', 'himanshu', '085588 88034', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(219, 'BIGSHOT Events Management', 'sanjay', '098795 52095', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(220, 'Madhav Events by HV', '', '070482 00201', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(221, 'Moments Event and Entertainment', '', '098988 02500', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(222, 'Rv events', 'vishva rathod', '079907 74708', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(223, 'Crystal Event Management', 'bhavesh', '070465 62922', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(224, 'CeleberateX - Theeventplanner', '', '082007 06726', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(225, 'Ek Anubhav Aisa Bhi - Creative wedding services and content creation studio', 'hirva', '090330 43933', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(226, 'GHS - A- Corporate Event Company | The Best Event Company | Corporate Events | Event production', '', '097246 72020', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(227, 'Sanskruti Events', 'mitesh', '098245 01931', '', '', '2026-06-06 10:00:00', NULL, '', 'dead', '', 'saturday followup after then schedule', 65, NULL, '2026-05-28 05:31:18'),
(228, 'Aum Event and Promotions India PVT. LTD.', 'prakash', '098240 27387', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(229, 'Mascot Events', 'maulik', '098983 22203', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(230, 'Event Management Companies in Ahmedabad - VCRAFT EVENTS', 'vishal', '075740 22558', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(231, 'Princy decoration', '', '098250 66965', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(232, 'R B EVENTS', 'bhavik', '098245 24894', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(233, 'NIEM The Institute of Event Management', '', '098706 62343', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(234, 'Ar Managements', '', '081283 97972', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(235, 'UMANG EVENTS', 'jay jani', '083474 59016', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(236, 'IRA EVENT MANAGEMENT', 'dharmeshkumar', '090334 38390', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(237, 'UMIYA EVENT', 'mihir', '097149 63822', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(238, 'Point Black Events', 'Aakash', '098795 78411', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(239, 'RAMADHANI  EVENT & DECORASION', 'Anil', '093277 18814', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(240, 'Dhruv Party Plot & Banquet Hall', '', '075758 58565', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(241, 'Gandhi Corporation', '', '089800 00333', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(242, 'VITTHAL PARTY PLOT', '', '099785 48777', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(243, 'Red Events India Pvt. Ltd.', 'atul', '099798 70705', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(244, 'Knots & Tales', 'megha', '090336 19845', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(245, 'Vagheshwari mandap decoration & caters', 'hathishnh', '098241 18624', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(246, 'Golden Event And Decoration', 'yash', '093135 77178', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(247, 'Entente Event Management', '', '081400 22028', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(248, 'Divya Farm & Party Plot', '', '090905 02550', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(249, 'Munifik Events', '', '097182 97182', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(250, 'A2Z Event Management Solutions', '', '094285 98382', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-28 05:31:18'),
(251, 'Manvar Party Plot', 'sunil', '096240 00691', '', '', NULL, NULL, '', 'pending', '', '', 65, NULL, '2026-05-28 05:31:18'),
(252, 'Brothers Events & Entertainment', 'nilay  patel', '098247 98783', '', '', NULL, NULL, '', 'pending', '', '', 65, NULL, '2026-05-28 05:31:18'),
(253, 'Fusion Event', 'shyamal', '073831 11466', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(254, 'NAEMD-Ahmedabad | Best Event Management Courses | Event Management Institute in Ahmedabad', '', '070594 65555', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(255, 'Tridev Party Plot and Banquet hall, Vaishnav caterer', '', '098252 87362', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(256, 'Nine Events', 'jay', '092274 95969', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(257, 'Durga Events & Co.', '', '077789 44405', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(258, 'Aatithya Events', 'ketan', '091066 09940', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(259, 'Planning Pros Events Private Limited', 'yash', '081405 67132', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(260, 'Janta Decorators | Wedding Decorators | Event planner and Event Management In Ahmedabad, Gujarat', 'varun', '9374527590', '', '', '2026-06-09 11:00:00', '2026-06-09 11:30:00', '', 'pending', '', 'online meeting done and after proposal and quotation send', 65, NULL, '2026-05-29 06:44:53'),
(261, 'Hello Events', '', '081603 78290', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(262, 'Prasang Farm', 'rajesh', '099982 67489', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(263, 'RD Wedding & Events', '', '098980 18106', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(264, 'Shreeji Baug Party Plot', 'vicky', '093281 32900', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(265, 'Memorix Event Wedding Planner Ahmedabad', 'maharshi', '070166 18523', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(266, 'Namaste Eventz', '', '087349 21010', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(267, 'Kohinoor events management', 'abhay', '097277 63518', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(268, 'DOLL Decoration', 'shivam', '091577 09841', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(269, 'The Glam Shot Events & Production', '', '093164 91562', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(270, 'HBLF Show', '', '084606 63311', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(271, 'Pink Pearl Events', 'pinkal', '075674 47171', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(272, 'S K EVENT', 'Fenil', '091735 24253', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(273, 'Swagat Party Plot', 'Jay shah', '097230 18644', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(274, 'The wedding bageechaa', 'meet', '06355 344 140', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(275, 'P SQUARE MANAGEMENT', '', '091576 21350', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(276, 'Wedding Raja Event Organiser', 'Deli vasva', '070168 31088', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(277, 'Shree Sharda Events', 'Anand Doshi', '098250 39590', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(278, 'ArtCore Event', '', '077780 66999', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(279, 'Arham Events', '', '094264 08154', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(280, 'MAVERICK MANAGEMENT', 'priyanka', '098249 96648', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(281, 'Pridha Event | Surprise Event Planner', '', '083205 35962', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(282, 'RC Events India Pvt. Ltd.', '', '079 2646 2186', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(283, 'Mr. Planner Events', '', '096015 24366', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(284, 'Pacific Events - Event Planner in Ahmedabad', '', '084879 89345', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(285, 'Yash Events and Entertainment', 'rakesh', '070690 27938', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(286, 'Rx Events', '', '090993 31371', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(287, 'Celibraze Events & Entertainment', 'meet', '099040 41809', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(288, 'Mahi Events', 'chintal', '093270 96060', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(289, 'Eventor – Best Event Planner in Ahmedabad for Wedding, Sangeet & Party Decoration', 'Abhay', '089996 88999', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(290, 'SDM Event Planners', 'Rhythm', '090990 59950', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(291, 'Rembo Events', '', '095105 98160', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(292, 'Shree Ambica Event Management', '', '095104 28705', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(293, 'Bm event & entertainment-Best Event management company in Ahmedabad for wedding planing and birthday, balloon decoration', 'krupal', '063512 56989', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(294, 'JD Events & Solutions', '', '095101 34415', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(295, 'TRF India Event Studio LLP', '', '098794 65656', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(296, 'Z PLUS EVENTS', '', '098980 00213', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(297, 'Event Masters - Best Event Planner & Best Stall Design and Fabrication in Ahmedabad, Mumbai Delhi', '', '078783 31337', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(298, 'Hollyhock Event', 'omkar sir', '099747 08090', '', '', '2026-06-03 11:00:00', '2026-06-03 18:40:00', '', 'confirm', '', 'meeting done and website, crm, and shv event crm 3 quotation send ,', 65, NULL, '2026-05-29 06:44:53'),
(299, 'Anchor Goldie - Emcee/Wedding Anchor, Corporate Event Anchor/Host, Game Jockey in Ahmedabad', '', '094280 41075', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(300, 'Shubhaarambh Event Planners', '', '076000 04114', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-05-29 06:44:53'),
(301, 'Mulji Caterers', 'Bharat Purohit', '9825039958', '', '', '2026-06-01 11:11:00', '2026-05-29 14:30:00', '14 narayan estate, santej ahmedabad', 'pending', '1 june followup and 2nd meeting webiste, price,new ideas, meeting done', 'social media marketing, LOGO(branding out source), website + CRM, menu card sample,video(reels), 15 content stratiges, 7 days images', 65, '65', '2026-05-29 12:48:45'),
(302, 'Anchor Soeb (Jimmy) - Corporate Event Anchor - Wedding Anchor in Ahmedabad', '', '099799 74441', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(303, 'Synergy Events', 'priyank', '099988 15821', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(304, 'RK EVENTS', '', '099745 52400', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(305, 'Distinkt Happeniings', 'narendra', '098253 31060', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(306, 'DR Events', '', '088493 90296', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(307, 'Taraji\'s Enterprise - Event Management Company in Ahmedabad', '', '096242 72805', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(308, 'Sanskruti Events - Sound/Lights/Decoration', 'mitesh', '098245 01931', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(309, 'Artistry Events', 'akash shah', '097140 68399', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(310, 'UNIQUE PLANNERS', 'neha mittal', '070235 55850', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(311, 'A2Z Event Management Solutions', 'hitesh patel', '094285 98382', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(312, 'Shree Krishna Events Planner', '', '078741 11551', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(313, 'Lilac Events', '', '098247 84142', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(314, 'Aone Events', '', '099781 07022', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(315, 'S21 Events and Wedding planner.', 'samir', '098253 20537', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(316, 'Dreambell Events', 'bhargav', '090167 07168', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(317, 'JSR EVENTS', 'aatish', '098252 10340', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(318, 'Perfect Event And Management', '', '088758 28680', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(319, 'ShivRam Event | Event Planner in Ahmedabad', 'Rahul', '090990 20289', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(320, 'MJ EVENTS MANAGEMENT COMPANY', '', '063560 67227', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(321, 'Panthi Event', 'jatin', '099788 22213', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(322, 'Salmon Pink Events & Entertainment - Wedding Event Planner, Corporate Event Planner in Ahmedabad', 'kashyap', '095100 00036', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(323, 'TULJA BY EVENTS', 'tirth bhatt', '076005 10696', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(324, 'Redcherry events And Wedding Planners', '', '082009 23750', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(325, 'Aries Events Pvt. Ltd', '', '099797 77728', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(326, 'MAD WORLD INDIA Luxury Destination Wedding Planner in Ahmedabad', '', '098241 59169', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(327, 'Super 13 Events | Destination Wedding Planner | Event Plannner | Top Event Management', '', '079907 01661', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(328, 'TFON MANAGEMENT', 'harsh', '097250 93550', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(329, 'Cool Events', 'pranav', '098982 20004', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(330, 'Lasparrow Event planner & balloon decoration in ahmedabad', 'Anuj patel', '083207 12607', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(331, 'AARAMBH EVENTS MANAGEMENT', 'naitik', '081606 06138', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(332, 'Zion Unlimited', 'Rajeh', '098240 46046', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(333, 'SHREE GANESH EVENT', '', '072260 17273', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(334, 'Astha Events and Marketing Agency', '', '099242 80787', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(335, 'Yashasvi events decoration or Fancy Dress on Rent', 'vinay', '097251 80060', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(336, 'SHIV Shakti event & decoration', 'vijaysinh', '076002 17100', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(337, 'Rk Event Sanand', '', '063532 06659', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(338, 'shreeramdevevent', '', '081284 17846', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(339, 'Ambience Event Management', 'miten', '097228 27074', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(340, 'GB Event', 'gaurav prajapati', '091049 70937', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(341, 'The creative event', '', '072020 50745', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33');
INSERT INTO `leads` (`id`, `company_name`, `person_name`, `mobile`, `email`, `website`, `followup`, `meeting_datetime`, `meeting_address`, `status`, `note`, `remarks`, `assigned_to`, `created_by`, `created_at`) VALUES
(342, 'HELPIFY EVENTS & ENTERTAINMENT', 'saurabha', '081412 43936', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(343, 'Vivianna Farm || Best Wedding Venue In South Bopal || Best Luxury wedding Destination In Ahmedabad || Marriage Party Lawns', '', '090812 88551', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(344, 'BNA Events', 'Roshani', '098983 87896', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(345, 'Shree Radhe Events Balloon, Flower, Light, Decoration Planner & Management', 'sunny', '099743 92362', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(346, 'JALDHARA PARTY PLOT', 'bharatsinh', '098981 28833', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(347, 'K D FARM & PARTY PLOT', 'brijesh', '099747 49294', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(348, 'SV Event', '', '097261 67469', '', '', NULL, NULL, '', 'pending', NULL, '', 65, NULL, '2026-06-02 06:38:33'),
(349, 'SAI SUNRISE DESIGN STUDIO', 'Yogesh sir', '7698175847', '', '', '0000-00-00 00:00:00', '2026-06-04 12:30:00', 'gandhinagar', 'running', '', '', 66, '66', '2026-06-05 07:00:42'),
(350, 'Pyramid interiors', 'Kripal mem', '7016423027', '', '', '0000-00-00 00:00:00', '2026-06-08 16:20:00', 'online', 'running', '', 'send the documentation and also send the quot', 66, '66', '2026-06-08 11:51:44'),
(351, 'HIGH TIEDS', 'Rimpy', '9727061323', '', '', '0000-00-00 00:00:00', '2026-06-11 17:22:00', 'online', 'running', '', 'meeting on thursday', 66, '66', '2026-06-08 11:52:32'),
(352, 'V-Maker', 'Dwarkesh sir', '9601151494', '', '', '0000-00-00 00:00:00', '2026-06-05 16:00:00', 'Ashram road', 'running', '', 'meeting done send the basic quot to client than reply to him', 66, '66', '2026-06-08 11:53:58'),
(353, 'H & M interior', 'mehul sir', '9033019504', 'mehul.mewada9504@gmail.com', '', '2026-06-15 11:00:00', '2026-06-11 14:15:00', '104, vedant florance, sciencity, ahmedabad', 'pending', '', 'meeting schedule 15 monday', 65, '65', '2026-06-08 12:05:46'),
(354, 'divine sanidhya group', 'divine', '7070400108', '', '', '0000-00-00 00:00:00', '2026-06-09 12:00:00', 'B/H, Palm altezza, divine sanidhya road, G&#039;nagar&#039;', 'pending', '', '2 pm follow-up after then schedule', 65, '65', '2026-06-08 12:09:33'),
(355, 'financial advisor', 'dhiren khona', '9624420999', '', '', '2026-06-13 23:01:00', '0000-00-00 00:00:00', 'ahmedabad', 'pending', '', 'followup after schedule meeting', 65, '65', '2026-06-10 11:32:43'),
(356, 'mutual fund distributor', 'mahesh mewada', '7096400064', '', '', '2026-06-11 11:00:00', '0000-00-00 00:00:00', '608, sahdev capitol, opp.manav mandir, drive in road, memnagar,ahmedabad380052', 'pending', '', 'tomorrow followup and akash sir discuss with this client', 65, '65', '2026-06-10 11:52:51'),
(357, 'upnovate interior', 'bharat sir', '9825437954', '', '', '2026-06-11 12:00:00', '0000-00-00 00:00:00', '15/a, vasantnagar society, bhairavnath road, maninagar, ahmedabad 380008', 'pending', '', 'follow up call', 65, '65', '2026-06-10 11:58:51'),
(358, 'wood working machinery', 'bipin suthar', '9879353240', '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 'kathwada ahemdabad', 'pending', '', '', 65, '65', '2026-06-10 12:00:30'),
(359, 'wood working machinery', 'bipin suthar', '9879353240', '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 'kathwada ahemdabad', 'pending', '', '', 65, '65', '2026-06-10 12:09:58'),
(360, 'global consultant', 'mevada', '7042465554', '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 'ahmedabad', 'pending', '', '', 65, '65', '2026-06-10 12:14:04'),
(361, 'light world', 'mitesh gopinath', '9601637666', '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 'Light World, Besides Angela Flora, Sindhu Bhavan Road, Sarkhej - Gandhinagar Hwy, Ahmedabad, Gujarat 380059', 'pending', '', 'meeting scehdule', 65, '65', '2026-06-18 05:06:28'),
(362, 'Saphalya Design Studio', 'Sujit sir', '9664708682', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(363, 'Decorous Visualisation Studio - Architectural Visualisation Studio', 'Nirav sir', '9328345976', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(364, 'SAI SUNRISE DESIGN STUDIO Best Architecture Firm in Gandhinagar', 'Yogesh sir', '76981 75847', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(365, 'V-Maker', 'Dwarkesh panchal', '96011 51494', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(366, 'Pyramid interiors', 'kripal mam', '7016423027', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(367, 'Kov interior', 'kamlesh sir', '8795154665', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(368, 'ni3design', 'Nitin sir', '9879976516', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(369, 'INT PROJECTS', 'Hemant verma', '8264121648', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(370, 'Next Agent', 'Rahul', '9266064271', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(371, 'Yezho Event', 'Alpit panchal', '7624 076 298', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(372, 'Avinash Varma', 'Avinash Varma', '99352 64065', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(373, 'Kov interior', 'kamlesh sir', '8795154665', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(374, 'A one gold', 'Arfaz memon', '70466 56283', '', '', NULL, NULL, '', 'dead', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(375, 'Kiinteistöhuolto AATE Oy', 'Zakaria Tawil', 'linkedin client', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(376, 'Interior Executors', 'Laval Bhatt', '9978916636', '', '', NULL, NULL, '', 'running', NULL, '', 66, NULL, '2026-07-02 06:56:25'),
(377, 'banyan paradise the resort', 'abc', '7043555222', '', '', '2026-07-14 17:31:00', NULL, 'vadodara', 'pending', '', '', 65, '65', '2026-07-13 12:00:52'),
(378, 'hotel Ayaansh', 'sunil', '7572802392', '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 'vadodara', 'pending', '', '1 month after call for website, crm', 65, '65', '2026-07-13 12:01:57'),
(379, 'Newedge Realty Pvt. Ltd.', '', '7940307106', '', '', NULL, NULL, '', 'pending', NULL, '', 71, NULL, '2026-07-17 08:47:06'),
(380, 'Anil Estate Management', '', '097251 06050', '', '', NULL, NULL, '', 'pending', NULL, '', 71, NULL, '2026-07-17 08:47:06'),
(381, 'Somish Realty Pvt Ltd', '', '098250 10979', '', '', NULL, NULL, '', 'pending', NULL, '', 71, NULL, '2026-07-17 08:47:06'),
(382, 'Disha Estate Management', '', '079 4005 9454', '', '', NULL, NULL, '', 'pending', NULL, '', 71, NULL, '2026-07-17 08:47:06'),
(383, 'Techsol Automation', 'Bhavesh Bhai', '9537680514', 'service@techsolautomation.in', 'https://techsolautomation.in/', '2026-07-18 10:20:00', '0000-00-00 00:00:00', 'surat', 'running', 'Quoatation sent to customer', '', 69, '69', '2026-07-18 08:54:23'),
(384, 'Yogi Realty', 'Manoj Patel', '9824002878', 'yogirealty8867@gmail.com', 'https://www.industrialestate.in/', '2026-07-22 10:30:00', '0000-00-00 00:00:00', 'Vadodra', 'pending', '', '', 69, '69', '2026-07-18 09:07:28'),
(385, 'Crystal cafe', 'Faisal khan', '7984011125', '', '', '2026-07-14 10:00:00', '2026-07-14 17:00:00', 'Vishala, sarkhej Rd', 'dead', '', '', 69, '69', '2026-07-18 09:13:06');

-- --------------------------------------------------------

--
-- Table structure for table `leaves`
--

CREATE TABLE `leaves` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `leave_type` varchar(50) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `receiver_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `type` varchar(20) NOT NULL DEFAULT 'text',
  `is_view_once` tinyint(1) NOT NULL DEFAULT 0,
  `is_opened` tinyint(1) NOT NULL DEFAULT 0,
  `is_ephemeral` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` timestamp NULL DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `metadata` text DEFAULT NULL,
  `is_starred` tinyint(1) NOT NULL DEFAULT 0,
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `edited_at` datetime DEFAULT NULL,
  `edited_text` text DEFAULT NULL,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `mentions` text DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `screenshot_taken` tinyint(1) DEFAULT 0,
  `screenshot_at` timestamp NULL DEFAULT NULL,
  `screenshot_count` int(11) DEFAULT 0,
  `filter_applied` varchar(50) DEFAULT NULL,
  `filter_metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`filter_metadata`)),
  `edit_count` int(11) DEFAULT 0,
  `is_encrypted` tinyint(1) DEFAULT 0,
  `encryption_key_id` int(11) DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'sent',
  `is_group` tinyint(1) NOT NULL DEFAULT 0,
  `file_size` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `message`, `file`, `created_at`, `type`, `is_view_once`, `is_opened`, `is_ephemeral`, `expires_at`, `read_at`, `parent_id`, `metadata`, `is_starred`, `is_pinned`, `edited_at`, `edited_text`, `is_archived`, `mentions`, `updated_at`, `screenshot_taken`, `screenshot_at`, `screenshot_count`, `filter_applied`, `filter_metadata`, `edit_count`, `is_encrypted`, `encryption_key_id`, `is_deleted`, `deleted_at`, `delivered_at`, `status`, `is_group`, `file_size`) VALUES
(1, 64, 65, 'hii', NULL, '2026-05-13 07:47:26', 'text', 0, 0, 0, NULL, '2026-05-28 06:28:57', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-05-28 06:28:57', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(2, 64, 65, 'hoo', NULL, '2026-05-13 08:32:35', 'text', 0, 0, 0, NULL, '2026-05-28 06:28:57', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-05-28 06:28:57', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(3, 64, 65, 'hiii', NULL, '2026-05-13 08:48:53', 'text', 0, 0, 0, NULL, '2026-05-28 06:28:57', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-05-28 06:28:57', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(4, 64, 65, 'gfhgv', NULL, '2026-05-13 08:49:21', 'text', 0, 0, 0, NULL, '2026-05-28 06:28:57', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-05-28 06:28:57', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(5, 64, 65, 'hiiiii', NULL, '2026-05-13 08:52:10', 'text', 0, 0, 0, NULL, '2026-05-28 06:28:57', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-05-28 06:28:57', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(6, 64, 66, 'hiiiii', NULL, '2026-05-18 07:54:34', 'text', 0, 0, 0, NULL, '2026-05-19 11:43:33', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-05-19 11:43:33', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(7, 64, 66, 'Screenshot taken', NULL, '2026-05-18 07:54:50', 'system', 0, 0, 0, NULL, '2026-05-19 11:43:33', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-05-19 11:43:33', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(8, 64, 67, 'kijxdgoijdogjsd', NULL, '2026-05-18 07:55:36', 'text', 0, 0, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-05-18 07:55:36', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(9, 64, 67, 'vakfeuvuhWSKU', NULL, '2026-05-18 08:53:24', 'text', 0, 0, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-05-18 08:53:24', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(10, 64, 67, 'VNADFNVFJNVVLESVF', NULL, '2026-05-18 08:53:29', 'text', 0, 0, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-05-18 08:53:29', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(11, 64, 67, 'hii', NULL, '2026-05-20 06:03:11', 'text', 0, 0, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-05-20 06:03:11', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(12, 68, 64, 'hi', NULL, '2026-07-06 06:19:25', 'text', 0, 0, 0, NULL, '2026-07-06 06:22:50', NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-07-06 06:22:50', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(13, 64, 68, 'hello', NULL, '2026-07-06 06:22:55', 'text', 0, 0, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-07-06 06:22:55', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL),
(14, 70, 67, 'Hii', NULL, '2026-07-17 05:58:55', 'text', 0, 0, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, '2026-07-17 05:58:55', 0, NULL, 0, NULL, NULL, 0, 0, NULL, 0, NULL, NULL, 'sent', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `meetings`
--

CREATE TABLE IF NOT EXISTS `meetings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `lead_id` INT NOT NULL,
  `meeting_title` VARCHAR(255) NOT NULL,
  `meeting_type` VARCHAR(100) NOT NULL,
  `meeting_start` DATETIME NOT NULL,
  `meeting_end` DATETIME NOT NULL,
  `meeting_address` TEXT DEFAULT NULL,
  `meeting_notes` TEXT DEFAULT NULL,
  `meeting_status` VARCHAR(50) DEFAULT 'Pending',
  `assigned_to` INT DEFAULT NULL,
  `created_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `lead_id` (`lead_id`),
  KEY `assigned_to` (`assigned_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `message_archive`
--

CREATE TABLE `message_archive` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `original_id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text DEFAULT NULL,
  `file` varchar(500) DEFAULT NULL,
  `type` varchar(20) DEFAULT 'text',
  `is_ephemeral` tinyint(1) DEFAULT 0,
  `is_view_once` tinyint(1) DEFAULT 0,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `metadata` text DEFAULT NULL,
  `original_created_at` datetime DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT current_timestamp(),
  `archive_reason` varchar(50) DEFAULT 'ephemeral_expired'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `message_edits`
--

CREATE TABLE `message_edits` (
  `id` int(11) NOT NULL,
  `message_id` int(11) DEFAULT NULL,
  `original_text` text DEFAULT NULL,
  `edited_text` text DEFAULT NULL,
  `edited_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `message_reactions`
--

CREATE TABLE `message_reactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `message_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `reaction` varchar(16) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `muted_chats`
--

CREATE TABLE `muted_chats` (
  `user_id` int(11) NOT NULL,
  `contact_id` int(11) NOT NULL,
  `is_group` tinyint(1) NOT NULL DEFAULT 0,
  `muted_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `pid` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` varchar(20) NOT NULL,
  `service` varchar(20) NOT NULL,
  `websitetype` varchar(100) NOT NULL,
  `feature` text DEFAULT NULL,
  `termscondition` varchar(1000) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`pid`, `name`, `description`, `price`, `service`, `websitetype`, `feature`, `termscondition`, `created_at`) VALUES
(4, 'Basic Website', 'A static website is a fast, secure, and cost-effective site with fixed content, ideal for businesses needing a professional online presence with simple information and minimal maintenance.', '15000', 'web development', 'Static Website', 'The website will be developed as a static website with a professional and clean design.\nThe website will include 4 pages: Home, About Us, Products, and Contact Us.\nThe design will be fully mobile responsive across all devices.\nBasic SEO optimization will be implemented.\nOne complete website backup will be provided.\nWebsite content will not be changeable after final delivery.', '', '2026-02-13 06:06:03'),
(7, 'Standard Website', 'A semi-dynamic website blends a professional static design with limited dynamic features, enabling product and content updates via an admin panel, with mobile responsiveness, basic SEO, fast performance, and easy management.', '25000', 'website', 'Semi Dynamic Website', 'The website will include 5 pages: Home, About, Contact, Services, and Gallery.\nAn admin panel will be provided to update only product details and descriptions.\nThe package includes a free domain for 1 year and free hosting for 1 year.\nOne backup support service will be provided.\nThe website will have a fully mobile responsive design.\nBasic SEO optimization will be included.\nServer maintenance will be provided for 6 months.', '', '2026-02-13 06:06:03'),
(8, 'Premium Website', 'The website will be fully dynamic with an advanced admin panel for easy content management, mobile responsive design, regular backups, and SEO optimization for maximum visibility.', '25000', 'web development', 'Fully Dynamic Website', 'The website will include 6 pages: Home, About, Services, Gallery, Contact, and Terms & Conditions, along with one additional extra page as required.\nA fully functional admin panel will be provided to manage and update every section of the website.\nThe website will include setup and optimization of a Google Business Profile.\nThe website will be fully mobile responsive across all devices.\nAdvanced SEO optimization will be implemented to improve search engine visibility.', '', '2026-02-13 06:06:03'),
(9, 'Basic Package For Social Media Marketing', 'Basic SMM package includes Instagram & Facebook management with 3 posts and 2 reels per month, including captions, hashtags, scheduling, and brand-focused designs.', '7000', 'Digital Marketing', 'Static Website', 'Social media platform handling will be provided for Instagram and Facebook.\n3 creative posts will be designed and published every month.\n2 engaging reels or stories will be created each month using AI-generated content where required.\nCaptions, relevant hashtags, and post scheduling will be professionally managed.\nAll designs and content will be brand-aligned and focused on local marketing strategies.', '', '2026-02-13 06:06:03'),
(10, 'Premium Package For Social Media Marketing', 'Premium package includes complete Instagram, Facebook, and Google Business management with 10 posts & 5 reels per month, brand-aligned content, captions, hashtags, scheduling, and full profile setup & maintenance.', '35000', 'Digital Marketing', 'Static Website', 'Platform handling will be provided for Instagram, Facebook, and Google Business Profile.\n10 creative posts will be designed and published each month.\n5 engaging reels or stories will be created and shared every month.\nCaptions, relevant hashtags, and post scheduling will be professionally managed.\nAll content will follow a brand-aligned design strategy.\nGoogle Business Profile will be created and regularly maintained.', '', '2026-02-13 06:06:03'),
(11, 'Medium Package For Social Media  Marketing', 'Package includes 8 creatives post, 8 reels/stories & 2 ads campaign Insta.', '10000', 'Digital Marketing', 'Medium Social Media Pack', '8 creative posts will be designed and published each month.\n8 engaging reels or stories will be created and shared monthly.\nCaptions, relevant hashtags, and post scheduling will be professionally managed.\nAll content will feature brand-aligned designs with a focus on local marketing.\nRun 2 Instagram ad campaigns.', '', '2026-02-13 06:06:03'),
(12, 'E-Commerce', 'Customized eCommerce website with secure payment gateway, 1-year domain & hosting (up to 50 products), standard SEO, custom admin panel, 1-year maintenance & backup support, mobile responsive design, fast search/filter, and easy checkout.', '65000', 'web development', 'E-Commerce Website', 'Customized pages will be designed according to your business requirements.\nA secure payment gateway will be integrated into the website.\nDomain and hosting will be provided for 1 year (limited to 50 products).\nStandard SEO optimization will be implemented.\nA customized admin panel will be provided for easy website management.\nServer maintenance will be provided for 1 year.\nBackup support will be included.\nThe website will feature a fully mobile responsive design.\nFast search and product filtering functionality will be implemented.\nAn easy and smooth checkout process will be integrated.', '', '2026-02-13 06:06:03'),
(13, 'aasdfg', 'asdfghj\nasdfghj', '3456', 'asdfghj', 'Fully Dynamic Website', 'sadfghj\nasdfghj', '', '2026-03-30 08:49:37'),
(14, 'ASADS', 'SDAFG', '45666', 'FDSG', 'Basic Social media Package', 'AFDGF', '', '2026-03-30 08:50:19');

-- --------------------------------------------------------

--
-- Table structure for table `payroll`
--

CREATE TABLE `payroll` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `month` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `basic_salary` decimal(10,2) NOT NULL,
  `allowances` decimal(10,2) DEFAULT 0.00,
  `deductions` decimal(10,2) DEFAULT 0.00,
  `net_salary` decimal(10,2) NOT NULL,
  `status` enum('Unpaid','Paid') DEFAULT 'Unpaid',
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payslips`
--

CREATE TABLE `payslips` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `pay_period` varchar(20) NOT NULL,
  `pay_date` date NOT NULL,
  `paid_days` int(11) NOT NULL DEFAULT 30,
  `lop_days` int(11) NOT NULL DEFAULT 0,
  `earnings_json` text NOT NULL,
  `deductions_json` text NOT NULL,
  `gross_amount` decimal(15,2) NOT NULL,
  `deductions_total` decimal(15,2) NOT NULL,
  `net_amount` decimal(15,2) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pinned_chats`
--

CREATE TABLE `pinned_chats` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `contact_id` int(11) NOT NULL,
  `pinned_at` timestamp NULL DEFAULT current_timestamp(),
  `is_group` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pinned_messages`
--

CREATE TABLE `pinned_messages` (
  `id` int(11) NOT NULL,
  `chat_id` int(11) DEFAULT NULL,
  `message_id` int(11) DEFAULT NULL,
  `pinned_at` timestamp NULL DEFAULT current_timestamp(),
  `pin_order` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quotadetail`
--

CREATE TABLE `quotadetail` (
  `qid` int(11) NOT NULL,
  `lead_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `company_name` varchar(25) NOT NULL,
  `person_name` varchar(25) NOT NULL,
  `mobile` varchar(25) NOT NULL,
  `email` varchar(25) NOT NULL,
  `meeting_address` varchar(100) NOT NULL,
  `p_name` varchar(100) NOT NULL,
  `p_description` text DEFAULT NULL,
  `p_price` varchar(10) NOT NULL,
  `discount_amount` varchar(50) DEFAULT '0',
  `p_service` varchar(25) NOT NULL,
  `p_websitetype` varchar(25) NOT NULL,
  `p_feature` text DEFAULT NULL,
  `p_terms` text DEFAULT NULL,
  `addon_hosting` varchar(10) NOT NULL,
  `addon_server` varchar(10) NOT NULL,
  `addon_domain` varchar(10) NOT NULL,
  `addon_maintenance` varchar(10) NOT NULL,
  `api` varchar(10) NOT NULL,
  `ads` varchar(10) NOT NULL,
  `gst_percent` varchar(10) NOT NULL,
  `gst_amount` varchar(10) NOT NULL,
  `addon_total` varchar(10) NOT NULL,
  `grand_total` varchar(10) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quotadetail`
--

INSERT INTO `quotadetail` (`qid`, `lead_id`, `created_by`, `company_name`, `person_name`, `mobile`, `email`, `meeting_address`, `p_name`, `p_description`, `p_price`, `discount_amount`, `p_service`, `p_websitetype`, `p_feature`, `p_terms`, `addon_hosting`, `addon_server`, `addon_domain`, `addon_maintenance`, `api`, `ads`, `gst_percent`, `gst_amount`, `addon_total`, `grand_total`, `created_at`) VALUES
(1, NULL, NULL, 'Arbuda transport', 'dipak patel', '9824095556', '', 'rakhiyal ahmedabad', 'E-Commerce', 'Customized eCommerce website with secure payment gateway, 1-year domain & hosting (up to 50 products), standard SEO, custom admin panel, 1-year maintenance & backup support, mobile responsive design, fast search/filter, and easy checkout.', '65000', '0', 'web development', 'E-Commerce Website', 'Customized pages will be designed according to your business requirements.\nA secure payment gateway will be integrated into the website.\nDomain and hosting will be provided for 1 year (limited to 50 products).\nStandard SEO optimization will be implemented.\nA customized admin panel will be provided for easy website management.\nServer maintenance will be provided for 1 year.\nBackup support will be included.\nThe website will feature a fully mobile responsive design.\nFast search and product filtering functionality will be implemented.\nAn easy and smooth checkout process will be integrated.', '', '0', '0', '0', '0', '0', '0', '0', '0', '0', '65000', '2026-05-13 12:37:39'),
(2, NULL, NULL, 'Arbuda transport', 'dipak patel', '9824095556', '', 'rakhiyal ahmedabad', 'Premium Website', 'The website will be fully dynamic with an advanced admin panel for easy content management, mobile responsive design, regular backups, and SEO optimization for maximum visibility.', '25000', '0', 'web development', 'Fully Dynamic Website', 'The website will include 6 pages: Home, About, Services, Gallery, Contact, and Terms & Conditions, along with one additional extra page as required.\nA fully functional admin panel will be provided to manage and update every section of the website.\nThe website will include setup and optimization of a Google Business Profile.\nThe website will be fully mobile responsive across all devices.\nAdvanced SEO optimization will be implemented to improve search engine visibility.', '', '0', '0', '0', '0', '0', '0', '0', '0', '0', '25000', '2026-05-13 12:45:08'),
(3, NULL, NULL, 'Arbuda transport', 'dipak patel', '9824095556', '', 'rakhiyal ahmedabad', 'Basic Website', 'A static website is a fast, secure, and cost-effective site with fixed content, ideal for businesses needing a professional online presence with simple information and minimal maintenance.', '15000', '0', 'web development', 'Static Website', 'The website will be developed as a static website with a professional and clean design.\nThe website will include 4 pages: Home, About Us, Products, and Contact Us.\nThe design will be fully mobile responsive across all devices.\nBasic SEO optimization will be implemented.\nOne complete website backup will be provided.\nWebsite content will not be changeable after final delivery.', '', '0', '0', '0', '0', '0', '0', '0', '0', '0', '15000', '2026-05-19 05:48:55'),
(4, NULL, NULL, 'INT PROJECTS', 'Hemant verma', '8264121648', '', 'Vastrapur', 'Basic Website', 'A static website is a fast, secure, and cost-effective site with fixed content, ideal for businesses needing a professional online presence with simple information and minimal maintenance.', '15000', '0', 'web development', 'Static Website', 'The website will be developed as a static website with a professional and clean design.\nThe website will include 4 pages: Home, About Us, Products, and Contact Us.\nThe design will be fully mobile responsive across all devices.\nBasic SEO optimization will be implemented.\nOne complete website backup will be provided.\nWebsite content will not be changeable after final delivery.\nAdmin & User Management Product SpecificationModule Quotation & Invoice Generation PDF Download & Email Support Expense Management Material Expense Labor Expense Miscellaneous Expense Profit & Loss Reports Dashboard & Analytics File & PPT Link Management Complete History & Records', '', '0', '0', '0', '0', '0', '0', '0', '0', '0', '15000', '2026-05-25 12:48:00'),
(5, NULL, NULL, 'Nine Events', 'jay', '092274 95969', '', '', 'Premium Website', 'The website will be fully dynamic with an advanced admin panel for easy content management, mobile responsive design, regular backups, and SEO optimization for maximum visibility.', '25000', '0', 'web development', 'Fully Dynamic Website', 'The website will include 6 pages: Home, About, Services, Gallery, Contact, and Terms & Conditions, along with one additional extra page as required.\nA fully functional admin panel will be provided to manage and update every section of the website.\nThe website will include setup and optimization of a Google Business Profile.\nThe website will be fully mobile responsive across all devices.\nAdvanced SEO optimization will be implemented to improve search engine visibility.', '', '0', '0', '0', '0', '0', '0', '0', '0', '0', '25000', '2026-05-29 09:53:20'),
(6, NULL, NULL, 'Arbuda transport', 'dipak patel', '9824095556', '', 'rakhiyal ahmedabad', 'aasdfg', 'asdfghj\nasdfghj', '3456', '0', 'asdfghj', 'Fully Dynamic Website', 'sadfghj\nasdfghj', '', '2000', '0', '0', '0', '0', '0', '0', '0', '2000', '5456', '2026-06-02 10:52:45'),
(7, NULL, NULL, 'Anchor Soeb (Jimmy) - Cor', '', '099799 74441', '', '', 'Premium Package For Social Media Marketing', 'Premium package includes complete Instagram, Facebook, and Google Business management with 10 posts & 5 reels per month, brand-aligned content, captions, hashtags, scheduling, and full profile setup & maintenance.', '35000', '0', 'Digital Marketing', 'Static Website', 'Platform handling will be provided for Instagram, Facebook, and Google Business Profile.\n10 creative posts will be designed and published each month.\n5 engaging reels or stories will be created and shared every month.\nCaptions, relevant hashtags, and post scheduling will be professionally managed.\nAll content will follow a brand-aligned design strategy.\nGoogle Business Profile will be created and regularly maintained.', '', '0', '0', '0', '0', '0', '0', '0', '0', '0', '35000', '2026-06-03 13:36:18'),
(8, NULL, NULL, 'hotel Ayaansh', 'sunil', '7572802392', '', 'vadodara', 'Premium Website', 'The website will be fully dynamic with an advanced admin panel for easy content management, mobile responsive design, regular backups, and SEO optimization for maximum visibility.', '25000', '0', 'web development', 'Fully Dynamic Website', 'The website will include 6 pages: Home, About, Services, Gallery, Contact, and Terms & Conditions, along with one additional extra page as required.\nA fully functional admin panel will be provided to manage and update every section of the website.\nThe website will include setup and optimization of a Google Business Profile.\nThe website will be fully mobile responsive across all devices.\nAdvanced SEO optimization will be implemented to improve search engine visibility.', '', '0', '0', '0', '0', '0', '0', '0', '0', '0', '25000', '2026-07-14 12:19:22');

-- --------------------------------------------------------

--
-- Table structure for table `quotations`
--

CREATE TABLE `quotations` (
  `id` int(11) NOT NULL,
  `lead_id` int(11) NOT NULL,
  `quotation_number` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `status` enum('pending','sent','accepted','rejected') DEFAULT 'pending',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `screenshot_alerts`
--

CREATE TABLE `screenshot_alerts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `message_id` bigint(20) UNSIGNED NOT NULL,
  `viewer_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `notified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subtasks`
--

CREATE TABLE `subtasks` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `is_done` tinyint(1) DEFAULT 0,
  `is_completed` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `task_title` varchar(255) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `task_date` date NOT NULL,
  `status` enum('Not started','In progress','Done') DEFAULT 'Not started',
  `assigned_date` date DEFAULT NULL,
  `completed_date` datetime DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_daily`
--

CREATE TABLE `task_daily` (
  `id` int(11) NOT NULL,
  `tid` int(11) NOT NULL,
  `sid` int(11) NOT NULL,
  `completed_date` date NOT NULL,
  `status` varchar(50) DEFAULT 'Not Started',
  `completed_subtasks` text DEFAULT NULL,
  `remarks` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_excel_data`
--

CREATE TABLE `task_excel_data` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `row_number` int(11) DEFAULT NULL,
  `col_data` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_master`
--

CREATE TABLE `task_master` (
  `tid` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `sid` int(11) NOT NULL,
  `active` tinyint(1) DEFAULT 1,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `typing_indicators`
--

CREATE TABLE `typing_indicators` (
  `user_id` int(11) NOT NULL,
  `contact_id` int(11) NOT NULL,
  `is_typing` tinyint(1) DEFAULT 0,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `company` varchar(255) DEFAULT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'sales',
  `created_at` datetime DEFAULT current_timestamp(),
  `status` varchar(20) NOT NULL DEFAULT 'inactive',
  `key_created_at` timestamp NULL DEFAULT NULL,
  `public_key` varchar(500) DEFAULT NULL,
  `avatar` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `phone`, `company`, `role`, `created_at`, `status`, `key_created_at`, `public_key`, `avatar`) VALUES
(64, 'dhruvin', NULL, '$2y$10$az0LPwtwsPbXww.NsJ1fB.YJUXpeZvUPcFzl.z9bbFSSzdB/Nmeqi', NULL, NULL, 'admin', '2026-05-12 12:15:45', 'active', NULL, NULL, 'uploads/avatars/user_64_1778591932.jpg'),
(65, 'Shruti', NULL, '$2y$10$.FG2sD3oEeUTJL/xraywQe8hZBQgorO3e8J1gRS6paiW05LFNUzO6', NULL, NULL, 'sales', '2026-05-12 12:19:29', 'active', NULL, NULL, NULL),
(66, 'jasmin', NULL, '$2y$10$8ctrk/Tv6WYs3Txbz95ujeIrEfOW8nzNS1yKPaUFnzQYeGbi.xK9G', NULL, NULL, 'sales', '2026-05-12 12:22:05', 'active', NULL, NULL, NULL),
(67, 'pooja', NULL, '$2y$10$N27oS1EjwpmkwK0cetN.GurFumRWkF7H2pUlYkXj0bqaOXDqYoLiS', NULL, NULL, 'tech', '2026-05-18 06:59:49', 'pending', NULL, NULL, NULL),
(68, 'vtl', NULL, '$2y$10$LyjSlMWmnRvPWxXcowdpReTRDKldUDhPnCjA8Lwtdk2NDOkUaI6Au', NULL, NULL, 'admin', '2026-07-06 06:18:58', 'active', NULL, NULL, NULL),
(69, 'Nirali', NULL, '$2y$10$7Vo12VsgvwQXRIU1BR0MVub/ClqQJV08CohUMx7iPWJNxoqJPkYgS', NULL, NULL, 'sales', '2026-07-09 06:34:59', 'active', NULL, NULL, NULL),
(70, 'Admin@gmail.com', NULL, '$2y$10$jxI4aYu6p2n6pyz.SlIz4.zadOSmMg28OLJxXeCnp0he0IZFk.3eO', NULL, NULL, 'admin', '2026-07-14 09:32:07', 'active', NULL, NULL, NULL),
(71, 'Dhrumil', NULL, '$2y$10$5XJuVC2CYM4ntPy08qYH4.yIIQJZqFAGWzD1iFV9Ovj4zqDJbTwxC', NULL, NULL, 'sales', '2026-07-17 07:34:49', 'active', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_profiles`
--

CREATE TABLE `user_profiles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user_profiles`
--

INSERT INTO `user_profiles` (`id`, `user_id`, `full_name`, `email`, `phone`, `photo`, `updated_at`) VALUES
(18, 65, '', '', '', NULL, '2026-05-12 12:21:31'),
(19, 66, '', '', '', NULL, '2026-05-12 12:22:30'),
(20, 64, '', '', '', '0', '2026-07-08 07:15:08'),
(21, 67, '', '', '', NULL, '2026-05-18 06:59:49'),
(22, 69, 'Nirali Valand', 'niralivaland76@gmail.com', '9173814766', NULL, '2026-07-09 06:34:59'),
(23, 71, '', '', '', NULL, '2026-07-17 07:35:49');

-- --------------------------------------------------------

--
-- Table structure for table `user_status`
--

CREATE TABLE `user_status` (
  `user_id` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'offline',
  `status_message` varchar(255) DEFAULT NULL,
  `last_seen` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_status`
--

INSERT INTO `user_status` (`user_id`, `status`, `status_message`, `last_seen`) VALUES
(64, 'offline', NULL, '2026-07-06 06:24:59'),
(65, 'offline', NULL, '2026-05-28 06:29:09'),
(66, 'offline', NULL, '2026-05-19 11:43:55'),
(68, 'offline', NULL, '2026-07-06 06:19:57'),
(69, 'offline', NULL, '2026-07-18 09:22:52'),
(70, 'offline', NULL, '2026-07-17 07:06:19'),
(71, 'offline', NULL, '2026-07-17 09:02:24');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_user_date` (`user_id`,`date`);

--
-- Indexes for table `chat_contact_meta`
--
ALTER TABLE `chat_contact_meta`
  ADD PRIMARY KEY (`owner_id`,`contact_id`),
  ADD KEY `idx_owner` (`owner_id`),
  ADD KEY `idx_contact` (`contact_id`);

--
-- Indexes for table `chat_files`
--
ALTER TABLE `chat_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conv` (`sender_id`,`receiver_id`),
  ADD KEY `idx_type` (`file_type`);

--
-- Indexes for table `chat_groups`
--
ALTER TABLE `chat_groups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chat_group_members`
--
ALTER TABLE `chat_group_members`
  ADD PRIMARY KEY (`group_id`,`user_id`);

--
-- Indexes for table `chat_preferences`
--
ALTER TABLE `chat_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_chat` (`user_id`,`contact_id`,`is_group`);

--
-- Indexes for table `emails`
--
ALTER TABLE `emails`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`);

--
-- Indexes for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `email_templates`
--
ALTER TABLE `email_templates`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employee_emails`
--
ALTER TABLE `employee_emails`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hr_candidates`
--
ALTER TABLE `hr_candidates`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `leads`
--
ALTER TABLE `leads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assigned_to` (`assigned_to`),
  ADD KEY `idx_company_name` (`company_name`),
  ADD KEY `idx_mobile` (`mobile`),
  ADD KEY `idx_person_name` (`person_name`);

--
-- Indexes for table `leaves`
--
ALTER TABLE `leaves`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_expires_at` (`expires_at`),
  ADD KEY `idx_parent_id` (`parent_id`),
  ADD KEY `idx_read_at` (`read_at`),
  ADD KEY `idx_msg_type` (`type`),
  ADD KEY `idx_edited_at` (`edited_at`),
  ADD KEY `idx_mentions` (`created_at`),
  ADD KEY `idx_starred` (`is_starred`),
  ADD KEY `idx_edited` (`edited_at`),
  ADD KEY `idx_delivered_at` (`delivered_at`);

--
-- Indexes for table `message_archive`
--
ALTER TABLE `message_archive`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sender` (`sender_id`),
  ADD KEY `idx_receiver` (`receiver_id`),
  ADD KEY `idx_original` (`original_id`),
  ADD KEY `idx_archived_messages` (`archived_at`);

--
-- Indexes for table `message_edits`
--
ALTER TABLE `message_edits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `message_id` (`message_id`);

--
-- Indexes for table `message_reactions`
--
ALTER TABLE `message_reactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_user_msg` (`message_id`,`user_id`),
  ADD KEY `idx_msg` (`message_id`);

--
-- Indexes for table `muted_chats`
--
ALTER TABLE `muted_chats`
  ADD PRIMARY KEY (`user_id`,`contact_id`,`is_group`);

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`pid`);

--
-- Indexes for table `payroll`
--
ALTER TABLE `payroll`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_user_month_year` (`user_id`,`month`,`year`);

--
-- Indexes for table `payslips`
--
ALTER TABLE `payslips`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `pay_period` (`pay_period`);

--
-- Indexes for table `pinned_chats`
--
ALTER TABLE `pinned_chats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_pin` (`user_id`,`contact_id`);

--
-- Indexes for table `pinned_messages`
--
ALTER TABLE `pinned_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `message_id` (`message_id`),
  ADD KEY `idx_pinned_messages` (`chat_id`);

--
-- Indexes for table `quotadetail`
--
ALTER TABLE `quotadetail`
  ADD PRIMARY KEY (`qid`);

--
-- Indexes for table `quotations`
--
ALTER TABLE `quotations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lead_id` (`lead_id`);

--
-- Indexes for table `screenshot_alerts`
--
ALTER TABLE `screenshot_alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sender` (`sender_id`,`notified`),
  ADD KEY `idx_msg` (`message_id`);

--
-- Indexes for table `subtasks`
--
ALTER TABLE `subtasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subtasks_ibfk_1` (`task_id`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `task_daily`
--
ALTER TABLE `task_daily`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_daily_task` (`tid`,`sid`,`completed_date`);

--
-- Indexes for table `task_excel_data`
--
ALTER TABLE `task_excel_data`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`);

--
-- Indexes for table `task_master`
--
ALTER TABLE `task_master`
  ADD PRIMARY KEY (`tid`);

--
-- Indexes for table `typing_indicators`
--
ALTER TABLE `typing_indicators`
  ADD PRIMARY KEY (`user_id`,`contact_id`),
  ADD KEY `idx_contact_typing` (`contact_id`,`is_typing`,`updated_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `user_status`
--
ALTER TABLE `user_status`
  ADD PRIMARY KEY (`user_id`),
  ADD KEY `idx_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_files`
--
ALTER TABLE `chat_files`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_groups`
--
ALTER TABLE `chat_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_preferences`
--
ALTER TABLE `chat_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `emails`
--
ALTER TABLE `emails`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_templates`
--
ALTER TABLE `email_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_emails`
--
ALTER TABLE `employee_emails`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hr_candidates`
--
ALTER TABLE `hr_candidates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leads`
--
ALTER TABLE `leads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=386;

--
-- AUTO_INCREMENT for table `leaves`
--
ALTER TABLE `leaves`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `message_archive`
--
ALTER TABLE `message_archive`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `message_edits`
--
ALTER TABLE `message_edits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `message_reactions`
--
ALTER TABLE `message_reactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `pid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `payroll`
--
ALTER TABLE `payroll`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payslips`
--
ALTER TABLE `payslips`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pinned_chats`
--
ALTER TABLE `pinned_chats`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pinned_messages`
--
ALTER TABLE `pinned_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quotadetail`
--
ALTER TABLE `quotadetail`
  MODIFY `qid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `quotations`
--
ALTER TABLE `quotations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `screenshot_alerts`
--
ALTER TABLE `screenshot_alerts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subtasks`
--
ALTER TABLE `subtasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_daily`
--
ALTER TABLE `task_daily`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_excel_data`
--
ALTER TABLE `task_excel_data`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `task_master`
--
ALTER TABLE `task_master`
  MODIFY `tid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `user_profiles`
--
ALTER TABLE `user_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD CONSTRAINT `fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

-- 1. Create missing activity_logs table
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `username` VARCHAR(100) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Create missing meetings table
CREATE TABLE IF NOT EXISTS `meetings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `lead_id` INT NOT NULL,
  `meeting_title` VARCHAR(255) NOT NULL,
  `meeting_type` VARCHAR(100) NOT NULL,
  `meeting_start` DATETIME NOT NULL,
  `meeting_end` DATETIME NOT NULL,
  `meeting_address` TEXT DEFAULT NULL,
  `meeting_notes` TEXT DEFAULT NULL,
  `meeting_status` VARCHAR(50) DEFAULT 'Pending',
  `assigned_to` INT DEFAULT NULL,
  `created_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `lead_id` (`lead_id`),
  KEY `assigned_to` (`assigned_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Add new fields and search indexes to leads table
ALTER TABLE `leads` 
  ADD COLUMN IF NOT EXISTS `meeting_status` VARCHAR(50) DEFAULT 'Pending',
  ADD COLUMN IF NOT EXISTS `call_status` VARCHAR(50) DEFAULT 'Call Not Received',
  ADD INDEX IF NOT EXISTS `idx_company_name` (`company_name`),
  ADD INDEX IF NOT EXISTS `idx_mobile` (`mobile`),
  ADD INDEX IF NOT EXISTS `idx_person_name` (`person_name`);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
