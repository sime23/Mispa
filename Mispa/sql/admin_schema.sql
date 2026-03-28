-- Admin Dashboard & Moderator Tools Schema Update
-- Run this after the initial database.sql

-- ============================================
-- Task 1: Add role column to users table
-- ============================================
ALTER TABLE users 
ADD COLUMN role ENUM('user', 'moderator', 'admin') DEFAULT 'user' AFTER karma,
ADD COLUMN is_banned TINYINT(1) DEFAULT 0 AFTER role,
ADD COLUMN banned_at TIMESTAMP NULL AFTER is_banned,
ADD COLUMN banned_reason TEXT AFTER banned_at;

-- Update existing users to 'user' role
UPDATE users SET role = 'user' WHERE role IS NULL;

-- Set admin account (change 'admin' to your username)
UPDATE users SET role = 'admin' WHERE username = 'sime';

-- ============================================
-- Task 1: Create reports table
-- ============================================
CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT NOT NULL,
    post_id INT NULL,
    comment_id INT NULL,
    reason VARCHAR(100) NOT NULL,
    details TEXT,
    status ENUM('pending', 'resolved', 'dismissed') DEFAULT 'pending',
    resolved_by INT NULL,
    resolved_at TIMESTAMP NULL,
    resolution_note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_post (post_id),
    INDEX idx_comment (comment_id),
    INDEX idx_reporter (reporter_id),
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL,
    CHECK (post_id IS NOT NULL OR comment_id IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Task 1: Create site_settings table
-- ============================================
CREATE TABLE site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_type ENUM('string', 'integer', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT NULL,
    INDEX idx_key (setting_key),
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default site settings
INSERT INTO site_settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', 'Mispa', 'string', 'The name of the website displayed in the header and title'),
('site_description', 'A modern discussion platform', 'string', 'Meta description for SEO'),
('accent_color', '#FF4500', 'string', 'Primary accent color (orange by default)'),
('maintenance_mode', '0', 'boolean', 'Enable maintenance mode (0 = off, 1 = on)'),
('allow_registration', '1', 'boolean', 'Allow new user registrations'),
('posts_per_page', '25', 'integer', 'Number of posts to display per page'),
('comments_per_page', '50', 'integer', 'Number of comments to display per page'),
('max_report_reason_length', '500', 'integer', 'Maximum characters for report details'),
('auto_moderation_enabled', '0', 'boolean', 'Enable automatic content moderation'),
('contact_email', 'admin@mispa.com', 'string', 'Contact email for site administrators');

-- ============================================
-- Task 3: Create audit_logs table
-- ============================================
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_type ENUM('user', 'post', 'comment', 'community', 'report', 'setting') NOT NULL,
    target_id INT NULL,
    old_value TEXT,
    new_value TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_target (target_type, target_id),
    INDEX idx_created (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Create warnings table for moderator warnings
-- ============================================
CREATE TABLE user_warnings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    warned_by INT NOT NULL,
    reason TEXT NOT NULL,
    post_id INT NULL,
    comment_id INT NULL,
    is_acknowledged TINYINT(1) DEFAULT 0,
    acknowledged_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_warned_by (warned_by),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (warned_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE SET NULL,
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Update existing data for new schema
-- ============================================

-- Set some users as moderators for demo
UPDATE users SET role = 'moderator' WHERE username = 'michou';

-- Add sample reports for demonstration
INSERT INTO reports (reporter_id, post_id, comment_id, reason, details, status, created_at) VALUES
(2, 7, NULL, 'spam', 'This post appears to be spam content', 'pending', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(3, 10, NULL, 'harassment', 'Inappropriate language targeting other users', 'pending', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(4, NULL, 2, 'misinformation', 'This comment contains false information', 'pending', DATE_SUB(NOW(), INTERVAL 1 HOUR));

-- Add sample audit logs
INSERT INTO audit_logs (user_id, action, target_type, target_id, new_value, created_at) VALUES
(1, 'user_role_changed', 'user', 2, 'Changed role from user to moderator', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'post_deleted', 'post', 5, 'Deleted post for violating community guidelines', DATE_SUB(NOW(), INTERVAL 12 HOUR)),
(1, 'setting_updated', 'setting', 1, 'Changed site_name to "Mispa"', DATE_SUB(NOW(), INTERVAL 2 DAY));








