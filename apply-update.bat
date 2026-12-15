@echo off
REM Run this from the Laravel project root (the folder that contains "artisan").
if not exist artisan (
  echo ERROR: artisan not found. Put this file in the project root and run it again.
  pause & exit /b 1
)
REM The company form is now a modal, so the old page form is no longer used.
if exist resources\views\companies\form.blade.php del resources\views\companies\form.blade.php

REM Mobile API needs Laravel Sanctum (Laravel 11/12). On Laravel 10 run: composer require laravel/sanctum
if not exist vendor\laravel\sanctum\ (
  echo Installing Sanctum and API routes...
  php artisan install:api --without-migration-prompt
)

php artisan migrate
php artisan view:clear
php artisan route:clear
php artisan config:clear
echo.
echo Done. Demo data for the mobile app: php artisan db:seed
echo Images: php artisan storage:link
echo Mobile app server: php artisan serve --host=0.0.0.0
pause
