(function () {
  'use strict';

  function hidePreloader() {
    var preloader = document.getElementById('preloader');
    if (preloader) {
      preloader.classList.add('is-hidden');
    }
  }

  if (document.readyState === 'complete') {
    hidePreloader();
  } else {
    window.addEventListener('load', hidePreloader);
    setTimeout(hidePreloader, 1200);
  }

  function initFramerMotionUI() {
    var Motion = window.Motion;
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!Motion || reducedMotion) return;

    var animate = Motion.animate;
    var hover = Motion.hover;
    var press = Motion.press;
    var stagger = Motion.stagger;

    if (typeof animate !== 'function' || typeof hover !== 'function' || typeof press !== 'function') {
      return;
    }

    var entryEase = [0.16, 1, 0.3, 1];
    var hoverSpring = { type: 'spring', stiffness: 440, damping: 26, mass: 0.8 };
    var pressSpring = { type: 'spring', stiffness: 620, damping: 28, mass: 0.7 };

    // 1. Page header & toolbar smooth entry
    var headers = document.querySelectorAll('.page-header, .catalog-toolbar, .auth-visual-content');
    if (headers.length) {
      animate(
        headers,
        { opacity: [0, 1], y: [14, 0] },
        { duration: 0.44, ease: entryEase, delay: stagger(0.05) }
      );
    }

    // 2. Auth showcase tiles staggered entry + hover
    var showcaseTiles = document.querySelectorAll('.auth-showcase-tile');
    if (showcaseTiles.length) {
      animate(
        showcaseTiles,
        { opacity: [0, 1], y: [16, 0], scale: [0.95, 1] },
        { duration: 0.46, ease: entryEase, delay: stagger(0.07, { startDelay: 0.12 }) }
      );
      showcaseTiles.forEach(function (tile) {
        if (tile.dataset.fmBound) return;
        tile.dataset.fmBound = '1';
        hover(tile, function (el) {
          animate(el, { y: -4, scale: 1.04 }, hoverSpring);
          return function () {
            animate(el, { y: 0, scale: 1 }, hoverSpring);
          };
        });
      });
    }

    // 3. Primary Cards: staggered entry + tactile hover transitions
    var auctionCards = document.querySelectorAll('.auction-card');
    if (auctionCards.length) {
      animate(
        auctionCards,
        { opacity: [0, 1], y: [22, 0], scale: [0.975, 1] },
        { duration: 0.48, ease: entryEase, delay: stagger(0.06) }
      );

      auctionCards.forEach(function (card) {
        if (card.dataset.fmBound) return;
        card.dataset.fmBound = '1';
        hover(card, function (el) {
          animate(el, { y: -6, scale: 1.012 }, hoverSpring);
          var img = el.querySelector('.auction-card-media img');
          if (img) {
            animate(img, { scale: 1.045 }, { duration: 0.36, ease: entryEase });
          }
          return function () {
            animate(el, { y: 0, scale: 1 }, hoverSpring);
            if (img) {
              animate(img, { scale: 1 }, { duration: 0.3, ease: entryEase });
            }
          };
        });
      });
    }

    var kpiCards = document.querySelectorAll('.kpi-card');
    if (kpiCards.length) {
      animate(
        kpiCards,
        { opacity: [0, 1], y: [18, 0], scale: [0.97, 1] },
        { duration: 0.46, ease: entryEase, delay: stagger(0.06) }
      );

      kpiCards.forEach(function (card) {
        if (card.dataset.fmBound) return;
        card.dataset.fmBound = '1';
        hover(card, function (el) {
          animate(el, { y: -4, scale: 1.016 }, hoverSpring);
          return function () {
            animate(el, { y: 0, scale: 1 }, hoverSpring);
          };
        });
      });
    }

    var surfaceCards = document.querySelectorAll('.surface-card, .bid-detail-card, .auth-card, .empty-state-panel');
    if (surfaceCards.length) {
      animate(
        surfaceCards,
        { opacity: [0, 1], y: [18, 0], scale: [0.986, 1] },
        { duration: 0.48, ease: entryEase, delay: stagger(0.07) }
      );

      surfaceCards.forEach(function (card) {
        if (card.dataset.fmBound || card.classList.contains('empty-state-panel')) return;
        card.dataset.fmBound = '1';
        hover(card, function (el) {
          var lift = el.classList.contains('bid-detail-card') ? -3 : -2;
          animate(el, { y: lift, scale: 1.003 }, { type: 'spring', stiffness: 360, damping: 28 });
          return function () {
            animate(el, { y: 0, scale: 1 }, { type: 'spring', stiffness: 360, damping: 28 });
          };
        });
      });
    }

    // 4. Primary & Interactive Buttons: entry + tactile hover & spring press
    var quickBids = document.querySelectorAll('.quick-bid-btn');
    if (quickBids.length) {
      animate(
        quickBids,
        { opacity: [0, 1], y: [8, 0], scale: [0.94, 1] },
        { duration: 0.34, ease: entryEase, delay: stagger(0.04, { startDelay: 0.16 }) }
      );
    }

    function bindInteractiveButtons(root) {
      var scope = root || document;

      scope.querySelectorAll('.btn-primary-2026').forEach(function (btn) {
        if (btn.dataset.fmBtnBound) return;
        btn.dataset.fmBtnBound = '1';

        hover(btn, function (el) {
          animate(el, { y: -2, scale: 1.018 }, hoverSpring);
          var arrow = el.querySelector('.btn-arrow');
          if (arrow) animate(arrow, { x: 4 }, hoverSpring);
          return function () {
            animate(el, { y: 0, scale: 1 }, hoverSpring);
            if (arrow) animate(arrow, { x: 0 }, hoverSpring);
          };
        });

        press(btn, function (el) {
          animate(el, { y: 0, scale: 0.965 }, pressSpring);
          return function () {
            animate(el, { y: -1, scale: 1 }, hoverSpring);
          };
        });
      });

      scope.querySelectorAll('.btn-secondary-2026, .btn-signout, .btn-danger-soft').forEach(function (btn) {
        if (btn.dataset.fmBtnBound) return;
        btn.dataset.fmBtnBound = '1';

        hover(btn, function (el) {
          animate(el, { y: -1.5, scale: 1.015 }, hoverSpring);
          return function () {
            animate(el, { y: 0, scale: 1 }, hoverSpring);
          };
        });

        press(btn, function (el) {
          animate(el, { y: 0, scale: 0.965 }, pressSpring);
          return function () {
            animate(el, { y: 0, scale: 1 }, hoverSpring);
          };
        });
      });

      scope.querySelectorAll('.quick-bid-btn, .filter-tab').forEach(function (btn) {
        if (btn.dataset.fmBtnBound) return;
        btn.dataset.fmBtnBound = '1';

        hover(btn, function (el) {
          animate(el, { y: -1.5, scale: 1.03 }, { type: 'spring', stiffness: 520, damping: 24 });
          return function () {
            animate(el, { y: 0, scale: 1 }, { type: 'spring', stiffness: 460, damping: 26 });
          };
        });

        press(btn, function (el) {
          animate(el, { y: 0, scale: 0.94 }, pressSpring);
          return function () {
            animate(el, { y: 0, scale: 1 }, hoverSpring);
          };
        });
      });
    }

    bindInteractiveButtons(document);

    // Observe dynamically injected DataTables export/pagination buttons
    if (typeof MutationObserver === 'function') {
      var observer = new MutationObserver(function (mutations) {
        mutations.forEach(function (m) {
          if (m.addedNodes && m.addedNodes.length) {
            m.addedNodes.forEach(function (node) {
              if (node.nodeType === 1) {
                bindInteractiveButtons(node);
              }
            });
          }
        });
      });
      observer.observe(document.body, { childList: true, subtree: true });
    }

    // Re-stagger visible auction cards when category/search filters change
    window.animateAuctionGridFilter = function () {
      var visible = Array.prototype.filter.call(
        document.querySelectorAll('#auctionGrid .auction-card'),
        function (card) { return card.style.display !== 'none'; }
      );
      if (visible.length) {
        animate(
          visible,
          { opacity: [0.35, 1], y: [12, 0], scale: [0.985, 1] },
          { duration: 0.34, ease: entryEase, delay: stagger(0.045) }
        );
      }
    };
  }

  document.addEventListener('DOMContentLoaded', function () {
    initFramerMotionUI();

    // Fallback auth propagation if browser blocks third-party cookies inside an iframe
    try {
      document.addEventListener('click', function (e) {
        var anchor = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!anchor) return;
        var href = anchor.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.indexOf('logout.php') !== -1) return;
        try {
          var targetUrl = new URL(anchor.href, window.location.origin);
          if (targetUrl.origin !== window.location.origin) return;
          if (targetUrl.pathname.indexOf('.php') === -1) return;

          var isBackendTarget = targetUrl.pathname.indexOf('/backend') !== -1;
          var flagName = isBackendTarget ? 'auction_a_ck=1' : 'auction_u_ck=1';
          if (document.cookie && document.cookie.indexOf(flagName) !== -1) return;

          var tokenKey = isBackendTarget ? 'auction_at' : 'auction_ut';
          var paramKey = isBackendTarget ? '_at' : '_ut';
          var storedToken = sessionStorage.getItem(tokenKey);
          if (storedToken && !targetUrl.searchParams.has(paramKey)) {
            targetUrl.searchParams.set(paramKey, storedToken);
            e.preventDefault();
            window.location.assign(targetUrl.toString());
          }
        } catch (_err) {}
      });

      document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        try {
          var actionUrl = new URL(form.getAttribute('action') || window.location.href, window.location.origin);
          if (actionUrl.origin !== window.location.origin) return;

          var isBackendTarget = actionUrl.pathname.indexOf('/backend') !== -1;
          var flagName = isBackendTarget ? 'auction_a_ck=1' : 'auction_u_ck=1';
          if (document.cookie && document.cookie.indexOf(flagName) !== -1) return;

          var tokenKey = isBackendTarget ? 'auction_at' : 'auction_ut';
          var paramKey = isBackendTarget ? '_at' : '_ut';
          var storedToken = sessionStorage.getItem(tokenKey);
          if (storedToken && !actionUrl.searchParams.has(paramKey)) {
            actionUrl.searchParams.set(paramKey, storedToken);
            form.setAttribute('action', actionUrl.pathname + actionUrl.search);
          }
        } catch (_err) {}
      });
    } catch (_e) {}

    // Mobile navigation drawer toggle
    var navToggle = document.getElementById('mobileNavToggle');
    var mobileDrawer = document.getElementById('mobileNavDrawer');
    if (navToggle && mobileDrawer) {
      navToggle.addEventListener('click', function () {
        var expanded = navToggle.getAttribute('aria-expanded') === 'true';
        navToggle.setAttribute('aria-expanded', String(!expanded));
        mobileDrawer.classList.toggle('is-open');
      });
    }

    // Live auction countdowns with tabular formatting
    var timers = document.querySelectorAll('.countdown');
    timers.forEach(function (timer) {
      var raw = timer.dataset.deadline;
      if (!raw) return;
      var deadline = new Date(raw).getTime();

      var updateTimer = function () {
        var now = Date.now();
        var distance = deadline - now;
        if (distance <= 0) {
          timer.innerHTML = timer.dataset.expiredLabel || 'Closed';
          timer.style.color = 'var(--danger)';
          if (timer.dataset.hideRowOnExpire === 'true') {
            var row = timer.closest('tr');
            if (row) row.style.display = 'none';
          }
          return false;
        }
        var days = Math.floor(distance / (1000 * 60 * 60 * 24));
        var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        var seconds = Math.floor((distance % (1000 * 60)) / 1000);
        var parts = [];
        if (days > 0) parts.push(days + 'd');
        parts.push(hours + 'h');
        parts.push(String(minutes).padStart(2, '0') + 'm');
        parts.push(String(seconds).padStart(2, '0') + 's');
        timer.textContent = parts.join(' ');
        if (days === 0 && hours < 6) {
          timer.style.color = 'var(--warning)';
        }
        return true;
      };

      if (updateTimer()) {
        var interval = setInterval(function () {
          if (!updateTimer()) clearInterval(interval);
        }, 1000);
      }
    });

    // Subtle KPI number count-up animation (respects reduced motion)
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reducedMotion) {
      var counters = document.querySelectorAll('[data-countup]');
      counters.forEach(function (el) {
        var rawText = (el.textContent || '').trim();
        var match = rawText.match(/^(\$?)([\d,]+)$/);
        if (!match) return;
        var prefix = match[1];
        var target = parseInt(match[2].replace(/,/g, ''), 10);
        if (!Number.isFinite(target) || target <= 0) return;

        var start = performance.now();
        var duration = 520;
        var step = function (now) {
          var progress = Math.min((now - start) / duration, 1);
          var eased = 1 - Math.pow(1 - progress, 3);
          var current = Math.round(target * eased);
          el.textContent = prefix + current.toLocaleString('en-US');
          if (progress < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
      });
    }
  });
})();
