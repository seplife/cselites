<?php
// =====================================
// includes/security.php
// Fonctions de sécurité
// =====================================

// Démarre la session si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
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
 * Vérifie un token CSRF
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Protection contre les attaques par force brute
 */
function checkRateLimit($identifier, $maxAttempts = 5, $timeWindow = 300) {
    // Plus besoin de session_start ici
    $key = 'rate_limit_' . hash('sha256', $identifier);
    $now = time();

    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 0, 'first_attempt' => $now];
    }

    $attempts = $_SESSION[$key];

    // Reset si la fenêtre de temps est dépassée
    if ($now - $attempts['first_attempt'] > $timeWindow) {
        $_SESSION[$key] = ['count' => 1, 'first_attempt' => $now];
        return true;
    }

    // Vérifier si limite atteinte
    if ($attempts['count'] >= $maxAttempts) {
        return false;
    }

    $_SESSION[$key]['count']++;
    return true;
}

/**
 * Validation et nettoyage des entrées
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

/**
 * Chiffrement des données sensibles
 */
function encryptData($data, $key = null) {
    if ($key === null) $key = hash('sha256', DB_NAME . 'encryption_salt');
    $iv = random_bytes(16);
    $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
    return base64_encode($iv . $encrypted);
}

/**
 * Déchiffrement des données
 */
function decryptData($encryptedData, $key = null) {
    if ($key === null) $key = hash('sha256', DB_NAME . 'encryption_salt');
    $data = base64_decode($encryptedData);
    $iv = substr($data, 0, 16);
    $encrypted = substr($data, 16);
    return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
}

/**
 * Vérification des permissions utilisateur
 */
function hasPermission($permission, $userId = null) {
    if ($userId === null && !estConnecte()) return false;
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

/**
 * Nettoyage des sessions expirées
 */
function cleanExpiredSessions() {
    global $pdo;
    
    if (!$pdo) return;
    
    try {
        $stmt = $pdo->prepare("
            DELETE FROM sessions_utilisateurs 
            WHERE derniere_activite < DATE_SUB(NOW(), INTERVAL 3600 SECOND)
        ");
        $stmt->execute();
    } catch (PDOException $e) {
        error_log("Erreur nettoyage sessions : " . $e->getMessage());
    }
}

/**
 * Log des tentatives de sécurité
 */
function logSecurityEvent($event, $details = '', $severity = 'info') {
    global $pdo;
    
    if (!$pdo) return;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO security_logs (event_type, details, severity, ip_address, user_agent, date_event) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $event,
            $details,
            $severity,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (PDOException $e) {
        error_log("Erreur log sécurité : " . $e->getMessage());
    }
}

/**
 * Validation d'email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validation de numéro de téléphone ivoirien
 */
function isValidPhone($phone) {
    // Format ivoirien : +225 XX XX XX XX XX ou 07/05/01 XX XX XX XX
    $pattern = '/^(\+225\s?)?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}$/';
    return preg_match($pattern, $phone);
}

/**
 * Génération de mot de passe aléatoire
 */
function generateRandomPassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $password = '';
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    
    return $password;
}

/**
 * Vérification de l'intégrité d'un fichier uploadé
 */
function validateFileUpload($file, $allowedTypes = ['jpg', 'png', 'pdf'], $maxSize = 5242880) {
    $errors = [];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Erreur lors de l\'upload du fichier';
        return $errors;
    }
    
    if ($file['size'] > $maxSize) {
        $errors[] = 'Fichier trop volumineux (max ' . ($maxSize / 1024 / 1024) . 'MB)';
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedTypes)) {
        $errors[] = 'Type de fichier non autorisé';
    }
    
    // Vérification MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowedMimes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    
    if (isset($allowedMimes[$extension]) && $mimeType !== $allowedMimes[$extension]) {
        $errors[] = 'Le contenu du fichier ne correspond pas à son extension';
    }
    
    return $errors;
}

/**
 * Détection d'injection SQL basique
 */
function detectSQLInjection($input) {
    $patterns = [
        '/(\b(SELECT|INSERT|UPDATE|DELETE|DROP|UNION|CREATE|ALTER)\b)/i',
        '/(\-\-|\#|\/\*|\*\/)/i',
        '/(\bOR\b.*\b=\b|\bAND\b.*\b=\b)/i'
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $input)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Détection d'injection XSS
 */
function detectXSS($input) {
    $patterns = [
        '/<script[^>]*>.*?<\/script>/is',
        '/javascript:/i',
        '/on\w+\s*=/i',
        '/<iframe[^>]*>.*?<\/iframe>/is'
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $input)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Blocage d'IP malveillante
 */
function blockMaliciousIP($ip, $reason = 'Activité suspecte') {
    global $pdo;
    
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO blocked_ips (ip_address, reason, date_blocked) 
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()
        ");
        
        return $stmt->execute([$ip, $reason]);
    } catch (PDOException $e) {
        error_log("Erreur blocage IP : " . $e->getMessage());
        return false;
    }
}

/**
 * Vérification si une IP est bloquée
 */
function isIPBlocked($ip) {
    global $pdo;
    
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM blocked_ips 
            WHERE ip_address = ? AND date_blocked > DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $stmt->execute([$ip]);
        
        return $stmt->fetchColumn() > 0;
    } catch (PDOException $e) {
        error_log("Erreur vérification IP : " . $e->getMessage());
        return false;
    }
}

/**
 * Génération de token sécurisé pour reset password
 */
function generateSecureToken($length = 64) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Hashage sécurisé de mot de passe
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_ARGON2ID, [
        'memory_cost' => 65536,
        'time_cost' => 4,
        'threads' => 3
    ]);
}

/**
 * Vérification de mot de passe
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}
?>