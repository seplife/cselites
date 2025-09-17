<?php
// =====================================
// includes/functions.php
// Fonctions utilitaires
// =====================================

/**
 * Formate une date au format français
 */
function formatDate($date, $format = 'd F Y') {
    if (empty($date)) return '';
    
    $mois_fr = [
        'January' => 'janvier', 'February' => 'février', 'March' => 'mars',
        'April' => 'avril', 'May' => 'mai', 'June' => 'juin',
        'July' => 'juillet', 'August' => 'août', 'September' => 'septembre',
        'October' => 'octobre', 'November' => 'novembre', 'December' => 'décembre'
    ];
    
    $jours_fr = [
        'Monday' => 'lundi', 'Tuesday' => 'mardi', 'Wednesday' => 'mercredi',
        'Thursday' => 'jeudi', 'Friday' => 'vendredi', 'Saturday' => 'samedi',
        'Sunday' => 'dimanche'
    ];
    
    try {
        $timestamp = is_numeric($date) ? $date : strtotime($date);
        $date_formatee = date($format, $timestamp);
        $date_formatee = strtr($date_formatee, $mois_fr);
        $date_formatee = strtr($date_formatee, $jours_fr);
        return $date_formatee;
    } catch (Exception $e) {
        return $date;
    }
}

/**
 * Tronque un texte à une longueur donnée
 */
function tronquerTexte($texte, $longueur = 100) {
    if (empty($texte) || strlen($texte) <= $longueur) {
        return $texte;
    }
    
    $texte_tronque = substr($texte, 0, $longueur);
    $dernier_espace = strrpos($texte_tronque, ' ');
    
    if ($dernier_espace !== false) {
        $texte_tronque = substr($texte_tronque, 0, $dernier_espace);
    }
    
    return $texte_tronque . '...';
}

/**
 * Sécurise l'affichage d'une chaîne
 */
function securiser($chaine) {
    return htmlspecialchars($chaine ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Génère une URL sécurisée
 */
function genererUrl($page, $params = []) {
    $url = $page;
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
}

/**
 * Vérifie si l'utilisateur est connecté
 */
function estConnecte() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Récupère le type d'utilisateur connecté
 */
function getTypeUtilisateur() {
    return $_SESSION['type_utilisateur'] ?? null;
}

/**
 * Redirige vers une page
 */
function rediriger($url) {
    if (!headers_sent()) {
        header("Location: $url");
        exit();
    } else {
        echo "<script>window.location.href='$url';</script>";
        exit();
    }
}

/**
 * Génère un token CSRF
 */
function genererTokenCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifie un token CSRF
 */
function verifierTokenCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Ajoute un message flash
 */
function afficherMessage($type, $message) {
    if (!isset($_SESSION['messages'])) {
        $_SESSION['messages'] = [];
    }
    $_SESSION['messages'][] = ['type' => $type, 'message' => $message];
}

/**
 * Récupère et supprime les messages flash
 */
function getMessages() {
    $messages = $_SESSION['messages'] ?? [];
    unset($_SESSION['messages']);
    return $messages;
}

/**
 * Valide un email
 */
function validerEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valide un numéro de téléphone
 */
function validerTelephone($telephone) {
    // Format ivoirien : +225 XX XX XX XX XX ou 07/05/01 XX XX XX XX
    $pattern = '/^(\+225\s?)?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}$/';
    return preg_match($pattern, $telephone);
}

/**
 * Génère un mot de passe aléatoire
 */
function genererMotDePasse($longueur = 8) {
    $caracteres = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $mot_de_passe = '';
    
    for ($i = 0; $i < $longueur; $i++) {
        $mot_de_passe .= $caracteres[random_int(0, strlen($caracteres) - 1)];
    }
    
    return $mot_de_passe;
}

/**
 * Hache un mot de passe
 */
function hacherMotDePasse($mot_de_passe) {
    return password_hash($mot_de_passe, PASSWORD_DEFAULT);
}

/**
 * Vérifie un mot de passe
 */
function verifierMotDePasse($mot_de_passe, $hash) {
    return password_verify($mot_de_passe, $hash);
}

/**
 * Upload d'un fichier
 */
function uploadFichier($fichier, $dossier_destination, $types_autorises = ['jpg', 'jpeg', 'png', 'gif']) {
    if (!isset($fichier['error']) || $fichier['error'] !== UPLOAD_ERR_OK) {
        return ['succes' => false, 'message' => 'Erreur lors de l\'upload du fichier'];
    }
    
    $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $types_autorises)) {
        return ['succes' => false, 'message' => 'Type de fichier non autorisé'];
    }
    
    $nom_fichier = uniqid() . '.' . $extension;
    $chemin_complet = $dossier_destination . '/' . $nom_fichier;
    
    if (!is_dir($dossier_destination)) {
        mkdir($dossier_destination, 0755, true);
    }
    
    if (move_uploaded_file($fichier['tmp_name'], $chemin_complet)) {
        return ['succes' => true, 'fichier' => $nom_fichier, 'chemin' => $chemin_complet];
    } else {
        return ['succes' => false, 'message' => 'Impossible de déplacer le fichier'];
    }
}

/**
 * Nettoie les données d'entrée
 */
function nettoyerDonnees($donnees) {
    if (is_array($donnees)) {
        return array_map('nettoyerDonnees', $donnees);
    } else {
        return trim(htmlspecialchars($donnees, ENT_QUOTES, 'UTF-8'));
    }
}

/**
 * Formate un nombre pour l'affichage
 */
function formaterNombre($nombre, $decimales = 0) {
    return number_format($nombre, $decimales, ',', ' ');
}

/**
 * Calcule l'âge à partir d'une date de naissance
 */
function calculerAge($date_naissance) {
    try {
        $naissance = new DateTime($date_naissance);
        $maintenant = new DateTime();
        return $maintenant->diff($naissance)->y;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Vérifie les permissions utilisateur
 */
function aPermission($permission_requise) {
    if (!estConnecte()) {
        return false;
    }
    
    $permissions = $_SESSION['permissions'] ?? [];
    return in_array($permission_requise, $permissions);
}

/**
 * Log des actions
 */
function logAction($action, $details = '') {
    global $pdo;
    
    if (!$pdo || !estConnecte()) return;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO logs_actions (user_id, action, details, date_action, ip_address) 
            VALUES (?, ?, ?, NOW(), ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? ''
        ]);
    } catch (PDOException $e) {
        // Log silencieux en cas d'erreur
        error_log("Erreur log action : " . $e->getMessage());
    }
}

/**
 * Envoi d'email simple
 */
function envoyerEmail($destinataire, $sujet, $message, $expediteur = 'noreply@cselitesdivo.ci') {
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: ' . $expediteur,
        'Reply-To: ' . $expediteur,
        'X-Mailer: PHP/' . phpversion()
    ];
    
    return mail($destinataire, $sujet, $message, implode("\r\n", $headers));
}

/* =========================================================
   Alias pour compatibilité avec ancien code
   ========================================================= */

/**
 * Alias de redirect() vers rediriger()
 */
function redirect($url) {
    return rediriger($url);
}

/**
 * Alias de ajouterMessage() vers afficherMessage()
 */
function ajouterMessage($message, $type = 'info') {
    return afficherMessage($type, $message);
}

/**
 * Alias de afficherMessages() pour afficher directement les messages flash
 */
function afficherMessages() {
    foreach (getMessages() as $msg) {
        $couleur = match ($msg['type']) {
            'success' => 'bg-green-100 text-green-800 border-green-300',
            'error'   => 'bg-red-100 text-red-800 border-red-300',
            'warning' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
            default   => 'bg-blue-100 text-blue-800 border-blue-300',
        };

        echo '<div class="border px-4 py-2 rounded mb-2 ' . $couleur . '">' 
            . htmlspecialchars($msg['message']) . 
            '</div>';
    }
}


/**
 * Alias de addMessage() vers afficherMessage()
 */
function addMessage($type, $message) {
    return afficherMessage($type, $message);
}

/**
 * Alias de logActivity() vers logAction()
 */
function logActivity($action, $details = '') {
    return logAction($action, $details);
}


?>
