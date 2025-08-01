<?php
require_once 'config/database.php';
session_start();

$error = '';
$success = '';

// Fetch churches for registration
$stmt = $pdo->query("SELECT * FROM churches");
$churches = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['user_type']) && isset($_POST['login_email']) && isset($_POST['login_password'])) {
        $user_type = $_POST['user_type'];
        $email = $_POST['login_email'];
        $password = $_POST['login_password'];

        if ($user_type === 'admin') {
            $stmt = $pdo->prepare("SELECT * FROM church_admins WHERE email = ?");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['church_name'] = $admin['church_name'];
                header("Location: admin/dashboard.php");
                exit();
            } else {
                $error = "Invalid email or password for admin account";
            }
        } elseif ($user_type === 'member') {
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
                        
                        header("Location: member/dashboard.php");
                        exit();
                    }
                } else {
                    $error = "Invalid email or password for member account";
                }
            } catch (PDOException $e) {
                $error = "Error: Please try again later";
            }
        } elseif ($user_type === 'visitor') {
            try {
                $stmt = $pdo->prepare('SELECT * FROM visitors WHERE email = ?');
                $stmt->execute([$email]);
                $visitor = $stmt->fetch();
                
                if ($visitor && password_verify($password, $visitor['password'])) {
                    $_SESSION['visitor_id'] = $visitor['id'];
                    $_SESSION['visitor_name'] = $visitor['name'];
                    header('Location: visitor/visitor-map.php');
                    exit();
                } else {
                    $error = "Invalid email or password for visitor account";
                }
            } catch (PDOException $e) {
                $error = "Database Error: Please try again later";
                error_log("Visitor Login Error: " . $e->getMessage());
            }
        } else {
            $error = "Please select a valid user type";
        }
    } elseif (isset($_POST['register_user_type']) && isset($_POST['register_user_type'])) {
        $register_user_type = $_POST['register_user_type'];
        
        if ($register_user_type === 'admin') {
            $name = $_POST['admin_name'];
            $email = $_POST['admin_email'];
            $password = password_hash($_POST['admin_password'], PASSWORD_DEFAULT);
            $church_id = $_POST['admin_church_id'];

            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM church_admins WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Email already registered";
            } else {
                // Get church name from churches table
                $stmt = $pdo->prepare("SELECT name FROM churches WHERE id = ?");
                $stmt->execute([$church_id]);
                $church = $stmt->fetch();
                $church_name = $church['name'];

                $stmt = $pdo->prepare("INSERT INTO church_admins (name, email, password, church_name) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $password, $church_name]);

                $success = "Registration successful! You can now login.";
            }
        } elseif ($register_user_type === 'member') {
            $first_name = trim($_POST['member_first_name']);
            $last_name = trim($_POST['member_last_name']);
            $middle_name = trim($_POST['member_middle_name']);
            $email = trim($_POST['member_email']);
            $phone = trim($_POST['member_phone']);
            $church_id = $_POST['member_church_id'];
            $password = $_POST['member_password'];
            $confirm_password = $_POST['member_confirm_password'];
            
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
                        if (isset($_FILES['member_id_picture']) && $_FILES['member_id_picture']['error'] == 0) {
                            $allowed = ['jpg', 'jpeg', 'png'];
                            $filename = $_FILES['member_id_picture']['name'];
                            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                            
                            if (in_array($ext, $allowed)) {
                                $new_filename = uniqid() . '.' . $ext;
                                $upload_path = 'uploads/members/' . $new_filename;
                                
                                // Create directory if it doesn't exist
                                if (!file_exists('uploads/members')) {
                                    mkdir('uploads/members', 0777, true);
                                }
                                
                                if (move_uploaded_file($_FILES['member_id_picture']['tmp_name'], $upload_path)) {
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
                            
                            $success = "Registration successful! Please wait for admin approval.";
                        }
                    }
                } catch (PDOException $e) {
                    $error = "Database Error: Please try again later";
                    error_log("Member Registration Error: " . $e->getMessage());
                }
            }
        } elseif ($register_user_type === 'visitor') {
            $name = trim($_POST['visitor_name']);
            $email = trim($_POST['visitor_email']);
            $contact = trim($_POST['visitor_contact']);
            $password = $_POST['visitor_password'];
            $confirm_password = $_POST['visitor_confirm_password'];
            
            // Validate password match
            if ($password !== $confirm_password) {
                $error = "Passwords do not match";
            } else {
                try {
                    // Check if email already exists
                    $stmt = $pdo->prepare("SELECT id FROM visitors WHERE email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        $error = "Email already registered";
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO visitors (name, email, contact, password) VALUES (?, ?, ?, ?)");
                        $stmt->execute([
                            $name,
                            $email,
                            $contact,
                            password_hash($password, PASSWORD_DEFAULT)
                        ]);
                        
                        $success = "Registration successful! You can now login.";
                    }
                } catch (PDOException $e) {
                    $error = "Database Error: Please try again later";
                    error_log("Visitor Registration Error: " . $e->getMessage());
                }
            }
        } else {
            $error = "Please select a valid user type for registration";
        }
    } elseif (isset($_POST['admin_login'])) {
        $email = $_POST['email'];
        $password = $_POST['password'];

        $stmt = $pdo->prepare("SELECT * FROM church_admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['church_name'] = $admin['church_name'];
            header("Location: admin/dashboard.php");
            exit();
        } else {
            $error = "Invalid email or password";
        }
    } elseif (isset($_POST['admin_register'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $church_id = $_POST['church_id'];

        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM church_admins WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email already registered";
        } else {
            // Get church name from churches table
            $stmt = $pdo->prepare("SELECT name FROM churches WHERE id = ?");
            $stmt->execute([$church_id]);
            $church = $stmt->fetch();
            $church_name = $church['name'];

            $stmt = $pdo->prepare("INSERT INTO church_admins (name, email, password, church_name) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $password, $church_name]);

            $success = "Registration successful! You can now login.";
        }
    } elseif (isset($_POST['member_login'])) {
        $email = $_POST['member_email'];
        $password = $_POST['member_password'];
        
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
                    
                    header("Location: member/dashboard.php");
                    exit();
                }
            } else {
                $error = "Invalid email or password";
            }
        } catch (PDOException $e) {
            $error = "Error: Please try again later";
        }
    } elseif (isset($_POST['member_register'])) {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $middle_name = trim($_POST['middle_name']);
        $email = trim($_POST['member_email']);
        $phone = trim($_POST['phone']);
        $church_id = $_POST['member_church_id'];
        $password = $_POST['member_password'];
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
                            $upload_path = 'uploads/members/' . $new_filename;
                            
                            // Create directory if it doesn't exist
                            if (!file_exists('uploads/members')) {
                                mkdir('uploads/members', 0777, true);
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
                        
                        $success = "Registration successful! Please wait for admin approval.";
                    }
                }
            } catch (PDOException $e) {
                $error = "Database Error: Please try again later";
                error_log("Member Registration Error: " . $e->getMessage());
            }
        }
    } elseif (isset($_POST['visitor_login'])) {
        $email = trim($_POST['visitor_email']);
        $password = $_POST['visitor_password'];
        
        try {
            $stmt = $pdo->prepare('SELECT * FROM visitors WHERE email = ?');
            $stmt->execute([$email]);
            $visitor = $stmt->fetch();
            
            if ($visitor && password_verify($password, $visitor['password'])) {
                $_SESSION['visitor_id'] = $visitor['id'];
                $_SESSION['visitor_name'] = $visitor['name'];
                header('Location: visitor/visitor-map.php');
                exit();
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            $error = "Database Error: Please try again later";
            error_log("Visitor Login Error: " . $e->getMessage());
        }
    }
}

if (isset($_GET['login_required'])) {
    echo '<div class="bg-yellow-100 border border-yellow-400 text-yellow-800 px-4 py-3 rounded-lg mt-24 max-w-xl mx-auto text-center text-sm font-semibold">Please login or register to access the Visitor Map.</div>';
}

if (isset($_GET['visitor_registered'])) {
    echo '<div class="bg-green-100 border border-green-400 text-green-800 px-4 py-3 rounded-lg mt-24 max-w-xl mx-auto text-center text-sm font-semibold">Registration successful! Please login as a visitor.</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Church Mapping System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/homepage.css">
    
    <style>
        /* Enhanced Glass Effect */
        .glass-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* Enhanced Animations */
        .animate-fadeInDown {
            animation: fadeInDown 1s ease-out;
        }

        .animate-fadeInUp {
            animation: fadeInUp 1s ease-out 0.3s both;
        }

        .animate-fadeInUpDelay {
            animation: fadeInUp 1s ease-out 0.6s both;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Enhanced Button Hover Effects */
        .btn-custom {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .btn-custom::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            transition: left 0.5s;
        }

        .btn-custom:hover::before {
            left: 100%;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        /* Enhanced Navbar */
        .navbar-link {
            position: relative;
            transition: all 0.3s ease;
        }

        .navbar-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -5px;
            left: 50%;
            background: #4ade80;
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .navbar-link:hover::after {
            width: 100%;
        }

        /* Responsive Typography */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem !important;
                line-height: 1.1;
            }
            
            .hero-subtitle {
                font-size: 1rem !important;
            }
        }

        @media (max-width: 640px) {
            .hero-title {
                font-size: 2rem !important;
            }
        }

        /* Enhanced Logo Animation */
        .logo-pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        /* Enhanced Footer */
        .footer-enhanced {
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        /* Button visibility transitions */
        .btn-hidden {
            display: none;
            opacity: 0;
            transform: translateY(20px);
        }

        .btn-visible {
            display: flex;
            opacity: 1;
            transform: translateY(0);
            transition: all 0.5s ease;
        }

        /* Login Form Styles */
        .login-form {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .form-input {
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .form-input:focus {
            background: rgba(255, 255, 255, 1);
            border-color: #2196F3;
            box-shadow: 0 0 0 3px rgba(33, 150, 243, 0.1);
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal-content {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            padding: 2rem;
            width: auto;
            min-width: 300px;
            max-width: 90vw;
            transform: scale(0.7) translateY(-50px);
            transition: all 0.3s ease;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }

        .modal-overlay.active .modal-content {
            transform: scale(1) translateY(0);
        }

        /* Login Modal Side Positioning */
        .login-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            padding-left: 10%;
        }

        .login-modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .login-modal-content {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            padding: 2rem;
            width: auto;
            min-width: 350px;
            max-width: 400px;
            transform: scale(0.7) translateX(-50px);
            transition: all 0.3s ease;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }

        .login-modal-overlay.active .login-modal-content {
            transform: scale(1) translateX(0);
        }

        /* Register Modal Side Positioning */
        .register-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            padding-right: 10%;
        }

        .register-modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .register-modal-content {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            padding: 2rem;
            width: auto;
            min-width: 350px;
            max-width: 400px;
            transform: scale(0.7) translateX(50px);
            transition: all 0.3s ease;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }

        .register-modal-overlay.active .register-modal-content {
            transform: scale(1) translateX(0);
        }

        /* Responsive behavior for mobile */
        @media (max-width: 768px) {
            .login-modal-overlay {
                justify-content: center;
                padding-left: 0;
            }
            
            .login-modal-content {
                min-width: 90vw;
                max-width: 90vw;
                transform: scale(0.7) translateY(-50px);
            }
            
            .login-modal-overlay.active .login-modal-content {
                transform: scale(1) translateY(0);
            }

            .register-modal-overlay {
                justify-content: center;
                padding-right: 0;
            }
            
            .register-modal-content {
                min-width: 90vw;
                max-width: 90vw;
                transform: scale(0.7) translateY(-50px);
            }
            
            .register-modal-overlay.active .register-modal-content {
                transform: scale(1) translateY(0);
            }
        }

        .modal-close {
            position: absolute;
            top: 15px;
            right: 20px;
            background: rgba(0, 0, 0, 0.1);
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #666;
        }

        .modal-close:hover {
            background: rgba(0, 0, 0, 0.2);
            color: #333;
            transform: rotate(90deg);
        }

        /* Success message styles */
        .success-message {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: #166534;
        }

        /* Swipe Panel Enhanced Styles */
        #mainContainer {
            position: relative;
            overflow: visible;
            min-height: 600px;
            align-items: flex-start;
        }

        #leftPanel, #rightPanel {
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        #centerPanel {
            position: relative;
            z-index: 1;
        }

        /* Mobile optimizations for swipe */
        @media (max-width: 768px) {
            #leftPanel .glass-card, 
            #rightPanel .glass-card {
                max-width: 90vw;
                margin: 0 auto;
                padding: 1.5rem;
            }
        }

        /* Touch feedback */
        .swipe-area {
            cursor: grab;
        }

        .swipe-area:active {
            cursor: grabbing;
        }
    </style>
</head>

<body class="relative min-h-screen bg-cover bg-center bg-fixed" style="background-image: url('');">
    <!-- Enhanced Navbar -->
    <nav class="fixed top-0 left-0 w-full z-20 bg-[rgba(30,30,60,0.55)] backdrop-blur-md shadow-lg border-b border-green-300/20">
        <div class="max-w-7xl mx-auto">
            <div class="flex items-center justify-between px-6 py-4">
                <!-- Logo Section -->
                <a href="#" class="flex items-center gap-4 text-white font-bold text-xl group">
                    <div class="relative">
                        <img src="assets/images/LOGO.jpg" 
                             alt="Lapuyan Logo" 
                             class="h-12 w-12 rounded-full shadow-lg border-2 border-white bg-white p-1 transition-transform duration-300 group-hover:scale-110 logo-pulse" />
                    </div>
                    <div class="flex flex-col leading-tight">
                        <span class="text-2xl font-extrabold tracking-wide text-white drop-shadow-lg">
                            LAPUYAN
                        </span>
                        <span class="text-xs font-medium tracking-widest text-green-300">
                            Church Mapping
                        </span>
                    </div>
                </a>

              

                <!-- Mobile Menu Button -->
                <button class="md:hidden text-white hover:text-green-400 transition-colors">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
    </nav>

    <!-- Enhanced Overlay -->
    <div class="fixed inset-0 bg-gradient-to-br from-[rgba(30,30,60,0.7)] to-[rgba(0,0,0,0.5)] -z-10"></div>

    <!-- Enhanced Hero Section with Swipe Modals -->
    <main class="flex flex-col items-center justify-center min-h-screen pt-32 pb-16 px-4 relative overflow-hidden">
        <div class="container mx-auto max-w-7xl relative">
            <!-- Main Content Container with Swipe Functionality -->
            <div class="relative w-full flex items-center justify-center transition-all duration-500 ease-in-out" id="mainContainer">
                
                <!-- Left Swipe Panel (Login) -->
                <div id="leftPanel" class="flex-shrink-0 w-80 opacity-0 transform -translate-x-8 transition-all duration-500 ease-in-out pointer-events-none" style="margin-right: -320px;">
                    <div class="relative overflow-hidden rounded-3xl">
                        <!-- Login Type Selection Card -->
                        <div id="loginTypeCard" class="glass-card w-full rounded-3xl shadow-2xl p-8 flex flex-col items-center border border-blue-200/30 transition-transform duration-500 ease-in-out">
                            <div class="text-center mb-6">
                                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-blue-600 to-purple-600 rounded-full mb-4">
                                    <i class="fas fa-sign-in-alt text-2xl text-white"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-white mb-2">Choose Login Type</h3>
                                <p class="text-gray-200">Select your account type to continue</p>
                            </div>
                            
                            <div class="space-y-4 w-full">
                                <button onclick="showAdminLoginCard()" 
                                        class="btn-custom w-full px-6 py-4 rounded-xl font-semibold flex items-center justify-center gap-3 shadow-lg transition-all duration-300 hover:scale-105" 
                                        style="background: linear-gradient(45deg, #2196F3, #6dd5ed); color: #fff;">
                                    <i class="fas fa-user-shield text-xl"></i>
                                    <div class="text-left">
                                        <div class="font-bold">Church Admin</div>
                                        <div class="text-sm opacity-90">Manage your church</div>
                                    </div>
                                </button>
                                
                                <button onclick="showMemberLoginCard()" 
                                        class="btn-custom w-full px-6 py-4 rounded-xl font-semibold flex items-center justify-center gap-3 shadow-lg transition-all duration-300 hover:scale-105" 
                                        style="background: linear-gradient(45deg,rgb(75, 11, 223),rgb(81, 13, 238)); color: #fff;">
                                    <i class="fas fa-users text-xl"></i>
                                    <div class="text-left">
                                        <div class="font-bold">Church Member</div>
                                        <div class="text-sm opacity-90">Access member features</div>
                                    </div>
                                </button>

                                <button onclick="showVisitorLoginCard()" 
                                        class="btn-custom w-full px-6 py-4 rounded-xl font-semibold flex items-center justify-center gap-3 shadow-lg transition-all duration-300 hover:scale-105" 
                                        style="background: linear-gradient(45deg, #43e97b 0%, #38f9d7 100%); color: #fff;">
                                    <i class="fas fa-map-marker-alt text-xl"></i>
                                    <div class="text-left">
                                        <div class="font-bold">Visitor</div>
                                        <div class="text-sm opacity-90">Explore church locations</div>
                                    </div>
                                </button>
                            </div>
                            
                            <button onclick="hideSwipePanel()" class="mt-6 text-white/70 hover:text-white transition-colors">
                                <i class="fas fa-arrow-right mr-2"></i>Back to Home
                            </button>
                        </div>

                        <!-- Admin Login Card -->
                        <div id="adminLoginCard" class="glass-card w-full rounded-3xl shadow-2xl p-8 flex flex-col items-center border border-blue-200/30 absolute top-0 left-0 transform translate-x-full transition-transform duration-500 ease-in-out">
                            <div class="text-center mb-6">
                                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-blue-600 to-blue-700 rounded-full mb-4">
                                    <i class="fas fa-user-shield text-2xl text-white"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-white mb-2">Church Admin Login</h3>
                                <p class="text-gray-200">Sign in to your admin account</p>
                            </div>

                            <form method="POST" action="" class="space-y-4 w-full">
                                <input type="hidden" name="admin_login" value="1">
                                
                                <div>
                                    <label class="block text-gray-200 text-sm font-semibold mb-2">
                                        <i class="fas fa-envelope text-blue-400 mr-2"></i>Email Address
                                    </label>
                                    <input type="email" name="email" required
                                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Enter your email">
                                </div>

                                <div>
                                    <label class="block text-gray-200 text-sm font-semibold mb-2">
                                        <i class="fas fa-lock text-blue-400 mr-2"></i>Password
                                    </label>
                                    <input type="password" name="password" required
                                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Enter your password">
                                </div>

                                <button type="submit" 
                                    class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-blue-800 transition duration-200 font-semibold">
                                    <i class="fas fa-sign-in-alt mr-2"></i>Login
                                </button>
                            </form>

                            <button onclick="backToLoginType()" class="mt-4 text-white/70 hover:text-white transition-colors">
                                <i class="fas fa-arrow-left mr-2"></i>Back to Login Types
                            </button>
                        </div>

                        <!-- Member Login Card -->
                        <div id="memberLoginCard" class="glass-card w-full rounded-3xl shadow-2xl p-8 flex flex-col items-center border border-blue-200/30 absolute top-0 left-0 transform translate-x-full transition-transform duration-500 ease-in-out">
                            <div class="text-center mb-6">
                                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-blue-600 to-purple-600 rounded-full mb-4">
                                    <i class="fas fa-users text-2xl text-white"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-white mb-2">Member Login</h3>
                                <p class="text-gray-200">Sign in to access your church dashboard</p>
                            </div>

                            <form method="POST" action="" class="space-y-4 w-full">
                                <input type="hidden" name="member_login" value="1">
                                
                                <div>
                                    <label class="block text-gray-200 text-sm font-semibold mb-2">
                                        <i class="fas fa-envelope text-blue-400 mr-2"></i>Email Address
                                    </label>
                                    <input type="email" name="member_email" required
                                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Enter your email">
                                </div>

                                <div>
                                    <label class="block text-gray-200 text-sm font-semibold mb-2">
                                        <i class="fas fa-lock text-blue-400 mr-2"></i>Password
                                    </label>
                                    <input type="password" name="member_password" required
                                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Enter your password">
                                </div>

                                <button type="submit" 
                                    class="w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-purple-700 transition duration-200 font-semibold">
                                    <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                                </button>
                            </form>

                            <button onclick="backToLoginType()" class="mt-4 text-white/70 hover:text-white transition-colors">
                                <i class="fas fa-arrow-left mr-2"></i>Back to Login Types
                            </button>
                        </div>

                        <!-- Visitor Login Card -->
                        <div id="visitorLoginCard" class="glass-card w-full rounded-3xl shadow-2xl p-8 flex flex-col items-center border border-green-200/30 absolute top-0 left-0 transform translate-x-full transition-transform duration-500 ease-in-out">
                            <div class="text-center mb-6">
                                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-blue-400 to-blue-600 rounded-full mb-4">
                                    <i class="fas fa-user text-2xl text-white"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-white mb-2">Visitor Login</h3>
                                <p class="text-gray-200">Sign in as a visitor</p>
                            </div>

                            <form method="POST" action="" class="space-y-4 w-full">
                                <input type="hidden" name="visitor_login" value="1">
                                
                                <div>
                                    <label class="block text-gray-200 text-sm font-semibold mb-2">
                                        <i class="fas fa-envelope text-blue-400 mr-2"></i>Email Address
                                    </label>
                                    <input type="email" name="visitor_email" required
                                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Enter your email">
                                </div>

                                <div>
                                    <label class="block text-gray-200 text-sm font-semibold mb-2">
                                        <i class="fas fa-lock text-blue-400 mr-2"></i>Password
                                    </label>
                                    <input type="password" name="visitor_password" required
                                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Enter your password">
                                </div>

                                <button type="submit" 
                                    class="w-full bg-gradient-to-r from-blue-400 to-blue-600 text-white py-3 px-4 rounded-lg hover:from-blue-600 hover:to-blue-800 transition duration-200 font-semibold">
                                    <i class="fas fa-sign-in-alt mr-2"></i>Login
                                </button>
                            </form>

                            <button onclick="backToLoginType()" class="mt-4 text-white/70 hover:text-white transition-colors">
                                <i class="fas fa-arrow-left mr-2"></i>Back to Login Types
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Center Panel (Main Welcome) -->
                <div id="centerPanel" class="glass-card max-w-2xl w-full mx-auto rounded-3xl shadow-2xl p-8 md:p-12 lg:p-16 flex flex-col items-center border border-green-200/30 flex-shrink-0">
                
                <!-- Logo Section -->
                <div class="mb-8 text-center animate-fadeInDown">
                    <div class="relative inline-block">
                        <img src="assets/images/LOGO.jpg" 
                             alt="Lapuyan Logo" 
                             class="h-24 w-24 mx-auto rounded-full shadow-xl border-4 border-white bg-white p-2 mb-4 transition-transform duration-500 hover:scale-110" />
                        <div class="absolute inset-0 rounded-full bg-gradient-to-r from-green-400/20 to-blue-400/20 animate-pulse"></div>
                    </div>
                </div>

                <!-- Title Section -->
                <div class="text-center mb-10">
                    <h1 class="hero-title text-4xl md:text-5xl lg:text-6xl font-extrabold bg-gradient-to-r from-green-300 via-white to-green-400 bg-clip-text text-transparent mb-6 animate-fadeInUp tracking-tight drop-shadow-lg leading-tight">
                        Welcome to Lapuyan Church Mapping System
                    </h1>
                    
                    <p class="hero-subtitle text-gray-100 text-center animate-fadeInUpDelay text-lg md:text-xl font-medium max-w-2xl mx-auto leading-relaxed">
                        Find churches near you and connect with your community in Lapuyan, Zamboanga del Sur.
                    </p>
                </div>

                <!-- Enhanced Button Section -->
                <div class="flex flex-col items-center w-full max-w-lg gap-6 animate-fadeInUpDelay">
                        <!-- Main Login Button -->
                    <div class="w-full flex justify-center">
                            <button onclick="showLoginForm()" 
                                class="btn-custom text-lg py-4 px-8 rounded-full font-semibold flex items-center justify-center gap-3 shadow-xl transition-all duration-300 hover:scale-105" 
                                style="background: linear-gradient(45deg, #667eea 0%, #764ba2 100%); color: #fff;">
                            <i class="fas fa-sign-in-alt text-xl"></i>
                            <span>Login</span>
                        </button>
                    </div>

                        <!-- Main Register Button -->
                        <div class="w-full flex justify-center">
                            <button onclick="showRegisterForm()" 
                                    class="btn-custom text-lg py-4 px-8 rounded-full font-semibold flex items-center justify-center gap-3 shadow-xl transition-all duration-300 hover:scale-105" 
                                    style="background: linear-gradient(45deg, #43e97b 0%, #38f9d7 100%); color: #fff;">
                                <i class="fas fa-user-plus text-xl"></i>
                                <span>Register</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right Swipe Panel (Register) -->
                <div id="rightPanel" class="flex-shrink-0 w-80 opacity-0 transform translate-x-8 transition-all duration-500 ease-in-out pointer-events-none" style="margin-left: -320px;">
                    <div class="relative overflow-hidden rounded-3xl">
                        <!-- Register Type Selection Card -->
                        <div id="registerTypeCard" class="glass-card w-full rounded-3xl shadow-2xl p-8 flex flex-col items-center border border-green-200/30 transition-transform duration-500 ease-in-out">
                            <div class="text-center mb-6">
                                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-green-600 to-blue-600 rounded-full mb-4">
                                    <i class="fas fa-user-plus text-2xl text-white"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-white mb-2">Choose Registration Type</h3>
                                <p class="text-gray-200">Select your account type to create an account</p>
                            </div>

                            <div class="space-y-4 w-full">
                                <button onclick="showAdminRegisterCard()" 
                                        class="btn-custom w-full px-6 py-4 rounded-xl font-semibold flex items-center justify-center gap-3 shadow-lg transition-all duration-300 hover:scale-105" 
                                    style="background: linear-gradient(45deg, #2196F3, #6dd5ed); color: #fff;">
                                    <i class="fas fa-user-shield text-xl"></i>
                                    <div class="text-left">
                                        <div class="font-bold">Church Admin</div>
                                        <div class="text-sm opacity-90">Manage a church</div>
                                    </div>
                            </button>
                            
                                <button onclick="showMemberRegisterCard()" 
                                        class="btn-custom w-full px-6 py-4 rounded-xl font-semibold flex items-center justify-center gap-3 shadow-lg transition-all duration-300 hover:scale-105" 
                                    style="background: linear-gradient(45deg, #f7971e, #ffd200); color: #fff;">
                                    <i class="fas fa-users text-xl"></i>
                                    <div class="text-left">
                                        <div class="font-bold">Church Member</div>
                                        <div class="text-sm opacity-90">Join a church</div>
                                    </div>
                            </button>

                                <button onclick="showVisitorRegisterCard()" 
                                        class="btn-custom w-full px-6 py-4 rounded-xl font-semibold flex items-center justify-center gap-3 shadow-lg transition-all duration-300 hover:scale-105" 
                                        style="background: linear-gradient(45deg, #43e97b 0%, #38f9d7 100%); color: #fff;">
                                    <i class="fas fa-map-marker-alt text-xl"></i>
                                    <div class="text-left">
                                        <div class="font-bold">Visitor</div>
                                        <div class="text-sm opacity-90">Explore churches</div>
                        </div>
                                </button>
                            </div>
                            
                            <button onclick="hideSwipePanel()" class="mt-6 text-white/70 hover:text-white transition-colors">
                                <i class="fas fa-arrow-left mr-2"></i>Back to Home
                            </button>
                        </div>

                        <!-- Admin Register Card -->
                        <div id="adminRegisterCard" class="glass-card w-full rounded-3xl shadow-2xl p-6 flex flex-col items-center border border-blue-200/30 absolute top-0 left-0 transform translate-x-full transition-transform duration-500 ease-in-out max-h-96 overflow-y-auto">
                            <div class="text-center mb-4">
                                <div class="inline-flex items-center justify-center w-12 h-12 bg-gradient-to-r from-blue-600 to-blue-700 rounded-full mb-3">
                                    <i class="fas fa-user-shield text-lg text-white"></i>
                                </div>
                                <h3 class="text-xl font-bold text-white mb-1">Admin Registration</h3>
                                <p class="text-gray-200 text-sm">Create your church admin account</p>
                            </div>

                            <form method="POST" action="" class="space-y-3 w-full">
                                <input type="hidden" name="admin_register" value="1">
                                
                                <div>
                                    <label class="block text-gray-200 text-xs font-semibold mb-1">
                                        <i class="fas fa-user text-blue-400 mr-1"></i>Full Name
                                    </label>
                                    <input type="text" name="name" required
                                        class="form-input w-full px-3 py-2 text-sm rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Enter your full name">
                                </div>
                                
                                <div>
                                    <label class="block text-gray-200 text-xs font-semibold mb-1">
                                        <i class="fas fa-envelope text-blue-400 mr-1"></i>Email Address
                                    </label>
                                    <input type="email" name="email" required
                                        class="form-input w-full px-3 py-2 text-sm rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Enter your email">
                                </div>
                                
                                <div>
                                    <label class="block text-gray-200 text-xs font-semibold mb-1">
                                        <i class="fas fa-church text-blue-400 mr-1"></i>Select Church
                                    </label>
                                    <select name="church_id" required
                                        class="form-input w-full px-3 py-2 text-sm rounded-lg focus:outline-none bg-white/90">
                                        <option value="">Select a church</option>
                                        <?php foreach ($churches as $church): ?>
                                            <option value="<?php echo $church['id']; ?>">
                                                <?php echo htmlspecialchars($church['name'] . ' (' . $church['type'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-gray-200 text-xs font-semibold mb-1">
                                        <i class="fas fa-lock text-blue-400 mr-1"></i>Password
                                    </label>
                                    <input type="password" name="password" required
                                        class="form-input w-full px-3 py-2 text-sm rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Create a password">
                                </div>

                                <button type="submit" 
                                    class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white py-2 px-4 rounded-lg hover:from-blue-700 hover:to-blue-800 transition duration-200 font-semibold text-sm">
                                    <i class="fas fa-user-plus mr-1"></i>Register as Admin
                                </button>
                            </form>

                            <button onclick="backToRegisterType()" class="mt-3 text-white/70 hover:text-white transition-colors text-sm">
                                <i class="fas fa-arrow-left mr-1"></i>Back to Register Types
                            </button>
                        </div>

                        <!-- Member Register Card -->
                        <div id="memberRegisterCard" class="glass-card w-full rounded-3xl shadow-2xl p-6 flex flex-col items-center border border-blue-200/30 absolute top-0 left-0 transform translate-x-full transition-transform duration-500 ease-in-out max-h-96 overflow-y-auto">
                            <div class="text-center mb-4">
                                <div class="inline-flex items-center justify-center w-12 h-12 bg-gradient-to-r from-blue-600 to-purple-600 rounded-full mb-3">
                                    <i class="fas fa-users text-lg text-white"></i>
                                </div>
                                <h3 class="text-xl font-bold text-white mb-1">Member Registration</h3>
                                <p class="text-gray-200 text-sm">Create your church member account</p>
                            </div>

                            <div class="w-full text-center">
                                <p class="text-gray-200 text-sm mb-4">Member registration requires additional information and file upload.</p>
                                <button onclick="showMemberRegister()" 
                                    class="w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-2 px-4 rounded-lg hover:from-blue-700 hover:to-purple-700 transition duration-200 font-semibold text-sm">
                                    <i class="fas fa-external-link-alt mr-1"></i>Open Full Registration Form
                                </button>
                            </div>

                            <button onclick="backToRegisterType()" class="mt-4 text-white/70 hover:text-white transition-colors text-sm">
                                <i class="fas fa-arrow-left mr-1"></i>Back to Register Types
                            </button>
                        </div>

                        <!-- Visitor Register Card -->
                        <div id="visitorRegisterCard" class="glass-card w-full rounded-3xl shadow-2xl p-8 flex flex-col items-center border border-green-200/30 absolute top-0 left-0 transform translate-x-full transition-transform duration-500 ease-in-out">
                            <div class="text-center mb-6">
                                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-green-400 to-green-600 rounded-full mb-4">
                                    <i class="fas fa-user-plus text-2xl text-white"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-white mb-2">Visitor Registration</h3>
                                <p class="text-gray-200">Create your visitor account</p>
                            </div>

                            <form method="POST" action="visitor/register.php" class="space-y-4 w-full">
                                <div>
                                    <label class="block text-gray-200 text-sm font-semibold mb-2">
                                        <i class="fas fa-user text-green-400 mr-2"></i>Full Name
                                    </label>
                                    <input type="text" name="name" required
                                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Enter your full name">
                                </div>
                                
                                <div>
                                    <label class="block text-gray-200 text-sm font-semibold mb-2">
                                        <i class="fas fa-envelope text-green-400 mr-2"></i>Email Address
                                    </label>
                                    <input type="email" name="email" required
                                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Enter your email">
                                </div>
                                
                                <div>
                                    <label class="block text-gray-200 text-sm font-semibold mb-2">
                                        <i class="fas fa-lock text-green-400 mr-2"></i>Password
                                    </label>
                                    <input type="password" name="password" required
                                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none bg-white/90"
                                        placeholder="Create a password">
                                </div>

                                <button type="submit" 
                                    class="w-full bg-gradient-to-r from-green-400 to-green-600 text-white py-3 px-4 rounded-lg hover:from-green-600 hover:to-green-800 transition duration-200 font-semibold">
                                    <i class="fas fa-user-plus mr-2"></i>Register
                                </button>
                            </form>

                            <button onclick="backToRegisterType()" class="mt-4 text-white/70 hover:text-white transition-colors">
                                <i class="fas fa-arrow-left mr-2"></i>Back to Register Types
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Admin Login Modal -->
    <div id="adminLoginModal" class="modal-overlay">
        <div class="modal-content relative">
            <button type="button" onclick="hideAdminLogin()" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-blue-600 to-blue-700 rounded-full mb-4">
                    <i class="fas fa-user-shield text-2xl text-white"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Church Admin Login</h3>
                <p class="text-gray-600">Sign in to your admin account</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="admin_login" value="1">
                
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="email">
                        <i class="fas fa-envelope text-blue-600 mr-2"></i>Email Address
                    </label>
                    <input type="email" name="email" id="email" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your email">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="password">
                        <i class="fas fa-lock text-blue-600 mr-2"></i>Password
                    </label>
                    <input type="password" name="password" id="password" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your password">
                </div>

                <button type="submit" 
                    class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-blue-800 transition duration-200 font-semibold">
                    <i class="fas fa-sign-in-alt mr-2"></i>Login
                </button>
            </form>

            <div class="text-center mt-4 pt-4 border-t border-gray-200">
                <p class="text-gray-600 text-sm mb-2">Don't have an account?</p>
                <button onclick="showAdminRegister()" 
                    class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                    Register as Admin
                </button>
            </div>
        </div>
    </div>

    <!-- Admin Registration Modal -->
    <div id="adminRegisterModal" class="modal-overlay">
        <div class="modal-content relative">
            <button type="button" onclick="hideAdminRegister()" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-green-600 to-green-700 rounded-full mb-4">
                    <i class="fas fa-user-plus text-2xl text-white"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Church Admin Registration</h3>
                <p class="text-gray-600">Create your church admin account</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message px-4 py-3 rounded-lg mb-4 text-sm" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="admin_register" value="1">
                
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="reg_name">
                        <i class="fas fa-user text-green-600 mr-2"></i>Full Name
                    </label>
                    <input type="text" name="name" id="reg_name" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your full name">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="reg_email">
                        <i class="fas fa-envelope text-green-600 mr-2"></i>Email Address
                    </label>
                    <input type="email" name="email" id="reg_email" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your email">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="reg_password">
                        <i class="fas fa-lock text-green-600 mr-2"></i>Password
                    </label>
                    <input type="password" name="password" id="reg_password" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Create a password">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="church_id">
                        <i class="fas fa-church text-green-600 mr-2"></i>Select Your Church
                    </label>
                    <select name="church_id" id="church_id" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none">
                        <option value="">Select a church</option>
                        <?php foreach ($churches as $church): ?>
                            <option value="<?php echo $church['id']; ?>">
                                <?php echo htmlspecialchars($church['name']); ?> 
                                (<?php echo htmlspecialchars($church['type']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" 
                    class="w-full bg-gradient-to-r from-green-600 to-green-700 text-white py-3 px-4 rounded-lg hover:from-green-700 hover:to-green-800 transition duration-200 font-semibold">
                    <i class="fas fa-user-plus mr-2"></i>Register as Admin
                </button>
            </form>

            <div class="text-center mt-4 pt-4 border-t border-gray-200">
                <p class="text-gray-600 text-sm mb-2">Already have an account?</p>
                <button onclick="showAdminLogin()" 
                    class="text-green-600 hover:text-green-800 font-semibold text-sm">
                    Login here
                </button>
            </div>
        </div>
    </div>

    <!-- Member Login Modal -->
    <div id="memberLoginModal" class="modal-overlay">
        <div class="modal-content relative">
            <button type="button" onclick="hideMemberLogin()" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-orange-500 to-yellow-500 rounded-full mb-4">
                    <i class="fas fa-users text-2xl text-white"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Member Login</h3>
                <p class="text-gray-600">Sign in to access your church dashboard</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="member_login" value="1">
                
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_email">
                        <i class="fas fa-envelope text-orange-500 mr-2"></i>Email Address
                    </label>
                    <input type="email" name="member_email" id="member_email" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your email">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_password">
                        <i class="fas fa-lock text-orange-500 mr-2"></i>Password
                    </label>
                    <input type="password" name="member_password" id="member_password" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your password">
                </div>

                <button type="submit" 
                    class="w-full bg-gradient-to-r from-orange-500 to-yellow-500 text-white py-3 px-4 rounded-lg hover:from-orange-600 hover:to-yellow-600 transition duration-200 font-semibold">
                    <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                </button>
            </form>

            <div class="text-center mt-4 pt-4 border-t border-gray-200">
                <p class="text-gray-600 text-sm mb-2">Don't have an account?</p>
                <button onclick="showMemberRegister()" 
                    class="text-orange-500 hover:text-orange-700 font-semibold text-sm">
                    Register as Member
                </button>
            </div>
        </div>
    </div>

    <!-- Member Registration Modal -->
    <div id="memberRegisterModal" class="modal-overlay">
        <div class="modal-content relative">
            <button type="button" onclick="hideMemberRegister()" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-blue-600 to-purple-600 rounded-full mb-4">
                    <i class="fas fa-user-plus text-2xl text-white"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Member Registration</h3>
                <p class="text-gray-600">Create your church member account</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message px-4 py-3 rounded-lg mb-4 text-sm" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="member_register" value="1">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="first_name">
                            <i class="fas fa-user text-blue-500 mr-2"></i>First Name
                        </label>
                        <input type="text" name="first_name" id="first_name" required
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Enter your first name">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="last_name">
                            <i class="fas fa-user text-blue-500 mr-2"></i>Last Name
                        </label>
                        <input type="text" name="last_name" id="last_name" required
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Enter your last name">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="middle_name">
                            <i class="fas fa-user text-blue-500 mr-2"></i>Middle Name
                        </label>
                        <input type="text" name="middle_name" id="middle_name"
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Enter your middle name">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="phone">
                            <i class="fas fa-phone text-blue-500 mr-2"></i>Contact Number
                        </label>
                        <input type="tel" name="phone" id="phone" required
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Enter your contact number">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_email">
                            <i class="fas fa-envelope text-blue-500 mr-2"></i>Email Address
                        </label>
                        <input type="email" name="member_email" id="member_email" required
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Enter your email">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_church_id">
                            <i class="fas fa-church text-blue-500 mr-2"></i>Select Church
                        </label>
                        <select name="member_church_id" id="member_church_id" required
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none">
                            <option value="">Select a church</option>
                            <?php foreach ($churches as $church): ?>
                                <option value="<?php echo $church['id']; ?>">
                                    <?php echo htmlspecialchars($church['name'] . ' (' . $church['type'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_password">
                            <i class="fas fa-lock text-blue-500 mr-2"></i>Password
                        </label>
                        <input type="password" name="member_password" id="member_password" required
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Enter your password">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_confirm_password">
                            <i class="fas fa-lock text-blue-500 mr-2"></i>Confirm Password
                        </label>
                        <input type="password" name="member_confirm_password" id="member_confirm_password" required
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Confirm your password">
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_id_picture">
                        <i class="fas fa-camera text-orange-500 mr-2"></i>ID Picture
                    </label>
                    <input type="file" name="member_id_picture" id="member_id_picture" accept="image/*" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none">
                    <p class="mt-1 text-sm text-gray-500">Upload a clear photo of yourself (JPG, JPEG, or PNG)</p>
                </div>

                <button type="submit" 
                    class="w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-purple-700 transition duration-200 font-semibold">
                    <i class="fas fa-user-plus mr-2"></i>Register
                </button>
            </form>

            <div class="text-center mt-4 pt-4 border-t border-gray-200">
                <p class="text-gray-600 text-sm mb-2">Already have an account?</p>
                <button onclick="showMemberLogin()" 
                    class="text-blue-500 hover:text-blue-700 font-semibold text-sm">
                    Login here
                </button>
            </div>
        </div>
    </div>

    <!-- Visitor Login Modal -->
    <div id="visitorLoginModal" class="modal-overlay">
        <div class="modal-content relative">
            <button type="button" onclick="hideVisitorLogin()" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-blue-400 to-blue-600 rounded-full mb-4">
                    <i class="fas fa-user text-2xl text-white"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Visitor Login</h3>
                <p class="text-gray-600">Sign in as a visitor</p>
            </div>
            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="visitor_login" value="1">
                <!-- Error Display -->
                <?php if ($error && isset($_POST['visitor_login'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg text-sm">
                        <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_email">
                        <i class="fas fa-envelope text-blue-600 mr-2"></i>Email Address
                    </label>
                    <input type="email" name="visitor_email" id="visitor_email" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your email" value="<?php echo isset($_POST['visitor_email']) ? htmlspecialchars($_POST['visitor_email']) : ''; ?>">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_password">
                        <i class="fas fa-lock text-blue-600 mr-2"></i>Password
                    </label>
                    <input type="password" name="visitor_password" id="visitor_password" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your password">
                </div>
                <button type="submit" 
                    class="w-full bg-gradient-to-r from-blue-400 to-blue-600 text-white py-3 px-4 rounded-lg hover:from-blue-600 hover:to-blue-800 transition duration-200 font-semibold">
                    <i class="fas fa-sign-in-alt mr-2"></i>Login
                </button>
            </form>
            <div class="text-center mt-4 pt-4 border-t border-gray-200">
                <p class="text-gray-600 text-sm mb-2">No account?</p>
                <button onclick="showVisitorRegister()" 
                    class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                    Register as Visitor
                </button>
            </div>
        </div>
    </div>
    <!-- Unified Login Form Modal -->
    <div id="unifiedLoginModal" class="login-modal-overlay">
        <div class="login-modal-content relative">
            <button type="button" onclick="hideUnifiedLogin()" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-blue-600 to-purple-600 rounded-full mb-4">
                    <i class="fas fa-sign-in-alt text-2xl text-white"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Login</h3>
                <p class="text-gray-600">Sign in to your account</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="user_type">
                        <i class="fas fa-users text-blue-600 mr-2"></i>User Type
                    </label>
                    <select name="user_type" id="user_type" required onchange="updateLoginForm()"
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none">
                        <option value="">Select user type</option>
                        <option value="admin">Church Admin</option>
                        <option value="member">Church Member</option>
                        <option value="visitor">Visitor</option>
                    </select>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="login_email">
                        <i class="fas fa-envelope text-blue-600 mr-2"></i>Email Address
                    </label>
                    <input type="email" name="login_email" id="login_email" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your email">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="login_password">
                        <i class="fas fa-lock text-blue-600 mr-2"></i>Password
                    </label>
                    <input type="password" name="login_password" id="login_password" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your password">
                </div>

                <button type="submit" 
                    class="w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-purple-700 transition duration-200 font-semibold">
                    <i class="fas fa-sign-in-alt mr-2"></i>Login
                </button>
            </form>

            <div class="text-center mt-4 pt-4 border-t border-gray-200">
                <p class="text-gray-600 text-sm mb-2">Don't have an account?</p>
                <button onclick="hideUnifiedLogin(); showRegisterForm();" 
                    class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                    Register here
                </button>
            </div>
        </div>
    </div>

    <!-- Unified Register Form Modal -->
    <div id="unifiedRegisterModal" class="register-modal-overlay">
        <div class="register-modal-content relative">
            <button type="button" onclick="hideUnifiedRegister()" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-green-600 to-blue-600 rounded-full mb-4">
                    <i class="fas fa-user-plus text-2xl text-white"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Register</h3>
                <p class="text-gray-600">Create your account</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message px-4 py-3 rounded-lg mb-4 text-sm" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="register_user_type">
                        <i class="fas fa-users text-green-600 mr-2"></i>User Type
                    </label>
                    <select name="register_user_type" id="register_user_type" required onchange="updateRegisterForm()"
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none">
                        <option value="">Select user type</option>
                        <option value="admin">Church Admin</option>
                        <option value="member">Church Member</option>
                        <option value="visitor">Visitor</option>
                    </select>
                </div>

                <!-- Admin Registration Fields -->
                <div id="adminRegisterFields" class="hidden space-y-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="admin_name">
                            <i class="fas fa-user text-blue-600 mr-2"></i>Full Name
                        </label>
                        <input type="text" name="admin_name" id="admin_name"
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Enter your full name">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="admin_email">
                            <i class="fas fa-envelope text-blue-600 mr-2"></i>Email Address
                        </label>
                        <input type="email" name="admin_email" id="admin_email"
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Enter your email">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="admin_church_id">
                            <i class="fas fa-church text-blue-600 mr-2"></i>Select Church
                        </label>
                        <select name="admin_church_id" id="admin_church_id"
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none">
                            <option value="">Select a church</option>
                            <?php foreach ($churches as $church): ?>
                                <option value="<?php echo $church['id']; ?>">
                                    <?php echo htmlspecialchars($church['name'] . ' (' . $church['type'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="admin_password">
                            <i class="fas fa-lock text-blue-600 mr-2"></i>Password
                        </label>
                        <input type="password" name="admin_password" id="admin_password"
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Create a password">
                    </div>
                </div>

                <!-- Member Registration Fields -->
                <div id="memberRegisterFields" class="hidden space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_first_name">
                                <i class="fas fa-user text-orange-500 mr-2"></i>First Name
                            </label>
                            <input type="text" name="member_first_name" id="member_first_name"
                                class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                                placeholder="Enter your first name">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_last_name">
                                <i class="fas fa-user text-orange-500 mr-2"></i>Last Name
                            </label>
                            <input type="text" name="member_last_name" id="member_last_name"
                                class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                                placeholder="Enter your last name">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_middle_name">
                                <i class="fas fa-user text-orange-500 mr-2"></i>Middle Name
                            </label>
                            <input type="text" name="member_middle_name" id="member_middle_name"
                                class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                                placeholder="Enter your middle name">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_phone">
                                <i class="fas fa-phone text-orange-500 mr-2"></i>Contact Number
                            </label>
                            <input type="tel" name="member_phone" id="member_phone"
                                class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                                placeholder="Enter your contact number">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_email">
                                <i class="fas fa-envelope text-orange-500 mr-2"></i>Email Address
                            </label>
                            <input type="email" name="member_email" id="member_email"
                                class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                                placeholder="Enter your email">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_church_id">
                                <i class="fas fa-church text-orange-500 mr-2"></i>Select Church
                            </label>
                            <select name="member_church_id" id="member_church_id"
                                class="form-input w-full px-4 py-3 rounded-lg focus:outline-none">
                                <option value="">Select a church</option>
                                <?php foreach ($churches as $church): ?>
                                    <option value="<?php echo $church['id']; ?>">
                                        <?php echo htmlspecialchars($church['name'] . ' (' . $church['type'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_password">
                                <i class="fas fa-lock text-orange-500 mr-2"></i>Password
                            </label>
                            <input type="password" name="member_password" id="member_password"
                                class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                                placeholder="Enter your password">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_confirm_password">
                                <i class="fas fa-lock text-orange-500 mr-2"></i>Confirm Password
                            </label>
                            <input type="password" name="member_confirm_password" id="member_confirm_password"
                                class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                                placeholder="Confirm your password">
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="member_id_picture">
                            <i class="fas fa-camera text-blue-500 mr-2"></i>ID Picture
                        </label>
                        <input type="file" name="member_id_picture" id="member_id_picture" accept="image/*"
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none">
                        <p class="mt-1 text-sm text-gray-500">Upload a clear photo of yourself (JPG, JPEG, or PNG)</p>
                    </div>
                </div>

                <!-- Visitor Registration Fields -->
                <div id="visitorRegisterFields" class="hidden space-y-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_name">
                            <i class="fas fa-user text-green-600 mr-2"></i>Full Name
                        </label>
                        <input type="text" name="visitor_name" id="visitor_name"
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Enter your full name">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_email">
                            <i class="fas fa-envelope text-green-600 mr-2"></i>Email Address
                        </label>
                        <input type="email" name="visitor_email" id="visitor_email"
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Enter your email">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_contact">
                            <i class="fas fa-phone text-green-600 mr-2"></i>Contact Number (optional)
                        </label>
                        <input type="text" name="visitor_contact" id="visitor_contact"
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Enter your contact number">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_password">
                            <i class="fas fa-lock text-green-600 mr-2"></i>Password
                        </label>
                        <input type="password" name="visitor_password" id="visitor_password"
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Create a password">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_confirm_password">
                            <i class="fas fa-lock text-green-600 mr-2"></i>Confirm Password
                        </label>
                        <input type="password" name="visitor_confirm_password" id="visitor_confirm_password"
                            class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                            placeholder="Confirm your password">
                    </div>
                </div>

                <button type="submit" 
                    class="w-full bg-gradient-to-r from-green-600 to-blue-600 text-white py-3 px-4 rounded-lg hover:from-green-700 hover:to-blue-700 transition duration-200 font-semibold">
                    <i class="fas fa-user-plus mr-2"></i>Register
                </button>
            </form>

            <div class="text-center mt-4 pt-4 border-t border-gray-200">
                <p class="text-gray-600 text-sm mb-2">Already have an account?</p>
                <button onclick="hideUnifiedRegister(); showLoginForm();" 
                    class="text-green-600 hover:text-green-800 font-semibold text-sm">
                    Login here
                </button>
            </div>
        </div>
    </div>

    <!-- Visitor Register Modal -->
    <div id="visitorRegisterModal" class="modal-overlay">
        <div class="modal-content relative">
            <button type="button" onclick="hideVisitorRegister()" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-blue-600 to-purple-600 rounded-full mb-4">
                    <i class="fas fa-user-plus text-2xl text-white"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Visitor Registration</h3>
                <p class="text-gray-600">Create your visitor account</p>
            </div>
            <form method="POST" action="visitor/register.php" class="space-y-4">
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_reg_name">
                        <i class="fas fa-user text-green-600 mr-2"></i>Full Name
                    </label>
                    <input type="text" name="name" id="visitor_reg_name" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your full name">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_reg_email">
                        <i class="fas fa-envelope text-green-600 mr-2"></i>Email Address
                    </label>
                    <input type="email" name="email" id="visitor_reg_email" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your email">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_reg_contact">
                        <i class="fas fa-phone text-green-600 mr-2"></i>Contact Number (optional)
                    </label>
                    <input type="text" name="contact" id="visitor_reg_contact"
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Enter your contact number">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_reg_password">
                        <i class="fas fa-lock text-green-600 mr-2"></i>Password
                    </label>
                    <input type="password" name="password" id="visitor_reg_password" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Create a password">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="visitor_reg_confirm">
                        <i class="fas fa-lock text-green-600 mr-2"></i>Confirm Password
                    </label>
                    <input type="password" name="confirm_password" id="visitor_reg_confirm" required
                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none"
                        placeholder="Confirm your password">
                </div>
                <button type="submit" 
                    class="w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-purple-700 transition duration-200 font-semibold">
                    <i class="fas fa-user-plus mr-2"></i>Register
                </button>
            </form>
            <div class="text-center mt-4 pt-4 border-t border-gray-200">
                <p class="text-gray-600 text-sm mb-2">Already have an account?</p>
                <button onclick="showVisitorLogin()" 
                    class="text-green-600 hover:text-green-800 font-semibold text-sm">
                    Login here
                </button>
            </div>
        </div>
    </div>

    <!-- Enhanced Footer -->
    <footer class="w-full bg-[rgba(30,30,60,0.85)] footer-enhanced text-white py-6 border-t border-green-300/20 shadow-inner">
        <div class="max-w-7xl mx-auto px-6">
            <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <img src="assets/images/LOGO.jpg" 
                         alt="Lapuyan Logo" 
                         class="h-8 w-8 rounded-full border border-white/20" />
                    <div class="text-sm md:text-base font-medium">
                        &copy; 2024 Municipality of Lapuyan. All rights reserved.
                    </div>
                </div>
                
                <div class="flex flex-col md:flex-row items-center gap-4 text-center md:text-right">
                    <div class="text-xs md:text-sm text-green-200">
                        Lapuyan, Zamboanga del Sur
                    </div>
                    <div class="flex gap-4 text-green-300">
                        <i class="fab fa-facebook hover:text-white cursor-pointer transition-colors"></i>
                        <i class="fas fa-envelope hover:text-white cursor-pointer transition-colors"></i>
                        <i class="fas fa-phone hover:text-white cursor-pointer transition-colors"></i>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Swipe Panel Functions
        function showSwipeLogin() {
            const leftPanel = document.getElementById('leftPanel');
            const mainContainer = document.getElementById('mainContainer');
            
            // Show left panel
            leftPanel.style.opacity = '1';
            leftPanel.style.transform = 'translateX(0)';
            leftPanel.style.pointerEvents = 'auto';
            leftPanel.style.marginRight = '2rem';
            
            // Add space for the panel
            mainContainer.style.justifyContent = 'flex-start';
            mainContainer.style.paddingLeft = '1rem';
        }

        function showSwipeRegister() {
            const rightPanel = document.getElementById('rightPanel');
            const mainContainer = document.getElementById('mainContainer');
            
            // Show right panel
            rightPanel.style.opacity = '1';
            rightPanel.style.transform = 'translateX(0)';
            rightPanel.style.pointerEvents = 'auto';
            rightPanel.style.marginLeft = '2rem';
            
            // Add space for the panel
            mainContainer.style.justifyContent = 'flex-end';
            mainContainer.style.paddingRight = '1rem';
        }

        function hideSwipePanel() {
            const leftPanel = document.getElementById('leftPanel');
            const rightPanel = document.getElementById('rightPanel');
            const mainContainer = document.getElementById('mainContainer');
            
            // Hide left panel
            leftPanel.style.opacity = '0';
            leftPanel.style.transform = 'translateX(-2rem)';
            leftPanel.style.pointerEvents = 'none';
            leftPanel.style.marginRight = '-320px';
            
            // Hide right panel
            rightPanel.style.opacity = '0';
            rightPanel.style.transform = 'translateX(2rem)';
            rightPanel.style.pointerEvents = 'none';
            rightPanel.style.marginLeft = '-320px';
            
            // Reset container
            mainContainer.style.justifyContent = 'center';
            mainContainer.style.paddingLeft = '0';
            mainContainer.style.paddingRight = '0';
            
            // Reset all cards to their initial positions
            backToLoginType();
            backToRegisterType();
        }

        function showAdminLogin() {
            // Hide swipe panels and other modals
            hideSwipePanel();
            hideAdminRegister();
            
            // Show the login modal
            const modal = document.getElementById('adminLoginModal');
            modal.classList.add('active');
            
            // Focus on email input
            setTimeout(() => {
                document.getElementById('email').focus();
            }, 300);
        }

        function hideAdminLogin() {
            // Hide the login modal
            const modal = document.getElementById('adminLoginModal');
            modal.classList.remove('active');
        }

        function showAdminRegister() {
            // Hide swipe panels and other modals
            hideSwipePanel();
            hideAdminLogin();
            
            // Show the registration modal
            const modal = document.getElementById('adminRegisterModal');
            modal.classList.add('active');
            
            // Focus on name input
            setTimeout(() => {
                document.getElementById('reg_name').focus();
            }, 300);
        }

        function hideAdminRegister() {
            // Hide the registration modal
            const modal = document.getElementById('adminRegisterModal');
            modal.classList.remove('active');
        }

        function showMemberLogin() {
            // Hide swipe panels and other modals if open
            hideSwipePanel();
            hideAdminLogin();
            hideAdminRegister();
            hideMemberRegister();
            
            // Show the member login modal
            const modal = document.getElementById('memberLoginModal');
            modal.classList.add('active');
            
            // Focus on email input
            setTimeout(() => {
                document.getElementById('member_email').focus();
            }, 300);
        }

        function hideMemberLogin() {
            // Hide the member login modal
            const modal = document.getElementById('memberLoginModal');
            modal.classList.remove('active');
        }

        function showMemberRegister() {
            // Hide swipe panels and other modals if open
            hideSwipePanel();
            hideAdminLogin();
            hideAdminRegister();
            hideMemberLogin();
            
            // Show the member registration modal
            const modal = document.getElementById('memberRegisterModal');
            modal.classList.add('active');
            
            // Focus on first name input
            setTimeout(() => {
                document.getElementById('first_name').focus();
            }, 300);
        }

        function hideMemberRegister() {
            // Hide the member registration modal
            const modal = document.getElementById('memberRegisterModal');
            modal.classList.remove('active');
        }

        function showVisitorLogin() {
            // Hide swipe panels and other modals
            hideSwipePanel();
            hideVisitorRegister();
            
            const modal = document.getElementById('visitorLoginModal');
            modal.classList.add('active');
            setTimeout(() => {
                document.getElementById('visitor_email').focus();
            }, 300);
        }

        function hideVisitorLogin() {
            const modal = document.getElementById('visitorLoginModal');
            modal.classList.remove('active');
        }

        function showVisitorRegister() {
            // Hide swipe panels and other modals
            hideSwipePanel();
            hideVisitorLogin();
            
            const modal = document.getElementById('visitorRegisterModal');
            modal.classList.add('active');
            setTimeout(() => {
                document.getElementById('visitor_reg_name').focus();
            }, 300);
        }

        function hideVisitorRegister() {
            const modal = document.getElementById('visitorRegisterModal');
            modal.classList.remove('active');
        }

        // Add back the missing functions
        function showLoginTypeSelection() {
            showSwipeLogin();
        }

        function hideLoginTypeSelection() {
            hideSwipePanel();
        }

        function showRegisterTypeSelection() {
            showSwipeRegister();
        }

        function hideRegisterTypeSelection() {
            hideSwipePanel();
        }

        // Card swipe functions for login panel
        function showAdminLoginCard() {
            const loginTypeCard = document.getElementById('loginTypeCard');
            const adminLoginCard = document.getElementById('adminLoginCard');
            
            loginTypeCard.style.transform = 'translateX(-100%)';
            adminLoginCard.style.transform = 'translateX(0)';
        }

        function showMemberLoginCard() {
            const loginTypeCard = document.getElementById('loginTypeCard');
            const memberLoginCard = document.getElementById('memberLoginCard');
            
            loginTypeCard.style.transform = 'translateX(-100%)';
            memberLoginCard.style.transform = 'translateX(0)';
        }

        function showVisitorLoginCard() {
            const loginTypeCard = document.getElementById('loginTypeCard');
            const visitorLoginCard = document.getElementById('visitorLoginCard');
            
            loginTypeCard.style.transform = 'translateX(-100%)';
            visitorLoginCard.style.transform = 'translateX(0)';
        }

        function backToLoginType() {
            const loginTypeCard = document.getElementById('loginTypeCard');
            const adminLoginCard = document.getElementById('adminLoginCard');
            const memberLoginCard = document.getElementById('memberLoginCard');
            const visitorLoginCard = document.getElementById('visitorLoginCard');
            
            loginTypeCard.style.transform = 'translateX(0)';
            adminLoginCard.style.transform = 'translateX(100%)';
            memberLoginCard.style.transform = 'translateX(100%)';
            visitorLoginCard.style.transform = 'translateX(100%)';
        }

        // Card swipe functions for register panel
        function showAdminRegisterCard() {
            const registerTypeCard = document.getElementById('registerTypeCard');
            const adminRegisterCard = document.getElementById('adminRegisterCard');
            
            registerTypeCard.style.transform = 'translateX(-100%)';
            adminRegisterCard.style.transform = 'translateX(0)';
        }

        function showMemberRegisterCard() {
            const registerTypeCard = document.getElementById('registerTypeCard');
            const memberRegisterCard = document.getElementById('memberRegisterCard');
            
            registerTypeCard.style.transform = 'translateX(-100%)';
            memberRegisterCard.style.transform = 'translateX(0)';
        }

        function showVisitorRegisterCard() {
            const registerTypeCard = document.getElementById('registerTypeCard');
            const visitorRegisterCard = document.getElementById('visitorRegisterCard');
            
            registerTypeCard.style.transform = 'translateX(-100%)';
            visitorRegisterCard.style.transform = 'translateX(0)';
        }

        function backToRegisterType() {
            const registerTypeCard = document.getElementById('registerTypeCard');
            const adminRegisterCard = document.getElementById('adminRegisterCard');
            const memberRegisterCard = document.getElementById('memberRegisterCard');
            const visitorRegisterCard = document.getElementById('visitorRegisterCard');
            
            registerTypeCard.style.transform = 'translateX(0)';
            adminRegisterCard.style.transform = 'translateX(100%)';
            memberRegisterCard.style.transform = 'translateX(100%)';
            visitorRegisterCard.style.transform = 'translateX(100%)';
        }

        // Close modals when clicking outside (only for existing modals)
        document.getElementById('adminLoginModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideAdminLogin();
            }
        });

        document.getElementById('adminRegisterModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideAdminRegister();
            }
        });

        document.getElementById('memberLoginModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideMemberLogin();
            }
        });

        document.getElementById('memberRegisterModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideMemberRegister();
            }
        });

        document.getElementById('visitorLoginModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideVisitorLogin();
            }
        });

        document.getElementById('unifiedLoginModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideUnifiedLogin();
            }
        });

        document.getElementById('unifiedRegisterModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideUnifiedRegister();
            }
        });

        document.getElementById('visitorRegisterModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideVisitorRegister();
            }
        });

        // Close modals with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideSwipePanel();
                hideUnifiedLogin();
                hideUnifiedRegister();
                hideAdminLogin();
                hideAdminRegister();
                hideMemberLogin();
                hideMemberRegister();
                hideVisitorLogin();
                hideVisitorRegister();
            }
            
            // Add arrow key navigation for swipe panels
            const leftPanel = document.getElementById('leftPanel');
            const rightPanel = document.getElementById('rightPanel');
            
            if (leftPanel.style.opacity !== '1' && rightPanel.style.opacity !== '1') {
                if (e.key === 'ArrowLeft') {
                    showSwipeLogin();
                } else if (e.key === 'ArrowRight') {
                    showSwipeRegister();
                }
            } else if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
                hideSwipePanel();
            }
        });

        // Unified Login Form Functions
        function showLoginForm() {
            // Hide swipe panels and other modals
            hideSwipePanel();
            hideUnifiedRegister();
            hideAdminLogin();
            hideAdminRegister();
            hideMemberLogin();
            hideMemberRegister();
            hideVisitorLogin();
            hideVisitorRegister();
            
            // Show the unified login modal
            const modal = document.getElementById('unifiedLoginModal');
            modal.classList.add('active');
            
            // Focus on user type dropdown
            setTimeout(() => {
                document.getElementById('user_type').focus();
            }, 300);
        }

        function hideUnifiedLogin() {
            // Hide the unified login modal
            const modal = document.getElementById('unifiedLoginModal');
            modal.classList.remove('active');
        }

        function updateLoginForm() {
            const userType = document.getElementById('user_type').value;
            const submitButton = document.querySelector('#unifiedLoginModal button[type="submit"]');
            const modalIcon = document.querySelector('#unifiedLoginModal .inline-flex i');
            const modalTitle = document.querySelector('#unifiedLoginModal h3');
            const modalSubtitle = document.querySelector('#unifiedLoginModal p');
            
            // Update form based on user type
            if (userType === 'admin') {
                submitButton.innerHTML = '<i class="fas fa-sign-in-alt mr-2"></i>Login as Admin';
                submitButton.className = 'w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-blue-800 transition duration-200 font-semibold';
                modalIcon.className = 'fas fa-user-shield text-2xl text-white';
                modalTitle.textContent = 'Church Admin Login';
                modalSubtitle.textContent = 'Sign in to your admin account';
            } else if (userType === 'member') {
                submitButton.innerHTML = '<i class="fas fa-sign-in-alt mr-2"></i>Login as Member';
                submitButton.className = 'w-full bg-gradient-to-r from-orange-500 to-yellow-500 text-white py-3 px-4 rounded-lg hover:from-orange-600 hover:to-yellow-600 transition duration-200 font-semibold';
                modalIcon.className = 'fas fa-users text-2xl text-white';
                modalTitle.textContent = 'Member Login';
                modalSubtitle.textContent = 'Sign in to access your church dashboard';
            } else if (userType === 'visitor') {
                submitButton.innerHTML = '<i class="fas fa-sign-in-alt mr-2"></i>Login as Visitor';
                submitButton.className = 'w-full bg-gradient-to-r from-blue-400 to-blue-600 text-white py-3 px-4 rounded-lg hover:from-blue-600 hover:to-blue-800 transition duration-200 font-semibold';
                modalIcon.className = 'fas fa-user text-2xl text-white';
                modalTitle.textContent = 'Visitor Login';
                modalSubtitle.textContent = 'Sign in as a visitor';
            } else {
                submitButton.innerHTML = '<i class="fas fa-sign-in-alt mr-2"></i>Login';
                submitButton.className = 'w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-purple-700 transition duration-200 font-semibold';
                modalIcon.className = 'fas fa-sign-in-alt text-2xl text-white';
                modalTitle.textContent = 'Login';
                modalSubtitle.textContent = 'Sign in to your account';
            }
        }

        // Unified Register Form Functions
        function showRegisterForm() {
            // Hide swipe panels and other modals
            hideSwipePanel();
            hideUnifiedLogin();
            hideAdminLogin();
            hideAdminRegister();
            hideMemberLogin();
            hideMemberRegister();
            hideVisitorLogin();
            hideVisitorRegister();
            
            // Show the unified register modal
            const modal = document.getElementById('unifiedRegisterModal');
            modal.classList.add('active');
            
            // Focus on user type dropdown
            setTimeout(() => {
                document.getElementById('register_user_type').focus();
            }, 300);
        }

        function hideUnifiedRegister() {
            // Hide the unified register modal
            const modal = document.getElementById('unifiedRegisterModal');
            modal.classList.remove('active');
        }

        function updateRegisterForm() {
            const userType = document.getElementById('register_user_type').value;
            const adminFields = document.getElementById('adminRegisterFields');
            const memberFields = document.getElementById('memberRegisterFields');
            const visitorFields = document.getElementById('visitorRegisterFields');
            const submitButton = document.querySelector('#unifiedRegisterModal button[type="submit"]');
            const modalIcon = document.querySelector('#unifiedRegisterModal .inline-flex i');
            const modalTitle = document.querySelector('#unifiedRegisterModal h3');
            const modalSubtitle = document.querySelector('#unifiedRegisterModal p');
            
            // Hide all fields first
            adminFields.classList.add('hidden');
            memberFields.classList.add('hidden');
            visitorFields.classList.add('hidden');
            
            // Show fields based on user type
            if (userType === 'admin') {
                adminFields.classList.remove('hidden');
                submitButton.innerHTML = '<i class="fas fa-user-plus mr-2"></i>Register as Admin';
                submitButton.className = 'w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-blue-800 transition duration-200 font-semibold';
                modalIcon.className = 'fas fa-user-shield text-2xl text-white';
                modalTitle.textContent = 'Church Admin Registration';
                modalSubtitle.textContent = 'Create your church admin account';
            } else if (userType === 'member') {
                memberFields.classList.remove('hidden');
                submitButton.innerHTML = '<i class="fas fa-user-plus mr-2"></i>Register as Member';
                submitButton.className = 'w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-purple-700 transition duration-200 font-semibold';
                modalIcon.className = 'fas fa-users text-2xl text-white';
                modalTitle.textContent = 'Member Registration';
                modalSubtitle.textContent = 'Create your church member account';
            } else if (userType === 'visitor') {
                visitorFields.classList.remove('hidden');
                submitButton.innerHTML = '<i class="fas fa-user-plus mr-2"></i>Register as Visitor';
                submitButton.className = 'w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 px-4 rounded-lg hover:from-blue-700 hover:to-purple-700 transition duration-200 font-semibold';
                modalIcon.className = 'fas fa-user text-2xl text-white';
                modalTitle.textContent = 'Visitor Registration';
                modalSubtitle.textContent = 'Create your visitor account';
            } else {
                submitButton.innerHTML = '<i class="fas fa-user-plus mr-2"></i>Register';
                submitButton.className = 'w-full bg-gradient-to-r from-green-600 to-blue-600 text-white py-3 px-4 rounded-lg hover:from-green-700 hover:to-blue-700 transition duration-200 font-semibold';
                modalIcon.className = 'fas fa-user-plus text-2xl text-white';
                modalTitle.textContent = 'Register';
                modalSubtitle.textContent = 'Create your account';
            }
        }

        // Auto-show unified login modal if there's a login error
        <?php if ($error && isset($_POST['user_type'])): ?>
        setTimeout(() => {
            showLoginForm();
        }, 100);
        <?php endif; ?>

        // Auto-show visitor login modal if just registered or if there's a visitor login error
        if (window.location.search.includes('visitor_registered=1')) {
            setTimeout(() => {
                showVisitorLogin();
            }, 300);
        }
        
        // Auto-show visitor login modal if there's a visitor login error
        <?php if ($error && isset($_POST['visitor_login'])): ?>
        setTimeout(() => {
            showVisitorLogin();
        }, 100);
        <?php endif; ?>

        // Add touch/swipe gesture support
        let touchStartX = 0;
        let touchStartY = 0;
        let touchEndX = 0;
        let touchEndY = 0;

        document.addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
            touchStartY = e.changedTouches[0].screenY;
        });

        document.addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            touchEndY = e.changedTouches[0].screenY;
            handleSwipeGesture();
        });

        function handleSwipeGesture() {
            const leftPanel = document.getElementById('leftPanel');
            const rightPanel = document.getElementById('rightPanel');
            
            // Only handle swipes when no panels are visible
            if (leftPanel.style.opacity !== '1' && rightPanel.style.opacity !== '1') {
                const swipeThreshold = 50;
                const deltaX = touchEndX - touchStartX;
                const deltaY = Math.abs(touchEndY - touchStartY);
                
                // Ensure it's a horizontal swipe
                if (Math.abs(deltaX) > swipeThreshold && deltaY < 100) {
                    if (deltaX > 0) {
                        // Swipe right - show login (left panel)
                        showSwipeLogin();
                    } else {
                        // Swipe left - show register (right panel)
                        showSwipeRegister();
                    }
                }
            }
        }
    </script>
</body>
</html>