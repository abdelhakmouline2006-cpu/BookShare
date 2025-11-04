<?php
require_once 'db.php';
requireLogin();

$currentUser = getCurrentUser();

// Get user's books
$stmt = $pdo->prepare('SELECT * FROM books WHERE owner_id = ? ORDER BY created_at DESC');
$stmt->execute([$_SESSION['user_id']]);
$userBooks = $stmt->fetchAll();

// Get stats
$stmt = $pdo->prepare('SELECT COUNT(*) as total FROM books WHERE owner_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$totalBooks = $stmt->fetch()['total'];

$stmt = $pdo->prepare('SELECT COUNT(DISTINCT CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END) as exchanges FROM messages WHERE sender_id = ? OR recipient_id = ?');
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
$exchanges = $stmt->fetch()['exchanges'];

function getBadgeClass($type) {
    return match($type) {
        'Prêt' => 'badge-loan',
        'Vente' => 'badge-sale',
        'Échange' => 'badge-exchange',
        default => ''
    };
}

function getStateBadgeClass($state) {
    return match($state) {
        'Excellent' => 'badge-excellent',
        'Bon' => 'badge-good',
        'Correct' => 'badge-correct',
        default => 'badge-correct'
    };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - BookShare</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="nav-bar">
                <div class="logo">BookShare</div>
                <nav class="nav-links">
                    <a href="index.php" class="nav-link"><span class="nav-icon">📚</span> Catalogue</a>
                    <a href="messages.php" class="nav-link"><span class="nav-icon">💬</span> Messages</a>
                    <a href="history.php" class="nav-link"><span class="nav-icon">📜</span> Historique</a>
                    <a href="profile.php" class="nav-link active"><span class="nav-icon">👤</span> Profil</a>
                    <a href="logout.php" class="nav-link"><span class="nav-icon">🚪</span> Déconnexion</a>
                </nav>
            </div>
        </div>
    </header>

    <main class="container" style="padding: 2rem 0;">
        <section class="profile-header">
            <div class="avatar" aria-hidden="true">👤</div>
            <div class="profile-info">
                <h1 class="profile-name"><?= htmlspecialchars($currentUser['name']) ?></h1>
                <p class="profile-email"><?= htmlspecialchars($currentUser['email']) ?></p>
                <div class="profile-actions">
                    <a href="index.php" class="btn-secondary">← Retour au catalogue</a>
                    <button class="btn-primary" id="openAddBookModalProfile">
                        <span class="btn-icon">+</span>
                        Proposer un livre
                    </button>
                </div>
            </div>
        </section>

        <section class="profile-stats">
            <div class="stat">
                <div class="stat-value"><?= $totalBooks ?></div>
                <div class="stat-label">Livres partagés</div>
            </div>
            <div class="stat">
                <div class="stat-value"><?= $exchanges ?></div>
                <div class="stat-label">Échanges</div>
            </div>
            <div class="stat">
                <div class="stat-value">4.9★</div>
                <div class="stat-label">Note</div>
            </div>
        </section>

        <section class="user-books">
            <h2 class="section-title">Vos livres</h2>
            <div class="books-grid">
                <?php if (empty($userBooks)): ?>
                    <p style="grid-column: 1 / -1; text-align:center; padding:2rem;">Vous n'avez pas encore ajouté de livres.</p>
                <?php else: ?>
                    <?php foreach ($userBooks as $book): ?>
                        <div class="book-card">
                            <div class="book-icon">📖</div>
                            <div class="book-badges">
                                <span class="badge <?= getBadgeClass($book['type']) ?>"><?= htmlspecialchars($book['type']) ?></span>
                                <span class="badge <?= getStateBadgeClass($book['state']) ?>"><?= htmlspecialchars($book['state']) ?> état</span>
                            </div>
                            <h3 class="book-title"><?= htmlspecialchars($book['title']) ?></h3>
                            <p class="book-author"><?= htmlspecialchars($book['author']) ?></p>
                            <p class="book-contributor">par <?= htmlspecialchars($book['contributor']) ?></p>
                            <?php if ($book['type'] === 'Vente' && $book['price']): ?>
                                <div class="book-price"><?= number_format($book['price'], 2) ?>€</div>
                            <?php endif; ?>
                            <form method="POST" action="delete_book.php" onsubmit="return confirm('Supprimer ce livre ?');" style="margin-top:.5rem;">
                                <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
                                <button type="submit" class="btn-secondary" style="background:#fee2e2;">Supprimer</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- Add Book Modal -->
    <div class="modal" id="addBookModal" aria-hidden="true">
        <div class="modal-backdrop" data-close></div>
        <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="addBookTitle">
            <div class="modal-header">
                <h2 id="addBookTitle">Ajouter un livre</h2>
                <button class="modal-close" type="button" title="Fermer" data-close>×</button>
            </div>
            <p class="modal-subtitle">Ajoutez un livre à votre collection.</p>
            <form method="POST" action="add_book.php" class="modal-form">
                <div class="form-field">
                    <label for="bookTitle">Titre *</label>
                    <input id="bookTitle" name="title" type="text" placeholder="Ex: Introduction aux Algorithmes" required>
                </div>
                <div class="form-field">
                    <label for="bookAuthor">Auteur *</label>
                    <input id="bookAuthor" name="author" type="text" placeholder="Ex: Thomas H. Cormen" required>
                </div>
                <div class="form-row">
                    <div class="form-field">
                        <label for="bookType">Type</label>
                        <select id="bookType" name="type">
                            <option value="Prêt">Prêt</option>
                            <option value="Vente">Vente</option>
                            <option value="Échange">Échange</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="bookEtat">État</label>
                        <select id="bookEtat" name="etat">
                            <option value="Excellent">Excellent</option>
                            <option value="Bon">Bon</option>
                            <option value="Correct">Correct</option>
                        </select>
                    </div>
                </div>
                <div class="form-field" id="priceField" style="display:none;">
                    <label for="bookPrice">Prix (€)</label>
                    <input id="bookPrice" name="price" type="number" min="0" step="0.5" placeholder="Ex: 20">
                </div>
                <div class="form-field">
                    <label for="bookContributor">Nom du contributeur</label>
                    <input id="bookContributor" name="contributor" type="text" placeholder="Ex: Votre nom" value="<?= htmlspecialchars($currentUser['name']) ?>">
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" data-close>Annuler</button>
                    <button type="submit" class="btn-primary">Ajouter</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    const modal = document.getElementById('addBookModal');
    const openBtn = document.getElementById('openAddBookModalProfile');
    const typeSelect = document.getElementById('bookType');
    const priceField = document.getElementById('priceField');
    
    if (openBtn && modal) {
        openBtn.addEventListener('click', () => {
            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
        });
        
        modal.addEventListener('click', (e) => {
            if (e.target.matches('[data-close]') || e.target === modal.querySelector('.modal-backdrop')) {
                modal.classList.remove('show');
                modal.setAttribute('aria-hidden', 'true');
            }
        });
    }
    
    if (typeSelect && priceField) {
        typeSelect.addEventListener('change', function() {
            priceField.style.display = this.value === 'Vente' ? 'block' : 'none';
        });
    }
    </script>
</body>
</html>

