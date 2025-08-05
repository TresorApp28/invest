<?php
// CONNEXION À LA BASE DE DONNÉES
try {
    $conn = new PDO("mysql:host=localhost;dbname=relation_db;charset=utf8mb4", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Récupérer le type de liste à afficher
    $liste_type = $_GET['liste'] ?? '';
    
    // REQUÊTES STATISTIQUES
    $stats = [
        'investisseurs' => $conn->query("SELECT COUNT(*) FROM investisseur")->fetchColumn(),
        'porteurs' => $conn->query("SELECT COUNT(*) FROM porteur")->fetchColumn(),
        'projets' => $conn->query("SELECT COUNT(*) FROM projet")->fetchColumn(),
        'investissements' => $conn->query("SELECT COALESCE(SUM(montant_investi), 0) FROM investissement")->fetchColumn()
    ];
    
    // REQUÊTES LISTES DÉTAILLÉES
    $liste_data = null;
    $liste_headers = [];
    
    if ($liste_type && in_array($liste_type, ['investisseurs', 'porteurs', 'projets'])) {
        switch($liste_type) {
            case 'investisseurs':
                $liste_data = $conn->query("SELECT * FROM investisseur ORDER BY nom, prenom");
                $liste_headers = ['ID', 'Nom', 'Prénom', 'Email', 'Téléphone', 'Domaine'];
                break;
            case 'porteurs':
                $liste_data = $conn->query("SELECT * FROM porteur ORDER BY nom, prenom");
                $liste_headers = ['ID', 'Nom', 'Prénom', 'Email', 'Téléphone', 'Niveau étude'];
                break;
            case 'projets':
                $liste_data = $conn->query("SELECT * FROM projet ORDER BY titre");
                $liste_headers = ['ID', 'Titre', 'Statut', 'Montant', 'Date création'];
                break;
        }
    }
    
    // REQUÊTE PROJETS AVEC MONTANTS
    $projets = $conn->query("
        SELECT p.id_projet, p.titre, p.statut, 
               CONCAT(pt.nom, ' ', pt.prenom) AS nom_porteur, 
               p.montant_demande,
               COALESCE(SUM(i.montant_investi), 0) AS montant_total
        FROM projet p
        LEFT JOIN porteur pt ON p.id_porteur = pt.id_porteur
        LEFT JOIN investissement i ON p.id_projet = i.id_projet
        GROUP BY p.id_projet
    ");
    
} catch(PDOException $e) {
    die("<div class='alert alert-danger'>Erreur de connexion : " . $e->getMessage() . "</div>");
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Admin - Invest Meet</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
  <style>
    .card { transition: transform 0.3s; cursor: pointer; }
    .card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .progress { height: 10px; }
    .table th { background-color: #f8f9fa; }
    .clickable { cursor: pointer; }
    .badge { font-size: 0.9em; }
  </style>
</head>
<body class="bg-light">
<div class="container py-5">
  <h1 class="mb-4"><i class="bi bi-speedometer2"></i> Dashboard Admin</h1>
  
  <!-- SECTION STATISTIQUES -->
  <div class="row mb-4">
    <?php foreach ([
        ['investisseurs', 'primary', 'people', 'Investisseurs'],
        ['porteurs', 'success', 'person-badge', 'Porteurs'],
        ['projets', 'warning', 'folder', 'Projets'],
        ['investissements', 'danger', 'cash-coin', 'Investissements']
    ] as $item): ?>
    <div class="col-md-3 mb-3">
      <div class="card text-white bg-<?= $item[1] ?> h-100" 
           onclick="window.location.href='?liste=<?= $item[0] ?>'">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <h5 class="card-title"><i class="bi bi-<?= $item[2] ?>"></i> <?= $item[3] ?></h5>
              <p class="card-text fs-2">
                <?= $item[0] === 'investissements' 
                    ? number_format($stats[$item[0]], 0, ',', ' ') . ' FCFA' 
                    : $stats[$item[0]] ?>
              </p>
            </div>
            <i class="bi bi-graph-up fs-1"></i>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- SECTION LISTE DÉTAILLÉE -->
  <?php if ($liste_type && $liste_data): ?>
  <div class="card shadow mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
      <h3 class="mb-0"><i class="bi bi-list-ul"></i> Liste des <?= ucfirst($liste_type) ?></h3>
      <a href="?" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i> Fermer</a>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover">
          <thead class="table-light">
            <tr>
              <?php foreach ($liste_headers as $header): ?>
                <th><?= $header ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php while($row = $liste_data->fetch()): ?>
            <tr class="clickable" onclick="window.location.href='<?= $liste_type ?>-detail.php?id=<?= $row['id_'.$liste_type] ?>'">
              <?php if ($liste_type === 'investisseurs'): ?>
                <td><?= $row['id_investisseur'] ?></td>
                <td><?= htmlspecialchars($row['nom']) ?></td>
                <td><?= htmlspecialchars($row['prenom']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= htmlspecialchars($row['telephone']) ?></td>
                <td><?= htmlspecialchars($row['domaine_expertise']) ?></td>
              <?php elseif ($liste_type === 'porteurs'): ?>
                <td><?= $row['id_porteur'] ?></td>
                <td><?= htmlspecialchars($row['nom']) ?></td>
                <td><?= htmlspecialchars($row['prenom']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><?= htmlspecialchars($row['numero_tel']) ?></td>
                <td><?= htmlspecialchars($row['niveau_etu']) ?></td>
              <?php elseif ($liste_type === 'projets'): ?>
                <td><?= $row['id_projet'] ?></td>
                <td><?= htmlspecialchars($row['titre']) ?></td>
                <td><span class="badge bg-<?= 
                    $row['statut'] == 'actif' ? 'success' : 
                    ($row['statut'] == 'en attente' ? 'warning' : 'secondary') ?>">
                    <?= ucfirst($row['statut']) ?>
                  </span>
                </td>
                <td><?= number_format($row['montant_demande'], 0, ',', ' ') ?> FCFA</td>
                <td><?= date('d/m/Y', strtotime($row['date_creation'])) ?></td>
              <?php endif; ?>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- SECTION LISTE DES PROJETS -->
  <div class="card shadow mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
      <h3 class="mb-0"><i class="bi bi-search"></i> Liste des projets</h3>
      <a href="nouveau-projet.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Ajouter</a>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover">
          <thead class="table-light">
            <tr>
              <th>ID</th>
              <th>Titre</th>
              <th>Porteur</th>
              <th>Montant demandé</th>
              <th>Investi</th>
              <th>Progression</th>
              <th>Statut</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while($row = $projets->fetch()): ?>
            <?php 
              $pourcentage = $row['montant_demande'] > 0 ? 
                ($row['montant_total'] / $row['montant_demande']) * 100 : 0;
              $progress_class = $pourcentage >= 100 ? 'bg-success' : ($pourcentage >= 50 ? 'bg-info' : 'bg-warning');
            ?>
            <tr class="clickable" onclick="window.location.href='projet-detail.php?id=<?= $row['id_projet'] ?>'">
              <td><?= $row['id_projet'] ?></td>
              <td><?= htmlspecialchars($row['titre']) ?></td>
              <td><?= htmlspecialchars($row['nom_porteur']) ?></td>
              <td><?= number_format($row['montant_demande'], 0, ',', ' ') ?> FCFA</td>
              <td><?= number_format($row['montant_total'], 0, ',', ' ') ?> FCFA</td>
              <td>
                <div class="progress">
                  <div class="progress-bar <?= $progress_class ?>" 
                       style="width: <?= min($pourcentage, 100) ?>%">
                    <?= round($pourcentage) ?>%
                  </div>
                </div>
              </td>
              <td>
                <span class="badge bg-<?= 
                  $row['statut'] == 'actif' ? 'success' : 
                  ($row['statut'] == 'en attente' ? 'warning' : 'secondary') ?>">
                  <?= ucfirst($row['statut']) ?>
                </span>
              </td>
              <td>
                <a href="projet-edit.php?id=<?= $row['id_projet'] ?>" class="btn btn-sm btn-outline-success" title="Éditer">
                  <i class="bi bi-pencil"></i>
                </a>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>