<?php
/**
 * Fichier de déconnexion sécurisée
 * Cours Secondaire Elites Divo
 * 
 * Gère la déconnexion des utilisateurs avec nettoyage complet des sessions
 * et journalisation des événements de sécurité.
 */

session_start();

// Inclure les fichiers nécessaires
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php'; // Contient logSecurityEvent et cleanExpiredSessions

// Définir la fonction logSecurityEvent si elle n'existe pas
if (!function_exists('logSecurityEvent')) {
    function logSecurityEvent($eventType, $message, $level = 'info') {
        $logFile = __DIR__ . '/logs/security.log';
        $date = date('Y-m-d H:i:s');
        $entry = "[$date][$level][$eventType] $message" . PHP_EOL;
        file_put_contents($logFile, $entry, FILE_APPEND);
    }
}

// Vérifier si l'utilisateur est connecté
if (!estConnecte()) {
    header('Location: login.php?message=already_logged_out');
    exit;
}

// Variables pour le logging
$userId = $_SESSION['user_id'] ?? 'unknown';
$userType = $_SESSION['type_utilisateur'] ?? 'unknown';
$username = $_SESSION['username'] ?? 'unknown';
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

try {
    $pdo = getDatabase();
    
    // Enregistrer la déconnexion dans la base de données (optionnel)
    $logStmt = $pdo->prepare("
        INSERT INTO logs_connexions (user_id, type_utilisateur, action, ip_address, user_agent, created_at) 
        VALUES (?, ?, 'logout', ?, ?, NOW())
    ");
    $logStmt->execute([
        $userId,
        $userType,
        $ipAddress,
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);

    logSecurityEvent('logout_success', "Déconnexion réussie: $username ($userType) depuis $ipAddress", 'info');

} catch (Exception $e) {
    error_log("Erreur lors de l'enregistrement de la déconnexion : " . $e->getMessage());
    logSecurityEvent('logout_error', "Erreur déconnexion: $username ($userType) - " . $e->getMessage(), 'warning');
}

// Détruire toutes les données de session
$_SESSION = [];
session_unset();
session_destroy();

// Supprimer le cookie de session si existant
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
}

// Supprimer d'autres cookies liés à l'authentification
$cookiesToDelete = ['remember_token', 'user_preferences', 'last_activity'];
foreach ($cookiesToDelete as $cookieName) {
    if (isset($_COOKIE[$cookieName])) {
        setcookie($cookieName, '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
    }
}

// Nettoyer les sessions expirées (maintenance)
if (function_exists('cleanExpiredSessions')) {
    cleanExpiredSessions();
}

// Déterminer la page de redirection
$redirect = $_GET['redirect'] ?? 'login.php';
$allowedRedirects = ['index.php', 'login.php', 'contact.php', 'about.php'];
if (!in_array($redirect, $allowedRedirects)) {
    $redirect = 'login.php';
}

$message = urlencode('Vous avez été déconnecté avec succès.');
header("Location: {$redirect}?message=logout_success&msg={$message}");
exit;
?>
