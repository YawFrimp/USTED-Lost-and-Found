-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 06, 2026 at 02:41 AM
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
-- Database: `usted_lost_found`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`) VALUES
(1001, 'Electronics', 'Phones, laptops and electronic devices'),
(1002, 'Documents', 'Student ID cards and certificates'),
(1003, 'Bags', 'School bags and handbags'),
(1004, 'Clothing', 'Clothes and footwear'),
(1005, 'Accessories', 'Watches, jewellery and keys'),
(1007, 'Sports and Games', 'Footballs, sports shoes and other sporting accessories.'),
(1010, 'Others', 'Other personal belongings');

-- --------------------------------------------------------

--
-- Table structure for table `claims`
--

CREATE TABLE `claims` (
  `claim_id` int(11) NOT NULL,
  `found_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `claim_description` text NOT NULL,
  `claim_date` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `claims`
--

INSERT INTO `claims` (`claim_id`, `found_id`, `user_id`, `claim_description`, `claim_date`, `status`) VALUES
(1, 1, 2, 'Silver Color', '2026-11-24 15:07:06', 'rejected'),
(2, 2, 3, 'Brown Wallet', '2026-11-25 00:48:25', 'approved'),
(3, 3, 4, 'GHS 1,500.00', '2026-11-27 21:50:22', 'approved'),
(4, 3, 3, 'GHS 500.00', '2026-11-27 22:42:12', 'rejected'),
(5, 1, 7, 'Ash Color', '2026-11-28 18:44:49', 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `found`
--

CREATE TABLE `found` (
  `found_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(150) NOT NULL,
  `date_found` date NOT NULL,
  `image` varchar(255) NOT NULL,
  `status` enum('available','claimed','returned') NOT NULL DEFAULT 'available',
  `date_reported` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `found`
--

INSERT INTO `found` (`found_id`, `user_id`, `category_id`, `item_name`, `description`, `location`, `date_found`, `image`, `status`, `date_reported`) VALUES
(1, 1, 1001, 'HP Lptop', 'Silver Color', 'ROB Room 20', '2026-11-24', '', 'available', '2026-11-24 13:37:49'),
(2, 2, 1010, 'Wallet', 'Brown Wallet', 'Library', '2026-11-12', '', 'claimed', '2026-11-24 15:06:00'),
(3, 5, 1010, 'Money', 'Amount of GHS 1,500.00', 'New Auditorium', '2026-11-27', '', 'claimed', '2026-11-27 21:47:30');

-- --------------------------------------------------------

--
-- Table structure for table `lost_items`
--

CREATE TABLE `lost_items` (
  `lost_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(150) NOT NULL,
  `date_lost` date NOT NULL,
  `image` varchar(255) NOT NULL,
  `status` enum('open','matched','recovered','closed') NOT NULL DEFAULT 'open',
  `date_reported` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lost_items`
--

INSERT INTO `lost_items` (`lost_id`, `user_id`, `category_id`, `item_name`, `description`, `location`, `date_lost`, `image`, `status`, `date_reported`) VALUES
(2, 1, 1001, 'HP Lptop', 'Silver Color', 'ROB Room 20', '2026-11-24', '', 'open', '2026-11-24 13:26:05'),
(3, 2, 1010, 'Wallet', 'Brown Wallet', 'Library', '2026-11-11', '', 'open', '2026-11-24 15:04:39'),
(4, 6, 1002, 'Handout', 'System Engineering (Kofi Manu)', 'ESA TF 2', '2026-11-27', '', 'open', '2026-11-28 18:18:43');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('unread','read') NOT NULL DEFAULT 'unread'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `message`, `date_created`, `status`) VALUES
(1, 1, 'This is a test notification.', '2026-11-24 22:37:14', 'read'),
(2, 1, 'This is a test notification.', '2026-11-24 23:02:52', 'read'),
(3, 1, 'This is a test notification.', '2026-11-24 23:29:57', 'read'),
(4, 2, 'Someone has submitted a claim for your reported found item: Wallet. Please check your claims for further details.', '2026-11-25 00:48:25', 'read'),
(5, 3, 'Your claim for Wallet has been approved. Please contact the administrator for further information.', '2026-11-25 00:53:14', 'unread'),
(6, 2, 'Your claim for HP Lptop has been rejected. Please contact the administrator if you need clarification.', '2026-11-25 00:53:56', 'read'),
(7, 5, 'Someone has submitted a claim for your reported found item: Money. Please check your claims for further details.', '2026-11-27 21:50:22', 'unread'),
(8, 5, 'Someone has submitted a claim for your reported found item: Money. Please check your claims for further details.', '2026-11-27 22:42:12', 'unread'),
(9, 3, 'Your claim for Money has been rejected. Please contact the administrator if you need clarification.', '2026-11-27 23:03:44', 'unread'),
(10, 4, 'Your claim for Money has been approved. Please contact the administrator for further information.', '2026-11-27 23:03:54', 'unread'),
(11, 1, 'Someone has submitted a claim for your reported found item: HP Lptop. Please check your claims for further details.', '2026-11-28 18:44:49', 'read');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` int(20) NOT NULL,
  `role` enum('student','staff','admin') NOT NULL DEFAULT 'student',
  `date_registered` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `phone`, `role`, `date_registered`) VALUES
(1, 'Yaw Antwi', 'yaw@gmail.com', '$2y$10$uO6wxdxMc2NksNtAXI4l6eLZGlx0Q4FZo5KLTQyU4Ax6y4WymLgm2', 1111111111, 'admin', '2026-11-23 12:39:47'),
(2, 'Kwadwo Kyereh', 'kk@yahoo.com', '$2y$10$7mx55HGN2giqapTEjIBhmePN1QO20ri2Yy7j2ndbk9CuORN5E1G.q', 200011122, 'student', '2026-11-24 14:53:30'),
(3, 'Esi Yaa', 'esi@yahoo.com', '$2y$10$GL03klwM9R6h.QH/1cZcB.T4ruTOeRxZm8oS9G7UzA1QifpTfLe1.', 241111100, 'staff', '2026-11-25 00:45:12'),
(4, 'E.Y. Frimpong', 'yawfrimpong@outlook.com', '$2y$10$6l.Q95vXhTK1kDY9e2/6JuHU1mBvO4UWoDHNrWiksvXxXG8DXQxNW', 245482111, 'staff', '2026-11-27 21:42:41'),
(5, 'E.Y. Frimpong', 'yawfrimpong96@outlook.com', '$2y$10$KnZzwACQj3rS276s8m0t4ekDdfJkjxVGhDTzF1bbRVXtUoYrL8W4e', 0, 'student', '2026-11-27 21:44:22'),
(6, 'Kofi Manu', 'kofi@gmail.com', '$2y$10$4SqQZBLkm6WtVCOSY8ZZDOc2EH5iPMqyEFUT4alJHjAnjy6rVFuou', 245555111, 'student', '2026-11-28 18:15:34'),
(7, 'Eunice Boatemaa', 'eunice@gmail.com', '$2y$10$EAHvQigNHPPMaHTwkwunqeEStUFBsTkPbUoYwDSM8g/Ntm8zWGMjq', 502345678, 'student', '2026-11-28 18:42:50');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `claims`
--
ALTER TABLE `claims`
  ADD PRIMARY KEY (`claim_id`),
  ADD KEY `found_claims` (`found_id`),
  ADD KEY `user_claims` (`user_id`);

--
-- Indexes for table `found`
--
ALTER TABLE `found`
  ADD PRIMARY KEY (`found_id`),
  ADD KEY `user_found` (`user_id`),
  ADD KEY `cat_found` (`category_id`);

--
-- Indexes for table `lost_items`
--
ALTER TABLE `lost_items`
  ADD PRIMARY KEY (`lost_id`),
  ADD KEY `user_lost` (`user_id`),
  ADD KEY `cat_lost` (`category_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_notif` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1011;

--
-- AUTO_INCREMENT for table `claims`
--
ALTER TABLE `claims`
  MODIFY `claim_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `found`
--
ALTER TABLE `found`
  MODIFY `found_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `lost_items`
--
ALTER TABLE `lost_items`
  MODIFY `lost_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
