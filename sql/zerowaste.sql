-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 21, 2025 at 07:30 AM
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
-- Database: `zerowaste`
--

-- --------------------------------------------------------

--
-- Table structure for table `contact`
--

CREATE TABLE `contact` (
  `ContactID` int(11) NOT NULL,
  `FirstName` varchar(20) NOT NULL,
  `LastName` varchar(20) NOT NULL,
  `Email` varchar(50) NOT NULL,
  `Message` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact`
--

INSERT INTO `contact` (`ContactID`, `FirstName`, `LastName`, `Email`, `Message`) VALUES
(1, 'kash', 'patel', 'kash@gmail.com', 'can we donate any type of food?');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `FeedbackId` int(11) NOT NULL,
  `UserId` int(11) DEFAULT NULL,
  `Rating` tinyint(1) DEFAULT NULL CHECK (`Rating` between 1 and 5),
  `Comments` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`FeedbackId`, `UserId`, `Rating`, `Comments`) VALUES
(1, 8, 5, 'nice service'),
(2, 9, 3, 'good but can improve'),
(3, 5, 5, 'Loved how quickly my donation was picked up!'),
(4, 6, 3, 'Website is fine, but needs better mobile view.'),
(5, 2, 4, 'Volunteers were polite and helpful.'),
(6, 9, 2, 'Had trouble submitting donation request.'),
(7, 8, 5, 'Excellent initiative for reducing food waste.'),
(8, 1, 5, 'Wonderful effort, keep up the good work!'),
(9, 4, 4, 'Good experience, but volunteer assignment took time.'),
(10, 3, 5, 'Great platform! Easy to donate and track food.'),
(13, 8, 5, 'working well');

-- --------------------------------------------------------

--
-- Table structure for table `fooddonation`
--

CREATE TABLE `fooddonation` (
  `DonationId` int(11) NOT NULL,
  `UserId` int(11) DEFAULT NULL,
  `FoodName` varchar(100) NOT NULL,
  `FoodType` enum('Vegetarian','Non-Vegetarian') NOT NULL,
  `Quantity` varchar(50) NOT NULL,
  `ExpiryDate` datetime NOT NULL,
  `PickupAddress` varchar(255) NOT NULL,
  `PickupDateTime` datetime NOT NULL,
  `StatusId` int(11) DEFAULT 1,
  `SpecialNotes` text DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fooddonation`
--

INSERT INTO `fooddonation` (`DonationId`, `UserId`, `FoodName`, `FoodType`, `Quantity`, `ExpiryDate`, `PickupAddress`, `PickupDateTime`, `StatusId`, `SpecialNotes`, `CreatedAt`) VALUES
(2, 2, 'Chicken Sandwich', 'Non-Vegetarian', '5', '2025-10-25 00:00:00', '456 Queen St, Toronto', '2025-10-24 12:00:00', 3, 'Wrap in paper bag', '2025-10-23 21:07:00'),
(3, 3, 'Carrots', 'Vegetarian', '20', '2025-11-02 00:00:00', '789 King St, Toronto', '2025-10-25 09:00:00', 1, 'Organic', '2025-10-23 21:07:00'),
(4, 2, 'Cheese Blocks', 'Vegetarian', '8', '2025-11-01 00:00:00', '123 Main St, Toronto', '2025-10-25 11:00:00', 1, 'Keep chilled', '2025-10-23 21:07:00'),
(5, 4, 'Chicken Nuggets', 'Non-Vegetarian', '15', '2025-11-10 00:00:00', '321 Bay St, Toronto', '2025-10-26 14:00:00', 4, 'Pack separately', '2025-10-23 21:07:00'),
(6, 9, 'Dal rice sabji chapati', 'Vegetarian', '10plate pe', '2025-10-25 00:00:00', 'shiker', '2025-10-24 20:00:00', 4, NULL, '2025-10-24 13:21:45'),
(7, 8, 'Mexican bhel', 'Vegetarian', '20 packets', '2025-10-25 00:00:00', 'bardoli', '2025-10-24 19:00:00', 4, 'keep cool\r\n', '2025-10-24 13:25:42'),
(8, 8, 'Cooked rice', 'Vegetarian', '5kg', '2025-10-25 00:00:00', 'shiker', '2025-10-25 18:00:00', 4, NULL, '2025-10-25 12:28:39'),
(9, 8, 'Fresh fruits', 'Vegetarian', '2 dozen', '2025-10-28 00:00:00', 'valod', '2025-10-25 19:00:00', 4, 'keep refrigerated', '2025-10-25 12:30:06'),
(10, 8, 'Cooked rice', 'Vegetarian', '5kg', '2025-10-27 00:00:00', 'Valod', '2025-10-27 10:30:00', 4, NULL, '2025-10-26 14:59:56'),
(11, 9, 'Chicken biryani', 'Vegetarian', '50 plate per person', '2025-10-28 00:00:00', 'valod', '2025-10-27 20:30:00', 4, NULL, '2025-10-27 13:51:45'),
(12, 8, 'Manchurian, sandwich, catchup', 'Vegetarian', '20 pieces', '2025-10-31 00:00:00', 'UTU MALIBA BALU KAKA CANTEEN', '2025-10-30 09:00:00', 4, 'Handle With Care....Fragile It is  ', '2025-10-30 03:31:11'),
(13, 8, 'Fruits', 'Vegetarian', '2 dozen', '2025-11-01 00:00:00', 'bardoli', '2025-10-30 20:45:00', 4, 'keep refrigerated', '2025-10-30 15:09:31'),
(16, 8, 'Dal rice', 'Vegetarian', '10 plate', '2025-11-02 00:00:00', 'shiker', '2025-11-02 13:15:00', 1, NULL, '2025-11-02 06:45:24'),
(17, 8, 'Dal rice', 'Vegetarian', '10 plate', '2025-11-02 00:00:00', 'shiker', '2025-11-02 13:15:00', 4, NULL, '2025-11-02 06:45:30'),
(18, 17, 'Pav bhaji', 'Vegetarian', '20 plates', '2025-11-03 00:00:00', '23, patel street, shiker', '2025-11-02 19:46:00', 4, NULL, '2025-11-02 14:17:24'),
(19, 8, 'Fruits', 'Vegetarian', '2 dozen', '2025-11-11 00:00:00', 'shiker', '2025-11-02 20:00:00', 1, 'keep refrigerated', '2025-11-02 14:26:14'),
(20, 8, 'Chicken biryani', 'Non-Vegetarian', '20 plates', '2025-11-03 00:00:00', 'shiker', '2025-11-03 20:50:00', 4, NULL, '2025-11-02 15:20:42'),
(21, 8, 'Dal makhni', 'Vegetarian', '6 plates', '2025-11-04 00:00:00', 'Bardoli', '2025-11-03 11:15:00', 4, NULL, '2025-11-03 04:41:29'),
(22, 8, 'Manchurian', 'Vegetarian', '6 plates', '2025-11-04 00:00:00', 'Bardoli', '2025-11-03 11:30:00', 4, NULL, '2025-11-03 04:56:02'),
(23, 8, 'Dal makhni', 'Vegetarian', '20 plate', '2025-11-06 00:00:00', 'bardoli', '2025-11-05 11:42:00', 4, NULL, '2025-11-05 05:12:14'),
(26, 8, 'Dal makhni', 'Vegetarian', '6 plates', '2025-11-05 00:00:00', 'bardoli', '2025-11-05 12:15:00', 4, NULL, '2025-11-05 05:46:12'),
(27, 8, 'Pav bhaji', 'Vegetarian', '10 plate', '2025-11-19 00:00:00', 'Shiker', '2025-11-18 14:04:00', 4, '', '2025-11-18 06:35:24'),
(28, 8, 'Chicken biryani', 'Non-Vegetarian', '20 plates', '2025-11-20 00:00:00', 'Bardoli', '2025-11-19 11:01:00', 1, '', '2025-11-19 04:31:53');

-- --------------------------------------------------------

--
-- Table structure for table `status`
--

CREATE TABLE `status` (
  `SId` int(11) NOT NULL,
  `StatusName` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `status`
--

INSERT INTO `status` (`SId`, `StatusName`) VALUES
(2, 'Assigned'),
(5, 'Declined'),
(4, 'Delivered'),
(1, 'Pending'),
(3, 'Pickup');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `UserId` int(11) NOT NULL,
  `Fname` varchar(20) NOT NULL,
  `Lname` varchar(20) NOT NULL,
  `Phone` varchar(15) NOT NULL,
  `Email` varchar(30) NOT NULL,
  `Role` enum('Donor','Volunteer','Admin') NOT NULL,
  `Password` varchar(255) NOT NULL,
  `IsActive` tinyint(1) DEFAULT 1,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `Updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `RewardPoints` int(11) DEFAULT 0,
  `DonorLevel` varchar(20) DEFAULT 'Bronze'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`UserId`, `Fname`, `Lname`, `Phone`, `Email`, `Role`, `Password`, `IsActive`, `CreatedAt`, `Updated_at`, `RewardPoints`, `DonorLevel`) VALUES
(1, 'Admin', 'ZeroWaste', '8751521620', 'admin@zerowaste.com', 'Admin', '$2y$10$niNfsdHjPxYJuYmk8hccAO.a83iLPi9VnGv7TQ7uyKVcY19YjSB9q', 1, '2025-10-23 21:39:58', '2025-10-29 11:09:33', 0, 'Bronze'),
(2, 'John', 'Doe', '123-456-7890', 'john.doe@example.com', 'Donor', 'password1', 0, '2025-10-23 21:02:56', '2025-11-02 07:19:57', 0, 'Bronze'),
(3, 'Jane', 'Smith', '234-567-8901', 'jane.smith@example.com', 'Volunteer', 'password2', 1, '2025-10-23 21:02:56', '2025-10-23 21:02:56', 0, 'Bronze'),
(4, 'Alice', 'Johnson', '345-678-9012', 'alice.johnson@example.com', 'Volunteer', 'password3', 1, '2025-10-23 21:02:56', '2025-10-25 13:10:39', 0, 'Bronze'),
(5, 'Bob', 'Brown', '456-789-0123', 'bob.brown@example.com', 'Donor', 'password4', 0, '2025-10-23 21:02:56', '2025-10-25 13:15:12', 0, 'Bronze'),
(6, 'Carol', 'Davis', '567-890-1234', 'carol.davis@example.com', 'Volunteer', 'password5', 1, '2025-10-23 21:02:56', '2025-10-23 21:02:56', 0, 'Bronze'),
(8, 'Kash', 'Patel', '9876543210', '23bmiit032@gmail.com', 'Donor', '$2y$10$e7B/ObJnG6uaNm1xV8JbSu6WOZ.sKxOGcyDhb8RxL3mFlWeB/5qdq', 1, '2025-10-24 13:14:32', '2025-11-19 04:31:53', 20, 'Bronze'),
(9, 'Pratham', 'Patel', '9273321300', 'prathampatel342@gmail.com', 'Volunteer', '$2y$10$OU7y8Vi6eJ7hybHFlIICU.6AdRAC0ZR/vDlP/vk5P2CavwEDFgWBO', 1, '2025-10-24 13:20:29', '2025-10-24 13:20:29', 0, 'Bronze'),
(10, 'Swayam', 'Desai', '6355816596', '23bmiit047@gmail.com', 'Donor', '$2y$10$uD6dl/W.r6Wy2GhF84gMAOzgMKSj598FHZHmVZHC1.grVNK7klx82', 1, '2025-10-30 03:26:09', '2025-11-05 05:50:56', 0, 'Bronze'),
(12, 'Aniket', 'Patel', '8958920538', '23bmiit016@gmail.com', 'Volunteer', '$2y$10$KEy95uD1a32Rb7TtCVTv4uLtts1oWF/6U4bRGRa98vJ6B7Qtl6CR6', 1, '2025-10-30 09:27:07', '2025-11-18 06:40:05', 10, 'Bronze'),
(16, 'Prathamm', 'Patel', '8754125621', 'clonepratham@gmail.com', 'Volunteer', '$2y$10$SQugpEMVI7NQmddHswGvXOhUlGNbTsvaLgYhNaE9jXigXpJiqzg/q', 1, '2025-11-02 06:21:05', '2025-11-18 14:47:55', 10, 'Bronze'),
(17, 'Shivangini', 'Patel', '8141217361', 'shivanginipatel52@gmail.com', 'Donor', '$2y$10$uk0u2iC56xouzUxTBwchsuFtO4mo2Ws1.EdgkGdvDsmCvyWXCW83W', 1, '2025-11-02 14:13:30', '2025-11-02 14:13:30', 0, 'Bronze'),
(18, 'Dhruv', 'Patel', '8454248787', '23bmiit114@gmail.com', 'Donor', '$2y$10$lNfE9VM5FQdIZ1NYnxvNkOsLMa69AgveWIfpMOaox9Ab5fm37jjGG', 1, '2025-11-03 03:59:09', '2025-11-03 03:59:09', 0, 'Bronze');

-- --------------------------------------------------------

--
-- Table structure for table `volunteerassignment`
--

CREATE TABLE `volunteerassignment` (
  `AssignmentId` int(11) NOT NULL,
  `DonationId` int(11) DEFAULT NULL,
  `UserId` int(11) DEFAULT NULL,
  `AssignedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `Responded_at` datetime DEFAULT NULL,
  `StatusId` int(11) DEFAULT 1,
  `DeliveryAddress` varchar(255) NOT NULL,
  `CompletionTime` datetime DEFAULT NULL,
  `ProofPhoto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `volunteerassignment`
--

INSERT INTO `volunteerassignment` (`AssignmentId`, `DonationId`, `UserId`, `AssignedAt`, `Responded_at`, `StatusId`, `DeliveryAddress`, `CompletionTime`, `ProofPhoto`) VALUES
(1, 1, 2, '2025-10-23 13:00:00', '2025-10-23 09:30:00', 2, '123 Main St, Toronto', '2025-10-23 11:00:00', 'proof1.jpg'),
(2, 2, 3, '2025-10-23 14:00:00', '2025-10-23 10:15:00', 3, '456 Queen St, Toronto', '2025-10-23 12:30:00', 'proof2.jpg'),
(3, 3, 4, '2025-10-24 12:00:00', '2025-10-24 18:51:06', 5, '789 King St, Toronto', NULL, NULL),
(4, 4, 2, '2025-10-24 13:30:00', '2025-10-24 10:00:00', 2, '123 Main St, Toronto', '2025-10-24 12:00:00', 'proof3.jpg'),
(5, 5, 5, '2025-10-25 18:00:00', '2025-10-25 14:30:00', 3, '321 Bay St, Toronto', '2025-10-25 16:30:00', 'proof4.jpg'),
(7, 1, 6, '2025-10-23 21:14:27', '2025-10-23 17:14:37', 4, 'abc', '2025-10-23 17:22:42', 'uploads/1761254562_70eb268ff4.jpg'),
(8, 2, 6, '2025-10-23 21:25:23', '2025-10-23 17:25:29', 3, '456 Queen St, Toronto', NULL, NULL),
(9, 6, 7, '2025-10-24 13:22:26', '2025-10-27 19:27:22', 5, 'shiker', NULL, NULL),
(10, 7, 9, '2025-10-24 13:27:45', '2025-10-24 18:58:29', 4, 'shiker', '2025-10-24 19:00:01', 'uploads/1761312601_3de93ae481.jpg'),
(11, 11, 9, '2025-10-27 14:09:04', '2025-10-27 19:39:09', 4, 'shiker', '2025-10-27 19:41:08', NULL),
(12, 10, 9, '2025-10-27 15:07:15', '2025-10-27 20:37:28', 5, 'Valod', NULL, NULL),
(13, 9, 9, '2025-10-27 15:13:50', '2025-10-27 20:43:57', 5, 'valod', NULL, NULL),
(14, 8, 9, '2025-10-27 15:23:32', '2025-10-27 21:08:58', 5, 'shiker', NULL, NULL),
(15, 10, 9, '2025-10-28 08:50:12', '2025-10-28 14:22:05', 4, 'Shiker', '2025-10-28 19:30:44', 'uploads/volunteer_proofs/volunteer_9_15_1761660044.jpg'),
(16, 12, 9, '2025-10-30 03:33:47', '2025-10-30 09:04:25', 4, 'Shiv Sadan Somnath Road Bilimora', '2025-10-30 09:05:46', 'uploads/volunteer_proofs/volunteer_9_16_1761795346.jpg'),
(17, 9, 12, '2025-10-30 09:39:07', '2025-10-30 15:09:24', 4, 'abc', '2025-10-30 15:12:17', 'uploads/volunteer_proofs/volunteer_12_17_1761817337.jpg'),
(18, 8, 12, '2025-10-30 09:44:36', '2025-10-30 15:18:10', 4, 'shiker', '2025-10-30 15:20:05', 'uploads/volunteer_proofs/volunteer_12_18_1761817805.jpg'),
(19, 5, 9, '2025-10-30 09:45:30', '2025-10-30 20:48:08', 5, '321 Bay St, Toronto', NULL, NULL),
(20, 5, 9, '2025-10-30 15:19:01', '2025-10-30 20:53:14', 4, 'kitchner', '2025-10-30 20:54:05', 'uploads/volunteer_proofs/volunteer_9_20_1761837845.jpg'),
(21, 13, 9, '2025-10-30 15:24:49', '2025-10-30 20:54:57', 4, 'bardoli', '2025-10-30 20:55:20', 'uploads/volunteer_proofs/volunteer_9_21_1761837920.jpg'),
(24, 17, 16, '2025-11-02 07:29:39', '2025-11-02 13:00:48', 5, 'shiker', NULL, NULL),
(25, 17, 16, '2025-11-02 07:33:09', '2025-11-02 13:03:23', 4, 'shiker', '2025-11-02 13:05:11', 'uploads/volunteer_proofs/volunteer_16_25_1762068911.jpg'),
(26, 18, 12, '2025-11-02 14:22:39', '2025-11-02 19:53:06', 4, 'shiker', '2025-11-02 19:54:06', 'uploads/volunteer_proofs/volunteer_12_26_1762093446.jpg'),
(27, 19, 12, '2025-11-02 14:26:55', '2025-11-02 19:58:14', 5, '', NULL, NULL),
(28, 20, 12, '2025-11-02 15:31:35', '2025-11-02 21:02:16', 4, 'valod', '2025-11-02 21:04:43', 'uploads/volunteer_proofs/volunteer_12_28_1762097683.jpg'),
(29, 21, 12, '2025-11-03 04:44:54', '2025-11-03 10:15:44', 4, 'Bardoli', '2025-11-03 10:16:30', 'uploads/volunteer_proofs/volunteer_12_29_1762145190.jpg'),
(30, 22, 12, '2025-11-03 04:56:25', '2025-11-03 10:27:23', 4, 'Isroli', '2025-11-03 10:27:47', 'uploads/volunteer_proofs/volunteer_12_30_1762145867.jpg'),
(31, 23, 12, '2025-11-05 05:13:42', '2025-11-05 10:44:18', 4, 'bardoli', '2025-11-05 10:44:58', 'uploads/volunteer_proofs/volunteer_12_31_1762319698.jpg'),
(32, 26, 12, '2025-11-05 05:47:34', '2025-11-05 11:18:10', 4, 'bardoli', '2025-11-05 11:19:09', 'uploads/volunteer_proofs/volunteer_12_32_1762321749.jpg'),
(33, 27, 12, '2025-11-18 06:37:45', '2025-11-18 12:09:21', 4, 'Bardoli', '2025-11-18 12:10:05', 'uploads/volunteer_proofs/volunteer_12_33_1763448005.jpg');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `contact`
--
ALTER TABLE `contact`
  ADD PRIMARY KEY (`ContactID`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`FeedbackId`),
  ADD KEY `UserId` (`UserId`);

--
-- Indexes for table `fooddonation`
--
ALTER TABLE `fooddonation`
  ADD PRIMARY KEY (`DonationId`),
  ADD KEY `UserId` (`UserId`),
  ADD KEY `StatusId` (`StatusId`);

--
-- Indexes for table `status`
--
ALTER TABLE `status`
  ADD PRIMARY KEY (`SId`),
  ADD UNIQUE KEY `StatusName` (`StatusName`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`UserId`),
  ADD UNIQUE KEY `Phone` (`Phone`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- Indexes for table `volunteerassignment`
--
ALTER TABLE `volunteerassignment`
  ADD PRIMARY KEY (`AssignmentId`),
  ADD KEY `DonationId` (`DonationId`),
  ADD KEY `UserId` (`UserId`),
  ADD KEY `StatusId` (`StatusId`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `contact`
--
ALTER TABLE `contact`
  MODIFY `ContactID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `FeedbackId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `fooddonation`
--
ALTER TABLE `fooddonation`
  MODIFY `DonationId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `status`
--
ALTER TABLE `status`
  MODIFY `SId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `UserId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `volunteerassignment`
--
ALTER TABLE `volunteerassignment`
  MODIFY `AssignmentId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`UserId`) REFERENCES `user` (`UserId`);

--
-- Constraints for table `fooddonation`
--
ALTER TABLE `fooddonation`
  ADD CONSTRAINT `fooddonation_ibfk_1` FOREIGN KEY (`UserId`) REFERENCES `user` (`UserId`),
  ADD CONSTRAINT `fooddonation_ibfk_2` FOREIGN KEY (`StatusId`) REFERENCES `status` (`SId`);

--
-- Constraints for table `volunteerassignment`
--
ALTER TABLE `volunteerassignment`
  ADD CONSTRAINT `volunteerassignment_ibfk_1` FOREIGN KEY (`DonationId`) REFERENCES `fooddonation` (`DonationId`),
  ADD CONSTRAINT `volunteerassignment_ibfk_2` FOREIGN KEY (`UserId`) REFERENCES `user` (`UserId`),
  ADD CONSTRAINT `volunteerassignment_ibfk_3` FOREIGN KEY (`StatusId`) REFERENCES `status` (`SId`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
