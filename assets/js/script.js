// assets/js/script.js

document.addEventListener('DOMContentLoaded', function () {

    // ── Sidebar Toggle (Mobile) ──
    const hamburger = document.getElementById('hamburger');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (hamburger && sidebar) {
        hamburger.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            if (overlay) overlay.classList.toggle('active');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function () {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
        });
    }

    // ── Auto-dismiss alerts ──
    const alerts = document.querySelectorAll('.alert-custom');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.4s ease';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 400);
        }, 4000);
    });

    // ── Delete confirmation ──
    const deleteLinks = document.querySelectorAll('.confirm-delete');
    deleteLinks.forEach(function (link) {
        link.addEventListener('click', function (e) {
            if (!confirm('Are you sure you want to delete this record? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    // ── Set today's date as default for date inputs ──
    const dateInputs = document.querySelectorAll('input[type="date"]:not([value])');
    const today = new Date().toISOString().split('T')[0];
    dateInputs.forEach(function (input) {
        if (!input.value) input.value = today;
    });

    // ── Animate budget bars ──
    const bars = document.querySelectorAll('.budget-bar-fill[data-pct]');
    bars.forEach(function (bar) {
        const pct = parseFloat(bar.getAttribute('data-pct')) || 0;
        setTimeout(function () { bar.style.width = Math.min(pct, 100) + '%'; }, 100);
    });

    // ── Category mini-bars ──
    const miniBars = document.querySelectorAll('.category-mini-fill[data-pct]');
    miniBars.forEach(function (bar) {
        const pct = parseFloat(bar.getAttribute('data-pct')) || 0;
        setTimeout(function () { bar.style.width = Math.min(pct, 100) + '%'; }, 200);
    });

    // ── Active sidebar link ──
    const currentPath = window.location.pathname;
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(function (item) {
        const href = item.getAttribute('href');
        if (href && currentPath.includes(href.split('/').pop().replace('.php', ''))) {
            item.classList.add('active');
        }
    });

    // ── Form validation feedback ──
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const inputs = form.querySelectorAll('[required]');
            let valid = true;
            inputs.forEach(function (input) {
                if (!input.value.trim()) {
                    input.style.borderColor = '#EF4444';
                    input.style.boxShadow = '0 0 0 3px rgba(239,68,68,0.1)';
                    valid = false;
                } else {
                    input.style.borderColor = '';
                    input.style.boxShadow = '';
                }
            });
            if (!valid) {
                e.preventDefault();
                const msg = document.createElement('div');
                msg.className = 'alert-custom alert-danger';
                msg.innerHTML = '⚠️ Please fill in all required fields.';
                const existing = form.querySelector('.alert-custom');
                if (existing) existing.remove();
                form.prepend(msg);
            }
        });
    });

    // ── Topbar date ──
    const dateEl = document.getElementById('topbarDate');
    if (dateEl) {
        const now = new Date();
        dateEl.textContent = now.toLocaleDateString('en-IN', { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' });
    }

});
