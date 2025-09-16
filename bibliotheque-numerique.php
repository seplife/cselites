<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';

// Variables pour la pagination et le filtrage
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$classe_filter = isset($_GET['classe']) ? $_GET['classe'] : '';
$matiere_filter = isset($_GET['matiere']) ? $_GET['matiere'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    $pdo = getDatabase();
    
    // Construction de la requête avec filtres
    $where_conditions = ["statut = 'actif'"];
    $params = [];
    
    if (!empty($classe_filter)) {
        $where_conditions[] = "classe = :classe";
        $params[':classe'] = $classe_filter;
    }
    
    if (!empty($matiere_filter)) {
        $where_conditions[] = "matiere = :matiere";
        $params[':matiere'] = $matiere_filter;
    }
    
    if (!empty($type_filter)) {
        $where_conditions[] = "type_ressource = :type";
        $params[':type'] = $type_filter;
    }
    
    if (!empty($search)) {
        $where_conditions[] = "(titre LIKE :search OR description LIKE :search OR mots_cles LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Récupération des ressources avec pagination
    $stmt = $pdo->prepare("
        SELECT id, titre, description, type_ressource, classe, matiere, 
               fichier_url, image_couverture, taille_fichier, nombre_vues,
               date_creation, auteur, mots_cles
        FROM ressources_numeriques 
        WHERE $where_clause
        ORDER BY date_creation DESC 
        LIMIT :limit OFFSET :offset
    ");
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $ressources = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Comptage total pour la pagination
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM ressources_numeriques WHERE $where_clause");
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_ressources = $count_stmt->fetchColumn();
    $total_pages = ceil($total_ressources / $limit);
    
    // Récupération des statistiques
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_ressources,
            SUM(CASE WHEN type_ressource = 'cours' THEN 1 ELSE 0 END) as total_cours,
            SUM(CASE WHEN type_ressource = 'exercice' THEN 1 ELSE 0 END) as total_exercices,
            SUM(CASE WHEN type_ressource = 'video' THEN 1 ELSE 0 END) as total_videos
        FROM ressources_numeriques 
        WHERE statut = 'actif'
    ");
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupération des options pour les filtres
    $classes = ['6ème', '5ème', '4ème', '3ème'];
    $matieres = ['Mathématiques', 'Français', 'Anglais', 'Histoire-Géographie', 'SVT', 'Physique-Chimie', 'EPS', 'Arts Plastiques', 'Musique', 'Technologie'];
    $types = ['cours', 'exercice', 'video', 'document', 'evaluation'];
    
} catch(PDOException $e) {
    // Données par défaut en cas d'erreur
    $ressources = [
        [
            'id' => 1,
            'titre' => 'Cours de Mathématiques - Les Fractions',
            'description' => 'Cours complet sur les fractions avec exercices pratiques',
            'type_ressource' => 'cours',
            'classe' => '6ème',
            'matiere' => 'Mathématiques',
            'fichier_url' => 'assets/documents/cours-fractions-6eme.pdf',
            'image_couverture' => 'assets/images/math-fractions.jpg',
            'taille_fichier' => '2.5 MB',
            'nombre_vues' => 245,
            'date_creation' => date('Y-m-d'),
            'auteur' => 'M. Koné',
            'mots_cles' => 'fractions, mathématiques, 6ème'
        ],
        [
            'id' => 2,
            'titre' => 'Vidéo - La Révolution Française',
            'description' => 'Documentaire éducatif sur la Révolution Française',
            'type_ressource' => 'video',
            'classe' => '4ème',
            'matiere' => 'Histoire-Géographie',
            'fichier_url' => 'assets/videos/revolution-francaise.mp4',
            'image_couverture' => 'assets/images/revolution-francaise.jpg',
            'taille_fichier' => '150 MB',
            'nombre_vues' => 189,
            'date_creation' => date('Y-m-d', strtotime('-3 days')),
            'auteur' => 'Mme Diabaté',
            'mots_cles' => 'révolution, histoire, France'
        ]
    ];
    $total_ressources = count($ressources);
    $total_pages = 1;
    $stats = ['total_ressources' => 156, 'total_cours' => 68, 'total_exercices' => 45, 'total_videos' => 23];
    $classes = ['6ème', '5ème', '4ème', '3ème'];
    $matieres = ['Mathématiques', 'Français', 'Anglais', 'Histoire-Géographie', 'SVT', 'Physique-Chimie'];
    $types = ['cours', 'exercice', 'video', 'document', 'evaluation'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bibliothèque Numérique - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Accédez à notre bibliothèque numérique complète avec des ressources pédagogiques pour toutes les classes">
    <meta name="keywords" content="bibliothèque numérique, ressources pédagogiques, cours en ligne, CSED, Divo">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
</head>
<body class="font-inter bg-gray-50">
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="bg-gradient-to-br from-purple-900 via-purple-800 to-blue-900 text-white pt-20">
        <div class="max-w-7xl mx-auto px-4 py-16">
            <div class="text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-6">
                    <i class="fas fa-books mr-4 text-yellow-400"></i>
                    Bibliothèque Numérique
                </h1>
                <p class="text-xl md:text-2xl mb-8 opacity-90 max-w-3xl mx-auto">
                    Accédez à une collection riche de ressources pédagogiques numériques pour enrichir votre apprentissage
                </p>
                
                <!-- Statistiques -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6 max-w-4xl mx-auto">
                    <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-lg p-4">
                        <div class="text-3xl font-bold text-yellow-400"><?= $stats['total_ressources'] ?></div>
                        <div class="text-sm opacity-80">Ressources</div>
                    </div>
                    <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-lg p-4">
                        <div class="text-3xl font-bold text-green-400"><?= $stats['total_cours'] ?></div>
                        <div class="text-sm opacity-80">Cours</div>
                    </div>
                    <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-lg p-4">
                        <div class="text-3xl font-bold text-blue-400"><?= $stats['total_exercices'] ?></div>
                        <div class="text-sm opacity-80">Exercices</div>
                    </div>
                    <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-lg p-4">
                        <div class="text-3xl font-bold text-pink-400"><?= $stats['total_videos'] ?></div>
                        <div class="text-sm opacity-80">Vidéos</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Filters Section -->
    <section class="bg-white shadow-lg sticky top-0 z-40 border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 py-6">
            <form method="GET" class="space-y-4">
                <!-- Barre de recherche -->
                <div class="flex flex-col md:flex-row gap-4 mb-6">
                    <div class="flex-1 relative">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Rechercher dans la bibliothèque..." 
                               class="w-full pl-12 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        <i class="fas fa-search absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    </div>
                    <button type="submit" class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition-colors font-semibold">
                        <i class="fas fa-search mr-2"></i>Rechercher
                    </button>
                </div>
                
                <!-- Filtres -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <select name="classe" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        <option value="">Toutes les classes</option>
                        <?php foreach ($classes as $classe): ?>
                            <option value="<?= $classe ?>" <?= $classe_filter === $classe ? 'selected' : '' ?>>
                                <?= $classe ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="matiere" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        <option value="">Toutes les matières</option>
                        <?php foreach ($matieres as $matiere): ?>
                            <option value="<?= $matiere ?>" <?= $matiere_filter === $matiere ? 'selected' : '' ?>>
                                <?= $matiere ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="type" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        <option value="">Tous les types</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= $type ?>" <?= $type_filter === $type ? 'selected' : '' ?>>
                                <?= ucfirst($type) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <button type="submit" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                        <i class="fas fa-filter mr-2"></i>Filtrer
                    </button>
                </div>
                
                <!-- Bouton reset -->
                <?php if (!empty($classe_filter) || !empty($matiere_filter) || !empty($type_filter) || !empty($search)): ?>
                <div class="text-center">
                    <a href="bibliotheque-numerique.php" class="inline-flex items-center text-purple-600 hover:text-purple-800 font-medium">
                        <i class="fas fa-times mr-2"></i>Effacer tous les filtres
                    </a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </section>

    <!-- Results Section -->
    <section class="py-12">
        <div class="max-w-7xl mx-auto px-4">
            <!-- Résultats header -->
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900">Ressources disponibles</h2>
                    <p class="text-gray-600">
                        <?= $total_ressources ?> ressource<?= $total_ressources > 1 ? 's' : '' ?> trouvée<?= $total_ressources > 1 ? 's' : '' ?>
                    </p>
                </div>
                
                <!-- Options d'affichage -->
                <div class="hidden md:flex items-center space-x-4">
                    <span class="text-sm text-gray-600">Affichage :</span>
                    <button id="grid-view" class="p-2 rounded-lg bg-purple-100 text-purple-600">
                        <i class="fas fa-th-large"></i>
                    </button>
                    <button id="list-view" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100">
                        <i class="fas fa-list"></i>
                    </button>
                </div>
            </div>
            
            <!-- Grid des ressources -->
            <div id="resources-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-12">
                <?php foreach ($ressources as $ressource): ?>
                <div class="resource-card bg-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 group overflow-hidden">
                    <!-- Image de couverture -->
                    <div class="relative h-48 overflow-hidden">
                        <img src="<?= securiser($ressource['image_couverture'] ?? 'assets/images/default-resource.png') ?>" 
                             alt="<?= securiser($ressource['titre']) ?>" 
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        
                        <!-- Badge du type -->
                        <div class="absolute top-3 left-3">
                            <span class="px-3 py-1 rounded-full text-xs font-medium
                                <?php
                                switch ($ressource['type_ressource']) {
                                    case 'cours': echo 'bg-blue-100 text-blue-800'; break;
                                    case 'exercice': echo 'bg-green-100 text-green-800'; break;
                                    case 'video': echo 'bg-red-100 text-red-800'; break;
                                    case 'document': echo 'bg-yellow-100 text-yellow-800'; break;
                                    case 'evaluation': echo 'bg-purple-100 text-purple-800'; break;
                                    default: echo 'bg-gray-100 text-gray-800';
                                }
                                ?>">
                                <?php
                                $icons = [
                                    'cours' => 'fa-book',
                                    'exercice' => 'fa-edit',
                                    'video' => 'fa-play',
                                    'document' => 'fa-file-alt',
                                    'evaluation' => 'fa-clipboard-check'
                                ];
                                ?>
                                <i class="fas <?= $icons[$ressource['type_ressource']] ?? 'fa-file' ?> mr-1"></i>
                                <?= ucfirst($ressource['type_ressource']) ?>
                            </span>
                        </div>
                        
                        <!-- Nombre de vues -->
                        <div class="absolute top-3 right-3 bg-black bg-opacity-50 text-white px-2 py-1 rounded-full text-xs">
                            <i class="fas fa-eye mr-1"></i><?= $ressource['nombre_vues'] ?? 0 ?>
                        </div>
                        
                        <!-- Overlay pour le téléchargement -->
                        <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 transition-all duration-300 flex items-center justify-center">
                            <button class="download-btn opacity-0 group-hover:opacity-100 bg-white text-purple-600 px-4 py-2 rounded-lg font-semibold transform scale-75 group-hover:scale-100 transition-all duration-300"
                                    onclick="downloadResource(<?= $ressource['id'] ?>, '<?= securiser($ressource['fichier_url']) ?>')">
                                <i class="fas fa-download mr-2"></i>Télécharger
                            </button>
                        </div>
                    </div>
                    
                    <!-- Contenu de la carte -->
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-medium text-purple-600 bg-purple-50 px-2 py-1 rounded-full">
                                <?= securiser($ressource['classe']) ?>
                            </span>
                            <span class="text-xs text-gray-500">
                                <?= securiser($ressource['taille_fichier'] ?? 'N/A') ?>
                            </span>
                        </div>
                        
                        <h3 class="text-lg font-bold text-gray-900 mb-2 group-hover:text-purple-600 transition-colors line-clamp-2">
                            <?= securiser($ressource['titre']) ?>
                        </h3>
                        
                        <p class="text-gray-600 text-sm mb-3 line-clamp-2">
                            <?= securiser($ressource['description']) ?>
                        </p>
                        
                        <div class="flex items-center justify-between text-xs text-gray-500 mb-4">
                            <span><?= securiser($ressource['matiere']) ?></span>
                            <span><?= formatDate($ressource['date_creation']) ?></span>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-gray-600">
                                <i class="fas fa-user mr-1"></i><?= securiser($ressource['auteur'] ?? 'CSED') ?>
                            </span>
                            
                            <div class="flex space-x-2">
                                <button class="preview-btn text-gray-400 hover:text-purple-600 transition-colors" 
                                        title="Aperçu" onclick="previewResource(<?= $ressource['id'] ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="favorite-btn text-gray-400 hover:text-red-500 transition-colors" 
                                        title="Ajouter aux favoris" onclick="toggleFavorite(<?= $ressource['id'] ?>)">
                                    <i class="far fa-heart"></i>
                                </button>
                                <button class="share-btn text-gray-400 hover:text-blue-500 transition-colors" 
                                        title="Partager" onclick="shareResource(<?= $ressource['id'] ?>)">
                                    <i class="fas fa-share-alt"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Vue liste (cachée par défaut) -->
            <div id="resources-list" class="hidden space-y-4 mb-12">
                <?php foreach ($ressources as $ressource): ?>
                <div class="resource-list-item bg-white rounded-lg shadow-md hover:shadow-lg transition-all duration-300 p-6">
                    <div class="flex items-center space-x-6">
                        <div class="flex-shrink-0">
                            <img src="<?= securiser($ressource['image_couverture'] ?? 'assets/images/default-resource.png') ?>" 
                                 alt="<?= securiser($ressource['titre']) ?>" 
                                 class="w-20 h-20 object-cover rounded-lg">
                        </div>
                        
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center space-x-2 mb-2">
                                <span class="px-2 py-1 rounded-full text-xs font-medium
                                    <?php
                                    switch ($ressource['type_ressource']) {
                                        case 'cours': echo 'bg-blue-100 text-blue-800'; break;
                                        case 'exercice': echo 'bg-green-100 text-green-800'; break;
                                        case 'video': echo 'bg-red-100 text-red-800'; break;
                                        case 'document': echo 'bg-yellow-100 text-yellow-800'; break;
                                        case 'evaluation': echo 'bg-purple-100 text-purple-800'; break;
                                    }
                                    ?>">
                                    <?= ucfirst($ressource['type_ressource']) ?>
                                </span>
                                <span class="text-xs text-purple-600 font-medium"><?= securiser($ressource['classe']) ?></span>
                                <span class="text-xs text-gray-500"><?= securiser($ressource['matiere']) ?></span>
                            </div>
                            
                            <h3 class="text-lg font-bold text-gray-900 mb-2">
                                <?= securiser($ressource['titre']) ?>
                            </h3>
                            
                            <p class="text-gray-600 text-sm mb-3">
                                <?= securiser($ressource['description']) ?>
                            </p>
                            
                            <div class="flex items-center space-x-4 text-xs text-gray-500">
                                <span><i class="fas fa-user mr-1"></i><?= securiser($ressource['auteur'] ?? 'CSED') ?></span>
                                <span><i class="fas fa-calendar mr-1"></i><?= formatDate($ressource['date_creation']) ?></span>
                                <span><i class="fas fa-file mr-1"></i><?= securiser($ressource['taille_fichier'] ?? 'N/A') ?></span>
                                <span><i class="fas fa-eye mr-1"></i><?= $ressource['nombre_vues'] ?? 0 ?> vues</span>
                            </div>
                        </div>
                        
                        <div class="flex-shrink-0 flex flex-col space-y-2">
                            <button class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors font-semibold"
                                    onclick="downloadResource(<?= $ressource['id'] ?>, '<?= securiser($ressource['fichier_url']) ?>')">
                                <i class="fas fa-download mr-2"></i>Télécharger
                            </button>
                            <div class="flex space-x-2">
                                <button class="text-gray-400 hover:text-purple-600 transition-colors p-1" 
                                        onclick="previewResource(<?= $ressource['id'] ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="text-gray-400 hover:text-red-500 transition-colors p-1" 
                                        onclick="toggleFavorite(<?= $ressource['id'] ?>)">
                                    <i class="far fa-heart"></i>
                                </button>
                                <button class="text-gray-400 hover:text-blue-500 transition-colors p-1" 
                                        onclick="shareResource(<?= $ressource['id'] ?>)">
                                    <i class="fas fa-share-alt"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="flex justify-center items-center space-x-2">
                <!-- Bouton précédent -->
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?><?= !empty($classe_filter) ? '&classe=' . urlencode($classe_filter) : '' ?><?= !empty($matiere_filter) ? '&matiere=' . urlencode($matiere_filter) : '' ?><?= !empty($type_filter) ? '&type=' . urlencode($type_filter) : '' ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
                   class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-chevron-left mr-2"></i>Précédent
                </a>
                <?php endif; ?>
                
                <!-- Numéros de page -->
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="px-4 py-2 bg-purple-600 text-white rounded-lg font-semibold"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?><?= !empty($classe_filter) ? '&classe=' . urlencode($classe_filter) : '' ?><?= !empty($matiere_filter) ? '&matiere=' . urlencode($matiere_filter) : '' ?><?= !empty($type_filter) ? '&type=' . urlencode($type_filter) : '' ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
                           class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                            <?= $i ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <!-- Bouton suivant -->
                <?php if ($page < $total_pages): ?>
                <a href="?page=<?= $page + 1 ?><?= !empty($classe_filter) ? '&classe=' . urlencode($classe_filter) : '' ?><?= !empty($matiere_filter) ? '&matiere=' . urlencode($matiere_filter) : '' ?><?= !empty($type_filter) ? '&type=' . urlencode($type_filter) : '' ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
                   class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    Suivant<i class="fas fa-chevron-right ml-2"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Modal d'aperçu -->
    <div id="preview-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-xl max-w-4xl w-full max-h-full overflow-hidden">
            <div class="flex justify-between items-center p-6 border-b border-gray-200">
                <h3 id="preview-title" class="text-xl font-bold text-gray-900">Aperçu de la ressource</h3>
                <button onclick="closePreview()" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div id="preview-content" class="p-6 max-h-96 overflow-y-auto">
                <!-- Le contenu de l'aperçu sera chargé ici -->
            </div>
            <div class="p-6 border-t border-gray-200 flex justify-end space-x-3">
                <button onclick="closePreview()" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    Fermer
                </button>
                <button id="preview-download-btn" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                    <i class="fas fa-download mr-2"></i>Télécharger
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de partage -->
    <div id="share-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-xl max-w-md w-full">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold text-gray-900">Partager la ressource</h3>
                    <button onclick="closeShareModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Lien de partage</label>
                        <div class="flex">
                            <input type="text" id="share-link" readonly 
                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-l-lg bg-gray-50 text-sm">
                            <button onclick="copyShareLink()" 
                                    class="px-4 py-2 bg-purple-600 text-white rounded-r-lg hover:bg-purple-700 transition-colors">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-3">Partager sur</label>
                        <div class="grid grid-cols-3 gap-3">
                            <button onclick="shareOnWhatsApp()" 
                                    class="flex flex-col items-center p-3 border border-gray-300 rounded-lg hover:bg-green-50 hover:border-green-300 transition-colors">
                                <i class="fab fa-whatsapp text-green-600 text-xl mb-1"></i>
                                <span class="text-xs text-gray-600">WhatsApp</span>
                            </button>
                            <button onclick="shareOnFacebook()" 
                                    class="flex flex-col items-center p-3 border border-gray-300 rounded-lg hover:bg-blue-50 hover:border-blue-300 transition-colors">
                                <i class="fab fa-facebook text-blue-600 text-xl mb-1"></i>
                                <span class="text-xs text-gray-600">Facebook</span>
                            </button>
                            <button onclick="shareByEmail()" 
                                    class="flex flex-col items-center p-3 border border-gray-300 rounded-lg hover:bg-gray-50 hover:border-gray-400 transition-colors">
                                <i class="fas fa-envelope text-gray-600 text-xl mb-1"></i>
                                <span class="text-xs text-gray-600">Email</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast notifications -->
    <div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2">
        <!-- Les notifications apparaîtront ici -->
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Variables globales
            let currentResourceId = null;
            let currentResourceUrl = null;
            let favorites = JSON.parse(localStorage.getItem('bibliotheque_favorites') || '[]');
            
            // Gestion des vues (grille/liste)
            const gridView = document.getElementById('grid-view');
            const listView = document.getElementById('list-view');
            const resourcesGrid = document.getElementById('resources-grid');
            const resourcesList = document.getElementById('resources-list');
            
            gridView.addEventListener('click', function() {
                resourcesGrid.classList.remove('hidden');
                resourcesList.classList.add('hidden');
                gridView.classList.add('bg-purple-100', 'text-purple-600');
                gridView.classList.remove('text-gray-400');
                listView.classList.remove('bg-purple-100', 'text-purple-600');
                listView.classList.add('text-gray-400');
                localStorage.setItem('bibliotheque_view', 'grid');
            });
            
            listView.addEventListener('click', function() {
                resourcesList.classList.remove('hidden');
                resourcesGrid.classList.add('hidden');
                listView.classList.add('bg-purple-100', 'text-purple-600');
                listView.classList.remove('text-gray-400');
                gridView.classList.remove('bg-purple-100', 'text-purple-600');
                gridView.classList.add('text-gray-400');
                localStorage.setItem('bibliotheque_view', 'list');
            });
            
            // Restaurer la vue préférée
            const savedView = localStorage.getItem('bibliotheque_view');
            if (savedView === 'list') {
                listView.click();
            }
            
            // Initialiser les favoris
            updateFavoriteButtons();
            
            // Animation des cartes au scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };
            
            const cardObserver = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);
            
            document.querySelectorAll('.resource-card, .resource-list-item').forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                cardObserver.observe(card);
            });
            
            // Gestion du lazy loading des images
            const imageObserver = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src || img.src;
                        img.classList.remove('opacity-50');
                        imageObserver.unobserve(img);
                    }
                });
            });
            
            document.querySelectorAll('img').forEach(img => {
                if (img.src) {
                    img.classList.add('opacity-50');
                    imageObserver.observe(img);
                }
            });
        });
        
        // Fonction de téléchargement
        function downloadResource(resourceId, fileUrl) {
            // Ajouter l'animation de téléchargement
            const downloadBtns = document.querySelectorAll(`[onclick*="${resourceId}"]`);
            downloadBtns.forEach(btn => {
                if (btn.textContent.includes('Télécharger')) {
                    const originalText = btn.innerHTML;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Téléchargement...';
                    btn.disabled = true;
                    
                    setTimeout(() => {
                        btn.innerHTML = originalText;
                        btn.disabled = false;
                    }, 2000);
                }
            });
            
            // Simuler le téléchargement
            const link = document.createElement('a');
            link.href = fileUrl;
            link.download = fileUrl.split('/').pop();
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            // Envoyer une requête pour comptabiliser le téléchargement
            fetch('api/count_download.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ resource_id: resourceId })
            }).catch(console.error);
            
            showToast('Téléchargement démarré !', 'success');
        }
        
        // Fonction d'aperçu
        function previewResource(resourceId) {
            currentResourceId = resourceId;
            
            // Simuler le chargement du contenu d'aperçu
            const previewContent = document.getElementById('preview-content');
            const previewTitle = document.getElementById('preview-title');
            
            previewContent.innerHTML = `
                <div class="flex items-center justify-center py-8">
                    <i class="fas fa-spinner fa-spin text-purple-600 text-2xl mr-3"></i>
                    <span class="text-gray-600">Chargement de l'aperçu...</span>
                </div>
            `;
            
            document.getElementById('preview-modal').classList.remove('hidden');
            
            // Simuler le chargement
            setTimeout(() => {
                previewContent.innerHTML = `
                    <div class="text-center mb-6">
                        <img src="assets/images/resource-preview.png" alt="Aperçu" class="max-w-full h-64 mx-auto rounded-lg shadow-md">
                    </div>
                    <div class="prose max-w-none">
                        <h4 class="text-lg font-semibold mb-3">Description</h4>
                        <p class="text-gray-600 mb-4">
                            Ceci est un aperçu de la ressource. Le contenu complet sera disponible après téléchargement.
                            Cette ressource contient des informations détaillées et des exercices pratiques pour approfondir vos connaissances.
                        </p>
                        <h4 class="text-lg font-semibold mb-3">Contenu</h4>
                        <ul class="list-disc list-inside text-gray-600 space-y-1">
                            <li>Introduction au sujet</li>
                            <li>Concepts fondamentaux</li>
                            <li>Exemples pratiques</li>
                            <li>Exercices d'application</li>
                            <li>Corrigés détaillés</li>
                        </ul>
                    </div>
                `;
                previewTitle.textContent = 'Aperçu de la ressource';
            }, 1000);
        }
        
        function closePreview() {
            document.getElementById('preview-modal').classList.add('hidden');
        }
        
        // Fonction de favoris
        function toggleFavorite(resourceId) {
            let favorites = JSON.parse(localStorage.getItem('bibliotheque_favorites') || '[]');
            const index = favorites.indexOf(resourceId);
            
            if (index > -1) {
                favorites.splice(index, 1);
                showToast('Retiré des favoris', 'info');
            } else {
                favorites.push(resourceId);
                showToast('Ajouté aux favoris', 'success');
            }
            
            localStorage.setItem('bibliotheque_favorites', JSON.stringify(favorites));
            updateFavoriteButtons();
        }
        
        function updateFavoriteButtons() {
            const favorites = JSON.parse(localStorage.getItem('bibliotheque_favorites') || '[]');
            
            document.querySelectorAll('.favorite-btn').forEach(btn => {
                const onclick = btn.getAttribute('onclick');
                const resourceId = parseInt(onclick.match(/\d+/)[0]);
                const icon = btn.querySelector('i');
                
                if (favorites.includes(resourceId)) {
                    icon.className = 'fas fa-heart';
                    btn.classList.add('text-red-500');
                    btn.classList.remove('text-gray-400');
                } else {
                    icon.className = 'far fa-heart';
                    btn.classList.remove('text-red-500');
                    btn.classList.add('text-gray-400');
                }
            });
        }
        
        // Fonction de partage
        function shareResource(resourceId) {
            currentResourceId = resourceId;
            const shareLink = `${window.location.origin}/bibliotheque-numerique.php?resource=${resourceId}`;
            document.getElementById('share-link').value = shareLink;
            document.getElementById('share-modal').classList.remove('hidden');
        }
        
        function closeShareModal() {
            document.getElementById('share-modal').classList.add('hidden');
        }
        
        function copyShareLink() {
            const shareLink = document.getElementById('share-link');
            shareLink.select();
            document.execCommand('copy');
            showToast('Lien copié !', 'success');
        }
        
        function shareOnWhatsApp() {
            const shareLink = document.getElementById('share-link').value;
            const text = encodeURIComponent(`Découvrez cette ressource pédagogique du Cours Secondaire Elites Divo : ${shareLink}`);
            window.open(`https://wa.me/?text=${text}`, '_blank');
        }
        
        function shareOnFacebook() {
            const shareLink = document.getElementById('share-link').value;
            window.open(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareLink)}`, '_blank');
        }
        
        function shareByEmail() {
            const shareLink = document.getElementById('share-link').value;
            const subject = encodeURIComponent('Ressource pédagogique - CSED');
            const body = encodeURIComponent(`Je partage avec vous cette ressource pédagogique du Cours Secondaire Elites Divo :\n\n${shareLink}`);
            window.location.href = `mailto:?subject=${subject}&body=${body}`;
        }
        
        // Fonction de notification toast
        function showToast(message, type = 'info') {
            const toastContainer = document.getElementById('toast-container');
            const toast = document.createElement('div');
            
            const colors = {
                success: 'bg-green-500',
                error: 'bg-red-500',
                warning: 'bg-yellow-500',
                info: 'bg-blue-500'
            };
            
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-exclamation-circle',
                warning: 'fa-exclamation-triangle',
                info: 'fa-info-circle'
            };
            
            toast.className = `${colors[type]} text-white px-6 py-3 rounded-lg shadow-lg flex items-center space-x-3 transform translate-x-full transition-transform duration-300`;
            toast.innerHTML = `
                <i class="fas ${icons[type]}"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.remove()" class="ml-2 text-white hover:text-gray-200">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            toastContainer.appendChild(toast);
            
            // Animation d'entrée
            setTimeout(() => {
                toast.classList.remove('translate-x-full');
            }, 100);
            
            // Suppression automatique après 5 secondes
            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => {
                    if (toast.parentElement) {
                        toast.remove();
                    }
                }, 300);
            }, 5000);
        }
        
        // Gestion des erreurs d'images
        document.addEventListener('error', function(e) {
            if (e.target.tagName === 'IMG') {
                e.target.src = 'assets/images/default-resource.png';
                e.target.alt = 'Image non disponible';
            }
        }, true);
        
        // Recherche en temps réel (optionnel)
        let searchTimeout;
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    if (this.value.length >= 3 || this.value.length === 0) {
                        // Soumettre automatiquement le formulaire après 500ms
                        this.form.submit();
                    }
                }, 500);
            });
        }
        
        // Gestion du clic sur les filtres pour soumission automatique
        document.querySelectorAll('select[name="classe"], select[name="matiere"], select[name="type"]').forEach(select => {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });
        
        // Raccourcis clavier
        document.addEventListener('keydown', function(e) {
            // Échap pour fermer les modales
            if (e.key === 'Escape') {
                closePreview();
                closeShareModal();
            }
            
            // Ctrl+F pour focus sur la recherche
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                searchInput.focus();
            }
        });
        
        // Scroll infini (optionnel - pour les grosses collections)
        let isLoading = false;
        window.addEventListener('scroll', function() {
            if (isLoading) return;
            
            const { scrollTop, scrollHeight, clientHeight } = document.documentElement;
            
            if (scrollTop + clientHeight >= scrollHeight - 5) {
                // Proche du bas de la page
                isLoading = true;
                
                // Simuler le chargement de plus de ressources
                setTimeout(() => {
                    isLoading = false;
                    // Ici, on pourrait charger plus de ressources via AJAX
                }, 1000);
            }
        });
    </script>
    
    <style>
        /* Styles personnalisés */
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .prose {
            max-width: none;
        }
        
        .prose h4 {
            color: #374151;
            font-weight: 600;
        }
        
        /* Animation de hover pour les cartes */
        .resource-card:hover .download-btn {
            transform: translateY(-2px);
        }
        
        /* Scrollbar personnalisée */
        .overflow-y-auto::-webkit-scrollbar {
            width: 6px;
        }
        
        .overflow-y-auto::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 3px;
        }
        
        .overflow-y-auto::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        
        .overflow-y-auto::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        /* Animation de pulsation pour le chargement */
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .animate-pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        
        /* Responsive improvements */
        @media (max-width: 640px) {
            .resource-card {
                margin-bottom: 1rem;
            }
            
            #preview-modal .bg-white {
                margin: 1rem;
                max-height: calc(100vh - 2rem);
            }
            
            #share-modal .bg-white {
                margin: 1rem;
            }
            
            .grid-cols-1 {
                gap: 1rem;
            }
        }
        
        /* Animation d'apparition fluide */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
        
        /* Effet de survol sur les boutons de vue */
        #grid-view:hover, #list-view:hover {
            transform: scale(1.05);
            transition: transform 0.2s ease;
        }
        
        /* Amélioration de l'accessibilité */
        .focus\:ring-purple-500:focus {
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
        }
        
        /* Style pour les badges de type de ressource */
        .resource-type-badge {
            position: relative;
            overflow: hidden;
        }
        
        .resource-type-badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: left 0.5s;
        }
        
        .resource-card:hover .resource-type-badge::before {
            left: 100%;
        }
    </style>
</body>
</html>