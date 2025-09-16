<?php
// =====================================
// includes/footer.php
// Footer amélioré avec toutes les fonctionnalités
// =====================================

// Récupération des informations de contact depuis la base de données
$infos_contact = [
    'adresse' => 'Quartier Commerce, Divo, Côte d\'Ivoire',
    'telephone' => '+225 07 78 98 62 02 ',
    'email' => 'contact@cselitesdivo.ci',
    'site_web' => 'www.cselitesdivo.ci'
];

$reseaux_sociaux = [
    'facebook' => 'https://www.facebook.com/cselitesdivo',
    'instagram' => 'https://www.instagram.com/cselitesdivo',
    'twitter' => 'https://www.twitter.com/cselitesdivo',
    'youtube' => 'https://www.youtube.com/cselitesdivo'
];

// Récupération des dernières actualités pour le footer
if (isset($pdo)) {
    try {
        $stmt = $pdo->prepare("
            SELECT id, titre, date_publication 
            FROM articles 
            WHERE statut = 'publie' 
            ORDER BY date_publication DESC 
            LIMIT 3
        ");
        $stmt->execute();
        $actualites_footer = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $actualites_footer = [];
    }
} else {
    $actualites_footer = [];
}
?>

<!-- Footer -->
<footer class="bg-gray-900 text-white">
    <!-- Section principale du footer -->
    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- Informations de l'établissement -->
                <div class="lg:col-span-1">
                    <div class="flex items-center mb-6">
                        <img src="assets/images/logo.png" alt="Logo CSED" class="h-12 w-12 mr-3 rounded-full object-cover">
                        <div>
                            <h3 class="text-lg font-bold leading-tight">Cours Secondaire</h3>
                            <span class="text-yellow-400 text-sm font-semibold">Elites Divo</span>
                        </div>
                    </div>
                    <p class="text-gray-400 mb-6 leading-relaxed">
                        Excellence académique, valeurs humaines et épanouissement personnel pour tous nos élèves. 
                        Nous formons les leaders de demain avec passion et détermination.
                    </p>
                    
                    <!-- Réseaux sociaux -->
                    <div class="flex space-x-4">
                        <a href="<?= $reseaux_sociaux['facebook'] ?>" target="_blank" rel="noopener noreferrer" 
                           class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center hover:bg-blue-700 transition-all duration-200 transform hover:scale-110">
                            <i class="fab fa-facebook-f text-sm"></i>
                        </a>
                        <a href="<?= $reseaux_sociaux['instagram'] ?>" target="_blank" rel="noopener noreferrer"
                           class="w-10 h-10 bg-gradient-to-r from-purple-600 to-pink-600 rounded-full flex items-center justify-center hover:from-purple-700 hover:to-pink-700 transition-all duration-200 transform hover:scale-110">
                            <i class="fab fa-instagram text-sm"></i>
                        </a>
                        <a href="<?= $reseaux_sociaux['twitter'] ?>" target="_blank" rel="noopener noreferrer"
                           class="w-10 h-10 bg-blue-400 rounded-full flex items-center justify-center hover:bg-blue-500 transition-all duration-200 transform hover:scale-110">
                            <i class="fab fa-twitter text-sm"></i>
                        </a>
                        <a href="<?= $reseaux_sociaux['youtube'] ?>" target="_blank" rel="noopener noreferrer"
                           class="w-10 h-10 bg-red-600 rounded-full flex items-center justify-center hover:bg-red-700 transition-all duration-200 transform hover:scale-110">
                            <i class="fab fa-youtube text-sm"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Navigation rapide -->
                <div>
                    <h4 class="text-lg font-semibold mb-6 text-white">Navigation</h4>
                    <ul class="space-y-3">
                        <li>
                            <a href="index.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Accueil
                            </a>
                        </li>
                        <li>
                            <a href="apropos.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                À propos
                            </a>
                        </li>
                        <li>
                            <a href="admissions.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Admissions
                            </a>
                        </li>
                        <li>
                            <a href="vie-scolaire.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Vie scolaire
                            </a>
                        </li>
                        <li>
                            <a href="actualites.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Actualités
                            </a>
                        </li>
                        <li>
                            <a href="contact.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Contact
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Services et espaces -->
                <div>
                    <h4 class="text-lg font-semibold mb-6 text-white">Nos Services</h4>
                    <ul class="space-y-3">
                        <li>
                            <a href="espace-eleves.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Espace élèves
                            </a>
                        </li>
                        <li>
                            <a href="espace-parents.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Espace parents
                            </a>
                        </li>
                        <li>
                            <a href="espace-enseignants.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Espace enseignants
                            </a>
                        </li>
                        <li>
                            <a href="paiements-en-ligne.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Paiements en ligne
                            </a>
                        </li>
                        <li>
                            <a href="bibliotheque-numerique.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Bibliothèque numérique
                            </a>
                        </li>
                        <li>
                            <a href="orientation.php" class="text-gray-400 hover:text-white transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Orientation scolaire
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Contact et actualités récentes -->
                <div>
                    <h4 class="text-lg font-semibold mb-6 text-white">Contact & Infos</h4>
                    
                    <!-- Informations de contact -->
                    <div class="space-y-4 mb-6">
                        <div class="flex items-start text-gray-400">
                            <i class="fas fa-map-marker-alt mt-1 mr-3 text-yellow-400 flex-shrink-0"></i>
                            <span class="text-sm"><?= securiser($infos_contact['adresse']) ?></span>
                        </div>
                        <div class="flex items-center text-gray-400">
                            <i class="fas fa-phone mr-3 text-green-400 flex-shrink-0"></i>
                            <a href="tel:<?= str_replace(' ', '', $infos_contact['telephone']) ?>" 
                               class="text-sm hover:text-white transition-colors duration-200">
                                <?= securiser($infos_contact['telephone']) ?>
                            </a>
                        </div>
                        <div class="flex items-center text-gray-400">
                            <i class="fas fa-envelope mr-3 text-blue-400 flex-shrink-0"></i>
                            <a href="mailto:<?= $infos_contact['email'] ?>" 
                               class="text-sm hover:text-white transition-colors duration-200">
                                <?= securiser($infos_contact['email']) ?>
                            </a>
                        </div>
                        <div class="flex items-center text-gray-400">
                            <i class="fas fa-globe mr-3 text-purple-400 flex-shrink-0"></i>
                            <span class="text-sm"><?= securiser($infos_contact['site_web']) ?></span>
                        </div>
                    </div>
                    
                    <!-- Actualités récentes -->
                    <?php if (!empty($actualites_footer)): ?>
                    <div>
                        <h5 class="text-sm font-semibold mb-3 text-yellow-400">Dernières actualités</h5>
                        <ul class="space-y-2">
                            <?php foreach ($actualites_footer as $actualite): ?>
                            <li>
                                <a href="article.php?id=<?= $actualite['id'] ?>" 
                                   class="text-xs text-gray-400 hover:text-white transition-colors duration-200 block">
                                    <span class="line-clamp-2"><?= securiser(tronquerTexte($actualite['titre'], 50)) ?></span>
                                    <span class="text-gray-500 mt-1 block"><?= formatDate($actualite['date_publication'], 'd M Y') ?></span>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Newsletter -->
    <div class="bg-gray-800 py-8">
        <div class="max-w-7xl mx-auto px-4">
            <div class="md:flex md:items-center md:justify-between">
                <div class="md:w-1/2 mb-6 md:mb-0">
                    <h4 class="text-lg font-semibold mb-2">Restez informé</h4>
                    <p class="text-gray-400 text-sm">
                        Abonnez-vous à notre newsletter pour recevoir les dernières actualités et événements de l'établissement.
                    </p>
                </div>
                <div class="md:w-1/2 md:pl-8">
                    <form id="newsletter-form" class="flex flex-col sm:flex-row gap-3">
                        <input type="email" id="newsletter-email" placeholder="Votre adresse email" 
                               class="flex-1 px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <button type="submit" 
                                class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors duration-200 flex items-center justify-center whitespace-nowrap">
                            <i class="fas fa-paper-plane mr-2"></i>S'abonner
                        </button>
                    </form>
                    <p id="newsletter-message" class="text-sm mt-2 hidden"></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Barre de copyright -->
    <div class="bg-gray-950 py-4">
        <div class="max-w-7xl mx-auto px-4">
            <div class="md:flex md:items-center md:justify-between">
                <div class="text-center md:text-left">
                    <p class="text-gray-400 text-sm">
                        &copy; <?= date('Y') ?> Cours Secondaire Elites Divo. Tous droits réservés.
                    </p>
                </div>
                <div class="mt-4 md:mt-0 flex justify-center md:justify-end space-x-6">
                    <a href="mentions-legales.php" class="text-gray-400 hover:text-white text-xs transition-colors duration-200">
                        Mentions légales
                    </a>
                    <a href="politique-confidentialite.php" class="text-gray-400 hover:text-white text-xs transition-colors duration-200">
                        Politique de confidentialité
                    </a>
                    <a href="conditions-utilisation.php" class="text-gray-400 hover:text-white text-xs transition-colors duration-200">
                        Conditions d'utilisation
                    </a>
                    <a href="plan-site.php" class="text-gray-400 hover:text-white text-xs transition-colors duration-200">
                        Plan du site
                    </a>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- Bouton retour en haut -->
<button id="back-to-top" 
        class="fixed bottom-6 right-6 bg-blue-600 text-white w-12 h-12 rounded-full shadow-lg hover:bg-blue-700 transition-all duration-200 transform hover:scale-110 opacity-0 invisible z-40">
    <i class="fas fa-chevron-up"></i>
</button>

<!-- Modal de contact rapide -->
<div id="contact-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg max-w-md w-full p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Contact rapide</h3>
                <button id="close-contact-modal" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="contact-form">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nom complet</label>
                        <input type="text" name="nom" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sujet</label>
                        <select name="sujet" required 
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Choisir un sujet</option>
                            <option value="inscription">Inscription</option>
                            <option value="information">Demande d'information</option>
                            <option value="rendez-vous">Prise de rendez-vous</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                        <textarea name="message" rows="4" required 
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                </div>
                <div class="mt-6 flex space-x-3">
                    <button type="button" id="cancel-contact" 
                            class="flex-1 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        Annuler
                    </button>
                    <button type="submit" 
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        Envoyer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Scripts du footer
document.addEventListener('DOMContentLoaded', function() {
    // Bouton retour en haut
    const backToTopBtn = document.getElementById('back-to-top');
    
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            backToTopBtn.classList.remove('opacity-0', 'invisible');
            backToTopBtn.classList.add('opacity-100', 'visible');
        } else {
            backToTopBtn.classList.add('opacity-0', 'invisible');
            backToTopBtn.classList.remove('opacity-100', 'visible');
        }
    });
    
    backToTopBtn.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
    
    // Newsletter
    const newsletterForm = document.getElementById('newsletter-form');
    const newsletterMessage = document.getElementById('newsletter-message');
    
    newsletterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const email = document.getElementById('newsletter-email').value;
        
        // Simulation d'envoi (remplacer par un appel AJAX réel)
        newsletterMessage.textContent = 'Inscription en cours...';
        newsletterMessage.className = 'text-sm mt-2 text-yellow-400';
        newsletterMessage.classList.remove('hidden');
        
        setTimeout(() => {
            fetch('api/newsletter.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email: email })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    newsletterMessage.textContent = 'Merci ! Vous êtes maintenant abonné à notre newsletter.';
                    newsletterMessage.className = 'text-sm mt-2 text-green-400';
                    document.getElementById('newsletter-email').value = '';
                } else {
                    newsletterMessage.textContent = data.message || 'Une erreur est survenue.';
                    newsletterMessage.className = 'text-sm mt-2 text-red-400';
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                newsletterMessage.textContent = 'Une erreur est survenue. Veuillez réessayer.';
                newsletterMessage.className = 'text-sm mt-2 text-red-400';
            });
        }, 1000);
    });
    
    // Modal de contact rapide
    const contactModal = document.getElementById('contact-modal');
    const closeContactModal = document.getElementById('close-contact-modal');
    const cancelContact = document.getElementById('cancel-contact');
    const contactForm = document.getElementById('contact-form');
    
    // Ouvrir le modal (peut être appelé depuis d'autres pages)
    window.ouvrirContactModal = function() {
        contactModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    };
    
    // Fermer le modal
    function fermerContactModal() {
        contactModal.classList.add('hidden');
        document.body.style.overflow = 'auto';
        contactForm.reset();
    }
    
    closeContactModal.addEventListener('click', fermerContactModal);
    cancelContact.addEventListener('click', fermerContactModal);
    
    // Fermer en cliquant à l'extérieur
    contactModal.addEventListener('click', function(e) {
        if (e.target === contactModal) {
            fermerContactModal();
        }
    });
    
    // Soumettre le formulaire de contact
    contactForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(contactForm);
        const data = Object.fromEntries(formData);
        
        // Désactiver le bouton pendant l'envoi
        const submitBtn = contactForm.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Envoi...';
        
        fetch('api/contact-rapide.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Votre message a été envoyé avec succès ! Nous vous répondrons dans les plus brefs délais.');
                fermerContactModal();
            } else {
                alert('Erreur lors de l\'envoi : ' + (data.message || 'Veuillez réessayer.'));
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Une erreur est survenue. Veuillez réessayer ou nous contacter directement.');
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        });
    });
    
    // Animation au scroll pour les éléments du footer
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-fade-in-up');
            }
        });
    }, observerOptions);
    
    // Observer les éléments du footer
    document.querySelectorAll('footer > div > div > div > div').forEach(el => {
        observer.observe(el);
    });
});

// Styles CSS pour les animations
const footerStyles = document.createElement('style');
footerStyles.textContent = `
    .animate-fade-in-up {
        animation: fadeInUp 0.6s ease-out forwards;
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    /* Smooth transitions pour les liens */
    footer a {
        transition: all 0.2s ease-in-out;
    }
    
    /* Hover effects pour les réseaux sociaux */
    footer .w-10.h-10 {
        transition: all 0.2s ease-in-out;
    }
    
    /* Animation du bouton retour en haut */
    #back-to-top {
        transition: all 0.3s ease-in-out;
    }
    
    /* Animation du modal */
    #contact-modal {
        backdrop-filter: blur(4px);
    }
    
    #contact-modal > div > div {
        animation: modalSlideIn 0.3s ease-out;
    }
    
    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: translateY(-20px) scale(0.95);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
`;
document.head.appendChild(footerStyles);
</script>