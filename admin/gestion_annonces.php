   <?php
// =====================================
// gestion_annonces.php - Gestion des Annonces - Version Corrigée
// =====================================

// Démarrage de la session
session_start();

// Inclusions avec chemins corrigés
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';

// Vérifier si l'utilisateur est connecté et est admin
if (!estConnecte() || getTypeUtilisateur() !== 'admin') {
    header('Location: ../login.php?error=access_denied');
    exit;
}

// Configuration de la page
$page = 'gestion-annonces';
$pageTitle = 'Gestion des Annonces - Administration CSED';

// Générer un token CSRF si nécessaire
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Vérifier le token CSRF
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            throw new Exception("Requête invalide - Token de sécurité manquant.");
        }

        $pdo = getDatabase();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'ajouter':
                    $titre = securiser($_POST['titre'] ?? '');
                    $contenu = $_POST['contenu'] ?? ''; // Pas de sanitisation pour HTML riche
                    $type = securiser($_POST['type'] ?? 'information');
                    $priorite = securiser($_POST['priorite'] ?? 'normale');
                    $statut = securiser($_POST['statut'] ?? 'brouillon');
                    $date_debut = securiser($_POST['date_debut'] ?? '');
                    $date_fin = securiser($_POST['date_fin'] ?? '');
                    $cible = securiser($_POST['cible'] ?? 'tous');
                    
                    if (empty($titre) || empty($contenu)) {
                        throw new Exception("Le titre et le contenu sont obligatoires");
                    }
                    
                    // Validation des dates
                    if ($date_debut && $date_fin && strtotime($date_debut) > strtotime($date_fin)) {
                        throw new Exception("La date de début ne peut pas être postérieure à la date de fin");
                    }

                    // Créer le slug
                    
                    // Vérifier l'unicité du slug
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM annonces WHERE slug = ?");
                    $stmt->execute([$slug]);
                    if ($stmt->fetchColumn() > 0) {
                        $slug .= '-' . time();
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO annonces (titre, contenu, slug, type, priorite, statut, date_debut, date_fin, cible, auteur_id, date_creation, date_modification) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                    ");
                    $stmt->execute([
                        $titre, $contenu, $slug, $type, $priorite, $statut, 
                        $date_debut ?: null, $date_fin ?: null, $cible, $_SESSION['user_id']
                    ]);
                    
                    $annonce_id = $pdo->lastInsertId();
                    
                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'annonce_create', "Création de l'annonce: $titre", [
                        'annonce_id' => $annonce_id,
                        'type' => $type,
                        'priorite' => $priorite,
                        'statut' => $statut,
                        'cible' => $cible
                    ]);
                    
                    addMessage("Annonce créée avec succès", 'success');
                    break;
                    
                case 'modifier':
                    $annonce_id = intval($_POST['annonce_id'] ?? 0);
                    $titre = securiser($_POST['titre'] ?? '');
                    $contenu = $_POST['contenu'] ?? '';
                    $type = securiser($_POST['type'] ?? 'information');
                    $priorite = securiser($_POST['priorite'] ?? 'normale');
                    $statut = securiser($_POST['statut'] ?? 'brouillon');
                    $date_debut = securiser($_POST['date_debut'] ?? '');
                    $date_fin = securiser($_POST['date_fin'] ?? '');
                    $cible = securiser($_POST['cible'] ?? 'tous');
                    
                    if (empty($titre) || empty($contenu)) {
                        throw new Exception("Le titre et le contenu sont obligatoires");
                    }

                    if ($annonce_id <= 0) {
                        throw new Exception("ID annonce invalide");
                    }
                    
                    // Validation des dates
                    if ($date_debut && $date_fin && strtotime($date_debut) > strtotime($date_fin)) {
                        throw new Exception("La date de début ne peut pas être postérieure à la date de fin");
                    }

                    // Vérifier que l'annonce existe
                    $stmt = $pdo->prepare("SELECT titre FROM annonces WHERE id = ?");
                    $stmt->execute([$annonce_id]);
                    $old_annonce = $stmt->fetch();
                    
                    if (!$old_annonce) {
                        throw new Exception("Annonce non trouvée");
                    }

                    // Nouveau slug si le titre a changé
                    $slug = null;
                    if ($old_annonce['titre'] !== $titre) {
                
                        
                        // Vérifier l'unicité
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM annonces WHERE slug = ? AND id != ?");
                        $stmt->execute([$slug, $annonce_id]);
                        if ($stmt->fetchColumn() > 0) {
                            $slug .= '-' . time();
                        }
                    }
                    
                    if ($slug) {
                        $stmt = $pdo->prepare("
                            UPDATE annonces 
                            SET titre = ?, contenu = ?, slug = ?, type = ?, priorite = ?, statut = ?, date_debut = ?, date_fin = ?, cible = ?, date_modification = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $titre, $contenu, $slug, $type, $priorite, $statut, 
                            $date_debut ?: null, $date_fin ?: null, $cible, $annonce_id
                        ]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE annonces 
                            SET titre = ?, contenu = ?, type = ?, priorite = ?, statut = ?, date_debut = ?, date_fin = ?, cible = ?, date_modification = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $titre, $contenu, $type, $priorite, $statut, 
                            $date_debut ?: null, $date_fin ?: null, $cible, $annonce_id
                        ]);
                    }
                    
                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'annonce_update', "Modification de l'annonce: $titre", [
                        'annonce_id' => $annonce_id,
                        'old_title' => $old_annonce['titre'],
                        'new_title' => $titre
                    ]);
                    
                    addMessage("Annonce modifiée avec succès", 'success');
                    break;
                    
                case 'supprimer':
                    $annonce_id = intval($_POST['annonce_id'] ?? 0);

                    if ($annonce_id <= 0) {
                        throw new Exception("ID annonce invalide");
                    }
                    
                    // Vérifier l'existence de l'annonce
                    $stmt = $pdo->prepare("SELECT titre FROM annonces WHERE id = ?");
                    $stmt->execute([$annonce_id]);
                    $annonce = $stmt->fetch();
                    
                    if (!$annonce) {
                        throw new Exception("Annonce non trouvée");
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM annonces WHERE id = ?");
                    $stmt->execute([$annonce_id]);
                    
                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'annonce_delete', "Suppression de l'annonce: {$annonce['titre']}", [
                        'annonce_id' => $annonce_id
                    ]);
                    
                    addMessage("Annonce supprimée avec succès", 'success');
                    break;
                    
                case 'changer_statut':
                    $annonce_id = intval($_POST['annonce_id'] ?? 0);
                    $nouveau_statut = securiser($_POST['nouveau_statut'] ?? '');

                    if ($annonce_id <= 0) {
                        throw new Exception("ID annonce invalide");
                    }

                    if (!in_array($nouveau_statut, ['brouillon', 'publiee', 'archivee'])) {
                        throw new Exception("Statut invalide");
                    }
                    
                    // Récupérer l'annonce
                    $stmt = $pdo->prepare("SELECT titre, statut FROM annonces WHERE id = ?");
                    $stmt->execute([$annonce_id]);
                    $annonce = $stmt->fetch();
                    
                    if (!$annonce) {
                        throw new Exception("Annonce non trouvée");
                    }
                    
                    $stmt = $pdo->prepare("UPDATE annonces SET statut = ?, date_modification = NOW() WHERE id = ?");
                    $stmt->execute([$nouveau_statut, $annonce_id]);
                    
                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'annonce_status_change', "Changement de statut de l'annonce: {$annonce['titre']}", [
                        'annonce_id' => $annonce_id,
                        'old_status' => $annonce['statut'],
                        'new_status' => $nouveau_statut
                    ]);
                    
                    addMessage("Statut modifié avec succès", 'success');
                    break;

                default:
                    throw new Exception("Action non reconnue");
            }
        }
    } catch (Exception $e) {
        error_log("Erreur gestion annonces: " . $e->getMessage());
        addMessage($e->getMessage(), 'error');
    }
    
    // Redirection pour éviter la resoumission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Récupération des annonces
try {
    $pdo = getDatabase();
    
    // Créer la table annonces si elle n'existe pas
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS annonces (
            id INT AUTO_INCREMENT PRIMARY KEY,
            titre VARCHAR(255) NOT NULL,
            contenu LONGTEXT NOT NULL,
            slug VARCHAR(255) UNIQUE,
            type ENUM('information', 'urgent', 'evenement', 'rappel', 'maintenance') DEFAULT 'information',
            priorite ENUM('normale', 'moyenne', 'haute', 'urgent') DEFAULT 'normale',
            statut ENUM('brouillon', 'publiee', 'archivee') DEFAULT 'brouillon',
            date_debut DATETIME NULL,
            date_fin DATETIME NULL,
            cible ENUM('tous', 'eleves', 'parents', 'enseignants', 'administration') DEFAULT 'tous',
            auteur_id INT,
            vues INT DEFAULT 0,
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_statut (statut),
            INDEX idx_type (type),
            INDEX idx_priorite (priorite),
            INDEX idx_cible (cible),
            INDEX idx_auteur (auteur_id),
            INDEX idx_slug (slug),
            INDEX idx_dates (date_debut, date_fin)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Requête pour récupérer les annonces avec informations de l'auteur
    $stmt = $pdo->query("
        SELECT 
            a.*,
            CONCAT(u.prenoms, ' ', u.nom) as auteur_nom,
            DATE_FORMAT(a.date_creation, '%d/%m/%Y à %H:%i') as date_formatee,
            DATE_FORMAT(a.date_debut, '%d/%m/%Y %H:%i') as date_debut_formatee,
            DATE_FORMAT(a.date_fin, '%d/%m/%Y %H:%i') as date_fin_formatee,
            DATE_FORMAT(a.date_modification, '%d/%m/%Y à %H:%i') as date_modification_formatee,
            CASE 
                WHEN a.date_debut IS NOT NULL AND a.date_debut > NOW() THEN 'programmee'
                WHEN a.date_fin IS NOT NULL AND a.date_fin < NOW() THEN 'expiree'
                WHEN a.statut = 'publiee' THEN 'active'
                ELSE a.statut
            END as statut_temporel
        FROM annonces a
        LEFT JOIN utilisateurs u ON a.auteur_id = u.id
        ORDER BY 
            CASE a.priorite 
                WHEN 'urgent' THEN 4
                WHEN 'haute' THEN 3  
                WHEN 'moyenne' THEN 2
                ELSE 1
            END DESC,
            a.date_modification DESC,
            a.date_creation DESC
    ");
    $annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques
    $stats = [
        'total' => count($annonces),
        'publiees' => count(array_filter($annonces, fn($a) => $a['statut'] === 'publiee')),
        'brouillons' => count(array_filter($annonces, fn($a) => $a['statut'] === 'brouillon')),
        'archivees' => count(array_filter($annonces, fn($a) => $a['statut'] === 'archivee')),
        'urgentes' => count(array_filter($annonces, fn($a) => $a['priorite'] === 'urgent')),
        'actives' => count(array_filter($annonces, fn($a) => $a['statut_temporel'] === 'active')),
        'programmees' => count(array_filter($annonces, fn($a) => $a['statut_temporel'] === 'programmee')),
        'expirees' => count(array_filter($annonces, fn($a) => $a['statut_temporel'] === 'expiree')),
        'par_type' => [],
        'par_cible' => []
    ];

    // Statistiques par type et cible
    foreach ($annonces as $annonce) {
        $type = $annonce['type'];
        $cible = $annonce['cible'];
        
        if (!isset($stats['par_type'][$type])) {
            $stats['par_type'][$type] = 0;
        }
        $stats['par_type'][$type]++;
        
        if (!isset($stats['par_cible'][$cible])) {
            $stats['par_cible'][$cible] = 0;
        }
        $stats['par_cible'][$cible]++;
    }
    
} catch (Exception $e) {
    error_log("Erreur récupération annonces : " . $e->getMessage());
    addMessage("Erreur lors du chargement des annonces", 'error');
    $annonces = [];
    $stats = [
        'total' => 0, 'publiees' => 0, 'brouillons' => 0, 'archivees' => 0,
        'urgentes' => 0, 'actives' => 0, 'programmees' => 0, 'expirees' => 0,
        'par_type' => [], 'par_cible' => []
    ];
}

// Configuration des types et priorités
$types_config = [
    'information' => ['label' => 'Information', 'icon' => 'fa-info-circle', 'color' => 'blue'],
    'urgent' => ['label' => 'Urgent', 'icon' => 'fa-exclamation-triangle', 'color' => 'red'],
    'evenement' => ['label' => 'Événement', 'icon' => 'fa-calendar-alt', 'color' => 'green'],
    'rappel' => ['label' => 'Rappel', 'icon' => 'fa-bell', 'color' => 'yellow'],
    'maintenance' => ['label' => 'Maintenance', 'icon' => 'fa-tools', 'color' => 'gray']
];

$priorites_config = [
    'normale' => ['label' => 'Normale', 'color' => 'gray'],
    'moyenne' => ['label' => 'Moyenne', 'color' => 'yellow'],
    'haute' => ['label' => 'Haute', 'color' => 'orange'],
    'urgent' => ['label' => 'Urgent', 'color' => 'red']
];

// Récupération des messages flash
$messages = getMessages();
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
    
    <!-- TinyMCE -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.7.0/tinymce.min.js"></script>
    
    <style>
        body { 
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .modal { 
            display: none; 
            backdrop-filter: blur(5px);
        }
        .modal.active { 
            display: flex; 
        }
        
        .annonce-card {
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        
        .annonce-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);
        }
        
        .animate-fade-in {
            animation: fadeIn 0.6s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .filter-btn.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .priority-urgent {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        .modal { 
    display: none; 
    position: fixed;
    inset: 0; /* prend tout l’écran */
    background: rgba(0,0,0,0.5); /* fond semi-transparent */
    backdrop-filter: blur(5px);
    z-index: 1000;

    /* centrage */
    justify-content: center; 
    align-items: center;
}

.modal.active { 
    display: flex; 
}

.modal .glass-effect {
    width: 100%;
    max-width: 700px;   /* élargie (au lieu de 480px) */
    max-height: 80vh;   /* toujours limitée en hauteur */
    overflow-y: auto;
    padding: 2rem;      /* un peu plus d’air */
    border-radius: 1rem;
    animation: scaleIn 0.4s ease-out;
}

/* Animation d’apparition fluide */
@keyframes scaleIn {
    from { opacity: 0; transform: scale(0.9); }
    to { opacity: 1; transform: scale(1); }
}

/* Responsive mobile */
@media (max-width: 640px) {
    .modal .glass-effect {
        max-width: 90%; /* occupe presque toute la largeur */
        max-height: 85vh;
        padding: 1rem;
    }
}

    </style>
</head>

<body>
    <!-- Navigation -->
    <?php include '../includes/header.php'; ?>

    <!-- Contenu principal -->
    <div class="container mx-auto px-4 py-8">
        <!-- Messages flash -->
        <?php foreach ($messages as $message): ?>
            <div class="mb-6 p-4 rounded-lg glass-effect border-l-4 border-<?= $message['type'] === 'success' ? 'green' : 'red' ?>-500 animate-fade-in">
                <div class="flex items-center">
                    <i class="fas fa-<?= $message['type'] === 'success' ? 'check-circle text-green-600' : 'exclamation-triangle text-red-600' ?> mr-3"></i>
                    <span class="text-gray-800"><?= securiser($message['message']) ?></span>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- En-tête -->
        <div class="glass-effect rounded-2xl shadow-2xl p-8 mb-8 animate-fade-in">
            <div class="flex flex-col md:flex-row md:justify-between md:items-center">
                <div class="mb-4 md:mb-0">
                    <h1 class="text-4xl font-bold text-gray-900 mb-2">Gestion des Annonces</h1>
                    <p class="text-gray-600">Créez, modifiez et gérez vos annonces importantes pour la communauté scolaire</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="../annonces.php" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition-colors inline-flex items-center justify-center">
                        <i class="fas fa-eye mr-2"></i>Voir annonces publiques
                    </a>
                    <button onclick="openModal('modalAjouter')" class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg">
                        <i class="fas fa-plus mr-2"></i>Nouvelle Annonce
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistiques détaillées -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-6 mb-8">
            <div class="glass-effect rounded-2xl shadow-xl p-6 annonce-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-bullhorn text-white text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $stats['total'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 annonce-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-green-500 to-green-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-eye text-white text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Publiées</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $stats['publiees'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 annonce-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-edit text-white text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Brouillons</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $stats['brouillons'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 annonce-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-red-500 to-red-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-exclamation-triangle text-white text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Urgentes</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $stats['urgentes'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 annonce-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-clock text-white text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Programmées</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $stats['programmees'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 annonce-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-gray-500 to-gray-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-archive text-white text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Expirées</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $stats['expirees'] ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="glass-effect rounded-2xl shadow-xl p-6 mb-8">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Filtrer les annonces</h3>
            <div class="flex flex-wrap gap-3">
                <button onclick="filterAnnonces('all')" class="filter-btn active px-4 py-2 rounded-lg text-sm font-medium transition-all">
                    <i class="fas fa-list mr-2"></i>Toutes (<?= $stats['total'] ?>)
                </button>
                <button onclick="filterAnnonces('active')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 transition-all">
                    <i class="fas fa-check-circle mr-2"></i>Actives (<?= $stats['actives'] ?>)
                </button>
                <button onclick="filterAnnonces('programmee')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 transition-all">
                    <i class="fas fa-clock mr-2"></i>Programmées (<?= $stats['programmees'] ?>)
                </button>
                <button onclick="filterAnnonces('expiree')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 transition-all">
                    <i class="fas fa-times-circle mr-2"></i>Expirées (<?= $stats['expirees'] ?>)
                </button>
                <button onclick="filterAnnonces('urgent')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 transition-all">
                    <i class="fas fa-exclamation-triangle mr-2"></i>Urgentes (<?= $stats['urgentes'] ?>)
                </button>
                <button onclick="filterAnnonces('publiee')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 transition-all">
                    <i class="fas fa-eye mr-2"></i>Publiées (<?= $stats['publiees'] ?>)
                </button>
                <button onclick="filterAnnonces('brouillon')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 transition-all">
                    <i class="fas fa-edit mr-2"></i>Brouillons (<?= $stats['brouillons'] ?>)
                </button>
            </div>
        </div>

               <!-- Liste des annonces -->
        <div class="space-y-6">
            <?php if (!empty($annonces)): ?>
                <?php foreach ($annonces as $annonce): ?>
                    <div class="annonce-item glass-effect rounded-2xl shadow-xl border-l-4 annonce-card
                        <?php 
                        switch($annonce['priorite']) {
                            case 'urgent': echo 'border-red-500'; break;
                            case 'haute': echo 'border-orange-500'; break;
                            case 'moyenne': echo 'border-yellow-500'; break;
                            default: echo 'border-blue-500';
                        }
                        ?> <?= $annonce['priorite'] === 'urgent' ? 'priority-urgent' : '' ?>" 
                        data-status="<?= $annonce['statut_temporel'] ?>" 
                        data-priority="<?= $annonce['priorite'] ?>"
                        data-type="<?= $annonce['type'] ?>"
                        data-statut="<?= $annonce['statut'] ?>">
                        
                        <div class="p-6">
                            <!-- En-tête de l'annonce -->
                            <div class="flex items-start justify-between mb-4">
                                <div class="flex-1">
                                    <div class="flex items-center flex-wrap gap-2 mb-3">
                                        <h3 class="text-xl font-bold text-gray-900">
                                            <?= securiser($annonce['titre']) ?>
                                        </h3>
                                        
                                        <!-- Badge statut -->
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium 
                                            <?php 
                                            switch($annonce['statut']) {
                                                case 'publiee': echo 'bg-green-100 text-green-800'; break;
                                                case 'brouillon': echo 'bg-yellow-100 text-yellow-800'; break;
                                                case 'archivee': echo 'bg-gray-100 text-gray-800'; break;
                                            }
                                            ?>">
                                            <i class="fas fa-<?= $annonce['statut'] === 'publiee' ? 'eye' : ($annonce['statut'] === 'brouillon' ? 'edit' : 'archive') ?> mr-1"></i>
                                            <?= ucfirst($annonce['statut']) ?>
                                        </span>
                                        
                                        <!-- Badge statut temporel -->
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium 
                                            <?php 
                                            switch($annonce['statut_temporel']) {
                                                case 'active': echo 'bg-green-100 text-green-800'; break;
                                                case 'programmee': echo 'bg-blue-100 text-blue-800'; break;
                                                case 'expiree': echo 'bg-red-100 text-red-800'; break;
                                                default: echo 'bg-gray-100 text-gray-800';
                                            }
                                            ?>">
                                            <i class="fas fa-<?= $annonce['statut_temporel'] === 'active' ? 'check-circle' : ($annonce['statut_temporel'] === 'programmee' ? 'clock' : 'times-circle') ?> mr-1"></i>
                                            <?php 
                                            switch($annonce['statut_temporel']) {
                                                case 'active': echo 'Active'; break;
                                                case 'programmee': echo 'Programmée'; break;
                                                case 'expiree': echo 'Expirée'; break;
                                                default: echo ucfirst($annonce['statut_temporel']);
                                            }
                                            ?>
                                        </span>
                                        
                                        <!-- Badge type -->
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-<?= $types_config[$annonce['type']]['color'] ?>-100 text-<?= $types_config[$annonce['type']]['color'] ?>-800">
                                            <i class="fas <?= $types_config[$annonce['type']]['icon'] ?> mr-1"></i>
                                            <?= $types_config[$annonce['type']]['label'] ?>
                                        </span>
                                        
                                        <!-- Badge priorité -->
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-<?= $priorites_config[$annonce['priorite']]['color'] ?>-100 text-<?= $priorites_config[$annonce['priorite']]['color'] ?>-800">
                                            <i class="fas fa-<?= $annonce['priorite'] === 'urgent' ? 'exclamation-triangle' : ($annonce['priorite'] === 'haute' ? 'exclamation-circle' : ($annonce['priorite'] === 'moyenne' ? 'exclamation' : 'circle')) ?> mr-1"></i>
                                            <?= $priorites_config[$annonce['priorite']]['label'] ?>
                                        </span>
                                        
                                        <!-- Badge cible -->
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                                            <i class="fas fa-users mr-1"></i>
                                            <?= ucfirst($annonce['cible']) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <!-- Actions -->
                                <div class="flex items-center space-x-2 ml-6">
                                    <!-- Toggle statut publication -->
                                    <?php if ($annonce['statut'] === 'publiee'): ?>
                                        <button onclick="changerStatut(<?= $annonce['id'] ?>, 'brouillon')" 
                                                class="text-yellow-600 hover:text-yellow-800 p-2 rounded-full hover:bg-yellow-100 transition-all" 
                                                title="Mettre en brouillon">
                                            <i class="fas fa-pause"></i>
                                        </button>
                                    <?php else: ?>
                                        <button onclick="changerStatut(<?= $annonce['id'] ?>, 'publiee')" 
                                                class="text-green-600 hover:text-green-800 p-2 rounded-full hover:bg-green-100 transition-all" 
                                                title="Publier">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <!-- Archiver -->
                                    <?php if ($annonce['statut'] !== 'archivee'): ?>
                                        <button onclick="changerStatut(<?= $annonce['id'] ?>, 'archivee')" 
                                                class="text-gray-600 hover:text-gray-800 p-2 rounded-full hover:bg-gray-100 transition-all" 
                                                title="Archiver">
                                            <i class="fas fa-archive"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <!-- Voir -->
                                    <a href="../annonces.php?id=<?= $annonce['slug'] ?: $annonce['id'] ?>" 
                                       class="text-blue-600 hover:text-blue-800 p-2 rounded-full hover:bg-blue-100 transition-all" 
                                       title="Voir l'annonce">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    <!-- Modifier -->
                                    <button onclick="openEditModal(<?= htmlspecialchars(json_encode($annonce), ENT_QUOTES) ?>)" 
                                            class="text-purple-600 hover:text-purple-900 p-2 rounded-full hover:bg-purple-100 transition-all" 
                                            title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    
                                    <!-- Dupliquer -->
                                    <button onclick="duplicateAnnonce(<?= $annonce['id'] ?>, '<?= addslashes($annonce['titre']) ?>')" 
                                            class="text-indigo-600 hover:text-indigo-900 p-2 rounded-full hover:bg-indigo-100 transition-all" 
                                            title="Dupliquer">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                    
                                    <!-- Supprimer -->
                                    <button onclick="confirmDelete(<?= $annonce['id'] ?>, '<?= addslashes($annonce['titre']) ?>')" 
                                            class="text-red-600 hover:text-red-900 p-2 rounded-full hover:bg-red-100 transition-all" 
                                            title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Contenu de l'annonce -->
                            <div class="prose prose-sm max-w-none text-gray-700 mb-4">
                                <div class="line-clamp-3">
                                    <?= strip_tags(substr($annonce['contenu'], 0, 300)) ?><?= strlen($annonce['contenu']) > 300 ? '...' : '' ?>
                                </div>
                            </div>
                            
                            <!-- Métadonnées -->
                            <div class="flex items-center justify-between text-sm text-gray-500 pt-4 border-t border-gray-100">
                                <div class="flex items-center space-x-6">
                                    <div class="flex items-center">
                                        <i class="fas fa-user mr-1"></i>
                                        <?= securiser($annonce['auteur_nom'] ?: 'Administrateur') ?>
                                    </div>
                                    
                                    <div class="flex items-center">
                                        <i class="fas fa-calendar mr-1"></i>
                                        Créé le <?= $annonce['date_formatee'] ?>
                                    </div>
                                    
                                    <div class="flex items-center">
                                        <i class="fas fa-edit mr-1"></i>
                                        Modifié le <?= $annonce['date_modification_formatee'] ?>
                                    </div>
                                    
                                    <?php if ($annonce['date_debut_formatee']): ?>
                                    <div class="flex items-center text-blue-600">
                                        <i class="fas fa-play mr-1"></i>
                                        Début: <?= $annonce['date_debut_formatee'] ?>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($annonce['date_fin_formatee']): ?>
                                    <div class="flex items-center text-red-600">
                                        <i class="fas fa-stop mr-1"></i>
                                        Fin: <?= $annonce['date_fin_formatee'] ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="flex items-center space-x-2">
                                    <div class="flex items-center">
                                        <i class="fas fa-eye mr-1"></i>
                                        <?= number_format($annonce['vues']) ?> vue<?= $annonce['vues'] > 1 ? 's' : '' ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="glass-effect rounded-2xl shadow-xl p-12 text-center">
                    <div class="w-24 h-24 mx-auto mb-4 bg-gradient-to-r from-purple-100 to-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-bullhorn text-4xl text-purple-600"></i>
                    </div>
                    <h3 class="text-xl font-medium text-gray-600 mb-2">Aucune annonce créée</h3>
                    <p class="text-gray-500 mb-6">Commencez par créer votre première annonce pour informer la communauté scolaire</p>
                    <button onclick="openModal('modalAjouter')" class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg">
                        <i class="fas fa-plus mr-2"></i>Créer votre première annonce
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Ajouter Annonce -->
    <div id="modalAjouter" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="glass-effect rounded-2xl p-8 w-full max-w-4xl mx-4 max-h-[95vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-900">Créer une nouvelle annonce</h3>
                <button onclick="closeModal('modalAjouter')" class="text-gray-500 hover:text-gray-700 p-2 hover:bg-gray-100 rounded-full transition-colors">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="ajouter">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Contenu principal -->
                    <div class="lg:col-span-2 space-y-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-heading mr-2 text-purple-600"></i>Titre de l'annonce *
                            </label>
                            <input type="text" name="titre" required 
                                   placeholder="Ex: Réunion parents d'élèves - Classe de 3ème"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-align-left mr-2 text-purple-600"></i>Contenu de l'annonce *
                            </label>
                            <textarea name="contenu" id="contenu_ajouter" required 
                                      placeholder="Rédigez le contenu détaillé de votre annonce..."
                                      class="w-full h-64 px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all"></textarea>
                        </div>
                    </div>
                    
                    <!-- Paramètres -->
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-tag mr-2 text-purple-600"></i>Type d'annonce
                            </label>
                            <select name="type" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                                <?php foreach ($types_config as $type_key => $type_info): ?>
                                    <option value="<?= $type_key ?>">
                                        <?= $type_info['label'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-exclamation-circle mr-2 text-purple-600"></i>Niveau de priorité
                            </label>
                            <select name="priorite" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                                <?php foreach ($priorites_config as $priorite_key => $priorite_info): ?>
                                    <option value="<?= $priorite_key ?>">
                                        <?= $priorite_info['label'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-users mr-2 text-purple-600"></i>Public cible
                            </label>
                            <select name="cible" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                                <option value="tous">Tous</option>
                                <option value="eleves">Élèves uniquement</option>
                                <option value="parents">Parents uniquement</option>
                                <option value="enseignants">Enseignants uniquement</option>
                                <option value="administration">Administration</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-eye mr-2 text-purple-600"></i>Statut de publication
                            </label>
                            <div class="space-y-3">
                                <label class="flex items-center p-3 border-2 border-gray-200 rounded-lg cursor-pointer hover:border-purple-300 transition-colors">
                                    <input type="radio" name="statut" value="brouillon" checked class="text-purple-600 focus:ring-purple-500">
                                    <div class="ml-3">
                                        <div class="text-sm font-medium text-gray-900">Brouillon</div>
                                        <div class="text-xs text-gray-500">Sauvegardé mais non publié</div>
                                    </div>
                                </label>
                                <label class="flex items-center p-3 border-2 border-gray-200 rounded-lg cursor-pointer hover:border-purple-300 transition-colors">
                                    <input type="radio" name="statut" value="publiee" class="text-purple-600 focus:ring-purple-500">
                                    <div class="ml-3">
                                        <div class="text-sm font-medium text-gray-900">Publier immédiatement</div>
                                        <div class="text-xs text-gray-500">Visible par le public cible</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    <i class="fas fa-play mr-2 text-green-600"></i>Date de début (optionnel)
                                </label>
                                <input type="datetime-local" name="date_debut" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                                <p class="text-xs text-gray-500 mt-1">L'annonce sera visible à partir de cette date</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    <i class="fas fa-stop mr-2 text-red-600"></i>Date de fin (optionnel)
                                </label>
                                <input type="datetime-local" name="date_fin" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                                <p class="text-xs text-gray-500 mt-1">L'annonce sera masquée après cette date</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                    <button type="button" onclick="closeModal('modalAjouter')" 
                            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                        <i class="fas fa-times mr-2"></i>Annuler
                    </button>
                    <button type="submit" 
                            class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg font-medium">
                        <i class="fas fa-save mr-2"></i>Créer l'annonce
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Modifier Annonce -->
    <div id="modalModifier" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="glass-effect rounded-2xl p-8 w-full max-w-4xl mx-4 max-h-[95vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-900">Modifier l'annonce</h3>
                <button onclick="closeModal('modalModifier')" class="text-gray-500 hover:text-gray-700 p-2 hover:bg-gray-100 rounded-full transition-colors">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            
            <form method="POST" id="formModifier" class="space-y-6">
                <input type="hidden" name="action" value="modifier">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="annonce_id" id="edit_annonce_id">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Contenu principal -->
                    <div class="lg:col-span-2 space-y-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-heading mr-2 text-purple-600"></i>Titre de l'annonce *
                            </label>
                            <input type="text" name="titre" id="edit_titre" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-align-left mr-2 text-purple-600"></i>Contenu de l'annonce *
                            </label>
                            <textarea name="contenu" id="contenu_modifier" required 
                                      class="w-full h-64 px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all"></textarea>
                        </div>
                    </div>
                    
                    <!-- Paramètres -->
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-tag mr-2 text-purple-600"></i>Type d'annonce
                            </label>
                            <select name="type" id="edit_type" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                                <?php foreach ($types_config as $type_key => $type_info): ?>
                                    <option value="<?= $type_key ?>">
                                        <?= $type_info['label'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-exclamation-circle mr-2 text-purple-600"></i>Niveau de priorité
                            </label>
                            <select name="priorite" id="edit_priorite" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                                <?php foreach ($priorites_config as $priorite_key => $priorite_info): ?>
                                    <option value="<?= $priorite_key ?>">
                                        <?= $priorite_info['label'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-users mr-2 text-purple-600"></i>Public cible
                            </label>
                            <select name="cible" id="edit_cible" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                                <option value="tous">Tous</option>
                                <option value="eleves">Élèves uniquement</option>
                                <option value="parents">Parents uniquement</option>
                                <option value="enseignants">Enseignants uniquement</option>
                                <option value="administration">Administration</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-eye mr-2 text-purple-600"></i>Statut de publication
                            </label>
                            <select name="statut" id="edit_statut" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                                <option value="brouillon">Brouillon</option>
                                <option value="publiee">Publiée</option>
                                <option value="archivee">Archivée</option>
                            </select>
                        </div>
                        
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    <i class="fas fa-play mr-2 text-green-600"></i>Date de début
                                </label>
                                <input type="datetime-local" name="date_debut" id="edit_date_debut" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    <i class="fas fa-stop mr-2 text-red-600"></i>Date de fin
                                </label>
                                <input type="datetime-local" name="date_fin" id="edit_date_fin" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                    <button type="button" onclick="closeModal('modalModifier')" 
                            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                        <i class="fas fa-times mr-2"></i>Annuler
                    </button>
                    <button type="submit" 
                            class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg font-medium">
                        <i class="fas fa-save mr-2"></i>Sauvegarder les modifications
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Formulaires cachés pour les actions -->
    <form id="formSupprimer" method="POST" style="display: none;">
        <input type="hidden" name="action" value="supprimer">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="annonce_id" id="delete_annonce_id">
    </form>

    <form id="formChangerStatut" method="POST" style="display: none;">
        <input type="hidden" name="action" value="changer_statut">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="annonce_id" id="statut_annonce_id">
        <input type="hidden" name="nouveau_statut" id="nouveau_statut">
    </form>

    <!-- Scripts JavaScript -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        console.log('📢 Gestion Annonces: Initialisation...');
        
        // ===== INITIALISATION DE TINYMCE =====
        tinymce.init({
            selector: '#contenu_ajouter, #contenu_modifier',
            height: 300,
            language: 'fr_FR',
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | link image | code fullscreen preview',
            content_style: 'body { font-family: Inter, sans-serif; font-size: 14px; }',
            branding: false,
            promotion: false,
            menubar: false,
            statusbar: false,
            setup: function(editor) {
                editor.on('change', function() {
                    editor.save();
                });
            }
        });

        // ===== GESTION DES MODALS =====
        window.openModal = function(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
                
                // Focus sur le premier champ
                const firstInput = modal.querySelector('input[type="text"], textarea, select');
                if (firstInput && !firstInput.id.includes('contenu')) {
                    setTimeout(() => firstInput.focus(), 300);
                }
            }
        };

        window.closeModal = function(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
                
                // Reset du formulaire si ce n'est pas le modal de modification
                const form = modal.querySelector('form');
                if (form && !form.id.includes('Modifier')) {
                    form.reset();
                    
                    // Reset TinyMCE
                    const editorId = modal.querySelector('textarea').id;
                    if (tinymce.get(editorId)) {
                        tinymce.get(editorId).setContent('');
                    }
                }
            }
        };

        // ===== MODAL DE MODIFICATION =====
        window.openEditModal = function(annonce) {
            document.getElementById('edit_annonce_id').value = annonce.id;
            document.getElementById('edit_titre').value = annonce.titre;
            document.getElementById('edit_type').value = annonce.type;
            document.getElementById('edit_priorite').value = annonce.priorite;
            document.getElementById('edit_cible').value = annonce.cible;
            document.getElementById('edit_statut').value = annonce.statut;
            
            // Formatage des dates pour datetime-local
            const formatDateForInput = (dateStr) => {
                if (!dateStr || dateStr === '0000-00-00 00:00:00') return '';
                const date = new Date(dateStr);
                return date.toISOString().slice(0, 16);
            };
            
            document.getElementById('edit_date_debut').value = formatDateForInput(annonce.date_debut);
            document.getElementById('edit_date_fin').value = formatDateForInput(annonce.date_fin);
            
            // Attendre que TinyMCE soit prêt
            setTimeout(() => {
                const editor = tinymce.get('contenu_modifier');
                if (editor) {
                    editor.setContent(annonce.contenu || '');
                }
                openModal('modalModifier');
            }, 100);
        };

        // ===== CONFIRMATION DE SUPPRESSION =====
        window.confirmDelete = function(annonceId, titre) {
            const message = `Êtes-vous absolument sûr de vouloir supprimer définitivement l'annonce :\\n\\n"${titre}"\\n\\nCette action est irréversible et l'annonce sera définitivement perdue.`;
            
            if (confirm(message)) {
                document.getElementById('delete_annonce_id').value = annonceId;
                document.getElementById('formSupprimer').submit();
            }
        };

        // ===== CHANGEMENT DE STATUT =====
        window.changerStatut = function(annonceId, nouveauStatut) {
            const actions = {
                'publiee': 'publier',
                'brouillon': 'mettre en brouillon', 
                'archivee': 'archiver'
            };
            
            const action = actions[nouveauStatut] || 'modifier';
            
            if (confirm(`Êtes-vous sûr de vouloir ${action} cette annonce ?`)) {
                document.getElementById('statut_annonce_id').value = annonceId;
                document.getElementById('nouveau_statut').value = nouveauStatut;
                document.getElementById('formChangerStatut').submit();
            }
        };

        // ===== DUPLICATION D'ANNONCE =====
        window.duplicateAnnonce = function(annonceId, titre) {
            const nouveauTitre = prompt(`Nouveau titre pour la copie de l'annonce :\\n\\n"${titre}"`, `Copie de ${titre}`);
            
            if (nouveauTitre && nouveauTitre.trim() !== '') {
                // Créer un formulaire dynamique
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="dupliquer">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="annonce_id" value="${annonceId}">
                    <input type="hidden" name="nouveau_titre" value="${nouveauTitre.trim()}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        };

        // ===== SYSTÈME DE FILTRAGE =====
        window.filterAnnonces = function(filter) {
            // Mise à jour des boutons de filtre
            const filterBtns = document.querySelectorAll('.filter-btn');
            filterBtns.forEach(btn => {
                btn.classList.remove('active');
                btn.style.background = '';
                btn.style.color = '';
                btn.classList.add('bg-gray-100', 'text-gray-700', 'hover:bg-gray-200');
            });
            
            event.target.classList.add('active');
            event.target.classList.remove('bg-gray-100', 'text-gray-700', 'hover:bg-gray-200');
            event.target.style.background = 'linear-gradient(135deg, #667eea, #764ba2)';
            event.target.style.color = 'white';

            // Filtrage des annonces
            const annonceItems = document.querySelectorAll('.annonce-item');
            let visibleCount = 0;
            
            annonceItems.forEach(annonce => {
                const status = annonce.dataset.status;
                const priority = annonce.dataset.priority;
                const type = annonce.dataset.type;
                const statut = annonce.dataset.statut;
                
                let shouldShow = false;
                
                switch(filter) {
                    case 'all':
                        shouldShow = true;
                        break;
                    case 'active':
                        shouldShow = status === 'active';
                        break;
                    case 'programmee':
                        shouldShow = status === 'programmee';
                        break;
                    case 'expiree':
                        shouldShow = status === 'expiree';
                        break;
                    case 'urgent':
                        shouldShow = priority === 'urgent';
                        break;
                    case 'publiee':
                        shouldShow = statut === 'publiee';
                        break;
                    case 'brouillon':
                        shouldShow = statut === 'brouillon';
                        break;
                    default:
                        shouldShow = status === filter || priority === filter || type === filter || statut === filter;
                }
                
                if (shouldShow) {
                    annonce.style.display = 'block';
                    annonce.style.opacity = '0';
                    setTimeout(() => {
                        annonce.style.transition = 'opacity 0.3s ease';
                        annonce.style.opacity = '1';
                    }, visibleCount * 50);
                    visibleCount++;
                } else {
                    annonce.style.opacity = '0';
                    setTimeout(() => {
                        annonce.style.display = 'none';
                    }, 300);
                }
            });

            // Message si aucun résultat
            setTimeout(() => {
                const container = document.querySelector('.space-y-6');
                let noResultsMsg = document.getElementById('no-results-message');
                
                if (visibleCount === 0) {
                    if (!noResultsMsg) {
                        noResultsMsg = document.createElement('div');
                        noResultsMsg.id = 'no-results-message';
                        noResultsMsg.className = 'glass-effect rounded-2xl shadow-xl p-12 text-center';
                        noResultsMsg.innerHTML = `
                            <div class="w-24 h-24 mx-auto mb-4 bg-gradient-to-r from-gray-100 to-gray-200 rounded-full flex items-center justify-center">
                                <i class="fas fa-search text-4xl text-gray-400"></i>
                            </div>
                            <h3 class="text-xl font-medium text-gray-600 mb-2">Aucune annonce trouvée</h3>
                            <p class="text-gray-500">Aucune annonce ne correspond au filtre sélectionné</p>
                        `;
                        container.appendChild(noResultsMsg);
                    }
                } else if (noResultsMsg) {
                    noResultsMsg.remove();
                }
            }, 400);
        };

        // ===== FERMETURE DES MODALS =====
        // Clic en dehors du modal
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                closeModal(e.target.id);
            }
        });

        // Touche Échap
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.active').forEach(modal => {
                    closeModal(modal.id);
                });
            }
        });

        // ===== VALIDATION DES FORMULAIRES =====
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const titre = form.querySelector('input[name="titre"]');
                if (titre && titre.value.trim() === '') {
                    e.preventDefault();
                    alert('Le titre de l\'annonce est obligatoire');
                    return false;
                }
                
                // Validation des dates
                const dateDebut = form.querySelector('input[name="date_debut"]');
                const dateFin = form.querySelector('input[name="date_fin"]');
                
                if (dateDebut && dateFin && dateDebut.value && dateFin.value) {
                    if (new Date(dateDebut.value) > new Date(dateFin.value)) {
                        e.preventDefault();
                        alert('La date de début ne peut pas être postérieure à la date de fin');
                        dateDebut.focus();
                        return false;
                    }
                }

                // Synchroniser TinyMCE avant soumission
                if (typeof tinymce !== 'undefined') {
                    tinymce.triggerSave();
                }
            });
        });

        // ===== ANIMATIONS AU CHARGEMENT =====
        const cards = document.querySelectorAll('.annonce-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            setTimeout(() => {
                card.style.transition = 'all 0.6s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });

        // ===== GESTION DES RADIOS DE STATUT =====
        document.querySelectorAll('input[type="radio"][name="statut"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // Mise à jour visuelle des options radio
                const container = this.closest('form');
                if (container) {
                    container.querySelectorAll('input[type="radio"][name="statut"]').forEach(r => {
                        const label = r.closest('label');
                        if (r.checked) {
                            label.classList.add('border-purple-500', 'bg-purple-50');
                            label.classList.remove('border-gray-200');
                        } else {
                            label.classList.remove('border-purple-500', 'bg-purple-50');
                            label.classList.add('border-gray-200');
                        }
                    });
                }
            });
        });

        // ===== AMÉLIORATION DU FOCUS =====
        document.querySelectorAll('input, select, textarea').forEach(field => {
            field.addEventListener('focus', function() {
                this.closest('.relative, div').classList.add('ring-2', 'ring-purple-500', 'ring-opacity-50');
            });
            
            field.addEventListener('blur', function() {
                this.closest('.relative, div').classList.remove('ring-2', 'ring-purple-500', 'ring-opacity-50');
            });
        });

        // ===== TOOLTIPS INFORMATIFS =====
        document.querySelectorAll('[title]').forEach(element => {
            element.addEventListener('mouseenter', function() {
                this.style.cursor = 'help';
            });
        });

        console.log('✅ Gestion Annonces: Toutes les fonctionnalités activées');
    });
    </script>
</body>
</html>

<?php
// ===== LOGGING DE L'ACCÈS À LA PAGE =====
logActivity($_SESSION['user_id'], 'annonces_manage_view', 'Consultation de la page de gestion des annonces', [
    'total_annonces' => count($annonces),
    'annonces_publiees' => $stats['publiees'],
    'annonces_urgentes' => $stats['urgentes']
]);
?>

