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
$stmt = $pdo->prepare("SELECT m.*, c.*, 
                       c.image as church_image,
                       c.contact as phone,
                       c.email,
                       c.website
                       FROM church_members m 
                       LEFT JOIN churches c ON m.church_id = c.id 
                       WHERE m.id = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();

// Initialize default values if fields are not set
$member = array_merge([
    'church_image' => '',
    'website' => '',
    'phone' => '',
    'email' => '',
    'name' => '',
    'type' => '',
    'address' => ''
], $member ?: []);

// Get church services
$stmt = $pdo->prepare("SELECT * FROM church_services WHERE church_id = ? ORDER BY service_time");
$stmt->execute([$member['church_id']]);
$services = $stmt->fetchAll();

// Get church ministries
$stmt = $pdo->prepare("SELECT * FROM church_ministries WHERE church_id = ?");
$stmt->execute([$member['church_id']]);
$ministries = $stmt->fetchAll();

// Get public events
$stmt = $pdo->prepare("SELECT * FROM church_events WHERE church_id = ? AND is_private = 0 ORDER BY event_date DESC, event_time DESC");
$stmt->execute([$member['church_id']]);
$events = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Church Details - Church Mapping</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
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
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($member['name']); ?></p>
                    </div>
                </div>
            </div>

            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="view-church.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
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
                <a href="../visitor/visitor-map.php"  class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>View Map</span>
                </a>
            </nav>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="lg:ml-64 pt-16">
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <!-- Church Header -->
            <div class="bg-white shadow rounded-lg mb-6">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center space-x-4">
                        <?php if (!empty($member['church_image'])): ?>
                            <img src="../uploads/churches/<?php echo htmlspecialchars($member['church_image']); ?>" 
                                 alt="Church Image" 
                                 class="h-32 w-32 rounded-lg object-cover">
                        <?php else: ?>
                            <div class="h-32 w-32 rounded-lg bg-gray-200 flex items-center justify-center">
                                <i class="fas fa-church text-gray-400 text-4xl"></i>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h2 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($member['name']); ?></h2>
                            <p class="text-gray-600"><?php echo htmlspecialchars($member['type']); ?></p>
                            <p class="text-gray-600">
                                <i class="fas fa-map-marker-alt mr-2"></i>
                                <?php echo htmlspecialchars($member['address']); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Church Services -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Church Services</h3>
                        <?php if (empty($services)): ?>
                            <p class="text-gray-500">No services scheduled</p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($services as $service): ?>
                                    <div class="border-l-4 border-blue-500 pl-4">
                                        <h4 class="font-medium"><?php echo htmlspecialchars($service['service_name']); ?></h4>
                                        <p class="text-sm text-gray-600">
                                            <i class="far fa-clock mr-2"></i>
                                            <?php echo date('g:i A', strtotime($service['service_time'])); ?>
                                        </p>
                                        <p class="text-sm text-gray-600">
                                            <i class="fas fa-calendar-day mr-2"></i>
                                            <?php echo htmlspecialchars($service['service_day']); ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Church Ministries -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Church Ministries</h3>
                        <?php if (empty($ministries)): ?>
                            <p class="text-gray-500">No ministries available</p>
                        <?php else: ?>
                            <div class="grid grid-cols-1 gap-4">
                                <?php foreach ($ministries as $ministry): ?>
                                    <div class="p-4 bg-gray-50 rounded-lg">
                                        <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($ministry['ministry_name']); ?></h4>
                                        <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($ministry['description']); ?></p>
                                        <?php if ($ministry['leader_name']): ?>
                                            <p class="text-sm text-gray-600 mt-2">
                                                <i class="fas fa-user mr-2"></i>
                                                Leader: <?php echo htmlspecialchars($ministry['leader_name']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Church Information -->
                <div class="bg-white shadow rounded-lg md:col-span-2">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Church Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <h4 class="font-medium text-gray-900 mb-2">Contact Information</h4>
                                <div class="space-y-2">
                                    <?php if (!empty($member['phone'])): ?>
                                        <p class="text-gray-600">
                                            <i class="fas fa-phone mr-2"></i>
                                            <?php echo htmlspecialchars($member['phone']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if (!empty($member['email'])): ?>
                                        <p class="text-gray-600">
                                            <i class="fas fa-envelope mr-2"></i>
                                            <?php echo htmlspecialchars($member['email']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if (!empty($member['website'])): ?>
                                        <p class="text-gray-600">
                                            <i class="fas fa-globe mr-2"></i>
                                            <a href="<?php echo htmlspecialchars($member['website']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800">
                                                <?php echo htmlspecialchars($member['website']); ?>
                                            </a>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div>
                                <h4 class="font-medium text-gray-900 mb-2">Additional Information</h4>
                                <div class="space-y-2">
                                    <p class="text-gray-600">
                                        <i class="fas fa-cross mr-2"></i>
                                        Type: <?php echo htmlspecialchars($member['type']); ?>
                                    </p>
                                    <?php if (!empty($member['description'])): ?>
                                        <p class="text-gray-600">
                                            <i class="fas fa-info-circle mr-2"></i>
                                            <?php echo htmlspecialchars($member['description']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Church Map Section -->
    <div class="max-w-7xl mx-auto pb-10 px-4">
        <div class="bg-white shadow rounded-lg p-6 mt-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Church Location Map</h3>
            <div id="churchMap" style="height: 350px; width: 100%; border-radius: 12px; overflow: hidden;"></div>
        </div>
    </div>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var lat = <?php echo json_encode($member['latitude'] ?? 0); ?>;
            var lng = <?php echo json_encode($member['longitude'] ?? 0); ?>;
            if (lat && lng) {
                var map = L.map('churchMap', {
                    center: [lat, lng],
                    zoom: 16,
                    zoomControl: true
                });
                L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap contributors, © CartoDB'
                }).addTo(map);
                var marker = L.marker([lat, lng]).addTo(map);
                marker.bindPopup(`
                    <div class='church-popup'>
                        <div class='text-center mb-2'>
                            <i class='fas fa-church text-2xl text-blue-600'></i>
                            <h3 class='text-lg font-bold text-gray-800 mt-1'><?php echo htmlspecialchars($member['name']); ?></h3>
                            <span class='inline-block px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm mt-1'><?php echo htmlspecialchars($member['type']); ?></span>
                        </div>
                        <div class='space-y-1'>
                            <p class='flex items-center text-gray-700'><i class='fas fa-map-marker-alt text-red-500 w-5'></i><span class='ml-2'><?php echo htmlspecialchars($member['address']); ?></span></p>
                            <p class='flex items-center text-gray-700'><i class='fas fa-phone text-green-500 w-5'></i><span class='ml-2'><?php echo htmlspecialchars($member['phone']); ?></span></p>
                            <p class='flex items-center text-gray-700'><i class='fas fa-envelope text-purple-500 w-5'></i><span class='ml-2'><?php echo htmlspecialchars($member['email']); ?></span></p>
                        </div>
                    </div>
                `, {maxWidth: 300});
            }
        });
    </script>
</body>
</html> 