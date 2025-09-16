<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';

// Récupération des données dynamiques
try {
    $pdo = getDatabase();
    
    // Statistiques de l'établissement
    $stats = [];
    
    if ($pdo) {
        // Année scolaire active
        $stmt = $pdo->prepare("SELECT id FROM annees_scolaires WHERE active = 1 LIMIT 1");
        $stmt->execute();
        $annee_active_id = $stmt->fetchColumn();
        
        if ($annee_active_id) {
            // Nombre d'élèves
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM eleves WHERE statut = 'inscrit' AND annee_scolaire_id = ?");
            $stmt->execute([$annee_active_id]);
            $stats['eleves'] = $stmt->fetchColumn();
            
            // Nombre d'enseignants
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM enseignants WHERE statut = 'actif'");
            $stmt->execute();
            $stats['enseignants'] = $stmt->fetchColumn();
            
            // Taux de réussite (exemple basé sur les moyennes)
            $stmt = $pdo->prepare("
                SELECT 
                    (COUNT(CASE WHEN moyenne >= 10 THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0)) as taux_reussite
                FROM vue_moyennes_eleves 
                WHERE periode = (SELECT nom FROM periodes WHERE active = 1 LIMIT 1)
            ");
            $stmt->execute();
            $taux_reussite = $stmt->fetchColumn();
            $stats['reussite'] = round($taux_reussite ?? 95);
            
            // Nombre d'années d'expérience (depuis 1985)
            $stats['experience'] = date('Y') - 1985;
            
            // Nombre de diplômés (estimation)
            $stats['diplomes'] = 5000 + ($stats['experience'] * 120);
        }
    }
    
    // Valeurs par défaut si pas de données
    if (empty($stats)) {
        $stats = [
            'eleves' => 450,
            'enseignants' => 28,
            'reussite' => 95,
            'experience' => date('Y') - 1985,
            'diplomes' => 5000 + ((date('Y') - 1985) * 120)
        ];
    }
    
    // Équipe dirigeante (récupérer depuis la base ou utiliser les données par défaut)
    $equipe = [
        [
            'nom' => 'Mme. Marie YAO',
            'poste' => 'Directrice Générale',
            'description' => '25 ans d\'expérience dans l\'éducation. Passionné par l\'excellence pédagogique.',
            'photo' => 'assets/images/photo02.png'
        ],
        [
            'nom' => 'M. Asseu KOBON',
            'poste' => 'Directeur des Études',
            'description' => 'Expert en pédagogie moderne, il coordonne les programmes d\'enseignement.',
            'photo' => 'assets/images/seplife.png'
        ],
        [
            'nom' => 'M. Paul DIABATE',
            'poste' => 'Conseiller d\'Orientation',
            'description' => 'Accompagne les élèves dans leurs choix d\'orientation et leur développement personnel.',
            'photo' => 'assets/images/photo03.png'
        ]
    ];
    
} catch (Exception $e) {
    error_log("Erreur page à propos : " . $e->getMessage());
    // Utiliser les données par défaut en cas d'erreur
    $stats = [
        'eleves' => 450,
        'enseignants' => 28,
        'reussite' => 95,
        'experience' => date('Y') - 1985,
        'diplomes' => 5000
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>À propos - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Découvrez l'histoire, les valeurs et l'équipe du Cours Secondaire Elites Divo. Plus de <?= $stats['experience'] ?> ans d'excellence en éducation.">
    <meta name="keywords" content="à propos, histoire, valeurs, équipe, CSED, Divo, excellence éducative">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
</head>
<body class="font-inter bg-gray-50">
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Page Header -->
    <section class="bg-gradient-to-br from-blue-900 via-blue-800 to-blue-700 text-white pt-20 pb-12 relative overflow-hidden">
        <!-- Background decorative elements -->
        <div class="absolute inset-0">
            <div class="absolute top-20 left-10 w-32 h-32 bg-yellow-400 rounded-full opacity-10 animate-pulse"></div>
            <div class="absolute bottom-10 right-20 w-24 h-24 bg-white rounded-full opacity-5 animate-bounce"></div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 text-center relative">
            <h1 class="text-4xl md:text-5xl font-bold mb-4">À propos de notre collège</h1>
            <p class="text-xl opacity-90 max-w-3xl mx-auto">Découvrez notre histoire, nos valeurs et notre vision pour l'éducation d'excellence</p>
            
            <!-- Breadcrumb -->
            <nav class="mt-8">
                <ol class="flex justify-center space-x-2 text-sm opacity-80">
                    <li><a href="index.php" class="hover:text-yellow-300">Accueil</a></li>
                    <li><i class="fas fa-chevron-right mx-2"></i></li>
                    <li class="text-yellow-300">À propos</li>
                </ol>
            </nav>
        </div>
    </section>

    <!-- Notre Histoire -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div class="order-2 lg:order-1">
                    <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-6">Notre Histoire</h2>
                    <p class="text-gray-600 mb-4 leading-relaxed">
                        Fondé en 1985, le Cours Secondaire Elites Divo est né de la vision d'offrir une éducation de qualité aux jeunes de la région de Divo. Depuis près de quatre décennies, nous nous sommes imposés comme une référence en matière d'excellence académique.
                    </p>
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        Notre établissement a formé des milliers d'élèves qui occupent aujourd'hui des postes de responsabilité dans divers secteurs d'activité, contribuant ainsi au développement de la Côte d'Ivoire et de l'Afrique.
                    </p>
                    
                    <!-- Statistiques animées -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                        <div class="text-center p-4 bg-blue-50 rounded-lg">
                            <div class="text-2xl md:text-3xl font-bold text-blue-600 counter" data-target="<?= $stats['experience'] ?>">0</div>
                            <div class="text-sm text-gray-600">Années d'expérience</div>
                        </div>
                        <div class="text-center p-4 bg-green-50 rounded-lg">
                            <div class="text-2xl md:text-3xl font-bold text-green-600 counter" data-target="<?= $stats['diplomes'] ?>">0</div>
                            <div class="text-sm text-gray-600">Diplômés</div>
                        </div>
                        <div class="text-center p-4 bg-purple-50 rounded-lg">
                            <div class="text-2xl md:text-3xl font-bold text-purple-600 counter" data-target="<?= $stats['eleves'] ?>">0</div>
                            <div class="text-sm text-gray-600">Élèves actuels</div>
                        </div>
                        <div class="text-center p-4 bg-yellow-50 rounded-lg">
                            <div class="text-2xl md:text-3xl font-bold text-yellow-600 counter" data-target="<?= $stats['reussite'] ?>">0</div>
                            <div class="text-sm text-gray-600">% Réussite</div>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap gap-4">
                        <button onclick="window.location.href='admissions.php'" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-user-plus mr-2"></i>Nous rejoindre
                        </button>
                        <button onclick="window.location.href='contact.php'" class="border border-blue-600 text-blue-600 px-6 py-3 rounded-lg hover:bg-blue-50 transition-colors">
                            <i class="fas fa-envelope mr-2"></i>Nous contacter
                        </button>
                    </div>
                </div>
                
                <div class="order-1 lg:order-2 relative">
                    <div class="relative">
                        <img src="assets/images/news4.jpg" alt="Histoire du collège" class="rounded-lg shadow-xl w-full h-64 md:h-80 object-cover" onerror="this.src='https://via.placeholder.com/600x400/3B82F6/FFFFFF?text=Histoire+CSED'">
                        <div class="absolute inset-0 bg-gradient-to-t from-blue-900/30 to-transparent rounded-lg"></div>
                        <div class="absolute bottom-4 left-4 text-white">
                            <p class="text-sm font-medium">Depuis 1985</p>
                            <p class="text-lg font-bold">Excellence et tradition</p>
                        </div>
                    </div>
                    
                    <!-- Éléments décoratifs -->
                    <div class="absolute -top-4 -right-4 w-24 h-24 bg-yellow-400 rounded-full opacity-20"></div>
                    <div class="absolute -bottom-4 -left-4 w-16 h-16 bg-blue-600 rounded-full opacity-20"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Nos Valeurs -->
    <section class="py-16 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Nos Valeurs</h2>
                <p class="text-gray-600 text-lg max-w-3xl mx-auto">Les principes fondamentaux qui guident notre action éducative et forgent le caractère de nos élèves</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="group text-center p-8 bg-white rounded-2xl shadow-md hover:shadow-xl transition-all duration-300 transform hover:-translate-y-2">
                    <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 group-hover:scale-110 transition-transform duration-300">
                        <i class="fas fa-star text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-4">Excellence</h3>
                    <p class="text-gray-600 leading-relaxed">Nous visons l'excellence dans tous les aspects de l'éducation, encourageant chaque élève à donner le meilleur de lui-même et à dépasser ses limites.</p>
                </div>
                
                <div class="group text-center p-8 bg-white rounded-2xl shadow-md hover:shadow-xl transition-all duration-300 transform hover:-translate-y-2">
                    <div class="bg-gradient-to-r from-green-500 to-green-600 text-white w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 group-hover:scale-110 transition-transform duration-300">
                        <i class="fas fa-heart text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-4">Respect</h3>
                    <p class="text-gray-600 leading-relaxed">Le respect mutuel entre tous les membres de la communauté scolaire est au cœur de notre philosophie éducative et sociale.</p>
                </div>
                
                <div class="group text-center p-8 bg-white rounded-2xl shadow-md hover:shadow-xl transition-all duration-300 transform hover:-translate-y-2">
                    <div class="bg-gradient-to-r from-purple-500 to-purple-600 text-white w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 group-hover:scale-110 transition-transform duration-300">
                        <i class="fas fa-lightbulb text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-4">Innovation</h3>
                    <p class="text-gray-600 leading-relaxed">Nous adoptons les meilleures pratiques pédagogiques et intégrons les nouvelles technologies dans l'enseignement moderne.</p>
                </div>
                
                <div class="group text-center p-8 bg-white rounded-2xl shadow-md hover:shadow-xl transition-all duration-300 transform hover:-translate-y-2">
                    <div class="bg-gradient-to-r from-yellow-500 to-orange-500 text-white w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 group-hover:scale-110 transition-transform duration-300">
                        <i class="fas fa-handshake text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-4">Intégrité</h3>
                    <p class="text-gray-600 leading-relaxed">L'honnêteté, la transparence et l'éthique guident toutes nos décisions et actions au quotidien.</p>
                </div>
                
                <div class="group text-center p-8 bg-white rounded-2xl shadow-md hover:shadow-xl transition-all duration-300 transform hover:-translate-y-2">
                    <div class="bg-gradient-to-r from-red-500 to-pink-500 text-white w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 group-hover:scale-110 transition-transform duration-300">
                        <i class="fas fa-users text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-4">Solidarité</h3>
                    <p class="text-gray-600 leading-relaxed">Nous cultivons l'esprit d'équipe, l'entraide et la bienveillance au sein de notre communauté éducative.</p>
                </div>
                
                <div class="group text-center p-8 bg-white rounded-2xl shadow-md hover:shadow-xl transition-all duration-300 transform hover:-translate-y-2">
                    <div class="bg-gradient-to-r from-indigo-500 to-blue-500 text-white w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 group-hover:scale-110 transition-transform duration-300">
                        <i class="fas fa-globe text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-4">Ouverture</h3>
                    <p class="text-gray-600 leading-relaxed">Nous préparons nos élèves à devenir des citoyens du monde, ouverts aux autres cultures et aux défis globaux.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Notre Équipe -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Notre Équipe Dirigeante</h2>
                <p class="text-gray-600 text-lg max-w-3xl mx-auto">Des professionnels expérimentés et dévoués à la réussite de nos élèves</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($equipe as $membre): ?>
                <div class="group text-center bg-gray-50 rounded-2xl p-8 hover:bg-white hover:shadow-xl transition-all duration-300">
                    <div class="relative inline-block mb-6">
                        <img src="<?= securiser($membre['photo']) ?>" 
                             alt="<?= securiser($membre['nom']) ?>" 
                             class="w-32 h-32 rounded-full mx-auto object-cover shadow-lg group-hover:scale-105 transition-transform duration-300"
                             onerror="this.src='assets/images/seplife.png<?= urlencode(substr($membre['nom'], 0, 2)) ?>'">
                        <div class="absolute inset-0 bg-blue-600 rounded-full opacity-0 group-hover:opacity-10 transition-opacity duration-300"></div>
                    </div>
                    <h3 class="text-xl font-bold mb-2 text-gray-900"><?= securiser($membre['nom']) ?></h3>
                    <p class="text-blue-600 font-semibold mb-4"><?= securiser($membre['poste']) ?></p>
                    <p class="text-gray-600 text-sm leading-relaxed"><?= securiser($membre['description']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Nos Installations -->
    <section class="py-16 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Nos Installations</h2>
                <p class="text-gray-600 text-lg max-w-3xl mx-auto">Des infrastructures modernes et adaptées pour un apprentissage optimal</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="group bg-white p-6 rounded-xl shadow-md text-center hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                    <div class="bg-blue-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-blue-600 transition-colors duration-300">
                        <i class="fas fa-chalkboard-teacher text-3xl text-blue-600 group-hover:text-white"></i>
                    </div>
                    <h3 class="font-semibold mb-2 text-lg">24 Salles de classe</h3>
                    <p class="text-gray-600 text-sm">Équipées de tableaux interactifs et climatisées</p>
                </div>
                
                <div class="group bg-white p-6 rounded-xl shadow-md text-center hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                    <div class="bg-green-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-green-600 transition-colors duration-300">
                        <i class="fas fa-flask text-3xl text-green-600 group-hover:text-white"></i>
                    </div>
                    <h3 class="font-semibold mb-2 text-lg">Laboratoires</h3>
                    <p class="text-gray-600 text-sm">Sciences physiques, chimie et SVT modernes</p>
                </div>
                
                <div class="group bg-white p-6 rounded-xl shadow-md text-center hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                    <div class="bg-purple-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-purple-600 transition-colors duration-300">
                        <i class="fas fa-desktop text-3xl text-purple-600 group-hover:text-white"></i>
                    </div>
                    <h3 class="font-semibold mb-2 text-lg">Salle informatique</h3>
                    <p class="text-gray-600 text-sm">30 postes avec Internet haut débit</p>
                </div>
                
                <div class="group bg-white p-6 rounded-xl shadow-md text-center hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                    <div class="bg-red-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-red-600 transition-colors duration-300">
                        <i class="fas fa-book text-3xl text-red-600 group-hover:text-white"></i>
                    </div>
                    <h3 class="font-semibold mb-2 text-lg">Bibliothèque</h3>
                    <p class="text-gray-600 text-sm">Plus de 5000 ouvrages et espace numérique</p>
                </div>
                
                <div class="group bg-white p-6 rounded-xl shadow-md text-center hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                    <div class="bg-yellow-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-yellow-600 transition-colors duration-300">
                        <i class="fas fa-running text-3xl text-yellow-600 group-hover:text-white"></i>
                    </div>
                    <h3 class="font-semibold mb-2 text-lg">Terrain de sport</h3>
                    <p class="text-gray-600 text-sm">Football, basketball et athlétisme</p>
                </div>
                
                <div class="group bg-white p-6 rounded-xl shadow-md text-center hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                    <div class="bg-indigo-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-indigo-600 transition-colors duration-300">
                        <i class="fas fa-utensils text-3xl text-indigo-600 group-hover:text-white"></i>
                    </div>
                    <h3 class="font-semibold mb-2 text-lg">Cantine</h3>
                    <p class="text-gray-600 text-sm">Restauration équilibrée et de qualité</p>
                </div>
                
                <div class="group bg-white p-6 rounded-xl shadow-md text-center hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                    <div class="bg-pink-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-pink-600 transition-colors duration-300">
                        <i class="fas fa-theater-masks text-3xl text-pink-600 group-hover:text-white"></i>
                    </div>
                    <h3 class="font-semibold mb-2 text-lg">Salle polyvalente</h3>
                    <p class="text-gray-600 text-sm">Événements, théâtre et cérémonies</p>
                </div>
                
                <div class="group bg-white p-6 rounded-xl shadow-md text-center hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                    <div class="bg-teal-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-teal-600 transition-colors duration-300">
                        <i class="fas fa-heartbeat text-3xl text-teal-600 group-hover:text-white"></i>
                    </div>
                    <h3 class="font-semibold mb-2 text-lg">Infirmerie</h3>
                    <p class="text-gray-600 text-sm">Soins de première urgence et suivi médical</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="py-16 bg-gradient-to-r from-blue-900 to-blue-700 text-white">
        <div class="max-w-4xl mx-auto px-4 text-center">
            <h2 class="text-3xl md:text-4xl font-bold mb-4">Rejoignez Notre Communauté</h2>
            <p class="text-xl opacity-90 mb-8 max-w-2xl mx-auto">
                Découvrez comment nous pouvons accompagner votre enfant vers la réussite scolaire et personnelle
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <button onclick="window.location.href='admissions.php'" class="bg-yellow-500 text-black px-8 py-4 rounded-xl font-semibold text-lg hover:bg-yellow-400 transition-all transform hover:scale-105">
                    <i class="fas fa-graduation-cap mr-2"></i>Demander une admission
                </button>
                <button onclick="ouvrirContactModal()" class="border-2 border-white text-white px-8 py-4 rounded-xl font-semibold text-lg hover:bg-white hover:text-blue-900 transition-all">
                    <i class="fas fa-calendar mr-2"></i>Planifier une visite
                </button>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="assets/js/main.js"></script>
    <script>
        // Animation des compteurs
        document.addEventListener('DOMContentLoaded', function() {
            const observerOptions = {
                threshold: 0.5,
                rootMargin: '0px 0px -100px 0px'
            };
            
            const counterObserver = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateCounter(entry.target);
                        counterObserver.unobserve(entry.target);
                    }
                });
            }, observerOptions);
            
            document.querySelectorAll('.counter').forEach(counter => {
                counterObserver.observe(counter);
            });
            
            function animateCounter(element) {
                const target = parseInt(element.dataset.target);
                let current = 0;
                const increment = target / 50;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        element.textContent = target.toLocaleString();
                        clearInterval(timer);
                    } else {
                        element.textContent = Math.floor(current).toLocaleString();
                    }
                }, 30);
            }
            
            // Animation d'apparition des cartes
            const fadeObserver = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });
            
            document.querySelectorAll('.group').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                fadeObserver.observe(el);
            });
        });
    </script>
</body>
</html>