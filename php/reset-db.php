<?php
/**
 * Reset Database - Drop problematic tables
 */

require_once 'config.php';

echo "<h1>🔧 Database Reset</h1>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<h2>Dropping problematic tables...</h2>";
    
    // Drop sessions table
    $conn->exec("DROP TABLE IF EXISTS sessions");
    echo "✅ Sessions table dropped<br>";
    
    echo "<div style='background: rgba(144, 238, 144, 0.3); padding: 20px; border: 2px solid #228B22; border-radius: 8px; margin-top: 20px;'>";
    echo "<h2 style='color: #2d5016;'>✅ Reset Complete!</h2>";
    echo "<p>Now run the setup script again:</p>";
    echo "<p><a href='setup-auth.php' style='color: #DAA520; font-weight: bold;'>Run Setup Script</a></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: rgba(255, 182, 193, 0.3); padding: 20px; border: 2px solid #DC143C; border-radius: 8px; margin-top: 20px;'>";
    echo "<h2 style='color: #8B0000;'>❌ Reset Failed</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset DB</title>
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
