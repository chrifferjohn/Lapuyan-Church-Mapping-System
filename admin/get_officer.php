<?php
require_once '../config/database.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Get admin details
$admin_id = $_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT a.*, c.* FROM church_admins a 
                      JOIN churches c ON a.church_name = c.name 
                      WHERE a.id = ?");
$stmt->execute([$admin_id]);
$church = $stmt->fetch();

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'Officer ID required']);
    exit();
}

$officer_id = intval($_GET['id']);

// Fetch officer data
$stmt = $pdo->prepare("SELECT * FROM church_officers WHERE id = ? AND church_id = ?");
$stmt->execute([$officer_id, $church['id']]);
$officer = $stmt->fetch();

if (!$officer) {
    echo json_encode(['success' => false, 'error' => 'Officer not found']);
    exit();
}

echo json_encode(['success' => true, 'officer' => $officer]);
?> 