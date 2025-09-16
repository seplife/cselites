<?php
// Démarrage de la session
session_start();

// Configuration
header('Content-Type: application/json');

// Vérification des permissions
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/security.php';

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

try {
    $pdo = getDatabase();
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'toggle_album_status':
            $album_id = (int)$_POST['album_id'];
            $new_status = $_POST['new_status'] === 'public' ? 'public' : 'brouillon';
            
            $stmt = $pdo->prepare("UPDATE albums SET statut = ? WHERE id = ?");
            $stmt->execute([$new_status, $album_id]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Statut de l\'album modifié',
                'new_status' => $new_status
            ]);
            break;
            
        case 'toggle_photo_status':
            $photo_id = (int)$_POST['photo_id'];
            $new_status = $_POST['new_status'] === 'active' ? 'active' : 'inactive';
            
            $stmt = $pdo->prepare("UPDATE photos SET statut = ? WHERE id = ?");
            $stmt->execute([$new_status, $photo_id]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Statut de la photo modifié',
                'new_status' => $new_status
            ]);
            break;
            
        case 'set_photo_cover':
            $photo_id = (int)$_POST['photo_id'];
            $album_id = (int)$_POST['album_id'];
            
            // Retirer le statut de couverture de toutes les photos de l'album
            $stmt = $pdo->prepare("UPDATE photos SET photo_couverture = 0 WHERE album_id = ?");
            $stmt->execute([$album_id]);
            
            // Définir la nouvelle photo de couverture
            $stmt = $pdo->prepare("UPDATE photos SET photo_couverture = 1 WHERE id = ?");
            $stmt->execute([$photo_id]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Photo de couverture définie'
            ]);
            break;
            
        case 'delete_multiple_photos':
            $photo_ids = $_POST['photo_ids'] ?? '';
            $ids = array_filter(array_map('intval', explode(',', $photo_ids)));
            
            if (empty($ids)) {
                throw new Exception('Aucune photo sélectionnée');
            }
            
            // Récupérer les URLs des photos pour les supprimer du serveur
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            $stmt = $pdo->prepare("SELECT url FROM photos WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $photos = $stmt->fetchAll();
            
            // Supprimer les fichiers
            foreach ($photos as $photo) {
                $file_path = '../' . $photo['url'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            
            // Supprimer de la base de données
            $stmt = $pdo->prepare("DELETE FROM photos WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            
            echo json_encode([
                'success' => true, 
                'message' => count($ids) . ' photo(s) supprimée(s)'
            ]);
            break;
            
        case 'toggle_article_status':
            $article_id = (int)$_POST['article_id'];
            $new_status = $_POST['new_status'] === 'publie' ? 'publie' : 'brouillon';
            
            $stmt = $pdo->prepare("UPDATE articles SET statut = ?, date_modification = NOW() WHERE id = ?");
            $stmt->execute([$new_status, $article_id]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Statut de l\'article modifié',
                'new_status' => $new_status
            ]);
            break;
            
        case 'toggle_annonce_status':
            $annonce_id = (int)$_POST['annonce_id'];
            $new_status = $_POST['new_status'] === 'publiee' ? 'publiee' : 'brouillon';
            
            $stmt = $pdo->prepare("UPDATE annonces SET statut = ? WHERE id = ?");
            $stmt->execute([$new_status, $annonce_id]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Statut de l\'annonce modifié',
                'new_status' => $new_status
            ]);
            break;
            
        case 'get_stats':
            // Récupération des statistiques générales
            $stats = [];
            
            // Albums
            $stmt = $pdo->query("SELECT COUNT(*) as total, 
                                       SUM(CASE WHEN statut = 'public' THEN 1 ELSE 0 END) as publics
                                FROM albums");
            $stats['albums'] = $stmt->fetch();
            
            // Photos
            $stmt = $pdo->query("SELECT COUNT(*) as total, 
                                       SUM(CASE WHEN statut = 'active' THEN 1 ELSE 0 END) as actives
                                FROM photos");
            $stats['photos'] = $stmt->fetch();
            
            // Articles
            $stmt = $pdo->query("SELECT COUNT(*) as total, 
                                       SUM(CASE WHEN statut = 'publie' THEN 1 ELSE 0 END) as publies
                                FROM articles");
            $stats['articles'] = $stmt->fetch();
            
            // Annonces
            $stmt = $pdo->query("SELECT COUNT(*) as total, 
                                       SUM(CASE WHEN statut = 'publiee' THEN 1 ELSE 0 END) as publiees
                                FROM annonces");
            $stats['annonces'] = $stmt->fetch();
            
            echo json_encode([
                'success' => true, 
                'stats' => $stats
            ]);
            break;
            
        case 'upload_photo':
            if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Aucun fichier uploadé ou erreur d\'upload');
            }
            
            $album_id = (int)$_POST['album_id'];
            if (!$album_id) {
                throw new Exception('Album non spécifié');
            }
            
            $upload_dir = '../uploads/photos/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Vérifications
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            $file_type = mime_content_type($_FILES['photo']['tmp_name']);
            
            if (!in_array($file_type, $allowed_types)) {
                throw new Exception('Type de fichier non autorisé');
            }
            
            if ($_FILES['photo']['size'] > 10 * 1024 * 1024) { // 10MB max
                throw new Exception('Fichier trop volumineux (10MB max)');
            }
            
            // Générer un nom unique
            $extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $new_name = uniqid() . '_' . time() . '.' . $extension;
            $upload_path = $upload_dir . $new_name;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                // Enregistrer en base
                $url = 'uploads/photos/' . $new_name;
                $titre = sanitizeInput($_POST['titre'] ?? '', 'string');
                $description = sanitizeInput($_POST['description'] ?? '', 'string');
                
                $stmt = $pdo->prepare("INSERT INTO photos (album_id, titre, description, url, statut, date_upload) VALUES (?, ?, ?, ?, 'active', NOW())");
                $stmt->execute([$album_id, $titre, $description, $url]);
                
                $photo_id = $pdo->lastInsertId();
                
                echo json_encode([
                    'success' => true, 
                    'message' => 'Photo uploadée avec succès',
                    'photo_id' => $photo_id,
                    'url' => $url
                ]);
            } else {
                throw new Exception('Erreur lors de l\'upload');
            }
            break;
            
        case 'reorder_photos':
            $photo_orders = json_decode($_POST['photo_orders'], true);
            
            if (!is_array($photo_orders)) {
                throw new Exception('Données invalides');
            }
            
            $pdo->beginTransaction();
            
            foreach ($photo_orders as $order_data) {
                $photo_id = (int)$order_data['id'];
                $ordre = (int)$order_data['ordre'];
                
                $stmt = $pdo->prepare("UPDATE photos SET ordre = ? WHERE id = ?");
                $stmt->execute([$ordre, $photo_id]);
            }
            
            $pdo->commit();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Ordre des photos mis à jour'
            ]);
            break;
            
        default:
            throw new Exception('Action non reconnue');
    }
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}
?>