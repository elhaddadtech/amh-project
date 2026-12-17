@echo off
setlocal enabledelayedexpansion

set "PROJECT_ROOT=%~dp0"
set "RELEASES_REPO=D:\P_Projet\amh-controle-releases"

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

cd /d "%PROJECT_ROOT%front"
call npm run release -- %VERSION% "%NOTES%"
if errorlevel 1 (
  echo.
  echo Echec du build release.
  pause
  exit /b 1
)

cd /d "%PROJECT_ROOT%"
git add -A
git commit -m "release v%VERSION%" 2>nul
git tag v%VERSION% 2>nul

git push origin main
git push origin "v%VERSION%"

if exist "%RELEASES_REPO%" (
  cd /d "%RELEASES_REPO%"
  git push
  if errorlevel 1 (
    echo.
    echo Push du depot releases echoue. Relancez manuellement:
    echo cd /d "%RELEASES_REPO%" ^&^& git push
  )
)

echo.
echo Release v%VERSION% terminee.
pause