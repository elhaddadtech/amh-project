@echo off
chcp 65001 >nul
title AMH - Configuration numerotation (exemple centre)

REM ============================================================================
REM  MODELE A ADAPTER — Remplacez les valeurs ci-dessous par les derniers
REM  numeros DEJA UTILISES sur l'ancien systeme du centre (annee 2026).
REM
REM  Parcours : Installation + VAI | VP seule
REM  Voir GUIDE-configurer-numeros.txt pour le detail.
REM ============================================================================

set ANNEE=2026

REM --- A MODIFIER (derniers numeros deja utilises) ---
set DEMANDE=0
set ORDRE_SERVICE=1144
set RAPPORT_VERIFICATION=1217
set FICHE_INTERVENTION_VAI=894
set FICHE_INTERVENTION_VP=0
set CERTIFICAT_VP=89
set CERTIFICAT_INSTALLATION=869

echo.
echo ========================================================================
echo   AMH - Application des numeros de depart (modele centre)
echo ========================================================================
echo.
echo Annee : %ANNEE%
echo.
echo Derniers numeros configures :
echo   Demande                 : %DEMANDE%
echo   Ordre de service        : %ORDRE_SERVICE%
echo   Rapport verification    : %RAPPORT_VERIFICATION%
echo   Fiche intervention VAI  : %FICHE_INTERVENTION_VAI%
echo   Fiche intervention VP   : %FICHE_INTERVENTION_VP%
echo   Certificat VP           : %CERTIFICAT_VP%
echo   Certificat installation : %CERTIFICAT_INSTALLATION%
echo.

cd /d "%~dp0.."
php artisan numeros:configurer --annee=%ANNEE% --demande=%DEMANDE% --ordre-service=%ORDRE_SERVICE% --rapport-verification=%RAPPORT_VERIFICATION% --fiche-intervention-vai=%FICHE_INTERVENTION_VAI% --fiche-intervention-vp=%FICHE_INTERVENTION_VP% --certificat-vp=%CERTIFICAT_VP% --certificat-installation=%CERTIFICAT_INSTALLATION% --enregistrer-config --forcer

echo.
echo ------------------------------------------------------------------------
echo Termine. Relancez configurer-numeros-liste.bat pour verifier.
echo.
pause
