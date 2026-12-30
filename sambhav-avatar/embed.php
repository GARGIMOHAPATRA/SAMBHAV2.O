<?php
/**
 * Frameless Embed Bridge for Sambhav Avatar (Zero modifications to finalized avatar assets!)
 * Supports ?hero=1 mode:
 *   - Completely clean canvas (ZERO pills, ZERO Ready badges, ZERO text clutter)
 *   - Smooth 360° camera revolve -> graceful zoom-in on chest SAMBHAV logo -> return to signing pose
 *   - Automatically plays real ISL signs sequentially (waits for each sign to FULLY complete!)
 *   - Pauses auto-revolve immediately when user drags, hovers/wheels, or interacts so they can play freely
 *   - Broadcasts active word index to parent for sleek minimal word highlight strip
 */
$bg = isset($_GET['bg']) ? preg_replace('/[^a-zA-Z0-9#(),.\s\-]/', '', $_GET['bg']) : 'warm';
$compact = !empty($_GET['compact']);
$heroMode = !empty($_GET['hero']);
$snapMode = !empty($_GET['snap']);
$greeting = isset($_GET['greeting']) ? substr(trim($_GET['greeting']), 0, 120) : '';

$isTransparent = ($heroMode || $snapMode);
$isCultural = ($bg === 'cultural');
$bgCss = $isCultural
    ? 'radial-gradient(circle at 50% 35%, #162638 0%, #101628 60%, #070b14 100%)'
    : 'radial-gradient(circle at 50% 32%, #131c2e 0%, #090e1a 68%, #06090f 100%)';
$captionColor = '#f1f5f9';
$captionBg = 'rgba(10,16,28,0.82)';
$captionBorder = 'rgba(45,212,191,0.22)';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sambhav 3D Avatar</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    html, body {
      width: 100%; height: 100%; overflow: hidden;
      background: <?php echo $bgCss; ?>;
      font-family: 'Segoe UI Variable', system-ui, -apple-system, sans-serif;
    }
    #avatarCanvas { width: 100%; height: 100%; position: relative; cursor: grab; }
    #avatarCanvas:active { cursor: grabbing; }
    /* Always hide engine's internal "Ready · Megan" status div so it never duplicates! */
    #avatarCanvas > *:not(canvas) { display: none !important; }
    .hud-top {
      position: absolute; top: 10px; left: 10px; right: 10px;
      display: none;
      align-items: center; justify-content: space-between;
      pointer-events: none; z-index: 10;
    }
    .pill {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 4px 10px; border-radius: 999px;
      font-size: 11px; font-weight: 600;
      color: <?php echo $captionColor; ?>;
      background: <?php echo $captionBg; ?>;
      border: 1px solid <?php echo $captionBorder; ?>;
      backdrop-filter: blur(8px);
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .dot { width: 7px; height: 7px; border-radius: 50%; background: #0d9488; }
    .dot.busy { background: #a87d43; animation: pulse 1.1s infinite; }
    @keyframes pulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.3); } }
    <?php if ($heroMode || $snapMode): ?>
    #avatarCanvas > *:not(canvas) { display: none !important; }
    <?php endif; ?>
    .hud-bottom {
      position: absolute; left: 12px; right: 12px; bottom: 12px;
      display: <?php echo ($heroMode || $snapMode) ? 'none' : 'flex'; ?>;
      justify-content: center; pointer-events: none; z-index: 10;
    }
    .caption {
      max-width: 92%; text-align: center; padding: 6px 14px; border-radius: 999px;
      font-size: <?php echo $compact ? '12px' : '14px'; ?>; font-weight: 600;
      color: <?php echo $captionColor; ?>; background: <?php echo $captionBg; ?>; border: 1px solid <?php echo $captionBorder; ?>;
      backdrop-filter: blur(10px); opacity: 0; transform: translateY(6px); transition: all 0.2s ease;
    }
    .caption.show { opacity: 1; transform: translateY(0); }
    .loading-mask {
      position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px;
      color: <?php echo $captionColor; ?>; background: <?php echo $bgCss; ?>; z-index: 20; transition: opacity 0.45s ease;
    }
    .loading-mask.hide { opacity: 0; pointer-events: none; }
    .spinner { width: 24px; height: 24px; border-radius: 50%; border: 2px solid rgba(168,125,67,0.2); border-top-color: #a87d43; animation: spin 0.9s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }
  </style>
</head>
<body>
  <div id="avatarCanvas"></div>
  <div class="loading-mask" id="loadingMask">
    <div class="spinner"></div>
  </div>
  <div class="hud-top">
    <div class="pill"><span class="dot" id="statusDot"></span><span id="statusText">Initializing...</span></div>
    <div class="pill" id="countPill" style="display:none">76 ISL Signs</div>
  </div>
  <div class="hud-bottom"><div class="caption" id="captionBox"></div></div>

  <!-- Exact finalized Sambhav Avatar scripts (unmodified) -->
  <script src="assets/js/vendor/three.min.js"></script>
  <script src="assets/js/vendor/GLTFLoader.js"></script>
  <script src="assets/js/vendor/OrbitControls.js"></script>
  <script src="assets/js/animations-fallback.js?v=6"></script>
  <script src="assets/js/lexicon-data.js?v=6"></script>
  <script src="assets/js/nlp-isl.js?v=6"></script>
  <script src="assets/js/audio-arbiter.js?v=6"></script>
  <script src="assets/js/avatar-engine.js?v=6"></script>

  <script>
    (function () {
      const HERO_MODE = <?php echo $heroMode ? 'true' : 'false'; ?>;
      const SNAP_MODE = <?php echo $snapMode ? 'true' : 'false'; ?>;
      const TRANSPARENT_BG = <?php echo $isTransparent ? 'true' : 'false'; ?>;
      const statusText = document.getElementById('statusText');
      const statusDot = document.getElementById('statusDot');
      const captionBox = document.getElementById('captionBox');
      const loadingMask = document.getElementById('loadingMask');
      const countPill = document.getElementById('countPill');

      let engine = null;
      let dict = null;
      let isReady = false;
      const pendingCmds = [];

      // Hero sequential sign playlist (each sign COMPLETES cleanly before next starts!)
      const HERO_SIGNS = [
        { term: 'NAMASTE',       cat: 'WORD',   label: 'Namaste' },
        { term: 'WELCOME',       cat: 'WORD',   label: 'Welcome' },
        { term: 'GOOD MORNING',  cat: 'PHRASE', label: 'Good Morning' },
        { term: 'GOOD',          cat: 'WORD',   label: 'Good' },
        { term: 'ARE YOU FINE',  cat: 'PHRASE', label: 'Are You Fine' },
        { term: 'THANK YOU',     cat: 'PHRASE', label: 'Thank You' },
      ];
      let heroIdx = 0;
      let heroAutoPaused = false;
      let userInteracting = false;
      let userResumeTimer = null;
      let camAnimActive = false;

      function emit(payload) {
        try { window.parent.postMessage(Object.assign({ source: 'sambhav-avatar' }, payload), '*'); } catch (_) {}
      }

      function forceFingerspell(rawText) {
        if (!engine || !dict || !dict.alphabets) return null;
        let s = String(rawText || '');
        if (window.SambhavAvatarNLP && typeof window.SambhavAvatarNLP.toFingerspellLetters === 'function') {
          const toks = s.replace(/[^A-Za-z0-9\u0900-\u097F\u0B00-\u0B7F\s]/g, ' ').trim().split(/\s+/).filter(Boolean);
          const seq = [], spelled = [];
          toks.forEach((tok) => {
            const fs = window.SambhavAvatarNLP.toFingerspellLetters(tok, dict.alphabets);
            if (fs && fs.letters && fs.letters.length) {
              seq.push({ type: 'FINGERSPELL', term: fs.term, letters: fs.letters, expression: 'NEUTRAL' });
              spelled.push(fs.term);
            }
          });
          if (seq.length) {
            engine.resetPose(); engine.processedText = '';
            engine._enqueueNLPSequence({ sequence: seq });
            return { matched: [], fingerspelled: spelled, unsupported: [], gloss: spelled.map(x => '[' + x + ']').join(' '), forced: true };
          }
        }
        const letters = s.toUpperCase().replace(/[^A-Z]/g, '').split('').filter(ch => !!dict.alphabets[ch]);
        if (!letters.length) return null;
        engine.resetPose(); engine.processedText = '';
        letters.forEach((ch, idx) => {
          engine.enqueueKeyframes(dict.alphabets[ch], ch + (idx === letters.length - 1 ? ' ' : ''), 'NEUTRAL', { speedMult: 1.55, pauseMult: 0.45, holdMs: 140 });
        });
        if (typeof engine._appendReturnToPocket === 'function') engine._appendReturnToPocket();
        return { matched: [], fingerspelled: [letters.join('')], unsupported: [], gloss: '[' + letters.join('') + ']', forced: true };
      }

      // Smooth 360° cinematic showcase -> gentle zoom into chest SAMBHAV logo -> return to signing pose
      function runHeroCameraChoreography() {
        if (!engine || !engine.camera || !engine.controls) return;
        const cam = engine.camera;
        const ctrl = engine.controls;
        const basePos = cam.position.clone();
        const baseTarget = ctrl.target.clone();
        const baseR = Math.hypot(basePos.x - baseTarget.x, basePos.z - baseTarget.z) || 1.55;
        const baseY = basePos.y;
        const logoTarget = { x: 0.06, y: 1.33, z: 0.08 }; // exact chest SAMBHAV logo world coordinate on Megan!

        camAnimActive = true;
        const tStart = performance.now();
        // Phase 1 (0..4.8s): smooth 360° revolve around Megan
        // Phase 2 (4.8..7.8s): gentle zoom-in focusing directly on the chest SAMBHAV logo
        // Phase 3 (7.8..9.6s): pull back smoothly to signing frame
        const D1 = 4800, D2 = 3000, D3 = 1800, TOTAL = D1 + D2 + D3;
        const ease = (t) => t < 0.5 ? 2*t*t : 1 - Math.pow(-2*t + 2, 2)/2;

        function step(now) {
          if (!camAnimActive || userInteracting) { camAnimActive = false; return; }
          const dt = now - tStart;
          if (dt <= D1) {
            const u = ease(dt / D1);
            const angle = u * Math.PI * 2;
            const r = baseR * (1.06 + 0.08 * Math.sin(u * Math.PI));
            cam.position.set(baseTarget.x + Math.sin(angle) * r, baseY + 0.04 * Math.sin(u * Math.PI * 2), baseTarget.z + Math.cos(angle) * r);
            ctrl.target.set(baseTarget.x, baseTarget.y, baseTarget.z);
            ctrl.update();
          } else if (dt <= D1 + D2) {
            const u = ease((dt - D1) / D2);
            // Smooth curve into chest logo then subtle hold
            const k = u < 0.65 ? ease(u / 0.65) : 1.0;
            cam.position.set(
              baseTarget.x + (logoTarget.x + 0.04 - baseTarget.x) * k,
              baseY + (logoTarget.y + 0.02 - baseY) * k,
              (baseTarget.z + baseR) + (0.64 - (baseTarget.z + baseR)) * k
            );
            ctrl.target.set(
              baseTarget.x + (logoTarget.x - baseTarget.x) * k,
              baseTarget.y + (logoTarget.y - baseTarget.y) * k,
              baseTarget.z + (logoTarget.z - baseTarget.z) * k
            );
            ctrl.update();
          } else if (dt <= TOTAL) {
            const u = ease((dt - D1 - D2) / D3);
            cam.position.set(
              (logoTarget.x + 0.04) + (basePos.x - (logoTarget.x + 0.04)) * u,
              (logoTarget.y + 0.02) + (baseY - (logoTarget.y + 0.02)) * u,
              0.64 + (basePos.z - 0.64) * u
            );
            ctrl.target.set(
              logoTarget.x + (baseTarget.x - logoTarget.x) * u,
              logoTarget.y + (baseTarget.y - logoTarget.y) * u,
              logoTarget.z + (baseTarget.z - logoTarget.z) * u
            );
            ctrl.update();
          } else {
            cam.position.copy(basePos);
            ctrl.target.copy(baseTarget);
            ctrl.update();
            camAnimActive = false;
            startHeroSequentialSigns();
            return;
          }
          requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
      }

      // Strictly sequential sign loop: NEVER starts next sign until current sign finishes completely!
      function playHeroIndex(i) {
        if (!engine || !HERO_MODE || heroAutoPaused) return;
        heroIdx = ((i % HERO_SIGNS.length) + HERO_SIGNS.length) % HERO_SIGNS.length;
        const item = HERO_SIGNS[heroIdx];
        emit({ type: 'heroWord', idx: heroIdx, word: item.label, list: HERO_SIGNS.map(x => x.label) });
        engine.speed = 0.095;
        engine.pause = 460;
        engine.playSingle(item.term, item.cat);

        // Poll engine.pending & queue length so next sign ONLY starts after full completion + brief breath
        const waitStart = Date.now();
        const watcher = setInterval(() => {
          if (heroAutoPaused) { clearInterval(watcher); return; }
          const busy = (engine.animations && engine.animations.length > 0) || !!engine.activeStep || !!engine.flag;
          if (!busy && (Date.now() - waitStart) > 900) {
            clearInterval(watcher);
            setTimeout(() => { if (!heroAutoPaused) playHeroIndex(heroIdx + 1); }, 550);
          }
        }, 160);
      }

      function startHeroSequentialSigns() {
        heroAutoPaused = false;
        playHeroIndex(heroIdx);
      }

      function executeCmd(msg) {
        if (!msg || typeof msg !== 'object') return;
        if (msg.type === 'setBg') {
          const isCult = (msg.bg === 'cultural');
          if (engine && engine.scene && engine.renderer && window.THREE) {
            const c = document.createElement('canvas'); c.width = 256; c.height = 256;
            const cx = c.getContext('2d');
            const gr = cx.createRadialGradient(128, 92, 12, 128, 128, 195);
            if (isCult) {
              gr.addColorStop(0, '#1e3346');
              gr.addColorStop(0.55, '#13182b');
              gr.addColorStop(1, '#070b14');
            } else {
              gr.addColorStop(0, '#151f33');
              gr.addColorStop(1, '#070b14');
            }
            cx.fillStyle = gr; cx.fillRect(0, 0, 256, 256);
            engine.scene.background = new THREE.CanvasTexture(c);
          }
          document.body.style.background = isCult
            ? 'radial-gradient(circle at 50% 35%, #162638 0%, #101628 60%, #070b14 100%)'
            : 'radial-gradient(circle at 50% 32%, #131c2e 0%, #090e1a 68%, #06090f 100%)';
          return;
        }
        if (!isReady || !engine) {
          if (pendingCmds.length > 3) pendingCmds.shift();
          pendingCmds.push(msg);
          return;
        }
        try {
          if (msg.type === 'playHeroIndex' && typeof msg.idx === 'number') {
            camAnimActive = false;
            heroAutoPaused = false;
            playHeroIndex(msg.idx);
          } else if (msg.type === 'replayHeroOrbit') {
            userInteracting = false;
            runHeroCameraChoreography();
          } else if (msg.type === 'signText' && msg.text) {
            const raw = String(msg.text).trim();
            if (msg.clear !== false) engine.stop();
            let res = engine.signText(raw);
            if (!res || ((!res.matched || !res.matched.length) && (!res.fingerspelled || !res.fingerspelled.length))) {
              res = forceFingerspell(raw) || res;
            }
            emit({ type: 'gloss', data: res, text: raw });
          } else if (msg.type === 'enqueueTextLive' && msg.text) {
            const raw = String(msg.text).trim();
            let res = (typeof engine.enqueueTextLive === 'function') ? engine.enqueueTextLive(raw) : engine.signText(raw);
            if (!res || ((!res.matched || !res.matched.length) && (!res.fingerspelled || !res.fingerspelled.length))) {
              res = forceFingerspell(raw) || res;
            }
            emit({ type: 'gloss', data: res, text: raw, live: true });
          } else if (msg.type === 'playSingle' && msg.term) {
            const term = String(msg.term).trim().toUpperCase();
            const cat = String(msg.category || 'WORD').trim().toUpperCase();
            const ok = engine.playSingle(term, cat);
            if (!ok) {
              let res = engine.signText(term);
              if (!res || ((!res.matched || !res.matched.length) && (!res.fingerspelled || !res.fingerspelled.length))) {
                res = forceFingerspell(term) || res;
              }
              emit({ type: 'gloss', data: res, text: term });
            } else {
              emit({ type: 'gloss', data: { matched: [term], fingerspelled: [], gloss: term }, text: term });
            }
          } else if (msg.type === 'forceFingerspell' && msg.text) {
            const res = forceFingerspell(msg.text);
            emit({ type: 'gloss', data: res, text: String(msg.text) });
          } else if (msg.type === 'resetPose') {
            engine.stop();
            if (typeof engine.resetPose === 'function') engine.resetPose();
            captionBox.classList.remove('show');
          } else if (msg.type === 'stop') {
            engine.stop();
            captionBox.classList.remove('show');
          } else if (msg.type === 'setSpeed') {
            const v = parseFloat(msg.speed);
            if (!isNaN(v)) engine.speed = Math.max(0.03, Math.min(0.28, v));
          } else if (msg.type === 'setPause') {
            const p = parseInt(msg.pause, 10);
            if (!isNaN(p)) engine.pause = Math.max(80, Math.min(1800, p));
          }
        } catch (e) {
          emit({ type: 'error', message: String(e && e.message || e) });
        }
      }

      window.addEventListener('message', (ev) => executeCmd(ev.data));

      // Pause auto-revolve seamlessly when user drags, scrolls, or plays with Megan!
      const canvasEl = document.getElementById('avatarCanvas');
      const pauseOrbitOnInteract = () => {
        userInteracting = true;
        camAnimActive = false;
        clearTimeout(userResumeTimer);
      };
      canvasEl.addEventListener('pointerdown', pauseOrbitOnInteract);
      canvasEl.addEventListener('wheel', pauseOrbitOnInteract, { passive: true });

      (async () => {
        dict = await SambhavAvatarEngine.fetchDictionary();
        const totalCount =
          Object.keys(dict.alphabets || {}).length +
          Object.keys(dict.words || {}).length +
          Object.keys(dict.phrases || {}).length;
        if (!HERO_MODE && totalCount > 0) {
          countPill.style.display = 'none';
        }

        engine = new SambhavAvatarEngine.SambhavAvatar('#avatarCanvas', {
          speed: 0.095,
          pause: 540,
          dictionary: dict,
          onStatus: (txt) => {
            if (HERO_MODE) return;
            const clean = String(txt || 'Ready');
            statusText.textContent = clean.length > 36 ? clean.slice(0, 36) + '…' : clean;
            const busy = /signing|playing|spelling|live isl/i.test(clean);
            statusDot.classList.toggle('busy', busy);
            emit({ type: 'status', text: clean, busy });
          },
          onCaption: (cap) => {
            if (HERO_MODE) return;
            const t = String(cap || '').trim();
            captionBox.textContent = t;
            captionBox.classList.toggle('show', t.length > 0);
            emit({ type: 'caption', text: t });
          }
        });

        window.__sambhavEngine = engine;
        window.__sambhavDict = dict;

        try {
          await engine.loadAvatar('assets/models/avatars/Megan.glb', 'Megan');

          if (engine.scene && engine.renderer && window.THREE) {
            const isCult = <?php echo $isCultural ? 'true' : 'false'; ?>;
            // Clean, focused DARK obsidian-slate studio backdrop EVERYWHERE — ZERO planets, ZERO distracting rings!
            const c = document.createElement('canvas'); c.width = 512; c.height = 512;
            const cx = c.getContext('2d');
            const gr = cx.createRadialGradient(256, 200, 20, 256, 256, 360);
            if (isCult) {
              gr.addColorStop(0, '#1f3649');
              gr.addColorStop(0.55, '#131a2f');
              gr.addColorStop(1, '#070b14');
            } else {
              gr.addColorStop(0, '#172236');
              gr.addColorStop(0.6, '#0b111e');
              gr.addColorStop(1, '#06090f');
            }
            cx.fillStyle = gr; cx.fillRect(0, 0, 512, 512);
            engine.scene.background = new THREE.CanvasTexture(c);

            // Subtle studio rim lights to sculpt the 3D avatar cleanly against the dark stage
            const keySoft = new THREE.DirectionalLight(0xfff6ea, 0.42);
            keySoft.position.set(0.6, 2.0, 2.4);
            engine.scene.add(keySoft);

            const rimTeal = new THREE.DirectionalLight(0x2dd4bf, 0.48);
            rimTeal.position.set(-1.9, 1.8, -1.6);
            engine.scene.add(rimTeal);

            const rimViolet = new THREE.DirectionalLight(0x8b5cf6, 0.30);
            rimViolet.position.set(1.9, 1.4, -1.5);
            engine.scene.add(rimViolet);
          }

          isReady = true;
          loadingMask.classList.add('hide');
          statusText.textContent = 'Ready';
          emit({ type: 'ready', count: totalCount, source: dict.source });

          if (SNAP_MODE) {
            engine.camera.position.set(0.0, 1.38, 1.98);
            engine.controls.target.set(0.0, 1.26, 0.0);
            engine.controls.update();
            if (engine.renderer && engine.scene && engine.camera) {
              engine.renderer.render(engine.scene, engine.camera);
            }
            return;
          }

          if (pendingCmds.length) {
            const last = pendingCmds.pop();
            pendingCmds.length = 0;
            executeCmd(last);
          } else if (HERO_MODE) {
            emit({ type: 'heroWord', idx: 0, word: HERO_SIGNS[0].label, list: HERO_SIGNS.map(x => x.label) });
            setTimeout(() => runHeroCameraChoreography(), 400);
          } else {
            const greeting = <?php echo json_encode($greeting); ?>;
            if (greeting) setTimeout(() => executeCmd({ type: 'signText', text: greeting }), 700);
          }
        } catch (err) {
          loadingMask.innerHTML = '<div style="font-size:12px;font-weight:500;padding:18px;text-align:center;opacity:0.75">WebGL preview unavailable</div>';
          emit({ type: 'error', message: String(err && err.message || err) });
        }
      })();
    })();
  </script>
</body>
</html>
