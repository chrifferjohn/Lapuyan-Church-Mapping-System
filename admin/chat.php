<?php
require_once '../config/database.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Get admin details
$admin_id = $_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT a.*, c.id as church_id, c.name as church_name FROM church_admins a 
                      JOIN churches c ON a.church_name = c.name 
                      WHERE a.id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

// Get all approved members for this church
$stmt = $pdo->prepare("SELECT id, name, email FROM church_members WHERE church_id = ? AND status = 'approved' ORDER BY name");
$stmt->execute([$admin['church_id']]);
$members = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with Members - Church Mapping</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        .member-item {
            cursor: pointer;
            transition: all 0.2s;
        }
        .member-item:hover {
            background-color: #F3F4F6;
        }
        .member-item.active {
            background-color: #DBEAFE;
            border-left: 4px solid #3B82F6;
        }
    </style>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        }

        // Chat functionality
        let messages = [];
        let selectedMember = null;
        let allMembers = <?php echo json_encode($members); ?>;
        let currentChatType = 'member'; // 'member' or 'visitor'

        function loadMessages() {
            if (!selectedMember) return;
            
            let url = currentChatType === 'member' 
                ? `../api/chat_api.php?action=get_messages&target_member_id=${selectedMember}`
                : `../api/visitor_chat_api.php?action=get_visitor_messages&church_id=${selectedMember}`;
            
            fetch(url)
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

            if (messages.length === 0) {
                chatMessages.innerHTML = `
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-comments text-4xl mb-4"></i>
                        <p>No messages yet. Start a conversation!</p>
                    </div>
                `;
                return;
            }

            messages.forEach(message => {
                const messageDiv = document.createElement('div');
                messageDiv.className = 'flex mb-4';
                
                const isSentByMe = message.sender_type === 'admin' && message.sender_id == <?php echo $admin_id; ?>;
                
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
            if (!selectedMember) {
                alert('Please select a member first');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'send_message');
            formData.append('message', message);
            
            if (currentChatType === 'member') {
                formData.append('target_member_id', selectedMember);
                var apiUrl = '../api/chat_api.php';
            } else {
                formData.append('church_id', selectedMember);
                formData.append('target_type', 'visitor');
                var apiUrl = '../api/visitor_chat_api.php';
            }
            
            fetch(apiUrl, {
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

        function switchChatType(type) {
            currentChatType = type;
            selectedMember = null;
            
            // Update tab styles
            document.getElementById('memberTab').className = type === 'member' 
                ? 'flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg font-medium'
                : 'flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg font-medium';
            document.getElementById('visitorTab').className = type === 'visitor' 
                ? 'flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg font-medium'
                : 'flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg font-medium';
            
            // Update titles
            document.getElementById('chatListTitle').textContent = type === 'member' ? 'Church Members' : 'Visitor Chats';
            document.getElementById('chatListSubtitle').textContent = type === 'member' 
                ? 'Select a member to start chatting' 
                : 'Select a visitor conversation';
            
            // Update chat header
            document.getElementById('chat-header-name').textContent = 'Select a ' + (type === 'member' ? 'member' : 'visitor');
            document.getElementById('chat-header-email').textContent = 'Choose from the list to start chatting';
            
            // Disable input
            document.getElementById('message-input').disabled = true;
            document.querySelector('button[onclick="sendMessage()"]').disabled = true;
            
            // Load appropriate list
            if (type === 'member') {
                loadMemberList();
            } else {
                loadVisitorList();
            }
            
            // Clear messages
            document.getElementById('chat-messages').innerHTML = `
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-comments text-4xl mb-4"></i>
                    <p>Select a ${type === 'member' ? 'member' : 'visitor'} to start chatting</p>
                </div>
            `;
        }

        function selectMember(memberId) {
            selectedMember = memberId;
            
            // Update active member in UI
            document.querySelectorAll('.member-item').forEach(item => {
                item.classList.remove('active');
            });
            document.querySelector(`[data-member-id="${memberId}"]`).classList.add('active');
            
            // Update chat header
            const member = allMembers.find(m => m.id == memberId);
            document.getElementById('chat-header-name').textContent = member.name;
            document.getElementById('chat-header-email').textContent = member.email;
            
            // Enable input and send button
            document.getElementById('message-input').disabled = false;
            document.querySelector('button[onclick="sendMessage()"]').disabled = false;
            
            // Load messages
            loadMessages();
            markMessagesAsRead();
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

        function loadMemberList() {
            const memberList = document.querySelector('.overflow-y-auto');
            memberList.innerHTML = '';
            
            if (allMembers.length === 0) {
                memberList.innerHTML = `
                    <div class="p-4 text-center text-gray-500">
                        <i class="fas fa-users text-4xl mb-2"></i>
                        <p>No approved members yet</p>
                    </div>
                `;
                return;
            }
            
            allMembers.forEach(member => {
                const div = document.createElement('div');
                div.className = 'member-item p-4 border-b hover:bg-gray-50';
                div.setAttribute('data-member-id', member.id);
                div.onclick = () => selectMember(member.id);
                div.innerHTML = `
                    <div class="flex items-center space-x-3">
                        <div class="bg-blue-100 p-2 rounded-full">
                            <i class="fas fa-user text-blue-600"></i>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-800">${member.name}</p>
                            <p class="text-sm text-gray-600">${member.email}</p>
                        </div>
                    </div>
                `;
                memberList.appendChild(div);
            });
        }

        function loadVisitorList() {
            const memberList = document.querySelector('.overflow-y-auto');
            memberList.innerHTML = '';
            
            // For now, show a single visitor chat option
            // In a real implementation, you'd fetch visitor conversations from the database
            const div = document.createElement('div');
            div.className = 'member-item p-4 border-b hover:bg-gray-50';
            div.setAttribute('data-member-id', <?php echo $admin['church_id']; ?>);
            div.onclick = () => selectVisitor(<?php echo $admin['church_id']; ?>);
            div.innerHTML = `
                <div class="flex items-center space-x-3">
                    <div class="bg-green-100 p-2 rounded-full">
                        <i class="fas fa-user text-green-600"></i>
                    </div>
                    <div>
                        <p class="font-semibold text-gray-800">Visitor Chat</p>
                        <p class="text-sm text-gray-600">Chat with visitors</p>
                    </div>
                </div>
            `;
            memberList.appendChild(div);
        }

        function selectVisitor(churchId) {
            selectedMember = churchId;
            
            // Update active item in UI
            document.querySelectorAll('.member-item').forEach(item => {
                item.classList.remove('active');
            });
            document.querySelector(`[data-member-id="${churchId}"]`).classList.add('active');
            
            // Update chat header
            document.getElementById('chat-header-name').textContent = 'Visitor Chat';
            document.getElementById('chat-header-email').textContent = 'Chat with visitors';
            
            // Enable input and send button
            document.getElementById('message-input').disabled = false;
            document.querySelector('button[onclick="sendMessage()"]').disabled = false;
            
            // Load messages
            loadMessages();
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

            // Load member list by default
            loadMemberList();

            // Select first member by default
            if (allMembers.length > 0) {
                selectMember(allMembers[0].id);
            }

            // Auto-refresh messages every 5 seconds
            setInterval(loadMessages, 5000);
        });
    </script>
</head>
<body class="bg-gray-100 min-h-screen">
    <!-- Top Navbar -->
    <nav class="bg-white shadow-md fixed w-full z-10">
        <div class="max-w-full px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <button onclick="toggleSidebar()" class="text-gray-500 hover:text-gray-600 lg:hidden mr-4">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <a href="../index.php" class="flex items-center space-x-2 text-blue-600">
                        <i class="fas fa-church text-2xl"></i>
                        <span class="font-bold text-xl">Church Mapping</span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">
                        <i class="fas fa-user-shield mr-2"></i>
                        Welcome, <?php echo htmlspecialchars($admin['name']); ?>
                    </span>
                    <a href="logout.php" class="text-red-600 hover:text-red-800">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside id="sidebar" class="fixed top-0 left-0 z-20 h-full w-64 bg-white shadow-lg transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out pt-16">
        <div class="p-4">
            <div class="mb-8">
                <div class="flex items-center space-x-3 p-3 bg-blue-50 rounded-lg">
                    <i class="fas fa-user-shield text-2xl text-blue-600"></i>
                    <div>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($admin['name']); ?></p>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($admin['church_name']); ?></p>
                    </div>
                </div>
            </div>

            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="manage-church.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-church"></i>
                    <span>Manage Church</span>
                </a>
                <a href="events.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Events</span>
                </a>
                <a href="announcements.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-bullhorn"></i>
                    <span>Announcements</span>
                </a>
                <a href="view-map.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>View Map</span>
                </a>
                <a href="member-approval.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-user-check"></i>
                    <span>Member Approval</span>
                </a>
                <a href="activities.php" class="flex items-center space-x-3 p-3 text-gray-700 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-chart-bar"></i>
                    <span>Activities</span>
                </a>
                <a href="chat.php" class="flex items-center space-x-3 p-3 bg-blue-600 text-white rounded-lg">
                    <i class="fas fa-comments"></i>
                    <span>Chat with Members</span>
                    <span id="chat-notification" class="bg-red-500 text-white text-xs rounded-full px-2 py-1 hidden">0</span>
                </a>
            </nav>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="lg:ml-64 pt-16">
        <div class="flex h-screen">
            <!-- Members List -->
            <div class="w-1/3 bg-white shadow-lg">
                <div class="p-4 border-b">
                    <div class="flex gap-2 mb-4">
                        <button id="memberTab" onclick="switchChatType('member')" 
                                class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg font-medium">
                            Members
                        </button>
                        <button id="visitorTab" onclick="switchChatType('visitor')" 
                                class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg font-medium">
                            Visitors
                        </button>
                    </div>
                    <h2 id="chatListTitle" class="text-lg font-bold text-gray-800">Church Members</h2>
                    <p id="chatListSubtitle" class="text-sm text-gray-600">Select a member to start chatting</p>
                </div>
                <div class="overflow-y-auto h-full">
                    <?php if (empty($members)): ?>
                        <div class="p-4 text-center text-gray-500">
                            <i class="fas fa-users text-4xl mb-2"></i>
                            <p>No approved members yet</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($members as $member): ?>
                            <div class="member-item p-4 border-b hover:bg-gray-50" 
                                 data-member-id="<?php echo $member['id']; ?>"
                                 onclick="selectMember(<?php echo $member['id']; ?>)">
                                <div class="flex items-center space-x-3">
                                    <div class="bg-blue-100 p-2 rounded-full">
                                        <i class="fas fa-user text-blue-600"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($member['name']); ?></p>
                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($member['email']); ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Chat Area -->
            <div class="flex-1 flex flex-col">
                <!-- Chat Header -->
                <div class="bg-white shadow-sm border-b p-4">
                    <div class="flex items-center space-x-3">
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-user text-green-600"></i>
                        </div>
                        <div>
                            <h3 id="chat-header-name" class="text-lg font-bold text-gray-800">Select a member</h3>
                            <p id="chat-header-email" class="text-gray-600">Choose from the list to start chatting</p>
                        </div>
                    </div>
                </div>

                <!-- Messages Area -->
                <div id="chat-messages" class="flex-1 overflow-y-auto p-6 space-y-4">
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-comments text-4xl mb-4"></i>
                        <p>Select a member to start chatting</p>
                    </div>
                </div>

                <!-- Message Input -->
                <div class="bg-white border-t p-4">
                    <div class="flex space-x-4">
                        <div class="flex-1">
                            <textarea 
                                id="message-input"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 resize-none"
                                placeholder="Type your message here..."
                                rows="2"
                                disabled
                            ></textarea>
                        </div>
                        <button 
                            onclick="sendMessage()"
                            class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200 flex items-center space-x-2 disabled:opacity-50"
                            disabled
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