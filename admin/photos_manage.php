<?php
// admin/photos_manage.php - Gestion des photos
session_start();

// 1. Inclure les fichiers nécessaires
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

// 2. Vérification de l'authentification et des droits
requireAdmin();

$action = $_GET['action'] ?? 'list';
$photo_id = sanitizeInput($_GET['id'] ?? null, 'int');
$album_filter = sanitizeInput($_GET['album'] ?? null, 'int');

$message = '';
$error = '';

try {
    $pdo = getDatabase();
    
    // 3. Récupération des albums pour les sélecteurs
    $stmtAlbums = $pdo->query("SELECT id, titre FROM albums ORDER BY titre");
    $albums = $stmtAlbums->fetchAll();
    
    // 4. Traitement des actions (POST)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Ajout de la vérification CSRF
        if (!validateCSRFToken($_POST['csrf_token'])) {
            $error = 'Erreur de sécurité : Jeton CSRF invalide.';
            // En cas d'erreur CSRF, on ne poursuit pas le traitement
        } else {
            // Logique de traitement des formulaires
            switch ($action) {
                case 'upload':
                    if (isset($_FILES['photos'])) {
                        $album_id = sanitizeInput($_POST['album_id'], 'int');
                        $uploaded_files = $_FILES['photos'];
                        $upload_dir = '../uploads/photos/';
                        $success_count = 0;
                        
                        // Créer le dossier s'il n'existe pas
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        for ($i = 0; $i < count($uploaded_files['name']); $i++) {
                            // Vérification du code d'erreur et du type MIME
                            if ($uploaded_files['error'][$i] === UPLOAD_ERR_OK) {
                                $finfo = new finfo(FILEINFO_MIME_TYPE);
                                $mime_type = $finfo->file($uploaded_files['tmp_name'][$i]);
                                
                                $allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif'];
                                
                                if (in_array($mime_type, $allowed_mime_types)) {
                                    $file_name = $uploaded_files['name'][$i];
                                    $file_tmp = $uploaded_files['tmp_name'][$i];
                                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                                    
                                    $new_name = uniqid() . '.' . $file_ext;
                                    $target_path = $upload_dir . $new_name;
                                    
                                    if (move_uploaded_file($file_tmp, $target_path)) {
                                        // Insérer en base (avec requête préparée)
                                        $stmt = $pdo->prepare("INSERT INTO photos (album_id, nom_fichier, url, titre, statut, date_upload) VALUES (?, ?, ?, ?, 'active', NOW())");
                                        $stmt->execute([$album_id, $new_name, 'uploads/photos/' . $new_name, $file_name]);
                                        $success_count++;
                                    }
                                }
                            }
                        }
                        
                        $message = "$success_count photo(s) uploadée(s) avec succès !";
                        header("Location: photos_manage.php?album=$album_id&message=" . urlencode($message));
                        exit();
                    }
                    break;
                
                case 'edit':
                    if ($photo_id) {
                        $titre = sanitizeInput($_POST['titre'], 'string');
                        $description = sanitizeInput($_POST['description'], 'string');
                        $album_id = sanitizeInput($_POST['album_id'], 'int');
                        $statut = sanitizeInput($_POST['statut'], 'string');
                        $photo_couverture = isset($_POST['photo_couverture']) ? 1 : 0;
                        
                        // Si c'est une photo de couverture, retirer le statut des autres
                        if ($photo_couverture) {
                            $stmt = $pdo->prepare("UPDATE photos SET photo_couverture = 0 WHERE album_id = ?");
                            $stmt->execute([$album_id]);
                        }
                        
                        $stmt = $pdo->prepare("UPDATE photos SET titre = ?, description = ?, album_id = ?, statut = ?, photo_couverture = ? WHERE id = ?");
                        $stmt->execute([$titre, $description, $album_id, $statut, $photo_couverture, $photo_id]);
                        
                        $message = 'Photo modifiée avec succès !';
                        header("Location: photos_manage.php" . ($album_filter ? "?album=$album_filter&message=" . urlencode($message) : ""));
                        exit();
                    }
                    break;
                
                case 'delete':
                    if ($photo_id) {
                        $stmt = $pdo->prepare("SELECT url FROM photos WHERE id = ?");
                        $stmt->execute([$photo_id]);
                        $photo_to_delete = $stmt->fetch();
                        
                        if ($photo_to_delete) {
                            $file_path = '../' . $photo_to_delete['url'];
                            if (file_exists($file_path)) {
                                unlink($file_path);
                            }
                            
                            $stmt = $pdo->prepare("DELETE FROM photos WHERE id = ?");
                            $stmt->execute([$photo_id]);
                            
                            $message = 'Photo supprimée avec succès !';
                        }
                    }
                    header("Location: photos_manage.php" . ($album_filter ? "?album=$album_filter&message=" . urlencode($message) : ""));
                    exit();
            }
        }
    }
    
    // 5. Traitement des actions (GET)
    switch ($action) {
        case 'edit':
            if ($photo_id) {
                $stmt = $pdo->prepare("SELECT * FROM photos WHERE id = ?");
                $stmt->execute([$photo_id]);
                $photo = $stmt->fetch();
                
                if (!$photo) {
                    $error = 'Photo introuvable.';
                    $action = 'list';
                }
            } else {
                $error = 'ID de photo manquant.';
                $action = 'list';
            }
            break;
            
        case 'list':
        default:
            $where_clause = "1=1";
            $params = [];
            
            if ($album_filter) {
                $where_clause .= " AND p.album_id = ?";
                $params[] = $album_filter;
            }
            
            $stmt = $pdo->prepare("
                SELECT p.*, a.titre as album_titre
                FROM photos p
                LEFT JOIN albums a ON p.album_id = a.id
                WHERE $where_clause
                ORDER BY p.date_upload DESC
            ");
            $stmt->execute($params);
            $photos = $stmt->fetchAll();
            
            // Récupérer les messages passés par l'URL après une redirection
            if (isset($_GET['message'])) {
                $message = sanitizeInput($_GET['message'], 'string');
            }
            break;
    }
    
} catch (Exception $e) {
    error_log("Erreur gestion photos : " . $e->getMessage());
    $error = 'Une erreur est survenue : ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Photos - Administration</title>
    
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        .photo-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; }
        .photo-card { position: relative; overflow: hidden; border-radius: 0.5rem; }
        .photo-overlay { position: absolute; inset: 0; background: linear-gradient(transparent, rgba(0,0,0,0.7)); opacity: 0; transition: opacity 0.3s; }
        .photo-card:hover .photo-overlay { opacity: 1; }
    </style>
</head>
<body class="bg-gray-100">
    <?php 
    // Créez un fichier `includes/admin_nav.php` pour la navigation
    // et incluez-le ici pour éviter la duplication de code.
    include 'includes/admin_nav.php'; 
    ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php if ($message): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?= sanitizeInput($message, 'string') ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?= sanitizeInput($error, 'string') ?>
        </div>
        <?php endif; ?>

        <?php if ($action === 'upload'): ?>
        <div class="bg-white shadow rounded-lg p-6">
            <h2 class="text-2xl font-bold mb-6">Upload de Photos</h2>
            
            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Album de destination</label>
                    <select name="album_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500" required>
                        <option value="">Sélectionnez un album</option>
                        <?php foreach ($albums as $album): ?>
                        <option value="<?= $album['id'] ?>" <?= $album_filter == $album['id'] ? 'selected' : '' ?>>
                            <?= sanitizeInput($album['titre'], 'string') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Photos à uploader</label>
                    <input type="file" name="photos[]" multiple accept="image/jpeg, image/png, image/gif" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500" required>
                    <p class="text-sm text-gray-500 mt-1">Formats acceptés : JPG, PNG, GIF. Vous pouvez sélectionner plusieurs fichiers.</p>
                </div>
                
                <div class="flex justify-between">
                    <a href="photos_manage.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">
                        <i class="fas fa-arrow-left mr-2"></i>Retour
                    </a>
                    <button type="submit" class="bg-purple-600 text-white px-6 py-2 rounded-lg hover:bg-purple-700">
                        <i class="fas fa-upload mr-2"></i>Uploader
                    </button>
                </div>
            </form>
        </div>

        <?php elseif ($action === 'edit' && $photo): ?>
        <div class="bg-white shadow rounded-lg p-6">
            <h2 class="text-2xl font-bold mb-6">Modifier la Photo</h2>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div>
                    <img src="../<?= sanitizeInput($photo['url'], 'string') ?>" alt="Photo" class="w-full h-64 object-cover rounded-lg">
                </div>
                
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="id" value="<?= sanitizeInput($photo['id'], 'int') ?>">

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Titre</label>
                        <input type="text" name="titre" value="<?= sanitizeInput($photo['titre'] ?? '', 'string') ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" rows="3" 
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500"><?= sanitizeInput($photo['description'] ?? '', 'string') ?></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Album</label>
                        <select name="album_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500">
                            <?php foreach ($albums as $album): ?>
                            <option value="<?= $album['id'] ?>" <?= $photo['album_id'] == $album['id'] ? 'selected' : '' ?>>
                                <?= sanitizeInput($album['titre'], 'string') ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                        <select name="statut" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500">
                            <option value="active" <?= $photo['statut'] === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $photo['statut'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" name="photo_couverture" id="photo_couverture" 
                               class="h-4 w-4 text-purple-600 rounded" <?= $photo['photo_couverture'] ? 'checked' : '' ?>>
                        <label for="photo_couverture" class="ml-2 text-sm text-gray-700">Photo de couverture de l'album</label>
                    </div>
                    
                    <div class="flex justify-between pt-4">
                        <a href="photos_manage.php<?= $album_filter ? '?album=' . $album_filter : '' ?>" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">
                            <i class="fas fa-arrow-left mr-2"></i>Retour
                        </a>
                        <button type="submit" class="bg-purple-600 text-white px-6 py-2 rounded-lg hover:bg-purple-700">
                            <i class="fas fa-save mr-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php else: ?>
        <div class="bg-white shadow rounded-lg">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-bold">Gestion des Photos</h2>
                    <div class="flex space-x-2">
                        <a href="photos_manage.php?action=upload<?= $album_filter ? '&album=' . $album_filter : '' ?>" 
                           class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">
                            <i class="fas fa-upload mr-2"></i>Upload Photos
                        </a>

                        <div class="relative">
                            <select onchange="window.location.href = this.value;" class="bg-gray-200 text-gray-800 px-4 py-2 rounded-lg appearance-none">
                                <option value="photos_manage.php">Tous les albums</option>
                                <?php foreach ($albums as $album): ?>
                                    <option value="photos_manage.php?album=<?= $album['id'] ?>" <?= $album_filter == $album['id'] ? 'selected' : '' ?>>
                                        <?= sanitizeInput($album['titre'], 'string') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path d="M5.516 7.548l4.984 4.984 4.984-4.984L14.484 6.5l-3.984 3.984L6.5 6.5l-0.984 1.048z"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-6">
                <?php if (empty($photos)): ?>
                <p class="text-gray-500 text-center">Aucune photo trouvée.</p>
                <?php else: ?>
                <div class="photo-grid">
                    <?php foreach ($photos as $photo): ?>
                    <div class="photo-card shadow-md">
                        <img src="../<?= sanitizeInput($photo['url'], 'string') ?>" alt="<?= sanitizeInput($photo['titre'] ?? '', 'string') ?>" class="w-full h-48 object-cover rounded-t-lg">
                        <div class="p-3 bg-gray-50 rounded-b-lg">
                            <h4 class="text-sm font-semibold text-gray-900 truncate"><?= sanitizeInput($photo['titre'] ?? 'Sans titre', 'string') ?></h4>
                            <p class="text-xs text-gray-500"><?= sanitizeInput($photo['album_titre'] ?? 'Album inconnu', 'string') ?></p>
                        </div>
                        <div class="photo-overlay flex items-center justify-center space-x-2">
                            <a href="photos_manage.php?action=edit&id=<?= $photo['id'] ?>&album=<?= $album_filter ?>" class="text-white hover:text-purple-300">
                                <i class="fas fa-edit text-lg"></i>
                            </a>
                            <a href="photos_manage.php?action=delete&id=<?= $photo['id'] ?>&album=<?= $album_filter ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette photo ?');" class="text-white hover:text-red-300">
                                <i class="fas fa-trash-alt text-lg"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>