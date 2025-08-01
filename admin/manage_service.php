<?php
require_once '../config/database.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
}

// Get church ID
$stmt = $pdo->prepare("SELECT church_id FROM church_admins WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();
$church_id = $admin['church_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'manage_service':
            $service_id = $_POST['service_id'] ?? null;
            $service_name = $_POST['service_name'];
            $service_day = $_POST['service_day'];
            $service_time = $_POST['service_time'];
            $description = $_POST['description'] ?? '';
            
            try {
                if ($service_id) {
                    // Update existing service
                    $stmt = $pdo->prepare("UPDATE church_services SET 
                        service_name = ?, service_day = ?, service_time = ?, description = ? 
                        WHERE id = ? AND church_id = ?");
                    $stmt->execute([$service_name, $service_day, $service_time, $description, $service_id, $church_id]);
                } else {
                    // Add new service
                    $stmt = $pdo->prepare("INSERT INTO church_services 
                        (church_id, service_name, service_day, service_time, description) 
                        VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$church_id, $service_name, $service_day, $service_time, $description]);
                }
                
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;
            
        case 'delete_service':
            $service_id = $_POST['service_id'] ?? null;
            
            if ($service_id) {
                try {
                    $stmt = $pdo->prepare("DELETE FROM church_services WHERE id = ? AND church_id = ?");
                    $stmt->execute([$service_id, $church_id]);
                    
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                } catch (PDOException $e) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
            }
            break;
    }
} 