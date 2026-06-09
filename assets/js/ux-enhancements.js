/**
 * TEM UX Enhancements - Phase 2
 * 
 * Features:
 * - Dark Mode Toggle with persistence
 * - Breadcrumb Navigation helper
 * - Global Keyboard Shortcuts
 * - Auto-save form drafts
 * - Mobile navigation improvements
 */

// ─── Dark Mode Manager ───
class DarkModeManager {
    constructor() {
        this.storageKey = 'tem-dark-mode';
        this.themeAttribute = 'data-theme';
        this.init();
    }

    init() {
        // Load saved preference
        const saved = this.getPreference();
        if (saved === 'dark') {
            this.enable();
        } else if (saved === 'light') {
            this.disable();
        } else {
            // Check system preference
            if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                this.enable();
            }
        }

        // Listen for system theme changes
        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                if (!localStorage.getItem(this.storageKey)) {
                    if (e.matches) {
                        this.enable();
                    } else {
                        this.disable();
                    }
                }
            });
        }

        // Create toggle button
        this.createToggleButton();
    }

    getPreference() {
        return localStorage.getItem(this.storageKey);
    }

    setPreference(value) {
        localStorage.setItem(this.storageKey, value);
    }

    enable() {
        document.documentElement.setAttribute(this.themeAttribute, 'dark');
        this.setPreference('dark');
        this.updateToggleIcon(true);
    }

    disable() {
        document.documentElement.removeAttribute(this.themeAttribute);
        this.setPreference('light');
        this.updateToggleIcon(false);
    }

    toggle() {
        const isDark = document.documentElement.getAttribute(this.themeAttribute) === 'dark';
        if (isDark) {
            this.disable();
        } else {
            this.enable();
        }
    }

    isDark() {
        return document.documentElement.getAttribute(this.themeAttribute) === 'dark';
    }

    createToggleButton() {
        // Check if button already exists
        if (document.querySelector('.dark-mode-toggle')) return;

        const actionsContainer = document.querySelector('.top-navbar-actions');
        if (!actionsContainer) return;

        const toggleBtn = document.createElement('button');
        toggleBtn.className = 'dark-mode-toggle';
        toggleBtn.type = 'button';
        toggleBtn.title = 'Toggle dark mode';
        toggleBtn.setAttribute('aria-label', 'Toggle dark mode');
        
        const isDark = this.isDark();
        toggleBtn.innerHTML = isDark 
            ? '<i class="bi bi-sun-fill"></i>' 
            : '<i class="bi bi-moon-fill"></i>';

        toggleBtn.addEventListener('click', () => this.toggle());

        // Insert before logout button
        const logoutBtn = actionsContainer.querySelector('.btn-outline-danger');
        if (logoutBtn) {
            actionsContainer.insertBefore(toggleBtn, logoutBtn);
        } else {
            actionsContainer.appendChild(toggleBtn);
        }
    }

    updateToggleIcon(isDark) {
        const toggleBtn = document.querySelector('.dark-mode-toggle');
        if (toggleBtn) {
            toggleBtn.innerHTML = isDark 
                ? '<i class="bi bi-sun-fill"></i>' 
                : '<i class="bi bi-moon-fill"></i>';
        }
    }
}

// ─── Breadcrumb Navigation ───
class BreadcrumbManager {
    constructor() {
        this.breadcrumbMap = this.buildBreadcrumbMap();
        this.init();
    }

    init() {
        this.render();
    }

    buildBreadcrumbMap() {
        return {
            '/dashboard.php': [{ label: 'Dashboard' }],
            '/modules/drivers/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Drivers' }],
            '/modules/vehicles/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Vehicles' }],
            '/modules/violations/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Violations' }],
            '/modules/citations/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Citations' }],
            '/modules/frontdesk/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Front Desk' }],
            '/modules/payments/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Payments' }],
            '/modules/appeals/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Appeals' }],
            '/modules/reports/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Reports' }],
            '/modules/map/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Map / GPS' }],
            '/modules/cctv/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'CCTV Monitor' }],
            '/modules/roles/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Roles' }],
            '/modules/users/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Users' }],
            '/modules/audit/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Audit Logs' }],
            '/modules/backup/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Backup' }],
            '/modules/notifications/index.php': [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Notifications' }],
        };
    }

    getCurrentPath() {
        return window.location.pathname;
    }

    getBreadcrumbs() {
        const path = this.getCurrentPath();
        
        // Check exact match first
        if (this.breadcrumbMap[path]) {
            return this.breadcrumbMap[path];
        }

        // Check parent directory
        const parentPath = path.substring(0, path.lastIndexOf('/')) + '/index.php';
        if (this.breadcrumbMap[parentPath]) {
            const crumbs = [...this.breadcrumbMap[parentPath]];
            // Try to extract entity name from path
            const segments = path.split('/').filter(s => s);
            const lastSegment = segments[segments.length - 1];
            const actionName = this.getActionName(lastSegment);
            if (actionName) {
                crumbs.push({ label: actionName });
            }
            return crumbs;
        }

        // Default: just Dashboard
        return [{ label: 'Dashboard', url: '/dashboard.php' }, { label: 'Current Page' }];
    }

    getActionName(segment) {
        const actions = {
            'create.php': 'Create',
            'edit.php': 'Edit',
            'view.php': 'View',
            'details.php': 'Details',
            'form.php': 'Form',
            'new.php': 'New'
        };
        return actions[segment] || null;
    }

    render() {
        const mainContent = document.querySelector('main.app-main');
        if (!mainContent) return;

        // Don't add breadcrumb on dashboard
        const path = this.getCurrentPath();
        if (path === '/dashboard.php' || path.endsWith('/dashboard.php')) return;

        const breadcrumbs = this.getBreadcrumbs();
        if (breadcrumbs.length <= 1) return;

        const breadcrumbNav = document.createElement('nav');
        breadcrumbNav.className = 'breadcrumb-nav';
        breadcrumbNav.setAttribute('aria-label', 'Breadcrumb');

        breadcrumbs.forEach((crumb, index) => {
            const isLast = index === breadcrumbs.length - 1;

            if (index > 0) {
                const separator = document.createElement('span');
                separator.className = 'breadcrumb-separator';
                separator.innerHTML = '<i class="bi bi-chevron-right"></i>';
                breadcrumbNav.appendChild(separator);
            }

            if (isLast || !crumb.url) {
                const current = document.createElement('span');
                current.className = 'breadcrumb-current';
                current.textContent = crumb.label;
                breadcrumbNav.appendChild(current);
            } else {
                const link = document.createElement('a');
                link.href = crumb.url;
                link.textContent = crumb.label;
                breadcrumbNav.appendChild(link);
            }
        });

        // Insert at the beginning of main content
        mainContent.insertBefore(breadcrumbNav, mainContent.firstChild);
    }
}

// ─── Keyboard Shortcuts Manager ───
class KeyboardShortcutsManager {
    constructor() {
        this.shortcuts = new Map();
        this.init();
    }

    init() {
        // Register default shortcuts
        this.registerDefaults();
        
        // Global keydown listener
        document.addEventListener('keydown', (e) => this.handleKeyDown(e));
    }

    registerDefaults() {
        // Navigation shortcuts
        this.register('g d', () => window.location.href = '/dashboard.php', 'Go to Dashboard');
        this.register('g n', () => window.location.href = '/modules/notifications/index.php', 'Go to Notifications');
        
        // Search shortcut (Ctrl+K or Cmd+K)
        this.register('mod+k', (e) => {
            e.preventDefault();
            const searchInput = document.querySelector('.tem-datatable-search, .search-box input, input[type="search"]');
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        }, 'Focus search');

        // Help shortcut
        this.register('?', (e) => {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
            this.showHelpModal();
        }, 'Show keyboard shortcuts');

        // Escape to close modals
        this.register('escape', () => {
            const openModal = document.querySelector('.modal.show');
            if (openModal) {
                const bsModal = bootstrap.Modal.getInstance(openModal);
                if (bsModal) bsModal.hide();
            }
        }, 'Close modal');

        // New record shortcut
        this.register('n', (e) => {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
            const newBtn = document.querySelector('a[href*="create"], a[href*="new"], .btn-new, [data-action="new"]');
            if (newBtn) newBtn.click();
        }, 'Create new record');

        // Reload shortcut
        this.register('r', (e) => {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
            window.location.reload();
        }, 'Reload page');
    }

    register(keys, callback, description = '') {
        this.shortcuts.set(keys, { callback, description, keys });
    }

    handleKeyDown(e) {
        // Build key combination string
        const parts = [];
        if (e.ctrlKey || e.metaKey) parts.push('mod');
        if (e.altKey) parts.push('alt');
        if (e.shiftKey) parts.push('shift');
        parts.push(e.key.toLowerCase());

        const combo = parts.join('+');

        // Check single key shortcuts (only when not in input)
        if (parts.length === 1 && e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA') {
            const handler = this.shortcuts.get(parts[0]);
            if (handler) {
                handler.callback(e);
                return;
            }
        }

        // Check combination shortcuts
        const handler = this.shortcuts.get(combo);
        if (handler) {
            handler.callback(e);
        }

        // Check sequence shortcuts (like 'g d')
        this.checkSequence(e);
    }

    checkSequence(e) {
        if (!this._sequenceBuffer) {
            this._sequenceBuffer = [];
            this._sequenceTimer = null;
        }

        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;

        this._sequenceBuffer.push(e.key.toLowerCase());

        clearTimeout(this._sequenceTimer);
        this._sequenceTimer = setTimeout(() => {
            this._sequenceBuffer = [];
        }, 1000);

        const sequence = this._sequenceBuffer.join(' ');
        const handler = this.shortcuts.get(sequence);
        if (handler) {
            handler.callback(e);
            this._sequenceBuffer = [];
        }
    }

    showHelpModal() {
        // Remove existing modal if any
        const existingModal = document.getElementById('keyboardShortcutsModal');
        if (existingModal) existingModal.remove();

        const modalHtml = `
            <div class="modal fade keyboard-shortcuts-modal" id="keyboardShortcutsModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="bi bi-keyboard me-2"></i>Keyboard Shortcuts
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            ${this.buildShortcutsList()}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHtml);
        const modal = new bootstrap.Modal(document.getElementById('keyboardShortcutsModal'));
        modal.show();
    }

    buildShortcutsList() {
        let html = '';
        
        const groups = {
            'Navigation': [],
            'Actions': [],
            'General': []
        };

        this.shortcuts.forEach(({ keys, description }) => {
            if (!description) return;
            
            const keyHtml = this.formatKeys(keys);
            let group = 'General';
            
            if (keys.startsWith('g ')) group = 'Navigation';
            else if (['n', 'r', 'escape'].includes(keys)) group = 'Actions';
            
            groups[group].push({ keys: keyHtml, description });
        });

        for (const [groupName, shortcuts] of Object.entries(groups)) {
            if (shortcuts.length === 0) continue;
            
            html += `<h6 class="mt-3 mb-2 text-muted text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.05em;">${groupName}</h6>`;
            shortcuts.forEach(({ keys, description }) => {
                html += `
                    <div class="shortcut-item">
                        <span>${description}</span>
                        <span class="shortcut-keys">${keys}</span>
                    </div>
                `;
            });
        }

        return html;
    }

    formatKeys(keys) {
        const keyMap = {
            'mod': navigator.platform.includes('Mac') ? '⌘' : 'Ctrl',
            'escape': 'Esc',
            'arrowleft': '←',
            'arrowright': '→',
            'arrowup': '↑',
            'arrowdown': '↓'
        };

        return keys.split('+').map(k => {
            const mapped = keyMap[k.toLowerCase()] || k.toUpperCase();
            return `<kbd class="shortcut-key">${mapped}</kbd>`;
        }).join('');
    }
}

// ─── Auto-save Form Drafts ───
class AutoSaveManager {
    constructor() {
        this.storageKey = 'tem-form-drafts';
        this.drafts = this.loadDrafts();
        this.observers = new Map();
        this.init();
    }

    init() {
        // Auto-observe all forms with data-autosave attribute
        document.querySelectorAll('form[data-autosave]').forEach(form => {
            this.observe(form);
        });

        // Restore drafts on page load
        this.restoreCurrentDraft();
    }

    loadDrafts() {
        try {
            return JSON.parse(localStorage.getItem(this.storageKey) || '{}');
        } catch {
            return {};
        }
    }

    saveDrafts() {
        localStorage.setItem(this.storageKey, JSON.stringify(this.drafts));
    }

    getFormKey(form) {
        return form.dataset.autosave || form.action || window.location.pathname;
    }

    observe(form) {
        const key = this.getFormKey(form);
        
        // Debounced save handler
        let saveTimeout;
        const handler = () => {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(() => {
                this.saveFormDraft(form);
            }, 1000);
        };

        // Listen for input changes
        form.addEventListener('input', handler);
        form.addEventListener('change', handler);

        // Clear draft on successful submit
        form.addEventListener('submit', () => {
            this.clearDraft(key);
        });

        this.observers.set(key, { form, handler });
    }

    saveFormDraft(form) {
        const key = this.getFormKey(form);
        const data = new FormData(form);
        const values = {};

        for (const [name, value] of data.entries()) {
            // Skip sensitive fields
            if (this.isSensitiveField(name)) continue;
            values[name] = value;
        }

        // Also capture checkbox/radio states
        form.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach(input => {
            if (!this.isSensitiveField(input.name)) {
                values[input.name] = input.checked ? input.value : null;
            }
        });

        this.drafts[key] = {
            data: values,
            timestamp: Date.now(),
            url: window.location.href
        };

        this.saveDrafts();
        this.showSaveIndicator('saved');
    }

    restoreCurrentDraft() {
        const form = document.querySelector('form[data-autosave]');
        if (!form) return;

        const key = this.getFormKey(form);
        const draft = this.drafts[key];

        if (!draft) return;

        // Check if draft is recent (within 24 hours)
        const age = Date.now() - draft.timestamp;
        if (age > 24 * 60 * 60 * 1000) {
            this.clearDraft(key);
            return;
        }

        // Ask user if they want to restore
        if (Object.keys(draft.data).length > 0) {
            this.showRestorePrompt(form, draft);
        }
    }

    showRestorePrompt(form, draft) {
        const timeAgo = this.getTimeAgo(draft.timestamp);
        
        const indicator = document.createElement('div');
        indicator.className = 'alert alert-soft-info alert-dismissible fade show mb-3';
        indicator.innerHTML = `
            <i class="bi bi-clock-history me-2"></i>
            You have an unsaved draft from <strong>${timeAgo}</strong>.
            <button type="button" class="btn btn-sm btn-primary ms-2" id="restoreDraftBtn">Restore Draft</button>
            <button type="button" class="btn btn-sm btn-outline-secondary ms-1" id="discardDraftBtn">Discard</button>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

        form.parentNode.insertBefore(indicator, form);

        document.getElementById('restoreDraftBtn').addEventListener('click', () => {
            this.restoreFormDraft(form, draft);
            indicator.remove();
        });

        document.getElementById('discardDraftBtn').addEventListener('click', () => {
            this.clearDraft(this.getFormKey(form));
            indicator.remove();
        });
    }

    restoreFormDraft(form, draft) {
        for (const [name, value] of Object.entries(draft.data)) {
            const input = form.querySelector(`[name="${name}"]`);
            if (!input) continue;

            if (input.type === 'checkbox' || input.type === 'radio') {
                input.checked = value !== null;
            } else if (input.tagName === 'SELECT') {
                input.value = value;
            } else {
                input.value = value;
            }

            // Trigger change event for any listeners
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        this.showSaveIndicator('saved');
        
        if (typeof Toast !== 'undefined') {
            Toast.success('Draft restored');
        }
    }

    clearDraft(key) {
        delete this.drafts[key];
        this.saveDrafts();
    }

    clearAllDrafts() {
        this.drafts = {};
        this.saveDrafts();
    }

    isSensitiveField(name) {
        const sensitive = ['password', 'token', 'csrf', '_token', 'secret', 'key'];
        return sensitive.some(s => name.toLowerCase().includes(s));
    }

    showSaveIndicator(status) {
        let indicator = document.querySelector('.autosave-indicator');
        
        if (!indicator) {
            indicator = document.createElement('span');
            indicator.className = 'autosave-indicator';
            
            const form = document.querySelector('form[data-autosave]');
            if (form) {
                const header = form.querySelector('.card-header, h2, h3, h4');
                if (header) {
                    header.appendChild(indicator);
                }
            }
        }

        indicator.className = `autosave-indicator ${status}`;
        
        const icons = {
            saving: '<i class="bi bi-arrow-repeat spin"></i> Saving...',
            saved: '<i class="bi bi-check-circle"></i> Draft saved',
            error: '<i class="bi bi-exclamation-circle"></i> Save failed'
        };

        indicator.innerHTML = icons[status] || '';

        // Auto-hide after 3 seconds
        if (status === 'saved') {
            setTimeout(() => {
                indicator.style.opacity = '0';
                setTimeout(() => indicator.remove(), 300);
            }, 3000);
        }
    }

    getTimeAgo(timestamp) {
        const seconds = Math.floor((Date.now() - timestamp) / 1000);
        
        if (seconds < 60) return 'just now';
        if (seconds < 3600) return `${Math.floor(seconds / 60)} minutes ago`;
        if (seconds < 86400) return `${Math.floor(seconds / 3600)} hours ago`;
        return `${Math.floor(seconds / 86400)} days ago`;
    }
}

// ─── Mobile Navigation Enhancer ───
class MobileNavEnhancer {
    constructor() {
        this.init();
    }

    init() {
        this.enhanceSidebarToggle();
        this.addSwipeGesture();
    }

    enhanceSidebarToggle() {
        const toggleBtn = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        if (!toggleBtn || !sidebar) return;

        // Close sidebar on link click (mobile)
        sidebar.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 992) {
                    sidebar.classList.remove('show');
                }
            });
        });

        // Close on overlay click
        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.remove('show');
            });
        }
    }

    addSwipeGesture() {
        const sidebar = document.getElementById('sidebar');
        if (!sidebar) return;

        let startX = 0;
        let startY = 0;

        document.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
            startY = e.touches[0].clientY;
        }, { passive: true });

        document.addEventListener('touchend', (e) => {
            const endX = e.changedTouches[0].clientX;
            const endY = e.changedTouches[0].clientY;
            const diffX = endX - startX;
            const diffY = endY - startY;

            // Swipe right from left edge to open sidebar
            if (startX < 30 && diffX > 80 && Math.abs(diffY) < 50) {
                sidebar.classList.add('show');
            }

            // Swipe left to close sidebar
            if (diffX < -80 && Math.abs(diffY) < 50 && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        }, { passive: true });
    }
}

// ─── Initialize All Enhancements ───
document.addEventListener('DOMContentLoaded', () => {
    // Initialize dark mode
    window.darkMode = new DarkModeManager();

    // Initialize breadcrumbs
    window.breadcrumbs = new BreadcrumbManager();

    // Initialize keyboard shortcuts
    window.keyboardShortcuts = new KeyboardShortcutsManager();

    // Initialize auto-save
    window.autoSave = new AutoSaveManager();

    // Initialize mobile nav
    window.mobileNav = new MobileNavEnhancer();

    // Add page fade-in animation
    document.querySelector('main.app-main')?.classList.add('page-fade-in');
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        DarkModeManager,
        BreadcrumbManager,
        KeyboardShortcutsManager,
        AutoSaveManager,
        MobileNavEnhancer
    };
}