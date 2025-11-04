<?php
require_once 'db.php';
requireLogin();

$currentUser = getCurrentUser();

// Get user history
$stmt = $pdo->prepare('SELECT * FROM history WHERE user_id = ? ORDER BY created_at DESC LIMIT 100');
$stmt->execute([$_SESSION['user_id']]);
$history = $stmt->fetchAll();

function formatAction($action) {
    return match($action) {
        'LOGIN' => '🔐 Connexion',
        'ADD_BOOK' => '📚 Ajout d\'un livre',
        'SEND_MESSAGE' => '💬 Envoi d\'un message',
        default => $action
    };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique - BookShare</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .history-container {
            max-width: 800px;
            margin: 2rem auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,.1);
            padding: 1.5rem;
        }
        .history-item {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .history-item:last-child {
            border-bottom: none;
        }
        .history-action {
            font-weight: 500;
        }
        .history-time {
            color: #6b7280;
            font-size: 0.875rem;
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
                    <a href="messages.php" class="nav-link"><span class="nav-icon">💬</span> Messages</a>
                    <a href="history.php" class="nav-link active"><span class="nav-icon">📜</span> Historique</a>
                    <a href="profile.php" class="nav-link"><span class="nav-icon">👤</span> <?= htmlspecialchars($currentUser['name']) ?></a>
                    <a href="logout.php" class="nav-link"><span class="nav-icon">🚪</span> Déconnexion</a>
                </nav>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="history-container">
            <h2 style="margin-bottom:1rem;">Votre historique</h2>
            <?php if (empty($history)): ?>
                <p style="text-align:center; padding:2rem; color:#6b7280;">Aucun historique disponible.</p>
            <?php else: ?>
                <?php foreach ($history as $item): ?>
                    <div class="history-item">
                        <div class="history-action"><?= formatAction($item['action']) ?></div>
                        <div class="history-time"><?= date('d/m/Y à H:i', strtotime($item['created_at'])) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

