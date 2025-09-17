<?php
// Démarrage de session si pas déjà fait
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Détermine la page active pour la navigation
$page_actuelle = basename($_SERVER['PHP_SELF'], '.php');

// Vérifie les notifications
$notifications_count = 0;
if (function_exists('estConnecte') && estConnecte() && isset($pdo)) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0");
        $stmt->execute([$_SESSION['user_id'] ?? 0]);
        $notifications_count = $stmt->fetchColumn();
        $_SESSION['notifications_count'] = $notifications_count;
    } catch (PDOException $e) {
        error_log("Erreur notifications: " . $e->getMessage());
        $notifications_count = 0;
    }
}

// Récupération sécurisée du nom complet
$fullname = 'Utilisateur'; // valeur par défaut

if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
    $prenom = isset($_SESSION['user']['prenoms']) ? $_SESSION['user']['prenoms'] : '';
    $nom    = isset($_SESSION['user']['nom']) ? $_SESSION['user']['nom'] : '';
    $fullname_temp = trim("$prenom $nom");
    if ($fullname_temp !== '') {
        $fullname = $fullname_temp;
    } elseif (isset($_SESSION['user']['username'])) {
        $fullname = $_SESSION['user']['username'];
    } elseif (isset($_SESSION['user']['email'])) {
        $fullname = $_SESSION['user']['email'];
    }
}

// Fonctions pour navigation
function getNavClass($current_page, $target_pages = []) {
    if (is_string($target_pages)) $target_pages = [$target_pages];
    return in_array($current_page, $target_pages)
        ? 'text-blue-600 font-semibold border-b-2 border-blue-600'
        : 'text-gray-700 hover:text-blue-600';
}

function getMobileNavClass($current_page, $target_pages = []) {
    if (is_string($target_pages)) $target_pages = [$target_pages];
    return in_array($current_page, $target_pages)
        ? 'bg-blue-50 text-blue-600 border-l-4 border-blue-600'
        : 'text-gray-700 hover:bg-gray-50';
}
?>


<nav class="bg-white shadow-lg fixed w-full top-0 z-50" role="navigation" aria-label="Navigation principale">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex-shrink-0">
                <a class="flex flex-col items-start justify-center h-16" href="index.php" aria-label="Retour à l'accueil">
                    <div class="flex items-center">
                        <span class="font-bold text-primary-light" style="font-size: 20px; line-height: 1.2;">Cours Secondaire</span>
                    </div>
                    <span class="text-yellow-500 ml-8 text-sm font-medium" style="font-size: 16px;">Elites Divo</span>
                </a>
            </div>
            
            <div class="hidden lg:flex items-center space-x-6">
                <a href="index.php" 
                   class="<?= getNavClass($page_actuelle, 'index') ?> transition-all duration-200 py-2 flex items-center"
                   <?= ($page_actuelle == 'index') ? 'aria-current="page"' : '' ?>>
                    Accueil
                </a>
                
                <a href="apropos.php" 
                   class="<?= getNavClass($page_actuelle, 'apropos') ?> transition-all duration-200 py-2 flex items-center"
                   <?= ($page_actuelle == 'apropos') ? 'aria-current="page"' : '' ?>>
                    À propos
                </a>
                
                <a href="admissions.php" 
                   class="<?= getNavClass($page_actuelle, 'admissions') ?> transition-all duration-200 py-2 flex items-center"
                   <?= ($page_actuelle == 'admissions') ? 'aria-current="page"' : '' ?>>
                    Admissions
                </a>
                
                <div class="relative dropdown-container">
                    <button id="vie-scolaire-btn" 
                            class="<?= getNavClass($page_actuelle, ['vie-scolaire', 'emplois-temps', 'calendrier', 'resultats']) ?> transition-all duration-200 py-2 flex items-center focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50 rounded"
                            aria-haspopup="true" 
                            aria-expanded="false"
                            aria-controls="vie-scolaire-dropdown">
                        Vie scolaire
                        <i id="vie-scolaire-icon" class="fas fa-chevron-down ml-1 text-xs transition-transform duration-200" aria-hidden="true"></i>
                    </button>
                    <div id="vie-scolaire-dropdown" 
                         class="absolute left-0 mt-2 w-56 bg-white rounded-md shadow-lg border opacity-0 invisible transform translate-y-2 transition-all duration-200 z-50"
                         role="menu"
                         aria-labelledby="vie-scolaire-btn">
                        <div class="py-1">
                            <a href="./vie-scolaire.php" 
                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150"
                               role="menuitem">
                                <i class="fas fa-school mr-2 w-4" aria-hidden="true"></i>Présentation
                            </a>
                            <a href="./emplois-temps.php" 
                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150"
                               role="menuitem">
                                <i class="fas fa-calendar-alt mr-2 w-4" aria-hidden="true"></i>Emplois du temps
                            </a>
                            <a href="./calendrier.php" 
                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150"
                               role="menuitem">
                                <i class="fas fa-calendar mr-2 w-4" aria-hidden="true"></i>Calendrier scolaire
                            </a>
                            <a href="./resultats.php" 
                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150"
                               role="menuitem">
                                <i class="fas fa-chart-bar mr-2 w-4" aria-hidden="true"></i>Résultats
                            </a>
                        </div>
                    </div>
                </div>

                <div class="relative dropdown-container">
                    <button id="gestion-btn" 
                            class="<?= getNavClass($page_actuelle, ['gestion_albums', 'gestion_annonces', 'gestion_photos', 'gestion_articles', 'gestion_videos']) ?> transition-all duration-200 py-2 flex items-center focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50 rounded"
                            aria-haspopup="true" 
                            aria-expanded="false"
                            aria-controls="gestion-dropdown">
                        Gestion
                        <i id="gestion-icon" class="fas fa-chevron-down ml-1 text-xs transition-transform duration-200" aria-hidden="true"></i>
                    </button>
                    <div id="gestion-dropdown" 
                         class="absolute left-0 mt-2 w-56 bg-white rounded-md shadow-lg border opacity-0 invisible transform translate-y-2 transition-all duration-200 z-50"
                         role="menu"
                         aria-labelledby="gestion-btn">
                        <div class="py-1">
                            <a href="./gestion_albums.php" 
                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150"
                               role="menuitem">
                                <i class="fas fa-images mr-2 w-4" aria-hidden="true"></i>Gestion des albums
                            </a>
                            <a href="./gestion_annonces.php" 
                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150"
                               role="menuitem">
                                <i class="fas fa-bullhorn mr-2 w-4" aria-hidden="true"></i>Gestion annonces
                            </a>
                            <a href="./gestion_articles.php" 
                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150"
                               role="menuitem">
                                <i class="fas fa-newspaper mr-2 w-4" aria-hidden="true"></i>Gestion articles
                            </a>
                            <a href="./gestion_videos.php" 
                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150"
                               role="menuitem">
                                <i class="fas fa-video mr-2 w-4" aria-hidden="true"></i>Gestion vidéos
                            </a>
                        </div>
                    </div>
                </div>
                
                <a href="actualites.php" 
                   class="<?= getNavClass($page_actuelle, 'actualites') ?> transition-all duration-200 py-2 flex items-center"
                   <?= ($page_actuelle == 'actualites') ? 'aria-current="page"' : '' ?>>
                    Actualités
                </a>
                
                <a href="contact.php" 
                   class="<?= getNavClass($page_actuelle, 'contact') ?> transition-all duration-200 py-2 flex items-center"
                   <?= ($page_actuelle == 'contact') ? 'aria-current="page"' : '' ?>>
                    Contact
                </a>
                
                <?php if (function_exists('estConnecte') && estConnecte()): ?>
                    <div class="relative dropdown-container">
                        <button id="notifications-btn" 
                                class="text-gray-700 hover:text-blue-600 p-2 relative focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50 rounded transition-colors duration-200"
                                aria-label="Notifications<?= $notifications_count > 0 ? ' (' . $notifications_count . ' non lues)' : '' ?>"
                                aria-haspopup="true" 
                                aria-expanded="false">
                            <i class="fas fa-bell text-lg" aria-hidden="true"></i>
                            <?php if ($notifications_count > 0): ?>
                                <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center animate-pulse" aria-label="<?= $notifications_count ?> notification<?= $notifications_count > 1 ? 's' : '' ?> non lue<?= $notifications_count > 1 ? 's' : '' ?>">
                                    <?= $notifications_count > 9 ? '9+' : $notifications_count ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        <div id="notifications-dropdown" 
                             class="absolute right-0 mt-2 w-80 bg-white rounded-md shadow-lg border opacity-0 invisible transform translate-y-2 transition-all duration-200 z-50"
                             role="menu">
                            <div class="py-2">
                                <div class="px-4 py-2 border-b border-gray-100 bg-gray-50">
                                    <h3 class="text-sm font-semibold text-gray-900 flex items-center justify-between">
                                        <span>Notifications</span>
                                        <?php if ($notifications_count > 0): ?>
                                            <button onclick="marquerToutesCommeLues()" 
                                                    class="text-xs text-blue-600 hover:text-blue-800 underline focus:outline-none">
                                                Tout marquer comme lu
                                            </button>
                                        <?php endif; ?>
                                    </h3>
                                </div>
                                <div id="notifications-list" class="max-h-64 overflow-y-auto">
                                    <div class="px-4 py-8 text-center text-gray-500">
                                        <i class="fas fa-spinner fa-spin mr-2" aria-hidden="true"></i>Chargement...
                                    </div>
                                </div>
                                <div class="px-4 py-2 border-t border-gray-100 bg-gray-50">
                                    <a href="notifications.php" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                                        Voir toutes les notifications
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="relative dropdown-container">
                        <button id="user-menu-button" 
                                class="flex items-center text-gray-700 hover:text-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50 rounded transition-colors duration-200"
                                aria-haspopup="true" 
                                aria-expanded="false"
                                aria-label="Menu utilisateur">
                            <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-blue-600 rounded-full flex items-center justify-center text-white text-sm font-medium mr-2 shadow-sm">
                                <?= strtoupper(substr(securiser($_SESSION['prenoms'] ?? 'U'), 0, 1)) ?>
                            </div>
                            <span class="hidden xl:inline font-medium"><?= securiser($_SESSION['prenoms'] ?? 'Utilisateur') ?></span>
                            <i class="fas fa-chevron-down ml-1 text-xs" aria-hidden="true"></i>
                        </button>
                        <div id="user-menu" 
                             class="absolute right-0 mt-2 w-64 bg-white rounded-md shadow-lg border opacity-0 invisible transform translate-y-2 transition-all duration-200 z-50"
                             role="menu">
                            <div class="py-1">
                               <div class="px-4 py-3 border-b border-gray-100 bg-gray-50">
                                <?php
                                    $prenom = $_SESSION['user']['prenoms'] ?? '';
                                    $nom    = $_SESSION['user']['nom'] ?? '';
                                    $email  = $_SESSION['user']['email'] ?? '';
                                    $fullname = trim("$prenom $nom") ?: 'Utilisateur';
                                ?>
                                <p class="text-sm font-medium text-gray-900"><?= securiser($fullname) ?></p>
                                <p class="text-xs text-gray-500 capitalize"><?= ucfirst(getTypeUtilisateur()) ?></p>
                                <p class="text-xs text-gray-500"><?= securiser($email) ?></p>
                            </div>

                                <?php 
                                $user_type = getTypeUtilisateur();
                                switch($user_type):
                                    case 'eleve': ?>
                                        <a href="espace-eleves.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-user-graduate mr-3 w-4" aria-hidden="true"></i>Mon espace élève
                                        </a>
                                        <a href="notes.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-chart-bar mr-3 w-4" aria-hidden="true"></i>Mes notes
                                        </a>
                                        <a href="emploi-du-temps.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-calendar-alt mr-3 w-4" aria-hidden="true"></i>Mon emploi du temps
                                        </a>
                                        <?php break;
                                        
                                    case 'parent': ?>
                                        <a href="espace-parents.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-users mr-3 w-4" aria-hidden="true"></i>Espace parent
                                        </a>
                                        <a href="suivi-enfants.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-child mr-3 w-4" aria-hidden="true"></i>Suivi des enfants
                                        </a>
                                        <a href="communications.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-comments mr-3 w-4" aria-hidden="true"></i>Communications
                                        </a>
                                        <?php break;
                                        
                                    case 'enseignant': ?>
                                        <a href="espace-enseignants.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-chalkboard-teacher mr-3 w-4" aria-hidden="true"></i>Espace enseignant
                                        </a>
                                        <a href="mes-classes.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-users-class mr-3 w-4" aria-hidden="true"></i>Mes classes
                                        </a>
                                        <a href="saisie-notes.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-edit mr-3 w-4" aria-hidden="true"></i>Saisie des notes
                                        </a>
                                        <?php break;
                                        
                                    case 'admin': ?>
                                        <a href="admin/dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-cogs mr-3 w-4" aria-hidden="true"></i>Administration
                                        </a>
                                        <a href="admin/utilisateurs.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-users-cog mr-3 w-4" aria-hidden="true"></i>Gestion utilisateurs
                                        </a>
                                        <a href="admin/statistiques.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                            <i class="fas fa-chart-line mr-3 w-4" aria-hidden="true"></i>Statistiques
                                        </a>
                                        <?php break;
                                endswitch; ?>
                                
                                <div class="border-t border-gray-100 my-1"></div>
                                
                                <a href="profil.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                    <i class="fas fa-user mr-3 w-4" aria-hidden="true"></i>Mon profil
                                </a>
                                <a href="parametres.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors" role="menuitem">
                                    <i class="fas fa-cog mr-3 w-4" aria-hidden="true"></i>Paramètres
                                </a>
                                
                                <div class="border-t border-gray-100 my-1"></div>
                                
                                <button onclick="confirmerDeconnexion()" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors" role="menuitem">
                                    <i class="fas fa-sign-out-alt mr-3 w-4" aria-hidden="true"></i>Déconnexion
                                </button>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="flex items-center space-x-3">
                        <button onclick="window.location.href='login.php'" 
                                class="text-blue-600 hover:text-blue-800 font-medium transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50 rounded px-2 py-1">
                            <i class="fas fa-sign-in-alt mr-1" aria-hidden="true"></i>Connexion
                        </button>
                        <button onclick="window.location.href='inscriptions.php'" 
                                class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50 transition-all duration-200 transform hover:scale-105 shadow-sm">
                            <i class="fas fa-user-plus mr-1" aria-hidden="true"></i>S'inscrire
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="lg:hidden flex items-center">
                <button id="mobile-menu-btn" 
                        class="text-gray-500 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50 p-2 rounded"
                        aria-label="Menu de navigation mobile"
                        aria-expanded="false"
                        aria-controls="mobile-menu">
                    <i id="mobile-menu-icon" class="fas fa-bars text-xl" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
    
    <div id="mobile-menu" class="lg:hidden hidden bg-white border-t shadow-lg" role="menu">
        <div class="px-4 pt-2 pb-3 space-y-1">
            <a href="index.php" 
               class="<?= getMobileNavClass($page_actuelle, 'index') ?> block px-3 py-3 rounded-md font-medium transition-colors"
               role="menuitem">
                <i class="fas fa-home mr-3 w-4" aria-hidden="true"></i>Accueil
            </a>
            <a href="apropos.php" 
               class="<?= getMobileNavClass($page_actuelle, 'apropos') ?> block px-3 py-3 rounded-md font-medium transition-colors"
               role="menuitem">
                <i class="fas fa-info-circle mr-3 w-4" aria-hidden="true"></i>À propos
            </a>
            <a href="admissions.php" 
               class="<?= getMobileNavClass($page_actuelle, 'admissions') ?> block px-3 py-3 rounded-md font-medium transition-colors"
               role="menuitem">
                <i class="fas fa-graduation-cap mr-3 w-4" aria-hidden="true"></i>Admissions
            </a>
            
            <div class="space-y-1">
                <button id="mobile-vie-scolaire-btn" 
                        class="w-full text-left px-3 py-3 text-gray-700 hover:bg-gray-50 rounded-md font-medium flex items-center justify-between focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50"
                        aria-expanded="false"
                        aria-controls="mobile-vie-scolaire-menu">
                    <span><i class="fas fa-school mr-3 w-4" aria-hidden="true"></i>Vie scolaire</span>
                    <i id="mobile-vie-scolaire-icon" class="fas fa-chevron-down text-sm transition-transform duration-200" aria-hidden="true"></i>
                </button>
                <div id="mobile-vie-scolaire-menu" class="hidden pl-6 space-y-1">
                    <a href="vie-scolaire.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded transition-colors">
                        <i class="fas fa-school mr-2 w-3" aria-hidden="true"></i>Présentation
                    </a>
                    <a href="emplois-temps.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded transition-colors">
                        <i class="fas fa-calendar-alt mr-2 w-3" aria-hidden="true"></i>Emplois du temps
                    </a>
                    <a href="calendrier.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded transition-colors">
                        <i class="fas fa-calendar mr-2 w-3" aria-hidden="true"></i>Calendrier scolaire
                    </a>
                    <a href="resultats.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded transition-colors">
                        <i class="fas fa-chart-bar mr-2 w-3" aria-hidden="true"></i>Résultats
                    </a>
                </div>
            </div>

            <div class="space-y-1">
                <button id="mobile-gestion-btn" 
                        class="w-full text-left px-3 py-3 text-gray-700 hover:bg-gray-50 rounded-md font-medium flex items-center justify-between focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50"
                        aria-expanded="false"
                        aria-controls="mobile-gestion-menu">
                    <span><i class="fas fa-cog mr-3 w-4" aria-hidden="true"></i>Gestion</span>
                    <i id="mobile-gestion-icon" class="fas fa-chevron-down text-sm transition-transform duration-200" aria-hidden="true"></i>
                </button>
                <div id="mobile-gestion-menu" class="hidden pl-6 space-y-1">
                    <a href="gestion_albums.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded transition-colors">
                        <i class="fas fa-images mr-2 w-3" aria-hidden="true"></i>Gestion des albums
                    </a>
                    <a href="gestion_annonces.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded transition-colors">
                        <i class="fas fa-bullhorn mr-2 w-3" aria-hidden="true"></i>Gestion annonces
                    </a>
                    <a href="gestion_photos.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded transition-colors">
                        <i class="fas fa-camera mr-2 w-3" aria-hidden="true"></i>Gestion photos
                    </a>
                    <a href="gestion_articles.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded transition-colors">
                        <i class="fas fa-newspaper mr-2 w-3" aria-hidden="true"></i>Gestion articles
                    </a>
                    <a href="gestion_videos.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded transition-colors">
                        <i class="fas fa-video mr-2 w-3" aria-hidden="true"></i>Gestion vidéos
                    </a>
                </div>
            </div>
            
            <a href="actualites.php" 
               class="<?= getMobileNavClass($page_actuelle, 'actualites') ?> block px-3 py-3 rounded-md font-medium transition-colors"
               role="menuitem">
                <i class="fas fa-newspaper mr-3 w-4" aria-hidden="true"></i>Actualités
            </a>
            <a href="albums.php" 
               class="<?= getMobileNavClass($page_actuelle, 'albums') ?> block px-3 py-3 rounded-md font-medium transition-colors"
               role="menuitem">
                <i class="fas fa-images mr-3 w-4" aria-hidden="true"></i>Albums
            </a>
            <a href="contact.php" 
               class="<?= getMobileNavClass($page_actuelle, 'contact') ?> block px-3 py-3 rounded-md font-medium transition-colors"
               role="menuitem">
                <i class="fas fa-envelope mr-3 w-4" aria-hidden="true"></i>Contact
            </a>

            <?php if (function_exists('estConnecte') && estConnecte()): ?>
                <div class="border-t border-gray-200 my-2"></div>
                <div class="space-y-1">
                    <div class="px-3 py-2">
                        <div class="flex items-center">
                            <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-blue-600 rounded-full flex items-center justify-center text-white text-sm font-medium mr-3 shadow-sm">
                                <?= strtoupper(substr(securiser($_SESSION['prenoms'] ?? 'U'), 0, 1)) ?>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900"><?= securiser($_SESSION['prenoms'] . ' ' . $_SESSION['nom']) ?></p>
                                <p class="text-xs text-gray-500 capitalize"><?= ucfirst(getTypeUtilisateur()) ?></p>
                            </div>
                        </div>
                    </div>
                    <?php 
                    $user_type = getTypeUtilisateur();
                    switch($user_type):
                        case 'eleve': ?>
                            <a href="espace-eleves.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-user-graduate mr-3 w-4" aria-hidden="true"></i>Mon espace élève
                            </a>
                            <a href="notes.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-chart-bar mr-3 w-4" aria-hidden="true"></i>Mes notes
                            </a>
                            <a href="emploi-du-temps.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-calendar-alt mr-3 w-4" aria-hidden="true"></i>Mon emploi du temps
                            </a>
                            <?php break;
                        case 'parent': ?>
                            <a href="espace-parents.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-users mr-3 w-4" aria-hidden="true"></i>Espace parent
                            </a>
                            <a href="suivi-enfants.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-child mr-3 w-4" aria-hidden="true"></i>Suivi des enfants
                            </a>
                            <a href="communications.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-comments mr-3 w-4" aria-hidden="true"></i>Communications
                            </a>
                            <?php break;
                        case 'enseignant': ?>
                            <a href="espace-enseignants.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-chalkboard-teacher mr-3 w-4" aria-hidden="true"></i>Espace enseignant
                            </a>
                            <a href="mes-classes.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-users-class mr-3 w-4" aria-hidden="true"></i>Mes classes
                            </a>
                            <a href="saisie-notes.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-edit mr-3 w-4" aria-hidden="true"></i>Saisie des notes
                            </a>
                            <?php break;
                        case 'admin': ?>
                            <a href="admin/dashboard.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-cogs mr-3 w-4" aria-hidden="true"></i>Administration
                            </a>
                            <a href="admin/utilisateurs.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-users-cog mr-3 w-4" aria-hidden="true"></i>Gestion utilisateurs
                            </a>
                            <a href="admin/statistiques.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                                <i class="fas fa-chart-line mr-3 w-4" aria-hidden="true"></i>Statistiques
                            </a>
                            <?php break;
                    endswitch; ?>
                    <a href="profil.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                        <i class="fas fa-user mr-3 w-4" aria-hidden="true"></i>Mon profil
                    </a>
                    <a href="parametres.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors">
                        <i class="fas fa-cog mr-3 w-4" aria-hidden="true"></i>Paramètres
                    </a>
                    <a href="notifications.php" class="block px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded transition-colors relative">
                        <i class="fas fa-bell mr-3 w-4" aria-hidden="true"></i>Notifications
                        <?php if ($notifications_count > 0): ?>
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center animate-pulse">
                                <?= $notifications_count > 9 ? '9+' : $notifications_count ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <button onclick="confirmerDeconnexion()" class="w-full text-left px-3 py-2 text-sm text-red-600 hover:bg-red-50 rounded transition-colors">
                        <i class="fas fa-sign-out-alt mr-3 w-4" aria-hidden="true"></i>Déconnexion
                    </button>
                </div>
            <?php else: ?>
                <div class="border-t border-gray-200 my-2"></div>
                <div class="px-3 py-2 space-y-2">
                    <a href="login.php" class="w-full text-center block px-4 py-2 text-blue-600 border border-blue-600 rounded-lg font-medium hover:bg-blue-50 transition-colors">
                        <i class="fas fa-sign-in-alt mr-1" aria-hidden="true"></i>Connexion
                    </a>
                    <a href="inscriptions.php" class="w-full text-center block px-4 py-2 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition-colors">
                        <i class="fas fa-user-plus mr-1" aria-hidden="true"></i>S'inscrire
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
    // Script JavaScript pour la gestion des menus déroulants et mobile
    document.addEventListener('DOMContentLoaded', function() {
        // Dropdown desktop
        const dropdowns = document.querySelectorAll('.dropdown-container');
        dropdowns.forEach(container => {
            const button = container.querySelector('button[aria-haspopup="true"]');
            const dropdownMenu = container.querySelector('[role="menu"]');
            
            if (button && dropdownMenu) {
                button.addEventListener('click', () => {
                    const isExpanded = button.getAttribute('aria-expanded') === 'true';
                    
                    // Fermer tous les autres menus
                    dropdowns.forEach(otherContainer => {
                        const otherButton = otherContainer.querySelector('button[aria-haspopup="true"]');
                        const otherMenu = otherContainer.querySelector('[role="menu"]');
                        if (otherButton && otherMenu && otherButton !== button) {
                            otherButton.setAttribute('aria-expanded', 'false');
                            otherMenu.classList.remove('opacity-100', 'visible', 'translate-y-0');
                            otherMenu.classList.add('opacity-0', 'invisible', 'translate-y-2');
                            
                            // Réinitialiser les icônes des flèches
                            const icon = otherButton.querySelector('.fa-chevron-down');
                            if (icon) {
                                icon.classList.remove('rotate-180');
                            }
                        }
                    });

                    // Ouvrir ou fermer le menu actuel
                    button.setAttribute('aria-expanded', !isExpanded);
                    if (!isExpanded) {
                        dropdownMenu.classList.remove('opacity-0', 'invisible', 'translate-y-2');
                        dropdownMenu.classList.add('opacity-100', 'visible', 'translate-y-0');
                        // Faire pivoter l'icône de la flèche
                        const icon = button.querySelector('.fa-chevron-down');
                        if (icon) {
                            icon.classList.add('rotate-180');
                        }
                    } else {
                        dropdownMenu.classList.remove('opacity-100', 'visible', 'translate-y-0');
                        dropdownMenu.classList.add('opacity-0', 'invisible', 'translate-y-2');
                        // Réinitialiser l'icône de la flèche
                        const icon = button.querySelector('.fa-chevron-down');
                        if (icon) {
                            icon.classList.remove('rotate-180');
                        }
                    }
                });

                // Fermer le menu si l'utilisateur clique en dehors
                document.addEventListener('click', (event) => {
                    if (!container.contains(event.target)) {
                        button.setAttribute('aria-expanded', 'false');
                        dropdownMenu.classList.remove('opacity-100', 'visible', 'translate-y-0');
                        dropdownMenu.classList.add('opacity-0', 'invisible', 'translate-y-2');
                        const icon = button.querySelector('.fa-chevron-down');
                        if (icon) {
                            icon.classList.remove('rotate-180');
                        }
                    }
                });
            }
        });
        
        // Mobile Menu
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        const mobileMenuIcon = document.getElementById('mobile-menu-icon');

        if (mobileMenuBtn && mobileMenu && mobileMenuIcon) {
            mobileMenuBtn.addEventListener('click', () => {
                const isExpanded = mobileMenuBtn.getAttribute('aria-expanded') === 'true';
                mobileMenuBtn.setAttribute('aria-expanded', !isExpanded);
                mobileMenu.classList.toggle('hidden');
                mobileMenuIcon.classList.toggle('fa-bars');
                mobileMenuIcon.classList.toggle('fa-times');
            });
        }

        // Sous-menus mobiles
        const mobileSubMenus = [
            { btn: 'mobile-vie-scolaire-btn', menu: 'mobile-vie-scolaire-menu', icon: 'mobile-vie-scolaire-icon' },
            { btn: 'mobile-gestion-btn', menu: 'mobile-gestion-menu', icon: 'mobile-gestion-icon' }
        ];

        mobileSubMenus.forEach(item => {
            const btn = document.getElementById(item.btn);
            const menu = document.getElementById(item.menu);
            const icon = document.getElementById(item.icon);

            if (btn && menu && icon) {
                btn.addEventListener('click', () => {
                    const isExpanded = btn.getAttribute('aria-expanded') === 'true';
                    btn.setAttribute('aria-expanded', !isExpanded);
                    menu.classList.toggle('hidden');
                    icon.classList.toggle('rotate-180');
                });
            }
        });
    });

    // Fonctions de confirmation et de gestion
    function confirmerDeconnexion() {
        if (confirm("Êtes-vous sûr de vouloir vous déconnecter ?")) {
            // Redirection vers logout.php à la racine du projet
            window.location.href = "/cselitesweb/logout.php";
        }
    }

    function marquerToutesCommeLues() {
        // Fonctionnalité à implémenter, probablement avec une requête AJAX
        alert("Fonctionnalité 'Tout marquer comme lu' en cours de développement !");
    }

    // Fonction de sécurité pour l'affichage des données
    function securiser(chaine) {
        // Implémenter une fonction d'échappement pour les XSS, par exemple
        return chaine.replace(/</g, "&lt;").replace(/>/g, "&gt;");
    }
</script>
