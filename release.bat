@echo off
setlocal disabledelayedexpansion

set "PROJECT_ROOT=%~dp0"
set "RELEASES_REPO=D:\P_Projet\amh-controle-releases"
set "MAX_PUSH_TRIES=4"

cd /d "%PROJECT_ROOT%"

set "VERSION=%~1"
set "NOTES=%~2"

if "%VERSION%"=="" set /p VERSION=Version (ex. 2.1.1): 
if "%NOTES%"=="" set /p NOTES=Notes de version: 
if "%NOTES%"=="" set "NOTES=Version %VERSION%"

echo.
echo ========================================
echo   AMH release v%VERSION%
echo ========================================

echo.
echo [1/6] Build et publication (Vite, Tauri signe, APK, latest.json)...
cd /d "%PROJECT_ROOT%front"
call npm run release -- %VERSION% "%NOTES%"
if errorlevel 1 goto :fail

set "NSIS_DIR=%PROJECT_ROOT%front\src-tauri\target\release\bundle\nsis"
set "APK_PATH=%PROJECT_ROOT%front\android\app\build\outputs\apk\debug\AMH-Controle_%VERSION%.apk"

echo.
echo [2/6] Verification des fichiers de build...
dir /b "%NSIS_DIR%\*%VERSION%*setup.nsis.zip" >nul 2>&1
if errorlevel 1 (
  echo ERREUR : installateur Windows %VERSION% introuvable dans %NSIS_DIR%
  goto :fail
)
if not exist "%APK_PATH%" (
  echo ERREUR : APK introuvable : %APK_PATH%
  goto :fail
)
echo OK : installateur Windows %VERSION% trouve dans %NSIS_DIR%
echo OK : %APK_PATH%

echo.
echo [3/6] Commit et tag du depot principal...
cd /d "%PROJECT_ROOT%"
git add -A
git commit -m "release v%VERSION%" >nul 2>&1
git tag v%VERSION% >nul 2>&1

echo.
echo [4/6] Push du depot principal...
call :push_with_retry "%PROJECT_ROOT%"
if errorlevel 1 goto :fail
git push origin "v%VERSION%"
if errorlevel 1 goto :fail

echo.
echo [5/6] Push du depot releases...
if not exist "%RELEASES_REPO%" (
  echo ERREUR : depot releases introuvable : %RELEASES_REPO%
  goto :fail
)
call :push_with_retry "%RELEASES_REPO%"
if errorlevel 1 goto :fail

echo.
echo [6/6] Verification sur GitHub (origin/main)...
cd /d "%RELEASES_REPO%"
git fetch origin
if errorlevel 1 goto :fail
git show origin/main:latest.json | findstr /C:"\"version\": \"%VERSION%\"" >nul
if errorlevel 1 (
  echo ERREUR : latest.json distant n'est pas en version %VERSION%.
  goto :fail
)
git ls-tree -r --name-only origin/main | findstr /C:"v%VERSION%/" >nul
if errorlevel 1 (
  echo ERREUR : dossier v%VERSION% absent du depot distant.
  goto :fail
)
echo OK : version %VERSION% publiee sur amh-controle-releases.

echo.
echo ========================================
echo   Release v%VERSION% terminee.
echo ========================================
pause
exit /b 0

:push_with_retry
setlocal enabledelayedexpansion
cd /d "%~1"
set /a TRY=0
:push_loop
set /a TRY+=1
echo Push tentative !TRY!/%MAX_PUSH_TRIES% : %~1
git push
if not errorlevel 1 (
  endlocal
  exit /b 0
)
if !TRY! GEQ %MAX_PUSH_TRIES% (
  endlocal
  exit /b 1
)
echo Push echoue, nouvel essai dans 10 s...
timeout /t 10 /nobreak >nul
goto :push_loop

:fail
echo.
echo ========================================
echo   ECHEC de la release v%VERSION%.
echo ========================================
pause
exit /b 1
