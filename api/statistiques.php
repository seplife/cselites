<?php
// =====================================
// api/statistiques.php
// API pour récupérer les statistiques du site
// =====================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/security.php';

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

// Vérifier le rate limiting pour éviter les abus
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!checkRateLimit($ip . '_stats', 10, 60)) { // 10 requêtes par minute
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Trop de requêtes']);
    exit;
}

try {
    $pdo = getDatabase();
    
    if (!$pdo) {
        throw new Exception("Connexion base de données indisponible");
    }
    
    $stats = [];
    
    // Récupération de l'année scolaire active
    $stmt = $pdo->prepare("SELECT id, annee FROM annees_scolaires WHERE active = 1 LIMIT 1");
    $stmt->execute();
    $annee_active = $stmt->fetch();
    
    if (!$annee_active) {
        // Utiliser des données par défaut si pas d'année active
        $stats = getDefaultStats();
        echo json_encode(['success' => true, 'data' => $stats, 'source' => 'default']);
        exit;
    }
    
    $annee_active_id = $annee_active['id'];
    
    // ===== STATISTIQUES DES ÉLÈVES =====
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_eleves,
            COUNT(CASE WHEN sexe = 'M' THEN 1 END) as garcons,
            COUNT(CASE WHEN sexe = 'F' THEN 1 END) as filles,
            AVG(YEAR(CURDATE()) - YEAR(date_naissance)) as age_moyen
        FROM eleves 
        WHERE statut = 'inscrit' AND annee_scolaire_id = ?
    ");
    $stmt->execute([$annee_active_id]);
    $stats_eleves = $stmt->fetch();
    
    // Répartition par classe
    $stmt = $pdo->prepare("
        SELECT 
            c.nom as classe,
            c.niveau,
            COUNT(e.id) as effectif,
            c.effectif_max,
            ROUND((COUNT(e.id) * 100.0 / c.effectif_max), 1) as taux_remplissage
        FROM classes c
        LEFT JOIN eleves e ON c.id = e.classe_id 
            AND e.statut = 'inscrit' 
            AND e.annee_scolaire_id = ?
        GROUP BY c.id, c.nom, c.niveau, c.effectif_max
        ORDER BY c.niveau
    ");
    $stmt->execute([$annee_active_id]);
    $repartition_classes = $stmt->fetchAll();
    
    // ===== STATISTIQUES DES ENSEIGNANTS =====
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_enseignants,
            COUNT(CASE WHEN is_professeur_principal = 1 THEN 1 END) as professeurs_principaux,
            AVG(DATEDIFF(CURDATE(), date_embauche) / 365) as anciennete_moyenne
        FROM enseignants 
        WHERE statut = 'actif'
    ");
    $stmt->execute();
    $stats_enseignants = $stmt->fetch();
    
    // ===== PERFORMANCES ACADÉMIQUES =====
    // Période active
    $stmt = $pdo->prepare("SELECT id, nom FROM periodes WHERE active = 1 AND annee_scolaire_id = ? LIMIT 1");
    $stmt->execute([$annee_active_id]);
    $periode_active = $stmt->fetch();
    
    $moyennes_classes = [];
    $taux_reussite_global = 0;
    
    if ($periode_active) {
        // Moyennes par classe
        $stmt = $pdo->prepare("
            SELECT 
                c.nom as classe,
                c.niveau,
                COUNT(DISTINCT e.id) as nb_eleves,
                AVG(CASE WHEN n.note IS NOT NULL AND n.absent = 0 THEN n.note END) as moyenne_classe,
                COUNT(CASE WHEN n.note >= 16 AND n.absent = 0 THEN 1 END) as mentions_tres_bien,
                COUNT(CASE WHEN n.note >= 14 AND n.note < 16 AND n.absent = 0 THEN 1 END) as mentions_bien,
                COUNT(CASE WHEN n.note >= 12 AND n.note < 14 AND n.absent = 0 THEN 1 END) as mentions_assez_bien,
                COUNT(CASE WHEN n.note >= 10 AND n.note < 12 AND n.absent = 0 THEN 1 END) as mentions_passable,
                COUNT(CASE WHEN n.note < 10 AND n.absent = 0 THEN 1 END) as echecs
            FROM classes c
            LEFT JOIN eleves e ON c.id = e.classe_id AND e.statut = 'inscrit'
            LEFT JOIN notes n ON e.id = n.eleve_id
            LEFT JOIN evaluations ev ON n.evaluation_id = ev.id
            WHERE ev.periode_id = ?
            GROUP BY c.id, c.nom, c.niveau
            ORDER BY c.niveau
        ");
        $stmt->execute([$periode_active['id']]);
        $moyennes_classes = $stmt->fetchAll();
        
        // Taux de réussite global
        $stmt = $pdo->prepare("
            SELECT 
                (COUNT(CASE WHEN moyenne >= 10 THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0)) as taux_reussite
            FROM (
                SELECT 
                    e.id,
                    AVG(n.note) as moyenne
                FROM eleves e
                JOIN notes n ON e.id = n.eleve_id
                JOIN evaluations ev ON n.evaluation_id = ev.id
                WHERE ev.periode_id = ? AND n.absent = 0 AND e.statut = 'inscrit'
                GROUP BY e.id
            ) as moyennes_eleves
        ");
        $stmt->execute([$periode_active['id']]);
        $result = $stmt->fetch();
        $taux_reussite_global = round($result['taux_reussite'] ?? 95, 1);
    }
    
    // ===== ACTIVITÉS RÉCENTES =====
    // Absences du jour
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as absences_aujourdhui
        FROM absences a
        JOIN eleves e ON a.eleve_id = e.id
        WHERE a.date_absence = CURDATE() 
        AND e.statut = 'inscrit'
        AND e.annee_scolaire_id = ?
    ");
    $stmt->execute([$annee_active_id]);
    $absences_aujourdhui = $stmt->fetchColumn();
    
    // Devoirs à rendre cette semaine
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as devoirs_semaine
        FROM devoirs d
        JOIN classes c ON d.classe_id = c.id
        WHERE d.date_limite BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        AND d.statut = 'actif'
    ");
    $stmt->execute();
    $devoirs_semaine = $stmt->fetchColumn();
    
    // Évaluations cette semaine
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as evaluations_semaine
        FROM evaluations e
        WHERE e.date_evaluation BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        AND e.statut IN ('programmee', 'en_cours')
    ");
    $stmt->execute();
    $evaluations_semaine = $stmt->fetchColumn();
    
    // ===== STATISTIQUES FINANCIÈRES =====
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_factures,
            SUM(montant_total) as montant_total_factures,
            SUM(CASE WHEN statut = 'payee' THEN montant_total ELSE 0 END) as montant_paye,
            SUM(CASE WHEN statut = 'impayee' THEN montant_total ELSE 0 END) as montant_impaye,
            COUNT(CASE WHEN statut = 'payee' THEN 1 END) as factures_payees,
            COUNT(CASE WHEN statut = 'impayee' THEN 1 END) as factures_impayees
        FROM factures f
        JOIN eleves e ON f.eleve_id = e.id
        WHERE e.annee_scolaire_id = ?
    ");
    $stmt->execute([$annee_active_id]);
    $stats_financieres = $stmt->fetch();
    
    // Taux de paiement
    $taux_paiement = 0;
    if ($stats_financieres['total_factures'] > 0) {
        $taux_paiement = round(($stats_financieres['factures_payees'] * 100.0) / $stats_financieres['total_factures'], 1);
    }
    
    // ===== MESSAGES ET COMMUNICATION =====
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_messages,
            COUNT(CASE WHEN statut = 'nouveau' THEN 1 END) as messages_non_lus,
            COUNT(CASE WHEN date_envoi >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as messages_cette_semaine
        FROM messages_contact
    ");
    $stmt->execute();
    $stats_messages = $stmt->fetch();
    
    // Newsletter
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_abonnes,
            COUNT(CASE WHEN statut = 'actif' THEN 1 END) as abonnes_actifs,
            COUNT(CASE WHEN date_inscription >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 END) as nouveaux_abonnes_mois
        FROM newsletter
    ");
    $stmt->execute();
    $stats_newsletter = $stmt->fetch();
    
    // ===== COMPILATION DES STATISTIQUES =====
    $response = [
        'success' => true,
        'data' => [
            'annee_scolaire' => $annee_active['annee'],
            'eleves' => [
                'total' => (int) $stats_eleves['total_eleves'],
                'garcons' => (int) $stats_eleves['garcons'],
                'filles' => (int) $stats_eleves['filles'],
                'age_moyen' => round($stats_eleves['age_moyen'] ?? 0, 1),
                'repartition_classes' => $repartition_classes
            ],
            'enseignants' => [
                'total' => (int) $stats_enseignants['total_enseignants'],
                'professeurs_principaux' => (int) $stats_enseignants['professeurs_principaux'],
                'anciennete_moyenne' => round($stats_enseignants['anciennete_moyenne'] ?? 0, 1)
            ],
            'classes' => [
                'total' => count($repartition_classes),
                'details' => $repartition_classes
            ],
            'performances' => [
                'periode_active' => $periode_active['nom'] ?? 'Aucune',
                'taux_reussite_global' => $taux_reussite_global,
                'moyennes_classes' => $moyennes_classes
            ],
            'activite' => [
                'absences_aujourdhui' => (int) $absences_aujourdhui,
                'devoirs_semaine' => (int) $devoirs_semaine,
                'evaluations_semaine' => (int) $evaluations_semaine
            ],
            'financier' => [
                'total_factures' => (int) $stats_financieres['total_factures'],
                'montant_total' => (float) $stats_financieres['montant_total_factures'],
                'montant_paye' => (float) $stats_financieres['montant_paye'],
                'montant_impaye' => (float) $stats_financieres['montant_impaye'],
                'taux_paiement' => $taux_paiement
            ],
            'communication' => [
                'messages_total' => (int) $stats_messages['total_messages'],
                'messages_non_lus' => (int) $stats_messages['messages_non_lus'],
                'messages_cette_semaine' => (int) $stats_messages['messages_cette_semaine'],
                'newsletter_abonnes' => (int) $stats_newsletter['abonnes_actifs'],
                'nouveaux_abonnes_mois' => (int) $stats_newsletter['nouveaux_abonnes_mois']
            ]
        ],
        'timestamp' => date('Y-m-d H:i:s'),
        'source' => 'database'
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Erreur statistiques : " . $e->getMessage());
    
    // Retourner des données par défaut en cas d'erreur
    $stats = getDefaultStats();
    echo json_encode([
        'success' => false,
        'error' => 'Erreur lors de la récupération des statistiques',
        'data' => $stats,
        'source' => 'default'
    ]);
}

/**
 * Données par défaut en cas d'erreur
 */
function getDefaultStats() {
    return [
        'annee_scolaire' => '2024-2025',
        'eleves' => [
            'total' => 450,
            'garcons' => 230,
            'filles' => 220,
            'age_moyen' => 14.5,
            'repartition_classes' => [
                ['classe' => '6ème', 'niveau' => 1, 'effectif' => 120, 'effectif_max' => 140, 'taux_remplissage' => 85.7],
                ['classe' => '5ème', 'niveau' => 2, 'effectif' => 115, 'effectif_max' => 140, 'taux_remplissage' => 82.1],
                ['classe' => '4ème', 'niveau' => 3, 'effectif' => 110, 'effectif_max' => 140, 'taux_remplissage' => 78.6],
                ['classe' => '3ème', 'niveau' => 4, 'effectif' => 105, 'effectif_max' => 140, 'taux_remplissage' => 75.0]
            ]
        ],
        'enseignants' => [
            'total' => 28,
            'professeurs_principaux' => 12,
            'anciennete_moyenne' => 8.5
        ],
        'classes' => [
            'total' => 12,
            'details' => []
        ],
        'performances' => [
            'periode_active' => '1er Trimestre',
            'taux_reussite_global' => 95.2,
            'moyennes_classes' => []
        ],
        'activite' => [
            'absences_aujourdhui' => 8,
            'devoirs_semaine' => 15,
            'evaluations_semaine' => 6
        ],
        'financier' => [
            'total_factures' => 450,
            'montant_total' => 405000000,
            'montant_paye' => 380000000,
            'montant_impaye' => 25000000,
            'taux_paiement' => 93.8
        ],
        'communication' => [
            'messages_total' => 125,
            'messages_non_lus' => 8,
            'messages_cette_semaine' => 12,
            'newsletter_abonnes' => 340,
            'nouveaux_abonnes_mois' => 25
        ]
    ];
}
?>