-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- 主機： 127.0.0.1
-- 產生時間： 2026-06-01 07:43:23
-- 伺服器版本： 10.4.32-MariaDB
-- PHP 版本： 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 資料庫： `imf_exam`
--

-- --------------------------------------------------------

--
-- 資料表結構 `bookmarks`
--

CREATE TABLE `bookmarks` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `bookmarks`
--

INSERT INTO `bookmarks` (`id`, `user_id`, `exam_id`, `created_at`) VALUES
(4, 4, 7, '2026-05-28 22:12:34');

-- --------------------------------------------------------

--
-- 資料表結構 `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `courses`
--

INSERT INTO `courses` (`id`, `code`, `name`, `category`, `created_at`) VALUES
(11, NULL, '經濟學（一）', '大一必修', '2026-05-27 16:57:39'),
(13, NULL, '會計學（一）', '大一必修', '2026-05-28 19:57:36'),
(14, NULL, '計算機概論與程式設計', '大一必修', '2026-05-28 19:58:44'),
(15, NULL, '會計學（二）', '大一必修', '2026-05-28 20:01:55'),
(16, NULL, '經濟學（二）', '大一必修', '2026-05-28 20:02:03'),
(17, NULL, '資料結構', '大一必修', '2026-05-28 20:02:14'),
(18, NULL, '線性代數', '大一必修', '2026-05-28 20:02:19'),
(19, NULL, '統計學（一）', '大二必修', '2026-05-28 20:02:43'),
(20, NULL, '統計學（二）', '大二必修', '2026-05-28 20:02:54'),
(21, NULL, '演算法', '大二必修', '2026-05-28 21:32:21'),
(22, NULL, '金融科技概論', '大二必修', '2026-05-28 21:32:32'),
(23, NULL, '財務管理', '大二必修', '2026-05-28 21:32:36'),
(25, NULL, '個體經濟學', '大二必修', '2026-05-28 21:33:11'),
(26, NULL, '總體經濟學', '大二必修', '2026-05-28 21:33:18'),
(27, NULL, '管理學', '大二必修', '2026-05-28 21:33:51'),
(28, NULL, '投資學', '大二必修', '2026-05-28 21:33:58'),
(31, NULL, '管理資訊系統', '大三必修', '2026-05-28 21:38:08'),
(32, NULL, '期貨與選擇權', '大三必修', '2026-05-28 21:38:20'),
(33, NULL, '公司理財', '大三必修', '2026-05-28 21:38:29'),
(34, NULL, '人工智慧理論與實作', '大三必修', '2026-05-28 21:38:44'),
(35, NULL, '財務報表分析', '大三必修', '2026-05-28 21:38:56');

-- --------------------------------------------------------

--
-- 資料表結構 `exams`
--

CREATE TABLE `exams` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `uploader_id` int(11) NOT NULL,
  `academic_year` smallint(6) NOT NULL,
  `semester` tinyint(4) NOT NULL,
  `exam_type` enum('midterm','final','quiz','homework') NOT NULL,
  `professor` varchar(50) DEFAULT NULL,
  `has_solution` tinyint(1) DEFAULT 0,
  `file_path` varchar(255) NOT NULL,
  `file_type` enum('pdf','image') DEFAULT 'pdf',
  `description` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `view_count` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `exams`
--

INSERT INTO `exams` (`id`, `course_id`, `uploader_id`, `academic_year`, `semester`, `exam_type`, `professor`, `has_solution`, `file_path`, `file_type`, `description`, `status`, `view_count`, `created_at`) VALUES
(4, 11, 3, 114, 1, 'midterm', '黃星華', 0, 'exam_6a182a8543d216.70833096.pdf', 'pdf', '', 'approved', 0, '2026-05-28 19:44:05'),
(5, 13, 3, 114, 1, 'quiz', '林瑞嘉', 1, 'exam_6a1846ef298e64.59142928.pdf', 'pdf', 'quiz 1', 'approved', 1, '2026-05-28 21:45:19'),
(7, 13, 4, 114, 1, 'quiz', '林瑞嘉', 1, 'exam_6a184ce0c38084.00669081.pdf', 'pdf', 'quiz 2', 'approved', 0, '2026-05-28 22:10:40'),
(8, 13, 4, 114, 1, 'quiz', '林瑞嘉', 1, 'exam_6a18502911fe41.43692198.pdf', 'pdf', 'quiz 3', 'approved', 0, '2026-05-28 22:24:41'),
(9, 13, 3, 113, 1, 'quiz', '林瑞嘉', 0, 'exam_6a185166c76ce2.27424755.pdf', 'pdf', 'ch1', 'approved', 0, '2026-05-28 22:29:58'),
(10, 13, 3, 113, 1, 'quiz', '林瑞嘉', 0, 'exam_6a18517a966eb4.50151072.pdf', 'pdf', 'ch2', 'approved', 0, '2026-05-28 22:30:18'),
(11, 13, 3, 114, 1, 'midterm', '林瑞嘉', 1, 'exam_6a1851c283cc32.50889086.pdf', 'pdf', '', 'approved', 0, '2026-05-28 22:31:30'),
(12, 27, 3, 111, 2, 'midterm', '蕭嬋', 0, 'exam_6a1852a272d426.44498369.pdf', 'pdf', '第二次期中', 'approved', 0, '2026-05-28 22:35:14'),
(13, 25, 3, 113, 1, 'midterm', '黃星華', 0, 'exam_6a1d1a033583f2.49124397.pdf', 'pdf', '', 'approved', 0, '2026-06-01 13:34:59'),
(14, 25, 3, 113, 1, 'final', '黃星華', 0, 'exam_6a1d1a1e937b10.62909447.pdf', 'pdf', '', 'approved', 0, '2026-06-01 13:35:26'),
(15, 20, 3, 111, 2, 'midterm', '巫佳煌', 0, 'exam_6a1d1ae8c28441.80445030.pdf', 'pdf', '第一次期中', 'approved', 0, '2026-06-01 13:38:48');

-- --------------------------------------------------------

--
-- 資料表結構 `ratings`
--

CREATE TABLE `ratings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `score` tinyint(4) NOT NULL CHECK (`score` between 1 and 5),
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `ratings`
--

INSERT INTO `ratings` (`id`, `user_id`, `exam_id`, `score`, `created_at`) VALUES
(1, 3, 4, 4, '2026-05-28 19:46:05'),
(2, 4, 7, 3, '2026-05-28 22:12:38');

-- --------------------------------------------------------

--
-- 資料表結構 `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nycu_id` varchar(20) NOT NULL,
  `display_name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('student','admin') DEFAULT 'student',
  `created_at` datetime DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `users`
--

INSERT INTO `users` (`id`, `nycu_id`, `display_name`, `email`, `password`, `role`, `created_at`, `last_login`) VALUES
(3, '113705000', 'Admin', NULL, '$2y$10$Hb41PziSGqQMPGbVTOf1Ju5ZOm07cP8.t4BGHSLhIsUbUIswlXuTS', 'admin', '2026-05-27 15:19:17', '2026-06-01 13:21:40'),
(4, '114705000', 'user', NULL, '$2y$10$JUK9SyOzEZBvOBm37D5EaOGBU49DIh.spK6XTnh69A6BKneCZLc82', 'student', '2026-05-27 16:58:19', '2026-05-28 22:23:56');

--
-- 已傾印資料表的索引
--

--
-- 資料表索引 `bookmarks`
--
ALTER TABLE `bookmarks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_bookmark` (`user_id`,`exam_id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- 資料表索引 `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- 資料表索引 `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `uploader_id` (`uploader_id`);

--
-- 資料表索引 `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_rating` (`user_id`,`exam_id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- 資料表索引 `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nycu_id` (`nycu_id`);

--
-- 在傾印的資料表使用自動遞增(AUTO_INCREMENT)
--

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `bookmarks`
--
ALTER TABLE `bookmarks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 已傾印資料表的限制式
--

--
-- 資料表的限制式 `bookmarks`
--
ALTER TABLE `bookmarks`
  ADD CONSTRAINT `bookmarks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookmarks_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;

--
-- 資料表的限制式 `exams`
--
ALTER TABLE `exams`
  ADD CONSTRAINT `exams_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  ADD CONSTRAINT `exams_ibfk_2` FOREIGN KEY (`uploader_id`) REFERENCES `users` (`id`);

--
-- 資料表的限制式 `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `ratings_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
