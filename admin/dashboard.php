<?php
// =====================================
// admin/dashboard.php - Tableau de bord administrateur complet
// Version fonctionnelle avec notifications améliorées
// =====================================

// 1. Démarrer la session et sécurité
session_start();

// 2. Inclure les fichiers nécessaires
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

// 3. Vérification de l'authentification et des droits
requireAdmin();

// 4. Configuration de la page
$pageTitle = 'Tableau de bord - Administration CSED';
$currentPage = 'dashboard';

// 5. Initialisation des variables
$stats = [];
$dernieres_activites = [];
$notifications_admin = [];
$graphique_data = [];
$alerts = [];

try {
    $pdo = getDatabase();
    
    // ===== STATISTIQUES GÉNÉRALES =====
    $queries = [
        'eleves' => "SELECT COUNT(*) FROM eleves WHERE statut = 'actif'",
        'parents' => "SELECT COUNT(*) FROM parents WHERE statut = 'actif'", 
        'enseignants' => "SELECT COUNT(*) FROM utilisateurs WHERE type_utilisateur = 'enseignant' AND statut = 'actif'",
        'utilisateurs' => "SELECT COUNT(*) FROM utilisateurs WHERE statut = 'actif'",
        'classes' => "SELECT COUNT(*) FROM classes WHERE statut = 'actif'",
        'matieres' => "SELECT COUNT(*) FROM matieres WHERE statut = 'actif'",
        'nouveaux_eleves_mois' => "SELECT COUNT(*) FROM eleves WHERE MONTH(date_inscription) = MONTH(CURRENT_DATE()) AND YEAR(date_inscription) = YEAR(CURRENT_DATE())",
        'notes_saisies_semaine' => "SELECT COUNT(*) FROM notes WHERE DATE(date_saisie) >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)"
    ];
    
    foreach ($queries as $key => $query) {
        try {
            $stmt = $pdo->query($query);
            $stats[$key] = $stmt->fetchColumn() ?: 0;
        } catch (PDOException $e) {
            error_log("Erreur statistique $key: " . $e->getMessage());
            $stats[$key] = 0;
        }
    }
    
    // ===== ÉVOLUTION MENSUELLE (pour graphiques) =====
    $graphique_query = "
        SELECT 
            MONTH(date_inscription) as mois,
            MONTHNAME(date_inscription) as nom_mois,
            COUNT(*) as nombre
        FROM eleves 
        WHERE YEAR(date_inscription) = YEAR(CURRENT_DATE())
        GROUP BY MONTH(date_inscription), MONTHNAME(date_inscription)
        ORDER BY MONTH(date_inscription)
    ";
    
    $stmt = $pdo->query($graphique_query);
    $graphique_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ===== DERNIÈRES ACTIVITÉS =====
    $activites_query = "
        SELECT 
            'inscription_eleve' as type,
            CONCAT(e.prenom, ' ', e.nom) as nom,
            e.date_inscription as date_activite,
            'Nouvelle inscription élève' as description,
            'success' as statut
        FROM eleves e
        WHERE DATE(e.date_inscription) >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
        
        UNION ALL
        
        SELECT 
            'inscription_parent' as type,
            CONCAT(p.prenom, ' ', p.nom) as nom,
            p.date_creation as date_activite,
            'Nouvelle inscription parent' as description,
            'info' as statut
        FROM parents p
        WHERE DATE(p.date_creation) >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
        
        UNION ALL
        
        SELECT 
            'ajout_enseignant' as type,
            CONCAT(u.prenom, ' ', u.nom) as nom,
            u.date_creation as date_activite,
            'Nouvel enseignant ajouté' as description,
            'primary' as statut
        FROM utilisateurs u
        WHERE u.type_utilisateur = 'enseignant' 
        AND DATE(u.date_creation) >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
        
        ORDER BY date_activite DESC
        LIMIT 15
    ";
    
    $stmt = $pdo->query($activites_query);
    $dernieres_activites = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ===== NOTIFICATIONS ADMIN AMÉLIORÉES =====
    $notifications_query = "
        SELECT 
            n.id,
            n.titre,
            n.message,
            n.type,
            n.date_creation,
            n.lu,
            CASE 
                WHEN DATEDIFF(CURRENT_DATE(), DATE(n.date_creation)) = 0 THEN 'Aujourd\\'hui'
                WHEN DATEDIFF(CURRENT_DATE(), DATE(n.date_creation)) = 1 THEN 'Hier'
                ELSE CONCAT(DATEDIFF(CURRENT_DATE(), DATE(n.date_creation)), ' jours')
            END as date_relative
        FROM notifications n
        WHERE n.user_id = ? OR n.type_notification = 'admin'
        ORDER BY n.date_creation DESC
        LIMIT 10
    ";
    
    $stmt = $pdo->prepare($notifications_query);
    $stmt->execute([$_SESSION['user_id']]);
    $notifications_admin = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ===== ALERTES SYSTÈME AMÉLIORÉES =====
    $alerts_queries = [
        // Élèves sans notes depuis 30 jours
        "SELECT COUNT(*) as count, 'Élèves sans notes depuis 30 jours' as message, 'warning' as type 
         FROM eleves e 
         LEFT JOIN notes n ON e.id = n.eleve_id AND DATE(n.date_saisie) >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
         WHERE n.id IS NULL AND e.statut = 'actif'",
        
        // Parents jamais connectés
        "SELECT COUNT(*) as count, 'Parents jamais connectés' as message, 'info' as type
         FROM parents p 
         WHERE p.derniere_connexion IS NULL AND p.statut = 'actif'",
        
        // Classes sans enseignant principal
        "SELECT COUNT(*) as count, 'Classes sans enseignant principal' as message, 'danger' as type
         FROM classes c 
         WHERE c.enseignant_principal_id IS NULL AND c.statut = 'actif'"
    ];
    
    foreach ($alerts_queries as $query) {
        $stmt = $pdo->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result['count'] > 0) {
            $alerts[] = $result;
        }
    }
    
} catch (Exception $e) {
    error_log("Erreur dashboard admin : " . $e->getMessage());
    
    // Utilisation de l'alias défini dans functions.php
    ajouterMessage("Erreur lors du chargement des données du tableau de bord", 'error');
    
    // Valeurs par défaut
    $stats = array_fill_keys(
        ['eleves', 'parents', 'enseignants', 'utilisateurs', 'classes', 'matieres', 'nouveaux_eleves_mois', 'notes_saisies_semaine'], 
        0
    );
}

// ===== FONCTIONS UTILITAIRES =====
function getIconForActivity($type) {
    $icons = [
        'inscription_eleve' => 'fa-user-graduate',
        'inscription_parent' => 'fa-users',
        'ajout_enseignant' => 'fa-chalkboard-teacher',
        'default' => 'fa-info-circle'
    ];
    return $icons[$type] ?? $icons['default'];
}

function getColorForActivity($statut) {
    $colors = [
        'success' => 'text-green-600 bg-green-100',
        'info' => 'text-blue-600 bg-blue-100', 
        'primary' => 'text-purple-600 bg-purple-100',
        'warning' => 'text-yellow-600 bg-yellow-100',
        'danger' => 'text-red-600 bg-red-100'
    ];
    return $colors[$statut] ?? $colors['info'];
}

function formatDateRelative($date) {
    $diff = time() - strtotime($date);
    
    if ($diff < 3600) {
        return 'Il y a ' . floor($diff / 60) . ' min';
    } elseif ($diff < 86400) {
        return 'Il y a ' . floor($diff / 3600) . 'h';
    } elseif ($diff < 2592000) {
        return 'Il y a ' . floor($diff / 86400) . ' jours';
    } else {
        return date('d/m/Y', strtotime($date));
    }
}

// ===== GESTION DES ACTIONS AJAX =====
if (isset($_GET['action']) && $_GET['action'] === 'get_stats') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'graphique_data' => $graphique_data,
        'alerts' => $alerts,
        'notifications' => $notifications_admin
    ]);
    exit;
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= securiser($pageTitle) ?></title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Chart.js pour les graphiques -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .admin-card { 
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }
        
        .admin-card:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 20px 40px -10px rgba(0,0,0,0.15);
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05));
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .sidebar-glass {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .nav-glass {
            background: rgba(30, 58, 138, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .animate-fade-in {
            animation: fadeIn 0.6s ease-out;
        }
        
        .animate-slide-up {
            animation: slideUp 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .pulse-ring {
            animation: pulse-ring 1.25s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
        }
        
        @keyframes pulse-ring {
            0% { transform: scale(.33); }
            80%, 100% { opacity: 0; }
        }
        
        .notification-dot {
            width: 8px;
            height: 8px;
            background: #ef4444;
            border-radius: 50%;
            position: absolute;
            top: -2px;
            right: -2px;
        }
        
        .sidebar-item {
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
        }
        
        .sidebar-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .sidebar-item:hover::before {
            left: 100%;
        }
        
        .progress-bar {
            background: linear-gradient(90deg, #4f46e5, #06b6d4);
            height: 4px;
            border-radius: 2px;
            transition: width 1s ease;
        }
    </style>
</head>

<body>
    <!-- Navigation principale -->
    <nav class="nav-glass text-white shadow-2xl fixed w-full top-0 z-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <i class="fas fa-school text-2xl mr-3 text-blue-300"></i>
                        <div>
                            <h1 class="text-xl font-bold">CSED - Administration</h1>
                            <p class="text-xs text-blue-200">Cours Secondaire Élites Divo</p>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center space-x-6">
                    <!-- Indicateurs temps réel -->
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center text-sm">
                            <div class="w-2 h-2 bg-green-400 rounded-full mr-2 pulse-ring"></div>
                            <span class="text-blue-200">En ligne</span>
                        </div>
                        <div class="text-sm text-blue-200">
                            <?= date('d/m/Y H:i') ?>
                        </div>
                    </div>
                    
                    <!-- Notifications -->
                    <div class="relative">
                        <button id="notificationBtn" class="relative p-2 rounded-lg hover:bg-blue-800 transition-colors">
                            <i class="fas fa-bell text-lg"></i>
                            <?php if (!empty($notifications_admin)): ?>
                                <div class="notification-dot animate-pulse"></div>
                            <?php endif; ?>
                        </button>
                        
                        <!-- Dropdown notifications -->
                        <div id="notificationDropdown" class="absolute right-0 mt-2 w-80 glass-effect rounded-xl shadow-2xl hidden">
                            <div class="p-4 border-b border-gray-200">
                                <h3 class="font-semibold text-gray-900">Notifications</h3>
                            </div>
                            <div class="max-h-96 overflow-y-auto">
                                <?php if (empty($notifications_admin)): ?>
                                    <div class="p-4 text-center text-gray-500">
                                        <i class="fas fa-bell-slash text-2xl mb-2"></i>
                                        <p>Aucune notification</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($notifications_admin as $notif): ?>
                                        <div class="p-3 border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                            <div class="flex items-start">
                                                <div class="w-2 h-2 bg-blue-500 rounded-full mt-2 mr-3 <?= !$notif['lu'] ? 'opacity-100' : 'opacity-0' ?>"></div>
                                                <div class="flex-1">
                                                    <p class="text-sm font-medium text-gray-900"><?= securiser($notif['titre']) ?></p>
                                                    <p class="text-xs text-gray-600 mt-1"><?= securiser($notif['message']) ?></p>
                                                    <p class="text-xs text-gray-400 mt-1"><?= $notif['date_relative'] ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Menu utilisateur -->
                    <div class="flex items-center space-x-3">
                        <div class="text-right">
                            <p class="text-sm font-medium">Bienvenue,</p>
                            <p class="text-xs text-blue-200"><?= securiser($_SESSION['prenoms'] ?? 'Admin') ?></p>
                        </div>
                        <div class="w-10 h-10 bg-gradient-to-r from-blue-400 to-purple-500 rounded-full flex items-center justify-center text-white font-medium">
                            <?= strtoupper(substr(securiser($_SESSION['prenoms'] ?? 'A'), 0, 1)) ?>
                        </div>
                        <a href="../logout.php" class="bg-red-500 hover:bg-red-600 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                            <i class="fas fa-sign-out-alt mr-2"></i>Déconnexion
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Espace pour navigation fixe -->
    <div class="h-16"></div>

    <div class="flex min-h-screen">
        <!-- Sidebar améliorée -->
        <div class="w-72 sidebar-glass text-white shadow-2xl fixed h-full overflow-y-auto">
            <div class="p-6">
                <!-- Titre sidebar -->
                <div class="mb-8">
                    <h2 class="text-lg font-bold text-white mb-2">Menu Administration</h2>
                    <div class="w-full bg-white bg-opacity-20 rounded-full h-1">
                        <div class="progress-bar w-3/4 h-1 rounded-full"></div>
                    </div>
                </div>
                
                <nav class="space-y-2">
                    <!-- Dashboard -->
                    <a href="dashboard.php" class="sidebar-item flex items-center px-4 py-3 text-white bg-blue-600 bg-opacity-80 rounded-xl font-medium">
                        <i class="fas fa-tachometer-alt mr-3 w-5"></i>
                        <span>Tableau de bord</span>
                        <i class="fas fa-chevron-right ml-auto"></i>
                    </a>
                    
                    <!-- Gestion des utilisateurs -->
                    <div class="space-y-1">
                        <div class="text-xs uppercase tracking-wider text-blue-200 font-semibold px-4 py-2">
                            Gestion Utilisateurs
                        </div>
                        <a href="../espace-eleves.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-user-graduate mr-3 w-5"></i>
                            <span>Élèves</span>
                            <span class="ml-auto bg-green-500 text-white text-xs px-2 py-1 rounded-full"><?= $stats['eleves'] ?></span>
                        </a>
                        <a href="../espace-parents.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-users mr-3 w-5"></i>
                            <span>Parents</span>
                            <span class="ml-auto bg-blue-500 text-white text-xs px-2 py-1 rounded-full"><?= $stats['parents'] ?></span>
                        </a>
                        <a href="../espace-enseignants.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-chalkboard-teacher mr-3 w-5"></i>
                            <span>Enseignants</span>
                            <span class="ml-auto bg-purple-500 text-white text-xs px-2 py-1 rounded-full"><?= $stats['enseignants'] ?></span>
                        </a>
                    </div>
                    
                    <!-- Gestion académique -->
                    <div class="space-y-1">
                        <div class="text-xs uppercase tracking-wider text-blue-200 font-semibold px-4 py-2">
                            Gestion Académique
                        </div>
                        <a href="../classes_manage.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-school mr-3 w-5"></i>
                            <span>Classes</span>
                            <span class="ml-auto bg-indigo-500 text-white text-xs px-2 py-1 rounded-full"><?= $stats['classes'] ?></span>
                        </a>
                        <a href="../notes_manage.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-clipboard-list mr-3 w-5"></i>
                            <span>Notes & Évaluations</span>
                        </a>
                        <a href="../matieres_manage.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-book mr-3 w-5"></i>
                            <span>Matières</span>
                            <span class="ml-auto bg-yellow-500 text-white text-xs px-2 py-1 rounded-full"><?= $stats['matieres'] ?></span>
                        </a>
                    </div>
                    
                    <!-- Gestion de contenu -->
                    <div class="space-y-1">
                        <div class="text-xs uppercase tracking-wider text-blue-200 font-semibold px-4 py-2">
                            Gestion Contenu
                        </div>
                        <a href="../gestion_albums.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-images mr-3 w-5"></i>
                            <span>Albums Photos</span>
                        </a>
                        <a href="../gestion_annonces.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-bullhorn mr-3 w-5"></i>
                            <span>Annonces</span>
                        </a>
                        <a href="../gestion_articles.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-newspaper mr-3 w-5"></i>
                            <span>Articles</span>
                        </a>
                        <a href="../gestion_videos.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-video mr-3 w-5"></i>
                            <span>Vidéos</span>
                        </a>
                    </div>
                    
                    <!-- Rapports et statistiques -->
                    <div class="space-y-1">
                        <div class="text-xs uppercase tracking-wider text-blue-200 font-semibold px-4 py-2">
                            Rapports & Analytics
                        </div>
                        <a href="../rapports.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-chart-line mr-3 w-5"></i>
                            <span>Rapports</span>
                        </a>
                        <a href="../statistiques.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-analytics mr-3 w-5"></i>
                            <span>Statistiques</span>
                        </a>
                        <a href="../parametres.php" class="sidebar-item flex items-center px-4 py-3 text-blue-100 hover:text-white hover:bg-white hover:bg-opacity-20 rounded-xl transition-all">
                            <i class="fas fa-cog mr-3 w-5"></i>
                            <span>Paramètres</span>
                        </a>
                    </div>
                </nav>
            </div>
        </div>

        <!-- Contenu principal -->
        <div class="flex-1 ml-72">
            <div class="p-8">
                <!-- En-tête avec alertes -->
                <?php if (!empty($alerts)): ?>
                    <div class="mb-6 space-y-3">
                        <?php foreach ($alerts as $alert): ?>
                            <div class="glass-effect border-l-4 border-<?= $alert['type'] == 'danger' ? 'red' : ($alert['type'] == 'warning' ? 'yellow' : 'blue') ?>-500 p-4 rounded-r-xl">
                                <div class="flex items-center">
                                    <div class="p-2 bg-<?= $alert['type'] == 'danger' ? 'red' : ($alert['type'] == 'warning' ? 'yellow' : 'blue') ?>-100 rounded-lg mr-3">
                                        <i class="fas fa-<?= $alert['type'] == 'danger' ? 'exclamation-triangle' : ($alert['type'] == 'warning' ? 'exclamation-circle' : 'info-circle') ?> text-<?= $alert['type'] == 'danger' ? 'red' : ($alert['type'] == 'warning' ? 'yellow' : 'blue') ?>-600"></i>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-900"><?= $alert['count'] ?> <?= $alert['message'] ?></p>
                                        <p class="text-sm text-gray-600">Action recommandée</p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Titre principal -->
                <div class="mb-8 animate-fade-in">
                    <h1 class="text-4xl font-bold text-white mb-2">Tableau de bord</h1>
                    <p class="text-blue-200 text-lg">Vue d'ensemble de l'école Cours Secondaire Élites Divo</p>
                    <div class="flex items-center mt-4 text-blue-200">
                        <i class="fas fa-calendar-alt mr-2"></i>
                        <span>Dernière mise à jour: <?= date('d/m/Y à H:i') ?></span>
                        <button id="refreshBtn" class="ml-4 px-3 py-1 bg-white bg-opacity-20 rounded-lg hover:bg-opacity-30 transition-colors">
                            <i class="fas fa-sync-alt mr-1"></i>Actualiser
                        </button>
                    </div>
                </div>

                <!-- Statistiques principales -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Élèves -->
                    <div class="admin-card stat-card p-6 rounded-2xl text-white animate-slide-up" style="animation-delay: 0.1s">
                        <div class="flex items-center justify-between mb-4">
                            <div class="p-3 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl shadow-lg">
                                <i class="fas fa-user-graduate text-2xl"></i>
                            </div>
                            <div class="text-right">
                                <p class="text-3xl font-bold" id="stat-eleves"><?= $stats['eleves'] ?></p>
                                <p class="text-blue-200 text-sm">Total Élèves</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-blue-200 text-sm">Ce mois:</span>
                            <span class="text-green-300 font-medium">+<?= $stats['nouveaux_eleves_mois'] ?></span>
                        </div>
                        <div class="mt-2 w-full bg-blue-900 bg-opacity-50 rounded-full h-1">
                            <div class="bg-gradient-to-r from-blue-400 to-blue-300 h-1 rounded-full" style="width: 75%"></div>
                        </div>
                    </div>

                    <!-- Parents -->
                    <div class="admin-card stat-card p-6 rounded-2xl text-white animate-slide-up" style="animation-delay: 0.2s">
                        <div class="flex items-center justify-between mb-4">
                            <div class="p-3 bg-gradient-to-r from-green-500 to-green-600 rounded-xl shadow-lg">
                                <i class="fas fa-users text-2xl"></i>
                            </div>
                            <div class="text-right">
                                <p class="text-3xl font-bold" id="stat-parents"><?= $stats['parents'] ?></p>
                                <p class="text-blue-200 text-sm">Parents</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-blue-200 text-sm">Actifs:</span>
                            <span class="text-green-300 font-medium"><?= $stats['parents'] ?></span>
                        </div>
                        <div class="mt-2 w-full bg-green-900 bg-opacity-50 rounded-full h-1">
                            <div class="bg-gradient-to-r from-green-400 to-green-300 h-1 rounded-full" style="width: 65%"></div>
                        </div>
                    </div>

                    <!-- Enseignants -->
                    <div class="admin-card stat-card p-6 rounded-2xl text-white animate-slide-up" style="animation-delay: 0.3s">
                        <div class="flex items-center justify-between mb-4">
                            <div class="p-3 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl shadow-lg">
                                <i class="fas fa-chalkboard-teacher text-2xl"></i>
                            </div>
                            <div class="text-right">
                                <p class="text-3xl font-bold" id="stat-enseignants"><?= $stats['enseignants'] ?></p>
                                <p class="text-blue-200 text-sm">Enseignants</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-blue-200 text-sm">Classes:</span>
                            <span class="text-green-300 font-medium"><?= $stats['classes'] ?></span>
                        </div>
                        <div class="mt-2 w-full bg-purple-900 bg-opacity-50 rounded-full h-1">
                            <div class="bg-gradient-to-r from-purple-400 to-purple-300 h-1 rounded-full" style="width: 85%"></div>
                        </div>
                    </div>

                    <!-- Total Utilisateurs -->
                    <div class="admin-card stat-card p-6 rounded-2xl text-white animate-slide-up" style="animation-delay: 0.4s">
                        <div class="flex items-center justify-between mb-4">
                            <div class="p-3 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl shadow-lg">
                                <i class="fas fa-user text-2xl"></i>
                            </div>
                            <div class="text-right">
                                <p class="text-3xl font-bold" id="stat-utilisateurs"><?= $stats['utilisateurs'] ?></p>
                                <p class="text-blue-200 text-sm">Utilisateurs</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-blue-200 text-sm">Total:</span>
                            <span class="text-green-300 font-medium"><?= $stats['utilisateurs'] ?></span>
                        </div>
                        <div class="mt-2 w-full bg-orange-900 bg-opacity-50 rounded-full h-1">
                            <div class="bg-gradient-to-r from-orange-400 to-orange-300 h-1 rounded-full" style="width: 90%"></div>
                        </div>
                    </div>
                </div>

                <!-- Statistiques secondaires -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="glass-effect p-6 rounded-2xl">
                        <div class="flex items-center">
                            <div class="p-3 bg-indigo-100 rounded-lg mr-4">
                                <i class="fas fa-graduation-cap text-indigo-600 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-2xl font-bold text-gray-900"><?= $stats['classes'] ?></p>
                                <p class="text-sm text-gray-600">Classes actives</p>
                            </div>
                        </div>
                    </div>

                    <div class="glass-effect p-6 rounded-2xl">
                        <div class="flex items-center">
                            <div class="p-3 bg-yellow-100 rounded-lg mr-4">
                                <i class="fas fa-book text-yellow-600 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-2xl font-bold text-gray-900"><?= $stats['matieres'] ?></p>
                                <p class="text-sm text-gray-600">Matières enseignées</p>
                            </div>
                        </div>
                    </div>

                    <div class="glass-effect p-6 rounded-2xl">
                        <div class="flex items-center">
                            <div class="p-3 bg-teal-100 rounded-lg mr-4">
                                <i class="fas fa-calendar-week text-teal-600 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-2xl font-bold text-gray-900"><?= $stats['notes_saisies_semaine'] ?></p>
                                <p class="text-sm text-gray-600">Notes cette semaine</p>
                            </div>
                        </div>
                    </div>

                    <div class="glass-effect p-6 rounded-2xl">
                        <div class="flex items-center">
                            <div class="p-3 bg-pink-100 rounded-lg mr-4">
                                <i class="fas fa-user-plus text-pink-600 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-2xl font-bold text-gray-900"><?= $stats['nouveaux_eleves_mois'] ?></p>
                                <p class="text-sm text-gray-600">Nouveaux ce mois</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contenu en deux colonnes -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Graphique des inscriptions -->
                    <div class="glass-effect p-6 rounded-2xl">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-semibold text-gray-900">Évolution des inscriptions</h3>
                            <div class="flex items-center space-x-2">
                                <div class="w-3 h-3 bg-blue-500 rounded-full"></div>
                                <span class="text-sm text-gray-600">2024</span>
                            </div>
                        </div>
                        <div class="h-64">
                            <canvas id="inscriptionsChart"></canvas>
                        </div>
                    </div>

                    <!-- Actions rapides -->
                    <div class="glass-effect p-6 rounded-2xl">
                        <h3 class="text-lg font-semibold text-gray-900 mb-6">Actions rapides</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <a href="../espace-eleves.php?action=add" class="group flex flex-col items-center p-6 border-2 border-gray-200 rounded-xl hover:border-blue-500 hover:bg-blue-50 transition-all duration-300">
                                <div class="p-3 bg-blue-100 group-hover:bg-blue-200 rounded-xl mb-3 transition-colors">
                                    <i class="fas fa-user-plus text-blue-600 text-2xl"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700 group-hover:text-blue-700">Nouvel élève</span>
                            </a>

                            <a href="../espace-enseignants.php?action=add" class="group flex flex-col items-center p-6 border-2 border-gray-200 rounded-xl hover:border-purple-500 hover:bg-purple-50 transition-all duration-300">
                                <div class="p-3 bg-purple-100 group-hover:bg-purple-200 rounded-xl mb-3 transition-colors">
                                    <i class="fas fa-plus-circle text-purple-600 text-2xl"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700 group-hover:text-purple-700">Nouvel enseignant</span>
                            </a>

                            <a href="../classes_manage.php?action=add" class="group flex flex-col items-center p-6 border-2 border-gray-200 rounded-xl hover:border-green-500 hover:bg-green-50 transition-all duration-300">
                                <div class="p-3 bg-green-100 group-hover:bg-green-200 rounded-xl mb-3 transition-colors">
                                    <i class="fas fa-school text-green-600 text-2xl"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700 group-hover:text-green-700">Nouvelle classe</span>
                            </a>

                            <a href="../notes_manage.php" class="group flex flex-col items-center p-6 border-2 border-gray-200 rounded-xl hover:border-yellow-500 hover:bg-yellow-50 transition-all duration-300">
                                <div class="p-3 bg-yellow-100 group-hover:bg-yellow-200 rounded-xl mb-3 transition-colors">
                                    <i class="fas fa-clipboard-list text-yellow-600 text-2xl"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700 group-hover:text-yellow-700">Saisir des notes</span>
                            </a>

                            <a href="../gestion_annonces.php?action=add" class="group flex flex-col items-center p-6 border-2 border-gray-200 rounded-xl hover:border-red-500 hover:bg-red-50 transition-all duration-300">
                                <div class="p-3 bg-red-100 group-hover:bg-red-200 rounded-xl mb-3 transition-colors">
                                    <i class="fas fa-bullhorn text-red-600 text-2xl"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700 group-hover:text-red-700">Nouvelle annonce</span>
                            </a>

                            <a href="../rapports.php" class="group flex flex-col items-center p-6 border-2 border-gray-200 rounded-xl hover:border-indigo-500 hover:bg-indigo-50 transition-all duration-300">
                                <div class="p-3 bg-indigo-100 group-hover:bg-indigo-200 rounded-xl mb-3 transition-colors">
                                    <i class="fas fa-chart-line text-indigo-600 text-2xl"></i>
                                </div>
                                <span class="text-sm font-medium text-gray-700 group-hover:text-indigo-700">Voir rapports</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Activités récentes et tâches -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Dernières activités -->
                    <div class="lg:col-span-2 glass-effect p-6 rounded-2xl">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-semibold text-gray-900">Activités récentes</h3>
                            <a href="../logs.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Voir tout</a>
                        </div>
                        
                        <div class="space-y-4 max-h-96 overflow-y-auto custom-scrollbar">
                            <?php if (empty($dernieres_activites)): ?>
                                <div class="text-center py-8">
                                    <i class="fas fa-history text-4xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500">Aucune activité récente</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($dernieres_activites as $activite): ?>
                                    <div class="flex items-start p-4 bg-white bg-opacity-50 rounded-xl hover:bg-opacity-75 transition-all duration-300">
                                        <div class="p-2 <?= getColorForActivity($activite['statut']) ?> rounded-lg mr-4 flex-shrink-0">
                                            <i class="fas <?= getIconForActivity($activite['type']) ?>"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 truncate">
                                                <?= securiser($activite['nom']) ?>
                                            </p>
                                            <p class="text-xs text-gray-600 mt-1">
                                                <?= securiser($activite['description']) ?>
                                            </p>
                                            <p class="text-xs text-gray-400 mt-1">
                                                <?= formatDateRelative($activite['date_activite']) ?>
                                            </p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-<?= $activite['statut'] == 'success' ? 'green' : ($activite['statut'] == 'info' ? 'blue' : 'purple') ?>-100 text-<?= $activite['statut'] == 'success' ? 'green' : ($activite['statut'] == 'info' ? 'blue' : 'purple') ?>-800">
                                                <?= ucfirst($activite['statut']) ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Tâches et rappels -->
                    <div class="glass-effect p-6 rounded-2xl">
                        <h3 class="text-lg font-semibold text-gray-900 mb-6">Tâches importantes</h3>
                        
                        <div class="space-y-4">
                            <!-- Tâche 1 -->
                            <div class="p-4 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 rounded-r-xl">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <i class="fas fa-exclamation-triangle text-red-500 mr-2"></i>
                                        <span class="text-sm font-medium text-gray-900">Réunion parents</span>
                                    </div>
                                    <span class="text-xs text-red-600 bg-red-200 px-2 py-1 rounded-full">Urgent</span>
                                </div>
                                <p class="text-xs text-gray-600 mt-2">Organiser la réunion trimestrielle</p>
                                <p class="text-xs text-gray-400 mt-1">Échéance: Vendredi</p>
                            </div>

                            <!-- Tâche 2 -->
                            <div class="p-4 bg-gradient-to-r from-yellow-50 to-yellow-100 border-l-4 border-yellow-500 rounded-r-xl">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <i class="fas fa-calendar-check text-yellow-500 mr-2"></i>
                                        <span class="text-sm font-medium text-gray-900">Planning examens</span>
                                    </div>
                                    <span class="text-xs text-yellow-600 bg-yellow-200 px-2 py-1 rounded-full">En cours</span>
                                </div>
                                <p class="text-xs text-gray-600 mt-2">Finaliser les dates d'examens</p>
                                <p class="text-xs text-gray-400 mt-1">Échéance: Lundi</p>
                            </div>

                            <!-- Tâche 3 -->
                            <div class="p-4 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 rounded-r-xl">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                        <span class="text-sm font-medium text-gray-900">Rapport mensuel</span>
                                    </div>
                                    <span class="text-xs text-green-600 bg-green-200 px-2 py-1 rounded-full">Terminé</span>
                                </div>
                                <p class="text-xs text-gray-600 mt-2">Rapport d'activités envoyé</p>
                                <p class="text-xs text-gray-400 mt-1">Complété hier</p>
                            </div>

                            <!-- Bouton d'action -->
                            <div class="pt-4">
                                <button class="w-full bg-gradient-to-r from-blue-500 to-blue-600 text-white py-2 px-4 rounded-xl hover:from-blue-600 hover:to-blue-700 transition-all duration-300 font-medium">
                                    <i class="fas fa-plus mr-2"></i>Ajouter une tâche
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Styles CSS personnalisés -->
    <style>
        .custom-scrollbar {
            scrollbar-width: thin;
            scrollbar-color: rgba(156, 163, 175, 0.5) transparent;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: rgba(156, 163, 175, 0.5);
            border-radius: 20px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background-color: rgba(156, 163, 175, 0.8);
        }
    </style>

    <!-- Scripts JavaScript -->
    <script>
        // =====================================
        // DASHBOARD ADMIN - SCRIPTS INTERACTIFS
        // =====================================

        document.addEventListener('DOMContentLoaded', function() {
            console.log('🚀 Dashboard Admin: Initialisation...');

            // ===== CONFIGURATION =====
            const CONFIG = {
                REFRESH_INTERVAL: 60000, // 1 minute
                CHART_COLORS: [
                    'rgba(59, 130, 246, 0.8)',
                    'rgba(16, 185, 129, 0.8)',
                    'rgba(139, 92, 246, 0.8)',
                    'rgba(245, 101, 101, 0.8)'
                ]
            };

            // ===== DONNÉES POUR GRAPHIQUES =====
            const graphiqueData = <?= json_encode($graphique_data) ?>;
            console.log('📊 Données graphique:', graphiqueData);

            // ===== INITIALISATION DES COMPOSANTS =====
            initAnimations();
            initNotifications();
            initGraphiques();
            initActions();
            initRefreshSystem();

            // ===== ANIMATIONS =====
            function initAnimations() {
                // Animation des cartes statistiques
                const cards = document.querySelectorAll('.admin-card');
                cards.forEach((card, index) => {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(30px)';
                    
                    setTimeout(() => {
                        card.style.transition = 'all 0.6s ease';
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                    }, index * 100);
                });

                // Animation des éléments au scroll
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('animate-fade-in');
                        }
                    });
                }, {
                    threshold: 0.1
                });

                document.querySelectorAll('.glass-effect').forEach(el => {
                    observer.observe(el);
                });

                console.log('✨ Animations initialisées');
            }

            // ===== SYSTÈME DE NOTIFICATIONS =====
            function initNotifications() {
                const notificationBtn = document.getElementById('notificationBtn');
                const notificationDropdown = document.getElementById('notificationDropdown');

                if (notificationBtn && notificationDropdown) {
                    notificationBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        notificationDropdown.classList.toggle('hidden');
                    });

                    // Fermer en cliquant ailleurs
                    document.addEventListener('click', function() {
                        if (!notificationDropdown.classList.contains('hidden')) {
                            notificationDropdown.classList.add('hidden');
                        }
                    });

                    // Empêcher la fermeture en cliquant dans le dropdown
                    notificationDropdown.addEventListener('click', function(e) {
                        e.stopPropagation();
                    });
                }

                console.log('🔔 Système de notifications initialisé');
            }

            // ===== GRAPHIQUES AVEC CHART.JS =====
            function initGraphiques() {
                const ctx = document.getElementById('inscriptionsChart');
                if (!ctx || !graphiqueData.length) {
                    console.warn('⚠️ Graphique non disponible - données manquantes');
                    return;
                }

                const labels = graphiqueData.map(data => data.nom_mois || `Mois ${data.mois}`);
                const values = graphiqueData.map(data => data.nombre);

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Nouvelles inscriptions',
                            data: values,
                            borderColor: 'rgba(59, 130, 246, 1)',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: 'rgba(59, 130, 246, 1)',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 6,
                            pointHoverRadius: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleColor: '#fff',
                                bodyColor: '#fff',
                                borderColor: 'rgba(59, 130, 246, 1)',
                                borderWidth: 1,
                                cornerRadius: 8
                            }
                        },
                        scales: {
                            x: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    color: '#6B7280'
                                }
                            },
                            y: {
                                grid: {
                                    color: 'rgba(107, 114, 128, 0.1)'
                                },
                                ticks: {
                                    color: '#6B7280',
                                    beginAtZero: true
                                }
                            }
                        },
                        interaction: {
                            intersect: false,
                            mode: 'index'
                        }
                    }
                });

                console.log('📈 Graphiques initialisés');
            }

            // ===== ACTIONS INTERACTIVES =====
            function initActions() {
                // Animations hover sur les actions rapides
                document.querySelectorAll('.group').forEach(element => {
                    element.addEventListener('mouseenter', function() {
                        this.style.transform = 'scale(1.05)';
                    });

                    element.addEventListener('mouseleave', function() {
                        this.style.transform = 'scale(1)';
                    });
                });

                // Gestion des clics sur les statistiques
                document.querySelectorAll('.stat-card').forEach(card => {
                    card.addEventListener('click', function() {
                        const statType = this.querySelector('i').className;
                        if (statType.includes('user-graduate')) {
                            window.location.href = '../espace-eleves.php';
                        } else if (statType.includes('users')) {
                            window.location.href = '../espace-parents.php';
                        } else if (statType.includes('chalkboard-teacher')) {
                            window.location.href = '../espace-enseignants.php';
                        }
                    });

                    card.style.cursor = 'pointer';
                });

                console.log('🔧 Actions interactives initialisées');
            }

            // ===== SYSTÈME DE RAFRAÎCHISSEMENT =====
            function initRefreshSystem() {
                const refreshBtn = document.getElementById('refreshBtn');
                
                if (refreshBtn) {
                    refreshBtn.addEventListener('click', function() {
                        refreshDashboard();
                    });
                }

                // Rafraîchissement automatique
                setInterval(refreshDashboard, CONFIG.REFRESH_INTERVAL);

                console.log('🔄 Système de rafraîchissement initialisé');
            }

            async function refreshDashboard() {
                const refreshBtn = document.getElementById('refreshBtn');
                const icon = refreshBtn.querySelector('i');
                
                // Animation de chargement
                icon.classList.add('fa-spin');
                refreshBtn.disabled = true;

                try {
                    const response = await fetch('dashboard.php?action=get_stats');
                    const data = await response.json();

                    if (data.success) {
                        // Mettre à jour les statistiques
                        updateStats(data.stats);
                        showNotification('Données mises à jour avec succès', 'success');
                    } else {
                        throw new Error('Erreur lors de la récupération des données');
                    }
                } catch (error) {
                    console.error('Erreur refresh:', error);
                    showNotification('Erreur lors de la mise à jour', 'error');
                } finally {
                    // Arrêter l'animation
                    setTimeout(() => {
                        icon.classList.remove('fa-spin');
                        refreshBtn.disabled = false;
                    }, 1000);
                }
            }

            function updateStats(newStats) {
                Object.keys(newStats).forEach(key => {
                    const element = document.getElementById(`stat-${key}`);
                    if (element) {
                        // Animation de mise à jour
                        element.style.transform = 'scale(1.1)';
                        element.style.transition = 'transform 0.3s ease';
                        
                        setTimeout(() => {
                            element.textContent = newStats[key];
                            element.style.transform = 'scale(1)';
                        }, 150);
                    }
                });
            }

            // ===== FONCTION D'AFFICHAGE DES NOTIFICATIONS =====
            function showNotification(message, type = 'info') {
                const notification = document.createElement('div');
                notification.className = `fixed top-20 right-4 z-50 p-4 rounded-xl shadow-2xl max-w-sm transform translate-x-full transition-all duration-300 ${
                    type === 'success' ? 'bg-green-500 text-white' : 
                    type === 'error' ? 'bg-red-500 text-white' : 
                    type === 'warning' ? 'bg-yellow-500 text-white' :
                    'bg-blue-500 text-white'
                }`;

                notification.innerHTML = `
                    <div class="flex items-center">
                        <i class="fas fa-${
                            type === 'success' ? 'check-circle' : 
                            type === 'error' ? 'exclamation-circle' : 
                            type === 'warning' ? 'exclamation-triangle' :
                            'info-circle'
                        } mr-2"></i>
                        <span>${message}</span>
                        <button onclick="this.parentElement.parentElement.remove()" class="ml-3 text-white hover:text-gray-200">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;

                document.body.appendChild(notification);

                // Animation d'entrée
                setTimeout(() => {
                    notification.style.transform = 'translateX(0)';
                }, 10);

                // Suppression automatique après 4 secondes
                setTimeout(() => {
                    notification.style.transform = 'translateX(full)';
                    setTimeout(() => notification.remove(), 300);
                }, 4000);
            }

            // ===== GESTION DES ERREURS GLOBALES =====
            window.addEventListener('error', function(event) {
                console.error('Erreur JavaScript:', event.error);
                showNotification('Une erreur inattendue s\'est produite', 'error');
            });

            window.addEventListener('unhandledrejection', function(event) {
                console.error('Promesse rejetée:', event.reason);
                showNotification('Erreur de connexion au serveur', 'error');
            });

            // ===== FONCTIONS UTILITAIRES =====
            window.dashboardUtils = {
                showNotification,
                refreshDashboard,
                updateStats
            };

            console.log('✅ Dashboard Admin: Initialisation terminée avec succès');
        });

        // ===== FONCTIONS GLOBALES POUR LES ACTIONS RAPIDES =====
        function navigateTo(url) {
            window.location.href = url;
        }

        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('hidden');
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('hidden');
            }
        }

        // ===== GESTION DU RESPONSIVE =====
        window.addEventListener('resize', function() {
            // Réajustement des graphiques
            if (window.Chart && window.Chart.instances) {
                Object.values(window.Chart.instances).forEach(chart => {
                    chart.resize();
                });
            }
        });

        // ===== FONCTIONS DE DÉBOGAGE (DÉVELOPPEMENT) =====
        if (window.location.hostname === 'localhost' || window.location.hostname.includes('127.0.0.1')) {
            window.debugDashboard = {
                showStats: () => console.table(<?= json_encode($stats) ?>),
                showActivities: () => console.table(<?= json_encode($dernieres_activites) ?>),
                triggerRefresh: () => window.dashboardUtils.refreshDashboard(),
                showNotification: (msg, type) => window.dashboardUtils.showNotification(msg, type),
                graphData: <?= json_encode($graphique_data) ?>
            };
            console.log('🔧 Fonctions de débogage disponibles via window.debugDashboard');
        }
    </script>
</body>
</html>

<?php
// =====================================
// FONCTIONS UTILITAIRES POUR LE DASHBOARD
// =====================================

/**
 * Génère un rapport rapide des statistiques
 */
function generateQuickReport() {
    global $pdo, $stats;
    
    $report = [
        'date_generation' => date('Y-m-d H:i:s'),
        'statistiques' => $stats,
        'tendances' => [
            'croissance_eleves' => calculateGrowthRate('eleves'),
            'activite_enseignants' => calculateTeacherActivity(),
            'engagement_parents' => calculateParentEngagement()
        ]
    ];
    
    return $report;
}

/**
 * Calcule le taux de croissance pour une entité donnée
 */
function calculateGrowthRate($entity) {
    global $pdo;
    
    try {
        $table = $entity;
        $dateColumn = $entity === 'eleves' ? 'date_inscription' : 'date_creation';
        
        $query = "
            SELECT 
                COUNT(*) as total_mois_actuel,
                (SELECT COUNT(*) FROM {$table} WHERE MONTH({$dateColumn}) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH) AND YEAR({$dateColumn}) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)) as total_mois_precedent
            FROM {$table} 
            WHERE MONTH({$dateColumn}) = MONTH(CURRENT_DATE()) AND YEAR({$dateColumn}) = YEAR(CURRENT_DATE())
        ";
        
        $stmt = $pdo->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total_mois_precedent'] > 0) {
            return round((($result['total_mois_actuel'] - $result['total_mois_precedent']) / $result['total_mois_precedent']) * 100, 2);
        }
        
        return $result['total_mois_actuel'] > 0 ? 100 : 0;
        
    } catch (Exception $e) {
        error_log("Erreur calcul croissance {$entity}: " . $e->getMessage());
        return 0;
    }
}

/**
 * Calcule l'activité des enseignants
 */
function calculateTeacherActivity() {
    global $pdo;
    
    try {
        $query = "
            SELECT 
                COUNT(DISTINCT u.id) as enseignants_actifs,
                COUNT(n.id) as notes_saisies_semaine
            FROM utilisateurs u
            LEFT JOIN notes n ON u.id = n.enseignant_id AND DATE(n.date_saisie) >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)
            WHERE u.type_utilisateur = 'enseignant' AND u.statut = 'actif'
        ";
        
        $stmt = $pdo->query($query);
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Erreur calcul activité enseignants: " . $e->getMessage());
        return ['enseignants_actifs' => 0, 'notes_saisies_semaine' => 0];
    }
}

/**
 * Calcule l'engagement des parents
 */
function calculateParentEngagement() {
    global $pdo;
    
    try {
        $query = "
            SELECT 
                COUNT(*) as total_parents,
                COUNT(CASE WHEN derniere_connexion >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY) THEN 1 END) as parents_actifs_30j,
                COUNT(CASE WHEN derniere_connexion IS NULL THEN 1 END) as parents_jamais_connectes
            FROM parents 
            WHERE statut = 'actif'
        ";
        
        $stmt = $pdo->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $result['taux_engagement'] = $result['total_parents'] > 0 ? 
            round(($result['parents_actifs_30j'] / $result['total_parents']) * 100, 2) : 0;
            
        return $result;
        
    } catch (Exception $e) {
        error_log("Erreur calcul engagement parents: " . $e->getMessage());
        return [
            'total_parents' => 0,
            'parents_actifs_30j' => 0,
            'parents_jamais_connectes' => 0,
            'taux_engagement' => 0
        ];
    }
}

// ===== EXPORT DES DONNÉES (OPTIONNEL) =====
if (isset($_GET['export']) && $_GET['export'] === 'json') {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="dashboard_stats_' . date('Y-m-d_H-i-s') . '.json"');
    
    $exportData = [
        'timestamp' => time(),
        'date' => date('Y-m-d H:i:s'),
        'ecole' => 'Cours Secondaire Élites Divo',
        'statistiques' => $stats,
        'activites_recentes' => $dernieres_activites,
        'graphique_donnees' => $graphique_data,
        'rapport_complet' => generateQuickReport()
    ];
    
    echo json_encode($exportData, JSON_PRETTY_PRINT);
    exit;
}

// ===== LOG DE L'ACCÈS AU DASHBOARD =====
if (function_exists('logActivity')) {
    logActivity($_SESSION['user_id'], 'dashboard_access', 'Accès au tableau de bord administrateur');
}

?>

<!-- 
=====================================
DOCUMENTATION D'UTILISATION
=====================================

FONCTIONNALITÉS IMPLÉMENTÉES:
✅ Dashboard responsive avec glassmorphism
✅ Statistiques temps réel avec animations
✅ Graphiques interactifs (Chart.js)
✅ Notifications système
✅ Actions rapides avec liens fonctionnels
✅ Activités récentes avec types d'événements
✅ Système de rafraîchissement automatique
✅ Gestion d'erreurs robuste
✅ Accessibilité et responsive design
✅ Fonctions de débogage (développement)

DÉPENDANCES REQUISES:
- Tailwind CSS
- FontAwesome
- Chart.js
- Base de données avec tables: eleves, parents, utilisateurs, classes, matieres, notes, notifications

FICHIERS CONNEXES NÉCESSAIRES:
- ../includes/security.php (requireAdmin())
- ../includes/functions.php (securiser(), getDatabase(), addMessage())
- ../config/database.php (configuration BDD)

UTILISATION:
1. Placer ce fichier dans admin/dashboard.php
2. Vérifier les tables de base de données
3. Configurer les liens vers les autres pages
4. Tester les fonctionnalités interactives

PERSONNALISATION:
- Modifier CONFIG pour ajuster les intervalles
- Personnaliser les couleurs dans les styles CSS
- Ajouter des widgets personnalisés dans la grille

SÉCURITÉ:
✅ Vérification des droits administrateur
✅ Sécurisation des requêtes SQL (PDO)
✅ Échappement des données utilisateur
✅ Gestion des erreurs sans exposition de détails