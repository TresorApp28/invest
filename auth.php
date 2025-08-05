<?php
require_once 'config.php';

/**
 * Vérifie si l'utilisateur est connecté
 * @return bool|array Retourne false ou les données utilisateur
 */
function isLoggedIn() {
    if (empty($_SESSION['user'])) {
        return false;
    }
    return $_SESSION['user'];
}

/**
 * Vérifie le rôle de l'utilisateur
 * @param string $role Role à vérifier (admin, investisseur, porteur)
 */
function checkRole($role) {
    $user = isLoggedIn();
    if (!$user || $user['role'] !== $role) {
        header('HTTP/1.0 403 Forbidden');
        die("Accès refusé");
    }
}

// Redirection si non connecté
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: ../conectp.php');
        exit;
    }
}

// Vérification des tokens CSRF
function verifyCsrfToken() {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Token CSRF invalide");
    }
}
?>