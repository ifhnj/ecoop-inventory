@echo off
"C:\xampp2\php\php.exe" test_log.php
echo.
if exist pos_debug.log (
    echo Log file found! Content:
    type pos_debug.log
) else (
    echo Log file NOT found.
)
pause
