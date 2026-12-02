-- Run this once on an existing freshchoice_db to add persistent notifications
-- with "Mark all as read" support (Niya's NEW Manager Design & Employee alerts).
USE freshchoice_db;

CREATE TABLE IF NOT EXISTS notification (
    notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(100) NOT NULL,
    message VARCHAR(255) NOT NULL,
    link VARCHAR(255) NULL DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notification_user_read (user_id, is_read),
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE
);
