import './bootstrap';

/**
 * Bonamu Admin Interactive Shell & UI Helpers
 * Vanilla JS — isolated from Bootstrap 5 used by non-admin layouts.
 */
document.addEventListener('DOMContentLoaded', () => {
    initSidebarDrawer();
    initThemeToggle();
    initDropdowns();
    initAlertDismiss();
    initModals();
    initClientSearch();
});

function initSidebarDrawer() {
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('open-sidebar-btn');
    const closeBtn = document.getElementById('close-sidebar-btn');

    if (!sidebar || !backdrop) return;

    const openSidebar = () => {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
        document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
    };

    const closeSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
        document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
    };

    openBtn?.addEventListener('click', openSidebar);
    closeBtn?.addEventListener('click', closeSidebar);
    backdrop.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !sidebar.classList.contains('-translate-x-full')) {
            closeSidebar();
        }
    });
}

function initThemeToggle() {
    const toggleBtn = document.getElementById('btnDarkMode');
    if (!toggleBtn) return;

    const iconEl = toggleBtn.querySelector('[data-theme-icon]');
    const syncIcon = () => {
        const isDark = document.documentElement.classList.contains('dark');
        if (iconEl) {
            iconEl.textContent = isDark ? 'light_mode' : 'dark_mode';
        }
        toggleBtn.setAttribute('aria-pressed', String(isDark));
    };

    syncIcon();

    toggleBtn.addEventListener('click', () => {
        const isDark = document.documentElement.classList.toggle('dark');
        try {
            localStorage.setItem('bonamu_admin_theme', isDark ? 'dark' : 'light');
        } catch {
            // Ignore storage restrictions
        }
        syncIcon();
    });
}

function initDropdowns() {
    const closeAllDropdowns = (exceptContainer = null) => {
        document.querySelectorAll('[data-dropdown]').forEach((container) => {
            if (container === exceptContainer) return;
            const btn = container.querySelector('[data-dropdown-toggle]');
            const menu = container.querySelector('[data-dropdown-menu]');
            if (menu && !menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                btn?.setAttribute('aria-expanded', 'false');
            }
        });
    };

    document.addEventListener('click', (event) => {
        const toggleBtn = event.target.closest('[data-dropdown-toggle]');
        if (toggleBtn) {
            const container = toggleBtn.closest('[data-dropdown]');
            const menu = container?.querySelector('[data-dropdown-menu]');
            if (!container || !menu) return;

            const willOpen = menu.classList.contains('hidden');
            closeAllDropdowns(container);
            menu.classList.toggle('hidden', !willOpen);
            toggleBtn.setAttribute('aria-expanded', String(willOpen));
            return;
        }

        if (!event.target.closest('[data-dropdown]')) {
            closeAllDropdowns();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllDropdowns();
        }
    });
}

function initAlertDismiss() {
    document.addEventListener('click', (event) => {
        const dismissBtn = event.target.closest('[data-alert-dismiss]');
        if (!dismissBtn) return;

        const alertEl = dismissBtn.closest('[data-alert]');
        if (alertEl) {
            alertEl.remove();
        }
    });
}

function initModals() {
    const openModal = (modalEl) => {
        if (!modalEl) return;
        modalEl.classList.remove('hidden');
        modalEl.setAttribute('aria-hidden', 'false');
    };

    const closeModal = (modalEl) => {
        if (!modalEl) return;
        modalEl.classList.add('hidden');
        modalEl.setAttribute('aria-hidden', 'true');
    };

    window.BonamuAdminModal = {
        open(id) {
            openModal(document.getElementById(id));
        },
        close(id) {
            closeModal(document.getElementById(id));
        },
    };

    document.addEventListener('click', (event) => {
        const openTrigger = event.target.closest('[data-modal-open]');
        if (openTrigger) {
            const targetId = openTrigger.getAttribute('data-modal-open');
            openModal(document.getElementById(targetId));
            return;
        }

        const closeTrigger = event.target.closest('[data-modal-close]');
        if (closeTrigger) {
            const targetId = closeTrigger.getAttribute('data-modal-close');
            const modalEl = targetId
                ? document.getElementById(targetId)
                : closeTrigger.closest('[data-modal]');
            closeModal(modalEl);
            return;
        }

        const backdrop = event.target.matches('[data-modal]') ? event.target : null;
        if (backdrop) {
            closeModal(backdrop);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('[data-modal]:not(.hidden)').forEach((modalEl) => {
                closeModal(modalEl);
            });
        }
    });
}

function initClientSearch() {
    document.querySelectorAll('[data-search-input]').forEach((inputEl) => {
        const rowSelector = inputEl.getAttribute('data-search-input');
        if (!rowSelector) return;

        inputEl.addEventListener('input', (event) => {
            const query = event.target.value.toLowerCase().trim();
            document.querySelectorAll(rowSelector).forEach((row) => {
                const text = row.textContent.toLowerCase();
                row.classList.toggle('hidden', query !== '' && !text.includes(query));
            });
        });
    });
}
