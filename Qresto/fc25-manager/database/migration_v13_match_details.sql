-- Migration v13: Add Match Statistics Columns
-- Run this BEFORE using the Edit Match Details page

-- Add missing columns to matches table
ALTER TABLE matches 
ADD COLUMN IF NOT EXISTS is_home TINYINT(1) DEFAULT NULL COMMENT '1=Home, 0=Away';

ALTER TABLE matches 
ADD COLUMN IF NOT EXISTS possession INT DEFAULT NULL COMMENT 'Possession percentage';

ALTER TABLE matches 
ADD COLUMN IF NOT EXISTS shots INT DEFAULT NULL COMMENT 'Total shots';

ALTER TABLE matches 
ADD COLUMN IF NOT EXISTS shots_on_target INT DEFAULT NULL COMMENT 'Shots on target';

ALTER TABLE matches 
ADD COLUMN IF NOT EXISTS pass_accuracy INT DEFAULT NULL COMMENT 'Pass accuracy percentage';

ALTER TABLE matches 
ADD COLUMN IF NOT EXISTS tackles INT DEFAULT NULL COMMENT 'Total tackles';

ALTER TABLE matches 
ADD COLUMN IF NOT EXISTS fouls INT DEFAULT NULL COMMENT 'Fouls committed';

ALTER TABLE matches 
ADD COLUMN IF NOT EXISTS corners INT DEFAULT NULL COMMENT 'Corner kicks';

ALTER TABLE matches 
ADD COLUMN IF NOT EXISTS offsides INT DEFAULT NULL COMMENT 'Offsides';

-- Update existing NULL results to 'pending' for clarity
UPDATE matches SET result = 'pending' WHERE result IS NULL OR result = '';
