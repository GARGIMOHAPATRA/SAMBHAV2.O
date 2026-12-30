@echo off
title SAMBHAV — Full Offline Ecosystem Launcher
echo =================================================================
echo   SAMBHAV - Indian Sign Language AI Ecosystem (100%% Offline)
echo   Apache/PHP : http://localhost/sambhav/
echo   Whisper AI : http://127.0.0.1:8765  (Avatar tab audio)
echo   NLP ONNX   : http://127.0.0.1:8766  (EN/HI/OR -> ISL)
echo   Sign AI WS : ws://127.0.0.1:8767    (169-class Camera AI)
echo =================================================================

REM 1. Ensure XAMPP Apache & MySQL are running
if exist "C:\xampp\apache_start.bat" (
  tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I "httpd.exe" >NUL || start "" /MIN "C:\xampp\apache\bin\httpd.exe"
)
if exist "C:\xampp\mysql\bin\mysqld.exe" (
  tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I "mysqld.exe" >NUL || start "" /MIN "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone
)

REM 2. Start 100% Offline Multilingual Whisper base.pt Speech Server (8768, EN/HI/OR, no ffmpeg!)
if exist "C:\xampp\htdocs\sambhav\python\offline_speech_server.py" (
  start "Sambhav Offline Speech AI (8768)" cmd /k "cd /d C:\xampp\htdocs\sambhav && python python\offline_speech_server.py"
)

REM 3. Start Sign Recognition WebSocket Server on PORT 8767 (avoids collision with Whisper 8765)
if exist "C:\Users\LENOVO\Desktop\sign_recog\server_ws.py" (
  start "Sambhav Sign AI (8767)" cmd /k "cd /d C:\Users\LENOVO\Desktop\sign_recog && python -m uvicorn server_ws:app --host 0.0.0.0 --port 8767"
)

REM 4. Start Avatar E5 ONNX NLP Server (8766) if dependencies exist
python -c "import onnxruntime, tokenizers, sklearn, nltk, joblib" >NUL 2>&1
if %ERRORLEVEL%==0 (
  start "Sambhav Avatar NLP (8766)" cmd /k "cd /d C:\xampp\htdocs\sambhav\sambhav-avatar && python python\nlp_server.py"
) else (
  echo [INFO] Avatar NLP Python daemon skipped (optional: install tokenizers nltk). Built-in JS NLP is active!
)

REM 5. Start Avatar Whisper Server (8765) if faster-whisper exists
python -c "import faster_whisper" >NUL 2>&1
if %ERRORLEVEL%==0 (
  start "Sambhav Whisper (8765)" cmd /k "cd /d C:\xampp\htdocs\sambhav\sambhav-avatar && python python\whisper_server.py"
) else (
  echo [INFO] Tab-Audio faster-whisper skipped (optional). Offline Mic Whisper base.pt on :8768 IS ACTIVE!
)

timeout /t 3 /nobreak >NUL
start "" "http://localhost/sambhav/"
echo.
echo [OK] Sambhav launched! Keep any opened AI terminal windows running while using live recognition.
pause
