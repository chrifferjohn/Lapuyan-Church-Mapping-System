<?php
session_start();
if (!isset($_SESSION['visitor_id']) && !isset($_SESSION['member_id']) && !isset($_SESSION['admin_id'])) {
    header('Location: ../index.php?login_required=1');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Guide - Church Mapping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-4xl mx-auto py-8 px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6 text-center">
                <i class="fas fa-comments text-blue-600 mr-3"></i>
                How to Chat with Church Admins
            </h1>
            
            <div class="grid md:grid-cols-2 gap-8">
                <!-- How to Start Chat -->
                <div class="space-y-4">
                    <h2 class="text-xl font-semibold text-gray-800 border-b pb-2">
                        <i class="fas fa-play-circle text-green-600 mr-2"></i>
                        Starting a Chat
                    </h2>
                    <div class="space-y-3">
                        <div class="flex items-start space-x-3">
                            <span class="bg-blue-100 text-blue-600 rounded-full w-6 h-6 flex items-center justify-center text-sm font-bold">1</span>
                            <p class="text-gray-700">Go to the <a href="visitor-map.php" class="text-blue-600 hover:underline">Church Map</a></p>
                        </div>
                        <div class="flex items-start space-x-3">
                            <span class="bg-blue-100 text-blue-600 rounded-full w-6 h-6 flex items-center justify-center text-sm font-bold">2</span>
                            <p class="text-gray-700">Click on any church marker or "Message" button</p>
                        </div>
                        <div class="flex items-start space-x-3">
                            <span class="bg-blue-100 text-blue-600 rounded-full w-6 h-6 flex items-center justify-center text-sm font-bold">3</span>
                            <p class="text-gray-700">The chat box will appear on the right side</p>
                        </div>
                        <div class="flex items-start space-x-3">
                            <span class="bg-blue-100 text-blue-600 rounded-full w-6 h-6 flex items-center justify-center text-sm font-bold">4</span>
                            <p class="text-gray-700">Type your message and click "Send"</p>
                        </div>
                    </div>
                </div>

                <!-- How to Check Replies -->
                <div class="space-y-4">
                    <h2 class="text-xl font-semibold text-gray-800 border-b pb-2">
                        <i class="fas fa-reply text-purple-600 mr-2"></i>
                        Checking for Admin Replies
                    </h2>
                    <div class="space-y-3">
                        <div class="flex items-start space-x-3">
                            <span class="bg-purple-100 text-purple-600 rounded-full w-6 h-6 flex items-center justify-center text-sm font-bold">1</span>
                            <p class="text-gray-700"><strong>Auto-refresh:</strong> Messages update every 3 seconds</p>
                        </div>
                        <div class="flex items-start space-x-3">
                            <span class="bg-purple-100 text-purple-600 rounded-full w-6 h-6 flex items-center justify-center text-sm font-bold">2</span>
                            <p class="text-gray-700"><strong>Manual refresh:</strong> Click the refresh button (🔄) in chat header</p>
                        </div>
                        <div class="flex items-start space-x-3">
                            <span class="bg-purple-100 text-purple-600 rounded-full w-6 h-6 flex items-center justify-center text-sm font-bold">3</span>
                            <p class="text-gray-700"><strong>Notifications:</strong> You'll see a "New Message" indicator</p>
                        </div>
                        <div class="flex items-start space-x-3">
                            <span class="bg-purple-100 text-purple-600 rounded-full w-6 h-6 flex items-center justify-center text-sm font-bold">4</span>
                            <p class="text-gray-700"><strong>Sound alerts:</strong> Browser notifications for new messages</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Visual Indicators -->
            <div class="mt-8 p-6 bg-blue-50 rounded-lg">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-eye text-blue-600 mr-2"></i>
                    Visual Indicators
                </h3>
                <div class="grid md:grid-cols-3 gap-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-4 h-4 bg-green-500 rounded-full"></div>
                        <span class="text-sm text-gray-700">Active Church (can receive messages)</span>
                    </div>
                    <div class="flex items-center space-x-3">
                        <div class="w-4 h-4 bg-red-500 rounded-full"></div>
                        <span class="text-sm text-gray-700">Inactive Church (no messages)</span>
                    </div>
                    <div class="flex items-center space-x-3">
                        <div class="w-4 h-4 bg-yellow-500 rounded-full"></div>
                        <span class="text-sm text-gray-700">New message notification</span>
                    </div>
                </div>
            </div>

            <!-- Tips -->
            <div class="mt-8 p-6 bg-yellow-50 rounded-lg">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-lightbulb text-yellow-600 mr-2"></i>
                    Tips for Better Communication
                </h3>
                <ul class="space-y-2 text-gray-700">
                    <li><i class="fas fa-check text-green-500 mr-2"></i>Be patient - admins may take time to respond</li>
                    <li><i class="fas fa-check text-green-500 mr-2"></i>Keep your messages clear and respectful</li>
                    <li><i class="fas fa-check text-green-500 mr-2"></i>Include your name if you want a personal response</li>
                    <li><i class="fas fa-check text-green-500 mr-2"></i>Ask specific questions about services, events, or visits</li>
                    <li><i class="fas fa-check text-green-500 mr-2"></i>Keep the chat open to receive real-time updates</li>
                </ul>
            </div>

            <!-- Troubleshooting -->
            <div class="mt-8 p-6 bg-red-50 rounded-lg">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-tools text-red-600 mr-2"></i>
                    Troubleshooting
                </h3>
                <div class="space-y-3">
                    <div>
                        <p class="font-medium text-gray-800">No messages appearing?</p>
                        <p class="text-sm text-gray-600">Try refreshing the page or clicking the refresh button in the chat</p>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800">Can't send messages?</p>
                        <p class="text-sm text-gray-600">Make sure you're logged in and the church is active</p>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800">Chat not opening?</p>
                        <p class="text-sm text-gray-600">Check your internet connection and try again</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 text-center">
                <a href="visitor-map.php" class="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                    <i class="fas fa-map-marker-alt mr-2"></i>
                    Go to Church Map
                </a>
            </div>
        </div>
    </div>
</body>
</html> 