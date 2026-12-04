-- Run once on an existing freshchoice_db to support user profile photos.
USE freshchoice_db;

ALTER TABLE user
    ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) NULL DEFAULT NULL AFTER hourly_rate;
