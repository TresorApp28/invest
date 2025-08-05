<?php
require_once '../config.php';

// Initialisation erreurs
$errors = [];

// Récupération + nettoyage des données
$nom                 = trim($_POST['nom'] ?? '');
$prenom              = trim($_POST['prenom'] ?? '');
$statut_professionnel = trim($_POST['statut_professionnel'] ?? '');
$nationalite         = trim($_POST['nationalite'] ?? '');
$adresse             = trim($_POST['adresse'] ?? '');
$telephone           = trim($_POST['telephone'] ?? '');
$email               = trim($_POST['email'] ?? '');
$password            = $_POST['password'] ?? '';
$domaine_expertise   = trim($_POST['domaine_expertise'] ?? '');
$experience          = trim($_POST['experience'] ?? '');

// -----------------------------
// VALIDATION
// -----------------------------
if (empty($nom) || strlen($nom) > 50) {
    $errors[] = "Le nom est obligatoire et doit faire moins de 50 caractères.";
}

if (empty($prenom) || strlen($prenom) > 50) {
    $errors[] = "Le prénom est obligatoire et doit faire moins de 50 caractères.";
}

if (!in_array($statut_professionnel, ['physique', 'morale'])) {
    $errors[] = "Statut professionnel invalide.";
}

if (empty($nationalite)) {
    $errors[] = "La nationalité est obligatoire.";
}

if (!empty($adresse) && strlen($adresse) > 65535) {
    $errors[] = "L'adresse est trop longue.";
}

if (!empty($telephone) && !preg_match('/^[0-9]{8,20}$/', $telephone)) {
    $errors[] = "Le numéro de téléphone doit contenir entre 8 et 20 chiffres.";
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $errors[] = "Email invalide ou trop long.";
}

if (empty($password) || strlen($password) < 8) {
    $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
}

if (!empty($domaine_expertise) && strlen($domaine_expertise) > 100) {
    $errors[] = "Le domaine d'expertise ne doit pas dépasser 100 caractères.";
}

// -----------------------------
// INSCRIPTION EN BDD
// -----------------------------
try {
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO investisseur 
        (nom, prenom, statut_professionnel, nationalite, adresse, telephone, email, password, domaine_expertise, experience) 
        VALUES 
        (:nom, :prenom, :statut_professionnel, :nationalite, :adresse, :telephone, :email, :password, :domaine_expertise, :experience)");

    $stmt->execute([
        ':nom'                 => $nom,
        ':prenom'              => $prenom,
        ':statut_professionnel'=> $statut_professionnel,
        ':nationalite'         => $nationalite,
        ':adresse'             => $adresse,
        ':telephone'           => $telephone,
        ':email'               => $email,
        ':password'            => $password_hash,
        ':domaine_expertise'   => $domaine_expertise,
        ':experience'          => $experience
    ]);

    $_SESSION['id_investisseur'] = $pdo->lastInsertId();
    $_SESSION['nom_investisseur'] = $nom;
    $_SESSION['prenom_investisseur'] = $prenom;
    $_SESSION['email_investisseur'] = $email;

    header('Location: investisseur0.php');
    exit();

} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        $errors[] = "Cet email est déjà utilisé.";
    } else {
        error_log("Erreur d'inscription investisseur: " . $e->getMessage());
        $errors[] = "Erreur technique. Veuillez réessayer plus tard.";
    }

    $_SESSION['inscription_errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header('Location: investisseur0.php');
    exit();
}
?>


