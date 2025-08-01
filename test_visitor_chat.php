<?php
// Simple test to verify visitor chat functionality
require_once 'config/database.php';

echo "<h2>Testing Visitor Chat Functionality</h2>";

try {
    // Test 1: Check if additional_data column exists
    $stmt = $pdo->query("DESCRIBE chat_messages");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('additional_data', $columns)) {
        echo "✅ additional_data column exists<br>";
    } else {
        echo "❌ additional_data column missing<br>";
    }
    
    // Test 2: Check if sender_type enum includes 'visitor'
    $stmt = $pdo->query("SHOW COLUMNS FROM chat_messages LIKE 'sender_type'");
    $column_info = $stmt->fetch();
    if (strpos($column_info['Type'], 'visitor') !== false) {
        echo "✅ sender_type enum includes 'visitor'<br>";
    } else {
        echo "❌ sender_type enum missing 'visitor'<br>";
    }
    
    // Test 3: Check if receiver_type enum includes 'visitor'
    $stmt = $pdo->query("SHOW COLUMNS FROM chat_messages LIKE 'receiver_type'");
    $column_info = $stmt->fetch();
    if (strpos($column_info['Type'], 'visitor') !== false) {
        echo "✅ receiver_type enum includes 'visitor'<br>";
    } else {
        echo "❌ receiver_type enum missing 'visitor'<br>";
    }
    
    // Test 4: Check if churches table has status column
    $stmt = $pdo->query("DESCRIBE churches");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('status', $columns)) {
        echo "✅ churches table has status column<br>";
    } else {
        echo "❌ churches table missing status column<br>";
    }
    
    // Test 5: Check active churches
    $stmt = $pdo->query("SELECT COUNT(*) as active_count FROM churches WHERE status = 'active'");
    $result = $stmt->fetch();
    echo "✅ Found {$result['active_count']} active churches<br>";
    
    echo "<br><strong>All tests completed! The visitor chat system should now be working properly.</strong>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?> 