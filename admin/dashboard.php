<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/security.php';

// Vérifier l'authentification admin
if (!estConnecte() || $_SESSION['type_utilisateur'] !== 'admin') {
    header('Location: ../login.php?redirect=admin/dashboard.php');
    exit;
}

// Middleware de sécurité admin
if (!hasPermission('admin_access')) {
    http_response_code(403);
    die('Accès refusé - Privilèges administrateur requis');
}

try {
    $pdo = getDatabase();
    $admin_id = $_SESSION['user_id'];
    
    // Récupération des informations admin
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ? AND type_utilisateur = 'admin'");
    $stmt->execute([$admin_id]);
    $admin_info = $stmt->fetch();
    
    if (!$admin_info) {
        throw new Exception("Informations administrateur non trouvées");
    }
    
    // Statistiques générales
    $stats = [];
    
    // Total des utilisateurs
    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE statut = 'actif'");
    $stats['total_utilisateurs'] = $stmt->fetchColumn();
    
    // Total des élèves
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM eleves e 
        JOIN utilisateurs u ON e.user_id = u.id 
        WHERE e.statut = 'inscrit' AND u.statut = 'actif'
    ");
    $stats['total_eleves'] = $stmt->fetchColumn();
    
    // Total des enseignants
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM enseignants e 
        JOIN utilisateurs u ON e.user_id = u.id 
        WHERE e.statut = 'actif' AND u.statut = 'actif'
    ");
    $stats['total_enseignants'] = $stmt->fetchColumn();
    
    // Total des parents
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM parents p 
        JOIN utilisateurs u ON p.user_id = u.id 
        WHERE u.statut = 'actif'
    ");
    $stats['total_parents'] = $stmt->fetchColumn();
    
    // Total des classes
    $stmt = $pdo->query("SELECT COUNT(*) FROM classes WHERE statut = 'active'");
    $stats['total_classes'] = $stmt->fetchColumn();
    
    // Connexions aujourd'hui
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT user_id) FROM logs_connexion 
        WHERE DATE(date_tentative) = CURDATE() AND success = 1
    ");
    $stats['connexions_aujourdhui'] = $stmt->fetchColumn();
    
    // Statistiques par type d'utilisateur pour le graphique
    $stmt = $pdo->query("
        SELECT 
            type_utilisateur,
            COUNT(*) as total,
            SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as reussies
        FROM logs_connexion 
        WHERE DATE(date_tentative) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY type_utilisateur
    ");
    $stats_connexions = $stmt->fetchAll();
    
    // Dernières activités
    $stmt = $pdo->prepare("
        SELECT 
            la.action,
            la.details,
            la.date_action,
            u.username,
            u.nom_complet
        FROM logs_actions la
        LEFT JOIN utilisateurs u ON la.user_id = u.id
        ORDER BY la.date_action DESC
        LIMIT 10
    ");
    $stmt->execute();
    $dernieres_activites = $stmt->fetchAll();
    
    // Alertes système
    $alertes = [];
    
    // Vérifier les comptes verrouillés
    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE statut = 'verrouille'");
    $comptes_verrouilles = $stmt->fetchColumn();
    if ($comptes_verrouilles > 0) {
        $alertes[] = [
            'type' => 'warning',
            'titre' => 'Comptes verrouillés',
            'message' => "$comptes_verrouilles compte(s) nécessitent votre attention",
            'action' => 'gestion-utilisateurs'
        ];
    }
    
    // Vérifier les tentatives de connexion échouées
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM logs_connexion 
        WHERE DATE(date_tentative) = CURDATE() AND success = 0
    ");
    $echecs_aujourdhui = $stmt->fetchColumn();
    if ($echecs_aujourdhui > 20) {
        $alertes[] = [
            'type' => 'danger',
            'titre' => 'Activité suspecte',
            'message' => "$echecs_aujourdhui tentatives de connexion échouées aujourd'hui",
            'action' => 'securite'
        ];
    }
    
    // Données pour les graphiques
    $graphique_connexions = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM logs_connexion 
            WHERE DATE(date_tentative) = ? AND success = 1
        ");
        $stmt->execute([$date]);
        $graphique_connexions[] = [
            'date' => $date,
            'connexions' => $stmt->fetchColumn()
        ];
    }
    
    // Répartition par niveau
    $stmt = $pdo->query("
        SELECT c.niveau, COUNT(e.id) as nb_eleves
        FROM classes c
        LEFT JOIN eleves e ON c.id = e.classe_id AND e.statut = 'inscrit'
        WHERE c.statut = 'active'
        GROUP BY c.niveau
        ORDER BY c.niveau
    ");
    $repartition_niveaux = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Erreur dashboard admin : " . $e->getMessage());
    afficherMessage('error', 'Erreur lors du chargement des données administratives.');
    $admin_info = ['nom_complet' => 'Administrateur', 'username' => 'admin'];
    $stats = ['total_utilisateurs' => 0, 'total_eleves' => 0, 'total_enseignants' => 0, 'total_parents' => 0, 'total_classes' => 0, 'connexions_aujourdhui' => 0];
    $dernieres_activites = [];
    $alertes = [];
    $graphique_connexions = [];
    $repartition_niveaux = [];
}

// Logger l'accès au dashboard admin
logSecurityEvent('admin_dashboard_access', 'Accès au tableau de bord administrateur', 'info');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Tableau de bord administrateur - Gestion du système scolaire">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/images/favicon.png">
    
    <!-- Sécurité -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="SAMEORIGIN">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
</head>
<body class="font-inter bg-gray-100">
    <!-- Navigation Admin -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="../index.php" class="flex items-center">
                        <img src="../assets/images/logo.png" alt="Logo CSED" class="h-10 w-auto" onerror="this.style.display='none'">
                        <div class="ml-3">
                            <h1 class="text-xl font-bold text-red-900">Administration CSED</h1>
                            <p class="text-xs text-gray-500">Tableau de bord administrateur</p>
                        </div>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <!-- Notifications -->
                    <div class="relative">
                        <button class="text-gray-600 hover:text-red-600 transition-colors p-2 relative" title="Notifications">
                            <i class="fas fa-bell text-lg"></i>
                            <?php if (!empty($alertes)): ?>
                                <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">
                                    <?= count($alertes) ?>
                                </span>
                            <?php endif; ?>
                        </button>
                    </div>
                    
                    <!-- Profil Admin -->
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-user-shield mr-2 text-red-600"></i>
                        <span><?= sanitizeInput($admin_info['nom_complet'], 'string') ?></span>
                        <span class="ml-2 px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs">Admin</span>
                    </div>
                    
                    <!-- Actions -->
                    <div class="flex items-center space-x-2">
                        <button onclick="window.location.href='../index.php'" class="text-gray-600 hover:text-blue-600 transition-colors p-2" title="Voir le site">
                            <i class="fas fa-external-link-alt"></i>
                        </button>
                        <button onclick="window.location.href='../logout.php'" class="text-gray-600 hover:text-red-600 transition-colors p-2" title="Déconnexion">
                            <i class="fas fa-sign-out-alt"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Messages d'alerte -->
    <?php 
    $messages = getMessages();
    if (!empty($messages)): 
    ?>
    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
        <?php foreach ($messages as $message): ?>
            <div class="flex">
                <i class="fas fa-exclamation-triangle text-yellow-400 mr-2 mt-1"></i>
                <p class="text-yellow-700"><?= sanitizeInput($message['message'], 'string') ?></p>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <div class="text-center mb-6">
                        <div class="w-20 h-20 rounded-full mx-auto mb-3 bg-gradient-to-r from-red-500 to-red-600 flex items-center justify-center text-white text-2xl font-bold">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <h3 class="font-semibold text-gray-900"><?= sanitizeInput($admin_info['nom_complet'], 'string') ?></h3>
                        <p class="text-sm text-gray-600">Administrateur</p>
                        <p class="text-xs text-gray-500 mt-1">ID: <?= sanitizeInput($admin_info['username'], 'string') ?></p>
                    </div>
                    
                    <nav class="space-y-2">
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md bg-red-100 text-red-700" data-section="dashboard">
                            <i class="fas fa-tachometer-alt mr-3"></i>Tableau de bord
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="utilisateurs">
                            <i class="fas fa-users mr-3"></i>Gestion Utilisateurs
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="classes">
                            <i class="fas fa-school mr-3"></i>Classes & Matières
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="parametres">
                            <i class="fas fa-cogs mr-3"></i>Paramètres
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="securite">
                            <i class="fas fa-shield-alt mr-3"></i>Sécurité
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="rapports">
                            <i class="fas fa-chart-bar mr-3"></i>Rapports
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="sauvegarde">
                            <i class="fas fa-database mr-3"></i>Sauvegarde
                        </button>
                    </nav>
                </div>

                <!-- Alertes système -->
                <?php if (!empty($alertes)): ?>
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="text-lg font-semibold mb-4 text-red-700">
                        <i class="fas fa-exclamation-triangle mr-2"></i>Alertes système
                    </h3>
                    <div class="space-y-3">
                        <?php foreach ($alertes as $alerte): ?>
                        <div class="p-3 bg-<?= $alerte['type'] === 'danger' ? 'red' : 'yellow' ?>-50 border-l-4 border-<?= $alerte['type'] === 'danger' ? 'red' : 'yellow' ?>-500 rounded-r-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-medium text-<?= $alerte['type'] === 'danger' ? 'red' : 'yellow' ?>-800 text-sm">
                                        <?= sanitizeInput($alerte['titre'], 'string') ?>
                                    </h4>
                                    <p class="text-<?= $alerte['type'] === 'danger' ? 'red' : 'yellow' ?>-700 text-xs mt-1">
                                        <?= sanitizeInput($alerte['message'], 'string') ?>
                                    </p>
                                </div>
                                <button onclick="showSection('<?= $alerte['action'] ?>')" class="text-<?= $alerte['type'] === 'danger' ? 'red' : 'yellow' ?>-600 hover:text-<?= $alerte['type'] === 'danger' ? 'red' : 'yellow' ?>-800 text-sm">
                                    <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Contenu principal -->
            <div class="lg:col-span-3">
                <!-- Dashboard -->
                <div id="dashboard" class="content-section">
                    <!-- En-tête avec statistiques principales -->
                    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-tachometer-alt mr-2 text-red-600"></i>Vue d'ensemble
                        </h2>
                        
                        <!-- Statistiques principales -->
                        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
                            <div class="bg-gradient-to-r from-blue-500 to-blue-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-user-graduate text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Élèves</p>
                                        <p class="text-xl font-bold"><?= $stats['total_eleves'] ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-green-500 to-green-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-chalkboard-teacher text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Enseignants</p>
                                        <p class="text-xl font-bold"><?= $stats['total_enseignants'] ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-purple-500 to-purple-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-users text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Parents</p>
                                        <p class="text-xl font-bold"><?= $stats['total_parents'] ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-orange-500 to-orange-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-school text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Classes</p>
                                        <p class="text-xl font-bold"><?= $stats['total_classes'] ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-teal-500 to-teal-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-users-cog text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Utilisateurs</p>
                                        <p class="text-xl font-bold"><?= $stats['total_utilisateurs'] ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-indigo-500 to-indigo-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-sign-in-alt text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Connexions</p>
                                        <p class="text-xl font-bold"><?= $stats['connexions_aujourdhui'] ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Actions rapides -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <button class="quick-action bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 transition-colors text-center" data-action="nouveau-utilisateur">
                                <i class="fas fa-user-plus text-xl mb-2"></i>
                                <p class="text-sm">Nouvel utilisateur</p>
                            </button>
                            <button class="quick-action bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 transition-colors text-center" data-action="nouvelle-classe">
                                <i class="fas fa-plus-circle text-xl mb-2"></i>
                                <p class="text-sm">Nouvelle classe</p>
                            </button>
                            <button class="quick-action bg-purple-600 text-white px-4 py-3 rounded-lg hover:bg-purple-700 transition-colors text-center" data-action="rapports">
                                <i class="fas fa-file-alt text-xl mb-2"></i>
                                <p class="text-sm">Générer rapport</p>
                            </button>
                            <button class="quick-action bg-orange-600 text-white px-4 py-3 rounded-lg hover:bg-orange-700 transition-colors text-center" data-action="sauvegarde">
                                <i class="fas fa-download text-xl mb-2"></i>
                                <p class="text-sm">Sauvegarde</p>
                            </button>
                        </div>
                    </div>
                    
                  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Graphique des connexions -->
                    <div class="bg-white rounded-lg shadow-sm p-6" style="height:300px;">
                        <h3 class="text-lg font-semibold mb-4">Connexions des 7 derniers jours</h3>
                        <canvas id="connexions-chart"></canvas>
                    </div>

                    <!-- Répartition par niveau -->
                    <div class="bg-white rounded-lg shadow-sm p-6" style="height:300px;">
                        <h3 class="text-lg font-semibold mb-4">Répartition par niveau</h3>
                        <canvas id="niveaux-chart"></canvas>
                    </div>
                </div>

                <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                <script>
                const ctxConnexions = document.getElementById('connexions-chart').getContext('2d');
                new Chart(ctxConnexions, {
                    type: 'line',
                    data: {
                        labels: ['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'],
                        datasets: [{
                            label: 'Connexions',
                            data: [12,19,8,15,10,7,5],
                            backgroundColor: 'rgba(59,130,246,0.2)',
                            borderColor: 'rgba(59,130,246,1)',
                            borderWidth: 2,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false, // permet d'utiliser la hauteur du conteneur
                        scales: { y: { beginAtZero: true } }
                    }
                });

                const ctxNiveaux = document.getElementById('niveaux-chart').getContext('2d');
                new Chart(ctxNiveaux, {
                    type: 'bar',
                    data: {
                        labels: ['6ème','5ème','4ème','3ème'],
                        datasets: [{
                            label: 'Élèves',
                            data: [30,25,28,22],
                            backgroundColor: ['#3b82f6','#10b981','#8b5cf6','#ec4899']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: { y: { beginAtZero: true } }
                    }
                });
                </script>

                    <!-- Activités récentes -->
                    <div class="bg-white rounded-lg shadow-sm p-6 mt-6">
                        <h3 class="text-lg font-semibold mb-4">Activités récentes</h3>
                        <div class="space-y-3">
                            <?php if (!empty($dernieres_activites)): ?>
                                <?php foreach ($dernieres_activites as $activite): ?>
                                <div class="flex items-center p-3 bg-gray-50 rounded-lg">
                                    <i class="fas fa-history text-gray-600 mr-3"></i>
                                    <div class="flex-1">
                                        <p class="text-sm font-medium"><?= sanitizeInput($activite['action'], 'string') ?></p>
                                        <p class="text-xs text-gray-600">
                                            <?= sanitizeInput($activite['nom_complet'] ?? 'Système', 'string') ?> - 
                                            <?= formatDate($activite['date_action'], 'd/m/Y H:i') ?>
                                        </p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-8 text-gray-500">
                                    <i class="fas fa-info-circle text-3xl mb-2"></i>
                                    <p>Aucune activité récente</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Autres sections (masquées par défaut) -->
                <div id="utilisateurs" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-users mr-2 text-blue-600"></i>Gestion des utilisateurs
                        </h2>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-users text-4xl mb-4"></i>
                            <p>Interface de gestion des utilisateurs en cours de développement</p>
                        </div>
                    </div>
                </div>

                <div id="classes" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-school mr-2 text-green-600"></i>Gestion des classes et matières
                        </h2>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-school text-4xl mb-4"></i>
                            <p>Interface de gestion des classes en cours de développement</p>
                        </div>
                    </div>
                </div>

                <div id="parametres" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-cogs mr-2 text-purple-600"></i>Paramètres système
                        </h2>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-cogs text-4xl mb-4"></i>
                            <p>Interface de paramétrage en cours de développement</p>
                        </div>
                    </div>
                </div>

                <div id="securite" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-shield-alt mr-2 text-red-600"></i>Sécurité et audit
                        </h2>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-shield-alt text-4xl mb-4"></i>
                            <p>Interface de sécurité en cours de développement</p>
                        </div>
                    </div>
                </div>

                <div id="rapports" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-chart-bar mr-2 text-orange-600"></i>Rapports et statistiques
                        </h2>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-chart-bar text-4xl mb-4"></i>
                            <p>Interface de rapports en cours de développement</p>
                        </div>
                    </div>
                </div>

                <div id="sauvegarde" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-database mr-2 text-indigo-600"></i>Sauvegarde et restauration
                        </h2>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-database text-4xl mb-4"></i>
                            <p>Interface de sauvegarde en cours de développement</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Variables globales
        let currentSection = 'dashboard';
        
        // Données pour les graphiques
        const connexionsData = <?= json_encode($graphique_connexions) ?>;
        const niveauxData = <?= json_encode($repartition_niveaux) ?>;
        
        // Navigation entre sections
        function showSection(section) {
            // Masquer toutes les sections
            document.querySelectorAll('.content-section').forEach(el => {
                el.classList.add('hidden');
            });
            
            // Mettre à jour les éléments de navigation
            document.querySelectorAll('.nav-item').forEach(el => {
                el.classList.remove('bg-red-100', 'text-red-700');
                el.classList.add('text-gray-600', 'hover:bg-gray-100');
            });
            
            // Activer la section demandée
            const sectionElement = document.getElementById(section);
            if (sectionElement) {
                sectionElement.classList.remove('hidden');
                currentSection = section;
                
                // Mettre à jour le style de navigation
                const navItem = document.querySelector(`[data-section="${section}"]`);
                if (navItem) {
                    navItem.classList.remove('text-gray-600', 'hover:bg-gray-100');
                    navItem.classList.add('bg-red-100', 'text-red-700');
                }
                
                // Charger les données spécifiques à la section si nécessaire
                loadSectionData(section);
            }
        }
        
        // Charger les données spécifiques à une section
        function loadSectionData(section) {
            switch(section) {
                case 'utilisateurs':
                    // Charger la liste des utilisateurs via AJAX
                    break;
                case 'classes':
                    // Charger la liste des classes via AJAX
                    break;
                case 'securite':
                    // Charger les logs de sécurité via AJAX
                    break;
                case 'rapports':
                    // Charger les données de rapport via AJAX
                    break;
            }
        }
        
        // Initialiser les graphiques
        function initGraphiques() {
            // Graphique des connexions
            const ctxConnexions = document.getElementById('connexions-chart');
            if (ctxConnexions) {
                new Chart(ctxConnexions, {
                    type: 'line',
                    data: {
                        labels: connexionsData.map(item => {
                            const date = new Date(item.date);
                            return date.toLocaleDateString('fr-FR', { month: 'short', day: 'numeric' });
                        }),
                        datasets: [{
                            label: 'Connexions réussies',
                            data: connexionsData.map(item => item.connexions),
                            borderColor: 'rgb(59, 130, 246)',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });
            }
            
            // Graphique de répartition par niveau
            const ctxNiveaux = document.getElementById('niveaux-chart');
            if (ctxNiveaux) {
                new Chart(ctxNiveaux, {
                    type: 'doughnut',
                    data: {
                        labels: niveauxData.map(item => item.niveau),
                        datasets: [{
                            data: niveauxData.map(item => item.nb_eleves),
                            backgroundColor: [
                                '#EF4444', '#F97316', '#EAB308', '#22C55E', 
                                '#3B82F6', '#8B5CF6', '#EC4899', '#06B6D4'
                            ],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true
                                }
                            }
                        }
                    }
                });
            }
        }
        
        // Fonctions pour les actions rapides
        function nouvelUtilisateur() {
            showSection('utilisateurs');
            // Ici vous pourriez ouvrir une modal de création
        }
        
        function nouvelleClasse() {
            showSection('classes');
            // Ici vous pourriez ouvrir une modal de création
        }
        
        function genererRapport() {
            showSection('rapports');
        }
        
        function lancerSauvegarde() {
            if (confirm('Êtes-vous sûr de vouloir lancer une sauvegarde complète ?')) {
                // Lancer la sauvegarde via AJAX
                alert('Sauvegarde en cours... Cette fonctionnalité sera bientôt disponible.');
            }
        }
        
        // Actualiser les statistiques en temps réel
        function actualiserStats() {
            // Faire un appel AJAX pour récupérer les stats mises à jour
            fetch('ajax/get-stats.php')
                .then(response => response.json())
                .then(data => {
                    // Mettre à jour les statistiques dans l'interface
                    if (data.success) {
                        // Mettre à jour les cartes de statistiques
                        Object.keys(data.stats).forEach(key => {
                            const element = document.querySelector(`[data-stat="${key}"]`);
                            if (element) {
                                element.textContent = data.stats[key];
                            }
                        });
                    }
                })
                .catch(error => {
                    console.error('Erreur lors de l\'actualisation des stats:', error);
                });
        }
        
        // Gestion des notifications en temps réel
        function verifierNotifications() {
            fetch('ajax/get-notifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.notifications && data.notifications.length > 0) {
                        // Mettre à jour le badge de notifications
                        const badge = document.querySelector('.fa-bell').parentElement.querySelector('span');
                        if (badge) {
                            badge.textContent = data.notifications.length;
                            badge.classList.remove('hidden');
                        }
                    }
                })
                .catch(error => {
                    console.error('Erreur lors de la vérification des notifications:', error);
                });
        }
        
        // Événements
        document.addEventListener('DOMContentLoaded', function() {
            // Initialiser la navigation
            document.querySelectorAll('.nav-item').forEach(item => {
                item.addEventListener('click', function() {
                    const section = this.dataset.section;
                    showSection(section);
                });
            });
            
            // Actions rapides
            document.querySelectorAll('.quick-action').forEach(action => {
                action.addEventListener('click', function() {
                    const actionType = this.dataset.action;
                    switch(actionType) {
                        case 'nouveau-utilisateur':
                            nouvelUtilisateur();
                            break;
                        case 'nouvelle-classe':
                            nouvelleClasse();
                            break;
                        case 'rapports':
                            genererRapport();
                            break;
                        case 'sauvegarde':
                            lancerSauvegarde();
                            break;
                    }
                });
            });
            
            // Initialiser les graphiques
            initGraphiques();
            
            // Actualiser les stats toutes les 5 minutes
            setInterval(actualiserStats, 300000);
            
            // Vérifier les notifications toutes les 2 minutes
            setInterval(verifierNotifications, 120000);
            
            // Afficher la section par défaut
            showSection('dashboard');
            
            // Gestion du redimensionnement des graphiques
            window.addEventListener('resize', function() {
                Chart.helpers.each(Chart.instances, function(instance) {
                    instance.resize();
                });
            });
        });
        
        // Fonctions utilitaires pour l'admin
        const AdminUtils = {
            // Confirmer une action critique
            confirmerAction: function(message, callback) {
                if (confirm(message)) {
                    callback();
                }
            },
            
            // Afficher un message de statut
            afficherMessage: function(type, message) {
                const alertDiv = document.createElement('div');
                alertDiv.className = `alert alert-${type} fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg`;
                alertDiv.innerHTML = `
                    <div class="flex items-center">
                        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} mr-2"></i>
                        ${message}
                        <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-lg">&times;</button>
                    </div>
                `;
                document.body.appendChild(alertDiv);
                
                // Auto-suppression après 5 secondes
                setTimeout(() => {
                    if (alertDiv.parentElement) {
                        alertDiv.remove();
                    }
                }, 5000);
            },
            
            // Exporter des données
            exporterDonnees: function(type) {
                const url = `ajax/export.php?type=${type}`;
                window.open(url, '_blank');
            },
            
            // Recherche universelle
            rechercherUtilisateur: function(terme) {
                if (terme.length < 3) return;
                
                fetch(`ajax/search.php?q=${encodeURIComponent(terme)}`)
                    .then(response => response.json())
                    .then(data => {
                        // Afficher les résultats de recherche
                        console.log('Résultats de recherche:', data);
                    })
                    .catch(error => {
                        console.error('Erreur de recherche:', error);
                    });
            }
        };
        
        // Sécurité - Déconnexion automatique après inactivité
        let inactivityTimer;
        const INACTIVITY_TIMEOUT = 30 * 60 * 1000; // 30 minutes
        
        function resetInactivityTimer() {
            clearTimeout(inactivityTimer);
            inactivityTimer = setTimeout(() => {
                if (confirm('Votre session va expirer dans 1 minute. Voulez-vous continuer ?')) {
                    resetInactivityTimer();
                } else {
                    window.location.href = '../logout.php';
                }
            }, INACTIVITY_TIMEOUT);
        }
        
        // Réinitialiser le timer à chaque activité
        ['mousedown', 'keydown', 'scroll', 'touchstart'].forEach(event => {
            document.addEventListener(event, resetInactivityTimer, true);
        });
        
        // Démarrer le timer
        resetInactivityTimer();
    </script>
</body>
</html>