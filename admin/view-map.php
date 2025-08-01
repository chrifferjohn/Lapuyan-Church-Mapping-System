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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Church Map View - Church Mapping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        .map-container {
            height: calc(100vh - 64px);
            width: 100%;
        }
        #map {
            height: 100%;
            width: 100%;
        }
        .church-popup {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 5px;
        }
        .custom-popup .leaflet-popup-content-wrapper {
            border-radius: 12px;
            padding: 0;
            overflow: hidden;
        }
        .custom-popup .leaflet-popup-content {
            margin: 0;
            padding: 15px;
        }
        .custom-popup .leaflet-popup-tip {
            background: white;
        }
        .church-popup h3 {
            color: #1e293b;
            margin-bottom: 8px;
            font-size: 16px;
            font-weight: 600;
        }
        .church-popup p {
            color: #64748b;
            margin: 4px 0;
            font-size: 13px;
        }
        .map-type-controls {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 1000;
            background: white;
            padding: 10px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .map-type-button {
            padding: 8px 16px;
            margin: 0 4px;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            background: white;
            color: #4a5568;
            cursor: pointer;
            transition: all 0.2s;
        }
        .map-type-button:hover {
            background: #f1f5f9;
        }
        .map-type-button.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        .church-list {
            position: absolute;
            top: 20px;
            left: 20px;
            z-index: 1000;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            width: 300px;
            max-height: calc(100vh - 100px);
            overflow-y: auto;
        }
        .church-item {
            padding: 10px;
            border-bottom: 1px solid #e2e8f0;
            cursor: pointer;
            transition: all 0.2s;
        }
        .church-item:hover {
            background: #f1f5f9;
        }
        .church-item h4 {
            color: #1e293b;
            margin: 0 0 5px 0;
            font-size: 14px;
            font-weight: 600;
        }
        .church-item p {
            color: #64748b;
            margin: 0;
            font-size: 12px;
        }
    </style>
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
                <a href="dashboard.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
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
                <a href="view-map.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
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
            <!-- Map View -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Church Locations</h2>
                <div class="map-container relative">
                    <!-- Church List -->
                    <div class="church-list">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Churches</h3>
                        <div id="churchList"></div>
                    </div>

                    <!-- Map Type Controls -->
                    <div class="map-type-controls">
                        <button class="map-type-button active" data-type="street">Street View</button>
                        <button class="map-type-button" data-type="satellite">Satellite View</button>
                    </div>

                    <!-- Map -->
                    <div id="map"></div>
                </div>
            </div>
        </div>
    </main>

    <!-- Load Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        }

        // Function to refresh church data
        function refreshChurchData() {
            fetch('get_churches.php')
                .then(response => response.json())
                .then(data => {
                    // Clear existing markers
                    markers.forEach(marker => map.removeLayer(marker));
                    markers = [];
                    
                    // Update churches array
                    churches = data;
                    
                    // Re-add markers
                    addChurchMarkers();
                    
                    // Update church list
                    updateChurchList();
                })
                .catch(error => console.error('Error refreshing data:', error));
        }

        // Function to add church markers
        function addChurchMarkers() {
            churches.forEach(function(church) {
                const icon = churchIcons[church.type] || churchIcons['default'];
                const marker = L.marker([church.latitude, church.longitude], {icon: icon})
                    .addTo(map)
                    .bindPopup(`
                        <div class="church-popup">
                            <div class="text-center mb-3">
                                <i class="fas fa-church text-3xl text-blue-600"></i>
                                <h3 class="text-lg font-bold text-gray-800 mt-2">${church.name}</h3>
                                <span class="inline-block px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm mt-1">${church.type}</span>
                            </div>

                            <div class="space-y-2">
                                <p class="flex items-center text-gray-700">
                                    <i class="fas fa-map-marker-alt text-red-500 w-5"></i>
                                    <span class="ml-2">${church.address}</span>
                                </p>
                                <p class="flex items-center text-gray-700">
                                    <i class="fas fa-phone text-green-500 w-5"></i>
                                    <span class="ml-2">${church.contact}</span>
                                </p>
                                <p class="flex items-center text-gray-700">
                                    <i class="fas fa-envelope text-purple-500 w-5"></i>
                                    <span class="ml-2">${church.email}</span>
                                </p>
                            </div>
                        </div>
                    `, {
                        maxWidth: 300,
                        className: 'custom-popup'
                    });
                markers.push(marker);
            });
        }

        // Church data from PHP
        let churches = <?php echo json_encode($churches); ?>;
        let markers = [];
        let currentMapType = 'street';

        // Initialize map
        var map = L.map('map', {
            center: [7.6347, 123.1686], // Lapuyan coordinates
            zoom: 13,
            zoomControl: false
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

        // Add zoom control
        L.control.zoom({
            position: 'bottomright'
        }).addTo(map);

        // Create custom church icons
        var churchIcons = {
            'Catholic': L.icon({
                iconUrl: '../assets/images/church-icon.svg',
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            }),
            'default': L.icon({
                iconUrl: '../assets/images/church-icon.svg',
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            })
        };

        // Function to update church list
        function updateChurchList() {
            const churchList = document.getElementById('churchList');
            churchList.innerHTML = '';
            
            churches.forEach(church => {
                const div = document.createElement('div');
                div.className = 'church-item';
                div.innerHTML = `
                    <h4>${church.name}</h4>
                    <p><i class="fas fa-church text-blue-500 mr-1"></i> ${church.type}</p>
                    <p><i class="fas fa-map-marker-alt text-red-500 mr-1"></i> ${church.address}</p>
                    <p><i class="fas fa-users text-indigo-500 mr-1"></i> Members: ${church.total_members}</p>
                    <p><i class="fas fa-phone text-green-500 mr-1"></i> ${church.contact}</p>
                `;
                div.addEventListener('click', () => {
                    map.setView([church.latitude, church.longitude], 16);
                    markers.forEach(marker => {
                        if (marker.getLatLng().lat === parseFloat(church.latitude) && 
                            marker.getLatLng().lng === parseFloat(church.longitude)) {
                            marker.openPopup();
                        }
                    });
                });
                churchList.appendChild(div);
            });
        }

        // Initial setup
        addChurchMarkers();
        updateChurchList();

        // Set up auto-refresh every 30 seconds
        setInterval(refreshChurchData, 30000);

        // Map type controls
        document.querySelectorAll('.map-type-button').forEach(button => {
            button.addEventListener('click', () => {
                document.querySelectorAll('.map-type-button').forEach(btn => btn.classList.remove('active'));
                button.classList.add('active');
                
                const mapType = button.dataset.type;
                if (mapType === 'satellite') {
                    map.removeLayer(streetLayer);
                    map.addLayer(satelliteLayer);
                } else {
                    map.removeLayer(satelliteLayer);
                    map.addLayer(streetLayer);
                }
                currentMapType = mapType;
            });
        });
    </script>
</body>
</html> 