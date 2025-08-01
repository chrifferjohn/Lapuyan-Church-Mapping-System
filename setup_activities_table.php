<?php
require_once 'config/database.php';

try {
    // Read the SQL file
    $sql = file_get_contents('sql/create_activities_table.sql');
    
    // Execute the SQL
    $pdo->exec($sql);
    
    echo "✅ Success! The church_activities table has been created successfully.\n";
    echo "📊 Sample activities have been added for testing.\n";
    echo "🔗 You can now access the Activities page in the admin panel.\n";
    
} catch (PDOException $e) {
    echo "❌ Error creating table: " . $e->getMessage() . "\n";
    
    // If table already exists, that's okay
    if (strpos($e->getMessage(), 'already exists') !== false) {
        echo "ℹ️  The table already exists. You can proceed to use the Activities feature.\n";
    }
} catch (Exception $e) {
    echo "❌ Unexpected error: " . $e->getMessage() . "\n";
}
?> 