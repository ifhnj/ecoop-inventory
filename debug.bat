@echo off
cls
echo ==========================================
echo       ECOOP INVENTORY SYSTEM (DEBUG)
echo ==========================================
echo.
echo [1/3] Checking Project Folder...
cd /d "c:\ecoop-inventory"
echo Current Dir: %CD%
echo.

echo [2/3] Checking PHP...
php -v
if %errorlevel% neq 0 (
    echo.
    echo [ERROR] PHP tidak dijumpai! Sila install PHP dulu.
    pause
    exit
)
echo PHP OK.
echo.

echo [3/3] Starting Server on Port 8080...
echo.
echo     OPEN BROWSER TO: http://127.0.0.1:8080
echo.
echo (Jangan tutup window hitam ini)
echo.

start http://127.0.0.1:8080
php -S 127.0.0.1:8080
pause
