<?php
require_once 'config.php';

// Set CORS headers for frontend access
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Get request method and endpoint
$method = $_SERVER['REQUEST_METHOD'];
$request = $_SERVER['REQUEST_URI'];
$path = parse_url($request, PHP_URL_PATH);
$pathParts = explode('/', trim($path, '/'));

// Remove 'php' and 'api.php' from path parts
$pathParts = array_filter($pathParts, function($part) {
    return $part !== 'php' && $part !== 'api.php';
});
$pathParts = array_values($pathParts);

// Route requests
try {
    switch ($method) {
        case 'GET':
            handleGetRequest($pathParts);
            break;
        case 'POST':
            handlePostRequest($pathParts);
            break;
        case 'PUT':
            handlePutRequest($pathParts);
            break;
        case 'DELETE':
            handleDeleteRequest($pathParts);
            break;
        default:
            errorResponse('Method not allowed', 405);
    }
} catch (Exception $e) {
    errorResponse('Server error: ' . $e->getMessage(), 500);
}

function handleGetRequest($pathParts) {
    global $db;
    
    if (empty($pathParts)) {
        jsonResponse(['message' => 'Snakes & Ladders API v1.0']);
        return;
    }
    
    switch ($pathParts[0]) {
        case 'users':
            if (isset($pathParts[1])) {
                getUser($pathParts[1]);
            } else {
                getUsers();
            }
            break;
            
        case 'games':
            if (isset($pathParts[1])) {
                getGame($pathParts[1]);
            } else {
                getGames();
            }
            break;
            
        case 'leaderboard':
            getLeaderboard();
            break;
            
        case 'statistics':
            if (isset($pathParts[1])) {
                getUserStatistics($pathParts[1]);
            }
            break;
            
        case 'achievements':
            if (isset($pathParts[1])) {
                getUserAchievements($pathParts[1]);
            } else {
                getAllAchievements();
            }
            break;
            
        case 'friends':
            if (isset($pathParts[1])) {
                getUserFriends($pathParts[1]);
            }
            break;
            
        case 'profile':
            if (isset($pathParts[1])) {
                getUserProfile($pathParts[1]);
            }
            break;
            
        case 'search':
            if (isset($pathParts[1]) && $pathParts[1] === 'users') {
                searchUsers();
            }
            break;
            
        default:
            errorResponse('Endpoint not found', 404);
    }
}

function handlePostRequest($pathParts) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (empty($pathParts)) {
        errorResponse('Endpoint required', 400);
        return;
    }
    
    switch ($pathParts[0]) {
        case 'users':
            createUser($input);
            break;
            
        case 'games':
            createGame($input);
            break;
            
        case 'login':
            loginUser($input);
            break;
            
        case 'guest':
            createGuestUser();
            break;
            
        case 'friends':
            if (isset($pathParts[1]) && $pathParts[1] === 'request') {
                sendFriendRequest($input);
            } elseif (isset($pathParts[1]) && $pathParts[1] === 'accept') {
                acceptFriendRequest($input);
            }
            break;
            
        case 'share':
            createShare($input);
            break;
            
        case 'invite':
            createGameInvitation($input);
            break;
            
        default:
            errorResponse('Endpoint not found', 404);
    }
}

function handlePutRequest($pathParts) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (count($pathParts) < 2) {
        errorResponse('ID required for update', 400);
        return;
    }
    
    switch ($pathParts[0]) {
        case 'games':
            updateGame($pathParts[1], $input);
            break;
            
        case 'users':
            updateUser($pathParts[1], $input);
            break;
            
        case 'profile':
            updateProfile($pathParts[1], $input);
            break;
            
        default:
            errorResponse('Endpoint not found', 404);
    }
}

function handleDeleteRequest($pathParts) {
    if (count($pathParts) < 2) {
        errorResponse('ID required for deletion', 400);
        return;
    }
    
    switch ($pathParts[0]) {
        case 'games':
            deleteGame($pathParts[1]);
            break;
            
        default:
            errorResponse('Endpoint not found', 404);
    }
}

// User functions
function createUser($data) {
    global $db;
    
    $username = sanitizeInput($data['username'] ?? '');
    $email = sanitizeInput($data['email'] ?? '');
    $displayName = sanitizeInput($data['display_name'] ?? $username);
    $password = $data['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        errorResponse('Username and password required');
    }
    
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        $stmt = $db->getConnection()->prepare(
            "INSERT INTO users (username, email, display_name, password_hash) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$username, $email, $displayName, $passwordHash]);
        
        $userId = $db->getConnection()->lastInsertId();
        
        jsonResponse([
            'id' => $userId,
            'username' => $username,
            'display_name' => $displayName,
            'message' => 'User created successfully'
        ], 201);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            errorResponse('Username or email already exists');
        } else {
            errorResponse('Failed to create user');
        }
    }
}

function createGuestUser() {
    global $db;
    
    $username = generateGuestUsername();
    $displayName = 'Guest Player';
    
    try {
        $stmt = $db->getConnection()->prepare(
            "INSERT INTO users (username, display_name, is_guest) VALUES (?, ?, TRUE)"
        );
        $stmt->execute([$username, $displayName]);
        
        $userId = $db->getConnection()->lastInsertId();
        
        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $username;
        $_SESSION['is_guest'] = true;
        
        jsonResponse([
            'id' => $userId,
            'username' => $username,
            'display_name' => $displayName,
            'is_guest' => true,
            'message' => 'Guest user created successfully'
        ], 201);
    } catch (PDOException $e) {
        errorResponse('Failed to create guest user');
    }
}

function loginUser($data) {
    global $db;
    
    $username = sanitizeInput($data['username'] ?? '');
    $password = $data['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        errorResponse('Username and password required');
    }
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT id, username, display_name, password_hash FROM users WHERE username = ? AND is_guest = FALSE"
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Update last login
            $updateStmt = $db->getConnection()->prepare(
                "UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?"
            );
            $updateStmt->execute([$user['id']]);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_guest'] = false;
            
            jsonResponse([
                'id' => $user['id'],
                'username' => $user['username'],
                'display_name' => $user['display_name'],
                'message' => 'Login successful'
            ]);
        } else {
            errorResponse('Invalid credentials', 401);
        }
    } catch (PDOException $e) {
        errorResponse('Login failed');
    }
}

function getUser($userId) {
    global $db;
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT id, username, display_name, created_at, total_games, total_wins, total_losses 
             FROM users WHERE id = ?"
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user) {
            jsonResponse($user);
        } else {
            errorResponse('User not found', 404);
        }
    } catch (PDOException $e) {
        errorResponse('Failed to fetch user');
    }
}

function getUsers() {
    global $db;
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT id, username, display_name, total_games, total_wins 
             FROM users WHERE is_guest = FALSE 
             ORDER BY total_wins DESC, total_games DESC 
             LIMIT 50"
        );
        $stmt->execute();
        $users = $stmt->fetchAll();
        
        jsonResponse($users);
    } catch (PDOException $e) {
        errorResponse('Failed to fetch users');
    }
}

// Game functions
function createGame($data) {
    global $db;
    
    $gameMode = sanitizeInput($data['game_mode'] ?? 'local');
    $boardSize = intval($data['board_size'] ?? DEFAULT_BOARD_SIZE);
    $diceCount = intval($data['dice_count'] ?? 1);
    $playerCount = intval($data['player_count'] ?? 2);
    $players = $data['players'] ?? [];
    
    if ($playerCount > MAX_PLAYERS) {
        errorResponse('Too many players');
    }
    
    try {
        $db->getConnection()->beginTransaction();
        
        // Create game record
        $stmt = $db->getConnection()->prepare(
            "INSERT INTO games (game_mode, board_size, dice_count, player_count) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$gameMode, $boardSize, $diceCount, $playerCount]);
        
        $gameId = $db->getConnection()->lastInsertId();
        
        // Add players
        $playerStmt = $db->getConnection()->prepare(
            "INSERT INTO game_participants (game_id, user_id, player_name, player_color, is_ai) VALUES (?, ?, ?, ?, ?)"
        );
        
        foreach ($players as $player) {
            $userId = isset($player['user_id']) ? $player['user_id'] : null;
            $playerName = sanitizeInput($player['name']);
            $playerColor = sanitizeInput($player['color']);
            $isAI = $player['is_ai'] ?? false;
            
            $playerStmt->execute([$gameId, $userId, $playerName, $playerColor, $isAI]);
        }
        
        $db->getConnection()->commit();
        
        jsonResponse([
            'game_id' => $gameId,
            'message' => 'Game created successfully'
        ], 201);
    } catch (PDOException $e) {
        $db->getConnection()->rollBack();
        errorResponse('Failed to create game');
    }
}

function updateGame($gameId, $data) {
    global $db;
    
    try {
        $db->getConnection()->beginTransaction();
        
        // Update game record
        $updates = [];
        $params = [];
        
        if (isset($data['winner_id'])) {
            $updates[] = "winner_id = ?";
            $params[] = $data['winner_id'];
        }
        
        if (isset($data['game_duration'])) {
            $updates[] = "game_duration = ?";
            $params[] = intval($data['game_duration']);
        }
        
        if (isset($data['total_moves'])) {
            $updates[] = "total_moves = ?";
            $params[] = intval($data['total_moves']);
        }
        
        if (isset($data['game_state'])) {
            $updates[] = "game_state = ?";
            $params[] = json_encode($data['game_state']);
        }
        
        if (isset($data['finished'])) {
            $updates[] = "finished_at = CURRENT_TIMESTAMP";
        }
        
        if (!empty($updates)) {
            $params[] = $gameId;
            $stmt = $db->getConnection()->prepare(
                "UPDATE games SET " . implode(", ", $updates) . " WHERE id = ?"
            );
            $stmt->execute($params);
        }
        
        // Update player statistics
        if (isset($data['players'])) {
            $playerStmt = $db->getConnection()->prepare(
                "UPDATE game_participants SET 
                 final_position = ?, total_moves = ?, snake_hits = ?, 
                 ladder_climbs = ?, average_roll = ?, is_winner = ?
                 WHERE game_id = ? AND player_name = ?"
            );
            
            foreach ($data['players'] as $player) {
                $playerStmt->execute([
                    $player['position'],
                    $player['moves'],
                    $player['snake_hits'],
                    $player['ladder_climbs'],
                    $player['average_roll'],
                    $player['is_winner'] ?? false,
                    $gameId,
                    $player['name']
                ]);
            }
        }
        
        $db->getConnection()->commit();
        
        jsonResponse(['message' => 'Game updated successfully']);
    } catch (PDOException $e) {
        $db->getConnection()->rollBack();
        errorResponse('Failed to update game');
    }
}

function getGame($gameId) {
    global $db;
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT g.*, u.username as winner_username 
             FROM games g 
             LEFT JOIN users u ON g.winner_id = u.id 
             WHERE g.id = ?"
        );
        $stmt->execute([$gameId]);
        $game = $stmt->fetch();
        
        if ($game) {
            // Get players
            $playerStmt = $db->getConnection()->prepare(
                "SELECT * FROM game_participants WHERE game_id = ?"
            );
            $playerStmt->execute([$gameId]);
            $game['players'] = $playerStmt->fetchAll();
            
            jsonResponse($game);
        } else {
            errorResponse('Game not found', 404);
        }
    } catch (PDOException $e) {
        errorResponse('Failed to fetch game');
    }
}

function getGames() {
    global $db;
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT g.id, g.game_mode, g.board_size, g.player_count, 
                    g.created_at, g.finished_at, u.username as winner_username
             FROM games g 
             LEFT JOIN users u ON g.winner_id = u.id 
             ORDER BY g.created_at DESC 
             LIMIT 50"
        );
        $stmt->execute();
        $games = $stmt->fetchAll();
        
        jsonResponse($games);
    } catch (PDOException $e) {
        errorResponse('Failed to fetch games');
    }
}

// Statistics and leaderboard functions
function getLeaderboard() {
    global $db;
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT u.username, u.display_name, u.total_games, u.total_wins,
                    ROUND((u.total_wins / GREATEST(u.total_games, 1)) * 100, 2) as win_rate
             FROM users u 
             WHERE u.is_guest = FALSE AND u.total_games > 0
             ORDER BY u.total_wins DESC, win_rate DESC, u.total_games DESC 
             LIMIT 20"
        );
        $stmt->execute();
        $leaderboard = $stmt->fetchAll();
        
        jsonResponse($leaderboard);
    } catch (PDOException $e) {
        errorResponse('Failed to fetch leaderboard');
    }
}

function getUserStatistics($userId) {
    global $db;
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT stat_name, stat_value FROM user_statistics WHERE user_id = ?"
        );
        $stmt->execute([$userId]);
        $stats = $stmt->fetchAll();
        
        $formattedStats = [];
        foreach ($stats as $stat) {
            $formattedStats[$stat['stat_name']] = $stat['stat_value'];
        }
        
        jsonResponse($formattedStats);
    } catch (PDOException $e) {
        errorResponse('Failed to fetch statistics');
    }
}

function getAllAchievements() {
    global $db;
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT * FROM achievements ORDER BY points ASC"
        );
        $stmt->execute();
        $achievements = $stmt->fetchAll();
        
        jsonResponse($achievements);
    } catch (PDOException $e) {
        errorResponse('Failed to fetch achievements');
    }
}

function getUserAchievements($userId) {
    global $db;
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT a.*, ua.earned_at 
             FROM achievements a 
             JOIN user_achievements ua ON a.id = ua.achievement_id 
             WHERE ua.user_id = ? 
             ORDER BY ua.earned_at DESC"
        );
        $stmt->execute([$userId]);
        $achievements = $stmt->fetchAll();
        
        jsonResponse($achievements);
    } catch (PDOException $e) {
        errorResponse('Failed to fetch user achievements');
    }
}
?>

// Profile management functions
function updateProfile($userId, $data) {
    global $db;
    
    try {
        $updates = [];
        $params = [];
        
        $allowedFields = [
            'display_name', 'email', 'phone', 'location', 'website', 
            'date_of_birth', 'gender', 'bio', 'privacy_level',
            'allow_friend_requests', 'show_online_status', 'email_notifications'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (!empty($updates)) {
            $params[] = $userId;
            $stmt = $db->getConnection()->prepare(
                "UPDATE users SET " . implode(", ", $updates) . ", updated_at = CURRENT_TIMESTAMP WHERE id = ?"
            );
            $stmt->execute($params);
            
            jsonResponse(['message' => 'Profile updated successfully']);
        } else {
            errorResponse('No valid fields to update');
        }
    } catch (PDOException $e) {
        errorResponse('Failed to update profile');
    }
}

function getUserProfile($userId) {
    global $db;
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT u.*, 
                    COUNT(DISTINCT f.friend_id) as friends_count,
                    COUNT(DISTINCT ua.achievement_id) as achievements_count,
                    COALESCE(SUM(a.points), 0) as total_points
             FROM users u
             LEFT JOIN user_friends f ON u.id = f.user_id AND f.status = 'accepted'
             LEFT JOIN user_achievements ua ON u.id = ua.user_id
             LEFT JOIN achievements a ON ua.achievement_id = a.id
             WHERE u.id = ? AND u.is_active = TRUE
             GROUP BY u.id"
        );
        $stmt->execute([$userId]);
        $profile = $stmt->fetch();
        
        if ($profile) {
            // Remove sensitive data
            unset($profile['password_hash']);
            jsonResponse($profile);
        } else {
            errorResponse('Profile not found', 404);
        }
    } catch (PDOException $e) {
        errorResponse('Failed to fetch profile');
    }
}

// Friends management functions
function getUserFriends($userId) {
    global $db;
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT u.id, u.username, u.display_name, u.avatar_url, 
                    f.created_at as friendship_date,
                    CASE WHEN u.last_login > DATE_SUB(NOW(), INTERVAL 5 MINUTE) THEN 'online' ELSE 'offline' END as status
             FROM user_friends f
             JOIN users u ON f.friend_id = u.id
             WHERE f.user_id = ? AND f.status = 'accepted' AND u.is_active = TRUE
             ORDER BY u.display_name"
        );
        $stmt->execute([$userId]);
        $friends = $stmt->fetchAll();
        
        jsonResponse($friends);
    } catch (PDOException $e) {
        errorResponse('Failed to fetch friends');
    }
}

function sendFriendRequest($data) {
    global $db;
    
    $userId = $data['user_id'] ?? null;
    $friendId = $data['friend_id'] ?? null;
    
    if (!$userId || !$friendId) {
        errorResponse('User ID and Friend ID required');
    }
    
    if ($userId == $friendId) {
        errorResponse('Cannot send friend request to yourself');
    }
    
    try {
        // Check if friendship already exists
        $stmt = $db->getConnection()->prepare(
            "SELECT id FROM user_friends WHERE 
             (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)"
        );
        $stmt->execute([$userId, $friendId, $friendId, $userId]);
        
        if ($stmt->fetch()) {
            errorResponse('Friend request already exists or you are already friends');
        }
        
        // Create friend request
        $stmt = $db->getConnection()->prepare(
            "INSERT INTO user_friends (user_id, friend_id, status, requested_by) VALUES (?, ?, 'pending', ?)"
        );
        $stmt->execute([$userId, $friendId, $userId]);
        
        jsonResponse(['message' => 'Friend request sent successfully']);
    } catch (PDOException $e) {
        errorResponse('Failed to send friend request');
    }
}

function acceptFriendRequest($data) {
    global $db;
    
    $userId = $data['user_id'] ?? null;
    $friendId = $data['friend_id'] ?? null;
    
    try {
        $db->getConnection()->beginTransaction();
        
        // Update the existing request
        $stmt = $db->getConnection()->prepare(
            "UPDATE user_friends SET status = 'accepted', updated_at = CURRENT_TIMESTAMP 
             WHERE user_id = ? AND friend_id = ? AND status = 'pending'"
        );
        $stmt->execute([$friendId, $userId]);
        
        // Create the reciprocal friendship
        $stmt = $db->getConnection()->prepare(
            "INSERT INTO user_friends (user_id, friend_id, status, requested_by) 
             VALUES (?, ?, 'accepted', ?)"
        );
        $stmt->execute([$userId, $friendId, $friendId]);
        
        $db->getConnection()->commit();
        
        jsonResponse(['message' => 'Friend request accepted']);
    } catch (PDOException $e) {
        $db->getConnection()->rollBack();
        errorResponse('Failed to accept friend request');
    }
}

function searchUsers() {
    global $db;
    
    $query = $_GET['q'] ?? '';
    $currentUserId = $_GET['user_id'] ?? null;
    
    if (empty($query)) {
        errorResponse('Search query required');
    }
    
    try {
        $searchTerm = "%$query%";
        $stmt = $db->getConnection()->prepare(
            "SELECT u.id, u.username, u.display_name, u.email, u.avatar_url,
                    CASE WHEN f.id IS NOT NULL THEN TRUE ELSE FALSE END as is_friend
             FROM users u
             LEFT JOIN user_friends f ON u.id = f.friend_id AND f.user_id = ? AND f.status = 'accepted'
             WHERE (u.username LIKE ? OR u.display_name LIKE ? OR u.email LIKE ?) 
                   AND u.id != ? AND u.is_active = TRUE AND u.is_guest = FALSE
             ORDER BY u.display_name
             LIMIT 20"
        );
        $stmt->execute([$currentUserId, $searchTerm, $searchTerm, $searchTerm, $currentUserId]);
        $users = $stmt->fetchAll();
        
        jsonResponse($users);
    } catch (PDOException $e) {
        errorResponse('Search failed');
    }
}

// Sharing functions
function createShare($data) {
    global $db;
    
    $userId = $data['user_id'] ?? null;
    $shareType = $data['share_type'] ?? null;
    $shareData = $data['share_data'] ?? null;
    $isPublic = $data['is_public'] ?? false;
    $message = $data['message'] ?? null;
    
    if (!$userId || !$shareType || !$shareData) {
        errorResponse('User ID, share type, and share data required');
    }
    
    try {
        $stmt = $db->getConnection()->prepare(
            "INSERT INTO shared_statistics (user_id, share_type, share_data, share_message, is_public) 
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$userId, $shareType, json_encode($shareData), $message, $isPublic]);
        
        $shareId = $db->getConnection()->lastInsertId();
        
        jsonResponse([
            'share_id' => $shareId,
            'message' => 'Content shared successfully'
        ]);
    } catch (PDOException $e) {
        errorResponse('Failed to create share');
    }
}

// Game invitation functions
function createGameInvitation($data) {
    global $db;
    
    $inviterId = $data['inviter_id'] ?? null;
    $inviteeId = $data['invitee_id'] ?? null;
    $message = $data['message'] ?? null;
    $expiresIn = $data['expires_in'] ?? 24; // hours
    
    if (!$inviterId) {
        errorResponse('Inviter ID required');
    }
    
    try {
        $invitationCode = generateInvitationCode();
        $expiresAt = date('Y-m-d H:i:s', strtotime("+$expiresIn hours"));
        
        $stmt = $db->getConnection()->prepare(
            "INSERT INTO game_invitations (inviter_id, invitee_id, invitation_code, message, expires_at) 
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$inviterId, $inviteeId, $invitationCode, $message, $expiresAt]);
        
        jsonResponse([
            'invitation_code' => $invitationCode,
            'expires_at' => $expiresAt,
            'message' => 'Game invitation created successfully'
        ]);
    } catch (PDOException $e) {
        errorResponse('Failed to create game invitation');
    }
}

function generateInvitationCode() {
    return strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
}

// Avatar upload function
function uploadAvatar($userId, $file) {
    global $db;
    
    try {
        // Validate file
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowedTypes)) {
            errorResponse('Invalid file type. Only JPEG, PNG, and GIF allowed.');
        }
        
        if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
            errorResponse('File size too large. Maximum 5MB allowed.');
        }
        
        // Create uploads directory if it doesn't exist
        $uploadDir = 'uploads/avatars/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $userId . '_' . time() . '.' . $extension;
        $filepath = $uploadDir . $filename;
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Update user avatar URL in database
            $stmt = $db->getConnection()->prepare(
                "UPDATE users SET avatar_url = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?"
            );
            $stmt->execute([$filepath, $userId]);
            
            jsonResponse([
                'avatar_url' => $filepath,
                'message' => 'Avatar uploaded successfully'
            ]);
        } else {
            errorResponse('Failed to upload file');
        }
    } catch (Exception $e) {
        errorResponse('Avatar upload failed: ' . $e->getMessage());
    }
}

// Enhanced leaderboard with more details
function getEnhancedLeaderboard() {
    global $db;
    
    try {
        $stmt = $db->getConnection()->prepare(
            "SELECT u.id, u.username, u.display_name, u.avatar_url,
                    u.total_games, u.total_wins, u.total_losses,
                    CASE WHEN u.total_games > 0 THEN ROUND((u.total_wins / u.total_games) * 100, 2) ELSE 0 END as win_rate,
                    COUNT(DISTINCT ua.achievement_id) as achievements_count,
                    COALESCE(SUM(a.points), 0) as total_points,
                    COUNT(DISTINCT f.friend_id) as friends_count,
                    ROW_NUMBER() OVER (ORDER BY u.total_wins DESC, win_rate DESC, u.total_games DESC) as rank_position
             FROM users u
             LEFT JOIN user_achievements ua ON u.id = ua.user_id
             LEFT JOIN achievements a ON ua.achievement_id = a.id
             LEFT JOIN user_friends f ON u.id = f.user_id AND f.status = 'accepted'
             WHERE u.is_guest = FALSE AND u.is_active = TRUE AND u.total_games > 0
             GROUP BY u.id, u.username, u.display_name, u.avatar_url, u.total_games, u.total_wins, u.total_losses
             ORDER BY u.total_wins DESC, win_rate DESC, u.total_games DESC 
             LIMIT 50"
        );
        $stmt->execute();
        $leaderboard = $stmt->fetchAll();
        
        jsonResponse($leaderboard);
    } catch (PDOException $e) {
        errorResponse('Failed to fetch enhanced leaderboard');
    }
}