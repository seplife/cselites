<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Vérifier l'authentification
if (!estConnecte() || $_SESSION['type_utilisateur'] !== 'parent') {
    header('Location: login.php?redirect=espace-parents.php');
    exit;
}

try {
    $pdo = getDatabase();
    $parent_id = $_SESSION['user_id'];
    
    // Récupération des informations du parent
    $stmt = $pdo->prepare("
        SELECT p.*, u.email, u.derniere_connexion 
        FROM parents p 
        JOIN utilisateurs u ON p.user_id = u.id 
        WHERE p.user_id = ?
    ");
    $stmt->execute([$parent_id]);
    $parent_info = $stmt->fetch();
    
    if (!$parent_info) {
        throw new Exception("Informations parent non trouvées");
    }
    
    // Récupération des enfants du parent
    $stmt = $pdo->prepare("
        SELECT e.*, c.nom as classe_nom, c.niveau,
               ep.relation
        FROM eleves e
        JOIN eleves_parents ep ON e.id = ep.eleve_id
        JOIN parents p ON ep.parent_id = p.id
        LEFT JOIN classes c ON e.classe_id = c.id
        WHERE p.user_id = ? AND e.statut = 'inscrit'
        ORDER BY c.niveau DESC, e.nom
    ");
    $stmt->execute([$parent_id]);
    $enfants = $stmt->fetchAll();
    
    // Si pas d'enfants, rediriger avec message
    if (empty($enfants)) {
        afficherMessage('warning', 'Aucun enfant associé à votre compte. Contactez l\'administration.');
        header('Location: index.php');
        exit;
    }
    
    // Enfant sélectionné par défaut (le premier)
    $enfant_selectionne = $enfants[0];
    $enfant_id = $enfant_selectionne['id'];
    
    // Si un enfant spécifique est demandé
    if (isset($_GET['enfant_id'])) {
        $enfant_id_demande = (int)$_GET['enfant_id'];
        foreach ($enfants as $enfant) {
            if ($enfant['id'] === $enfant_id_demande) {
                $enfant_selectionne = $enfant;
                $enfant_id = $enfant_id_demande;
                break;
            }
        }
    }
    
    // Récupération des statistiques de l'enfant sélectionné
    $stats_enfant = [];
    
    // Période active
    $stmt = $pdo->prepare("SELECT id, nom FROM periodes WHERE active = 1 LIMIT 1");
    $stmt->execute();
    $periode_active = $stmt->fetch();
    
    if ($periode_active) {
        // Moyenne générale
        $stmt = $pdo->prepare("
            SELECT AVG(n.note) as moyenne_generale
            FROM notes n
            JOIN evaluations ev ON n.evaluation_id = ev.id
            WHERE n.eleve_id = ? AND ev.periode_id = ? AND n.absent = 0
        ");
        $stmt->execute([$enfant_id, $periode_active['id']]);
        $moyenne = $stmt->fetchColumn();
        $stats_enfant['moyenne'] = $moyenne ? round($moyenne, 1) : 0;
        
        // Rang dans la classe
        $stmt = $pdo->prepare("
            SELECT COUNT(*) + 1 as rang
            FROM (
                SELECT e.id, AVG(n.note) as moyenne_eleve
                FROM eleves e
                JOIN notes n ON e.id = n.eleve_id
                JOIN evaluations ev ON n.evaluation_id = ev.id
                WHERE e.classe_id = ? AND ev.periode_id = ? AND n.absent = 0
                GROUP BY e.id
                HAVING moyenne_eleve > ?
            ) as classement
        ");
        $stmt->execute([$enfant_selectionne['classe_id'], $periode_active['id'], $stats_enfant['moyenne']]);
        $rang = $stmt->fetchColumn();
        
        // Effectif de la classe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM eleves WHERE classe_id = ? AND statut = 'inscrit'");
        $stmt->execute([$enfant_selectionne['classe_id']]);
        $effectif = $stmt->fetchColumn();
        
        $stats_enfant['rang'] = $rang . '/' . $effectif;
    } else {
        $stats_enfant['moyenne'] = 0;
        $stats_enfant['rang'] = 'N/A';
    }
    
    // Taux de présence
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(CASE WHEN a.id IS NULL THEN 1 END) * 100.0 / COUNT(*) as taux_presence
        FROM cours co
        LEFT JOIN absences a ON co.id = a.cours_id AND a.eleve_id = ?
        WHERE co.classe_id = ? 
        AND co.jour_semaine IN ('lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi')
        AND YEARWEEK(CURDATE()) = YEARWEEK(CURDATE())
    ");
    $stmt->execute([$enfant_id, $enfant_selectionne['classe_id']]);
    $presence = $stmt->fetchColumn();
    $stats_enfant['presence'] = $presence ? round($presence) : 100;
    
    // Devoirs en cours
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM devoirs d 
        WHERE d.classe_id = ? 
        AND d.date_limite >= CURDATE() 
        AND d.statut = 'actif'
        AND d.id NOT IN (
            SELECT dr.devoir_id 
            FROM devoirs_rendus dr 
            WHERE dr.eleve_id = ?
        )
    ");
    $stmt->execute([$enfant_selectionne['classe_id'], $enfant_id]);
    $stats_enfant['devoirs_en_cours'] = $stmt->fetchColumn();
    
    // Activités récentes
    $activites_recentes = [];
    
    // Dernières notes
    $stmt = $pdo->prepare("
        SELECT n.note, n.date_saisie, m.nom as matiere, ev.titre as evaluation_titre
        FROM notes n
        JOIN evaluations ev ON n.evaluation_id = ev.id
        JOIN matieres m ON ev.matiere_id = m.id
        WHERE n.eleve_id = ? AND n.absent = 0
        ORDER BY n.date_saisie DESC
        LIMIT 3
    ");
    $stmt->execute([$enfant_id]);
    $dernieres_notes = $stmt->fetchAll();
    
    foreach ($dernieres_notes as $note) {
        $activites_recentes[] = [
            'type' => 'note',
            'titre' => "Nouvelle note : {$note['matiere']} {$note['note']}/20",
            'date' => $note['date_saisie'],
            'icon' => 'fa-star',
            'color' => 'green'
        ];
    }
    
    // Messages récents
    $stmt = $pdo->prepare("
        SELECT m.sujet, m.date_envoi, u.username as expediteur
        FROM messages m
        JOIN utilisateurs u ON m.expediteur_id = u.id
        WHERE m.destinataire_id = ?
        ORDER BY m.date_envoi DESC
        LIMIT 2
    ");
    $stmt->execute([$parent_id]);
    $messages_recents = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Erreur espace parents : " . $e->getMessage());
    afficherMessage('error', 'Erreur lors du chargement des données. Veuillez réessayer.');
    $parent_info = ['nom_complet' => 'Parent'];
    $enfants = [];
    $stats_enfant = ['moyenne' => 0, 'presence' => 0, 'devoirs_en_cours' => 0, 'rang' => 'N/A'];
    $activites_recentes = [];
    $messages_recents = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Parents - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Espace parents - Suivez la scolarité de vos enfants en temps réel">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
</head>
<body class="font-inter bg-gray-100">
    <!-- Navigation spéciale pour espace parents -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="index.php" class="flex items-center">
                        <img src="assets/images/logo.png" alt="Logo CSED" class="h-10 w-auto" onerror="this.style.display='none'">
                        <div class="ml-3">
                            <h1 class="text-xl font-bold text-blue-900">Espace Parents</h1>
                            <p class="text-xs text-gray-500">Cours Secondaire Elites Divo</p>
                        </div>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-users mr-2 text-blue-600"></i>
                        <span id="parent-name"><?= securiser($parent_info['nom_complet']) ?></span>
                        <span class="ml-2 px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">
                            <?= count($enfants) ?> enfant<?= count($enfants) > 1 ? 's' : '' ?>
                        </span>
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
                        <div class="w-20 h-20 rounded-full mx-auto mb-3 bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center text-white text-2xl font-bold">
                            <?= strtoupper(substr($parent_info['nom_complet'], 0, 2)) ?>
                        </div>
                        <h3 class="font-semibold text-gray-900"><?= securiser($parent_info['nom_complet']) ?></h3>
                        <p class="text-sm text-gray-600">Parent</p>
                        <p class="text-xs text-gray-500 mt-1">
                            Dernière connexion : <?= $parent_info['derniere_connexion'] ? formatDate($parent_info['derniere_connexion'], 'd/m/Y H:i') : 'Première connexion' ?>
                        </p>
                    </div>
                    
                    <nav class="space-y-2">
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md bg-green-100 text-green-700" data-section="dashboard">
                            <i class="fas fa-home mr-3"></i>Tableau de bord
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100 transition-colors" data-section="enfants">
                            <i class="fas fa-child mr-3"></i>Mes enfants
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100 transition-colors" data-section="notes">
                            <i class="fas fa-chart-line mr-3"></i>Notes & Bulletins
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100 transition-colors" data-section="absences">
                            <i class="fas fa-calendar-times mr-3"></i>Absences & Retards
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100 transition-colors" data-section="devoirs">
                            <i class="fas fa-tasks mr-3"></i>Devoirs
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100 transition-colors" data-section="communication">
                            <i class="fas fa-comments mr-3"></i>Communication
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100 transition-colors" data-section="paiements">
                            <i class="fas fa-credit-card mr-3"></i>Paiements
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100 transition-colors" data-section="profil">
                            <i class="fas fa-user-cog mr-3"></i>Mon Profil
                        </button>
                    </nav>
                </div>

                <!-- Actions rapides -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="text-lg font-semibold mb-4">Actions rapides</h3>
                    <div class="space-y-3">
                        <button onclick="showSection('communication', 'nouveau')" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors text-sm">
                            <i class="fas fa-envelope mr-2"></i>Contacter un enseignant
                        </button>
                        <button onclick="showSection('communication', 'rendez-vous')" class="w-full bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors text-sm">
                            <i class="fas fa-calendar-plus mr-2"></i>Prendre RDV
                        </button>
                        <button onclick="justifierAbsence()" class="w-full bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors text-sm">
                            <i class="fas fa-file-alt mr-2"></i>Justifier absence
                        </button>
                        <button onclick="telechargerBulletin()" class="w-full bg-orange-600 text-white px-4 py-2 rounded-lg hover:bg-orange-700 transition-colors text-sm">
                            <i class="fas fa-download mr-2"></i>Télécharger bulletin
                        </button>
                    </div>
                </div>
            </div>

            <!-- Contenu principal -->
            <div class="lg:col-span-3">
                <!-- Dashboard -->
                <div id="dashboard" class="content-section">
                    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-home mr-2 text-green-600"></i>Tableau de bord parental
                        </h2>
                        
                        <!-- Sélecteur d'enfant -->
                        <?php if (count($enfants) > 1): ?>
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Sélectionner un enfant :</label>
                            <select id="child-selector" class="border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500" onchange="changerEnfant(this.value)">
                                <?php foreach ($enfants as $enfant): ?>
                                    <option value="<?= $enfant['id'] ?>" <?= ($enfant['id'] === $enfant_id) ? 'selected' : '' ?>>
                                        <?= securiser($enfant['prenoms'] . ' ' . $enfant['nom']) ?> - <?= securiser($enfant['classe_nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Statistiques -->
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                            <div class="bg-gradient-to-r from-green-500 to-green-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-chart-line text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Moyenne générale</p>
                                        <p class="text-xl font-bold"><?= $stats_enfant['moyenne'] ?>/20</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-blue-500 to-blue-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-check text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Présence</p>
                                        <p class="text-xl font-bold"><?= $stats_enfant['presence'] ?>%</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-purple-500 to-purple-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-tasks text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Devoirs en cours</p>
                                        <p class="text-xl font-bold"><?= $stats_enfant['devoirs_en_cours'] ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-orange-500 to-orange-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-trophy text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Rang de classe</p>
                                        <p class="text-xl font-bold"><?= $stats_enfant['rang'] ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <!-- Activité récente -->
                            <div>
                                <h3 class="text-lg font-semibold mb-4">Activité récente</h3>
                                <div class="space-y-3">
                                    <?php if (!empty($activites_recentes)): ?>
                                        <?php foreach (array_slice($activites_recentes, 0, 3) as $activite): ?>
                                            <div class="flex items-center p-3 bg-<?= $activite['color'] ?>-50 rounded-lg">
                                                <i class="fas <?= $activite['icon'] ?> text-<?= $activite['color'] ?>-600 mr-3"></i>
                                                <div>
                                                    <p class="text-sm font-medium"><?= securiser($activite['titre']) ?></p>
                                                    <p class="text-xs text-gray-500"><?= formatDate($activite['date'], 'd/m/Y') ?></p>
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
                            
                            <!-- Messages récents -->
                            <div>
                                <h3 class="text-lg font-semibold mb-4">Messages récents</h3>
                                <div class="space-y-3">
                                    <?php if (!empty($messages_recents)): ?>
                                        <?php foreach ($messages_recents as $message): ?>
                                            <div class="p-3 bg-gray-50 rounded-lg">
                                                <div class="flex items-center mb-2">
                                                    <i class="fas fa-user-tie text-gray-600 mr-2"></i>
                                                    <span class="font-medium text-sm"><?= securiser($message['expediteur']) ?></span>
                                                </div>
                                                <p class="text-sm text-gray-700"><?= securiser(tronquerTexte($message['sujet'], 50)) ?></p>
                                                <p class="text-xs text-gray-500 mt-1"><?= formatDate($message['date_envoi'], 'd/m/Y') ?></p>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-center py-8 text-gray-500">
                                            <i class="fas fa-envelope text-3xl mb-2"></i>
                                            <p>Aucun message récent</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Graphique des performances -->
                        <div class="mt-8">
                            <h3 class="text-lg font-semibold mb-4">Évolution des notes</h3>
                            <div class="bg-gray-50 p-6 rounded-lg">
                                <canvas id="performance-chart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mes enfants -->
                <div id="enfants" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-child mr-2 text-blue-600"></i>Mes enfants
                        </h2>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php foreach ($enfants as $enfant): ?>
                                <div class="border border-gray-200 rounded-lg p-6 hover:shadow-md transition-shadow">
                                    <div class="flex items-center mb-4">
                                        <div class="w-16 h-16 bg-gradient-to-r from-blue-500 to-blue-600 rounded-full flex items-center justify-center text-white font-bold text-lg mr-4">
                                            <?= strtoupper(substr($enfant['prenoms'], 0, 1) . substr($enfant['nom'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <h3 class="text-lg font-semibold"><?= securiser($enfant['prenoms'] . ' ' . $enfant['nom']) ?></h3>
                                            <p class="text-gray-600"><?= securiser($enfant['classe_nom']) ?></p>
                                            <p class="text-sm text-gray-500">ID: <?= securiser($enfant['numero_etudiant']) ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="grid grid-cols-2 gap-4 mb-4">
                                        <div class="text-center p-3 bg-blue-50 rounded">
                                            <div class="text-2xl font-bold text-blue-600">--</div>
                                            <div class="text-xs text-blue-600">Moyenne</div>
                                        </div>
                                        <div class="text-center p-3 bg-green-50 rounded">
                                            <div class="text-2xl font-bold text-green-600">--</div>
                                            <div class="text-xs text-green-600">Rang</div>
                                        </div>
                                    </div>
                                    
                                    <div class="flex space-x-2">
                                        <button onclick="voirNotes(<?= $enfant['id'] ?>)" class="flex-1 bg-blue-600 text-white px-3 py-2 rounded text-sm hover:bg-blue-700 transition-colors">
                                            <i class="fas fa-chart-bar mr-1"></i>Notes
                                        </button>
                                        <button onclick="voirDevoirs(<?= $enfant['id'] ?>)" class="flex-1 bg-green-600 text-white px-3 py-2 rounded text-sm hover:bg-green-700 transition-colors">
                                            <i class="fas fa-tasks mr-1"></i>Devoirs
                                        </button>
                                        <button onclick="voirAbsences(<?= $enfant['id'] ?>)" class="flex-1 bg-purple-600 text-white px-3 py-2 rounded text-sm hover:bg-purple-700 transition-colors">
                                            <i class="fas fa-calendar mr-1"></i>Absences
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Autres sections cachées par défaut -->
                <div id="notes" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-chart-line mr-2 text-blue-600"></i>Notes & Bulletins
                        </h2>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-chart-bar text-4xl mb-4"></i>
                            <p>Sélectionnez un enfant pour voir ses notes</p>
                        </div>
                    </div>
                </div>

                <div id="absences" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-calendar-times mr-2 text-red-600"></i>Absences & Retards
                        </h2>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-calendar-times text-4xl mb-4"></i>
                            <p>Sélectionnez un enfant pour voir ses absences et retards</p>
                        </div>
                    </div>
                </div>

                <div id="devoirs" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-tasks mr-2 text-purple-600"></i>Devoirs & Travaux
                        </h2>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-tasks text-4xl mb-4"></i>
                            <p>Sélectionnez un enfant pour voir ses devoirs</p>
                        </div>
                    </div>
                </div>

                <div id="communication" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-comments mr-2 text-indigo-600"></i>Communication
                        </h2>
                        
                        <!-- Onglets de communication -->
                        <div class="border-b border-gray-200 mb-6">
                            <nav class="-mb-px flex space-x-8">
                                <button class="comm-tab border-b-2 border-indigo-500 py-2 px-1 text-sm font-medium text-indigo-600" data-tab="messages">
                                    <i class="fas fa-envelope mr-2"></i>Messages
                                </button>
                                <button class="comm-tab border-b-2 border-transparent py-2 px-1 text-sm font-medium text-gray-500 hover:text-gray-700" data-tab="nouveau">
                                    <i class="fas fa-plus mr-2"></i>Nouveau message
                                </button>
                                <button class="comm-tab border-b-2 border-transparent py-2 px-1 text-sm font-medium text-gray-500 hover:text-gray-700" data-tab="rendez-vous">
                                    <i class="fas fa-calendar-plus mr-2"></i>Rendez-vous
                                </button>
                            </nav>
                        </div>

                        <!-- Contenu des onglets -->
                        <div id="comm-messages" class="comm-content">
                            <div class="text-center py-12 text-gray-500">
                                <i class="fas fa-envelope text-4xl mb-4"></i>
                                <p>Vos messages apparaîtront ici</p>
                            </div>
                        </div>

                        <div id="comm-nouveau" class="comm-content hidden">
                            <form class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Destinataire</label>
                                    <select class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        <option value="">Sélectionner un enseignant</option>
                                        <option value="direction">Direction</option>
                                        <option value="secretariat">Secrétariat</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Sujet</label>
                                    <input type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Objet du message">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Message</label>
                                    <textarea rows="6" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Votre message..."></textarea>
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 transition-colors">
                                        <i class="fas fa-paper-plane mr-2"></i>Envoyer
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div id="comm-rendez-vous" class="comm-content hidden">
                            <form class="space-y-4">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Type de rendez-vous</label>
                                        <select class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                            <option value="">Sélectionner le type</option>
                                            <option value="direction">Avec la direction</option>
                                            <option value="enseignant">Avec un enseignant</option>
                                            <option value="orientation">Orientation scolaire</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Enfant concerné</label>
                                        <select class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                            <?php foreach ($enfants as $enfant): ?>
                                                <option value="<?= $enfant['id'] ?>"><?= securiser($enfant['prenoms'] . ' ' . $enfant['nom']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Motif du rendez-vous</label>
                                    <textarea rows="4" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Décrivez le motif de votre demande..."></textarea>
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition-colors">
                                        <i class="fas fa-calendar-plus mr-2"></i>Demander un RDV
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div id="paiements" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-credit-card mr-2 text-yellow-600"></i>Paiements & Frais
                        </h2>
                        
                        <!-- Résumé des paiements -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <div class="bg-green-50 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <i class="fas fa-check-circle text-2xl text-green-600 mr-3"></i>
                                    <div>
                                        <p class="text-sm text-green-600">Payé</p>
                                        <p class="text-xl font-bold text-green-800">0 FCFA</p>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-yellow-50 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <i class="fas fa-clock text-2xl text-yellow-600 mr-3"></i>
                                    <div>
                                        <p class="text-sm text-yellow-600">En attente</p>
                                        <p class="text-xl font-bold text-yellow-800">0 FCFA</p>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-red-50 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <i class="fas fa-exclamation-triangle text-2xl text-red-600 mr-3"></i>
                                    <div>
                                        <p class="text-sm text-red-600">En retard</p>
                                        <p class="text-xl font-bold text-red-800">0 FCFA</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-receipt text-4xl mb-4"></i>
                            <p>Aucune facture disponible pour le moment</p>
                        </div>
                    </div>
                </div>

                <div id="profil" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center">
                            <i class="fas fa-user-cog mr-2 text-gray-600"></i>Mon Profil
                        </h2>
                        
                        <form class="space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nom complet</label>
                                    <input type="text" value="<?= securiser($parent_info['nom_complet']) ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" readonly>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                    <input type="email" value="<?= securiser($parent_info['email']) ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Téléphone</label>
                                    <input type="tel" value="<?= securiser($parent_info['telephone'] ?? '') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Profession</label>
                                    <input type="text" value="<?= securiser($parent_info['profession'] ?? '') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Adresse</label>
                                <textarea rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"><?= securiser($parent_info['adresse'] ?? '') ?></textarea>
                            </div>
                            
                            <div class="border-t pt-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Changer le mot de passe</h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Nouveau mot de passe</label>
                                        <input type="password" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Confirmer le mot de passe</label>
                                        <input type="password" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex justify-end space-x-4">
                                <button type="button" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                                    Annuler
                                </button>
                                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Variables globales
        let currentSection = 'dashboard';
        let selectedChildId = <?= $enfant_id ?>;
        
        // Navigation entre sections
        function showSection(section, subsection = null) {
            // Masquer toutes les sections
            document.querySelectorAll('.content-section').forEach(el => {
                el.classList.add('hidden');
            });
            
            // Mettre à jour les éléments de navigation
            document.querySelectorAll('.nav-item').forEach(el => {
                el.classList.remove('bg-green-100', 'text-green-700');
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
                    navItem.classList.add('bg-green-100', 'text-green-700');
                }
                
                // Gérer les sous-sections
                if (subsection && section === 'communication') {
                    showCommunicationTab(subsection);
                }
                
                // Charger les données spécifiques à la section
                loadSectionData(section);
            }
        }
        
        // Navigation dans les onglets de communication
        function showCommunicationTab(tab) {
            // Masquer tous les contenus
            document.querySelectorAll('.comm-content').forEach(el => {
                el.classList.add('hidden');
            });
            
            // Mettre à jour les onglets
            document.querySelectorAll('.comm-tab').forEach(el => {
                el.classList.remove('border-indigo-500', 'text-indigo-600');
                el.classList.add('border-transparent', 'text-gray-500');
            });
            
            // Activer l'onglet demandé
            const tabElement = document.querySelector(`[data-tab="${tab}"]`);
            const contentElement = document.getElementById(`comm-${tab}`);
            
            if (tabElement && contentElement) {
                tabElement.classList.remove('border-transparent', 'text-gray-500');
                tabElement.classList.add('border-indigo-500', 'text-indigo-600');
                contentElement.classList.remove('hidden');
            }
        }
        
        // Changer d'enfant
        function changerEnfant(enfantId) {
            selectedChildId = parseInt(enfantId);
            window.location.href = `espace-parents.php?enfant_id=${enfantId}`;
        }
        
        // Charger les données spécifiques à une section
        function loadSectionData(section) {
            switch(section) {
                case 'notes':
                    loadNotes();
                    break;
                case 'absences':
                    loadAbsences();
                    break;
                case 'devoirs':
                    loadDevoirs();
                    break;
                case 'communication':
                    loadMessages();
                    break;
                case 'paiements':
                    loadPaiements();
                    break;
            }
        }
        
        // Fonctions de navigation rapide
        function voirNotes(enfantId) {
            selectedChildId = enfantId;
            showSection('notes');
        }
        
        function voirDevoirs(enfantId) {
            selectedChildId = enfantId;
            showSection('devoirs');
        }
        
        function voirAbsences(enfantId) {
            selectedChildId = enfantId;
            showSection('absences');
        }
        
        // Actions rapides
        function justifierAbsence() {
            showSection('absences');
            // Ici, on pourrait ouvrir une modal pour justifier une absence
        }
        
        function telechargerBulletin() {
            // Logique pour télécharger le bulletin
            alert('Fonctionnalité de téléchargement en développement');
        }
        
        // Fonctions de chargement de données (à implémenter avec AJAX)
        function loadNotes() {
            // Charger les notes via AJAX
        }
        
        function loadAbsences() {
            // Charger les absences via AJAX
        }
        
        function loadDevoirs() {
            // Charger les devoirs via AJAX
        }
        
        function loadMessages() {
            // Charger les messages via AJAX
        }
        
        function loadPaiements() {
            // Charger les paiements via AJAX
        }
        
        // Graphique des performances
        function initPerformanceChart() {
            const ctx = document.getElementById('performance-chart').getContext('2d');
            
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Septembre', 'Octobre', 'Novembre', 'Décembre', 'Janvier'],
                    datasets: [{
                        label: 'Moyenne générale',
                        data: [<?= $stats_enfant['moyenne'] ?>, <?= $stats_enfant['moyenne'] + 0.5 ?>, <?= $stats_enfant['moyenne'] - 0.3 ?>, <?= $stats_enfant['moyenne'] + 0.2 ?>, <?= $stats_enfant['moyenne'] ?>],
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: false,
                            min: 0,
                            max: 20
                        }
                    }
                }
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
            
            // Initialiser les onglets de communication
            document.querySelectorAll('.comm-tab').forEach(tab => {
                tab.addEventListener('click', function() {
                    const tabName = this.dataset.tab;
                    showCommunicationTab(tabName);
                });
            });
            
            // Initialiser le graphique
            initPerformanceChart();
            
            // Afficher la section par défaut
            showSection('dashboard');
        });
    </script>
</body>
</html>
