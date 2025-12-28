<?php
/**
 * Authentication System Setup Script
 * Run this once to create all necessary tables
 */

require_once 'config.php';

echo "<h1>🐍🪜 Snakes & Ladders - Authentication Setup</h1>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<h2>Creating Authentication Tables...</h2>";
    
    // Users table
    $conn->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password_hash VARCHAR(255),
        display_name VARCHAR(100),
        avatar_url VARCHAR(255),
        bio TEXT,
        facebook_id VARCHAR(100),
        google_id VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_login TIMESTAMP NULL,
        is_active BOOLEAN DEFAULT TRUE,
        verification_token VARCHAR(255),
        is_verified BOOLEAN DEFAULT FALSE,
        INDEX idx_email (email),
        INDEX idx_username (username),
        INDEX idx_facebook_id (facebook_id),
        INDEX idx_google_id (google_id)
    )");
    echo "✅ Users table created<br>";
    
    // User profiles table
    $conn->exec("CREATE TABLE IF NOT EXISTS user_profiles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        theme_preference VARCHAR(50) DEFAULT 'classic',
        sound_enabled BOOLEAN DEFAULT TRUE,
        animations_enabled BOOLEAN DEFAULT TRUE,
        auto_roll_enabled BOOLEAN DEFAULT TRUE,
        board_size_preference INT DEFAULT 100,
        profile_picture_url VARCHAR(255),
        favorite_color VARCHAR(7) DEFAULT '#8B4513',
        bio_extended TEXT,
        location VARCHAR(100),
        website VARCHAR(255),
        total_playtime INT DEFAULT 0,
        highest_score INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    echo "✅ User profiles table created<br>";
    
    // User statistics table
    $conn->exec("CREATE TABLE IF NOT EXISTS user_statistics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        total_games INT DEFAULT 0,
        total_wins INT DEFAULT 0,
        total_losses INT DEFAULT 0,
        snake_hits INT DEFAULT 0,
        boss_snake_hits INT DEFAULT 0,
        ladder_climbs INT DEFAULT 0,
        bonus_jumps INT DEFAULT 0,
        best_time INT DEFAULT NULL,
        average_time INT DEFAULT NULL,
        total_boss_encounters INT DEFAULT 0,
        consecutive_wins INT DEFAULT 0,
        max_consecutive_wins INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    echo "✅ User statistics table created<br>";
    
    // Games table
    $conn->exec("CREATE TABLE IF NOT EXISTS games (
        id INT AUTO_INCREMENT PRIMARY KEY,
        game_uuid VARCHAR(36) UNIQUE NOT NULL,
        players_data JSON NOT NULL,
        board_size INT DEFAULT 100,
        theme VARCHAR(50) DEFAULT 'classic',
        snakes_ladders JSON,
        boss_snakes JSON,
        bonus_items JSON,
        current_player INT DEFAULT 0,
        turn_number INT DEFAULT 1,
        game_stats JSON,
        boss_encounters JSON,
        winner_id INT,
        game_duration INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (winner_id) REFERENCES users(id) ON DELETE SET NULL,
        INDEX idx_created_at (created_at),
        INDEX idx_winner_id (winner_id),
        INDEX idx_game_uuid (game_uuid)
    )");
    echo "✅ Games table created<br>";
    
    // Game participants table
    $conn->exec("CREATE TABLE IF NOT EXISTS game_participants (
        id INT AUTO_INCREMENT PRIMARY KEY,
        game_id INT NOT NULL,
        user_id INT,
        player_name VARCHAR(100),
        player_color VARCHAR(7),
        final_position INT,
        finish_rank INT,
        finish_time INT,
        is_ai BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
        INDEX idx_game_id (game_id),
        INDEX idx_user_id (user_id)
    )");
    echo "✅ Game participants table created<br>";
    
    // Friends table
    $conn->exec("CREATE TABLE IF NOT EXISTS friends (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        friend_id INT NOT NULL,
        status ENUM('pending', 'accepted', 'blocked') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (friend_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_friendship (user_id, friend_id),
        INDEX idx_user_id (user_id),
        INDEX idx_friend_id (friend_id),
        INDEX idx_status (status)
    )");
    echo "✅ Friends table created<br>";
    
    // Invitations table
    $conn->exec("CREATE TABLE IF NOT EXISTS invitations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        invitation_uuid VARCHAR(36) UNIQUE NOT NULL,
        sender_id INT NOT NULL,
        recipient_id INT,
        recipient_email VARCHAR(100),
        game_id INT,
        status ENUM('pending', 'accepted', 'declined', 'expired') DEFAULT 'pending',
        invitation_message TEXT,
        expires_at TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE SET NULL,
        INDEX idx_sender_id (sender_id),
        INDEX idx_recipient_id (recipient_id),
        INDEX idx_status (status),
        INDEX idx_invitation_uuid (invitation_uuid)
    )");
    echo "✅ Invitations table created<br>";
    
    // Social shares table
    $conn->exec("CREATE TABLE IF NOT EXISTS social_shares (
        id INT AUTO_INCREMENT PRIMARY KEY,
        share_uuid VARCHAR(36) UNIQUE NOT NULL,
        user_id INT NOT NULL,
        game_id INT,
        share_type ENUM('facebook', 'twitter', 'whatsapp', 'email', 'link') NOT NULL,
        share_message TEXT,
        statistics_shared JSON,
        shared_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        view_count INT DEFAULT 0,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE SET NULL,
        INDEX idx_user_id (user_id),
        INDEX idx_share_type (share_type),
        INDEX idx_shared_at (shared_at)
    )");
    echo "✅ Social shares table created<br>";
    
    // Achievements table
    $conn->exec("CREATE TABLE IF NOT EXISTS achievements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        achievement_key VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        icon VARCHAR(50),
        category ENUM('gameplay', 'social', 'progression', 'special') DEFAULT 'gameplay',
        condition_type VARCHAR(50),
        condition_value INT,
        points INT DEFAULT 0,
        is_hidden BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "✅ Achievements table created<br>";
    
    // User achievements table
    $conn->exec("CREATE TABLE IF NOT EXISTS user_achievements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        achievement_id INT NOT NULL,
        unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_achievement (user_id, achievement_id),
        INDEX idx_user_id (user_id)
    )");
    echo "✅ User achievements table created<br>";
    
    // Notifications table
    $conn->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        notification_type ENUM('friend_request', 'game_invite', 'achievement', 'share', 'message') DEFAULT 'message',
        title VARCHAR(200),
        message TEXT,
        related_user_id INT,
        related_game_id INT,
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (related_user_id) REFERENCES users(id) ON DELETE SET NULL,
        FOREIGN KEY (related_game_id) REFERENCES games(id) ON DELETE SET NULL,
        INDEX idx_user_id (user_id),
        INDEX idx_is_read (is_read),
        INDEX idx_created_at (created_at)
    )");
    echo "✅ Notifications table created<br>";
    
    // Sessions table
    $conn->exec("CREATE TABLE IF NOT EXISTS sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        session_token VARCHAR(255) UNIQUE NOT NULL,
        user_id INT NOT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NULL,
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_session_token (session_token),
        INDEX idx_user_id (user_id),
        INDEX idx_expires_at (expires_at)
    )");
    echo "✅ Sessions table created<br>";
    
    // Insert default achievements
    $achievements = [
        ['first_game', 'First Steps', 'Play your first game', '🎮', 'gameplay', 'games_played', 1, 10],
        ['first_win', 'Victory!', 'Win your first game', '🏆', 'gameplay', 'games_won', 1, 25],
        ['veteran_player', 'Veteran Player', 'Play 10 games', '🎯', 'progression', 'games_played', 10, 50],
        ['champion', 'Champion', 'Win 5 games', '👑', 'progression', 'games_won', 5, 100],
        ['snake_charmer', 'Snake Charmer', 'Hit 10 snakes', '🐍', 'gameplay', 'snake_hits', 10, 30],
        ['ladder_master', 'Ladder Master', 'Climb 10 ladders', '🪜', 'gameplay', 'ladder_climbs', 10, 30],
        ['lucky_roller', 'Lucky Roller', 'Roll 5 sixes in a row', '🎲', 'special', 'consecutive_sixes', 5, 75],
        ['social_butterfly', 'Social Butterfly', 'Add 5 friends', '👥', 'social', 'friends_added', 5, 60],
        ['share_master', 'Share Master', 'Share game 10 times', '📤', 'social', 'shares', 10, 40],
        ['boss_slayer', 'Boss Slayer', 'Encounter 10 boss snakes', '🐲', 'special', 'boss_encounters', 10, 80]
    ];
    
    $stmt = $conn->prepare(
        "INSERT IGNORE INTO achievements (achievement_key, name, description, icon, category, condition_type, condition_value, points) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    
    foreach ($achievements as $achievement) {
        $stmt->execute($achievement);
    }
    echo "✅ Default achievements inserted<br>";
    
    echo "<div style='background: rgba(144, 238, 144, 0.3); padding: 20px; border: 2px solid #228B22; border-radius: 8px; margin-top: 20px;'>";
    echo "<h2 style='color: #2d5016;'>✅ Setup Complete!</h2>";
    echo "<p>All authentication tables have been created successfully.</p>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ol>";
    echo "<li>Go to <a href='../auth.html'>auth.html</a> to register and login</li>";
    echo "<li>Create your account</li>";
    echo "<li>Start playing and sharing!</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: rgba(255, 182, 193, 0.3); padding: 20px; border: 2px solid #DC143C; border-radius: 8px; margin-top: 20px;'>";
    echo "<h2 style='color: #8B0000;'>❌ Setup Failed</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database connection and try again.</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Setup</title>
    <style>
        body {
            font-family: 'Times New Roman', serif;
            background: linear-gradient(135deg, #8B4513 0%, #CD853F 100%);
            padding: 40px;
            color: #2F1B14;
        }
        h1, h2 {
            color: #8B4513;
        }
        a {
            color: #DAA520;
            text-decoration: none;
            font-weight: bold;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
</body>
</html>
