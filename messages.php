<?php
require_once 'db.php';
requireLogin();

$currentUser = getCurrentUser();
$withUserId = isset($_GET['with']) ? (int)$_GET['with'] : null;

// Handle sending message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $recipientId = (int)($_POST['recipient_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    
    if ($recipientId > 0 && $content !== '') {
        $stmt = $pdo->prepare('INSERT INTO messages(sender_id, recipient_id, content) VALUES (?,?,?)');
        $stmt->execute([$_SESSION['user_id'], $recipientId, $content]);
        
        logHistory($_SESSION['user_id'], 'SEND_MESSAGE', ['to' => $recipientId]);
        
        header('Location: messages.php?with=' . $recipientId);
        exit;
    }
}

// Get all conversations for sidebar (always needed)
// First get distinct other users
$stmt = $pdo->prepare('SELECT DISTINCT 
    CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END as other_id
    FROM messages 
    WHERE sender_id = ? OR recipient_id = ?');
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
$otherUserIds = array_column($stmt->fetchAll(), 'other_id');

$conversations = [];
foreach ($otherUserIds as $otherId) {
    // Get user name
    $stmt = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $stmt->execute([$otherId]);
    $otherUser = $stmt->fetch();
    
    // Get last message
    $stmt = $pdo->prepare('SELECT content, created_at FROM messages 
        WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)
        ORDER BY created_at DESC LIMIT 1');
    $stmt->execute([$_SESSION['user_id'], $otherId, $otherId, $_SESSION['user_id']]);
    $lastMsg = $stmt->fetch();
    
    $conversations[] = [
        'other_id' => $otherId,
        'other_name' => $otherUser['name'],
        'last_message' => $lastMsg['content'] ?? null,
        'last_message_time' => $lastMsg['created_at'] ?? null
    ];
}

// Sort by last message time
usort($conversations, function($a, $b) {
    if (!$a['last_message_time']) return 1;
    if (!$b['last_message_time']) return -1;
    return strtotime($b['last_message_time']) - strtotime($a['last_message_time']);
});

// Get conversation with specific user
if ($withUserId) {
    $stmt = $pdo->prepare('SELECT u.name as other_name FROM users u WHERE u.id = ?');
    $stmt->execute([$withUserId]);
    $otherUser = $stmt->fetch();
    
    if (!$otherUser) {
        header('Location: messages.php');
        exit;
    }
    
    $stmt = $pdo->prepare('SELECT m.*, u.name as sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE (m.sender_id = ? AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = ?) ORDER BY m.created_at ASC');
    $stmt->execute([$_SESSION['user_id'], $withUserId, $withUserId, $_SESSION['user_id']]);
    $messages = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - BookShare</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .messages-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 1rem;
            max-width: 1200px;
            margin: 2rem auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,.1);
            overflow: hidden;
        }
        .conversations-list {
            border-right: 1px solid #e5e7eb;
            padding: 1rem;
            max-height: 600px;
            overflow-y: auto;
        }
        .conversation-item {
            padding: 1rem;
            border-radius: 8px;
            cursor: pointer;
            margin-bottom: 0.5rem;
            transition: background 0.2s;
        }
        .conversation-item:hover {
            background: #f3f4f6;
        }
        .conversation-item.active {
            background: #ede9fe;
        }
        .conversation-name {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        .conversation-preview {
            font-size: 0.875rem;
            color: #6b7280;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .chat-area {
            display: flex;
            flex-direction: column;
            height: 600px;
        }
        .chat-header {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
        }
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .message {
            max-width: 70%;
            padding: 0.75rem 1rem;
            border-radius: 12px;
        }
        .message.sent {
            align-self: flex-end;
            background: #7c3aed;
            color: #fff;
        }
        .message.received {
            align-self: flex-start;
            background: #f3f4f6;
            color: #333;
        }
        .message-form {
            padding: 1rem;
            border-top: 1px solid #e5e7eb;
            display: flex;
            gap: 0.5rem;
        }
        .message-form input {
            flex: 1;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
        }
        @media (max-width: 768px) {
            .messages-container {
                grid-template-columns: 1fr;
            }
            .conversations-list {
                max-height: 200px;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="nav-bar">
                <div class="logo">BookShare</div>
                <nav class="nav-links">
                    <a href="index.php" class="nav-link"><span class="nav-icon">📚</span> Catalogue</a>
                    <a href="messages.php" class="nav-link active"><span class="nav-icon">💬</span> Messages</a>
                    <a href="history.php" class="nav-link"><span class="nav-icon">📜</span> Historique</a>
                    <a href="profile.php" class="nav-link"><span class="nav-icon">👤</span> <?= htmlspecialchars($currentUser['name']) ?></a>
                    <a href="logout.php" class="nav-link"><span class="nav-icon">🚪</span> Déconnexion</a>
                </nav>
            </div>
        </div>
    </header>

    <div class="container">
        <?php if ($withUserId): ?>
            <!-- Chat view -->
            <div class="messages-container">
                <div class="conversations-list">
                    <h3 style="margin-bottom:1rem;">Conversations</h3>
                    <?php foreach ($conversations ?? [] as $conv): ?>
                        <a href="messages.php?with=<?= $conv['other_id'] ?>" style="text-decoration:none; color:inherit;">
                            <div class="conversation-item <?= $conv['other_id'] == $withUserId ? 'active' : '' ?>">
                                <div class="conversation-name"><?= htmlspecialchars($conv['other_name']) ?></div>
                                <div class="conversation-preview"><?= htmlspecialchars($conv['last_message'] ?? 'Aucun message') ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="chat-area">
                    <div class="chat-header">Conversation avec <?= htmlspecialchars($otherUser['name']) ?></div>
                    <div class="chat-messages">
                        <?php if (empty($messages)): ?>
                            <p style="text-align:center; color:#6b7280;">Aucun message. Commencez la conversation !</p>
                        <?php else: ?>
                            <?php foreach ($messages as $msg): ?>
                                <div class="message <?= $msg['sender_id'] == $_SESSION['user_id'] ? 'sent' : 'received' ?>">
                                    <div><?= htmlspecialchars($msg['content']) ?></div>
                                    <div style="font-size:0.75rem; opacity:0.8; margin-top:0.25rem;">
                                        <?= date('d/m/Y H:i', strtotime($msg['created_at'])) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <form method="POST" class="message-form">
                        <input type="hidden" name="recipient_id" value="<?= $withUserId ?>">
                        <input type="text" name="content" placeholder="Tapez votre message..." required>
                        <button type="submit" name="send_message" class="btn-primary">Envoyer</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Conversations list -->
            <div class="messages-container" style="grid-template-columns: 1fr;">
                <div class="conversations-list">
                    <h2 style="margin-bottom:1rem;">Messages</h2>
                    <?php if (empty($conversations)): ?>
                        <p style="text-align:center; padding:2rem; color:#6b7280;">Aucune conversation.</p>
                    <?php else: ?>
                        <?php foreach ($conversations as $conv): ?>
                            <a href="messages.php?with=<?= $conv['other_id'] ?>" style="text-decoration:none; color:inherit;">
                                <div class="conversation-item">
                                    <div class="conversation-name"><?= htmlspecialchars($conv['other_name']) ?></div>
                                    <div class="conversation-preview"><?= htmlspecialchars($conv['last_message'] ?? 'Aucun message') ?></div>
                                    <div style="font-size:0.75rem; color:#6b7280; margin-top:0.25rem;">
                                        <?= $conv['last_message_time'] ? date('d/m/Y H:i', strtotime($conv['last_message_time'])) : '' ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
    // Auto-scroll to bottom of chat
    const chatMessages = document.querySelector('.chat-messages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    </script>
</body>
</html>

