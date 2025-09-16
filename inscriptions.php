<?php
/**
 * Système d'inscription en ligne amélioré
 * Enregistrement en base de données + confirmation email + réinitialisation automatique
 */

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Variables globales
$errors = [];
$success_message = '';
$show_success_page = false;

// Fonctions de validation
function sanitize_input($data) {
    return htmlspecialchars(trim(stripslashes($data)));
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validate_phone($phone) {
    return preg_match('/^\+?\d{8,15}$/', $phone);
}

// Fonction pour générer un numéro d'inscription unique
function generateInscriptionNumber($pdo) {
    $year = date('Y');
    $prefix = "INS{$year}";
    
    try {
        $stmt = $pdo->prepare("SELECT numero_inscription FROM pre_inscriptions WHERE numero_inscription LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$prefix . '%']);
        $lastNumber = $stmt->fetchColumn();
        
        if ($lastNumber) {
            $lastSequence = intval(substr($lastNumber, -4));
            $newSequence = $lastSequence + 1;
        } else {
            $newSequence = 1;
        }
        
        return $prefix . str_pad($newSequence, 4, '0', STR_PAD_LEFT);
    } catch (Exception $e) {
        error_log("Erreur génération numéro inscription: " . $e->getMessage());
        return $prefix . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
}

// Fonction d'envoi d'email améliorée
function sendConfirmationEmail($to, $studentData, $numero_inscription) {
    // ... (inchangé, ton HTML email reste le même)
}

// Fonction pour nettoyer complètement la session
function resetFormSession() {
    unset($_SESSION['form_data']);
    unset($_SESSION['current_step']);
    // ⚠ On ne supprime pas inscription_success ici pour garder la page de succès
    session_regenerate_id(true);
}

// --------- ETAPE 1 : Elève ---------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_step'] ?? '') === '1') {
    $nom = sanitize_input($_POST['nom'] ?? '');
    $prenoms = sanitize_input($_POST['prenoms'] ?? '');
    $date_naissance = sanitize_input($_POST['date_naissance'] ?? '');
    $sexe = sanitize_input($_POST['sexe'] ?? '');
    $nationalite = sanitize_input($_POST['nationalite'] ?? '');
    $lieu_naissance = sanitize_input($_POST['lieu_naissance'] ?? '');
    $classe_demandee = sanitize_input($_POST['classe_demandee'] ?? '');
    $etablissement_precedent = sanitize_input($_POST['etablissement_precedent'] ?? '');
    $classe_precedente = sanitize_input($_POST['classe_precedente'] ?? '');
    $adresse = sanitize_input($_POST['adresse'] ?? '');
    $groupe_sanguin = sanitize_input($_POST['groupe_sanguin'] ?? '');
    $allergies = sanitize_input($_POST['allergies'] ?? '');
    $problemes_sante = sanitize_input($_POST['problemes_sante'] ?? '');

    if (empty($nom) || empty($prenoms) || empty($date_naissance) || empty($sexe) || empty($nationalite) || empty($lieu_naissance) || empty($classe_demandee) || empty($adresse)) {
        $errors['step1'] = "Veuillez remplir tous les champs obligatoires (*).";
    }

    if (!empty($date_naissance)) {
        try {
            $birthDate = new DateTime($date_naissance);
            $today = new DateTime();
            $age = $today->diff($birthDate)->y;
            if ($age < 10 || $age > 20) {
                $errors['age'] = "L'âge de l'élève doit être entre 10 et 20 ans.";
            }
        } catch (Exception $e) {
            $errors['date_naissance'] = "Format de date invalide.";
        }
    }

    if (empty($errors)) {
        $_SESSION['form_data'] = [
            'nom' => $nom,
            'prenoms' => $prenoms,
            'date_naissance' => $date_naissance,
            'sexe' => $sexe,
            'nationalite' => $nationalite,
            'lieu_naissance' => $lieu_naissance,
            'classe_demandee' => $classe_demandee,
            'etablissement_precedent' => $etablissement_precedent,
            'classe_precedente' => $classe_precedente,
            'adresse' => $adresse,
            'groupe_sanguin' => $groupe_sanguin,
            'allergies' => $allergies,
            'problemes_sante' => $problemes_sante,
        ];
        $_SESSION['current_step'] = 2;
    }
}

// --------- ETAPE 2 : Parents ---------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_step'] ?? '') === '2') {
    $nom_pere = sanitize_input($_POST['nom_pere'] ?? '');
    $profession_pere = sanitize_input($_POST['profession_pere'] ?? '');
    $telephone_pere = sanitize_input($_POST['telephone_pere'] ?? '');
    $email_pere = sanitize_input($_POST['email_pere'] ?? '');
    $adresse_pro_pere = sanitize_input($_POST['adresse_pro_pere'] ?? '');

    $nom_mere = sanitize_input($_POST['nom_mere'] ?? '');
    $profession_mere = sanitize_input($_POST['profession_mere'] ?? '');
    $telephone_mere = sanitize_input($_POST['telephone_mere'] ?? '');
    $email_mere = sanitize_input($_POST['email_mere'] ?? '');
    $adresse_pro_mere = sanitize_input($_POST['adresse_pro_mere'] ?? '');

    $contact_principal = sanitize_input($_POST['contact_principal'] ?? '');
    $telephone_principal = sanitize_input($_POST['telephone_principal'] ?? '');

    $nom_tuteur = sanitize_input($_POST['nom_tuteur'] ?? '');
    $relation_tuteur = sanitize_input($_POST['relation_tuteur'] ?? '');
    $telephone_tuteur = sanitize_input($_POST['telephone_tuteur'] ?? '');
    $email_tuteur = sanitize_input($_POST['email_tuteur'] ?? '');

    if (empty($contact_principal) || empty($telephone_principal)) {
        $errors['step2'] = "Veuillez renseigner le contact principal et son numéro de téléphone.";
    }
    
    if (!empty($email_pere) && !validate_email($email_pere)) {
        $errors['step2_email_pere'] = "L'adresse e-mail du père n'est pas valide.";
    }
    if (!empty($email_mere) && !validate_email($email_mere)) {
        $errors['step2_email_mere'] = "L'adresse e-mail de la mère n'est pas valide.";
    }
    if (!empty($email_tuteur) && !validate_email($email_tuteur)) {
        $errors['step2_email_tuteur'] = "L'adresse e-mail du tuteur n'est pas valide.";
    }
    
    if (!empty($telephone_principal) && !validate_phone($telephone_principal)) {
        $errors['step2_tel_principal'] = "Le numéro de téléphone principal n'est pas valide.";
    }

    if (empty($errors)) {
        $_SESSION['form_data']['parents'] = [
            'nom_pere' => $nom_pere,
            'profession_pere' => $profession_pere,
            'telephone_pere' => $telephone_pere,
            'email_pere' => $email_pere,
            'adresse_pro_pere' => $adresse_pro_pere,
            'nom_mere' => $nom_mere,
            'profession_mere' => $profession_mere,
            'telephone_mere' => $telephone_mere,
            'email_mere' => $email_mere,
            'adresse_pro_mere' => $adresse_pro_mere,
            'contact_principal' => $contact_principal,
            'telephone_principal' => $telephone_principal,
            'nom_tuteur' => $nom_tuteur,
            'relation_tuteur' => $relation_tuteur,
            'telephone_tuteur' => $telephone_tuteur,
            'email_tuteur' => $email_tuteur,
        ];
        $_SESSION['current_step'] = 3;
    } else {
        $_SESSION['current_step'] = 2;
    }
}

// Gérer l'étape 3 - Upload des documents
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_step']) && $_POST['form_step'] === '3') {
    $upload_dir = 'uploads/inscriptions/';
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            $errors['upload_dir'] = "Impossible de créer le dossier de téléchargement.";
        }
    }

    $uploaded_files = [];
    $max_size = 5 * 1024 * 1024; // 5MB
    $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png'];

    // Fonction pour traiter un fichier uploadé
    function processUploadedFile($file_key, $upload_dir, $max_size, $allowed_ext, &$errors, &$uploaded_files, $required = false) {
        if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
            if ($_FILES[$file_key]['size'] > $max_size) {
                $errors[$file_key] = "Le fichier '$file_key' est trop grand (max 5MB).";
                return false;
            }
            
            $file_ext = strtolower(pathinfo($_FILES[$file_key]['name'], PATHINFO_EXTENSION));
            if (!in_array($file_ext, $allowed_ext)) {
                $errors[$file_key] = "Format de fichier non autorisé pour '$file_key'. (PDF, JPG, PNG)";
                return false;
            }
            
            $file_name = uniqid($file_key . '_', true) . '.' . $file_ext;
            if (move_uploaded_file($_FILES[$file_key]['tmp_name'], $upload_dir . $file_name)) {
                $uploaded_files[$file_key] = $upload_dir . $file_name;
                return true;
            } else {
                $errors[$file_key] = "Erreur lors du téléchargement de '$file_key'.";
                return false;
            }
        } elseif ($required) {
            $errors[$file_key] = "Le document '$file_key' est obligatoire.";
            return false;
        }
        return true;
    }

    // Traiter les documents
    processUploadedFile('acte_naissance', $upload_dir, $max_size, $allowed_ext, $errors, $uploaded_files, true);
    processUploadedFile('photo_identite', $upload_dir, $max_size, $allowed_ext, $errors, $uploaded_files, false);
    processUploadedFile('bulletin_scolaire', $upload_dir, $max_size, $allowed_ext, $errors, $uploaded_files, false);
    processUploadedFile('certificat_medical', $upload_dir, $max_size, $allowed_ext, $errors, $uploaded_files, false);

    if (empty($errors)) {
        $_SESSION['form_data']['documents'] = $uploaded_files;
        $_SESSION['current_step'] = 4;
    } else {
        $_SESSION['current_step'] = 3;
    }
}

// Gérer l'étape 4 : Finalisation et enregistrement en BDD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_step']) && $_POST['form_step'] === '4') {
    try {
        $pdo = getDatabase();
        $pdo->beginTransaction();
        
        // Collecter toutes les données
        $all_data = $_SESSION['form_data'];
        
        // Générer numéro d'inscription unique
        $numero_inscription = generateInscriptionNumber($pdo);
        
        // Déterminer l'email de contact principal
        $email_contact = '';
        $parents = $all_data['parents'] ?? [];
        
        if ($parents['contact_principal'] === 'pere' && !empty($parents['email_pere'])) {
            $email_contact = $parents['email_pere'];
        } elseif ($parents['contact_principal'] === 'mere' && !empty($parents['email_mere'])) {
            $email_contact = $parents['email_mere'];
        } elseif ($parents['contact_principal'] === 'tuteur' && !empty($parents['email_tuteur'])) {
            $email_contact = $parents['email_tuteur'];
        }

        // 1. Insérer dans la table pre_inscriptions
        $stmt = $pdo->prepare("
            INSERT INTO pre_inscriptions (
                numero_inscription, nom, prenoms, date_naissance, sexe, nationalite, 
                lieu_naissance, classe_demandee, etablissement_precedent, classe_precedente,
                adresse, groupe_sanguin, allergies, problemes_sante,
                nom_pere, profession_pere, telephone_pere, email_pere, adresse_pro_pere,
                nom_mere, profession_mere, telephone_mere, email_mere, adresse_pro_mere,
                contact_principal, telephone_principal, email_contact,
                nom_tuteur, relation_tuteur, telephone_tuteur, email_tuteur,
                statut, date_soumission, ip_address
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_attente', NOW(), ?)
        ");
        
        $stmt->execute([
            $numero_inscription,
            $all_data['nom'],
            $all_data['prenoms'],
            $all_data['date_naissance'],
            $all_data['sexe'],
            $all_data['nationalite'] ?? '',
            $all_data['lieu_naissance'] ?? '',
            $all_data['classe_demandee'] ?? '',
            $all_data['etablissement_precedent'] ?? '',
            $all_data['classe_precedente'] ?? '',
            $all_data['adresse'] ?? '',
            $all_data['groupe_sanguin'] ?? '',
            $all_data['allergies'] ?? '',
            $all_data['problemes_sante'] ?? '',
            $parents['nom_pere'] ?? '',
            $parents['profession_pere'] ?? '',
            $parents['telephone_pere'] ?? '',
            $parents['email_pere'] ?? '',
            $parents['adresse_pro_pere'] ?? '',
            $parents['nom_mere'] ?? '',
            $parents['profession_mere'] ?? '',
            $parents['telephone_mere'] ?? '',
            $parents['email_mere'] ?? '',
            $parents['adresse_pro_mere'] ?? '',
            $parents['contact_principal'] ?? '',
            $parents['telephone_principal'] ?? '',
            $email_contact,
            $parents['nom_tuteur'] ?? '',
            $parents['relation_tuteur'] ?? '',
            $parents['telephone_tuteur'] ?? '',
            $parents['email_tuteur'] ?? '',
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
        ]);
        
        $inscription_id = $pdo->lastInsertId();

        // 2. Enregistrer les documents si une table existe
        if (isset($all_data['documents']) && !empty($all_data['documents'])) {
            try {
                foreach ($all_data['documents'] as $type_document => $chemin_fichier) {
                    if (is_array($chemin_fichier)) {
                        foreach ($chemin_fichier as $fichier) {
                            $stmt = $pdo->prepare("INSERT INTO documents_inscription (inscription_id, type_document, nom_fichier, chemin_fichier) VALUES (?, ?, ?, ?)");
                            $stmt->execute([$inscription_id, $type_document, basename($fichier), $fichier]);
                        }
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO documents_inscription (inscription_id, type_document, nom_fichier, chemin_fichier) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$inscription_id, $type_document, basename($chemin_fichier), $chemin_fichier]);
                    }
                }
            } catch (Exception $e) {
                // Si la table documents_inscription n'existe pas, on continue sans erreur
                error_log("Note: Table documents_inscription non disponible - " . $e->getMessage());
            }
        }

        // Valider la transaction
        $pdo->commit();

        // 3. Envoyer l'email de confirmation
        $emailSent = false;
        if (!empty($email_contact)) {
            try {
                $emailSent = sendConfirmationEmail($email_contact, $all_data, $numero_inscription);
            } catch (Exception $e) {
                error_log("Erreur envoi email: " . $e->getMessage());
            }
        }

        // 4. Log de sécurité
        if (function_exists('logSecurityEvent')) {
            logSecurityEvent('inscription_submitted', "Nouvelle pré-inscription: {$all_data['nom']} {$all_data['prenoms']} - $numero_inscription", 'info');
        }

        // 5. Préparer le message de succès
        if ($emailSent) {
            $success_message = "Votre demande d'inscription a été soumise avec succès !<br>
                               <strong>Numéro de dossier : $numero_inscription</strong><br>
                               Un email de confirmation a été envoyé à $email_contact.";
        } else {
            $success_message = "Votre demande d'inscription a été soumise avec succès !<br>
                               <strong>Numéro de dossier : $numero_inscription</strong><br>
                               <em>Note : L'email de confirmation n'a pas pu être envoyé. Contactez-nous au +225 07 78 98 62 02.</em>";
        }

        // 6. Marquer comme succès et réinitialiser la session
        $_SESSION['inscription_success'] = [
            'message' => $success_message,
            'numero_inscription' => $numero_inscription,
            'timestamp' => time()
        ];
        
        $show_success_page = true;
        
        // Nettoyer complètement la session du formulaire
        resetFormSession();

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Erreur inscription : " . $e->getMessage());
        $errors['final'] = "Une erreur s'est produite lors de l'enregistrement. Veuillez réessayer ou nous contacter.";
        
        if (function_exists('logSecurityEvent')) {
            logSecurityEvent('inscription_error', "Erreur inscription: " . $e->getMessage(), 'error');
        }
    }
}

// Gérer l'affichage de la page de succès
if (isset($_SESSION['inscription_success']) && !isset($_POST['nouvelle_inscription'])) {
    $show_success_page = true;

    // Sécuriser l'accès aux données
    $success_data = $_SESSION['inscription_success'] ?? null;

    if ($success_data) {
        // Nettoyer après 10 minutes pour éviter l'encombrement
        if (isset($success_data['timestamp']) && (time() - $success_data['timestamp'] > 600)) {
            unset($_SESSION['inscription_success']);
            $show_success_page = false;
        }
    } else {
        $show_success_page = false;
    }
}

// Gérer le bouton "Nouvelle inscription"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nouvelle_inscription'])) {
    unset($_SESSION['inscription_success']);
    resetFormSession();
    $show_success_page = false;
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Gérer les actions de retour entre étapes
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['step'])) {
    $step = intval($_GET['step']);
    if ($step >= 1 && $step <= 4) {
        $_SESSION['current_step'] = $step;
    }
}

// Initialiser l'étape si elle n'existe pas
if (!isset($_SESSION['current_step'])) {
    $_SESSION['current_step'] = 1;
}

// Récupérer les données du formulaire stockées en session
$form_data = $_SESSION['form_data'] ?? [];
$current_step = $_SESSION['current_step'];

// Si on affiche la page de succès, ne pas afficher le formulaire
if ($show_success_page) {
    $current_step = 'success';
}

// En fin de script :
$form_data = $_SESSION['form_data'] ?? [];
$current_step = $_SESSION['current_step'] ?? 1;

if ($show_success_page) {
    $current_step = 'success';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pré-inscription - Cours Secondaire Elites Divo</title>
    <link rel="stylesheet" href="assets/css/styles.css">
     <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">

    <!-- Open Graph -->
    <meta property="og:title" content="Cours Secondaire Elites Divo">
    <meta property="og:description" content="Excellence académique et épanouissement personnel">
    <meta property="og:image" content="assets/images/og-image.jpg">
    <meta property="og:url" content="https://www.cselitesdivo.ci">
    <meta property="og:type" content="website">
    <style>
         body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(45deg, #2563eb, #1d4ed8);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            margin: 0;
            font-size: 2.2em;
            font-weight: 300;
        }
        
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }
        
        .success-page {
            padding: 40px;
            text-align: center;
        }
        
        .success-icon {
            width: 80px;
            height: 80px;
            background: #10b981;
            border-radius: 50%;
            margin: 0 auto 30px auto;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
        }
        
        .success-message {
            font-size: 1.2em;
            color: #374151;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .btn {
            background: linear-gradient(45deg, #2563eb, #1d4ed8);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.3);
        }
        
        .btn-success {
            background: linear-gradient(45deg, #10b981, #059669);
        }
        
        .form-content {
            padding: 40px;
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 40px;
        }
        
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e5e7eb;
            color: #6b7280;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .step.active {
            background: #2563eb;
            color: white;
        }
        
        .step.completed {
            background: #10b981;
            color: white;
        }
        
        .error {
            background: #fee2e2;
            color: #dc2626;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fecaca;
        }
    </style>
</head>
<body>
    <!--header-->
    <?php include 'includes/header.php'; ?>

    <div class="container" style="margin-top: 6rem; margin-bottom: 2rem;">
        <div class="header">
            <h1>Cours Secondaire Elites Divo</h1>
            <p>Formulaire de Pré-inscription en Ligne</p>
        </div>

        <?php if ($current_step === 'success'): ?>
            <!-- Page de succès -->
            <div class="success-page">
                <div class="success-icon">✓</div>
                <div class="success-message">
                    <?php echo $_SESSION['inscription_success']['message']; ?>
                </div>
                <form method="post">
                    <button type="submit" name="nouvelle_inscription" class="btn btn-success">
                        Nouvelle Inscription
                    </button>
                </form>
                <p style="margin-top: 30px; color: #6b7280; font-size: 0.9em;">
                    Vous pouvez maintenant procéder à une nouvelle inscription pour un autre élève.
                </p>
            </div>
        <?php else: ?>
            <!-- Formulaire principal -->
            <div class="form-content">
                <!-- Indicateur d'étapes -->
                <div class="step-indicator">
                    <div class="step <?php echo $current_step >= 1 ? 'active' : ''; ?> <?php echo $current_step > 1 ? 'completed' : ''; ?>">1</div>
                    <div class="step <?php echo $current_step >= 2 ? 'active' : ''; ?> <?php echo $current_step > 2 ? 'completed' : ''; ?>">2</div>
                    <div class="step <?php echo $current_step >= 3 ? 'active' : ''; ?> <?php echo $current_step > 3 ? 'completed' : ''; ?>">3</div>
                    <div class="step <?php echo $current_step >= 4 ? 'active' : ''; ?>">4</div>
                </div>

                <!-- Affichage des erreurs -->
                <?php if (!empty($errors)): ?>
                    <div class="error">
                        <strong>Erreur(s) détectée(s) :</strong><br>
                        <?php foreach ($errors as $error): ?>
                            • <?php echo htmlspecialchars($error); ?><br>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Étape 1 : Informations personnelles -->
                <?php if ($current_step == 1): ?>
                    <h2>Étape 1/4 : Informations personnelles de l'élève</h2>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="form_step" value="1">
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="nom"><strong>Nom *</strong></label>
                                <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($form_data['nom'] ?? ''); ?>" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="prenoms"><strong>Prénoms *</strong></label>
                                <input type="text" id="prenoms" name="prenoms" value="<?php echo htmlspecialchars($form_data['prenoms'] ?? ''); ?>" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="date_naissance"><strong>Date de naissance *</strong></label>
                                <input type="date" id="date_naissance" name="date_naissance" value="<?php echo htmlspecialchars($form_data['date_naissance'] ?? ''); ?>" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="sexe"><strong>Sexe *</strong></label>
                                <select id="sexe" name="sexe" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                                    <option value="">Sélectionner</option>
                                    <option value="M" <?php echo ($form_data['sexe'] ?? '') === 'M' ? 'selected' : ''; ?>>Masculin</option>
                                    <option value="F" <?php echo ($form_data['sexe'] ?? '') === 'F' ? 'selected' : ''; ?>>Féminin</option>
                                </select>
                            </div>
                            <div>
                                <label for="nationalite"><strong>Nationalité *</strong></label>
                                <input type="text" id="nationalite" name="nationalite" value="<?php echo htmlspecialchars($form_data['nationalite'] ?? 'Ivoirienne'); ?>" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="lieu_naissance"><strong>Lieu de naissance *</strong></label>
                                <input type="text" id="lieu_naissance" name="lieu_naissance" value="<?php echo htmlspecialchars($form_data['lieu_naissance'] ?? ''); ?>" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="classe_demandee"><strong>Classe demandée *</strong></label>
                                <select id="classe_demandee" name="classe_demandee" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                                    <option value="">Sélectionner une classe</option>
                                    <option value="6ème" <?php echo ($form_data['classe_demandee'] ?? '') === '6ème' ? 'selected' : ''; ?>>6ème</option>
                                    <option value="5ème" <?php echo ($form_data['classe_demandee'] ?? '') === '5ème' ? 'selected' : ''; ?>>5ème</option>
                                    <option value="4ème" <?php echo ($form_data['classe_demandee'] ?? '') === '4ème' ? 'selected' : ''; ?>>4ème</option>
                                    <option value="3ème" <?php echo ($form_data['classe_demandee'] ?? '') === '3ème' ? 'selected' : ''; ?>>3ème</option>
                                    <option value="2nde" <?php echo ($form_data['classe_demandee'] ?? '') === '2nde' ? 'selected' : ''; ?>>2nde</option>
                                    <option value="1ère" <?php echo ($form_data['classe_demandee'] ?? '') === '1ère' ? 'selected' : ''; ?>>1ère</option>
                                    <option value="Terminale" <?php echo ($form_data['classe_demandee'] ?? '') === 'Terminale' ? 'selected' : ''; ?>>Terminale</option>
                                </select>
                            </div>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label for="adresse"><strong>Adresse de résidence *</strong></label>
                            <textarea id="adresse" name="adresse" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px; min-height: 80px;"><?php echo htmlspecialchars($form_data['adresse'] ?? ''); ?></textarea>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="etablissement_precedent">Établissement précédent</label>
                                <input type="text" id="etablissement_precedent" name="etablissement_precedent" value="<?php echo htmlspecialchars($form_data['etablissement_precedent'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="classe_precedente">Classe précédente</label>
                                <input type="text" id="classe_precedente" name="classe_precedente" value="<?php echo htmlspecialchars($form_data['classe_precedente'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                        </div>

                        <h3 style="color: #374151; margin: 30px 0 15px 0;">Informations médicales</h3>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="groupe_sanguin">Groupe sanguin</label>
                                <select id="groupe_sanguin" name="groupe_sanguin" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                                    <option value="">Non renseigné</option>
                                    <option value="A+" <?php echo ($form_data['groupe_sanguin'] ?? '') === 'A+' ? 'selected' : ''; ?>>A+</option>
                                    <option value="A-" <?php echo ($form_data['groupe_sanguin'] ?? '') === 'A-' ? 'selected' : ''; ?>>A-</option>
                                    <option value="B+" <?php echo ($form_data['groupe_sanguin'] ?? '') === 'B+' ? 'selected' : ''; ?>>B+</option>
                                    <option value="B-" <?php echo ($form_data['groupe_sanguin'] ?? '') === 'B-' ? 'selected' : ''; ?>>B-</option>
                                    <option value="AB+" <?php echo ($form_data['groupe_sanguin'] ?? '') === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                    <option value="AB-" <?php echo ($form_data['groupe_sanguin'] ?? '') === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                    <option value="O+" <?php echo ($form_data['groupe_sanguin'] ?? '') === 'O+' ? 'selected' : ''; ?>>O+</option>
                                    <option value="O-" <?php echo ($form_data['groupe_sanguin'] ?? '') === 'O-' ? 'selected' : ''; ?>>O-</option>
                                </select>
                            </div>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label for="allergies">Allergies connues</label>
                            <textarea id="allergies" name="allergies" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px; min-height: 60px;" placeholder="Mentionnez toute allergie connue..."><?php echo htmlspecialchars($form_data['allergies'] ?? ''); ?></textarea>
                        </div>

                        <div style="margin-bottom: 30px;">
                            <label for="problemes_sante">Problèmes de santé particuliers</label>
                            <textarea id="problemes_sante" name="problemes_sante" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px; min-height: 60px;" placeholder="Mentionnez tout problème de santé dont l'école doit être informée..."><?php echo htmlspecialchars($form_data['problemes_sante'] ?? ''); ?></textarea>
                        </div>

                        <div style="text-align: right;">
                            <button type="submit" class="btn">Étape suivante</button>
                        </div>
                    </form>
                <?php endif; ?>

                <!-- Étape 2 : Informations des parents -->
                <?php if ($current_step == 2): ?>
                    <h2>Étape 2/4 : Informations des parents/tuteurs</h2>
                    <form method="post">
                        <input type="hidden" name="form_step" value="2">
                        
                        <h3 style="color: #374151; margin: 0 0 15px 0;">Informations du père</h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="nom_pere">Nom complet du père</label>
                                <input type="text" id="nom_pere" name="nom_pere" value="<?php echo htmlspecialchars($form_data['parents']['nom_pere'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="profession_pere">Profession</label>
                                <input type="text" id="profession_pere" name="profession_pere" value="<?php echo htmlspecialchars($form_data['parents']['profession_pere'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                            <div>
                                <label for="telephone_pere">Téléphone</label>
                                <input type="tel" id="telephone_pere" name="telephone_pere" value="<?php echo htmlspecialchars($form_data['parents']['telephone_pere'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="email_pere">Email</label>
                                <input type="email" id="email_pere" name="email_pere" value="<?php echo htmlspecialchars($form_data['parents']['email_pere'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                        </div>

                        <div style="margin-bottom: 30px;">
                            <label for="adresse_pro_pere">Adresse professionnelle</label>
                            <input type="text" id="adresse_pro_pere" name="adresse_pro_pere" value="<?php echo htmlspecialchars($form_data['parents']['adresse_pro_pere'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                        </div>

                        <h3 style="color: #374151; margin: 0 0 15px 0;">Informations de la mère</h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="nom_mere">Nom complet de la mère</label>
                                <input type="text" id="nom_mere" name="nom_mere" value="<?php echo htmlspecialchars($form_data['parents']['nom_mere'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="profession_mere">Profession</label>
                                <input type="text" id="profession_mere" name="profession_mere" value="<?php echo htmlspecialchars($form_data['parents']['profession_mere'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                            <div>
                                <label for="telephone_mere">Téléphone</label>
                                <input type="tel" id="telephone_mere" name="telephone_mere" value="<?php echo htmlspecialchars($form_data['parents']['telephone_mere'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="email_mere">Email</label>
                                <input type="email" id="email_mere" name="email_mere" value="<?php echo htmlspecialchars($form_data['parents']['email_mere'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                        </div>

                        <div style="margin-bottom: 30px;">
                            <label for="adresse_pro_mere">Adresse professionnelle</label>
                            <input type="text" id="adresse_pro_mere" name="adresse_pro_mere" value="<?php echo htmlspecialchars($form_data['parents']['adresse_pro_mere'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                        </div>

                        <h3 style="color: #374151; margin: 0 0 15px 0;">Contact principal *</h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="contact_principal"><strong>Personne à contacter en priorité *</strong></label>
                                <select id="contact_principal" name="contact_principal" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                                    <option value="">Sélectionner</option>
                                    <option value="pere" <?php echo ($form_data['parents']['contact_principal'] ?? '') === 'pere' ? 'selected' : ''; ?>>Père</option>
                                    <option value="mere" <?php echo ($form_data['parents']['contact_principal'] ?? '') === 'mere' ? 'selected' : ''; ?>>Mère</option>
                                    <option value="tuteur" <?php echo ($form_data['parents']['contact_principal'] ?? '') === 'tuteur' ? 'selected' : ''; ?>>Tuteur</option>
                                </select>
                            </div>
                            <div>
                                <label for="telephone_principal"><strong>Téléphone principal *</strong></label>
                                <input type="tel" id="telephone_principal" name="telephone_principal" value="<?php echo htmlspecialchars($form_data['parents']['telephone_principal'] ?? ''); ?>" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                        </div>

                        <h3 style="color: #374151; margin: 30px 0 15px 0;">Informations du tuteur (si applicable)</h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label for="nom_tuteur">Nom complet du tuteur</label>
                                <input type="text" id="nom_tuteur" name="nom_tuteur" value="<?php echo htmlspecialchars($form_data['parents']['nom_tuteur'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="relation_tuteur">Relation avec l'élève</label>
                                <input type="text" id="relation_tuteur" name="relation_tuteur" value="<?php echo htmlspecialchars($form_data['parents']['relation_tuteur'] ?? ''); ?>" placeholder="Ex: Oncle, Tante, Grand-parent..." style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                            <div>
                                <label for="telephone_tuteur">Téléphone</label>
                                <input type="tel" id="telephone_tuteur" name="telephone_tuteur" value="<?php echo htmlspecialchars($form_data['parents']['telephone_tuteur'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                            <div>
                                <label for="email_tuteur">Email</label>
                                <input type="email" id="email_tuteur" name="email_tuteur" value="<?php echo htmlspecialchars($form_data['parents']['email_tuteur'] ?? ''); ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            </div>
                        </div>

                        <div style="display: flex; justify-content: space-between;">
                            <a href="?step=1" class="btn" style="background: #6b7280;">Précédent</a>
                            <button type="submit" class="btn">Étape suivante</button>
                        </div>
                    </form>
                <?php endif; ?>

                <!-- Étape 3 : Documents -->
                <?php if ($current_step == 3): ?>
                    <h2>Étape 3/4 : Documents justificatifs</h2>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="form_step" value="3">
                        
                        <div style="background: #fef3c7; border: 1px solid #f59e0b; border-radius: 8px; padding: 15px; margin-bottom: 30px;">
                            <h4 style="margin: 0 0 10px 0; color: #92400e;">📋 Instructions importantes :</h4>
                            <ul style="margin: 0; color: #92400e;">
                                <li>Formats acceptés : PDF, JPG, PNG</li>
                                <li>Taille maximale par fichier : 5MB</li>
                                <li>Les documents marqués d'un (*) sont obligatoires</li>
                                <li>Assurez-vous que les documents sont lisibles</li>
                            </ul>
                        </div>

                        <div style="margin-bottom: 25px;">
                            <label for="acte_naissance"><strong>Acte de naissance * (obligatoire)</strong></label>
                            <input type="file" id="acte_naissance" name="acte_naissance" accept=".pdf,.jpg,.jpeg,.png" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            <small style="color: #6b7280;">Extrait d'acte de naissance ou copie certifiée conforme</small>
                        </div>

                        <div style="margin-bottom: 25px;">
                            <label for="photo_identite">Photo d'identité</label>
                            <input type="file" id="photo_identite" name="photo_identite" accept=".jpg,.jpeg,.png" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            <small style="color: #6b7280;">Photo récente format identité</small>
                        </div>

                        <div style="margin-bottom: 25px;">
                            <label for="bulletin_scolaire">Bulletin scolaire</label>
                            <input type="file" id="bulletin_scolaire" name="bulletin_scolaire" accept=".pdf,.jpg,.jpeg,.png" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            <small style="color: #6b7280;">Dernier bulletin ou relevé de notes</small>
                        </div>

                        <div style="margin-bottom: 30px;">
                            <label for="certificat_medical">Certificat médical</label>
                            <input type="file" id="certificat_medical" name="certificat_medical" accept=".pdf,.jpg,.jpeg,.png" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            <small style="color: #6b7280;">Certificat médical d'aptitude (si disponible)</small>
                        </div>

                        <div style="display: flex; justify-content: space-between;">
                            <a href="?step=2" class="btn" style="background: #6b7280;">Précédent</a>
                            <button type="submit" class="btn">Étape suivante</button>
                        </div>
                    </form>
                <?php endif; ?>

                <!-- Étape 4 : Récapitulatif et validation -->
                <?php if ($current_step == 4): ?>
                    <h2>Étape 4/4 : Récapitulatif et validation</h2>
                    
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 30px;">
                        <h3 style="margin: 0 0 15px 0; color: #374151;">📋 Récapitulatif de votre demande</h3>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <div>
                                <strong>Élève :</strong><br>
                                <?php echo htmlspecialchars($form_data['prenoms'] . ' ' . $form_data['nom']); ?><br>
                                <strong>Date de naissance :</strong> <?php echo date('d/m/Y', strtotime($form_data['date_naissance'])); ?><br>
                                <strong>Classe demandée :</strong> <?php echo htmlspecialchars($form_data['classe_demandee']); ?>
                            </div>
                            <div>
                                <strong>Contact principal :</strong><br>
                                <?php 
                                $contact = $form_data['parents']['contact_principal'] ?? '';
                                if ($contact === 'pere') echo htmlspecialchars($form_data['parents']['nom_pere'] ?? '');
                                elseif ($contact === 'mere') echo htmlspecialchars($form_data['parents']['nom_mere'] ?? '');
                                elseif ($contact === 'tuteur') echo htmlspecialchars($form_data['parents']['nom_tuteur'] ?? '');
                                ?><br>
                                <strong>Téléphone :</strong> <?php echo htmlspecialchars($form_data['parents']['telephone_principal'] ?? ''); ?>
                            </div>
                        </div>
                    </div>

                    <form method="post">
                        <input type="hidden" name="form_step" value="4">
                        
                        <div style="background: #eff6ff; border: 1px solid #3b82f6; border-radius: 8px; padding: 20px; margin-bottom: 30px;">
                            <h4 style="margin: 0 0 15px 0; color: #1e40af;">✋ Déclaration et acceptation</h4>
                            <div style="margin-bottom: 15px;">
                                <label style="display: flex; align-items: flex-start; cursor: pointer;">
                                    <input type="checkbox" required style="margin: 5px 10px 0 0;">
                                    <span style="color: #1e40af;">
                                        Je certifie que toutes les informations fournies sont exactes et complètes. 
                                        J'accepte que l'établissement contacte les références mentionnées et 
                                        procède aux vérifications nécessaires.
                                    </span>
                                </label>
                            </div>
                            <div style="margin-bottom: 15px;">
                                <label style="display: flex; align-items: flex-start; cursor: pointer;">
                                    <input type="checkbox" required style="margin: 5px 10px 0 0;">
                                    <span style="color: #1e40af;">
                                        J'ai pris connaissance du règlement intérieur de l'établissement et 
                                        j'accepte de m'y conformer.
                                    </span>
                                </label>
                            </div>
                            <div>
                                <label style="display: flex; align-items: flex-start; cursor: pointer;">
                                    <input type="checkbox" required style="margin: 5px 10px 0 0;">
                                    <span style="color: #1e40af;">
                                        J'autorise l'établissement à traiter les données personnelles fournies 
                                        dans le cadre de cette demande d'inscription, conformément à la réglementation 
                                        en vigueur sur la protection des données.
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div style="text-align: center; background: #fef3c7; border: 1px solid #f59e0b; border-radius: 8px; padding: 20px; margin-bottom: 30px;">
                            <h4 style="margin: 0 0 10px 0; color: #92400e;">⚠️ Important</h4>
                            <p style="margin: 0; color: #92400e;">
                                En soumettant ce formulaire, votre demande sera enregistrée et vous recevrez 
                                un numéro de dossier par email. Vous serez contacté dans les 5 jours ouvrables 
                                pour un entretien.
                            </p>
                        </div>

                        <div style="display: flex; justify-content: space-between;">
                            <a href="?step=3" class="btn" style="background: #6b7280;">Précédent</a>
                            <button type="submit" class="btn" style="background: linear-gradient(45deg, #10b981, #059669); font-size: 1.2em; padding: 15px 40px;">
                                🚀 Soumettre la demande
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!--footer-->
    <?php include 'includes/footer.php'; ?>

    <script>
        // Auto-hide des messages d'erreur après 10 secondes
        setTimeout(function() {
            const errorDiv = document.querySelector('.error');
            if (errorDiv) {
                errorDiv.style.transition = 'opacity 0.5s';
                errorDiv.style.opacity = '0';
                setTimeout(() => errorDiv.remove(), 500);
            }
        }, 10000);

        // Validation côté client pour les emails
        document.addEventListener('DOMContentLoaded', function() {
            const emailInputs = document.querySelectorAll('input[type="email"]');
            emailInputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (this.value && !this.value.includes('@')) {
                        this.style.borderColor = '#dc2626';
                        this.title = 'Veuillez entrer une adresse email valide';
                    } else {
                        this.style.borderColor = '#d1d5db';
                        this.title = '';
                    }
                });
            });

            // Validation des numéros de téléphone
            const phoneInputs = document.querySelectorAll('input[type="tel"]');
            phoneInputs.forEach(input => {
                input.addEventListener('input', function() {
                    // Permettre seulement les chiffres, espaces, + et -
                    this.value = this.value.replace(/[^\d\s\+\-]/g, '');
                });
            });

            // Preview des fichiers uploadés
            const fileInputs = document.querySelectorAll('input[type="file"]');
            fileInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const file = this.files[0];
                    if (file) {
                        const maxSize = 5 * 1024 * 1024; // 5MB
                        if (file.size > maxSize) {
                            alert('Le fichier est trop volumineux. Taille maximale : 5MB');
                            this.value = '';
                            return;
                        }
                        
                        // Afficher le nom du fichier sélectionné
                        const fileName = file.name;
                        const label = this.previousElementSibling;
                        if (label) {
                            const originalText = label.textContent;
                            if (!originalText.includes('✓')) {
                                label.textContent = originalText + ' ✓ ' + fileName;
                                label.style.color = '#10b981';
                            }
                        }
                    }
                });
            });

            // Confirmation avant soumission finale
            const finalForm = document.querySelector('form input[value="4"]');
            if (finalForm) {
                finalForm.closest('form').addEventListener('submit', function(e) {
                    const checkboxes = this.querySelectorAll('input[type="checkbox"][required]');
                    let allChecked = true;
                    
                    checkboxes.forEach(checkbox => {
                        if (!checkbox.checked) {
                            allChecked = false;
                        }
                    });
                    
                    if (!allChecked) {
                        e.preventDefault();
                        alert('Veuillez cocher toutes les cases d\'acceptation avant de soumettre.');
                        return;
                    }
                    
                    if (!confirm('Êtes-vous sûr de vouloir soumettre cette demande d\'inscription ? Vous ne pourrez plus modifier les informations après validation.')) {
                        e.preventDefault();
                    }
                });
            }
        });

        // Smooth scroll pour les erreurs
        if (document.querySelector('.error')) {
            document.querySelector('.error').scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        }

        // Animation des étapes
        const steps = document.querySelectorAll('.step');
        steps.forEach((step, index) => {
            if (step.classList.contains('active')) {
                step.style.animation = 'pulse 2s infinite';
            }
        });

        // Ajouter du CSS pour l'animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes pulse {
                0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.7); }
                70% { box-shadow: 0 0 0 10px rgba(37, 99, 235, 0); }
                100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
            }
            
            .btn:active {
                transform: translateY(1px);
            }
            
            input:focus, select:focus, textarea:focus {
                outline: none;
                border-color: #2563eb;
                box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            }
            
            input:invalid {
                border-color: #dc2626;
            }
            
            input:valid {
                border-color: #10b981;
            }
            
            /* Style pour les labels obligatoires */
            label strong::after {
                content: " *";
                color: #dc2626;
            }
            
            /* Responsive design */
            @media (max-width: 768px) {
                .container {
                    margin: 10px;
                    border-radius: 10px;
                }
                
                .form-content {
                    padding: 20px;
                }
                
                div[style*="grid-template-columns"] {
                    grid-template-columns: 1fr !important;
                }
                
                .step-indicator {
                    margin-bottom: 20px;
                }
                
                .step {
                    width: 30px;
                    height: 30px;
                    font-size: 0.9em;
                }
                
                .btn {
                    padding: 12px 20px;
                    font-size: 1em;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
