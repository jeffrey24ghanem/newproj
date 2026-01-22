
-- Add difficulty and importance fields to matches
ALTER TABLE matches ADD COLUMN difficulty_rating INT DEFAULT 3; -- 1 to 5 stars
ALTER TABLE matches ADD COLUMN importance VARCHAR(20) DEFAULT 'Regular'; -- 'Regular', 'Derby', 'Title Decider', 'Cup Final' etc.
ALTER TABLE matches ADD COLUMN tactic_tag VARCHAR(50) DEFAULT NULL; -- 'Defensive Masterclass', etc.
