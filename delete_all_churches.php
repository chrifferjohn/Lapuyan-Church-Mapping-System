<?php
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->prepare('DELETE FROM churches');
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'All churches deleted.']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 