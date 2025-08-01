<?php
require_once '../config/database.php';

// Fetch churches from database
$stmt = $pdo->query("SELECT * FROM churches");
$churches = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $church_id = $_POST['church_id'];

    // Get church name from churches table
    $stmt = $pdo->prepare("SELECT name FROM churches WHERE id = ?");
    $stmt->execute([$church_id]);
    $church = $stmt->fetch();
    $church_name = $church['name'];

    $stmt = $pdo->prepare("INSERT INTO church_admins (name, email, password, church_name) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $email, $password, $church_name]);

    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Church Admin Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen">
    <!-- Navbar -->
    <nav class="bg-white shadow-md">
        <div class="max-w-6xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="../index.php" class="flex items-center space-x-2 text-blue-600">
                    <i class="fas fa-church text-2xl"></i>
                    <span class="font-bold text-xl">Church Mapping</span>
                </a>
            </div>
        </div>
    </nav>

    <!-- Registration Form -->
    <div class="flex items-center justify-center min-h-[calc(100vh-80px)] p-4">
        <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
            <div class="text-center mb-8">
                <i class="fas fa-user-plus text-4xl text-blue-600 mb-4"></i>
                <h2 class="text-2xl font-bold text-gray-800">Church Admin Registration</h2>
                <p class="text-gray-600 mt-2">Create your church admin account</p>
            </div>

            <form method="POST" action="" class="space-y-6">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="name">
                        <i class="fas fa-user text-blue-600 mr-2"></i>Full Name
                    </label>
                    <input type="text" name="name" id="name" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter your full name">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="email">
                        <i class="fas fa-envelope text-blue-600 mr-2"></i>Email Address
                    </label>
                    <input type="email" name="email" id="email" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Enter your email">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="password">
                        <i class="fas fa-lock text-blue-600 mr-2"></i>Password
                    </label>
                    <input type="password" name="password" id="password" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                        placeholder="Create a password">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="church_id">
                        <i class="fas fa-church text-blue-600 mr-2"></i>Select Your Church
                    </label>
                    <select name="church_id" id="church_id" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        <option value="">Select a church</option>
                        <?php foreach ($churches as $church): ?>
                            <option value="<?php echo $church['id']; ?>">
                                <?php echo htmlspecialchars($church['name']); ?> 
                                (<?php echo htmlspecialchars($church['type']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex items-center justify-between">
                    <button type="submit" 
                        class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition duration-200">
                        <i class="fas fa-user-plus mr-2"></i>Register as Admin
                    </button>
                </div>

                <div class="text-center mt-4">
                    <p class="text-gray-600">
                        Already have an account? 
                        <a href="login.php" class="text-blue-600 hover:text-blue-800 font-semibold">
                            Login here
                        </a>
                    </p>
                </div>
            </form>
        </div>
    </div>
</body>
</html> 