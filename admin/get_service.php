<?php
require_once '../config/database.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
}

if (isset($_GET['id'])) {
    $service_id = $_GET['id'];
    
    // Get church ID
    $stmt = $pdo->prepare("SELECT church_id FROM church_admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    $church_id = $admin['church_id'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM church_services WHERE id = ? AND church_id = ?");
        $stmt->execute([$service_id, $church_id]);
        $service = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($service) {
            header('Content-Type: application/json');
            echo json_encode($service);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Service not found']);
        }
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} 