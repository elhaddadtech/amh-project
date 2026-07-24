@echo off
chcp 65001 >nul
title AMH - Planifier sauvegarde quotidienne

REM ============================================================================
REM  Cree une tache planifiee Windows pour lancer la sauvegarde chaque jour.
REM  Modifiez HEURE et CHEMIN_BAT si necessaire.
REM
REM  IMPORTANT : configurez BACKUP_PATH dans backend\.env avant la 1ere sauvegarde.
REM ============================================================================

set NOM_TACHE=AMH Sauvegarde quotidienne
set HEURE=02:00
set CHEMIN_BAT=%~dp0lancer-backup.bat

echo.
echo ========================================================================
echo   AMH - Planification sauvegarde automatique (Windows)
echo ========================================================================
echo.
echo Tache      : %NOM_TACHE%
echo Heure      : %HEURE% (chaque jour)
echo Script     : %CHEMIN_BAT%
echo.
echo Commande executee :
echo   schtasks /Create /TN "%NOM_TACHE%" /TR "\"%CHEMIN_BAT%\"" /SC DAILY /ST %HEURE% /F
echo.
echo ------------------------------------------------------------------------

schtasks /Create /TN "%NOM_TACHE%" /TR "\"%CHEMIN_BAT%\"" /SC DAILY /ST %HEURE% /F

if errorlevel 1 (
    echo.
    echo ERREUR : la tache n'a pas pu etre creee.
    echo Lancez ce script en tant qu'administrateur si necessaire.
) else (
    echo.
    echo Tache planifiee creee avec succes.
    echo Verifiez dans le Planificateur de taches Windows.
)

echo.
echo ------------------------------------------------------------------------
pause
