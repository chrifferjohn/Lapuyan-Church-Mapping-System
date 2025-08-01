<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: login.php");
    exit();
}

// Get member details
$member_id = $_SESSION['member_id'];
$stmt = $pdo->prepare("SELECT m.*, c.name as church_name, c.type as church_type, c.address as church_address 
                       FROM church_members m 
                       LEFT JOIN churches c ON m.church_id = c.id 
                       WHERE m.id = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with Admin - Church Mapping</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        .chat-container {
            height: calc(100vh - 200px);
        }
        .message-bubble {
            max-width: 70%;
            word-wrap: break-word;
        }
        .message-sent {
            background-color: #3B82F6;
            color: white;
            border-radius: 18px 18px 4px 18px;
        }
        .message-received {
            background-color: #F3F4F6;
            color: #374151;
            border-radius: 18px 18px 18px 4px;
        }
        .typing-indicator {
            display: none;
        }
        .typing-indicator.show {
            display: block;
        }
    </style>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        }

        // Chat functionality
        let messages = [];
        let isTyping = false;

        function loadMessages() {
            fetch('../api/chat_api.php?action=get_messages')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        messages = data.messages;
                        displayMessages();
                        scrollToBottom();
                    }
                })
                .catch(error => console.error('Error loading messages:', error));
        }

        function displayMessages() {
            const chatMessages = document.getElementById('chat-messages');
            chatMessages.innerHTML = '';

            messages.forEach(message => {
                const messageDiv = document.createElement('div');
                messageDiv.className = 'flex mb-4';
                
                const isSentByMe = message.sender_type === 'member' && message.sender_id == <?php echo $member_id; ?>;
                
                if (isSentByMe) {
                    messageDiv.className += ' justify-end';
                    messageDiv.innerHTML = `
                        <div class="message-bubble message-sent px-4 py-2">
                            <p class="text-sm">${escapeHtml(message.message)}</p>
                            <p class="text-xs opacity-75 mt-1">${formatTime(message.created_at)}</p>
                        </div>
                    `;
                } else {
                    messageDiv.innerHTML = `
                        <div class="message-bubble message-received px-4 py-2">
                            <p class="text-xs font-semibold mb-1">${escapeHtml(message.sender_name)}</p>
                            <p class="text-sm">${escapeHtml(message.message)}</p>
                            <p class="text-xs opacity-75 mt-1">${formatTime(message.created_at)}</p>
                        </div>
                    `;
                }
                
                chatMessages.appendChild(messageDiv);
            });
        }

        function sendMessage() {
            const messageInput = document.getElementById('message-input');
            const message = messageInput.value.trim();
            
            if (message === '') return;
            
            // Show typing indicator
            showTypingIndicator();
            
            const formData = new FormData();
            formData.append('action', 'send_message');
            formData.append('message', message);
            
            fetch('../api/chat_api.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageInput.value = '';
                    loadMessages();
                    markMessagesAsRead();
                } else {
                    alert('Error sending message: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error sending message:', error);
                alert('Error sending message. Please try again.');
            })
            .finally(() => {
                hideTypingIndicator();
            });
        }

        function markMessagesAsRead() {
            fetch('../api/chat_api.php?action=mark_as_read')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update notification badge
                        const notification = document.getElementById('chat-notification');
                        notification.classList.add('hidden');
                    }
                })
                .catch(error => console.error('Error marking messages as read:', error));
        }

        function showTypingIndicator() {
            isTyping = true;
            const indicator = document.getElementById('typing-indicator');
            indicator.classList.add('show');
        }

        function hideTypingIndicator() {
            isTyping = false;
            const indicator = document.getElementById('typing-indicator');
            indicator.classList.remove('show');
        }

        function scrollToBottom() {
            const chatMessages = document.getElementById('chat-messages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatTime(timestamp) {
            const date = new Date(timestamp);
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        // Handle Enter key press
        document.addEventListener('DOMContentLoaded', function() {
            const messageInput = document.getElementById('message-input');
            messageInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }
            });

            // Load messages on page load
            loadMessages();
            markMessagesAsRead();

            // Auto-refresh messages every 5 seconds
            setInterval(loadMessages, 5000);
        });
    </script>
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg fixed w-full z-10">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <button onclick="toggleSidebar()" class="text-gray-500 hover:text-gray-600 lg:hidden mr-4">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <a href="dashboard.php" class="text-xl font-bold text-gray-800">Church Mapping</a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600">Welcome, <?php echo htmlspecialchars($member['name']); ?></span>
                    <a href="logout.php" class="text-red-600 hover:text-red-800">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside id="sidebar" class="fixed top-0 left-0 z-20 h-full w-64 bg-white shadow-lg transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out pt-16">
        <div class="p-4">
            <div class="mb-8">
                <div class="flex items-center space-x-3 p-3 bg-blue-50 rounded-lg">
                    <i class="fas fa-user text-2xl text-blue-600"></i>
                    <div>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($member['name']); ?></p>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($member['church_name']); ?></p>
                    </div>
                </div>
            </div>

            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="view-church.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-church"></i>
                    <span>Church Details</span>
                </a>
                <a href="events.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Events</span>
                </a>
                <a href="announcements.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-bullhorn"></i>
                    <span>Announcements</span>
                </a>
                <a href="activities.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-chart-bar"></i>
                    <span>Activities</span>
                </a>
                <a href="officers.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-users-cog"></i>
                    <span>Church Officers</span>
                </a>
                <a href="chat.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
                    <i class="fas fa-comments"></i>
                    <span>Chat with Admin</span>
                    <span id="chat-notification" class="bg-red-500 text-white text-xs rounded-full px-2 py-1 hidden">0</span>
                </a>
                <a href="../visitor/visitor-map.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>View Map</span>
                </a>
            </nav>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="lg:ml-64 pt-16">
        <div class="max-w-4xl mx-auto py-6 px-4">
            <!-- Chat Header -->
            <div class="bg-white shadow rounded-lg mb-6">
                <div class="px-6 py-4 border-b">
                    <div class="flex items-center space-x-3">
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-user-shield text-2xl text-blue-600"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">Chat with Church Admin</h2>
                            <p class="text-gray-600"><?php echo htmlspecialchars($member['church_name']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chat Container -->
            <div class="bg-white shadow rounded-lg">
                <!-- Messages Area -->
                <div id="chat-messages" class="chat-container overflow-y-auto p-6 space-y-4">
                    <!-- Messages will be loaded here -->
                </div>

                <!-- Typing Indicator -->
                <div id="typing-indicator" class="px-6 py-2 typing-indicator">
                    <div class="flex items-center space-x-2">
                        <div class="flex space-x-1">
                            <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce"></div>
                            <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 0.1s"></div>
                            <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 0.2s"></div>
                        </div>
                        <span class="text-sm text-gray-500">Admin is typing...</span>
                    </div>
                </div>

                <!-- Message Input -->
                <div class="border-t p-4">
                    <div class="flex space-x-4">
                        <div class="flex-1">
                            <textarea 
                                id="message-input"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 resize-none"
                                placeholder="Type your message here..."
                                rows="2"
                            ></textarea>
                        </div>
                        <button 
                            onclick="sendMessage()"
                            class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200 flex items-center space-x-2"
                        >
                            <i class="fas fa-paper-plane"></i>
                            <span>Send</span>
                        </button>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Press Enter to send, Shift+Enter for new line</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 