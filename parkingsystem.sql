-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 21, 2026 at 02:22 PM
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
-- Database: `parkingsystem`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `location_id` int(11) DEFAULT NULL,
  `organization_id` int(11) DEFAULT NULL,
  `sector` varchar(10) DEFAULT NULL,
  `slot_number` varchar(5) DEFAULT NULL,
  `booking_date` date DEFAULT NULL,
  `booking_time` time DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 50.00,
  `status` varchar(20) DEFAULT 'booked',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `location_id`, `organization_id`, `sector`, `slot_number`, `booking_date`, `booking_time`, `amount`, `status`, `created_at`) VALUES
(1, 1, 2, 2, 'B', 'B1', '2003-01-01', '05:00:00', 40.00, 'booked', '2026-12-14 12:55:18'),
(2, 1, 3, 2, 'D', 'D2', '2003-01-01', '05:00:00', 40.00, 'booked', '2026-12-14 12:55:18'),
(3, 2, 2, 2, 'B', 'B2', '2083-01-01', '05:20:00', 40.00, 'booked', '2026-12-15 11:59:22'),
(4, 2, 2, 2, 'B', 'B2', '0000-00-00', '14:22:00', 40.00, 'booked', '2026-12-16 12:40:42'),
(5, 2, 2, 2, 'B', 'B2', '2083-01-01', '05:00:00', 40.00, 'booked', '2026-12-16 12:41:14');

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `id` int(11) NOT NULL,
  `organization_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `sector` varchar(10) DEFAULT NULL,
  `hourly_rate` decimal(10,2) NOT NULL DEFAULT 50.00,
  `total_slots` int(11) NOT NULL DEFAULT 25,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`id`, `organization_id`, `name`, `type`, `sector`, `hourly_rate`, `total_slots`, `status`) VALUES
(1, 2, 'Bir Hospital', 'hospital', 'S1', 40.00, 25, 'active'),
(2, 2, 'Norvic Hospital', 'hospital', 'S2', 40.00, 25, 'active'),
(3, 2, 'Grande Hospital', 'hospital', 'S3', 40.00, 25, 'active'),
(4, 2, 'Teaching Hospital', 'hospital', 'S4', 40.00, 25, 'active'),
(5, 1, 'Civil Mall', 'mall', 'S1', 60.00, 25, 'active'),
(6, 1, 'Labim Mall', 'mall', 'S2', 60.00, 25, 'active'),
(7, 1, 'KL Tower', 'mall', 'S3', 60.00, 25, 'active'),
(8, 1, 'City Center', 'mall', 'S4', 60.00, 25, 'active'),
(9, NULL, 'Singha Durbar', 'government', 'S1', 50.00, 25, 'active'),
(10, NULL, 'Transport Office', 'government', 'S2', 50.00, 25, 'active'),
(11, NULL, 'Metropolitan Office', 'government', 'S3', 50.00, 25, 'active'),
(12, NULL, 'Supreme Court', 'government', 'S4', 50.00, 25, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `organizations`
--

CREATE TABLE `organizations` (
  `id` int(11) NOT NULL,
  `organization_name` varchar(150) NOT NULL,
  `organization_code` varchar(50) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `plan` enum('Basic','Standard','Enterprise') NOT NULL DEFAULT 'Standard',
  `status` enum('active','pending','suspended') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `organizations`
--

INSERT INTO `organizations` (`id`, `organization_name`, `organization_code`, `email`, `phone`, `address`, `plan`, `status`, `created_at`) VALUES
(1, 'Kathmandu Mall Parking Pvt. Ltd.', 'KMP001', 'admin@kmparking.com', '9801112233', 'Sundhara, Kathmandu', 'Enterprise', 'active', '2026-12-14 12:55:18'),
(2, 'Nepal Hospital Parking Services', 'NHP001', 'parking@nepalhospital.org', '9804445566', 'Thapathali, Kathmandu', 'Standard', 'active', '2026-12-14 12:55:18'),
(3, 'Civic Plaza Parking Hub', 'CPP001', 'info@civicplaza.com', '9807778899', 'Pulchowk, Lalitpur', 'Basic', 'pending', '2026-12-14 12:55:18');

-- --------------------------------------------------------

--
-- Table structure for table `registration`
--

CREATE TABLE `registration` (
  `id` int(11) NOT NULL,
  `firstName` varchar(100) DEFAULT NULL,
  `lastName` varchar(100) DEFAULT NULL,
  `number` varchar(15) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `vehicleType` varchar(50) DEFAULT NULL,
  `vehicleColor` varchar(50) DEFAULT NULL,
  `plateNumber` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `registration`
--

INSERT INTO `registration` (`id`, `firstName`, `lastName`, `number`, `email`, `password`, `vehicleType`, `vehicleColor`, `plateNumber`, `created_at`) VALUES
(1, 'jhon', 'doe', '123456789', 'jhon@gmail.com', '$2y$10$cSW6JJXbgW9IsBBmoaLhFOniu.8Jga0wuWaKwC.4edRAuXvAIxsMi', 'Bike', 'black', 'bha455ddd', '2026-04-02 14:52:08'),
(2, 'Ethan', 'Page', '1234567899999', 'ethan@gmail.com', '$2y$10$HyGOqlyEvHNOB7Mjm1DHJOvLxxQnilmEG3YYI5p3trdZgfjxy7J4G', 'Bike', 'black', 'gghghghaaa', '2026-12-11 13:25:43');

-- --------------------------------------------------------

--
-- Table structure for table `slots`
--

CREATE TABLE `slots` (
  `id` int(11) NOT NULL,
  `organization_id` int(11) DEFAULT NULL,
  `location_id` int(11) DEFAULT NULL,
  `slot_name` varchar(10) DEFAULT NULL,
  `sector` varchar(10) NOT NULL DEFAULT 'A',
  `vehicle_type` varchar(50) NOT NULL DEFAULT 'Car',
  `status` enum('available','booked','maintenance') NOT NULL DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `slots`
--

INSERT INTO `slots` (`id`, `organization_id`, `location_id`, `slot_name`, `sector`, `vehicle_type`, `status`) VALUES
(1, NULL, NULL, 'A1', 'A', 'Car', 'available'),
(2, NULL, NULL, 'A2', 'A', 'Car', 'booked'),
(3, NULL, NULL, 'A3', 'A', 'Car', 'available'),
(4, NULL, NULL, 'B1', 'A', 'Car', 'booked'),
(5, NULL, NULL, 'C2', 'A', 'Car', 'booked'),
(6, NULL, NULL, 'B2', 'A', 'Car', 'available'),
(7, 1, 5, 'A1', 'A', 'Car', 'available'),
(8, 1, 5, 'A2', 'A', 'Car', 'available'),
(9, 1, 5, 'A3', 'A', 'Car', 'available'),
(10, 1, 5, 'A4', 'A', 'Car', 'available'),
(11, 1, 5, 'A5', 'A', 'Car', 'available'),
(12, 1, 5, 'B1', 'B', 'Car', 'available'),
(13, 1, 5, 'B2', 'B', 'Car', 'available'),
(14, 1, 5, 'B3', 'B', 'Car', 'available'),
(15, 1, 5, 'B4', 'B', 'Car', 'available'),
(16, 1, 5, 'B5', 'B', 'Car', 'available'),
(17, 1, 6, 'A1', 'A', 'Car', 'available'),
(18, 1, 6, 'A2', 'A', 'Car', 'available'),
(19, 1, 6, 'A3', 'A', 'Car', 'available'),
(20, 1, 6, 'A4', 'A', 'Car', 'available'),
(21, 1, 6, 'A5', 'A', 'Car', 'available'),
(22, 1, 6, 'B1', 'B', 'Car', 'available'),
(23, 1, 6, 'B2', 'B', 'Car', 'available'),
(24, 1, 6, 'B3', 'B', 'Car', 'available'),
(25, 1, 6, 'B4', 'B', 'Car', 'available'),
(26, 1, 6, 'B5', 'B', 'Car', 'available'),
(27, 2, 1, 'A1', 'A', 'Car', 'available'),
(28, 2, 1, 'A2', 'A', 'Car', 'available'),
(29, 2, 1, 'A3', 'A', 'Car', 'available'),
(30, 2, 1, 'A4', 'A', 'Car', 'available'),
(31, 2, 1, 'A5', 'A', 'Car', 'available'),
(32, 2, 1, 'B1', 'B', 'Car', 'available'),
(33, 2, 1, 'B2', 'B', 'Car', 'available'),
(34, 2, 1, 'B3', 'B', 'Car', 'available'),
(35, 2, 1, 'B4', 'B', 'Car', 'available'),
(36, 2, 1, 'B5', 'B', 'Car', 'available'),
(37, 2, 2, 'A1', 'A', 'Car', 'available'),
(38, 2, 2, 'A2', 'A', 'Car', 'available'),
(39, 2, 2, 'A3', 'A', 'Car', 'available'),
(40, 2, 2, 'A4', 'A', 'Car', 'available'),
(41, 2, 2, 'A5', 'A', 'Car', 'available'),
(42, 2, 2, 'B1', 'B', 'Car', 'available'),
(43, 2, 2, 'B2', 'B', 'Car', 'available'),
(44, 2, 2, 'B3', 'B', 'Car', 'available'),
(45, 2, 2, 'B4', 'B', 'Car', 'available'),
(46, 2, 2, 'B5', 'B', 'Car', 'available'),
(47, 2, 3, 'A1', 'A', 'Car', 'available'),
(48, 2, 3, 'A2', 'A', 'Car', 'available'),
(49, 2, 3, 'A3', 'A', 'Car', 'available'),
(50, 2, 3, 'A4', 'A', 'Car', 'available'),
(51, 2, 3, 'A5', 'A', 'Car', 'available'),
(52, 2, 3, 'B1', 'B', 'Car', 'available'),
(53, 2, 3, 'B2', 'B', 'Car', 'available'),
(54, 2, 3, 'B3', 'B', 'Car', 'available'),
(55, 2, 3, 'B4', 'B', 'Car', 'available'),
(56, 2, 3, 'B5', 'B', 'Car', 'available'),
(57, 2, 4, 'A1', 'A', 'Car', 'available'),
(58, 2, 4, 'A2', 'A', 'Car', 'available'),
(59, 2, 4, 'A3', 'A', 'Car', 'available'),
(60, 2, 4, 'A4', 'A', 'Car', 'available'),
(61, 2, 4, 'A5', 'A', 'Car', 'available'),
(62, 2, 4, 'B1', 'B', 'Car', 'available'),
(63, 2, 4, 'B2', 'B', 'Car', 'available'),
(64, 2, 4, 'B3', 'B', 'Car', 'available'),
(65, 2, 4, 'B4', 'B', 'Car', 'available'),
(66, 2, 4, 'B5', 'B', 'Car', 'available'),
(67, 1, 7, 'A1', 'A', 'Car', 'available'),
(68, 1, 7, 'A2', 'A', 'Car', 'available'),
(69, 1, 7, 'A3', 'A', 'Car', 'available'),
(70, 1, 7, 'A4', 'A', 'Car', 'available'),
(71, 1, 7, 'A5', 'A', 'Car', 'available'),
(72, 1, 7, 'B1', 'B', 'Car', 'available'),
(73, 1, 7, 'B2', 'B', 'Car', 'available'),
(74, 1, 7, 'B3', 'B', 'Car', 'available'),
(75, 1, 7, 'B4', 'B', 'Car', 'available'),
(76, 1, 7, 'B5', 'B', 'Car', 'available'),
(77, 1, 8, 'A1', 'A', 'Car', 'available'),
(78, 1, 8, 'A2', 'A', 'Car', 'available'),
(79, 1, 8, 'A3', 'A', 'Car', 'available'),
(80, 1, 8, 'A4', 'A', 'Car', 'available'),
(81, 1, 8, 'A5', 'A', 'Car', 'available'),
(82, 1, 8, 'B1', 'B', 'Car', 'available'),
(83, 1, 8, 'B2', 'B', 'Car', 'available'),
(84, 1, 8, 'B3', 'B', 'Car', 'available'),
(85, 1, 8, 'B4', 'B', 'Car', 'available'),
(86, 1, 8, 'B5', 'B', 'Car', 'available'),
(87, NULL, 9, 'A1', 'A', 'Car', 'available'),
(88, NULL, 9, 'A2', 'A', 'Car', 'available'),
(89, NULL, 9, 'A3', 'A', 'Car', 'available'),
(90, NULL, 9, 'A4', 'A', 'Car', 'available'),
(91, NULL, 9, 'A5', 'A', 'Car', 'available'),
(92, NULL, 9, 'B1', 'B', 'Car', 'available'),
(93, NULL, 9, 'B2', 'B', 'Car', 'available'),
(94, NULL, 9, 'B3', 'B', 'Car', 'available'),
(95, NULL, 9, 'B4', 'B', 'Car', 'available'),
(96, NULL, 9, 'B5', 'B', 'Car', 'available'),
(97, NULL, 10, 'A1', 'A', 'Car', 'available'),
(98, NULL, 10, 'A2', 'A', 'Car', 'available'),
(99, NULL, 10, 'A3', 'A', 'Car', 'available'),
(100, NULL, 10, 'A4', 'A', 'Car', 'available'),
(101, NULL, 10, 'A5', 'A', 'Car', 'available'),
(102, NULL, 10, 'B1', 'B', 'Car', 'available'),
(103, NULL, 10, 'B2', 'B', 'Car', 'available'),
(104, NULL, 10, 'B3', 'B', 'Car', 'available'),
(105, NULL, 10, 'B4', 'B', 'Car', 'available'),
(106, NULL, 10, 'B5', 'B', 'Car', 'available'),
(107, NULL, 11, 'A1', 'A', 'Car', 'available'),
(108, NULL, 11, 'A2', 'A', 'Car', 'available'),
(109, NULL, 11, 'A3', 'A', 'Car', 'available'),
(110, NULL, 11, 'A4', 'A', 'Car', 'available'),
(111, NULL, 11, 'A5', 'A', 'Car', 'available'),
(112, NULL, 11, 'B1', 'B', 'Car', 'available'),
(113, NULL, 11, 'B2', 'B', 'Car', 'available'),
(114, NULL, 11, 'B3', 'B', 'Car', 'available'),
(115, NULL, 11, 'B4', 'B', 'Car', 'available'),
(116, NULL, 11, 'B5', 'B', 'Car', 'available'),
(117, NULL, 12, 'A1', 'A', 'Car', 'available'),
(118, NULL, 12, 'A2', 'A', 'Car', 'available'),
(119, NULL, 12, 'A3', 'A', 'Car', 'available'),
(120, NULL, 12, 'A4', 'A', 'Car', 'available'),
(121, NULL, 12, 'A5', 'A', 'Car', 'available'),
(122, NULL, 12, 'B1', 'B', 'Car', 'available'),
(123, NULL, 12, 'B2', 'B', 'Car', 'available'),
(124, NULL, 12, 'B3', 'B', 'Car', 'available'),
(125, NULL, 12, 'B4', 'B', 'Car', 'available'),
(126, NULL, 12, 'B5', 'B', 'Car', 'available');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `organization_id` int(11) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(150) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `role` enum('super_admin','admin','staff') NOT NULL DEFAULT 'admin',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `organization_id`, `username`, `password`, `full_name`, `email`, `role`, `status`, `created_at`) VALUES
(1, NULL, 'superadmin', '$2y$10$yyaCKQeLuONsHcmIZb9rhe627KRhSrCCwF3RNhulq2GmPyAj0tHU.', 'Platform Owner', 'owner@parkingsystem.com', 'super_admin', 'active', '2026-12-14 12:55:18'),
(2, 1, 'mall_admin', '$2y$10$7lLBKToGnUGqC4Ch5Iy96Oswoq7rDPlAMIQvB3mQX1QYPglGNt/Fe', 'Ramesh Shrestha', 'admin@kmparking.com', 'admin', 'active', '2026-12-14 12:55:18'),
(3, 2, 'hospital_admin', '$2y$10$7lLBKToGnUGqC4Ch5Iy96Oswoq7rDPlAMIQvB3mQX1QYPglGNt/Fe', 'Sita Adhikari', 'parking@nepalhospital.org', 'admin', 'active', '2026-12-14 12:55:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bookings_org_fk` (`organization_id`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `locations_org_fk` (`organization_id`);

--
-- Indexes for table `organizations`
--
ALTER TABLE `organizations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `organization_code` (`organization_code`);

--
-- Indexes for table `registration`
--
ALTER TABLE `registration`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `slots`
--
ALTER TABLE `slots`
  ADD PRIMARY KEY (`id`),
  ADD KEY `slots_org_fk` (`organization_id`),
  ADD KEY `slots_loc_fk` (`location_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `users_ibfk_1` (`organization_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `organizations`
--
ALTER TABLE `organizations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `registration`
--
ALTER TABLE `registration`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `slots`
--
ALTER TABLE `slots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=127;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_org_fk` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `locations`
--
ALTER TABLE `locations`
  ADD CONSTRAINT `locations_org_fk` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `slots`
--
ALTER TABLE `slots`
  ADD CONSTRAINT `slots_loc_fk` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `slots_org_fk` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
