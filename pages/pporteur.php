<?php
require_once '../config.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../pages/conectp.php');
    exit;
}

try {
    // Récupérer les infos du porteur
    $stmt = $pdo->prepare("SELECT * FROM porteur WHERE id_porteur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $porteur = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$porteur) {
        throw new Exception("Profil porteur non trouvé");
    }

    // Récupérer les projets du porteur
    $stmtProjets = $pdo->prepare("SELECT * FROM projet WHERE id_porteur = ? ORDER BY date_creation DESC");
    $stmtProjets->execute([$_SESSION['user_id']]);
    $projets = $stmtProjets->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
} catch (Exception $e) {
    die($e->getMessage());
}

// Traitement de la modification du profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier_profil'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['numero_tel']);
    $adresse = trim($_POST['adresse']);

    try {
        $stmt = $pdo->prepare("UPDATE porteur SET nom = ?, prenom = ?, email = ?, numero_tel = ?, adresse = ? WHERE id_porteur = ?");
        $stmt->execute([$nom, $prenom, $email, $telephone, $adresse, $_SESSION['user_id']]);
        
        // Mettre à jour les données en session
        $_SESSION['message'] = "Profil mis à jour avec succès";
        header("Location: pporteur.php");
        exit;
    } catch (PDOException $e) {
        $erreur = "Erreur lors de la mise à jour du profil : " . $e->getMessage();
    }
}


?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil Porteur | Invest Meet</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/pporteur.css">
</head>
<body>
    <div class="header-container">
        <div class="logo-section">
            <img src="../assets/img/meet.jpg" alt="Invest Meet" class="logo">
            <h1>INVEST MEET</h1>
        </div>
        
        <nav class="main-nav">
            <a href="../index.html" class="nav-link"><i class="fas fa-home"></i> Accueil</a>
            <a href="projets.php" class="nav-link"><i class="fas fa-project-diagram"></i> Mes Projets</a>
            <a href="../deconnexion.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
        </nav>
    </div>

    <main class="profile-container">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="success-message">
                <?= htmlspecialchars($_SESSION['message']); ?>
                <?php unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($erreur)): ?>
            <div class="error-message">
                <?= htmlspecialchars($erreur); ?>
            </div>
        <?php endif; ?>

        <section class="profile-header">
            <div class="avatar-img">
                <?php if (!empty($user['photo']) && file_exists($user['photo'])): ?>
    <img src="<?= $user['photo'] ?>" alt="Photo de profil" class="avatar">
<?php else: ?>
    <img src="../assets/img/profile.jpeg" alt="Photo de profil par défaut" class="avatar-img">
<button class="edit-btn" onclick="openModal('edit-profile')">
                    <i class="fas fa-pencil-alt"></i>
                </button>
    <?php endif; ?>
            <h2><?= htmlspecialchars($porteur['prenom'] . ' ' . $porteur['nom']) ?></h2>
            <p class="member-since">
                Membre depuis 
                <?= !empty($user['date_inscription']) 
                    ? date('d/m/Y', strtotime($user['date_inscription'])) 
                    : date('d/m/Y') ?>
            </p>
        </section>

        <section class="profile-details">
            <div class="detail-card">
                <h3><i class="fas fa-id-card"></i> Informations Personnelles</h3>
                <div class="detail-grid">
                    <div>
                        <strong>Nom :</strong>
                        <p><?= htmlspecialchars($porteur['nom']) ?></p>
                    </div>
                    <div>
                        <strong>Prénom :</strong>
                        <p><?= htmlspecialchars($porteur['prenom']) ?></p>
                    </div>
                    <div>
                        <strong>Email :</strong>
                        <p><?= htmlspecialchars($porteur['email']) ?></p>
                    </div>
                    <div>
                        <strong>Téléphone :</strong>
                        <p><?= !empty($porteur['numero_tele']) ? htmlspecialchars($porteur['numero_tel']) : 'Non renseigné' ?></p>
                    </div>
                    <div>
                        <strong>Adresse :</strong>
                        <p><?= !empty($porteur['adresse']) ? htmlspecialchars($porteur['adresse']) : 'Non renseignée' ?></p>
                    </div>
                </div>
                <button class="edit-btn" onclick="openModal('edit-profile')">
                    <i class="fas fa-edit"></i> Modifier
                </button>
            </div>
        </section>

        <section class="projects-section">
            <?php if (!empty($projets)): endif; ?>
                <div class="projects-grid">
                    <?php foreach ($projets as $projet): ?>
                    <div class="project-card">
                        <h4><?= htmlspecialchars($projet['titre']) ?></h4>
                        <p class="project-domain">
                            <?= ucfirst(htmlspecialchars($projet['secteur_activite'])) ?>
                        </p>
                        <p class="project-budget">
                            <?= number_format($projet['montant_demande'], 0, ',', ' ') ?> € recherchés
                        </p>
                        <a href="detail-projet.php?id=<?= $projet['id_projet'] ?>" class="view-btn">
                            Voir détails <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php
// Sélectionner uniquement les projets publiés (par exemple : statut = 'validé')
$stmtPublies = $pdo->prepare("SELECT * FROM projet WHERE id_porteur = ? AND statut = 'validé' ORDER BY date_creation DESC");
$stmtPublies->execute([$_SESSION['user_id']]);
$projetsPublies = $stmtPublies->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="projects-section">
    <h3><i class="fas fa-check-circle"></i> Mes Projets Publiés</h3>

    <?php if (!empty($projetsPublies)): ?>
        <div class="projects-grid">
            <?php foreach ($projetsPublies as $projet): ?>
            <div class="project-card">
                <h4><?= htmlspecialchars($projet['titre']) ?></h4>
                <p class="project-domain"><?= ucfirst(htmlspecialchars($projet['secteur_activite'])) ?></p>
                <p class="project-budget"><?= number_format($projet['montant_demande'], 0, ',', ' ') ?> € recherchés</p>
                <a href="detail-projet.php?id=<?= $projet['id_projet'] ?>" class="view-btn">
                    Voir détails <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-projects">
            <i class="fas fa-eye-slash"></i>
            <p>Aucun projet n'est encore publié</p>
            <a href="n-projet.php" class="explore-btn"> Créer un nouveau projet <i class="fas fa-search"></i></a>
        </div>
    <?php endif; ?>
</section>

    </main>

    <!-- Modal de modification de profil -->
    <div id="edit-profile" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('edit-profile')">&times;</span>
            <h3>Modifier mon profil</h3>
            <form method="POST">
                <div class="form-group">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($porteur['nom']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($porteur['prenom']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($porteur['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($porteur['numero_tel']) ?>">
                </div>
                <div class="form-group">
                    <label for="adresse">Adresse</label>
                    <textarea id="adresse" name="adresse"><?= htmlspecialchars($porteur['adresse']) ?></textarea>
                </div>
                <button type="submit" name="modifier_profil" class="submit-btn">Enregistrer</button>
            </form>
        </div>
    </div>

    <footer class="footer">
        &copy; <?= date('Y') ?> Invest Meet. Tous droits réservés
    </footer>

    <script>
        // Gestion des modals
        function openModal(id) {
            document.getElementById(id).style.display = 'block';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        // Fermer en cliquant hors de la modal
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>