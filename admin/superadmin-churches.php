<?php
require_once '../config/database.php';
session_start();

// Only allow superadmin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    header('Location: login.php');
    exit();
}

// Handle add, update, delete actions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = $_POST['name'];
            $type = $_POST['type'];
            $address = $_POST['address'];
            $contact = $_POST['contact'];
            $email = $_POST['email'];
            $website = $_POST['website'];
            $description = $_POST['description'];
            $stmt = $pdo->prepare("INSERT INTO churches (name, type, address, contact, email, website, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $type, $address, $contact, $email, $website, $description])) {
                $message = 'Church added successfully!';
            } else {
                $message = 'Failed to add church.';
            }
        } elseif ($_POST['action'] === 'update') {
            $id = $_POST['id'];
            $name = $_POST['name'];
            $type = $_POST['type'];
            $address = $_POST['address'];
            $contact = $_POST['contact'];
            $email = $_POST['email'];
            $website = $_POST['website'];
            $description = $_POST['description'];
            $stmt = $pdo->prepare("UPDATE churches SET name=?, type=?, address=?, contact=?, email=?, website=?, description=? WHERE id=?");
            if ($stmt->execute([$name, $type, $address, $contact, $email, $website, $description, $id])) {
                $message = 'Church updated successfully!';
            } else {
                $message = 'Failed to update church.';
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM churches WHERE id=?");
            if ($stmt->execute([$id])) {
                $message = 'Church deleted successfully!';
            } else {
                $message = 'Failed to delete church.';
            }
        }
    }
}

// Fetch all churches
$stmt = $pdo->query("SELECT * FROM churches ORDER BY name ASC");
$churches = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin - Manage Churches</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="max-w-4xl mx-auto py-10">
        <h1 class="text-3xl font-bold mb-6 text-center text-blue-700">Manage Churches (Super Admin)</h1>
        <?php if ($message): ?>
            <div class="mb-4 p-3 rounded bg-green-100 text-green-800"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <!-- Add Church Form -->
        <div class="bg-white rounded shadow p-6 mb-8">
            <h2 class="text-xl font-semibold mb-4">Add New Church</h2>
            <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <input type="hidden" name="action" value="add">
                <input type="text" name="name" placeholder="Church Name" required class="border rounded px-3 py-2">
                <input type="text" name="type" placeholder="Type" required class="border rounded px-3 py-2">
                <input type="text" name="address" placeholder="Address" required class="border rounded px-3 py-2">
                <input type="text" name="contact" placeholder="Contact" required class="border rounded px-3 py-2">
                <input type="email" name="email" placeholder="Email" required class="border rounded px-3 py-2">
                <input type="text" name="website" placeholder="Website" class="border rounded px-3 py-2">
                <textarea name="description" placeholder="Description" class="border rounded px-3 py-2 md:col-span-2"></textarea>
                <button type="submit" class="bg-blue-600 text-white rounded px-4 py-2 mt-2 md:col-span-2">Add Church</button>
            </form>
        </div>
        <!-- Churches List -->
        <div class="bg-white rounded shadow p-6">
            <h2 class="text-xl font-semibold mb-4">All Churches</h2>
            <table class="min-w-full table-auto border">
                <thead>
                    <tr class="bg-gray-200">
                        <th class="px-2 py-1 border">Name</th>
                        <th class="px-2 py-1 border">Type</th>
                        <th class="px-2 py-1 border">Address</th>
                        <th class="px-2 py-1 border">Contact</th>
                        <th class="px-2 py-1 border">Email</th>
                        <th class="px-2 py-1 border">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($churches as $church): ?>
                    <tr>
                        <form method="POST">
                            <input type="hidden" name="id" value="<?php echo $church['id']; ?>">
                            <td class="border px-2 py-1"><input type="text" name="name" value="<?php echo htmlspecialchars($church['name']); ?>" class="w-full border rounded px-2 py-1"></td>
                            <td class="border px-2 py-1"><input type="text" name="type" value="<?php echo htmlspecialchars($church['type']); ?>" class="w-full border rounded px-2 py-1"></td>
                            <td class="border px-2 py-1"><input type="text" name="address" value="<?php echo htmlspecialchars($church['address']); ?>" class="w-full border rounded px-2 py-1"></td>
                            <td class="border px-2 py-1"><input type="text" name="contact" value="<?php echo htmlspecialchars($church['contact']); ?>" class="w-full border rounded px-2 py-1"></td>
                            <td class="border px-2 py-1"><input type="email" name="email" value="<?php echo htmlspecialchars($church['email']); ?>" class="w-full border rounded px-2 py-1"></td>
                            <td class="border px-2 py-1 flex flex-col gap-1">
                                <input type="hidden" name="website" value="<?php echo htmlspecialchars($church['website']); ?>">
                                <input type="hidden" name="description" value="<?php echo htmlspecialchars($church['description']); ?>">
                                <button type="submit" name="action" value="update" class="bg-green-500 text-white rounded px-2 py-1 mb-1">Update</button>
                                <button type="submit" name="action" value="delete" class="bg-red-500 text-white rounded px-2 py-1" onclick="return confirm('Delete this church?')">Delete</button>
                            </td>
                        </form>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html> 