// EduNotes Portal — Modern Interactions Script

document.addEventListener('DOMContentLoaded', function () {

    // =====================================================
    // 1. Dark / Light Mode Theme Toggle
    // =====================================================
    const themeToggle = document.getElementById('theme-toggle');
    const themeToggleBtn = document.getElementById('theme-toggle-btn');
    const themeToggleIcon = document.getElementById('theme-toggle-icon');
    const storedTheme  = localStorage.getItem('edu-theme');
    const defaultTheme = storedTheme || 'light';

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('edu-theme', theme);
        if (themeToggle) themeToggle.checked = theme === 'dark';
        if (themeToggleIcon) {
            themeToggleIcon.className = theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
        }
    }

    applyTheme(defaultTheme);

    if (themeToggle) {
        themeToggle.addEventListener('change', function () {
            applyTheme(this.checked ? 'dark' : 'light');
        });
    }
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function () {
            const current = document.documentElement.getAttribute('data-theme') || 'light';
            applyTheme(current === 'dark' ? 'light' : 'dark');
        });
    }

    // Sidebar bottom account popover toggle
    const sidebarAccountToggle = document.getElementById('sidebarAccountToggle');
    const sidebarAccountMenu = document.getElementById('sidebarAccountMenu');
    if (sidebarAccountToggle && sidebarAccountMenu) {
        sidebarAccountToggle.addEventListener('click', function () {
            const isOpen = sidebarAccountMenu.classList.toggle('is-open');
            this.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // =====================================================
    // 2. Mobile Sidebar Toggle
    // =====================================================
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');

    let overlay = document.querySelector('.sidebar-overlay');
    if (!overlay && sidebar) {
        overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);
    }

    if (sidebarToggle && sidebar && overlay) {
        const toggle = () => {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
            document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
        };
        sidebarToggle.addEventListener('click', toggle);
        overlay.addEventListener('click', toggle);
    }

    // =====================================================
    // 3. Auto-fade Flash Messages (5 seconds)
    // =====================================================
    document.querySelectorAll('.alert-dismissible, .alert[data-autofade]').forEach(function (alert) {
        setTimeout(function () {
            if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                try { bootstrap.Alert.getOrCreateInstance(alert).close(); } catch(e) { alert.remove(); }
            } else {
                alert.style.transition = 'opacity 0.4s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 450);
            }
        }, 5000);
    });

    // =====================================================
    // 4. Live Table Search Filter
    // =====================================================
    const liveSearchInput = document.getElementById('live-search-input');
    const searchableTable = document.getElementById('searchable-table');

    if (liveSearchInput && searchableTable) {
        liveSearchInput.addEventListener('input', function () {
            const kw = this.value.toLowerCase().trim();
            let count = 0;

            searchableTable.querySelectorAll('tbody tr:not(.no-results-row)').forEach(row => {
                const match = row.innerText.toLowerCase().includes(kw);
                row.style.display = match ? '' : 'none';
                if (match) count++;
            });

            let noResult = searchableTable.querySelector('.no-results-row');
            if (count === 0 && kw) {
                if (!noResult) {
                    const cols = searchableTable.querySelectorAll('thead th').length || 5;
                    noResult = document.createElement('tr');
                    noResult.className = 'no-results-row';
                    noResult.innerHTML = `<td colspan="${cols}" class="text-center py-4" style="color: var(--text-muted);"><i class="bi bi-search me-2"></i>No records found matching "<strong>${kw}</strong>".</td>`;
                    searchableTable.querySelector('tbody').appendChild(noResult);
                }
                noResult.style.display = '';
            } else if (noResult) {
                noResult.style.display = 'none';
            }
        });
    }

    // =====================================================
    // 5. Password Visibility Toggles
    // =====================================================
    document.querySelectorAll('.password-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = this.previousElementSibling || this.closest('.password-field').querySelector('input');
            if (!input) return;
            const isVisible = input.type === 'text';
            input.type = isVisible ? 'password' : 'text';
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = isVisible ? 'bi bi-eye' : 'bi bi-eye-slash';
            }
            this.setAttribute('aria-pressed', !isVisible);
        });
    });

    // =====================================================
    // 6. Role Selector Tabs on Auth Pages
    // =====================================================
    const roleTabs   = document.querySelectorAll('.role-tab');
    const roleHint   = document.getElementById('role-hint');
    const emailInput = document.getElementById('email');

    if (roleTabs.length > 0) {
        roleTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                roleTabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');

                const role = this.dataset.role;
                updateRoleUI(role);
            });
        });

        function updateRoleUI(role) {
            const notices = document.querySelectorAll('.role-notice');
            notices.forEach(n => n.style.display = 'none');

            const target = document.getElementById('notice-' + role);
            if (target) target.style.display = '';

            if (emailInput) {
                const hints = {
                    student:  'e.g. student@university.edu',
                    lecturer: 'e.g. lecturer@university.edu',
                    admin:    'e.g. admin@university.edu'
                };
                emailInput.placeholder = hints[role] || 'Enter your email';
            }
        }

        // Initialise with first tab active
        const firstActive = document.querySelector('.role-tab.active');
        if (firstActive) updateRoleUI(firstActive.dataset.role);
    }

    // =====================================================
    // 7. Registration Form Password Validation
    // =====================================================
    const regForm    = document.getElementById('registration-form');
    const regPass    = document.getElementById('reg-password');
    const regConfirm = document.getElementById('reg-confirm-password');

    if (regForm && regPass && regConfirm) {
        regConfirm.addEventListener('input', function () {
            if (this.value && this.value !== regPass.value) {
                this.setCustomValidity('Passwords do not match.');
                this.style.borderColor = 'var(--accent-rose)';
            } else {
                this.setCustomValidity('');
                this.style.borderColor = '';
            }
        });

        regForm.addEventListener('submit', function (e) {
            if (regPass.value !== regConfirm.value) {
                e.preventDefault();
                regConfirm.setCustomValidity('Passwords do not match.');
                regConfirm.reportValidity();
            }
        });
    }

    // =====================================================
    // 8. Stat Card Number Count-Up Animation
    // =====================================================
    document.querySelectorAll('.stat-value[data-count]').forEach(function (el) {
        const target = parseInt(el.getAttribute('data-count'), 10);
        if (isNaN(target) || target === 0) return;
        let current = 0;
        const step  = Math.ceil(target / 30);
        const timer = setInterval(function () {
            current = Math.min(current + step, target);
            el.textContent = current.toLocaleString();
            if (current >= target) clearInterval(timer);
        }, 30);
    });

});

// Global delete confirmation handler
function confirmDelete(msg) {
    return confirm(msg || 'Are you sure you want to delete this record? This action cannot be undone.');
}
