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

// Debug information
if (!$church) {
    die("Error: Admin or church data not found. Please check your admin account.");
}

// Handle member approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && isset($_POST['member_id'])) {
        $member_id = $_POST['member_id'];
        $action = $_POST['action'];
        
        try {
            if ($action == 'approve') {
                $stmt = $pdo->prepare("UPDATE church_members SET status = 'approved' WHERE id = ? AND church_id = ?");
                $result = $stmt->execute([$member_id, $church['id']]);
                if ($result) {
                    $_SESSION['success'] = "Member has been approved successfully.";
                } else {
                    $_SESSION['error'] = "Failed to approve member. Please try again.";
                }
            } elseif ($action == 'reject') {
                $stmt = $pdo->prepare("UPDATE church_members SET status = 'rejected' WHERE id = ? AND church_id = ?");
                $result = $stmt->execute([$member_id, $church['id']]);
                if ($result) {
                    $_SESSION['success'] = "Member has been rejected.";
                } else {
                    $_SESSION['error'] = "Failed to reject member. Please try again.";
                }
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error processing request: " . $e->getMessage();
        }
        
        header("Location: member-approval.php");
        exit();
    }
}

// Fetch all members for this church
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'pending';
$query = "SELECT * FROM church_members WHERE church_id = ?";
if ($status_filter !== 'all') {
    $query .= " AND status = ?";
}
$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
if ($status_filter !== 'all') {
    $stmt->execute([$church['id'], $status_filter]);
} else {
    $stmt->execute([$church['id']]);
}
$members = $stmt->fetchAll();

// Debug information
if (empty($members)) {
    echo "<!-- Debug: No members found for church_id: " . $church['id'] . " -->";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Approval - Church Mapping</title>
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
                <a href="member-approval.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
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
                    <h2 class="text-2xl font-bold text-gray-800">Member Approval</h2>
                    <div class="flex space-x-4">
                        <select id="statusFilter" class="px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500" onchange="window.location.href='?status=' + this.value">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Members</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                </div>

                <?php if (empty($members)): ?>
                    <p class="text-gray-600 text-center py-4">No members found.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Member Info</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Joined Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($members as $member): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center space-x-4">
                                                <?php if ($member['id_picture']): ?>
                                                    <div class="flex-shrink-0 h-16 w-16">
                                                        <img class="h-16 w-16 rounded-full object-cover" 
                                                             src="../uploads/members/<?php echo htmlspecialchars($member['id_picture']); ?>" 
                                                             alt="Member ID Picture">
                                                    </div>
                                                <?php else: ?>
                                                    <div class="flex-shrink-0 h-16 w-16 bg-gray-200 rounded-full flex items-center justify-center">
                                                        <i class="fas fa-user text-gray-400 text-2xl"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($member['name']); ?></div>
                                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($member['email']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-gray-900"><?php echo htmlspecialchars($member['phone'] ?? 'N/A'); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($member['address'] ?? 'No address provided'); ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                <?php echo $member['status'] == 'approved' ? 'bg-green-100 text-green-800' : 
                                                    ($member['status'] == 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'); ?>">
                                                <?php echo ucfirst($member['status'] ?? 'pending'); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo date('M d, Y', strtotime($member['created_at'])); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <button onclick="viewMemberDetails(<?php echo htmlspecialchars(json_encode($member)); ?>)" 
                                                    class="text-blue-600 hover:text-blue-900 mr-3">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            <?php if ($member['status'] != 'approved'): ?>
                                                <form method="POST" class="inline-block">
                                                    <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" class="text-green-600 hover:text-green-900 mr-3">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($member['status'] != 'rejected'): ?>
                                                <form method="POST" class="inline-block">
                                                    <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" class="text-red-600 hover:text-red-900">
                                                        <i class="fas fa-times"></i> Reject
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Member Details Modal -->
    <div id="memberModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <div id="memberImage" class="mx-auto flex items-center justify-center h-32 w-32 rounded-full bg-gray-200 mb-4">
                    <i class="fas fa-user text-gray-400 text-4xl"></i>
                </div>
                <h3 id="memberName" class="text-lg leading-6 font-medium text-gray-900"></h3>
                <div class="mt-2 px-7 py-3">
                    <div class="text-sm text-gray-500 text-left space-y-2">
                        <p><strong>Email:</strong> <span id="memberEmail"></span></p>
                        <p><strong>Phone:</strong> <span id="memberPhone"></span></p>
                        <p><strong>Address:</strong> <span id="memberAddress"></span></p>
                        <p><strong>Status:</strong> <span id="memberStatus"></span></p>
                        <p><strong>Joined:</strong> <span id="memberJoined"></span></p>
                    </div>
                </div>
                <div class="items-center px-4 py-3">
                    <button id="closeModal" class="px-4 py-2 bg-blue-500 text-white text-base font-medium rounded-md shadow-sm hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-300">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        }

        // Member details modal
        function viewMemberDetails(member) {
            const modal = document.getElementById('memberModal');
            const memberImage = document.getElementById('memberImage');
            
            // Set member details
            document.getElementById('memberName').textContent = member.name;
            document.getElementById('memberEmail').textContent = member.email;
            document.getElementById('memberPhone').textContent = member.phone || 'N/A';
            document.getElementById('memberAddress').textContent = member.address || 'No address provided';
            document.getElementById('memberStatus').textContent = member.status;
            document.getElementById('memberJoined').textContent = new Date(member.created_at).toLocaleDateString();

            // Set member image
            if (member.id_picture) {
                memberImage.innerHTML = `<img src="../uploads/members/${member.id_picture}" 
                                           class="h-32 w-32 rounded-full object-cover" 
                                           alt="Member ID Picture">`;
            } else {
                memberImage.innerHTML = '<i class="fas fa-user text-gray-400 text-4xl"></i>';
            }

            // Show modal
            modal.classList.remove('hidden');

            // Close modal
            document.getElementById('closeModal').onclick = function() {
                modal.classList.add('hidden');
            }

            // Close modal when clicking outside
            modal.onclick = function(e) {
                if (e.target === modal) {
                    modal.classList.add('hidden');
                }
            }
        }

        // Status filter functionality
        document.getElementById('statusFilter').addEventListener('change', function() {
            const status = this.value;
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                if (status === 'all') {
                    row.style.display = '';
                } else {
                    const statusCell = row.querySelector('td:nth-child(4) span');
                    if (statusCell.textContent.toLowerCase() === status) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                }
            });
        });

        // SweetAlert for success messages
        <?php if (isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: '<?php echo $_SESSION['success']; ?>',
                timer: 2000,
                showConfirmButton: false
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        // SweetAlert for error messages
        <?php if (isset($_SESSION['error'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: '<?php echo $_SESSION['error']; ?>',
                timer: 2000,
                showConfirmButton: false
            });
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </script>
</body>
</html> 