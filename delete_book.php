<?php
require_once 'db.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$bookId = (int)($_POST['book_id'] ?? 0);
if ($bookId <= 0) {
    header('Location: profile.php');
    exit;
}

// Ensure the current user owns the book
$stmt = $pdo->prepare('SELECT id, title FROM books WHERE id = ? AND owner_id = ?');
$stmt->execute([$bookId, $_SESSION['user_id']]);
$book = $stmt->fetch();

if ($book) {
    $del = $pdo->prepare('DELETE FROM books WHERE id = ? AND owner_id = ?');
    $del->execute([$bookId, $_SESSION['user_id']]);
    logHistory($_SESSION['user_id'], 'DELETE_BOOK', ['book_id' => $bookId, 'title' => $book['title']]);
}

header('Location: profile.php');
exit;
?>


