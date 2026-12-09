-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Oct 29, 2026 at 09:50 AM
-- Server version: 8.4.7
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `siargao_beach_club`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
CREATE TABLE IF NOT EXISTS `admins` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password_hash`, `created_at`, `last_login_at`) VALUES
(1, 'Siargaobeachclub@gmail.com', '$2y$10$sgh5coLyhnbyh0a.IGWUhe9qN8DMNStFPy6DFq/UYE43lA4AAAJ5O', '2026-10-28 14:46:12', '2026-10-29 15:29:53');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `visit_date` date NOT NULL,
  `guests` smallint UNSIGNED NOT NULL,
  `event` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `vip_area` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `package` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `status` enum('new','confirmed','declined') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `admin_note` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `consent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bookings_status` (`status`,`visit_date`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `content_items`
--

DROP TABLE IF EXISTS `content_items`;
CREATE TABLE IF NOT EXISTS `content_items` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `collection` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data` json NOT NULL,
  `photo_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `source` enum('admin','public') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'admin',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_items_collection` (`collection`,`is_active`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `content_items`
--

INSERT INTO `content_items` (`id`, `collection`, `data`, `photo_file`, `is_active`, `source`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'faq', '{\"tag\": \"ENTRANCE FEE\", \"answer\": \"Entrance is free most nights. Special events like fire shows and guest DJ nights may carry a minimal door charge — we\'ll always post it on our socials ahead of the event. VIP table guests skip the door charge entirely.\", \"question\": \"Is there an entrance fee?\"}', NULL, 1, 'admin', 10, '2026-10-29 12:13:18', NULL),
(2, 'faq', '{\"tag\": \"DRESS CODE\", \"answer\": \"Beach casual is welcome, but we like to keep it stylish after dark. Sandals and slippers are fine — just skip swimwear-only outfits, wet clothes, and muddy footwear indoors.\", \"question\": \"What is your dress code policy?\"}', NULL, 1, 'admin', 20, '2026-10-29 12:13:18', NULL),
(3, 'faq', '{\"tag\": \"PAYMENT METHODS\", \"answer\": \"We accept cash (PHP), GCash, and major credit and debit cards at the bar and for table service. VIP reservation deposits can be paid via GCash or bank transfer. Signal may be patchy on the island, so we recommend bringing some cash as a backup.\", \"question\": \"What payment methods do you accept?\"}', NULL, 1, 'admin', 30, '2026-10-29 12:13:18', NULL),
(4, 'faq', '{\"tag\": \"AGE POLICY · 18+\", \"answer\": \"Siargao Beach Club is strictly 18+ after 8:00 PM — a valid government-issued ID (passport, driver\'s license, or national ID) is required at the door, no exceptions even with parental consent.\", \"question\": \"Is there an age requirement?\"}', NULL, 1, 'admin', 40, '2026-10-29 12:13:18', NULL),
(5, 'faq', '{\"tag\": \"TABLE MINIMUM SPEND\", \"answer\": \"Yes — VIP tables carry a minimum consumable spend by zone: Sunset Lounge ₱3,500 · Champagne Showers ₱6,500 · Island King ₱10,000. This covers your bottle service package and reserved seating for the night.\", \"question\": \"Is there a minimum spend for VIP tables?\"}', NULL, 1, 'admin', 50, '2026-10-29 12:13:18', NULL),
(6, 'faq', '{\"tag\": \"VIP RESERVATIONS\", \"answer\": \"A 50% deposit via GCash or bank transfer confirms your reservation date and table zone (DJ Booth, Stage Front, or Beachfront Lounge). Deposits are fully deductible from your final bill and non-refundable within 24 hours of your reservation date.\", \"question\": \"How do I confirm a VIP table booking?\"}', NULL, 1, 'admin', 60, '2026-10-29 12:13:18', NULL),
(7, 'faq', '{\"tag\": \"HOURS\", \"answer\": \"We\'re open daily from 4:00 PM to 2:00 AM. Kitchen and full bar service run until closing, with the dance floor and fire shows heating up after 9:00 PM.\", \"question\": \"What are your operating hours?\"}', NULL, 1, 'admin', 70, '2026-10-29 12:13:18', NULL),
(8, 'faq', '{\"tag\": \"LOCATION\", \"answer\": \"We\'re right at Cloud 9, along Tourism Road, Purok 3, General Luna, Siargao — about a 5-minute tuk-tuk ride from the Cloud 9 boardwalk. Look for the glowing palm-tree signage right on the beach.\", \"question\": \"Where are you located?\"}', NULL, 1, 'admin', 80, '2026-10-29 12:13:18', NULL),
(9, 'menu', '{\"name\": \"Moët & Chandon Champagne\", \"price\": \"₱4,500\", \"category\": \"Bottles\", \"description\": \"\"}', NULL, 1, 'admin', 10, '2026-10-29 12:13:18', NULL),
(10, 'menu', '{\"name\": \"Veuve Clicquot\", \"price\": \"₱6,800\", \"category\": \"Bottles\", \"description\": \"\"}', NULL, 1, 'admin', 20, '2026-10-29 12:13:18', NULL),
(11, 'menu', '{\"name\": \"Chivas Regal 12yr\", \"price\": \"₱3,200\", \"category\": \"Bottles\", \"description\": \"\"}', NULL, 1, 'admin', 30, '2026-10-29 12:13:18', NULL),
(12, 'menu', '{\"name\": \"Absolut Vodka\", \"price\": \"₱2,200\", \"category\": \"Bottles\", \"description\": \"\"}', NULL, 1, 'admin', 40, '2026-10-29 12:13:18', NULL),
(13, 'menu', '{\"name\": \"Jack Daniel\'s\", \"price\": \"₱2,500\", \"category\": \"Bottles\", \"description\": \"\"}', NULL, 1, 'admin', 50, '2026-10-29 12:13:18', NULL),
(14, 'menu', '{\"name\": \"Don Papa Rum\", \"price\": \"₱1,800\", \"category\": \"Bottles\", \"description\": \"\"}', NULL, 1, 'admin', 60, '2026-10-29 12:13:18', NULL),
(15, 'menu', '{\"name\": \"Siargao Sunset\", \"price\": \"₱280\", \"category\": \"Cocktails\", \"description\": \"\"}', NULL, 1, 'admin', 70, '2026-10-29 12:13:18', NULL),
(16, 'menu', '{\"name\": \"Cloud 9 Mule\", \"price\": \"₱260\", \"category\": \"Cocktails\", \"description\": \"\"}', NULL, 1, 'admin', 80, '2026-10-29 12:13:18', NULL),
(17, 'menu', '{\"name\": \"Firefly Mojito\", \"price\": \"₱250\", \"category\": \"Cocktails\", \"description\": \"\"}', NULL, 1, 'admin', 90, '2026-10-29 12:13:18', NULL),
(18, 'menu', '{\"name\": \"Beachfront Bloody Mary\", \"price\": \"₱270\", \"category\": \"Cocktails\", \"description\": \"\"}', NULL, 1, 'admin', 100, '2026-10-29 12:13:18', NULL),
(19, 'menu', '{\"name\": \"Tropical Painkiller\", \"price\": \"₱290\", \"category\": \"Cocktails\", \"description\": \"\"}', NULL, 1, 'admin', 110, '2026-10-29 12:13:18', NULL),
(20, 'menu', '{\"name\": \"San Miguel / Red Horse\", \"price\": \"₱90–100\", \"category\": \"Cocktails\", \"description\": \"\"}', NULL, 1, 'admin', 120, '2026-10-29 12:13:18', NULL),
(21, 'menu', '{\"name\": \"Buko Juice / Iced Tea\", \"price\": \"₱80–120\", \"category\": \"Cocktails\", \"description\": \"\"}', NULL, 1, 'admin', 190, '2026-10-29 12:13:18', '2026-10-29 12:21:53'),
(22, 'menu', '{\"name\": \"Grilled Seafood Platter\", \"price\": \"₱650\", \"category\": \"Food\", \"description\": \"\"}', NULL, 1, 'admin', 140, '2026-10-29 12:13:18', NULL),
(23, 'menu', '{\"name\": \"Kinilaw (Fish Ceviche)\", \"price\": \"₱320\", \"category\": \"Food\", \"description\": \"\"}', NULL, 1, 'admin', 150, '2026-10-29 12:13:18', NULL),
(24, 'menu', '{\"name\": \"Sizzling Sisig\", \"price\": \"₱280\", \"category\": \"Food\", \"description\": \"\"}', NULL, 1, 'admin', 160, '2026-10-29 12:13:18', NULL),
(25, 'menu', '{\"name\": \"Fresh Fruit Platter\", \"price\": \"₱220\", \"category\": \"Food\", \"description\": \"\"}', NULL, 1, 'admin', 170, '2026-10-29 12:13:18', NULL),
(26, 'menu', '{\"name\": \"Buko Pandan Dessert\", \"price\": \"₱150\", \"category\": \"Food\", \"description\": \"\"}', NULL, 1, 'admin', 180, '2026-10-29 12:13:18', NULL),
(27, 'reviews', '{\"name\": \"Mika R.\", \"rating\": \"5\", \"sample\": \"1\", \"comment\": \"The fire dancers had the entire beach on their feet — hands down one of the best nights of our whole Siargao trip. The energy was unreal!\", \"category\": \"Sunset Vibe\", \"location\": \"Manila\", \"verified\": \"1\", \"date_label\": \"Sep 2026\"}', NULL, 0, 'admin', 10, '2026-10-29 12:13:18', '2026-10-29 14:54:41'),
(28, 'reviews', '{\"name\": \"Jake T.\", \"rating\": \"5\", \"sample\": \"1\", \"comment\": \"Best DJs on the island, hands down. The energy at Cloud 9 every Friday night is unmatched — we didn\'t want to leave the dance floor.\", \"category\": \"DJ & Music\", \"location\": \"Australia\", \"verified\": \"1\", \"date_label\": \"Aug 2026\"}', NULL, 0, 'admin', 20, '2026-10-29 12:13:18', '2026-10-29 14:54:41'),
(29, 'reviews', '{\"name\": \"Anna L.\", \"rating\": \"5\", \"sample\": \"1\", \"comment\": \"Good vibes, great cocktails, and the crowd was insane on Foam Party night. Staff were super friendly too. Coming back for sure!\", \"category\": \"Cocktails\", \"location\": \"Cebu\", \"verified\": \"1\", \"date_label\": \"Aug 2026\"}', NULL, 0, 'admin', 30, '2026-10-29 12:13:18', '2026-10-29 14:54:41'),
(30, 'reviews', '{\"name\": \"Daniel K.\", \"rating\": \"4\", \"sample\": \"1\", \"comment\": \"Booked a VIP table for my birthday — bottle service was quick and the view of the beach was perfect. Gets packed after midnight, so come early.\", \"category\": \"VIP Table\", \"location\": \"Seoul\", \"verified\": \"1\", \"date_label\": \"Jul 2026\"}', NULL, 0, 'admin', 40, '2026-10-29 12:13:18', '2026-10-29 14:54:41'),
(31, 'albums', '{\"link\": \"https://facebook.com/siargaobeachclubph/photos_albums\", \"title\": \"Lunar Foam Party\", \"date_label\": \"08.29.2026\", \"photo_count\": \"108\"}', 'media/uploads/albums-31-20261029-154425-075543.jpg', 1, 'admin', 10, '2026-10-29 12:13:18', '2026-10-29 15:44:25'),
(32, 'albums', '{\"link\": \"https://facebook.com/siargaobeachclubph/photos_albums\", \"title\": \"Live Sessions x Full Moon\", \"date_label\": \"08.28.2026\", \"photo_count\": \"79\"}', 'media/albums/live-sessions-x-full-moon.jpg', 1, 'admin', 20, '2026-10-29 12:13:18', NULL),
(33, 'albums', '{\"link\": \"https://facebook.com/siargaobeachclubph/photos_albums\", \"title\": \"EDM Night x English Invasion\", \"date_label\": \"07.03.2026\", \"photo_count\": \"69\"}', 'media/albums/edm-night-x-english-invasion.jpg', 1, 'admin', 30, '2026-10-29 12:13:18', NULL),
(34, 'albums', '{\"link\": \"https://facebook.com/siargaobeachclubph/photos_albums\", \"title\": \"Neon Nocturne / Lunaris\", \"date_label\": \"06.27.2026\", \"photo_count\": \"131\"}', 'media/albums/neon-nocturne-lunaris.jpg', 1, 'admin', 40, '2026-10-29 12:13:18', NULL),
(35, 'albums', '{\"link\": \"https://facebook.com/siargaobeachclubph/photos_albums\", \"title\": \"Pride Party Special\", \"date_label\": \"06.13.2026\", \"photo_count\": \"157\"}', 'media/albums/pride-party-special.jpg', 1, 'admin', 50, '2026-10-29 12:13:18', NULL),
(36, 'albums', '{\"link\": \"https://facebook.com/siargaobeachclubph/photos_albums\", \"title\": \"Full Moon Foam Party\", \"date_label\": \"05.30.2026\", \"photo_count\": \"100\"}', 'media/albums/full-moon-foam-party.jpg', 1, 'admin', 60, '2026-10-29 12:13:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `djs`
--

DROP TABLE IF EXISTS `djs`;
CREATE TABLE IF NOT EXISTS `djs` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `genre` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `photo_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` smallint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `djs`
--

INSERT INTO `djs` (`id`, `name`, `genre`, `photo_file`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Open Decks', 'Acoustic Sessions', 'media/djs/open-decks.jpg', 1, 0, '2026-10-28 15:12:57', NULL),
(2, 'DJ Kalinaw', 'House / Deep House', 'media/djs/dj-kalinaw.jpg', 1, 1, '2026-10-28 15:12:57', NULL),
(3, 'Guest Selectors', 'Guest DJs', 'media/djs/guest-selectors.jpg', 1, 2, '2026-10-28 15:12:57', NULL),
(4, 'Resident Selectors', 'Club & Dance Classics', 'media/djs/resident-selectors.jpg', 1, 3, '2026-10-28 15:12:57', NULL),
(5, 'DJ Ignis', 'EDM / Fire Show Sets', 'media/djs/dj-ignis.jpg', 1, 4, '2026-10-28 15:12:57', NULL),
(6, 'DJ Marea', 'Tropical House', 'media/djs/dj-marea.jpg', 1, 5, '2026-10-28 15:12:57', NULL),
(7, 'DJ Solstice', 'Hip-Hop / R&B', 'media/djs/dj-solstice.jpg', 1, 6, '2026-10-28 15:12:57', NULL),
(8, 'DJ Habagat', 'Island Disco / Balearic', 'media/djs/dj-habagat.jpg', 1, 7, '2026-10-28 15:12:57', NULL),
(9, 'DJ Amihan', 'Nu-Disco / Funk', 'media/djs/dj-amihan.jpg', 1, 8, '2026-10-28 15:12:57', NULL),
(10, 'Selector Lunar', 'Melodic Techno', 'media/djs/selector-lunar.jpg', 1, 9, '2026-10-28 15:12:57', NULL),
(11, 'The Tide Collective', 'Afro House', 'media/djs/the-tide-collective.jpg', 1, 10, '2026-10-28 15:12:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `dj_sets`
--

DROP TABLE IF EXISTS `dj_sets`;
CREATE TABLE IF NOT EXISTS `dj_sets` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `dj_id` int UNSIGNED NOT NULL,
  `day_of_week` tinyint UNSIGNED NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `stage` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Main Stage',
  `note` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_sets_day` (`day_of_week`,`start_time`),
  KEY `fk_sets_dj` (`dj_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dj_sets`
--

INSERT INTO `dj_sets` (`id`, `dj_id`, `day_of_week`, `start_time`, `end_time`, `stage`, `note`) VALUES
(1, 1, 1, '21:00:00', '02:00:00', 'Main Stage', ''),
(2, 2, 2, '21:00:00', '02:00:00', 'Main Stage', ''),
(3, 3, 3, '21:00:00', '02:00:00', 'Main Stage', ''),
(4, 4, 4, '21:00:00', '02:00:00', 'Main Stage', ''),
(5, 5, 5, '21:00:00', '01:00:00', 'Main Stage', ''),
(6, 6, 6, '21:00:00', '02:00:00', 'Main Stage', ''),
(7, 7, 0, '21:00:00', '02:00:00', 'Main Stage', '');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempts_ip` (`ip_hash`,`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `media_slots`
--

DROP TABLE IF EXISTS `media_slots`;
CREATE TABLE IF NOT EXISTS `media_slots` (
  `id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `group_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('image','video') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'image',
  `width` smallint UNSIGNED DEFAULT NULL,
  `height` smallint UNSIGNED DEFAULT NULL,
  `fit` enum('cover','contain') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cover',
  `format` enum('jpg','png','mp4') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'jpg',
  `default_file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `current_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `focus` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `used_on` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `link_group` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` smallint UNSIGNED NOT NULL DEFAULT '0',
  `updated_at` datetime DEFAULT NULL,
  `updated_by` int UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_slots_admin` (`updated_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `media_slots`
--

INSERT INTO `media_slots` (`id`, `group_name`, `label`, `type`, `width`, `height`, `fit`, `format`, `default_file`, `current_file`, `focus`, `used_on`, `link_group`, `sort_order`, `updated_at`, `updated_by`) VALUES
('event-cards-foam-party', 'Shared · Upcoming Events cards (Homepage)', 'Foam Party (Tuesday)', 'image', 800, 1000, 'cover', 'jpg', 'media/event-cards-foam-party.jpg', NULL, NULL, 'Homepage', 'tuesday-foam-party', 47, NULL, NULL),
('event-cards-foam-party-2', 'Shared · Upcoming Events cards (Homepage)', 'Foam Party (Saturday)', 'image', 800, 1000, 'cover', 'jpg', 'media/event-cards-foam-party-2.jpg', NULL, NULL, 'Homepage', 'saturday-foam-party', 51, NULL, NULL),
('event-cards-ladies-night', 'Shared · Upcoming Events cards (Homepage)', 'Ladies Night', 'image', 800, 1000, 'cover', 'jpg', 'media/event-cards-ladies-night.jpg', NULL, NULL, 'Homepage', 'sunday-ladies-night', 52, NULL, NULL),
('event-cards-live-sessions', 'Shared · Upcoming Events cards (Homepage)', 'Live Sessions', 'image', 800, 1000, 'cover', 'jpg', 'media/event-cards-live-sessions.jpg', NULL, NULL, 'Homepage', 'friday-live-sessions', 50, NULL, NULL),
('event-cards-locals-night', 'Shared · Upcoming Events cards (Homepage)', 'Locals Night', 'image', 800, 1000, 'cover', 'jpg', 'media/event-cards-locals-night.jpg', NULL, NULL, 'Homepage', 'monday-locals-night', 46, NULL, NULL),
('event-cards-midweek', 'Shared · Upcoming Events cards (Homepage)', 'Midweek', 'image', 800, 1000, 'cover', 'jpg', 'media/event-cards-midweek.jpg', NULL, NULL, 'Homepage', 'wednesday-midweek', 48, NULL, NULL),
('event-cards-retrospect', 'Shared · Upcoming Events cards (Homepage)', 'Retrospect', 'image', 800, 1000, 'cover', 'jpg', 'media/event-cards-retrospect.jpg', NULL, NULL, 'Homepage', 'thursday-retrospect', 49, NULL, NULL),
('event-rows-foam-party', 'Shared · Upcoming Events list thumbnails', 'Foam Party (Tuesday)', 'image', 480, 360, 'cover', 'jpg', 'media/event-rows-foam-party.jpg', NULL, NULL, 'Upcoming Events', 'tuesday-foam-party', 54, NULL, NULL),
('event-rows-foam-party-2', 'Shared · Upcoming Events list thumbnails', 'Foam Party (Saturday)', 'image', 480, 360, 'cover', 'jpg', 'media/event-rows-foam-party-2.jpg', NULL, NULL, 'Upcoming Events', 'saturday-foam-party', 58, NULL, NULL),
('event-rows-ladies-night', 'Shared · Upcoming Events list thumbnails', 'Ladies Night', 'image', 480, 360, 'cover', 'jpg', 'media/event-rows-ladies-night.jpg', NULL, NULL, 'Upcoming Events', 'sunday-ladies-night', 59, NULL, NULL),
('event-rows-live-sessions', 'Shared · Upcoming Events list thumbnails', 'Live Sessions', 'image', 480, 360, 'cover', 'jpg', 'media/event-rows-live-sessions.jpg', NULL, NULL, 'Upcoming Events', 'friday-live-sessions', 57, NULL, NULL),
('event-rows-locals-night', 'Shared · Upcoming Events list thumbnails', 'Locals Night', 'image', 480, 360, 'cover', 'jpg', 'media/event-rows-locals-night.jpg', NULL, NULL, 'Upcoming Events', 'monday-locals-night', 53, NULL, NULL),
('event-rows-midweek', 'Shared · Upcoming Events list thumbnails', 'Midweek', 'image', 480, 360, 'cover', 'jpg', 'media/event-rows-midweek.jpg', NULL, NULL, 'Upcoming Events', 'wednesday-midweek', 55, NULL, NULL),
('event-rows-retrospect', 'Shared · Upcoming Events list thumbnails', 'Retrospect', 'image', 480, 360, 'cover', 'jpg', 'media/event-rows-retrospect.jpg', NULL, NULL, 'Upcoming Events', 'thursday-retrospect', 56, NULL, NULL),
('faq-banner', 'FAQ · Page banner', 'Page banner', 'image', 1920, 800, 'cover', 'jpg', 'media/faq-banner.jpg', NULL, NULL, 'FAQ', NULL, 2, NULL, NULL),
('gallery-banner', 'Photo Gallery · Page banner', 'Page banner', 'image', 1920, 800, 'cover', 'jpg', 'media/gallery-banner.jpg', NULL, NULL, 'Gallery', NULL, 3, '2026-10-29 15:44:35', 1),
('gallery-gallery-photo-1', 'Shared · Gallery albums & photos', 'Gallery photo 1', 'image', 1200, 1200, 'cover', 'jpg', 'media/gallery-gallery-photo-1.jpg', NULL, NULL, 'Gallery', NULL, 60, NULL, NULL),
('gallery-gallery-photo-2', 'Shared · Gallery albums & photos', 'Gallery photo 2', 'image', 1200, 1200, 'cover', 'jpg', 'media/gallery-gallery-photo-2.jpg', NULL, NULL, 'Gallery', NULL, 61, NULL, NULL),
('gallery-gallery-photo-3', 'Shared · Gallery albums & photos', 'Gallery photo 3', 'image', 1200, 1200, 'cover', 'jpg', 'media/gallery-gallery-photo-3.jpg', NULL, NULL, 'Gallery', NULL, 62, NULL, NULL),
('global-video-cover-image', 'Shared · Video popup', 'Cover image of the \"Watch Our Vibe\" popup video', 'image', 1920, 1080, 'cover', 'jpg', 'media/global-video-cover-image.jpg', NULL, NULL, 'All pages', 'video-cover', 75, NULL, NULL),
('guide-tiles-do', 'Shared · Guide tiles (Homepage + Guides)', 'Do', 'image', 1200, 750, 'cover', 'jpg', 'media/guide-tiles-do.jpg', NULL, NULL, 'Homepage, Guides', NULL, 63, NULL, NULL),
('guide-tiles-eat-and-drink', 'Shared · Guide tiles (Homepage + Guides)', 'Eat & Drink', 'image', 1200, 750, 'cover', 'jpg', 'media/guide-tiles-eat-and-drink.jpg', NULL, NULL, 'Homepage, Guides', NULL, 64, NULL, NULL),
('guide-tiles-getting-here', 'Shared · Guide tiles (Homepage + Guides)', 'Getting Here', 'image', 1200, 750, 'cover', 'jpg', 'media/guide-tiles-getting-here.jpg', NULL, NULL, 'Homepage, Guides', NULL, 66, NULL, NULL),
('guide-tiles-locations', 'Shared · Guide tiles (Homepage + Guides)', 'Locations', 'image', 1200, 750, 'cover', 'jpg', 'media/guide-tiles-locations.jpg', NULL, NULL, 'Homepage, Guides', NULL, 65, NULL, NULL),
('guide-tiles-party', 'Shared · Guide tiles (Homepage + Guides)', 'Party', 'image', 1200, 750, 'cover', 'jpg', 'media/guide-tiles-party.jpg', NULL, NULL, 'Homepage, Guides', NULL, 68, NULL, NULL),
('guide-tiles-see', 'Shared · Guide tiles (Homepage + Guides)', 'See', 'image', 1200, 750, 'cover', 'jpg', 'media/guide-tiles-see.jpg', NULL, NULL, 'Homepage, Guides', NULL, 67, NULL, NULL),
('guides-banner', 'Guides · Page banner', 'Page banner', 'image', 1920, 800, 'cover', 'jpg', 'media/guides-banner.jpg', NULL, NULL, 'Guides', NULL, 4, NULL, NULL),
('hero-video', 'Homepage · Hero', 'Hero video (also used in the \"Watch Our Vibe\" popup)', 'video', NULL, NULL, 'cover', 'mp4', 'media/hero-video.mp4', NULL, NULL, 'All pages', NULL, 1, '2026-10-29 15:39:24', 1),
('home-bands-and-firedancers', 'Homepage · Stats', 'Bands & Firedancers', 'image', 1200, 800, 'cover', 'jpg', 'media/home-bands-and-firedancers.jpg', NULL, NULL, 'Homepage', NULL, 18, NULL, NULL),
('home-beachfront-lounge', 'Homepage · The Venue', 'Beachfront Lounge', 'image', 900, 1200, 'cover', 'jpg', 'media/home-beachfront-lounge.jpg', NULL, NULL, 'Homepage', 'beachfront-lounge', 8, NULL, NULL),
('home-book-your-vip-table', 'Homepage · Welcome', 'Welcome photo (beside \"Welcome to SBC\")', 'image', 1200, 1000, 'cover', 'jpg', 'media/home-book-your-vip-table.jpg', NULL, NULL, 'Homepage', NULL, 12, NULL, NULL),
('home-foam-parties', 'Homepage · The Venue', 'Foam Parties', 'image', 900, 1200, 'cover', 'jpg', 'media/home-foam-parties.jpg', NULL, NULL, 'Homepage', 'foam-parties', 10, NULL, NULL),
('home-foam-parties-weekly', 'Homepage · Stats', 'Foam Parties Weekly', 'image', 1200, 800, 'cover', 'jpg', 'media/home-foam-parties-weekly.jpg', NULL, NULL, 'Homepage', 'foam-parties', 16, NULL, NULL),
('home-foam-party', 'Homepage · Specials', 'Foam Party', 'image', 800, 1000, 'cover', 'jpg', 'media/home-foam-party.jpg', NULL, NULL, 'Homepage', 'tuesday-foam-party', 20, NULL, NULL),
('home-food-and-drinks', 'Homepage · The Venue', 'Food & Drinks', 'image', 900, 1200, 'cover', 'jpg', 'media/home-food-and-drinks.jpg', NULL, NULL, 'Homepage', NULL, 11, NULL, NULL),
('home-happy-hour', 'Homepage · Specials', 'Happy Hour', 'image', 800, 1000, 'cover', 'jpg', 'media/home-happy-hour.jpg', NULL, NULL, 'Homepage', 'happy-hour', 19, NULL, NULL),
('home-ladies-night', 'Homepage · Specials', 'Ladies Night', 'image', 800, 1000, 'cover', 'jpg', 'media/home-ladies-night.jpg', NULL, NULL, 'Homepage', 'sunday-ladies-night', 22, NULL, NULL),
('home-locals-night', 'Homepage · Specials', 'Locals Night', 'image', 800, 1000, 'cover', 'jpg', 'media/home-locals-night.jpg', NULL, NULL, 'Homepage', 'monday-locals-night', 21, NULL, NULL),
('home-midweek', 'Homepage · Specials', 'Midweek', 'image', 800, 1000, 'cover', 'jpg', 'media/home-midweek.jpg', NULL, NULL, 'Homepage', 'wednesday-midweek', 23, NULL, NULL),
('home-party-nights-a-week', 'Homepage · Stats', 'Party Nights a Week', 'image', 1200, 800, 'cover', 'jpg', 'media/home-party-nights-a-week.jpg', NULL, NULL, 'Homepage', NULL, 13, NULL, NULL),
('home-red-bar-after-party', 'Homepage · The Venue', 'Red Bar After Party', 'image', 900, 1200, 'cover', 'jpg', 'media/home-red-bar-after-party.jpg', NULL, NULL, 'Homepage', 'red-bar', 7, '2026-10-29 14:47:27', 1),
('home-resident-djs-and-acts', 'Homepage · Stats', 'Resident DJs & Acts', 'image', 1200, 800, 'cover', 'jpg', 'media/home-resident-djs-and-acts.jpg', NULL, NULL, 'Homepage', NULL, 17, NULL, NULL),
('home-sbc-main-stage', 'Homepage · The Venue', 'Main Stage', 'image', 900, 1200, 'cover', 'jpg', 'media/home-sbc-main-stage.jpg', NULL, NULL, 'Homepage', 'main-stage', 6, '2026-10-29 14:47:25', 1),
('home-stages', 'Homepage · Stats', 'Stages', 'image', 1200, 800, 'cover', 'jpg', 'media/home-stages.jpg', NULL, NULL, 'Homepage', NULL, 14, NULL, NULL),
('home-video-cover-image', 'Homepage · Hero', 'Cover image shown while the hero video loads', 'image', 1920, 1080, 'cover', 'jpg', 'media/home-video-cover-image.jpg', NULL, NULL, 'All pages', 'video-cover', 5, NULL, NULL),
('home-vip-bottle-packages', 'Homepage · Specials', 'VIP Bottle Packages', 'image', 800, 1000, 'cover', 'jpg', 'media/home-vip-bottle-packages.jpg', NULL, NULL, 'Homepage', NULL, 24, NULL, NULL),
('home-vip-tables', 'Homepage · The Venue', 'VIP Tables', 'image', 900, 1200, 'cover', 'jpg', 'media/home-vip-tables.jpg', NULL, NULL, 'Homepage', NULL, 9, NULL, NULL),
('home-vip-zones', 'Homepage · Stats', 'VIP Zones', 'image', 1200, 800, 'cover', 'jpg', 'media/home-vip-zones.jpg', NULL, NULL, 'Homepage', NULL, 15, NULL, NULL),
('location-banner', 'Location · Page banner', 'Page banner', 'image', 1920, 800, 'cover', 'jpg', 'media/location-banner.jpg', NULL, NULL, 'Location', NULL, 25, NULL, NULL),
('logo', 'Site-wide · Logo', 'Logo (header, footer & browser tab)', 'image', 512, 512, 'contain', 'png', 'media/logo.png', NULL, NULL, 'All pages', NULL, 0, NULL, NULL),
('menus-banner', 'Food & Drink Menus · Page banner', 'Page banner', 'image', 1920, 800, 'cover', 'jpg', 'media/menus-banner.jpg', NULL, NULL, 'Menus', NULL, 26, NULL, NULL),
('private-bookings-banner', 'Private Bookings · Page banner', 'Page banner', 'image', 1920, 800, 'cover', 'jpg', 'media/private-bookings-banner.jpg', NULL, NULL, 'Private Bookings', NULL, 27, NULL, NULL),
('private-bookings-beachfront-lounge-toes-in-the-s', 'Private Bookings · VIP Zones', 'Beachfront Lounge', 'image', 900, 1200, 'cover', 'jpg', 'media/private-bookings-beachfront-lounge-toes-in-the-s.jpg', NULL, NULL, 'Private Bookings', 'beachfront-lounge', 30, NULL, NULL),
('private-bookings-dj-booth-vip-front-row-to-the-d', 'Private Bookings · VIP Zones', 'DJ Booth VIP', 'image', 900, 1200, 'cover', 'jpg', 'media/private-bookings-dj-booth-vip-front-row-to-the-d.jpg', NULL, NULL, 'Private Bookings', 'dj-booth-vip', 28, NULL, NULL),
('private-bookings-stage-front-best-view-of-live-s', 'Private Bookings · VIP Zones', 'Stage Front', 'image', 900, 1200, 'cover', 'jpg', 'media/private-bookings-stage-front-best-view-of-live-s.jpg', NULL, NULL, 'Private Bookings', 'stage-front', 29, '2026-10-29 15:38:54', 1),
('resident-djs-banner', 'Resident DJs · Page banner', 'Page banner', 'image', 1920, 800, 'cover', 'jpg', 'media/resident-djs-banner.jpg', NULL, NULL, 'Resident DJs', NULL, 31, NULL, NULL),
('reviews-banner', 'Guest Reviews · Page banner', 'Page banner', 'image', 1920, 800, 'cover', 'jpg', 'media/reviews-banner.jpg', NULL, NULL, 'Reviews', NULL, 32, NULL, NULL),
('social-social-tile-1', 'Shared · Social feed tiles', 'Social tile 1', 'image', 800, 800, 'cover', 'jpg', 'media/social-social-tile-1.jpg', NULL, NULL, 'Gallery', NULL, 69, NULL, NULL),
('social-social-tile-2', 'Shared · Social feed tiles', 'Social tile 2', 'image', 800, 800, 'cover', 'jpg', 'media/social-social-tile-2.jpg', NULL, NULL, 'Gallery', NULL, 70, NULL, NULL),
('social-social-tile-3', 'Shared · Social feed tiles', 'Social tile 3', 'image', 800, 800, 'cover', 'jpg', 'media/social-social-tile-3.jpg', NULL, NULL, 'Gallery', NULL, 71, NULL, NULL),
('social-social-tile-4', 'Shared · Social feed tiles', 'Social tile 4', 'image', 800, 800, 'cover', 'jpg', 'media/social-social-tile-4.jpg', NULL, NULL, 'Gallery', NULL, 72, NULL, NULL),
('social-social-tile-5', 'Shared · Social feed tiles', 'Social tile 5', 'image', 800, 800, 'cover', 'jpg', 'media/social-social-tile-5.jpg', NULL, NULL, 'Gallery', NULL, 73, NULL, NULL),
('social-social-tile-6', 'Shared · Social feed tiles', 'Social tile 6', 'image', 800, 800, 'cover', 'jpg', 'media/social-social-tile-6.jpg', NULL, NULL, 'Gallery', NULL, 74, NULL, NULL),
('specials-banner', 'Specials · Page banner', 'Page banner', 'image', 1920, 800, 'cover', 'jpg', 'media/specials-banner.jpg', NULL, NULL, 'Specials', NULL, 33, NULL, NULL),
('specials-foam-party', 'Specials', 'Foam Party', 'image', 1200, 900, 'cover', 'jpg', 'media/specials-foam-party.jpg', NULL, NULL, 'Specials', 'tuesday-foam-party', 35, NULL, NULL),
('specials-happy-hour', 'Specials', 'Happy Hour', 'image', 1200, 900, 'cover', 'jpg', 'media/specials-happy-hour.jpg', NULL, NULL, 'Specials', 'happy-hour', 34, NULL, NULL),
('specials-ladies-night', 'Specials', 'Ladies Night', 'image', 1200, 900, 'cover', 'jpg', 'media/specials-ladies-night.jpg', NULL, NULL, 'Specials', 'sunday-ladies-night', 38, NULL, NULL),
('specials-locals-night', 'Specials', 'Locals Night', 'image', 1200, 900, 'cover', 'jpg', 'media/specials-locals-night.jpg', NULL, NULL, 'Specials', 'monday-locals-night', 36, NULL, NULL),
('specials-midweek', 'Specials', 'Midweek', 'image', 1200, 900, 'cover', 'jpg', 'media/specials-midweek.jpg', NULL, NULL, 'Specials', 'wednesday-midweek', 37, NULL, NULL),
('upcoming-events-banner', 'Upcoming Events · Page banner', 'Page banner', 'image', 1920, 800, 'cover', 'jpg', 'media/upcoming-events-banner.jpg', NULL, NULL, 'Upcoming Events', NULL, 39, NULL, NULL),
('venue-banner', 'The Venue · Page banner', 'Page banner', 'image', 1920, 800, 'cover', 'jpg', 'media/venue-banner.jpg', NULL, NULL, 'The Venue', NULL, 40, '2026-10-29 15:37:44', 1),
('venue-beachfront-lounge', 'The Venue', 'Beachfront Lounge', 'image', 1200, 900, 'cover', 'jpg', 'media/venue-beachfront-lounge.jpg', NULL, NULL, 'The Venue', 'beachfront-lounge', 43, NULL, NULL),
('venue-dj-booth-vip', 'The Venue', 'DJ Booth VIP', 'image', 1200, 900, 'cover', 'jpg', 'media/venue-dj-booth-vip.jpg', NULL, NULL, 'The Venue', 'dj-booth-vip', 44, NULL, NULL),
('venue-main-stage', 'The Venue', 'Main Stage', 'image', 1200, 900, 'cover', 'jpg', 'media/venue-main-stage.jpg', NULL, NULL, 'The Venue', 'main-stage', 41, '2026-10-29 13:59:31', 1),
('venue-red-bar', 'The Venue', 'Red Bar', 'image', 1200, 900, 'cover', 'jpg', 'media/venue-red-bar.jpg', NULL, NULL, 'The Venue', 'red-bar', 42, '2026-10-29 13:59:30', 1),
('venue-stage-front', 'The Venue', 'Stage Front', 'image', 1200, 900, 'cover', 'jpg', 'media/venue-stage-front.jpg', NULL, NULL, 'The Venue', 'stage-front', 45, '2026-10-29 15:38:30', 1);

-- --------------------------------------------------------

--
-- Table structure for table `media_uploads`
--

DROP TABLE IF EXISTS `media_uploads`;
CREATE TABLE IF NOT EXISTS `media_uploads` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `slot_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `focus` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bytes` int UNSIGNED NOT NULL,
  `uploaded_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_uploads_slot` (`slot_id`,`created_at`),
  KEY `fk_uploads_admin` (`uploaded_by`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `media_uploads`
--

INSERT INTO `media_uploads` (`id`, `slot_id`, `file_path`, `focus`, `original_name`, `bytes`, `uploaded_by`, `created_at`) VALUES
(3, 'venue-main-stage', 'media/uploads/venue-main-stage-20261028-145118-6a529d.jpg', NULL, '345334.png', 154971, 1, '2026-10-28 14:51:18'),
(7, 'venue-main-stage', 'media/uploads/venue-main-stage-20261029-135848-78b261.jpg', NULL, 'photo_2026-10-29_13-48-47 (2).jpg', 161279, 1, '2026-10-29 13:58:49'),
(8, 'home-sbc-main-stage', 'media/uploads/home-sbc-main-stage-20261029-135849-b2cb44.jpg', NULL, 'photo_2026-10-29_13-48-47 (2).jpg', 166349, 1, '2026-10-29 13:58:49'),
(9, 'venue-red-bar', 'media/uploads/venue-red-bar-20261029-135907-86a139.jpg', NULL, 'photo_2026-10-29_13-48-45.jpg', 177856, 1, '2026-10-29 13:59:08'),
(10, 'home-red-bar-after-party', 'media/uploads/home-red-bar-after-party-20261029-135907-9c897a.jpg', NULL, 'photo_2026-10-29_13-48-45.jpg', 172036, 1, '2026-10-29 13:59:08'),
(11, 'venue-banner', 'media/uploads/venue-banner-20261029-153726-b97bc6.jpg', NULL, 'BAGTIK MOSERBISYO LOGO.png', 119757, 1, '2026-10-29 15:37:26'),
(12, 'venue-stage-front', 'media/uploads/venue-stage-front-20261029-153813-ba35cc.jpg', NULL, 'BAGTIK MOSERBISYO LOGO.png', 85964, 1, '2026-10-29 15:38:13'),
(13, 'private-bookings-stage-front-best-view-of-live-s', 'media/uploads/private-bookings-stage-front-best-view-of-live-s-20261029-153813-bd1bfa.jpg', NULL, 'BAGTIK MOSERBISYO LOGO.png', 72271, 1, '2026-10-29 15:38:13'),
(14, 'venue-stage-front', 'media/uploads/venue-stage-front-20261029-153825-3b876a.jpg', NULL, 'BAGTIK MOSERBISYO LOGO.png', 85964, 1, '2026-10-29 15:38:26'),
(15, 'private-bookings-stage-front-best-view-of-live-s', 'media/uploads/private-bookings-stage-front-best-view-of-live-s-20261029-153825-9e74f4.jpg', NULL, 'BAGTIK MOSERBISYO LOGO.png', 72271, 1, '2026-10-29 15:38:26'),
(16, 'hero-video', 'media/uploads/hero-video-20261029-153906-251fcf.mp4', NULL, '12314.mp4', 8449600, 1, '2026-10-29 15:39:06'),
(17, 'hero-video', 'media/uploads/hero-video-20261029-153917-f32e14.mp4', NULL, 'AIME ESPAÑOLA.mp4', 22461435, 1, '2026-10-29 15:39:17'),
(18, 'gallery-banner', 'media/uploads/gallery-banner-20261029-154003-3b1708.jpg', NULL, 'bagtiksurfer.png', 138884, 1, '2026-10-29 15:40:04');

-- --------------------------------------------------------

--
-- Table structure for table `public_submissions`
--

DROP TABLE IF EXISTS `public_submissions`;
CREATE TABLE IF NOT EXISTS `public_submissions` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `form` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_public_ip` (`ip_hash`,`form`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `public_submissions`
--

INSERT INTO `public_submissions` (`id`, `ip_hash`, `form`, `created_at`) VALUES
(8, 'eff8e7ca506627fe15dda5e0e512fcaad70b6d520f37cc76597fdb4f2d83a1a3', 'booking', '2026-10-29 15:02:21'),
(10, 'eff8e7ca506627fe15dda5e0e512fcaad70b6d520f37cc76597fdb4f2d83a1a3', 'review', '2026-10-29 15:02:42'),
(9, 'eff8e7ca506627fe15dda5e0e512fcaad70b6d520f37cc76597fdb4f2d83a1a3', 'subscribe', '2026-10-29 15:02:21');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
CREATE TABLE IF NOT EXISTS `settings` (
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`name`, `value`) VALUES
('site.social.instagram', 'https://instagram.com/siargaobeachclubph'),
('slots_hash', '096eb5c4810fb73ab005d91eab9f7f4189daa403');

-- --------------------------------------------------------

--
-- Table structure for table `site_texts`
--

DROP TABLE IF EXISTS `site_texts`;
CREATE TABLE IF NOT EXISTS `site_texts` (
  `text_key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`text_key`),
  KEY `fk_texts_admin` (`updated_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscribers`
--

DROP TABLE IF EXISTS `subscribers`;
CREATE TABLE IF NOT EXISTS `subscribers` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `consent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `dj_sets`
--
ALTER TABLE `dj_sets`
  ADD CONSTRAINT `fk_sets_dj` FOREIGN KEY (`dj_id`) REFERENCES `djs` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `media_slots`
--
ALTER TABLE `media_slots`
  ADD CONSTRAINT `fk_slots_admin` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `media_uploads`
--
ALTER TABLE `media_uploads`
  ADD CONSTRAINT `fk_uploads_admin` FOREIGN KEY (`uploaded_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_uploads_slot` FOREIGN KEY (`slot_id`) REFERENCES `media_slots` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `site_texts`
--
ALTER TABLE `site_texts`
  ADD CONSTRAINT `fk_texts_admin` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
