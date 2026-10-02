/**
 * Kuberam Infotech - Application UI Controller
 * Handles theme persistence, sidebar toggles, toast notifications, confirm dialogs, and table filters.
 */

(function () {
  'use strict';

  // --- Theme Manager ---
  const THEME_KEY = 'kuberam_theme_pref';

  function getStoredTheme() {
    return localStorage.getItem(THEME_KEY) || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  }

  function setTheme(theme) {
    document.documentElement.setAttribute('data-bs-theme', theme);
    localStorage.setItem(THEME_KEY, theme);
    updateThemeIcon(theme);
  }

  function updateThemeIcon(theme) {
    const btn = document.getElementById('theme-toggle-btn');
    if (!btn) return;
    const icon = btn.querySelector('i');
    if (!icon) return;
    if (theme === 'dark') {
      icon.className = 'bi bi-sun-fill text-warning';
      btn.setAttribute('title', 'Switch to Light Mode');
    } else {
      icon.className = 'bi bi-moon-stars-fill text-body-secondary';
      btn.setAttribute('title', 'Switch to Dark Mode');
    }
  }

  // Initialize theme before DOM renders fully
  const initialTheme = getStoredTheme();
  document.documentElement.setAttribute('data-bs-theme', initialTheme);

  document.addEventListener('DOMContentLoaded', function () {
    updateThemeIcon(initialTheme);

    // --- Sidebar Toggle ---
    const sidebar = document.getElementById('app-sidebar');
    const desktopToggleBtn = document.getElementById('sidebar-toggle-btn');
    const mobileToggleBtn = document.getElementById('mobile-sidebar-toggle');
    const mobileOverlay = document.getElementById('sidebar-mobile-overlay');
    let mobileTrigger = null;

    if (sidebar) {
      const isCollapsed = localStorage.getItem('kuberam_sidebar_collapsed') === 'true';
      if (isCollapsed && window.innerWidth >= 992) {
        sidebar.classList.add('collapsed');
        if (desktopToggleBtn) desktopToggleBtn.setAttribute('aria-expanded', 'false');
      }
      if (window.innerWidth < 992) {
        sidebar.setAttribute('aria-hidden', 'true');
      }

      if (desktopToggleBtn) {
        desktopToggleBtn.addEventListener('click', function () {
          sidebar.classList.toggle('collapsed');
          localStorage.setItem('kuberam_sidebar_collapsed', sidebar.classList.contains('collapsed'));
          desktopToggleBtn.setAttribute('aria-expanded', String(!sidebar.classList.contains('collapsed')));
        });
      }

      function closeMobileSidebar(restoreFocus) {
        sidebar.classList.remove('show-mobile');
        sidebar.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        if (mobileOverlay) {
          mobileOverlay.classList.add('d-none');
          mobileOverlay.setAttribute('aria-hidden', 'true');
        }
        if (mobileToggleBtn) mobileToggleBtn.setAttribute('aria-expanded', 'false');
        if (restoreFocus && mobileTrigger) mobileTrigger.focus();
      }

      function openMobileSidebar(trigger) {
        mobileTrigger = trigger;
        sidebar.classList.add('show-mobile');
        sidebar.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        if (mobileOverlay) {
          mobileOverlay.classList.remove('d-none');
          mobileOverlay.setAttribute('aria-hidden', 'false');
        }
        if (mobileToggleBtn) mobileToggleBtn.setAttribute('aria-expanded', 'true');
        const firstLink = sidebar.querySelector('a, button');
        if (firstLink) firstLink.focus();
      }

      if (mobileToggleBtn) {
        mobileToggleBtn.addEventListener('click', function () {
          if (sidebar.classList.contains('show-mobile')) {
            closeMobileSidebar(true);
          } else {
            openMobileSidebar(mobileToggleBtn);
          }
        });
      }

      if (mobileOverlay) {
        mobileOverlay.addEventListener('click', function () {
          closeMobileSidebar(true);
        });
      }

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && sidebar.classList.contains('show-mobile')) {
          closeMobileSidebar(true);
        }
        if (event.key === 'Tab' && sidebar.classList.contains('show-mobile')) {
          const focusableItems = Array.from(sidebar.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'));
          if (focusableItems.length === 0) return;
          const firstItem = focusableItems[0];
          const lastItem = focusableItems[focusableItems.length - 1];
          if (event.shiftKey && document.activeElement === firstItem) {
            event.preventDefault();
            lastItem.focus();
          } else if (!event.shiftKey && document.activeElement === lastItem) {
            event.preventDefault();
            firstItem.focus();
          }
        }
      });

      window.addEventListener('resize', function () {
        if (window.innerWidth >= 992 && sidebar.classList.contains('show-mobile')) {
          closeMobileSidebar(false);
        }
        if (window.innerWidth >= 992) {
          sidebar.removeAttribute('aria-hidden');
        } else if (!sidebar.classList.contains('show-mobile')) {
          sidebar.setAttribute('aria-hidden', 'true');
        }
      });
    }

    // --- Dynamic Table Search Filter ---
    const tableSearchInputs = document.querySelectorAll('[data-table-search]');
    tableSearchInputs.forEach(input => {
      const targetTableId = input.getAttribute('data-table-search');
      const table = document.getElementById(targetTableId);
      if (!table) return;

      input.addEventListener('input', function () {
        const query = this.value.toLowerCase().trim();
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
          const text = row.textContent.toLowerCase();
          row.style.display = text.includes(query) ? '' : 'none';
        });
      });
    });

    // --- Confirmation Dialog Handler (Replaces browser localhost popups) ---
    document.addEventListener('click', function (e) {
      const confirmBtn = e.target.closest('[data-confirm]');
      if (!confirmBtn) return;

      if (confirmBtn.getAttribute('data-confirmed') === 'true') return;

      e.preventDefault();
      e.stopPropagation();

      const msg = confirmBtn.getAttribute('data-confirm') || 'Are you sure you want to perform this action?';
      const title = confirmBtn.getAttribute('data-confirm-title') || 'Confirm Action';

      window.showConfirm(msg, function () {
        confirmBtn.setAttribute('data-confirmed', 'true');
        if (confirmBtn.tagName === 'A' && confirmBtn.href) {
          window.location.href = confirmBtn.href;
        } else if (confirmBtn.type === 'submit' && confirmBtn.form) {
          confirmBtn.form.submit();
        } else {
          confirmBtn.click();
        }
      }, title);
    }, true);
  });

  // --- Global Custom Confirmation Modal Helper ---
  window.showConfirm = function (message, onConfirm, title = 'Confirm Action', okBtnText = 'Confirm', okBtnClass = 'btn-primary') {
    const modalEl = document.getElementById('globalConfirmModal');
    if (!modalEl) {
      if (confirm(message)) onConfirm();
      return;
    }

    const titleEl = document.getElementById('globalConfirmTitle');
    const msgEl = document.getElementById('globalConfirmMessage');
    const okBtn = document.getElementById('globalConfirmOkBtn');

    if (titleEl) titleEl.textContent = title;
    if (msgEl) msgEl.textContent = message;
    if (okBtn) {
      okBtn.textContent = okBtnText;
      okBtn.className = 'btn rounded-3 px-4 fw-semibold ' + okBtnClass;

      const newOkBtn = okBtn.cloneNode(true);
      okBtn.parentNode.replaceChild(newOkBtn, okBtn);

      newOkBtn.addEventListener('click', function () {
        if (window.bootstrap && bootstrap.Modal) {
          const bsModal = bootstrap.Modal.getInstance(modalEl);
          if (bsModal) bsModal.hide();
        }
        if (typeof onConfirm === 'function') onConfirm();
      });
    }

    if (window.bootstrap && bootstrap.Modal) {
      const bsModal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
      bsModal.show();
    }
  };

  // --- Global Toast Notification Helper ---
  window.showToast = function (message, type = 'info', title = 'Notification') {
    let toastContainer = document.getElementById('app-toast-container');
    if (!toastContainer) {
      toastContainer = document.createElement('div');
      toastContainer.id = 'app-toast-container';
      toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
      toastContainer.style.zIndex = '1090';
      document.body.appendChild(toastContainer);
    }

    const toastId = 'toast-' + Date.now();
    const bgClass = type === 'success' ? 'bg-success text-white' :
                    type === 'error' || type === 'danger' ? 'bg-danger text-white' :
                    type === 'warning' ? 'bg-warning text-dark' : 'bg-primary text-white';

    const toastHtml = `
      <div id="${toastId}" class="toast align-items-center ${bgClass} border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
          <div class="toast-body font-sans">
            <strong>${title}:</strong> ${message}
          </div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
      </div>
    `;

    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    const toastEl = document.getElementById(toastId);
    if (window.bootstrap && bootstrap.Toast) {
      const bsToast = new bootstrap.Toast(toastEl, { delay: 5500 });
      bsToast.show();
    }
  };

  // --- Global Password Field Toggle Handler ---
  document.addEventListener('click', function (e) {
    const toggleBtn = e.target.closest('.password-toggle-btn');
    if (!toggleBtn) return;

    const container = toggleBtn.closest('.input-icon-wrapper, .input-group, .position-relative') || toggleBtn.parentElement;
    const input = container ? container.querySelector('input[type="password"], input[type="text"]') : null;

    if (!input) return;

    const isPassword = (input.getAttribute('type') === 'password');
    input.setAttribute('type', isPassword ? 'text' : 'password');

    const icon = toggleBtn.querySelector('i');
    if (icon) {
      icon.className = isPassword ? 'bi bi-eye-slash-fill' : 'bi bi-eye-fill';
    }

    const labelText = isPassword ? 'Hide password' : 'Show password';
    toggleBtn.setAttribute('aria-label', labelText);
    toggleBtn.setAttribute('title', labelText);
  });

  // --- Inactivity Timeout Watchdog (1 Hour) ---
  (function () {
    const INACTIVITY_LIMIT = 3600 * 1000; // 1 hour in ms
    let inactivityTimer;

    function resetInactivityTimer() {
      clearTimeout(inactivityTimer);
      inactivityTimer = setTimeout(function () {
        if (document.getElementById('app-content')) {
          const redirect = window.location.pathname.includes('/view/') ? '../index.php?msg=timeout' : 'index.php?msg=timeout';
          window.location.href = redirect;
        }
      }, INACTIVITY_LIMIT);
    }

    document.addEventListener('mousemove', resetInactivityTimer, { passive: true });
    document.addEventListener('keydown', resetInactivityTimer, { passive: true });
    document.addEventListener('click', resetInactivityTimer, { passive: true });
    document.addEventListener('scroll', resetInactivityTimer, { passive: true });
    resetInactivityTimer();
  })();
})();
