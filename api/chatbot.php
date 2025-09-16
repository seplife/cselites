<?php
// =====================================
// api/chatbot.php
// API pour le chatbot intelligent
// =====================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['message'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Message manquant']);
    exit;
}

$message = strtolower(trim($input['message']));

// Fonction pour générer une réponse intelligente
function generateResponse($message) {
    // Réponses basées sur l'intention détectée
    $responses = [
        'inscription' => [
            'keywords' => ['inscription', 'inscrire', 'admission', 'candidature'],
            'response' => "🎓 Pour les inscriptions 2025-2026 :\n• Dossier à retirer à l'administration\n• Frais d'inscription : 50 000 FCFA\n• Pièces : certificat de naissance, photos, bulletins\n• Contact : +225 05 55 35 28 67"
        ],
        'frais' => [
            'keywords' => ['frais', 'prix', 'coût', 'paiement', 'tarif'],
            'response' => "💰 Frais de scolarité annuels :\n• 6ème : 850 000 FCFA\n• 5ème : 900 000 FCFA\n• 4ème : 950 000 FCFA\n• 3ème : 1 000 000 FCFA\n\nPaiement possible en plusieurs tranches."
        ],
        'transport' => [
            'keywords' => ['transport', 'bus', 'navette', 'déplacement'],
            'response' => "🚌 Service de transport scolaire :\n• Tarif : 150 000 FCFA/an\n• Desserte : Divo et environs\n• Horaires : 6h45 et 17h00\n• Véhicules sécurisés et contrôlés"
        ],
        'notes' => [
            'keywords' => ['note', 'bulletin', 'résultat', 'moyenne', 'évaluation'],
            'response' => "📊 Consultation des notes :\n• Accès via l'espace parents en ligne\n• Bulletins trimestriels\n• Notes en temps réel\n• Connexion avec vos identifiants fournis"
        ],
        'horaires' => [
            'keywords' => ['horaire', 'heure', 'emploi du temps', 'cours'],
            'response' => "🕐 Horaires des cours :\n• Lundi-Vendredi : 7h30 - 16h30\n• Pause déjeuner : 12h - 14h\n• Samedi : activités extra-scolaires\n• Emploi du temps disponible en ligne"
        ],
        'contact' => [
            'keywords' => ['contact', 'adresse', 'téléphone', 'localisation', 'où'],
            'response' => "📍 Nos coordonnées :\n• Adresse : Quartier Commerce, Divo\n• Téléphone : +225 05 55 35 28 67\n• Email : contact@cselitesdivo.ci\n• Ouvert : Lundi-Vendredi 7h-17h"
        ],
        'activites' => [
            'keywords' => ['activité', 'sport', 'club', 'extra-scolaire', 'loisir'],
            'response' => "🏆 Nos activités :\n• Sports : Football, Basketball, Athlétisme\n• Arts : Théâtre, Musique, Arts plastiques\n• Académique : Club informatique, Lecture\n• Inscription gratuite pour tous les élèves"
        ]
    ];
    
    // Détection de l'intention
    foreach ($responses as $intent => $data) {
        foreach ($data['keywords'] as $keyword) {
            if (strpos($message, $keyword) !== false) {
                return $data['response'];
            }
        }
    }
    
    // Salutations
    if (preg_match('/\b(bonjour|salut|bonsoir|hey|hello)\b/', $message)) {
        return "👋 Bonjour ! Bienvenue au Cours Secondaire Elites Divo.\n\nJe peux vous renseigner sur :\n• Les inscriptions\n• Les frais de scolarité\n• Les horaires\n• Les activités\n• Les contacts\n\nQue souhaitez-vous savoir ?";
    }
    
    // Remerciements
    if (preg_match('/\b(merci|remercie|thanks)\b/', $message)) {
        return "😊 Je vous en prie ! N'hésitez pas si vous avez d'autres questions.\n\nPour un accompagnement personnalisé, contactez-nous au +225 05 55 35 28 67.";
    }
    
    // Réponse par défaut
    $defaultResponses = [
        "🤔 Je n'ai pas bien compris votre question. Pouvez-vous la reformuler ?\n\nJe peux vous aider avec : inscriptions, frais, horaires, transport, notes, activités, contact.",
        "💡 Pour une réponse détaillée, je vous invite à nous contacter directement au +225 05 55 35 28 67.\n\nOu tapez 'menu' pour voir les sujets que je peux traiter.",
        "📞 Notre équipe est là pour vous ! Contactez-nous au +225 05 55 35 28 67 ou visitez notre établissement.\n\nVous pouvez aussi taper 'aide' pour plus d'options."
    ];
    
    return $defaultResponses[array_rand($defaultResponses)];
}

try {
    $response = generateResponse($message);
    
    // Log de la conversation (optionnel)
    if (isset($pdo)) {
        $stmt = $pdo->prepare("
            INSERT INTO chatbot_logs (message_user, response_bot, ip_address, date_conversation) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([
            $input['message'],
            $response,
            $_SERVER['REMOTE_ADDR'] ?? ''
        ]);
    }
    
    echo json_encode([
        'success' => true,
        'response' => $response,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("Erreur chatbot : " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'response' => "Désolé, je rencontre un problème technique. Veuillez réessayer ou nous contacter directement."
    ]);
}

?>

<?php
// =====================================
// api/statistiques.php
// API pour récupérer les statistiques du site
// =====================================

header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../includes/functions.php';

try {
    $pdo = getDatabase();
    $stats = [];
    
    // Année scolaire active
    $stmt = $pdo->prepare("SELECT id FROM annees_scolaires WHERE active = 1 LIMIT 1");
    $stmt->execute();
    $annee_active_id = $stmt->fetchColumn();
    
    if (!$annee_active_id) {
        throw new Exception("Aucune année scolaire active");
    }
    
    // Statistiques des élèves
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_eleves,
            COUNT(CASE WHEN sexe = 'M' THEN 1 END) as garcons,
            COUNT(CASE WHEN sexe = 'F' THEN 1 END) as filles
        FROM eleves 
        WHERE statut = 'inscrit' AND annee_scolaire_id = ?
    ");
    $stmt->execute([$annee_active_id]);
    $stats_eleves = $stmt->fetch();
    
    // Répartition par classe
    $stmt = $pdo->prepare("
        SELECT c.nom, COUNT(e.id) as effectif, c.effectif_max
        FROM classes c
        LEFT JOIN eleves e ON c.id = e.classe_id AND e.statut = 'inscrit' AND e.annee_scolaire_id = ?
        GROUP BY c.id, c.nom, c.effectif_max
        ORDER BY c.niveau
    ");
    $stmt->execute([$annee_active_id]);
    $repartition_classes = $stmt->fetchAll();
    
    // Statistiques des enseignants
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enseignants WHERE statut = 'actif'");
    $stmt->execute();
    $nb_enseignants = $stmt->fetchColumn();
    
    // Moyennes générales par classe
    $stmt = $pdo->prepare("
        SELECT 
            c.nom as classe,
            AVG(CASE WHEN n.note IS NOT NULL AND n.absent = 0 THEN n.note END) as moyenne_classe
        FROM classes c
        LEFT JOIN eleves e ON c.id = e.classe_id
        LEFT JOIN notes n ON e.id = n.eleve_id
        LEFT JOIN evaluations ev ON n.evaluation_id = ev.id
        LEFT JOIN periodes p ON ev.periode_id = p.id
        WHERE p.active = 1 AND e.statut = 'inscrit'
        GROUP BY c.id, c.nom
        ORDER BY c.niveau
    ");
    $stmt->execute();
    $moyennes_classes = $stmt->fetchAll();
    
    // Taux de réussite global
    $stmt = $pdo->prepare("
        SELECT 
            (COUNT(CASE WHEN moyenne >= 10 THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0)) as taux_reussite
        FROM vue_moyennes_eleves 
        WHERE periode = (SELECT nom FROM periodes WHERE active = 1 LIMIT 1)
    ");
    $stmt->execute();
    $taux_reussite = $stmt->fetchColumn() ?? 0;
    
    // Absences du jour
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM absences 
        WHERE date_absence = CURDATE() AND justifiee = 0
    ");
    $stmt->execute();
    $absences_jour = $stmt->fetchColumn();
    
    // Devoirs à rendre cette semaine
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM devoirs 
        WHERE date_limite BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        AND statut = 'actif'
    ");
    $stmt->execute();
    $devoirs_semaine = $stmt->fetchColumn();
    
    // Compilation des statistiques
    $response = [
        'success' => true,
        'data' => [
            'eleves' => [
                'total' => (int) $stats_eleves['total_eleves'],
                'garcons' => (int) $stats_eleves['garcons'],
                'filles' => (int) $stats_eleves['filles'],
                'repartition_classes' => $repartition_classes
            ],
            'enseignants' => (int) $nb_enseignants,
            'classes' => count($repartition_classes),
            'performances' => [
                'taux_reussite' => round($taux_reussite, 1),
                'moyennes_classes' => $moyennes_classes
            ],
            'activite' => [
                'absences_jour' => (int) $absences_jour,
                'devoirs_semaine' => (int) $devoirs_semaine
            ]
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Erreur statistiques : " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Erreur lors de la récupération des statistiques',
        'data' => [
            'eleves' => ['total' => 450, 'garcons' => 230, 'filles' => 220],
            'enseignants' => 28,
            'classes' => 12,
            'performances' => ['taux_reussite' => 95],
            'activite' => ['absences_jour' => 5, 'devoirs_semaine' => 15]
        ]
    ]);
}

?>

<?php
// =====================================
// config/constants.php
// Constantes de l'application
// =====================================

// Version de l'application
define('APP_VERSION', '1.0.0');
define('APP_NAME', 'CSED WebApp');

// Configuration des fichiers
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_DOCUMENT_TYPES', ['pdf', 'doc', 'docx', 'xls', 'xlsx']);

// Configuration des sessions
define('SESSION_TIMEOUT', 3600); // 1 heure
define('REMEMBER_ME_DURATION', 30 * 24 * 3600); // 30 jours

// Configuration des emails
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'noreply@cselitesdivo.ci');
define('SMTP_PASS', 'votre_mot_de_passe_smtp');

// URLs importantes
define('BASE_URL', 'https://www.cselitesdivo.ci');
define('ADMIN_EMAIL', 'admin@cselitesdivo.ci');
define('SUPPORT_EMAIL', 'support@cselitesdivo.ci');

// Configuration des notifications
define('NOTIFICATION_TYPES', [
    'info' => 'Information',
    'success' => 'Succès',
    'warning' => 'Attention',
    'error' => 'Erreur'
]);

// Règles de validation
define('PASSWORD_MIN_LENGTH', 8);
define('USERNAME_MIN_LENGTH', 3);

// Configuration mobile money (pour les paiements)
define('MOBILE_MONEY_PROVIDERS', [
    'orange' => 'Orange Money',
    'mtn' => 'MTN Mobile Money',
    'moov' => 'Moov Money'
]);

// Messages système
define('SYSTEM_MESSAGES', [
    'login_success' => 'Connexion réussie. Bienvenue !',
    'login_error' => 'Identifiants incorrects. Veuillez réessayer.',
    'logout_success' => 'Déconnexion réussie. À bientôt !',
    'access_denied' => 'Accès refusé. Vous n\'avez pas les permissions nécessaires.',
    'data_saved' => 'Données sauvegardées avec succès.',
    'data_error' => 'Erreur lors de la sauvegarde. Veuillez réessayer.',
    'file_uploaded' => 'Fichier téléchargé avec succès.',
    'file_error' => 'Erreur lors du téléchargement du fichier.'
]);

// Configuration des classes et niveaux
define('CLASSES_CONFIG', [
    '6eme' => ['niveau' => 1, 'cycle' => 'college'],
    '5eme' => ['niveau' => 2, 'cycle' => 'college'],
    '4eme' => ['niveau' => 3, 'cycle' => 'college'],
    '3eme' => ['niveau' => 4, 'cycle' => 'college']
]);

?>

<?php
// =====================================
// includes/security.php
// Fonctions de sécurité
// =====================================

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
    session_start();
    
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
    
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = "Le mot de passe doit contenir au moins " . PASSWORD_MIN_LENGTH . " caractères";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une majuscule";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une minuscule";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins un chiffre";
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins un caractère spécial";
    }
    
    return empty($errors) ? true : $errors;
}

/**
 * Chiffrement des données sensibles
 */
function encryptData($data, $key = null) {
    if ($key === null) {
        $key = hash('sha256', DB_PASS . 'encryption_salt');
    }
    
    $iv = random_bytes(16);
    $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
    return base64_encode($iv . $encrypted);
}

/**
 * Déchiffrement des données
 */
function decryptData($encryptedData, $key = null) {
    if ($key === null) {
        $key = hash('sha256', DB_PASS . 'encryption_salt');
    }
    
    $data = base64_decode($encryptedData);
    $iv = substr($data, 0, 16);
    $encrypted = substr($data, 16);
    
    return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
}

/**
 * Vérification des permissions utilisateur
 */
function hasPermission($permission, $userId = null) {
    if ($userId === null && !estConnecte()) {
        return false;
    }
    
    $userId = $userId ?? $_SESSION['user_id'];
    $userType = $_SESSION['type_utilisateur'] ?? null;
    
    $permissions = [
        'admin' => ['*'], // Toutes les permissions
        'enseignant' => [
            'view_notes', 'edit_notes', 'view_eleves', 'view_classes',
            'create_devoirs', 'edit_devoirs', 'view_absences', 'edit_absences'
        ],
        'parent' => [
            'view_enfant_notes', 'view_enfant_absences', 'view_enfant_devoirs',
            'send_messages', 'view_bulletins'
        ],
        'eleve' => [
            'view_my_notes', 'view_my_absences', 'view_my_devoirs',
            'submit_devoirs', 'view_emploi_temps'
        ]
    ];
    
    if (!isset($permissions[$userType])) {
        return false;
    }
    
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
            WHERE derniere_activite < DATE_SUB(NOW(), INTERVAL ? SECOND)
        ");
        $stmt->execute([SESSION_TIMEOUT]);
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

?>

<?php
// =====================================
// includes/email.php
// Gestionnaire d'emails
// =====================================

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Envoi d'email avec PHPMailer
 */
function sendEmail($to, $subject, $body, $fromEmail = null, $fromName = 'CSED') {
    $mail = new PHPMailer(true);
    
    try {
        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        $mail->CharSet = 'UTF-8';
        
        // Expéditeur
        $mail->setFrom($fromEmail ?? SMTP_USER, $fromName);
        
        // Destinataire
        if (is_array($to)) {
            foreach ($to as $email => $name) {
                $mail->addAddress(is_numeric($email) ? $name : $email, is_numeric($email) ? '' : $name);
            }
        } else {
            $mail->addAddress($to);
        }
        
        // Contenu
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("Erreur envoi email : " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Templates d'emails prédéfinis
 */
function getEmailTemplate($type, $variables = []) {
    $templates = [
        'welcome_student' => [
            'subject' => 'Bienvenue au CSED - Vos identifiants de connexion',
            'body' => '
                <h2>Bienvenue au Cours Secondaire Elites Divo !</h2>
                <p>Cher(e) {prenom} {nom},</p>
                <p>Nous sommes ravis de vous accueillir dans notre établissement pour l\'année scolaire {annee}.</p>
                <h3>Vos identifiants de connexion :</h3>
                <ul>
                    <li><strong>Nom d\'utilisateur :</strong> {username}</li>
                    <li><strong>Mot de passe temporaire :</strong> {password}</li>
                </ul>
                <p><strong>Important :</strong> Veuillez changer votre mot de passe lors de votre première connexion.</p>
                <p>Accédez à votre espace élève sur : <a href="{base_url}">{base_url}</a></p>
                <p>Excellente année scolaire !</p>
                <p>L\'équipe pédagogique du CSED</p>
            '
        ],
        'welcome_parent' => [
            'subject' => 'Espace Parents CSED - Accès à votre compte',
            'body' => '
                <h2>Espace Parents - CSED</h2>
                <p>Cher(e) {civilite} {nom},</p>
                <p>Votre compte parent a été créé avec succès. Vous pouvez maintenant suivre la scolarité de votre enfant {enfant_prenom} en temps réel.</p>
                <h3>Vos identifiants :</h3>
                <ul>
                    <li><strong>Email :</strong> {email}</li>
                    <li><strong>Mot de passe :</strong> {password}</li>
                </ul>
                <h3>Avec votre espace parents, vous pouvez :</h3>
                <ul>
                    <li>Consulter les notes et bulletins</li>
                    <li>Suivre les absences et retards</li>
                    <li>Communiquer avec les enseignants</li>
                    <li>Consulter l\'emploi du temps</li>
                    <li>Suivre les devoirs et évaluations</li>
                </ul>
                <p>Connexion : <a href="{base_url}/espace-parents.php">{base_url}/espace-parents.php</a></p>
                <p>Cordialement,<br>L\'administration du CSED</p>
            '
        ],
        'password_reset' => [
            'subject' => 'Réinitialisation de votre mot de passe - CSED',
            'body' => '
                <h2>Réinitialisation de mot de passe</h2>
                <p>Bonjour {prenom},</p>
                <p>Vous avez demandé la réinitialisation de votre mot de passe.</p>
                <p>Cliquez sur le lien suivant pour créer un nouveau mot de passe :</p>
                <p><a href="{reset_link}" style="background-color: #3B82F6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Réinitialiser mon mot de passe</a></p>
                <p><strong>Ce lien expire dans 24 heures.</strong></p>
                <p>Si vous n\'avez pas demandé cette réinitialisation, ignorez cet email.</p>
                <p>L\'équipe technique du CSED</p>
            '
        ],
        'bulletin_disponible' => [
            'subject' => 'Bulletin scolaire disponible - {periode}',
            'body' => '
                <h2>Nouveau bulletin disponible</h2>
                <p>Cher(e) parent,</p>
                <p>Le bulletin scolaire de <strong>{eleve_prenom} {eleve_nom}</strong> pour la période <strong>{periode}</strong> est maintenant disponible.</p>
                <h3>Résumé des performances :</h3>
                <ul>
                    <li><strong>Moyenne générale :</strong> {moyenne_generale}/20</li>
                    <li><strong>Rang :</strong> {rang} sur {effectif}</li>
                    <li><strong>Appréciation :</strong> {appreciation}</li>
                </ul>
                <p>Consultez le bulletin complet dans votre espace parents.</p>
                <p><a href="{base_url}/espace-parents.php">Accéder à l\'espace parents</a></p>
                <p>L\'équipe pédagogique</p>
            '
        ]
    ];
    
    if (!isset($templates[$type])) {
        return false;
    }
    
    $template = $templates[$type];
    
    // Remplacer les variables
    foreach ($variables as $key => $value) {
        $template['subject'] = str_replace('{' . $key . '}', $value, $template['subject']);
        $template['body'] = str_replace('{' . $key . '}', $value, $template['body']);
    }
    
    return $template;
}

/**
 * Envoi d'email avec template
 */
function sendTemplateEmail($to, $templateType, $variables = [], $fromEmail = null) {
    $template = getEmailTemplate($templateType, $variables);
    
    if (!$template) {
        return false;
    }
    
    return sendEmail($to, $template['subject'], $template['body'], $fromEmail);
}

?>

<?php
// =====================================
// includes/notifications.php
// Système de notifications
// =====================================

/**
 * Créer une notification
 */
function createNotification($userId, $title, $message, $type = 'info', $actionUrl = null) {
    global $pdo;
    
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, titre, message, type, action_url, date_creation) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        return $stmt->execute([$userId, $title, $message, $type, $actionUrl]);
        
    } catch (PDOException $e) {
        error_log("Erreur création notification : " . $e->getMessage());
        return false;
    }
}

/**
 * Notifications en masse par type d'utilisateur
 */
function createBulkNotification($userType, $title, $message, $type = 'info', $classeId = null) {
    global $pdo;
    
    if (!$pdo) return false;
    
    try {
        $sql = "
            INSERT INTO notifications (user_id, titre, message, type, date_creation)
            SELECT u.id, ?, ?, ?, NOW()
            FROM utilisateurs u
        ";
        
        $params = [$title, $message, $type];
        
        if ($userType === 'eleve' && $classeId) {
            $sql .= " JOIN eleves e ON u.id = e.user_id WHERE u.type_utilisateur = 'eleve' AND e.classe_id = ?";
            $params[] = $classeId;
        } elseif ($userType === 'parent' && $classeId) {
            $sql .= " 
                JOIN parents p ON u.id = p.user_id 
                JOIN eleves_parents ep ON p.id = ep.parent_id 
                JOIN eleves e ON ep.eleve_id = e.id 
                WHERE u.type_utilisateur = 'parent' AND e.classe_id = ?
            ";
            $params[] = $classeId;
        } else {
            $sql .= " WHERE u.type_utilisateur = ?";
            $params[] = $userType;
        }
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
        
    } catch (PDOException $e) {
        error_log("Erreur notification en masse : " . $e->getMessage());
        return false;
    }
}

/**
 * Marquer une notification comme lue
 */
function markNotificationAsRead($notificationId, $userId) {
    global $pdo;
    
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET lu = 1, date_lecture = NOW() 
            WHERE id = ? AND user_id = ?
        ");
        
        return $stmt->execute([$notificationId, $userId]);
        
    } catch (PDOException $e) {
        error_log("Erreur marquage notification : " . $e->getMessage());
        return false;
    }
}

/**
 * Obtenir les notifications d'un utilisateur
 */
function getUserNotifications($userId, $limit = 10, $onlyUnread = false) {
    global $pdo;
    
    if (!$pdo) return [];
    
    try {
        $sql = "
            SELECT id, titre, message, type, action_url, lu, date_creation
            FROM notifications 
            WHERE user_id = ?
        ";
        
        if ($onlyUnread) {
            $sql .= " AND lu = 0";
        }
        
        $sql .= " ORDER BY date_creation DESC LIMIT ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId, $limit]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Erreur récupération notifications : " . $e->getMessage());
        return [];
    }
}

/**
 * Supprimer les anciennes notifications
 */
function cleanOldNotifications($daysOld = 30) {
    global $pdo;
    
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare("
            DELETE FROM notifications 
            WHERE date_creation < DATE_SUB(NOW(), INTERVAL ? DAY)
            AND lu = 1
        ");
        
        return $stmt->execute([$daysOld]);
        
    } catch (PDOException $e) {
        error_log("Erreur nettoyage notifications : " . $e->getMessage());
        return false;
    }
}

?>

<?php
// =====================================
// api/upload.php
// API pour l'upload de fichiers
// =====================================

header('Content-Type: application/json');
session_start();

require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/security.php';

// Vérifier l'authentification
if (!estConnecte()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

// Vérifier le token CSRF
if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Token CSRF invalide']);
    exit;
}

if (!isset($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Aucun fichier fourni']);
    exit;
}

$file = $_FILES['file'];
$uploadType = $_POST['type'] ?? 'general';
$allowedTypes = $_POST['allowed_types'] ?? 'image';

try {
    // Vérification de base
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Erreur lors de l\'upload : ' . $file['error']);
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new Exception('Fichier trop volumineux (max ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB)');
    }
    
    // Vérification du type de fichier
    $fileInfo = pathinfo($file['name']);
    $extension = strtolower($fileInfo['extension']);
    
    $allowedExtensions = [];
    if ($allowedTypes === 'image') {
        $allowedExtensions = ALLOWED_IMAGE_TYPES;
    } elseif ($allowedTypes === 'document') {
        $allowedExtensions = ALLOWED_DOCUMENT_TYPES;
    } else {
        $allowedExtensions = array_merge(ALLOWED_IMAGE_TYPES, ALLOWED_DOCUMENT_TYPES);
    }
    
    if (!in_array($extension, $allowedExtensions)) {
        throw new Exception('Type de fichier non autorisé');
    }
    
    // Génération du nom de fichier sécurisé
    $fileName = uniqid() . '_' . time() . '.' . $extension;
    
    // Détermination du dossier de destination
    $uploadDir = UPLOAD_PATH . $uploadType . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $filePath = $uploadDir . $fileName;
    
    // Déplacement du fichier
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        throw new Exception('Impossible de déplacer le fichier');
    }
    
    // Enregistrement en base de données
    $pdo = getDatabase();
    $stmt = $pdo->prepare("
        INSERT INTO fichiers_uploads (nom_original, nom_fichier, chemin_fichier, type_mime, taille, type_upload, uploade_par, date_upload) 
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $file['name'],
        $fileName,
        $filePath,
        $file['type'],
        $file['size'],
        $uploadType,
        $_SESSION['user_id']
    ]);
    
    $fileId = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'file_id' => $fileId,
        'file_name' => $fileName,
        'file_path' => $filePath,
        'file_url' => BASE_URL . '/' . $filePath,
        'message' => 'Fichier uploadé avec succès'
    ]);
    
} catch (Exception $e) {
    error_log("Erreur upload : " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>