<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Vérifier l'authentification
if (!estConnecte() || $_SESSION['type_utilisateur'] !== 'enseignant') {
    header('Location: login.php?redirect=espace-enseignants.php');
    exit;
}

try {
    $pdo = getDatabase();
    $enseignant_id = $_SESSION['user_id'];
    
    // Récupération des informations de l'enseignant
    $stmt = $pdo->prepare("
        SELECT e.*, u.email, u.derniere_connexion, m.nom as matiere_principale
        FROM enseignants e 
        JOIN utilisateurs u ON e.user_id = u.id 
        LEFT JOIN matieres m ON e.matiere_id = m.id
        WHERE e.user_id = ? AND e.statut = 'actif'
    ");
    $stmt->execute([$enseignant_id]);
    $enseignant_info = $stmt->fetch();
    
    if (!$enseignant_info) {
        throw new Exception("Informations enseignant non trouvées");
    }
    
    // Récupération des classes enseignées
    $stmt = $pdo->prepare("
        SELECT DISTINCT c.id, c.nom, c.niveau, COUNT(e.id) as nb_eleves
        FROM classes c
        JOIN cours co ON c.id = co.classe_id
        JOIN eleves e ON c.id = e.classe_id
        WHERE co.enseignant_id = ? AND e.statut = 'inscrit'
        GROUP BY c.id, c.nom, c.niveau
        ORDER BY c.niveau DESC
    ");
    $stmt->execute([$enseignant_info['id']]);
    $classes_enseignees = $stmt->fetchAll();
    
    // Calcul des statistiques
    $stats = [
        'classes_enseignees' => count($classes_enseignees),
        'total_eleves' => array_sum(array_column($classes_enseignees, 'nb_eleves')),
        'devoirs_a_corriger' => 0,
        'messages_non_lus' => 0,
        'cours_cette_semaine' => 0
    ];
    
    // Devoirs à corriger
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT dr.id) 
        FROM devoirs_rendus dr
        JOIN devoirs d ON dr.devoir_id = d.id
        WHERE d.enseignant_id = ? AND dr.note IS NULL AND dr.corrige = 0
    ");
    $stmt->execute([$enseignant_info['id']]);
    $stats['devoirs_a_corriger'] = $stmt->fetchColumn();
    
    // Messages non lus
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM messages m 
        WHERE m.destinataire_id = ? AND m.lu = 0
    ");
    $stmt->execute([$enseignant_id]);
    $stats['messages_non_lus'] = $stmt->fetchColumn();
    
    // Cours de cette semaine
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM cours co
        WHERE co.enseignant_id = ?
        AND YEARWEEK(co.date_cours) = YEARWEEK(CURDATE())
    ");
    $stmt->execute([$enseignant_info['id']]);
    $stats['cours_cette_semaine'] = $stmt->fetchColumn();
    
    // Cours d'aujourd'hui
    $stmt = $pdo->prepare("
        SELECT 
            co.*,
            c.nom as classe_nom,
            m.nom as matiere_nom,
            s.nom as salle_nom
        FROM cours co
        JOIN classes c ON co.classe_id = c.id
        JOIN matieres mat ON co.matiere_id = mat.id
        LEFT JOIN salles s ON co.salle_id = s.id
        WHERE co.enseignant_id = ? 
        AND DATE(co.date_cours) = CURDATE()
        ORDER BY co.heure_debut
    ");
    $stmt->execute([$enseignant_info['id']]);
    $cours_aujourdhui = $stmt->fetchAll();
    
    // Formater les cours d'aujourd'hui
    $cours_formated = [];
    foreach ($cours_aujourdhui as $cours) {
        $now = time();
        $debut = strtotime($cours['date_cours'] . ' ' . $cours['heure_debut']);
        $fin = strtotime($cours['date_cours'] . ' ' . $cours['heure_fin']);
        
        $statut = 'À venir';
        $couleur = 'bg-gray-50';
        $couleur_btn = 'bg-gray-400';
        $couleur_statut = 'text-gray-600';
        
        if ($now > $fin) {
            $statut = 'Effectué';
            $couleur = 'bg-blue-50';
            $couleur_btn = 'bg-blue-600';
            $couleur_statut = 'text-green-600';
        } elseif ($now >= $debut && $now <= $fin) {
            $statut = 'En cours';
            $couleur = 'bg-purple-50';
            $couleur_btn = 'bg-purple-600';
            $couleur_statut = 'text-blue-600';
        }
        
        $cours_formated[] = [
            'heure' => date('H\hi', strtotime($cours['heure_debut'])),
            'classe' => $cours['classe_nom'],
            'matiere' => $cours['matiere_nom'],
            'salle' => $cours['salle_nom'] ?? 'N/A',
            'sujet' => $cours['description'] ?? 'Cours',
            'statut' => $statut,
            'couleur' => $couleur,
            'couleur_btn' => $couleur_btn,
            'couleur_statut' => $couleur_statut
        ];
    }
    
    // Préparation des données pour les classes avec statistiques
    $classes_stats = [];
    foreach ($classes_enseignees as $classe) {
        // Moyenne de la classe
        $stmt = $pdo->prepare("
            SELECT AVG(n.note) as moyenne_classe
            FROM notes n
            JOIN evaluations ev ON n.evaluation_id = ev.id
            WHERE ev.classe_id = ? AND n.absent = 0
        ");
        $stmt->execute([$classe['id']]);
        $moyenne = $stmt->fetchColumn();
        
        // Présents aujourd'hui
        $stmt = $pdo->prepare("
            SELECT COUNT(e.id) - COUNT(a.id) as presents
            FROM eleves e
            LEFT JOIN absences a ON e.id = a.eleve_id 
                AND DATE(a.created_at) = CURDATE()
            WHERE e.classe_id = ? AND e.statut = 'inscrit'
        ");
        $stmt->execute([$classe['id']]);
        $presents = $stmt->fetchColumn();
        
        // Devoirs à corriger pour cette classe
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT dr.id)
            FROM devoirs_rendus dr
            JOIN devoirs d ON dr.devoir_id = d.id
            WHERE d.classe_id = ? AND d.enseignant_id = ? 
            AND dr.note IS NULL AND dr.corrige = 0
        ");
        $stmt->execute([$classe['id'], $enseignant_info['id']]);
        $devoirs_classe = $stmt->fetchColumn();
        
        $classes_stats[] = [
            'nom' => $classe['nom'],
            'eleves' => $classe['nb_eleves'],
            'moyenne' => $moyenne ? round($moyenne, 1) : 0,
            'presents' => $presents ?? $classe['nb_eleves'],
            'devoirs' => $devoirs_classe,
            'couleur' => ['blue', 'green', 'purple', 'orange', 'red'][array_rand(['blue', 'green', 'purple', 'orange', 'red'])]
        ];
    }
    
} catch (Exception $e) {
    error_log("Erreur espace enseignants : " . $e->getMessage());
    afficherMessage('error', 'Erreur lors du chargement des données. Veuillez réessayer.');
    $enseignant_info = ['prenoms' => 'Enseignant', 'nom' => '', 'matiere_principale' => 'N/A'];
    $stats = ['classes_enseignees' => 0, 'total_eleves' => 0, 'devoirs_a_corriger' => 0, 'messages_non_lus' => 0, 'cours_cette_semaine' => 0];
    $cours_formated = [];
    $classes_stats = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Enseignants - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Espace enseignants - Gérez vos classes, notes et devoirs">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
</head>
<body class="font-inter bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="index.php" class="flex items-center">
                        <img src="assets/images/logo.png" alt="Logo CSED" class="h-10 w-auto" onerror="this.style.display='none'">
                        <div class="ml-3">
                            <h1 class="text-xl font-bold text-blue-900">Espace Enseignants</h1>
                            <p class="text-xs text-gray-500">Cours Secondaire Elites Divo</p>
                        </div>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-chalkboard-teacher mr-2 text-purple-600"></i>
                        <span id="teacher-name"><?= securiser($enseignant_info['prenoms'] . ' ' . $enseignant_info['nom']) ?></span>
                        <span class="ml-2 px-2 py-1 bg-purple-100 text-purple-800 rounded-full text-xs"><?= securiser($enseignant_info['matiere_principale']) ?></span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button onclick="window.location.href='index.php'" class="text-gray-600 hover:text-blue-600 transition-colors p-2" title="Retour au site">
                            <i class="fas fa-home"></i>
                        </button>
                        <button onclick="window.location.href='logout.php'" class="text-gray-600 hover:text-red-600 transition-colors p-2" title="Déconnexion">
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
                <p class="text-yellow-700"><?= securiser($message['message']) ?></p>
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
                        <div class="w-20 h-20 rounded-full mx-auto mb-3 bg-gradient-to-r from-purple-500 to-purple-600 flex items-center justify-center text-white text-2xl font-bold">
                            <?= isset($enseignant_info['prenoms'], $enseignant_info['nom']) 
                                ? strtoupper(substr($enseignant_info['prenoms'], 0, 1) . substr($enseignant_info['nom'], 0, 1)) 
                                : '' ?>
                        </div>
                        <h3 class="font-semibold text-gray-900" id="sidebar-teacher-name">
                            <?= isset($enseignant_info['prenoms'], $enseignant_info['nom']) 
                                ? securiser($enseignant_info['prenoms'] . ' ' . $enseignant_info['nom']) 
                                : 'Nom non défini' ?>
                        </h3>
                        <p class="text-sm text-gray-600" id="sidebar-teacher-subject">
                            <?= isset($enseignant_info['matiere_principale']) 
                                ? securiser($enseignant_info['matiere_principale']) 
                                : 'Matière non définie' ?>
                        </p>
                        <p class="text-xs text-gray-500 mt-1">
                            ID: ens<?= isset($enseignant_info['id']) 
                                ? str_pad($enseignant_info['id'], 3, '0', STR_PAD_LEFT) 
                                : '000' ?>
                        </p>
                    </div>

                    
                    <nav class="space-y-2">
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md bg-purple-100 text-purple-700" data-section="dashboard">
                            <i class="fas fa-home mr-3"></i>Tableau de bord
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="classes">
                            <i class="fas fa-users mr-3"></i>Mes Classes
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="notes">
                            <i class="fas fa-edit mr-3"></i>Saisie de Notes
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="devoirs">
                            <i class="fas fa-tasks mr-3"></i>Devoirs
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="absences">
                            <i class="fas fa-calendar-times mr-3"></i>Absences
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="emploi-temps">
                            <i class="fas fa-calendar-alt mr-3"></i>Emploi du temps
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="communication">
                            <i class="fas fa-comments mr-3"></i>Communication
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="ressources">
                            <i class="fas fa-folder-open mr-3"></i>Ressources
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="profil">
                            <i class="fas fa-user-cog mr-3"></i>Mon Profil
                        </button>
                    </nav>
                </div>

                <!-- Statistiques rapides -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="text-lg font-semibold mb-4">Statistiques rapides</h3>
                    <div class="space-y-4">
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">Classes enseignées</span>
                            <span class="font-semibold"><?= $stats['classes_enseignees'] ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">Total élèves</span>
                            <span class="font-semibold"><?= $stats['total_eleves'] ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">Devoirs à corriger</span>
                            <span class="font-semibold text-orange-600"><?= $stats['devoirs_a_corriger'] ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">Messages non lus</span>
                            <span class="font-semibold text-blue-600"><?= $stats['messages_non_lus'] ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contenu principal -->
            <div class="lg:col-span-3">
                <!-- Dashboard -->
                <div id="dashboard" class="content-section">
                    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-4">
                            <i class="fas fa-home mr-2 text-purple-600"></i>Tableau de bord enseignant
                        </h2>
                        
                        <!-- Statistiques principales -->
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                            <div class="bg-gradient-to-r from-purple-500 to-purple-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-users text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Classes</p>
                                        <p class="text-xl font-bold"><?= $stats['classes_enseignees'] ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-blue-500 to-blue-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-user-graduate text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Élèves</p>
                                        <p class="text-xl font-bold"><?= $stats['total_eleves'] ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-orange-500 to-orange-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-tasks text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">À corriger</p>
                                        <p class="text-xl font-bold"><?= $stats['devoirs_a_corriger'] ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-green-500 to-green-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-check text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Cours cette semaine</p>
                                        <p class="text-xl font-bold"><?= $stats['cours_cette_semaine'] ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Actions rapides -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold mb-3">Actions rapides</h3>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                <button class="quick-action bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 transition-colors text-center" data-action="saisir-notes">
                                    <i class="fas fa-edit text-xl mb-2"></i>
                                    <p class="text-sm">Saisir notes</p>
                                </button>
                                <button class="quick-action bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 transition-colors text-center" data-action="nouveau-devoir">
                                    <i class="fas fa-plus-circle text-xl mb-2"></i>
                                    <p class="text-sm">Nouveau devoir</p>
                                </button>
                                <button class="quick-action bg-purple-600 text-white px-4 py-3 rounded-lg hover:bg-purple-700 transition-colors text-center" data-action="marquer-absences">
                                    <i class="fas fa-user-times text-xl mb-2"></i>
                                    <p class="text-sm">Marquer absences</p>
                                </button>
                                <button class="quick-action bg-orange-600 text-white px-4 py-3 rounded-lg hover:bg-orange-700 transition-colors text-center" data-action="voir-messages">
                                    <i class="fas fa-envelope text-xl mb-2"></i>
                                    <p class="text-sm">Messages</p>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Contenu principal -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <!-- Cours d'aujourd'hui -->
                            <div>
                                <h3 class="text-lg font-semibold mb-4">Cours d'aujourd'hui</h3>
                                <div class="space-y-3">
                                    <?php if (!empty($cours_formated)): ?>
                                        <?php foreach ($cours_formated as $cours): ?>
                                        <div class="flex items-center p-3 <?= $cours['couleur'] ?> rounded-lg">
                                            <div class="<?= $cours['couleur_btn'] ?> text-white p-2 rounded text-center text-xs font-bold mr-3">
                                                <div><?= $cours['heure'] ?></div>
                                            </div>
                                            <div>
                                                <p class="text-sm font-medium"><?= securiser($cours['classe']) ?> - <?= securiser($cours['matiere']) ?></p>
                                                <p class="text-xs text-gray-600"><?= securiser($cours['salle']) ?> • <?= securiser($cours['sujet']) ?></p>
                                            </div>
                                            <div class="ml-auto">
                                                <span class="<?= $cours['couleur_statut'] ?> text-xs"><?= $cours['statut'] ?></span>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-center py-8 text-gray-500">
                                            <i class="fas fa-calendar text-3xl mb-2"></i>
                                            <p>Aucun cours aujourd'hui</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Tâches prioritaires -->
                            <div>
                                <h3 class="text-lg font-semibold mb-4">Tâches prioritaires</h3>
                                <div class="space-y-3">
                                    <?php if ($stats['devoirs_a_corriger'] > 0): ?>
                                    <div class="p-3 bg-red-50 border-l-4 border-red-500 rounded-r-lg">
                                        <div class="flex items-center mb-1">
                                            <i class="fas fa-exclamation-circle text-red-600 mr-2"></i>
                                            <span class="font-medium text-sm">Urgent</span>
                                        </div>
                                        <p class="text-sm text-gray-700">Corriger <?= $stats['devoirs_a_corriger'] ?> devoir(s)</p>
                                        <p class="text-xs text-gray-500 mt-1">En attente de correction</p>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="p-3 bg-blue-50 border-l-4 border-blue-500 rounded-r-lg">
                                        <div class="flex items-center mb-1">
                                            <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                                            <span class="font-medium text-sm">Information</span>
                                        </div>
                                        <p class="text-sm text-gray-700">Préparer les évaluations</p>
                                        <p class="text-xs text-gray-500 mt-1">Pour la semaine prochaine</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Classes -->
                <div id="classes" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-users mr-2 text-blue-600"></i>Mes Classes
                        </h2>
                        
                        <?php if (!empty($classes_stats)): ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php foreach ($classes_stats as $classe): ?>
                            <div class="border border-gray-200 rounded-lg p-6 hover:shadow-md transition-shadow">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-semibold"><?= securiser($classe['nom']) ?></h3>
                                    <span class="bg-<?= $classe['couleur'] ?>-100 text-<?= $classe['couleur'] ?>-800 px-2 py-1 rounded-full text-xs"><?= $classe['eleves'] ?> élèves</span>
                                </div>
                                <div class="space-y-2 mb-4">
                                    <div class="flex justify-between text-sm">
                                        <span>Moyenne classe</span>
                                        <span class="font-medium"><?= $classe['moyenne'] ?>/20</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span>Présents aujourd'hui</span>
                                        <span class="font-medium text-green-600"><?= $classe['presents'] ?>/<?= $classe['eleves'] ?></span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span>Devoirs à corriger</span>
                                        <span class="font-medium text-orange-600"><?= $classe['devoirs'] ?></span>
                                    </div>
                                </div>
                                <div class="flex space-x-2">
                                    <button class="flex-1 bg-blue-600 text-white px-3 py-2 rounded text-sm hover:bg-blue-700">
                                        <i class="fas fa-eye mr-1"></i>Voir
                                    </button>
                                    <button class="flex-1 bg-green-600 text-white px-3 py-2 rounded text-sm hover:bg-green-700">
                                        <i class="fas fa-edit mr-1"></i>Notes
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-users text-4xl mb-4"></i>
                            <p>Aucune classe assignée</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Section Notes -->
                <div id="notes" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-edit mr-2 text-green-600"></i>Saisie de Notes
                        </h2>
                        
                        <!-- Formulaire de sélection -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Classe</label>
                                <select id="notes-class-selector" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                                    <option value="">Sélectionner une classe</option>
                                    <?php foreach ($classes_enseignees as $classe): ?>
                                        <option value="<?= $classe['id'] ?>"><?= securiser($classe['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Type d'évaluation</label>
                                <select id="evaluation-type" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                                    <option value="">Sélectionner le type</option>
                                    <option value="devoir">Devoir surveillé</option>
                                    <option value="interrogation">Interrogation</option>
                                    <option value="composition">Composition</option>
                                    <option value="exercice">Exercice</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                                <input type="date" id="evaluation-date" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= date('Y-m-d') ?>">
                            </div>
                        </div>
                        
                        <!-- Tableau des élèves -->
                        <div class="overflow-x-auto">
                            <table class="w-full border border-gray-200 rounded-lg">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Élève</th>
                                        <th class="px-4 py-3 text-center text-sm font-medium text-gray-700">Note /20</th>
                                        <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Appréciation</th>
                                        <th class="px-4 py-3 text-center text-sm font-medium text-gray-700">Absent</th>
                                    </tr>
                                </thead>
                                <tbody id="students-grades-table" class="divide-y divide-gray-200">
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                            Sélectionnez une classe pour commencer la saisie
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-6 flex justify-end space-x-3">
                            <button id="save-grades" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition-colors">
                                <i class="fas fa-save mr-2"></i>Sauvegarder les notes
                            </button>
                            <button id="export-grades" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-download mr-2"></i>Exporter
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Section Devoirs -->
                <div id="devoirs" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-xl font-bold text-gray-900">
                                <i class="fas fa-tasks mr-2 text-orange-600"></i>Gestion des Devoirs
                            </h2>
                            <button id="new-homework-btn" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                                <i class="fas fa-plus mr-2"></i>Nouveau devoir
                            </button>
                        </div>
                        
                        <!-- Onglets -->
                        <div class="flex space-x-1 bg-gray-100 p-1 rounded-lg mb-6">
                            <button class="homework-tab flex-1 py-2 px-4 text-sm font-medium rounded-md bg-white text-orange-700 shadow-sm" data-tab="assigned">
                                Donnés
                            </button>
                            <button class="homework-tab flex-1 py-2 px-4 text-sm font-medium rounded-md text-gray-600 hover:text-gray-900" data-tab="to-correct">
                                À corriger (<?= $stats['devoirs_a_corriger'] ?>)
                            </button>
                            <button class="homework-tab flex-1 py-2 px-4 text-sm font-medium rounded-md text-gray-600 hover:text-gray-900" data-tab="corrected">
                                Corrigés
                            </button>
                        </div>
                        
                        <!-- Contenu des onglets -->
                        <div id="assigned-tab" class="homework-content">
                            <div class="text-center py-12 text-gray-500">
                                <i class="fas fa-tasks text-4xl mb-4"></i>
                                <p>Fonctionnalité en cours de développement</p>
                            </div>
                        </div>
                        
                        <div id="to-correct-tab" class="homework-content hidden">
                            <div class="text-center py-12 text-gray-500">
                                <i class="fas fa-clipboard-check text-4xl mb-4"></i>
                                <p>Fonctionnalité en cours de développement</p>
                            </div>
                        </div>

                        <div id="corrected-tab" class="homework-content hidden">
                            <div class="text-center py-12 text-gray-500">
                                <i class="fas fa-check-circle text-4xl mb-4"></i>
                                <p>Fonctionnalité en cours de développement</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Absences -->
                <div id="absences" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-calendar-times mr-2 text-red-600"></i>Gestion des Absences
                        </h2>
                        <div class="bg-gray-100 p-8 rounded-lg text-center text-gray-600">
                            <i class="fas fa-calendar-times text-4xl mb-4"></i>
                            <p>Cette section est en cours de développement.</p>
                        </div>
                    </div>
                </div>

                <!-- Section Emploi du temps -->
                <div id="emploi-temps" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-calendar-alt mr-2 text-indigo-600"></i>Emploi du temps
                        </h2>
                        <div class="bg-gray-100 p-8 rounded-lg text-center text-gray-600">
                            <i class="fas fa-calendar-alt text-4xl mb-4"></i>
                            <p>Cette section est en cours de développement.</p>
                        </div>
                    </div>
                </div>

                <!-- Section Communication -->
                <div id="communication" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-comments mr-2 text-teal-600"></i>Communication
                        </h2>
                        <div class="bg-gray-100 p-8 rounded-lg text-center text-gray-600">
                            <i class="fas fa-comments text-4xl mb-4"></i>
                            <p>Cette section est en cours de développement.</p>
                        </div>
                    </div>
                </div>

                <!-- Section Ressources -->
                <div id="ressources" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-folder-open mr-2 text-cyan-600"></i>Ressources Pédagogiques
                        </h2>
                        <div class="bg-gray-100 p-8 rounded-lg text-center text-gray-600">
                            <i class="fas fa-folder-open text-4xl mb-4"></i>
                            <p>Cette section est en cours de développement.</p>
                        </div>
                    </div>
                </div>

                <!-- Section Profil -->
                <div id="profil" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-user-cog mr-2 text-pink-600"></i>Mon Profil
                        </h2>
                        
                        <form class="space-y-6">
                            <div class="flex items-center space-x-4">
                                <div class="w-24 h-24 rounded-full bg-gradient-to-r from-purple-500 to-purple-600 flex items-center justify-center text-white text-3xl font-bold">
                                    <?= strtoupper(substr($enseignant_info['prenoms'], 0, 1) . substr($enseignant_info['nom'], 0, 1)) ?>
                                </div>
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900"><?= securiser($enseignant_info['prenoms'] . ' ' . $enseignant_info['nom']) ?></h3>
                                    <p class="text-sm text-gray-600"><?= securiser($enseignant_info['matiere_principale']) ?></p>
                                    <p class="text-xs text-gray-500">ID: ens<?= str_pad($enseignant_info['id'], 3, '0', STR_PAD_LEFT) ?></p>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Prénoms</label>
                                    <input type="text" value="<?= securiser($enseignant_info['prenoms']) ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-purple-500" readonly>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nom</label>
                                    <input type="text" value="<?= securiser($enseignant_info['nom']) ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-purple-500" readonly>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                    <input type="email" value="<?= securiser($enseignant_info['email']) ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-purple-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Matière principale</label>
                                    <input type="text" value="<?= securiser($enseignant_info['matiere_principale']) ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-purple-500" readonly>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Téléphone</label>
                                    <input type="tel" value="<?= securiser($enseignant_info['telephone'] ?? '') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-purple-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Spécialité</label>
                                    <input type="text" value="<?= securiser($enseignant_info['specialite'] ?? '') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-purple-500">
                                </div>
                            </div>
                            
                            <div class="border-t pt-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Changer le mot de passe</h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Nouveau mot de passe</label>
                                        <input type="password" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-purple-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Confirmer le mot de passe</label>
                                        <input type="password" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-purple-500">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex justify-end space-x-4">
                                <button type="button" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                                    Annuler
                                </button>
                                <button type="submit" class="px-6 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                                    <i class="fas fa-save mr-2"></i>Enregistrer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts JavaScript -->
    <script>
        // Variables globales
        let currentSection = 'dashboard';
        
        // Navigation entre sections
        function showSection(section) {
            // Masquer toutes les sections
            document.querySelectorAll('.content-section').forEach(el => {
                el.classList.add('hidden');
            });
            
            // Mettre à jour les éléments de navigation
            document.querySelectorAll('.nav-item').forEach(el => {
                el.classList.remove('bg-purple-100', 'text-purple-700');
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
                    navItem.classList.add('bg-purple-100', 'text-purple-700');
                }
            }
        }
        
        // Navigation dans les onglets de devoirs
        function showHomeworkTab(tab) {
            // Masquer tous les contenus
            document.querySelectorAll('.homework-content').forEach(el => {
                el.classList.add('hidden');
            });
            
            // Mettre à jour les onglets
            document.querySelectorAll('.homework-tab').forEach(el => {
                el.classList.remove('bg-white', 'text-orange-700', 'shadow-sm');
                el.classList.add('text-gray-600', 'hover:text-gray-900');
            });
            
            // Activer l'onglet demandé
            const tabElement = document.querySelector(`[data-tab="${tab}"]`);
            const contentElement = document.getElementById(`${tab}-tab`);
            
            if (tabElement && contentElement) {
                tabElement.classList.remove('text-gray-600', 'hover:text-gray-900');
                tabElement.classList.add('bg-white', 'text-orange-700', 'shadow-sm');
                contentElement.classList.remove('hidden');
            }
        }
        
        // Charger les élèves d'une classe pour la saisie de notes
        function loadStudentsForGrades(classeId) {
            if (!classeId) {
                document.getElementById('students-grades-table').innerHTML = `
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                            Sélectionnez une classe pour commencer la saisie
                        </td>
                    </tr>
                `;
                return;
            }
            
            // Simulation du chargement des élèves
            // En réalité, ceci serait fait via AJAX
            const mockStudents = [
                {id: 1, nom: 'KOUAME Jean', prenoms: 'Jean Baptiste'},
                {id: 2, nom: 'DIALLO Marie', prenoms: 'Marie Claire'},
                {id: 3, nom: 'TOURE Amadou', prenoms: 'Amadou Sekou'}
            ];
            
            let html = '';
            mockStudents.forEach(student => {
                html += `
                    <tr>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">${student.prenoms} ${student.nom}</td>
                        <td class="px-4 py-3 text-center">
                            <input type="number" min="0" max="20" step="0.5" 
                                   class="w-20 border border-gray-300 rounded px-2 py-1 text-center focus:outline-none focus:ring-2 focus:ring-green-500"
                                   placeholder="0-20">
                        </td>
                        <td class="px-4 py-3">
                            <input type="text" 
                                   class="w-full border border-gray-300 rounded px-2 py-1 focus:outline-none focus:ring-2 focus:ring-green-500"
                                   placeholder="Appréciation...">
                        </td>
                        <td class="px-4 py-3 text-center">
                            <input type="checkbox" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                        </td>
                    </tr>
                `;
            });
            
            document.getElementById('students-grades-table').innerHTML = html;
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
            
            // Actions rapides depuis le dashboard
            document.querySelectorAll('.quick-action').forEach(action => {
                action.addEventListener('click', function() {
                    const actionId = this.dataset.action;
                    if (actionId === 'saisir-notes') {
                        showSection('notes');
                    } else if (actionId === 'nouveau-devoir') {
                        showSection('devoirs');
                    } else if (actionId === 'marquer-absences') {
                        showSection('absences');
                    } else if (actionId === 'voir-messages') {
                        showSection('communication');
                    }
                });
            });
            
            // Onglets de devoirs
            document.querySelectorAll('.homework-tab').forEach(tab => {
                tab.addEventListener('click', function() {
                    const tabName = this.dataset.tab;
                    showHomeworkTab(tabName);
                });
            });
            
            // Sélecteur de classe pour les notes
            const classSelector = document.getElementById('notes-class-selector');
            if (classSelector) {
                classSelector.addEventListener('change', function() {
                    loadStudentsForGrades(this.value);
                });
            }
            
            // Sauvegarde des notes
            const saveGradesBtn = document.getElementById('save-grades');
            if (saveGradesBtn) {
                saveGradesBtn.addEventListener('click', function() {
                    // Logique de sauvegarde
                    alert('Fonctionnalité de sauvegarde en développement');
                });
            }
            
            // Export des notes
            const exportGradesBtn = document.getElementById('export-grades');
            if (exportGradesBtn) {
                exportGradesBtn.addEventListener('click', function() {
                    // Logique d'export
                    alert('Fonctionnalité d\'export en développement');
                });
            }
            
            // Nouveau devoir
            const newHomeworkBtn = document.getElementById('new-homework-btn');
            if (newHomeworkBtn) {
                newHomeworkBtn.addEventListener('click', function() {
                    // Logique de création de devoir
                    alert('Fonctionnalité de création de devoir en développement');
                });
            }
            
            // Afficher la section par défaut
            showSection('dashboard');
        });
    </script>
</body>
</html>