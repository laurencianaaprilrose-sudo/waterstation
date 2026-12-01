-- Run this ONLY if you already imported the old database.sql
USE water_station;
ALTER TABLE users ADD verified TINYINT DEFAULT 0, ADD otp_hash VARCHAR(255) NULL, ADD otp_expires INT DEFAULT 0, ADD otp_attempts INT DEFAULT 0, ADD otp_sent_at INT DEFAULT 0;
UPDATE users SET verified=1;
