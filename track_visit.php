<?php
require_once 'config/database.php';

// Check if church_id is provided
if (!isset($_GET['church_id'])) {
    http_response_code(400);
    exit('Missing church_id parameter');
}

$church_id = $_GET['church_id'];
$visitor_ip = $_SERVER['REMOTE_ADDR'];

try {
    // Insert visit record
    $stmt = $pdo->prepare("INSERT INTO church_visits (church_id, visitor_ip, page_viewed) VALUES (?, ?, 'church_details')");
    $stmt->execute([$church_id, $visitor_ip]);
    
    // Return success response
    http_response_code(200);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    // Log error but don't expose details to client
    error_log("Error tracking visit: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
} 