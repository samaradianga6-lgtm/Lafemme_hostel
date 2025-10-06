-- Migration: create_rooms_payments.sql
-- Creates `rooms` and `payments` tables and optionally adds booking status fields.
-- Run this file with your MySQL client (phpMyAdmin, mysql CLI, or the provided PHP runner).

CREATE TABLE IF NOT EXISTS `rooms` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `type` VARCHAR(100) NOT NULL UNIQUE,
  `total` INT NOT NULL DEFAULT 0,
  `available` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `booking_id` INT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `method` VARCHAR(50) DEFAULT NULL,
  `reference` VARCHAR(150) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (`user_id`),
  INDEX (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Optional: add booking status and paid columns to bookings (MySQL 8+ supports IF NOT EXISTS)
ALTER TABLE `bookings`
  ADD COLUMN IF NOT EXISTS `status` VARCHAR(30) DEFAULT 'pending',
  ADD COLUMN IF NOT EXISTS `paid` TINYINT(1) DEFAULT 0;

-- Seed example room types (customize quantities as needed)
INSERT INTO `rooms` (`type`,`total`,`available`) VALUES
  ('Single', 60, 60),
  ('Double', 60, 60),
  ('Executive', 60, 60),
  ('Deluxe', 60, 60),
  ('Family', 60, 60),
  ('Studio', 60, 60)
ON DUPLICATE KEY UPDATE total = VALUES(total), available = VALUES(available);
