-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 19, 2025 at 10:06 AM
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
-- Database: `schedule_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `password_hash`, `created_at`, `last_login`, `is_active`) VALUES
(1, 'admin', '$2y$10$NoxS1rlU.8XM5SFTa.2HkOKMv1v9EFBHUA6nrY73F7TaGNZty/eje', '2025-08-14 02:12:50', '2025-08-19 07:14:26', 1);

-- --------------------------------------------------------

--
-- Table structure for table `class_schedules`
--

CREATE TABLE `class_schedules` (
  `id` int(11) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `section` varchar(100) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `lab_id` int(11) NOT NULL,
  `valid_from` date DEFAULT NULL COMMENT 'When this schedule becomes active',
  `valid_until` date DEFAULT NULL COMMENT 'When this schedule expires'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_schedules`
--

INSERT INTO `class_schedules` (`id`, `day_of_week`, `start_time`, `end_time`, `section`, `teacher_id`, `lab_id`, `valid_from`, `valid_until`) VALUES
(3, 'Monday', '08:40:00', '09:20:00', 'Grade 2 - St. Vincent Ferrer', 22, 3, '2025-08-14', '2025-08-30'),
(4, 'Monday', '10:20:00', '11:30:00', 'Grade 4- St. John Macias', 23, 1, '2025-08-14', '2025-08-30'),
(5, 'Monday', '15:00:00', '16:00:00', 'Grade 6 - St. Dominic de Guzman', 24, 1, '2025-08-14', '2025-08-30'),
(6, 'Monday', '16:00:00', '17:00:00', 'Grade 4 - St. Peter of Verona', 25, 3, '2025-08-14', '2025-08-30'),
(7, 'Tuesday', '08:00:00', '09:00:00', 'Grade 6 - St. Thomas Aquinas', 25, 3, '2025-08-14', '2025-08-30'),
(8, 'Tuesday', '09:00:00', '10:00:00', 'Grade 4 - St. Peter of Verona', 23, 3, '2025-08-14', '2025-08-30'),
(9, 'Tuesday', '10:20:00', '11:35:00', 'Grade 6 - St. Thomas Aquinas', 24, 3, '2025-08-14', '2025-08-30'),
(10, 'Tuesday', '14:00:00', '15:00:00', 'Grade 3 - St. Margaret of Hungary', 23, 3, '2025-08-14', '2025-08-30'),
(11, 'Wednesday', '08:00:00', '08:40:00', 'Grade 2 - St. Catherine of Siena', 22, 3, '2025-08-14', '2025-08-30'),
(12, 'Wednesday', '08:40:00', '09:20:00', 'Grade 1 - St. Hyacinth', 23, 3, '2025-08-14', '2025-08-30'),
(13, 'Wednesday', '13:00:00', '14:00:00', 'Grade 5 - St. Antoninus', 24, 3, '2025-08-14', '2025-08-30'),
(15, 'Thursday', '08:00:00', '08:40:00', 'Grade 1 - St. Martin de Porres', 23, 1, '2025-08-14', '2025-08-30'),
(16, 'Thursday', '09:00:00', '10:00:00', 'Grade 4 St. John Macias', 25, 1, '2025-08-14', '2025-08-30'),
(18, 'Thursday', '14:00:00', '15:00:00', 'Grade 6 - St. Dominic de Guzman', 25, 1, '2025-08-14', '2025-08-30'),
(19, 'Thursday', '15:00:00', '16:00:00', 'Grade 3 - St. Louis Bertrand', 23, 1, '2025-08-14', '2025-08-30'),
(22, 'Friday', '11:00:00', '12:00:00', 'Grade 5 - St. Antoninus', 28, 1, '2025-08-14', '2025-08-30'),
(23, 'Monday', '12:30:00', '15:00:00', 'test-section', 26, 1, '2025-08-18', '2025-08-25');

-- --------------------------------------------------------

--
-- Table structure for table `labs`
--

CREATE TABLE `labs` (
  `lab_id` int(11) NOT NULL,
  `lab_name` varchar(100) NOT NULL,
  `location` varchar(100) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `labs`
--

INSERT INTO `labs` (`lab_id`, `lab_name`, `location`, `capacity`, `description`) VALUES
(1, 'Computer 1', 'bajsbhjbda', 50, 'asddaasd'),
(3, 'Computer 3', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lab_reservations`
--

CREATE TABLE `lab_reservations` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `department` varchar(255) NOT NULL,
  `lab_id` int(11) NOT NULL,
  `day_of_week` varchar(255) NOT NULL,
  `reservation_date` varchar(255) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `reserved_by` varchar(100) NOT NULL,
  `purpose` text NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `admin_notes` varchar(255) NOT NULL
) ;

--
-- Dumping data for table `lab_reservations`
--

INSERT INTO `lab_reservations` (`id`, `email`, `department`, `lab_id`, `day_of_week`, `reservation_date`, `start_time`, `end_time`, `reserved_by`, `purpose`, `status`, `created_at`, `admin_notes`) VALUES
(8, '', '', 1, '', '2025-08-14', '10:27:00', '10:50:00', 'me', 'a', 'Pending', '2025-08-13 09:27:46', ''),
(9, '', '', 1, '', '2025-08-15', '08:51:00', '13:51:00', 'JOHN LLOYD', 'aa', 'Cancelled', '2025-08-13 09:52:52', ''),
(10, '', '', 1, '', '2025-08-20', '14:00:00', '16:00:00', 'John Doe', 'Research project', 'Approved', '2025-08-14 01:53:37', 'a'),
(11, '', '', 1, '', '2025-08-20', '10:56:00', '11:56:00', 'JOHN LLOYD', 'hehe\r\n\r\n', 'Approved', '2025-08-14 01:57:01', ''),
(13, 'johnlloydmilanay7@gmail.com', 'PRESCHOOL AND PRIMARY', 1, 'Monday', '2025-08-18', '08:41:00', '09:00:00', 'JOHN LLOYD MILANAY 1234', 'hehe', 'Approved', '2025-08-14 05:40:03', ''),
(14, 'johnlloydmilanay7@gmail.com', 'PRESCHOOL AND PRIMARY', 3, 'Thursday', '2025-08-14', '16:00:00', '17:00:00', 'JOHN LLOYD MILANAY 1234', 'za', 'Pending', '2025-08-14 07:15:54', ''),
(15, 'johnlloydmilanay7@gmail.com', 'PRESCHOOL AND PRIMARY', 1, 'Thursday', '2025-08-14', '11:00:00', '12:00:00', 'JOHN LLOYD MILANAY 1234', 'D', 'Approved', '2025-08-14 08:21:02', '');

-- --------------------------------------------------------

--
-- Table structure for table `lab_schedules`
--

CREATE TABLE `lab_schedules` (
  `id` int(11) NOT NULL,
  `lab_id` int(11) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `open_time` time NOT NULL,
  `close_time` time NOT NULL
) ;

--
-- Dumping data for table `lab_schedules`
--

INSERT INTO `lab_schedules` (`id`, `lab_id`, `day_of_week`, `open_time`, `close_time`) VALUES
(20, 3, 'Monday', '08:00:00', '17:00:00'),
(21, 3, 'Tuesday', '09:00:00', '17:00:00'),
(22, 3, 'Wednesday', '09:00:00', '17:00:00'),
(23, 3, 'Thursday', '09:00:00', '17:00:00'),
(24, 3, 'Friday', '09:00:00', '17:00:00'),
(27, 1, 'Monday', '08:00:00', '17:00:00'),
(28, 1, 'Tuesday', '09:00:00', '17:00:00'),
(29, 1, 'Wednesday', '09:00:00', '17:00:00'),
(30, 1, 'Thursday', '09:00:00', '17:00:00'),
(31, 1, 'Friday', '09:00:00', '17:00:00'),
(41, 3, 'Sunday', '08:00:00', '17:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `teacher_id` int(11) NOT NULL,
  `teacher_name` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`teacher_id`, `teacher_name`, `email`, `department`) VALUES
(22, 'Teacher Jaybee Samuya', 'example@gmail.com', 'PRESCHOOL AND PRIMARY'),
(23, 'Teacher Cyril Castante', 'example@gmail.com', 'PRESCHOOL AND PRIMARY'),
(24, 'Teacher Jenny Marinda', 'example@gmail.com', 'PRESCHOOL AND PRIMARY'),
(25, 'Teacher Lea Beldad', 'example@gmail.com', 'PRESCHOOL AND PRIMARY'),
(26, 'Teacher Kris Galang', 'example@gmail.com', 'PRESCHOOL AND PRIMARY'),
(28, 'Teacher Gizelle Millete', 'example@gmail.com', 'PRESCHOOL AND PRIMARY'),
(29, 'Teacher Cristina Galang', 'example@gmail.com', 'PRESCHOOL AND PRIMARY');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_class_schedules_verbose`
-- (See below for the actual view)
--
CREATE TABLE `v_class_schedules_verbose` (
`id` int(11)
,`day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday')
,`start_time` time
,`end_time` time
,`section` varchar(100)
,`teacher` varchar(100)
,`computer_lab_name` varchar(100)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_lab_reservations_verbose`
-- (See below for the actual view)
--
CREATE TABLE `v_lab_reservations_verbose` (
`id` int(11)
,`lab_name` varchar(100)
,`day_of_week` varchar(255)
,`start_time` time
,`end_time` time
,`reserved_by` varchar(100)
,`purpose` text
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Structure for view `v_class_schedules_verbose`
--
DROP TABLE IF EXISTS `v_class_schedules_verbose`;

CREATE ALGORITHM=UNDEFINED DEFINER=`` SQL SECURITY DEFINER VIEW `v_class_schedules_verbose`  AS SELECT `cs`.`id` AS `id`, `cs`.`day_of_week` AS `day_of_week`, `cs`.`start_time` AS `start_time`, `cs`.`end_time` AS `end_time`, `cs`.`section` AS `section`, `t`.`teacher_name` AS `teacher`, `l`.`lab_name` AS `computer_lab_name` FROM ((`class_schedules` `cs` join `teachers` `t` on(`cs`.`teacher_id` = `t`.`teacher_id`)) join `labs` `l` on(`cs`.`lab_id` = `l`.`lab_id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_lab_reservations_verbose`
--
DROP TABLE IF EXISTS `v_lab_reservations_verbose`;

CREATE ALGORITHM=UNDEFINED DEFINER=`` SQL SECURITY DEFINER VIEW `v_lab_reservations_verbose`  AS SELECT `lr`.`id` AS `id`, `l`.`lab_name` AS `lab_name`, `lr`.`day_of_week` AS `day_of_week`, `lr`.`start_time` AS `start_time`, `lr`.`end_time` AS `end_time`, `lr`.`reserved_by` AS `reserved_by`, `lr`.`purpose` AS `purpose`, `lr`.`created_at` AS `created_at` FROM (`lab_reservations` `lr` join `labs` `l` on(`lr`.`lab_id` = `l`.`lab_id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `class_schedules`
--
ALTER TABLE `class_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_class_day` (`day_of_week`),
  ADD KEY `idx_class_time` (`start_time`,`end_time`),
  ADD KEY `idx_class_teacher` (`teacher_id`),
  ADD KEY `idx_class_lab` (`lab_id`);

--
-- Indexes for table `labs`
--
ALTER TABLE `labs`
  ADD PRIMARY KEY (`lab_id`),
  ADD UNIQUE KEY `uk_lab_name` (`lab_name`);

--
-- Indexes for table `lab_reservations`
--
ALTER TABLE `lab_reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_res_time` (`start_time`,`end_time`),
  ADD KEY `idx_res_lab` (`lab_id`);

--
-- Indexes for table `lab_schedules`
--
ALTER TABLE `lab_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_lab_day` (`lab_id`,`day_of_week`),
  ADD KEY `idx_lab_day` (`day_of_week`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`teacher_id`),
  ADD UNIQUE KEY `uk_teacher_name` (`teacher_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `class_schedules`
--
ALTER TABLE `class_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `labs`
--
ALTER TABLE `labs`
  MODIFY `lab_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `lab_reservations`
--
ALTER TABLE `lab_reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lab_schedules`
--
ALTER TABLE `lab_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `teacher_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `class_schedules`
--
ALTER TABLE `class_schedules`
  ADD CONSTRAINT `fk_class_lab` FOREIGN KEY (`lab_id`) REFERENCES `labs` (`lab_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_class_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`teacher_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `lab_reservations`
--
ALTER TABLE `lab_reservations`
  ADD CONSTRAINT `fk_res_lab` FOREIGN KEY (`lab_id`) REFERENCES `labs` (`lab_id`) ON UPDATE CASCADE;

--
-- Constraints for table `lab_schedules`
--
ALTER TABLE `lab_schedules`
  ADD CONSTRAINT `fk_lab_sched_lab` FOREIGN KEY (`lab_id`) REFERENCES `labs` (`lab_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
