@echo off
chcp 65001 >nul
title AMH - Vider cache pour tests

REM ============================================================================
REM  Vide les caches serveur Laravel + fichiers cache PDF/interventions.
REM  Pour le navigateur : voir GUIDE-vider-cache-test.txt (localStorage brouillons).
REM ============================================================================

cd /d "%~dp0.."

echo.
echo ========================================================================
echo   AMH - Vidage cache (tests)
echo ========================================================================
echo.

echo [1/5] Cache application Laravel...
php artisan cache:clear
echo.

echo [2/5] Cache configuration...
php artisan config:clear
echo.

echo [3/5] Cache routes...
php artisan route:clear
echo.

echo [4/5] Cache vues Blade...
php artisan view:clear
echo.

echo [5/5] Fichiers cache rapports PDF (storage/app/private)...
if exist "storage\app\private\intervention-reports" (
    rmdir /s /q "storage\app\private\intervention-reports"
    echo   Dossier intervention-reports supprime.
) else (
    echo   Aucun dossier intervention-reports.
)
echo.

echo ------------------------------------------------------------------------
echo Cache serveur vide.
echo.
echo IMPORTANT - Navigateur (obligatoire pour tester le modal vérificateur) :
echo   1. Ouvrez l'application AMH dans Chrome/Edge
echo   2. F12 - Console - collez et Entree :
echo.
echo      Object.keys(localStorage).filter(k =^> k.includes('intervention_draft')).forEach(k =^> localStorage.removeItem(k)); console.log('Brouillons intervention supprimes');
echo.
echo   3. Rechargez la page (Ctrl+F5)
echo.
echo Voir GUIDE-vider-cache-test.txt pour le detail.
echo ------------------------------------------------------------------------
pause
