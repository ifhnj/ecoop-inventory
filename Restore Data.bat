@echo off
echo ==========================================
echo       RESTORING DATA FROM BACKUP
echo ==========================================
echo.
echo WARNING: This will overwrite the current database data in C:\xampp2.
echo Make sure XAMPP (Apache & MySQL) is STOPPED before proceeding.
echo.
pause

echo.
echo 1. Backing up current (fresh) idbata1...
copy "C:\xampp2\mysql\data\ibdata1" "C:\xampp2\mysql\data\ibdata1.fresh.bak"

echo.
echo 2. Restoring 'ecoop_db' folder...
xcopy "C:\xampp2_backup\mysql\data\ecoop_db" "C:\xampp2\mysql\data\ecoop_db" /E /I /Y

echo.
echo 3. Restoring 'ibdata1' (Critical for data)...
copy "C:\xampp2_backup\mysql\data\ibdata1" "C:\xampp2\mysql\data\ibdata1" /Y

echo.
echo 4. Restoring Log files...
copy "C:\xampp2_backup\mysql\data\ib_logfile*" "C:\xampp2\mysql\data\" /Y

echo.
echo ==========================================
echo        RESTORATION COMPLETE
echo ==========================================
echo.
echo Now you can START XAMPP (Apache & MySQL).
pause
