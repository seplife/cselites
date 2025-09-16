<?php
// =====================================
// resultats.php
// Page de consultation des résultats scolaires
// =====================================

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Vérification de la connexion et des permissions
if (!estConnecte()) {
    ajouterMessage("Vous devez vous connecter pour accéder à cette page.", 'warning');
    redirect('login.php');
}

$user_type = getTypeUtilisateur();
$page_titre = "Résultats scolaires";

try {
    $pdo = getDatabase();
    $resultats = [];
    $classes = [];
    $periodes = [];
    
    // Récupération des périodes disponibles
    $stmt = $pdo->prepare("SELECT * FROM periodes ORDER BY ordre ASC");
    $stmt->execute();
    $periodes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Filtres
    $classe_filter = $_GET['classe'] ?? '';
    $periode_filter = $_GET['periode'] ?? '';
    $matiere_filter = $_GET['matiere'] ?? '';
    
    if ($user_type === 'eleve') {
        // Pour un élève : afficher ses propres résultats
        $stmt = $pdo->prepare("
            SELECT n.*, m.nom_matiere, m.coefficient, p.nom_periode, p.ordre as periode_ordre,
                   c.nom_classe, CONCAT(ens.nom, ' ', ens.prenoms) as enseignant_nom
            FROM notes n
            JOIN matieres m ON n.matiere_id = m.id
            JOIN periodes p ON n.periode_id = p.id
            JOIN eleves e ON n.eleve_id = e.id
            JOIN classes c ON e.classe_id = c.id
            LEFT JOIN enseignants ens ON m.enseignant_id = ens.id
            WHERE n.eleve_id = ?
            ORDER BY p.ordre, m.nom_matiere
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($user_type === 'parent') {
        // Pour un parent : afficher les résultats de ses enfants
        $stmt = $pdo->prepare("
            SELECT n.*, m.nom_matiere, m.coefficient, p.nom_periode, p.ordre as periode_ordre,
                   c.nom_classe, CONCAT(e.nom, ' ', e.prenoms) as eleve_nom,
                   CONCAT(ens.nom, ' ', ens.prenoms) as enseignant_nom
            FROM notes n
            JOIN matieres m ON n.matiere_id = m.id
            JOIN periodes p ON n.periode_id = p.id
            JOIN eleves e ON n.eleve_id = e.id
            JOIN classes c ON e.classe_id = c.id
            LEFT JOIN enseignants ens ON m.enseignant_id = ens.id
            WHERE e.parent_id = ?
            ORDER BY e.nom, e.prenoms, p.ordre, m.nom_matiere
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($user_type === 'enseignant') {
        // Pour un enseignant : afficher les résultats de ses matières
        $query = "
            SELECT n.*, m.nom_matiere, m.coefficient, p.nom_periode, p.ordre as periode_ordre,
                   c.nom_classe, CONCAT(e.nom, ' ', e.prenoms) as eleve_nom
            FROM notes n
            JOIN matieres m ON n.matiere_id = m.id
            JOIN periodes p ON n.periode_id = p.id
            JOIN eleves e ON n.eleve_id = e.id
            JOIN classes c ON e.classe_id = c.id
            WHERE m.enseignant_id = ?
        ";
        
        $params = [$_SESSION['user_id']];
        
        if ($classe_filter) {
            $query .= " AND c.id = ?";
            $params[] = $classe_filter;
        }
        if ($periode_filter) {
            $query .= " AND p.id = ?";
            $params[] = $periode_filter;
        }
        
        $query .= " ORDER BY c.nom_classe, e.nom, e.prenoms, p.ordre, m.nom_matiere";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Récupération des classes de l'enseignant
        $stmt = $pdo->prepare("
            SELECT DISTINCT c.id, c.nom_classe 
            FROM classes c
            JOIN matieres m ON c.id = m.classe_id
            WHERE m.enseignant_id = ?
            ORDER BY c.nom_classe
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        // Pour l'administration : vue globale
        $query = "
            SELECT n.*, m.nom_matiere, m.coefficient, p.nom_periode, p.ordre as periode_ordre,
                   c.nom_classe, CONCAT(e.nom, ' ', e.prenoms) as eleve_nom,
                   CONCAT(ens.nom, ' ', ens.prenoms) as enseignant_nom
            FROM notes n
            JOIN matieres m ON n.matiere_id = m.id
            JOIN periodes p ON n.periode_id = p.id
            JOIN eleves e ON n.eleve_id = e.id
            JOIN classes c ON e.classe_id = c.id
            LEFT JOIN enseignants ens ON m.enseignant_id = ens.id
            WHERE 1=1
        ";
        
        $params = [];
        
        if ($classe_filter) {
            $query .= " AND c.id = ?";
            $params[] = $classe_filter;
        }
        if ($periode_filter) {
            $query .= " AND p.id = ?";
            $params[] = $periode_filter;
        }
        if ($matiere_filter) {
            $query .= " AND m.id = ?";
            $params[] = $matiere_filter;
        }
        
        $query .= " ORDER BY c.nom_classe, e.nom, e.prenoms, p.ordre, m.nom_matiere";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Récupération de toutes les classes
        $stmt = $pdo->prepare("SELECT id, nom_classe FROM classes ORDER BY nom_classe");
        $stmt->execute();
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Calcul des moyennes par période pour l'élève connecté ou ses enfants
    $moyennes = [];
    if ($user_type === 'eleve' || $user_type === 'parent') {
        $eleves_ids = [];
        if ($user_type === 'eleve') {
            $eleves_ids[] = $_SESSION['user_id'];
        } else {
            foreach ($resultats as $result) {
                if (!in_array($result['eleve_id'], $eleves_ids)) {
                    $eleves_ids[] = $result['eleve_id'];
                }
            }
        }
        
        foreach ($eleves_ids as $eleve_id) {
            foreach ($periodes as $periode) {
                $stmt = $pdo->prepare("
                    SELECT AVG(n.note * m.coefficient) / AVG(m.coefficient) as moyenne
                    FROM notes n
                    JOIN matieres m ON n.matiere_id = m.id
                    WHERE n.eleve_id = ? AND n.periode_id = ? AND n.note IS NOT NULL
                ");
                $stmt->execute([$eleve_id, $periode['id']]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $moyennes[$eleve_id][$periode['id']] = $result['moyenne'] ? round($result['moyenne'], 2) : null;
            }
        }
    }
    
} catch (PDOException $e) {
    ajouterMessage("Erreur lors du chargement des résultats : " . $e->getMessage(), 'error');
    $resultats = [];
}

include 'includes/header.php';

// Affichage des messages flash
afficherMessages();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_titre ?> - Cours Secondaire Elites Divo</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-50 font-inter pt-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- En-tête de page -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
            <div class="px-6 py-8">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 mb-2">
                            <i class="fas fa-chart-bar text-blue-600 mr-3"></i>
                            Résultats scolaires
                        </h1>
                        <p class="text-gray-600">
                            <?php if ($user_type === 'eleve'): ?>
                                Consultez vos notes et moyennes par période
                            <?php elseif ($user_type === 'parent'): ?>
                                Suivez les résultats scolaires de vos enfants
                            <?php elseif ($user_type === 'enseignant'): ?>
                                Gérez les notes de vos matières
                            <?php else: ?>
                                Vue d'ensemble des résultats de l'établissement
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <?php if ($user_type === 'enseignant' || $user_type === 'admin'): ?>
                    <div class="flex space-x-3">
                        <button onclick="window.location.href='saisie-notes.php'" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-plus mr-2"></i>Saisir des notes
                        </button>
                        <button onclick="exportResults()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                            <i class="fas fa-download mr-2"></i>Exporter
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <?php if ($user_type === 'enseignant' || $user_type === 'admin'): ?>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
            <div class="px-6 py-4">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Filtres</h3>
                <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Classe</label>
                        <select name="classe" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Toutes les classes</option>
                            <?php foreach ($classes as $classe): ?>
                                <option value="<?= $classe['id'] ?>" <?= $classe_filter == $classe['id'] ? 'selected' : '' ?>>
                                    <?= securiser($classe['nom_classe']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Période</label>
                        <select name="periode" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Toutes les périodes</option>
                            <?php foreach ($periodes as $periode): ?>
                                <option value="<?= $periode['id'] ?>" <?= $periode_filter == $periode['id'] ? 'selected' : '' ?>>
                                    <?= securiser($periode['nom_periode']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-filter mr-2"></i>Filtrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Moyennes générales (pour élèves et parents) -->
        <?php if (($user_type === 'eleve' || $user_type === 'parent') && !empty($moyennes)): ?>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
            <div class="px-6 py-4">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Moyennes générales</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <?php if ($user_type === 'parent'): ?>
                                <th class="text-left py-3 px-4 font-medium text-gray-700">Élève</th>
                                <?php endif; ?>
                                <?php foreach ($periodes as $periode): ?>
                                <th class="text-center py-3 px-4 font-medium text-gray-700">
                                    <?= securiser($periode['nom_periode']) ?>
                                </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($moyennes as $eleve_id => $moyennes_eleve): ?>
                            <tr class="border-b border-gray-100">
                                <?php if ($user_type === 'parent'): ?>
                                <td class="py-3 px-4 font-medium">
                                    <?php
                                    // Trouver le nom de l'élève
                                    foreach ($resultats as $result) {
                                        if ($result['eleve_id'] == $eleve_id) {
                                            echo securiser($result['eleve_nom']);
                                            break;
                                        }
                                    }
                                    ?>
                                </td>
                                <?php endif; ?>
                                <?php foreach ($periodes as $periode): ?>
                                <td class="py-3 px-4 text-center">
                                    <?php 
                                    $moyenne = $moyennes_eleve[$periode['id']];
                                    if ($moyenne !== null): 
                                        $couleur = $moyenne >= 16 ? 'text-green-600' : ($moyenne >= 14 ? 'text-blue-600' : ($moyenne >= 10 ? 'text-yellow-600' : 'text-red-600'));
                                    ?>
                                        <span class="<?= $couleur ?> font-semibold"><?= $moyenne ?></span>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tableau des résultats -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">
                    Notes détaillées
                    <span class="text-sm font-normal text-gray-500 ml-2">
                        (<?= count($resultats) ?> résultat<?= count($resultats) > 1 ? 's' : '' ?>)
                    </span>
                </h3>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <?php if ($user_type !== 'eleve'): ?>
                            <th class="text-left py-3 px-4 font-medium text-gray-700">Élève</th>
                            <?php endif; ?>
                            <?php if ($user_type === 'admin'): ?>
                            <th class="text-left py-3 px-4 font-medium text-gray-700">Classe</th>
                            <?php endif; ?>
                            <th class="text-left py-3 px-4 font-medium text-gray-700">Matière</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-700">Période</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-700">Note</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-700">Coef.</th>
                            <?php if ($user_type !== 'parent'): ?>
                            <th class="text-left py-3 px-4 font-medium text-gray-700">Enseignant</th>
                            <?php endif; ?>
                            <th class="text-left py-3 px-4 font-medium text-gray-700">Commentaire</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($resultats)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-8 text-gray-500">
                                <i class="fas fa-chart-bar text-gray-300 text-4xl mb-4"></i>
                                <p>Aucun résultat trouvé</p>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($resultats as $resultat): ?>
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <?php if ($user_type !== 'eleve'): ?>
                                <td class="py-3 px-4 font-medium">
                                    <?= securiser($resultat['eleve_nom']) ?>
                                </td>
                                <?php endif; ?>
                                <?php if ($user_type === 'admin'): ?>
                                <td class="py-3 px-4">
                                    <?= securiser($resultat['nom_classe']) ?>
                                </td>
                                <?php endif; ?>
                                <td class="py-3 px-4">
                                    <?= securiser($resultat['nom_matiere']) ?>
                                </td>
                                <td class="py-3 px-4">
                                    <?= securiser($resultat['nom_periode']) ?>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <?php if ($resultat['note'] !== null): 
                                        $note = floatval($resultat['note']);
                                        $couleur = $note >= 16 ? 'text-green-600' : ($note >= 14 ? 'text-blue-600' : ($note >= 10 ? 'text-yellow-600' : 'text-red-600'));
                                    ?>
                                        <span class="<?= $couleur ?> font-semibold text-lg"><?= $note ?></span>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="bg-gray-100 text-gray-700 px-2 py-1 rounded text-sm">
                                        <?= $resultat['coefficient'] ?>
                                    </span>
                                </td>
                                <?php if ($user_type !== 'parent'): ?>
                                <td class="py-3 px-4">
                                    <?= securiser($resultat['enseignant_nom'] ?? 'Non assigné') ?>
                                </td>
                                <?php endif; ?>
                                <td class="py-3 px-4">
                                    <?= securiser($resultat['commentaire'] ?? '') ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Légende des couleurs -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mt-8">
            <div class="px-6 py-4">
                <h4 class="text-md font-semibold text-gray-900 mb-3">Légende</h4>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div class="flex items-center">
                        <div class="w-4 h-4 bg-green-500 rounded mr-2"></div>
                        <span class="text-green-600 font-medium">16-20 : Très bien</span>
                    </div>
                    <div class="flex items-center">
                        <div class="w-4 h-4 bg-blue-500 rounded mr-2"></div>
                        <span class="text-blue-600 font-medium">14-16 : Bien</span>
                    </div>
                    <div class="flex items-center">
                        <div class="w-4 h-4 bg-yellow-500 rounded mr-2"></div>
                        <span class="text-yellow-600 font-medium">10-14 : Assez bien</span>
                    </div>
                    <div class="flex items-center">
                        <div class="w-4 h-4 bg-red-500 rounded mr-2"></div>
                        <span class="text-red-600 font-medium">0-10 : Insuffisant</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function exportResults() {
            window.open('export/resultats.php?' + window.location.search.substring(1), '_blank');
        }
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>