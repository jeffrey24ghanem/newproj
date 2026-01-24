-- Migration v5: Add Potential, Wage, and Value to Players table
-- Based on CSV analysis
ALTER TABLE `players` ADD COLUMN `potential_rating` int(11) DEFAULT NULL AFTER `overall_rating`;
ALTER TABLE `players` ADD COLUMN `market_value` varchar(50) DEFAULT NULL;
ALTER TABLE `players` ADD COLUMN `wage` varchar(50) DEFAULT NULL;

-- Also adding to academy_players for consistency if not present
ALTER TABLE `academy_players`
ADD COLUMN `wage_demand` decimal(15,2) DEFAULT 500.00;
-- Migration v4: War Room Coordinates
-- Adds X/Y coordinates to store tactical positions on the pitch

ALTER TABLE `match_lineups`
ADD COLUMN `tactic_x` int(11) DEFAULT NULL COMMENT 'Percentage 0-100 from left',
ADD COLUMN `tactic_y` int(11) DEFAULT NULL COMMENT 'Percentage 0-100 from top',
ADD COLUMN `role` varchar(50) DEFAULT NULL COMMENT 'Tactical role instruction';
