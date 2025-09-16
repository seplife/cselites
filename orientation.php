<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Variables pour la page
$page = 'orientation';
$pageTitle = 'Orientation Scolaire et Professionnelle - Cours Secondaire Elites Divo';

try {
    $pdo = getDatabase();
    
    // Récupération des filières disponibles
    $stmt = $pdo->query("
        SELECT f.*, COUNT(m.id) as nb_metiers
        FROM filieres f
        LEFT JOIN metiers_filieres mf ON f.id = mf.filiere_id
        LEFT JOIN metiers m ON mf.metier_id = m.id
        WHERE f.statut = 'active'
        GROUP BY f.id
        ORDER BY f.ordre ASC, f.nom ASC
    ");
    $filieres = $stmt->fetchAll();
    
    // Récupération des établissements supérieurs partenaires
    $stmt = $pdo->query("
        SELECT e.*
        FROM etablissements_sup e
        WHERE e.statut = 'actif'
        ORDER BY e.type, e.nom
    ");
    $etablissements = $stmt->fetchAll();
    
    // Récupération des témoignages d'anciens élèves
    $stmt = $pdo->query("
        SELECT t.*, a.nom, a.prenoms, a.promotion
        FROM témoignages t
        JOIN anciens_eleves a ON t.ancien_eleve_id = a.id
        WHERE t.statut = 'publie' AND t.type = 'orientation'
        ORDER BY t.date_creation DESC
        LIMIT 6
    ");
    $temoignages = $stmt->fetchAll();
    
    // Récupération des rendez-vous d'orientation disponibles
    $stmt = $pdo->query("
        SELECT r.*
        FROM rdv_orientation r
        WHERE r.date_rdv >= CURDATE() AND r.places_disponibles > 0
        ORDER BY r.date_rdv ASC
        LIMIT 10
    ");
    $rdv_disponibles = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Erreur page orientation : " . $e->getMessage());
    $filieres = [];
    $etablissements = [];
    $temoignages = [];
    $rdv_disponibles = [];
}

// Traitement du formulaire de prise de rendez-vous
$message = '';
$messageClass = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['rdv_form'])) {
    try {
        // Vérification du rate limiting
        if (!checkRateLimit('rdv_orientation_' . $_SERVER['REMOTE_ADDR'], 2, 3600)) {
            throw new Exception("Trop de demandes de rendez-vous. Veuillez patienter avant de faire une nouvelle demande.");
        }
        
        $nom = sanitizeInput($_POST['nom'] ?? '', 'string');
        $prenoms = sanitizeInput($_POST['prenoms'] ?? '', 'string');
        $email = sanitizeInput($_POST['email'] ?? '', 'email');
        $telephone = sanitizeInput($_POST['telephone'] ?? '', 'string');
        $classe = sanitizeInput($_POST['classe'] ?? '', 'string');
        $type_rdv = sanitizeInput($_POST['type_rdv'] ?? '', 'string');
        $message_rdv = sanitizeInput($_POST['message'] ?? '', 'string');
        
        // Validation
        if (empty($nom) || empty($prenoms) || empty($email) || empty($telephone) || empty($classe)) {
            throw new Exception("Tous les champs obligatoires doivent être remplis.");
        }
        
        if (!isValidEmail($email)) {
            throw new Exception("Adresse email invalide.");
        }
        
        // Enregistrement de la demande
        $stmt = $pdo->prepare("
            INSERT INTO demandes_rdv_orientation (nom, prenoms, email, telephone, classe, type_rdv, message, date_demande, statut)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 'en_attente')
        ");
        
        $stmt->execute([$nom, $prenoms, $email, $telephone, $classe, $type_rdv, $message_rdv]);
        
        $message = "Votre demande de rendez-vous a été envoyée avec succès ! Nous vous contacterons rapidement.";
        $messageClass = "bg-green-100 text-green-700 border-green-300";
        
        // Log de l'action
        logSecurityEvent('rdv_orientation_demande', "Demande RDV orientation: $email", 'info');
        
    } catch (Exception $e) {
        error_log("Erreur demande RDV orientation : " . $e->getMessage());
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
    <meta name="description" content="Service d'orientation scolaire et professionnelle du Cours Secondaire Elites Divo - Découvrez les filières, métiers et formations disponibles">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
</head>
<body class="font-inter bg-gray-50">
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="bg-gradient-to-r from-indigo-600 to-indigo-800 text-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-4">Orientation Scolaire</h1>
                <p class="text-xl text-indigo-100 max-w-3xl mx-auto">
                    Construisons ensemble votre projet d'avenir avec un accompagnement personnalisé
                </p>
            </div>
        </div>
    </section>

    <!-- Messages d'alerte -->
    <?php if (!empty($message)): ?>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8">
        <div class="p-4 rounded-lg border <?= $messageClass ?>" role="alert">
            <div class="flex items-center">
                <i class="fas <?= strpos($messageClass, 'green') !== false ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mr-2"></i>
                <?= sanitizeInput($message, 'string') ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Navigation des sections -->
    <div class="bg-white shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex space-x-8 overflow-x-auto py-4">
                <a href="#test-orientation" class="nav-link whitespace-nowrap text-gray-600 hover:text-indigo-600 transition-colors font-medium">
                    <i class="fas fa-compass mr-2"></i>Test d'orientation
                </a>
                <a href="#filieres" class="nav-link whitespace-nowrap text-gray-600 hover:text-indigo-600 transition-colors font-medium">
                    <i class="fas fa-road mr-2"></i>Filières
                </a>
                <a href="#metiers" class="nav-link whitespace-nowrap text-gray-600 hover:text-indigo-600 transition-colors font-medium">
                    <i class="fas fa-briefcase mr-2"></i>Métiers
                </a>
                <a href="#formations" class="nav-link whitespace-nowrap text-gray-600 hover:text-indigo-600 transition-colors font-medium">
                    <i class="fas fa-graduation-cap mr-2"></i>Formations supérieures
                </a>
                <a href="#temoignages" class="nav-link whitespace-nowrap text-gray-600 hover:text-indigo-600 transition-colors font-medium">
                    <i class="fas fa-comments mr-2"></i>Témoignages
                </a>
                <a href="#rdv" class="nav-link whitespace-nowrap text-gray-600 hover:text-indigo-600 transition-colors font-medium">
                    <i class="fas fa-calendar mr-2"></i>Prendre RDV
                </a>
            </nav>
        </div>
    </div>

    <!-- Contenu principal -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        
        <!-- Section Test d'orientation -->
        <section id="test-orientation" class="mb-16">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Découvrez votre voie</h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Réalisez notre test d'orientation pour identifier vos centres d'intérêts et les filières qui vous correspondent
                </p>
            </div>

            <div class="bg-gradient-to-br from-indigo-500 to-purple-600 rounded-2xl p-8 text-white text-center">
                <div class="max-w-2xl mx-auto">
                    <i class="fas fa-compass text-6xl mb-6 opacity-80"></i>
                    <h3 class="text-2xl font-bold mb-4">Test d'orientation gratuit</h3>
                    <p class="text-indigo-100 mb-6">
                        Un questionnaire de 30 questions pour évaluer vos aptitudes, vos goûts et identifier les formations qui vous correspondent le mieux.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4 justify-center">
                        <button onclick="startOrientationTest()" class="bg-white text-indigo-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors">
                            <i class="fas fa-play mr-2"></i>Commencer le test
                        </button>
                        <button onclick="downloadTestPDF()" class="bg-indigo-700 text-white px-6 py-3 rounded-lg font-semibold hover:bg-indigo-800 transition-colors">
                            <i class="fas fa-download mr-2"></i>Version PDF
                        </button>
                    </div>
                    <p class="text-sm text-indigo-200 mt-4">
                        <i class="fas fa-clock mr-1"></i>Durée : 15-20 minutes
                    </p>
                </div>
            </div>
        </section>

        <!-- Section Filières -->
        <section id="filieres" class="mb-16">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Nos Filières</h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Découvrez les différentes filières proposées et les débouchés qu'elles offrent
                </p>
            </div>

            <?php if (!empty($filieres)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($filieres as $filiere): ?>
                <div class="bg-white rounded-lg shadow-sm p-6 hover:shadow-md transition-shadow">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-lg flex items-center justify-center text-white text-xl">
                            <i class="<?= $filiere['icone'] ?: 'fas fa-graduation-cap' ?>"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 ml-4"><?= sanitizeInput($filiere['nom'], 'string') ?></h3>
                    </div>
                    
                    <p class="text-gray-600 mb-4"><?= sanitizeInput($filiere['description'], 'string') ?></p>
                    
                    <div class="space-y-2 text-sm text-gray-500 mb-4">
                        <div class="flex items-center">
                            <i class="fas fa-clock mr-2"></i>
                            Durée : <?= sanitizeInput($filiere['duree'], 'string') ?>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-briefcase mr-2"></i>
                            <?= $filiere['nb_metiers'] ?> métier(s) possible(s)
                        </div>
                        <?php if ($filiere['niveau_requis']): ?>
                        <div class="flex items-center">
                            <i class="fas fa-level-up-alt mr-2"></i>
                            Niveau requis : <?= sanitizeInput($filiere['niveau_requis'], 'string') ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <button onclick="showFiliereDetails(<?= $filiere['id'] ?>)" 
                            class="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition-colors">
                        En savoir plus
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <!-- Filières par défaut -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center text-white text-xl">
                            <i class="fas fa-calculator"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 ml-4">Série C</h3>
                    </div>
                    <p class="text-gray-600 mb-4">Mathématiques et Sciences Physiques - Pour les esprits logiques et analytiques</p>
                    <div class="space-y-2 text-sm text-gray-500 mb-4">
                        <div class="flex items-center">
                            <i class="fas fa-briefcase mr-2"></i>
                            Ingénieur, Médecin, Architecte, Informaticien
                        </div>
                    </div>
                    <button class="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition-colors">
                        En savoir plus
                    </button>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-green-600 rounded-lg flex items-center justify-center text-white text-xl">
                            <i class="fas fa-flask"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 ml-4">Série D</h3>
                    </div>
                    <p class="text-gray-600 mb-4">Sciences Naturelles et Biologiques - Pour les passionnés du vivant</p>
                    <div class="space-y-2 text-sm text-gray-500 mb-4">
                        <div class="flex items-center">
                            <i class="fas fa-briefcase mr-2"></i>
                            Médecin, Biologiste, Pharmacien, Vétérinaire
                        </div>
                    </div>
                    <button class="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition-colors">
                        En savoir plus
                    </button>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg flex items-center justify-center text-white text-xl">
                            <i class="fas fa-book"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 ml-4">Série A</h3>
                    </div>
                    <p class="text-gray-600 mb-4">Lettres et Sciences Humaines - Pour les amoureux des langues et de la culture</p>
                    <div class="space-y-2 text-sm text-gray-500 mb-4">
                        <div class="flex items-center">
                            <i class="fas fa-briefcase mr-2"></i>
                            Professeur, Journaliste, Avocat, Diplomate
                        </div>
                    </div>
                    <button class="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition-colors">
                        En savoir plus
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </section>

        <!-- Section Métiers -->
        <section id="metiers" class="mb-16">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Explorer les Métiers</h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Découvrez une large gamme de métiers et professions avec leurs exigences et perspectives
                </p>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-8">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <!-- Catégories de métiers -->
                    <div class="md:col-span-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Domaines</h3>
                        <div class="space-y-2">
                            <button class="metier-category w-full text-left px-3 py-2 rounded-lg bg-indigo-100 text-indigo-700" data-category="sante">
                                <i class="fas fa-heartbeat mr-2"></i>Santé
                            </button>
                            <button class="metier-category w-full text-left px-3 py-2 rounded-lg text-gray-600 hover:bg-gray-100" data-category="ingenierie">
                                <i class="fas fa-cogs mr-2"></i>Ingénierie
                            </button>
                            <button class="metier-category w-full text-left px-3 py-2 rounded-lg text-gray-600 hover:bg-gray-100" data-category="education">
                                <i class="fas fa-chalkboard-teacher mr-2"></i>Éducation
                            </button>
                            <button class="metier-category w-full text-left px-3 py-2 rounded-lg text-gray-600 hover:bg-gray-100" data-category="commerce">
                                <i class="fas fa-chart-line mr-2"></i>Commerce
                            </button>
                            <button class="metier-category w-full text-left px-3 py-2 rounded-lg text-gray-600 hover:bg-gray-100" data-category="art">
                                <i class="fas fa-palette mr-2"></i>Arts & Culture
                            </button>
                            <button class="metier-category w-full text-left px-3 py-2 rounded-lg text-gray-600 hover:bg-gray-100" data-category="droit">
                                <i class="fas fa-balance-scale mr-2"></i>Droit
                            </button>
                        </div>
                    </div>

                    <!-- Liste des métiers -->
                    <div class="md:col-span-3">
                        <div id="metiers-content">
                            <h4 class="text-lg font-semibold text-gray-900 mb-4">Métiers de la Santé</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <h5 class="font-semibold text-gray-900">Médecin</h5>
                                    <p class="text-sm text-gray-600 mb-2">Diagnostiquer et traiter les maladies</p>
                                    <div class="text-xs text-gray-500">
                                        <span class="inline-block bg-blue-100 text-blue-800 px-2 py-1 rounded mr-1">Bac+8</span>
                                        <span class="inline-block bg-green-100 text-green-800 px-2 py-1 rounded">Série C/D</span>
                                    </div>
                                </div>
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <h5 class="font-semibold text-gray-900">Infirmier</h5>
                                    <p class="text-sm text-gray-600 mb-2">Soins aux patients et assistance médicale</p>
                                    <div class="text-xs text-gray-500">
                                        <span class="inline-block bg-blue-100 text-blue-800 px-2 py-1 rounded mr-1">Bac+3</span>
                                        <span class="inline-block bg-green-100 text-green-800 px-2 py-1 rounded">Série D</span>
                                    </div>
                                </div>
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <h5 class="font-semibold text-gray-900">Pharmacien</h5>
                                    <p class="text-sm text-gray-600 mb-2">Préparation et délivrance de médicaments</p>
                                    <div class="text-xs text-gray-500">
                                        <span class="inline-block bg-blue-100 text-blue-800 px-2 py-1 rounded mr-1">Bac+6</span>
                                        <span class="inline-block bg-green-100 text-green-800 px-2 py-1 rounded">Série C/D</span>
                                    </div>
                                </div>
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <h5 class="font-semibold text-gray-900">Dentiste</h5>
                                    <p class="text-sm text-gray-600 mb-2">Soins dentaires et bucco-dentaires</p>
                                    <div class="text-xs text-gray-500">
                                        <span class="inline-block bg-blue-100 text-blue-800 px-2 py-1 rounded mr-1">Bac+6</span>
                                        <span class="inline-block bg-green-100 text-green-800 px-2 py-1 rounded">Série C/D</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section Formations supérieures -->
        <section id="formations" class="mb-16">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Formations Supérieures</h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Découvrez nos établissements partenaires et les opportunités de poursuite d'études
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Universités -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center text-white">
                            <i class="fas fa-university"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 ml-4">Universités</h3>
                    </div>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><i class="fas fa-graduation-cap mr-2 text-blue-500"></i>Université Félix Houphouët-Boigny</li>
                        <li><i class="fas fa-graduation-cap mr-2 text-blue-500"></i>Université Alassane Ouattara</li>
                        <li><i class="fas fa-graduation-cap mr-2 text-blue-500"></i>Université Jean Lorougnon Guédé</li>
                    </ul>
                </div>

                <!-- Grandes Écoles -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg flex items-center justify-center text-white">
                            <i class="fas fa-building"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 ml-4">Grandes Écoles</h3>
                    </div>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><i class="fas fa-cogs mr-2 text-purple-500"></i>École Supérieure des Mines</li>
                        <li><i class="fas fa-laptop-code mr-2 text-purple-500"></i>École Supérieure d'Informatique</li>
                        <li><i class="fas fa-chart-line mr-2 text-purple-500"></i>École de Commerce</li>
                    </ul>
                </div>

                <!-- Formations Professionnelles -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-green-600 rounded-lg flex items-center justify-center text-white">
                            <i class="fas fa-tools"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 ml-4">Formations Pro</h3>
                    </div>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><i class="fas fa-wrench mr-2 text-green-500"></i>BTS Industriels</li>
                        <li><i class="fas fa-briefcase mr-2 text-green-500"></i>BTS Tertiaires</li>
                        <li><i class="fas fa-certificate mr-2 text-green-500"></i>Licences Professionnelles</li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Section Témoignages -->
        <section id="temoignages" class="mb-16">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Ils ont réussi</h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Découvrez les parcours inspirants de nos anciens élèves
                </p>
            </div>

            <?php if (!empty($temoignages)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($temoignages as $temoignage): ?>
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-full flex items-center justify-center text-white font-bold">
                            <?= strtoupper(substr($temoignage['prenoms'], 0, 1) . substr($temoignage['nom'], 0, 1)) ?>
                        </div>
                        <div class="ml-4">
                            <h4 class="font-semibold text-gray-900"><?= sanitizeInput($temoignage['prenoms'] . ' ' . $temoignage['nom'], 'string') ?></h4>
                            <p class="text-sm text-gray-500">Promotion <?= $temoignage['promotion'] ?></p>
                        </div>
                    </div>
                    <blockquote class="text-gray-600 italic mb-4">
                        "<?= sanitizeInput($temoignage['contenu'], 'string') ?>"
                    </blockquote>
                    <div class="text-sm text-indigo-600 font-medium">
                        <?= sanitizeInput($temoignage['parcours_actuel'], 'string') ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <!-- Témoignages par défaut -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-full flex items-center justify-center text-white font-bold">
                            AK
                        </div>
                        <div class="ml-4">
                            <h4 class="font-semibold text-gray-900">Aya KOUASSI</h4>
                            <p class="text-sm text-gray-500">Promotion 2020</p>
                        </div>
                    </div>
                    <blockquote class="text-gray-600 italic mb-4">
                        "L'accompagnement personnalisé m'a permis de découvrir ma passion pour la médecine. Aujourd'hui, je suis en 3ème année de médecine."
                    </blockquote>
                    <div class="text-sm text-indigo-600 font-medium">
                        Étudiante en Médecine - Université FHB
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-full flex items-center justify-center text-white font-bold">
                            KT
                        </div>
                        <div class="ml-4">
                            <h4 class="font-semibold text-gray-900">Kofi TRAORE</h4>
                            <p class="text-sm text-gray-500">Promotion 2019</p>
                        </div>
                    </div>
                    <blockquote class="text-gray-600 italic mb-4">
                        "Grâce aux conseils d'orientation, j'ai choisi l'informatique. Je travaille maintenant comme développeur dans une startup."
                    </blockquote>
                    <div class="text-sm text-indigo-600 font-medium">
                        Développeur Full-Stack - Tech Company
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-full flex items-center justify-center text-white font-bold">
                            SF
                        </div>
                        <div class="ml-4">
                            <h4 class="font-semibold text-gray-900">Salimata FOFANA</h4>
                            <p class="text-sm text-gray-500">Promotion 2021</p>
                        </div>
                    </div>
                    <blockquote class="text-gray-600 italic mb-4">
                        "L'orientation m'a aidée à comprendre que je pouvais allier créativité et business. Je suis maintenant en école de commerce."
                    </blockquote>
                    <div class="text-sm text-indigo-600 font-medium">
                        Étudiante en Marketing - École de Commerce
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </section>

        <!-- Section Prise de rendez-vous -->
        <section id="rdv" class="mb-16">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Prendre Rendez-vous</h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Bénéficiez d'un entretien personnalisé avec notre conseiller d'orientation
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
                <!-- Formulaire de prise de RDV -->
                <div class="bg-white rounded-lg shadow-sm p-8">
                    <h3 class="text-xl font-semibold text-gray-900 mb-6">Demander un rendez-vous</h3>
                    
                    <form method="POST" action="orientation.php" class="space-y-6">
                        <input type="hidden" name="rdv_form" value="1">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="nom" class="block text-sm font-medium text-gray-700 mb-2">Nom *</label>
                                <input type="text" id="nom" name="nom" required maxlength="100"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="Votre nom">
                            </div>
                            <div>
                                <label for="prenoms" class="block text-sm font-medium text-gray-700 mb-2">Prénoms *</label>
                                <input type="text" id="prenoms" name="prenoms" required maxlength="100"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="Vos prénoms">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                                <input type="email" id="email" name="email" required maxlength="150"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="votre@email.com">
                            </div>
                            <div>
                                <label for="telephone" class="block text-sm font-medium text-gray-700 mb-2">Téléphone *</label>
                                <input type="tel" id="telephone" name="telephone" required maxlength="20"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="+225 XX XX XX XX XX">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="classe" class="block text-sm font-medium text-gray-700 mb-2">Classe actuelle *</label>
                                <select id="classe" name="classe" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="">Sélectionnez votre classe</option>
                                    <option value="6eme">6ème</option>
                                    <option value="5eme">5ème</option>
                                    <option value="4eme">4ème</option>
                                    <option value="3eme">3ème</option>
                                    <option value="2nde">2nde</option>
                                    <option value="1ere">1ère</option>
                                    <option value="tle">Terminale</option>
                                </select>
                            </div>
                            <div>
                                <label for="type_rdv" class="block text-sm font-medium text-gray-700 mb-2">Type de rendez-vous</label>
                                <select id="type_rdv" name="type_rdv"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="orientation_generale">Orientation générale</option>
                                    <option value="choix_filiere">Choix de filière</option>
                                    <option value="etudes_superieures">Études supérieures</option>
                                    <option value="reconversion">Réorientation</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="message" class="block text-sm font-medium text-gray-700 mb-2">Message</label>
                            <textarea id="message" name="message" rows="4" maxlength="500"
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                      placeholder="Décrivez brièvement vos questions ou préoccupations..."></textarea>
                        </div>

                        <button type="submit"
                                class="w-full bg-indigo-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-indigo-700 transition-colors">
                            <i class="fas fa-calendar-check mr-2"></i>Demander un rendez-vous
                        </button>
                    </form>
                </div>

                <!-- Informations pratiques -->
                <div class="space-y-6">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Comment ça marche ?</h3>
                        <div class="space-y-4">
                            <div class="flex items-start">
                                <div class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 mr-3">
                                    <span class="text-indigo-600 font-semibold text-sm">1</span>
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-900">Demande en ligne</h4>
                                    <p class="text-sm text-gray-600">Remplissez le formulaire avec vos coordonnées</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <div class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 mr-3">
                                    <span class="text-indigo-600 font-semibold text-sm">2</span>
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-900">Confirmation</h4>
                                    <p class="text-sm text-gray-600">Nous vous contactons sous 48h pour confirmer</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <div class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 mr-3">
                                    <span class="text-indigo-600 font-semibold text-sm">3</span>
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-900">Entretien</h4>
                                    <p class="text-sm text-gray-600">Rencontre de 45 minutes avec notre conseiller</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Nos conseillers</h3>
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-full flex items-center justify-center text-white font-bold mr-4">
                                    MK
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-900">Mme KONE Mariam</h4>
                                    <p class="text-sm text-gray-600">Conseillère d'orientation</p>
                                    <p class="text-xs text-gray-500">10 ans d'expérience</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-indigo-50 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-indigo-900 mb-2">Service gratuit</h3>
                        <p class="text-indigo-700 text-sm">
                            Nos services d'orientation sont entièrement gratuits pour tous nos élèves et leurs familles.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Navigation smooth scroll
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href').substring(1);
                    const targetElement = document.getElementById(targetId);
                    
                    if (targetElement) {
                        const offsetTop = targetElement.offsetTop - 100;
                        window.scrollTo({
                            top: offsetTop,
                            behavior: 'smooth'
                        });
                    }
                });
            });

            // Gestion des catégories de métiers
            document.querySelectorAll('.metier-category').forEach(button => {
                button.addEventListener('click', function() {
                    // Mise à jour de l'interface
                    document.querySelectorAll('.metier-category').forEach(btn => {
                        btn.classList.remove('bg-indigo-100', 'text-indigo-700');
                        btn.classList.add('text-gray-600', 'hover:bg-gray-100');
                    });
                    
                    this.classList.remove('text-gray-600', 'hover:bg-gray-100');
                    this.classList.add('bg-indigo-100', 'text-indigo-700');
                    
                    // Charger le contenu des métiers
                    loadMetiersByCategory(this.dataset.category);
                });
            });

            // Auto-hide des messages après 5 secondes
            const alertMessage = document.querySelector('[role="alert"]');
            if (alertMessage && alertMessage.classList.contains('bg-green-100')) {
                setTimeout(() => {
                    alertMessage.style.opacity = '0';
                    alertMessage.style.transform = 'translateY(-20px)';
                    setTimeout(() => alertMessage.remove(), 300);
                }, 5000);
            }
        });

        // Fonctions pour le test d'orientation
        function startOrientationTest() {
            // Ouvrir le test d'orientation dans une nouvelle page/modal
            window.open('test-orientation.php', '_blank');
        }

        function downloadTestPDF() {
            // Télécharger la version PDF du test
            window.open('assets/documents/test-orientation.pdf', '_blank');
        }

        // Fonction pour afficher les détails d'une filière
        function showFiliereDetails(filiereId) {
            // Ici vous pourriez ouvrir une modal avec plus de détails
            alert(`Détails de la filière ${filiereId} - Fonctionnalité en cours de développement`);
        }

        // Fonction pour charger les métiers par catégorie
        function loadMetiersByCategory(category) {
            const content = document.getElementById('metiers-content');
            
            const metiers = {
                sante: {
                    titre: 'Métiers de la Santé',
                    metiers: [
                        {nom: 'Médecin', description: 'Diagnostiquer et traiter les maladies', niveau: 'Bac+8', series: 'Série C/D'},
                        {nom: 'Infirmier', description: 'Soins aux patients et assistance médicale', niveau: 'Bac+3', series: 'Série D'},
                        {nom: 'Pharmacien', description: 'Préparation et délivrance de médicaments', niveau: 'Bac+6', series: 'Série C/D'},
                        {nom: 'Dentiste', description: 'Soins dentaires et bucco-dentaires', niveau: 'Bac+6', series: 'Série C/D'}
                    ]
                },
                ingenierie: {
                    titre: 'Métiers de l\'Ingénierie',
                    metiers: [
                        {nom: 'Ingénieur Civil', description: 'Conception et construction d\'ouvrages', niveau: 'Bac+5', series: 'Série C'},
                        {nom: 'Ingénieur Informatique', description: 'Développement de systèmes informatiques', niveau: 'Bac+5', series: 'Série C'},
                        {nom: 'Ingénieur Électrique', description: 'Systèmes électriques et électroniques', niveau: 'Bac+5', series: 'Série C'},
                        {nom: 'Architecte', description: 'Conception et design de bâtiments', niveau: 'Bac+5', series: 'Série C'}
                    ]
                },
                education: {
                    titre: 'Métiers de l\'Éducation',
                    metiers: [
                        {nom: 'Professeur de Lycée', description: 'Enseignement au niveau secondaire', niveau: 'Bac+5', series: 'Toutes séries'},
                        {nom: 'Professeur des Écoles', description: 'Enseignement primaire', niveau: 'Bac+5', series: 'Toutes séries'},
                        {nom: 'Conseiller d\'Orientation', description: 'Accompagnement scolaire et professionnel', niveau: 'Bac+5', series: 'Série A'},
                        {nom: 'Formateur', description: 'Formation professionnelle continue', niveau: 'Bac+3', series: 'Toutes séries'}
                    ]
                }
                // Ajouter d'autres catégories...
            };
            
            const categoryData = metiers[category] || metiers.sante;
            
            let html = `<h4 class="text-lg font-semibold text-gray-900 mb-4">${categoryData.titre}</h4>`;
            html += '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
            
            categoryData.metiers.forEach(metier => {
                html += `
                    <div class="border border-gray-200 rounded-lg p-4">
                        <h5 class="font-semibold text-gray-900">${metier.nom}</h5>
                        <p class="text-sm text-gray-600 mb-2">${metier.description}</p>
                        <div class="text-xs text-gray-500">
                            <span class="inline-block bg-blue-100 text-blue-800 px-2 py-1 rounded mr-1">${metier.niveau}</span>
                            <span class="inline-block bg-green-100 text-green-800 px-2 py-1 rounded">${metier.series}</span>
                        </div>
                    </div>
                `;
            });
            
            html += '</div>';
            content.innerHTML = html;
        }
    </script>
</body>
</html>