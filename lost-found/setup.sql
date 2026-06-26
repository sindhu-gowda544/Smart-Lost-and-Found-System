-- ============================================
--  FindIt — Smart Lost & Found Database Setup
--  Run this script once to initialize the DB
-- ============================================

CREATE DATABASE IF NOT EXISTS lost_found_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lost_found_db;

CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('lost', 'found') NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(50) DEFAULT 'other',
    location VARCHAR(255),
    date_occurred DATE,
    contact_name VARCHAR(150),
    contact_email VARCHAR(150),
    contact_phone VARCHAR(50),
    image_path VARCHAR(500),
    status ENUM('active', 'resolved') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS claims (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    claimant_name VARCHAR(150),
    claimant_email VARCHAR(150),
    claimant_phone VARCHAR(50),
    claim_description TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample lost items
INSERT INTO items (type, name, description, category, location, date_occurred, contact_name, contact_email, status) VALUES
('lost', 'Black iPhone 15 Pro', 'Space black iPhone 15 Pro with a cracked screen protector. Lock screen shows a photo of a dog.', 'electronics', 'Central Park, near the Great Lawn', '2024-01-15', 'Alex Johnson', 'alex@example.com', 'active'),
('lost', 'Brown Leather Wallet', 'Bifold wallet with initials "MK" embossed. Contains several cards and a family photo.', 'wallet', 'Times Square subway station', '2024-01-16', 'Maria Kim', 'maria@example.com', 'active'),
('lost', 'Gold Wedding Ring', 'Plain gold band, size 7, engraved inside with "Forever Yours - 2018"', 'jewelry', 'Riverside Park jogging trail', '2024-01-17', 'David Chen', 'david@example.com', 'active'),
('lost', 'Blue Jansport Backpack', 'Navy blue backpack with a small keychain of the Eiffel Tower. Contains textbooks and a laptop charger.', 'bags', 'Columbia University Library', '2024-01-18', 'Sarah Park', 'sarah@example.com', 'active'),
('lost', 'Ray-Ban Aviator Sunglasses', 'Gold frame with green lenses. Comes in a brown leather case.', 'glasses', 'Chelsea Market food hall', '2024-01-19', 'Tom Wilson', 'tom@example.com', 'active');

-- Sample found items
INSERT INTO items (type, name, description, category, location, date_occurred, contact_name, contact_email, status) VALUES
('found', 'Set of Keys', 'Key ring with 4 keys and a Volkswagen car key fob. Has a small red lanyard.', 'keys', 'Brooklyn Bridge Park, Pier 1', '2024-01-15', 'Emma Davis', 'emma@example.com', 'active'),
('found', 'Purple Umbrella', 'Folding umbrella, purple with white polka dots. Found near bench.', 'other', 'Grand Central Terminal, main concourse', '2024-01-16', 'James Lee', 'james@example.com', 'active'),
('found', 'MacBook Air Charger', 'MagSafe 2 charger, 45W. Found at a table.', 'electronics', 'Starbucks on 42nd Street', '2024-01-17', 'Lucy Brown', 'lucy@example.com', 'active'),
('found', 'Passport (Indian)', 'Indian passport found. Owner please contact with identification.', 'documents', 'JFK Airport Terminal 4', '2024-01-18', 'Security Office', 'security@jfk.example.com', 'active'),
('found', 'Orange Tabby Cat', 'Friendly adult cat, no collar, found wandering. Healthy, well-fed.', 'pets', 'Prospect Park, near the dog beach', '2024-01-19', 'Nina Patel', 'nina@example.com', 'active');

-- One resolved item
INSERT INTO items (type, name, description, category, location, date_occurred, contact_name, contact_email, status) VALUES
('lost', 'Vintage Camera', 'Canon AE-1 film camera with a 50mm lens. Has a sticker on the bottom.', 'electronics', 'Brooklyn Flea Market', '2024-01-10', 'Chris Moore', 'chris@example.com', 'resolved');
