-- MySQL dump 10.13  Distrib 8.0.43, for Win64 (x86_64)
--
-- Host: localhost    Database: nepalcart
-- ------------------------------------------------------
-- Server version	8.0.43

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `message_attachments`
--

DROP TABLE IF EXISTS `message_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `message_attachments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `message_id` int NOT NULL COMMENT 'ID of the message',
  `file_name` varchar(255) NOT NULL COMMENT 'Original file name',
  `file_path` varchar(500) NOT NULL COMMENT 'File path on server',
  `file_size` int DEFAULT NULL COMMENT 'File size in bytes',
  `file_type` varchar(100) DEFAULT NULL COMMENT 'MIME type of file',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_message_id` (`message_id`),
  CONSTRAINT `fk_message_attachments_message` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COMMENT='File attachments for messages';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `message_attachments`
--

LOCK TABLES `message_attachments` WRITE;
/*!40000 ALTER TABLE `message_attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `message_attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `message_templates`
--

DROP TABLE IF EXISTS `message_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `message_templates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT 'Template name',
  `subject` varchar(255) NOT NULL COMMENT 'Template subject',
  `message` text NOT NULL COMMENT 'Template message content',
  `message_type` enum('approval','rejection','suspension','general','notification') NOT NULL DEFAULT 'general',
  `variables` json DEFAULT NULL COMMENT 'Available variables for template',
  `is_active` tinyint(1) DEFAULT '1' COMMENT 'Whether template is active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_message_type` (`message_type`),
  KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb3 COMMENT='Message templates for common admin messages';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `message_templates`
--

LOCK TABLES `message_templates` WRITE;
/*!40000 ALTER TABLE `message_templates` DISABLE KEYS */;
INSERT INTO `message_templates` VALUES (1,'Seller Approval','Congratulations! Your Seller Application Has Been Approved','Dear {{business_name}},\n\nWe are pleased to inform you that your seller application has been approved!\n\n**Application Details:**\n- Business Name: {{business_name}}\n- Approval Date: {{approval_date}}\n\n**Next Steps:**\n{{next_steps}}\n\nYou can now access your seller dashboard and start listing your products on NepalCart.\n\nIf you have any questions, please don\'t hesitate to contact our support team.\n\nBest regards,\nNepalCart Team','approval','[\"business_name\", \"approval_date\", \"next_steps\"]',1,'2025-08-12 14:34:43','2025-08-12 14:34:43'),(2,'Seller Rejection','Update on Your Seller Application','Dear {{business_name}},\n\nWe regret to inform you that your seller application has not been approved at this time.\n\n**Rejection Reason:**\n{{rejection_reason}}\n\n**Improvement Suggestions:**\n{{improvement_suggestions}}\n\n**Reapplication:**\nYou may reapply after {{reapply_days}} days. Please ensure all required documents are properly uploaded and business information is accurate.\n\nIf you have any questions or need clarification, please contact our support team.\n\nBest regards,\nNepalCart Team','rejection','[\"business_name\", \"rejection_reason\", \"improvement_suggestions\", \"reapply_days\"]',1,'2025-08-12 14:34:43','2025-08-12 14:34:43'),(3,'Account Suspension','Important: Your Seller Account Has Been Suspended','Dear {{business_name}},\n\nThis is to notify you that your seller account has been suspended.\n\n**Suspension Details:**\n- Reason: {{suspension_reason}}\n- Duration: {{suspension_duration}}\n- Suspension Date: {{suspension_date}}\n- Review Date: {{review_date}}\n\n**Restoration Requirements:**\n{{restoration_requirements}}\n\nPlease contact our support team for further assistance and to discuss account restoration.\n\nBest regards,\nNepalCart Team','suspension','[\"business_name\", \"suspension_reason\", \"suspension_duration\", \"suspension_date\", \"review_date\", \"restoration_requirements\"]',1,'2025-08-12 14:34:43','2025-08-12 14:34:43'),(4,'General Notification','Important Information from NepalCart','Dear User,\n\n{{message}}\n\nBest regards,\nNepalCart Team','notification','[\"message\"]',1,'2025-08-12 14:34:43','2025-08-12 14:34:43'),(5,'Seller Application Approved','Congratulations! Your NepalCart Seller Application has been Approved','Dear {{business_name}} Team,\n\nWe are pleased to inform you that your seller application has been approved!\n\nYour Login Credentials:\nEmail: {{business_email}}\nPassword: {{password}}\n\nAdmin Message: {{admin_message}}\n\nNext steps:\n1. Access your seller dashboard at: http://localhost/NepalCart/Components/Seller/seller_login.php\n2. Complete your store setup\n3. Start adding your products\n\nWelcome to the NepalCart family!\n\nBest regards,\nNepalCart Admin Team','approval','[\"business_name\", \"business_email\", \"password\", \"admin_message\"]',1,'2025-08-13 13:35:48','2025-08-13 13:35:48'),(6,'Seller Application Rejected','Your NepalCart Seller Application Status','Dear {{business_name}} Team,\n\nWe regret to inform you that your seller application has been rejected.\n\nReason: {{rejection_reason}}\n\nYou may reapply after addressing the mentioned concerns. Please review our seller guidelines and ensure all requirements are met.\n\nIf you have questions, please contact our support team.\n\nBest regards,\nNepalCart Admin Team','rejection','[\"business_name\", \"rejection_reason\"]',1,'2025-08-13 13:35:48','2025-08-13 13:35:48'),(7,'Seller Account Suspended','Important: Your NepalCart Seller Account Status','Dear {{business_name}} Team,\n\nYour seller account has been suspended.\n\nReason: {{suspension_reason}}\n\nTo reactivate your account, please:\n1. Review the reason for suspension\n2. Take necessary corrective actions\n3. Contact our support team\n\nYour account access has been temporarily restricted until this matter is resolved.\n\nBest regards,\nNepalCart Admin Team','suspension','[\"business_name\", \"suspension_reason\"]',1,'2025-08-13 13:35:48','2025-08-13 13:35:48'),(8,'Welcome Message','Welcome to NepalCart!','Dear {{user_name}},\n\nWelcome to NepalCart! We\'re excited to have you as part of our community.\n\n{{welcome_message}}\n\nGet started by:\n1. Exploring our products\n2. Setting up your profile\n3. Making your first purchase\n\nHappy shopping!\n\nBest regards,\nNepalCart Team','general','[\"user_name\", \"welcome_message\"]',1,'2025-08-13 13:35:48','2025-08-13 13:35:48');
/*!40000 ALTER TABLE `message_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sender_id` int NOT NULL COMMENT 'ID of the sender (admin user)',
  `sender_type` enum('admin','system') NOT NULL DEFAULT 'admin' COMMENT 'Type of sender',
  `recipient_id` int NOT NULL COMMENT 'ID of the recipient (user or seller)',
  `recipient_type` enum('user','seller') NOT NULL COMMENT 'Type of recipient',
  `subject` varchar(255) NOT NULL COMMENT 'Message subject',
  `message` text NOT NULL COMMENT 'Message content',
  `message_type` enum('approval','rejection','suspension','general','notification') NOT NULL DEFAULT 'general' COMMENT 'Type of message',
  `related_entity_id` int DEFAULT NULL COMMENT 'Related entity ID (e.g., seller_application_id)',
  `related_entity_type` varchar(50) DEFAULT NULL COMMENT 'Type of related entity',
  `is_read` tinyint(1) DEFAULT '0' COMMENT 'Whether message has been read',
  `is_archived` tinyint(1) DEFAULT '0' COMMENT 'Whether message is archived',
  `priority` enum('low','normal','high','urgent') DEFAULT 'normal' COMMENT 'Message priority',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sender_id` (`sender_id`),
  KEY `idx_recipient_id` (`recipient_id`),
  KEY `idx_recipient_type` (`recipient_type`),
  KEY `idx_message_type` (`message_type`),
  KEY `idx_is_read` (`is_read`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_related_entity` (`related_entity_id`,`related_entity_type`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb3 COMMENT='Messages table for admin-user communication';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (1,1,'admin',1,'user','Test Message','This is a test message from the messaging system.','notification',NULL,NULL,0,0,'normal','2025-08-12 13:45:33','2025-08-12 13:45:33'),(2,1,'admin',1,'user','Test Message','This is a test message from the messaging system.','notification',NULL,NULL,0,0,'normal','2025-08-12 13:52:15','2025-08-12 13:52:15'),(3,1,'admin',1,'user','Test Message','This is a test message from the messaging system.','notification',NULL,NULL,0,0,'normal','2025-08-12 13:56:16','2025-08-12 13:56:16'),(4,1,'admin',1,'user','Test Message','This is a test message from the messaging system.','notification',NULL,NULL,0,0,'normal','2025-08-12 13:56:22','2025-08-12 13:56:22'),(5,1,'admin',1,'user','Congratulations! Your Seller Application Has Been Approved','Dear test,\n\nWe are pleased to inform you that your seller application has been approved!\n\n**Application Details:**\n- Business Name: test\n- Approval Date: {{approval_date}}\n\n**Next Steps:**\n{{next_steps}}\n\nYou can now access your seller dashboard and start listing your products on NepalCart.\n\nIf you have any questions, please don\'t hesitate to contact our support team.\n\nBest regards,\nNepalCart Team','approval',NULL,NULL,0,0,'normal','2025-08-13 13:36:02','2025-08-13 13:36:02'),(6,1,'admin',1,'user','Important: Your Seller Account Has Been Suspended','Dear test,\n\nThis is to notify you that your seller account has been suspended.\n\n**Suspension Details:**\n- Reason: asdfafa\n- Duration: {{suspension_duration}}\n- Suspension Date: {{suspension_date}}\n- Review Date: {{review_date}}\n\n**Restoration Requirements:**\n{{restoration_requirements}}\n\nPlease contact our support team for further assistance and to discuss account restoration.\n\nBest regards,\nNepalCart Team','suspension',NULL,NULL,0,0,'normal','2025-08-13 13:36:42','2025-08-13 13:36:42'),(7,1,'admin',1,'user','Congratulations! Your Seller Application Has Been Approved','Dear test,\n\nWe are pleased to inform you that your seller application has been approved!\n\n**Application Details:**\n- Business Name: test\n- Approval Date: {{approval_date}}\n\n**Next Steps:**\n{{next_steps}}\n\nYou can now access your seller dashboard and start listing your products on NepalCart.\n\nIf you have any questions, please don\'t hesitate to contact our support team.\n\nBest regards,\nNepalCart Team','approval',NULL,NULL,0,0,'normal','2025-08-13 14:02:34','2025-08-13 14:02:34'),(8,1,'admin',1,'user','Congratulations! Your Seller Application Has Been Approved','Dear test,\n\nWe are pleased to inform you that your seller application has been approved!\n\n**Application Details:**\n- Business Name: test\n- Approval Date: {{approval_date}}\n\n**Next Steps:**\n{{next_steps}}\n\nYou can now access your seller dashboard and start listing your products on NepalCart.\n\nIf you have any questions, please don\'t hesitate to contact our support team.\n\nBest regards,\nNepalCart Team','approval',NULL,NULL,0,0,'normal','2025-08-13 14:04:02','2025-08-13 14:04:02'),(9,1,'admin',1,'seller','Seller Application Approved - Welcome to NepalCart!','Dear test Team,\n\nCongratulations! Your seller application has been approved and your account is now active.\n\nYour Login Credentials:\nEmail: shadbhavregmi123@gmail.com\nPassword: !a&vxi^InZ!M\n\nYou can now access your seller dashboard at:\nhttp://localhost/NepalCart/Components/Seller/seller_login.php\n\nNext steps:\n1. Login to your seller dashboard\n2. Complete your business profile\n3. Add your products\n4. Start selling on NepalCart!\n\nWelcome to the NepalCart family!\n\nBest regards,\nNepalCart Admin Team','approval',NULL,NULL,0,0,'high','2025-08-13 15:42:48','2025-08-13 15:42:48'),(10,1,'admin',1,'seller','Congratulations! Your Seller Application Has Been Approved','Dear test,\n\nWe are pleased to inform you that your seller application has been approved!\n\n**Application Details:**\n- Business Name: test\n- Approval Date: {{approval_date}}\n\n**Next Steps:**\n{{next_steps}}\n\nYou can now access your seller dashboard and start listing your products on NepalCart.\n\nIf you have any questions, please don\'t hesitate to contact our support team.\n\nBest regards,\nNepalCart Team','approval',NULL,NULL,0,0,'normal','2025-08-13 16:54:06','2025-08-13 16:54:06'),(11,1,'admin',1,'user','Update on Your Seller Application','Dear test,\n\nWe regret to inform you that your seller application has not been approved at this time.\n\n**Rejection Reason:**\nsdad\n\n**Improvement Suggestions:**\n{{improvement_suggestions}}\n\n**Reapplication:**\nYou may reapply after {{reapply_days}} days. Please ensure all required documents are properly uploaded and business information is accurate.\n\nIf you have any questions or need clarification, please contact our support team.\n\nBest regards,\nNepalCart Team','rejection',NULL,NULL,0,0,'normal','2025-08-13 17:25:15','2025-08-13 17:25:15'),(12,1,'admin',1,'seller','Congratulations! Your Seller Application Has Been Approved','Dear test Team,\n\nGreat news! Your seller application has been approved and your account is now active.\n\nYour Login Credentials:\nEmail: test@example.com\nPassword: test123\n\nAdmin Message: Test approval - all requirements met for testing purposes\n\nYou can now access your seller dashboard to:\n• Complete your business profile\n• Add your products\n• Start selling on NepalCart\n\nDashboard: http://localhost/NepalCart/Components/Seller/seller_login.php\n\nWelcome to the NepalCart family!\n\nBest regards,\nNepalCart Admin Team','approval',NULL,NULL,0,0,'high','2025-08-14 02:27:16','2025-08-14 02:27:16'),(13,1,'admin',1,'seller','Congratulations! Your Seller Application Has Been Approved','Dear test Team,\n\nGreat news! Your seller application has been approved and your account is now active.\n\nYour Login Credentials:\nEmail: test@example.com\nPassword: test123\n\nAdmin Message: Test approval - all requirements met for testing purposes\n\nYou can now access your seller dashboard to:\n• Complete your business profile\n• Add your products\n• Start selling on NepalCart\n\nDashboard: http://localhost/NepalCart/Components/Seller/seller_login.php\nMain Page: http://localhost/NepalCart/index.html\n\nWelcome to the NepalCart family!\n\nBest regards,\nNepalCart Admin Team','approval',NULL,NULL,0,0,'high','2025-08-14 02:31:43','2025-08-14 02:31:43'),(14,1,'admin',1,'user','Congratulations! Your NepalCart Seller Application has been Approved','Dear Your Business Team,\n\nWe are pleased to inform you that your seller application has been approved!\n\nYour Login Credentials:\nEmail: \nPassword: Please check your email for login credentials\n\nAdmin Message: mn,\n\nNext steps:\n1. Access your seller dashboard at: http://localhost/NepalCart/Components/Seller/seller_login.php\n2. Complete your store setup\n3. Start adding your products\n\nWelcome to the NepalCart family!\n\nBest regards,\nNepalCart Admin Team','approval',NULL,NULL,0,0,'normal','2025-08-14 04:01:40','2025-08-14 04:01:40'),(15,1,'admin',5,'user','Congratulations! Your NepalCart Seller Application has been Approved','Dear test Team,\n\nWe are pleased to inform you that your seller application has been approved!\n\nYour Login Credentials:\nEmail: shadbhavregmi123@gmail.com\nPassword: test123\n\nAdmin Message: Test message from admin - 2025-08-14 06:10:47\n\nNext steps:\n1. Access your seller dashboard at: http://localhost/NepalCart/Components/Seller/seller_login.php\n2. Complete your store setup\n3. Start adding your products\n\nWelcome to the NepalCart family!\n\nBest regards,\nNepalCart Admin Team','approval',NULL,NULL,1,0,'normal','2025-08-14 04:10:47','2025-08-14 08:32:09'),(16,1,'admin',5,'user','Congratulations! Your NepalCart Seller Application has been Approved','Dear test Team,\n\nWe are pleased to inform you that your seller application has been approved!\n\nYour Login Credentials:\nEmail: shadbhavregmi123@gmail.com\nPassword: test123\n\nAdmin Message: Test message from admin - 2025-08-14 06:10:47\n\nNext steps:\n1. Access your seller dashboard at: http://localhost/NepalCart/Components/Seller/seller_login.php\n2. Complete your store setup\n3. Start adding your products\n\nWelcome to the NepalCart family!\n\nBest regards,\nNepalCart Admin Team','approval',NULL,NULL,1,1,'normal','2025-08-14 04:10:47','2025-08-14 08:32:30'),(17,1,'admin',5,'user','Congratulations! Your NepalCart Seller Application has been Approved','Dear test Team,\n\nWe are pleased to inform you that your seller application has been approved!\n\nYour Login Credentials:\nEmail: shadbhavregmi123@gmail.com\nPassword: test123\n\nAdmin Message: Test message from admin\n\nNext steps:\n1. Access your seller dashboard at: http://localhost/NepalCart/Components/Seller/seller_login.php\n2. Complete your store setup\n3. Start adding your products\n\nWelcome to the NepalCart family!\n\nBest regards,\nNepalCart Admin Team','approval',NULL,NULL,1,0,'normal','2025-08-14 04:14:48','2025-08-14 08:32:17'),(18,1,'admin',3,'user','System Test Message - 2025-08-14 06:50:49','This is a test message sent by the fixed system test script. All systems are working correctly! Time: 2025-08-14 06:50:49','general',NULL,NULL,0,0,'normal','2025-08-14 04:50:49','2025-08-14 04:50:49'),(19,1,'admin',5,'user','System Test Message - 2025-08-14 06:53:18','This is a test message sent by the system test script to verify messaging functionality. Time: 2025-08-14 06:53:18','general',NULL,NULL,1,0,'normal','2025-08-14 04:53:18','2025-08-14 08:32:18'),(20,1,'admin',5,'user','System Test Message - 2025-08-14 06:53:19','This is a test message sent by the system test script to verify messaging functionality. Time: 2025-08-14 06:53:19','general',NULL,NULL,1,1,'normal','2025-08-14 04:53:19','2025-08-14 08:32:21'),(21,1,'admin',5,'user','System Test Message - 2025-08-14 06:53:19','This is a test message sent by the system test script to verify messaging functionality. Time: 2025-08-14 06:53:19','general',NULL,NULL,1,0,'normal','2025-08-14 04:53:19','2025-08-14 08:28:42');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  `shipping_address` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_categories`
--

DROP TABLE IF EXISTS `product_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `parent_id` int DEFAULT NULL,
  `description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `idx_parent_id` (`parent_id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_categories`
--

LOCK TABLES `product_categories` WRITE;
/*!40000 ALTER TABLE `product_categories` DISABLE KEYS */;
INSERT INTO `product_categories` VALUES (1,'Electronics',NULL,'Sample category: Electronics','2025-07-26 08:13:06'),(2,'Clothing',NULL,'Sample category: Clothing','2025-07-26 08:13:06'),(3,'Home & Garden',NULL,'Sample category: Home & Garden','2025-07-26 08:13:06'),(4,'Sports & Outdoors',NULL,'Sample category: Sports & Outdoors','2025-07-26 08:13:06'),(5,'Books',NULL,'Sample category: Books','2025-07-26 08:13:06'),(6,'Health & Beauty',NULL,'Sample category: Health & Beauty','2025-07-26 08:13:06'),(7,'Toys & Games',NULL,'Sample category: Toys & Games','2025-07-26 08:13:06'),(8,'Automotive',NULL,'Sample category: Automotive','2025-07-26 08:13:06');
/*!40000 ALTER TABLE `product_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text,
  `price` decimal(10,2) NOT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `stock_quantity` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category`),
  KEY `idx_price` (`price`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `seller_applications`
--

DROP TABLE IF EXISTS `seller_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `seller_applications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `business_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_type` enum('sole_proprietorship','partnership','private_limited','public_limited','cooperative') COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `registration_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pan_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vat_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `years_in_business` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `province` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `district` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `municipality` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ward_number` int NOT NULL,
  `complete_address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `business_certificate` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `citizenship_certificate` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pan_certificate` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vat_certificate` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agree_terms` tinyint(1) NOT NULL DEFAULT '0',
  `agree_privacy` tinyint(1) NOT NULL DEFAULT '0',
  `agree_communication` tinyint(1) NOT NULL DEFAULT '0',
  `application_status` enum('pending','under_review','approved','rejected','requires_changes') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `admin_notes` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status` enum('pending','approved','rejected','suspended','under_review') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `owner_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'Business Owner',
  `status_reason` text COLLATE utf8mb4_unicode_ci,
  `business_certificate_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Path to business certificate document',
  `citizenship_certificate_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Path to citizenship certificate document',
  `pan_certificate_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Path to PAN certificate document',
  `vat_certificate_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Path to VAT certificate document',
  `business_logo_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Path to business logo image',
  `email_verified` tinyint(1) DEFAULT '0' COMMENT 'Whether email is verified',
  `email_verification_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Email verification token',
  `documents_verified` tinyint(1) DEFAULT '0' COMMENT 'Whether documents are verified',
  `verification_notes` text COLLATE utf8mb4_unicode_ci COMMENT 'Admin verification notes',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_application_status` (`application_status`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_business_category` (`business_category`),
  CONSTRAINT `seller_applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seller_applications`
--

LOCK TABLES `seller_applications` WRITE;
/*!40000 ALTER TABLE `seller_applications` DISABLE KEYS */;
INSERT INTO `seller_applications` VALUES (1,5,'test','sole_proprietorship','fashion','123/071/072','303030303','','kjbohygb','9856000000','shadbhavregmi123@gmail.com','','1-3','gandaki','kaski','Pokhara Metropolitan City',9,'Nayabazar, Pokhara-9',28.21318199,83.99079770,'business_cert_1754630203_6895883b68079.jpeg','citizenship_1754630203_6895883b6c937.jpeg','pan_cert_1754630203_6895883b6cacb.jpeg',NULL,'logo_1754630203_6895883b6cbf2.jpg',1,1,1,'approved','Test approval - all requirements met for testing purposes','admindon@gmail.com','2025-08-14 04:01:38','2025-08-08 05:16:43','2025-08-14 04:01:38','approved','Business Owner','mn,','uploads/seller_documents/business_cert_1754630203_6895883b68079.jpeg','uploads/seller_documents/citizenship_1754630203_6895883b6c937.jpeg','uploads/seller_documents/pan_cert_1754630203_6895883b6cacb.jpeg',NULL,'uploads/seller_documents/logo_1754630203_6895883b6cbf2.jpg',0,NULL,0,NULL);
/*!40000 ALTER TABLE `seller_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `seller_documents`
--

DROP TABLE IF EXISTS `seller_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `seller_documents` (
  `id` int NOT NULL AUTO_INCREMENT,
  `seller_id` int NOT NULL,
  `document_type` enum('business_certificate','citizenship_certificate','pan_certificate','vat_certificate','business_logo','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` int NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `verification_status` enum('pending','verified','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `uploaded_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verified_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_seller_id` (`seller_id`),
  KEY `idx_document_type` (`document_type`),
  KEY `idx_verification_status` (`verification_status`),
  CONSTRAINT `seller_documents_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `sellers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seller_documents`
--

LOCK TABLES `seller_documents` WRITE;
/*!40000 ALTER TABLE `seller_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `seller_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `seller_sessions`
--

DROP TABLE IF EXISTS `seller_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `seller_sessions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `seller_id` int NOT NULL,
  `session_token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `last_used_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `is_active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_token` (`session_token`),
  KEY `idx_seller_id` (`seller_id`),
  KEY `idx_session_token` (`session_token`),
  KEY `idx_expires_at` (`expires_at`),
  CONSTRAINT `seller_sessions_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `sellers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seller_sessions`
--

LOCK TABLES `seller_sessions` WRITE;
/*!40000 ALTER TABLE `seller_sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `seller_sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `seller_status_logs`
--

DROP TABLE IF EXISTS `seller_status_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `seller_status_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `seller_id` int NOT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) DEFAULT NULL,
  `reason` text,
  `changed_by` varchar(255) DEFAULT NULL,
  `changed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_seller_id` (`seller_id`),
  KEY `idx_changed_at` (`changed_at`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seller_status_logs`
--

LOCK TABLES `seller_status_logs` WRITE;
/*!40000 ALTER TABLE `seller_status_logs` DISABLE KEYS */;
INSERT INTO `seller_status_logs` VALUES (1,1,'pending','under_review','Test after column fix','admindon@gmail.com','2025-08-08 14:30:23'),(2,1,'under_review','under_review','Quick test from test script','admindon@gmail.com','2025-08-08 14:30:36'),(3,1,'under_review','approved','hello','admindon@gmail.com','2025-08-08 14:30:56'),(4,1,'approved','suspended','asas','admindon@gmail.com','2025-08-09 03:05:48'),(5,1,'suspended','approved','assas','admindon@gmail.com','2025-08-09 03:06:11'),(6,1,'approved','suspended','','admindon@gmail.com','2025-08-12 07:23:11'),(7,1,'suspended','approved','','admindon@gmail.com','2025-08-12 07:23:15'),(8,1,'approved','rejected','smfpkmdf','admindon@gmail.com','2025-08-12 07:23:24'),(9,1,'rejected','under_review','','admindon@gmail.com','2025-08-12 13:24:04'),(10,1,'under_review','approved','','admindon@gmail.com','2025-08-12 13:24:05'),(11,1,'approved','suspended','','admindon@gmail.com','2025-08-12 13:24:07'),(12,1,'suspended','approved','','admindon@gmail.com','2025-08-12 13:24:08'),(13,1,'approved','approved','asdasda','admindon@gmail.com','2025-08-12 13:24:13'),(14,1,'approved','rejected','asdadsa','admindon@gmail.com','2025-08-12 13:37:41'),(15,1,'rejected','rejected','sdasdsad','admindon@gmail.com','2025-08-12 13:37:51'),(16,1,'rejected','approved','asdasd','admindon@gmail.com','2025-08-12 13:38:47'),(17,1,'approved','suspended','dasda','admindon@gmail.com','2025-08-12 13:39:05'),(18,1,'suspended','approved','asda','admindon@gmail.com','2025-08-12 13:57:23'),(19,1,'approved','approved','jkkkkkkkkkk','admindon@gmail.com','2025-08-12 14:35:00'),(20,1,'approved','approved','aaaaaaaaaaaaa','admindon@gmail.com','2025-08-13 11:52:55'),(21,1,'approved','suspended','dsfssdfd','admindon@gmail.com','2025-08-13 11:53:11'),(22,1,'suspended','approved','nothing','admindon@gmail.com','2025-08-13 12:06:38'),(23,1,'approved','suspended','fhnfiuoer','admindon@gmail.com','2025-08-13 12:09:01'),(24,1,'suspended','approved','good boy','admindon@gmail.com','2025-08-13 12:14:04'),(25,1,'approved','approved','hvuygv','admindon@gmail.com','2025-08-13 12:15:11'),(26,1,'approved','approved','ikhbuiuhyb','admindon@gmail.com','2025-08-13 12:23:15'),(27,1,'approved','approved','hbdch','admindon@gmail.com','2025-08-13 12:24:41'),(28,1,'approved','approved','.xs','admindon@gmail.com','2025-08-13 12:26:09'),(29,1,'approved','rejected','dfdfsfsdfsdf','admindon@gmail.com','2025-08-13 13:19:58'),(30,1,'rejected','approved','mnnhvvhkjb','admindon@gmail.com','2025-08-13 13:36:02'),(31,1,'approved','suspended','asdfafa','admindon@gmail.com','2025-08-13 13:36:42'),(32,1,'suspended','approved','asdadsa','admindon@gmail.com','2025-08-13 14:02:34'),(33,1,'approved','approved','hjhk','admindon@gmail.com','2025-08-13 14:04:02'),(34,1,'approved','approved','asdada','admindon@gmail.com','2025-08-13 16:54:06'),(35,1,'approved','rejected','sdad','admindon@gmail.com','2025-08-13 17:25:15'),(36,1,'rejected','under_review','asdada','admindon@gmail.com','2025-08-14 02:24:28'),(37,1,'under_review','approved','dasdsa','admindon@gmail.com','2025-08-14 02:24:35'),(38,1,'approved','rejected','sdaadasdas','admindon@gmail.com','2025-08-14 03:24:38'),(39,1,'rejected','approved','sdasd','admindon@gmail.com','2025-08-14 03:32:38'),(40,1,'approved','rejected','sadasd','admindon@gmail.com','2025-08-14 03:32:53'),(41,1,'rejected','approved','bhblb','admindon@gmail.com','2025-08-14 03:52:14'),(42,1,'approved','approved','cfda','admindon@gmail.com','2025-08-14 03:59:13'),(43,1,'approved','approved','mn,','admindon@gmail.com','2025-08-14 04:01:38');
/*!40000 ALTER TABLE `seller_status_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sellers`
--

DROP TABLE IF EXISTS `sellers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sellers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `application_id` int NOT NULL,
  `business_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `registration_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pan_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vat_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `province` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `district` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `municipality` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ward_number` int NOT NULL,
  `complete_address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `seller_status` enum('active','inactive','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `commission_rate` decimal(5,2) NOT NULL DEFAULT '10.00',
  `total_sales` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_orders` int NOT NULL DEFAULT '0',
  `average_rating` decimal(3,2) NOT NULL DEFAULT '0.00',
  `total_reviews` int NOT NULL DEFAULT '0',
  `approved_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `last_active_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive','suspended') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `application_id` (`application_id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_seller_status` (`seller_status`),
  KEY `idx_business_category` (`business_category`),
  KEY `idx_average_rating` (`average_rating`),
  KEY `idx_approved_at` (`approved_at`),
  CONSTRAINT `sellers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sellers_ibfk_2` FOREIGN KEY (`application_id`) REFERENCES `seller_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sellers`
--

LOCK TABLES `sellers` WRITE;
/*!40000 ALTER TABLE `sellers` DISABLE KEYS */;
INSERT INTO `sellers` VALUES (1,5,1,'test','sole_proprietorship','fashion','123/071/072','303030303','','kjbohygb','9856000000','shadbhavregmi123@gmail.com',NULL,'gandaki','kaski','Pokhara Metropolitan City',9,'Nayabazar, Pokhara-9',28.21318199,83.99079770,'active',5.00,0.00,0,0.00,0,'2025-08-13 15:42:48',NULL,'2025-08-13 15:42:48','2025-08-13 15:42:48','$2y$10$0oYAxb24FyZTfzvuvclSqOsvna5eAKJe7.X.NcGxm3xt6vj1uKote','active');
/*!40000 ALTER TABLE `sellers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_behavior`
--

DROP TABLE IF EXISTS `user_behavior`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_behavior` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `session_id` varchar(255) NOT NULL,
  `product_id` int NOT NULL,
  `action_type` enum('view','search','add_to_cart','purchase','like','share') NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `search_query` varchar(255) DEFAULT NULL,
  `duration_seconds` int DEFAULT '0',
  `timestamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_session_id` (`session_id`),
  KEY `idx_product_id` (`product_id`),
  KEY `idx_action_type` (`action_type`),
  KEY `idx_category` (`category`),
  KEY `idx_timestamp` (`timestamp`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_behavior`
--

LOCK TABLES `user_behavior` WRITE;
/*!40000 ALTER TABLE `user_behavior` DISABLE KEYS */;
INSERT INTO `user_behavior` VALUES (1,NULL,'',1,'view','Electronics',NULL,30,'2025-07-26 08:13:06','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0'),(2,NULL,'',1,'view','Electronics',NULL,30,'2025-07-26 12:07:03','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0');
/*!40000 ALTER TABLE `user_behavior` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_preferences`
--

DROP TABLE IF EXISTS `user_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_preferences` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `session_id` varchar(255) NOT NULL,
  `category_id` int NOT NULL,
  `preference_score` decimal(5,3) DEFAULT '0.000',
  `last_updated` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_category` (`user_id`,`session_id`,`category_id`),
  KEY `idx_user_session` (`user_id`,`session_id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_score` (`preference_score`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_preferences`
--

LOCK TABLES `user_preferences` WRITE;
/*!40000 ALTER TABLE `user_preferences` DISABLE KEYS */;
INSERT INTO `user_preferences` VALUES (1,NULL,'',1,1.000,'2025-07-26 12:07:03');
/*!40000 ALTER TABLE `user_preferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_recommendations`
--

DROP TABLE IF EXISTS `user_recommendations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_recommendations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `session_id` varchar(255) NOT NULL,
  `product_id` int NOT NULL,
  `recommendation_type` enum('viewed_also','category_based','trending','personalized') NOT NULL,
  `score` decimal(5,3) DEFAULT '0.000',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` timestamp NULL DEFAULT ((now() + interval 24 hour)),
  PRIMARY KEY (`id`),
  KEY `idx_user_session` (`user_id`,`session_id`),
  KEY `idx_product_id` (`product_id`),
  KEY `idx_type` (`recommendation_type`),
  KEY `idx_score` (`score`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_recommendations`
--

LOCK TABLES `user_recommendations` WRITE;
/*!40000 ALTER TABLE `user_recommendations` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_recommendations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `phone` varchar(10) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `phone_number` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone` (`phone`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_email` (`email`),
  KEY `idx_phone` (`phone`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (3,'Sasita Regmi','9815185041','regmi.sasita@gmail.com','$2y$10$MFCnawHYGg9wCHFwp/wesunTG6JnjBt7sPmpQUW72INQeav.0gXzG',1,'2025-07-26 12:09:01','2025-07-26 12:09:01','','',NULL),(5,'Test User','9846052206','test@example.com','$2y$10$.5P1v5kEKzKW/xqw4LQLau8AVKB.nPwVScq1jxHSmKDY5EzPN429.',1,'2025-08-02 13:49:29','2025-08-02 13:49:29','','',NULL),(6,'ramu','9801472587','saiho@gmail.com','$2y$10$bOFaieVTdhhCcQPMAZvchOaywzoiiTbU4/Ogj/TYRY8grnEWGescm',1,'2025-08-14 08:40:52','2025-08-14 08:40:52','','',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-08-14 19:14:29
