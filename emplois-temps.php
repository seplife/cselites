<?php
// =====================================
// emplois-temps.php
// Page de consultation des emplois du temps
// =====================================

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Vérification de la connexion et des permissions
if (!estConnecte()) {
    redirect('login.php');
}

$user_type = getTypeUtilisateur();
$page_titre = "Emplois du temps";

// Initialisation 🔥
$emplois_temps = [];
$classes = [];
$semaines = [];
$grille_emploi = [];

try {
    $pdo = getDatabase();
    
    // Filtres
    $classe_filter = $_GET['classe'] ?? '';
    $semaine_filter = $_GET['semaine'] ?? date('Y-W'); // Semaine actuelle par défaut
    
    // Récupération des semaines disponibles (8 semaines : 4 passées + actuelle + 3 futures)
    for ($i = -4; $i <= 3; $i++) {
        $date = new DateTime();
        $date->modify("$i week");
        $semaine_num = $date->format('Y-W');
        $debut_semaine = clone $date;
        $debut_semaine->modify('monday this week');
        $fin_semaine = clone $debut_semaine;
        $fin_semaine->modify('+6 days');
        
        $semaines[] = [
            'numero' => $semaine_num,
            'libelle' => 'Semaine du ' . $debut_semaine->format('d/m') . ' au ' . $fin_semaine->format('d/m/Y'),
            'debut' => $debut_semaine->format('Y-m-d'),
            'fin' => $fin_semaine->format('Y-m-d')
        ];
    }
    
    // Jours de la semaine
    $jours = [
        'lundi' => 'Lundi',
        'mardi' => 'Mardi', 
        'mercredi' => 'Mercredi',
        'jeudi' => 'Jeudi',
        'vendredi' => 'Vendredi',
        'samedi' => 'Samedi'
    ];
    
    // Créneaux horaires
    $creneaux = [
        '07:30-08:30' => '7h30-8h30',
        '08:30-09:30' => '8h30-9h30',
        '09:30-10:30' => '9h30-10h30',
        '10:45-11:45' => '10h45-11h45',
        '11:45-12:45' => '11h45-12h45',
        '14:00-15:00' => '14h00-15h00',
        '15:00-16:00' => '15h00-16h00',
        '16:00-17:00' => '16h00-17h00'
    ];
    
    if ($user_type === 'eleve') {
        // Pour un élève : afficher son emploi du temps
        $stmt = $pdo->prepare("
            SELECT et.*, m.nom_matiere, m.couleur, c.nom_classe, s.nom_salle,
                   CONCAT(ens.nom, ' ', ens.prenoms) as enseignant_nom
            FROM emplois_temps et
            JOIN eleves e ON et.classe_id = e.classe_id
            JOIN matieres m ON et.matiere_id = m.id
            JOIN classes c ON et.classe_id = c.id
            LEFT JOIN salles s ON et.salle_id = s.id
            LEFT JOIN enseignants ens ON m.enseignant_id = ens.id
            WHERE e.id = ?
            ORDER BY et.jour, et.heure_debut
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $emplois_temps = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($user_type === 'parent') {
        // Pour un parent : afficher les emplois du temps de ses enfants
        $stmt = $pdo->prepare("
            SELECT et.*, m.nom_matiere, m.couleur, c.nom_classe, s.nom_salle,
                   CONCAT(ens.nom, ' ', ens.prenoms) as enseignant_nom,
                   CONCAT(e.nom, ' ', e.prenoms) as eleve_nom
            FROM emplois_temps et
            JOIN eleves e ON et.classe_id = e.classe_id
            JOIN matieres m ON et.matiere_id = m.id
            JOIN classes c ON et.classe_id = c.id
            LEFT JOIN salles s ON et.salle_id = s.id
            LEFT JOIN enseignants ens ON m.enseignant_id = ens.id
            WHERE e.parent_id = ?
            ORDER BY e.nom, e.prenoms, et.jour, et.heure_debut
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $emplois_temps = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($user_type === 'enseignant') {
        // Pour un enseignant : afficher son emploi du temps
        $query = "
            SELECT et.*, m.nom_matiere, m.couleur, c.nom_classe, s.nom_salle
            FROM emplois_temps et
            JOIN matieres m ON et.matiere_id = m.id
            JOIN classes c ON et.classe_id = c.id
            LEFT JOIN salles s ON et.salle_id = s.id
            WHERE m.enseignant_id = ?
        ";
        
        $params = [$_SESSION['user_id']];
        
        if ($classe_filter) {
            $query .= " AND c.id = ?";
            $params[] = $classe_filter;
        }
        
        $query .= " ORDER BY et.jour, et.heure_debut";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $emplois_temps = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Récupération des classes de l'enseignant
        $stmt = $pdo->prepare("
            SELECT DISTINCT c.id, c.nom_classe 
            FROM classes c
            JOIN matieres m ON c.id = m.classe_id
            WHERE m.enseignant_id = ?
            ORDER BY c.nom_classe
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        // Pour l'administration : vue globale
        $query = "
            SELECT et.*, m.nom_matiere, m.couleur, c.nom_classe, s.nom_salle,
                   CONCAT(ens.nom, ' ', ens.prenoms) as enseignant_nom
            FROM emplois_temps et
            JOIN matieres m ON et.matiere_id = m.id
            JOIN classes c ON et.classe_id = c.id
            LEFT JOIN salles s ON et.salle_id = s.id
            LEFT JOIN enseignants ens ON m.enseignant_id = ens.id
            WHERE 1=1
        ";
        
        $params = [];
        
        if ($classe_filter) {
            $query .= " AND c.id = ?";
            $params[] = $classe_filter;
        }
        
        $query .= " ORDER BY c.nom_classe, et.jour, et.heure_debut";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $emplois_temps = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Récupération de toutes les classes
        $stmt = $pdo->prepare("SELECT id, nom_classe FROM classes ORDER BY nom_classe");
        $stmt->execute();
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Organiser les emplois du temps par grille
    foreach ($emplois_temps as $cours) {
        $creneau = $cours['heure_debut'] . '-' . $cours['heure_fin'];
        $jour = $cours['jour'];
        
        if ($user_type === 'parent') {
            $key = $cours['eleve_nom'];
        } elseif ($user_type === 'admin' && !$classe_filter) {
            $key = $cours['nom_classe'];
        } else {
            $key = 'planning';
        }
        
        $grille_emploi[$key][$jour][$creneau] = $cours;
    }
    
} catch (PDOException $e) {
    ajouterMessage("Erreur lors du chargement des emplois du temps : " . $e->getMessage(), 'error');
    $emplois_temps = [];
    $grille_emploi = []; // 🔥 fallback propre
}

include 'includes/header.php';
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_titre ?> - Cours Secondaire Elites Divo</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .cours-item {
            font-size: 12px;
            line-height: 1.3;
            min-height: 60px;
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        .cours-item:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .planning-grid {
            display: grid;
            grid-template-columns: 100px repeat(6, 1fr);
            gap: 1px;
            background-color: #e5e7eb;
        }
        .planning-header {
            background-color: #f9fafb;
            padding: 12px 8px;
            font-weight: 600;
            text-align: center;
            font-size: 14px;
        }
        .planning-cell {
            background-color: white;
            min-height: 80px;
            padding: 4px;
            position: relative;
        }
        .time-cell {
            background-color: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            font-size: 12px;
            writing-mode: vertical-rl;
            text-orientation: mixed;
        }
    </style>
</head>
<body class="bg-gray-50 font-inter pt-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- En-tête de page -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
            <div class="px-6 py-8">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 mb-2">
                            <i class="fas fa-calendar-alt text-blue-600 mr-3"></i>
                            Emplois du temps
                        </h1>
                        <p class="text-gray-600">
                            <?php if ($user_type === 'eleve'): ?>
                                Consultez votre planning de cours
                            <?php elseif ($user_type === 'parent'): ?>
                                Planning des cours de vos enfants
                            <?php elseif ($user_type === 'enseignant'): ?>
                                Votre planning d'enseignement
                            <?php else: ?>
                                Gestion des emplois du temps de l'établissement
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <?php if ($user_type === 'admin'): ?>
                    <div class="flex space-x-3">
                        <button onclick="window.location.href='gestion-emplois-temps.php'" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-edit mr-2"></i>Gérer
                        </button>
                        <button onclick="exportPlanning()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                            <i class="fas fa-download mr-2"></i>Exporter
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
            <div class="px-6 py-4">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Sélection</h3>
                <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <?php if ($user_type === 'enseignant' || $user_type === 'admin'): ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Classe</label>
                        <select name="classe" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">
                                <?= $user_type === 'admin' ? 'Toutes les classes' : 'Mes classes' ?>
                            </option>
                            <?php foreach ($classes as $classe): ?>
                                <option value="<?= $classe['id'] ?>" <?= $classe_filter == $classe['id'] ? 'selected' : '' ?>>
                                    <?= securiser($classe['nom_classe']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Semaine</label>
                        <select name="semaine" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <?php foreach ($semaines as $semaine): ?>
                                <option value="<?= $semaine['numero'] ?>" <?= $semaine_filter == $semaine['numero'] ? 'selected' : '' ?>>
                                    <?= $semaine['libelle'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-eye mr-2"></i>Afficher
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Navigation rapide -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
            <div class="px-6 py-4">
                <div class="flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-gray-900">Navigation rapide</h3>
                    <div class="flex space-x-2">
                        <?php
                        $semaine_precedente = date('Y-W', strtotime('-1 week', strtotime($semaine_filter . '-1')));
                        $semaine_suivante = date('Y-W', strtotime('+1 week', strtotime($semaine_filter . '-1')));
                        $params_prev = $_GET; $params_prev['semaine'] = $semaine_precedente;
                        $params_next = $_GET; $params_next['semaine'] = $semaine_suivante;
                        ?>
                        <a href="?<?= http_build_query($params_prev) ?>" class="bg-gray-100 text-gray-700 px-3 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                            <i class="fas fa-chevron-left mr-1"></i>Précédente
                        </a>
                        <button onclick="window.location.href='?<?= http_build_query(array_merge($_GET, ['semaine' => date('Y-W')])) ?>'" class="bg-blue-100 text-blue-700 px-3 py-2 rounded-lg hover:bg-blue-200 transition-colors">
                            <i class="fas fa-home mr-1"></i>Actuelle
                        </button>
                        <a href="?<?= http_build_query($params_next) ?>" class="bg-gray-100 text-gray-700 px-3 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                            Suivante<i class="fas fa-chevron-right ml-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grilles d'emplois du temps -->
        <?php foreach ($grille_emploi as $nom_grille => $planning): ?>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <?php if ($user_type === 'parent'): ?>
                        Emploi du temps de <?= securiser($nom_grille) ?>
                    <?php elseif ($user_type === 'admin' && !$classe_filter): ?>
                        Classe <?= securiser($nom_grille) ?>
                    <?php else: ?>
                        Emploi du temps
                    <?php endif; ?>
                </h3>
            </div>
            
            <div class="p-6 overflow-x-auto">
                <div class="planning-grid min-w-full">
                    <!-- En-tête -->
                    <div class="planning-header">Horaires</div>
                    <?php foreach ($jours as $jour_key => $jour_nom): ?>
                        <div class="planning-header"><?= $jour_nom ?></div>
                    <?php endforeach; ?>
                    
                    <!-- Lignes des créneaux -->
                    <?php foreach ($creneaux as $creneau_key => $creneau_nom): ?>
                        <div class="time-cell"><?= $creneau_nom ?></div>
                        <?php foreach ($jours as $jour_key => $jour_nom): ?>
                            <div class="planning-cell">
                                <?php if (isset($planning[$jour_key][$creneau_key])): 
                                    $cours = $planning[$jour_key][$creneau_key];
                                    $couleur = $cours['couleur'] ?? '#3B82F6';
                                ?>
                                    <div class="cours-item p-2 text-white h-full" style="background-color: <?= $couleur ?>;">
                                        <div class="font-semibold text-xs mb-1">
                                            <?= securiser($cours['nom_matiere']) ?>
                                        </div>
                                        <?php if ($user_type !== 'eleve' && isset($cours['nom_classe'])): ?>
                                            <div class="text-xs opacity-90">
                                                <?= securiser($cours['nom_classe']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (isset($cours['nom_salle'])): ?>
                                            <div class="text-xs opacity-90">
                                                <i class="fas fa-map-marker-alt mr-1"></i><?= securiser($cours['nom_salle']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($user_type !== 'enseignant' && isset($cours['enseignant_nom'])): ?>
                                            <div class="text-xs opacity-90">
                                                <?= securiser($cours['enseignant_nom']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($grille_emploi)): ?>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="px-6 py-12 text-center">
                <i class="fas fa-calendar-times text-gray-300 text-6xl mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">Aucun emploi du temps</h3>
                <p class="text-gray-600">Aucun cours n'est programmé pour cette période.</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Informations complémentaires -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mt-8">
            <div class="px-6 py-4">
                <h4 class="text-md font-semibold text-gray-900 mb-3">Informations</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm text-gray-600">
                    <div>
                        <h5 class="font-medium text-gray-900 mb-2">Horaires de l'établissement</h5>
                        <ul class="space-y-1">
                            <li>• Lundi - Vendredi : 7h30 - 17h00</li>
                            <li>• Samedi : 7h30 - 12h00 (activités)</li>
                            <li>• Pause déjeuner : 12h45 - 14h00</li>
                        </ul>
                    </div>
                    <div>
                        <h5 class="font-medium text-gray-900 mb-2">Contact</h5>
                        <ul class="space-y-1">
                            <li>• Vie scolaire : +225 05 55 35 28 67</li>
                            <li>• Administration : contact@cselitesdivo.ci</li>
                            <li>• En cas d'absence : prevenir avant 8h00</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function exportPlanning() {
            const params = new URLSearchParams(window.location.search);
            window.open('export/emploi-temps.php?' + params.toString(), '_blank');
        }

        // Auto-actualisation toutes les 5 minutes
        setTimeout(() => {
            window.location.reload();
        }, 300000);
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>