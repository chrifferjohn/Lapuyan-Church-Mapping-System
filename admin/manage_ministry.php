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
        case 'manage_ministry':
            $ministry_id = $_POST['ministry_id'] ?? null;
            $ministry_name = $_POST['ministry_name'];
            $description = $_POST['description'];
            $leader_name = $_POST['leader_name'] ?? '';
            $contact_number = $_POST['contact_number'] ?? '';
            
            try {
                if ($ministry_id) {
                    // Update existing ministry
                    $stmt = $pdo->prepare("UPDATE church_ministries SET 
                        ministry_name = ?, description = ?, leader_name = ?, contact_number = ? 
                        WHERE id = ? AND church_id = ?");
                    $stmt->execute([$ministry_name, $description, $leader_name, $contact_number, $ministry_id, $church_id]);
                } else {
                    // Add new ministry
                    $stmt = $pdo->prepare("INSERT INTO church_ministries 
                        (church_id, ministry_name, description, leader_name, contact_number) 
                        VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$church_id, $ministry_name, $description, $leader_name, $contact_number]);
                }
                
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;
            
        case 'delete_ministry':
            $ministry_id = $_POST['ministry_id'] ?? null;
            
            if ($ministry_id) {
                try {
                    $stmt = $pdo->prepare("DELETE FROM church_ministries WHERE id = ? AND church_id = ?");
                    $stmt->execute([$ministry_id, $church_id]);
                    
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