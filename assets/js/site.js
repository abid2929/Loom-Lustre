/* v2.0.22 PageSpeed: moving things (banner auto-slide, card photo slide, notice rotation) start after the visitor's first
   scroll / touch / mouse move / key, or 9s after load. The first screen stays still while it paints = better speed score. */
(function () { var q = [], on = false, go = function () { if (on) return; on = true; q.forEach(function (f) { try { f(); } catch (e) {} }); q = []; };
  ['scroll', 'pointerdown', 'keydown', 'touchstart', 'wheel'].forEach(function (ev) { addEventListener(ev, go, { once: true, passive: true }); });
  var pm = function (e) { if (e.movementX || e.movementY) { removeEventListener('pointermove', pm); go(); } }; addEventListener('pointermove', pm, { passive: true });   // real mouse moves only
  addEventListener('load', function () { setTimeout(go, 9000); });
  window.llWhenGo = function (f) { if (on) f(); else q.push(f); };
})();
/* Loom & Lustre storefront script: slider, bag, wishlist, checkout */
(function () {
  'use strict';
  var B = (window.LL && LL.base) || '/', CUR = (window.LL && LL.cur) || '৳';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  // an online photo that fails to load shows the neat placeholder instead of a broken image
  document.addEventListener('error', function (e) { var t = e.target; if (t && t.tagName === 'IMG' && /^https?:/.test(t.src) && t.src.indexOf(location.host) < 0 && !t.dataset.fb) { t.dataset.fb = 1; t.removeAttribute('srcset'); t.src = B + 'assets/img/placeholder.svg'; } }, true);
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var money = function (n) { return CUR + Number(n || 0).toLocaleString('en-US'); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  function load(k) { try { return JSON.parse(localStorage.getItem(k) || '[]') || []; } catch (e) { return []; } }
  function save(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }

  /* ---------- toast ---------- */
  var tt;
  function toast(html) {
    var t = $('#toast'); if (!t) return;
    t.innerHTML = html; t.classList.add('show');
    clearTimeout(tt); tt = setTimeout(function () { t.classList.remove('show'); }, 3200);
  }

  /* ---------- bag ---------- */
  function cart() { return load('ll_cart'); }
  function setCart(c) { save('ll_cart', c); counts(); }
  function px(ev, d, o) { try { if (window.fbq) fbq('track', ev, d || {}, o || {}); } catch (e) {} }
  function addToCart(id, qty, shade) {
    px('AddToCart', { content_ids: [String(id)], content_type: 'product', currency: 'BDT' });
    var c = cart(); id = +id; qty = Math.max(1, +qty || 1); shade = shade || '';
    var f = c.filter(function (i) { return i.id === id && (i.shade || '') === shade; })[0];
    if (f) f.qty = Math.min(20, f.qty + qty); else c.push({ id: id, qty: Math.min(20, qty), shade: shade });
    setCart(c);
  }
  function counts() {
    var n = cart().reduce(function (a, i) { return a + i.qty; }, 0), w = load('ll_wish').length;
    $$('[data-cart-count]').forEach(function (e) { e.textContent = n; e.hidden = !n; });
    $$('[data-wish-count]').forEach(function (e) { e.textContent = w; e.hidden = !w; });
    var wl = load('ll_wish');
    $$('[data-wish]').forEach(function (b) {
      var on = wl.indexOf(+b.getAttribute('data-wish')) > -1;
      b.classList.toggle('on', on);
      var s = b.querySelector('span'); if (s) s.textContent = on ? 'Saved to wishlist' : 'Add to wishlist';
    });
  }
  function fetchProducts(ids) {
    if (!ids.length) return Promise.resolve([]);
    if (LL.demo) return fetch(B + 'api/products.json').then(function (r) { return r.json(); }).then(function (all) { return all.filter(function (p) { return ids.indexOf(p.id) > -1; }); });
    return fetch(B + 'api/products?ids=' + ids.join(','), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); });
  }

  /* ---------- bag drawer (right side, like the reference store) ---------- */
  var bagd = $('#bagd');
  function bagRender() {
    var c = cart(), L = $('[data-bag-l]', bagd), F = $('[data-bag-f]', bagd), N = $('[data-bag-n]', bagd);
    var n = c.reduce(function (a, i) { return a + i.qty; }, 0); N.textContent = n ? '(' + n + ' item' + (n > 1 ? 's' : '') + ')' : '';
    if (!c.length) { F.hidden = true; L.innerHTML = '<div class="bagd-e"><span class="bagd-ic"><svg viewBox="0 0 64 64" width="84" height="84" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 22h36l-3 34H17z"/><path d="M24 26v-8a8 8 0 0 1 16 0v8"/><path d="M26 40c2 2 10 2 12 0" stroke-linecap="round"/></svg></span><b>Your shopping bag is empty!</b><small>Add something you love and it will show here.</small><button type="button" class="btn" data-bag-x>Back to shopping</button></div>'; return; }
    L.innerHTML = '<p class="loading">Loading your bag...</p>';
    fetchProducts(c.map(function (i) { return i.id; })).then(function (ps) {
      var m = {}, sub = 0; ps.forEach(function (p) { m[p.id] = p; });
      L.innerHTML = c.map(function (i, k) { var p = m[i.id]; if (!p) return ''; sub += p.price * i.qty;
        return '<div class="bagd-i"><a href="' + esc(p.url) + '"><img src="' + esc(p.img) + '" alt="" width="80" height="100" loading="lazy"></a><div><a href="' + esc(p.url) + '" class="nm">' + esc(p.name) + '</a>' + (i.shade ? '<small>' + esc(i.shade) + '</small>' : '') +
          '<div class="pr"><b>' + money(p.price) + '</b>' + (p.old > p.price ? '<s>' + money(p.old) + '</s>' : '') + '</div><div class="qt"><button type="button" data-bq="' + k + '" data-d="-1" aria-label="Less">−</button><span>' + i.qty + '</span><button type="button" data-bq="' + k + '" data-d="1" aria-label="More">+</button><button type="button" class="rm" data-bq="' + k + '" data-d="0">Remove</button></div></div></div>'; }).join('');
      $('[data-bag-sub]', bagd).textContent = money(sub); F.hidden = false;
      var fr = $('[data-bag-fr]', bagd); if (fr) { var ov = +fr.getAttribute('data-over'); fr.querySelector('p').innerHTML = sub >= ov ? '<b>Yay!</b> You get free delivery.' : 'Add <b>' + money(ov - sub) + '</b> more for free delivery'; fr.querySelector('i b').style.width = Math.min(100, Math.round(sub * 100 / ov)) + '%'; fr.classList.toggle('ok', sub >= ov); var dn = $('[data-bag-dn]', bagd); if (dn) dn.textContent = sub >= ov ? 'Free delivery all over Bangladesh. Cash on delivery available.' : 'Delivery charge is added at checkout. Cash on delivery available.'; }
    }).catch(function () { L.innerHTML = '<p class="loading">Could not load the bag. <a href="' + B + 'cart">Open bag page</a></p>'; });
  }
  function bagOpen() { if (!bagd) return false; bagd.hidden = false; document.body.style.overflow = 'hidden'; requestAnimationFrame(function () { bagd.classList.add('on'); }); bagRender(); return true; }
  function bagClose() { bagd.classList.remove('on'); document.body.style.overflow = ''; setTimeout(function () { bagd.hidden = true; }, 250); }
  if (bagd) {
    document.addEventListener('click', function (e) {
      var o = e.target.closest('[data-bag]'); if (o && !e.ctrlKey && !e.metaKey && !/\/(cart|checkout)$/.test(location.pathname)) { e.preventDefault(); bagOpen(); return; }
      if (e.target.closest('[data-bag-x]')) { bagClose(); return; }
      var q = e.target.closest('[data-bq]'); if (q) { var c = cart(), k = +q.getAttribute('data-bq'), d = +q.getAttribute('data-d'); if (!c[k]) return; if (d === 0) c.splice(k, 1); else { c[k].qty = Math.max(1, Math.min(20, c[k].qty + d)); } setCart(c); bagRender(); }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !bagd.hidden) bagClose(); });
  }
  /* login page (v1.9.2): mobile number + SMS code. With no SMS gateway set up, the number is kept on this device only. */
  var lg = $('#llLogin');
  if (lg) {
    var me = {}; try { me = JSON.parse(localStorage.getItem('ll_me') || '{}') || {}; } catch (e) {}
    var otpF = $('#llOtp'), box = $('#llMe'), srv = null, otpPh = '', timer = 0;
    var post = function (a, body) { return fetch(B + 'api/' + a, { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(body || {}) }).then(function (r) { return r.json(); }); };
    var stat = function (s) { return '<span class="st st-' + esc(String(s).toLowerCase().replace(/\W+/g, '')) + '">' + esc(s) + '</span>'; };
    var drawSrv = function () {
      lg.hidden = true; otpF.hidden = true; box.hidden = false;
      $('[data-me-hi]', box).textContent = srv.name ? 'Hello, ' + srv.name + '!' : 'Hello!';
      $('[data-me-ph]', box).textContent = srv.phone;
      $('[data-me-prof]', box).hidden = false; $('[data-me-addr]', box).hidden = false;
      var pf = $('[data-prof-f]', box).elements; pf['name'].value = srv.name || ''; pf['email'].value = srv.email || '';
      $('[data-me-o]', box).innerHTML = srv.orders.length ? srv.orders.map(function (o) { return '<a href="' + esc(o.url) + '"><img src="' + esc(o.img) + '" alt="" width="44" height="55" loading="lazy"><b>' + esc(o.code) + '</b><small>' + esc(o.date) + ' · ' + o.n + ' item' + (o.n > 1 ? 's' : '') + ' · ' + money(o.total) + '</small>' + stat(o.status) + '</a>'; }).join('') : '<p class="muted">No orders yet. Your orders will show here.</p>';
      $('[data-addr-l]', box).innerHTML = srv.addr.length ? srv.addr.map(function (x) { return '<div><b>' + esc(x.label) + '</b><span>' + esc(x.name ? x.name + ', ' : '') + esc(x.address) + ' (' + (x.area === 'out' ? 'Outside Dhaka' : 'Inside Dhaka') + ')</span><button type="button" data-addr-del="' + x.id + '">Remove</button></div>'; }).join('') : '<p class="muted">No saved address yet.</p>';
      save('ll_me', { name: srv.name || me.name, phone: srv.phone, address: (srv.addr[0] || {}).address || me.address, area: (srv.addr[0] || {}).area || me.area });
    };
    var showMe = function () {   // device-only mode
      var ol = load('ll_orders').concat(load('ll_demo_orders'));
      lg.hidden = !!me.phone; otpF.hidden = true; box.hidden = !me.phone; if (!me.phone) return;
      $('[data-me-ph]', box).textContent = me.phone;
      var mine = ol.filter(function (o) { return o.phone === me.phone; });
      $('[data-me-o]', box).innerHTML = mine.length ? mine.map(function (o) { return '<a href="' + B + 'track?code=' + encodeURIComponent(o.code) + '&phone=' + encodeURIComponent(o.phone) + '"><b>' + esc(o.code) + '</b><small>' + new Date(o.t).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) + (o.value ? ' · ' + money(o.value) : '') + '</small><span>Track</span></a>'; }).join('') : '<p class="muted">No orders from this phone yet. Orders you place on this device will show here.</p>';
    };
    var cool = function () { var b = $('[data-otp-resend]', otpF), n = 45; b.disabled = true; clearInterval(timer); timer = setInterval(function () { n--; b.textContent = n > 0 ? 'Send the code again in ' + n + 's' : 'Send the code again'; if (n <= 0) { clearInterval(timer); b.disabled = false; } }, 1000); };
    var send = function (ph, btn) {
      btn.disabled = true;
      return post('otp_send', { phone: ph }).then(function (j) {
        btn.disabled = false;
        if (!j.ok) { var er = $('.err', lg.hidden ? otpF : lg); er.textContent = j.error || 'Please try again.'; er.hidden = false; return; }
        if (j.mode === 'device') { me.phone = ph; save('ll_me', me); showMe(); return; }
        otpPh = ph; lg.hidden = true; otpF.hidden = false; $('[data-otp-ph]', otpF).textContent = ph; $('.err', otpF).hidden = true; otpF.code.value = ''; otpF.code.focus(); cool();
      }).catch(function () { btn.disabled = false; var er = $('.err', lg); er.textContent = 'Network problem. Please check your internet and try again.'; er.hidden = false; });
    };
    lg.addEventListener('submit', function (e) { e.preventDefault(); var ph = lg.phone.value.replace(/[০-৯]/g, function (d) { return '০১২৩৪৫৬৭৮৯'.indexOf(d); }).replace(/\D/g, '').replace(/^880/, '0'); $('.err', lg).hidden = true; if (!/^01[3-9]\d{8}$/.test(ph)) { lg.phone.classList.add('bad'); $('.err', lg).textContent = 'Please enter a valid 11 digit mobile number (01XXXXXXXXX).'; $('.err', lg).hidden = false; return; } lg.phone.classList.remove('bad'); send(ph, $('button', lg)); });
    otpF.addEventListener('submit', function (e) {
      e.preventDefault(); var c = otpF.code.value.replace(/\D/g, ''), er = $('.err', otpF), b = $('.btn', otpF);
      if (c.length !== 6) { er.textContent = 'Please type the 6 digit code from the SMS.'; er.hidden = false; return; }
      b.disabled = true;
      post('otp_verify', { phone: otpPh, code: c }).then(function (j) { b.disabled = false; if (!j.ok) { er.textContent = j.error; er.hidden = false; return; } srv = j.me; drawSrv(); }).catch(function () { b.disabled = false; er.textContent = 'Network problem. Please try again.'; er.hidden = false; });
    });
    otpF.code.addEventListener('input', function () { if (otpF.code.value.replace(/\D/g, '').length === 6) otpF.requestSubmit ? otpF.requestSubmit() : otpF.submit(); });
    $('[data-otp-back]', otpF).addEventListener('click', function () { otpF.hidden = true; lg.hidden = false; lg.phone.focus(); });
    $('[data-otp-resend]', otpF).addEventListener('click', function () { send(otpPh, this); });
    $('[data-logout]', box).addEventListener('click', function () { if (srv) { post('me_logout').then(function () { srv = null; delete me.phone; save('ll_me', me); location.reload(); }); return; } delete me.phone; save('ll_me', me); showMe(); });
    $('[data-prof-f]', box).addEventListener('submit', function (e) { e.preventDefault(); var f = this.elements; post('me_save', { name: f['name'].value, email: f['email'].value }).then(function (j) { if (j.ok) { srv = j.me; drawSrv(); toast('Saved'); } else toast(j.error || 'Please try again'); }); });
    $('[data-addr-f]', box).addEventListener('submit', function (e) { e.preventDefault(); var f = this, er = $('.err', f); er.hidden = true; post('me_addr', { label: f.elements['label'].value, name: f.elements['name'].value, address: f.elements['address'].value, area: (f.querySelector('[name=area]:checked') || {}).value }).then(function (j) { if (!j.ok) { er.textContent = j.error; er.hidden = false; return; } srv = j.me; f.reset(); f.parentNode.open = false; drawSrv(); toast('Address saved'); }); });
    box.addEventListener('click', function (e) { var d = e.target.closest('[data-addr-del]'); if (!d) return; post('me_addr', { del: +d.getAttribute('data-addr-del') }).then(function (j) { if (j.ok) { srv = j.me; drawSrv(); } }); });
    if (LL.demo) showMe();
    else fetch(B + 'api/me', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.in) { srv = j.me; drawSrv(); return; }
      if (j.otp) { $('[data-lg-note]', lg).textContent = 'We will send a 6 digit code by SMS to log you in. No password needed.'; me.phone && delete me.phone; lg.hidden = false; box.hidden = true; return; }
      showMe();
    }).catch(showMe);
  }
  /* product page: delivery location + recently viewed */
  $$('[data-dl]').forEach(function (b) { b.addEventListener('click', function () { $$('[data-dl]').forEach(function (x) { x.classList.toggle('on', x === b); }); $$('[data-dl-t]').forEach(function (t) { t.hidden = t.getAttribute('data-dl-t') !== b.getAttribute('data-dl'); }); }); });
  if (window.LLP) {
    var rv = load('ll_recent').filter(function (i) { return i !== +LLP.id; }), rbox = $('[data-recent]');
    if (rbox && rv.length) fetchProducts(rv.slice(0, 8)).then(function (ps) {
      if (!ps.length) return; var m = {}; ps.forEach(function (p) { m[p.id] = p; });
      rbox.innerHTML = rv.slice(0, 8).filter(function (i) { return m[i]; }).map(function (i) { var p = m[i]; return '<article class="card"><div class="card-m"><a class="card-img" href="' + esc(p.url) + '"><img src="' + esc(p.img) + '" alt="' + esc(p.name) + '" width="600" height="750" loading="lazy"></a></div><div class="card-b"><h3><a href="' + esc(p.url) + '">' + esc(p.name) + '</a></h3><div class="price"><b>' + money(p.price) + '</b>' + (p.old > p.price ? '<s>' + money(p.old) + '</s>' : '') + '</div></div></article>'; }).join('');
      $('#recent').hidden = false;
    });
    rv.unshift(+LLP.id); save('ll_recent', rv.slice(0, 12));
  }
  /* PC: like the reference store, mega-menu links, listing products and footer link grid open in a new tab */
  // PC: shop links open in a new tab, like the reference site (not on phones or in the app)
  if (window.matchMedia && matchMedia('(min-width:861px) and (hover:hover)').matches && !/LoomLustreApp/.test(navigator.userAgent)) (function () {
    var sel = '.nk-nav a:not(.nk-home), .nk-dd-m a, .nk-more-m a, .nk-sub2 a, .card a, main .nk-sec a, main .nk-strip a, main .lx a, main .pbn a, main .nk-row a, .ftr-grid a, .ftr-in a';
    var mark = function (root) { $$(sel, root).forEach(function (a) { var h = a.getAttribute('href') || ''; if (!h || h.charAt(0) === '#' || /^(tel|mailto|javascript):/.test(h) || a.hasAttribute('download') || a.closest('.pager, .nkl-chips, .crumbs, .bc')) return; a.target = '_blank'; a.rel = 'noopener'; }); };
    mark(document);
    if ('MutationObserver' in window) new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1 && n.parentNode) mark(n.parentNode); }); }); }).observe(document.body, { childList: true, subtree: true });
  })();
  /* filter popups (listing): one open at a time; Cancel restores the boxes; search narrows long lists */
  (function () {
    var ss = document.querySelectorAll('.nkf-s'); if (!ss.length) return;
    function close(s) { if (!s) return; s.classList.remove('open'); s.querySelector('.nkf-r').setAttribute('aria-expanded', 'false'); }
    ss.forEach(function (s) {
      var f = s.querySelector('form'), r = s.querySelector('.nkf-r');
      var snap = function () { return Array.prototype.map.call(f.querySelectorAll('.nkf-o input'), function (i) { return i.checked; }); };
      var saved = snap();
      r.addEventListener('click', function () { var o = s.classList.contains('open'); ss.forEach(close); if (!o) { saved = snap(); s.classList.add('open'); r.setAttribute('aria-expanded', 'true'); if (window.innerWidth > 860) { var pr = f.getBoundingClientRect(); if (pr.bottom > innerHeight - 10) window.scrollBy({ top: pr.bottom - innerHeight + 20, behavior: 'smooth' }); } } });
      s.querySelector('.nkf-c').addEventListener('click', function () { f.querySelectorAll('.nkf-o input').forEach(function (i, k) { i.checked = saved[k]; }); close(s); });
      var q = f.querySelector('.nkf-q'); if (q) q.addEventListener('input', function () { var v = q.value.toLowerCase(); f.querySelectorAll('.nkf-o label').forEach(function (l) { l.hidden = l.textContent.toLowerCase().indexOf(v) < 0; }); });
    });
    document.addEventListener('click', function (e) { if (window.innerWidth > 860 && !e.target.closest('.nkf-s')) ss.forEach(close); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') ss.forEach(close); });
  })();
  /* search suggestions: products with photo + brands + categories */
  document.querySelectorAll('form.search').forEach(function (f) {
    var inp = f.querySelector('input[name=q]'); if (!inp || LL.demo) return;
    var box = document.createElement('div'); box.className = 'sugg'; box.hidden = true; f.appendChild(box);
    var t, last = '', esc = function (x) { return String(x).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    inp.setAttribute('autocomplete', 'off');
    inp.addEventListener('input', function () {
      clearTimeout(t); var v = inp.value.trim(); if (v.length < 2) { box.hidden = true; return; }
      t = setTimeout(function () {
        last = v; fetch(B + 'api/suggest?q=' + encodeURIComponent(v)).then(function (r) { return r.json(); }).then(function (r) {
          if (v !== last) return; var h = '';
          if (r.c.length || r.b.length) { h += '<div class="sg-t">'; r.c.forEach(function (c) { h += '<a href="' + esc(c.u) + '">' + esc(c.n) + ' <small>Category</small></a>'; }); r.b.forEach(function (c) { h += '<a href="' + esc(c.u) + '">' + esc(c.n) + ' <small>Brand</small></a>'; }); h += '</div>'; }
          r.p.forEach(function (p) { h += '<a class="sg-p" href="' + esc(p.u) + '"><img src="' + esc(p.i) + '" alt="" width="44" height="55" loading="lazy"><span><small>' + esc(p.b || '') + '</small>' + esc(p.n) + '</span><b>' + esc(p.pr) + '</b></a>'; });
          h += '<a class="sg-all" href="' + B + 'search?q=' + encodeURIComponent(v) + '">See all results for “' + esc(v) + '”</a>';
          box.innerHTML = h; box.hidden = false; if (window.LLcur) window.LLcur(box);
        }).catch(function () {});
      }, 180);
    });
    document.addEventListener('click', function (e) { if (!f.contains(e.target)) box.hidden = true; });
    inp.addEventListener('keydown', function (e) { if (e.key === 'Escape') box.hidden = true; });
  });

  /* load more on long listings */
  document.querySelectorAll('.lxl-grid').forEach(function (g) {
    var cs = g.children, step = 24; if (cs.length <= step) return;
    var shown = step; for (var i = step; i < cs.length; i++) cs[i].hidden = true;
    var w = document.createElement('div'); w.className = 'lmore'; w.innerHTML = '<p></p><div class="lm-bar"><i></i></div><button type="button" class="btn ghost">Load more</button>';
    g.parentNode.insertBefore(w, g.nextSibling);
    var upd = function () { w.querySelector('p').textContent = 'You have seen ' + Math.min(shown, cs.length) + ' of ' + cs.length + ' products'; w.querySelector('i').style.width = (Math.min(shown, cs.length) * 100 / cs.length) + '%'; w.querySelector('button').hidden = shown >= cs.length; };
    w.querySelector('button').addEventListener('click', function () { for (var i = shown; i < Math.min(shown + step, cs.length); i++) cs[i].hidden = false; shown += step; upd(); });
    upd();
  });

  /* Taka / Dollar switch: shows prices in USD for visitors abroad (orders are still in Taka) */
  (function () {
    var cur = 'bdt'; try { cur = localStorage.getItem('ll_cur') || ''; } catch (e) {}
    if (cur !== 'usd') cur = 'bdt';
    var rx = /৳\s?([\d,]+)/g, rate = +LL.usd || 122;
    function conv(root) {
      if (cur !== 'usd') return;
      var w = document.createTreeWalker(root || document.body, NodeFilter.SHOW_TEXT, null), n, list = [];
      while ((n = w.nextNode())) if (n.nodeValue.indexOf('৳') > -1 && !(n.parentNode.closest && n.parentNode.closest('script,style,textarea,input,.no-cur'))) list.push(n);
      list.forEach(function (n) { if (n.__bdt === undefined) n.__bdt = n.nodeValue; n.nodeValue = n.__bdt.replace(rx, function (m, d) { var v = parseInt(d.replace(/,/g, ''), 10) / rate; return '$' + (v >= 100 ? Math.round(v).toLocaleString('en-US') : v.toFixed(2)); }); });
    }
    window.LLcur = conv;
    document.querySelectorAll('[data-cur]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-cur') === cur); b.addEventListener('click', function () { try { localStorage.setItem('ll_cur', b.getAttribute('data-cur')); } catch (e) {} location.reload(); }); });
    if (cur === 'usd') {
      document.documentElement.classList.add('cur-usd'); conv();
      var busy = false; new MutationObserver(function (ms) { if (busy) return; busy = true; ms.forEach(function (m) { m.addedNodes.forEach(function (x) { if (x.nodeType === 1) conv(x); else if (x.nodeType === 3 && x.parentNode) conv(x.parentNode); }); if (m.type === 'characterData' && m.target.parentNode) conv(m.target.parentNode); }); busy = false; }).observe(document.body, { childList: true, subtree: true, characterData: true });
    }
  })();

  /* sell with us form */
  var sf = $('#sellF');
  if (sf) sf.addEventListener('submit', function (e) {
    e.preventDefault(); var m = $('#sellMsg'), btn = sf.querySelector('button[type=submit]');
    var d = {}; ['brand', 'name', 'phone', 'email', 'city', 'items', 'link', 'msg', 'web'].forEach(function (k) { d[k] = (sf[k].value || '').trim(); });
    d.cats = Array.prototype.map.call(sf.querySelectorAll('input[name=cats]:checked'), function (i) { return i.value; }).join(', ');
    if (!d.brand || !d.name || d.phone.length < 8) { m.hidden = false; m.className = 'sell-msg bad'; m.textContent = 'Please write your brand name, your name and a phone number.'; return; }
    if (LL.demo) { m.hidden = false; m.className = 'sell-msg ok'; m.textContent = 'This is a demo. On the real website your application reaches our team.'; return; }
    btn.disabled = true;
    fetch(B + 'api/partner', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(d) }).then(function (r) { return r.json(); }).then(function (r) {
      m.hidden = false; btn.disabled = false;
      if (r.ok) { m.className = 'sell-msg ok'; m.textContent = 'Thank you! We got your application. Our team will call you within 2 working days.'; sf.reset(); } else { m.className = 'sell-msg bad'; m.textContent = r.error || 'Something went wrong.'; }
    }).catch(function () { btn.disabled = false; m.hidden = false; m.className = 'sell-msg bad'; m.textContent = 'Network problem. Please try again.'; });
  });

  /* copy coupon code */
  document.addEventListener('click', function (e) { var c = e.target.closest('[data-copy]'); if (!c) return; var v = c.getAttribute('data-copy'); try { navigator.clipboard.writeText(v); } catch (x) {} try { sessionStorage.setItem('ll_cp', v); } catch (x) {} c.textContent = 'Copied ✓'; setTimeout(function () { c.textContent = 'Copy Code'; }, 1800); });
  /* back to top */
  // header shadow once the page scrolls; sections glide in as they come into view
  var hd = $('.hdr'); if (hd) { var hs = function () { hd.classList.toggle('sc', scrollY > 8); }; window.addEventListener('scroll', hs, { passive: true }); hs(); }
  if ('IntersectionObserver' in window && !(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) && !/HeadlessChrome/.test(navigator.userAgent)) {
    var rio = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); rio.unobserve(e.target); } }); }, { rootMargin: '0px 0px -8% 0px' });
    $$('main .nk-sec, main .perks').forEach(function (el) { if (el.getBoundingClientRect().top > innerHeight) { el.classList.add('rv'); rio.observe(el); } });
  }
  var tp = $('#totop'); if (tp) window.addEventListener('scroll', function () { tp.hidden = scrollY < 900; }, { passive: true });

  /* ---------- announcement rotation ---------- */
  var an = $('.announce');
  if (an) {
    var msgs = []; try { msgs = JSON.parse(an.getAttribute('data-msgs') || '[]'); } catch (e) {}
    if (msgs.length > 1) {
      var ai = 0, sp = an.querySelector('span');
      llWhenGo(function () { setInterval(function () { ai = (ai + 1) % msgs.length; sp.style.opacity = 0; setTimeout(function () { sp.textContent = msgs[ai]; sp.style.opacity = 1; }, 400); }, 3800); });
    }
  }

  /* ---------- drawer ---------- */
  $$('[data-open]').forEach(function (b) {
    b.addEventListener('click', function () { var d = document.getElementById(b.getAttribute('data-open')); d.hidden = false; document.body.style.overflow = 'hidden'; });
  });
  $$('[data-close]').forEach(function (b) {
    b.addEventListener('click', function () { var d = b.closest('.drawer'); d.hidden = true; document.body.style.overflow = ''; });
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { var d = $('.drawer:not([hidden])'); if (d) { d.hidden = true; document.body.style.overflow = ''; } } });

  /* ---------- hero slider (auto, swipe, dots) ---------- */
  var sl = $('[data-slider]');
  if (sl) {
    var ss = $$('.slide', sl), dots = $$('.dots button'), cur = 0, timer;
    var go = function (n) {
      cur = (n + ss.length) % ss.length;
      sl.classList.add('anim');
      ss.forEach(function (s, i) { s.classList.toggle('on', i === cur); });
      dots.forEach(function (d, i) { d.classList.toggle('on', i === cur); });
    };
    var play = function () { clearInterval(timer); if (ss.length > 1) timer = setInterval(function () { go(cur + 1); }, 5000); };
    dots.forEach(function (d, i) { d.addEventListener('click', function () { go(i); play(); }); });
    var pv = $('.sl-btn.prev'), nx = $('.sl-btn.next');
    if (pv) pv.addEventListener('click', function () { go(cur - 1); play(); });
    if (nx) nx.addEventListener('click', function () { go(cur + 1); play(); });
    var x0 = null, moved = false;
    sl.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; moved = false; }, { passive: true });
    sl.addEventListener('touchend', function (e) {
      if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 40) { moved = true; go(cur + (dx < 0 ? 1 : -1)); play(); }
    });
    sl.addEventListener('click', function (e) { if (moved) { e.preventDefault(); moved = false; } }, true);
    llWhenGo(play);
  }

  /* ---------- card buttons ---------- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-add]');
    if (a) { addToCart(a.getAttribute('data-add'), 1, ''); toast('Added to your bag <a href="' + B + 'cart" data-bag>View bag</a>'); return; }
    var w = e.target.closest('[data-wish]');
    if (w) {
      var id = +w.getAttribute('data-wish'), wl = load('ll_wish'), i = wl.indexOf(id);
      if (i > -1) { wl.splice(i, 1); toast('Removed from wishlist'); } else { wl.push(id); toast('Saved to wishlist <a href="' + B + 'wishlist">View</a>'); }
      save('ll_wish', wl); counts();
      if (document.getElementById('wishList') && i > -1) renderWish();
    }
  });

  /* ---------- product page ---------- */
  /* v2.0.12: product photo switch. The clicked photo always becomes the main photo, with a soft fade + slide. */
  function llSetMain(src, dir) {
    var m = $('#gMain'); if (!m || !src) return;
    var box = m.parentNode, L = $$('.g-thumbs button').map(function (b) { return b.getAttribute('data-img'); });
    $$('.g-thumbs button').forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-img') === src); });
    var dots = $$('.g-dots i', box), k = L.indexOf(src); dots.forEach(function (d, j) { d.classList.toggle('on', j === k); });
    if (m.getAttribute('src') === src && !m.hasAttribute('srcset')) return;
    if (dir === undefined) { var c = L.indexOf(m.getAttribute('src')); dir = c < 0 || k >= c ? 1 : -1; }
    $$('.g-fade', box).forEach(function (o) { o.parentNode.removeChild(o); });
    var n = new Image(), cs = getComputedStyle(m), done = false;
    n.className = 'g-fade'; n.alt = ''; n.setAttribute('aria-hidden', 'true');
    n.style.objectFit = cs.objectFit; n.style.objectPosition = cs.objectPosition; n.style.backgroundColor = cs.backgroundColor;
    n.style.setProperty('--gx', (dir < 0 ? -1 : 1) * 24 + 'px');
    var fin = function () { if (done) return; done = true; m.removeAttribute('srcset'); m.src = src; box.style.setProperty('--gbg', 'url("' + src + '")'); var rm = function () { if (n.parentNode) n.parentNode.removeChild(n); }; if (m.decode) m.decode().then(rm, rm); else setTimeout(rm, 60); };
    n.onload = function () { box.appendChild(n); n.getBoundingClientRect(); n.classList.add('in'); setTimeout(fin, 420); };
    n.onerror = fin;
    n.src = src;
  }
  window.llSetMain = llSetMain;
  (function () {
    var m = $('#gMain'), T = $$('.g-thumbs button'); if (m) m.parentNode.style.setProperty('--gbg', 'url("' + m.getAttribute('src') + '")'); if (!m || T.length < 2) return;
    var box = m.parentNode, L = function () { return T.map(function (b) { return b.getAttribute('data-img'); }); };
    var at = function () { var i = L().indexOf(m.getAttribute('src')); var on = T.findIndex ? T.findIndex(function (b) { return b.classList.contains('on'); }) : -1; return on >= 0 ? on : (i < 0 ? 0 : i); };
    var go = function (d) { var l = L(); llSetMain(l[(at() + d + l.length) % l.length], d); };
    var nav = document.createElement('div'); nav.className = 'g-nav';
    nav.innerHTML = '<button type="button" class="g-pv" aria-label="Previous photo">‹</button><button type="button" class="g-nx" aria-label="Next photo">›</button>';
    var dots = document.createElement('span'); dots.className = 'g-dots'; dots.innerHTML = T.map(function (b, j) { return '<i' + (j === 0 ? ' class="on"' : '') + '></i>'; }).join('');
    box.appendChild(nav); box.appendChild(dots);
    nav.addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; e.stopPropagation(); go(b.classList.contains('g-nx') ? 1 : -1); });
  })();

  var info = $('[data-product]');
  if (info) {
    var pid = info.getAttribute('data-product'), qty = $('#qty'), shade = '', pick = { s: '', z: '' };
    function variant() { shade = [pick.s, pick.z].filter(Boolean).join(' · '); }
    var sb = $('.shades button.on[data-shade]'); if (sb) pick.s = sb.getAttribute('data-shade');
    var zb = $('.sizes button.on'); if (zb) pick.z = zb.getAttribute('data-size');
    variant();
    $$('.shades button[data-shade]').forEach(function (b) {
      b.addEventListener('click', function () {
        $$('.shades button[data-shade]').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on');
        pick.s = b.getAttribute('data-shade'); $('#shadeName').textContent = pick.s; variant();
        var im = b.getAttribute('data-img'); if (im) llSetMain(im);
      });
    });
    $$('.sizes button').forEach(function (b) {
      b.addEventListener('click', function () {
        $$('.sizes button').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on');
        pick.z = b.getAttribute('data-size'); $('#sizeName').textContent = pick.z; variant();
      });
    });
    $$('[data-q]').forEach(function (b) {
      b.addEventListener('click', function () { var v = (+qty.value || 1) + (+b.getAttribute('data-q')); qty.value = Math.max(1, Math.min(+qty.max || 20, v)); });
    });
    $$('[data-add-pdp]').forEach(function (b) { b.addEventListener('click', function () { addToCart(pid, qty.value, shade); toast('Added to your bag <a href="' + B + 'cart" data-bag>View bag</a>'); }); });
    $$('[data-buy-now]').forEach(function (b) { b.addEventListener('click', function () { addToCart(pid, qty.value, shade); location.href = B + 'checkout'; }); });
    $$('.g-thumbs button').forEach(function (b) {
      b.addEventListener('click', function () { llSetMain(b.getAttribute('data-img')); });
    });
  }

  /* ---------- photo zoom (v1.9.1): hover zoom on PC, full-screen viewer with swipe + tap zoom everywhere ---------- */
  (function () {
    var main = $('#gMain'); if (!main) return;
    var box = main.parentNode;
    var list = function () { var t = $$('.g-thumbs button').map(function (b) { return b.getAttribute('data-img'); }); return t.length ? t : [main.getAttribute('src')]; };
    var cur = function () { var L = list(), s = main.getAttribute('src'); var i = L.indexOf(s); return i < 0 ? 0 : i; };
    var show = function (i, d) { var L = list(); i = (i + L.length) % L.length; llSetMain(L[i], d); return i; };
    box.classList.add('zoomable');
    if (matchMedia('(hover:hover) and (pointer:fine)').matches) {
      box.addEventListener('mousemove', function (e) { var r = box.getBoundingClientRect(); main.style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + '% ' + ((e.clientY - r.top) / r.height * 100) + '%'; main.style.transform = 'scale(2)'; });
      box.addEventListener('mouseleave', function () { main.style.transform = ''; });
    }
    var sx = 0, sy = 0;
    box.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; sy = e.touches[0].clientY; }, { passive: true });
    box.addEventListener('touchend', function (e) { var dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy; if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.5 && list().length > 1) { box.dataset.swiped = '1'; show(cur() + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1); setTimeout(function () { box.dataset.swiped = ''; }, 350); } });
    var lb = null, li = 0, z = 1, px = 0, py = 0;
    function paint() { var im = $('.lb-img', lb); im.style.transform = 'translate(' + px + 'px,' + py + 'px) scale(' + z + ')'; lb.classList.toggle('zoomed', z > 1); }
    function go(i) { var L = list(); li = (i + L.length) % L.length; z = 1; px = py = 0; $('.lb-img', lb).src = L[li]; $('.lb-n', lb).textContent = (li + 1) + ' / ' + L.length; paint(); }
    function close() { if (!lb) return; lb.parentNode.removeChild(lb); lb = null; document.documentElement.style.overflow = ''; show(li); }
    function open() {
      if (box.dataset.swiped) return;
      var L = list();
      lb = document.createElement('div'); lb.className = 'lb'; lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-label', 'Photo viewer');
      lb.innerHTML = '<button class="lb-x" aria-label="Close">✕</button><span class="lb-n"></span>' + (L.length > 1 ? '<button class="lb-p" aria-label="Previous photo">‹</button><button class="lb-nx" aria-label="Next photo">›</button>' : '') + '<div class="lb-s"><img class="lb-img" alt=""></div><small class="lb-h">Tap to zoom · swipe for more</small>';
      document.body.appendChild(lb); document.documentElement.style.overflow = 'hidden';
      go(cur());
      $('.lb-x', lb).onclick = close;
      if (L.length > 1) { $('.lb-p', lb).onclick = function () { go(li - 1); }; $('.lb-nx', lb).onclick = function () { go(li + 1); }; }
      var stage = $('.lb-s', lb), down = null, moved = false;
      stage.addEventListener('pointerdown', function (e) { down = { x: e.clientX, y: e.clientY, px: px, py: py }; moved = false; try { stage.setPointerCapture(e.pointerId); } catch (er) {} });
      stage.addEventListener('pointermove', function (e) { if (!down) return; var dx = e.clientX - down.x, dy = e.clientY - down.y; if (Math.abs(dx) + Math.abs(dy) > 8) moved = true; if (z > 1) { px = down.px + dx; py = down.py + dy; paint(); } });
      stage.addEventListener('pointerup', function (e) {
        if (!down) return; var dx = e.clientX - down.x, dy = e.clientY - down.y; down = null;
        if (z === 1 && moved && Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) && list().length > 1) { go(li + (dx < 0 ? 1 : -1)); return; }
        if (z === 1 && moved && dy > 90 && Math.abs(dy) > Math.abs(dx)) { close(); return; }
        if (!moved) { if (z > 1) { z = 1; px = py = 0; } else { var r = stage.getBoundingClientRect(); z = 2.5; px = (r.width / 2 - (e.clientX - r.left)) * 1.5; py = (r.height / 2 - (e.clientY - r.top)) * 1.5; } paint(); }
      });
    }
    box.addEventListener('click', function (e) { if (e.target.closest('a,button')) return; open(); });
    document.addEventListener('keydown', function (e) { if (!lb) return; if (e.key === 'Escape') close(); if (e.key === 'ArrowRight') go(li + 1); if (e.key === 'ArrowLeft') go(li - 1); });
  })();

  /* ---------- bag page ---------- */
  function lineHtml(it, p, i) {
    return '<div class="ci"><a href="' + p.url + '"><img src="' + esc(p.img) + '" alt="" width="96" height="96"></a>' +
      '<div><h3><a href="' + p.url + '">' + esc(p.name) + '</a></h3><small>' + (it.shade ? 'Shade: ' + esc(it.shade) + ' · ' : '') + money(p.price) + '</small>' +
      '<div class="qty"><button data-ci="' + i + '" data-d="-1" aria-label="Less">−</button><input value="' + it.qty + '" readonly aria-label="Quantity"><button data-ci="' + i + '" data-d="1" aria-label="More">+</button></div></div>' +
      '<div class="ci-r"><b>' + money(p.price * it.qty) + '</b><button class="rm" data-rm="' + i + '">Remove</button></div></div>';
  }
  function emptyBag(el) {
    el.innerHTML = '<div class="empty-box"><svg class="ic" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg><h2>Your bag is empty</h2><p>Find something you will love.</p><a class="btn" href="' + B + 'shop">Start shopping</a></div>';
  }
  function joinCart() {
    var c = cart();
    return fetchProducts(c.map(function (i) { return i.id; })).then(function (ps) {
      var m = {}; ps.forEach(function (p) { m[p.id] = p; });
      var keep = c.filter(function (i) { return m[i.id] && m[i.id].stock > 0; });
      if (keep.length !== c.length) setCart(keep);
      return { c: keep, m: m };
    });
  }
  function renderCart() {
    var el = $('#cartList'); if (!el) return;
    joinCart().then(function (d) {
      if (!d.c.length) { emptyBag(el); $('#cartSum').hidden = true; return; }
      var sub = 0;
      el.innerHTML = d.c.map(function (it, i) { var p = d.m[it.id]; sub += p.price * it.qty; return lineHtml(it, p, i); }).join('');
      var s = $('#cartSum'); s.hidden = false; $('[data-sub]', s).textContent = money(sub);
      var fr = $('[data-free]', s);
      if (fr) { var over = +fr.getAttribute('data-over'); fr.textContent = sub >= over ? 'You get free delivery!' : 'Add ' + money(over - sub) + ' more for free delivery.'; var cd = $('[data-cdel]', s); if (cd) cd.textContent = sub >= over ? 'Free' : 'Added at checkout'; }
    }).catch(function () { el.innerHTML = '<p class="err">Could not load your bag. Please refresh the page.</p>'; });
  }
  var cl = $('#cartList');
  if (cl) {
    renderCart();
    cl.addEventListener('click', function (e) {
      var c = cart(), b = e.target.closest('[data-ci]'), r = e.target.closest('[data-rm]');
      if (b) { var i = +b.getAttribute('data-ci'); c[i].qty = Math.max(1, Math.min(20, c[i].qty + (+b.getAttribute('data-d')))); setCart(c); renderCart(); }
      if (r) { c.splice(+r.getAttribute('data-rm'), 1); setCart(c); renderCart(); }
    });
  }

  /* ---------- wishlist page ---------- */
  function renderWish() {
    var el = $('#wishList'); if (!el) return;
    var wl = load('ll_wish');
    fetchProducts(wl).then(function (ps) {
      if (!ps.length) { el.innerHTML = '<div class="empty-box"><svg class="ic" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/></svg><h2>No saved items yet</h2><p>Tap the heart on any product to save it here.</p><a class="btn" href="' + B + 'shop">Browse products</a></div>'; return; }
      el.innerHTML = '<div class="grid">' + ps.map(function (p) {
        var off = p.old > p.price ? Math.round(100 - p.price * 100 / p.old) : 0;
        var bag = '<svg class="ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>';
        return '<article class="card' + (p.stock < 1 ? ' sold' : '') + '"><div class="card-m"><a class="card-img" href="' + p.url + '"><img src="' + esc(p.img) + '" alt="' + esc(p.name) + '" width="600" height="750"></a>' +
          (off ? '<div class="badges"><span class="badge off">-' + off + '%</span></div>' : '') + (p.stock < 1 ? '<span class="soldout">Sold out</span>' : '') +
          '<button class="wish on" data-wish="' + p.id + '" aria-label="Remove from wishlist"><svg class="ic" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/></svg></button>' +
          (p.stock < 1 ? '' : p.shades.length ? '<a class="quick" href="' + p.url + '">' + bag + '<span>Choose shade</span></a>' : '<button class="quick" data-add="' + p.id + '">' + bag + '<span>Add to bag</span></button>') +
          '</div><div class="card-b"><h3><a href="' + p.url + '">' + esc(p.name) + '</a></h3><p class="card-s">' + esc(p.size) + '</p><div class="price"><b>' + money(p.price) + '</b>' + (off ? '<s>' + money(p.old) + '</s>' : '') + '</div></div></article>';
      }).join('') + '</div>';
      counts();
    });
  }
  renderWish();

  /* ---------- checkout ---------- */
  var co = $('#coForm');
  if (co) {
    var data = null;
    var totals = function () {
      if (!data) return;
      var sub = 0; data.c.forEach(function (it) { sub += data.m[it.id].price * it.qty; });
      var area = (co.querySelector('[name=area]:checked') || {}).value;
      var free = +co.getAttribute('data-free'), del = free > 0 && sub >= free ? 0 : +co.getAttribute(area === 'out' ? 'data-out' : 'data-in');
      var dc = (cpOk && cpOk.sub === sub) ? cpOk.off : 0; if (cpOk && cpOk.sub !== sub) { cpCheck(cpOk.code, true); }
      var dr = $('[data-disc-row]'); if (dr) { dr.hidden = !dc; if (dc) { $('[data-disc]').textContent = '−' + money(dc); $('[data-disc-code]').textContent = cpOk.code; } }
      var cs = $('#coSum') || document; $('[data-sub]', cs).textContent = money(sub); $('[data-del]', cs).textContent = del ? money(del) : 'Free'; $('[data-total]').textContent = money(sub - dc + del);
    };
    var cpOk = null, cpMsg = $('#cpMsg');
    var curSub = function () { var t = 0; if (data) data.c.forEach(function (it) { t += data.m[it.id].price * it.qty; }); return t; };
    function cpCheck(code, quiet) {
      code = (code || '').trim(); if (!code) return;
      if (LL.demo) { if (!quiet) { cpMsg.hidden = false; cpMsg.textContent = 'Coupons work on the real website.'; } return; }
      var sb = curSub();
      fetch(B + 'api/coupon?code=' + encodeURIComponent(code) + '&sub=' + sb).then(function (r) { return r.json(); }).then(function (r) {
        cpOk = r.ok ? { code: r.code, off: r.off, sub: sb } : null; if (cpMsg) { cpMsg.hidden = false; cpMsg.className = r.ok ? 'ok' : 'bad'; cpMsg.textContent = r.ok ? 'Coupon applied: ' + r.text : r.error; } totals();
      }).catch(function () {});
    }
    var cpb = $('#cpBtn'); if (cpb) cpb.addEventListener('click', function () { cpCheck($('#cpIn').value); });
    try { var pc = sessionStorage.getItem('ll_cp'); if (pc && $('#cpIn')) { $('#cpIn').value = pc; setTimeout(function () { cpCheck(pc, true); }, 600); } } catch (e) {}
    var trxBox = $('#trxBox');
    function payT() { var v = (co.querySelector('[name=payment]:checked') || {}).value; if (trxBox) trxBox.hidden = !v || v === 'cod' || v === 'online'; var cb = $('#coBtn'); if (cb) cb.textContent = v === 'online' ? 'Continue to payment' : 'Confirm order'; }
    $$('[name=payment]', co).forEach(function (r) { r.addEventListener('change', payT); }); payT();
    joinCart().then(function (d) {
      data = d;
      if (!d.c.length) { emptyBag($('.cart-in')); return; }
      var v0 = 0; d.c.forEach(function (it) { v0 += d.m[it.id].price * it.qty; });
      px('InitiateCheckout', { content_ids: d.c.map(function (it) { return String(it.id); }), content_type: 'product', num_items: d.c.length, value: v0, currency: 'BDT' });
      $('#coItems').innerHTML = d.c.map(function (it) { var p = d.m[it.id]; return '<div class="co-it"><img src="' + esc(p.img) + '" alt="" width="56" height="56"><div><b>' + esc(p.name) + '</b><small>' + (it.shade ? esc(it.shade) + ' · ' : '') + 'Qty ' + it.qty + '</small></div><span>' + money(p.price * it.qty) + '</span></div>'; }).join('');
      totals();
    });
    $$('[name=area]', co).forEach(function (r) { r.addEventListener('change', totals); });
    // district typed: pick Inside / Outside Dhaka by itself (customer can still change it)
    if (co.elements.district) co.elements.district.addEventListener('change', function () { var v = this.value.trim().toLowerCase(); if (!v) return; var ra = co.querySelector('[name=area][value=' + (v === 'dhaka' ? 'in' : 'out') + ']'); if (ra && !ra.checked) { ra.checked = true; ra.dispatchEvent(new Event('change', { bubbles: true })); } });
    try { var saved = JSON.parse(localStorage.getItem('ll_me') || '{}'); ['name', 'phone', 'address', 'district', 'thana'].forEach(function (k) { if (saved[k] && co.elements[k]) co.elements[k].value = saved[k]; }); if (saved.area) { var ra = co.querySelector('[name=area][value=' + saved.area + ']'); if (ra) ra.checked = true; } } catch (e) {}
    // logged-in customer: fill from the account and offer saved addresses
    if (!LL.demo) fetch(B + 'api/me', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.in) return; var m = j.me, f = co.elements;
      if (m.name && !f['name'].value) f['name'].value = m.name;
      if (!f.phone.value) f.phone.value = m.phone;
      if (!m.addr.length) return;
      var sv = $('#coSaved'); sv.hidden = false;
      var pickA = function (x, btn) { f.address.value = x.address; if (x.name) f['name'].value = x.name; var ra = co.querySelector('[name=area][value=' + (x.area === 'out' ? 'out' : 'in') + ']'); if (ra) { ra.checked = true; ra.dispatchEvent(new Event('change', { bubbles: true })); } $$('button', sv).forEach(function (b) { b.classList.toggle('on', b === btn); }); };
      $('div', sv).innerHTML = m.addr.map(function (x, i) { return '<button type="button" data-ai="' + i + '"><b>' + esc(x.label) + '</b><span>' + esc(x.address) + '</span></button>'; }).join('');
      $$('button', sv).forEach(function (b) { b.addEventListener('click', function () { pickA(m.addr[+b.getAttribute('data-ai')], b); }); });
      var hit = -1; m.addr.forEach(function (x, i) { if (hit < 0 && x.address === f.address.value) hit = i; });
      if (!f.address.value || hit >= 0) pickA(m.addr[Math.max(0, hit)], $$('button', sv)[Math.max(0, hit)]);
      if (!f['name'].value) f['name'].value = m.name || (m.addr[0] || {}).name || '';
    }).catch(function () {});
    /* v2.0.23: save an unfinished checkout (name + valid phone) so the shop can call if the order is not placed */
    var dT = 0, dLast = '', placed = false;
    var draft = function (beacon) {
      if (LL.demo || placed || !data || !data.c.length) return; var f = co.elements;
      var ph = f.phone.value.replace(/[০-৯]/g, function (d) { return '০১২৩৪৫৬৭৮৯'.indexOf(d); }).replace(/\D/g, '').replace(/^880/, '0');
      if (!/^01[3-9]\d{8}$/.test(ph)) return;
      var b = JSON.stringify({ phone: ph, name: f.name.value, district: f.district ? f.district.value : '', thana: f.thana ? f.thana.value : '', address: f.address.value, website: f.website ? f.website.value : '', items: data.c });
      if (b === dLast) return; dLast = b;
      if (beacon && navigator.sendBeacon) navigator.sendBeacon(B + 'api/draft', new Blob([b], { type: 'application/json' }));
      else fetch(B + 'api/draft', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: b, keepalive: true }).catch(function () {});
    };
    co.addEventListener('input', function () { clearTimeout(dT); dT = setTimeout(draft, 2500); });
    addEventListener('pagehide', function () { draft(true); });
    co.addEventListener('submit', function (e) {
      e.preventDefault();
      var er = $('#coErr'), btn = $('#coBtn'), f = co.elements, bad = [];
      er.hidden = true; $$('.bad', co).forEach(function (x) { x.classList.remove('bad'); });
      var phone = f.phone.value.replace(/[০-৯]/g, function (d) { return '০১২৩৪৫৬৭৮৯'.indexOf(d); }).replace(/\D/g, '').replace(/^880/, '0');
      if (!f.name.value.trim()) bad.push(f.name);
      if (!/^01[3-9]\d{8}$/.test(phone)) bad.push(f.phone);
      if (f.district && !f.district.value.trim()) bad.push(f.district);
      if (f.thana && !f.thana.value.trim()) bad.push(f.thana);
      if (f.address.value.trim().length < 5) bad.push(f.address);
      var pay = (co.querySelector('[name=payment]:checked') || {}).value || 'cod';
      if (pay !== 'cod' && pay !== 'online' && f.trx.value.replace(/\W/g, '').length < 6) bad.push(f.trx);
      if (bad.length) { bad.forEach(function (x) { x.classList.add('bad'); }); bad[0].focus(); er.textContent = 'Please fill in your name, a valid 11 digit mobile number, district, thana and full address' + (pay !== 'cod' && pay !== 'online' ? ', and the Transaction ID.' : '.'); er.hidden = false; return; }
      if (!data || !data.c.length) return;
      var body = { coupon: cpOk ? cpOk.code : '', name: f.name.value, phone: phone, address: f.address.value, district: f.district ? f.district.value : '', thana: f.thana ? f.thana.value : '', area: (co.querySelector('[name=area]:checked') || {}).value, note: f.note.value, website: f.website.value, items: data.c, payment: pay, trx: f.trx ? f.trx.value : '', event_id: 'ev' + Date.now().toString(36) + Math.random().toString(36).slice(2, 7) };
      save('ll_me', { name: body.name, phone: phone, address: body.address, district: body.district, thana: body.thana, area: body.area });
      placed = true; clearTimeout(dT);
      btn.disabled = true; btn.textContent = 'Placing your order...';
      if (LL.demo) { // GitHub Pages preview: no server, so show a sample confirmation
        var code = 'LL' + Date.now().toString().slice(-8);
        try { var dl = JSON.parse(localStorage.getItem('ll_demo_orders') || '[]'); dl.unshift({ code: code, phone: phone, name: body.name, area: body.area, items: data.c.length, t: Date.now() }); localStorage.setItem('ll_demo_orders', JSON.stringify(dl.slice(0, 20))); } catch (x) {}
        localStorage.removeItem('ll_cart'); counts();
        $('.cart-in').innerHTML = '<div class="done-box"><span class="tick"><svg class="ic" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m5 12 5 5 9-10"/></svg></span><h2>Thank you, ' + esc(body.name) + '!</h2><p>Demo order <b>' + code + '</b> placed. On the real website this order goes straight to the admin panel and the shop calls you to confirm.</p><a class="btn" href="' + B + 'admin/">See the demo admin panel</a><a class="btn ghost" href="' + B + 'shop/">Continue shopping</a></div>';
        scrollTo(0, 0); return;
      }
      fetch(B + 'api/order', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
        .then(function (r) { return r.json(); })
        .then(function (r) {
          if (r.ok) { try { var ol = JSON.parse(localStorage.getItem('ll_orders') || '[]'); ol.unshift({ code: r.code, phone: phone, value: r.value || 0, t: Date.now() }); localStorage.setItem('ll_orders', JSON.stringify(ol.slice(0, 30))); } catch (x) {} px('Purchase', { currency: 'BDT', value: r.value || 0, content_ids: body.items.map(function (it) { return String(it.id); }), content_type: 'product' }, { eventID: body.event_id }); localStorage.removeItem('ll_cart'); location.href = r.url; }
          else { er.textContent = r.error || 'Something went wrong.'; er.hidden = false; btn.disabled = false; btn.textContent = 'Confirm order'; }
        })
        .catch(function () { er.textContent = 'Network problem. Please check your internet and try again.'; er.hidden = false; btn.disabled = false; btn.textContent = 'Confirm order'; });
    });
  }

  /* ---------- flash sale countdown (ends at midnight, then starts again) ---------- */
  var cd = $('[data-countdown]');
  if (cd) {
    var tick = function () {
      var n = new Date(), end = new Date(n); end.setHours(24, 0, 0, 0);
      var s = Math.max(0, Math.floor((end - n) / 1000)), p = function (x) { return (x < 10 ? '0' : '') + x; };
      $('[data-h]', cd).textContent = p(Math.floor(s / 3600)); $('[data-m]', cd).textContent = p(Math.floor(s % 3600 / 60)); $('[data-s]', cd).textContent = p(s % 60);
    };
    tick(); setInterval(tick, 1000);
  }

  /* ---------- product review form ---------- */
  var rv = $('#rvForm');
  /* v2.0.23: customer photos with the review: shrink in the browser (max 1200px JPEG), show small previews */
  var rvPh = [];
  if (rv && rv.elements.photos) rv.elements.photos.addEventListener('change', function () {
    var fs = [].slice.call(this.files || []).slice(0, 3 - rvPh.length), box = $('.rv-prev', rv);
    fs.forEach(function (f) {
      if (!/^image\//.test(f.type)) return; var u = URL.createObjectURL(f), im = new Image();
      im.onload = function () { var k = Math.min(1, 1200 / Math.max(im.width, im.height)), c = document.createElement('canvas'); c.width = Math.round(im.width * k); c.height = Math.round(im.height * k); c.getContext('2d').drawImage(im, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
        if (rvPh.length >= 3) return; var d = c.toDataURL('image/jpeg', 0.82); rvPh.push(d);
        var t = document.createElement('span'); t.innerHTML = '<img alt="" src="' + d + '"><button type="button" aria-label="Remove photo">×</button>'; box.appendChild(t);
        t.querySelector('button').onclick = function () { rvPh.splice(rvPh.indexOf(d), 1); t.remove(); }; };
      im.src = u;
    });
    this.value = '';
  });
  if (rv) rv.addEventListener('submit', function (e) {
    e.preventDefault();
    var f = rv.elements, er = $('.err', rv), btn = $('button', rv);
    var body = { product: rv.getAttribute('data-pid'), name: f.name.value.trim(), phone: f.phone.value, body: f.body.value.trim(), rating: (rv.querySelector('[name=rating]:checked') || {}).value || 5, website: f.website.value, photos: rvPh };
    if (!body.name || body.body.length < 5) { er.textContent = 'Please write your name and a few words.'; er.hidden = false; return; }
    var done = function () { rv.innerHTML = '<div class="done-box sm"><h3>Thank you, ' + esc(body.name) + '!</h3><p>Your review will show here after the shop checks it.</p></div>'; };
    if (LL.demo) { done(); return; }
    btn.disabled = true;
    fetch(B + 'api/review', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json(); })
      .then(function (r) { if (r.ok) done(); else { er.textContent = r.error || 'Something went wrong.'; er.hidden = false; btn.disabled = false; } })
      .catch(function () { er.textContent = 'Network problem. Please try again.'; er.hidden = false; btn.disabled = false; });
  });

  /* ---------- demo search (static preview has no server) ---------- */
  if (LL.demo && /\/search\/?$/.test(location.pathname)) {
    var qs = (new URLSearchParams(location.search).get('q') || '').trim().toLowerCase(), qc = new URLSearchParams(location.search).get('c') || '', shown = 0;
    $$('.grid .card').forEach(function (c) { var ok = (!qs || c.textContent.toLowerCase().indexOf(qs) > -1) && (!qc || c.getAttribute('data-c') === qc); c.hidden = !ok; if (ok) shown++; });
    var h = $('.list-h h1'); if (h && qs) h.textContent = 'Results for "' + qs + '"';
    var ct = $('.tools .count'); if (ct) ct.textContent = shown + ' product' + (shown === 1 ? '' : 's');
    var si = $('.search input'); if (si) si.value = qs;
  }

  /* ---------- demo: nothing found on search ---------- */
  if (LL.demo && /\/search\/?$/.test(location.pathname) && typeof shown !== 'undefined' && shown === 0 && qs) {
    var g = $('.grid'); if (g) g.insertAdjacentHTML('beforebegin', '<div class="empty-box"><h3>Nothing found for "' + esc(qs) + '"</h3><p>Try another word, like saree, heels or lipstick.</p><a class="btn" href="' + B + 'shop/">See all products</a></div>');
  }

  /* ---------- demo: order tracking (orders placed in this browser) ---------- */
  if (LL.demo && /\/track\/?$/.test(location.pathname)) {
    var tp = new URLSearchParams(location.search), tc = (tp.get('code') || '').trim().toUpperCase(), tph = (tp.get('phone') || '').replace(/\D/g, '').replace(/^88/, '');
    if (tc) {
      var mine = []; try { mine = JSON.parse(localStorage.getItem('ll_demo_orders') || '[]'); } catch (x) {}
      var o = mine.filter(function (x) { return x.code === tc && x.phone === tph; })[0];
      var tf = $('main form');
      var html = o ? '<div class="done-box sm"><h3>Order ' + esc(o.code) + '</h3><p>Hi ' + esc(o.name) + ', your order is <b>Pending</b>. The shop will call you soon to confirm. (Demo preview)</p></div>'
                   : '<p class="err">We could not find that order. Please check the order code and mobile number.</p>';
      if (tf) tf.insertAdjacentHTML('afterend', html);
    }
  }

  counts();
})();
/* close the "More" category menu when clicking elsewhere */
document.addEventListener('click', function (e) { var d = document.querySelector('.nav-more[open]'); if (d && !d.contains(e.target)) d.removeAttribute('open'); });

/* department card opens its category list (Nykaa style): full screen on phone, side panel on PC */
document.addEventListener('click', function (e) {
  var a = e.target.closest('[data-sub]');
  if (a) { var p = document.getElementById('dsub-' + a.getAttribute('data-sub')); if (p) { e.preventDefault(); p.hidden = false; p.scrollTop = 0; document.documentElement.classList.add('dsub-on'); } return; }
  if (e.target.closest('[data-sub-close]') || (document.documentElement.classList.contains('dsub-on') && !e.target.closest('.dsub'))) dsubClose();
});
function dsubClose() { document.querySelectorAll('.dsub').forEach(function (o) { o.hidden = true; }); document.documentElement.classList.remove('dsub-on'); }
document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && document.documentElement.classList.contains('dsub-on')) dsubClose(); });

/* sideways rows: drag with the mouse + arrow buttons on PC (like Nykaa) */
(function () {
  if (!window.matchMedia('(hover:hover) and (pointer:fine)').matches) return;
  var sel = '.nk-strip-in,.nk-row,.nk-circ,.nk-sub,.lx-cats-in,.lx-row,.nk-spot,.nk-disc2,.lxl-chips,.chips';
  document.querySelectorAll(sel).forEach(function (r) {
    if (r.closest('.drawer,.dsub')) return;
    var w = document.createElement('div'); w.className = 'hs-wrap';
    r.parentNode.insertBefore(w, r); w.appendChild(r);
    var mk = function (d) { var b = document.createElement('button'); b.type = 'button'; b.className = 'hs-btn hs-' + d; b.setAttribute('aria-label', d === 'l' ? 'Scroll left' : 'Scroll right');
      b.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' + (d === 'l' ? 'M15 6l-6 6 6 6' : 'M9 6l6 6-6 6') + '"/></svg>';
      b.addEventListener('click', function () { r.scrollBy({ left: (d === 'l' ? -1 : 1) * r.clientWidth * 0.8, behavior: 'smooth' }); }); w.appendChild(b); return b; };
    var L = mk('l'), R = mk('r');
    var upd = function () { var max = r.scrollWidth - r.clientWidth - 2; L.hidden = r.scrollLeft <= 2; R.hidden = r.scrollLeft >= max; };
    r.addEventListener('scroll', upd, { passive: true }); window.addEventListener('resize', upd); window.addEventListener('load', upd); upd();
    var down = false, sx = 0, sl = 0, moved = false;
    r.addEventListener('mousedown', function (e) { if (e.button !== 0) return; down = true; moved = false; sx = e.pageX; sl = r.scrollLeft; r.style.scrollSnapType = 'none'; });
    window.addEventListener('mousemove', function (e) { if (!down) return; var dx = e.pageX - sx; if (Math.abs(dx) > 5) { moved = true; r.classList.add('hs-drag'); } if (moved) { e.preventDefault(); r.scrollLeft = sl - dx; } });
    window.addEventListener('mouseup', function () { if (!down) return; down = false; r.classList.remove('hs-drag'); r.style.scrollSnapType = ''; });
    r.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
    r.addEventListener('dragstart', function (e) { e.preventDefault(); });
  });
})();
/* chip rows: bring the selected chip into view */
document.querySelectorAll('.chips a.on,.lxl-chips a.on').forEach(function (a) { var r = a.parentNode; if (r.scrollWidth > r.clientWidth) r.scrollLeft = a.offsetLeft - r.offsetLeft - (r.clientWidth - a.offsetWidth) / 2; });
/* phone: Filters / Sort bar sticks right under the header */
(function(){var h=document.querySelector('.hdr');if(!h||!document.querySelector('.lxl-sort'))return;var f=function(){document.documentElement.style.setProperty('--hh',h.offsetHeight+'px')};f();addEventListener('resize',f)})();

/* v2.0.9: product cards with 2-3 photos change photo by themselves (only while on screen) */
(function () {
  var cards = document.querySelectorAll('.card-img[data-n]'); if (!cards.length || !('IntersectionObserver' in window)) return;
  var seen = new Set(), k = 0;
  function show(a, i) { var im = a.querySelectorAll('img'), d = a.querySelectorAll('.cdots i'); a._i = i; for (var j = 0; j < im.length; j++) { im[j].classList.toggle('cur', j === i); if (d[j]) d[j].classList.toggle('on', j === i); } }
  cards.forEach(function (a) { a.classList.add('on'); a._d = (k++ % 6) * 450; show(a, 0); a.querySelectorAll('img').forEach(function (im, j) { if (j) im.loading = 'lazy'; }); });
  var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { seen.add(e.target); e.target.querySelectorAll('img[loading=lazy]').forEach(function (im) { im.loading = 'eager'; }); } else seen.delete(e.target); }); }, { rootMargin: '80px' });
  cards.forEach(function (a) { io.observe(a); });
  var t = 0; llWhenGo(function () { setInterval(function () { if (document.hidden) return; t += 300; seen.forEach(function (a) { if (a.matches(':hover')) return; a._w = (a._w || 0) + 300; if (a._w >= 3200 + a._d) { a._w = a._d = 0; var n = +a.getAttribute('data-n'); var im = a.querySelectorAll('img')[(a._i + 1) % n]; if (im && im.complete && im.naturalWidth) { a.classList.add('mv'); show(a, (a._i + 1) % n); } } }); }, 300); });
  document.addEventListener('mouseover', function (e) { var a = e.target.closest && e.target.closest('.card-img[data-n]'); if (a && !a._hv) { a._hv = 1; var n = +a.getAttribute('data-n'); a.classList.add('mv'); show(a, (a._i + 1) % n); a.addEventListener('mouseleave', function () { a._hv = 0; a._w = 0; }, { once: true }); } });
})();
