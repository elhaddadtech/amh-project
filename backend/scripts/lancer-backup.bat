@echo off
chcp 65001 >nul
title AMH - Sauvegarde systeme

REM ============================================================================
REM  Lance une sauvegarde complete (.zip) :
REM    - Base de donnees (SQLite ou MySQL dump)
REM    - Photos (storage/app/public/photos)
REM    - Signatures (storage/app/public/signatures)
REM    - Uploads + fichiers prives (cache PDF, etc.)
REM
REM  Configurer le chemin dans backend\.env :
REM    BACKUP_PATH=D:/AMH-Backups
REM
REM  Documentation : GUIDE-backup-systeme.txt
REM ============================================================================

cd /d "%~dp0.."

echo.
echo ========================================================================
echo   AMH - Sauvegarde systeme
echo ========================================================================
echo.
echo Commande executee :
echo   php artisan backup:system %*
echo.
echo ------------------------------------------------------------------------

php artisan backup:system %*

echo.
echo ------------------------------------------------------------------------
pause
