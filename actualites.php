<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Variables pour la page
$page = 'actualites';
$pageTitle = 'Actualités - Cours Secondaire Elites Divo';

try {
    $pdo = getDatabase();
    
    // Pagination
    $page_num = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limite = 6; // Articles par page
    $offset = ($page_num - 1) * $limite;
    
    // Catégorie filtrée
    $categorie_filter = isset($_GET['categorie']) ? sanitizeInput($_GET['categorie'], 'string') : '';
    
    // Construction de la requête avec filtres
    $where_clause = "WHERE a.statut = 'publie'";
    $params = [];
    
    if ($categorie_filter) {
        $where_clause .= " AND a.categorie = ?";
        $params[] = $categorie_filter;
    }
    
    // Récupération des actualités avec pagination
    $sql = "SELECT a.*, u.nom_complet as auteur_nom, 
                   DATE_FORMAT(a.date_publication, '%d/%m/%Y') as date_formatee,
                   DATE_FORMAT(a.date_publication, '%H:%i') as heure_formatee
            FROM actualites a
            LEFT JOIN utilisateurs u ON a.auteur_id = u.id
            $where_clause
            ORDER BY a.date_publication DESC, a.priorite DESC
            LIMIT $limite OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $actualites = $stmt->fetchAll();
    
    // Compter le total pour la pagination
    $count_sql = "SELECT COUNT(*) FROM actualites a $where_clause";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_articles = $count_stmt->fetchColumn();
    $total_pages = ceil($total_articles / $limite);
    
    // Récupération des catégories pour le filtre
    $stmt = $pdo->query("
        SELECT categorie, COUNT(*) as nb_articles 
        FROM actualites 
        WHERE statut = 'publie' 
        GROUP BY categorie 
        ORDER BY categorie
    ");
    $categories = $stmt->fetchAll();
    
    // Article à la une (le plus récent avec priorité haute)
    $stmt = $pdo->prepare("
        SELECT a.*, u.nom_complet as auteur_nom,
               DATE_FORMAT(a.date_publication, '%d/%m/%Y à %H:%i') as date_complete
        FROM actualites a
        LEFT JOIN utilisateurs u ON a.auteur_id = u.id
        WHERE a.statut = 'publie' AND a.priorite = 'haute'
        ORDER BY a.date_publication DESC
        LIMIT 1
    ");
    $stmt->execute();
    $article_une = $stmt->fetch();
    
} catch (Exception $e) {
    error_log("Erreur page actualités : " . $e->getMessage());
    $actualites = [];
    $categories = [];
    $article_une = null;
    $total_pages = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitizeInput($pageTitle, 'string') ?></title>
    <meta name="description" content="Suivez toutes les actualités du Cours Secondaire Elites Divo - Événements, annonces importantes et vie de l'établissement">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    
    <!-- Meta OpenGraph -->
    <meta property="og:title" content="<?= sanitizeInput($pageTitle, 'string') ?>">
    <meta property="og:description" content="Actualités et événements du Cours Secondaire Elites Divo">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] ?>">
</head>
<body class="font-inter bg-gray-50">
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-4">Actualités</h1>
                <p class="text-xl text-blue-100 max-w-3xl mx-auto">
                    Restez informé de toutes les actualités et événements de notre établissement
                </p>
            </div>
        </div>
    </section>

    <!-- Contenu principal -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Article à la une -->
        <?php if ($article_une): ?>
        <section class="mb-12">
            <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center">
                <i class="fas fa-star text-yellow-500 mr-2"></i>À la une
            </h2>
            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                <div class="md:flex">
                    <div class="md:w-1/2">
                        <?php if ($article_une['image_url']): ?>
                            <img src="<?= sanitizeInput($article_une['image_url'], 'string') ?>" 
                                 alt="<?= sanitizeInput($article_une['titre'], 'string') ?>" 
                                 class="w-full h-64 md:h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-64 md:h-full bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center">
                                <i class="fas fa-newspaper text-6xl text-white opacity-50"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="md:w-1/2 p-8">
                        <div class="flex items-center mb-4">
                            <span class="bg-red-100 text-red-800 text-xs font-semibold px-2.5 py-0.5 rounded">
                                <?= sanitizeInput(ucfirst($article_une['categorie']), 'string') ?>
                            </span>
                            <span class="text-gray-500 text-sm ml-4">
                                <i class="fas fa-calendar mr-1"></i>
                                <?= sanitizeInput($article_une['date_complete'], 'string') ?>
                            </span>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">
                            <?= sanitizeInput($article_une['titre'], 'string') ?>
                        </h3>
                        <p class="text-gray-600 mb-6 leading-relaxed">
                            <?= sanitizeInput(substr($article_une['contenu'], 0, 200), 'string') ?>...
                        </p>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-500">
                                Par <?= sanitizeInput($article_une['auteur_nom'] ?: 'Administration', 'string') ?>
                            </span>
                            <a href="article.php?id=<?= $article_une['id'] ?>" 
                               class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                Lire la suite
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Contenu principal -->
            <div class="lg:col-span-3">
                <!-- Filtres -->
                <div class="bg-white rounded-lg shadow-sm p-6 mb-8">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="font-medium text-gray-700">Filtrer par catégorie :</span>
                        <a href="actualites.php" 
                           class="px-4 py-2 rounded-lg transition-colors <?= empty($categorie_filter) ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                            Toutes
                        </a>
                        <?php foreach ($categories as $cat): ?>
                        <a href="actualites.php?categorie=<?= urlencode($cat['categorie']) ?>" 
                           class="px-4 py-2 rounded-lg transition-colors <?= $categorie_filter === $cat['categorie'] ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                            <?= sanitizeInput(ucfirst($cat['categorie']), 'string') ?> (<?= $cat['nb_articles'] ?>)
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Liste des actualités -->
                <?php if (!empty($actualites)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                    <?php foreach ($actualites as $article): ?>
                    <article class="bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition-shadow">
                        <?php if ($article['image_url']): ?>
                            <img src="<?= sanitizeInput($article['image_url'], 'string') ?>" 
                                 alt="<?= sanitizeInput($article['titre'], 'string') ?>" 
                                 class="w-full h-48 object-cover">
                        <?php else: ?>
                            <div class="w-full h-48 bg-gradient-to-br from-gray-200 to-gray-300 flex items-center justify-center">
                                <i class="fas fa-image text-4xl text-gray-400"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="p-6">
                            <div class="flex items-center mb-3">
                                <span class="bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded">
                                    <?= sanitizeInput(ucfirst($article['categorie']), 'string') ?>
                                </span>
                                <span class="text-gray-500 text-sm ml-auto">
                                    <i class="fas fa-calendar mr-1"></i>
                                    <?= sanitizeInput($article['date_formatee'], 'string') ?>
                                </span>
                            </div>
                            
                            <h3 class="text-xl font-semibold text-gray-900 mb-3 line-clamp-2">
                                <?= sanitizeInput($article['titre'], 'string') ?>
                            </h3>
                            
                            <p class="text-gray-600 mb-4 line-clamp-3">
                                <?= sanitizeInput(substr($article['contenu'], 0, 150), 'string') ?>...
                            </p>
                            
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-500">
                                    Par <?= sanitizeInput($article['auteur_nom'] ?: 'Administration', 'string') ?>
                                </span>
                                <a href="article.php?id=<?= $article['id'] ?>" 
                                   class="text-blue-600 hover:text-blue-800 font-medium text-sm">
                                    Lire plus <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav class="flex justify-center">
                    <div class="flex space-x-1">
                        <!-- Page précédente -->
                        <?php if ($page_num > 1): ?>
                        <a href="?page=<?= $page_num - 1 ?><?= $categorie_filter ? '&categorie=' . urlencode($categorie_filter) : '' ?>" 
                           class="px-3 py-2 text-gray-700 bg-white border border-gray-300 rounded-l-lg hover:bg-gray-50">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                        <?php endif; ?>
                        
                        <!-- Numéros de page -->
                        <?php for ($i = max(1, $page_num - 2); $i <= min($total_pages, $page_num + 2); $i++): ?>
                        <a href="?page=<?= $i ?><?= $categorie_filter ? '&categorie=' . urlencode($categorie_filter) : '' ?>" 
                           class="px-3 py-2 <?= $i === $page_num ? 'text-blue-600 bg-blue-50 border-blue-300' : 'text-gray-700 bg-white border-gray-300 hover:bg-gray-50' ?> border">
                            <?= $i ?>
                        </a>
                        <?php endfor; ?>
                        
                        <!-- Page suivante -->
                        <?php if ($page_num < $total_pages): ?>
                        <a href="?page=<?= $page_num + 1 ?><?= $categorie_filter ? '&categorie=' . urlencode($categorie_filter) : '' ?>" 
                           class="px-3 py-2 text-gray-700 bg-white border border-gray-300 rounded-r-lg hover:bg-gray-50">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </nav>
                <?php endif; ?>

                <?php else: ?>
                <!-- Aucune actualité -->
                <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                    <i class="fas fa-newspaper text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">Aucune actualité</h3>
                    <p class="text-gray-500">
                        <?= $categorie_filter ? 'Aucune actualité dans cette catégorie.' : 'Aucune actualité publiée pour le moment.' ?>
                    </p>
                    <?php if ($categorie_filter): ?>
                    <a href="actualites.php" class="mt-4 inline-block text-blue-600 hover:text-blue-800">
                        Voir toutes les actualités
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <!-- Recherche -->
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Rechercher</h3>
                    <form method="GET" action="actualites.php">
                        <div class="relative">
                            <input type="text" name="search" placeholder="Rechercher..." 
                                   value="<?= sanitizeInput($_GET['search'] ?? '', 'string') ?>"
                                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <button type="submit" class="w-full mt-3 bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            Rechercher
                        </button>
                    </form>
                </div>

                <!-- Archives -->
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Archives</h3>
                    <ul class="space-y-2">
                        <?php
                        // Récupération des archives par mois
                        try {
                            $stmt = $pdo->query("
                                SELECT 
                                    DATE_FORMAT(date_publication, '%Y-%m') as mois_annee,
                                    DATE_FORMAT(date_publication, '%M %Y') as mois_nom,
                                    COUNT(*) as nb_articles
                                FROM actualites 
                                WHERE statut = 'publie'
                                GROUP BY DATE_FORMAT(date_publication, '%Y-%m')
                                ORDER BY date_publication DESC
                                LIMIT 12
                            ");
                            $archives = $stmt->fetchAll();
                            
                            foreach ($archives as $archive):
                        ?>
                        <li>
                            <a href="actualites.php?archive=<?= $archive['mois_annee'] ?>" 
                               class="flex justify-between items-center text-gray-600 hover:text-blue-600 transition-colors">
                                <span><?= sanitizeInput($archive['mois_nom'], 'string') ?></span>
                                <span class="bg-gray-100 text-gray-600 text-xs px-2 py-1 rounded">
                                    <?= $archive['nb_articles'] ?>
                                </span>
                            </a>
                        </li>
                        <?php 
                            endforeach;
                        } catch (Exception $e) {
                            echo '<li class="text-gray-500 text-sm">Archives non disponibles</li>';
                        }
                        ?>
                    </ul>
                </div>

                <!-- Newsletter -->
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-sm p-6 text-white">
                    <h3 class="text-lg font-semibold mb-4">Newsletter</h3>
                    <p class="text-blue-100 text-sm mb-4">
                        Recevez nos actualités directement dans votre boîte mail
                    </p>
                    <form>
                        <input type="email" placeholder="Votre email..." 
                               class="w-full px-3 py-2 rounded-lg text-gray-900 mb-3 focus:outline-none focus:ring-2 focus:ring-white">
                        <button type="submit" 
                                class="w-full bg-white text-blue-600 py-2 rounded-lg hover:bg-gray-100 transition-colors font-medium">
                            S'abonner
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animation d'apparition des articles
            const articles = document.querySelectorAll('article');
            articles.forEach((article, index) => {
                article.style.opacity = '0';
                article.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    article.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                    article.style.opacity = '1';
                    article.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>