<?php
require_once '../config.php'; // Contient déjà session_start()

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$error = ''; // Initialisation de la variable d'erreur

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        // Vérification dans la table porteur
        $stmt = $pdo->prepare("SELECT id_porteur, password, nom, prenom FROM porteur WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id_porteur'];
            $_SESSION['role'] = 'porteur';
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            header("Location: pporteur.php");
            exit();
        }

        // Vérification dans la table investisseur
        $stmt = $pdo->prepare("SELECT id_investisseur, password, nom, prenom FROM investisseur WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id_investisseur'];
            $_SESSION['role'] = 'investisseur';
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            header("Location: pinvestisseur.php");
            exit();
        }

        // Vérification dans la table admin
        $stmt = $pdo->prepare("SELECT id_admin, password, nom, prenom FROM admin WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id_admin'];
            $_SESSION['role'] = 'admin';
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            header("Location: admin-dash.php");
            exit();
        }

        // Si aucun utilisateur trouvé
        $error = "Identifiants incorrects ou compte inexistant.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Invest Meet</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="../assets/css/conectp.css">
</head>
<body>
    <header class="login-header">
        <div class="logo-container">
            <img src="../assets/img/meet.jpg" alt="Invest Meet" class="logo-img">
            <h1 class="logo-text">INVEST MEET</h1>
        </div>
    </header>

    <main class="login-main">
        <div class="login-form-container">
            <h2>SE CONNECTER</h2>
            
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <form action="" method="post" class="login-form">
                <div class="form-group">
                    <input 
                        type="email" 
                        name="email" 
                        placeholder="Adresse e-mail" 
                        required
                        value="<?= htmlspecialchars($email ?? '') ?>"
                    />
                </div>
                
                <div class="form-group">
                    <input 
                        type="password" 
                        name="password" 
                        placeholder="Mot de passe" 
                        required
                    />
                </div>
                
                <a href="forgot.php" class="forgot-password">Mot de passe oublié ?</a>
                
                <button type="submit" class="submit-btn">Se connecter</button>
                
                <div class="divider">
                    <span>ou</span>
                </div>
                
                <a href="porteurs.html" class="create-account-btn">Créer un nouveau compte</a>
            </form>
        </div>
    </main>

    <footer class="login-footer">
        &copy; <?= date('Y') ?> Invest Meet. Tous droits réservés
    </footer>
</body>
</html>