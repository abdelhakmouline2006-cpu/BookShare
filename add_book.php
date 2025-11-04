<?php
require_once 'db.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $type = $_POST['type'] ?? 'Prêt';
    $state = $_POST['etat'] ?? 'Bon';
    $price = isset($_POST['price']) && $_POST['price'] !== '' ? (float)$_POST['price'] : null;
    $contributor = trim($_POST['contributor'] ?? 'Vous');
    
    if ($title && $author) {
        $stmt = $pdo->prepare('INSERT INTO books(title, author, type, state, price, owner_id, contributor) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([$title, $author, $type, $state, $price, $_SESSION['user_id'], $contributor]);
        
        logHistory($_SESSION['user_id'], 'ADD_BOOK', ['book_id' => $pdo->lastInsertId(), 'title' => $title]);
        
        header('Location: index.php');
        exit;
    }
}

header('Location: index.php');
exit;

