-- Migration v4: War Room Coordinates
-- Adds X/Y coordinates to store tactical positions on the pitch

ALTER TABLE `match_lineups`
ADD COLUMN `tactic_x` int(11) DEFAULT NULL COMMENT 'Percentage 0-100 from left',
ADD COLUMN `tactic_y` int(11) DEFAULT NULL COMMENT 'Percentage 0-100 from top',
ADD COLUMN `role` varchar(50) DEFAULT NULL COMMENT 'Tactical role instruction';
