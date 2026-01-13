@echo off
echo Linking 'ecoop-inventory' to XAMPP htdocs...
echo.

if not exist "C:\xampp2\htdocs" (
    echo Error: C:\xampp2\htdocs folder not found!
    echo Please make sure XAMPP is installed in C:\xampp2
    pause
    exit
)

if exist "C:\xampp2\htdocs\ecoop-inventory" (
    echo Cleaning up existing folder/link...
    rmdir "C:\xampp2\htdocs\ecoop-inventory"
)

echo Creating Junction...
mklink /J "C:\xampp2\htdocs\ecoop-inventory" "c:\ecoop-inventory"

echo.
echo ==========================================
echo           LINK COMPLETE
echo ==========================================
echo.
echo You can now access the system at:
echo http://localhost/ecoop-inventory
echo.
pause
