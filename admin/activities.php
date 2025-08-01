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

// Create uploads directory if it doesn't exist
$uploads_dir = '../uploads/activities/';
if (!file_exists($uploads_dir)) {
    mkdir($uploads_dir, 0777, true);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $activity_type = $_POST['activity_type'];
                $description = $_POST['description'];
                $activity_time = $_POST['activity_time'];
                $is_public = isset($_POST['is_public']) ? 1 : 0;
                $image_path = null;
                
                // Handle image upload
                if (isset($_FILES['activity_image']) && $_FILES['activity_image']['error'] == 0) {
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $file_type = $_FILES['activity_image']['type'];
                    
                    if (in_array($file_type, $allowed_types)) {
                        $file_extension = pathinfo($_FILES['activity_image']['name'], PATHINFO_EXTENSION);
                        $file_name = 'activity_' . time() . '_' . uniqid() . '.' . $file_extension;
                        $upload_path = $uploads_dir . $file_name;
                        
                        if (move_uploaded_file($_FILES['activity_image']['tmp_name'], $upload_path)) {
                            $image_path = 'uploads/activities/' . $file_name;
                        } else {
                            $_SESSION['error'] = "Error uploading image. Please try again.";
                            header("Location: activities.php");
                            exit();
                        }
                    } else {
                        $_SESSION['error'] = "Invalid file type. Please upload JPEG, PNG, or GIF images only.";
                        header("Location: activities.php");
                        exit();
                    }
                }
                
                try {
                    // First, get the church_id from churches table
                    $stmt = $pdo->prepare("SELECT id FROM churches WHERE name = ?");
                    $stmt->execute([$admin['church_name']]);
                    $church = $stmt->fetch();
                    
                    if ($church) {
                        $stmt = $pdo->prepare("INSERT INTO church_activities (church_id, activity_type, description, activity_time, additional_data) VALUES (?, ?, ?, ?, ?)");
                        $additional_data = json_encode(['is_public' => $is_public, 'image_path' => $image_path]);
                        $stmt->execute([$church['id'], $activity_type, $description, $activity_time, $additional_data]);
                        $_SESSION['success'] = "Activity added successfully!";
                        header("Location: activities.php");
                        exit();
                    } else {
                        $_SESSION['error'] = "Error: Church not found. Please contact the administrator.";
                    }
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error adding activity. Please try again.";
                }
                break;

            case 'edit':
                $activity_id = $_POST['activity_id'];
                $activity_type = $_POST['activity_type'];
                $description = $_POST['description'];
                $activity_time = $_POST['activity_time'];
                $is_public = isset($_POST['is_public']) ? 1 : 0;
                $image_path = null;
                
                // Get existing activity data to preserve image if no new image is uploaded
                $stmt = $pdo->prepare("SELECT additional_data FROM church_activities WHERE id = ?");
                $stmt->execute([$activity_id]);
                $existing_activity = $stmt->fetch();
                $existing_data = json_decode($existing_activity['additional_data'] ?? '{}', true);
                $image_path = $existing_data['image_path'] ?? null;
                
                // Handle image upload
                if (isset($_FILES['activity_image']) && $_FILES['activity_image']['error'] == 0) {
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $file_type = $_FILES['activity_image']['type'];
                    
                    if (in_array($file_type, $allowed_types)) {
                        $file_extension = pathinfo($_FILES['activity_image']['name'], PATHINFO_EXTENSION);
                        $file_name = 'activity_' . time() . '_' . uniqid() . '.' . $file_extension;
                        $upload_path = $uploads_dir . $file_name;
                        
                        if (move_uploaded_file($_FILES['activity_image']['tmp_name'], $upload_path)) {
                            // Delete old image if exists
                            if ($image_path && file_exists('../' . $image_path)) {
                                unlink('../' . $image_path);
                            }
                            $image_path = 'uploads/activities/' . $file_name;
                        } else {
                            $_SESSION['error'] = "Error uploading image. Please try again.";
                            header("Location: activities.php");
                            exit();
                        }
                    } else {
                        $_SESSION['error'] = "Invalid file type. Please upload JPEG, PNG, or GIF images only.";
                        header("Location: activities.php");
                        exit();
                    }
                }
                
                try {
                    // First, get the church_id from churches table
                    $stmt = $pdo->prepare("SELECT id FROM churches WHERE name = ?");
                    $stmt->execute([$admin['church_name']]);
                    $church = $stmt->fetch();
                    
                    if ($church) {
                        $stmt = $pdo->prepare("UPDATE church_activities SET activity_type = ?, description = ?, activity_time = ?, additional_data = ? WHERE id = ? AND church_id = ?");
                        $additional_data = json_encode(['is_public' => $is_public, 'image_path' => $image_path]);
                        $stmt->execute([$activity_type, $description, $activity_time, $additional_data, $activity_id, $church['id']]);
                        $_SESSION['success'] = "Activity updated successfully!";
                        header("Location: activities.php");
                        exit();
                    } else {
                        $_SESSION['error'] = "Error: Church not found. Please contact the administrator.";
                    }
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error updating activity. Please try again.";
                }
                break;

            case 'delete':
                $activity_id = $_POST['activity_id'];
                try {
                    // First, get the church_id from churches table
                    $stmt = $pdo->prepare("SELECT id FROM churches WHERE name = ?");
                    $stmt->execute([$admin['church_name']]);
                    $church = $stmt->fetch();
                    
                    if ($church) {
                        // Get activity data to delete image
                        $stmt = $pdo->prepare("SELECT additional_data FROM church_activities WHERE id = ? AND church_id = ?");
                        $stmt->execute([$activity_id, $church['id']]);
                        $activity = $stmt->fetch();
                        
                        if ($activity) {
                            $additional_data = json_decode($activity['additional_data'] ?? '{}', true);
                            $image_path = $additional_data['image_path'] ?? null;
                            
                            // Delete image file if exists
                            if ($image_path && file_exists('../' . $image_path)) {
                                unlink('../' . $image_path);
                            }
                        }
                        
                        $stmt = $pdo->prepare("DELETE FROM church_activities WHERE id = ? AND church_id = ?");
                        $stmt->execute([$activity_id, $church['id']]);
                        $_SESSION['success'] = "Activity deleted successfully!";
                        header("Location: activities.php");
                        exit();
                    } else {
                        $_SESSION['error'] = "Error: Church not found. Please contact the administrator.";
                    }
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error deleting activity. Please try again.";
                }
                break;
        }
    }
}

// Fetch activities
try {
    // First, get the church_id from churches table
    $stmt = $pdo->prepare("SELECT id FROM churches WHERE name = ?");
    $stmt->execute([$admin['church_name']]);
    $church = $stmt->fetch();
    
    if ($church) {
        $stmt = $pdo->prepare("SELECT * FROM church_activities WHERE church_id = ? ORDER BY activity_time DESC");
        $stmt->execute([$church['id']]);
        $activities = $stmt->fetchAll();
    } else {
        $_SESSION['error'] = "Error: Church not found. Please contact the administrator.";
        $activities = [];
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching activities. Please try again.";
    $activities = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Activities - Church Mapping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        }

        function confirmDelete(activityId) {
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
                document.getElementById('delete-form-' + activityId).submit();
            }
            });
        }

        function openEditModal(activity) {
            document.getElementById('edit-activity-id').value = activity.id;
            document.getElementById('edit-activity-type').value = activity.activity_type;
            document.getElementById('edit-description').value = activity.description;
            document.getElementById('edit-activity-time').value = activity.activity_time.replace(' ', 'T');
            
            // Parse additional_data to check if it's public
            let additionalData = {};
            try {
                additionalData = JSON.parse(activity.additional_data || '{}');
            } catch (e) {
                additionalData = {};
            }
            document.getElementById('edit-is-public').checked = additionalData.is_public == 1;
            
            document.getElementById('edit-activity-modal').classList.remove('hidden');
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
                <a href="activities.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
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
                    <h2 class="text-2xl font-bold text-gray-800">Manage Activities</h2>
                    <button onclick="document.getElementById('add-activity-modal').classList.remove('hidden')" 
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                        <i class="fas fa-plus mr-2"></i>Add New Activity
                    </button>
                </div>

                <!-- Activities List -->
                <div class="space-y-4">
                    <?php if (empty($activities)): ?>
                        <p class="text-gray-600 text-center py-4">No activities found. Add your first activity!</p>
                    <?php else: ?>
                        <?php foreach ($activities as $activity): ?>
                            <div class="border rounded-lg p-4 hover:bg-gray-50">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($activity['activity_type']); ?></h3>
                                        <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($activity['description']); ?></p>
                                        <div class="mt-2 text-sm text-gray-500">
                                            <p><i class="fas fa-clock mr-2"></i><?php echo date('F j, Y g:i A', strtotime($activity['activity_time'])); ?></p>
                                            <?php if ($activity['user_ip']): ?>
                                                <p><i class="fas fa-network-wired mr-2"></i>IP: <?php echo htmlspecialchars($activity['user_ip']); ?></p>
                                            <?php endif; ?>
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
                                    <div class="flex space-x-2">
                                        <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($activity)); ?>)" 
                                                class="text-blue-600 hover:text-blue-800">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form id="delete-form-<?php echo $activity['id']; ?>" method="POST" class="hidden">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="activity_id" value="<?php echo $activity['id']; ?>">
                                        </form>
                                        <button onclick="confirmDelete(<?php echo $activity['id']; ?>)" 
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

    <!-- Add Activity Modal -->
    <div id="add-activity-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Add New Activity</h3>
                <button onclick="document.getElementById('add-activity-modal').classList.add('hidden')" 
                        class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form method="POST" class="space-y-4" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="activity_type">
                        Activity Type
                    </label>
                    <select name="activity_type" id="activity_type" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        <option value="">Select Activity Type</option>
                        <option value="member_login">Member Login</option>
                        <option value="visitor_visit">Visitor Visit</option>
                        <option value="announcement_posted">Announcement Posted</option>
                        <option value="event_created">Event Created</option>
                        <option value="member_registered">Member Registered</option>
                        <option value="service_attended">Service Attended</option>
                        <option value="ministry_activity">Ministry Activity</option>
                        <option value="community_outreach">Community Outreach</option>
                        <option value="prayer_meeting">Prayer Meeting</option>
                        <option value="bible_study">Bible Study</option>
                        <option value="youth_activity">Youth Activity</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="description">
                        Description
                    </label>
                    <textarea name="description" id="description" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter activity description" rows="3"></textarea>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="activity_time">
                        Activity Time
                    </label>
                    <input type="datetime-local" name="activity_time" id="activity_time" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="activity_image">
                        Activity Image (Optional)
                    </label>
                    <input type="file" name="activity_image" id="activity_image" accept="image/*"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Supported formats: JPEG, PNG, GIF (Max 5MB)</p>
                </div>

                <div class="flex items-center space-x-2">
                    <input type="checkbox" name="is_public" id="is_public" class="rounded text-blue-600 focus:ring-blue-500">
                    <label for="is_public" class="text-gray-700 text-sm font-bold">
                        Public Activity (Visible to Visitors)
                    </label>
                </div>

                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="document.getElementById('add-activity-modal').classList.add('hidden')"
                            class="px-4 py-2 text-gray-600 hover:text-gray-800">
                        Cancel
                    </button>
                    <button type="submit"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                        Add Activity
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Activity Modal -->
    <div id="edit-activity-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Edit Activity</h3>
                <button onclick="document.getElementById('edit-activity-modal').classList.add('hidden')" 
                        class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form method="POST" class="space-y-4" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="activity_id" id="edit-activity-id">
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-activity-type">
                        Activity Type
                    </label>
                    <select name="activity_type" id="edit-activity-type" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        <option value="">Select Activity Type</option>
                        <option value="member_login">Member Login</option>
                        <option value="visitor_visit">Visitor Visit</option>
                        <option value="announcement_posted">Announcement Posted</option>
                        <option value="event_created">Event Created</option>
                        <option value="member_registered">Member Registered</option>
                        <option value="service_attended">Service Attended</option>
                        <option value="ministry_activity">Ministry Activity</option>
                        <option value="community_outreach">Community Outreach</option>
                        <option value="prayer_meeting">Prayer Meeting</option>
                        <option value="bible_study">Bible Study</option>
                        <option value="youth_activity">Youth Activity</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-description">
                        Description
                    </label>
                    <textarea name="description" id="edit-description" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter activity description" rows="3"></textarea>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-activity-time">
                        Activity Time
                    </label>
                    <input type="datetime-local" name="activity_time" id="edit-activity-time" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="edit-activity-image">
                        Activity Image (Optional)
                    </label>
                    <div id="current-image-container" class="mb-2" style="display: none;">
                        <p class="text-sm text-gray-600 mb-2">Current Image:</p>
                        <img id="current-image" src="" alt="Current activity image" class="w-32 h-32 object-cover rounded-lg border">
                    </div>
                    <input type="file" name="activity_image" id="edit-activity-image" accept="image/*"
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Supported formats: JPEG, PNG, GIF (Max 5MB)</p>
                </div>

                <div class="flex items-center space-x-2">
                    <input type="checkbox" name="is_public" id="edit-is-public" class="rounded text-blue-600 focus:ring-blue-500">
                    <label for="edit-is-public" class="text-gray-700 text-sm font-bold">
                        Public Activity (Visible to Visitors)
                    </label>
                </div>

                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="document.getElementById('edit-activity-modal').classList.add('hidden')"
                            class="px-4 py-2 text-gray-600 hover:text-gray-800">
                        Cancel
                    </button>
                    <button type="submit"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                        Update Activity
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