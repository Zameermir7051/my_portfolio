-- ============================================================
-- Zameer Ahmad Mir Portfolio — InfinityFree MySQL Schema
-- Import this file directly into InfinityFree phpMyAdmin
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(80) NOT NULL UNIQUE,
  `salt` VARCHAR(64) NOT NULL DEFAULT '',
  `sha256_hash` VARCHAR(128) NOT NULL DEFAULT '',
  `password_hash` VARCHAR(255) NOT NULL DEFAULT '',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default Admin Login: username = admin | password = Zameer@2026
-- Change this immediately inside admin.php -> Security
INSERT INTO `admin_users` (`id`, `username`, `salt`, `sha256_hash`, `password_hash`) VALUES
(1, 'admin', 'zm_neon_2026_salt_9f3c', 'cf208e8966600faa1acf0dcd39d88b077ab50c10884571836a730dbfecaa239e', '')
ON DUPLICATE KEY UPDATE `username` = VALUES(`username`);

CREATE TABLE IF NOT EXISTS `site_profile` (
  `id` TINYINT PRIMARY KEY DEFAULT 1,
  `brand_prefix` VARCHAR(40) NOT NULL DEFAULT 'PORT',
  `brand_accent` VARCHAR(40) NOT NULL DEFAULT 'FOLIO',
  `footer_prefix` VARCHAR(40) NOT NULL DEFAULT 'ZAMEER',
  `footer_accent` VARCHAR(40) NOT NULL DEFAULT 'DEV',
  `badge_text` VARCHAR(120) NOT NULL DEFAULT 'Welcome to Zameer''s Profile',
  `first_name` VARCHAR(80) NOT NULL DEFAULT 'ZAMEER AHMAD',
  `last_name` VARCHAR(80) NOT NULL DEFAULT 'MIR',
  `subtitle` VARCHAR(180) NOT NULL DEFAULT 'BCA GRADUATE • SOFTWARE & WEB DEVELOPER',
  `bio` TEXT NOT NULL,
  `location_short` VARCHAR(160) NOT NULL DEFAULT 'Malikpora, Hakura, Anantnag',
  `location_full` VARCHAR(255) NOT NULL DEFAULT 'Malikpora, Hakura, Anantnag — PIN 192211, Jammu & Kashmir, India',
  `phone` VARCHAR(40) NOT NULL DEFAULT '+91 7051647544',
  `whatsapp` VARCHAR(30) NOT NULL DEFAULT '917051647544',
  `email` VARCHAR(160) NOT NULL DEFAULT 'zameermir7051@gmail.com',
  `facebook` VARCHAR(255) DEFAULT 'https://www.facebook.com/mir.zameer.79/',
  `github` VARCHAR(255) DEFAULT 'https://github.com/Zameermir7051',
  `linkedin` VARCHAR(255) DEFAULT 'https://www.linkedin.com/in/zameer-mir-69642914a',
  `profile_image` VARCHAR(255) NOT NULL DEFAULT 'uploads/profile.jpg',
  `resume_file` VARCHAR(255) NOT NULL DEFAULT 'uploads/Zameer-Resume.pdf',
  `resume_preview` VARCHAR(255) DEFAULT 'uploads/resume_preview.png',
  -- Notification Settings (configured inside admin.php -> Notifications)
  `smtp_host` VARCHAR(120) NOT NULL DEFAULT 'smtp.gmail.com',
  `smtp_port` INT NOT NULL DEFAULT 587,
  `smtp_user` VARCHAR(160) NOT NULL DEFAULT 'zameermir7051@gmail.com',
  `smtp_pass` VARCHAR(255) NOT NULL DEFAULT '',
  `notify_email` VARCHAR(160) NOT NULL DEFAULT 'zameermir7051@gmail.com',
  `telegram_bot_token` VARCHAR(255) NOT NULL DEFAULT '',
  `telegram_chat_id` VARCHAR(80) NOT NULL DEFAULT '',
  `ntfy_server` VARCHAR(160) NOT NULL DEFAULT 'https://ntfy.sh',
  `ntfy_topic` VARCHAR(160) NOT NULL DEFAULT '',
  `ntfy_token` VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `site_profile` (
  `id`, `bio`
) VALUES (
  1,
  'BCA graduate with a strong academic record and a passion for software development. Proficient in Java, Python, and C++, with experience in web development, database management, and mobile application development. Seeking an entry-level position in a fast-paced and innovative environment where I can use my skills and knowledge to contribute to the success of the team.'
) ON DUPLICATE KEY UPDATE `id` = 1;

CREATE TABLE IF NOT EXISTS `specializations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `label` VARCHAR(100) NOT NULL,
  `percent` TINYINT UNSIGNED NOT NULL DEFAULT 70,
  `sort_order` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `specializations` (`id`, `label`, `percent`, `sort_order`) VALUES
(1, 'UI Development', 70, 1),
(2, 'Design Concepts', 65, 2),
(3, 'Communication', 70, 3)
ON DUPLICATE KEY UPDATE `label` = VALUES(`label`);

CREATE TABLE IF NOT EXISTS `projects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(180) NOT NULL,
  `tagline` VARCHAR(180) DEFAULT '',
  `badge` VARCHAR(60) DEFAULT 'Featured Project',
  `type` VARCHAR(80) DEFAULT 'Web App',
  `url` VARCHAR(255) DEFAULT '',
  `display_url` VARCHAR(180) DEFAULT '',
  `description` TEXT NOT NULL,
  `highlights` TEXT DEFAULT NULL COMMENT 'Newline-separated highlights',
  `tags` VARCHAR(255) DEFAULT '' COMMENT 'Comma-separated tech tags',
  `image` VARCHAR(255) DEFAULT '',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `projects` (`id`, `title`, `tagline`, `badge`, `type`, `url`, `display_url`, `description`, `highlights`, `tags`, `image`, `sort_order`) VALUES
(
  1,
  'PG Life — Student Accommodation Platform',
  'Happiness per Square Foot',
  'Featured Project',
  'Full-Stack Web App',
  'https://mirzameer.site.je',
  'mirzameer.site.je',
  'A full-featured Paying Guest discovery platform built for students across Delhi, Mumbai, Bengaluru, Hyderabad, and Pune. Features multi-city and gender filtering (Male, Female, Unisex / Co-Living), verified listings with cleanliness, food, and safety ratings, transparent monthly rent comparisons, instant shortlisting, and an AJAX-powered 6-digit Email OTP signup and password recovery system.',
  'City & gender-based PG search across 5 major Indian student hubs\nAJAX 6-digit Email OTP verification & password reset workflow\nTop-rated property highlights with real amenities & rent breakdown\nFully responsive Bootstrap 5 UI with instant toast feedback',
  'PHP, Bootstrap 5, JavaScript / AJAX, HTML5 & CSS3, Email OTP Auth, MySQL',
  '',
  1
) ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

CREATE TABLE IF NOT EXISTS `skill_groups` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(120) NOT NULL,
  `category` VARCHAR(40) NOT NULL DEFAULT 'tools',
  `icon` VARCHAR(40) NOT NULL DEFAULT 'code',
  `items` TEXT NOT NULL COMMENT 'Comma-separated skills',
  `sort_order` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `skill_groups` (`id`, `title`, `category`, `icon`, `items`, `sort_order`) VALUES
(1, 'Programming Languages', 'languages', 'terminal', 'Java, Python, C++, C', 1),
(2, 'Web Development Frameworks', 'web-mobile', 'globe', 'ReactJS, AngularJS, NodeJS', 2),
(3, 'Mobile Application Development', 'web-mobile', 'smartphone', 'Android, iOS', 3),
(4, 'Database Management Systems', 'db-cloud', 'database', 'MySQL, PostgreSQL', 4),
(5, 'Cloud Computing', 'db-cloud', 'cloud', 'Amazon Web Services (AWS), Microsoft Azure, Google Cloud Platform (GCP)', 5),
(6, 'Software Development Tools', 'tools', 'wrench', 'Git, Visual Studio Code, IntelliJ IDEA', 6),
(7, 'Productivity Suite', 'tools', 'file-spreadsheet', 'MS Word, Excel, Presentation', 7)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

CREATE TABLE IF NOT EXISTS `education` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `period` VARCHAR(60) NOT NULL,
  `level` VARCHAR(80) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `institution` VARCHAR(180) NOT NULL,
  `coursework` TEXT DEFAULT NULL COMMENT 'Comma-separated coursework',
  `sort_order` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `education` (`id`, `period`, `level`, `title`, `institution`, `coursework`, `sort_order`) VALUES
(1, 'Mar 2020 – Mar 2024', 'Graduation', 'Bachelor of Computer Applications (BCA)', 'GDC Boys Anantnag, University of Kashmir', 'Software Engineering, Data Structures and Algorithms, Database Systems, Web Development, Mobile Application Development, Cloud Computing', 1),
(2, '2019', 'Higher-Secondary School', 'Higher-Secondary School', 'Govt. Higher Secondary School Hakura', '', 2),
(3, '2016', 'Secondary School', 'Secondary School', 'Public Model High School Hakura', '', 3)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

CREATE TABLE IF NOT EXISTS `inquiries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ref_code` VARCHAR(24) NOT NULL,
  `source_type` ENUM('Hire', 'Contact') NOT NULL DEFAULT 'Contact',
  `engagement_type` VARCHAR(120) DEFAULT '',
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(40) DEFAULT '',
  `company` VARCHAR(120) DEFAULT '',
  `budget` VARCHAR(80) DEFAULT '',
  `timeline` VARCHAR(80) DEFAULT '',
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `notify_status` VARCHAR(255) DEFAULT 'Saved to DB',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
