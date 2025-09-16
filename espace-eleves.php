<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Vérifier l'authentification
if (!estConnecte() || $_SESSION['type_utilisateur'] !== 'eleve') {
    header('Location: login.php?redirect=espace-eleves.php');
    exit;
}

try {
    $pdo = getDatabase();
    $eleve_id = $_SESSION['user_id'];
    
    // Récupération des informations de l'élève
    $stmt = $pdo->prepare("
        SELECT e.*, c.nom as classe_nom, c.niveau, u.email, u.derniere_connexion 
        FROM eleves e 
        JOIN utilisateurs u ON e.user_id = u.id 
        LEFT JOIN classes c ON e.classe_id = c.id
        WHERE e.user_id = ? AND e.statut = 'inscrit'
    ");
    $stmt->execute([$eleve_id]);
    $eleve_info = $stmt->fetch();
    
    if (!$eleve_info) {
        throw new Exception("Informations élève non trouvées");
    }
    
    // Calcul des statistiques
    $stats = [];
    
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
        $stmt->execute([$eleve_info['id'], $periode_active['id']]);
        $moyenne = $stmt->fetchColumn();
        $stats['moyenne'] = $moyenne ? round($moyenne, 1) : 0;
        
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
        $stmt->execute([$eleve_info['classe_id'], $periode_active['id'], $stats['moyenne']]);
        $rang = $stmt->fetchColumn();
        
        // Effectif de la classe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM eleves WHERE classe_id = ? AND statut = 'inscrit'");
        $stmt->execute([$eleve_info['classe_id']]);
        $effectif = $stmt->fetchColumn();
        
        $stats['rang_classe'] = $rang . '/' . $effectif;
    } else {
        $stats['moyenne'] = 0;
        $stats['rang_classe'] = 'N/A';
    }
    
    // Devoirs à rendre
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
    $stmt->execute([$eleve_info['classe_id'], $eleve_info['id']]);
    $stats['devoirs_a_rendre'] = $stmt->fetchColumn();
    
    // Absences ce mois
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM absences a 
        JOIN cours co ON a.cours_id = co.id
        WHERE a.eleve_id = ? 
        AND MONTH(co.date_cours) = MONTH(CURDATE()) 
        AND YEAR(co.date_cours) = YEAR(CURDATE())
    ");
    $stmt->execute([$eleve_info['id']]);
    $stats['absences_ce_mois'] = $stmt->fetchColumn();
    
    // Récupération des notes récentes
    $stmt = $pdo->prepare("
        SELECT n.note, n.date_saisie, m.nom as matiere, ev.titre as evaluation_titre, ev.type_evaluation
        FROM notes n
        JOIN evaluations ev ON n.evaluation_id = ev.id
        JOIN matieres m ON ev.matiere_id = m.id
        WHERE n.eleve_id = ? AND n.absent = 0
        ORDER BY n.date_saisie DESC
        LIMIT 10
    ");
    $stmt->execute([$eleve_info['id']]);
    $notes_recentes = $stmt->fetchAll();
    
    // Récupération de l'emploi du temps
    $stmt = $pdo->prepare("
        SELECT 
            c.jour_semaine,
            c.heure_debut,
            c.heure_fin,
            m.nom as matiere,
            CONCAT(u.prenoms, ' ', u.nom) as professeur,
            s.nom as salle
        FROM cours c
        JOIN matieres m ON c.matiere_id = m.id
        JOIN enseignants e ON c.enseignant_id = e.id
        JOIN utilisateurs u ON e.user_id = u.id
        LEFT JOIN salles s ON c.salle_id = s.id
        WHERE c.classe_id = ?
        ORDER BY 
            FIELD(c.jour_semaine, 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'),
            c.heure_debut
    ");
    $stmt->execute([$eleve_info['classe_id']]);
    $cours_semaine = $stmt->fetchAll();
    
    // Organiser l'emploi du temps par jour
    $emploi_du_temps = [
        'lundi' => [],
        'mardi' => [],
        'mercredi' => [],
        'jeudi' => [],
        'vendredi' => [],
        'samedi' => [],
        'dimanche' => []
    ];
    
    foreach ($cours_semaine as $cours) {
        $emploi_du_temps[$cours['jour_semaine']][] = [
            'heure' => date('H\hi', strtotime($cours['heure_debut'])) . ' - ' . date('H\hi', strtotime($cours['heure_fin'])),
            'matiere' => $cours['matiere'],
            'prof' => $cours['professeur'],
            'salle' => $cours['salle'] ?? 'N/A'
        ];
    }
    
    // Récupération des devoirs
    $stmt = $pdo->prepare("
        SELECT 
            d.*,
            m.nom as matiere,
            dr.date_rendu,
            dr.fichier_path,
            n.note as note_obtenue
        FROM devoirs d
        JOIN matieres m ON d.matiere_id = m.id
        LEFT JOIN devoirs_rendus dr ON d.id = dr.devoir_id AND dr.eleve_id = ?
        LEFT JOIN notes n ON dr.id = n.devoir_rendu_id
        WHERE d.classe_id = ?
        ORDER BY d.date_limite DESC
        LIMIT 20
    ");
    $stmt->execute([$eleve_info['id'], $eleve_info['classe_id']]);
    $devoirs = $stmt->fetchAll();
    
    // Récupération des absences
    $stmt = $pdo->prepare("
        SELECT 
            a.*,
            co.date_cours,
            co.heure_debut,
            co.heure_fin,
            m.nom as matiere,
            a.justifiee,
            a.motif
        FROM absences a
        JOIN cours co ON a.cours_id = co.id
        JOIN matieres m ON co.matiere_id = m.id
        WHERE a.eleve_id = ?
        ORDER BY co.date_cours DESC, co.heure_debut DESC
        LIMIT 20
    ");
    $stmt->execute([$eleve_info['id']]);
    $absences_details = $stmt->fetchAll();
    
    // Calcul des statistiques d'absences
    $absences_stats = [
        'non_justifiees' => 0,
        'justifiees' => 0,
        'retards' => 0,
        'taux_presence' => '100%'
    ];
    
    foreach ($absences_details as $absence) {
        if ($absence['type'] === 'retard') {
            $absences_stats['retards']++;
        } elseif ($absence['justifiee']) {
            $absences_stats['justifiees']++;
        } else {
            $absences_stats['non_justifiees']++;
        }
    }
    
} catch (Exception $e) {
    error_log("Erreur espace élèves : " . $e->getMessage());
    afficherMessage('error', 'Erreur lors du chargement des données. Veuillez réessayer.');
    $eleve_info = ['prenoms' => 'Élève', 'nom' => '', 'classe_nom' => 'N/A', 'numero_etudiant' => 'N/A'];
    $stats = ['moyenne' => 0, 'devoirs_a_rendre' => 0, 'absences_ce_mois' => 0, 'rang_classe' => 'N/A'];
    $notes_recentes = [];
    $emploi_du_temps = [];
    $devoirs = [];
    $absences_details = [];
    $absences_stats = ['non_justifiees' => 0, 'justifiees' => 0, 'retards' => 0, 'taux_presence' => '100%'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Élèves - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Espace élèves - Consultez vos notes, emploi du temps et devoirs">
    
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
</head>
<body class="font-inter bg-gray-100">
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="index.php" class="flex items-center">
                        <img src="assets/images/logo.png" alt="Logo CSED" class="h-10 w-auto" onerror="this.style.display='none'">
                        <div class="ml-3">
                            <h1 class="text-xl font-bold text-blue-900">Espace Élèves</h1>
                            <p class="text-xs text-gray-500">Cours Secondaire Elites Divo</p>
                        </div>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-user-graduate mr-2 text-blue-600"></i>
                        <span id="student-name"><?= securiser($eleve_info['prenoms'] . ' ' . $eleve_info['nom']) ?></span>
                        <span class="ml-2 px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs"><?= securiser($eleve_info['classe_nom']) ?></span>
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
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <div class="text-center mb-6">
                        <div class="w-20 h-20 rounded-full mx-auto mb-3 bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center text-white text-2xl font-bold">
                            <?= strtoupper(substr($eleve_info['prenoms'], 0, 1) . substr($eleve_info['nom'], 0, 1)) ?>
                        </div>
                        <h3 class="font-semibold text-gray-900" id="sidebar-student-name"><?= securiser($eleve_info['prenoms'] . ' ' . $eleve_info['nom']) ?></h3>
                        <p class="text-sm text-gray-600" id="sidebar-student-class"><?= securiser($eleve_info['classe_nom']) ?></p>
                        <p class="text-xs text-gray-500 mt-1">ID: <?= securiser($eleve_info['numero_etudiant']) ?></p>
                    </div>
                    
                    <nav class="space-y-2">
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md bg-blue-100 text-blue-700" data-section="dashboard">
                            <i class="fas fa-home mr-3"></i>Tableau de bord
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="notes">
                            <i class="fas fa-chart-bar mr-3"></i>Notes & Bulletins
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="emploi-temps">
                            <i class="fas fa-calendar-alt mr-3"></i>Emploi du temps
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="devoirs">
                            <i class="fas fa-tasks mr-3"></i>Devoirs
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="absences">
                            <i class="fas fa-user-clock mr-3"></i>Absences
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="documents">
                            <i class="fas fa-file-alt mr-3"></i>Documents
                        </button>
                        <button class="nav-item w-full flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-100" data-section="profil">
                            <i class="fas fa-user-cog mr-3"></i>Mon Profil
                        </button>
                    </nav>
                </div>
            </div>

            <div class="lg:col-span-3">
                <div id="dashboard" class="content-section">
                    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-4">
                            <i class="fas fa-home mr-2 text-blue-600"></i>Tableau de bord
                        </h2>
                        
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                            <div class="bg-gradient-to-r from-blue-500 to-blue-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-chart-line text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Moyenne générale</p>
                                        <p class="text-xl font-bold"><?= $stats['moyenne'] ?>/20</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-green-500 to-green-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-tasks text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Devoirs à rendre</p>
                                        <p class="text-xl font-bold"><?= $stats['devoirs_a_rendre'] ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-yellow-500 to-yellow-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-user-clock text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Absences ce mois</p>
                                        <p class="text-xl font-bold"><?= $stats['absences_ce_mois'] ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-gradient-to-r from-purple-500 to-purple-600 p-4 rounded-lg text-white">
                                <div class="flex items-center">
                                    <i class="fas fa-trophy text-2xl opacity-80"></i>
                                    <div class="ml-3">
                                        <p class="text-sm opacity-80">Rang de classe</p>
                                        <p class="text-xl font-bold"><?= $stats['rang_classe'] ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold mb-3">Actions rapides</h3>
                            <div class="flex flex-wrap gap-3">
                                <button class="quick-action bg-blue-50 text-blue-700 px-4 py-2 rounded-lg hover:bg-blue-100 transition-colors" data-action="voir-devoirs">
                                    <i class="fas fa-tasks mr-2"></i>Voir mes devoirs
                                </button>
                                <button class="quick-action bg-green-50 text-green-700 px-4 py-2 rounded-lg hover:bg-green-100 transition-colors" data-action="dernieres-notes">
                                    <i class="fas fa-chart-bar mr-2"></i>Dernières notes
                                </button>
                                <button class="quick-action bg-purple-50 text-purple-700 px-4 py-2 rounded-lg hover:bg-purple-100 transition-colors" data-action="emploi-temps-jour">
                                    <i class="fas fa-calendar-day mr-2"></i>Emploi du temps du jour
                                </button>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <h3 class="text-lg font-semibold mb-3">Activité récente</h3>
                                <div class="space-y-3">
                                    <?php if (!empty($notes_recentes)): ?>
                                        <?php foreach (array_slice($notes_recentes, 0, 3) as $note): ?>
                                            <div class="flex items-center p-3 bg-gray-50 rounded-lg">
                                                <i class="fas fa-star text-green-600 mr-3"></i>
                                                <div>
                                                    <p class="text-sm font-medium">Nouvelle note : <?= securiser($note['matiere']) ?> <?= $note['note'] ?>/20</p>
                                                    <p class="text-xs text-gray-500"><?= formatDate($note['date_saisie'], 'd/m/Y') ?></p>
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

                            <div>
                                <h3 class="text-lg font-semibold mb-3">Événements à venir</h3>
                                <div class="space-y-3">
                                    <div class="p-3 bg-indigo-50 rounded-lg border-l-4 border-indigo-500">
                                        <div class="flex items-center justify-between">
                                            <p class="font-medium text-indigo-800">Conseil de Classe</p>
                                            <span class="text-sm text-indigo-600">À venir</span>
                                        </div>
                                        <p class="text-xs text-indigo-700 mt-1">Évaluation du trimestre.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="notes" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-chart-bar mr-2 text-green-600"></i>Mes Notes & Bulletins
                        </h2>
                        
                        <?php if (!empty($notes_recentes)): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Matière</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Note</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($notes_recentes as $note): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= securiser($note['matiere']) ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= securiser($note['type_evaluation']) ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-bold"><?= $note['note'] ?>/20</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= formatDate($note['date_saisie'], 'd/m/Y') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-chart-bar text-4xl mb-4"></i>
                            <p>Aucune note disponible pour le moment</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="emploi-temps" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-calendar-alt mr-2 text-purple-600"></i>Mon Emploi du temps
                        </h2>
                        
                        <div class="grid grid-cols-1 md:grid-cols-7 gap-2 text-center mb-2">
                            <?php foreach (['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'] as $jour): ?>
                                <div class="p-2 bg-gray-200 font-semibold rounded-lg text-sm text-gray-800"><?= $jour ?></div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-7 gap-2">
                            <?php foreach (['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'] as $jour): ?>
                                <div class="space-y-2">
                                    <?php if (empty($emploi_du_temps[$jour])): ?>
                                        <div class="p-4 bg-white border border-gray-200 rounded-lg opacity-50">
                                            <p class="text-sm text-gray-500">Repos</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($emploi_du_temps[$jour] as $creneau): ?>
                                            <div class="p-4 bg-white border border-gray-200 rounded-lg">
                                                <p class="text-xs text-gray-600"><?= securiser($creneau['heure']) ?></p>
                                                <p class="font-medium text-gray-900"><?= securiser($creneau['matiere']) ?></p>
                                                <p class="text-xs text-gray-500"><?= securiser($creneau['prof']) ?></p>
                                                <?php if ($creneau['salle'] !== 'N/A'): ?>
                                                    <p class="text-xs text-blue-600"><?= securiser($creneau['salle']) ?></p>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div id="devoirs" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-tasks mr-2 text-green-600"></i>Mes Devoirs
                        </h2>
                        <?php if (!empty($devoirs)): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <?php foreach ($devoirs as $devoir): ?>
                                    <div class="p-4 rounded-lg <?= ($devoir['date_rendu'] !== null) ? 'bg-green-50 border-l-4 border-green-500' : 'bg-red-50 border-l-4 border-red-500' ?>">
                                        <div class="flex items-center justify-between mb-2">
                                            <h3 class="font-semibold text-gray-900"><?= securiser($devoir['titre']) ?></h3>
                                            <span class="text-xs px-2 py-1 rounded-full font-medium <?= ($devoir['date_rendu'] !== null) ? 'bg-green-200 text-green-800' : 'bg-red-200 text-red-800' ?>">
                                                <?= ($devoir['date_rendu'] !== null) ? 'Rendu' : 'À rendre' ?>
                                            </span>
                                        </div>
                                        <p class="text-sm text-gray-700 mb-2"><?= securiser($devoir['description']) ?></p>
                                        <p class="text-xs text-gray-600">
                                            <i class="fas fa-book-open mr-1"></i>Matière : <span class="font-medium"><?= securiser($devoir['matiere']) ?></span>
                                        </p>
                                        <p class="text-xs text-gray-600">
                                            <i class="fas fa-calendar-check mr-1"></i>Date limite : <span class="font-medium"><?= formatDate($devoir['date_limite'], 'd/m/Y') ?></span>
                                        </p>
                                        <?php if ($devoir['note_obtenue'] !== null): ?>
                                            <p class="text-xs text-gray-600 mt-2">
                                                <i class="fas fa-star text-yellow-500 mr-1"></i>Note obtenue : <span class="font-bold text-green-700"><?= $devoir['note_obtenue'] ?>/20</span>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-12 text-gray-500">
                                <i class="fas fa-tasks text-4xl mb-4"></i>
                                <p>Aucun devoir disponible pour le moment</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="absences" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-user-clock mr-2 text-yellow-600"></i>Mes Absences & Retards
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <div class="bg-gray-100 p-4 rounded-lg text-center">
                                <p class="text-sm text-gray-600">Absences non justifiées</p>
                                <p class="text-2xl font-bold text-red-600 mt-1"><?= $absences_stats['non_justifiees'] ?></p>
                            </div>
                            <div class="bg-gray-100 p-4 rounded-lg text-center">
                                <p class="text-sm text-gray-600">Absences justifiées</p>
                                <p class="text-2xl font-bold text-green-600 mt-1"><?= $absences_stats['justifiees'] ?></p>
                            </div>
                            <div class="bg-gray-100 p-4 rounded-lg text-center">
                                <p class="text-sm text-gray-600">Retards</p>
                                <p class="text-2xl font-bold text-yellow-600 mt-1"><?= $absences_stats['retards'] ?></p>
                            </div>
                        </div>
                        
                        <?php if (!empty($absences_details)): ?>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Heure</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Matière</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Justification</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php foreach ($absences_details as $absence): ?>
                                            <tr>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= formatDate($absence['date_cours'], 'd/m/Y') ?></td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('H\hi', strtotime($absence['heure_debut'])) . ' - ' . date('H\hi', strtotime($absence['heure_fin'])) ?></td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= securiser($absence['matiere']) ?></td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $absence['type'] === 'absence' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                                        <?= ucfirst($absence['type']) ?>
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $absence['justifiee'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                                        <?= $absence['justifiee'] ? 'Oui' : 'Non' ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-12 text-gray-500">
                                <i class="fas fa-user-clock text-4xl mb-4"></i>
                                <p>Aucune absence enregistrée pour le moment</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="documents" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-file-alt mr-2 text-blue-600"></i>Mes Documents
                        </h2>
                        <div class="text-center py-12 text-gray-500">
                            <i class="fas fa-folder-open text-4xl mb-4"></i>
                            <p>Cette section est en cours de développement. Vous pourrez bientôt y télécharger vos bulletins et autres documents officiels.</p>
                        </div>
                    </div>
                </div>

                <div id="profil" class="content-section hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            <i class="fas fa-user-cog mr-2 text-indigo-600"></i>Mon Profil
                        </h2>
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nom complet</label>
                                    <p class="mt-1 text-sm text-gray-900 font-semibold"><?= securiser($eleve_info['prenoms'] . ' ' . $eleve_info['nom']) ?></p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Numéro d'étudiant</label>
                                    <p class="mt-1 text-sm text-gray-900"><?= securiser($eleve_info['numero_etudiant']) ?></p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Classe</label>
                                    <p class="mt-1 text-sm text-gray-900"><?= securiser($eleve_info['classe_nom']) ?></p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Email</label>
                                    <p class="mt-1 text-sm text-gray-900"><?= securiser($eleve_info['email']) ?></p>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Dernière connexion</label>
                                <p class="mt-1 text-sm text-gray-900"><?= $eleve_info['derniere_connexion'] ? formatDate($eleve_info['derniere_connexion'], 'd/m/Y H:i') : 'N/A' ?></p>
                            </div>
                        </div>
                        <div class="mt-8 pt-6 border-t border-gray-200">
                            <h3 class="text-lg font-semibold mb-4">Mettre à jour mon mot de passe</h3>
                            <form action="update_password.php" method="POST">
                                <div class="space-y-4">
                                    <div>
                                        <label for="current_password" class="block text-sm font-medium text-gray-700">Mot de passe actuel</label>
                                        <input type="password" id="current_password" name="current_password" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2" required>
                                    </div>
                                    <div>
                                        <label for="new_password" class="block text-sm font-medium text-gray-700">Nouveau mot de passe</label>
                                        <input type="password" id="new_password" name="new_password" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2" required>
                                    </div>
                                    <div>
                                        <label for="confirm_password" class="block text-sm font-medium text-gray-700">Confirmer le nouveau mot de passe</label>
                                        <input type="password" id="confirm_password" name="confirm_password" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2" required>
                                    </div>
                                </div>
                                <div class="mt-6">
                                    <button type="submit" class="w-full inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                        Mettre à jour
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const navItems = document.querySelectorAll('.nav-item');
            const sections = document.querySelectorAll('.content-section');
            const quickActions = document.querySelectorAll('.quick-action');

            function showSection(sectionId) {
                sections.forEach(section => {
                    section.classList.add('hidden');
                });
                document.getElementById(sectionId).classList.remove('hidden');

                navItems.forEach(item => {
                    item.classList.remove('bg-blue-100', 'text-blue-700');
                    item.classList.add('text-gray-600');
                });
                document.querySelector(`.nav-item[data-section="${sectionId}"]`).classList.add('bg-blue-100', 'text-blue-700');
                document.querySelector(`.nav-item[data-section="${sectionId}"]`).classList.remove('text-gray-600');
            }

            navItems.forEach(item => {
                item.addEventListener('click', function() {
                    const sectionId = this.getAttribute('data-section');
                    showSection(sectionId);
                });
            });

            quickActions.forEach(action => {
                action.addEventListener('click', function() {
                    const actionType = this.getAttribute('data-action');
                    if (actionType === 'voir-devoirs') {
                        showSection('devoirs');
                    } else if (actionType === 'dernieres-notes') {
                        showSection('notes');
                    } else if (actionType === 'emploi-temps-jour') {
                        showSection('emploi-temps');
                        // Vous pouvez ajouter un scroll vers le jour actuel si nécessaire
                    }
                });
            });

            // Gérer le cas où l'utilisateur arrive avec un paramètre dans l'URL (e.g., ?section=notes)
            const urlParams = new URLSearchParams(window.location.search);
            const initialSection = urlParams.get('section') || 'dashboard';
            showSection(initialSection);
        });

        function formatDate(dateString) {
            if (!dateString) return '';
            const options = { year: 'numeric', month: 'long', day: 'numeric' };
            const date = new Date(dateString);
            return date.toLocaleDateString('fr-FR', options);
        }
    </script>
</body>
</html>