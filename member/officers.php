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

// Get church officers
$stmt = $pdo->prepare("SELECT * FROM church_officers WHERE church_id = ? AND is_active = 1 ORDER BY position, name");
$stmt->execute([$member['church_id']]);
$officers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Church Officers - Church Mapping</title>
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
                <a href="activities.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-chart-bar"></i>
                    <span>Activities</span>
                </a>
                <a href="officers.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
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
            <div class="px-4 py-6 sm:px-0">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-900">Church Officers</h1>
                    <p class="text-gray-600 mt-2">Meet the leadership team of <?php echo htmlspecialchars($member['church_name']); ?></p>
                </div>

                <?php if (empty($officers)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
                        <h3 class="text-xl font-medium text-gray-500 mb-2">No Officers Listed</h3>
                        <p class="text-gray-400">Church officers information will be displayed here once added by the admin.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($officers as $officer): ?>
                            <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300">
                                <div class="p-6">
                                    <div class="flex items-center mb-4">
                                        <?php if ($officer['photo']): ?>
                                            <img src="../uploads/officers/<?php echo htmlspecialchars($officer['photo']); ?>" 
                                                 alt="Officer Photo" 
                                                 class="w-20 h-20 rounded-full object-cover mr-4 border-4 border-blue-100">
                                        <?php else: ?>
                                            <div class="w-20 h-20 rounded-full bg-blue-100 flex items-center justify-center mr-4 border-4 border-blue-200">
                                                <i class="fas fa-user text-3xl text-blue-600"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($officer['name']); ?></h3>
                                            <p class="text-blue-600 font-semibold"><?php echo htmlspecialchars($officer['position']); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="space-y-2">
                                        <?php if ($officer['contact_number']): ?>
                                            <div class="flex items-center text-gray-600">
                                                <i class="fas fa-phone w-5 text-blue-500"></i>
                                                <span class="ml-2"><?php echo htmlspecialchars($officer['contact_number']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($officer['email']): ?>
                                            <div class="flex items-center text-gray-600">
                                                <i class="fas fa-envelope w-5 text-green-500"></i>
                                                <span class="ml-2"><?php echo htmlspecialchars($officer['email']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($officer['description']): ?>
                                        <div class="mt-4 pt-4 border-t border-gray-200">
                                            <p class="text-gray-600 text-sm leading-relaxed"><?php echo nl2br(htmlspecialchars($officer['description'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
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