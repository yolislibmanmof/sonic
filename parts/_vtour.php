<?php
# @Filename: _vtour.php (SONIC — Tur Virtual 360°, self-contained)
if (empty($sysconf['template']['sonic_vtour'])) return;
$vtTitle = trim((string)($sysconf['template']['sonic_vtour_title'] ?? 'Tur Virtual Perpustakaan'));
$vtSub   = trim((string)($sysconf['template']['sonic_vtour_sub'] ?? ''));
$vtEmbed = trim((string)($sysconf['template']['sonic_vtour_embed'] ?? ''));
if ($vtEmbed !== '' && function_exists('sonic_http_url')) $vtEmbed = sonic_http_url($vtEmbed);

$vtScenes = [];
$raw = str_replace(['\\r\\n', '\\n', '||'], "\n", (string)($sysconf['template']['sonic_vtour_scenes'] ?? ''));
foreach (preg_split('/\r\n|\r|\n/', $raw) as $ln) {
    $ln = trim($ln); if ($ln === '' || $ln[0] === '#') continue;
    $f = array_map('trim', explode('|', $ln));
    $name = $f[0] ?? ''; $pano = $f[1] ?? '';
    if ($name === '') continue;
    $vtScenes[] = ['name' => $name, 'pano' => $pano, 'thumb' => $f[2] ?? '', 'yaw' => (float)($f[3] ?? 0)];
}
if (!$vtScenes) $vtScenes[] = ['name' => 'Ruang Baca (demo)', 'pano' => '', 'thumb' => '', 'yaw' => 0];

$vtHot = [];
$rawH = str_replace(['\\r\\n', '\\n', '||'], "\n", (string)($sysconf['template']['sonic_vtour_hotspots'] ?? ''));
foreach (preg_split('/\r\n|\r|\n/', $rawH) as $ln) {
    $ln = trim($ln); if ($ln === '' || $ln[0] === '#') continue;
    $f = array_map('trim', explode('|', $ln));
    if (count($f) < 5) continue;
    $vtHot[] = ['from' => $f[0], 'yaw' => (float)$f[1], 'pitch' => (float)$f[2], 'to' => $f[3], 'label' => $f[4], 'text' => $f[5] ?? ''];
}
$vtCfg = json_encode(['scenes' => $vtScenes, 'hotspots' => $vtHot, 'embed' => $vtEmbed], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$vtThumb = $vtScenes[0]['thumb'] !== '' ? $vtScenes[0]['thumb'] : '';
?>
<style>
.svt-section{padding-top:2.5rem}
.svt-card{display:flex;align-items:center;gap:1.4rem;flex-wrap:wrap;background:var(--sonic-surface,#fff);border:1px solid var(--glass-border,rgba(44,131,160,.25));border-radius:18px;padding:1.4rem;box-shadow:0 16px 40px rgba(44,131,160,.12)}
.svt-prev{position:relative;width:220px;height:124px;border-radius:12px;overflow:hidden;flex:none;background:linear-gradient(135deg,#0e6b72,#2fa3ad 55%,#ffb020)}
.svt-prev img{width:100%;height:100%;object-fit:cover}
.svt-prev .svt-360{position:absolute;top:8px;left:8px;background:rgba(4,38,43,.85);color:#eaf6f7;font:700 .68rem/1 system-ui;padding:.35rem .55rem;border-radius:999px;letter-spacing:.08em}
.svt-info{flex:1;min-width:220px}
.svt-info h3{margin:0 0 .3rem;font-family:'TeX Gyre Adventor','Poppins',sans-serif;font-size:1.4rem;font-weight:800;color:var(--sonic-text,#24353b)}
.svt-info p{margin:0 0 .9rem;color:var(--sonic-muted,#7a7a7a);font-size:.92rem}
.svt-go{display:inline-flex;align-items:center;gap:.5rem;padding:.7rem 1.3rem;border:none;border-radius:11px;cursor:pointer;font:700 .9rem system-ui;color:#241a00;background:linear-gradient(135deg,#ffb020,#e08900);box-shadow:0 8px 20px rgba(224,137,0,.4);transition:transform .2s}
.svt-go:hover{transform:translateY(-2px)}
.svt-go svg{width:16px;height:16px}
html.svt-lock,html.svt-lock body{overflow:hidden}
.svt-ov{position:fixed;inset:0;z-index:9996;background:#04262b;opacity:0;pointer-events:none;transition:opacity .25s}
.svt-ov.on{opacity:1;pointer-events:auto}
.svt-ov canvas{position:absolute;inset:0;width:100%;height:100%;display:block;cursor:grab;touch-action:none}
.svt-ov canvas.grab{cursor:grabbing}
.svt-ov iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
.svt-top{position:absolute;top:0;left:0;right:0;display:flex;align-items:center;gap:.6rem;padding:.8rem 1rem;background:linear-gradient(180deg,rgba(4,38,43,.85),transparent);color:#eaf6f7;z-index:3}
.svt-top .svt-name{font:700 .95rem system-ui;margin-right:auto;text-shadow:0 1px 3px rgba(0,0,0,.6)}
.svt-btn{width:38px;height:38px;border-radius:10px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.1);color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background .2s}
.svt-btn:hover{background:rgba(255,255,255,.22)}
.svt-btn.on{background:#ffb020;color:#241a00;border-color:transparent}
.svt-btn svg{width:17px;height:17px}
.svt-list{position:absolute;top:64px;right:12px;bottom:12px;width:210px;overflow:auto;background:rgba(4,38,43,.88);backdrop-filter:blur(6px);border:1px solid rgba(255,255,255,.14);border-radius:14px;padding:.6rem;z-index:3;display:none}
.svt-list.on{display:block}
.svt-list button{display:flex;gap:.6rem;align-items:center;width:100%;padding:.5rem;border:none;border-radius:10px;background:none;color:#eaf6f7;cursor:pointer;font:600 .8rem system-ui;text-align:left}
.svt-list button.on{background:rgba(255,176,32,.25)}
.svt-list button:hover{background:rgba(255,255,255,.12)}
.svt-list .th{width:52px;height:32px;border-radius:6px;object-fit:cover;flex:none;background:linear-gradient(135deg,#0e6b72,#2fa3ad)}
.svt-hot{position:absolute;transform:translate(-50%,-50%);z-index:2;display:flex;flex-direction:column;align-items:center;gap:.3rem;background:none;border:none;cursor:pointer;color:#fff}
.svt-hot .dot{width:44px;height:44px;border-radius:50%;background:rgba(255,176,32,.92);color:#241a00;display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 6px rgba(255,176,32,.28);animation:svtPulse 2s infinite}
.svt-hot.info .dot{background:rgba(47,163,173,.92);color:#fff;box-shadow:0 0 0 6px rgba(47,163,173,.28)}
.svt-hot .dot svg{width:20px;height:20px}
.svt-hot .lb{font:700 .7rem system-ui;background:rgba(4,38,43,.8);padding:.25rem .5rem;border-radius:6px;white-space:nowrap}
@keyframes svtPulse{0%{box-shadow:0 0 0 4px rgba(255,176,32,.35)}70%{box-shadow:0 0 0 12px rgba(255,176,32,0)}100%{box-shadow:0 0 0 4px rgba(255,176,32,0)}}
.svt-pop{position:absolute;left:50%;bottom:24px;transform:translateX(-50%);max-width:min(480px,92vw);background:rgba(4,38,43,.94);border:1px solid rgba(255,255,255,.16);border-radius:14px;padding:1rem 1.2rem;color:#eaf6f7;z-index:4;display:none}
.svt-pop.on{display:block}
.svt-pop h4{margin:0 0 .4rem;font:700 .95rem system-ui;color:#ffb020}
.svt-pop p{margin:0;font-size:.85rem;line-height:1.6}
.svt-pop button{position:absolute;top:.5rem;right:.5rem;width:26px;height:26px;border:none;border-radius:7px;background:rgba(255,255,255,.12);color:#fff;cursor:pointer}
.svt-load{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#eaf6f7;font:600 .9rem system-ui;background:rgba(4,38,43,.6);z-index:5}
.svt-hint{position:absolute;bottom:14px;left:14px;color:rgba(234,246,247,.75);font:600 .72rem system-ui;z-index:2;text-shadow:0 1px 3px rgba(0,0,0,.6)}
@media (max-width:640px){.svt-list{width:160px}.svt-prev{width:100%;height:150px}}
@media (prefers-reduced-motion:reduce){.svt-hot .dot{animation:none}.svt-go,.svt-btn{transition:none}}
</style>

<section class="sonic-section svt-section" id="sonicVtour">
    <div class="svt-card">
        <div class="svt-prev">
            <?php if ($vtThumb !== ''): ?><img src="<?= htmlspecialchars($vtThumb) ?>" alt="" loading="lazy"><?php endif; ?>
            <span class="svt-360">360°</span>
        </div>
        <div class="svt-info">
            <h3><?= htmlspecialchars($vtTitle) ?></h3>
            <?php if ($vtSub !== ''): ?><p><?= htmlspecialchars($vtSub) ?></p><?php endif; ?>
            <button type="button" class="svt-go" onclick="window.SVT_open && SVT_open()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3.5 12h17M12 3.5c2.4 2.3 3.6 5.2 3.6 8.5s-1.2 6.2-3.6 8.5c-2.4-2.3-3.6-5.2-3.6-8.5s1.2-6.2 3.6-8.5z"/></svg>
                Mulai Tur Virtual
            </button>
        </div>
    </div>
</section>

<div class="svt-ov" id="svtOverlay" role="dialog" aria-modal="true" aria-label="Tur virtual 360">
    <?php if ($vtEmbed !== ''): ?>
    <iframe src="<?= htmlspecialchars($vtEmbed) ?>" allow="fullscreen; gyroscope; accelerometer" allowfullscreen title="Tur virtual"></iframe>
    <?php else: ?>
    <canvas id="svtCanvas"></canvas>
    <div id="svtHots"></div>
    <?php endif; ?>
    <div class="svt-top">
        <span class="svt-name" id="svtName"><?= htmlspecialchars($vtTitle) ?></span>
        <?php if ($vtEmbed === ''): ?>
        <button class="svt-btn" id="svtListBtn" title="Daftar ruang"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/></svg></button>
        <button class="svt-btn on" id="svtAutoBtn" title="Putar otomatis"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 12a8 8 0 1 1-2.3-5.6"/><path d="M20 3v4h-4"/></svg></button>
        <button class="svt-btn" id="svtGyroBtn" title="Gyroscope"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><ellipse cx="12" cy="12" rx="8.5" ry="3.5"/><path d="M12 3.5v17"/></svg></button>
        <?php endif; ?>
        <button class="svt-btn" id="svtFullBtn" title="Layar penuh"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg></button>
        <button class="svt-btn" id="svtCloseBtn" title="Tutup"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    </div>
    <?php if ($vtEmbed === ''): ?>
    <div class="svt-list" id="svtList"></div>
    <div class="svt-pop" id="svtPop"><button id="svtPopX" aria-label="Tutup"><i class="fas fa-times" aria-hidden="true"></i> </button><h4 id="svtPopT"></h4><p id="svtPopB"></p></div>
    <div class="svt-load" id="svtLoad">Memuat panorama…</div>
    <div class="svt-hint">Seret untuk melihat · scroll/pinch untuk zoom · klik titik untuk pindah ruang</div>
    <?php endif; ?>
</div>

<script>window.SONIC_VTOUR = <?= $vtCfg ?>;</script>
<script>
(function () {
  'use strict';
  var CFG = window.SONIC_VTOUR || {};
  var ov = document.getElementById('svtOverlay');
  if (!ov || !CFG.scenes || !CFG.scenes.length) return;
  var open = false, raf = 0;
  function lock(on) { document.documentElement.classList.toggle('svt-lock', on); }
  window.SVT_open = function () { open = true; ov.classList.add('on'); lock(true); if (viewer) viewer.start(); };
  function close() { open = false; ov.classList.remove('on'); lock(false); if (viewer) viewer.stop(); if (document.fullscreenElement) document.exitFullscreen().catch(function () {}); }
  document.getElementById('svtCloseBtn').addEventListener('click', close);
  document.getElementById('svtFullBtn').addEventListener('click', function () {
    if (document.fullscreenElement) document.exitFullscreen().catch(function () {});
    else ov.requestFullscreen && ov.requestFullscreen().catch(function () {});
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && open && !document.fullscreenElement) close(); });
  if (CFG.embed) { viewer = null; return; }

  var viewer = (function () {
    var canvas = document.getElementById('svtCanvas');
    var gl = canvas.getContext('webgl', { antialias: true }) || canvas.getContext('experimental-webgl');
    var load = document.getElementById('svtLoad');
    if (!gl) { load.textContent = 'Perangkat ini tidak mendukung WebGL.'; return null; }
    function sh(type, src) { var s = gl.createShader(type); gl.shaderSource(s, src); gl.compileShader(s); return s; }
    var prog = gl.createProgram();
    gl.attachShader(prog, sh(gl.VERTEX_SHADER, 'attribute vec2 p;varying vec2 v;void main(){v=p;gl_Position=vec4(p,0.,1.);}'));
    gl.attachShader(prog, sh(gl.FRAGMENT_SHADER, 'precision mediump float;varying vec2 v;uniform sampler2D t;uniform float yaw,pitch,fov,aspect;void main(){float f=1.0/tan(fov*0.5);vec3 fwd=vec3(sin(yaw)*cos(pitch),sin(pitch),-cos(yaw)*cos(pitch));vec3 right=normalize(cross(fwd,vec3(0.,1.,0.)));vec3 up=cross(right,fwd);vec3 d=normalize(fwd*f+right*(v.x*aspect)+up*v.y);float u=atan(d.z,d.x)/6.2831853+0.5;float w=0.5-asin(clamp(d.y,-1.,1.))/3.14159265;gl_FragColor=texture2D(t,vec2(u,w));}'));
    gl.linkProgram(prog); gl.useProgram(prog);
    var buf = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
    var loc = gl.getAttribLocation(prog, 'p'); gl.enableVertexAttribArray(loc); gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
    var U = { yaw: gl.getUniformLocation(prog, 'yaw'), pitch: gl.getUniformLocation(prog, 'pitch'), fov: gl.getUniformLocation(prog, 'fov'), aspect: gl.getUniformLocation(prog, 'aspect') };
    var tex = gl.createTexture(); gl.bindTexture(gl.TEXTURE_2D, tex);
    gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);

    var idx = 0, yaw = 0, pitch = 0, fov = 75 * Math.PI / 180, auto = true, gyro = false, drag = null, idle = 0, ready = false;
    var hots = [], hotLayer = document.getElementById('svtHots');

    function demoPano() {
      var c = document.createElement('canvas'); c.width = 2048; c.height = 1024; var x = c.getContext('2d');
      var g = x.createLinearGradient(0, 0, 0, 1024);
      g.addColorStop(0, '#dfe9ec'); g.addColorStop(.42, '#f4f8f9'); g.addColorStop(.55, '#e8eef0'); g.addColorStop(.56, '#b9c6ca'); g.addColorStop(1, '#8fa0a5');
      x.fillStyle = g; x.fillRect(0, 0, 2048, 1024);
      for (var i = 0; i < 16; i++) {
        var sx = i * 128;
        x.fillStyle = '#0e6b72'; x.fillRect(sx + 10, 400, 108, 180);
        x.fillStyle = '#0b4f55'; x.fillRect(sx + 10, 400, 108, 8); x.fillRect(sx + 10, 486, 108, 6); x.fillRect(sx + 10, 572, 108, 8);
        for (var r = 0; r < 2; r++) for (var b = 0; b < 9; b++) {
          x.fillStyle = 'hsl(' + ((i * 37 + r * 61 + b * 23) % 360) + ',55%,45%)';
          x.fillRect(sx + 16 + b * 11, 412 + r * 86, 8, 70);
        }
      }
      x.fillStyle = 'rgba(255,176,32,.9)'; x.fillRect(0, 386, 2048, 6);
      return c.toDataURL('image/png');
    }
    function loadScene(i) {
      idx = i; var s = CFG.scenes[i];
      yaw = (s.yaw || 0) * Math.PI / 180; pitch = 0; ready = false;
      load.style.display = 'flex'; load.textContent = 'Memuat panorama…';
      document.getElementById('svtName').textContent = s.name;
      var img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = function () {
        gl.bindTexture(gl.TEXTURE_2D, tex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, img);
        ready = true; load.style.display = 'none'; buildHots(); markList();
      };
      img.onerror = function () { load.textContent = 'Panorama tidak dapat dimuat — memakai ruang demo.'; var d = new Image(); d.onload = function () { gl.bindTexture(gl.TEXTURE_2D, tex); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, d); ready = true; setTimeout(function () { load.style.display = 'none'; }, 900); buildHots(); markList(); }; d.src = demoPano(); };
      img.src = s.pano !== '' ? s.pano : demoPano();
    }
    function dirOf(y, p) { return [Math.sin(y) * Math.cos(p), Math.sin(p), -Math.cos(y) * Math.cos(p)]; }
    function basis() {
      var f = dirOf(yaw, pitch);
      var r = [f[2], 0, -f[0]]; var rl = Math.hypot(r[0], r[2]) || 1; r = [r[0] / rl, 0, r[2] / rl];
      var u = [r[1] * f[2] - r[2] * f[1], r[2] * f[0] - r[0] * f[2], r[0] * f[1] - r[1] * f[0]];
      return { f: f, r: r, u: u };
    }
    function buildHots() {
      hotLayer.innerHTML = ''; hots = [];
      CFG.hotspots.forEach(function (h) {
        if (h.from !== CFG.scenes[idx].name) return;
        var b = document.createElement('button');
        b.className = 'svt-hot' + (h.to === 'info' ? ' info' : '');
        b.innerHTML = '<span class="dot">' + (h.to === 'info'
          ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8v.01"/></svg>'
          : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>') + '</span><span class="lb"></span>';
        b.querySelector('.lb').textContent = h.label;
        b.addEventListener('click', function () {
          if (h.to === 'info') { document.getElementById('svtPopT').textContent = h.label; document.getElementById('svtPopB').textContent = h.text || ''; document.getElementById('svtPop').classList.add('on'); }
          else { var t = CFG.scenes.findIndex(function (s) { return s.name === h.to; }); if (t > -1) loadScene(t); }
        });
        hotLayer.appendChild(b);
        hots.push({ el: b, d: dirOf(h.yaw * Math.PI / 180, h.pitch * Math.PI / 180) });
      });
    }
    document.getElementById('svtPopX').addEventListener('click', function () { document.getElementById('svtPop').classList.remove('on'); });
    var list = document.getElementById('svtList');
    CFG.scenes.forEach(function (s, i) {
      var b = document.createElement('button');
      b.innerHTML = (s.thumb ? '<img class="th" src="' + s.thumb.replace(/"/g, '&quot;') + '" alt="">' : '<span class="th"></span>') + '<span></span>';
      b.querySelector('span:last-child').textContent = s.name;
      b.addEventListener('click', function () { loadScene(i); });
      list.appendChild(b);
    });
    function markList() { Array.prototype.forEach.call(list.children, function (c, i) { c.classList.toggle('on', i === idx); }); }
    document.getElementById('svtListBtn').addEventListener('click', function () { list.classList.toggle('on'); this.classList.toggle('on', list.classList.contains('on')); });
    document.getElementById('svtAutoBtn').addEventListener('click', function () { auto = !auto; this.classList.toggle('on', auto); });
    document.getElementById('svtGyroBtn').addEventListener('click', function () {
      gyro = !gyro; this.classList.toggle('on', gyro);
      if (gyro && window.DeviceOrientationEvent) window.addEventListener('deviceorientation', onGyro);
      else window.removeEventListener('deviceorientation', onGyro);
    });
    function onGyro(e) { if (e.alpha == null) return; yaw = -e.alpha * Math.PI / 180; pitch = Math.max(-1.4, Math.min(1.4, (e.beta - 60) * Math.PI / 180)); }

    var pointers = new Map(), pinch = 0;
    canvas.addEventListener('pointerdown', function (e) { pointers.set(e.pointerId, [e.clientX, e.clientY]); canvas.setPointerCapture(e.pointerId); canvas.classList.add('grab'); idle = 0; if (pointers.size === 2) { var p = Array.from(pointers.values()); pinch = Math.hypot(p[0][0] - p[1][0], p[0][1] - p[1][1]); } });
    canvas.addEventListener('pointermove', function (e) {
      if (!pointers.has(e.pointerId)) return;
      var prev = pointers.get(e.pointerId); pointers.set(e.pointerId, [e.clientX, e.clientY]); idle = 0;
      if (pointers.size === 1) { yaw -= (e.clientX - prev[0]) * 0.0032; pitch += (e.clientY - prev[1]) * 0.0032; pitch = Math.max(-1.45, Math.min(1.45, pitch)); }
      else if (pointers.size === 2) { var p = Array.from(pointers.values()); var d = Math.hypot(p[0][0] - p[1][0], p[0][1] - p[1][1]); fov = Math.max(30 * Math.PI / 180, Math.min(100 * Math.PI / 180, fov - (d - pinch) * 0.002)); pinch = d; }
    });
    function up(e) { pointers.delete(e.pointerId); if (!pointers.size) canvas.classList.remove('grab'); }
    canvas.addEventListener('pointerup', up); canvas.addEventListener('pointercancel', up);
    canvas.addEventListener('wheel', function (e) { e.preventDefault(); fov = Math.max(30 * Math.PI / 180, Math.min(100 * Math.PI / 180, fov + e.deltaY * 0.0012)); idle = 0; }, { passive: false });
    document.addEventListener('keydown', function (e) {
      if (!open) return;
      if (e.key === 'ArrowLeft') yaw += 0.06; else if (e.key === 'ArrowRight') yaw -= 0.06;
      else if (e.key === 'ArrowUp') pitch = Math.min(1.45, pitch + 0.05); else if (e.key === 'ArrowDown') pitch = Math.max(-1.45, pitch - 0.05);
    });

    function frame() {
      if (!open) return;
      var dpr = Math.min(2, window.devicePixelRatio || 1);
      var W = canvas.clientWidth * dpr, H = canvas.clientHeight * dpr;
      if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; }
      gl.viewport(0, 0, W, H);
      if (auto && !pointers.size && !gyro) { idle++; if (idle > 120) yaw += 0.0007; }
      gl.uniform1f(U.yaw, yaw); gl.uniform1f(U.pitch, pitch); gl.uniform1f(U.fov, fov); gl.uniform1f(U.aspect, W / H);
      if (ready) gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
      var b = basis(), f = 1 / Math.tan(fov / 2), aspect = W / H;
      hots.forEach(function (h) {
        var den = h.d[0] * b.f[0] + h.d[1] * b.f[1] + h.d[2] * b.f[2];
        if (den < 0.08) { h.el.style.display = 'none'; return; }
        var x = (h.d[0] * b.r[0] + h.d[1] * b.r[1] + h.d[2] * b.r[2]) / den * f / aspect;
        var y = (h.d[0] * b.u[0] + h.d[1] * b.u[1] + h.d[2] * b.u[2]) / den * f;
        if (Math.abs(x) > 1.2 || Math.abs(y) > 1.2) { h.el.style.display = 'none'; return; }
        h.el.style.display = 'flex';
        h.el.style.left = ((x / 2 + 0.5) * canvas.clientWidth) + 'px';
        h.el.style.top = ((0.5 - y / 2) * canvas.clientHeight) + 'px';
      });
      raf = requestAnimationFrame(frame);
    }
    loadScene(0);
    return { start: function () { cancelAnimationFrame(raf); raf = requestAnimationFrame(frame); }, stop: function () { cancelAnimationFrame(raf); } };
  })();
})();
</script>