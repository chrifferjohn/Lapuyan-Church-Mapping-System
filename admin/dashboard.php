<?php
require_once '../config/database.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Get admin details
$admin_id = $_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT a.*, c.* FROM church_admins a 
                      JOIN churches c ON a.church_name = c.name 
                      WHERE a.id = ?");
$stmt->execute([$admin_id]);
$church = $stmt->fetch();

// Fetch visitor statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(DISTINCT visitor_ip) as total_visitors,
    COUNT(*) as total_visits,
    COUNT(DISTINCT DATE(visit_time)) as unique_days
    FROM church_visitors 
    WHERE church_id = ? 
    AND visit_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stmt->execute([$church['id']]);
$visitor_stats = $stmt->fetch();

// Fetch member login statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(DISTINCT m.id) as total_members,
    COUNT(DISTINCT ml.member_id) as active_members,
    COUNT(ml.id) as total_logins
    FROM church_members m 
    LEFT JOIN member_logins ml ON m.id = ml.member_id 
    AND ml.login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    WHERE m.church_id = ?");
$stmt->execute([$church['id']]);
$member_stats = $stmt->fetch();

// Fetch upcoming events
$stmt = $pdo->prepare("SELECT * FROM church_events 
                      WHERE church_id = ? 
                      AND event_date >= CURDATE() 
                      ORDER BY event_date ASC, event_time ASC 
                      LIMIT 3");
$stmt->execute([$church['id']]);
$upcoming_events = $stmt->fetchAll();

// Fetch recent announcements
$stmt = $pdo->prepare("SELECT * FROM announcements 
                      WHERE church_id = ? 
                      ORDER BY created_at DESC 
                      LIMIT 3");
$stmt->execute([$church['id']]);
$recent_announcements = $stmt->fetchAll();

// Fetch recent activities
$stmt = $pdo->prepare("SELECT * FROM church_activities 
                      WHERE church_id = ? 
                      ORDER BY activity_time DESC 
                      LIMIT 5");
$stmt->execute([$church['id']]);
$recent_activities = $stmt->fetchAll();

// Fetch activity statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_activities,
    COUNT(DISTINCT DATE(activity_time)) as active_days,
    COUNT(CASE WHEN activity_time >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as weekly_activities
    FROM church_activities 
    WHERE church_id = ?");
$stmt->execute([$church['id']]);
$activity_stats = $stmt->fetch();

// Fetch officer statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_officers,
    COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_officers
    FROM church_officers 
    WHERE church_id = ?");
$stmt->execute([$church['id']]);
$officer_stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Church Mapping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        }

        // Chat notification functionality
        function checkUnreadMessages() {
            fetch('../api/chat_api.php?action=get_unread_count')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const notification = document.getElementById('chat-notification');
                        if (data.unread_count > 0) {
                            notification.textContent = data.unread_count;
                            notification.classList.remove('hidden');
                        } else {
                            notification.classList.add('hidden');
                        }
                    }
                })
                .catch(error => console.error('Error checking unread messages:', error));
        }

        // Check for unread messages every 30 seconds
        checkUnreadMessages();
        setInterval(checkUnreadMessages, 30000);
    </script>
</head>
<body class="bg-gray-100 min-h-screen">
    <!-- Top Navbar -->
    <nav class="bg-white shadow-md fixed w-full z-10">
        <div class="max-w-full px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <button onclick="toggleSidebar()" class="text-gray-500 hover:text-gray-600 lg:hidden mr-4">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <a href="../index.php" class="flex items-center space-x-2 text-blue-600">
                        <i class="fas fa-church text-2xl"></i>
                        <span class="font-bold text-xl">Church Mapping</span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">
                        <i class="fas fa-user-shield mr-2"></i>
                        Welcome, <?php echo htmlspecialchars($church['name']); ?>
                    </span>
                    <a href="logout.php" class="text-red-600 hover:text-red-800">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside id="sidebar" class="fixed top-0 left-0 z-20 h-full w-64 bg-white shadow-lg transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out pt-16">
        <div class="p-4">
            <div class="mb-8">
                <div class="flex items-center space-x-3 p-3 bg-blue-50 rounded-lg">
                    <i class="fas fa-user-shield text-2xl text-blue-600"></i>
                    <div>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($church['name']); ?></p>
                        <p class="text-sm text-gray-600">Church Admin</p>
                    </div>
                </div>
            </div>

            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="manage-church.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-church"></i>
                    <span>Manage Church</span>
                </a>
                <a href="events.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Events</span>
                </a>
                <a href="announcements.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-bullhorn"></i>
                    <span>Announcements</span>
                </a>
                <a href="view-map.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>View Map</span>
                </a>
                <a href="member-approval.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-user-check"></i>
                    <span>Member Approval</span>
                </a>
                <a href="activities.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-chart-bar"></i>
                    <span>Activities</span>
                </a>
                <a href="chat.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-comments"></i>
                    <span>Chat with Members</span>
                    <span id="chat-notification" class="bg-red-500 text-white text-xs rounded-full px-2 py-1 hidden">0</span>
                </a>
                <a href="manage-church-status.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-toggle-on"></i>
                    <span>Church Status</span>
                </a>
                <a href="manage-officers.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-users-cog"></i>
                    <span>Manage Officers</span>
                </a>
            </nav>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="lg:ml-64 pt-16 min-h-screen">
        <div class="p-8">
            <!-- Church Overview Section -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Total Members Card -->
            <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Members</p>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo number_format($church['total_members']); ?></h3>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-users text-2xl text-blue-600"></i>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-2 text-sm">
                        <div class="text-center">
                            <p class="text-gray-600">Male</p>
                            <p class="font-semibold"><?php echo number_format($church['male_members']); ?></p>
                        </div>
                        <div class="text-center">
                            <p class="text-gray-600">Female</p>
                            <p class="font-semibold"><?php echo number_format($church['female_members']); ?></p>
                        </div>
                        <div class="text-center">
                            <p class="text-gray-600">Youth</p>
                            <p class="font-semibold"><?php echo number_format($church['youth_members']); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Visitor Statistics Card -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Monthly Visitors</p>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo number_format($visitor_stats['total_visitors']); ?></h3>
                        </div>
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-chart-line text-2xl text-green-600"></i>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
                        <div class="text-center">
                            <p class="text-gray-600">Total Visits</p>
                            <p class="font-semibold"><?php echo number_format($visitor_stats['total_visits']); ?></p>
                        </div>
                        <div class="text-center">
                            <p class="text-gray-600">Active Members</p>
                            <p class="font-semibold"><?php echo number_format($member_stats['active_members']); ?></p>
                        </div>
                    </div>
                    </div>

                <!-- Church Type Card -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Church Type</p>
                            <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($church['type']); ?></h3>
                        </div>
                        <div class="bg-yellow-100 p-3 rounded-full">
                            <i class="fas fa-church text-2xl text-yellow-600"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <p class="text-sm text-gray-600">Location</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($church['address']); ?></p>
                    </div>
                    <div class="mt-4">
                        <p class="text-sm text-gray-600">Status</p>
                        <span class="inline-block px-3 py-1 rounded-full text-sm font-medium <?php echo $church['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                            <i class="fas <?php echo $church['status'] === 'active' ? 'fa-check-circle' : 'fa-times-circle'; ?> mr-1"></i>
                            <?php echo ucfirst($church['status']); ?>
                        </span>
                    </div>
                    </div>

                <!-- Contact Info Card -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Contact Information</p>
                            <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($church['contact']); ?></h3>
                        </div>
                        <div class="bg-purple-100 p-3 rounded-full">
                            <i class="fas fa-phone text-2xl text-purple-600"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <p class="text-sm text-gray-600">Email</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($church['email']); ?></p>
                            </div>
                            </div>

                <!-- Website Card -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Website</p>
                            <h3 class="text-xl font-bold text-gray-800">
                                <?php if (!empty($church['website'])): ?>
                                    <a href="<?php echo htmlspecialchars($church['website']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800">
                                        Visit Website
                                    </a>
                                <?php else: ?>
                                    <span class="text-gray-500">Not Available</span>
                                <?php endif; ?>
                            </h3>
                            </div>
                        <div class="bg-yellow-100 p-3 rounded-full">
                            <i class="fas fa-globe text-2xl text-yellow-600"></i>
                        </div>
                    </div>
                </div>

                <!-- Activities Statistics Card -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Activities</p>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo number_format($activity_stats['total_activities']); ?></h3>
                        </div>
                        <div class="bg-indigo-100 p-3 rounded-full">
                            <i class="fas fa-chart-bar text-2xl text-indigo-600"></i>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
                        <div class="text-center">
                            <p class="text-gray-600">This Week</p>
                            <p class="font-semibold"><?php echo number_format($activity_stats['weekly_activities']); ?></p>
                        </div>
                        <div class="text-center">
                            <p class="text-gray-600">Active Days</p>
                            <p class="font-semibold"><?php echo number_format($activity_stats['active_days']); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Officers Statistics Card -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Officers</p>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo number_format($officer_stats['total_officers']); ?></h3>
                        </div>
                        <div class="bg-purple-100 p-3 rounded-full">
                            <i class="fas fa-users-cog text-2xl text-purple-600"></i>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
                        <div class="text-center">
                            <p class="text-gray-600">Active</p>
                            <p class="font-semibold"><?php echo number_format($officer_stats['active_officers']); ?></p>
                        </div>
                        <div class="text-center">
                            <p class="text-gray-600">Inactive</p>
                            <p class="font-semibold"><?php echo number_format($officer_stats['total_officers'] - $officer_stats['active_officers']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activities Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Upcoming Events -->
                <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-gray-800">Upcoming Events</h2>
                        <a href="events.php" class="text-blue-600 hover:text-blue-800 text-sm">
                            View All <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
                <?php if (empty($upcoming_events)): ?>
                    <p class="text-gray-600 text-center py-4">No upcoming events scheduled.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($upcoming_events as $event): ?>
                            <div class="border rounded-lg p-4 hover:bg-gray-50">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($event['title']); ?></h3>
                                        <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($event['description']); ?></p>
                                        <div class="mt-2 text-sm text-gray-500">
                                            <p><i class="fas fa-calendar mr-2"></i><?php echo date('F j, Y', strtotime($event['event_date'])); ?></p>
                                            <p><i class="fas fa-clock mr-2"></i><?php echo date('g:i A', strtotime($event['event_time'])); ?></p>
                                            <p><i class="fas fa-map-marker-alt mr-2"></i><?php echo htmlspecialchars($event['location']); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                            </div>

                <!-- Recent Announcements -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-gray-800">Recent Announcements</h2>
                        <a href="announcements.php" class="text-blue-600 hover:text-blue-800 text-sm">
                            View All <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                    <?php if (empty($recent_announcements)): ?>
                        <p class="text-gray-600 text-center py-4">No announcements yet.</p>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($recent_announcements as $announcement): ?>
                                <div class="border rounded-lg p-4 hover:bg-gray-50">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($announcement['title']); ?></h3>
                                            <p class="text-gray-600 mt-2"><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p>
                                            <div class="mt-2 text-sm text-gray-500">
                                                <p>
                                                    <i class="fas <?php echo $announcement['is_public'] ? 'fa-globe text-green-600' : 'fa-lock text-red-600'; ?> mr-2"></i>
                                                    <?php echo $announcement['is_public'] ? 'Public Announcement' : 'Private Announcement'; ?>
                                                </p>
                                                <p>
                                                    <i class="fas fa-clock mr-2"></i>
                                                    Posted on <?php echo date('F j, Y g:i A', strtotime($announcement['created_at'])); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                </div>

                <!-- Recent Activities -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-xl font-bold text-gray-800">Recent Activities</h2>
                        <a href="activities.php" class="text-blue-600 hover:text-blue-800 text-sm">
                            View All <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                    <?php if (empty($recent_activities)): ?>
                        <p class="text-gray-600 text-center py-4">No recent activities.</p>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="border rounded-lg p-4 hover:bg-gray-50">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $activity['activity_type']))); ?></h3>
                                            <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($activity['description']); ?></p>
                                            <div class="mt-2 text-sm text-gray-500">
                                                <p><i class="fas fa-clock mr-2"></i><?php echo date('M j, Y g:i A', strtotime($activity['activity_time'])); ?></p>
                                                <?php 
                                                $additionalData = json_decode($activity['additional_data'] ?? '{}', true);
                                                $isPublic = $additionalData['is_public'] ?? false;
                                                ?>
                                                <p>
                                                    <i class="fas <?php echo $isPublic ? 'fa-globe text-green-600' : 'fa-lock text-red-600'; ?> mr-2"></i>
                                                    <?php echo $isPublic ? 'Public Activity' : 'Private Activity'; ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html> 