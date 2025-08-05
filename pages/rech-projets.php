<?php
// Connexion à la base de données
try {
    $pdo = new PDO('mysql:host=localhost;dbname=relation_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('Erreur : ' . $e->getMessage());
}

// Traitement du filtre
$domaine = isset($_GET['domaine']) ? $_GET['domaine'] : '';

// Requête pour récupérer les projets
$sql = "SELECT * FROM projet";
if (!empty($domaine)) {
    $sql .= " WHERE secteur_activite = :domaine";
}
$sql .= " ORDER BY date_creation DESC";
$stmt = $pdo->prepare($sql);
if (!empty($domaine)) {
    $stmt->bindParam(':domaine', $domaine);
}
$stmt->execute();
$projets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Recherche de Projets | Invest Meet</title>
    <link rel="stylesheet" href="../assets/css/rech-projets.css">
</head>
<body>
    <div class="head">
        <img src="../assets/img/meet.jpg" alt="Invest Meet" id="ph">
        <h2 class="logo">INVEST MEET</h2>
    </div>

    <header>
        <h1>Explorer les Projets</h1>
        <nav>
            <a href="pinvestisseur.php">Mon Profil</a>
            <a href="../deconnexion.php">Déconnexion</a>
            <a href="../help.html">Page d'aide</a>
        </nav>
    </header>

    <section class="filtres">
        <h2>Filtrer les projets</h2>
        <form method="get" action="rech-projets.php">
            <label for="domaine">Filtrer par domaine :</label>
            <select name="domaine" id="domaine" onchange="this.form.submit()">
                <option value="">-- Tous les domaines --</option>
                <option value="agriculture" <?= $domaine === 'agriculture' ? 'selected' : '' ?>>Agriculture</option>
                <option value="technologie" <?= $domaine === 'technologie' ? 'selected' : '' ?>>Technologie</option>
                <option value="santé" <?= $domaine === 'santé' ? 'selected' : '' ?>>Santé</option>
                <option value="éducation" <?= $domaine === 'éducation' ? 'selected' : '' ?>>Éducation</option>
                <option value="énergie" <?= $domaine === 'énergie' ? 'selected' : '' ?>>Énergie</option>
                <option value="commerce" <?= $domaine === 'commerce' ? 'selected' : '' ?>>Commerce</option>
            </select>
        </form>
    </section>

    <section class="liste-projets" id="listeProjets">
        <?php if (count($projets) > 0): ?>
            <?php foreach ($projets as $projet): ?>
                <div class="projet">
                    <h3><?= htmlspecialchars($projet['titre']) ?></h3>
                    <p><strong>Domaine :</strong> <?= htmlspecialchars($projet['secteur_activite']) ?></p>
                    <p><strong>Budget recherché :</strong> <?= number_format($projet['montant_demande'], 2, ',', ' ') ?> €</p>
                    <button onclick="location.href='detprojet.php?id=<?= $projet['id_projet'] ?>'">Voir plus</button>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Aucun projet trouvé.</p>
        <?php endif; ?>
    </section>
</body>
</html>
