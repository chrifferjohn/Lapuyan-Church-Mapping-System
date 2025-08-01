-- Add additional_data column to chat_messages table
ALTER TABLE `chat_messages` ADD COLUMN `additional_data` JSON NULL AFTER `message`;

-- Update sender_type and receiver_type enums to include 'visitor'
ALTER TABLE `chat_messages` MODIFY COLUMN `sender_type` ENUM('admin','member','visitor') NOT NULL;
ALTER TABLE `chat_messages` MODIFY COLUMN `receiver_type` ENUM('admin','member','visitor') NOT NULL;

-- Success message
SELECT '✅ Chat messages table updated successfully!' as status; 