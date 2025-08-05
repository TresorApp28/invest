<?php
require_once 'config.php';
require_once 'functions.php';

// Exemple d'utilisation pour l'upload d'images de profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    try {
        $filepath = uploadFile($_FILES['avatar'], 'avatars/');
        
        // Mise à jour en BDD
        $stmt = $pdo->prepare("
            UPDATE utilisateur 
            SET avatar = ? 
            WHERE id_utilisateur = ?
        ");
        $stmt->execute([$filepath, $_SESSION['user']['id']]);
        
        $_SESSION['success'] = "Avatar mis à jour !";
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}
?>