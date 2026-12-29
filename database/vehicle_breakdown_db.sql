-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 08, 2025 at 07:08 PM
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
-- Database: `vehicle_breakdown_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `emergency_contacts`
--

CREATE TABLE `emergency_contacts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `relationship` varchar(50) DEFAULT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `emergency_contacts`
--

INSERT INTO `emergency_contacts` (`id`, `user_id`, `name`, `phone`, `relationship`, `is_primary`, `created_at`) VALUES
(1, 4, 'Alice Doe', '9876543210', 'Wife', 1, '2025-09-20 14:33:57'),
(2, 5, 'Robert Smith', '9876543211', 'Husband', 1, '2025-09-20 14:33:57'),
(3, 6, 'Daniel Brown', '9876543212', 'Brother', 1, '2025-09-20 14:33:57'),
(4, 7, 'Sophia Davis', '9876543213', 'Mother', 1, '2025-09-20 14:33:57'),
(5, 8, 'James Wilson', '9876543214', 'Father', 1, '2025-09-20 14:33:57'),
(6, 9, 'Emma Moore', '9876543215', 'Sister', 1, '2025-09-20 14:33:57'),
(7, 10, 'William Taylor', '9876543216', 'Friend', 1, '2025-09-20 14:33:57'),
(8, 11, 'Olivia Anderson', '9876543217', 'Sister', 1, '2025-09-20 14:33:57'),
(9, 12, 'Mason Thomas', '9876543218', 'Friend', 1, '2025-09-20 14:33:57'),
(10, 13, 'Isabella Jackson', '9876543219', 'Mother', 1, '2025-09-20 14:33:57');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `mechanic_id` int(11) DEFAULT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mechanics`
--

CREATE TABLE `mechanics` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `specialization` varchar(255) DEFAULT NULL,
  `experience` int(3) DEFAULT 0,
  `hourly_rate` decimal(10,2) DEFAULT 0.00,
  `availability` tinyint(1) DEFAULT 1,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `mechanics`
--

INSERT INTO `mechanics` (`id`, `user_id`, `specialization`, `experience`, `hourly_rate`, `availability`, `address`, `city`, `state`, `zip_code`, `bio`, `created_at`, `updated_at`) VALUES
(1, 14, '', 0, 0.00, 1, 'No. 12, Mount Road, Chennai', '', '', '', '', '2025-09-26 16:17:21', '2025-09-26 16:17:21'),
(2, 20, '', 0, 0.00, 1, '21, Pattom, Thiruvananthapuram', '', '', '', '', '2025-09-26 16:19:51', '2025-09-26 16:19:51');

-- --------------------------------------------------------

--
-- Table structure for table `mechanic_availability`
--

CREATE TABLE `mechanic_availability` (
  `id` int(11) NOT NULL,
  `mechanic_id` int(11) DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `mechanic_availability`
--

INSERT INTO `mechanic_availability` (`id`, `mechanic_id`, `is_available`, `last_updated`) VALUES
(1, 14, 1, '2025-09-20 15:11:16'),
(2, 15, 1, '2025-09-20 15:03:12'),
(3, 16, 1, '2025-09-20 14:33:39'),
(4, 17, 1, '2025-09-20 14:33:39'),
(5, 18, 1, '2025-09-20 14:33:39'),
(6, 19, 1, '2025-09-20 14:33:39'),
(7, 20, 1, '2025-09-20 14:33:39'),
(8, 21, 1, '2025-09-20 14:33:39'),
(9, 22, 1, '2025-09-20 14:33:39'),
(10, 23, 1, '2025-09-20 14:33:39');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `status` enum('pending','completed','failed','refunded') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `invoice_pdf_path` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `request_id`, `amount`, `payment_method`, `transaction_id`, `status`, `created_at`, `invoice_pdf_path`) VALUES
(9, 38, 50000.00, 'cash', NULL, 'completed', '2025-10-08 17:03:09', '../uploads/bills/bill_38_1759942989.pdf');

-- --------------------------------------------------------

--
-- Stand-in structure for view `service_history`
-- (See below for the actual view)
--
CREATE TABLE `service_history` (
`id` int(11)
,`user_id` int(11)
,`user_first_name` varchar(50)
,`user_last_name` varchar(50)
,`mechanic_id` int(11)
,`mechanic_first_name` varchar(50)
,`mechanic_last_name` varchar(50)
,`vehicle_id` int(11)
,`vehicle_make` varchar(50)
,`vehicle_model` varchar(50)
,`license_plate` varchar(20)
,`latitude` decimal(10,8)
,`longitude` decimal(11,8)
,`description` text
,`status` enum('pending','assigned','in_process','payment','completed','cancelled')
,`amount` decimal(10,2)
,`payment_status` enum('pending','paid','failed')
,`created_at` timestamp
,`accepted_at` timestamp
,`completed_at` timestamp
,`rating` int(11)
,`feedback_comment` text
);

-- --------------------------------------------------------

--
-- Table structure for table `service_pricing`
--

CREATE TABLE `service_pricing` (
  `id` int(11) NOT NULL,
  `service_type` varchar(100) DEFAULT NULL,
  `base_price` decimal(10,2) DEFAULT NULL,
  `per_km_price` decimal(10,2) DEFAULT NULL,
  `min_price` decimal(10,2) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_pricing`
--

INSERT INTO `service_pricing` (`id`, `service_type`, `base_price`, `per_km_price`, `min_price`, `is_active`, `created_at`) VALUES
(1, 'Towing', 50.00, 2.50, 75.00, 1, '2025-09-16 15:14:57'),
(2, 'Jump Start', 25.00, 1.50, 35.00, 1, '2025-09-16 15:14:57'),
(3, 'Tire Change', 30.00, 1.00, 40.00, 1, '2025-09-16 15:14:57'),
(4, 'Fuel Delivery', 20.00, 1.00, 30.00, 1, '2025-09-16 15:14:57'),
(5, 'Lockout Service', 40.00, 1.50, 50.00, 1, '2025-09-16 15:14:57'),
(6, 'Battery Service', 50.00, 0.00, 50.00, 1, '2025-09-18 15:44:43'),
(7, 'Tire Service', 75.00, 0.00, 75.00, 1, '2025-09-18 15:44:43'),
(8, 'Engine Service', 150.00, 0.00, 150.00, 1, '2025-09-18 15:44:43'),
(9, 'Towing Service', 100.00, 2.50, 75.00, 1, '2025-09-18 15:44:43'),
(10, 'General Service', 60.00, 0.00, 60.00, 1, '2025-09-18 15:44:43');

-- --------------------------------------------------------

--
-- Table structure for table `service_requests`
--

CREATE TABLE `service_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `vehicle_info` varchar(255) DEFAULT NULL,
  `vehicle_number` varchar(20) DEFAULT NULL,
  `mechanic_id` int(11) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','assigned','in_process','payment','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `accepted_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_status` enum('pending','paid','failed') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_requests`
--

INSERT INTO `service_requests` (`id`, `user_id`, `vehicle_id`, `vehicle_info`, `vehicle_number`, `mechanic_id`, `latitude`, `longitude`, `description`, `status`, `created_at`, `accepted_at`, `completed_at`, `amount`, `payment_status`) VALUES
(36, 4, NULL, 'Toyota 2022', 'TN75 AD1234', 14, NULL, NULL, 'ha ha', 'completed', '2025-10-08 16:42:56', NULL, NULL, NULL, 'paid'),
(37, 4, NULL, 'Toyota 2022', 'TN75 AD1234', 14, NULL, NULL, 'h h ah ah', 'completed', '2025-10-08 16:50:25', NULL, NULL, NULL, ''),
(38, 4, NULL, 'Toyota 2022', 'TN75 AD1234', 21, NULL, NULL, 'ha ha', 'completed', '2025-10-08 17:01:29', NULL, '2025-10-08 17:03:09', 50000.00, '');

-- --------------------------------------------------------

--
-- Table structure for table `service_updates`
--

CREATE TABLE `service_updates` (
  `id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `mechanic_id` int(11) DEFAULT NULL,
  `status` enum('assigned','in_process','payment','completed') DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `user_type` enum('admin','user','mechanic') DEFAULT 'user',
  `status` enum('active','suspended','pending') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `specialization` varchar(255) DEFAULT NULL,
  `experience` int(3) DEFAULT 0,
  `hourly_rate` decimal(10,2) DEFAULT 0.00,
  `availability` tinyint(1) DEFAULT 1,
  `bio` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `first_name`, `last_name`, `phone`, `address`, `user_type`, `status`, `created_at`, `updated_at`, `specialization`, `experience`, `hourly_rate`, `availability`, `bio`, `city`, `state`, `zip_code`) VALUES
(1, 'user1', 'e10adc3949ba59abbe56e057f20f883e', 'user1@example.com', 'User', 'One', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-26 15:50:49', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(2, 'user2', 'e10adc3949ba59abbe56e057f20f883e', 'user2@example.com', 'User', 'Two', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-18 15:31:20', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(3, 'admin', 'e10adc3949ba59abbe56e057f20f883e', 'admin@example.com', 'Admin', 'User', NULL, NULL, 'admin', 'active', '2025-09-18 15:31:20', '2025-09-26 15:50:49', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(4, 'johndoe1', 'e10adc3949ba59abbe56e057f20f883e', 'john.doe1@example.com', 'John', 'Doe', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-18 15:31:20', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(5, 'janesmith2', 'e10adc3949ba59abbe56e057f20f883e', 'jane.smith2@example.com', 'Jane', 'Smith', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-18 15:31:20', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(6, 'michaelbrown3', 'e10adc3949ba59abbe56e057f20f883e', 'michael.b3@example.com', 'Michael', 'Brown', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-18 15:31:20', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(7, 'emilydavis4', 'e10adc3949ba59abbe56e057f20f883e', 'emily.d4@example.com', 'Emily', 'Davis', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-18 15:31:20', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(8, 'davidwilson5', 'e10adc3949ba59abbe56e057f20f883e', 'david.w5@example.com', 'David', 'Wilson', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-18 15:31:20', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(9, 'sarahmoore6', 'e10adc3949ba59abbe56e057f20f883e', 'sarah.m6@example.com', 'Sarah', 'Moore', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-18 15:31:20', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(10, 'christaylor7', 'e10adc3949ba59abbe56e057f20f883e', 'chris.t7@example.com', 'Chris', 'Taylor', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-18 15:31:20', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(11, 'amandaand8', 'e10adc3949ba59abbe56e057f20f883e', 'amanda.a8@example.com', 'Amanda', 'Anderson', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-18 15:31:20', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(12, 'joshuathomas9', 'e10adc3949ba59abbe56e057f20f883e', 'joshua.t9@example.com', 'Joshua', 'Thomas', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-18 15:31:20', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(13, 'oliviajack10', 'e10adc3949ba59abbe56e057f20f883e', 'olivia.j10@example.com', 'Olivia', 'Jackson', NULL, NULL, 'user', 'active', '2025-09-18 15:31:20', '2025-09-18 15:31:20', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(14, 'tomharris1', 'e10adc3949ba59abbe56e057f20f883e', 'tom.h1@mech.com', 'Tom', 'Harris', '9876543210', 'No. 12, Mount Road, Chennai', 'mechanic', 'active', '2025-09-18 15:31:20', '2025-09-26 16:06:53', 'Engine Repair', 7, 500.00, 1, 'Experienced engine specialist with over 7 years in repairing petrol and diesel engines.', 'Chennai', 'Tamil Nadu', '600002'),
(15, 'lisaroberts2', 'e10adc3949ba59abbe56e057f20f883e', 'lisa.r2@mech.com', 'Lisa', 'Roberts', '9876543211', '45, Gandhipuram, Coimbatore', 'mechanic', 'active', '2025-09-18 15:31:20', '2025-09-26 16:06:53', 'Electrical Systems', 5, 450.00, 1, 'Auto electrician skilled in diagnosing and fixing complex wiring and ECU problems.', 'Coimbatore', 'Tamil Nadu', '641012'),
(16, 'marklewis3', 'e10adc3949ba59abbe56e057f20f883e', 'mark.l3@mech.com', 'Mark', 'Lewis', '9876543212', '22, Anna Nagar, Madurai', 'mechanic', 'active', '2025-09-18 15:31:20', '2025-09-26 16:06:53', 'Brake & Suspension', 6, 400.00, 1, 'Brake and suspension expert ensuring safety and stability on road.', 'Madurai', 'Tamil Nadu', '625020'),
(17, 'karenwalker4', 'e10adc3949ba59abbe56e057f20f883e', 'karen.w4@mech.com', 'Karen', 'Walker', '9876543213', '76, Cantonment, Tiruchirappalli', 'mechanic', 'active', '2025-09-18 15:31:20', '2025-09-26 16:06:53', 'Transmission & Gearbox', 8, 600.00, 1, 'Transmission specialist with deep knowledge in gearbox overhauls and clutch systems.', 'Tiruchirappalli', 'Tamil Nadu', '620001'),
(18, 'stevenhall5', 'e10adc3949ba59abbe56e057f20f883e', 'steven.h5@mech.com', 'Steven', 'Hall', '9876543214', '9, Fairlands, Salem', 'mechanic', 'active', '2025-09-18 15:31:20', '2025-09-26 16:06:53', 'AC & Cooling Systems', 4, 350.00, 1, 'Specialized in car AC systems and radiator cooling maintenance.', 'Salem', 'Tamil Nadu', '636016'),
(19, 'nancyyoung6', 'e10adc3949ba59abbe56e057f20f883e', 'nancy.y6@mech.com', 'Nancy', 'Young', '9876543215', '55, Edappally, Kochi', 'mechanic', 'active', '2025-09-18 15:31:20', '2025-09-26 16:06:53', 'Diesel Engines', 10, 700.00, 1, 'Expert in heavy vehicle diesel engines and commercial truck maintenance.', 'Kochi', 'Kerala', '682024'),
(20, 'paulking7', 'e10adc3949ba59abbe56e057f20f883e', 'paul.k7@mech.com', 'Paul', 'King', '9876543216', '21, Pattom, Thiruvananthapuram', 'mechanic', 'active', '2025-09-18 15:31:20', '2025-09-26 16:06:53', 'Tire & Wheel Alignment', 5, 300.00, 1, 'Specialist in wheel alignment, balancing, and tire replacement.', 'Thiruvananthapuram', 'Kerala', '695004'),
(21, 'laurawright8', 'e10adc3949ba59abbe56e057f20f883e', 'laura.w8@mech.com', 'Laura', 'Wright', '9876543217', '14, Chinnakada, Kollam', 'mechanic', 'active', '2025-09-18 15:31:20', '2025-09-26 16:06:53', 'Battery & Electrical', 3, 250.00, 1, 'Focused on battery replacement, charging systems, and hybrid vehicle electronics.', 'Kollam', 'Kerala', '691001'),
(22, 'kevinlopez9', 'e10adc3949ba59abbe56e057f20f883e', 'kevin.l9@mech.com', 'Kevin', 'Lopez', '9876543218', '18, MG Road, Thrissur', 'mechanic', 'active', '2025-09-18 15:31:20', '2025-09-26 16:06:53', 'General Service', 6, 350.00, 1, 'Provides general servicing, periodic maintenance, and minor repairs.', 'Thrissur', 'Kerala', '680001'),
(23, 'rachelhill10', 'e10adc3949ba59abbe56e057f20f883e', 'rachel.h10@mech.com', 'Rachel', 'Hill', '9876543219', '33, Mavoor Road, Kozhikode', 'mechanic', 'active', '2025-09-18 15:31:20', '2025-09-26 16:06:53', 'Body & Paint', 9, 550.00, 1, 'Body repair and painting specialist, restoring cars to factory finish.', 'Kozhikode', 'Kerala', '673004'),
(24, 'janefar', 'e10adc3949ba59abbe56e057f20f883e', 'BLESSON99004@GMAIL.COM', 'janefer', '', '09944700340', '5-8-212/23-3 PERUMKUDI, FATHIMAPURAM, KOLLEMCODE', 'user', 'active', '2025-09-23 14:10:02', '2025-09-23 14:35:00', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL),
(25, 'rose', '$2y$10$hHPSawIsTy6Bxxi.cQToNOe7vVXOGknNoK.xdhEHRPU.u6TiBRFo.', 'rose@gmail.com', 'rose', 'r', '1234567789', '5-8-212/23-3 PERUMKUDI, FATHIMAPURAM, KOLLEMCODE', 'user', 'active', '2025-09-23 16:07:08', '2025-09-23 16:11:26', NULL, 0, 0.00, 1, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `make` varchar(50) DEFAULT NULL,
  `model` varchar(50) DEFAULT NULL,
  `year` year(4) DEFAULT NULL,
  `license_plate` varchar(20) DEFAULT NULL,
  `vin` varchar(50) DEFAULT NULL,
  `color` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`id`, `user_id`, `make`, `model`, `year`, `license_plate`, `vin`, `color`) VALUES
(1, 4, 'Toyota', 'Corolla', '2018', 'KL01AB1234', 'VIN1234567890AAA', 'White'),
(2, 5, 'Honda', 'Civic', '2020', 'KL02CD5678', 'VIN1234567890BBB', 'Black'),
(3, 6, 'Hyundai', 'i20', '2019', 'KL03EF9012', 'VIN1234567890CCC', 'Blue'),
(4, 7, 'Ford', 'EcoSport', '2021', 'KL04GH3456', 'VIN1234567890DDD', 'Red'),
(5, 8, 'Maruti', 'Swift', '2017', 'KL05IJ7890', 'VIN1234567890EEE', 'Silver'),
(6, 9, 'Mahindra', 'Scorpio', '2016', 'KL06KL1234', 'VIN1234567890FFF', 'Black'),
(7, 10, 'Tata', 'Nexon', '2022', 'KL07MN5678', 'VIN1234567890GGG', 'Grey'),
(8, 11, 'Kia', 'Seltos', '2021', 'KL08OP9012', 'VIN1234567890HHH', 'Blue'),
(9, 12, 'Renault', 'Duster', '2015', 'KL09QR3456', 'VIN1234567890III', 'Brown'),
(10, 13, 'Volkswagen', 'Polo', '2018', 'KL10ST7890', 'VIN1234567890JJJ', 'White');

-- --------------------------------------------------------

--
-- Structure for view `service_history`
--
DROP TABLE IF EXISTS `service_history`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `service_history`  AS SELECT `sr`.`id` AS `id`, `sr`.`user_id` AS `user_id`, `u`.`first_name` AS `user_first_name`, `u`.`last_name` AS `user_last_name`, `sr`.`mechanic_id` AS `mechanic_id`, `m`.`first_name` AS `mechanic_first_name`, `m`.`last_name` AS `mechanic_last_name`, `sr`.`vehicle_id` AS `vehicle_id`, `v`.`make` AS `vehicle_make`, `v`.`model` AS `vehicle_model`, `v`.`license_plate` AS `license_plate`, `sr`.`latitude` AS `latitude`, `sr`.`longitude` AS `longitude`, `sr`.`description` AS `description`, `sr`.`status` AS `status`, `sr`.`amount` AS `amount`, `sr`.`payment_status` AS `payment_status`, `sr`.`created_at` AS `created_at`, `sr`.`accepted_at` AS `accepted_at`, `sr`.`completed_at` AS `completed_at`, `f`.`rating` AS `rating`, `f`.`comment` AS `feedback_comment` FROM ((((`service_requests` `sr` left join `users` `u` on(`sr`.`user_id` = `u`.`id`)) left join `users` `m` on(`sr`.`mechanic_id` = `m`.`id`)) left join `vehicles` `v` on(`sr`.`vehicle_id` = `v`.`id`)) left join `feedback` `f` on(`sr`.`id` = `f`.`request_id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `emergency_contacts`
--
ALTER TABLE `emergency_contacts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `mechanic_id` (`mechanic_id`);

--
-- Indexes for table `mechanics`
--
ALTER TABLE `mechanics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `user_id_2` (`user_id`);

--
-- Indexes for table `mechanic_availability`
--
ALTER TABLE `mechanic_availability`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mechanic_id` (`mechanic_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`);

--
-- Indexes for table `service_pricing`
--
ALTER TABLE `service_pricing`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `service_requests`
--
ALTER TABLE `service_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `vehicle_id` (`vehicle_id`),
  ADD KEY `mechanic_id` (`mechanic_id`);

--
-- Indexes for table `service_updates`
--
ALTER TABLE `service_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `mechanic_id` (`mechanic_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `emergency_contacts`
--
ALTER TABLE `emergency_contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `mechanics`
--
ALTER TABLE `mechanics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `mechanic_availability`
--
ALTER TABLE `mechanic_availability`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `service_pricing`
--
ALTER TABLE `service_pricing`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `service_requests`
--
ALTER TABLE `service_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `service_updates`
--
ALTER TABLE `service_updates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `emergency_contacts`
--
ALTER TABLE `emergency_contacts`
  ADD CONSTRAINT `emergency_contacts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedback_ibfk_3` FOREIGN KEY (`mechanic_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mechanics`
--
ALTER TABLE `mechanics`
  ADD CONSTRAINT `mechanics_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mechanic_availability`
--
ALTER TABLE `mechanic_availability`
  ADD CONSTRAINT `mechanic_availability_ibfk_1` FOREIGN KEY (`mechanic_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_requests`
--
ALTER TABLE `service_requests`
  ADD CONSTRAINT `service_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_requests_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_requests_ibfk_3` FOREIGN KEY (`mechanic_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `service_updates`
--
ALTER TABLE `service_updates`
  ADD CONSTRAINT `service_updates_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_updates_ibfk_2` FOREIGN KEY (`mechanic_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD CONSTRAINT `vehicles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
