<?php
// =====================================
// logs.php - Page de visualisation des logs d'activité
// =====================================

session_start();

// Inclure les fichiers nécessaires
require_once 'config/database.php';
require_once 'includes/security.php';
require_once 'includes/functions.php';

// Vérifier les droits (admin ou enseignant)
if (!estConnecte() || !in_array(getTypeUtilisateur(), ['admin', 'enseignant'])) {
    header('Location: login.php?error=access_denied');
    exit;
}

$pageTitle = 'Journal d\'activité - CSED';
$currentUser = $_SESSION['user_id'] ?? null;
$userType = getTypeUtilisateur() ?? '';

// Paramètres de pagination et filtrage
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 25;
$offset = ($page - 1) * $limit;

// Filtres
$filterUser = $_GET['user'] ?? '';
$filterAction = $_GET['action'] ?? '';
$filterDate = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

try {
    $pdo = getDatabase();
    
    // Construction de la requête avec filtres
    $whereConditions = [];
    $params = [];
    
    // Filtre par utilisateur (seulement pour admin)
    if ($filterUser && $userType === 'admin') {
        $whereConditions[] = "al.user_id = ?";
        $params[] = $filterUser;
    } elseif ($userType === 'enseignant') {
        // Les enseignants ne voient que leurs propres logs
        $whereConditions[] = "al.user_id = ?";
        $params[] = $currentUser;
    }
    
    // Filtre par action
    if ($filterAction) {
        $whereConditions[] = "al.action = ?";
        $params[] = $filterAction;
    }
    
    // Filtre par date
    if ($filterDate) {
        $whereConditions[] = "DATE(al.created_at) = ?";
        $params[] = $filterDate;
    }
    
    // Recherche textuelle
    if ($search) {
        $whereConditions[] = "(al.description LIKE ? OR al.action LIKE ? OR CONCAT(u.prenoms, ' ', u.nom) LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";
    
    // Requête principale pour les logs
    $logsQuery = "
        SELECT 
            al.*,
            u.prenoms,
            u.nom,
            u.email,
            u.type_utilisateur,
            COUNT(*) OVER() as total_count
        FROM activity_logs al
        LEFT JOIN utilisateurs u ON al.user_id = u.id
        $whereClause
        ORDER BY al.created_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($logsQuery);
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalLogs = !empty($logs) ? $logs[0]['total_count'] ?? 0 : 0;
    $totalPages = ceil($totalLogs / $limit);
    
    // Statistiques rapides
    $statsQuery = "
        SELECT 
            COUNT(*) as total_today,
            COUNT(CASE WHEN al.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as total_week,
            COUNT(DISTINCT al.user_id) as unique_users,
            COUNT(CASE WHEN al.action = 'login' THEN 1 END) as total_logins
        FROM activity_logs al
        WHERE DATE(al.created_at) = CURDATE()
    ";
    
    if ($userType === 'enseignant') {
        $statsQuery = str_replace('WHERE DATE(al.created_at)', 'WHERE al.user_id = ? AND DATE(al.created_at)', $statsQuery);
        $stmt = $pdo->prepare($statsQuery);
        $stmt->execute([$currentUser]);
    } else {
        $stmt = $pdo->query($statsQuery);
    }
    
    $stats = $stmt->fetch(PDO::FETCH_ASSOC) ?? ['total_today'=>0,'total_week'=>0,'unique_users'=>0,'total_logins'=>0];
    
    // Actions disponibles pour les filtres
    $actionsQuery = "SELECT DISTINCT action FROM activity_logs ORDER BY action";
    if ($userType === 'enseignant') {
        $actionsQuery = "SELECT DISTINCT action FROM activity_logs WHERE user_id = ? ORDER BY action";
        $stmt = $pdo->prepare($actionsQuery);
        $stmt->execute([$currentUser]);
    } else {
        $stmt = $pdo->query($actionsQuery);
    }
    $availableActions = $stmt->fetchAll(PDO::FETCH_COLUMN) ?? [];
    
    // Utilisateurs pour le filtre (admin seulement)
    $users = [];
    if ($userType === 'admin') {
        $usersQuery = "
            SELECT DISTINCT u.id, u.prenoms, u.nom, u.type_utilisateur
            FROM utilisateurs u
            INNER JOIN activity_logs al ON u.id = al.user_id
            ORDER BY u.nom, u.prenoms
        ";
        $stmt = $pdo->query($usersQuery);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
    }
    
} catch (Exception $e) {
    error_log("Erreur page logs: " . $e->getMessage());
    $logs = [];
    $stats = ['total_today' => 0, 'total_week' => 0, 'unique_users' => 0, 'total_logins' => 0];
    $availableActions = [];
    $users = [];
    $totalLogs = 0;
    $totalPages = 1;
    addMessage("Erreur lors du chargement des journaux d'activité", 'error');
}

// Fonction pour formater les détails JSON
function formatDetails($details) {
    if (empty($details)) return '';
    
    $data = json_decode($details, true);
    if (json_last_error() !== JSON_ERROR_NONE) return $details;
    
    $formatted = [];
    foreach ($data as $key => $value) {
        if (is_array($value)) {
            $value = implode(', ', $value);
        }
        $formatted[] = ucfirst($key) . ': ' . $value;
    }
    
    return implode(' | ', $formatted);
}

// Fonction pour obtenir l'icône selon l'action
function getActionIcon($action) {
    $icons = [
        'login' => 'fa-sign-in-alt text-green-600',
        'logout' => 'fa-sign-out-alt text-red-600',
        'create' => 'fa-plus-circle text-blue-600',
        'update' => 'fa-edit text-yellow-600',
        'delete' => 'fa-trash text-red-600',
        'view' => 'fa-eye text-gray-600',
        'dashboard_access' => 'fa-tachometer-alt text-purple-600',
        'upload' => 'fa-upload text-indigo-600',
        'download' => 'fa-download text-green-600',
        'error' => 'fa-exclamation-triangle text-red-600'
    ];
    
    return $icons[$action] ?? 'fa-info-circle text-gray-600';
}

// Fonction pour formater l'action
function formatAction($action) {
    $actions = [
        'login' => 'Connexion',
        'logout' => 'Déconnexion',
        'create' => 'Création',
        'update' => 'Modification',
        'delete' => 'Suppression',
        'view' => 'Consultation',
        'dashboard_access' => 'Accès tableau de bord',
        'upload' => 'Téléchargement',
        'download' => 'Téléchargement',
        'error' => 'Erreur'
    ];
    
    return $actions[$action] ?? ucfirst(str_replace('_', ' ', $action));
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= securiser($pageTitle) ?></title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .log-item {
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        .log-item:hover {
            background: rgba(59, 130, 246, 0.05);
            border-left-color: #3b82f6;
            transform: translateX(2px);
        }
        .animate-fade-in {
            animation: fadeIn 0.6s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .custom-scrollbar {
            scrollbar-width: thin;
            scrollbar-color: rgba(156, 163, 175, 0.5) transparent;
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: rgba(156, 163, 175, 0.5);
            border-radius: 20px;
        }
    </style>
</head>

<body class="bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 min-h-screen">
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <div class="container mx-auto px-4 py-8" style="margin-top: 3rem;">
        <!-- En-tête de la page -->
        <div class="mb-8 animate-fade-in">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-4xl font-bold text-gray-900 mb-2">Journal d'activité</h1>
                    <p class="text-gray-600">Suivi des actions et événements système</p>
                </div>
                
                <div class="flex items-center space-x-4">
                    <!-- Bouton d'export -->
                    <a href="?export=csv<?= http_build_query($_GET) ?>" 
                       class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                        <i class="fas fa-download mr-2"></i>Exporter CSV
                    </a>
                    
                    <!-- Bouton de retour pour les enseignants -->
                    <?php if ($userType === 'enseignant'): ?>
                        <a href="espace-enseignants.php" 
                           class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i>Retour
                        </a>
                    <?php else: ?>
                        <a href="admin/dashboard.php" 
                           class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i>Dashboard
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Statistiques rapides -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="glass-effect p-6 rounded-2xl shadow-lg">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-lg mr-4">
                        <i class="fas fa-calendar-day text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-900"><?= $stats['total_today'] ?></p>
                        <p class="text-sm text-gray-600">Activités aujourd'hui</p>
                    </div>
                </div>
            </div>

            <div class="glass-effect p-6 rounded-2xl shadow-lg">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-lg mr-4">
                        <i class="fas fa-calendar-week text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-900"><?= $stats['total_week'] ?></p>
                        <p class="text-sm text-gray-600">Cette semaine</p>
                    </div>
                </div>
            </div>

            <div class="glass-effect p-6 rounded-2xl shadow-lg">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-lg mr-4">
                        <i class="fas fa-users text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-900"><?= $stats['unique_users'] ?></p>
                        <p class="text-sm text-gray-600">Utilisateurs actifs</p>
                    </div>
                </div>
            </div>

            <div class="glass-effect p-6 rounded-2xl shadow-lg">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-lg mr-4">
                        <i class="fas fa-sign-in-alt text-yellow-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-900"><?= $stats['total_logins'] ?></p>
                        <p class="text-sm text-gray-600">Connexions aujourd'hui</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="glass-effect p-6 rounded-2xl shadow-lg mb-8">
            <form method="GET" class="space-y-4 md:space-y-0 md:flex md:items-end md:space-x-4">
                <div class="flex-1">
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-2">Recherche</label>
                    <input type="text" 
                           id="search" 
                           name="search" 
                           value="<?= securiser($search) ?>"
                           placeholder="Rechercher dans les logs..."
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>

                <?php if ($userType === 'admin' && !empty($users)): ?>
                <div class="md:w-48">
                    <label for="user" class="block text-sm font-medium text-gray-700 mb-2">Utilisateur</label>
                    <select name="user" id="user" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">Tous les utilisateurs</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= $user['id'] ?>" <?= $filterUser == $user['id'] ? 'selected' : '' ?>>
                                <?= securiser($user['prenoms'] . ' ' . $user['nom']) ?> 
                                (<?= ucfirst($user['type_utilisateur']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="md:w-48">
                    <label for="action" class="block text-sm font-medium text-gray-700 mb-2">Action</label>
                    <select name="action" id="action" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">Toutes les actions</option>
                        <?php foreach ($availableActions as $action): ?>
                            <option value="<?= $action ?>" <?= $filterAction == $action ? 'selected' : '' ?>>
                                <?= formatAction($action) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:w-40">
                    <label for="date" class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                    <input type="date" 
                           id="date" 
                           name="date" 
                           value="<?= securiser($filterDate) ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>

                <div class="flex space-x-2">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-search mr-2"></i>Filtrer
                    </button>
                    <a href="logs.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                        <i class="fas fa-times mr-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Tableau des logs -->
        <div class="glass-effect rounded-2xl shadow-lg overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-blue-600 to-purple-600 text-white">
                <h2 class="text-xl font-semibold">
                    Journaux d'activité 
                    <span class="text-blue-200">
                        (<?= number_format($totalLogs) ?> entrées<?= $totalLogs > $limit ? ", page $page sur $totalPages" : '' ?>)
                    </span>
                </h2>
            </div>

            <div class="overflow-x-auto custom-scrollbar" style="max-height: 800px;">
                <?php if (empty($logs)): ?>
                    <div class="p-12 text-center">
                        <i class="fas fa-search text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500 text-lg">Aucune activité trouvée</p>
                        <p class="text-gray-400">Essayez de modifier vos critères de recherche</p>
                    </div>
                <?php else: ?>
                    <table class="w-full">
                        <thead class="bg-gray-50 sticky top-0">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date/Heure</th>
                                <?php if ($userType === 'admin'): ?>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Utilisateur</th>
                                <?php endif; ?>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Détails</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($logs as $log): ?>
                                <tr class="log-item hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <div>
                                            <div class="font-medium"><?= date('d/m/Y', strtotime($log['created_at'])) ?></div>
                                            <div class="text-gray-500"><?= date('H:i:s', strtotime($log['created_at'])) ?></div>
                                        </div>
                                    </td>

                                    <?php if ($userType === 'admin'): ?>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <?php if ($log['prenoms'] || $log['nom']): ?>
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-purple-500 rounded-full flex items-center justify-center text-white text-xs font-medium mr-3">
                                                    <?= strtoupper(substr($log['prenoms'] ?? 'U', 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <div class="font-medium text-gray-900"><?= securiser($log['prenoms'] . ' ' . $log['nom']) ?></div>
                                                    <div class="text-gray-500"><?= ucfirst($log['type_utilisateur'] ?? 'N/A') ?></div>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-gray-400">Utilisateur supprimé</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php endif; ?>

                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            <i class="fas <?= getActionIcon($log['action']) ?> mr-2"></i>
                                            <?= formatAction($log['action']) ?>
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-sm text-gray-900 max-w-xs">
                                        <div class="truncate" title="<?= securiser($log['description']) ?>">
                                            <?= securiser($log['description']) ?>
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-sm text-gray-500 max-w-xs">
                                        <?php $details = formatDetails($log['details']); ?>
                                        <?php if ($details): ?>
                                            <div class="truncate" title="<?= securiser($details) ?>">
                                                <?= securiser($details) ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 font-mono">
                                        <?= securiser($log['ip_address']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Affichage de <?= ($page - 1) * $limit + 1 ?> à <?= min($page * $limit, $totalLogs) ?> 
                            sur <?= number_format($totalLogs) ?> entrées
                        </div>
                        
                        <div class="flex space-x-1">
                            <?php if ($page > 1): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" 
                                   class="px-3 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            
                            for ($i = $startPage; $i <= $endPage; $i++):
                            ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                                   class="px-3 py-2 <?= $i == $page ? 'bg-blue-600 text-white' : 'bg-white hover:bg-gray-50' ?> border border-gray-300 rounded-lg transition-colors">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" 
                                   class="px-3 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-refresh de la page toutes les 30 secondes si aucun filtre n'est appliqué
        <?php if (empty($_GET) || (count($_GET) === 1 && isset($_GET['page']))): ?>
        setTimeout(() => {
            window.location.reload();
        }, 30000);
        <?php endif; ?>

        // Confirmation pour l'export
        document.querySelector('a[href*="export=csv"]').addEventListener('click', function(e) {
            if (!confirm('Êtes-vous sûr de vouloir exporter les logs au format CSV ?')) {
                e.preventDefault();
            }
        });

        // Animation des nouvelles entrées
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.log-item');
            rows.forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    row.style.transition = 'all 0.3s ease';
                    row.style.opacity = '1';
                    row.style.transform = 'translateY(0)';
                }, index * 50);
            });
        });
    </script>
</body>
</html>

<?php
// ===== GESTION DE L'EXPORT CSV =====
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Récupérer tous les logs selon les filtres (sans pagination)
    $exportParams = $params;
    array_pop($exportParams); // Retirer limit
    array_pop($exportParams); // Retirer offset
    
    $exportQuery = str_replace('LIMIT ? OFFSET ?', '', $logsQuery);
    $exportQuery = str_replace('COUNT(*) OVER() as total_count,', '', $exportQuery);
    
    $stmt = $pdo->prepare($exportQuery);
    $stmt->execute($exportParams);
    $exportLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Générer le fichier CSV
    $filename = 'logs_csed_' . date('Y-m-d_H-i-s') . '.csv';
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // BOM UTF-8 pour Excel
    fputs($output, "\xEF\xBB\xBF");
    
    // En-têtes CSV
    $headers = ['Date', 'Heure', 'Utilisateur', 'Type', 'Action', 'Description', 'Détails', 'Adresse IP'];
    if ($userType !== 'admin') {
        unset($headers[2], $headers[3]); // Retirer Utilisateur et Type pour les enseignants
        $headers = array_values($headers);
    }
    
    fputcsv($output, $headers);
    
    // Données
    foreach ($exportLogs as $log) {
        $row = [
            date('d/m/Y', strtotime($log['created_at'])),
            date('H:i:s', strtotime($log['created_at'])),
            $userType === 'admin' ? ($log['prenoms'] . ' ' . $log['nom']) : null,
            $userType === 'admin' ? ucfirst($log['type_utilisateur'] ?? 'N/A') : null,
            formatAction($log['action']),
            $log['description'],
            formatDetails($log['details']),
            $log['ip_address']
        ];
        
        if ($userType !== 'admin') {
            unset($row[2], $row[3]); // Retirer les colonnes utilisateur
            $row = array_values($row);
        }
        
        fputcsv($output, $row);
    }
    
    fclose($output);
    
    // Logger l'export
    logActivity($_SESSION['user_id'], 'export', 'Export des logs au format CSV', [
        'filename' => $filename,
        'total_records' => count($exportLogs),
        'filters' => [
            'user' => $filterUser,
            'action' => $filterAction,
            'date' => $filterDate,
            'search' => $search
        ]
    ]);
    
    exit;
}

// ===== NETTOYAGE AUTOMATIQUE DES ANCIENS LOGS =====
// Nettoyer les logs de plus de 90 jours (1% de chance à chaque chargement)
if (rand(1, 100) === 1) {
    try {
        $pdo->exec("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
    } catch (Exception $e) {
        error_log("Erreur nettoyage logs: " . $e->getMessage());
    }
}

// ===== LOGGING DE L'ACCÈS À LA PAGE =====
logActivity($_SESSION['user_id'], 'logs_view', 'Consultation des journaux d\'activité', [
    'filters' => [
        'user' => $filterUser,
        'action' => $filterAction,
        'date' => $filterDate,
        'search' => $search
    ],
    'page' => $page,
    'total_displayed' => count($logs)
]);
?>