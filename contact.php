<?php
// Démarrage de la session
session_start();

// Configuration de base
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/security.php';

// Variables pour la page
$page = 'contact';
$pageTitle = 'Contact - Cours Secondaire Elites Divo';
$message = '';
$messageClass = '';

// Traitement du formulaire de contact
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['contact_form'])) {
    try {
        // Vérification du rate limiting
        if (!checkRateLimit('contact_form_' . $_SERVER['REMOTE_ADDR'], 3, 3600)) {
            throw new Exception("Trop de messages envoyés. Veuillez patienter une heure avant de renvoyer un message.");
        }
        
        // Récupération et validation des données
        $nom = sanitizeInput($_POST['nom'] ?? '', 'string');
        $email = sanitizeInput($_POST['email'] ?? '', 'email');
        $telephone = sanitizeInput($_POST['telephone'] ?? '', 'string');
        $sujet = sanitizeInput($_POST['sujet'] ?? '', 'string');
        $message_content = sanitizeInput($_POST['message'] ?? '', 'string');
        $type_demande = sanitizeInput($_POST['type_demande'] ?? '', 'string');
        
        // Validation des champs obligatoires
        $erreurs = [];
        
        if (empty($nom)) {
            $erreurs[] = "Le nom est obligatoire";
        }
        
        if (empty($email) || !isValidEmail($email)) {
            $erreurs[] = "Une adresse email valide est obligatoire";
        }
        
        if (empty($sujet)) {
            $erreurs[] = "Le sujet est obligatoire";
        }
        
        if (empty($message_content)) {
            $erreurs[] = "Le message est obligatoire";
        }
        
        if (strlen($message_content) < 10) {
            $erreurs[] = "Le message doit contenir au moins 10 caractères";
        }
        
        if (!in_array($type_demande, ['information', 'inscription', 'reclamation', 'partenariat', 'autre'])) {
            $erreurs[] = "Type de demande invalide";
        }
        
        // Détection de contenu malveillant
        if (detectXSS($message_content) || detectSQLInjection($message_content)) {
            logSecurityEvent('contact_form_malicious', "Contenu malveillant détecté: $email", 'warning');
            throw new Exception("Contenu non autorisé détecté dans votre message.");
        }
        
        if (!empty($erreurs)) {
            throw new Exception(implode(", ", $erreurs));
        }
        
        // Enregistrement en base de données
        $pdo = getDatabase();
        
        $stmt = $pdo->prepare("
            INSERT INTO messages_contact (nom, email, telephone, sujet, message, type_demande, ip_address, user_agent, date_creation)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $nom,
            $email,
            $telephone,
            $sujet,
            $message_content,
            $type_demande,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
        
        // Envoyer une notification email à l'administration (optionnel)
        $message_id = $pdo->lastInsertId();
        
        // Logger l'action
        logSecurityEvent('contact_form_submitted', "Message de contact soumis: ID $message_id, Email: $email", 'info');
        
        $message = "Votre message a été envoyé avec succès ! Nous vous répondrons dans les plus brefs délais.";
        $messageClass = "bg-green-100 text-green-700 border-green-300";
        
        // Réinitialiser les variables pour vider le formulaire
        $nom = $email = $telephone = $sujet = $message_content = $type_demande = '';
        
    } catch (Exception $e) {
        error_log("Erreur formulaire contact : " . $e->getMessage());
        $message = $e->getMessage();
        $messageClass = "bg-red-100 text-red-700 border-red-300";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitizeInput($pageTitle, 'string') ?></title>
    <meta name="description" content="Contactez le Cours Secondaire Elites Divo - Informations, inscriptions et renseignements. Nous sommes à votre écoute.">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    
    <!-- Schema.org pour les coordonnées -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "EducationalOrganization",
        "name": "Cours Secondaire Elites Divo",
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "Boulevard Principal",
            "addressLocality": "Divo",
            "addressRegion": "Lôh-Djiboua",
            "addressCountry": "CI"
        },
        "telephone": "+225-07-78-98-62-02",
        "email": "contact@cselitesdivo.ci",
        "url": "https://www.cselitesdivo.ci"
    }
    </script>
</head>
<body class="font-inter bg-gray-50">
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-4">Contactez-nous</h1>
                <p class="text-xl text-blue-100 max-w-3xl mx-auto">
                    Nous sommes à votre écoute pour répondre à toutes vos questions
                </p>
            </div>
        </div>
    </section>

    <!-- Messages d'alerte -->
    <?php if (!empty($message)): ?>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8">
        <div class="p-4 rounded-lg border <?= $messageClass ?>" role="alert">
            <div class="flex items-center">
                <i class="fas <?= strpos($messageClass, 'green') !== false ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mr-2"></i>
                <?= sanitizeInput($message, 'string') ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Contenu principal -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
            <!-- Informations de contact -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Nos coordonnées</h2>
                    
                    <div class="space-y-6">
                        <!-- Adresse -->
                        <div class="flex items-start">
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-map-marker-alt text-blue-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-900">Adresse</h3>
                                <p class="text-gray-600 mt-1">
                                    Boulevard Principal<br>
                                    Divo, Lôh-Djiboua<br>
                                    Côte d'Ivoire
                                </p>
                            </div>
                        </div>

                        <!-- Téléphone -->
                        <div class="flex items-start">
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-phone text-green-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-900">Téléphone</h3>
                                <p class="text-gray-600 mt-1">
                                    <a href="tel:+22507789862-02" class="hover:text-green-600 transition-colors">
                                        +225 07 78 98 62 02
                                    </a>
                                </p>
                                <p class="text-sm text-gray-500">Lun-Ven: 7h00-18h00</p>
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="flex items-start">
                            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-envelope text-purple-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-900">Email</h3>
                                <div class="text-gray-600 mt-1 space-y-1">
                                    <div>
                                        <a href="mailto:contact@cselitesdivo.ci" class="hover:text-purple-600 transition-colors">
                                            contact@cselitesdivo.ci
                                        </a>
                                        <span class="block text-sm text-gray-500">Informations générales</span>
                                    </div>
                                    <div>
                                        <a href="mailto:inscription@cselitesdivo.ci" class="hover:text-purple-600 transition-colors">
                                            inscription@cselitesdivo.ci
                                        </a>
                                        <span class="block text-sm text-gray-500">Inscriptions</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Réseaux sociaux -->
                        <div class="flex items-start">
                            <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-share-alt text-orange-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-900">Réseaux sociaux</h3>
                                <div class="flex space-x-3 mt-2">
                                    <a href="#" class="text-blue-600 hover:text-blue-700 text-xl">
                                        <i class="fab fa-facebook"></i>
                                    </a>
                                    <a href="#" class="text-pink-600 hover:text-pink-700 text-xl">
                                        <i class="fab fa-instagram"></i>
                                    </a>
                                    <a href="#" class="text-green-600 hover:text-green-700 text-xl">
                                        <i class="fab fa-whatsapp"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Horaires -->
                <div class="bg-white rounded-lg shadow-sm p-8 mt-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Horaires d'ouverture</h2>
                    
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Lundi - Vendredi</span>
                            <span class="font-semibold text-gray-900">7h00 - 18h00</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Samedi</span>
                            <span class="font-semibold text-gray-900">8h00 - 12h00</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Dimanche</span>
                            <span class="text-red-600">Fermé</span>
                        </div>
                    </div>
                    
                    <div class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-info-circle text-yellow-600 mr-2"></i>
                            <p class="text-sm text-yellow-800">
                                <strong>Période de vacances :</strong> Horaires réduits. Nous contacter avant de vous déplacer.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulaire de contact -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-sm p-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Envoyez-nous un message</h2>
                    
                    <form method="POST" action="contact.php" class="space-y-6">
                        <input type="hidden" name="contact_form" value="1">
                        
                        <!-- Type de demande -->
                        <div>
                            <label for="type_demande" class="block text-sm font-medium text-gray-700 mb-2">
                                Type de demande *
                            </label>
                            <select id="type_demande" name="type_demande" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Sélectionnez un type</option>
                                <option value="information" <?= (isset($_POST['type_demande']) && $_POST['type_demande'] === 'information') ? 'selected' : '' ?>>
                                    Demande d'information
                                </option>
                                <option value="inscription" <?= (isset($_POST['type_demande']) && $_POST['type_demande'] === 'inscription') ? 'selected' : '' ?>>
                                    Inscription / Admission
                                </option>
                                <option value="reclamation" <?= (isset($_POST['type_demande']) && $_POST['type_demande'] === 'reclamation') ? 'selected' : '' ?>>
                                    Réclamation / Problème
                                </option>
                                <option value="partenariat" <?= (isset($_POST['type_demande']) && $_POST['type_demande'] === 'partenariat') ? 'selected' : '' ?>>
                                    Partenariat / Collaboration
                                </option>
                                <option value="autre" <?= (isset($_POST['type_demande']) && $_POST['type_demande'] === 'autre') ? 'selected' : '' ?>>
                                    Autre
                                </option>
                            </select>
                        </div>

                        <!-- Informations personnelles -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="nom" class="block text-sm font-medium text-gray-700 mb-2">
                                    Nom complet *
                                </label>
                                <input type="text" id="nom" name="nom" required maxlength="100"
                                       value="<?= isset($_POST['nom']) ? sanitizeInput($_POST['nom'], 'string') : '' ?>"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Votre nom et prénom">
                            </div>
                            
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                    Adresse email *
                                </label>
                                <input type="email" id="email" name="email" required maxlength="150"
                                       value="<?= isset($_POST['email']) ? sanitizeInput($_POST['email'], 'string') : '' ?>"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="votre@email.com">
                            </div>
                        </div>

                        <div>
                            <label for="telephone" class="block text-sm font-medium text-gray-700 mb-2">
                                Numéro de téléphone
                            </label>
                            <input type="tel" id="telephone" name="telephone" maxlength="20"
                                   value="<?= isset($_POST['telephone']) ? sanitizeInput($_POST['telephone'], 'string') : '' ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="+225 XX XX XX XX XX">
                        </div>

                        <div>
                            <label for="sujet" class="block text-sm font-medium text-gray-700 mb-2">
                                Sujet *
                            </label>
                            <input type="text" id="sujet" name="sujet" required maxlength="200"
                                   value="<?= isset($_POST['sujet']) ? sanitizeInput($_POST['sujet'], 'string') : '' ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Objet de votre message">
                        </div>

                        <div>
                            <label for="message" class="block text-sm font-medium text-gray-700 mb-2">
                                Message *
                            </label>
                            <textarea id="message" name="message" rows="6" required maxlength="2000"
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 resize-vertical"
                                      placeholder="Détaillez votre demande..."><?= isset($_POST['message']) ? sanitizeInput($_POST['message'], 'string') : '' ?></textarea>
                            <p class="mt-1 text-sm text-gray-500">
                                <span id="char-count">0</span>/2000 caractères
                            </p>
                        </div>

                        <!-- Conditions -->
                        <div class="flex items-start">
                            <input type="checkbox" id="conditions" name="conditions" required
                                   class="mt-1 h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="conditions" class="ml-2 text-sm text-gray-600">
                                J'accepte que mes données personnelles soient utilisées pour répondre à ma demande. 
                                <a href="politique-confidentialite.php" class="text-blue-600 hover:text-blue-700">
                                    Voir notre politique de confidentialité
                                </a>
                            </label>
                        </div>

                        <!-- Bouton d'envoi -->
                        <div>
                            <button type="submit" id="submit-btn"
                                    class="w-full bg-blue-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                <span id="submit-text">
                                    <i class="fas fa-paper-plane mr-2"></i>Envoyer le message
                                </span>
                                <span id="submit-loading" class="hidden">
                                    <i class="fas fa-spinner fa-spin mr-2"></i>Envoi en cours...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- FAQ rapide -->
                <div class="bg-white rounded-lg shadow-sm p-8 mt-8">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">Questions fréquentes</h3>
                    
                    <div class="space-y-4">
                        <div class="border-b border-gray-200 pb-4">
                            <button class="faq-toggle w-full text-left flex items-center justify-between py-2 text-gray-900 font-medium focus:outline-none">
                                <span>Comment procéder à une inscription ?</span>
                                <i class="fas fa-chevron-down transform transition-transform"></i>
                            </button>
                            <div class="faq-content hidden mt-2 text-gray-600">
                                <p>Les inscriptions se font en ligne ou directement à l'établissement. Vous devez fournir les documents requis et effectuer le paiement des frais d'inscription. Contactez-nous pour plus de détails.</p>
                            </div>
                        </div>

                        <div class="border-b border-gray-200 pb-4">
                            <button class="faq-toggle w-full text-left flex items-center justify-between py-2 text-gray-900 font-medium focus:outline-none">
                                <span>Quels sont les tarifs de scolarité ?</span>
                                <i class="fas fa-chevron-down transform transition-transform"></i>
                            </button>
                            <div class="faq-content hidden mt-2 text-gray-600">
                                <p>Les tarifs varient selon le niveau et les options choisies. Nous proposons des facilités de paiement. Contactez-nous pour obtenir le détail des tarifs de l'année en cours.</p>
                            </div>
                        </div>

                        <div class="border-b border-gray-200 pb-4">
                            <button class="faq-toggle w-full text-left flex items-center justify-between py-2 text-gray-900 font-medium focus:outline-none">
                                <span>Comment contacter un enseignant ?</span>
                                <i class="fas fa-chevron-down transform transition-transform"></i>
                            </button>
                            <div class="faq-content hidden mt-2 text-gray-600">
                                <p>Vous pouvez contacter les enseignants via l'espace parents en ligne, par email ou en prenant rendez-vous auprès de l'administration. Les coordonnées sont disponibles dans l'espace numérique.</p>
                            </div>
                        </div>

                        <div>
                            <button class="faq-toggle w-full text-left flex items-center justify-between py-2 text-gray-900 font-medium focus:outline-none">
                                <span>Quels sont les services proposés ?</span>
                                <i class="fas fa-chevron-down transform transition-transform"></i>
                            </button>
                            <div class="faq-content hidden mt-2 text-gray-600">
                                <p>Nous proposons la restauration scolaire, le transport, l'internat, de nombreux clubs et activités, ainsi qu'un accompagnement personnalisé pour chaque élève.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Carte et localisation -->
        <section class="mt-16">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Nous trouver</h2>
                <p class="text-lg text-gray-600">
                    Notre établissement est situé au cœur de Divo, facilement accessible
                </p>
            </div>

            <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                <!-- Placeholder pour la carte - remplacer par une vraie carte -->
                <div class="h-96 bg-gray-200 flex items-center justify-center relative">
                    <div class="text-center">
                        <i class="fas fa-map-marked-alt text-6xl text-gray-400 mb-4"></i>
                        <h3 class="text-xl font-semibold text-gray-600 mb-2">Carte interactive</h3>
                        <p class="text-gray-500">
                            Boulevard Principal, Divo<br>
                            Lôh-Djiboua, Côte d'Ivoire
                        </p>
                        <button class="mt-4 bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            Voir sur Google Maps
                        </button>
                    </div>
                </div>
                
                <!-- Informations de transport -->
                <div class="p-6 bg-gray-50">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Comment venir ?</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="flex items-start">
                            <i class="fas fa-car text-blue-600 text-xl mr-3 mt-1"></i>
                            <div>
                                <h4 class="font-semibold text-gray-900">En voiture</h4>
                                <p class="text-sm text-gray-600">Parking gratuit disponible</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-bus text-green-600 text-xl mr-3 mt-1"></i>
                            <div>
                                <h4 class="font-semibold text-gray-900">Transport public</h4>
                                <p class="text-sm text-gray-600">Arrêt de bus à 100m</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-walking text-orange-600 text-xl mr-3 mt-1"></i>
                            <div>
                                <h4 class="font-semibold text-gray-900">À pied</h4>
                                <p class="text-sm text-gray-600">Centre-ville accessible</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Compteur de caractères pour le message
            const messageTextarea = document.getElementById('message');
            const charCount = document.getElementById('char-count');
            
            function updateCharCount() {
                const count = messageTextarea.value.length;
                charCount.textContent = count;
                
                if (count > 1800) {
                    charCount.className = 'text-red-600 font-semibold';
                } else if (count > 1500) {
                    charCount.className = 'text-orange-600';
                } else {
                    charCount.className = '';
                }
            }
            
            messageTextarea.addEventListener('input', updateCharCount);
            updateCharCount(); // Initialisation

            // Gestion du formulaire
            const form = document.querySelector('form');
            const submitBtn = document.getElementById('submit-btn');
            const submitText = document.getElementById('submit-text');
            const submitLoading = document.getElementById('submit-loading');

            form.addEventListener('submit', function() {
                submitBtn.disabled = true;
                submitText.classList.add('hidden');
                submitLoading.classList.remove('hidden');
                
                // Réactiver après 5 secondes en cas d'erreur
                setTimeout(() => {
                    submitBtn.disabled = false;
                    submitText.classList.remove('hidden');
                    submitLoading.classList.add('hidden');
                }, 5000);
            });

            // FAQ Toggle
            document.querySelectorAll('.faq-toggle').forEach(toggle => {
                toggle.addEventListener('click', function() {
                    const content = this.nextElementSibling;
                    const icon = this.querySelector('i');
                    
                    if (content.classList.contains('hidden')) {
                        content.classList.remove('hidden');
                        icon.style.transform = 'rotate(180deg)';
                    } else {
                        content.classList.add('hidden');
                        icon.style.transform = 'rotate(0deg)';
                    }
                });
            });

            // Validation de téléphone ivoirien
            const phoneInput = document.getElementById('telephone');
            phoneInput.addEventListener('input', function() {
                let value = this.value.replace(/\D/g, '');
                
                if (value.startsWith('225')) {
                    value = '+' + value;
                } else if (value.length === 10) {
                    value = '+225' + value;
                }
                
                // Format: +225 XX XX XX XX XX
                if (value.startsWith('+225') && value.length > 4) {
                    value = value.replace(/(\+225)(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/, '$1 $2 $3 $4 $5 $6');
                }
                
                this.value = value;
            });

            // Auto-hide des messages après 5 secondes
            const alertMessage = document.querySelector('[role="alert"]');
            if (alertMessage && alertMessage.classList.contains('bg-green-100')) {
                setTimeout(() => {
                    alertMessage.style.opacity = '0';
                    alertMessage.style.transform = 'translateY(-20px)';
                    setTimeout(() => alertMessage.remove(), 300);
                }, 5000);
            }
        });
    </script>
</body>
</html>