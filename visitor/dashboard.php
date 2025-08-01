<?php
session_start();
if (!isset($_SESSION['visitor_id'])) {
    header('Location: login.php');
    exit();
}
require_once '../config/database.php';

// Fetch all churches
$stmt = $pdo->query('SELECT * FROM churches ORDER BY name ASC');
$churches = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Dashboard - Church Mapping</title>
    <link rel="stylesheet" href="https://cdn.tailwindcss.com">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
    body { font-family: 'Inter', sans-serif; }
    .animate-fade-in { animation: fadeIn 0.6s ease-out; }
    .animate-slide-up { animation: slideUp 0.5s ease-out; }
    .animate-bounce-subtle { animation: bounceSubtle 2s infinite; }
    .glass-card { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.2); }
    .hover-lift { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
    .hover-lift:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1); }
    .tab-transition { transition: all 0.2s ease-in-out; }
    .search-focus { transition: all 0.3s ease; }
    .search-focus:focus { transform: scale(1.02); }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes bounceSubtle { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-5px); } }
    .gradient-text { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    .btn-gradient { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .btn-gradient:hover { background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%); }
    </style>
    <script>
    let allChurches = <?php echo json_encode($churches); ?>;
    let isLoading = false;

    function toggleDetails(id) {
        const el = document.getElementById('details-' + id);
        const btn = document.querySelector(`[onclick*="toggleDetails(${id})"]`);
        
        if (el.style.display === 'none' || el.style.display === '') {
            el.style.display = 'block';
            el.classList.add('animate-slide-up');
            btn.innerHTML = '<i class="fas fa-eye-slash"></i> Hide Activities & Events';
        } else {
            el.style.display = 'none';
            btn.innerHTML = '<i class="fas fa-calendar-alt"></i> View Activities & Events';
        }
    }

    function filterChurches() {
        if (isLoading) return;
        isLoading = true;
        
        const search = document.getElementById('churchSearch').value.toLowerCase();
        const cards = document.querySelectorAll('.church-card');
        let visibleCount = 0;
        
        // Add loading state
        document.getElementById('searchIcon').className = 'fas fa-spinner fa-spin text-blue-500';
        
        setTimeout(() => {
            cards.forEach((card, index) => {
                const name = card.getAttribute('data-name').toLowerCase();
                const address = card.getAttribute('data-address').toLowerCase();
                const type = card.getAttribute('data-type').toLowerCase();
                
                if (name.includes(search) || address.includes(search) || type.includes(search)) {
                    card.style.display = '';
                    card.classList.add('animate-fade-in');
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                    card.classList.remove('animate-fade-in');
                }
            });
            
            // Update search results count
            document.getElementById('searchResults').textContent = 
                search ? `${visibleCount} church${visibleCount !== 1 ? 'es' : ''} found` : '';
            
            // Reset search icon
            document.getElementById('searchIcon').className = 'fas fa-search text-blue-500';
            isLoading = false;
        }, 300);
    }

    function showTab(churchId, tab) {
        document.querySelectorAll(`#details-${churchId} .tab-content`).forEach(el => {
            el.style.display = 'none';
            el.classList.remove('animate-fade-in');
        });
        
        const targetTab = document.getElementById(`tab-${tab}-${churchId}`);
        targetTab.style.display = 'block';
        targetTab.classList.add('animate-fade-in');
        
        document.querySelectorAll(`#details-${churchId} .tab-btn`).forEach(btn => {
            btn.classList.remove('bg-blue-600', 'text-white', 'shadow-lg');
            btn.classList.add('bg-blue-100', 'text-blue-700');
        });
        
        const activeBtn = document.getElementById(`btn-${tab}-${churchId}`);
        activeBtn.classList.remove('bg-blue-100', 'text-blue-700');
        activeBtn.classList.add('bg-blue-600', 'text-white', 'shadow-lg');
    }

    function clearSearch() {
        document.getElementById('churchSearch').value = '';
        filterChurches();
    }
    </script>
</head>
<body class="bg-gradient-to-br from-indigo-50 via-blue-50 to-cyan-50 min-h-screen">
    <!-- Floating Background Elements -->
    <div class="fixed top-10 left-10 w-72 h-72 bg-blue-200 rounded-full mix-blend-multiply filter blur-xl opacity-30 animate-bounce-subtle"></div>
    <div class="fixed top-32 right-10 w-72 h-72 bg-purple-200 rounded-full mix-blend-multiply filter blur-xl opacity-30 animate-bounce-subtle" style="animation-delay: 1s;"></div>
    <div class="fixed bottom-32 left-32 w-72 h-72 bg-pink-200 rounded-full mix-blend-multiply filter blur-xl opacity-30 animate-bounce-subtle" style="animation-delay: 2s;"></div>

    <div class="relative z-10 max-w-7xl mx-auto py-12 px-4">
        <!-- Header Section -->
        <div class="text-center mb-12 animate-fade-in">
            <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-6">
                <div>
                    <h1 class="text-5xl font-extrabold gradient-text mb-2">
                        <i class="fas fa-church mr-3"></i>Church Explorer
                    </h1>
                    <p class="text-xl text-gray-600 font-medium">
                        Welcome back, <span class="text-blue-600 font-bold"><?php echo htmlspecialchars($_SESSION['visitor_name']); ?></span>!
                    </p>
                    <p class="text-gray-500 mt-1">Discover churches and their activities in Lapuyan, Zamboanga del Sur</p>
                </div>
                <div class="flex gap-4">
                    <a href="visitor-map.php" class="btn-gradient text-white px-6 py-3 rounded-xl font-semibold hover-lift flex items-center gap-2 shadow-lg">
                        <i class="fas fa-map-marker-alt"></i> View Map
                    </a>
                    <a href="logout.php" class="bg-gradient-to-r from-red-500 to-pink-500 text-white px-6 py-3 rounded-xl font-semibold hover-lift flex items-center gap-2 shadow-lg">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <!-- Search Section -->
        <div class="glass-card rounded-2xl shadow-xl mb-8 p-8 animate-slide-up">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div>
                    <h2 class="text-3xl font-bold text-gray-800 flex items-center gap-3 mb-2">
                        <i class="fas fa-church text-blue-600"></i>
                        Churches Directory
                    </h2>
                    <p class="text-gray-600">Explore <?php echo count($churches); ?> churches in our community</p>
                    <p id="searchResults" class="text-blue-600 font-medium mt-1"></p>
                </div>
                <div class="relative lg:w-96">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i id="searchIcon" class="fas fa-search text-blue-500"></i>
                    </div>
                    <input 
                        id="churchSearch" 
                        oninput="filterChurches()" 
                        type="text" 
                        placeholder="Search by name, address, or type..." 
                        class="search-focus w-full pl-12 pr-12 py-4 border-2 border-blue-200 rounded-xl focus:outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400 bg-white shadow-lg text-gray-700"
                    />
                    <button onclick="clearSearch()" class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Churches Grid -->
        <?php if (empty($churches)): ?>
            <div class="text-center py-16">
                <i class="fas fa-church text-6xl text-gray-300 mb-4"></i>
                <p class="text-xl text-gray-500">No churches found in our directory</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <?php foreach ($churches as $index => $church): ?>
                <div class="church-card glass-card rounded-2xl shadow-xl p-6 hover-lift animate-fade-in" 
                     data-name="<?php echo htmlspecialchars($church['name']); ?>" 
                     data-address="<?php echo htmlspecialchars($church['address']); ?>"
                     data-type="<?php echo htmlspecialchars($church['type']); ?>"
                     style="animation-delay: <?php echo $index * 0.1; ?>s;">
                    
                    <div class="flex items-start gap-6 mb-6">
                        <div class="flex-shrink-0">
                            <?php if (!empty($church['image'])): ?>
                                <img src="../uploads/churches/<?php echo htmlspecialchars($church['image']); ?>" 
                                     class="w-24 h-24 object-cover rounded-xl border-3 border-blue-200 shadow-lg hover:scale-105 transition-transform duration-300" 
                                     alt="<?php echo htmlspecialchars($church['name']); ?>">
                            <?php else: ?>
                                <div class="w-24 h-24 bg-gradient-to-br from-blue-100 to-blue-200 flex items-center justify-center rounded-xl border-3 border-blue-200 shadow-lg hover:scale-105 transition-transform duration-300">
                                    <i class="fas fa-church text-3xl text-blue-500"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="flex-1 min-w-0">
                            <h3 class="text-2xl font-bold text-gray-800 mb-3 truncate"><?php echo htmlspecialchars($church['name']); ?></h3>
                            
                            <div class="flex flex-wrap gap-2 mb-4">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-tag mr-1"></i><?php echo htmlspecialchars($church['type']); ?>
                                </span>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-map-marker-alt mr-1"></i><?php echo htmlspecialchars($church['address']); ?>
                                </span>
                            </div>
                            
                            <div class="space-y-2 text-sm text-gray-600">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-phone-alt text-blue-500 w-4"></i>
                                    <span><?php echo htmlspecialchars($church['contact']); ?></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-envelope text-blue-500 w-4"></i>
                                    <span class="truncate"><?php echo htmlspecialchars($church['email']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <button onclick="toggleDetails(<?php echo $church['id']; ?>); showTab(<?php echo $church['id']; ?>, 'events');" 
                            class="w-full btn-gradient text-white py-3 px-6 rounded-xl font-semibold hover-lift flex items-center justify-center gap-2 shadow-lg tab-transition">
                        <i class="fas fa-calendar-alt"></i> View Activities & Events
                    </button>
                    
                    <div id="details-<?php echo $church['id']; ?>" style="display:none;" class="mt-6 bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl p-6 border border-blue-200">
                        <div class="flex gap-2 mb-6">
                            <button id="btn-events-<?php echo $church['id']; ?>" 
                                    class="tab-btn px-6 py-3 rounded-xl font-semibold bg-blue-600 text-white shadow-lg tab-transition hover:scale-105" 
                                    onclick="showTab(<?php echo $church['id']; ?>, 'events')">
                                <i class="fas fa-calendar-alt mr-2"></i>Events
                            </button>
                            <button id="btn-announcements-<?php echo $church['id']; ?>" 
                                    class="tab-btn px-6 py-3 rounded-xl font-semibold bg-blue-100 text-blue-700 tab-transition hover:scale-105" 
                                    onclick="showTab(<?php echo $church['id']; ?>, 'announcements')">
                                <i class="fas fa-bullhorn mr-2"></i>Announcements
                            </button>
                        </div>
                        
                        <?php
                        // Fetch events
                        $stmtEv = $pdo->prepare('SELECT * FROM church_events WHERE church_id = ? ORDER BY event_date DESC LIMIT 5');
                        $stmtEv->execute([$church['id']]);
                        $events = $stmtEv->fetchAll();
                        // Fetch announcements
                        $stmtAn = $pdo->prepare('SELECT * FROM announcements WHERE church_id = ? ORDER BY created_at DESC LIMIT 5');
                        $stmtAn->execute([$church['id']]);
                        $announcements = $stmtAn->fetchAll();
                        ?>
                        
                        <div id="tab-events-<?php echo $church['id']; ?>" class="tab-content animate-fade-in">
                            <?php if (empty($events)): ?>
                                <div class="text-center py-8">
                                    <i class="fas fa-calendar-times text-4xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500">No upcoming events scheduled</p>
                                </div>
                            <?php else: ?>
                                <div class="space-y-4">
                                <?php foreach ($events as $event): ?>
                                    <div class="bg-white rounded-xl shadow-md p-4 border-l-4 border-blue-500 hover-lift">
                                        <h4 class="font-bold text-blue-700 flex items-center gap-2 mb-2">
                                            <i class="fas fa-calendar-day text-blue-500"></i>
                                            <?php echo htmlspecialchars($event['title']); ?>
                                        </h4>
                                        <div class="flex items-center gap-4 text-xs text-gray-500 mb-2">
                                            <span class="flex items-center gap-1">
                                                <i class="fas fa-clock"></i>
                                                <?php echo date('M d, Y', strtotime($event['event_date'])); ?>
                                            </span>
                                            <span class="flex items-center gap-1">
                                                <i class="fas fa-hourglass-half"></i>
                                                <?php echo date('g:i A', strtotime($event['event_time'])); ?>
                                            </span>
                                        </div>
                                        <p class="text-gray-600 text-sm leading-relaxed"><?php echo htmlspecialchars($event['description']); ?></p>
                                    </div>
                                <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div id="tab-announcements-<?php echo $church['id']; ?>" class="tab-content" style="display:none;">
                            <?php if (empty($announcements)): ?>
                                <div class="text-center py-8">
                                    <i class="fas fa-bullhorn text-4xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500">No announcements available</p>
                                </div>
                            <?php else: ?>
                                <div class="space-y-4">
                                <?php foreach ($announcements as $an): ?>
                                    <div class="bg-white rounded-xl shadow-md p-4 border-l-4 border-yellow-500 hover-lift">
                                        <h4 class="font-bold text-yellow-700 flex items-center gap-2 mb-2">
                                            <i class="fas fa-bullhorn text-yellow-500"></i>
                                            <?php echo htmlspecialchars($an['title']); ?>
                                        </h4>
                                        <div class="text-xs text-gray-500 mb-2 flex items-center gap-1">
                                            <i class="fas fa-clock"></i>
                                            <?php echo date('M d, Y', strtotime($an['created_at'])); ?>
                                        </div>
                                        <p class="text-gray-600 text-sm leading-relaxed"><?php echo nl2br(htmlspecialchars($an['content'])); ?></p>
                                    </div>
                                <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html> 