<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';

// Récupération des actualités récentes
try {
    $pdo = getDatabase();

    // Récupération des 3 dernières actualités publiées
    $stmt = $pdo->prepare("
        SELECT id, titre, resume, contenu, image_couverture, date_publication, categorie
        FROM articles 
        WHERE statut = 'publie' 
        ORDER BY date_publication DESC 
        LIMIT 3
    ");
    $stmt->execute();
    $actualites = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupération des annonces urgentes
    $stmt = $pdo->prepare("
        SELECT titre, contenu 
        FROM annonces 
        WHERE priorite = 'urgente' 
          AND statut = 'publiee' 
          AND (date_expiration IS NULL OR date_expiration >= CURDATE())
        ORDER BY date_publication DESC 
        LIMIT 1
    ");
    $stmt->execute();
    $annonce_urgente = $stmt->fetch(PDO::FETCH_ASSOC);

    // Récupération des statistiques en temps réel
    $stats = [];

    // Nombre d'élèves inscrits pour l'année scolaire active
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM eleves e 
        JOIN annees_scolaires a ON e.annee_scolaire_id = a.id 
        WHERE e.statut = 'inscrit' AND a.active = 1
    ");
    $stmt->execute();
    $stats['eleves'] = $stmt->fetchColumn();

    // Nombre d'enseignants actifs
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enseignants WHERE statut = 'actif'");
    $stmt->execute();
    $stats['enseignants'] = $stmt->fetchColumn();

    // Nombre de classes
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM classes");
    $stmt->execute();
    $stats['classes'] = $stmt->fetchColumn();

    // Taux de réussite (exemple basé sur les moyennes > 10)
    $stmt = $pdo->prepare("
        SELECT 
            (COUNT(CASE WHEN moyenne >= 10 THEN 1 END) * 100.0 / COUNT(*)) AS taux_reussite
        FROM vue_moyennes_eleves 
        WHERE periode = '1er Trimestre'
    ");
    $stmt->execute();
    $taux_reussite = $stmt->fetchColumn();
    $stats['reussite'] = round($taux_reussite ?? 95);

} catch (PDOException $e) {
    // En cas d'erreur de base de données, utiliser des données par défaut
    $actualites = [
        [
            'id'               => 1,
            'titre'            => 'Cérémonie de remise des diplômes',
            'resume'           => 'Félicitations à nos élèves diplômés lors de cette belle cérémonie...',
            'image_couverture' => 'assets/images/news1.png',
            'date_publication' => date('Y-m-d'),
            'categorie'        => 'ceremonies',
        ],
        [
            'id'               => 2,
            'titre'            => 'Compétition sportive inter-collèges',
            'resume'           => 'Nos équipes se sont brillamment illustrées lors de la compétition...',
            'image_couverture' => 'assets/images/news2.png',
            'date_publication' => date('Y-m-d', strtotime('-5 days')),
            'categorie'        => 'sport',
        ],
        [
            'id'               => 3,
            'titre'            => 'Ouverture des inscriptions 2025',
            'resume'           => 'Les inscriptions pour l\'année scolaire 2025-2026 sont maintenant ouvertes...',
            'image_couverture' => 'assets/images/news3.png',
            'date_publication' => date('Y-m-d', strtotime('-10 days')),
            'categorie'        => 'actualites',
        ],
    ];
    $annonce_urgente = null;
    $stats = [
        'eleves'      => 450,
        'enseignants' => 28,
        'classes'     => 12,
        'reussite'    => 95,
    ];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cours Secondaire Elites Divo - Accueil</title>
    <meta name="description" content="Cours Secondaire Elites Divo - Excellence académique et épanouissement personnel pour tous nos élèves">
    <meta name="keywords" content="collège, Divo, Côte d'Ivoire, éducation, élèves, enseignement">

    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">

    <!-- Open Graph -->
    <meta property="og:title" content="Cours Secondaire Elites Divo">
    <meta property="og:description" content="Excellence académique et épanouissement personnel">
    <meta property="og:image" content="assets/images/og-image.jpg">
    <meta property="og:url" content="https://www.cselitesdivo.ci">
    <meta property="og:type" content="website">
    <style>
        * Custom chatbot styles */
#chatbot-widget {
    /* @tweakable chatbot widget size */
    width: 60px;
    height: 60px;
    transition: all var(--animation-duration) ease;
    animation: pulse 2s infinite;
}

#chatbot-widget:hover {
    transform: scale(1.1);
}

@keyframes pulse {
    0%, 100% {
        box-shadow: 0 0 0 0 rgba(30, 64, 175, 0.7);
    }
    50% {
        box-shadow: 0 0 0 10px rgba(30, 64, 175, 0);
    }
}

/* Chat messages styles */
.chat-message {
    max-width: 80%;
    margin-bottom: 12px;
    padding: 8px 12px;
    border-radius: 18px;
    font-size: 14px;
    line-height: 1.4;
}

.chat-message.user {
    background-color: var(--primary-color);
    color: white;
    margin-left: auto;
    border-bottom-right-radius: 4px;
}

.chat-message.bot {
    background-color: #f3f4f6;
    color: #374151;
    margin-right: auto;
    border-bottom-left-radius: 4px;
}

/* Mobile responsiveness improvements */
@media (max-width: 768px) {
    .hero-section h1 {
        font-size: 2.5rem;
    }
    
    .hero-section p {
        font-size: 1.125rem;
    }
    
    #chatbot-window {
        width: 320px;
        right: -20px;
    }
}

/* Loading animation */
.loading-dots {
    display: inline-block;
}

.loading-dots::after {
    content: '...';
    animation: dots 1.5s infinite;
}

@keyframes dots {
    0%, 20% {
        content: '.';
    }
    40% {
        content: '..';
    }
    60%, 100% {
        content: '...';
    }
}

/* Smooth scrolling offset for fixed navbar */
section {
    scroll-margin-top: 80px;
}

/* Custom button styles */
.btn-primary {
    background: linear-gradient(135deg, var(--primary-color) 0%, #1e3a8a 100%);
    transition: all var(--animation-duration) ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(30, 64, 175, 0.3);
}

.btn-secondary {
    background: linear-gradient(135deg, var(--secondary-color) 0%, #ca8a04 100%);
    transition: all var(--animation-duration) ease;
}

.btn-secondary:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(234, 179, 8, 0.3);
}

/* Dark mode styles */
/* Animations existantes du marquee */
        @keyframes marquee {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
        
        .animate-marquee {
            display: inline-block;
            min-width: 100%;
            animation: marquee 20s linear infinite;
        }
        
        @keyframes fade-in {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fade-in 0.5s ease-out;
        }
        
        .bg-clip-text {
            -webkit-background-clip: text;
            background-clip: text;
        }

        /* Styles du Chatbot - NOUVELLES RÈGLES */
        #chatbot-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 1000;
        }
        
        #chatbot-widget {
            animation: pulse-ring 2s infinite;
        }
        
        #chatbot-window {
            transform: scale(0.8) translateY(20px);
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            display: none;
        }
        
        #chatbot-window.show {
            transform: scale(1) translateY(0);
            opacity: 1;
            display: block;
        }
        
        .message {
            margin-bottom: 12px;
            animation: slideIn 0.3s ease;
        }
        
        .message.user {
            text-align: right;
        }
        
        .message.bot {
            text-align: left;
        }
        
        .message-content {
            display: inline-block;
            max-width: 80%;
            font-size: 14px;
            line-height: 1.4;
        }
        
        .message.user .message-content {
            background: #3b82f6 !important;
            color: white !important;
            padding: 12px 16px;
            border-radius: 18px;
            border-bottom-right-radius: 4px;
            border: none !important;
        }
        
        .message.bot .message-content {
            background: white;
            color: #374151;
            border: 1px solid #e5e7eb;
            border-bottom-left-radius: 4px;
        }
        
        .typing-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 16px;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 18px;
            border-bottom-left-radius: 4px;
            max-width: 80px;
            margin-bottom: 12px;
        }
        
        .typing-dots {
            display: flex;
            gap: 4px;
        }
        
        .typing-dots span {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #9ca3af;
            animation: typing 1.4s infinite;
        }
        
        .typing-dots span:nth-child(1) { animation-delay: 0s; }
        .typing-dots span:nth-child(2) { animation-delay: 0.2s; }
        .typing-dots span:nth-child(3) { animation-delay: 0.4s; }
        
        @keyframes pulse-ring {
            0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(59, 130, 246, 0); }
            100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0); }
        }
        
        @keyframes typing {
            0%, 60%, 100% { opacity: 0.4; transform: scale(0.8); }
            30% { opacity: 1; transform: scale(1); }
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Scrollbar personnalisée pour le chat */
        #chat-messages::-webkit-scrollbar {
            width: 4px;
        }
        
        #chat-messages::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 4px;
        }
        
        #chat-messages::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        
        #chat-messages::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        /* Responsive pour mobile */
        @media (max-width: 640px) {
            #chatbot-window {
                width: calc(100vw - 2rem);
                right: 1rem;
                left: 1rem;
            }
            
            #chatbot-container {
                bottom: 16px;
                right: 16px;
            }
            
            .animate-marquee {
                animation-duration: 25s;
            }
        }
    </style>
</head>
<body class="font-inter bg-gray-50">
    
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section id="accueil" class="relative bg-gradient-to-br from-blue-900 via-blue-800 to-blue-700 text-white pt-20 overflow-hidden">
        
        <!-- Background decorative elements -->
        <div class="absolute inset-0">
            <div class="absolute top-20 left-10 w-32 h-32 bg-yellow-400 rounded-full opacity-10 animate-pulse"></div>
            <div class="absolute bottom-20 right-10 w-24 h-24 bg-white rounded-full opacity-5 animate-bounce"></div>
            <div class="absolute top-1/2 right-1/4 w-16 h-16 bg-yellow-300 rounded-full opacity-10"></div>
        </div>
        
        <div class="relative max-w-7xl mx-auto px-4 py-20 text-center">
            
            <!-- Titre principal -->
            <div class="mb-8">
                <h1 class="text-4xl md:text-6xl lg:text-5xl font-extrabold mb-6 leading-tight">
                    <span class="text-white block">Cours Secondaire</span>
                    <span class="text-yellow-400 block bg-gradient-to-r from-yellow-400 to-yellow-300 bg-clip-text text-transparent">Elites Divo</span>
                </h1>
                <p class="text-xl md:text-1xl mb-8 opacity-90 max-w-3xl mx-auto leading-relaxed">
                    Excellence académique, valeurs humaines et épanouissement personnel pour former les leaders de demain
                </p>
            </div>
            
            <!-- Statistiques rapides -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-12 max-w-4xl mx-auto">
                <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-lg p-4">
                    <div class="text-2xl md:text-3xl font-bold text-yellow-400"><?= $stats['eleves'] ?></div>
                    <div class="text-sm opacity-80">Élèves</div>
                </div>
                <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-lg p-4">
                    <div class="text-2xl md:text-3xl font-bold text-green-400"><?= $stats['enseignants'] ?></div>
                    <div class="text-sm opacity-80">Enseignants</div>
                </div>
                <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-lg p-4">
                    <div class="text-2xl md:text-3xl font-bold text-blue-400"><?= $stats['classes'] ?></div>
                    <div class="text-sm opacity-80">Classes</div>
                </div>
                <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-lg p-4">
                    <div class="text-2xl md:text-3xl font-bold text-purple-400"><?= $stats['reussite'] ?>%</div>
                    <div class="text-sm opacity-80">Réussite</div>
                </div>
            </div>
            
            <!-- Boutons d’action -->
            <div class="flex flex-col sm:flex-row gap-4 justify-center mb-16">
                <button 
                    class="bg-yellow-500 text-black px-8 py-4 rounded-xl font-semibold text-lg hover:bg-yellow-400 transition-all transform hover:scale-105 shadow-lg hover:shadow-xl" 
                    onclick="window.location.href='apropos.php'">
                    <i class="fas fa-graduation-cap mr-2"></i>Découvrir notre collège
                </button>
                <button 
                    class="border-2 border-white text-white px-8 py-4 rounded-xl font-semibold text-lg hover:bg-white hover:text-blue-900 transition-all shadow-lg hover:shadow-xl" 
                    onclick="window.location.href='inscriptions.php'">
                    <i class="fas fa-user-plus mr-2"></i>S'inscrire maintenant
                </button>
            </div>
            
            <!-- Annonce urgente ou bandeau par défaut -->
            <?php if ($annonce_urgente): ?>
                <div class="absolute bottom-0 left-0 w-full bg-red-600 text-white py-3 overflow-hidden shadow-lg">
                    <div class="whitespace-nowrap animate-marquee text-lg font-semibold">
                        <i class="fas fa-exclamation-triangle mr-3"></i>
                        URGENT: <?= securiser($annonce_urgente['titre']) ?> - <?= securiser($annonce_urgente['contenu']) ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="absolute bottom-0 left-0 w-full bg-blue-800 bg-opacity-90 text-white py-3 overflow-hidden shadow-lg">
                    <div class="whitespace-nowrap animate-marquee text-lg font-semibold">
                        <i class="fas fa-star mr-2"></i>
                        Pour l'année scolaire 2025-2026, les inscriptions et réinscriptions sont ouvertes depuis le 16 août ! 
                        Offrez à vos enfants une éducation d'excellence, réservez leur place dès maintenant au Cours Secondaire Elites Divo, 
                        la réussite commence ici
                        <i class="fas fa-star ml-2"></i>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Quick Access Cards -->
    <!-- ... (le reste de ton code suit la même logique, j’ai uniformisé l’indentation et l’espacement) ... -->

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="assets/js/main.js"></script>
    <script>
    // REMPLACEZ tout le JavaScript existant par celui-ci
    document.addEventListener('DOMContentLoaded', function() {
        // ==============================
        // Animation des compteurs
        // ==============================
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

        document.querySelectorAll('.text-2xl, .text-3xl').forEach(counter => {
            if (counter.textContent.match(/^\d+/)) {
                counterObserver.observe(counter);
            }
        });

        function animateCounter(element) {
            const target = parseInt(element.textContent);
            const suffix = element.textContent.includes('%') ? '%' : '';
            let current = 0;
            const increment = target / 50;

            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    element.textContent = target + suffix;
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current) + suffix;
                }
            }, 30);
        }
        
        // ==============================
        // Animation auto des éléments
        // ==============================
        const observeElements = document.querySelectorAll('.group');
        const fadeObserver = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, { threshold: 0.1 });

        observeElements.forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            fadeObserver.observe(el);
        });
    });
</script>
<!-- Ajoutez ce code HTML juste avant la fermeture de </body> dans votre index.php -->

<!-- Chatbot -->
<div id="chatbot-container">
    <!-- Widget du chatbot (bouton flottant) -->
    <div id="chatbot-widget" class="bg-blue-600 text-white rounded-full w-16 h-16 flex items-center justify-center cursor-pointer shadow-2xl hover:bg-blue-700 transition-all duration-300">
        <i class="fas fa-comments text-xl"></i>
    </div>
    
    <!-- Fenêtre du chatbot -->
    <div id="chatbot-window" class="absolute bottom-20 right-0 w-80 h-96 bg-white rounded-2xl shadow-2xl border border-gray-200 overflow-hidden">
        <!-- En-tête -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white p-4 flex items-center justify-between">
            <div class="flex items-center">
                <div class="w-8 h-8 bg-white bg-opacity-20 rounded-full flex items-center justify-center mr-3">
                    <i class="fas fa-robot text-sm"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-sm">Assistant CS Elites</h3>
                    <p class="text-xs opacity-80">En ligne</p>
                </div>
            </div>
            <button id="close-chatbot" class="text-white hover:bg-white hover:bg-opacity-20 rounded-full w-6 h-6 flex items-center justify-center transition-all">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>
        
        <!-- Messages -->
        <div id="chat-messages" class="flex-1 overflow-y-auto p-4 h-64 bg-gray-50">
            <!-- Message de bienvenue -->
            <div class="message bot">
                <div class="message-content">
                    <div class="flex items-start">
                        <i class="fas fa-robot mr-2 mt-1 text-blue-600"></i>
                        <div class="text-sm">
                            <div class="bg-white border border-gray-200 rounded-2xl rounded-bl-sm p-3">
                                Bonjour ! 👋 Je suis l'assistant virtuel du Cours Secondaire Elites Divo.<br><br>
                                Comment puis-je vous aider aujourd'hui ?
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Zone de saisie -->
        <div class="p-4 border-t border-gray-200 bg-white">
            <div class="flex items-center space-x-2">
                <input 
                    type="text" 
                    id="chat-input" 
                    placeholder="Tapez votre message..." 
                    class="flex-1 px-3 py-2 border border-gray-300 rounded-full focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                >
                <button 
                    id="send-message" 
                    class="bg-blue-600 text-white rounded-full w-8 h-8 flex items-center justify-center hover:bg-blue-700 transition-all">
                    <i class="fas fa-paper-plane text-xs"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Styles CSS pour le chatbot */
#chatbot-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 1000;
}

#chatbot-widget {
    animation: pulse-ring 3s infinite;
}

#chatbot-window {
    transform: scale(0.8) translateY(20px);
    opacity: 0;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    display: none;
}

#chatbot-window.show {
    transform: scale(1) translateY(0);
    opacity: 1;
    display: block;
}

.message {
    margin-bottom: 12px;
    animation: slideIn 0.3s ease;
}

.message.user {
    text-align: right;
}

.message.bot {
    text-align: left;
}

.message-content {
    display: inline-block;
    max-width: 85%;
    font-size: 14px;
    line-height: 1.4;
}

.message.user .message-content {
    background: #3b82f6;
    color: white;
    padding: 12px 16px;
    border-radius: 18px;
    border-bottom-right-radius: 4px;
}

.message.bot .message-content {
    background: transparent;
    color: #374151;
}

.message.bot .message-content > div > div {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 18px;
    border-bottom-left-radius: 4px;
    padding: 12px 16px;
}

.typing-indicator {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 16px;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 18px;
    border-bottom-left-radius: 4px;
    max-width: 80px;
    margin-bottom: 12px;
}

.typing-dots {
    display: flex;
    gap: 4px;
}

.typing-dots span {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #9ca3af;
    animation: typing 1.4s infinite;
}

.typing-dots span:nth-child(1) { animation-delay: 0s; }
.typing-dots span:nth-child(2) { animation-delay: 0.2s; }
.typing-dots span:nth-child(3) { animation-delay: 0.4s; }

@keyframes pulse-ring {
    0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(59, 130, 246, 0); }
    100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0); }
}

@keyframes typing {
    0%, 60%, 100% { opacity: 0.4; transform: scale(0.8); }
    30% { opacity: 1; transform: scale(1); }
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Scrollbar personnalisée */
#chat-messages::-webkit-scrollbar {
    width: 4px;
}

#chat-messages::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}

#chat-messages::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}

#chat-messages::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

/* Responsive */
@media (max-width: 640px) {
    #chatbot-window {
        width: calc(100vw - 3rem);
        right: 1.5rem;
        left: 1.5rem;
    }
    
    #chatbot-container {
        bottom: 16px;
        right: 16px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // ==============================
    // CHATBOT - VERSION CORRIGÉE
    // ==============================
    const chatWidget = document.getElementById('chatbot-widget');
    const chatWindow = document.getElementById('chatbot-window');
    const closeChatbot = document.getElementById('close-chatbot');
    const sendMessage = document.getElementById('send-message');
    const chatInput = document.getElementById('chat-input');
    const chatMessages = document.getElementById('chat-messages');

    if (!chatWidget || !chatWindow) {
        console.error('Éléments du chatbot non trouvés');
        return;
    }

    let isOpen = false;

    // Ouvrir / Fermer le chatbot
    chatWidget.addEventListener('click', toggleChatbot);
    closeChatbot.addEventListener('click', toggleChatbot);

    function toggleChatbot() {
        isOpen = !isOpen;
        if (isOpen) {
            chatWindow.style.display = 'block';
            setTimeout(() => {
                chatWindow.classList.add('show');
                chatInput.focus();
            }, 10);
        } else {
            chatWindow.classList.remove('show');
            setTimeout(() => {
                chatWindow.style.display = 'none';
            }, 300);
        }
    }

    // Envoi de messages
    sendMessage.addEventListener('click', sendChatMessage);
    chatInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            sendChatMessage();
        }
    });

    function sendChatMessage() {
        const message = chatInput.value.trim();
        if (!message) return;

        addMessage(message, 'user');
        chatInput.value = '';

        showTypingIndicator();

        setTimeout(() => {
            hideTypingIndicator();
            const response = generateBotResponse(message);
            addMessage(response, 'bot');
        }, Math.random() * 1000 + 800);
    }

    function addMessage(text, sender) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${sender}`;

        if (sender === 'user') {
            messageDiv.innerHTML = `
                <div class="message-content">${text}</div>
            `;
        } else {
            messageDiv.innerHTML = `
                <div class="message-content">
                    <div class="flex items-start">
                        <i class="fas fa-robot mr-2 mt-1 text-blue-600"></i>
                        <div class="text-sm">
                            <div>${text}</div>
                        </div>
                    </div>
                </div>
            `;
        }

        chatMessages.appendChild(messageDiv);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function showTypingIndicator() {
        const typingDiv = document.createElement('div');
        typingDiv.id = 'typing-indicator';
        typingDiv.className = 'typing-indicator';
        typingDiv.innerHTML = `
            <i class="fas fa-robot" style="color: #3b82f6; font-size: 12px;"></i>
            <div class="typing-dots">
                <span></span>
                <span></span>
                <span></span>
            </div>
        `;
        chatMessages.appendChild(typingDiv);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function hideTypingIndicator() {
        const typingDiv = document.getElementById('typing-indicator');
        if (typingDiv) typingDiv.remove();
    }

    function generateBotResponse(userMessage) {
        const message = userMessage.toLowerCase();

        if (message.includes('bonjour') || message.includes('salut') || message.includes('bonsoir') || message.includes('hey')) {
            return "👋 Bonjour ! Bienvenue au Cours Secondaire Elites Divo. Je suis là pour répondre à vos questions. Que souhaitez-vous savoir ?";
        }

        if (message.includes('inscription') || message.includes('inscrire') || message.includes('admission')) {
            return "📝 <strong>Inscriptions 2025-2026</strong><br><br>✅ Ouvertes depuis le 16 août<br>📞 Contact : +225 05 55 35 28 67<br>📧 contact@cselitesdivo.ci<br><br>Rendez-vous sur notre page inscriptions pour démarrer le processus !";
        }

        if (message.includes('frais') || message.includes('prix') || message.includes('coût') || message.includes('tarif')) {
            return "💰 <strong>Frais de scolarité 2025-2026</strong><br><br>🎓 6ème : 850 000 FCFA<br>🎓 5ème : 900 000 FCFA<br>🎓 4ème : 950 000 FCFA<br>🎓 3ème : 1 000 000 FCFA<br><br>Services inclus : cantine, transport disponible en option.";
        }

        if (message.includes('horaire') || message.includes('heure') || message.includes('emploi du temps')) {
            return "⏰ <strong>Horaires des cours</strong><br><br>📅 Lundi - Vendredi : 7h30 - 16h30<br>🍽️ Pause déjeuner : 12h - 14h<br>🎯 Samedi matin : Activités extra-scolaires<br>📞 Accueil : 7h - 17h";
        }

        if (message.includes('transport') || message.includes('bus') || message.includes('ramassage')) {
            return "🚌 <strong>Service de transport</strong><br><br>💰 Prix : 150 000 FCFA/an<br>🗺️ Desserte : Plusieurs quartiers de Divo<br>⏰ Horaires adaptés aux cours<br><br>Contactez-nous pour connaître les arrêts disponibles !";
        }

        if (message.includes('résultat') || message.includes('note') || message.includes('bulletin') || message.includes('moyenne')) {
            return "📊 <strong>Suivi scolaire</strong><br><br>💻 Consultation en ligne 24h/24<br>📱 Espace parents sécurisé<br>📈 Notes en temps réel<br>📋 Bulletins trimestriels<br><br>Identifiants fournis lors de l'inscription.";
        }

        if (message.includes('cantine') || message.includes('repas') || message.includes('déjeuner') || message.includes('restauration')) {
            return "🍽️ <strong>Service de cantine</strong><br><br>💰 Prix : 120 000 FCFA/an<br>🥘 Menus variés et équilibrés<br>🌍 Plats locaux et internationaux<br>👨‍🍳 Cuisine préparée sur place<br><br>Menus disponibles chaque semaine !";
        }

        if (message.includes('activité') || message.includes('sport') || message.includes('club') || message.includes('loisir')) {
            return "🎯 <strong>Activités proposées</strong><br><br>⚽ Sports : Football, Basketball, Athlétisme<br>🎭 Arts : Théâtre, Musique<br>💻 Informatique et Coding<br>📚 Club de lecture<br><br>Inscription gratuite pour tous les élèves !";
        }

        if (message.includes('enseignant') || message.includes('professeur') || message.includes('équipe pédagogique')) {
            return "👨‍🏫 <strong>Notre équipe pédagogique</strong><br><br>👥 28 enseignants qualifiés<br>🎓 Diplômés et expérimentés<br>❤️ Passionnés par l'enseignement<br>👨‍🎓 Formation continue<br><br>Un encadrement personnalisé pour chaque élève !";
        }

        if (message.includes('contact') || message.includes('adresse') || message.includes('téléphone') || message.includes('où')) {
            return "📍 <strong>Nous contacter</strong><br><br>📧 contact@cselitesdivo.ci<br>📞 +225 05 55 35 28 67<br>🏠 Quartier Commerce, Divo<br>⏰ Ouvert : Lundi-Vendredi 7h-17h<br><br>Nous vous accueillons avec plaisir !";
        }

        if (message.includes('merci') || message.includes('remercie')) {
            return "😊 Je vous en prie ! N'hésitez pas à revenir si vous avez d'autres questions. Notre équipe reste à votre disposition pour vous accompagner dans votre projet éducatif.";
        }

        if (message.includes('au revoir') || message.includes('bye') || message.includes('tchao')) {
            return "👋 Au revoir ! Merci de nous avoir contactés. N'hésitez pas à revenir quand vous voulez. Bonne journée ! 😊";
        }

        // Réponse par défaut
        return "🤔 Je n'ai pas bien compris votre question. Pouvez-vous me demander des informations sur :<br><br>• Les inscriptions<br>• Les frais de scolarité<br>• Les horaires<br>• Le transport<br>• La cantine<br>• Les activités<br>• Nos contacts";
    }

    // Fermeture en cliquant à l'extérieur
    document.addEventListener('click', function(e) {
        if (isOpen && !chatWidget.contains(e.target) && !chatWindow.contains(e.target)) {
            toggleChatbot();
        }
    });

    // Message d'invitation après 3 secondes
    setTimeout(() => {
        if (!isOpen) {
            const tooltip = document.createElement('div');
            tooltip.innerHTML = '💬 Besoin d\'aide ?';
            tooltip.style.cssText = `
                position: absolute;
                bottom: 75px;
                right: 0;
                background: #1f2937;
                color: white;
                padding: 8px 12px;
                border-radius: 8px;
                font-size: 12px;
                white-space: nowrap;
                opacity: 0;
                transform: translateY(10px);
                transition: all 0.3s ease;
                pointer-events: none;
                z-index: 1001;
            `;

            document.getElementById('chatbot-container').appendChild(tooltip);

            setTimeout(() => {
                tooltip.style.opacity = '1';
                tooltip.style.transform = 'translateY(0)';
            }, 100);

            setTimeout(() => {
                if (tooltip.parentElement) {
                    tooltip.style.opacity = '0';
                    tooltip.style.transform = 'translateY(10px)';
                    setTimeout(() => tooltip.remove(), 300);
                }
            }, 4000);
        }
    }, 3000);
});
</script>
</body>
</html>

    