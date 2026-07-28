@echo off
cd /d "%~dp0.."
echo Demarrage queue + scheduler AMH...
echo.
echo Appuyez sur Ctrl+C pour arreter les services.
echo.
npx concurrently -c "#c4b5fd,#34d399" ^
  "php artisan queue:listen --tries=1" ^
  "php artisan schedule:work" ^
  --names=queue,scheduler
pause