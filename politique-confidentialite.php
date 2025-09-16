<?php
/**
 * Politique de confidentialité - Cours Secondaire Elites Divo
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
    <title>Politique de confidentialité - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Politique de confidentialité et de protection des données personnelles du Cours Secondaire Elites Divo">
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
        .privacy-content { 
            max-width: 900px; 
            margin: 0 auto; 
            line-height: 1.8;
        }
        .privacy-section {
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #e5e7eb;
        }
        .privacy-section:last-child {
            border-bottom: none;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .data-table th, .data-table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #e5e7eb;
        }
        .data-table th {
            background: #f8fafc;
            font-weight: 600;
            color: #374151;
        }
        .info-card {
            background: #f0f9ff;
            border: 1px solid #0ea5e9;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 1.5rem 0;
        }
        .warning-card {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 1.5rem 0;
        }
        .rights-card {
            background: #f0fdf4;
            border: 1px solid #22c55e;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 1.5rem 0;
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
            padding: 0.3rem 0;
            font-size: 0.95rem;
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
    <section class="bg-gradient-to-r from-green-900 to-green-700 text-white py-16">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <h1 class="text-4xl font-bold mb-4">Politique de confidentialité</h1>
            <p class="text-xl opacity-90">Protection et traitement de vos données personnelles</p>
            <p class="text-sm opacity-75 mt-2">Dernière mise à jour : <?php echo date('d/m/Y'); ?></p>
            <div class="mt-4">
                <span class="bg-green-600 text-green-100 px-3 py-1 rounded-full text-sm">
                    <i class="fas fa-shield-alt mr-2"></i>Conforme RGPD
                </span>
            </div>
        </div>
    </section>

    <!-- Contenu principal -->
    <section class="py-16">
        <div class="privacy-content px-4">
            
            <!-- Résumé exécutif -->
            <div class="info-card">
                <h3 class="text-xl font-semibold text-blue-900 mb-3">
                    <i class="fas fa-info-circle mr-2"></i>En résumé
                </h3>
                <p class="text-blue-800 mb-3">
                    Le Cours Secondaire Elites Divo s'engage à protéger vos données personnelles et celle de vos enfants.
                    Nous collectons uniquement les informations nécessaires au bon fonctionnement de notre établissement 
                    et respectons vos droits en matière de protection des données.
                </p>
                <p class="text-blue-800">
                    Cette politique vous explique quelles données nous collectons, pourquoi, comment nous les utilisons 
                    et quels sont vos droits.
                </p>
            </div>

            <!-- Table des matières -->
            <div class="table-of-contents">
                <h3 class="text-lg font-semibold mb-4">Sommaire</h3>
                <a href="#section1">1. Qui sommes-nous et à qui s'applique cette politique</a>
                <a href="#section2">2. Quelles données personnelles collectons-nous</a>
                <a href="#section3">3. Pourquoi collectons-nous ces données</a>
                <a href="#section4">4. Base légale du traitement</a>
                <a href="#section5">5. Comment utilisons-nous vos données</a>
                <a href="#section6">6. Avec qui partageons-nous vos données</a>
                <a href="#section7">7. Combien de temps conservons-nous vos données</a>
                <a href="#section8">8. Comment protégeons-nous vos données</a>
                <a href="#section9">9. Vos droits concernant vos données</a>
                <a href="#section10">10. Cookies et technologies de suivi</a>
                <a href="#section11">11. Transferts de données</a>
                <a href="#section12">12. Modifications de cette politique</a>
                <a href="#section13">13. Comment nous contacter</a>
            </div>

            <!-- Section 1 -->
            <div id="section1" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">1. Qui sommes-nous et à qui s'applique cette politique</h2>
                
                <p class="text-gray-700 mb-4">
                    Le <strong>Cours Secondaire Elites Divo (CSED)</strong> est un établissement privé d'enseignement secondaire 
                    situé à Divo, en Côte d'Ivoire. Nous sommes le responsable du traitement de vos données personnelles.
                </p>

                <div class="info-card">
                    <h4 class="font-semibold text-blue-900 mb-2">Coordonnées du responsable de traitement</h4>
                    <p class="text-blue-800 mb-1"><strong>Cours Secondaire Elites Divo</strong></p>
                    <p class="text-blue-800 mb-1">Adresse : Divo, Côte d'Ivoire</p>
                    <p class="text-blue-800 mb-1">Téléphone : +225 07 78 98 62 02</p>
                    <p class="text-blue-800 mb-1">Email : contact@cselitesdivo.ci</p>
                    <p class="text-blue-800">DPO/Référent données : dpo@cselitesdivo.ci</p>
                </div>

                <p class="text-gray-700">
                    Cette politique s'applique à tous les utilisateurs de notre site web, aux élèves, parents, 
                    candidats à l'inscription, personnel et toute personne en relation avec notre établissement.
                </p>
            </div>

            <!-- Section 2 -->
            <div id="section2" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">2. Quelles données personnelles collectons-nous</h2>
                
                <p class="text-gray-700 mb-6">
                    Nous collectons différents types de données personnelles selon votre relation avec notre établissement :
                </p>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Catégorie de personnes</th>
                                <th>Types de données collectées</th>
                                <th>Source de collecte</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Élèves</strong></td>
                                <td>
                                    • Identité (nom, prénoms, date et lieu de naissance)<br>
                                    • Adresse de résidence<br>
                                    • Informations scolaires (classe, établissement précédent)<br>
                                    • Informations médicales (groupe sanguin, allergies, problèmes de santé)<br>
                                    • Photos scolaires<br>
                                    • Résultats scolaires et évaluations
                                </td>
                                <td>
                                    Formulaires d'inscription<br>
                                    Documents administratifs<br>
                                    Activité pédagogique
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Parents/Tuteurs</strong></td>
                                <td>
                                    • Identité (nom, prénoms)<br>
                                    • Coordonnées (téléphone, email, adresse)<br>
                                    • Profession et lieu de travail<br>
                                    • Situation familiale<br>
                                    • Données financières (pour la facturation)
                                </td>
                                <td>
                                    Formulaires d'inscription<br>
                                    Communications<br>
                                    Gestion administrative
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Visiteurs du site</strong></td>
                                <td>
                                    • Adresse IP<br>
                                    • Données de navigation<br>
                                    • Cookies techniques<br>
                                    • Informations sur l'appareil et le navigateur
                                </td>
                                <td>
                                    Navigation sur le site<br>
                                    Cookies<br>
                                    Outils d'analyse
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Personnel</strong></td>
                                <td>
                                    • Données RH complètes<br>
                                    • Formation et qualifications<br>
                                    • Évaluations professionnelles<br>
                                    • Données de paie
                                </td>
                                <td>
                                    Dossier RH<br>
                                    Gestion administrative<br>
                                    Formation continue
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="warning-card">
                    <h4 class="font-semibold text-yellow-900 mb-2">
                        <i class="fas fa-exclamation-triangle mr-2"></i>Données sensibles
                    </h4>
                    <p class="text-yellow-800">
                        Nous collectons certaines données sensibles (santé, origine) uniquement lorsque cela est 
                        nécessaire pour assurer la sécurité et le bien-être des élèves, et avec votre consentement explicite.
                    </p>
                </div>
            </div>

            <!-- Section 3 -->
            <div id="section3" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">3. Pourquoi collectons-nous ces données</h2>
                
                <p class="text-gray-700 mb-4">
                    Nous collectons vos données personnelles pour les finalités suivantes :
                </p>

                <div class="space-y-4">
                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-2">
                            <i class="fas fa-graduation-cap mr-2"></i>Gestion pédagogique
                        </h4>
                        <ul class="list-disc pl-6 text-blue-800 space-y-1">
                            <li>Organisation des cours et de l'emploi du temps</li>
                            <li>Suivi des résultats scolaires</li>
                            <li>Orientation pédagogique</li>
                            <li>Gestion des examens et évaluations</li>
                        </ul>
                    </div>

                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-2">
                            <i class="fas fa-users mr-2"></i>Gestion administrative
                        </h4>
                        <ul class="list-disc pl-6 text-blue-800 space-y-1">
                            <li>Traitement des inscriptions</li>
                            <li>Gestion des dossiers élèves</li>
                            <li>Communication avec les familles</li>
                            <li>Facturation et gestion financière</li>
                        </ul>
                    </div>

                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-2">
                            <i class="fas fa-shield-alt mr-2"></i>Sécurité et bien-être
                        </h4>
                        <ul class="list-disc pl-6 text-blue-800 space-y-1">
                            <li>Assurer la sécurité des élèves</li>
                            <li>Gestion des urgences médicales</li>
                            <li>Surveillance et discipline</li>
                            <li>Prévention des risques</li>
                        </ul>
                    </div>

                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-2">
                            <i class="fas fa-chart-line mr-2"></i>Amélioration de nos services
                        </h4>
                        <ul class="list-disc pl-6 text-blue-800 space-y-1">
                            <li>Statistiques anonymisées</li>
                            <li>Amélioration de notre site web</li>
                            <li>Enquêtes de satisfaction</li>
                            <li>Développement pédagogique</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Section 4 -->
            <div id="section4" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">4. Base légale du traitement</h2>
                
                <p class="text-gray-700 mb-4">
                    Conformément au RGPD, nous traitons vos données personnelles sur la base de :
                </p>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Base légale</th>
                                <th>Finalités</th>
                                <th>Exemples</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Exécution d'un contrat</strong></td>
                                <td>Prestation de services éducatifs</td>
                                <td>Inscription, scolarité, examens</td>
                            </tr>
                            <tr>
                                <td><strong>Obligation légale</strong></td>
                                <td>Respect des obligations réglementaires</td>
                                <td>Déclarations aux autorités, tenue des registres</td>
                            </tr>
                            <tr>
                                <td><strong>Intérêt légitime</strong></td>
                                <td>Gestion interne et amélioration des services</td>
                                <td>Communication, statistiques, sécurité</td>
                            </tr>
                            <tr>
                                <td><strong>Consentement</strong></td>
                                <td>Données sensibles et marketing</td>
                                <td>Photos, données médicales, newsletter</td>
                            </tr>
                            <tr>
                                <td><strong>Sauvegarde des intérêts vitaux</strong></td>
                                <td>Situations d'urgence</td>
                                <td>Urgences médicales</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section 5 -->
            <div id="section5" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">5. Comment utilisons-nous vos données</h2>
                
                <p class="text-gray-700 mb-4">
                    Vos données sont utilisées exclusivement pour les finalités déclarées. Voici comment nous les utilisons :
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-3">
                            <i class="fas fa-database mr-2"></i>Traitement automatisé
                        </h4>
                        <ul class="list-disc pl-6 text-blue-800 space-y-1 text-sm">
                            <li>Gestion des bases de données élèves</li>
                            <li>Génération de bulletins scolaires</li>
                            <li>Calcul automatique des moyennes</li>
                            <li>Envoi d'emails automatiques</li>
                            <li>Statistiques de fréquentation du site</li>
                        </ul>
                    </div>

                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-3">
                            <i class="fas fa-user mr-2"></i>Traitement manuel
                        </h4>
                        <ul class="list-disc pl-6 text-blue-800 space-y-1 text-sm">
                            <li>Examen des dossiers d'inscription</li>
                            <li>Communication personnalisée</li>
                            <li>Suivi pédagogique individuel</li>
                            <li>Conseil d'orientation</li>
                            <li>Gestion des cas particuliers</li>
                        </ul>
                    </div>
                </div>

                <div class="warning-card">
                    <h4 class="font-semibold text-yellow-900 mb-2">
                        <i class="fas fa-ban mr-2"></i>Ce que nous ne faisons PAS
                    </h4>
                    <ul class="list-disc pl-6 text-yellow-800 space-y-1">
                        <li>Vendre ou louer vos données à des tiers</li>
                        <li>Utiliser vos données à des fins commerciales non liées à l'éducation</li>
                        <li>Prendre des décisions automatisées importantes sans intervention humaine</li>
                        <li>Traiter vos données en dehors des finalités déclarées</li>
                    </ul>
                </div>
            </div>

            <!-- Section 6 -->
            <div id="section6" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">6. Avec qui partageons-nous vos données</h2>
                
                <p class="text-gray-700 mb-4">
                    Nous pouvons partager vos données avec les destinataires suivants, uniquement dans le cadre de nos missions éducatives :
                </p>

                <div class="space-y-4">
                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-2">
                            <i class="fas fa-building mr-2"></i>Autorités éducatives
                        </h4>
                        <p class="text-blue-800 mb-2">
                            <strong>Qui :</strong> Ministère de l'Éducation, Inspection académique, DREN
                        </p>
                        <p class="text-blue-800 mb-2">
                            <strong>Données partagées :</strong> Informations scolaires, statistiques, rapports réglementaires
                        </p>
                        <p class="text-blue-800">
                            <strong>Base légale :</strong> Obligation légale
                        </p>
                    </div>

                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-2">
                            <i class="fas fa-stethoscope mr-2"></i>Services médicaux
                        </h4>
                        <p class="text-blue-800 mb-2">
                            <strong>Qui :</strong> Médecin scolaire, services d'urgence, infirmerie
                        </p>
                        <p class="text-blue-800 mb-2">
                            <strong>Données partagées :</strong> Informations médicales nécessaires
                        </p>
                        <p class="text-blue-800">
                            <strong>Base légale :</strong> Sauvegarde des intérêts vitaux, consentement
                        </p>
                    </div>

                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-2">
                            <i class="fas fa-tools mr-2"></i>Prestataires techniques
                        </h4>
                        <p class="text-blue-800 mb-2">
                            <strong>Qui :</strong> Hébergeur du site, service de maintenance informatique, comptable
                        </p>
                        <p class="text-blue-800 mb-2">
                            <strong>Données partagées :</strong> Données techniques nécessaires au service
                        </p>
                        <p class="text-blue-800">
                            <strong>Base légale :</strong> Intérêt légitime, contrat de sous-traitance
                        </p>
                    </div>
                </div>

                <div class="rights-card">
                    <h4 class="font-semibold text-green-900 mb-2">
                        <i class="fas fa-shield-alt mr-2"></i>Nos engagements
                    </h4>
                    <ul class="list-disc pl-6 text-green-800 space-y-1">
                        <li>Tous nos partenaires sont soumis à des obligations de confidentialité</li>
                        <li>Les contrats de sous-traitance respectent les exigences du RGPD</li>
                        <li>Nous vérifions régulièrement les pratiques de nos prestataires</li>
                        <li>Seules les données strictement nécessaires sont partagées</li>
                    </ul>
                </div>
            </div>

            <!-- Section 7 -->
            <div id="section7" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">7. Combien de temps conservons-nous vos données</h2>
                
                <p class="text-gray-700 mb-4">
                    Nous conservons vos données personnelles pendant la durée nécessaire aux finalités pour lesquelles 
                    elles ont été collectées, puis selon nos obligations légales :
                </p>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Type de données</th>
                                <th>Durée de conservation active</th>
                                <th>Archivage</th>
                                <th>Suppression définitive</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Dossiers élèves</strong></td>
                                <td>Durée de scolarité + 1 an</td>
                                <td>50 ans</td>
                                <td>Après 50 ans</td>
                            </tr>
                            <tr>
                                <td><strong>Données médicales</strong></td>
                                <td>Durée de scolarité</td>
                                <td>10 ans</td>
                                <td>Après 10 ans</td>
                            </tr>
                            <tr>
                                <td><strong>Données financières</strong></td>
                                <td>Année scolaire + 1 an</td>
                                <td>10 ans</td>
                                <td>Après 10 ans</td>
                            </tr>
                            <tr>
                                <td><strong>Données de navigation</strong></td>
                                <td>13 mois maximum</td>
                                <td>-</td>
                                <td>Après 13 mois</td>
                            </tr>
                            <tr>
                                <td><strong>Photos scolaires</strong></td>
                                <td>Selon consentement</td>
                                <td>-</td>
                                <td>Fin de consentement</td>
                            </tr>
                            <tr>
                                <td><strong>Candidatures non retenues</strong></td>
                                <td>2 ans</td>
                                <td>-</td>
                                <td>Après 2 ans</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="info-card">
                    <h4 class="font-semibold text-blue-900 mb-2">
                        <i class="fas fa-clock mr-2"></i>Gestion des durées
                    </h4>
                    <ul class="list-disc pl-6 text-blue-800 space-y-1">
                        <li>Révision annuelle des données conservées</li>
                        <li>Suppression automatique des données expirées</li>
                        <li>Archivage sécurisé selon les obligations légales</li>
                        <li>Possibilité de demander une suppression anticipée (sous conditions)</li>
                    </ul>
                </div>
            </div>

            <!-- Section 8 -->
            <div id="section8" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">8. Comment protégeons-nous vos données</h2>
                
                <p class="text-gray-700 mb-6">
                    La sécurité de vos données est notre priorité. Nous mettons en place des mesures techniques et organisationnelles appropriées :
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-3">
                            <i class="fas fa-lock mr-2"></i>Mesures techniques
                        </h4>
                        <ul class="list-disc pl-6 text-blue-800 space-y-1 text-sm">
                            <li>Chiffrement des données sensibles</li>
                            <li>Connexions sécurisées (HTTPS)</li>
                            <li>Mots de passe sécurisés</li>
                            <li>Sauvegardes régulières</li>
                            <li>Antivirus et pare-feu</li>
                            <li>Mise à jour sécuritaire</li>
                        </ul>
                    </div>

                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-3">
                            <i class="fas fa-users-cog mr-2"></i>Mesures organisationnelles
                        </h4>
                        <ul class="list-disc pl-6 text-blue-800 space-y-1 text-sm">
                            <li>Formation du personnel à la protection des données</li>
                            <li>Accès limité selon les besoins</li>
                            <li>Procédures de sécurité documentées</li>
                            <li>Contrôles d'accès réguliers</li>
                            <li>Plan de réponse aux incidents</li>
                            <li>Audits de sécurité périodiques</li>
                        </ul>
                    </div>
                </div>

                <div class="warning-card">
                    <h4 class="font-semibold text-yellow-900 mb-2">
                        <i class="fas fa-exclamation-triangle mr-2"></i>En cas de violation de données
                    </h4>
                    <p class="text-yellow-800">
                        En cas de violation de données susceptible de présenter un risque pour vos droits et libertés, 
                        nous nous engageons à vous en informer dans les 72 heures et à prendre toutes les mesures 
                        correctives nécessaires.
                    </p>
                </div>
            </div>

            <!-- Section 9 -->
            <div id="section9" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">9. Vos droits concernant vos données</h2>
                
                <p class="text-gray-700 mb-4">
                    Vous disposez des droits suivants concernant vos données personnelles :
                </p>

                <div class="space-y-4">
                    <div class="rights-card">
                        <h4 class="font-semibold text-green-900 mb-2">
                            <i class="fas fa-eye mr-2"></i>Droit d'accès
                        </h4>
                        <p class="text-green-800">
                            Vous pouvez demander une copie de toutes les données personnelles que nous détenons sur vous, 
                            ainsi que des informations sur leur traitement.
                        </p>
                    </div>

                    <div class="rights-card">
                        <h4 class="font-semibold text-green-900 mb-2">
                            <i class="fas fa-edit mr-2"></i>Droit de rectification
                        </h4>
                        <p class="text-green-800">
                            Vous pouvez demander la correction de données inexactes ou incomplètes vous concernant.
                        </p>
                    </div>

                    <div class="rights-card">
                        <h4 class="font-semibold text-green-900 mb-2">
                            <i class="fas fa-trash mr-2"></i>Droit à l'effacement
                        </h4>
                        <p class="text-green-800">
                            Vous pouvez demander la suppression de vos données dans certaines circonstances 
                            (retrait du consentement, données inutiles, etc.).
                        </p>
                    </div>

                    <div class="rights-card">
                        <h4 class="font-semibold text-green-900 mb-2">
                            <i class="fas fa-hand-paper mr-2"></i>Droit d'opposition
                        </h4>
                        <p class="text-green-800">
                            Vous pouvez vous opposer au traitement de vos données pour des motifs légitimes ou 
                            pour la prospection commerciale.
                        </p>
                    </div>

                    <div class="rights-card">
                        <h4 class="font-semibold text-green-900 mb-2">
                            <i class="fas fa-pause mr-2"></i>Droit à la limitation
                        </h4>
                        <p class="text-green-800">
                            Vous pouvez demander la limitation du traitement de vos données dans certaines circonstances.
                        </p>
                    </div>

                    <div class="rights-card">
                        <h4 class="font-semibold text-green-900 mb-2">
                            <i class="fas fa-download mr-2"></i>Droit à la portabilité
                        </h4>
                        <p class="text-green-800">
                            Vous pouvez récupérer vos données dans un format structuré pour les transférer à un autre responsable.
                        </p>
                    </div>
                </div>

                <div class="info-card">
                    <h4 class="font-semibold text-blue-900 mb-3">
                        <i class="fas fa-paper-plane mr-2"></i>Comment exercer vos droits
                    </h4>
                    <p class="text-blue-800 mb-3">
                        Pour exercer vos droits, contactez-nous par :
                    </p>
                    <ul class="list-disc pl-6 text-blue-800 space-y-1">
                        <li>Email : dpo@cselitesdivo.ci</li>
                        <li>Courrier : Cours Secondaire Elites Divo - DPO, Divo, Côte d'Ivoire</li>
                        <li>Téléphone : +225 07 78 98 62 02</li>
                    </ul>
                    <p class="text-blue-800 mt-3">
                        <strong>Délai de réponse :</strong> Nous répondons dans un délai maximum d'1 mois.
                        <strong>Pièces requises :</strong> Justificatif d'identité pour sécuriser votre demande.
                    </p>
                </div>

                <div class="warning-card">
                    <h4 class="font-semibold text-yellow-900 mb-2">
                        <i class="fas fa-balance-scale mr-2"></i>Droit de réclamation
                    </h4>
                    <p class="text-yellow-800">
                        Si vous estimez que vos droits ne sont pas respectés, vous pouvez introduire une réclamation 
                        auprès de l'autorité de protection des données compétente en Côte d'Ivoire.
                    </p>
                </div>
            </div>

            <!-- Section 10 -->
            <div id="section10" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">10. Cookies et technologies de suivi</h2>
                
                <p class="text-gray-700 mb-4">
                    Notre site utilise des cookies et technologies similaires. Voici les détails :
                </p>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Type de cookie</th>
                                <th>Finalité</th>
                                <th>Durée</th>
                                <th>Base légale</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Cookies techniques</strong></td>
                                <td>Fonctionnement du site</td>
                                <td>Session</td>
                                <td>Intérêt légitime</td>
                            </tr>
                            <tr>
                                <td><strong>Cookies de préférences</strong></td>
                                <td>Mémorisation de vos choix</td>
                                <td>12 mois</td>
                                <td>Consentement</td>
                            </tr>
                            <tr>
                                <td><strong>Cookies d'analyse</strong></td>
                                <td>Statistiques de visite</td>
                                <td>13 mois</td>
                                <td>Consentement</td>
                            </tr>
                            <tr>
                                <td><strong>Cookies publicitaires</strong></td>
                                <td>Non utilisés</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="info-card">
                    <h4 class="font-semibold text-blue-900 mb-2">
                        <i class="fas fa-cog mr-2"></i>Gestion de vos préférences
                    </h4>
                    <p class="text-blue-800 mb-2">
                        Vous pouvez gérer vos préférences de cookies :
                    </p>
                    <ul class="list-disc pl-6 text-blue-800 space-y-1">
                        <li>Via notre bandeau de consentement lors de votre première visite</li>
                        <li>Dans les paramètres de votre navigateur</li>
                        <li>En nous contactant directement</li>
                    </ul>
                </div>
            </div>

            <!-- Section 11 -->
            <div id="section11" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">11. Transferts de données</h2>
                
                <p class="text-gray-700 mb-4">
                    Vos données personnelles sont principalement traitées en Côte d'Ivoire. 
                    Dans certains cas, elles peuvent être transférées :
                </p>

                <div class="info-card">
                    <h4 class="font-semibold text-blue-900 mb-3">
                        <i class="fas fa-globe mr-2"></i>Transferts possibles
                    </h4>
                    <ul class="list-disc pl-6 text-blue-800 space-y-2">
                        <li>
                            <strong>Hébergement de données :</strong> Nos serveurs peuvent être hébergés 
                            dans des pays offrant un niveau de protection adéquat
                        </li>
                        <li>
                            <strong>Services cloud :</strong> Utilisation de services de stockage cloud sécurisés
                        </li>
                        <li>
                            <strong>Support technique :</strong> Assistance technique par des prestataires certifiés
                        </li>
                    </ul>
                </div>

                <div class="rights-card">
                    <h4 class="font-semibold text-green-900 mb-2">
                        <i class="fas fa-shield-alt mr-2"></i>Garanties de protection
                    </h4>
                    <p class="text-green-800 mb-2">
                        Tout transfert de données hors de Côte d'Ivoire est encadré par :
                    </p>
                    <ul class="list-disc pl-6 text-green-800 space-y-1">
                        <li>Des clauses contractuelles types approuvées</li>
                        <li>Des certifications de sécurité appropriées</li>
                        <li>Des décisions d'adéquation de la Commission Européenne</li>
                        <li>Votre consentement explicite si nécessaire</li>
                    </ul>
                </div>
            </div>

            <!-- Section 12 -->
            <div id="section12" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">12. Modifications de cette politique</h2>
                
                <p class="text-gray-700 mb-4">
                    Cette politique de confidentialité peut être mise à jour pour refléter les changements 
                    dans nos pratiques ou pour des raisons légales et réglementaires.
                </p>

                <div class="info-card">
                    <h4 class="font-semibold text-blue-900 mb-3">
                        <i class="fas fa-bell mr-2"></i>Comment nous vous informons
                    </h4>
                    <ul class="list-disc pl-6 text-blue-800 space-y-1">
                        <li>Publication de la nouvelle version sur notre site</li>
                        <li>Notification par email pour les changements importants</li>
                        <li>Information dans notre newsletter</li>
                        <li>Affichage sur notre tableau d'information</li>
                    </ul>
                </div>

                <div class="warning-card">
                    <h4 class="font-semibold text-yellow-900 mb-2">
                        <i class="fas fa-calendar mr-2"></i>Suivi des versions
                    </h4>
                    <p class="text-yellow-800">
                        Nous vous encourageons à consulter régulièrement cette politique. 
                        La date de dernière mise à jour est indiquée en haut de cette page. 
                        L'utilisation continue de nos services après modification vaut acceptation des nouvelles conditions.
                    </p>
                </div>
            </div>

            <!-- Section 13 -->
            <div id="section13" class="privacy-section">
                <h2 class="text-3xl font-bold text-gray-900 mb-6">13. Comment nous contacter</h2>
                
                <p class="text-gray-700 mb-6">
                    Pour toute question concernant cette politique de confidentialité ou le traitement de vos données personnelles :
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-3">
                            <i class="fas fa-building mr-2"></i>Contact général
                        </h4>
                        <p class="text-blue-800 mb-2">
                            <strong>Cours Secondaire Elites Divo</strong>
                        </p>
                        <p class="text-blue-800 mb-1">Adresse : Divo, Côte d'Ivoire</p>
                        <p class="text-blue-800 mb-1">Téléphone : +225 07 78 98 62 02</p>
                        <p class="text-blue-800 mb-1">Email : contact@cselitesdivo.ci</p>
                        <p class="text-blue-800">Horaires : Lun-Ven 8h-17h</p>
                    </div>

                    <div class="info-card">
                        <h4 class="font-semibold text-blue-900 mb-3">
                            <i class="fas fa-user-shield mr-2"></i>Délégué à la protection des données
                        </h4>
                        <p class="text-blue-800 mb-2">
                            <strong>Référent données personnelles</strong>
                        </p>
                        <p class="text-blue-800 mb-1">Email spécialisé : dpo@cselitesdivo.ci</p>
                        <p class="text-blue-800 mb-1">Téléphone direct : +225 07 78 98 62 02</p>
                        <p class="text-blue-800">Rendez-vous sur demande</p>
                    </div>
                </div>

                <div class="rights-card">
                    <h4 class="font-semibold text-green-900 mb-3">
                        <i class="fas fa-comments mr-2"></i>Types de demandes que nous traitons
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <ul class="list-disc pl-6 text-green-800 space-y-1 text-sm">
                            <li>Exercice de vos droits (accès, rectification, etc.)</li>
                            <li>Questions sur le traitement de vos données</li>
                            <li>Réclamations et préoccupations</li>
                            <li>Demandes d'information sur cette politique</li>
                        </ul>
                        <ul class="list-disc pl-6 text-green-800 space-y-1 text-sm">
                            <li>Signalement d'incidents de sécurité</li>
                            <li>Demandes de suppression de données</li>
                            <li>Questions sur les cookies</li>
                            <li>Consentement et préférences</li>
                        </ul>
                    </div>
                </div>

                <div class="info-card">
                    <h4 class="font-semibold text-blue-900 mb-2">
                        <i class="fas fa-clock mr-2"></i>Nos engagements de réponse
                    </h4>
                    <ul class="list-disc pl-6 text-blue-800 space-y-1">
                        <li><strong>Accusé de réception :</strong> Sous 48h pour toute demande</li>
                        <li><strong>Réponse complète :</strong> Maximum 1 mois (extensible à 2 mois si complexe)</li>
                        <li><strong>Demandes urgentes :</strong> Traitement prioritaire</li>
                        <li><strong>Suivi personnalisé :</strong> Un référent dédié pour chaque demande</li>
                    </ul>
                </div>
            </div>

            <!-- Footer et liens utiles -->
            <div class="mt-12 pt-8 border-t border-gray-300">
                <div class="text-center mb-8">
                    <p class="text-lg font-semibold text-gray-900 mb-4">
                        Liens utiles pour la protection de vos données
                    </p>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        <a href="conditions-utilisation.php" class="bg-blue-100 hover:bg-blue-200 p-4 rounded-lg transition-colors">
                            <i class="fas fa-file-contract text-blue-600 text-xl mb-2 block"></i>
                            <strong>Conditions d'utilisation</strong><br>
                            Règles d'usage du site
                        </a>
                        <a href="mentions-legales.php" class="bg-gray-100 hover:bg-gray-200 p-4 rounded-lg transition-colors">
                            <i class="fas fa-info-circle text-gray-600 text-xl mb-2 block"></i>
                            <strong>Mentions légales</strong><br>
                            Informations sur l'établissement
                        </a>
                        <a href="plan-site.php" class="bg-green-100 hover:bg-green-200 p-4 rounded-lg transition-colors">
                            <i class="fas fa-sitemap text-green-600 text-xl mb-2 block"></i>
                            <strong>Plan du site</strong><br>
                            Navigation et contenu
                        </a>
                    </div>
                </div>

                <div class="text-center">
                    <p class="text-sm text-gray-600 mb-2">
                        <strong>Cours Secondaire Elites Divo</strong> - Excellence et Formation
                    </p>
                    <p class="text-xs text-gray-500">
                        Politique de confidentialité mise à jour le <?php echo date('d/m/Y à H:i'); ?>
                    </p>
                    
                    <div class="mt-6 flex justify-center space-x-4">
                        <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-xs">
                            <i class="fas fa-check mr-1"></i>Conforme RGPD
                        </span>
                        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-xs">
                            <i class="fas fa-shield-alt mr-1"></i>Données sécurisées
                        </span>
                        <span class="bg-purple-100 text-purple-800 px-3 py-1 rounded-full text-xs">
                            <i class="fas fa-balance-scale mr-1"></i>Droits respectés
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Script menu mobile et fonctionnalités -->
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

        // Surlignage de la section active
        function highlightActiveSection() {
            const sections = document.querySelectorAll('.privacy-section');
            const scrollPos = window.scrollY + 100;

            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                const sectionHeight = section.offsetHeight;
                
                if (scrollPos >= sectionTop && scrollPos < sectionTop + sectionHeight) {
                    section.style.backgroundColor = '#f0f9ff';
                    section.style.borderRadius = '8px';
                    section.style.padding = '1.5rem';
                } else {
                    section.style.backgroundColor = 'transparent';
                    section.style.padding = '0 0 2rem 0';
                }
            });
        }

        window.addEventListener('scroll', highlightActiveSection);

        // Fonction d'impression
        function printPolicy() {
            window.print();
        }

        // Ajouter bouton d'impression
        document.addEventListener('DOMContentLoaded', function() {
            const content = document.querySelector('.privacy-content');
            const printButton = document.createElement('button');
            printButton.innerHTML = '<i class="fas fa-print mr-2"></i>Imprimer cette politique';
            printButton.className = 'bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors mb-6 no-print';
            printButton.onclick = printPolicy;
            content.insertBefore(printButton, content.firstChild);
        });

        // Fonction de partage (optionnel)
        function sharePolicy() {
            if (navigator.share) {
                navigator.share({
                    title: 'Politique de confidentialité - CSED',
                    text: 'Politique de confidentialité du Cours Secondaire Elites Divo',
                    url: window.location.href
                });
            } else {
                // Fallback: copier le lien
                navigator.clipboard.writeText(window.location.href);
                alert('Lien copié dans le presse-papiers');
            }
        }
    </script>

    <!-- CSS pour l'impression -->
    <style media="print">
        nav, .bg-gradient-to-r, .no-print { display: none !important; }
        body { background: white !important; color: black !important; }
        .privacy-content { max-width: none !important; margin: 0 !important; }
        .info-card, .warning-card, .rights-card { 
            background: white !important; 
            border: 1px solid #ccc !important; 
            -webkit-print-color-adjust: exact;
        }
        .data-table { border-collapse: collapse; width: 100%; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 8px; }
        a { color: #000 !important; text-decoration: underline !important; }
        .table-of-contents { page-break-after: always; }
    </style>
</body>
</html>