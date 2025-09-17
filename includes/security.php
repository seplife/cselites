<?php
// =====================================
// includes/security.php
// Fonctions de sécurité complètes
// =====================================

// Démarre la session si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Fonction de rate limiting pour éviter les attaques par force brute
 */
function checkRateLimit($identifier, $maxAttempts = 5, $timeWindow = 300) {
    $key = 'rate_limit_' . hash('sha256', $identifier);
    $now = time();

    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 0, 'first_attempt' => $now];
    }

    $attempts = $_SESSION[$key];

    if ($now - $attempts['first_attempt'] > $timeWindow) {
        $_SESSION[$key] = ['count' => 1, 'first_attempt' => $now];
        return true;
    }

    if ($attempts['count'] >= $maxAttempts) {
        return false;
    }

    $_SESSION[$key]['count']++;
    return true;
}

/**
 * Fonction de nettoyage des entrées utilisateur
 */
function sanitizeInput($input, $type = 'string') {
    if ($input === null || $input === '') {
        return '';
    }
    
    // Nettoyer les données de base
    $input = trim($input);
    
    switch ($type) {
        case 'email':
            return filter_var($input, FILTER_SANITIZE_EMAIL);
        case 'int':
        case 'integer':
            return (int) filter_var($input, FILTER_SANITIZE_NUMBER_INT);
        case 'float':
            return (float) filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        case 'url':
            return filter_var($input, FILTER_SANITIZE_URL);
        case 'string':
        default:
            return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Génère un token CSRF sécurisé
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifie un token CSRF soumis
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Log des événements de sécurité
 */
function logSecurityEvent($event, $details = '', $level = 'info') {
    $logFile = __DIR__ . '/../logs/security.log';
    
    // Créer le dossier logs s'il n'existe pas
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $userId = $_SESSION['user_id'] ?? 'anonymous';
    
    $logEntry = sprintf(
        "[%s] [%s] Event: %s | User: %s | IP: %s | Details: %s | User-Agent: %s\n",
        $timestamp,
        strtoupper($level),
        $event,
        $userId,
        $ip,
        $details,
        $userAgent
    );
    
    // Écrire dans le fichier de log
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Nettoie les sessions expirées
 */
function cleanExpiredSessions() {
    // Vérifier si la session actuelle est valide
    if (isset($_SESSION['derniere_activite'])) {
        $sessionTimeout = 3600; // 1 heure
        if (time() - $_SESSION['derniere_activite'] > $sessionTimeout) {
            session_destroy();
            return false;
        }
        $_SESSION['derniere_activite'] = time();
    }
    return true;
}

/**
 * Vérifie si l'utilisateur est connecté et redirige sinon
 */
function requireLogin() {
    if (!estConnecte()) {
        header("Location: ../login.php?error=login_required");
        exit();
    }
}

/**
 * Vérifie si l'utilisateur est admin et redirige sinon
 */
function requireAdmin() {
    requireLogin();
    if (!isset($_SESSION['type_utilisateur']) || $_SESSION['type_utilisateur'] !== 'admin') {
        header("Location: ../login.php?error=access_denied");
        exit();
    }
}

/**
 * Vérifie si l'utilisateur est enseignant et redirige sinon
 */
function requireTeacher() {
    requireLogin();
    if (!isset($_SESSION['type_utilisateur']) || $_SESSION['type_utilisateur'] !== 'enseignant') {
        header("Location: ../login.php?error=access_denied");
        exit();
    }
}

/**
 * Vérifie si l'utilisateur est élève et redirige sinon
 */
function requireStudent() {
    requireLogin();
    if (!isset($_SESSION['type_utilisateur']) || $_SESSION['type_utilisateur'] !== 'eleve') {
        header("Location: ../login.php?error=access_denied");
        exit();
    }
}

/**
 * Vérifie si l'utilisateur est parent et redirige sinon
 */
function requireParent() {
    requireLogin();
    if (!isset($_SESSION['type_utilisateur']) || $_SESSION['type_utilisateur'] !== 'parent') {
        header("Location: ../login.php?error=access_denied");
        exit();
    }
}

/**
 * Vérifie les permissions générales
 */
function hasPermission($permission, $userId = null) {
    if ($userId === null && !isset($_SESSION['user_id'])) return false;
    $userId = $userId ?? $_SESSION['user_id'];
    $userType = $_SESSION['type_utilisateur'] ?? null;

    $permissions = [
        'admin' => ['*'],
        'enseignant' => ['view_notes','edit_notes','view_eleves','view_classes','create_devoirs','edit_devoirs','view_absences','edit_absences'],
        'parent' => ['view_enfant_notes','view_enfant_absences','view_enfant_devoirs','send_messages','view_bulletins'],
        'eleve' => ['view_my_notes','view_my_absences','view_my_devoirs','submit_devoirs','view_emploi_temps']
    ];

    if (!isset($permissions[$userType])) return false;
    return in_array('*', $permissions[$userType]) || in_array($permission, $permissions[$userType]);
}
?>