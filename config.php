<?php
session_start();

/**
 * Configuration des erreurs
 * - En production, afficher 0
 * - En développement, afficher 1
 */

// =============================
// Constantes de connexion BDD
// =============================
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'relation_db');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

// =============================
// Connexion PDO
// =============================
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false // Préparation sécurisée
        ]
    );
} catch (PDOException $e) {
    error_log("Erreur de connexion BDD : " . $e->getMessage());
    die("Erreur serveur, réessayez plus tard.");
}

// =============================
// Configuration Uploads
// =============================
define('UPLOAD_DIR', realpath(__DIR__ . '/../uploads') . '/');
define('ALLOWED_MIME_TYPES', ['image/jpeg', 'image/png', 'application/pdf']);
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB

// Créer le dossier uploads si inexistant
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// =============================
// Protection CSRF
// =============================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


?>
