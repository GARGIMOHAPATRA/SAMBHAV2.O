# SAMBHAV — GitHub Push & Cloud Hosting Guide

Local offline XAMPP (`http://localhost/sambhav/`) remains **100% intact and untouched** — this guide only publishes the live copy online.

## 1. Push This Repository to GitHub (`sambhav2426@gmail.com`)
The repository in `c:\Users\LENOVO\Desktop\Ultimate_SAMBHAV` is already initialized and committed locally with author `sambhav2426@gmail.com`.
> **Note:** `sambhav-avatar/python/models/e5_small_onnx/onnx/model_quantized.onnx` (112.83 MB) is ignored in `.gitignore` because GitHub blocks files over 100 MB. It stays intact on your laptop for 100% offline XAMPP use, and online uses the built-in JS NLP fallback.

1. Sign in to GitHub as **`sambhav2426@gmail.com`** and create a new empty repository named **`sambhav-ultimate`**.
2. In PowerShell inside `c:\Users\LENOVO\Desktop\Ultimate_SAMBHAV`:
   ```powershell
   git remote add origin https://github.com/<your-username>/sambhav-ultimate.git
   git branch -M main
   git push -u origin main
   ```
   *(When Windows Credential Manager prompts, sign in with `sambhav2426@gmail.com` or paste a GitHub Personal Access Token with `repo` scope.)*

## 2. Host the PHP Website (Free — Render Docker Web Service)
A ready-to-run `Dockerfile` is included in the root folder.
1. Go to [render.com](https://render.com) → **New → Web Service** → connect `sambhav-ultimate`.
2. Render auto-detects **`Dockerfile`**. Choose the **Free** plan.
3. Add Environment Variables:
   - `SAMBHAV_BASE_URL` = `` *(empty string so routes work at root `/`)*
   - `SAMBHAV_DB_HOST` = *(your free MySQL host, e.g. Aiven / TiDB Serverless / AlwaysData)*
   - `SAMBHAV_DB_USER` = *(DB username)*
   - `SAMBHAV_DB_PASS` = *(DB password)*
4. Import the 2 SQL dumps into your cloud MySQL once:
   - `database/sambhav_platform.sql`
   - `sambhav-avatar/database/sambhav_avatar.sql`

## 3. Online Speech & Heavy AI Notes
- **Microphone (EN & HI):** Automatically uses the browser's built-in **Web Speech API (`en-IN` / `hi-IN`)** online — fast, soft-speech-sensitive, ₹0 server RAM! Offline on XAMPP it automatically falls back to local Whisper `base.pt` (`:8768`).
- **Sign Recognition (`169` ISL classes):** PyTorch/MediaPipe exceeds Render's 512 MB free limit, so keep `server_ws.py` on a 16 GB RAM host (e.g. **Hugging Face Spaces**) or locally on XAMPP.
- **Database name reference:** `sambhav_platform` (and `sambhav_avatar` for the 76 signs dictionary).
