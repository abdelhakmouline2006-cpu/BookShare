<?php
require_once 'db.php';

$error = '';

// If already logged in, redirect to index
if (getCurrentUser()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($name && $email && $password) {
        try {
            $stmt = $pdo->prepare('INSERT INTO users(name,email,password_hash) VALUES (?,?,?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);

            // Auto-login after registration
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            logHistory($_SESSION['user_id'], 'REGISTER');
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            // Duplicate email likely
            $error = 'Impossible de créer le compte (email déjà utilisé ?)';
        }
    } else {
        $error = 'Veuillez remplir tous les champs';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte - BookShare</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .auth-links { margin-top: .75rem; }
        .auth-links a { color: #7c3aed; text-decoration: none; }
    </style>
    </head>
<body>
    <header class="header">
        <div class="container">
            <div class="nav-bar">
                <div class="logo">BookShare</div>
                <nav class="nav-links">
                    <a href="index.php" class="nav-link"><span class="nav-icon">📚</span> Catalogue</a>
                    <a href="login.php" class="nav-link"><span class="nav-icon">👤</span> Connexion</a>
                </nav>
            </div>
        </div>
    </header>

    <main class="container" style="padding: 2rem 0; max-width: 520px;">
        <h1 style="margin-bottom:1rem;">Créer un compte</h1>
        <form method="POST" class="modal-form" style="background:#fff; padding:1rem; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,.08);">
            <?php if ($error): ?>
                <p style="color:#dc2626; margin-bottom:.5rem;"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <div class="form-field">
                <label for="name">Nom</label>
                <input id="name" name="name" type="text" required placeholder="Votre nom" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
            </div>
            <div class="form-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" required placeholder="ex: vous@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-field">
                <label for="password">Mot de passe</label>
                <input id="password" name="password" type="password" required placeholder="Mot de passe">
            </div>
            <div class="modal-actions" style="justify-content: flex-start;">
                <button type="submit" class="btn-primary">Créer le compte</button>
                <a class="btn-secondary" href="login.php" style="text-decoration:none; display:inline-flex; align-items:center;">J'ai déjà un compte</a>
            </div>
            <p class="auth-links">Comptes de démo: <strong>alice@example.com</strong> / <strong>password</strong></p>
        </form>
    </main>
</body>
</html>


