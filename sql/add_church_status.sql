-- Add status field to churches table
ALTER TABLE `churches` ADD COLUMN `status` ENUM('active', 'inactive') DEFAULT 'active' AFTER `image`;

-- Update existing churches to be active by default
UPDATE `churches` SET `status` = 'active' WHERE `status` IS NULL;
 
-- Success message
SELECT '✅ Church status field added successfully!' as status; 