<?php
/**
 * User Authentication and Social API
 * Handles user registration, login, profiles, and social features
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

class AuthAPI {
    private $db;
    private $user_id = null;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function handleRequest() {
        $action = $_POST['action'] ?? $_GET['action'] ?? null;
        
        if (!$action) {
            $this->error('No action specified');
        }
        
        // Check authentication for protected actions
        $protected_actions = ['get_profile', 'update_profile', 'get_statistics', 'add_friend', 'send_invitation', 'share_game', 'get_notifications'];
        
        if (in_array($action, $protected_actions)) {
            $this->authenticate();
        }
        
        switch ($action) {
            // Authentication
            case 'register':
                $this->register();
                break;
            case 'login':
                $this->login();
                break;
            case 'logout':
                $this->logout();
                break;
            case 'verify_session':
                $this->verifySession();
                break;
                
            // Profile Management
            case 'get_profile':
                $this->getProfile();
                break;
            case 'update_profile':
                $this->updateProfile();
                break;
            case 'get_statistics':
                $this->getStatistics();
                break;
                
            // Social Features
            case 'add_friend':
                $this->addFriend();
                break;
            case 'get_friends':
                $this->getFriends();
                break;
            case 'send_invitation':
                $this->sendInvitation();
                break;
            case 'get_invitations':
                $this->getInvitations();
                break;
            case 'accept_invitation':
                $this->acceptInvitation();
                break;
                
            // Sharing
            case 'share_game':
                $this->shareGame();
                break;
            case 'get_share_link':
                $this->getShareLink();
                break;
                
            // Leaderboard
            case 'get_leaderboard':
                $this->getLeaderboard();
                break;
            case 'get_friend_leaderboard':
                $this->getFriendLeaderboard();
                break;
                
            // Notifications
            case 'get_notifications':
                $this->getNotifications();
                break;
            case 'mark_notification_read':
                $this->markNotificationRead();
                break;
                
            default:
                $this->error('Unknown action: ' . $action);
        }
    }
    
    // ==================== AUTHENTICATION ====================
    
    private function register() {
        $username = $this->sanitize($_POST['username'] ?? '');
        $email = $this->sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $display_name = $this->sanitize($_POST['display_name'] ?? $username);
        
        if (!$username || !$email || !$password) {
            $this->error('Missing required fields');
        }
        
        if (strlen($password) < 6) {
            $this->error('Password must be at least 6 characters');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid email format');
        }
        
        try {
            // Check if user exists
            $stmt = $this->db->getConnection()->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->rowCount() > 0) {
                $this->error('Username or email already exists');
            }
            
            // Create user
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $verification_token = bin2hex(random_bytes(32));
            
            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO users (username, email, password_hash, display_name, verification_token) 
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$username, $email, $password_hash, $display_name, $verification_token]);
            
            $user_id = $this->db->getConnection()->lastInsertId();
            
            // Create user profile
            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO user_profiles (user_id) VALUES (?)"
            );
            $stmt->execute([$user_id]);
            
            // Create user statistics
            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO user_statistics (user_id) VALUES (?)"
            );
            $stmt->execute([$user_id]);
            
            // Create session
            $session_token = $this->createSession($user_id);
            
            $this->success([
                'user_id' => $user_id,
                'username' => $username,
                'email' => $email,
                'display_name' => $display_name,
                'session_token' => $session_token,
                'message' => 'Registration successful! Please verify your email.'
            ]);
            
        } catch (Exception $e) {
            $this->error('Registration failed: ' . $e->getMessage());
        }
    }
    
    private function login() {
        $username = $this->sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (!$username || !$password) {
            $this->error('Username and password required');
        }
        
        try {
            $stmt = $this->db->getConnection()->prepare(
                "SELECT id, username, email, display_name, avatar_url, password_hash, is_active 
                 FROM users WHERE username = ? OR email = ?"
            );
            $stmt->execute([$username, $username]);
            
            if ($stmt->rowCount() === 0) {
                $this->error('Invalid username or password');
            }
            
            $user = $stmt->fetch();
            
            if (!$user['is_active']) {
                $this->error('Account is inactive');
            }
            
            if (!password_verify($password, $user['password_hash'])) {
                $this->error('Invalid username or password');
            }
            
            // Update last login
            $stmt = $this->db->getConnection()->prepare(
                "UPDATE users SET last_login = NOW() WHERE id = ?"
            );
            $stmt->execute([$user['id']]);
            
            // Create session
            $session_token = $this->createSession($user['id']);
            
            $this->success([
                'user_id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'display_name' => $user['display_name'],
                'avatar_url' => $user['avatar_url'],
                'session_token' => $session_token,
                'message' => 'Login successful'
            ]);
            
        } catch (Exception $e) {
            $this->error('Login failed: ' . $e->getMessage());
        }
    }
    
    private function logout() {
        $session_token = $_POST['session_token'] ?? '';
        
        if ($session_token) {
            $stmt = $this->db->getConnection()->prepare("DELETE FROM sessions WHERE session_token = ?");
            $stmt->execute([$session_token]);
        }
        
        $this->success(['message' => 'Logout successful']);
    }
    
    private function createSession($user_id) {
        $session_token = bin2hex(random_bytes(32));
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        $stmt = $this->db->getConnection()->prepare(
            "INSERT INTO sessions (session_token, user_id, ip_address, user_agent, expires_at) 
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$session_token, $user_id, $ip_address, $user_agent, $expires_at]);
        
        return $session_token;
    }
    
    private function authenticate() {
        $session_token = $_POST['session_token'] ?? $_GET['session_token'] ?? '';
        
        if (!$session_token) {
            $this->error('Session token required', 401);
        }
        
        $stmt = $this->db->getConnection()->prepare(
            "SELECT user_id FROM sessions WHERE session_token = ? AND expires_at > NOW()"
        );
        $stmt->execute([$session_token]);
        
        if ($stmt->rowCount() === 0) {
            $this->error('Invalid or expired session', 401);
        }
        
        $session = $stmt->fetch();
        $this->user_id = $session['user_id'];
        
        // Update last activity
        $stmt = $this->db->getConnection()->prepare(
            "UPDATE sessions SET last_activity = NOW() WHERE session_token = ?"
        );
        $stmt->execute([$session_token]);
    }
    
    private function verifySession() {
        $session_token = $_POST['session_token'] ?? '';
        
        $stmt = $this->db->getConnection()->prepare(
            "SELECT s.user_id, u.username, u.display_name, u.avatar_url 
             FROM sessions s 
             JOIN users u ON s.user_id = u.id 
             WHERE s.session_token = ? AND s.expires_at > NOW()"
        );
        $stmt->execute([$session_token]);
        
        if ($stmt->rowCount() === 0) {
            $this->error('Invalid or expired session', 401);
        }
        
        $session = $stmt->fetch();
        $this->success($session);
    }
    
    // ==================== PROFILE MANAGEMENT ====================
    
    private function getProfile() {
        try {
            $stmt = $this->db->getConnection()->prepare(
                "SELECT u.id, u.username, u.email, u.display_name, u.avatar_url, u.bio, u.created_at,
                        up.theme_preference, up.bio_extended, up.location, up.website, up.total_playtime, up.highest_score,
                        us.total_games, us.total_wins, us.snake_hits, us.boss_snake_hits, us.ladder_climbs, us.bonus_jumps
                 FROM users u
                 LEFT JOIN user_profiles up ON u.id = up.user_id
                 LEFT JOIN user_statistics us ON u.id = us.user_id
                 WHERE u.id = ?"
            );
            $stmt->execute([$this->user_id]);
            
            if ($stmt->rowCount() === 0) {
                $this->error('User not found');
            }
            
            $profile = $stmt->fetch();
            $this->success($profile);
            
        } catch (Exception $e) {
            $this->error('Failed to get profile: ' . $e->getMessage());
        }
    }
    
    private function updateProfile() {
        try {
            $display_name = $this->sanitize($_POST['display_name'] ?? '');
            $bio = $this->sanitize($_POST['bio'] ?? '');
            $location = $this->sanitize($_POST['location'] ?? '');
            $website = $this->sanitize($_POST['website'] ?? '');
            $theme_preference = $this->sanitize($_POST['theme_preference'] ?? 'classic');
            $avatar_url = $this->sanitize($_POST['avatar_url'] ?? '');
            
            // Update user table
            if ($display_name || $bio || $avatar_url) {
                $stmt = $this->db->getConnection()->prepare(
                    "UPDATE users SET display_name = ?, bio = ?, avatar_url = ? WHERE id = ?"
                );
                $stmt->execute([$display_name, $bio, $avatar_url, $this->user_id]);
            }
            
            // Update user profile
            $stmt = $this->db->getConnection()->prepare(
                "UPDATE user_profiles SET theme_preference = ?, bio_extended = ?, location = ?, website = ? 
                 WHERE user_id = ?"
            );
            $stmt->execute([$theme_preference, $bio, $location, $website, $this->user_id]);
            
            $this->success(['message' => 'Profile updated successfully']);
            
        } catch (Exception $e) {
            $this->error('Failed to update profile: ' . $e->getMessage());
        }
    }
    
    private function getStatistics() {
        try {
            $stmt = $this->db->getConnection()->prepare(
                "SELECT * FROM user_statistics WHERE user_id = ?"
            );
            $stmt->execute([$this->user_id]);
            
            $stats = $stmt->fetch();
            $this->success($stats);
            
        } catch (Exception $e) {
            $this->error('Failed to get statistics: ' . $e->getMessage());
        }
    }
    
    // ==================== SOCIAL FEATURES ====================
    
    private function addFriend() {
        $friend_username = $this->sanitize($_POST['friend_username'] ?? '');
        
        if (!$friend_username) {
            $this->error('Friend username required');
        }
        
        try {
            // Get friend ID
            $stmt = $this->db->getConnection()->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$friend_username]);
            
            if ($stmt->rowCount() === 0) {
                $this->error('User not found');
            }
            
            $friend = $stmt->fetch();
            $friend_id = $friend['id'];
            
            if ($friend_id === $this->user_id) {
                $this->error('Cannot add yourself as friend');
            }
            
            // Check if already friends
            $stmt = $this->db->getConnection()->prepare(
                "SELECT id FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)"
            );
            $stmt->execute([$this->user_id, $friend_id, $friend_id, $this->user_id]);
            
            if ($stmt->rowCount() > 0) {
                $this->error('Already friends or request pending');
            }
            
            // Add friend request
            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO friends (user_id, friend_id, status) VALUES (?, ?, 'pending')"
            );
            $stmt->execute([$this->user_id, $friend_id]);
            
            // Create notification
            $this->createNotification($friend_id, 'friend_request', 'Friend Request', 
                                     'wants to be your friend', $this->user_id);
            
            $this->success(['message' => 'Friend request sent']);
            
        } catch (Exception $e) {
            $this->error('Failed to add friend: ' . $e->getMessage());
        }
    }
    
    private function getFriends() {
        try {
            $stmt = $this->db->getConnection()->prepare(
                "SELECT u.id, u.username, u.display_name, u.avatar_url, f.status, f.created_at
                 FROM friends f
                 JOIN users u ON f.friend_id = u.id
                 WHERE f.user_id = ? AND f.status = 'accepted'
                 ORDER BY f.created_at DESC"
            );
            $stmt->execute([$this->user_id]);
            
            $friends = $stmt->fetchAll();
            $this->success(['friends' => $friends, 'count' => count($friends)]);
            
        } catch (Exception $e) {
            $this->error('Failed to get friends: ' . $e->getMessage());
        }
    }
    
    private function sendInvitation() {
        $recipient_username = $this->sanitize($_POST['recipient_username'] ?? '');
        $invitation_message = $this->sanitize($_POST['message'] ?? 'Join me for a game!');
        
        if (!$recipient_username) {
            $this->error('Recipient username required');
        }
        
        try {
            // Get recipient ID
            $stmt = $this->db->getConnection()->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$recipient_username]);
            
            if ($stmt->rowCount() === 0) {
                $this->error('User not found');
            }
            
            $recipient = $stmt->fetch();
            $recipient_id = $recipient['id'];
            
            $invitation_uuid = bin2hex(random_bytes(16));
            $expires_at = date('Y-m-d H:i:s', strtotime('+7 days'));
            
            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO invitations (invitation_uuid, sender_id, recipient_id, invitation_message, expires_at) 
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$invitation_uuid, $this->user_id, $recipient_id, $invitation_message, $expires_at]);
            
            // Create notification
            $this->createNotification($recipient_id, 'game_invite', 'Game Invitation', 
                                     $invitation_message, $this->user_id);
            
            $this->success([
                'message' => 'Invitation sent',
                'invitation_uuid' => $invitation_uuid
            ]);
            
        } catch (Exception $e) {
            $this->error('Failed to send invitation: ' . $e->getMessage());
        }
    }
    
    private function getInvitations() {
        try {
            $stmt = $this->db->getConnection()->prepare(
                "SELECT i.*, u.username, u.display_name, u.avatar_url
                 FROM invitations i
                 JOIN users u ON i.sender_id = u.id
                 WHERE i.recipient_id = ? AND i.status = 'pending' AND i.expires_at > NOW()
                 ORDER BY i.created_at DESC"
            );
            $stmt->execute([$this->user_id]);
            
            $invitations = $stmt->fetchAll();
            $this->success(['invitations' => $invitations, 'count' => count($invitations)]);
            
        } catch (Exception $e) {
            $this->error('Failed to get invitations: ' . $e->getMessage());
        }
    }
    
    private function acceptInvitation() {
        $invitation_uuid = $this->sanitize($_POST['invitation_uuid'] ?? '');
        
        if (!$invitation_uuid) {
            $this->error('Invitation UUID required');
        }
        
        try {
            $stmt = $this->db->getConnection()->prepare(
                "UPDATE invitations SET status = 'accepted' WHERE invitation_uuid = ? AND recipient_id = ?"
            );
            $stmt->execute([$invitation_uuid, $this->user_id]);
            
            $this->success(['message' => 'Invitation accepted']);
            
        } catch (Exception $e) {
            $this->error('Failed to accept invitation: ' . $e->getMessage());
        }
    }
    
    // ==================== SHARING ====================
    
    private function shareGame() {
        $share_type = $this->sanitize($_POST['share_type'] ?? '');
        $game_id = intval($_POST['game_id'] ?? 0);
        $share_message = $this->sanitize($_POST['message'] ?? '');
        
        if (!in_array($share_type, ['facebook', 'twitter', 'whatsapp', 'email', 'link'])) {
            $this->error('Invalid share type');
        }
        
        try {
            $share_uuid = bin2hex(random_bytes(16));
            
            // Get user statistics
            $stmt = $this->db->getConnection()->prepare("SELECT * FROM user_statistics WHERE user_id = ?");
            $stmt->execute([$this->user_id]);
            $stats = $stmt->fetch();
            
            $statistics_json = json_encode($stats);
            
            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO social_shares (share_uuid, user_id, game_id, share_type, share_message, statistics_shared) 
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$share_uuid, $this->user_id, $game_id, $share_type, $share_message, $statistics_json]);
            
            $share_url = "https://yoursite.com/share/" . $share_uuid;
            
            $this->success([
                'message' => 'Game shared successfully',
                'share_uuid' => $share_uuid,
                'share_url' => $share_url
            ]);
            
        } catch (Exception $e) {
            $this->error('Failed to share game: ' . $e->getMessage());
        }
    }
    
    private function getShareLink() {
        $share_uuid = $this->sanitize($_POST['share_uuid'] ?? '');
        
        if (!$share_uuid) {
            $this->error('Share UUID required');
        }
        
        try {
            $stmt = $this->db->getConnection()->prepare(
                "SELECT ss.*, u.username, u.display_name, u.avatar_url 
                 FROM social_shares ss
                 JOIN users u ON ss.user_id = u.id
                 WHERE ss.share_uuid = ?"
            );
            $stmt->execute([$share_uuid]);
            
            if ($stmt->rowCount() === 0) {
                $this->error('Share not found');
            }
            
            $share = $stmt->fetch();
            
            // Increment view count
            $stmt = $this->db->getConnection()->prepare(
                "UPDATE social_shares SET view_count = view_count + 1 WHERE share_uuid = ?"
            );
            $stmt->execute([$share_uuid]);
            
            $this->success($share);
            
        } catch (Exception $e) {
            $this->error('Failed to get share link: ' . $e->getMessage());
        }
    }
    
    // ==================== LEADERBOARD ====================
    
    private function getLeaderboard() {
        $limit = intval($_GET['limit'] ?? 100);
        $offset = intval($_GET['offset'] ?? 0);
        
        try {
            $stmt = $this->db->getConnection()->prepare(
                "SELECT * FROM user_leaderboard LIMIT ? OFFSET ?"
            );
            $stmt->execute([$limit, $offset]);
            
            $leaderboard = $stmt->fetchAll();
            $this->success(['leaderboard' => $leaderboard, 'count' => count($leaderboard)]);
            
        } catch (Exception $e) {
            $this->error('Failed to get leaderboard: ' . $e->getMessage());
        }
    }
    
    private function getFriendLeaderboard() {
        try {
            $stmt = $this->db->getConnection()->prepare(
                "SELECT u.id, u.username, u.display_name, u.avatar_url, us.total_games, us.total_wins, 
                        ROUND((us.total_wins / GREATEST(us.total_games, 1)) * 100, 1) as win_rate,
                        us.best_time, us.snake_hits, us.boss_snake_hits, us.ladder_climbs, us.bonus_jumps,
                        (us.total_wins * 10 + us.bonus_jumps * 5 + us.ladder_climbs * 2 - us.snake_hits - us.boss_snake_hits * 3) as score
                 FROM friends f
                 JOIN users u ON f.friend_id = u.id
                 LEFT JOIN user_statistics us ON u.id = us.user_id
                 WHERE f.user_id = ? AND f.status = 'accepted' AND us.total_games > 0
                 ORDER BY score DESC, win_rate DESC"
            );
            $stmt->execute([$this->user_id]);
            
            $leaderboard = $stmt->fetchAll();
            $this->success(['leaderboard' => $leaderboard, 'count' => count($leaderboard)]);
            
        } catch (Exception $e) {
            $this->error('Failed to get friend leaderboard: ' . $e->getMessage());
        }
    }
    
    // ==================== NOTIFICATIONS ====================
    
    private function getNotifications() {
        try {
            $stmt = $this->db->getConnection()->prepare(
                "SELECT n.*, u.username, u.display_name, u.avatar_url
                 FROM notifications n
                 LEFT JOIN users u ON n.related_user_id = u.id
                 WHERE n.user_id = ?
                 ORDER BY n.created_at DESC
                 LIMIT 50"
            );
            $stmt->execute([$this->user_id]);
            
            $notifications = $stmt->fetchAll();
            $this->success(['notifications' => $notifications, 'count' => count($notifications)]);
            
        } catch (Exception $e) {
            $this->error('Failed to get notifications: ' . $e->getMessage());
        }
    }
    
    private function markNotificationRead() {
        $notification_id = intval($_POST['notification_id'] ?? 0);
        
        try {
            $stmt = $this->db->getConnection()->prepare(
                "UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?"
            );
            $stmt->execute([$notification_id, $this->user_id]);
            
            $this->success(['message' => 'Notification marked as read']);
            
        } catch (Exception $e) {
            $this->error('Failed to mark notification: ' . $e->getMessage());
        }
    }
    
    // ==================== HELPER METHODS ====================
    
    private function createNotification($user_id, $type, $title, $message, $related_user_id = null) {
        try {
            $stmt = $this->db->getConnection()->prepare(
                "INSERT INTO notifications (user_id, notification_type, title, message, related_user_id) 
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$user_id, $type, $title, $message, $related_user_id]);
        } catch (Exception $e) {
            // Silently fail for notifications
        }
    }
    
    private function sanitize($input) {
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }
    
    private function success($data, $status = 200) {
        http_response_code($status);
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }
    
    private function error($message, $status = 400) {
        http_response_code($status);
        echo json_encode(['success' => false, 'error' => $message]);
        exit;
    }
}

// Handle request
$api = new AuthAPI();
$api->handleRequest();
?>
