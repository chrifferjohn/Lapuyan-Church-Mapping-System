<?php
session_start();
if (isset($_POST['quick_login'])) {
    $_SESSION['logged_in'] = true;
    header('Location: view_all_churches.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #e0e7ff 0%, #f8fafc 100%); }
        .card-glass { background: rgba(255,255,255,0.85); backdrop-filter: blur(6px); }
        .btn-glass { background: rgba(59,130,246,0.9); color: #fff; transition: background 0.2s; }
        .btn-glass:hover { background: #2563eb; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center">
    <div class="card-glass p-10 rounded-2xl shadow-xl w-full max-w-sm flex flex-col items-center">
        <h1 class="text-2xl font-bold mb-6 text-blue-900 text-center">Login</h1>
        <form method="POST" class="w-full flex flex-col items-center">
            <button type="submit" name="quick_login" class="btn-glass px-6 py-2 rounded-lg font-semibold shadow-lg mt-2 w-full flex items-center justify-center">
                <i class="fas fa-sign-in-alt mr-2"></i> Quick Login
            </button>
        </form>
    </div>
</body>
</html> 