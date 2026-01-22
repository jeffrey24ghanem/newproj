-- Database updates for FC25 Manager enhancements

-- 1. Player Form History
-- Tracks form fluctuations over time for the history chart
CREATE TABLE IF NOT EXISTS `player_form_history` (
  `history_id` int(11) NOT NULL AUTO_INCREMENT,
  `player_id` int(11) NOT NULL,
  `match_id` int(11) DEFAULT NULL,
  `form_rating` decimal(3,1) NOT NULL,
  `date_recorded` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`history_id`),
  KEY `idx_player_date` (`player_id`, `date_recorded`),
  CONSTRAINT `fk_history_player` FOREIGN KEY (`player_id`) REFERENCES `players` (`player_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Board Expectations
-- Tracks objectives and confidence
CREATE TABLE IF NOT EXISTS `board_expectations` (
  `expectation_id` int(11) NOT NULL AUTO_INCREMENT,
  `save_id` int(11) NOT NULL,
  `type` enum('league_finish','cup_run','youth_development','financial') NOT NULL,
  `target_value` varchar(255) NOT NULL,
  `current_status` enum('on_track','at_risk','failed','completed') DEFAULT 'on_track',
  `description` text NOT NULL,
  PRIMARY KEY (`expectation_id`),
  KEY `idx_save_expectations` (`save_id`),
  CONSTRAINT `fk_expectations_save` FOREIGN KEY (`save_id`) REFERENCES `career_saves` (`save_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Insert default expectations for existing saves
INSERT INTO `board_expectations` (`save_id`, `type`, `target_value`, `description`)
SELECT `save_id`, 'league_finish', 'Top 4', 'Qualify for Champions League'
FROM `career_saves`;
