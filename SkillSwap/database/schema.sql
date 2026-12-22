-- CREATE DATABASE IF NOT EXISTS skillswap;
-- USE skillswap;

-- 1. USERS TABLE
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    bio TEXT NULL,
    profile_pic VARCHAR(255) DEFAULT 'default_avatar.svg',
    social_github VARCHAR(255) DEFAULT '',
    social_linkedin VARCHAR(255) DEFAULT '',
    social_twitter VARCHAR(255) DEFAULT '',
    reputation DECIMAL(3,2) DEFAULT 5.00,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. CATEGORIES TABLE
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    icon VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. SKILLS TABLE
CREATE TABLE IF NOT EXISTS skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    type ENUM('offer', 'want') NOT NULL, -- offer = skill they can teach, want = skill they want to learn
    level ENUM('Beginner', 'Intermediate', 'Expert') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. EXCHANGE REQUESTS TABLE
CREATE TABLE IF NOT EXISTS exchange_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    offered_skill_id INT NOT NULL, -- The skill the sender offers to teach
    wanted_skill_id INT NOT NULL,  -- The skill the sender wants to learn from the receiver
    status ENUM('pending', 'accepted', 'rejected', 'completed') DEFAULT 'pending',
    message TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (offered_skill_id) REFERENCES skills(id) ON DELETE CASCADE,
    FOREIGN KEY (wanted_skill_id) REFERENCES skills(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. MESSAGES TABLE (CHATS)
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    sender_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES exchange_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. FEEDBACK TABLE
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    reviewer_id INT NOT NULL,
    reviewee_id INT NOT NULL,
    rating INT NOT NULL,
    comment TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES exchange_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewee_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. NOTIFICATIONS TABLE
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL, -- 'request_sent', 'request_accepted', 'request_rejected', 'request_completed', 'message', 'feedback'
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    link VARCHAR(255) DEFAULT '',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ==================================================
-- SEED DATA
-- ==================================================

-- Seed categories
INSERT INTO categories (id, name, icon) VALUES
(1, 'Technology & Coding', 'fa-code'),
(2, 'Music & Instruments', 'fa-music'),
(3, 'Languages', 'fa-language'),
(4, 'Design & Creative Arts', 'fa-paint-brush'),
(5, 'Academics & Science', 'fa-book'),
(6, 'Business & Marketing', 'fa-briefcase'),
(7, 'Health & Fitness', 'fa-heartbeat'),
(8, 'Culinary & Cooking', 'fa-utensils')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Seed users
-- All default passwords are 'password123' (hashed using BCRYPT)
-- Admin password is 'admin123' (hashed using BCRYPT)
INSERT INTO users (id, name, username, email, password, bio, profile_pic, reputation, role) VALUES
(1, 'John Doe', 'john_doe', 'john@example.com', '$2y$10$w3qW7b9mZtEw9v/e8GZtNu5Hq.k89a1qO77Uo5KqFkQ1.w5G8yJ.e', 'Full Stack Developer who loves teaching programming and building web tools. Looking to learn Spanish and improve culinary skills.', 'default_avatar.svg', 5.00, 'user'),
(2, 'Jane Smith', 'jane_smith', 'jane@example.com', '$2y$10$w3qW7b9mZtEw9v/e8GZtNu5Hq.k89a1qO77Uo5KqFkQ1.w5G8yJ.e', 'Native Spanish speaker with a passion for pedagogy. Wanting to learn python coding and web design.', 'default_avatar.svg', 5.00, 'user'),
(3, 'Alex Johnson', 'alex_j', 'alex@example.com', '$2y$10$w3qW7b9mZtEw9v/e8GZtNu5Hq.k89a1qO77Uo5KqFkQ1.w5G8yJ.e', 'Jazz guitarist and music teacher. Ready to teach beginner and advanced guitar in exchange for digital marketing skills.', 'default_avatar.svg', 5.00, 'user'),
(4, 'Sarah Lee', 'sarah_l', 'sarah@example.com', '$2y$10$w3qW7b9mZtEw9v/e8GZtNu5Hq.k89a1qO77Uo5KqFkQ1.w5G8yJ.e', 'Digital marketer specialized in SEO, SEM, and Content Strategy. Looking to learn photography and basic French.', 'default_avatar.svg', 5.00, 'user'),
(5, 'Admin User', 'admin', 'admin@skillswap.com', '$2y$10$iZ9vXoKex1LpYwZgL0K5fOu9P.3h4qR1U9H1v2K3mYy9i5g3vW2Fe', 'SkillSwap Platform Administrator.', 'default_avatar.svg', 5.00, 'admin')
ON DUPLICATE KEY UPDATE username=VALUES(username);

-- Seed skills for John Doe (id: 1)
-- Offers: Web Development, Wants: Spanish, French
INSERT INTO skills (id, user_id, category_id, title, description, type, level) VALUES
(1, 1, 1, 'Full-Stack Web Development', 'Can teach HTML, CSS, JavaScript, PHP, and MySQL. I can help you build your first responsive web application.', 'offer', 'Expert'),
(2, 1, 3, 'Spanish Language', 'Looking for a native or fluent Spanish speaker to help me practice conversational Spanish.', 'want', 'Beginner'),
(3, 1, 8, 'French Pastry Baking', 'Want to learn the secrets of baking French croissants and macarons.', 'want', 'Beginner')
ON DUPLICATE KEY UPDATE title=VALUES(title);

-- Seed skills for Jane Smith (id: 2)
-- Offers: Spanish, Wants: Web Development, Music
INSERT INTO skills (id, user_id, category_id, title, description, type, level) VALUES
(4, 2, 3, 'Conversational Spanish', 'Native speaker from Madrid. Can help you with grammar, pronunciation, and everyday speaking practice.', 'offer', 'Expert'),
(5, 2, 1, 'Python Programming', 'I want to learn Python for data analysis and automating daily tasks.', 'want', 'Beginner'),
(6, 2, 1, 'Web Development Basics', 'I want to build my personal portfolio website and learn CSS styling.', 'want', 'Beginner')
ON DUPLICATE KEY UPDATE title=VALUES(title);

-- Seed skills for Alex Johnson (id: 3)
-- Offers: Guitar, Wants: Digital Marketing
INSERT INTO skills (id, user_id, category_id, title, description, type, level) VALUES
(7, 3, 2, 'Acoustic & Electric Guitar', 'Professional guitarist. Can teach chord progressions, scales, music theory, and improvisation.', 'offer', 'Expert'),
(8, 3, 6, 'Digital Marketing & SEO', 'Looking to learn how to drive traffic to my music lessons website using SEO and social ads.', 'want', 'Intermediate')
ON DUPLICATE KEY UPDATE title=VALUES(title);

-- Seed skills for Sarah Lee (id: 4)
-- Offers: SEO & Copywriting, Wants: Guitar
INSERT INTO skills (id, user_id, category_id, title, description, type, level) VALUES
(9, 4, 6, 'SEO and Content Strategy', 'Can teach you how to write search-engine-optimized content and build a robust organic growth plan.', 'offer', 'Expert'),
(10, 4, 2, 'Acoustic Guitar', 'Want to learn basic chords to play campfire songs on the acoustic guitar.', 'want', 'Beginner')
ON DUPLICATE KEY UPDATE title=VALUES(title);
