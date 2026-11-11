-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: imonitor_db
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
-- Current Database: `imonitor_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `imonitor_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `imonitor_db`;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `activity_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`activity_id`),
  KEY `activity_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,NULL,'vehicle_create','Vehicle 1101-00000679267 created.','2026-09-29 07:02:15','2026-09-29 07:02:15'),(2,NULL,'withdrawal_slip_create','Created withdrawal slip #0001','2026-09-29 07:16:20','2026-09-29 07:16:20'),(3,12,'withdrawal_slip_dept_approve','Department Head approved withdrawal slip #0001','2026-09-29 07:16:41','2026-09-29 07:16:41'),(4,9,'withdrawal_slip_approve','Approved withdrawal slip #0001','2026-09-29 07:17:12','2026-09-29 07:17:12'),(5,11,'fuel_asset_assign','Assigned vehicle #5 (1101-00000679267) to fuel staff MARY MAGSANAY','2026-09-29 07:20:20','2026-09-29 07:20:20'),(6,11,'fuel_record_create','Recorded fuel for 1101-00000679267 on 2026-09-29: 3.00L, ₱250.00','2026-09-29 07:24:12','2026-09-29 07:24:12'),(7,NULL,'vehicle_create','Vehicle 1234567 created.','2026-09-29 07:37:34','2026-09-29 07:37:34'),(8,NULL,'withdrawal_slip_create','Created withdrawal slip #0002','2026-09-30 16:45:09','2026-09-30 16:45:09'),(9,12,'withdrawal_slip_dept_approve','Department Head approved withdrawal slip #0002','2026-09-30 18:35:17','2026-09-30 18:35:17'),(10,11,'withdrawal_slip_approve','Approved withdrawal slip #0002','2026-09-30 21:04:21','2026-09-30 21:04:21'),(11,12,'withdrawal_slip_create','Created withdrawal slip #0003','2026-09-30 21:05:15','2026-09-30 21:05:15'),(12,9,'registration_create','Registration saved for 1234567.','2026-10-15 23:49:42','2026-10-15 23:49:42'),(13,9,'vehicle_update','Vehicle 1234567 updated.','2026-10-15 23:56:30','2026-10-15 23:56:30'),(14,9,'vehicle_update','Vehicle 1234567 updated.','2026-10-16 00:06:55','2026-10-16 00:06:55'),(15,14,'withdrawal_slip_create','Created withdrawal slip #0004','2026-10-16 03:50:39','2026-10-16 03:50:39'),(16,12,'withdrawal_slip_update','Updated withdrawal slip #0004','2026-10-16 03:51:55','2026-10-16 03:51:55'),(17,12,'withdrawal_slip_dept_approve','Department Head approved withdrawal slip #0004','2026-10-16 03:52:00','2026-10-16 03:52:00'),(18,9,'withdrawal_slip_update','Updated withdrawal slip #0004','2026-10-16 03:52:25','2026-10-16 03:52:25'),(19,9,'withdrawal_slip_approve','Approved withdrawal slip #0004','2026-10-16 03:52:28','2026-10-16 03:52:28'),(20,9,'vehicle_status_change','Vehicle 1234567 marked unserviceable.','2026-10-17 12:39:35','2026-10-17 12:39:35'),(21,9,'vehicle_status_change','Vehicle 1234567 marked serviceable.','2026-10-17 12:47:26','2026-10-17 12:47:26'),(22,NULL,'vehicle_status_change','Vehicle 1234567 marked unserviceable.','2026-10-17 13:07:36','2026-10-17 13:07:36'),(23,9,'vehicle_status_change','Vehicle 1234567 marked serviceable.','2026-10-17 13:47:30','2026-10-17 13:47:30'),(24,9,'vehicle_create','Vehicle four1234 created.','2026-10-19 04:27:24','2026-10-19 04:27:24'),(25,9,'vehicle_status_change','Vehicle 1234567 marked unserviceable.','2026-10-19 15:49:14','2026-10-19 15:49:14'),(26,11,'fuel_asset_assign','Assigned vehicle #7 (four1234) to fuel staff MARY MAGSANAY','2026-10-19 16:34:38','2026-10-19 16:34:38'),(27,9,'withdrawal_slip_approve','Approved withdrawal slip #0003','2026-10-19 17:33:49','2026-10-19 17:33:49'),(28,9,'vehicle_create','Vehicle 1234567890 created.','2026-10-21 14:12:46','2026-10-21 14:12:46'),(29,11,'fuel_asset_assign','Assigned vehicle #8 (1234567890) to fuel staff MARY MAGSANAY','2026-10-21 14:12:59','2026-10-21 14:12:59'),(30,9,'vehicle_status_change','Vehicle four1234 marked unserviceable.','2026-10-30 12:43:05','2026-10-30 12:43:05'),(31,9,'vehicle_status_change','Vehicle 1234567890 marked unserviceable.','2026-10-30 12:43:11','2026-10-30 12:43:11'),(32,9,'vehicle_status_change','Vehicle four1234 marked serviceable.','2026-10-30 12:43:36','2026-10-30 12:43:36'),(33,9,'vehicle_status_change','Vehicle 1234567 marked serviceable.','2026-10-30 12:43:42','2026-10-30 12:43:42'),(34,9,'vehicle_update','Vehicle four1234 updated.','2026-11-06 13:42:23','2026-11-06 13:42:23'),(35,9,'department_head_role_linked','Linked Department Head role (department: GSO) to existing administrator account imonitor2026@gmail.com.','2026-11-06 17:34:25','2026-11-06 17:34:25'),(36,9,'role_switch','Switched active role from admin to department_head.','2026-11-06 17:54:45','2026-11-06 17:54:45'),(37,9,'role_switch','Switched active role from department_head to admin.','2026-11-06 17:54:57','2026-11-06 17:54:57'),(38,9,'vehicle_update','Vehicle four1234 updated.','2026-11-06 17:55:15','2026-11-06 17:55:15'),(39,9,'role_switch','Switched active role from admin to department_head.','2026-11-06 17:55:21','2026-11-06 17:55:21'),(40,9,'role_switch','Switched active role from department_head to admin.','2026-11-06 17:55:57','2026-11-06 17:55:57'),(41,9,'role_switch','Switched active role from admin to department_head.','2026-11-06 17:56:02','2026-11-06 17:56:02'),(42,9,'role_switch','Switched active role from department_head to admin.','2026-11-06 17:56:05','2026-11-06 17:56:05'),(43,9,'role_switch','Switched active role from admin to department_head.','2026-11-09 06:58:51','2026-11-09 06:58:51'),(44,9,'role_switch','Switched active role from department_head to admin.','2026-11-09 07:00:30','2026-11-09 07:00:30'),(45,14,'defect_report_submitted','Submitted defect request MRF-0011 for vehicle 1234567890.','2026-11-09 07:02:03','2026-11-09 07:02:03'),(46,12,'defect_report_approved','Approved defect request MRF-0011 for vehicle 1234567890.','2026-11-09 07:03:48','2026-11-09 07:03:48'),(47,10,'defect_signed_request_confirmed','Confirmed receipt of the signed hard-copy request MRF-0011 for vehicle 1234567890.','2026-11-09 07:07:45','2026-11-09 07:07:45'),(48,10,'maintenance_created_from_defect','Created maintenance #9 from defect request MRF-0011 for vehicle 1234567890.','2026-11-09 07:07:45','2026-11-09 07:07:45'),(49,10,'maintenance_marked_paid','Marked maintenance #9 for vehicle 1234567890 as paid.','2026-11-09 07:08:58','2026-11-09 07:08:58');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('i-monitor-cache-password-reset.canillocharls321@gmail.com','i:2;',1792108625),('i-monitor-cache-password-reset.canillocharls321@gmail.com:timer','i:1792108625;',1792108625),('i-monitor-cache-password-reset.imonitor2026@gmail.com','i:1;',1792108339),('i-monitor-cache-password-reset.imonitor2026@gmail.com:timer','i:1792108338;',1792108338);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `defect_items`
--

DROP TABLE IF EXISTS `defect_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `defect_items` (
  `defect_item_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `defect_report_id` int(10) unsigned NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit` varchar(50) NOT NULL,
  `particulars` text NOT NULL,
  `estimated_cost` decimal(12,2) DEFAULT NULL,
  `remarks` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`defect_item_id`),
  KEY `defect_items_defect_report_id_foreign` (`defect_report_id`),
  CONSTRAINT `defect_items_defect_report_id_foreign` FOREIGN KEY (`defect_report_id`) REFERENCES `vehicle_defect_reports` (`defect_report_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `defect_items`
--

LOCK TABLES `defect_items` WRITE;
/*!40000 ALTER TABLE `defect_items` DISABLE KEYS */;
INSERT INTO `defect_items` VALUES (17,5,2,'pcs','tire',500.00,'replacement','2026-10-16 04:05:47','2026-10-16 04:05:47'),(18,5,1,'pc','oil',NULL,'refill','2026-10-16 04:05:47','2026-10-16 04:05:47'),(19,6,1,'pc','door',NULL,'replacement','2026-10-18 23:38:40','2026-10-18 23:38:40'),(20,6,1,'pc','glass',NULL,'replacement','2026-10-18 23:38:40','2026-10-18 23:38:40'),(21,7,1,'pc','chain',NULL,'replacement','2026-10-19 16:39:08','2026-10-19 16:39:08'),(22,7,1,'pc','tire',NULL,'reserve','2026-10-19 16:39:08','2026-10-19 16:39:08'),(23,8,1,'pc','fuel tank',NULL,'replacement','2026-10-19 16:57:25','2026-10-19 16:57:25'),(24,9,1,'pc','coke',NULL,'drink','2026-10-19 17:28:15','2026-10-19 17:28:15'),(25,10,1,'pc','pan',NULL,'eat','2026-10-19 17:30:55','2026-10-19 17:30:55'),(27,11,1,'pc','oil',NULL,'replacement','2026-11-09 07:02:52','2026-11-09 07:02:52');
/*!40000 ALTER TABLE `defect_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documents`
--

DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `documents` (
  `document_id` int(11) NOT NULL AUTO_INCREMENT,
  `maintenance_id` int(11) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `document_type` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`document_id`),
  KEY `documents_maintenance_id_foreign` (`maintenance_id`),
  KEY `documents_vehicle_id_foreign` (`vehicle_id`),
  CONSTRAINT `documents_maintenance_id_foreign` FOREIGN KEY (`maintenance_id`) REFERENCES `maintenances` (`maintenance_id`) ON DELETE CASCADE,
  CONSTRAINT `documents_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documents`
--

LOCK TABLES `documents` WRITE;
/*!40000 ALTER TABLE `documents` DISABLE KEYS */;
INSERT INTO `documents` VALUES (1,NULL,5,'or_document','documents/VtvWI6zlMl4V5k81QxfcnKPsdPrVQekHSm0x4Sti.jpg','2026-09-29 07:02:13','2026-09-29 07:02:13'),(2,NULL,5,'cr_document','documents/967WiddoXPLyhQwcVpDsvp8dIHRz4CrRSszLKKPB.jpg','2026-09-29 07:02:13','2026-09-29 07:02:13'),(3,NULL,5,'insurance_document','documents/Q0Zud2boA51vPOXtUNmjONqFTECiZGEGFDAUkKY6.jpg','2026-09-29 07:02:13','2026-09-29 07:02:13'),(4,1,5,'approved_receipt','maintenance-documents/0xJqn0FLGfhSZnkHzXhTVM4TQWpO3PZc5alhqdnb.jpg','2026-09-29 07:26:05','2026-10-31 04:45:58'),(5,NULL,6,'or_document','documents/nanPuIdpoK6ZuUQE82RI2R5g0Dl8hJNOojJa0DgJ.jpg','2026-09-29 07:37:34','2026-09-29 07:37:34'),(6,NULL,6,'cr_document','documents/XaqHuTkYNWFLOCFqSqIRBSfPmyoMEkf7QZQWrr3L.jpg','2026-09-29 07:37:34','2026-09-29 07:37:34'),(7,NULL,6,'insurance_document','documents/zlBT6TZ3TRgGk0UsHVPeJaBf4E5WAYtRSNLN8JJf.jpg','2026-09-29 07:37:34','2026-09-29 07:37:34'),(8,2,5,'approved_receipt','maintenance-documents/4QFYUndU7tdKZsuvGWvXLln8qGUUFbFMFQqpa7AE.jpg','2026-09-30 20:38:59','2026-10-31 04:45:58'),(9,5,5,'approved_receipt','maintenance-documents/CjHhYBl6zNxu6IKJGPphlFIRBe5EB3tF6AJUj1bT.jpg','2026-10-18 23:51:20','2026-10-31 04:45:58'),(10,NULL,7,'or_document','documents/hR2Fu4GzWPUnkClojaRKxnIItIPM2miPoTdbc8kA.jpg','2026-10-19 04:27:23','2026-10-19 04:27:23'),(11,NULL,7,'cr_document','documents/8FxBGeOwtszLgJislNkq8TP8N58aELfFlcxibPVZ.jpg','2026-10-19 04:27:23','2026-10-19 04:27:23'),(12,NULL,7,'insurance_document','documents/ic8LHlgHTtaNzPJmcKkbrLPcne4DdBlkPNrW0A9i.jpg','2026-10-19 04:27:24','2026-10-19 04:27:24'),(13,4,5,'approved_receipt','maintenance-documents/KskgeaiR5ToJjZQEF0eZJoQqAZM2oAFzilEwryxH.png','2026-10-19 16:25:05','2026-10-31 04:45:58'),(14,6,7,'approved_receipt','maintenance-documents/o0TUFolLFue1aTa7jlm1uAnHBXlto331fwjLKSza.png','2026-10-19 16:40:42','2026-10-31 04:45:58'),(15,7,7,'approved_receipt','maintenance-documents/kSgwFekwppGROaoH8zdNNyPub3hnrXHxFfYM3t8E.jpg','2026-10-19 16:58:09','2026-10-31 04:45:58'),(16,NULL,8,'or_document','documents/eoNdA2Q8b6bEswti6OTbV7PmsmUpXBfogfoe6dlu.jpg','2026-10-21 14:12:46','2026-10-21 14:12:46'),(17,NULL,8,'cr_document','documents/md3H609jnPTRNEFMQfwLpUxs7TTwRPnSop2HLC23.jpg','2026-10-21 14:12:46','2026-10-21 14:12:46'),(18,NULL,8,'insurance_document','documents/0Sjm8Mvz7lDwC9nO6JI0aaSJiTRCBsRdIH1Cpg47.jpg','2026-10-21 14:12:46','2026-10-21 14:12:46'),(19,9,8,'approved_receipt','maintenance-documents/V2AteeetPrfN90EjPZkdGCj8eePAHKM0oGuMSnaa.jpg','2026-11-09 07:08:58','2026-11-09 07:08:58');
/*!40000 ALTER TABLE `documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `driver_vehicle_assignments`
--

DROP TABLE IF EXISTS `driver_vehicle_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `driver_vehicle_assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `driver_vehicle_assignments_user_id_vehicle_id_unique` (`user_id`,`vehicle_id`),
  KEY `driver_vehicle_assignments_vehicle_id_foreign` (`vehicle_id`),
  CONSTRAINT `driver_vehicle_assignments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `driver_vehicle_assignments_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `driver_vehicle_assignments`
--

LOCK TABLES `driver_vehicle_assignments` WRITE;
/*!40000 ALTER TABLE `driver_vehicle_assignments` DISABLE KEYS */;
INSERT INTO `driver_vehicle_assignments` VALUES (5,12,5,'2026-09-29 07:02:15','2026-09-29 07:02:15'),(7,14,5,'2026-10-15 23:54:23','2026-10-15 23:54:23'),(12,12,8,'2026-10-21 14:12:46','2026-10-21 14:12:46'),(13,14,8,'2026-10-21 14:12:46','2026-10-21 14:12:46'),(14,9,6,'2026-11-06 17:34:25','2026-11-06 17:34:25'),(15,9,7,'2026-11-06 17:55:15','2026-11-06 17:55:15');
/*!40000 ALTER TABLE `driver_vehicle_assignments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expenses`
--

DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `expenses` (
  `expense_id` int(11) NOT NULL AUTO_INCREMENT,
  `vehicle_id` int(11) DEFAULT NULL,
  `category` varchar(255) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `expense_date` date NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`expense_id`),
  KEY `expenses_vehicle_id_foreign` (`vehicle_id`),
  CONSTRAINT `expenses_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expenses`
--

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
INSERT INTO `expenses` VALUES (1,5,'maintenance',500.00,'2026-09-29','Recorded when maintenance was marked as paid.','2026-09-29 07:26:05','2026-09-29 07:26:05'),(2,5,'maintenance',1700.00,'2026-10-01','Recorded when maintenance was marked as paid.','2026-09-30 20:38:59','2026-09-30 20:38:59'),(3,6,'registration',350.00,'2026-10-16','Registration expense','2026-10-15 23:49:42','2026-10-15 23:49:42'),(4,5,'maintenance',250.00,'2026-10-19','Recorded when maintenance was marked as paid.','2026-10-18 23:51:20','2026-10-18 23:51:20'),(5,5,'maintenance',650.00,'2026-10-19','Recorded when maintenance was marked as paid.','2026-10-19 16:25:05','2026-10-19 16:25:05'),(6,7,'maintenance',1010.00,'2026-10-20','Recorded when maintenance was marked as paid.','2026-10-19 16:40:42','2026-10-19 16:40:42'),(7,7,'maintenance',1500.00,'2026-10-20','Recorded when maintenance was marked as paid.','2026-10-19 16:58:09','2026-10-19 16:58:09'),(8,8,'maintenance',250.00,'2026-11-09','Recorded when maintenance was marked as paid.','2026-11-09 07:08:58','2026-11-09 07:08:58');
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fuel_documents`
--

DROP TABLE IF EXISTS `fuel_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fuel_documents` (
  `fuel_document_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `fuel_record_id` int(10) unsigned DEFAULT NULL,
  `document_type` varchar(255) NOT NULL DEFAULT 'receipt',
  `file_path` varchar(255) NOT NULL,
  `original_filename` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`fuel_document_id`),
  KEY `fuel_documents_user_id_foreign` (`user_id`),
  KEY `fuel_documents_vehicle_id_foreign` (`vehicle_id`),
  KEY `fuel_documents_fuel_record_id_foreign` (`fuel_record_id`),
  CONSTRAINT `fuel_documents_fuel_record_id_foreign` FOREIGN KEY (`fuel_record_id`) REFERENCES `fuel_records` (`fuel_record_id`) ON DELETE SET NULL,
  CONSTRAINT `fuel_documents_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fuel_documents_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fuel_documents`
--

LOCK TABLES `fuel_documents` WRITE;
/*!40000 ALTER TABLE `fuel_documents` DISABLE KEYS */;
INSERT INTO `fuel_documents` VALUES (1,11,5,1,'receipt','fuel-documents/KFmBEqHZnc9r59hFqjvf2CQxpAmMW8PLHOa5zEqb.jpg','tagumanilogo.jpg','2026-09-29 07:24:11','2026-09-29 07:24:11'),(2,11,5,1,'withdrawal_slip','fuel-documents/SiQhhMjpLYrElgd7BQUCaG5jlO8dhVq711kUCKea.png','616190809_4436969876533559_7126585900832311624_n.png','2026-09-29 07:24:11','2026-09-29 07:24:11'),(3,11,5,1,'trip_ticket','fuel-documents/Xir8P1ZEdVt7aItSLLQjn3daNgvgj2AtYSXZZOEf.jpg','270441e3-f564-4ec0-b1dd-8d7d8f34b1a9.jpg','2026-09-29 07:24:11','2026-09-29 07:24:11');
/*!40000 ALTER TABLE `fuel_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fuel_receipts`
--

DROP TABLE IF EXISTS `fuel_receipts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fuel_receipts` (
  `fuel_receipt_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fuel_record_id` int(10) unsigned NOT NULL,
  `receipt_reference` varchar(255) DEFAULT NULL,
  `receipt_date` date DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `liters` decimal(8,2) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`fuel_receipt_id`),
  UNIQUE KEY `fuel_receipts_fuel_record_id_unique` (`fuel_record_id`),
  CONSTRAINT `fuel_receipts_fuel_record_id_foreign` FOREIGN KEY (`fuel_record_id`) REFERENCES `fuel_records` (`fuel_record_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fuel_receipts`
--

LOCK TABLES `fuel_receipts` WRITE;
/*!40000 ALTER TABLE `fuel_receipts` DISABLE KEYS */;
INSERT INTO `fuel_receipts` VALUES (1,1,'1234','2026-09-29',250.00,3.00,NULL,'2026-09-29 07:24:11','2026-09-29 07:24:11');
/*!40000 ALTER TABLE `fuel_receipts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fuel_records`
--

DROP TABLE IF EXISTS `fuel_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fuel_records` (
  `fuel_record_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `record_year` smallint(5) unsigned NOT NULL,
  `record_month` tinyint(3) unsigned NOT NULL,
  `liters` decimal(10,2) NOT NULL DEFAULT 0.00,
  `expense_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `transaction_date` date DEFAULT NULL,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `approval_status` varchar(255) NOT NULL DEFAULT 'pending',
  `approval_feedback` text DEFAULT NULL,
  `approved_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`fuel_record_id`),
  KEY `fuel_records_vehicle_id_foreign` (`vehicle_id`),
  KEY `fuel_records_user_id_index` (`user_id`),
  CONSTRAINT `fuel_records_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fuel_records_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fuel_records`
--

LOCK TABLES `fuel_records` WRITE;
/*!40000 ALTER TABLE `fuel_records` DISABLE KEYS */;
INSERT INTO `fuel_records` VALUES (1,11,5,2026,9,3.00,250.00,NULL,'2026-09-29 07:24:11','2026-09-29 07:24:11','2026-09-29',0,'approved',NULL,NULL);
/*!40000 ALTER TABLE `fuel_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fuel_staff_assets`
--

DROP TABLE IF EXISTS `fuel_staff_assets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fuel_staff_assets` (
  `fuel_staff_asset_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `assigned_by_user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`fuel_staff_asset_id`),
  UNIQUE KEY `fuel_staff_assets_user_id_vehicle_id_unique` (`user_id`,`vehicle_id`),
  KEY `fuel_staff_assets_vehicle_id_foreign` (`vehicle_id`),
  KEY `fuel_staff_assets_assigned_by_user_id_foreign` (`assigned_by_user_id`),
  CONSTRAINT `fuel_staff_assets_assigned_by_user_id_foreign` FOREIGN KEY (`assigned_by_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `fuel_staff_assets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fuel_staff_assets_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fuel_staff_assets`
--

LOCK TABLES `fuel_staff_assets` WRITE;
/*!40000 ALTER TABLE `fuel_staff_assets` DISABLE KEYS */;
INSERT INTO `fuel_staff_assets` VALUES (1,11,5,11,'2026-09-29 07:20:20','2026-09-29 07:20:20'),(2,11,7,11,'2026-10-19 16:34:38','2026-10-19 16:34:38'),(3,11,8,11,'2026-10-21 14:12:59','2026-10-21 14:12:59'),(4,12,7,NULL,'2026-10-30 12:43:36','2026-10-30 12:43:36');
/*!40000 ALTER TABLE `fuel_staff_assets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fuel_trip_tickets`
--

DROP TABLE IF EXISTS `fuel_trip_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fuel_trip_tickets` (
  `fuel_trip_ticket_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fuel_record_id` int(10) unsigned NOT NULL,
  `driver_name` varchar(255) DEFAULT NULL,
  `government_car` varchar(255) DEFAULT NULL,
  `plate_number` varchar(255) DEFAULT NULL,
  `authorized_passenger` varchar(255) DEFAULT NULL,
  `places_visited` text DEFAULT NULL,
  `purpose` text DEFAULT NULL,
  `time_departure_office` time DEFAULT NULL,
  `issued_by_office` varchar(255) DEFAULT NULL,
  `time_departure_from` time DEFAULT NULL,
  `time_arrival_office` time DEFAULT NULL,
  `approx_distance` time DEFAULT NULL,
  `distance_unit` varchar(255) NOT NULL DEFAULT 'Kilometers',
  `gas_balance_a` decimal(8,2) DEFAULT NULL,
  `gas_issued_b` decimal(8,2) DEFAULT NULL,
  `gas_purchased_c` decimal(8,2) DEFAULT NULL,
  `gas_used_d` decimal(8,2) DEFAULT NULL,
  `gas_ending_e` decimal(8,2) DEFAULT NULL,
  `gear_oil` decimal(8,2) DEFAULT NULL,
  `lube_oil` decimal(8,2) DEFAULT NULL,
  `grease` decimal(8,2) DEFAULT NULL,
  `speedo_begin` decimal(10,2) DEFAULT NULL,
  `speedo_end` decimal(10,2) DEFAULT NULL,
  `speedo_distance` decimal(10,2) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`fuel_trip_ticket_id`),
  UNIQUE KEY `fuel_trip_tickets_fuel_record_id_unique` (`fuel_record_id`),
  CONSTRAINT `fuel_trip_tickets_fuel_record_id_foreign` FOREIGN KEY (`fuel_record_id`) REFERENCES `fuel_records` (`fuel_record_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fuel_trip_tickets`
--

LOCK TABLES `fuel_trip_tickets` WRITE;
/*!40000 ALTER TABLE `fuel_trip_tickets` DISABLE KEYS */;
INSERT INTO `fuel_trip_tickets` VALUES (1,1,'CHARLS driver','bajaj','1101-00000679267','charls','tuganay','rescue','15:22:00','15:22','15:22:00','15:22:00','15:22:00','Kilometers',1.00,3.00,2.00,1.00,5.00,NULL,NULL,NULL,NULL,NULL,0.00,NULL,'2026-09-29 07:24:11','2026-09-29 07:24:11');
/*!40000 ALTER TABLE `fuel_trip_tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fuel_withdrawal_slips`
--

DROP TABLE IF EXISTS `fuel_withdrawal_slips`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fuel_withdrawal_slips` (
  `fuel_withdrawal_slip_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fuel_record_id` int(10) unsigned DEFAULT NULL,
  `slip_number` varchar(255) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `charged_to` varchar(255) DEFAULT NULL,
  `driver_name` varchar(255) DEFAULT NULL,
  `plate_number` varchar(255) DEFAULT NULL,
  `approved_by` varchar(255) DEFAULT NULL,
  `issued_by` varchar(255) DEFAULT NULL,
  `quantity` decimal(8,2) DEFAULT NULL,
  `unit` varchar(255) NOT NULL DEFAULT 'Liters',
  `particulars` varchar(255) NOT NULL DEFAULT 'XCS',
  `purpose` text DEFAULT NULL,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `feedback` text DEFAULT NULL,
  `dept_head_approved_at` timestamp NULL DEFAULT NULL,
  `dept_head_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`fuel_withdrawal_slip_id`),
  UNIQUE KEY `fuel_withdrawal_slips_fuel_record_id_unique` (`fuel_record_id`),
  KEY `fuel_withdrawal_slips_user_id_foreign` (`user_id`),
  KEY `fuel_withdrawal_slips_dept_head_id_foreign` (`dept_head_id`),
  CONSTRAINT `fuel_withdrawal_slips_dept_head_id_foreign` FOREIGN KEY (`dept_head_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `fuel_withdrawal_slips_fuel_record_id_foreign` FOREIGN KEY (`fuel_record_id`) REFERENCES `fuel_records` (`fuel_record_id`) ON DELETE CASCADE,
  CONSTRAINT `fuel_withdrawal_slips_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fuel_withdrawal_slips`
--

LOCK TABLES `fuel_withdrawal_slips` WRITE;
/*!40000 ALTER TABLE `fuel_withdrawal_slips` DISABLE KEYS */;
INSERT INTO `fuel_withdrawal_slips` VALUES (2,NULL,'0002','2026-10-01','M.O','CHARLS driver','1101-00000679267','MARY MAGSANAY','CHARLS driver',10.00,'LITERS','XCS','rescue',0,'approved',NULL,'2026-09-30 18:35:17',12,NULL,'2026-09-30 16:45:09','2026-09-30 21:04:21'),(3,NULL,'0003','2026-10-01','M.O','CHARLS driver','1101-00000679267','ADMIN','KYLA GALOS',11.00,'LITERS','XCS','testing',0,'approved',NULL,NULL,NULL,12,'2026-09-30 21:05:15','2026-10-19 17:33:49'),(4,NULL,'0004','2026-10-16','M.O','CHARLS driver','1101-00000679267','ADMIN','CHARLS driver',3.00,'LITERS','XCS','trip to tuganay',0,'approved',NULL,'2026-10-16 03:52:00',12,14,'2026-10-16 03:50:39','2026-10-16 03:52:28');
/*!40000 ALTER TABLE `fuel_withdrawal_slips` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `insurances`
--

DROP TABLE IF EXISTS `insurances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `insurances` (
  `insurance_id` int(11) NOT NULL AUTO_INCREMENT,
  `vehicle_id` int(11) NOT NULL,
  `provider` varchar(255) NOT NULL,
  `policy_number` varchar(255) NOT NULL,
  `issue_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`insurance_id`),
  KEY `insurances_vehicle_id_foreign` (`vehicle_id`),
  CONSTRAINT `insurances_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `insurances`
--

LOCK TABLES `insurances` WRITE;
/*!40000 ALTER TABLE `insurances` DISABLE KEYS */;
INSERT INTO `insurances` VALUES (1,5,'GSIS Insurance','INS-MC-2026-0002','2026-09-29','2026-10-30',0.00,'2026-09-29 07:02:13','2026-09-29 07:02:13'),(2,6,'Standard Insurance','INS-MC-2026-0002','2026-09-29','2026-10-31',0.00,'2026-09-29 07:37:34','2026-09-29 07:37:34'),(3,7,'Standard Insurance','ins12345','2026-10-19','2026-11-20',0.00,'2026-10-19 04:27:24','2026-10-19 04:27:24'),(4,8,'Standard Insurance','INS-MC-2026-0002','2026-10-21','2026-11-03',0.00,'2026-10-21 14:12:46','2026-10-21 14:12:46');
/*!40000 ALTER TABLE `insurances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `maintenance_parts`
--

DROP TABLE IF EXISTS `maintenance_parts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `maintenance_parts` (
  `part_id` int(11) NOT NULL AUTO_INCREMENT,
  `maintenance_id` int(11) NOT NULL,
  `part_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`part_id`),
  KEY `maintenance_parts_maintenance_id_foreign` (`maintenance_id`),
  CONSTRAINT `maintenance_parts_maintenance_id_foreign` FOREIGN KEY (`maintenance_id`) REFERENCES `maintenances` (`maintenance_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `maintenance_parts`
--

LOCK TABLES `maintenance_parts` WRITE;
/*!40000 ALTER TABLE `maintenance_parts` DISABLE KEYS */;
INSERT INTO `maintenance_parts` VALUES (1,1,'tire',2,500.00,'2026-09-29 07:26:05','2026-09-29 07:26:05'),(2,2,'tire',2,1700.00,'2026-09-30 20:38:59','2026-09-30 20:38:59'),(3,5,'door',1,100.00,'2026-10-18 23:51:20','2026-10-18 23:51:20'),(4,5,'glass',1,150.00,'2026-10-18 23:51:20','2026-10-18 23:51:20'),(5,4,'tire',2,500.00,'2026-10-19 16:25:05','2026-10-19 16:25:05'),(6,4,'oil',1,150.00,'2026-10-19 16:25:05','2026-10-19 16:25:05'),(7,6,'chain',1,10.00,'2026-10-19 16:40:42','2026-10-19 16:40:42'),(8,6,'tire',1,1000.00,'2026-10-19 16:40:42','2026-10-19 16:40:42'),(9,7,'fuel tank',1,1500.00,'2026-10-19 16:58:09','2026-10-19 16:58:09'),(10,9,'oil',1,250.00,'2026-11-09 07:08:58','2026-11-09 07:08:58');
/*!40000 ALTER TABLE `maintenance_parts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `maintenances`
--

DROP TABLE IF EXISTS `maintenances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `maintenances` (
  `maintenance_id` int(11) NOT NULL AUTO_INCREMENT,
  `vehicle_id` int(11) NOT NULL,
  `requested_by` int(11) DEFAULT NULL,
  `description` text NOT NULL,
  `service_provider` varchar(255) DEFAULT NULL,
  `total_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `maintenance_date` date NOT NULL,
  `is_done` tinyint(1) NOT NULL DEFAULT 0,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`maintenance_id`),
  KEY `maintenances_vehicle_id_foreign` (`vehicle_id`),
  KEY `maintenances_requested_by_foreign` (`requested_by`),
  CONSTRAINT `maintenances_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `maintenances_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `maintenances`
--

LOCK TABLES `maintenances` WRITE;
/*!40000 ALTER TABLE `maintenances` DISABLE KEYS */;
INSERT INTO `maintenances` VALUES (1,5,NULL,'flat','charls corp.',500.00,'2026-09-29',1,1,NULL,'2026-09-29 07:15:03','2026-09-29 07:26:05'),(2,5,NULL,'flat','charls corp.',1700.00,'2026-10-01',1,1,NULL,'2026-09-30 20:37:34','2026-09-30 20:38:59'),(3,5,14,'123',NULL,0.00,'2026-10-16',0,0,NULL,'2026-10-16 00:09:00','2026-10-16 00:09:00'),(4,5,14,'Test update by DH','charls corp.',650.00,'2026-10-19',1,1,NULL,'2026-10-18 23:33:01','2026-10-19 16:25:05'),(5,5,14,'door, glass','charls corp.',250.00,'2026-10-19',1,1,NULL,'2026-10-18 23:43:29','2026-10-18 23:51:20'),(6,7,14,'chain, tire','charls corp.',1010.00,'2026-10-20',1,1,NULL,'2026-10-19 16:39:29','2026-10-19 16:40:42'),(7,7,14,'fuel tank','charls corp.',1500.00,'2026-10-20',1,1,NULL,'2026-10-19 16:57:42','2026-10-19 16:58:09'),(8,5,14,'coke',NULL,0.00,'2026-10-20',0,0,NULL,'2026-10-19 17:31:33','2026-10-19 17:31:33'),(9,8,14,'oil','charls corp.',250.00,'2026-11-09',1,1,NULL,'2026-11-09 07:07:45','2026-11-09 07:08:58');
/*!40000 ALTER TABLE `maintenances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_05_08_164732_add_role_to_users_table',1),(5,'2026_05_08_165225_create_vehicles_table',1),(6,'2026_05_08_165227_create_registrations_table',1),(7,'2026_05_08_165228_create_insurances_table',1),(8,'2026_05_08_165230_create_maintenances_table',1),(9,'2026_05_08_165231_create_maintenance_parts_table',1),(10,'2026_05_08_165233_create_documents_table',1),(11,'2026_05_08_165234_create_expenses_table',1),(12,'2026_05_08_165236_create_activity_logs_table',1),(13,'2026_05_08_165745_create_notifications_table',1),(14,'2026_05_08_211415_add_image_path_to_vehicles_table',1),(15,'2026_05_08_211417_add_status_to_maintenances_table',1),(16,'2026_05_21_231800_add_must_change_password_to_users_table',1),(17,'2026_05_22_130613_add_expiry_fields_to_notifications_table',1),(18,'2026_05_25_000001_rename_id_columns_to_descriptive_names',1),(19,'2026_05_25_000002_change_bigint_to_int_columns',1),(20,'2026_05_25_000003_drop_inspection_type_from_maintenances',1),(21,'2026_05_29_161714_add_color_to_vehicles_table',1),(22,'2026_05_29_205536_add_archived_at_to_maintenances_table',1),(23,'2026_05_30_000001_add_specific_vehicle_type_and_remarks_to_vehicles',1),(24,'2026_06_01_000001_make_plate_number_nullable_for_floaters',1),(25,'2026_06_15_000003_remove_partnerships_and_column',1),(26,'2026_06_18_165146_modify_fuel_records_table',1),(27,'2026_06_19_000001_add_is_active_to_users_table',1),(28,'2026_06_19_000002_add_fuel_fields_to_vehicles_table',1),(29,'2026_06_19_000003_create_fuel_staff_assets_table',1),(30,'2026_06_19_000004_create_fuel_records_table',1),(31,'2026_06_19_000005_create_fuel_documents_table',1),(32,'2026_06_19_000006_create_fuel_structured_docs_tables',1),(33,'2026_07_09_000001_add_chassis_number_to_vehicles_table',1),(34,'2026_07_09_000002_cleanup_fuel_records_and_fix_fuel_documents',1),(35,'2026_07_10_000001_update_fuel_withdrawal_slips_standalone',1),(36,'2026_07_11_133806_add_service_provider_to_maintenances_table',1),(37,'2026_07_13_095553_add_temporary_password_expires_at_to_users_table',1),(38,'2026_07_13_120204_add_previous_password_to_users_table',1),(39,'2026_07_20_000001_drop_fuel_records_period_unique',1),(40,'2026_07_20_000002_change_approx_distance_to_time',1),(41,'2026_07_21_183946_add_is_archived_to_fuel_withdrawal_slips_table',1),(42,'2026_07_21_190656_add_machinery_to_vehicle_type_enum',1),(43,'2026_07_27_130335_add_status_and_user_id_to_fuel_withdrawal_slips_table',1),(44,'2026_07_27_134651_add_approval_workflow_to_fuel_records_table',1),(45,'2026_07_27_141421_add_purpose_to_fuel_withdrawal_slips_table',1),(46,'2026_08_22_000001_create_driver_vehicle_assignments_table',1),(47,'2026_08_22_000002_create_vehicle_defect_reports_table',1),(48,'2026_08_23_003304_add_is_archived_to_vehicle_defect_reports_table',1),(49,'2026_09_09_225256_add_department_to_users_table',1),(50,'2026_09_09_225303_add_department_to_vehicles_table',1),(51,'2026_09_09_225325_alter_vehicle_defect_reports_table_for_department_heads',1),(52,'2026_09_11_160221_add_file_no_to_vehicles_table',1),(53,'2026_09_17_234500_add_workflow_and_feedback_fields_to_requests_tables',1),(54,'2026_10_16_000001_create_defect_items_table_and_update_vehicle_defect_reports',2),(55,'2026_10_16_110900_add_on_behalf_fields_to_vehicle_defect_reports',3),(56,'2026_10_30_000001_create_user_agreements_table',4),(57,'2026_11_07_000001_add_secondary_role_to_users_table',5);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `expiry_type` varchar(255) DEFAULT NULL COMMENT 'registration or insurance',
  `due_date` date DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`notification_id`),
  UNIQUE KEY `notifications_user_id_vehicle_id_expiry_type_due_date_unique` (`user_id`,`vehicle_id`,`expiry_type`,`due_date`),
  KEY `notifications_vehicle_id_foreign` (`vehicle_id`),
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `notifications_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=126 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,12,5,NULL,NULL,'New Defect Report Pending Approval','New defect report (MRF-0001) filed for vehicle 1101-00000679267 by CHARLS driver. Requires your approval.',1,'2026-09-29 15:13:43','2026-09-29 07:13:43','2026-10-17 11:40:40'),(2,5,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0001) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-09-29 15:14:35','2026-09-29 07:14:35','2026-09-29 07:14:35'),(3,9,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0001) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-09-29 15:14:35','2026-09-29 07:14:35','2026-09-29 07:14:35'),(4,10,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0001) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-09-29 15:14:35','2026-09-29 07:14:35','2026-09-29 07:14:35'),(5,NULL,5,NULL,NULL,'Defect Report Approved','Your defect report (MRF-0001) has been approved by your department head and sent to maintenance staff.',1,'2026-09-29 15:14:35','2026-09-29 07:14:35','2026-09-30 20:57:53'),(6,NULL,5,NULL,NULL,'Maintenance Started','Maintenance staff has received your signed request (MRF-0001) and the maintenance record has been created for vehicle 1101-00000679267.',1,'2026-09-29 15:15:03','2026-09-29 07:15:03','2026-09-30 20:57:53'),(7,12,NULL,NULL,NULL,'New Withdrawal Slip Pending Approval','Driver CHARLS driver requested withdrawal slip #0001 for 1101-00000679267. Requires your approval.',1,'2026-09-29 15:16:20','2026-09-29 07:16:20','2026-10-30 15:42:51'),(8,5,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Withdrawal slip #0001 for 1101-00000679267 was approved by Department Head KYLA GALOS. Awaiting Fuel Staff approval.',0,'2026-09-29 15:16:41','2026-09-29 07:16:41','2026-09-29 07:16:41'),(9,9,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Withdrawal slip #0001 for 1101-00000679267 was approved by Department Head KYLA GALOS. Awaiting Fuel Staff approval.',0,'2026-09-29 15:16:41','2026-09-29 07:16:41','2026-09-29 07:16:41'),(10,11,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Withdrawal slip #0001 for 1101-00000679267 was approved by Department Head KYLA GALOS. Awaiting Fuel Staff approval.',1,'2026-09-29 15:16:41','2026-09-29 07:16:41','2026-10-21 13:27:05'),(11,NULL,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Your withdrawal slip #0001 was approved by your department head and forwarded to Fuel Staff.',1,'2026-09-29 15:16:41','2026-09-29 07:16:41','2026-09-30 20:57:53'),(12,NULL,NULL,NULL,NULL,'Withdrawal Slip Final Approval','Your withdrawal slip #0001 has been fully approved by Fuel Staff.',1,'2026-09-29 15:17:12','2026-09-29 07:17:12','2026-09-30 20:57:53'),(13,NULL,5,NULL,NULL,'Vehicle Ready','Vehicle 1101-00000679267 has been serviced and is ready for use.',1,'2026-09-29 15:26:05','2026-09-29 07:26:05','2026-09-30 20:57:53'),(14,5,5,'registration','2026-10-30','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1101-00000679267</strong> will expire on <strong>2026-10-30</strong>.',0,'2026-10-01 00:23:20','2026-09-30 16:23:20','2026-09-30 16:23:20'),(15,NULL,5,'registration','2026-10-30','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1101-00000679267</strong> will expire on <strong>2026-10-30</strong>.',0,'2026-10-01 00:23:20','2026-09-30 16:23:20','2026-09-30 16:23:20'),(16,9,5,'registration','2026-10-30','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1101-00000679267</strong> will expire on <strong>2026-10-30</strong>.',0,'2026-10-01 00:23:20','2026-09-30 16:23:20','2026-09-30 16:23:20'),(17,5,6,'registration','2026-10-31','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1234567</strong> will expire on <strong>2026-10-31</strong>.',0,'2026-10-01 00:23:20','2026-09-30 16:23:20','2026-09-30 16:23:20'),(18,NULL,6,'registration','2026-10-31','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1234567</strong> will expire on <strong>2026-10-31</strong>.',0,'2026-10-01 00:23:20','2026-09-30 16:23:20','2026-09-30 16:23:20'),(19,9,6,'registration','2026-10-31','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1234567</strong> will expire on <strong>2026-10-31</strong>.',0,'2026-10-01 00:23:20','2026-09-30 16:23:20','2026-09-30 16:23:20'),(20,5,5,'insurance','2026-10-30','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1101-00000679267</strong> will expire on <strong>2026-10-30</strong>.',0,'2026-10-01 00:23:21','2026-09-30 16:23:21','2026-09-30 16:23:21'),(21,NULL,5,'insurance','2026-10-30','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1101-00000679267</strong> will expire on <strong>2026-10-30</strong>.',0,'2026-10-01 00:23:21','2026-09-30 16:23:21','2026-09-30 16:23:21'),(22,9,5,'insurance','2026-10-30','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1101-00000679267</strong> will expire on <strong>2026-10-30</strong>.',0,'2026-10-01 00:23:21','2026-09-30 16:23:21','2026-09-30 16:23:21'),(23,5,6,'insurance','2026-10-31','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1234567</strong> will expire on <strong>2026-10-31</strong>.',0,'2026-10-01 00:23:21','2026-09-30 16:23:21','2026-09-30 16:23:21'),(24,NULL,6,'insurance','2026-10-31','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1234567</strong> will expire on <strong>2026-10-31</strong>.',0,'2026-10-01 00:23:21','2026-09-30 16:23:21','2026-09-30 16:23:21'),(25,9,6,'insurance','2026-10-31','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1234567</strong> will expire on <strong>2026-10-31</strong>.',0,'2026-10-01 00:23:21','2026-09-30 16:23:21','2026-09-30 16:23:21'),(26,12,NULL,NULL,NULL,'New Withdrawal Slip Pending Approval','Driver CHARLS driver requested withdrawal slip #0002 for 1101-00000679267. Requires your approval.',1,'2026-10-01 00:45:09','2026-09-30 16:45:09','2026-10-30 15:42:51'),(27,12,5,NULL,NULL,'New Defect Report Pending Approval','New defect report (MRF-0002) filed for vehicle 1101-00000679267 by CHARLS driver. Requires your approval.',1,'2026-10-01 00:48:43','2026-09-30 16:48:43','2026-10-30 15:42:51'),(28,5,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0002) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-01 02:35:11','2026-09-30 18:35:11','2026-09-30 18:35:11'),(29,9,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0002) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-01 02:35:11','2026-09-30 18:35:11','2026-09-30 18:35:11'),(30,10,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0002) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-01 02:35:11','2026-09-30 18:35:11','2026-09-30 18:35:11'),(31,NULL,5,NULL,NULL,'Defect Report Approved','Your defect report (MRF-0002) has been approved by your department head and sent to maintenance staff.',1,'2026-10-01 02:35:11','2026-09-30 18:35:11','2026-09-30 20:57:53'),(32,5,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Withdrawal slip #0002 for 1101-00000679267 was approved by Department Head KYLA GALOS. Awaiting Fuel Staff approval.',0,'2026-10-01 02:35:17','2026-09-30 18:35:17','2026-09-30 18:35:17'),(33,9,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Withdrawal slip #0002 for 1101-00000679267 was approved by Department Head KYLA GALOS. Awaiting Fuel Staff approval.',0,'2026-10-01 02:35:17','2026-09-30 18:35:17','2026-09-30 18:35:17'),(34,11,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Withdrawal slip #0002 for 1101-00000679267 was approved by Department Head KYLA GALOS. Awaiting Fuel Staff approval.',1,'2026-10-01 02:35:17','2026-09-30 18:35:17','2026-10-21 13:27:05'),(35,NULL,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Your withdrawal slip #0002 was approved by your department head and forwarded to Fuel Staff.',1,'2026-10-01 02:35:17','2026-09-30 18:35:17','2026-09-30 20:57:53'),(36,NULL,5,NULL,NULL,'Maintenance Started','Maintenance staff has received your signed request (MRF-0002) and the maintenance record has been created for vehicle 1101-00000679267.',1,'2026-10-01 04:37:34','2026-09-30 20:37:34','2026-09-30 20:57:53'),(37,NULL,5,NULL,NULL,'Vehicle Ready','Vehicle 1101-00000679267 has been serviced and is ready for use.',1,'2026-10-01 04:38:59','2026-09-30 20:38:59','2026-09-30 20:57:48'),(38,NULL,NULL,NULL,NULL,'Withdrawal Slip Final Approval','Your withdrawal slip #0002 has been fully approved by Fuel Staff.',0,'2026-10-01 05:04:21','2026-09-30 21:04:21','2026-09-30 21:04:21'),(39,11,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Withdrawal slip #0003 for 1101-00000679267 requires fuel staff approval.',1,'2026-10-01 05:05:15','2026-09-30 21:05:15','2026-10-21 13:27:05'),(40,NULL,NULL,'withdrawal_slip_created',NULL,'Withdrawal Slip Created for You','A withdrawal slip #0003 (11.00 LITERS) was created for you by KYLA GALOS (Department Head).',0,'2026-10-01 05:05:15','2026-09-30 21:05:15','2026-09-30 21:05:15'),(41,12,5,NULL,NULL,'New Defect Report Pending Approval','New defect report (MRF-0004) filed for vehicle 1101-00000679267 by CHARLS driver. Requires your approval.',1,'2026-10-16 08:07:22','2026-10-16 00:07:22','2026-10-30 15:42:51'),(42,5,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0004) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-16 08:08:09','2026-10-16 00:08:09','2026-10-16 00:08:09'),(43,9,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0004) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-16 08:08:09','2026-10-16 00:08:09','2026-10-16 00:08:09'),(44,10,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0004) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-16 08:08:09','2026-10-16 00:08:09','2026-10-16 00:08:09'),(45,14,5,NULL,NULL,'Defect Report Approved','Your defect report (MRF-0004) has been approved by your department head and sent to maintenance staff.',1,'2026-10-16 08:08:09','2026-10-16 00:08:09','2026-10-16 02:53:52'),(46,14,5,NULL,NULL,'Maintenance Started','Maintenance staff has received your signed request (MRF-0004) and the maintenance record has been created for vehicle 1101-00000679267.',1,'2026-10-16 08:09:00','2026-10-16 00:09:00','2026-10-16 02:53:47'),(47,12,5,NULL,NULL,'New Defect Report Pending Approval','New defect report (MRF-0005) filed for vehicle 1101-00000679267 by CHARLS driver. Requires your approval.',1,'2026-10-16 08:49:07','2026-10-16 00:49:07','2026-10-30 15:42:51'),(48,12,NULL,NULL,NULL,'New Withdrawal Slip Pending Approval','Driver CHARLS driver requested withdrawal slip #0004 for 1101-00000679267. Requires your approval.',1,'2026-10-16 11:50:39','2026-10-16 03:50:39','2026-10-30 15:42:51'),(49,5,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Withdrawal slip #0004 for 1101-00000679267 was approved by Department Head KYLA GALOS. Awaiting Fuel Staff approval.',0,'2026-10-16 11:52:00','2026-10-16 03:52:00','2026-10-16 03:52:00'),(50,9,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Withdrawal slip #0004 for 1101-00000679267 was approved by Department Head KYLA GALOS. Awaiting Fuel Staff approval.',0,'2026-10-16 11:52:00','2026-10-16 03:52:00','2026-10-16 03:52:00'),(51,11,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Withdrawal slip #0004 for 1101-00000679267 was approved by Department Head KYLA GALOS. Awaiting Fuel Staff approval.',1,'2026-10-16 11:52:00','2026-10-16 03:52:00','2026-10-21 13:27:05'),(52,14,NULL,NULL,NULL,'Withdrawal Slip Approved by Department Head','Your withdrawal slip #0004 was approved by your department head and forwarded to Fuel Staff.',0,'2026-10-16 11:52:00','2026-10-16 03:52:00','2026-10-16 03:52:00'),(53,14,NULL,NULL,NULL,'Withdrawal Slip Final Approval','Your withdrawal slip #0004 has been fully approved by Fuel Staff.',1,'2026-10-16 11:52:28','2026-10-16 03:52:28','2026-10-17 11:42:36'),(54,5,6,'registration','2026-11-16','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1234567</strong> will expire on <strong>2026-11-16</strong>.',0,'2026-10-17 19:36:36','2026-10-17 11:36:36','2026-10-17 11:36:36'),(55,NULL,6,'registration','2026-11-16','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1234567</strong> will expire on <strong>2026-11-16</strong>.',0,'2026-10-17 19:36:36','2026-10-17 11:36:36','2026-10-17 11:36:36'),(56,9,6,'registration','2026-11-16','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1234567</strong> will expire on <strong>2026-11-16</strong>.',0,'2026-10-17 19:36:36','2026-10-17 11:36:36','2026-10-17 11:36:36'),(57,5,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0005) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-19 06:59:46','2026-10-18 22:59:46','2026-10-18 22:59:46'),(58,9,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0005) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-19 06:59:46','2026-10-18 22:59:46','2026-10-18 22:59:46'),(59,10,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0005) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-19 06:59:46','2026-10-18 22:59:46','2026-10-18 22:59:46'),(60,14,5,NULL,NULL,'Defect Report Approved','Your defect report (MRF-0005) has been approved by your department head and sent to maintenance staff.',0,'2026-10-19 06:59:46','2026-10-18 22:59:46','2026-10-18 22:59:46'),(61,14,5,NULL,NULL,'Maintenance Started','Maintenance staff has received your signed request (MRF-0005) and the maintenance record has been created for vehicle 1101-00000679267.',0,'2026-10-19 07:33:01','2026-10-18 23:33:01','2026-10-18 23:33:01'),(62,12,5,NULL,NULL,'New Defect Report Pending Approval','New defect report (MRF-0006) filed for vehicle 1101-00000679267 by CHARLS driver. Requires your approval.',1,'2026-10-19 07:38:40','2026-10-18 23:38:40','2026-10-30 15:42:51'),(63,5,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0006) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-19 07:38:49','2026-10-18 23:38:49','2026-10-18 23:38:49'),(64,9,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0006) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-19 07:38:49','2026-10-18 23:38:49','2026-10-18 23:38:49'),(65,10,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0006) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-19 07:38:49','2026-10-18 23:38:49','2026-10-18 23:38:49'),(66,14,5,NULL,NULL,'Defect Report Approved','Your defect report (MRF-0006) has been approved by your department head and sent to maintenance staff.',0,'2026-10-19 07:38:49','2026-10-18 23:38:49','2026-10-18 23:38:49'),(67,14,5,NULL,NULL,'Maintenance Started','Maintenance staff has received your signed request (MRF-0006) and the maintenance record has been created for vehicle 1101-00000679267.',0,'2026-10-19 07:43:29','2026-10-18 23:43:29','2026-10-18 23:43:29'),(68,14,5,NULL,NULL,'Vehicle Ready','Vehicle 1101-00000679267 has been serviced and is ready for use.',0,'2026-10-19 07:51:20','2026-10-18 23:51:20','2026-10-18 23:51:20'),(69,14,5,NULL,NULL,'Vehicle Ready','Vehicle 1101-00000679267 has been serviced and is ready for use.',0,'2026-10-20 00:25:05','2026-10-19 16:25:05','2026-10-19 16:25:05'),(70,14,7,'defect_request_created',NULL,'Defect Request Created for You','Department Head KYLA GALOS created defect request MRF-0007 for your vehicle four1234 under your name.',0,'2026-10-20 00:39:08','2026-10-19 16:39:08','2026-10-19 16:39:08'),(71,5,7,NULL,NULL,'Defect Report Update','New defect report (MRF-0007) filed and approved for vehicle four1234 by Department Head KYLA GALOS.',0,'2026-10-20 00:39:08','2026-10-19 16:39:08','2026-10-19 16:39:08'),(72,9,7,NULL,NULL,'Defect Report Update','New defect report (MRF-0007) filed and approved for vehicle four1234 by Department Head KYLA GALOS.',0,'2026-10-20 00:39:08','2026-10-19 16:39:08','2026-10-19 16:39:08'),(73,10,7,NULL,NULL,'Defect Report Update','New defect report (MRF-0007) filed and approved for vehicle four1234 by Department Head KYLA GALOS.',0,'2026-10-20 00:39:08','2026-10-19 16:39:08','2026-10-19 16:39:08'),(74,14,7,NULL,NULL,'Maintenance Started','Maintenance staff has received your signed request (MRF-0007) and the maintenance record has been created for vehicle four1234.',0,'2026-10-20 00:39:29','2026-10-19 16:39:29','2026-10-19 16:39:29'),(75,14,7,NULL,NULL,'Vehicle Ready','Vehicle four1234 has been serviced and is ready for use.',0,'2026-10-20 00:40:42','2026-10-19 16:40:42','2026-10-19 16:40:42'),(76,14,7,'defect_request_created',NULL,'Defect Request Created for You','Department Head KYLA GALOS created defect request MRF-0008 for your vehicle four1234 under your name.',0,'2026-10-20 00:57:25','2026-10-19 16:57:25','2026-10-19 16:57:25'),(77,5,7,NULL,NULL,'Defect Report Update','New defect report (MRF-0008) filed and approved for vehicle four1234 by Department Head KYLA GALOS.',0,'2026-10-20 00:57:25','2026-10-19 16:57:25','2026-10-19 16:57:25'),(78,9,7,NULL,NULL,'Defect Report Update','New defect report (MRF-0008) filed and approved for vehicle four1234 by Department Head KYLA GALOS.',0,'2026-10-20 00:57:25','2026-10-19 16:57:25','2026-10-19 16:57:25'),(79,10,7,NULL,NULL,'Defect Report Update','New defect report (MRF-0008) filed and approved for vehicle four1234 by Department Head KYLA GALOS.',0,'2026-10-20 00:57:25','2026-10-19 16:57:25','2026-10-19 16:57:25'),(80,14,7,NULL,NULL,'Maintenance Started','Maintenance staff has received your signed request (MRF-0008) and the maintenance record has been created for vehicle four1234.',0,'2026-10-20 00:57:42','2026-10-19 16:57:42','2026-10-19 16:57:42'),(81,14,7,NULL,NULL,'Vehicle Ready','Vehicle four1234 has been serviced and is ready for use.',0,'2026-10-20 00:58:09','2026-10-19 16:58:09','2026-10-19 16:58:09'),(82,12,5,'defect_request_created',NULL,'Defect Request Pending Your Approval','Maintenance Staff REA MENDEZ created defect request MRF-0009 for Driver CHARLS driver and 1101-00000679267 on your behalf. Your approval is required.',1,'2026-10-20 01:28:15','2026-10-19 17:28:15','2026-10-30 15:42:51'),(83,14,5,'defect_request_created',NULL,'Defect Request Created on Your Behalf','Maintenance Staff REA MENDEZ created defect request MRF-0009 for 1101-00000679267 under your name. It is awaiting Department Head KYLA GALOS\'s approval.',0,'2026-10-20 01:28:15','2026-10-19 17:28:15','2026-10-19 17:28:15'),(84,12,7,'defect_request_created',NULL,'Defect Request Created on Your Behalf','Maintenance Staff REA MENDEZ created defect request MRF-0010 for Driver CHARLS driver and four1234 on your behalf. Driver and department-head approval were recorded automatically; it is awaiting maintenance processing.',1,'2026-10-20 01:30:55','2026-10-19 17:30:55','2026-10-30 15:42:51'),(85,14,7,'defect_request_created',NULL,'Defect Request Created on Your Behalf','Maintenance Staff REA MENDEZ created defect request MRF-0010 for four1234 under your name. Driver and Department Head KYLA GALOS\'s approval were recorded automatically; it is awaiting maintenance processing.',0,'2026-10-20 01:30:55','2026-10-19 17:30:55','2026-10-19 17:30:55'),(86,5,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0009) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-20 01:31:08','2026-10-19 17:31:08','2026-10-19 17:31:08'),(87,9,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0009) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-20 01:31:08','2026-10-19 17:31:08','2026-10-19 17:31:08'),(88,10,5,NULL,NULL,'Defect Report Update','New defect report (MRF-0009) approved for vehicle 1101-00000679267. Awaiting maintenance processing.',0,'2026-10-20 01:31:08','2026-10-19 17:31:08','2026-10-19 17:31:08'),(89,14,5,NULL,NULL,'Defect Report Approved','Your defect report (MRF-0009) has been approved by your department head and sent to maintenance staff.',0,'2026-10-20 01:31:08','2026-10-19 17:31:08','2026-10-19 17:31:08'),(90,14,5,NULL,NULL,'Maintenance Started','Maintenance staff has received your signed request (MRF-0009) and the maintenance record has been created for vehicle 1101-00000679267.',0,'2026-10-20 01:31:33','2026-10-19 17:31:33','2026-10-19 17:31:33'),(91,12,NULL,NULL,NULL,'Withdrawal Slip Final Approval','Your withdrawal slip #0003 has been fully approved by Fuel Staff.',1,'2026-10-20 01:33:49','2026-10-19 17:33:49','2026-10-30 15:42:51'),(92,5,7,'registration','2026-11-20','Registration Expiring Soon','The registration (LTO) for vehicle <strong>four1234</strong> will expire on <strong>2026-11-20</strong>.',0,'2026-10-21 21:17:05','2026-10-21 13:17:05','2026-10-21 13:17:05'),(93,NULL,7,'registration','2026-11-20','Registration Expiring Soon','The registration (LTO) for vehicle <strong>four1234</strong> will expire on <strong>2026-11-20</strong>.',0,'2026-10-21 21:17:05','2026-10-21 13:17:05','2026-10-21 13:17:05'),(94,9,7,'registration','2026-11-20','Registration Expiring Soon','The registration (LTO) for vehicle <strong>four1234</strong> will expire on <strong>2026-11-20</strong>.',0,'2026-10-21 21:17:05','2026-10-21 13:17:05','2026-10-21 13:17:05'),(95,5,7,'insurance','2026-11-20','Insurance Expiring Soon','The insurance policy (<strong>ins12345</strong>) for vehicle <strong>four1234</strong> will expire on <strong>2026-11-20</strong>.',0,'2026-10-21 21:17:05','2026-10-21 13:17:05','2026-10-21 13:17:05'),(96,NULL,7,'insurance','2026-11-20','Insurance Expiring Soon','The insurance policy (<strong>ins12345</strong>) for vehicle <strong>four1234</strong> will expire on <strong>2026-11-20</strong>.',0,'2026-10-21 21:17:05','2026-10-21 13:17:05','2026-10-21 13:17:05'),(97,9,7,'insurance','2026-11-20','Insurance Expiring Soon','The insurance policy (<strong>ins12345</strong>) for vehicle <strong>four1234</strong> will expire on <strong>2026-11-20</strong>.',0,'2026-10-21 21:17:05','2026-10-21 13:17:05','2026-10-21 13:17:05'),(98,5,8,'registration','2026-11-06','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1234567890</strong> will expire on <strong>2026-11-06</strong>.',0,'2026-10-21 23:33:53','2026-10-21 15:33:53','2026-10-21 15:33:53'),(99,NULL,8,'registration','2026-11-06','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1234567890</strong> will expire on <strong>2026-11-06</strong>.',0,'2026-10-21 23:33:53','2026-10-21 15:33:53','2026-10-21 15:33:53'),(100,9,8,'registration','2026-11-06','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1234567890</strong> will expire on <strong>2026-11-06</strong>.',0,'2026-10-21 23:33:53','2026-10-21 15:33:53','2026-10-21 15:33:53'),(101,5,8,'insurance','2026-11-03','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1234567890</strong> will expire on <strong>2026-11-03</strong>.',0,'2026-10-21 23:33:53','2026-10-21 15:33:53','2026-10-21 15:33:53'),(102,NULL,8,'insurance','2026-11-03','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1234567890</strong> will expire on <strong>2026-11-03</strong>.',0,'2026-10-21 23:33:53','2026-10-21 15:33:53','2026-10-21 15:33:53'),(103,9,8,'insurance','2026-11-03','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1234567890</strong> will expire on <strong>2026-11-03</strong>.',0,'2026-10-21 23:33:53','2026-10-21 15:33:53','2026-10-21 15:33:53'),(104,11,7,'unserviceable',NULL,'Managed Asset Unserviceable','Has been marked as <strong>unserviceable</strong> by <strong>ADMIN</strong>. (Category: <strong>Burial Services</strong>)',1,'2026-10-30 20:43:05','2026-10-30 12:43:05','2026-10-30 12:43:36'),(105,12,7,'unserviceable',NULL,'Department Vehicle Unserviceable','Vehicle <strong>four1234</strong> belonging to your department (<strong>HR</strong>) has been marked as <strong>unserviceable</strong> by <strong>ADMIN</strong>.',1,'2026-10-30 20:43:05','2026-10-30 12:43:05','2026-10-30 12:43:36'),(106,11,8,'unserviceable',NULL,'Managed Asset Unserviceable','Has been marked as <strong>unserviceable</strong> by <strong>ADMIN</strong>.',0,'2026-10-30 20:43:11','2026-10-30 12:43:11','2026-10-30 12:43:11'),(107,12,8,'unserviceable',NULL,'Department Vehicle Unserviceable','Vehicle <strong>1234567890</strong> belonging to your department (<strong>HR</strong>) has been marked as <strong>unserviceable</strong> by <strong>ADMIN</strong>.',1,'2026-10-30 20:43:11','2026-10-30 12:43:11','2026-10-30 15:42:51'),(108,11,7,'unserviceable',NULL,'Managed Asset Restored','Has been marked as <strong>serviceable</strong> by <strong>ADMIN</strong> and<br>was automatically added back to your managed assets.',0,'2026-10-30 20:43:36','2026-10-30 12:43:36','2026-10-30 12:43:36'),(109,12,7,'unserviceable',NULL,'Managed Asset Restored','Has been marked as <strong>serviceable</strong> by <strong>ADMIN</strong> and<br>was automatically added back to your managed assets.',1,'2026-10-30 20:43:36','2026-10-30 12:43:36','2026-10-30 15:42:51'),(110,12,7,'unserviceable',NULL,'Department Vehicle Restored','Vehicle <strong>four1234</strong> belonging to your department (<strong>HR</strong>) has been marked as <strong>serviceable</strong> by <strong>ADMIN</strong>.',1,'2026-10-30 20:43:36','2026-10-30 12:43:36','2026-10-30 15:42:51'),(111,15,5,'registration','2026-10-30','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1101-00000679267</strong> will expire on <strong>2026-10-30</strong>.',0,'2026-10-30 23:41:14','2026-10-30 15:41:14','2026-10-30 15:41:14'),(112,15,6,'registration','2026-11-16','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1234567</strong> will expire on <strong>2026-11-16</strong>.',0,'2026-10-30 23:41:14','2026-10-30 15:41:14','2026-10-30 15:41:14'),(113,15,7,'registration','2026-11-20','Registration Expiring Soon','The registration (LTO) for vehicle <strong>four1234</strong> will expire on <strong>2026-11-20</strong>.',0,'2026-10-30 23:41:14','2026-10-30 15:41:14','2026-10-30 15:41:14'),(114,15,8,'registration','2026-11-06','Registration Expiring Soon','The registration (LTO) for vehicle <strong>1234567890</strong> will expire on <strong>2026-11-06</strong>.',0,'2026-10-30 23:41:14','2026-10-30 15:41:14','2026-10-30 15:41:14'),(115,15,5,'insurance','2026-10-30','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1101-00000679267</strong> will expire on <strong>2026-10-30</strong>.',0,'2026-10-30 23:41:14','2026-10-30 15:41:14','2026-10-30 15:41:14'),(116,15,6,'insurance','2026-10-31','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1234567</strong> will expire on <strong>2026-10-31</strong>.',0,'2026-10-30 23:41:14','2026-10-30 15:41:14','2026-10-30 15:41:14'),(117,15,7,'insurance','2026-11-20','Insurance Expiring Soon','The insurance policy (<strong>ins12345</strong>) for vehicle <strong>four1234</strong> will expire on <strong>2026-11-20</strong>.',0,'2026-10-30 23:41:14','2026-10-30 15:41:14','2026-10-30 15:41:14'),(118,15,8,'insurance','2026-11-03','Insurance Expiring Soon','The insurance policy (<strong>INS-MC-2026-0002</strong>) for vehicle <strong>1234567890</strong> will expire on <strong>2026-11-03</strong>.',0,'2026-10-30 23:41:14','2026-10-30 15:41:14','2026-10-30 15:41:14'),(119,12,8,NULL,NULL,'New Defect Report Pending Approval','New defect report (MRF-0011) filed for vehicle 1234567890 by CHARLS driver. Requires your approval.',0,'2026-11-09 15:02:03','2026-11-09 07:02:03','2026-11-09 07:02:03'),(120,5,8,NULL,NULL,'Defect Report Update','New defect report (MRF-0011) approved for vehicle 1234567890. Awaiting maintenance processing.',0,'2026-11-09 15:03:48','2026-11-09 07:03:48','2026-11-09 07:03:48'),(121,9,8,NULL,NULL,'Defect Report Update','New defect report (MRF-0011) approved for vehicle 1234567890. Awaiting maintenance processing.',0,'2026-11-09 15:03:48','2026-11-09 07:03:48','2026-11-09 07:03:48'),(122,10,8,NULL,NULL,'Defect Report Update','New defect report (MRF-0011) approved for vehicle 1234567890. Awaiting maintenance processing.',0,'2026-11-09 15:03:48','2026-11-09 07:03:48','2026-11-09 07:03:48'),(123,14,8,NULL,NULL,'Defect Report Approved','Your defect report (MRF-0011) has been approved by your department head and sent to maintenance staff.',0,'2026-11-09 15:03:48','2026-11-09 07:03:48','2026-11-09 07:03:48'),(124,14,8,NULL,NULL,'Maintenance Started','Maintenance staff has received your signed request (MRF-0011) and the maintenance record has been created for vehicle 1234567890.',0,'2026-11-09 15:07:45','2026-11-09 07:07:45','2026-11-09 07:07:45'),(125,14,8,NULL,NULL,'Vehicle Ready','Vehicle 1234567890 has been serviced and is ready for use.',0,'2026-11-09 15:08:58','2026-11-09 07:08:58','2026-11-09 07:08:58');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `registrations`
--

DROP TABLE IF EXISTS `registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `registrations` (
  `registration_id` int(11) NOT NULL AUTO_INCREMENT,
  `vehicle_id` int(11) NOT NULL,
  `or_number` varchar(255) NOT NULL,
  `cr_number` varchar(255) NOT NULL,
  `issue_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`registration_id`),
  KEY `registrations_vehicle_id_foreign` (`vehicle_id`),
  CONSTRAINT `registrations_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `registrations`
--

LOCK TABLES `registrations` WRITE;
/*!40000 ALTER TABLE `registrations` DISABLE KEYS */;
INSERT INTO `registrations` VALUES (1,5,'1640077622','35636876-2','2019-07-01','2026-10-30',0.00,'2026-09-29 07:02:13','2026-09-29 07:02:13'),(2,6,'1640077622','35636876-2','2019-07-01','2026-10-31',0.00,'2026-09-29 07:37:34','2026-09-29 07:37:34'),(3,6,'oct-123','35636876-2','2026-10-16','2026-11-16',350.00,'2026-10-15 23:49:42','2026-10-15 23:49:42'),(4,7,'1640077622','35636876-2','2019-07-01','2026-11-20',0.00,'2026-10-19 04:27:24','2026-10-19 04:27:24'),(5,8,'123456','1234567','2026-10-21','2026-11-06',0.00,'2026-10-21 14:12:46','2026-10-21 14:12:46');
/*!40000 ALTER TABLE `registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('2ynAlz0u9vnEVfbB4NvnCKRjawuFHU7PkPbDbZj0',10,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo2OntzOjY6Il90b2tlbiI7czo0MDoiaEFEdnZwTU81cmJXZ0lqR2tCQTdXREI3NDRqbHBxcFlHbzRsOUlvZSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDI6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9tYWludGVuYW5jZS85L2V4cG9ydCI7czo1OiJyb3V0ZSI7czoxODoibWFpbnRlbmFuY2UuZXhwb3J0Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTA7czoxMToiYWN0aXZlX3JvbGUiO3M6Njoic3RhZmYyIjtzOjM6InVybCI7YTowOnt9fQ==',1794208143),('8lFyBAsPUfAuTrNAkXmnXyu6F6YAnMmVogQl8OCJ',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiM01TMEM4dmN5dld2Y2U2dVhVMjNEMm5XNWwwOUQ2YkcwMW9OVGVvaiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1794207405),('bsgxIS3LbCFQ0SbqIY7UNBsTsrOavScaQbfS492S',11,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoialpIM3JXaVZMZGp1YU5NWk5NYzFNSk53S0V4T3dhanphVnFMU0FDQSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9ub3RpZmljYXRpb25zL3VucmVhZC1jb3VudCI7czo1OiJyb3V0ZSI7czoyNjoibm90aWZpY2F0aW9ucy51bnJlYWQtY291bnQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxMTtzOjExOiJhY3RpdmVfcm9sZSI7czoxMDoiZnVlbF9zdGFmZiI7fQ==',1794208294),('HYfShqAKl8Xh5tlvUmessbsEDGRdVHJzt8wKEhVI',15,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoib2ZKZUtIclMwSUtNa0k1cEpVa21PcFJJT1Ewb1hEeU5MQlozNjFGSyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9ub3RpZmljYXRpb25zL3VucmVhZC1jb3VudCI7czo1OiJyb3V0ZSI7czoyNjoibm90aWZpY2F0aW9ucy51bnJlYWQtY291bnQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxNTtzOjExOiJhY3RpdmVfcm9sZSI7czo2OiJzdGFmZjEiO30=',1794208285),('Jcbo2yMLwzyK1ChSMiLPWV650kishkvoPkM01cWV',9,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiSGViVW13aGJlOEZKUk9nWUl6cWhjcHJ3Z3NreXRtR0V2N1dvVFFtVyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9kcml2ZXIvbXktdmVoaWNsZXMiO3M6NToicm91dGUiO3M6MTg6ImRyaXZlci5teS12ZWhpY2xlcyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjk7czoxMToiYWN0aXZlX3JvbGUiO3M6MTU6ImRlcGFydG1lbnRfaGVhZCI7fQ==',1794207535),('onjesTUCBonqxnpPgSU173FmLQi2sQcWgVIKzuD8',12,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiNGFlUEZqa1lXVzhTbTFMSFJucWQ3a2ZwVUJVY05JTXQ0dE8yb3VtUCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9ub3RpZmljYXRpb25zL3VucmVhZC1jb3VudCI7czo1OiJyb3V0ZSI7czoyNjoibm90aWZpY2F0aW9ucy51bnJlYWQtY291bnQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxMjtzOjExOiJhY3RpdmVfcm9sZSI7czoxNToiZGVwYXJ0bWVudF9oZWFkIjt9',1794208284),('qtZ2uUuOmC9z8MK32Gh7yDQIKbDhRMpYTVq2DsQW',14,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo2OntzOjY6Il90b2tlbiI7czo0MDoicWJIWmo4VDhvR09mTUFNaHNrRXRFZXRtbkhUT3NrcHluN0E2UXlQVSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9ub3RpZmljYXRpb25zL3VucmVhZC1jb3VudCI7czo1OiJyb3V0ZSI7czoyNjoibm90aWZpY2F0aW9ucy51bnJlYWQtY291bnQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxNDtzOjExOiJhY3RpdmVfcm9sZSI7czo2OiJkcml2ZXIiO3M6MzoidXJsIjthOjA6e319',1794208287),('r3W8gaaRN5QWtZ3fjNWNkrYRsj8JDlzfxVek5Vaz',9,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiYXFiN1Ztdjc3MzgxZUhDbTBhSGxBWWw5NHNkQ1BLN3NOc0RVMFRxNyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9kYXNoYm9hcmQiO3M6NToicm91dGUiO3M6OToiZGFzaGJvYXJkIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6OTtzOjExOiJhY3RpdmVfcm9sZSI7czo1OiJhZG1pbiI7fQ==',1794207630),('SX9VbbSb9njbhIUTklfPDLbsA9VYIzVcLzcTboX9',9,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiNEkyOXZqTkZ4a1NENXhTS2NNMG1wV2JYNWZab0VoOGRxdGRtdkVMMyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9kYXNoYm9hcmQiO3M6NToicm91dGUiO3M6OToiZGFzaGJvYXJkIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6OTtzOjExOiJhY3RpdmVfcm9sZSI7czo1OiJhZG1pbiI7fQ==',1794207501),('uZG3fVuo8j5iQljX6ew2Bq6qvcu5rIiNWYR8hsVh',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiRjlDSGQ1TUpMdXhQc1didXFscFZvUFdDdllrd2tFckNtU3ltRXdxWSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1794207405);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_agreements`
--

DROP TABLE IF EXISTS `user_agreements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_agreements` (
  `agreement_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `privacy_policy_version` varchar(50) NOT NULL,
  `terms_of_use_version` varchar(50) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'acknowledged',
  `acknowledged_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`agreement_id`),
  UNIQUE KEY `user_agreements_user_versions_unique` (`user_id`,`privacy_policy_version`,`terms_of_use_version`),
  CONSTRAINT `user_agreements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_agreements`
--

LOCK TABLES `user_agreements` WRITE;
/*!40000 ALTER TABLE `user_agreements` DISABLE KEYS */;
INSERT INTO `user_agreements` VALUES (1,9,'2026-10-30','2026-10-30','acknowledged','2026-10-30 15:38:45','2026-10-30 15:38:45','2026-10-30 15:38:45'),(2,15,'2026-10-30','2026-10-30','acknowledged','2026-10-30 15:41:14','2026-10-30 15:41:14','2026-10-30 15:41:14'),(3,12,'2026-10-30','2026-10-30','acknowledged','2026-10-30 15:42:45','2026-10-30 15:42:45','2026-10-30 15:42:45'),(4,11,'2026-10-30','2026-10-30','acknowledged','2026-10-31 04:57:31','2026-10-31 04:57:31','2026-10-31 04:57:31'),(5,14,'2026-10-30','2026-10-30','acknowledged','2026-11-09 06:59:29','2026-11-09 06:59:29','2026-11-09 06:59:29'),(6,10,'2026-10-30','2026-10-30','acknowledged','2026-11-09 07:03:57','2026-11-09 07:03:57','2026-11-09 07:03:57');
/*!40000 ALTER TABLE `user_agreements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `previous_password` varchar(255) DEFAULT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'staff1',
  `department` varchar(255) DEFAULT NULL,
  `secondary_role` varchar(255) DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `temporary_password_expires_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (5,'System Admin','admin@imonitor.com',NULL,'$2y$12$HABbaoqqSgHjxyWMchKPIO17PMGPI.nGmzPrGvCX45cU6Ty1IJEQy',NULL,'admin',NULL,NULL,0,NULL,1,NULL,'2026-09-25 12:34:58','2026-09-25 12:37:58'),(9,'ADMIN','imonitor2026@gmail.com',NULL,'$2y$12$32Yxh0m2yl2xhBSOqSfKfefZ7U84nGYJ3DDAMgI3FqfYENHrrAp2C',NULL,'admin','GSO','department_head',0,NULL,1,NULL,'2026-09-29 06:44:28','2026-11-06 17:34:25'),(10,'REA MENDEZ','mendez.rea@dnsc.edu.ph',NULL,'$2y$12$mMOMgWao.hGD9hNPagN5i.I8TVkme2z9V9R1Le2sYnexEtuMArgMm',NULL,'staff2',NULL,NULL,0,NULL,1,NULL,'2026-09-29 06:45:28','2026-09-29 07:30:00'),(11,'MARY MAGSANAY','magsanay.maryrose@dnsc.edu.ph',NULL,'$2y$12$F3K5Y6IFlP8QFSGzUQ4JpeBfrregq3aiq/wxuJsUNjI5nldbsXs/.',NULL,'fuel_staff',NULL,NULL,0,NULL,1,NULL,'2026-09-29 06:45:51','2026-09-30 20:19:11'),(12,'KYLA GALOS','galos.kylamarie@dnsc.edu.ph',NULL,'$2y$12$76L5/hiRU216b2PygHExEuwj9xPEkuDdSN9ucPp7.1kDvq.kV9J4a',NULL,'department_head','HR',NULL,0,NULL,1,NULL,'2026-09-29 06:51:43','2026-09-29 06:55:43'),(14,'CHARLS driver','canillocharls321@gmail.com',NULL,'$2y$12$qeuBKpZoV.XPAIQmqYquKO.DBS2TLkikBa6ctlixxr6zPC1JMOp2O',NULL,'driver','HR',NULL,0,NULL,1,NULL,'2026-10-15 23:54:23','2026-10-15 23:55:05'),(15,'CHARLS','charlscanillo04@gmail.com',NULL,'$2y$12$xFMmR7eigA8ONTEiODc50eWjLl.QanmGye37EX4iemYQ6Xmw81kNm',NULL,'staff1',NULL,NULL,0,NULL,1,NULL,'2026-10-30 15:39:00','2026-10-30 15:40:46');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vehicle_defect_reports`
--

DROP TABLE IF EXISTS `vehicle_defect_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vehicle_defect_reports` (
  `defect_report_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `vehicle_id` int(11) NOT NULL,
  `reported_by` int(11) NOT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_by_role` varchar(50) DEFAULT NULL,
  `is_on_behalf` tinyint(1) NOT NULL DEFAULT 0,
  `department` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `additional_notes` text DEFAULT NULL,
  `severity` varchar(32) NOT NULL DEFAULT 'medium',
  `defect_date` date NOT NULL,
  `department_head_name` varchar(255) DEFAULT NULL,
  `status` enum('pending_approval','awaiting_signature','signature_received','maintenance_created','rejected') DEFAULT 'pending_approval',
  `feedback` text DEFAULT NULL,
  `dept_head_approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `signed_confirmed_by` int(11) DEFAULT NULL,
  `signed_confirmed_at` timestamp NULL DEFAULT NULL,
  `maintenance_id` int(11) DEFAULT NULL,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`defect_report_id`),
  KEY `vehicle_defect_reports_vehicle_id_foreign` (`vehicle_id`),
  KEY `vehicle_defect_reports_reported_by_foreign` (`reported_by`),
  KEY `vehicle_defect_reports_signed_confirmed_by_foreign` (`signed_confirmed_by`),
  KEY `vehicle_defect_reports_maintenance_id_foreign` (`maintenance_id`),
  KEY `vehicle_defect_reports_approved_by_foreign` (`approved_by`),
  CONSTRAINT `vehicle_defect_reports_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `vehicle_defect_reports_maintenance_id_foreign` FOREIGN KEY (`maintenance_id`) REFERENCES `maintenances` (`maintenance_id`) ON DELETE SET NULL,
  CONSTRAINT `vehicle_defect_reports_reported_by_foreign` FOREIGN KEY (`reported_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `vehicle_defect_reports_signed_confirmed_by_foreign` FOREIGN KEY (`signed_confirmed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `vehicle_defect_reports_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vehicle_defect_reports`
--

LOCK TABLES `vehicle_defect_reports` WRITE;
/*!40000 ALTER TABLE `vehicle_defect_reports` DISABLE KEYS */;
INSERT INTO `vehicle_defect_reports` VALUES (4,5,14,NULL,NULL,0,NULL,'123',NULL,'minor','2026-10-16',NULL,'maintenance_created',NULL,'2026-10-16 00:08:09',12,9,'2026-10-16 00:09:00',3,0,'2026-10-16 00:07:22','2026-10-16 00:09:00'),(5,5,14,NULL,NULL,0,'HR','Test update by DH',NULL,'high','2026-10-08',NULL,'maintenance_created',NULL,'2026-10-18 22:59:46',12,9,'2026-10-18 23:33:01',4,0,'2026-10-16 00:49:07','2026-10-18 23:33:01'),(6,5,14,14,'driver',0,'HR',NULL,NULL,'critical','2026-10-18',NULL,'maintenance_created',NULL,'2026-10-18 23:38:49',12,10,'2026-10-18 23:43:29',5,0,'2026-10-18 23:38:40','2026-10-18 23:43:29'),(7,7,14,12,'department_head',1,'HR',NULL,NULL,'low','2026-10-19','KYLA GALOS','maintenance_created',NULL,'2026-10-19 16:39:08',12,10,'2026-10-19 16:39:29',6,0,'2026-10-19 16:39:08','2026-10-19 16:39:29'),(8,7,14,12,'department_head',1,'HR',NULL,NULL,'low','2026-10-19','KYLA GALOS','maintenance_created',NULL,'2026-10-19 16:57:25',12,10,'2026-10-19 16:57:42',7,0,'2026-10-19 16:57:25','2026-10-19 16:57:42'),(9,5,14,10,'staff2',1,'HR',NULL,NULL,'low','2026-10-20','KYLA GALOS','maintenance_created',NULL,'2026-10-19 17:31:08',12,10,'2026-10-19 17:31:33',8,0,'2026-10-19 17:28:15','2026-10-19 17:31:33'),(10,7,14,10,'staff2',1,'HR',NULL,NULL,'medium','2026-10-20','KYLA GALOS','awaiting_signature',NULL,'2026-10-19 17:30:55',12,NULL,NULL,NULL,0,'2026-10-19 17:30:55','2026-10-19 17:30:55'),(11,8,14,14,'driver',0,'HR',NULL,NULL,'medium','2026-11-08',NULL,'maintenance_created',NULL,'2026-11-09 07:03:48',12,10,'2026-11-09 07:07:45',9,0,'2026-11-09 07:02:03','2026-11-09 07:07:45');
/*!40000 ALTER TABLE `vehicle_defect_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vehicles`
--

DROP TABLE IF EXISTS `vehicles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vehicles` (
  `vehicle_id` int(11) NOT NULL AUTO_INCREMENT,
  `file_no` varchar(255) DEFAULT NULL,
  `plate_number` varchar(255) DEFAULT NULL,
  `department` varchar(255) DEFAULT NULL,
  `vehicle_type` enum('motorcycle','four_wheels','floater','machinery') NOT NULL,
  `specific_vehicle_type` varchar(255) DEFAULT NULL,
  `classification_model` varchar(255) NOT NULL,
  `assigned_to` varchar(255) NOT NULL,
  `specifications` text DEFAULT NULL,
  `color` varchar(255) DEFAULT NULL,
  `status` enum('serviceable','unserviceable') NOT NULL DEFAULT 'serviceable',
  `remarks` varchar(255) DEFAULT NULL,
  `fuel_service_category` varchar(255) DEFAULT NULL,
  `engine_number` varchar(255) DEFAULT NULL,
  `chassis_number` varchar(255) DEFAULT NULL,
  `serial_number` varchar(255) DEFAULT NULL,
  `body_number` varchar(255) DEFAULT NULL,
  `created_by_user_id` int(11) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `qr_code_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`vehicle_id`),
  UNIQUE KEY `vehicles_plate_number_unique` (`plate_number`),
  UNIQUE KEY `vehicles_file_no_unique` (`file_no`),
  KEY `vehicles_created_by_user_id_foreign` (`created_by_user_id`),
  CONSTRAINT `vehicles_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vehicles`
--

LOCK TABLES `vehicles` WRITE;
/*!40000 ALTER TABLE `vehicles` DISABLE KEYS */;
INSERT INTO `vehicles` VALUES (5,'01','1101-00000679267','HR','motorcycle','Motorcylce','Bajaj L5','HR',NULL,'blue','serviceable',NULL,'Fire Truck','eng12345','LX8XCJTB0JA016055',NULL,NULL,NULL,'vehicles/SHYXd6Xq3hw9Lu1X9xLel4pDh53T1ADTJrlQfArg.jpg','qrcodes/vehicle_5_plate.svg','2026-09-29 07:02:13','2026-10-30 16:38:19'),(6,'10','1234567','GSO','motorcycle','Motorcylce','Honda afb','GSO',NULL,'red','serviceable',NULL,NULL,'567890','LX8XCJTB0JA016055',NULL,NULL,NULL,'vehicles/fiKXv8kDe8s13Ov1AGRI8gM6VhxZzrrNB19j61oM.jpg','qrcodes/vehicle_6_plate.svg','2026-09-29 07:37:34','2026-10-30 16:38:19'),(7,'11','four1234','GSO','four_wheels','four wheels','traviz','GSO',NULL,'white','serviceable',NULL,'Burial Services','eng1234567890','LX8XCJTB0JA016055',NULL,NULL,NULL,'vehicles/xz875gtc6HyXD8V9a2hIoI9oHiIsz8QXDjsIkezo.png','qrcodes/vehicle_7_plate.svg','2026-10-19 04:27:23','2026-11-06 17:55:15'),(8,'02','1234567890','HR','motorcycle','Motorcylce','Bajaj L5','HR',NULL,'black','unserviceable',NULL,NULL,'qwert1234','wer1234',NULL,NULL,NULL,'vehicles/aDxSdjYuoTzUzz1eOYwZDN3gVw9E7XdSP42BGJp1.jpg','qrcodes/vehicle_8.svg','2026-10-21 14:12:46','2026-10-30 12:43:11');
/*!40000 ALTER TABLE `vehicles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'imonitor_db'
--

--
-- Dumping routines for database 'imonitor_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-10 21:30:48
