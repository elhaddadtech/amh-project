-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Apr 28, 2026 at 12:35 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `amh_controle_v2`
--

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('laravel_cache_api.chrono_references_index_v1', 'a:4:{s:7:\"marques\";a:3:{i:0;s:7:\"KIENZLE\";i:1;s:11:\"VEEDER-ROOT\";i:2;s:17:\"SARA ELECTRONIQUE\";}s:5:\"v_max\";a:3:{i:0;i:125;i:1;i:140;i:2;i:180;}s:15:\"types_by_marque\";a:3:{s:7:\"KIENZLE\";a:13:{i:0;s:7:\"1318-02\";i:1;s:7:\"1318-06\";i:2;s:10:\"1318-06.15\";i:3;s:6:\"131824\";i:4;s:6:\"131825\";i:5;s:13:\"1318-26.70 42\";i:6;s:6:\"131827\";i:7;s:8:\"1318-xxx\";i:8;s:9:\"1324-1323\";i:9;s:4:\"1324\";i:10;s:9:\"MTCO 1324\";i:11;s:8:\"1324-xxx\";i:12;s:9:\"MTCO 1390\";}s:11:\"VEEDER-ROOT\";a:21:{i:0;s:7:\"KH 8404\";i:1;s:7:\"KH 8406\";i:2;s:7:\"KG 8404\";i:3;s:7:\"KG 8406\";i:4;s:7:\"KG 8456\";i:5;s:7:\"SG 8406\";i:6;s:7:\"HA 8406\";i:7;s:7:\"8400 xx\";i:8;s:8:\"8400-xxx\";i:9;s:4:\"2404\";i:10;s:4:\"2406\";i:11;s:8:\"2404 KGA\";i:12;s:8:\"2406 KGA\";i:13;s:8:\"2406 KHA\";i:14;s:8:\"2406 KAA\";i:15;s:8:\"2416 KAA\";i:16;s:8:\"2416 VAA\";i:17;s:6:\"2400xx\";i:18;s:12:\"Séries 2400\";i:19;s:8:\"24xx xxx\";i:20;s:9:\"240xx xxx\";}s:17:\"SARA ELECTRONIQUE\";a:1:{i:0;s:11:\"SE 2306 xxx\";}}s:23:\"homologations_by_marque\";a:3:{s:7:\"KIENZLE\";a:22:{i:0;s:7:\"MA 1001\";i:1;s:7:\"MA 1008\";i:2;s:7:\"MA 1013\";i:3;s:7:\"MA 1005\";i:4;s:7:\"MA 1009\";i:5;s:7:\"MA 1018\";i:6;s:7:\"MA 1004\";i:7;s:12:\"MA 0004/C/07\";i:8;s:12:\"MA 0001/C/07\";i:9;s:10:\"MA 2.77.13\";i:10;s:10:\"MA 2.78.13\";i:11;s:10:\"MA 2.69.10\";i:12;s:7:\"MA 1014\";i:13;s:7:\"MA 1015\";i:14;s:7:\"MA 1022\";i:15;s:10:\"MA 2.59.07\";i:16;s:10:\"MA 2.65.08\";i:17;s:12:\"MA 0003/C/07\";i:18;s:10:\"MA 2.79.13\";i:19;s:10:\"MA 2.80.13\";i:20;s:7:\"MA 1036\";i:21;s:7:\"MA 1038\";}s:11:\"VEEDER-ROOT\";a:20:{i:0;s:6:\"MA1007\";i:1;s:7:\"MA 1024\";i:2;s:7:\"MA 1002\";i:3;s:7:\"MA 1006\";i:4;s:7:\"MA 1003\";i:5;s:7:\"MA 1011\";i:6;s:7:\"MA 1012\";i:7;s:7:\"MA 1017\";i:8;s:10:\"MA 2.61.07\";i:9;s:10:\"MA 2.81.13\";i:10;s:10:\"MA 2.82.13\";i:11;s:6:\"MA1021\";i:12;s:6:\"MA1020\";i:13;s:7:\"MA 1028\";i:14;s:7:\"MA 1029\";i:15;s:7:\"MA 1025\";i:16;s:7:\"MA 1027\";i:17;s:10:\"MA 2.71.11\";i:18;s:7:\"MA 1030\";i:19;s:10:\"MA 2.67.09\";}s:17:\"SARA ELECTRONIQUE\";a:1:{i:0;s:10:\"MA 2.83.15\";}}}', 1777332054),
('laravel_cache_demande_index_tab_counts:v1:1:3c75a3f3a1e99874614cf5c230390943c3b1e5d0d18e65f32c35e6bf817da751', 'a:4:{s:14:\"rejetees_count\";i:5;s:19:\"non_conformes_count\";i:2;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:1;}', 1777138173),
('laravel_cache_demande_index_tab_counts:v1:1:4f53cda18c2baa0c0354bb5f9a3ecbe5ed12ab4d8e11ba873c2f11161202b945', 'a:4:{s:14:\"rejetees_count\";i:5;s:19:\"non_conformes_count\";i:2;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:1;}', 1777332191),
('laravel_cache_demande_index_tab_counts:v1:1:638025a8dfc88feffef1fdaee4358cf8fee28a4240fab887c777ee971b293fba', 'a:4:{s:14:\"rejetees_count\";i:1;s:19:\"non_conformes_count\";i:0;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777131092),
('laravel_cache_demande_index_tab_counts:v1:1:68118268422974e0701929b09b4fc134c165db713fb6c007ced475d17c7109c7', 'a:4:{s:14:\"rejetees_count\";i:5;s:19:\"non_conformes_count\";i:2;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:1;}', 1777138231),
('laravel_cache_demande_index_tab_counts:v1:1:a1657746b7d9316b9029707d9f73de3a6d76a0018158155ccfe6741061346151', 'a:4:{s:14:\"rejetees_count\";i:5;s:19:\"non_conformes_count\";i:2;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:1;}', 1777130732),
('laravel_cache_demande_index_tab_counts:v1:1:cd8b501c0068311ed9655e7c60bdb0995384b45a892dfc32d9cd09671b134fd1', 'a:4:{s:14:\"rejetees_count\";i:2;s:19:\"non_conformes_count\";i:0;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777130735),
('laravel_cache_demande_index_tab_counts:v1:1:f3cce1c2f3545cdc8b7416be6bb34dd75df97fc852357001cc0880ca640ac282', 'a:4:{s:14:\"rejetees_count\";i:1;s:19:\"non_conformes_count\";i:0;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777131185),
('laravel_cache_demande_index_tab_counts:v1:3:efdc40e009bb8258b398411200f751b32caccd9983c57ef9111c08041628fbda', 'a:4:{s:14:\"rejetees_count\";i:0;s:19:\"non_conformes_count\";i:0;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777161178),
('laravel_cache_demande_index_tab_counts:v1:3:f726096f9641b565bc404ce192a7b73d81706a33c3a8c64da69023837f3269c4', 'a:4:{s:14:\"rejetees_count\";i:0;s:19:\"non_conformes_count\";i:0;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777332190),
('laravel_cache_demande_index_tab_counts:v1:5:5dd89732b495d34454f57059ea1b45a067fa9b1d400ca336d8934a67c1757fbb', 'a:4:{s:14:\"rejetees_count\";i:0;s:19:\"non_conformes_count\";i:2;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777332196),
('laravel_cache_demande_index_tab_counts:v1:5:e25fb1ad97094216856369737392e57d293516b54dd5c9229c5ded1b08e7c726', 'a:4:{s:14:\"rejetees_count\";i:0;s:19:\"non_conformes_count\";i:2;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777139387),
('laravel_cache_demande_index_tab_counts:v1:5:efdc40e009bb8258b398411200f751b32caccd9983c57ef9111c08041628fbda', 'a:4:{s:14:\"rejetees_count\";i:0;s:19:\"non_conformes_count\";i:2;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777062619),
('laravel_cache_demande_index_tab_counts:v1:5:f726096f9641b565bc404ce192a7b73d81706a33c3a8c64da69023837f3269c4', 'a:4:{s:14:\"rejetees_count\";i:0;s:19:\"non_conformes_count\";i:2;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777148989),
('laravel_cache_demande_index_tab_counts:v1:8:4f53cda18c2baa0c0354bb5f9a3ecbe5ed12ab4d8e11ba873c2f11161202b945', 'a:4:{s:14:\"rejetees_count\";i:0;s:19:\"non_conformes_count\";i:0;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777153555),
('laravel_cache_demande_index_tab_counts:v1:8:58fbb46f47b2cf29cad65dcb345f71faaa12212f065a869950037c0c8928047a', 'a:4:{s:14:\"rejetees_count\";i:0;s:19:\"non_conformes_count\";i:0;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777214450),
('laravel_cache_demande_index_tab_counts:v1:8:68118268422974e0701929b09b4fc134c165db713fb6c007ced475d17c7109c7', 'a:4:{s:14:\"rejetees_count\";i:0;s:19:\"non_conformes_count\";i:0;s:29:\"signalees_reaffectation_count\";i:0;s:23:\"attente_action_dv_count\";i:0;}', 1777153175);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `causes_rejet`
--

CREATE TABLE `causes_rejet` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `libelle` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chronotachygraphes`
--

CREATE TABLE `chronotachygraphes` (
  `id` bigint UNSIGNED NOT NULL,
  `marque` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_modele` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numero_serie` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `annee_fabrication` year DEFAULT NULL,
  `numero_homologation` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `v_max` int DEFAULT NULL,
  `voltage` enum('12V','24V') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `circonference_installee` decimal(10,2) DEFAULT NULL,
  `circonference_corrigee` decimal(10,2) DEFAULT NULL,
  `coefficient_w_installe` decimal(10,2) DEFAULT NULL,
  `coefficient_w_corrige` decimal(10,2) DEFAULT NULL,
  `constante_k_installe` decimal(10,2) DEFAULT NULL,
  `constante_k_corrige` decimal(10,2) DEFAULT NULL,
  `date_installation` date DEFAULT NULL,
  `date_dernier_controle` date DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chronotachygraphes`
--

INSERT INTO `chronotachygraphes` (`id`, `marque`, `type_modele`, `numero_serie`, `annee_fabrication`, `numero_homologation`, `v_max`, `voltage`, `circonference_installee`, `circonference_corrigee`, `coefficient_w_installe`, `coefficient_w_corrige`, `constante_k_installe`, `constante_k_corrige`, `date_installation`, `date_dernier_controle`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'DF', 'SD', '345', '2010', '23344', 120, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-11 00:34:04', '2026-04-11 00:34:04', NULL),
(2, 'df', 'rt', '77', '2022', '298', 140, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-11 01:01:46', '2026-04-11 01:01:46', NULL),
(3, 'jd', 'hgd', '778', '2020', '567892', 180, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-11 01:27:29', '2026-04-11 01:27:29', NULL),
(4, 'hjd', 'gh', '67', '2020', '78902', 130, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-11 02:38:24', '2026-04-11 02:38:24', NULL),
(5, 'KIENZLE', '1318-02', '2013', '2020', 'MA 1014', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-13 11:04:06', '2026-04-13 11:04:06', NULL),
(6, 'SARA ELECTRONIQUE', 'SE 2306 xxx', '2020', '2010', 'MA 2.83.15', 180, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-13 12:09:26', '2026-04-13 12:09:26', NULL),
(7, 'SARA ELECTRONIQUE', 'SE 2306 xxx', '20220', '2020', 'MA 2.83.15', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, '2026-04-16 19:00:21', '2026-04-16 19:00:21', NULL),
(8, 'KIENZLE', '1318-26.70 42', '45', '2010', 'MA 1004', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, '2026-04-16 19:13:18', '2026-04-16 19:13:18', NULL),
(9, 'SARA ELECTRONIQUE', 'SE 2306 xxx', '12', '2010', 'MA 2.83.15', 140, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, '2026-04-19 18:50:34', '2026-04-19 18:50:34', NULL),
(10, 'KIENZLE', 'MTCO 1390', '20211', '2020', 'MA 1018', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, '2026-04-19 19:34:25', '2026-04-19 19:34:25', NULL),
(11, 'SARA ELECTRONIQUE', 'SE 2306 xxx', '3930', '2020', 'MA 2.83.15', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, '2026-04-19 19:50:53', '2026-04-19 19:50:53', NULL),
(12, 'SARA ELECTRONIQUE', 'SE 2306 xxx', '202222', '2020', 'MA 2.83.15', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, '2026-04-19 20:06:00', '2026-04-19 20:06:00', NULL),
(13, 'SARA ELECTRONIQUE', 'SE 2306 xxx', '576', '2020', 'MA 2.83.15', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-20 18:04:19', '2026-04-20 18:04:19', NULL),
(14, 'KIENZLE', '131825', '7800', '2020', 'MA 1004', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-20 19:01:12', '2026-04-21 21:22:02', NULL),
(15, 'KIENZLE', '131824', '45656', '2020', 'MA 1018', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-21 17:53:11', '2026-04-21 17:53:11', NULL),
(16, 'KIENZLE', '131825', '6789', '2020', 'MA 1004', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-21 18:12:53', '2026-04-21 18:12:53', NULL),
(17, 'KIENZLE', 'MTCO 1324', '34', '2020', 'MA 1009', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-21 18:24:41', '2026-04-21 18:24:41', NULL),
(18, 'KIENZLE', '1318-26.70 42', '34455555', '2020', 'MA 1018', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-22 22:49:32', '2026-04-22 22:49:32', NULL),
(19, 'KIENZLE', '1324', '2343', '2020', 'MA 1009', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-26 11:25:34', '2026-04-26 11:25:34', NULL),
(20, 'KIENZLE', '1318-26.70 42', '334', '2020', 'MA 1018', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-27 17:57:25', '2026-04-27 17:57:25', NULL),
(21, 'KIENZLE', '1318-02', '3242\'', '2020', 'MA 1009', 125, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-27 18:12:57', '2026-04-27 18:12:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `chrono_marques`
--

CREATE TABLE `chrono_marques` (
  `id` bigint UNSIGNED NOT NULL,
  `libelle` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` smallint UNSIGNED NOT NULL DEFAULT '0',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chrono_marques`
--

INSERT INTO `chrono_marques` (`id`, `libelle`, `ordre`, `actif`, `created_at`, `updated_at`) VALUES
(4, 'KIENZLE', 0, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(5, 'VEEDER-ROOT', 1, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(6, 'SARA ELECTRONIQUE', 2, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09');

-- --------------------------------------------------------

--
-- Table structure for table `chrono_marque_options`
--

CREATE TABLE `chrono_marque_options` (
  `id` bigint UNSIGNED NOT NULL,
  `chrono_marque_id` bigint UNSIGNED NOT NULL,
  `option_type` enum('type_modele','numero_homologation') COLLATE utf8mb4_unicode_ci NOT NULL,
  `libelle` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` smallint UNSIGNED NOT NULL DEFAULT '0',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chrono_marque_options`
--

INSERT INTO `chrono_marque_options` (`id`, `chrono_marque_id`, `option_type`, `libelle`, `ordre`, `actif`, `created_at`, `updated_at`) VALUES
(79, 4, 'type_modele', '1318-02', 0, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(80, 4, 'type_modele', '1318-06', 1, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(81, 4, 'type_modele', '1318-06.15', 2, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(82, 4, 'type_modele', '131824', 3, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(83, 4, 'type_modele', '131825', 4, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(84, 4, 'type_modele', '1318-26.70 42', 5, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(85, 4, 'type_modele', '131827', 6, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(86, 4, 'type_modele', '1318-xxx', 7, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(87, 4, 'type_modele', '1324-1323', 8, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(88, 4, 'type_modele', '1324', 9, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(89, 4, 'type_modele', 'MTCO 1324', 10, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(90, 4, 'type_modele', '1324-xxx', 11, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(91, 4, 'type_modele', 'MTCO 1390', 12, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(92, 4, 'numero_homologation', 'MA 1001', 0, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(93, 4, 'numero_homologation', 'MA 1008', 1, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(94, 4, 'numero_homologation', 'MA 1013', 2, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(95, 4, 'numero_homologation', 'MA 1005', 3, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(96, 4, 'numero_homologation', 'MA 1009', 4, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(97, 4, 'numero_homologation', 'MA 1018', 5, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(98, 4, 'numero_homologation', 'MA 1004', 6, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(99, 4, 'numero_homologation', 'MA 0004/C/07', 7, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(100, 4, 'numero_homologation', 'MA 0001/C/07', 8, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(101, 4, 'numero_homologation', 'MA 2.77.13', 9, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(102, 4, 'numero_homologation', 'MA 2.78.13', 10, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(103, 4, 'numero_homologation', 'MA 2.69.10', 11, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(104, 4, 'numero_homologation', 'MA 1014', 12, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(105, 4, 'numero_homologation', 'MA 1015', 13, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(106, 4, 'numero_homologation', 'MA 1022', 14, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(107, 4, 'numero_homologation', 'MA 2.59.07', 15, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(108, 4, 'numero_homologation', 'MA 2.65.08', 16, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(109, 4, 'numero_homologation', 'MA 0003/C/07', 17, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(110, 4, 'numero_homologation', 'MA 2.79.13', 18, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(111, 4, 'numero_homologation', 'MA 2.80.13', 19, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(112, 4, 'numero_homologation', 'MA 1036', 20, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(113, 4, 'numero_homologation', 'MA 1038', 21, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(114, 5, 'type_modele', 'KH 8404', 0, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(115, 5, 'type_modele', 'KH 8406', 1, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(116, 5, 'type_modele', 'KG 8404', 2, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(117, 5, 'type_modele', 'KG 8406', 3, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(118, 5, 'type_modele', 'KG 8456', 4, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(119, 5, 'type_modele', 'SG 8406', 5, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(120, 5, 'type_modele', 'HA 8406', 6, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(121, 5, 'type_modele', '8400 xx', 7, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(122, 5, 'type_modele', '8400-xxx', 8, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(123, 5, 'type_modele', '2404', 9, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(124, 5, 'type_modele', '2406', 10, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(125, 5, 'type_modele', '2404 KGA', 11, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(126, 5, 'type_modele', '2406 KGA', 12, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(127, 5, 'type_modele', '2406 KHA', 13, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(128, 5, 'type_modele', '2406 KAA', 14, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(129, 5, 'type_modele', '2416 KAA', 15, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(130, 5, 'type_modele', '2416 VAA', 16, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(131, 5, 'type_modele', '2400xx', 17, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(132, 5, 'type_modele', 'Séries 2400', 18, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(133, 5, 'type_modele', '24xx xxx', 19, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(134, 5, 'type_modele', '240xx xxx', 20, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(135, 5, 'numero_homologation', 'MA1007', 0, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(136, 5, 'numero_homologation', 'MA 1024', 1, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(137, 5, 'numero_homologation', 'MA 1002', 2, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(138, 5, 'numero_homologation', 'MA 1006', 3, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(139, 5, 'numero_homologation', 'MA 1003', 4, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(140, 5, 'numero_homologation', 'MA 1011', 5, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(141, 5, 'numero_homologation', 'MA 1012', 6, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(142, 5, 'numero_homologation', 'MA 1017', 7, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(143, 5, 'numero_homologation', 'MA 2.61.07', 8, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(144, 5, 'numero_homologation', 'MA 2.81.13', 9, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(145, 5, 'numero_homologation', 'MA 2.82.13', 10, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(146, 5, 'numero_homologation', 'MA1021', 11, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(147, 5, 'numero_homologation', 'MA1020', 12, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(148, 5, 'numero_homologation', 'MA 1028', 13, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(149, 5, 'numero_homologation', 'MA 1029', 14, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(150, 5, 'numero_homologation', 'MA 1025', 15, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(151, 5, 'numero_homologation', 'MA 1027', 16, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(152, 5, 'numero_homologation', 'MA 2.71.11', 17, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(153, 5, 'numero_homologation', 'MA 1030', 18, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(154, 5, 'numero_homologation', 'MA 2.67.09', 19, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(155, 6, 'type_modele', 'SE 2306 xxx', 0, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(156, 6, 'numero_homologation', 'MA 2.83.15', 0, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09');

-- --------------------------------------------------------

--
-- Table structure for table `chrono_v_max_options`
--

CREATE TABLE `chrono_v_max_options` (
  `id` bigint UNSIGNED NOT NULL,
  `valeur` smallint UNSIGNED NOT NULL,
  `ordre` smallint UNSIGNED NOT NULL DEFAULT '0',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chrono_v_max_options`
--

INSERT INTO `chrono_v_max_options` (`id`, `valeur`, `ordre`, `actif`, `created_at`, `updated_at`) VALUES
(4, 125, 0, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(5, 140, 1, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09'),
(6, 180, 2, 1, '2026-04-23 17:51:09', '2026-04-23 17:51:09');

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `id` bigint UNSIGNED NOT NULL,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ice` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cin` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adresse` text COLLATE utf8mb4_unicode_ci,
  `telephone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_personne` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `default_chronotachygraphe_id` bigint UNSIGNED DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`id`, `nom`, `ice`, `cin`, `adresse`, `telephone`, `email`, `contact_personne`, `default_chronotachygraphe_id`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'abdelmounaim elhaddad', NULL, 'ee3455', 'marrakech', '0675504195', 'a.elhaddad@uca.ac.ma', NULL, 14, 1, '2026-04-10 21:59:20', '2026-04-20 19:01:44', NULL),
(2, 'elhaddad', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-11 00:34:04', '2026-04-11 00:34:04', NULL),
(3, 'elhaddad', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-11 01:01:46', '2026-04-11 01:01:46', NULL),
(4, 'abdo1', NULL, NULL, NULL, NULL, 'test@gmail.com', NULL, 13, 1, '2026-04-13 11:04:06', '2026-04-20 18:04:24', NULL),
(5, 'said', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-21 17:53:11', '2026-04-21 17:53:11', NULL),
(6, 'test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-21 18:12:53', '2026-04-21 18:12:53', NULL),
(7, 'youness', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-21 18:24:41', '2026-04-21 18:24:41', NULL),
(8, 'elhaddad abdelmounaim', NULL, NULL, 'marrakech', '0775504195', 'elhaddadtech@gmail.com', NULL, NULL, 1, '2026-04-22 22:49:32', '2026-04-22 22:49:32', NULL),
(9, 'aziz', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-26 11:25:34', '2026-04-26 11:25:34', NULL),
(10, 'test1', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-27 17:57:24', '2026-04-27 17:57:24', NULL),
(11, 'test2', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-04-27 18:12:57', '2026-04-27 18:12:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `conditions_prealables`
--

CREATE TABLE `conditions_prealables` (
  `id` bigint UNSIGNED NOT NULL,
  `intervention_id` bigint UNSIGNED NOT NULL,
  `vehicule_a_vide` tinyint(1) DEFAULT NULL,
  `vehicule_en_bon_etat` tinyint(1) DEFAULT NULL,
  `pression_ag` decimal(5,2) DEFAULT NULL,
  `pression_ad` decimal(5,2) DEFAULT NULL,
  `pression_arg` decimal(5,2) DEFAULT NULL,
  `pression_ard` decimal(5,2) DEFAULT NULL,
  `usure_ag` decimal(5,2) DEFAULT NULL,
  `usure_ad` decimal(5,2) DEFAULT NULL,
  `usure_arg` decimal(5,2) DEFAULT NULL,
  `usure_ard` decimal(5,2) DEFAULT NULL,
  `marque_pneu` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_pneu` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `conditions_prealables`
--

INSERT INTO `conditions_prealables` (`id`, `intervention_id`, `vehicule_a_vide`, `vehicule_en_bon_etat`, `pression_ag`, `pression_ad`, `pression_arg`, `pression_ard`, `usure_ag`, `usure_ad`, `usure_arg`, `usure_ard`, `marque_pneu`, `reference_pneu`) VALUES
(1, 24, NULL, NULL, 3.00, 3.00, 3.00, 3.00, 3.00, 3.00, 3.00, 3.00, 'test', 'ttrr'),
(2, 21, NULL, NULL, 4.00, 4.00, 4.00, 4.00, 4.00, 4.00, 4.00, 4.00, 'TRT', 'RT'),
(3, 18, NULL, NULL, 5.00, 5.00, 5.00, 5.00, 5.00, 5.00, 5.00, 5.00, '5', '5'),
(4, 15, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(5, 27, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'testa', 'testa'),
(6, 33, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'tets', '3556'),
(7, 30, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'test', '55'),
(8, 12, NULL, NULL, 5.00, 5.00, 5.00, 5.00, 5.00, 5.00, 5.00, 5.00, 'TEST', '56'),
(9, 3, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(10, 36, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'trest', '44'),
(11, 39, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'test', '34'),
(12, 42, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'test', '556'),
(13, 45, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'test', '78'),
(14, 54, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'test', '45'),
(15, 63, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'test', '66'),
(16, 60, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(17, 69, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(18, 75, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'TER', '67'),
(19, 78, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'pneu', '78'),
(20, 84, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Tplus', '14'),
(21, 87, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Plus', '32'),
(22, 96, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Tolus', '45'),
(23, 99, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Mobile', '2026'),
(24, 114, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'TPLUS', '45'),
(25, 117, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'DF', '55'),
(26, 120, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'trs', '45'),
(27, 102, NULL, NULL, 25.00, 25.00, 25.00, 25.00, 25.00, 25.00, 25.00, 25.00, 'Tplus', 'Reff'),
(28, 123, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'TPSlus', '234');

-- --------------------------------------------------------

--
-- Table structure for table `controle_disque`
--

CREATE TABLE `controle_disque` (
  `id` bigint UNSIGNED NOT NULL,
  `intervention_id` bigint UNSIGNED NOT NULL,
  `kilometrage_avant` int DEFAULT NULL,
  `kilometrage_apres` int DEFAULT NULL,
  `distance_parcourue` int DEFAULT NULL,
  `horloge_valeur` decimal(10,2) DEFAULT NULL,
  `horloge_conforme` tinyint(1) DEFAULT NULL,
  `distance_valeur` decimal(10,2) DEFAULT NULL,
  `distance_conforme` tinyint(1) DEFAULT NULL,
  `tests_activite` json DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `controle_disque`
--

INSERT INTO `controle_disque` (`id`, `intervention_id`, `kilometrage_avant`, `kilometrage_apres`, `distance_parcourue`, `horloge_valeur`, `horloge_conforme`, `distance_valeur`, `distance_conforme`, `tests_activite`) VALUES
(1, 24, 500, 500, 45, 33.00, 1, 44.00, 1, '[{\"duree\": \"00:10\", \"vitesse\": 120, \"activite\": \"Conduite\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 140, \"activite\": \"Travail\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 180, \"activite\": \"Disponibilité\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 145, \"activite\": \"Repos\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 120, \"activite\": \"Conduite\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 120, \"activite\": \"Travail\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 140, \"activite\": \"Repos\", \"conforme\": true}]'),
(2, 21, 5, 5, 5, 5.00, 1, 5.00, 1, '[{\"duree\": \"00:10\", \"vitesse\": 5, \"activite\": \"Conduite\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 5, \"activite\": \"Travail\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 56, \"activite\": \"Disponibilité\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 55, \"activite\": \"Repos\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 45, \"activite\": \"Conduite\", \"conforme\": false}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Travail\", \"conforme\": false}, {\"duree\": \"00:10\", \"vitesse\": 29, \"activite\": \"Repos\", \"conforme\": true}]'),
(3, 18, 600, 600, 80, 700.00, 1, 77.00, 1, '[{\"duree\": \"00:10\", \"vitesse\": 56, \"activite\": \"Conduite\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 55, \"activite\": \"Travail\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 55, \"activite\": \"Disponibilité\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 54, \"activite\": \"Repos\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 5, \"activite\": \"Conduite\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 5, \"activite\": \"Travail\", \"conforme\": true}, {\"duree\": \"00:10\", \"vitesse\": 5, \"activite\": \"Repos\", \"conforme\": true}]'),
(4, 15, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[{\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Conduite\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Travail\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Disponibilité\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Repos\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Conduite\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Travail\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Repos\", \"conforme\": null}]'),
(5, 27, 67777, 6777, NULL, 23.00, 1, 23.00, 1, '[{\"ecart\": 22, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 22}, {\"ecart\": 2, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 2}, {\"ecart\": 2, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 2}]'),
(6, 33, 4000, 500, NULL, 56.00, 0, 566.00, 0, '[{\"ecart\": 45, \"vitesse\": 125, \"conforme\": false, \"valeur_mesuree\": 56}, {\"ecart\": 5, \"vitesse\": 140, \"conforme\": false, \"valeur_mesuree\": 56}, {\"ecart\": 6776, \"vitesse\": 180, \"conforme\": false, \"valeur_mesuree\": 676}]'),
(7, 30, 500, 554, 54, 55.00, 1, 55.00, 0, '[{\"ecart\": null, \"vitesse\": 125, \"conforme\": null, \"valeur_mesuree\": null}, {\"ecart\": null, \"vitesse\": 140, \"conforme\": null, \"valeur_mesuree\": null}, {\"ecart\": null, \"vitesse\": 180, \"conforme\": null, \"valeur_mesuree\": null}]'),
(8, 12, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[{\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Conduite\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Travail\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Disponibilité\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Repos\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Conduite\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Travail\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Repos\", \"conforme\": null}]'),
(9, 3, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[{\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Conduite\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Travail\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Disponibilité\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Repos\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Conduite\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Travail\", \"conforme\": null}, {\"duree\": \"00:10\", \"vitesse\": 0, \"activite\": \"Repos\", \"conforme\": null}]'),
(10, 36, 45, 45, NULL, 1.00, 1, 3.00, 1, '[{\"ecart\": 56, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 55}, {\"ecart\": 56, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 55}, {\"ecart\": 56, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 55}]'),
(11, 39, 34, 34, NULL, 34.00, 1, 354.00, 1, '[{\"ecart\": 45, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 45}, {\"ecart\": 45, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 45}, {\"ecart\": 45, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 45}]'),
(12, 42, 5000, 6000, 5000, 56.00, 1, 56.00, 1, '[{\"ecart\": 56, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 56}, {\"ecart\": 56, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 56}, {\"ecart\": 56, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 56}]'),
(13, 45, 5000, 6000, 7000, 56.00, 1, 56.00, 1, '[{\"ecart\": 56, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 56}, {\"ecart\": 55, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 556}, {\"ecart\": 66, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 66}]'),
(14, 54, 600, 600, 500, 67.00, 1, 67.00, 1, '[{\"ecart\": 66, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 56}, {\"ecart\": 56, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 56}, {\"ecart\": 565, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 56}]'),
(15, 63, 600, 700, 800, 7667.00, 1, 7667.00, 1, '[{\"ecart\": 66, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 6776}, {\"ecart\": 66, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 667}, {\"ecart\": 656, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 6775}]'),
(16, 60, NULL, NULL, NULL, NULL, 0, NULL, NULL, '[{\"ecart\": null, \"vitesse\": 125, \"conforme\": null, \"valeur_mesuree\": null}, {\"ecart\": null, \"vitesse\": 140, \"conforme\": null, \"valeur_mesuree\": null}, {\"ecart\": null, \"vitesse\": 180, \"conforme\": null, \"valeur_mesuree\": null}]'),
(17, 69, NULL, NULL, NULL, NULL, 0, NULL, NULL, '[{\"ecart\": null, \"vitesse\": 125, \"conforme\": null, \"valeur_mesuree\": null}, {\"ecart\": null, \"vitesse\": 140, \"conforme\": null, \"valeur_mesuree\": null}, {\"ecart\": null, \"vitesse\": 180, \"conforme\": null, \"valeur_mesuree\": null}]'),
(18, 75, 66, 66, 66, 6.00, 1, 5.00, 0, '[{\"ecart\": null, \"vitesse\": 125, \"conforme\": null, \"valeur_mesuree\": null}, {\"ecart\": null, \"vitesse\": 140, \"conforme\": null, \"valeur_mesuree\": null}, {\"ecart\": null, \"vitesse\": 180, \"conforme\": null, \"valeur_mesuree\": null}]'),
(19, 78, 788, 788, 788, 9.00, 1, 9.00, 1, '[{\"ecart\": 7, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 7}, {\"ecart\": 7, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 7}, {\"ecart\": 7, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 7}]'),
(20, 84, 5000, 600, 800, 45.00, 1, 34.00, 1, '[{\"ecart\": 23, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 23}, {\"ecart\": 33, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 33}, {\"ecart\": 33, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 33}]'),
(21, 87, 34, 33, 34, 34.00, 1, 23.00, 1, '[{\"ecart\": 34, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 34}, {\"ecart\": 34, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 34}, {\"ecart\": 33, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 22}]'),
(22, 96, 5000, 5000, 6000, 254.00, 1, 2548.00, 1, '[{\"ecart\": 548, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 25}, {\"ecart\": 8684, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 54584}, {\"ecart\": 584, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 254}]'),
(23, 99, 2026, 2026, 2026, 2026.00, 1, 2026.00, 1, '[{\"ecart\": 2026, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 2026}, {\"ecart\": 2026, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 2026}, {\"ecart\": 2026, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 2026}]'),
(24, 114, 555, 5555, 5555, 55.00, 1, 55.00, 1, '[{\"ecart\": 55, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 55}, {\"ecart\": 55, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 55}, {\"ecart\": 454, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 45}]'),
(25, 117, 5666, 5666, 5666, 56.00, 1, 667.00, 1, '[{\"ecart\": 556, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 556}, {\"ecart\": 5656, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 565}, {\"ecart\": 55, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 56}]'),
(26, 120, 5456, 5656, 5656, 5656.00, 1, 5665.00, 1, '[{\"ecart\": 556, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 56}, {\"ecart\": 6556, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 6565}, {\"ecart\": 6556, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 6565}]'),
(27, 102, 5000, 2000, 5808, 2588.00, 1, 28.00, 1, '[{\"cible\": \"125\", \"duree\": null, \"ecart\": 130, \"vitesse\": 125, \"activite\": \"Vitesse max — cible 125 km/h, point 125 km/h\", \"conforme\": true, \"test_type\": \"Vitesse max\", \"point_test\": \"125\", \"matrix_slot\": 0, \"vitesse_label\": \"125 km/h (cible), étape 1/6 @ point test 125 km/h\", \"valeur_mesuree\": 255}, {\"cible\": \"125\", \"duree\": null, \"ecart\": 433, \"vitesse\": 125, \"activite\": \"Conduite — cible 125 km/h, point 0 km/h\", \"conforme\": true, \"test_type\": \"Conduite\", \"point_test\": \"0\", \"matrix_slot\": 1, \"vitesse_label\": \"125 km/h (cible), étape 2/6 @ point test 0 km/h\", \"valeur_mesuree\": 558}, {\"cible\": \"125\", \"duree\": null, \"ecart\": 433, \"vitesse\": 125, \"activite\": \"Conduite — cible 125 km/h, point 40 km/h\", \"conforme\": true, \"test_type\": \"Conduite\", \"point_test\": \"40\", \"matrix_slot\": 2, \"vitesse_label\": \"125 km/h (cible), étape 3/6 @ point test 40 km/h\", \"valeur_mesuree\": 558}, {\"cible\": \"125\", \"duree\": null, \"ecart\": 430, \"vitesse\": 125, \"activite\": \"Conduite — cible 125 km/h, point 70 km/h\", \"conforme\": true, \"test_type\": \"Conduite\", \"point_test\": \"70\", \"matrix_slot\": 3, \"vitesse_label\": \"125 km/h (cible), étape 4/6 @ point test 70 km/h\", \"valeur_mesuree\": 555}, {\"cible\": \"125\", \"duree\": null, \"ecart\": 463, \"vitesse\": 125, \"activite\": \"Conduite — cible 125 km/h, point 100 km/h\", \"conforme\": true, \"test_type\": \"Conduite\", \"point_test\": \"100\", \"matrix_slot\": 4, \"vitesse_label\": \"125 km/h (cible), étape 5/6 @ point test 100 km/h\", \"valeur_mesuree\": 588}, {\"cible\": \"125\", \"duree\": null, \"ecart\": -67, \"vitesse\": 125, \"activite\": \"Arrêt — cible 125 km/h, point 0 km/h\", \"conforme\": true, \"test_type\": \"Arrêt\", \"point_test\": \"0\", \"matrix_slot\": 5, \"vitesse_label\": \"125 km/h (cible), étape 6/6 @ point test 0 km/h\", \"valeur_mesuree\": 58}]'),
(28, 123, 4000, 5678, 677, 20.00, 1, 456.00, 1, '[{\"ecart\": 25, \"vitesse\": 125, \"conforme\": true, \"valeur_mesuree\": 100}, {\"ecart\": 4567, \"vitesse\": 140, \"conforme\": true, \"valeur_mesuree\": 34567}, {\"ecart\": 45678, \"vitesse\": 180, \"conforme\": true, \"valeur_mesuree\": 4567}]');

-- --------------------------------------------------------

--
-- Table structure for table `demandes`
--

CREATE TABLE `demandes` (
  `id` bigint UNSIGNED NOT NULL,
  `numero_demande` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_demande_id` bigint UNSIGNED NOT NULL,
  `client_id` bigint UNSIGNED NOT NULL,
  `vehicule_id` bigint UNSIGNED NOT NULL,
  `chronotachygraphe_id` bigint UNSIGNED DEFAULT NULL,
  `chauffeur_nom` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chauffeur_cin` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chauffeur_tel` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` enum('brouillon','en_attente_affectation','en_cours','terminee_technicien','en_attente_validation_rts','validee','rejetee','annulee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'brouillon',
  `rejet_categorie` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `workflow_stage` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `current_phase` int NOT NULL DEFAULT '1',
  `numero_ordre_service` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numero_rapport_verification` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numero_certificat` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pdf_final_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_demande` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_acceptation_client` timestamp NULL DEFAULT NULL,
  `date_debut_traitement` timestamp NULL DEFAULT NULL,
  `date_fin_traitement` timestamp NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED NOT NULL,
  `assigned_to` bigint UNSIGNED DEFAULT NULL,
  `signalement_reaffectation_at` timestamp NULL DEFAULT NULL,
  `signalement_reaffectation_par` bigint UNSIGNED DEFAULT NULL,
  `signalement_reaffectation_motif` text COLLATE utf8mb4_unicode_ci,
  `wizard_metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `demandes`
--

INSERT INTO `demandes` (`id`, `numero_demande`, `type_demande_id`, `client_id`, `vehicule_id`, `chronotachygraphe_id`, `chauffeur_nom`, `chauffeur_cin`, `chauffeur_tel`, `statut`, `rejet_categorie`, `workflow_stage`, `current_phase`, `numero_ordre_service`, `numero_rapport_verification`, `numero_certificat`, `pdf_final_path`, `date_demande`, `date_acceptation_client`, `date_debut_traitement`, `date_fin_traitement`, `created_by`, `assigned_to`, `signalement_reaffectation_at`, `signalement_reaffectation_par`, `signalement_reaffectation_motif`, `wizard_metadata`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, '0001/2026', 2, 1, 1, NULL, NULL, NULL, NULL, 'rejetee', NULL, NULL, 1, '0001/2026', NULL, NULL, NULL, '2026-04-09 22:00:00', NULL, '2026-04-10 21:59:20', NULL, 1, NULL, NULL, NULL, NULL, '{\"client\": {\"cin\": \"EE3455\", \"nom\": \"Abdelmounaim Elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"MARRAKECH\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"DAF\", \"date_mec\": \"2023-04-12\", \"proprietaire\": \"Mounaim\", \"type_vehicule\": \"RAS\", \"numero_chassis\": \"1234\", \"immatriculation\": \"AB-12-A\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-10\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"TESTING VAI\", \"chronotachygraphe\": null, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"cach\", \"modalites_paiement\": \"cach\", \"file_attente_detail\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": true}}', '2026-04-10 21:59:20', '2026-04-19 18:34:05', NULL),
(2, '0002/2026', 2, 2, 2, 1, NULL, NULL, NULL, 'en_cours', NULL, NULL, 1, '0002/2026', NULL, NULL, NULL, '2026-04-10 22:00:00', NULL, '2026-04-11 00:34:04', NULL, 1, 4, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"elhaddad\", \"email\": \"RAS\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"DAF\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"Elhaddad\", \"type_vehicule\": \"RAS\", \"numero_chassis\": \"2011\", \"immatriculation\": \"ER-12\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 4}, \"date_demande\": \"2026-04-11\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"chronotachygraphe\": {\"type\": \"SD\", \"v_max\": 120, \"marque\": \"DF\", \"numero_serie\": \"345\", \"annee_fabrication\": 2010, \"numero_homologation\": \"23344\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"CACH\", \"modalites_paiement\": \"CACH\", \"file_attente_detail\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": true}}', '2026-04-11 00:34:04', '2026-04-11 00:34:04', NULL),
(3, '0003/2026', 2, 3, 3, 2, NULL, NULL, NULL, 'en_cours', NULL, NULL, 1, '0003/2026', NULL, NULL, NULL, '2026-04-10 22:00:00', NULL, '2026-04-11 01:01:46', NULL, 1, 4, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"elhaddad\", \"email\": \"RAS\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"da\", \"date_mec\": \"2020-02-11\", \"proprietaire\": \"dn\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"66767\", \"immatriculation\": \"dd-h-45\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 4}, \"date_demande\": \"2026-04-11\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"chronotachygraphe\": {\"type\": \"rt\", \"v_max\": 140, \"marque\": \"df\", \"numero_serie\": \"77\", \"annee_fabrication\": 2022, \"numero_homologation\": \"298\"}, \"etude_faisabilite\": {\"file_attente\": true, \"mode_paiement\": \"cach\", \"modalites_paiement\": null, \"file_attente_detail\": \"5\", \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": true}}', '2026-04-11 01:01:46', '2026-04-11 01:01:46', NULL),
(4, '0004/2026', 2, 1, 4, 3, NULL, NULL, NULL, 'rejetee', NULL, NULL, 1, '0004/2026', NULL, NULL, NULL, '2026-04-10 22:00:00', NULL, '2026-04-11 01:27:29', NULL, 1, NULL, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": null, \"email\": \"RAS\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"fg\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"gh\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"77\", \"immatriculation\": \"dr-fd\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-11\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"chronotachygraphe\": {\"type\": \"hgd\", \"v_max\": 180, \"marque\": \"jd\", \"numero_serie\": \"778\", \"annee_fabrication\": 2020, \"numero_homologation\": \"567892\"}, \"etude_faisabilite\": {\"file_attente\": true, \"mode_paiement\": \"cach\", \"modalites_paiement\": null, \"file_attente_nombre\": 3, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": true}}', '2026-04-11 01:27:29', '2026-04-19 18:27:20', NULL),
(5, '0005/2026', 2, 1, 5, 4, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0005/2026', NULL, NULL, NULL, '2026-04-10 22:00:00', NULL, '2026-04-11 02:38:24', '2026-04-16 08:08:33', 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-11\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"test toujour\", \"chronotachygraphe\": {\"type\": \"gh\", \"v_max\": 130, \"marque\": \"hjd\", \"numero_serie\": \"67\", \"annee_fabrication\": 2020, \"numero_homologation\": \"78902\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"check\", \"modalites_paiement\": null, \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": \"je veux pas\", \"validation_accord\": false, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": true}}', '2026-04-11 02:38:24', '2026-04-16 08:08:33', NULL),
(6, '0006/2026', 2, 1, 5, NULL, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0006/2026', NULL, NULL, NULL, '2026-04-10 22:00:00', NULL, '2026-04-11 03:02:47', '2026-04-15 20:41:14', 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-11\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"chronotachygraphe\": {\"type\": \"RAS\", \"v_max\": null, \"marque\": \"RAS\", \"numero_serie\": \"RAS\", \"annee_fabrication\": null, \"numero_homologation\": \"RAS\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"cheque bancaire\", \"modalites_paiement\": null, \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": true}}', '2026-04-11 03:02:47', '2026-04-15 20:41:14', NULL),
(7, '0007/2026', 2, 1, 5, NULL, 'El', NULL, NULL, 'en_cours', NULL, NULL, 1, '0007/2026', NULL, NULL, NULL, '2026-04-12 22:00:00', NULL, '2026-04-13 10:35:50', NULL, 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-13\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"vai\"], \"chronotachygraphe\": {\"type\": \"KG 8456\", \"v_max\": 140, \"marque\": \"VEEDER-ROOT\", \"numero_serie\": \"44\", \"annee_fabrication\": 2010, \"numero_homologation\": \"MA 1011\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": true}}', '2026-04-13 10:35:50', '2026-04-23 08:48:11', NULL),
(8, '0008/2026', 2, 4, 6, NULL, 'EE12', NULL, NULL, 'validee', NULL, NULL, 1, '0008/2026', NULL, 'CI-0001/2026', NULL, '2026-04-12 22:00:00', NULL, '2026-04-13 11:04:06', '2026-04-23 09:23:52', 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"abdo1\", \"email\": \"RAS\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-13\", \"proprietaire\": \"abdo\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"1222\", \"immatriculation\": \"a-12\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-13\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"vai\"], \"chronotachygraphe\": {\"type\": \"1318-02\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"2013\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1014\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": true}}', '2026-04-13 11:04:06', '2026-04-23 09:23:52', NULL),
(9, '0009/2026', 1, 4, 6, 6, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0009/2026', NULL, NULL, NULL, '2026-04-12 22:00:00', NULL, '2026-04-13 12:09:26', '2026-04-16 12:40:37', 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"abdo1\", \"email\": \"test@gmail.com\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-13\", \"proprietaire\": \"abdo\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"1222\", \"immatriculation\": \"a-12\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-13\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"SE 2306 xxx\", \"v_max\": 180, \"marque\": \"SARA ELECTRONIQUE\", \"numero_serie\": \"2020\", \"annee_fabrication\": 2010, \"numero_homologation\": \"MA 2.83.15\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Chèque\", \"modalites_paiement\": \"120 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-13 12:09:26', '2026-04-16 12:40:37', NULL),
(10, '0010/2026', 1, 4, 6, 7, NULL, NULL, NULL, 'rejetee', NULL, NULL, 1, '0010/2026', NULL, NULL, NULL, '2026-04-15 22:00:00', NULL, '2026-04-16 19:00:21', NULL, 2, NULL, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"abdo1\", \"email\": \"test@gmail.com\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-13\", \"proprietaire\": \"abdo\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"1222\", \"immatriculation\": \"a-12\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-16\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"SE 2306 xxx\", \"v_max\": 125, \"marque\": \"SARA ELECTRONIQUE\", \"numero_serie\": \"20220\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 2.83.15\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-16 19:00:21', '2026-04-19 18:23:13', NULL),
(11, '0011/2026', 1, 4, 6, 8, NULL, NULL, NULL, 'rejetee', NULL, NULL, 1, '0011/2026', NULL, NULL, NULL, '2026-04-16 19:13:18', NULL, '2026-04-16 19:13:18', NULL, 2, NULL, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"abdo1\", \"email\": \"test@gmail.com\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-13\", \"proprietaire\": \"abdo\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"1222\", \"immatriculation\": \"a-12\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-16\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"1318-26.70 42\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"45\", \"annee_fabrication\": 2010, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": \"je veux tros cher\", \"validation_accord\": false, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-16 19:13:18', '2026-04-19 18:19:39', NULL),
(13, '0012/2026', 3, 4, 6, NULL, NULL, NULL, NULL, 'rejetee', NULL, NULL, 1, '0012/2026', NULL, NULL, NULL, '2026-04-19 17:53:21', NULL, NULL, NULL, 2, NULL, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"abdo1\", \"email\": \"test@gmail.com\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-13\", \"proprietaire\": \"abdo\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"1222\", \"immatriculation\": \"a-12\"}, \"prestation\": \"VP\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-19\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"vp\"], \"chronotachygraphe\": {\"type\": \"RAS\", \"v_max\": null, \"marque\": \"RAS\", \"numero_serie\": \"RAS\", \"annee_fabrication\": null, \"numero_homologation\": \"RAS\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": \"je veux pas\", \"validation_accord\": false, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VP\", \"transmission_rapport\": true}}', '2026-04-19 17:53:21', '2026-04-19 17:53:21', NULL),
(14, '0013/2026', 1, 4, 6, 9, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0013/2026', NULL, NULL, NULL, '2026-04-19 18:50:34', NULL, '2026-04-19 18:50:34', '2026-04-19 18:58:18', 2, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"abdo1\", \"email\": \"test@gmail.com\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-13\", \"proprietaire\": \"abdo\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"1222\", \"immatriculation\": \"a-12\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-19\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"SE 2306 xxx\", \"v_max\": 140, \"marque\": \"SARA ELECTRONIQUE\", \"numero_serie\": \"12\", \"annee_fabrication\": 2010, \"numero_homologation\": \"MA 2.83.15\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-19 18:50:34', '2026-04-19 18:58:18', NULL),
(15, '0014/2026', 1, 4, 6, 10, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0014/2026', NULL, NULL, NULL, '2026-04-19 19:34:25', NULL, '2026-04-19 19:34:25', '2026-04-19 19:41:44', 2, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"abdo1\", \"email\": \"test@gmail.com\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-13\", \"proprietaire\": \"abdo\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"1222\", \"immatriculation\": \"a-12\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-19\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"MTCO 1390\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"20211\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1018\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-19 19:34:25', '2026-04-19 19:41:44', NULL),
(16, '0015/2026', 1, 1, 5, 11, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0015/2026', NULL, 'CERT-2026-0004', NULL, '2026-04-19 19:50:53', NULL, '2026-04-19 19:50:53', '2026-04-19 20:00:54', 2, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-19\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"SE 2306 xxx\", \"v_max\": 125, \"marque\": \"SARA ELECTRONIQUE\", \"numero_serie\": \"3930\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 2.83.15\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-19 19:50:53', '2026-04-25 13:42:14', NULL),
(17, '0016/2026', 1, 1, 5, 12, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0016/2026', NULL, 'CERT-2026-0003', NULL, '2026-04-19 20:06:00', NULL, '2026-04-19 20:06:00', '2026-04-19 20:08:54', 2, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-19\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"SE 2306 xxx\", \"v_max\": 125, \"marque\": \"SARA ELECTRONIQUE\", \"numero_serie\": \"202222\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 2.83.15\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-19 20:06:00', '2026-04-25 13:41:04', NULL),
(18, '0017/2026', 2, 4, 6, NULL, NULL, NULL, NULL, 'en_cours', NULL, NULL, 1, '0017/2026', NULL, NULL, NULL, '2026-04-20 11:47:52', NULL, '2026-04-20 11:47:52', NULL, 1, 3, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"abdo1\", \"email\": \"test@gmail.com\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-13\", \"proprietaire\": \"abdo\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"1222\", \"immatriculation\": \"a-12\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-20\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"vai\"], \"chronotachygraphe\": {\"type\": \"RAS\", \"v_max\": null, \"marque\": \"RAS\", \"numero_serie\": \"RAS\", \"annee_fabrication\": null, \"numero_homologation\": \"RAS\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": true}}', '2026-04-20 11:47:52', '2026-04-20 11:47:52', NULL),
(19, '0018/2026', 2, 4, 6, NULL, NULL, NULL, NULL, 'en_cours', NULL, NULL, 1, '0018/2026', NULL, NULL, NULL, '2026-04-20 11:56:25', NULL, '2026-04-20 11:56:25', NULL, 1, 3, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"abdo1\", \"email\": \"test@gmail.com\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-13\", \"proprietaire\": \"abdo\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"1222\", \"immatriculation\": \"a-12\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-20\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"vai\"], \"chronotachygraphe\": {\"type\": \"RAS\", \"v_max\": null, \"marque\": \"RAS\", \"numero_serie\": \"RAS\", \"annee_fabrication\": null, \"numero_homologation\": \"RAS\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": false}}', '2026-04-20 11:56:25', '2026-04-20 11:56:25', NULL),
(20, '0019/2026', 1, 4, 6, 13, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0019/2026', NULL, 'CERT-2026-0002', NULL, '2026-04-20 18:04:56', NULL, '2026-04-20 18:04:56', '2026-04-20 18:44:38', 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"abdo1\", \"email\": \"test@gmail.com\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-13\", \"proprietaire\": \"abdo\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"1222\", \"immatriculation\": \"a-12\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-20\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"SE 2306 xxx\", \"v_max\": 125, \"marque\": \"SARA ELECTRONIQUE\", \"numero_serie\": \"576\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 2.83.15\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-20 18:04:56', '2026-04-25 13:36:15', NULL),
(21, '0020/2026', 3, 4, 6, 13, NULL, NULL, NULL, 'en_cours', NULL, NULL, 1, '0020/2026', NULL, NULL, NULL, '2026-04-20 18:05:39', NULL, '2026-04-20 18:05:39', NULL, 1, 3, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"abdo1\", \"email\": \"test@gmail.com\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-13\", \"proprietaire\": \"abdo\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"1222\", \"immatriculation\": \"a-12\"}, \"prestation\": \"VP\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-20\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"vp\"], \"chronotachygraphe\": {\"type\": \"RAS\", \"v_max\": 125, \"marque\": \"SARA ELECTRONIQUE\", \"numero_serie\": \"576\", \"annee_fabrication\": 2020, \"numero_homologation\": \"RAS\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Chèque\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VP\", \"transmission_rapport\": true}}', '2026-04-20 18:05:39', '2026-04-20 18:05:39', NULL),
(22, '0021/2026', 1, 1, 5, 14, NULL, NULL, NULL, 'rejetee', NULL, NULL, 1, '0021/2026', NULL, NULL, NULL, '2026-04-20 19:03:36', NULL, '2026-04-20 19:03:36', NULL, 1, NULL, NULL, NULL, NULL, '{\"date_demande\": \"2026-04-20\", \"commentaire_validation\": \"testing fe commentaire malgré validation\"}', '2026-04-20 19:03:36', '2026-04-21 19:25:25', NULL),
(23, '0022/2026', 1, 5, 7, 15, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0022/2026', NULL, 'CERT-2026-0001', NULL, '2026-04-21 17:53:11', NULL, '2026-04-21 17:53:11', '2026-04-21 18:02:21', 1, 8, NULL, NULL, NULL, '{\"date_demande\": \"2026-04-21\", \"commentaire_validation\": null}', '2026-04-21 17:53:11', '2026-04-25 13:33:22', NULL),
(24, '0023/2026', 1, 6, 8, 16, NULL, NULL, NULL, 'rejetee', 'non_conforme', NULL, 1, '0023/2026', NULL, NULL, NULL, '2026-04-21 18:12:53', NULL, '2026-04-21 18:12:53', NULL, 1, NULL, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"test\", \"email\": \"RAS\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-14\", \"proprietaire\": \"test\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"9908\", \"immatriculation\": \"test\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-21\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"6789\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-21 18:12:53', '2026-04-21 21:12:11', NULL),
(25, '0024/2026', 1, 7, 9, 17, NULL, NULL, NULL, 'rejetee', 'non_conforme', NULL, 1, '0024/2026', NULL, NULL, NULL, '2026-04-21 18:24:41', NULL, '2026-04-21 18:24:41', NULL, 1, NULL, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"youness\", \"email\": \"RAS\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-21\", \"proprietaire\": \"youness\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"324\", \"immatriculation\": \"you-12\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-21\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"MTCO 1324\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"34\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1009\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-21 18:24:41', '2026-04-21 20:41:44', NULL),
(26, '0025/2026', 1, 1, 5, 14, NULL, NULL, NULL, 'en_attente_affectation', NULL, NULL, 1, '0025/2026', NULL, NULL, NULL, '2026-04-21 21:22:23', NULL, '2026-04-21 21:22:23', NULL, 1, NULL, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-21\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Chèque\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-21 21:22:23', '2026-04-23 08:40:50', NULL),
(27, '0026/2026', 1, 1, 5, 14, NULL, NULL, NULL, 'en_attente_affectation', NULL, NULL, 1, '0026/2026', NULL, NULL, NULL, '2026-04-21 21:34:02', NULL, '2026-04-21 21:34:02', NULL, 1, NULL, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-21\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-21 21:34:02', '2026-04-23 08:39:39', NULL),
(28, '0027/2026', 1, 8, 10, 18, NULL, NULL, NULL, 'en_attente_validation_rts', NULL, NULL, 1, '0027/2026', NULL, NULL, NULL, '2026-04-22 22:49:32', NULL, '2026-04-22 22:49:32', NULL, 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"elhaddad abdelmounaim\", \"email\": \"elhaddadtech@gmail.com\", \"adresse\": \"marrakech\", \"telephone\": \"0775504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-23\", \"proprietaire\": \"saad\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"22134\", \"immatriculation\": \"sa-2\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-23\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"1318-26.70 42\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"34455555\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1018\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Chèque\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-22 22:49:32', '2026-04-23 09:44:30', NULL),
(29, '0028/2026', 3, 1, 5, 14, NULL, NULL, NULL, 'en_cours', NULL, NULL, 1, '0028/2026', NULL, NULL, NULL, '2026-04-23 18:47:41', NULL, '2026-04-23 18:47:41', NULL, 1, 3, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"VP\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-23\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"vp\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VP\", \"transmission_rapport\": true}}', '2026-04-23 18:47:41', '2026-04-23 18:47:41', NULL),
(30, '0029/2026', 3, 1, 5, 14, NULL, NULL, NULL, 'en_cours', NULL, NULL, 1, '0029/2026', NULL, NULL, NULL, '2026-04-23 19:26:12', NULL, '2026-04-23 19:26:12', NULL, 1, 9, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"VP\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 9}, \"date_demande\": \"2026-04-23\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"vp\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VP\", \"transmission_rapport\": true}}', '2026-04-23 19:26:12', '2026-04-23 19:26:12', NULL),
(31, '0030/2026', 1, 1, 5, 14, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0030/2026', NULL, 'CIP-0001/2026', NULL, '2026-04-24 12:02:17', NULL, '2026-04-24 12:02:17', '2026-04-24 12:19:14', 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-24\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-24 12:02:17', '2026-04-24 12:19:14', NULL),
(32, '0031/2026', 1, 1, 5, 14, NULL, NULL, NULL, 'terminee_technicien', NULL, NULL, 1, '0031/2026', NULL, NULL, NULL, '2026-04-24 17:31:13', NULL, '2026-04-24 17:31:13', NULL, 1, 5, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-24\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-24 17:31:13', '2026-04-25 18:46:57', NULL),
(33, '0032/2026', 2, 1, 5, 14, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0032/2026', NULL, 'CERT-2026-0006', NULL, '2026-04-24 19:26:24', NULL, '2026-04-24 19:26:24', '2026-04-25 21:24:59', 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-24\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"vai\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": true}}', '2026-04-24 19:26:24', '2026-04-27 10:01:25', NULL),
(34, '0033/2026', 1, 1, 5, 14, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0033/2026', NULL, NULL, NULL, '2026-04-25 15:42:37', NULL, '2026-04-25 15:42:37', '2026-04-25 21:22:07', 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-25\", \"ordre_service\": null, \"conflit_interet\": true, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-25 15:42:37', '2026-04-25 21:22:07', NULL),
(35, '0034/2026', 1, 1, 5, 14, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0034/2026', NULL, NULL, NULL, '2026-04-25 18:51:40', NULL, '2026-04-25 18:51:40', '2026-04-25 19:14:11', 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-25\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-25 18:51:40', '2026-04-25 19:14:11', NULL),
(36, '0035/2026', 1, 1, 5, 14, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0035/2026', NULL, NULL, NULL, '2026-04-25 19:02:52', NULL, '2026-04-25 19:02:52', '2026-04-25 19:22:07', 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-25\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-25 19:02:52', '2026-04-25 19:22:07', NULL),
(37, '0036/2026', 1, 9, 11, 19, NULL, NULL, NULL, 'validee', NULL, NULL, 1, '0036/2026', NULL, 'CERT-2026-0005', NULL, '2026-04-26 11:25:34', NULL, '2026-04-26 11:25:35', '2026-04-26 12:02:54', 1, 8, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"aziz\", \"email\": \"RAS\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-26\", \"proprietaire\": \"aziz\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"12312\", \"immatriculation\": \"as-12\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-26\", \"ordre_service\": null, \"conflit_interet\": true, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"1324\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"2343\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1009\"}, \"etude_faisabilite\": {\"file_attente\": true, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"Comptant\", \"file_attente_nombre\": 3, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": \"Teste de craetio demande installation\", \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-26 11:25:34', '2026-04-26 12:04:57', NULL);
INSERT INTO `demandes` (`id`, `numero_demande`, `type_demande_id`, `client_id`, `vehicule_id`, `chronotachygraphe_id`, `chauffeur_nom`, `chauffeur_cin`, `chauffeur_tel`, `statut`, `rejet_categorie`, `workflow_stage`, `current_phase`, `numero_ordre_service`, `numero_rapport_verification`, `numero_certificat`, `pdf_final_path`, `date_demande`, `date_acceptation_client`, `date_debut_traitement`, `date_fin_traitement`, `created_by`, `assigned_to`, `signalement_reaffectation_at`, `signalement_reaffectation_par`, `signalement_reaffectation_motif`, `wizard_metadata`, `created_at`, `updated_at`, `deleted_at`) VALUES
(38, '0037/2026', 1, 1, 5, 14, NULL, NULL, NULL, 'en_cours', NULL, NULL, 1, '0037/2026', NULL, NULL, NULL, '2026-04-27 10:53:20', NULL, '2026-04-27 10:53:20', NULL, 1, 5, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-27\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-27 10:53:20', '2026-04-27 10:53:20', NULL),
(39, '0038/2026', 1, 10, 12, 20, NULL, NULL, NULL, 'en_cours', NULL, NULL, 1, '0038/2026', NULL, NULL, NULL, '2026-04-27 17:57:25', NULL, '2026-04-27 17:57:25', NULL, 1, 5, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"test1\", \"email\": \"RAS\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-09\", \"proprietaire\": \"dfs\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"323\", \"immatriculation\": \"jdjé\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-27\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"1318-26.70 42\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"334\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1018\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"120 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-27 17:57:25', '2026-04-27 17:57:25', NULL),
(40, '0039/2026', 1, 11, 13, 21, NULL, NULL, NULL, 'en_cours', NULL, NULL, 1, '0039/2026', NULL, NULL, NULL, '2026-04-27 18:12:57', NULL, '2026-04-27 18:12:57', NULL, 1, 5, NULL, NULL, NULL, '{\"client\": {\"cin\": \"RAS\", \"nom\": \"test2\", \"email\": \"RAS\", \"adresse\": \"RAS\", \"telephone\": \"RAS\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"daf\", \"date_mec\": \"2026-04-08\", \"proprietaire\": \"test2\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"232222\", \"immatriculation\": \"gh-fh\"}, \"prestation\": \"Installation\", \"affectation\": {\"role\": \"installateur\", \"user_id\": 5}, \"date_demande\": \"2026-04-27\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"installation\"], \"chronotachygraphe\": {\"type\": \"1318-02\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"3242\'\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1009\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"distance_parcourue\": 5000, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"Inst\", \"transmission_rapport\": true}}', '2026-04-27 18:12:57', '2026-04-27 21:21:59', NULL),
(41, '0040/2026', 2, 1, 5, 14, NULL, NULL, NULL, 'en_cours', NULL, NULL, 1, '0040/2026', NULL, NULL, NULL, '2026-04-27 18:43:16', NULL, '2026-04-27 18:43:16', NULL, 1, 3, NULL, NULL, NULL, '{\"client\": {\"cin\": \"ee3455\", \"nom\": \"abdelmounaim elhaddad\", \"email\": \"a.elhaddad@uca.ac.ma\", \"adresse\": \"marrakech\", \"telephone\": \"0675504195\", \"personne_contact\": \"RAS\"}, \"vehicule\": {\"marque\": \"ter\", \"date_mec\": \"2026-04-11\", \"proprietaire\": \"ana\", \"type_vehicule\": \"ras\", \"numero_chassis\": \"556\", \"immatriculation\": \"am-34\"}, \"prestation\": \"VAI\", \"affectation\": {\"role\": \"verificateur\", \"user_id\": 3}, \"date_demande\": \"2026-04-27\", \"ordre_service\": null, \"conflit_interet\": false, \"exigences_client\": \"RAS\", \"prestation_codes\": [\"vai\"], \"chronotachygraphe\": {\"type\": \"131825\", \"v_max\": 125, \"marque\": \"KIENZLE\", \"numero_serie\": \"7800\", \"annee_fabrication\": 2020, \"numero_homologation\": \"MA 1004\"}, \"etude_faisabilite\": {\"file_attente\": false, \"mode_paiement\": \"Espèce\", \"modalites_paiement\": \"60 jours\", \"file_attente_nombre\": null, \"ressources_disponibles\": true}, \"refus_commentaire\": null, \"validation_accord\": true, \"commentaire_validation\": null, \"conditions_contractuelles\": {\"procedure_appliquee\": \"VAI\", \"transmission_rapport\": true}}', '2026-04-27 18:43:16', '2026-04-27 18:43:16', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `demande_numero_sequences`
--

CREATE TABLE `demande_numero_sequences` (
  `annee` smallint UNSIGNED NOT NULL,
  `last_num` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `demande_numero_sequences`
--

INSERT INTO `demande_numero_sequences` (`annee`, `last_num`, `created_at`, `updated_at`) VALUES
(2026, 40, '2026-04-10 21:59:20', '2026-04-27 18:43:16');

-- --------------------------------------------------------

--
-- Table structure for table `demande_types`
--

CREATE TABLE `demande_types` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `libelle` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `workflow_definition` json DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `demande_types`
--

INSERT INTO `demande_types` (`id`, `code`, `libelle`, `description`, `workflow_definition`, `actif`, `created_at`, `updated_at`) VALUES
(1, 'installation', 'Installation', NULL, NULL, 1, '2026-04-10 18:35:17', '2026-04-10 18:35:17'),
(2, 'vai', 'Vérification après installation', NULL, NULL, 1, '2026-04-10 18:35:17', '2026-04-10 18:35:17'),
(3, 'vp', 'Vérification périodique', NULL, NULL, 1, '2026-04-10 18:35:17', '2026-04-10 18:35:17');

-- --------------------------------------------------------

--
-- Table structure for table `essais_metrologiques`
--

CREATE TABLE `essais_metrologiques` (
  `id` bigint UNSIGNED NOT NULL,
  `intervention_id` bigint UNSIGNED NOT NULL,
  `l_moyen_mm` decimal(10,2) DEFAULT NULL,
  `l_ins_mm` decimal(10,2) DEFAULT NULL,
  `l_cor_mm` decimal(10,2) DEFAULT NULL,
  `w1` decimal(10,2) DEFAULT NULL,
  `w2` decimal(10,2) DEFAULT NULL,
  `w3` decimal(10,2) DEFAULT NULL,
  `w_moyen` decimal(10,2) DEFAULT NULL,
  `w_ins` decimal(10,2) DEFAULT NULL,
  `w_cor` decimal(10,2) DEFAULT NULL,
  `k_ins` decimal(10,2) DEFAULT NULL,
  `k_cor` decimal(10,2) DEFAULT NULL,
  `compatible_etalonnage` tinyint(1) DEFAULT NULL,
  `refus_incompatibilite` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `essais_metrologiques`
--

INSERT INTO `essais_metrologiques` (`id`, `intervention_id`, `l_moyen_mm`, `l_ins_mm`, `l_cor_mm`, `w1`, `w2`, `w3`, `w_moyen`, `w_ins`, `w_cor`, `k_ins`, `k_cor`, `compatible_etalonnage`, `refus_incompatibilite`) VALUES
(1, 24, 7.00, NULL, NULL, 6.00, 6.00, 7.00, 7.00, NULL, NULL, 6.00, 6.00, 1, NULL),
(2, 21, 5.00, NULL, NULL, 5.00, 5.00, 5.00, 5.00, NULL, NULL, 5.00, 5.00, 1, NULL),
(3, 18, 6.00, NULL, NULL, 6.00, 6.00, 6.00, 6.00, NULL, NULL, 6.00, 6.00, 1, '35000'),
(4, 15, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(5, 27, 2.00, NULL, NULL, 2.00, 2.00, 2.00, 2.00, NULL, NULL, 2.00, 2.00, NULL, NULL),
(6, 33, 55.00, NULL, NULL, 55.00, 55.00, 55.00, 55.00, NULL, NULL, 55.00, 55.00, NULL, NULL),
(7, 30, 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(8, 12, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(9, 3, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(10, 36, 6.50, NULL, NULL, 9.00, 10.00, 11.00, 12.00, NULL, NULL, 13.00, 13.00, NULL, NULL),
(11, 39, 55.50, 55.00, 56.00, 58.00, 59.00, 60.00, 70.00, NULL, NULL, 80.00, 80.00, NULL, NULL),
(12, 42, 66.50, 66.00, 67.00, 69.00, 70.00, 80.00, 90.00, NULL, NULL, 99.00, 99.00, NULL, NULL),
(13, 45, 6.00, 6.00, 6.00, 6.00, 6.00, 6.00, 6.00, NULL, NULL, 6.00, 6.00, NULL, NULL),
(14, 54, 66.00, 66.00, 66.00, 66.00, 66.00, 66.00, 66.00, NULL, NULL, 66.00, 66.00, NULL, NULL),
(15, 63, 7.00, 7.00, 7.00, 7.00, 7.00, 7.00, 7.00, NULL, NULL, 7.00, 7.00, NULL, NULL),
(16, 60, 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(17, 69, 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(18, 75, 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(19, 78, 7.00, 7.00, 7.00, 7.00, 7.00, 7.00, 7.00, NULL, NULL, 7.00, 7.00, NULL, NULL),
(20, 84, 33.00, 33.00, 33.00, 3.00, 33.00, 33.00, 33.00, NULL, NULL, 33.00, 33.00, NULL, NULL),
(21, 87, 38.50, 43.00, 34.00, 32.00, 34.00, 23.00, 23.00, NULL, NULL, 23.00, 23.00, NULL, NULL),
(22, 96, 6.50, 5.00, 8.00, 2.00, 9.00, 5.00, 5.00, NULL, NULL, 8.00, 8.00, NULL, NULL),
(23, 99, 2026.00, 2026.00, 2026.00, 2026.00, 2026.00, 2026.00, 2026.00, NULL, NULL, 2026.00, 2026.00, NULL, NULL),
(24, 114, 55.00, 55.00, 55.00, 55.00, 55.00, 55.00, 55.00, NULL, NULL, 55.00, 55.00, NULL, NULL),
(25, 117, 306.00, 56.00, 556.00, 55.00, 55.00, 55.00, 55.00, NULL, NULL, 55.00, 55.00, NULL, NULL),
(26, 120, 66.00, 66.00, 66.00, 66.00, 66.00, 66.00, 66.00, NULL, NULL, 66.00, 66.00, NULL, NULL),
(27, 102, 25.00, 25.00, 25.00, 25.00, 25.00, 25.00, 28.00, NULL, NULL, 58.00, 58.00, 1, NULL),
(28, 123, 250.00, 45.00, 455.00, 454.00, 45.00, 545.00, 55.00, NULL, NULL, 55.00, 55.00, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `historique_demandes`
--

CREATE TABLE `historique_demandes` (
  `id` bigint UNSIGNED NOT NULL,
  `demande_id` bigint UNSIGNED NOT NULL,
  `ancien_statut` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nouveau_statut` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `utilisateur_id` bigint UNSIGNED DEFAULT NULL,
  `commentaire` text COLLATE utf8mb4_unicode_ci,
  `date_changement` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `historique_demandes`
--

INSERT INTO `historique_demandes` (`id`, `demande_id`, `ancien_statut`, `nouveau_statut`, `utilisateur_id`, `commentaire`, `date_changement`) VALUES
(1, 1, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-10 21:59:20'),
(2, 1, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-10 21:59:20'),
(3, 2, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-11 00:34:04'),
(4, 2, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-11 00:34:04'),
(5, 3, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-11 01:01:46'),
(6, 3, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-11 01:01:46'),
(7, 4, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-11 01:27:29'),
(8, 4, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-11 01:27:29'),
(9, 5, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-11 02:38:24'),
(10, 5, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-11 02:38:24'),
(11, 6, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-11 03:02:47'),
(12, 6, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-11 03:02:47'),
(13, 7, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-13 10:35:50'),
(14, 7, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-13 10:35:50'),
(15, 8, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-13 11:04:06'),
(16, 8, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-13 11:04:06'),
(17, 9, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-13 12:09:26'),
(18, 9, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-13 12:09:26'),
(19, 8, 'en_cours', 'terminee_technicien', 3, 'Intervention terminée (phase 3)', '2026-04-15 10:36:32'),
(20, 8, 'terminee_technicien', 'terminee_technicien', 2, 'Affectation technicien', '2026-04-15 11:34:06'),
(21, 8, 'terminee_technicien', 'en_attente_validation_rts', 2, 'Soumission au RTS', '2026-04-15 11:34:08'),
(22, 7, 'en_cours', 'terminee_technicien', 3, 'Intervention terminée (phase 3)', '2026-04-15 20:10:47'),
(23, 7, 'terminee_technicien', 'terminee_technicien', 2, 'Affectation technicien', '2026-04-15 20:11:17'),
(24, 7, 'terminee_technicien', 'en_attente_validation_rts', 2, 'Soumission au RTS', '2026-04-15 20:11:18'),
(25, 6, 'en_cours', 'terminee_technicien', 3, 'Intervention terminée (phase 3)', '2026-04-15 20:39:07'),
(26, 6, 'terminee_technicien', 'terminee_technicien', 2, 'Affectation technicien', '2026-04-15 20:40:00'),
(27, 6, 'terminee_technicien', 'en_attente_validation_rts', 2, 'Soumission au RTS', '2026-04-15 20:40:03'),
(28, 6, 'en_attente_validation_rts', 'validee', 8, 'Validation RTS — toutes les étapes du contrôle sont conformes', '2026-04-15 20:41:14'),
(29, 5, 'en_cours', 'terminee_technicien', 3, 'Intervention terminée (phase 3)', '2026-04-16 08:02:54'),
(30, 5, 'terminee_technicien', 'terminee_technicien', 2, 'Affectation technicien', '2026-04-16 08:04:56'),
(31, 5, 'terminee_technicien', 'en_attente_validation_rts', 2, 'Soumission au RTS', '2026-04-16 08:04:57'),
(32, 5, 'en_attente_validation_rts', 'validee', 8, 'Validation RTS — toutes les étapes du contrôle sont conformes', '2026-04-16 08:08:33'),
(33, 9, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-16 12:38:41'),
(34, 9, 'terminee_technicien', 'terminee_technicien', 2, 'Affectation technicien', '2026-04-16 12:39:06'),
(35, 9, 'terminee_technicien', 'en_attente_validation_rts', 2, 'Soumission au RTS', '2026-04-16 12:39:07'),
(36, 9, 'en_attente_validation_rts', 'validee', 8, 'Validation RTS — toutes les étapes du contrôle sont conformes', '2026-04-16 12:40:37'),
(37, 10, NULL, 'brouillon', 2, 'Création de la demande', '2026-04-16 19:00:21'),
(38, 10, 'brouillon', 'en_cours', 2, 'Affectation technicien', '2026-04-16 19:00:21'),
(39, 11, NULL, 'brouillon', 2, 'Création de la demande', '2026-04-16 19:13:18'),
(40, 11, 'brouillon', 'en_cours', 2, 'Affectation technicien', '2026-04-16 19:13:18'),
(42, 13, NULL, 'rejetee', 2, 'Demande rejetée : refus client à la création', '2026-04-19 17:53:21'),
(43, 11, 'en_cours', 'rejetee', 5, 'Rejet pour non-conformité (terrain, intervention 33)', '2026-04-19 18:19:39'),
(44, 10, 'en_cours', 'rejetee', 5, 'Rejet pour non-conformité (terrain, intervention 30)', '2026-04-19 18:23:13'),
(45, 4, 'en_cours', 'rejetee', 3, 'Rejet pour non-conformité (terrain, intervention 12)', '2026-04-19 18:27:20'),
(46, 1, 'en_cours', 'rejetee', 3, 'Rejet pour non-conformité (terrain, intervention 3)', '2026-04-19 18:34:05'),
(47, 14, NULL, 'brouillon', 2, 'Création de la demande', '2026-04-19 18:50:34'),
(48, 14, 'brouillon', 'en_cours', 2, 'Affectation technicien', '2026-04-19 18:50:34'),
(49, 14, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-19 18:55:37'),
(50, 14, 'terminee_technicien', 'terminee_technicien', 2, 'Affectation technicien', '2026-04-19 18:56:53'),
(51, 14, 'terminee_technicien', 'en_attente_validation_rts', 2, 'Soumission au RTC', '2026-04-19 18:56:54'),
(52, 14, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-19 18:58:18'),
(53, 15, NULL, 'brouillon', 2, 'Création de la demande', '2026-04-19 19:34:25'),
(54, 15, 'brouillon', 'en_cours', 2, 'Affectation technicien', '2026-04-19 19:34:25'),
(55, 15, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-19 19:39:34'),
(56, 15, 'terminee_technicien', 'terminee_technicien', 2, 'Affectation technicien', '2026-04-19 19:40:01'),
(57, 15, 'terminee_technicien', 'en_attente_validation_rts', 2, 'Soumission au RTC', '2026-04-19 19:40:03'),
(58, 15, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-19 19:41:44'),
(59, 16, NULL, 'brouillon', 2, 'Création de la demande', '2026-04-19 19:50:53'),
(60, 16, 'brouillon', 'en_cours', 2, 'Affectation technicien', '2026-04-19 19:50:53'),
(61, 16, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-19 19:57:08'),
(62, 16, 'terminee_technicien', 'terminee_technicien', 2, 'Affectation technicien', '2026-04-19 19:58:04'),
(63, 16, 'terminee_technicien', 'en_attente_validation_rts', 2, 'Soumission au RTC', '2026-04-19 19:58:05'),
(64, 16, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-19 20:00:54'),
(65, 17, NULL, 'brouillon', 2, 'Création de la demande', '2026-04-19 20:06:00'),
(66, 17, 'brouillon', 'en_cours', 2, 'Affectation technicien', '2026-04-19 20:06:00'),
(67, 17, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-19 20:07:25'),
(68, 17, 'terminee_technicien', 'terminee_technicien', 2, 'Affectation technicien', '2026-04-19 20:07:43'),
(69, 17, 'terminee_technicien', 'en_attente_validation_rts', 2, 'Soumission au RTC', '2026-04-19 20:07:44'),
(70, 17, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-19 20:08:54'),
(71, 18, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-20 11:47:52'),
(72, 18, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-20 11:47:52'),
(73, 19, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-20 11:56:25'),
(74, 19, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-20 11:56:25'),
(75, 20, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-20 18:04:56'),
(76, 20, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-20 18:04:56'),
(77, 21, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-20 18:05:39'),
(78, 21, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-20 18:05:39'),
(79, 20, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-20 18:34:24'),
(80, 20, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-20 18:36:21'),
(81, 20, 'terminee_technicien', 'en_attente_validation_rts', 1, 'Soumission au RTC', '2026-04-20 18:36:23'),
(82, 20, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-20 18:44:38'),
(83, 22, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-20 19:03:36'),
(84, 22, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-20 19:03:36'),
(85, 23, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-21 17:53:11'),
(86, 23, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-21 17:53:11'),
(87, 23, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-21 18:00:11'),
(88, 23, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-21 18:00:48'),
(89, 23, 'terminee_technicien', 'en_attente_validation_rts', 1, 'Soumission au RTC', '2026-04-21 18:00:49'),
(90, 23, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-21 18:02:21'),
(91, 24, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-21 18:12:53'),
(92, 24, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-21 18:12:53'),
(93, 25, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-21 18:24:41'),
(94, 25, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-21 18:24:41'),
(95, 22, 'en_cours', 'rejetee', 5, 'Rejet pour non-conformité (terrain, intervention 60)', '2026-04-21 19:25:25'),
(96, 25, 'en_cours', 'rejetee', 5, 'Rejet pour non-conformité (terrain, intervention 69)', '2026-04-21 20:41:44'),
(97, 24, 'en_cours', 'en_attente_affectation', 5, 'Refus de prise en charge par le technicien — signalement DV / admin pour réaffectation. Motif : je suis occupé', '2026-04-21 20:56:09'),
(98, 24, 'en_attente_affectation', 'en_cours', 1, 'Affectation technicien', '2026-04-21 20:57:19'),
(99, 24, 'en_cours', 'en_attente_affectation', 5, 'Refus de prise en charge par le technicien — signalement DV / admin pour réaffectation.', '2026-04-21 20:58:48'),
(100, 24, 'en_attente_affectation', 'en_cours', 1, 'Affectation technicien', '2026-04-21 21:01:51'),
(101, 24, 'en_cours', 'rejetee', 5, 'Rejet pour non-conformité (terrain, intervention 75)', '2026-04-21 21:12:11'),
(102, 26, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-21 21:22:23'),
(103, 26, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-21 21:22:23'),
(104, 26, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-21 21:24:12'),
(105, 26, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-21 21:28:47'),
(106, 26, 'terminee_technicien', 'en_attente_validation_rts', 1, 'Soumission au RTC', '2026-04-21 21:28:50'),
(107, 27, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-21 21:34:02'),
(108, 27, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-21 21:34:02'),
(109, 27, 'en_cours', 'en_attente_affectation', 5, 'Refus de prise en charge par le technicien — signalement DV / admin pour réaffectation.', '2026-04-21 21:35:30'),
(110, 27, 'en_attente_affectation', 'en_cours', 1, 'Affectation technicien', '2026-04-21 21:39:40'),
(111, 28, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-22 22:49:32'),
(112, 28, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-22 22:49:32'),
(113, 27, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-23 07:56:18'),
(114, 28, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-23 08:09:49'),
(115, 27, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-23 08:24:29'),
(116, 27, 'terminee_technicien', 'en_attente_validation_rts', 1, 'Soumission au RTC', '2026-04-23 08:24:39'),
(117, 27, 'en_attente_validation_rts', 'en_attente_affectation', 1, 'Annulation de l’affectation par DV/admin pour réaffectation.', '2026-04-23 08:39:39'),
(118, 26, 'en_attente_validation_rts', 'en_attente_affectation', 1, 'Annulation de l’affectation par DV/admin pour réaffectation.', '2026-04-23 08:40:50'),
(119, 7, 'en_attente_validation_rts', 'en_attente_affectation', 1, 'Annulation de l’affectation par DV/admin pour réaffectation.', '2026-04-23 08:47:20'),
(120, 7, 'en_attente_affectation', 'en_cours', 1, 'Affectation technicien', '2026-04-23 08:48:11'),
(121, 8, 'en_attente_validation_rts', 'en_attente_validation_rts', 1, 'Annulation de l’affectation par DV/admin pour réaffectation.', '2026-04-23 08:55:18'),
(122, 8, 'en_attente_validation_rts', 'en_attente_validation_rts', 1, 'Affectation technicien', '2026-04-23 08:56:31'),
(123, 8, 'en_attente_validation_rts', 'en_attente_validation_rts', 1, 'Annulation de l’affectation par DV/admin pour réaffectation.', '2026-04-23 09:02:59'),
(124, 8, 'en_attente_validation_rts', 'en_attente_validation_rts', 1, 'Affectation technicien', '2026-04-23 09:04:51'),
(125, 8, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-23 09:23:52'),
(126, 28, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-23 09:44:30'),
(127, 28, 'terminee_technicien', 'en_attente_validation_rts', 1, 'Soumission au RTC', '2026-04-23 09:44:30'),
(128, 29, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-23 18:47:41'),
(129, 29, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-23 18:47:41'),
(130, 30, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-23 19:26:12'),
(131, 30, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-23 19:26:13'),
(132, 31, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-24 12:02:17'),
(133, 31, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-24 12:02:17'),
(134, 31, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-24 12:07:59'),
(135, 31, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-24 12:16:50'),
(136, 31, 'terminee_technicien', 'en_attente_validation_rts', 1, 'Soumission au RTC', '2026-04-24 12:16:58'),
(137, 31, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-24 12:19:14'),
(138, 32, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-24 17:31:13'),
(139, 32, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-24 17:31:13'),
(140, 32, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-24 17:52:57'),
(141, 33, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-24 19:26:24'),
(142, 33, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-24 19:26:24'),
(143, 34, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-25 15:42:37'),
(144, 34, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-25 15:42:37'),
(145, 34, 'en_cours', 'en_attente_affectation', 1, 'Annulation de l’affectation par DV/admin pour réaffectation. Les saisies d’intervention en cours ont été supprimées.', '2026-04-25 15:42:57'),
(146, 34, 'en_attente_affectation', 'en_cours', 1, 'Affectation technicien', '2026-04-25 15:43:14'),
(147, 34, 'en_cours', 'en_attente_affectation', 1, 'Annulation de l’affectation par DV/admin pour réaffectation. Les saisies d’intervention en cours ont été supprimées.', '2026-04-25 18:39:33'),
(148, 34, 'en_attente_affectation', 'en_cours', 1, 'Affectation technicien', '2026-04-25 18:41:48'),
(149, 34, 'en_cours', 'en_attente_affectation', 1, 'Annulation de l’affectation par DV/admin pour réaffectation. Les saisies d’intervention en cours ont été supprimées.', '2026-04-25 18:42:22'),
(150, 34, 'en_attente_affectation', 'en_cours', 1, 'Affectation technicien', '2026-04-25 18:42:37'),
(151, 32, 'terminee_technicien', 'terminee_technicien', 1, 'Annulation de l’affectation par DV/admin pour réaffectation.', '2026-04-25 18:46:34'),
(152, 32, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-25 18:46:57'),
(153, 34, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-25 18:49:24'),
(154, 35, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-25 18:51:40'),
(155, 35, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-25 18:51:40'),
(156, 35, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-25 18:53:05'),
(157, 36, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-25 19:02:52'),
(158, 36, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-25 19:02:52'),
(159, 36, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-25 19:04:12'),
(160, 35, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-25 19:11:18'),
(161, 35, 'terminee_technicien', 'en_attente_validation_rts', 1, 'Soumission au RTC', '2026-04-25 19:11:20'),
(162, 35, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-25 19:14:11'),
(163, 36, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-25 19:19:09'),
(164, 36, 'terminee_technicien', 'en_attente_validation_rts', 1, 'Soumission au RTC', '2026-04-25 19:19:10'),
(165, 36, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-25 19:22:07'),
(166, 34, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-25 19:57:02'),
(167, 34, 'terminee_technicien', 'en_attente_validation_rts', 1, 'Soumission au RTC', '2026-04-25 19:57:03'),
(168, 33, 'en_cours', 'terminee_technicien', 3, 'Intervention terminée (phase 3)', '2026-04-25 21:08:17'),
(169, 33, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-25 21:20:43'),
(170, 33, 'terminee_technicien', 'en_attente_validation_rts', 1, 'Soumission au RTC', '2026-04-25 21:20:44'),
(171, 34, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-25 21:22:07'),
(172, 33, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-25 21:24:59'),
(173, 37, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-26 11:25:34'),
(174, 37, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-26 11:25:35'),
(175, 37, 'en_cours', 'terminee_technicien', 5, 'Intervention terminée (phase 3)', '2026-04-26 11:51:45'),
(176, 37, 'terminee_technicien', 'terminee_technicien', 1, 'Affectation technicien', '2026-04-26 11:52:31'),
(177, 37, 'terminee_technicien', 'en_attente_validation_rts', 1, 'Soumission au RTC', '2026-04-26 11:52:33'),
(178, 37, 'en_attente_validation_rts', 'validee', 8, 'Validation RTC — toutes les étapes du contrôle sont conformes', '2026-04-26 12:02:54'),
(179, 38, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-27 10:53:20'),
(180, 38, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-27 10:53:20'),
(181, 39, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-27 17:57:25'),
(182, 39, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-27 17:57:25'),
(183, 40, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-27 18:12:57'),
(184, 40, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-27 18:12:57'),
(185, 41, NULL, 'brouillon', 1, 'Création de la demande', '2026-04-27 18:43:16'),
(186, 41, 'brouillon', 'en_cours', 1, 'Affectation technicien', '2026-04-27 18:43:16');

-- --------------------------------------------------------

--
-- Table structure for table `interventions`
--

CREATE TABLE `interventions` (
  `id` bigint UNSIGNED NOT NULL,
  `demande_id` bigint UNSIGNED NOT NULL,
  `phase` int NOT NULL,
  `type_intervention` enum('installation','vai','vp') COLLATE utf8mb4_unicode_ci NOT NULL,
  `technicien_id` bigint UNSIGNED DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `date_intervention` date NOT NULL,
  `heure_debut` time DEFAULT NULL,
  `heure_fin` time DEFAULT NULL,
  `temperature_controle` decimal(5,2) DEFAULT NULL,
  `lieu_controle` enum('piste','center') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observations_generales` text COLLATE utf8mb4_unicode_ci,
  `metadata_vai` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `interventions`
--

INSERT INTO `interventions` (`id`, `demande_id`, `phase`, `type_intervention`, `technicien_id`, `created_by`, `date_intervention`, `heure_debut`, `heure_fin`, `temperature_controle`, `lieu_controle`, `observations_generales`, `metadata_vai`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'vai', 3, 1, '2026-04-10', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-10 21:59:20', '2026-04-10 21:59:20'),
(2, 1, 2, 'vai', 3, 1, '2026-04-10', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-10 21:59:20', '2026-04-10 21:59:20'),
(3, 1, 3, 'vai', 3, 1, '2026-04-10', NULL, NULL, NULL, NULL, NULL, '{\"metrologie_l\": null, \"horloge_ecart\": null, \"distance_ecart\": null, \"conflit_interet\": false, \"equipements_codes\": [], \"conflit_observation\": null, \"depose_echange_standard\": null, \"inspection_sous_accreditation\": null}', '2026-04-10 21:59:20', '2026-04-19 18:34:02'),
(4, 2, 1, 'vai', 4, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 00:34:04', '2026-04-11 00:34:04'),
(5, 2, 2, 'vai', 4, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 00:34:04', '2026-04-11 00:34:04'),
(6, 2, 3, 'vai', 4, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 00:34:04', '2026-04-11 00:34:04'),
(7, 3, 1, 'vai', 4, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 01:01:46', '2026-04-11 01:01:46'),
(8, 3, 2, 'vai', 4, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 01:01:46', '2026-04-11 01:01:46'),
(9, 3, 3, 'vai', 4, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 01:01:46', '2026-04-11 01:01:46'),
(10, 4, 1, 'vai', 3, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 01:27:29', '2026-04-11 01:27:29'),
(11, 4, 2, 'vai', 3, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 01:27:29', '2026-04-11 01:27:29'),
(12, 4, 3, 'vai', 3, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, '{\"metrologie_l\": null, \"horloge_ecart\": null, \"distance_ecart\": null, \"conflit_interet\": false, \"equipements_codes\": [], \"conflit_observation\": null, \"depose_echange_standard\": null, \"inspection_sous_accreditation\": null}', '2026-04-11 01:27:29', '2026-04-19 18:27:18'),
(13, 5, 1, 'vai', 3, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 02:38:24', '2026-04-11 02:38:24'),
(14, 5, 2, 'vai', 3, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 02:38:24', '2026-04-11 02:38:24'),
(15, 5, 3, 'vai', 3, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, '{\"metrologie_l\": null, \"horloge_ecart\": null, \"distance_ecart\": null, \"conflit_interet\": null, \"equipements_codes\": [], \"conflit_observation\": null, \"depose_echange_standard\": null, \"inspection_sous_accreditation\": null}', '2026-04-11 02:38:24', '2026-04-16 08:02:51'),
(16, 6, 1, 'vai', 3, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 03:02:47', '2026-04-11 03:02:47'),
(17, 6, 2, 'vai', 3, 1, '2026-04-11', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-11 03:02:47', '2026-04-11 03:02:47'),
(18, 6, 3, 'vai', 3, 1, '2026-04-11', NULL, NULL, 80.00, NULL, NULL, '{\"metrologie_l\": 6, \"horloge_ecart\": 700, \"distance_ecart\": 77, \"conflit_interet\": true, \"equipements_codes\": [\"AMH:016\", \"AMH:015\", \"AMH:014\", \"AMH:013\", \"AMH:012\", \"AMH:011\", \"AMH:010\"], \"conflit_observation\": null, \"depose_echange_standard\": false, \"inspection_sous_accreditation\": true}', '2026-04-11 03:02:47', '2026-04-15 20:39:05'),
(19, 7, 1, 'vai', 3, 1, '2026-04-13', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-13 10:35:50', '2026-04-13 10:35:50'),
(20, 7, 2, 'vai', 3, 1, '2026-04-13', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-13 10:35:50', '2026-04-13 10:35:50'),
(21, 7, 3, 'vai', 3, 1, '2026-04-13', NULL, NULL, 45.00, NULL, NULL, '{\"metrologie_l\": 5, \"horloge_ecart\": 5, \"distance_ecart\": 5, \"conflit_interet\": true, \"equipements_codes\": [\"AMH:001\", \"AMH:002\", \"AMH:003\", \"AMH:005\", \"AMH:004\", \"AMH:006\"], \"conflit_observation\": \"testing obervation\", \"depose_echange_standard\": true, \"inspection_sous_accreditation\": true}', '2026-04-13 10:35:50', '2026-04-15 20:10:45'),
(22, 8, 1, 'vai', 3, 1, '2026-04-13', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-13 11:04:06', '2026-04-13 11:04:06'),
(23, 8, 2, 'vai', 3, 1, '2026-04-13', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-13 11:04:06', '2026-04-13 11:04:06'),
(24, 8, 3, 'vai', 3, 1, '2026-04-13', NULL, NULL, 23.00, NULL, NULL, '{\"metrologie_l\": 6, \"horloge_ecart\": 44, \"distance_ecart\": 44, \"conflit_interet\": true, \"equipements_codes\": [\"AMH:001\", \"AMH:002\", \"AMH:003\", \"AMH:004\", \"AMH:005\"], \"conflit_observation\": null, \"depose_echange_standard\": false, \"inspection_sous_accreditation\": false}', '2026-04-13 11:04:06', '2026-04-15 11:13:49'),
(25, 9, 1, 'installation', 5, 1, '2026-04-13', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-13 12:09:26', '2026-04-13 12:09:26'),
(26, 9, 2, 'installation', 5, 1, '2026-04-13', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-13 12:09:26', '2026-04-13 12:09:26'),
(27, 9, 3, 'installation', 5, 1, '2026-04-13', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 2, \"controle_disque_horloge_ecart\": 23, \"controle_disque_distance_ecart\": 23}', '2026-04-13 12:09:26', '2026-04-16 12:38:39'),
(28, 10, 1, 'installation', 5, 2, '2026-04-16', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-16 19:00:21', '2026-04-16 19:00:21'),
(29, 10, 2, 'installation', 5, 2, '2026-04-16', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-16 19:00:21', '2026-04-16 19:00:21'),
(30, 10, 3, 'installation', 5, 2, '2026-04-16', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": null, \"controle_disque_horloge_ecart\": 55, \"controle_disque_distance_ecart\": 55}', '2026-04-16 19:00:21', '2026-04-19 18:23:10'),
(31, 11, 1, 'installation', 5, 2, '2026-04-16', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-16 19:13:18', '2026-04-16 19:13:18'),
(32, 11, 2, 'installation', 5, 2, '2026-04-16', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-16 19:13:18', '2026-04-16 19:13:18'),
(33, 11, 3, 'installation', 5, 2, '2026-04-16', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 55, \"controle_disque_horloge_ecart\": 676, \"controle_disque_distance_ecart\": 656}', '2026-04-16 19:13:18', '2026-04-19 18:19:37'),
(34, 14, 1, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-19 18:50:34', '2026-04-19 18:50:34'),
(35, 14, 2, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-19 18:50:34', '2026-04-19 18:50:34'),
(36, 14, 3, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 8, \"controle_disque_horloge_ecart\": 2, \"controle_disque_distance_ecart\": 4}', '2026-04-19 18:50:34', '2026-04-19 18:55:35'),
(37, 15, 1, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-19 19:34:25', '2026-04-19 19:34:25'),
(38, 15, 2, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-19 19:34:25', '2026-04-19 19:34:25'),
(39, 15, 3, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 57, \"controle_disque_horloge_ecart\": 3454, \"controle_disque_distance_ecart\": 44}', '2026-04-19 19:34:25', '2026-04-19 19:39:32'),
(40, 16, 1, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-19 19:50:53', '2026-04-19 19:50:53'),
(41, 16, 2, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-19 19:50:53', '2026-04-19 19:50:53'),
(42, 16, 3, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 68, \"controle_disque_horloge_ecart\": 56, \"controle_disque_distance_ecart\": 56}', '2026-04-19 19:50:53', '2026-04-19 19:57:07'),
(43, 17, 1, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-19 20:06:00', '2026-04-19 20:06:00'),
(44, 17, 2, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-19 20:06:00', '2026-04-19 20:06:00'),
(45, 17, 3, 'installation', 5, 2, '2026-04-19', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 6, \"controle_disque_horloge_ecart\": 56, \"controle_disque_distance_ecart\": 556}', '2026-04-19 20:06:00', '2026-04-19 20:07:24'),
(46, 18, 1, 'vai', 3, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 11:47:52', '2026-04-20 11:47:52'),
(47, 18, 2, 'vai', 3, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 11:47:52', '2026-04-20 11:47:52'),
(48, 18, 3, 'vai', 3, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 11:47:52', '2026-04-20 11:47:52'),
(49, 19, 1, 'vai', 3, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 11:56:25', '2026-04-20 11:56:25'),
(50, 19, 2, 'vai', 3, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 11:56:25', '2026-04-20 11:56:25'),
(51, 19, 3, 'vai', 3, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 11:56:25', '2026-04-20 11:56:25'),
(52, 20, 1, 'installation', 5, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 18:04:56', '2026-04-20 18:04:56'),
(53, 20, 2, 'installation', 5, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 18:04:56', '2026-04-20 18:04:56'),
(54, 20, 3, 'installation', 5, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 66, \"controle_disque_horloge_ecart\": 67, \"controle_disque_distance_ecart\": 677}', '2026-04-20 18:04:56', '2026-04-20 18:34:23'),
(55, 21, 1, 'vp', 3, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 18:05:39', '2026-04-20 18:05:39'),
(56, 21, 2, 'vp', 3, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 18:05:39', '2026-04-20 18:05:39'),
(57, 21, 3, 'vp', 3, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 18:05:39', '2026-04-20 18:05:39'),
(58, 22, 1, 'installation', 5, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 19:03:36', '2026-04-20 19:03:36'),
(59, 22, 2, 'installation', 5, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 19:03:36', '2026-04-20 19:03:36'),
(60, 22, 3, 'installation', 5, 1, '2026-04-20', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": null, \"controle_disque_horloge_ecart\": null, \"controle_disque_distance_ecart\": null}', '2026-04-20 19:03:36', '2026-04-21 19:25:23'),
(61, 23, 1, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 17:53:11', '2026-04-21 17:53:11'),
(62, 23, 2, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 17:53:11', '2026-04-21 17:53:11'),
(63, 23, 3, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 7, \"controle_disque_horloge_ecart\": 7667, \"controle_disque_distance_ecart\": 43}', '2026-04-21 17:53:11', '2026-04-21 18:00:09'),
(67, 25, 1, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 18:24:41', '2026-04-21 18:24:41'),
(68, 25, 2, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 18:24:41', '2026-04-21 18:24:41'),
(69, 25, 3, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": null, \"controle_disque_horloge_ecart\": null, \"controle_disque_distance_ecart\": null}', '2026-04-21 18:24:41', '2026-04-21 20:41:42'),
(73, 24, 1, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 21:01:51', '2026-04-21 21:01:51'),
(74, 24, 2, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 21:01:51', '2026-04-21 21:01:51'),
(75, 24, 3, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": null, \"controle_disque_horloge_ecart\": 6, \"controle_disque_distance_ecart\": 5}', '2026-04-21 21:01:51', '2026-04-21 21:12:10'),
(76, 26, 1, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 21:22:23', '2026-04-21 21:22:23'),
(77, 26, 2, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 21:22:23', '2026-04-21 21:22:23'),
(78, 26, 3, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 7, \"controle_disque_horloge_ecart\": 9, \"controle_disque_distance_ecart\": 9}', '2026-04-21 21:22:23', '2026-04-21 21:24:10'),
(82, 27, 1, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 21:39:40', '2026-04-21 21:39:40'),
(83, 27, 2, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-21 21:39:40', '2026-04-21 21:39:40'),
(84, 27, 3, 'installation', 5, 1, '2026-04-21', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 33, \"controle_disque_horloge_ecart\": 23, \"controle_disque_distance_ecart\": 33}', '2026-04-21 21:39:40', '2026-04-23 07:56:17'),
(85, 28, 1, 'installation', 5, 1, '2026-04-23', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 22:49:32', '2026-04-22 22:49:32'),
(86, 28, 2, 'installation', 5, 1, '2026-04-23', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-22 22:49:32', '2026-04-22 22:49:32'),
(87, 28, 3, 'installation', 5, 1, '2026-04-23', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 23, \"controle_disque_horloge_ecart\": 34, \"controle_disque_distance_ecart\": 33}', '2026-04-22 22:49:32', '2026-04-23 08:09:42'),
(88, 29, 1, 'vp', 3, 1, '2026-04-23', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-23 18:47:41', '2026-04-23 18:47:41'),
(89, 29, 2, 'vp', 3, 1, '2026-04-23', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-23 18:47:41', '2026-04-23 18:47:41'),
(90, 29, 3, 'vp', 3, 1, '2026-04-23', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-23 18:47:41', '2026-04-23 18:47:41'),
(91, 30, 1, 'vp', 9, 1, '2026-04-23', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-23 19:26:13', '2026-04-23 19:26:13'),
(92, 30, 2, 'vp', 9, 1, '2026-04-23', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-23 19:26:13', '2026-04-23 19:26:13'),
(93, 30, 3, 'vp', 9, 1, '2026-04-23', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-23 19:26:13', '2026-04-23 19:26:13'),
(94, 31, 1, 'installation', 5, 1, '2026-04-24', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-24 12:02:17', '2026-04-24 12:02:17'),
(95, 31, 2, 'installation', 5, 1, '2026-04-24', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-24 12:02:17', '2026-04-24 12:02:17'),
(96, 31, 3, 'installation', 5, 1, '2026-04-24', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 6, \"controle_disque_horloge_ecart\": 284, \"controle_disque_distance_ecart\": 5484}', '2026-04-24 12:02:17', '2026-04-24 12:07:51'),
(97, 32, 1, 'installation', 5, 1, '2026-04-24', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-24 17:31:13', '2026-04-24 17:31:13'),
(98, 32, 2, 'installation', 5, 1, '2026-04-24', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-24 17:31:13', '2026-04-24 17:31:13'),
(99, 32, 3, 'installation', 5, 1, '2026-04-24', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 2026, \"controle_disque_horloge_ecart\": 2026, \"controle_disque_distance_ecart\": 2026}', '2026-04-24 17:31:13', '2026-04-24 17:52:52'),
(100, 33, 1, 'vai', 3, 1, '2026-04-24', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-24 19:26:24', '2026-04-24 19:26:24'),
(101, 33, 2, 'vai', 3, 1, '2026-04-24', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-24 19:26:24', '2026-04-24 19:26:24'),
(102, 33, 3, 'vai', 3, 1, '2026-04-24', NULL, NULL, 25.00, NULL, NULL, '{\"metrologie_l\": 25, \"horloge_ecart\": 258, \"distance_ecart\": 58, \"conflit_interet\": true, \"equipements_codes\": [\"AMH:001\", \"AMH:003\", \"AMH:004\", \"AMH:006\"], \"conflit_observation\": null, \"depose_echange_standard\": true, \"inspection_sous_accreditation\": true}', '2026-04-24 19:26:24', '2026-04-25 21:08:12'),
(112, 34, 1, 'installation', 5, 1, '2026-04-25', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-25 18:42:37', '2026-04-25 18:42:37'),
(113, 34, 2, 'installation', 5, 1, '2026-04-25', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-25 18:42:37', '2026-04-25 18:42:37'),
(114, 34, 3, 'installation', 5, 1, '2026-04-25', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 55, \"controle_disque_horloge_ecart\": 55, \"controle_disque_distance_ecart\": 55}', '2026-04-25 18:42:37', '2026-04-25 18:49:23'),
(115, 35, 1, 'installation', 5, 1, '2026-04-25', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-25 18:51:40', '2026-04-25 18:51:40'),
(116, 35, 2, 'installation', 5, 1, '2026-04-25', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-25 18:51:40', '2026-04-25 18:51:40'),
(117, 35, 3, 'installation', 5, 1, '2026-04-25', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 55, \"controle_disque_horloge_ecart\": 65, \"controle_disque_distance_ecart\": 66}', '2026-04-25 18:51:40', '2026-04-25 18:53:03'),
(118, 36, 1, 'installation', 5, 1, '2026-04-25', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-25 19:02:52', '2026-04-25 19:02:52'),
(119, 36, 2, 'installation', 5, 1, '2026-04-25', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-25 19:02:52', '2026-04-25 19:02:52'),
(120, 36, 3, 'installation', 5, 1, '2026-04-25', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 66, \"controle_disque_horloge_ecart\": 5656, \"controle_disque_distance_ecart\": 5656}', '2026-04-25 19:02:52', '2026-04-25 19:04:10'),
(121, 37, 1, 'installation', 5, 1, '2026-04-26', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-26 11:25:35', '2026-04-26 11:25:35'),
(122, 37, 2, 'installation', 5, 1, '2026-04-26', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-26 11:25:35', '2026-04-26 11:25:35'),
(123, 37, 3, 'installation', 5, 1, '2026-04-26', NULL, NULL, NULL, NULL, NULL, '{\"installation_l_mm\": 45, \"controle_disque_horloge_ecart\": 34, \"controle_disque_distance_ecart\": 45}', '2026-04-26 11:25:35', '2026-04-26 11:51:41'),
(124, 38, 1, 'installation', 5, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 10:53:20', '2026-04-27 10:53:20'),
(125, 38, 2, 'installation', 5, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 10:53:20', '2026-04-27 10:53:20'),
(126, 38, 3, 'installation', 5, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 10:53:20', '2026-04-27 10:53:20'),
(127, 39, 1, 'installation', 5, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 17:57:25', '2026-04-27 17:57:25'),
(128, 39, 2, 'installation', 5, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 17:57:25', '2026-04-27 17:57:25'),
(129, 39, 3, 'installation', 5, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 17:57:25', '2026-04-27 17:57:25'),
(130, 40, 1, 'installation', 5, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 18:12:57', '2026-04-27 18:12:57'),
(131, 40, 2, 'installation', 5, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 18:12:57', '2026-04-27 18:12:57'),
(132, 40, 3, 'installation', 5, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 18:12:57', '2026-04-27 18:12:57'),
(133, 41, 1, 'vai', 3, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 18:43:16', '2026-04-27 18:43:16'),
(134, 41, 2, 'vai', 3, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 18:43:16', '2026-04-27 18:43:16'),
(135, 41, 3, 'vai', 3, 1, '2026-04-27', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-27 18:43:16', '2026-04-27 18:43:16');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `materiels_controle`
--

CREATE TABLE `materiels_controle` (
  `id` bigint UNSIGNED NOT NULL,
  `code_amh` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `categorie` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `materiels_controle`
--

INSERT INTO `materiels_controle` (`id`, `code_amh`, `designation`, `categorie`, `actif`, `created_by`, `created_at`) VALUES
(1, 'AMH:001', 'Tachygraphe', 'electronique', 1, NULL, '2026-04-15 09:05:50'),
(2, 'AMH:002', 'Générateur Capteur', 'electronique', 1, NULL, '2026-04-15 09:05:50'),
(3, 'AMH:003', 'Faisceau alimentation / ADR', 'electrique', 1, NULL, '2026-04-15 09:05:50'),
(4, 'AMH:004', 'Faisceau vitesse', 'electrique', 1, NULL, '2026-04-15 09:05:50'),
(5, 'AMH:005', 'État tableau de bord', 'mecanique', 1, NULL, '2026-04-15 09:05:50'),
(6, 'AMH:006', 'État boîte de vitesse', 'mecanique', 1, NULL, '2026-04-15 09:05:50'),
(7, 'AMH:007', 'Autres éléments', 'mecanique', 1, NULL, '2026-04-15 09:05:50'),
(8, 'AMH:008', 'Plaquette installation', 'mecanique', 1, NULL, '2026-04-15 09:05:50'),
(9, 'AMH:009', 'Tests et vérifications', 'electronique', 1, NULL, '2026-04-15 09:05:50'),
(10, 'AMH:010', 'Plombage tachygraphe', 'mecanique', 1, NULL, '2026-04-15 09:05:50'),
(11, 'AMH:011', 'Plombage capteur', 'mecanique', 1, NULL, '2026-04-15 09:05:50'),
(12, 'AMH:012', 'Banc à rouleaux', 'electronique', 1, NULL, '2026-04-15 09:05:50'),
(13, 'AMH:013', 'Testeur de vitesse', 'electronique', 1, NULL, '2026-04-15 09:05:50'),
(14, 'AMH:014', 'Manomètre', 'mecanique', 1, NULL, '2026-04-15 09:05:51'),
(15, 'AMH:015', 'Pied à coulisse', 'mecanique', 1, NULL, '2026-04-15 09:05:51'),
(16, 'AMH:016', 'Thermomètre', 'electronique', 1, NULL, '2026-04-15 09:05:51');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000001_create_cache_table', 1),
(2, '0001_01_01_000002_create_jobs_table', 1),
(3, '2026_04_08_210701_create_personal_access_tokens_table', 1),
(4, '2026_04_08_211000_create_amh_core_schema', 1),
(5, '2026_04_08_211615_create_sessions_table', 1),
(6, '2026_04_11_000001_add_wizard_metadata_to_demandes_table', 2),
(7, '2026_04_11_120000_add_demande_numero_sequence_and_created_by_audit', 3),
(8, '2026_04_15_120000_add_metadata_vai_to_interventions_table', 4),
(9, '2026_04_20_120000_add_default_chronotachygraphe_to_clients_table', 5),
(10, '2026_04_21_140000_add_rejet_categorie_to_demandes_table', 6),
(11, '2026_04_21_160000_add_signalement_reaffectation_to_demandes_table', 7),
(12, '2026_04_22_100000_create_chrono_reference_tables', 8),
(13, '2026_04_22_120000_add_actif_to_chrono_reference_tables', 9),
(14, '2026_04_23_200000_create_user_allowed_macs_table', 10),
(15, '2026_04_24_120000_add_listing_performance_indexes', 11);

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint UNSIGNED NOT NULL,
  `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(6, 'App\\Models\\User', 2, 'api-token', '8ff036c9892058b07a3d703955be46dd5acb20ba95e4c167a1540676107405ef', '[\"*\"]', '2026-04-11 11:30:14', NULL, '2026-04-11 02:23:04', '2026-04-11 11:30:14'),
(12, 'App\\Models\\User', 3, 'api-token', '14aecfe18dcfe5a607067b58c4157675e0795e126fa0d82e7cfd53a13a03c48f', '[\"*\"]', '2026-04-15 12:52:00', NULL, '2026-04-15 10:58:24', '2026-04-15 12:52:00'),
(16, 'App\\Models\\User', 3, 'api-token', '58c4b3342be9569be4825833e2da0bbfd7593ca19e5727d0cd2cf0e489e64dc3', '[\"*\"]', '2026-04-16 12:40:55', NULL, '2026-04-15 20:07:59', '2026-04-16 12:40:55'),
(17, 'App\\Models\\User', 8, 'api-token', 'b95a92757d7d5f26baa56be5aa28df4e6da5038256a095526dcc028933fcd71c', '[\"*\"]', '2026-04-25 20:44:12', NULL, '2026-04-15 20:12:08', '2026-04-25 20:44:12'),
(18, 'App\\Models\\User', 5, 'api-token', '8dabfb5314fe2f94ddb1146e39cd40223c8ce30a5de0401dbfb668dc2a8b7c48', '[\"*\"]', '2026-04-16 12:40:53', NULL, '2026-04-16 12:28:30', '2026-04-16 12:40:53'),
(21, 'App\\Models\\User', 5, 'api-token', '568298e916d50e9d53036dd5fd58ab297cb897cac8e8fdcb423ce93a9bc7c557', '[\"*\"]', '2026-04-19 20:14:47', NULL, '2026-04-19 18:12:39', '2026-04-19 20:14:47'),
(23, 'App\\Models\\User', 5, 'api-token', '069f90cd8c3b1d22f7818989dc3b0ff0d447e0942acd9f46322e9f75e205d984', '[\"*\"]', '2026-04-19 20:15:21', NULL, '2026-04-19 18:51:59', '2026-04-19 20:15:21'),
(25, 'App\\Models\\User', 3, 'api-token', '57dc869604e294612f8037fb10dac3c2741095a525e74f3665e4cad5709a94b0', '[\"*\"]', '2026-04-20 12:52:12', NULL, '2026-04-20 11:47:05', '2026-04-20 12:52:12'),
(28, 'App\\Models\\User', 5, 'api-token', 'c6e1b919fb9c151efd1e1a12fb2b01d58ab55805455f9a629ee2ed97f8dfddbc', '[\"*\"]', '2026-04-20 19:04:21', NULL, '2026-04-20 18:14:21', '2026-04-20 19:04:21'),
(30, 'App\\Models\\User', 5, 'api-token', '5d935640ecabf2cc7fb20cf4176d0e515c7ae36ea04315c90788195b850c6bd9', '[\"*\"]', '2026-04-21 21:50:09', NULL, '2026-04-21 17:58:09', '2026-04-21 21:50:09'),
(33, 'App\\Models\\User', 1, 'api-token', '9605ad93ec42ca9b5d06301aa9c7bef8133ed00fe90f0874a78ab8cc0f8dbd86', '[\"*\"]', '2026-04-24 17:57:24', NULL, '2026-04-22 22:43:15', '2026-04-24 17:57:24'),
(34, 'App\\Models\\User', 5, 'api-token', 'f4d52c4c1b132242f103ccb87f6cf9fe4a76f4489688b1b0619c6b90ce8faf4d', '[\"*\"]', '2026-04-23 12:12:06', NULL, '2026-04-23 07:51:11', '2026-04-23 12:12:06'),
(39, 'App\\Models\\User', 1, 'api-token', 'ce6cfaacd9a810e9ea3650bcb1a3857ddd013fa4911fd6e3e584227ac3b03e46', '[\"*\"]', '2026-04-23 22:44:39', NULL, '2026-04-23 18:36:06', '2026-04-23 22:44:39'),
(40, 'App\\Models\\User', 1, 'api-token', 'ee154fe5dcd5eb81a5a2762fdfea9bb466325f0ef2e0122f6f59bfa9a444e99d', '[\"*\"]', '2026-04-27 19:27:16', NULL, '2026-04-23 18:46:03', '2026-04-27 19:27:16'),
(41, 'App\\Models\\User', 1, 'api-token', 'b4e63967e53bdfa898205f9600ba196c1825113ac6c1976f33fe521cbbd5ed7f', '[\"*\"]', '2026-04-23 22:45:10', NULL, '2026-04-23 22:42:14', '2026-04-23 22:45:10'),
(42, 'App\\Models\\User', 5, 'api-token', '04879bf26ddf6d6802abaee9bc06f3dafc3cabe638e0687ff7ce9ab31cfeddf1', '[\"*\"]', '2026-04-24 12:03:54', NULL, '2026-04-24 11:59:45', '2026-04-24 12:03:54'),
(44, 'App\\Models\\User', 8, 'api-token', '7c95785274d6118743555869630fc78a64820227ce878bcda1c88c7666edd0ac', '[\"*\"]', '2026-04-24 12:21:27', NULL, '2026-04-24 12:17:24', '2026-04-24 12:21:27'),
(45, 'App\\Models\\User', 5, 'api-token', 'b28d8e1553b43ebfc4e773056ee1e5b55241722b2279aacf97c37f018fefd7d3', '[\"*\"]', '2026-04-24 18:30:09', NULL, '2026-04-24 16:57:43', '2026-04-24 18:30:09'),
(46, 'App\\Models\\User', 5, 'api-token', '91ff3433ee211303090232cd01d5d2e2bf975e8a488500e20278665940d63b83', '[\"*\"]', '2026-04-24 18:00:56', NULL, '2026-04-24 17:50:48', '2026-04-24 18:00:56'),
(48, 'App\\Models\\User', 1, 'api-token', 'c5d027855df14cc97e06489becd81f916e619c8317c0c760221967ef8e673220', '[\"*\"]', '2026-04-25 20:29:32', NULL, '2026-04-24 20:47:32', '2026-04-25 20:29:32'),
(53, 'App\\Models\\User', 1, 'api-token', '50e3075735ec5be3a7c384554c285d1d30f2d9aaee233f881c7a797d0bde76a0', '[\"*\"]', '2026-04-26 08:03:33', NULL, '2026-04-25 14:28:18', '2026-04-26 08:03:33'),
(55, 'App\\Models\\User', 5, 'api-token', '36ca87034044b79ab951987c47dc3f69ef185444eb625c7bf8550a993785d52e', '[\"*\"]', '2026-04-26 08:03:32', NULL, '2026-04-25 15:43:43', '2026-04-26 08:03:32'),
(56, 'App\\Models\\User', 5, 'api-token', 'bb981e6e3a325b478170a90399257c1700e5a89c6cd2ce8064233a2c18d6c758', '[\"*\"]', '2026-04-25 15:49:27', NULL, '2026-04-25 15:48:25', '2026-04-25 15:49:27'),
(57, 'App\\Models\\User', 1, 'api-token', 'f032d6d64d8cb45242c6378b916eece8f7ada775bce24ec5b06c836b35b10e0e', '[\"*\"]', '2026-04-25 20:00:33', NULL, '2026-04-25 18:36:53', '2026-04-25 20:00:33'),
(58, 'App\\Models\\User', 8, 'api-token', 'b221e52282073a43f5808ec4dee42a9247289269a5645e8b803e800c9e8b19b3', '[\"*\"]', '2026-04-25 20:00:34', NULL, '2026-04-25 19:42:08', '2026-04-25 20:00:34'),
(60, 'App\\Models\\User', 8, 'api-token', '7a635af4a36db08c2124fa776b34101d9cb8490a0a743100d80c84692d822975', '[\"*\"]', '2026-04-25 22:35:30', NULL, '2026-04-25 20:45:50', '2026-04-25 22:35:30'),
(61, 'App\\Models\\User', 3, 'api-token', '12d07eca36203fef76e3238c1f23b464d2ecc0fd8f4b03d8732e6c2273d931b5', '[\"*\"]', '2026-04-25 21:52:48', NULL, '2026-04-25 20:51:36', '2026-04-25 21:52:48'),
(62, 'App\\Models\\User', 3, 'api-token', 'ce876325ce1e18069d7985a8238ad1b34fb2730c129714ffd1abe38cb788f965', '[\"*\"]', '2026-04-26 08:03:31', NULL, '2026-04-25 20:58:16', '2026-04-26 08:03:31'),
(63, 'App\\Models\\User', 1, 'api-token', '44e0fdbcb56837c667d0afc1bb8005b0ae59a8b134ccd0e3fb59877bedfcee25', '[\"*\"]', NULL, NULL, '2026-04-26 11:12:35', '2026-04-26 11:12:35'),
(64, 'App\\Models\\User', 1, 'api-token', 'b258144118fb87d86d317ca99473dfad7d89ba05f7ef9c912b291f00736ae1d3', '[\"*\"]', NULL, NULL, '2026-04-26 11:12:42', '2026-04-26 11:12:42'),
(66, 'App\\Models\\User', 1, 'api-token', 'f8a2bf440c33a82dbc5c8bb24195bfe508f5361f62a531dc4fb4e9f2fdefcc75', '[\"*\"]', '2026-04-26 12:40:31', NULL, '2026-04-26 11:15:04', '2026-04-26 12:40:31'),
(67, 'App\\Models\\User', 5, 'api-token', '5a4e9e42c88b168c346d602375168b41412d2126597d7e7b81da3bbad4edf5c2', '[\"*\"]', '2026-04-26 12:40:29', NULL, '2026-04-26 11:29:35', '2026-04-26 12:40:29'),
(68, 'App\\Models\\User', 8, 'api-token', 'cd7fdd4278dae3c586b05d4716af562a7afae3bd04d71b1e511441b980d0cdac', '[\"*\"]', '2026-04-26 12:40:30', NULL, '2026-04-26 11:53:12', '2026-04-26 12:40:30'),
(69, 'App\\Models\\User', 1, 'api-token', '80b1eeca3257ac8a35f2fbbc6e7bc97a04bb710faaa989ec72799ceaa6731d6a', '[\"*\"]', '2026-04-27 12:05:27', NULL, '2026-04-27 08:07:08', '2026-04-27 12:05:27'),
(70, 'App\\Models\\User', 1, 'api-token', '9a604b718a9d86e114d0817e454143fce2740c8ab01824778f4f2be3ad5af098', '[\"*\"]', '2026-04-27 12:06:14', NULL, '2026-04-27 09:57:16', '2026-04-27 12:06:14'),
(71, 'App\\Models\\User', 1, 'api-token', '87e21cd77b037f9a80380c17f50624dc38cd23c6741ad78094ab0803df0f9994', '[\"*\"]', '2026-04-27 16:18:03', NULL, '2026-04-27 16:09:59', '2026-04-27 16:18:03'),
(72, 'App\\Models\\User', 1, 'api-token', '161b8ebbbacbe2c5e5057c90d6befd58dd62818d5c4273057005c6bfd0d1e2ce', '[\"*\"]', '2026-04-27 21:22:54', NULL, '2026-04-27 17:26:22', '2026-04-27 21:22:54'),
(75, 'App\\Models\\User', 1, 'api-token', 'e925c3047ffa105d450f57c1f4233810b545c98627bb4f5de2d2bebd5f906d11', '[\"*\"]', '2026-04-27 17:44:35', NULL, '2026-04-27 17:28:05', '2026-04-27 17:44:35'),
(76, 'App\\Models\\User', 5, 'api-token', '0ce47bee3b99e728d08d486ab402e8dae5d556266a430e5565bf02a2b5d4562d', '[\"*\"]', '2026-04-27 21:22:56', NULL, '2026-04-27 18:27:03', '2026-04-27 21:22:56'),
(77, 'App\\Models\\User', 3, 'api-token', '5074e637b521739cd21b5d15d6754a02e1effb817134645d5c090ba768316d58', '[\"*\"]', '2026-04-27 21:22:58', NULL, '2026-04-27 18:39:38', '2026-04-27 21:22:58');

-- --------------------------------------------------------

--
-- Table structure for table `photos_documents`
--

CREATE TABLE `photos_documents` (
  `id` bigint UNSIGNED NOT NULL,
  `demande_id` bigint UNSIGNED NOT NULL,
  `type_document` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `chemin_fichier` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_scan` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `scan_par` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `photos_documents`
--

INSERT INTO `photos_documents` (`id`, `demande_id`, `type_document`, `chemin_fichier`, `description`, `date_scan`, `scan_par`) VALUES
(1, 39, 'carte_grise_vehicule', 'photos/documents/39/3SWvmLQAaNoeNzOavWvUn0t9etNj8J4c7twXfWRG.jpg', 'Carte grise — photo 1/2', '2026-04-27 19:57:32', 1),
(2, 39, 'carte_grise_vehicule', 'photos/documents/39/DM4ozm531QNXUTI4GbIa1ubnkhn4eymngSMB3o76.jpg', 'Carte grise — photo 2/2', '2026-04-27 19:57:34', 1),
(3, 39, 'carnet_metrologique', 'photos/documents/39/BGuvG6neEkOYrBpP3bzx1B15tVdprSBJ462OHngM.png', 'Carnet métrologique — photo 1/2', '2026-04-27 19:57:41', 1),
(5, 39, 'carnet_metrologique', 'photos/documents/39/A1NRSGODSIlQfdWGnyGBGN840Z0VaCMNvocXhrwj.png', 'Carnet métrologique — correction (photo)', '2026-04-27 20:08:44', 1),
(6, 40, 'carte_grise_vehicule', 'photos/documents/40/6bfp8vIIQSBEwH0RS4y25sUR0cdTsVg48XqZ7HGI.png', 'Carte grise — photo 1/2', '2026-04-27 20:13:00', 1),
(7, 40, 'carte_grise_vehicule', 'photos/documents/40/Pv7oBoQW4PzWFeolGOlPjy7HyMArNKkeMSwdxe8G.png', 'Carte grise — photo 2/2', '2026-04-27 20:13:03', 1),
(8, 40, 'carnet_metrologique', 'photos/documents/40/OOLOPYOHhV5Bbx6dKVG7vwG8cik7yg0bWA03Td2U.png', 'Carnet métrologique — photo 1/2', '2026-04-27 20:13:09', 1),
(11, 40, 'carnet_metrologique', 'photos/documents/40/UWpA9Xu9xE9aKSEWxjHST2BfSH4ALLWLTofhHRJi.png', 'Carnet métrologique — correction (photo)', '2026-04-27 20:26:00', 1),
(12, 41, 'carte_grise_vehicule', 'photos/documents/41/irX7aM6CxQxtii8LFFGerGKsdUCZIZUnJD7rlQFc.png', 'Carte grise — photo 1/2', '2026-04-27 20:43:29', 1),
(13, 41, 'carte_grise_vehicule', 'photos/documents/41/Jkdgp6dWxf5ZjRBzXF87ue9Q4sn1eRa1o7vtxI52.png', 'Carte grise — photo 2/2', '2026-04-27 20:43:39', 1);

-- --------------------------------------------------------

--
-- Table structure for table `photos_vehicule`
--

CREATE TABLE `photos_vehicule` (
  `id` bigint UNSIGNED NOT NULL,
  `intervention_id` bigint UNSIGNED NOT NULL,
  `type_photo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chemin_fichier` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_prise` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `prise_par` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `photos_vehicule`
--

INSERT INTO `photos_vehicule` (`id`, `intervention_id`, `type_photo`, `description`, `chemin_fichier`, `date_prise`, `prise_par`) VALUES
(3, 15, 'vehicule', 'Photo véhicule - intervention 15', 'photos/vehicule/15/3igs6LmRO8K8OCCyEOcEhXVQeRNeWjsE9tHPdf5D.png', '2026-04-16 09:59:30', 3),
(5, 15, 'vehicule', 'Photo véhicule - intervention 15', 'photos/vehicule/15/uoFCvVppB9B5RaPE6s4CxOiduLGpUA9qctapqZh7.jpg', '2026-04-16 10:00:35', 3),
(6, 27, 'vehicule', 'Photo véhicule - intervention 27', 'photos/vehicule/27/uTGPUXRg9gGFC2CmknheenLvpYuJw6IduT3aWe1W.png', '2026-04-16 14:38:12', 5),
(7, 27, 'vehicule', 'Photo véhicule - intervention 27', 'photos/vehicule/27/BrIeZERCYRg4lbyXcbjGO2OEoxhWhoPLpWi56vbj.png', '2026-04-16 14:38:14', 5),
(8, 33, 'vehicule', 'Photo véhicule - intervention 33', 'photos/vehicule/33/w5TjHNGWtppJWLFcMNLDlaPCAz9ZMBySQ8qdLUkZ.png', '2026-04-19 20:16:28', 5),
(9, 33, 'vehicule', 'Photo véhicule - intervention 33', 'photos/vehicule/33/ALEbDJSX7cMSPOOcSPuqOu5jynPUvBR9lE4gNNgJ.jpg', '2026-04-19 20:16:29', 5),
(10, 36, 'vehicule', 'Photo véhicule - intervention 36', 'photos/vehicule/36/pZu4IxDM9HgfEWnuWVFv7wdAHKM2FiwcyfE9eaLR.png', '2026-04-19 20:55:22', 5),
(11, 36, 'vehicule', 'Photo véhicule - intervention 36', 'photos/vehicule/36/erOmKKI2okRdFiXQ9E9oiZLoaKeSh1kL6EhA3up7.png', '2026-04-19 20:55:24', 5),
(12, 39, 'vehicule', 'Photo véhicule - intervention 39', 'photos/vehicule/39/WUqmtQCt6Rn58cbXCVRZcwoCFwCy5tLnC0hMjhgf.png', '2026-04-19 21:39:12', 5),
(13, 39, 'vehicule', 'Photo véhicule - intervention 39', 'photos/vehicule/39/JQdGFW0hnyrppqUwBcRxcR55ReEeV6M2j8A4dfch.png', '2026-04-19 21:39:14', 5),
(14, 42, 'vehicule', 'Photo véhicule - intervention 42', 'photos/vehicule/42/8w5wEY1TMXXgtqWuOtQmzqFHGviT1ORhkFGkH8N6.png', '2026-04-19 21:56:53', 5),
(15, 42, 'vehicule', 'Photo véhicule - intervention 42', 'photos/vehicule/42/jVLMhU2u6tbAhNoVG9e7EpJQURJM414bG6qXs70X.png', '2026-04-19 21:56:55', 5),
(16, 45, 'vehicule', 'Photo véhicule - intervention 45', 'photos/vehicule/45/5vnZLmTl4vhJjzEpvoV9reiD1UvutOuzg049UoqJ.png', '2026-04-19 22:07:12', 5),
(17, 45, 'vehicule', 'Photo véhicule - intervention 45', 'photos/vehicule/45/C0cEmyGgWiUwfMWuJ04uSXLPZ7ZFZBHXXU4F17Rb.png', '2026-04-19 22:07:14', 5),
(18, 54, 'vehicule', 'Photo véhicule - intervention 54', 'photos/vehicule/54/OeMK3eOcHDK5Ppn1ZHozkEPs6kjeX2Xltvg8uht0.png', '2026-04-20 20:33:58', 5),
(19, 54, 'vehicule', 'Photo véhicule - intervention 54', 'photos/vehicule/54/CXJemKcF7wi6CEwFBS1PUI7NrkwiRGbDKI06NUJo.jpg', '2026-04-20 20:34:00', 5),
(20, 63, 'vehicule', 'Photo véhicule - intervention 63', 'photos/vehicule/63/OGT9zk2PHcWAo0RjlwnKh2YQvP1FPObskoLqoebB.png', '2026-04-21 19:59:56', 5),
(21, 63, 'vehicule', 'Photo véhicule - intervention 63', 'photos/vehicule/63/npnM9B7K1vLRlqLgdzkdJJBqdryTm0LpRf657Omv.jpg', '2026-04-21 19:59:57', 5),
(22, 78, 'vehicule', 'Photo véhicule - intervention 78', 'photos/vehicule/78/W8yQ0P8tgNd9HZqHEZixmOTzgJJeGoAkOsKNqi6A.png', '2026-04-21 23:23:59', 5),
(23, 78, 'vehicule', 'Photo véhicule - intervention 78', 'photos/vehicule/78/vTISgwLE37fqcg30vA2YgT5JjZ3FBaZgyAEy6FIF.jpg', '2026-04-21 23:24:00', 5),
(24, 84, 'vehicule', 'Photo véhicule - intervention 84', 'photos/vehicule/84/frJMxxtPPsanMg6imUblQcJ3y19czmzOEqZuAEac.png', '2026-04-23 09:55:56', 5),
(25, 84, 'vehicule', 'Photo véhicule - intervention 84', 'photos/vehicule/84/YsgL15YnrgAivF2JhIiAIWdwT5i4wpkMhISlWSaM.jpg', '2026-04-23 09:55:58', 5),
(26, 87, 'vehicule', 'Photo véhicule - intervention 87', 'photos/vehicule/87/cY2jiEHlNPdxlSH38bjBcHH6FkLmEvV8Ody95xlZ.png', '2026-04-23 10:09:39', 5),
(27, 87, 'vehicule', 'Photo véhicule - intervention 87', 'photos/vehicule/87/3oLsZgT4ppXRDnlMfX3QaVwVEHGg3rsNqYPgEXPH.jpg', '2026-04-23 10:09:40', 5),
(28, 96, 'vehicule', 'Photo véhicule - intervention 96', 'photos/vehicule/96/64M97IEgIi0W2NfNVRNJI5uSQuP8IPTQulr1ve06.jpg', '2026-04-24 14:07:30', 5),
(29, 96, 'vehicule', 'Photo véhicule - intervention 96', 'photos/vehicule/96/9hjzJsFTbgQIRTAVB0hloYQBHIRt0kBlBgZuQrbL.jpg', '2026-04-24 14:07:47', 5),
(30, 99, 'vehicule', 'Photo véhicule - intervention 99', 'photos/vehicule/99/wbUzPIZ8HHWPbbv3zaHn6N46fMO1jIy0qin0CQn5.jpg', '2026-04-24 19:52:38', 5),
(31, 99, 'vehicule', 'Photo véhicule - intervention 99', 'photos/vehicule/99/jX8LqBwunJulENC93N7nUFoPMpYunoVxxLaRjGPM.jpg', '2026-04-24 19:52:46', 5),
(32, 114, 'vehicule', 'Photo véhicule - intervention 114', 'photos/vehicule/114/WNtcPgUXHAJl4qJ6SGLOmZ3u2Eu3RLIrz4q69cPC.png', '2026-04-25 20:49:18', 5),
(33, 114, 'vehicule', 'Photo véhicule - intervention 114', 'photos/vehicule/114/b1jMiqXUoppGN70Vc9wvU0j7hBn49SZ1AuEnUVzk.png', '2026-04-25 20:49:20', 5),
(34, 117, 'vehicule', 'Photo véhicule - intervention 117', 'photos/vehicule/117/Aucsaf3c91JMR2wTi8CPmLS4hc6PdUIzaQjTAyAd.png', '2026-04-25 20:52:58', 5),
(35, 117, 'vehicule', 'Photo véhicule - intervention 117', 'photos/vehicule/117/nkMZ1JyUj99Bjnz7yXoSpLoxMX2dgHlcWOCJSsx4.png', '2026-04-25 20:53:00', 5),
(36, 120, 'vehicule', 'Photo véhicule - intervention 120', 'photos/vehicule/120/w0kTf0qTFkOK7umNt1cuhqMpYQgzn6ojPoIcOIQ7.png', '2026-04-25 21:04:06', 5),
(37, 120, 'vehicule', 'Photo véhicule - intervention 120', 'photos/vehicule/120/k1iisqOxo954KQTJ3RnhCJAInPKy9NTEhLFXNEKx.png', '2026-04-25 21:04:07', 5),
(38, 102, 'vehicule', 'Photo véhicule - intervention 102', 'photos/vehicule/102/npsA9cf8slVqWDWWNxyh0bywOigMTQ0aiqUzJ9Zt.jpg', '2026-04-25 23:07:55', 3),
(39, 102, 'vehicule', 'Photo véhicule - intervention 102', 'photos/vehicule/102/aG2CQsfW76fZDmOe74otteDvTZDk6fmszuR4kMBf.jpg', '2026-04-25 23:07:57', 3),
(40, 123, 'vehicule', 'Photo véhicule - intervention 123', 'photos/vehicule/123/Dhi9beTh2Wv5OHU8kFE3jNYyIGPgN35ikGUEQRJr.jpg', '2026-04-26 13:51:33', 5),
(41, 123, 'vehicule', 'Photo véhicule - intervention 123', 'photos/vehicule/123/i2S66qVuSlbOOI2LgN3UkJRoqbozA3zN5g3wLU4N.jpg', '2026-04-26 13:51:35', 5),
(42, 123, 'vehicule', 'Photo obligatoire certificat provisoire - demande 37', 'photos/vehicule/123/OGc0BC65oC3YKvsiDyvhE0V7CCByowSGweat9slc.png', '2026-04-27 12:20:02', 1);

-- --------------------------------------------------------

--
-- Table structure for table `plombages_controle`
--

CREATE TABLE `plombages_controle` (
  `id` bigint UNSIGNED NOT NULL,
  `intervention_id` bigint UNSIGNED NOT NULL,
  `plombage_tachygraphe` tinyint(1) DEFAULT NULL,
  `plombage_capteur` tinyint(1) DEFAULT NULL,
  `plombage_connexions` tinyint(1) DEFAULT NULL,
  `plaque_installation_presente` tinyint(1) DEFAULT NULL,
  `plaque_installation_plombee` tinyint(1) DEFAULT NULL,
  `observations` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plombages_controle`
--

INSERT INTO `plombages_controle` (`id`, `intervention_id`, `plombage_tachygraphe`, `plombage_capteur`, `plombage_connexions`, `plaque_installation_presente`, `plaque_installation_plombee`, `observations`) VALUES
(1, 27, 1, 1, 1, 1, 1, 'SCELLEMENT'),
(2, 33, 1, 1, 1, 1, 1, NULL),
(3, 30, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 36, 1, 1, 1, 1, 1, NULL),
(5, 39, 1, 1, 1, 1, 1, NULL),
(6, 42, 1, 1, 1, 1, 1, NULL),
(7, 45, 1, 1, 1, 1, 1, NULL),
(8, 54, 1, 1, 1, 1, 1, NULL),
(9, 63, 1, 1, 1, 1, 1, NULL),
(10, 60, NULL, NULL, NULL, NULL, NULL, NULL),
(11, 69, NULL, NULL, NULL, NULL, NULL, NULL),
(12, 75, NULL, NULL, NULL, NULL, NULL, NULL),
(13, 78, 1, 1, 1, 1, 1, NULL),
(14, 84, 1, 1, 1, 1, 1, NULL),
(15, 87, 1, 1, 1, 1, 1, NULL),
(16, 96, 1, 1, 1, 1, 1, NULL),
(17, 99, 1, 1, 1, 1, 1, NULL),
(18, 114, 1, 1, 1, 1, 1, NULL),
(19, 117, 1, 1, 1, 1, 1, NULL),
(20, 120, 1, 1, 1, 1, 1, NULL),
(21, 123, 1, 1, 1, 1, 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `questions_controle`
--

CREATE TABLE `questions_controle` (
  `id` bigint UNSIGNED NOT NULL,
  `categorie` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `question_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_reponse` enum('ok_nok','valeur','texte','select') COLLATE utf8mb4_unicode_ci NOT NULL,
  `options_select` json DEFAULT NULL,
  `seuil_vai` decimal(10,2) DEFAULT NULL,
  `seuil_vp` decimal(10,2) DEFAULT NULL,
  `ordre` int NOT NULL DEFAULT '0',
  `obligatoire` tinyint(1) NOT NULL DEFAULT '1',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `questions_controle`
--

INSERT INTO `questions_controle` (`id`, `categorie`, `question_text`, `type_reponse`, `options_select`, `seuil_vai`, `seuil_vp`, `ordre`, `obligatoire`, `actif`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'VAI', 'VEHICULE A VIDE', 'ok_nok', NULL, NULL, NULL, 1, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(2, 'VAI', 'VEHICULE EN BON ETAT DE MARCHE', 'ok_nok', NULL, NULL, NULL, 2, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(3, 'VAI', 'PRESSION DES PNEUS', 'ok_nok', NULL, NULL, NULL, 3, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(4, 'VAI', 'USURE DES PNEUS', 'ok_nok', NULL, NULL, NULL, 4, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(5, 'VAI', 'ETAT GENERAL DU CHRONOTACHYGRAPHE', 'ok_nok', NULL, NULL, NULL, 5, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(6, 'VAI', 'CONCORDANCE DES INFORMATIONS DU CARNET AVEC LA PLAQUE SIGNALETIQUE', 'ok_nok', NULL, NULL, NULL, 6, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(7, 'VAI', 'FONCTIONNEMENT DES TOUCHES', 'ok_nok', NULL, NULL, NULL, 7, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(8, 'VAI', 'AUTHENTICITE DU N° DE SERIE', 'ok_nok', NULL, NULL, NULL, 8, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(9, 'VAI', 'FAISCEAU ALIMENTATION ET FAISCEAU DE VITESSE', 'ok_nok', NULL, NULL, NULL, 9, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(10, 'VAI', 'PRESENCE DE MARQUE VP1', 'ok_nok', NULL, NULL, NULL, 10, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(11, 'VAI', 'CONTROLE DES SCELLEMENTS', 'ok_nok', NULL, NULL, NULL, 11, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(12, 'VAI', 'ECRAN D\'AFFICHAGE DU CHRONOTACHYGRAPHE', 'ok_nok', NULL, NULL, NULL, 12, 1, 1, NULL, '2026-04-15 09:19:23', '2026-04-15 09:19:23'),
(13, 'VAI', 'MESURE TEMPERATURE (°C)', 'ok_nok', NULL, NULL, NULL, 13, 1, 1, 1, '2026-04-24 21:24:35', '2026-04-24 21:25:40'),
(14, 'VAI', 'DEPOSE POUR ECHANGE STANDARD', 'ok_nok', NULL, NULL, NULL, 14, 1, 1, 1, '2026-04-24 21:26:59', '2026-04-24 21:26:59');

-- --------------------------------------------------------

--
-- Table structure for table `rejets_demande`
--

CREATE TABLE `rejets_demande` (
  `id` bigint UNSIGNED NOT NULL,
  `demande_id` bigint UNSIGNED NOT NULL,
  `workflow_affectation_id` bigint UNSIGNED DEFAULT NULL,
  `cause_id` bigint UNSIGNED DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `commentaire_rejeteur` text COLLATE utf8mb4_unicode_ci,
  `peut_etre_ressoumis` tinyint(1) NOT NULL DEFAULT '0',
  `date_rejet` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `rejete_par` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rejets_demande`
--

INSERT INTO `rejets_demande` (`id`, `demande_id`, `workflow_affectation_id`, `cause_id`, `description`, `commentaire_rejeteur`, `peut_etre_ressoumis`, `date_rejet`, `rejete_par`) VALUES
(1, 13, NULL, NULL, 'je veux pas', NULL, 0, '2026-04-19 17:53:21', 2),
(2, 11, NULL, NULL, 'testg rejeté', NULL, 0, '2026-04-19 18:19:39', 5),
(3, 10, NULL, NULL, 'JE TEST CAS NON CONFORME', NULL, 0, '2026-04-19 18:23:13', 5),
(4, 4, NULL, NULL, 'JE TEST CE CAS DE TYPE vp POUR ROLE VERIFICATEUR', NULL, 0, '2026-04-19 18:27:20', 3),
(5, 1, NULL, NULL, 'je test ce cas de non confirmité imerdiatement', NULL, 0, '2026-04-19 18:34:05', 3),
(6, 22, NULL, NULL, 'je test les cas de non conform', NULL, 0, '2026-04-21 19:25:25', 5),
(7, 25, NULL, NULL, 'je fais un test de nouveau sur cette demande de status non conforme', NULL, 0, '2026-04-21 20:41:44', 5),
(8, 24, NULL, NULL, 'NON CONFORME', NULL, 0, '2026-04-21 21:12:11', 5);

-- --------------------------------------------------------

--
-- Table structure for table `reponses_questions`
--

CREATE TABLE `reponses_questions` (
  `id` bigint UNSIGNED NOT NULL,
  `intervention_id` bigint UNSIGNED NOT NULL,
  `question_id` bigint UNSIGNED NOT NULL,
  `reponse_ok_nok` tinyint(1) DEFAULT NULL,
  `reponse_valeur` decimal(10,2) DEFAULT NULL,
  `reponse_texte` text COLLATE utf8mb4_unicode_ci,
  `observation` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reponses_questions`
--

INSERT INTO `reponses_questions` (`id`, `intervention_id`, `question_id`, `reponse_ok_nok`, `reponse_valeur`, `reponse_texte`, `observation`, `created_at`) VALUES
(1, 24, 1, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(2, 24, 2, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(3, 24, 3, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(4, 24, 4, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(5, 24, 5, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(6, 24, 6, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(7, 24, 7, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(8, 24, 8, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(9, 24, 9, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(10, 24, 10, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(11, 24, 11, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(12, 24, 12, 1, NULL, NULL, NULL, '2026-04-15 10:36:30'),
(13, 21, 1, 1, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(14, 21, 2, 1, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(15, 21, 3, 0, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(16, 21, 4, 0, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(17, 21, 5, 1, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(18, 21, 6, 1, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(19, 21, 7, 1, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(20, 21, 8, 1, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(21, 21, 9, 1, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(22, 21, 10, 1, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(23, 21, 11, 1, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(24, 21, 12, 1, NULL, NULL, NULL, '2026-04-15 20:10:45'),
(25, 18, 1, 1, NULL, NULL, NULL, '2026-04-15 20:39:05'),
(26, 18, 2, 1, NULL, NULL, NULL, '2026-04-15 20:39:05'),
(27, 18, 3, 1, NULL, NULL, NULL, '2026-04-15 20:39:05'),
(28, 18, 4, 1, NULL, NULL, NULL, '2026-04-15 20:39:05'),
(29, 18, 5, 0, NULL, NULL, NULL, '2026-04-15 20:39:05'),
(30, 18, 6, 0, NULL, NULL, NULL, '2026-04-15 20:39:05'),
(31, 18, 7, 0, NULL, NULL, NULL, '2026-04-15 20:39:05'),
(32, 18, 8, 0, NULL, NULL, NULL, '2026-04-15 20:39:06'),
(33, 18, 9, 0, NULL, NULL, NULL, '2026-04-15 20:39:06'),
(34, 18, 10, 0, NULL, NULL, NULL, '2026-04-15 20:39:06'),
(35, 18, 11, 0, NULL, NULL, NULL, '2026-04-15 20:39:06'),
(36, 18, 12, 0, NULL, NULL, NULL, '2026-04-15 20:39:06'),
(37, 15, 1, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(38, 15, 2, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(39, 15, 3, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(40, 15, 4, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(41, 15, 5, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(42, 15, 6, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(43, 15, 7, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(44, 15, 8, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(45, 15, 9, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(46, 15, 10, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(47, 15, 11, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(48, 15, 12, NULL, NULL, NULL, NULL, '2026-04-16 08:02:51'),
(49, 12, 1, 0, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(50, 12, 2, 1, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(51, 12, 3, 1, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(52, 12, 4, 1, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(53, 12, 5, NULL, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(54, 12, 6, NULL, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(55, 12, 7, NULL, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(56, 12, 8, NULL, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(57, 12, 9, NULL, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(58, 12, 10, NULL, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(59, 12, 11, NULL, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(60, 12, 12, NULL, NULL, NULL, NULL, '2026-04-19 18:27:18'),
(61, 3, 1, 0, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(62, 3, 2, NULL, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(63, 3, 3, NULL, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(64, 3, 4, NULL, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(65, 3, 5, NULL, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(66, 3, 6, NULL, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(67, 3, 7, NULL, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(68, 3, 8, NULL, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(69, 3, 9, NULL, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(70, 3, 10, NULL, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(71, 3, 11, NULL, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(72, 3, 12, NULL, NULL, NULL, NULL, '2026-04-19 18:34:02'),
(73, 102, 1, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(74, 102, 2, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(75, 102, 3, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(76, 102, 4, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(77, 102, 5, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(78, 102, 6, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(79, 102, 7, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(80, 102, 8, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(81, 102, 9, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(82, 102, 10, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(83, 102, 11, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(84, 102, 12, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(85, 102, 13, 1, NULL, NULL, NULL, '2026-04-25 21:08:12'),
(86, 102, 14, 1, NULL, NULL, NULL, '2026-04-25 21:08:12');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `libelle` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `niveau` int NOT NULL DEFAULT '0',
  `actif` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('1ggbICgdCei1RLdC2gsZVDk4nnniaNT8zix3b95g', NULL, '192.168.1.100', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Mobile Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiZXBYNnl1akhLcDVvWmEwWnFyODh6TVJqUUZSb3NZUWo3YnFsZzl6WCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjU6Imh0dHA6Ly8xOTIuMTY4LjEuMTA4OjgwMDAiO3M6NToicm91dGUiO047fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1777038950),
('2XUeqNpLWdGm5JEn8V0sJqWXXDQhBLlp4dQ5uFpY', NULL, '192.168.100.196', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Mobile Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoicFJHb1Z6c0hXck9qakl1Wnd0cDFlR3hSV3l5RGFjU1NyWnNuMlpHZCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjY6Imh0dHA6Ly8xOTIuMTY4LjEwMC40MDo4MDAwIjtzOjU6InJvdXRlIjtOO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1777056580),
('6DEIj5QgvlHQbVcFU6bYpOuAhrv2TCOz3mZj71fI', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiQzhOTERWUVNnSW4zMndsb3lWYUZXakpoWEZLeHRWc0x5eXpROGx6MSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly9sb2NhbGhvc3Q6ODAwMCI7czo1OiJyb3V0ZSI7czoyNzoiZ2VuZXJhdGVkOjo1bHROS2V6N1V1UzlHd2JxIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1777070233),
('hmt4sYEvisbdl9qBtVm2kpzKO2Dd2GMuwV5sdZp4', NULL, '192.168.100.40', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiUzVxYTNsb0IxNHdpZExjNzNCTzRpWjNwT2M5ZGd5TmlSRzBFTnF4MCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjY6Imh0dHA6Ly8xOTIuMTY4LjEwMC40MDo4MDAwIjtzOjU6InJvdXRlIjtOO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1777057012),
('x0GWZFQ3wy8gMnYU10xY7lHH6DE5ZBUTEz5E22ur', NULL, '172.24.144.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiSHVHRXBSSldRY05rdEd6S0N1bjBSSWlXNzhWUk8wRzRIdUZaZTBjZCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjQ6Imh0dHA6Ly8xNzIuMjQuMTQ0LjE6ODAwMCI7czo1OiJyb3V0ZSI7czoyNzoiZ2VuZXJhdGVkOjo4VVoya0tGRDcwNnFiZ3RjIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1777325073);

-- --------------------------------------------------------

--
-- Table structure for table `test_1000m`
--

CREATE TABLE `test_1000m` (
  `id` bigint UNSIGNED NOT NULL,
  `intervention_id` bigint UNSIGNED NOT NULL,
  `vitesse_banc_kmh` decimal(10,2) DEFAULT NULL,
  `vitesse_chrono_kmh` decimal(10,2) DEFAULT NULL,
  `ecart_vitesse_kmh` decimal(10,2) DEFAULT NULL,
  `distance_banc_m` decimal(10,2) DEFAULT NULL,
  `distance_chrono_m` decimal(10,2) DEFAULT NULL,
  `ecart_distance_pct` decimal(10,2) DEFAULT NULL,
  `conforme` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `test_1000m`
--

INSERT INTO `test_1000m` (`id`, `intervention_id`, `vitesse_banc_kmh`, `vitesse_chrono_kmh`, `ecart_vitesse_kmh`, `distance_banc_m`, `distance_chrono_m`, `ecart_distance_pct`, `conforme`) VALUES
(1, 24, 12.00, 12.00, 12.00, 12.00, 12.00, 12.00, 1),
(2, 21, 24.00, 24.00, 24.00, 24.00, 24.00, 24.00, 1),
(3, 18, 55.00, 55.00, 55.00, 55.00, 55.00, 55.00, 1),
(4, 15, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(5, 12, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(6, 3, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(7, 102, 25.00, 25.00, 25.00, 58.00, 552.00, 25.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telephone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `signature_data` longtext COLLATE utf8mb4_unicode_ci,
  `signature_image_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_creation_signature` timestamp NULL DEFAULT NULL,
  `signature_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nom`, `email`, `password`, `role`, `telephone`, `active`, `created_by`, `signature_data`, `signature_image_path`, `date_creation_signature`, `signature_active`, `remember_token`, `email_verified_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Admin', 'admin@amh.ma', '$2y$12$7lBk3u41JynPROQlfGwDyezl3uFOK.jOD71s6fKFYyTfyqKIglH1.', 'admin', NULL, 1, NULL, NULL, 'signatures/users/1/JReinZ44vH3JmkDJpWPyRGSVxcJdvDdGpbM80dk3.png', '2026-04-20 09:55:18', 1, NULL, NULL, '2026-04-10 18:35:18', '2026-04-23 17:51:10', NULL),
(2, 'ADV Principal', 'dv@amh.ma', '$2y$12$7lBk3u41JynPROQlfGwDyezl3uFOK.jOD71s6fKFYyTfyqKIglH1.', 'dv', NULL, 1, NULL, 'data:image/png;base64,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', 'signatures/users/2/ad27435b5fb00d0f4713ced5426b8421762fb1a3.png', '2026-04-10 22:59:41', 1, NULL, NULL, '2026-04-10 18:35:18', '2026-04-23 17:51:10', NULL),
(3, 'Verificateur1', 'verificateur1@amh.ma', '$2y$12$2cWq9lu.dBHzgCEwkt/aZuRmfXHzKTnhpkLQXdzVNGsOsQWs3shD6', 'verificateur', NULL, 1, NULL, 'data:image/png;base64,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', 'signatures/users/3/b22a432ba0b12edc4a4c2cff3d1a3c91f951c1d7.png', '2026-04-16 18:38:54', 1, NULL, NULL, NULL, '2026-04-21 18:53:52', NULL),
(4, 'verificateur2', 'verificateur2@amh.ma', '$2y$12$FfT1u9F0kxXtdY6.MuQ7PezAtkeFO5EpSS.F2Ztf13hk8Fe7bZhbC', 'verificateur', NULL, 1, 1, 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAaQAAACgCAYAAABDqhiXAAANn0lEQVR4AezdT28baR0HcP9psizppk4QpVohQMsBuCMkTty4IY5cOHBAiFcA0kockeCOhLhw4gUA4gRvAIGEOKG9gGAFQrTdxG3SXZE/9v7GzbhOt0lsZzwzzzOfypMZ2zPzPL/Pk/qrZ+wkg55/BAgQIECgBQICqQWDoAsECBAg0OsJJN8F+QqojACBpAQEUlLDpbMECBDIV0Ag5Tu2KiNAIF+BLCsTSFkOq6IIECCQnoBASm/M9JgAAQJZCgikLId19aIcQYAAgaYFBFLTI6B9AgQIEJgJCKQZgy8ECOQroLJUBARSKiOlnwQIEMhcQCBlPsDKI0CAQCoCAmn1kXIEAQIECGxAQCBtANUpCRAgQGB1AYG0upkjCOQroDICDQoIpAbxNU2AAAECLwQE0gsLWwQIECDQoMCGA6nByjRNgAABAkkJCKSkhktnCRAgkK+AQMp3bFW2YQGnJ0CgWgGBVK2nsxEgQIDAmgICaU04hxEgQCBfgWYqE0jNuGuVAAECBF4SEEgvgbhLgAABAs0ICKRm3LvWqnoJECBwo4BAupHIDgQIECBQh4BAqkNZGwQI5CugssoEBFJllE5EgAABArcREEi30XMsAQIECFQmIJAqo6zqRM5DgACBbgoIpG6Ou6oJECDQOgGB1Loh0SEC+QqojMB1AgLpOh3PESBAgEBtAgKpNmoNESBAgMB1AmkH0nWVeY4AAQIEkhIQSEkN1+qd3dvb+1Us03IZjUb/W/0sjiBAgMDmBQTS5o0bbeHw8PDb0+n0D2Un+v3+/XLbutUCOkegcwICqQNDPh6Pvx5B9KwDpSqRAIGEBQRSwoO3Stcnk8nb5f77+/su25UY1gQI1C9wRYsC6QqY3B7e2tr6ZVlTXMJz2a7EsCZAoDUCAqk1Q7HZjjx69Oh4OBx+o2wlZknvl9vWBAgQaIOAQGrDKNTUh8ePH/8uZkfnRXOxfr1Y57GoggCBHAQEUg6juEIN4/H4rXL3e/fufVBuWxMgQKBpAYHU9AjU3/670eRsljQYDD4W224ECLRYoEtdE0hdGu2LWvv9/snFphUBAgRaIyCQWjMUzXRkb2/v/820rFUCBAhcFhBIlz3yv/e8wv7zVa83nU63y21rAgQINCkgkJrUb6jtg4OD+Sfs4vJdL2ZJ04a6olkCBAjMBQTSnKJzGzE5epFDQqlz459jwWpKXEAgJT6A63b/8PBwMB6Pi0t3L1Jp3ZM5jgABAhUICKQKEFM+RRFMZf93d3f3y21rAgQI1C0gkK4R79pT8X7S467VrF4CBNojIJDaMxZN9mR22W4wGBSX8Jrsh7YJEOiwgEDq8OArvcsCaifQPgGB1L4x0SMCBAh0UkAgdXLYLxd9fn4+u2R3+VH3CBAgUK9AVYFUb6+1VqnAcDh8WukJnYwAAQJrCAikNdByO6Tf7/8mt5rUQ4BAegICKb0xq7zHBwcH3ylP+uDBg5+U29YXAlYECNQiIJBqYU6nkZOTk++m01s9JUAgJwGBlNNoVlDL2dnZXgWncQoCBNIQaFUvBVKrhqP5zgyHQz8c2/ww6AGBTgoIpE4Ou6IJECDQPgGB1L4xSbpHOk+AAIF1BQTSunKOI0CAAIFKBQRSpZxORoBAvgIq27SAQNq0sPMTIECAwFICAmkpJjutIfDm3t7edHFZ4xwOIUCgQwICqbnBzrrlCKJ/v6LAO694zEMECBCYCQikGcPmvoxGo8n+/v7R5lpo7ZnnP880GAze6ff796KnZ7G4ESBA4JUCAumVLNU8eO/evUm8EPen0+ndmDFMdnZ2Ovl74iaTyRdjeRKqb8bi1gUBNRJYQ0AgrYG27CHxIvzPhX3729vbPyyCaeGxzmxGMPei9v/EUvztpS93pnCFEiCwtIBAWppq9R2Pjo7eOjw8LC5dFS/C5Qn6Fy/K5f0s10Xd5RIFLtZfBNOf4jE3AgQIXBJIJJAu9Tm5O/HCPIjls4sdL0LpjTfeOF98LNftqD3eRhp8Jeorg6kI6bjrRoAAgRcCAumFxaa33o0X5uL9pPJFuXfnzp1BBNNk0w234fzvvffen8/Ozt4t+7K7u3tablsTIECgEBBIhUKNy3g8Hpyenj6cTue5NLuEF8H0fo3daKSpuIT5ubLh4XDoI+AXGFYECDwXEEjPHWr9enx8/KkIpv5kMpmnUnTg9eJTebHO+jaZTOaXKYuPxGddrOIIEFhJQCCtxFXtzk+ePBnETGn+Ah1vtMxmS9HKg1iyvEXN85lRP/4tW+RoNPpLzCKL3/wwuXv37teWPc5+BAg0KbBa2wJpNa/K946Z0p3ivaU48Xy2FC+8/815tnRycvJB1Du77ezsPJptLP+lv7W19fvld7cnAQKpCAikloxUhNIgLmfNP+BQzJZiVjAPqZZ0s5JuPHv27OPliba3tz9Rbl+3Do+/ls/HrHI+yyofsyZAIH0BgdSiMYzLWcMIptcimGa9Kq5oxWxpmvNsKcJlqY+An5+f/7jX6x3OYHq9pY7p+UeAQFICAql9w3USwdSPF+D57ChmB/2L2dKD9nV37R7N6itCd5kzhMnfY9/sP4m4jIV9COQqIJBaOrJPnz4tfpj25dlSNu8tReCu/HNIMZuavfcUwWSG1NLvW926hYBDewKp3d8E2c6WInBfW5U+LmX+etVj7E+AQDoCAimBsYoX76xnS7u7u/OPvl83HHHZ7u3y+f39/W+V29YECOQhIJDSGcfrZkuf+WgZ6TwyHA6X/T48jct2s8Ji/aPZhi8ECGQjsOwLQTYFp17IxWyp+C0Ps1Li/ZTit2f/azQaJffH7yJUZh9sKArZ2dl5WKyXXaLuTy+7r/0IEEhDQCClMU4f6WVcvrr0Sbx4gR6m9vHws7Oz+c9dbW9vf/IjRV7/gJ9Fut4n62cVl6eAQEp4XIvZUryo/7EsYTAYFL96aP4iXz7e1vXx8fGdmCWt21+ftGvrwOoXgTUFBNKacG057Ojo6KuHl/8IYBFK07gE9re29PG6fozH4+F1zy8+d/fu3Z/FTHD2UATZ0sfNDvCFAIHWCwikYogyWCKUBufn5/P3ZOIS2Jf29vaW+vRaKuVvbW19f6GvvncXMGwSyEHAf+ocRvGihuISXswgxhd3i9VgNBqte0msOH7jy/37939QNhIBWvw27yuX2G8+K4oZ0lHcdyNAICMBgZTRYBalHBwc7MVsaf5DpxFQs0t48dwXYmnVLcLoF6enpz9dtVMxU/ptXOpb6peyrnruDPdXEoFkBARSMkO1UkdPIpT6MYuYX8KL2cc7sbTqo+ERRt9brKro8zLLw4cPv7l4nG0CBPIQEEh5jOMrq4hZxCBe9BffRxq2/RLeKwvxIAECnRBYOZA6oZJRkcVHq2PW8fmypOISXoRSMXNa/IBA+bQ1AQIEGhMQSI3R19rwPyKUip/bKYKoF6FU/HaHn8clvMXZU60d0hgBAgReFhBIL4tkfD9CaRDvKy2G0CBCqdWfwqt3OLRGgECTAgKpSf0G2o73le5EMBUfeChbL//4X3m/qbVgbEpeuwRaIiCQWjIQdXcjgqm4hDdrtriEN9to7ss0QnL+M0bNdUPLBPIVSKEygZTCKG2ojxECxUxp9r5S2URc0is3N74u2r9YfB9uXFsDBNov4IWg/WO00R7GTKn443/9i2DoF/c32qCTEyBA4AoBgXQFjIdvEPA0AQIEKhYQSBWDOh0BAgQIrCcgkNZzcxQBAvkKqKwhAYHUELxmCRAgQOCygEC67OEeAQIECDQkIJBqgNcEAQIECNwsIJBuNrIHAQIECNQgIJBqQNYEgXwFVEagOgGBVJ2lMxEgQIDALQQE0i3wHEqAAAEC1Qm0LZCqq8yZCBAgQCApAYGU1HDpLAECBPIVEEj5jq3K2iagPwQIXCsgkK7l8SQBAgQI1CUgkOqS1g4BAgTyFaikMoFUCaOTECBAgMBtBQTSbQUdT4AAAQKVCAikShidpGoB5yNAoHsCAql7Y65iAgQItFJAILVyWHSKAIF8BVR2lYBAukrG4wQIECBQq4BAqpVbYwQIECBwlYBAukomncf1lAABAlkICKQshlERBAgQSF9AIKU/hiogkK+AyjolIJA6NdyKJUCAQHsFBFJ7x0bPCBAg0CmBjgVSp8ZWsQQIEEhKQCAlNVw6S4AAgXwFBFK+Y6uyjgkol0DqAgIp9RHUfwIECGQiIJAyGUhlECBAIHWBqwMp9cr0nwABAgSSEhBISQ2XzhIgQCBfAYGU79iq7GoBzxAg0EIBgdTCQdElAgQIdFFAIHVx1NVMgEC+AglXJpASHjxdJ0CAQE4CAimn0VQLAQIEEhYQSAkPXj1d1woBAgTqERBI9ThrhQABAgRuEBBINwB5mgCBfAVU1i4BgdSu8dAbAgQIdFZAIHV26BVOgACBdgkIpCrHw7kIECBAYG0BgbQ2nQMJECBAoEoBgVSlpnMRyFdAZQQ2LiCQNk6sAQIECBBYRkAgLaNkHwIECBDYuEBjgbTxyjRAgAABAkkJCKSkhktnCRAgkK+AQMp3bFXWmICGCRBYR0AgraPmGAIECBCoXEAgVU7qhAQIEMhXYJOVCaRN6jo3AQIECCwtIJCWprIjAQIECGxSQCBtUte5bxawBwECBC4EBNIFhBUBAgQINCvwIQAAAP//KfLxbgAAAAZJREFUAwC1UzpfLEnXMwAAAABJRU5ErkJggg==', NULL, '2026-04-16 18:39:09', 1, NULL, NULL, '2026-04-10 22:57:38', '2026-04-16 18:39:09', NULL),
(5, 'installateur1', 'installateur1@amh.ma', '$2y$12$FfT1u9F0kxXtdY6.MuQ7PezAtkeFO5EpSS.F2Ztf13hk8Fe7bZhbC', 'installateur', NULL, 1, NULL, NULL, 'signatures/users/5/PT1uINijYENqadPWmGGAlS4Q6twRBqDNH6jpzwc3.png', '2026-04-20 18:14:02', 1, NULL, NULL, NULL, '2026-04-20 18:14:02', NULL),
(6, 'RTS1', 'rts1@amh.ma', '$2y$12$FfT1u9F0kxXtdY6.MuQ7PezAtkeFO5EpSS.F2Ztf13hk8Fe7bZhbC', 'rts', NULL, 1, NULL, 'data:image/png;base64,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', NULL, '2026-04-16 18:26:53', 1, NULL, NULL, NULL, '2026-04-16 18:26:53', NULL),
(7, 'SRTS1', 'srts1@amh.ma', '$2y$12$FfT1u9F0kxXtdY6.MuQ7PezAtkeFO5EpSS.F2Ztf13hk8Fe7bZhbC', 'rts', NULL, 1, NULL, 'data:image/png;base64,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', NULL, '2026-04-16 18:38:35', 1, NULL, NULL, NULL, '2026-04-16 18:38:35', NULL),
(8, 'RTS2', 'rts2@amh.ma', '$2y$12$FfT1u9F0kxXtdY6.MuQ7PezAtkeFO5EpSS.F2Ztf13hk8Fe7bZhbC', 'rts', NULL, 1, NULL, NULL, 'signatures/users/8/Si5kQNpz6FLvrN3qiZQxsLH0fGbJWAwcNV7jpae6.png', '2026-04-20 09:56:26', 1, NULL, NULL, NULL, '2026-04-20 09:56:26', NULL),
(9, 'El Haddad', 'a.elhaddad@uca.ac.ma', '$2y$12$efCrscISE1xJ6CHr14H4ZuoA6qd9jhKEbhfT5dExgpdP9KkSJXqwy', 'verificateur', NULL, 1, NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-04-23 17:51:11', '2026-04-23 17:51:11', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_allowed_macs`
--

CREATE TABLE `user_allowed_macs` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `mac_normalized` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '12 caractères hex majuscules, sans séparateurs',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `validations`
--

CREATE TABLE `validations` (
  `id` bigint UNSIGNED NOT NULL,
  `demande_id` bigint UNSIGNED NOT NULL,
  `intervention_id` bigint UNSIGNED DEFAULT NULL,
  `type_validation` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `utilisateur_id` bigint UNSIGNED DEFAULT NULL,
  `nom_externe` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signature_data` longtext COLLATE utf8mb4_unicode_ci,
  `signature_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_validation` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `commentaire` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `validations`
--

INSERT INTO `validations` (`id`, `demande_id`, `intervention_id`, `type_validation`, `utilisateur_id`, `nom_externe`, `signature_data`, `signature_path`, `date_validation`, `commentaire`) VALUES
(1, 8, NULL, 'rts_step_creation', 7, NULL, NULL, NULL, '2026-04-15 20:30:48', 'Validation RTS/SRTS: Étape 1 - Création de la demande'),
(2, 8, NULL, 'rts_step_prestation', 7, NULL, NULL, NULL, '2026-04-15 20:57:41', 'Validation RTS/SRTS: Étape 3 - Prestation et affectation'),
(3, 8, NULL, 'rts_step_creation_ok', 7, NULL, NULL, NULL, '2026-04-15 21:15:55', 'Étape revue RTS/SRTS - validée: Step1 — Demande'),
(4, 8, NULL, 'rts_step_vehicule_ok', 7, NULL, NULL, NULL, '2026-04-15 21:16:08', 'Étape revue RTS/SRTS - validée: Step2 — Véhicule'),
(5, 7, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-15 22:12:41', 'Étape revue RTS/SRTS - validée: Step1 — Demande'),
(6, 7, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-15 22:12:49', 'Étape revue RTS/SRTS - validée: Step2 — Véhicule'),
(7, 7, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-15 22:13:02', 'Étape revue RTS/SRTS - validée: Step3 — Prestation'),
(8, 7, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-15 22:13:19', 'Étape revue RTS/SRTS - validée: Step4 — Chronotachygraphe'),
(9, 7, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-15 22:13:29', 'Étape revue RTS/SRTS - validée: Step5 — Étude faisabilité'),
(10, 7, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-15 22:13:44', 'Étape revue RTS/SRTS - validée: Step6 — Conditions'),
(11, 7, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-15 22:15:51', 'Étape revue RTS/SRTS - validée: Step7 — Saisies par rôle'),
(12, 7, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-15 22:15:59', 'Étape revue RTS/SRTS - validée: Step7 — Saisies par rôle'),
(13, 6, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-15 22:40:35', 'Étape revue RTS/SRTS - validée: Step1 — Demande'),
(14, 6, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-15 22:40:40', 'Étape revue RTS/SRTS - validée: Step2 — Véhicule'),
(15, 6, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-15 22:40:47', 'Étape revue RTS/SRTS - validée: Step3 — Prestation'),
(16, 6, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-15 22:40:52', 'Étape revue RTS/SRTS - validée: Step4 — Chronotachygraphe'),
(17, 6, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-15 22:41:00', 'Étape revue RTS/SRTS - validée: Step5 — Étude faisabilité'),
(18, 6, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-15 22:41:08', 'Étape revue RTS/SRTS - validée: Step6 — Conditions'),
(19, 6, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-15 22:41:14', 'Étape revue RTS/SRTS - validée: Step7 — Saisies par rôle'),
(20, 5, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-16 10:07:34', 'Étape revue RTS/SRTS - validée: Step1 — Demande'),
(21, 5, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-16 10:07:39', 'Étape revue RTS/SRTS - validée: Step2 — Véhicule'),
(22, 5, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-16 10:07:46', 'Étape revue RTS/SRTS - validée: Step3 — Prestation'),
(23, 5, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-16 10:07:56', 'Étape revue RTS/SRTS - validée: Step4 — Chronotachygraphe'),
(24, 5, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-16 10:08:14', 'Étape revue RTS/SRTS - validée: Step5 — Étude faisabilité'),
(25, 5, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-16 10:08:24', 'Étape revue RTS/SRTS - validée: Step6 — Conditions'),
(26, 5, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-16 10:08:33', 'Étape revue RTS/SRTS - validée: Step7 — Saisies par rôle'),
(27, 9, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-16 14:39:33', 'Étape revue RTS/SRTS - validée: Step1 — Demande'),
(28, 9, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-16 14:39:41', 'Étape revue RTS/SRTS - validée: Step2 — Véhicule'),
(29, 9, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-16 14:39:47', 'Étape revue RTS/SRTS - validée: Step3 — Prestation'),
(30, 9, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-16 14:39:59', 'Étape revue RTS/SRTS - validée: Step4 — Chronotachygraphe'),
(31, 9, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-16 14:40:07', 'Étape revue RTS/SRTS - validée: Step5 — Étude faisabilité'),
(32, 9, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-16 14:40:12', 'Étape revue RTS/SRTS - validée: Step6 — Conditions'),
(33, 9, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-16 14:40:37', 'Étape revue RTS/SRTS - validée: Step7 — Saisies par rôle'),
(34, 14, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-19 20:57:35', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(35, 14, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-19 20:57:41', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(36, 14, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-19 20:57:49', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(37, 14, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-19 20:58:03', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(38, 14, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-19 20:58:07', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(39, 14, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-19 20:58:14', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(40, 14, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-19 20:58:18', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(41, 15, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-19 21:40:58', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(42, 15, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-19 21:41:04', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(43, 15, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-19 21:41:14', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(44, 15, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-19 21:41:20', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(45, 15, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-19 21:41:26', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(46, 15, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-19 21:41:34', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(47, 15, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-19 21:41:44', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(48, 16, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-19 21:58:59', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(49, 16, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-19 21:59:04', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(50, 16, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-19 21:59:10', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(51, 16, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-19 22:00:29', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(52, 16, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-19 22:00:35', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(53, 16, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-19 22:00:41', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(54, 16, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-19 22:00:54', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(55, 17, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-19 22:08:01', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(56, 17, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-19 22:08:09', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(57, 17, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-19 22:08:19', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(58, 17, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-19 22:08:27', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(59, 17, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-19 22:08:35', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(60, 17, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-19 22:08:45', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(61, 17, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-19 22:08:54', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(62, 20, NULL, 'rts_step_photos_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-20 20:43:00', 'Étape revue RTS/SRTS - validée: Step8 — Photos véhicule'),
(63, 20, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-20 20:43:23', 'Étape revue RTS/SRTS - validée: Step1 — Demande'),
(64, 20, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-20 20:43:36', 'Étape revue RTS/SRTS - validée: Step2 — Véhicule'),
(65, 20, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-20 20:44:01', 'Étape revue RTS/SRTS - validée: Step3 — Prestation'),
(66, 20, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-20 20:44:09', 'Étape revue RTS/SRTS - validée: Step4 — Chronotachygraphe'),
(67, 20, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-20 20:44:23', 'Étape revue RTS/SRTS - validée: Step5 — Étude faisabilité'),
(68, 20, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-20 20:44:31', 'Étape revue RTS/SRTS - validée: Step6 — Conditions'),
(69, 20, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-20 20:44:38', 'Étape revue RTS/SRTS - validée: Step7 — Saisies par rôle'),
(70, 23, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-21 20:01:35', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(71, 23, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-21 20:01:44', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(72, 23, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-21 20:01:53', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(73, 23, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-21 20:02:02', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(74, 23, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-21 20:02:11', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(75, 23, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-21 20:02:16', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(76, 23, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-21 20:02:21', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(77, 8, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-23 11:06:41', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(78, 8, NULL, 'rts_step_vehicule_nok', 8, NULL, NULL, NULL, '2026-04-23 11:07:14', 'Étape revue RTC / Sous-RTC - non validée: Step2 — Véhicule'),
(79, 8, NULL, 'rts_step_prestation_nok', 8, NULL, NULL, NULL, '2026-04-23 11:07:31', 'Étape revue RTC / Sous-RTC - non validée: Step3 — Prestation'),
(80, 8, NULL, 'rts_step_prestation_nok', 8, NULL, NULL, NULL, '2026-04-23 11:07:50', 'Étape revue RTC / Sous-RTC - non validée: Step3 — Prestation'),
(81, 8, NULL, 'rts_step_photos_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-23 11:10:19', 'Étape revue RTC / Sous-RTC - validée: Step8 — Photos véhicule'),
(82, 8, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-23 11:21:32', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(83, 8, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-23 11:21:41', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(84, 8, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-23 11:21:50', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(85, 8, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-23 11:21:54', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(86, 8, NULL, 'rts_step_photos_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-23 11:22:02', 'Étape revue RTC / Sous-RTC - validée: Step8 — Photos véhicule'),
(87, 8, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-23 11:23:40', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(88, 8, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-23 11:23:52', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(89, 8, NULL, 'rts_step_vehicule_nok', 8, NULL, NULL, NULL, '2026-04-23 11:29:49', 'Étape revue RTC / Sous-RTC - non validée: Step2 — Véhicule'),
(90, 8, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-23 11:37:12', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(91, 8, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-23 11:37:49', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(92, 28, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-23 11:45:10', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(93, 28, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-23 11:45:21', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(94, 28, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-23 11:45:33', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(95, 28, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-23 11:45:42', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(96, 28, NULL, 'rts_step_traitement_verificateur_nok', 8, NULL, NULL, NULL, '2026-04-23 11:46:11', 'Étape revue RTC / Sous-RTC - non validée: Step7 — Saisies par rôle'),
(97, 28, NULL, 'rts_step_photos_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-23 11:46:18', 'Étape revue RTC / Sous-RTC - validée: Step8 — Photos véhicule'),
(98, 28, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-23 11:46:39', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(99, 28, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-23 11:46:49', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(100, 31, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-24 14:17:58', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(101, 31, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-24 14:18:05', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(102, 31, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-24 14:18:12', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(103, 31, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-24 14:18:20', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(104, 31, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-24 14:18:29', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(105, 31, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-24 14:18:39', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(106, 31, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-24 14:19:14', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(107, 31, NULL, 'rts_step_photos_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-24 14:19:43', 'Étape revue RTC / Sous-RTC - validée: Step8 — Photos véhicule'),
(108, 35, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-25 21:12:18', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(109, 35, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-25 21:12:23', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(110, 35, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-25 21:12:31', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(111, 35, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-25 21:12:36', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(112, 35, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-25 21:13:59', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(113, 35, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-25 21:14:07', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(114, 35, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-25 21:14:11', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(115, 35, NULL, 'rts_step_photos_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-25 21:14:20', 'Étape revue RTC / Sous-RTC - validée: Step8 — Photos véhicule'),
(116, 36, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-25 21:20:18', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(117, 36, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-25 21:20:47', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(118, 36, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-25 21:20:55', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(119, 36, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-25 21:21:38', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(120, 36, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-25 21:21:47', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(121, 36, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-25 21:21:59', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(122, 36, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-25 21:22:07', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(123, 36, NULL, 'rts_step_photos_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-25 21:22:34', 'Étape revue RTC / Sous-RTC - validée: Step8 — Photos véhicule'),
(124, 34, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-25 23:21:04', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(125, 34, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-25 23:21:13', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(126, 34, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-25 23:21:25', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(127, 34, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-25 23:21:38', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(128, 34, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-25 23:21:48', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(129, 34, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-25 23:21:59', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(130, 34, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-25 23:22:07', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(131, 34, NULL, 'rts_step_photos_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-25 23:22:25', 'Étape revue RTC / Sous-RTC - validée: Step8 — Photos véhicule'),
(132, 33, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-25 23:23:15', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(133, 33, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-25 23:23:22', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(134, 33, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-25 23:23:35', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(135, 33, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-25 23:24:00', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(136, 33, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-25 23:24:25', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(137, 33, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-25 23:24:39', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(138, 33, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-25 23:24:59', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(139, 33, NULL, 'rts_step_photos_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-25 23:25:08', 'Étape revue RTC / Sous-RTC - validée: Step8 — Photos véhicule'),
(140, 37, NULL, 'rts_step_creation_ok', 8, NULL, NULL, NULL, '2026-04-26 13:54:20', 'Étape revue RTC / Sous-RTC - validée: Step1 — Demande'),
(141, 37, NULL, 'rts_step_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-26 14:02:14', 'Étape revue RTC / Sous-RTC - validée: Step2 — Véhicule'),
(142, 37, NULL, 'rts_step_prestation_ok', 8, NULL, NULL, NULL, '2026-04-26 14:02:20', 'Étape revue RTC / Sous-RTC - validée: Step3 — Prestation'),
(143, 37, NULL, 'rts_step_chronotachygraphe_ok', 8, NULL, NULL, NULL, '2026-04-26 14:02:28', 'Étape revue RTC / Sous-RTC - validée: Step4 — Chronotachygraphe'),
(144, 37, NULL, 'rts_step_etude_faisabilite_ok', 8, NULL, NULL, NULL, '2026-04-26 14:02:39', 'Étape revue RTC / Sous-RTC - validée: Step5 — Étude faisabilité'),
(145, 37, NULL, 'rts_step_conditions_ok', 8, NULL, NULL, NULL, '2026-04-26 14:02:47', 'Étape revue RTC / Sous-RTC - validée: Step6 — Conditions'),
(146, 37, NULL, 'rts_step_traitement_verificateur_ok', 8, NULL, NULL, NULL, '2026-04-26 14:02:54', 'Étape revue RTC / Sous-RTC - validée: Step7 — Saisies par rôle'),
(147, 37, NULL, 'rts_step_photos_vehicule_ok', 8, NULL, NULL, NULL, '2026-04-26 14:03:05', 'Étape revue RTC / Sous-RTC - validée: Step8 — Photos véhicule');

-- --------------------------------------------------------

--
-- Table structure for table `vehicules`
--

CREATE TABLE `vehicules` (
  `id` bigint UNSIGNED NOT NULL,
  `client_id` bigint UNSIGNED NOT NULL,
  `immatriculation` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_chassis` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `marque` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_vehicule` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_mec` date DEFAULT NULL,
  `kilometrage_actuel` int DEFAULT NULL,
  `proprietaire` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vehicules`
--

INSERT INTO `vehicules` (`id`, `client_id`, `immatriculation`, `numero_chassis`, `marque`, `type_vehicule`, `date_mec`, `kilometrage_actuel`, `proprietaire`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'AB-12-A', '1234', 'DAF', 'RAS', '2023-04-12', NULL, 'Mounaim', 1, '2026-04-10 21:59:20', '2026-04-10 21:59:20', NULL),
(2, 2, 'ER-12', '2011', 'DAF', 'RAS', '2026-04-11', NULL, 'Elhaddad', 1, '2026-04-11 00:34:04', '2026-04-11 00:34:04', NULL),
(3, 3, 'dd-h-45', '66767', 'da', 'ras', '2020-02-11', NULL, 'dn', 1, '2026-04-11 01:01:46', '2026-04-11 01:01:46', NULL),
(4, 1, 'dr-fd', '77', 'fg', 'ras', '2026-04-11', NULL, 'gh', 1, '2026-04-11 01:27:29', '2026-04-11 01:27:29', NULL),
(5, 1, 'am-34', '556', 'ter', 'RAS', '2026-04-11', NULL, 'ana', 1, '2026-04-11 02:38:24', '2026-04-15 11:43:02', NULL),
(6, 4, 'a-12', '1222', 'daf', 'RAS', '2026-04-13', NULL, 'abdo', 1, '2026-04-13 11:04:06', '2026-04-13 18:41:40', NULL),
(7, 5, 'ad-12', '342', 'daf', 'ras', '2026-04-21', NULL, 'said', 1, '2026-04-21 17:53:11', '2026-04-21 17:53:11', NULL),
(8, 6, 'test', '9908', 'daf', 'ras', '2026-04-14', NULL, 'test', 1, '2026-04-21 18:12:53', '2026-04-21 18:12:53', NULL),
(9, 7, 'you-12', '324', 'daf', 'ras', '2026-04-21', NULL, 'youness', 1, '2026-04-21 18:24:41', '2026-04-21 18:24:41', NULL),
(10, 8, 'sa-2', '22134', 'daf', 'ras', '2026-04-23', NULL, 'saad', 1, '2026-04-22 22:49:32', '2026-04-22 22:49:32', NULL),
(11, 9, 'as-12', '12312', 'daf', 'ras', '2026-04-26', NULL, 'aziz', 1, '2026-04-26 11:25:34', '2026-04-26 11:25:34', NULL),
(12, 10, 'jdjé', '323', 'daf', 'ras', '2026-04-09', NULL, 'dfs', 1, '2026-04-27 17:57:25', '2026-04-27 17:57:25', NULL),
(13, 11, 'gh-fh', '232222', 'daf', 'RAS', '2026-04-08', NULL, 'test2', 1, '2026-04-27 18:12:57', '2026-04-27 21:21:59', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `workflow_affectations`
--

CREATE TABLE `workflow_affectations` (
  `id` bigint UNSIGNED NOT NULL,
  `demande_id` bigint UNSIGNED NOT NULL,
  `etape` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_cible` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `assigne_a` bigint UNSIGNED DEFAULT NULL,
  `assigne_par` bigint UNSIGNED DEFAULT NULL,
  `date_debut` timestamp NULL DEFAULT NULL,
  `date_fin` timestamp NULL DEFAULT NULL,
  `statut` enum('en_attente','en_cours','terminee','rejetee','annulee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `commentaire` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workflow_affectations`
--

INSERT INTO `workflow_affectations` (`id`, `demande_id`, `etape`, `role_cible`, `assigne_a`, `assigne_par`, `date_debut`, `date_fin`, `statut`, `commentaire`, `created_at`) VALUES
(1, 1, 'assignation', 'verificateur', 3, 1, '2026-04-10 21:59:20', NULL, 'en_cours', NULL, '2026-04-10 21:59:20'),
(2, 2, 'assignation', 'verificateur', 4, 1, '2026-04-11 00:34:04', NULL, 'en_cours', NULL, '2026-04-11 00:34:04'),
(3, 3, 'assignation', 'verificateur', 4, 1, '2026-04-11 01:01:46', NULL, 'en_cours', NULL, '2026-04-11 01:01:46'),
(4, 4, 'assignation', 'verificateur', 3, 1, '2026-04-11 01:27:29', NULL, 'en_cours', NULL, '2026-04-11 01:27:29'),
(5, 5, 'assignation', 'verificateur', 3, 1, '2026-04-11 02:38:24', NULL, 'en_cours', NULL, '2026-04-11 02:38:24'),
(6, 6, 'assignation', 'verificateur', 3, 1, '2026-04-11 03:02:47', NULL, 'en_cours', NULL, '2026-04-11 03:02:47'),
(7, 7, 'assignation', 'verificateur', 3, 1, '2026-04-13 10:35:50', '2026-04-23 08:47:20', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-13 10:35:50'),
(8, 8, 'assignation', 'verificateur', 3, 1, '2026-04-13 11:04:06', '2026-04-23 08:55:18', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-13 11:04:06'),
(9, 9, 'assignation', 'installateur', 5, 1, '2026-04-13 12:09:26', NULL, 'en_cours', NULL, '2026-04-13 12:09:26'),
(10, 8, 'assignation', 'rts', 6, 2, '2026-04-15 11:34:06', '2026-04-23 08:55:18', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-15 11:34:06'),
(11, 7, 'assignation', 'rts', 8, 2, '2026-04-15 20:11:17', '2026-04-23 08:47:20', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-15 20:11:17'),
(12, 6, 'assignation', 'rts', 8, 2, '2026-04-15 20:40:00', NULL, 'en_cours', NULL, '2026-04-15 20:40:00'),
(13, 5, 'assignation', 'rts', 8, 2, '2026-04-16 08:04:56', NULL, 'en_cours', NULL, '2026-04-16 08:04:56'),
(14, 9, 'assignation', 'rts', 8, 2, '2026-04-16 12:39:06', NULL, 'en_cours', NULL, '2026-04-16 12:39:06'),
(15, 10, 'assignation', 'installateur', 5, 2, '2026-04-16 19:00:21', NULL, 'en_cours', NULL, '2026-04-16 19:00:21'),
(16, 11, 'assignation', 'installateur', 5, 2, '2026-04-16 19:13:18', NULL, 'en_cours', NULL, '2026-04-16 19:13:18'),
(17, 14, 'assignation', 'installateur', 5, 2, '2026-04-19 18:50:34', NULL, 'en_cours', NULL, '2026-04-19 18:50:34'),
(18, 14, 'assignation', 'rts', 8, 2, '2026-04-19 18:56:53', NULL, 'en_cours', NULL, '2026-04-19 18:56:53'),
(19, 15, 'assignation', 'installateur', 5, 2, '2026-04-19 19:34:25', NULL, 'en_cours', NULL, '2026-04-19 19:34:25'),
(20, 15, 'assignation', 'rts', 8, 2, '2026-04-19 19:40:01', NULL, 'en_cours', NULL, '2026-04-19 19:40:01'),
(21, 16, 'assignation', 'installateur', 5, 2, '2026-04-19 19:50:53', NULL, 'en_cours', NULL, '2026-04-19 19:50:53'),
(22, 16, 'assignation', 'rts', 8, 2, '2026-04-19 19:58:04', NULL, 'en_cours', NULL, '2026-04-19 19:58:04'),
(23, 17, 'assignation', 'installateur', 5, 2, '2026-04-19 20:06:00', NULL, 'en_cours', NULL, '2026-04-19 20:06:00'),
(24, 17, 'assignation', 'rts', 8, 2, '2026-04-19 20:07:43', NULL, 'en_cours', NULL, '2026-04-19 20:07:43'),
(25, 18, 'assignation', 'verificateur', 3, 1, '2026-04-20 11:47:52', NULL, 'en_cours', NULL, '2026-04-20 11:47:52'),
(26, 19, 'assignation', 'verificateur', 3, 1, '2026-04-20 11:56:25', NULL, 'en_cours', NULL, '2026-04-20 11:56:25'),
(27, 20, 'assignation', 'installateur', 5, 1, '2026-04-20 18:04:56', NULL, 'en_cours', NULL, '2026-04-20 18:04:56'),
(28, 21, 'assignation', 'verificateur', 3, 1, '2026-04-20 18:05:39', NULL, 'en_cours', NULL, '2026-04-20 18:05:39'),
(29, 20, 'assignation', 'rts', 8, 1, '2026-04-20 18:36:21', NULL, 'en_cours', NULL, '2026-04-20 18:36:21'),
(30, 22, 'assignation', 'installateur', 5, 1, '2026-04-20 19:03:36', NULL, 'en_cours', NULL, '2026-04-20 19:03:36'),
(31, 23, 'assignation', 'installateur', 5, 1, '2026-04-21 17:53:11', NULL, 'en_cours', NULL, '2026-04-21 17:53:11'),
(32, 23, 'assignation', 'rts', 8, 1, '2026-04-21 18:00:48', NULL, 'en_cours', NULL, '2026-04-21 18:00:48'),
(33, 24, 'assignation', 'installateur', 5, 1, '2026-04-21 18:12:53', '2026-04-21 20:56:09', 'annulee', 'Annulé : technicien a libéré la demande (réaffectation DV).', '2026-04-21 18:12:53'),
(34, 25, 'assignation', 'installateur', 5, 1, '2026-04-21 18:24:41', NULL, 'en_cours', NULL, '2026-04-21 18:24:41'),
(35, 24, 'assignation', 'installateur', 5, 1, '2026-04-21 20:57:19', '2026-04-21 20:58:48', 'annulee', 'Annulé : technicien a libéré la demande (réaffectation DV).', '2026-04-21 20:57:19'),
(36, 24, 'assignation', 'installateur', 5, 1, '2026-04-21 21:01:51', NULL, 'en_cours', NULL, '2026-04-21 21:01:51'),
(37, 26, 'assignation', 'installateur', 5, 1, '2026-04-21 21:22:23', '2026-04-23 08:40:50', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-21 21:22:23'),
(38, 26, 'assignation', 'rts', 8, 1, '2026-04-21 21:28:47', '2026-04-23 08:40:50', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-21 21:28:47'),
(39, 27, 'assignation', 'installateur', 5, 1, '2026-04-21 21:34:02', '2026-04-21 21:35:30', 'annulee', 'Annulé : technicien a libéré la demande (réaffectation DV).', '2026-04-21 21:34:02'),
(40, 27, 'assignation', 'installateur', 5, 1, '2026-04-21 21:39:40', '2026-04-23 08:39:39', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-21 21:39:40'),
(41, 28, 'assignation', 'installateur', 5, 1, '2026-04-22 22:49:32', NULL, 'en_cours', NULL, '2026-04-22 22:49:32'),
(42, 27, 'assignation', 'rts', 8, 1, '2026-04-23 08:24:29', '2026-04-23 08:39:39', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-23 08:24:29'),
(43, 7, 'assignation', 'rts', 8, 1, '2026-04-23 08:48:11', NULL, 'en_cours', NULL, '2026-04-23 08:48:11'),
(44, 8, 'assignation', 'rts', 8, 1, '2026-04-23 08:56:31', '2026-04-23 09:02:59', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-23 08:56:31'),
(45, 8, 'assignation', 'rts', 8, 1, '2026-04-23 09:04:51', NULL, 'en_cours', NULL, '2026-04-23 09:04:51'),
(46, 28, 'assignation', 'rts', 8, 1, '2026-04-23 09:44:30', NULL, 'en_cours', NULL, '2026-04-23 09:44:30'),
(47, 29, 'assignation', 'verificateur', 3, 1, '2026-04-23 18:47:41', NULL, 'en_cours', NULL, '2026-04-23 18:47:41'),
(48, 30, 'assignation', 'verificateur', 9, 1, '2026-04-23 19:26:13', NULL, 'en_cours', NULL, '2026-04-23 19:26:13'),
(49, 31, 'assignation', 'installateur', 5, 1, '2026-04-24 12:02:17', NULL, 'en_cours', NULL, '2026-04-24 12:02:17'),
(50, 31, 'assignation', 'rts', 8, 1, '2026-04-24 12:16:50', NULL, 'en_cours', NULL, '2026-04-24 12:16:50'),
(51, 32, 'assignation', 'installateur', 5, 1, '2026-04-24 17:31:13', '2026-04-25 18:46:34', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-24 17:31:13'),
(52, 33, 'assignation', 'verificateur', 3, 1, '2026-04-24 19:26:24', NULL, 'en_cours', NULL, '2026-04-24 19:26:24'),
(53, 34, 'assignation', 'installateur', 5, 1, '2026-04-25 15:42:37', '2026-04-25 15:42:57', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-25 15:42:37'),
(54, 34, 'assignation', 'installateur', 5, 1, '2026-04-25 15:43:14', '2026-04-25 18:39:33', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-25 15:43:14'),
(55, 34, 'assignation', 'installateur', 5, 1, '2026-04-25 18:41:48', '2026-04-25 18:42:22', 'annulee', 'Annulée par DV/admin : réaffectation à un autre technicien.', '2026-04-25 18:41:48'),
(56, 34, 'assignation', 'installateur', 5, 1, '2026-04-25 18:42:37', NULL, 'en_cours', NULL, '2026-04-25 18:42:37'),
(57, 32, 'assignation', 'installateur', 5, 1, '2026-04-25 18:46:57', NULL, 'en_cours', NULL, '2026-04-25 18:46:57'),
(58, 35, 'assignation', 'installateur', 5, 1, '2026-04-25 18:51:40', NULL, 'en_cours', NULL, '2026-04-25 18:51:40'),
(59, 36, 'assignation', 'installateur', 5, 1, '2026-04-25 19:02:52', NULL, 'en_cours', NULL, '2026-04-25 19:02:52'),
(60, 35, 'assignation', 'rts', 8, 1, '2026-04-25 19:11:18', NULL, 'en_cours', NULL, '2026-04-25 19:11:18'),
(61, 36, 'assignation', 'rts', 8, 1, '2026-04-25 19:19:09', NULL, 'en_cours', NULL, '2026-04-25 19:19:09'),
(62, 34, 'assignation', 'rts', 8, 1, '2026-04-25 19:57:02', NULL, 'en_cours', NULL, '2026-04-25 19:57:02'),
(63, 33, 'assignation', 'rts', 8, 1, '2026-04-25 21:20:43', NULL, 'en_cours', NULL, '2026-04-25 21:20:43'),
(64, 37, 'assignation', 'installateur', 5, 1, '2026-04-26 11:25:35', NULL, 'en_cours', NULL, '2026-04-26 11:25:35'),
(65, 37, 'assignation', 'rts', 8, 1, '2026-04-26 11:52:31', NULL, 'en_cours', NULL, '2026-04-26 11:52:31'),
(66, 38, 'assignation', 'installateur', 5, 1, '2026-04-27 10:53:20', NULL, 'en_cours', NULL, '2026-04-27 10:53:20'),
(67, 39, 'assignation', 'installateur', 5, 1, '2026-04-27 17:57:25', NULL, 'en_cours', NULL, '2026-04-27 17:57:25'),
(68, 40, 'assignation', 'installateur', 5, 1, '2026-04-27 18:12:57', NULL, 'en_cours', NULL, '2026-04-27 18:12:57'),
(69, 41, 'assignation', 'verificateur', 3, 1, '2026-04-27 18:43:16', NULL, 'en_cours', NULL, '2026-04-27 18:43:16');

-- --------------------------------------------------------

--
-- Table structure for table `workflow_configs`
--

CREATE TABLE `workflow_configs` (
  `id` bigint UNSIGNED NOT NULL,
  `type_demande_id` bigint UNSIGNED NOT NULL,
  `sequence_role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` int NOT NULL,
  `est_final` tinyint(1) NOT NULL DEFAULT '0',
  `delai_heures` int DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `causes_rejet`
--
ALTER TABLE `causes_rejet`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `causes_rejet_code_unique` (`code`),
  ADD KEY `causes_rejet_created_by_foreign` (`created_by`);

--
-- Indexes for table `chronotachygraphes`
--
ALTER TABLE `chronotachygraphes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `chronotachygraphes_numero_serie_unique` (`numero_serie`),
  ADD KEY `chronotachygraphes_created_by_foreign` (`created_by`);

--
-- Indexes for table `chrono_marques`
--
ALTER TABLE `chrono_marques`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `chrono_marques_libelle_unique` (`libelle`);

--
-- Indexes for table `chrono_marque_options`
--
ALTER TABLE `chrono_marque_options`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `chrono_marque_options_unique` (`chrono_marque_id`,`option_type`,`libelle`),
  ADD KEY `chrono_marque_options_chrono_marque_id_option_type_index` (`chrono_marque_id`,`option_type`);

--
-- Indexes for table `chrono_v_max_options`
--
ALTER TABLE `chrono_v_max_options`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `chrono_v_max_options_valeur_unique` (`valeur`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `clients_ice_unique` (`ice`),
  ADD KEY `clients_created_by_foreign` (`created_by`),
  ADD KEY `clients_default_chronotachygraphe_id_foreign` (`default_chronotachygraphe_id`);

--
-- Indexes for table `conditions_prealables`
--
ALTER TABLE `conditions_prealables`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `conditions_prealables_intervention_id_unique` (`intervention_id`);

--
-- Indexes for table `controle_disque`
--
ALTER TABLE `controle_disque`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `controle_disque_intervention_id_unique` (`intervention_id`);

--
-- Indexes for table `demandes`
--
ALTER TABLE `demandes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `demandes_numero_demande_unique` (`numero_demande`),
  ADD KEY `demandes_type_demande_id_foreign` (`type_demande_id`),
  ADD KEY `demandes_chronotachygraphe_id_foreign` (`chronotachygraphe_id`),
  ADD KEY `demandes_created_by_foreign` (`created_by`),
  ADD KEY `demandes_statut_date_demande_index` (`statut`,`date_demande`),
  ADD KEY `demandes_client_id_index` (`client_id`),
  ADD KEY `demandes_vehicule_id_index` (`vehicule_id`),
  ADD KEY `demandes_assigned_to_index` (`assigned_to`),
  ADD KEY `demandes_signalement_reaffectation_par_foreign` (`signalement_reaffectation_par`),
  ADD KEY `demandes_assigned_to_statut_index` (`assigned_to`,`statut`),
  ADD KEY `demandes_signalement_statut_index` (`signalement_reaffectation_at`,`statut`);

--
-- Indexes for table `demande_numero_sequences`
--
ALTER TABLE `demande_numero_sequences`
  ADD PRIMARY KEY (`annee`);

--
-- Indexes for table `demande_types`
--
ALTER TABLE `demande_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `demande_types_code_unique` (`code`);

--
-- Indexes for table `essais_metrologiques`
--
ALTER TABLE `essais_metrologiques`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `essais_metrologiques_intervention_id_unique` (`intervention_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `historique_demandes`
--
ALTER TABLE `historique_demandes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `historique_demandes_demande_id_foreign` (`demande_id`),
  ADD KEY `historique_demandes_utilisateur_id_foreign` (`utilisateur_id`);

--
-- Indexes for table `interventions`
--
ALTER TABLE `interventions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `interventions_demande_id_technicien_id_index` (`demande_id`,`technicien_id`),
  ADD KEY `interventions_created_by_foreign` (`created_by`),
  ADD KEY `interventions_technicien_id_index` (`technicien_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `materiels_controle`
--
ALTER TABLE `materiels_controle`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `materiels_controle_code_amh_unique` (`code_amh`),
  ADD KEY `materiels_controle_created_by_foreign` (`created_by`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`);

--
-- Indexes for table `photos_documents`
--
ALTER TABLE `photos_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `photos_documents_scan_par_foreign` (`scan_par`),
  ADD KEY `photos_documents_demande_id_index` (`demande_id`);

--
-- Indexes for table `photos_vehicule`
--
ALTER TABLE `photos_vehicule`
  ADD PRIMARY KEY (`id`),
  ADD KEY `photos_vehicule_prise_par_foreign` (`prise_par`),
  ADD KEY `photos_vehicule_intervention_id_index` (`intervention_id`);

--
-- Indexes for table `plombages_controle`
--
ALTER TABLE `plombages_controle`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `plombages_controle_intervention_id_unique` (`intervention_id`);

--
-- Indexes for table `questions_controle`
--
ALTER TABLE `questions_controle`
  ADD PRIMARY KEY (`id`),
  ADD KEY `questions_controle_created_by_foreign` (`created_by`);

--
-- Indexes for table `rejets_demande`
--
ALTER TABLE `rejets_demande`
  ADD PRIMARY KEY (`id`),
  ADD KEY `rejets_demande_demande_id_foreign` (`demande_id`),
  ADD KEY `rejets_demande_workflow_affectation_id_foreign` (`workflow_affectation_id`),
  ADD KEY `rejets_demande_cause_id_foreign` (`cause_id`),
  ADD KEY `rejets_demande_rejete_par_foreign` (`rejete_par`);

--
-- Indexes for table `reponses_questions`
--
ALTER TABLE `reponses_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reponses_questions_intervention_id_foreign` (`intervention_id`),
  ADD KEY `reponses_questions_question_id_foreign` (`question_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_code_unique` (`code`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `test_1000m`
--
ALTER TABLE `test_1000m`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `test_1000m_intervention_id_unique` (`intervention_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_created_by_foreign` (`created_by`);

--
-- Indexes for table `user_allowed_macs`
--
ALTER TABLE `user_allowed_macs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_allowed_macs_user_id_mac_normalized_unique` (`user_id`,`mac_normalized`);

--
-- Indexes for table `validations`
--
ALTER TABLE `validations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `validations_intervention_id_foreign` (`intervention_id`),
  ADD KEY `validations_utilisateur_id_foreign` (`utilisateur_id`),
  ADD KEY `validations_demande_id_index` (`demande_id`);

--
-- Indexes for table `vehicules`
--
ALTER TABLE `vehicules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vehicules_immatriculation_index` (`immatriculation`),
  ADD KEY `vehicules_numero_chassis_index` (`numero_chassis`),
  ADD KEY `vehicules_client_id_foreign` (`client_id`),
  ADD KEY `vehicules_created_by_foreign` (`created_by`);

--
-- Indexes for table `workflow_affectations`
--
ALTER TABLE `workflow_affectations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `workflow_affectations_assigne_a_foreign` (`assigne_a`),
  ADD KEY `workflow_affectations_assigne_par_foreign` (`assigne_par`),
  ADD KEY `workflow_affectations_demande_id_statut_index` (`demande_id`,`statut`);

--
-- Indexes for table `workflow_configs`
--
ALTER TABLE `workflow_configs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `workflow_configs_type_demande_id_foreign` (`type_demande_id`),
  ADD KEY `workflow_configs_created_by_foreign` (`created_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `causes_rejet`
--
ALTER TABLE `causes_rejet`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chronotachygraphes`
--
ALTER TABLE `chronotachygraphes`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `chrono_marques`
--
ALTER TABLE `chrono_marques`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `chrono_marque_options`
--
ALTER TABLE `chrono_marque_options`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=157;

--
-- AUTO_INCREMENT for table `chrono_v_max_options`
--
ALTER TABLE `chrono_v_max_options`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `conditions_prealables`
--
ALTER TABLE `conditions_prealables`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `controle_disque`
--
ALTER TABLE `controle_disque`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `demandes`
--
ALTER TABLE `demandes`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `demande_types`
--
ALTER TABLE `demande_types`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `essais_metrologiques`
--
ALTER TABLE `essais_metrologiques`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `historique_demandes`
--
ALTER TABLE `historique_demandes`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=187;

--
-- AUTO_INCREMENT for table `interventions`
--
ALTER TABLE `interventions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=136;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `materiels_controle`
--
ALTER TABLE `materiels_controle`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `photos_documents`
--
ALTER TABLE `photos_documents`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `photos_vehicule`
--
ALTER TABLE `photos_vehicule`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `plombages_controle`
--
ALTER TABLE `plombages_controle`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `questions_controle`
--
ALTER TABLE `questions_controle`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `rejets_demande`
--
ALTER TABLE `rejets_demande`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `reponses_questions`
--
ALTER TABLE `reponses_questions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `test_1000m`
--
ALTER TABLE `test_1000m`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `user_allowed_macs`
--
ALTER TABLE `user_allowed_macs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `validations`
--
ALTER TABLE `validations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=148;

--
-- AUTO_INCREMENT for table `vehicules`
--
ALTER TABLE `vehicules`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `workflow_affectations`
--
ALTER TABLE `workflow_affectations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `workflow_configs`
--
ALTER TABLE `workflow_configs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `causes_rejet`
--
ALTER TABLE `causes_rejet`
  ADD CONSTRAINT `causes_rejet_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `chronotachygraphes`
--
ALTER TABLE `chronotachygraphes`
  ADD CONSTRAINT `chronotachygraphes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `chrono_marque_options`
--
ALTER TABLE `chrono_marque_options`
  ADD CONSTRAINT `chrono_marque_options_chrono_marque_id_foreign` FOREIGN KEY (`chrono_marque_id`) REFERENCES `chrono_marques` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `clients`
--
ALTER TABLE `clients`
  ADD CONSTRAINT `clients_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `clients_default_chronotachygraphe_id_foreign` FOREIGN KEY (`default_chronotachygraphe_id`) REFERENCES `chronotachygraphes` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `conditions_prealables`
--
ALTER TABLE `conditions_prealables`
  ADD CONSTRAINT `conditions_prealables_intervention_id_foreign` FOREIGN KEY (`intervention_id`) REFERENCES `interventions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `controle_disque`
--
ALTER TABLE `controle_disque`
  ADD CONSTRAINT `controle_disque_intervention_id_foreign` FOREIGN KEY (`intervention_id`) REFERENCES `interventions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `demandes`
--
ALTER TABLE `demandes`
  ADD CONSTRAINT `demandes_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `demandes_chronotachygraphe_id_foreign` FOREIGN KEY (`chronotachygraphe_id`) REFERENCES `chronotachygraphes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `demandes_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
  ADD CONSTRAINT `demandes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `demandes_signalement_reaffectation_par_foreign` FOREIGN KEY (`signalement_reaffectation_par`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `demandes_type_demande_id_foreign` FOREIGN KEY (`type_demande_id`) REFERENCES `demande_types` (`id`),
  ADD CONSTRAINT `demandes_vehicule_id_foreign` FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules` (`id`);

--
-- Constraints for table `essais_metrologiques`
--
ALTER TABLE `essais_metrologiques`
  ADD CONSTRAINT `essais_metrologiques_intervention_id_foreign` FOREIGN KEY (`intervention_id`) REFERENCES `interventions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `historique_demandes`
--
ALTER TABLE `historique_demandes`
  ADD CONSTRAINT `historique_demandes_demande_id_foreign` FOREIGN KEY (`demande_id`) REFERENCES `demandes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `historique_demandes_utilisateur_id_foreign` FOREIGN KEY (`utilisateur_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `interventions`
--
ALTER TABLE `interventions`
  ADD CONSTRAINT `interventions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `interventions_demande_id_foreign` FOREIGN KEY (`demande_id`) REFERENCES `demandes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `interventions_technicien_id_foreign` FOREIGN KEY (`technicien_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `materiels_controle`
--
ALTER TABLE `materiels_controle`
  ADD CONSTRAINT `materiels_controle_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `photos_documents`
--
ALTER TABLE `photos_documents`
  ADD CONSTRAINT `photos_documents_demande_id_foreign` FOREIGN KEY (`demande_id`) REFERENCES `demandes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `photos_documents_scan_par_foreign` FOREIGN KEY (`scan_par`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `photos_vehicule`
--
ALTER TABLE `photos_vehicule`
  ADD CONSTRAINT `photos_vehicule_intervention_id_foreign` FOREIGN KEY (`intervention_id`) REFERENCES `interventions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `photos_vehicule_prise_par_foreign` FOREIGN KEY (`prise_par`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `plombages_controle`
--
ALTER TABLE `plombages_controle`
  ADD CONSTRAINT `plombages_controle_intervention_id_foreign` FOREIGN KEY (`intervention_id`) REFERENCES `interventions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `questions_controle`
--
ALTER TABLE `questions_controle`
  ADD CONSTRAINT `questions_controle_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `rejets_demande`
--
ALTER TABLE `rejets_demande`
  ADD CONSTRAINT `rejets_demande_cause_id_foreign` FOREIGN KEY (`cause_id`) REFERENCES `causes_rejet` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `rejets_demande_demande_id_foreign` FOREIGN KEY (`demande_id`) REFERENCES `demandes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rejets_demande_rejete_par_foreign` FOREIGN KEY (`rejete_par`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `rejets_demande_workflow_affectation_id_foreign` FOREIGN KEY (`workflow_affectation_id`) REFERENCES `workflow_affectations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `reponses_questions`
--
ALTER TABLE `reponses_questions`
  ADD CONSTRAINT `reponses_questions_intervention_id_foreign` FOREIGN KEY (`intervention_id`) REFERENCES `interventions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reponses_questions_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions_controle` (`id`);

--
-- Constraints for table `test_1000m`
--
ALTER TABLE `test_1000m`
  ADD CONSTRAINT `test_1000m_intervention_id_foreign` FOREIGN KEY (`intervention_id`) REFERENCES `interventions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_allowed_macs`
--
ALTER TABLE `user_allowed_macs`
  ADD CONSTRAINT `user_allowed_macs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `validations`
--
ALTER TABLE `validations`
  ADD CONSTRAINT `validations_demande_id_foreign` FOREIGN KEY (`demande_id`) REFERENCES `demandes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `validations_intervention_id_foreign` FOREIGN KEY (`intervention_id`) REFERENCES `interventions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `validations_utilisateur_id_foreign` FOREIGN KEY (`utilisateur_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `vehicules`
--
ALTER TABLE `vehicules`
  ADD CONSTRAINT `vehicules_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
  ADD CONSTRAINT `vehicules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `workflow_affectations`
--
ALTER TABLE `workflow_affectations`
  ADD CONSTRAINT `workflow_affectations_assigne_a_foreign` FOREIGN KEY (`assigne_a`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `workflow_affectations_assigne_par_foreign` FOREIGN KEY (`assigne_par`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `workflow_affectations_demande_id_foreign` FOREIGN KEY (`demande_id`) REFERENCES `demandes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `workflow_configs`
--
ALTER TABLE `workflow_configs`
  ADD CONSTRAINT `workflow_configs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `workflow_configs_type_demande_id_foreign` FOREIGN KEY (`type_demande_id`) REFERENCES `demande_types` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
