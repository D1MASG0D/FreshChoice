-- Run this once if you already imported schema.sql before the should-haves.
-- A fresh import of schema.sql + seed.sql already has all of it.
USE freshchoice_db;

ALTER TABLE request
    ADD COLUMN IF NOT EXISTS reviewed_at DATETIME NULL DEFAULT NULL AFTER reviewed_by,
    ADD COLUMN IF NOT EXISTS review_note VARCHAR(255) NULL DEFAULT NULL AFTER reviewed_at;

ALTER TABLE availability
    ADD COLUMN IF NOT EXISTS reviewed_at DATETIME NULL DEFAULT NULL AFTER reviewed_by;
-- 9. PASSWORD_RESET
-- only a sha256 of the token is stored, the real token is in the mailed link
CREATE TABLE IF NOT EXISTS password_reset (
    reset_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE
);

-- 10. CHAT_GROUP
-- store_id NULL = the managers group
CREATE TABLE IF NOT EXISTS chat_group (
    group_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    store_id INT UNSIGNED NULL,
    FOREIGN KEY (store_id) REFERENCES store(store_id) ON DELETE CASCADE
);

-- 11. MESSAGE
CREATE TABLE IF NOT EXISTS message (
    message_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    body VARCHAR(1000) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_message_group (group_id, message_id),
    FOREIGN KEY (group_id) REFERENCES chat_group(group_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE
);

-- 12. SHIFT_CHANGE
-- manager proposes a new date/time, the shift only changes when the employee accepts.
-- old_* keeps what the shift was, so the history still makes sense after it moved.
CREATE TABLE IF NOT EXISTS shift_change (
    change_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shift_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    old_date DATE NOT NULL,
    old_start TIME NOT NULL,
    old_end TIME NOT NULL,
    new_date DATE NOT NULL,
    new_start TIME NOT NULL,
    new_end TIME NOT NULL,
    note VARCHAR(255) NULL DEFAULT NULL,
    status ENUM('pending', 'accepted', 'declined', 'cancelled') NOT NULL DEFAULT 'pending',
    requested_by INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    answered_at DATETIME NULL DEFAULT NULL,
    CHECK (new_end > new_start),
    INDEX idx_change_user_status (user_id, status),
    FOREIGN KEY (shift_id) REFERENCES shift(shift_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE,
    FOREIGN KEY (requested_by) REFERENCES user(user_id) ON DELETE CASCADE
);
INSERT INTO chat_group (name, store_id)
SELECT 'Flagship team', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM chat_group);
INSERT INTO chat_group (name, store_id)
SELECT 'Noord team', 2 FROM DUAL WHERE (SELECT COUNT(*) FROM chat_group) = 1;
INSERT INTO chat_group (name, store_id)
SELECT 'Zuid team', 3 FROM DUAL WHERE (SELECT COUNT(*) FROM chat_group) = 2;
INSERT INTO chat_group (name, store_id)
SELECT 'Managers', NULL FROM DUAL WHERE (SELECT COUNT(*) FROM chat_group) = 3;