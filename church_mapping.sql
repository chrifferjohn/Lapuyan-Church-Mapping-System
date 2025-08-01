-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 29, 2025 at 02:17 PM
-- Server version: 10.4.18-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `church_mapping`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `create_indexes_if_not_exist` ()   BEGIN
    -- Check if church_members table exists
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_name = 'church_members') THEN
        -- Create indexes for church_members
        IF NOT EXISTS (SELECT 1 FROM information_schema.statistics WHERE table_name = 'church_members' AND index_name = 'idx_member_church') THEN
            CREATE INDEX idx_member_church ON church_members(church_id);
        END IF;
        
        IF NOT EXISTS (SELECT 1 FROM information_schema.statistics WHERE table_name = 'church_members' AND index_name = 'idx_member_email') THEN
            CREATE INDEX idx_member_email ON church_members(email);
        END IF;
        
        IF NOT EXISTS (SELECT 1 FROM information_schema.statistics WHERE table_name = 'church_members' AND index_name = 'idx_member_status') THEN
            CREATE INDEX idx_member_status ON church_members(status);
        END IF;
    END IF;

    -- Check if member_logins table exists
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_name = 'member_logins') THEN
        IF NOT EXISTS (SELECT 1 FROM information_schema.statistics WHERE table_name = 'member_logins' AND index_name = 'idx_member_login') THEN
            CREATE INDEX idx_member_login ON member_logins(member_id, login_time);
        END IF;
    END IF;

    -- Check if church_visitors table exists
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_name = 'church_visitors') THEN
        IF NOT EXISTS (SELECT 1 FROM information_schema.statistics WHERE table_name = 'church_visitors' AND index_name = 'idx_visitor_church') THEN
            CREATE INDEX idx_visitor_church ON church_visitors(church_id, visit_time);
        END IF;
    END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `church_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `is_public` tinyint(1) DEFAULT 0,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `church_id`, `title`, `content`, `is_public`, `created_at`) VALUES
(2, 9, 'te', 'yo', 0, '2025-06-03 23:10:28');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `church_id` int(11) NOT NULL,
  `sender_type` enum('admin','member','visitor') NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_type` enum('admin','member','visitor') NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `additional_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`additional_data`)),
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `church_id`, `sender_type`, `sender_id`, `receiver_type`, `receiver_id`, `message`, `additional_data`, `is_read`, `created_at`) VALUES
(1, 9, 'admin', 2, 'member', 2, 'Welcome to our church! How can I help you today?', NULL, 0, '2025-07-07 00:15:49'),
(2, 9, 'member', 2, 'admin', 2, 'Thank you! I would like to know about upcoming events.', NULL, 0, '2025-07-07 01:15:49'),
(3, 9, 'admin', 2, 'member', 2, 'We have a prayer meeting this Sunday at 9 AM. Would you like to join?', NULL, 0, '2025-07-07 01:45:49'),
(4, 9, 'member', 2, 'admin', 2, 'Yes, I would love to attend! What should I bring?', NULL, 0, '2025-07-07 02:00:49'),
(5, 1, 'member', 3, 'admin', 1, 'good pm', NULL, 1, '2025-07-07 02:16:01'),
(6, 1, 'admin', 1, 'member', 3, 'yes po?', NULL, 1, '2025-07-07 02:19:06'),
(7, 1, 'visitor', 0, 'admin', 1, 'hi', '{\"visitor_name\":\"Visitor\",\"visitor_email\":\"\",\"is_visitor_message\":true}', 1, '2025-07-07 02:39:43'),
(8, 1, 'admin', 1, 'member', 3, 'yes kuya', NULL, 1, '2025-07-07 02:40:13'),
(9, 1, 'admin', 1, 'visitor', 0, 'yes po', '{\"is_admin_response\":true}', 0, '2025-07-07 02:40:35'),
(10, 1, 'admin', 1, 'visitor', 0, 'whats?', '{\"is_admin_response\":true}', 0, '2025-07-07 02:44:55'),
(11, 1, 'visitor', 0, 'admin', 1, 'unsa oras simba ninyo po?', '{\"visitor_name\":\"Guest\",\"visitor_email\":\"\",\"is_visitor_message\":true}', 1, '2025-07-07 02:45:49');

-- --------------------------------------------------------

--
-- Table structure for table `churches`
--

CREATE TABLE `churches` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `type` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_members` int(11) DEFAULT 0,
  `male_members` int(11) DEFAULT 0,
  `female_members` int(11) DEFAULT 0,
  `youth_members` int(11) DEFAULT 0,
  `contact` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `website` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `churches`
--

INSERT INTO `churches` (`id`, `name`, `latitude`, `longitude`, `type`, `address`, `created_at`, `total_members`, `male_members`, `female_members`, `youth_members`, `contact`, `email`, `website`, `description`, `image`, `status`) VALUES
(1, 'Iglesia Ni Cristo - Lokal ng Lapuyan', 7.63096268, 123.20205544, 'Iglesia Ni Cristo', 'Lapuyan, Zamboanga del Surs', '2025-06-01 13:35:50', 105, 50, 40, 10, '09381121896', 'langomezchriff795@gmail.com', '', 'INC', NULL, 'active'),
(3, 'Immaculate Concepcion Parish', 7.63527939, 123.19835754, 'Catholic', 'Lapuyan, Zamboanga del Sur', '2025-06-01 13:57:17', 0, 0, 0, 0, '', '', NULL, NULL, NULL, 'active'),
(4, 'MIGUEL VILLENA MEMORIAL ALLIANCE CHURCH (MVMAC)', 7.68331778, 123.18978675, 'Alliance', 'Lapuyan, Zamboanga del Sur', '2025-06-01 13:57:17', 0, 0, 0, 0, '', '', NULL, NULL, NULL, 'active'),
(5, 'CAMACOP Lapuyan Alliance Tabernacle Church', 7.63575995, 123.19481267, 'Alliance', 'Lapuyan, Zamboanga del Sur', '2025-06-01 13:57:17', 0, 0, 0, 0, '', '', NULL, NULL, NULL, 'active'),
(6, 'Bulawan Catholic Chapel', 7.62402370, 123.24884730, 'Catholic', 'Bulawan, Lapuyan, Zamboanga del Sur', '2025-06-01 13:57:17', 0, 0, 0, 0, '', '', NULL, NULL, NULL, 'active'),
(7, 'Salambuyan Alliance Evangelical Church', 7.62701655, 123.21925626, 'Alliance', 'Salambuyan, Lapuyan, Zamboanga del Sur', '2025-06-01 13:57:17', 0, 0, 0, 0, '', '', NULL, NULL, NULL, 'active'),
(8, 'Lapuyan Alliance Church', 7.63340857, 123.19197418, 'Alliance', 'Lapuyan, Zamboanga del Sur', '2025-06-01 13:57:17', 0, 0, 0, 0, '', '', NULL, NULL, NULL, 'active'),
(9, 'Pampang Alliance Church', 7.64584453, 123.16814073, 'Alliance', 'Pampang, Lapuyan, Zamboanga del Sur', '2025-06-01 13:57:17', 700, 0, 0, 0, '09368943276', 'john@gmail.com', '', 'hi', NULL, 'active'),
(10, 'Mala Alliance Church of CAMACOP Inc.', 7.70320276, 123.20810133, 'Alliance', 'Mala, Lapuyan, Zamboanga del Sur', '2025-06-01 13:57:17', 0, 0, 0, 0, '', '', NULL, NULL, NULL, 'active'),
(21, 'Lapuyan Seventh day Adventist Church', 7.63627138, 123.20138886, 'Seventh Day Adventist', 'Lapuyan, Zamboanga del Sur', '2025-06-01 14:23:52', 0, 0, 0, 0, '', '', NULL, NULL, NULL, 'active'),
(22, 'Bible Baptist Church', 7.63134787, 123.20179478, 'Baptist', 'Lapuyan, Zamboanga del Sur', '2025-06-01 14:23:52', 0, 0, 0, 0, '', '', NULL, NULL, NULL, 'active'),
(23, 'Molum Alliance Church', 7.60623610, 123.24398974, 'Alliance', 'Molum, Lapuyan, Zamboanga del Sur', '2025-06-01 14:23:52', 0, 0, 0, 0, '', '', NULL, NULL, NULL, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `church_activities`
--

CREATE TABLE `church_activities` (
  `id` int(11) NOT NULL,
  `church_id` int(11) NOT NULL,
  `activity_type` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `activity_time` datetime NOT NULL DEFAULT current_timestamp(),
  `user_ip` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `additional_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`additional_data`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `church_activities`
--

INSERT INTO `church_activities` (`id`, `church_id`, `activity_type`, `description`, `activity_time`, `user_ip`, `user_agent`, `additional_data`) VALUES
(3, 9, 'member_login', 'Member logged in successfully', '2025-07-06 17:26:09', '192.168.1.3', NULL, '{\"is_public\": 0}'),
(4, 9, 'announcement_posted', 'New announcement was posted', '2025-07-05 17:56:09', '192.168.1.4', NULL, '{\"is_public\": 1}'),
(5, 9, 'visitor_visit', 'New visitor accessed church information', '2025-07-06 13:56:09', '192.168.1.5', NULL, '{\"is_public\": 1}');

-- --------------------------------------------------------

--
-- Table structure for table `church_admins`
--

CREATE TABLE `church_admins` (
  `id` int(11) NOT NULL,
  `username` varchar(100) DEFAULT NULL,
  `church_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) DEFAULT 'admin',
  `church_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `church_admins`
--

INSERT INTO `church_admins` (`id`, `username`, `church_id`, `name`, `email`, `password`, `role`, `church_name`, `created_at`) VALUES
(1, NULL, NULL, 'John price', 'mar@gmail.com', '$2y$10$74xkEsUwp9FLtqmGYTyMoO7PrquMY3c5S9YUl4ncC8NCbsgYTqELe', 'admin', 'Iglesia Ni Cristo - Lokal ng Lapuyan', '2025-06-03 02:56:14'),
(2, NULL, NULL, 'joylyn mateo', 'john@gmail.com', '$2y$10$306VLxcuur.u1F5PFelQS.0iesWNlgdzDoPYV1E1tNlhXdRLeBNLq', 'admin', 'Pampang Alliance Church', '2025-06-03 13:42:20'),
(3, 'superadmin', NULL, 'Super Admin', 'superadmin@lapuyan.com', '$2y$10$NUJrcGG.iN.OhArqJ3Q09eKIa0oP1VemYNqqcDEXq2/7tU2NzcPBy', 'superadmin', NULL, '2025-06-11 02:41:37'),
(4, NULL, NULL, 'danny', 'dannymapagmahal123@gmail.com', '$2y$10$89PCwmMXkw0G4czJ.wck9uAvybxTsuIoxqRLQPxvOij9SbEt1NH42', 'admin', 'Molum Alliance Church', '2025-06-23 08:15:49'),
(5, NULL, NULL, 'joan langomes', 'joan@gmail.com', '$2y$10$I4MPl9jj07DW47Uk/voLjezw8rkgmZ6yhJd2.4m57cO.IK8QSrp0W', 'admin', 'Molum Alliance Church', '2025-07-29 11:49:45');

-- --------------------------------------------------------

--
-- Table structure for table `church_events`
--

CREATE TABLE `church_events` (
  `id` int(11) NOT NULL,
  `church_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `event_time` time NOT NULL,
  `location` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_private` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `church_events`
--

INSERT INTO `church_events` (`id`, `church_id`, `title`, `description`, `event_date`, `event_time`, `location`, `created_at`, `is_private`) VALUES
(2, 1, 'general cleaning', 'maglimpyo', '2025-06-05', '08:00:00', 'lapuyan', '2025-06-03 03:08:13', 0),
(4, 9, 'ha', 'ha', '2025-06-25', '11:30:00', 'geusr', '2025-06-03 15:06:34', 1);

-- --------------------------------------------------------

--
-- Table structure for table `church_members`
--

CREATE TABLE `church_members` (
  `id` int(11) NOT NULL,
  `church_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `id_picture` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `church_members`
--

INSERT INTO `church_members` (`id`, `church_id`, `name`, `email`, `password`, `phone`, `address`, `id_picture`, `status`, `created_at`, `last_login`) VALUES
(2, 9, 'joylyn sulamban mateo', 'joylynmateosulamban@gmail.com', '$2y$10$2mEphkRF4q2aiStuYLTavuBkTDTQbaTY0hsO9V.jWqf0E7XjP8AJ6', '09381121894', NULL, '683f0442f0122.jpeg', 'approved', '2025-06-03 14:18:43', '2025-06-11 07:43:04'),
(3, 1, 'chriff agot langomes', 'lan@gmail.com', '$2y$10$r4r0weliBNKBgUO71uU6.ObEI3Vwyd3IeujDkkUm5Rb3FuslspRce', '09381121894', NULL, '686b1c9e1cd1f.png', 'approved', '2025-07-07 01:02:22', '2025-07-07 03:08:38'),
(4, 23, 'bell aranzado lou', 'bell@gmail.com', '$2y$10$vYXMV20sETwXVIiy6dOKo.VWBmeJm4mUOQl3Rxk8uu7.sweTTGhlS', '0946728643', NULL, '6888b59558fc6.jpg', 'approved', '2025-07-29 11:50:45', '2025-07-29 11:51:40');

-- --------------------------------------------------------

--
-- Table structure for table `church_ministries`
--

CREATE TABLE `church_ministries` (
  `id` int(11) NOT NULL,
  `church_id` int(11) NOT NULL,
  `ministry_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `leader_name` varchar(255) DEFAULT NULL,
  `contact_number` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `church_officers`
--

CREATE TABLE `church_officers` (
  `id` int(11) NOT NULL,
  `church_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `position` varchar(255) NOT NULL,
  `contact_number` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `church_services`
--

CREATE TABLE `church_services` (
  `id` int(11) NOT NULL,
  `church_id` int(11) NOT NULL,
  `service_name` varchar(255) NOT NULL,
  `service_day` varchar(50) NOT NULL,
  `service_time` time NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `church_visitors`
--

CREATE TABLE `church_visitors` (
  `id` int(11) NOT NULL,
  `church_id` int(11) NOT NULL,
  `visitor_ip` varchar(45) NOT NULL,
  `visit_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `page_viewed` varchar(255) DEFAULT NULL,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `church_visits`
--

CREATE TABLE `church_visits` (
  `id` int(11) NOT NULL,
  `church_id` int(11) NOT NULL,
  `visitor_ip` varchar(45) NOT NULL,
  `visit_time` datetime DEFAULT current_timestamp(),
  `page_viewed` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `church_visits`
--

INSERT INTO `church_visits` (`id`, `church_id`, `visitor_ip`, `visit_time`, `page_viewed`) VALUES
(1, 19, '::1', '2025-06-03 21:42:47', 'church_details'),
(2, 17, '::1', '2025-06-03 23:37:15', 'church_details'),
(3, 12, '::1', '2025-06-03 23:37:16', 'church_details'),
(4, 19, '::1', '2025-06-07 11:43:02', 'church_details'),
(5, 19, '::1', '2025-06-07 11:43:03', 'church_details'),
(6, 19, '::1', '2025-06-07 11:47:27', 'church_details'),
(7, 19, '::1', '2025-06-07 11:47:59', 'church_details'),
(8, 19, '::1', '2025-06-07 11:48:09', 'church_details'),
(9, 19, '::1', '2025-06-07 11:50:35', 'church_details'),
(10, 19, '::1', '2025-06-07 11:55:51', 'church_details'),
(11, 17, '::1', '2025-06-07 11:56:10', 'church_details'),
(12, 12, '::1', '2025-06-07 11:56:13', 'church_details'),
(13, 19, '::1', '2025-06-07 11:59:22', 'church_details'),
(14, 19, '::1', '2025-06-07 12:05:17', 'church_details'),
(15, 19, '::1', '2025-06-07 12:05:32', 'church_details'),
(16, 19, '::1', '2025-06-07 12:10:53', 'church_details'),
(17, 19, '::1', '2025-06-07 12:11:21', 'church_details'),
(18, 19, '::1', '2025-06-07 15:55:00', 'church_details'),
(19, 19, '::1', '2025-06-07 15:58:20', 'church_details'),
(20, 19, '::1', '2025-06-07 15:58:30', 'church_details'),
(21, 19, '::1', '2025-06-07 15:59:40', 'church_details'),
(22, 17, '::1', '2025-06-07 15:59:49', 'church_details'),
(23, 12, '::1', '2025-06-07 15:59:56', 'church_details'),
(24, 19, '::1', '2025-06-07 16:04:31', 'church_details'),
(25, 12, '::1', '2025-06-07 16:04:52', 'church_details'),
(26, 19, '::1', '2025-06-07 16:05:07', 'church_details'),
(27, 19, '::1', '2025-06-07 16:06:29', 'church_details'),
(28, 12, '::1', '2025-06-07 16:06:36', 'church_details'),
(29, 19, '::1', '2025-06-07 16:06:43', 'church_details'),
(30, 19, '::1', '2025-06-07 16:13:24', 'church_details'),
(31, 19, '::1', '2025-06-07 16:15:09', 'church_details'),
(32, 19, '::1', '2025-06-07 16:18:29', 'church_details'),
(33, 12, '::1', '2025-06-07 16:19:05', 'church_details'),
(34, 1, '::1', '2025-06-07 16:19:19', 'church_details'),
(35, 2, '::1', '2025-06-07 16:19:19', 'church_details'),
(36, 12, '::1', '2025-06-07 16:19:19', 'church_details'),
(37, 1, '::1', '2025-06-07 16:19:19', 'church_details'),
(38, 1, '::1', '2025-06-07 16:19:20', 'church_details'),
(39, 1, '::1', '2025-06-07 16:19:21', 'church_details'),
(40, 19, '::1', '2025-06-07 16:20:12', 'church_details'),
(41, 19, '::1', '2025-06-07 16:20:57', 'church_details'),
(42, 19, '::1', '2025-06-07 16:25:08', 'church_details'),
(43, 19, '::1', '2025-06-07 16:25:28', 'church_details'),
(44, 19, '::1', '2025-06-07 16:25:36', 'church_details'),
(45, 19, '::1', '2025-06-07 16:27:24', 'church_details'),
(46, 19, '::1', '2025-06-07 16:27:33', 'church_details'),
(47, 19, '::1', '2025-06-07 16:28:52', 'church_details'),
(48, 20, '::1', '2025-06-07 16:29:07', 'church_details'),
(49, 12, '::1', '2025-06-07 16:29:15', 'church_details'),
(50, 19, '::1', '2025-06-07 16:32:12', 'church_details'),
(51, 19, '::1', '2025-06-07 16:32:34', 'church_details'),
(52, 31, '::1', '2025-06-07 16:34:38', 'church_details'),
(53, 32, '::1', '2025-06-07 16:34:43', 'church_details'),
(54, 24, '::1', '2025-06-07 16:34:45', 'church_details'),
(55, 31, '::1', '2025-06-07 16:34:55', 'church_details'),
(56, 24, '::1', '2025-06-07 16:35:00', 'church_details'),
(57, 31, '::1', '2025-06-07 16:35:02', 'church_details'),
(58, 31, '::1', '2025-06-07 16:37:03', 'church_details'),
(59, 31, '::1', '2025-06-07 16:38:23', 'church_details'),
(60, 24, '::1', '2025-06-07 16:38:38', 'church_details'),
(61, 24, '::1', '2025-06-07 16:39:10', 'church_details'),
(62, 24, '::1', '2025-06-07 16:39:15', 'church_details'),
(63, 31, '::1', '2025-06-07 16:42:38', 'church_details'),
(64, 24, '::1', '2025-06-07 16:42:42', 'church_details'),
(65, 31, '::1', '2025-06-07 16:43:15', 'church_details'),
(66, 24, '::1', '2025-06-07 16:45:42', 'church_details'),
(67, 24, '::1', '2025-06-07 16:45:45', 'church_details'),
(68, 24, '::1', '2025-06-07 16:46:07', 'church_details'),
(69, 31, '::1', '2025-06-07 16:50:28', 'church_details'),
(70, 26, '::1', '2025-06-07 16:50:32', 'church_details');

-- --------------------------------------------------------

--
-- Table structure for table `member_logins`
--

CREATE TABLE `member_logins` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `login_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `full_name`, `role`, `created_at`, `last_login`, `is_active`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@churchmapping.com', 'System Administrator', 'admin', '2025-06-11 07:29:34', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `visitors`
--

CREATE TABLE `visitors` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `contact` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `visitors`
--

INSERT INTO `visitors` (`id`, `name`, `email`, `password`, `contact`, `created_at`) VALUES
(1, 'visitors', 'visitors@gmail.com', '$2y$10$dgzpzXERU18A.L1E4u9xeesjJbjtiBvWEnBhbN22.sHaWSg88zoBm', '09381121894', '2025-06-23 22:53:30'),
(2, 'marvin', 'mejorada@gmail.com', '$2y$10$aOn9Z3rwuEB7S.FZYnfRceH7LcWhWzBqI5RtBvafd.xhGLw4ivX1u', '09381121894', '2025-06-23 23:37:14'),
(3, 'chriff', 'chriff@gmail.com', '$2y$10$jg2HBC5p3WQh2V3i2T6tb.bMKXhFgmAvs3iCjN0BqxS2tXvjAyoQ.', '', '2025-07-06 17:22:40'),
(4, 'i love', 'You@gmail.com', '$2y$10$xSAKMKmQGPBZA8hJLwYI8.rScfAU9G5NlniDDQiU8vh8s.qoP7w52', '09381121894', '2025-07-29 04:52:16');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `church_id` (`church_id`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_church_messages` (`church_id`,`created_at`),
  ADD KEY `idx_sender` (`sender_type`,`sender_id`),
  ADD KEY `idx_receiver` (`receiver_type`,`receiver_id`),
  ADD KEY `idx_unread` (`receiver_type`,`receiver_id`,`is_read`);

--
-- Indexes for table `churches`
--
ALTER TABLE `churches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_church_image` (`image`);

--
-- Indexes for table `church_activities`
--
ALTER TABLE `church_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_church_activity` (`church_id`,`activity_time`),
  ADD KEY `idx_activity_type` (`activity_type`),
  ADD KEY `idx_activity_time` (`activity_time`);

--
-- Indexes for table `church_admins`
--
ALTER TABLE `church_admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `church_id` (`church_id`);

--
-- Indexes for table `church_events`
--
ALTER TABLE `church_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `church_id` (`church_id`);

--
-- Indexes for table `church_members`
--
ALTER TABLE `church_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_member_church` (`church_id`),
  ADD KEY `idx_member_email` (`email`);

--
-- Indexes for table `church_ministries`
--
ALTER TABLE `church_ministries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `church_id` (`church_id`);

--
-- Indexes for table `church_officers`
--
ALTER TABLE `church_officers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `church_id` (`church_id`);

--
-- Indexes for table `church_services`
--
ALTER TABLE `church_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `church_id` (`church_id`);

--
-- Indexes for table `church_visitors`
--
ALTER TABLE `church_visitors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_visitor_church` (`church_id`,`visit_time`);

--
-- Indexes for table `church_visits`
--
ALTER TABLE `church_visits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_church_visits_church_id` (`church_id`),
  ADD KEY `idx_church_visits_visit_time` (`visit_time`);

--
-- Indexes for table `member_logins`
--
ALTER TABLE `member_logins`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_member_login` (`member_id`,`login_time`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`);

--
-- Indexes for table `visitors`
--
ALTER TABLE `visitors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `churches`
--
ALTER TABLE `churches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `church_activities`
--
ALTER TABLE `church_activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `church_admins`
--
ALTER TABLE `church_admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `church_events`
--
ALTER TABLE `church_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `church_members`
--
ALTER TABLE `church_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `church_ministries`
--
ALTER TABLE `church_ministries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `church_officers`
--
ALTER TABLE `church_officers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `church_services`
--
ALTER TABLE `church_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `church_visitors`
--
ALTER TABLE `church_visitors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `church_visits`
--
ALTER TABLE `church_visits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `member_logins`
--
ALTER TABLE `member_logins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `visitors`
--
ALTER TABLE `visitors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`church_id`) REFERENCES `churches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`church_id`) REFERENCES `churches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `church_admins`
--
ALTER TABLE `church_admins`
  ADD CONSTRAINT `church_admins_ibfk_1` FOREIGN KEY (`church_id`) REFERENCES `churches` (`id`);

--
-- Constraints for table `church_events`
--
ALTER TABLE `church_events`
  ADD CONSTRAINT `church_events_ibfk_1` FOREIGN KEY (`church_id`) REFERENCES `churches` (`id`);

--
-- Constraints for table `church_members`
--
ALTER TABLE `church_members`
  ADD CONSTRAINT `church_members_ibfk_1` FOREIGN KEY (`church_id`) REFERENCES `churches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `church_ministries`
--
ALTER TABLE `church_ministries`
  ADD CONSTRAINT `church_ministries_ibfk_1` FOREIGN KEY (`church_id`) REFERENCES `churches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `church_officers`
--
ALTER TABLE `church_officers`
  ADD CONSTRAINT `church_officers_ibfk_1` FOREIGN KEY (`church_id`) REFERENCES `churches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `church_services`
--
ALTER TABLE `church_services`
  ADD CONSTRAINT `church_services_ibfk_1` FOREIGN KEY (`church_id`) REFERENCES `churches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `church_visitors`
--
ALTER TABLE `church_visitors`
  ADD CONSTRAINT `church_visitors_ibfk_1` FOREIGN KEY (`church_id`) REFERENCES `churches` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
