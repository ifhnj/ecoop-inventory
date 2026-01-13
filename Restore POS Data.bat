@echo off
echo =================================
echo   GENERATING SALES HISTORY (POS)
echo =================================
echo This might take 1-2 minutes to simulate 
echo daily sales transactions...
echo.
"C:\xampp2\php\php.exe" seed_heavy_transactions.php
pause
