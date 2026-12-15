@echo off
REM Run this from the Laravel project root (the folder that contains "artisan").
if not exist artisan (
  echo ERROR: artisan not found. Put this file in the project root and run it again.
  pause & exit /b 1
)
REM The company form is now a modal, so the old page form is no longer used.
if exist resources\views\companies\form.blade.php del resources\views\companies\form.blade.php
php artisan migrate
php artisan view:clear
php artisan route:clear
php artisan config:clear
echo.
echo Done. Optional: php artisan db:seed   (adds demo reports and notifications)
echo Make sure images work: php artisan storage:link
pause
