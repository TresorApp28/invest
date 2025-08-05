<?php

require_once '../config.php'; // Fichier avec les paramètres de connexion DB

// Récupération des données
$user_type = $_POST['user_type'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

// Validation basique


// Vérifier le type d'utilisateur


// Connexion à la base de données
try {
   

    // 1. Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id_utilisateur FROM utilisateur WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        die("Cet email est déjà utilisé");
    }

    // 2. Hacher le mot de passe
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // 3. Récupérer les données temporaires de session


    $temp_data = $_SESSION['temp_data'];
    
    // 4. Insérer dans la base de données
    $stmt = $pdo->prepare("INSERT INTO utilisateur (nom,email, prenom, nationalite, adresse, date_de_naissance) 
                          VALUES (?, ?, ?, ?, ?,?)");
    
    $stmt->execute([
        $temp_data['nom'] ?? '',
        $temp_data['prenom'] ?? '',
        $temp_data['nationalite'] ?? '',
        $temp_data['adresse'] ?? '',
        $temp_data['date_de_naissance'] ?? ''

    ]);

    // 5. Créer la session utilisateur
    $_SESSION['user'] = [
        'id' => $pdo->lastInsertId(),
        'email' => $email,
        'user_type' => $user_type
    ];

    // 6. Redirection selon le type
    if ($user_type === 'investisseur') {
        header("Location: pinvestisseur.html");
    } else {
        header("Location: pporteur.html");
    }
    exit;

} catch (PDOException $e) {
    die("Erreur de base de données: " . $e->getMessage());
}