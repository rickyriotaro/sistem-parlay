@echo off
cd /d "c:\laragon\www\Sistem-Parley"
php artisan schedule:run >> NUL 2>&1
