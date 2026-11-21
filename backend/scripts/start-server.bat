@echo off
cd /d "%~dp0.."
echo Demarrage du serveur LAN AMH (Octane / RoadRunner)...
php artisan octane:start --server=roadrunner --host=0.0.0.0 --port=8000 --max-requests=5000
pause