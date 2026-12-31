-- Synchronized clean schema (use database/schema.sql as canonical source)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fullname` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `species` ENUM('dog', 'cat') NOT NULL DEFAULT 'dog',
  `weight` DECIMAL(6,2) NOT NULL DEFAULT 1.00,
  `age_stage` ENUM('pup', 'adult', 'senior') NOT NULL DEFAULT 'adult',
  `activity_level` ENUM('low', 'normal', 'high') NOT NULL DEFAULT 'normal',
  `is_neutered` TINYINT(1) NOT NULL DEFAULT 0,
  `breed_size` ENUM('small', 'medium', 'large') NOT NULL DEFAULT 'medium',
  `food_type` ENUM('dry', 'wet') NOT NULL DEFAULT 'dry',
  `calories_per_100g` DECIMAL(6,2) NOT NULL DEFAULT 360.00,
  `meals_per_day` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `first_meal_time` VARCHAR(5) NOT NULL DEFAULT '08:00',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pets_user_id` (`user_id`),
  CONSTRAINT `fk_pets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
