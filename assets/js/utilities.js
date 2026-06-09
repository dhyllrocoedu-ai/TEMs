/**
 * TEM - JavaScript Utilities
 * 
 * Phase 1: Quick Wins - Common helper functions
 * - Toast notifications
 * - Confirm dialogs
 * - Loading states
 * - Form validation
 * - AJAX helpers
 * - Date/time formatting
 */

// ============================================
// TOAST NOTIFICATIONS
// ============================================

const Toast = {
    container: null,
    
    /**
     * Get or create toast container
     */
    getContainer() {
        if (!this.container) {
            this.container = document.getElementById('tem-toast-container');
            if (!this.container) {
                this.container = document.createElement('div');
                this.container.id = 'tem-toast-container';
                this.container.className = 'toast-container';
                document.body.appendChild(this.container);
            }
        }
        return this.container;
    },
    
    /**
     * Show toast notification
     * @param {string} message Toast message
     * @param {string} type Toast type (success, danger, warning, info)
     * @param {number} duration Auto-dismiss duration in ms (0 = no auto-dismiss)
     */
    show(message, type = 'info', duration = 4000) {
        const container = this.getContainer();
        
        const toast = document.createElement('div');
        toast.className = `toast-item toast-${type}`;
        
        const icons = {
            success: 'bi-check-circle-fill',
            danger: 'bi-exclamation-circle-fill',
            warning: 'bi-exclamation-triangle-fill',
            info: 'bi-info-circle-fill'
        };
        
        toast.innerHTML = `
            <i class="bi ${icons[type] || icons.info} mt-0.5"></i>
            <div class="flex-grow-1">${this.escapeHtml(message)}</div>
            <button type="button" class="btn-close btn-close-sm" style="font-size:0.6rem;opacity:0.5"></button>
        `;
        
        // Close button
        toast.querySelector('.btn-close').addEventListener('click', () => {
            this.dismiss(toast);
        });
        
        container.appendChild(toast);
        
        // Auto-dismiss
        if (duration > 0) {
            setTimeout(() => this.dismiss(toast), duration);
        }
        
        return toast;
    },
    
    /**
     * Dismiss toast with animation
     */
    dismiss(toast) {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    },
    
    /**
     * Convenience methods
     */
    success(message, duration) { return this.show(message, 'success', duration); },
    error(message, duration) { return this.show(message, 'danger', duration); },
    warning(message, duration) { return this.show(message, 'warning', duration); },
    info(message, duration) { return this.show(message, 'info', duration); },
    
    /**
     * Escape HTML to prevent XSS
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
};

// ============================================
// CONFIRM DIALOGS
// ============================================

const Confirm = {
    /**
     * Show confirmation dialog
     * @param {string} message Confirmation message
     * @param {string} title Dialog title
     * @param {string} confirmText Confirm button text
     * @param {string} cancelText Cancel button text
     * @param {string} type Button type (danger, warning, primary)
     * @returns {Promise<boolean>}
     */
    show(message, title = 'Confirm Action', confirmText = 'Confirm', cancelText = 'Cancel', type = 'danger') {
        return new Promise((resolve) => {
            const modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.tabIndex = -1;
            modal.innerHTML = `
                <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content border-0 shadow-lg" style="border-radius:14px">
                        <div class="modal-body text-center p-4">
                            <div class="mb-3">
                                <i class="bi bi-exclamation-triangle text-${type}" style="font-size:2.5rem"></i>
                            </div>
                            <h6 class="fw-bold mb-2">${this.escapeHtml(title)}</h6>
                            <p class="text-muted small mb-0">${this.escapeHtml(message)}</p>
                        </div>
                        <div class="modal-footer border-0 pt-0 pb-3 px-3 justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary px-4 cancel-btn">${this.escapeHtml(cancelText)}</button>
                            <button type="button" class="btn btn-sm btn-${type} px-4 confirm-btn">${this.escapeHtml(confirmText)}</button>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            const bsModal = new bootstrap.Modal(modal);
            
            modal.querySelector('.cancel-btn').addEventListener('click', () => {
                bsModal.hide();
                resolve(false);
            });
            
            modal.querySelector('.confirm-btn').addEventListener('click', () => {
                bsModal.hide();
                resolve(true);
            });
            
            modal.addEventListener('hidden.bs.modal', () => {
                modal.remove();
                resolve(false);
            });
            
            bsModal.show();
        });
    },
    
    /**
     * Confirm delete action
     */
    delete(itemName = 'this item') {
        return this.show(
            `Are you sure you want to delete ${itemName}? This action cannot be undone.`,
            'Delete Confirmation',
            'Delete',
            'Cancel',
            'danger'
        );
    },
    
    /**
     * Confirm submit action
     */
    submit(message = 'Are you sure you want to submit this form?') {
        return this.show(message, 'Confirm Submission', 'Submit', 'Cancel', 'primary');
    },
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
};

// ============================================
// LOADING STATES
// ============================================

const Loading = {
    /**
     * Set button to loading state
     * @param {HTMLElement} button Button element
     * @param {string} loadingText Text to show while loading
     */
    start(button, loadingText = '') {
        if (!button) return;
        button.dataset.originalText = button.innerHTML;
        button.classList.add('btn-loading');
        if (loadingText) {
            button.innerHTML = loadingText;
        }
        button.disabled = true;
    },
    
    /**
     * Restore button from loading state
     */
    stop(button) {
        if (!button) return;
        button.classList.remove('btn-loading');
        if (button.dataset.originalText) {
            button.innerHTML = button.dataset.originalText;
            delete button.dataset.originalText;
        }
        button.disabled = false;
    },
    
    /**
     * Show page loading overlay
     */
    showOverlay(message = 'Loading...') {
        let overlay = document.getElementById('page-loading-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'page-loading-overlay';
            overlay.style.cssText = 'position:fixed;inset:0;background:rgba(255,255,255,0.9);z-index:9999;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:1rem;';
            document.body.appendChild(overlay);
        }
        overlay.innerHTML = `
            <div class="spinner" style="width:40px;height:40px;border-width:4px"></div>
            <div class="text-muted fw-medium">${message}</div>
        `;
        overlay.style.display = 'flex';
    },
    
    /**
     * Hide page loading overlay
     */
    hideOverlay() {
        const overlay = document.getElementById('page-loading-overlay');
        if (overlay) {
            overlay.style.display = 'none';
        }
    },
    
    /**
     * Show skeleton loading for a container
     */
    skeleton(container, count = 3) {
        if (!container) return;
        let html = '';
        for (let i = 0; i < count; i++) {
            html += `
                <div class="mb-3">
                    <div class="skeleton skeleton-heading"></div>
                    <div class="skeleton skeleton-text"></div>
                    <div class="skeleton skeleton-text"></div>
                </div>
            `;
        }
        container.innerHTML = html;
    }
};

// ============================================
// AJAX HELPERS
// ============================================

const Ajax = {
    /**
     * Make fetch request with error handling
     * @param {string} url Request URL
     * @param {Object} options Fetch options
     * @returns {Promise<Object>}
     */
    async request(url, options = {}) {
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
            }
        };
        
        const mergedOptions = { ...defaultOptions, ...options };
        if (options.headers) {
            mergedOptions.headers = { ...defaultOptions.headers, ...options.headers };
        }
        
        try {
            const response = await fetch(url, mergedOptions);
            const data = await response.json();
            
            if (!response.ok) {
                throw new Error(data.message || `HTTP ${response.status}`);
            }
            
            return data;
        } catch (error) {
            console.error('Ajax request failed:', error);
            Toast.error(error.message || 'Request failed. Please try again.');
            throw error;
        }
    },
    
    /**
     * GET request
     */
    get(url) {
        return this.request(url, { method: 'GET' });
    },
    
    /**
     * POST request
     */
    post(url, data) {
        return this.request(url, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    },
    
    /**
     * PUT request
     */
    put(url, data) {
        return this.request(url, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    },
    
    /**
     * DELETE request
     */
    delete(url) {
        return this.request(url, { method: 'DELETE' });
    },
    
    /**
     * Submit form via AJAX
     * @param {HTMLFormElement} form Form element
     * @param {Object} options Additional fetch options
     */
    async submitForm(form, options = {}) {
        if (!form) throw new Error('Form element required');
        
        const formData = new FormData(form);
        const url = form.action || window.location.href;
        const method = form.method || 'POST';
        
        // Convert FormData to object for JSON submission
        const data = {};
        formData.forEach((value, key) => {
            data[key] = value;
        });
        
        return this.request(url, {
            method: method.toUpperCase(),
            body: JSON.stringify(data),
            ...options
        });
    }
};

// ============================================
// FORM VALIDATION
// ============================================

const FormValidator = {
    /**
     * Validate form with Bootstrap validation styles
     * @param {HTMLFormElement} form Form element
     * @returns {boolean}
     */
    validate(form) {
        if (!form) return false;
        
        form.classList.add('was-validated');
        
        // Check HTML5 validity
        if (!form.checkValidity()) {
            // Focus first invalid field
            const firstInvalid = form.querySelector(':invalid');
            if (firstInvalid) {
                firstInvalid.focus();
            }
            return false;
        }
        
        return true;
    },
    
    /**
     * Reset form validation
     */
    reset(form) {
        if (!form) return;
        form.classList.remove('was-validated');
        form.reset();
    },
    
    /**
     * Set field error
     */
    setFieldError(field, message) {
        if (!field) return;
        field.classList.add('is-invalid');
        field.classList.remove('is-valid');
        
        let feedback = field.nextElementSibling;
        if (!feedback || !feedback.classList.contains('invalid-feedback')) {
            feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            field.parentNode.insertBefore(feedback, field.nextSibling);
        }
        feedback.textContent = message;
    },
    
    /**
     * Clear field error
     */
    clearFieldError(field) {
        if (!field) return;
        field.classList.remove('is-invalid');
        
        const feedback = field.nextElementSibling;
        if (feedback && feedback.classList.contains('invalid-feedback')) {
            feedback.remove();
        }
    },
    
    /**
     * Set field valid
     */
    setFieldValid(field) {
        if (!field) return;
        field.classList.remove('is-invalid');
        field.classList.add('is-valid');
    }
};

// ============================================
// DATE/TIME FORMATTING
// ============================================

const DateTime = {
    /**
     * Format date to readable string
     * @param {Date|string} date Date object or string
     * @param {string} format Format type (short, long, time, datetime)
     */
    format(date, format = 'short') {
        const d = typeof date === 'string' ? new Date(date) : date;
        if (!d || isNaN(d.getTime())) return '';
        
        const options = {
            short: { year: 'numeric', month: 'short', day: 'numeric' },
            long: { year: 'numeric', month: 'long', day: 'numeric' },
            time: { hour: '2-digit', minute: '2-digit' },
            datetime: { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' },
            relative: null
        };
        
        if (format === 'relative') {
            return this.relative(d);
        }
        
        return d.toLocaleDateString('en-US', options[format] || options.short);
    },
    
    /**
     * Relative time (e.g., "2 hours ago")
     */
    relative(date) {
        const now = new Date();
        const diff = now - date;
        const seconds = Math.floor(diff / 1000);
        const minutes = Math.floor(seconds / 60);
        const hours = Math.floor(minutes / 60);
        const days = Math.floor(hours / 24);
        
        if (seconds < 60) return 'just now';
        if (minutes < 60) return `${minutes}m ago`;
        if (hours < 24) return `${hours}h ago`;
        if (days < 7) return `${days}d ago`;
        
        return this.format(date, 'short');
    },
    
    /**
     * Format PHP timestamp
     */
    fromTimestamp(timestamp) {
        return new Date(timestamp * 1000);
    }
};

// ============================================
// UTILITY FUNCTIONS
// ============================================

const Utils = {
    /**
     * Debounce function
     */
    debounce(func, wait = 300) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },
    
    /**
     * Throttle function
     */
    throttle(func, limit = 300) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },
    
    /**
     * Copy text to clipboard
     */
    async copyToClipboard(text) {
        try {
            await navigator.clipboard.writeText(text);
            Toast.success('Copied to clipboard');
            return true;
        } catch (err) {
            // Fallback for older browsers
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            Toast.success('Copied to clipboard');
            return true;
        }
    },
    
    /**
     * Download file from URL
     */
    downloadFile(url, filename) {
        const a = document.createElement('a');
        a.href = url;
        a.download = filename || '';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    },
    
    /**
     * Generate random ID
     */
    randomId(prefix = 'id') {
        return `${prefix}_${Math.random().toString(36).substr(2, 9)}`;
    },
    
    /**
     * Format currency
     */
    formatCurrency(amount, currency = 'PHP') {
        return new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: currency
        }).format(amount);
    },
    
    /**
     * Format number with commas
     */
    formatNumber(number) {
        return new Intl.NumberFormat('en-US').format(number);
    },
    
    /**
     * Get URL parameter
     */
    getUrlParam(name) {
        const params = new URLSearchParams(window.location.search);
        return params.get(name);
    },
    
    /**
     * Set URL parameter without reload
     */
    setUrlParam(name, value) {
        const url = new URL(window.location.href);
        url.searchParams.set(name, value);
        window.history.pushState({}, '', url.toString());
    },
    
    /**
     * Check if element is in viewport
     */
    isInViewport(element) {
        const rect = element.getBoundingClientRect();
        return (
            rect.top >= 0 &&
            rect.left >= 0 &&
            rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
            rect.right <= (window.innerWidth || document.documentElement.clientWidth)
        );
    },
    
    /**
     * Smooth scroll to element
     */
    scrollToElement(element, offset = 80) {
        if (!element) return;
        const top = element.getBoundingClientRect().top + window.pageYOffset - offset;
        window.scrollTo({ top, behavior: 'smooth' });
    }
};

// ============================================
// AUTO-INITIALIZE
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    // Add page fade-in animation
    document.body.classList.add('page-fade-in');
    
    // Auto-dismiss Bootstrap alerts after 5 seconds
    document.querySelectorAll('.alert-dismissible').forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });
    
    // Add confirm dialog to elements with data-confirm
    document.querySelectorAll('[data-confirm]').forEach(function(el) {
        el.addEventListener('click', async function(e) {
            e.preventDefault();
            const confirmed = await Confirm.show(
                el.dataset.confirm || 'Are you sure?',
                el.dataset.confirmTitle || 'Confirm Action',
                el.dataset.confirmBtn || 'Confirm',
                'Cancel',
                el.dataset.confirmType || 'danger'
            );
            if (confirmed) {
                // If it's a link, navigate
                if (el.tagName === 'A' && el.href) {
                    window.location.href = el.href;
                }
                // If it's a form submit button, submit the form
                else if (el.type === 'submit' && el.form) {
                    el.form.submit();
                }
                // Otherwise dispatch a click event
                else {
                    el.dataset.confirmed = 'true';
                    el.click();
                }
            }
        });
    });
    
    // Add loading state to forms with data-loading
    document.querySelectorAll('form[data-loading]').forEach(function(form) {
        form.addEventListener('submit', function() {
            const submitBtn = form.querySelector('[type="submit"]');
            if (submitBtn) {
                Loading.start(submitBtn, form.dataset.loading || 'Processing...');
            }
        });
    });
    
    // Enable tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(function(el) {
        new bootstrap.Tooltip(el);
    });
    
    // Enable popovers
    const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
    popoverTriggerList.forEach(function(el) {
        new bootstrap.Popover(el);
    });
    
    // Search box functionality
    document.querySelectorAll('.search-box input').forEach(function(input) {
        input.addEventListener('input', Utils.debounce(function() {
            const query = this.value.trim();
            const event = new CustomEvent('search', { detail: { query } });
            this.dispatchEvent(event);
        }, 300));
    });
});

// Export for use in other scripts
window.TEM = {
    Toast,
    Confirm,
    Loading,
    Ajax,
    FormValidator,
    DateTime,
    Utils
};