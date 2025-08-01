<?php
session_start();
if (
    !isset($_SESSION['admin_id']) &&
    !isset($_SESSION['member_id']) &&
    !isset($_SESSION['visitor_id'])
) {
    header('Location: ../index.php?login_required=1');
    exit();
}
require_once '../config/database.php';

$error_message = '';
$churches = [];
$allEvents = [];
$allAnnouncements = [];

try {
// Fetch all churches with their statistics (only active churches)
$stmt = $pdo->prepare("SELECT c.*, 
    COALESCE(c.total_members, 0) as total_members,
    COALESCE(c.male_members, 0) as male_members,
    COALESCE(c.female_members, 0) as female_members,
    COALESCE(c.youth_members, 0) as youth_members
    FROM churches c
    WHERE c.status = 'active'
    ORDER BY c.name ASC");
$stmt->execute();
$churches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all events from all churches
    $stmtEvents = $pdo->query('SELECT e.*, c.name as church_name FROM church_events e JOIN churches c ON e.church_id = c.id WHERE c.status = "active" ORDER BY e.event_date DESC LIMIT 20');
    $allEvents = $stmtEvents->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all announcements from all churches
    $stmtAnnouncements = $pdo->query('SELECT a.*, c.name as church_name FROM announcements a JOIN churches c ON a.church_id = c.id WHERE c.status = "active" ORDER BY a.created_at DESC LIMIT 20');
    $allAnnouncements = $stmtAnnouncements->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all public activities from all churches
    $stmtActivities = $pdo->query('SELECT ca.*, c.name as church_name FROM church_activities ca JOIN churches c ON ca.church_id = c.id WHERE JSON_EXTRACT(ca.additional_data, "$.is_public") = 1 AND c.status = "active" ORDER BY ca.activity_time DESC LIMIT 20');
    $allActivities = $stmtActivities->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all officers from all churches
    $stmtOfficers = $pdo->query('SELECT co.*, c.name as church_name FROM church_officers co JOIN churches c ON co.church_id = c.id WHERE co.is_active = 1 AND c.status = "active" ORDER BY co.position, co.name');
    $allOfficers = $stmtOfficers->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = 'Database connection error. Please try again later.';
    error_log("Database Error in visitor-map.php: " . $e->getMessage());
} catch (Exception $e) {
    $error_message = 'An unexpected error occurred. Please refresh the page.';
    error_log("General Error in visitor-map.php: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Church Explorer Map - Lapuyan, Zamboanga del Sur</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        html, body { height: 100%; margin: 0; padding: 0; }
        body { min-height: 100vh; width: 100vw; overflow: hidden; }
        
        .animate-fade-in { animation: fadeIn 0.6s ease-out; }
        .animate-slide-up { animation: slideUp 0.5s ease-out; }
        .animate-float { animation: float 6s ease-in-out infinite; }
        .glass-card { 
            background: rgba(255, 255, 255, 0.95); 
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(255, 255, 255, 0.3); 
        }
        .hover-lift { 
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); 
        }
        .hover-lift:hover { 
            transform: translateY(-8px) scale(1.02); 
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15); 
        }
        .btn-gradient { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            transition: all 0.3s ease;
        }
        .btn-gradient:hover { 
            background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%); 
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        .gradient-text { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
            background-clip: text; 
        }
        @keyframes fadeIn { 
            from { opacity: 0; transform: translateY(30px); } 
            to { opacity: 1; transform: translateY(0); } 
        }
        @keyframes slideUp { 
            from { opacity: 0; transform: translateY(40px); } 
            to { opacity: 1; transform: translateY(0); } 
        }
        @keyframes float { 
            0%, 100% { transform: translateY(0px); } 
            50% { transform: translateY(-20px); } 
        }

        .map-container {
            position: fixed;
            top: 80px;
            left: 0;
            width: 75vw;
            height: calc(100vh - 80px);
            z-index: 1;
            overflow: hidden;
        }
        
        #map {
            width: 100%;
            height: 100%;
            border-radius: 0;
            background: #f8fafc;
            overflow: hidden;
        }
        
        /* Improve map tile loading */
        .leaflet-tile {
            filter: contrast(1.1) brightness(1.05);
        }
        
        /* Ensure map tiles are properly displayed */
        .leaflet-container {
            background: #f8fafc;
        }
        
        .leaflet-pane {
            z-index: 400;
        }
        
        .leaflet-tile-pane {
            z-index: 200;
        }
        
        /* Better map container styling */
        .map-container {
            position: fixed;
            top: 80px;
            left: 0;
            width: 75vw;
            height: calc(100vh - 80px);
            z-index: 1;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            overflow: hidden;
        }
        
        .activities-panel {
            position: fixed;
            top: 80px;
            right: 0;
            width: 25vw;
            height: calc(100vh - 80px);
            background: rgba(248, 250, 252, 0.9);
            backdrop-filter: blur(10px);
            border-left: 1px solid rgba(255, 255, 255, 0.3);
            overflow-y: auto;
            z-index: 2;
            padding: 12px;
            max-height: calc(100vh - 80px);
        }
        
        .church-list {
            position: absolute;
            top: 16px;
            left: 16px;
            z-index: 1002;
            width: 280px;
            height: calc(100vh - 120px);
            max-height: calc(100vh - 120px);
            overflow-y: auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            padding: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        .searchbar-container {
            position: absolute;
            top: 16px;
            left: 308px;
            z-index: 1003;
            width: 260px;
        }
        
        .map-type-controls {
            position: absolute;
            top: 16px;
            right: 16px;
            z-index: 1004;
        }
        
        .church-item {
            padding: 8px;
            border-bottom: 1px solid rgba(226, 232, 240, 0.5);
            cursor: pointer;
            transition: all 0.3s;
            border-radius: 6px;
            margin-bottom: 6px;
            font-size: 0.9rem;
        }
        .church-item:hover {
            background: rgba(59, 130, 246, 0.1);
            transform: translateX(4px);
        }
        
        .custom-popup .leaflet-popup-content-wrapper {
            border-radius: 16px;
            padding: 0;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        .custom-popup .leaflet-popup-content {
            margin: 0;
            padding: 20px;
        }
        .custom-popup .leaflet-popup-tip {
            background: white;
        }

        /* Hamburger menu for mobile */
        .hamburger-menu {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1005;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .hamburger-menu:hover {
            transform: scale(1.1);
        }
        
        .hamburger-menu i {
            color: white;
            font-size: 1.2rem;
        }
        
        /* Chat styles */
        .chat-container {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 350px;
            height: 500px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            display: none;
            flex-direction: column;
        }
        
        .chat-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 16px;
            border-radius: 16px 16px 0 0;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 16px;
            background: #f8fafc;
        }
        
        .chat-input {
            padding: 16px;
            border-top: 1px solid #e2e8f0;
            background: white;
            border-radius: 0 0 16px 16px;
        }
        
        .message-bubble {
            max-width: 80%;
            margin-bottom: 12px;
            padding: 8px 12px;
            border-radius: 12px;
            word-wrap: break-word;
        }
        
        .message-sent {
            background: #3B82F6;
            color: white;
            margin-left: auto;
        }
        
        .message-received {
            background: #E5E7EB;
            color: #374151;
        }
        
        @media (max-width: 1024px) {
            .map-container { 
                width: 100vw; 
                height: 100vh;
                top: 80px;
                left: 0;
            }
            .activities-panel { 
                position: fixed;
                bottom: 0;
                right: 0;
                width: 100vw;
                height: 40vh;
                top: auto;
                border-radius: 16px 16px 0 0;
                padding: 8px;
                transform: translateY(100%);
                transition: transform 0.3s ease;
            }
            .activities-panel.show {
                transform: translateY(0);
            }
            .hamburger-menu {
                display: flex;
            }
            .church-list {
                width: 90vw;
                max-width: 320px;
                left: 8px;
                top: 8px;
                height: calc(100vh - 120px);
                max-height: calc(100vh - 120px);
            }
            .searchbar-container {
                width: calc(100vw - 340px);
                left: 336px;
                top: 8px;
            }
            .map-type-controls {
                right: 8px;
                top: 8px;
            }
            .chat-container {
                width: 90vw;
                height: 50vh;
                bottom: 8px;
                right: 5vw;
            }
        }
        
        @media (max-width: 768px) {
            .map-container {
                height: 100vh;
                top: 80px;
                left: 0;
            }
            .activities-panel {
                height: 50vh;
                padding: 6px;
                transform: translateY(100%);
                transition: transform 0.3s ease;
            }
            .activities-panel.show {
                transform: translateY(0);
            }
            .hamburger-menu {
                display: flex;
            }
            .church-list {
                width: 85vw;
                max-width: 280px;
                left: 4px;
                top: 4px;
                height: calc(100vh - 120px);
                max-height: calc(100vh - 120px);
                padding: 8px;
            }
            .searchbar-container {
                width: calc(100vw - 300px);
                left: 292px;
                top: 4px;
            }
            .map-type-controls {
                right: 4px;
                top: 4px;
            }
            .chat-container {
                width: 95vw;
                height: 45vh;
                bottom: 4px;
                right: 2.5vw;
            }
        }
        
        @media (max-width: 480px) {
            .map-container {
                height: 100vh;
                top: 80px;
                left: 0;
            }
            .activities-panel {
                height: 55vh;
                padding: 4px;
                transform: translateY(100%);
                transition: transform 0.3s ease;
            }
            .activities-panel.show {
                transform: translateY(0);
            }
            .hamburger-menu {
                display: flex;
            }
            .church-list {
                width: 90vw;
                max-width: 260px;
                left: 2px;
                top: 2px;
                height: calc(100vh - 120px);
                max-height: calc(100vh - 120px);
                padding: 6px;
            }
            .searchbar-container {
                width: calc(100vw - 270px);
                left: 270px;
                top: 2px;
            }
            .map-type-controls {
                right: 2px;
                top: 2px;
            }
            .chat-container {
                width: 98vw;
                height: 40vh;
                bottom: 2px;
                right: 1vw;
            }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-indigo-50 via-blue-50 to-cyan-50">
    <!-- Floating Background Elements -->
    <div class="fixed top-10 left-10 w-72 h-72 bg-blue-200 rounded-full mix-blend-multiply filter blur-xl opacity-20 animate-float"></div>
    <div class="fixed top-32 right-10 w-72 h-72 bg-purple-200 rounded-full mix-blend-multiply filter blur-xl opacity-20 animate-float" style="animation-delay: 2s;"></div>
    <div class="fixed bottom-32 left-32 w-72 h-72 bg-pink-200 rounded-full mix-blend-multiply filter blur-xl opacity-20 animate-float" style="animation-delay: 4s;"></div>

    <!-- Navbar -->
    <nav class="bg-white/80 backdrop-blur-md shadow-lg fixed w-full z-20 border-b border-white/20">
        <div class="max-w-7xl mx-auto flex items-center justify-between px-6 py-4">
            <a href="../index.php" class="flex items-center gap-3 gradient-text font-bold text-xl">
                <img src="../assets/images/LOGO.jpg" alt="Lapuyan Logo" class="h-12 w-12 rounded-full border-2 border-blue-200 shadow-lg bg-white object-cover" />
                <span>Church Explorer Map</span>
            </a>
            <div class="flex gap-6">
                <a href="../index.php" class="text-gray-700 hover:text-blue-600 font-medium transition-all duration-300 hover:scale-105">Home</a>
                <a href="chat_guide.php" class="text-gray-700 hover:text-blue-600 font-medium transition-all duration-300 hover:scale-105">
                    <i class="fas fa-question-circle mr-1"></i>Chat Help
                </a>
                <a href="logout.php" class="btn-gradient text-white px-4 py-2 rounded-lg font-medium transition-all duration-300 hover:scale-105">
                    <i class="fas fa-sign-out-alt mr-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="pt-20 min-h-screen relative">
        <!-- Map Container -->
        <div class="map-container relative">
            <!-- Church List -->
            <div class="church-list glass-card rounded-lg shadow-xl p-4 animate-slide-up">
                <h3 class="text-base font-bold gradient-text mb-3 flex items-center gap-2">
                    <i class="fas fa-church text-sm"></i> Active Churches Directory
                </h3>
                <div id="churchList"></div>
            </div>
            
            <!-- Searchbar -->
            <div class="searchbar-container animate-slide-up" style="animation-delay: 0.2s;">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-search text-blue-500"></i>
                    </div>
                    <input type="text" id="searchbar" class="w-full pl-10 pr-4 py-3 glass-card rounded-xl focus:outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400 text-gray-700 font-medium" placeholder="Search churches...">
                </div>
            </div>
            
            <!-- Map Type Controls -->
            <div class="map-type-controls animate-slide-up" style="animation-delay: 0.4s;">
                <div class="glass-card rounded-xl p-2 flex gap-2">
                    <button class="map-type-button px-4 py-2 rounded-lg font-medium transition-all duration-300 bg-blue-600 text-white" data-type="street">
                        <i class="fas fa-road mr-2"></i>Street
                    </button>
                    <button class="map-type-button px-4 py-2 rounded-lg font-medium transition-all duration-300 bg-white text-gray-700 hover:bg-blue-50" data-type="satellite">
                        <i class="fas fa-satellite mr-2"></i>Satellite
                    </button>
                </div>
            </div>
            
            <!-- Map -->
            <div id="map" class="shadow-xl"></div>
        </div>

        <!-- Activities Panel -->
        <div class="activities-panel animate-fade-in">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold gradient-text mb-1 flex items-center gap-2">
                        <i class="fas fa-calendar-alt"></i> Activities
                    </h2>
                    <p class="text-xs text-gray-600">Latest from all churches</p>
                </div>
                <button onclick="toggleActivitiesPanel()" class="md:hidden text-gray-500 hover:text-gray-700 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <!-- Tab Controls -->
            <div class="flex gap-1 mb-3">
                <button id="eventsTab" class="tab-btn px-3 py-1.5 rounded-lg font-semibold btn-gradient text-white shadow-lg transition-all duration-300 text-xs" onclick="showActivityTab('events')">
                    <i class="fas fa-calendar-day mr-1"></i>Events
                </button>
                <button id="announcementsTab" class="tab-btn px-3 py-1.5 rounded-lg font-semibold bg-white text-gray-700 border border-gray-200 transition-all duration-300 text-xs" onclick="showActivityTab('announcements')">
                    <i class="fas fa-bullhorn mr-1"></i>Announcements
                </button>
                <button id="activitiesTab" class="tab-btn px-3 py-1.5 rounded-lg font-semibold bg-white text-gray-700 border border-gray-200 transition-all duration-300 text-xs" onclick="showActivityTab('activities')">
                    <i class="fas fa-chart-bar mr-1"></i>Activities
                </button>
                <button id="officersTab" class="tab-btn px-3 py-1.5 rounded-lg font-semibold bg-white text-gray-700 border border-gray-200 transition-all duration-300 text-xs" onclick="showActivityTab('officers')">
                    <i class="fas fa-users-cog mr-1"></i>Officers
                </button>
            </div>

            <!-- Events Content -->
            <div id="eventsContent" class="space-y-4">
                <?php if (empty($allEvents)): ?>
                    <div class="text-center py-8 glass-card rounded-lg">
                        <i class="fas fa-calendar-times text-4xl text-gray-300 mb-2"></i>
                        <p class="text-sm text-gray-500">No upcoming events</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($allEvents as $event): ?>
                        <div class="glass-card rounded-lg shadow-md p-3 border-l-3 border-blue-500 hover-lift animate-fade-in">
                            <div class="flex items-start justify-between mb-2">
                                <h4 class="font-bold text-blue-700 text-sm flex items-center gap-1">
                                    <i class="fas fa-calendar-day text-blue-500 text-xs"></i>
                                    <?php echo htmlspecialchars($event['title']); ?>
                                </h4>
                                <span class="px-2 py-0.5 bg-blue-100 text-blue-800 rounded-full text-xs font-medium">
                                    <?php echo htmlspecialchars($event['church_name']); ?>
                                </span>
                            </div>
                            <div class="flex items-center gap-4 text-xs text-gray-500 mb-2">
                                <span class="flex items-center gap-1">
                                    <i class="fas fa-clock text-blue-400 text-xs"></i>
                                    <?php echo date('M d, Y', strtotime($event['event_date'])); ?>
                                </span>
                                <span class="flex items-center gap-1">
                                    <i class="fas fa-hourglass-half text-blue-400 text-xs"></i>
                                    <?php echo date('g:i A', strtotime($event['event_time'])); ?>
                                </span>
                            </div>
                            <p class="text-gray-600 text-xs leading-relaxed"><?php echo htmlspecialchars($event['description']); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Announcements Content -->
            <div id="announcementsContent" class="space-y-4" style="display: none;">
                <?php if (empty($allAnnouncements)): ?>
                    <div class="text-center py-8 glass-card rounded-lg">
                        <i class="fas fa-bullhorn text-4xl text-gray-300 mb-2"></i>
                        <p class="text-sm text-gray-500">No announcements available</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($allAnnouncements as $announcement): ?>
                        <div class="glass-card rounded-lg shadow-md p-3 border-l-3 border-yellow-500 hover-lift animate-fade-in">
                            <div class="flex items-start justify-between mb-2">
                                <h4 class="font-bold text-yellow-700 text-sm flex items-center gap-1">
                                    <i class="fas fa-bullhorn text-yellow-500 text-xs"></i>
                                    <?php echo htmlspecialchars($announcement['title']); ?>
                                </h4>
                                <span class="px-2 py-0.5 bg-yellow-100 text-yellow-800 rounded-full text-xs font-medium">
                                    <?php echo htmlspecialchars($announcement['church_name']); ?>
                                </span>
                            </div>
                            <div class="text-xs text-gray-500 mb-2 flex items-center gap-1">
                                <i class="fas fa-clock text-yellow-400 text-xs"></i>
                                <?php echo date('M d, Y', strtotime($announcement['created_at'])); ?>
                            </div>
                            <p class="text-gray-600 text-xs leading-relaxed"><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Activities Content -->
            <div id="activitiesContent" class="space-y-4" style="display: none;">
                <?php if (empty($allActivities)): ?>
                    <div class="text-center py-8 glass-card rounded-lg">
                        <i class="fas fa-chart-bar text-4xl text-gray-300 mb-2"></i>
                        <p class="text-sm text-gray-500">No activities available</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($allActivities as $activity): ?>
                        <?php 
                        $additionalData = json_decode($activity['additional_data'] ?? '{}', true);
                        $imagePath = $additionalData['image_path'] ?? null;
                        ?>
                        <div class="glass-card rounded-lg shadow-md p-3 border-l-3 border-indigo-500 hover-lift animate-fade-in">
                            <div class="flex items-start justify-between mb-2">
                                <h4 class="font-bold text-indigo-700 text-sm flex items-center gap-1">
                                    <i class="fas fa-chart-bar text-indigo-500 text-xs"></i>
                                    <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $activity['activity_type']))); ?>
                                </h4>
                                <span class="px-2 py-0.5 bg-indigo-100 text-indigo-800 rounded-full text-xs font-medium">
                                    <?php echo htmlspecialchars($activity['church_name']); ?>
                                </span>
                            </div>
                            <div class="text-xs text-gray-500 mb-2 flex items-center gap-1">
                                <i class="fas fa-clock text-indigo-400 text-xs"></i>
                                <?php echo date('M d, Y g:i A', strtotime($activity['activity_time'])); ?>
                            </div>
                            <?php if ($imagePath && file_exists('../' . $imagePath)): ?>
                                <div class="mb-2">
                                    <img src="../<?php echo htmlspecialchars($imagePath); ?>" 
                                         alt="Activity Image" 
                                         class="w-full h-20 object-cover rounded-lg">
                                </div>
                            <?php endif; ?>
                            <p class="text-gray-600 text-xs leading-relaxed"><?php echo htmlspecialchars($activity['description']); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Officers Content -->
            <div id="officersContent" class="space-y-4" style="display: none;">
                <?php if (empty($allOfficers)): ?>
                    <div class="text-center py-8 glass-card rounded-lg">
                        <i class="fas fa-users-cog text-4xl text-gray-300 mb-2"></i>
                        <p class="text-sm text-gray-500">No officers available</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($allOfficers as $officer): ?>
                        <div class="glass-card rounded-lg shadow-md p-3 border-l-3 border-purple-500 hover-lift animate-fade-in">
                            <div class="flex items-start justify-between mb-2">
                                <h4 class="font-bold text-purple-700 text-sm flex items-center gap-1">
                                    <i class="fas fa-users-cog text-purple-500 text-xs"></i>
                                    <?php echo htmlspecialchars($officer['name']); ?>
                                </h4>
                                <span class="px-2 py-0.5 bg-purple-100 text-purple-800 rounded-full text-xs font-medium">
                                    <?php echo htmlspecialchars($officer['church_name']); ?>
                                </span>
                            </div>
                            <div class="text-xs text-purple-600 mb-2 font-semibold">
                                <i class="fas fa-crown text-purple-400 mr-1 text-xs"></i>
                                <?php echo htmlspecialchars($officer['position']); ?>
                            </div>
                            <?php if ($officer['contact_number']): ?>
                                <div class="text-xs text-gray-600 mb-1 flex items-center gap-1">
                                    <i class="fas fa-phone text-green-500 text-xs"></i>
                                    <?php echo htmlspecialchars($officer['contact_number']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($officer['email']): ?>
                                <div class="text-xs text-gray-600 mb-2 flex items-center gap-1">
                                    <i class="fas fa-envelope text-blue-500 text-xs"></i>
                                    <?php echo htmlspecialchars($officer['email']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($officer['description']): ?>
                                <p class="text-gray-600 text-xs leading-relaxed"><?php echo htmlspecialchars($officer['description']); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Hamburger Menu for Mobile -->
        <div id="hamburgerMenu" class="hamburger-menu" onclick="toggleActivitiesPanel()">
            <i class="fas fa-bars"></i>
        </div>

        <!-- Chat Container -->
        <div id="chatContainer" class="chat-container">
            <div class="chat-header">
                <div>
                    <h3 id="chatChurchName" class="font-bold">Chat with Church</h3>
                    <p id="chatChurchAdmin" class="text-sm opacity-90">Admin</p>
                    <div id="newMessageIndicator" class="hidden">
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                            <i class="fas fa-bell mr-1"></i>New Message
                        </span>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <button onclick="loadChatMessages()" class="text-white hover:text-gray-200" title="Refresh messages">
                        <i class="fas fa-sync-alt text-lg"></i>
                    </button>
                    <button onclick="closeChat()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div id="chatMessages" class="chat-messages">
                <!-- Messages will be loaded here -->
            </div>
            <div class="chat-input">
                <div class="flex space-x-2">
                    <input type="text" id="chatMessageInput" placeholder="Type your message..." 
                           class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                    <button onclick="sendChatMessage()" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- Load Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        // Check for PHP errors on page load
        <?php if (!empty($error_message)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Database Error!',
                text: '<?php echo addslashes($error_message); ?>',
                confirmButtonText: 'Refresh Page',
                confirmButtonColor: '#667eea',
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.reload();
                }
            });
        });
        <?php endif; ?>

        let churches = <?php echo json_encode($churches); ?>;
        let markers = [];
        let currentMapType = 'street';
        let currentLayer = null; // Track current active layer
        let filteredChurches = churches;
        let currentChatChurch = null;
        let lastMessageCount = 0; // Track message count for notifications

        // Error handling functions
        function showError(title, message) {
            Swal.fire({
                icon: 'error',
                title: title,
                text: message,
                confirmButtonColor: '#667eea',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 5000,
                timerProgressBar: true
            });
        }

        function showSuccess(title, message) {
            Swal.fire({
                icon: 'success',
                title: title,
                text: message,
                confirmButtonColor: '#667eea',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        }

                // Initialize map with error handling
        try {
        var map = L.map('map', {
                    center: [7.6347, 123.1686],
                    zoom: 13,
                    zoomControl: false,
                    maxBounds: [[7.0, 122.5], [8.0, 124.0]],
                    maxBoundsViscosity: 1.0
                });

        // Define map layers with multiple street options
        const streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        });
        
        // Alternative street layer (CartoDB)
        const streetLayerAlt = L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors, © CartoDB'
        });
        
        // Google street layer as fallback
        const streetLayerGoogle = L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
            maxZoom: 19,
            attribution: '© Google'
        });
        
        // Alternative satellite layer URLs in case the primary one fails
        const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '© Esri',
            subdomains: 'abcd'
        });
        
        // Fallback satellite layer
        const satelliteLayerFallback = L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', {
            maxZoom: 19,
            attribution: '© Google'
        });
        
        // Try to add the best street layer initially
        try {
            streetLayer.addTo(map);
            currentLayer = streetLayer; // Set initial layer
        } catch (initialLayerError) {
            console.error('Initial street layer error:', initialLayerError);
            try {
                streetLayerAlt.addTo(map);
                currentLayer = streetLayerAlt;
            } catch (altInitialError) {
                console.error('Alternative initial street layer error:', altInitialError);
                streetLayerGoogle.addTo(map);
                currentLayer = streetLayerGoogle;
            }
        }
        L.control.zoom({ position: 'bottomright' }).addTo(map);

            // Handle map loading errors
            streetLayer.on('tileerror', function(e) {
                showError('Map Loading Issue', 'Some map tiles failed to load. Please check your internet connection.');
            });

            satelliteLayer.on('tileerror', function(e) {
                showError('Map Loading Issue', 'Some satellite tiles failed to load. Please check your internet connection.');
            });

        } catch (error) {
            console.error('Map initialization error:', error);
            showError('Map Error', 'Failed to initialize the map. Please refresh the page.');
        }

        // Custom church icons
        var churchIcon = L.icon({
                iconUrl: '../assets/images/church.png',
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
        });

        // Add markers with error handling
        function addChurchMarkers() {
            try {
            markers.forEach(marker => map.removeLayer(marker));
            markers = [];
                
                if (!filteredChurches || filteredChurches.length === 0) {
                    return;
                }

            filteredChurches.forEach(function(church) {
                    if (!church.latitude || !church.longitude) {
                        return;
                    }

                    const marker = L.marker([church.latitude, church.longitude], {icon: churchIcon})
                    .addTo(map)
                    .bindPopup(`
                            <div class="church-popup p-4">
                                <div class="text-center mb-4">
                                    <i class="fas fa-church text-4xl text-blue-600 mb-2"></i>
                                    <h3 class="text-xl font-bold text-gray-800">${church.name}</h3>
                                    <span class="inline-block px-4 py-2 bg-green-100 text-green-800 rounded-full text-sm font-medium mt-2">Active</span>
                            </div>
                                <div class="space-y-3">
                                <p class="flex items-center text-gray-700">
                                        <i class="fas fa-map-marker-alt text-red-500 w-6"></i>
                                    <span class="ml-2">${church.address}</span>
                                </p>
                                <p class="flex items-center text-gray-700">
                                        <i class="fas fa-users text-indigo-500 w-6"></i>
                                        <span class="ml-2">Members: ${church.total_members}</span>
                                    </p>
                                    <p class="flex items-center text-gray-700">
                                        <i class="fas fa-phone text-green-500 w-6"></i>
                                    <span class="ml-2">${church.contact}</span>
                                </p>
                                <p class="flex items-center text-gray-700">
                                        <i class="fas fa-envelope text-purple-500 w-6"></i>
                                    <span class="ml-2">${church.email}</span>
                                </p>
                                <div class="mt-4">
                                    <button onclick="openChat(${church.id}, '${church.name}')" 
                                            class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200 flex items-center justify-center gap-2">
                                        <i class="fas fa-comments"></i>
                                        Message Admin
                                    </button>
                                </div>
                            </div>
                        </div>
                    `, {
                            maxWidth: 350,
                        className: 'custom-popup'
                    });
                markers.push(marker);
            });
            } catch (error) {
                console.error('Error adding church markers:', error);
                showError('Marker Error', 'Failed to display church locations on the map.');
            }
        }

        // Update church list with error handling
        function updateChurchList() {
            try {
            const churchList = document.getElementById('churchList');
            churchList.innerHTML = '';
                
                if (!filteredChurches || filteredChurches.length === 0) {
                    churchList.innerHTML = '<p class="text-gray-500 text-center py-4">No churches found</p>';
                    return;
                }

                filteredChurches.forEach((church, index) => {
                const div = document.createElement('div');
                    div.className = 'church-item animate-fade-in';
                    div.style.animationDelay = `${index * 0.1}s`;
                div.innerHTML = `
                        <h4 class="font-bold text-gray-800 mb-2 flex items-center gap-2">
                            <i class="fas fa-church text-blue-500"></i>
                            ${church.name}
                        </h4>
                        <p class="text-sm text-gray-600 mb-1">
                            <i class="fas fa-tag text-purple-500 mr-1"></i> ${church.type}
                        </p>
                        <p class="text-sm text-gray-600 mb-1">
                            <i class="fas fa-map-marker-alt text-red-500 mr-1"></i> ${church.address}
                        </p>
                        <p class="text-sm text-gray-600 mb-2">
                            <i class="fas fa-users text-indigo-500 mr-1"></i> ${church.total_members} members
                        </p>
                        <div class="flex items-center justify-between">
                            <span class="inline-block px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-medium">
                                <i class="fas fa-check-circle mr-1"></i>Active
                            </span>
                            <button onclick="openChat(${church.id}, '${church.name}')" 
                                    class="px-3 py-1 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200 text-xs flex items-center gap-1">
                                <i class="fas fa-comments"></i>
                                Message
                            </button>
                        </div>
                `;
                div.addEventListener('click', (e) => {
                    // Don't trigger if clicking on the message button
                    if (e.target.closest('button')) return;
                    
                        try {
                    map.setView([church.latitude, church.longitude], 16);
                    markers.forEach(marker => {
                        if (marker.getLatLng().lat === parseFloat(church.latitude) && 
                            marker.getLatLng().lng === parseFloat(church.longitude)) {
                            marker.openPopup();
                        }
                    });
                        } catch (clickError) {
                            showError('Navigation Error', 'Failed to navigate to church location.');
                        }
                });
                churchList.appendChild(div);
            });
            } catch (error) {
                console.error('Error updating church list:', error);
                showError('List Error', 'Failed to update the church list.');
            }
        }

        // Search functionality with error handling
        document.getElementById('searchbar').addEventListener('input', function(e) {
            try {
            const searchTerm = e.target.value.toLowerCase();
            filteredChurches = churches.filter(church =>
                church.name.toLowerCase().includes(searchTerm) ||
                church.address.toLowerCase().includes(searchTerm) ||
                (church.type && church.type.toLowerCase().includes(searchTerm))
            );
            addChurchMarkers();
            updateChurchList();
            } catch (error) {
                console.error('Search error:', error);
                showError('Search Error', 'An error occurred while searching. Please try again.');
            }
        });

        // Map type controls with error handling
        document.querySelectorAll('.map-type-button').forEach(button => {
            button.addEventListener('click', () => {
                try {
                    // Update button styles
                    document.querySelectorAll('.map-type-button').forEach(btn => {
                        btn.classList.remove('bg-blue-600', 'text-white');
                        btn.classList.add('bg-white', 'text-gray-700', 'hover:bg-blue-50');
                    });
                    button.classList.remove('bg-white', 'text-gray-700', 'hover:bg-blue-50');
                    button.classList.add('bg-blue-600', 'text-white');
                    
                    const mapType = button.dataset.type;
                    
                    // Safely switch map layers using tracked currentLayer
                    if (mapType === 'satellite' && currentMapType !== 'satellite') {
                        try {
                            // Remove current layer and add satellite layer
                            if (currentLayer) {
                                map.removeLayer(currentLayer);
                            }
                            map.addLayer(satelliteLayer);
                            currentLayer = satelliteLayer;
                            currentMapType = 'satellite';
                            showSuccess('View Changed', 'Switched to satellite view');
                        } catch (layerError) {
                            console.error('Primary satellite layer error:', layerError);
                            // Try fallback satellite layer
                            try {
                                if (currentLayer) {
                                    map.removeLayer(currentLayer);
                                }
                                map.addLayer(satelliteLayerFallback);
                                currentLayer = satelliteLayerFallback;
                                currentMapType = 'satellite';
                                showSuccess('View Changed', 'Switched to satellite view (fallback)');
                            } catch (fallbackError) {
                                console.error('Fallback satellite layer error:', fallbackError);
                                showError('Satellite View Error', 'Failed to load satellite view. Please try again.');
                                // Fallback to street view
                                if (currentLayer) {
                                    map.removeLayer(currentLayer);
                                }
                                map.addLayer(streetLayer);
                                currentLayer = streetLayer;
                                currentMapType = 'street';
                            }
                        }
                    } else if (mapType === 'street' && currentMapType !== 'street') {
                        try {
                            // Remove current layer and add street layer
                            if (currentLayer) {
                                map.removeLayer(currentLayer);
                            }
                            map.addLayer(streetLayer);
                            currentLayer = streetLayer;
                            currentMapType = 'street';
                            showSuccess('View Changed', 'Switched to street view');
                        } catch (layerError) {
                            console.error('Primary street layer error:', layerError);
                            // Try alternative street layer
                            try {
                                if (currentLayer) {
                                    map.removeLayer(currentLayer);
                                }
                                map.addLayer(streetLayerAlt);
                                currentLayer = streetLayerAlt;
                                currentMapType = 'street';
                                showSuccess('View Changed', 'Switched to street view (alternative)');
                            } catch (altLayerError) {
                                console.error('Alternative street layer error:', altLayerError);
                                // Try Google street layer as final fallback
                                try {
                                    if (currentLayer) {
                                        map.removeLayer(currentLayer);
                                    }
                                    map.addLayer(streetLayerGoogle);
                                    currentLayer = streetLayerGoogle;
                                    currentMapType = 'street';
                                    showSuccess('View Changed', 'Switched to street view (Google)');
                                } catch (googleLayerError) {
                                    console.error('Google street layer error:', googleLayerError);
                                    showError('Street View Error', 'Failed to load street view. Please check your internet connection.');
                                }
                            }
                        }
                    }
                } catch (error) {
                    console.error('Map type change error:', error);
                    showError('Map Error', 'Failed to change map view. Please try again.');
                }
            });
        });

        // Toggle activities panel on mobile
        function toggleActivitiesPanel() {
            const activitiesPanel = document.querySelector('.activities-panel');
            const hamburgerMenu = document.getElementById('hamburgerMenu');
            const hamburgerIcon = hamburgerMenu.querySelector('i');
            
            if (activitiesPanel.classList.contains('show')) {
                activitiesPanel.classList.remove('show');
                hamburgerIcon.className = 'fas fa-bars';
                hamburgerMenu.title = 'Show Activities';
            } else {
                activitiesPanel.classList.add('show');
                hamburgerIcon.className = 'fas fa-times';
                hamburgerMenu.title = 'Hide Activities';
            }
        }

        // Activity tab switching with error handling
        function showActivityTab(tab) {
            try {
                document.getElementById('eventsContent').style.display = 'none';
                document.getElementById('announcementsContent').style.display = 'none';
                document.getElementById('activitiesContent').style.display = 'none';
                document.getElementById('officersContent').style.display = 'none';
                
                document.querySelectorAll('.tab-btn').forEach(btn => {
                    btn.className = 'tab-btn px-3 py-1.5 rounded-lg font-semibold bg-white text-gray-700 border border-gray-200 transition-all duration-300 text-xs';
                });
                
                if (tab === 'events') {
                    document.getElementById('eventsContent').style.display = 'block';
                    document.getElementById('eventsTab').className = 'tab-btn px-3 py-1.5 rounded-lg font-semibold btn-gradient text-white shadow-lg transition-all duration-300 text-xs';
                } else if (tab === 'announcements') {
                    document.getElementById('announcementsContent').style.display = 'block';
                    document.getElementById('announcementsTab').className = 'tab-btn px-3 py-1.5 rounded-lg font-semibold btn-gradient text-white shadow-lg transition-all duration-300 text-xs';
                } else if (tab === 'activities') {
                    document.getElementById('activitiesContent').style.display = 'block';
                    document.getElementById('activitiesTab').className = 'tab-btn px-3 py-1.5 rounded-lg font-semibold btn-gradient text-white shadow-lg transition-all duration-300 text-xs';
                } else if (tab === 'officers') {
                    document.getElementById('officersContent').style.display = 'block';
                    document.getElementById('officersTab').className = 'tab-btn px-3 py-1.5 rounded-lg font-semibold btn-gradient text-white shadow-lg transition-all duration-300 text-xs';
                }
            } catch (error) {
                console.error('Tab switching error:', error);
                showError('Tab Error', 'Failed to switch tabs. Please refresh the page.');
            }
        }

        // Chat functionality
        function openChat(churchId, churchName) {
            currentChatChurch = churchId;
            document.getElementById('chatChurchName').textContent = `Chat with ${churchName}`;
            document.getElementById('chatContainer').style.display = 'flex';
            loadChatMessages();
            startChatAutoRefresh();
        }

        function closeChat() {
            document.getElementById('chatContainer').style.display = 'none';
            currentChatChurch = null;
            // Clear any existing intervals
            if (window.chatRefreshInterval) {
                clearInterval(window.chatRefreshInterval);
                window.chatRefreshInterval = null;
            }
        }

        function loadChatMessages() {
            if (!currentChatChurch) return;
            
            fetch(`../api/visitor_chat_api.php?action=get_visitor_messages&church_id=${currentChatChurch}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayChatMessages(data.messages);
                    } else {
                        showError('Chat Error', data.error);
                    }
                })
                .catch(error => {
                    console.error('Error loading chat messages:', error);
                    showError('Chat Error', 'Failed to load messages.');
                });
        }

        // Auto-refresh chat messages every 3 seconds when chat is open
        function startChatAutoRefresh() {
            // Clear any existing intervals
            if (window.chatRefreshInterval) {
                clearInterval(window.chatRefreshInterval);
            }
            
            if (currentChatChurch) {
                window.chatRefreshInterval = setInterval(() => {
                    if (document.getElementById('chatContainer').style.display === 'flex') {
                        loadChatMessages();
                    }
                }, 3000);
            }
        }

        function displayChatMessages(messages) {
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.innerHTML = '';
            
            if (messages.length === 0) {
                chatMessages.innerHTML = `
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-comments text-4xl mb-4"></i>
                        <p>No messages yet. Start a conversation!</p>
                    </div>
                `;
                lastMessageCount = 0;
                return;
            }
            
            // Check for new messages (admin replies)
            if (lastMessageCount > 0 && messages.length > lastMessageCount) {
                const newMessages = messages.slice(lastMessageCount);
                const hasAdminReply = newMessages.some(msg => msg.sender_type === 'admin');
                if (hasAdminReply) {
                    showSuccess('New Message!', 'You have received a reply from the church admin.');
                    // Show new message indicator
                    document.getElementById('newMessageIndicator').classList.remove('hidden');
                    // Hide indicator after 5 seconds
                    setTimeout(() => {
                        document.getElementById('newMessageIndicator').classList.add('hidden');
                    }, 5000);
                }
            }
            lastMessageCount = messages.length;
            
            messages.forEach(message => {
                const messageDiv = document.createElement('div');
                const isSentByMe = message.sender_type === 'visitor';
                
                messageDiv.className = `message-bubble ${isSentByMe ? 'message-sent' : 'message-received'}`;
                messageDiv.innerHTML = `
                    <p class="text-sm">${escapeHtml(message.message)}</p>
                    <p class="text-xs opacity-75 mt-1">${formatTime(message.created_at)}</p>
                `;
                
                chatMessages.appendChild(messageDiv);
            });
            
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function sendChatMessage() {
            const messageInput = document.getElementById('chatMessageInput');
            const message = messageInput.value.trim();
            
            if (message === '' || !currentChatChurch) return;
            
            const formData = new FormData();
            formData.append('action', 'send_visitor_message');
            formData.append('message', message);
            formData.append('church_id', currentChatChurch);
            formData.append('visitor_name', '<?php echo isset($_SESSION["visitor_id"]) ? "Visitor" : "Guest"; ?>');
            formData.append('visitor_email', '');
            
            fetch('../api/visitor_chat_api.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageInput.value = '';
                    loadChatMessages();
                    showSuccess('Message Sent', 'Your message has been sent to the church admin.');
                } else {
                    showError('Send Error', data.error);
                }
            })
            .catch(error => {
                console.error('Error sending message:', error);
                showError('Send Error', 'Failed to send message. Please try again.');
            });
        }

        // Handle Enter key in chat
        document.getElementById('chatMessageInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                sendChatMessage();
            }
        });

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatTime(timestamp) {
            const date = new Date(timestamp);
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        // Global error handler
        window.addEventListener('error', function(e) {
            console.error('Global JavaScript error:', e.error);
            showError('Application Error', 'An unexpected error occurred.');
        });

                // Initial setup with success notification
        try {
                addChurchMarkers();
                updateChurchList();

                // Ensure map is properly displayed
                setTimeout(() => {
                    map.invalidateSize();
                    map.setView([7.6347, 123.1686], 13);
                }, 100);

                // Show success message after everything loads
                setTimeout(() => {
                    showSuccess('Welcome!', 'Church map loaded successfully!');
                }, 1000);
            } catch (error) {
                console.error('Initial setup error:', error);
                showError('Setup Error', 'Failed to initialize the application. Please refresh the page.');
            }
    </script>
</body>
</html> 