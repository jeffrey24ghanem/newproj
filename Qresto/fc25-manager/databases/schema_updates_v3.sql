-- Database updates for FC25 Manager Enhancements (v3)

-- -------------------------------------------------------------
-- 1. WAR ROOM: Financial Logs
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `financial_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `save_id` int(11) NOT NULL,
  `transaction_type` enum('income','expense') NOT NULL,
  `category` enum('transfer_fee','wage_payment','match_revenue','prize_money','other') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `description` varchar(255) NOT NULL,
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_save_date` (`save_id`,`transaction_date`),
  CONSTRAINT `fk_fin_save` FOREIGN KEY (`save_id`) REFERENCES `career_saves` (`save_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 2. YOUTH ACADEMY: Academy Players
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `academy_players` (
  `academy_id` int(11) NOT NULL AUTO_INCREMENT,
  `save_id` int(11) NOT NULL,
  `player_name` varchar(100) NOT NULL,
  `position` varchar(20) NOT NULL,
  `age` int(11) NOT NULL,
  `current_rating` int(11) NOT NULL,
  `potential_rating` int(11) NOT NULL,
  `scout_notes` text DEFAULT NULL,
  `is_promoted` tinyint(1) DEFAULT 0,
  `joined_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`academy_id`),
  KEY `idx_save_academy` (`save_id`),
  CONSTRAINT `fk_academy_save` FOREIGN KEY (`save_id`) REFERENCES `career_saves` (`save_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 3. TRANSFERS: Negotiation Enhancements
-- -------------------------------------------------------------
-- Add negotiation columns if they don't exist
-- Note: 'IF NOT EXISTS' for columns is not standard SQL, so we use a procedure or just try adding them.
-- Simplified approach: ALTER IGNORE or just standard ALTER and assume fresh run for this file.

ALTER TABLE `transfer_targets` 
ADD COLUMN `negotiation_status` enum('pending','offered','accepted','rejected','countered') DEFAULT 'pending',
ADD COLUMN `offer_fee` decimal(12,2) DEFAULT NULL,
ADD COLUMN `offer_wage` decimal(10,2) DEFAULT NULL;
