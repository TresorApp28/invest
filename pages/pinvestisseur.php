<?php
// ==============================
// DEBUG : activer en dev
// ==============================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config.php';

// ==============================
// Vérification session
// ==============================
$id_investisseur = $_SESSION['user_id'] ?? $_SESSION['id_investisseur'] ?? null;

if (!$id_investisseur) {
    echo "<h2>Profil investisseur non trouvé. <a href='conectp.php'>Se connecter</a></h2>";
    exit();
}

// ==============================
// Traitement formulaire (update profil + photo)
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $telephone = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $domaine = trim($_POST['domaine_expertise'] ?? '');

    // Upload de la photo
    $photoPath = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/profils/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photoFile = uniqid() . '.' . $extension;
        $photoPath = $uploadDir . $photoFile;
        move_uploaded_file($_FILES['photo']['tmp_name'], $photoPath);
    }

    try {
        // Si photo non vide, on met à jour avec, sinon on garde l'existante
        if ($photoPath) {
            $stmt = $pdo->prepare("
                UPDATE investisseur 
                SET telephone = ?, adresse = ?, domaine_expertise = ?, photo = ?
                WHERE id_investisseur = ?
            ");
            $stmt->execute([$telephone, $adresse, $domaine, $photoPath, $id_investisseur]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE investisseur 
                SET telephone = ?, adresse = ?, domaine_expertise = ?
                WHERE id_investisseur = ?
            ");
            $stmt->execute([$telephone, $adresse, $domaine, $id_investisseur]);
        }

        $_SESSION['message'] = "Profil mis à jour avec succès";
        header('Location: pinvestisseur.php');
        exit;

    } catch (PDOException $e) {
        die("Erreur lors de la mise à jour : " . htmlspecialchars($e->getMessage()));
    }
}

// ==============================
// Récupérer l'investisseur + projets suivis
// ==============================
try {
    $stmt = $pdo->prepare("SELECT * FROM investisseur WHERE id_investisseur = ?");
    $stmt->execute([$id_investisseur]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        throw new Exception("Profil introuvable");
    }

    $stmtProjets = $pdo->prepare("
        SELECT p.* FROM projet p
        JOIN suivis s ON p.id_projet = s.id_projet
        WHERE s.id_investisseur = ?
        ORDER BY p.date_creation DESC
    ");
    $stmtProjets->execute([$id_investisseur]);
    $projets = $stmtProjets->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die(htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Profil Investisseur | Invest Meet</title>
    <link rel="stylesheet" href="../assets/css/pinvestisseur.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- HEADER -->
    <div class="header-container">
        <div class="logo-section">
            <img src="../assets/img/meet.jpg" alt="Invest Meet" class="logo">
            <h1>INVEST MEET</h1>
        </div>
        <nav class="main-nav">
            <a href="../index.html" class="nav-link"><i class="fas fa-home"></i> Accueil</a>
            <a href="rech-projets.php" class="nav-link"><i class="fas fa-search"></i> Explorer</a>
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

        <!-- HEADER PROFIL -->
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
                
            </div>
            <h2><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h2>
            <p class="member-since">
                Membre depuis 
                <?= !empty($user['date_inscription']) 
                    ? date('d/m/Y', strtotime($user['date_inscription'])) 
                    : date('d/m/Y') ?>
            </p>
        </section>

        <!-- DETAILS -->
        <section class="profile-details">
            <div class="detail-card">
                <h3><i class="fas fa-id-card"></i> Informations Personnelles</h3>
                <div class="detail-grid">
                    <div><strong>Email :</strong><p><?= htmlspecialchars($user['email']) ?></p></div>
                    <div><strong>Statut :</strong><p><?= ucfirst(htmlspecialchars($user['statut_professionnel'])) ?></p></div>
                    <div><strong>Nationalité :</strong><p><?= htmlspecialchars($user['nationalite']) ?></p></div>
                    <div><strong>Adresse :</strong><p><?= htmlspecialchars($user['adresse'] ?? 'Non renseignée') ?></p></div>
                </div>
            </div>

            <div class="detail-card">
                <h3><i class="fas fa-chart-line"></i> Activité d'investissement</h3>
                <div class="detail-grid">
                    <div><strong>Téléphone :</strong><p><?= htmlspecialchars($user['telephone'] ?? 'Non renseigné') ?></p></div>
                    <div><strong>Domaines d'expertise :</strong><p><?= htmlspecialchars($user['domaine_expertise'] ?? 'Non renseigné') ?></p></div>
                    <div><strong>Projets suivis :</strong><p><?= count($projets) ?></p></div>
                </div>
                <button class="edit-btn" onclick="openModal('edit-profile')">
                <i class="fas fa-edit"></i> Modifier le profil
            </button>
            </div>

            
        </section>

        <!-- PROJETS SUIVIS -->
        <section class="projects-section">
            <h3><i class="fas fa-bookmark"></i> Mes Projets Suivis</h3>
            <?php if (!empty($projets)): ?>
                <div class="projects-grid">
                    <?php foreach ($projets as $projet): ?>
                    <div class="project-card">
                        <h4><?= htmlspecialchars($projet['titre']) ?></h4>
                        <p class="project-domain"><?= ucfirst($projet['secteur_activite'] ?? 'Non spécifié') ?></p>
                        <p class="project-budget"><?= number_format($projet['montant_demande'], 0, ',', ' ') ?> € recherchés</p>
                        <a href="detprojet.php?id=<?= $projet['id_projet'] ?>" class="view-btn">
                            Voir détails <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-projects">
                    <i class="far fa-folder-open"></i>
                    <p>Vous ne suivez aucun projet pour le moment</p>
                    <a href="rech-projets.php" class="explore-btn">Explorer les projets <i class="fas fa-search"></i></a>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <!-- MODAL MODIFICATION PROFIL -->
    <div id="edit-profile" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('edit-profile')">&times;</span>
            <h3>Modifier le profil</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" name="telephone" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="adresse">Adresse</label>
                    <textarea name="adresse"><?= htmlspecialchars($user['adresse'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="domaine_expertise">Domaine d'expertise</label>
                    <input type="text" name="domaine_expertise" value="<?= htmlspecialchars($user['domaine_expertise'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="photo">Photo de profil</label>
                    <input type="file" name="photo" accept="image/*">
                </div>
                <button type="submit" class="submit-btn">Enregistrer</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) {
            document.getElementById(id).style.display = 'block';
        }
        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }
        window.onclick = function(e) {
            if (e.target.className === 'modal') {
                e.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>
