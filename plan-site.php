<?php
/**
 * Plan du site - Cours Secondaire Elites Divo
 */

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';

// Configuration session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Structure du site (peut être générée dynamiquement depuis la base de données)
$site_structure = [
    'Accueil' => [
        'url' => 'index.php',
        'description' => 'Page d\'accueil de l\'établissement',
        'icon' => 'fas fa-home',
        'priority' => 1.0,
        'lastmod' => date('Y-m-d'),
        'children' => []
    ],
    'À propos' => [
        'url' => 'apropos.php',
        'description' => 'Présentation de l\'établissement, histoire, valeurs et équipe pédagogique',
        'icon' => 'fas fa-info-circle',
        'priority' => 0.9,
        'lastmod' => date('Y-m-d'),
        'children' => [
            'Histoire' => ['url' => 'apropos.php#histoire', 'description' => 'Histoire de l\'établissement'],
            'Mission et Valeurs' => ['url' => 'apropos.php#mission', 'description' => 'Notre mission éducative'],
            'Équipe pédagogique' => ['url' => 'apropos.php#equipe', 'description' => 'Nos enseignants et personnel'],
            'Infrastructures' => ['url' => 'apropos.php#infrastructures', 'description' => 'Nos installations']
        ]
    ],
    'Programmes éducatifs' => [
        'url' => 'programmes.php',
        'description' => 'Cursus et programmes pédagogiques proposés',
        'icon' => 'fas fa-graduation-cap',
        'priority' => 0.9,
        'lastmod' => date('Y-m-d'),
        'children' => [
            '6ème' => ['url' => 'programmes.php#sixieme', 'description' => 'Programme de la classe de 6ème'],
            '5ème' => ['url' => 'programmes.php#cinquieme', 'description' => 'Programme de la classe de 5ème'],
            '4ème' => ['url' => 'programmes.php#quatrieme', 'description' => 'Programme de la classe de 4ème'],
            '3ème' => ['url' => 'programmes.php#troisieme', 'description' => 'Programme de la classe de 3ème'],
            'Activités extra-scolaires' => ['url' => 'programmes.php#activites', 'description' => 'Sports, clubs et activités']
        ]
    ],
    'Admissions' => [
        'url' => 'admissions.php',
        'description' => 'Informations sur les admissions et procédures d\'inscription',
        'icon' => 'fas fa-user-plus',
        'priority' => 0.9,
        'lastmod' => date('Y-m-d'),
        'children' => [
            'Procédure d\'admission' => ['url' => 'admissions.php#procedure', 'description' => 'Étapes d\'admission'],
            'Frais de scolarité' => ['url' => 'admissions.php#frais', 'description' => 'Coûts et modalités de paiement'],
            'Calendrier scolaire' => ['url' => 'admissions.php#calendrier', 'description' => 'Dates importantes'],
            'Inscription en ligne' => ['url' => 'inscriptions.php', 'description' => 'Formulaire de pré-inscription']
        ]
    ],
    'Inscription' => [
        'url' => 'inscriptions.php',
        'description' => 'Formulaire de pré-inscription en ligne',
        'icon' => 'fas fa-edit',
        'priority' => 0.8,
        'lastmod' => date('Y-m-d'),
        'children' => []
    ],
    'Vie scolaire' => [
        'url' => 'vie-scolaire.php',
        'description' => 'Informations sur la vie quotidienne à l\'école',
        'icon' => 'fas fa-school',
        'priority' => 0.7,
        'lastmod' => date('Y-m-d'),
        'children' => [
            'Règlement intérieur' => ['url' => 'vie-scolaire.php#reglement', 'description' => 'Règles de vie scolaire'],
            'Emploi du temps' => ['url' => 'vie-scolaire.php#emploi-temps', 'description' => 'Organisation des cours'],
            'Cantine scolaire' => ['url' => 'vie-scolaire.php#cantine', 'description' => 'Restauration scolaire'],
            'Transport' => ['url' => 'vie-scolaire.php#transport', 'description' => 'Solutions de transport']
        ]
    ],  // 👈 ACCOLADE FERMANTE MANQUANTE AJOUTÉE ICI
    'albums' => [
        'url' => 'admin/gestion_albums.php',
        'description' => 'Galerie photo et vidéos des événements scolaires',
        'icon' => 'fas fa-photo-video',
        'priority' => 0.6,
        'lastmod' => date('Y-m-d'),
        'children' => [
            'Photos récentes' => ['url' => 'admin/gestion_photos.php#photos', 'description' => 'Galerie de photos'],
            'Vidéos' => ['url' => 'albums.php#videos', 'description' => 'Vidéos des événements'],
            'Souvenirs d\'anciens élèves' => ['url' => 'albums.php#anciens', 'description' => 'Témoignages et souvenirs']
        ]
    ],
    'Blog' => [
        'url' => 'admin/gestion_articles.php',
        'description' => 'Articles et actualités du blog',
        'icon' => 'fas fa-blog',
        'priority' => 0.5,
        'lastmod' => date('Y-m-d'),
        'children' => [
            'Derniers articles' => ['url' => 'admin/gestion_articles.php#articles', 'description' => 'Articles récents'],
            'Annonces' => ['url' => 'admin/gestion_annonces.php#annonces', 'description' => 'Catégories d\'annonces'],
        ]
    ],
    'Actualités' => [
        'url' => 'actualites.php',
        'description' => 'Actualités et événements de l\'établissement',
        'icon' => 'fas fa-newspaper',
        'priority' => 0.6,
        'lastmod' => date('Y-m-d'),
        'children' => [
            'Événements' => ['url' => 'actualites.php#evenements', 'description' => 'Événements scolaires'],
            'Résultats' => ['url' => 'actualites.php#resultats', 'description' => 'Résultats d\'examens'],
            'Communications' => ['url' => 'actualites.php#communications', 'description' => 'Informations importantes']
        ]
    ],
    'Ressources' => [
        'url' => 'ressources.php',
        'description' => 'Ressources pédagogiques et documents',
        'icon' => 'fas fa-book',
        'priority' => 0.6,
        'lastmod' => date('Y-m-d'),
        'children' => [
            'Bibliothèque' => ['url' => 'ressources.php#bibliotheque', 'description' => 'Ressources de la bibliothèque'],
            'Documents pédagogiques' => ['url' => 'ressources.php#documents', 'description' => 'Supports de cours'],
            'Orientation' => ['url' => 'ressources.php#orientation', 'description' => 'Guide d\'orientation']
        ]
    ],
    'Contact' => [
        'url' => 'contact.php',
        'description' => 'Coordonnées et formulaire de contact',
        'icon' => 'fas fa-envelope',
        'priority' => 0.8,
        'lastmod' => date('Y-m-d'),
        'children' => [
            'Coordonnées' => ['url' => 'contact.php#coordonnees', 'description' => 'Adresse et téléphone'],
            'Formulaire' => ['url' => 'contact.php#formulaire', 'description' => 'Nous contacter'],
            'Plan d\'accès' => ['url' => 'contact.php#acces', 'description' => 'Comment nous trouver']
        ]
    ],
    'Espace Parents' => [
        'url' => 'espace-parents.php',
        'description' => 'Espace dédié aux parents d\'élèves (connexion requise)',
        'icon' => 'fas fa-users',
        'priority' => 0.5,
        'lastmod' => date('Y-m-d'),
        'children' => [
            'Connexion' => ['url' => 'login.php', 'description' => 'Se connecter à l\'espace parents'],
            'Suivi scolaire' => ['url' => 'espace-parents.php#suivi', 'description' => 'Bulletins et notes'],
            'Communications' => ['url' => 'espace-parents.php#messages', 'description' => 'Messages de l\'école']
        ]
    ],
    'Administration' => [
        'url' => 'admin/',
        'description' => 'Interface d\'administration (accès restreint)',
        'icon' => 'fas fa-cogs',
        'priority' => 0.0,
        'lastmod' => date('Y-m-d'),
        'children' => [
            'Connexion admin' => ['url' => 'login.php', 'description' => 'Accès administrateur'],
            'Tableau de bord' => ['url' => 'admin/dashboard.php', 'description' => 'Gestion de l\'établissement'],
            'Gestion élèves' => ['url' => 'espace-eleves.php', 'description' => 'Gestion des dossiers élèves'],
            'Inscriptions' => ['url' => 'inscriptions.php', 'description' => 'Gestion des pré-inscriptions']
        ]
    ]
];

$legal_pages = [
    'Mentions légales' => [
        'url' => 'mentions-legales.php',
        'description' => 'Informations légales et réglementaires',
        'icon' => 'fas fa-info-circle',
        'priority' => 0.3,
        'lastmod' => date('Y-m-d')
    ],
    'Politique de confidentialité' => [
        'url' => 'politique-confidentialite.php',
        'description' => 'Protection et traitement des données personnelles',
        'icon' => 'fas fa-shield-alt',
        'priority' => 0.3,
        'lastmod' => date('Y-m-d')
    ],
    'Conditions d\'utilisation' => [
        'url' => 'conditions-utilisation.php',
        'description' => 'Termes et conditions d\'utilisation du site',
        'icon' => 'fas fa-file-contract',
        'priority' => 0.3,
        'lastmod' => date('Y-m-d')
    ],
    'Plan du site' => [
        'url' => 'plan-site.php',
        'description' => 'Navigation et structure du site web',
        'icon' => 'fas fa-sitemap',
        'priority' => 0.2,
        'lastmod' => date('Y-m-d')
    ]
];


// Statistiques du site
$total_pages = count($site_structure) + count($legal_pages);
foreach ($site_structure as $section) {
    $total_pages += count($section['children']);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plan du site - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Plan de navigation du site web du Cours Secondaire Elites Divo - Structure complète et liens vers toutes les pages">
    <meta name="robots" content="index, follow">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    
    <!-- Sécurité -->
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta http-equiv="X-Frame-Options" content="DENY">
    <meta http-equiv="X-XSS-Protection" content="1; mode=block">
    
    <style>
        .font-inter { font-family: 'Inter', sans-serif; }
        .sitemap-content { 
            max-width: 1200px; 
            margin: 0 auto; 
            line-height: 1.6;
        }
        .section-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .section-card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .page-link {
            color: #2563eb;
            text-decoration: none;
            padding: 0.5rem 0;
            display: block;
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        .page-link:hover {
            background: #f0f9ff;
            padding-left: 1rem;
            color: #1d4ed8;
        }
        .child-link {
            color: #059669;
            font-size: 0.9rem;
            padding: 0.25rem 0 0.25rem 1.5rem;
            display: block;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .child-link:hover {
            color: #047857;
            padding-left: 2rem;
            background: #f0fdf4;
            border-radius: 4px;
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
        }
        .quick-nav {
            position: sticky;
            top: 20px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .breadcrumb {
            background: #f1f5f9;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            font-size: 0.9rem;
        }
        .priority-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            font-weight: 500;
        }
        .priority-high { background: #fee2e2; color: #dc2626; }
        .priority-medium { background: #fef3c7; color: #d97706; }
        .priority-low { background: #dcfce7; color: #16a34a; }
        .search-box {
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            width: 100%;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        .search-box:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        .highlight {
            background-color: yellow;
            padding: 0.1rem 0.2rem;
            border-radius: 3px;
        }
        @media print {
            .quick-nav, .search-box, .no-print { display: none !important; }
            .section-card { break-inside: avoid; }
        }
    </style>
</head>
<body class="font-inter bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <img src="assets/images/logo.png" alt="Logo CSED" class="h-10 w-auto" onerror="this.style.display='none'">
                    <div class="ml-3">
                        <h1 class="text-lg font-semibold text-blue-900">Cours Secondaire Elites Divo</h1>
                    </div>
                </div>
                <div class="hidden md:flex items-center space-x-8">
                    <a href="index.php" class="text-gray-700 hover:text-blue-600 transition-colors">Accueil</a>
                    <a href="apropos.php" class="text-gray-700 hover:text-blue-600 transition-colors">À propos</a>
                    <a href="admissions.php" class="text-gray-700 hover:text-blue-600 transition-colors">Admissions</a>
                    <a href="contact.php" class="text-gray-700 hover:text-blue-600 transition-colors">Contact</a>
                </div>
                <div class="md:hidden flex items-center">
                    <button id="mobile-menu-button" class="text-gray-700">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Menu mobile -->
        <div id="mobile-menu" class="hidden md:hidden bg-white border-t">
            <div class="px-2 pt-2 pb-3 space-y-1">
                <a href="index.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded-md">Accueil</a>
                <a href="apropos.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded-md">À propos</a>
                <a href="admissions.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded-md">Admissions</a>
                <a href="contact.php" class="block px-3 py-2 text-gray-700 hover:bg-gray-100 rounded-md">Contact</a>
            </div>
        </div>
    </nav>

    <!-- En-tête -->
    <section class="bg-gradient-to-r from-indigo-900 to-purple-700 text-white py-16">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <h1 class="text-4xl font-bold mb-4">Plan du site</h1>
            <p class="text-xl opacity-90">Structure complète et navigation du site web</p>
            <p class="text-sm opacity-75 mt-2">Dernière mise à jour : <?php echo date('d/m/Y à H:i'); ?></p>
        </div>
    </section>

    <!-- Contenu principal -->
    <section class="py-16">
        <div class="sitemap-content px-4">
            
            <!-- Fil d'Ariane -->
            <div class="breadcrumb">
                <i class="fas fa-home mr-2"></i>
                <a href="index.php" class="text-blue-600 hover:underline">Accueil</a>
                <i class="fas fa-chevron-right mx-2 text-gray-400"></i>
                <span class="text-gray-700">Plan du site</span>
            </div>

            <!-- Statistiques du site -->
            <div class="stats-card">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 text-center">
                    <div>
                        <div class="text-3xl font-bold mb-2"><?php echo $total_pages; ?></div>
                        <div class="text-sm opacity-90">Pages totales</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold mb-2"><?php echo count($site_structure); ?></div>
                        <div class="text-sm opacity-90">Sections principales</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold mb-2"><?php echo count($legal_pages); ?></div>
                        <div class="text-sm opacity-90">Pages légales</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold mb-2">100%</div>
                        <div class="text-sm opacity-90">Accessibilité</div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                <!-- Navigation rapide -->
                <div class="lg:col-span-1">
                    <div class="quick-nav">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            <i class="fas fa-search mr-2"></i>Navigation rapide
                        </h3>
                        
                        <!-- Recherche -->
                        <input type="text" id="searchBox" class="search-box" placeholder="Rechercher une page...">
                        
                        <!-- Index alphabétique -->
                        <div class="mt-6">
                            <h4 class="font-semibold text-gray-700 mb-3">Sections principales</h4>
                            <div class="space-y-2">
                                <?php foreach ($site_structure as $section => $info): ?>
                                <a href="#section-<?php echo strtolower(str_replace([' ', '\''], ['-', ''], $section)); ?>" 
                                   class="block text-sm text-blue-600 hover:text-blue-800 transition-colors">
                                    <i class="<?php echo $info['icon']; ?> mr-2"></i><?php echo $section; ?>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Liens utiles -->
                        <div class="mt-6">
                            <h4 class="font-semibold text-gray-700 mb-3">Liens utiles</h4>
                            <div class="space-y-2 text-sm">
                                <a href="inscriptions.php" class="block text-green-600 hover:text-green-800">
                                    <i class="fas fa-edit mr-2"></i>Inscription en ligne
                                </a>
                                <a href="contact.php" class="block text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-envelope mr-2"></i>Nous contacter
                                </a>
                                <a href="espace-parents.php" class="block text-purple-600 hover:text-purple-800">
                                    <i class="fas fa-users mr-2"></i>Espace parents
                                </a>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="mt-6">
                            <h4 class="font-semibold text-gray-700 mb-3">Actions</h4>
                            <div class="space-y-2">
                                <button onclick="printSitemap()" class="w-full bg-gray-600 text-white py-2 px-3 rounded text-sm hover:bg-gray-700 transition-colors no-print">
                                    <i class="fas fa-print mr-2"></i>Imprimer
                                </button>
                                <button onclick="generateSitemap()" class="w-full bg-blue-600 text-white py-2 px-3 rounded text-sm hover:bg-blue-700 transition-colors no-print">
                                    <i class="fas fa-download mr-2"></i>XML Sitemap
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Plan du site principal -->
                <div class="lg:col-span-3">
                    <div class="mb-6">
                        <h2 class="text-2xl font-bold text-gray-900 mb-4">Structure du site web</h2>
                        <p class="text-gray-600">
                            Retrouvez ci-dessous toutes les pages et sections de notre site internet. 
                            Cliquez sur les liens pour accéder directement aux contenus qui vous intéressent.
                        </p>
                    </div>

                    <!-- Sections principales du site -->
                    <?php foreach ($site_structure as $section => $info): ?>
                    <div id="section-<?php echo strtolower(str_replace([' ', '\''], ['-', ''], $section)); ?>" class="section-card searchable">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center">
                                <i class="<?php echo $info['icon']; ?> text-2xl text-blue-600 mr-3"></i>
                                <div>
                                    <h3 class="text-xl font-bold text-gray-900">
                                        <a href="<?php echo $info['url']; ?>" class="page-link"><?php echo $section; ?></a>
                                    </h3>
                                    <p class="text-gray-600 text-sm"><?php echo $info['description']; ?></p>
                                </div>
                            </div>
                            <div class="text-right text-sm">
                                <?php
                                $priority_class = 'priority-low';
                                $priority_text = 'Faible';
                                if ($info['priority'] >= 0.8) {
                                    $priority_class = 'priority-high';
                                    $priority_text = 'Élevée';
                                } elseif ($info['priority'] >= 0.6) {
                                    $priority_class = 'priority-medium';
                                    $priority_text = 'Moyenne';
                                }
                                ?>
                                <span class="priority-badge <?php echo $priority_class; ?>"><?php echo $priority_text; ?></span>
                                <div class="text-gray-400 mt-1">MAJ: <?php echo date('d/m', strtotime($info['lastmod'])); ?></div>
                            </div>
                        </div>

                        <!-- Sous-pages -->
                        <?php if (!empty($info['children'])): ?>
                        <div class="ml-6 border-l-2 border-gray-200 pl-4">
                            <h4 class="font-semibold text-gray-700 mb-2 text-sm">Sous-sections :</h4>
                            <?php foreach ($info['children'] as $child => $child_info): ?>
                            <div class="mb-1">
                                <a href="<?php echo $child_info['url']; ?>" class="child-link">
                                    <i class="fas fa-chevron-right text-xs mr-2"></i>
                                    <?php echo $child; ?>
                                </a>
                                <?php if (isset($child_info['description'])): ?>
                                <p class="text-xs text-gray-500 ml-6"><?php echo $child_info['description']; ?></p>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <!-- Informations supplémentaires -->
                        <div class="mt-4 flex items-center justify-between text-xs text-gray-500">
                            <div>
                                <i class="fas fa-link mr-1"></i>
                                <span>URL : <?php echo $info['url']; ?></span>
                            </div>
                            <div>
                                <i class="fas fa-clock mr-1"></i>
                                <span>Dernière modification : <?php echo date('d/m/Y', strtotime($info['lastmod'])); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <!-- Pages légales -->
                    <div class="section-card">
                        <div class="flex items-center mb-4">
                            <i class="fas fa-balance-scale text-2xl text-gray-600 mr-3"></i>
                            <div>
                                <h3 class="text-xl font-bold text-gray-900">Pages légales et réglementaires</h3>
                                <p class="text-gray-600 text-sm">Documents légaux obligatoires et informations réglementaires</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php foreach ($legal_pages as $page => $info): ?>
                            <div class="border border-gray-200 rounded-lg p-4 hover:border-blue-300 transition-colors">
                                <div class="flex items-start">
                                    <i class="<?php echo $info['icon']; ?> text-lg text-gray-600 mr-3 mt-1"></i>
                                    <div class="flex-1">
                                        <h4 class="font-semibold text-gray-900 mb-1">
                                            <a href="<?php echo $info['url']; ?>" class="hover:text-blue-600 transition-colors">
                                                <?php echo $page; ?>
                                            </a>
                                        </h4>
                                        <p class="text-sm text-gray-600 mb-2"><?php echo $info['description']; ?></p>
                                        <div class="text-xs text-gray-400">
                                            MAJ: <?php echo date('d/m/Y', strtotime($info['lastmod'])); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Outils et ressources techniques -->
                    <div class="section-card">
                        <div class="flex items-center mb-4">
                            <i class="fas fa-tools text-2xl text-green-600 mr-3"></i>
                            <div>
                                <h3 class="text-xl font-bold text-gray-900">Outils et ressources techniques</h3>
                                <p class="text-gray-600 text-sm">Ressources pour les développeurs et référencement</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="text-center">
                                <i class="fas fa-file-code text-3xl text-blue-500 mb-3"></i>
                                <h4 class="font-semibold mb-2">Sitemap XML</h4>
                                <a href="sitemap.xml" class="text-sm text-blue-600 hover:underline">sitemap.xml</a>
                                <p class="text-xs text-gray-500 mt-1">Plan pour moteurs de recherche</p>
                            </div>
                            <div class="text-center">
                                <i class="fas fa-robot text-3xl text-green-500 mb-3"></i>
                                <h4 class="font-semibold mb-2">Robots.txt</h4>
                                <a href="robots.txt" class="text-sm text-blue-600 hover:underline">robots.txt</a>
                                <p class="text-xs text-gray-500 mt-1">Instructions pour robots</p>
                            </div>
                            <div class="text-center">
                                <i class="fas fa-rss text-3xl text-orange-500 mb-3"></i>
                                <h4 class="font-semibold mb-2">Flux RSS</h4>
                                <a href="rss.xml" class="text-sm text-blue-600 hover:underline">rss.xml</a>
                                <p class="text-xs text-gray-500 mt-1">Actualités et nouveautés</p>
                            </div>
                        </div>
                    </div>

                    <!-- Accessibilité et conformité -->
                    <div class="section-card">
                        <div class="flex items-center mb-4">
                            <i class="fas fa-universal-access text-2xl text-purple-600 mr-3"></i>
                            <div>
                                <h3 class="text-xl font-bold text-gray-900">Accessibilité et conformité</h3>
                                <p class="text-gray-600 text-sm">Standards respectés et certifications</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <h4 class="font-semibold text-gray-700 mb-3">Standards respectés</h4>
                                <ul class="space-y-2 text-sm">
                                    <li class="flex items-center">
                                        <i class="fas fa-check text-green-500 mr-2"></i>
                                        <span>HTML5 valide</span>
                                    </li>
                                    <li class="flex items-center">
                                        <i class="fas fa-check text-green-500 mr-2"></i>
                                        <span>CSS3 optimisé</span>
                                    </li>
                                    <li class="flex items-center">
                                        <i class="fas fa-check text-green-500 mr-2"></i>
                                        <span>WCAG 2.1 AA</span>
                                    </li>
                                    <li class="flex items-center">
                                        <i class="fas fa-check text-green-500 mr-2"></i>
                                        <span>Responsive design</span>
                                    </li>
                                </ul>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-700 mb-3">Compatibilité</h4>
                                <ul class="space-y-2 text-sm">
                                    <li class="flex items-center">
                                        <i class="fab fa-chrome text-orange-500 mr-2"></i>
                                        <span>Chrome 80+</span>
                                    </li>
                                    <li class="flex items-center">
                                        <i class="fab fa-firefox text-orange-500 mr-2"></i>
                                        <span>Firefox 75+</span>
                                    </li>
                                    <li class="flex items-center">
                                        <i class="fab fa-safari text-blue-500 mr-2"></i>
                                        <span>Safari 13+</span>
                                    </li>
                                    <li class="flex items-center">
                                        <i class="fab fa-edge text-blue-500 mr-2"></i>
                                        <span>Edge 80+</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Informations de contact -->
                    <div class="section-card">
                        <div class="flex items-center mb-4">
                            <i class="fas fa-envelope text-2xl text-red-600 mr-3"></i>
                            <div>
                                <h3 class="text-xl font-bold text-gray-900">Besoin d'aide pour naviguer ?</h3>
                                <p class="text-gray-600 text-sm">Notre équipe est là pour vous accompagner</p>
                            </div>
                        </div>

                        <div class="bg-gray-50 rounded-lg p-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <h4 class="font-semibold text-gray-700 mb-2">Contact technique</h4>
                                    <p class="text-sm text-gray-600 mb-1">
                                        <i class="fas fa-envelope mr-2"></i>
                                        <a href="mailto:webmaster@cselitesdivo.ci" class="text-blue-600 hover:underline">
                                            webmaster@cselitesdivo.ci
                                        </a>
                                    </p>
                                    <p class="text-sm text-gray-600">
                                        <i class="fas fa-phone mr-2"></i>
                                        +225 07 78 98 62 02
                                    </p>
                                </div>
                                <div>
                                    <h4 class="font-semibold text-gray-700 mb-2">Support utilisateur</h4>
                                    <p class="text-sm text-gray-600 mb-1">
                                        <i class="fas fa-envelope mr-2"></i>
                                        <a href="mailto:support@cselitesdivo.ci" class="text-blue-600 hover:underline">
                                            support@cselitesdivo.ci
                                        </a>
                                    </p>
                                    <p class="text-sm text-gray-600">
                                        <i class="fas fa-clock mr-2"></i>
                                        Lun-Ven 8h-17h
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer du plan du site -->
            <div class="mt-12 pt-8 border-t border-gray-300 text-center">
                <p class="text-sm text-gray-600 mb-4">
                    <strong>Cours Secondaire Elites Divo</strong> - Excellence et Formation
                </p>
                <p class="text-xs text-gray-500 mb-4">
                    Plan du site généré automatiquement le <?php echo date('d/m/Y à H:i'); ?> • 
                    <?php echo $total_pages; ?> pages indexées
                </p>
                
                <div class="flex justify-center space-x-6 text-sm">
                    <a href="mentions-legales.php" class="text-blue-600 hover:underline">Mentions légales</a>
                    <a href="politique-confidentialite.php" class="text-blue-600 hover:underline">Confidentialité</a>
                    <a href="conditions-utilisation.php" class="text-blue-600 hover:underline">Conditions d'utilisation</a>
                    <a href="contact.php" class="text-blue-600 hover:underline">Contact</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Scripts JavaScript -->
    <script>
        // Menu mobile
        document.getElementById('mobile-menu-button').addEventListener('click', function() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        });

        // Fonction de recherche
        document.getElementById('searchBox').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const sections = document.querySelectorAll('.searchable');
            
            sections.forEach(section => {
                const text = section.textContent.toLowerCase();
                if (text.includes(searchTerm) || searchTerm === '') {
                    section.style.display = 'block';
                    // Surligner les termes trouvés
                    if (searchTerm !== '') {
                        highlightText(section, searchTerm);
                    }
                } else {
                    section.style.display = 'none';
                }
            });
        });

        // Fonction de surlignage
        function highlightText(element, term) {
            const walker = document.createTreeWalker(
                element,
                NodeFilter.SHOW_TEXT,
                null,
                false
            );

            const textNodes = [];
            while (walker.nextNode()) {
                textNodes.push(walker.currentNode);
            }

            textNodes.forEach(node => {
                const parent = node.parentNode;
                if (parent.tagName !== 'SCRIPT' && parent.tagName !== 'STYLE') {
                    const text = node.textContent;
                    const regex = new RegExp(`(${term})`, 'gi');
                    if (regex.test(text)) {
                        const highlightedText = text.replace(regex, '<span class="highlight">$1</span>');
                        const span = document.createElement('span');
                        span.innerHTML = highlightedText;
                        parent.replaceChild(span, node);
                    }
                }
            });
        }

        // Fonction d'impression
        function printSitemap() {
            window.print();
        }

        // Génération du sitemap XML
        function generateSitemap() {
            const sitemap = `
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($site_structure as $section => $info): ?>
    <url>
        <loc><?php echo "https://" . $_SERVER['HTTP_HOST'] . "/" . $info['url']; ?></loc>
        <lastmod><?php echo $info['lastmod']; ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority><?php echo $info['priority']; ?></priority>
    </url>
<?php foreach ($info['children'] as $child => $child_info): ?>
    <url>
        <loc><?php echo "https://" . $_SERVER['HTTP_HOST'] . "/" . $child_info['url']; ?></loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
<?php endforeach; ?>
<?php endforeach; ?>
<?php foreach ($legal_pages as $page => $info): ?>
    <url>
        <loc><?php echo "https://" . $_SERVER['HTTP_HOST'] . "/" . $info['url']; ?></loc>
        <lastmod><?php echo $info['lastmod']; ?></lastmod>
        <changefreq>yearly</changefreq>
        <priority><?php echo $info['priority']; ?></priority>
    </url>
<?php endforeach; ?>
</urlset>`;
            
            const blob = new Blob([sitemap], { type: 'application/xml' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'sitemap.xml';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        // Smooth scroll pour la navigation
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Animation d'entrée pour les sections
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        });

        document.querySelectorAll('.section-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'all 0.6s ease';
            observer.observe(card);
        });
    </script>
</body>
</html>