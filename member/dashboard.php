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

// Get church events
$stmt = $pdo->prepare("SELECT * FROM church_events WHERE church_id = ? ORDER BY event_date DESC LIMIT 5");
$stmt->execute([$member['church_id']]);
$events = $stmt->fetchAll();

// Get announcements
$stmt = $pdo->prepare("SELECT * FROM announcements WHERE church_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$member['church_id']]);
$announcements = $stmt->fetchAll();

// Get church activities (both public and private for members)
$stmt = $pdo->prepare("SELECT * FROM church_activities WHERE church_id = ? ORDER BY activity_time DESC LIMIT 5");
$stmt->execute([$member['church_id']]);
$activities = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard - Church Mapping</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        }

        // Function to mark notifications as read and reset count
        function markAsRead() {
            const notificationCount = document.getElementById('notification-count');
            if (notificationCount) {
                notificationCount.style.display = 'none';
                // Update the notification count text
                const notificationText = document.getElementById('notification-text');
                if (notificationText) {
                    notificationText.textContent = 'No new notifications';
                }
            }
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
                    <!-- Notifications Dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="text-gray-600 hover:text-gray-800 relative">
                            <i class="fas fa-bell text-xl"></i>
                            <?php if (!empty($announcements)): ?>
                                <span id="notification-count" class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-4 w-4 flex items-center justify-center">
                                    <?php echo count($announcements); ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        <div x-show="open" 
                             @click.away="open = false" 
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-lg py-2 z-50">
                            <div class="px-4 py-2 border-b">
                                <h3 class="text-lg font-semibold">Notifications</h3>
                            </div>
                            <div class="max-h-96 overflow-y-auto">
                                <?php if (empty($announcements)): ?>
                                    <p id="notification-text" class="px-4 py-2 text-gray-500">No new notifications</p>
                                <?php else: ?>
                                    <?php foreach ($announcements as $announcement): ?>
                                        <a href="announcements.php" class="block px-4 py-2 hover:bg-gray-100" onclick="markAsRead()">
                                            <div class="flex items-start">
                                                <div class="flex-shrink-0">
                                                    <i class="fas fa-bullhorn text-blue-500 mt-1"></i>
                                                </div>
                                                <div class="ml-3">
                                                    <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($announcement['title']); ?></p>
                                                    <p class="text-xs text-gray-500"><?php echo date('M d, Y', strtotime($announcement['created_at'])); ?></p>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="px-4 py-2 border-t">
                                <a href="announcements.php" class="text-sm text-blue-600 hover:text-blue-800" onclick="markAsRead()">View all notifications</a>
                            </div>
                        </div>
                    </div>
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
                <a href="dashboard.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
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
                <a href="activities.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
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

    <!-- Main Content with Sidebar -->
    <div class="lg:ml-64 pt-16">
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <div class="flex">
                <!-- Sidebar Content -->
                <div class="w-1/4 pr-6">
                    <!-- Events Section -->
                    <div class="bg-white shadow rounded-lg mb-6">
                        <div class="px-4 py-5 sm:p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Upcoming Events</h3>
                            <?php if (empty($events)): ?>
                                <p class="text-gray-500">No upcoming events</p>
                            <?php else: ?>
                                <div class="space-y-4">
                                    <?php foreach ($events as $event): ?>
                                        <div class="border-l-4 border-blue-500 pl-4">
                                            <h4 class="font-medium"><?php echo htmlspecialchars($event['title']); ?></h4>
                                            <p class="text-sm text-gray-600">
                                                <i class="far fa-calendar-alt mr-2"></i>
                                                <?php echo date('M d, Y', strtotime($event['event_date'])); ?>
                                            </p>
                                            <p class="text-sm text-gray-600">
                                                <i class="far fa-clock mr-2"></i>
                                                <?php echo date('g:i A', strtotime($event['event_time'])); ?>
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Activities Section -->
                    <div class="bg-white shadow rounded-lg">
                        <div class="px-4 py-5 sm:p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Recent Activities</h3>
                            <?php if (empty($activities)): ?>
                                <p class="text-gray-500">No recent activities</p>
                            <?php else: ?>
                                <div class="space-y-4">
                                    <?php foreach ($activities as $activity): ?>
                                        <div class="border-l-4 border-green-500 pl-4">
                                            <h4 class="font-medium text-sm"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $activity['activity_type']))); ?></h4>
                                            <p class="text-xs text-gray-600 mb-1"><?php echo htmlspecialchars($activity['description']); ?></p>
                                            <p class="text-xs text-gray-500">
                                                <i class="far fa-clock mr-1"></i>
                                                <?php echo date('M d, Y g:i A', strtotime($activity['activity_time'])); ?>
                                            </p>
                                            <?php 
                                            $additionalData = json_decode($activity['additional_data'] ?? '{}', true);
                                            $isPublic = $additionalData['is_public'] ?? false;
                                            ?>
                                            <span class="inline-block px-2 py-1 text-xs rounded-full <?php echo $isPublic ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                                <?php echo $isPublic ? 'Public' : 'Private'; ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="w-3/4">
                    <!-- Profile Section -->
                    <div class="bg-white shadow rounded-lg mb-6">
                        <div class="px-4 py-5 sm:p-6">
                            <div class="flex items-center space-x-4">
                                <?php if ($member['id_picture']): ?>
                                    <img src="../uploads/members/<?php echo htmlspecialchars($member['id_picture']); ?>" 
                                         alt="Profile Picture" 
                                         class="h-24 w-24 rounded-full object-cover">
                                <?php else: ?>
                                    <div class="h-24 w-24 rounded-full bg-gray-200 flex items-center justify-center">
                                        <i class="fas fa-user text-gray-400 text-4xl"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <h2 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($member['name']); ?></h2>
                                    <p class="text-gray-600"><?php echo htmlspecialchars($member['email']); ?></p>
                                    <p class="text-gray-600"><?php echo htmlspecialchars($member['phone']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Church Information -->
                    <div class="bg-white shadow rounded-lg mb-6">
                        <div class="px-4 py-5 sm:p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Church Information</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-gray-600">Church Name</p>
                                    <p class="text-lg font-medium"><?php echo htmlspecialchars($member['church_name']); ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Church Type</p>
                                    <p class="text-lg font-medium"><?php echo htmlspecialchars($member['church_type']); ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Address</p>
                                    <p class="text-lg font-medium"><?php echo htmlspecialchars($member['church_address']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Map Section -->
                    <div class="bg-white shadow rounded-lg">
                        <div class="px-4 py-5 sm:p-6">
                            <div class="flex justify-between items-center mb-4">
                                <h3 class="text-lg font-medium text-gray-900">Church Location</h3>
                                <div class="flex space-x-2">
                                    <button onclick="changeMapType('street')" class="px-3 py-1 text-sm bg-blue-600 text-white rounded hover:bg-blue-700">Street View</button>
                                    <button onclick="changeMapType('satellite')" class="px-3 py-1 text-sm bg-gray-600 text-white rounded hover:bg-gray-700">Satellite View</button>
                                </div>
                            </div>
                            <div id="map" class="h-96 rounded-lg"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Load Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script>
        // Initialize map
        var map = L.map('map', {
            center: [7.6347, 123.1686], // Lapuyan coordinates
            zoom: 13
        });

        // Define map layers
        const streetLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors, © CartoDB'
        });

        const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '© Esri'
        });

        // Add default layer
        streetLayer.addTo(map);

        // Add church marker
        var churchIcon = L.icon({
            iconUrl: '../assets/images/church-icon.svg',
            iconSize: [32, 32],
            iconAnchor: [16, 32],
            popupAnchor: [0, -32]
        });

        // Get church coordinates from database
        <?php
        $stmt = $pdo->prepare("SELECT latitude, longitude FROM churches WHERE id = ?");
        $stmt->execute([$member['church_id']]);
        $church_location = $stmt->fetch();
        if ($church_location && $church_location['latitude'] && $church_location['longitude']):
        ?>
        L.marker([<?php echo $church_location['latitude']; ?>, <?php echo $church_location['longitude']; ?>], {icon: churchIcon})
            .addTo(map)
            .bindPopup(`
                <div class="church-popup">
                    <h3><?php echo htmlspecialchars($member['church_name']); ?></h3>
                    <p><i class="fas fa-church text-blue-500 mr-1"></i> <?php echo htmlspecialchars($member['church_type']); ?></p>
                    <p><i class="fas fa-map-marker-alt text-red-500 mr-1"></i> <?php echo htmlspecialchars($member['church_address']); ?></p>
                </div>
            `);
        <?php endif; ?>

        // Function to change map type
        function changeMapType(type) {
            if (type === 'satellite') {
                map.removeLayer(streetLayer);
                map.addLayer(satelliteLayer);
            } else {
                map.removeLayer(satelliteLayer);
                map.addLayer(streetLayer);
            }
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
</body>
</html> 