/**
 * JavaScript pour l'interface d'administration
 * Gestion des actions AJAX, notifications et interactions
 */

class AdminManager {
    constructor() {
        this.initializeComponents();
        this.setupEventListeners();
    }

    initializeComponents() {
        // Configuration des notifications
        this.notificationContainer = this.createNotificationContainer();
        
        // Configuration du drag & drop pour les photos
        this.initializeDragAndDrop();
        
        // Configuration du drag & drop pour l'upload
        this.initializeFileUpload();

        // Configuration des tooltips
        this.initializeTooltips();
        
        // Configuration de la recherche en temps réel
        this.setupLiveSearch();

        // Initialisation du mode sombre
        this.setupDarkMode();

        // Initialisation de la prévisualisation des images
        this.setupImagePreview();
        
        // Initialisation de la validation des formulaires
        this.setupFormValidation();
    }

    createNotificationContainer() {
        const container = document.createElement('div');
        container.id = 'notification-container';
        container.className = 'fixed top-4 right-4 z-50 space-y-2';
        document.body.appendChild(container);
        return container;
    }

    setupEventListeners() {
        // Actions rapides
        document.addEventListener('click', (e) => {
            // Toggle status buttons
            if (e.target.matches('[data-toggle-status]')) {
                this.handleToggleStatus(e.target);
            }
            
            // Set cover buttons
            if (e.target.matches('[data-set-cover]')) {
                this.handleSetCover(e.target);
            }
            
            // Quick delete buttons
            if (e.target.matches('[data-quick-delete]')) {
                this.handleQuickDelete(e.target);
            }
        });

        // Sauvegarde automatique des brouillons
        this.setupAutoSave();

        // Raccourcis clavier
        this.setupKeyboardShortcuts();
    }

    

    // Gestion des notifications

    showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `
            notification px-6 py-4 rounded-lg shadow-lg text-white transform transition-all duration-300 translate-x-full
            ${type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500'}
        `;
        
        notification.innerHTML = `
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-triangle' : 'fa-info-circle'} mr-2"></i>
                    <span>${message}</span>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-white/80 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        this.notificationContainer.appendChild(notification);
        
        // Animation d'entrée
        setTimeout(() => {
            notification.classList.remove('translate-x-full');
        }, 100);
        
        // Suppression automatique après 5 secondes
        setTimeout(() => {
            if (notification.parentElement) {
                notification.classList.add('translate-x-full');
                setTimeout(() => notification.remove(), 300);
            }
        }, 5000);
    }


    // Gestion des actions rapides

    async handleToggleStatus(element) {
        const type = element.dataset.toggleStatus; // 'album', 'photo', 'article', 'annonce'
        const id = element.dataset.id;
        const currentStatus = element.dataset.currentStatus;
        
        let newStatus;
        switch (type) {
            case 'album':
                newStatus = currentStatus === 'public' ? 'brouillon' : 'public';
                break;
            case 'photo':
                newStatus = currentStatus === 'active' ? 'inactive' : 'active';
                break;
            case 'article':
                newStatus = currentStatus === 'publie' ? 'brouillon' : 'publie';
                break;
            case 'annonce':
                newStatus = currentStatus === 'publiee' ? 'brouillon' : 'publiee';
                break;
        }

        try {
            element.disabled = true;
            element.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            const response = await this.makeAjaxRequest('ajax_handler.php', {
                action: `toggle_${type}_status`,
                [`${type}_id`]: id,
                new_status: newStatus
            });

            if (response.success) {
                // Mettre à jour l'élément
                element.dataset.currentStatus = newStatus;
                this.updateStatusButton(element, type, newStatus);
                this.showNotification(response.message);
                
                // Mettre à jour les badges de statut
                this.updateStatusBadges(element.closest('tr') || element.closest('.item'), type, newStatus);
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            this.showNotification(error.message, 'error');
        } finally {
            element.disabled = false;
        }
    }

    updateStatusButton(button, type, status) {
        const icons = {
            album: { public: 'fa-eye', brouillon: 'fa-eye-slash' },
            photo: { active: 'fa-check', inactive: 'fa-times' },
            article: { publie: 'fa-eye', brouillon: 'fa-eye-slash' },
            annonce: { publiee: 'fa-play', brouillon: 'fa-pause' }
        };
        
        const colors = {
            album: { public: 'text-green-600', brouillon: 'text-yellow-600' },
            photo: { active: 'text-green-600', inactive: 'text-red-600' },
            article: { publie: 'text-green-600', brouillon: 'text-yellow-600' },
            annonce: { publiee: 'text-green-600', brouillon: 'text-yellow-600' }
        };
        
        button.className = button.className.replace(/text-\w+-\d+/, colors[type][status]);
        button.innerHTML = `<i class="fas ${icons[type][status]}"></i>`;
    }

    updateStatusBadges(container, type, status) {
        const badge = container.querySelector('.status-badge');
        if (badge) {
            badge.className = badge.className.replace(/bg-\w+-\d+|text-\w+-\d+/g, '');
            
            const badgeClasses = {
                album: { 
                    public: 'bg-green-100 text-green-800', 
                    brouillon: 'bg-yellow-100 text-yellow-800' 
                },
                photo: { 
                    active: 'bg-green-100 text-green-800', 
                    inactive: 'bg-red-100 text-red-800' 
                },
                article: { 
                    publie: 'bg-green-100 text-green-800', 
                    brouillon: 'bg-yellow-100 text-yellow-800' 
                },
                annonce: { 
                    publiee: 'bg-green-100 text-green-800', 
                    brouillon: 'bg-yellow-100 text-yellow-800' 
                }
            };
            
            badge.className += ` ${badgeClasses[type][status]}`;
            badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
        }
    }

    async handleSetCover(element) {
        const photoId = element.dataset.photoId;
        const albumId = element.dataset.albumId;

        if (!confirm('Définir cette photo comme couverture de l\'album ?')) {
            return;
        }

        try {
            element.disabled = true;
            const originalContent = element.innerHTML;
            element.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            const response = await this.makeAjaxRequest('ajax_handler.php', {
                action: 'set_photo_cover',
                photo_id: photoId,
                album_id: albumId
            });

            if (response.success) {
                // Retirer le badge "couverture" des autres photos
                document.querySelectorAll('.cover-badge').forEach(badge => {
                    badge.remove();
                });

                // Ajouter le badge à cette photo
                const photoContainer = element.closest('.photo-item');
                const badge = document.createElement('span');
                badge.className = 'cover-badge absolute top-2 left-2 bg-yellow-500 text-white text-xs px-2 py-1 rounded';
                badge.innerHTML = '<i class="fas fa-star mr-1"></i>Couverture';
                photoContainer.appendChild(badge);

                this.showNotification(response.message);
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            this.showNotification(error.message, 'error');
        } finally {
            element.disabled = false;
            element.innerHTML = originalContent;
        }
    }

    async handleQuickDelete(element) {
        const type = element.dataset.quickDelete;
        const id = element.dataset.id;
        const name = element.dataset.name || 'cet élément';

        if (!confirm(`Êtes-vous sûr de vouloir supprimer ${name} ?\n\nCette action est irréversible.`)) {
            return;
        }

        try {
            element.disabled = true;
            const originalContent = element.innerHTML;
            element.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            const response = await this.makeAjaxRequest('ajax_handler.php', {
                action: `delete_${type}`,
                [`${type}_id`]: id
            });

            if (response.success) {
                // Supprimer l'élément du DOM avec animation
                const itemElement = element.closest('tr') || element.closest('.item') || element.closest('.card');
                if (itemElement) {
                    itemElement.style.transform = 'translateX(-100%)';
                    itemElement.style.opacity = '0';
                    setTimeout(() => itemElement.remove(), 300);
                }

                this.showNotification(response.message);
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            this.showNotification(error.message, 'error');
            element.disabled = false;
            element.innerHTML = originalContent;
        }
    }

    

    // Drag & Drop et Upload de fichiers

    initializeDragAndDrop() {
        // Nécessite la bibliothèque Sortable.js
        if (typeof Sortable === 'undefined') {
            console.error("Sortable.js n'est pas chargé. Le drag & drop ne fonctionnera pas.");
            return;
        }
        const photoContainers = document.querySelectorAll('.photo-grid');
        
        photoContainers.forEach(container => {
            new Sortable(container, {
                animation: 150,
                ghostClass: 'sortable-ghost',
                onEnd: (evt) => {
                    this.updatePhotoOrder(container);
                }
            });
        });
    }

    async updatePhotoOrder(container) {
        const photoItems = container.querySelectorAll('.photo-item');
        const photoOrders = Array.from(photoItems).map((item, index) => ({
            id: item.dataset.photoId,
            ordre: index + 1
        }));

        try {
            const response = await this.makeAjaxRequest('ajax_handler.php', {
                action: 'reorder_photos',
                photo_orders: JSON.stringify(photoOrders)
            });

            if (response.success) {
                this.showNotification(response.message);
            }
        } catch (error) {
            this.showNotification(error.message, 'error');
        }
    }

    initializeFileUpload() {
        const dropZones = document.querySelectorAll('.drop-zone');
        
        dropZones.forEach(zone => {
            zone.addEventListener('dragover', (e) => {
                e.preventDefault();
                zone.classList.add('drag-over');
            });

            zone.addEventListener('dragleave', () => {
                zone.classList.remove('drag-over');
            });

            zone.addEventListener('drop', (e) => {
                e.preventDefault();
                zone.classList.remove('drag-over');
                
                const files = Array.from(e.dataTransfer.files);
                this.handleFileUpload(files, zone);
            });
        });
    }

    async handleFileUpload(files, zone) {
        const albumId = zone.dataset.albumId;
        const uploadPromises = files.map(file => this.uploadFile(file, albumId));
        
        try {
            const results = await Promise.all(uploadPromises);
            const successCount = results.filter(r => r.success).length;
            
            this.showNotification(`${successCount} fichier(s) uploadé(s) avec succès`);
            
            // Recharger la galerie pour afficher les nouvelles photos
            location.reload();
        } catch (error) {
            this.showNotification('Erreur lors de l\'upload', 'error');
        }
    }

    async uploadFile(file, albumId) {
        const formData = new FormData();
        formData.append('action', 'upload_photo');
        formData.append('photo', file);
        formData.append('album_id', albumId);
        formData.append('titre', file.name.split('.')[0]);

        return await this.makeAjaxRequest('ajax_handler.php', formData);
    }

    // Autres fonctionnalités

    // Sauvegarde automatique des brouillons
    setupAutoSave() {
        const forms = document.querySelectorAll('form[data-auto-save]');
        
        forms.forEach(form => {
            const inputs = form.querySelectorAll('input[type="text"], textarea, select');
            let saveTimeout;

            inputs.forEach(input => {
                input.addEventListener('input', () => {
                    clearTimeout(saveTimeout);
                    saveTimeout = setTimeout(() => {
                        this.autoSaveForm(form);
                    }, 2000); // Sauvegarder après 2 secondes d'inactivité
                });
            });
        });
    }

    async autoSaveForm(form) {
        const formData = new FormData(form);
        formData.set('action', 'auto_save');
        formData.set('auto_save', 'true');

        try {
            const response = await this.makeAjaxRequest('ajax_handler.php', formData);
            if (response.success) {
                // Indicateur visuel de sauvegarde
                const indicator = document.createElement('div');
                indicator.className = 'auto-save-indicator text-green-600 text-sm';
                indicator.innerHTML = '<i class="fas fa-check mr-1"></i>Sauvegardé automatiquement';
                
                const existingIndicator = form.querySelector('.auto-save-indicator');
                if (existingIndicator) {
                    existingIndicator.remove();
                }
                
                form.appendChild(indicator);
                setTimeout(() => indicator.remove(), 3000);
            }
        } catch (error) {
            // Échec silencieux pour l'auto-save
            console.error('Auto-save failed:', error);
        }
    }

    // Initialisation des tooltips
    initializeTooltips() {
        const elements = document.querySelectorAll('[title]');
        
        elements.forEach(element => {
            element.addEventListener('mouseenter', (e) => {
                this.showTooltip(e.target, e.target.getAttribute('title'));
            });
            
            element.addEventListener('mouseleave', () => {
                this.hideTooltip();
            });
        });
    }

    showTooltip(element, text) {
        const tooltip = document.createElement('div');
        tooltip.id = 'tooltip';
        tooltip.className = 'absolute bg-gray-800 text-white text-sm px-2 py-1 rounded z-50 pointer-events-none';
        tooltip.textContent = text;
        
        document.body.appendChild(tooltip);
        
        const rect = element.getBoundingClientRect();
        tooltip.style.left = `${rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2)}px`;
        tooltip.style.top = `${rect.top - tooltip.offsetHeight - 5}px`;
    }

    hideTooltip() {
        const tooltip = document.getElementById('tooltip');
        if (tooltip) {
            tooltip.remove();
        }
    }

    // Recherche en temps réel
    setupLiveSearch() {
        const searchInputs = document.querySelectorAll('[data-live-search]');
        
        searchInputs.forEach(input => {
            let searchTimeout;
            
            input.addEventListener('input', () => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.performLiveSearch(input.value, input.dataset.liveSearch);
                }, 300);
            });
        });
    }

    performLiveSearch(query, target) {
        const items = document.querySelectorAll(`[data-search-target="${target}"]`);
        
        items.forEach(item => {
            const searchText = item.textContent.toLowerCase();
            const match = searchText.includes(query.toLowerCase());
            
            item.style.display = match ? '' : 'none';
        });
    }

    // Gestion des statistiques
    async updateStats() {
        try {
            const response = await this.makeAjaxRequest('ajax_handler.php', {
                action: 'get_stats'
            });

            if (response.success) {
                this.displayStats(response.stats);
            }
        } catch (error) {
            console.error('Erreur lors de la récupération des statistiques:', error);
        }
    }

    displayStats(stats) {
        // Mettre à jour les compteurs dans l'interface
        Object.keys(stats).forEach(key => {
            const totalElement = document.querySelector(`[data-stat="${key}-total"]`);
            const activeElement = document.querySelector(`[data-stat="${key}-active"]`);
            
            if (totalElement && stats[key].total !== undefined) {
                this.animateCounter(totalElement, stats[key].total);
            }
            
            if (activeElement && stats[key].actives !== undefined) {
                this.animateCounter(activeElement, stats[key].actives);
            }
        });
    }

    animateCounter(element, targetValue) {
        const currentValue = parseInt(element.textContent) || 0;
        const increment = targetValue > currentValue ? 1 : -1;
        const duration = 1000; // 1 seconde
        const steps = Math.abs(targetValue - currentValue);
        const stepDuration = duration / (steps || 1);

        let current = currentValue;
        const timer = setInterval(() => {
            current += increment;
            element.textContent = current;
            
            if ((increment > 0 && current >= targetValue) || (increment < 0 && current <= targetValue)) {
                element.textContent = targetValue; // S'assurer que la valeur finale est exacte
                clearInterval(timer);
            }
        }, stepDuration);
    }

    // Raccourcis clavier
    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl+S pour sauvegarder
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                const activeForm = document.querySelector('form:focus-within');
                if (activeForm) {
                    activeForm.submit();
                    this.showNotification('Formulaire sauvegardé');
                }
            }
            
            // Échap pour fermer les modals
            if (e.key === 'Escape') {
                const activeModal = document.querySelector('.modal.active');
                if (activeModal) {
                    activeModal.classList.remove('active');
                }
            }
            
            // Ctrl+N pour nouveau
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                const newButton = document.querySelector('[data-action="new"]');
                if (newButton) {
                    newButton.click();
                }
            }
        });
    }

    // Validation des formulaires
    setupFormValidation() {
        const forms = document.querySelectorAll('form[data-validate]');
        
        forms.forEach(form => {
            const inputs = form.querySelectorAll('input[required], textarea[required]');
            
            inputs.forEach(input => {
                input.addEventListener('blur', () => {
                    this.validateField(input);
                });
                
                input.addEventListener('input', () => {
                    this.clearFieldError(input);
                });
            });
        });
    }

    validateField(field) {
        const value = field.value.trim();
        const isValid = value !== '';
        
        this.setFieldState(field, isValid);
        
        // Validations spécifiques par type
        if (field.type === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            this.setFieldState(field, emailRegex.test(value));
        }
        
        if (field.type === 'url' && value) {
            try {
                new URL(value);
                this.setFieldState(field, true);
            } catch {
                this.setFieldState(field, false);
            }
        }
    }

    setFieldState(field, isValid) {
        const errorClass = 'border-red-500';
        const successClass = 'border-green-500';
        
        field.classList.remove(errorClass, successClass);
        
        if (isValid) {
            field.classList.add(successClass);
        } else {
            field.classList.add(errorClass);
        }
    }

    clearFieldError(field) {
        field.classList.remove('border-red-500');
    }

    // Gestion du mode sombre
    setupDarkMode() {
        const darkModeToggle = document.querySelector('[data-dark-mode-toggle]');
        
        if (darkModeToggle) {
            darkModeToggle.addEventListener('click', () => {
                this.toggleDarkMode();
            });
        }
        
        // Appliquer le mode sombre si sauvegardé
        if (localStorage.getItem('darkMode') === 'true' || window.matchMedia('(prefers-color-scheme: dark)').matches) {
            this.enableDarkMode();
        }
    }

    toggleDarkMode() {
        const isDark = document.documentElement.classList.contains('dark');
        
        if (isDark) {
            this.disableDarkMode();
        } else {
            this.enableDarkMode();
        }
    }

    enableDarkMode() {
        document.documentElement.classList.add('dark');
        localStorage.setItem('darkMode', 'true');
    }

    disableDarkMode() {
        document.documentElement.classList.remove('dark');
        localStorage.setItem('darkMode', 'false');
    }

    // Prévisualisation d'images
    setupImagePreview() {
        const fileInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
        
        fileInputs.forEach(input => {
            input.addEventListener('change', (e) => {
                this.previewImage(e.target);
            });
        });
    }

    previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            
            reader.onload = (e) => {
                const preview = input.nextElementSibling;
                if (preview && preview.classList.contains('image-preview')) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                } else {
                    // Créer un élément de prévisualisation
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'image-preview w-32 h-32 object-cover rounded-lg mt-2';
                    input.parentNode.appendChild(img);
                }
            };
            
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Utilitaires (Déjà présents)

    async makeAjaxRequest(url, data) {
        const formData = data instanceof FormData ? data : new FormData();
        
        if (!(data instanceof FormData)) {
            Object.keys(data).forEach(key => {
                formData.append(key, data[key]);
            });
        }

        const response = await fetch(url, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.message || 'Une erreur est survenue');
        }

        return result;
    }
}

// Fonctions utilitaires globales
window.AdminUtils = {
    /**
     * Formatage des dates
     */
    formatDate(date, format = 'dd/mm/yyyy') {
        const d = new Date(date);
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        
        return format
            .replace('dd', day)
            .replace('mm', month)
            .replace('yyyy', year);
    },

    /**
     * Formatage des tailles de fichiers
     */
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    },

    /**
     * Debounce pour optimiser les performances
     */
    debounce(func, wait, immediate) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                timeout = null;
                if (!immediate) func(...args);
            };
            const callNow = immediate && !timeout;
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
            if (callNow) func(...args);
        };
    },

    /**
     * Validation d'email
     */
    isValidEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    },

    /**
     * Génération de slug
     */
    generateSlug(text) {
        return text
            .toLowerCase()
            .trim()
            .replace(/[^\w\s-]/g, '')
            .replace(/[\s_-]+/g, '-')
            .replace(/^-+|-+$/g, '');
    },

    /**
     * Copie dans le presse-papiers
     */
    async copyToClipboard(text) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (err) {
            // Fallback pour les navigateurs plus anciens
            const textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            
            try {
                document.execCommand('copy');
                document.body.removeChild(textArea);
                return true;
            } catch (err) {
                document.body.removeChild(textArea);
                return false;
            }
        }
    }
};

// Initialisation automatique
document.addEventListener('DOMContentLoaded', () => {
    window.adminManager = new AdminManager();
    
    // Mise à jour des statistiques toutes les 30 secondes
    setInterval(() => {
        window.adminManager.updateStats();
    }, 30000);
});

// Export pour utilisation en module
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { AdminManager, AdminUtils };
}