/* givemegifts interactive behaviors */
(function () {
  'use strict';

  /* ------------------------------------------------------------------------
     1. Flying Gift Box Scroll Reveal (Home & Guest Wishlist)
     ------------------------------------------------------------------------ */
  function initScrollReveal(page) {
    var pin = page.querySelector('.pin');
    var hero = page.querySelector('.hero');
    var how = page.querySelector('.how');
    var fly = page.querySelector('.flybox');
    var lid = page.querySelector('.boxlid');
    var stage = page.querySelector('.stage');
    var cue = page.querySelector('.cue');
    if (!pin || !hero || !how || !fly || !lid || !stage) return;

    var isGuest = page.classList.contains('scroll-page--guest');
    var cards = Array.prototype.slice.call(how.querySelectorAll('.card'));
    var totalFloat = page.querySelector('.total-float');
    var extras = Array.prototype.slice.call(how.querySelectorAll('[data-reveal]'));
    if (totalFloat) extras.push(totalFloat);

    var clamp = function (v) { return Math.max(0, Math.min(1, v)); };
    var ease = function (v) { return v * v * (3 - 2 * v); };
    var still = window.matchMedia('(prefers-reduced-motion: reduce)');
    var pos = page.getAttribute('data-initial-open') === '1' ? 1 : 0;
    var target = pos;
    var raf = 0;
    var touchY = null;

    function at(el) {
      var x = 0, y = 0;
      while (el && el !== pin) {
        x += el.offsetLeft;
        y += el.offsetTop;
        el = el.offsetParent;
      }
      return [x, y];
    }

    function draw() {
      var on = !still.matches && page.clientHeight >= 560;
      page.classList.toggle('anim', on);
      if (!on) {
        [hero, how, stage, fly, totalFloat].concat(cards, extras).forEach(function (el) {
          if (!el) return;
          el.style.opacity = '';
          el.style.transform = '';
          el.style.visibility = '';
        });
        return;
      }

      page.scrollTop = 0;
      var p = pos;
      var move = ease(clamp(p / 0.35));
      var open = ease(clamp((p - 0.35) / 0.2));
      var W = pin.clientWidth;
      var H = pin.clientHeight;
      var sPos = at(stage);
      var k = stage.offsetWidth / 1122;
      var w0 = 404 * k;
      var x0 = sPos[0] + 362 * k;
      var y0 = sPos[1] + 895 * k;
      var w1 = Math.min(280, W * 0.4, H * 0.24);
      var x1 = (W - w1) / 2;
      var y1 = H - (w1 * 415) / 404 - 12;
      var w = w0 + (w1 - w0) * move;
      var x = x0 + (x1 - x0) * move;
      var y = y0 + (y1 - y0) * move;

      fly.style.left = '0px';
      fly.style.top = '0px';
      fly.style.width = w + 'px';
      fly.style.height = (w * 415) / 404 + 'px';
      fly.style.transform = 'translate(' + x + 'px,' + y + 'px)';

      lid.style.transform = 'translate(' + open * 260 + 'px,' + (-open * 190) + 'px) rotate(' + open * 38 + 'deg)';
      lid.style.opacity = String(1 - clamp((p - 0.48) / 0.12));

      hero.style.opacity = String(1 - clamp(p / 0.3));
      hero.style.visibility = p > 0.3 ? 'hidden' : '';
      how.style.visibility = p < 0.4 ? 'hidden' : '';

      if (isGuest) {
        if (totalFloat) totalFloat.style.visibility = p < 0.6 ? 'hidden' : '';
        fly.style.opacity = String(1 - clamp((p - 0.8) / 0.2));
      } else {
        fly.style.opacity = '1';
      }

      extras.forEach(function (el) {
        el.style.opacity = String(clamp((p - 0.6) / 0.2));
      });

      cards.forEach(function (c, i) {
        var idx = isGuest ? Math.min(i, 2) : i;
        var t = ease(clamp((p - 0.45 - idx * 0.1) / 0.25));
        var cPos = at(c);
        var dx = W / 2 - (cPos[0] + c.offsetWidth / 2);
        var dy = y1 + w1 * 0.35 - (cPos[1] + c.offsetHeight / 2);
        c.style.opacity = String(clamp(t * 3));
        c.style.transform = 'translate(' + dx * (1 - t) + 'px,' + dy * (1 - t) + 'px) scale(' + (0.15 + 0.85 * t) + ') rotate(' + (idx - 1) * 25 * (1 - t) + 'deg)';
      });
    }

    function go(to) {
      if (to === target) return;
      target = to;
      cancelAnimationFrame(raf);
      var from = pos;
      var start = performance.now();
      var time = Math.max(1, 1200 * Math.abs(to - from));
      function step(now) {
        pos = from + (to - from) * clamp((now - start) / time);
        draw();
        if (pos !== to) raf = requestAnimationFrame(step);
      }
      raf = requestAnimationFrame(step);
    }

    function anim() {
      return page.classList.contains('anim');
    }

    function modalOpen() {
      return !!document.querySelector('.modal-backdrop:not([hidden])');
    }

    page.addEventListener('wheel', function (e) {
      if (!anim() || e.ctrlKey || modalOpen()) return;
      if (isGuest && pos === 1 && (e.deltaY > 0 || how.scrollTop > 0)) return;
      e.preventDefault();
      if (Math.abs(e.deltaY) > 4) go(e.deltaY > 0 ? 1 : 0);
    }, { passive: false });

    page.addEventListener('touchstart', function (e) {
      touchY = e.touches[0].clientY;
    }, { passive: true });

    page.addEventListener('touchmove', function (e) {
      if (!anim() || touchY === null || modalOpen()) return;
      var d = touchY - e.touches[0].clientY;
      if (isGuest && pos === 1 && (d > 0 || how.scrollTop > 0)) return;
      if (Math.abs(d) > 30) {
        go(d > 0 ? 1 : 0);
        touchY = null;
      }
    }, { passive: true });

    document.addEventListener('keydown', function (e) {
      if (!anim() || modalOpen() || e.target.closest('button, a, input, textarea, select')) return;
      if (e.key === 'ArrowDown' || e.key === 'PageDown' || e.key === ' ') {
        e.preventDefault();
        if (isGuest && pos === 1) how.scrollBy(0, 200);
        else go(1);
      }
      if (e.key === 'ArrowUp' || e.key === 'PageUp') {
        e.preventDefault();
        if (isGuest && how.scrollTop > 0) how.scrollBy(0, -200);
        else go(0);
      }
    });

    if (typeof ResizeObserver !== 'undefined') {
      new ResizeObserver(draw).observe(page);
    } else {
      window.addEventListener('resize', draw);
    }

    if (cue) {
      cue.addEventListener('click', function () {
        if (anim()) go(1);
        else how.scrollIntoView({ behavior: 'smooth' });
      });
    }

    draw();
  }

  /* ------------------------------------------------------------------------
     2. Drag-and-Drop Image Upload Zones
     ------------------------------------------------------------------------ */
  function initDropzones() {
    document.querySelectorAll('.drop').forEach(function (zone) {
      var input = zone.querySelector('input[type="file"]');
      var titleEl = zone.querySelector('[data-drop-title]');
      var previewEl = zone.querySelector('[data-drop-preview]');
      if (!input) return;

      var defaultText = titleEl ? titleEl.textContent : 'Drag and drop a photo here';

      function updateFile(file) {
        if (!file) {
          if (titleEl) titleEl.textContent = defaultText;
          if (previewEl) {
            previewEl.hidden = true;
            previewEl.removeAttribute('src');
          }
          return;
        }
        if (titleEl) titleEl.textContent = file.name;
        if (previewEl && file.type && file.type.indexOf('image/') === 0) {
          var reader = new FileReader();
          reader.onload = function (ev) {
            previewEl.src = ev.target.result;
            previewEl.hidden = false;
          };
          reader.readAsDataURL(file);
        }
      }

      ['dragenter', 'dragover'].forEach(function (evt) {
        zone.addEventListener(evt, function () {
          zone.classList.add('over');
        });
      });

      ['dragleave', 'drop'].forEach(function (evt) {
        zone.addEventListener(evt, function () {
          zone.classList.remove('over');
        });
      });

      input.addEventListener('change', function () {
        updateFile(input.files && input.files[0]);
      });
    });
  }

  /* ------------------------------------------------------------------------
     3. Copy Guest Link Button
     ------------------------------------------------------------------------ */
  function initCopyLink() {
    var btn = document.getElementById('copy-link');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var input = document.getElementById('guest-link');
      var status = document.getElementById('copy-status');
      if (!input) return;
      navigator.clipboard.writeText(input.value).then(function () {
        if (status) status.textContent = 'Copied!';
      }).catch(function () {
        input.select();
        if (status) status.textContent = 'Press Ctrl+C to copy.';
      });
    });
  }

  /* ------------------------------------------------------------------------
     4. Guest Contribute Modal & Amount Presets
     ------------------------------------------------------------------------ */
  function initContributeModal() {
    var backdrop = document.getElementById('contribute-modal');
    if (!backdrop) return;

    var form = document.getElementById('contribute-form');
    var itemInput = document.getElementById('contribute-item-id');
    var itemTitleEl = document.getElementById('contribute-item-title');
    var amountInput = document.getElementById('contribute-amount');
    var closeBtn = document.getElementById('contribute-close');
    var submitBtn = form ? form.querySelector('button[type="submit"]') : null;
    var errorBox = document.getElementById('contribute-errors');
    var presetBtns = Array.prototype.slice.call(backdrop.querySelectorAll('.preset-btn'));
    var lastTrigger = null;

    function syncPresetActive() {
      var val = amountInput ? Number(amountInput.value) : NaN;
      presetBtns.forEach(function (b) {
        b.classList.toggle('active', Number(b.getAttribute('data-amount')) === val);
      });
    }

    function openModal(itemId, itemTitle, trigger, preserveForm) {
      lastTrigger = trigger || null;
      if (itemInput) itemInput.value = itemId;
      if (itemTitleEl) itemTitleEl.textContent = itemTitle;
      if (!preserveForm) {
        if (errorBox) errorBox.hidden = true;
        if (amountInput) amountInput.value = '';
      }
      syncPresetActive();
      backdrop.hidden = false;
      document.body.style.overflow = 'hidden';
      setTimeout(function () {
        if (amountInput) amountInput.focus();
      }, 30);
    }

    function closeModal() {
      backdrop.hidden = true;
      document.body.style.overflow = '';
      if (lastTrigger && typeof lastTrigger.focus === 'function') {
        lastTrigger.focus();
      }
    }

    document.querySelectorAll('[data-open-contribute]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        openModal(
          btn.getAttribute('data-item-id'),
          btn.getAttribute('data-item-title'),
          btn,
          false
        );
      });
    });

    presetBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (amountInput) {
          amountInput.value = btn.getAttribute('data-amount');
          syncPresetActive();
          amountInput.focus();
        }
      });
    });

    if (amountInput) {
      amountInput.addEventListener('input', syncPresetActive);
    }

    if (closeBtn) {
      closeBtn.addEventListener('click', closeModal);
    }

    backdrop.addEventListener('click', function (e) {
      if (e.target === backdrop) closeModal();
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !backdrop.hidden) closeModal();
    });

    if (form && submitBtn) {
      form.addEventListener('submit', function () {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Redirecting to payment...';
      });
      window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
          submitBtn.disabled = false;
          submitBtn.textContent = 'Continue to payment';
        }
      });
    }

    // Re-open automatically if server validation flashed errors back
    if (backdrop.getAttribute('data-open-on-load') === '1') {
      openModal(
        itemInput ? itemInput.value : '',
        itemTitleEl ? itemTitleEl.textContent : '',
        null,
        true
      );
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    var scrollPage = document.querySelector('.scroll-page');
    if (scrollPage) initScrollReveal(scrollPage);
    initDropzones();
    initCopyLink();
    initContributeModal();
  });
})();
