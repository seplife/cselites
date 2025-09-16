<?php
// Démarrage de la session
session_start();

// Vérification des permissions d'administration
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/security.php';

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$page = 'gestion-photos';
$pageTitle = 'Gestion des Photos - Administration';

// ID de l'album
$album_id = isset($_GET['album']) ? (int)$_GET['album'] : 0;

// Traitement des actions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabase();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'upload':
                    if (!$album_id) {
                        throw new Exception("Album non spécifié");
                    }
                    
                    if (!isset($_FILES['photos']) || empty($_FILES['photos']['name'][0])) {
                        throw new Exception("Aucun fichier sélectionné");
                    }
                    
                    $upload_dir = '../uploads/photos/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $uploaded_count = 0;
                    $files = $_FILES['photos'];
                    
                    for ($i = 0; $i < count($files['name']); $i++) {
                        if ($files['error'][$i] === UPLOAD_ERR_OK) {
                            $file_name = $files['name'][$i];
                            $file_tmp = $files['tmp_name'][$i];
                            $file_size = $files['size'][$i];
                            
                            // Vérifications
                            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                            $file_type = mime_content_type($file_tmp);
                            
                            if (!in_array($file_type, $allowed_types)) {
                                continue; // Ignorer les fichiers non valides
                            }
                            
                            if ($file_size > 10 * 1024 * 1024) { // 10MB max
                                continue;
                            }
                            
                            // Générer un nom unique
                            $extension = pathinfo($file_name, PATHINFO_EXTENSION);
                            $new_name = uniqid() . '_' . time() . '.' . $extension;
                            $upload_path = $upload_dir . $new_name;
                            
                            if (move_uploaded_file($file_tmp, $upload_path)) {
                                // Enregistrer en base
                                $url = 'uploads/photos/' . $new_name;
                                $titre = sanitizeInput($_POST['titre_' . $i] ?? '', 'string');
                                $description = sanitizeInput($_POST['description_' . $i] ?? '', 'string');
                                
                                $stmt = $pdo->prepare("INSERT INTO photos (album_id, titre, description, url, statut, date_upload) VALUES (?, ?, ?, ?, 'active', NOW())");
                                $stmt->execute([$album_id, $titre, $description, $url]);
                                
                                $uploaded_count++;
                            }
                        }
                    }
                    
                    $message = "$uploaded_count photo(s) uploadée(s) avec succès";
                    $message_type = "success";
                    break;
                    
                case 'modifier':
                    $photo_id = (int)$_POST['photo_id'];
                    $titre = sanitizeInput($_POST['titre'], 'string');
                    $description = sanitizeInput($_POST['description'], 'string');
                    $photo_couverture = isset($_POST['photo_couverture']) ? 1 : 0;
                    $statut = sanitizeInput($_POST['statut'], 'string');
                    $ordre = (int)$_POST['ordre'];
                    
                    // Si cette photo devient photo de couverture, retirer le statut des autres
                    if ($photo_couverture) {
                        $stmt = $pdo->prepare("UPDATE photos SET photo_couverture = 0 WHERE album_id = ?");
                        $stmt->execute([$album_id]);
                    }
                    
                    $stmt = $pdo->prepare("UPDATE photos SET titre = ?, description = ?, photo_couverture = ?, statut = ?, ordre = ? WHERE id = ?");
                    $stmt->execute([$titre, $description, $photo_couverture, $statut, $ordre, $photo_id]);
                    
                    $message = "Photo modifiée avec succès";
                    $message_type = "success";
                    break;
                    
                case 'supprimer':
                    $photo_id = (int)$_POST['photo_id'];
                    
                    // Récupérer l'URL de la photo pour la supprimer du serveur
                    $stmt = $pdo->prepare("SELECT url FROM photos WHERE id = ?");
                    $stmt->execute([$photo_id]);
                    $photo = $stmt->fetch();
                    
                    if ($photo) {
                        $file_path = '../' . $photo['url'];
                        if (file_exists($file_path)) {
                            unlink($file_path);
                        }
                        
                        $stmt = $pdo->prepare("DELETE FROM photos WHERE id = ?");
                        $stmt->execute([$photo_id]);
                        
                        $message = "Photo supprimée avec succès";
                        $message_type = "success";
                    }
                    break;
                    
                case 'set_couverture':
                    $photo_id = (int)$_POST['photo_id'];
                    
                    // Retirer le statut de toutes les photos de l'album
                    $stmt = $pdo->prepare("UPDATE photos SET photo_couverture = 0 WHERE album_id = ?");
                    $stmt->execute([$album_id]);
                    
                    // Définir la nouvelle photo de couverture
                    $stmt = $pdo->prepare("UPDATE photos SET photo_couverture = 1 WHERE id = ?");
                    $stmt->execute([$photo_id]);
                    
                    $message = "Photo de couverture définie";
                    $message_type = "success";
                    break;
            }
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
        $message_type = "error";
    }
}

// Récupération des informations de l'album
try {
    $pdo = getDatabase();
    
    if ($album_id) {
        $stmt = $pdo->prepare("SELECT * FROM albums WHERE id = ?");
        $stmt->execute([$album_id]);
        $album = $stmt->fetch();
        
        if (!$album) {
            throw new Exception("Album non trouvé");
        }
        
        // Récupération des photos
        $stmt = $pdo->prepare("
            SELECT *, DATE_FORMAT(date_upload, '%d/%m/%Y à %H:%i') as date_formatee
            FROM photos 
            WHERE album_id = ? 
            ORDER BY ordre ASC, date_upload DESC
        ");
        $stmt->execute([$album_id]);
        $photos = $stmt->fetchAll();
    } else {
        // Récupération de tous les albums pour sélection
        $stmt = $pdo->query("SELECT id, titre FROM albums ORDER BY titre");
        $albums = $stmt->fetchAll();
        $album = null;
        $photos = [];
    }
    
} catch (Exception $e) {
    error_log("Erreur récupération photos : " . $e->getMessage());
    $album = null;
    $photos = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitizeInput($pageTitle, 'string') ?></title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        .modal { display: none; }
        .modal.active { display: flex; }
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }
        .photo-item {
            position: relative;
            aspect-ratio: 1;
            border-radius: 0.5rem;
            overflow: hidden;
        }
        .photo-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .photo-overlay {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 0.75rem;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .photo-item:hover .photo-overlay {
            opacity: 1;
        }
        .drop-zone {
            border: 2px dashed #d1d5db;
            border-radius: 0.5rem;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
        }
        .drop-zone.dragover {
            border-color: #8b5cf6;
            background-color: #f3f4f6;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation Admin -->
    <?php include 'includes/admin_nav.php'; ?>

    <!-- Contenu principal -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- En-tête -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <nav class="flex items-center space-x-2 text-sm text-gray-500 mb-2">
                    <a href="gestion_albums.php" class="hover:text-gray-700">Albums</a>
                    <i class="fas fa-chevron-right"></i>
                    <span class="text-gray-900">
                        <?= $album ? sanitizeInput($album['titre'], 'string') : 'Sélectionner un album' ?>
                    </span>
                </nav>
                <h1 class="text-3xl font-bold text-gray-900">
                    Gestion des Photos
                    <?= $album ? ' - ' . sanitizeInput($album['titre'], 'string') : '' ?>
                </h1>
            </div>
            <?php if ($album): ?>
            <div class="flex space-x-3">
                <a href="../galerie.php?album=<?= $album['id'] ?>" 
                   class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-eye mr-2"></i>Voir l'album
                </a>
                <button onclick="openModal('modalUpload')" 
                        class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors">
                    <i class="fas fa-plus mr-2"></i>Ajouter des photos
                </button>
            </div>
            <?php endif; ?>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
        <div class="mb-6 p-4 rounded-lg <?= $message_type === 'success' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200' ?>">
            <i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mr-2"></i>
            <?= sanitizeInput($message, 'string') ?>
        </div>
        <?php endif; ?>

        <?php if (!$album): ?>
        <!-- Sélection d'album -->
        <div class="bg-white rounded-lg shadow-sm p-8 text-center">
            <i class="fas fa-folder-open text-6xl text-gray-300 mb-4"></i>
            <h3 class="text-xl font-semibold text-gray-600 mb-4">Sélectionnez un album</h3>
            <p class="text-gray-500 mb-6">Choisissez l'album dont vous voulez gérer les photos</p>
            
            <?php if (isset($albums) && !empty($albums)): ?>
            <div class="max-w-md mx-auto">
                <select onchange="if(this.value) window.location.href='gestion_photos.php?album='+this.value" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    <option value="">-- Choisir un album --</option>
                    <?php foreach ($albums as $album_option): ?>
                    <option value="<?= $album_option['id'] ?>">
                        <?= sanitizeInput($album_option['titre'], 'string') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php else: ?>
            <a href="gestion_albums.php" class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 inline-flex items-center">
                <i class="fas fa-plus mr-2"></i>Créer un album
            </a>
            <?php endif; ?>
        </div>
        
        <?php else: ?>
        
        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-images text-purple-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Photos</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= count($photos) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-eye text-green-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Photos Actives</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?= count(array_filter($photos, function($p) { return $p['statut'] === 'active'; })) ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-star text-yellow-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Photo Couverture</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?= count(array_filter($photos, function($p) { return $p['photo_couverture'] == 1; })) ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-folder text-blue-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Album</p>
                        <p class="text-sm font-semibold text-gray-900"><?= sanitizeInput($album['categorie'], 'string') ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Galerie de photos -->
        <?php if (!empty($photos)): ?>
        <div class="bg-white rounded-lg shadow-sm p-6 mb-8">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-semibold text-gray-900">Photos de l'album</h3>
                <div class="flex space-x-2">
                    <button onclick="selectAll()" class="text-sm text-purple-600 hover:text-purple-800">
                        <i class="fas fa-check-square mr-1"></i>Tout sélectionner
                    </button>
                    <button onclick="deleteSelected()" class="text-sm text-red-600 hover:text-red-800">
                        <i class="fas fa-trash mr-1"></i>Supprimer sélection
                    </button>
                </div>
            </div>
            
            <div class="photo-grid">
                <?php foreach ($photos as $photo): ?>
                <div class="photo-item">
                    <img src="../<?= sanitizeInput($photo['url'], 'string') ?>" 
                         alt="<?= sanitizeInput($photo['titre'] ?: 'Photo', 'string') ?>">
                    
                    <div class="photo-overlay">
                        <div class="flex justify-between items-start">
                            <input type="checkbox" class="photo-checkbox" value="<?= $photo['id'] ?>">
                            <?php if ($photo['photo_couverture']): ?>
                            <span class="bg-yellow-500 text-white text-xs px-2 py-1 rounded">
                                <i class="fas fa-star mr-1"></i>Couverture
                            </span>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <?php if ($photo['titre']): ?>
                            <h4 class="text-white text-sm font-medium mb-1">
                                <?= sanitizeInput($photo['titre'], 'string') ?>
                            </h4>
                            <?php endif; ?>
                            
                            <div class="flex justify-between items-center">
                                <span class="text-white text-xs opacity-75">
                                    <?= sanitizeInput($photo['date_formatee'], 'string') ?>
                                </span>
                                
                                <div class="flex space-x-1">
                                    <?php if (!$photo['photo_couverture']): ?>
                                    <button onclick="setCouverture(<?= $photo['id'] ?>)" 
                                            class="text-white hover:text-yellow-300" title="Définir comme couverture">
                                        <i class="fas fa-star"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button onclick="openEditModal(<?= htmlspecialchars(json_encode($photo)) ?>)" 
                                            class="text-white hover:text-blue-300" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="confirmDelete(<?= $photo['id'] ?>, '<?= addslashes($photo['titre'] ?: 'cette photo') ?>')" 
                                            class="text-white hover:text-red-300" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <?php else: ?>
        <!-- Aucune photo -->
        <div class="bg-white rounded-lg shadow-sm p-12 text-center">
            <i class="fas fa-camera text-6xl text-gray-300 mb-4"></i>
            <h3 class="text-xl font-semibold text-gray-600 mb-2">Aucune photo dans cet album</h3>
            <p class="text-gray-500 mb-6">Commencez par ajouter des photos à votre album</p>
            <button onclick="openModal('modalUpload')" 
                    class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700">
                <i class="fas fa-plus mr-2"></i>Ajouter des photos
            </button>
        </div>
        <?php endif; ?>
        
        <?php endif; ?>
    </div>

    <!-- Modal Upload Photos -->
    <div id="modalUpload" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-2xl mx-4 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Ajouter des photos</h3>
                <button onclick="closeModal('modalUpload')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <input type="hidden" name="action" value="upload">
                
                <div class="drop-zone mb-6" id="dropZone">
                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-4"></i>
                    <p class="text-lg font-medium text-gray-600 mb-2">Glissez-déposez vos photos ici</p>
                    <p class="text-sm text-gray-500 mb-4">ou cliquez pour sélectionner des fichiers</p>
                    <input type="file" name="photos[]" multiple accept="image/*" id="photoInput" class="hidden">
                    <button type="button" onclick="document.getElementById('photoInput').click()" 
                            class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">
                        Sélectionner des photos
                    </button>
                    <p class="text-xs text-gray-500 mt-2">Formats acceptés: JPG, PNG, GIF - Taille max: 10MB par photo</p>
                </div>
                
                <div id="photoPreview" class="grid grid-cols-2 gap-4 mb-6" style="display: none;"></div>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeModal('modalUpload')" 
                            class="px-4 py-2 text-gray-600 hover:text-gray-800">
                        Annuler
                    </button>
                    <button type="submit" id="uploadBtn" disabled
                            class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 disabled:bg-gray-400 disabled:cursor-not-allowed">
                        <i class="fas fa-upload mr-2"></i>Uploader
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Modifier Photo -->
    <div id="modalModifier" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Modifier la photo</h3>
                <button onclick="closeModal('modalModifier')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" id="formModifier">
                <input type="hidden" name="action" value="modifier">
                <input type="hidden" name="photo_id" id="edit_photo_id">
                
                <div class="space-y-4">
                    <div>
                        <img id="edit_photo_preview" src="" alt="Aperçu" class="w-full h-32 object-cover rounded-lg mb-4">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Titre</label>
                        <input type="text" name="titre" id="edit_titre" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" id="edit_description" rows="3" 
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Ordre d'affichage</label>
                        <input type="number" name="ordre" id="edit_ordre" min="0" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                        <select name="statut" id="edit_statut" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" name="photo_couverture" id="edit_photo_couverture" class="mr-2">
                        <label for="edit_photo_couverture" class="text-sm font-medium text-gray-700">
                            Définir comme photo de couverture
                        </label>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeModal('modalModifier')" 
                            class="px-4 py-2 text-gray-600 hover:text-gray-800">
                        Annuler
                    </button>
                    <button type="submit" 
                            class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">
                        <i class="fas fa-save mr-2"></i>Modifier
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Forms cachés -->
    <form id="formSupprimer" method="POST" style="display: none;">
        <input type="hidden" name="action" value="supprimer">
        <input type="hidden" name="photo_id" id="delete_photo_id">
    </form>

    <form id="formCouverture" method="POST" style="display: none;">
        <input type="hidden" name="action" value="set_couverture">
        <input type="hidden" name="photo_id" id="couverture_photo_id">
    </form>

    <script>
        let selectedFiles = [];

        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
            if (modalId === 'modalUpload') {
                resetUploadForm();
            }
        }

        function openEditModal(photo) {
            document.getElementById('edit_photo_id').value = photo.id;
            document.getElementById('edit_titre').value = photo.titre || '';
            document.getElementById('edit_description').value = photo.description || '';
            document.getElementById('edit_ordre').value = photo.ordre || 0;
            document.getElementById('edit_statut').value = photo.statut;
            document.getElementById('edit_photo_couverture').checked = photo.photo_couverture == 1;
            document.getElementById('edit_photo_preview').src = '../' + photo.url;
            openModal('modalModifier');
        }

        function confirmDelete(photoId, titre) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer "${titre}" ?\n\nCette action est irréversible.`)) {
                document.getElementById('delete_photo_id').value = photoId;
                document.getElementById('formSupprimer').submit();
            }
        }

        function setCouverture(photoId) {
            if (confirm('Définir cette photo comme couverture de l\'album ?')) {
                document.getElementById('couverture_photo_id').value = photoId;
                document.getElementById('formCouverture').submit();
            }
        }

        function selectAll() {
            const checkboxes = document.querySelectorAll('.photo-checkbox');
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            checkboxes.forEach(cb => cb.checked = !allChecked);
        }

        function deleteSelected() {
            const selected = document.querySelectorAll('.photo-checkbox:checked');
            if (selected.length === 0) {
                alert('Aucune photo sélectionnée');
                return;
            }
            
            if (confirm(`Supprimer ${selected.length} photo(s) sélectionnée(s) ?\n\nCette action est irréversible.`)) {
                // Implémentation de la suppression multiple
                const ids = Array.from(selected).map(cb => cb.value);
                // Créer un formulaire dynamique pour la suppression multiple
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="supprimer_multiple">
                    <input type="hidden" name="photo_ids" value="${ids.join(',')}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Gestion du drag & drop
        const dropZone = document.getElementById('dropZone');
        const photoInput = document.getElementById('photoInput');
        const photoPreview = document.getElementById('photoPreview');
        const uploadBtn = document.getElementById('uploadBtn');

        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            const files = Array.from(e.dataTransfer.files);
            handleFiles(files);
        });

        photoInput.addEventListener('change', (e) => {
            const files = Array.from(e.target.files);
            handleFiles(files);
        });

        function handleFiles(files) {
            selectedFiles = files.filter(file => file.type.startsWith('image/'));
            displayPreview();
            uploadBtn.disabled = selectedFiles.length === 0;
        }

        function displayPreview() {
            photoPreview.innerHTML = '';
            photoPreview.style.display = selectedFiles.length > 0 ? 'grid' : 'none';
            
            selectedFiles.forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const div = document.createElement('div');
                    div.className = 'border border-gray-200 rounded-lg p-3';
                    div.innerHTML = `
                        <img src="${e.target.result}" class="w-full h-20 object-cover rounded mb-2">
                        <input type="text" name="titre_${index}" placeholder="Titre (optionnel)" 
                               class="w-full px-2 py-1 text-sm border border-gray-300 rounded mb-1">
                        <input type="text" name="description_${index}" placeholder="Description (optionnel)" 
                               class="w-full px-2 py-1 text-sm border border-gray-300 rounded">
                    `;
                    photoPreview.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        }

        function resetUploadForm() {
            selectedFiles = [];
            photoInput.value = '';
            photoPreview.innerHTML = '';
            photoPreview.style.display = 'none';
            uploadBtn.disabled = true;
        }

        // Fermer les modals avec Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.active').forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });

        // Fermer en cliquant en dehors
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('active');
            }
        });
    </script>
</body>
</html>