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

// Initialize default values if fields are not set
$church = array_merge([
    'name' => '',
    'type' => '',
    'address' => '',
    'contact' => '',
    'email' => '',
    'website' => '',
    'description' => '',
    'total_members' => 0,
    'male_members' => 0,
    'female_members' => 0,
    'youth_members' => 0,
    'image' => ''
], $church ?: []);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_details':
                $name = $_POST['name'];
                $type = $_POST['type'] === 'Other' ? $_POST['other_type'] : $_POST['type'];
                $address = $_POST['address'];
                $contact = $_POST['contact'];
                $email = $_POST['email'];
                $website = $_POST['website'] ?? '';
                $description = $_POST['description'] ?? '';
                
                try {
                    // Handle image upload
                    $image = $church['image']; // Keep existing image by default
                    if (isset($_FILES['church_image']) && $_FILES['church_image']['error'] == 0) {
                        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                        $filename = $_FILES['church_image']['name'];
                        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                        
                        if (in_array($ext, $allowed)) {
                            // Create uploads directory if it doesn't exist
                            if (!file_exists('../uploads/churches')) {
                                mkdir('../uploads/churches', 0777, true);
                            }
                            
                            // Generate unique filename
                            $new_filename = uniqid('church_') . '.' . $ext;
                            $upload_path = '../uploads/churches/' . $new_filename;
                            
                            if (move_uploaded_file($_FILES['church_image']['tmp_name'], $upload_path)) {
                                // Delete old image if exists
                                if ($church['image'] && file_exists('../uploads/churches/' . $church['image'])) {
                                    unlink('../uploads/churches/' . $church['image']);
                                }
                                $image = $new_filename;
                            }
                        }
                    }
                    
                    // Update church details
                    $stmt = $pdo->prepare("UPDATE churches SET 
                        name = ?, 
                        type = ?, 
                        address = ?, 
                        contact = ?, 
                        email = ?, 
                        website = ?, 
                        description = ?, 
                        image = ?,
                        total_members = ?,
                        male_members = ?,
                        female_members = ?,
                        youth_members = ?
                        WHERE id = ?");
                    
                    $stmt->execute([
                        $name, 
                        $type, 
                        $address, 
                        $contact, 
                        $email, 
                        $website, 
                        $description, 
                        $image,
                        $church['total_members'],
                        $church['male_members'],
                        $church['female_members'],
                        $church['youth_members'],
                        $church['id']
                    ]);
                    
                    // Update church name in church_admins table
                    $stmt = $pdo->prepare("UPDATE church_admins SET church_name = ? WHERE id = ?");
                    $stmt->execute([$name, $admin_id]);
                    
                    // Refresh church data
                    $stmt = $pdo->prepare("SELECT * FROM churches WHERE id = ?");
                    $stmt->execute([$church['id']]);
                    $church = $stmt->fetch();
                    
                    $_SESSION['success'] = "Church details updated successfully!";
                    header("Location: manage-church.php");
                    exit();
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error updating church details: " . $e->getMessage();
                }
                break;
                
            case 'update_members':
                $total_members = $_POST['total_members'];
                $male_members = $_POST['male_members'];
                $female_members = $_POST['female_members'];
                $youth_members = $_POST['youth_members'];
                
                try {
                    // Update member counts
                    $stmt = $pdo->prepare("UPDATE churches SET 
                        total_members = ?, 
                        male_members = ?, 
                        female_members = ?, 
                        youth_members = ? 
                        WHERE id = ?");
                    
                    $stmt->execute([
                        $total_members, 
                        $male_members, 
                        $female_members, 
                        $youth_members, 
                        $church['id']
                    ]);
                    
                    // Refresh church data
                    $stmt = $pdo->prepare("SELECT * FROM churches WHERE id = ?");
                    $stmt->execute([$church['id']]);
                    $church = $stmt->fetch();
                    
                    $_SESSION['success'] = "Church members updated successfully!";
                    header("Location: manage-church.php");
                    exit();
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error updating member counts: " . $e->getMessage();
                }
                break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Church - Church Mapping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        }

        function toggleOtherType() {
            const typeSelect = document.getElementById('type');
            const otherTypeDiv = document.getElementById('otherTypeDiv');
            const otherTypeInput = document.getElementById('otherType');
            
            if (typeSelect.value === 'Other') {
                otherTypeDiv.classList.remove('hidden');
                otherTypeInput.required = true;
            } else {
                otherTypeDiv.classList.add('hidden');
                otherTypeInput.required = false;
            }
        }

        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const previewContainer = document.getElementById('imagePreviewContainer');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    previewContainer.classList.remove('hidden');
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Call on page load to set initial state
        document.addEventListener('DOMContentLoaded', toggleOtherType);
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
                <a href="manage-church.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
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
            <?php if (isset($_SESSION['error'])): ?>
                <div class="mb-4 p-4 rounded-lg bg-red-100 text-red-700">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="mb-4 p-4 rounded-lg bg-green-100 text-green-700">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <!-- Church Details Section -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Church Details</h2>
                <form method="POST" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="action" value="update_details">
                    
                    <!-- Church Image Upload -->
                    <div class="mb-6">
                        <label class="block text-gray-700 text-sm font-bold mb-2">
                            Church Image (Optional)
                        </label>
                        <div class="flex items-center space-x-4">
                            <div class="flex-shrink-0">
                                <div id="imagePreviewContainer" class="<?php echo $church['image'] ? '' : 'hidden'; ?>">
                                    <img id="imagePreview" 
                                         src="<?php echo $church['image'] ? '../uploads/churches/' . htmlspecialchars($church['image']) : ''; ?>" 
                                         alt="Church Image Preview"
                                         class="w-32 h-32 object-cover rounded-lg">
                                </div>
                            </div>
                            <div class="flex-grow">
                                <input type="file" 
                                       name="church_image" 
                                       accept="image/*"
                                       onchange="previewImage(this)"
                                       class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                                <p class="text-sm text-gray-500 mt-1">Recommended size: 800x600 pixels. Max file size: 2MB</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="name">
                                Church Name
                            </label>
                            <input type="text" name="name" id="name" required
                                value="<?php echo htmlspecialchars($church['name']); ?>"
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="type">
                                Church Type
                            </label>
                            <select name="type" id="type" required onchange="toggleOtherType()"
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                                <option value="Catholic" <?php echo $church['type'] == 'Catholic' ? 'selected' : ''; ?>>Catholic</option>
                                <option value="Protestant" <?php echo $church['type'] == 'Protestant' ? 'selected' : ''; ?>>Protestant</option>
                                <option value="Baptist" <?php echo $church['type'] == 'Baptist' ? 'selected' : ''; ?>>Baptist</option>
                                <option value="Methodist" <?php echo $church['type'] == 'Methodist' ? 'selected' : ''; ?>>Methodist</option>
                                <option value="Other" <?php echo !in_array($church['type'], ['Catholic', 'Protestant', 'Baptist', 'Methodist']) ? 'selected' : ''; ?>>Other</option>
                            </select>
                            <div id="otherTypeDiv" class="mt-2 <?php echo !in_array($church['type'], ['Catholic', 'Protestant', 'Baptist', 'Methodist']) ? '' : 'hidden'; ?>">
                                <input type="text" name="other_type" id="otherType" 
                                    value="<?php echo !in_array($church['type'], ['Catholic', 'Protestant', 'Baptist', 'Methodist']) ? htmlspecialchars($church['type']) : ''; ?>"
                                    placeholder="Enter church type"
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="address">
                                Address
                            </label>
                            <input type="text" name="address" id="address" required
                                value="<?php echo htmlspecialchars($church['address']); ?>"
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="contact">
                                Contact Number
                            </label>
                            <input type="text" name="contact" id="contact" required
                                value="<?php echo htmlspecialchars($church['contact']); ?>"
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="email">
                                Email Address
                            </label>
                            <input type="email" name="email" id="email" required
                                value="<?php echo htmlspecialchars($church['email']); ?>"
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="website">
                                Website (Optional)
                            </label>
                            <input type="url" name="website" id="website"
                                value="<?php echo htmlspecialchars($church['website']); ?>"
                                placeholder="Enter website URL (optional)"
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                            <p class="text-sm text-gray-500 mt-1">Leave blank if no website</p>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="description">
                            Church Description
                        </label>
                        <textarea name="description" id="description" rows="4" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"><?php echo htmlspecialchars($church['description']); ?></textarea>
                    </div>
                    
                    <div class="flex justify-end">
                        <button type="submit" 
                            class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                            Update Church Details
                        </button>
                    </div>
                </form>
            </div>

            <!-- Church Members Section -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Church Members</h2>
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="update_members">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="total_members">
                                Total Members
                            </label>
                            <input type="number" name="total_members" id="total_members" required min="0"
                                value="<?php echo htmlspecialchars($church['total_members']); ?>"
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="male_members">
                                Male Members
                            </label>
                            <input type="number" name="male_members" id="male_members" required min="0"
                                value="<?php echo htmlspecialchars($church['male_members']); ?>"
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="female_members">
                                Female Members
                            </label>
                            <input type="number" name="female_members" id="female_members" required min="0"
                                value="<?php echo htmlspecialchars($church['female_members']); ?>"
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="youth_members">
                                Youth Members
                            </label>
                            <input type="number" name="youth_members" id="youth_members" required min="0"
                                value="<?php echo htmlspecialchars($church['youth_members']); ?>"
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        </div>
                    </div>
                    
                    <div class="flex justify-end">
                        <button type="submit" 
                            class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                            Update Members Count
                        </button>
                    </div>
                </form>
            </div>

            <!-- Church Services Section -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">Church Services</h2>
                    <button onclick="openAddServiceModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i>Add Service
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Day</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php
                            $stmt = $pdo->prepare("SELECT * FROM church_services WHERE church_id = ? ORDER BY service_day, service_time");
                            $stmt->execute([$church['id']]);
                            $services = $stmt->fetchAll();

                            if (empty($services)): ?>
                                <tr>
                                    <td colspan="4" class="px-6 py-4 text-center text-gray-500">No services added yet</td>
                                </tr>
                            <?php else:
                                foreach ($services as $service): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($service['service_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($service['service_day']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo date('g:i A', strtotime($service['service_time'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <button onclick="editService(<?php echo $service['id']; ?>)" class="text-blue-600 hover:text-blue-800 mr-3">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="deleteService(<?php echo $service['id']; ?>)" class="text-red-600 hover:text-red-800">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach;
                            endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Church Ministries Section -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">Church Ministries</h2>
                    <button onclick="openAddMinistryModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i>Add Ministry
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php
                    $stmt = $pdo->prepare("SELECT * FROM church_ministries WHERE church_id = ?");
                    $stmt->execute([$church['id']]);
                    $ministries = $stmt->fetchAll();

                    if (empty($ministries)): ?>
                        <div class="col-span-full text-center text-gray-500">No ministries added yet</div>
                    <?php else:
                        foreach ($ministries as $ministry): ?>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="flex justify-between items-start mb-2">
                                    <h3 class="font-medium text-gray-900"><?php echo htmlspecialchars($ministry['ministry_name']); ?></h3>
                                    <div class="flex space-x-2">
                                        <button onclick="editMinistry(<?php echo $ministry['id']; ?>)" class="text-blue-600 hover:text-blue-800">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="deleteMinistry(<?php echo $ministry['id']; ?>)" class="text-red-600 hover:text-red-800">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <p class="text-sm text-gray-600 mb-2"><?php echo htmlspecialchars($ministry['description']); ?></p>
                                <?php if ($ministry['leader_name']): ?>
                                    <p class="text-sm text-gray-600">
                                        <i class="fas fa-user mr-2"></i>
                                        Leader: <?php echo htmlspecialchars($ministry['leader_name']); ?>
                                    </p>
                                <?php endif; ?>
                                <?php if ($ministry['contact_number']): ?>
                                    <p class="text-sm text-gray-600">
                                        <i class="fas fa-phone mr-2"></i>
                                        <?php echo htmlspecialchars($ministry['contact_number']); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach;
                    endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Add/Edit Service Modal -->
    <div id="serviceModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4" id="serviceModalTitle">Add Service</h3>
                <form id="serviceForm" method="POST">
                    <input type="hidden" name="action" value="manage_service">
                    <input type="hidden" name="service_id" id="serviceId">
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="serviceName">
                            Service Name
                        </label>
                        <input type="text" name="service_name" id="serviceName" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="serviceDay">
                            Day
                        </label>
                        <select name="service_day" id="serviceDay" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                            <option value="Sunday">Sunday</option>
                            <option value="Monday">Monday</option>
                            <option value="Tuesday">Tuesday</option>
                            <option value="Wednesday">Wednesday</option>
                            <option value="Thursday">Thursday</option>
                            <option value="Friday">Friday</option>
                            <option value="Saturday">Saturday</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="serviceTime">
                            Time
                        </label>
                        <input type="time" name="service_time" id="serviceTime" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="serviceDescription">
                            Description (Optional)
                        </label>
                        <textarea name="description" id="serviceDescription" rows="3"
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"></textarea>
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closeServiceModal()"
                            class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600">
                            Cancel
                        </button>
                        <button type="submit"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add/Edit Ministry Modal -->
    <div id="ministryModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4" id="ministryModalTitle">Add Ministry</h3>
                <form id="ministryForm" method="POST">
                    <input type="hidden" name="action" value="manage_ministry">
                    <input type="hidden" name="ministry_id" id="ministryId">
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="ministryName">
                            Ministry Name
                        </label>
                        <input type="text" name="ministry_name" id="ministryName" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="ministryDescription">
                            Description
                        </label>
                        <textarea name="description" id="ministryDescription" rows="3" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"></textarea>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="leaderName">
                            Leader Name
                        </label>
                        <input type="text" name="leader_name" id="leaderName"
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="contactNumber">
                            Contact Number
                        </label>
                        <input type="text" name="contact_number" id="contactNumber"
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closeMinistryModal()"
                            class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600">
                            Cancel
                        </button>
                        <button type="submit"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Service Modal Functions
        function openAddServiceModal() {
            document.getElementById('serviceModalTitle').textContent = 'Add Service';
            document.getElementById('serviceId').value = '';
            document.getElementById('serviceForm').reset();
            document.getElementById('serviceModal').classList.remove('hidden');
        }

        function editService(id) {
            document.getElementById('serviceModalTitle').textContent = 'Edit Service';
            // Fetch service details and populate form
            fetch(`get_service.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('serviceId').value = data.id;
                    document.getElementById('serviceName').value = data.service_name;
                    document.getElementById('serviceDay').value = data.service_day;
                    document.getElementById('serviceTime').value = data.service_time;
                    document.getElementById('serviceDescription').value = data.description;
                    document.getElementById('serviceModal').classList.remove('hidden');
                });
        }

        function closeServiceModal() {
            document.getElementById('serviceModal').classList.add('hidden');
        }

        function deleteService(id) {
            if (confirm('Are you sure you want to delete this service?')) {
                fetch('manage_service.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=delete_service&service_id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error deleting service');
                    }
                });
            }
        }

        // Ministry Modal Functions
        function openAddMinistryModal() {
            document.getElementById('ministryModalTitle').textContent = 'Add Ministry';
            document.getElementById('ministryId').value = '';
            document.getElementById('ministryForm').reset();
            document.getElementById('ministryModal').classList.remove('hidden');
        }

        function editMinistry(id) {
            document.getElementById('ministryModalTitle').textContent = 'Edit Ministry';
            // Fetch ministry details and populate form
            fetch(`get_ministry.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('ministryId').value = data.id;
                    document.getElementById('ministryName').value = data.ministry_name;
                    document.getElementById('ministryDescription').value = data.description;
                    document.getElementById('leaderName').value = data.leader_name;
                    document.getElementById('contactNumber').value = data.contact_number;
                    document.getElementById('ministryModal').classList.remove('hidden');
                });
        }

        function closeMinistryModal() {
            document.getElementById('ministryModal').classList.add('hidden');
        }

        function deleteMinistry(id) {
            if (confirm('Are you sure you want to delete this ministry?')) {
                fetch('manage_ministry.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=delete_ministry&ministry_id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error deleting ministry');
                    }
                });
            }
        }
    </script>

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
    <?php endif; ?>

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
    <?php endif; ?>
</body>
</html> 