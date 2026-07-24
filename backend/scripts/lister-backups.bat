@echo off
chcp 65001 >nul
title AMH - Liste des sauvegardes

echo.
echo ========================================================================
echo   AMH - Sauvegardes existantes
echo ========================================================================
echo.
echo Commande executee :
echo   php artisan backup:system --liste
echo.
echo ------------------------------------------------------------------------

cd /d "%~dp0.."
php artisan backup:system --liste

echo.
echo ------------------------------------------------------------------------
pause
