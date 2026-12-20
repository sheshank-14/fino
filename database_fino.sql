-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 19, 2026 at 09:20 AM
-- Server version: 12.3.4-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u217687379_fino`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, NULL, 'Login', 'User logged in', '::1', '2026-08-13 07:35:49'),
(2, NULL, 'Logout', 'User logged out', '::1', '2026-08-13 09:28:11'),
(5, NULL, 'Logout', 'User logged out', '::1', '2026-08-13 10:14:32'),
(8, NULL, 'Login', 'User logged in', '::1', '2026-08-13 10:31:14'),
(9, NULL, 'Logout', 'User logged out', '::1', '2026-08-13 10:31:29'),
(10, NULL, 'Login', 'User logged in', '::1', '2026-08-13 10:31:39'),
(11, NULL, 'Logout', 'User logged out', '::1', '2026-08-13 10:32:26'),
(12, NULL, 'Login', 'User logged in', '::1', '2026-08-13 10:44:25'),
(13, NULL, 'Login', 'User logged in', '::1', '2026-08-14 06:29:32'),
(14, NULL, 'Logout', 'User logged out', '::1', '2026-08-14 06:29:39'),
(15, NULL, 'Login', 'User logged in', '::1', '2026-08-14 06:30:23'),
(16, NULL, 'Logout', 'User logged out', '::1', '2026-08-14 06:30:34'),
(17, NULL, 'Login', 'User logged in', '::1', '2026-08-14 06:30:55'),
(18, NULL, 'Logout', 'User logged out', '::1', '2026-08-14 06:35:08'),
(19, NULL, 'Login', 'User logged in', '::1', '2026-08-14 06:43:27'),
(20, NULL, 'Logout', 'User logged out', '::1', '2026-08-14 06:43:33'),
(21, NULL, 'Login', 'User logged in', '::1', '2026-08-14 06:43:47'),
(22, NULL, 'Logout', 'User logged out', '::1', '2026-08-14 06:48:45'),
(23, 8, 'Login', 'User logged in', '::1', '2026-08-14 07:02:07'),
(24, 8, 'Logout', 'User logged out', '::1', '2026-08-14 07:02:12'),
(25, 8, 'Login', 'User logged in', '::1', '2026-08-14 07:02:27'),
(26, 8, 'Logout', 'User logged out', '::1', '2026-08-14 07:08:01'),
(27, NULL, 'Login', 'User logged in', '::1', '2026-08-14 07:11:17'),
(28, NULL, 'Logout', 'User logged out', '::1', '2026-08-14 07:34:41'),
(29, NULL, 'Login', 'User logged in', '::1', '2026-08-14 07:41:49'),
(30, NULL, 'Logout', 'User logged out', '::1', '2026-08-14 07:41:55'),
(31, NULL, 'Login', 'User logged in', '::1', '2026-08-14 07:43:58'),
(32, NULL, 'Logout', 'User logged out', '::1', '2026-08-14 07:44:08'),
(33, NULL, 'Login', 'User logged in', '::1', '2026-08-14 07:47:31'),
(34, NULL, 'Logout', 'User logged out', '::1', '2026-08-14 07:47:34'),
(35, NULL, 'Login', 'User logged in', '::1', '2026-08-14 08:00:23'),
(36, NULL, 'Login', 'User logged in', '::1', '2026-08-18 06:53:39'),
(37, NULL, 'Logout', 'User logged out', '::1', '2026-08-18 06:54:46'),
(38, NULL, 'Login', 'User logged in', '::1', '2026-08-18 06:55:21'),
(39, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:28'),
(40, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:30'),
(41, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:32'),
(42, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:34'),
(43, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:34'),
(44, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:35'),
(45, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:35'),
(46, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:36'),
(47, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:36'),
(48, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:36'),
(49, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:36'),
(50, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:37'),
(51, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:37'),
(52, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:38'),
(53, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:39'),
(54, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:40'),
(55, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:41'),
(56, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:19:41'),
(57, NULL, 'Add Expense', 'Added expense: ₹200000', '::1', '2026-08-18 07:48:27'),
(58, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:58:28'),
(59, NULL, 'Delete Category', 'Deleted category ID: 17', '::1', '2026-08-18 07:58:53'),
(60, NULL, 'Add Category', 'Added category: grocery', '::1', '2026-08-18 07:59:05'),
(61, NULL, 'Delete Category', 'Deleted category ID: 18', '::1', '2026-08-18 07:59:15'),
(62, NULL, 'Logout', 'User logged out', '::1', '2026-08-18 08:11:29'),
(63, NULL, 'Login', 'User logged in', '::1', '2026-08-18 08:11:50'),
(64, NULL, 'Logout', 'User logged out', '::1', '2026-08-18 08:12:38'),
(65, 8, 'Login', 'User logged in', '::1', '2026-08-18 08:12:52'),
(66, 8, 'Logout', 'User logged out', '::1', '2026-08-18 08:53:37'),
(67, 8, 'Login', 'User logged in', '::1', '2026-08-18 08:53:55'),
(68, 8, 'Add Income', 'Added income: ₹50000 from salary', '::1', '2026-08-18 09:00:52'),
(69, 8, 'Add Expense', 'Added expense: ₹2000', '::1', '2026-08-18 09:01:34'),
(70, 8, 'Add Expense', 'Added expense: ₹500', '::1', '2026-08-18 09:01:55'),
(71, 8, 'Add/Update Budget', 'Budget set for category 21: ₹1000', '::1', '2026-08-18 09:03:09'),
(72, 8, 'Add Expense', 'Added expense: ₹500', '::1', '2026-08-18 09:03:40'),
(73, 8, 'Add Expense', 'Added expense: ₹500', '::1', '2026-08-18 09:05:02'),
(74, 8, 'Add Expense', 'Added expense: ₹200', '::1', '2026-08-18 09:05:24'),
(75, 8, 'Add Expense', 'Added expense: ₹2000', '::1', '2026-08-18 09:06:57'),
(76, 8, 'Add Expense', 'Added expense: ₹1000', '::1', '2026-08-18 09:07:10'),
(77, 8, 'Add Expense', 'Added expense: ₹852', '::1', '2026-08-18 09:07:19'),
(78, 8, 'Add Income', 'Added income: ₹2000 from room rent', '::1', '2026-08-18 09:08:21'),
(79, 8, 'Add Category', 'Added category: education', '::1', '2026-08-18 09:10:41'),
(80, 8, 'Delete Category', 'Deleted category ID: 25', '::1', '2026-08-18 09:10:49'),
(81, 8, 'Add Expense', 'Added expense: ₹2000', '::1', '2026-08-18 09:16:15'),
(82, 8, 'Add Income', 'Added income: ₹1000 from freelance', '::1', '2026-08-18 09:17:53'),
(83, 8, 'Add/Update Budget', 'Budget set for category 23: ₹5000', '::1', '2026-08-18 09:18:44'),
(84, 8, 'Logout', 'User logged out', '::1', '2026-08-18 09:20:39'),
(85, 9, 'Login', 'User logged in', '::1', '2026-08-18 09:22:48'),
(86, 9, 'Add Income', 'Added income: ₹20000 from salary', '::1', '2026-08-18 09:24:52'),
(87, 9, 'Add Expense', 'Added expense: ₹2000', '::1', '2026-08-18 09:25:22'),
(88, 9, 'Logout', 'User logged out', '::1', '2026-08-18 09:42:58'),
(89, 8, 'Login', 'User logged in', '::1', '2026-08-18 09:43:10'),
(90, 8, 'Login', 'User logged in', '::1', '2026-08-21 07:10:45'),
(91, 8, 'Logout', 'User logged out', '::1', '2026-08-21 11:22:14'),
(92, NULL, 'Login', 'User logged in', '::1', '2026-08-21 11:23:14'),
(93, NULL, 'Logout', 'User logged out', '::1', '2026-08-21 11:30:49'),
(94, 11, 'Login', 'User logged in', '::1', '2026-08-21 11:33:26'),
(95, 11, 'Logout', 'User logged out', '::1', '2026-08-21 11:33:56'),
(96, 12, 'Login', 'User logged in', '::1', '2026-08-21 11:34:52'),
(97, 13, 'Logout', 'User logged out', '::1', '2026-08-23 10:52:26'),
(98, 13, 'Logout', 'User logged out', '::1', '2026-08-23 10:53:13'),
(99, 13, 'Logout', 'User logged out', '::1', '2026-08-23 11:35:10'),
(100, 14, 'Logout', 'User logged out', '::1', '2026-08-23 11:40:49'),
(101, 13, 'Add Expense', 'Added expense: ₹51215', '::1', '2026-08-23 11:46:24'),
(102, 13, 'Add Income', 'Added income: ₹5000 from salary', '::1', '2026-08-23 11:46:42'),
(103, 13, 'Add Expense', 'Added expense: ₹3', '::1', '2026-08-23 11:48:34'),
(104, 13, 'Add Expense', 'Added expense: ₹3333', '::1', '2026-08-23 11:48:46'),
(105, 13, 'Add Expense', 'Added expense: ₹26.3', '::1', '2026-08-23 11:49:07'),
(106, 13, 'Add Expense', 'Added expense: ₹32525', '::1', '2026-08-23 11:49:20'),
(107, 13, 'Add Category', 'Added category: salary', '::1', '2026-08-23 14:00:16'),
(108, 13, 'Add Category', 'Added category: rent', '::1', '2026-08-23 14:00:34'),
(109, 13, 'Add/Update Budget', 'Budget for category 32 set to ₹100.01', '::1', '2026-08-23 14:15:01'),
(110, 13, 'Add Recurring', 'Added recurring: gym (₹800)', '::1', '2026-08-23 14:47:55'),
(111, 13, 'Add Recurring', 'Added recurring: Netflix (₹1200)', '::1', '2026-08-23 14:48:23'),
(112, 13, 'Toggle Recurring', 'Toggled recurring ID: 1', '::1', '2026-08-23 14:48:30'),
(113, 13, 'Add Recurring', 'Added recurring: Netflix (₹1200)', '::1', '2026-08-23 14:48:30'),
(114, 13, 'Toggle Recurring', 'Toggled recurring ID: 1', '::1', '2026-08-23 14:48:35'),
(115, 13, 'Add Recurring', 'Added recurring: Netflix (₹1200)', '::1', '2026-08-23 14:48:35'),
(116, 13, 'Delete Recurring', 'Deleted recurring ID: 1', '::1', '2026-08-23 14:48:42'),
(117, 13, 'Add Recurring', 'Added recurring: Netflix (₹1200)', '::1', '2026-08-23 14:48:42'),
(118, 13, 'Delete Recurring', 'Deleted recurring ID: 5', '::1', '2026-08-23 14:48:50'),
(119, 13, 'Add Recurring', 'Added recurring: Netflix (₹1200)', '::1', '2026-08-23 14:48:50'),
(120, 13, 'Delete Recurring', 'Deleted recurring ID: 4', '::1', '2026-08-23 14:48:53'),
(121, 13, 'Add Recurring', 'Added recurring: Netflix (₹1200)', '::1', '2026-08-23 14:48:53'),
(122, 13, 'Delete Recurring', 'Deleted recurring ID: 2', '::1', '2026-08-23 14:48:57'),
(123, 13, 'Add Recurring', 'Added recurring: Netflix (₹1200)', '::1', '2026-08-23 14:48:57'),
(124, 13, 'Add Recurring', 'Added recurring: Netflix (₹1200)', '::1', '2026-08-23 14:49:02'),
(125, 13, 'Delete Recurring', 'Deleted recurring ID: 3', '::1', '2026-08-23 14:49:07'),
(126, 13, 'Add Recurring', 'Added recurring: Netflix (₹1200)', '::1', '2026-08-23 14:49:08'),
(127, 13, 'Add Recurring', 'Added recurring: gym (₹800)', '::1', '2026-08-23 14:49:23'),
(128, 13, 'Delete Recurring', 'Deleted recurring ID: 6', '::1', '2026-08-23 14:49:38'),
(129, 13, 'Add Recurring', 'Added recurring: gym (₹800)', '::1', '2026-08-23 14:49:38'),
(130, 13, 'Add Goal', 'Added goal: save of travelling (₹50000)', '::1', '2026-08-23 14:54:48'),
(131, 13, 'Add Investment', 'Added investment: tcs (₹1200)', '::1', '2026-08-23 14:59:36'),
(132, 13, 'Add Investment', 'Added investment: tesla stock (₹3000)', '::1', '2026-08-23 15:00:22'),
(133, 13, 'Add Investment', 'Added investment: land (₹114000)', '::1', '2026-08-23 15:01:33'),
(134, 15, 'Add Income', 'Added income: ₹50000 from salary', '::1', '2026-08-24 05:57:13'),
(135, 15, 'Logout', 'User logged out', '::1', '2026-08-24 06:05:16'),
(138, NULL, 'Logout', 'User logged out', '::1', '2026-08-27 10:20:56'),
(139, 17, 'Logout', 'User logged out', '::1', '2026-08-27 10:25:12'),
(140, 18, 'Add Wallet', 'Added wallet: cash', '::1', '2026-08-30 06:04:35'),
(141, 18, 'Add Expense', 'Added expense: ₹500', '::1', '2026-08-30 06:04:59'),
(142, 18, 'Add Income', 'Added income: ₹10000 from salary', '::1', '2026-08-30 06:13:16'),
(143, 18, 'Add Income', 'Added income: ₹20000 from salary', '::1', '2026-08-30 06:14:31'),
(144, 18, 'Add Recurring', 'Added recurring: gym (₹800)', '::1', '2026-08-30 06:18:56'),
(145, 18, 'Add Goal', 'Added goal: save for vacation (₹10000)', '::1', '2026-08-30 06:21:19'),
(146, 18, 'Add Investment', 'Added investment: real estate (₹100000)', '::1', '2026-08-30 06:22:29'),
(147, 9, 'Logout', 'User logged out', '::1', '2026-08-30 10:53:30'),
(148, 13, 'Logout', 'User logged out', '::1', '2026-08-30 11:12:10'),
(149, NULL, 'Logout', 'User logged out', '::1', '2026-09-01 07:59:49'),
(150, NULL, 'Logout', 'User logged out', '::1', '2026-09-01 08:03:45'),
(151, 19, 'Logout', 'User logged out', '::1', '2026-09-01 08:06:06');

-- --------------------------------------------------------

--
-- Table structure for table `budgets`
--

CREATE TABLE `budgets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `monthly_limit` decimal(10,2) NOT NULL,
  `month` varchar(7) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `budgets`
--

INSERT INTO `budgets` (`id`, `user_id`, `category_id`, `monthly_limit`, `month`, `created_at`) VALUES
(1, 8, 21, 1000.00, '2026-08', '2026-08-18 09:03:09'),
(2, 8, 23, 5000.00, '2026-08', '2026-08-18 09:18:44'),
(3, 13, 32, 100.01, '2026-08', '2026-08-23 14:15:01');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `type` enum('expense','income') DEFAULT 'expense',
  `color` varchar(7) DEFAULT '#6c5ce7'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `user_id`, `name`, `created_at`, `type`, `color`) VALUES
(1, 1, 'Food & Dining', '2026-08-18 07:40:20', 'expense', '#6c5ce7'),
(2, 1, 'Transportation', '2026-08-18 07:40:20', 'expense', '#6c5ce7'),
(3, 1, 'Shopping', '2026-08-18 07:40:20', 'expense', '#6c5ce7'),
(4, 1, 'Bills & Utilities', '2026-08-18 07:40:20', 'expense', '#6c5ce7'),
(5, 1, 'Entertainment', '2026-08-18 07:40:20', 'expense', '#6c5ce7'),
(6, 1, 'Health', '2026-08-18 07:40:20', 'expense', '#6c5ce7'),
(7, 1, 'Education', '2026-08-18 07:40:20', 'expense', '#6c5ce7'),
(8, 1, 'Other', '2026-08-18 07:40:20', 'expense', '#6c5ce7'),
(19, 8, 'Food & Dining', '2026-08-18 09:01:12', 'expense', '#6c5ce7'),
(20, 8, 'Bills & Utilities', '2026-08-18 09:01:12', 'expense', '#6c5ce7'),
(21, 8, 'Entertainment', '2026-08-18 09:01:12', 'expense', '#6c5ce7'),
(22, 8, 'Health', '2026-08-18 09:01:12', 'expense', '#6c5ce7'),
(23, 8, 'Education', '2026-08-18 09:01:12', 'expense', '#6c5ce7'),
(24, 8, 'Other', '2026-08-18 09:01:12', 'expense', '#6c5ce7'),
(26, 9, 'Food & Dining', '2026-08-18 09:23:43', 'expense', '#6c5ce7'),
(27, 9, 'Bills & Utilities', '2026-08-18 09:23:43', 'expense', '#6c5ce7'),
(28, 9, 'Entertainment', '2026-08-18 09:23:43', 'expense', '#6c5ce7'),
(29, 9, 'Health', '2026-08-18 09:23:43', 'expense', '#6c5ce7'),
(30, 9, 'Education', '2026-08-18 09:23:43', 'expense', '#6c5ce7'),
(31, 9, 'Other', '2026-08-18 09:23:43', 'expense', '#6c5ce7'),
(32, 13, 'Food & Dining', '2026-08-23 10:52:02', 'expense', '#6c5ce7'),
(33, 13, 'Bills & Utilities', '2026-08-23 10:52:02', 'expense', '#6c5ce7'),
(34, 13, 'Entertainment', '2026-08-23 10:52:02', 'expense', '#6c5ce7'),
(35, 13, 'Health', '2026-08-23 10:52:02', 'expense', '#6c5ce7'),
(36, 13, 'Education', '2026-08-23 10:52:02', 'expense', '#6c5ce7'),
(37, 13, 'Other', '2026-08-23 10:52:02', 'expense', '#6c5ce7'),
(38, 13, 'salary', '2026-08-23 14:00:16', 'income', '#e17055'),
(39, 13, 'rent', '2026-08-23 14:00:34', 'expense', '#2c3e50'),
(40, 15, 'Food & Dining', '2026-08-24 05:56:13', 'expense', '#6c5ce7'),
(41, 15, 'Transportation', '2026-08-24 05:56:13', 'expense', '#6c5ce7'),
(42, 15, 'Shopping', '2026-08-24 05:56:13', 'expense', '#6c5ce7'),
(43, 15, 'Bills & Utilities', '2026-08-24 05:56:13', 'expense', '#6c5ce7'),
(44, 15, 'Entertainment', '2026-08-24 05:56:13', 'expense', '#6c5ce7'),
(45, 15, 'Health', '2026-08-24 05:56:13', 'expense', '#6c5ce7'),
(46, 15, 'Education', '2026-08-24 05:56:13', 'expense', '#6c5ce7'),
(47, 15, 'Other', '2026-08-24 05:56:13', 'expense', '#6c5ce7'),
(48, 16, 'Food & Dining', '2026-08-24 06:20:42', 'expense', '#6c5ce7'),
(49, 16, 'Transportation', '2026-08-24 06:20:42', 'expense', '#6c5ce7'),
(50, 16, 'Shopping', '2026-08-24 06:20:42', 'expense', '#6c5ce7'),
(51, 16, 'Bills & Utilities', '2026-08-24 06:20:42', 'expense', '#6c5ce7'),
(52, 16, 'Entertainment', '2026-08-24 06:20:42', 'expense', '#6c5ce7'),
(53, 16, 'Health', '2026-08-24 06:20:42', 'expense', '#6c5ce7'),
(54, 16, 'Education', '2026-08-24 06:20:42', 'expense', '#6c5ce7'),
(55, 16, 'Other', '2026-08-24 06:20:42', 'expense', '#6c5ce7'),
(56, 18, 'Food & Dining', '2026-08-30 06:03:14', 'expense', '#6c5ce7'),
(57, 18, 'Transportation', '2026-08-30 06:03:14', 'expense', '#6c5ce7'),
(58, 18, 'Shopping', '2026-08-30 06:03:14', 'expense', '#6c5ce7'),
(59, 18, 'Bills & Utilities', '2026-08-30 06:03:14', 'expense', '#6c5ce7'),
(60, 18, 'Entertainment', '2026-08-30 06:03:14', 'expense', '#6c5ce7'),
(61, 18, 'Health', '2026-08-30 06:03:14', 'expense', '#6c5ce7'),
(62, 18, 'Education', '2026-08-30 06:03:14', 'expense', '#6c5ce7'),
(63, 18, 'Other', '2026-08-30 06:03:14', 'expense', '#6c5ce7');

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expense_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `wallet_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `user_id`, `category_id`, `amount`, `expense_date`, `description`, `created_at`, `updated_at`, `wallet_id`) VALUES
(2, 8, 19, 2000.00, '2026-08-18', '', '2026-08-18 09:01:34', '2026-08-18 09:01:34', NULL),
(3, 8, 22, 500.00, '2026-08-16', '', '2026-08-18 09:01:55', '2026-08-18 09:01:55', NULL),
(4, 8, 21, 500.00, '2026-08-18', '', '2026-08-18 09:03:40', '2026-08-18 09:03:40', NULL),
(5, 8, 21, 500.00, '2026-08-18', '', '2026-08-18 09:05:02', '2026-08-18 09:05:02', NULL),
(6, 8, 21, 200.00, '2026-08-18', '', '2026-08-18 09:05:24', '2026-08-18 09:05:24', NULL),
(7, 8, 20, 2000.00, '2026-08-18', '', '2026-08-18 09:06:57', '2026-08-18 09:06:57', NULL),
(8, 8, 23, 1000.00, '2026-08-18', '', '2026-08-18 09:07:10', '2026-08-18 09:07:10', NULL),
(9, 8, 24, 852.00, '2026-08-18', '', '2026-08-18 09:07:19', '2026-08-18 09:07:19', NULL),
(10, 8, 19, 2000.00, '2026-08-18', 'with friends', '2026-08-18 09:16:15', '2026-08-18 09:16:15', NULL),
(11, 9, 29, 2000.00, '2026-08-18', '', '2026-08-18 09:25:22', '2026-08-18 09:25:22', NULL),
(12, 1, 1, 450.00, '2026-08-18', 'Lunch at restaurant', '2026-08-18 09:31:20', '2026-08-18 09:31:20', NULL),
(13, 1, 2, 200.00, '2026-08-17', 'Cab ride', '2026-08-18 09:31:20', '2026-08-18 09:31:20', NULL),
(14, 1, 3, 1500.00, '2026-08-16', 'New shoes', '2026-08-18 09:31:20', '2026-08-18 09:31:20', NULL),
(15, 1, 4, 3500.00, '2026-08-15', 'Electricity bill', '2026-08-18 09:31:20', '2026-08-18 09:31:20', NULL),
(16, 1, 5, 800.00, '2026-08-14', 'Movie tickets', '2026-08-18 09:31:20', '2026-08-18 09:31:20', NULL),
(17, 1, 6, 1200.00, '2026-08-13', 'Doctor visit', '2026-08-18 09:31:20', '2026-08-18 09:31:20', NULL),
(18, 1, 7, 5000.00, '2026-08-12', 'Course enrollment', '2026-08-18 09:31:20', '2026-08-18 09:31:20', NULL),
(19, 1, 8, 300.00, '2026-08-11', 'Miscellaneous items', '2026-08-18 09:31:20', '2026-08-18 09:31:20', NULL),
(20, 13, 33, 51215.00, '2026-08-23', '', '2026-08-23 11:46:24', '2026-08-23 11:46:24', NULL),
(21, 13, 34, 3.00, '2026-08-23', '', '2026-08-23 11:48:34', '2026-08-23 11:48:34', NULL),
(22, 13, 34, 3333.00, '2026-08-23', '', '2026-08-23 11:48:46', '2026-08-23 11:48:46', NULL),
(23, 13, 35, 26.30, '2026-08-23', '', '2026-08-23 11:49:07', '2026-08-23 11:49:07', NULL),
(24, 13, 37, 32525.00, '2026-08-23', '', '2026-08-23 11:49:20', '2026-08-23 11:49:20', NULL),
(25, 18, 59, 500.00, '2026-08-30', '', '2026-08-30 06:04:59', '2026-08-30 06:04:59', 8);

-- --------------------------------------------------------

--
-- Table structure for table `goals`
--

CREATE TABLE `goals` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `target_amount` decimal(10,2) NOT NULL,
  `current_amount` decimal(10,2) DEFAULT 0.00,
  `target_date` date NOT NULL,
  `category` enum('savings','debt','investment','travel','education','other') DEFAULT 'other',
  `priority` enum('low','medium','high') DEFAULT 'medium',
  `is_completed` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `goals`
--

INSERT INTO `goals` (`id`, `user_id`, `name`, `description`, `target_amount`, `current_amount`, `target_date`, `category`, `priority`, `is_completed`, `created_at`, `updated_at`) VALUES
(1, 13, 'save of travelling', '', 50000.00, 2000.00, '2026-11-23', 'travel', 'medium', 0, '2026-08-23 14:54:48', '2026-08-23 14:54:48'),
(2, 18, 'save for vacation', '', 10000.00, 50000.00, '2026-11-30', 'savings', 'medium', 0, '2026-08-30 06:21:19', '2026-08-30 06:21:19');

-- --------------------------------------------------------

--
-- Table structure for table `income`
--

CREATE TABLE `income` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `source` varchar(100) NOT NULL,
  `date` date NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `wallet_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `income`
--

INSERT INTO `income` (`id`, `user_id`, `amount`, `source`, `date`, `description`, `created_at`, `wallet_id`) VALUES
(1, 8, 50000.00, 'salary', '2026-08-18', '', '2026-08-18 09:00:52', NULL),
(2, 8, 2000.00, 'room rent', '2026-08-16', '', '2026-08-18 09:08:21', NULL),
(3, 8, 1000.00, 'freelance', '2026-08-14', '', '2026-08-18 09:17:53', NULL),
(4, 9, 20000.00, 'salary', '2026-08-18', '', '2026-08-18 09:24:52', NULL),
(5, 13, 5000.00, 'salary', '2026-08-23', '', '2026-08-23 11:46:42', NULL),
(6, 15, 50000.00, 'salary', '2026-08-24', '', '2026-08-24 05:57:13', NULL),
(7, 18, 10000.00, 'salary', '2026-08-30', '', '2026-08-30 06:13:16', NULL),
(8, 18, 20000.00, 'salary', '2026-08-30', '', '2026-08-30 06:14:31', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `investments`
--

CREATE TABLE `investments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('stocks','bonds','mutual_funds','real_estate','crypto','other') DEFAULT 'other',
  `amount_invested` decimal(10,2) NOT NULL,
  `current_value` decimal(10,2) DEFAULT 0.00,
  `purchase_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `investments`
--

INSERT INTO `investments` (`id`, `user_id`, `name`, `type`, `amount_invested`, `current_value`, `purchase_date`, `description`, `created_at`, `updated_at`) VALUES
(1, 13, 'tcs', 'stocks', 1200.00, 600.00, '2026-08-23', '', '2026-08-23 14:59:36', '2026-08-23 14:59:36'),
(2, 13, 'tesla stock', 'stocks', 3000.00, 2000.00, '2026-08-23', '', '2026-08-23 15:00:22', '2026-08-23 15:00:22'),
(3, 13, 'land', 'real_estate', 114000.00, 20000.00, '2026-08-23', '', '2026-08-23 15:01:33', '2026-08-23 15:01:33'),
(4, 18, 'real estate', 'other', 100000.00, 300000.00, '2026-08-30', '', '2026-08-30 06:22:29', '2026-08-30 06:22:29');

-- --------------------------------------------------------

--
-- Table structure for table `otp_verifications`
--

CREATE TABLE `otp_verifications` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `otp` varchar(6) NOT NULL,
  `purpose` enum('registration','login','password_reset') DEFAULT 'registration',
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `otp_verifications`
--

INSERT INTO `otp_verifications` (`id`, `email`, `otp`, `purpose`, `expires_at`, `is_verified`, `created_at`) VALUES
(4, 'sheshankpatil14@gmail.com', '643583', 'registration', '2026-08-23 06:39:53', 0, '2026-08-23 10:04:53'),
(8, 'sheshankdugale14@gmail.com', '581644', 'registration', '2026-08-23 10:51:28', 1, '2026-08-23 10:50:29'),
(16, 'labeedshaikh121@gmail.com', '809934', 'registration', '2026-08-23 11:40:12', 1, '2026-08-23 11:38:55'),
(18, 'srujanvilayatkar861@gmail.com', '879894', 'registration', '2026-08-24 05:55:03', 1, '2026-08-24 05:54:39'),
(19, 'sheshankdugale0@gmail.com', '953018', 'registration', '2026-08-24 06:07:29', 1, '2026-08-24 06:07:10'),
(21, 'wajef63646@prodbits.com', '319587', 'registration', '2026-08-27 10:24:39', 1, '2026-08-27 10:23:56'),
(22, 'avirajaviraj9860@gmail.com', '441135', 'registration', '2026-08-30 06:02:37', 1, '2026-08-30 06:01:58'),
(23, 'sh@gmail.com', '797766', 'registration', '2026-08-30 13:02:56', 0, '2026-08-30 10:59:13'),
(28, 'sheshankdugale14@gmail.com', '533768', 'login', '2026-09-01 10:05:00', 0, '2026-09-01 07:59:59'),
(29, 'ibitwarvikas08@gmail.com', '968236', 'registration', '2026-09-01 08:05:34', 1, '2026-09-01 08:04:48');

-- --------------------------------------------------------

--
-- Table structure for table `recurring_expenses`
--

CREATE TABLE `recurring_expenses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category_id` int(11) NOT NULL,
  `wallet_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `frequency` enum('daily','weekly','monthly','quarterly','yearly') DEFAULT 'monthly',
  `start_date` date NOT NULL,
  `next_due_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `recurring_expenses`
--

INSERT INTO `recurring_expenses` (`id`, `user_id`, `name`, `category_id`, `wallet_id`, `amount`, `frequency`, `start_date`, `next_due_date`, `end_date`, `is_active`, `description`, `created_at`, `updated_at`) VALUES
(7, 13, 'Netflix', 34, 6, 1200.00, 'monthly', '2026-08-23', '2026-08-23', '0000-00-00', 1, '', '2026-08-23 14:48:53', '2026-08-23 14:48:53'),
(8, 13, 'Netflix', 34, 6, 1200.00, 'monthly', '2026-08-23', '2026-08-23', '0000-00-00', 1, '', '2026-08-23 14:48:57', '2026-08-23 14:48:57'),
(9, 13, 'Netflix', 34, 6, 1200.00, 'monthly', '2026-08-23', '2026-08-23', '0000-00-00', 1, '', '2026-08-23 14:49:02', '2026-08-23 14:49:02'),
(10, 13, 'Netflix', 34, 6, 1200.00, 'monthly', '2026-08-23', '2026-08-23', '0000-00-00', 1, '', '2026-08-23 14:49:08', '2026-08-23 14:49:08'),
(11, 13, 'gym', 35, 6, 800.00, 'monthly', '2026-08-23', '2026-08-23', '0000-00-00', 1, '', '2026-08-23 14:49:23', '2026-08-23 14:49:23'),
(12, 13, 'gym', 35, 6, 800.00, 'monthly', '2026-08-23', '2026-08-23', '0000-00-00', 1, '', '2026-08-23 14:49:38', '2026-08-23 14:49:38'),
(13, 18, 'gym', 61, 8, 800.00, 'monthly', '2026-08-30', '2026-08-30', '2026-09-03', 1, '', '2026-08-30 06:18:56', '2026-08-30 06:18:56');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `last_ip` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `role`, `created_at`, `last_login`, `last_ip`) VALUES
(1, 'Admin', 'admin@finocrete.com', '', '$2y$10$JIVZg/VscgxYP37n0sUgheg/Vd1p5Px1PZFLQFbZnB7F8vKx2ka5.', 'admin', '2026-08-12 10:24:24', NULL, NULL),
(8, 'omkar', 'omkar@gmail.com', '9022163957', '$2y$10$S8MrgjzHu68pWe9Chh19pO6U4qAko3F3QhQn8/VcxESXYBDkFMN1.', 'user', '2026-08-14 07:02:07', NULL, NULL),
(9, 'sheshank', 'sheshankdugale@gmail.com', '9022163957', '$2y$10$cDnhqnY3VTnWTkiGaLFWMuY0br9WQgk82C5SSWsfrwAetIiRgtQhi', 'user', '2026-08-18 09:22:48', NULL, NULL),
(11, 'aviraj', 'avirajnavsagre@gmail.com', '5653256332', '$2y$10$8DkHCOHRy5eFj/AULHYcEedL/QhlY3M4EAOsf5B8v50A.ArWLyFYe', 'user', '2026-08-21 11:33:25', NULL, NULL),
(12, 'dugale', 'dugalepatil286@gmail.com', '9022163957', '$2y$10$zQ2WHWTLD8l9wgoxQ0b9xOZb1yatOjnF.C8y.7t5pqhfxpT2kW9Q2', 'user', '2026-08-21 11:34:52', NULL, NULL),
(13, 'sheshank', 'sheshankdugale14@gmail.com', '9022163957', '$2y$10$2tu9nwFF92cEQ/Wj4vS7uO2XzWCGu8zwUtxxd58pHM5TmpxMd/ISK', 'user', '2026-08-23 10:51:28', NULL, NULL),
(14, 'labbeb', 'labeedshaikh121@gmail.com', '9022163957', '$2y$10$3V1OZCyTDqXsIvLI.gbkNeslpk8wSWo96z4z6G92j0gIhTd8AyA1u', 'user', '2026-08-23 11:40:12', NULL, NULL),
(15, 'srujan', 'srujanvilayatkar861@gmail.com', '9022163957', '$2y$10$6zvY0izN03xkD.nxWzW.uO.RSGGDdNJ8C/nLbRQd9kqoLF5QNAQoa', 'user', '2026-08-24 05:55:03', NULL, NULL),
(16, 'sheshank', 'sheshankdugale0@gmail.com', '8055960918', '$2y$10$l.Gor4HInRlDru8kLkTZNu888Yr6LhCy/4CZjpcdtdLBJq2FGaOdO', 'user', '2026-08-24 06:07:29', NULL, NULL),
(17, 'abc', 'wajef63646@prodbits.com', '9022163957', '$2y$10$3gBYcJ9yEGqGhcG7MbHI0etomGK6Yg0ojRCYjCHmVYCz.cUEuvmW2', 'user', '2026-08-27 10:24:39', NULL, NULL),
(18, 'sheshank', 'avirajaviraj9860@gmail.com', '8055960918', '$2y$10$epsHmsEpDZqUF3zEG/31EOr6SSwwYN8ukPOtLNEE6zPn6BLzfct5G', 'user', '2026-08-30 06:02:37', NULL, NULL),
(19, 'sheshank', 'ibitwarvikas08@gmail.com', '5653256332', '$2y$10$foVPlNnqNezywQibiOr6AOVs3VoF97b8dST0yR.ufmYX3pWzG.vwm', 'user', '2026-09-01 08:05:34', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `wallets`
--

CREATE TABLE `wallets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `type` varchar(20) DEFAULT 'cash',
  `balance` decimal(10,2) DEFAULT 0.00,
  `currency` varchar(10) DEFAULT 'INR',
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallets`
--

INSERT INTO `wallets` (`id`, `user_id`, `name`, `type`, `balance`, `currency`, `is_default`, `created_at`) VALUES
(1, 1, 'Default', 'cash', 0.00, 'INR', 1, '2026-08-23 14:23:08'),
(2, 11, 'Default', 'cash', 0.00, 'INR', 1, '2026-08-23 14:23:08'),
(3, 12, 'Default', 'cash', 0.00, 'INR', 1, '2026-08-23 14:23:08'),
(4, 14, 'Default', 'cash', 0.00, 'INR', 1, '2026-08-23 14:23:08'),
(5, 8, 'Default', 'cash', 0.00, 'INR', 1, '2026-08-23 14:23:08'),
(6, 13, 'Default', 'cash', 0.00, 'INR', 1, '2026-08-23 14:23:08'),
(7, 9, 'Default', 'cash', 0.00, 'INR', 1, '2026-08-23 14:23:08'),
(8, 18, 'cash', 'cash', 1000.00, 'INR', 0, '2026-08-30 06:04:35');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `budgets`
--
ALTER TABLE `budgets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_budget` (`user_id`,`category_id`,`month`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `wallet_id` (`wallet_id`);

--
-- Indexes for table `goals`
--
ALTER TABLE `goals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_goals_user` (`user_id`),
  ADD KEY `idx_goals_completed` (`is_completed`),
  ADD KEY `idx_goals_target_date` (`target_date`);

--
-- Indexes for table `income`
--
ALTER TABLE `income`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `wallet_id` (`wallet_id`);

--
-- Indexes for table `investments`
--
ALTER TABLE `investments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_investments_user` (`user_id`),
  ADD KEY `idx_investments_type` (`type`);

--
-- Indexes for table `otp_verifications`
--
ALTER TABLE `otp_verifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_otp` (`otp`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `recurring_expenses`
--
ALTER TABLE `recurring_expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `wallet_id` (`wallet_id`),
  ADD KEY `idx_recurring_user` (`user_id`),
  ADD KEY `idx_recurring_next_due` (`next_due_date`),
  ADD KEY `idx_recurring_active` (`is_active`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wallets`
--
ALTER TABLE `wallets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=152;

--
-- AUTO_INCREMENT for table `budgets`
--
ALTER TABLE `budgets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `goals`
--
ALTER TABLE `goals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `income`
--
ALTER TABLE `income`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `investments`
--
ALTER TABLE `investments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `otp_verifications`
--
ALTER TABLE `otp_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `recurring_expenses`
--
ALTER TABLE `recurring_expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `wallets`
--
ALTER TABLE `wallets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `budgets`
--
ALTER TABLE `budgets`
  ADD CONSTRAINT `budgets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `budgets_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `expenses_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `expenses_ibfk_3` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `goals`
--
ALTER TABLE `goals`
  ADD CONSTRAINT `goals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `income`
--
ALTER TABLE `income`
  ADD CONSTRAINT `income_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `income_ibfk_2` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `investments`
--
ALTER TABLE `investments`
  ADD CONSTRAINT `investments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `recurring_expenses`
--
ALTER TABLE `recurring_expenses`
  ADD CONSTRAINT `recurring_expenses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `recurring_expenses_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `recurring_expenses_ibfk_3` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `wallets`
--
ALTER TABLE `wallets`
  ADD CONSTRAINT `wallets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
