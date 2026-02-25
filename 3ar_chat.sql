-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 24, 2026 at 08:41 AM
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
-- Database: `3ar_chat`
--

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `contact_id` int(11) NOT NULL,
  `last_message_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contacts`
--

INSERT INTO `contacts` (`id`, `user_id`, `contact_id`, `last_message_at`) VALUES
(462, 2, 4, '2026-02-24 13:56:00'),
(571, 4, 4, '2026-02-24 12:26:45'),
(2647, 2, 3, '2026-02-24 14:39:52'),
(3175, 3, 2, '2026-02-24 14:39:52'),
(3187, 4, 2, '2026-02-24 14:40:07');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message_type` enum('text','image','video','document','voice') DEFAULT 'text',
  `content` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `duration` int(11) DEFAULT NULL COMMENT 'Duration in seconds for voice messages',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `deleted_for_sender` tinyint(1) DEFAULT 0,
  `deleted_for_receiver` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `message_type`, `content`, `file_path`, `file_name`, `file_size`, `duration`, `is_read`, `created_at`, `deleted_for_sender`, `deleted_for_receiver`) VALUES
(5, 3, 2, 'text', 'pak', NULL, NULL, NULL, NULL, 1, '2026-02-24 12:47:10', 1, 1),
(6, 2, 3, 'text', 'pak', NULL, NULL, NULL, NULL, 1, '2026-02-24 13:03:23', 1, 1),
(7, 2, 4, 'text', 'test', NULL, NULL, NULL, NULL, 1, '2026-02-24 13:12:21', 0, 1),
(8, 2, 4, 'text', 'test', NULL, NULL, NULL, NULL, 1, '2026-02-24 13:13:22', 0, 1),
(9, 2, 4, 'text', 'test', NULL, NULL, NULL, NULL, 1, '2026-02-24 13:13:23', 0, 1),
(10, 2, 4, 'text', '😊', NULL, NULL, NULL, NULL, 1, '2026-02-24 13:13:26', 0, 1),
(11, 2, 4, 'image', '', 'images/699d418ff1e83.png', 'brosur.png', 439782, NULL, 1, '2026-02-24 13:13:35', 0, 1),
(12, 4, 2, 'text', 'ayah', NULL, NULL, NULL, NULL, 1, '2026-02-24 13:28:54', 1, 0),
(13, 2, 4, 'text', 'TEST', NULL, NULL, NULL, NULL, 1, '2026-02-24 13:56:00', 0, 1),
(14, 3, 2, 'text', 'test', NULL, NULL, NULL, NULL, 1, '2026-02-24 14:39:52', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `stories`
--

CREATE TABLE `stories` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `media_type` enum('image','video','text') DEFAULT 'image',
  `media_path` varchar(255) DEFAULT NULL,
  `caption` text DEFAULT NULL,
  `background_color` varchar(20) DEFAULT '#1a1a2e',
  `text_color` varchar(20) DEFAULT '#ffffff',
  `created_at` datetime DEFAULT current_timestamp(),
  `expires_at` datetime DEFAULT (current_timestamp() + interval 24 hour)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stories`
--

INSERT INTO `stories` (`id`, `user_id`, `media_type`, `media_path`, `caption`, `background_color`, `text_color`, `created_at`, `expires_at`) VALUES
(1, 3, 'image', 'stories/699d30a861e67.png', 'Brosur', '#1a1a2e', '#ffffff', '2026-02-24 12:01:28', '2026-02-25 12:01:28');

-- --------------------------------------------------------

--
-- Table structure for table `story_views`
--

CREATE TABLE `story_views` (
  `id` int(11) NOT NULL,
  `story_id` int(11) NOT NULL,
  `viewer_id` int(11) NOT NULL,
  `viewed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `story_views`
--

INSERT INTO `story_views` (`id`, `story_id`, `viewer_id`, `viewed_at`) VALUES
(13, 1, 3, '2026-02-24 12:42:02'),
(15, 1, 2, '2026-02-24 13:08:30'),
(19, 1, 4, '2026-02-24 13:14:48');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `status` enum('online','offline') DEFAULT 'offline',
  `last_seen` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `avatar`, `bio`, `status`, `last_seen`, `created_at`, `updated_at`) VALUES
(2, 'Hadi', 'nurjamanhadi3@gmail.com', '$2y$10$Nr2LmMgVVAS/Ml4aSvHgY.6DEDvaBw342N8Dy3wOGcc42vpIYvI4m', 'avatars/699d2ee094fcf.jpg', 'Nurjaman Hadi', 'online', NULL, '2026-02-24 11:53:52', '2026-02-24 14:40:05'),
(3, 'Ambar', 'ambarmulyawan@gmail.com', '$2y$10$qqi/WWs1pP7543Ejw0D6EedjnsaveKLU7Ee1nD3kBeJv0bKWDH5XS', 'avatars/699d3aa220630.jpeg', '', 'offline', NULL, '2026-02-24 11:54:33', '2026-02-24 14:39:55'),
(4, 'Arkha', 'arkhalifi@gmail.com', '$2y$10$jEV3KFbP84/2slfgeLgTWO9skHohMSZPZSDg8D/j4LPUhVcR1XFcK', 'avatars/699d39fb66cff.png', '', 'offline', NULL, '2026-02-24 12:17:24', '2026-02-24 14:23:36');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_contact` (`user_id`,`contact_id`),
  ADD KEY `contact_id` (`contact_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_messages_sender` (`sender_id`),
  ADD KEY `idx_messages_receiver` (`receiver_id`),
  ADD KEY `idx_messages_created` (`created_at`),
  ADD KEY `idx_messages_read` (`is_read`);

--
-- Indexes for table `stories`
--
ALTER TABLE `stories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stories_user` (`user_id`),
  ADD KEY `idx_stories_expires` (`expires_at`);

--
-- Indexes for table `story_views`
--
ALTER TABLE `story_views`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_view` (`story_id`,`viewer_id`),
  ADD KEY `viewer_id` (`viewer_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3249;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `stories`
--
ALTER TABLE `stories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `story_views`
--
ALTER TABLE `story_views`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `contacts`
--
ALTER TABLE `contacts`
  ADD CONSTRAINT `contacts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `contacts_ibfk_2` FOREIGN KEY (`contact_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stories`
--
ALTER TABLE `stories`
  ADD CONSTRAINT `stories_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `story_views`
--
ALTER TABLE `story_views`
  ADD CONSTRAINT `story_views_ibfk_1` FOREIGN KEY (`story_id`) REFERENCES `stories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `story_views_ibfk_2` FOREIGN KEY (`viewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
