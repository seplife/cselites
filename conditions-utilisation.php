<?php
/**
 * Conditions d'utilisation - Cours Secondaire Elites Divo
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
    <title>Conditions d'utilisation - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Conditions générales d'utilisation du site web du Cours Secondaire Elites Divo">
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
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
        }
        .legal-section:last-child {
            border-bottom: none;
        }
        .table-of-contents {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .table-of-contents a {
            color: #2563eb;
            text-decoration: none;
            display: block;
            padding: 0.25rem 0;
        }
        .table-of-contents a:hover {
            text-decoration: underline;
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
            <h1 class="text-4xl font-bold mb-4">Conditions d'utilisation</h1>
            <p class="text-xl opacity-90">Termes et conditions d'utilisation du site web</p>
            <p class="text-sm opacity-75 mt-2">Dernière mise à jour : <?php echo date('d/m/Y'); ?></p>
        </div>
    </section>

    <!-- Contenu principal -->
    <section class="py-16">
        <div class="legal-content px-4">
            
            <!-- Table des matières -->
            <div class="table-of-contents">
                <h3 class="text-lg font-semibold mb-4">Table des matières</h3>
                <a href="#article1">1. Objet et champ d'application</a>
                <a href="#article2">2. Acceptation des conditions</a>
                <a href="#article3">3. Description des services</a>
                <a href="#article4">4. Accès au site</a>
                <a href="#article5">5. Utilisation du site</a>
                <a href="#article6">6. Inscription et compte utilisateur</a>
                <a href="#article7">7. Protection des données personnelles</a>
                <a href="#article8">8. Propriété intellectuelle</a>
                <a href="#article9">9. Responsabilité</a>
                <a href="#article10">10. Modification des conditions</a>
                <a href="#article11">11. Droit applicable et juridiction</a>
                <a href="#article12">12. Contact</a>
            </div>

            <!-- Article 1 -->
            <div id="article1" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">1. Objet et champ d'application</h2>
                <p class="text-gray-700 mb-4">
                    Les présentes Conditions Générales d'Utilisation (ci-après "CGU") régissent l'utilisation du site internet 
                    du <strong>Cours Secondaire Elites Divo</strong> (ci-après "CSED" ou "l'Établissement"), 
                    accessible à l'adresse [URL du site].
                </p>
                <p class="text-gray-700 mb-4">
                    Ces CGU s'appliquent à tous les utilisateurs du site, qu'ils soient visiteurs, parents d'élèves, 
                    élèves, ou toute autre personne accédant au site.
                </p>
                <p class="text-gray-700">
                    L'utilisation du site implique l'acceptation pleine et entière des présentes CGU.
                </p>
            </div>

            <!-- Article 2 -->
            <div id="article2" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">2. Acceptation des conditions</h2>
                <p class="text-gray-700 mb-4">
                    L'accès et l'utilisation du site sont subordonnés à l'acceptation et au respect des présentes CGU.
                </p>
                <p class="text-gray-700 mb-4">
                    En accédant au site, l'utilisateur reconnaît avoir pris connaissance des présentes CGU et s'engage 
                    à les respecter sans réserve.
                </p>
                <p class="text-gray-700">
                    Si vous n'acceptez pas ces conditions, nous vous demandons de ne pas utiliser notre site.
                </p>
            </div>

            <!-- Article 3 -->
            <div id="article3" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">3. Description des services</h2>
                <p class="text-gray-700 mb-4">
                    Le site du CSED a pour objet de fournir des informations sur :
                </p>
                <ul class="list-disc pl-6 text-gray-700 mb-4 space-y-2">
                    <li>Les programmes éducatifs et pédagogiques de l'établissement</li>
                    <li>Les modalités d'admission et d'inscription</li>
                    <li>La vie scolaire et les activités extra-scolaires</li>
                    <li>Les actualités et événements de l'école</li>
                    <li>Les ressources pédagogiques pour les élèves et parents</li>
                </ul>
                <p class="text-gray-700">
                    Le site propose également des services en ligne tels que les formulaires de pré-inscription, 
                    la consultation de documents administratifs, et la communication avec l'administration.
                </p>
            </div>

            <!-- Article 4 -->
            <div id="article4" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">4. Accès au site</h2>
                <p class="text-gray-700 mb-4">
                    Le site est accessible gratuitement à tout utilisateur disposant d'un accès à Internet.
                </p>
                <p class="text-gray-700 mb-4">
                    Tous les coûts afférents à l'accès au site (équipement informatique, logiciels, connexion Internet, etc.) 
                    sont exclusivement à la charge de l'utilisateur.
                </p>
                <p class="text-gray-700 mb-4">
                    L'établissement s'efforce de maintenir le site accessible 24h/24 et 7j/7, mais n'est tenu à aucune 
                    obligation de résultat à cet égard.
                </p>
                <p class="text-gray-700">
                    L'accès au site peut être interrompu temporairement pour des opérations de maintenance, 
                    des mises à jour, ou pour toute autre raison technique.
                </p>
            </div>

            <!-- Article 5 -->
            <div id="article5" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">5. Utilisation du site</h2>
                <p class="text-gray-700 mb-4">
                    L'utilisateur s'engage à utiliser le site conformément aux présentes CGU et à la réglementation en vigueur.
                </p>
                <p class="text-gray-700 mb-4">
                    Il est notamment interdit :
                </p>
                <ul class="list-disc pl-6 text-gray-700 mb-4 space-y-2">
                    <li>D'utiliser le site à des fins commerciales non autorisées</li>
                    <li>De porter atteinte à l'intégrité, à la sécurité ou au bon fonctionnement du site</li>
                    <li>De diffuser des contenus illégaux, offensants, diffamatoires ou contraires aux bonnes mœurs</li>
                    <li>D'usurper l'identité d'un tiers ou de transmettre des informations fausses</li>
                    <li>De collecter ou tenter de collecter des données personnelles d'autres utilisateurs</li>
                </ul>
                <p class="text-gray-700">
                    Toute utilisation non conforme peut entraîner la suspension ou la suppression de l'accès au site.
                </p>
            </div>

            <!-- Article 6 -->
            <div id="article6" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">6. Inscription et compte utilisateur</h2>
                <p class="text-gray-700 mb-4">
                    Certains services du site peuvent nécessiter la création d'un compte utilisateur.
                </p>
                <p class="text-gray-700 mb-4">
                    L'utilisateur s'engage à :
                </p>
                <ul class="list-disc pl-6 text-gray-700 mb-4 space-y-2">
                    <li>Fournir des informations exactes et à jour</li>
                    <li>Maintenir la confidentialité de ses identifiants de connexion</li>
                    <li>Signaler immédiatement toute utilisation non autorisée de son compte</li>
                    <li>Mettre à jour ses informations personnelles en cas de changement</li>
                </ul>
                <p class="text-gray-700">
                    L'établissement se réserve le droit de suspendre ou supprimer tout compte en cas de non-respect des présentes CGU.
                </p>
            </div>

            <!-- Article 7 -->
            <div id="article7" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">7. Protection des données personnelles</h2>
                <p class="text-gray-700 mb-4">
                    Le CSED s'engage à protéger la vie privée de ses utilisateurs conformément à la réglementation en vigueur.
                </p>
                <p class="text-gray-700 mb-4">
                    Les données personnelles collectées sont traitées dans le respect de la 
                    <a href="politique-confidentialite.php" class="text-blue-600 hover:underline">Politique de confidentialité</a> 
                    de l'établissement.
                </p>
                <p class="text-gray-700">
                    Les utilisateurs disposent d'un droit d'accès, de rectification, de suppression et d'opposition 
                    concernant leurs données personnelles.
                </p>
            </div>

            <!-- Article 8 -->
            <div id="article8" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">8. Propriété intellectuelle</h2>
                <p class="text-gray-700 mb-4">
                    Tous les éléments du site (textes, images, logos, sons, vidéos, etc.) sont protégés par 
                    les lois relatives à la propriété intellectuelle.
                </p>
                <p class="text-gray-700 mb-4">
                    L'utilisateur s'interdit de reproduire, représenter, modifier, adapter, distribuer, ou exploiter 
                    tout ou partie du contenu du site sans autorisation préalable écrite de l'établissement.
                </p>
                <p class="text-gray-700">
                    Les marques, logos et signes distinctifs reproduits sur le site sont la propriété exclusive 
                    du CSED ou de ses partenaires.
                </p>
            </div>

            <!-- Article 9 -->
            <div id="article9" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">9. Responsabilité</h2>
                <p class="text-gray-700 mb-4">
                    L'établissement s'efforce de fournir des informations exactes et à jour, mais ne peut garantir 
                    l'exactitude, la précision ou l'exhaustivité des informations mises à disposition.
                </p>
                <p class="text-gray-700 mb-4">
                    L'utilisateur utilise les informations sous sa seule responsabilité et ne peut tenir 
                    l'établissement responsable d'éventuels dommages résultant de cette utilisation.
                </p>
                <p class="text-gray-700">
                    L'établissement ne saurait être responsable des dommages indirects, incidents ou consécutifs 
                    résultant de l'utilisation du site.
                </p>
            </div>

            <!-- Article 10 -->
            <div id="article10" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">10. Modification des conditions</h2>
                <p class="text-gray-700 mb-4">
                    L'établissement se réserve le droit de modifier les présentes CGU à tout moment.
                </p>
                <p class="text-gray-700 mb-4">
                    Les modifications entrent en vigueur dès leur publication sur le site.
                </p>
                <p class="text-gray-700">
                    Il appartient à l'utilisateur de consulter régulièrement les CGU pour prendre connaissance 
                    des éventuelles modifications.
                </p>
            </div>

            <!-- Article 11 -->
            <div id="article11" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">11. Droit applicable et juridiction</h2>
                <p class="text-gray-700 mb-4">
                    Les présentes CGU sont régies par le droit ivoirien.
                </p>
                <p class="text-gray-700">
                    En cas de litige, les tribunaux de Divo seront seuls compétents, 
                    sauf règles impératives contraires.
                </p>
            </div>

            <!-- Article 12 -->
            <div id="article12" class="legal-section">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">12. Contact</h2>
                <p class="text-gray-700 mb-4">
                    Pour toute question concernant les présentes CGU, vous pouvez nous contacter :
                </p>
                <div class="bg-gray-100 p-4 rounded-lg">
                    <p class="text-gray-700"><strong>Cours Secondaire Elites Divo</strong></p>
                    <p class="text-gray-700">Adresse : Divo, Côte d'Ivoire</p>
                    <p class="text-gray-700">Téléphone : +225 07 78 98 62 02</p>
                    <p class="text-gray-700">Email : contact@cselitesdivo.ci</p>
                </div>
            </div>

            <!-- Footer légal -->
            <div class="mt-12 pt-8 border-t border-gray-300 text-center">
                <p class="text-sm text-gray-600">
                    <strong>Cours Secondaire Elites Divo</strong> - Excellence et Formation<br>
                    Document légal mis à jour le <?php echo date('d/m/Y'); ?>
                </p>
                <div class="mt-4 space-x-4">
                    <a href="mentions-legales.php" class="text-blue-600 hover:underline text-sm">Mentions légales</a>
                    <a href="politique-confidentialite.php" class="text-blue-600 hover:underline text-sm">Politique de confidentialité</a>
                    <a href="plan-site.php" class="text-blue-600 hover:underline text-sm">Plan du site</a>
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

        // Smooth scroll pour les ancres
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
    </script>
</body>
</html>