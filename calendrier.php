<?php
// =====================================
// calendrier.php
// Page du calendrier scolaire et des événements
// =====================================

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$page_titre = "Calendrier scolaire";

try {
    $pdo = getDatabase();

    // Paramètres de navigation
    $mois = isset($_GET['mois']) ? (int)$_GET['mois'] : date('n');
    $annee = isset($_GET['annee']) ? (int)$_GET['annee'] : date('Y');

    // Validation des paramètres
    if ($mois < 1 || $mois > 12) $mois = date('n');
    if ($annee < 2020 || $annee > 2030) $annee = date('Y');

    // Récupération des événements du mois
    $premier_jour = sprintf('%04d-%02d-01', $annee, $mois);
    $dernier_jour = date('Y-m-t', strtotime($premier_jour));

    $stmt = $pdo->prepare("
        SELECT *
        FROM evenements
        WHERE (date_debut BETWEEN ? AND ?)
           OR (date_fin BETWEEN ? AND ?)
           OR (date_debut <= ? AND date_fin >= ?)
        ORDER BY date_debut
    ");
    $stmt->execute([$premier_jour, $dernier_jour, $premier_jour, $dernier_jour, $premier_jour, $dernier_jour]);
    $evenements_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Jours fériés (si la table existe)
    $jours_feries = [];
    $stmt = $pdo->prepare("
        SELECT * FROM jours_feries 
        WHERE MONTH(date_jour) = ? AND YEAR(date_jour) = ?
        ORDER BY date_jour
    ");
    $stmt->execute([$mois, $annee]);
    $jours_feries = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Vacances (si la table existe)
    $vacances = [];
    $stmt = $pdo->prepare("
        SELECT * FROM periodes_vacances 
        WHERE (MONTH(date_debut) = ? OR MONTH(date_fin) = ?) 
          AND YEAR(date_debut) = ?
        ORDER BY date_debut
    ");
    $stmt->execute([$mois, $mois, $annee]);
    $vacances = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Événements à venir (prochains 3 mois)
    $stmt = $pdo->prepare("
        SELECT *
        FROM evenements
        WHERE date_debut >= CURDATE()
        ORDER BY date_debut
        LIMIT 10
    ");
    $stmt->execute();
    $evenements_prochains = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Organisation des événements par jour
    $evenements_par_jour = [];
    foreach ($evenements_mois as $evenement) {
        $date_debut = new DateTime($evenement['date_debut']);
        $date_fin = new DateTime($evenement['date_fin'] ?: $evenement['date_debut']);

        while ($date_debut <= $date_fin) {
            $jour = $date_debut->format('j');
            if (!isset($evenements_par_jour[$jour])) {
                $evenements_par_jour[$jour] = [];
            }
            $evenements_par_jour[$jour][] = $evenement;
            $date_debut->modify('+1 day');
        }
    }

    // Jours fériés par jour
    $feries_par_jour = [];
    foreach ($jours_feries as $ferie) {
        $jour = date('j', strtotime($ferie['date_jour']));
        $feries_par_jour[$jour] = $ferie;
    }

    // Vérification des périodes de vacances
    function estEnVacances($jour, $mois, $annee, $vacances) {
        $date_check = sprintf('%04d-%02d-%02d', $annee, $mois, $jour);
        foreach ($vacances as $periode) {
            if ($date_check >= $periode['date_debut'] && $date_check <= $periode['date_fin']) {
                return $periode;
            }
        }
        return false;
    }

    // Informations du mois
    $nom_mois = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
        5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
        9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
    ];

    $premier_jour_semaine = date('N', strtotime($premier_jour));
    $nombre_jours = date('t', strtotime($premier_jour));

} catch (PDOException $e) {
    ajouterMessage("Erreur lors du chargement du calendrier : " . $e->getMessage(), 'error');
    $evenements_mois = [];
    $evenements_prochains = [];
    $feries_par_jour = [];
    $vacances = [];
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
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background-color: #e5e7eb;
        }
        .calendar-day {
            background-color: white;
            min-height: 120px;
            padding: 8px;
            position: relative;
            border: 1px solid transparent;
            transition: all 0.2s ease;
        }
        .calendar-day:hover {
            border-color: #3b82f6;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.15);
        }
        .calendar-day.other-month {
            background-color: #f9fafb;
            color: #9ca3af;
        }
        .calendar-day.today {
            background-color: #dbeafe;
            border-color: #3b82f6;
        }
        .calendar-day.weekend {
            background-color: #fef7f0;
        }
        .calendar-day.holiday {
            background-color: #fef2f2;
        }
        .calendar-day.vacation {
            background-color: #f0fdf4;
        }
        .event-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 4px;
        }
        .event-item {
            font-size: 10px;
            padding: 2px 4px;
            border-radius: 3px;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            cursor: pointer;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            position: relative;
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
                            <i class="fas fa-calendar text-blue-600 mr-3"></i>
                            Calendrier scolaire
                        </h1>
                        <p class="text-gray-600">
                            Événements, vacances et dates importantes de l'année scolaire 2025-2026
                        </p>
                    </div>
                    
                    <?php if (estConnecte() && (getTypeUtilisateur() === 'admin' || getTypeUtilisateur() === 'enseignant')): ?>
                    <div class="flex space-x-3">
                        <button onclick="window.location.href='ajouter-evenement.php'" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-plus mr-2"></i>Ajouter événement
                        </button>
                        <button onclick="exportCalendar()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                            <i class="fas fa-download mr-2"></i>Exporter
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Calendrier principal -->
            <div class="lg:col-span-3">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <!-- Navigation du calendrier -->
                    <div class="px-6 py-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xl font-semibold text-gray-900">
                                <?= $nom_mois[$mois] ?> <?= $annee ?>
                            </h2>
                            <div class="flex space-x-2">
                                <?php
                                $mois_prec = $mois == 1 ? 12 : $mois - 1;
                                $annee_prec = $mois == 1 ? $annee - 1 : $annee;
                                $mois_suiv = $mois == 12 ? 1 : $mois + 1;
                                $annee_suiv = $mois == 12 ? $annee + 1 : $annee;
                                ?>
                                <a href="?mois=<?= $mois_prec ?>&annee=<?= $annee_prec ?>" class="p-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition-colors">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                                <button onclick="window.location.href='?mois=<?= date('n') ?>&annee=<?= date('Y') ?>'" class="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors text-sm">
                                    Aujourd'hui
                                </button>
                                <a href="?mois=<?= $mois_suiv ?>&annee=<?= $annee_suiv ?>" class="p-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition-colors">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Grille du calendrier -->
                    <div class="p-6">
                        <!-- En-têtes des jours -->
                        <div class="calendar-grid mb-1">
                            <?php 
                            $jours_semaine = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
                            foreach ($jours_semaine as $jour): 
                            ?>
                                <div class="p-3 text-center font-semibold text-gray-700 bg-gray-50">
                                    <?= $jour ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Jours du calendrier -->
                        <div class="calendar-grid">
                            <?php
                            // Jours du mois précédent pour compléter la première semaine
                            for ($i = 1; $i < $premier_jour_semaine; $i++) {
                                $jour_precedent = date('j', strtotime('-' . ($premier_jour_semaine - $i) . ' days', strtotime($premier_jour)));
                                echo '<div class="calendar-day other-month">' . $jour_precedent . '</div>';
                            }

                            // Jours du mois actuel
                            for ($jour = 1; $jour <= $nombre_jours; $jour++) {
                                $date_complete = sprintf('%04d-%02d-%02d', $annee, $mois, $jour);
                                $jour_semaine = date('N', strtotime($date_complete));
                                $est_aujourd_hui = $date_complete === date('Y-m-d');
                                
                                $classes = ['calendar-day'];
                                if ($est_aujourd_hui) $classes[] = 'today';
                                if ($jour_semaine >= 6) $classes[] = 'weekend';
                                if (isset($feries_par_jour[$jour])) $classes[] = 'holiday';
                                if (estEnVacances($jour, $mois, $annee, $vacances)) $classes[] = 'vacation';
                                
                                echo '<div class="' . implode(' ', $classes) . '" onclick="afficherJour(' . $jour . ', ' . $mois . ', ' . $annee . ')">';
                                echo '<div class="font-semibold text-sm mb-1">' . $jour . '</div>';
                                
                                // Jour férié
                                if (isset($feries_par_jour[$jour])) {
                                    echo '<div class="text-xs text-red-600 font-medium mb-1">';
                                    echo '<i class="fas fa-star mr-1"></i>' . substr($feries_par_jour[$jour]['nom'], 0, 15);
                                    echo '</div>';
                                }
                                
                                // Période de vacances
                                $periode_vacances = estEnVacances($jour, $mois, $annee, $vacances);
                                if ($periode_vacances) {
                                    echo '<div class="text-xs text-green-600 font-medium mb-1">';
                                    echo '<i class="fas fa-umbrella-beach mr-1"></i>' . substr($periode_vacances['nom'], 0, 12);
                                    echo '</div>';
                                }
                                
                                // Événements du jour
                                if (isset($evenements_par_jour[$jour])) {
                                    $nb_affiches = 0;
                                    foreach ($evenements_par_jour[$jour] as $evenement) {
                                        if ($nb_affiches >= 2) {
                                            echo '<div class="text-xs text-gray-500">+' . (count($evenements_par_jour[$jour]) - 2) . ' autre(s)</div>';
                                            break;
                                        }
                                        
                                        $couleur = $evenement['couleur'] ?? '#3B82F6';
                                        echo '<div class="event-item text-white" style="background-color: ' . $couleur . ';" onclick="event.stopPropagation(); afficherEvenement(' . $evenement['id'] . ')">';
                                        echo '<span class="event-dot" style="background-color: rgba(255,255,255,0.7);"></span>';
                                        echo substr($evenement['titre'], 0, 20);
                                        if (strlen($evenement['titre']) > 20) echo '...';
                                        echo '</div>';
                                        
                                        $nb_affiches++;
                                    }
                                }
                                
                                echo '</div>';
                            }

                            // Compléter avec les premiers jours du mois suivant
                            $jours_affiches = $premier_jour_semaine + $nombre_jours - 1;
                            $cases_restantes = $jours_affiches % 7 === 0 ? 0 : 7 - ($jours_affiches % 7);
                            
                            for ($i = 1; $i <= $cases_restantes; $i++) {
                                echo '<div class="calendar-day other-month">' . $i . '</div>';
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar avec événements -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Événements à venir -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="px-4 py-3 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">
                            <i class="fas fa-clock text-blue-600 mr-2"></i>
                            Prochains événements
                        </h3>
                    </div>
                    <div class="p-4 space-y-3">
                        <?php if (empty($evenements_prochains)): ?>
                            <p class="text-gray-500 text-sm">Aucun événement programmé</p>
                        <?php else: ?>
                            <?php foreach ($evenements_prochains as $evenement): ?>
                                <div class="border-l-4 pl-3 py-2 cursor-pointer hover:bg-gray-50 rounded-r" 
                                     style="border-color: <?= $evenement['couleur'] ?? '#3B82F6' ?>;"
                                     onclick="afficherEvenement(<?= $evenement['id'] ?>)">
                                    <div class="font-medium text-sm text-gray-900">
                                        <?= securiser($evenement['titre']) ?>
                                    </div>
                                    <div class="text-xs text-gray-600 mt-1">
                                        <i class="fas fa-calendar mr-1"></i>
                                        <?= formatDate($evenement['date_debut']) ?>
                                        <?php if ($evenement['heure_debut']): ?>
                                            à <?= substr($evenement['heure_debut'], 0, 5) ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($evenement['nom_type']): ?>
                                        <div class="text-xs text-gray-500 mt-1">
                                            <?= securiser($evenement['nom_type']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Légende -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="px-4 py-3 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">
                            <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                            Légende
                        </h3>
                    </div>
                    <div class="p-4 space-y-3 text-sm">
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-blue-100 border border-blue-300 rounded mr-3"></div>
                            <span>Jour actuel</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-orange-50 border border-orange-200 rounded mr-3"></div>
                            <span>Week-end</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-red-50 border border-red-200 rounded mr-3"></div>
                            <span>Jour férié</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-green-50 border border-green-200 rounded mr-3"></div>
                            <span>Vacances</span>
                        </div>
                    </div>
                </div>

                <!-- Navigation rapide -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="px-4 py-3 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">
                            <i class="fas fa-fast-forward text-blue-600 mr-2"></i>
                            Navigation rapide
                        </h3>
                    </div>
                    <div class="p-4 grid grid-cols-1 gap-2">
                        <?php
                        $mois_annee_actuelle = date('n');
                        $annee_actuelle = date('Y');
                        $mois_navigation = [
                            ['mois' => 9, 'nom' => 'Septembre', 'annee' => 2025],
                            ['mois' => 10, 'nom' => 'Octobre', 'annee' => 2025], 
                            ['mois' => 11, 'nom' => 'Novembre', 'annee' => 2025],
                            ['mois' => 12, 'nom' => 'Décembre', 'annee' => 2025],
                            ['mois' => 1, 'nom' => 'Janvier', 'annee' => 2026],
                            ['mois' => 2, 'nom' => 'Février', 'annee' => 2026]
                        ];
                        ?>
                        <?php foreach ($mois_navigation as $nav): ?>
                            <a href="?mois=<?= $nav['mois'] ?>&annee=<?= $nav['annee'] ?>" 
                               class="text-sm px-3 py-2 text-center rounded-lg transition-colors <?= ($mois == $nav['mois'] && $annee == $nav['annee']) ? 'bg-blue-100 text-blue-700' : 'bg-gray-50 text-gray-700 hover:bg-gray-100' ?>">
                                <?= $nav['nom'] ?> <?= $nav['annee'] ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Informations importantes -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mt-8">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-exclamation-circle text-yellow-500 mr-2"></i>
                    Informations importantes - Année scolaire 2025-2026
                </h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div>
                        <h4 class="font-semibold text-gray-900 mb-2">Périodes scolaires</h4>
                        <ul class="text-sm text-gray-600 space-y-1">
                            <li>• 1er Trimestre : Sept - Déc 2025</li>
                            <li>• 2ème Trimestre : Jan - Mars 2026</li>
                            <li>• 3ème Trimestre : Avril - Juin 2026</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-900 mb-2">Examens importants</h4>
                        <ul class="text-sm text-gray-600 space-y-1">
                            <li>• Compositions 1er trimestre : Nov 2025</li>
                            <li>• Compositions 2ème trimestre : Mars 2026</li>
                            <li>• BEPC Blanc : Avril 2026</li>
                            <li>• Examens officiels : Juin 2026</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-900 mb-2">Vacances scolaires</h4>
                        <ul class="text-sm text-gray-600 space-y-1">
                            <li>• Noël : 21 Déc - 6 Jan</li>
                            <li>• Pâques : 5 - 21 Avril 2026</li>
                            <li>• Grandes vacances : Juillet-Août</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour afficher les détails d'un événement -->
    <div id="eventModal" class="modal">
        <div class="modal-content">
            <div class="flex justify-between items-start mb-4">
                <h3 class="text-xl font-semibold" id="eventTitle"></h3>
                <button onclick="fermerModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div id="eventDetails"></div>
        </div>
    </div>

    <script>
        function afficherJour(jour, mois, annee) {
            // Optionnel : afficher les détails d'un jour
            console.log('Jour sélectionné:', jour, mois, annee);
        }

        function afficherEvenement(eventId) {
            // Récupérer les détails de l'événement via AJAX
            fetch('api/get-evenement.php?id=' + eventId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const event = data.evenement;
                        document.getElementById('eventTitle').textContent = event.titre;
                        
                        let details = '<div class="space-y-3">';
                        
                        if (event.description) {
                            details += '<div><strong>Description:</strong><br>' + event.description + '</div>';
                        }
                        
                        details += '<div><strong>Date:</strong> ' + event.date_debut;
                        if (event.date_fin && event.date_fin !== event.date_debut) {
                            details += ' au ' + event.date_fin;
                        }
                        details += '</div>';
                        
                        if (event.heure_debut) {
                            details += '<div><strong>Heure:</strong> ' + event.heure_debut.substring(0, 5);
                            if (event.heure_fin) {
                                details += ' - ' + event.heure_fin.substring(0, 5);
                            }
                            details += '</div>';
                        }
                        
                        if (event.lieu) {
                            details += '<div><strong>Lieu:</strong> ' + event.lieu + '</div>';
                        }
                        
                        if (event.nom_type) {
                            details += '<div><strong>Type:</strong> <span class="px-2 py-1 rounded-full text-sm" style="background-color: ' + event.couleur + '; color: white;">' + event.nom_type + '</span></div>';
                        }
                        
                        details += '</div>';
                        
                        document.getElementById('eventDetails').innerHTML = details;
                        document.getElementById('eventModal').style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur lors du chargement de l\'événement');
                });
        }

        function fermerModal() {
            document.getElementById('eventModal').style.display = 'none';
        }

        function exportCalendar() {
            window.open('export/calendrier.php?mois=<?= $mois ?>&annee=<?= $annee ?>', '_blank');
        }

        // Fermer la modal en cliquant à l'extérieur
        window.onclick = function(event) {
            const modal = document.getElementById('eventModal');
            if (event.target === modal) {
                fermerModal();
            }
        }

        // Navigation au clavier
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                fermerModal();
            } else if (e.key === 'ArrowLeft') {
                window.location.href = '?mois=<?= $mois_prec ?>&annee=<?= $annee_prec ?>';
            } else if (e.key === 'ArrowRight') {
                window.location.href = '?mois=<?= $mois_suiv ?>&annee=<?= $annee_suiv ?>';
            }
        });
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>