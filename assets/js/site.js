/* Shree Gujarat Plyboard Industries — site behaviour.
   No framework, no build step. Everything degrades: with JS off the page still reads. */
(function () {
  'use strict';

  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ------------------------------------------------------- sticky header */
  var head = $('#siteHead');
  var toTop = $('.to-top');
  function onScroll() {
    var y = window.scrollY;
    if (head) head.classList.toggle('is-stuck', y > 8);
    if (toTop) toTop.classList.toggle('is-on', y > 700);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* ----------------------------------------------------------- mobile nav */
  var burger = $('.burger');
  var mnav = $('#mobileNav');
  if (burger && mnav) {
    burger.addEventListener('click', function () {
      var open = burger.getAttribute('aria-expanded') === 'true';
      burger.setAttribute('aria-expanded', String(!open));
      burger.setAttribute('aria-label', open ? 'Open menu' : 'Close menu');
      mnav.hidden = open;
      document.body.style.overflow = open ? '' : 'hidden';
    });
    // submenus inside the drawer open on tap instead of hover
    $$('.mobile-nav .nav__item--has-menu > .nav__link').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var item = a.parentElement;
        if (!item.classList.contains('is-open')) {
          e.preventDefault();
          $$('.mobile-nav .nav__item--has-menu').forEach(function (o) { if (o !== item) o.classList.remove('is-open'); });
          item.classList.add('is-open');
          a.setAttribute('aria-expanded', 'true');
        }
      });
    });
    window.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && burger.getAttribute('aria-expanded') === 'true') burger.click();
    });
  }

  /* -------------------------------------------------------- scroll reveal */
  var revealables = $$('.reveal');
  function showAll() { revealables.forEach(function (el) { el.classList.add('is-in'); }); }
  if (revealables.length && 'IntersectionObserver' in window && !reduce) {
    try {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.06 });
      // only now is hiding safe: the observer exists and will reveal
      document.documentElement.classList.add('reveal-on');
      revealables.forEach(function (el, i) {
        el.style.transitionDelay = Math.min(i % 4, 3) * 70 + 'ms';
        io.observe(el);
      });
      // failsafe: whatever happens, nothing stays hidden
      setTimeout(showAll, 3000);
      window.addEventListener('beforeprint', showAll);
    } catch (e) {
      showAll();
    }
  } else {
    showAll();
  }

  /* -------------------------------------------------------------- accordion */
  $$('.acc__btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var open = btn.getAttribute('aria-expanded') === 'true';
      btn.setAttribute('aria-expanded', String(!open));
      var panel = document.getElementById(btn.getAttribute('aria-controls'));
      if (panel) panel.hidden = open;
    });
  });

  /* --------------------------------------------------------------- lightbox */
  var lb = null, lbItems = [], lbIndex = 0, lbReturn = null;
  function buildLb() {
    if (lb) return lb;
    lb = document.createElement('div');
    lb.className = 'lb';
    lb.setAttribute('role', 'dialog');
    lb.setAttribute('aria-modal', 'true');
    lb.setAttribute('aria-label', 'Image viewer');
    lb.innerHTML =
      '<button class="lb__close" type="button" aria-label="Close"><svg viewBox="0 0 16 16" width="18" height="18" aria-hidden="true"><path d="M3.5 3.5l9 9M12.5 3.5l-9 9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>' +
      '<button class="lb__nav lb__nav--prev" type="button" aria-label="Previous"><svg viewBox="0 0 16 16" width="18" height="18" aria-hidden="true"><path d="M10 2.5 4.5 8l5.5 5.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>' +
      '<button class="lb__nav lb__nav--next" type="button" aria-label="Next"><svg viewBox="0 0 16 16" width="18" height="18" aria-hidden="true"><path d="M6 2.5 11.5 8 6 13.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>' +
      '<div><img class="lb__img" alt=""><p class="lb__cap"></p></div>';
    document.body.appendChild(lb);
    lb.addEventListener('click', function (e) { if (e.target === lb) closeLb(); });
    $('.lb__close', lb).addEventListener('click', closeLb);
    $('.lb__nav--prev', lb).addEventListener('click', function () { step(-1); });
    $('.lb__nav--next', lb).addEventListener('click', function () { step(1); });
    return lb;
  }
  function showLb() {
    var it = lbItems[lbIndex];
    if (!it) return;
    var img = $('.lb__img', lb);
    img.src = it.src; img.alt = it.alt || '';
    $('.lb__cap', lb).textContent = it.cap || '';
    var many = lbItems.length > 1;
    $('.lb__nav--prev', lb).style.display = many ? '' : 'none';
    $('.lb__nav--next', lb).style.display = many ? '' : 'none';
  }
  function openLb(items, i, returnTo) {
    buildLb();
    lbItems = items; lbIndex = i; lbReturn = returnTo || null;
    showLb();
    lb.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    $('.lb__close', lb).focus();
  }
  function closeLb() {
    if (!lb) return;
    lb.classList.remove('is-open');
    document.body.style.overflow = '';
    if (lbReturn && lbReturn.focus) lbReturn.focus();
  }
  function step(d) {
    if (!lbItems.length) return;
    lbIndex = (lbIndex + d + lbItems.length) % lbItems.length;
    showLb();
  }
  window.addEventListener('keydown', function (e) {
    if (!lb || !lb.classList.contains('is-open')) return;
    if (e.key === 'Escape') closeLb();
    else if (e.key === 'ArrowLeft') step(-1);
    else if (e.key === 'ArrowRight') step(1);
  });

  // any .gallery becomes a lightbox set
  $$('.gallery').forEach(function (g) {
    var btns = $$('.gallery__item', g);
    var items = btns.map(function (b) {
      var im = $('img', b);
      return { src: b.getAttribute('data-full') || im.src, alt: im.alt, cap: b.getAttribute('data-cap') || im.alt };
    });
    btns.forEach(function (b, i) {
      b.addEventListener('click', function () { openLb(items, i, b); });
    });
  });

  /* ------------------------------------------------- door design catalogue */
  var catGrid = $('#catGrid');
  if (catGrid) {
    var items = $$('.cat-item', catGrid);
    var chips = $$('.chip[data-series]');
    var search = $('#catSearch');
    var count = $('#catCount');
    var empty = $('#catEmpty');
    var series = 'all';

    // lightbox over the whole (filtered) set
    function visible() { return items.filter(function (it) { return it.style.display !== 'none'; }); }
    items.forEach(function (it) {
      it.addEventListener('click', function (e) {
        if (e.target.closest('.cat-add')) return;
        var vis = visible();
        var set = vis.map(function (v) {
          var im = $('img', v);
          return { src: v.getAttribute('data-full'), alt: im.alt, cap: v.getAttribute('data-code') + ' · ' + v.getAttribute('data-label') };
        });
        openLb(set, vis.indexOf(it), it);
      });
    });

    function apply() {
      var q = (search && search.value || '').trim().toLowerCase();
      var n = 0;
      items.forEach(function (it) {
        var okSeries = series === 'all' || it.getAttribute('data-series') === series;
        var okQ = !q || it.getAttribute('data-code').toLowerCase().indexOf(q) > -1;
        var show = okSeries && okQ;
        it.style.display = show ? '' : 'none';
        if (show) n++;
      });
      if (count) count.textContent = n + (n === 1 ? ' design' : ' designs');
      if (empty) empty.hidden = n > 0;
    }
    chips.forEach(function (c) {
      c.addEventListener('click', function () {
        chips.forEach(function (o) { o.setAttribute('aria-pressed', 'false'); });
        c.setAttribute('aria-pressed', 'true');
        series = c.getAttribute('data-series');
        apply();
      });
    });
    if (search) search.addEventListener('input', apply);
    apply();
  }

  /* ----------------------------------- the enquiry tray (collects codes) */
  var KEY = 'gpi.shortlist';
  function read() {
    try { return JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { return []; }
  }
  function write(list) {
    try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) {}
  }
  var tray = $('#tray');
  function paintTray() {
    var list = read();
    $$('.cat-add').forEach(function (b) {
      b.classList.toggle('is-on', list.indexOf(b.getAttribute('data-code')) > -1);
      b.setAttribute('aria-pressed', String(list.indexOf(b.getAttribute('data-code')) > -1));
      b.setAttribute('aria-label', (list.indexOf(b.getAttribute('data-code')) > -1 ? 'Remove ' : 'Add ') + b.getAttribute('data-code') + ' to your enquiry');
    });
    if (!tray) return;
    tray.classList.toggle('is-up', list.length > 0);
    var n = $('.tray__n', tray), codes = $('.tray__codes', tray);
    if (n) n.textContent = list.length + (list.length === 1 ? ' design' : ' designs');
    if (codes) codes.textContent = list.join(', ');
  }
  $$('.cat-add').forEach(function (b) {
    b.addEventListener('click', function (e) {
      e.stopPropagation();
      var code = b.getAttribute('data-code');
      var list = read();
      var i = list.indexOf(code);
      if (i > -1) list.splice(i, 1); else list.push(code);
      write(list); paintTray();
    });
  });
  if (tray) {
    var clear = $('.tray__clear', tray);
    if (clear) clear.addEventListener('click', function () { write([]); paintTray(); });
  }
  paintTray();

  /* ------------------------------------------------------------------ forms */
  // carry a shortlist and a ?product= into the enquiry form
  var enq = $('#enquiryForm');
  if (enq) {
    var params = new URLSearchParams(location.search);
    var prod = params.get('product');
    if (prod) {
      var sel = $('#f-product', enq);
      if (sel) {
        var match = $$('option', sel).filter(function (o) { return o.value === prod; })[0];
        if (match) sel.value = prod;
      }
    }
    var list = read();
    var msg = $('#f-message', enq);
    if (list.length && msg && !msg.value) {
      msg.value = 'Designs I am interested in: ' + list.join(', ') + '.\n';
      var shortlistNote = $('#shortlistNote');
      if (shortlistNote) { shortlistNote.hidden = false; $('#shortlistCodes').textContent = list.join(', '); }
    }
  }

  $$('form[data-validate]').forEach(function (form) {
    var status = $('.form__status', form);
    form.setAttribute('novalidate', '');

    function validate() {
      var bad = null;
      $$('[required]', form).forEach(function (el) {
        var err = document.getElementById(el.id + '-err');
        var ok = el.value.trim() !== '';
        if (ok && el.type === 'email') ok = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(el.value.trim());
        if (ok && el.type === 'tel') ok = (el.value.replace(/\D/g, '').length >= 10);
        el.setAttribute('aria-invalid', String(!ok));
        if (err) err.hidden = ok;
        if (!ok && !bad) bad = el;
      });
      return bad;
    }

    function mailtoFallback() {
      var get = function (id) { var el = $('#' + id, form); return el ? el.value.trim() : ''; };
      var lines = [
        'Name: ' + get('f-name'),
        'Firm: ' + get('f-firm'),
        'Phone: ' + get('f-phone'),
        'Email: ' + get('f-email'),
        'City / region: ' + get('f-city'),
        'Product: ' + get('f-product'),
        'Quantity: ' + get('f-qty'),
        '',
        get('f-message'),
      ].filter(function (l) { return l !== null; });
      var subject = (form.dataset.subject || 'Website enquiry') + ' — ' + (get('f-name') || 'new enquiry');
      location.href = 'mailto:' + form.dataset.to +
        '?subject=' + encodeURIComponent(subject) +
        '&body=' + encodeURIComponent(lines.join('\n'));
      if (status) {
        status.dataset.state = 'ok';
        status.textContent = 'Opening your email app with the enquiry ready to send. If nothing opens, call +91 98795 33612.';
      }
    }

    function submitViaPHP(endpoint) {
      var btn = $('[type=submit]', form);
      if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }
      if (status) { status.dataset.state = ''; status.textContent = ''; }
      var data = new FormData(form);
      data.append('_subject', form.dataset.subject || 'Website enquiry');
      data.append('_type', form.dataset.formType || 'enquiry');
      fetch(endpoint, { method: 'POST', body: data })
        .then(function (r) { return r.json(); })
        .then(function (json) {
          if (btn) { btn.disabled = false; btn.textContent = btn.getAttribute('data-label') || 'Send enquiry'; }
          if (json.ok) {
            form.reset();
            if (status) { status.dataset.state = 'ok'; status.textContent = json.message || 'Thank you — we will be in touch within 24 hours.'; }
          } else {
            if (status) { status.dataset.state = 'err'; status.textContent = json.message || 'Something went wrong. Please call +91 98795 33612.'; }
          }
        })
        .catch(function () {
          if (btn) { btn.disabled = false; btn.textContent = btn.getAttribute('data-label') || 'Send enquiry'; }
          // PHP unavailable (static host) — fall back to mailto
          mailtoFallback();
        });
    }

    // Store original button label for reset after PHP post
    var submitBtn = $('[type=submit]', form);
    if (submitBtn) submitBtn.setAttribute('data-label', submitBtn.textContent);

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var bad = validate();
      if (bad) {
        if (status) { status.dataset.state = 'err'; status.textContent = 'Please check the highlighted fields.'; }
        bad.focus();
        return;
      }
      var endpoint = form.dataset.endpoint;
      if (endpoint) {
        submitViaPHP(endpoint);
      } else {
        mailtoFallback();
      }
    });

    // clear an error as soon as the visitor fixes the field
    $$('[required]', form).forEach(function (el) {
      el.addEventListener('blur', function () {
        if (el.getAttribute('aria-invalid') !== 'true') return;
        if (el.value.trim() !== '') {
          el.setAttribute('aria-invalid', 'false');
          var err = document.getElementById(el.id + '-err');
          if (err) err.hidden = true;
        }
      });
    });
  });
})();
