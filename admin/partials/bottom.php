    </main>
  </div>
  <script<?php echo rl_csp_nonce_attr(); ?>>
    (function () {
      var body = document.body;
      var sidebar = document.getElementById('adminSidebar');
      var overlay = document.getElementById('adminSidebarOverlay');
      var toggle = document.getElementById('adminSidebarToggle');
      var closeBtn = document.getElementById('adminSidebarClose');

      if (!body || !sidebar || !overlay || !toggle || !closeBtn) return;

      var mobileQuery = window.matchMedia('(max-width: 991px)');

      var closeSidebar = function () {
        body.classList.remove('admin-sidebar-open');
        toggle.setAttribute('aria-expanded', 'false');
      };

      var openSidebar = function () {
        if (!mobileQuery.matches) return;
        body.classList.add('admin-sidebar-open');
        toggle.setAttribute('aria-expanded', 'true');
      };

      toggle.addEventListener('click', function () {
        if (body.classList.contains('admin-sidebar-open')) {
          closeSidebar();
        } else {
          openSidebar();
        }
      });

      closeBtn.addEventListener('click', closeSidebar);
      overlay.addEventListener('click', closeSidebar);

      sidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
          if (mobileQuery.matches) closeSidebar();
        });
      });

      window.addEventListener('resize', function () {
        if (!mobileQuery.matches) {
          closeSidebar();
        }
      });

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
          closeSidebar();
        }
      });
    })();
  </script>
</body>
</html>
