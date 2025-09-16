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

$page = 'gestion-albums';
$pageTitle = 'Gestion des Albums - Administration';

// Traitement des actions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabase();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'ajouter':
                    $titre = sanitizeInput($_POST['titre'], 'string');
                    $description = sanitizeInput($_POST['description'], 'string');
                    $categorie = sanitizeInput($_POST['categorie'], 'string');
                    $priorite = sanitizeInput($_POST['priorite'], 'string');
                    $statut = sanitizeInput($_POST['statut'], 'string');
                    
                    if (empty($titre)) {
                        throw new Exception("Le titre est obligatoire");
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO albums (titre, description, categorie, priorite, statut, auteur_id, date_creation) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$titre, $description, $categorie, $priorite, $statut, $_SESSION['user_id']]);
                    
                    $message = "Album créé avec succès";
                    $message_type = "success";
                    break;
                    
                case 'modifier':
                    $album_id = (int)$_POST['album_id'];
                    $titre = sanitizeInput($_POST['titre'], 'string');
                    $description = sanitizeInput($_POST['description'], 'string');
                    $categorie = sanitizeInput($_POST['categorie'], 'string');
                    $priorite = sanitizeInput($_POST['priorite'], 'string');
                    $statut = sanitizeInput($_POST['statut'], 'string');
                    
                    if (empty($titre)) {
                        throw new Exception("Le titre est obligatoire");
                    }
                    
                    $stmt = $pdo->prepare("UPDATE albums SET titre = ?, description = ?, categorie = ?, priorite = ?, statut = ? WHERE id = ?");
                    $stmt->execute([$titre, $description, $categorie, $priorite, $statut, $album_id]);
                    
                    $message = "Album modifié avec succès";
                    $message_type = "success";
                    break;
                    
                case 'supprimer':
                    $album_id = (int)$_POST['album_id'];
                    
                    // Vérifier s'il y a des photos dans l'album
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM photos WHERE album_id = ?");
                    $stmt->execute([$album_id]);
                    $nb_photos = $stmt->fetchColumn();
                    
                    if ($nb_photos > 0) {
                        throw new Exception("Impossible de supprimer un album contenant des photos. Supprimez d'abord toutes les photos.");
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM albums WHERE id = ?");
                    $stmt->execute([$album_id]);
                    
                    $message = "Album supprimé avec succès";
                    $message_type = "success";
                    break;
            }
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
        $message_type = "error";
    }
}

// Récupération des albums
try {
    $pdo = getDatabase();
    
    $stmt = $pdo->query("
        SELECT a.*, u.nom_complet as auteur_nom,
               (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id) as nb_photos,
               DATE_FORMAT(a.date_creation, '%d/%m/%Y à %H:%i') as date_formatee
        FROM albums a
        LEFT JOIN utilisateurs u ON a.auteur_id = u.id
        ORDER BY a.date_creation DESC
    ");
    $albums = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Erreur récupération albums : " . $e->getMessage());
    $albums = [];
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
                <h1 class="text-3xl font-bold text-gray-900">Gestion des Albums</h1>
                <p class="text-gray-600 mt-2">Créez, modifiez et gérez vos albums photo</p>
            </div>
            <button onclick="openModal('modalAjouter')" class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>Nouvel Album
            </button>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
        <div class="mb-6 p-4 rounded-lg <?= $message_type === 'success' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200' ?>">
            <i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mr-2"></i>
            <?= sanitizeInput($message, 'string') ?>
        </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-folder text-purple-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Albums</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= count($albums) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-eye text-green-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Albums Publics</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?= count(array_filter($albums, function($a) { return $a['statut'] === 'public'; })) ?>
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
                        <p class="text-sm font-medium text-gray-600">Priorité Haute</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?= count(array_filter($albums, function($a) { return $a['priorite'] === 'haute'; })) ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-images text-blue-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Photos</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?= array_sum(array_column($albums, 'nb_photos')) ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des albums -->
        <div class="bg-white rounded-lg shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Albums</h3>
            </div>
            
            <?php if (!empty($albums)): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Album</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Catégorie</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Photos</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Priorité</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($albums as $album): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div>
                                    <div class="text-sm font-medium text-gray-900">
                                        <?= sanitizeInput($album['titre'], 'string') ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        Par <?= sanitizeInput($album['auteur_nom'] ?: 'Admin', 'string') ?>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                    <?= sanitizeInput(ucfirst($album['categorie']), 'string') ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= $album['nb_photos'] ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                    <?= $album['statut'] === 'public' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                    <?= $album['statut'] === 'public' ? 'Public' : 'Brouillon' ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                    <?= $album['priorite'] === 'haute' ? 'bg-red-100 text-red-800' : ($album['priorite'] === 'moyenne' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') ?>">
                                    <?= ucfirst($album['priorite']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= sanitizeInput($album['date_formatee'], 'string') ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end space-x-2">
                                    <a href="../galerie.php?album=<?= $album['id'] ?>" 
                                       class="text-blue-600 hover:text-blue-900" title="Voir">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="gestion_photos.php?album=<?= $album['id'] ?>" 
                                       class="text-green-600 hover:text-green-900" title="Gérer les photos">
                                        <i class="fas fa-images"></i>
                                    </a>
                                    <button onclick="openEditModal(<?= htmlspecialchars(json_encode($album)) ?>)" 
                                            class="text-purple-600 hover:text-purple-900" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="confirmDelete(<?= $album['id'] ?>, '<?= addslashes($album['titre']) ?>')" 
                                            class="text-red-600 hover:text-red-900" title="Supprimer">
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
                <i class="fas fa-folder-open text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-600 mb-2">Aucun album</h3>
                <p class="text-gray-500 mb-4">Commencez par créer votre premier album photo</p>
                <button onclick="openModal('modalAjouter')" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">
                    <i class="fas fa-plus mr-2"></i>Créer un album
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Ajouter Album -->
    <div id="modalAjouter" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Nouvel Album</h3>
                <button onclick="closeModal('modalAjouter')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="ajouter">
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Titre *</label>
                        <input type="text" name="titre" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" rows="3" 
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Catégorie</label>
                        <select name="categorie" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="evenements">Événements</option>
                            <option value="activites">Activités</option>
                            <option value="ceremonie">Cérémonie</option>
                            <option value="sport">Sport</option>
                            <option value="culture">Culture</option>
                            <option value="sortie">Sortie</option>
                            <option value="general">Général</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Priorité</label>
                        <select name="priorite" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="normale">Normale</option>
                            <option value="moyenne">Moyenne</option>
                            <option value="haute">Haute</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                        <select name="statut" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="brouillon">Brouillon</option>
                            <option value="public">Public</option>
                        </select>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeModal('modalAjouter')" 
                            class="px-4 py-2 text-gray-600 hover:text-gray-800">
                        Annuler
                    </button>
                    <button type="submit" 
                            class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">
                        <i class="fas fa-save mr-2"></i>Créer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Modifier Album -->
    <div id="modalModifier" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Modifier l'Album</h3>
                <button onclick="closeModal('modalModifier')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" id="formModifier">
                <input type="hidden" name="action" value="modifier">
                <input type="hidden" name="album_id" id="edit_album_id">
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Titre *</label>
                        <input type="text" name="titre" id="edit_titre" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" id="edit_description" rows="3" 
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Catégorie</label>
                        <select name="categorie" id="edit_categorie" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="evenements">Événements</option>
                            <option value="activites">Activités</option>
                            <option value="ceremonie">Cérémonie</option>
                            <option value="sport">Sport</option>
                            <option value="culture">Culture</option>
                            <option value="sortie">Sortie</option>
                            <option value="general">Général</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Priorité</label>
                        <select name="priorite" id="edit_priorite" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="normale">Normale</option>
                            <option value="moyenne">Moyenne</option>
                            <option value="haute">Haute</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                        <select name="statut" id="edit_statut" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="brouillon">Brouillon</option>
                            <option value="public">Public</option>
                        </select>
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

    <!-- Form de suppression (caché) -->
    <form id="formSupprimer" method="POST" style="display: none;">
        <input type="hidden" name="action" value="supprimer">
        <input type="hidden" name="album_id" id="delete_album_id">
    </form>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function openEditModal(album) {
            document.getElementById('edit_album_id').value = album.id;
            document.getElementById('edit_titre').value = album.titre;
            document.getElementById('edit_description').value = album.description || '';
            document.getElementById('edit_categorie').value = album.categorie;
            document.getElementById('edit_priorite').value = album.priorite;
            document.getElementById('edit_statut').value = album.statut;
            openModal('modalModifier');
        }

        function confirmDelete(albumId, titre) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer l'album "${titre}" ?\n\nCette action est irréversible.`)) {
                document.getElementById('delete_album_id').value = albumId;
                document.getElementById('formSupprimer').submit();
            }
        }

        // Fermer les modals en cliquant en dehors
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('active');
            }
        });

        // Fermer avec Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.active').forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });
    </script>
</body>
</html>