<?php
// =====================================
// api/notifications.php
// API pour récupérer les notifications
// =====================================

header('Content-Type: application/json');
session_start();

require_once '../config/database.php';
require_once '../includes/functions.php';

// Vérifier que l'utilisateur est connecté
if (!estConnecte()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, titre, message, type, date_creation, lu 
        FROM notifications 
        WHERE user_id = ? 
        ORDER BY date_creation DESC 
        LIMIT 10
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les dates
    foreach ($notifications as &$notification) {
        $notification['date'] = formatDate($notification['date_creation'], 'd M à H:i');
        $notification['lu'] = (bool) $notification['lu'];
    }
    
    echo json_encode($notifications);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur']);
}

?>

<?php
// =====================================
// api/marquer-notification-lue.php
// API pour marquer une notification comme lue
// =====================================

header('Content-Type: application/json');
session_start();

require_once '../config/database.php';
require_once '../includes/functions.php';

if (!estConnecte()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID manquant']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET lu = 1, date_lecture = NOW() 
        WHERE id = ? AND user_id = ?
    ");
    $result = $stmt->execute([$input['id'], $_SESSION['user_id']]);
    
    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Notification non trouvée']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur']);
}

?>

<?php
// =====================================
// api/check-notifications.php
// API pour vérifier le nombre de notifications non lues
// =====================================

header('Content-Type: application/json');
session_start();

require_once '../config/database.php';
require_once '../includes/functions.php';

if (!estConnecte()) {
    echo json_encode(['count' => 0]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $count = $stmt->fetchColumn();
    
    echo json_encode(['count' => (int) $count]);
    
} catch (PDOException $e) {
    echo json_encode(['count' => 0]);
}

?>

<?php
// =====================================
// api/newsletter.php
// API pour l'inscription à la newsletter
// =====================================

header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../includes/functions.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['email']) || !validerEmail($input['email'])) {
    echo json_encode(['success' => false, 'message' => 'Email invalide']);
    exit;
}

$email = strtolower(trim($input['email']));

try {
    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id FROM newsletter WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'Cet email est déjà abonné']);
        exit;
    }
    
    // Ajouter l'email à la newsletter
    $stmt = $pdo->prepare("
        INSERT INTO newsletter (email, date_inscription, statut, ip_address) 
        VALUES (?, NOW(), 'actif', ?)
    ");
    $stmt->execute([$email, $_SERVER['REMOTE_ADDR'] ?? '']);
    
    // Envoyer un email de confirmation (optionnel)
    $sujet = "Bienvenue dans notre newsletter - CSED";
    $message = "
        <h2>Bienvenue !</h2>
        <p>Merci de vous être abonné à la newsletter du Cours Secondaire Elites Divo.</p>
        <p>Vous recevrez désormais toutes nos actualités et informations importantes.</p>
        <p>Cordialement,<br>L'équipe CSED</p>
    ";
    
    envoyerEmail($email, $sujet, $message);
    
    echo json_encode(['success' => true, 'message' => 'Inscription réussie']);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'inscription']);
}

?>

<?php
// =====================================
// api/contact-rapide.php
// API pour le formulaire de contact rapide
// =====================================

header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../includes/functions.php';

$input = json_decode(file_get_contents('php://input'), true);

// Validation des données
$erreurs = [];

if (empty($input['nom'])) {
    $erreurs[] = 'Le nom est requis';
}

if (empty($input['email']) || !validerEmail($input['email'])) {
    $erreurs[] = 'Email invalide';
}

if (empty($input['sujet'])) {
    $erreurs[] = 'Le sujet est requis';
}

if (empty($input['message'])) {
    $erreurs[] = 'Le message est requis';
}

if (!empty($erreurs)) {
    echo json_encode(['success' => false, 'message' => implode(', ', $erreurs)]);
    exit;
}

// Nettoyer les données
$donnees = nettoyerDonnees($input);

try {
    // Enregistrer le message en base
    $stmt = $pdo->prepare("
        INSERT INTO messages_contact (nom, email, sujet, message, date_envoi, ip_address, statut) 
        VALUES (?, ?, ?, ?, NOW(), ?, 'nouveau')
    ");
    $stmt->execute([
        $donnees['nom'],
        $donnees['email'],
        $donnees['sujet'],
        $donnees['message'],
        $_SERVER['REMOTE_ADDR'] ?? ''
    ]);
    
    // Envoyer une notification à l'administration
    $sujet_admin = "Nouveau message de contact - CSED";
    $message_admin = "
        <h3>Nouveau message de contact</h3>
        <p><strong>De :</strong> {$donnees['nom']} ({$donnees['email']})</p>
        <p><strong>Sujet :</strong> {$donnees['sujet']}</p>
        <p><strong>Message :</strong></p>
        <p>{$donnees['message']}</p>
        <p><strong>Date :</strong> " . date('d/m/Y à H:i') . "</p>
    ";
    
    envoyerEmail('admin@cselitesdivo.ci', $sujet_admin, $message_admin, $donnees['email']);
    
    // Envoyer une confirmation à l'expéditeur
    $sujet_confirmation = "Confirmation de réception - CSED";
    $message_confirmation = "
        <h2>Merci pour votre message</h2>
        <p>Bonjour {$donnees['nom']},</p>
        <p>Nous avons bien reçu votre message concernant : <strong>{$donnees['sujet']}</strong></p>
        <p>Notre équipe vous répondra dans les plus brefs délais.</p>
        <p>Cordialement,<br>L'équipe du Cours Secondaire Elites Divo</p>
    ";
    
    envoyerEmail($donnees['email'], $sujet_confirmation, $message_confirmation);
    
    echo json_encode(['success' => true, 'message' => 'Message envoyé avec succès']);
    
} catch (PDOException $e) {
    error_log("Erreur contact rapide : " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'envoi']);
}

?>

<?php
// =====================================
// assets/js/main.js
// JavaScript principal du site
// =====================================

// Fonction utilitaires globales
window.CSED = {
    // Configuration
    config: {
        apiUrl: 'api/',
        timeout: 30000
    },
    
    // Utilitaires
    utils: {
        // Faire un appel AJAX
        ajax: function(url, options = {}) {
            const defaultOptions = {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                },
                timeout: this.config.timeout
            };
            
            const finalOptions = {...defaultOptions, ...options};
            
            return fetch(url, finalOptions)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .catch(error => {
                    console.error('Erreur AJAX:', error);
                    throw error;
                });
        },
        
        // Afficher une notification toast
        showToast: function(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `fixed top-20 right-4 z-50 max-w-sm bg-${type === 'success' ? 'green' : type === 'error' ? 'red' : type === 'warning' ? 'yellow' : 'blue'}-100 border border-${type === 'success' ? 'green' : type === 'error' ? 'red' : type === 'warning' ? 'yellow' : 'blue'}-400 text-${type === 'success' ? 'green' : type === 'error' ? 'red' : type === 'warning' ? 'yellow' : 'blue'}-700 px-4 py-3 rounded shadow-lg transform transition-all duration-300 translate-x-full`;
            
            toast.innerHTML = `
                <div class="flex items-center">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'} mr-2"></i>
                    <span class="flex-1">${message}</span>
                    <button class="ml-2 text-gray-500 hover:text-gray-700" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            document.body.appendChild(toast);
            
            // Animation d'entrée
            setTimeout(() => {
                toast.classList.remove('translate-x-full');
            }, 100);
            
            // Auto-suppression
            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => toast.remove(), 300);
            }, 5000);
        },
        
        // Formater une date
        formatDate: function(dateString, format = 'dd/mm/yyyy') {
            const date = new Date(dateString);
            const day = String(date.getDate()).padStart(2, '0');
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const year = date.getFullYear();
            
            switch(format) {
                case 'dd/mm/yyyy':
                    return `${day}/${month}/${year}`;
                case 'dd/mm/yy':
                    return `${day}/${month}/${String(year).substr(-2)}`;
                case 'yyyy-mm-dd':
                    return `${year}-${month}-${day}`;
                default:
                    return date.toLocaleDateString('fr-FR');
            }
        },
        
        // Valider un email
        validateEmail: function(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        },
        
        // Valider un téléphone
        validatePhone: function(phone) {
            const re = /^(\+225\s?)?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}$/;
            return re.test(phone);
        },
        
        // Débounce pour optimiser les appels
        debounce: function(func, wait) {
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
    },
    
    // Modules
    modules: {
        // Module de navigation
        navigation: {
            init: function() {
                this.setupMobileMenu();
                this.setupDropdowns();
                this.setupStickyHeader();
            },
            
            setupMobileMenu: function() {
                // Déjà implémenté dans le header
            },
            
            setupDropdowns: function() {
                // Gestion des dropdowns avec clavier
                document.querySelectorAll('[data-dropdown]').forEach(dropdown => {
                    const trigger = dropdown.querySelector('[data-dropdown-trigger]');
                    const menu = dropdown.querySelector('[data-dropdown-menu]');
                    
                    if (trigger && menu) {
                        trigger.addEventListener('keydown', (e) => {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                menu.classList.toggle('hidden');
                            }
                        });
                    }
                });
            },
            
            setupStickyHeader: function() {
                const header = document.querySelector('nav');
                if (!header) return;
                
                let lastScrollY = window.scrollY;
                
                window.addEventListener('scroll', () => {
                    const currentScrollY = window.scrollY;
                    
                    if (currentScrollY > 100) {
                        header.classList.add('shadow-lg');
                    } else {
                        header.classList.remove('shadow-lg');
                    }
                    
                    lastScrollY = currentScrollY;
                });
            }
        },
        
        // Module de chargement
        loader: {
            show: function(target = 'body') {
                const loader = document.createElement('div');
                loader.id = 'csed-loader';
                loader.className = 'fixed inset-0 bg-white bg-opacity-90 flex items-center justify-center z-50';
                loader.innerHTML = `
                    <div class="text-center">
                        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
                        <p class="text-gray-600">Chargement...</p>
                    </div>
                `;
                document.body.appendChild(loader);
            },
            
            hide: function() {
                const loader = document.getElementById('csed-loader');
                if (loader) {
                    loader.remove();
                }
            }
        },
        
        // Module de formulaires
        forms: {
            init: function() {
                this.setupValidation();
                this.setupSubmission();
            },
            
            setupValidation: function() {
                document.querySelectorAll('form[data-validate]').forEach(form => {
                    form.addEventListener('submit', (e) => {
                        if (!this.validateForm(form)) {
                            e.preventDefault();
                        }
                    });
                });
            },
            
            validateForm: function(form) {
                let isValid = true;
                const fields = form.querySelectorAll('[required]');
                
                fields.forEach(field => {
                    if (!this.validateField(field)) {
                        isValid = false;
                    }
                });
                
                return isValid;
            },
            
            validateField: function(field) {
                const value = field.value.trim();
                let isValid = true;
                let message = '';
                
                // Validation requis
                if (field.hasAttribute('required') && !value) {
                    isValid = false;
                    message = 'Ce champ est requis';
                }
                
                // Validation email
                if (field.type === 'email' && value && !CSED.utils.validateEmail(value)) {
                    isValid = false;
                    message = 'Email invalide';
                }
                
                // Validation téléphone
                if (field.type === 'tel' && value && !CSED.utils.validatePhone(value)) {
                    isValid = false;
                    message = 'Numéro de téléphone invalide';
                }
                
                this.showFieldError(field, isValid ? '' : message);
                return isValid;
            },
            
            showFieldError: function(field, message) {
                // Supprimer l'ancien message d'erreur
                const existingError = field.parentNode.querySelector('.field-error');
                if (existingError) {
                    existingError.remove();
                }
                
                if (message) {
                    field.classList.add('border-red-500');
                    const errorDiv = document.createElement('div');
                    errorDiv.className = 'field-error text-red-500 text-sm mt-1';
                    errorDiv.textContent = message;
                    field.parentNode.appendChild(errorDiv);
                } else {
                    field.classList.remove('border-red-500');
                    field.classList.add('border-green-500');
                }
            },
            
            setupSubmission: function() {
                // Gestion des soumissions AJAX
                document.querySelectorAll('form[data-ajax]').forEach(form => {
                    form.addEventListener('submit', (e) => {
                        e.preventDefault();
                        this.submitForm(form);
                    });
                });
            },
            
            submitForm: function(form) {
                const url = form.action || form.dataset.action;
                const method = form.method || 'POST';
                const formData = new FormData(form);
                const data = Object.fromEntries(formData);
                
                CSED.modules.loader.show();
                
                CSED.utils.ajax(url, {
                    method: method,
                    body: JSON.stringify(data)
                })
                .then(response => {
                    if (response.success) {
                        CSED.utils.showToast(response.message || 'Succès', 'success');
                        form.reset();
                    } else {
                        CSED.utils.showToast(response.message || 'Erreur', 'error');
                    }
                })
                .catch(error => {
                    CSED.utils.showToast('Erreur de connexion', 'error');
                })
                .finally(() => {
                    CSED.modules.loader.hide();
                });
            }
        }
    },
    
    // Initialisation
    init: function() {
        // Initialiser tous les modules
        Object.values(this.modules).forEach(module => {
            if (typeof module.init === 'function') {
                module.init();
            }
        });
        
        // Événements globaux
        this.setupGlobalEvents();
    },
    
    setupGlobalEvents: function() {
        // Gestion du mode sombre (futur)
        // Protection contre le clic droit (optionnel)
        // Analytics (optionnel)
    }
};

// Auto-initialisation
document.addEventListener('DOMContentLoaded', function() {
    CSED.init();
});

// Export pour utilisation dans d'autres scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = CSED;
}