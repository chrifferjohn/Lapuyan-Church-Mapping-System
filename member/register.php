<?php
require_once '../config/database.php';
session_start();

// Check if already logged in
if (isset($_SESSION['member_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

// Fetch all churches for selection
$stmt = $pdo->query("SELECT id, name, type FROM churches ORDER BY name");
$churches = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $middle_name = trim($_POST['middle_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $church_id = $_POST['church_id'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate password match
    if ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM church_members WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Email already registered";
            } else {
                // Handle ID picture upload
                $id_picture = null;
                if (isset($_FILES['id_picture']) && $_FILES['id_picture']['error'] == 0) {
                    $allowed = ['jpg', 'jpeg', 'png'];
                    $filename = $_FILES['id_picture']['name'];
                    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if (in_array($ext, $allowed)) {
                        $new_filename = uniqid() . '.' . $ext;
                        $upload_path = '../uploads/members/' . $new_filename;
                        
                        // Create directory if it doesn't exist
                        if (!file_exists('../uploads/members')) {
                            mkdir('../uploads/members', 0777, true);
                        }
                        
                        if (move_uploaded_file($_FILES['id_picture']['tmp_name'], $upload_path)) {
                            $id_picture = $new_filename;
                        } else {
                            $error = "Error uploading ID picture";
                        }
                    } else {
                        $error = "Invalid file type. Only JPG, JPEG, and PNG are allowed";
                    }
                }
                
                if (!$error) {
                    // Insert new member
                    $stmt = $pdo->prepare("INSERT INTO church_members (church_id, name, email, password, phone, id_picture, status) 
                                         VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                    $full_name = $first_name . ' ' . ($middle_name ? $middle_name . ' ' : '') . $last_name;
                    $stmt->execute([
                        $church_id,
                        $full_name,
                        $email,
                        password_hash($password, PASSWORD_DEFAULT),
                        $phone,
                        $id_picture
                    ]);
                    
                    $_SESSION['success'] = "Registration successful! Please wait for admin approval.";
                    header("Location: login.php");
                    exit();
                }
            }
        } catch (PDOException $e) {
            // Show actual error for debugging
            $error = "Database Error: " . $e->getMessage();
            // Log the error for security
            error_log("Registration Error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Registration - Church Mapping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center py-12">
    <div class="max-w-2xl w-full mx-4">
        <div class="bg-white rounded-lg shadow-xl p-8">
            <div class="text-center mb-8">
                <a href="../index.php" class="inline-flex items-center space-x-2 text-blue-600">
                    <i class="fas fa-church text-3xl"></i>
                    <span class="font-bold text-2xl">Church Mapping</span>
                </a>
                <h2 class="mt-6 text-2xl font-bold text-gray-800">Member Registration</h2>
                <p class="mt-2 text-gray-600">Create your church member account</p>
            </div>

            <?php if ($error): ?>
                <div class="mb-4 p-4 rounded-lg bg-red-100 text-red-700">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="first_name">
                            First Name
                        </label>
                        <input type="text" name="first_name" id="first_name" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                            placeholder="Enter your first name">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="last_name">
                            Last Name
                        </label>
                        <input type="text" name="last_name" id="last_name" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                            placeholder="Enter your last name">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="middle_name">
                            Middle Name
                        </label>
                        <input type="text" name="middle_name" id="middle_name"
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                            placeholder="Enter your middle name">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="phone">
                            Contact Number
                        </label>
                        <input type="tel" name="phone" id="phone" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                            placeholder="Enter your contact number">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="email">
                            Email Address
                        </label>
                        <input type="email" name="email" id="email" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                            placeholder="Enter your email">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="church_id">
                            Select Church
                        </label>
                        <select name="church_id" id="church_id" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                            <option value="">Select a church</option>
                            <?php foreach ($churches as $church): ?>
                                <option value="<?php echo $church['id']; ?>">
                                    <?php echo htmlspecialchars($church['name'] . ' (' . $church['type'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="password">
                            Password
                        </label>
                        <input type="password" name="password" id="password" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                            placeholder="Enter your password">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="confirm_password">
                            Confirm Password
                        </label>
                        <input type="password" name="confirm_password" id="confirm_password" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                            placeholder="Confirm your password">
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="id_picture">
                        ID Picture
                    </label>
                    <input type="file" name="id_picture" id="id_picture" accept="image/*" required
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    <p class="mt-1 text-sm text-gray-500">Upload a clear photo of yourself (JPG, JPEG, or PNG)</p>
                </div>

                <button type="submit" 
                    class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                    Register
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-gray-600">
                    Already have an account? 
                    <a href="login.php" class="text-blue-600 hover:text-blue-800">Login here</a>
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