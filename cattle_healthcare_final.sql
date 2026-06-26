-- MySQL dump 10.13  Distrib 8.4.7, for Win64 (x86_64)
--
-- Host: localhost    Database: cattle_healthcare
-- ------------------------------------------------------
-- Server version	8.4.7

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
-- Table structure for table `cattle`
--

DROP TABLE IF EXISTS `cattle`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cattle` (
  `cattle_id` int NOT NULL AUTO_INCREMENT,
  `tag_number` varchar(20) NOT NULL,
  `name` varchar(20) NOT NULL,
  `owner_id` int NOT NULL,
  `breed` varchar(50) DEFAULT NULL,
  `gender` enum('Male','Female') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `dob` date DEFAULT NULL,
  `weight_kg` decimal(6,2) DEFAULT NULL,
  `status` enum('Healthy','Sick','Under Treatment','Deceased') DEFAULT 'Healthy',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cattle_id`),
  UNIQUE KEY `uq_cattle_tag` (`tag_number`),
  KEY `fk_cattle_owner` (`owner_id`),
  CONSTRAINT `fk_cattle_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cattle`
--

LOCK TABLES `cattle` WRITE;
/*!40000 ALTER TABLE `cattle` DISABLE KEYS */;
INSERT INTO `cattle` VALUES (1,'TG-001','',3,'Gir','Female','2019-04-10',420.00,'Healthy','2026-03-18 16:19:42'),(2,'TG-002','',3,'HF Cross','Female','2020-07-22',390.00,'Healthy','2026-03-18 16:19:42'),(3,'TG-003','',3,'Sahiwal','Male','2018-11-05',510.00,'Under Treatment','2026-03-18 16:19:42'),(4,'TG-004','',3,'Tharparkar','Female','2021-01-15',350.00,'Sick','2026-03-18 16:19:42'),(5,'PF-001','',5,'Gir','Female','2020-03-08',400.00,'Healthy','2026-03-18 16:19:42'),(6,'PF-002','',5,'Kankrej','Male','2019-09-14',480.00,'Healthy','2026-03-18 16:19:42'),(7,'TG-007','',13,'Sahiwala','Female','2026-03-03',58.00,'Under Treatment','2026-03-21 05:47:43'),(8,'TG-013','',16,'Gir','Female','2019-05-11',19.00,'Under Treatment','2026-03-31 08:04:09'),(9,'TG-009','ganga',16,'Gir','Female','2026-04-09',55.00,'Under Treatment','2026-04-09 17:42:00'),(10,'Tg-900','Gomati',16,'Sahiwala','Female','2024-03-10',160.00,'Under Treatment','2026-04-21 11:25:25'),(11,'999','laaax',20,'Moodla','Male','2026-04-02',350.00,'Healthy','2026-04-26 07:20:19'),(12,'TG-006','Basava',16,'Moodla','Male','2026-05-08',8.00,'Healthy','2026-05-09 10:01:22');
/*!40000 ALTER TABLE `cattle` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cattle_insurance`
--

DROP TABLE IF EXISTS `cattle_insurance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cattle_insurance` (
  `insurance_id` int NOT NULL AUTO_INCREMENT,
  `cattle_id` int NOT NULL,
  `policy_number` varchar(50) NOT NULL,
  `provider_name` varchar(100) NOT NULL,
  `insured_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('Active','Expired','Claimed') DEFAULT 'Active',
  PRIMARY KEY (`insurance_id`),
  UNIQUE KEY `uq_policy` (`policy_number`),
  KEY `fk_ins_cattle` (`cattle_id`),
  CONSTRAINT `fk_ins_cattle` FOREIGN KEY (`cattle_id`) REFERENCES `cattle` (`cattle_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cattle_insurance`
--

LOCK TABLES `cattle_insurance` WRITE;
/*!40000 ALTER TABLE `cattle_insurance` DISABLE KEYS */;
INSERT INTO `cattle_insurance` VALUES (1,1,'POL-TG001-2024','National Insurance Co.',50000.00,'2024-01-01','2024-12-31','Expired'),(2,3,'POL-TG003-2024','Oriental Insurance Co.',45000.00,'2024-01-01','2024-12-31','Expired'),(3,5,'POL-PF001-2024','New India Assurance Co.',48000.00,'2024-03-01','2025-02-28','Expired');
/*!40000 ALTER TABLE `cattle_insurance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vaccines`
--

DROP TABLE IF EXISTS `vaccines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vaccines` (
  `vaccine_id` int NOT NULL AUTO_INCREMENT,
  `vaccine_name` varchar(100) NOT NULL UNIQUE,
  `description` text,
  `standard_price` decimal(10,2) DEFAULT '0.00',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`vaccine_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vaccines`
--

LOCK TABLES `vaccines` WRITE;
/*!40000 ALTER TABLE `vaccines` DISABLE KEYS */;
INSERT INTO `vaccines` VALUES (1,'FMD Vaccine','Foot and Mouth Disease Vaccine',250.00,1,'2026-05-11 10:00:00','2026-05-11 10:00:00'),(2,'HS Vaccine','Haemorrhagic Septicaemia Vaccine',180.00,1,'2026-05-11 10:00:00','2026-05-11 10:00:00'),(3,'Brucellosis Vaccine','Brucellosis Vaccination',300.00,1,'2026-05-11 10:00:00','2026-05-11 10:00:00'),(4,'DSR Vaccine','Damping-off Stress Related Vaccine',200.00,1,'2026-05-11 10:00:00','2026-05-11 10:00:00');
/*!40000 ALTER TABLE `vaccines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cattle_vaccination`
--

DROP TABLE IF EXISTS `cattle_vaccination`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cattle_vaccination` (
  `vaccination_id` int NOT NULL AUTO_INCREMENT,
  `cattle_id` int NOT NULL,
  `cattle_tag_number` varchar(20) DEFAULT NULL,
  `vaccine_id` int NOT NULL,
  `vaccine_name` varchar(100) DEFAULT NULL,
  `vaccination_date` date NOT NULL,
  `vaccine_price` decimal(10,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`vaccination_id`),
  KEY `fk_vacc_cattle` (`cattle_id`),
  KEY `fk_vacc_vaccine` (`vaccine_id`),
  CONSTRAINT `fk_vacc_cattle` FOREIGN KEY (`cattle_id`) REFERENCES `cattle` (`cattle_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_vacc_vaccine` FOREIGN KEY (`vaccine_id`) REFERENCES `vaccines` (`vaccine_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cattle_vaccination`
--

LOCK TABLES `cattle_vaccination` WRITE;
/*!40000 ALTER TABLE `cattle_vaccination` DISABLE KEYS */;
INSERT INTO `cattle_vaccination` VALUES (1,1,'TG-001',1,'FMD Vaccine','2024-06-01',250.00,'2026-05-11 10:00:00'),(2,2,'TG-002',1,'FMD Vaccine','2024-06-01',250.00,'2026-05-11 10:00:00'),(3,1,'TG-001',2,'HS Vaccine','2024-08-15',180.00,'2026-05-11 10:00:00'),(4,5,'PF-001',3,'Brucellosis Vaccine','2024-07-20',300.00,'2026-05-11 10:00:00'),(5,6,'PF-002',1,'FMD Vaccine','2026-04-09',200.00,'2026-05-11 10:00:00'),(6,10,'Tg-900',4,'DSR Vaccine','2026-04-21',200.00,'2026-05-11 10:00:00'),(7,10,'Tg-900',1,'FMD Vaccine','2026-04-21',250.00,'2026-05-11 10:00:00'),(8,11,'999',4,'DSR Vaccine','2026-05-11',200.00,'2026-05-11 10:00:00'),(9,11,'999',4,'DSR Vaccine','2026-05-11',200.00,'2026-05-11 10:00:00'),(10,11,'999',4,'DSR Vaccine','2026-05-11',200.00,'2026-05-11 10:00:00'),(11,11,'999',4,'DSR Vaccine','2026-05-11',200.00,'2026-05-11 10:00:00');
/*!40000 ALTER TABLE `cattle_vaccination` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `circulars`
--

DROP TABLE IF EXISTS `circulars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `circulars` (
  `circular_id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `created_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`circular_id`),
  KEY `fk_circular_user` (`created_by`),
  CONSTRAINT `fk_circular_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `circulars`
--

LOCK TABLES `circulars` WRITE;
/*!40000 ALTER TABLE `circulars` DISABLE KEYS */;
INSERT INTO `circulars` VALUES (1,'FMD Outbreak Alert','Foot and Mouth Disease reported in nearby districts. Please vaccinate all cattle immediately and restrict movement.',1,'2026-03-18 16:19:42'),(2,'Winter Health Advisory','Ensure cattle have adequate shelter and warm water during cold months. Increase feed quantity by 15%.',1,'2026-03-18 16:19:42'),(3,'Vaccination Camp - Jan 25','Free FMD and HS vaccination camp at District Veterinary Hospital on January 25th. All farmers are requested to attend.',1,'2026-03-18 16:19:42');
/*!40000 ALTER TABLE `circulars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `diagnosis`
--

DROP TABLE IF EXISTS `diagnosis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `diagnosis` (
  `diagnosis_id` int NOT NULL AUTO_INCREMENT,
  `request_id` int DEFAULT NULL,
  `cattle_id` int NOT NULL,
  `vet_id` int NOT NULL,
  `disease_name` varchar(30) NOT NULL,
  `diagnosis_date` date NOT NULL,
  `diagnosis_charges` decimal(10,0) DEFAULT '0',
  PRIMARY KEY (`diagnosis_id`),
  KEY `fk_diagnosis_cattle` (`cattle_id`),
  KEY `fk_diagnosis_vet` (`vet_id`),
  KEY `idx_diagnosis_request` (`request_id`),
  CONSTRAINT `fk_diagnosis_cattle` FOREIGN KEY (`cattle_id`) REFERENCES `cattle` (`cattle_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_diagnosis_request` FOREIGN KEY (`request_id`) REFERENCES `diagnosis_requests` (`request_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_diagnosis_vet` FOREIGN KEY (`vet_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `diagnosis`
--

LOCK TABLES `diagnosis` WRITE;
/*!40000 ALTER TABLE `diagnosis` DISABLE KEYS */;
INSERT INTO `diagnosis` VALUES (1,NULL,3,2,'Foot and Mouth Disease','2024-11-20',1500),(2,NULL,4,2,'Mastitis','2024-12-01',800),(4,NULL,8,15,'cold','2026-04-09',300),(5,NULL,8,15,'Clinic Visit Required — Lethar','2026-04-10',0),(6,NULL,8,15,'Caugh','2026-04-21',100),(7,NULL,9,15,'Caugh','2026-04-25',0);
/*!40000 ALTER TABLE `diagnosis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `diagnosis_requests`
--

DROP TABLE IF EXISTS `diagnosis_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `diagnosis_requests` (
  `request_id` int NOT NULL AUTO_INCREMENT,
  `cattle_id` int NOT NULL,
  `owner_id` int NOT NULL,
  `vet_id` int NOT NULL,
  `severity` enum('Mild','Moderate','Severe') NOT NULL,
  `notes` text,
  `status` enum('Pending','Visit Clinic','In Treatment','Resolved') DEFAULT 'Pending',
  `vet_response` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`request_id`),
  KEY `fk_dr_cattle` (`cattle_id`),
  KEY `fk_dr_owner` (`owner_id`),
  KEY `fk_dr_vet` (`vet_id`),
  CONSTRAINT `fk_dr_cattle` FOREIGN KEY (`cattle_id`) REFERENCES `cattle` (`cattle_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dr_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_dr_vet` FOREIGN KEY (`vet_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `diagnosis_requests`
--

LOCK TABLES `diagnosis_requests` WRITE;
/*!40000 ALTER TABLE `diagnosis_requests` DISABLE KEYS */;
INSERT INTO `diagnosis_requests` VALUES (1,7,13,14,'Mild','not having food properly','In Treatment','dont feed the green food until it recovers','2026-03-21 10:13:06','2026-05-09 09:56:05'),(2,8,16,15,'Moderate','','Resolved','immediate action should be taken','2026-03-31 08:05:52','2026-05-09 09:56:05'),(3,8,16,15,'Mild','from past two days the above symptoms are found','In Treatment','Observe the cure status and consult if no recovery','2026-03-31 08:25:25','2026-05-09 09:56:05'),(4,8,16,15,'Moderate','','In Treatment','','2026-04-01 17:20:16','2026-05-09 09:56:05'),(5,9,16,15,'Moderate','','In Treatment','','2026-04-09 18:31:46','2026-05-09 09:56:05'),(6,10,16,14,'Mild','Light Fever from past 2 days observed','Pending',NULL,'2026-04-21 11:27:32','2026-05-09 09:56:05'),(7,10,16,14,'Mild','Sample report','Pending',NULL,'2026-04-21 11:28:54','2026-05-09 09:56:05');
/*!40000 ALTER TABLE `diagnosis_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `doctor_area_assignments`
--

DROP TABLE IF EXISTS `doctor_area_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `doctor_area_assignments` (
  `assignment_id` int NOT NULL AUTO_INCREMENT,
  `district` varchar(100) NOT NULL,
  `taluk` varchar(100) NOT NULL DEFAULT '',
  `district_normalized` varchar(100) NOT NULL,
  `taluk_normalized` varchar(100) NOT NULL DEFAULT '',
  `vet_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`assignment_id`),
  UNIQUE KEY `uq_doctor_area` (`district_normalized`,`taluk_normalized`),
  KEY `idx_doctor_area_vet` (`vet_id`),
  CONSTRAINT `fk_doctor_area_vet` FOREIGN KEY (`vet_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `doctor_area_assignments`
--

LOCK TABLES `doctor_area_assignments` WRITE;
/*!40000 ALTER TABLE `doctor_area_assignments` DISABLE KEYS */;
INSERT INTO `doctor_area_assignments` VALUES (1,'Dharwad','Hubli','dharwad','hubli',4,'2026-04-26 07:17:32','2026-05-09 09:56:05');
/*!40000 ALTER TABLE `doctor_area_assignments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `doctors`
--

DROP TABLE IF EXISTS `doctors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `doctors` (
  `user_id` int NOT NULL,
  `clinic_name` varchar(100) DEFAULT NULL,
  `address` text,
  `razorpay_account_id` varchar(80) DEFAULT NULL,
  `payment_account_name` varchar(100) DEFAULT NULL,
  `payment_account_status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `payment_account_updated_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_doctors_razorpay_account_id` (`razorpay_account_id`),
  CONSTRAINT `fk_doctors_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `doctors`
--

LOCK TABLES `doctors` WRITE;
/*!40000 ALTER TABLE `doctors` DISABLE KEYS */;
INSERT INTO `doctors` VALUES (2,'Green Meadows Vet Clinic','Chennai, TN',NULL,NULL,'active',NULL,'2026-03-18 16:19:42','2026-05-11 16:45:54'),(4,'Sunrise Animal Hospital','Coimbatore, TN',NULL,NULL,'active',NULL,'2026-03-18 16:19:42','2026-05-11 16:45:54'),(9,'777 clinic',NULL,NULL,NULL,'active',NULL,'2026-03-19 17:47:20','2026-05-11 16:45:54'),(10,'prabha',NULL,NULL,NULL,'active',NULL,'2026-03-19 18:12:23','2026-05-11 16:45:54'),(14,'ram',NULL,NULL,NULL,'active',NULL,'2026-03-21 09:55:02','2026-05-11 16:45:54'),(15,'ramesh vet',NULL,'acc_12345678910111','ramesh clinic','active','2026-04-26 13:33:48','2026-03-31 03:15:59','2026-05-11 16:45:54'),(17,'Shree Sai Clinic Dharwad',NULL,NULL,NULL,'active',NULL,'2026-04-21 11:37:01','2026-05-11 16:45:54'),(21,'Xyx clinic',NULL,NULL,NULL,'active',NULL,'2026-04-27 04:37:06','2026-05-11 16:45:54');
/*!40000 ALTER TABLE `doctors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `farmers`
--

DROP TABLE IF EXISTS `farmers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `farmers` (
  `user_id` int NOT NULL,
  `farm_name` varchar(100) DEFAULT NULL,
  `address` text,
  `district` varchar(100) NOT NULL DEFAULT '',
  `taluk` varchar(100) NOT NULL DEFAULT '',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  KEY `idx_farmers_area` (`district`,`taluk`),
  CONSTRAINT `fk_farmers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `farmers`
--

LOCK TABLES `farmers` WRITE;
/*!40000 ALTER TABLE `farmers` DISABLE KEYS */;
INSERT INTO `farmers` VALUES (3,'Suresh Green Farms','Hosur, Krishnagiri, TN','','','2026-03-18 16:19:42','2026-05-11 16:45:54'),(5,'Patel Dairy Farm','Anand, Gujarat','','','2026-03-18 16:19:42','2026-05-11 16:45:54'),(6,'Pk clinic','Dharwad','','','2026-03-18 16:44:24','2026-05-11 16:45:54'),(12,'manju','manju','','','2026-03-21 05:13:04','2026-05-11 16:45:54'),(13,'jss','jss','','','2026-03-21 05:14:18','2026-05-11 16:45:54'),(16,'mahesh farm','dharwad','','','2026-03-31 03:17:43','2026-05-11 16:45:54'),(18,'','dharwad','','','2026-04-21 15:29:36','2026-05-11 16:45:54'),(19,'akash','dharwad','','','2026-04-25 10:46:09','2026-05-11 16:45:54'),(20,'guru farms','Budarsingi','Dharwad','Hubli','2026-04-26 07:18:57','2026-05-11 16:45:54');
/*!40000 ALTER TABLE `farmers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `payment_id` int NOT NULL AUTO_INCREMENT,
  `diagnosis_id` int NOT NULL,
  `vet_id` int NOT NULL,
  `owner_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('online','cash') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'online',
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `status` enum('pending','paid','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `razorpay_order_id` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `razorpay_payment_id` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `razorpay_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `razorpay_transfer_account` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `razorpay_transfer_id` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `failure_reason` text COLLATE utf8mb4_unicode_ci,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uq_payment_diagnosis` (`diagnosis_id`),
  UNIQUE KEY `uq_payment_order` (`razorpay_order_id`),
  KEY `idx_payment_owner_status` (`owner_id`,`status`),
  KEY `idx_payment_vet_status` (`vet_id`,`status`),
  CONSTRAINT `fk_payment_diagnosis` FOREIGN KEY (`diagnosis_id`) REFERENCES `diagnosis` (`diagnosis_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_payment_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_payment_vet` FOREIGN KEY (`vet_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,4,15,16,300.00,'online','INR','pending','order_SjdJKedKkDnrYs',NULL,NULL,'acc_12345678910111',NULL,NULL,NULL,'2026-04-26 07:12:33','2026-05-09 09:56:05'),(2,6,15,16,100.00,'online','INR','pending','order_SnESE1rYk6oX8y',NULL,NULL,'acc_12345678910111',NULL,NULL,NULL,'2026-04-26 07:16:31','2026-05-09 10:26:34');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `request_symptoms`
--

DROP TABLE IF EXISTS `request_symptoms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `request_symptoms` (
  `request_id` int NOT NULL,
  `symptom_id` int NOT NULL,
  PRIMARY KEY (`request_id`,`symptom_id`),
  KEY `fk_rs_symptom` (`symptom_id`),
  CONSTRAINT `fk_rs_request` FOREIGN KEY (`request_id`) REFERENCES `diagnosis_requests` (`request_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rs_symptom` FOREIGN KEY (`symptom_id`) REFERENCES `symptoms` (`symptom_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `request_symptoms`
--

LOCK TABLES `request_symptoms` WRITE;
/*!40000 ALTER TABLE `request_symptoms` DISABLE KEYS */;
INSERT INTO `request_symptoms` VALUES (3,1),(6,1),(4,4),(5,4),(3,7),(1,9),(2,9),(4,9),(1,10),(2,10),(7,12);
/*!40000 ALTER TABLE `request_symptoms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `symptoms`
--

DROP TABLE IF EXISTS `symptoms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `symptoms` (
  `symptom_id` int NOT NULL AUTO_INCREMENT,
  `symptom_name` varchar(30) NOT NULL,
  PRIMARY KEY (`symptom_id`),
  UNIQUE KEY `uq_symptom_name` (`symptom_name`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `symptoms`
--

LOCK TABLES `symptoms` WRITE;
/*!40000 ALTER TABLE `symptoms` DISABLE KEYS */;
INSERT INTO `symptoms` VALUES (10,'Bloating'),(7,'Coughing'),(6,'Diarrhoea'),(1,'Fever'),(12,'Injury'),(4,'Lameness'),(9,'Lethargy'),(2,'Loss of Appetite'),(3,'Nasal Discharge'),(5,'Swollen Udder'),(8,'Weight Loss');
/*!40000 ALTER TABLE `symptoms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `treatment`
--

DROP TABLE IF EXISTS `treatment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `treatment` (
  `treatment_id` int NOT NULL AUTO_INCREMENT,
  `diagnosis_id` int DEFAULT NULL,
  `request_id` int DEFAULT NULL,
  `medicine_name` varchar(30) NOT NULL,
  `dosage` varchar(25) DEFAULT NULL,
  `duration` varchar(25) DEFAULT NULL,
  PRIMARY KEY (`treatment_id`),
  KEY `fk_treatment_diagnosis` (`diagnosis_id`),
  KEY `idx_treatment_request` (`request_id`),
  CONSTRAINT `fk_treatment_diagnosis` FOREIGN KEY (`diagnosis_id`) REFERENCES `diagnosis` (`diagnosis_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_treatment_request` FOREIGN KEY (`request_id`) REFERENCES `diagnosis_requests` (`request_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `treatment`
--

LOCK TABLES `treatment` WRITE;
/*!40000 ALTER TABLE `treatment` DISABLE KEYS */;
INSERT INTO `treatment` VALUES (1,1,NULL,'Antiviral Injection','5ml twice daily','7 days'),(2,1,NULL,'Vitamin B Complex','10ml once daily','5 days'),(3,2,NULL,'Amoxicillin','2g twice daily','5 days'),(4,2,NULL,'Anti-inflammatory','1g once daily','3 days'),(6,4,NULL,'dolo650','3 time','5 days'),(7,4,NULL,'dolo650','3 time','5 days'),(8,6,NULL,'Levocet C','10ml-0-10ml','5 days'),(9,7,NULL,'dolo650','3 time','5 days'),(10,NULL,1,'dolo650','3 time','5 days'),(11,NULL,4,'dolo650','3 time','5 days'),(12,NULL,4,'dolo650','3 time','5 days'),(13,NULL,3,'Levocet C','10ml-0-10ml','5 days'),(14,NULL,5,'dolo650','3 time','5 days');
/*!40000 ALTER TABLE `treatment` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `role` enum('admin','owner','vet') NOT NULL,
  `approval_status` enum('approved','pending','rejected') NOT NULL DEFAULT 'approved',
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Admin User','pradeepkoti90@gmail.com','$2y$12$kLgByjLeXWMPRVhE0nE87.vB1.ogQNx7LETfmI41yPoZVPTMmv1rS','9000000001','admin','approved','2026-03-18 16:19:42',NULL,'2026-03-18 16:19:42'),(2,'Dr. Ravi Kumar','vet@cattle.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','9000000002','vet','approved','2026-03-18 16:19:42',NULL,'2026-03-18 16:19:42'),(3,'Suresh Kumar','farmer@cattle.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','9000000003','owner','approved','2026-03-18 16:19:42',NULL,'2026-03-18 16:19:42'),(4,'Dr. Priya Nair','vet2@cattle.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','9000000004','vet','approved','2026-03-18 16:19:42',NULL,'2026-03-18 16:19:42'),(5,'Ramesh Patel','farmer2@cattle.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','9000000005','owner','approved','2026-03-18 16:19:42',NULL,'2026-03-18 16:19:42'),(6,'Pradeep Koti','p@gmail.com','$2y$12$mIO45K.nsgqB2CTIHAgc6uE62D7VlVzYxRRH54iehNsdNIKBa/4Fa','7348931177','owner','approved','2026-03-18 16:44:24',NULL,'2026-03-18 16:44:24'),(7,'admin','adm@adm.com','password18','7348931177','admin','approved','2026-03-18 17:42:42',NULL,'2026-03-18 17:42:42'),(8,'Admin','admin@example.com','$2y$12$4AsqTgNCsl1io37gSQCateYkHGTNl6rzvN.r6tWzgUnXi5jj9/If6','0000000000','admin','approved','2026-03-19 17:21:10',NULL,'2026-03-19 17:21:10'),(9,'varsha','varsharj777@gmail.com','$2y$12$FcpFCAV1zi2oHYctvfBg/.mMXodrx98SZZTrQEJ0.wRrm6OKL3K/C','7894561232','vet','approved','2026-03-19 17:47:20',NULL,'2026-03-19 17:47:20'),(10,'prabha','prabha@vet.com','$2y$12$mkSAez4.dHT1LBjvxJxvKeIW6tLLc/ctAV4MwKLe8e0XwOD6zi.Ua','1111111111','vet','approved','2026-03-19 18:12:23',NULL,'2026-03-19 18:12:23'),(11,'Pradeep Koti','xyz@email.com','$2y$12$kTlRbTVZs3w22b88FchZieUZfO4eUcQbzA9iJYtcL3kKs5EpXXg/K','7348931177','','approved','2026-03-21 04:21:04',NULL,'2026-03-21 04:21:04'),(12,'manju','manju@j.com','$2y$12$zr6taIvs3C/XvMkrfKDbX.y.h5oO/hyGObXc1hM7C1Tl4egH4pQpq','1122334455','owner','approved','2026-03-21 05:13:04',NULL,'2026-03-21 05:13:04'),(13,'jss','jss@mail.com','$2y$12$B5wR1MnmrXxq0V.0J4pOquDVfvCqYzLrH7S6chFcQCc1T1Lkx/lOG','1234567899','owner','approved','2026-03-21 05:14:18',NULL,'2026-03-21 05:14:18'),(14,'ram','ram@1.com','$2y$12$pBIiWcK06/oXr00ymBi2DusHFo6wu3LvfETDYP1V3tq67alWMrRf6','7777777777','vet','approved','2026-03-21 09:55:02',NULL,'2026-03-21 09:55:02'),(15,'Ramesh','ramesh@gmai.com','$2y$12$4LIH4Rn0Om8gR0oFEufBBuUIvQsf9ryzs5O0D5DtyF3FP0F8Nmxoy','1122334455','vet','approved','2026-03-31 03:15:59',NULL,'2026-03-31 03:15:59'),(16,'mahesh','mahesh@gmail.com','$2y$12$ngwh9soH8rF1Lex6Ha43geH/N0PY/NiCzaNi2L10cv1ryOKaRcuwq','5544332211','owner','approved','2026-03-31 03:17:43',NULL,'2026-03-31 03:17:43'),(17,'Mitr','himitr1@gmail.com','$2y$12$PlBI77Q8HG4GAFbed6OK5.Cf1IRw7qKmVINXeHurYUdyw18q1NXwS','7019284411','vet','approved','2026-04-21 11:37:01',NULL,'2026-04-21 11:37:01'),(18,'sunil','sunil1@gmail.com','$2y$12$p0EDOX1uO5T1kStxQBrAleAchyFrSb/taHHqmqMTOnnbQOqXHF/5.','1696969696','owner','approved','2026-04-21 15:29:36',NULL,'2026-04-21 15:29:36'),(19,'Akash','Ak@wamp.com','$2y$12$HSe4N0ByZvyZ8AstZfHQLeIzaq1MykqUbwVRBxShWnpGKjGSE3zu2','1234567899','owner','approved','2026-04-25 10:46:09',NULL,'2026-04-25 10:46:09'),(20,'Guru','Guru@gmail.com','$2y$12$AgGnYEuZ3kIqlRppOOcR.OVBmvONH7GC9mTyS4FcSx6znbnZD/gGi','7896654869','owner','approved','2026-04-26 07:18:57',NULL,'2026-04-26 07:18:57'),(21,'Xyz','Xyz1@gmail.com','$2y$12$vrqQVtlwcrcIBtkAl1EtxO3x2b2fTeP46xJC76G5TMjlBnQlWay02','9858645125','vet','approved','2026-04-27 04:37:06',NULL,'2026-04-27 04:37:06');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins` (
  `admin_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `admin_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `access_level` enum('super_admin','admin') NOT NULL DEFAULT 'admin',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `uq_admin_user` (`user_id`),
  UNIQUE KEY `uq_admin_email` (`email`),
  CONSTRAINT `fk_admin_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,1,'Admin User','pradeepkoti90@gmail.com','9000000001','super_admin','active','2026-03-18 16:19:42','2026-03-18 16:19:42'),(2,7,'admin','adm@adm.com','7348931177','admin','active','2026-03-18 17:42:42','2026-03-18 17:42:42'),(3,8,'Admin','admin@example.com','0000000000','admin','active','2026-03-19 17:21:10','2026-03-19 17:21:10');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-05-11 22:21:19
