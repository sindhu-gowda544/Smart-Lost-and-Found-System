<?php
require_once 'config.php';

// PDO connection
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// Initialize DB tables
function initDB() {
    $pdo = getDB();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('user','admin') DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Seed demo accounts if users table is empty
    $count = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count == 0) {
        $pdo->exec("
            INSERT INTO users (name, email, password_hash, role) VALUES
            ('Demo User',  'user@findit.com',  '" . password_hash('password123', PASSWORD_DEFAULT) . "', 'user'),
            ('Admin',      'admin@findit.com', '" . password_hash('admin123',    PASSWORD_DEFAULT) . "', 'admin')
        ");
    }

    $pdo->exec("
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
    ");
}

// Get items with optional search + filters
function getItems($search = '', $type = 'all', $category = 'all') {
    $pdo = getDB();
    $where = [];
    $params = [];

    if ($type !== 'all') {
        $where[] = 'type = :type';
        $params[':type'] = $type;
    }
    if ($category !== 'all') {
        $where[] = 'category = :category';
        $params[':category'] = $category;
    }
    if ($search) {
        $where[] = '(name LIKE :search OR description LIKE :search OR location LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    $sql = 'SELECT * FROM items';
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY created_at DESC LIMIT 100';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Report a new item
function reportItem($data, $files) {
    $pdo = getDB();

    // Validate required fields
    $required = ['type', 'name', 'location', 'contact_name', 'contact_email'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return ['success' => false, 'message' => "Field '$field' is required."];
        }
    }

    // Handle image upload
    $imagePath = null;
    if (!empty($files['item_image']['tmp_name'])) {
        $file = $files['item_image'];
        if ($file['size'] > MAX_FILE_SIZE) {
            return ['success' => false, 'message' => 'Image too large. Max 5MB.'];
        }
        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, ALLOWED_TYPES)) {
            return ['success' => false, 'message' => 'Invalid image type. Use JPG, PNG, or WebP.'];
        }
        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('item_', true) . '.' . $ext;
        $dest = UPLOAD_DIR . $filename;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $imagePath = $dest;
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO items (type, name, description, category, location, date_occurred, contact_name, contact_email, contact_phone, image_path)
        VALUES (:type, :name, :description, :category, :location, :date_occurred, :contact_name, :contact_email, :contact_phone, :image_path)
    ");

    $stmt->execute([
        ':type'          => $data['type'],
        ':name'          => trim($data['name']),
        ':description'   => trim($data['description'] ?? ''),
        ':category'      => $data['category'] ?? 'other',
        ':location'      => trim($data['location']),
        ':date_occurred' => $data['date_occurred'] ?? null,
        ':contact_name'  => trim($data['contact_name']),
        ':contact_email' => trim($data['contact_email']),
        ':contact_phone' => trim($data['contact_phone'] ?? ''),
        ':image_path'    => $imagePath,
    ]);

    $type = $data['type'] === 'lost' ? 'lost item' : 'found item';
    return ['success' => true, 'message' => "Your $type has been reported successfully! We'll notify you of any matches."];
}

// Claim an item
function claimItem($data) {
    $pdo = getDB();

    if (empty($data['item_id']) || empty($data['claimant_name']) || empty($data['claimant_email'])) {
        return ['success' => false, 'message' => 'Please fill all required fields.'];
    }

    // Check item exists
    $stmt = $pdo->prepare('SELECT * FROM items WHERE id = :id AND status = "active"');
    $stmt->execute([':id' => $data['item_id']]);
    $item = $stmt->fetch();
    if (!$item) {
        return ['success' => false, 'message' => 'Item not found or already resolved.'];
    }

    // Check for duplicate claim
    $stmt = $pdo->prepare('SELECT id FROM claims WHERE item_id = :id AND claimant_email = :email');
    $stmt->execute([':id' => $data['item_id'], ':email' => $data['claimant_email']]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'You have already submitted a claim for this item.'];
    }

    $stmt = $pdo->prepare("
        INSERT INTO claims (item_id, claimant_name, claimant_email, claimant_phone, claim_description)
        VALUES (:item_id, :name, :email, :phone, :desc)
    ");
    $stmt->execute([
        ':item_id' => $data['item_id'],
        ':name'    => trim($data['claimant_name']),
        ':email'   => trim($data['claimant_email']),
        ':phone'   => trim($data['claimant_phone'] ?? ''),
        ':desc'    => trim($data['claim_description'] ?? ''),
    ]);

    return ['success' => true, 'message' => 'Your claim has been submitted! The owner will be contacted within 24 hours.'];
}

// Get system stats
function getStats() {
    $pdo = getDB();
    $stats = [];
    $stats['total_lost']  = $pdo->query('SELECT COUNT(*) FROM items WHERE type="lost"')->fetchColumn();
    $stats['total_found'] = $pdo->query('SELECT COUNT(*) FROM items WHERE type="found"')->fetchColumn();
    $stats['reunited']    = $pdo->query('SELECT COUNT(*) FROM items WHERE status="resolved"')->fetchColumn();
    return $stats;
}

// Get user by email
function getUserByEmail($email) {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    return $stmt->fetch();
}

// Register new user
function registerUser($name, $email, $password) {
    $pdo = getDB();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :hash, 'user')");
        $stmt->execute([':name' => $name, ':email' => $email, ':hash' => $hash]);
        return ['success' => true];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Registration failed. Please try again.'];
    }
}

// Initialize on first load
try {
    initDB();
} catch (Exception $e) {
    // DB may not be available in demo; ignore
}
