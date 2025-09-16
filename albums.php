<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Variables pour la page
$page = 'albums';
$pageTitle = 'Albums Photo - Cours Secondaire Elites Divo';

// Initialisation des variables pour éviter les "Undefined variable"
$albums = [];
$categories = [];
$annees = [];
$album_une = null;
$total_albums = 0;
$total_pages = 0;

try {
    $pdo = getDatabase();
    
    // Pagination
    $page_num = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limite = 12; // Albums par page
    $offset = ($page_num - 1) * $limite;
    
    // Filtrage par catégorie
    $categorie_filter = isset($_GET['categorie']) ? sanitizeInput($_GET['categorie'], 'string') : '';
    $annee_filter = isset($_GET['annee']) ? sanitizeInput($_GET['annee'], 'string') : '';
    
    // Construction de la requête avec filtres
    $where_conditions = ["a.statut = 'public'"];
    $params = [];
    
    if ($categorie_filter) {
        $where_conditions[] = "a.categorie = ?";
        $params[] = $categorie_filter;
    }
    
    if ($annee_filter) {
        $where_conditions[] = "YEAR(a.date_creation) = ?";
        $params[] = $annee_filter;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Récupération des albums avec pagination
    $sql = "SELECT a.*, u.nom_complet as auteur_nom,
                   (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id AND p.statut = 'active') as nb_photos,
                   (SELECT p.url FROM photos p WHERE p.album_id = a.id AND p.statut = 'active' AND p.photo_couverture = 1 LIMIT 1) as photo_couverture,
                   DATE_FORMAT(a.date_creation, '%d/%m/%Y') as date_formatee
            FROM albums a
            LEFT JOIN utilisateurs u ON a.auteur_id = u.id
            WHERE $where_clause
            ORDER BY a.date_creation DESC, a.priorite DESC
            LIMIT $limite OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $albums = $stmt->fetchAll();
    
    // Compter le total pour la pagination
    $count_sql = "SELECT COUNT(*) FROM albums a WHERE $where_clause";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_albums = $count_stmt->fetchColumn();
    $total_pages = ceil($total_albums / $limite);
    
    // Récupération des catégories pour le filtre
    $stmt = $pdo->query("
        SELECT categorie, COUNT(*) as nb_albums 
        FROM albums 
        WHERE statut = 'public' 
        GROUP BY categorie 
        ORDER BY categorie
    ");
    $categories = $stmt->fetchAll();
    
    // Récupération des années pour le filtre
    $stmt = $pdo->query("
        SELECT YEAR(date_creation) as annee, COUNT(*) as nb_albums 
        FROM albums 
        WHERE statut = 'public' 
        GROUP BY YEAR(date_creation) 
        ORDER BY YEAR(date_creation) DESC
    ");
    $annees = $stmt->fetchAll();
    
    // Album à la une (dernier ajouté avec priorité haute)
    $stmt = $pdo->prepare("
        SELECT a.*, u.nom_complet as auteur_nom,
               (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id AND p.statut = 'active') as nb_photos,
               (SELECT p.url FROM photos p WHERE p.album_id = a.id AND p.statut = 'active' AND p.photo_couverture = 1 LIMIT 1) as photo_couverture,
               DATE_FORMAT(a.date_creation, '%d/%m/%Y à %H:%i') as date_complete
        FROM albums a
        LEFT JOIN utilisateurs u ON a.auteur_id = u.id
        WHERE a.statut = 'public' AND a.priorite = 'haute'
        ORDER BY a.date_creation DESC
        LIMIT 1
    ");
    $stmt->execute();
    $album_une = $stmt->fetch();
    
} catch (Exception $e) {
    error_log("Erreur page albums : " . $e->getMessage());
    // Variables réinitialisées en cas d'erreur
    $albums = [];
    $categories = [];
    $annees = [];
    $album_une = null;
    $total_albums = 0;
    $total_pages = 0;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitizeInput($pageTitle, 'string') ?></title>
    <meta name="description" content="Découvrez les albums photo du Cours Secondaire Elites Divo - Événements, activités et moments forts de la vie scolaire">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    
    <!-- Lightbox CSS -->
    <style>
        .album-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .album-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .photo-overlay {
            background: linear-gradient(180deg, transparent 0%, rgba(0,0,0,0.7) 100%);
        }
    </style>
</head>
<body class="font-inter bg-gray-50">
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="bg-gradient-to-r from-purple-600 to-purple-800 text-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-4">Albums Photo</h1>
                <p class="text-xl text-purple-100 max-w-3xl mx-auto">
                    Revivez les moments forts et découvrez la richesse de la vie scolaire en images
                </p>
            </div>
        </div>
    </section>

    <!-- Contenu principal -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Album à la une -->
        <?php if ($album_une): ?>
        <section class="mb-12">
            <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center">
                <i class="fas fa-star text-yellow-500 mr-2"></i>Album à la une
            </h2>
            <div class="relative bg-white rounded-lg shadow-lg overflow-hidden">
                <div class="md:flex">
                    <div class="md:w-2/3 relative">
                        <img src="<?= $album_une['photo_couverture'] ?: 'assets/images/default-album.jpg' ?>" 
                             alt="<?= sanitizeInput($album_une['titre'], 'string') ?>" 
                             class="w-full h-64 md:h-80 object-cover">
                        <div class="absolute inset-0 photo-overlay"></div>
                        <div class="absolute bottom-4 left-4 right-4">
                            <span class="bg-purple-600 text-white text-sm px-3 py-1 rounded-full">
                                <?= $album_une['nb_photos'] ?> photo(s)
                            </span>
                        </div>
                    </div>
                    <div class="md:w-1/3 p-8">
                        <div class="flex items-center mb-4">
                            <span class="bg-purple-100 text-purple-800 text-xs font-semibold px-2.5 py-0.5 rounded">
                                <?= sanitizeInput(ucfirst($album_une['categorie']), 'string') ?>
                            </span>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">
                            <?= sanitizeInput($album_une['titre'], 'string') ?>
                        </h3>
                        <p class="text-gray-600 mb-6 leading-relaxed">
                            <?= sanitizeInput($album_une['description'], 'string') ?>
                        </p>
                        <div class="flex items-center justify-between">
                            <div class="text-sm text-gray-500">
                                <div class="flex items-center mb-1">
                                    <i class="fas fa-calendar mr-2"></i>
                                    <?= sanitizeInput($album_une['date_complete'], 'string') ?>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-user mr-2"></i>
                                    Par <?= sanitizeInput($album_une['auteur_nom'] ?: 'Administration', 'string') ?>
                                </div>
                            </div>
                            <a href="galerie.php?album=<?= $album_une['id'] ?>" 
                               class="bg-purple-600 text-white px-6 py-2 rounded-lg hover:bg-purple-700 transition-colors">
                                <i class="fas fa-images mr-2"></i>Voir les photos
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Filtres -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Filtrer les albums</h3>
                    
                    <!-- Filtre par catégorie -->
                    <div class="mb-6">
                        <h4 class="font-medium text-gray-700 mb-3">Par catégorie</h4>
                        <div class="space-y-2">
                            <a href="admin/dashboard.php<?= $annee_filter ? '?annee=' . urlencode($annee_filter) : '' ?>" 
                               class="block px-3 py-2 rounded-lg transition-colors <?= empty($categorie_filter) ? 'bg-purple-100 text-purple-700' : 'text-gray-600 hover:bg-gray-100' ?>">
                                Toutes les catégories
                            </a>
                            <?php foreach ($categories as $cat): ?>
                            <a href="albums.php?categorie=<?= urlencode($cat['categorie']) ?><?= $annee_filter ? '&annee=' . urlencode($annee_filter) : '' ?>" 
                               class="block px-3 py-2 rounded-lg transition-colors <?= $categorie_filter === $cat['categorie'] ? 'bg-purple-100 text-purple-700' : 'text-gray-600 hover:bg-gray-100' ?>">
                                <?= sanitizeInput(ucfirst($cat['categorie']), 'string') ?>
                                <span class="text-xs bg-gray-200 text-gray-600 px-2 py-1 rounded-full ml-2">
                                    <?= $cat['nb_albums'] ?>
                                </span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Filtre par année -->
                    <div>
                        <h4 class="font-medium text-gray-700 mb-3">Par année</h4>
                        <div class="space-y-2">
                            <a href="albums.php<?= $categorie_filter ? '?categorie=' . urlencode($categorie_filter) : '' ?>" 
                               class="block px-3 py-2 rounded-lg transition-colors <?= empty($annee_filter) ? 'bg-purple-100 text-purple-700' : 'text-gray-600 hover:bg-gray-100' ?>">
                                Toutes les années
                            </a>
                            <?php foreach ($annees as $annee): ?>
                            <a href="albums.php?annee=<?= $annee['annee'] ?><?= $categorie_filter ? '&categorie=' . urlencode($categorie_filter) : '' ?>" 
                               class="block px-3 py-2 rounded-lg transition-colors <?= $annee_filter === (string)$annee['annee'] ? 'bg-purple-100 text-purple-700' : 'text-gray-600 hover:bg-gray-100' ?>">
                                <?= $annee['annee'] ?>
                                <span class="text-xs bg-gray-200 text-gray-600 px-2 py-1 rounded-full ml-2">
                                    <?= $annee['nb_albums'] ?>
                                </span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Statistiques -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Statistiques</h3>
                    <div class="space-y-4">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Total albums</span>
                            <span class="font-semibold"><?= count($albums) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Cette année</span>
                            <span class="font-semibold">
                                <?php
                                $albums_annee_courante = 0;
                                foreach ($annees as $annee) {
                                    if ($annee['annee'] == date('Y')) {
                                        $albums_annee_courante = $annee['nb_albums'];
                                        break;
                                    }
                                }
                                echo $albums_annee_courante;
                                ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Catégories</span>
                            <span class="font-semibold"><?= count($categories) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Liste des albums -->
            <div class="lg:col-span-3">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-gray-900">
                        <?php if ($categorie_filter || $annee_filter): ?>
                            Albums filtrés
                            <?php if ($categorie_filter): ?>
                                <span class="text-purple-600">- <?= sanitizeInput(ucfirst($categorie_filter), 'string') ?></span>
                            <?php endif; ?>
                            <?php if ($annee_filter): ?>
                                <span class="text-purple-600">- <?= $annee_filter ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            Tous les albums
                        <?php endif; ?>
                    </h2>
                    <span class="text-gray-500"><?= $total_albums ?> album(s)</span>
                </div>

                <?php if (!empty($albums)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 mb-8">
                    <?php foreach ($albums as $album): ?>
                    <div class="album-card bg-white rounded-lg shadow-sm overflow-hidden">
                        <div class="relative">
                            <img src="<?= $album['photo_couverture'] ?: 'assets/images/default-album.jpg' ?>" 
                                 alt="<?= sanitizeInput($album['titre'], 'string') ?>" 
                                 class="w-full h-48 object-cover">
                            <div class="absolute inset-0 photo-overlay"></div>
                            <div class="absolute top-4 right-4">
                                <span class="bg-black bg-opacity-50 text-white text-sm px-2 py-1 rounded">
                                    <?= $album['nb_photos'] ?> photos
                                </span>
                            </div>
                            <div class="absolute bottom-4 left-4">
                                <span class="bg-purple-600 text-white text-xs px-2 py-1 rounded">
                                    <?= sanitizeInput(ucfirst($album['categorie']), 'string') ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-2 line-clamp-2">
                                <?= sanitizeInput($album['titre'], 'string') ?>
                            </h3>
                            
                            <p class="text-gray-600 text-sm mb-4 line-clamp-2">
                                <?= sanitizeInput($album['description'], 'string') ?>
                            </p>
                            
                            <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                                <div class="flex items-center">
                                    <i class="fas fa-calendar mr-1"></i>
                                    <?= sanitizeInput($album['date_formatee'], 'string') ?>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-user mr-1"></i>
                                    <?= sanitizeInput($album['auteur_nom'] ?: 'Admin', 'string') ?>
                                </div>
                            </div>
                            
                            <a href="galerie.php?album=<?= $album['id'] ?>" 
                               class="block w-full bg-purple-600 text-white text-center py-2 rounded-lg hover:bg-purple-700 transition-colors">
                                <i class="fas fa-images mr-2"></i>Voir les photos
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav class="flex justify-center">
                    <div class="flex space-x-1">
                        <?php
                        $base_url = 'albums.php?';
                        $url_params = [];
                        if ($categorie_filter) $url_params[] = 'categorie=' . urlencode($categorie_filter);
                        if ($annee_filter) $url_params[] = 'annee=' . urlencode($annee_filter);
                        $base_url .= implode('&', $url_params);
                        $base_url .= $url_params ? '&' : '';
                        ?>
                        
                        <!-- Page précédente -->
                        <?php if ($page_num > 1): ?>
                        <a href="<?= $base_url ?>page=<?= $page_num - 1 ?>" 
                           class="px-3 py-2 text-gray-700 bg-white border border-gray-300 rounded-l-lg hover:bg-gray-50">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                        <?php endif; ?>
                        
                        <!-- Numéros de page -->
                        <?php for ($i = max(1, $page_num - 2); $i <= min($total_pages, $page_num + 2); $i++): ?>
                        <a href="<?= $base_url ?>page=<?= $i ?>" 
                           class="px-3 py-2 <?= $i === $page_num ? 'text-purple-600 bg-purple-50 border-purple-300' : 'text-gray-700 bg-white border-gray-300 hover:bg-gray-50' ?> border">
                            <?= $i ?>
                        </a>
                        <?php endfor; ?>
                        
                        <!-- Page suivante -->
                        <?php if ($page_num < $total_pages): ?>
                        <a href="<?= $base_url ?>page=<?= $page_num + 1 ?>" 
                           class="px-3 py-2 text-gray-700 bg-white border border-gray-300 rounded-r-lg hover:bg-gray-50">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </nav>
                <?php endif; ?>

                <?php else: ?>
                <!-- Aucun album -->
                <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                    <i class="fas fa-images text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">Aucun album trouvé</h3>
                    <p class="text-gray-500 mb-4">
                        <?php if ($categorie_filter || $annee_filter): ?>
                            Aucun album ne correspond à vos critères de recherche.
                        <?php else: ?>
                            Aucun album photo n'est disponible pour le moment.
                        <?php endif; ?>
                    </p>
                    <?php if ($categorie_filter || $annee_filter): ?>
                    <a href="albums.php" class="text-purple-600 hover:text-purple-800 font-medium">
                        Voir tous les albums
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animation d'apparition des albums
            const albumCards = document.querySelectorAll('.album-card');
            
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver(function(entries) {
                entries.forEach((entry, index) => {
                    if (entry.isIntersecting) {
                        setTimeout(() => {
                            entry.target.style.opacity = '1';
                            entry.target.style.transform = 'translateY(0)';
                        }, index * 100);
                    }
                });
            }, observerOptions);

            albumCards.forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(card);
            });

            // Effet hover amélioré
            albumCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        });
    </script>
</body>
</html>