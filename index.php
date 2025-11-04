<?php
require_once 'db.php';

$currentUser = getCurrentUser();

// Get all books with owner info
$stmt = $pdo->query('SELECT b.*, u.name as owner_name, u.id as owner_id FROM books b JOIN users u ON b.owner_id = u.id ORDER BY b.created_at DESC');
$books = $stmt->fetchAll();

// Get search/filter params
$search = strtolower(trim($_GET['search'] ?? ''));
$filterType = $_GET['type'] ?? '';

// Filter books
if ($search || $filterType) {
    $books = array_filter($books, function($book) use ($search, $filterType) {
        $matchesSearch = !$search || 
            stripos($book['title'], $search) !== false || 
            stripos($book['author'], $search) !== false ||
            stripos($book['contributor'], $search) !== false;
        $matchesFilter = !$filterType || $book['type'] === $filterType;
        return $matchesSearch && $matchesFilter;
    });
}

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
    <title>BookShare - Échangez vos livres</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <!-- Header/Navigation -->
    <header class="header">
        <div class="container">
            <div class="nav-bar">
                <div class="logo">BookShare</div>
                <nav class="nav-links">
                    <a href="index.php" class="nav-link active">
                        <span class="nav-icon">📚</span>
                        Catalogue
                    </a>
                    <?php if ($currentUser): ?>
                        <a href="messages.php" class="nav-link">
                            <span class="nav-icon">💬</span>
                            Messages
                        </a>
                        <a href="history.php" class="nav-link">
                            <span class="nav-icon">📜</span>
                            Historique
                        </a>
                        <a href="profile.php" class="nav-link">
                            <span class="nav-icon">👤</span>
                            <?= htmlspecialchars($currentUser['name']) ?>
                        </a>
                        <a href="logout.php" class="nav-link">
                            <span class="nav-icon">🚪</span>
                            Déconnexion
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="nav-link">
                            <span class="nav-icon">👤</span>
                            Connexion
                        </a>
                        <a href="register.php" class="nav-link">
                            <span class="nav-icon">✍️</span>
                            Créer un compte
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container hero-content">
            <div class="hero-text">
                <h1>Échangez vos livres, partagez le savoir</h1>
                <p>La plateforme d'échange de livres entre étudiants. Prêtez, vendez ou échangez vos manuels facilement.</p>
                <?php if ($currentUser): ?>
                    <button class="btn-primary" id="openAddBookModal">
                        <span class="btn-icon">+</span>
                        Proposer un livre
                    </button>
                <?php else: ?>
                    <a href="login.php" class="btn-primary" style="display:inline-flex; text-decoration:none;">
                        <span class="btn-icon">+</span>
                        Proposer un livre
                    </a>
                <?php endif; ?>
            </div>
            <div class="hero-illustration">
                <div class="illustration">
                    <svg viewBox="0 0 400 300" xmlns="http://www.w3.org/2000/svg">
                        <!-- Background bookshelves -->
                        <rect x="50" y="150" width="300" height="10" fill="#6B46C1" opacity="0.3"/>
                        <rect x="50" y="170" width="300" height="10" fill="#6B46C1" opacity="0.3"/>
                        <rect x="50" y="190" width="300" height="10" fill="#6B46C1" opacity="0.3"/>
                        <!-- Student figures -->
                        <circle cx="100" cy="120" r="25" fill="#8B5CF6"/>
                        <rect x="75" y="145" width="50" height="40" fill="#7C3AED"/>
                        <rect x="85" y="185" width="30" height="10" fill="#6B46C1"/>
                        <!-- Books held by first student -->
                        <rect x="110" y="135" width="15" height="20" fill="#9333EA"/>
                        <rect x="115" y="140" width="15" height="20" fill="#A855F7"/>
                        <!-- Second student -->
                        <circle cx="200" cy="110" r="25" fill="#8B5CF6"/>
                        <rect x="175" y="135" width="50" height="40" fill="#7C3AED"/>
                        <rect x="185" y="175" width="30" height="10" fill="#6B46C1"/>
                        <rect x="210" y="125" width="15" height="20" fill="#9333EA"/>
                        <!-- Third student -->
                        <circle cx="300" cy="125" r="25" fill="#8B5CF6"/>
                        <rect x="275" y="150" width="50" height="40" fill="#7C3AED"/>
                        <rect x="285" y="190" width="30" height="10" fill="#6B46C1"/>
                        <rect x="310" y="140" width="15" height="20" fill="#9333EA"/>
                        <rect x="315" y="145" width="15" height="20" fill="#A855F7"/>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    <!-- Search and Filter Bar -->
    <section class="search-section">
        <div class="container">
            <form method="GET" class="search-bar">
                <div class="search-input-wrapper">
                    <span class="search-icon">🔍</span>
                    <input type="text" name="search" class="search-input" placeholder="Rechercher un livre ou un auteur..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                </div>
                <select name="type" class="filter-dropdown" onchange="this.form.submit()">
                    <option value="">Tous les types</option>
                    <option value="Prêt" <?= $filterType === 'Prêt' ? 'selected' : '' ?>>Prêt</option>
                    <option value="Vente" <?= $filterType === 'Vente' ? 'selected' : '' ?>>Vente</option>
                    <option value="Échange" <?= $filterType === 'Échange' ? 'selected' : '' ?>>Échange</option>
                </select>
                <button type="submit" style="display:none;">Rechercher</button>
            </form>
        </div>
    </section>

    <!-- Book Listings Grid -->
    <section class="book-listings">
        <div class="container">
            <div class="books-grid">
                <?php if (empty($books)): ?>
                    <p style="grid-column: 1 / -1; text-align:center; padding:2rem;">Aucun livre trouvé.</p>
                <?php else: ?>
                    <?php foreach ($books as $book): ?>
                        <div class="book-card" data-owner-id="<?= $book['owner_id'] ?>">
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
                            <?php if ($currentUser): ?>
                                <?php if ($currentUser['id'] != $book['owner_id']): ?>
                                    <a href="messages.php?with=<?= $book['owner_id'] ?>" class="btn-contact">💬 Contacter</a>
                                <?php else: ?>
                                    <form method="POST" action="delete_book.php" onsubmit="return confirm('Supprimer ce livre ?');" style="margin-top:.5rem;">
                                        <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
                                        <button type="submit" class="btn-secondary" style="background:#fee2e2; width:100%;">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php if ($currentUser): ?>
    <!-- Add Book Modal -->
    <div class="modal" id="addBookModal" aria-hidden="true">
        <div class="modal-backdrop" data-close></div>
        <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="addBookTitle">
            <div class="modal-header">
                <h2 id="addBookTitle">Ajouter un livre</h2>
                <button class="modal-close" type="button" title="Fermer" data-close>×</button>
            </div>
            <p class="modal-subtitle">Ajoutez un livre à votre collection pour le prêter, vendre ou échanger.</p>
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
    <?php endif; ?>

    <script src="script.js"></script>
    <script>
    // Modal handling
    const modal = document.getElementById('addBookModal');
    const openBtn = document.getElementById('openAddBookModal');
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

