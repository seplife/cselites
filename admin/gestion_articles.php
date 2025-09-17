<?php
// =====================================
// gestion_articles.php - Gestion des Articles - Version Corrigée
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
$page = 'gestion-articles';
$pageTitle = 'Gestion des Articles - Administration CSED';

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
                    $contenu = $_POST['contenu'] ?? ''; // HTML riche - pas de sanitisation
                    $resume = securiser($_POST['resume'] ?? '');
                    $categorie = securiser($_POST['categorie'] ?? 'actualites');
                    $statut = securiser($_POST['statut'] ?? 'brouillon');
                    $meta_description = securiser($_POST['meta_description'] ?? '');
                    
                    if (empty($titre) || empty($contenu)) {
                        throw new Exception("Le titre et le contenu sont obligatoires");
                    }
                    
                    // Générer un slug unique
        
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE slug = ?");
                    $stmt->execute([$slug]);
                    if ($stmt->fetchColumn() > 0) {
                        $slug .= '-' . time();
                    }
                    
                    // Gestion de l'image
                    $image_url = '';
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = __DIR__ . '/../uploads/articles/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        // Vérifications de sécurité
                        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                        $file_type = mime_content_type($_FILES['image']['tmp_name']);
                        
                        if (!in_array($file_type, $allowed_types)) {
                            throw new Exception("Type de fichier non autorisé");
                        }
                        
                        if ($_FILES['image']['size'] > 5 * 1024 * 1024) { // 5MB max
                            throw new Exception("Fichier trop volumineux (max 5MB)");
                        }
                        
                        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        $new_filename = uniqid('article_', true) . '.' . $file_extension;
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                            $image_url = 'uploads/articles/' . $new_filename;
                        }
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO articles (titre, slug, contenu, resume, categorie, statut, meta_description, image_url, auteur_id, date_creation, date_modification) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                    ");
                    $stmt->execute([$titre, $slug, $contenu, $resume, $categorie, $statut, $meta_description, $image_url, $_SESSION['user_id']]);
                    
                    $article_id = $pdo->lastInsertId();
                    
                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'article_create', "Création de l'article: $titre", [
                        'article_id' => $article_id,
                        'categorie' => $categorie,
                        'statut' => $statut
                    ]);
                    
                    addMessage("Article créé avec succès", 'success');
                    break;
                    
                case 'modifier':
                    $article_id = intval($_POST['article_id'] ?? 0);
                    $titre = securiser($_POST['titre'] ?? '');
                    $contenu = $_POST['contenu'] ?? '';
                    $resume = securiser($_POST['resume'] ?? '');
                    $categorie = securiser($_POST['categorie'] ?? 'actualites');
                    $statut = securiser($_POST['statut'] ?? 'brouillon');
                    $meta_description = securiser($_POST['meta_description'] ?? '');
                    
                    if (empty($titre) || empty($contenu)) {
                        throw new Exception("Le titre et le contenu sont obligatoires");
                    }

                    if ($article_id <= 0) {
                        throw new Exception("ID article invalide");
                    }
                    
                    // Vérifier que l'article existe
                    $stmt = $pdo->prepare("SELECT titre, image_url FROM articles WHERE id = ?");
                    $stmt->execute([$article_id]);
                    $old_article = $stmt->fetch();
                    
                    if (!$old_article) {
                        throw new Exception("Article non trouvé");
                    }

                    // Générer un nouveau slug si le titre a changé
            
                    if ($old_article['titre'] !== $titre) {
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE slug = ? AND id != ?");
                        $stmt->execute([$slug, $article_id]);
                        if ($stmt->fetchColumn() > 0) {
                            $slug .= '-' . time();
                        }
                    }
                    
                    // Gestion de l'image
                    $image_update = '';
                    $image_params = [];
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = __DIR__ . '/../uploads/articles/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        // Vérifications de sécurité
                        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                        $file_type = mime_content_type($_FILES['image']['tmp_name']);
                        
                        if (!in_array($file_type, $allowed_types)) {
                            throw new Exception("Type de fichier non autorisé");
                        }
                        
                        if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                            throw new Exception("Fichier trop volumineux (max 5MB)");
                        }
                        
                        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        $new_filename = uniqid('article_', true) . '.' . $file_extension;
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                            // Supprimer l'ancienne image
                            if ($old_article['image_url']) {
                                $old_file_path = __DIR__ . '/../' . $old_article['image_url'];
                                if (file_exists($old_file_path)) {
                                    unlink($old_file_path);
                                }
                            }
                            
                            $image_update = ', image_url = ?';
                            $image_params[] = 'uploads/articles/' . $new_filename;
                        }
                    }
                    
                    $sql = "UPDATE articles SET titre = ?, slug = ?, contenu = ?, resume = ?, categorie = ?, statut = ?, meta_description = ?, date_modification = NOW() {$image_update} WHERE id = ?";
                    $params = array_merge([$titre, $slug, $contenu, $resume, $categorie, $statut, $meta_description], $image_params, [$article_id]);
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    
                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'article_update', "Modification de l'article: $titre", [
                        'article_id' => $article_id,
                        'old_title' => $old_article['titre'],
                        'new_title' => $titre
                    ]);
                    
                    addMessage("Article modifié avec succès", 'success');
                    break;
                    
                case 'supprimer':
                    $article_id = intval($_POST['article_id'] ?? 0);

                    if ($article_id <= 0) {
                        throw new Exception("ID article invalide");
                    }
                    
                    // Récupérer l'image pour la supprimer
                    $stmt = $pdo->prepare("SELECT titre, image_url FROM articles WHERE id = ?");
                    $stmt->execute([$article_id]);
                    $article = $stmt->fetch();
                    
                    if (!$article) {
                        throw new Exception("Article non trouvé");
                    }

                    // Supprimer l'image du serveur
                    if ($article['image_url']) {
                        $file_path = __DIR__ . '/../' . $article['image_url'];
                        if (file_exists($file_path)) {
                            unlink($file_path);
                        }
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
                    $stmt->execute([$article_id]);
                    
                    // Logger l'action
                    logActivity($_SESSION['user_id'], 'article_delete', "Suppression de l'article: {$article['titre']}", [
                        'article_id' => $article_id
                    ]);
                    
                    addMessage("Article supprimé avec succès", 'success');
                    break;

                case 'toggle_statut':
                    $article_id = intval($_POST['article_id'] ?? 0);
                    
                    if ($article_id <= 0) {
                        throw new Exception("ID article invalide");
                    }

                    // Récupérer le statut actuel
                    $stmt = $pdo->prepare("SELECT statut, titre FROM articles WHERE id = ?");
                    $stmt->execute([$article_id]);
                    $article = $stmt->fetch();
                    
                    if (!$article) {
                        throw new Exception("Article non trouvé");
                    }

                    $nouveau_statut = ($article['statut'] === 'publie') ? 'brouillon' : 'publie';
                    
                    $stmt = $pdo->prepare("UPDATE articles SET statut = ?, date_modification = NOW() WHERE id = ?");
                    $stmt->execute([$nouveau_statut, $article_id]);

                    logActivity($_SESSION['user_id'], 'article_toggle_status', "Changement de statut de l'article: {$article['titre']}", [
                        'article_id' => $article_id,
                        'old_status' => $article['statut'],
                        'new_status' => $nouveau_statut
                    ]);

                    addMessage("Statut de l'article modifié avec succès", 'success');
                    break;

                default:
                    throw new Exception("Action non reconnue");
            }
        }
    } catch (Exception $e) {
        error_log("Erreur gestion articles: " . $e->getMessage());
        addMessage($e->getMessage(), 'error');
    }
    
    // Redirection pour éviter la resoumission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Récupération des articles avec création automatique de la table
try {
    $pdo = getDatabase();
    
    // Créer la table articles si elle n'existe pas
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS articles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            titre VARCHAR(255) NOT NULL,
            slug VARCHAR(255) UNIQUE NOT NULL,
            contenu LONGTEXT NOT NULL,
            resume TEXT,
            categorie ENUM('actualites', 'pedagogie', 'vie-scolaire', 'sports', 'culture', 'evenements', 'administration') DEFAULT 'actualites',
            statut ENUM('brouillon', 'publie', 'archive') DEFAULT 'brouillon',
            meta_description TEXT,
            image_url VARCHAR(500),
            auteur_id INT,
            vues INT DEFAULT 0,
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_statut (statut),
            INDEX idx_categorie (categorie),
            INDEX idx_auteur (auteur_id),
            INDEX idx_slug (slug),
            INDEX idx_date_creation (date_creation)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Requête pour récupérer les articles
    $stmt = $pdo->query("
        SELECT 
            a.*, 
            CONCAT(u.prenoms, ' ', u.nom) as auteur_nom,
            DATE_FORMAT(a.date_creation, '%d/%m/%Y à %H:%i') as date_formatee,
            DATE_FORMAT(a.date_modification, '%d/%m/%Y à %H:%i') as date_modif_formatee
        FROM articles a
        LEFT JOIN utilisateurs u ON a.auteur_id = u.id
        ORDER BY a.date_modification DESC, a.date_creation DESC
    ");
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques
    $stats = [
        'total' => count($articles),
        'publies' => count(array_filter($articles, fn($a) => $a['statut'] === 'publie')),
        'brouillons' => count(array_filter($articles, fn($a) => $a['statut'] === 'brouillon')),
        'archives' => count(array_filter($articles, fn($a) => $a['statut'] === 'archive')),
        'ce_mois' => count(array_filter($articles, fn($a) => date('Y-m', strtotime($a['date_creation'])) === date('Y-m'))),
        'par_categorie' => []
    ];

    // Statistiques par catégorie
    foreach ($articles as $article) {
        $cat = $article['categorie'];
        if (!isset($stats['par_categorie'][$cat])) {
            $stats['par_categorie'][$cat] = 0;
        }
        $stats['par_categorie'][$cat]++;
    }
    
} catch (Exception $e) {
    error_log("Erreur récupération articles : " . $e->getMessage());
    addMessage("Erreur lors du chargement des articles", 'error');
    $articles = [];
    $stats = ['total' => 0, 'publies' => 0, 'brouillons' => 0, 'archives' => 0, 'ce_mois' => 0, 'par_categorie' => []];
}

// Configuration des catégories
$categories = [
    'actualites' => ['label' => 'Actualités', 'icon' => 'fa-newspaper', 'color' => 'blue'],
    'pedagogie' => ['label' => 'Pédagogie', 'icon' => 'fa-graduation-cap', 'color' => 'green'],
    'vie-scolaire' => ['label' => 'Vie scolaire', 'icon' => 'fa-school', 'color' => 'purple'],
    'sports' => ['label' => 'Sports', 'icon' => 'fa-futbol', 'color' => 'orange'],
    'culture' => ['label' => 'Culture', 'icon' => 'fa-palette', 'color' => 'pink'],
    'evenements' => ['label' => 'Événements', 'icon' => 'fa-calendar-alt', 'color' => 'indigo'],
    'administration' => ['label' => 'Administration', 'icon' => 'fa-cog', 'color' => 'gray']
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
        
        .article-card {
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        
        .article-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px -10px rgba(0,0,0,0.1);
        }
        
        .animate-fade-in {
            animation: fadeIn 0.6s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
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
                    <h1 class="text-4xl font-bold text-gray-900 mb-2">Gestion des Articles</h1>
                    <p class="text-gray-600">Créez, modifiez et gérez vos articles de blog et actualités</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="../blog.php" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition-colors inline-flex items-center justify-center">
                        <i class="fas fa-eye mr-2"></i>Voir le blog public
                    </a>
                    <button onclick="openModal('modalAjouter')" class="bg-gradient-to-r from-purple-600 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-purple-700 hover:to-blue-700 transition-all transform hover:scale-105 shadow-lg">
                        <i class="fas fa-plus mr-2"></i>Nouvel Article
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
            <div class="glass-effect rounded-2xl shadow-xl p-6 article-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-file-alt text-white text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total</p>
                        <p class="text-3xl font-bold text-gray-900"><?= $stats['total'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 article-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-green-500 to-green-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-eye text-white text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Publiés</p>
                        <p class="text-3xl font-bold text-gray-900"><?= $stats['publies'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 article-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-edit text-white text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Brouillons</p>
                        <p class="text-3xl font-bold text-gray-900"><?= $stats['brouillons'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 article-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-calendar text-white text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Ce mois</p>
                        <p class="text-3xl font-bold text-gray-900"><?= $stats['ce_mois'] ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-effect rounded-2xl shadow-xl p-6 article-card">
                <div class="flex items-center">
                    <div class="p-3 bg-gradient-to-r from-gray-500 to-gray-600 rounded-xl shadow-lg mr-4">
                        <i class="fas fa-archive text-white text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-600">Archivés</p>
                        <p class="text-3xl font-bold text-gray-900"><?= $stats['archives'] ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Répartition par catégorie -->
        <?php if (!empty($stats['par_categorie'])): ?>
            <div class="glass-effect rounded-2xl shadow-xl p-6 mb-8">
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Répartition par catégorie</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
                    <?php foreach ($categories as $cat_key => $cat_info): ?>
                        <div class="text-center p-3 bg-<?= $cat_info['color'] ?>-50 rounded-lg border border-<?= $cat_info['color'] ?>-200">
                            <i class="fas <?= $cat_info['icon'] ?> text-<?= $cat_info['color'] ?>-600 text-xl mb-2"></i>
                            <p class="text-sm font-medium text-gray-700"><?= $cat_info['label'] ?></p>
                            <p class="text-lg font-bold text-<?= $cat_info['color'] ?>-600"><?= $stats['par_categorie'][$cat_key] ?? 0 ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Liste des articles -->
        <div class="glass-effect rounded-2xl shadow-xl overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-semibold text-gray-900">Articles créés</h3>
                    <div class="text-sm text-gray-500">
                        <?= count($articles) ?> article<?= count($articles) > 1 ? 's' : '' ?>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($articles)): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Article</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Catégorie</th>
                            <th class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Auteur</th>
                            <th class="px-6 py-4 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Vues</th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-4 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    // ... (code précédent)

                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($articles as $article): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <?php if ($article['image_url']): ?>
                                        <img src="../<?= securiser($article['image_url']) ?>" 
                                             alt="Image article" class="h-16 w-16 rounded-lg object-cover mr-4 shadow-sm">
                                    <?php else: ?>
                                        <div class="h-16 w-16 rounded-lg bg-gradient-to-br from-purple-100 to-blue-100 flex items-center justify-center mr-4">
                                            <i class="fas fa-image text-purple-500 text-xl"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="flex-1">
                                        <div class="text-sm font-bold text-gray-900 line-clamp-1">
                                            <?= securiser($article['titre']) ?>
                                        </div>
                                        <?php if ($article['resume']): ?>
                                            <div class="text-sm text-gray-500 mt-1 line-clamp-2">
                                                <?= securiser($article['resume']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-<?= $categories[$article['categorie']]['color'] ?>-100 text-<?= $categories[$article['categorie']]['color'] ?>-800">
                                    <i class="fas <?= $categories[$article['categorie']]['icon'] ?> mr-1"></i>
                                    <?= securiser($categories[$article['categorie']]['label']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <?php if ($article['statut'] === 'publie'): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i> Publié
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-pen-alt mr-1"></i> Brouillon
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= securiser($article['auteur_nom'] ?? 'Inconnu') ?>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap text-sm text-gray-500">
                                <?= securiser($article['vues']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                Créé le <?= securiser($article['date_formatee']) ?><br>
                                <span class="text-xs text-gray-400">Modifié le <?= securiser($article['date_modif_formatee']) ?></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                                                        <button onclick="openModal('modalModifier', <?= htmlspecialchars(json_encode($article)) ?>)" 
                                            class="text-blue-600 hover:text-blue-900 transition-colors p-2 rounded-full hover:bg-blue-100" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>

                                                                        <form action="<?= securiser($_SERVER['PHP_SELF']) ?>" method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir changer le statut de cet article ?')" class="inline-block">
                                        <input type="hidden" name="action" value="toggle_statut">
                                        <input type="hidden" name="article_id" value="<?= securiser($article['id']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= securiser($_SESSION['csrf_token']) ?>">
                                        <button type="submit" class="p-2 rounded-full transition-colors <?= ($article['statut'] === 'publie') ? 'text-yellow-600 hover:text-yellow-900 hover:bg-yellow-100' : 'text-green-600 hover:text-green-900 hover:bg-green-100' ?>" 
                                                title="<?= ($article['statut'] === 'publie') ? 'Passer en brouillon' : 'Publier' ?>">
                                            <i class="fas fa-<?= ($article['statut'] === 'publie') ? 'eye-slash' : 'paper-plane' ?>"></i>
                                        </button>
                                    </form>

                                                                        <form action="<?= securiser($_SERVER['PHP_SELF']) ?>" method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet article ? Cette action est irréversible.')" class="inline-block">
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="article_id" value="<?= securiser($article['id']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= securiser($_SESSION['csrf_token']) ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-900 transition-colors p-2 rounded-full hover:bg-red-100" title="Supprimer">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="p-6 text-center text-gray-500">
                <i class="fas fa-box-open fa-3x mb-4 text-gray-300"></i>
                <p>Aucun article trouvé. Commencez par en créer un !</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modals -->
    <div id="modalAjouter" class="modal fixed inset-0 flex items-center justify-center p-4 bg-gray-900 bg-opacity-50 z-50 animate-fade-in">
        <div class="glass-effect rounded-2xl shadow-2xl w-full max-w-3xl p-8 transform scale-95 transition-transform duration-300">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-800">Ajouter un article</h3>
                <button onclick="closeModal('modalAjouter')" class="text-gray-500 hover:text-gray-800 transition-colors">
                    <i class="fas fa-times fa-lg"></i>
                </button>
            </div>
            <form action="<?= securiser($_SERVER['PHP_SELF']) ?>" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="ajouter">
                <input type="hidden" name="csrf_token" value="<?= securiser($_SESSION['csrf_token']) ?>">
                <div>
                    <label for="titre_add" class="block text-sm font-medium text-gray-700">Titre</label>
                    <input type="text" id="titre_add" name="titre" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label for="resume_add" class="block text-sm font-medium text-gray-700">Résumé</label>
                    <textarea id="resume_add" name="resume" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                </div>
                <div>
                    <label for="contenu_add" class="block text-sm font-medium text-gray-700">Contenu</label>
                    <textarea id="contenu_add" name="contenu"></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="categorie_add" class="block text-sm font-medium text-gray-700">Catégorie</label>
                        <select id="categorie_add" name="categorie" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <?php foreach ($categories as $key => $info): ?>
                                <option value="<?= securiser($key) ?>"><?= securiser($info['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="statut_add" class="block text-sm font-medium text-gray-700">Statut</label>
                        <select id="statut_add" name="statut" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="brouillon">Brouillon</option>
                            <option value="publie">Publié</option>
                            <option value="archive">Archivé</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="image_add" class="block text-sm font-medium text-gray-700">Image</label>
                    <input type="file" id="image_add" name="image" accept="image/*" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100">
                </div>
                <div>
                    <label for="meta_description_add" class="block text-sm font-medium text-gray-700">Méta-description</label>
                    <input type="text" id="meta_description_add" name="meta_description" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" onclick="closeModal('modalAjouter')" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-colors">Annuler</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors transform hover:scale-105">Ajouter l'article</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalModifier" class="modal fixed inset-0 flex items-center justify-center p-4 bg-gray-900 bg-opacity-50 z-50 animate-fade-in">
        <div class="glass-effect rounded-2xl shadow-2xl w-full max-w-3xl p-8 transform scale-95 transition-transform duration-300">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-800">Modifier l'article</h3>
                <button onclick="closeModal('modalModifier')" class="text-gray-500 hover:text-gray-800 transition-colors">
                    <i class="fas fa-times fa-lg"></i>
                </button>
            </div>
            <form id="formModifier" action="<?= securiser($_SERVER['PHP_SELF']) ?>" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="modifier">
                <input type="hidden" id="article_id_edit" name="article_id">
                <input type="hidden" name="csrf_token" value="<?= securiser($_SESSION['csrf_token']) ?>">
                <div>
                    <label for="titre_edit" class="block text-sm font-medium text-gray-700">Titre</label>
                    <input type="text" id="titre_edit" name="titre" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label for="resume_edit" class="block text-sm font-medium text-gray-700">Résumé</label>
                    <textarea id="resume_edit" name="resume" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                </div>
                <div>
                    <label for="contenu_edit" class="block text-sm font-medium text-gray-700">Contenu</label>
                    <textarea id="contenu_edit" name="contenu"></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="categorie_edit" class="block text-sm font-medium text-gray-700">Catégorie</label>
                        <select id="categorie_edit" name="categorie" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <?php foreach ($categories as $key => $info): ?>
                                <option value="<?= securiser($key) ?>"><?= securiser($info['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="statut_edit" class="block text-sm font-medium text-gray-700">Statut</label>
                        <select id="statut_edit" name="statut" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="brouillon">Brouillon</option>
                            <option value="publie">Publié</option>
                            <option value="archive">Archivé</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="image_edit" class="block text-sm font-medium text-gray-700">Image</label>
                    <input type="file" id="image_edit" name="image" accept="image/*" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100">
                    <div id="image_preview_edit" class="mt-2 text-sm text-gray-600"></div>
                </div>
                <div>
                    <label for="meta_description_edit" class="block text-sm font-medium text-gray-700">Méta-description</label>
                    <input type="text" id="meta_description_edit" name="meta_description" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" onclick="closeModal('modalModifier')" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-colors">Annuler</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors transform hover:scale-105">Modifier l'article</button>
                </div>
            </form>
        </div>
    </div>

<script>
    // TinyMCE
    tinymce.init({
        selector: '#contenu_add, #contenu_edit',
        plugins: 'advlist autolink lists link image charmap print preview anchor code',
        toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | image | code',
        height: 400,
        content_style: 'body { font-family:Inter,sans-serif; font-size:16px }',
        language: 'fr_FR'
    });

    function openModal(modalId, data = null) {
        const modal = document.getElementById(modalId);
        modal.classList.add('active');
        
        if (modalId === 'modalModifier' && data) {
            document.getElementById('article_id_edit').value = data.id;
            document.getElementById('titre_edit').value = data.titre;
            document.getElementById('resume_edit').value = data.resume || '';
            document.getElementById('categorie_edit').value = data.categorie;
            document.getElementById('statut_edit').value = data.statut;
            document.getElementById('meta_description_edit').value = data.meta_description || '';
            
            // Initialisation de TinyMCE pour l'édition
            tinymce.get('contenu_edit').setContent(data.contenu);

            // Afficher la prévisualisation de l'image existante
            const imagePreview = document.getElementById('image_preview_edit');
            imagePreview.innerHTML = '';
            if (data.image_url) {
                const img = document.createElement('img');
                img.src = '../' + data.image_url;
                img.alt = 'Image actuelle';
                img.className = 'w-32 h-32 object-cover rounded-lg shadow-md mt-2';
                imagePreview.appendChild(img);
                imagePreview.innerHTML += '<p class="text-xs text-gray-400 mt-1">Image actuelle</p>';
            }
        }
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.remove('active');
        // Réinitialiser les champs du formulaire après la fermeture
        const form = modal.querySelector('form');
        if (form) {
            form.reset();
        }
    }

    // Fermer les modaux si on clique à l'extérieur
    window.onclick = function(event) {
        const modals = document.querySelectorAll('.modal.active');
        modals.forEach(modal => {
            if (event.target === modal) {
                closeModal(modal.id);
            }
        });
    }

</script>

<?php include '../includes/footer.php'; ?>

</body>
</html>