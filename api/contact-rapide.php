<?php
// =====================================
// api/contact-rapide.php
// API pour le formulaire de contact rapide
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
if (!checkRateLimit($ip . '_contact', 5, 600)) { // 5 messages par 10 minutes
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Trop de messages envoyés. Veuillez patienter 10 minutes.']);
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
$erreurs = [];
$nom = sanitizeInput($input['nom'] ?? '', 'string');
$email = sanitizeInput($input['email'] ?? '', 'email');
$telephone = sanitizeInput($input['telephone'] ?? '', 'string');
$sujet = sanitizeInput($input['sujet'] ?? '', 'string');
$message = sanitizeInput($input['message'] ?? '', 'string');

// Validation des champs obligatoires
if (empty($nom)) {
    $erreurs[] = 'Le nom est requis';
}

if (empty($email) || !isValidEmail($email)) {
    $erreurs[] = 'Email valide requis';
}

if (empty($sujet)) {
    $erreurs[] = 'Le sujet est requis';
}

if (empty($message)) {
    $erreurs[] = 'Le message est requis';
}

// Validation de la longueur
if (strlen($nom) < 2 || strlen($nom) > 100) {
    $erreurs[] = 'Le nom doit contenir entre 2 et 100 caractères';
}

if (strlen($message) < 10 || strlen($message) > 2000) {
    $erreurs[] = 'Le message doit contenir entre 10 et 2000 caractères';
}

// Validation du téléphone si fourni
if (!empty($telephone) && !isValidPhone($telephone)) {
    $erreurs[] = 'Numéro de téléphone invalide';
}

// Détection d'attaques
$fieldsToCheck = [$nom, $email, $sujet, $message];
foreach ($fieldsToCheck as $field) {
    if (detectXSS($field) || detectSQLInjection($field)) {
        logSecurityEvent('CONTACT_ATTACK_ATTEMPT', "Données suspectes détectées: IP $ip", 'warning');
        echo json_encode(['success' => false, 'message' => 'Contenu non autorisé détecté']);
        exit;
    }
}

// Détection de spam basique
$spamKeywords = ['cialis', 'viagra', 'casino', 'poker', 'loan', 'credit', 'bitcoin', 'crypto'];
$messageToCheck = strtolower($message . ' ' . $sujet);
foreach ($spamKeywords as $keyword) {
    if (strpos($messageToCheck, $keyword) !== false) {
        logSecurityEvent('CONTACT_SPAM_ATTEMPT', "Spam détecté: $keyword, IP: $ip", 'warning');
        echo json_encode(['success' => false, 'message' => 'Message identifié comme spam']);
        exit;
    }
}

if (!empty($erreurs)) {
    echo json_encode(['success' => false, 'message' => implode(', ', $erreurs)]);
    exit;
}

try {
    $pdo = getDatabase();
    
    // Enregistrer le message en base
    $stmt = $pdo->prepare("
        INSERT INTO messages_contact (nom, email, telephone, sujet, message, date_envoi, ip_address, statut) 
        VALUES (?, ?, ?, ?, ?, NOW(), ?, 'nouveau')
    ");
    
    $result = $stmt->execute([
        $nom,
        $email,
        $telephone,
        $sujet,
        $message,
        $ip
    ]);
    
    if (!$result) {
        throw new Exception('Erreur lors de l\'enregistrement');
    }
    
    $messageId = $pdo->lastInsertId();
    
    // Préparer les emails
    $emailAdmin = 'admin@cselitesdivo.ci';
    $emailSupport = 'contact@cselitesdivo.ci';
    
    // Email pour l'administration
    $sujetAdmin = "Nouveau message de contact - CSED (#$messageId)";
    $contenuAdmin = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background: #DC2626; color: white; padding: 20px; text-align: center;'>
                <h1 style='margin: 0; font-size: 24px;'>Nouveau Message de Contact</h1>
                <p style='margin: 5px 0 0; opacity: 0.9;'>Message #$messageId</p>
            </div>
            
            <div style='padding: 30px; background: #f9fafb;'>
                <h2 style='color: #1F2937; margin-bottom: 20px;'>Détails du message</h2>
                
                <table style='width: 100%; border-collapse: collapse; margin-bottom: 20px;'>
                    <tr style='background: white;'>
                        <td style='padding: 12px; border: 1px solid #e5e7eb; font-weight: bold; width: 30%;'>Nom :</td>
                        <td style='padding: 12px; border: 1px solid #e5e7eb;'>$nom</td>
                    </tr>
                    <tr style='background: #f8f9fa;'>
                        <td style='padding: 12px; border: 1px solid #e5e7eb; font-weight: bold;'>Email :</td>
                        <td style='padding: 12px; border: 1px solid #e5e7eb;'>$email</td>
                    </tr>
                    <tr style='background: white;'>
                        <td style='padding: 12px; border: 1px solid #e5e7eb; font-weight: bold;'>Téléphone :</td>
                        <td style='padding: 12px; border: 1px solid #e5e7eb;'>" . ($telephone ?: 'Non fourni') . "</td>
                    </tr>
                    <tr style='background: #f8f9fa;'>
                        <td style='padding: 12px; border: 1px solid #e5e7eb; font-weight: bold;'>Sujet :</td>
                        <td style='padding: 12px; border: 1px solid #e5e7eb;'>$sujet</td>
                    </tr>
                    <tr style='background: white;'>
                        <td style='padding: 12px; border: 1px solid #e5e7eb; font-weight: bold;'>Date :</td>
                        <td style='padding: 12px; border: 1px solid #e5e7eb;'>" . date('d/m/Y à H:i') . "</td>
                    </tr>
                    <tr style='background: #f8f9fa;'>
                        <td style='padding: 12px; border: 1px solid #e5e7eb; font-weight: bold;'>IP :</td>
                        <td style='padding: 12px; border: 1px solid #e5e7eb;'>$ip</td>
                    </tr>
                </table>
                
                <div style='background: white; padding: 20px; border-radius: 8px; border: 1px solid #e5e7eb;'>
                    <h3 style='color: #1F2937; margin-top: 0;'>Message :</h3>
                    <p style='color: #374151; line-height: 1.6; white-space: pre-wrap;'>$message</p>
                </div>
                
                <div style='margin-top: 20px; padding: 15px; background: #FEF3C7; border-radius: 8px; border-left: 4px solid #F59E0B;'>
                    <p style='margin: 0; color: #92400E; font-weight: bold;'>Action requise :</p>
                    <p style='margin: 5px 0 0; color: #92400E;'>Répondre dans les 24 heures via l'espace administration.</p>
                </div>
            </div>
        </div>
    ";
    
    // Email de confirmation pour l'expéditeur
    $sujetConfirmation = "Confirmation de réception - Cours Secondaire Elites Divo";
    $contenuConfirmation = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background: linear-gradient(135deg, #3B82F6, #1E40AF); color: white; padding: 30px; text-align: center;'>
                <h1 style='margin: 0; font-size: 28px;'>Message bien reçu !</h1>
                <p style='margin: 10px 0 0; font-size: 16px; opacity: 0.9;'>Cours Secondaire Elites Divo</p>
            </div>
            
            <div style='padding: 30px; background: #f8f9fa;'>
                <h2 style='color: #1E40AF; margin-bottom: 20px;'>Merci pour votre message</h2>
                <p style='color: #374151; line-height: 1.6; margin-bottom: 20px;'>
                    Bonjour $nom,
                </p>
                <p style='color: #374151; line-height: 1.6; margin-bottom: 20px;'>
                    Nous avons bien reçu votre message concernant : <strong>$sujet</strong>
                </p>
                <p style='color: #374151; line-height: 1.6; margin-bottom: 20px;'>
                    Notre équipe vous répondra dans les plus brefs délais, généralement sous 24 heures.
                </p>
                
                <div style='background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3B82F6;'>
                    <p style='margin: 0; color: #1E40AF; font-weight: bold;'>Récapitulatif de votre demande :</p>
                    <p style='margin: 5px 0; color: #374151;'><strong>Sujet :</strong> $sujet</p>
                    <p style='margin: 5px 0; color: #374151;'><strong>Date :</strong> " . date('d/m/Y à H:i') . "</p>
                    <p style='margin: 5px 0; color: #374151;'><strong>Référence :</strong> #$messageId</p>
                </div>
                
                <div style='background: #EBF8FF; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <h3 style='color: #1E40AF; margin-top: 0;'>En attendant notre réponse :</h3>
                    <ul style='color: #374151; line-height: 1.8; margin: 10px 0;'>
                        <li>Consultez notre site web pour plus d'informations</li>
                        <li>Appelez-nous au +225 05 55 35 28 67 pour les urgences</li>
                        <li>Visitez notre établissement du lundi au vendredi de 7h à 17h</li>
                    </ul>
                </div>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <p style='color: #6B7280; font-size: 14px; margin: 0;'>
                        Cet email a été envoyé automatiquement, merci de ne pas y répondre directement.
                    </p>
                </div>
            </div>
            
            <div style='background: #1F2937; color: white; padding: 20px; text-align: center;'>
                <p style='margin: 0; font-size: 14px;'>
                    <strong>Cours Secondaire Elites Divo</strong><br>
                    Quartier Commerce, Divo<br>
                    📞 +225 05 55 35 28 67 | ✉️ contact@cselitesdivo.ci
                </p>
            </div>
        </div>
    ";
    
    // Envoyer les emails
    $emailsSent = true;
    if (function_exists('envoyerEmail')) {
        // Email à l'administration
        if (!envoyerEmail($emailAdmin, $sujetAdmin, $contenuAdmin, $email)) {
            $emailsSent = false;
            error_log("Erreur envoi email admin pour message #$messageId");
        }
        
        // Email de confirmation
        if (!envoyerEmail($email, $sujetConfirmation, $contenuConfirmation)) {
            $emailsSent = false;
            error_log("Erreur envoi email confirmation pour message #$messageId");
        }
    }
    
    // Log de l'action
    logSecurityEvent('CONTACT_MESSAGE_SENT', "Message #$messageId de $email, Emails envoyés: " . ($emailsSent ? 'Oui' : 'Non'), 'info');
    
    // Réponse de succès
    echo json_encode([
        'success' => true, 
        'message' => 'Votre message a été envoyé avec succès ! Nous vous répondrons dans les plus brefs délais.',
        'reference' => $messageId
    ]);
    
} catch (PDOException $e) {
    error_log("Erreur base de données contact : " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur lors de l\'enregistrement. Veuillez réessayer ou nous contacter directement.'
    ]);
} catch (Exception $e) {
    error_log("Erreur contact rapide : " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Une erreur est survenue. Veuillez réessayer plus tard.'
    ]);
}