<?php
require_once '../config/database.php';
session_start();

// Check if already logged in
if (isset($_SESSION['member_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    try {
        $stmt = $pdo->prepare("SELECT m.*, c.name as church_name FROM church_members m 
                              JOIN churches c ON m.church_id = c.id 
                              WHERE m.email = ?");
        $stmt->execute([$email]);
        $member = $stmt->fetch();
        
        if ($member && password_verify($password, $member['password'])) {
            // Check member status
            if ($member['status'] === 'pending') {
                $error = "Your account is pending approval. Please wait for admin approval.";
            } elseif ($member['status'] === 'rejected') {
                $error = "Your account has been rejected. Please contact the church admin.";
            } else {
                // Update last login
                $stmt = $pdo->prepare("UPDATE church_members SET last_login = NOW() WHERE id = ?");
                $stmt->execute([$member['id']]);
                
                $_SESSION['member_id'] = $member['id'];
                $_SESSION['member_name'] = $member['name'];
                $_SESSION['church_id'] = $member['church_id'];
                $_SESSION['church_name'] = $member['church_name'];
                
                header("Location: dashboard.php");
                exit();
            }
        } else {
            $error = "Invalid email or password";
        }
    } catch (PDOException $e) {
        $error = "Error: Please try again later";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Login - Church Mapping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full mx-4">
        <div class="bg-white rounded-lg shadow-xl p-8">
            <div class="text-center mb-8">
                <a href="../index.php" class="inline-flex items-center space-x-2 text-blue-600">
                    <i class="fas fa-church text-3xl"></i>
                    <span class="font-bold text-2xl">Church Mapping</span>
                </a>
                <h2 class="mt-6 text-2xl font-bold text-gray-800">Member Login</h2>
                <p class="mt-2 text-gray-600">Sign in to access your church dashboard</p>
            </div>

            <?php if ($error): ?>
                <div class="mb-4 p-4 rounded-lg bg-red-100 text-red-700">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="email">
                        Email Address
                    </label>
                    <input type="email" name="email" id="email" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter your email">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="password">
                        Password
                    </label>
                    <input type="password" name="password" id="password" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter your password">
                </div>

                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input type="checkbox" id="remember" name="remember" class="mr-2">
                        <label for="remember" class="text-sm text-gray-600">Remember me</label>
                    </div>
                    <a href="forgot-password.php" class="text-sm text-blue-600 hover:text-blue-800">
                        Forgot Password?
                    </a>
                </div>

                <button type="submit" 
                    class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                    Sign In
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-gray-600">
                    Don't have an account? 
                    <a href="register.php" class="text-blue-600 hover:text-blue-800">Register here</a>
                </p>
            </div>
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
</body>
</html> 