-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 03, 2025 at 10:17 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `unitrade_db`
--

DELIMITER $$
--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `generate_cart_id` () RETURNS VARCHAR(20) CHARSET utf8mb4 COLLATE utf8mb4_general_ci DETERMINISTIC READS SQL DATA BEGIN
    DECLARE next_id INT;
    SELECT COALESCE(MAX(CAST(SUBSTRING(id, 5) AS UNSIGNED)), 0) + 1 INTO next_id FROM cart;
    RETURN CONCAT('CART', LPAD(next_id, 5, '0'));
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `generate_message_id` () RETURNS VARCHAR(20) CHARSET utf8mb4 COLLATE utf8mb4_general_ci DETERMINISTIC READS SQL DATA BEGIN
    DECLARE next_id INT;
    DECLARE message_id VARCHAR(20);
    
    SELECT COALESCE(MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)), 0) + 1 INTO next_id
    FROM chat_messages;
    
    SET message_id = CONCAT('MSG', LPAD(next_id, 5, '0'));
    RETURN message_id;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `generate_notification_id` () RETURNS VARCHAR(20) CHARSET utf8mb4 COLLATE utf8mb4_general_ci DETERMINISTIC READS SQL DATA BEGIN
    DECLARE next_id INT;
    DECLARE notification_id VARCHAR(20);
    
    SELECT COALESCE(MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)), 0) + 1 INTO next_id
    FROM notifications;
    
    SET notification_id = CONCAT('NOT', LPAD(next_id, 5, '0'));
    RETURN notification_id;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `generate_order_id` () RETURNS VARCHAR(20) CHARSET utf8mb4 COLLATE utf8mb4_general_ci DETERMINISTIC READS SQL DATA BEGIN
    DECLARE next_id INT;
    DECLARE order_id VARCHAR(20);
    
    SELECT COALESCE(MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)), 0) + 1 INTO next_id
    FROM orders;
    
    SET order_id = CONCAT('ORD', LPAD(next_id, 5, '0'));
    RETURN order_id;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` varchar(20) NOT NULL,
  `user_id` varchar(10) NOT NULL,
  `item_id` varchar(20) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `item_id`, `added_at`) VALUES
('CART00001', 'U00002', 'I00008', '2025-08-27 02:54:59'),
('CART00002', 'U00002', 'I00001', '2025-08-27 03:01:51'),
('CART00003', 'U00002', 'I00009', '2025-08-27 03:20:42'),
('CART00004', 'U00002', 'I00004', '2025-08-27 03:31:57'),
('CART00005', 'U00002', 'I00002', '2025-08-27 03:51:18'),
('CART00006', 'U00002', 'I00010', '2025-08-27 04:06:57'),
('CART00007', 'U00001', 'I00014', '2025-08-27 05:05:03'),
('CART00008', 'U00001', 'I00013', '2025-08-27 05:24:57'),
('CART00009', 'U00001', 'I00012', '2025-08-27 05:36:42'),
('CART00010', 'U00001', 'I00016', '2025-08-27 05:53:27'),
('CART00011', 'U00001', 'I00015', '2025-08-27 06:38:27'),
('CART00012', 'U00001', 'I00011', '2025-08-29 11:32:27'),
('CART00013', 'U00001', 'I00021', '2025-09-03 07:52:07');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` varchar(20) NOT NULL,
  `sender_id` varchar(10) NOT NULL,
  `receiver_id` varchar(10) NOT NULL,
  `item_id` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `sender_id`, `receiver_id`, `item_id`, `message`, `is_read`, `created_at`, `updated_at`) VALUES
('MSG00001', 'U00002', 'U00001', 'I00006', 'Hi, can we set a meeting date and time, thanks.', 1, '2025-08-26 22:45:06', '2025-08-26 22:45:27'),
('MSG00002', 'U00001', 'U00002', 'I00006', 'Can', 1, '2025-08-26 22:45:29', '2025-08-26 22:46:38'),
('MSG00003', 'U00001', 'U00002', 'I00006', 'We meet  today 2pm ok?', 1, '2025-08-26 22:45:59', '2025-08-26 22:46:38'),
('MSG00004', 'U00002', 'U00001', 'I00006', 'Ok', 0, '2025-08-26 22:46:41', '2025-08-26 22:46:41'),
('MSG00005', 'U00002', 'U00001', 'I00009', 'Hi', 0, '2025-08-27 03:21:21', '2025-08-27 03:21:21'),
('MSG00006', 'U00002', 'U00001', 'I00002', 'Hi', 0, '2025-08-27 03:52:10', '2025-08-27 03:52:10'),
('MSG00007', 'U00002', 'U00001', 'I00010', 'Hi', 0, '2025-08-27 04:07:20', '2025-08-27 04:07:20'),
('MSG00008', 'U00001', 'U00002', 'I00014', 'Hi', 0, '2025-08-27 05:05:52', '2025-08-27 05:05:52'),
('MSG00009', 'U00001', 'U00002', 'I00013', 'HI', 0, '2025-08-27 05:25:39', '2025-08-27 05:25:39'),
('MSG00010', 'U00001', 'U00002', 'I00012', 'Hi', 0, '2025-08-27 05:37:06', '2025-08-27 05:37:06'),
('MSG00011', 'U00001', 'U00002', 'I00016', 'Hi', 0, '2025-08-27 05:54:04', '2025-08-27 05:54:04'),
('MSG00012', 'U00001', 'U00002', 'I00015', 'Hi', 0, '2025-08-27 06:39:15', '2025-08-27 06:39:15'),
('MSG00013', 'U00001', 'U00002', 'I00011', 'Hi', 0, '2025-08-29 11:32:52', '2025-08-29 11:32:52'),
('MSG00014', 'U00001', 'U00002', 'I00021', 'Hi, can we meet together in Study Hall :)', 1, '2025-09-03 07:52:51', '2025-09-03 08:04:18'),
('MSG00015', 'U00002', 'U00001', 'I00021', 'Sure, let us make it on 4/9/25, thx', 1, '2025-09-03 08:04:35', '2025-09-03 08:04:51');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `user_id` varchar(10) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `user_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES
(1, 'U00001', 5, 'Very Food', '2025-08-26 17:03:23', '2025-08-26 17:03:23'),
(2, 'U00001', 5, 'Very Food', '2025-08-26 17:04:23', '2025-08-26 17:04:23');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` varchar(20) NOT NULL,
  `seller_id` varchar(20) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `item_description` text DEFAULT NULL,
  `item_price` decimal(10,2) NOT NULL,
  `category` varchar(50) NOT NULL,
  `item_image` varchar(255) DEFAULT NULL,
  `pickup_point` varchar(255) NOT NULL,
  `condition_status` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('active','sold','inactive') DEFAULT 'active',
  `views_count` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `seller_id`, `item_name`, `item_description`, `item_price`, `category`, `item_image`, `pickup_point`, `condition_status`, `created_at`, `updated_at`, `status`, `views_count`) VALUES
('I00001', 'U00001', 'Apple Watch Series 7 ', 'Condition 9/10\r\nNever repair before\r\nBattery Health 80%\r\nComes with full set including strap big and small size\r\nFree extra strap\r\nGPS, 45mm, Green Sport \r\nTrade in Welcome\r\nFirst come first serve', 450.00, 'electronics', 'I00001_1_1756245766.jpg', 'Main Library Entrance', 'like_new', '2025-08-26 22:02:46', '2025-08-27 03:01:56', 'active', 2),
('I00002', 'U00001', 'DIGICAM KITBEEZ', 'PRELOVED KITBEEZ KC2 56MP CCD CARD DIGITAL CAMERA .\r\n- i will give tripod + memory card reader 32 GB  also as free gift', 100.00, 'electronics', 'I00002_1_1756246047.jpg', 'Study Hall', 'like_new', '2025-08-26 22:07:27', '2025-08-27 03:51:26', 'active', 3),
('I00003', 'U00001', 'Realme 11 5G 8/256GB Original Set Klang Shah Alam', 'Realme 11 5G 8/256GB Original Set Klang Shah Alam\r\n\r\nCharacteristic\r\n===========\r\n• 5G Network\r\n• 6.72\" Huge display\r\n• 120Hz Refresh Rate\r\n• High Resolution Camera\r\n• Impressive Battery Life\r\n\r\nPackage Includes\r\n=============\r\nPhone x1\r\nCable x1\r\nCharger x1\r\nBox x1\r\nCasing x1\r\nReceipt x1\r\n\r\nSpecification\r\n==========\r\n6.72\" IPS Display\r\n120Hz Refresh Rate\r\nDual SIM\r\nAndroid OS\r\nMediatek Dimensity 6100+ Octa-core 2.20 GHz CPU\r\nMali-G57 MC2 GPU\r\n256GB Storage\r\n8GB+8GB(Total 16GB) RAM\r\n108 MP, f/1.8, 24mm (wide), 1/1.67\", 0.64µm, PDAF\r\n2 MP, f/2.4, (depth)\r\n16 MP, f/2.5, 23mm (Front)\r\nFingerprint (side-mounted)\r\n5000 mAh Battery', 490.00, 'electronics', 'I00003_1_1756246201.jpg', 'Cafeteria', 'like_new', '2025-08-26 22:10:01', '2025-08-27 03:03:17', 'sold', 1),
('I00004', 'U00001', 'YONEX Astrox 100zz 3ug5 and free training racket and bag.', 'I\'m also giving free training racket and bag..', 650.00, 'sports', 'I00004_1_1756246369.jpg', 'Student Center', 'new', '2025-08-26 22:12:49', '2025-08-27 03:41:59', 'sold', 4),
('I00005', 'U00001', 'Automatic License Book', 'Dont have any tears or crack。', 20.00, 'books', 'I00005_1_1756246608.jpg', 'Bus Stop', 'like_new', '2025-08-26 22:16:48', '2025-08-27 02:51:46', 'active', 1),
('I00006', 'U00001', 'LYRA Germany water-soluble color pencils', 'Material : wood\r\n36 pieces \r\nNever use before but metal box has a little crushed. ', 20.00, 'others', 'I00006_1_1756246819.jpg', 'Computer Lab', 'like_new', '2025-08-26 22:20:19', '2025-08-26 22:46:59', 'sold', 3),
('I00007', 'U00001', 'Mattress Protector Super Single', 'Mattress Protector, Fitted.\r\nSuper Single\r\nBrand new in wrap.', 20.00, 'furniture', 'I00007_1_1756247051.jpg', 'Student Center', 'like_new', '2025-08-26 22:24:11', '2025-08-27 02:58:05', 'active', 2),
('I00008', 'U00001', 'T-Shirt', 'Black\r\nNew', 30.00, 'clothing', 'I00008_1_1756247236.jpg', 'Student Union', 'new', '2025-08-26 22:27:16', '2025-08-27 02:56:03', 'sold', 2),
('I00009', 'U00001', 'Mirror', 'good', 200.00, 'furniture', 'I00009_1_1756264675.jpg', 'Campus Security Office', 'like_new', '2025-08-27 03:17:55', '2025-08-27 03:22:15', 'sold', 2),
('I00010', 'U00001', 'Pickel ball racket', 'good', 200.00, 'sports', 'I00010_1_1756267518.jpg', 'Dormitory Lobby', 'new', '2025-08-27 04:05:18', '2025-08-27 04:12:13', 'sold', 2),
('I00011', 'U00002', 'Apple Watch Series 7 45mm GPS Green Alu Sport Band Full Set', 'Good', 300.00, 'electronics', 'I00011_1_1756268227.jpg', 'Parking Lot A', 'new', '2025-08-27 04:17:07', '2025-08-29 11:33:03', 'sold', 2),
('I00012', 'U00002', 'Driving book', 'good', 10.00, 'books', 'I00012_1_1756268257.jpg', 'Cafeteria', 'like_new', '2025-08-27 04:17:37', '2025-08-27 05:38:09', 'sold', 2),
('I00013', 'U00002', 'Racket', 'good', 200.00, 'sports', 'I00013_1_1756268289.jpg', 'Study Hall', 'like_new', '2025-08-27 04:18:09', '2025-08-27 05:25:05', 'active', 2),
('I00014', 'U00002', 'Mirror full', 'good', 30.00, 'furniture', 'I00014_1_1756268325.jpg', 'Student Center', 'like_new', '2025-08-27 04:18:45', '2025-08-27 05:08:18', 'sold', 2),
('I00015', 'U00002', 'Mirror full body', 'Very good', 30.00, 'furniture', 'I00015_1_1756273483.jpg', 'Main Library Entrance', 'new', '2025-08-27 05:44:43', '2025-08-27 06:38:35', 'active', 2),
('I00016', 'U00002', 'Racket Yonex', 'good', 300.00, 'sports', 'I00016_1_1756273507.jpg', 'Computer Lab', 'like_new', '2025-08-27 05:45:07', '2025-08-27 05:55:46', 'sold', 2),
('I00017', 'U00001', 'Racket Yonex', 'asdasd', 300.00, 'food', 'I00017_1_1756467109.jpg', 'Main Library Entrance', 'new', '2025-08-29 11:31:49', '2025-08-29 11:31:49', 'active', 0),
('I00018', 'U00002', 'Apple Watch Series 7 45mm GPS Green Alu Sport Band Full Set', 'Very good', 200.00, 'electronics', 'I00018_1_1756885527.jpg', 'Academic Building Entrance', 'like_new', '2025-09-03 07:45:27', '2025-09-03 07:45:27', 'active', 0),
('I00019', 'U00002', 'Book', 'Good', 20.00, 'books', 'I00019_1_1756885570.jpg', 'Sports Complex', 'like_new', '2025-09-03 07:46:10', '2025-09-03 07:46:10', 'active', 0),
('I00020', 'U00002', 'Pickel ball racket', 'Good', 200.00, 'sports', 'I00020_1_1756885662.jpg', 'Academic Building Entrance', 'like_new', '2025-09-03 07:47:42', '2025-09-03 07:47:42', 'active', 0),
('I00021', 'U00002', 'iphone', 'Good quality', 1000.00, 'electronics', 'I00021_1_1756885701.jpg', 'Study Hall', 'like_new', '2025-09-03 07:48:21', '2025-09-03 08:05:27', 'sold', 2);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` varchar(20) NOT NULL,
  `user_id` varchar(10) NOT NULL,
  `sender_id` varchar(10) DEFAULT NULL,
  `item_id` varchar(20) DEFAULT NULL,
  `notification_type` enum('new_message','new_order','order_status','system') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `sender_id`, `item_id`, `notification_type`, `title`, `message`, `is_read`, `created_at`, `updated_at`) VALUES
('NOT00001', 'U00001', 'U00002', 'I00006', 'new_order', 'New Order Placed', 'Admin placed an order for LYRA Germany water-soluble color pencils', 1, '2025-08-26 22:44:47', '2025-08-26 22:45:24'),
('NOT00002', 'U00001', 'U00002', 'I00006', 'new_message', 'New Message', 'Admin sent you a message about LYRA Germany water-soluble color pencils', 1, '2025-08-26 22:45:06', '2025-08-26 22:45:24'),
('NOT00003', 'U00002', 'U00001', 'I00006', 'new_message', 'New Message', 'Wong sent you a message about LYRA Germany water-soluble color pencils', 1, '2025-08-26 22:45:29', '2025-08-26 22:46:37'),
('NOT00004', 'U00002', 'U00001', 'I00006', 'new_message', 'New Message', 'Wong sent you a message about LYRA Germany water-soluble color pencils', 1, '2025-08-26 22:45:59', '2025-08-26 22:46:37'),
('NOT00005', 'U00001', 'U00002', 'I00006', 'new_message', 'New Message', 'Admin sent you a message about LYRA Germany water-soluble color pencils', 1, '2025-08-26 22:46:41', '2025-08-26 22:47:59'),
('NOT00006', 'U00002', 'U00001', 'I00006', '', 'Payment Successful', 'You paid 20 coins for order ORD00001.', 1, '2025-08-26 22:46:59', '2025-08-26 22:47:10'),
('NOT00007', 'U00001', 'U00002', 'I00005', 'new_order', 'New Order Placed', 'Admin placed an order for Automatic License Book', 1, '2025-08-27 02:51:47', '2025-09-03 08:04:49'),
('NOT00008', 'U00001', 'U00002', 'I00008', 'new_order', 'New Order Placed', 'Admin placed an order for T-Shirt', 1, '2025-08-27 02:55:11', '2025-09-03 08:04:49'),
('NOT00009', 'U00002', 'U00001', 'I00008', '', 'Payment Successful', 'You paid 30 coins for order ORD00003.', 1, '2025-08-27 02:56:03', '2025-08-27 03:02:19'),
('NOT00010', 'U00001', 'U00002', 'I00007', 'new_order', 'New Order Placed', 'Admin placed an order for Mattress Protector Super Single', 1, '2025-08-27 02:58:07', '2025-09-03 08:04:49'),
('NOT00011', 'U00001', 'U00002', 'I00001', 'new_order', 'New Order Placed', 'Admin placed an order for Apple Watch Series 7 ', 1, '2025-08-27 03:01:59', '2025-09-03 08:04:49'),
('NOT00012', 'U00001', 'U00002', 'I00003', 'new_order', 'New Order Placed', 'Admin placed an order for Realme 11 5G 8/256GB Original Set Klang Shah Alam', 1, '2025-08-27 03:02:45', '2025-09-03 08:04:49'),
('NOT00013', 'U00002', 'U00001', 'I00003', '', 'Payment Successful', 'You paid 490 coins for order ORD00006.', 1, '2025-08-27 03:03:17', '2025-08-27 05:12:47'),
('NOT00014', 'U00001', 'U00002', 'I00004', 'new_order', 'New Order Placed', 'Admin placed an order for YONEX Astrox 100zz 3ug5 and free training racket and bag.', 1, '2025-08-27 03:10:56', '2025-09-03 08:04:49'),
('NOT00015', 'U00001', 'U00002', 'I00004', 'new_message', 'New Message', 'Admin sent you a message about YONEX Astrox 100zz 3ug5 and free training racket and bag.', 1, '2025-08-27 03:11:09', '2025-09-03 08:04:49'),
('NOT00016', 'U00001', 'U00002', 'I00009', 'new_order', 'New Order Placed', 'Admin placed an order for Mirror', 1, '2025-08-27 03:20:52', '2025-09-03 08:04:49'),
('NOT00017', 'U00001', 'U00002', 'I00009', 'new_message', 'New Message', 'Admin sent you a message about Mirror', 1, '2025-08-27 03:21:21', '2025-09-03 08:04:49'),
('NOT00018', 'U00002', 'U00001', 'I00009', '', 'Payment Successful', 'You paid 200 coins for order ORD00007.', 1, '2025-08-27 03:22:15', '2025-08-27 05:12:47'),
('NOT00019', 'U00001', 'U00002', 'I00004', 'new_order', 'New Order Placed', 'Admin placed an order for YONEX Astrox 100zz 3ug5 and free training racket and bag.', 1, '2025-08-27 03:32:06', '2025-09-03 08:04:49'),
('NOT00020', 'U00001', 'U00002', 'I00004', 'new_order', 'New Order Placed', 'Admin placed an order for YONEX Astrox 100zz 3ug5 and free training racket and bag.', 1, '2025-08-27 03:37:17', '2025-09-03 08:04:49'),
('NOT00021', 'U00002', 'U00001', 'I00004', '', 'Payment Successful', 'You paid 650 coins for order ORD00008.', 1, '2025-08-27 03:41:59', '2025-08-27 05:12:47'),
('NOT00022', 'U00001', 'U00002', 'I00002', 'new_order', 'New Order Placed', 'Admin placed an order for DIGICAM KITBEEZ', 1, '2025-08-27 03:51:28', '2025-09-03 08:04:49'),
('NOT00023', 'U00001', 'U00002', 'I00002', 'new_message', 'New Message', 'Admin sent you a message about DIGICAM KITBEEZ', 1, '2025-08-27 03:52:10', '2025-09-03 08:04:49'),
('NOT00024', 'U00001', 'U00002', 'I00010', 'new_order', 'New Order Placed', 'Admin placed an order for Pickel ball racket', 1, '2025-08-27 04:07:01', '2025-09-03 08:04:49'),
('NOT00025', 'U00001', 'U00002', 'I00010', 'new_message', 'New Message', 'Admin sent you a message about Pickel ball racket', 1, '2025-08-27 04:07:20', '2025-09-03 08:04:49'),
('NOT00026', 'U00002', 'U00001', 'I00010', '', 'Payment Successful', 'You paid 200 coins for order ORD00010.', 1, '2025-08-27 04:12:13', '2025-08-27 05:12:47'),
('NOT00027', 'U00002', 'U00001', 'I00014', 'new_order', 'New Order Placed', 'Wong placed an order for Mirror full', 1, '2025-08-27 05:05:15', '2025-08-27 05:12:47'),
('NOT00028', 'U00002', 'U00001', 'I00014', 'new_message', 'New Message', 'Wong sent you a message about Mirror full', 1, '2025-08-27 05:05:52', '2025-08-27 05:12:47'),
('NOT00029', 'U00001', 'U00002', 'I00014', '', 'Payment Successful', 'You paid 30 coins for order ORD00011.', 1, '2025-08-27 05:08:18', '2025-09-03 08:04:49'),
('NOT00030', 'U00002', 'U00001', 'I00013', 'new_order', 'New Order Placed', 'Wong placed an order for Racket', 1, '2025-08-27 05:25:07', '2025-09-03 07:49:08'),
('NOT00031', 'U00002', 'U00001', 'I00013', 'new_message', 'New Message', 'Wong sent you a message about Racket', 1, '2025-08-27 05:25:39', '2025-09-03 07:49:08'),
('NOT00032', 'U00002', 'U00001', 'I00012', 'new_order', 'New Order Placed', 'Wong placed an order for Driving book', 1, '2025-08-27 05:36:50', '2025-09-03 07:49:08'),
('NOT00033', 'U00002', 'U00001', 'I00012', 'new_message', 'New Message', 'Wong sent you a message about Driving book', 1, '2025-08-27 05:37:06', '2025-09-03 07:49:08'),
('NOT00034', 'U00001', 'U00002', 'I00012', '', 'Payment Successful', 'You paid 10 coins for order ORD00013.', 1, '2025-08-27 05:38:09', '2025-09-03 08:04:49'),
('NOT00035', 'U00002', 'U00001', 'I00016', 'new_order', 'New Order Placed', 'Wong placed an order for Racket Yonex', 1, '2025-08-27 05:53:35', '2025-09-03 07:49:08'),
('NOT00036', 'U00002', 'U00001', 'I00016', 'new_message', 'New Message', 'Wong sent you a message about Racket Yonex', 1, '2025-08-27 05:54:04', '2025-09-03 07:49:08'),
('NOT00037', 'U00001', 'U00002', 'I00016', '', 'Payment Successful', 'You paid 300 coins for order ORD00014.', 1, '2025-08-27 05:55:46', '2025-09-03 08:04:49'),
('NOT00038', 'U00002', 'U00001', 'I00015', 'new_order', 'New Order Placed', 'Wong placed an order for Mirror full body', 1, '2025-08-27 06:38:37', '2025-09-03 07:49:08'),
('NOT00039', 'U00002', 'U00001', 'I00015', 'new_message', 'New Message', 'Wong sent you a message about Mirror full body', 1, '2025-08-27 06:39:15', '2025-09-03 07:49:08'),
('NOT00040', 'U00002', 'U00001', 'I00011', 'new_order', 'New Order Placed', 'Wong placed an order for Apple Watch Series 7 45mm GPS Green Alu Sport Band Full Set', 1, '2025-08-29 11:32:38', '2025-09-03 07:49:08'),
('NOT00041', 'U00002', 'U00001', 'I00011', 'new_message', 'New Message', 'Wong sent you a message about Apple Watch Series 7 45mm GPS Green Alu Sport Band Full Set', 1, '2025-08-29 11:32:52', '2025-09-03 07:49:08'),
('NOT00042', 'U00001', 'U00002', 'I00011', '', 'Payment Successful', 'You paid 300 coins for order ORD00016.', 1, '2025-08-29 11:33:03', '2025-09-03 08:04:49'),
('NOT00043', 'U00002', 'U00001', 'I00021', 'new_order', 'New Order Placed', 'Wong placed an order for iphone', 1, '2025-09-03 07:52:18', '2025-09-03 08:04:09'),
('NOT00044', 'U00002', 'U00001', 'I00021', 'new_message', 'New Message', 'Wong sent you a message about iphone', 1, '2025-09-03 07:52:51', '2025-09-03 08:04:09'),
('NOT00045', 'U00001', 'U00002', 'I00021', 'new_message', 'New Message', 'Admin sent you a message about iphone', 1, '2025-09-03 08:04:35', '2025-09-03 08:04:49'),
('NOT00046', 'U00001', 'U00002', 'I00021', '', 'Payment Successful', 'You paid 1,000 coins for order ORD00017.', 0, '2025-09-03 08:05:27', '2025-09-03 08:05:27');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` varchar(20) NOT NULL,
  `buyer_id` varchar(10) NOT NULL,
  `seller_id` varchar(10) NOT NULL,
  `item_id` varchar(20) NOT NULL,
  `order_status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `status` enum('pending','confirmed','completed','cancelled','redeemed') DEFAULT 'pending',
  `order_amount` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `pickup_location` varchar(255) NOT NULL,
  `pickup_time` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `buyer_id`, `seller_id`, `item_id`, `order_status`, `status`, `order_amount`, `total_amount`, `pickup_location`, `pickup_time`, `notes`, `created_at`, `updated_at`) VALUES
('ORD00001', 'U00002', 'U00001', 'I00006', 'completed', 'redeemed', 20.00, NULL, 'Computer Lab', NULL, 'Order created from item details page', '2025-08-26 22:44:47', '2025-08-26 22:49:06'),
('ORD00002', 'U00002', 'U00001', 'I00005', 'pending', 'pending', 20.00, NULL, 'Bus Stop', NULL, 'Order created from item details page', '2025-08-27 02:51:47', '2025-08-27 02:51:47'),
('ORD00003', 'U00002', 'U00001', 'I00008', 'completed', 'redeemed', 30.00, NULL, 'Student Union', NULL, 'Order created from item details page', '2025-08-27 02:55:11', '2025-08-29 11:33:53'),
('ORD00004', 'U00002', 'U00001', 'I00007', 'pending', 'pending', 20.00, NULL, 'Student Center', NULL, 'Order created from item details page', '2025-08-27 02:58:07', '2025-08-27 02:58:07'),
('ORD00005', 'U00002', 'U00001', 'I00001', 'pending', 'pending', 450.00, NULL, 'Main Library Entrance', NULL, 'Order created from item details page', '2025-08-27 03:01:59', '2025-08-27 03:01:59'),
('ORD00006', 'U00002', 'U00001', 'I00003', 'completed', 'redeemed', 490.00, NULL, 'Cafeteria', NULL, 'Order created from item details page', '2025-08-27 03:02:45', '2025-08-29 11:33:53'),
('ORD00007', 'U00002', 'U00001', 'I00009', 'completed', 'redeemed', 200.00, NULL, 'Campus Security Office', NULL, 'Order created from item details page', '2025-08-27 03:20:52', '2025-08-29 11:33:53'),
('ORD00008', 'U00002', 'U00001', 'I00004', 'completed', 'redeemed', 650.00, NULL, 'Student Center', NULL, 'Order created from item details page', '2025-08-27 03:37:17', '2025-08-29 11:33:53'),
('ORD00009', 'U00002', 'U00001', 'I00002', 'pending', 'pending', 100.00, NULL, 'Study Hall', NULL, 'Order created from item details page', '2025-08-27 03:51:28', '2025-08-27 03:51:28'),
('ORD00010', 'U00002', 'U00001', 'I00010', 'completed', 'redeemed', 200.00, NULL, 'Dormitory Lobby', NULL, 'Order created from item details page', '2025-08-27 04:07:01', '2025-08-29 11:33:53'),
('ORD00011', 'U00001', 'U00002', 'I00014', 'completed', 'redeemed', 30.00, NULL, 'Student Center', NULL, 'Order created from item details page', '2025-08-27 05:05:15', '2025-08-27 05:13:17'),
('ORD00012', 'U00001', 'U00002', 'I00013', 'pending', 'pending', 200.00, NULL, 'Study Hall', NULL, 'Order created from item details page', '2025-08-27 05:25:07', '2025-08-27 05:25:07'),
('ORD00013', 'U00001', 'U00002', 'I00012', 'completed', 'redeemed', 10.00, NULL, 'Cafeteria', NULL, 'Order created from item details page', '2025-08-27 05:36:50', '2025-08-27 06:01:15'),
('ORD00014', 'U00001', 'U00002', 'I00016', 'completed', 'redeemed', 300.00, NULL, 'Computer Lab', NULL, 'Order created from item details page', '2025-08-27 05:53:35', '2025-08-27 06:01:15'),
('ORD00015', 'U00001', 'U00002', 'I00015', 'pending', 'pending', 30.00, NULL, 'Main Library Entrance', NULL, 'Order created from item details page', '2025-08-27 06:38:37', '2025-08-27 06:38:37'),
('ORD00016', 'U00001', 'U00002', 'I00011', 'completed', 'redeemed', 300.00, NULL, 'Parking Lot A', NULL, 'Order created from item details page', '2025-08-29 11:32:38', '2025-09-03 08:07:09'),
('ORD00017', 'U00001', 'U00002', 'I00021', 'completed', 'redeemed', 1000.00, NULL, 'Study Hall', NULL, 'Order created from item details page', '2025-09-03 07:52:18', '2025-09-03 08:07:09');

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `rating_id` varchar(20) NOT NULL,
  `order_id` varchar(20) NOT NULL,
  `buyer_id` varchar(10) NOT NULL,
  `item_id` varchar(20) NOT NULL,
  `seller_id` varchar(10) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `feedback` text DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ratings`
--

INSERT INTO `ratings` (`rating_id`, `order_id`, `buyer_id`, `item_id`, `seller_id`, `rating`, `feedback`, `comment`, `created_at`, `updated_at`) VALUES
('RAT00001', 'ORD00001', 'U00002', 'I00006', 'U00001', 5, 'Good', NULL, '2025-08-26 22:47:05', '2025-08-26 22:47:05'),
('RAT00002', 'ORD00003', 'U00002', 'I00008', 'U00001', 5, 'good', NULL, '2025-08-27 02:56:09', '2025-08-27 02:56:09'),
('RAT00003', 'ORD00006', 'U00002', 'I00003', 'U00001', 5, 'good', NULL, '2025-08-27 03:03:26', '2025-08-27 03:03:26'),
('RAT00004', 'ORD00008', 'U00002', 'I00004', 'U00001', 5, 'good', NULL, '2025-08-27 03:42:05', '2025-08-27 03:42:05'),
('RAT00005', 'ORD00010', 'U00002', 'I00010', 'U00001', 5, 'good', NULL, '2025-08-27 04:12:27', '2025-08-27 04:12:27'),
('RAT00006', 'ORD00011', 'U00001', 'I00014', 'U00002', 5, 'good', NULL, '2025-08-27 05:08:26', '2025-08-27 05:08:26'),
('RAT00007', 'ORD00013', 'U00001', 'I00012', 'U00002', 5, 'Good', NULL, '2025-08-27 05:38:15', '2025-08-27 05:38:15'),
('RAT00008', 'ORD00014', 'U00001', 'I00016', 'U00002', 5, 'good', NULL, '2025-08-27 05:56:01', '2025-08-27 05:56:01'),
('RAT00009', 'ORD00016', 'U00001', 'I00011', 'U00002', 5, 'asdioj\'', NULL, '2025-08-29 11:33:09', '2025-08-29 11:33:09'),
('RAT00010', 'ORD00017', 'U00001', 'I00021', 'U00002', 5, 'Good seller', NULL, '2025-09-03 08:05:39', '2025-09-03 08:05:39');

-- --------------------------------------------------------

--
-- Table structure for table `redeem_requests`
--

CREATE TABLE `redeem_requests` (
  `id` int(11) NOT NULL,
  `seller_id` varchar(10) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `account_details` text NOT NULL,
  `status` enum('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `redeem_requests`
--

INSERT INTO `redeem_requests` (`id`, `seller_id`, `amount`, `payment_method`, `account_details`, `status`, `admin_notes`, `processed_at`, `created_at`, `updated_at`) VALUES
(6, 'U00001', 20.00, 'bank', '3245678643', 'approved', NULL, NULL, '2025-08-27 06:48:33', '2025-08-27 06:49:06'),
(7, 'U00002', 30.00, 'bank', '3245678643', 'approved', NULL, NULL, '2025-08-27 13:13:08', '2025-08-27 13:13:17'),
(8, 'U00002', 310.00, 'bank', '3245678643', 'approved', NULL, NULL, '2025-08-27 14:01:04', '2025-08-27 14:01:15'),
(9, 'U00001', 1570.00, 'bank', '3245678643', 'approved', NULL, NULL, '2025-08-29 19:33:27', '2025-08-29 19:33:53'),
(10, 'U00002', 1300.00, 'bank', '3245678643', 'approved', NULL, NULL, '2025-09-03 16:06:41', '2025-09-03 16:07:09');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(15) NOT NULL,
  `user_id` varchar(10) NOT NULL,
  `session_token` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `session_token`, `created_at`, `expires_at`) VALUES
('SESS0000000001', 'U00002', '87576412cea276b1c9b82c3769d85cda3ba3146a447e0a08079166d7c41eca1e', '2025-07-23 03:18:48', '2025-07-23 21:18:48'),
('SESS0000000002', 'U00002', '88c7f60149f650e4c102529adfa5d97e3916c62128afe3ef769686b1df68fe59', '2025-07-23 03:44:23', '2025-07-23 21:44:23');

-- --------------------------------------------------------

--
-- Table structure for table `universities`
--

CREATE TABLE `universities` (
  `id` varchar(10) NOT NULL,
  `name` varchar(255) NOT NULL,
  `domain` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `universities`
--

INSERT INTO `universities` (`id`, `name`, `domain`, `created_at`) VALUES
('UNI00001', 'Universiti Malaya (UM)', 'um.edu.my', '2025-07-23 01:01:34'),
('UNI00002', 'Universiti Putra Malaysia (UPM)', 'upm.edu.my', '2025-07-23 01:01:34'),
('UNI00003', 'Universiti Kebangsaan Malaysia (UKM)', 'ukm.edu.my', '2025-07-23 01:01:34'),
('UNI00004', 'Universiti Sains Malaysia (USM)', 'usm.edu.my', '2025-07-23 01:01:34'),
('UNI00005', 'Universiti Teknologi Malaysia (UTM)', 'utm.edu.my', '2025-07-23 01:01:34'),
('UNI00006', 'Universiti Utara Malaysia (UUM)', 'uum.edu.my', '2025-07-23 01:01:34'),
('UNI00007', 'Universiti Malaysia Sabah (UMS)', 'ums.edu.my', '2025-07-23 01:01:34'),
('UNI00008', 'Universiti Malaysia Sarawak (UNIMAS)', 'unimas.edu.my', '2025-07-23 01:01:34'),
('UNI00009', 'Universiti Malaysia Pahang (UMP)', 'ump.edu.my', '2025-07-23 01:01:34'),
('UNI00010', 'Universiti Malaysia Perlis (UNIMAP)', 'unimap.edu.my', '2025-07-23 01:01:34'),
('UNI00011', 'Universiti Malaysia Terengganu (UMT)', 'umt.edu.my', '2025-07-23 01:01:34'),
('UNI00012', 'Universiti Malaysia Kelantan (UMK)', 'umk.edu.my', '2025-07-23 01:01:34'),
('UNI00013', 'Universiti Teknologi MARA (UiTM)', 'uitm.edu.my', '2025-07-23 01:01:34'),
('UNI00015', 'Universiti Tunku Abdul Rahman (UTAR)', 'utar.edu.my', '2025-07-23 01:01:34'),
('UNI00016', 'Taylor\'s University', 'taylors.edu.my', '2025-07-23 01:01:34'),
('UNI00017', 'Sunway University', 'sunway.edu.my', '2025-07-23 01:01:34'),
('UNI00018', 'Monash University Malaysia', 'monash.edu.my', '2025-07-23 01:01:34'),
('UNI00019', 'Nottingham University Malaysia', 'nottingham.edu.my', '2025-07-23 01:01:34'),
('UNI00020', 'Heriot-Watt University Malaysia', 'hw.ac.uk', '2025-07-23 01:01:34'),
('UNI00021', 'First City University College', 'firstcity.edu.my', '2025-07-23 01:01:34');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` varchar(10) NOT NULL,
  `student_id` varchar(50) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `university_id` varchar(10) NOT NULL,
  `school_name` varchar(255) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'default-avatar.png',
  `user_level` enum('bronze','silver','gold','diamond') DEFAULT 'bronze',
  `uni_coins` decimal(10,2) DEFAULT 0.00,
  `seller_wallet` decimal(10,2) DEFAULT 0.00,
  `is_admin` tinyint(1) DEFAULT 0,
  `is_verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `student_id`, `first_name`, `last_name`, `email`, `password_hash`, `university_id`, `school_name`, `contact_number`, `profile_picture`, `user_level`, `uni_coins`, `seller_wallet`, `is_admin`, `is_verified`, `created_at`, `updated_at`) VALUES
('U00001', 'B2376', 'Wong', 'Shan Kang', 'wskang1230@student.firstcity.edu.my', '$2y$10$HNMk3w/ONbMUohZNeFCoXeb28QnIEqewUoN7kE2ttrhMMQ4UHKoda', 'UNI00021', NULL, NULL, 'default-avatar.png', 'bronze', 160.00, 0.00, 0, 0, '2025-08-26 16:36:37', '2025-09-03 08:05:27'),
('U00002', 'B23761', 'Admin', 'Wong', 'wskang1230@admin.firstcity.edu.my', '$2y$10$E49L.Bxde3zIRkhP7wsVDOVTZcgsLj1VamRLG.7GtKotydgMVt2DK', 'UNI00021', NULL, NULL, 'avatar_U00002_1756248921.png', 'bronze', 60.00, 0.00, 1, 0, '2025-08-26 22:43:39', '2025-09-03 08:07:09');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_item` (`user_id`,`item_id`),
  ADD KEY `item_id` (`item_id`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_chat_messages_sender` (`sender_id`),
  ADD KEY `idx_chat_messages_receiver` (`receiver_id`),
  ADD KEY `idx_chat_messages_item` (`item_id`),
  ADD KEY `idx_chat_messages_created_at` (`created_at`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_rating` (`rating`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `seller_id` (`seller_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user_id` (`user_id`),
  ADD KEY `idx_notifications_sender_id` (`sender_id`),
  ADD KEY `idx_notifications_item_id` (`item_id`),
  ADD KEY `idx_notifications_type` (`notification_type`),
  ADD KEY `idx_notifications_is_read` (`is_read`),
  ADD KEY `idx_notifications_created_at` (`created_at`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_orders_buyer_id` (`buyer_id`),
  ADD KEY `idx_orders_seller_id` (`seller_id`),
  ADD KEY `idx_orders_item_id` (`item_id`),
  ADD KEY `idx_orders_status` (`order_status`),
  ADD KEY `idx_orders_created_at` (`created_at`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`rating_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `buyer_id` (`buyer_id`),
  ADD KEY `seller_id` (`seller_id`);

--
-- Indexes for table `redeem_requests`
--
ALTER TABLE `redeem_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `seller_id` (`seller_id`),
  ADD KEY `status` (`status`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `session_token` (`session_token`),
  ADD KEY `idx_sessions_token` (`session_token`),
  ADD KEY `idx_sessions_user_id` (`user_id`);

--
-- Indexes for table `universities`
--
ALTER TABLE `universities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `domain` (`domain`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `university_id` (`university_id`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_users_student_id` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `redeem_requests`
--
ALTER TABLE `redeem_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
