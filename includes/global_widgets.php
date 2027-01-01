<!-- Accessibility & Assistive Tools Modal -->
<div class="modal-backdrop" id="a11yModal" role="dialog" aria-modal="true" aria-labelledby="a11yModalTitle">
  <div class="modal-panel">
    <div class="modal-head">
      <div style="display:flex;align-items:center;gap:12px">
        <span class="brand-mark"><?php echo ic('a11y', 18); ?></span>
        <div>
          <div id="a11yModalTitle" style="font-weight:750;font-size:1.02rem">Accessibility &amp; Language</div>
          <div style="font-size:0.78rem;color:var(--text-muted)">Customize display language, contrast, typography, and reading aids</div>
        </div>
      </div>
      <button type="button" class="btn-icon" data-close-modal aria-label="Close"><?php echo ic('x', 16); ?></button>
    </div>

    <div class="modal-body">
      <div class="tab-row" style="margin-bottom:18px;display:flex">
        <button type="button" class="tab-btn active" data-a11y-tab="lang">Language</button>
        <button type="button" class="tab-btn" data-a11y-tab="color">Contrast</button>
        <button type="button" class="tab-btn" data-a11y-tab="content">Typography</button>
        <button type="button" class="tab-btn" data-a11y-tab="orient">Reading Aids</button>
      </div>

      <div data-a11y-pane="lang">
        <div class="grid-2">
          <button type="button" class="a11y-opt" data-a11y-lang="en">
            <span class="pill pill-teal" style="margin-bottom:8px">EN</span>
            <strong>English</strong>
            <span>Default interface language</span>
          </button>
          <button type="button" class="a11y-opt" data-a11y-lang="hi">
            <span class="pill pill-violet" style="margin-bottom:8px">HI</span>
            <strong>हिन्दी (Hindi)</strong>
            <span>देवनागरी इंटरफ़ेस</span>
          </button>
        </div>
      </div>

      <div data-a11y-pane="color" style="display:none">
        <div class="grid-3">
          <button type="button" class="a11y-opt" data-a11y-col="normal"><strong>Default</strong><span>Balanced dark contrast</span></button>
          <button type="button" class="a11y-opt" data-a11y-col="mono"><strong>Monochrome</strong><span>Removes color hues</span></button>
          <button type="button" class="a11y-opt" data-a11y-col="high-sat"><strong>High Saturation</strong><span>Stronger color clarity</span></button>
          <button type="button" class="a11y-opt" data-a11y-col="low-sat"><strong>Low Saturation</strong><span>Calm reduced intensity</span></button>
          <button type="button" class="a11y-opt" data-a11y-col="invert"><strong>Invert Colors</strong><span>Preserves photos &amp; video</span></button>
        </div>
      </div>

      <div data-a11y-pane="content" style="display:none">
        <div class="card card-soft" style="display:flex;align-items:center;justify-content:space-between;gap:14px;padding:14px 18px;margin-bottom:16px">
          <div>
            <strong>Text Size</strong>
            <div style="font-size:0.78rem;color:var(--text-muted)">Adjust readability across every page</div>
          </div>
          <div style="display:flex;align-items:center;gap:8px">
            <button type="button" class="btn btn-sm btn-outline" id="a11yScaleMinus">A−</button>
            <button type="button" class="btn btn-sm btn-primary" id="a11yScaleReset"><span id="a11yScaleVal">100%</span></button>
            <button type="button" class="btn btn-sm btn-outline" id="a11yScalePlus">A+</button>
          </div>
        </div>
        <div class="grid-3">
          <button type="button" class="a11y-opt" data-a11y-toggle="lineHeight"><strong>Line Height</strong><span>Extra spacing · <b class="opt-state">OFF</b></span></button>
          <button type="button" class="a11y-opt" data-a11y-toggle="spacing"><strong>Letter Spacing</strong><span>Wider characters · <b class="opt-state">OFF</b></span></button>
          <button type="button" class="a11y-opt" data-a11y-toggle="links"><strong>Highlight Links</strong><span>Clear outlines · <b class="opt-state">OFF</b></span></button>
          <button type="button" class="a11y-opt" data-a11y-toggle="dyslexia"><strong>Dyslexia Font</strong><span>Easier letterforms · <b class="opt-state">OFF</b></span></button>
          <button type="button" class="a11y-opt" data-a11y-toggle="magnifier"><strong>Text Magnifier</strong><span>Hover zoom box · <b class="opt-state">OFF</b></span></button>
        </div>
      </div>

      <div data-a11y-pane="orient" style="display:none">
        <div class="grid-3">
          <button type="button" class="a11y-opt" data-a11y-toggle="screenReader"><strong>Voice Readout</strong><span>Reads hovered text · <b class="opt-state">OFF</b></span></button>
          <button type="button" class="a11y-opt" data-a11y-toggle="hideImg"><strong>Dim Images</strong><span>Calmer reading view · <b class="opt-state">OFF</b></span></button>
          <button type="button" class="a11y-opt" data-a11y-toggle="guide"><strong>Reading Guide</strong><span>Cursor focus line · <b class="opt-state">OFF</b></span></button>
          <button type="button" class="a11y-opt" data-a11y-toggle="focus"><strong>Focus Outline</strong><span>High-visibility rings · <b class="opt-state">OFF</b></span></button>
          <button type="button" class="a11y-opt" data-a11y-toggle="bigCursor"><strong>Large Cursor</strong><span>Easier pointer tracking · <b class="opt-state">OFF</b></span></button>
          <button type="button" class="a11y-opt" data-toggle-theme><strong>Switch Theme</strong><span>Dark / Light appearance</span></button>
        </div>
      </div>
    </div>

    <div class="modal-foot">
      <button type="button" class="btn btn-sm btn-ghost" id="a11yResetAll">Reset Defaults</button>
      <button type="button" class="btn btn-sm btn-primary" data-close-modal>Done</button>
    </div>
  </div>
</div>

<div id="sambhavReadingGuide"></div>
<div id="sambhavMagnifier"></div>

<!-- Modern Interactive Sambhav Assistant Chatbot -->
<div class="chat-drawer" id="sambhavChatDrawer" role="region" aria-label="Sambhav Assistant">
  <div class="chat-head">
    <div style="display:flex;align-items:center;gap:11px">
      <div style="position:relative">
        <span class="brand-mark" style="width:36px;height:36px;border-radius:12px"><?php echo ic('sparkles', 17); ?></span>
        <span style="position:absolute;bottom:-1px;right:-1px;width:10px;height:10px;border-radius:50%;background:#34D399;border:2px solid var(--surface)"></span>
      </div>
      <div>
        <div style="font-weight:800;font-size:0.94rem;line-height:1.2">Sambhav Assistant</div>
        <div style="font-size:0.71rem;color:var(--teal);font-weight:600">Online · Instant ISL Help</div>
      </div>
    </div>
    <div style="display:flex;gap:6px">
      <button type="button" class="btn-icon" id="clearChatBtn" style="width:30px;height:30px" title="Clear conversation"><span style="font-size:0.72rem;font-weight:800">↺</span></button>
      <button type="button" class="btn-icon" style="width:30px;height:30px" data-toggle-chat title="Close"><?php echo ic('x', 15); ?></button>
    </div>
  </div>
  <div class="chat-msgs" id="sambhavChatMsgs">
    <div class="chat-row bot">
      <span class="chat-ava"><?php echo ic('sparkles', 13); ?></span>
      <div class="chat-col">
        <div class="chat-bubble bot">Hello! I’m your Sambhav guide. Ask me anything about live translation, video calls, learning modules, cultural heritage, or accessibility settings.</div>
        <span class="chat-ts">Just now</span>
      </div>
    </div>
  </div>
  <div class="chat-chips">
    <button type="button" class="chip-btn" data-chat-quick="How do I translate?">Translation</button>
    <button type="button" class="chip-btn" data-chat-quick="How do video calls work?">Video Call</button>
    <button type="button" class="chip-btn" data-chat-quick="How do I learn ISL?">Learning</button>
    <button type="button" class="chip-btn" data-chat-quick="Accessibility and languages">Languages</button>
    <button type="button" class="chip-btn" data-chat-quick="National anthem">Cultural</button>
  </div>
  <form class="chat-input-row" id="sambhavChatForm">
    <input type="text" class="input" id="sambhavChatInput" placeholder="Ask a question..." style="padding:9px 14px;font-size:0.85rem;border-radius:999px">
    <button type="submit" class="btn btn-sm btn-primary" style="padding:0 16px;border-radius:999px"><?php echo ic('arrow_r', 15); ?></button>
  </form>
</div>

<!-- Clearly Labeled Floating Controls -->
<?php if (basename($_SERVER['PHP_SELF'] ?? '') !== 'meet.php'): ?>
<div class="fab-stack">
  <button type="button" class="fab-pill" data-open-a11y aria-label="Accessibility settings"><?php echo ic('a11y', 15); ?><span>Accessibility</span></button>
  <button type="button" class="fab-pill primary" data-toggle-chat aria-label="Open help assistant"><?php echo ic('chat', 15); ?><span>Help</span></button>
</div>
<?php endif; ?>

<!-- Friendly Expressive Sign-Out Confirmation Modal -->
<div class="modal-backdrop" id="signOutModal" role="dialog" aria-modal="true" aria-labelledby="signOutTitle">
  <div class="modal-panel" style="max-width:440px;text-align:center">
    <div class="modal-head" style="justify-content:flex-end;border-bottom:0;padding:14px 16px 0">
      <button type="button" class="btn-icon" data-close-modal aria-label="Close" style="width:32px;height:32px"><?php echo ic('x', 15); ?></button>
    </div>
    <div class="modal-body" style="padding:0 28px 24px">
      <div style="width:108px;height:108px;border-radius:50%;overflow:hidden;margin:0 auto 14px;border:2.5px solid rgba(45,212,191,0.48);box-shadow:0 12px 32px rgba(45,212,191,0.18);background:#070B14">
        <img src="<?php echo e(app_url('assets/landing/megan_cosmic.png')); ?>" alt="Wait, don't go!" style="width:100%;height:100%;object-fit:cover;object-position:center 12%">
      </div>
      <div id="signOutTitle" style="font-weight:850;font-size:1.22rem;margin-bottom:8px;letter-spacing:-0.01em">Wait — why are you leaving?</div>
      <p style="margin:0;color:var(--text-muted);font-size:0.9rem;line-height:1.58">Please don’t go just yet! Your saved preferences, learning progress, and video call setup stay ready whenever you want to continue.</p>
    </div>
    <div class="modal-foot" style="justify-content:center;gap:12px">
      <button type="button" class="btn btn-sm btn-primary" data-close-modal style="min-width:130px">Stay Here</button>
      <a href="<?php echo e(app_url('api/auth.php?action=logout&redirect=1')); ?>" id="confirmSignOutBtn" class="btn btn-sm btn-outline" style="min-width:120px;color:var(--coral);border-color:rgba(248,113,113,0.4)">Sign Out</a>
    </div>
  </div>
</div>

<div id="sambhavToast"></div>
<script src="<?php echo e(app_url('assets/js/sambhav-core.js')); ?>?v=6"></script>
</body>
</html>
