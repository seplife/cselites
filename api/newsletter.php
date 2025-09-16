<?php
// =====================================
// api/newsletter.php
// API pour l'inscription à la newsletter
// =====================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/security.php';

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Vérifier le rate limiting
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!checkRateLimit($ip . '_newsletter', 3, 300)) { // 3 tentatives par 5 minutes
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Trop de tentatives. Veuillez réessayer dans 5 minutes.']);
    exit;
}

// Récupérer les données
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit;
}

// Validation des données
$email = sanitizeInput($input['email'] ?? '', 'email');
$nom = sanitizeInput($input['nom'] ?? '', 'string');

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email requis']);
    exit;
}

if (!isValidEmail($email)) {
    echo json_encode(['success' => false, 'message' => 'Email invalide']);
    exit;
}

// Détection d'attaques
if (detectXSS($email) || detectSQLInjection($email)) {
    logSecurityEvent('NEWSLETTER_ATTACK_ATTEMPT', "Email suspect: $email", 'warning');
    echo json_encode(['success' => false, 'message' => 'Données non valides']);
    exit;
}

try {
    $pdo = getDatabase();
    
    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id, statut FROM newsletter WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        if ($existing['statut'] === 'actif') {
            echo json_encode(['success' => false, 'message' => 'Cet email est déjà abonné à notre newsletter']);
            exit;
        } elseif ($existing['statut'] === 'desabonne') {
            // Réactiver l'abonnement
            $stmt = $pdo->prepare("
                UPDATE newsletter 
                SET statut = 'actif', date_inscription = NOW(), ip_address = ? 
                WHERE email = ?
            ");
            $stmt->execute([$ip, $email]);
            
            $message = "Votre abonnement à la newsletter a été réactivé avec succès !";
        }
    } else {
        // Générer un token de désabonnement
        $token = generateSecureToken(32);
        
        // Ajouter l'email à la newsletter
        $stmt = $pdo->prepare("
            INSERT INTO newsletter (email, nom, statut, date_inscription, ip_address, token_desabonnement) 
            VALUES (?, ?, 'actif', NOW(), ?, ?)
        ");
        $stmt->execute([$email, $nom, $ip, $token]);
        
        $message = "Merci ! Vous êtes maintenant abonné à notre newsletter.";
    }
    
    // Envoyer un email de confirmation
    if (function_exists('envoyerEmail')) {
        $sujet = "Bienvenue dans notre newsletter - CSED";
        $contenu = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <div style='background: linear-gradient(135deg, #3B82F6, #1E40AF); color: white; padding: 30px; text-align: center;'>
                    <h1 style='margin: 0; font-size: 28px;'>Bienvenue !</h1>
                    <p style='margin: 10px 0 0; font-size: 16px; opacity: 0.9;'>Cours Secondaire Elites Divo</p>
                </div>
                
                <div style='padding: 30px; background: #f8f9fa;'>
                    <h2 style='color: #1E40AF; margin-bottom: 20px;'>Merci de votre confiance !</h2>
                    <p style='color: #374151; line-height: 1.6; margin-bottom: 20px;'>
                        Cher(e) " . ($nom ?: 'abonné(e)') . ",
                    </p>
                    <p style='color: #374151; line-height: 1.6; margin-bottom: 20px;'>
                        Nous sommes ravis de vous compter parmi nos abonnés ! Vous recevrez désormais :
                    </p>
                    
                    <ul style='color: #374151; line-height: 1.8; margin: 20px 0;'>
                        <li>📰 Les dernières actualités de notre établissement</li>
                        <li>📅 Les événements et dates importantes</li>
                        <li>🎓 Les réussites de nos élèves</li>
                        <li>📚 Les informations pédagogiques</li>
                        <li>💡 Nos conseils et recommandations</li>
                    </ul>
                    
                    <p style='color: #374151; line-height: 1.6; margin: 20px 0;'>
                        Notre newsletter est envoyée une fois par semaine, généralement le vendredi.
                    </p>
                    
                    <div style='background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3B82F6;'>
                        <p style='margin: 0; color: #1E40AF; font-weight: bold;'>📍 Nos coordonnées :</p>
                        <p style='margin: 5px 0 0; color: #374151;'>
                            Quartier Commerce, Divo<br>
                            📞 +225 05 55 35 28 67<br>
                            ✉️ contact@cselitesdivo.ci
                        </p>
                    </div>
                </div>
                
                <div style='background: #1F2937; color: white; padding: 20px; text-align: center;'>
                    <p style='margin: 0; font-size: 14px; opacity: 0.8;'>
                        Vous recevez cet email car vous vous êtes abonné à notre newsletter.
                    </p>
                    <p style='margin: 10px 0 0; font-size: 12px; opacity: 0.6;'>
                        <a href='" . (BASE_URL ?? 'https://www.cselitesdivo.ci') . "/unsubscribe.php?token=" . ($token ?? '') . "' 
                           style='color: #93C5FD; text-decoration: none;'>
                            Se désabonner
                        </a>
                    </p>
                </div>
            </div>
        ";
        
        envoyerEmail($email, $sujet, $contenu);
    }
    
    // Log de l'action
    logSecurityEvent('NEWSLETTER_SUBSCRIPTION', "Email: $email, IP: $ip", 'info');
    
    echo json_encode([
        'success' => true, 
        'message' => $message ?? "Abonnement réussi !"
    ]);
    
} catch (PDOException $e) {
    error_log("Erreur newsletter : " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur lors de l\'inscription. Veuillez réessayer.'
    ]);
} catch (Exception $e) {
    error_log("Erreur newsletter : " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Une erreur est survenue. Veuillez réessayer.'
    ]);
}
?>