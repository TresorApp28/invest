<?php
require_once '../config.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: admin-dash.html');
    exit;
}

// Connexion à la base de données
try {
    $db = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8", $DB_USER, $DB_PASS);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    $_SESSION['notification'] = [
        'type' => 'error',
        'message' => 'Erreur de connexion à la base de données'
    ];
    header('Location: ad-validation.html');
    exit;
}

// Traitement des actions (validation/refus)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['projet_id'])) {
    $projetId = (int)$_POST['projet_id'];
    $action = $_POST['action'];
    
    try {
        if ($action === 'valider') {
            $stmt = $db->prepare("UPDATE projets SET statut = 'validé', date_validation = NOW(), validateur_id = ? WHERE id_projet = ?");
            $stmt->execute([$_SESSION['user']['id'], $projetId]);
            
            // Envoyer un email au porteur
            // (code d'envoi d'email à implémenter)
            
            $_SESSION['notification'] = [
                'type' => 'success',
                'message' => 'Le projet a été validé avec succès.'
            ];
        } 
        elseif ($action === 'refuser') {
            $stmt = $db->prepare("UPDATE projets SET statut = 'refusé', date_validation = NOW(), validateur_id = ? WHERE id_projet = ?");
            $stmt->execute([$_SESSION['user']['id'], $projetId]);
            
            // Envoyer un email au porteur
            // (code d'envoi d'email à implémenter)
            
            $_SESSION['notification'] = [
                'type' => 'success',
                'message' => 'Le projet a été refusé.'
            ];
        }
        
        header('Location: ad-validation.html');
        exit;
        
    } catch (PDOException $e) {
        $_SESSION['notification'] = [
            'type' => 'error',
            'message' => 'Une erreur est survenue lors du traitement du projet.'
        ];
        header('Location: ad-validation.html');
        exit;
    }
}

// Récupérer les statistiques
$stats = [
    'validated_today' => 0
];

try {
    $stmt = $db->prepare("SELECT COUNT(*) FROM projets WHERE statut = 'validé' AND DATE(date_validation) = CURDATE()");
    $stmt->execute();
    $stats['validated_today'] = $stmt->fetchColumn();
} catch (PDOException $e) {
    // On continue même si les stats échouent
}

// Récupérer les projets en attente avec pagination et filtres
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($currentPage < 1) $currentPage = 1;

$perPage = 10;
$offset = ($currentPage - 1) * $perPage;

$whereClause = "WHERE p.statut = 'en_attente'";
$params = [];
$domaine = isset($_GET['domaine']) ? $_GET['domaine'] : '';

if (!empty($domaine)) {
    $whereClause .= " AND p.domaine = :domaine";
    $params[':domaine'] = $domaine;
}

try {
    // Requête pour les projets
    $sql = "SELECT p.*, u.nom as porteur, u.email 
            FROM projets p
            JOIN utilisateurs u ON p.porteur_id = u.id_utilisateur
            $whereClause
            ORDER BY p.date_soumission ASC
            LIMIT :offset, :perPage";
    
    $stmt = $db->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $projets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Requête pour le nombre total
    $countSql = "SELECT COUNT(*) FROM projets p $whereClause";
    $stmt = $db->prepare($countSql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    $totalProjects = $stmt->fetchColumn();
    $totalPages = ceil($totalProjects / $perPage);
    
} catch (PDOException $e) {
    $_SESSION['notification'] = [
        'type' => 'error',
        'message' => 'Erreur lors de la récupération des projets'
    ];
    $projets = [];
    $totalPages = 1;
}

// Inclure la vue
require 'ad-validation.html';
?>