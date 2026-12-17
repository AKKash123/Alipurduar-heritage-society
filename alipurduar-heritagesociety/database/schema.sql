CREATE DATABASE IF NOT EXISTS alipurduar_heritage CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE alipurduar_heritage;
CREATE TABLE settings (setting_key VARCHAR(64) PRIMARY KEY, setting_value LONGTEXT NOT NULL);
CREATE TABLE daily_views (view_date DATE PRIMARY KEY, view_count INT UNSIGNED NOT NULL DEFAULT 0);
CREATE TABLE members (id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(120) NOT NULL, designation VARCHAR(120) NOT NULL, email VARCHAR(150) DEFAULT '', phone VARCHAR(40) DEFAULT '', role_type ENUM('executive','researcher','volunteer','patron') DEFAULT 'executive', joined_date DATE DEFAULT NULL, bio TEXT, status ENUM('active','inactive') DEFAULT 'active');
CREATE TABLE notices (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL, notice_date DATE NOT NULL, summary TEXT, pdf_filename VARCHAR(255) DEFAULT NULL, pdf_original_name VARCHAR(255) DEFAULT NULL, is_active TINYINT(1) DEFAULT 1);
INSERT INTO settings VALUES ('socialFacebook','https://facebook.com/'),('socialInstagram','https://instagram.com/'),('socialYouTube','https://youtube.com/'),('socialX','https://x.com/');
INSERT INTO members (full_name,designation,email,phone,role_type,joined_date,status) VALUES ('Dr. Subrata Ghosh','President','president@alipurduarheritage.org','+91 98000 11101','executive','2018-04-10','active');
