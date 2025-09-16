<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Si l'utilisateur est déjà connecté, rediriger vers son espace
if (estConnecte()) {
    $userType = $_SESSION['type_utilisateur'];
    switch ($userType) {
        case 'eleve':
            header('Location: espace-eleves.php');
            break;
        case 'parent':
            header('Location: espace-parents.php');
            break;
        case 'enseignant':
            header('Location: espace-enseignants.php');
            break;
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        default:
            header('Location: index.php');
    }
    exit;
}

// Variables pour l'affichage
$page = 'login';
$pageTitle = 'Connexion - Cours Secondaire Elites Divo';
$message = '';
$messageClass = '';

// Page de redirection après connexion
$redirect = $_GET['redirect'] ?? '';

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Récupération et validation des données
        $userType = sanitizeInput($_POST['userType'] ?? '', 'string');
        $identifier = sanitizeInput($_POST['identifier'] ?? '', 'string');
        $password = $_POST['password'] ?? '';
        
        // Validation des champs
        if (empty($identifier) || empty($password)) {
            throw new Exception("Veuillez remplir tous les champs.");
        }
        
        if (!in_array($userType, ['eleves', 'parents', 'enseignants', 'admin'])) {
            throw new Exception("Type d'utilisateur invalide.");
        }
        
        // Vérification du rate limiting
        if (!checkRateLimit($identifier . '_' . $_SERVER['REMOTE_ADDR'], 5, 900)) {
            logSecurityEvent('rate_limit_exceeded', "Tentatives multiples pour: $identifier", 'warning');
            throw new Exception("Trop de tentatives de connexion. Veuillez patienter 15 minutes.");
        }
        
        // Vérification si l'IP est bloquée
        if (isIPBlocked($_SERVER['REMOTE_ADDR'])) {
            logSecurityEvent('blocked_ip_attempt', "IP bloquée: " . $_SERVER['REMOTE_ADDR'], 'warning');
            throw new Exception("Votre adresse IP est temporairement bloquée.");
        }
        
        // Détection d'injections
        if (detectSQLInjection($identifier) || detectXSS($identifier)) {
            logSecurityEvent('injection_attempt', "Tentative d'injection: $identifier", 'critical');
            blockMaliciousIP($_SERVER['REMOTE_ADDR'], 'Tentative d\'injection SQL/XSS');
            throw new Exception("Caractères non autorisés détectés.");
        }
        
        // Connexion à la base de données
        $pdo = getDatabase();
        
        // Configuration des tables et colonnes selon le type d'utilisateur
        $config = [
            'eleves' => [
                'table' => 'eleves',
                'join_table' => 'utilisateurs',
                'join_condition' => 'eleves.user_id = utilisateurs.id',
                'identifier_column' => 'eleves.numero_etudiant',
                'redirect' => 'espace-eleves.php',
                'session_type' => 'eleve'
            ],
            'parents' => [
                'table' => 'parents',
                'join_table' => 'utilisateurs',
                'join_condition' => 'parents.user_id = utilisateurs.id',
                'identifier_column' => 'parents.numero_parent',
                'redirect' => 'espace-parents.php',
                'session_type' => 'parent'
            ],
            'enseignants' => [
                'table' => 'enseignants',
                'join_table' => 'utilisateurs',
                'join_condition' => 'enseignants.user_id = utilisateurs.id',
                'identifier_column' => 'utilisateurs.email',
                'redirect' => 'espace-enseignants.php',
                'session_type' => 'enseignant'
            ],
            'admin' => [
                'table' => 'utilisateurs',
                'join_table' => null,
                'join_condition' => null,
                'identifier_column' => 'utilisateurs.email',
                'redirect' => 'admin/dashboard.php',
                'session_type' => 'admin'
            ]
        ];
        
        if (!isset($config[$userType])) {
            throw new Exception("Configuration non trouvée pour ce type d'utilisateur.");
        }
        
        $userConfig = $config[$userType];
        
        // Construction de la requête SQL
        if ($userConfig['join_table']) {
            $sql = "SELECT utilisateurs.*, {$userConfig['table']}.id as profile_id 
                    FROM {$userConfig['table']} 
                    JOIN {$userConfig['join_table']} ON {$userConfig['join_condition']}
                    WHERE {$userConfig['identifier_column']} = ? 
                    AND utilisateurs.statut = 'actif'";
        } else {
            $sql = "SELECT * FROM {$userConfig['table']} 
                    WHERE {$userConfig['identifier_column']} = ? 
                    AND statut = 'actif'
                    AND type_utilisateur = 'admin'";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$identifier]);
        $user = $stmt->fetch();
        
        if (!$user) {
            // Log de la tentative échouée
            logSecurityEvent('login_failed', "Utilisateur non trouvé: $identifier ($userType)", 'warning');
            throw new Exception("Identifiant incorrect ou compte inactif.");
        }
        
        // Vérification du mot de passe
        if (!verifyPassword($password, $user['password_hash'])) {
            // Log de la tentative échouée
            logSecurityEvent('login_failed', "Mot de passe incorrect pour: $identifier", 'warning');
            throw new Exception("Mot de passe incorrect.");
        }
        
        // Vérifier si le compte n'est pas verrouillé
        if ($user['statut'] === 'verrouille') {
            logSecurityEvent('locked_account_attempt', "Tentative sur compte verrouillé: $identifier", 'warning');
            throw new Exception("Votre compte est temporairement verrouillé. Contactez l'administration.");
        }
        
        // Connexion réussie - Créer la session
        $_SESSION['loggedin'] = true;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['type_utilisateur'] = $userConfig['session_type'];
        $_SESSION['username'] = $user['username'] ?? $user['email'];
        $_SESSION['nom_complet'] = $user['nom_complet'] ?? ($user['prenoms'] . ' ' . $user['nom']);
        $_SESSION['derniere_activite'] = time();
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Stocker l'ID du profil si nécessaire
        if (isset($user['profile_id'])) {
            $_SESSION['profile_id'] = $user['profile_id'];
        }
        
        // Générer un nouveau token CSRF
        generateCSRFToken();
        
        // Mettre à jour la dernière connexion
        $updateStmt = $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?");
        $updateStmt->execute([$user['id']]);
        
        // Log de la connexion réussie
        logSecurityEvent('login_success', "Connexion réussie: $identifier ($userType)", 'info');
        
        // Nettoyer les anciennes sessions
        cleanExpiredSessions();
        
        // Message de succès
        afficherMessage('success', 'Connexion réussie ! Redirection en cours...');
        
        // Redirection
        $redirectUrl = $redirect ? $redirect : $userConfig['redirect'];
        header("refresh:1;url=" . $redirectUrl);
        
        $message = "Connexion réussie ! Redirection en cours...";
        $messageClass = "bg-green-100 text-green-700 border-green-300";
        
    } catch (Exception $e) {
        error_log("Erreur de connexion : " . $e->getMessage());
        $message = $e->getMessage();
        $messageClass = "bg-red-100 text-red-700 border-red-300";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitizeInput($pageTitle, 'string') ?></title>
    <meta name="description" content="Connexion sécurisée à votre espace personnel - Cours Secondaire Elites Divo">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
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

    <!-- ===================== -->
    <!-- Page de connexion moderne -->
    <!-- ===================== -->
    <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-50 to-blue-100 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        
        <!-- En-tête -->
        <div class="text-center">
        <img src="assets/images/logo.png" alt="Logo CSED" class="mx-auto h-16 w-auto" onerror="this.style.display='none'">
        <h2 class="mt-6 text-3xl font-extrabold text-gray-900">Connexion</h2>
        <p class="mt-2 text-sm text-gray-600">Accédez à votre espace personnel</p>
        </div>

        <!-- Messages d'alerte -->
        <?php if (!empty($message)): ?>
        <div id="php-message" class="p-4 text-sm rounded-lg border <?= $messageClass ?>" role="alert">
            <div class="flex items-center">
            <i class="fas <?= strpos($messageClass, 'green') !== false ? 'fa-check-circle text-green-600' : 'fa-exclamation-triangle text-red-600' ?> mr-2"></i>
            <?= sanitizeInput($message, 'string') ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Carte formulaire -->
        <div class="bg-white rounded-2xl shadow-lg p-8 space-y-6">
        
        <!-- Onglets utilisateur -->
        <div class="grid grid-cols-4 gap-2 bg-gray-100 p-1 rounded-xl">
            <button class="user-tab flex flex-col items-center py-3 rounded-lg transition-colors active" data-tab="admin">
            <i class="fas fa-user-shield text-blue-600 text-lg mb-1"></i>
            <span class="text-xs font-medium">Admin</span>
            </button>
            <button class="user-tab flex flex-col items-center py-3 rounded-lg transition-colors" data-tab="enseignants">
            <i class="fas fa-chalkboard-teacher text-green-600 text-lg mb-1"></i>
            <span class="text-xs font-medium">Enseignants</span>
            </button>
            <button class="user-tab flex flex-col items-center py-3 rounded-lg transition-colors" data-tab="eleves">
            <i class="fas fa-user-graduate text-purple-600 text-lg mb-1"></i>
            <span class="text-xs font-medium">Élèves</span>
            </button>
            <button class="user-tab flex flex-col items-center py-3 rounded-lg transition-colors" data-tab="parents">
            <i class="fas fa-users text-pink-600 text-lg mb-1"></i>
            <span class="text-xs font-medium">Parents</span>
            </button>
        </div>

        <!-- Formulaire -->
        <form id="loginForm" method="POST" action="login.php" class="space-y-5">
            <input type="hidden" id="userType" name="userType" value="admin">

            <div>
            <label id="identifierLabel" for="identifier" class="block text-sm font-semibold text-gray-700">Email administrateur</label>
            <input type="text" id="identifier" name="identifier" placeholder="Ex: admin@cselitesdivo.ci" required
                class="mt-2 block w-full rounded-lg border border-gray-300 shadow-sm px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-400 transition sm:text-sm">
            </div>

            <div>
            <label for="password" class="block text-sm font-semibold text-gray-700">Mot de passe</label>
            <input type="password" id="password" name="password" placeholder="Votre mot de passe" required
                class="mt-2 block w-full rounded-lg border border-gray-300 shadow-sm px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-400 transition sm:text-sm">
            </div>

            <button type="submit"
            class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg font-semibold shadow-md hover:bg-blue-700 transition">
            Se connecter
            </button>
        </form>

        <!-- Lien mot de passe oublié -->
        <div class="text-center">
            <button id="forgot-password" class="text-sm text-blue-600 hover:underline">Mot de passe oublié ?</button>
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
            <button type="button" class="w-full inline-flex justify-center py-2 px-4 border border-gray-200 rounded-lg bg-white text-sm font-medium text-gray-600 hover:bg-gray-50">
            <i class="fas fa-user-plus mr-2"></i> Première connexion
            </button>
            <button type="button" class="w-full inline-flex justify-center py-2 px-4 border border-gray-200 rounded-lg bg-white text-sm font-medium text-gray-600 hover:bg-gray-50">
            <i class="fas fa-question-circle mr-2"></i> Aide
            </button>
        </div>
        </div>

        <!-- Comptes de test -->
        <?php if (defined('DEVELOPMENT_MODE')): ?>
        <div id="test-accounts" class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-md">
        <h4 class="text-sm font-medium text-yellow-800 mb-2">
            <i class="fas fa-info-circle mr-2"></i>Comptes de démonstration
        </h4>
        <div class="text-xs text-yellow-700 space-y-1">
            <div><strong>Élève:</strong> ELEVE001 / password123</div>
            <div><strong>Parent:</strong> PARENT001 / password123</div>
            <div><strong>Enseignant:</strong> prof@cselitesdivo.ci / password123</div>
            <div><strong>Administration:</strong> admin@cselitesdivo.ci / password123</div>
        </div>
        </div>
        <?php endif; ?>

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
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Type de compte
                        </label>
                        <select id="reset-user-type" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="eleves">Élève</option>
                            <option value="parents">Parent</option>
                            <option value="enseignants">Enseignant</option>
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
        const tabs = document.querySelectorAll(".user-tab");
        const userTypeInput = document.getElementById("userType");
        const identifierLabel = document.getElementById("identifierLabel");
        const identifierInput = document.getElementById("identifier");

        tabs.forEach(tab => {
            tab.addEventListener("click", () => {
                // Retirer l'état actif des autres onglets
                tabs.forEach(t => t.classList.remove("bg-blue-600", "text-white"));
                tabs.forEach(t => t.classList.add("bg-gray-100", "text-gray-700"));

                // Activer l'onglet cliqué
                tab.classList.add("bg-blue-600", "text-white");
                tab.classList.remove("bg-gray-100", "text-gray-700");

                // Mise à jour du type utilisateur
                const userType = tab.getAttribute("data-tab");
                userTypeInput.value = userType;

                // Adapter le label et le placeholder
                switch(userType) {
                    case "eleves":
                        identifierLabel.textContent = "Numéro d'étudiant";
                        identifierInput.placeholder = "Ex: ELEVE001";
                        break;
                    case "parents":
                        identifierLabel.textContent = "Numéro de parent";
                        identifierInput.placeholder = "Ex: PARENT001";
                        break;
                    case "enseignants":
                        identifierLabel.textContent = "Email";
                        identifierInput.placeholder = "Ex: prof@cselitesdivo.ci";
                        break;
                    case "admin":
                        identifierLabel.textContent = "Email administrateur";
                        identifierInput.placeholder = "Ex: admin@cselitesdivo.ci";
                        break;
                }
            });
        });
    });
</script>
</body>
</html>