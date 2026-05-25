-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 09, 2025 at 01:30 PM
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
-- Database: `avdb`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `admin_id` varchar(50) NOT NULL,
  `admin_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `patent_no` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `contact_no` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `admin_id`, `admin_name`, `email`, `patent_no`, `address`, `contact_no`, `password`, `created_at`) VALUES
(3, 'AK2V01', 'ANIL ACHAR', 'ga568798@gmail.com', 'PAT001', 'Banglore 91', '9998887770', '$2y$10$L0qszj14SQ1znyVz.zh78uHddvVCcFxFyDlVMoNSPwccmuCFWtl4a', '2025-10-09 07:18:04'),
(4, 'AK2V02', 'KAVYA', 'kavya01@gmail.com', 'PAT002', 'Bangalore 91', '9998887770', '$2y$10$hV1e.uW0wya6eWc8uSy84eY/NctlZI5y7jYb7/yVG8g1sOHrG7czW', '2025-10-09 07:19:26'),
(5, 'AK2V03', 'VIGNESH', 'vignesh01@gmail.com', 'PAT003', 'Bangalore 91', '9998887770', '$2y$10$HohZO279Mwm5wV7ZVPBlSeBStlkpzuSe5fUgZhN2rBI2E8A1WJVBO', '2025-10-09 07:20:27');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `payment_id` varchar(20) NOT NULL,
  `booking_id` varchar(20) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_mode` enum('international_wire','letter_of_credit','bank_transfer') NOT NULL,
  `payment_status` enum('pending','completed','failed') DEFAULT 'pending',
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `payment_id`, `booking_id`, `user_id`, `amount`, `payment_mode`, `payment_status`, `transaction_date`) VALUES
(34, 'PAY202510097302', 'BK202510094584', 'GAGANA', 3669800.00, 'international_wire', 'completed', '2025-10-09 08:40:46'),
(35, 'PAY202510096457', 'BK202510091705', 'GAGANA', 3575400.00, 'letter_of_credit', 'completed', '2025-10-09 11:28:14');

-- --------------------------------------------------------

--
-- Table structure for table `ports`
--

CREATE TABLE `ports` (
  `id` int(11) NOT NULL,
  `port_code` varchar(10) NOT NULL,
  `port_name` varchar(100) NOT NULL,
  `country` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ports`
--

INSERT INTO `ports` (`id`, `port_code`, `port_name`, `country`, `created_at`) VALUES
(5, 'KAR', 'KARNATAKA', 'INDIA', '2025-10-09 07:24:20'),
(6, 'TNC', 'CHENNAI', 'INDIA', '2025-10-09 07:24:45'),
(7, 'MUM', 'MUMBAI', 'INDIA', '2025-10-09 07:26:22'),
(8, 'DUB', 'DUBAI', 'UAE', '2025-10-09 07:27:06'),
(9, 'AFR', 'MOROCCO', 'AFRICA', '2025-10-09 07:28:01'),
(10, 'CIN', 'SHANGAI', 'CHINA', '2025-10-09 07:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `routes`
--

CREATE TABLE `routes` (
  `id` int(11) NOT NULL,
  `from_port` varchar(10) NOT NULL,
  `to_port` varchar(10) NOT NULL,
  `ship_id` varchar(20) NOT NULL,
  `base_price` decimal(12,2) NOT NULL,
  `duration_days` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `routes`
--

INSERT INTO `routes` (`id`, `from_port`, `to_port`, `ship_id`, `base_price`, `duration_days`, `status`, `created_at`) VALUES
(10, 'KAR', 'DUB', 'AKKV0001', 1000000.00, 50, 'active', '2025-10-09 07:32:30'),
(11, 'KAR', 'CIN', 'AKKV0002', 3000000.00, 90, 'active', '2025-10-09 07:34:02'),
(12, 'KAR', 'AFR', 'AKKV0003', 5000000.00, 120, 'active', '2025-10-09 07:35:01'),
(13, 'KAR', 'MUM', 'AKKV0004', 500000.00, 4, 'active', '2025-10-09 08:48:10');

-- --------------------------------------------------------

--
-- Table structure for table `schedule`
--

CREATE TABLE `schedule` (
  `id` int(11) NOT NULL,
  `booking_id` varchar(20) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `ship_id` varchar(20) NOT NULL,
  `from_port` varchar(10) NOT NULL,
  `to_port` varchar(10) NOT NULL,
  `departure_date` date NOT NULL,
  `arrival_date` date NOT NULL,
  `container_type` enum('standard','refrigerated','hazardous','oversized') NOT NULL,
  `container_count` int(11) NOT NULL,
  `safety_level` enum('basic','premium','maximum') NOT NULL,
  `goods_type` varchar(100) NOT NULL,
  `security_level` enum('standard','enhanced','maximum') NOT NULL,
  `Container_list_Doc` varchar(255) DEFAULT NULL,
  `customs_approval_doc` varchar(255) DEFAULT NULL,
  `base_amount` decimal(12,2) NOT NULL,
  `safety_charge` decimal(12,2) NOT NULL,
  `security_charge` decimal(12,2) NOT NULL,
  `gst_amount` decimal(12,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `status` enum('pending','confirmed','cancelled','completed') DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schedule`
--

INSERT INTO `schedule` (`id`, `booking_id`, `user_id`, `ship_id`, `from_port`, `to_port`, `departure_date`, `arrival_date`, `container_type`, `container_count`, `safety_level`, `goods_type`, `security_level`, `Container_list_Doc`, `customs_approval_doc`, `base_amount`, `safety_charge`, `security_charge`, `gst_amount`, `total_amount`, `status`, `rejection_reason`, `created_at`) VALUES
(25, 'BK202510094584', 'GAGANA', 'AKKV0002', 'KAR', 'CIN', '2025-10-20', '2026-01-18', 'refrigerated', 20, 'premium', 'medicals', 'maximum', NULL, 'uploads/customs_1759999209_CERTIFIED.pdf', 3000000.00, 30000.00, 80000.00, 559800.00, 3669800.00, 'confirmed', NULL, '2025-10-09 08:40:09'),
(26, 'BK202510097047', 'GAGANA', 'AKKV0001', 'KAR', 'DUB', '2025-10-10', '2025-11-29', 'refrigerated', 20, 'basic', 'medicals', 'standard', NULL, 'uploads/customs_1760004049_company.jpg', 1000000.00, 10000.00, 16000.00, 184680.00, 1210680.00, 'pending', NULL, '2025-10-09 10:00:49'),
(27, 'BK202510097232', 'GAGANA', 'AKKV0004', 'KAR', 'MUM', '2025-10-09', '2025-10-13', 'refrigerated', 30, 'premium', 'medicals', 'standard', NULL, 'uploads/customs_1760005849_company.jpg', 500000.00, 45000.00, 24000.00, 102420.00, 671420.00, 'pending', NULL, '2025-10-09 10:30:49'),
(28, 'BK202510093777', 'GAGANA', 'AKKV0001', 'KAR', 'DUB', '2025-10-10', '2025-11-29', 'refrigerated', 20, 'maximum', 'medicals', 'enhanced', NULL, 'uploads/customs_1760007986_CERTIFIED.pdf', 1000000.00, 60000.00, 40000.00, 198000.00, 1298000.00, 'pending', NULL, '2025-10-09 11:06:26'),
(29, 'BK202510094858', 'GAGANA', 'AKKV0002', 'KAR', 'CIN', '2025-10-20', '2026-01-18', 'hazardous', 30, 'basic', 'medicals', 'enhanced', NULL, 'uploads/customs_1760008808_CERTIFIED.pdf', 3000000.00, 15000.00, 60000.00, 553500.00, 3628500.00, 'pending', NULL, '2025-10-09 11:20:08'),
(30, 'BK202510098776', 'GAGANA', 'AKKV0002', 'KAR', 'CIN', '2025-10-20', '2026-01-18', 'hazardous', 6, 'basic', 'food', 'standard', NULL, 'uploads/customs_1760008935_CERTIFIED.pdf', 3000000.00, 3000.00, 4800.00, 541404.00, 3549204.00, 'pending', NULL, '2025-10-09 11:22:15'),
(31, 'BK202510097222', 'GAGANA', 'AKKV0002', 'KAR', 'CIN', '2025-10-20', '2026-01-18', 'refrigerated', 30, 'premium', 'medicals', 'enhanced', NULL, 'uploads/customs_1760009072_CERTIFIED.pdf', 3000000.00, 45000.00, 60000.00, 558900.00, 3663900.00, 'pending', NULL, '2025-10-09 11:24:32'),
(32, 'BK202510091705', 'GAGANA', 'AKKV0002', 'KAR', 'CIN', '2025-10-20', '2026-01-18', 'standard', 12, 'basic', 'food', 'enhanced', NULL, 'uploads/customs_1760009291_CERTIFIED.pdf', 3000000.00, 6000.00, 24000.00, 545400.00, 3575400.00, 'confirmed', NULL, '2025-10-09 11:28:11');

-- --------------------------------------------------------

--
-- Table structure for table `ships`
--

CREATE TABLE `ships` (
  `id` int(11) NOT NULL,
  `ship_id` varchar(20) NOT NULL,
  `ship_name` varchar(100) NOT NULL,
  `ship_type` varchar(50) NOT NULL,
  `capacity` int(11) NOT NULL,
  `status` enum('available','maintenance','booked') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ships`
--

INSERT INTO `ships` (`id`, `ship_id`, `ship_name`, `ship_type`, `capacity`, `status`, `created_at`) VALUES
(10, 'AKKV0001', 'AK2V', 'Container Ship', 1500, 'available', '2025-10-09 07:32:30'),
(11, 'AKKV0002', 'AK2V', 'Container Ship', 2000, 'available', '2025-10-09 07:34:02'),
(12, 'AKKV0003', 'AK2V', 'Container Ship', 3000, 'available', '2025-10-09 07:35:01'),
(13, 'AKKV0004', 'AK2V', 'Container Ship', 3000, 'available', '2025-10-09 08:48:10');

-- --------------------------------------------------------

--
-- Table structure for table `ship_schedules`
--

CREATE TABLE `ship_schedules` (
  `id` int(11) NOT NULL,
  `ship_id` varchar(20) NOT NULL,
  `departure_date` date NOT NULL,
  `arrival_date` date NOT NULL,
  `available_capacity` int(11) NOT NULL,
  `status` enum('scheduled','cancelled','completed') DEFAULT 'scheduled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ship_schedules`
--

INSERT INTO `ship_schedules` (`id`, `ship_id`, `departure_date`, `arrival_date`, `available_capacity`, `status`, `created_at`) VALUES
(8, 'AKKV0001', '2025-10-10', '2025-11-29', 1500, 'scheduled', '2025-10-09 07:32:30'),
(9, 'AKKV0002', '2025-10-20', '2026-01-18', 2000, 'scheduled', '2025-10-09 07:34:02'),
(10, 'AKKV0003', '2025-10-30', '2026-02-27', 3000, 'scheduled', '2025-10-09 07:35:01'),
(11, 'AKKV0004', '2025-10-09', '2025-10-13', 3000, 'scheduled', '2025-10-09 08:48:10');

-- --------------------------------------------------------

--
-- Table structure for table `support_messages`
--

CREATE TABLE `support_messages` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `company` varchar(100) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `enquiry_type` varchar(50) NOT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `support_messages`
--

INSERT INTO `support_messages` (`id`, `user_id`, `full_name`, `company`, `phone_number`, `enquiry_type`, `message`, `created_at`) VALUES
(2, 'GAGANA', 'Gagana', 'bv', '987654345', 'Technical Support', 'htdhg', '2025-10-09 08:44:36');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `company_name` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `contact_no` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_id`, `username`, `email`, `company_name`, `address`, `contact_no`, `password`, `status`, `created_at`) VALUES
(8, 'SANJAY', 'Sanjuay Gowda', 'sanju@gmail.com', 'RAIL WAY', 'Kadbgerre', '9998887770', '$2y$10$uXetHtfD7188o/lSQyj/cuZ648J1/o/CSTuFv84l9lI5Fu71mAlJ.', 'pending', '2025-10-09 07:36:58'),
(9, 'RANGA', 'Ranga Swamy', 'ranga@gmail.com', 'Medical', 'Banglore', '9998887770', '$2y$10$2G2X0R2Q8/ZK28pwRpE52OaMfFGjq3PXDDWAA/WIkrJxNjjiOnbje', 'pending', '2025-10-09 07:45:43'),
(10, 'MADAN', 'Madan Kumar MB', 'mmmm@gmail.com', 'EARTH', 'byadrahalli 560091', '9998887770', '$2y$10$xSy6aK0Yk4B7unYBxGxifuy0duNJFTXpPx32fwjlvjpR9qO3M0Jku', 'pending', '2025-10-09 07:48:25'),
(11, 'NANU', 'NINALIRO NANU', 'iam@gmail.com', 'Company', 'on earth', '0000000000', '$2y$10$9NrJoJ1/M66o8606H/aoC.trkCaRSRAFWgrePk4PqTQ4hsnJW7Oeu', 'approved', '2025-10-09 07:50:52'),
(12, 'GAGANA', 'GAGANA RAJ', 'gagana@gmail.com', 'blue vessels', 'Hegganahalli cross', '9998887770', '$2y$10$XehGe6IeZTfKYqNMWc.QyejWMG82nHQnCZGo4wKhKmi26OKpwvL/i', 'approved', '2025-10-09 08:34:39');

-- --------------------------------------------------------

--
-- Table structure for table `user_reviews`
--

CREATE TABLE `user_reviews` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) DEFAULT NULL,
  `rating` int(11) NOT NULL,
  `review_text` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_featured` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_reviews`
--

INSERT INTO `user_reviews` (`id`, `user_id`, `rating`, `review_text`, `created_at`, `updated_at`, `is_featured`) VALUES
(5, 'GAGANA', 4, 'jhgfdsa', '2025-10-09 08:45:09', '2025-10-09 08:45:09', 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_verification`
--

CREATE TABLE `user_verification` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `company_ceo` varchar(100) NOT NULL,
  `company_email` varchar(100) NOT NULL,
  `company_tel_no` varchar(20) NOT NULL,
  `company_address` text NOT NULL,
  `company_type` enum('IT','Manufacturing','Service','Retail','Other') NOT NULL,
  `certified_document` varchar(255) DEFAULT NULL,
  `company_image` varchar(255) DEFAULT NULL,
  `tax_id_no` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_verification`
--

INSERT INTO `user_verification` (`id`, `user_id`, `company_name`, `company_ceo`, `company_email`, `company_tel_no`, `company_address`, `company_type`, `certified_document`, `company_image`, `tax_id_no`, `description`, `submitted_at`) VALUES
(5, 'SANJAY', 'RAIL CONNECT', 'Sanjay', 'aiaiai@gmail.com', '999000999', 'On TRACK', 'IT', 'uploads/1759995868_CERTIFIED.pdf', 'uploads/1759995868_company.jpg', '23456', 'Service', '2025-10-09 07:44:28'),
(6, 'RANGA', 'V SMART', 'Ranga', 'vsmart@gmail.com', '090129', 'North Bangalore 560091', 'Service', 'uploads/1759996018_CERTIFIED.pdf', 'uploads/1759996018_company.jpg', '23456', 'good', '2025-10-09 07:46:58'),
(7, 'MADAN', 'EARTH', 'Madan', 'earth@gmail.com', '0901329', 'Megludoddi 560091', 'Other', 'uploads/1759996177_CERTIFIED.pdf', 'uploads/1759996177_company.jpg', '565845', 'Money', '2025-10-09 07:49:37'),
(8, 'NANU', 'NANDU', 'NANU', 'nanu@gmail.com', '00000000', 'on planet', 'Other', 'uploads/1759996331_CERTIFIED.pdf', 'uploads/1759996331_company.jpg', '11111', 'GET I KNOW U', '2025-10-09 07:52:11'),
(9, 'GAGANA', 'blue vessels', 'kavya', 'bluevessels@gmail.com', '9019460329', 'North Bangalore 560091', 'Manufacturing', 'uploads/1759998970_booking-confirmation-BK202510063593.pdf', 'uploads/1759998970_company.jpg', '56877567', 'nhjgvmnbkn.mnbnbvgcbcjhblij;o bvnbvmbnjbmnb', '2025-10-09 08:36:10');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `admin_id` (`admin_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_id` (`payment_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `ports`
--
ALTER TABLE `ports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `port_code` (`port_code`);

--
-- Indexes for table `routes`
--
ALTER TABLE `routes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `from_port` (`from_port`),
  ADD KEY `to_port` (`to_port`),
  ADD KEY `ship_id` (`ship_id`);

--
-- Indexes for table `schedule`
--
ALTER TABLE `schedule`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `ship_id` (`ship_id`);

--
-- Indexes for table `ships`
--
ALTER TABLE `ships`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ship_id` (`ship_id`);

--
-- Indexes for table `ship_schedules`
--
ALTER TABLE `ship_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_ship_date` (`ship_id`,`departure_date`);

--
-- Indexes for table `support_messages`
--
ALTER TABLE `support_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_reviews`
--
ALTER TABLE `user_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_verification`
--
ALTER TABLE `user_verification`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `ports`
--
ALTER TABLE `ports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `routes`
--
ALTER TABLE `routes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `schedule`
--
ALTER TABLE `schedule`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `ships`
--
ALTER TABLE `ships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `ship_schedules`
--
ALTER TABLE `ship_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `support_messages`
--
ALTER TABLE `support_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `user_reviews`
--
ALTER TABLE `user_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_verification`
--
ALTER TABLE `user_verification`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `schedule` (`booking_id`),
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `routes`
--
ALTER TABLE `routes`
  ADD CONSTRAINT `routes_ibfk_1` FOREIGN KEY (`from_port`) REFERENCES `ports` (`port_code`),
  ADD CONSTRAINT `routes_ibfk_2` FOREIGN KEY (`to_port`) REFERENCES `ports` (`port_code`),
  ADD CONSTRAINT `routes_ibfk_3` FOREIGN KEY (`ship_id`) REFERENCES `ships` (`ship_id`);

--
-- Constraints for table `schedule`
--
ALTER TABLE `schedule`
  ADD CONSTRAINT `schedule_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `schedule_ibfk_2` FOREIGN KEY (`ship_id`) REFERENCES `ships` (`ship_id`);

--
-- Constraints for table `ship_schedules`
--
ALTER TABLE `ship_schedules`
  ADD CONSTRAINT `ship_schedules_ibfk_1` FOREIGN KEY (`ship_id`) REFERENCES `ships` (`ship_id`);

--
-- Constraints for table `support_messages`
--
ALTER TABLE `support_messages`
  ADD CONSTRAINT `support_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `user_reviews`
--
ALTER TABLE `user_reviews`
  ADD CONSTRAINT `user_reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `user_verification`
--
ALTER TABLE `user_verification`
  ADD CONSTRAINT `user_verification_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
