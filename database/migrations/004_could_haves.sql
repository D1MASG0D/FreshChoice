-- Run once on an existing freshchoice_db, after 003
USE freshchoice_db;

ALTER TABLE user ADD COLUMN IF NOT EXISTS hourly_rate DECIMAL(5,2) NOT NULL DEFAULT 14.00 AFTER contract_hours;

-- older databases only had group messages
ALTER TABLE message MODIFY group_id INT UNSIGNED NULL;
ALTER TABLE message ADD COLUMN IF NOT EXISTS receiver_id INT UNSIGNED NULL AFTER user_id;
ALTER TABLE message ADD COLUMN IF NOT EXISTS read_at DATETIME NULL DEFAULT NULL AFTER created_at;
ALTER TABLE message ADD FOREIGN KEY IF NOT EXISTS fk_message_receiver (receiver_id) REFERENCES user(user_id) ON DELETE CASCADE;
CREATE INDEX IF NOT EXISTS idx_message_inbox ON message (receiver_id, read_at);