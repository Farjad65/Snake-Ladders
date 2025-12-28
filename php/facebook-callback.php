<?php
/**
 * Facebook OAuth Callback Handler
 */

require_once 'config.php';

// Facebook App credentials (set these in your environment)
$facebook_app_id = getenv('FACEBOOK_APP_ID') ?: 'YOUR_FACEBOOK_APP_ID';
$facebook_app_secret = getenv('FACEBOOK_APP_SECRET') ?: 'YOUR_FACEBOOK_APP_SECRET';
$redirect_uri = 'http://localhost/snakes-ladders/php/facebook-callback.php';

try {
    // Get authorization code
    $code = $_GET['code'] ?? null;
    
    if (!$code) {
        throw new Exception('No authorization code received from Facebook');
    }
    
    // Exchange code for access token
    $token_url = 'https://graph.facebook.com/v18.0/oauth/access_token';
    $token_params = [
        'client_id' => $facebook_app_id,
        'client_secret' => $facebook_app_secret,
        'redirect_uri' => $redirect_uri,
        'code' => $code
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_params));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $token_data = json_decode($response, true);
    
    if (!isset($token_data['access_token'])) {
        throw new Exception('Failed to get access token from Facebook');
    }
    
    $access_token = $token_data['access_token'];
    
    // Get user info from Facebook
    $user_url = 'https://graph.facebook.com/me?fields=id,name,email,picture&access_token=' . $access_token;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $user_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $user_response = curl_exec($ch);
    curl_close($ch);
    
    $user_data = json_decode($user_response, true);
    
    if (!isset($user_data['id'])) {
        throw new Exception('Failed to get user data from Facebook');
    }
    
    // Database connection
    $db = new Database();
    $conn = $db->getConnection();
    
    $facebook_id = $user_data['id'];
    $email = $user_data['email'] ?? 'facebook_' . $facebook_id . '@facebook.com';
    $name = $user_data['name'] ?? 'Facebook User';
    $avatar_url = $user_data['picture']['data']['url'] ?? null;
    
    // Check if user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE facebook_id = ? OR email = ?");
    $stmt->execute([$facebook_id, $email]);
    
    if ($stmt->rowCount() > 0) {
        // User exists, login
        $user = $stmt->fetch();
        $user_id = $user['id'];
    } else {
        // Create new user
        $username = 'fb_' . $facebook_id;
        $stmt = $conn->prepare(
            "INSERT INTO users (username, email, facebook_id, display_name, avatar_url, is_verified) 
             VALUES (?, ?, ?, ?, ?, TRUE)"
        );
        $stmt->execute([$username, $email, $facebook_id, $name, $avatar_url]);
        
        $user_id = $conn->lastInsertId();
        
        // Create profile and statistics
        $stmt = $conn->prepare("INSERT INTO user_profiles (user_id) VALUES (?)");
        $stmt->execute([$user_id]);
        
        $stmt = $conn->prepare("INSERT INTO user_statistics (user_id) VALUES (?)");
        $stmt->execute([$user_id]);
    }
    
    // Create session
    $session_token = bin2hex(random_bytes(32));
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    $stmt = $conn->prepare(
        "INSERT INTO sessions (session_token, user_id, ip_address, user_agent, expires_at) 
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$session_token, $user_id, $ip_address, $user_agent, $expires_at]);
    
    // Redirect to auth page with session token
    header('Location: ../auth.html?session_token=' . urlencode($session_token) . '&login=success');
    exit;
    
} catch (Exception $e) {
    header('Location: ../auth.html?error=' . urlencode($e->getMessage()));
    exit;
}
?>
