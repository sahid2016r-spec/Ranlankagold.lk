<nav class="navbar custom-navbar">
  <div class="container-fluid">
    <div class="navbar-wrapper">

      <!-- LEFT: LOGO -->
      <a class="navbar-brand" href="index.php">
        <img src="assets/images/logo/ranlanka-gold-wide-logo.png?v=20260603" alt="Ran Lanka Logo" class="logo-img">
      </a>

      <!-- CENTER: MENU -->
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link<?php if($currentScript==='index'){echo ' active';} ?>" href="index.php">Home</a>
        </li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="services.php" role="button" data-bs-toggle="dropdown">
            Services
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="services.php">All Services</a></li>
            <li><a class="dropdown-item" href="gold.php">Cash for Gold</a></li>
            <li><a class="dropdown-item" href="diamond.php">Cash for Diamonds</a></li>
            <li><a class="dropdown-item" href="silver.php">Cash for Silver</a></li>
            <li><a class="dropdown-item" href="brand-watches.php">Luxury Watches</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="gold-buying.php">Gold Buying Guide</a></li>
            <li><a class="dropdown-item" href="old-gold.php">Old Gold</a></li>
            <li><a class="dropdown-item" href="free-gold-testing.php">Gold Testing</a></li>
            <li><a class="dropdown-item" href="online-gold-selling.php">Online Selling</a></li>
          </ul>
        </li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="branches.php" role="button" data-bs-toggle="dropdown">
            Branches
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="branches.php">View All</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="bambalapitiya-branch.php"><i class="bi bi-geo-alt me-1"></i>Bambalapitiya (Head Office)</a></li>
            
            <li><a class="dropdown-item" href="rajagiriya-branch.php"><i class="bi bi-geo-alt me-1"></i>Rajagiriya</a></li>
            <li><a class="dropdown-item" href="nawala-branch.php"><i class="bi bi-geo-alt me-1"></i>Nawala</a></li>
            <li><a class="dropdown-item" href="kohuwala-branch.php"><i class="bi bi-geo-alt me-1"></i>Kohuwala</a></li>
            <li><a class="dropdown-item" href="dehiwala-branch.php"><i class="bi bi-geo-alt me-1"></i>Dehiwala</a></li>
            
            <li><a class="dropdown-item" href="wellawatte-branch.php"><i class="bi bi-geo-alt me-1"></i>Wellawatte</a></li>
            <li><a class="dropdown-item" href="bandaragama-branch.php"><i class="bi bi-geo-alt me-1"></i>Bandaragama</a></li>
           
          </ul>
        </li>

        <li class="nav-item">
          <a class="nav-link<?php if($currentScript==='about'){echo ' active';} ?>" href="about.php">About</a>
        </li>

        <li class="nav-item">
          <a class="nav-link<?php if($currentScript==='team'){echo ' active';} ?>" href="team.php">Team</a>
        </li>

        <li class="nav-item">
          <a class="nav-link<?php if($currentScript==='promises'){echo ' active';} ?>" href="promises.php">Promises</a>
        </li>

        <li class="nav-item">
          <a class="nav-link<?php if($currentScript==='blogs'){echo ' active';} ?>" href="blogs.php">Blogs</a>
        </li>
        <li class="nav-item">
          <a class="nav-link<?php if($currentScript==='contact'){echo ' active';} ?>" href="contact.php">Contact</a>
        </li>
      </ul>

      <!-- Service Quick Links -->
      <div class="service-box-list" style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 24px;">
        <a href="gold-buying.php" class="service-box" style="display: flex; align-items: center; gap: 10px; padding: 12px; background: #D4CBC4; border-radius: 8px; text-decoration: none; color: #5a0336; font-weight: 500; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
          <i class="bi bi-cash-coin" style="font-size: 1.4em;"></i>
          <span>Gold Buying</span>
        </a>
        <a href="old-gold.php" class="service-box" style="display: flex; align-items: center; gap: 10px; padding: 12px; background: #f0f9ff; border-radius: 8px; text-decoration: none; color: #007b8a; font-weight: 500; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
          <i class="bi bi-gem" style="font-size: 1.4em;"></i>
          <span>Old Gold</span>
        </a>
        <a href="free-gold-testing.php" class="service-box" style="display: flex; align-items: center; gap: 10px; padding: 12px; background: #e8f5e9; border-radius: 8px; text-decoration: none; color: #388e3c; font-weight: 500; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
          <i class="bi bi-search" style="font-size: 1.4em;"></i>
          <span>Free Gold Testing</span>
        </a>
        <a href="online-gold-selling.php" class="service-box" style="display: flex; align-items: center; gap: 10px; padding: 12px; background: #e3f2fd; border-radius: 8px; text-decoration: none; color: #1976d2; font-weight: 500; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
          <i class="bi bi-globe" style="font-size: 1.4em;"></i>
          <span>Online Gold Selling</span>
        </a>
      </div>

      <div class="navbar-actions">
        <!-- RIGHT: LOCATION -->
        <div class="nav-right">
          <div class="location-box">
            <i class="bi bi-geo-alt-fill location-icon"></i>
            <span class="location-text">Sri Lanka</span>
            <img src="assets/images/logo/sri-lanka.png" class="flag-icon" alt="Sri Lanka">
          </div>
        </div>

        <button
          class="nav-toggle"
          type="button"
          aria-label="Open navigation"
          aria-expanded="false"
          aria-controls="mobileNavPanel">
          <span></span>
          <span></span>
          <span></span>
        </button>
      </div>
    </div>

    <div class="mobile-nav-backdrop" hidden></div>

    <button
      class="mobile-menu-fab"
      type="button"
      aria-label="Open navigation menu"
      aria-controls="mobileNavPanel"
      aria-expanded="false">
      <i class="bi bi-list"></i>
      <span>Menu</span>
    </button>

    <div id="mobileNavPanel" class="mobile-nav-panel" aria-hidden="true" hidden>
      <div class="mobile-nav-header">
        <strong>Navigation</strong>
        <button class="mobile-nav-close" type="button" aria-label="Close navigation">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <a class="mobile-nav-link" href="index.php">Home</a>

      <details class="mobile-nav-group">
        <summary>Services</summary>
        <div class="mobile-nav-submenu">
          <a href="services.php">All Services</a>
          <a href="gold-buying.php">Gold Buying</a>
          <a href="old-gold.php">Old Gold</a>
          <a href="free-gold-testing.php">Gold Testing</a>
          <a href="online-gold-selling.php">Online Selling</a>
        </div>
      </details>

      <details class="mobile-nav-group">
        <summary>Branches</summary>
        <div class="mobile-nav-submenu mobile-branch-list">
          <a href="branches.php">View All</a>
          <a href="bambalapitiya-branch.php">Bambalapitiya (Head Office)</a>
          <a href="sea-street-branch.php">Sea Street</a>
          <a href="kollupitiya-branch.php">Kollupitiya</a>
          <a href="rajagiriya-branch.php">Rajagiriya</a>
          <a href="nawala-branch.php">Nawala</a>
          <a href="kohuwala-branch.php">Kohuwala</a>
          <a href="dehiwala-branch.php">Dehiwala</a>
          <a href="maharagama-branch.php">Maharagama</a>
          <a href="wellawatte-branch.php">Wellawatte</a>
          <a href="bandaragama-branch.php">Bandaragama</a>
        </div>
      </details>

      <a class="mobile-nav-link" href="about.php">About</a>
      <a class="mobile-nav-link" href="team.php">Team</a>
      <a class="mobile-nav-link" href="promises.php">Promises</a>
      <a class="mobile-nav-link" href="contact.php">Contact</a>
    </div>
  </div>
</nav>

<script>
  (function () {
    const navbar = document.querySelector('.custom-navbar');
    if (!navbar) return;

    const toggles = navbar.querySelectorAll('.nav-toggle, .mobile-menu-fab');
    const panel = navbar.querySelector('.mobile-nav-panel');
    const backdrop = navbar.querySelector('.mobile-nav-backdrop');
    const closeButton = navbar.querySelector('.mobile-nav-close');
    if (!toggles.length || !panel || !backdrop || !closeButton) return;

    const closeMenu = () => {
      navbar.classList.remove('is-menu-open');
      document.body.classList.remove('nav-menu-open');
      toggles.forEach(function (toggle) {
        toggle.setAttribute('aria-expanded', 'false');
      });
      panel.setAttribute('aria-hidden', 'true');
      backdrop.hidden = true;
      panel.hidden = true;
    };

    const openMenu = () => {
      backdrop.hidden = false;
      panel.hidden = false;
      navbar.classList.add('is-menu-open');
      document.body.classList.add('nav-menu-open');
      toggles.forEach(function (toggle) {
        toggle.setAttribute('aria-expanded', 'true');
      });
      panel.setAttribute('aria-hidden', 'false');
    };

    toggles.forEach(function (toggle) {
      toggle.addEventListener('click', function () {
        if (navbar.classList.contains('is-menu-open')) closeMenu();
        else openMenu();
      });
    });

    closeButton.addEventListener('click', closeMenu);
    backdrop.addEventListener('click', closeMenu);

    panel.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') closeMenu();
    });

    document.addEventListener('click', function (event) {
      if (!navbar.classList.contains('is-menu-open')) return;
      if (!navbar.contains(event.target)) closeMenu();
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth > 991) closeMenu();
    });
  })();
</script>
