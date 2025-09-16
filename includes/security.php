<?php
// =====================================
// includes/security.php
// Fonctions de sécurité
// =====================================

// Démarre la session si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =====================================================
   Protection CSRF
   ===================================================== */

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

/* =====================================================
   Protection brute-force et entrée utilisateur
   ===================================================== */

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
 * Nettoyage des entrées
 */
function sanitizeInput($input, $type = 'string') {
    switch ($type) {
        case 'email':
            return filter_var(trim($input), FILTER_SANITIZE_EMAIL);
        case 'int':
            return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
        case 'float':
            return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        case 'url':
            return filter_var(trim($input), FILTER_SANITIZE_URL);
        case 'string':
        default:
            return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Validation forte des mots de passe
 */
function validatePassword($password) {
    $errors = [];
    if (strlen($password) < 8) $errors[] = "Le mot de passe doit contenir au moins 8 caractères";
    if (!preg_match('/[A-Z]/', $password)) $errors[] = "Le mot de passe doit contenir au moins une majuscule";
    if (!preg_match('/[a-z]/', $password)) $errors[] = "Le mot de passe doit contenir au moins une minuscule";
    if (!preg_match('/[0-9]/', $password)) $errors[] = "Le mot de passe doit contenir au moins un chiffre";
    if (!preg_match('/[^A-Za-z0-9]/', $password)) $errors[] = "Le mot de passe doit contenir au moins un caractère spécial";
    return empty($errors) ? true : $errors;
}

/* =====================================================
   Chiffrement des données
   ===================================================== */

function encryptData($data, $key = null) {
    if ($key === null) $key = hash('sha256', DB_NAME . 'encryption_salt', true);
    $iv = random_bytes(16);
    $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $encrypted);
}

function decryptData($encryptedData, $key = null) {
    if ($key === null) $key = hash('sha256', DB_NAME . 'encryption_salt', true);
    $data = base64_decode($encryptedData);
    $iv = substr($data, 0, 16);
    $encrypted = substr($data, 16);
    return openssl_decrypt($encrypted, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
}

/* =====================================================
   Gestion des permissions et sécurité
   ===================================================== */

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

/* =====================================================
   Contrôles d’accès par rôle
   ===================================================== */

function requireLogin() {
    if (!isset($_SESSION['user'])) {
        header("Location: ../login.php?error=login_required");
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['user']['role'] !== 'admin') {
        header("Location: ../unauthorized.php");
        exit();
    }
}

function requireStudent() {
    requireLogin();
    if ($_SESSION['user']['role'] !== 'eleve') {
        header("Location: ../unauthorized.php");
        exit();
    }
}

function requireParent() {
    requireLogin();
    if ($_SESSION['user']['role'] !== 'parent') {
        header("Location: ../unauthorized.php");
        exit();
    }
}

function requireTeacher() {
    requireLogin();
    if ($_SESSION['user']['role'] !== 'enseignant') {
        header("Location: ../unauthorized.php");
        exit();
    }
}
