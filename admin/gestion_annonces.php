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

$page = 'gestion-annonces';
$pageTitle = 'Gestion des Annonces - Administration';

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
                    $type = sanitizeInput($_POST['type'], 'string');
                    $priorite = sanitizeInput($_POST['priorite'], 'string');
                    $statut = sanitizeInput($_POST['statut'], 'string');
                    $date_debut = sanitizeInput($_POST['date_debut'], 'string');
                    $date_fin = sanitizeInput($_POST['date_fin'], 'string');
                    $cible = sanitizeInput($_POST['cible'], 'string');
                    
                    if (empty($titre) || empty($contenu)) {
                        throw new Exception("Le titre et le contenu sont obligatoires");
                    }
                    
                    // Validation des dates
                    if ($date_debut && $date_fin && strtotime($date_debut) > strtotime($date_fin)) {
                        throw new Exception("La date de début ne peut pas être postérieure à la date de fin");
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO annonces (titre, contenu, type, priorite, statut, date_debut, date_fin, cible, auteur_id, date_creation) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$titre, $contenu, $type, $priorite, $statut, $date_debut ?: null, $date_fin ?: null, $cible, $_SESSION['user_id']]);
                    
                    $message = "Annonce créée avec succès";
                    $message_type = "success";
                    break;
                    
                case 'modifier':
                    $annonce_id = (int)$_POST['annonce_id'];
                    $titre = sanitizeInput($_POST['titre'], 'string');
                    $contenu = sanitizeInput($_POST['contenu'], 'html');
                    $type = sanitizeInput($_POST['type'], 'string');
                    $priorite = sanitizeInput($_POST['priorite'], 'string');
                    $statut = sanitizeInput($_POST['statut'], 'string');
                    $date_debut = sanitizeInput($_POST['date_debut'], 'string');
                    $date_fin = sanitizeInput($_POST['date_fin'], 'string');
                    $cible = sanitizeInput($_POST['cible'], 'string');
                    
                    if (empty($titre) || empty($contenu)) {
                        throw new Exception("Le titre et le contenu sont obligatoires");
                    }
                    
                    // Validation des dates
                    if ($date_debut && $date_fin && strtotime($date_debut) > strtotime($date_fin)) {
                        throw new Exception("La date de début ne peut pas être postérieure à la date de fin");
                    }
                    
                    $stmt = $pdo->prepare("UPDATE annonces SET titre = ?, contenu = ?, type = ?, priorite = ?, statut = ?, date_debut = ?, date_fin = ?, cible = ? WHERE id = ?");
                    $stmt->execute([$titre, $contenu, $type, $priorite, $statut, $date_debut ?: null, $date_fin ?: null, $cible, $annonce_id]);
                    
                    $message = "Annonce modifiée avec succès";
                    $message_type = "success";
                    break;
                    
                case 'supprimer':
                    $annonce_id = (int)$_POST['annonce_id'];
                    
                    $stmt = $pdo->prepare("DELETE FROM annonces WHERE id = ?");
                    $stmt->execute([$annonce_id]);
                    
                    $message = "Annonce supprimée avec succès";
                    $message_type = "success";
                    break;
                    
                case 'changer_statut':
                    $annonce_id = (int)$_POST['annonce_id'];
                    $nouveau_statut = sanitizeInput($_POST['nouveau_statut'], 'string');
                    
                    $stmt = $pdo->prepare("UPDATE annonces SET statut = ? WHERE id = ?");
                    $stmt->execute([$nouveau_statut, $annonce_id]);
                    
                    $message = "Statut modifié avec succès";
                    $message_type = "success";
                    break;
            }
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
        $message_type = "error";
    }
}

// Récupération des annonces
try {
    $pdo = getDatabase();
    
    $stmt = $pdo->query("
        SELECT a.*, u.nom_complet as auteur_nom,
               DATE_FORMAT(a.date_creation, '%d/%m/%Y à %H:%i') as date_formatee,
               DATE_FORMAT(a.date_debut, '%d/%m/%Y %H:%i') as date_debut_formatee,
               DATE_FORMAT(a.date_fin, '%d/%m/%Y %H:%i') as date_fin_formatee,
               CASE 
                   WHEN a.date_debut IS NOT NULL AND a.date_debut > NOW() THEN 'programmee'
                   WHEN a.date_fin IS NOT NULL AND a.date_fin < NOW() THEN 'expiree'
                   ELSE 'active'
               END as statut_temporel
        FROM annonces a
        LEFT JOIN utilisateurs u ON a.auteur_id = u.id
        ORDER BY a.priorite DESC, a.date_creation DESC
    ");
    $annonces = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Erreur récupération annonces : " . $e->getMessage());
    $annonces = [];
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.4.1/tinymce.min.js"></script>
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        .modal { display: none; }
        .modal.active { display: flex; }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/admin_nav.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Gestion des Annonces</h1>
                <p class="text-gray-600 mt-2">Créez, modifiez et gérez vos annonces importantes</p>
            </div>
            <button onclick="openModal('modalAjouter')" class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>Nouvelle Annonce
            </button>
        </div>

        <?php if ($message): ?>
        <div class="mb-6 p-4 rounded-lg <?= $message_type === 'success' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200' ?>">
            <i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mr-2"></i>
            <?= sanitizeInput($message, 'string') ?>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-times-circle text-red-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Expirées</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?= count(array_filter($annonces, function($a) { return $a['statut_temporel'] === 'expiree'; })) ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-orange-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Urgentes</p>
                        <p class="text-2xl font-semibold text-gray-900">
                            <?= count(array_filter($annonces, function($a) { return $a['priorite'] === 'urgent'; })) ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
            <div class="flex flex-wrap gap-2">
                <button onclick="filterAnnonces('all')" class="filter-btn active px-4 py-2 rounded-lg text-sm font-medium bg-purple-100 text-purple-700">
                    Toutes
                </button>
                <button onclick="filterAnnonces('active')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200">
                    Actives
                </button>
                <button onclick="filterAnnonces('programmee')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200">
                    Programmées
                </button>
                <button onclick="filterAnnonces('expiree')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200">
                    Expirées
                </button>
                <button onclick="filterAnnonces('urgent')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200">
                    Urgentes
                </button>
            </div>
        </div>

        <div class="space-y-4">
            <?php if (!empty($annonces)): ?>
            <?php foreach ($annonces as $annonce): ?>
            <div class="annonce-item bg-white rounded-lg shadow-sm border-l-4 
                <?php 
                switch($annonce['priorite']) {
                    case 'urgent': echo 'border-red-500'; break;
                    case 'haute': echo 'border-orange-500'; break;
                    case 'moyenne': echo 'border-yellow-500'; break;
                    default: echo 'border-blue-500';
                }
                ?>" 
                data-status="<?= $annonce['statut_temporel'] ?>" 
                data-priority="<?= $annonce['priorite'] ?>">
                
                <div class="p-6">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center space-x-3 mb-3">
                                <h3 class="text-lg font-semibold text-gray-900">
                                    <?= sanitizeInput($annonce['titre'], 'string') ?>
                                </h3>
                                
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                    <?php 
                                    switch($annonce['statut']) {
                                        case 'publiee': echo 'bg-green-100 text-green-800'; break;
                                        case 'brouillon': echo 'bg-yellow-100 text-yellow-800'; break;
                                        case 'archivee': echo 'bg-gray-100 text-gray-800'; break;
                                    }
                                    ?>">
                                    <?= ucfirst($annonce['statut']) ?>
                                </span>
                                
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                    <?php 
                                    switch($annonce['statut_temporel']) {
                                        case 'active': echo 'bg-green-100 text-green-800'; break;
                                        case 'programmee': echo 'bg-blue-100 text-blue-800'; break;
                                        case 'expiree': echo 'bg-red-100 text-red-800'; break;
                                    }
                                    ?>">
                                    <?php 
                                    switch($annonce['statut_temporel']) {
                                        case 'active': echo 'Active'; break;
                                        case 'programmee': echo 'Programmée'; break;
                                        case 'expiree': echo 'Expirée'; break;
                                    }
                                    ?>
                                </span>
                                
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                    <?= ucfirst($annonce['type']) ?>
                                </span>
                                
                                <?php if ($annonce['priorite'] === 'urgent'): ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    <i class="fas fa-exclamation-triangle mr-1"></i>Urgent
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="text-gray-600 mb-4">
                                <?= sanitizeInput(strip_tags($annonce['contenu']), 'string') ?>
                            </div>
                            
                            <div class="flex items-center text-sm text-gray-500 space-x-4">
                                <div class="flex items-center">
                                    <i class="fas fa-user mr-1"></i>
                                    <?= sanitizeInput($annonce['auteur_nom'] ?: 'Admin', 'string') ?>
                                </div>
                                
                                <div class="flex items-center">
                                    <i class="fas fa-calendar mr-1"></i>
                                    <?= sanitizeInput($annonce['date_formatee'], 'string') ?>
                                </div>
                                
                                <?php if ($annonce['date_debut_formatee']): ?>
                                <div class="flex items-center">
                                    <i class="fas fa-play mr-1"></i>
                                    Début: <?= sanitizeInput($annonce['date_debut_formatee'], 'string') ?>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($annonce['date_fin_formatee']): ?>
                                <div class="flex items-center">
                                    <i class="fas fa-stop mr-1"></i>
                                    Fin: <?= sanitizeInput($annonce['date_fin_formatee'], 'string') ?>
                                </div>
                                <?php endif; ?>
                                
                                <div class="flex items-center">
                                    <i class="fas fa-users mr-1"></i>
                                    <?= ucfirst($annonce['cible']) ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex items-center space-x-2 ml-6">
                            <?php if ($annonce['statut'] === 'publiee'): ?>
                            <button onclick="changerStatut(<?= $annonce['id'] ?>, 'brouillon')" 
                                    class="text-yellow-600 hover:text-yellow-800" title="Mettre en brouillon">
                                <i class="fas fa-pause"></i>
                            </button>
                            <?php else: ?>
                            <button onclick="changerStatut(<?= $annonce['id'] ?>, 'publiee')" 
                                    class="text-green-600 hover:text-green-800" title="Publier">
                                <i class="fas fa-play"></i>
                            </button>
                            <?php endif; ?>
                            
                            <button onclick="openEditModal(<?= htmlspecialchars(json_encode($annonce)) ?>)" 
                                    class="text-purple-600 hover:text-purple-900" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </button>
                            
                            <button onclick="confirmDelete(<?= $annonce['id'] ?>, '<?= addslashes($annonce['titre']) ?>')" 
                                    class="text-red-600 hover:text-red-900" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php else: ?>
            <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                <i class="fas fa-bullhorn text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-600 mb-2">Aucune annonce</h3>
                <p class="text-gray-500 mb-4">Commencez par créer votre première annonce</p>
                <button onclick="openModal('modalAjouter')" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">
                    <i class="fas fa-plus mr-2"></i>Créer une annonce
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="modalAjouter" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-3xl mx-4 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-semibold">Nouvelle Annonce</h3>
                <button onclick="closeModal('modalAjouter')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="ajouter">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Titre *</label>
                            <input type="text" name="titre" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Contenu *</label>
                            <textarea name="contenu" id="contenu_ajouter" required 
                                      class="w-full h-64 px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
                        </div>
                    </div>
                    
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                            <select name="type" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="information">Information</option>
                                <option value="urgent">Urgent</option>
                                <option value="evenement">Événement</option>
                                <option value="rappel">Rappel</option>
                                <option value="maintenance">Maintenance</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Priorité</label>
                            <select name="priorite" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="normale">Normale</option>
                                <option value="moyenne">Moyenne</option>
                                <option value="haute">Haute</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Cible</label>
                            <select name="cible" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="tous">Tous</option>
                                <option value="eleves">Élèves</option>
                                <option value="parents">Parents</option>
                                <option value="enseignants">Enseignants</option>
                                <option value="administration">Administration</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                            <select name="statut" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="brouillon">Brouillon</option>
                                <option value="publiee">Publiée</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date de début (optionnel)</label>
                            <input type="datetime-local" name="date_debut" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date de fin (optionnel)</label>
                            <input type="datetime-local" name="date_fin" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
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
                        <i class="fas fa-save mr-2"></i>Créer l'annonce
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalModifier" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-3xl mx-4 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-semibold">Modifier l'Annonce</h3>
                <button onclick="closeModal('modalModifier')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" id="formModifier">
                <input type="hidden" name="action" value="modifier">
                <input type="hidden" name="annonce_id" id="edit_annonce_id">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Titre *</label>
                            <input type="text" name="titre" id="edit_titre" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Contenu *</label>
                            <textarea name="contenu" id="contenu_modifier" required 
                                      class="w-full h-64 px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
                        </div>
                    </div>
                    
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                            <select name="type" id="edit_type" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="information">Information</option>
                                <option value="urgent">Urgent</option>
                                <option value="evenement">Événement</option>
                                <option value="rappel">Rappel</option>
                                <option value="maintenance">Maintenance</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Priorité</label>
                            <select name="priorite" id="edit_priorite" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="normale">Normale</option>
                                <option value="moyenne">Moyenne</option>
                                <option value="haute">Haute</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Cible</label>
                            <select name="cible" id="edit_cible" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="tous">Tous</option>
                                <option value="eleves">Élèves</option>
                                <option value="parents">Parents</option>
                                <option value="enseignants">Enseignants</option>
                                <option value="administration">Administration</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                            <select name="statut" id="edit_statut" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="brouillon">Brouillon</option>
                                <option value="publiee">Publiée</option>
                                <option value="archivee">Archivée</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date de début</label>
                            <input type="datetime-local" name="date_debut" id="edit_date_debut" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date de fin</label>
                            <input type="datetime-local" name="date_fin" id="edit_date_fin" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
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
                        <i class="fas fa-save mr-2"></i>Enregistrer les modifications
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="modalDelete" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="text-center">
                <i class="fas fa-exclamation-circle text-red-500 text-6xl mb-4"></i>
                <h3 class="text-xl font-semibold mb-2">Supprimer l'annonce</h3>
                <p class="text-gray-600 mb-6">Êtes-vous sûr de vouloir supprimer l'annonce "<span id="delete_titre" class="font-bold"></span>" ? Cette action est irréversible.</p>
            </div>
            <div class="flex justify-center space-x-4">
                <button onclick="closeModal('modalDelete')" class="px-6 py-3 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 transition-colors">
                    Annuler
                </button>
                <form method="POST" id="formDelete">
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="annonce_id" id="delete_annonce_id">
                    <button type="submit" class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 transition-colors">
                        Supprimer
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        tinymce.init({
            selector: '#contenu_ajouter, #contenu_modifier',
            plugins: 'advlist autolink lists link image charmap print preview anchor',
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help'
        });

        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        function openEditModal(annonce) {
            // Remplir les champs du formulaire de modification
            document.getElementById('edit_annonce_id').value = annonce.id;
            document.getElementById('edit_titre').value = annonce.titre;
            
            // Mettre à jour le contenu de l'éditeur TinyMCE
            if (tinymce.get('contenu_modifier')) {
                tinymce.get('contenu_modifier').setContent(annonce.contenu);
            }
            
            document.getElementById('edit_type').value = annonce.type;
            document.getElementById('edit_priorite').value = annonce.priorite;
            document.getElementById('edit_cible').value = annonce.cible;
            document.getElementById('edit_statut').value = annonce.statut;
            
            // Formatage des dates
            const dateDebut = annonce.date_debut ? new Date(annonce.date_debut + 'Z').toISOString().slice(0, 16) : '';
            const dateFin = annonce.date_fin ? new Date(annonce.date_fin + 'Z').toISOString().slice(0, 16) : '';
            
            document.getElementById('edit_date_debut').value = dateDebut;
            document.getElementById('edit_date_fin').value = dateFin;

            openModal('modalModifier');
        }

        function confirmDelete(id, titre) {
            document.getElementById('delete_annonce_id').value = id;
            document.getElementById('delete_titre').innerText = titre;
            openModal('modalDelete');
        }

        function changerStatut(id, statut) {
            if (confirm("Êtes-vous sûr de vouloir changer le statut de cette annonce ?")) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'changer_statut';
                form.appendChild(actionInput);
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'annonce_id';
                idInput.value = id;
                form.appendChild(idInput);
                
                const statutInput = document.createElement('input');
                statutInput.type = 'hidden';
                statutInput.name = 'nouveau_statut';
                statutInput.value = statut;
                form.appendChild(statutInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        function filterAnnonces(filter) {
            const btns = document.querySelectorAll('.filter-btn');
            btns.forEach(btn => btn.classList.remove('active', 'bg-purple-100', 'text-purple-700', 'hover:bg-gray-200'));
            btns.forEach(btn => btn.classList.add('bg-gray-100', 'text-gray-700', 'hover:bg-gray-200'));
            
            event.target.classList.add('active', 'bg-purple-100', 'text-purple-700');
            event.target.classList.remove('bg-gray-100', 'text-gray-700', 'hover:bg-gray-200');

            const annonces = document.querySelectorAll('.annonce-item');
            annonces.forEach(annonce => {
                const status = annonce.dataset.status;
                const priority = annonce.dataset.priority;
                
                if (filter === 'all' || status === filter || (filter === 'urgent' && priority === 'urgent')) {
                    annonce.style.display = 'block';
                } else {
                    annonce.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>