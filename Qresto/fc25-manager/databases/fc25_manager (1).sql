-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 21, 2026 at 06:26 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `fc25_manager`
--

-- --------------------------------------------------------

--
-- Table structure for table `career_saves`
--

CREATE TABLE `career_saves` (
  `save_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `club_id` int(11) NOT NULL,
  `save_name` varchar(100) NOT NULL,
  `season` varchar(20) DEFAULT '2024/25',
  `save_type` enum('club','national_team') DEFAULT 'club',
  `transfer_budget` decimal(12,2) DEFAULT 0.00,
  `wage_budget` decimal(12,2) DEFAULT 0.00,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `career_saves`
--

INSERT INTO `career_saves` (`save_id`, `user_id`, `club_id`, `save_name`, `season`, `save_type`, `transfer_budget`, `wage_budget`, `is_active`, `created_at`) VALUES
(5, 2, 21, 'My Career', '2024/25', 'club', 0.00, 0.00, 1, '2026-01-18 10:25:12'),
(6, 3, 36, 'Maro&#039;s', '2024/25', 'club', 0.00, 0.00, 1, '2026-01-18 12:25:28');

-- --------------------------------------------------------

--
-- Table structure for table `clubs`
--

CREATE TABLE `clubs` (
  `club_id` int(11) NOT NULL,
  `league_id` int(11) NOT NULL,
  `club_name` varchar(100) NOT NULL,
  `primary_color` varchar(7) NOT NULL,
  `secondary_color` varchar(7) NOT NULL,
  `stadium_name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clubs`
--

INSERT INTO `clubs` (`club_id`, `league_id`, `club_name`, `primary_color`, `secondary_color`, `stadium_name`) VALUES
(1, 1, 'Manchester City', '#6CABDD', '#1C2C5B', 'Etihad Stadium'),
(2, 1, 'Arsenal', '#EF0107', '#FFFFFF', 'Emirates Stadium'),
(3, 1, 'Liverpool', '#C8102E', '#00B2A9', 'Anfield'),
(4, 1, 'Manchester United', '#DA291C', '#FBE122', 'Old Trafford'),
(5, 1, 'Chelsea', '#034694', '#FFFFFF', 'Stamford Bridge'),
(6, 1, 'Tottenham Hotspur', '#132257', '#FFFFFF', 'Tottenham Hotspur Stadium'),
(7, 1, 'Newcastle United', '#241F20', '#FFFFFF', 'St James Park'),
(8, 1, 'Brighton', '#0057B8', '#FFCD00', 'Amex Stadium'),
(9, 1, 'Aston Villa', '#95BFE5', '#670E36', 'Villa Park'),
(10, 1, 'West Ham United', '#7A263A', '#1BB1E7', 'London Stadium'),
(11, 1, 'Fulham', '#FFFFFF', '#000000', 'Craven Cottage'),
(12, 1, 'Brentford', '#D20000', '#FBB800', 'Gtech Community Stadium'),
(13, 1, 'Crystal Palace', '#1B458F', '#C4122E', 'Selhurst Park'),
(14, 1, 'Everton', '#003399', '#FFFFFF', 'Goodison Park'),
(15, 1, 'Nottingham Forest', '#DD0000', '#FFFFFF', 'City Ground'),
(16, 1, 'Wolverhampton', '#FDB913', '#231F20', 'Molineux Stadium'),
(17, 1, 'Bournemouth', '#DA291C', '#000000', 'Vitality Stadium'),
(18, 1, 'Leicester City', '#003090', '#FDBE11', 'King Power Stadium'),
(19, 1, 'Southampton', '#D71920', '#130C0E', 'St Marys Stadium'),
(20, 1, 'Leeds United', '#FFCD00', '#1D428A', 'Elland Road'),
(21, 2, 'Real Madrid', '#FFFFFF', '#00529F', 'Santiago Bernabéu'),
(22, 2, 'Barcelona', '#A50044', '#004D98', 'Camp Nou'),
(23, 2, 'Atlético Madrid', '#CB3524', '#1b3a77', 'Wanda Metropolitano'),
(24, 2, 'Sevilla', '#FFFFFF', '#F43333', 'Ramón Sánchez Pizjuán'),
(25, 2, 'Real Betis', '#00954C', '#FFFFFF', 'Benito Villamarín'),
(26, 2, 'Real Sociedad', '#0A3A82', '#FFFFFF', 'Anoeta'),
(27, 2, 'Villarreal', '#FFE667', '#004A9C', 'Estadio de la Cerámica'),
(28, 2, 'Athletic Bilbao', '#EE2523', '#FFFFFF', 'San Mamés'),
(29, 2, 'Valencia', '#EE3524', '#000000', 'Mestalla'),
(30, 2, 'Getafe', '#005999', '#C41230', 'Coliseum Alfonso Pérez'),
(31, 2, 'Osasuna', '#C3122E', '#1A1A1A', 'El Sadar'),
(32, 2, 'Celta Vigo', '#87CEEB', '#FFFFFF', 'Balaídos'),
(33, 2, 'Rayo Vallecano', '#FFFFFF', '#E4002B', 'Campo de Fútbol de Vallecas'),
(34, 2, 'Mallorca', '#E20613', '#000000', 'Son Moix'),
(35, 2, 'Girona', '#CC0000', '#FFFFFF', 'Montilivi'),
(36, 2, 'Las Palmas', '#FFD700', '#0057B8', 'Gran Canaria'),
(37, 2, 'Alavés', '#0064A0', '#FFFFFF', 'Mendizorroza'),
(38, 2, 'Granada', '#C8102E', '#FFFFFF', 'Nuevo Los Cármenes'),
(39, 2, 'Cádiz', '#FFD700', '#003087', 'Nuevo Mirandilla'),
(40, 2, 'Almería', '#EE2737', '#FFFFFF', 'Power Horse Stadium'),
(41, 3, 'Inter Milan', '#0068A8', '#000000', 'San Siro'),
(42, 3, 'AC Milan', '#FB090B', '#000000', 'San Siro'),
(43, 3, 'Juventus', '#000000', '#FFFFFF', 'Allianz Stadium'),
(44, 3, 'Napoli', '#027EB5', '#FFFFFF', 'Diego Armando Maradona'),
(45, 3, 'Roma', '#8B0304', '#F6BA3F', 'Stadio Olimpico'),
(46, 3, 'Lazio', '#87CEEB', '#FFFFFF', 'Stadio Olimpico'),
(47, 3, 'Atalanta', '#1A1A1A', '#0066CC', 'Gewiss Stadium'),
(48, 3, 'Fiorentina', '#56247F', '#FFFFFF', 'Artemio Franchi'),
(49, 3, 'Bologna', '#002E62', '#BE0E1A', 'Renato DallAra'),
(50, 3, 'Torino', '#8B1A05', '#FFFFFF', 'Stadio Olimpico Grande Torino'),
(51, 3, 'Monza', '#E20E18', '#FFFFFF', 'U-Power Stadium'),
(52, 3, 'Udinese', '#000000', '#FFFFFF', 'Dacia Arena'),
(53, 3, 'Sassuolo', '#009B4D', '#000000', 'Mapei Stadium'),
(54, 3, 'Empoli', '#0066CC', '#FFFFFF', 'Carlo Castellani'),
(55, 3, 'Lecce', '#FFD700', '#E30613', 'Via del Mare'),
(56, 3, 'Hellas Verona', '#0066CC', '#FFD700', 'Marcantonio Bentegodi'),
(57, 3, 'Cagliari', '#B9002E', '#003B80', 'Sardegna Arena'),
(58, 3, 'Salernitana', '#70193D', '#FFFFFF', 'Arechi'),
(59, 3, 'Frosinone', '#FFD700', '#003087', 'Benito Stirpe'),
(60, 3, 'Genoa', '#9B2423', '#002E62', 'Luigi Ferraris'),
(61, 4, 'Bayern Munich', '#DC052D', '#0066B2', 'Allianz Arena'),
(62, 4, 'Borussia Dortmund', '#FDE100', '#000000', 'Signal Iduna Park'),
(63, 4, 'RB Leipzig', '#DD0741', '#FFFFFF', 'Red Bull Arena'),
(64, 4, 'Bayer Leverkusen', '#E32221', '#000000', 'BayArena'),
(65, 4, 'Eintracht Frankfurt', '#E1000F', '#FFFFFF', 'Deutsche Bank Park'),
(66, 4, 'Union Berlin', '#EB1923', '#F7D616', 'Stadion An der Alten Försterei'),
(67, 4, 'Borussia Mönchengladbach', '#000000', '#FFFFFF', 'Borussia-Park'),
(68, 4, 'Freiburg', '#E30613', '#FFFFFF', 'Europa-Park Stadion'),
(69, 4, 'VfL Wolfsburg', '#65B32E', '#FFFFFF', 'Volkswagen Arena'),
(70, 4, 'Hoffenheim', '#1961B5', '#FFFFFF', 'PreZero Arena'),
(71, 4, 'Mainz 05', '#C3011E', '#FFFFFF', 'MEWA Arena'),
(72, 4, 'FC Köln', '#ED1C24', '#FFFFFF', 'RheinEnergieStadion'),
(73, 4, 'Werder Bremen', '#1D9053', '#FFFFFF', 'Weserstadion'),
(74, 4, 'VfB Stuttgart', '#E32219', '#FFFFFF', 'Mercedes-Benz Arena'),
(75, 4, 'FC Augsburg', '#BA3733', '#FFFFFF', 'WWK Arena'),
(76, 4, 'Hertha Berlin', '#005CA9', '#FFFFFF', 'Olympiastadion'),
(77, 4, 'VfL Bochum', '#005CA9', '#FFFFFF', 'Vonovia Ruhrstadion'),
(78, 4, 'Schalke 04', '#004D9D', '#FFFFFF', 'Veltins-Arena'),
(79, 5, 'Paris Saint-Germain', '#004170', '#DA020E', 'Parc des Princes'),
(80, 5, 'Marseille', '#2FAEE0', '#FFFFFF', 'Orange Vélodrome'),
(81, 5, 'Monaco', '#E21F26', '#FFFFFF', 'Stade Louis II'),
(82, 5, 'Lyon', '#DA020E', '#004170', 'Groupama Stadium'),
(83, 5, 'Lille', '#ED1C24', '#FFFFFF', 'Stade Pierre-Mauroy'),
(84, 5, 'Rennes', '#E13227', '#000000', 'Roazhon Park'),
(85, 5, 'Nice', '#ED1C24', '#000000', 'Allianz Riviera'),
(86, 5, 'Lens', '#FFD204', '#C8102E', 'Stade Bollaert-Delelis'),
(87, 5, 'Montpellier', '#F47920', '#003087', 'Stade de la Mosson'),
(88, 5, 'Strasbourg', '#0066B2', '#FFFFFF', 'Stade de la Meinau'),
(89, 5, 'Nantes', '#FFD500', '#00A650', 'Stade de la Beaujoire'),
(90, 5, 'Reims', '#DA020E', '#FFFFFF', 'Stade Auguste-Delaune'),
(91, 5, 'Toulouse', '#371C56', '#FFFFFF', 'Stadium de Toulouse'),
(92, 5, 'Brest', '#E2001A', '#FFFFFF', 'Stade Francis-Le Blé'),
(93, 5, 'Le Havre', '#87CEEB', '#003087', 'Stade Océane'),
(94, 5, 'Clermont', '#8B1A05', '#003087', 'Stade Gabriel Montpied'),
(95, 5, 'Lorient', '#FF6600', '#000000', 'Stade du Moustoir'),
(96, 5, 'Auxerre', '#003087', '#FFFFFF', 'Stade de lAbbé-Deschamps');

-- --------------------------------------------------------

--
-- Table structure for table `competitions`
--

CREATE TABLE `competitions` (
  `competition_id` int(11) NOT NULL,
  `league_id` int(11) NOT NULL,
  `competition_name` varchar(100) NOT NULL,
  `competition_type` enum('league','domestic_cup','continental') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `competitions`
--

INSERT INTO `competitions` (`competition_id`, `league_id`, `competition_name`, `competition_type`) VALUES
(1, 1, 'Premier League', 'league'),
(2, 1, 'FA Cup', 'domestic_cup'),
(3, 1, 'EFL Cup', 'domestic_cup'),
(4, 1, 'UEFA Champions League', 'continental'),
(5, 1, 'UEFA Europa League', 'continental'),
(6, 1, 'UEFA Conference League', 'continental'),
(7, 2, 'La Liga', 'league'),
(8, 2, 'Copa del Rey', 'domestic_cup'),
(9, 2, 'Supercopa de España', 'domestic_cup'),
(10, 2, 'UEFA Champions League', 'continental'),
(11, 2, 'UEFA Europa League', 'continental'),
(12, 2, 'UEFA Conference League', 'continental'),
(13, 3, 'Serie A', 'league'),
(14, 3, 'Coppa Italia', 'domestic_cup'),
(15, 3, 'Supercoppa Italiana', 'domestic_cup'),
(16, 3, 'UEFA Champions League', 'continental'),
(17, 3, 'UEFA Europa League', 'continental'),
(18, 3, 'UEFA Conference League', 'continental'),
(19, 4, 'Bundesliga', 'league'),
(20, 4, 'DFB-Pokal', 'domestic_cup'),
(21, 4, 'DFL-Supercup', 'domestic_cup'),
(22, 4, 'UEFA Champions League', 'continental'),
(23, 4, 'UEFA Europa League', 'continental'),
(24, 4, 'UEFA Conference League', 'continental'),
(25, 5, 'Ligue 1', 'league'),
(26, 5, 'Coupe de France', 'domestic_cup'),
(27, 5, 'Coupe de la Ligue', 'domestic_cup'),
(28, 5, 'UEFA Champions League', 'continental'),
(29, 5, 'UEFA Europa League', 'continental'),
(30, 5, 'UEFA Conference League', 'continental');

-- --------------------------------------------------------

--
-- Table structure for table `leagues`
--

CREATE TABLE `leagues` (
  `league_id` int(11) NOT NULL,
  `league_name` varchar(100) NOT NULL,
  `country` varchar(50) NOT NULL,
  `tier` int(11) DEFAULT 1,
  `primary_color` varchar(7) DEFAULT '#3d195b',
  `secondary_color` varchar(7) DEFAULT '#00ff85'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leagues`
--

INSERT INTO `leagues` (`league_id`, `league_name`, `country`, `tier`, `primary_color`, `secondary_color`) VALUES
(1, 'Premier League', 'England', 1, '#3d195b', '#00ff85'),
(2, 'La Liga', 'Spain', 1, '#FF4B4B', '#FFD700'),
(3, 'Serie A', 'Italy', 1, '#024494', '#00A651'),
(4, 'Bundesliga', 'Germany', 1, '#D20515', '#000000'),
(5, 'Ligue 1', 'France', 1, '#dae025', '#15284d');

-- --------------------------------------------------------

--
-- Table structure for table `matches`
--

CREATE TABLE `matches` (
  `match_id` int(11) NOT NULL,
  `save_id` int(11) NOT NULL,
  `competition_id` int(11) NOT NULL,
  `opponent` varchar(100) NOT NULL,
  `match_date` date NOT NULL,
  `home_away` enum('home','away') NOT NULL,
  `team_score` int(11) DEFAULT NULL,
  `opponent_score` int(11) DEFAULT NULL,
  `result` enum('win','draw','loss','pending') DEFAULT 'pending',
  `match_week` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `matches`
--

INSERT INTO `matches` (`match_id`, `save_id`, `competition_id`, `opponent`, `match_date`, `home_away`, `team_score`, `opponent_score`, `result`, `match_week`, `notes`, `created_at`) VALUES
(4, 5, 7, 'Sevilla', '2024-12-21', 'home', 8, 4, 'win', NULL, '', '2026-01-18 16:50:34'),
(5, 5, 9, 'RCD MALLORCA', '2025-01-08', 'home', 6, 4, 'win', NULL, '', '2026-01-18 17:05:39'),
(6, 5, 9, 'ATHLETIC CLUB', '2025-01-12', 'away', 4, 2, 'win', NULL, '', '2026-01-18 17:35:12'),
(7, 5, 9, 'real zaragoza', '2025-01-15', 'away', 3, 2, 'win', 4, 'round of 16', '2026-01-19 20:33:03'),
(8, 5, 7, 'UD  LAS PALMAS', '2025-01-18', 'home', 3, 2, 'win', NULL, '', '2026-01-19 21:36:30'),
(9, 5, 10, 'RB SALZBURG', '2025-01-22', 'home', 7, 2, 'win', NULL, '', '2026-01-20 20:57:06'),
(10, 5, 7, 'R.VALLADOLID CF', '2025-01-25', 'away', 2, 5, 'loss', NULL, '', '2026-01-20 21:36:58'),
(11, 5, 10, 'STADE BRESTOIS 29', '2025-01-29', 'away', 6, 0, 'win', NULL, '', '2026-01-20 22:20:29');

-- --------------------------------------------------------

--
-- Table structure for table `match_lineups`
--

CREATE TABLE `match_lineups` (
  `lineup_id` int(11) NOT NULL,
  `match_id` int(11) NOT NULL,
  `player_id` int(11) NOT NULL,
  `lineup_type` enum('starting','bench','reserve') NOT NULL,
  `position_played` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `match_lineups`
--

INSERT INTO `match_lineups` (`lineup_id`, `match_id`, `player_id`, `lineup_type`, `position_played`) VALUES
(1, 4, 1, 'starting', NULL),
(2, 4, 20, 'starting', NULL),
(3, 4, 23, 'starting', NULL),
(4, 4, 17, 'starting', NULL),
(5, 4, 15, 'starting', NULL),
(6, 4, 12, 'starting', NULL),
(7, 4, 8, 'starting', NULL),
(8, 4, 9, 'starting', NULL),
(9, 4, 16, 'starting', NULL),
(10, 4, 18, 'starting', NULL),
(11, 4, 21, 'starting', NULL),
(12, 4, 5, 'bench', NULL),
(13, 4, 14, 'bench', NULL),
(14, 4, 22, 'bench', NULL),
(15, 4, 10, 'bench', NULL),
(16, 4, 4, 'bench', NULL),
(17, 5, 1, 'starting', NULL),
(18, 5, 4, 'starting', NULL),
(19, 5, 8, 'starting', NULL),
(20, 5, 9, 'starting', NULL),
(21, 5, 12, 'starting', NULL),
(22, 5, 16, 'starting', NULL),
(23, 5, 15, 'starting', NULL),
(24, 5, 17, 'starting', NULL),
(25, 5, 21, 'starting', NULL),
(26, 5, 20, 'starting', NULL),
(27, 5, 23, 'starting', NULL),
(28, 5, 5, 'bench', NULL),
(29, 5, 6, 'bench', NULL),
(30, 5, 13, 'bench', NULL),
(31, 5, 14, 'bench', NULL),
(32, 5, 22, 'bench', NULL),
(33, 5, 19, 'bench', NULL),
(34, 5, 24, 'bench', NULL),
(53, 6, 1, 'starting', NULL),
(54, 6, 3, 'starting', NULL),
(55, 6, 8, 'starting', NULL),
(56, 6, 10, 'starting', NULL),
(57, 6, 11, 'starting', NULL),
(58, 6, 12, 'starting', NULL),
(59, 6, 13, 'starting', NULL),
(60, 6, 18, 'starting', NULL),
(61, 6, 20, 'starting', NULL),
(62, 6, 21, 'starting', NULL),
(63, 6, 23, 'starting', NULL),
(64, 6, 2, 'bench', NULL),
(65, 6, 5, 'bench', NULL),
(66, 6, 7, 'bench', NULL),
(67, 6, 9, 'bench', NULL),
(68, 6, 19, 'bench', NULL),
(69, 6, 22, 'bench', NULL),
(70, 6, 24, 'bench', NULL),
(71, 7, 2, 'starting', NULL),
(72, 7, 12, 'starting', NULL),
(73, 7, 9, 'starting', NULL),
(74, 7, 10, 'starting', NULL),
(75, 7, 16, 'starting', NULL),
(76, 7, 13, 'starting', NULL),
(77, 7, 18, 'starting', NULL),
(78, 7, 21, 'starting', NULL),
(79, 7, 19, 'starting', NULL),
(80, 7, 24, 'starting', NULL),
(81, 7, 5, 'starting', NULL),
(82, 7, 4, 'bench', NULL),
(83, 7, 6, 'bench', NULL),
(84, 7, 17, 'bench', NULL),
(85, 7, 22, 'bench', NULL),
(86, 7, 15, 'bench', NULL),
(87, 7, 1, 'bench', NULL),
(88, 7, 23, 'bench', NULL),
(89, 8, 1, 'starting', NULL),
(90, 8, 3, 'starting', NULL),
(91, 8, 8, 'starting', NULL),
(92, 8, 9, 'starting', NULL),
(93, 8, 12, 'starting', NULL),
(94, 8, 17, 'starting', NULL),
(95, 8, 13, 'starting', NULL),
(96, 8, 15, 'starting', NULL),
(97, 8, 20, 'starting', NULL),
(98, 8, 19, 'starting', NULL),
(99, 8, 23, 'starting', NULL),
(100, 8, 7, 'bench', NULL),
(101, 8, 11, 'bench', NULL),
(102, 8, 16, 'bench', NULL),
(103, 8, 22, 'bench', NULL),
(104, 8, 21, 'bench', NULL),
(105, 8, 24, 'bench', NULL),
(106, 8, 2, 'bench', NULL),
(107, 10, 2, 'starting', NULL),
(108, 10, 5, 'starting', NULL),
(109, 10, 10, 'starting', NULL),
(110, 10, 9, 'starting', NULL),
(111, 10, 11, 'starting', NULL),
(112, 10, 16, 'starting', NULL),
(113, 10, 13, 'starting', NULL),
(114, 10, 18, 'starting', NULL),
(115, 10, 21, 'starting', NULL),
(116, 10, 24, 'starting', NULL),
(117, 10, 22, 'starting', NULL),
(118, 10, 1, 'bench', NULL),
(119, 10, 4, 'bench', NULL),
(120, 10, 6, 'bench', NULL),
(121, 10, 12, 'bench', NULL),
(122, 10, 17, 'bench', NULL),
(123, 10, 19, 'bench', NULL),
(124, 10, 23, 'bench', NULL),
(143, 11, 1, 'starting', NULL),
(144, 11, 5, 'starting', NULL),
(145, 11, 8, 'starting', NULL),
(146, 11, 9, 'starting', NULL),
(147, 11, 11, 'starting', NULL),
(148, 11, 13, 'starting', NULL),
(149, 11, 15, 'starting', NULL),
(150, 11, 17, 'starting', NULL),
(151, 11, 20, 'starting', NULL),
(152, 11, 21, 'starting', NULL),
(153, 11, 23, 'starting', NULL),
(154, 11, 4, 'bench', NULL),
(155, 11, 10, 'bench', NULL),
(156, 11, 12, 'bench', NULL),
(157, 11, 16, 'bench', NULL),
(158, 11, 19, 'bench', NULL),
(159, 11, 22, 'bench', NULL),
(160, 11, 24, 'bench', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `players`
--

CREATE TABLE `players` (
  `player_id` int(11) NOT NULL,
  `save_id` int(11) NOT NULL,
  `player_name` varchar(100) NOT NULL,
  `position` varchar(20) NOT NULL,
  `age` int(11) NOT NULL,
  `overall_rating` int(11) NOT NULL CHECK (`overall_rating` between 1 and 99),
  `contract_type` enum('crucial','important','rotation','prospect','backup') DEFAULT 'rotation',
  `form_rating` decimal(3,1) DEFAULT 7.0,
  `bench_score` decimal(4,1) DEFAULT 0.0,
  `games_played` int(11) DEFAULT 0,
  `goals` int(11) DEFAULT 0,
  `assists` int(11) DEFAULT 0,
  `clean_sheets` int(11) DEFAULT 0,
  `yellow_cards` int(11) DEFAULT 0,
  `red_cards` int(11) DEFAULT 0,
  `total_minutes` int(11) DEFAULT 0,
  `average_rating` decimal(3,1) DEFAULT 0.0,
  `is_active` tinyint(1) DEFAULT 1,
  `joined_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `players`
--

INSERT INTO `players` (`player_id`, `save_id`, `player_name`, `position`, `age`, `overall_rating`, `contract_type`, `form_rating`, `bench_score`, `games_played`, `goals`, `assists`, `clean_sheets`, `yellow_cards`, `red_cards`, `total_minutes`, `average_rating`, `is_active`, `joined_date`) VALUES
(1, 5, 'Thibaut Courtois', 'GK', 32, 89, 'crucial', 7.9, 85.0, 6, 0, 0, 2, 0, 0, 548, 7.2, 1, '2026-01-18 16:21:29'),
(2, 5, 'Andriy Lunin', 'GK', 25, 81, 'rotation', 5.9, 72.2, 2, 0, 0, 0, 0, 0, 184, 5.9, 1, '2026-01-18 16:22:50'),
(3, 5, 'Ferland Mendy', 'LB', 29, 82, 'important', 6.6, 75.6, 2, 0, 0, 0, 0, 0, 144, 6.5, 1, '2026-01-18 16:23:21'),
(4, 5, 'Fran Garcia', 'LB', 25, 79, 'important', 6.6, 73.8, 2, 0, 0, 0, 0, 0, 67, 6.5, 1, '2026-01-18 16:24:58'),
(5, 5, 'Malo Gusto', 'LB', 21, 82, 'important', 6.6, 75.6, 6, 0, 1, 0, 1, 0, 340, 6.4, 1, '2026-01-18 16:25:29'),
(6, 5, 'Jacobo', 'CB', 20, 65, 'prospect', 6.0, 63.0, 3, 0, 0, 0, 0, 0, 64, 6.1, 1, '2026-01-18 16:26:23'),
(7, 5, 'Jesus Vallejo', 'CB', 28, 72, 'backup', 6.4, 68.8, 1, 0, 0, 0, 0, 0, 10, 5.8, 1, '2026-01-18 16:27:16'),
(8, 5, 'Eder Militao', 'CB', 26, 87, 'crucial', 7.3, 81.4, 6, 0, 1, 0, 2, 0, 458, 7.0, 1, '2026-01-18 16:27:48'),
(9, 5, 'Nico Schlotterbeck', 'CB', 25, 85, 'important', 7.3, 80.2, 8, 0, 0, 0, 0, 0, 597, 7.1, 1, '2026-01-18 16:28:35'),
(10, 5, 'Dean Huijsen', 'CB', 19, 80, 'important', 6.9, 75.6, 5, 0, 0, 2, 0, 0, 321, 7.0, 1, '2026-01-18 16:29:51'),
(11, 5, 'Daniel Carvajal', 'RB', 32, 86, 'important', 6.6, 78.0, 4, 0, 0, 2, 2, 0, 297, 7.0, 1, '2026-01-18 16:30:37'),
(12, 5, 'Tren Alexender-Arnol', 'RB', 26, 87, 'crucial', 6.8, 79.4, 8, 0, 3, 0, 1, 0, 525, 7.1, 1, '2026-01-18 16:31:14'),
(13, 5, 'Luka Modric', 'CM', 39, 84, 'rotation', 6.5, 76.4, 6, 0, 3, 0, 1, 0, 389, 7.0, 1, '2026-01-18 16:31:54'),
(14, 5, 'Dani Ceballos', 'CM', 28, 80, 'rotation', 6.6, 74.4, 1, 0, 0, 0, 0, 0, 16, 6.1, 0, '2026-01-18 16:32:24'),
(15, 5, 'Federico Valverde', 'CM', 26, 90, 'crucial', 7.7, 84.8, 6, 1, 2, 0, 1, 1, 410, 7.3, 1, '2026-01-18 16:32:48'),
(16, 5, 'Eduardo Camavinga', 'CM', 22, 83, 'rotation', 8.1, 82.2, 7, 0, 3, 0, 1, 1, 394, 7.0, 1, '2026-01-18 16:33:27'),
(17, 5, 'Jude Bellingham', 'CAM', 21, 91, 'crucial', 8.2, 87.4, 7, 2, 4, 0, 2, 1, 438, 7.1, 1, '2026-01-18 16:34:00'),
(18, 5, 'Brahim Diaz', 'CAM', 25, 82, 'rotation', 6.7, 76.0, 4, 1, 0, 0, 1, 0, 289, 6.4, 1, '2026-01-18 16:34:31'),
(19, 5, 'Michael Olise', 'RW', 23, 86, 'important', 6.1, 76.0, 7, 2, 1, 0, 0, 0, 311, 6.6, 1, '2026-01-18 16:35:03'),
(20, 5, 'Vini Jr.', 'LW', 24, 92, 'crucial', 7.3, 84.4, 6, 4, 4, 0, 0, 0, 493, 8.1, 1, '2026-01-18 16:35:33'),
(21, 5, 'Rodrygo', 'RW', 23, 88, 'important', 8.6, 87.2, 8, 5, 1, 0, 0, 0, 608, 7.2, 1, '2026-01-18 16:36:04'),
(22, 5, 'Arda Guler', 'CAM', 19, 79, 'rotation', 6.3, 72.6, 8, 4, 1, 0, 0, 0, 258, 6.9, 1, '2026-01-18 16:37:53'),
(23, 5, 'Kylian Mbappe', 'ST', 26, 92, 'crucial', 9.5, 93.2, 7, 17, 5, 0, 0, 0, 545, 9.1, 1, '2026-01-18 16:38:25'),
(24, 5, 'Benjamin Sesko', 'ST', 21, 82, 'important', 7.4, 78.8, 3, 1, 2, 0, 0, 0, 204, 7.1, 1, '2026-01-18 16:38:51'),
(25, 5, 'Jeremie Aubry', 'RB', 17, 63, 'prospect', 7.0, 65.8, 0, 0, 0, 0, 0, 0, 0, 0.0, 1, '2026-01-20 22:34:40'),
(26, 5, 'Gregorio Serrano', 'GK', 17, 63, 'prospect', 7.0, 65.8, 0, 0, 0, 0, 0, 0, 0, 0.0, 0, '2026-01-20 22:35:08'),
(27, 5, 'Gregorio Serrano', 'GK', 17, 63, 'prospect', 7.0, 65.8, 0, 0, 0, 0, 0, 0, 0, 0.0, 1, '2026-01-20 22:35:12'),
(28, 5, 'German Losada', 'LB', 18, 65, 'prospect', 7.0, 67.0, 0, 0, 0, 0, 0, 0, 0, 0.0, 1, '2026-01-20 22:35:41');

-- --------------------------------------------------------

--
-- Table structure for table `player_performances`
--

CREATE TABLE `player_performances` (
  `performance_id` int(11) NOT NULL,
  `match_id` int(11) NOT NULL,
  `player_id` int(11) NOT NULL,
  `match_rating` decimal(3,1) DEFAULT NULL CHECK (`match_rating` between 0 and 10),
  `minutes_played` int(11) DEFAULT 0,
  `goals` int(11) DEFAULT 0,
  `assists` int(11) DEFAULT 0,
  `clean_sheet` tinyint(1) DEFAULT 0,
  `yellow_card` tinyint(1) DEFAULT 0,
  `red_card` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `player_performances`
--

INSERT INTO `player_performances` (`performance_id`, `match_id`, `player_id`, `match_rating`, `minutes_played`, `goals`, `assists`, `clean_sheet`, `yellow_card`, `red_card`) VALUES
(1, 4, 18, 6.0, 88, 0, 0, 0, 0, 0),
(2, 4, 8, 6.6, 92, 0, 0, 0, 0, 0),
(3, 4, 16, 7.9, 90, 0, 1, 0, 0, 0),
(4, 4, 15, 8.3, 90, 0, 0, 0, 0, 0),
(5, 4, 17, 7.4, 90, 0, 0, 0, 0, 0),
(6, 4, 23, 10.0, 90, 5, 0, 0, 0, 0),
(7, 4, 9, 6.6, 90, 0, 0, 0, 0, 0),
(8, 4, 21, 6.4, 90, 0, 0, 0, 0, 0),
(9, 4, 1, 5.8, 90, 0, 0, 0, 0, 0),
(10, 4, 12, 7.6, 90, 0, 1, 0, 0, 0),
(11, 4, 20, 9.6, 90, 2, 1, 0, 0, 0),
(12, 4, 22, 7.8, 15, 1, 0, 0, 0, 0),
(13, 5, 8, 8.3, 55, 0, 1, 0, 1, 0),
(14, 5, 16, 6.6, 45, 0, 0, 0, 0, 1),
(15, 5, 15, 6.9, 25, 1, 0, 0, 0, 1),
(16, 5, 4, 6.7, 55, 0, 0, 0, 0, 0),
(17, 5, 17, 8.1, 45, 0, 2, 0, 0, 1),
(18, 5, 23, 10.0, 92, 3, 1, 0, 0, 0),
(19, 5, 9, 7.5, 92, 0, 0, 0, 0, 0),
(20, 5, 21, 7.6, 55, 1, 0, 0, 0, 0),
(21, 5, 1, 6.9, 92, 0, 0, 0, 0, 0),
(22, 5, 12, 7.5, 92, 0, 1, 0, 1, 0),
(23, 5, 20, 7.2, 55, 0, 0, 0, 0, 0),
(24, 5, 22, 6.3, 37, 0, 0, 0, 0, 0),
(25, 5, 14, 6.1, 16, 0, 0, 0, 0, 0),
(26, 5, 6, 6.5, 37, 0, 0, 0, 0, 0),
(27, 5, 5, 6.8, 37, 0, 1, 0, 1, 0),
(28, 5, 19, 6.3, 37, 0, 0, 0, 0, 0),
(29, 6, 18, 6.2, 59, 0, 0, 0, 1, 0),
(30, 6, 11, 7.8, 92, 0, 0, 0, 0, 0),
(31, 6, 10, 7.5, 92, 0, 0, 0, 0, 0),
(32, 6, 8, 6.1, 59, 0, 0, 0, 1, 0),
(33, 6, 3, 6.8, 82, 0, 0, 0, 0, 0),
(34, 6, 23, 10.0, 92, 2, 1, 0, 0, 0),
(35, 6, 13, 7.7, 65, 0, 2, 0, 1, 0),
(36, 6, 21, 7.1, 90, 0, 1, 0, 0, 0),
(37, 6, 1, 8.0, 90, 0, 0, 0, 0, 0),
(38, 6, 12, 7.2, 92, 0, 0, 0, 0, 0),
(39, 6, 20, 8.4, 92, 1, 0, 0, 0, 0),
(40, 6, 22, 7.3, 33, 1, 0, 0, 0, 0),
(41, 6, 7, 5.8, 10, 0, 0, 0, 0, 0),
(42, 6, 5, 5.8, 10, 0, 0, 0, 0, 0),
(43, 6, 19, 6.0, 27, 0, 0, 0, 0, 0),
(44, 6, 9, 7.3, 23, 0, 0, 0, 0, 0),
(45, 7, 2, 7.2, 92, 0, 0, 0, 0, 0),
(46, 7, 24, 7.6, 92, 0, 1, 0, 0, 0),
(47, 7, 18, 6.1, 65, 0, 0, 0, 0, 0),
(48, 7, 10, 6.9, 92, 0, 0, 0, 0, 0),
(49, 7, 16, 5.5, 65, 0, 0, 0, 1, 0),
(50, 7, 13, 7.2, 80, 0, 1, 0, 0, 0),
(51, 7, 5, 6.5, 80, 0, 0, 0, 0, 0),
(52, 7, 19, 8.5, 92, 2, 0, 0, 0, 0),
(53, 7, 9, 6.7, 80, 0, 0, 0, 0, 0),
(54, 7, 21, 6.7, 92, 0, 0, 0, 0, 0),
(55, 7, 12, 8.3, 92, 0, 1, 0, 0, 0),
(56, 7, 22, 6.5, 27, 1, 0, 0, 0, 0),
(57, 7, 15, 6.3, 27, 0, 0, 0, 0, 0),
(58, 7, 4, 6.2, 12, 0, 0, 0, 0, 0),
(59, 7, 6, 6.2, 12, 0, 0, 0, 0, 0),
(60, 7, 17, 5.7, 12, 0, 0, 0, 0, 0),
(61, 8, 8, 6.7, 92, 0, 0, 0, 0, 0),
(62, 8, 15, 7.4, 84, 0, 0, 0, 1, 0),
(63, 8, 3, 6.2, 62, 0, 0, 0, 0, 0),
(64, 8, 17, 6.7, 92, 0, 0, 0, 0, 0),
(65, 8, 23, 8.3, 72, 1, 1, 0, 0, 0),
(66, 8, 13, 6.5, 62, 0, 0, 0, 0, 0),
(67, 8, 19, 7.0, 92, 0, 1, 0, 0, 0),
(68, 8, 9, 7.0, 92, 0, 0, 0, 0, 0),
(69, 8, 1, 7.2, 92, 0, 0, 0, 0, 0),
(70, 8, 12, 6.7, 92, 0, 0, 0, 0, 0),
(71, 8, 20, 8.4, 72, 1, 1, 0, 0, 0),
(72, 8, 22, 7.0, 30, 1, 0, 0, 0, 0),
(73, 8, 24, 5.5, 20, 0, 0, 0, 0, 0),
(74, 8, 16, 6.3, 8, 0, 0, 0, 0, 0),
(75, 8, 21, 5.5, 20, 0, 0, 0, 0, 0),
(76, 10, 2, 4.6, 92, 0, 0, 0, 0, 0),
(77, 10, 22, 7.2, 92, 0, 1, 0, 0, 0),
(78, 10, 24, 8.3, 92, 1, 1, 0, 0, 0),
(79, 10, 18, 7.1, 77, 1, 0, 0, 0, 0),
(80, 10, 11, 6.8, 77, 0, 0, 0, 0, 0),
(81, 10, 10, 6.9, 81, 0, 0, 0, 0, 0),
(82, 10, 16, 7.1, 92, 0, 0, 0, 0, 0),
(83, 10, 13, 7.3, 92, 0, 0, 0, 0, 0),
(84, 10, 5, 6.0, 77, 0, 0, 0, 0, 0),
(85, 10, 9, 7.5, 92, 0, 0, 0, 0, 0),
(86, 10, 21, 7.9, 77, 0, 0, 0, 0, 0),
(87, 10, 6, 5.5, 15, 0, 0, 0, 0, 0),
(88, 10, 17, 6.2, 15, 0, 0, 0, 0, 0),
(89, 10, 23, 6.5, 15, 0, 0, 0, 0, 0),
(90, 10, 19, 5.7, 15, 0, 0, 0, 0, 0),
(91, 10, 12, 5.8, 11, 0, 0, 0, 0, 0),
(92, 11, 11, 6.4, 64, 0, 0, 1, 1, 0),
(93, 11, 8, 7.4, 80, 0, 0, 0, 0, 0),
(94, 11, 15, 7.8, 92, 0, 1, 0, 0, 0),
(95, 11, 17, 8.7, 92, 1, 1, 0, 1, 0),
(96, 11, 23, 10.0, 92, 3, 1, 0, 0, 0),
(97, 11, 13, 6.2, 45, 0, 0, 0, 0, 0),
(98, 11, 5, 6.7, 68, 0, 0, 0, 0, 0),
(99, 11, 9, 7.3, 64, 0, 0, 0, 0, 0),
(100, 11, 21, 9.0, 92, 2, 0, 0, 0, 0),
(101, 11, 1, 8.1, 92, 0, 0, 1, 0, 0),
(102, 11, 20, 6.9, 92, 0, 1, 0, 0, 0),
(103, 11, 22, 6.0, 12, 0, 0, 0, 0, 0),
(104, 11, 10, 6.8, 28, 0, 0, 1, 0, 0),
(105, 11, 16, 8.5, 47, 0, 1, 0, 0, 0),
(106, 11, 19, 5.9, 24, 0, 0, 0, 0, 0),
(107, 11, 12, 6.8, 28, 0, 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `transfer_history`
--

CREATE TABLE `transfer_history` (
  `transfer_id` int(11) NOT NULL,
  `save_id` int(11) NOT NULL,
  `player_name` varchar(100) NOT NULL,
  `transfer_type` enum('in','out','loan_in','loan_out') NOT NULL,
  `from_club` varchar(100) DEFAULT NULL,
  `to_club` varchar(100) DEFAULT NULL,
  `transfer_fee` decimal(12,2) DEFAULT 0.00,
  `wage` decimal(10,2) DEFAULT 0.00,
  `transfer_date` date NOT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transfer_targets`
--

CREATE TABLE `transfer_targets` (
  `target_id` int(11) NOT NULL,
  `save_id` int(11) NOT NULL,
  `player_name` varchar(100) NOT NULL,
  `current_club` varchar(100) DEFAULT NULL,
  `position` varchar(20) NOT NULL,
  `age` int(11) DEFAULT NULL,
  `overall_rating` int(11) DEFAULT NULL,
  `estimated_value` decimal(12,2) DEFAULT NULL,
  `priority` enum('high','medium','low') DEFAULT 'medium',
  `notes` text DEFAULT NULL,
  `status` enum('scouting','negotiating','completed','rejected') DEFAULT 'scouting',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `password_hash`, `created_at`, `last_login`) VALUES
(1, 'testuser', 'test@fc25manager.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2026-01-18 10:04:55', NULL),
(2, 'jeff', 'jeffreyghanem4@gmail.com', '$2y$10$Hq5akaQD8XqdSZo1hwVeQOmyhcLgZlCPYjmOeGbRfvgjQKKRvjGOa', '2026-01-18 10:25:00', '2026-01-20 23:07:00'),
(3, 'Maro', 'maro@hotmail.com', '$2y$10$gZlYxommSm27yFxA6BxziuIU8Gg7ZmAehZpRympPdYNZvx8Jj3WG.', '2026-01-18 12:24:51', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `career_saves`
--
ALTER TABLE `career_saves`
  ADD PRIMARY KEY (`save_id`),
  ADD KEY `club_id` (`club_id`),
  ADD KEY `idx_user_active` (`user_id`,`is_active`);

--
-- Indexes for table `clubs`
--
ALTER TABLE `clubs`
  ADD PRIMARY KEY (`club_id`),
  ADD KEY `idx_league` (`league_id`);

--
-- Indexes for table `competitions`
--
ALTER TABLE `competitions`
  ADD PRIMARY KEY (`competition_id`),
  ADD KEY `idx_league` (`league_id`);

--
-- Indexes for table `leagues`
--
ALTER TABLE `leagues`
  ADD PRIMARY KEY (`league_id`);

--
-- Indexes for table `matches`
--
ALTER TABLE `matches`
  ADD PRIMARY KEY (`match_id`),
  ADD KEY `competition_id` (`competition_id`),
  ADD KEY `idx_save_date` (`save_id`,`match_date`);

--
-- Indexes for table `match_lineups`
--
ALTER TABLE `match_lineups`
  ADD PRIMARY KEY (`lineup_id`),
  ADD UNIQUE KEY `unique_match_player` (`match_id`,`player_id`),
  ADD KEY `player_id` (`player_id`);

--
-- Indexes for table `players`
--
ALTER TABLE `players`
  ADD PRIMARY KEY (`player_id`),
  ADD KEY `idx_save_position` (`save_id`,`position`),
  ADD KEY `idx_bench_score` (`bench_score`);

--
-- Indexes for table `player_performances`
--
ALTER TABLE `player_performances`
  ADD PRIMARY KEY (`performance_id`),
  ADD UNIQUE KEY `unique_match_player_perf` (`match_id`,`player_id`),
  ADD KEY `player_id` (`player_id`);

--
-- Indexes for table `transfer_history`
--
ALTER TABLE `transfer_history`
  ADD PRIMARY KEY (`transfer_id`),
  ADD KEY `idx_save_date` (`save_id`,`transfer_date`);

--
-- Indexes for table `transfer_targets`
--
ALTER TABLE `transfer_targets`
  ADD PRIMARY KEY (`target_id`),
  ADD KEY `idx_save_priority` (`save_id`,`priority`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `career_saves`
--
ALTER TABLE `career_saves`
  MODIFY `save_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `clubs`
--
ALTER TABLE `clubs`
  MODIFY `club_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=97;

--
-- AUTO_INCREMENT for table `competitions`
--
ALTER TABLE `competitions`
  MODIFY `competition_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `leagues`
--
ALTER TABLE `leagues`
  MODIFY `league_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `matches`
--
ALTER TABLE `matches`
  MODIFY `match_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `match_lineups`
--
ALTER TABLE `match_lineups`
  MODIFY `lineup_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=161;

--
-- AUTO_INCREMENT for table `players`
--
ALTER TABLE `players`
  MODIFY `player_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `player_performances`
--
ALTER TABLE `player_performances`
  MODIFY `performance_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=108;

--
-- AUTO_INCREMENT for table `transfer_history`
--
ALTER TABLE `transfer_history`
  MODIFY `transfer_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transfer_targets`
--
ALTER TABLE `transfer_targets`
  MODIFY `target_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `career_saves`
--
ALTER TABLE `career_saves`
  ADD CONSTRAINT `career_saves_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `career_saves_ibfk_2` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`club_id`) ON DELETE CASCADE;

--
-- Constraints for table `clubs`
--
ALTER TABLE `clubs`
  ADD CONSTRAINT `clubs_ibfk_1` FOREIGN KEY (`league_id`) REFERENCES `leagues` (`league_id`) ON DELETE CASCADE;

--
-- Constraints for table `competitions`
--
ALTER TABLE `competitions`
  ADD CONSTRAINT `competitions_ibfk_1` FOREIGN KEY (`league_id`) REFERENCES `leagues` (`league_id`) ON DELETE CASCADE;

--
-- Constraints for table `matches`
--
ALTER TABLE `matches`
  ADD CONSTRAINT `matches_ibfk_1` FOREIGN KEY (`save_id`) REFERENCES `career_saves` (`save_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `matches_ibfk_2` FOREIGN KEY (`competition_id`) REFERENCES `competitions` (`competition_id`);

--
-- Constraints for table `match_lineups`
--
ALTER TABLE `match_lineups`
  ADD CONSTRAINT `match_lineups_ibfk_1` FOREIGN KEY (`match_id`) REFERENCES `matches` (`match_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `match_lineups_ibfk_2` FOREIGN KEY (`player_id`) REFERENCES `players` (`player_id`) ON DELETE CASCADE;

--
-- Constraints for table `players`
--
ALTER TABLE `players`
  ADD CONSTRAINT `players_ibfk_1` FOREIGN KEY (`save_id`) REFERENCES `career_saves` (`save_id`) ON DELETE CASCADE;

--
-- Constraints for table `player_performances`
--
ALTER TABLE `player_performances`
  ADD CONSTRAINT `player_performances_ibfk_1` FOREIGN KEY (`match_id`) REFERENCES `matches` (`match_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `player_performances_ibfk_2` FOREIGN KEY (`player_id`) REFERENCES `players` (`player_id`) ON DELETE CASCADE;

--
-- Constraints for table `transfer_history`
--
ALTER TABLE `transfer_history`
  ADD CONSTRAINT `transfer_history_ibfk_1` FOREIGN KEY (`save_id`) REFERENCES `career_saves` (`save_id`) ON DELETE CASCADE;

--
-- Constraints for table `transfer_targets`
--
ALTER TABLE `transfer_targets`
  ADD CONSTRAINT `transfer_targets_ibfk_1` FOREIGN KEY (`save_id`) REFERENCES `career_saves` (`save_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
