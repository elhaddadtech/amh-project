@echo off
chcp 65001 >nul
title AMH - Configuration numerotation documents

REM Script generique : transmet les arguments a la commande Artisan.
REM
REM Exemples :
REM   configurer-numeros.bat --liste --annee=2026
REM   configurer-numeros.bat --interactif --annee=2026
REM   configurer-numeros.bat --annee=2026 --ordre-service=901 --rapport-verification=691
REM
REM Scripts dedies (plus simples) :
REM   configurer-numeros-liste.bat          -> afficher l'etat
REM   configurer-numeros-interactif.bat     -> mode questions
REM   configurer-numeros-exemple-centre.bat -> modele a adapter
REM
REM Documentation : GUIDE-configurer-numeros.txt

if "%~1"=="" (
    echo.
    echo Usage : configurer-numeros.bat [options]
    echo.
    echo Exemples :
    echo   configurer-numeros.bat --liste --annee=2026
    echo   configurer-numeros.bat --interactif --annee=2026
    echo.
    echo Ou utilisez les scripts dedies dans ce dossier.
    echo Lisez GUIDE-configurer-numeros.txt pour le detail.
    echo.
    pause
    exit /b 1
)

echo.
echo Commande executee :
echo   php artisan numeros:configurer %*
echo.
echo ------------------------------------------------------------------------

cd /d "%~dp0.."
php artisan numeros:configurer %*

echo.
echo ------------------------------------------------------------------------
pause
