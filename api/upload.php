<?php
// =====================================
// api/upload.php
// API pour l'upload sécurisé de fichiers
// =====================================

header('Content-Type: application/json');
session_start();

require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/security.php';

// Vérifier l'authentification
if (!estConnecte()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non autorisé']);
    exit;
}

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

// Vérifier le token CSRF
if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Token CSRF invalide']);
    logSecurityEvent('UPLOAD_CSRF_FAILURE', 'Token CSRF invalide pour upload', 'warning');
    exit;
}

// Vérifier le rate limiting
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!checkRateLimit($ip . '_upload', 10, 600)) { // 10 uploads par 10 minutes
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Trop d\'uploads. Veuillez patienter.']);
    exit;
}

// Vérifier qu'un fichier a été uploadé
if (!isset($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Aucun fichier fourni']);
    exit;
}

$file = $_FILES['file'];
$uploadType = sanitizeInput($_POST['type'] ?? 'general', 'string');
$allowedTypes = sanitizeInput($_POST['allowed_types'] ?? 'image', 'string');
$description = sanitizeInput($_POST['description'] ?? '', 'string');

// Configuration des types de fichiers autorisés
$allowedExtensions = [];
$maxFileSize = 5 * 1024 * 1024; // 5MB par défaut

switch ($allowedTypes) {
    case 'image':
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $maxFileSize = 5 * 1024 * 1024; // 5MB
        break;
    case 'document':
        $allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
        $maxFileSize = 10 * 1024 * 1024; // 10MB
        break;
    case 'audio':
        $allowedExtensions = ['mp3', 'wav', 'ogg'];
        $maxFileSize = 20 * 1024 * 1024; // 20MB
        break;
    case 'video':
        $allowedExtensions = ['mp4', 'avi', 'mov', 'wmv'];
        $maxFileSize = 100 * 1024 * 1024; // 100MB
        break;
    case 'all':
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];
        $maxFileSize = 10 * 1024 * 1024; // 10MB
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Type de fichier non supporté']);
        exit;
}

// Validation du fichier
$errors = validateFileUpload($file, $allowedExtensions, $maxFileSize);

if (!empty($errors)) {
    echo json_encode(['success' => false, 'error' => implode(', ', $errors)]);
    logSecurityEvent('UPLOAD_VALIDATION_FAILED', implode(', ', $errors), 'warning');
    exit;
}

try {
    // Informations sur le fichier
    $originalName = sanitizeInput($file['name'], 'string');
    $fileSize = $file['size'];
    $fileType = $file['type'];
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    
    // Génération d'un nom de fichier sécurisé
    $fileName = uniqid('file_', true) . '_' . time() . '.' . $extension;
    
    // Détermination du dossier de destination
    $baseUploadDir = '../uploads/';
    $uploadDir = $baseUploadDir . $uploadType . '/' . date('Y/m/');
    
    // Créer les dossiers si nécessaire
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            throw new Exception('Impossible de créer le dossier de destination');
        }
    }
    
    $filePath = $uploadDir . $fileName;
    $relativeFilePath = str_replace('../', '', $filePath);
    
    // Vérifications de sécurité supplémentaires
    
    // 1. Vérification du type MIME réel
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $realMimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowedMimeTypes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg',
        'mp4' => 'video/mp4',
        'avi' => 'video/x-msvideo',
        'mov' => 'video/quicktime'
    ];
    
    if (isset($allowedMimeTypes[$extension]) && $realMimeType !== $allowedMimeTypes[$extension]) {
        throw new Exception('Le contenu du fichier ne correspond pas à son extension');
    }
    
    // 2. Scan antivirus basique (vérification de signatures malveillantes)
    $fileContent = file_get_contents($file['tmp_name']);
    $maliciousSignatures = [
        '<?php', '<%', '<script', 'javascript:', 'vbscript:', 'onload=', 'onerror=',
        'eval(', 'exec(', 'system(', 'shell_exec', 'passthru', 'file_get_contents'
    ];
    
    foreach ($maliciousSignatures as $signature) {
        if (stripos($fileContent, $signature) !== false) {
            logSecurityEvent('UPLOAD_MALICIOUS_CONTENT', "Signature malveillante détectée: $signature", 'critical');
            throw new Exception('Contenu potentiellement malveillant détecté');
        }
    }
    
    // 3. Vérification de la taille d'image pour les images
    if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        $imageInfo = getimagesize($file['tmp_name']);
        if ($imageInfo === false) {
            throw new Exception('Fichier image corrompu');
        }
        
        $width = $imageInfo[0];
        $height = $imageInfo[1];
        
        // Limiter la taille des images (max 5000x5000 pixels)
        if ($width > 5000 || $height > 5000) {
            throw new Exception('Image trop grande (max 5000x5000 pixels)');
        }
    }
    
    // Déplacer le fichier
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        throw new Exception('Impossible de déplacer le fichier');
    }
    
    // Définir les permissions appropriées
    chmod($filePath, 0644);
    
    // Enregistrement en base de données
    $pdo = getDatabase();
    $stmt = $pdo->prepare("
        INSERT INTO fichiers_uploads (
            nom_original, nom_fichier, chemin_fichier, type_mime, taille, 
            type_upload, uploade_par, description, date_upload, statut
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'actif')
    ");
    
    $result = $stmt->execute([
        $originalName,
        $fileName,
        $relativeFilePath,
        $realMimeType,
        $fileSize,
        $uploadType,
        $_SESSION['user_id'],
        $description
    ]);
    
    if (!$result) {
        // Supprimer le fichier si l'enregistrement en base a échoué
        unlink($filePath);
        throw new Exception('Erreur lors de l\'enregistrement en base de données');
    }
    
    $fileId = $pdo->lastInsertId();
    
    // Générer l'URL d'accès
    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
    $fileUrl = $baseUrl . '/' . $relativeFilePath;
    
    // Traitement spécial pour les images (génération de miniatures)
    $thumbnailUrl = null;
    if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
        $thumbnailPath = generateThumbnail($filePath, $uploadDir, $fileName);
        if ($thumbnailPath) {
            $thumbnailUrl = $baseUrl . '/' . str_replace('../', '', $thumbnailPath);
        }
    }
    
    // Log de l'activité
    logSecurityEvent('FILE_UPLOADED', "Fichier: $originalName, Type: $uploadType, Taille: " . formatBytes($fileSize), 'info');
    
    // Réponse de succès
    echo json_encode([
        'success' => true,
        'data' => [
            'file_id' => $fileId,
            'original_name' => $originalName,
            'file_name' => $fileName,
            'file_path' => $relativeFilePath,
            'file_url' => $fileUrl,
            'thumbnail_url' => $thumbnailUrl,
            'file_size' => $fileSize,
            'file_size_formatted' => formatBytes($fileSize),
            'mime_type' => $realMimeType,
            'upload_type' => $uploadType,
            'upload_date' => date('Y-m-d H:i:s')
        ],
        'message' => 'Fichier uploadé avec succès'
    ]);
    
} catch (Exception $e) {
    // Nettoyer en cas d'erreur
    if (isset($filePath) && file_exists($filePath)) {
        unlink($filePath);
    }
    
    error_log("Erreur upload : " . $e->getMessage());
    logSecurityEvent('UPLOAD_ERROR', $e->getMessage(), 'error');
    
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

/**
 * Génère une miniature pour les images
 */
function generateThumbnail($originalPath, $uploadDir, $fileName) {
    try {
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $thumbnailDir = $uploadDir . 'thumbnails/';
        
        if (!is_dir($thumbnailDir)) {
            mkdir($thumbnailDir, 0755, true);
        }
        
        $thumbnailName = 'thumb_' . $fileName;
        $thumbnailPath = $thumbnailDir . $thumbnailName;
        
        // Dimensions de la miniature
        $thumbWidth = 300;
        $thumbHeight = 300;
        
        // Charger l'image selon son type
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                $source = imagecreatefromjpeg($originalPath);
                break;
            case 'png':
                $source = imagecreatefrompng($originalPath);
                break;
            case 'gif':
                $source = imagecreatefromgif($originalPath);
                break;
            default:
                return null;
        }
        
        if (!$source) {
            return null;
        }
        
        // Dimensions originales
        $originalWidth = imagesx($source);
        $originalHeight = imagesy($source);
        
        // Calculer les nouvelles dimensions en gardant le ratio
        $ratio = min($thumbWidth / $originalWidth, $thumbHeight / $originalHeight);
        $newWidth = round($originalWidth * $ratio);
        $newHeight = round($originalHeight * $ratio);
        
        // Créer la miniature
        $thumbnail = imagecreatetruecolor($newWidth, $newHeight);
        
        // Préserver la transparence pour PNG et GIF
        if ($extension === 'png' || $extension === 'gif') {
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
            $transparent = imagecolorallocatealpha($thumbnail, 255, 255, 255, 127);
            imagefill($thumbnail, 0, 0, $transparent);
        }
        
        // Redimensionner
        imagecopyresampled($thumbnail, $source, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);
        
        // Sauvegarder la miniature
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                imagejpeg($thumbnail, $thumbnailPath, 85);
                break;
            case 'png':
                imagepng($thumbnail, $thumbnailPath, 8);
                break;
            case 'gif':
                imagegif($thumbnail, $thumbnailPath);
                break;
        }
        
        // Libérer la mémoire
        imagedestroy($source);
        imagedestroy($thumbnail);
        
        return $thumbnailPath;
        
    } catch (Exception $e) {
        error_log("Erreur génération miniature : " . $e->getMessage());
        return null;
    }
}

/**
 * Formate la taille des fichiers
 */
function formatBytes($size, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $base = log($size, 1024);
    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $units[floor($base)];
}
?>