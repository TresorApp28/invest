<?php
// Connexion à la base de données
try {
    $pdo = new PDO('mysql:host=localhost;dbname=relation_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('Erreur : ' . $e->getMessage());
}

// Récupération de l'ID du projet
$id_projet = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_projet <= 0) {
    die('Projet non spécifié.');
}

// Requête pour obtenir les détails du projet + infos du porteur si disponible
$sql = "
    SELECT p.*, pr.nom AS nom_porteur, pr.prenom AS prenom_porteur, pr.email AS email_porteur
    FROM projet p
    LEFT JOIN porteur pr ON p.id_porteur = pr.id_porteur
    WHERE p.id_projet = :id_projet
";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':id_projet', $id_projet, PDO::PARAM_INT);
$stmt->execute();
$projet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$projet) {
    die("Projet introuvable.");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails du Projet - <?= htmlspecialchars($projet['titre']) ?></title>
    <link rel="stylesheet" href="../assets/css/detprojet.css">
</head>
<body>
    <header class="header">
        <img src="../assets/img/meet.jpg" alt="Logo" id="ph">
        <h2 class="logo">INVEST MEET</h2>
        <nav>
            <a href="rech-projets.php">← Retour</a>
            <a href="../index.html">Accueil</a>
            <a href="../deconnexion.php">Déconnexion</a>
        </nav>
    </header>

    <main class="contenu">
        <h1><?= htmlspecialchars($projet['titre']) ?></h1>

        <section class="bloc">
            <h3>Description du projet</h3>
            <p><?= nl2br(htmlspecialchars($projet['description'])) ?></p>
        </section>

        <section class="bloc">
            <h3>Secteur d'activité</h3>
            <p><?= htmlspecialchars($projet['secteur_activite']) ?></p>
        </section>

        <section class="bloc">
            <h3>Montant demandé</h3>
            <p><?= number_format($projet['montant_demande'], 2, ',', ' ') ?> €</p>
        </section>

        <section class="bloc">
            <h3>Date de création</h3>
            <p><?= htmlspecialchars($projet['date_creation']) ?></p>
        </section>

        <section class="bloc">
            <h3>Statut</h3>
            <p><?= htmlspecialchars($projet['statut']) ?></p>
        </section>

        <?php if ($projet['presentation_path']): ?>
        <section class="bloc">
            <h3>Présentation PDF</h3>
            <a href="<?= htmlspecialchars($projet['presentation_path']) ?>" target="_blank">Voir la présentation</a>
        </section>
        <?php endif; ?>

        <?php if ($projet['nom_porteur']): ?>
        <section class="bloc">
            <h3>Informations sur le porteur</h3>
            <p><strong>Nom :</strong> <?= htmlspecialchars($projet['nom_porteur']) ?> <?= htmlspecialchars($projet['prenom_porteur']) ?></p>
            <p><strong>Email :</strong> <?= htmlspecialchars($projet['email_porteur']) ?></p>
        </section>
        <?php endif; ?>
    </main>
</body>
</html>
