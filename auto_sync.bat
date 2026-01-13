@echo off
echo Syncing files to XAMPP (Auto)...
robocopy "c:\ecoop-inventory" "C:\xampp2\htdocs\ecoop-inventory" /MIR /XD .git .gemini /R:0 /W:0
echo Sync Complete.
