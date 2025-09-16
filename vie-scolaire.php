<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Variables pour la page
$page = 'vie-scolaire';
$pageTitle = 'Vie Scolaire - Cours Secondaire Elites Divo';

try {
    $pdo = getDatabase();
    
    // Récupération des événements à venir
    $stmt = $pdo->query("
        SELECT e.*, 
               DATE_FORMAT(e.date_debut, '%d/%m/%Y') as date_debut_formatee,
               DATE_FORMAT(e.date_fin, '%d/%m/%Y') as date_fin_formatee,
               DATE_FORMAT(e.date_debut, '%H:%i') as heure_debut,
               DATEDIFF(e.date_debut, CURDATE()) as jours_restants
        FROM evenements e
        WHERE e.statut = 'actif' 
        AND e.date_debut >= CURDATE()
        ORDER BY e.date_debut ASC
        LIMIT 10
    ");
    $evenements = $stmt->fetchAll();
    
    // Récupération des clubs et activités
    $stmt = $pdo->query("
        SELECT c.*, COUNT(ci.eleve_id) as nb_membres
        FROM clubs c
        LEFT JOIN clubs_inscriptions ci ON c.id = ci.club_id AND ci.statut = 'actif'
        WHERE c.statut = 'actif'
        GROUP BY c.id
        ORDER BY c.nom
    ");
    $clubs = $stmt->fetchAll();
    
    // Récupération des règlements
    $stmt = $pdo->query("
        SELECT r.*, u.nom_complet as auteur_nom
        FROM reglements r
        LEFT JOIN utilisateurs u ON r.auteur_id = u.id
        WHERE r.statut = 'actif'
        ORDER BY r.ordre ASC, r.titre ASC
    ");
    $reglements = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Erreur page vie scolaire : " . $e->getMessage());
    $evenements = [];
    $clubs = [];
    $reglements = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitizeInput($pageTitle, 'string') ?></title>
    <meta name="description" content="Découvrez la vie scolaire du Cours Secondaire Elites Divo - Événements, clubs, activités et règlement intérieur">
    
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
    <section class="bg-gradient-to-r from-green-600 to-green-800 text-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-4">Vie Scolaire</h1>
                <p class="text-xl text-green-100 max-w-3xl mx-auto">
                    Une communauté éducative dynamique qui favorise l'épanouissement de chaque élève
                </p>
            </div>
        </div>
    </section>

    <!-- Navigation des sections -->
    <div class="bg-white shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex space-x-8 overflow-x-auto py-4">
                <a href="#evenements" class="nav-link whitespace-nowrap text-gray-600 hover:text-green-600 transition-colors font-medium">
                    <i class="fas fa-calendar-alt mr-2"></i>Événements
                </a>
                <a href="#clubs" class="nav-link whitespace-nowrap text-gray-600 hover:text-green-600 transition-colors font-medium">
                    <i class="fas fa-users mr-2"></i>Clubs & Activités
                </a>
                <a href="#reglement" class="nav-link whitespace-nowrap text-gray-600 hover:text-green-600 transition-colors font-medium">
                    <i class="fas fa-gavel mr-2"></i>Règlement
                </a>
                <a href="#services" class="nav-link whitespace-nowrap text-gray-600 hover:text-green-600 transition-colors font-medium">
                    <i class="fas fa-concierge-bell mr-2"></i>Services
                </a>
                <a href="#conseils" class="nav-link whitespace-nowrap text-gray-600 hover:text-green-600 transition-colors font-medium">
                    <i class="fas fa-handshake mr-2"></i>Conseils
                </a>
            </nav>
        </div>
    </div>

    <!-- Contenu principal -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Section Événements -->
        <section id="evenements" class="mb-16">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Événements à venir</h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Participez aux nombreux événements qui rythment la vie de notre établissement
                </p>
            </div>

            <?php if (!empty($evenements)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($evenements as $event): ?>
                <div class="bg-white rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition-shadow">
                    <?php if ($event['image_url']): ?>
                        <img src="<?= sanitizeInput($event['image_url'], 'string') ?>" 
                             alt="<?= sanitizeInput($event['titre'], 'string') ?>" 
                             class="w-full h-48 object-cover">
                    <?php else: ?>
                        <div class="w-full h-48 bg-gradient-to-br from-green-500 to-green-600 flex items-center justify-center">
                            <i class="fas fa-calendar-day text-6xl text-white opacity-50"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="p-6">
                        <div class="flex items-center mb-3">
                            <span class="bg-green-100 text-green-800 text-xs font-semibold px-2.5 py-0.5 rounded">
                                <?= sanitizeInput(ucfirst($event['type']), 'string') ?>
                            </span>
                            <?php if ($event['jours_restants'] <= 7): ?>
                                <span class="bg-red-100 text-red-800 text-xs font-semibold px-2.5 py-0.5 rounded ml-2">
                                    <?= $event['jours_restants'] == 0 ? 'Aujourd\'hui' : $event['jours_restants'] . ' jour(s)' ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <h3 class="text-xl font-semibold text-gray-900 mb-3">
                            <?= sanitizeInput($event['titre'], 'string') ?>
                        </h3>
                        
                        <p class="text-gray-600 mb-4 line-clamp-3">
                            <?= sanitizeInput($event['description'], 'string') ?>
                        </p>
                        
                        <div class="space-y-2 text-sm">
                            <div class="flex items-center text-gray-500">
                                <i class="fas fa-calendar mr-2"></i>
                                <?= $event['date_debut_formatee'] ?>
                                <?php if ($event['date_fin_formatee'] !== $event['date_debut_formatee']): ?>
                                    - <?= $event['date_fin_formatee'] ?>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($event['heure_debut']): ?>
                            <div class="flex items-center text-gray-500">
                                <i class="fas fa-clock mr-2"></i>
                                À partir de <?= $event['heure_debut'] ?>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($event['lieu']): ?>
                            <div class="flex items-center text-gray-500">
                                <i class="fas fa-map-marker-alt mr-2"></i>
                                <?= sanitizeInput($event['lieu'], 'string') ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                <i class="fas fa-calendar-times text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-600 mb-2">Aucun événement programmé</h3>
                <p class="text-gray-500">Les prochains événements seront bientôt annoncés.</p>
            </div>
            <?php endif; ?>
        </section>

        <!-- Section Clubs & Activités -->
        <section id="clubs" class="mb-16">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Clubs & Activités</h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Découvrez nos nombreux clubs et activités pour développer vos talents et passions
                </p>
            </div>

            <?php if (!empty($clubs)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($clubs as $club): ?>
                <div class="bg-white rounded-lg shadow-sm p-6 hover:shadow-md transition-shadow">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center text-white text-xl">
                            <i class="<?= $club['icone'] ?: 'fas fa-users' ?>"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900"><?= sanitizeInput($club['nom'], 'string') ?></h3>
                            <p class="text-sm text-gray-500"><?= $club['nb_membres'] ?> membre(s)</p>
                        </div>
                    </div>
                    
                    <p class="text-gray-600 mb-4"><?= sanitizeInput($club['description'], 'string') ?></p>
                    
                    <div class="space-y-2 text-sm text-gray-500 mb-4">
                        <?php if ($club['responsable']): ?>
                        <div class="flex items-center">
                            <i class="fas fa-user-tie mr-2"></i>
                            Responsable : <?= sanitizeInput($club['responsable'], 'string') ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($club['horaires']): ?>
                        <div class="flex items-center">
                            <i class="fas fa-clock mr-2"></i>
                            <?= sanitizeInput($club['horaires'], 'string') ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($club['lieu']): ?>
                        <div class="flex items-center">
                            <i class="fas fa-map-marker-alt mr-2"></i>
                            <?= sanitizeInput($club['lieu'], 'string') ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <button class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition-colors" onclick="window.location.href='inscriptions.php'">
                        S'inscrire
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <!-- Clubs par défaut si pas de données -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-red-500 to-red-600 rounded-lg flex items-center justify-center text-white text-xl">
                            <i class="fas fa-theater-masks"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900">Club Théâtre</h3>
                            <p class="text-sm text-gray-500">15 membres</p>
                        </div>
                    </div>
                    <p class="text-gray-600 mb-4">Développez votre expression artistique et votre confiance en vous à travers l'art dramatique.</p>
                    <div class="space-y-2 text-sm text-gray-500 mb-4">
                        <div class="flex items-center">
                            <i class="fas fa-user-tie mr-2"></i>
                            Responsable : Mme KOUAME
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-clock mr-2"></i>
                            Mercredi 15h-17h
                        </div>
                    </div>
                    <button class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition-colors" onclick="window.location.href='inscriptions.php'">
                        S'inscrire
                    </button>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-green-600 rounded-lg flex items-center justify-center text-white text-xl">
                            <i class="fas fa-futbol"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900">Club Football</h3>
                            <p class="text-sm text-gray-500">28 membres</p>
                        </div>
                    </div>
                    <p class="text-gray-600 mb-4">Entraînements et compétitions inter-établissements pour développer l'esprit d'équipe.</p>
                    <div class="space-y-2 text-sm text-gray-500 mb-4">
                        <div class="flex items-center">
                            <i class="fas fa-user-tie mr-2"></i>
                            Responsable : M. DIALLO
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-clock mr-2"></i>
                            Mardi et Jeudi 16h-18h
                        </div>
                    </div>
                    <button class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition-colors" onclick="window.location.href='inscriptions.php'">
                        S'inscrire
                    </button>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg flex items-center justify-center text-white text-xl">
                            <i class="fas fa-laptop-code"></i>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900">Club Informatique</h3>
                            <p class="text-sm text-gray-500">22 membres</p>
                        </div>
                    </div>
                    <p class="text-gray-600 mb-4">Initiation à la programmation, création de sites web et projets technologiques.</p>
                    <div class="space-y-2 text-sm text-gray-500 mb-4">
                        <div class="flex items-center">
                            <i class="fas fa-user-tie mr-2"></i>
                            Responsable : M. TOURE
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-clock mr-2"></i>
                            Vendredi 14h-16h
                        </div>
                    </div>
                    <button class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition-colors" onclick="window.location.href='inscriptions.php'">
                        S'inscrire
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </section>

        <!-- Section Règlement -->
        <section id="reglement" class="mb-16">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Règlement Intérieur</h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Les règles de vie qui garantissent un environnement d'apprentissage serein et respectueux
                </p>
            </div>

            <div class="bg-white rounded-lg shadow-sm">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">Document complet du règlement</h3>
                        <a href="assets/documents/reglement-interieur.pdf" 
                           class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors"
                           target="_blank">
                            <i class="fas fa-download mr-2"></i>Télécharger PDF
                        </a>
                    </div>
                </div>

                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <h4 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                                <i class="fas fa-clock text-blue-600 mr-2"></i>Horaires
                            </h4>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Ouverture :</span>
                                    <span class="font-medium">7h00</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Début des cours :</span>
                                    <span class="font-medium">8h00</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Pause déjeuner :</span>
                                    <span class="font-medium">12h00 - 14h00</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Fin des cours :</span>
                                    <span class="font-medium">17h00</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Fermeture :</span>
                                    <span class="font-medium">18h00</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                                <i class="fas fa-user-check text-green-600 mr-2"></i>Présence & Ponctualité
                            </h4>
                            <ul class="space-y-2 text-gray-600">
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    Présence obligatoire à tous les cours
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    Justification des absences dans les 48h
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    Ponctualité exigée en début de cours
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    Autorisation de sortie requise
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <h4 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                                <i class="fas fa-tshirt text-purple-600 mr-2"></i>Tenue & Comportement
                            </h4>
                            <ul class="space-y-2 text-gray-600">
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    Uniforme scolaire obligatoire
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    Respect mutuel entre tous
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    Langage correct et poli
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-times text-red-500 mr-2 mt-1"></i>
                                    Interdiction des téléphones en cours
                                </li>
                            </ul>
                        </div>

                        <div>
                            <h4 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                                <i class="fas fa-graduation-cap text-orange-600 mr-2"></i>Travail Scolaire
                            </h4>
                            <ul class="space-y-2 text-gray-600">
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    Devoirs à rendre dans les délais
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    Matériel scolaire complet
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    Participation active en classe
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-times text-red-500 mr-2 mt-1"></i>
                                    Aucune tricherie tolérée
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section Services -->
        <section id="services" class="mb-16">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Services aux Élèves</h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Des services complets pour accompagner la réussite et le bien-être de nos élèves
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="bg-white rounded-lg shadow-sm p-6 text-center">
                    <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-blue-600 rounded-full flex items-center justify-center text-white text-2xl mx-auto mb-4">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Restauration</h3>
                    <p class="text-gray-600 text-sm mb-4">Cantine scolaire avec repas équilibrés et variés</p>
                    <p class="text-xs text-gray-500">Service de 12h à 14h</p>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-6 text-center">
                    <div class="w-16 h-16 bg-gradient-to-br from-green-500 to-green-600 rounded-full flex items-center justify-center text-white text-2xl mx-auto mb-4">
                        <i class="fas fa-bus"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Transport</h3>
                    <p class="text-gray-600 text-sm mb-4">Service de bus scolaire pour plusieurs quartiers</p>
                    <p class="text-xs text-gray-500">6 lignes disponibles</p>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-6 text-center">
                    <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-purple-600 rounded-full flex items-center justify-center text-white text-2xl mx-auto mb-4">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Infirmerie</h3>
                    <p class="text-gray-600 text-sm mb-4">Soins de première nécessité et suivi médical</p>
                    <p class="text-xs text-gray-500">Infirmière diplômée</p>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-6 text-center">
                    <div class="w-16 h-16 bg-gradient-to-br from-orange-500 to-orange-600 rounded-full flex items-center justify-center text-white text-2xl mx-auto mb-4">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Orientation</h3>
                    <p class="text-gray-600 text-sm mb-4">Conseils d'orientation scolaire et professionnelle</p>
                    <p class="text-xs text-gray-500">Conseiller disponible</p>
                </div>
            </div>
        </section>

        <!-- Section Conseils -->
        <section id="conseils" class="mb-16">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Instances de Dialogue</h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Des espaces de concertation pour une vie scolaire démocratique et participative
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-lg flex items-center justify-center text-white">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 ml-4">Conseil d'Établissement</h3>
                    </div>
                    <p class="text-gray-600 mb-4">
                        Instance de concertation réunissant direction, enseignants, parents et élèves pour les décisions importantes.
                    </p>
                    <div class="space-y-2 text-sm text-gray-500">
                        <div class="flex items-center">
                            <i class="fas fa-calendar mr-2"></i>
                            Réunions trimestrielles
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-users mr-2"></i>
                            Représentants de toute la communauté
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-pink-500 to-pink-600 rounded-lg flex items-center justify-center text-white">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 ml-4">Conseil des Délégués</h3>
                    </div>
                    <p class="text-gray-600 mb-4">
                        Espace d'expression des élèves pour proposer des améliorations et participer à la vie de l'établissement.
                    </p>
                    <div class="space-y-2 text-sm text-gray-500">
                        <div class="flex items-center">
                            <i class="fas fa-calendar mr-2"></i>
                            Réunions mensuelles
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-vote-yea mr-2"></i>
                            Élections démocratiques
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="bg-gradient-to-r from-green-600 to-green-700 rounded-2xl p-8 text-white text-center">
            <h2 class="text-2xl font-bold mb-4">Rejoignez notre communauté éducative !</h2>
            <p class="text-green-100 mb-6 max-w-2xl mx-auto">
                Découvrez toutes les opportunités que nous offrons pour l'épanouissement personnel et académique de votre enfant.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="contact.php" class="bg-white text-green-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors">
                    Nous contacter
                </a>
                <a href="inscriptions.php" class="bg-green-800 text-white px-6 py-3 rounded-lg font-semibold hover:bg-green-900 transition-colors">
                    S'inscrire
                </a>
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

            // Animation d'apparition des éléments
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);

            // Observer les sections
            document.querySelectorAll('section').forEach(section => {
                section.style.opacity = '0';
                section.style.transform = 'translateY(30px)';
                section.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(section);
            });

            // Gestion des inscriptions aux clubs
            document.querySelectorAll('button').forEach(button => {
                if (button.textContent.includes('S\'inscrire')) {
                    button.addEventListener('click', function() {
                        alert('Fonctionnalité d\'inscription en cours de développement. Veuillez contacter l\'administration.');
                    });
                }
            });
        });
    </script>
</body>
</html>