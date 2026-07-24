@echo off
chcp 65001 >nul
title AMH - Reset données opérationnelles

REM ============================================================================
REM  Supprime demandes, clients, véhicules et tout le traitement associé.
REM  Conserve : users, questions_controle, materiels_controle, chrono ref.
REM  Voir GUIDE-reset-operationnel.txt
REM ============================================================================

cd /d "%~dp0.."

echo.
echo ========================================================================
echo   AMH - Reset données opérationnelles
echo ========================================================================
echo.
echo  CONSERVE : utilisateurs, questions controle, materiels, chrono marques
echo  SUPPRIME : demandes, clients, vehicules, interventions, reponses...
echo.
echo  Une confirmation sera demandee par la commande Artisan.
echo.

php artisan reset:operationnel

echo.
echo ------------------------------------------------------------------------
echo  Pensez aussi au navigateur (localStorage brouillons) - voir le guide.
echo ------------------------------------------------------------------------
pause
