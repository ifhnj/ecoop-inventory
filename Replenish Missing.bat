@echo off
echo Restoring Missing Data Items...
echo.
echo 1. Restoring Basic Stationery...
"C:\xampp2\php\php.exe" add_basic_stationery.php
echo.
echo 2. Restoring Subject Exercise Books...
"C:\xampp2\php\php.exe" add_subject_books.php
echo.
echo 3. Restoring SSAJ Items (Souvenirs/Uniforms/Etc)...
"C:\xampp2\php\php.exe" add_ssaj_items.php
echo.
echo 4. Restoring Services...
"C:\xampp2\php\php.exe" add_services.php
echo.
echo.
echo All missing data replenished!
pause
