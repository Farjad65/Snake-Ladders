<?php
// Database configuration for XAMPP
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'snakes_ladders');

// Game configuration
define('GAME_VERSION', '1.0.0');
define('MAX_PLAYERS', 6);
define('DEFAULT_BOARD_SIZE', 100);

// Session configuration
session_start();

// Database connection
class Database {
    private $connection;
    
    public function __construct() {
        try {
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        } catch (PDOException $e) {
            // If database doesn't exist, create it
            $this->createDatabase();
        }
    }
    
    private function createDatabase() {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
            
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
            
            $this->createTables();
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    
    private function createTables() {
        $queries = [
            // Users table
            "CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) UNIQUE NOT NULL,
                email VARCHAR(100) UNIQUE,
                password_hash VARCHAR(255),
                display_name VARCHAR(100),
                avatar_url VARCHAR(255),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_login TIMESTAMP NULL,
                is_guest BOOLEAN DEFAULT FALSE,
                total_games INT DEFAULT 0,
                total_wins INT DEFAULT 0,
                total_losses INT DEFAULT 0
            )",
            
            // Games table
            "CREATE TABLE IF NOT EXISTS games (
                id INT AUTO_INCREMENT PRIMARY KEY,
                game_mode ENUM('local', 'ai', 'online') NOT NULL,
                board_size INT NOT NULL DEFAULT 100,
                dice_count INT NOT NULL DEFAULT 1,
                player_count INT NOT NULL,
                winner_id INT,
                game_duration INT,
                total_moves INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                finished_at TIMESTAMP NULL,
                game_state JSON,
                FOREIGN KEY (winner_id) REFERENCES users(id)
            )",
            
            // Game participants table
            "CREATE TABLE IF NOT EXISTS game_participants (
                id INT AUTO_INCREMENT PRIMARY KEY,
                game_id INT NOT NULL,
                user_id INT,
                player_name VARCHAR(100) NOT NULL,
                player_color VARCHAR(7) NOT NULL,
                final_position INT DEFAULT 0,
                total_moves INT DEFAULT 0,
                snake_hits INT DEFAULT 0,
                ladder_climbs INT DEFAULT 0,
                average_roll DECIMAL(4,2) DEFAULT 0,
                is_ai BOOLEAN DEFAULT FALSE,
                is_winner BOOLEAN DEFAULT FALSE,
                FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )",
            
            // Statistics table
            "CREATE TABLE IF NOT EXISTS user_statistics (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                stat_name VARCHAR(50) NOT NULL,
                stat_value DECIMAL(10,2) NOT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY unique_user_stat (user_id, stat_name)
            )",
            
            // Achievements table
            "CREATE TABLE IF NOT EXISTS achievements (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                description TEXT,
                icon VARCHAR(50),
                condition_type ENUM('games_played', 'games_won', 'snake_hits', 'ladder_climbs', 'perfect_rolls') NOT NULL,
                condition_value INT NOT NULL,
                points INT DEFAULT 0
            )",
            
            // User achievements table
            "CREATE TABLE IF NOT EXISTS user_achievements (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                achievement_id INT NOT NULL,
                earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE,
                UNIQUE KEY unique_user_achievement (user_id, achievement_id)
            )"
        ];
        
        foreach ($queries as $query) {
            $this->connection->exec($query);
        }
        
        $this->insertDefaultAchievements();
    }
    
    private function insertDefaultAchievements() {
        $achievements = [
            ['First Steps', 'Play your first game', '🎮', 'games_played', 1, 10],
            ['Getting Started', 'Win your first game', '🏆', 'games_won', 1, 25],
            ['Experienced Player', 'Play 10 games', '🎯', 'games_played', 10, 50],
            ['Champion', 'Win 5 games', '👑', 'games_won', 5, 100],
            ['Snake Charmer', 'Hit 10 snakes', '🐍', 'snake_hits', 10, 30],
            ['Ladder Master', 'Climb 10 ladders', '🪜', 'ladder_climbs', 10, 30],
            ['Lucky Roller', 'Roll maximum 5 times', '🎲', 'perfect_rolls', 5, 75]
        ];
        
        $stmt = $this->connection->prepare(
            "INSERT IGNORE INTO achievements (name, description, icon, condition_type, condition_value, points) 
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        
        foreach ($achievements as $achievement) {
            $stmt->execute($achievement);
        }
    }
    
    public function getConnection() {
        return $this->connection;
    }
}

// Utility functions
function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function generateGuestUsername() {
    return 'Guest_' . uniqid();
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function errorResponse($message, $status = 400) {
    jsonResponse(['error' => $message], $status);
}

// Initialize database
$db = new Database();
?>