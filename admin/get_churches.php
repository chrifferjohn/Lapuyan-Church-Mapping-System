<?php
require_once '../config/database.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Not authorized']);
    exit();
}

// Fetch all churches with their statistics
$stmt = $pdo->prepare("SELECT c.*, 
    COALESCE(c.total_members, 0) as total_members,
    COALESCE(c.male_members, 0) as male_members,
    COALESCE(c.female_members, 0) as female_members,
    COALESCE(c.youth_members, 0) as youth_members,
    COALESCE(v.total_visitors, 0) as total_visitors,
    COALESCE(v.total_visits, 0) as total_visits
    FROM churches c
    LEFT JOIN (
        SELECT church_id,
            COUNT(DISTINCT visitor_ip) as total_visitors,
            COUNT(*) as total_visits
        FROM church_visitors 
        WHERE visit_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY church_id
    ) v ON c.id = v.church_id
    ORDER BY c.name ASC");
$stmt->execute();
$churches = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return JSON response
header('Content-Type: application/json');
echo json_encode($churches); 