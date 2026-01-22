-- Add potential_rating and weekly_wage to players
ALTER TABLE players ADD COLUMN potential_rating INT DEFAULT NULL AFTER overall_rating;
ALTER TABLE players ADD COLUMN weekly_wage DECIMAL(10,2) DEFAULT 0.00 AFTER contract_type;

-- Add potential_rating to transfer_targets
ALTER TABLE transfer_targets ADD COLUMN potential_rating INT DEFAULT NULL AFTER overall_rating;
