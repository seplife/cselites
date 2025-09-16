<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Variables pour la page
$page = 'galerie';
$pageTitle = 'Galerie Photo - Cours Secondaire Elites Divo';

// ID de l'album demandé
$album_id = isset($_GET['album']) ? (int)$_GET['album'] : 0;

try {
    $pdo = getDatabase();
    
    if ($album_id) {
        // Récupération des informations de l'album
        $stmt = $pdo->prepare("
            SELECT a.*, u.nom_complet as auteur_nom,
                   DATE_FORMAT(a.date_creation, '%d/%m/%Y à %H:%i') as date_complete
            FROM albums a
            LEFT JOIN utilisateurs u ON a.auteur_id = u.id
            WHERE a.id = ? AND a.statut = 'public'
        ");
        $stmt->execute([$album_id]);
        $album = $stmt->fetch();
        
        if (!$album) {
            throw new Exception("Album non trouvé ou non accessible");
        }
        
        // Mise à jour du titre de la page
        $pageTitle = sanitizeInput($album['titre'], 'string') . ' - Galerie Photo - Cours Secondaire Elites Divo';
        
        // Récupération des photos de l'album
        $stmt = $pdo->prepare("
            SELECT p.*, 
                   DATE_FORMAT(p.date_upload, '%d/%m/%Y') as date_formatee
            FROM photos p
            WHERE p.album_id = ? AND p.statut = 'active'
            ORDER BY p.ordre ASC, p.date_upload DESC
        ");
        $stmt->execute([$album_id]);
        $photos = $stmt->fetchAll();
        
        // Récupération d'albums similaires
        $stmt = $pdo->prepare("
            SELECT a.*, 
                   (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id AND p.statut = 'active') as nb_photos,
                   (SELECT p.url FROM photos p WHERE p.album_id = a.id AND p.statut = 'active' AND p.photo_couverture = 1 LIMIT 1) as photo_couverture
            FROM albums a
            WHERE a.categorie = ? AND a.id != ? AND a.statut = 'public'
            ORDER BY a.date_creation DESC
            LIMIT 4
        ");
        $stmt->execute([$album['categorie'], $album_id]);
        $albums_similaires = $stmt->fetchAll();
        
    } else {
        // Affichage de toutes les photos récentes si aucun album spécifié
        $album = [
            'id' => 0,
            'titre' => 'Toutes les photos',
            'description' => 'Découvrez toutes nos photos les plus récentes',
            'categorie' => 'general'
        ];
        
        $stmt = $pdo->query("
            SELECT p.*, a.titre as album_titre, a.id as album_id,
                   DATE_FORMAT(p.date_upload, '%d/%m/%Y') as date_formatee
            FROM photos p
            JOIN albums a ON p.album_id = a.id
            WHERE p.statut = 'active' AND a.statut = 'public'
            ORDER BY p.date_upload DESC
            LIMIT 50
        ");
        $photos = $stmt->fetchAll();
        $albums_similaires = [];
    }
    
} catch (Exception $e) {
    error_log("Erreur page galerie : " . $e->getMessage());
    $album = null;
    $photos = [];
    $albums_similaires = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitizeInput($pageTitle, 'string') ?></title>
    <meta name="description" content="<?= $album ? 'Galerie photo : ' . sanitizeInput($album['description'], 'string') : 'Galerie photo du Cours Secondaire Elites Divo' ?>">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    
    <!-- Lightbox CSS -->
    <style>
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1rem;
        }
        
        .photo-item {
            aspect-ratio: 1;
            overflow: hidden;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .photo-item:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 25px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        
        .photo-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .photo-item:hover img {
            transform: scale(1.1);
        }

        /* Lightbox */
        .lightbox {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
        }
        
        .lightbox-content {
            position: relative;
            max-width: 90%;
            max-height: 90%;
            margin: auto;
            display: block;
            top: 50%;
            transform: translateY(-50%);
        }
        
        .lightbox img {
            width: 100%;
            height: auto;
            border-radius: 0.5rem;
        }
        
        .lightbox-close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            z-index: 1001;
        }
        
        .lightbox-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            color: white;
            font-size: 30px;
            cursor: pointer;
            background: rgba(0, 0, 0, 0.5);
            padding: 10px 15px;
            border-radius: 50%;
            transition: background 0.3s ease;
        }
        
        .lightbox-nav:hover {
            background: rgba(0, 0, 0, 0.8);
        }
        
        .lightbox-prev {
            left: 30px;
        }
        
        .lightbox-next {
            right: 30px;
        }
        
        .lightbox-info {
            position: absolute;
            bottom: 20px;
            left: 20px;
            right: 20px;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 15px;
            border-radius: 0.5rem;
        }
    </style>
</head>
<body class="font-inter bg-gray-50">
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Breadcrumb -->
    <nav class="bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center space-x-2 text-sm">
                <a href="index.php" class="text-gray-500 hover:text-gray-700">Accueil</a>
                <i class="fas fa-chevron-right text-gray-400"></i>
                <a href="albums.php" class="text-gray-500 hover:text-gray-700">Albums</a>
                <?php if ($album && $album_id): ?>
                <i class="fas fa-chevron-right text-gray-400"></i>
                <span class="text-gray-900"><?= sanitizeInput($album['titre'], 'string') ?></span>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- En-tête de l'album -->
    <?php if ($album): ?>
    <section class="bg-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl font-bold text-gray-900 mb-4">
                    <?= sanitizeInput($album['titre'], 'string') ?>
                </h1>
                <?php if ($album['description']): ?>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto mb-6">
                    <?= sanitizeInput($album['description'], 'string') ?>
                </p>
                <?php endif; ?>
                
                <div class="flex items-center justify-center space-x-6 text-sm text-gray-500">
                    <?php if ($album_id && isset($album['date_complete'])): ?>
                    <div class="flex items-center">
                        <i class="fas fa-calendar mr-2"></i>
                        <?= sanitizeInput($album['date_complete'], 'string') ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="flex items-center">
                        <i class="fas fa-images mr-2"></i>
                        <?= count($photos) ?> photo(s)
                    </div>
                    
                    <?php if ($album_id && isset($album['categorie'])): ?>
                    <div class="flex items-center">
                        <i class="fas fa-tag mr-2"></i>
                        <?= sanitizeInput(ucfirst($album['categorie']), 'string') ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($album_id && isset($album['auteur_nom'])): ?>
                    <div class="flex items-center">
                        <i class="fas fa-user mr-2"></i>
                        Par <?= sanitizeInput($album['auteur_nom'] ?: 'Administration', 'string') ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Contenu principal -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <?php if (!empty($photos)): ?>
        
        <!-- Contrôles de la galerie -->
        <div class="flex items-center justify-between mb-8">
            <div class="flex items-center space-x-4">
                <button id="grid-view" class="p-2 text-gray-600 hover:text-purple-600 border border-gray-300 rounded-lg">
                    <i class="fas fa-th"></i>
                </button>
                <button id="list-view" class="p-2 text-gray-600 hover:text-purple-600 border border-gray-300 rounded-lg">
                    <i class="fas fa-list"></i>
                </button>
                <span class="text-gray-500 text-sm"><?= count($photos) ?> photo(s)</span>
            </div>
            
            <div class="flex items-center space-x-2">
                <button onclick="downloadAllPhotos()" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors">
                    <i class="fas fa-download mr-2"></i>Télécharger tout
                </button>
                <button onclick="shareAlbum()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-share mr-2"></i>Partager
                </button>
            </div>
        </div>

        <!-- Galerie de photos -->
        <div id="photo-gallery" class="photo-grid">
            <?php foreach ($photos as $index => $photo): ?>
            <div class="photo-item" onclick="openLightbox(<?= $index ?>)">
                <img src="<?= sanitizeInput($photo['url'], 'string') ?>" 
                     alt="<?= sanitizeInput($photo['titre'] ?: 'Photo', 'string') ?>"
                     loading="lazy">
                <?php if ($photo['titre']): ?>
                <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black to-transparent p-4">
                    <h3 class="text-white text-sm font-medium"><?= sanitizeInput($photo['titre'], 'string') ?></h3>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <?php else: ?>
        <!-- Aucune photo -->
        <div class="bg-white rounded-lg shadow-sm p-12 text-center">
            <i class="fas fa-camera text-6xl text-gray-300 mb-4"></i>
            <h3 class="text-xl font-semibold text-gray-600 mb-2">Aucune photo disponible</h3>
            <p class="text-gray-500 mb-6">
                <?= $album_id ? 'Cet album ne contient pas encore de photos.' : 'Aucune photo n\'a été publiée pour le moment.' ?>
            </p>
            <a href="albums.php" class="text-purple-600 hover:text-purple-800 font-medium">
                Retour aux albums
            </a>
        </div>
        <?php endif; ?>

        <!-- Albums similaires -->
        <?php if (!empty($albums_similaires)): ?>
        <section class="mt-16">
            <h2 class="text-2xl font-bold text-gray-900 mb-8">Albums similaires</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($albums_similaires as $album_similaire): ?>
                <div class="bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition-shadow">
                    <div class="relative">
                        <img src="<?= $album_similaire['photo_couverture'] ?: 'assets/images/default-album.jpg' ?>" 
                             alt="<?= sanitizeInput($album_similaire['titre'], 'string') ?>" 
                             class="w-full h-32 object-cover">
                        <div class="absolute top-2 right-2">
                            <span class="bg-black bg-opacity-50 text-white text-xs px-2 py-1 rounded">
                                <?= $album_similaire['nb_photos'] ?> photos
                            </span>
                        </div>
                    </div>
                    <div class="p-4">
                        <h3 class="font-semibold text-gray-900 mb-2 line-clamp-1">
                            <?= sanitizeInput($album_similaire['titre'], 'string') ?>
                        </h3>
                        <a href="galerie.php?album=<?= $album_similaire['id'] ?>" 
                           class="text-purple-600 hover:text-purple-800 text-sm font-medium">
                            Voir l'album <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </main>

    <!-- Lightbox -->
    <div id="lightbox" class="lightbox">
        <span class="lightbox-close" onclick="closeLightbox()">&times;</span>
        <div class="lightbox-nav lightbox-prev" onclick="changePhoto(-1)">
            <i class="fas fa-chevron-left"></i>
        </div>
        <div class="lightbox-nav lightbox-next" onclick="changePhoto(1)">
            <i class="fas fa-chevron-right"></i>
        </div>
        <div class="lightbox-content">
            <img id="lightbox-image" src="" alt="">
            <div class="lightbox-info">
                <h3 id="lightbox-title" class="font-semibold mb-1"></h3>
                <p id="lightbox-description" class="text-sm opacity-75"></p>
                <div class="flex items-center justify-between mt-3">
                    <span id="lightbox-date" class="text-xs opacity-75"></span>
                    <div class="space-x-2">
                        <button onclick="downloadPhoto()" class="text-white hover:text-purple-300 text-sm">
                            <i class="fas fa-download mr-1"></i>Télécharger
                        </button>
                        <button onclick="sharePhoto()" class="text-white hover:text-purple-300 text-sm">
                            <i class="fas fa-share mr-1"></i>Partager
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script>
        // Données des photos pour le JavaScript
        const photos = <?= json_encode($photos) ?>;
        let currentPhotoIndex = 0;

        // Lightbox functions
        function openLightbox(index) {
            currentPhotoIndex = index;
            const photo = photos[index];
            
            document.getElementById('lightbox-image').src = photo.url;
            document.getElementById('lightbox-title').textContent = photo.titre || 'Photo';
            document.getElementById('lightbox-description').textContent = photo.description || '';
            document.getElementById('lightbox-date').textContent = photo.date_formatee || '';
            
            document.getElementById('lightbox').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeLightbox() {
            document.getElementById('lightbox').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function changePhoto(direction) {
            currentPhotoIndex += direction;
            
            if (currentPhotoIndex < 0) {
                currentPhotoIndex = photos.length - 1;
            } else if (currentPhotoIndex >= photos.length) {
                currentPhotoIndex = 0;
            }
            
            openLightbox(currentPhotoIndex);
        }

        // Navigation clavier
        document.addEventListener('keydown', function(e) {
            if (document.getElementById('lightbox').style.display === 'block') {
                switch(e.key) {
                    case 'Escape':
                        closeLightbox();
                        break;
                    case 'ArrowLeft':
                        changePhoto(-1);
                        break;
                    case 'ArrowRight':
                        changePhoto(1);
                        break;
                }
            }
        });

        // Fermer en cliquant en dehors de l'image
        document.getElementById('lightbox').addEventListener('click', function(e) {
            if (e.target === this) {
                closeLightbox();
            }
        });

        // Fonctions de vue
        function switchToGridView() {
            document.getElementById('photo-gallery').className = 'photo-grid';
            document.getElementById('grid-view').classList.add('bg-purple-100', 'text-purple-700');
            document.getElementById('list-view').classList.remove('bg-purple-100', 'text-purple-700');
        }

        function switchToListView() {
            document.getElementById('photo-gallery').className = 'space-y-4';
            document.getElementById('list-view').classList.add('bg-purple-100', 'text-purple-700');
            document.getElementById('grid-view').classList.remove('bg-purple-100', 'text-purple-700');
        }

        // Event listeners pour les vues
        document.getElementById('grid-view').addEventListener('click', switchToGridView);
        document.getElementById('list-view').addEventListener('click', switchToListView);

        // Fonctions de téléchargement et partage
        function downloadPhoto() {
            const photo = photos[currentPhotoIndex];
            const link = document.createElement('a');
            link.href = photo.url;
            link.download = photo.titre || 'photo';
            link.click();
        }

        function downloadAllPhotos() {
            if (confirm('Voulez-vous télécharger toutes les photos de cet album ?')) {
                alert('Fonctionnalité de téléchargement en lot en cours de développement.');
            }
        }

        function sharePhoto() {
            if (navigator.share) {
                const photo = photos[currentPhotoIndex];
                navigator.share({
                    title: photo.titre || 'Photo',
                    text: photo.description || 'Découvrez cette photo',
                    url: window.location.href + '#photo-' + currentPhotoIndex
                });
            } else {
                // Fallback pour les navigateurs qui ne supportent pas l'API Share
                const url = window.location.href + '#photo-' + currentPhotoIndex;
                navigator.clipboard.writeText(url).then(() => {
                    alert('Lien copié dans le presse-papiers !');
                });
            }
        }

        function shareAlbum() {
            if (navigator.share) {
                navigator.share({
                    title: document.title,
                    text: 'Découvrez cet album photo',
                    url: window.location.href
                });
            } else {
                navigator.clipboard.writeText(window.location.href).then(() => {
                    alert('Lien de l\'album copié dans le presse-papiers !');
                });
            }
        }

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Vue par défaut
            switchToGridView();
            
            // Animation d'apparition des photos
            const photoItems = document.querySelectorAll('.photo-item');
            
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
                        }, index * 50);
                    }
                });
            }, observerOptions);

            photoItems.forEach(item => {
                item.style.opacity = '0';
                item.style.transform = 'translateY(20px)';
                item.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(item);
            });

            // Préchargement des images suivantes/précédentes
            function preloadAdjacentImages(index) {
                const preloadIndexes = [index - 1, index + 1].filter(i => i >= 0 && i < photos.length);
                preloadIndexes.forEach(i => {
                    const img = new Image();
                    img.src = photos[i].url;
                });
            }

            // Support du swipe sur mobile
            let startX = 0;
            let startY = 0;

            document.getElementById('lightbox').addEventListener('touchstart', function(e) {
                startX = e.touches[0].clientX;
                startY = e.touches[0].clientY;
            });

            document.getElementById('lightbox').addEventListener('touchend', function(e) {
                const endX = e.changedTouches[0].clientX;
                const endY = e.changedTouches[0].clientY;
                const diffX = startX - endX;
                const diffY = startY - endY;

                // Si le mouvement horizontal est plus important que le vertical
                if (Math.abs(diffX) > Math.abs(diffY)) {
                    if (Math.abs(diffX) > 50) { // Seuil minimum de 50px
                        if (diffX > 0) {
                            changePhoto(1); // Swipe vers la gauche = photo suivante
                        } else {
                            changePhoto(-1); // Swipe vers la droite = photo précédente
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>