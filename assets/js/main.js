// Certificate Gallery Lightbox logic
document.addEventListener('DOMContentLoaded', function () {
  var certImages = [
    'assets/images/certificates/1.png',
    'assets/images/certificates/2.png',
    'assets/images/certificates/3.png',
    'assets/images/certificates/4.png'
  ];
  var grid = document.getElementById('certThumbGrid');
  if (!grid) return;
  var thumbBtns = grid.querySelectorAll('.cert-thumb-btn');
  var autoTimer = null;
  var current = 0;
  var highlight = function (index) {
    current = (index + certImages.length) % certImages.length;
    for (var i = 0; i < thumbBtns.length; i++) {
      thumbBtns[i].classList.toggle('is-active', i === current);
    }
  };
  var startAuto = function () {
    stopAuto();
    autoTimer = setInterval(function () { highlight(current + 1); }, 2800);
  };
  var stopAuto = function () {
    if (autoTimer) { clearInterval(autoTimer); autoTimer = null; }
  };
  grid.addEventListener('mouseenter', stopAuto);
  grid.addEventListener('mouseleave', startAuto);
  startAuto();
  // Protected Lightbox
  var lightbox = document.getElementById('certLightbox');
  var lightboxImg = document.getElementById('certLightboxImg');
  var lightboxClose = document.getElementById('certLightboxClose');
  var lightboxBackdrop = document.getElementById('certLightboxBackdrop');
  var lightboxCounter = document.getElementById('certLightboxCounter');
  var lbPrev = document.getElementById('certLightboxPrev');
  var lbNext = document.getElementById('certLightboxNext');
  if (!lightbox || !lightboxImg) return;
  var lbCurrent = 0;
  var updateLightbox = function () {
    lightboxImg.src = certImages[lbCurrent];
    if (lightboxCounter) lightboxCounter.textContent = (lbCurrent + 1) + ' / ' + certImages.length;
  };
  var openLightbox = function (index) {
    lbCurrent = (index + certImages.length) % certImages.length;
    updateLightbox();
    lightbox.classList.add('is-open');
    lightbox.setAttribute('aria-hidden', 'false');
    document.body.classList.add('lightbox-open');
    stopAuto();
  };
  var closeLightbox = function () {
    lightbox.classList.remove('is-open');
    lightbox.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('lightbox-open');
    lightboxImg.src = '';
    startAuto();
  };
  var lbGoTo = function (index) {
    lbCurrent = (index + certImages.length) % certImages.length;
    updateLightbox();
  };
  grid.addEventListener('click', function (e) {
    var btn = e.target.closest('.cert-thumb-btn');
    if (!btn) return;
    var idx = parseInt(btn.getAttribute('data-cert-index'), 10);
    if (Number.isFinite(idx)) openLightbox(idx);
  });
  if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
  if (lightboxBackdrop) lightboxBackdrop.addEventListener('click', closeLightbox);
  if (lbPrev) lbPrev.addEventListener('click', function () { lbGoTo(lbCurrent - 1); });
  if (lbNext) lbNext.addEventListener('click', function () { lbGoTo(lbCurrent + 1); });
  document.addEventListener('keydown', function (e) {
    if (!lightbox.classList.contains('is-open')) return;
    if (e.key === 'Escape') { closeLightbox(); return; }
    if (e.key === 'ArrowLeft') { lbGoTo(lbCurrent - 1); return; }
    if (e.key === 'ArrowRight') { lbGoTo(lbCurrent + 1); }
  });
});
// CEO image popup logic
document.addEventListener('DOMContentLoaded', function () {
  const trigger = document.getElementById('ceoPhotoTrigger');
  const lightbox = document.getElementById('ceoImageLightbox');
  const closeBtn = document.getElementById('ceoLightboxClose');
  if (!trigger || !lightbox || !closeBtn) return;
  const openPopup = function () {
    lightbox.classList.add('is-open');
    lightbox.setAttribute('aria-hidden', 'false');
    document.body.classList.add('lightbox-open');
  };
  const closePopup = function () {
    lightbox.classList.remove('is-open');
    lightbox.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('lightbox-open');
  };
  trigger.addEventListener('click', openPopup);
  closeBtn.addEventListener('click', closePopup);
  lightbox.addEventListener('click', function (event) {
    if (event.target && event.target.getAttribute('data-close-lightbox') === 'true') {
      closePopup();
    }
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && lightbox.classList.contains('is-open')) {
      closePopup();
    }
  });
});
// Stat Counter Animation
document.addEventListener('DOMContentLoaded', function () {
  var counters = document.querySelectorAll('.stat-counter');
  var started = false;
  function animateCounters() {
    if (started) return;
    var trigger = false;
    counters.forEach(function(counter) {
      var rect = counter.getBoundingClientRect();
      if (rect.top < window.innerHeight && rect.bottom > 0) trigger = true;
    });
    if (!trigger) return;
    started = true;
    counters.forEach(function(counter) {
      var target = parseInt(counter.getAttribute('data-target')) || 0;
      var suffix = counter.getAttribute('data-suffix') || '';
      var duration = 1200;
      var start = 0;
      var step = Math.ceil(target / (duration / 16));
      var current = start;
      function update() {
        current += step;
        if (current >= target) {
          counter.textContent = target + suffix;
        } else {
          counter.textContent = current + suffix;
          requestAnimationFrame(update);
        }
      }
      update();
    });
  }
  window.addEventListener('scroll', animateCounters);
  animateCounters();
});
// Hot Deal button logic
window.addEventListener('DOMContentLoaded', function () {
  // Hot Deal auto-slide logic
  var cardsContainer = document.getElementById('hotDealCardsContainer');
  var hotDealLauncher = document.getElementById('hotDealLauncher');
  var hotDealPopup = document.getElementById('hotDealPopup');
  var hotDealClose = document.getElementById('hotDealClose');
  var indicatorsContainer = document.getElementById('hotDealIndicators');

  if (cardsContainer && hotDealPopup) {
    var cards = Array.from(cardsContainer.querySelectorAll('.hot-deal-card'));
    var indicators = indicatorsContainer ? Array.from(indicatorsContainer.querySelectorAll('.hot-deal-indicator')) : [];
    var current = 0;
    var autoTimer = null;
    var autoDelay = 4500;

    function showCard(idx) {
      cards.forEach(function(card, i) {
        card.classList.toggle('hot-deal-card-active', i === idx);
      });
      if (indicators.length) {
        indicators.forEach(function(ind, i) {
          ind.classList.toggle('is-active', i === idx);
          ind.setAttribute('aria-pressed', i === idx ? 'true' : 'false');
        });
      }
      current = idx;
    }
    function nextCard() {
      var next = (current + 1) % cards.length;
      showCard(next);
    }
    function startAuto() {
      stopAuto();
      if (!hotDealPopup.classList.contains('is-open') || cards.length < 2) return;
      autoTimer = setInterval(nextCard, autoDelay);
    }
    function stopAuto() {
      if (autoTimer) { clearInterval(autoTimer); autoTimer = null; }
    }
    // Pause auto-slide on hover/focus
    hotDealPopup.addEventListener('mouseenter', stopAuto);
    hotDealPopup.addEventListener('mouseleave', startAuto);
    hotDealPopup.addEventListener('focusin', stopAuto);
    hotDealPopup.addEventListener('focusout', startAuto);
    // Indicator click
    if (indicatorsContainer) {
      indicatorsContainer.addEventListener('click', function(e) {
        var btn = e.target.closest('.hot-deal-indicator');
        if (!btn) return;
        var idx = indicators.indexOf(btn);
        if (idx >= 0) {
          showCard(idx);
          startAuto();
        }
      });
    }
    // Open/close popup
    if (hotDealLauncher) {
      hotDealLauncher.addEventListener('click', function () {
        hotDealPopup.classList.add('is-open');
        hotDealLauncher.classList.remove('is-visible');
        showCard(0);
        startAuto();
      });
    }
    if (hotDealClose) {
      hotDealClose.addEventListener('click', function () {
        hotDealPopup.classList.remove('is-open');
        if (hotDealLauncher) hotDealLauncher.classList.add('is-visible');
        stopAuto();
      });
    }
    // Init
    showCard(0);
    if (hotDealPopup.classList.contains('is-open')) startAuto();
  }

  // Install App button logic
  var installBtn = document.getElementById('pwaInstallBtn');
  var deferredPrompt = null;
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;
    if (installBtn) installBtn.style.display = '';
  });
  if (installBtn) {
    installBtn.addEventListener('click', function () {
      if (deferredPrompt) {
        deferredPrompt.prompt();
        deferredPrompt.userChoice.then(function (choiceResult) {
          deferredPrompt = null;
        });
      }
    });
  }
  // Legacy dropdown logic for pages without the shared navbar controller.
  if (document.querySelector('.custom-navbar[data-dropdowns-managed="true"]')) return;

  document.querySelectorAll('.custom-navbar .nav-item.dropdown').forEach(function(dropItem) {
    var link = dropItem.querySelector('.dropdown-toggle');
    var menu = dropItem.querySelector('.dropdown-menu');
    if (!link || !menu) return;

    // Open/close on click
    link.addEventListener('click', function(e) {
      e.preventDefault();
      var isOpen = dropItem.classList.contains('open');
      // Close all dropdowns first
      document.querySelectorAll('.custom-navbar .nav-item.dropdown.open').forEach(function(openItem) {
        openItem.classList.remove('open');
      });
      if (!isOpen) {
        dropItem.classList.add('open');
      }
    });
  });

  // Close dropdowns on outside click
  document.addEventListener('click', function(e) {
    var nav = document.querySelector('.custom-navbar');
    if (!nav) return;
    if (!nav.contains(e.target)) {
      document.querySelectorAll('.custom-navbar .nav-item.dropdown.open').forEach(function(openItem) {
        openItem.classList.remove('open');
      });
    }
  });

  // Prevent closing when clicking inside dropdown
  document.querySelectorAll('.custom-navbar .dropdown-menu').forEach(function(menu) {
    menu.addEventListener('click', function(e) {
      e.stopPropagation();
    });
  });

});
