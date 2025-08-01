<?php
require_once __DIR__ . '/config/database.php';

// Handle login (simulate login on button click)
session_start();
if (isset($_POST['quick_login'])) {
    $_SESSION['logged_in'] = true;
    header('Location: view_all_churches.php');
    exit();
}

// Handle add church
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_church'])) {
    $name = $_POST['name'] ?? '';
    $type = $_POST['type'] ?? '';
    $address = $_POST['address'] ?? '';
    $contact = $_POST['contact'] ?? '';
    $email = $_POST['email'] ?? '';
    $total_members = $_POST['total_members'] ?? 0;
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';
    $stmt = $pdo->prepare('INSERT INTO churches (name, type, address, contact, email, total_members, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$name, $type, $address, $contact, $email, $total_members, $latitude, $longitude]);
    header('Location: view_all_churches.php');
    exit();
}

// Handle delete church
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare('DELETE FROM churches WHERE id = ?');
    $stmt->execute([$id]);
    header('Location: view_all_churches.php');
    exit();
}

$stmt = $pdo->query('SELECT id, name, type, address, contact, email, total_members FROM churches ORDER BY id ASC');
$churches = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Churches List</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #e0e7ff 0%, #f8fafc 100%); }
        .sidebar-gradient { background: linear-gradient(135deg, #1e293b 0%, #334155 100%); }
        .logo-shadow { box-shadow: 0 4px 24px 0 rgba(30,41,59,0.2); }
        .card-glass { background: rgba(255,255,255,0.85); backdrop-filter: blur(6px); }
        .btn-glass { background: rgba(59,130,246,0.9); color: #fff; transition: background 0.2s; }
        .btn-glass:hover { background: #2563eb; }
    </style>
</head>
<body class="min-h-screen">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <div class="w-72 sidebar-gradient text-white flex flex-col items-center py-8 px-4">
            <!-- Logo -->
            <div class="mb-6">
                <img src="/assets/images/LOGO.jpg" alt="Logo" class="w-28 h-28 rounded-full border-4 border-white logo-shadow mx-auto">
                <h2 class="text-2xl font-bold mt-4 text-center tracking-wide">Church Mapping</h2>
            </div>
            <!-- Login Form -->
            <form method="POST" class="w-full mb-8 flex flex-col items-center">
                <?php if (empty($_SESSION['logged_in'])): ?>
                    <button type="submit" name="quick_login" class="btn-glass px-6 py-2 rounded-lg font-semibold shadow-lg mt-2 w-full flex items-center justify-center">
                        <i class="fas fa-sign-in-alt mr-2"></i> Quick Login
                    </button>
                <?php else: ?>
                    <div class="text-green-300 font-semibold text-center mb-2">Logged in!</div>
                <?php endif; ?>
            </form>
            <!-- Navigation -->
            <nav class="w-full">
                <ul class="space-y-2">
                    <li>
                        <a href="view_all_churches.php" class="flex items-center p-3 bg-blue-700 rounded-lg font-semibold shadow hover:bg-blue-800 transition">
                            <i class="fas fa-church mr-3"></i> All Churches
                        </a>
                    </li>
                    <li>
                        <a href="#" class="flex items-center p-3 hover:bg-blue-700 rounded-lg font-semibold transition">
                            <i class="fas fa-map-marker-alt mr-3"></i> Map View
                        </a>
                    </li>
                    <li>
                        <a href="#" class="flex items-center p-3 hover:bg-blue-700 rounded-lg font-semibold transition">
                            <i class="fas fa-users mr-3"></i> Members
                        </a>
                    </li>
                    <li>
                        <a href="#" class="flex items-center p-3 hover:bg-blue-700 rounded-lg font-semibold transition">
                            <i class="fas fa-calendar-alt mr-3"></i> Events
                        </a>
                    </li>
                    <li>
                        <a href="#" class="flex items-center p-3 hover:bg-blue-700 rounded-lg font-semibold transition">
                            <i class="fas fa-cog mr-3"></i> Settings
                        </a>
                    </li>
                    <?php if (!empty($_SESSION['logged_in'])): ?>
                    <li>
                        <a href="logout.php" class="flex items-center p-3 bg-red-600 rounded-lg font-semibold shadow hover:bg-red-700 transition">
                            <i class="fas fa-sign-out-alt mr-3"></i> Logout
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        <!-- Main Content -->
        <div class="flex-1 p-10 flex flex-col items-center">
            <div class="w-full max-w-6xl">
                <h1 class="text-3xl font-extrabold mb-8 text-blue-900 text-center tracking-wide drop-shadow">All Churches in Database</h1>
                <!-- Add Church Form -->
                <div class="mb-10 card-glass p-8 rounded-2xl shadow-xl">
                    <h2 class="text-xl font-bold mb-4 text-blue-800">Add New Church</h2>
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <input type="hidden" name="add_church" value="1">
                        <input required name="name" placeholder="Name" class="border p-2 rounded-lg focus:ring-2 focus:ring-blue-400" />
                        <input required name="type" placeholder="Type" class="border p-2 rounded-lg focus:ring-2 focus:ring-blue-400" />
                        <input required name="address" placeholder="Address" class="border p-2 rounded-lg focus:ring-2 focus:ring-blue-400" />
                        <input required name="contact" placeholder="Contact" class="border p-2 rounded-lg focus:ring-2 focus:ring-blue-400" />
                        <input required name="email" placeholder="Email" class="border p-2 rounded-lg focus:ring-2 focus:ring-blue-400" />
                        <input required name="total_members" type="number" min="0" placeholder="Total Members" class="border p-2 rounded-lg focus:ring-2 focus:ring-blue-400" />
                        <input required name="latitude" placeholder="Latitude" class="border p-2 rounded-lg focus:ring-2 focus:ring-blue-400" />
                        <input required name="longitude" placeholder="Longitude" class="border p-2 rounded-lg focus:ring-2 focus:ring-blue-400" />
                        <button type="submit" class="btn-glass px-4 py-2 rounded-lg font-semibold shadow col-span-1 md:col-span-4 flex items-center justify-center">
                            <i class="fas fa-plus mr-2"></i>Add Church
                        </button>
                    </form>
                </div>
                <!-- Churches Table -->
                <div class="card-glass rounded-2xl shadow-xl overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-blue-100">
                                <tr>
                                    <th class="py-3 px-4 border-b text-left text-blue-900 font-bold">#</th>
                                    <th class="py-3 px-4 border-b text-left text-blue-900 font-bold">Name</th>
                                    <th class="py-3 px-4 border-b text-left text-blue-900 font-bold">Type</th>
                                    <th class="py-3 px-4 border-b text-left text-blue-900 font-bold">Address</th>
                                    <th class="py-3 px-4 border-b text-left text-blue-900 font-bold">Contact</th>
                                    <th class="py-3 px-4 border-b text-left text-blue-900 font-bold">Email</th>
                                    <th class="py-3 px-4 border-b text-center text-blue-900 font-bold">Total Members</th>
                                    <th class="py-3 px-4 border-b text-center text-blue-900 font-bold">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-blue-200">
                                <?php foreach ($churches as $index => $church): ?>
                                    <tr class="hover:bg-blue-50 transition">
                                        <td class="py-3 px-4 font-semibold text-blue-700"><?php echo $index + 1; ?></td>
                                        <td class="py-3 px-4"><?php echo htmlspecialchars($church['name']); ?></td>
                                        <td class="py-3 px-4"><?php echo htmlspecialchars($church['type']); ?></td>
                                        <td class="py-3 px-4"><?php echo htmlspecialchars($church['address']); ?></td>
                                        <td class="py-3 px-4"><?php echo htmlspecialchars($church['contact']); ?></td>
                                        <td class="py-3 px-4"><?php echo htmlspecialchars($church['email']); ?></td>
                                        <td class="py-3 px-4 text-center"><?php echo $church['total_members']; ?></td>
                                        <td class="py-3 px-4 text-center">
                                            <a href="?delete=<?php echo $church['id']; ?>" 
                                               onclick="return confirm('Are you sure you want to delete this church?')" 
                                               class="text-red-600 hover:text-red-800 text-lg">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 