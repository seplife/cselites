<?php
/**
 * Mentions légales - Cours Secondaire Elites Divo
 */

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';

// Configuration session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mentions légales - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Mentions légales du site web du Cours Secondaire Elites Divo - Informations légales et réglementaires">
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
        .legal-content { 
            max-width: 800px; 
            margin: 0 auto; 
            line-height: 1.8;
        }
        .legal-section {
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #e5e7eb;
        }
        .legal-section:last-child {
            border-bottom: none;
        }
        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 1rem 0;
        }
        .highlight-box {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border: 1px solid #3b82f6;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 1.5rem 0;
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
    <section class="bg-gradient-to-r from-blue-900 to-blue-700 text-white py-16">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <h1 class="text-4xl font-bold mb-4">Mentions légales</h1>
            <p class="text-xl opacity-90">Informations légales et réglementaires</p>
            <p class="text-sm opacity-75 mt-2">Dernière mise à jour : <?php echo date('d/m/Y'); ?></p>
        </div>
    </section>

    <!-- Contenu principal -->
    <section class="py-16">
        <div class="legal-content px-4">
            
            <!-- Identification de l'établissement -->
            <div class="legal-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Identification de l'établissement</h2>
                
                <div class="info-card">
                    <h3 class="text-xl font-semibold text-gray-900 mb-4">Cours Secondaire Elites Divo (CSED)</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="font-semibold text-gray-700 mb-2">Informations générales</h4>
                            <p class="text-gray-600 mb-1"><strong>Forme juridique :</strong> Établissement privé d'enseignement</p>
                            <p class="text-gray-600 mb-1"><strong>Secteur d'activité :</strong> Enseignement secondaire privé</p>
                            <p class="text-gray-600 mb-1"><strong>Code NAF/APE :</strong> 8532Z</p>
                            <p class="text-gray-600"><strong>Numéro d'identification :</strong> [À compléter]</p>
                        </div>
                        
                        <div>
                            <h4 class="font-semibold text-gray-700 mb-2">Coordonnées</h4>
                            <p class="text-gray-600 mb-1"><strong>Adresse :</strong> Divo, Côte d'Ivoire</p>
                            <p class="text-gray-600 mb-1"><strong>Téléphone :</strong> +225 07 78 98 62 02</p>
                            <p class="text-gray-600 mb-1"><strong>Email :</strong> contact@cselitesdivo.ci</p>
                            <p class="text-gray-600"><strong>Site web :</strong> www.cselitesdivo.ci</p>
                        </div>
                    </div>
                </div>
                
                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-2">Direction et représentant légal</h4>
                    <p class="text-gray-600 mb-1"><strong>Directeur général :</strong> [Nom du directeur]</p>
                    <p class="text-gray-600 mb-1"><strong>Directeur pédagogique :</strong> [Nom du directeur pédagogique]</p>
                    <p class="text-gray-600"><strong>Représentant légal :</strong> [Nom et qualité]</p>
                </div>

                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-2">Autorisations et agréments</h4>
                    <p class="text-gray-600 mb-1"><strong>Autorisation d'ouverture :</strong> Ministère de l'Éducation Nationale, de l'Enseignement Technique et de la Formation Professionnelle de Côte d'Ivoire</p>
                    <p class="text-gray-600 mb-1"><strong>Numéro d'autorisation :</strong> [À compléter selon les documents officiels]</p>
                    <p class="text-gray-600"><strong>Inspection académique de rattachement :</strong> Divo</p>
                </div>
            </div>

            <!-- Informations sur le site web -->
            <div class="legal-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Informations sur le site web</h2>
                
                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-2">Publication et hébergement</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <p class="text-gray-600 mb-2"><strong>Directeur de la publication :</strong> [Nom du directeur]</p>
                            <p class="text-gray-600 mb-2"><strong>Responsable éditorial :</strong> Administration CSED</p>
                            <p class="text-gray-600"><strong>Webmaster :</strong> [Contact technique]</p>
                        </div>
                        <div>
                            <p class="text-gray-600 mb-2"><strong>Hébergeur :</strong> [Nom de l'hébergeur]</p>
                            <p class="text-gray-600 mb-2"><strong>Adresse hébergeur :</strong> [Adresse de l'hébergeur]</p>
                            <p class="text-gray-600"><strong>Contact hébergeur :</strong> [Contact hébergeur]</p>
                        </div>
                    </div>
                </div>

                <div class="highlight-box">
                    <h4 class="font-semibold text-blue-900 mb-2">Objectif du site</h4>
                    <p class="text-blue-800">
                        Ce site a pour vocation de présenter l'établissement Cours Secondaire Elites Divo, 
                        ses programmes éducatifs, ses valeurs pédagogiques et de faciliter les démarches 
                        d'inscription et de communication avec les familles.
                    </p>
                </div>
            </div>

            <!-- Propriété intellectuelle -->
            <div class="legal-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Propriété intellectuelle</h2>
                
                <p class="text-gray-700 mb-4">
                    L'ensemble de ce site relève de la législation ivoirienne et internationale sur le droit d'auteur 
                    et la propriété intellectuelle. Tous les droits de reproduction sont réservés, y compris pour 
                    les documents téléchargeables et les représentations iconographiques et photographiques.
                </p>

                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-3">Éléments protégés</h4>
                    <ul class="list-disc pl-6 text-gray-600 space-y-2">
                        <li>Le nom "Cours Secondaire Elites Divo" et son acronyme "CSED"</li>
                        <li>Les logos, marques et signes distinctifs de l'établissement</li>
                        <li>Les textes, images, photographies, vidéos et sons</li>
                        <li>La structure générale du site et sa présentation</li>
                        <li>Les programmes et méthodes pédagogiques</li>
                        <li>Les documents administratifs et formulaires</li>
                    </ul>
                </div>

                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-3">Utilisation autorisée</h4>
                    <p class="text-gray-600 mb-2">
                        La reproduction et l'utilisation des contenus de ce site sont autorisées à des fins :
                    </p>
                    <ul class="list-disc pl-6 text-gray-600 space-y-1">
                        <li>Privées et non commerciales</li>
                        <li>Pédagogiques et éducatives</li>
                        <li>D'information sur l'établissement</li>
                    </ul>
                    <p class="text-gray-600 mt-3">
                        <strong>Condition :</strong> Mention obligatoire de la source "© Cours Secondaire Elites Divo"
                    </p>
                </div>

                <div class="highlight-box">
                    <p class="text-blue-800">
                        <strong>Important :</strong> Toute reproduction à des fins commerciales ou toute modification 
                        des contenus est strictement interdite sans autorisation écrite préalable de l'établissement.
                    </p>
                </div>
            </div>

            <!-- Protection des données personnelles -->
            <div class="legal-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Protection des données personnelles</h2>
                
                <p class="text-gray-700 mb-4">
                    Conformément à la loi ivoirienne sur la protection des données personnelles et au 
                    Règlement Général sur la Protection des Données (RGPD), l'établissement s'engage 
                    à protéger la vie privée de ses utilisateurs.
                </p>

                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-3">Responsable du traitement</h4>
                    <p class="text-gray-600 mb-2">
                        <strong>Cours Secondaire Elites Divo</strong>, représenté par son directeur, 
                        est responsable du traitement des données personnelles collectées sur ce site.
                    </p>
                    <p class="text-gray-600">
                        <strong>Contact DPO/Référent données :</strong> dpo@cselitesdivo.ci
                    </p>
                </div>

                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-3">Vos droits</h4>
                    <p class="text-gray-600 mb-2">Conformément à la réglementation, vous disposez des droits suivants :</p>
                    <ul class="list-disc pl-6 text-gray-600 space-y-1">
                        <li><strong>Droit d'accès :</strong> Obtenir une copie de vos données</li>
                        <li><strong>Droit de rectification :</strong> Corriger des données inexactes</li>
                        <li><strong>Droit à l'effacement :</strong> Demander la suppression de vos données</li>
                        <li><strong>Droit d'opposition :</strong> Vous opposer au traitement</li>
                        <li><strong>Droit à la portabilité :</strong> Récupérer vos données</li>
                        <li><strong>Droit de limitation :</strong> Limiter le traitement</li>
                    </ul>
                    <p class="text-gray-600 mt-3">
                        Pour exercer ces droits : <a href="mailto:contact@cselitesdivo.ci" class="text-blue-600 hover:underline">contact@cselitesdivo.ci</a>
                    </p>
                </div>

                <p class="text-gray-700">
                    Pour plus de détails, consultez notre 
                    <a href="politique-confidentialite.php" class="text-blue-600 hover:underline font-semibold">
                        Politique de confidentialité
                    </a>.
                </p>
            </div>

            <!-- Cookies et technologies similaires -->
            <div class="legal-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Cookies et technologies similaires</h2>
                
                <p class="text-gray-700 mb-4">
                    Ce site utilise des cookies pour améliorer l'expérience utilisateur et analyser le trafic.
                </p>

                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-3">Types de cookies utilisés</h4>
                    <ul class="list-disc pl-6 text-gray-600 space-y-2">
                        <li><strong>Cookies techniques :</strong> Nécessaires au fonctionnement du site</li>
                        <li><strong>Cookies de session :</strong> Gestion de votre session de navigation</li>
                        <li><strong>Cookies d'analyse :</strong> Statistiques anonymes de fréquentation</li>
                        <li><strong>Cookies de préférences :</strong> Mémorisation de vos choix</li>
                    </ul>
                </div>

                <div class="highlight-box">
                    <p class="text-blue-800">
                        <strong>Gestion des cookies :</strong> Vous pouvez accepter, refuser ou paramétrer 
                        les cookies via les paramètres de votre navigateur ou notre bandeau de consentement.
                    </p>
                </div>
            </div>

            <!-- Responsabilité et garanties -->
            <div class="legal-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Responsabilité et garanties</h2>
                
                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-3">Contenu du site</h4>
                    <p class="text-gray-600 mb-2">
                        L'établissement s'efforce de fournir des informations exactes et à jour, mais ne peut 
                        garantir l'exactitude, la précision ou l'exhaustivité des informations mises à disposition.
                    </p>
                    <p class="text-gray-600">
                        Les informations sont données à titre indicatif et peuvent être modifiées à tout moment 
                        sans préavis.
                    </p>
                </div>

                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-3">Disponibilité du site</h4>
                    <p class="text-gray-600 mb-2">
                        L'établissement met tout en œuvre pour assurer la disponibilité du site, mais ne peut 
                        garantir un accès ininterrompu.
                    </p>
                    <p class="text-gray-600">
                        Le site peut être temporairement indisponible pour maintenance, mise à jour ou 
                        raisons techniques indépendantes de notre volonté.
                    </p>
                </div>

                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-3">Liens externes</h4>
                    <p class="text-gray-600">
                        Les liens vers des sites externes sont fournis à titre informatif. L'établissement 
                        n'est pas responsable du contenu de ces sites tiers ni des dommages qui pourraient 
                        résulter de leur consultation.
                    </p>
                </div>
            </div>

            <!-- Droit applicable et juridiction -->
            <div class="legal-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Droit applicable et juridiction</h2>
                
                <div class="info-card">
                    <p class="text-gray-600 mb-3">
                        <strong>Droit applicable :</strong> Les présentes mentions légales sont régies par le droit ivoirien.
                    </p>
                    <p class="text-gray-600 mb-3">
                        <strong>Langue :</strong> En cas de traduction des présentes mentions légales, 
                        seule la version française fait foi.
                    </p>
                    <p class="text-gray-600">
                        <strong>Juridiction compétente :</strong> En cas de litige, les tribunaux de Divo 
                        seront seuls compétents, sauf dispositions légales impératives contraires.
                    </p>
                </div>
            </div>

            <!-- Contact et réclamations -->
            <div class="legal-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Contact et réclamations</h2>
                
                <div class="info-card">
                    <h4 class="font-semibold text-gray-700 mb-3">Pour nous contacter</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <p class="text-gray-600 mb-1"><strong>Adresse postale :</strong></p>
                            <p class="text-gray-600 mb-3">
                                Cours Secondaire Elites Divo<br>
                                [Adresse complète]<br>
                                Divo, Côte d'Ivoire
                            </p>
                            <p class="text-gray-600 mb-1"><strong>Téléphone :</strong> +225 07 78 98 62 02</p>
                            <p class="text-gray-600"><strong>Email général :</strong> contact@cselitesdivo.ci</p>
                        </div>
                        <div>
                            <p class="text-gray-600 mb-1"><strong>Horaires d'accueil :</strong></p>
                            <p class="text-gray-600 mb-3">
                                Lundi au Vendredi : 8h00 - 17h00<br>
                                Samedi : 8h00 - 12h00
                            </p>
                            <p class="text-gray-600 mb-1"><strong>Admissions :</strong> admissions@cselitesdivo.ci</p>
                            <p class="text-gray-600"><strong>Questions techniques :</strong> webmaster@cselitesdivo.ci</p>
                        </div>
                    </div>
                </div>

                <div class="highlight-box">
                    <h4 class="font-semibold text-blue-900 mb-2">Médiation</h4>
                    <p class="text-blue-800">
                        En cas de litige, vous pouvez recourir à une médiation conventionnelle ou 
                        à tout mode alternatif de règlement des différends avant toute action judiciaire.
                    </p>
                </div>
            </div>

            <!-- Footer légal -->
            <div class="mt-12 pt-8 border-t border-gray-300 text-center">
                <p class="text-sm text-gray-600 mb-4">
                    <strong>Cours Secondaire Elites Divo</strong> - Excellence et Formation<br>
                    Mentions légales mises à jour le <?php echo date('d/m/Y à H:i'); ?>
                </p>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div>
                        <a href="conditions-utilisation.php" class="text-blue-600 hover:underline">Conditions d'utilisation</a>
                    </div>
                    <div>
                        <a href="politique-confidentialite.php" class="text-blue-600 hover:underline">Politique de confidentialité</a>
                    </div>
                    <div>
                        <a href="plan-site.php" class="text-blue-600 hover:underline">Plan du site</a>
                    </div>
                </div>

                <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                    <p class="text-xs text-blue-800">
                        <i class="fas fa-info-circle mr-2"></i>
                        Ces mentions légales peuvent être mises à jour à tout moment. 
                        La date de dernière modification est indiquée en haut de cette page.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Script menu mobile -->
    <script>
        document.getElementById('mobile-menu-button').addEventListener('click', function() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        });

        // Impression de la page
        function printPage() {
            window.print();
        }

        // Ajouter un bouton d'impression
        document.addEventListener('DOMContentLoaded', function() {
            const content = document.querySelector('.legal-content');
            const printButton = document.createElement('button');
            printButton.innerHTML = '<i class="fas fa-print mr-2"></i>Imprimer cette page';
            printButton.className = 'bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors mb-6';
            printButton.onclick = printPage;
            content.insertBefore(printButton, content.firstChild);
        });
    </script>

    <!-- CSS pour l'impression -->
    <style media="print">
        nav, .bg-gradient-to-r { display: none !important; }
        body { background: white !important; }
        .legal-content { max-width: none !important; margin: 0 !important; }
        .info-card, .highlight-box { background: white !important; border: 1px solid #ccc !important; }
        a { color: #000 !important; text-decoration: none !important; }
        button { display: none !important; }
    </style>
</body>
</html>