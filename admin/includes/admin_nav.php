<?php
// Récupération des informations utilisateur
$user_name = $_SESSION['user_name'] ?? 'Administrateur';
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<nav class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <!-- Logo et navigation principale -->
            <div class="flex items-center space-x-8">
                <div class="flex-shrink-0">
                    <a href="../index.php" class="flex items-center">
                        <img src="../assets/images/logo.png" alt="Logo" class="h-8 w-auto">
                        <span class="ml-2 text-lg font-semibold text-gray-900">Admin</span>
                    </a>
                </div>
                
                <div class="hidden md:flex space-x-6">
                    <a href="dashboard.php" 
                       class="<?= $current_page === 'dashboard' ? 'text-purple-600 border-b-2 border-purple-600' : 'text-gray-600 hover:text-gray-900' ?> px-3 py-2 text-sm font-medium transition-colors">
                        <i class="fas fa-chart-line mr-2"></i>Tableau de bord
                    </a>
                    
                    <div class="relative group">
                        <button class="<?= in_array($current_page, ['gestion_albums', 'gestion_photos']) ? 'text-purple-600' : 'text-gray-600 hover:text-gray-900' ?> px-3 py-2 text-sm font-medium transition-colors flex items-center">
                            <i class="fas fa-images mr-2"></i>Galerie
                            <i class="fas fa-chevron-down ml-1 text-xs"></i>
                        </button>
                        <div class="absolute left-0 mt-1 w-48 bg-white rounded-md shadow-lg opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                            <div class="py-1">
                                <a href="gestion_albums.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-folder mr-2"></i>Gestion des albums
                                </a>
                                <a href="gestion_photos.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-camera mr-2"></i>Gestion des photos
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="relative group">
                        <button class="<?= in_array($current_page, ['gestion_articles', 'gestion_annonces']) ? 'text-purple-600' : 'text-gray-600 hover:text-gray-900' ?> px-3 py-2 text-sm font-medium transition-colors flex items-center">
                            <i class="fas fa-newspaper mr-2"></i>Contenu
                            <i class="fas fa-chevron-down ml-1 text-xs"></i>
                        </button>
                        <div class="absolute left-0 mt-1 w-48 bg-white rounded-md shadow-lg opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                            <div class="py-1">
                                <a href="gestion_articles.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-file-alt mr-2"></i>Articles
                                </a>
                                <a href="gestion_annonces.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-bullhorn mr-2"></i>Annonces
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <a href="gestion_utilisateurs.php" 
                       class="<?= $current_page === 'gestion_utilisateurs' ? 'text-purple-600 border-b-2 border-purple-600' : 'text-gray-600 hover:text-gray-900' ?> px-3 py-2 text-sm font-medium transition-colors">
                        <i class="fas fa-users mr-2"></i>Utilisateurs
                    </a>
                    
                    <a href="parametres.php" 
                       class="<?= $current_page === 'parametres' ? 'text-purple-600 border-b-2 border-purple-600' : 'text-gray-600 hover:text-gray-900' ?> px-3 py-2 text-sm font-medium transition-colors">
                        <i class="fas fa-cog mr-2"></i>Paramètres
                    </a>
                </div>
            </div>
            
            <!-- Actions utilisateur -->
            <div class="flex items-center space-x-4">
                <!-- Notifications -->
                <div class="relative">
                    <button class="text-gray-600 hover:text-gray-900 p-2">
                        <i class="fas fa-bell text-lg"></i>
                        <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">3</span>
                    </button>
                </div>
                
                <!-- Voir le site -->
                <a href="../index.php" 
                   class="text-gray-600 hover:text-gray-900 px-3 py-2 text-sm font-medium transition-colors">
                    <i class="fas fa-external-link-alt mr-2"></i>Voir le site
                </a>
                
                <!-- Menu utilisateur -->
                <div class="relative group">
                    <button class="flex items-center text-gray-600 hover:text-gray-900 px-3 py-2 text-sm font-medium transition-colors">
                        <div class="w-8 h-8 bg-purple-600 rounded-full flex items-center justify-center text-white text-sm font-semibold mr-2">
                            <?= strtoupper(substr($user_name, 0, 1)) ?>
                        </div>
                        <span class="hidden md:block"><?= sanitizeInput($user_name, 'string') ?></span>
                        <i class="fas fa-chevron-down ml-2 text-xs"></i>
                    </button>
                    
                    <div class="absolute right-0 mt-1 w-48 bg-white rounded-md shadow-lg opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                        <div class="py-1">
                            <a href="profil.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <i class="fas fa-user mr-2"></i>Mon profil
                            </a>
                            <a href="parametres.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <i class="fas fa-cog mr-2"></i>Paramètres
                            </a>
                            <div class="border-t border-gray-100"></div>
                            <a href="../logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                <i class="fas fa-sign-out-alt mr-2"></i>Déconnexion
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Navigation mobile -->
    <div class="md:hidden" id="mobile-menu" style="display: none;">
        <div class="px-2 pt-2 pb-3 space-y-1 bg-white border-t border-gray-200">
            <a href="dashboard.php" class="block px-3 py-2 text-base font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-50">
                <i class="fas fa-chart-line mr-2"></i>Tableau de bord
            </a>
            <a href="gestion_albums.php" class="block px-3 py-2 text-base font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-50">
                <i class="fas fa-folder mr-2"></i>Albums
            </a>
            <a href="gestion_photos.php" class="block px-3 py-2 text-base font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-50">
                <i class="fas fa-camera mr-2"></i>Photos
            </a>
            <a href="gestion_articles.php" class="block px-3 py-2 text-base font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-50">
                <i class="fas fa-file-alt mr-2"></i>Articles
            </a>
            <a href="gestion_annonces.php" class="block px-3 py-2 text-base font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-50">
                <i class="fas fa-bullhorn mr-2"></i>Annonces
            </a>
            <a href="gestion_utilisateurs.php" class="block px-3 py-2 text-base font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-50">
                <i class="fas fa-users mr-2"></i>Utilisateurs
            </a>
        </div>
    </div>
</nav>

<script>
// Toggle mobile menu
function toggleMobileMenu() {
    const menu = document.getElementById('mobile-menu');
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
}

// Ajouter le bouton menu mobile si nécessaire
document.addEventListener('DOMContentLoaded', function() {
    const nav = document.querySelector('nav .flex.justify-between');
    const mobileButton = document.createElement('button');
    mobileButton.className = 'md:hidden text-gray-600 hover:text-gray-900 p-2';
    mobileButton.innerHTML = '<i class="fas fa-bars"></i>';
    mobileButton.onclick = toggleMobileMenu;
    
    // Insérer le bouton avant les actions utilisateur
    const userActions = nav.children[1];
    nav.insertBefore(mobileButton, userActions);
});
</script>