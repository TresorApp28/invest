<?php
require_once 'config.php';

/**
 * Nettoie les données utilisateur
 * @param string $data Donnée à nettoyer
 * @return string Donnée nettoyée
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Upload sécurisé de fichier
 * @param array $file Fichier $_FILES['input_name']
 * @param string $subdir Sous-dossier (ex: 'projets/')
 * @return string Chemin relatif du fichier
 */
function uploadFile($file, $subdir = '') {
    // Vérification erreur upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Erreur lors de l'upload");
    }

    // Vérification taille
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new Exception("Fichier trop volumineux (>5MB)");
    }

    // Vérification type MIME
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_MIME_TYPES)) {
        throw new Exception("Type de fichier non autorisé");
    }

    // Génération nom sécurisé
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $subdir . uniqid() . '.' . $extension;
    $destination = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception("Erreur lors de l'enregistrement");
    }

    return 'uploads/' . $filename;
}

/**
 * Formatte les montants
 * @param float $montant
 * @param string $devise
 * @return string
 */
function formatMoney($montant, $devise = 'FCFA') {
    return number_format($montant, 0, ',', ' ') . ' ' . $devise;
}
?>