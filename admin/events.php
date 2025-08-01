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
$stmt = $pdo->prepare("SELECT a.*, c.id as church_id FROM church_admins a 
                      JOIN churches c ON a.church_name = c.name 
                      WHERE a.id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

// Check if admin has a valid church
if (!$admin || !isset($admin['church_id'])) {
    die("Error: Church not found. Please contact the administrator.");
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $title = $_POST['title'];
                $description = $_POST['description'];
                $date = $_POST['date'];
                $time = $_POST['time'];
                $location = $_POST['location'];
                $is_private = isset($_POST['is_private']) ? 1 : 0;
                
                try {
                    // First, get the church_id from churches table
                    $stmt = $pdo->prepare("SELECT id FROM churches WHERE name = ?");
                    $stmt->execute([$admin['church_name']]);
                    $church = $stmt->fetch();
                    
                    if ($church) {
                        $stmt = $pdo->prepare("INSERT INTO church_events (church_id, title, description, event_date, event_time, location, is_private) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$church['id'], $title, $description, $date, $time, $location, $is_private]);
                        $_SESSION['success'] = "Event added successfully!";
                        header("Location: events.php");
                        exit();
                    } else {
                        $_SESSION['error'] = "Error: Church not found. Please contact the administrator.";
                    }
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error adding event. Please try again.";
                }
                break;

            case 'edit':
                $event_id = $_POST['event_id'];
                $title = $_POST['title'];
                $description = $_POST['description'];
                $date = $_POST['date'];
                $time = $_POST['time'];
                $location = $_POST['location'];
                $is_private = isset($_POST['is_private']) ? 1 : 0;
                
                try {
                    // First, get the church_id from churches table
                    $stmt = $pdo->prepare("SELECT id FROM churches WHERE name = ?");
                    $stmt->execute([$admin['church_name']]);
                    $church = $stmt->fetch();
                    
                    if ($church) {
                        $stmt = $pdo->prepare("UPDATE church_events SET title = ?, description = ?, event_date = ?, event_time = ?, location = ?, is_private = ? WHERE id = ? AND church_id = ?");
                        $stmt->execute([$title, $description, $date, $time, $location, $is_private, $event_id, $church['id']]);
                        $_SESSION['success'] = "Event updated successfully!";
                        header("Location: events.php");
                        exit();
                    } else {
                        $_SESSION['error'] = "Error: Church not found. Please contact the administrator.";
                    }
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error updating event. Please try again.";
                }
                break;

            case 'delete':
                $event_id = $_POST['event_id'];
                try {
                    // First, get the church_id from churches table
                    $stmt = $pdo->prepare("SELECT id FROM churches WHERE name = ?");
                    $stmt->execute([$admin['church_name']]);
                    $church = $stmt->fetch();
                    
                    if ($church) {
                        $stmt = $pdo->prepare("DELETE FROM church_events WHERE id = ? AND church_id = ?");
                        $stmt->execute([$event_id, $church['id']]);
                        $_SESSION['success'] = "Event deleted successfully!";
                        header("Location: events.php");
                        exit();
                    } else {
                        $_SESSION['error'] = "Error: Church not found. Please contact the administrator.";
                    }
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error deleting event. Please try again.";
                }
                break;
        }
    }
}

// Fetch events
try {
    // First, get the church_id from churches table
    $stmt = $pdo->prepare("SELECT id FROM churches WHERE name = ?");
    $stmt->execute([$admin['church_name']]);
    $church = $stmt->fetch();
    
    if ($church) {
        $stmt = $pdo->prepare("SELECT * FROM church_events WHERE church_id = ? ORDER BY event_date DESC, event_time DESC");
        $stmt->execute([$church['id']]);
        $events = $stmt->fetchAll();
    } else {
        $_SESSION['error'] = "Error: Church not found. Please contact the administrator.";
        $events = [];
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching events. Please try again.";
    $events = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - Church Mapping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        }

        function confirmDelete(eventId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                document.getElementById('delete-form-' + eventId).submit();
            }
            });
        }

        function openEditModal(event) {
            document.getElementById('edit-event-id').value = event.id;
            document.getElementById('edit-title').value = event.title;
            document.getElementById('edit-description').value = event.description;
            document.getElementById('edit-date').value = event.event_date;
            document.getElementById('edit-time').value = event.event_time;
            document.getElementById('edit-location').value = event.location;
            document.getElementById('edit-is-private').checked = event.is_private == 1;
            document.getElementById('edit-event-modal').classList.remove('hidden');
        }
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
                        Welcome, <?php echo htmlspecialchars($admin['name']); ?>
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
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($admin['name']); ?></p>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($admin['church_name']); ?></p>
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
                <a href="events.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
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
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">Manage Events</h2>
                    <button onclick="document.getElementById('add-event-modal').classList.remove('hidden')" 
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                        <i class="fas fa-plus mr-2"></i>Add New Event
                    </button>
                </div>

                <!-- Events List -->
                <div class="space-y-4">
                    <?php if (empty($events)): ?>
                        <p class="text-gray-600 text-center py-4">No events found. Add your first event!</p>
                    <?php else: ?>
                        <?php foreach ($events as $event): ?>
                            <div class="border rounded-lg p-4 hover:bg-gray-50">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($event['title']); ?></h3>
                                        <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($event['description']); ?></p>
                                        <div class="mt-2 text-sm text-gray-500">
                                            <p><i class="fas fa-calendar mr-2"></i><?php echo date('F j, Y', strtotime($event['event_date'])); ?></p>
                                            <p><i class="fas fa-clock mr-2"></i><?php echo date('g:i A', strtotime($event['event_time'])); ?></p>
                                            <p><i class="fas fa-map-marker-alt mr-2"></i><?php echo htmlspecialchars($event['location']); ?></p>
                                            <p>
                                                <i class="fas <?php echo $event['is_private'] ? 'fa-lock text-red-600' : 'fa-globe text-green-600'; ?> mr-2"></i>
                                                <?php echo $event['is_private'] ? 'Private Event (Members Only)' : 'Public Event'; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex space-x-2">
                                        <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($event)); ?>)" 
                                                class="text-blue-600 hover:text-blue-800">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form id="delete-form-<?php echo $event['id']; ?>" method="POST" class="hidden">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                        </form>
                                        <button onclick="confirmDelete(<?php echo $event['id']; ?>)" 
                                                class="text-red-600 hover:text-red-800">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Add Event Modal -->
    <div id="add-event-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Add New Event</h3>
                <button onclick="document.getElementById('add-event-modal').classList.add('hidden')" 
                        class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add">
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="title">
                        Event Title
                    </label>
                    <input type="text" name="title" id="title" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter event title">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="description">
                        Description
                    </label>
                    <textarea name="description" id="description" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter event description" rows="3"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="date">
                            Date
                        </label>
                        <input type="date" name="date" id="date" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="time">
                            Time
                        </label>
                        <input type="time" name="time" id="time" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="location">
                        Location
                    </label>
                    <input type="text" name="location" id="location" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter event location">
                </div>

                <div class="flex items-center space-x-2">
                    <input type="checkbox" name="is_private" id="is_private" class="rounded text-blue-600 focus:ring-blue-500">
                    <label for="is_private" class="text-gray-700 text-sm font-bold">
                        Private Event (Members Only)
                    </label>
                </div>

                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="document.getElementById('add-event-modal').classList.add('hidden')"
                            class="px-4 py-2 text-gray-600 hover:text-gray-800">
                        Cancel
                    </button>
                    <button type="submit"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                        Add Event
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Event Modal -->
    <div id="edit-event-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Edit Event</h3>
                <button onclick="document.getElementById('edit-event-modal').classList.add('hidden')" 
                        class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="event_id" id="edit-event-id">
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-title">
                        Event Title
                    </label>
                    <input type="text" name="title" id="edit-title" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter event title">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-description">
                        Description
                    </label>
                    <textarea name="description" id="edit-description" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter event description" rows="3"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-date">
                            Date
                        </label>
                        <input type="date" name="date" id="edit-date" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-time">
                            Time
                        </label>
                        <input type="time" name="time" id="edit-time" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-location">
                        Location
                    </label>
                    <input type="text" name="location" id="edit-location" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter event location">
                </div>

                <div class="flex items-center space-x-2">
                    <input type="checkbox" name="is_private" id="edit-is-private" class="rounded text-blue-600 focus:ring-blue-500">
                    <label for="edit-is-private" class="text-gray-700 text-sm font-bold">
                        Private Event (Members Only)
                    </label>
                </div>

                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="document.getElementById('edit-event-modal').classList.add('hidden')"
                            class="px-4 py-2 text-gray-600 hover:text-gray-800">
                        Cancel
                    </button>
                    <button type="submit"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                        Update Event
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: '<?php echo $_SESSION['success']; ?>',
            timer: 2000,
            showConfirmButton: false
        });
    </script>
    <?php unset($_SESSION['success']); endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: '<?php echo $_SESSION['error']; ?>',
            timer: 2000,
            showConfirmButton: false
        });
    </script>
    <?php unset($_SESSION['error']); endif; ?>
</body>
</html> 