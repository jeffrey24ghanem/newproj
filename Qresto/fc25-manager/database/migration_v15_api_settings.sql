-- Migration v15: API Settings
-- Stores API keys and user preferences for external services

CREATE TABLE IF NOT EXISTS user_settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    setting_key VARCHAR(50) NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY idx_user_key (user_id, setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default placeholder for Gemini Model
INSERT IGNORE INTO user_settings (user_id, setting_key, setting_value) 
SELECT user_id, 'gemini_model', 'gemini-1.5-flash' FROM users;
