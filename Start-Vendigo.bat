@echo off
REM Double-click to build (first time) and start Vendigo, then open it in the browser.
REM All settings (ports, passwords, keys) live in docker.env.
cd /d "%~dp0"
set APP_PORT=8000
set SIMULATOR_PORT=8001
if exist docker.env for /f "usebackq tokens=1,* delims==" %%a in ("docker.env") do (
  if "%%a"=="APP_PORT" set APP_PORT=%%b
  if "%%a"=="SIMULATOR_PORT" set SIMULATOR_PORT=%%b
)
set ENVOPT=
if exist docker.env set ENVOPT=--env-file docker.env
docker info >nul 2>&1 || (echo Docker Desktop is not running. Start it and run this again. & pause & exit /b 1)
docker compose %ENVOPT% up -d --build || (pause & exit /b 1)
echo Waiting for Vendigo to come up (first start seeds the database, ~1-2 min)...
:wait
powershell -NoProfile -Command "try{(Invoke-WebRequest http://localhost:%APP_PORT%/machines -UseBasicParsing -TimeoutSec 3).StatusCode}catch{exit 1}" >nul 2>&1 || (timeout /t 3 >nul & goto wait)
start http://localhost:%APP_PORT%
start http://localhost:%SIMULATOR_PORT%/?machine=VND-0005
