# Sambhav — Offline XAMPP Run & Verification Guide

## Open the Website
1. Double-click **`start_sambhav_full.bat`** (in `c:\Users\LENOVO\Desktop\Ultimate_SAMBHAV\` or `C:\xampp\htdocs\sambhav\`).
2. Visit **`http://localhost/sambhav/`** in Chrome or Edge.
3. Demo Login: **`demo@sambhav.in`** / **`Sambhav@2026`** (or click **One-Click Demo Login** on `auth.php`).

## Port Map (Zero Collisions)
| Service | Address | Status |
|---|---|---|
| **Website (Apache + PHP 8.2)** | `http://localhost/sambhav/` | Ready |
| **MySQL / MariaDB** | `127.0.0.1:3306` (`sambhav_platform`, `sambhav_avatar`, `sambhav_isl`) | Imported & Verified |
| **Sign Recognition AI** | `ws://127.0.0.1:8767/ws/recognize` (169 ISL classes, ONNX + MediaPipe) | Ready (all Python deps OK) |
| **Avatar E5 ONNX NLP** | `http://127.0.0.1:8766` | Optional (`pip install tokenizers nltk`); JS NLP fallback works offline! |
| **Avatar Whisper Server** | `http://127.0.0.1:8765` | Optional (`pip install faster-whisper`); Chrome/Edge Web Speech mic works directly! |

## Optional One-Time Python Package Install (for Whisper + E5 NLP Daemons)
All core packages (`cv2`, `mediapipe`, `onnxruntime`, `fastapi`, `uvicorn`, `sklearn`, `joblib`, `torch`, `pyttsx3`) are already installed. To enable the two optional Avatar Python daemons too:
```powershell
pip install faster-whisper tokenizers nltk
```

## Preserved Finalized Assets (Zero Changes)
All finalized files inside `sambhav-avatar/` (`Megan.glb`, `megan_diffuse_sambhav.jpg`, `sambhav_logo_black.png`, `animations-fallback.js`, `avatar-engine.js`, `audio-arbiter.js`, `whisper_server.py`, `nlp_server.py`) and the original `c:\Users\LENOVO\Desktop\sign_recog\` project remain completely untouched.

## Testing Offline 2-Tab Video Calling
1. Open Tab 1: `http://localhost/sambhav/meet.php?room=SMB-101&role=deaf`
2. Open Tab 2: `http://localhost/sambhav/meet.php?room=SMB-101&role=normal`
3. Allow camera/mic (mute one tab to avoid laptop speaker feedback).
4. Both tabs connect peer-to-peer offline via WebRTC (`iceServers: []`) using `sambhav_isl.webrtc_signals`.

## Future Cloud / Render Hosting Notes
- Replace `http://127.0.0.1:8767` in `assets/js/sign-client.js` with your hosted `wss://` Sign AI URL.
- Add STUN/TURN servers to `iceServers` in `meet.php` for calls across different public networks.
- Export `sambhav_platform`, `sambhav_avatar`, and `sambhav_isl` DBs via phpMyAdmin.
