/**
 * Sambhav Global Core JS
 * - Accessibility & Assistive Tools Suite (EN/HI/OR, Color, Content, Reading)
 * - Dark / Light Theme Persistence (Default: Dark Obsidian)
 * - 3D Sign Interpreter Avatar Bridge
 * - Help Assistant Drawer
 * - Speech Synthesis (TTS) Helper + Toast
 */
(function () {
  'use strict';

  const A11Y_KEY = 'sambhav_a11y_v1';
  const THEME_KEY = 'sambhav_theme_v2';
  const DEFAULT_A11Y = {
    lang: 'en',
    color: 'normal',
    textScale: 1,
    lineHeight: false,
    spacing: false,
    links: false,
    dyslexia: false,
    magnifier: false,
    screenReader: false,
    hideImg: false,
    guide: false,
    focus: false,
    bigCursor: false,
  };

  // Multi-language UI dictionary (English / हिन्दी / ଓଡ଼ିଆ)
  const I18N = {
    en: {
      nav_home: 'Home', nav_products: 'Products', nav_features: 'Why Sambhav',
      nav_impact: 'Impact', nav_faq: 'FAQ', nav_login: 'Sign In', nav_signup: 'Get Started',
      nav_dashboard: 'Home', nav_translate: 'Translate', nav_connect: 'Video Call',
      nav_learn: 'Learning', nav_cultural: 'Cultural Heritage', nav_news: 'News',
      nav_dictionary: 'Dictionary', nav_profile: 'Account',
      hero_badge: 'Indian Sign Language AI',
      hero_cta_primary: 'Try Sambhav Free', hero_cta_secondary: 'Watch How It Works',
    },
    hi: {
      nav_home: 'होम', nav_products: 'उत्पाद', nav_features: 'विशेषताएँ',
      nav_impact: 'प्रभाव', nav_faq: 'प्रश्न', nav_login: 'लॉगिन', nav_signup: 'शुरू करें',
      nav_dashboard: 'होम', nav_translate: 'अनुवाद', nav_connect: 'वीडियो कॉल',
      nav_learn: 'सीखें', nav_cultural: 'सांस्कृतिक धरोहर', nav_news: 'समाचार',
      nav_dictionary: 'शब्दकोश', nav_profile: 'खाता',
      hero_badge: 'भारतीय सांकेतिक भाषा AI',
      hero_cta_primary: 'संभव शुरू करें', hero_cta_secondary: 'कैसे काम करता है',
    },
    or: {
      nav_home: 'ମୁଖ୍ୟ ପୃଷ୍ଠା', nav_products: 'ଉତ୍ପାଦ', nav_features: 'ବୈଶିଷ୍ଟ୍ୟ',
      nav_impact: 'ପ୍ରଭାବ', nav_faq: 'ପ୍ରଶ୍ନ', nav_login: 'ଲଗଇନ୍', nav_signup: 'ଆରମ୍ଭ କରନ୍ତୁ',
      nav_dashboard: 'ହୋମ୍', nav_translate: 'ଅନୁବାଦ', nav_connect: 'ଭିଡିଓ କଲ୍',
      nav_learn: 'ଶିଖନ୍ତୁ', nav_cultural: 'ସାଂସ୍କୃତିକ ଐତିହ୍ୟ', nav_news: 'ସମାଚାର',
      nav_dictionary: 'ଅଭିଧାନ', nav_profile: 'ଆକାଉଣ୍ଟ୍',
      hero_badge: 'ଭାରତୀୟ ସାଙ୍କେତିକ ଭାଷା AI',
      hero_cta_primary: 'ସମ୍ଭବ ଆରମ୍ଭ କରନ୍ତୁ', hero_cta_secondary: 'କିପରି କାମ କରେ',
    }
  };

  function getPrefs() {
    try {
      return Object.assign({}, DEFAULT_A11Y, JSON.parse(localStorage.getItem(A11Y_KEY) || '{}'));
    } catch (_) { return Object.assign({}, DEFAULT_A11Y); }
  }
  function savePrefs(p) {
    try { localStorage.setItem(A11Y_KEY, JSON.stringify(p)); } catch (_) {}
  }

  function applyTheme(t) {
    const theme = t === 'light' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', theme);
    try { localStorage.setItem(THEME_KEY, theme); } catch (_) {}
    document.querySelectorAll('[data-theme-label]').forEach(el => {
      el.textContent = theme === 'dark' ? 'Light Mode' : 'Dark Mode';
    });
    document.querySelectorAll('iframe[data-avatar-sync]').forEach(fr => {
      try {
        const bg = fr.id === 'culturalAvatar' ? 'cultural' : 'dark';
        fr.contentWindow.postMessage({ type: 'setBg', bg }, '*');
      } catch (_) {}
    });
  }

  function applyA11y(p) {
    const h = document.documentElement;
    h.setAttribute('data-a11y-color', p.color || 'normal');
    h.style.setProperty('--text-scale', String(p.textScale || 1));
    h.style.setProperty('--line-height-mult', p.lineHeight ? '1.35' : '1');
    h.style.setProperty('--letter-spacing-add', p.spacing ? '0.06em' : '0em');
    h.setAttribute('data-a11y-links', p.links ? '1' : '0');
    h.setAttribute('data-a11y-dyslexia', p.dyslexia ? '1' : '0');
    h.setAttribute('data-a11y-hide-img', p.hideImg ? '1' : '0');
    h.setAttribute('data-a11y-guide', p.guide ? '1' : '0');
    h.setAttribute('data-a11y-focus', p.focus ? '1' : '0');
    h.setAttribute('data-a11y-big-cursor', p.bigCursor ? '1' : '0');
    h.lang = p.lang || 'en';

    const dict = I18N[p.lang] || I18N.en;
    document.querySelectorAll('[data-i18n]').forEach(el => {
      const k = el.getAttribute('data-i18n');
      if (dict[k]) el.textContent = dict[k];
    });
    syncA11yModalUI(p);
  }

  function syncA11yModalUI(p) {
    const scaleLbl = document.getElementById('a11yScaleVal');
    if (scaleLbl) scaleLbl.textContent = Math.round((p.textScale || 1) * 100) + '%';
    document.querySelectorAll('[data-a11y-lang]').forEach(el => {
      el.classList.toggle('active', el.getAttribute('data-a11y-lang') === p.lang);
    });
    document.querySelectorAll('[data-a11y-col]').forEach(el => {
      el.classList.toggle('active', el.getAttribute('data-a11y-col') === p.color);
    });
    document.querySelectorAll('[data-a11y-toggle]').forEach(el => {
      const k = el.getAttribute('data-a11y-toggle');
      el.classList.toggle('active', !!p[k]);
      const st = el.querySelector('.opt-state');
      if (st) st.textContent = p[k] ? 'ON' : 'OFF';
    });
  }

  // Toast
  let toastTimer = null;
  function toast(msg, ms = 2600) {
    const el = document.getElementById('sambhavToast');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), ms);
  }

  // Speech Synthesis (TTS) helper
  function speak(text, lang = 'en-IN') {
    if (!('speechSynthesis' in window) || !text) return;
    try {
      window.speechSynthesis.cancel();
      const u = new SpeechSynthesisUtterance(String(text));
      u.lang = lang;
      u.rate = 0.96;
      window.speechSynthesis.speak(u);
    } catch (_) {}
  }
  function stopSpeak() {
    try { if ('speechSynthesis' in window) window.speechSynthesis.cancel(); } catch (_) {}
  }

  // Avatar postMessage helper
  function sendToAvatar(iframeOrId, payload) {
    const fr = typeof iframeOrId === 'string' ? document.getElementById(iframeOrId) : iframeOrId;
    if (!fr || !fr.contentWindow) return false;
    try { fr.contentWindow.postMessage(payload, '*'); return true; } catch (_) { return false; }
  }

  function botReply(q) {
    const s = q.toLowerCase();
    if (/hello|hi|namaste|hey/.test(s)) {
      return { text: 'Namaste! How can I help you navigate Sambhav today?', sign: 'NAMASTE', actions: [{ label: 'Open Translate', href: 'translate.php' }, { label: 'Video Call', href: 'connect.php' }] };
    }
    if (/translate|avatar|sign.*text|speech|voice|mic/.test(s)) {
      return { text: 'Use Voice / Text → ISL to speak or type in English or Hindi, or switch to ISL Camera → Voice to translate live signs into captions and audio.', sign: 'WELCOME', actions: [{ label: 'Open Translate', href: 'translate.php' }] };
    }
    if (/call|meet|webrtc|video|connect|room/.test(s)) {
      return { text: 'Open the Video Call Lobby, create a room code when ready, and share it. Both callers can view live captions, video, and the signing interpreter.', sign: 'THANK YOU', actions: [{ label: 'Open Video Call', href: 'connect.php' }] };
    }
    if (/learn|course|kid|child|alphabet|a-z|module/.test(s)) {
      return { text: 'Follow step-by-step modules in Learn ISL — greetings, A–Z fingerspelling, daily essentials, and public services — with live adjustable sign playback.', sign: 'GOOD', actions: [{ label: 'Start Learning', href: 'learn.php' }] };
    }
    if (/anthem|jana|vande|culture|preamble|pledge/.test(s)) {
      return { text: 'Cultural Heritage presents Jana Gana Mana and Vande Mataram with respectful fingerspelling alongside the Preamble and School Pledge.', sign: 'NAMASTE', actions: [{ label: 'Open Cultural Hub', href: 'cultural.php' }] };
    }
    if (/access|hindi|dark|light|dyslexia|font|contrast|magnif/.test(s)) {
      return { text: 'Customize language (English, Hindi), contrast modes, text size, dyslexia-friendly font, reading guide, or theme anytime.', sign: 'GOOD', actions: [{ label: 'Accessibility Settings', a11y: true }] };
    }
    return { text: 'I can help you jump to live translation, video calls, learning modules, cultural heritage, sign dictionary, or accessibility settings.', sign: 'HELP', actions: [{ label: 'Translate', href: 'translate.php' }, { label: 'Dictionary', href: 'dictionary.php' }] };
  }

  // Initialize immediately
  const savedTheme = (() => { try { return localStorage.getItem(THEME_KEY) || 'dark'; } catch (_) { return 'dark'; } })();
  applyTheme(savedTheme);

  document.addEventListener('DOMContentLoaded', () => {
    const prefs = getPrefs();
    applyA11y(prefs);

    // Theme toggles
    document.querySelectorAll('[data-toggle-theme]').forEach(btn => {
      btn.addEventListener('click', () => {
        const cur = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
        applyTheme(cur === 'dark' ? 'light' : 'dark');
        toast(cur === 'dark' ? 'Light theme enabled' : 'Dark theme enabled');
      });
    });

    // Mobile sidebar toggle
    const sidebar = document.getElementById('appSidebar');
    document.querySelectorAll('[data-toggle-sidebar]').forEach(b => {
      b.addEventListener('click', () => sidebar && sidebar.classList.toggle('open'));
    });

    // Accessibility Modal
    const a11yModal = document.getElementById('a11yModal');
    document.querySelectorAll('[data-open-a11y]').forEach(b => {
      b.addEventListener('click', () => a11yModal && a11yModal.classList.add('open'));
    });
    document.querySelectorAll('[data-close-modal]').forEach(b => {
      b.addEventListener('click', () => {
        const m = b.closest('.modal-backdrop');
        if (m) m.classList.remove('open');
      });
    });
    document.querySelectorAll('.modal-backdrop').forEach(m => {
      m.addEventListener('click', (e) => { if (e.target === m) m.classList.remove('open'); });
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        document.querySelectorAll('.modal-backdrop.open').forEach(m => m.classList.remove('open'));
        const cd = document.getElementById('sambhavChatDrawer');
        if (cd) cd.classList.remove('open');
      }
    });

    // A11y Tabs
    document.querySelectorAll('[data-a11y-tab]').forEach(btn => {
      btn.addEventListener('click', () => {
        const target = btn.getAttribute('data-a11y-tab');
        document.querySelectorAll('[data-a11y-tab]').forEach(b => b.classList.toggle('active', b === btn));
        document.querySelectorAll('[data-a11y-pane]').forEach(p => {
          p.style.display = p.getAttribute('data-a11y-pane') === target ? 'block' : 'none';
        });
      });
    });

    // A11y Language
    document.querySelectorAll('[data-a11y-lang]').forEach(el => {
      el.addEventListener('click', () => {
        const p = getPrefs();
        p.lang = el.getAttribute('data-a11y-lang');
        savePrefs(p); applyA11y(p);
        toast('Language updated: ' + p.lang.toUpperCase());
      });
    });
    // A11y Color
    document.querySelectorAll('[data-a11y-col]').forEach(el => {
      el.addEventListener('click', () => {
        const p = getPrefs();
        p.color = el.getAttribute('data-a11y-col');
        savePrefs(p); applyA11y(p);
      });
    });
    // A11y Toggles
    document.querySelectorAll('[data-a11y-toggle]').forEach(el => {
      el.addEventListener('click', () => {
        const p = getPrefs();
        const k = el.getAttribute('data-a11y-toggle');
        p[k] = !p[k];
        savePrefs(p); applyA11y(p);
        if (k === 'screenReader') toast(p[k] ? 'Hover any text to hear it read aloud' : 'Screen reader helper turned off');
      });
    });
    // Text Scale
    document.getElementById('a11yScaleMinus')?.addEventListener('click', () => {
      const p = getPrefs(); p.textScale = Math.max(0.85, +(p.textScale - 0.08).toFixed(2));
      savePrefs(p); applyA11y(p);
    });
    document.getElementById('a11yScalePlus')?.addEventListener('click', () => {
      const p = getPrefs(); p.textScale = Math.min(1.4, +(p.textScale + 0.08).toFixed(2));
      savePrefs(p); applyA11y(p);
    });
    document.getElementById('a11yScaleReset')?.addEventListener('click', () => {
      const p = getPrefs(); p.textScale = 1;
      savePrefs(p); applyA11y(p);
    });
    document.getElementById('a11yResetAll')?.addEventListener('click', () => {
      savePrefs(DEFAULT_A11Y); applyA11y(DEFAULT_A11Y);
      toast('Accessibility settings reset');
    });

    // Reading Guide pointer tracking
    const guideEl = document.getElementById('sambhavReadingGuide');
    const magEl = document.getElementById('sambhavMagnifier');
    document.addEventListener('mousemove', (e) => {
      if (guideEl && document.documentElement.getAttribute('data-a11y-guide') === '1') {
        guideEl.style.top = e.clientY + 'px';
      }
      if (magEl) {
        const p = getPrefs();
        if (p.magnifier) {
          const t = e.target;
          const txt = (t && t.innerText && t.children.length === 0) ? t.innerText.trim() : '';
          if (txt && txt.length > 2 && txt.length < 220) {
            magEl.textContent = txt;
            magEl.style.display = 'block';
            magEl.style.left = Math.min(window.innerWidth - 360, e.clientX + 18) + 'px';
            magEl.style.top = Math.min(window.innerHeight - 120, e.clientY + 18) + 'px';
          } else {
            magEl.style.display = 'none';
          }
        } else {
          magEl.style.display = 'none';
        }
      }
    });
    // Hover screen reader
    let srLast = '';
    document.addEventListener('mouseover', (e) => {
      const p = getPrefs();
      if (!p.screenReader) return;
      const t = e.target;
      if (t && t.children && t.children.length === 0) {
        const txt = (t.innerText || '').trim();
        if (txt && txt.length > 2 && txt.length < 180 && txt !== srLast) {
          srLast = txt;
          speak(txt, p.lang === 'hi' ? 'hi-IN' : 'en-IN');
        }
      }
    });

    // Modern Chatbot Drawer
    const chatDrawer = document.getElementById('sambhavChatDrawer');
    const chatMsgs = document.getElementById('sambhavChatMsgs');
    const chatForm = document.getElementById('sambhavChatForm');
    const chatInput = document.getElementById('sambhavChatInput');
    document.querySelectorAll('[data-toggle-chat]').forEach(b => {
      b.addEventListener('click', () => chatDrawer && chatDrawer.classList.toggle('open'));
    });
    document.getElementById('clearChatBtn')?.addEventListener('click', () => {
      if (!chatMsgs) return;
      chatMsgs.innerHTML = '<div class="chat-row bot"><span class="chat-ava"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2z"/></svg></span><div class="chat-col"><div class="chat-bubble bot">Chat cleared. How can I help you next?</div><span class="chat-ts">Just now</span></div></div>';
    });
    function nowTime() {
      try { return new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); } catch (_) { return ''; }
    }
    function appendChat(role, text, signHint, actions) {
      if (!chatMsgs) return;
      const row = document.createElement('div');
      row.className = 'chat-row ' + role;
      const col = document.createElement('div');
      col.className = 'chat-col';
      const b = document.createElement('div');
      b.className = 'chat-bubble ' + role;
      b.textContent = text;
      if (role === 'bot' && ((actions && actions.length) || signHint)) {
        const actWrap = document.createElement('div');
        actWrap.className = 'chat-actions';
        if (actions && actions.length) {
          actions.forEach(a => {
            if (a.a11y) {
              const btn = document.createElement('button');
              btn.type = 'button'; btn.className = 'chip-btn'; btn.textContent = a.label;
              btn.onclick = () => document.getElementById('a11yModal')?.classList.add('open');
              actWrap.appendChild(btn);
            } else if (a.href) {
              const lnk = document.createElement('a');
              lnk.href = a.href; lnk.className = 'chip-btn'; lnk.textContent = a.label + ' →';
              actWrap.appendChild(lnk);
            }
          });
        }
        const firstAvatar = document.querySelector('iframe[data-avatar-sync]');
        if (signHint && firstAvatar) {
          const sb = document.createElement('button');
          sb.type = 'button'; sb.className = 'chip-btn';
          sb.textContent = 'Watch "' + signHint + '"';
          sb.onclick = () => sendToAvatar(firstAvatar, { type: 'signText', text: signHint });
          actWrap.appendChild(sb);
        }
        if (actWrap.children.length) b.appendChild(actWrap);
      }
      const ts = document.createElement('span');
      ts.className = 'chat-ts'; ts.textContent = nowTime();
      col.appendChild(b); col.appendChild(ts);
      if (role === 'bot') {
        const ava = document.createElement('span');
        ava.className = 'chat-ava';
        ava.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2z"/></svg>';
        row.appendChild(ava);
      }
      row.appendChild(col);
      chatMsgs.appendChild(row);
      chatMsgs.scrollTop = chatMsgs.scrollHeight;
    }
    function handleChatSend(q) {
      const text = String(q || '').trim();
      if (!text) return;
      appendChat('user', text);
      if (chatInput) chatInput.value = '';
      const typing = document.createElement('div');
      typing.className = 'chat-row bot';
      typing.innerHTML = '<span class="chat-ava"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2z"/></svg></span><div class="chat-typing"><i></i><i></i><i></i></div>';
      chatMsgs.appendChild(typing);
      chatMsgs.scrollTop = chatMsgs.scrollHeight;
      setTimeout(() => {
        typing.remove();
        const r = botReply(text);
        appendChat('bot', r.text, r.sign, r.actions);
      }, 480);
    }
    chatForm?.addEventListener('submit', (e) => {
      e.preventDefault();
      handleChatSend(chatInput?.value || '');
    });
    document.querySelectorAll('[data-chat-quick]').forEach(b => {
      b.addEventListener('click', () => handleChatSend(b.getAttribute('data-chat-quick')));
    });

    // Sign-out confirmation modal
    const signOutModal = document.getElementById('signOutModal');
    const confirmSignOutBtn = document.getElementById('confirmSignOutBtn');
    document.querySelectorAll('[data-confirm-logout]').forEach(el => {
      el.addEventListener('click', (e) => {
        if (!signOutModal) return;
        e.preventDefault();
        if (confirmSignOutBtn && el.getAttribute('href')) {
          confirmSignOutBtn.setAttribute('href', el.getAttribute('href'));
        }
        signOutModal.classList.add('open');
      });
    });

    // FAQ accordions
    document.querySelectorAll('.faq-q').forEach(btn => {
      btn.addEventListener('click', () => btn.parentElement.classList.toggle('open'));
    });

    // Universal scroll-position persistence so refreshing stays EXACTLY where you were!
    try {
      const scrollKey = 'sambhav_scroll:' + location.pathname + location.search;
      const savedRaw = sessionStorage.getItem(scrollKey);
      const saveScroll = () => {
        try {
          const mainEl = document.querySelector('.app-main');
          const contentEl = document.querySelector('.app-content');
          const data = {
            y: window.scrollY || window.pageYOffset || 0,
            my: mainEl ? mainEl.scrollTop : 0,
            cy: contentEl ? contentEl.scrollTop : 0,
          };
          sessionStorage.setItem(scrollKey, JSON.stringify(data));
        } catch (_) {}
      };
      let st = null;
      const onScroll = () => { clearTimeout(st); st = setTimeout(saveScroll, 80); };
      window.addEventListener('scroll', onScroll, { passive: true });
      window.addEventListener('beforeunload', saveScroll);
      window.addEventListener('pagehide', saveScroll);
      document.querySelector('.app-main')?.addEventListener('scroll', onScroll, { passive: true });
      document.querySelector('.app-content')?.addEventListener('scroll', onScroll, { passive: true });

      if (savedRaw) {
        const s = JSON.parse(savedRaw);
        if (s && (s.y > 0 || s.my > 0 || s.cy > 0)) {
          if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
          const restore = () => {
            if (s.y > 0) window.scrollTo(0, s.y);
            const mainEl = document.querySelector('.app-main');
            const contentEl = document.querySelector('.app-content');
            if (mainEl && s.my > 0) mainEl.scrollTop = s.my;
            if (contentEl && s.cy > 0) contentEl.scrollTop = s.cy;
          };
          requestAnimationFrame(restore);
          window.addEventListener('load', () => setTimeout(restore, 60), { once: true });
        }
      }
    } catch (_) {}
  });

  window.Sambhav = { toast, speak, stopSpeak, sendToAvatar, applyTheme, getPrefs };
})();
