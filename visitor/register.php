<?php
session_start();
require_once '../config/database.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    $contact = isset($_POST['contact']) ? trim($_POST['contact']) : '';
    
    // Only check password confirmation if confirm_password field was provided
    if (!empty($confirm) && $password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM visitors WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO visitors (name, email, password, contact, created_at) VALUES (?, ?, ?, ?, NOW())');
            $stmt->execute([$name, $email, $hash, $contact]);
            $_SESSION['visitor_id'] = $pdo->lastInsertId();
            $_SESSION['visitor_name'] = $name;
            header('Location: ../index.php?visitor_registered=1');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Visitor Registration</title>
    <link rel="stylesheet" href="https://cdn.tailwindcss.com">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <form method="POST" class="bg-white p-8 rounded shadow-md w-full max-w-sm">
        <h2 class="text-2xl font-bold mb-6 text-center">Visitor Registration</h2>
        <?php if ($error): ?>
            <div class="bg-red-100 text-red-700 px-4 py-2 rounded mb-4"><?php echo $error; ?></div>
        <?php endif; ?>
        <div class="mb-4">
            <label class="block mb-1 font-semibold">Full Name</label>
            <input type="text" name="name" class="w-full border px-3 py-2 rounded" required>
        </div>
        <div class="mb-4">
            <label class="block mb-1 font-semibold">Email</label>
            <input type="email" name="email" class="w-full border px-3 py-2 rounded" required>
        </div>
        <div class="mb-4">
            <label class="block mb-1 font-semibold">Contact Number (optional)</label>
            <input type="text" name="contact" class="w-full border px-3 py-2 rounded">
        </div>
        <div class="mb-4">
            <label class="block mb-1 font-semibold">Password</label>
            <input type="password" name="password" class="w-full border px-3 py-2 rounded" required>
        </div>
        <div class="mb-6">
            <label class="block mb-1 font-semibold">Confirm Password</label>
            <input type="password" name="confirm_password" class="w-full border px-3 py-2 rounded" required>
        </div>
        <button type="submit" class="w-full bg-green-600 text-white py-2 rounded font-semibold">Register</button>
        <p class="mt-4 text-center text-sm">Already have an account? <a href="login.php" class="text-blue-600 underline">Login here</a></p>
    </form>
</body>
</html> 