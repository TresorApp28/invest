<?php
// config.php
$host = 'localhost';
$dbname = 'relation_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupération et validation des données
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $secteur_activite = trim($_POST['secteur_activite'] ?? '');
    $montant_demande = floatval($_POST['montant_demande'] ?? 0);
    $id_porteur = $_SESSION['user_id'];

    // Validation des données
    $errors = [];
    
    if (empty($titre)) {
        $errors[] = "Le nom du projet est obligatoire";
    }

    if (empty($description)) {
        $errors[] = "La description est obligatoire";
    }

    if (empty($secteur_activite)) {
        $errors[] = "La catégorie est obligatoire";
    }
     if ($montant_demande <= 0) {
        $errors[] = "Le montant demandé doit être positif";
    }

    // Traitement du fichier de présentation
    $presentation_path = null;
    if (isset($_FILES['presentation_file']) && $_FILES['presentation_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/presentations/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $file_name = uniqid() . '_' . basename($_FILES['presentation_file']['name']);
        $target_path = $upload_dir . $file_name;

        // Vérification du type de fichier
        $allowed_types = ['application/pdf', 'application/vnd.ms-powerpoint', 
                         'application/vnd.openxmlformats-officedocument.presentationml.presentation'];
        $file_type = $_FILES['presentation_file']['type'];
        if (in_array($file_type, $allowed_types)) {
            if (move_uploaded_file($_FILES['presentation_file']['tmp_name'], $target_path)) {
                $presentation_path = $target_path;
            } else {
                $errors[] = "Erreur lors de l'upload du fichier";
            }
        } else {
            $errors[] = "Type de fichier non autorisé. Seuls PDF et PowerPoint sont acceptés";
        }
    } else {
        $errors[] = "Un fichier de présentation est obligatoire";
    }

    // Si pas d'erreurs, insertion en base
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO projet (
                    titre, 
                    description, 
                    date_creation, 
                    secteur_activite, 
                    montant_demande, 
                    statut, 
                    id_porteur,
                    presentation_path
                ) VALUES (
                    :titre, 
                    :description, 
                    CURDATE(), 
                    :secteur_activite, 
                    :montant_demande, 
                    'en attente', 
                    :id_porteur,
                    :presentation_path
                )
            ");

            $stmt->execute([
                ':titre' => $titre,
                ':description' => $description,
                ':secteur_activite' => $secteur_activite,
                ':montant_demande' => $montant_demande,
                ':id_porteur' => $id_porteur,
                ':presentation_path' => $presentation_path
            ]);

            // Redirection vers la page de succès
            header("Location: pporteur.php");
            exit();

        } catch(PDOException $e) {
            $errors[] = "Erreur technique: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau Projet | Invest Meet</title>
    <link rel="stylesheet" href="../assets/css/n-projet.css">
</head>
<body>
    <div class="head">
        <img src="../assets/img/meet.jpg" alt="Invest Meet" id="ph">
        <h2 class="logo">INVEST MEET</h2>
    </div>

    <div class="form-container">
        <h1>Créer un nouveau projet</h1>
        
        <?php if (!empty($errors)): ?>
            <div class="error-message">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form id="project-form" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="project-name">Nom du projet*</label>
                <input type="text" id="project-name" name="titre" required 
                       value="<?= htmlspecialchars($_POST['titre'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="project-category">Catégorie*</label>
                <select id="project-category" name="secteur_activite" required>
                    <option value="">Sélectionnez...</option>
                    <option value="technologie" <?= (($_POST['secteur_activite'] ?? '') === 'technologie' ? 'selected' : '') ?>>Technologie</option>
                    <option value="sante" <?= (($_POST['secteur_activite'] ?? '') === 'sante' ? 'selected' : '') ?>>Santé</option>
                    <option value="education" <?= (($_POST['secteur_activite'] ?? '') === 'education' ? 'selected' : '') ?>>Éducation</option>
                    <option value="finance" <?= (($_POST['secteur_activite'] ?? '') === 'finance' ? 'selected' : '') ?>>Finance</option>
                    <option value="environnement" <?= (($_POST['secteur_activite'] ?? '') === 'environnement' ? 'selected' : '') ?>>Environnement</option>
                    <option value="commerce" <?= (($_POST['secteur_activite'] ?? '') === 'commerce' ? 'selected' : '') ?>>Commerce</option>
                    <option value="culture" <?= (($_POST['secteur_activite'] ?? '') === 'culture' ? 'selected' : '') ?>>Culture</option>
                    <option value="art" <?= (($_POST['secteur_activite'] ?? '') === 'art' ? 'selected' : '') ?>>Art</option>
                    <option value="social" <?= (($_POST['secteur_activite'] ?? '') === 'social' ? 'selected' : '') ?>>Social</option>
                </select>
            </div>

            <div class="form-group">
                <label for="project-budget">Budget requis (FCFA)*</label>
                <input type="number" id="project-budget" name="montant_demande" required 
                       value="<?= htmlspecialchars($_POST['montant_demande'] ?? '') ?>">
            </div>

            <div class="form-group full-width">
                <label for="project-description">Description détaillée*</label>
                <textarea id="project-description" name="description" rows="6" required><?= 
                    htmlspecialchars($_POST['description'] ?? '') 
                ?></textarea>
            </div>

            <div class="form-group full-width">
                <label for="presentation-file">Fichier de présentation* (PDF ou PowerPoint)</label>
                <input type="file" id="presentation-file" name="presentation_file" accept=".pdf,.ppt,.pptx" required>
                <small class="form-text text-muted">Taille maximale: 5MB</small>
            </div>

            <button type="submit">Publier le projet</button>
        </form>
    </div>
</body>
</html>