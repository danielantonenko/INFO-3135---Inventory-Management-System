-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 03, 2026 at 09:57 PM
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
-- Database: `it_inventory_management_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `assignment_id` int(11) NOT NULL,
  `equipment_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `item_name` varchar(120) NOT NULL,
  `user_name` varchar(200) NOT NULL,
  `assigned_date` date NOT NULL,
  `due_date` date NOT NULL,
  `returned_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`assignment_id`, `equipment_id`, `user_id`, `item_name`, `user_name`, `assigned_date`, `due_date`, `returned_date`) VALUES
(301, 101, 2, 'Dell Latitude 5440', 'Avery Chen', '2026-11-20', '2026-12-01', NULL),
(302, 103, 3, 'Dell UltraSharp U2723QE', 'Sam Patel', '2026-11-25', '2026-12-05', NULL),
(303, 105, 2, 'Lenovo ThinkPad T14', 'Avery Chen', '2026-11-17', '2026-11-27', '2026-11-26'),
(304, 104, 5, 'Anker 575 USB-C Dock', 'Daniel Antonenko', '2026-12-02', '2027-01-01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `audit_id` int(11) NOT NULL,
  `action` varchar(400) NOT NULL,
  `actor` varchar(200) NOT NULL,
  `created_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`audit_id`, `action`, `actor`, `created_date`) VALUES
(1, 'Registered a user account', 'Daniel Antonenko', '2026-12-02 21:35:26'),
(2, 'Assigned Anker 575 USB-C Dock to Daniel Antonenko', 'Jordan Park', '2026-12-02 21:42:00');

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

CREATE TABLE `equipment` (
  `equipment_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `type` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0
) ;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`equipment_id`, `name`, `type`, `quantity`) VALUES
(101, 'Dell Latitude 5440', 'Laptop', 24),
(102, 'Logitech MX Master 3S', 'Peripheral', 3),
(103, 'Dell UltraSharp U2723QE', 'Monitor', 16),
(104, 'Anker 575 USB-C Dock', 'Docking station', 1),
(105, 'Lenovo ThinkPad T14', 'Laptop', 12),
(106, 'Jabra Evolve2 65', 'Headset', 4);

-- --------------------------------------------------------

--
-- Table structure for table `software`
--

CREATE TABLE `software` (
  `software_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `type` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0
) ;

--
-- Dumping data for table `software`
--

INSERT INTO `software` (`software_id`, `name`, `type`, `quantity`) VALUES
(201, 'Microsoft 365 Business', 'Productivity', 40),
(202, 'Adobe Acrobat Pro', 'Document management', 6),
(203, 'Visio Plan 2', 'Diagramming', 2);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `last_name` varchar(80) NOT NULL,
  `email` varchar(254) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `first_name`, `last_name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Jordan', 'Park', 'admin@example.test', '$2y$10$2gPUVQIeeu1uLxzNga12d.0hM9sqDuS8uR5DnrEXQlsZ0V1qNF22u', 'admin', '2026-12-02 21:04:36'),
(2, 'Avery', 'Chen', 'avery@example.test', '$2y$10$2gPUVQIeeu1uLxzNga12d.0hM9sqDuS8uR5DnrEXQlsZ0V1qNF22u', 'user', '2026-12-02 21:04:36'),
(3, 'Sam', 'Patel', 'sam@example.test', '$2y$10$2gPUVQIeeu1uLxzNga12d.0hM9sqDuS8uR5DnrEXQlsZ0V1qNF22u', 'user', '2026-12-02 21:04:36'),
(4, 'Maya', 'Wilson', 'maya@example.test', '$2y$10$2gPUVQIeeu1uLxzNga12d.0hM9sqDuS8uR5DnrEXQlsZ0V1qNF22u', 'user', '2026-12-02 21:04:36'),
(5, 'Daniel', 'Antonenko', 'daniel@email.com', '$2y$10$2FOWvkQlQmBrOD2dJrxv/OBBRlDcXE5fmsFr5adeXNLDGwVDICq7G', 'user', '2026-12-02 21:35:26');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD KEY `FK_equipment` (`equipment_id`),
  ADD KEY `FK_users` (`user_id`),
  ADD KEY `idx_assign_dates` (`returned_date`,`due_date`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`audit_id`),
  ADD KEY `idx_audit_created` (`created_date`);

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`equipment_id`);

--
-- Indexes for table `software`
--
ALTER TABLE `software`
  ADD PRIMARY KEY (`software_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `assignment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=305;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `audit_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `equipment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `software`
--
ALTER TABLE `software`
  MODIFY `software_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `FK_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `FK_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
