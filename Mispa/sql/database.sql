-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: localhost    Database: mispa
-- ------------------------------------------------------
-- Server version	8.0.30

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_type` enum('user','post','comment','community','report','setting') COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_id` int DEFAULT NULL,
  `old_value` text COLLATE utf8mb4_unicode_ci,
  `new_value` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_target` (`target_type`,`target_id`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,'user_role_changed','user',2,NULL,'Changed role from user to moderator',NULL,NULL,'2026-03-24 16:03:57'),(2,1,'post_deleted','post',5,NULL,'Deleted post for violating community guidelines',NULL,NULL,'2026-03-25 04:03:57'),(3,1,'setting_updated','setting',1,NULL,'Changed site_name to \"Mispa\"',NULL,NULL,'2026-03-23 16:03:57'),(4,2,'user_warned','user',3,NULL,'User warned via report #3. be careful with your post','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36','2026-03-28 05:03:46'),(5,2,'post_deleted','post',7,NULL,'Deleted via report #1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36','2026-03-28 05:04:14'),(6,2,'report_resolved','report',1,NULL,'Content deleted. you are not serious','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36','2026-03-28 05:04:14'),(7,1,'user_deleted','user',3,NULL,'Deleted user: sarahsmith','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36','2026-03-28 05:13:57'),(8,2,'user_warned','user',4,NULL,'User warned via report #4. Be careful in future','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36','2026-03-28 09:19:32'),(9,1,'user_role_changed','user',7,'user','admin','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36','2026-03-28 09:24:30');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `comments`
--

DROP TABLE IF EXISTS `comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `post_id` int NOT NULL,
  `parent_id` int DEFAULT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `score` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_post` (`post_id`),
  KEY `idx_parent` (`parent_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_3` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comments`
--

LOCK TABLES `comments` WRITE;
/*!40000 ALTER TABLE `comments` DISABLE KEYS */;
INSERT INTO `comments` VALUES (1,2,1,NULL,'The typed constants feature is a game changer!',45,'2026-03-25 15:03:47','2026-03-25 16:03:47'),(3,5,1,1,'Can\'t wait to refactor my codebase with this.',12,'2026-03-25 15:18:47','2026-03-25 16:03:47'),(4,1,2,NULL,'\"Never stop learning\" - has served me well throughout my career.',156,'2026-03-25 13:03:47','2026-03-25 16:03:47'),(5,4,2,4,'Great advice! The tech industry moves so fast.',34,'2026-03-25 14:03:47','2026-03-25 16:03:47'),(7,1,3,NULL,'My wallet is not ready for this...',78,'2026-03-25 11:03:47','2026-03-25 16:03:47'),(8,2,3,7,'Same here! So many games on my wishlist.',23,'2026-03-25 12:03:47','2026-03-25 16:03:47'),(10,5,5,NULL,'Don\'t forget about query optimization! Indexes are important but writing efficient queries matters too.',45,'2026-03-25 06:03:47','2026-03-25 16:03:47'),(11,2,6,NULL,'This is huge for clean energy!',234,'2026-03-25 15:18:47','2026-03-25 16:03:47'),(15,5,9,NULL,'Take my money! ­ƒÆ©',123,'2026-03-25 12:03:47','2026-03-25 16:03:47'),(16,2,10,NULL,'We definitely need better AI regulation frameworks.',67,'2026-03-25 10:03:47','2026-03-25 16:03:47'),(17,2,9,NULL,'wow amazing start 😎😎😎',0,'2026-03-27 22:17:11','2026-03-27 22:17:11'),(18,2,11,NULL,'I have always been wondering how these guys stays for solong before been caught',0,'2026-03-28 04:17:14','2026-03-28 04:17:14'),(19,2,5,NULL,'what languages exactly are trending right now?',0,'2026-03-28 04:33:46','2026-03-28 04:33:46'),(20,7,12,NULL,'very interestig to be',0,'2026-03-28 08:56:22','2026-03-28 08:56:22'),(21,2,12,20,'okay i will try it now',0,'2026-03-28 08:59:15','2026-03-28 08:59:15'),(22,2,12,NULL,'Good experience',0,'2026-03-28 08:59:35','2026-03-28 08:59:35');
/*!40000 ALTER TABLE `comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `communities`
--

DROP TABLE IF EXISTS `communities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `communities` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `icon_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `banner_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `creator_id` int NOT NULL,
  `member_count` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `creator_id` (`creator_id`),
  KEY `idx_name` (`name`),
  KEY `idx_member_count` (`member_count`),
  CONSTRAINT `communities_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `communities`
--

LOCK TABLES `communities` WRITE;
/*!40000 ALTER TABLE `communities` DISABLE KEYS */;
INSERT INTO `communities` VALUES (1,'technology','Discussion about the latest in technology, gadgets, and software.',NULL,NULL,4,12501,'2026-03-25 16:03:47'),(2,'gaming','All things gaming - PC, console, mobile, and more!',NULL,NULL,5,8900,'2026-03-25 16:03:47'),(4,'programming','A community for programmers to share knowledge.',NULL,NULL,4,5400,'2026-03-25 16:03:47'),(5,'askmispa','Ask the community anything!',NULL,NULL,2,15199,'2026-03-25 16:03:47'),(6,'science','Scientific discoveries and discussions.',NULL,NULL,1,4300,'2026-03-25 16:03:47'),(7,'funny','Humor and entertainment.',NULL,NULL,2,9801,'2026-03-25 16:03:47'),(8,'worldnews','Global news and current events.',NULL,NULL,1,21001,'2026-03-25 16:03:47'),(9,'trending_crack_games_for_windows','Communicate new ways of having crack games for free so any one can download and start enjoying the games of his/her choice',NULL,NULL,2,1,'2026-03-28 04:52:53');
/*!40000 ALTER TABLE `communities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `community_members`
--

DROP TABLE IF EXISTS `community_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `community_members` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `community_id` int NOT NULL,
  `joined_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_membership` (`user_id`,`community_id`),
  KEY `community_id` (`community_id`),
  CONSTRAINT `community_members_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `community_members_ibfk_2` FOREIGN KEY (`community_id`) REFERENCES `communities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `community_members`
--

LOCK TABLES `community_members` WRITE;
/*!40000 ALTER TABLE `community_members` DISABLE KEYS */;
INSERT INTO `community_members` VALUES (1,1,1,'2026-03-25 16:03:47'),(2,1,2,'2026-03-25 16:03:47'),(4,1,4,'2026-03-25 16:03:47'),(6,2,7,'2026-03-25 16:03:47'),(7,2,8,'2026-03-25 16:03:47'),(11,4,1,'2026-03-25 16:03:47'),(12,4,4,'2026-03-25 16:03:47'),(13,5,2,'2026-03-25 16:03:47'),(14,5,7,'2026-03-25 16:03:47'),(15,2,9,'2026-03-28 04:52:53'),(17,7,8,'2026-03-28 09:29:52'),(18,7,7,'2026-03-28 09:29:55'),(19,7,1,'2026-03-28 09:30:19');
/*!40000 ALTER TABLE `community_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `posts`
--

DROP TABLE IF EXISTS `posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `posts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `community_id` int NOT NULL,
  `title` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci,
  `link_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `post_type` enum('text','link','image') COLLATE utf8mb4_unicode_ci DEFAULT 'text',
  `score` int DEFAULT '0',
  `comment_count` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_community` (`community_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_score` (`score`),
  FULLTEXT KEY `idx_title_content` (`title`,`content`),
  CONSTRAINT `posts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `posts_ibfk_2` FOREIGN KEY (`community_id`) REFERENCES `communities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `posts`
--

LOCK TABLES `posts` WRITE;
/*!40000 ALTER TABLE `posts` DISABLE KEYS */;
INSERT INTO `posts` VALUES (1,4,1,'PHP 8.3 Released: What\'s New?','PHP 8.3 brings several exciting features including typed class constants, dynamic class constant fetch, and more. What are your thoughts on the new release?',NULL,NULL,'text',245,18,'2026-03-25 14:03:47','2026-03-25 16:03:47'),(2,2,5,'What\'s the best piece of advice you\'ve ever received?','Looking for some wisdom from the community. Share your best advice!',NULL,NULL,'text',892,156,'2026-03-25 12:03:47','2026-03-25 16:03:47'),(3,5,2,'Steam Summer Sale is Live!',NULL,'https://store.steampowered.com',NULL,'link',567,42,'2026-03-25 10:03:47','2026-03-25 16:03:47'),(5,4,4,'Best Practices for Database Design','Here are some key principles for designing scalable databases: 1) Normalize your data 2) Use appropriate indexing 3) Plan for growth 4) Consider query patterns',NULL,NULL,'text',334,2,'2026-03-25 04:03:47','2026-03-28 04:33:46'),(6,1,8,'Major Scientific Breakthrough in Fusion Energy',NULL,'https://example.com/fusion-news',NULL,'link',1203,89,'2026-03-25 15:03:47','2026-03-25 16:03:47'),(9,5,2,'Elden Ring DLC Announced!',NULL,'https://bandainamco.com/eldenring',NULL,'link',1567,2,'2026-03-25 11:03:47','2026-03-27 22:17:11'),(10,4,1,'AI Development: Ethics and Concerns','As AI continues to advance rapidly, we need to have serious discussions about ethics, job displacement, and regulation. What are your thoughts?',NULL,NULL,'text',678,123,'2026-03-25 09:03:47','2026-03-25 16:03:47'),(11,2,1,'Malicious data Manipulation as an ethical hacker',NULL,NULL,'uploads/posts/5a59060ae9eba6ad45bfcc18a83b37fd.jpg','image',0,1,'2026-03-28 04:12:04','2026-03-28 04:17:14'),(12,7,8,'about omnisport',NULL,'htttps://EduPortal.com',NULL,'link',0,3,'2026-03-28 08:55:54','2026-03-28 08:59:35');
/*!40000 ALTER TABLE `posts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reports`
--

DROP TABLE IF EXISTS `reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reports` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reporter_id` int NOT NULL,
  `post_id` int DEFAULT NULL,
  `comment_id` int DEFAULT NULL,
  `reason` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','resolved','dismissed') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `resolved_by` int DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `resolution_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_post` (`post_id`),
  KEY `idx_comment` (`comment_id`),
  KEY `idx_reporter` (`reporter_id`),
  KEY `resolved_by` (`resolved_by`),
  CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reports_ibfk_3` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reports_ibfk_4` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reports_chk_1` CHECK (((`post_id` is not null) or (`comment_id` is not null)))
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reports`
--

LOCK TABLES `reports` WRITE;
/*!40000 ALTER TABLE `reports` DISABLE KEYS */;
INSERT INTO `reports` VALUES (4,7,10,NULL,'spam','am not sure but this post is dangerous','resolved',2,'2026-03-28 09:19:32','Be careful in future','2026-03-28 09:17:57');
/*!40000 ALTER TABLE `reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_settings`
--

DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci,
  `setting_type` enum('string','integer','boolean','json') COLLATE utf8mb4_unicode_ci DEFAULT 'string',
  `description` text COLLATE utf8mb4_unicode_ci,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_key` (`setting_key`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `site_settings_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_settings`
--

LOCK TABLES `site_settings` WRITE;
/*!40000 ALTER TABLE `site_settings` DISABLE KEYS */;
INSERT INTO `site_settings` VALUES (1,'site_name','Mispa','string','The name of the website displayed in the header and title','2026-03-25 16:03:57',NULL),(2,'site_description','A modern discussion platform','string','Meta description for SEO','2026-03-25 16:03:57',NULL),(3,'accent_color','#FF4500','string','Primary accent color (orange by default)','2026-03-25 16:03:57',NULL),(4,'maintenance_mode','0','boolean','Enable maintenance mode (0 = off, 1 = on)','2026-03-25 16:03:57',NULL),(5,'allow_registration','1','boolean','Allow new user registrations','2026-03-25 16:03:57',NULL),(6,'posts_per_page','25','integer','Number of posts to display per page','2026-03-25 16:03:57',NULL),(7,'comments_per_page','50','integer','Number of comments to display per page','2026-03-25 16:03:57',NULL),(8,'max_report_reason_length','500','integer','Maximum characters for report details','2026-03-25 16:03:57',NULL),(9,'auto_moderation_enabled','0','boolean','Enable automatic content moderation','2026-03-25 16:03:57',NULL),(10,'contact_email','admin@mispa.com','string','Contact email for site administrators','2026-03-25 16:03:57',NULL);
/*!40000 ALTER TABLE `site_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_warnings`
--

DROP TABLE IF EXISTS `user_warnings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_warnings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `warned_by` int NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `post_id` int DEFAULT NULL,
  `comment_id` int DEFAULT NULL,
  `is_acknowledged` tinyint(1) DEFAULT '0',
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_warned_by` (`warned_by`),
  KEY `post_id` (`post_id`),
  KEY `comment_id` (`comment_id`),
  CONSTRAINT `user_warnings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_warnings_ibfk_2` FOREIGN KEY (`warned_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_warnings_ibfk_3` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `user_warnings_ibfk_4` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_warnings`
--

LOCK TABLES `user_warnings` WRITE;
/*!40000 ALTER TABLE `user_warnings` DISABLE KEYS */;
INSERT INTO `user_warnings` VALUES (2,4,2,'Be careful in future',10,NULL,0,NULL,'2026-03-28 09:19:32');
/*!40000 ALTER TABLE `user_warnings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `avatar_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `karma` int DEFAULT '0',
  `role` enum('user','moderator','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'user',
  `is_banned` tinyint(1) DEFAULT '0',
  `banned_at` timestamp NULL DEFAULT NULL,
  `banned_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_username` (`username`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'sime','simebryan2003@gmail.com','$2y$12$W4DLTuOpDtkXp9F0GeDJS.qiGHicShprQGHe6p4YUf3rgss2CKJYG',NULL,'Site administrator',1482,'admin',0,NULL,NULL,'2026-03-25 16:03:47','2026-03-25 18:36:37'),(2,'michou','michou@gmail.com','$2y$12$249jws10wbHaVZfykB26zeG0RcnuHugBkCR1YwA2/rkftKzX6urgy',NULL,'Community Moderator',3361,'moderator',0,NULL,NULL,'2026-03-25 16:03:47','2026-03-25 18:36:37'),(4,'techguru','tech@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,'Full-stack developer | Open source contributor',1514,'user',0,NULL,NULL,'2026-03-25 16:03:47','2026-03-25 16:03:47'),(5,'gamingfan','gamer@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,'PC gamer since 2010',2314,'user',0,NULL,NULL,'2026-03-25 16:03:47','2026-03-25 16:03:47'),(6,'anita','anita@gmail.com','$2y$12$Ria0rYavJE9F2RVNOedTX.ZM/uHk7mU2CkjoHN/MV4KpDXwNEQ6ju',NULL,NULL,0,'user',0,NULL,NULL,'2026-03-27 21:17:38','2026-03-27 21:17:38'),(7,'patricia','patricia@gmail.com','$2y$12$aehXjjnFOD8P1Ffbszs65uv.8eW7/MVH0dqLR7qWhsGB1AhU5XLLe',NULL,'I am a software engineer',0,'admin',0,NULL,NULL,'2026-03-28 08:50:26','2026-03-28 09:24:30');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `votes`
--

DROP TABLE IF EXISTS `votes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `votes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `post_id` int DEFAULT NULL,
  `comment_id` int DEFAULT NULL,
  `vote_type` tinyint NOT NULL COMMENT '1 for upvote, -1 for downvote',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_post_vote` (`user_id`,`post_id`),
  UNIQUE KEY `unique_comment_vote` (`user_id`,`comment_id`),
  KEY `post_id` (`post_id`),
  KEY `comment_id` (`comment_id`),
  CONSTRAINT `votes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `votes_ibfk_2` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `votes_ibfk_3` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `votes_chk_1` CHECK ((`vote_type` in (1,-(1)))),
  CONSTRAINT `votes_chk_2` CHECK (((`post_id` is not null) or (`comment_id` is not null)))
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `votes`
--

LOCK TABLES `votes` WRITE;
/*!40000 ALTER TABLE `votes` DISABLE KEYS */;
INSERT INTO `votes` VALUES (1,1,1,NULL,1,'2026-03-25 16:03:47'),(2,2,1,NULL,1,'2026-03-25 16:03:47'),(4,4,1,NULL,1,'2026-03-25 16:03:47'),(5,5,1,NULL,-1,'2026-03-25 16:03:47'),(6,1,2,NULL,1,'2026-03-25 16:03:47'),(7,2,2,NULL,1,'2026-03-25 16:03:47'),(9,4,2,NULL,1,'2026-03-25 16:03:47'),(10,5,2,NULL,1,'2026-03-25 16:03:47'),(11,1,3,NULL,1,'2026-03-25 16:03:47'),(12,2,3,NULL,-1,'2026-03-25 16:03:47'),(14,4,3,NULL,1,'2026-03-25 16:03:47'),(15,5,3,NULL,1,'2026-03-25 16:03:47'),(21,1,5,NULL,1,'2026-03-25 16:03:47'),(22,2,5,NULL,1,'2026-03-25 16:03:47'),(24,4,5,NULL,1,'2026-03-25 16:03:47'),(25,5,5,NULL,1,'2026-03-25 16:03:47'),(26,1,6,NULL,1,'2026-03-25 16:03:47'),(27,2,6,NULL,1,'2026-03-25 16:03:47'),(29,4,6,NULL,1,'2026-03-25 16:03:47'),(30,5,6,NULL,1,'2026-03-25 16:03:47'),(41,1,9,NULL,1,'2026-03-25 16:03:47'),(42,2,9,NULL,1,'2026-03-25 16:03:47'),(44,4,9,NULL,1,'2026-03-25 16:03:47'),(45,5,9,NULL,1,'2026-03-25 16:03:47'),(46,1,10,NULL,-1,'2026-03-25 16:03:47'),(47,2,10,NULL,1,'2026-03-25 16:03:47'),(49,4,10,NULL,1,'2026-03-25 16:03:47'),(50,5,10,NULL,1,'2026-03-25 16:03:47');
/*!40000 ALTER TABLE `votes` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-03-28 12:57:25
