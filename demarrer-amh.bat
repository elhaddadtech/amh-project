@echo off
setlocal EnableDelayedExpansion
chcp 65001 >nul
title AMH - Demarrage complet

rem ============================================================
rem  AMH - Demarrage en un clic
rem  MySQL (demarre tout seul si besoin, sans ouvrir Laragon), API (8000),
rem  queue + scheduler, application bureau Tauri + web (front Vite 5173).
rem  Usage : double-cliquer, ou "demarrer-amh.bat verifier" pour verifier sans rien lancer.
rem ============================================================

set "ROOT=%~dp0"
if "%ROOT:~-1%"=="\" set "ROOT=%ROOT:~0,-1%"
set "API_PORT=8000"
set "FRONT_PORT=5173"
set "DB_PORT=3306"
set "CONFLICT=0"
set "API_RUNNING=0"
set "VITE_RUNNING=0"
set "WORKERS_RUNNING=0"

if not defined LARAGON_ROOT set "LARAGON_ROOT=C:\laragon"
set "MYSQLD_EXE="
set "MYSQL_INI="
for /d %%d in ("%LARAGON_ROOT%\bin\mysql\*") do (
    if exist "%%d\bin\mysqld.exe" (
        set "MYSQLD_EXE=%%d\bin\mysqld.exe"
        set "MYSQL_INI=%%d\my.ini"
    )
)

call :get_local_ip
set "HOST=!LOCAL_IP!"
if not defined HOST set "HOST=127.0.0.1"

echo ============================================================
echo   AMH - Demarrage du systeme
echo   MySQL ^| API port %API_PORT% ^| queue + scheduler ^| Tauri bureau + web port %FRONT_PORT%
echo ============================================================
echo.

call :ensure_mysql
if errorlevel 1 set "CONFLICT=1"
call :check_api
call :check_vite
call :check_workers

echo.

if "%CONFLICT%"=="1" (
    echo [STOP] Demarrage annule. Corrigez le probleme ci-dessus, puis relancez ce script.
    echo.
    pause
    exit /b 1
)

if /i "%~1"=="verifier" (
    echo Verification terminee. Aucun service n'a ete lance.
    echo.
    pause
    exit /b 0
)

rem ---------- API (php artisan serve:lan) ----------
if "%API_RUNNING%"=="0" (
    echo [..] Demarrage de l'API dans une nouvelle fenetre...
    start "AMH - API port %API_PORT%" /D "%ROOT%\backend" cmd /k php artisan serve:lan --port=%API_PORT%
    call :wait_port %API_PORT% 40
    if errorlevel 1 (
        echo [ERREUR] L'API n'a pas demarre dans le delai. Regardez la fenetre "AMH - API".
        echo.
        pause
        exit /b 1
    )
    echo [OK] API demarree : http://!HOST!:%API_PORT%
)

rem ---------- Queue + scheduler ----------
if "%WORKERS_RUNNING%"=="0" (
    echo [..] Demarrage de la queue et du planificateur dans de nouvelles fenetres...
    start "AMH - Queue" /D "%ROOT%\backend" cmd /k php artisan queue:listen --tries=1
    start "AMH - Scheduler" /D "%ROOT%\backend" cmd /k php artisan schedule:work
    echo [OK] Queue + scheduler lances.
)

rem ---------- Application bureau Tauri + web (front Vite) ----------
if "%VITE_RUNNING%"=="0" (
    echo [..] Demarrage de l'application bureau Tauri + web dans une nouvelle fenetre...
    start "AMH - Tauri bureau + Web" /D "%ROOT%\front" cmd /k npm run tauri dev
    call :wait_port %FRONT_PORT% 120
    if errorlevel 1 (
        echo [ERREUR] Le front n'a pas demarre dans le delai. Regardez la fenetre "AMH - Tauri bureau + Web".
        echo.
        pause
        exit /b 1
    )
    echo [OK] Application bureau Tauri lancee. Version web : http://!HOST!:%FRONT_PORT%
) else (
    echo [..] Front Vite deja en marche. Demarrage de l'application bureau Tauri...
    start "AMH - Tauri bureau" /D "%ROOT%\front" cmd /k npx tauri dev --config src-tauri/tauri.dev-existing.json
    echo [OK] Application bureau Tauri lancee. Version web : http://!HOST!:%FRONT_PORT%
)

echo.
echo ============================================================
echo   AMH est pret.
echo   Application web   : http://!HOST!:%FRONT_PORT%
echo   API               : http://!HOST!:%API_PORT%/api
echo   Bureau (Tauri)    : fenetre "AMH-Controle" qui s'ouvre toute seule
echo.
echo   Pour tout arreter : fermez les fenetres "AMH - API", "AMH - Queue",
echo                       "AMH - Scheduler" et "AMH - Tauri ...".
echo ============================================================
echo.

start "" "http://!HOST!:%FRONT_PORT%"
echo Le navigateur va s'ouvrir sur l'application (version web).
echo.
pause
exit /b 0


rem ============================================================
rem  Sous-programmes
rem ============================================================

rem :get_pid <port> <variable>  -> PID du programme qui ecoute sur ce port (vide si libre)
:get_pid
set "%~2="
for /f "tokens=5" %%p in ('netstat -ano -p tcp ^| findstr /R /C:":%~1 .*LISTENING"') do set "%~2=%%p"
exit /b 0

rem :proc_info <pid> <variable>  -> nom du programme (inconnu si introuvable)
:proc_info
set "%~2=inconnu"
for /f "tokens=1" %%n in ('tasklist /FI "PID eq %~1" /NH 2^>nul') do (
    if /i not "%%n"=="INFO" set "%~2=%%n"
)
exit /b 0

rem :wait_port <port> <secondes>  -> attend que le port ecoute (errorlevel 0 = ok)
:wait_port
set /a "TRIES=0"
:wait_port_loop
call :get_pid %~1 TMP_PID
if defined TMP_PID exit /b 0
set /a "TRIES+=1"
if %TRIES% GEQ %~2 exit /b 1
timeout /t 1 /nobreak >nul 2>nul
if errorlevel 1 "%SystemRoot%\System32\timeout.exe" /t 1 /nobreak >nul 2>nul
goto :wait_port_loop

rem :get_local_ip  -> adresse IPv4 locale du poste (vide si introuvable)
:get_local_ip
set "LOCAL_IP="
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /C:"IPv4"') do if not defined LOCAL_IP set "LOCAL_IP=%%a"
if defined LOCAL_IP set "LOCAL_IP=!LOCAL_IP: =!"
exit /b 0

rem ---------- MySQL : verifie, sinon demarre MySQL directement (pas de popup Laragon) ----------
:ensure_mysql
call :get_pid %DB_PORT% MYSQL_PID
if defined MYSQL_PID (
    echo [OK] MySQL : actif sur le port %DB_PORT%.
    exit /b 0
)
echo [..] MySQL n'est pas demarre. Demarrage automatique...
if defined MYSQLD_EXE (
    start "AMH - MySQL" /MIN "%MYSQLD_EXE%" --defaults-file="%MYSQL_INI%"
    call :wait_port %DB_PORT% 30
    if not errorlevel 1 (
        echo [OK] MySQL : demarre sur le port %DB_PORT%.
        exit /b 0
    )
)
echo [ERREUR] MySQL n'a pas pu demarrer : le port %DB_PORT% reste libre.
echo          Ouvrez Laragon, cliquez sur "Start All", puis relancez ce script.
exit /b 1

rem ---------- Verification API ----------
:check_api
call :get_pid %API_PORT% PID_TMP
if not defined PID_TMP (
    echo [..] API : pas encore lancee. Elle sera demarree.
    exit /b 0
)
set "API_CODE="
if defined LOCAL_IP for /f %%c in ('curl -s -o nul -w "%%{http_code}" --max-time 10 http://!LOCAL_IP!:%API_PORT%/api/login') do set "API_CODE=%%c"
if not "!API_CODE!"=="405" for /f %%c in ('curl -s -o nul -w "%%{http_code}" --max-time 10 http://127.0.0.1:%API_PORT%/api/login') do set "API_CODE=%%c"
if "!API_CODE!"=="405" (
    echo [OK] API AMH : deja en marche sur le port %API_PORT%.
    set "API_RUNNING=1"
    exit /b 0
)
call :proc_info !PID_TMP! PROC_TMP
echo [ERREUR] Le port %API_PORT% est deja utilise : PID !PID_TMP!, !PROC_TMP!.
echo          Ce programme ne repond pas comme l'API AMH, ou l'API est bloquee.
echo          Fermez la fenetre "AMH - API" ou le programme concerne, puis relancez ce script.
set "CONFLICT=1"
exit /b 1

rem ---------- Verification front Vite ----------
:check_vite
call :get_pid %FRONT_PORT% PID_TMP
if not defined PID_TMP (
    echo [..] Front Vite : pas encore lance. Il sera demarre avec Tauri.
    exit /b 0
)
call :proc_info !PID_TMP! PROC_TMP
if /i "!PROC_TMP!"=="node.exe" (
    echo [OK] Front Vite : deja en marche sur le port %FRONT_PORT%.
    set "VITE_RUNNING=1"
    exit /b 0
)
echo [ERREUR] Le port %FRONT_PORT% est deja utilise : PID !PID_TMP!, !PROC_TMP!.
echo          Ce programme n'est pas le front Vite.
echo          Fermez-le, puis relancez ce script.
set "CONFLICT=1"
exit /b 1

rem ---------- Verification queue + scheduler ----------
:check_workers
powershell -NoProfile -Command "if (Get-CimInstance Win32_Process | Where-Object { $_.Name -eq 'php.exe' -and $_.CommandLine -match 'queue:listen|schedule:work' }) { exit 0 } else { exit 1 }" >nul 2>nul
if not errorlevel 1 (
    echo [OK] Queue + scheduler : deja en marche.
    set "WORKERS_RUNNING=1"
    exit /b 0
)
echo [..] Queue + scheduler : pas encore lances. Ils seront demarres.
exit /b 0
