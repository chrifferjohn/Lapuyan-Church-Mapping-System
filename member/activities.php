<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: login.php");
    exit();
}

// Get member details
$member_id = $_SESSION['member_id'];
$stmt = $pdo->prepare("SELECT m.*, c.name as church_name, c.type as church_type, c.address as church_address 
                       FROM church_members m 
                       LEFT JOIN churches c ON m.church_id = c.id 
                       WHERE m.id = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();

// Get all church activities (both public and private for members)
$stmt = $pdo->prepare("SELECT * FROM church_activities WHERE church_id = ? ORDER BY activity_time DESC");
$stmt->execute([$member['church_id']]);
$activities = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Church Activities - Church Mapping</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        }

        function filterActivities(type) {
            const activities = document.querySelectorAll('.activity-item');
            activities.forEach(activity => {
                if (type === 'all') {
                    activity.style.display = 'block';
                } else {
                    const isPublic = activity.dataset.public === '1';
                    if (type === 'public' && isPublic) {
                        activity.style.display = 'block';
                    } else if (type === 'private' && !isPublic) {
                        activity.style.display = 'block';
                    } else {
                        activity.style.display = 'none';
                    }
                }
            });
        }
    </script>
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg fixed w-full z-10">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <button onclick="toggleSidebar()" class="text-gray-500 hover:text-gray-600 lg:hidden mr-4">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <a href="dashboard.php" class="text-xl font-bold text-gray-800">Church Mapping</a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600">Welcome, <?php echo htmlspecialchars($member['name']); ?></span>
                    <a href="logout.php" class="text-red-600 hover:text-red-800">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside id="sidebar" class="fixed top-0 left-0 z-20 h-full w-64 bg-white shadow-lg transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out pt-16">
        <div class="p-4">
            <div class="mb-8">
                <div class="flex items-center space-x-3 p-3 bg-blue-50 rounded-lg">
                    <i class="fas fa-user text-2xl text-blue-600"></i>
                    <div>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($member['name']); ?></p>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($member['church_name']); ?></p>
                    </div>
                </div>
            </div>

            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="view-church.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-church"></i>
                    <span>Church Details</span>
                </a>
                <a href="events.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Events</span>
                </a>
                <a href="announcements.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-bullhorn"></i>
                    <span>Announcements</span>
                </a>
                <a href="activities.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
                    <i class="fas fa-chart-bar"></i>
                    <span>Activities</span>
                </a>
                <a href="officers.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-users-cog"></i>
                    <span>Church Officers</span>
                </a>
                <a href="chat.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-comments"></i>
                    <span>Chat with Admin</span>
                    <span id="chat-notification" class="bg-red-500 text-white text-xs rounded-full px-2 py-1 hidden">0</span>
                </a>
                <a href="../visitor/visitor-map.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>View Map</span>
                </a>
            </nav>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="lg:ml-64 pt-16">
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h2 class="text-2xl font-bold text-gray-900">Church Activities</h2>
                            <p class="text-gray-600">View all activities from <?php echo htmlspecialchars($member['church_name']); ?></p>
                        </div>
                        <div class="flex space-x-2">
                            <button onclick="filterActivities('all')" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                                All Activities
                            </button>
                            <button onclick="filterActivities('public')" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition duration-200">
                                Public Only
                            </button>
                            <button onclick="filterActivities('private')" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition duration-200">
                                Private Only
                            </button>
                        </div>
                    </div>

                    <!-- Activities List -->
                    <div class="space-y-4">
                        <?php if (empty($activities)): ?>
                            <div class="text-center py-12">
                                <i class="fas fa-chart-bar text-6xl text-gray-300 mb-4"></i>
                                <p class="text-xl text-gray-500">No activities found</p>
                                <p class="text-gray-400">Activities will appear here once they are added by the church admin.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($activities as $activity): ?>
                                <?php 
                                $additionalData = json_decode($activity['additional_data'] ?? '{}', true);
                                $isPublic = $additionalData['is_public'] ?? false;
                                $imagePath = $additionalData['image_path'] ?? null;
                                ?>
                                <div class="activity-item border rounded-lg p-6 hover:bg-gray-50 transition duration-200" data-public="<?php echo $isPublic ? '1' : '0'; ?>">
                                    <div class="flex items-start space-x-4">
                                        <?php if ($imagePath && file_exists('../' . $imagePath)): ?>
                                            <div class="flex-shrink-0">
                                                <img src="../<?php echo htmlspecialchars($imagePath); ?>" 
                                                     alt="Activity Image" 
                                                     class="w-20 h-20 rounded-lg object-cover">
                                            </div>
                                        <?php endif; ?>
                                        <div class="flex-1">
                                            <div class="flex items-start justify-between">
                                                <div>
                                                    <h3 class="text-lg font-semibold text-gray-800">
                                                        <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $activity['activity_type']))); ?>
                                                    </h3>
                                                    <p class="text-gray-600 mt-2"><?php echo nl2br(htmlspecialchars($activity['description'])); ?></p>
                                                </div>
                                                <div class="flex items-center space-x-2">
                                                    <span class="inline-block px-3 py-1 text-sm rounded-full <?php echo $isPublic ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                                        <i class="fas <?php echo $isPublic ? 'fa-globe' : 'fa-lock'; ?> mr-1"></i>
                                                        <?php echo $isPublic ? 'Public' : 'Private'; ?>
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="mt-4 flex items-center space-x-6 text-sm text-gray-500">
                                                <span class="flex items-center">
                                                    <i class="fas fa-clock mr-2"></i>
                                                    <?php echo date('F j, Y g:i A', strtotime($activity['activity_time'])); ?>
                                                </span>
                                                <?php if ($activity['user_ip']): ?>
                                                    <span class="flex items-center">
                                                        <i class="fas fa-network-wired mr-2"></i>
                                                        IP: <?php echo htmlspecialchars($activity['user_ip']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 