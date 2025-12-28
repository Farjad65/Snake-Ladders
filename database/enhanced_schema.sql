-- Enhanced Snakes & Ladders Database Schema
-- This extends the existing database with boss snake and bonus features

-- Enhanced Games Table
CREATE TABLE IF NOT EXISTS enhanced_games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    players_data JSON NOT NULL,
    board_size INT NOT NULL DEFAULT 100,
    theme VARCHAR(50) NOT NULL DEFAULT 'classic',
    snakes_ladders JSON NOT NULL,
    boss_snakes JSON DEFAULT NULL,
    bonus_items JSON DEFAULT NULL,
    current_player INT NOT NULL DEFAULT 0,
    turn_number INT NOT NULL DEFAULT 1,
    game_stats JSON DEFAULT NULL,
    boss_encounters JSON DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_created_at (created_at),
    INDEX idx_board_size (board_size)
);

-- Enhanced Statistics Table
CREATE TABLE IF NOT EXISTS enhanced_statistics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_name VARCHAR(100) NOT NULL,
    total_games INT NOT NULL DEFAULT 0,
    total_wins INT NOT NULL DEFAULT 0,
    snake_hits INT NOT NULL DEFAULT 0,
    boss_snake_hits INT NOT NULL DEFAULT 0,
    ladder_climbs INT NOT NULL DEFAULT 0,
    bonus_jumps INT NOT NULL DEFAULT 0,
    best_time INT DEFAULT NULL,
    total_boss_encounters INT NOT NULL DEFAULT 0,
    total_bonus_collected INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_player (player_name),
    INDEX idx_total_wins (total_wins),
    INDEX idx_win_rate (total_wins, total_games)
);

-- Enhanced Achievements Table
CREATE TABLE IF NOT EXISTS enhanced_achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_name VARCHAR(100) NOT NULL,
    achievement_id VARCHAR(50) NOT NULL,
    achievement_name VARCHAR(200) NOT NULL,
    description TEXT,
    achievement_type ENUM('general', 'boss', 'bonus', 'speed', 'streak') DEFAULT 'general',
    unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_player_achievement (player_name, achievement_id),
    INDEX idx_player_name (player_name),
    INDEX idx_achievement_type (achievement_type)
);

-- Boss Encounters Table
CREATE TABLE IF NOT EXISTS boss_encounters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_name VARCHAR(100) NOT NULL,
    boss_type VARCHAR(50) NOT NULL DEFAULT 'boss_snake',
    boss_position INT NOT NULL,
    damage_dealt INT NOT NULL,
    player_position_before INT NOT NULL,
    player_position_after INT NOT NULL,
    encounter_duration INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_player_name (player_name),
    INDEX idx_boss_type (boss_type),
    INDEX idx_created_at (created_at)
);

-- Game Events Table (for detailed logging)
CREATE TABLE IF NOT EXISTS game_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    game_id INT,
    event_type ENUM('move', 'snake_hit', 'boss_encounter', 'ladder_climb', 'bonus_collect', 'win') NOT NULL,
    event_data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (game_id) REFERENCES enhanced_games(id) ON DELETE CASCADE,
    INDEX idx_game_id (game_id),
    INDEX idx_event_type (event_type),
    INDEX idx_created_at (created_at)
);

-- Bonus Items Table (for tracking bonus types and effects)
CREATE TABLE IF NOT EXISTS bonus_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bonus_type ENUM('jump', 'shield', 'double') NOT NULL,
    bonus_name VARCHAR(100) NOT NULL,
    description TEXT,
    effect_value INT DEFAULT 0,
    rarity ENUM('common', 'rare', 'epic', 'legendary') DEFAULT 'common',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default bonus items
INSERT IGNORE INTO bonus_items (bonus_type, bonus_name, description, effect_value, rarity) VALUES
('jump', 'Lightning Jump', 'Leap forward 5-15 spaces instantly', 10, 'common'),
('shield', 'Snake Shield', 'Protects from the next snake encounter', 1, 'rare'),
('double', 'Double Dice', 'Next dice roll is doubled', 2, 'epic');

-- Boss Snake Types Table
CREATE TABLE IF NOT EXISTS boss_snake_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    boss_name VARCHAR(100) NOT NULL,
    min_damage INT NOT NULL DEFAULT 15,
    max_damage INT NOT NULL DEFAULT 30,
    appearance_chance DECIMAL(3,2) NOT NULL DEFAULT 0.02,
    special_ability TEXT,
    rarity ENUM('common', 'rare', 'epic', 'legendary') DEFAULT 'rare',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default boss snake types
INSERT IGNORE INTO boss_snake_types (boss_name, min_damage, max_damage, appearance_chance, special_ability, rarity) VALUES
('Ancient Serpent', 15, 25, 0.02, 'Moves randomly across the board', 'rare'),
('Dragon Snake', 20, 35, 0.01, 'Causes massive damage and glowing effects', 'epic'),
('Shadow Viper', 10, 20, 0.03, 'Appears suddenly and disappears quickly', 'common');

-- Player Profiles Table (extended)
CREATE TABLE IF NOT EXISTS player_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_name VARCHAR(100) NOT NULL UNIQUE,
    display_name VARCHAR(100),
    avatar_url VARCHAR(255),
    favorite_theme VARCHAR(50) DEFAULT 'classic',
    preferred_board_size INT DEFAULT 100,
    total_playtime INT DEFAULT 0,
    highest_score INT DEFAULT 0,
    favorite_bonus VARCHAR(50),
    boss_defeats INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_player_name (player_name),
    INDEX idx_highest_score (highest_score)
);

-- Leaderboard View
CREATE OR REPLACE VIEW enhanced_leaderboard AS
SELECT 
    es.player_name,
    es.total_games,
    es.total_wins,
    ROUND((es.total_wins / GREATEST(es.total_games, 1)) * 100, 1) as win_rate,
    es.best_time,
    es.snake_hits,
    es.boss_snake_hits,
    es.ladder_climbs,
    es.bonus_jumps,
    es.total_boss_encounters,
    es.total_bonus_collected,
    (es.total_wins * 10 + es.bonus_jumps * 5 + es.ladder_climbs * 2 - es.snake_hits - es.boss_snake_hits * 3) as score,
    pp.display_name,
    pp.avatar_url,
    pp.favorite_theme
FROM enhanced_statistics es
LEFT JOIN player_profiles pp ON es.player_name = pp.player_name
WHERE es.total_games > 0
ORDER BY score DESC, win_rate DESC, es.total_wins DESC, es.best_time ASC;

-- Boss Encounter Statistics View
CREATE OR REPLACE VIEW boss_encounter_stats AS
SELECT 
    boss_type,
    COUNT(*) as total_encounters,
    AVG(damage_dealt) as avg_damage,
    MAX(damage_dealt) as max_damage,
    MIN(damage_dealt) as min_damage,
    COUNT(DISTINCT player_name) as unique_players,
    DATE(created_at) as encounter_date
FROM boss_encounters
GROUP BY boss_type, DATE(created_at)
ORDER BY encounter_date DESC, total_encounters DESC;

-- Game Performance View
CREATE OR REPLACE VIEW game_performance AS
SELECT 
    DATE(created_at) as game_date,
    COUNT(*) as games_played,
    AVG(turn_number) as avg_turns,
    AVG(JSON_EXTRACT(game_stats, '$.totalMoves')) as avg_moves,
    COUNT(DISTINCT JSON_EXTRACT(players_data, '$[0].name')) as unique_players,
    board_size,
    theme
FROM enhanced_games
GROUP BY DATE(created_at), board_size, theme
ORDER BY game_date DESC;