<?php

// Inclure le fichier de configuration
require_once '../config.php';

// Initialisation des variables
$errors = [];
$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['form_data']);

// Si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données
    $form_data = [
        'nom' => trim($_POST['nom'] ?? ''),
        'prenom' => trim($_POST['prenom'] ?? ''),
        'statut_professionnel' => trim($_POST['statut_professionnel'] ?? ''),
        'nationalite' => trim($_POST['nationalite'] ?? ''),
        'adresse' => trim($_POST['adresse'] ?? ''),
        'telephone' => trim($_POST['telephone'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'domaine_expertise' => trim($_POST['domaine_expertise'] ?? ''),
        'experience' => trim($_POST['experience'] ?? '')
    ];

    // Validation des données
    if (empty($form_data['nom']) || strlen($form_data['nom']) > 50) {
        $errors[] = "Le nom est obligatoire et doit faire moins de 50 caractères.";
    }

    if (empty($form_data['prenom']) || strlen($form_data['prenom']) > 50) {
        $errors[] = "Le prénom est obligatoire et doit faire moins de 50 caractères.";
    }

    if (!in_array($form_data['statut_professionnel'], ['physique', 'morale'])) {
        $errors[] = "Statut professionnel invalide.";
    }

    if (empty($form_data['nationalite'])) {
        $errors[] = "La nationalité est obligatoire.";
    }

    if (!empty($form_data['adresse']) && strlen($form_data['adresse']) > 65535) {
        $errors[] = "L'adresse est trop longue.";
    }

    if (!empty($form_data['telephone']) && !preg_match('/^[0-9]{8,20}$/', $form_data['telephone'])) {
        $errors[] = "Le numéro de téléphone doit contenir entre 8 et 20 chiffres.";
    }

    if (empty($form_data['email']) || !filter_var($form_data['email'], FILTER_VALIDATE_EMAIL) || strlen($form_data['email']) > 100) {
        $errors[] = "Email invalide ou trop long.";
    }

    if (empty($form_data['password']) || strlen($form_data['password']) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }

    if (!empty($form_data['domaine_expertise']) && strlen($form_data['domaine_expertise']) > 100) {
        $errors[] = "Le domaine d'expertise ne doit pas dépasser 100 caractères.";
    }

    // Si pas d'erreurs, procéder à l'inscription
    if (empty($errors)) {
        try {
            $password_hash = password_hash($form_data['password'], PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO investisseur 
                (nom, prenom, statut_professionnel, nationalite, adresse, telephone, email, password, domaine_expertise, experience) 
                VALUES 
                (:nom, :prenom, :statut_professionnel, :nationalite, :adresse, :telephone, :email, :password, :domaine_expertise, :experience)");

            $stmt->execute([
                ':nom' => $form_data['nom'],
                ':prenom' => $form_data['prenom'],
                ':statut_professionnel' => $form_data['statut_professionnel'],
                ':nationalite' => $form_data['nationalite'],
                ':adresse' => $form_data['adresse'],
                ':telephone' => $form_data['telephone'],
                ':email' => $form_data['email'],
                ':password' => $password_hash,
                ':domaine_expertise' => $form_data['domaine_expertise'],
                ':experience' => $form_data['experience']
            ]);

            $_SESSION['id_investisseur'] = $pdo->lastInsertId();
            $_SESSION['nom_investisseur'] = $form_data['nom'];
            $_SESSION['prenom_investisseur'] = $form_data['prenom'];
            $_SESSION['email_investisseur'] = $form_data['email'];

            header('Location: pinvestisseur.php');
            exit();

        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errors[] = "Cet email est déjà utilisé.";
            } else {
                error_log("Erreur d'inscription investisseur: " . $e->getMessage());
                $errors[] = "Erreur technique. Veuillez réessayer plus tard.";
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
    <title>Inscription Investisseur - Invest Meet</title>
    <link rel="stylesheet" href="../assets/css/investisseurs.css">
</head>
<body>
<div class="head">
    <img src="../assets/img/meet.jpg" alt="Invest Meet" id="ph">
    <h2 class="logo">INVEST MEET</h2>
</div>

<div class="main-container">
    <div class="form-container">
        <h2 class="form-title">S'INSCRIRE COMME INVESTISSEUR</h2>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($form_data['nom'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($form_data['prenom'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Statut professionnel</label>
                <div class="radio-group">
                    <label>
                        <input type="radio" name="statut_professionnel" value="physique" 
                            <?= ($form_data['statut_professionnel'] ?? '') === 'physique' ? 'checked' : '' ?> required>
                        Personne physique
                    </label>
                    <label>
                        <input type="radio" name="statut_professionnel" value="morale"
                            <?= ($form_data['statut_professionnel'] ?? '') === 'morale' ? 'checked' : '' ?>>
                        Personne morale
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label for="nationalite">Nationalité</label>
                <select id="nationalite" name="nationalite" required>
                    <option value="">-- Choisir votre nationalité --</option>
                    <?php 
                    $nationalites = ['beninoise','francaise','canadienne','americaine','anglaise','nigeriane','ivoirienne','senegalaise','malienne','marocaine','algerienne','allemande','italienne','espagnole','indienne','chinoise','japonaise','camerounaise','congolaise','togolaise','autre'];
                    foreach ($nationalites as $nat):
                    ?>
                        <option value="<?= $nat ?>" <?= ($form_data['nationalite'] ?? '') === $nat ? 'selected' : '' ?>>
                            <?= ucfirst($nat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="adresse">Adresse</label>
                <input type="text" id="adresse" name="adresse" value="<?= htmlspecialchars($form_data['adresse'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="telephone">Téléphone</label>
                <input type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($form_data['telephone'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($form_data['email'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required placeholder="Minimum 8 caractères">
            </div>

            <div class="form-group">
                <label for="domaine_expertise">Domaine d'expertise</label>
                <input type="text" id="domaine_expertise" name="domaine_expertise" value="<?= htmlspecialchars($form_data['domaine_expertise'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="experience">Expérience</label>
                <textarea id="experience" name="experience"><?= htmlspecialchars($form_data['experience'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="submit-btn">S'INSCRIRE</button>
        </form>

        <p class="switch-link">
            Vous êtes porteur de projet ? <a href="porteur.php">Cliquez ici</a>
        </p>
    </div>
</div>

<footer>
    &copy; <?= date('Y') ?> Invest Meet. Tous droits réservés.
</footer>
</body>
</html>