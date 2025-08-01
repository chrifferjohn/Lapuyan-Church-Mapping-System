<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['member_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
                    case 'send_message':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                    throw new Exception('Invalid request method');
                }
                
                $message = trim($_POST['message'] ?? '');
                if (empty($message)) {
                    throw new Exception('Message cannot be empty');
                }
                
                // Get sender info
                if (isset($_SESSION['admin_id'])) {
                    $sender_type = 'admin';
                    $sender_id = $_SESSION['admin_id'];
                    
                    // Get admin's church_id
                    $stmt = $pdo->prepare("SELECT a.*, c.id as church_id FROM church_admins a 
                                          JOIN churches c ON a.church_name = c.name 
                                          WHERE a.id = ?");
                    $stmt->execute([$sender_id]);
                    $admin = $stmt->fetch();
                    $church_id = $admin['church_id'];
                    
                    // Get target member ID (for individual conversations)
                    $target_member_id = $_POST['target_member_id'] ?? null;
                    
                    if ($target_member_id) {
                        // Send message to specific member
                        $stmt = $pdo->prepare("INSERT INTO chat_messages (church_id, sender_type, sender_id, receiver_type, receiver_id, message) 
                                              VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$church_id, $sender_type, $sender_id, 'member', $target_member_id, $message]);
                        echo json_encode(['success' => true, 'message' => 'Message sent to member']);
                    } else {
                        // Send message to all members (broadcast)
                        $stmt = $pdo->prepare("SELECT id FROM church_members WHERE church_id = ? AND status = 'approved'");
                        $stmt->execute([$church_id]);
                        $members = $stmt->fetchAll();
                        
                        foreach ($members as $member) {
                            $stmt = $pdo->prepare("INSERT INTO chat_messages (church_id, sender_type, sender_id, receiver_type, receiver_id, message) 
                                                  VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$church_id, $sender_type, $sender_id, 'member', $member['id'], $message]);
                        }
                        echo json_encode(['success' => true, 'message' => 'Message sent to all members']);
                    }
                    
                } elseif (isset($_SESSION['member_id'])) {
                    $sender_type = 'member';
                    $sender_id = $_SESSION['member_id'];
                    
                    // Get member's church_id
                    $stmt = $pdo->prepare("SELECT church_id FROM church_members WHERE id = ?");
                    $stmt->execute([$sender_id]);
                    $member = $stmt->fetch();
                    $church_id = $member['church_id'];
                    
                    // Get admin of this church
                    $stmt = $pdo->prepare("SELECT a.id FROM church_admins a 
                                          JOIN churches c ON a.church_name = c.name 
                                          WHERE c.id = ?");
                    $stmt->execute([$church_id]);
                    $admin = $stmt->fetch();
                    
                    if ($admin) {
                        $stmt = $pdo->prepare("INSERT INTO chat_messages (church_id, sender_type, sender_id, receiver_type, receiver_id, message) 
                                              VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$church_id, $sender_type, $sender_id, 'admin', $admin['id'], $message]);
                        
                        echo json_encode(['success' => true, 'message' => 'Message sent to admin']);
                    } else {
                        throw new Exception('Admin not found for this church');
                    }
                }
                break;
            
        case 'get_messages':
            if (isset($_SESSION['admin_id'])) {
                $user_type = 'admin';
                $user_id = $_SESSION['admin_id'];
                
                // Get admin's church_id
                $stmt = $pdo->prepare("SELECT a.*, c.id as church_id FROM church_admins a 
                                      JOIN churches c ON a.church_name = c.name 
                                      WHERE a.id = ?");
                $stmt->execute([$user_id]);
                $admin = $stmt->fetch();
                $church_id = $admin['church_id'];
                
                // Get target member ID for individual conversations
                $target_member_id = $_GET['target_member_id'] ?? null;
                
                if ($target_member_id) {
                    // Get messages between admin and specific member
                    $stmt = $pdo->prepare("SELECT cm.*, 
                                          CASE 
                                              WHEN cm.sender_type = 'admin' THEN a.name
                                              WHEN cm.sender_type = 'member' THEN m.name
                                          END as sender_name,
                                          CASE 
                                              WHEN cm.receiver_type = 'admin' THEN a.name
                                              WHEN cm.receiver_type = 'member' THEN m.name
                                          END as receiver_name
                                          FROM chat_messages cm
                                          LEFT JOIN church_admins a ON (cm.sender_type = 'admin' AND cm.sender_id = a.id) 
                                               OR (cm.receiver_type = 'admin' AND cm.receiver_id = a.id)
                                          LEFT JOIN church_members m ON (cm.sender_type = 'member' AND cm.sender_id = m.id) 
                                               OR (cm.receiver_type = 'member' AND cm.receiver_id = m.id)
                                          WHERE cm.church_id = ? AND (
                                              (cm.sender_id = ? AND cm.receiver_id = ?) OR 
                                              (cm.sender_id = ? AND cm.receiver_id = ?)
                                          )
                                          ORDER BY cm.created_at ASC");
                    $stmt->execute([$church_id, $user_id, $target_member_id, $target_member_id, $user_id]);
                } else {
                    // Get all messages where admin is sender or receiver
                    $stmt = $pdo->prepare("SELECT cm.*, 
                                          CASE 
                                              WHEN cm.sender_type = 'admin' THEN a.name
                                              WHEN cm.sender_type = 'member' THEN m.name
                                          END as sender_name,
                                          CASE 
                                              WHEN cm.receiver_type = 'admin' THEN a.name
                                              WHEN cm.receiver_type = 'member' THEN m.name
                                          END as receiver_name
                                          FROM chat_messages cm
                                          LEFT JOIN church_admins a ON (cm.sender_type = 'admin' AND cm.sender_id = a.id) 
                                               OR (cm.receiver_type = 'admin' AND cm.receiver_id = a.id)
                                          LEFT JOIN church_members m ON (cm.sender_type = 'member' AND cm.sender_id = m.id) 
                                               OR (cm.receiver_type = 'member' AND cm.receiver_id = m.id)
                                          WHERE cm.church_id = ? AND (cm.sender_id = ? OR cm.receiver_id = ?)
                                          ORDER BY cm.created_at ASC");
                    $stmt->execute([$church_id, $user_id, $user_id]);
                }
                $messages = $stmt->fetchAll();
                
            } elseif (isset($_SESSION['member_id'])) {
                $user_type = 'member';
                $user_id = $_SESSION['member_id'];
                
                // Get member's church_id
                $stmt = $pdo->prepare("SELECT church_id FROM church_members WHERE id = ?");
                $stmt->execute([$user_id]);
                $member = $stmt->fetch();
                $church_id = $member['church_id'];
                
                // Get messages where member is sender or receiver
                $stmt = $pdo->prepare("SELECT cm.*, 
                                      CASE 
                                          WHEN cm.sender_type = 'admin' THEN a.name
                                          WHEN cm.sender_type = 'member' THEN m.name
                                      END as sender_name,
                                      CASE 
                                          WHEN cm.receiver_type = 'admin' THEN a.name
                                          WHEN cm.receiver_type = 'member' THEN m.name
                                      END as receiver_name
                                      FROM chat_messages cm
                                      LEFT JOIN church_admins a ON (cm.sender_type = 'admin' AND cm.sender_id = a.id) 
                                           OR (cm.receiver_type = 'admin' AND cm.receiver_id = a.id)
                                      LEFT JOIN church_members m ON (cm.sender_type = 'member' AND cm.sender_id = m.id) 
                                           OR (cm.receiver_type = 'member' AND cm.receiver_id = m.id)
                                      WHERE cm.church_id = ? AND (cm.sender_id = ? OR cm.receiver_id = ?)
                                      ORDER BY cm.created_at ASC");
                $stmt->execute([$church_id, $user_id, $user_id]);
                $messages = $stmt->fetchAll();
            }
            
            echo json_encode(['success' => true, 'messages' => $messages]);
            break;
            
        case 'mark_as_read':
            if (isset($_SESSION['admin_id'])) {
                $user_type = 'admin';
                $user_id = $_SESSION['admin_id'];
            } elseif (isset($_SESSION['member_id'])) {
                $user_type = 'member';
                $user_id = $_SESSION['member_id'];
            } else {
                throw new Exception('User not authenticated');
            }
            
            // Mark unread messages as read
            $stmt = $pdo->prepare("UPDATE chat_messages SET is_read = 1 
                                  WHERE receiver_type = ? AND receiver_id = ? AND is_read = 0");
            $stmt->execute([$user_type, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'Messages marked as read']);
            break;
            
        case 'get_unread_count':
            if (isset($_SESSION['admin_id'])) {
                $user_type = 'admin';
                $user_id = $_SESSION['admin_id'];
            } elseif (isset($_SESSION['member_id'])) {
                $user_type = 'member';
                $user_id = $_SESSION['member_id'];
            } else {
                throw new Exception('User not authenticated');
            }
            
            // Get unread message count
            $stmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM chat_messages 
                                  WHERE receiver_type = ? AND receiver_id = ? AND is_read = 0");
            $stmt->execute([$user_type, $user_id]);
            $result = $stmt->fetch();
            
            echo json_encode(['success' => true, 'unread_count' => $result['unread_count']]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
?> 