@echo off
chcp 65001 >nul
title AMH - Etat numerotation documents

echo.
echo ========================================================================
echo   AMH - Affichage de l'etat de numerotation (aucune modification)
echo ========================================================================
echo.
echo Repertoire : %~dp0..
echo Annee      : 2026
echo.
echo Commande executee :
echo   php artisan numeros:configurer --liste --annee=2026
echo.
echo ------------------------------------------------------------------------

cd /d "%~dp0.."
php artisan numeros:configurer --liste --annee=2026

echo.
echo ------------------------------------------------------------------------
echo Voir GUIDE-configurer-numeros.txt pour le detail complet.
echo.
pause
