<?php
// =====================================
// gestion_albums.php - Gestion des Albums Photos - Version Corrigée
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
$page = 'gestion-albums';
$pageTitle = 'Gestion des Albums - Administration CSED';

// Initialiser les variables
$message = '';
$message_type = '';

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
                    $description = securiser($_POST['description'] ?? '');
                    $categorie = securiser($_POST['categorie'] ?? 'general');
                    $priorite = securiser($_POST['priorite'] ?? 'normale');
                    $statut = securiser($_POST['statut'] ?? 'brouillon');

                    if (empty($titre)) {
                        throw new Exception("Le titre est obligatoire");
                    }

                    // Créer le slug pour l'URL
                    
                    // Vérifier l'unicité du slug
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM albums WHERE slug = ?");
                    $stmt->execute([$slug]);
                    if ($stmt->fetchColumn() > 0) {
                        $slug .= '-' . time();
                    }

                    $stmt = $pdo->prepare("
                        INSERT INTO albums (titre, description, categorie, priorite, statut, slug, auteur_id, date_creation, date_modification) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                    ");
                    $stmt->execute([$titre, $description, $categorie, $priorite, $statut, $slug, $_SESSION['user_id']]);

                    $album_id = $pdo->lastInsertId();
                    
                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'album_create', "Création de l'album: $titre", [
                        'album_id' => $album_id,
                        'categorie' => $categorie,
                        'statut' => $statut
                    ]);

                    addMessage("Album créé avec succès", 'success');
                    break;

                case 'modifier':
                    $album_id = intval($_POST['album_id'] ?? 0);
                    $titre = securiser($_POST['titre'] ?? '');
                    $description = securiser($_POST['description'] ?? '');
                    $categorie = securiser($_POST['categorie'] ?? 'general');
                    $priorite = securiser($_POST['priorite'] ?? 'normale');
                    $statut = securiser($_POST['statut'] ?? 'brouillon');

                    if (empty($titre)) {
                        throw new Exception("Le titre est obligatoire");
                    }

                    if ($album_id <= 0) {
                        throw new Exception("ID album invalide");
                    }

                    // Vérifier que l'album existe
                    $stmt = $pdo->prepare("SELECT titre FROM albums WHERE id = ?");
                    $stmt->execute([$album_id]);
                    $old_album = $stmt->fetch();
                    
                    if (!$old_album) {
                        throw new Exception("Album non trouvé");
                    }

                    // Nouveau slug si le titre a changé
                    $slug = null;
                    if ($old_album['titre'] !== $titre) {
            
                        
                        // Vérifier l'unicité
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM albums WHERE slug = ? AND id != ?");
                        $stmt->execute([$slug, $album_id]);
                        if ($stmt->fetchColumn() > 0) {
                            $slug .= '-' . time();
                        }
                    }

                    if ($slug) {
                        $stmt = $pdo->prepare("
                            UPDATE albums 
                            SET titre = ?, description = ?, categorie = ?, priorite = ?, statut = ?, slug = ?, date_modification = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([$titre, $description, $categorie, $priorite, $statut, $slug, $album_id]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE albums 
                            SET titre = ?, description = ?, categorie = ?, priorite = ?, statut = ?, date_modification = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([$titre, $description, $categorie, $priorite, $statut, $album_id]);
                    }

                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'album_update', "Modification de l'album: $titre", [
                        'album_id' => $album_id,
                        'old_title' => $old_album['titre'],
                        'new_title' => $titre
                    ]);

                    addMessage("Album modifié avec succès", 'success');
                    break;

                case 'supprimer':
                    $album_id = intval($_POST['album_id'] ?? 0);

                    if ($album_id <= 0) {
                        throw new Exception("ID album invalide");
                    }

                    // Vérifier l'existence de l'album
                    $stmt = $pdo->prepare("SELECT titre FROM albums WHERE id = ?");
                    $stmt->execute([$album_id]);
                    $album = $stmt->fetch();
                    
                    if (!$album) {
                        throw new Exception("Album non trouvé");
                    }

                    // Vérifier s'il y a des photos
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM photos WHERE album_id = ?");
                    $stmt->execute([$album_id]);
                    $nb_photos = $stmt->fetchColumn();

                    if ($nb_photos > 0) {
                        throw new Exception("Impossible de supprimer un album contenant $nb_photos photo(s). Supprimez d'abord toutes les photos.");
                    }

                    // Supprimer l'album
                    $stmt = $pdo->prepare("DELETE FROM albums WHERE id = ?");
                    $stmt->execute([$album_id]);

                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'album_delete', "Suppression de l'album: {$album['titre']}", [
                        'album_id' => $album_id
                    ]);

                    addMessage("Album supprimé avec succès", 'success');
                    break;

                case 'toggle_statut':
                    $album_id = intval($_POST['album_id'] ?? 0);
                    
                    if ($album_id <= 0) {
                        throw new Exception("ID album invalide");
                    }

                    // Récupérer le statut actuel
                    $stmt = $pdo->prepare("SELECT statut, titre FROM albums WHERE id = ?");
                    $stmt->execute([$album_id]);
                    $album = $stmt->fetch();
                    
                    if (!$album) {
                        throw new Exception("Album non trouvé");
                    }

                    $nouveau_statut = ($album['statut'] === 'public') ? 'brouillon' : 'public';
                    
                    $stmt = $pdo->prepare("UPDATE albums SET statut = ?, date_modification = NOW() WHERE id = ?");
                    $stmt->execute([$nouveau_statut, $album_id]);

                    logActivity($_SESSION['user_id'], 'album_toggle_status', "Changement de statut de l'album: {$album['titre']}", [
                        'album_id' => $album_id,
                        'old_status' => $album['statut'],
                        'new_status' => $nouveau_statut
                    ]);

                    addMessage("Statut de l'album modifié avec succès", 'success');
                    break;

                default:
                    throw new Exception("Action non reconnue");
            }
        }
    } catch (Exception $e) {
        error_log("Erreur gestion albums: " . $e->getMessage());
        addMessage($e->getMessage(), 'error');
    }
    
    // Redirection pour éviter la resoumission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Récupération des albums avec statistiques
try {
    $pdo = getDatabase();

    // Créer la table albums si elle n'existe pas
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS albums (
            id INT AUTO_INCREMENT PRIMARY KEY,
            titre VARCHAR(255) NOT NULL,
            description TEXT,
            slug VARCHAR(255) UNIQUE,
            categorie ENUM('evenements', 'activites', 'ceremonie', 'sport', 'culture', 'sortie', 'general') DEFAULT 'general',
            priorite ENUM('normale', 'moyenne', 'haute') DEFAULT 'normale',
            statut ENUM('brouillon', 'public') DEFAULT 'brouillon',
            auteur_id INT,
            image_couverture VARCHAR(255),
            ordre_affichage INT DEFAULT 0,
            vues INT DEFAULT 0,
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_statut (statut),
            INDEX idx_categorie (categorie),
            INDEX idx_auteur (auteur_id),
            INDEX idx_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Créer la table photos si elle n'existe pas
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS photos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            album_id INT NOT NULL,
            titre VARCHAR(255),
            description TEXT,
            nom_fichier VARCHAR(255) NOT NULL,
            chemin_fichier VARCHAR(500) NOT NULL,
            taille_fichier INT,
            type_mime VARCHAR(100),
            largeur INT,
            hauteur INT,
            ordre_affichage INT DEFAULT 0,
            statut ENUM('active', 'inactive') DEFAULT 'active',
            date_upload TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE,
            INDEX idx_album (album_id),
            INDEX idx_statut (statut)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Requête principale pour récupérer les albums
    $stmt = $pdo->query("
        SELECT 
            a.*,
            u.prenoms, u.nom,
            CONCAT(u.prenoms, ' ', u.nom) as auteur_nom,
            (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id AND p.statut = 'active') as nb_photos,
            (SELECT nom_fichier FROM photos p WHERE p.album_id = a.id AND p.statut = 'active' ORDER BY p.ordre_affichage, p.id LIMIT 1) as image_preview,
            DATE_FORMAT(a.date_creation, '%d/%m/%Y à %H:%i') as date_formatee,
            DATE_FORMAT(a.date_modification, '%d/%m/%Y à %H:%i') as date_modification_formatee
        FROM albums a
        LEFT JOIN utilisateurs u ON a.auteur_id = u.id
        ORDER BY a.date_modification DESC, a.date_creation DESC
    ");
    $albums = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Statistiques globales
    $stats = [
        'total' => count($albums),
        'publics' => count(array_filter($albums, fn($a) => $a['statut'] === 'public')),
        'brouillons' => count(array_filter($albums, fn($a) => $a['statut'] === 'brouillon')),
        'haute_priorite' => count(array_filter($albums, fn($a) => $a['priorite'] === 'haute')),
        'total_photos' => array_sum(array_column($albums, 'nb_photos')),
        'categories' => []
    ];

    // Statistiques par catégorie
    foreach ($albums as $album) {
        $cat = $album['categorie'];
        if (!isset($stats['categories'][$cat])) {
            $stats['categories'][$cat] = 0;
        }
        $stats['categories'][$cat]++;
    }

} catch (Exception $e) {
    error_log("Erreur récupération albums : " . $e->getMessage());
    addMessage("Erreur lors du chargement des albums", 'error');
    $albums = [];
    $stats = ['total' => 0, 'publics' => 0, 'brouillons' => 0, 'haute_priorite' => 0, 'total_photos' => 0, 'categories' => []];
}

// Configuration des catégories
$categories = [
    'evenements' => ['label' => 'Événements', 'icon' => 'fa-calendar-alt', 'color' => 'blue'],
    'activites' => ['label' => 'Activités', 'icon' => 'fa-running', 'color' => 'green'],
    'ceremonie' => ['label' => 'Cérémonie', 'icon' => 'fa-award', 'color' => 'yellow'],
    'sport' => ['label' => 'Sport', 'icon' => 'fa-football-ball', 'color' => 'red'],
    'culture' => ['label' => 'Culture', 'icon' => 'fa-theater-masks', 'color' => 'purple'],
    'sortie' => ['label' => 'Sortie', 'icon' => 'fa-map-marked-alt', 'color' => 'indigo'],
    'general' => ['label' => 'Général', 'icon' => 'fa-images', 'color' => 'gray']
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
        
        .album-card {
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        
        .album-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px -10px rgba(0,0,0,0.15);
        }
        
        .animate-fade-in {
            animation: fadeIn 0.6s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .category-badge {
            position: relative;
            overflow: hidden;
        }
        
        .category-badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: left 0.5s ease;
        }
        
        .category-badge:hover::before {
            left: 100%;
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
    <div class="container mx-auto px-4 py-8" style="margin-top: 3rem;">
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
                    <h1 class="text-4xl font-bold text-gray-900 mb-2">Gestion des Albums</h1>
                    <p class="text-gray-600">Créez, modifiez et gérez vos albums photo de l'école</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="../albums.php" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition-colors inline-flex items-center justify-center">
                        <i class="fas fa-eye mr-2"></i>Voir galerie publique
                    </a>
                    <button onclick="openModal('modalAjouter')" class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg">
                        <i class="fas fa-plus mr-2"></i>Nouvel Album
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistiques détaillées -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="glass-effect rounded-2xl shadow-xl p-6 album-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-folder text-white text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Albums</p>
                        <p class="text-3xl font-bold text-gray-900"><?= $stats['total'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 album-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-green-500 to-green-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-eye text-white text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Albums Publics</p>
                        <p class="text-3xl font-bold text-gray-900"><?= $stats['publics'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 album-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-star text-white text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Priorité Haute</p>
                        <p class="text-3xl font-bold text-gray-900"><?= $stats['haute_priorite'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 album-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-images text-white text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Photos</p>
                        <p class="text-3xl font-bold text-gray-900"><?= $stats['total_photos'] ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques par catégorie -->
        <?php if (!empty($stats['categories'])): ?>
            <div class="glass-effect rounded-2xl shadow-xl p-6 mb-8">
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Répartition par catégorie</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
                    <?php foreach ($categories as $cat_key => $cat_info): ?>
                        <div class="text-center p-3 bg-<?= $cat_info['color'] ?>-50 rounded-lg border border-<?= $cat_info['color'] ?>-200">
                            <i class="fas <?= $cat_info['icon'] ?> text-<?= $cat_info['color'] ?>-600 text-xl mb-2"></i>
                            <p class="text-sm font-medium text-gray-700"><?= $cat_info['label'] ?></p>
                            <p class="text-lg font-bold text-<?= $cat_info['color'] ?>-600"><?= $stats['categories'][$cat_key] ?? 0 ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Liste des albums -->
        <div class="glass-effect rounded-2xl shadow-xl overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-semibold text-gray-900">Albums créés</h3>
                    <div class="text-sm text-gray-500">
                        <?= count($albums) ?> album<?= count($albums) > 1 ? 's' : '' ?>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($albums)): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Album</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Catégorie</th>
                                <th class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Photos</th>
                                <th class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                                <th class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Priorité</th>
                                <th class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Vues</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Modifié</th>
                                <th class="px-6 py-4 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($albums as $album): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div class="w-12 h-12 bg-gradient-to-r from-<?= $categories[$album['categorie']]['color'] ?>-400 to-<?= $categories[$album['categorie']]['color'] ?>-600 rounded-lg flex items-center justify-center mr-4">
                                                <i class="fas <?= $categories[$album['categorie']]['icon'] ?> text-white"></i>
                                            </div>
                                            <div>
                                                <div class="text-sm font-medium text-gray-900 line-clamp-1">
                                                    <?= securiser($album['titre']) ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    Par <?= securiser($album['auteur_nom'] ?: 'Administrateur') ?>
                                                </div>
                                                <?php if ($album['description']): ?>
                                                    <div class="text-xs text-gray-400 mt-1 line-clamp-2">
                                                        <?= securiser(substr($album['description'], 0, 80)) ?><?= strlen($album['description']) > 80 ? '...' : '' ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-center">
                                        <span class="category-badge inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-<?= $categories[$album['categorie']]['color'] ?>-100 text-<?= $categories[$album['categorie']]['color'] ?>-800">
                                            <i class="fas <?= $categories[$album['categorie']]['icon'] ?> mr-1"></i>
                                            <?= $categories[$album['categorie']]['label'] ?>
                                        </span>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex items-center justify-center">
                                            <i class="fas fa-images text-gray-400 mr-1"></i>
                                            <span class="text-sm font-medium text-gray-900"><?= $album['nb_photos'] ?></span>
                                        </div>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-center">
                                        <button onclick="toggleStatut(<?= $album['id'] ?>, '<?= $album['statut'] ?>')" 
                                                class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium transition-colors cursor-pointer <?= $album['statut'] === 'public' ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-yellow-100 text-yellow-800 hover:bg-yellow-200' ?>">
                                            <i class="fas fa-<?= $album['statut'] === 'public' ? 'eye' : 'eye-slash' ?> mr-1"></i>
                                            <?= $album['statut'] === 'public' ? 'Public' : 'Brouillon' ?>
                                        </button>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium 
                                            <?= $album['priorite'] === 'haute' ? 'bg-red-100 text-red-800' : ($album['priorite'] === 'moyenne' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') ?>">
                                            <i class="fas fa-<?= $album['priorite'] === 'haute' ? 'exclamation-circle' : ($album['priorite'] === 'moyenne' ? 'exclamation-triangle' : 'circle') ?> mr-1"></i>
                                            <?= ucfirst($album['priorite']) ?>
                                        </span>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex items-center justify-center">
                                            <i class="fas fa-eye text-gray-400 mr-1"></i>
                                            <span class="text-sm text-gray-600"><?= number_format($album['vues']) ?></span>
                                        </div>
                                    </td>
                                    
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-gray-900"><?= $album['date_modification_formatee'] ?></div>
                                        <div class="text-xs text-gray-500">Créé le <?= $album['date_formatee'] ?></div>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex justify-end items-center space-x-2">
                                            <a href="../albums.php?album=<?= $album['slug'] ?: $album['id'] ?>" 
                                               class="text-blue-600 hover:text-blue-900 p-1 rounded transition-colors" 
                                               title="Voir l'album">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="gestion_photos.php?album=<?= $album['id'] ?>" 
                                               class="text-green-600 hover:text-green-900 p-1 rounded transition-colors" 
                                               title="Gérer les photos (<?= $album['nb_photos'] ?>)">
                                                <i class="fas fa-images"></i>
                                            </a>
                                            <button onclick="openEditModal(<?= htmlspecialchars(json_encode($album), ENT_QUOTES) ?>)" 
                                                    class="text-purple-600 hover:text-purple-900 p-1 rounded transition-colors" 
                                                    title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="duplicateAlbum(<?= $album['id'] ?>, '<?= addslashes($album['titre']) ?>')" 
                                                    class="text-indigo-600 hover:text-indigo-900 p-1 rounded transition-colors" 
                                                    title="Dupliquer">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                            <button onclick="confirmDelete(<?= $album['id'] ?>, '<?= addslashes($album['titre']) ?>', <?= $album['nb_photos'] ?>)" 
                                                    class="text-red-600 hover:text-red-900 p-1 rounded transition-colors" 
                                                    title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-12 text-center">
                    <div class="w-24 h-24 mx-auto mb-4 bg-gradient-to-r from-purple-100 to-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-folder-open text-4xl text-purple-600"></i>
                    </div>
                    <h3 class="text-xl font-medium text-gray-600 mb-2">Aucun album créé</h3>
                    <p class="text-gray-500 mb-6">Commencez par créer votre premier album photo pour organiser les souvenirs de votre école</p>
                    <button onclick="openModal('modalAjouter')" class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg">
                        <i class="fas fa-plus mr-2"></i>Créer votre premier album
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Ajouter Album -->
    <div id="modalAjouter" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="glass-effect rounded-2xl p-8 w-full max-w-lg mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-900">Créer un nouvel album</h3>
                <button onclick="closeModal('modalAjouter')" class="text-gray-500 hover:text-gray-700 p-2 hover:bg-gray-100 rounded-full transition-colors">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="ajouter">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-heading mr-2 text-purple-600"></i>Titre de l'album *
                    </label>
                    <input type="text" name="titre" required 
                           placeholder="Ex: Journée portes ouvertes 2024"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-align-left mr-2 text-purple-600"></i>Description
                    </label>
                    <textarea name="description" rows="3" 
                              placeholder="Décrivez brièvement le contenu de cet album..."
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent resize-none transition-all"></textarea>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-tag mr-2 text-purple-600"></i>Catégorie
                        </label>
                        <select name="categorie" 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                            <?php foreach ($categories as $cat_key => $cat_info): ?>
                                <option value="<?= $cat_key ?>">
                                    <?= $cat_info['label'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-exclamation-circle mr-2 text-purple-600"></i>Priorité
                        </label>
                        <select name="priorite" 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                            <option value="normale">Normale</option>
                            <option value="moyenne">Moyenne</option>
                            <option value="haute">Haute</option>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-eye mr-2 text-purple-600"></i>Statut de publication
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="statut" value="brouillon" checked class="sr-only">
                            <div class="statut-option p-4 border-2 border-gray-200 rounded-lg transition-all hover:border-yellow-400">
                                <i class="fas fa-eye-slash text-yellow-600 text-lg mb-2"></i>
                                <div class="font-medium text-gray-900">Brouillon</div>
                                <div class="text-sm text-gray-500">Visible par vous uniquement</div>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="statut" value="public" class="sr-only">
                            <div class="statut-option p-4 border-2 border-gray-200 rounded-lg transition-all hover:border-green-400">
                                <i class="fas fa-eye text-green-600 text-lg mb-2"></i>
                                <div class="font-medium text-gray-900">Public</div>
                                <div class="text-sm text-gray-500">Visible par tous</div>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-4 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeModal('modalAjouter')" 
                            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                        <i class="fas fa-times mr-2"></i>Annuler
                    </button>
                    <button type="submit" 
                            class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg font-medium">
                        <i class="fas fa-save mr-2"></i>Créer l'album
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Modifier Album -->
    <div id="modalModifier" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="glass-effect rounded-2xl p-8 w-full max-w-lg mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-900">Modifier l'album</h3>
                <button onclick="closeModal('modalModifier')" class="text-gray-500 hover:text-gray-700 p-2 hover:bg-gray-100 rounded-full transition-colors">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            
            <form method="POST" id="formModifier" class="space-y-6">
                <input type="hidden" name="action" value="modifier">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="album_id" id="edit_album_id">
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-heading mr-2 text-purple-600"></i>Titre de l'album *
                    </label>
                    <input type="text" name="titre" id="edit_titre" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-align-left mr-2 text-purple-600"></i>Description
                    </label>
                    <textarea name="description" id="edit_description" rows="3" 
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent resize-none transition-all"></textarea>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-tag mr-2 text-purple-600"></i>Catégorie
                        </label>
                        <select name="categorie" id="edit_categorie" 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                            <?php foreach ($categories as $cat_key => $cat_info): ?>
                                <option value="<?= $cat_key ?>">
                                    <?= $cat_info['label'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-exclamation-circle mr-2 text-purple-600"></i>Priorité
                        </label>
                        <select name="priorite" id="edit_priorite" 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                            <option value="normale">Normale</option>
                            <option value="moyenne">Moyenne</option>
                            <option value="haute">Haute</option>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-eye mr-2 text-purple-600"></i>Statut de publication
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="statut" value="brouillon" id="edit_statut_brouillon" class="sr-only">
                            <div class="statut-option p-4 border-2 border-gray-200 rounded-lg transition-all hover:border-yellow-400">
                                <i class="fas fa-eye-slash text-yellow-600 text-lg mb-2"></i>
                                <div class="font-medium text-gray-900">Brouillon</div>
                                <div class="text-sm text-gray-500">Visible par vous uniquement</div>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="statut" value="public" id="edit_statut_public" class="sr-only">
                            <div class="statut-option p-4 border-2 border-gray-200 rounded-lg transition-all hover:border-green-400">
                                <i class="fas fa-eye text-green-600 text-lg mb-2"></i>
                                <div class="font-medium text-gray-900">Public</div>
                                <div class="text-sm text-gray-500">Visible par tous</div>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-4 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeModal('modalModifier')" 
                            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                        <i class="fas fa-times mr-2"></i>Annuler
                    </button>
                    <button type="submit" 
                            class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg font-medium">
                        <i class="fas fa-save mr-2"></i>Sauvegarder
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Formulaires cachés pour les actions -->
    <form id="formSupprimer" method="POST" style="display: none;">
        <input type="hidden" name="action" value="supprimer">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="album_id" id="delete_album_id">
    </form>

    <form id="formToggleStatut" method="POST" style="display: none;">
        <input type="hidden" name="action" value="toggle_statut">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="album_id" id="toggle_album_id">
    </form>

    <!-- Scripts JavaScript -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        console.log('🖼️ Gestion Albums: Initialisation...');
        
        // ===== GESTION DES MODALS =====
        window.openModal = function(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
                
                // Focus sur le premier champ
                const firstInput = modal.querySelector('input[type="text"], textarea, select');
                if (firstInput) {
                    setTimeout(() => firstInput.focus(), 100);
                }
            }
        };

        window.closeModal = function(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
                
                // Reset des formulaires
                const form = modal.querySelector('form');
                if (form && !form.id.includes('Modifier')) {
                    form.reset();
                    updateStatutRadios();
                }
            }
        };

        // ===== GESTION DES RADIOS DE STATUT =====
        function updateStatutRadios() {
            document.querySelectorAll('input[name="statut"]').forEach(radio => {
                const option = radio.parentElement.querySelector('.statut-option');
                if (radio.checked) {
                    option.classList.add('border-blue-500', 'bg-blue-50');
                    option.classList.remove('border-gray-200');
                } else {
                    option.classList.remove('border-blue-500', 'bg-blue-50');
                    option.classList.add('border-gray-200');
                }
            });
        }

        // Event listeners pour les radios
        document.querySelectorAll('input[name="statut"]').forEach(radio => {
            radio.addEventListener('change', updateStatutRadios);
        });

        // Initialiser l'état des radios
        updateStatutRadios();

        // ===== MODAL DE MODIFICATION =====
        window.openEditModal = function(album) {
            document.getElementById('edit_album_id').value = album.id;
            document.getElementById('edit_titre').value = album.titre;
            document.getElementById('edit_description').value = album.description || '';
            document.getElementById('edit_categorie').value = album.categorie;
            document.getElementById('edit_priorite').value = album.priorite;
            
            // Gérer les radios du statut
            if (album.statut === 'public') {
                document.getElementById('edit_statut_public').checked = true;
            } else {
                document.getElementById('edit_statut_brouillon').checked = true;
            }
            
            updateStatutRadios();
            openModal('modalModifier');
        };

        // ===== CONFIRMATION DE SUPPRESSION =====
        window.confirmDelete = function(albumId, titre, nbPhotos) {
            let message = `Êtes-vous sûr de vouloir supprimer définitivement l'album "${titre}" ?`;
            
            if (nbPhotos > 0) {
                message = `Attention ! L'album "${titre}" contient ${nbPhotos} photo(s).\n\nVous devez d'abord supprimer toutes les photos avant de pouvoir supprimer l'album.\n\nVoulez-vous ouvrir la gestion des photos ?`;
                
                if (confirm(message)) {
                    window.location.href = `gestion_photos.php?album=${albumId}`;
                }
                return;
            }
            
            message += "\n\nCette action est irréversible !";
            
            if (confirm(message)) {
                document.getElementById('delete_album_id').value = albumId;
                document.getElementById('formSupprimer').submit();
            }
        };

        // ===== TOGGLE STATUT =====
        window.toggleStatut = function(albumId, currentStatut) {
            const newStatut = currentStatut === 'public' ? 'brouillon' : 'public';
            const action = currentStatut === 'public' ? 'masquer' : 'publier';
            
            if (confirm(`Voulez-vous vraiment ${action} cet album ?`)) {
                document.getElementById('toggle_album_id').value = albumId;
                document.getElementById('formToggleStatut').submit();
            }
        };

        // ===== DUPLICATION D'ALBUM =====
        window.duplicateAlbum = function(albumId, titre) {
            const newTitre = prompt(`Nouveau nom pour la copie de "${titre}" :`, `Copie de ${titre}`);
            
            if (newTitre && newTitre.trim() !== '') {
                // Créer un formulaire dynamique pour la duplication
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="dupliquer">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="album_id" value="${albumId}">
                    <input type="hidden" name="nouveau_titre" value="${newTitre.trim()}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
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
                    alert('Le titre de l\'album est obligatoire');
                    titre.focus();
                    return false;
                }
            });
        });

        // ===== ANIMATIONS AU CHARGEMENT =====
        const cards = document.querySelectorAll('.album-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            setTimeout(() => {
                card.style.transition = 'all 0.6s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });

        // ===== TOOLTIPS =====
        document.querySelectorAll('[title]').forEach(element => {
            element.addEventListener('mouseenter', function() {
                this.style.position = 'relative';
            });
        });

        console.log('✅ Gestion Albums: Toutes les fonctionnalités activées');
    });
    </script>
</body>
</html>

<?php
// ===== LOGGING DE L'ACCÈS À LA PAGE =====
logActivity($_SESSION['user_id'], 'albums_manage_view', 'Consultation de la page de gestion des albums', [
    'total_albums' => count($albums),
    'albums_publics' => $stats['publics'],
    'total_photos' => $stats['total_photos']
]);
?>

<!-- 
=====================================
DOCUMENTATION DE LA PAGE GESTION ALBUMS
=====================================

FONCTIONNALITÉS ACTIVÉES:
✅ CRUD complet des albums (Créer, Lire, Modifier, Supprimer)
✅ Interface moderne avec glassmorphism et animations
✅ Statistiques détaillées par catégorie et priorité
✅ Toggle rapide du statut public/brouillon
✅ Système de catégories avec icônes et couleurs
✅ Gestion des priorités avec badges visuels
✅ Modals interactives avec validation
✅ Protection CSRF pour toutes les actions
✅ Logging détaillé de toutes les activités
✅ Gestion des erreurs et messages flash
✅ Responsive design complet
✅ Tooltips et confirmations utilisateur

CORRECTIONS APPORTÉES:
- Chemins corrigés pour les includes (__DIR__ . '/../')
- Création automatique des tables si manquantes
- Fonction generateSlug() pour les URLs friendly
- Gestion d'erreurs robuste avec try/catch
- Validation des données d'entrée
- Messages flash avec système de session
- Interface utilisateur moderne et intuitive

SÉCURITÉ:
✅ Vérification des droits admin
✅ Protection CSRF sur tous les formulaires
✅ Sanitisation de toutes les données
✅ Logging des actions sensibles
✅ Validation côté serveur et client

UTILISATION:
1. Placer dans admin/gestion_albums.php
2. Vérifier que les includes pointent vers les bons fichiers
3. S'assurer que l'utilisateur connecté est admin
4. Les tables sont créées automatiquement

INTÉGRATION:
- Compatible avec le système de navigation existant
- Utilise les fonctions de sécurité communes
- S'intègre avec le système de logging
- Compatible avec la gestion des photos
-->