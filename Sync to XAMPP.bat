@echo off
echo Syncing files to XAMPP (Custom Path)...
echo Source: c:\ecoop-inventory
echo Dest: C:\xampp2\htdocs\ecoop-inventory

robocopy "c:\ecoop-inventory" "C:\xampp2\htdocs\ecoop-inventory" /MIR /XD .git .gemini

echo.
echo Sync Complete!
pause
