-- Career History Tracker for FC25 Manager
-- Stores seasonal snapshots and trophy records

CREATE TABLE IF NOT EXISTS `career_history` (
  `history_id` INT AUTO_INCREMENT PRIMARY KEY,
  `save_id` INT NOT NULL,
  `season_label` VARCHAR(20) NOT NULL,
  `stats_json` JSON NOT NULL,
  `trophies_won` JSON NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`save_id`) REFERENCES `career_saves`(`save_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
