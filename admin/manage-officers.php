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

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = trim($_POST['name']);
            $position = trim($_POST['position']);
            $contact_number = trim($_POST['contact_number']);
            $email = trim($_POST['email']);
            $description = trim($_POST['description']);
            
            // Handle photo upload
            $photo = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['photo']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    if (!file_exists('../uploads/officers')) {
                        mkdir('../uploads/officers', 0777, true);
                    }
                    
                    $new_filename = uniqid('officer_') . '.' . $ext;
                    $upload_path = '../uploads/officers/' . $new_filename;
                    
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                        $photo = $new_filename;
                    }
                }
            }
            
            $stmt = $pdo->prepare("INSERT INTO church_officers (church_id, name, position, contact_number, email, photo, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$church['id'], $name, $position, $contact_number, $email, $photo, $description])) {
                $message = 'Officer added successfully!';
            } else {
                $error = 'Failed to add officer.';
            }
        } elseif ($_POST['action'] === 'update') {
            $officer_id = $_POST['officer_id'];
            $name = trim($_POST['name']);
            $position = trim($_POST['position']);
            $contact_number = trim($_POST['contact_number']);
            $email = trim($_POST['email']);
            $description = trim($_POST['description']);
            
            // Handle photo upload
            $photo = $_POST['current_photo'];
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['photo']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    if (!file_exists('../uploads/officers')) {
                        mkdir('../uploads/officers', 0777, true);
                    }
                    
                    $new_filename = uniqid('officer_') . '.' . $ext;
                    $upload_path = '../uploads/officers/' . $new_filename;
                    
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                        // Delete old photo if exists
                        if ($photo && file_exists('../uploads/officers/' . $photo)) {
                            unlink('../uploads/officers/' . $photo);
                        }
                        $photo = $new_filename;
                    }
                }
            }
            
            $stmt = $pdo->prepare("UPDATE church_officers SET name = ?, position = ?, contact_number = ?, email = ?, photo = ?, description = ? WHERE id = ? AND church_id = ?");
            if ($stmt->execute([$name, $position, $contact_number, $email, $photo, $description, $officer_id, $church['id']])) {
                $message = 'Officer updated successfully!';
            } else {
                $error = 'Failed to update officer.';
            }
        } elseif ($_POST['action'] === 'delete') {
            $officer_id = $_POST['officer_id'];
            
            // Get photo filename before deleting
            $stmt = $pdo->prepare("SELECT photo FROM church_officers WHERE id = ? AND church_id = ?");
            $stmt->execute([$officer_id, $church['id']]);
            $officer = $stmt->fetch();
            
            $stmt = $pdo->prepare("DELETE FROM church_officers WHERE id = ? AND church_id = ?");
            if ($stmt->execute([$officer_id, $church['id']])) {
                // Delete photo file if exists
                if ($officer['photo'] && file_exists('../uploads/officers/' . $officer['photo'])) {
                    unlink('../uploads/officers/' . $officer['photo']);
                }
                $message = 'Officer deleted successfully!';
            } else {
                $error = 'Failed to delete officer.';
            }
        }
    }
}

// Fetch all officers for this church
$stmt = $pdo->prepare("SELECT * FROM church_officers WHERE church_id = ? ORDER BY position, name");
$stmt->execute([$church['id']]);
$officers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Officers - Church Mapping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
                        Welcome, <?php echo htmlspecialchars($church['name']); ?>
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
                <a href="manage-officers.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
                    <i class="fas fa-users-cog"></i>
                    <span>Manage Officers</span>
                </a>
            </nav>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="lg:ml-64 pt-16 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 py-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Manage Church Officers</h1>
                <p class="text-gray-600">Add, edit, and manage officers for <?php echo htmlspecialchars($church['name']); ?></p>
            </div>

            <?php if ($message): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Add Officer Form -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Add New Officer</h2>
                <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <input type="hidden" name="action" value="add">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Name</label>
                        <input type="text" name="name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Position</label>
                        <input type="text" name="position" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Contact Number</label>
                        <input type="text" name="contact_number" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" name="email" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Photo</label>
                        <input type="file" name="photo" accept="image/*" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="md:col-span-2 lg:col-span-3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                    
                    <div class="md:col-span-2 lg:col-span-3">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                            <i class="fas fa-plus mr-2"></i>Add Officer
                        </button>
                    </div>
                </form>
            </div>

            <!-- Officers List -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-6">Current Officers</h2>
                
                <?php if (empty($officers)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
                        <p class="text-xl text-gray-500">No officers added yet</p>
                        <p class="text-gray-400">Add your first officer using the form above</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($officers as $officer): ?>
                            <div class="bg-gray-50 rounded-lg p-6 border border-gray-200">
                                <div class="flex items-center mb-4">
                                    <?php if ($officer['photo']): ?>
                                        <img src="../uploads/officers/<?php echo htmlspecialchars($officer['photo']); ?>" 
                                             alt="Officer Photo" 
                                             class="w-16 h-16 rounded-full object-cover mr-4">
                                    <?php else: ?>
                                        <div class="w-16 h-16 rounded-full bg-blue-100 flex items-center justify-center mr-4">
                                            <i class="fas fa-user text-2xl text-blue-600"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h3 class="font-bold text-gray-800"><?php echo htmlspecialchars($officer['name']); ?></h3>
                                        <p class="text-blue-600 font-medium"><?php echo htmlspecialchars($officer['position']); ?></p>
                                    </div>
                                </div>
                                
                                <?php if ($officer['contact_number']): ?>
                                    <p class="text-sm text-gray-600 mb-1">
                                        <i class="fas fa-phone mr-2"></i><?php echo htmlspecialchars($officer['contact_number']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if ($officer['email']): ?>
                                    <p class="text-sm text-gray-600 mb-2">
                                        <i class="fas fa-envelope mr-2"></i><?php echo htmlspecialchars($officer['email']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if ($officer['description']): ?>
                                    <p class="text-sm text-gray-600 mb-4"><?php echo htmlspecialchars($officer['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="flex space-x-2">
                                    <button onclick="editOfficer(<?php echo $officer['id']; ?>)" 
                                            class="flex-1 bg-blue-600 text-white px-3 py-2 rounded text-sm hover:bg-blue-700 transition duration-200">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </button>
                                    <button onclick="deleteOfficer(<?php echo $officer['id']; ?>)" 
                                            class="flex-1 bg-red-600 text-white px-3 py-2 rounded text-sm hover:bg-red-700 transition duration-200">
                                        <i class="fas fa-trash mr-1"></i>Delete
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Edit Officer Modal -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg max-w-2xl w-full max-h-screen overflow-y-auto">
                <div class="p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">Edit Officer</h3>
                    <form id="editForm" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="officer_id" id="editOfficerId">
                        <input type="hidden" name="current_photo" id="editCurrentPhoto">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Name</label>
                                <input type="text" name="name" id="editName" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Position</label>
                                <input type="text" name="position" id="editPosition" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Contact Number</label>
                                <input type="text" name="contact_number" id="editContact" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                <input type="email" name="email" id="editEmail" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Photo</label>
                            <input type="file" name="photo" accept="image/*" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="text-sm text-gray-500 mt-1">Leave empty to keep current photo</p>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                            <textarea name="description" id="editDescription" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>
                        
                        <div class="flex justify-end space-x-3">
                            <button type="button" onclick="closeEditModal()" class="px-4 py-2 text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50">
                                Cancel
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                Update Officer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Edit officer function
        function editOfficer(officerId) {
            // Fetch officer data and populate modal
            fetch(`get_officer.php?id=${officerId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('editOfficerId').value = data.officer.id;
                        document.getElementById('editName').value = data.officer.name;
                        document.getElementById('editPosition').value = data.officer.position;
                        document.getElementById('editContact').value = data.officer.contact_number || '';
                        document.getElementById('editEmail').value = data.officer.email || '';
                        document.getElementById('editDescription').value = data.officer.description || '';
                        document.getElementById('editCurrentPhoto').value = data.officer.photo || '';
                        
                        document.getElementById('editModal').classList.remove('hidden');
                    } else {
                        Swal.fire('Error', 'Failed to load officer data', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load officer data', 'error');
                });
        }

        // Close edit modal
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }

        // Delete officer function
        function deleteOfficer(officerId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="officer_id" value="${officerId}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        // Close modal when clicking outside
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });
    </script>
</body>
</html> 