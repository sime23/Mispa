-- Mispa Database Schema
-- Created for PHP 8.x + MySQL

-- Drop tables if they exist (for clean setup)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS votes;
DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS community_members;
DROP TABLE IF EXISTS communities;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    avatar_url VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    karma INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Communities Table (communities)
CREATE TABLE communities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    icon_url VARCHAR(255) DEFAULT NULL,
    banner_url VARCHAR(255) DEFAULT NULL,
    creator_id INT NOT NULL,
    member_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_name (name),
    INDEX idx_member_count (member_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Community Members (Many-to-Many relationship)
CREATE TABLE community_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    community_id INT NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_membership (user_id, community_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (community_id) REFERENCES communities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Posts Table
CREATE TABLE posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    community_id INT NOT NULL,
    title VARCHAR(300) NOT NULL,
    content TEXT,
    link_url VARCHAR(500),
    image_path VARCHAR(255) DEFAULT NULL,
    post_type ENUM('text', 'link', 'image') DEFAULT 'text',
    score INT DEFAULT 0,
    comment_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (community_id) REFERENCES communities(id) ON DELETE CASCADE,
    INDEX idx_community (community_id),
    INDEX idx_user (user_id),
    INDEX idx_created_at (created_at),
    INDEX idx_score (score),
    FULLTEXT INDEX idx_title_content (title, content)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comments Table (Nested comments with parent_id)
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    parent_id INT DEFAULT NULL,
    content TEXT NOT NULL,
    score INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE,
    INDEX idx_post (post_id),
    INDEX idx_parent (parent_id),
    INDEX idx_user (user_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Votes Table (Prevents double voting)
CREATE TABLE votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT,
    comment_id INT,
    vote_type TINYINT NOT NULL COMMENT '1 for upvote, -1 for downvote',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_post_vote (user_id, post_id),
    UNIQUE KEY unique_comment_vote (user_id, comment_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    CHECK (vote_type IN (1, -1)),
    CHECK (post_id IS NOT NULL OR comment_id IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Data Insertion

-- Insert sample users (password: 'password123' for all except admin and michou)
INSERT INTO users (username, email, password_hash, bio, karma) VALUES
('sime', 'simebryan2003@gmail.com', '$2y$10$TPzPqDp2cDxt7pdThs6HmcN2/zZbNChHhyHVx6GiEsyNqWb/YVv/C', 'Site administrator', 1000),
('michou', 'michou@gmail.com', '$2y$10$kJgz./Uvzd6dRA8bQ87Mee7.oP5O4z.1Lll37.4r.qYhStM73L9gO', 'Community Moderator', 450),
('sarahsmith', 'sarah@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Love discussing movies and TV shows', 320),
('techguru', 'tech@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Full-stack developer | Open source contributor', 890),
('gamingfan', 'gamer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'PC gamer since 2010', 210);

-- Insert sample communities
INSERT INTO communities (name, description, creator_id, member_count) VALUES
('technology', 'Discussion about the latest in technology, gadgets, and software.', 4, 12500),
('gaming', 'All things gaming - PC, console, mobile, and more!', 5, 8900),
('movies', 'Discuss films, TV shows, and entertainment.', 3, 6700),
('programming', 'A community for programmers to share knowledge.', 4, 5400),
('askmispa', 'Ask the community anything!', 2, 15200),
('science', 'Scientific discoveries and discussions.', 1, 4300),
('funny', 'Humor and entertainment.', 2, 9800),
('worldnews', 'Global news and current events.', 1, 21000);

-- Add community memberships
INSERT INTO community_members (user_id, community_id) VALUES
(1, 1), (1, 2), (1, 3), (1, 4),
(2, 5), (2, 7), (2, 8),
(3, 3), (3, 7), (3, 8),
(4, 1), (4, 4),
(5, 2), (5, 7);

-- Insert sample posts
INSERT INTO posts (user_id, community_id, title, content, link_url, post_type, score, comment_count, created_at) VALUES
(4, 1, 'PHP 8.3 Released: What\'s New?', 'PHP 8.3 brings several exciting features including typed class constants, dynamic class constant fetch, and more. What are your thoughts on the new release?', NULL, 'text', 245, 18, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(2, 5, 'What\'s the best piece of advice you\'ve ever received?', 'Looking for some wisdom from the community. Share your best advice!', NULL, 'text', 892, 156, DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(5, 2, 'Steam Summer Sale is Live!', NULL, 'https://store.steampowered.com', 'link', 567, 42, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(3, 3, 'Oppenheimer Review: A Masterpiece', 'Christopher Nolan delivers another cinematic masterpiece. The storytelling, cinematography, and performances are all top-notch. Cillian Murphy\'s portrayal of Oppenheimer is haunting and brilliant.', NULL, 'text', 423, 67, DATE_SUB(NOW(), INTERVAL 8 HOUR)),
(4, 4, 'Best Practices for Database Design', 'Here are some key principles for designing scalable databases: 1) Normalize your data 2) Use appropriate indexing 3) Plan for growth 4) Consider query patterns', NULL, 'text', 334, 29, DATE_SUB(NOW(), INTERVAL 12 HOUR)),
(1, 8, 'Major Scientific Breakthrough in Fusion Energy', NULL, 'https://example.com/fusion-news', 'link', 1203, 89, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(2, 7, 'When you finally fix that bug after 5 hours...', NULL, 'https://i.imgur.com/funny.jpg', 'link', 2100, 45, DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(3, 3, 'Best Movies of 2024 So Far', 'Let\'s discuss the best films released this year. My top picks: 1) Dune: Part Two 2) Furiosa 3) Inside Out 2', NULL, 'text', 189, 78, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(5, 2, 'Elden Ring DLC Announced!', NULL, 'https://bandainamco.com/eldenring', 'link', 1567, 234, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(4, 1, 'AI Development: Ethics and Concerns', 'As AI continues to advance rapidly, we need to have serious discussions about ethics, job displacement, and regulation. What are your thoughts?', NULL, 'text', 678, 123, DATE_SUB(NOW(), INTERVAL 7 HOUR));

-- Insert sample comments
INSERT INTO comments (user_id, post_id, parent_id, content, score, created_at) VALUES
(2, 1, NULL, 'The typed constants feature is a game changer!', 45, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(3, 1, 1, 'Absolutely! This will help catch so many bugs at compile time.', 23, DATE_SUB(NOW(), INTERVAL 50 MINUTE)),
(5, 1, 1, 'Can\'t wait to refactor my codebase with this.', 12, DATE_SUB(NOW(), INTERVAL 45 MINUTE)),
(1, 2, NULL, '"Never stop learning" - has served me well throughout my career.', 156, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(4, 2, 4, 'Great advice! The tech industry moves so fast.', 34, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(3, 2, NULL, '"Be kind, always." Simple but powerful.', 89, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(1, 3, NULL, 'My wallet is not ready for this...', 78, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(2, 3, 7, 'Same here! So many games on my wishlist.', 23, DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(4, 4, NULL, 'Cillian Murphy was absolutely phenomenal in this role.', 67, DATE_SUB(NOW(), INTERVAL 7 HOUR)),
(5, 5, NULL, 'Don\'t forget about query optimization! Indexes are important but writing efficient queries matters too.', 45, DATE_SUB(NOW(), INTERVAL 10 HOUR)),
(2, 6, NULL, 'This is huge for clean energy!', 234, DATE_SUB(NOW(), INTERVAL 45 MINUTE)),
(3, 6, 11, 'Finally some good news about the climate!', 89, DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(4, 7, NULL, 'Relatable content right here 😂', 156, DATE_SUB(NOW(), INTERVAL 20 MINUTE)),
(1, 8, NULL, 'Dune Part Two was absolutely incredible!', 45, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(5, 9, NULL, 'Take my money! 💸', 123, DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(2, 10, NULL, 'We definitely need better AI regulation frameworks.', 67, DATE_SUB(NOW(), INTERVAL 6 HOUR));

-- Insert some votes for demonstration
INSERT INTO votes (user_id, post_id, vote_type) VALUES
(1, 1, 1), (2, 1, 1), (3, 1, 1), (4, 1, 1), (5, 1, -1),
(1, 2, 1), (2, 2, 1), (3, 2, 1), (4, 2, 1), (5, 2, 1),
(1, 3, 1), (2, 3, -1), (3, 3, 1), (4, 3, 1), (5, 3, 1),
(1, 4, 1), (2, 4, 1), (3, 4, 1), (4, 4, -1), (5, 4, 1),
(1, 5, 1), (2, 5, 1), (3, 5, 1), (4, 5, 1), (5, 5, 1),
(1, 6, 1), (2, 6, 1), (3, 6, 1), (4, 6, 1), (5, 6, 1),
(1, 7, 1), (2, 7, 1), (3, 7, 1), (4, 7, 1), (5, 7, -1),
(1, 8, 1), (2, 8, -1), (3, 8, 1), (4, 8, 1), (5, 8, 1),
(1, 9, 1), (2, 9, 1), (3, 9, 1), (4, 9, 1), (5, 9, 1),
(1, 10, -1), (2, 10, 1), (3, 10, 1), (4, 10, 1), (5, 10, 1);

-- Update user karma based on posts and comments
UPDATE users u 
SET karma = (
    SELECT COALESCE(SUM(p.score), 0) FROM posts p WHERE p.user_id = u.id
) + (
    SELECT COALESCE(SUM(c.score), 0) FROM comments c WHERE c.user_id = u.id
);








