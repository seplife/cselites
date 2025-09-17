<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

$pageTitle = 'Connexion / Inscription - Cours Secondaire Elites Divo';
$message = '';
$messageClass = '';
$isSuccess = false;

$pdo = getDatabase();

// Si déjà connecté → rediriger
if (estConnecte()) {
    $redirectMap = [
        'eleve'      => 'espace-eleves.php',
        'parent'     => 'espace-parents.php',
        'enseignant' => 'espace-enseignants.php',
        'admin'      => 'admin/dashboard.php'
    ];
    header('Location: ' . ($redirectMap[$_SESSION['type_utilisateur']] ?? 'index.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action     = sanitizeInput($_POST['action'] ?? 'login', 'string');
        $userType   = sanitizeInput($_POST['userType'] ?? '', 'string');
        $identifier = sanitizeInput($_POST['identifier'] ?? '', 'string');
        $password   = $_POST['password'] ?? '';
        $username   = sanitizeInput($_POST['username'] ?? '', 'string');

        // Vérif type utilisateur
        if (!in_array($userType, ['eleve', 'parent', 'enseignant', 'admin'], true)) {
            throw new Exception("Type d'utilisateur invalide.");
        }

        if (empty($identifier) || empty($password)) {
            throw new Exception("Veuillez remplir tous les champs obligatoires.");
        }

        // Validation inscription
        if ($action === 'register') {
            if (empty($username)) {
                throw new Exception("Le nom d'utilisateur est obligatoire pour l'inscription.");
            }
            if (strlen($username) < 3) {
                throw new Exception("Le nom d'utilisateur doit contenir au moins 3 caractères.");
            }
            if (strlen($password) < 6) {
                throw new Exception("Le mot de passe doit contenir au moins 6 caractères.");
            }
            if (($password !== ($_POST['confirm_password'] ?? ''))) {
                throw new Exception("Les mots de passe ne correspondent pas.");
            }

            // Format identifiant
            switch ($userType) {
                case 'eleve':
                    if (!preg_match('/^ELEVE\d{3,}$/i', $identifier)) {
                        throw new Exception("Numéro étudiant invalide (format attendu : ELEVE001).");
                    }
                    break;
                case 'parent':
                    if (!filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
                        throw new Exception("Veuillez saisir une adresse email valide pour le parent.");
                    }
                    break;
                default: // admin/enseignant
                    if (!filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
                        throw new Exception("Veuillez saisir une adresse email valide.");
                    }
                    break;
            }

            // Vérifier unicité username
            $checkStmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE username = ?");
            $checkStmt->execute([$username]);
            if ($checkStmt->fetch()) {
                throw new Exception("Nom d'utilisateur déjà utilisé.");
            }

            // Vérifier unicité identifiant
            if ($userType === 'eleve') {
                $checkStmt = $pdo->prepare("SELECT id FROM eleves WHERE numero_etudiant = ?");
                $checkStmt->execute([strtoupper($identifier)]);
                if ($checkStmt->fetch()) {
                    throw new Exception("Ce numéro d'étudiant est déjà utilisé.");
                }
            } elseif ($userType === 'parent') {
                // Pour les parents, on va utiliser l'email comme identifiant unique
                $checkStmt = $pdo->prepare("SELECT id FROM parents WHERE email = ?");
                $checkStmt->execute([$identifier]);
                if ($checkStmt->fetch()) {
                    throw new Exception("Cette adresse email est déjà utilisée.");
                }
            } else {
                $checkStmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
                $checkStmt->execute([$identifier]);
                if ($checkStmt->fetch()) {
                    throw new Exception("Cette adresse email est déjà utilisée.");
                }
            }
        }

        // Rate limiting
        if (!checkRateLimit($identifier . '_' . $_SERVER['REMOTE_ADDR'], 5, 900)) {
            throw new Exception("Trop de tentatives. Réessayez dans 15 minutes.");
        }

        // Déterminer la colonne identifiant
        $identifierColumn = match($userType) {
            'eleve'      => 'numero_etudiant',
            'parent'     => 'email',
            default      => 'email'
        };

        // Vérifier utilisateur existant pour connexion
        if ($userType === 'eleve') {
            $sql = "SELECT u.*, e.id AS profile_id 
                    FROM eleves e
                    JOIN utilisateurs u ON e.user_id = u.id
                    WHERE LOWER(e.numero_etudiant) = LOWER(?) AND u.type_utilisateur = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$identifier, $userType]);
        } elseif ($userType === 'parent') {
            $sql = "SELECT u.*, p.id AS profile_id 
                    FROM parents p
                    JOIN utilisateurs u ON p.user_id = u.id
                    WHERE LOWER(p.email) = LOWER(?) AND u.type_utilisateur = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$identifier, $userType]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE LOWER(email) = LOWER(?) AND type_utilisateur = ?");
            $stmt->execute([$identifier, $userType]);
        }

        $user = $stmt->fetch();

        // --- INSCRIPTION ---
        if ($action === 'register') {
            if ($user) {
                throw new Exception("Ce compte existe déjà. Connectez-vous directement.");
            }

            $pdo->beginTransaction();
            try {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $email = in_array($userType, ['eleve', 'parent']) ? null : $identifier;

                // Insérer dans la table utilisateurs
                $stmt = $pdo->prepare("INSERT INTO utilisateurs (username, email, password_hash, type_utilisateur, statut, created_at) 
                                       VALUES (?, ?, ?, ?, 'actif', NOW())");
                $stmt->execute([$username, $email, $passwordHash, $userType]);
                $userId = $pdo->lastInsertId();

                $profileId = null;
                
                // Créer le profil spécifique selon le type d'utilisateur
                if ($userType === 'eleve') {
                    $stmt = $pdo->prepare("INSERT INTO eleves (user_id, numero_etudiant, nom, prenoms, date_naissance, sexe, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$userId, strtoupper($identifier), '', '', '2000-01-01', 'M']); // Valeurs par défaut à mettre à jour plus tard
                    $profileId = $pdo->lastInsertId();
                } elseif ($userType === 'parent') {
                    $stmt = $pdo->prepare("INSERT INTO parents (user_id, nom_complet, relation, email, contact_principal, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$userId, '', 'autre', $identifier, 1]); // nom_complet à mettre à jour plus tard
                    $profileId = $pdo->lastInsertId();
                }
                // Pour enseignant et admin, pas de table séparée nécessaire dans ce cas

                $pdo->commit();

                // Reconstituer l'objet utilisateur pour la session
                $user = [
                    'id'              => $userId,
                    'username'        => $username,
                    'email'           => $email,
                    'type_utilisateur'=> $userType,
                    'statut'          => 'actif',
                    'profile_id'      => $profileId
                ];

                $isSuccess = true;
                $message = "Compte créé avec succès ! Connexion automatique...";
                $messageClass = "bg-green-100 text-green-700 border-green-300";

                logSecurityEvent('register_success', "Inscription: $identifier ($userType)", 'info');

            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }

        } 
        // --- CONNEXION ---
        else {
            if (!$user || !password_verify($password, $user['password_hash'])) {
                throw new Exception("Identifiant ou mot de passe incorrect.");
            }
            if ($user['statut'] !== 'actif') {
                throw new Exception("Compte inactif ou suspendu.");
            }

            $isSuccess = true;
            $message = "Connexion réussie !";
            $messageClass = "bg-green-100 text-green-700 border-green-300";
        }

        // Démarrage session - CORRECTION: utiliser le bon type d'utilisateur
        $_SESSION['loggedin']         = true;
        $_SESSION['user_id']          = $user['id'];
        $_SESSION['type_utilisateur'] = $user['type_utilisateur']; // Utiliser celui de la BDD, pas $userType
        $_SESSION['username']         = $user['username'] ?? $user['email'];
        $_SESSION['derniere_activite']= time();
        $_SESSION['ip_address']       = $_SERVER['REMOTE_ADDR'];
        $_SESSION['user_agent']       = $_SERVER['HTTP_USER_AGENT'] ?? '';

        if (isset($user['profile_id']) && $user['profile_id']) {
            $_SESSION['profile_id'] = $user['profile_id'];
        }

        generateCSRFToken();

        // Dernière connexion
        $updateStmt = $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?");
        $updateStmt->execute([$user['id']]);

        logSecurityEvent('login_success', "Connexion: $identifier ({$user['type_utilisateur']})", 'info');
        cleanExpiredSessions();

        // Redirection - CORRECTION: utiliser le type d'utilisateur correct
        $redirectMap = [
            'eleve'      => 'espace-eleves.php',
            'parent'     => 'espace-parents.php',
            'enseignant' => 'espace-enseignants.php',
            'admin'      => 'admin/dashboard.php'
        ];
        $redirectUrl = $_GET['redirect'] ?? $redirectMap[$user['type_utilisateur']];
        
        // Redirection immédiate pour éviter les problèmes d'affichage
        if ($isSuccess) {
            header("Location: " . $redirectUrl);
            exit;
        }

    } catch (Exception $e) {
        error_log("Erreur auth : " . $e->getMessage());
        $message = $e->getMessage();
        $messageClass = "bg-red-100 text-red-700 border-red-300";
        $isSuccess = false;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion / Inscription - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Connexion sécurisée à votre espace personnel - Cours Secondaire Elites Divo">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    
    <!-- Sécurité -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
</head>
<body class="font-inter bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="index.php" class="flex items-center">
                        <img src="assets/images/logo.png" alt="Logo CSED" class="h-10 w-auto" onerror="this.style.display='none'">
                        <div class="ml-3">
                            <h1 class="text-xl font-bold text-blue-900">Cours Secondaire Elites Divo</h1>
                            <p class="text-xs text-gray-500">Excellence et Formation</p>
                        </div>
                    </a>
                </div>
                <div class="flex items-center">
                    <a href="index.php" class="text-gray-700 hover:text-blue-600 transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>Retour à l'accueil
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Page de connexion/inscription moderne -->
    <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-50 to-blue-100 py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            
            <!-- En-tête -->
            <div class="text-center">
                <h2 id="main-title" class="mt-6 text-3xl font-extrabold text-gray-900">Connexion</h2>
                <p id="main-subtitle" class="mt-2 text-sm text-gray-600">Accédez à votre espace personnel</p>
            </div>

            <!-- Messages d'alerte -->
            <?php if (!empty($message)): ?>
            <div class="p-4 text-sm rounded-lg border <?= $messageClass ?>" role="alert">
                <div class="flex items-center">
                    <i class="<?= $isSuccess ? 'fas fa-check-circle text-green-600' : 'fas fa-exclamation-triangle text-red-600' ?> mr-2"></i>
                    <span><?= htmlspecialchars($message) ?></span>
                </div>
            </div>
            <?php endif; ?>

            <div id="alert-message" class="hidden p-4 text-sm rounded-lg border" role="alert">
                <div class="flex items-center">
                    <i id="alert-icon" class="mr-2"></i>
                    <span id="alert-text"></span>
                </div>
            </div>

            <!-- Carte formulaire -->
            <div class="bg-white rounded-2xl shadow-lg p-8 space-y-6">
                
                <!-- Onglets Connexion/Inscription -->
                <div class="grid grid-cols-2 gap-2 bg-gray-100 p-1 rounded-xl mb-6">
                    <button id="login-tab" class="action-tab flex items-center justify-center py-3 rounded-lg transition-colors bg-blue-600 text-white">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        <span class="font-medium">Connexion</span>
                    </button>
                    <button id="register-tab" class="action-tab flex items-center justify-center py-3 rounded-lg transition-colors text-gray-700">
                        <i class="fas fa-user-plus mr-2"></i>
                        <span class="font-medium">Inscription</span>
                    </button>
                </div>

                <!-- Onglets type d'utilisateur -->
                <div class="grid grid-cols-4 gap-2 bg-gray-100 p-1 rounded-xl">
                    <button class="user-tab flex flex-col items-center py-3 rounded-lg transition-colors bg-blue-600 text-white" data-tab="admin">
                        <i class="fas fa-user-shield text-lg mb-1"></i>
                        <span class="text-xs font-medium">Admin</span>
                    </button>
                    <button class="user-tab flex flex-col items-center py-3 rounded-lg transition-colors text-gray-700" data-tab="enseignant">
                        <i class="fas fa-chalkboard-teacher text-lg mb-1"></i>
                        <span class="text-xs font-medium">Enseignant</span>
                    </button>
                    <button class="user-tab flex flex-col items-center py-3 rounded-lg transition-colors text-gray-700" data-tab="eleve">
                        <i class="fas fa-user-graduate text-lg mb-1"></i>
                        <span class="text-xs font-medium">Élève</span>
                    </button>
                    <button class="user-tab flex flex-col items-center py-3 rounded-lg transition-colors text-gray-700" data-tab="parent">
                        <i class="fas fa-users text-lg mb-1"></i>
                        <span class="text-xs font-medium">Parent</span>
                    </button>
                </div>

                <!-- Formulaire -->
                <form id="authForm" method="POST" action="login.php" class="space-y-5">
                    <input type="hidden" id="action" name="action" value="login">
                    <input type="hidden" id="userType" name="userType" value="admin">

                    <!-- Champ nom d'utilisateur (inscription uniquement) -->
                    <div id="username-field" class="hidden">
                        <label for="username" class="block text-sm font-semibold text-gray-700">Nom d'utilisateur</label>
                        <input type="text" id="username" name="username" placeholder="Choisissez un nom d'utilisateur"
                            class="mt-2 block w-full rounded-lg border border-gray-300 shadow-sm px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-400 transition sm:text-sm">
                    </div>

                    <!-- Champ identifiant -->
                    <div>
                        <label id="identifierLabel" for="identifier" class="block text-sm font-semibold text-gray-700">Email administrateur</label>
                        <input type="text" id="identifier" name="identifier" placeholder="Ex: admin@cselitesdivo.ci" required
                            class="mt-2 block w-full rounded-lg border border-gray-300 shadow-sm px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-400 transition sm:text-sm">
                    </div>

                    <!-- Champ mot de passe -->
                    <div>
                        <label for="password" class="block text-sm font-semibold text-gray-700">Mot de passe</label>
                        <div class="relative">
                            <input type="password" id="password" name="password" placeholder="Votre mot de passe" required
                                class="mt-2 block w-full rounded-lg border border-gray-300 shadow-sm px-4 py-2 pr-10 focus:border-blue-500 focus:ring-2 focus:ring-blue-400 transition sm:text-sm">
                            <button type="button" id="toggle-password" class="absolute inset-y-0 right-0 top-2 pr-3 flex items-center">
                                <i class="fas fa-eye text-gray-400 hover:text-gray-600"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Champ confirmation mot de passe (inscription uniquement) -->
                    <div id="confirm-password-field" class="hidden">
                        <label for="confirm-password" class="block text-sm font-semibold text-gray-700">Confirmer le mot de passe</label>
                        <div class="relative">
                            <input type="password" id="confirm-password" name="confirm_password" placeholder="Confirmez votre mot de passe"
                                class="mt-2 block w-full rounded-lg border border-gray-300 shadow-sm px-4 py-2 pr-10 focus:border-blue-500 focus:ring-2 focus:ring-blue-400 transition sm:text-sm">
                            <button type="button" id="toggle-confirm-password" class="absolute inset-y-0 right-0 top-2 pr-3 flex items-center">
                                <i class="fas fa-eye text-gray-400 hover:text-gray-600"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Bouton de soumission -->
                    <button type="submit" id="submit-btn"
                        class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg font-semibold shadow-md hover:bg-blue-700 transition">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Se connecter
                    </button>
                </form>

                <!-- Lien mot de passe oublié (connexion uniquement) -->
                <div id="forgot-password-link" class="text-center">
                    <button id="forgot-password" class="text-sm text-blue-600 hover:underline">Mot de passe oublié ?</button>
                </div>

                <!-- Informations d'inscription -->
                <div id="register-info" class="hidden text-center text-xs text-gray-600 bg-blue-50 p-3 rounded-lg">
                    <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                    <strong>Note :</strong> Pour les élèves, utilisez votre numéro d'identification. Pour les parents, enseignants et administrateurs, utilisez votre adresse email.
                    <div class="mt-2 text-blue-700">
                        <div><strong>Format élève :</strong> ELEVE001, ELEVE002, etc.</div>
                        <div><strong>Format parent :</strong> votre adresse email</div>
                    </div>
                </div>

                <!-- Séparateur -->
                <div class="relative my-4">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-gray-500">Ou</span>
                    </div>
                </div>

                <!-- Actions supplémentaires -->
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" id="first-time-btn" class="w-full inline-flex justify-center py-2 px-4 border border-gray-200 rounded-lg bg-white text-sm font-medium text-gray-600 hover:bg-gray-50">
                        <i class="fas fa-user-plus mr-2"></i> Première fois
                    </button>
                    <button type="button" class="w-full inline-flex justify-center py-2 px-4 border border-gray-200 rounded-lg bg-white text-sm font-medium text-gray-600 hover:bg-gray-50">
                        <i class="fas fa-question-circle mr-2"></i> Aide
                    </button>
                </div>
            </div>

            <!-- Infos contact -->
            <div class="text-center text-sm text-gray-600 mt-8">
                <p>En cas de problème de connexion, contactez :</p>
                <p class="mt-1">
                    <i class="fas fa-phone mr-1"></i>+225 07 78 98 62 02
                    <span class="mx-2">|</span>
                    <i class="fas fa-envelope mr-1"></i>support@cselitesdivo.ci
                </p>
            </div>
        </div>
    </div>

    <!-- Modal de récupération de mot de passe -->
    <div id="forgot-password-modal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Récupération de mot de passe</h3>
                    <button id="close-modal" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form id="forgot-form">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Type de compte
                        </label>
                        <select id="reset-user-type" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="eleve">Élève</option>
                            <option value="parent">Parent</option>
                            <option value="enseignant">Enseignant</option>
                            <option value="admin">Administration</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Identifiant ou Email
                        </label>
                        <input type="text" id="reset-identifier" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Votre identifiant ou email" maxlength="255">
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" id="cancel-reset" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition-colors">
                            Annuler
                        </button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                            Envoyer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts JavaScript -->
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            // Éléments du DOM
            const loginTab = document.getElementById('login-tab');
            const registerTab = document.getElementById('register-tab');
            const actionInput = document.getElementById('action');
            const mainTitle = document.getElementById('main-title');
            const mainSubtitle = document.getElementById('main-subtitle');
            const submitBtn = document.getElementById('submit-btn');
            const usernameField = document.getElementById('username-field');
            const confirmPasswordField = document.getElementById('confirm-password-field');
            const forgotPasswordLink = document.getElementById('forgot-password-link');
            const registerInfo = document.getElementById('register-info');
            const firstTimeBtn = document.getElementById('first-time-btn');
            
            const tabs = document.querySelectorAll(".user-tab");
            const userTypeInput = document.getElementById("userType");
            const identifierLabel = document.getElementById("identifierLabel");
            const identifierInput = document.getElementById("identifier");
            const passwordInput = document.getElementById("password");
            const confirmPasswordInput = document.getElementById("confirm-password");
            const usernameInput = document.getElementById("username");
            
            // Variables d'état
            let currentAction = 'login';
            let currentUserType = 'admin';
            
            // Configuration des champs selon le type d'utilisateur
            const userConfigs = {
                admin: {
                    label: "Email administrateur",
                    placeholder: "Ex: admin@cselitesdivo.ci",
                    type: "email"
                },
                enseignant: {
                    label: "Email",
                    placeholder: "Ex: prof@cselitesdivo.ci",
                    type: "email"
                },
                eleve: {
                    label: "Numéro d'étudiant",
                    placeholder: "Ex: ELEVE001",
                    type: "text"
                },
                parent: {
                    label: "Email",
                    placeholder: "Ex: parent@email.ci",
                    type: "email"
                }
            };

            // Fonction pour basculer entre connexion et inscription
            function toggleAction(action) {
                currentAction = action;
                actionInput.value = action;
                
                // Mise à jour des onglets
                if (action === 'login') {
                    loginTab.classList.add('bg-blue-600', 'text-white');
                    loginTab.classList.remove('text-gray-700');
                    registerTab.classList.remove('bg-blue-600', 'text-white');
                    registerTab.classList.add('text-gray-700');
                    
                    mainTitle.textContent = 'Connexion';
                    mainSubtitle.textContent = 'Accédez à votre espace personnel';
                    submitBtn.innerHTML = '<i class="fas fa-sign-in-alt mr-2"></i>Se connecter';
                    
                    // Masquer les champs spécifiques à l'inscription
                    usernameField.classList.add('hidden');
                    confirmPasswordField.classList.add('hidden');
                    forgotPasswordLink.classList.remove('hidden');
                    registerInfo.classList.add('hidden');
                    
                    // Retirer les attributs required
                    usernameInput.removeAttribute('required');
                    confirmPasswordInput.removeAttribute('required');
                    
                } else {
                    registerTab.classList.add('bg-blue-600', 'text-white');
                    registerTab.classList.remove('text-gray-700');
                    loginTab.classList.remove('bg-blue-600', 'text-white');
                    loginTab.classList.add('text-gray-700');
                    
                    mainTitle.textContent = 'Inscription';
                    mainSubtitle.textContent = 'Créez votre compte personnel';
                    submitBtn.innerHTML = '<i class="fas fa-user-plus mr-2"></i>S\'inscrire';
                    
                    // Afficher les champs spécifiques à l'inscription
                    usernameField.classList.remove('hidden');
                    confirmPasswordField.classList.remove('hidden');
                    forgotPasswordLink.classList.add('hidden');
                    registerInfo.classList.remove('hidden');
                    
                    // Ajouter les attributs required
                    usernameInput.setAttribute('required', 'required');
                    confirmPasswordInput.setAttribute('required', 'required');
                }
            }

            // Fonction pour changer le type d'utilisateur
            function changeUserType(userType) {
                currentUserType = userType;
                userTypeInput.value = userType;
                
                const config = userConfigs[userType];
                if (config) {
                    identifierLabel.textContent = config.label;
                    identifierInput.placeholder = config.placeholder;
                    identifierInput.type = config.type;
                }
                
                // Mise à jour des onglets utilisateur
                tabs.forEach(tab => {
                    if (tab.getAttribute('data-tab') === userType) {
                        tab.classList.add('bg-blue-600', 'text-white');
                        tab.classList.remove('text-gray-700');
                    } else {
                        tab.classList.remove('bg-blue-600', 'text-white');
                        tab.classList.add('text-gray-700');
                    }
                });
            }

            // Gestion des onglets d'action
            loginTab.addEventListener('click', () => toggleAction('login'));
            registerTab.addEventListener('click', () => toggleAction('register'));

            // Gestion des onglets utilisateur
            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    const userType = tab.getAttribute('data-tab');
                    changeUserType(userType);
                });
            });

            // Bouton "Première fois" = basculer vers inscription
            firstTimeBtn.addEventListener('click', () => {
                toggleAction('register');
            });

            // Gestion de l'affichage/masquage du mot de passe
            function setupPasswordToggle(toggleId, passwordId) {
                const toggle = document.getElementById(toggleId);
                const password = document.getElementById(passwordId);
                
                toggle.addEventListener('click', () => {
                    const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                    password.setAttribute('type', type);
                    const icon = toggle.querySelector('i');
                    icon.classList.toggle('fa-eye');
                    icon.classList.toggle('fa-eye-slash');
                });
            }

            setupPasswordToggle('toggle-password', 'password');
            setupPasswordToggle('toggle-confirm-password', 'confirm-password');

            // Validation du formulaire d'inscription
            document.getElementById('authForm').addEventListener('submit', (e) => {
                if (currentAction === 'register') {
                    const password = passwordInput.value;
                    const confirmPassword = confirmPasswordInput.value;
                    const username = usernameInput.value;
                    const identifier = identifierInput.value;
                    
                    // Validation du nom d'utilisateur
                    if (username.length < 3) {
                        e.preventDefault();
                        showAlert('Le nom d\'utilisateur doit contenir au moins 3 caractères.', 'error');
                        return;
                    }
                    
                    // Validation de l'identifiant selon le type
                    if (currentUserType === 'eleve' && !identifier.match(/^ELEVE\d{3,}$/i)) {
                        e.preventDefault();
                        showAlert('Le numéro d\'étudiant doit suivre le format ELEVE001.', 'error');
                        return;
                    }
                    
                    if (currentUserType === 'parent' && !identifier.includes('@')) {
                        e.preventDefault();
                        showAlert('Veuillez saisir une adresse email valide pour le parent.', 'error');
                        return;
                    }
                    
                    if ((currentUserType === 'enseignant' || currentUserType === 'admin') && !identifier.includes('@')) {
                        e.preventDefault();
                        showAlert('Veuillez saisir une adresse email valide.', 'error');
                        return;
                    }
                    
                    // Validation du mot de passe
                    if (password.length < 6) {
                        e.preventDefault();
                        showAlert('Le mot de passe doit contenir au moins 6 caractères.', 'error');
                        return;
                    }
                    
                    if (password !== confirmPassword) {
                        e.preventDefault();
                        showAlert('Les mots de passe ne correspondent pas.', 'error');
                        return;
                    }
                    
                    // Afficher un indicateur de chargement
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Création du compte...';
                    submitBtn.disabled = true;
                }
                
                if (currentAction === 'login') {
                    // Indicateur de chargement pour la connexion
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Connexion...';
                    submitBtn.disabled = true;
                }
            });

            // Fonction pour afficher les alertes
            function showAlert(message, type) {
                const alertDiv = document.getElementById('alert-message');
                const alertIcon = document.getElementById('alert-icon');
                const alertText = document.getElementById('alert-text');
                
                alertText.textContent = message;
                
                if (type === 'error') {
                    alertDiv.className = 'p-4 text-sm rounded-lg border bg-red-100 text-red-700 border-red-300';
                    alertIcon.className = 'fas fa-exclamation-triangle text-red-600 mr-2';
                } else {
                    alertDiv.className = 'p-4 text-sm rounded-lg border bg-green-100 text-green-700 border-green-300';
                    alertIcon.className = 'fas fa-check-circle text-green-600 mr-2';
                }
                
                alertDiv.classList.remove('hidden');
                
                // Masquer l'alerte après 5 secondes
                setTimeout(() => {
                    alertDiv.classList.add('hidden');
                }, 5000);
            }

            // Gestion du modal mot de passe oublié
            const forgotPasswordBtn = document.getElementById('forgot-password');
            const forgotPasswordModal = document.getElementById('forgot-password-modal');
            const closeModal = document.getElementById('close-modal');
            const cancelReset = document.getElementById('cancel-reset');

            if (forgotPasswordBtn) {
                forgotPasswordBtn.addEventListener('click', () => {
                    forgotPasswordModal.classList.remove('hidden');
                });
            }

            [closeModal, cancelReset].forEach(btn => {
                if (btn) {
                    btn.addEventListener('click', () => {
                        forgotPasswordModal.classList.add('hidden');
                    });
                }
            });

            // Fermer le modal en cliquant sur l'arrière-plan
            if (forgotPasswordModal) {
                forgotPasswordModal.addEventListener('click', (e) => {
                    if (e.target === forgotPasswordModal) {
                        forgotPasswordModal.classList.add('hidden');
                    }
                });
            }

            // Initialisation
            toggleAction('login');
            changeUserType('admin');
        });
    </script>
</body>
</html>