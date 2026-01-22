-- Add match_round column for phases (Group Stage, RO16, etc.)
ALTER TABLE matches ADD COLUMN match_round VARCHAR(50) DEFAULT NULL;
