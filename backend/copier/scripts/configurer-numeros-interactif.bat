@echo off
chcp 65001 >nul
title AMH - Configuration numerotation (interactif)

echo.
echo ========================================================================
echo   AMH - Configuration interactive des numeros de documents
echo ========================================================================
echo.
echo Indiquez le DERNIER numero deja utilise pour chaque type.
echo Laissez vide pour ne pas modifier ce type.
echo.
echo Commande executee :
echo   php artisan numeros:configurer --interactif --annee=2026
echo.
echo ------------------------------------------------------------------------

cd /d "%~dp0.."
php artisan numeros:configurer --interactif --annee=2026

echo.
echo ------------------------------------------------------------------------
echo Termine. Relancez configurer-numeros-liste.bat pour verifier.
echo.
pause
