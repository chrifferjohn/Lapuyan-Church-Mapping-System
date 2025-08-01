<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in (visitor, member, or admin)
if (!isset($_SESSION['visitor_id']) && !isset($_SESSION['member_id']) && !isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'send_visitor_message':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $message = trim($_POST['message'] ?? '');
            $church_id = intval($_POST['church_id'] ?? 0);
            $visitor_name = trim($_POST['visitor_name'] ?? 'Anonymous');
            $visitor_email = trim($_POST['visitor_email'] ?? '');
            
            if (empty($message)) {
                throw new Exception('Message cannot be empty');
            }
            
            if ($church_id <= 0) {
                throw new Exception('Invalid church ID');
            }
            
            // Get admin of this church
            $stmt = $pdo->prepare("SELECT a.id FROM church_admins a 
                                  JOIN churches c ON a.church_name = c.name 
                                  WHERE c.id = ? AND c.status = 'active'");
            $stmt->execute([$church_id]);
            $admin = $stmt->fetch();
            
            if (!$admin) {
                throw new Exception('Church admin not found or church is inactive');
            }
            
            // Store visitor message
            $stmt = $pdo->prepare("INSERT INTO chat_messages (church_id, sender_type, sender_id, receiver_type, receiver_id, message, additional_data) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?)");
            $additional_data = json_encode([
                'visitor_name' => $visitor_name,
                'visitor_email' => $visitor_email,
                'is_visitor_message' => true
            ]);
            $stmt->execute([$church_id, 'visitor', 0, 'admin', $admin['id'], $message, $additional_data]);
            
            echo json_encode(['success' => true, 'message' => 'Message sent to church admin']);
            break;
            
        case 'send_message':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $message = trim($_POST['message'] ?? '');
            $church_id = intval($_POST['church_id'] ?? 0);
            $target_type = $_POST['target_type'] ?? 'visitor';
            
            if (empty($message)) {
                throw new Exception('Message cannot be empty');
            }
            
            if ($church_id <= 0) {
                throw new Exception('Invalid church ID');
            }
            
            // Check if admin is logged in
            if (!isset($_SESSION['admin_id'])) {
                throw new Exception('Admin not logged in');
            }
            
            // Store admin message to visitor
            $stmt = $pdo->prepare("INSERT INTO chat_messages (church_id, sender_type, sender_id, receiver_type, receiver_id, message, additional_data) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?)");
            $additional_data = json_encode([
                'is_admin_response' => true
            ]);
            $stmt->execute([$church_id, 'admin', $_SESSION['admin_id'], 'visitor', 0, $message, $additional_data]);
            
            echo json_encode(['success' => true, 'message' => 'Message sent to visitor']);
            break;
            
        case 'get_visitor_messages':
            $church_id = intval($_GET['church_id'] ?? 0);
            
            if ($church_id <= 0) {
                throw new Exception('Invalid church ID');
            }
            
            // Get messages for this church (visitor messages and admin responses)
            $stmt = $pdo->prepare("SELECT cm.*, 
                                  CASE 
                                      WHEN cm.sender_type = 'admin' THEN a.name
                                      WHEN cm.sender_type = 'visitor' THEN JSON_EXTRACT(cm.additional_data, '$.visitor_name')
                                      WHEN cm.sender_type = 'member' THEN m.name
                                  END as sender_name
                                  FROM chat_messages cm
                                  LEFT JOIN church_admins a ON cm.sender_type = 'admin' AND cm.sender_id = a.id
                                  LEFT JOIN church_members m ON cm.sender_type = 'member' AND cm.sender_id = m.id
                                  WHERE cm.church_id = ? AND (
                                      cm.sender_type = 'visitor' OR 
                                      (cm.sender_type = 'admin' AND cm.receiver_type = 'visitor')
                                  )
                                  ORDER BY cm.created_at ASC");
            $stmt->execute([$church_id]);
            $messages = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'messages' => $messages]);
            break;
            
        case 'get_church_info':
            $church_id = intval($_GET['church_id'] ?? 0);
            
            if ($church_id <= 0) {
                throw new Exception('Invalid church ID');
            }
            
            // Get church information
            $stmt = $pdo->prepare("SELECT c.*, a.name as admin_name, a.email as admin_email 
                                  FROM churches c 
                                  LEFT JOIN church_admins a ON a.church_name = c.name 
                                  WHERE c.id = ? AND c.status = 'active'");
            $stmt->execute([$church_id]);
            $church = $stmt->fetch();
            
            if (!$church) {
                throw new Exception('Church not found or inactive');
            }
            
            echo json_encode(['success' => true, 'church' => $church]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
?> 