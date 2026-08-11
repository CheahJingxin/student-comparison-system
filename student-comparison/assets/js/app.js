/**
 * app.js
 * Shared behaviour across all pages: sidebar toggle (mobile),
 * dark/light theme toggle, and language switcher.
 */
(function () {
  const sidebar = document.getElementById('appSidebar');
  const sidebarToggle = document.getElementById('sidebarToggle');
  if (sidebarToggle) {
    sidebarToggle.addEventListener('click', () => sidebar.classList.toggle('show'));
  }

  const themeToggle = document.getElementById('themeToggle');
  if (themeToggle) {
    themeToggle.addEventListener('click', async () => {
      const html = document.documentElement;
      const newTheme = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
      html.setAttribute('data-bs-theme', newTheme);
      themeToggle.querySelector('i').className = 'fa-solid ' + (newTheme === 'dark' ? 'fa-sun' : 'fa-moon');
      try {
        await fetch('ajax/preferences.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `action=set_theme&theme=${newTheme}&csrf_token=${encodeURIComponent(window.CSRF_TOKEN)}`,
        });
      } catch (e) { /* non-fatal */ }
    });
  }

  const languageSwitch = document.getElementById('languageSwitch');
  if (languageSwitch) {
    languageSwitch.addEventListener('change', async () => {
      const lang = languageSwitch.value;
      try {
        await fetch('ajax/preferences.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `action=set_language&language=${lang}&csrf_token=${encodeURIComponent(window.CSRF_TOKEN)}`,
        });
        window.location.reload();
      } catch (e) {
        console.error('Language switch failed', e);
      }
    });
  }
})();
