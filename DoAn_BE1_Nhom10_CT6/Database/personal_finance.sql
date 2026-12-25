-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: personal_finance
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin_logs`
--

DROP TABLE IF EXISTS `admin_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `target_user_id` int(11) NOT NULL,
  `action` enum('BLOCK_USER','UNBLOCK_USER') NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_admin_logs_admin` (`admin_id`),
  KEY `idx_admin_logs_target` (`target_user_id`),
  CONSTRAINT `fk_alogs_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin_table` (`admin_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_alogs_user` FOREIGN KEY (`target_user_id`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_logs`
--

LOCK TABLES `admin_logs` WRITE;
/*!40000 ALTER TABLE `admin_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `admin_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admin_table`
--

DROP TABLE IF EXISTS `admin_table`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_table` (
  `admin_id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_name` varchar(100) NOT NULL,
  `admin_email` varchar(200) NOT NULL,
  `admin_password` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `admin_email` (`admin_email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_table`
--

LOCK TABLES `admin_table` WRITE;
/*!40000 ALTER TABLE `admin_table` DISABLE KEYS */;
INSERT INTO `admin_table` VALUES (1,'Quản Trị Viên Hệ Thống','admin@gmail.com','$2y$10$Gabt8aS3oFoSLUBOI.n5z.aisM6VffXuBL9EUjxQC5.30XBJmkoCu','2026-11-06 13:39:23');
/*!40000 ALTER TABLE `admin_table` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `budgets`
--

DROP TABLE IF EXISTS `budgets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `budgets` (
  `budget_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `amount` decimal(15,0) NOT NULL,
  `budget_month` int(11) NOT NULL,
  `budget_year` int(11) NOT NULL,
  `last_alert_level` enum('NONE','YELLOW','RED') NOT NULL DEFAULT 'NONE',
  `alert_updated_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`budget_id`),
  UNIQUE KEY `uk_user_cat_month` (`user_id`,`category_id`,`budget_month`,`budget_year`),
  KEY `fk_budgets_user` (`user_id`),
  KEY `fk_budgets_cat` (`category_id`),
  CONSTRAINT `fk_budgets_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_budgets_user` FOREIGN KEY (`user_id`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `budgets`
--

LOCK TABLES `budgets` WRITE;
/*!40000 ALTER TABLE `budgets` DISABLE KEYS */;
INSERT INTO `budgets` VALUES (1,1,1,1200000,11,2026,'RED',NULL,'2026-11-06 13:39:23'),(2,1,3,2000000,11,2026,'NONE',NULL,'2026-11-06 13:39:23'),(3,1,5,30000000,11,2026,'NONE',NULL,'2026-11-06 13:39:23'),(5,1,6,1000000,10,2026,'NONE',NULL,'2026-11-13 16:02:45'),(6,1,3,600000000,4,2025,'NONE',NULL,'2026-11-27 14:16:52'),(7,1,2,2000000,12,2026,'NONE',NULL,'2026-12-04 15:01:14'),(8,6,14,6000000,12,2026,'NONE',NULL,'2026-12-04 15:07:31'),(9,1,1,2000000,12,2026,'RED',NULL,'2026-12-10 22:11:29'),(10,1,3,1000000,12,2026,'YELLOW',NULL,'2026-12-10 22:11:29');
/*!40000 ALTER TABLE `budgets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `category_name` varchar(100) NOT NULL,
  `category_type` enum('INCOME','EXPENSE') DEFAULT 'EXPENSE',
  `budget_group` enum('NEEDS','WANTS','SAVINGS') NOT NULL DEFAULT 'WANTS',
  `category_icon` varchar(50) DEFAULT 'bi-tag',
  `category_color` varchar(20) DEFAULT '#3B82F6',
  `is_system` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`category_id`),
  KEY `fk_categories_user` (`user_id`),
  CONSTRAINT `fk_categories_user` FOREIGN KEY (`user_id`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,NULL,'Ăn uống','EXPENSE','NEEDS','bi-cup-hot','#EF4444',1),(2,NULL,'Di chuyển & Đi lại','EXPENSE','NEEDS','bi-car-front','#F59E0B',1),(3,NULL,'Mua sắm','EXPENSE','WANTS','bi-bag','#EC4899',1),(4,NULL,'Hóa đơn & Tiện ích','EXPENSE','NEEDS','bi-receipt','#3B82F6',1),(5,NULL,'Giải trí','EXPENSE','WANTS','bi-film','#8B5CF6',1),(6,NULL,'Sức khỏe & Y tế','EXPENSE','NEEDS','bi-heart-pulse','#10B981',1),(7,NULL,'Giáo dục & Học tập','EXPENSE','NEEDS','bi-book','#06B6D4',1),(8,NULL,'Nhà ở & Tiền trọ','EXPENSE','NEEDS','bi-house','#6366F1',1),(9,NULL,'Tiền lương','INCOME','SAVINGS','bi-wallet2','#10B981',1),(10,NULL,'Tiền thưởng','INCOME','SAVINGS','bi-gift','#F59E0B',1),(11,NULL,'Thu nhập phụ','INCOME','SAVINGS','bi-graph-up-arrow','#3B82F6',1),(12,NULL,'Đầu tư','INCOME','SAVINGS','bi-cash-coin','#8B5CF6',1),(13,NULL,'Khác','EXPENSE','WANTS','bi-arrow-left-right','#64748B',1),(14,NULL,'aaaaa','EXPENSE','WANTS','bi-tag-fill','#f7613b',1);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_splits`
--

DROP TABLE IF EXISTS `expense_splits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `expense_splits` (
  `split_id` int(11) NOT NULL AUTO_INCREMENT,
  `expense_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(15,0) NOT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `is_settled` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`split_id`),
  KEY `fk_splits_exp` (`expense_id`),
  KEY `fk_splits_user` (`user_id`),
  CONSTRAINT `fk_splits_exp` FOREIGN KEY (`expense_id`) REFERENCES `group_expenses` (`expense_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_splits_user` FOREIGN KEY (`user_id`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_splits`
--

LOCK TABLES `expense_splits` WRITE;
/*!40000 ALTER TABLE `expense_splits` DISABLE KEYS */;
INSERT INTO `expense_splits` VALUES (1,1,1,1000000,25.00,1),(2,1,2,1000000,25.00,0),(3,1,3,1000000,25.00,0),(4,1,4,1000000,25.00,0),(5,2,1,400000,25.00,0),(6,2,2,400000,25.00,1),(7,2,3,400000,25.00,0),(8,2,4,400000,25.00,0),(9,3,1,200000,25.00,0),(10,3,2,200000,25.00,0),(11,3,3,200000,25.00,1),(12,3,4,200000,25.00,0),(13,4,2,250000,25.00,0),(14,4,3,250000,25.00,0),(15,4,4,250000,25.00,0),(16,4,1,250000,25.00,0),(18,6,8,2500000,50.00,0),(19,6,1,2500000,50.00,0),(20,7,1,33334,33.33,0),(21,7,2,33333,33.33,0),(22,7,3,33333,33.33,0),(23,8,1,500000,50.00,0),(24,8,2,300000,30.00,0),(25,8,3,200000,20.00,0),(26,9,1,350000,58.33,0),(27,9,4,250000,41.67,0),(28,10,1,300000,50.00,0),(29,10,8,300000,50.00,0),(30,11,1,50000,50.00,0),(31,11,8,50000,50.00,0);
/*!40000 ALTER TABLE `expense_splits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `group_expenses`
--

DROP TABLE IF EXISTS `group_expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `group_expenses` (
  `expense_id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` int(11) NOT NULL,
  `paid_by` int(11) NOT NULL,
  `amount` decimal(15,0) NOT NULL,
  `description` varchar(255) NOT NULL,
  `split_type` enum('EQUAL','PERCENTAGE','EXACT') DEFAULT 'EQUAL',
  `created_by` int(11) DEFAULT NULL,
  `expense_date` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`expense_id`),
  KEY `fk_gexp_group` (`group_id`),
  KEY `fk_gexp_payer` (`paid_by`),
  CONSTRAINT `fk_gexp_group` FOREIGN KEY (`group_id`) REFERENCES `groups_table` (`group_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gexp_payer` FOREIGN KEY (`paid_by`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `group_expenses`
--

LOCK TABLES `group_expenses` WRITE;
/*!40000 ALTER TABLE `group_expenses` DISABLE KEYS */;
INSERT INTO `group_expenses` VALUES (1,1,1,4000000,'Thuê Homestay Đà Lạt 3 ngày 2 đêm','EQUAL',1,'2026-11-03 13:39:23',NULL),(2,1,2,1600000,'Ăn lẩu gà lá é Tao Ngộ','EQUAL',2,'2026-11-04 13:39:23',NULL),(3,1,3,800000,'Vé tham quan & Cà phê Cầu Đất','EQUAL',3,'2026-11-05 13:39:23',NULL),(4,1,1,1000000,'cccc','EQUAL',1,'2026-11-30 13:50:23',NULL),(6,5,1,5000000,'Tiền phòng','EQUAL',1,'2026-12-10 21:36:33',NULL),(7,1,1,100000,'Tiền nước mía & gửi xe (chia 3 lẻ 100.000đ)','EQUAL',1,'2026-12-01 15:00:00',NULL),(8,1,2,1000000,'Tiền thuê xe máy nhóm (chia % 50/30/20)','PERCENTAGE',2,'2026-12-02 10:00:00',NULL),(9,1,3,600000,'Mua đặc sản làm quà (chia Exact)','EXACT',3,'2026-12-03 17:00:00',NULL),(10,5,1,600000,'Ăn uống','EQUAL',1,'2026-12-10 22:30:00',NULL),(11,5,8,100000,'đi lại','EQUAL',8,'2026-12-10 22:36:00',NULL);
/*!40000 ALTER TABLE `group_expenses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `group_members`
--

DROP TABLE IF EXISTS `group_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `group_members` (
  `member_id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role` enum('LEADER','MEMBER') DEFAULT 'MEMBER',
  `joined_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `uk_group_user` (`group_id`,`user_id`),
  KEY `fk_members_group` (`group_id`),
  KEY `fk_members_user` (`user_id`),
  CONSTRAINT `fk_members_group` FOREIGN KEY (`group_id`) REFERENCES `groups_table` (`group_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_members_user` FOREIGN KEY (`user_id`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `group_members`
--

LOCK TABLES `group_members` WRITE;
/*!40000 ALTER TABLE `group_members` DISABLE KEYS */;
INSERT INTO `group_members` VALUES (1,1,1,'LEADER','2026-11-06 13:39:23'),(2,1,2,'MEMBER','2026-11-06 13:39:23'),(3,1,3,'MEMBER','2026-11-06 13:39:23'),(4,1,4,'MEMBER','2026-11-06 13:39:23'),(7,4,1,'LEADER','2026-11-27 14:12:39'),(8,5,1,'LEADER','2026-12-04 14:51:27'),(9,1,6,'MEMBER','2026-12-04 15:07:11'),(10,6,1,'LEADER','2026-12-04 16:10:21'),(11,5,8,'MEMBER','2026-12-10 21:34:01');
/*!40000 ALTER TABLE `group_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `groups_table`
--

DROP TABLE IF EXISTS `groups_table`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `groups_table` (
  `group_id` int(11) NOT NULL AUTO_INCREMENT,
  `group_name` varchar(150) NOT NULL,
  `group_desc` text DEFAULT NULL,
  `invite_code` varchar(20) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`group_id`),
  UNIQUE KEY `invite_code` (`invite_code`),
  KEY `fk_groups_creator` (`created_by`),
  CONSTRAINT `fk_groups_creator` FOREIGN KEY (`created_by`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `groups_table`
--

LOCK TABLES `groups_table` WRITE;
/*!40000 ALTER TABLE `groups_table` DISABLE KEYS */;
INSERT INTO `groups_table` VALUES (1,'Chuyến Du Lịch Đà Lạt 2026','Chi phí chung chuyến đi Đà Lạt 3N2Đ cùng nhóm bạn','DALAT2026',1,'2026-11-06 13:39:23'),(4,'Vũng Tàu','5 người','GRP-2A4F3E',1,'2026-11-27 14:12:39'),(5,'Tây Ninh','Đi núi bà','GRP-D639A3',1,'2026-12-04 14:51:27'),(6,'vvv','đi ăn','GRP-EC9642',1,'2026-12-04 16:10:21');
/*!40000 ALTER TABLE `groups_table` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('BUDGET_ALERT','GROUP_INVITE','DEBT_REMINDER','SYSTEM') DEFAULT 'SYSTEM',
  `target_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `fk_noti_user` (`user_id`),
  CONSTRAINT `fk_noti_user` FOREIGN KEY (`user_id`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=69 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,1,'Cảnh báo ngân sách đỏ!','Cảnh báo ĐỎ: Danh mục \"Ăn uống\" đã chi tiêu vượt quá 100% hạn mức tháng!','BUDGET_ALERT','budgets.php',1,'2026-11-27 11:21:01'),(2,1,'Cảnh báo ngân sách vàng','Cảnh báo VÀNG: Danh mục \"Giải trí\" đã chi tiêu đạt 85% hạn mức tháng!','BUDGET_ALERT','budgets.php',0,'2026-11-27 09:21:01'),(3,1,'Nhắc nhở công nợ nhóm','Bạn có khoản tiền cần thu hồi từ các thành viên trong nhóm \"Chuyến Du Lịch Đà Lạt 2026\".','DEBT_REMINDER','group_details.php?id=1',1,'2026-11-26 13:21:01'),(4,1,'Chào mừng thành viên mới!','Chúc mừng bạn đã gia nhập hệ thống Quản lý Tài chính Personal Finance Tracker.','SYSTEM','index.php',1,'2026-11-24 13:21:01'),(5,1,'Cảnh báo ngân sách đỏ!','Cảnh báo ĐỎ: Danh mục \"Ăn uống\" đã chi 1.410.000 ₫ (đạt 118% hạn mức 1.200.000 ₫)!','BUDGET_ALERT','budgets.php',0,'2026-11-30 13:12:59'),(6,1,'Cảnh báo ngân sách đỏ!','Cảnh báo ĐỎ: Danh mục \"Ăn uống\" đã chi 1.410.000 ₫ (đạt 118% hạn mức 1.200.000 ₫)!','BUDGET_ALERT','budgets.php',0,'2026-12-04 11:15:22'),(7,6,'Chào mừng thành viên mới!','Chúc mừng bạn đã gia nhập Personal Finance Tracker. Hãy bắt đầu ghi nhận các khoản thu chi đầu tiên nhé!','SYSTEM',NULL,0,'2026-12-04 15:06:28'),(8,7,'Chào mừng thành viên mới!','Chúc mừng bạn đã gia nhập Personal Finance Tracker. Hãy bắt đầu ghi nhận các khoản thu chi đầu tiên nhé!','SYSTEM',NULL,0,'2026-12-05 22:30:57'),(9,8,'Chào mừng thành viên mới!','Chúc mừng bạn đã gia nhập Personal Finance Tracker. Hãy bắt đầu ghi nhận các khoản thu chi đầu tiên nhé!','SYSTEM',NULL,0,'2026-12-10 21:32:44'),(10,1,'Cảnh báo ngân sách đỏ!','Cảnh báo ĐỎ: Danh mục \"Ăn uống\" đã chi 1.410.000 ₫ (đạt 118% hạn mức 1.200.000 ₫)!','BUDGET_ALERT','budgets.php',0,'2026-12-10 21:37:35'),(11,2,'Có khoản trả nợ chờ xác nhận','Thành viên đã gửi thanh toán 533.334 ₫ (Mã: SETTLE-B5EE1F95). Vui lòng kiểm tra và xác nhận đã nhận tiền.','DEBT_REMINDER','group_details.php?id=1',0,'2026-12-10 22:29:55'),(12,8,'Khoản chi nhóm mới','Nhóm vừa phát sinh khoản chi \"Ăn uống\" (600.000 ₫), phần của bạn: 300.000 ₫.','DEBT_REMINDER','group_details.php?id=5',1,'2026-12-10 22:31:11'),(13,1,'Có khoản trả nợ chờ xác nhận','Thành viên đã gửi thanh toán 300.000 ₫ (Mã: SETTLE-83E9D275). Vui lòng kiểm tra và xác nhận đã nhận tiền.','DEBT_REMINDER','group_details.php?id=5',0,'2026-12-10 22:34:07'),(14,1,'Khoản chi nhóm mới','Nhóm vừa phát sinh khoản chi \"đi lại\" (100.000 ₫), phần của bạn: 50.000 ₫.','DEBT_REMINDER','group_details.php?id=5',0,'2026-12-10 22:39:07');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settlements`
--

DROP TABLE IF EXISTS `settlements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settlements` (
  `settlement_id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` int(11) NOT NULL,
  `from_user_id` int(11) NOT NULL,
  `to_user_id` int(11) NOT NULL,
  `amount` decimal(15,0) NOT NULL,
  `payment_method` enum('CASH','VIETQR','VNPAY') DEFAULT 'CASH',
  `status` enum('PENDING','COMPLETED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `confirmed_by` int(11) DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `transaction_ref` varchar(100) DEFAULT NULL,
  `settled_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`settlement_id`),
  KEY `fk_settle_group` (`group_id`),
  KEY `fk_settle_from` (`from_user_id`),
  KEY `fk_settle_to` (`to_user_id`),
  CONSTRAINT `fk_settle_from` FOREIGN KEY (`from_user_id`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_settle_group` FOREIGN KEY (`group_id`) REFERENCES `groups_table` (`group_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_settle_to` FOREIGN KEY (`to_user_id`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settlements`
--

LOCK TABLES `settlements` WRITE;
/*!40000 ALTER TABLE `settlements` DISABLE KEYS */;
INSERT INTO `settlements` VALUES (1,1,4,1,1600000,'VIETQR','COMPLETED',1,'2026-11-30 13:36:50',NULL,'SETTLE-363C4BC0','2026-11-30 13:36:50'),(2,1,2,1,250000,'VIETQR','COMPLETED',1,'2026-12-04 16:18:00',NULL,'SETTLE-B7F2CE6D','2026-12-04 16:18:00'),(3,1,3,1,1050000,'VIETQR','COMPLETED',1,'2026-12-04 16:22:24',NULL,'SETTLE-A677C54C','2026-12-04 16:22:24'),(4,5,8,1,2500000,'VIETQR','COMPLETED',1,'2026-12-10 21:38:05',NULL,'SETTLE-577B58DB','2026-12-10 21:38:05'),(5,1,1,2,533334,'VIETQR','PENDING',NULL,NULL,'','SETTLE-B5EE1F95','2026-12-10 22:29:55'),(6,5,8,1,300000,'VIETQR','PENDING',NULL,NULL,'','SETTLE-83E9D275','2026-12-10 22:34:07');
/*!40000 ALTER TABLE `settlements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transactions` (
  `transaction_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `wallet_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `amount` decimal(15,0) NOT NULL,
  `transaction_type` enum('INCOME','EXPENSE','TRANSFER','SETTLEMENT') NOT NULL,
  `transaction_date` datetime DEFAULT current_timestamp(),
  `note` text DEFAULT NULL,
  `transfer_group_id` varchar(36) DEFAULT NULL,
  `transfer_direction` enum('OUT','IN') DEFAULT NULL,
  `related_wallet_id` int(11) DEFAULT NULL,
  `group_expense_id` int(11) DEFAULT NULL,
  `group_settlement_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`transaction_id`),
  KEY `fk_tx_user` (`user_id`),
  KEY `fk_tx_wallet` (`wallet_id`),
  KEY `fk_tx_cat` (`category_id`),
  KEY `idx_tx_transfer_group` (`transfer_group_id`),
  KEY `idx_tx_group_exp` (`group_expense_id`),
  KEY `idx_tx_group_settle` (`group_settlement_id`),
  CONSTRAINT `fk_tx_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tx_user` FOREIGN KEY (`user_id`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tx_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`wallet_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
INSERT INTO `transactions` VALUES (1,1,2,9,20000000,'INCOME','2026-10-15 13:39:23','Nhận lương tháng 11/2026',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(2,1,2,10,5000000,'INCOME','2026-10-22 13:39:23','Ăn lẩu Haidilao cùng bạn bè',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(3,1,3,12,800000,'INCOME','2026-10-29 13:39:23','Mua áo hoodie Zara',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(4,1,1,1,45000,'EXPENSE','2026-10-17 13:39:23','Đổ xăng xe máy',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(5,1,1,1,65000,'EXPENSE','2026-10-18 13:39:23','Xem phim CGV cuối tuần',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(6,1,3,1,350000,'EXPENSE','2026-10-21 13:39:23','Thanh toán tiền điện tháng 10',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(7,1,1,1,50000,'EXPENSE','2026-10-23 13:39:23','Tiền thưởng dự án Q3',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(8,1,1,1,120000,'EXPENSE','2026-10-25 13:39:23','Đổ xăng xe máy Petrolimex',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(9,1,2,1,1500000,'EXPENSE','2026-10-27 13:39:23','Đi Grab Car gặp khách hàng',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(10,1,1,1,75000,'EXPENSE','2026-10-30 13:39:23','Mua sắm siêu thị WinMart',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(11,1,1,1,40000,'EXPENSE','2026-11-01 13:39:23','Mua quần áo Uniqlo',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(12,1,3,1,1200000,'EXPENSE','2026-11-04 13:39:23','Đóng tiền điện nước tháng 11',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(13,1,2,3,1200000,'EXPENSE','2026-10-19 13:39:23','Thanh toán cước Internet FPT',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(14,1,2,3,950000,'EXPENSE','2026-10-31 13:39:23','Xem phim CGV cuối tuần',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(15,1,2,4,450000,'EXPENSE','2026-10-20 13:39:23','Thuốc tây cảm cúm',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(16,1,2,4,220000,'EXPENSE','2026-10-21 13:39:23','Mua sách chuyên ngành',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(17,1,1,2,100000,'EXPENSE','2026-10-22 13:39:23','Tiền thuê phòng trọ tháng 11',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(18,1,3,2,85000,'EXPENSE','2026-10-28 13:39:23','Đặt GrabCar đi trời mưa',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(19,1,3,5,240000,'EXPENSE','2026-10-26 13:39:23','Vé xem phim CGV 2 người',NULL,NULL,NULL,NULL,NULL,'2026-11-06 13:39:23'),(21,1,2,13,500000,'TRANSFER','2026-11-06 18:12:54','Chuyển tiền sang ví [Ví Tiền Mặt]: Rút tiền tiêu vặt demo','TRF-0021-0022','OUT',1,NULL,NULL,'2026-11-06 18:12:54'),(22,1,1,13,500000,'TRANSFER','2026-11-06 18:12:54','Nhận tiền từ ví [Tài khoản Techcombank]: Rút tiền tiêu vặt demo','TRF-0021-0022','IN',2,NULL,NULL,'2026-11-06 18:12:54'),(23,1,1,1,150000,'EXPENSE','2026-11-06 18:12:00','Trà sữa Koi Thé demo test',NULL,NULL,NULL,NULL,NULL,'2026-11-06 18:12:55'),(24,1,1,13,10000,'TRANSFER','2026-11-06 19:00:12','Chuyển tiền sang ví [Ví MoMo]: ...','TRF-0024-0025','OUT',3,NULL,NULL,'2026-11-06 19:00:12'),(25,1,3,13,10000,'TRANSFER','2026-11-06 19:00:12','Nhận tiền từ ví [Ví Tiền Mặt]: ...','TRF-0024-0025','IN',1,NULL,NULL,'2026-11-06 19:00:12'),(26,1,2,13,500000,'TRANSFER','2026-11-06 19:01:04','Chuyển tiền sang ví [Ví MoMo]: ...','TRF-0026-0027','OUT',3,NULL,NULL,'2026-11-06 19:01:04'),(27,1,3,13,500000,'TRANSFER','2026-11-06 19:01:04','Nhận tiền từ ví [Tài khoản Techcombank]: ...','TRF-0026-0027','IN',2,NULL,NULL,'2026-11-06 19:01:04'),(28,1,1,1,20000,'EXPENSE','2026-11-13 16:06:00','',NULL,NULL,NULL,NULL,NULL,'2026-11-13 16:06:52'),(29,1,2,13,500000,'TRANSFER','2026-11-27 14:14:36','Chuyển tiền sang ví [Ví Tiền Mặt]: ....','TRF-0029-0030','OUT',1,NULL,NULL,'2026-11-27 14:14:36'),(30,1,1,13,500000,'TRANSFER','2026-11-27 14:14:36','Nhận tiền từ ví [Tài khoản Techcombank]: ....','TRF-0029-0030','IN',2,NULL,NULL,'2026-11-27 14:14:36'),(31,1,3,14,210000,'EXPENSE','2026-11-27 16:04:00','',NULL,NULL,NULL,NULL,NULL,'2026-11-27 16:05:45'),(32,1,2,14,1000000,'EXPENSE','2026-11-27 16:06:00','.....',NULL,NULL,NULL,NULL,NULL,'2026-11-27 16:07:09'),(33,1,1,14,320000,'EXPENSE','2026-11-27 16:07:00','mmm',NULL,NULL,NULL,NULL,NULL,'2026-11-27 16:08:08'),(34,1,2,13,760000,'TRANSFER','2026-12-04 14:49:55','Chuyển tiền sang ví [Ví MoMo]: ','TRF-0034-0035','OUT',3,NULL,NULL,'2026-12-04 14:49:55'),(35,1,3,13,760000,'TRANSFER','2026-12-04 14:49:55','Nhận tiền từ ví [Tài khoản Techcombank]: ','TRF-0034-0035','IN',2,NULL,NULL,'2026-12-04 14:49:55'),(41,6,13,5,200000,'EXPENSE','2026-12-04 15:13:00','',NULL,NULL,NULL,NULL,NULL,'2026-12-04 15:14:21'),(42,6,13,12,150000,'INCOME','2026-12-04 15:14:00','',NULL,NULL,NULL,NULL,NULL,'2026-12-04 15:14:47'),(43,1,1,1,740000,'EXPENSE','2026-12-04 16:14:00','vvvv',NULL,NULL,NULL,NULL,NULL,'2026-12-04 16:14:34'),(44,1,2,9,20000000,'INCOME','2026-12-01 09:00:00','Nhận lương tháng 12/2026',NULL,NULL,NULL,NULL,NULL,'2026-12-10 22:11:29'),(45,1,1,1,1500000,'EXPENSE','2026-12-03 12:30:00','Tiền ăn uống đầu tháng 12',NULL,NULL,NULL,NULL,NULL,'2026-12-10 22:11:29'),(46,1,3,3,850000,'EXPENSE','2026-12-05 18:45:00','Mua sắm quần áo mùa đông',NULL,NULL,NULL,NULL,NULL,'2026-12-10 22:11:29'),(47,1,2,2,500000,'EXPENSE','2026-12-06 08:15:00','Đổ xăng & đi lại tháng 12',NULL,NULL,NULL,NULL,NULL,'2026-12-10 22:11:29'),(48,1,1,1,300000,'EXPENSE','2026-12-10 22:30:00','[Chi tiêu nhóm] Phần của tôi: Ăn uống',NULL,NULL,NULL,10,NULL,'2026-12-10 22:31:11');
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_qr_codes`
--

DROP TABLE IF EXISTS `user_qr_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_qr_codes` (
  `qr_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `qr_label` varchar(120) NOT NULL,
  `qr_source` enum('VIETQR','UPLOAD') NOT NULL DEFAULT 'VIETQR',
  `bank_bin` varchar(20) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `account_no` varchar(50) DEFAULT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `default_amount` decimal(15,0) DEFAULT 0,
  `default_note` varchar(150) DEFAULT NULL,
  `qr_image_path` varchar(255) DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`qr_id`),
  KEY `fk_qr_user` (`user_id`),
  CONSTRAINT `fk_qr_user` FOREIGN KEY (`user_id`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_qr_codes`
--

LOCK TABLES `user_qr_codes` WRITE;
/*!40000 ALTER TABLE `user_qr_codes` DISABLE KEYS */;
INSERT INTO `user_qr_codes` VALUES (2,2,'MBBank - Cá nhân','VIETQR','970422','MBBank','0923456789','CHU VAN CHIEN',0,'THANH TOAN',NULL,1,'2026-12-04 11:36:26'),(3,3,'Vietcombank - Cá nhân','VIETQR','970436','Vietcombank','1012345678','LE HOANG C',0,'THANH TOAN',NULL,1,'2026-12-04 11:36:26'),(4,4,'VPBank - Cá nhân','VIETQR','970432','VPBank','0945678901','PHAM MINH D',0,'THANH TOAN',NULL,1,'2026-12-04 11:36:26'),(5,1,'Chiến','VIETQR','970436','Vietcombank','1037376609','CHU VAN CHIEN',10000000,'THANH TOAN',NULL,1,'2026-12-04 14:56:17'),(6,1,'Minh','VIETQR','970436','Vietcombank','1041264388','PHAN QUOC MINH',5000000,'THANH TOAN',NULL,0,'2026-12-04 14:57:07'),(7,6,'Vietcombank - Cá nhân','VIETQR','970436','Vietcombank','1041264388','MINH',0,'THANH TOAN',NULL,1,'2026-12-04 15:06:28'),(8,7,'Vietcombank - Cá nhân','VIETQR','970436','Vietcombank','1037376609','CHU VĂN CHIẾN',0,'THANH TOAN',NULL,1,'2026-12-05 22:30:57'),(9,8,'Vietcombank - Cá nhân','VIETQR','970436','Vietcombank','1215412599','NGUYỄN VĂN A',0,'THANH TOAN',NULL,1,'2026-12-10 21:32:44');
/*!40000 ALTER TABLE `user_qr_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_table`
--

DROP TABLE IF EXISTS `user_table`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_table` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `user_email` varchar(200) NOT NULL,
  `user_password` varchar(255) NOT NULL,
  `user_mobile` varchar(20) DEFAULT NULL,
  `user_image` varchar(255) DEFAULT 'default_avatar.png',
  `user_status` enum('active','blocked') DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `bank_bin` varchar(20) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `bank_account_no` varchar(50) DEFAULT NULL,
  `bank_account_name` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `user_email` (`user_email`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_table`
--

LOCK TABLES `user_table` WRITE;
/*!40000 ALTER TABLE `user_table` DISABLE KEYS */;
INSERT INTO `user_table` VALUES (1,'Phan Quốc Minh (Trưởng nhóm)','user1@gmail.com','$2y$10$R8rRC3foRq7EAGUfNKh/cOAgZutM.0PgWCxq9GUqKx1sBqsEsRMhO','0912345678','avatar_1_1794549515_80d8dcad.jpg','active','2026-11-06 13:39:23','970436','Vietcombank','1037376609','CHU VAN CHIEN'),(2,'Chu Văn Chiến (Thành viên)','user2@gmail.com','$2y$10$R8rRC3foRq7EAGUfNKh/cOAgZutM.0PgWCxq9GUqKx1sBqsEsRMhO','0923456789','default_avatar.png','active','2026-11-06 13:39:23','970422','MBBank','0923456789','CHU VAN CHIEN'),(3,'Lê Hoàng C (Thành viên C)','user3@gmail.com','$2y$10$R8rRC3foRq7EAGUfNKh/cOAgZutM.0PgWCxq9GUqKx1sBqsEsRMhO','0934567890','avatar_3_1794058452_2db58be5.jpg','active','2026-11-06 13:39:23','970436','Vietcombank','1012345678','LE HOANG C'),(4,'Phạm Minh D (Bạn bè)','user4@gmail.com','$2y$10$R8rRC3foRq7EAGUfNKh/cOAgZutM.0PgWCxq9GUqKx1sBqsEsRMhO','0945678901','default_avatar.png','active','2026-11-06 13:39:23','970432','VPBank','0945678901','PHAM MINH D'),(6,'Minh','minh@gmail.com','$2y$10$FCvmIa/Ei7O0hy2raV58Ue.SVUCsM1tYjuO01Iy/pbGxPVSXIjq7K','0123458969','default_avatar.png','active','2026-12-04 15:06:28','970436','Vietcombank','1041264388','MINH'),(7,'Chu Văn Chiến','cvchien867@gmail.com','$2y$10$OgCFNxbvAw2dqqZckRnszuJASD0ii5FakT05ozUqrE7dIHfOgNlQy','0123456789','avatar_7_1796484851_27d03e52.jpg','active','2026-12-05 22:30:57','970436','Vietcombank','1037376609','CHU VĂN CHIẾN'),(8,'Nguyễn Văn A','NVA@gmail.com','$2y$10$s42mfU7GhiaB7BtRuglyTeJNhZ.jSwpf4rcIDgKybp1xS7K2ypgTS','0909889789','default_avatar.png','active','2026-12-10 21:32:44','970436','Vietcombank','1215412599','NGUYỄN VĂN A');
/*!40000 ALTER TABLE `user_table` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wallets`
--

DROP TABLE IF EXISTS `wallets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wallets` (
  `wallet_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `wallet_name` varchar(100) NOT NULL,
  `wallet_type` enum('CASH','BANK','E_WALLET') DEFAULT 'CASH',
  `balance` decimal(15,0) DEFAULT 0,
  `initial_balance` decimal(15,0) NOT NULL DEFAULT 0,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`wallet_id`),
  KEY `fk_wallets_user` (`user_id`),
  CONSTRAINT `fk_wallets_user` FOREIGN KEY (`user_id`) REFERENCES `user_table` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wallets`
--

LOCK TABLES `wallets` WRITE;
/*!40000 ALTER TABLE `wallets` DISABLE KEYS */;
INSERT INTO `wallets` VALUES (1,1,'Ví Tiền Mặt','CASH',2700000,5235000,1,'2026-11-06 13:39:23'),(2,1,'Tài khoản Techcombank','BANK',75840000,38920000,0,'2026-11-06 13:39:23'),(3,1,'Ví MoMo','E_WALLET',2000000,2865000,0,'2026-11-06 13:39:23'),(4,2,'Ví Tiền Mặt','CASH',2000000,2000000,1,'2026-11-06 13:39:23'),(5,3,'Tài khoản Vietcombank','BANK',15000000,15000000,1,'2026-11-06 13:39:23'),(6,4,'Ví Tiền Mặt','BANK',8000000,8000000,1,'2026-11-06 13:39:23'),(12,6,'Vietconbank','BANK',2000000,2000000,0,'2026-12-04 15:13:14'),(13,6,'Tiền','CASH',4950000,5000000,1,'2026-12-04 15:13:43'),(14,1,'Vietconbank','BANK',1000000,1000000,0,'2026-12-04 16:08:27'),(15,1,'mmm','BANK',500000,500000,0,'2026-12-04 16:12:52'),(16,7,'Ví Tiền Mặt','CASH',0,0,1,'2026-12-05 22:30:57'),(17,8,'Ví Tiền Mặt','CASH',0,0,0,'2026-12-10 21:32:44'),(18,8,'Vietconbank','BANK',1000000,1000000,1,'2026-12-10 22:38:08');
/*!40000 ALTER TABLE `wallets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'personal_finance'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-10 23:09:00
