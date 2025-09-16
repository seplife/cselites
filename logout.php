<?php
/**
 * Fichier de déconnexion sécurisée
 * Cours Secondaire Elites Divo
 * 
 * Ce fichier gère la déconnexion des utilisateurs de manière sécurisée
 * avec nettoyage complet des sessions et logs de sécurité
 */

session_start();

// Inclure les fichiers nécessaires
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Vérifier si l'utilisateur est connecté
if (!estConnecte()) {
    // Si l'utilisateur n'est pas connecté, rediriger vers la page de connexion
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
    
    // Log de sécurité
    logSecurityEvent('logout_success', "Déconnexion réussie: $username ($userType) depuis $ipAddress", 'info');
    
} catch (Exception $e) {
    // En cas d'erreur, on continue la déconnexion mais on log l'erreur
    error_log("Erreur lors de l'enregistrement de la déconnexion : " . $e->getMessage());
    
    // Log de sécurité pour l'erreur
    logSecurityEvent('logout_error', "Erreur déconnexion: $username ($userType) - " . $e->getMessage(), 'warning');
}

// Détruire toutes les données de session
session_unset();

// Détruire la session
session_destroy();

// Supprimer le cookie de session si il existe
if (isset($_COOKIE[session_name()])) {
    setcookie(
        session_name(), 
        '', 
        time() - 3600, 
        '/', 
        '', 
        isset($_SERVER['HTTPS']), // Secure si HTTPS
        true // HttpOnly
    );
}

// Supprimer d'autres cookies liés à l'authentification si ils existent
$cookiesToDelete = ['remember_token', 'user_preferences', 'last_activity'];
foreach ($cookiesToDelete as $cookieName) {
    if (isset($_COOKIE[$cookieName])) {
        setcookie(
            $cookieName, 
            '', 
            time() - 3600, 
            '/', 
            '', 
            isset($_SERVER['HTTPS']), 
            true
        );
    }
}

// Nettoyer les sessions expirées (maintenance)
cleanExpiredSessions();

// Déterminer la page de redirection
$redirect = $_GET['redirect'] ?? 'login.php';

// Valider la redirection pour éviter les redirections malveillantes
$allowedRedirects = [
    'index.php',
    'login.php',
    'contact.php',
    'about.php'
];

// Si la redirection n'est pas dans la liste autorisée, utiliser login.php par défaut
if (!in_array($redirect, $allowedRedirects)) {
    $redirect = 'login.php';
}

// Message de confirmation de déconnexion
$message = urlencode('Vous avez été déconnecté avec succès.');

// Redirection avec message
header("Location: {$redirect}?message=logout_success&msg=" . $message);
exit;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Déconnexion - Cours Secondaire Elites Divo</title>
    <meta http-equiv="refresh" content="3;url=login.php">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full">
        <div class="bg-white rounded-2xl shadow-lg p-8 text-center">
            <div class="mb-6">
                <div class="mx-auto w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Déconnexion réussie</h2>
                <p class="text-gray-600">Vous avez été déconnecté en toute sécurité.</p>
            </div>
            
            <div class="mb-6">
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-blue-600 h-2 rounded-full animate-pulse" style="width: 100%"></div>
                </div>
                <p class="text-sm text-gray-500 mt-2">Redirection automatique vers la page de connexion...</p>
            </div>
            
            <div class="space-y-3">
                <a href="login.php" class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg font-medium hover:bg-blue-700 transition inline-block">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Se reconnecter
                </a>
                <a href="index.php" class="w-full bg-gray-100 text-gray-700 py-2 px-4 rounded-lg font-medium hover:bg-gray-200 transition inline-block">
                    <i class="fas fa-home mr-2"></i>
                    Retour à l'accueil
                </a>
            </div>
        </div>
    </div>
</body>
</html>