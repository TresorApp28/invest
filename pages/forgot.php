<?php
require_once '../config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['password'] ?? '';

    // Validation simple
    if (empty($email) || empty($new_password)) {
        $error = "Tous les champs sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse email invalide.";
    } elseif (strlen($new_password) < 8) {
        $error = "Le mot de passe doit contenir au moins 8 caractères.";
    } else {
        // Chercher l'utilisateur dans porteur et investisseur (par exemple)
        $tables = ['porteur', 'investisseur', 'admin']; // Si admin aussi possible
        $userFound = false;

        foreach ($tables as $table) {
            $stmt = $pdo->prepare("SELECT * FROM $table WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                // Mettre à jour le mot de passe haché
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmtUpdate = $pdo->prepare("UPDATE $table SET password = ? WHERE email = ?");
                $stmtUpdate->execute([$hash, $email]);

                $success = "Mot de passe réinitialisé avec succès. Vous pouvez maintenant vous connecter.";
                $userFound = true;
                break;
            }
        }

        if (!$userFound) {
            $error = "Aucun compte trouvé avec cet email.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>Réinitialiser mot de passe - Invest Meet</title>
  <link rel="stylesheet" href="../assets/css/forgot.css" />
</head>
<body>
<div class="head">
  <img src="../assets/img/meet.jpg" alt="Invest Meet" id="ph" />
  <h2 class="logo">INVEST MEET</h2>
</div>

<div class="form-container">
  <h2>Réinitialiser le mot de passe</h2>

  <?php if ($error): ?>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
  <?php elseif ($success): ?>
    <p style="color:green;"><?= htmlspecialchars($success) ?></p>
  <?php endif; ?>

  <form method="post" action="">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" placeholder="Entrez votre email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

    <label for="password">Nouveau mot de passe</label>
    <input type="password" id="password" name="password" placeholder="Nouveau mot de passe" required minlength="8">

    <input type="submit" value="Envoyer">
    <a href="conectp.php"> connecter vous</a>
  </form>
</div>

<footer>
  &copy; Invest Meet. Tous droits réservés
</footer>
</body>
</html>
