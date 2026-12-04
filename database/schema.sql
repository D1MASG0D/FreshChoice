-- FreshChoice Unified Database Schema (MariaDB / MySQL)
-- Core 7 tables by Arda + team should-have extensions (singular table names, *_id PKs).

CREATE DATABASE IF NOT EXISTS freshchoice_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE freshchoice_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notification;
DROP TABLE IF EXISTS shift_change;
DROP TABLE IF EXISTS message;
DROP TABLE IF EXISTS chat_group;
DROP TABLE IF EXISTS password_reset;
DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS shift_post;
DROP TABLE IF EXISTS attendance;
DROP TABLE IF EXISTS availability;
DROP TABLE IF EXISTS request;
DROP TABLE IF EXISTS shift;
DROP TABLE IF EXISTS user;
DROP TABLE IF EXISTS store;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. STORE
CREATE TABLE store (
    store_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    address VARCHAR(100) NOT NULL,
    min_staff TINYINT UNSIGNED NOT NULL DEFAULT 2
);

-- 2. USER
CREATE TABLE user (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    store_id INT UNSIGNED NOT NULL,
    role ENUM('manager', 'employee') NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone_number VARCHAR(20) NULL DEFAULT NULL,
    contract_hours TINYINT UNSIGNED NOT NULL DEFAULT 16,
    hourly_rate DECIMAL(5,2) NOT NULL DEFAULT 14.00,
    profile_image VARCHAR(255) NULL DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    FOREIGN KEY (store_id) REFERENCES store(store_id) ON DELETE RESTRICT
);

-- 3. SHIFT
CREATE TABLE shift (
    shift_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    store_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    shift_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    CHECK (end_time > start_time),
    INDEX idx_shift_store_date (store_id, shift_date),
    INDEX idx_shift_user_date (user_id, shift_date),
    FOREIGN KEY (store_id) REFERENCES store(store_id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE
);

-- 4. REQUEST (Day-off requests)
CREATE TABLE request (
    request_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL DEFAULT NULL,
    review_note VARCHAR(255) NULL DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (end_date >= start_date),
    INDEX idx_request_status (status),
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES user(user_id) ON DELETE SET NULL
);

-- 5. AVAILABILITY (Weekly employee availability, 1 = Monday ... 7 = Sunday)
CREATE TABLE availability (
    availability_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    weekday TINYINT UNSIGNED NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL DEFAULT NULL,
    CHECK (weekday BETWEEN 1 AND 7),
    CHECK (end_time > start_time),
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES user(user_id) ON DELETE SET NULL
);

-- 6. ATTENDANCE (Present / Late / Sick tracking for Statistics FR-08)
CREATE TABLE attendance (
    attendance_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    type ENUM('present', 'late', 'sick') NOT NULL,
    minutes_late SMALLINT UNSIGNED NULL DEFAULT NULL,
    recorded_by INT UNSIGNED NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_attendance_user_date (user_id, attendance_date),
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES user(user_id) ON DELETE SET NULL
);

-- 7. SHIFT_POST (Open shifts and cover requests)
CREATE TABLE shift_post (
    post_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shift_id INT UNSIGNED NULL,
    store_id INT UNSIGNED NOT NULL,
    shift_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    needed TINYINT UNSIGNED NOT NULL DEFAULT 1,
    posted_by INT UNSIGNED NOT NULL,
    claimed_by INT UNSIGNED NULL,
    status ENUM('open', 'claimed', 'cancelled') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (end_time > start_time),
    INDEX idx_shift_post_status (status, shift_date),
    FOREIGN KEY (shift_id) REFERENCES shift(shift_id) ON DELETE SET NULL,
    FOREIGN KEY (store_id) REFERENCES store(store_id) ON DELETE CASCADE,
    FOREIGN KEY (posted_by) REFERENCES user(user_id) ON DELETE CASCADE,
    FOREIGN KEY (claimed_by) REFERENCES user(user_id) ON DELETE SET NULL
);

-- 8. AUDIT_LOG
CREATE TABLE audit_log (
    log_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    action VARCHAR(60) NOT NULL,
    table_name VARCHAR(60) NOT NULL,
    record_id INT UNSIGNED NOT NULL,
    reason VARCHAR(255) NULL DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_created (created_at),
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE
);

-- 9. PASSWORD_RESET (Stores SHA-256 hash of reset token only)
CREATE TABLE password_reset (
    reset_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE
);

-- 10. CHAT_GROUP (store_id NULL = Managers group)
CREATE TABLE chat_group (
    group_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    store_id INT UNSIGNED NULL,
    FOREIGN KEY (store_id) REFERENCES store(store_id) ON DELETE CASCADE
);

-- 11. MESSAGE (Supports both store group chat and 1-to-1 private messaging)
CREATE TABLE message (
    message_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_id INT UNSIGNED NULL,
    user_id INT UNSIGNED NOT NULL,
    receiver_id INT UNSIGNED NULL,
    body VARCHAR(1000) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL DEFAULT NULL,
    CHECK (
        (group_id IS NOT NULL AND receiver_id IS NULL)
        OR (group_id IS NULL AND receiver_id IS NOT NULL)
    ),
    INDEX idx_message_group (group_id, message_id),
    INDEX idx_message_private (user_id, receiver_id, message_id),
    INDEX idx_message_inbox (receiver_id, read_at),
    FOREIGN KEY (group_id) REFERENCES chat_group(group_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES user(user_id) ON DELETE CASCADE
);

-- 12. SHIFT_CHANGE (Manager proposes new date/time; applied when employee accepts)
CREATE TABLE shift_change (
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

-- 13. NOTIFICATION (Persistent alerts with "Mark all as read" support)
CREATE TABLE notification (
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
