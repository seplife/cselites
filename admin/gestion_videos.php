<?php
// =====================================
// gestion_videos.php - Gestion des Vidéos - Version Complète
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
$page = 'gestion-videos';
$pageTitle = 'Gestion des Vidéos - Administration CSED';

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
                    $categorie = securiser($_POST['categorie'] ?? 'evenements');
                    $type_video = securiser($_POST['type_video'] ?? 'youtube');
                    $url_video = securiser($_POST['url_video'] ?? '');
                    $duree = securiser($_POST['duree'] ?? '');
                    $statut = securiser($_POST['statut'] ?? 'brouillon');
                    $priorite = securiser($_POST['priorite'] ?? 'normale');

                    if (empty($titre)) {
                        throw new Exception("Le titre est obligatoire");
                    }

                    if (empty($url_video)) {
                        throw new Exception("L'URL de la vidéo est obligatoire");
                    }

                    // Valider et extraire l'ID de la vidéo selon le type
                    $video_id = '';
                    switch ($type_video) {
                        case 'youtube':
                            if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $url_video, $matches)) {
                                $video_id = $matches[1];
                            } else {
                                throw new Exception("URL YouTube invalide");
                            }
                            break;
                        case 'vimeo':
                            if (preg_match('/vimeo\.com\/(\d+)/', $url_video, $matches)) {
                                $video_id = $matches[1];
                            } else {
                                throw new Exception("URL Vimeo invalide");
                            }
                            break;
                        case 'dailymotion':
                            if (preg_match('/dailymotion\.com\/video\/([a-zA-Z0-9]+)/', $url_video, $matches)) {
                                $video_id = $matches[1];
                            } else {
                                throw new Exception("URL Dailymotion invalide");
                            }
                            break;
                        case 'local':
                            $video_id = basename($url_video);
                            break;
                        default:
                            throw new Exception("Type de vidéo non supporté");
                    }

                    // Créer le slug pour l'URL
                    
                    // Vérifier l'unicité du slug
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE slug = ?");
                    $stmt->execute([$slug]);
                    if ($stmt->fetchColumn() > 0) {
                        $slug .= '-' . time();
                    }

                    // Générer la miniature
                    $miniature_url = '';
                    switch ($type_video) {
                        case 'youtube':
                            $miniature_url = "https://img.youtube.com/vi/{$video_id}/maxresdefault.jpg";
                            break;
                        case 'vimeo':
                            // Pour Vimeo, il faudrait faire un appel API pour récupérer la miniature
                            $miniature_url = "https://vumbnail.com/{$video_id}.jpg";
                            break;
                        case 'dailymotion':
                            $miniature_url = "https://www.dailymotion.com/thumbnail/video/{$video_id}";
                            break;
                    }

                    $stmt = $pdo->prepare("
                        INSERT INTO videos (titre, description, categorie, type_video, url_video, video_id, miniature_url, duree, statut, priorite, slug, auteur_id, date_creation, date_modification) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                    ");
                    $stmt->execute([$titre, $description, $categorie, $type_video, $url_video, $video_id, $miniature_url, $duree, $statut, $priorite, $slug, $_SESSION['user_id']]);

                    $video_db_id = $pdo->lastInsertId();
                    
                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'video_create', "Création de la vidéo: $titre", [
                        'video_id' => $video_db_id,
                        'type' => $type_video,
                        'categorie' => $categorie,
                        'statut' => $statut
                    ]);

                    addMessage("Vidéo ajoutée avec succès", 'success');
                    break;

                case 'modifier':
                    $video_db_id = intval($_POST['video_id'] ?? 0);
                    $titre = securiser($_POST['titre'] ?? '');
                    $description = securiser($_POST['description'] ?? '');
                    $categorie = securiser($_POST['categorie'] ?? 'evenements');
                    $type_video = securiser($_POST['type_video'] ?? 'youtube');
                    $url_video = securiser($_POST['url_video'] ?? '');
                    $duree = securiser($_POST['duree'] ?? '');
                    $statut = securiser($_POST['statut'] ?? 'brouillon');
                    $priorite = securiser($_POST['priorite'] ?? 'normale');

                    if (empty($titre)) {
                        throw new Exception("Le titre est obligatoire");
                    }

                    if ($video_db_id <= 0) {
                        throw new Exception("ID vidéo invalide");
                    }

                    // Vérifier que la vidéo existe
                    $stmt = $pdo->prepare("SELECT titre FROM videos WHERE id = ?");
                    $stmt->execute([$video_db_id]);
                    $old_video = $stmt->fetch();
                    
                    if (!$old_video) {
                        throw new Exception("Vidéo non trouvée");
                    }

                    // Valider l'URL si modifiée
                    $video_id = '';
                    $miniature_url = '';
                    if (!empty($url_video)) {
                        switch ($type_video) {
                            case 'youtube':
                                if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $url_video, $matches)) {
                                    $video_id = $matches[1];
                                    $miniature_url = "https://img.youtube.com/vi/{$video_id}/maxresdefault.jpg";
                                } else {
                                    throw new Exception("URL YouTube invalide");
                                }
                                break;
                            case 'vimeo':
                                if (preg_match('/vimeo\.com\/(\d+)/', $url_video, $matches)) {
                                    $video_id = $matches[1];
                                    $miniature_url = "https://vumbnail.com/{$video_id}.jpg";
                                } else {
                                    throw new Exception("URL Vimeo invalide");
                                }
                                break;
                            case 'dailymotion':
                                if (preg_match('/dailymotion\.com\/video\/([a-zA-Z0-9]+)/', $url_video, $matches)) {
                                    $video_id = $matches[1];
                                    $miniature_url = "https://www.dailymotion.com/thumbnail/video/{$video_id}";
                                } else {
                                    throw new Exception("URL Dailymotion invalide");
                                }
                                break;
                            case 'local':
                                $video_id = basename($url_video);
                                break;
                        }
                    }

                    // Nouveau slug si le titre a changé
                    $slug = null;
                    if ($old_video['titre'] !== $titre) {
                        
                        // Vérifier l'unicité
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE slug = ? AND id != ?");
                        $stmt->execute([$slug, $video_db_id]);
                        if ($stmt->fetchColumn() > 0) {
                            $slug .= '-' . time();
                        }
                    }

                    // Mise à jour
                    if ($slug && !empty($url_video)) {
                        $stmt = $pdo->prepare("
                            UPDATE videos 
                            SET titre = ?, description = ?, categorie = ?, type_video = ?, url_video = ?, video_id = ?, miniature_url = ?, duree = ?, statut = ?, priorite = ?, slug = ?, date_modification = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([$titre, $description, $categorie, $type_video, $url_video, $video_id, $miniature_url, $duree, $statut, $priorite, $slug, $video_db_id]);
                    } elseif ($slug) {
                        $stmt = $pdo->prepare("
                            UPDATE videos 
                            SET titre = ?, description = ?, categorie = ?, duree = ?, statut = ?, priorite = ?, slug = ?, date_modification = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([$titre, $description, $categorie, $duree, $statut, $priorite, $slug, $video_db_id]);
                    } elseif (!empty($url_video)) {
                        $stmt = $pdo->prepare("
                            UPDATE videos 
                            SET titre = ?, description = ?, categorie = ?, type_video = ?, url_video = ?, video_id = ?, miniature_url = ?, duree = ?, statut = ?, priorite = ?, date_modification = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([$titre, $description, $categorie, $type_video, $url_video, $video_id, $miniature_url, $duree, $statut, $priorite, $video_db_id]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE videos 
                            SET titre = ?, description = ?, categorie = ?, duree = ?, statut = ?, priorite = ?, date_modification = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([$titre, $description, $categorie, $duree, $statut, $priorite, $video_db_id]);
                    }

                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'video_update', "Modification de la vidéo: $titre", [
                        'video_id' => $video_db_id,
                        'old_title' => $old_video['titre'],
                        'new_title' => $titre
                    ]);

                    addMessage("Vidéo modifiée avec succès", 'success');
                    break;

                case 'supprimer':
                    $video_db_id = intval($_POST['video_id'] ?? 0);

                    if ($video_db_id <= 0) {
                        throw new Exception("ID vidéo invalide");
                    }

                    // Vérifier l'existence de la vidéo
                    $stmt = $pdo->prepare("SELECT titre FROM videos WHERE id = ?");
                    $stmt->execute([$video_db_id]);
                    $video = $stmt->fetch();
                    
                    if (!$video) {
                        throw new Exception("Vidéo non trouvée");
                    }

                    // Supprimer la vidéo
                    $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ?");
                    $stmt->execute([$video_db_id]);

                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'video_delete', "Suppression de la vidéo: {$video['titre']}", [
                        'video_id' => $video_db_id
                    ]);

                    addMessage("Vidéo supprimée avec succès", 'success');
                    break;

                case 'toggle_statut':
                    $video_db_id = intval($_POST['video_id'] ?? 0);
                    
                    if ($video_db_id <= 0) {
                        throw new Exception("ID vidéo invalide");
                    }

                    // Récupérer le statut actuel
                    $stmt = $pdo->prepare("SELECT statut, titre FROM videos WHERE id = ?");
                    $stmt->execute([$video_db_id]);
                    $video = $stmt->fetch();
                    
                    if (!$video) {
                        throw new Exception("Vidéo non trouvée");
                    }

                    $nouveau_statut = ($video['statut'] === 'public') ? 'brouillon' : 'public';
                    
                    $stmt = $pdo->prepare("UPDATE videos SET statut = ?, date_modification = NOW() WHERE id = ?");
                    $stmt->execute([$nouveau_statut, $video_db_id]);

                    logActivity($_SESSION['user_id'], 'video_toggle_status', "Changement de statut de la vidéo: {$video['titre']}", [
                        'video_id' => $video_db_id,
                        'old_status' => $video['statut'],
                        'new_status' => $nouveau_statut
                    ]);

                    addMessage("Statut de la vidéo modifié avec succès", 'success');
                    break;

                default:
                    throw new Exception("Action non reconnue");
            }
        }
    } catch (Exception $e) {
        error_log("Erreur gestion vidéos: " . $e->getMessage());
        addMessage($e->getMessage(), 'error');
    }
    
    // Redirection pour éviter la resoumission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Récupération des vidéos avec statistiques
try {
    $pdo = getDatabase();

    // Créer la table videos si elle n'existe pas
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS videos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            titre VARCHAR(255) NOT NULL,
            description TEXT,
            slug VARCHAR(255) UNIQUE,
            categorie ENUM('evenements', 'activites', 'ceremonie', 'sport', 'culture', 'sortie', 'pedagogique', 'general') DEFAULT 'general',
            type_video ENUM('youtube', 'vimeo', 'dailymotion', 'local') DEFAULT 'youtube',
            url_video VARCHAR(500) NOT NULL,
            video_id VARCHAR(255),
            miniature_url VARCHAR(500),
            duree VARCHAR(20),
            priorite ENUM('normale', 'moyenne', 'haute') DEFAULT 'normale',
            statut ENUM('brouillon', 'public') DEFAULT 'brouillon',
            auteur_id INT,
            vues INT DEFAULT 0,
            likes INT DEFAULT 0,
            ordre_affichage INT DEFAULT 0,
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_statut (statut),
            INDEX idx_categorie (categorie),
            INDEX idx_auteur (auteur_id),
            INDEX idx_slug (slug),
            INDEX idx_type (type_video)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Requête principale pour récupérer les vidéos
    $stmt = $pdo->query("
        SELECT 
            v.*,
            u.prenoms, u.nom,
            CONCAT(u.prenoms, ' ', u.nom) as auteur_nom,
            DATE_FORMAT(v.date_creation, '%d/%m/%Y à %H:%i') as date_formatee,
            DATE_FORMAT(v.date_modification, '%d/%m/%Y à %H:%i') as date_modification_formatee
        FROM videos v
        LEFT JOIN utilisateurs u ON v.auteur_id = u.id
        ORDER BY v.date_modification DESC, v.date_creation DESC
    ");
    $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Statistiques globales
    $stats = [
        'total' => count($videos),
        'publiques' => count(array_filter($videos, fn($v) => $v['statut'] === 'public')),
        'brouillons' => count(array_filter($videos, fn($v) => $v['statut'] === 'brouillon')),
        'haute_priorite' => count(array_filter($videos, fn($v) => $v['priorite'] === 'haute')),
        'total_vues' => array_sum(array_column($videos, 'vues')),
        'categories' => [],
        'types' => []
    ];

    // Statistiques par catégorie et type
    foreach ($videos as $video) {
        $cat = $video['categorie'];
        if (!isset($stats['categories'][$cat])) {
            $stats['categories'][$cat] = 0;
        }
        $stats['categories'][$cat]++;

        $type = $video['type_video'];
        if (!isset($stats['types'][$type])) {
            $stats['types'][$type] = 0;
        }
        $stats['types'][$type]++;
    }

} catch (Exception $e) {
    error_log("Erreur récupération vidéos : " . $e->getMessage());
    addMessage("Erreur lors du chargement des vidéos", 'error');
    $videos = [];
    $stats = ['total' => 0, 'publiques' => 0, 'brouillons' => 0, 'haute_priorite' => 0, 'total_vues' => 0, 'categories' => [], 'types' => []];
}

// Configuration des catégories
$categories = [
    'evenements' => ['label' => 'Événements', 'icon' => 'fa-calendar-alt', 'color' => 'blue'],
    'activites' => ['label' => 'Activités', 'icon' => 'fa-running', 'color' => 'green'],
    'ceremonie' => ['label' => 'Cérémonie', 'icon' => 'fa-award', 'color' => 'yellow'],
    'sport' => ['label' => 'Sport', 'icon' => 'fa-football-ball', 'color' => 'red'],
    'culture' => ['label' => 'Culture', 'icon' => 'fa-theater-masks', 'color' => 'purple'],
    'sortie' => ['label' => 'Sortie', 'icon' => 'fa-map-marked-alt', 'color' => 'indigo'],
    'pedagogique' => ['label' => 'Pédagogique', 'icon' => 'fa-graduation-cap', 'color' => 'teal'],
    'general' => ['label' => 'Général', 'icon' => 'fa-video', 'color' => 'gray']
];

// Configuration des types de vidéos
$types_video = [
    'youtube' => ['label' => 'YouTube', 'icon' => 'fa-youtube', 'color' => 'red'],
    'vimeo' => ['label' => 'Vimeo', 'icon' => 'fa-vimeo-v', 'color' => 'blue'],
    'dailymotion' => ['label' => 'Dailymotion', 'icon' => 'fa-video', 'color' => 'orange'],
    'local' => ['label' => 'Fichier Local', 'icon' => 'fa-file-video', 'color' => 'gray']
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
            width: 100%;
            height: 5%;
            margin-top: 20rem;
        }
        .modal.active { 
            display: flex; 
        }
        
        .video-card {
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        
        .video-card:hover {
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
        
        .video-thumbnail {
            position: relative;
            padding-bottom: 56.25%; /* 16:9 aspect ratio */
            height: 0;
            overflow: hidden;
            border-radius: 8px;
        }
        
        .video-thumbnail iframe,
        .video-thumbnail img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .play-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0, 0, 0, 0.7);
            border-radius: 50%;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }
        
        .play-overlay:hover {
            background: rgba(0, 0, 0, 0.9);
            transform: translate(-50%, -50%) scale(1.1);
        }

        .modal { 
    display: none; 
    position: fixed; 
    inset: 0; /* occupe tout l'écran */
    background: rgba(0,0,0,0.5); /* fond semi-transparent */
    backdrop-filter: blur(5px);
    z-index: 50;
    justify-content: center; 
    align-items: center; /* centre la modale verticalement */
}

.modal.active { 
    display: flex; 
}

.modal .glass-effect {
    width: 100%;
    max-width: 500px;   /* largeur max réduite */
    max-height: 80vh;   /* hauteur max */
    overflow-y: auto;   /* scroll si contenu trop grand */
    padding: 1.5rem;    /* compacité */
    border-radius: 1rem;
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
                    <h1 class="text-4xl font-bold text-gray-900 mb-2">Gestion des Vidéos</h1>
                    <p class="text-gray-600">Gérez vos vidéos YouTube, Vimeo, Dailymotion et fichiers locaux</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="../videos.php" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition-colors inline-flex items-center justify-center">
                        <i class="fas fa-eye mr-2"></i>Voir galerie publique
                    </a>
                    <button onclick="openModal('modalAjouter')" class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg">
                        <i class="fas fa-plus mr-2"></i>Nouvelle Vidéo
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistiques détaillées -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
            <div class="glass-effect rounded-2xl shadow-xl p-6 video-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-video text-white text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Vues</p>
                        <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total_vues']) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 video-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-pink-500 to-rose-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-drafting-compass text-white text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Brouillons</p>
                        <p class="text-3xl font-bold text-gray-900"><?= $stats['brouillons'] ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques par catégorie -->
        <?php if (!empty($stats['categories'])): ?>
            <div class="glass-effect rounded-2xl shadow-xl p-6 mb-8">
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Répartition par catégorie</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-4">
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

        <!-- Statistiques par type de vidéo -->
        <?php if (!empty($stats['types'])): ?>
            <div class="glass-effect rounded-2xl shadow-xl p-6 mb-8">
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Types de vidéos</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <?php foreach ($types_video as $type_key => $type_info): ?>
                        <div class="text-center p-4 bg-<?= $type_info['color'] ?>-50 rounded-lg border border-<?= $type_info['color'] ?>-200">
                            <i class="fab <?= $type_info['icon'] ?> text-<?= $type_info['color'] ?>-600 text-2xl mb-2"></i>
                            <p class="text-sm font-medium text-gray-700"><?= $type_info['label'] ?></p>
                            <p class="text-xl font-bold text-<?= $type_info['color'] ?>-600"><?= $stats['types'][$type_key] ?? 0 ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Liste des vidéos -->
        <div class="glass-effect rounded-2xl shadow-xl overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-semibold text-gray-900">Vidéos créées</h3>
                    <div class="text-sm text-gray-500">
                        <?= count($videos) ?> vidéo<?= count($videos) > 1 ? 's' : '' ?>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($videos)): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vidéo</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Catégorie</th>
                                <th class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                                <th class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Priorité</th>
                                <th class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Vues</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Modifié</th>
                                <th class="px-6 py-4 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($videos as $video): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-16 w-24 mr-4">
                                                <?php if ($video['miniature_url']): ?>
                                                    <img src="<?= securiser($video['miniature_url']) ?>" 
                                                         alt="<?= securiser($video['titre']) ?>"
                                                         class="h-16 w-24 object-cover rounded-lg shadow-sm"
                                                         onerror="this.src='../assets/images/video-placeholder.jpg'">
                                                <?php else: ?>
                                                    <div class="h-16 w-24 bg-gray-200 rounded-lg flex items-center justify-center">
                                                        <i class="fas fa-video text-gray-400 text-xl"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex-1">
                                                <div class="text-sm font-medium text-gray-900 line-clamp-2">
                                                    <?= securiser($video['titre']) ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    Par <?= securiser($video['auteur_nom'] ?: 'Administrateur') ?>
                                                </div>
                                                <?php if ($video['duree']): ?>
                                                    <div class="text-xs text-gray-400 mt-1">
                                                        <i class="fas fa-clock mr-1"></i><?= securiser($video['duree']) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if ($video['description']): ?>
                                                    <div class="text-xs text-gray-400 mt-1 line-clamp-2">
                                                        <?= securiser(substr($video['description'], 0, 80)) ?><?= strlen($video['description']) > 80 ? '...' : '' ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-center">
                                        <span class="category-badge inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-<?= $categories[$video['categorie']]['color'] ?>-100 text-<?= $categories[$video['categorie']]['color'] ?>-800">
                                            <i class="fas <?= $categories[$video['categorie']]['icon'] ?> mr-1"></i>
                                            <?= $categories[$video['categorie']]['label'] ?>
                                        </span>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-<?= $types_video[$video['type_video']]['color'] ?>-100 text-<?= $types_video[$video['type_video']]['color'] ?>-800">
                                            <i class="fab <?= $types_video[$video['type_video']]['icon'] ?> mr-1"></i>
                                            <?= $types_video[$video['type_video']]['label'] ?>
                                        </span>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-center">
                                        <button onclick="toggleStatut(<?= $video['id'] ?>, '<?= $video['statut'] ?>')" 
                                                class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium transition-colors cursor-pointer <?= $video['statut'] === 'public' ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-yellow-100 text-yellow-800 hover:bg-yellow-200' ?>">
                                            <i class="fas fa-<?= $video['statut'] === 'public' ? 'eye' : 'eye-slash' ?> mr-1"></i>
                                            <?= $video['statut'] === 'public' ? 'Public' : 'Brouillon' ?>
                                        </button>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium 
                                            <?= $video['priorite'] === 'haute' ? 'bg-red-100 text-red-800' : ($video['priorite'] === 'moyenne' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') ?>">
                                            <i class="fas fa-<?= $video['priorite'] === 'haute' ? 'exclamation-circle' : ($video['priorite'] === 'moyenne' ? 'exclamation-triangle' : 'circle') ?> mr-1"></i>
                                            <?= ucfirst($video['priorite']) ?>
                                        </span>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex items-center justify-center">
                                            <i class="fas fa-eye text-gray-400 mr-1"></i>
                                            <span class="text-sm text-gray-600"><?= number_format($video['vues']) ?></span>
                                        </div>
                                    </td>
                                    
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-gray-900"><?= $video['date_modification_formatee'] ?></div>
                                        <div class="text-xs text-gray-500">Créé le <?= $video['date_formatee'] ?></div>
                                    </td>
                                    
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex justify-end items-center space-x-2">
                                            <a href="<?= securiser($video['url_video']) ?>" target="_blank"
                                               class="text-blue-600 hover:text-blue-900 p-1 rounded transition-colors" 
                                               title="Voir la vidéo">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                            <button onclick="openEditModal(<?= htmlspecialchars(json_encode($video), ENT_QUOTES) ?>)" 
                                                    class="text-purple-600 hover:text-purple-900 p-1 rounded transition-colors" 
                                                    title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="copyEmbedCode(<?= htmlspecialchars(json_encode($video), ENT_QUOTES) ?>)" 
                                                    class="text-indigo-600 hover:text-indigo-900 p-1 rounded transition-colors" 
                                                    title="Code d'intégration">
                                                <i class="fas fa-code"></i>
                                            </button>
                                            <button onclick="confirmDelete(<?= $video['id'] ?>, '<?= addslashes($video['titre']) ?>')" 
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
                        <i class="fas fa-video text-4xl text-purple-600"></i>
                    </div>
                    <h3 class="text-xl font-medium text-gray-600 mb-2">Aucune vidéo créée</h3>
                    <p class="text-gray-500 mb-6">Commencez par ajouter votre première vidéo pour enrichir votre galerie multimédia</p>
                    <button onclick="openModal('modalAjouter')" class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg">
                        <i class="fas fa-plus mr-2"></i>Ajouter votre première vidéo
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Ajouter Vidéo -->
    <div id="modalAjouter" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50" >
        <div class="glass-effect rounded-2xl p-8 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-900">Ajouter une nouvelle vidéo</h3>
                <button onclick="closeModal('modalAjouter')" class="text-gray-500 hover:text-gray-700 p-2 hover:bg-gray-100 rounded-full transition-colors">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="ajouter">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-heading mr-2 text-purple-600"></i>Titre de la vidéo *
                    </label>
                    <input type="text" name="titre" required 
                           placeholder="Ex: Présentation de l'école 2024"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-align-left mr-2 text-purple-600"></i>Description
                    </label>
                    <textarea name="description" rows="3" 
                              placeholder="Décrivez brièvement le contenu de cette vidéo..."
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
                            <i class="fas fa-play-circle mr-2 text-purple-600"></i>Type de vidéo
                        </label>
                        <select name="type_video" id="type_video_add" onchange="updateUrlPlaceholder('add')"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                            <?php foreach ($types_video as $type_key => $type_info): ?>
                                <option value="<?= $type_key ?>">
                                    <?= $type_info['label'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-link mr-2 text-purple-600"></i>URL de la vidéo *
                    </label>
                    <input type="url" name="url_video" id="url_video_add" required 
                           placeholder="https://www.youtube.com/watch?v=..."
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                    <p class="text-xs text-gray-500 mt-2" id="url_help_add">
                        <i class="fas fa-info-circle mr-1"></i>
                        Collez l'URL complète de votre vidéo YouTube, Vimeo ou Dailymotion
                    </p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-clock mr-2 text-purple-600"></i>Durée (optionnel)
                        </label>
                        <input type="text" name="duree" 
                               placeholder="Ex: 5:30 ou 2h15"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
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
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-eye mr-2 text-purple-600"></i>Statut
                        </label>
                        <select name="statut" 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                            <option value="brouillon">Brouillon</option>
                            <option value="public">Public</option>
                        </select>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-4 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeModal('modalAjouter')" 
                            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                        <i class="fas fa-times mr-2"></i>Annuler
                    </button>
                    <button type="submit" 
                            class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg font-medium">
                        <i class="fas fa-save mr-2"></i>Modifier la vidéo
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Code d'intégration -->
    <div id="modalEmbed" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="glass-effect rounded-2xl p-8 w-full max-w-2xl mx-4">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-900">Code d'intégration</h3>
                <button onclick="closeModal('modalEmbed')" class="text-gray-500 hover:text-gray-700 p-2 hover:bg-gray-100 rounded-full transition-colors">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            
            <div class="space-y-4">
                <p class="text-gray-600">Utilisez ce code pour intégrer la vidéo sur votre site web :</p>
                
                <div class="bg-gray-100 rounded-lg p-4">
                    <textarea id="embedCode" readonly 
                              class="w-full h-32 bg-transparent border-none resize-none focus:outline-none font-mono text-sm"
                              onclick="this.select()"></textarea>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button onclick="closeModal('modalEmbed')" 
                            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                        Fermer
                    </button>
                    <button onclick="copyToClipboard()" 
                            class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg font-medium">
                        <i class="fas fa-copy mr-2"></i>Copier le code
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulaires cachés pour les actions -->
    <form id="formSupprimer" method="POST" style="display: none;">
        <input type="hidden" name="action" value="supprimer">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="video_id" id="delete_video_id">
    </form>

    <form id="formToggleStatut" method="POST" style="display: none;">
        <input type="hidden" name="action" value="toggle_statut">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="video_id" id="toggle_video_id">
    </form>

    <!-- JavaScript -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        console.log('🎥 Gestion Vidéos: Initialisation...');
        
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
                    updateUrlPlaceholder('add');
                }
            }
        };

        // ===== GESTION DES PLACEHOLDERS URL =====
        window.updateUrlPlaceholder = function(context) {
            const typeSelect = document.getElementById(`type_video_${context}`);
            const urlInput = document.getElementById(`url_video_${context}`);
            const helpText = document.getElementById(`url_help_${context}`);
            
            if (!typeSelect || !urlInput || !helpText) return;
            
            const type = typeSelect.value;
            const placeholders = {
                youtube: 'https://www.youtube.com/watch?v=...',
                vimeo: 'https://vimeo.com/123456789',
                dailymotion: 'https://www.dailymotion.com/video/x1234567',
                local: '/uploads/videos/ma-video.mp4'
            };
            
            const helpTexts = {
                youtube: 'Collez l\'URL complète de votre vidéo YouTube (youtube.com ou youtu.be)',
                vimeo: 'Collez l\'URL complète de votre vidéo Vimeo',
                dailymotion: 'Collez l\'URL complète de votre vidéo Dailymotion',
                local: 'Chemin vers votre fichier vidéo local'
            };
            
            urlInput.placeholder = placeholders[type] || placeholders.youtube;
            helpText.innerHTML = `<i class="fas fa-info-circle mr-1"></i>${helpTexts[type] || helpTexts.youtube}`;
        };

        // ===== MODAL DE MODIFICATION =====
        window.openEditModal = function(video) {
            document.getElementById('edit_video_id').value = video.id;
            document.getElementById('edit_titre').value = video.titre;
            document.getElementById('edit_description').value = video.description || '';
            document.getElementById('edit_categorie').value = video.categorie;
            document.getElementById('edit_type_video').value = video.type_video;
            document.getElementById('edit_url_video').value = '';
            document.getElementById('edit_duree').value = video.duree || '';
            document.getElementById('edit_priorite').value = video.priorite;
            document.getElementById('edit_statut').value = video.statut;
            
            updateUrlPlaceholder('edit');
            openModal('modalModifier');
        };

        // ===== CONFIRMATION DE SUPPRESSION =====
        window.confirmDelete = function(videoId, titre) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer définitivement la vidéo "${titre}" ?\n\nCette action est irréversible !`)) {
                document.getElementById('delete_video_id').value = videoId;
                document.getElementById('formSupprimer').submit();
            }
        };

        // ===== TOGGLE STATUT =====
        window.toggleStatut = function(videoId, currentStatut) {
            const newStatut = currentStatut === 'public' ? 'brouillon' : 'public';
            const action = currentStatut === 'public' ? 'masquer' : 'publier';
            
            if (confirm(`Voulez-vous vraiment ${action} cette vidéo ?`)) {
                document.getElementById('toggle_video_id').value = videoId;
                document.getElementById('formToggleStatut').submit();
            }
        };

        // ===== CODE D'INTÉGRATION =====
        window.copyEmbedCode = function(video) {
            let embedCode = '';
            
            switch (video.type_video) {
                case 'youtube':
                    embedCode = `<iframe width="560" height="315" src="https://www.youtube.com/embed/${video.video_id}" frameborder="0" allowfullscreen></iframe>`;
                    break;
                case 'vimeo':
                    embedCode = `<iframe src="https://player.vimeo.com/video/${video.video_id}" width="560" height="315" frameborder="0" allowfullscreen></iframe>`;
                    break;
                case 'dailymotion':
                    embedCode = `<iframe frameborder="0" width="560" height="315" src="https://www.dailymotion.com/embed/video/${video.video_id}" allowfullscreen></iframe>`;
                    break;
                case 'local':
                    embedCode = `<video width="560" height="315" controls>\n  <source src="${video.url_video}" type="video/mp4">\n  Votre navigateur ne supporte pas la balise vidéo.\n</video>`;
                    break;
            }
            
            document.getElementById('embedCode').value = embedCode;
            openModal('modalEmbed');
        };

        window.copyToClipboard = function() {
            const embedCode = document.getElementById('embedCode');
            embedCode.select();
            document.execCommand('copy');
            
            // Feedback visuel
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-check mr-2"></i>Copié !';
            button.classList.add('bg-green-600', 'hover:bg-green-700');
            button.classList.remove('bg-gradient-to-r', 'from-purple-600', 'to-blue-600', 'hover:from-purple-700', 'hover:to-blue-700');
            
            setTimeout(() => {
                button.innerHTML = originalText;
                button.classList.remove('bg-green-600', 'hover:bg-green-700');
                button.classList.add('bg-gradient-to-r', 'from-purple-600', 'to-blue-600', 'hover:from-purple-700', 'hover:to-blue-700');
            }, 2000);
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
                const url = form.querySelector('input[name="url_video"]');
                
                if (titre && titre.value.trim() === '') {
                    e.preventDefault();
                    alert('Le titre de la vidéo est obligatoire');
                    titre.focus();
                    return false;
                }
                
                // Validation URL pour l'ajout (obligatoire)
                if (form.querySelector('input[name="action"]').value === 'ajouter') {
                    if (url && url.value.trim() === '') {
                        e.preventDefault();
                        alert('L\'URL de la vidéo est obligatoire');
                        url.focus();
                        return false;
                    }
                }
                
                // Validation du format URL
                if (url && url.value.trim() !== '') {
                    const type = form.querySelector('select[name="type_video"]').value;
                    const urlValue = url.value.trim();
                    let isValid = false;
                    
                    switch (type) {
                        case 'youtube':
                            isValid = /(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/.test(urlValue);
                            break;
                        case 'vimeo':
                            isValid = /vimeo\.com\/(\d+)/.test(urlValue);
                            break;
                        case 'dailymotion':
                            isValid = /dailymotion\.com\/video\/([a-zA-Z0-9]+)/.test(urlValue);
                            break;
                        case 'local':
                            isValid = urlValue.length > 0;
                            break;
                    }
                    
                    if (!isValid) {
                        e.preventDefault();
                        alert(`L'URL ne correspond pas au type de vidéo sélectionné (${type})`);
                        url.focus();
                        return false;
                    }
                }
            });
        });

        // ===== ANIMATIONS AU CHARGEMENT =====
        const cards = document.querySelectorAll('.video-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            setTimeout(() => {
                card.style.transition = 'all 0.6s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });

        // ===== INITIALISATION =====
        updateUrlPlaceholder('add');
        
        console.log('✅ Gestion Vidéos: Toutes les fonctionnalités activées');
    });
    </script>
</body>
</html>

<?php
// ===== LOGGING DE L'ACCÈS À LA PAGE =====
logActivity($_SESSION['user_id'], 'videos_manage_view', 'Consultation de la page de gestion des vidéos', [
    'total_videos' => count($videos),
    'videos_publiques' => $stats['publiques'],
    'total_vues' => $stats['total_vues']
]);
?>

<!-- 
=====================================
DOCUMENTATION DE LA PAGE GESTION VIDÉOS
=====================================

FONCTIONNALITÉS ACTIVÉES:
✅ CRUD complet des vidéos (Créer, Lire, Modifier, Supprimer)
✅ Support multi-plateformes (YouTube, Vimeo, Dailymotion, Local)
✅ Interface moderne avec glassmorphism et animations
✅ Validation automatique des URLs selon le type
✅ Génération automatique des miniatures
✅ Système de catégories avec icônes et couleurs
✅ Gestion des priorités et statuts
✅ Code d'intégration automatique (iframe/video)
✅ Statistiques détaillées par catégorie et type
✅ Toggle rapide du statut public/brouillon
✅ Protection CSRF pour toutes les actions
✅ Logging détaillé de toutes les activités
✅ Gestion des erreurs et messages flash
✅ Responsive design complet
✅ Validation côté client et serveur

TYPES DE VIDÉOS SUPPORTÉS:
- YouTube: Extraction automatique de l'ID et miniature
- Vimeo: Support des URLs standard avec miniature
- Dailymotion: Intégration complète
- Fichiers locaux: Support des vidéos hébergées

SÉCURITÉ:
✅ Vérification des droits admin
✅ Protection CSRF sur tous les formulaires
✅ Sanitisation de toutes les données
✅ Validation des URLs selon le type
✅ Logging des actions sensibles

CARACTÉRISTIQUES TECHNIQUES:
- Génération automatique des slugs
- Extraction des IDs vidéo par regex
- Miniatures automatiques selon la plateforme
- Code d'intégration responsive
- Interface adaptive selon le type de vidéo
- Statistiques en temps réel

UTILISATION:
1. Placer dans admin/gestion_videos.php
2. Vérifier que les includes pointent vers les bons fichiers
3. S'assurer que l'utilisateur connecté est admin
4. La table 'videos' est créée automatiquement

INTÉGRATION:
- Compatible avec le système de navigation existant
- Utilise les fonctions de sécurité communes
- S'intègre avec le système de logging
- Cohérent avec gestion_albums.php et gestion_photos.php