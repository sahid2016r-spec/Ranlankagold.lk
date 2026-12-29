// Vision & Mission tab switching for about page
(function () {
  const tabs = document.querySelectorAll('.mv-tab');
  const panels = document.querySelectorAll('.mv-panel');
  if (tabs.length && panels.length) {
    // Always activate the first tab and panel on load
    tabs.forEach(function (btn, i) {
      if (i === 0) {
        btn.classList.add('is-active');
        btn.setAttribute('aria-selected', 'true');
        btn.setAttribute('tabindex', '0');
      } else {
        btn.classList.remove('is-active');
        btn.setAttribute('aria-selected', 'false');
        btn.setAttribute('tabindex', '-1');
      }
    });
    panels.forEach(function (panel, i) {
      if (i === 0) {
        panel.classList.add('is-active');
        panel.removeAttribute('hidden');
      } else {
        panel.classList.remove('is-active');
        panel.setAttribute('hidden', '');
      }
    });
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        const targetId = tab.getAttribute('data-target');
        const targetPanel = document.getElementById(targetId);
        if (!targetPanel) return;
        // Deactivate all tabs and panels
        tabs.forEach(function (btn) {
          btn.classList.remove('is-active');
          btn.setAttribute('aria-selected', 'false');
          btn.setAttribute('tabindex', '-1');
        });
        panels.forEach(function (panel) {
          panel.classList.remove('is-active');
          panel.setAttribute('hidden', '');
        });
        // Activate selected tab and panel
        tab.classList.add('is-active');
        tab.setAttribute('aria-selected', 'true');
        tab.setAttribute('tabindex', '0');
        targetPanel.classList.add('is-active');
        targetPanel.removeAttribute('hidden');
      });
    });
  }
})();
