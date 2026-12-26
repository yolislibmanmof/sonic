/* ============================================================
   SONIC HOTFIX v2 — 2026.11.16 — terintegrasi mesin slider asli
   (sonic.js: foto 6 dtk, video ≤30 dtk, rAF). Tidak menduplikasi
   dots/panah/swipe/suara/ken-burns yang sudah ada.
   Diagnosa: SONIC_HOTFIX.report()  |  visual: ?shf-debug=1
   ============================================================ */
(function () {
  'use strict';
  if (window.__SONIC_HOTFIX_V2__) return; window.__SONIC_HOTFIX_V2__ = true;
  const D = document;
  const $ = (s, c) => (c || D).querySelector(s);
  const $$ = (s, c) => [...(c || D).querySelectorAll(s)];
  const store = {
    get(k, f){ try { const v = localStorage.getItem(k); return v === null ? f : v; } catch (e) { return f; } },
    set(k, v){ try { localStorage.setItem(k, v); } catch (e) {} }
  };
  const pad2 = n => String(n).padStart(2, '0');
  if (/[?&]shf-debug/.test(location.search)) D.documentElement.classList.add('shf-debug');

  function initSlider(){
    const slider = D.getElementById('sonicSlider');
    if (!slider) return;
    const slides = $$('.sonic-slide', slider);
    if (!slides.length) return;
    const API = () => window.SONIC_SLIDER || null;
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

    let fit = store.get('sonicFit', 'utuh');       // UTUH = tanpa potong (default sesuai perintah)
    let ratio = store.get('sonicRatio', 'penuh');  // PENUH = 100vh bawaan SONIC
    let userPaused = false, hover = false, inView = true, fallbackGuard = false;
    let epoch = performance.now(), shown = 0, lastIdx = -1;

    /* ---- Klaster kontrol (gaya identik tombol suara bawaan) ---- */
    const mkBtn = (icon, label) => {
      const b = D.createElement('button');
      b.type = 'button'; b.className = 'sonic-hotfix-btn';
      b.innerHTML = '<i class="fas ' + icon + '"></i>';
      b.setAttribute('aria-label', label); b.title = label;
      return b;
    };
    const ctl = D.createElement('div'); ctl.className = 'sonic-hotfix-ctl';
    const count = D.createElement('span'); count.className = 'sonic-hotfix-count';
    const pauseBtn = mkBtn('fa-pause', 'Jeda putar otomatis');
    const fitBtn = mkBtn('fa-compress-arrows-alt', 'Mode foto');
    const ratioBtn = mkBtn('fa-tv', 'Mode layar');
    const stack = D.createElement('div'); stack.className = 'sonic-hotfix-stack';
    const stackIn = D.createElement('div'); stackIn.className = 'sonic-hotfix-stack-in';
    stackIn.append(count, pauseBtn, fitBtn, ratioBtn);
    stack.appendChild(stackIn);
    const toggleBtn = mkBtn('fa-sliders-h', 'Tampilkan kontrol slider');
    toggleBtn.classList.add('sonic-hotfix-toggle');
    ctl.append(stack, toggleBtn);

    /* Panel lipat: default sembunyi; klik ikon buka/tutup; klik foto / Esc tutup */
    let ctlOpen = store.get('sonicCtl', 'closed') === 'open';
    function applyCtl(){
      slider.dataset.ctl = ctlOpen ? 'open' : 'closed';
      toggleBtn.setAttribute('aria-expanded', String(ctlOpen));
      toggleBtn.innerHTML = ctlOpen ? '<i class="fas fa-times"></i>' : '<i class="fas fa-sliders-h"></i>';
      toggleBtn.title = toggleBtn.ariaLabel = ctlOpen ? 'Sembunyikan kontrol slider' : 'Tampilkan kontrol slider';
      store.set('sonicCtl', ctlOpen ? 'open' : 'closed');
    }
    toggleBtn.addEventListener('click', () => { ctlOpen = !ctlOpen; applyCtl(); });
    slider.addEventListener('pointerdown', e => {
      if (ctlOpen && !e.target.closest('.sonic-hotfix-ctl, .sonic-slider-sound, .sonic-slider-arrow, .sonic-slider-dots')) { ctlOpen = false; applyCtl(); }
    });
    ctl.addEventListener('keydown', e => {
      if (e.key === 'Escape' && ctlOpen) { ctlOpen = false; applyCtl(); toggleBtn.focus(); }
    });
    applyCtl();
    const prog = D.createElement('div'); prog.className = 'sonic-hotfix-progress';
    const bar = D.createElement('i'); prog.appendChild(bar);
    slider.append(ctl, prog);
    if (reduce){ pauseBtn.hidden = true; prog.hidden = true; }
    if (slides.length < 2) count.hidden = true;

    /* ---- Mode UTUH: latar blur + foto contain, tanpa menyentuh mesin ---- */
    function ensureFit(el){
      const v = el.querySelector('video');
      let bg = el.querySelector(':scope > .sonic-fit-bg');
      let fg = el.querySelector(':scope > .sonic-fit-fg');
      const inline = el.style.backgroundImage;
      if (inline && inline !== 'none' && !v) el.dataset.shfBg = inline; // slide foto / video gagal
      if (fit === 'utuh'){
        if (el.dataset.shfBg === undefined) el.dataset.shfBg = inline || '';
        const src = v ? (v.getAttribute('poster') || '') : el.dataset.shfBg;
        if (!bg){ bg = D.createElement('div'); bg.className = 'sonic-fit-bg'; el.prepend(bg); }
        bg.style.backgroundImage = src || el.dataset.shfBg || '';
        bg.style.display = 'block';
        if (!v && el.dataset.shfBg){
          if (!fg){ fg = D.createElement('div'); fg.className = 'sonic-fit-fg'; el.appendChild(fg); }
          fg.style.backgroundImage = el.dataset.shfBg;
          fg.style.display = 'block';
          el.style.backgroundImage = 'none';
        }
      } else {
        if (el.dataset.shfBg !== undefined) el.style.backgroundImage = el.dataset.shfBg;
        if (bg) bg.style.display = 'none';
        if (fg) fg.style.display = 'none';
      }
    }
    function applyFit(){
      slider.dataset.fit = fit;
      slides.forEach(ensureFit);
      fitBtn.setAttribute('aria-pressed', String(fit === 'utuh'));
      fitBtn.innerHTML = fit === 'utuh' ? '<i class="fas fa-compress-arrows-alt"></i>' : '<i class="fas fa-expand"></i>';
      fitBtn.title = fitBtn.ariaLabel = fit === 'utuh'
        ? 'UTUH aktif — foto tampil penuh tanpa potong. Klik untuk PENUH.'
        : 'PENUH aktif — layar penuh, foto bisa terpotong. Klik untuk UTUH.';
      store.set('sonicFit', fit);
    }
    function applyRatio(){
      slider.dataset.h = ratio;
      ratioBtn.setAttribute('aria-pressed', String(ratio === 'sinema'));
      ratioBtn.innerHTML = ratio === 'sinema' ? '<i class="fas fa-film"></i>' : '<i class="fas fa-tv"></i>';
      ratioBtn.title = ratioBtn.ariaLabel = ratio === 'sinema'
        ? 'SINEMA aktif (rasio 2.4:1, cocok foto 1920×800). Klik untuk PENUH.'
        : 'PENUH aktif (100vh, cocok foto 1920×1080). Klik untuk SINEMA.';
      store.set('sonicRatio', ratio);
    }
    fitBtn.addEventListener('click', () => { fit = fit === 'utuh' ? 'penuh' : 'utuh'; applyFit(); });
    ratioBtn.addEventListener('click', () => { ratio = ratio === 'sinema' ? 'penuh' : 'sinema'; applyRatio(); });

    /* ---- Jeda/putar: pakai API hasil patch sonic.js; fallback hover-engine ---- */
    function setPaused(p){
      userPaused = p;
      const a = API();
      if (a){ p ? a.pause() : a.resume(); }
      else {
        slider.dispatchEvent(new MouseEvent(p ? 'mouseenter' : 'mouseleave'));
        if (!fallbackGuard){
          fallbackGuard = true;
          slider.addEventListener('mouseleave', () => {
            if (userPaused && !API()) setTimeout(() => slider.dispatchEvent(new MouseEvent('mouseenter')), 0);
          });
        }
      }
      pauseBtn.innerHTML = p ? '<i class="fas fa-play"></i>' : '<i class="fas fa-pause"></i>';
      pauseBtn.setAttribute('aria-pressed', String(p));
      pauseBtn.title = pauseBtn.ariaLabel = p ? 'Lanjutkan putar otomatis' : 'Jeda putar otomatis';
      if (!p) epoch = performance.now();
    }
    pauseBtn.addEventListener('click', () => setPaused(!userPaused));

    /* ---- Cermin kondisi pause mesin (untuk progress mode fallback) ---- */
    slider.addEventListener('mouseenter', () => { hover = true; });
    slider.addEventListener('mouseleave', () => { hover = false; });
    if ('IntersectionObserver' in window){
      new IntersectionObserver(en => { inView = en[0].isIntersecting; }, { threshold: .15 }).observe(slider);
    }

    /* ---- Keyboard (mesin asli belum punya) ---- */
    if (!slider.hasAttribute('tabindex')) slider.tabIndex = 0;
    slider.setAttribute('aria-roledescription', 'carousel');
    slider.addEventListener('keydown', e => {
      const a = API();
      if (e.key === 'ArrowRight'){ e.preventDefault(); a ? a.next() : $('#sliderNext')?.click(); }
      else if (e.key === 'ArrowLeft'){ e.preventDefault(); a ? a.prev() : $('#sliderPrev')?.click(); }
      else if (e.key === ' ' && !pauseBtn.hidden){ e.preventDefault(); setPaused(!userPaused); }
    });

    /* ---- Progress: presisi dari API; fallback dari video.currentTime / jam 6 dtk ---- */
    function activeIndex(){
      const a = API(); if (a) return a.current;
      for (let i = 0; i < slides.length; i++) if (slides[i].classList.contains('active')) return i;
      return 0;
    }
    function frame(now){
      if (!slider.isConnected) return;
      const i = activeIndex();
      if (i !== lastIdx){
        lastIdx = i; epoch = now; shown = 0;
        count.textContent = pad2(i + 1) + ' / ' + pad2(slides.length);
        ensureFit(slides[i]); // tangani slide video yang降级 jadi poster
      }
      const a = API();
      let p;
      if (a){ p = a.duration > 0 ? a.time / a.duration : 0; }
      else {
        const el = slides[i], v = el.querySelector('video');
        if (v && isFinite(v.duration) && v.duration > 0.2){
          p = v.currentTime / Math.min(v.duration, parseFloat(el.dataset.duration) || 30);
        } else {
          const frozen = userPaused || hover || D.hidden || !inView || reduce;
          if (frozen){ epoch = now - shown * 6000; p = shown; }
          else p = (now - epoch) / 6000;
        }
      }
      shown = Math.max(0, Math.min(1, p));
      bar.style.width = (shown * 100).toFixed(2) + '%';
      requestAnimationFrame(frame);
    }

    applyFit(); applyRatio();
    count.textContent = '01 / ' + pad2(slides.length);
    requestAnimationFrame(frame);

    window.SONIC_HOTFIX = {
      version: '2026.11.16-v2',
      report(){ return {
        slider: true, jumlahSlide: slides.length, api: !!API(),
        modeFoto: fit, modeLayar: ratio, jeda: userPaused,
        navbar: !!$('.sonic-navbar'), search: !!$('.sonic-input-wrap')
      }; }
    };
    if (window.SONIC_DEBUG) console.info('[SONIC Hotfix v2] aktif — diagnosa: SONIC_HOTFIX.report() • visual: ?shf-debug=1');
  }

  /* Rapikan baris chip: tombol Pindai ISBN (disuntik sonic-scholar.js) jadi chip sejajar */
  function initSearchTags(){
    const tags = D.getElementById('sonicQuickTags');
    const card = D.getElementById('search-wraper');
    if (!tags || !card) return;
    const place = () => {
      const scan = card.querySelector('.sonic-scan-inline');
      if (!scan) return false;
      if (scan.classList.contains('sonic-scan-chip')) return true;
      const isbn = tags.querySelector('[data-search-mode="isbn"]');
      if (isbn) isbn.insertAdjacentElement('afterend', scan); else tags.appendChild(scan);
      scan.classList.add('sonic-scan-chip');
      if (!scan.getAttribute('aria-label')) scan.setAttribute('aria-label', scan.title || 'Pindai ISBN');
      return true;
    };
    if (place()) return;
    /* Scholar bisa menyuntik belakangan — tunggu sampai muncul, lalu berhenti mengamati */
    const mo = new MutationObserver(() => { if (place()) mo.disconnect(); });
    mo.observe(card, { childList: true, subtree: true });
    setTimeout(() => mo.disconnect(), 8000);
  }
  function boot(){ initSlider(); initSearchTags(); }
  if (D.readyState === 'complete') boot();
  else D.addEventListener('DOMContentLoaded', boot, { once: true });
})();