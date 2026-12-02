-- ROOMORA - Student Accommodation Finder Platform
-- MySQL Database Schema & Demo Seed Data
-- Engine: InnoDB | Charset: utf8mb4

CREATE DATABASE IF NOT EXISTS `roomora_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `roomora_db`;

-- --------------------------------------------------------
-- 1. Users Table (Students, Property Owners, Admins)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL UNIQUE,
  `phone` VARCHAR(25) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'owner', 'admin') NOT NULL DEFAULT 'student',
  `college_name` VARCHAR(180) DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `profile_image` VARCHAR(255) DEFAULT NULL,
  `reset_token` VARCHAR(128) DEFAULT NULL,
  `reset_expires_at` DATETIME DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_city` (`city`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Properties Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `properties` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `owner_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `property_type` ENUM('PG', 'Hostel', 'Private Room', 'Shared Room', 'Flat') NOT NULL DEFAULT 'PG',
  `sharing_type` ENUM('Single', 'Double', 'Triple', 'Private') NOT NULL DEFAULT 'Double',
  `gender_preference` ENUM('Male', 'Female', 'Unisex') NOT NULL DEFAULT 'Unisex',
  `description` TEXT NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `locality` VARCHAR(150) NOT NULL,
  `nearby_college` VARCHAR(180) DEFAULT NULL,
  `address` VARCHAR(255) NOT NULL,
  `latitude` DECIMAL(10, 7) NOT NULL DEFAULT 18.5204000,
  `longitude` DECIMAL(10, 7) NOT NULL DEFAULT 73.8567000,
  `monthly_rent` INT UNSIGNED NOT NULL,
  `security_deposit` INT UNSIGNED NOT NULL DEFAULT 0,
  `food_included` TINYINT(1) NOT NULL DEFAULT 0,
  `electricity_included` TINYINT(1) NOT NULL DEFAULT 0,
  `furnished_status` ENUM('Furnished', 'Semi-Furnished', 'Unfurnished') NOT NULL DEFAULT 'Furnished',
  `facilities` TEXT DEFAULT NULL COMMENT 'Comma-separated facilities list',
  `rules` TEXT DEFAULT NULL,
  `availability_status` ENUM('Available', 'Limited Seats', 'Occupied') NOT NULL DEFAULT 'Available',
  `available_beds` INT UNSIGNED NOT NULL DEFAULT 1,
  `approval_status` ENUM('pending', 'approved', 'rejected', 'suspended') NOT NULL DEFAULT 'pending',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_properties_owner` FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_prop_city` (`city`),
  INDEX `idx_prop_type` (`property_type`),
  INDEX `idx_prop_rent` (`monthly_rent`),
  INDEX `idx_prop_approval` (`approval_status`, `is_active`),
  INDEX `idx_prop_coords` (`latitude`, `longitude`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Property Images Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `property_images` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `property_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_prop_images_property` FOREIGN KEY (`property_id`) REFERENCES `properties`(`id`) ON DELETE CASCADE,
  INDEX `idx_prop_img_prop` (`property_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Reviews Table (6 Rating Categories + Verified Stay)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `property_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `cleanliness_rating` TINYINT UNSIGNED NOT NULL,
  `location_rating` TINYINT UNSIGNED NOT NULL,
  `food_rating` TINYINT UNSIGNED NOT NULL,
  `facilities_rating` TINYINT UNSIGNED NOT NULL,
  `owner_rating` TINYINT UNSIGNED NOT NULL,
  `value_rating` TINYINT UNSIGNED NOT NULL,
  `overall_rating` DECIMAL(3, 2) NOT NULL,
  `comment` TEXT NOT NULL,
  `is_verified_stay` TINYINT(1) NOT NULL DEFAULT 0,
  `helpful_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('active', 'reported', 'removed') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_reviews_property` FOREIGN KEY (`property_id`) REFERENCES `properties`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `uniq_student_property_review` (`property_id`, `student_id`),
  INDEX `idx_reviews_prop_status` (`property_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Review Images Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `review_images` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `review_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_review_images_review` FOREIGN KEY (`review_id`) REFERENCES `reviews`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Enquiries Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `enquiries` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `property_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `owner_id` INT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `move_in_date` DATE DEFAULT NULL,
  `owner_reply` TEXT DEFAULT NULL,
  `status` ENUM('pending', 'replied', 'closed') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_enquiries_property` FOREIGN KEY (`property_id`) REFERENCES `properties`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enquiries_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enquiries_owner` FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_enq_student` (`student_id`),
  INDEX `idx_enq_owner` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Wishlists Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `wishlists` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_wishlist_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wishlist_property` FOREIGN KEY (`property_id`) REFERENCES `properties`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `uniq_wishlist` (`student_id`, `property_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Reports Table (Properties & Reviews)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reports` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `property_id` INT UNSIGNED DEFAULT NULL,
  `review_id` INT UNSIGNED DEFAULT NULL,
  `reported_by` INT UNSIGNED NOT NULL,
  `reason` VARCHAR(120) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `status` ENUM('open', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_reports_property` FOREIGN KEY (`property_id`) REFERENCES `properties`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reports_review` FOREIGN KEY (`review_id`) REFERENCES `reviews`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reports_user` FOREIGN KEY (`reported_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_reports_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 9. Notifications Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_notif_user_read` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 10. Roommate Finder Posts Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roommate_posts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `locality` VARCHAR(150) NOT NULL,
  `nearby_college` VARCHAR(180) DEFAULT NULL,
  `budget_max` INT UNSIGNED NOT NULL,
  `gender_preference` ENUM('Male', 'Female', 'Any') NOT NULL DEFAULT 'Any',
  `move_in_month` VARCHAR(60) NOT NULL,
  `description` TEXT NOT NULL,
  `contact_phone` VARCHAR(30) DEFAULT NULL,
  `status` ENUM('active', 'closed') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_roommate_student` FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_roommate_city` (`city`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- SEED DATA
-- Demo password for all accounts below is: password
-- Hash generated via PHP password_hash('password', PASSWORD_BCRYPT)
-- --------------------------------------------------------

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `role`, `college_name`, `city`, `is_active`) VALUES
(1, 'Roomora Admin', 'admin@roomora.in', '9800000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, 'Pune', 1),
(2, 'Rajesh Deshmukh', 'owner@roomora.in', '9822011223', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner', NULL, 'Pune', 1),
(3, 'Snehal Patil', 'snehal.owner@roomora.in', '9823044556', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner', NULL, 'Shirpur', 1),
(4, 'Aarav Sharma', 'student@roomora.in', '9765012345', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'NMIMS Shirpur', 'Shirpur', 1),
(5, 'Priya Kulkarni', 'priya.student@roomora.in', '9765098765', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'COEP Technological University', 'Pune', 1);

INSERT INTO `properties` (
  `id`, `owner_id`, `title`, `property_type`, `sharing_type`, `gender_preference`,
  `description`, `city`, `locality`, `nearby_college`, `address`,
  `latitude`, `longitude`, `monthly_rent`, `security_deposit`,
  `food_included`, `electricity_included`, `furnished_status`,
  `facilities`, `rules`, `availability_status`, `available_beds`,
  `approval_status`, `is_active`, `is_featured`
) VALUES
(1, 3, 'Scholars Hive Boys & Co-Ed PG near NMIMS', 'PG', 'Double', 'Male',
 'Modern student PG just 600m from NMIMS Shirpur campus gate. Spacious twin-sharing rooms with dedicated study desks, high-speed fiber Wi-Fi, home-style hygienic mess, and 24/7 CCTV security.',
 'Shirpur', 'Mukesh Patel Nagar', 'NMIMS Shirpur', 'Plot 14, Near NMIMS Main Gate, Shirpur, Maharashtra 425405',
 21.3526000, 74.8805000, 5800, 8000, 1, 1, 'Furnished',
 'Wi-Fi,Food / Mess,CCTV,24/7 Water,Power Backup,Study Table,Housekeeping,Parking',
 'Entry gate closes at 11:00 PM. No smoking or alcohol inside premises. Visitors allowed in common lounge only.',
 'Available', 6, 'approved', 1, 1),

(2, 3, 'Sunbeam Girls Hostel — Tapi Road', 'Hostel', 'Double', 'Female',
 'Safe, bright, and well-ventilated hostel exclusively for female students. Includes warden on premises, nutritious 3-times meals, laundry service, and biometric entry.',
 'Shirpur', 'Tapi Road', 'NMIMS Shirpur', '22 Tapi Campus Avenue, Shirpur, Maharashtra 425405',
 21.3489000, 74.8762000, 6200, 7500, 1, 1, 'Furnished',
 'Wi-Fi,AC,Attached Bathroom,Laundry,Food / Mess,CCTV,24/7 Water,Power Backup,Housekeeping,Study Table,Washing Machine',
 'Biometric attendance after 10:30 PM. Parents must inform warden for overnight leave.',
 'Limited Seats', 2, 'approved', 1, 1),

(3, 2, 'YellowBrick Student Residences — Hinjewadi Phase 1', 'PG', 'Double', 'Unisex',
 'Premium co-living style student PG in Hinjewadi Phase 1 with separate wings for boys and girls. Close to Symbiosis and IT park shuttle stops.',
 'Pune', 'Hinjewadi Phase 1', 'Symbiosis Institute (SIOM)', 'Lane 3, Wakad-Hinjewadi Link Road, Pune 411057',
 18.5913000, 73.7389000, 7200, 12000, 1, 0, 'Furnished',
 'Wi-Fi,AC,Attached Bathroom,Laundry,Food / Mess,Parking,CCTV,24/7 Water,Power Backup,Housekeeping,Study Table,Washing Machine',
 '1 month notice before vacating. Quiet hours after 11:00 PM.',
 'Available', 8, 'approved', 1, 1),

(4, 2, 'Shivajinagar Scholar Single Studio Room', 'Private Room', 'Private', 'Unisex',
 'Independent furnished private room ideal for COEP and Fergusson College students who prefer quiet study space with attached bath and balcony.',
 'Pune', 'Shivajinagar', 'COEP Technological University', '45 Ghole Road, Shivajinagar, Pune 411004',
 18.5284000, 73.8478000, 11500, 20000, 0, 0, 'Furnished',
 'Wi-Fi,Attached Bathroom,Parking,CCTV,24/7 Water,Power Backup,Study Table',
 'No loud music. Keep common staircase clean.',
 'Available', 3, 'approved', 1, 1),

(5, 2, 'Kothrud Budget Triple Sharing Hostel', 'Shared Room', 'Triple', 'Male',
 'Super affordable shared accommodation walking distance from MIT-WPU Kothrud. Clean bunk/single cots, high-speed Wi-Fi, and nearby tiffin centers.',
 'Pune', 'Kothrud', 'MIT-WPU Pune', '18 Paud Road, Near Rambaug Colony, Kothrud, Pune 411038',
 18.5074000, 73.8077000, 3800, 5000, 0, 1, 'Semi-Furnished',
 'Wi-Fi,Parking,24/7 Water,Study Table,CCTV',
 'Rent due by 5th of every month. Two-wheeler parking included.',
 'Available', 5, 'approved', 1, 0),

(6, 2, 'Vile Parle West Student Flat (2BHK Shared)', 'Flat', 'Double', 'Female',
 'Spacious 2BHK student apartment 500m from NMIMS Mumbai & Mithibai College. Fully equipped kitchen, washing machine, AC bedrooms, and high-speed broadband.',
 'Mumbai', 'Vile Parle West', 'NMIMS Mumbai', 'Flat 302, Gulmohar Cross Road, Vile Parle West, Mumbai 400056',
 19.1031000, 72.8367000, 16500, 30000, 0, 0, 'Furnished',
 'Wi-Fi,AC,Attached Bathroom,Washing Machine,CCTV,24/7 Water,Power Backup,Housekeeping,Study Table',
 'Society rules apply. Female students only.',
 'Limited Seats', 2, 'approved', 1, 1),

(7, 3, 'College Road Bright PG — Nashik', 'PG', 'Double', 'Male',
 'Well-maintained PG right off College Road, Nashik. Ideal for KTHM and KKWIEER students with easy city bus connectivity and homemade dinner.',
 'Nashik', 'College Road', 'KKWIEER Nashik', '9 Kulkarni Garden, College Road, Nashik 422005',
 20.0063000, 73.7634000, 5500, 6000, 1, 1, 'Furnished',
 'Wi-Fi,Food / Mess,Parking,CCTV,24/7 Water,Study Table,Housekeeping',
 'No overnight guests without prior permission.',
 'Available', 4, 'approved', 1, 0),

(8, 2, 'Powai Campus Edge Executive Room', 'Private Room', 'Single', 'Unisex',
 'Private air-conditioned single occupancy room near IIT Bombay main gate with workspace, ergonomic chair, and daily housekeeping.',
 'Mumbai', 'Powai', 'IIT Bombay', 'A-12 Lakeview Lane, Adi Shankaracharya Marg, Powai, Mumbai 400076',
 19.1296000, 72.9133000, 18500, 35000, 0, 0, 'Furnished',
 'Wi-Fi,AC,Attached Bathroom,Laundry,CCTV,24/7 Water,Power Backup,Housekeeping,Study Table,Washing Machine',
 '11 months student agreement preferred.',
 'Available', 2, 'pending', 1, 0);

INSERT INTO `property_images` (`property_id`, `image_path`, `is_primary`) VALUES
(1, 'uploads/properties/demo-pg-1.svg', 1),
(1, 'uploads/properties/demo-study-1.svg', 0),
(2, 'uploads/properties/demo-hostel-2.svg', 1),
(2, 'uploads/properties/demo-study-1.svg', 0),
(3, 'uploads/properties/demo-pg-3.svg', 1),
(3, 'uploads/properties/demo-study-1.svg', 0),
(4, 'uploads/properties/demo-room-4.svg', 1),
(5, 'uploads/properties/demo-shared-5.svg', 1),
(6, 'uploads/properties/demo-flat-6.svg', 1),
(7, 'uploads/properties/demo-pg-7.svg', 1),
(8, 'uploads/properties/demo-room-4.svg', 1);

INSERT INTO `reviews` (
  `id`, `property_id`, `student_id`,
  `cleanliness_rating`, `location_rating`, `food_rating`, `facilities_rating`, `owner_rating`, `value_rating`,
  `overall_rating`, `comment`, `is_verified_stay`, `helpful_count`, `status`
) VALUES
(1, 1, 4, 5, 5, 4, 5, 5, 5, 4.83,
 'Stayed here during my second year at NMIMS Shirpur. Walking to campus takes barely 7 minutes. Wi-Fi speed is great for online classes and dinner tastes like home.',
 1, 14, 'active'),
(2, 3, 5, 5, 4, 4, 5, 5, 4, 4.50,
 'Very clean rooms and responsive owner. Bus stop for Hinjewadi and Pune city is right outside the lane. AC and washing machine work smoothly.',
 1, 9, 'active'),
(3, 4, 5, 5, 5, 3, 4, 5, 4, 4.33,
 'Super peaceful single room right near COEP! No mess included so food rating is neutral, plenty of great cafes nearby.',
 1, 6, 'active'),
(4, 2, 4, 5, 5, 5, 5, 4, 5, 4.83,
 'My sister stayed at Sunbeam Hostel for a full academic year. Very secure environment, prompt maintenance, and good mess hygiene.',
 0, 5, 'active');

INSERT INTO `wishlists` (`student_id`, `property_id`) VALUES
(4, 1),
(4, 3),
(5, 4);

INSERT INTO `enquiries` (`property_id`, `student_id`, `owner_id`, `message`, `move_in_date`, `owner_reply`, `status`) VALUES
(1, 4, 3, 'Hi, I am joining NMIMS Shirpur this July. Is a double-sharing room with balcony available?', '2026-07-01', 'Yes Aarav! We have 2 balcony double rooms open. You can visit between 10 AM and 6 PM.', 'replied'),
(4, 5, 2, 'Hello, is two-wheeler covered parking available at Shivajinagar Studio?', '2026-08-01', NULL, 'pending');

INSERT INTO `notifications` (`user_id`, `title`, `message`, `link`, `is_read`) VALUES
(4, 'Owner Replied to Your Enquiry', 'Snehal Patil replied regarding Scholars Hive Boys & Co-Ed PG near NMIMS.', 'student-dashboard.php#enquiries', 0),
(3, 'New Property Live', 'Your listing Sunbeam Girls Hostel is live and receiving views.', 'owner-dashboard.php', 1),
(1, '1 Property Pending Verification', 'Powai Campus Edge Executive Room is awaiting your admin approval.', 'admin-dashboard.php', 0);

INSERT INTO `roommate_posts` (`student_id`, `city`, `locality`, `nearby_college`, `budget_max`, `gender_preference`, `move_in_month`, `description`, `contact_phone`, `status`) VALUES
(4, 'Shirpur', 'Mukesh Patel Nagar', 'NMIMS Shirpur', 6000, 'Male', 'July 2026',
 'Looking for a neat, studious roommate (B.Tech CS) to share a twin PG room within 1km of NMIMS Shirpur.',
 '9765012345', 'active'),
(5, 'Pune', 'Shivajinagar', 'COEP Technological University', 9000, 'Female', 'August 2026',
 'Looking for 1 female flatmate for a 2BHK near Ghole Road / FC Road. Quiet study-friendly environment.',
 '9765098765', 'active');
