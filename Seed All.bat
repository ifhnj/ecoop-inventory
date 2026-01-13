@echo off
echo ==========================================
echo      SEEDING ALL DUMMY DATA (RESTORE)
echo ==========================================
echo.
echo 1. Resetting Database & Base Data...
"C:\xampp2\php\php.exe" seed_dummy_data.php
echo.
echo 2. Seeding Teachers & Photostat Debt...
"C:\xampp2\php\php.exe" seed_teachers_debt.php
echo.
echo 3. Seeding Nametag Orders...
"C:\xampp2\php\php.exe" seed_nametag_data.php
echo.
echo 4. Seeding General Debts...
"C:\xampp2\php\php.exe" seed_general_debt.php
echo.
echo 5. Adding More Suppliers...
"C:\xampp2\php\php.exe" seed_more_suppliers.php
echo.
echo ==========================================
echo      ALL DATA RESTORED SUCCESSFULLY
echo ==========================================
echo.
pause
