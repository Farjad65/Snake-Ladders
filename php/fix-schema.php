<?php
/**
 * Fix Database Schema
 * Adds missing columns to users table
 */

require_once 'config.php';

echo "<h1>🔧 Database Schema Fix</h1>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<h2>Checking users table...</h2>";
    
    // Check if verification_token column exists
    $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'verification_token'");
    if ($stmt->rowCount() === 0) {
        echo "Adding verification_token column...<br>";
        $conn->exec("ALTER TABLE users ADD COLUMN verification_token VARCHAR(255) AFTER password_hash");
        echo "✅ verification_token column added<br>";
    } else {
        echo "✅ verification_token column already exists<br>";
    }
    
    // Check if is_verified column exists
    $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'is_verified'");
    if ($stmt->rowCount() === 0) {
        echo "Adding is_verified column...<br>";
        $conn->exec("ALTER TABLE users ADD COLUMN is_verified BOOLEAN DEFAULT FALSE AFTER verification_token");
        echo "✅ is_verified column added<br>";
    } else {
        echo "✅ is_verified column already exists<br>";
    }
    
    // Check if facebook_id column exists
    $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'facebook_id'");
    if ($stmt->rowCount() === 0) {
        echo "Adding facebook_id column...<br>";
        $conn->exec("ALTER TABLE users ADD COLUMN facebook_id VARCHAR(100) AFTER is_verified");
        echo "✅ facebook_id column added<br>";
    } else {
        echo "✅ facebook_id column already exists<br>";
    }
    
    // Check if google_id column exists
    $stmt = $conn->query("SHOW COLUMNS FROM users LIKE 'google_id'");
    if ($stmt->rowCount() === 0) {
        echo "Adding google_id column...<br>";
        $conn->exec("ALTER TABLE users ADD COLUMN google_id VARCHAR(100) AFTER facebook_id");
        echo "✅ google_id column added<br>";
    } else {
        echo "✅ google_id column already exists<br>";
    }
    
    echo "<div style='background: rgba(144, 238, 144, 0.3); padding: 20px; border: 2px solid #228B22; border-radius: 8px; margin-top: 20px;'>";
    echo "<h2 style='color: #2d5016;'>✅ Schema Fix Complete!</h2>";
    echo "<p>All missing columns have been added to the users table.</p>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ol>";
    echo "<li>Go to <a href='../auth.html'>auth.html</a></li>";
    echo "<li>Try registering again</li>";
    echo "<li>Your account should be created successfully</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: rgba(255, 182, 193, 0.3); padding: 20px; border: 2px solid #DC143C; border-radius: 8px; margin-top: 20px;'>";
    echo "<h2 style='color: #8B0000;'>❌ Fix Failed</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fix Schema</title>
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
