<?php
// =====================================
// includes/header.php
// Navigation principale améliorée - CORRIGÉ
// =====================================

// Détermine la page active pour la navigation
$page_actuelle = basename($_SERVER['PHP_SELF'], '.php');

// Vérifie si l'utilisateur a des notifications non lues
$notifications_count = 0;
if (estConnecte() && isset($pdo)) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0");
        $stmt->execute([$_SESSION['user_id']]);
        $notifications_count = $stmt->fetchColumn();
        $_SESSION['notifications_count'] = $notifications_count;
    } catch (PDOException $e) {
        // Ignore silencieusement les erreurs
    }
}
?>

<!-- Navigation -->
<nav class="bg-white shadow-lg fixed w-full top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <!-- Logo et nom de l'établissement -->
            <div class="flex-shrink-0">
                <a class="flex flex-col items-start" href="index.php">
                   <div class="flex items-center">
                     <span class="font-bold text-primary-light text-lg" style="font-size: 24px;">Cours Secondaire</span>
                   </div>
                   <span class="text-yellow-400 ml-10 text-sm" style="font-size: 24px;">Elites Divo</span>
                </a>
            </div>
           
            <!-- Navigation desktop -->
            <div class="hidden lg:flex items-center space-x-6">
                <a href="index.php" class="<?= ($page_actuelle == 'index') ? 'text-blue-600 font-semibold border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600' ?> transition-all duration-200 py-2 flex items-center">
                    Accueil
                </a>
                <a href="apropos.php" class="<?= ($page_actuelle == 'apropos') ? 'text-blue-600 font-semibold border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600' ?> transition-all duration-200 py-2 flex items-center">
                   À propos
                </a>
                <a href="admissions.php" class="<?= ($page_actuelle == 'admissions') ? 'text-blue-600 font-semibold border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600' ?> transition-all duration-200 py-2 flex items-center">
                    Admissions
                </a>
                
                <!-- Dropdown Vie scolaire - CORRIGÉ -->
                <div class="relative dropdown-container">
                    <button id="vie-scolaire-btn" class="<?= (in_array($page_actuelle, ['vie-scolaire', 'emplois-temps', 'calendrier', 'resultats'])) ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600' ?> transition-all duration-200 py-2 flex items-center focus:outline-none">
                       Vie scolaire
                        <i id="vie-scolaire-icon" class="fas fa-chevron-down ml-1 text-xs transition-transform duration-200"></i>
                    </button>
                    <div id="vie-scolaire-dropdown" class="absolute left-0 mt-2 w-48 bg-white rounded-md shadow-lg border opacity-0 invisible transform translate-y-2 transition-all duration-200 z-50">
                        <div class="py-1">
                            <a href="vie-scolaire.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150">
                               Présentation
                            </a>
                            <a href="emplois-temps.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150">
                              Emplois du temps
                            </a>
                            <a href="calendrier.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150">
                              Calendrier scolaire
                            </a>
                            <a href="resultats.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors duration-150">
                                Résultats
                            </a>
                        </div>
                    </div>
                </div>
                
                <a href="albums.php" class="<?= ($page_actuelle == 'albums') ? 'text-blue-600 font-semibold border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600' ?> transition-all duration-200 py-2 flex items-center">
                    Albums
                </a>
                <a href="contact.php" class="<?= ($page_actuelle == 'contact') ? 'text-blue-600 font-semibold border-b-2 border-blue-600' : 'text-gray-700 hover:text-blue-600' ?> transition-all duration-200 py-2 flex items-center">
                    Contact
                </a>
                
                <?php if (estConnecte()): ?>
                    <!-- Notifications -->
                    <div class="relative dropdown-container">
                        <button id="notifications-btn" class="text-gray-700 hover:text-blue-600 p-2 relative focus:outline-none">
                            <i class="fas fa-bell text-lg"></i>
                            <?php if ($notifications_count > 0): ?>
                                <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center"><?= $notifications_count > 9 ? '9+' : $notifications_count ?></span>
                            <?php endif; ?>
                        </button>
                        <div id="notifications-dropdown" class="absolute right-0 mt-2 w-80 bg-white rounded-md shadow-lg border opacity-0 invisible transform translate-y-2 transition-all duration-200 z-50">
                            <div class="py-2">
                                <div class="px-4 py-2 border-b border-gray-100">
                                    <h3 class="text-sm font-semibold text-gray-900">Notifications</h3>
                                </div>
                                <div id="notifications-list" class="max-h-64 overflow-y-auto">
                                    <!-- Les notifications seront chargées ici via JavaScript -->
                                </div>
                                <div class="px-4 py-2 border-t border-gray-100">
                                    <a href="notifications.php" class="text-sm text-blue-600 hover:text-blue-800">Voir toutes les notifications</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Menu utilisateur -->
                    <div class="relative dropdown-container">
                        <button id="user-menu-button" class="flex items-center text-gray-700 hover:text-blue-600 focus:outline-none">
                            <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-blue-600 rounded-full flex items-center justify-center text-white text-sm font-medium mr-2 shadow-sm">
                                <?= strtoupper(substr(securiser($_SESSION['prenoms'] ?? 'U'), 0, 1)) ?>
                            </div>
                            <span class="hidden xl:inline font-medium"><?= securiser($_SESSION['prenoms'] ?? 'Utilisateur') ?></span>
                            <i class="fas fa-chevron-down ml-1 text-xs"></i>
                        </button>
                        <div id="user-menu" class="absolute right-0 mt-2 w-56 bg-white rounded-md shadow-lg border opacity-0 invisible transform translate-y-2 transition-all duration-200 z-50">
                            <div class="py-1">
                                <div class="px-4 py-2 border-b border-gray-100">
                                    <p class="text-sm font-medium text-gray-900"><?= securiser($_SESSION['prenoms'] . ' ' . $_SESSION['nom']) ?></p>
                                    <p class="text-xs text-gray-500"><?= ucfirst(getTypeUtilisateur()) ?></p>
                                </div>
                                
                                <?php if (getTypeUtilisateur() == 'eleve'): ?>
                                    <a href="espace-eleves.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                                        <i class="fas fa-user-graduate mr-3 w-4"></i>Mon espace élève
                                    </a>
                                    <a href="notes.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                                        <i class="fas fa-chart-bar mr-3 w-4"></i>Mes notes
                                    </a>
                                <?php elseif (getTypeUtilisateur() == 'parent'): ?>
                                    <a href="espace-parents.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                                        <i class="fas fa-users mr-3 w-4"></i>Espace parent
                                    </a>
                                    <a href="suivi-enfants.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                                        <i class="fas fa-child mr-3 w-4"></i>Suivi des enfants
                                    </a>
                                <?php elseif (getTypeUtilisateur() == 'enseignant'): ?>
                                    <a href="espace-enseignants.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                                        <i class="fas fa-chalkboard-teacher mr-3 w-4"></i>Espace enseignant
                                    </a>
                                    <a href="mes-classes.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                                        <i class="fas fa-users-class mr-3 w-4"></i>Mes classes
                                    </a>
                                <?php elseif (getTypeUtilisateur() == 'admin'): ?>
                                    <a href="admin/dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                                        <i class="fas fa-cogs mr-3 w-4"></i>Administration
                                    </a>
                                <?php endif; ?>
                                
                                <a href="profil.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                                    <i class="fas fa-user mr-3 w-4"></i>Mon profil
                                </a>
                                <a href="parametres.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600">
                                    <i class="fas fa-cog mr-3 w-4"></i>Paramètres
                                </a>
                                <div class="border-t border-gray-100"></div>
                                <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                    <i class="fas fa-sign-out-alt mr-3 w-4"></i>Déconnexion
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Boutons de connexion et inscription -->
                    <div class="flex items-center space-x-3">
                        <button onclick="window.location.href='login.php'" class="text-blue-600 hover:text-blue-800 font-medium transition-colors duration-200">
                            <i class="fas fa-sign-in-alt mr-1"></i>Connexion
                        </button>
                        <button onclick="window.location.href='inscriptions.php'" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-all duration-200 transform hover:scale-105 shadow-sm">
                            <i class="fas fa-user-plus mr-1"></i>S'inscrire
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Bouton menu mobile -->
            <div class="lg:hidden flex items-center">
                <button id="mobile-menu-btn" class="text-gray-500 hover:text-gray-600 focus:outline-none p-2">
                    <i id="mobile-menu-icon" class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Menu mobile -->
    <div id="mobile-menu" class="lg:hidden hidden bg-white border-t shadow-lg">
        <div class="px-4 pt-2 pb-3 space-y-1">
            <a href="index.php" class="<?= ($page_actuelle == 'index') ? 'bg-blue-50 text-blue-600 border-l-4 border-blue-600' : 'text-gray-700 hover:bg-gray-50' ?> block px-3 py-3 rounded-md font-medium">
                <i class="fas fa-home mr-3 w-4"></i>Accueil
            </a>
            <a href="apropos.php" class="<?= ($page_actuelle == 'apropos') ? 'bg-blue-50 text-blue-600 border-l-4 border-blue-600' : 'text-gray-700 hover:bg-gray-50' ?> block px-3 py-3 rounded-md font-medium">
                <i class="fas fa-info-circle mr-3 w-4"></i>À propos
            </a>
            <a href="admissions.php" class="<?= ($page_actuelle == 'admissions') ? 'bg-blue-50 text-blue-600 border-l-4 border-blue-600' : 'text-gray-700 hover:bg-gray-50' ?> block px-3 py-3 rounded-md font-medium">
                <i class="fas fa-graduation-cap mr-3 w-4"></i>Admissions
            </a>
            
            <!-- Sous-menu Vie scolaire mobile -->
            <div class="space-y-1">
                <button id="mobile-vie-scolaire-btn" class="w-full text-left px-3 py-3 text-gray-700 hover:bg-gray-50 rounded-md font-medium flex items-center justify-between">
                    <span><i class="fas fa-school mr-3 w-4"></i>Vie scolaire</span>
                    <i id="mobile-vie-scolaire-icon" class="fas fa-chevron-down text-sm"></i>
                </button>
                <div id="mobile-vie-scolaire-menu" class="hidden pl-6 space-y-1">
                    <a href="vie-scolaire.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded">Présentation</a>
                    <a href="emplois-temps.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded">Emplois du temps</a>
                    <a href="calendrier.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded">Calendrier scolaire</a>
                    <a href="resultats.php" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded">Résultats</a>
                </div>
            </div>
            
            <a href="actualites.php" class="<?= ($page_actuelle == 'actualites') ? 'bg-blue-50 text-blue-600 border-l-4 border-blue-600' : 'text-gray-700 hover:bg-gray-50' ?> block px-3 py-3 rounded-md font-medium">
                <i class="fas fa-newspaper mr-3 w-4"></i>Actualités
            </a>
            <a href="albums.php" class="<?= ($page_actuelle == 'albums') ? 'bg-blue-50 text-blue-600 border-l-4 border-blue-600' : 'text-gray-700 hover:bg-gray-50' ?> block px-3 py-3 rounded-md font-medium">
                <i class="fas fa-images mr-3 w-4"></i>Albums
            </a>
            <a href="contact.php" class="<?= ($page_actuelle == 'contact') ? 'bg-blue-50 text-blue-600 border-l-4 border-blue-600' : 'text-gray-700 hover:bg-gray-50' ?> block px-3 py-3 rounded-md font-medium">
                <i class="fas fa-envelope mr-3 w-4"></i>Contact
            </a>
            
            <?php if (estConnecte()): ?>
                <div class="border-t border-gray-200 pt-3 mt-3">
                    <div class="px-3 py-2">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-blue-600 rounded-full flex items-center justify-center text-white font-medium mr-3">
                                <?= strtoupper(substr(securiser($_SESSION['prenoms'] ?? 'U'), 0, 1)) ?>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900"><?= securiser($_SESSION['prenoms'] ?? 'Utilisateur') ?></p>
                                <p class="text-xs text-gray-500"><?= ucfirst(getTypeUtilisateur()) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (getTypeUtilisateur() == 'eleve'): ?>
                        <a href="espace-eleves.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-50 rounded-md">
                            <i class="fas fa-user-graduate mr-3 w-4"></i>Mon espace élève
                        </a>
                    <?php elseif (getTypeUtilisateur() == 'parent'): ?>
                        <a href="espace-parents.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-50 rounded-md">
                            <i class="fas fa-users mr-3 w-4"></i>Espace parent
                        </a>
                    <?php elseif (getTypeUtilisateur() == 'enseignant'): ?>
                        <a href="espace-enseignants.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-50 rounded-md">
                            <i class="fas fa-chalkboard-teacher mr-3 w-4"></i>Espace enseignant
                        </a>
                    <?php elseif (getTypeUtilisateur() == 'admin'): ?>
                        <a href="admin/dashboard.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-50 rounded-md">
                            <i class="fas fa-cogs mr-3 w-4"></i>Administration
                        </a>
                    <?php endif; ?>
                    
                    <a href="notifications.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-50 rounded-md flex items-center justify-between">
                        <span><i class="fas fa-bell mr-3 w-4"></i>Notifications</span>
                        <?php if ($notifications_count > 0): ?>
                            <span class="bg-red-500 text-white text-xs rounded-full px-2 py-1"><?= $notifications_count ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="profil.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-50 rounded-md">
                        <i class="fas fa-user mr-3 w-4"></i>Mon profil
                    </a>
                    <a href="logout.php" class="block px-3 py-2 text-red-600 hover:bg-red-50 rounded-md">
                        <i class="fas fa-sign-out-alt mr-3 w-4"></i>Déconnexion
                    </a>
                </div>
            <?php else: ?>
                <div class="border-t border-gray-200 pt-3 mt-3 space-y-2">
                    <button onclick="window.location.href='login.php'" class="w-full text-left px-3 py-2 text-blue-600 hover:bg-blue-50 rounded-md font-medium">
                        <i class="fas fa-sign-in-alt mr-3 w-4"></i>Connexion
                    </button>
                    <button onclick="window.location.href='inscriptions.php'" class="w-full bg-blue-600 text-white px-3 py-2 rounded-md text-center font-medium hover:bg-blue-700 transition-colors">
                        <i class="fas fa-user-plus mr-2"></i>S'inscrire
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Barre de notifications/messages flash -->
<?php 
$messages = getMessages();
if (!empty($messages)): 
?>
<div id="notification-bar" class="fixed top-16 left-0 right-0 z-40">
    <?php foreach ($messages as $index => $message): ?>
        <div class="alert-<?= $message['type'] ?> bg-<?= $message['type'] == 'success' ? 'green' : ($message['type'] == 'error' ? 'red' : ($message['type'] == 'warning' ? 'yellow' : 'blue')) ?>-100 border-l-4 border-<?= $message['type'] == 'success' ? 'green' : ($message['type'] == 'error' ? 'red' : ($message['type'] == 'warning' ? 'yellow' : 'blue')) ?>-500 text-<?= $message['type'] == 'success' ? 'green' : ($message['type'] == 'error' ? 'red' : ($message['type'] == 'warning' ? 'yellow' : 'blue')) ?>-700 px-4 py-3 mx-4 mt-2 rounded-r shadow-md relative">
            <div class="flex items-center">
                <i class="fas fa-<?= $message['type'] == 'success' ? 'check-circle' : ($message['type'] == 'error' ? 'exclamation-circle' : ($message['type'] == 'warning' ? 'exclamation-triangle' : 'info-circle')) ?> mr-2"></i>
                <span><?= securiser($message['message']) ?></span>
            </div>
            <button class="absolute top-2 right-2 text-gray-500 hover:text-gray-700" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    <?php endforeach; ?>
</div>

<script>
// Auto-masquer les notifications après 5 secondes
setTimeout(() => {
    const notificationBar = document.getElementById('notification-bar');
    if (notificationBar) {
        notificationBar.style.transition = 'opacity 0.5s';
        notificationBar.style.opacity = '0';
        setTimeout(() => notificationBar.remove(), 500);
    }
}, 5000);
</script>
<?php endif; ?>

<script>
// Scripts de navigation - CORRIGÉ
document.addEventListener('DOMContentLoaded', function() {
    // ===== GESTION DES DROPDOWNS DESKTOP =====
    function initDropdown(buttonId, dropdownId, iconId = null) {
        const button = document.getElementById(buttonId);
        const dropdown = document.getElementById(dropdownId);
        const icon = iconId ? document.getElementById(iconId) : null;
        
        if (!button || !dropdown) return;
        
        let isOpen = false;
        
        button.addEventListener('click', function(e) {
            e.stopPropagation();
            
            // Fermer tous les autres dropdowns
            document.querySelectorAll('.dropdown-container [id$="-dropdown"]').forEach(otherDropdown => {
                if (otherDropdown !== dropdown) {
                    otherDropdown.classList.remove('opacity-100', 'visible');
                    otherDropdown.classList.add('opacity-0', 'invisible');
                }
            });
            
            // Réinitialiser toutes les icônes
            document.querySelectorAll('.dropdown-container [id$="-icon"]').forEach(otherIcon => {
                if (otherIcon !== icon) {
                    otherIcon.classList.remove('fa-chevron-up');
                    otherIcon.classList.add('fa-chevron-down');
                }
            });
            
            // Toggle le dropdown actuel
            isOpen = !isOpen;
            
            if (isOpen) {
                dropdown.classList.remove('opacity-0', 'invisible', 'translate-y-2');
                dropdown.classList.add('opacity-100', 'visible', 'translate-y-0');
                if (icon) {
                    icon.classList.remove('fa-chevron-down');
                    icon.classList.add('fa-chevron-up');
                }
                
                // Charger les notifications si c'est le menu notifications
                if (dropdownId === 'notifications-dropdown') {
                    chargerNotifications();
                }
            } else {
                dropdown.classList.remove('opacity-100', 'visible', 'translate-y-0');
                dropdown.classList.add('opacity-0', 'invisible', 'translate-y-2');
                if (icon) {
                    icon.classList.remove('fa-chevron-up');
                    icon.classList.add('fa-chevron-down');
                }
            }
        });
        
        // Fermer en cliquant ailleurs
        document.addEventListener('click', function() {
            if (isOpen) {
                isOpen = false;
                dropdown.classList.remove('opacity-100', 'visible', 'translate-y-0');
                dropdown.classList.add('opacity-0', 'invisible', 'translate-y-2');
                if (icon) {
                    icon.classList.remove('fa-chevron-up');
                    icon.classList.add('fa-chevron-down');
                }
            }
        });
        
        // Empêcher la fermeture en cliquant dans le dropdown
        dropdown.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
    
    // Initialiser tous les dropdowns
    initDropdown('vie-scolaire-btn', 'vie-scolaire-dropdown', 'vie-scolaire-icon');
    initDropdown('user-menu-button', 'user-menu');
    initDropdown('notifications-btn', 'notifications-dropdown');
    
    // ===== MENU MOBILE =====
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    const mobileMenuIcon = document.getElementById('mobile-menu-icon');
    
    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            mobileMenu.classList.toggle('hidden');
            mobileMenuIcon.classList.toggle('fa-bars');
            mobileMenuIcon.classList.toggle('fa-times');
        });
    }
    
    // Sous-menu mobile Vie scolaire
    const mobileVieScolaireBtn = document.getElementById('mobile-vie-scolaire-btn');
    const mobileVieScolaireMenu = document.getElementById('mobile-vie-scolaire-menu');
    const mobileVieScolaireIcon = document.getElementById('mobile-vie-scolaire-icon');
    
    if (mobileVieScolaireBtn && mobileVieScolaireMenu) {
        mobileVieScolaireBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            mobileVieScolaireMenu.classList.toggle('hidden');
            mobileVieScolaireIcon.classList.toggle('fa-chevron-down');
            mobileVieScolaireIcon.classList.toggle('fa-chevron-up');
        });
    }
    
    // Fermer le menu mobile en cliquant ailleurs
    document.addEventListener('click', function() {
        if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
            mobileMenu.classList.add('hidden');
            mobileMenuIcon.classList.remove('fa-times');
            mobileMenuIcon.classList.add('fa-bars');
        }
    });
    
    // ===== FONCTION POUR CHARGER LES NOTIFICATIONS =====
    function chargerNotifications() {
        const notificationsList = document.getElementById('notifications-list');
        if (!notificationsList) return;
        
        // Afficher un loader
        notificationsList.innerHTML = '<div class="px-4 py-8 text-center text-gray-500"><i class="fas fa-spinner fa-spin mr-2"></i>Chargement...</div>';
        
        // Simuler le chargement des notifications (remplacer par un appel AJAX réel)
        setTimeout(() => {
            fetch('api/notifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.length === 0) {
                        notificationsList.innerHTML = '<div class="px-4 py-8 text-center text-gray-500"><i class="fas fa-bell-slash mr-2"></i>Aucune notification</div>';
                    } else {
                        let html = '';
                        data.forEach(notification => {
                            html += `
                                <div class="px-4 py-3 hover:bg-gray-50 border-b border-gray-100 cursor-pointer ${!notification.lu ? 'bg-blue-50' : ''}" onclick="marquerCommeLue(${notification.id})">
                                    <div class="flex items-start">
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-${notification.type === 'info' ? 'info-circle text-blue-500' : notification.type === 'success' ? 'check-circle text-green-500' : notification.type === 'warning' ? 'exclamation-triangle text-yellow-500' : 'exclamation-circle text-red-500'}"></i>
                                        </div>
                                        <div class="ml-3 flex-1">
                                            <p class="text-sm font-medium text-gray-900">${notification.titre}</p>
                                            <p class="text-xs text-gray-600 mt-1">${notification.message}</p>
                                            <p class="text-xs text-gray-400 mt-1">${notification.date}</p>
                                        </div>
                                        ${!notification.lu ? '<div class="w-2 h-2 bg-blue-500 rounded-full ml-2"></div>' : ''}
                                    </div>
                                </div>
                            `;
                        });
                        notificationsList.innerHTML = html;
                    }
                })
                .catch(error => {
                    console.error('Erreur lors du chargement des notifications:', error);
                    notificationsList.innerHTML = '<div class="px-4 py-8 text-center text-red-500"><i class="fas fa-exclamation-triangle mr-2"></i>Erreur de chargement</div>';
                });
        }, 500);
    }
    
    // ===== FONCTION POUR MARQUER UNE NOTIFICATION COMME LUE =====
    window.marquerCommeLue = function(notificationId) {
        fetch('api/marquer-notification-lue.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: notificationId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Actualiser le compteur de notifications
                const badge = document.querySelector('#notifications-btn .bg-red-500');
                if (badge) {
                    const count = parseInt(badge.textContent);
                    if (count <= 1) {
                        badge.remove();
                    } else {
                        badge.textContent = count - 1;
                    }
                }
                // Recharger les notifications
                chargerNotifications();
            }
        })
        .catch(error => console.error('Erreur:', error));
    };
    
    // ===== ACTUALISATION AUTOMATIQUE DES NOTIFICATIONS =====
    // Actualiser les notifications toutes les 30 secondes
    setInterval(() => {
        if (<?= estConnecte() ? 'true' : 'false' ?>) {
            fetch('api/check-notifications.php')
                .then(response => response.json())
                .then(data => {
                    const badge = document.querySelector('#notifications-btn .bg-red-500');
                    if (data.count > 0) {
                        if (badge) {
                            badge.textContent = data.count > 9 ? '9+' : data.count;
                        } else {
                            // Créer le badge s'il n'existe pas
                            const notificationsBtn = document.getElementById('notifications-btn');
                            const newBadge = document.createElement('span');
                            newBadge.className = 'absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center';
                            newBadge.textContent = data.count > 9 ? '9+' : data.count;
                            notificationsBtn.appendChild(newBadge);
                        }
                    } else if (badge) {
                        badge.remove();
                    }
                })
                .catch(error => console.error('Erreur lors de la vérification des notifications:', error));
        }
    }, 30000);
    
    // ===== AMÉLIORATION DE L'ACCESSIBILITÉ =====
    // Gestion clavier pour les dropdowns
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            // Fermer tous les dropdowns avec Échap
            document.querySelectorAll('.dropdown-container [id$="-dropdown"]').forEach(dropdown => {
                dropdown.classList.remove('opacity-100', 'visible', 'translate-y-0');
                dropdown.classList.add('opacity-0', 'invisible', 'translate-y-2');
            });
            
            // Réinitialiser les icônes
            document.querySelectorAll('.dropdown-container [id$="-icon"]').forEach(icon => {
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
            });
            
            // Fermer le menu mobile
            if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
                mobileMenu.classList.add('hidden');
                mobileMenuIcon.classList.remove('fa-times');
                mobileMenuIcon.classList.add('fa-bars');
            }
        }
    });
    
    // ===== OPTIMISATION POUR LES PERFORMANCES =====
    // Debounce pour éviter les appels trop fréquents
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    // Version optimisée du resize handler
    const handleResize = debounce(() => {
        // Fermer tous les menus lors du redimensionnement
        document.querySelectorAll('.dropdown-container [id$="-dropdown"]').forEach(dropdown => {
            dropdown.classList.remove('opacity-100', 'visible', 'translate-y-0');
            dropdown.classList.add('opacity-0', 'invisible', 'translate-y-2');
        });
        
        if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
            mobileMenu.classList.add('hidden');
            mobileMenuIcon.classList.remove('fa-times');
            mobileMenuIcon.classList.add('fa-bars');
        }
    }, 150);
    
    window.addEventListener('resize', handleResize);
    
    // ===== INDICATEUR DE STATUT DE CONNEXION =====
    // Vérifier le statut de connexion périodiquement
    if (<?= estConnecte() ? 'true' : 'false' ?>) {
        setInterval(() => {
            fetch('api/check-session.php')
                .then(response => response.json())
                .then(data => {
                    if (!data.connected) {
                        // Session expirée, rediriger vers la page de connexion
                        window.location.href = 'login.php?expired=1';
                    }
                })
                .catch(error => {
                    // Ignorer les erreurs de réseau silencieusement
                    console.debug('Vérification de session échouée:', error);
                });
        }, 300000); // Vérifier toutes les 5 minutes
    }
});
</script>