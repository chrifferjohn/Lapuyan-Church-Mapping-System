-- Create church_activities table
CREATE TABLE `church_activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `church_id` int(11) NOT NULL,
  `activity_type` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `activity_time` datetime NOT NULL DEFAULT current_timestamp(),
  `user_ip` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `additional_data` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_church_activity` (`church_id`, `activity_time`),
  KEY `idx_activity_type` (`activity_type`),
  KEY `idx_activity_time` (`activity_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add some sample activities for existing churches
INSERT INTO `church_activities` (`church_id`, `activity_type`, `description`, `activity_time`, `user_ip`) VALUES
(1, 'member_login', 'Member logged in successfully', NOW() - INTERVAL 1 HOUR, '192.168.1.1'),
(1, 'visitor_visit', 'New visitor accessed church information', NOW() - INTERVAL 2 HOUR, '192.168.1.2'),
(9, 'member_login', 'Member logged in successfully', NOW() - INTERVAL 30 MINUTE, '192.168.1.3'),
(9, 'announcement_posted', 'New announcement "te" was posted', NOW() - INTERVAL 1 DAY, '192.168.1.4'),
(9, 'visitor_visit', 'New visitor accessed church information', NOW() - INTERVAL 4 HOUR, '192.168.1.5'); 