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

$page = 'gestion-articles';
$pageTitle = 'Gestion des Articles - Administration';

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
                    $contenu = sanitizeInput($_POST['contenu'], 'html');
                    $resume = sanitizeInput($_POST['resume'], 'string');
                    $categorie = sanitizeInput($_POST['categorie'], 'string');
                    $statut = sanitizeInput($_POST['statut'], 'string');
                    $meta_description = sanitizeInput($_POST['meta_description'], 'string');
                    
                    if (empty($titre) || empty($contenu)) {
                        throw new Exception("Le titre et le contenu sont obligatoires");
                    }
                    
                    // Générer un slug
                    $slug = generateSlug($titre);
                    
                    // Gestion de l'image
                    $image_url = '';
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = '../uploads/articles/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                            $image_url = 'uploads/articles/' . $new_filename;
                        }
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO articles (titre, slug, contenu, resume, categorie, statut, meta_description, image_url, auteur_id, date_creation, date_modification) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                    $stmt->execute([$titre, $slug, $contenu, $resume, $categorie, $statut, $meta_description, $image_url, $_SESSION['user_id']]);
                    
                    $message = "Article créé avec succès";
                    $message_type = "success";
                    break;
                    
                case 'modifier':
                    $article_id = (int)$_POST['article_id'];
                    $titre = sanitizeInput($_POST['titre'], 'string');
                    $contenu = sanitizeInput($_POST['contenu'], 'html');
                    $resume = sanitizeInput($_POST['resume'], 'string');
                    $categorie = sanitizeInput($_POST['categorie'], 'string');
                    $statut = sanitizeInput($_POST['statut'], 'string');
                    $meta_description = sanitizeInput($_POST['meta_description'], 'string');
                    
                    if (empty($titre) || empty($contenu)) {
                        throw new Exception("Le titre et le contenu sont obligatoires");
                    }
                    
                    // Générer un nouveau slug si le titre a changé
                    $slug = generateSlug($titre);
                    
                    // Gestion de l'image
                    $image_update = '';
                    $image_params = [];
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = '../uploads/articles/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                            $image_update = ', image_url = ?';
                            $image_params[] = 'uploads/articles/' . $new_filename;
                        }
                    }
                    
                    $sql = "UPDATE articles SET titre = ?, slug = ?, contenu = ?, resume = ?, categorie = ?, statut = ?, meta_description = ?, date_modification = NOW() {$image_update} WHERE id = ?";
                    $params = array_merge([$titre, $slug, $contenu, $resume, $categorie, $statut, $meta_description], $image_params, [$article_id]);
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    
                    $message = "Article modifié avec succès";
                    $message_type = "success";
                    break;
                    
                case 'supprimer':
                    $article_id = (int)$_POST['article_id'];
                    
                    // Récupérer l'image pour la supprimer
                    $stmt = $pdo->prepare("SELECT image_url FROM articles WHERE id = ?");
                    $stmt->execute([$article_id]);
                    $article = $stmt->fetch();
                    
                    if ($article && $article['image_url']) {
                        $file_path = '../' . $article['image_url'];
                        if (file_exists($file_path)) {
                            unlink($file_path);
                        }
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
                    $stmt->execute([$article_id]);
                    
                    $message = "Article supprimé avec succès";
                    $message_type = "success";
                    break;
            }
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
        $message_type = "error";
    }
}

// Récupération des articles
try {
    $pdo = getDatabase();
    
    $stmt = $pdo->query("
        SELECT a.*, u.nom_complet as auteur_nom,
               DATE_FORMAT(a.date_creation, '%d/%m/%Y à %H:%i') as date_formatee,
               DATE_FORMAT(a.date_modification, '%d/%m/%Y à %H:%i') as date_modif_formatee
        FROM articles a
        LEFT JOIN utilisateurs u ON a.auteur_id = u.id
        ORDER BY a.date_creation DESC
    ");
    $articles = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Erreur récupération articles : " . $e->getMessage());
    $articles = [];
}

// Fonction pour générer un slug
function generateSlug($string) {
    $string = iconv('UTF-8', 'ASCII//TRANSLIT', $string);
    $string = preg_replace('/[^a-zA-Z0-9\-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    $string = trim($string, '-');
    return strtolower($string);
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
    
    <!-- Éditeur WYSIWYG -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.4.1/tinymce.min.js"></script>
    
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
                <h1 class="text-3xl font-bold text-gray-900">Gestion des Articles</h1>
                <p class="text-gray-600 mt-2">Créez, modifiez et gérez vos articles de blog</p>
            </div>
            <button onclick="openModal('modalAjouter')" class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>Nouvel Article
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
                        <i class="fas fa-file-alt text-purple-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Articles</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= count($articles) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-eye text-green-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Articles Publiés</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?= count(array_filter($articles, function($a) { return $a['statut'] === 'publie'; })) ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-edit text-yellow-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Brouillons</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?= count(array_filter($articles, function($a) { return $a['statut'] === 'brouillon'; })) ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-calendar text-blue-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Ce mois</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?= count(array_filter($articles, function($a) { return date('Y-m', strtotime($a['date_creation'])) === date('Y-m'); })) ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des articles -->
        <div class="bg-white rounded-lg shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Articles</h3>
            </div>
            
            <?php if (!empty($articles)): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Article</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Catégorie</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Auteur</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($articles as $article): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <?php if ($article['image_url']): ?>
                                    <img src="../<?= sanitizeInput($article['image_url'], 'string') ?>" 
                                         alt="Image" class="h-12 w-12 rounded-lg object-cover mr-4">
                                    <?php else: ?>
                                    <div class="h-12 w-12 rounded-lg bg-gray-200 flex items-center justify-center mr-4">
                                        <i class="fas fa-image text-gray-400"></i>
                                    </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">
                                            <?= sanitizeInput($article['titre'], 'string') ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?= sanitizeInput(substr($article['resume'], 0, 80), 'string') ?>...
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                    <?= sanitizeInput(ucfirst($article['categorie']), 'string') ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                    <?= $article['statut'] === 'publie' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                    <?= $article['statut'] === 'publie' ? 'Publié' : 'Brouillon' ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= sanitizeInput($article['auteur_nom'] ?: 'Admin', 'string') ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <div><?= sanitizeInput($article['date_formatee'], 'string') ?></div>
                                <?php if ($article['date_modif_formatee'] !== $article['date_formatee']): ?>
                                <div class="text-xs">Modifié: <?= sanitizeInput($article['date_modif_formatee'], 'string') ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end space-x-2">
                                    <a href="../article.php?slug=<?= $article['slug'] ?>" 
                                       class="text-blue-600 hover:text-blue-900" title="Voir">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button onclick="openEditModal(<?= htmlspecialchars(json_encode($article)) ?>)" 
                                            class="text-purple-600 hover:text-purple-900" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="confirmDelete(<?= $article['id'] ?>, '<?= addslashes($article['titre']) ?>')" 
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
                <i class="fas fa-file-alt text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-600 mb-2">Aucun article</h3>
                <p class="text-gray-500 mb-4">Commencez par créer votre premier article</p>
                <button onclick="openModal('modalAjouter')" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">
                    <i class="fas fa-plus mr-2"></i>Créer un article
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Ajouter Article -->
    <div id="modalAjouter" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-4xl mx-4 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-semibold">Nouvel Article</h3>
                <button onclick="closeModal('modalAjouter')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="ajouter">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Contenu principal -->
                    <div class="lg:col-span-2 space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Titre *</label>
                            <input type="text" name="titre" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Résumé</label>
                            <textarea name="resume" rows="3" 
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" 
                                      placeholder="Résumé court de l'article..."></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Contenu *</label>
                            <textarea name="contenu" id="contenu_ajouter" required 
                                      class="w-full h-96 px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
                        </div>
                    </div>
                    
                    <!-- Sidebar -->
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Image à la une</label>
                            <input type="file" name="image" accept="image/*" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Catégorie</label>
                            <select name="categorie" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="actualites">Actualités</option>
                                <option value="pedagogie">Pédagogie</option>
                                <option value="vie-scolaire">Vie scolaire</option>
                                <option value="sports">Sports</option>
                                <option value="culture">Culture</option>
                                <option value="evenements">Événements</option>
                                <option value="administration">Administration</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                            <select name="statut" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="brouillon">Brouillon</option>
                                <option value="publie">Publié</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Meta Description (SEO)</label>
                            <textarea name="meta_description" rows="3" 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500" 
                                      placeholder="Description pour les moteurs de recherche..."></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 mt-6 pt-6 border-t border-gray-200">
                    <button type="button" onclick="closeModal('modalAjouter')" 
                            class="px-6 py-3 text-gray-600 hover:text-gray-800">
                        Annuler
                    </button>
                    <button type="submit" 
                            class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700">
                        <i class="fas fa-save mr-2"></i>Créer l'article
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Modifier Article -->
    <div id="modalModifier" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-4xl mx-4 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-semibold">Modifier l'Article</h3>
                <button onclick="closeModal('modalModifier')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" enctype="multipart/form-data" id="formModifier">
                <input type="hidden" name="action" value="modifier">
                <input type="hidden" name="article_id" id="edit_article_id">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Contenu principal -->
                    <div class="lg:col-span-2 space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Titre *</label>
                            <input type="text" name="titre" id="edit_titre" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Résumé</label>
                            <textarea name="resume" id="edit_resume" rows="3" 
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Contenu *</label>
                            <textarea name="contenu" id="contenu_modifier" required 
                                      class="w-full h-96 px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
                        </div>
                    </div>
                    
                    <!-- Sidebar -->
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Image actuelle</label>
                            <img id="edit_image_preview" src="" alt="Image actuelle" class="w-full h-32 object-cover rounded-lg mb-2" style="display: none;">
                            <input type="file" name="image" accept="image/*" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <p class="text-xs text-gray-500 mt-1">Laisser vide pour conserver l'image actuelle</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Catégorie</label>
                            <select name="categorie" id="edit_categorie" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="actualites">Actualités</option>
                                <option value="pedagogie">Pédagogie</option>
                                <option value="vie-scolaire">Vie scolaire</option>
                                <option value="sports">Sports</option>
                                <option value="culture">Culture</option>
                                <option value="evenements">Événements</option>
                                <option value="administration">Administration</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                            <select name="statut" id="edit_statut" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="brouillon">Brouillon</option>
                                <option value="publie">Publié</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Meta Description (SEO)</label>
                            <textarea name="meta_description" id="edit_meta_description" rows="3" 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 mt-6 pt-6 border-t border-gray-200">
                    <button type="button" onclick="closeModal('modalModifier')" 
                            class="px-6 py-3 text-gray-600 hover:text-gray-800">
                        Annuler
                    </button>
                    <button type="submit" 
                            class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700">
                        <i class="fas fa-save mr-2"></i>Modifier l'article
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Form de suppression (caché) -->
    <form id="formSupprimer" method="POST" style="display: none;">
        <input type="hidden" name="action" value="supprimer">
        <input type="hidden" name="article_id" id="delete_article_id">
    </form>

    <script>
        // Initialisation de TinyMCE
        tinymce.init({
            selector: '#contenu_ajouter, #contenu_modifier',
            plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount',
            toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image media table | align lineheight | numlist bullist indent outdent | emoticons charmap | removeformat',
            height: 400,
            language: 'fr_FR',
            content_style: 'body { font-family: Inter, sans-serif; font-size: 14px; }',
            branding: false,
            promotion: false
        });

        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function openEditModal(article) {
            document.getElementById('edit_article_id').value = article.id;
            document.getElementById('edit_titre').value = article.titre;
            document.getElementById('edit_resume').value = article.resume || '';
            document.getElementById('edit_categorie').value = article.categorie;
            document.getElementById('edit_statut').value = article.statut;
            document.getElementById('edit_meta_description').value = article.meta_description || '';
            
            // Charger le contenu dans TinyMCE
            tinymce.get('contenu_modifier').setContent(article.contenu || '');
            
            // Afficher l'image actuelle si elle existe
            const imagePreview = document.getElementById('edit_image_preview');
            if (article.image_url) {
                imagePreview.src = '../' + article.image_url;
                imagePreview.style.display = 'block';
            } else {
                imagePreview.style.display = 'none';
            }
            
            openModal('modalModifier');
        }

        function confirmDelete(articleId, titre) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer l'article "${titre}" ?\n\nCette action est irréversible.`)) {
                document.getElementById('delete_article_id').value = articleId;
                document.getElementById('formSupprimer').submit();
            }
        }

        // Fermer les modals avec Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.active').forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });

        // Fermer en cliquant en dehors
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('active');
            }
        });
    </script>
</body>
</html>