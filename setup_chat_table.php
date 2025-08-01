<?php
require_once 'config/database.php';

try {
    // Read the SQL file
    $sql = file_get_contents('sql/create_chat_table.sql');
    
    // Execute the SQL
    $pdo->exec($sql);
    
    echo "✅ Success! The chat_messages table has been created successfully.\n";
    echo "💬 Sample messages have been added for testing.\n";
    echo "🔗 You can now access the Chat feature in both admin and member panels.\n";
    
} catch (PDOException $e) {
    echo "❌ Error creating table: " . $e->getMessage() . "\n";
    
    // If table already exists, that's okay
    if (strpos($e->getMessage(), 'already exists') !== false) {
        echo "ℹ️  The table already exists. You can proceed to use the Chat feature.\n";
    }
} catch (Exception $e) {
    echo "❌ Unexpected error: " . $e->getMessage() . "\n";
}
?> 