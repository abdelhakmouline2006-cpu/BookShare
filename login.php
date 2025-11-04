<?php
require_once 'db.php';

$error = '';
$currentUser = getCurrentUser();

// If already logged in, redirect to index
if ($currentUser) {
    header('Location: index.php');
    exit;
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    
    if ($email && $password) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = (int)$user['id'];
            logHistory((int)$user['id'], 'LOGIN');
            header('Location: index.php');
            exit;
        } else {
            $error = 'Identifiants invalides';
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
    <title>Connexion - BookShare</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="nav-bar">
                <div class="logo">BookShare</div>
                <nav class="nav-links">
                    <a href="index.php" class="nav-link"><span class="nav-icon">📚</span> Catalogue</a>
                    <a href="login.php" class="nav-link active"><span class="nav-icon">👤</span> Connexion</a>
                </nav>
            </div>
        </div>
    </header>

    <main class="container" style="padding: 2rem 0; max-width: 480px;">
        <h1 style="margin-bottom:1rem;">Connexion</h1>
        <form method="POST" class="modal-form" style="background:#fff; padding:1rem; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,.08);">
            <?php if ($error): ?>
                <p style="color:#dc2626; margin-bottom:.5rem;"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <div class="form-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" required placeholder="ex: alice@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-field">
                <label for="password">Mot de passe</label>
                <input id="password" name="password" type="password" required placeholder="password">
            </div>
            <div class="modal-actions" style="justify-content: flex-start;">
                <button type="submit" class="btn-primary">Se connecter</button>
                <button type="button" class="btn-secondary" id="loginDemo">Utiliser le compte démo</button>
            </div>
            <p style="margin-top:.5rem;">Pas de compte ? <a href="register.php" style="color:#7c3aed; text-decoration:none;">Créer un compte</a></p>
        </form>
    </main>

    <script>
    document.getElementById('loginDemo')?.addEventListener('click', function(){
        document.getElementById('email').value = 'alice@example.com';
        document.getElementById('password').value = 'password';
    });
    </script>
</body>
</html>

