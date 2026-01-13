@echo off
echo ==============================================
echo      RESTORING COMPLETE DUMMY DATASET
echo ==============================================
echo.
echo [0/9] Factory Reset (Cleaning Old Data)...
"C:\xampp2\php\php.exe" reset_clean_db.php
echo.
echo [1/9] Setting up Specific Suppliers...
"C:\xampp2\php\php.exe" seed_specific_suppliers.php
echo.
echo [2/9] Seeding Base Inventory (Basic Suppliers)...
"C:\xampp2\php\php.exe" force_seed_products.php
echo.
echo [3/8] Adding Desa Mineral (Specific)...
"C:\xampp2\php\php.exe" add_desa_mineral.php
echo.
echo [4/8] Adding School Sets (Pakej Persekolahan)...
"C:\xampp2\php\php.exe" add_school_sets.php
echo.
echo [3/8] Adding Activity Books (Buku Aktiviti)...
"C:\xampp2\php\php.exe" fill_activity_books.php
echo.
echo [4/8] Adding Subject/Exercise Books...
"C:\xampp2\php\php.exe" add_subject_books.php
echo.
echo [5/8] Adding SSAJ Items (Stationery/Souvenirs)...
"C:\xampp2\php\php.exe" add_ssaj_items.php
echo.
echo [6/9] Adding Services (Laminate/Binding)...
"C:\xampp2\php\php.exe" add_services.php
echo.
echo [6b/9] Seeding Teachers & Photostat Debt...
"C:\xampp2\php\php.exe" seed_teachers_debt.php
echo.
echo [6c/9] Seeding Nametag Orders...
"C:\xampp2\php\php.exe" seed_nametag_data.php
echo.
echo [6d/9] Seeding General Debts...
"C:\xampp2\php\php.exe" seed_general_debt.php
echo.
echo [7/9] Simulating Daily Sales History (POS)...
"C:\xampp2\php\php.exe" seed_heavy_transactions.php
echo.
echo [8/9] Seeding Supplier Transactions...
"C:\xampp2\php\php.exe" seed_supplier_data.php
echo.
echo [9/9] Finalizing Suppliers (Nametag/Desa)...
"C:\xampp2\php\php.exe" add_nametag_supplier_final.php
echo.
echo [10/10] Ensuring Notifications Table...
"C:\xampp2\php\php.exe" fix_notifications.php
echo.
echo ==============================================
echo      ALL DATA RESTORED SUCCESSFULLY!
echo ==============================================
pause
