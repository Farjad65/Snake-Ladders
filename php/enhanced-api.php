<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'config.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    $pdo = new PDO($dsn, $username, $password, $options);
    
    switch ($action) {
        case 'test_connection':
            echo json_encode(['success' => true, 'message' => 'Database connected']);
            break;
            
        case 'save_game':
            $gameId = saveEnhancedGame($pdo, $input);
            echo json_encode(['success' => true, 'gameId' => $gameId]);
            break;
            
        case 'load_game':
            $gameData = loadEnhancedGame($pdo, $input['gameId']);
            echo json_encode(['success' => true, 'gameData' => $gameData]);
            break;
            
        case 'save_stats':
            saveEnhancedPlayerStats($pdo, $input);
            echo json_encode(['success' => true]);
            break;
            
        case 'get_leaderboard':
            $leaderboard = getEnhancedLeaderboard($pdo);
            echo json_encode(['success' => true, 'leaderboard' => $leaderboard]);
            break;
            
        case 'save_achievement':
            saveAchievement($pdo, $input);
            echo json_encode(['success' => true]);
            break;
            
        case 'get_boss_events':
            $events = getBossEvents($pdo);
            echo json_encode(['success' => true, 'events' => $events]);
            break;
            
        case 'save_boss_encounter':
            saveBossEncounter($pdo, $input);
            echo json_encode(['success' => true]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function saveEnhancedGame($pdo, $data) {
    $stmt = $pdo->prepare("
        INSERT INTO enhanced_games (
            players_data, board_size, theme, snakes_ladders, 
            boss_snakes, bonus_items, current_player, turn_number, 
            game_stats, boss_encounters, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ON DUPLICATE KEY UPDATE
            players_data = VALUES(players_data),
            snakes_ladders = VALUES(snakes_ladders),
            boss_snakes = VALUES(boss_snakes),
            bonus_items = VALUES(bonus_items),
            current_player = VALUES(current_player),
            turn_number = VALUES(turn_number),
            game_stats = VALUES(game_stats),
            boss_encounters = VALUES(boss_encounters),
            updated_at = NOW()
    ");
    
    $stmt->execute([
        json_encode($data['players']),
        $data['boardSize'],
        $data['theme'],
        json_encode($data['snakesAndLadders']),
        json_encode($data['bossSnakes'] ?? []),
        json_encode($data['bonusItems'] ?? []),
        $data['currentPlayer'],
        $data['turn'],
        json_encode($data['stats']),
        json_encode($data['bossEncounters'] ?? [])
    ]);
    
    return $pdo->lastInsertId();
}

function loadEnhancedGame($pdo, $gameId) {
    $stmt = $pdo->prepare("SELECT * FROM enhanced_games WHERE id = ?");
    $stmt->execute([$gameId]);
    $game = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($game) {
        return [
            'players' => json_decode($game['players_data'], true),
            'boardSize' => $game['board_size'],
            'theme' => $game['theme'],
            'snakesAndLadders' => json_decode($game['snakes_ladders'], true),
            'bossSnakes' => json_decode($game['boss_snakes'], true) ?? [],
            'bonusItems' => json_decode($game['bonus_items'], true) ?? [],
            'currentPlayer' => $game['current_player'],
            'turn' => $game['turn_number'],
            'stats' => json_decode($game['game_stats'], true),
            'bossEncounters' => json_decode($game['boss_encounters'], true) ?? []
        ];
    }
    
    return null;
}
function saveEnhancedPlayerStats($pdo, $data) {
    $stmt = $pdo->prepare("
        INSERT INTO enhanced_statistics (
            player_name, total_games, total_wins, snake_hits, 
            boss_snake_hits, ladder_climbs, bonus_jumps, best_time,
            total_boss_encounters, total_bonus_collected, 
            created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ON DUPLICATE KEY UPDATE
            total_games = VALUES(total_games),
            total_wins = VALUES(total_wins),
            snake_hits = VALUES(snake_hits),
            boss_snake_hits = VALUES(boss_snake_hits),
            ladder_climbs = VALUES(ladder_climbs),
            bonus_jumps = VALUES(bonus_jumps),
            best_time = LEAST(IFNULL(best_time, 999999), VALUES(best_time)),
            total_boss_encounters = VALUES(total_boss_encounters),
            total_bonus_collected = VALUES(total_bonus_collected),
            updated_at = NOW()
    ");
    
    $stats = $data['stats'];
    $stmt->execute([
        $data['playerName'],
        $stats['totalGames'],
        $stats['totalWins'],
        $stats['snakeHits'],
        $stats['bossSnakeHits'] ?? 0,
        $stats['ladderClimbs'],
        $stats['bonusJumps'] ?? 0,
        $stats['bestTime'] ?? null,
        $stats['totalBossEncounters'] ?? 0,
        $stats['totalBonusCollected'] ?? 0
    ]);
}

function getEnhancedLeaderboard($pdo) {
    $stmt = $pdo->prepare("
        SELECT 
            player_name,
            total_games,
            total_wins,
            ROUND((total_wins / GREATEST(total_games, 1)) * 100, 1) as win_rate,
            best_time,
            snake_hits,
            boss_snake_hits,
            ladder_climbs,
            bonus_jumps,
            total_boss_encounters,
            total_bonus_collected,
            (total_wins * 10 + bonus_jumps * 5 + ladder_climbs * 2 - snake_hits - boss_snake_hits * 3) as score
        FROM enhanced_statistics 
        WHERE total_games > 0
        ORDER BY score DESC, win_rate DESC, total_wins DESC, best_time ASC
        LIMIT 20
    ");
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function saveAchievement($pdo, $data) {
    $stmt = $pdo->prepare("
        INSERT INTO enhanced_achievements (
            player_name, achievement_id, achievement_name, 
            description, achievement_type, unlocked_at
        ) VALUES (?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE unlocked_at = NOW()
    ");
    
    $stmt->execute([
        $data['playerName'],
        $data['achievementId'],
        $data['achievementName'],
        $data['description'],
        $data['achievementType'] ?? 'general'
    ]);
}

function getBossEvents($pdo) {
    $stmt = $pdo->prepare("
        SELECT 
            boss_type,
            COUNT(*) as encounter_count,
            AVG(damage_dealt) as avg_damage,
            MAX(damage_dealt) as max_damage,
            DATE(created_at) as event_date
        FROM boss_encounters 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY boss_type, DATE(created_at)
        ORDER BY created_at DESC
    ");
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function saveBossEncounter($pdo, $data) {
    $stmt = $pdo->prepare("
        INSERT INTO boss_encounters (
            player_name, boss_type, boss_position, damage_dealt,
            player_position_before, player_position_after, 
            encounter_duration, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $data['playerName'],
        $data['bossType'] ?? 'boss_snake',
        $data['bossPosition'],
        $data['damageDealt'],
        $data['playerPositionBefore'],
        $data['playerPositionAfter'],
        $data['encounterDuration'] ?? 0
    ]);
}

// Utility functions
function generateGameCode() {
    return strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
}

function validateGameData($data) {
    $required = ['players', 'boardSize', 'theme'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            return false;
        }
    }
    return true;
}

function logGameEvent($pdo, $gameId, $eventType, $eventData) {
    $stmt = $pdo->prepare("
        INSERT INTO game_events (
            game_id, event_type, event_data, created_at
        ) VALUES (?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $gameId,
        $eventType,
        json_encode($eventData)
    ]);
}
?>