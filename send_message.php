<?php
require_once 'db.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipientId = (int)($_POST['recipient_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    
    if ($recipientId > 0 && $content !== '') {
        $stmt = $pdo->prepare('INSERT INTO messages(sender_id, recipient_id, content) VALUES (?,?,?)');
        $stmt->execute([$_SESSION['user_id'], $recipientId, $content]);
        
        logHistory($_SESSION['user_id'], 'SEND_MESSAGE', ['to' => $recipientId]);
        
        header('Location: messages.php?sent=1');
        exit;
    }
}

header('Location: messages.php');
exit;

