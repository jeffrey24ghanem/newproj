-- Database updates for Performance Screen Overhaul

-- Add manager_trust to players table
ALTER TABLE `players` ADD COLUMN `manager_trust` DECIMAL(3,1) DEFAULT 5.0 AFTER `average_rating`;

-- Add post_match_verdict to player_performances table
ALTER TABLE `player_performances` ADD COLUMN `post_match_verdict` TEXT AFTER `red_card`;
