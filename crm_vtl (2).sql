-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Mar 10, 2026 at 04:59 AM
-- Server version: 8.4.7
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `crm_vtl`
--

-- --------------------------------------------------------

--
-- Table structure for table `leads`
--

DROP TABLE IF EXISTS `leads`;
CREATE TABLE IF NOT EXISTS `leads` (
  `id` int NOT NULL AUTO_INCREMENT,
  `company_name` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `person_name` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `mobile` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `website` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `followup` datetime DEFAULT NULL,
  `meeting_datetime` datetime DEFAULT NULL,
  `meeting_address` text COLLATE utf8mb4_general_ci,
  `status` enum('pending','running','confirm','dead') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `note` text COLLATE utf8mb4_general_ci,
  `remarks` text COLLATE utf8mb4_general_ci,
  `assigned_to` int DEFAULT NULL,
  `created_by` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `assigned_to` (`assigned_to`)
) ENGINE=InnoDB AUTO_INCREMENT=2008 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

DROP TABLE IF EXISTS `packages`;
CREATE TABLE IF NOT EXISTS `packages` (
  `pid` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `price` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `service` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `websitetype` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `feature` text COLLATE utf8mb4_general_ci,
  `termscondition` varchar(1000) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`pid`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
(12, 'E-Commerce', 'Customized eCommerce website with secure payment gateway, 1-year domain & hosting (up to 50 products), standard SEO, custom admin panel, 1-year maintenance & backup support, mobile responsive design, fast search/filter, and easy checkout.', '60000', 'web development', 'E-Commerce Website', 'Customized pages will be designed according to your business requirements.\nA secure payment gateway will be integrated into the website.\nDomain and hosting will be provided for 1 year (limited to 50 products).\nStandard SEO optimization will be implemented.\nA customized admin panel will be provided for easy website management.\nServer maintenance will be provided for 1 year.\nBackup support will be included.\nThe website will feature a fully mobile responsive design.\nFast search and product filtering functionality will be implemented.\nAn easy and smooth checkout process will be integrated.', '', '2026-02-13 06:06:03');

-- --------------------------------------------------------

--
-- Table structure for table `quotadetail`
--

DROP TABLE IF EXISTS `quotadetail`;
CREATE TABLE IF NOT EXISTS `quotadetail` (
  `qid` int NOT NULL AUTO_INCREMENT,
  `company_name` varchar(25) COLLATE utf8mb4_general_ci NOT NULL,
  `person_name` varchar(25) COLLATE utf8mb4_general_ci NOT NULL,
  `mobile` varchar(25) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(25) COLLATE utf8mb4_general_ci NOT NULL,
  `meeting_address` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `p_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `p_description` text COLLATE utf8mb4_general_ci,
  `p_price` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `discount_amount` varchar(50) COLLATE utf8mb4_general_ci DEFAULT '0',
  `p_service` varchar(25) COLLATE utf8mb4_general_ci NOT NULL,
  `p_websitetype` varchar(25) COLLATE utf8mb4_general_ci NOT NULL,
  `p_feature` text COLLATE utf8mb4_general_ci,
  `p_terms` text COLLATE utf8mb4_general_ci,
  `addon_hosting` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `addon_server` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `addon_domain` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `addon_maintenance` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `api` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `ads` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `gst_percent` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `gst_amount` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `addon_total` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `grand_total` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`qid`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subtasks`
--

DROP TABLE IF EXISTS `subtasks`;
CREATE TABLE IF NOT EXISTS `subtasks` (
  `id` int NOT NULL AUTO_INCREMENT,
  `task_id` int NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `is_done` tinyint(1) DEFAULT '0',
  `is_completed` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `subtasks_ibfk_1` (`task_id`)
) ENGINE=InnoDB AUTO_INCREMENT=99 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subtasks`
--

INSERT INTO `subtasks` (`id`, `task_id`, `title`, `is_done`, `is_completed`, `created_at`) VALUES
(80, 25, '50 cold calls', 0, 0, '2026-03-05 10:35:22'),
(81, 25, '50 usa', 0, 0, '2026-03-05 10:35:22'),
(82, 26, '50 cold calls', 0, 0, '2026-03-05 10:35:22'),
(83, 26, '50 usa', 0, 0, '2026-03-05 10:35:22'),
(84, 27, 'ac', 0, 0, '2026-03-05 11:13:54'),
(85, 27, 'abc', 0, 0, '2026-03-05 11:13:54'),
(86, 27, 'xys', 0, 0, '2026-03-05 11:13:54'),
(87, 28, 'abc2', 0, 0, '2026-03-05 11:13:54'),
(88, 28, 'abc3', 0, 0, '2026-03-05 11:13:54'),
(91, 73, 'djjf', 1, 0, '2026-03-05 13:12:13'),
(92, 73, 'fgfhf', 1, 0, '2026-03-05 13:12:13'),
(93, 74, '8t8ytruty', 1, 0, '2026-03-06 05:40:15'),
(94, 74, 'eturutru', 1, 0, '2026-03-06 05:40:15'),
(95, 74, 'rtrytyuyt', 1, 0, '2026-03-06 05:40:15'),
(96, 75, 'fggfhg', 1, 0, '2026-03-06 05:59:22'),
(97, 75, 'bghjhjmk', 1, 0, '2026-03-06 05:59:22'),
(98, 75, 'sdggfhg', 1, 0, '2026-03-06 05:59:22');

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

DROP TABLE IF EXISTS `tasks`;
CREATE TABLE IF NOT EXISTS `tasks` (
  `id` int NOT NULL AUTO_INCREMENT,
  `task_title` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `user_id` int NOT NULL,
  `task_date` date NOT NULL,
  `status` enum('Not started','In progress','Done') COLLATE utf8mb4_general_ci DEFAULT 'Not started',
  `assigned_date` date DEFAULT NULL,
  `completed_date` datetime DEFAULT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `created_by` int DEFAULT NULL,
  `assigned_to` int DEFAULT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=80 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_daily`
--

DROP TABLE IF EXISTS `task_daily`;
CREATE TABLE IF NOT EXISTS `task_daily` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tid` int NOT NULL,
  `sid` int NOT NULL,
  `completed_date` date NOT NULL,
  `status` varchar(50) DEFAULT 'Not Started',
  `completed_subtasks` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_daily_task` (`tid`,`sid`,`completed_date`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_excel_data`
--

DROP TABLE IF EXISTS `task_excel_data`;
CREATE TABLE IF NOT EXISTS `task_excel_data` (
  `id` int NOT NULL AUTO_INCREMENT,
  `task_id` int NOT NULL,
  `row_number` int DEFAULT NULL,
  `col_data` text COLLATE utf8mb4_general_ci,
  PRIMARY KEY (`id`),
  KEY `task_id` (`task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `task_master`
--

DROP TABLE IF EXISTS `task_master`;
CREATE TABLE IF NOT EXISTS `task_master` (
  `tid` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `sid` int NOT NULL,
  `active` tinyint(1) DEFAULT '1',
  `status` enum('active','inactive') COLLATE utf8mb4_general_ci DEFAULT 'active',
  PRIMARY KEY (`tid`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `role` enum('admin','sales','support','hr','project','marketing','client') COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=MyISAM AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `created_at`) VALUES
(22, 'dhruvin', '$2y$10$UXYm.TQNIbwSGH1Aj6SJL.6Wbxm0BloqQBj2ZzF3gubTpXehsrQZC', 'admin', '2026-03-05 15:54:37'),
(23, 'Dhrumil', '$2y$10$OcWV5PBxObswbs2ErmpL0eDxqVRcFTWWeV0EZyk8q5PVepuQa9CX2', 'sales', '2026-03-05 16:02:53'),
(24, 'Shruti', '$2y$10$tAjLv.Q0qXNTVSv2OAoFGevzBo.yRnua0LlDQjjBqHT0fVzTtJa8W', 'sales', '2026-03-05 16:03:15');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
