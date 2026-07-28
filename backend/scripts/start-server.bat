@echo off
cd /d "%~dp0.."
echo Demarrage du serveur LAN AMH...
php artisan serve:lan
pause