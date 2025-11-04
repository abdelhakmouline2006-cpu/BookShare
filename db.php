<?php
// MySQL connection used by the backend

declare(strict_types=1);

session_start();

// Configure your MySQL credentials here
$DB_HOST = getenv('BOOKSHARE_DB_HOST') ?: '127.0.0.1';
$DB_NAME = getenv('BOOKSHARE_DB_NAME') ?: 'bookshare';
$DB_USER = getenv('BOOKSHARE_DB_USER') ?: 'root';
$DB_PASS = getenv('BOOKSHARE_DB_PASS') ?: '';

try {
    $dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // Create tables if they don't exist
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS books (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        author VARCHAR(255) NOT NULL,
        type ENUM("Prêt","Vente","Échange") NOT NULL,
        state ENUM("Excellent","Bon","Correct") NOT NULL,
        price DECIMAL(10,2) NULL,
        owner_id INT NOT NULL,
        contributor VARCHAR(255) DEFAULT "Vous",
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_books_owner FOREIGN KEY(owner_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        recipient_id INT NOT NULL,
        content TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_msg_sender FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_msg_recipient FOREIGN KEY(recipient_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action VARCHAR(100) NOT NULL,
        metadata TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_hist_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    // Seed demo users if none exist
    $count = (int)$pdo->query('SELECT COUNT(*) as c FROM users')->fetch()['c'] ?? 0;
    if ($count === 0) {
        $stmt = $pdo->prepare('INSERT INTO users(name,email,password_hash) VALUES (?,?,?)');
        $stmt->execute(['Alice', 'alice@example.com', password_hash('password', PASSWORD_DEFAULT)]);
        $stmt->execute(['Bob', 'bob@example.com', password_hash('password', PASSWORD_DEFAULT)]);

        // Seed a couple of books owned by Alice (id 1) and Bob (id 2)
        $pdo->prepare('INSERT INTO books(title,author,type,state,price,owner_id,contributor) VALUES (?,?,?,?,?,?,?)')
            ->execute(['Introduction à la Programmation Python','Marie Dubois','Prêt','Excellent',null,1,'Sophie Martin']);
        $pdo->prepare('INSERT INTO books(title,author,type,state,price,owner_id,contributor) VALUES (?,?,?,?,?,?,?)')
            ->execute(['Mathématiques Avancées','Jean Lefebvre','Vente','Bon',25,2,'Lucas Bernard']);
        $pdo->prepare('INSERT INTO books(title,author,type,state,price,owner_id,contributor) VALUES (?,?,?,?,?,?,?)')
            ->execute(['Histoire de France Moderne','Pierre Durant','Échange','Correct',null,1,'Emma Rousseau']);
        $pdo->prepare('INSERT INTO books(title,author,type,state,price,owner_id,contributor) VALUES (?,?,?,?,?,?,?)')
            ->execute(['Chimie Organique','Claire Moreau','Vente','Excellent',30,2,'Thomas Petit']);
        $pdo->prepare('INSERT INTO books(title,author,type,state,price,owner_id,contributor) VALUES (?,?,?,?,?,?,?)')
            ->execute(['Introduction à la Sociologie','Marc Leroy','Prêt','Bon',null,1,'Julie Blanc']);
        $pdo->prepare('INSERT INTO books(title,author,type,state,price,owner_id,contributor) VALUES (?,?,?,?,?,?,?)')
            ->execute(['Économie Internationale','Anne Simon','Échange','Excellent',null,2,'Alexandre Durand']);
    }
} catch (Throwable $e) {
    die('Database error: ' . htmlspecialchars($e->getMessage()));
}

// Helper function to get current user
function getCurrentUser() {
    global $pdo;
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

// Helper function to require login
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

// Helper function to log history
function logHistory($userId, $action, $metadata = null) {
    global $pdo;
    $stmt = $pdo->prepare('INSERT INTO history(user_id, action, metadata) VALUES (?,?,?)');
    $stmt->execute([$userId, $action, $metadata ? json_encode($metadata) : null]);
}

