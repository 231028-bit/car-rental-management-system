-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2026 at 04:34 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `car_rental_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `reservation_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('Pending','Confirmed','Cancelled','Completed') NOT NULL DEFAULT 'Pending'
) ;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`reservation_id`, `customer_id`, `vehicle_id`, `start_date`, `end_date`, `created_at`, `status`) VALUES
(1, 3, 1, '2026-12-05', '2026-12-08', '2026-12-02 17:16:46', 'Confirmed'),
(2, 3, 2, '2026-12-12', '2026-12-15', '2026-12-02 17:16:46', 'Pending'),
(3, 4, 3, '2026-11-01', '2026-11-04', '2026-12-02 17:16:46', 'Completed'),
(4, 4, 6, '2026-12-20', '2026-12-23', '2026-12-02 17:16:46', 'Cancelled'),
(5, 5, 7, '2026-12-10', '2026-12-13', '2026-12-02 17:16:46', 'Confirmed');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('Customer','Employee','Administrator') NOT NULL DEFAULT 'Customer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password`, `phone`, `role`) VALUES
(1, 'Hisham', '231028@ppu.edu.ps', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llCw1s5R9G8b5J0K5Z5e', '0599000001', 'Administrator'),
(2, 'Adham', '231003@ppu.edu.ps', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llCw1s5R9G8b5J0K5Z5e', '0599000002', 'Employee'),
(3, 'Fadi', '231195@ppu.edu.ps', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llCw1s5R9G8b5J0K5Z5e', '0599000003', 'Employee'),
(4, 'Ahmad Saleh', 'ahmad@example.com', 'TEMP_PASSWORD_HASH', '0599000004', 'Customer'), --- using temp
(5, 'Omar Khalil', 'omar@example.com', 'TEMP_PASSWORD_HASH', '0599000005', 'Customer'); --- using temp

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `vehicle_id` int(11) NOT NULL,
  `make` varchar(50) NOT NULL,
  `model` varchar(50) NOT NULL,
  `year` int(11) NOT NULL,
  `plate_number` varchar(30) NOT NULL,
  `car_type` varchar(50) NOT NULL,
  `price_per_day` decimal(10,2) NOT NULL,
  `status` enum('Available','Maintenance','Unavailable') NOT NULL DEFAULT 'Available'
) ;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`vehicle_id`, `make`, `model`, `year`, `plate_number`, `car_type`, `price_per_day`, `status`) VALUES
(1, 'Toyota', 'Corolla', 2023, 'PA-1001', 'Sedan', 35.00, 'Available'),
(2, 'Hyundai', 'Elantra', 2022, 'PA-1002', 'Sedan', 30.00, 'Available'),
(3, 'Kia', 'Sportage', 2024, 'PA-1003', 'SUV', 50.00, 'Available'),
(4, 'BMW', 'X5', 2023, 'PA-1004', 'SUV', 85.00, 'Maintenance'),
(5, 'Mercedes', 'C-Class', 2022, 'PA-1005', 'Luxury', 75.00, 'Unavailable'),
(6, 'Honda', 'Civic', 2023, 'PA-1006', 'Sedan', 40.00, 'Available'),
(7, 'Nissan', 'Altima', 2022, 'PA-1007', 'Sedan', 38.00, 'Available'),
(8, 'Ford', 'Explorer', 2024, 'PA-1008', 'SUV', 65.00, 'Available'),
(9, 'Audi', 'A4', 2023, 'PA-1009', 'Luxury', 70.00, 'Available'),
(10, 'Hyundai', 'Tucson', 2024, 'PA-1010', 'SUV', 55.00, 'Available');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`reservation_id`),
  ADD KEY `idx_reservation_customer` (`customer_id`),
  ADD KEY `idx_reservation_vehicle_dates` (`vehicle_id`,`start_date`,`end_date`,`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`vehicle_id`),
  ADD UNIQUE KEY `plate_number` (`plate_number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `reservation_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `vehicle_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `fk_reservation_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reservation_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
