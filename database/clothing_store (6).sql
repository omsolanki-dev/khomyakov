-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 13, 2026 at 06:53 AM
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
-- Database: `clothing_store`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `size` varchar(10) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `size`, `created_at`) VALUES
(10, 7, 6, 1, NULL, '2026-01-12 07:48:11'),
(16, 10, 6, 1, 'XL', '2026-01-26 07:58:36'),
(48, 3, 7, 1, NULL, '2026-02-09 09:58:24'),
(51, 3, 10, 1, 'XXL', '2026-02-09 12:51:15'),
(54, 4, 10, 2, 'XXL', '2026-02-12 06:40:03'),
(56, 11, 7, 1, NULL, '2026-02-12 06:45:28');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `status` enum('read','unread','replied') DEFAULT 'unread',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `subject`, `message`, `status`, `created_at`) VALUES
(1, 'om solanki', 'om@gmail.com', 'i facing issue in login', 'can you mail me link for reset the password', 'read', '2026-01-26 12:43:21'),
(2, 'rohan', 'rohanvadsara255@gmail.com', 'Contact Inquiry', 'We have an issue of fit. Can\r\n you direct me to solve up', 'read', '2026-02-05 12:30:27'),
(3, 'rohan', 'rohanvadsara255@gmail.com', 'Contact Inquiry', 'super cool website I have ever seen.', 'read', '2026-02-06 12:02:16');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `username` varchar(255) NOT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lookbook_images`
--

CREATE TABLE `lookbook_images` (
  `id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lookbook_images`
--

INSERT INTO `lookbook_images` (`id`, `image_path`, `display_order`, `created_at`) VALUES
(1, 'uploads/lookbook/698da30c92383.jpeg', 1, '2026-02-12 09:53:16'),
(2, 'uploads/lookbook/698da3893cdc0.png', 2, '2026-02-12 09:55:21'),
(3, 'uploads/lookbook/698da3a315f84.jpeg', 3, '2026-02-12 09:55:47'),
(4, 'uploads/lookbook/698da3a316e9c.jpg', 4, '2026-02-12 09:55:47'),
(5, 'uploads/lookbook/698da3a317ccb.png', 5, '2026-02-12 09:55:47'),
(6, 'uploads/lookbook/698da3a31909f.png', 6, '2026-02-12 09:55:47'),
(7, 'uploads/lookbook/698da3d446dcc.jpeg', 7, '2026-02-12 09:56:36');

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_campaigns`
--

CREATE TABLE `newsletter_campaigns` (
  `id` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sent_count` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `newsletter_campaigns`
--

INSERT INTO `newsletter_campaigns` (`id`, `subject`, `content`, `sent_at`, `sent_count`, `created_by`) VALUES
(1, 'our  new stock is updated', 'soon you can see the  new stock on khomyakov.com', '2026-01-09 11:08:17', 0, 3),
(2, 'our  new stock is updated', 'STAY TUNED FOR NEW STOCK \n@KHOMYAKOV.COM', '2026-01-09 11:11:11', 2, 3),
(3, 'our  new stock is updated', 'stay tunes with us \n@khomyakov.com', '2026-01-09 11:14:49', 0, 3),
(4, 'our  new stock is updated', 'stay tuneed', '2026-01-09 11:18:42', 0, 3),
(5, 'our  new stock is updated', 'stay tuneed', '2026-01-09 11:20:16', 0, 3),
(6, 'our  new stock is updated', 'stay tuneed', '2026-01-09 11:23:36', 0, 3),
(7, 'our  new stock is updated', 'stay tuned', '2026-01-09 11:24:46', 0, 3),
(8, 'our  new stock is updated', 'stay tuned', '2026-01-09 11:26:40', 0, 3),
(9, 'our  new stock is updated', 'stay tuned', '2026-01-09 11:34:25', 3, 3),
(10, 'our  new stock is updated', 'hellllllolooooo guysssss', '2026-01-26 12:10:20', 3, 3),
(11, 'our  new stock is updated', 'bye guys', '2026-01-26 12:14:54', 3, 3),
(12, 'our  new stock is updated', 'bye guys', '2026-01-26 12:15:27', 3, 3),
(13, 'we are open now', 'summer collection out now\r\n', '2026-02-06 12:14:37', 4, 3),
(14, 'dhjbejfe', 'kfjefe', '2026-02-06 12:15:49', 4, 3);

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_logs`
--

CREATE TABLE `newsletter_logs` (
  `id` int(11) NOT NULL,
  `campaign_id` int(11) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `status` enum('sent','failed') DEFAULT 'sent',
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `newsletter_logs`
--

INSERT INTO `newsletter_logs` (`id`, `campaign_id`, `email`, `status`, `sent_at`) VALUES
(1, 1, 'om@gmail.com', 'failed', '2026-01-09 11:08:19'),
(2, 1, 'omsolanki.mca@gmail.com', 'failed', '2026-01-09 11:08:21'),
(3, 2, 'om@gmail.com', 'sent', '2026-01-09 11:11:11'),
(4, 2, 'omsolanki.mca@gmail.com', 'sent', '2026-01-09 11:11:11'),
(5, 3, 'om@gmail.com', 'failed', '2026-01-09 11:14:52'),
(6, 3, 'omsolanki.mca@gmail.com', 'failed', '2026-01-09 11:14:56'),
(7, 4, 'om@gmail.com', 'failed', '2026-01-09 11:18:45'),
(8, 4, 'omsolanki.mca@gmail.com', 'failed', '2026-01-09 11:18:48'),
(9, 5, 'om@gmail.com', 'failed', '2026-01-09 11:20:19'),
(10, 5, 'omsolanki.mca@gmail.com', 'failed', '2026-01-09 11:20:25'),
(11, 6, 'om@gmail.com', 'failed', '2026-01-09 11:23:39'),
(12, 6, 'omsolanki.mca@gmail.com', 'failed', '2026-01-09 11:23:42'),
(13, 6, 'omsolanki.brainerhub@gmail.com', 'failed', '2026-01-09 11:23:46'),
(14, 7, 'om@gmail.com', 'failed', '2026-01-09 11:24:49'),
(15, 7, 'omsolanki.mca@gmail.com', 'failed', '2026-01-09 11:24:53'),
(16, 7, 'omsolanki.brainerhub@gmail.com', 'failed', '2026-01-09 11:24:56'),
(17, 8, 'om@gmail.com', 'failed', '2026-01-09 11:26:43'),
(18, 8, 'omsolanki.mca@gmail.com', 'failed', '2026-01-09 11:26:46'),
(19, 8, 'omsolanki.brainerhub@gmail.com', 'failed', '2026-01-09 11:26:50'),
(20, 9, 'om@gmail.com', 'sent', '2026-01-09 11:34:32'),
(21, 9, 'omsolanki.mca@gmail.com', 'sent', '2026-01-09 11:34:37'),
(22, 9, 'omsolanki.brainerhub@gmail.com', 'sent', '2026-01-09 11:34:43'),
(23, 10, 'om@gmail.com', 'sent', '2026-01-26 12:10:26'),
(24, 10, 'omsolanki.mca@gmail.com', 'sent', '2026-01-26 12:10:32'),
(25, 10, 'omsolanki.brainerhub@gmail.com', 'sent', '2026-01-26 12:10:38'),
(26, 11, 'om@gmail.com', 'sent', '2026-01-26 12:15:00'),
(27, 11, 'omsolanki.mca@gmail.com', 'sent', '2026-01-26 12:15:08'),
(28, 11, 'omsolanki.brainerhub@gmail.com', 'sent', '2026-01-26 12:15:14'),
(29, 12, 'om@gmail.com', 'sent', '2026-01-26 12:15:33'),
(30, 12, 'omsolanki.mca@gmail.com', 'sent', '2026-01-26 12:15:38'),
(31, 12, 'omsolanki.brainerhub@gmail.com', 'sent', '2026-01-26 12:15:44'),
(32, 13, 'om@gmail.com', 'sent', '2026-02-06 12:14:43'),
(33, 13, 'omsolanki.mca@gmail.com', 'sent', '2026-02-06 12:14:48'),
(34, 13, 'rohanvadara255@gmail.com', 'sent', '2026-02-06 12:14:53'),
(35, 13, 'rohanvadsara255@gmail.com', 'sent', '2026-02-06 12:14:58'),
(36, 14, 'om@gmail.com', 'sent', '2026-02-06 12:15:53'),
(37, 14, 'omsolanki.mca@gmail.com', 'sent', '2026-02-06 12:15:58'),
(38, 14, 'rohanvadara255@gmail.com', 'sent', '2026-02-06 12:16:03'),
(39, 14, 'rohanvadsara255@gmail.com', 'sent', '2026-02-06 12:16:08');

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_subscribers`
--

CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subscribed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','unsubscribed') DEFAULT 'active',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `newsletter_subscribers`
--

INSERT INTO `newsletter_subscribers` (`id`, `email`, `subscribed_at`, `status`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 'om@gmail.com', '2026-01-09 11:04:43', 'active', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-26 12:00:27'),
(2, 'omsolanki.mca@gmail.com', '2026-01-09 11:07:14', 'active', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-26 12:00:27'),
(3, 'omsolanki.brainerhub@gmail.com', '2026-01-09 11:23:27', 'unsubscribed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-26 12:00:27'),
(4, 'rohanvadara255@gmail.com', '2026-02-05 12:28:42', 'active', NULL, NULL, '2026-02-05 12:28:42'),
(5, 'rohanvadsara255@gmail.com', '2026-02-06 11:46:50', 'active', NULL, NULL, '2026-02-06 11:46:50');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `shipping_address` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `zip_code` varchar(20) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `status` enum('pending','pending_payment','processing','shipped','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `total_amount`, `shipping_address`, `city`, `state`, `zip_code`, `payment_method`, `status`, `created_at`, `updated_at`) VALUES
(1, 4, 2032.82, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'completed', '2026-01-08 06:25:14', '2026-01-08 06:25:48'),
(2, 4, 2386.82, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'completed', '2026-01-08 06:32:38', '2026-01-08 06:34:29'),
(3, 6, 2032.82, '56,shradhhanand society', 'Ahmedabad', 'Gujarat', '382345', 'cod', 'completed', '2026-01-08 09:24:25', '2026-01-08 09:35:09'),
(4, 4, 2270.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'completed', '2026-01-12 05:27:44', '2026-01-12 05:28:18'),
(5, 4, 2032.82, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'shipped', '2026-01-12 06:05:33', '2026-01-12 06:11:53'),
(6, 4, 2270.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending', '2026-01-12 07:36:57', '2026-01-12 07:36:57'),
(7, 7, 2032.82, 'fvvfvv, cwcewc', 'dvsdv', 'Gujarat', '560014', 'cod', 'pending', '2026-01-12 07:44:45', '2026-01-12 07:44:45'),
(8, 10, 2270.00, 'fvvfvv, mgs', 'dvsdv', 'Gujarat', '560014', 'razorpay', 'completed', '2026-01-26 06:48:35', '2026-01-26 06:49:34'),
(9, 10, 2270.00, 'fvvfvv, mgs', 'dvsdv', 'Gujarat', '560014', 'razorpay', 'processing', '2026-01-26 07:35:40', '2026-01-26 07:36:21'),
(10, 10, 2270.00, 'fvvfvv, mgs', 'dvsdv', 'Gujarat', '560014', 'razorpay', 'processing', '2026-01-26 07:49:46', '2026-01-26 07:50:40'),
(11, 4, 4156.82, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-01-26 10:48:44', '2026-01-26 10:48:44'),
(12, 4, 2270.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-01-26 10:58:07', '2026-01-26 10:58:07'),
(13, 4, 2270.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'processing', '2026-01-26 11:00:30', '2026-01-26 11:07:18'),
(14, 4, 3919.64, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-02-02 10:05:18', '2026-02-02 10:05:18'),
(15, 4, 2386.82, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'cod', 'processing', '2026-02-02 11:52:46', '2026-02-02 11:52:46'),
(16, 6, 7812.46, '56,shradhhanand society', 'Ahmedabad', 'Gujarat', '382345', 'razorpay', 'processing', '2026-02-05 12:16:42', '2026-02-05 12:26:35'),
(17, 4, 2386.82, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-02-06 06:49:02', '2026-02-06 06:49:02'),
(18, 4, 2386.82, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-02-06 06:56:02', '2026-02-06 06:56:02'),
(19, 4, 2386.82, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-02-06 06:58:41', '2026-02-06 06:58:41'),
(20, 4, 2386.82, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-02-06 07:04:32', '2026-02-06 07:04:32'),
(21, 4, 2386.82, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'processing', '2026-02-06 07:04:55', '2026-02-06 07:07:21'),
(22, 6, 4273.64, '56,shradhhanand society', 'Ahmedabad', 'Gujarat', '382345', 'razorpay', 'completed', '2026-02-06 11:59:56', '2026-02-06 12:12:16'),
(23, 4, 8286.82, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'processing', '2026-02-09 07:28:58', '2026-02-09 07:29:38'),
(24, 4, 1649.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-02-09 08:18:07', '2026-02-09 08:18:07'),
(25, 4, 1649.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-02-09 08:19:46', '2026-02-09 08:19:46'),
(26, 4, 1748.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-02-09 08:25:29', '2026-02-09 08:25:29'),
(27, 4, 5149.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-02-09 08:28:43', '2026-02-09 08:28:43'),
(28, 4, 5149.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'processing', '2026-02-09 08:29:57', '2026-02-09 08:30:16'),
(29, 4, 5149.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-02-09 08:32:15', '2026-02-09 08:32:15'),
(30, 4, 5149.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'processing', '2026-02-09 08:33:18', '2026-02-09 08:33:43'),
(31, 4, 249.00, 'uguigu, ygugu', 'iohiuvg', 'Gujarat', '684184', 'razorpay', 'pending_payment', '2026-02-09 11:23:24', '2026-02-09 11:23:24'),
(32, 6, 6745.00, '56,shradhhanand society', 'Ahmedabad', 'Gujarat', '382345', 'cod', 'shipped', '2026-02-09 12:29:48', '2026-02-09 12:47:12');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `size` varchar(10) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`, `size`, `created_at`) VALUES
(1, 1, 1, 1, 1299.00, NULL, '2026-01-08 06:25:14'),
(2, 2, 2, 1, 1599.00, 'XXL', '2026-01-08 06:32:38'),
(3, 3, 1, 1, 1299.00, 'S', '2026-01-08 09:24:25'),
(4, 4, 6, 1, 1500.00, NULL, '2026-01-12 05:27:44'),
(5, 5, 1, 1, 1299.00, 'XS', '2026-01-12 06:05:33'),
(6, 6, 6, 1, 1500.00, NULL, '2026-01-12 07:36:57'),
(7, 7, 1, 1, 1299.00, 'XL', '2026-01-12 07:44:45'),
(8, 8, 6, 1, 1500.00, 'L', '2026-01-26 06:48:35'),
(9, 9, 6, 1, 1500.00, 'M', '2026-01-26 07:35:40'),
(10, 10, 6, 1, 1500.00, 'S', '2026-01-26 07:49:46'),
(11, 11, 6, 1, 1500.00, 'XL', '2026-01-26 10:48:44'),
(12, 11, 2, 1, 1599.00, 'L', '2026-01-26 10:48:44'),
(13, 12, 6, 1, 1500.00, 'XS', '2026-01-26 10:58:07'),
(14, 13, 6, 1, 1500.00, 'XXL', '2026-01-26 11:00:30'),
(15, 14, 1, 1, 1299.00, 'L', '2026-02-02 10:05:19'),
(16, 14, 2, 1, 1599.00, 'L', '2026-02-02 10:05:19'),
(17, 15, 2, 1, 1599.00, 'L', '2026-02-02 11:52:46'),
(18, 16, 4, 1, 2999.00, '30', '2026-02-05 12:16:42'),
(19, 16, 2, 2, 1599.00, 'M', '2026-02-05 12:16:42'),
(20, 17, 2, 1, 1599.00, 'L', '2026-02-06 06:49:02'),
(21, 18, 2, 1, 1599.00, 'L', '2026-02-06 06:56:02'),
(22, 19, 2, 1, 1599.00, 'L', '2026-02-06 06:58:41'),
(23, 20, 2, 1, 1599.00, 'L', '2026-02-06 07:04:32'),
(24, 21, 2, 1, 1599.00, 'L', '2026-02-06 07:04:55'),
(25, 22, 2, 1, 1599.00, 'XXL', '2026-02-06 11:59:56'),
(26, 22, 2, 1, 1599.00, 'L', '2026-02-06 11:59:56'),
(27, 23, 2, 1, 1599.00, 'L', '2026-02-09 07:28:58'),
(28, 23, 7, 1, 5000.00, NULL, '2026-02-09 07:28:58'),
(29, 24, 6, 1, 1500.00, NULL, '2026-02-09 08:18:07'),
(30, 25, 6, 1, 1500.00, NULL, '2026-02-09 08:19:46'),
(31, 26, 2, 1, 1599.00, 'XXL', '2026-02-09 08:25:29'),
(32, 27, 7, 1, 5000.00, NULL, '2026-02-09 08:28:43'),
(33, 28, 7, 1, 5000.00, NULL, '2026-02-09 08:29:57'),
(34, 29, 7, 1, 5000.00, NULL, '2026-02-09 08:32:15'),
(35, 30, 7, 1, 5000.00, NULL, '2026-02-09 08:33:18'),
(36, 31, 9, 1, 100.00, NULL, '2026-02-09 11:23:24'),
(37, 32, 2, 4, 1599.00, 'XXL', '2026-02-09 12:29:48'),
(38, 32, 9, 2, 100.00, NULL, '2026-02-09 12:29:48');

-- --------------------------------------------------------

--
-- Table structure for table `order_returns`
--

CREATE TABLE `order_returns` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `order_item_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `type` varchar(20) NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected','completed') DEFAULT 'pending',
  `resolution_note` text DEFAULT NULL,
  `refund_amount` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_returns`
--

INSERT INTO `order_returns` (`id`, `order_id`, `order_item_id`, `user_id`, `product_id`, `quantity`, `type`, `reason`, `status`, `resolution_note`, `refund_amount`, `created_at`, `updated_at`) VALUES
(1, 2, 2, 4, 2, 1, 'return', 'not good', 'completed', '', NULL, '2026-01-12 05:26:02', '2026-01-12 05:28:51');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `token`, `created_at`, `expires_at`) VALUES
(2, 'mrdevil7027@gmail.com', 'c0f1edbc1aafd01720da931a94d2753311287f8b8b24b17d3e6338cb1f81d3f5', '2026-01-26 09:26:30', '2026-01-26 05:56:30'),
(4, 'om@gmail.com', '9a2f85c48592576558a0ddeae51b5b64a46844d94d7306435d15e1b82ed2f980', '2026-01-26 10:31:12', '2026-01-26 07:01:12');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL,
  `category` varchar(100) NOT NULL,
  `sku` varchar(100) NOT NULL,
  `size_scheme` varchar(20) DEFAULT 'alpha',
  `size_chart` varchar(255) DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `views` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `material` varchar(255) DEFAULT NULL,
  `fit` varchar(255) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `drawer_details` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `stock`, `category`, `sku`, `size_scheme`, `size_chart`, `image`, `views`, `created_at`, `updated_at`, `material`, `fit`, `color`, `drawer_details`) VALUES
(1, 'Premium Black T-Shirt', 'A premium quality black t-shirt made from 100% organic cotton. Soft, comfortable, and perfect for everyday wear.', 1299.00, 49, 'Uncategorized', 'SKU-TSHIRT-001', 'alpha', NULL, 'uploads/product_5.png', 236, '2026-01-08 06:23:22', '2026-02-06 12:44:50', NULL, NULL, NULL, NULL),
(2, 'Navy Blue Polo Shirt', 'Classic navy blue polo shirt with premium cotton blend fabric. Features a modern fit with ribbed collar and cuffs. Perfect for casual and semi-formal occasions.', 1599.00, 40, 'Uncategorized', 'SKU-POLO-002', 'alpha', NULL, 'uploads/product_2_1766297050_9253.png', 119, '2026-01-08 06:23:22', '2026-02-09 08:25:51', NULL, NULL, NULL, NULL),
(3, 'Dark Gray Hoodie', 'Comfortable dark gray hoodie with soft fleece lining. Features an adjustable drawstring hood, kangaroo pocket, and ribbed cuffs. Perfect for layering.', 2499.00, 35, 'Uncategorized', 'SKU-HOODIE-003', 'alpha', NULL, 'uploads/product_7.png', 13, '2026-01-08 06:23:22', '2026-02-05 11:42:10', NULL, NULL, NULL, NULL),
(4, 'Blue Denim Jeans', 'Classic blue denim jeans with a modern slim fit. Made from premium denim fabric with slight stretch for comfort. Features five-pocket styling and durable construction.', 2999.00, 45, 'Uncategorized', 'SKU-JEANS-004', 'numeric', NULL, 'uploads/product_8.png', 8, '2026-01-08 06:23:22', '2026-02-02 10:54:58', NULL, NULL, NULL, NULL),
(5, 'Black Bomber Jacket', 'Premium black leather bomber jacket with classic styling. Features a full zip closure, ribbed collar and cuffs, side pockets, and a comfortable fit. Perfect for adding edge to any outfit.', 4999.00, 25, 'Uncategorized', 'SKU-JACKET-005', 'alpha', NULL, 'uploads/product_9.png', 15, '2026-01-08 06:23:22', '2026-02-02 10:54:06', NULL, NULL, NULL, NULL),
(6, 'Polka skirt', 'enfkjnfffjffjfjjfhhhhhhhhhhhhhhhhhhhhhhhhhh', 1500.00, 46, 'bottom', '25', 'alpha', '../uploads/size_chart_6_1770031239.png', '', NULL, '2026-01-08 09:53:58', '2026-02-09 08:19:46', NULL, NULL, NULL, NULL),
(7, 'cardigan', 'Crafted for warmth and statement styling, this fur cardigan blends elevated comfort with a bold silhouette. Designed to layer effortlessly, it offers a soft, plush hand-feel while maintaining structure and drape. Perfect for cold-weather styling, it delivers both function and luxury in one piece.', 5000.00, 7, 'top', 'carder', 'numeric', NULL, '', NULL, '2026-02-06 12:33:26', '2026-02-09 08:33:18', NULL, NULL, NULL, NULL),
(9, 'om', 'vdv', 100.00, 0, 'wvweve', 'ewvcve', 'alpha', NULL, '', NULL, '2026-02-09 10:10:43', '2026-02-09 12:29:48', NULL, NULL, NULL, NULL),
(10, 'blazer', 'A classic black blazer with a clean, tailored fit. Designed for everyday versatility, it features a structured silhouette and a smooth finish, making it suitable for both casual and formal styling.', 4999.00, 100, 'jacket', '0005', 'alpha', 'C:\\xampp\\htdocs\\clothing-brand-website\\uploads\\size_chart_10_1770641213.jpg', '', NULL, '2026-02-09 12:43:37', '2026-02-13 05:51:07', '100% cotton', 'oversized fit and good material', 'midnight blue colour', 'blablabla jnuge yufyufgwf tf gfyuvcugw');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `display_order` int(11) DEFAULT NULL,
  `is_primary` tinyint(1) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `image_path`, `display_order`, `is_primary`, `created_at`) VALUES
(6, 3, 'uploads/product_18_1767351076_1032.png', 0, NULL, '2026-01-26 05:38:26'),
(7, 3, 'uploads/product_gallery_1765348581_5988_1.png', 1, NULL, '2026-01-26 05:38:26'),
(8, 3, 'uploads/product_18_1767350912_3362.png', 2, NULL, '2026-01-26 05:38:26'),
(9, 3, 'uploads/product_1_1769081736_6130.png', 3, NULL, '2026-01-26 05:38:26'),
(10, 3, 'uploads/product_2_1766735757_2211.png', 4, NULL, '2026-01-26 05:38:26'),
(11, 5, 'uploads/product_18_1767350912_3362.png', 0, NULL, '2026-01-26 05:38:26'),
(12, 5, 'uploads/product_1_1765350585_6017.png', 1, NULL, '2026-01-26 05:38:26'),
(13, 5, 'uploads/product_1_1769081736_3298.png', 2, NULL, '2026-01-26 05:38:26'),
(14, 5, 'uploads/product_18_1767694814_9415.png', 3, NULL, '2026-01-26 05:38:26'),
(15, 5, 'uploads/product_11_1765349625_6592.png', 4, NULL, '2026-01-26 05:38:26'),
(16, 4, 'uploads/product_gallery_1765348581_2836_2.png', 0, NULL, '2026-01-26 05:38:26'),
(17, 4, 'uploads/product_18_1767350912_3362.png', 1, NULL, '2026-01-26 05:38:26'),
(18, 4, 'uploads/product_18_1767694801_7151.png', 2, NULL, '2026-01-26 05:38:26'),
(19, 4, 'uploads/product_gallery_1765348581_5988_1.png', 3, NULL, '2026-01-26 05:38:26'),
(20, 4, 'uploads/product_11_1765349625_6592.png', 4, NULL, '2026-01-26 05:38:26'),
(21, 2, 'uploads/product_1_1769081736_3298.png', 0, NULL, '2026-01-26 05:38:26'),
(22, 2, 'uploads/product_18_1767350912_3362.png', 1, NULL, '2026-01-26 05:38:26'),
(23, 2, 'uploads/product_18_1767351076_1032.png', 2, NULL, '2026-01-26 05:38:26'),
(24, 2, 'uploads/product_gallery_1765348581_5988_1.png', 3, NULL, '2026-01-26 05:38:26'),
(25, 2, 'uploads/product_13_1765351328_6333.png', 4, NULL, '2026-01-26 05:38:26'),
(26, 1, 'uploads/product_3_1766297165_6424.png', 0, NULL, '2026-01-26 05:38:26'),
(27, 1, 'uploads/product_gallery_1765348581_6034_0.png', 1, NULL, '2026-01-26 05:38:26'),
(28, 1, 'uploads/product_13_1765351328_6333.png', 2, NULL, '2026-01-26 05:38:26'),
(29, 1, 'uploads/product_18_1767351076_1032.png', 3, NULL, '2026-01-26 05:38:26'),
(30, 1, 'uploads/product_2_1766297050_9253.png', 4, NULL, '2026-01-26 05:38:26'),
(31, 6, '../uploads/product_6_1769406166_5870.png', 0, 1, '2026-01-26 05:42:46'),
(32, 6, '../uploads/product_6_1769406166_9549.png', 1, 0, '2026-01-26 05:42:46'),
(33, 6, '../uploads/product_6_1769406166_7560.png', 2, 0, '2026-01-26 05:42:46'),
(34, 6, '../uploads/product_6_1769406174_3036.png', 3, 0, '2026-01-26 05:42:54'),
(35, 7, '../uploads/product_7_1770383132_7311.jpg', 0, 1, '2026-02-06 13:05:32'),
(36, 7, '../uploads/product_7_1770383132_9683.jpg', 1, 0, '2026-02-06 13:05:32'),
(37, 7, '../uploads/product_7_1770383132_1322.jpg', 2, 0, '2026-02-06 13:05:32'),
(38, 7, '../uploads/product_7_1770383132_6827.jpg', 3, 0, '2026-02-06 13:05:32'),
(43, 7, 'uploads/product_7_1770384021_3109.jpg', 4, 0, '2026-02-06 13:20:21'),
(61, 8, 'uploads/product_8_1770631623_7260.jpg', 7, 0, '2026-02-09 10:07:03'),
(62, 8, 'uploads/product_8_1770631623_1946.jpg', 8, 0, '2026-02-09 10:07:03'),
(63, 8, 'uploads/product_8_1770631629_5344.jpg', 9, 0, '2026-02-09 10:07:09'),
(64, 8, 'uploads/product_8_1770631629_9219.jpg', 10, 0, '2026-02-09 10:07:09'),
(65, 8, 'uploads/product_8_1770631629_5375.jpg', 11, 0, '2026-02-09 10:07:09'),
(66, 8, 'uploads/product_8_1770631797_3816.jpg', 12, 0, '2026-02-09 10:09:57'),
(67, 8, 'uploads/product_8_1770631797_3312.jpg', 13, 0, '2026-02-09 10:09:57'),
(68, 8, 'uploads/product_8_1770631797_1807.jpg', 14, 0, '2026-02-09 10:09:57'),
(69, 8, 'uploads/product_8_1770631815_2790.jpg', 15, 0, '2026-02-09 10:10:15'),
(70, 8, 'uploads/product_8_1770631815_8936.jpg', 16, 0, '2026-02-09 10:10:15'),
(71, 8, 'uploads/product_8_1770631815_4542.jpg', 17, 0, '2026-02-09 10:10:15'),
(72, 9, 'uploads/product_9_1770631869_9186.jpg', 0, 1, '2026-02-09 10:11:09'),
(73, 9, 'uploads/product_9_1770631869_4741.jpg', 2, 0, '2026-02-09 10:11:09'),
(74, 9, 'uploads/product_9_1770631887_2553.jpg', 1, 0, '2026-02-09 10:11:27'),
(75, 9, 'uploads/product_9_1770631887_3566.jpg', 3, 0, '2026-02-09 10:11:28'),
(76, 10, 'uploads/product_10_1770641094_1805.jpg', 1, 0, '2026-02-09 12:44:54'),
(77, 10, 'uploads/product_10_1770641094_8207.jpg', 0, 1, '2026-02-09 12:44:54'),
(78, 10, 'uploads/product_10_1770641094_3847.jpg', 2, 0, '2026-02-09 12:44:54'),
(80, 10, 'uploads/product_10_1770641094_5284.jpg', 4, 0, '2026-02-09 12:44:54');

-- --------------------------------------------------------

--
-- Table structure for table `product_reviews`
--

CREATE TABLE `product_reviews` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `comment` text NOT NULL,
  `status` varchar(20) DEFAULT 'approved',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('text','number','boolean','json') DEFAULT 'text',
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `site_settings`
--

INSERT INTO `site_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `description`, `updated_at`) VALUES
(4, 'header_color_all_pages', '#2b3072', 'text', NULL, '2026-01-09 10:12:57'),
(5, 'header_color_index_page', '#ffffff', 'text', NULL, '2026-01-09 10:12:57'),
(6, 'header_apply_to', 'index_only', 'text', NULL, '2026-01-09 10:12:57'),
(31, 'hero_image', 'uploads/hero/hero_home_1770631038.jpg', 'text', NULL, '2026-02-09 09:57:18');

-- --------------------------------------------------------

--
-- Table structure for table `size_mapping`
--

CREATE TABLE `size_mapping` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `size` varchar(10) NOT NULL,
  `stock` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `size_mapping`
--

INSERT INTO `size_mapping` (`id`, `product_id`, `size`, `stock`, `created_at`) VALUES
(1, 1, 'XS', 9, '2026-01-08 06:26:57'),
(2, 1, 'S', 14, '2026-01-08 06:26:57'),
(3, 1, 'M', 20, '2026-01-08 06:26:57'),
(4, 1, 'L', 14, '2026-01-08 06:26:57'),
(5, 1, 'XL', 9, '2026-01-08 06:26:57'),
(6, 2, 'S', 10, '2026-01-08 06:26:57'),
(7, 2, 'M', 13, '2026-01-08 06:26:57'),
(8, 2, 'L', 10, '2026-01-08 06:26:57'),
(9, 2, 'XL', 12, '2026-01-08 06:26:57'),
(10, 2, 'XXL', 2, '2026-01-08 06:26:57'),
(11, 3, 'S', 8, '2026-01-08 06:26:57'),
(12, 3, 'M', 12, '2026-01-08 06:26:57'),
(13, 3, 'L', 15, '2026-01-08 06:26:57'),
(14, 3, 'XL', 10, '2026-01-08 06:26:57'),
(15, 4, '28', 8, '2026-01-08 06:26:57'),
(16, 4, '30', 11, '2026-01-08 06:26:57'),
(17, 4, '32', 15, '2026-01-08 06:26:57'),
(18, 4, '34', 10, '2026-01-08 06:26:57'),
(19, 4, '36', 8, '2026-01-08 06:26:57'),
(20, 5, 'M', 6, '2026-01-08 06:26:57'),
(21, 5, 'L', 10, '2026-01-08 06:26:57'),
(22, 5, 'XL', 8, '2026-01-08 06:26:57'),
(23, 5, 'XXL', 5, '2026-01-08 06:26:57'),
(24, 6, 'XS', 0, '2026-01-12 09:16:49'),
(25, 6, 'S', 0, '2026-01-12 09:16:49'),
(26, 6, 'M', 0, '2026-01-12 09:16:49'),
(27, 6, 'L', 0, '2026-01-12 09:16:49'),
(28, 6, 'XL', 0, '2026-01-12 09:16:49'),
(29, 6, 'XXL', 0, '2026-01-12 09:16:49'),
(30, 10, 'XS', 20, '2026-02-09 12:46:41'),
(31, 10, 'S', 20, '2026-02-09 12:46:41'),
(32, 10, 'M', 20, '2026-02-09 12:46:41'),
(33, 10, 'L', 10, '2026-02-09 12:46:41'),
(34, 10, 'XL', 10, '2026-02-09 12:46:41'),
(35, 10, 'XXL', 20, '2026-02-09 12:46:41');

-- --------------------------------------------------------

--
-- Table structure for table `sliders`
--

CREATE TABLE `sliders` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `type` enum('image','product') NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_history`
--

CREATE TABLE `stock_history` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `size` varchar(10) DEFAULT NULL,
  `quantity_change` int(11) NOT NULL,
  `reason` enum('order','cancellation','return','manual','restock') NOT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_history`
--

INSERT INTO `stock_history` (`id`, `product_id`, `size`, `quantity_change`, `reason`, `reference_id`, `reference_type`, `notes`, `created_by`, `created_at`) VALUES
(1, 1, NULL, -1, 'order', 1, 'order', 'Order #1 placed', NULL, '2026-01-08 06:25:14'),
(2, 2, 'XXL', -1, 'order', 2, 'order', 'Order #2 placed', NULL, '2026-01-08 06:32:38'),
(3, 1, 'S', -1, 'order', 3, 'order', 'Order #3 placed', NULL, '2026-01-08 09:24:25'),
(4, 6, NULL, -1, 'order', 4, 'order', 'Order #4 placed', NULL, '2026-01-12 05:27:44'),
(5, 2, 'XXL', 1, 'return', 1, 'return', 'Return #1 completed', NULL, '2026-01-12 05:28:51'),
(6, 1, 'XS', -1, 'order', 5, 'order', 'Order #5 placed', NULL, '2026-01-12 06:05:33'),
(7, 6, NULL, -1, 'order', 6, 'order', 'Order #6 placed', NULL, '2026-01-12 07:36:57'),
(8, 1, 'XL', -1, 'order', 7, 'order', 'Order #7 placed', NULL, '2026-01-12 07:44:45'),
(9, 6, 'L', -1, 'order', 8, 'order', 'Order #8 placed', NULL, '2026-01-26 06:48:35'),
(10, 6, 'M', -1, 'order', 9, 'order', 'Order #9 placed', NULL, '2026-01-26 07:35:40'),
(11, 6, 'S', -1, 'order', 10, 'order', 'Order #10 placed', NULL, '2026-01-26 07:49:46'),
(12, 6, 'XL', -1, 'order', 11, 'order', 'Order #11 placed', NULL, '2026-01-26 10:48:44'),
(13, 2, 'L', -1, 'order', 11, 'order', 'Order #11 placed', NULL, '2026-01-26 10:48:44'),
(14, 6, 'XS', -1, 'order', 12, 'order', 'Order #12 placed', NULL, '2026-01-26 10:58:07'),
(15, 6, 'XXL', -1, 'order', 13, 'order', 'Order #13 placed', NULL, '2026-01-26 11:00:30'),
(16, 1, 'L', -1, 'order', 14, 'order', 'Order #14 placed', NULL, '2026-02-02 10:05:19'),
(17, 2, 'L', -1, 'order', 14, 'order', 'Order #14 placed', NULL, '2026-02-02 10:05:19'),
(18, 2, 'L', -1, 'order', 15, 'order', 'Order #15 placed', NULL, '2026-02-02 11:52:46'),
(19, 4, '30', -1, 'order', 16, 'order', 'Order #16 placed', NULL, '2026-02-05 12:16:42'),
(20, 2, 'M', -2, 'order', 16, 'order', 'Order #16 placed', NULL, '2026-02-05 12:16:42'),
(21, 2, 'L', -1, 'order', 17, 'order', 'Order #17 placed', NULL, '2026-02-06 06:49:02'),
(22, 2, 'L', -1, 'order', 18, 'order', 'Order #18 placed', NULL, '2026-02-06 06:56:02'),
(23, 2, 'L', -1, 'order', 19, 'order', 'Order #19 placed', NULL, '2026-02-06 06:58:41'),
(24, 2, 'L', -1, 'order', 20, 'order', 'Order #20 placed', NULL, '2026-02-06 07:04:32'),
(25, 2, 'L', -1, 'order', 21, 'order', 'Order #21 placed', NULL, '2026-02-06 07:04:55'),
(26, 2, 'XXL', -1, 'order', 22, 'order', 'Order #22 placed', NULL, '2026-02-06 11:59:56'),
(27, 2, 'L', -1, 'order', 22, 'order', 'Order #22 placed', NULL, '2026-02-06 11:59:57'),
(28, 2, 'L', -1, 'order', 23, 'order', 'Order #23 placed', NULL, '2026-02-09 07:28:58'),
(29, 7, NULL, -1, 'order', 23, 'order', 'Order #23 placed', NULL, '2026-02-09 07:28:58'),
(30, 6, NULL, -1, 'order', 24, 'order', 'Order #24 placed', NULL, '2026-02-09 08:18:07'),
(31, 6, NULL, -1, 'order', 25, 'order', 'Order #25 placed', NULL, '2026-02-09 08:19:46'),
(32, 2, 'XXL', -1, 'order', 26, 'order', 'Order #26 placed', NULL, '2026-02-09 08:25:29'),
(33, 7, NULL, -1, 'order', 27, 'order', 'Order #27 placed', NULL, '2026-02-09 08:28:43'),
(34, 7, NULL, -1, 'order', 28, 'order', 'Order #28 placed', NULL, '2026-02-09 08:29:57'),
(35, 7, NULL, -1, 'order', 29, 'order', 'Order #29 placed', NULL, '2026-02-09 08:32:15'),
(36, 7, NULL, -1, 'order', 30, 'order', 'Order #30 placed', NULL, '2026-02-09 08:33:18'),
(37, 9, NULL, -1, 'order', 31, 'order', 'Order #31 placed', NULL, '2026-02-09 11:23:24'),
(38, 2, 'XXL', -4, 'order', 32, 'order', 'Order #32 placed', NULL, '2026-02-09 12:29:48'),
(39, 9, NULL, -2, 'order', 32, 'order', 'Order #32 placed', NULL, '2026-02-09 12:29:48');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `oauth_provider` varchar(50) DEFAULT NULL,
  `oauth_id` varchar(255) DEFAULT NULL,
  `avatar_url` varchar(500) DEFAULT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `is_admin` tinyint(1) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `google_id`, `oauth_provider`, `oauth_id`, `avatar_url`, `email_verified`, `is_admin`, `created_at`, `updated_at`) VALUES
(3, 'Admin', 'admin@khomyakov.com', '$2y$10$d5tfuFAdIxutiIzYPBlIAuruhExcfEITTcvRGtPuWdP.0zen95WWi', NULL, NULL, NULL, NULL, 0, 1, '2026-01-08 05:59:20', '2026-01-08 06:01:26'),
(4, 'om', 'om@gmail.com', '$2y$10$X/ljcyshucvWblSduK1ih.s4lDHRIWItcXpRMbcVse0CiEMq5GjDy', NULL, NULL, NULL, NULL, 0, NULL, '2026-01-08 06:23:11', '2026-01-08 06:23:11'),
(6, 'rohan vadsara', 'rohanvadsara255@gmail.com', '$2y$10$r62XJT/i5Cx7XjYehwI.K.lKz669NgODVudECuMxFgbduHlywOydy', NULL, NULL, NULL, NULL, 0, NULL, '2026-01-08 09:18:56', '2026-01-08 09:18:56'),
(7, 'mrdevil', 'mrdevil7027@gmail.com', '$2y$10$AYhgE10gwgsbBz5Um441mewiGB/051ywoNYkSvJSHhhUrHJ8neoS6', NULL, NULL, NULL, NULL, 0, NULL, '2026-01-12 07:43:15', '2026-01-12 07:43:15'),
(10, 'SOLANKI OM', 'omsolanki8128@gmail.com', '$2y$10$IqEklgahIk1RI17x.y3iDO0ruRKOzyO8/dlNpceNCbYZMP1biruQi', '110045175165636155984', 'google', '110045175165636155984', 'https://lh3.googleusercontent.com/a/ACg8ocLJ3Kkm5FKbhdKU-W2FuJDwjiL46A4VwmzPuDqVvue6ej8iozyj=s96-c', 1, NULL, '2026-01-26 06:46:16', '2026-01-26 06:46:16'),
(11, 'omsolanki', 'omsolanki.mca@gmail.com', '$2y$10$lSsCoG2HQWDF2/Lo820hbeftwxqek2zDCLNpf4U/592NonpydWpKy', '118230278665896810087', 'google', '118230278665896810087', 'https://lh3.googleusercontent.com/a/ACg8ocIzrFTunln54FigTgIg7L7P-N0_BN6CtDGmE1hxzzl7Fys4cw=s96-c', 1, NULL, '2026-01-26 12:27:16', '2026-01-26 12:27:16');

-- --------------------------------------------------------

--
-- Table structure for table `user_addresses`
--

CREATE TABLE `user_addresses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address_line1` varchar(255) NOT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `zip` varchar(20) NOT NULL,
  `country` varchar(100) DEFAULT 'India',
  `is_default` tinyint(1) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_addresses`
--

INSERT INTO `user_addresses` (`id`, `user_id`, `full_name`, `phone`, `address_line1`, `address_line2`, `city`, `state`, `zip`, `country`, `is_default`, `created_at`) VALUES
(1, 4, 'om solanki', '14897', 'uguigu', 'ygugu', 'iohiuvg', 'Gujarat', '684184', 'India', 1, '2026-01-08 06:25:14'),
(2, 6, 'rohan vadsara', '9173011735', '56,shradhhanand society', '', 'Ahmedabad', 'Gujarat', '382345', 'India', 1, '2026-01-08 09:24:25'),
(5, 7, 'mrdevil desw', '81189485', 'fvvfvv', 'cwcewc', 'dvsdv', 'Gujarat', '560014', 'India', 1, '2026-01-12 07:44:45'),
(6, 10, 'SOLANKI OM', '8471485656', 'fvvfvv', 'mgs', 'dvsdv', 'Gujarat', '560014', 'India', 1, '2026-01-26 06:48:35');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_contact_status` (`status`),
  ADD KEY `idx_contact_created` (`created_at`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ip_username` (`ip_address`,`username`),
  ADD KEY `idx_attempt_time` (`attempt_time`),
  ADD KEY `idx_login_ip` (`ip_address`),
  ADD KEY `idx_login_username` (`username`),
  ADD KEY `idx_login_time` (`attempt_time`);

--
-- Indexes for table `lookbook_images`
--
ALTER TABLE `lookbook_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `display_order` (`display_order`);

--
-- Indexes for table `newsletter_campaigns`
--
ALTER TABLE `newsletter_campaigns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `newsletter_logs`
--
ALTER TABLE `newsletter_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `campaign_id` (`campaign_id`);

--
-- Indexes for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_newsletter_email` (`email`),
  ADD KEY `idx_newsletter_status` (`status`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `status` (`status`),
  ADD KEY `idx_order_user` (`user_id`),
  ADD KEY `idx_order_status` (`status`),
  ADD KEY `idx_order_user_status` (`user_id`,`status`),
  ADD KEY `idx_order_created` (`created_at`),
  ADD KEY `idx_order_payment` (`payment_method`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_order_items_order` (`order_id`),
  ADD KEY `idx_order_items_product` (`product_id`);

--
-- Indexes for table `order_returns`
--
ALTER TABLE `order_returns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`),
  ADD KEY `token` (`token`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `idx_product_created` (`created_at`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `is_primary` (`is_primary`),
  ADD KEY `idx_product_images_product` (`product_id`),
  ADD KEY `idx_product_images_primary` (`is_primary`),
  ADD KEY `idx_product_images_order` (`display_order`);

--
-- Indexes for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `size_mapping`
--
ALTER TABLE `size_mapping`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_product_size` (`product_id`,`size`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `sliders`
--
ALTER TABLE `sliders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `is_active` (`is_active`),
  ADD KEY `display_order` (`display_order`);

--
-- Indexes for table `stock_history`
--
ALTER TABLE `stock_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `idx_stock_product` (`product_id`),
  ADD KEY `idx_stock_created` (`created_at`),
  ADD KEY `idx_stock_reason` (`reason`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `google_id` (`google_id`),
  ADD KEY `idx_oauth` (`oauth_provider`,`oauth_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_users_google_id` (`google_id`),
  ADD KEY `idx_users_admin` (`is_admin`);

--
-- Indexes for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `is_default` (`is_default`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_wishlist` (`user_id`,`product_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `lookbook_images`
--
ALTER TABLE `lookbook_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `newsletter_campaigns`
--
ALTER TABLE `newsletter_campaigns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `newsletter_logs`
--
ALTER TABLE `newsletter_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `order_returns`
--
ALTER TABLE `order_returns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT for table `product_reviews`
--
ALTER TABLE `product_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `site_settings`
--
ALTER TABLE `site_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `size_mapping`
--
ALTER TABLE `size_mapping`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `sliders`
--
ALTER TABLE `sliders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_history`
--
ALTER TABLE `stock_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `user_addresses`
--
ALTER TABLE `user_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `newsletter_campaigns`
--
ALTER TABLE `newsletter_campaigns`
  ADD CONSTRAINT `newsletter_campaigns_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `newsletter_logs`
--
ALTER TABLE `newsletter_logs`
  ADD CONSTRAINT `newsletter_logs_ibfk_1` FOREIGN KEY (`campaign_id`) REFERENCES `newsletter_campaigns` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
