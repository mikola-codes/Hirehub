/**
 * HireHub - Theme Switcher & Dashboard Interactions
 */

(function() {
  'use strict';

  // Toggle Theme Function
  function setTheme(theme) {
    document.documentElement.setAttribute('data-bs-theme', theme);
    localStorage.setItem('hirehub_theme', theme);

    // Update Theme Toggle Icons if present
    const icons = document.querySelectorAll('.hh-theme-icon');
    icons.forEach(icon => {
      if (theme === 'dark') {
        icon.classList.remove('bi-moon-stars');
        icon.classList.add('bi-sun');
      } else {
        icon.classList.remove('bi-sun');
        icon.classList.add('bi-moon-stars');
      }
    });

    // Optionally notify backend if logged in
    const basePath = document.body.dataset.base || '/hirehub';
    fetch(`${basePath}/actions/theme-toggle.php`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      body: `theme=${encodeURIComponent(theme)}`
    }).catch(() => {
      // Ignore background persistence errors
    });
  }

  // Initialize theme controls once DOM is ready
  document.addEventListener('DOMContentLoaded', function() {
    const currentTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
    
    // Set initial icon state
    const icons = document.querySelectorAll('.hh-theme-icon');
    icons.forEach(icon => {
      if (currentTheme === 'dark') {
        icon.classList.remove('bi-moon-stars');
        icon.classList.add('bi-sun');
      } else {
        icon.classList.remove('bi-sun');
        icon.classList.add('bi-moon-stars');
      }
    });

    // Attach click listener to theme toggles
    const toggleButtons = document.querySelectorAll('.hh-theme-toggle');
    toggleButtons.forEach(btn => {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        const activeTheme = document.documentElement.getAttribute('data-bs-theme');
        const nextTheme = activeTheme === 'dark' ? 'light' : 'dark';
        setTheme(nextTheme);
      });
    });

    // Sidebar Drawer / Collapse Toggle (Desktop & Mobile)
    const sidebarToggle = document.getElementById('hhSidebarToggle');
    const sidebar = document.querySelector('.hh-sidebar');
    const mainContent = document.querySelector('.hh-main-content');
    if (sidebarToggle && sidebar) {
      sidebarToggle.addEventListener('click', function() {
        if (window.innerWidth < 992) {
          sidebar.classList.toggle('show');
        } else {
          sidebar.classList.toggle('collapsed');
          if (mainContent) mainContent.classList.toggle('expanded');
        }
      });

      // Close sidebar when clicking outside on mobile
      document.addEventListener('click', function(e) {
        if (window.innerWidth < 992 && !sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
          sidebar.classList.remove('show');
        }
      });
    }

    // Global Form Submit Loading Spinner (prevents double-clicks)
    document.querySelectorAll('form[method="POST"], form[method="post"]').forEach(form => {
      form.addEventListener('submit', function() {
        const btn = form.querySelector('button[type="submit"]:not([data-no-spinner])');
        if (btn && !btn.disabled) {
          btn.disabled = true;
          const originalText = btn.innerHTML;
          btn.dataset.originalText = originalText;
          btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Processing...';
        }
      });
    });
  });
})();
