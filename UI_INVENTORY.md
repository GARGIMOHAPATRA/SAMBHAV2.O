# Sambhav — UI Inventory & Redesign Blueprint

> **Baseline Source**: `Video Project 6.mp4` (7m40s walkthrough, 96 scene-change frames inspected via 5 contact sheets) + full written transcript + `Sambhav_Avatar_Full_Package.zip` + `sign_recog` (`Sambhav_ISL_Project.zip`).
> **Motto**: *"From Zero to Hero"* — accessible Indian Sign Language (ISL) ecosystem for children, adults, parents, and educators.
> **Deployment**: 100% Offline-first on local **XAMPP** (`http://localhost/sambhav/`) — ready for future cloud/Render hosting.

---

## 1. Existing Screen Inventory & Redesign Upgrades

| # | Screen / Feature | Old Baseline Observations | New Modern Redesign Upgrade |
|---|---|---|---|
| 1 | **Landing / Hero Page** (`index.php`) | Dark background, rotating Indian scene photos (hospital, railway, kirana, park, workplace), Sambhav logo, nav (`Home, Problem, Products, Features, FAQ, Contact Us`), accessibility + theme buttons, Login/Sign Up. | Warm ivory & sandstone light-first hero (with full dark mode), **live 3D Kasavu-saree Sambhav Avatar greeting** right in the hero stage, clear *"From Zero to Hero"* path, dual flagship product cards (**Sambhav Translate** & **Sambhav Connect**), Indian real-world impact carousel, feedback, FAQ accordion, offline badge. |
| 2 | **Accessibility & Assistive Tools Modal** (Global) | 4-tab dark modal (`Language: EN/HI/OR`, `Color Adjustment: Monochrome / High Sat / Low Sat / Invert`, `Content Adjustment: Text Scale / Line Height / Spacing / Highlight Links / Dyslexia / Magnifier`, `Orientation & Aids: Screen Reader / Hide Images / Reading Guide / Focus Mode / Big Cursor`). | Preserved **100% of features**, rebuilt with crisp modern cards, active status pills, instant live **EN / हिन्दी / ଓଡ଼ିଆ** UI translation dictionary, persistent `localStorage` across every page, keyboard Escape support, and high-contrast WCAG AA+ styling. |
| 3 | **Auth: Login & Sign Up** (`auth.php`) | Simple email/password login form. | Warm split-panel design with Sambhav Avatar visual welcome, role onboarding (Deaf/Hard of Hearing, Hearing Ally, Parent/Educator, Kid Learner), real PHP session + `password_hash` MySQL auth, and one-click offline **Demo Account** login. |
| 4 | **Dashboard** (`dashboard.php`) | Sidebar (`Dashboard, Translate, Communicate, Cultural ISL, News, Learn ISL, Accessibility, Light Mode, Sign Out`), 4 workspace cards, News feed panel, user profile pill. | Unified modern shell with clean warm sidebar, **"From Zero to Hero" XP/progress tracker**, **live offline AI service status pills** (MySQL, Whisper `:8765`, NLP `:8766`, Sign AI `:8767`), 4 flagship cards + Quick Avatar Sign bar + News digest + recent calls. |
| 5 | **Sambhav Translate — Standalone** (`translate.php`) | Toggle `Text/Speech → ISL` vs `ISL → Speech/Text`. Left: 3D robot avatar / webcam. Right: conversation feed, mic controls, font/speed sliders. | **Real 3D Kasavu Megan Avatar** (isolated iframe, 76 signs + EN/HI/OR NLP + Whisper/WebSpeech live mic + AudioArbiter tab-audio) **AND** real **169-class ConvBiGRUAttn ONNX Sign Recognition** (`ws://127.0.0.1:8767/ws/recognize`) with live MediaPipe Holistic skeleton overlay, `bg_isolate`/`gray_edge`/`edge_view`/`normal` vision modes, guidance tips, offline TTS, **plus a Split 2-Way Mode**! |
| 6 | **Connect Lobby & Visual Setup Guide** (`connect.php`) | 4-step Setup Guide modal (Framing, Lighting, Chest-Level Signing, Two-Way Live Sync), camera/mic test, Host/Join tabs, Role selector (Deaf/Mute vs Normal), Recent Calls table. | Clean modern lobby with live webcam & mic level meter, polished 4-step Visual Setup Guide modal, instant room code generator, role cards with visual icons, MySQL-persisted call history with one-click **Rejoin**. |
| 7 | **WebRTC Video Call** (`meet.php`) | Top avatar + local/remote cams, bottom CC bar, mic/cam/share/end buttons, playback speed bar. Needed a modern Google Meet feel. | **Google Meet-inspired spacious call studio**: clean rounded video tiles, floating centered control dock (Mic, Cam, Screen Share, CC, Chat/Transcript Drawer, Avatar Speed, Setup Guide, End Call), role-aware layout (Deaf sees Avatar + Sign AI self-PiP + remote caller; Hearing sees signer + live captions + TTS). **100% offline WebRTC** (`iceServers: []`) with PHP/MySQL signaling + WS fallback! |
| 8 | **Learning Portal** (`learn.php`) | Course grid with progress bar (`33%`), video playlist modal, "Mark as Watched". | **"From Zero to Hero" structured level roadmap** (Levels 0–4: Greetings → A–Z Fingerspelling → Daily Life → Places/Emergency → Full Sentences), interactive **3D Avatar demonstration studio** for all 76 signs + direct link to **Practice with AI Camera**, persisted MySQL completion & XP. |
| 9 | **Cultural & Heritage ISL** (`cultural.php`) | Cards for *Jana Gana Mana*, *Vande Mataram*, *Preamble to Constitution*. Clicking opened clickable word/stanza grid + 3D avatar + speed bar (`0.75x–3x`). | Elevated cultural gold-accent cards (+ *National Pledge*), clean side-by-side **Interactive Stanza/Word Stage** synced with the **3D Kasavu Megan Avatar**, word-by-word highlight, speed control (`0.75x–2.5x`), Play/Pause/Restart. |
| 10 | **Accessibility & ISL News** (`news.php`) | News card grid with category tags (`Policy & Inclusion, Technology, Community`), "Read Article & ISL Sign" modal with avatar speed controls. | Modern editorial bulletin with category filters, crisp typography, reading drawer with **live 3D Avatar signing** paragraph-by-paragraph with speed & pause controls (100% offline curated articles). |
| 11 | **ISL Dictionary** (`dictionary.php`) | *(Unified bonus hub from Avatar module + Sign Recog labels)* | Searchable, filterable dictionary merging **76 3D Avatar signs** (live preview!) + **169 Sign Recognition AI classes** with EN / HI / OR meanings and category pills. |
| 12 | **Profile & Settings** (`profile.php`) | Photo upload, Account Details, Accessibility Needs Profile (`Deaf, Hard of Hearing, Non-speaking, Other`), Language & System Preferences. | Polished settings cards with local photo upload (`uploads/`), saved MySQL profile, accessibility preset pills synced with Accessibility Suite, learning & call stats, feedback submission. |
| 13 | **Floating AI Chatbot Helper** (Global widget) | Orange corner floating button opening helper chat. | Friendly floating **Sambhav Guide** widget with quick chips, offline troubleshooting (ports 8765/8766/8767, camera tips, ISL grammar help), and one-click **"Sign Answer"** action when Avatar is present! |

---

## 2. Offline Service Port Map (Zero Collisions)

| Service | Host & Port | Tech | Purpose |
|---|---|---|---|
| **XAMPP Apache + PHP 8.2** | `http://localhost/sambhav/` | Apache + PHP | Serves full multi-page website + REST APIs + WebRTC MySQL signaling |
| **XAMPP MySQL / MariaDB** | `127.0.0.1:3306` | MariaDB | 3 clean DBs: `sambhav_platform`, `sambhav_avatar`, `sambhav_isl` |
| **Avatar Whisper Server** | `http://127.0.0.1:8765` | Python (`whisper_server.py`) | Optional low-latency EN/HI/OR audio transcription (unmodified) |
| **Avatar E5 ONNX NLP Server** | `http://127.0.0.1:8766` | Python (`nlp_server.py`) | Offline EN/HI/OR → ISL concept & SOV grammar (unmodified; client JS fallback built-in) |
| **Sign Recognition WS Server** | `ws://127.0.0.1:8767/ws/recognize` | Python FastAPI (`server_ws.py`) | Real-time 169-class ISL recognition (`ConvBiGRUAttn` ONNX + MediaPipe Holistic) + fallback signaling `/ws/signal/{room}` |

> **Port Conflict Resolved**: Sign Recognition originally defaulted to `8765`, which collided with Avatar's `whisper_server.py` (`8765`). Running `server_ws.py` on `8767` via `uvicorn server_ws:app --host 0.0.0.0 --port 8767` leaves ALL finalized Avatar files untouched!

---

## 3. Preserved Finalized Avatar Assets (Zero Modifications)
- `sambhav-avatar/assets/models/avatars/Megan.glb`
- `sambhav-avatar/assets/img/megan_diffuse_sambhav.jpg`
- `sambhav-avatar/assets/img/sambhav_logo_black.png`
- `sambhav-avatar/assets/js/animations-fallback.js`
- `sambhav-avatar/assets/js/avatar-engine.js`
- `sambhav-avatar/assets/js/audio-arbiter.js`
- `sambhav-avatar/python/whisper_server.py`
- `sambhav-avatar/python/nlp_server.py`
