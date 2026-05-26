document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.querySelector('[data-sidebar-toggle]');
    if (!toggle) {
        return;
    }

    toggle.addEventListener('click', function () {
        // Toggle both legacy and new state classes for compatibility
        document.body.classList.toggle('sidebar-collapsed');
        document.body.classList.toggle('sidebar-open');

        // Update aria-expanded state on the toggle button
        var expanded = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', (!expanded).toString());

        // Reflect sidebar visibility to aria-hidden
        var sidebar = document.querySelector('.admin-sidebar');
        if (sidebar) {
            sidebar.setAttribute('aria-hidden', expanded.toString());
        }
    });

    // Close the sidebar when clicking outside it (on the overlay) or when clicking a nav link
    document.addEventListener('click', function (event) {
        var isOpen = document.body.classList.contains('sidebar-collapsed') || document.body.classList.contains('sidebar-open');
        if (!isOpen) return;

        if (event.target.closest('.admin-sidebar') || event.target.closest('[data-sidebar-toggle]')) {
            return;
        }

        document.body.classList.remove('sidebar-collapsed');
        document.body.classList.remove('sidebar-open');

        // reset aria states
        toggle.setAttribute('aria-expanded', 'false');
        var sidebar = document.querySelector('.admin-sidebar');
        if (sidebar) sidebar.setAttribute('aria-hidden', 'true');
    });

    // Close on nav link click (mobile)
    var navLinks = document.querySelectorAll('.admin-nav .admin-nav-link');
    navLinks.forEach(function (lnk) {
        lnk.addEventListener('click', function () {
            if (document.body.classList.contains('sidebar-collapsed') || document.body.classList.contains('sidebar-open')) {
                document.body.classList.remove('sidebar-collapsed');
                document.body.classList.remove('sidebar-open');
                toggle.setAttribute('aria-expanded', 'false');
                var sidebar = document.querySelector('.admin-sidebar');
                if (sidebar) sidebar.setAttribute('aria-hidden', 'true');
            }
        });
    });
});
