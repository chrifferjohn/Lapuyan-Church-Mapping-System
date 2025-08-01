-- Create chat_messages table for communication between admin and members
CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `church_id` int(11) NOT NULL,
  `sender_type` enum('admin','member') NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_type` enum('admin','member') NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_church_messages` (`church_id`, `created_at`),
  KEY `idx_sender` (`sender_type`, `sender_id`),
  KEY `idx_receiver` (`receiver_type`, `receiver_id`),
  KEY `idx_unread` (`receiver_type`, `receiver_id`, `is_read`),
  FOREIGN KEY (`church_id`) REFERENCES `churches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add some sample messages for testing
INSERT INTO `chat_messages` (`church_id`, `sender_type`, `sender_id`, `receiver_type`, `receiver_id`, `message`, `is_read`, `created_at`) VALUES
(9, 'admin', 2, 'member', 2, 'Welcome to our church! How can I help you today?', 0, NOW() - INTERVAL 2 HOUR),
(9, 'member', 2, 'admin', 2, 'Thank you! I would like to know about upcoming events.', 0, NOW() - INTERVAL 1 HOUR),
(9, 'admin', 2, 'member', 2, 'We have a prayer meeting this Sunday at 9 AM. Would you like to join?', 0, NOW() - INTERVAL 30 MINUTE),
(9, 'member', 2, 'admin', 2, 'Yes, I would love to attend! What should I bring?', 0, NOW() - INTERVAL 15 MINUTE);

-- Success message
SELECT '✅ chat_messages table created successfully!' as status; 