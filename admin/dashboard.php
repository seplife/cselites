<?php
// admin/dashboard.php - Page d'accueil de l'administration

// 1. Démarrer la session
session_start();

// 2. Inclure les fichiers nécessaires
// Utilisation de require_once pour éviter les erreurs si les fichiers sont déjà inclus
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

// 3. Vérification de l'authentification et des droits
requireAdmin(); // Utilisation de la fonction requireAdmin() de security.php

$pageTitle = 'Tableau de bord - Administration';

try {
    $pdo = getDatabase();
    
    // 4. Statistiques générales - Utilisation de requêtes préparées même pour les SELECT COUNT
    $stmtAlbums = $pdo->query("SELECT COUNT(*) FROM albums");
    $stmtPhotos = $pdo->query("SELECT COUNT(*) FROM photos WHERE statut = 'active'");
    $stmtArticles = $pdo->query("SELECT COUNT(*) FROM articles");
    $stmtAnnonces = $pdo->query("SELECT COUNT(*) FROM annonces WHERE statut = 'active'");
    $stmtUtilisateurs = $pdo->query("SELECT COUNT(*) FROM utilisateurs");
    
    $stats = [
        'albums' => $stmtAlbums->fetchColumn(),
        'photos' => $stmtPhotos->fetchColumn(),
        'articles' => $stmtArticles->fetchColumn(),
        'annonces' => $stmtAnnonces->fetchColumn(),
        'utilisateurs' => $stmtUtilisateurs->fetchColumn()
    ];
    
    // 5. Dernières activités - Requête plus optimisée
    // L'ajout de LIMIT sur chaque UNION ALL est redondant et peut causer des erreurs
    // La bonne approche est d'ordonner l'ensemble du résultat final.
    $dernieres_activites = $pdo->query("
        (SELECT 'album' as type, titre as nom, date_creation
         FROM albums)
        UNION ALL
        (SELECT 'article' as type, titre as nom, date_creation
         FROM articles)
        ORDER BY date_creation DESC
        LIMIT 10
    ")->fetchAll();
    
} catch (Exception $e) {
    error_log("Erreur dashboard admin : " . $e->getMessage());
    $stats = ['albums' => 0, 'photos' => 0, 'articles' => 0, 'annonces' => 0, 'utilisateurs' => 0];
    $dernieres_activites = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitizeInput($pageTitle, 'string') ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        .admin-card { transition: transform 0.2s, box-shadow 0.2s; }
        .admin-card:hover { transform: translateY(-2px); box-shadow: 0 8px 25px -5px rgba(0,0,0,0.1); }
    </style>
</head>
<body class="bg-gray-100">
    <?php include 'includes/admin_nav.php'; ?>

    <div class="flex">
        <div class="w-64 bg-white shadow-lg min-h-screen">
            <div class="p-4">
                <nav class="space-y-2">
                    <a href="dashboard.php" class="flex items-center px-4 py-2 text-purple-700 bg-purple-100 rounded-lg">
                        <i class="fas fa-tachometer-alt mr-3"></i>Tableau de bord
                    </a>
                    <a href="albums_manage.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                        <i class="fas fa-images mr-3"></i>Gestion Albums
                    </a>
                    <a href="photos_manage.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                        <i class="fas fa-camera mr-3"></i>Gestion Photos
                    </a>
                    <a href="articles_manage.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                        <i class="fas fa-newspaper mr-3"></i>Gestion Articles
                    </a>
                    <a href="annonces_manage.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                        <i class="fas fa-bullhorn mr-3"></i>Gestion Annonces
                    </a>
                    <a href="utilisateurs_manage.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                        <i class="fas fa-users mr-3"></i>Utilisateurs
                    </a>
                </nav>
            </div>
        </div>

        <div class="flex-1 p-8">
            <div class="mb-8">
                <h2 class="text-3xl font-bold text-gray-900">Tableau de bord</h2>
                <p class="text-gray-600">Vue d'ensemble de votre site web</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
                <div class="admin-card bg-white p-6 rounded-lg shadow-sm">
                    <div class="flex items-center">
                        <div class="p-3 bg-purple-100 rounded-lg">
                            <i class="fas fa-images text-purple-600 text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Albums</p>
                            <p class="text-2xl font-bold text-gray-900"><?= $stats['albums'] ?></p>
                        </div>
                    </div>
                </div>

                <div class="admin-card bg-white p-6 rounded-lg shadow-sm">
                    <div class="flex items-center">
                        <div class="p-3 bg-blue-100 rounded-lg">
                            <i class="fas fa-camera text-blue-600 text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Photos</p>
                            <p class="text-2xl font-bold text-gray-900"><?= $stats['photos'] ?></p>
                        </div>
                    </div>
                </div>

                <div class="admin-card bg-white p-6 rounded-lg shadow-sm">
                    <div class="flex items-center">
                        <div class="p-3 bg-green-100 rounded-lg">
                            <i class="fas fa-newspaper text-green-600 text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Articles</p>
                            <p class="text-2xl font-bold text-gray-900"><?= $stats['articles'] ?></p>
                        </div>
                    </div>
                </div>

                <div class="admin-card bg-white p-6 rounded-lg shadow-sm">
                    <div class="flex items-center">
                        <div class="p-3 bg-yellow-100 rounded-lg">
                            <i class="fas fa-bullhorn text-yellow-600 text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Annonces</p>
                            <p class="text-2xl font-bold text-gray-900"><?= $stats['annonces'] ?></p>
                        </div>
                    </div>
                </div>

                <div class="admin-card bg-white p-6 rounded-lg shadow-sm">
                    <div class="flex items-center">
                        <div class="p-3 bg-red-100 rounded-lg">
                            <i class="fas fa-users text-red-600 text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Utilisateurs</p>
                            <p class="text-2xl font-bold text-gray-900"><?= $stats['utilisateurs'] ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <div class="bg-white p-6 rounded-lg shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Actions rapides</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <a href="albums_manage.php?action=add" class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                            <i class="fas fa-plus-circle text-purple-600 text-2xl mb-2"></i>
                            <span class="text-sm font-medium">Nouvel album</span>
                        </a>
                        <a href="articles_manage.php?action=add" class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                            <i class="fas fa-pen text-green-600 text-2xl mb-2"></i>
                            <span class="text-sm font-medium">Nouvel article</span>
                        </a>
                        <a href="annonces_manage.php?action=add" class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                            <i class="fas fa-bullhorn text-yellow-600 text-2xl mb-2"></i>
                            <span class="text-sm font-medium">Nouvelle annonce</span>
                        </a>
                        <a href="photos_manage.php?action=upload" class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                            <i class="fas fa-upload text-blue-600 text-2xl mb-2"></i>
                            <span class="text-sm font-medium">Uploader photos</span>
                        </a>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-lg shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Dernières activités</h3>
                    <div class="space-y-3">
                        <?php foreach ($dernieres_activites as $activite): ?>
                        <div class="flex items-center p-3 bg-gray-50 rounded-lg">
                            <div class="p-2 bg-purple-100 rounded-lg mr-3">
                                <i class="fas fa-<?= $activite['type'] === 'album' ? 'images' : 'newspaper' ?> text-purple-600"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900"><?= sanitizeInput($activite['nom'], 'string') ?></p>
                                <p class="text-xs text-gray-500">
                                    <?= sanitizeInput($activite['type'] === 'album' ? 'Nouvel album' : 'Nouvel article', 'string') ?> - 
                                    <?= date('d/m/Y H:i', strtotime($activite['date_creation'])) ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animation des cartes
            const cards = document.querySelectorAll('.admin-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>