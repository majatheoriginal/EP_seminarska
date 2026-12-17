-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: EP_trgovina
-- ------------------------------------------------------
-- Server version	8.4.13-0ubuntu0.26.04.1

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
-- Current Database: `EP_trgovina`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `EP_trgovina` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `EP_trgovina`;

--
-- Table structure for table `artikli`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `artikli` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `naziv` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `opis` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `cena` decimal(10,2) NOT NULL,
  `aktiven` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  FULLTEXT KEY `iskanje_artiklov` (`naziv`,`opis`),
  CONSTRAINT `artikli_chk_1` CHECK ((`cena` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `certifikati`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `certifikati` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uporabnik_id` int unsigned NOT NULL,
  `prstni_odtis` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prstni_odtis` (`prstni_odtis`),
  KEY `uporabnik_id` (`uporabnik_id`),
  CONSTRAINT `certifikati_ibfk_1` FOREIGN KEY (`uporabnik_id`) REFERENCES `uporabniki` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `kosarica`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kosarica` (
  `stranka_id` int unsigned NOT NULL,
  `artikel_id` int unsigned NOT NULL,
  `kolicina` int unsigned NOT NULL,
  PRIMARY KEY (`stranka_id`,`artikel_id`),
  KEY `artikel_id` (`artikel_id`),
  CONSTRAINT `kosarica_ibfk_1` FOREIGN KEY (`stranka_id`) REFERENCES `uporabniki` (`id`),
  CONSTRAINT `kosarica_ibfk_2` FOREIGN KEY (`artikel_id`) REFERENCES `artikli` (`id`),
  CONSTRAINT `kosarica_chk_1` CHECK ((`kolicina` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `narocila`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `narocila` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `stranka_id` int unsigned NOT NULL,
  `prodajalec_id` int unsigned DEFAULT NULL,
  `status` enum('neobdelano','potrjeno','preklicano','stornirano') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'neobdelano',
  `datum_oddaje` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `stranka_id` (`stranka_id`),
  KEY `prodajalec_id` (`prodajalec_id`),
  CONSTRAINT `narocila_ibfk_1` FOREIGN KEY (`stranka_id`) REFERENCES `uporabniki` (`id`),
  CONSTRAINT `narocila_ibfk_2` FOREIGN KEY (`prodajalec_id`) REFERENCES `uporabniki` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `naslovi`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `naslovi` (
  `uporabnik_id` int unsigned NOT NULL,
  `ulica` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hisna_stevilka` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `posta` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `postna_stevilka` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`uporabnik_id`),
  CONSTRAINT `naslovi_ibfk_1` FOREIGN KEY (`uporabnik_id`) REFERENCES `uporabniki` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ocene`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ocene` (
  `stranka_id` int unsigned NOT NULL,
  `artikel_id` int unsigned NOT NULL,
  `ocena` int NOT NULL,
  PRIMARY KEY (`stranka_id`,`artikel_id`),
  KEY `artikel_id` (`artikel_id`),
  CONSTRAINT `ocene_ibfk_1` FOREIGN KEY (`stranka_id`) REFERENCES `uporabniki` (`id`),
  CONSTRAINT `ocene_ibfk_2` FOREIGN KEY (`artikel_id`) REFERENCES `artikli` (`id`),
  CONSTRAINT `ocene_chk_1` CHECK ((`ocena` between 1 and 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `postavke_narocil`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `postavke_narocil` (
  `narocilo_id` int unsigned NOT NULL,
  `artikel_id` int unsigned NOT NULL,
  `kolicina` int unsigned NOT NULL,
  `cena_enote` decimal(10,2) NOT NULL,
  PRIMARY KEY (`narocilo_id`,`artikel_id`),
  KEY `artikel_id` (`artikel_id`),
  CONSTRAINT `postavke_narocil_ibfk_1` FOREIGN KEY (`narocilo_id`) REFERENCES `narocila` (`id`),
  CONSTRAINT `postavke_narocil_ibfk_2` FOREIGN KEY (`artikel_id`) REFERENCES `artikli` (`id`),
  CONSTRAINT `postavke_narocil_chk_1` CHECK ((`kolicina` > 0)),
  CONSTRAINT `postavke_narocil_chk_2` CHECK ((`cena_enote` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `slike_artiklov`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `slike_artiklov` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `artikel_id` int unsigned NOT NULL,
  `pot` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `artikel_id` (`artikel_id`),
  CONSTRAINT `slike_artiklov_ibfk_1` FOREIGN KEY (`artikel_id`) REFERENCES `artikli` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `uporabniki`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `uporabniki` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ime` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `priimek` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `eposta` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `zgosceno_geslo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vloga` enum('administrator','prodajalec','stranka') COLLATE utf8mb4_unicode_ci NOT NULL,
  `aktiven` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `eposta` (`eposta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-17 11:48:13
