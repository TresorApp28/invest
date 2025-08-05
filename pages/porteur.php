<?php
require_once '../config.php';

// Initialisation des variables
$errors = [];
$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['form_data']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['from']) && $_POST['from'] === 'porteur') {
    // Récupération et nettoyage des données
    $form_data = [
        'nom' => trim($_POST['nom'] ?? ''),
        'prenom' => trim($_POST['prenom'] ?? ''),
        'date' => trim($_POST['date'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'adresse' => trim($_POST['adresse'] ?? ''),
        'nationalite' => trim($_POST['nationalite'] ?? '')
    ];

    // Validation des champs
    if (empty($form_data['nom'])) {
        $errors[] = "Le nom complet est obligatoire.";
    } elseif (strlen($form_data['nom']) > 50) {
        $errors[] = "Le nom ne doit pas dépasser 50 caractères.";
    }

    if (empty($form_data['prenom'])) {
        $errors[] = "Le prénom est obligatoire.";
    } elseif (strlen($form_data['prenom']) > 50) {
        $errors[] = "Le prénom ne doit pas dépasser 50 caractères.";
    }

    if (empty($form_data['date'])) {
        $errors[] = "La date de naissance est obligatoire.";
    } else {
        $today = new DateTime();
        $birthdate = new DateTime($form_data['date']);
        $age = $today->diff($birthdate)->y;
        
        if ($age < 18) {
            $errors[] = "Vous devez avoir au moins 18 ans pour vous inscrire.";
        }
    }

    if (empty($form_data['email'])) {
        $errors[] = "L'email est obligatoire.";
    } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide.";
    } elseif (strlen($form_data['email']) > 100) {
        $errors[] = "L'email ne doit pas dépasser 100 caractères.";
    }

    if (empty($form_data['password'])) {
        $errors[] = "Le mot de passe est obligatoire.";
    } elseif (strlen($form_data['password']) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }

    if (!empty($form_data['adresse']) && strlen($form_data['adresse']) > 65535) {
        $errors[] = "L'adresse est trop longue.";
    }

    if (empty($form_data['nationalite'])) {
        $errors[] = "La nationalité est obligatoire.";
    }

    // Si aucune erreur, procéder à l'inscription
    if (empty($errors)) {
        try {
            $password_hash = password_hash($form_data['password'], PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO porteur 
                (nom, prenom, date_naissance, email, password, adresse, nationalite) 
                VALUES 
                (:nom, :prenom, :date_naissance, :email, :password, :adresse, :nationalite)");

            $stmt->execute([
                ':nom' => $form_data['nom'],
                ':prenom' => $form_data['prenom'],
                ':date_naissance' => $form_data['date'],
                ':email' => $form_data['email'],
                ':password' => $password_hash,
                ':adresse' => $form_data['adresse'],
                ':nationalite' => $form_data['nationalite']
            ]);

            $_SESSION['id_porteur'] = $pdo->lastInsertId();
            $_SESSION['nom_porteur'] = $form_data['nom'];
            $_SESSION['prenom_porteur'] = $form_data['prenom'];
            $_SESSION['email_porteur'] = $form_data['email'];

            header('Location: pporteur.php');
            exit();
            
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errors[] = "Cet email est déjà utilisé par un autre porteur.";
            } else {
                $errors[] = "Une erreur technique est survenue. Veuillez réessayer plus tard.";
                error_log("Erreur d'inscription porteur: " . $e->getMessage());
            }
        }
    }

    // Stocker les erreurs et les données du formulaire en session
    $_SESSION['inscription_errors'] = $errors;
    $_SESSION['form_data'] = $form_data;
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Récupérer les erreurs de la session
$errors = $_SESSION['inscription_errors'] ?? [];
unset($_SESSION['inscription_errors']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Porteur - Invest Meet</title>
    <link rel="stylesheet" href="../assets/css/porteurs.css">
</head>
<body>
    <div class="head">
        <img src="../assets/img/meet.jpg" alt="Invest Meet" id="ph">
        <h2 class="logo">INVEST MEET</h2>
    </div>
    
    <div class="main-container">
        <div class="form-container">
            <h2 class="form-title">S'INSCRIRE COMME PORTEUR</h2>
            
            <?php if (!empty($errors)): ?>
                <div class="error-message">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="from" value="porteur">
                
                <div class="form-group">
                    <label for="nom">Nom Complet</label>
                    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($form_data['nom'] ?? '') ?>" required placeholder="Votre nom complet">
                </div>
                
                <div class="form-group">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($form_data['prenom'] ?? '') ?>" required placeholder="Votre prénom">
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" required placeholder="Minimum 8 caractères">
                </div>
                
                <div class="form-group">
                    <label for="date">Date de naissance</label>
                    <input type="date" id="date" name="date" value="<?= htmlspecialchars($form_data['date'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($form_data['email'] ?? '') ?>" required placeholder="exemple@email.com">
                </div>
                
                <div class="form-group">
                    <label for="adresse">Adresse (optionnel)</label>
                    <input type="text" id="adresse" name="adresse" value="<?= htmlspecialchars($form_data['adresse'] ?? '') ?>" placeholder="Votre adresse">
                </div>
                
                <div class="form-group">
                    <label for="nationalite">Nationalité</label>
                    <select id="nationalite" name="nationalite" required>
                        <option value="">-- Choisir votre nationalité --</option>
                        <option value="beninoise" <?= ($form_data['nationalite'] ?? '') === 'beninoise' ? 'selected' : '' ?>>Béninoise</option>
                        <option value="francaise" <?= ($form_data['nationalite'] ?? '') === 'francaise' ? 'selected' : '' ?>>Française</option>
                        <option value="canadienne" <?= ($form_data['nationalite'] ?? '') === 'canadienne' ? 'selected' : '' ?>>Canadienne</option>
                        <option value="americaine" <?= ($form_data['nationalite'] ?? '') === 'americaine' ? 'selected' : '' ?>>Américaine</option>
                        <option value="anglaise" <?= ($form_data['nationalite'] ?? '') === 'anglaise' ? 'selected' : '' ?>>Anglaise</option>
                        <option value="nigeriane" <?= ($form_data['nationalite'] ?? '') === 'nigeriane' ? 'selected' : '' ?>>Nigériane</option>
                        <option value="ivoirienne" <?= ($form_data['nationalite'] ?? '') === 'ivoirienne' ? 'selected' : '' ?>>Ivoirienne</option>
                        <option value="senegalaise" <?= ($form_data['nationalite'] ?? '') === 'senegalaise' ? 'selected' : '' ?>>Sénégalaise</option>
                        <option value="malienne" <?= ($form_data['nationalite'] ?? '') === 'malienne' ? 'selected' : '' ?>>Malienne</option>
                        <option value="marocaine" <?= ($form_data['nationalite'] ?? '') === 'marocaine' ? 'selected' : '' ?>>Marocaine</option>
                        <option value="algerienne" <?= ($form_data['nationalite'] ?? '') === 'algerienne' ? 'selected' : '' ?>>Algérienne</option>
                        <option value="allemande" <?= ($form_data['nationalite'] ?? '') === 'allemande' ? 'selected' : '' ?>>Allemande</option>
                        <option value="italienne" <?= ($form_data['nationalite'] ?? '') === 'italienne' ? 'selected' : '' ?>>Italienne</option>
                        <option value="espagnole" <?= ($form_data['nationalite'] ?? '') === 'espagnole' ? 'selected' : '' ?>>Espagnole</option>
                        <option value="indienne" <?= ($form_data['nationalite'] ?? '') === 'indienne' ? 'selected' : '' ?>>Indienne</option>
                        <option value="chinoise" <?= ($form_data['nationalite'] ?? '') === 'chinoise' ? 'selected' : '' ?>>Chinoise</option>
                        <option value="japonaise" <?= ($form_data['nationalite'] ?? '') === 'japonaise' ? 'selected' : '' ?>>Japonaise</option>
                        <option value="camerounaise" <?= ($form_data['nationalite'] ?? '') === 'camerounaise' ? 'selected' : '' ?>>Camerounaise</option>
                        <option value="congolaise" <?= ($form_data['nationalite'] ?? '') === 'congolaise' ? 'selected' : '' ?>>Congolaise</option>
                        <option value="togolaise" <?= ($form_data['nationalite'] ?? '') === 'togolaise' ? 'selected' : '' ?>>Togolaise</option>
                        <option value="autre" <?= ($form_data['nationalite'] ?? '') === 'autre' ? 'selected' : '' ?>>Autre</option>
                    </select>
                </div>
                
                <button type="submit" class="submit-btn">S'INSCRIRE</button>
            </form>
            
            <p class="switch-link">
                Vous êtes investisseur ? <a href="investisseur0.php">Cliquez ici</a>
                voulez vous connecter ? <a href="conectp.php">Cliquez ici</a>
                voulez retounez a la page d'acceuil ? <a href="../index.html">Cliquez ici</a>
            </p>
        </div>
    </div>
    
    <footer>
        &copy; <?= date('Y') ?> Invest Meet. Tous droits réservés.
    </footer>

    <script>
        document.getElementById('date').addEventListener('change', function() {
            const birthdate = new Date(this.value);
            const age = new Date().getFullYear() - birthdate.getFullYear();
            
            if (age < 18) {
                alert("Attention : vous devez avoir 18 ans minimum pour vous inscrire !");
                this.value = '';
            }
        });
    </script>
</body>
</html>