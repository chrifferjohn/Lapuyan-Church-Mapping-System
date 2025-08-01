<?php
require_once 'config/database.php';

// Fetch all churches with their details
$stmt = $pdo->query("SELECT c.*, 
                     c.image as church_image,
                     c.contact as phone,
                     c.email,
                     c.website,
                     c.description
                     FROM churches c");
$churches = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Church Map - Lapuyan, Zamboanga del Sur</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
<body class="bg-gray-100">
    <!-- Navbar -->
    <nav class="bg-white shadow-md fixed w-full z-10">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="index.php" class="text-xl font-bold text-blue-600 flex items-center gap-2">
                        <i class="fas fa-church"></i>
                        Church Mapping
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-gray-600 hover:text-blue-600">Home</a>
                    <a href="find-church.php" class="text-gray-600 hover:text-blue-600">Find Church</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="pt-16">
        <div class="map-container relative">
            <!-- Church List -->
            <div class="church-list">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Churches</h3>
                <div id="churchList"></div>
            </div>

            <!-- Map -->
            <div id="map"></div>
        </div>
    </main>

    <!-- Load Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        // Church data from PHP
        const churches = <?php echo json_encode($churches); ?>;
        let markers = [];

        // Initialize map
        var map = L.map('map', {
            center: [7.6347, 123.1686], // Lapuyan coordinates
            zoom: 13,
            zoomControl: false
        });

        // Add tile layer
        L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors, © CartoDB'
        }).addTo(map);

        // Add zoom control
        L.control.zoom({
            position: 'bottomright'
        }).addTo(map);

        // Create custom church icons
        var churchIcons = {
            'Catholic': L.icon({
                iconUrl: 'assets/images/church-icon.svg',
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            }),
            'default': L.icon({
                iconUrl: 'assets/images/church-icon.svg',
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

        // Add church markers
        churches.forEach(function(church) {
            const icon = churchIcons[church.type] || churchIcons['default'];
            const marker = L.marker([church.latitude, church.longitude], {icon: icon})
                .addTo(map)
                .bindPopup(`
                    <div class="church-popup">
                        <h3>${church.name}</h3>
                        <p><i class="fas fa-church text-blue-500 mr-1"></i> ${church.type}</p>
                        <p><i class="fas fa-map-marker-alt text-red-500 mr-1"></i> ${church.address}</p>
                        ${church.phone ? `<p><i class="fas fa-phone text-green-500 mr-1"></i> ${church.phone}</p>` : ''}
                        ${church.email ? `<p><i class="fas fa-envelope text-purple-500 mr-1"></i> ${church.email}</p>` : ''}
                        ${church.website ? `<p><i class="fas fa-globe text-yellow-500 mr-1"></i> <a href="${church.website}" target="_blank">${church.website}</a></p>` : ''}
                        <div class="mt-3 pt-3 border-t border-gray-200">
                            <a href="church-details.php?id=${church.id}" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                <i class="fas fa-info-circle mr-1"></i> View Full Details
                            </a>
                        </div>
                    </div>
                `);
            markers.push(marker);
        });

        // Initialize church list
        updateChurchList();
    </script>
</body>
</html> 