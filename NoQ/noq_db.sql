-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 20, 2026 at 06:07 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `noq_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `account_status` enum('ACTIVE','SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `name`, `email`, `password_hash`, `account_status`, `created_at`) VALUES
(1, 'Admin One', 'admin1@noq.com', '$2y$10$eigoXugdkblOawnvKNpH.e4zCaOXFQYavljByo312t7//0U.i4oUe', 'ACTIVE', '2026-11-19 02:25:07'),
(2, 'Admin Two', 'admin2@noq.com', '$2y$10$kdyKzGcI3ktSgOjJ5jxMuOvgkd8x78qaL15lzc1MhlsgSs5tl2E/m', 'ACTIVE', '2026-11-19 02:25:07'),
(3, 'Admin Three', 'admin3@noq.com', '$2y$10$Nuz5FYRGugVE6RLE7mnUP.ezbn4ZgjSse368PKyiMuy6OwuHc8XHm', 'ACTIVE', '2026-11-19 02:25:07'),
(4, 'Admin Four', 'admin4@noq.com', '$2y$10$u8ROwhjgxNf3q3rL6jDGOeENRoCfqjViVvym3TQOGSaN7d72COSYO', 'ACTIVE', '2026-12-18 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `appointment`
--

CREATE TABLE `appointment` (
  `appointment_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `slot_id` int(11) NOT NULL,
  `appointment_status` enum('BOOKED','CONFIRMED','COMPLETED','CANCELLED','RESCHEDULED','NO_SHOW') NOT NULL DEFAULT 'BOOKED',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointment`
--

INSERT INTO `appointment` (`appointment_id`, `customer_id`, `service_id`, `slot_id`, `appointment_status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'CONFIRMED', '2026-12-17 20:00:00', '2026-12-17 20:00:05'),
(2, 2, 2, 2, 'CONFIRMED', '2026-12-17 20:30:00', '2026-12-17 20:30:02'),
(3, 3, 3, 3, 'CONFIRMED', '2026-12-17 22:00:00', '2026-12-17 22:00:05'),
(4, 4, 5, 5, 'CANCELLED', '2026-12-17 21:00:00', '2026-12-18 08:30:00'),
(5, 6, 6, 6, 'CONFIRMED', '2026-12-18 10:52:49', '2026-12-18 10:53:01'),
(6, 2, 6, 10, 'CONFIRMED', '2026-12-18 11:32:23', '2026-12-18 11:33:06'),
(7, 1, 6, 12, 'CONFIRMED', '2026-12-18 11:35:35', '2026-12-18 11:35:41'),
(9, 1, 6, 630, 'CONFIRMED', '2026-12-20 17:55:23', '2026-12-20 17:56:07'),
(10, 2, 6, 631, 'CONFIRMED', '2026-12-20 18:27:35', '2026-12-20 18:27:47'),
(11, 2, 1, 309, 'CONFIRMED', '2026-12-20 18:28:31', '2026-12-20 18:28:35'),
(12, 8, 3, 239, 'CANCELLED', '2026-12-20 21:58:58', '2026-12-20 21:59:13'),
(13, 2, 4, 639, 'BOOKED', '2026-12-20 22:24:33', '2026-12-20 22:24:33');

-- --------------------------------------------------------

--
-- Table structure for table `appointment_history`
--

CREATE TABLE `appointment_history` (
  `history_id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `change_type` enum('CREATED','CONFIRMED','CANCELLED','RESCHEDULED','COMPLETED','NO_SHOW') NOT NULL,
  `change_reason` varchar(255) DEFAULT NULL,
  `changed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointment_history`
--

INSERT INTO `appointment_history` (`history_id`, `appointment_id`, `change_type`, `change_reason`, `changed_at`) VALUES
(1, 1, 'CREATED', 'Customer booked', '2026-12-17 20:00:00'),
(2, 1, 'CONFIRMED', 'Payment received', '2026-12-17 20:00:05'),
(3, 2, 'CREATED', 'Customer booked', '2026-12-17 20:30:00'),
(4, 4, 'CREATED', 'Customer booked', '2026-12-17 21:00:00'),
(5, 4, 'CANCELLED', 'Cancelled by customer', '2026-12-18 08:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `business`
--

CREATE TABLE `business` (
  `business_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `business_name` varchar(150) NOT NULL,
  `address` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `approval_status` enum('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `business_status` enum('ACTIVE','SUSPENDED','CLOSED') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `business`
--

INSERT INTO `business` (`business_id`, `category_id`, `business_name`, `address`, `phone`, `email`, `description`, `approval_status`, `business_status`, `created_at`) VALUES
(1, 1, 'City Hospital', 'Dhaka', '01811111111', 'city@mail.com', 'General hospital', 'APPROVED', 'ACTIVE', '2026-11-19 02:25:07'),
(2, 2, 'Metro Bank', 'Uttara', '01822222222', 'metro@mail.com', 'Local bank', 'APPROVED', 'ACTIVE', '2026-11-19 02:25:07'),
(3, 3, 'City Diagnostic Center', 'Gulshan, Dhaka', '01833333333', 'diagnostic@mail.com', 'Medical testing, blood collection and diagnostic services', 'APPROVED', 'ACTIVE', '2026-11-19 02:25:07'),
(4, 4, 'Glow Salon', 'Banani, Dhaka', '01844444444', 'glow@mail.com', 'Haircut and beauty services', 'APPROVED', 'CLOSED', '2026-12-10 11:00:00'),
(6, 4, 'Urban Cuts Salon', 'House 12, Road 5, Dhanmondi, Dhaka', '01788888888', 'urbancuts@mail.com', 'Professional haircuts, beard grooming, styling and personal care services.', 'PENDING', 'ACTIVE', '2026-12-20 22:18:05');

-- --------------------------------------------------------

--
-- Table structure for table `business_account`
--

CREATE TABLE `business_account` (
  `account_id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `account_status` enum('ACTIVE','SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `business_account`
--

INSERT INTO `business_account` (`account_id`, `business_id`, `username`, `password_hash`, `account_status`, `created_at`) VALUES
(1, 1, 'cityhospital', '$2y$10$ZJrKPd.4DalkiFmlziqYZeyHAoVRoS7y1X4BpqDG/FyOHwNQqil5e', 'ACTIVE', '2026-11-19 02:25:07'),
(2, 2, 'metrobank', '$2y$10$dklXg67cktHxnkndGT6bmOPsTdOfOj.E2f33xT498hRuoRFb9NHXe', 'ACTIVE', '2026-11-19 02:25:07'),
(3, 3, 'diagnostic_center', '$2y$10$y7getAe2S0TpvMwjX4opkOf8OGHOqVpbFkFfujWprjMze4vzF/Gb6', 'ACTIVE', '2026-11-19 02:25:07'),
(6, 6, 'urbancuts_salon', '$2y$10$jpcmWngmAiZ93OWkeIyqFOqh0Wu1h.d4G/kbkUkh/Lb8rXBUrhfpy', 'ACTIVE', '2026-12-20 22:18:05');

-- --------------------------------------------------------

--
-- Table structure for table `business_application`
--

CREATE TABLE `business_application` (
  `application_id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `application_status` enum('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `review_remarks` text DEFAULT NULL,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `business_application`
--

INSERT INTO `business_application` (`application_id`, `business_id`, `admin_id`, `application_status`, `review_remarks`, `submitted_at`, `reviewed_at`) VALUES
(1, 1, 1, 'APPROVED', 'Documents OK', '2026-11-19 02:25:07', '2026-11-19 02:25:07'),
(2, 2, 2, 'APPROVED', 'Documents OK', '2026-11-19 02:25:07', '2026-11-19 02:25:07'),
(3, 3, 1, 'APPROVED', '', '2026-11-19 02:25:07', '2026-11-30 14:20:01'),
(6, 6, NULL, 'PENDING', NULL, '2026-12-20 22:18:05', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `business_category`
--

CREATE TABLE `business_category` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `business_category`
--

INSERT INTO `business_category` (`category_id`, `category_name`, `description`) VALUES
(1, 'Hospital', 'Medical services'),
(2, 'Bank', 'Banking services'),
(3, 'Diagnostic Center', 'Medical testing and diagnostic services'),
(4, 'Salon', 'Hair, beauty and grooming services');

-- --------------------------------------------------------

--
-- Table structure for table `business_hours`
--

CREATE TABLE `business_hours` (
  `hours_id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `day_of_week` enum('MON','TUE','WED','THU','FRI','SAT','SUN') NOT NULL,
  `opening_time` time DEFAULT NULL,
  `closing_time` time DEFAULT NULL,
  `is_closed` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `business_hours`
--

INSERT INTO `business_hours` (`hours_id`, `business_id`, `day_of_week`, `opening_time`, `closing_time`, `is_closed`) VALUES
(1, 1, 'MON', '00:00:00', '23:59:00', 0),
(2, 2, 'MON', '09:00:00', '17:00:00', 0),
(3, 3, 'MON', '09:00:00', '22:00:00', 0),
(4, 4, 'MON', '10:00:00', '20:00:00', 0),
(7, 3, 'TUE', '10:00:00', '22:00:00', 0),
(8, 3, 'WED', '11:00:00', '23:59:00', 0),
(9, 3, 'THU', '11:00:00', '23:59:00', 0),
(10, 3, 'FRI', '08:00:00', '23:59:00', 0),
(11, 3, 'SAT', '10:00:00', '23:59:00', 0),
(12, 3, 'SUN', '09:00:00', '23:59:00', 0),
(21, 1, 'TUE', NULL, NULL, 1),
(22, 1, 'WED', NULL, NULL, 1),
(23, 1, 'THU', NULL, NULL, 1),
(24, 1, 'FRI', NULL, NULL, 1),
(25, 1, 'SAT', NULL, NULL, 1),
(26, 1, 'SUN', '00:00:00', '23:59:00', 0);

-- --------------------------------------------------------

--
-- Table structure for table `cancellation_policy`
--

CREATE TABLE `cancellation_policy` (
  `policy_id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `policy_description` text DEFAULT NULL,
  `allow_rescheduling` tinyint(1) NOT NULL DEFAULT 1,
  `reschedule_deadline` int(11) DEFAULT NULL COMMENT 'hours before appointment',
  `cancellation_deadline` int(11) DEFAULT NULL COMMENT 'hours before appointment',
  `refund_percentage` decimal(5,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cancellation_policy`
--

INSERT INTO `cancellation_policy` (`policy_id`, `business_id`, `policy_description`, `allow_rescheduling`, `reschedule_deadline`, `cancellation_deadline`, `refund_percentage`) VALUES
(1, 1, 'Cancel 24h before', 1, 24, 24, 100.00),
(2, 2, 'Cancel 12h before', 1, 12, 12, 50.00),
(3, 3, 'No refund', 0, 0, 0, 0.00),
(4, 4, 'Cancel 6h before', 1, 6, 6, 100.00);

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `customer_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `account_status` enum('ACTIVE','SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`customer_id`, `name`, `email`, `phone`, `password_hash`, `account_status`, `created_at`) VALUES
(1, 'Rahim', 'rahim@mail.com', '01711111111', '$2y$10$tgi71bGYB2lNRESsXe2EPOAnS9wufu4qEjyg5KsACUOh/6duDvQOm', 'ACTIVE', '2026-11-19 02:25:07'),
(2, 'Karim', 'karim@mail.com', '01722222222', '$2y$10$3.qc5orgUqxOikOn69Lr2eGf8wUJZqfb.wv7S2EwJiPjmYiidZBDG', 'ACTIVE', '2026-11-19 02:25:07'),
(3, 'Salma', 'salma@mail.com', '01733333333', '$2y$10$oAuwqYSrkDTpcxAKFVEnmOzsa5Il6x7Z.Nhu2YAkFZDR6PHAk8NNG', 'ACTIVE', '2026-11-19 02:25:07'),
(4, 'Nusrat', 'nusrat@mail.com', '01755555555', '$2y$10$u8ROwhjgxNf3q3rL6jDGOeENRoCfqjViVvym3TQOGSaN7d72COSYO', 'ACTIVE', '2026-12-18 09:00:00'),
(5, 'Tanvir', 'tanvir@mail.com', '01766666666', '$2y$10$u8ROwhjgxNf3q3rL6jDGOeENRoCfqjViVvym3TQOGSaN7d72COSYO', 'ACTIVE', '2026-12-18 09:00:00'),
(6, 'Ishrat', 'ishrat@mail.com', '01715864640', '$2y$10$bHCVqd9PLk4QkUIX1dKfvuq2gfF19xeWdgOwHAPBVvjO5HKR0st3a', 'ACTIVE', '2026-12-18 08:35:46'),
(8, 'Tasnia Tahosin', 'tasnia@mail.com', '01833333339', '$2y$10$8L2yyfe0f2Gsk6r4r1dOyOFxkxmPiAiP89qR2X415mXXx4tALw7xK', 'ACTIVE', '2026-12-20 14:08:05');

-- --------------------------------------------------------

--
-- Table structure for table `customer_report`
--

CREATE TABLE `customer_report` (
  `report_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `report_status` enum('pending','reviewed','resolved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_report`
--

INSERT INTO `customer_report` (`report_id`, `customer_id`, `business_id`, `subject`, `description`, `report_status`, `created_at`, `reviewed_at`) VALUES
(1, 1, 1, 'Long Waiting Time', 'I had to wait much longer than the estimated queue time.', 'resolved', '2026-12-17 01:16:27', '2026-12-17 03:22:06'),
(2, 1, 2, 'Staff Behaviour', 'The staff member was unprofessional and did not respond politely.', 'pending', '2026-12-17 01:16:27', NULL),
(3, 2, 1, 'Incorrect Service Charge', 'The amount charged was different from the service price displayed.', 'pending', '2026-12-17 01:16:27', NULL),
(4, 2, 3, 'Appointment Issue', 'My confirmed appointment was not recognized by the business.', 'reviewed', '2026-12-17 01:16:27', NULL),
(5, 3, 2, 'Queue Management Problem', 'Customers who arrived later were served before me.', 'resolved', '2026-12-17 01:16:27', NULL),
(6, 6, 3, 'MRI SCAN', 'too expensive', 'pending', '2026-12-18 05:00:59', NULL),
(7, 1, 3, 'Refund not received', 'I cancelled my appointment but didn\'t receive any refund', 'pending', '2026-12-20 12:24:35', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notification`
--

CREATE TABLE `notification` (
  `notification_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `notification_type` enum('QUEUE','APPOINTMENT','PAYMENT','SYSTEM') NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notification`
--

INSERT INTO `notification` (`notification_id`, `customer_id`, `title`, `message`, `notification_type`, `is_read`, `created_at`) VALUES
(1, 1, 'Booking Confirmed', 'Your appointment is confirmed', 'APPOINTMENT', 1, '2026-12-17 20:00:05'),
(2, 2, 'Your Turn!', 'Your queue turn has been called. Please proceed to the service counter.', 'QUEUE', 0, '2026-12-18 12:30:00'),
(3, 3, 'Booking Confirmed', 'Your appointment is confirmed', 'APPOINTMENT', 1, '2026-12-17 22:00:05'),
(4, 4, 'Refund Done', 'Your refund of 200 BDT has been processed', 'PAYMENT', 1, '2026-12-18 08:31:00'),
(5, 5, 'Payment Successful', 'Your payment of 500 BDT was successful', 'PAYMENT', 0, '2026-12-18 12:20:30'),
(6, 3, 'Your Turn!', 'Your queue turn has been called. Please proceed to the service counter.', 'QUEUE', 0, '2026-12-18 08:48:35'),
(7, 6, 'Your Turn!', 'Your queue turn has been called. Please proceed to the service counter.', 'QUEUE', 1, '2026-12-18 10:53:17'),
(8, 6, 'Your Turn!', 'Your queue turn has been called. Please proceed to the service counter.', 'QUEUE', 0, '2026-12-18 10:55:37'),
(9, 1, 'Your Turn!', 'Your queue turn has been called. Please proceed to the service counter.', 'QUEUE', 0, '2026-12-20 20:37:11'),
(10, 2, 'Your Turn!', 'Your queue turn has been called. Please proceed to the service counter.', 'QUEUE', 0, '2026-12-20 20:37:15'),
(11, 8, 'Your Turn!', 'Your queue turn has been called. Please proceed to the service counter.', 'QUEUE', 1, '2026-12-20 20:39:54'),
(12, 8, 'Your Turn!', 'Your queue turn has been called. Please proceed to the service counter.', 'QUEUE', 0, '2026-12-20 20:49:31');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `gateway_id` int(11) DEFAULT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `entry_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('ONLINE','ONSITE') NOT NULL,
  `payment_status` enum('PENDING','PAID','FAILED','REFUNDED') NOT NULL DEFAULT 'PENDING',
  `transaction_reference` varchar(100) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`payment_id`, `customer_id`, `business_id`, `gateway_id`, `appointment_id`, `entry_id`, `amount`, `payment_method`, `payment_status`, `transaction_reference`, `paid_at`) VALUES
(1, 1, 1, 1, 1, NULL, 500.00, 'ONLINE', 'PAID', 'DEMO-A1B2C3D4E5', '2026-12-17 20:00:05'),
(2, 3, 3, 2, 3, NULL, 300.00, 'ONLINE', 'PAID', 'DEMO-B2C3D4E5F6', '2026-12-17 22:00:05'),
(3, 5, 1, 3, NULL, 5, 500.00, 'ONLINE', 'PAID', 'DEMO-C3D4E5F6A7', '2026-12-18 12:20:30'),
(4, 4, 4, 1, 4, NULL, 200.00, 'ONLINE', 'REFUNDED', 'DEMO-D4E5F6A7B8', '2026-12-17 21:00:05'),
(5, 5, 1, 4, NULL, NULL, 500.00, 'ONLINE', 'FAILED', 'DEMO-E5F6A7B8C9', NULL),
(6, 6, 3, 1, 5, NULL, 10000.00, 'ONLINE', 'PAID', 'DEMO-E35FC4BCEE', '2026-12-18 10:53:01'),
(7, 6, 3, 1, NULL, 7, 300.00, 'ONLINE', 'PAID', 'DEMO-1F4A1B408C', '2026-12-18 10:55:23'),
(8, 2, 3, 1, NULL, 8, 300.00, 'ONLINE', 'PAID', 'DEMO-CB5C77C30C', '2026-12-18 11:30:32'),
(9, 2, 3, 1, 6, NULL, 10000.00, 'ONLINE', 'PAID', 'DEMO-8E34DF8D41', '2026-12-18 11:33:06'),
(10, 1, 3, 1, 7, NULL, 10000.00, 'ONLINE', 'PAID', 'DEMO-45F699A061', '2026-12-18 11:35:41'),
(12, 1, 3, 1, 9, NULL, 10000.00, 'ONLINE', 'PAID', 'DEMO-DF8F87FFF9', '2026-12-20 17:56:07'),
(13, 1, 1, 1, NULL, 12, 500.00, 'ONLINE', 'PAID', 'DEMO-C5A7611650', '2026-12-20 18:20:10'),
(14, 2, 3, 1, 10, NULL, 10000.00, 'ONLINE', 'PAID', 'DEMO-DDEE3A8B86', '2026-12-20 18:27:47'),
(15, 2, 1, 1, 11, NULL, 500.00, 'ONLINE', 'PAID', 'DEMO-CD540E9E87', '2026-12-20 18:28:35'),
(16, 8, 3, 1, NULL, 15, 10000.00, 'ONLINE', 'PAID', 'DEMO-3600CA367E', '2026-12-20 20:11:50'),
(17, 8, 3, 1, NULL, 17, 300.00, 'ONLINE', 'PAID', 'DEMO-6DC9B85D3E', '2026-12-20 20:49:11'),
(18, 8, 3, 1, 12, NULL, 300.00, 'ONLINE', 'PAID', 'DEMO-9DB4BF5986', '2026-12-20 21:59:03'),
(19, 2, 3, NULL, 13, NULL, 350.00, 'ONLINE', 'PENDING', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `payment_dispute`
--

CREATE TABLE `payment_dispute` (
  `dispute_id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `dispute_reason` varchar(1000) NOT NULL,
  `dispute_status` enum('OPEN','UNDER_REVIEW','RESOLVED','REJECTED') NOT NULL DEFAULT 'OPEN',
  `business_note` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_dispute`
--

INSERT INTO `payment_dispute` (`dispute_id`, `payment_id`, `dispute_reason`, `dispute_status`, `business_note`, `created_at`, `updated_at`) VALUES
(1, 1, 'Charged twice for the same visit', 'OPEN', NULL, '2026-12-18 09:10:00', '2026-12-18 09:10:00'),
(2, 2, 'Service not provided after payment', 'UNDER_REVIEW', 'Checking sample records', '2026-12-18 09:40:00', '2026-12-18 10:00:00'),
(3, 3, 'Wrong amount charged', 'RESOLVED', 'Amount verified and correct', '2026-12-18 12:35:00', '2026-12-18 13:00:00'),
(4, 5, 'Money deducted but payment failed', 'REJECTED', 'No deduction found in gateway records', '2026-12-18 12:50:00', '2026-12-18 13:10:00');

-- --------------------------------------------------------

--
-- Table structure for table `payment_gateway`
--

CREATE TABLE `payment_gateway` (
  `gateway_id` int(11) NOT NULL,
  `gateway_name` varchar(100) NOT NULL,
  `gateway_type` varchar(50) NOT NULL,
  `gateway_status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_gateway`
--

INSERT INTO `payment_gateway` (`gateway_id`, `gateway_name`, `gateway_type`, `gateway_status`) VALUES
(1, 'bKash', 'MOBILE_BANKING', 'ACTIVE'),
(2, 'Nagad', 'MOBILE_BANKING', 'ACTIVE'),
(3, 'Visa', 'CARD', 'ACTIVE'),
(4, 'Rocket', 'MOBILE_BANKING', 'ACTIVE');

-- --------------------------------------------------------

--
-- Table structure for table `queue`
--

CREATE TABLE `queue` (
  `queue_id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `service_id` int(11) DEFAULT NULL,
  `queue_name` varchar(100) NOT NULL,
  `queue_type` enum('COMMON','SEPARATE') NOT NULL DEFAULT 'COMMON',
  `queue_status` enum('OPEN','PAUSED','CLOSED') NOT NULL DEFAULT 'OPEN',
  `queue_date` date NOT NULL,
  `last_reset_at` datetime DEFAULT NULL,
  `paused_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `queue`
--

INSERT INTO `queue` (`queue_id`, `business_id`, `service_id`, `queue_name`, `queue_type`, `queue_status`, `queue_date`, `last_reset_at`, `paused_at`, `closed_at`) VALUES
(1, 1, 1, 'Doctor Visit Queue', 'SEPARATE', 'OPEN', '2026-12-18', NULL, NULL, NULL),
(2, 2, NULL, 'Bank Queue', 'COMMON', 'OPEN', '2026-12-18', NULL, NULL, NULL),
(3, 3, 3, 'Blood Test Queue', 'SEPARATE', 'OPEN', '2026-12-18', NULL, NULL, NULL),
(4, 3, 4, 'X-ray Queue', 'SEPARATE', 'PAUSED', '2026-12-18', NULL, '2026-12-18 11:00:00', NULL),
(5, 4, 5, 'Salon Queue', 'SEPARATE', 'OPEN', '2026-12-18', NULL, NULL, NULL),
(6, 3, 6, 'MRI Queue', 'SEPARATE', 'OPEN', '2026-12-18', NULL, NULL, NULL),
(7, 3, 6, 'MRI Queue', 'SEPARATE', 'OPEN', '2026-12-19', NULL, NULL, NULL),
(8, 3, 6, 'MRI Queue', 'SEPARATE', 'OPEN', '2026-12-21', NULL, NULL, NULL),
(9, 3, 6, 'MRI Queue', 'SEPARATE', 'OPEN', '2026-12-22', NULL, NULL, NULL),
(10, 3, 6, 'MRI Queue', 'SEPARATE', 'OPEN', '2026-12-23', NULL, NULL, NULL),
(11, 3, 3, 'Blood Test Queue', 'SEPARATE', 'OPEN', '2026-12-19', NULL, NULL, NULL),
(12, 3, 3, 'Blood Test Queue', 'SEPARATE', 'OPEN', '2026-12-21', NULL, NULL, NULL),
(13, 1, 1, 'Doctor Visit Queue', 'SEPARATE', 'OPEN', '2026-12-20', NULL, NULL, NULL),
(14, 3, 3, 'Blood Test Queue', 'SEPARATE', 'OPEN', '2026-12-20', NULL, NULL, NULL),
(15, 3, 3, 'Blood Test Queue', 'SEPARATE', 'OPEN', '2026-12-22', NULL, NULL, NULL),
(16, 3, 3, 'Blood Test Queue', 'SEPARATE', 'OPEN', '2026-12-23', NULL, NULL, NULL),
(17, 3, 3, 'Blood Test Queue', 'SEPARATE', 'OPEN', '2026-12-24', NULL, NULL, NULL),
(18, 3, 3, 'Blood Test Queue', 'SEPARATE', 'OPEN', '2026-12-25', NULL, NULL, NULL),
(19, 3, 3, 'Blood Test Queue', 'SEPARATE', 'OPEN', '2026-12-26', NULL, NULL, NULL),
(20, 3, 6, 'MRI Queue', 'SEPARATE', 'OPEN', '2026-12-20', NULL, NULL, NULL),
(21, 3, 4, 'X-ray Queue', 'SEPARATE', 'OPEN', '2026-12-20', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `queue_display`
--

CREATE TABLE `queue_display` (
  `display_id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_updated` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `queue_display`
--

INSERT INTO `queue_display` (`display_id`, `business_id`, `display_name`, `is_active`, `last_updated`) VALUES
(1, 1, 'Hospital Screen', 1, '2026-12-18 08:00:00'),
(2, 2, 'Bank Screen', 1, '2026-12-18 08:00:00'),
(3, 3, 'Diagnostic Center Screen', 1, '2026-12-18 08:00:00'),
(4, 4, 'Salon Screen', 1, '2026-12-18 08:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `queue_entry`
--

CREATE TABLE `queue_entry` (
  `entry_id` int(11) NOT NULL,
  `queue_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `service_id` int(11) NOT NULL,
  `point_id` int(11) DEFAULT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `slot_id` int(11) DEFAULT NULL,
  `guest_name` varchar(100) DEFAULT NULL,
  `guest_phone` varchar(20) DEFAULT NULL,
  `serial_number` int(11) NOT NULL,
  `queue_position` int(11) DEFAULT NULL,
  `entry_type` enum('WALK_IN','REMOTE','APPOINTMENT') NOT NULL,
  `entry_status` enum('WAITING','CALLED','SERVING','COMPLETED','MISSED','NO_SHOW','CANCELLED') NOT NULL DEFAULT 'WAITING',
  `is_manually_assigned` tinyint(1) NOT NULL DEFAULT 0,
  `joined_at` datetime NOT NULL DEFAULT current_timestamp(),
  `called_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `missed_at` datetime DEFAULT NULL,
  `no_show_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `queue_entry`
--

INSERT INTO `queue_entry` (`entry_id`, `queue_id`, `customer_id`, `service_id`, `point_id`, `appointment_id`, `slot_id`, `guest_name`, `guest_phone`, `serial_number`, `queue_position`, `entry_type`, `entry_status`, `is_manually_assigned`, `joined_at`, `called_at`, `completed_at`, `missed_at`, `no_show_at`, `cancelled_at`) VALUES
(1, 1, 1, 1, NULL, 1, 1, NULL, NULL, 1, 1, 'APPOINTMENT', 'WAITING', 0, '2026-12-18 12:00:00', NULL, NULL, NULL, NULL, NULL),
(2, 2, 2, 2, NULL, 2, 2, NULL, NULL, 1, 1, 'APPOINTMENT', 'CALLED', 0, '2026-12-18 12:10:00', '2026-12-18 12:30:00', NULL, NULL, NULL, NULL),
(3, 3, 3, 3, NULL, 3, 3, NULL, NULL, 2, 1, 'APPOINTMENT', 'COMPLETED', 0, '2026-12-18 12:15:00', '2026-12-18 08:48:35', '2026-12-18 08:48:51', NULL, NULL, NULL),
(4, 3, NULL, 3, 3, NULL, NULL, 'Jamal', '01744444444', 1, 1, 'WALK_IN', 'COMPLETED', 0, '2026-12-18 10:00:00', '2026-12-18 10:10:00', '2026-12-18 10:25:00', NULL, NULL, NULL),
(5, 1, 5, 1, NULL, NULL, NULL, NULL, NULL, 2, 2, 'REMOTE', 'WAITING', 0, '2026-12-18 12:20:00', NULL, NULL, NULL, NULL, NULL),
(6, 6, 6, 6, NULL, 5, 6, NULL, NULL, 1, 1, 'APPOINTMENT', 'COMPLETED', 0, '2026-12-18 10:53:01', '2026-12-18 10:53:17', '2026-12-18 10:54:57', NULL, NULL, NULL),
(7, 3, 6, 3, NULL, NULL, NULL, NULL, NULL, 3, 3, 'REMOTE', 'CALLED', 0, '2026-12-18 10:55:18', '2026-12-18 10:55:37', NULL, NULL, NULL, NULL),
(8, 3, 2, 3, NULL, NULL, NULL, NULL, NULL, 4, 4, 'REMOTE', 'CANCELLED', 0, '2026-12-18 11:30:23', NULL, NULL, NULL, NULL, NULL),
(9, 6, 2, 6, NULL, 6, 10, NULL, NULL, 2, 1, 'APPOINTMENT', 'CALLED', 0, '2026-12-18 11:33:06', NULL, NULL, NULL, NULL, NULL),
(10, 6, 1, 6, NULL, 7, 12, NULL, NULL, 3, 2, 'APPOINTMENT', 'WAITING', 0, '2026-12-18 11:35:41', NULL, NULL, NULL, NULL, NULL),
(11, 20, 1, 6, NULL, 9, 630, NULL, NULL, 1, 1, 'APPOINTMENT', 'COMPLETED', 0, '2026-12-20 17:56:07', '2026-12-20 20:37:11', '2026-12-20 20:37:34', NULL, NULL, NULL),
(12, 13, 1, 1, NULL, NULL, NULL, NULL, NULL, 1, 1, 'REMOTE', 'WAITING', 0, '2026-12-20 18:20:05', NULL, NULL, NULL, NULL, NULL),
(13, 20, 2, 6, NULL, 10, 631, NULL, NULL, 2, 2, 'APPOINTMENT', 'SERVING', 0, '2026-12-20 18:27:47', '2026-12-20 20:37:15', NULL, NULL, NULL, NULL),
(14, 13, 2, 1, NULL, 11, 309, NULL, NULL, 2, 2, 'APPOINTMENT', 'WAITING', 0, '2026-12-20 18:28:35', NULL, NULL, NULL, NULL, NULL),
(15, 20, 8, 6, NULL, NULL, NULL, NULL, NULL, 3, 3, 'REMOTE', 'CALLED', 0, '2026-12-20 20:11:46', '2026-12-20 20:39:54', NULL, NULL, NULL, NULL),
(16, 20, NULL, 6, NULL, NULL, NULL, 'Piu', '01745645454', 4, 4, 'WALK_IN', 'WAITING', 0, '2026-12-20 20:41:58', NULL, NULL, NULL, NULL, NULL),
(17, 14, 8, 3, NULL, NULL, NULL, NULL, NULL, 1, 1, 'REMOTE', 'SERVING', 0, '2026-12-20 20:49:08', '2026-12-20 20:49:31', NULL, NULL, NULL, NULL),
(18, 12, 8, 3, NULL, 12, 239, NULL, NULL, 1, 1, 'APPOINTMENT', 'CANCELLED', 0, '2026-12-20 21:59:03', NULL, NULL, NULL, NULL, '2026-12-20 21:59:13');

-- --------------------------------------------------------

--
-- Table structure for table `refund`
--

CREATE TABLE `refund` (
  `refund_id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `refund_amount` decimal(10,2) NOT NULL,
  `refund_reason` varchar(255) DEFAULT NULL,
  `refund_status` enum('REQUESTED','APPROVED','PROCESSED','REJECTED') NOT NULL DEFAULT 'REQUESTED',
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `processed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `refund`
--

INSERT INTO `refund` (`refund_id`, `payment_id`, `refund_amount`, `refund_reason`, `refund_status`, `requested_at`, `processed_at`) VALUES
(1, 4, 200.00, 'Appointment cancelled by customer', 'PROCESSED', '2026-12-18 08:30:10', '2026-12-18 08:31:00'),
(2, 1, 500.00, 'Doctor unavailable', 'REQUESTED', '2026-12-18 09:00:00', NULL),
(3, 2, 300.00, 'Service cancelled', 'APPROVED', '2026-12-18 09:30:00', NULL),
(4, 3, 500.00, 'Customer changed mind', 'REJECTED', '2026-12-18 12:30:00', '2026-12-18 12:45:00'),
(5, 18, 300.00, 'Customer requested refund', 'REQUESTED', '2026-12-20 21:59:28', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `service`
--

CREATE TABLE `service` (
  `service_id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `service_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `estimated_duration` int(11) NOT NULL COMMENT 'minutes',
  `payment_required` tinyint(1) NOT NULL DEFAULT 0,
  `service_status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service`
--

INSERT INTO `service` (`service_id`, `business_id`, `service_name`, `description`, `fee`, `estimated_duration`, `payment_required`, `service_status`) VALUES
(1, 1, 'Doctor Visit', 'General checkup', 500.00, 15, 1, 'ACTIVE'),
(2, 2, 'Cash Deposit', 'Deposit money', 0.00, 5, 0, 'ACTIVE'),
(3, 3, 'Blood Test', 'Blood sample collection and diagnostic testing', 300.00, 15, 1, 'ACTIVE'),
(4, 3, 'X-ray', 'X-ray imaging and diagnostic examination.', 350.00, 15, 1, 'ACTIVE'),
(5, 4, 'Haircut', 'Basic haircut and styling', 200.00, 30, 1, 'ACTIVE'),
(6, 3, 'MRI', 'MRI Scan', 10000.00, 30, 1, 'ACTIVE');

-- --------------------------------------------------------

--
-- Table structure for table `service_point`
--

CREATE TABLE `service_point` (
  `point_id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `service_id` int(11) DEFAULT NULL,
  `point_name` varchar(100) NOT NULL,
  `point_status` enum('AVAILABLE','BUSY','CLOSED') NOT NULL DEFAULT 'AVAILABLE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_point`
--

INSERT INTO `service_point` (`point_id`, `business_id`, `service_id`, `point_name`, `point_status`, `created_at`) VALUES
(1, 1, 1, 'Room 1', 'AVAILABLE', '2026-11-19 02:25:07'),
(2, 2, 2, 'Counter 1', 'AVAILABLE', '2026-11-19 02:25:07'),
(3, 3, 3, 'Sample Collection Room', 'AVAILABLE', '2026-11-19 02:25:07'),
(4, 3, 4, 'X-ray Room', 'AVAILABLE', '2026-12-06 13:00:00'),
(5, 4, 5, 'Chair 1', 'AVAILABLE', '2026-12-10 11:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `time_slot`
--

CREATE TABLE `time_slot` (
  `slot_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `slot_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `maximum_capacity` int(11) NOT NULL DEFAULT 1,
  `slot_status` enum('AVAILABLE','FULL','CLOSED') NOT NULL DEFAULT 'AVAILABLE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `time_slot`
--

INSERT INTO `time_slot` (`slot_id`, `service_id`, `slot_date`, `start_time`, `end_time`, `maximum_capacity`, `slot_status`) VALUES
(1, 1, '2026-12-18', '18:00:00', '18:15:00', 5, 'AVAILABLE'),
(2, 2, '2026-12-18', '17:00:00', '17:05:00', 3, 'AVAILABLE'),
(3, 3, '2026-12-18', '18:30:00', '18:45:00', 1, 'FULL'),
(4, 4, '2026-12-18', '19:00:00', '19:15:00', 4, 'AVAILABLE'),
(5, 5, '2026-12-18', '19:00:00', '19:30:00', 2, 'AVAILABLE'),
(6, 6, '2026-12-18', '11:00:00', '11:30:00', 2, 'AVAILABLE'),
(7, 6, '2026-12-18', '11:30:00', '12:00:00', 2, 'AVAILABLE'),
(8, 6, '2026-12-18', '12:00:00', '12:30:00', 2, 'AVAILABLE'),
(9, 6, '2026-12-18', '12:30:00', '13:00:00', 2, 'AVAILABLE'),
(10, 6, '2026-12-18', '13:00:00', '13:30:00', 2, 'AVAILABLE'),
(11, 6, '2026-12-18', '13:30:00', '14:00:00', 2, 'AVAILABLE'),
(12, 6, '2026-12-18', '14:00:00', '14:30:00', 2, 'AVAILABLE'),
(13, 6, '2026-12-18', '14:30:00', '15:00:00', 2, 'AVAILABLE'),
(14, 6, '2026-12-18', '15:00:00', '15:30:00', 2, 'AVAILABLE'),
(15, 6, '2026-12-18', '15:30:00', '16:00:00', 2, 'AVAILABLE'),
(16, 6, '2026-12-18', '16:00:00', '16:30:00', 2, 'AVAILABLE'),
(17, 6, '2026-12-18', '16:30:00', '17:00:00', 2, 'AVAILABLE'),
(18, 6, '2026-12-18', '17:00:00', '17:30:00', 2, 'AVAILABLE'),
(19, 6, '2026-12-18', '17:30:00', '18:00:00', 2, 'AVAILABLE'),
(20, 6, '2026-12-18', '18:00:00', '18:30:00', 2, 'AVAILABLE'),
(21, 6, '2026-12-18', '18:30:00', '19:00:00', 2, 'AVAILABLE'),
(22, 6, '2026-12-18', '19:00:00', '19:30:00', 2, 'AVAILABLE'),
(23, 6, '2026-12-18', '19:30:00', '20:00:00', 2, 'AVAILABLE'),
(24, 6, '2026-12-18', '20:00:00', '20:30:00', 2, 'AVAILABLE'),
(25, 6, '2026-12-18', '20:30:00', '21:00:00', 2, 'AVAILABLE'),
(26, 6, '2026-12-18', '21:00:00', '21:30:00', 2, 'AVAILABLE'),
(27, 6, '2026-12-18', '21:30:00', '22:00:00', 2, 'AVAILABLE'),
(28, 6, '2026-12-18', '22:00:00', '22:30:00', 2, 'AVAILABLE'),
(29, 6, '2026-12-18', '22:30:00', '23:00:00', 2, 'AVAILABLE'),
(30, 6, '2026-12-18', '23:00:00', '23:30:00', 2, 'AVAILABLE'),
(31, 6, '2026-12-19', '10:00:00', '10:30:00', 2, 'AVAILABLE'),
(32, 6, '2026-12-19', '10:30:00', '11:00:00', 2, 'AVAILABLE'),
(33, 6, '2026-12-19', '11:00:00', '11:30:00', 2, 'AVAILABLE'),
(34, 6, '2026-12-19', '11:30:00', '12:00:00', 2, 'AVAILABLE'),
(35, 6, '2026-12-19', '12:00:00', '12:30:00', 2, 'AVAILABLE'),
(36, 6, '2026-12-19', '12:30:00', '13:00:00', 2, 'AVAILABLE'),
(37, 6, '2026-12-19', '13:00:00', '13:30:00', 2, 'AVAILABLE'),
(38, 6, '2026-12-19', '13:30:00', '14:00:00', 2, 'AVAILABLE'),
(39, 6, '2026-12-19', '14:00:00', '14:30:00', 2, 'AVAILABLE'),
(40, 6, '2026-12-19', '14:30:00', '15:00:00', 2, 'AVAILABLE'),
(41, 6, '2026-12-19', '15:00:00', '15:30:00', 2, 'AVAILABLE'),
(42, 6, '2026-12-19', '15:30:00', '16:00:00', 2, 'AVAILABLE'),
(43, 6, '2026-12-19', '16:00:00', '16:30:00', 2, 'AVAILABLE'),
(44, 6, '2026-12-19', '16:30:00', '17:00:00', 2, 'AVAILABLE'),
(45, 6, '2026-12-19', '17:00:00', '17:30:00', 2, 'AVAILABLE'),
(46, 6, '2026-12-19', '17:30:00', '18:00:00', 2, 'AVAILABLE'),
(47, 6, '2026-12-19', '18:00:00', '18:30:00', 2, 'AVAILABLE'),
(48, 6, '2026-12-19', '18:30:00', '19:00:00', 2, 'AVAILABLE'),
(49, 6, '2026-12-19', '19:00:00', '19:30:00', 2, 'AVAILABLE'),
(50, 6, '2026-12-19', '19:30:00', '20:00:00', 2, 'AVAILABLE'),
(51, 6, '2026-12-19', '20:00:00', '20:30:00', 2, 'AVAILABLE'),
(52, 6, '2026-12-19', '20:30:00', '21:00:00', 2, 'AVAILABLE'),
(53, 6, '2026-12-19', '21:00:00', '21:30:00', 2, 'AVAILABLE'),
(54, 6, '2026-12-19', '21:30:00', '22:00:00', 2, 'AVAILABLE'),
(55, 6, '2026-12-19', '22:00:00', '22:30:00', 2, 'AVAILABLE'),
(56, 6, '2026-12-19', '22:30:00', '23:00:00', 2, 'AVAILABLE'),
(57, 6, '2026-12-19', '23:00:00', '23:30:00', 2, 'AVAILABLE'),
(58, 6, '2026-12-21', '09:00:00', '09:30:00', 2, 'AVAILABLE'),
(59, 6, '2026-12-21', '09:30:00', '10:00:00', 2, 'AVAILABLE'),
(60, 6, '2026-12-21', '10:00:00', '10:30:00', 2, 'AVAILABLE'),
(61, 6, '2026-12-21', '10:30:00', '11:00:00', 2, 'AVAILABLE'),
(62, 6, '2026-12-21', '11:00:00', '11:30:00', 2, 'AVAILABLE'),
(63, 6, '2026-12-21', '11:30:00', '12:00:00', 2, 'AVAILABLE'),
(64, 6, '2026-12-21', '12:00:00', '12:30:00', 2, 'AVAILABLE'),
(65, 6, '2026-12-21', '12:30:00', '13:00:00', 2, 'AVAILABLE'),
(66, 6, '2026-12-21', '13:00:00', '13:30:00', 2, 'AVAILABLE'),
(67, 6, '2026-12-21', '13:30:00', '14:00:00', 2, 'AVAILABLE'),
(68, 6, '2026-12-21', '14:00:00', '14:30:00', 2, 'AVAILABLE'),
(69, 6, '2026-12-21', '14:30:00', '15:00:00', 2, 'AVAILABLE'),
(70, 6, '2026-12-21', '15:00:00', '15:30:00', 2, 'AVAILABLE'),
(71, 6, '2026-12-21', '15:30:00', '16:00:00', 2, 'AVAILABLE'),
(72, 6, '2026-12-21', '16:00:00', '16:30:00', 2, 'AVAILABLE'),
(73, 6, '2026-12-21', '16:30:00', '17:00:00', 2, 'AVAILABLE'),
(74, 6, '2026-12-21', '17:00:00', '17:30:00', 2, 'AVAILABLE'),
(75, 6, '2026-12-21', '17:30:00', '18:00:00', 2, 'AVAILABLE'),
(76, 6, '2026-12-21', '18:00:00', '18:30:00', 2, 'AVAILABLE'),
(77, 6, '2026-12-21', '18:30:00', '19:00:00', 2, 'AVAILABLE'),
(78, 6, '2026-12-21', '19:00:00', '19:30:00', 2, 'AVAILABLE'),
(79, 6, '2026-12-21', '19:30:00', '20:00:00', 2, 'AVAILABLE'),
(80, 6, '2026-12-21', '20:00:00', '20:30:00', 2, 'AVAILABLE'),
(81, 6, '2026-12-21', '20:30:00', '21:00:00', 2, 'AVAILABLE'),
(82, 6, '2026-12-21', '21:00:00', '21:30:00', 2, 'AVAILABLE'),
(83, 6, '2026-12-21', '21:30:00', '22:00:00', 2, 'AVAILABLE'),
(84, 6, '2026-12-22', '10:00:00', '10:30:00', 2, 'AVAILABLE'),
(85, 6, '2026-12-22', '10:30:00', '11:00:00', 2, 'AVAILABLE'),
(86, 6, '2026-12-22', '11:00:00', '11:30:00', 2, 'AVAILABLE'),
(87, 6, '2026-12-22', '11:30:00', '12:00:00', 2, 'AVAILABLE'),
(88, 6, '2026-12-22', '12:00:00', '12:30:00', 2, 'AVAILABLE'),
(89, 6, '2026-12-22', '12:30:00', '13:00:00', 2, 'AVAILABLE'),
(90, 6, '2026-12-22', '13:00:00', '13:30:00', 2, 'AVAILABLE'),
(91, 6, '2026-12-22', '13:30:00', '14:00:00', 2, 'AVAILABLE'),
(92, 6, '2026-12-22', '14:00:00', '14:30:00', 2, 'AVAILABLE'),
(93, 6, '2026-12-22', '14:30:00', '15:00:00', 2, 'AVAILABLE'),
(94, 6, '2026-12-22', '15:00:00', '15:30:00', 2, 'AVAILABLE'),
(95, 6, '2026-12-22', '15:30:00', '16:00:00', 2, 'AVAILABLE'),
(96, 6, '2026-12-22', '16:00:00', '16:30:00', 2, 'AVAILABLE'),
(97, 6, '2026-12-22', '16:30:00', '17:00:00', 2, 'AVAILABLE'),
(98, 6, '2026-12-22', '17:00:00', '17:30:00', 2, 'AVAILABLE'),
(99, 6, '2026-12-22', '17:30:00', '18:00:00', 2, 'AVAILABLE'),
(100, 6, '2026-12-22', '18:00:00', '18:30:00', 2, 'AVAILABLE'),
(101, 6, '2026-12-22', '18:30:00', '19:00:00', 2, 'AVAILABLE'),
(102, 6, '2026-12-22', '19:00:00', '19:30:00', 2, 'AVAILABLE'),
(103, 6, '2026-12-22', '19:30:00', '20:00:00', 2, 'AVAILABLE'),
(104, 6, '2026-12-22', '20:00:00', '20:30:00', 2, 'AVAILABLE'),
(105, 6, '2026-12-22', '20:30:00', '21:00:00', 2, 'AVAILABLE'),
(106, 6, '2026-12-22', '21:00:00', '21:30:00', 2, 'AVAILABLE'),
(107, 6, '2026-12-22', '21:30:00', '22:00:00', 2, 'AVAILABLE'),
(108, 6, '2026-12-23', '11:00:00', '11:30:00', 2, 'AVAILABLE'),
(109, 6, '2026-12-23', '11:30:00', '12:00:00', 2, 'AVAILABLE'),
(110, 6, '2026-12-23', '12:00:00', '12:30:00', 2, 'AVAILABLE'),
(111, 6, '2026-12-23', '12:30:00', '13:00:00', 2, 'AVAILABLE'),
(112, 6, '2026-12-23', '13:00:00', '13:30:00', 2, 'AVAILABLE'),
(113, 6, '2026-12-23', '13:30:00', '14:00:00', 2, 'AVAILABLE'),
(114, 6, '2026-12-23', '14:00:00', '14:30:00', 2, 'AVAILABLE'),
(115, 6, '2026-12-23', '14:30:00', '15:00:00', 2, 'AVAILABLE'),
(116, 6, '2026-12-23', '15:00:00', '15:30:00', 2, 'AVAILABLE'),
(117, 6, '2026-12-23', '15:30:00', '16:00:00', 2, 'AVAILABLE'),
(118, 6, '2026-12-23', '16:00:00', '16:30:00', 2, 'AVAILABLE'),
(119, 6, '2026-12-23', '16:30:00', '17:00:00', 2, 'AVAILABLE'),
(120, 6, '2026-12-23', '17:00:00', '17:30:00', 2, 'AVAILABLE'),
(121, 6, '2026-12-23', '17:30:00', '18:00:00', 2, 'AVAILABLE'),
(122, 6, '2026-12-23', '18:00:00', '18:30:00', 2, 'AVAILABLE'),
(123, 6, '2026-12-23', '18:30:00', '19:00:00', 2, 'AVAILABLE'),
(124, 6, '2026-12-23', '19:00:00', '19:30:00', 2, 'AVAILABLE'),
(125, 6, '2026-12-23', '19:30:00', '20:00:00', 2, 'AVAILABLE'),
(126, 6, '2026-12-23', '20:00:00', '20:30:00', 2, 'AVAILABLE'),
(127, 6, '2026-12-23', '20:30:00', '21:00:00', 2, 'AVAILABLE'),
(128, 6, '2026-12-23', '21:00:00', '21:30:00', 2, 'AVAILABLE'),
(129, 6, '2026-12-23', '21:30:00', '22:00:00', 2, 'AVAILABLE'),
(130, 6, '2026-12-23', '22:00:00', '22:30:00', 2, 'AVAILABLE'),
(131, 6, '2026-12-23', '22:30:00', '23:00:00', 2, 'AVAILABLE'),
(132, 6, '2026-12-23', '23:00:00', '23:30:00', 2, 'AVAILABLE'),
(133, 3, '2026-12-18', '11:45:00', '12:00:00', 3, 'AVAILABLE'),
(134, 3, '2026-12-18', '12:00:00', '12:15:00', 3, 'AVAILABLE'),
(135, 3, '2026-12-18', '12:15:00', '12:30:00', 3, 'AVAILABLE'),
(136, 3, '2026-12-18', '12:30:00', '12:45:00', 3, 'AVAILABLE'),
(137, 3, '2026-12-18', '12:45:00', '13:00:00', 3, 'AVAILABLE'),
(138, 3, '2026-12-18', '13:00:00', '13:15:00', 3, 'AVAILABLE'),
(139, 3, '2026-12-18', '13:15:00', '13:30:00', 3, 'AVAILABLE'),
(140, 3, '2026-12-18', '13:30:00', '13:45:00', 3, 'AVAILABLE'),
(141, 3, '2026-12-18', '13:45:00', '14:00:00', 3, 'AVAILABLE'),
(142, 3, '2026-12-18', '14:00:00', '14:15:00', 3, 'AVAILABLE'),
(143, 3, '2026-12-18', '14:15:00', '14:30:00', 3, 'AVAILABLE'),
(144, 3, '2026-12-18', '14:30:00', '14:45:00', 3, 'AVAILABLE'),
(145, 3, '2026-12-18', '14:45:00', '15:00:00', 3, 'AVAILABLE'),
(146, 3, '2026-12-18', '15:00:00', '15:15:00', 3, 'AVAILABLE'),
(147, 3, '2026-12-18', '15:15:00', '15:30:00', 3, 'AVAILABLE'),
(148, 3, '2026-12-18', '15:30:00', '15:45:00', 3, 'AVAILABLE'),
(149, 3, '2026-12-18', '15:45:00', '16:00:00', 3, 'AVAILABLE'),
(150, 3, '2026-12-18', '16:00:00', '16:15:00', 3, 'AVAILABLE'),
(151, 3, '2026-12-18', '16:15:00', '16:30:00', 3, 'AVAILABLE'),
(152, 3, '2026-12-18', '16:30:00', '16:45:00', 3, 'AVAILABLE'),
(153, 3, '2026-12-18', '16:45:00', '17:00:00', 3, 'AVAILABLE'),
(154, 3, '2026-12-18', '17:00:00', '17:15:00', 3, 'AVAILABLE'),
(155, 3, '2026-12-18', '17:15:00', '17:30:00', 3, 'AVAILABLE'),
(156, 3, '2026-12-18', '17:30:00', '17:45:00', 3, 'AVAILABLE'),
(157, 3, '2026-12-18', '17:45:00', '18:00:00', 3, 'AVAILABLE'),
(158, 3, '2026-12-18', '18:00:00', '18:15:00', 3, 'AVAILABLE'),
(159, 3, '2026-12-18', '18:15:00', '18:30:00', 3, 'AVAILABLE'),
(160, 3, '2026-12-18', '18:45:00', '19:00:00', 3, 'AVAILABLE'),
(161, 3, '2026-12-18', '19:00:00', '19:15:00', 3, 'AVAILABLE'),
(162, 3, '2026-12-18', '19:15:00', '19:30:00', 3, 'AVAILABLE'),
(163, 3, '2026-12-18', '19:30:00', '19:45:00', 3, 'AVAILABLE'),
(164, 3, '2026-12-18', '19:45:00', '20:00:00', 3, 'AVAILABLE'),
(165, 3, '2026-12-18', '20:00:00', '20:15:00', 3, 'AVAILABLE'),
(166, 3, '2026-12-18', '20:15:00', '20:30:00', 3, 'AVAILABLE'),
(167, 3, '2026-12-18', '20:30:00', '20:45:00', 3, 'AVAILABLE'),
(168, 3, '2026-12-18', '20:45:00', '21:00:00', 3, 'AVAILABLE'),
(169, 3, '2026-12-18', '21:00:00', '21:15:00', 3, 'AVAILABLE'),
(170, 3, '2026-12-18', '21:15:00', '21:30:00', 3, 'AVAILABLE'),
(171, 3, '2026-12-18', '21:30:00', '21:45:00', 3, 'AVAILABLE'),
(172, 3, '2026-12-18', '21:45:00', '22:00:00', 3, 'AVAILABLE'),
(173, 3, '2026-12-18', '22:00:00', '22:15:00', 3, 'AVAILABLE'),
(174, 3, '2026-12-18', '22:15:00', '22:30:00', 3, 'AVAILABLE'),
(175, 3, '2026-12-18', '22:30:00', '22:45:00', 3, 'AVAILABLE'),
(176, 3, '2026-12-18', '22:45:00', '23:00:00', 3, 'AVAILABLE'),
(177, 3, '2026-12-18', '23:00:00', '23:15:00', 3, 'AVAILABLE'),
(178, 3, '2026-12-18', '23:15:00', '23:30:00', 3, 'AVAILABLE'),
(179, 3, '2026-12-18', '23:30:00', '23:45:00', 3, 'AVAILABLE'),
(180, 3, '2026-12-19', '10:00:00', '10:15:00', 3, 'AVAILABLE'),
(181, 3, '2026-12-19', '10:15:00', '10:30:00', 3, 'AVAILABLE'),
(182, 3, '2026-12-19', '10:30:00', '10:45:00', 3, 'AVAILABLE'),
(183, 3, '2026-12-19', '10:45:00', '11:00:00', 3, 'AVAILABLE'),
(184, 3, '2026-12-19', '11:00:00', '11:15:00', 3, 'AVAILABLE'),
(185, 3, '2026-12-19', '11:15:00', '11:30:00', 3, 'AVAILABLE'),
(186, 3, '2026-12-19', '11:30:00', '11:45:00', 3, 'AVAILABLE'),
(187, 3, '2026-12-19', '11:45:00', '12:00:00', 3, 'AVAILABLE'),
(188, 3, '2026-12-19', '12:00:00', '12:15:00', 3, 'AVAILABLE'),
(189, 3, '2026-12-19', '12:15:00', '12:30:00', 3, 'AVAILABLE'),
(190, 3, '2026-12-19', '12:30:00', '12:45:00', 3, 'AVAILABLE'),
(191, 3, '2026-12-19', '12:45:00', '13:00:00', 3, 'AVAILABLE'),
(192, 3, '2026-12-19', '13:00:00', '13:15:00', 3, 'AVAILABLE'),
(193, 3, '2026-12-19', '13:15:00', '13:30:00', 3, 'AVAILABLE'),
(194, 3, '2026-12-19', '13:30:00', '13:45:00', 3, 'AVAILABLE'),
(195, 3, '2026-12-19', '13:45:00', '14:00:00', 3, 'AVAILABLE'),
(196, 3, '2026-12-19', '14:00:00', '14:15:00', 3, 'AVAILABLE'),
(197, 3, '2026-12-19', '14:15:00', '14:30:00', 3, 'AVAILABLE'),
(198, 3, '2026-12-19', '14:30:00', '14:45:00', 3, 'AVAILABLE'),
(199, 3, '2026-12-19', '14:45:00', '15:00:00', 3, 'AVAILABLE'),
(200, 3, '2026-12-19', '15:00:00', '15:15:00', 3, 'AVAILABLE'),
(201, 3, '2026-12-19', '15:15:00', '15:30:00', 3, 'AVAILABLE'),
(202, 3, '2026-12-19', '15:30:00', '15:45:00', 3, 'AVAILABLE'),
(203, 3, '2026-12-19', '15:45:00', '16:00:00', 3, 'AVAILABLE'),
(204, 3, '2026-12-19', '16:00:00', '16:15:00', 3, 'AVAILABLE'),
(205, 3, '2026-12-19', '16:15:00', '16:30:00', 3, 'AVAILABLE'),
(206, 3, '2026-12-19', '16:30:00', '16:45:00', 3, 'AVAILABLE'),
(207, 3, '2026-12-19', '16:45:00', '17:00:00', 3, 'AVAILABLE'),
(208, 3, '2026-12-19', '17:00:00', '17:15:00', 3, 'AVAILABLE'),
(209, 3, '2026-12-19', '17:15:00', '17:30:00', 3, 'AVAILABLE'),
(210, 3, '2026-12-19', '17:30:00', '17:45:00', 3, 'AVAILABLE'),
(211, 3, '2026-12-19', '17:45:00', '18:00:00', 3, 'AVAILABLE'),
(212, 3, '2026-12-19', '18:00:00', '18:15:00', 3, 'AVAILABLE'),
(213, 3, '2026-12-19', '18:15:00', '18:30:00', 3, 'AVAILABLE'),
(214, 3, '2026-12-19', '18:30:00', '18:45:00', 3, 'AVAILABLE'),
(215, 3, '2026-12-19', '18:45:00', '19:00:00', 3, 'AVAILABLE'),
(216, 3, '2026-12-19', '19:00:00', '19:15:00', 3, 'AVAILABLE'),
(217, 3, '2026-12-19', '19:15:00', '19:30:00', 3, 'AVAILABLE'),
(218, 3, '2026-12-19', '19:30:00', '19:45:00', 3, 'AVAILABLE'),
(219, 3, '2026-12-19', '19:45:00', '20:00:00', 3, 'AVAILABLE'),
(220, 3, '2026-12-19', '20:00:00', '20:15:00', 3, 'AVAILABLE'),
(221, 3, '2026-12-19', '20:15:00', '20:30:00', 3, 'AVAILABLE'),
(222, 3, '2026-12-19', '20:30:00', '20:45:00', 3, 'AVAILABLE'),
(223, 3, '2026-12-19', '20:45:00', '21:00:00', 3, 'AVAILABLE'),
(224, 3, '2026-12-19', '21:00:00', '21:15:00', 3, 'AVAILABLE'),
(225, 3, '2026-12-19', '21:15:00', '21:30:00', 3, 'AVAILABLE'),
(226, 3, '2026-12-19', '21:30:00', '21:45:00', 3, 'AVAILABLE'),
(227, 3, '2026-12-19', '21:45:00', '22:00:00', 3, 'AVAILABLE'),
(228, 3, '2026-12-19', '22:00:00', '22:15:00', 3, 'AVAILABLE'),
(229, 3, '2026-12-19', '22:15:00', '22:30:00', 3, 'AVAILABLE'),
(230, 3, '2026-12-19', '22:30:00', '22:45:00', 3, 'AVAILABLE'),
(231, 3, '2026-12-19', '22:45:00', '23:00:00', 3, 'AVAILABLE'),
(232, 3, '2026-12-19', '23:00:00', '23:15:00', 3, 'AVAILABLE'),
(233, 3, '2026-12-19', '23:15:00', '23:30:00', 3, 'AVAILABLE'),
(234, 3, '2026-12-19', '23:30:00', '23:45:00', 3, 'AVAILABLE'),
(235, 3, '2026-12-21', '09:00:00', '09:15:00', 3, 'AVAILABLE'),
(236, 3, '2026-12-21', '09:15:00', '09:30:00', 3, 'AVAILABLE'),
(237, 3, '2026-12-21', '09:30:00', '09:45:00', 3, 'AVAILABLE'),
(238, 3, '2026-12-21', '09:45:00', '10:00:00', 3, 'AVAILABLE'),
(239, 3, '2026-12-21', '10:00:00', '10:15:00', 3, 'AVAILABLE'),
(240, 3, '2026-12-21', '10:15:00', '10:30:00', 3, 'AVAILABLE'),
(241, 3, '2026-12-21', '10:30:00', '10:45:00', 3, 'AVAILABLE'),
(242, 3, '2026-12-21', '10:45:00', '11:00:00', 3, 'AVAILABLE'),
(243, 3, '2026-12-21', '11:00:00', '11:15:00', 3, 'AVAILABLE'),
(244, 3, '2026-12-21', '11:15:00', '11:30:00', 3, 'AVAILABLE'),
(245, 3, '2026-12-21', '11:30:00', '11:45:00', 3, 'AVAILABLE'),
(246, 3, '2026-12-21', '11:45:00', '12:00:00', 3, 'AVAILABLE'),
(247, 3, '2026-12-21', '12:00:00', '12:15:00', 3, 'AVAILABLE'),
(248, 3, '2026-12-21', '12:15:00', '12:30:00', 3, 'AVAILABLE'),
(249, 3, '2026-12-21', '12:30:00', '12:45:00', 3, 'AVAILABLE'),
(250, 3, '2026-12-21', '12:45:00', '13:00:00', 3, 'AVAILABLE'),
(251, 3, '2026-12-21', '13:00:00', '13:15:00', 3, 'AVAILABLE'),
(252, 3, '2026-12-21', '13:15:00', '13:30:00', 3, 'AVAILABLE'),
(253, 3, '2026-12-21', '13:30:00', '13:45:00', 3, 'AVAILABLE'),
(254, 3, '2026-12-21', '13:45:00', '14:00:00', 3, 'AVAILABLE'),
(255, 3, '2026-12-21', '14:00:00', '14:15:00', 3, 'AVAILABLE'),
(256, 3, '2026-12-21', '14:15:00', '14:30:00', 3, 'AVAILABLE'),
(257, 3, '2026-12-21', '14:30:00', '14:45:00', 3, 'AVAILABLE'),
(258, 3, '2026-12-21', '14:45:00', '15:00:00', 3, 'AVAILABLE'),
(259, 3, '2026-12-21', '15:00:00', '15:15:00', 3, 'AVAILABLE'),
(260, 3, '2026-12-21', '15:15:00', '15:30:00', 3, 'AVAILABLE'),
(261, 3, '2026-12-21', '15:30:00', '15:45:00', 3, 'AVAILABLE'),
(262, 3, '2026-12-21', '15:45:00', '16:00:00', 3, 'AVAILABLE'),
(263, 3, '2026-12-21', '16:00:00', '16:15:00', 3, 'AVAILABLE'),
(264, 3, '2026-12-21', '16:15:00', '16:30:00', 3, 'AVAILABLE'),
(265, 3, '2026-12-21', '16:30:00', '16:45:00', 3, 'AVAILABLE'),
(266, 3, '2026-12-21', '16:45:00', '17:00:00', 3, 'AVAILABLE'),
(267, 3, '2026-12-21', '17:00:00', '17:15:00', 3, 'AVAILABLE'),
(268, 3, '2026-12-21', '17:15:00', '17:30:00', 3, 'AVAILABLE'),
(269, 3, '2026-12-21', '17:30:00', '17:45:00', 3, 'AVAILABLE'),
(270, 3, '2026-12-21', '17:45:00', '18:00:00', 3, 'AVAILABLE'),
(271, 3, '2026-12-21', '18:00:00', '18:15:00', 3, 'AVAILABLE'),
(272, 3, '2026-12-21', '18:15:00', '18:30:00', 3, 'AVAILABLE'),
(273, 3, '2026-12-21', '18:30:00', '18:45:00', 3, 'AVAILABLE'),
(274, 3, '2026-12-21', '18:45:00', '19:00:00', 3, 'AVAILABLE'),
(275, 3, '2026-12-21', '19:00:00', '19:15:00', 3, 'AVAILABLE'),
(276, 3, '2026-12-21', '19:15:00', '19:30:00', 3, 'AVAILABLE'),
(277, 3, '2026-12-21', '19:30:00', '19:45:00', 3, 'AVAILABLE'),
(278, 3, '2026-12-21', '19:45:00', '20:00:00', 3, 'AVAILABLE'),
(279, 3, '2026-12-21', '20:00:00', '20:15:00', 3, 'AVAILABLE'),
(280, 3, '2026-12-21', '20:15:00', '20:30:00', 3, 'AVAILABLE'),
(281, 3, '2026-12-21', '20:30:00', '20:45:00', 3, 'AVAILABLE'),
(282, 3, '2026-12-21', '20:45:00', '21:00:00', 3, 'AVAILABLE'),
(283, 3, '2026-12-21', '21:00:00', '21:15:00', 3, 'AVAILABLE'),
(284, 3, '2026-12-21', '21:15:00', '21:30:00', 3, 'AVAILABLE'),
(285, 3, '2026-12-21', '21:30:00', '21:45:00', 3, 'AVAILABLE'),
(286, 3, '2026-12-21', '21:45:00', '22:00:00', 3, 'AVAILABLE'),
(287, 1, '2026-12-20', '14:30:00', '14:45:00', 5, 'AVAILABLE'),
(288, 1, '2026-12-20', '14:45:00', '15:00:00', 5, 'AVAILABLE'),
(289, 1, '2026-12-20', '15:00:00', '15:15:00', 5, 'AVAILABLE'),
(290, 1, '2026-12-20', '15:15:00', '15:30:00', 5, 'AVAILABLE'),
(291, 1, '2026-12-20', '15:30:00', '15:45:00', 5, 'AVAILABLE'),
(292, 1, '2026-12-20', '15:45:00', '16:00:00', 5, 'AVAILABLE'),
(293, 1, '2026-12-20', '16:00:00', '16:15:00', 5, 'AVAILABLE'),
(294, 1, '2026-12-20', '16:15:00', '16:30:00', 5, 'AVAILABLE'),
(295, 1, '2026-12-20', '16:30:00', '16:45:00', 5, 'AVAILABLE'),
(296, 1, '2026-12-20', '16:45:00', '17:00:00', 5, 'AVAILABLE'),
(297, 1, '2026-12-20', '17:00:00', '17:15:00', 5, 'AVAILABLE'),
(298, 1, '2026-12-20', '17:15:00', '17:30:00', 5, 'AVAILABLE'),
(299, 1, '2026-12-20', '17:30:00', '17:45:00', 5, 'AVAILABLE'),
(300, 1, '2026-12-20', '17:45:00', '18:00:00', 5, 'AVAILABLE'),
(301, 1, '2026-12-20', '18:00:00', '18:15:00', 5, 'AVAILABLE'),
(302, 1, '2026-12-20', '18:15:00', '18:30:00', 5, 'AVAILABLE'),
(303, 1, '2026-12-20', '18:30:00', '18:45:00', 5, 'AVAILABLE'),
(304, 1, '2026-12-20', '18:45:00', '19:00:00', 5, 'AVAILABLE'),
(305, 1, '2026-12-20', '19:00:00', '19:15:00', 5, 'AVAILABLE'),
(306, 1, '2026-12-20', '19:15:00', '19:30:00', 5, 'AVAILABLE'),
(307, 1, '2026-12-20', '19:30:00', '19:45:00', 5, 'AVAILABLE'),
(308, 1, '2026-12-20', '19:45:00', '20:00:00', 5, 'AVAILABLE'),
(309, 1, '2026-12-20', '20:00:00', '20:15:00', 5, 'AVAILABLE'),
(310, 1, '2026-12-20', '20:15:00', '20:30:00', 5, 'AVAILABLE'),
(311, 1, '2026-12-20', '20:30:00', '20:45:00', 5, 'AVAILABLE'),
(312, 1, '2026-12-20', '20:45:00', '21:00:00', 5, 'AVAILABLE'),
(313, 1, '2026-12-20', '21:00:00', '21:15:00', 5, 'AVAILABLE'),
(314, 1, '2026-12-20', '21:15:00', '21:30:00', 5, 'AVAILABLE'),
(315, 1, '2026-12-20', '21:30:00', '21:45:00', 5, 'AVAILABLE'),
(316, 1, '2026-12-20', '21:45:00', '22:00:00', 5, 'AVAILABLE'),
(317, 1, '2026-12-20', '22:00:00', '22:15:00', 5, 'AVAILABLE'),
(318, 1, '2026-12-20', '22:15:00', '22:30:00', 5, 'AVAILABLE'),
(319, 1, '2026-12-20', '22:30:00', '22:45:00', 5, 'AVAILABLE'),
(320, 1, '2026-12-20', '22:45:00', '23:00:00', 5, 'AVAILABLE'),
(321, 1, '2026-12-20', '23:00:00', '23:15:00', 5, 'AVAILABLE'),
(322, 1, '2026-12-20', '23:15:00', '23:30:00', 5, 'AVAILABLE'),
(323, 1, '2026-12-20', '23:30:00', '23:45:00', 5, 'AVAILABLE'),
(324, 3, '2026-12-20', '14:30:00', '14:45:00', 3, 'AVAILABLE'),
(325, 3, '2026-12-20', '14:45:00', '15:00:00', 3, 'AVAILABLE'),
(326, 3, '2026-12-20', '15:00:00', '15:15:00', 3, 'AVAILABLE'),
(327, 3, '2026-12-20', '15:15:00', '15:30:00', 3, 'AVAILABLE'),
(328, 3, '2026-12-20', '15:30:00', '15:45:00', 3, 'AVAILABLE'),
(329, 3, '2026-12-20', '15:45:00', '16:00:00', 3, 'AVAILABLE'),
(330, 3, '2026-12-20', '16:00:00', '16:15:00', 3, 'AVAILABLE'),
(331, 3, '2026-12-20', '16:15:00', '16:30:00', 3, 'AVAILABLE'),
(332, 3, '2026-12-20', '16:30:00', '16:45:00', 3, 'AVAILABLE'),
(333, 3, '2026-12-20', '16:45:00', '17:00:00', 3, 'AVAILABLE'),
(334, 3, '2026-12-20', '17:00:00', '17:15:00', 3, 'AVAILABLE'),
(335, 3, '2026-12-20', '17:15:00', '17:30:00', 3, 'AVAILABLE'),
(336, 3, '2026-12-20', '17:30:00', '17:45:00', 3, 'AVAILABLE'),
(337, 3, '2026-12-20', '17:45:00', '18:00:00', 3, 'AVAILABLE'),
(338, 3, '2026-12-20', '18:00:00', '18:15:00', 3, 'AVAILABLE'),
(339, 3, '2026-12-20', '18:15:00', '18:30:00', 3, 'AVAILABLE'),
(340, 3, '2026-12-20', '18:30:00', '18:45:00', 3, 'AVAILABLE'),
(341, 3, '2026-12-20', '18:45:00', '19:00:00', 3, 'AVAILABLE'),
(342, 3, '2026-12-20', '19:00:00', '19:15:00', 3, 'AVAILABLE'),
(343, 3, '2026-12-20', '19:15:00', '19:30:00', 3, 'AVAILABLE'),
(344, 3, '2026-12-20', '19:30:00', '19:45:00', 3, 'AVAILABLE'),
(345, 3, '2026-12-20', '19:45:00', '20:00:00', 3, 'AVAILABLE'),
(346, 3, '2026-12-20', '20:00:00', '20:15:00', 3, 'AVAILABLE'),
(347, 3, '2026-12-20', '20:15:00', '20:30:00', 3, 'AVAILABLE'),
(348, 3, '2026-12-20', '20:30:00', '20:45:00', 3, 'AVAILABLE'),
(349, 3, '2026-12-20', '20:45:00', '21:00:00', 3, 'AVAILABLE'),
(350, 3, '2026-12-20', '21:00:00', '21:15:00', 3, 'AVAILABLE'),
(351, 3, '2026-12-20', '21:15:00', '21:30:00', 3, 'AVAILABLE'),
(352, 3, '2026-12-20', '21:30:00', '21:45:00', 3, 'AVAILABLE'),
(353, 3, '2026-12-20', '21:45:00', '22:00:00', 3, 'AVAILABLE'),
(354, 3, '2026-12-22', '10:00:00', '10:15:00', 3, 'AVAILABLE'),
(355, 3, '2026-12-22', '10:15:00', '10:30:00', 3, 'AVAILABLE'),
(356, 3, '2026-12-22', '10:30:00', '10:45:00', 3, 'AVAILABLE'),
(357, 3, '2026-12-22', '10:45:00', '11:00:00', 3, 'AVAILABLE'),
(358, 3, '2026-12-22', '11:00:00', '11:15:00', 3, 'AVAILABLE'),
(359, 3, '2026-12-22', '11:15:00', '11:30:00', 3, 'AVAILABLE'),
(360, 3, '2026-12-22', '11:30:00', '11:45:00', 3, 'AVAILABLE'),
(361, 3, '2026-12-22', '11:45:00', '12:00:00', 3, 'AVAILABLE'),
(362, 3, '2026-12-22', '12:00:00', '12:15:00', 3, 'AVAILABLE'),
(363, 3, '2026-12-22', '12:15:00', '12:30:00', 3, 'AVAILABLE'),
(364, 3, '2026-12-22', '12:30:00', '12:45:00', 3, 'AVAILABLE'),
(365, 3, '2026-12-22', '12:45:00', '13:00:00', 3, 'AVAILABLE'),
(366, 3, '2026-12-22', '13:00:00', '13:15:00', 3, 'AVAILABLE'),
(367, 3, '2026-12-22', '13:15:00', '13:30:00', 3, 'AVAILABLE'),
(368, 3, '2026-12-22', '13:30:00', '13:45:00', 3, 'AVAILABLE'),
(369, 3, '2026-12-22', '13:45:00', '14:00:00', 3, 'AVAILABLE'),
(370, 3, '2026-12-22', '14:00:00', '14:15:00', 3, 'AVAILABLE'),
(371, 3, '2026-12-22', '14:15:00', '14:30:00', 3, 'AVAILABLE'),
(372, 3, '2026-12-22', '14:30:00', '14:45:00', 3, 'AVAILABLE'),
(373, 3, '2026-12-22', '14:45:00', '15:00:00', 3, 'AVAILABLE'),
(374, 3, '2026-12-22', '15:00:00', '15:15:00', 3, 'AVAILABLE'),
(375, 3, '2026-12-22', '15:15:00', '15:30:00', 3, 'AVAILABLE'),
(376, 3, '2026-12-22', '15:30:00', '15:45:00', 3, 'AVAILABLE'),
(377, 3, '2026-12-22', '15:45:00', '16:00:00', 3, 'AVAILABLE'),
(378, 3, '2026-12-22', '16:00:00', '16:15:00', 3, 'AVAILABLE'),
(379, 3, '2026-12-22', '16:15:00', '16:30:00', 3, 'AVAILABLE'),
(380, 3, '2026-12-22', '16:30:00', '16:45:00', 3, 'AVAILABLE'),
(381, 3, '2026-12-22', '16:45:00', '17:00:00', 3, 'AVAILABLE'),
(382, 3, '2026-12-22', '17:00:00', '17:15:00', 3, 'AVAILABLE'),
(383, 3, '2026-12-22', '17:15:00', '17:30:00', 3, 'AVAILABLE'),
(384, 3, '2026-12-22', '17:30:00', '17:45:00', 3, 'AVAILABLE'),
(385, 3, '2026-12-22', '17:45:00', '18:00:00', 3, 'AVAILABLE'),
(386, 3, '2026-12-22', '18:00:00', '18:15:00', 3, 'AVAILABLE'),
(387, 3, '2026-12-22', '18:15:00', '18:30:00', 3, 'AVAILABLE'),
(388, 3, '2026-12-22', '18:30:00', '18:45:00', 3, 'AVAILABLE'),
(389, 3, '2026-12-22', '18:45:00', '19:00:00', 3, 'AVAILABLE'),
(390, 3, '2026-12-22', '19:00:00', '19:15:00', 3, 'AVAILABLE'),
(391, 3, '2026-12-22', '19:15:00', '19:30:00', 3, 'AVAILABLE'),
(392, 3, '2026-12-22', '19:30:00', '19:45:00', 3, 'AVAILABLE'),
(393, 3, '2026-12-22', '19:45:00', '20:00:00', 3, 'AVAILABLE'),
(394, 3, '2026-12-22', '20:00:00', '20:15:00', 3, 'AVAILABLE'),
(395, 3, '2026-12-22', '20:15:00', '20:30:00', 3, 'AVAILABLE'),
(396, 3, '2026-12-22', '20:30:00', '20:45:00', 3, 'AVAILABLE'),
(397, 3, '2026-12-22', '20:45:00', '21:00:00', 3, 'AVAILABLE'),
(398, 3, '2026-12-22', '21:00:00', '21:15:00', 3, 'AVAILABLE'),
(399, 3, '2026-12-22', '21:15:00', '21:30:00', 3, 'AVAILABLE'),
(400, 3, '2026-12-22', '21:30:00', '21:45:00', 3, 'AVAILABLE'),
(401, 3, '2026-12-22', '21:45:00', '22:00:00', 3, 'AVAILABLE'),
(402, 3, '2026-12-23', '11:00:00', '11:15:00', 3, 'AVAILABLE'),
(403, 3, '2026-12-23', '11:15:00', '11:30:00', 3, 'AVAILABLE'),
(404, 3, '2026-12-23', '11:30:00', '11:45:00', 3, 'AVAILABLE'),
(405, 3, '2026-12-23', '11:45:00', '12:00:00', 3, 'AVAILABLE'),
(406, 3, '2026-12-23', '12:00:00', '12:15:00', 3, 'AVAILABLE'),
(407, 3, '2026-12-23', '12:15:00', '12:30:00', 3, 'AVAILABLE'),
(408, 3, '2026-12-23', '12:30:00', '12:45:00', 3, 'AVAILABLE'),
(409, 3, '2026-12-23', '12:45:00', '13:00:00', 3, 'AVAILABLE'),
(410, 3, '2026-12-23', '13:00:00', '13:15:00', 3, 'AVAILABLE'),
(411, 3, '2026-12-23', '13:15:00', '13:30:00', 3, 'AVAILABLE'),
(412, 3, '2026-12-23', '13:30:00', '13:45:00', 3, 'AVAILABLE'),
(413, 3, '2026-12-23', '13:45:00', '14:00:00', 3, 'AVAILABLE'),
(414, 3, '2026-12-23', '14:00:00', '14:15:00', 3, 'AVAILABLE'),
(415, 3, '2026-12-23', '14:15:00', '14:30:00', 3, 'AVAILABLE'),
(416, 3, '2026-12-23', '14:30:00', '14:45:00', 3, 'AVAILABLE'),
(417, 3, '2026-12-23', '14:45:00', '15:00:00', 3, 'AVAILABLE'),
(418, 3, '2026-12-23', '15:00:00', '15:15:00', 3, 'AVAILABLE'),
(419, 3, '2026-12-23', '15:15:00', '15:30:00', 3, 'AVAILABLE'),
(420, 3, '2026-12-23', '15:30:00', '15:45:00', 3, 'AVAILABLE'),
(421, 3, '2026-12-23', '15:45:00', '16:00:00', 3, 'AVAILABLE'),
(422, 3, '2026-12-23', '16:00:00', '16:15:00', 3, 'AVAILABLE'),
(423, 3, '2026-12-23', '16:15:00', '16:30:00', 3, 'AVAILABLE'),
(424, 3, '2026-12-23', '16:30:00', '16:45:00', 3, 'AVAILABLE'),
(425, 3, '2026-12-23', '16:45:00', '17:00:00', 3, 'AVAILABLE'),
(426, 3, '2026-12-23', '17:00:00', '17:15:00', 3, 'AVAILABLE'),
(427, 3, '2026-12-23', '17:15:00', '17:30:00', 3, 'AVAILABLE'),
(428, 3, '2026-12-23', '17:30:00', '17:45:00', 3, 'AVAILABLE'),
(429, 3, '2026-12-23', '17:45:00', '18:00:00', 3, 'AVAILABLE'),
(430, 3, '2026-12-23', '18:00:00', '18:15:00', 3, 'AVAILABLE'),
(431, 3, '2026-12-23', '18:15:00', '18:30:00', 3, 'AVAILABLE'),
(432, 3, '2026-12-23', '18:30:00', '18:45:00', 3, 'AVAILABLE'),
(433, 3, '2026-12-23', '18:45:00', '19:00:00', 3, 'AVAILABLE'),
(434, 3, '2026-12-23', '19:00:00', '19:15:00', 3, 'AVAILABLE'),
(435, 3, '2026-12-23', '19:15:00', '19:30:00', 3, 'AVAILABLE'),
(436, 3, '2026-12-23', '19:30:00', '19:45:00', 3, 'AVAILABLE'),
(437, 3, '2026-12-23', '19:45:00', '20:00:00', 3, 'AVAILABLE'),
(438, 3, '2026-12-23', '20:00:00', '20:15:00', 3, 'AVAILABLE'),
(439, 3, '2026-12-23', '20:15:00', '20:30:00', 3, 'AVAILABLE'),
(440, 3, '2026-12-23', '20:30:00', '20:45:00', 3, 'AVAILABLE'),
(441, 3, '2026-12-23', '20:45:00', '21:00:00', 3, 'AVAILABLE'),
(442, 3, '2026-12-23', '21:00:00', '21:15:00', 3, 'AVAILABLE'),
(443, 3, '2026-12-23', '21:15:00', '21:30:00', 3, 'AVAILABLE'),
(444, 3, '2026-12-23', '21:30:00', '21:45:00', 3, 'AVAILABLE'),
(445, 3, '2026-12-23', '21:45:00', '22:00:00', 3, 'AVAILABLE'),
(446, 3, '2026-12-23', '22:00:00', '22:15:00', 3, 'AVAILABLE'),
(447, 3, '2026-12-23', '22:15:00', '22:30:00', 3, 'AVAILABLE'),
(448, 3, '2026-12-23', '22:30:00', '22:45:00', 3, 'AVAILABLE'),
(449, 3, '2026-12-23', '22:45:00', '23:00:00', 3, 'AVAILABLE'),
(450, 3, '2026-12-23', '23:00:00', '23:15:00', 3, 'AVAILABLE'),
(451, 3, '2026-12-23', '23:15:00', '23:30:00', 3, 'AVAILABLE'),
(452, 3, '2026-12-23', '23:30:00', '23:45:00', 3, 'AVAILABLE'),
(453, 3, '2026-12-24', '11:00:00', '11:15:00', 3, 'AVAILABLE'),
(454, 3, '2026-12-24', '11:15:00', '11:30:00', 3, 'AVAILABLE'),
(455, 3, '2026-12-24', '11:30:00', '11:45:00', 3, 'AVAILABLE'),
(456, 3, '2026-12-24', '11:45:00', '12:00:00', 3, 'AVAILABLE'),
(457, 3, '2026-12-24', '12:00:00', '12:15:00', 3, 'AVAILABLE'),
(458, 3, '2026-12-24', '12:15:00', '12:30:00', 3, 'AVAILABLE'),
(459, 3, '2026-12-24', '12:30:00', '12:45:00', 3, 'AVAILABLE'),
(460, 3, '2026-12-24', '12:45:00', '13:00:00', 3, 'AVAILABLE'),
(461, 3, '2026-12-24', '13:00:00', '13:15:00', 3, 'AVAILABLE'),
(462, 3, '2026-12-24', '13:15:00', '13:30:00', 3, 'AVAILABLE'),
(463, 3, '2026-12-24', '13:30:00', '13:45:00', 3, 'AVAILABLE'),
(464, 3, '2026-12-24', '13:45:00', '14:00:00', 3, 'AVAILABLE'),
(465, 3, '2026-12-24', '14:00:00', '14:15:00', 3, 'AVAILABLE'),
(466, 3, '2026-12-24', '14:15:00', '14:30:00', 3, 'AVAILABLE'),
(467, 3, '2026-12-24', '14:30:00', '14:45:00', 3, 'AVAILABLE'),
(468, 3, '2026-12-24', '14:45:00', '15:00:00', 3, 'AVAILABLE'),
(469, 3, '2026-12-24', '15:00:00', '15:15:00', 3, 'AVAILABLE'),
(470, 3, '2026-12-24', '15:15:00', '15:30:00', 3, 'AVAILABLE'),
(471, 3, '2026-12-24', '15:30:00', '15:45:00', 3, 'AVAILABLE'),
(472, 3, '2026-12-24', '15:45:00', '16:00:00', 3, 'AVAILABLE'),
(473, 3, '2026-12-24', '16:00:00', '16:15:00', 3, 'AVAILABLE'),
(474, 3, '2026-12-24', '16:15:00', '16:30:00', 3, 'AVAILABLE'),
(475, 3, '2026-12-24', '16:30:00', '16:45:00', 3, 'AVAILABLE'),
(476, 3, '2026-12-24', '16:45:00', '17:00:00', 3, 'AVAILABLE'),
(477, 3, '2026-12-24', '17:00:00', '17:15:00', 3, 'AVAILABLE'),
(478, 3, '2026-12-24', '17:15:00', '17:30:00', 3, 'AVAILABLE'),
(479, 3, '2026-12-24', '17:30:00', '17:45:00', 3, 'AVAILABLE'),
(480, 3, '2026-12-24', '17:45:00', '18:00:00', 3, 'AVAILABLE'),
(481, 3, '2026-12-24', '18:00:00', '18:15:00', 3, 'AVAILABLE'),
(482, 3, '2026-12-24', '18:15:00', '18:30:00', 3, 'AVAILABLE'),
(483, 3, '2026-12-24', '18:30:00', '18:45:00', 3, 'AVAILABLE'),
(484, 3, '2026-12-24', '18:45:00', '19:00:00', 3, 'AVAILABLE'),
(485, 3, '2026-12-24', '19:00:00', '19:15:00', 3, 'AVAILABLE'),
(486, 3, '2026-12-24', '19:15:00', '19:30:00', 3, 'AVAILABLE'),
(487, 3, '2026-12-24', '19:30:00', '19:45:00', 3, 'AVAILABLE'),
(488, 3, '2026-12-24', '19:45:00', '20:00:00', 3, 'AVAILABLE'),
(489, 3, '2026-12-24', '20:00:00', '20:15:00', 3, 'AVAILABLE'),
(490, 3, '2026-12-24', '20:15:00', '20:30:00', 3, 'AVAILABLE'),
(491, 3, '2026-12-24', '20:30:00', '20:45:00', 3, 'AVAILABLE'),
(492, 3, '2026-12-24', '20:45:00', '21:00:00', 3, 'AVAILABLE'),
(493, 3, '2026-12-24', '21:00:00', '21:15:00', 3, 'AVAILABLE'),
(494, 3, '2026-12-24', '21:15:00', '21:30:00', 3, 'AVAILABLE'),
(495, 3, '2026-12-24', '21:30:00', '21:45:00', 3, 'AVAILABLE'),
(496, 3, '2026-12-24', '21:45:00', '22:00:00', 3, 'AVAILABLE'),
(497, 3, '2026-12-24', '22:00:00', '22:15:00', 3, 'AVAILABLE'),
(498, 3, '2026-12-24', '22:15:00', '22:30:00', 3, 'AVAILABLE'),
(499, 3, '2026-12-24', '22:30:00', '22:45:00', 3, 'AVAILABLE'),
(500, 3, '2026-12-24', '22:45:00', '23:00:00', 3, 'AVAILABLE'),
(501, 3, '2026-12-24', '23:00:00', '23:15:00', 3, 'AVAILABLE'),
(502, 3, '2026-12-24', '23:15:00', '23:30:00', 3, 'AVAILABLE'),
(503, 3, '2026-12-24', '23:30:00', '23:45:00', 3, 'AVAILABLE'),
(504, 3, '2026-12-25', '08:00:00', '08:15:00', 3, 'AVAILABLE'),
(505, 3, '2026-12-25', '08:15:00', '08:30:00', 3, 'AVAILABLE'),
(506, 3, '2026-12-25', '08:30:00', '08:45:00', 3, 'AVAILABLE'),
(507, 3, '2026-12-25', '08:45:00', '09:00:00', 3, 'AVAILABLE'),
(508, 3, '2026-12-25', '09:00:00', '09:15:00', 3, 'AVAILABLE'),
(509, 3, '2026-12-25', '09:15:00', '09:30:00', 3, 'AVAILABLE'),
(510, 3, '2026-12-25', '09:30:00', '09:45:00', 3, 'AVAILABLE'),
(511, 3, '2026-12-25', '09:45:00', '10:00:00', 3, 'AVAILABLE'),
(512, 3, '2026-12-25', '10:00:00', '10:15:00', 3, 'AVAILABLE'),
(513, 3, '2026-12-25', '10:15:00', '10:30:00', 3, 'AVAILABLE'),
(514, 3, '2026-12-25', '10:30:00', '10:45:00', 3, 'AVAILABLE'),
(515, 3, '2026-12-25', '10:45:00', '11:00:00', 3, 'AVAILABLE'),
(516, 3, '2026-12-25', '11:00:00', '11:15:00', 3, 'AVAILABLE'),
(517, 3, '2026-12-25', '11:15:00', '11:30:00', 3, 'AVAILABLE'),
(518, 3, '2026-12-25', '11:30:00', '11:45:00', 3, 'AVAILABLE'),
(519, 3, '2026-12-25', '11:45:00', '12:00:00', 3, 'AVAILABLE'),
(520, 3, '2026-12-25', '12:00:00', '12:15:00', 3, 'AVAILABLE'),
(521, 3, '2026-12-25', '12:15:00', '12:30:00', 3, 'AVAILABLE'),
(522, 3, '2026-12-25', '12:30:00', '12:45:00', 3, 'AVAILABLE'),
(523, 3, '2026-12-25', '12:45:00', '13:00:00', 3, 'AVAILABLE'),
(524, 3, '2026-12-25', '13:00:00', '13:15:00', 3, 'AVAILABLE'),
(525, 3, '2026-12-25', '13:15:00', '13:30:00', 3, 'AVAILABLE'),
(526, 3, '2026-12-25', '13:30:00', '13:45:00', 3, 'AVAILABLE'),
(527, 3, '2026-12-25', '13:45:00', '14:00:00', 3, 'AVAILABLE'),
(528, 3, '2026-12-25', '14:00:00', '14:15:00', 3, 'AVAILABLE'),
(529, 3, '2026-12-25', '14:15:00', '14:30:00', 3, 'AVAILABLE'),
(530, 3, '2026-12-25', '14:30:00', '14:45:00', 3, 'AVAILABLE'),
(531, 3, '2026-12-25', '14:45:00', '15:00:00', 3, 'AVAILABLE'),
(532, 3, '2026-12-25', '15:00:00', '15:15:00', 3, 'AVAILABLE'),
(533, 3, '2026-12-25', '15:15:00', '15:30:00', 3, 'AVAILABLE'),
(534, 3, '2026-12-25', '15:30:00', '15:45:00', 3, 'AVAILABLE'),
(535, 3, '2026-12-25', '15:45:00', '16:00:00', 3, 'AVAILABLE'),
(536, 3, '2026-12-25', '16:00:00', '16:15:00', 3, 'AVAILABLE'),
(537, 3, '2026-12-25', '16:15:00', '16:30:00', 3, 'AVAILABLE'),
(538, 3, '2026-12-25', '16:30:00', '16:45:00', 3, 'AVAILABLE'),
(539, 3, '2026-12-25', '16:45:00', '17:00:00', 3, 'AVAILABLE'),
(540, 3, '2026-12-25', '17:00:00', '17:15:00', 3, 'AVAILABLE'),
(541, 3, '2026-12-25', '17:15:00', '17:30:00', 3, 'AVAILABLE'),
(542, 3, '2026-12-25', '17:30:00', '17:45:00', 3, 'AVAILABLE'),
(543, 3, '2026-12-25', '17:45:00', '18:00:00', 3, 'AVAILABLE'),
(544, 3, '2026-12-25', '18:00:00', '18:15:00', 3, 'AVAILABLE'),
(545, 3, '2026-12-25', '18:15:00', '18:30:00', 3, 'AVAILABLE'),
(546, 3, '2026-12-25', '18:30:00', '18:45:00', 3, 'AVAILABLE'),
(547, 3, '2026-12-25', '18:45:00', '19:00:00', 3, 'AVAILABLE'),
(548, 3, '2026-12-25', '19:00:00', '19:15:00', 3, 'AVAILABLE'),
(549, 3, '2026-12-25', '19:15:00', '19:30:00', 3, 'AVAILABLE'),
(550, 3, '2026-12-25', '19:30:00', '19:45:00', 3, 'AVAILABLE'),
(551, 3, '2026-12-25', '19:45:00', '20:00:00', 3, 'AVAILABLE'),
(552, 3, '2026-12-25', '20:00:00', '20:15:00', 3, 'AVAILABLE'),
(553, 3, '2026-12-25', '20:15:00', '20:30:00', 3, 'AVAILABLE'),
(554, 3, '2026-12-25', '20:30:00', '20:45:00', 3, 'AVAILABLE'),
(555, 3, '2026-12-25', '20:45:00', '21:00:00', 3, 'AVAILABLE'),
(556, 3, '2026-12-25', '21:00:00', '21:15:00', 3, 'AVAILABLE'),
(557, 3, '2026-12-25', '21:15:00', '21:30:00', 3, 'AVAILABLE'),
(558, 3, '2026-12-25', '21:30:00', '21:45:00', 3, 'AVAILABLE'),
(559, 3, '2026-12-25', '21:45:00', '22:00:00', 3, 'AVAILABLE'),
(560, 3, '2026-12-25', '22:00:00', '22:15:00', 3, 'AVAILABLE'),
(561, 3, '2026-12-25', '22:15:00', '22:30:00', 3, 'AVAILABLE'),
(562, 3, '2026-12-25', '22:30:00', '22:45:00', 3, 'AVAILABLE'),
(563, 3, '2026-12-25', '22:45:00', '23:00:00', 3, 'AVAILABLE'),
(564, 3, '2026-12-25', '23:00:00', '23:15:00', 3, 'AVAILABLE'),
(565, 3, '2026-12-25', '23:15:00', '23:30:00', 3, 'AVAILABLE'),
(566, 3, '2026-12-25', '23:30:00', '23:45:00', 3, 'AVAILABLE'),
(567, 3, '2026-12-26', '10:00:00', '10:15:00', 3, 'AVAILABLE'),
(568, 3, '2026-12-26', '10:15:00', '10:30:00', 3, 'AVAILABLE'),
(569, 3, '2026-12-26', '10:30:00', '10:45:00', 3, 'AVAILABLE'),
(570, 3, '2026-12-26', '10:45:00', '11:00:00', 3, 'AVAILABLE'),
(571, 3, '2026-12-26', '11:00:00', '11:15:00', 3, 'AVAILABLE'),
(572, 3, '2026-12-26', '11:15:00', '11:30:00', 3, 'AVAILABLE'),
(573, 3, '2026-12-26', '11:30:00', '11:45:00', 3, 'AVAILABLE'),
(574, 3, '2026-12-26', '11:45:00', '12:00:00', 3, 'AVAILABLE'),
(575, 3, '2026-12-26', '12:00:00', '12:15:00', 3, 'AVAILABLE'),
(576, 3, '2026-12-26', '12:15:00', '12:30:00', 3, 'AVAILABLE'),
(577, 3, '2026-12-26', '12:30:00', '12:45:00', 3, 'AVAILABLE'),
(578, 3, '2026-12-26', '12:45:00', '13:00:00', 3, 'AVAILABLE'),
(579, 3, '2026-12-26', '13:00:00', '13:15:00', 3, 'AVAILABLE'),
(580, 3, '2026-12-26', '13:15:00', '13:30:00', 3, 'AVAILABLE'),
(581, 3, '2026-12-26', '13:30:00', '13:45:00', 3, 'AVAILABLE'),
(582, 3, '2026-12-26', '13:45:00', '14:00:00', 3, 'AVAILABLE'),
(583, 3, '2026-12-26', '14:00:00', '14:15:00', 3, 'AVAILABLE'),
(584, 3, '2026-12-26', '14:15:00', '14:30:00', 3, 'AVAILABLE'),
(585, 3, '2026-12-26', '14:30:00', '14:45:00', 3, 'AVAILABLE'),
(586, 3, '2026-12-26', '14:45:00', '15:00:00', 3, 'AVAILABLE'),
(587, 3, '2026-12-26', '15:00:00', '15:15:00', 3, 'AVAILABLE'),
(588, 3, '2026-12-26', '15:15:00', '15:30:00', 3, 'AVAILABLE'),
(589, 3, '2026-12-26', '15:30:00', '15:45:00', 3, 'AVAILABLE'),
(590, 3, '2026-12-26', '15:45:00', '16:00:00', 3, 'AVAILABLE'),
(591, 3, '2026-12-26', '16:00:00', '16:15:00', 3, 'AVAILABLE'),
(592, 3, '2026-12-26', '16:15:00', '16:30:00', 3, 'AVAILABLE'),
(593, 3, '2026-12-26', '16:30:00', '16:45:00', 3, 'AVAILABLE'),
(594, 3, '2026-12-26', '16:45:00', '17:00:00', 3, 'AVAILABLE'),
(595, 3, '2026-12-26', '17:00:00', '17:15:00', 3, 'AVAILABLE'),
(596, 3, '2026-12-26', '17:15:00', '17:30:00', 3, 'AVAILABLE'),
(597, 3, '2026-12-26', '17:30:00', '17:45:00', 3, 'AVAILABLE'),
(598, 3, '2026-12-26', '17:45:00', '18:00:00', 3, 'AVAILABLE'),
(599, 3, '2026-12-26', '18:00:00', '18:15:00', 3, 'AVAILABLE'),
(600, 3, '2026-12-26', '18:15:00', '18:30:00', 3, 'AVAILABLE'),
(601, 3, '2026-12-26', '18:30:00', '18:45:00', 3, 'AVAILABLE'),
(602, 3, '2026-12-26', '18:45:00', '19:00:00', 3, 'AVAILABLE'),
(603, 3, '2026-12-26', '19:00:00', '19:15:00', 3, 'AVAILABLE'),
(604, 3, '2026-12-26', '19:15:00', '19:30:00', 3, 'AVAILABLE'),
(605, 3, '2026-12-26', '19:30:00', '19:45:00', 3, 'AVAILABLE'),
(606, 3, '2026-12-26', '19:45:00', '20:00:00', 3, 'AVAILABLE'),
(607, 3, '2026-12-26', '20:00:00', '20:15:00', 3, 'AVAILABLE'),
(608, 3, '2026-12-26', '20:15:00', '20:30:00', 3, 'AVAILABLE'),
(609, 3, '2026-12-26', '20:30:00', '20:45:00', 3, 'AVAILABLE'),
(610, 3, '2026-12-26', '20:45:00', '21:00:00', 3, 'AVAILABLE'),
(611, 3, '2026-12-26', '21:00:00', '21:15:00', 3, 'AVAILABLE'),
(612, 3, '2026-12-26', '21:15:00', '21:30:00', 3, 'AVAILABLE'),
(613, 3, '2026-12-26', '21:30:00', '21:45:00', 3, 'AVAILABLE'),
(614, 3, '2026-12-26', '21:45:00', '22:00:00', 3, 'AVAILABLE'),
(615, 3, '2026-12-26', '22:00:00', '22:15:00', 3, 'AVAILABLE'),
(616, 3, '2026-12-26', '22:15:00', '22:30:00', 3, 'AVAILABLE'),
(617, 3, '2026-12-26', '22:30:00', '22:45:00', 3, 'AVAILABLE'),
(618, 3, '2026-12-26', '22:45:00', '23:00:00', 3, 'AVAILABLE'),
(619, 3, '2026-12-26', '23:00:00', '23:15:00', 3, 'AVAILABLE'),
(620, 3, '2026-12-26', '23:15:00', '23:30:00', 3, 'AVAILABLE'),
(621, 3, '2026-12-26', '23:30:00', '23:45:00', 3, 'AVAILABLE'),
(622, 6, '2026-12-20', '14:30:00', '15:00:00', 1, 'AVAILABLE'),
(623, 6, '2026-12-20', '15:00:00', '15:30:00', 1, 'AVAILABLE'),
(624, 6, '2026-12-20', '15:30:00', '16:00:00', 1, 'AVAILABLE'),
(625, 6, '2026-12-20', '16:00:00', '16:30:00', 1, 'AVAILABLE'),
(626, 6, '2026-12-20', '16:30:00', '17:00:00', 1, 'AVAILABLE'),
(627, 6, '2026-12-20', '17:00:00', '17:30:00', 1, 'AVAILABLE'),
(628, 6, '2026-12-20', '17:30:00', '18:00:00', 1, 'AVAILABLE'),
(629, 6, '2026-12-20', '18:00:00', '18:30:00', 1, 'FULL'),
(630, 6, '2026-12-20', '18:30:00', '19:00:00', 1, 'FULL'),
(631, 6, '2026-12-20', '19:00:00', '19:30:00', 1, 'FULL'),
(632, 6, '2026-12-20', '19:30:00', '20:00:00', 1, 'AVAILABLE'),
(633, 6, '2026-12-20', '20:00:00', '20:30:00', 1, 'AVAILABLE'),
(634, 6, '2026-12-20', '20:30:00', '21:00:00', 1, 'AVAILABLE'),
(635, 6, '2026-12-20', '21:00:00', '21:30:00', 1, 'AVAILABLE'),
(636, 6, '2026-12-20', '21:30:00', '22:00:00', 1, 'AVAILABLE'),
(637, 4, '2026-12-20', '22:30:00', '22:45:00', 5, 'AVAILABLE'),
(638, 4, '2026-12-20', '22:45:00', '23:00:00', 5, 'AVAILABLE'),
(639, 4, '2026-12-20', '23:00:00', '23:15:00', 5, 'AVAILABLE'),
(640, 4, '2026-12-20', '23:15:00', '23:30:00', 5, 'AVAILABLE'),
(641, 4, '2026-12-20', '23:30:00', '23:45:00', 5, 'AVAILABLE');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `appointment`
--
ALTER TABLE `appointment`
  ADD PRIMARY KEY (`appointment_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `slot_id` (`slot_id`),
  ADD KEY `idx_appointment_customer` (`customer_id`);

--
-- Indexes for table `appointment_history`
--
ALTER TABLE `appointment_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `appointment_id` (`appointment_id`);

--
-- Indexes for table `business`
--
ALTER TABLE `business`
  ADD PRIMARY KEY (`business_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `business_account`
--
ALTER TABLE `business_account`
  ADD PRIMARY KEY (`account_id`),
  ADD UNIQUE KEY `business_id` (`business_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `business_application`
--
ALTER TABLE `business_application`
  ADD PRIMARY KEY (`application_id`),
  ADD KEY `business_id` (`business_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `business_category`
--
ALTER TABLE `business_category`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `business_hours`
--
ALTER TABLE `business_hours`
  ADD PRIMARY KEY (`hours_id`),
  ADD UNIQUE KEY `business_id` (`business_id`,`day_of_week`);

--
-- Indexes for table `cancellation_policy`
--
ALTER TABLE `cancellation_policy`
  ADD PRIMARY KEY (`policy_id`),
  ADD KEY `business_id` (`business_id`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- Indexes for table `customer_report`
--
ALTER TABLE `customer_report`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `fk_report_customer` (`customer_id`),
  ADD KEY `fk_report_business` (`business_id`);

--
-- Indexes for table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_notification_customer` (`customer_id`,`is_read`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `transaction_reference` (`transaction_reference`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `business_id` (`business_id`),
  ADD KEY `gateway_id` (`gateway_id`),
  ADD KEY `appointment_id` (`appointment_id`),
  ADD KEY `entry_id` (`entry_id`);

--
-- Indexes for table `payment_dispute`
--
ALTER TABLE `payment_dispute`
  ADD PRIMARY KEY (`dispute_id`),
  ADD UNIQUE KEY `uq_payment_dispute_payment` (`payment_id`);

--
-- Indexes for table `payment_gateway`
--
ALTER TABLE `payment_gateway`
  ADD PRIMARY KEY (`gateway_id`),
  ADD UNIQUE KEY `gateway_name` (`gateway_name`);

--
-- Indexes for table `queue`
--
ALTER TABLE `queue`
  ADD PRIMARY KEY (`queue_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `idx_queue_business_date` (`business_id`,`queue_date`);

--
-- Indexes for table `queue_display`
--
ALTER TABLE `queue_display`
  ADD PRIMARY KEY (`display_id`),
  ADD KEY `business_id` (`business_id`);

--
-- Indexes for table `queue_entry`
--
ALTER TABLE `queue_entry`
  ADD PRIMARY KEY (`entry_id`),
  ADD UNIQUE KEY `queue_id` (`queue_id`,`serial_number`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `point_id` (`point_id`),
  ADD KEY `appointment_id` (`appointment_id`),
  ADD KEY `idx_queue_entry_queue_status` (`queue_id`,`entry_status`),
  ADD KEY `idx_queue_entry_slot_status` (`slot_id`,`entry_status`);

--
-- Indexes for table `refund`
--
ALTER TABLE `refund`
  ADD PRIMARY KEY (`refund_id`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indexes for table `service`
--
ALTER TABLE `service`
  ADD PRIMARY KEY (`service_id`),
  ADD KEY `business_id` (`business_id`);

--
-- Indexes for table `service_point`
--
ALTER TABLE `service_point`
  ADD PRIMARY KEY (`point_id`),
  ADD KEY `business_id` (`business_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `time_slot`
--
ALTER TABLE `time_slot`
  ADD PRIMARY KEY (`slot_id`),
  ADD UNIQUE KEY `service_id` (`service_id`,`slot_date`,`start_time`),
  ADD KEY `idx_slot_service_date` (`service_id`,`slot_date`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `appointment`
--
ALTER TABLE `appointment`
  MODIFY `appointment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `appointment_history`
--
ALTER TABLE `appointment_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `business`
--
ALTER TABLE `business`
  MODIFY `business_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `business_account`
--
ALTER TABLE `business_account`
  MODIFY `account_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `business_application`
--
ALTER TABLE `business_application`
  MODIFY `application_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `business_category`
--
ALTER TABLE `business_category`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `business_hours`
--
ALTER TABLE `business_hours`
  MODIFY `hours_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `cancellation_policy`
--
ALTER TABLE `cancellation_policy`
  MODIFY `policy_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `customer_report`
--
ALTER TABLE `customer_report`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notification`
--
ALTER TABLE `notification`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `payment_dispute`
--
ALTER TABLE `payment_dispute`
  MODIFY `dispute_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `payment_gateway`
--
ALTER TABLE `payment_gateway`
  MODIFY `gateway_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `queue`
--
ALTER TABLE `queue`
  MODIFY `queue_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `queue_display`
--
ALTER TABLE `queue_display`
  MODIFY `display_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `queue_entry`
--
ALTER TABLE `queue_entry`
  MODIFY `entry_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `refund`
--
ALTER TABLE `refund`
  MODIFY `refund_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `service`
--
ALTER TABLE `service`
  MODIFY `service_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `service_point`
--
ALTER TABLE `service_point`
  MODIFY `point_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `time_slot`
--
ALTER TABLE `time_slot`
  MODIFY `slot_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=642;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointment`
--
ALTER TABLE `appointment`
  ADD CONSTRAINT `appointment_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`),
  ADD CONSTRAINT `appointment_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`),
  ADD CONSTRAINT `appointment_ibfk_3` FOREIGN KEY (`slot_id`) REFERENCES `time_slot` (`slot_id`);

--
-- Constraints for table `appointment_history`
--
ALTER TABLE `appointment_history`
  ADD CONSTRAINT `appointment_history_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`appointment_id`) ON DELETE CASCADE;

--
-- Constraints for table `business`
--
ALTER TABLE `business`
  ADD CONSTRAINT `business_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `business_category` (`category_id`);

--
-- Constraints for table `business_account`
--
ALTER TABLE `business_account`
  ADD CONSTRAINT `business_account_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `business` (`business_id`) ON DELETE CASCADE;

--
-- Constraints for table `business_application`
--
ALTER TABLE `business_application`
  ADD CONSTRAINT `business_application_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `business` (`business_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `business_application_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`);

--
-- Constraints for table `business_hours`
--
ALTER TABLE `business_hours`
  ADD CONSTRAINT `business_hours_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `business` (`business_id`) ON DELETE CASCADE;

--
-- Constraints for table `cancellation_policy`
--
ALTER TABLE `cancellation_policy`
  ADD CONSTRAINT `cancellation_policy_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `business` (`business_id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_report`
--
ALTER TABLE `customer_report`
  ADD CONSTRAINT `fk_report_business` FOREIGN KEY (`business_id`) REFERENCES `business` (`business_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_report_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notification`
--
ALTER TABLE `notification`
  ADD CONSTRAINT `notification_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`),
  ADD CONSTRAINT `payment_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `business` (`business_id`),
  ADD CONSTRAINT `payment_ibfk_3` FOREIGN KEY (`gateway_id`) REFERENCES `payment_gateway` (`gateway_id`),
  ADD CONSTRAINT `payment_ibfk_4` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`appointment_id`),
  ADD CONSTRAINT `payment_ibfk_5` FOREIGN KEY (`entry_id`) REFERENCES `queue_entry` (`entry_id`);

--
-- Constraints for table `payment_dispute`
--
ALTER TABLE `payment_dispute`
  ADD CONSTRAINT `payment_dispute_payment_fk` FOREIGN KEY (`payment_id`) REFERENCES `payment` (`payment_id`) ON DELETE CASCADE;

--
-- Constraints for table `queue`
--
ALTER TABLE `queue`
  ADD CONSTRAINT `queue_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `business` (`business_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `queue_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE SET NULL;

--
-- Constraints for table `queue_display`
--
ALTER TABLE `queue_display`
  ADD CONSTRAINT `queue_display_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `business` (`business_id`) ON DELETE CASCADE;

--
-- Constraints for table `queue_entry`
--
ALTER TABLE `queue_entry`
  ADD CONSTRAINT `fk_queue_entry_time_slot` FOREIGN KEY (`slot_id`) REFERENCES `time_slot` (`slot_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `queue_entry_ibfk_1` FOREIGN KEY (`queue_id`) REFERENCES `queue` (`queue_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `queue_entry_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`),
  ADD CONSTRAINT `queue_entry_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`),
  ADD CONSTRAINT `queue_entry_ibfk_4` FOREIGN KEY (`point_id`) REFERENCES `service_point` (`point_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `queue_entry_ibfk_5` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`appointment_id`) ON DELETE SET NULL;

--
-- Constraints for table `refund`
--
ALTER TABLE `refund`
  ADD CONSTRAINT `refund_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payment` (`payment_id`);

--
-- Constraints for table `service`
--
ALTER TABLE `service`
  ADD CONSTRAINT `service_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `business` (`business_id`) ON DELETE CASCADE;

--
-- Constraints for table `service_point`
--
ALTER TABLE `service_point`
  ADD CONSTRAINT `service_point_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `business` (`business_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_point_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE SET NULL;

--
-- Constraints for table `time_slot`
--
ALTER TABLE `time_slot`
  ADD CONSTRAINT `time_slot_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
