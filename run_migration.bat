@echo off
REM DICT Project Tracking - Database Migration Script
REM Run this script to migrate to the new database schema

echo =========================================
echo DICT Project Tracking Database Migration
echo =========================================
echo.

REM Set MySQL path
set MYSQL_PATH=C:\wamp64\bin\mysql\mysql9.1.0\bin

echo Step 1: Creating backup...
echo Please enter your MySQL root password when prompted.
%MYSQL_PATH%\mysqldump.exe -u root -p db123locations > backup_db123locations_%date:~-4,4%%date:~-10,2%%date:~-7,2%.sql
if %errorlevel% neq 0 (
    echo ERROR: Backup failed!
    pause
    exit /b 1
)
echo Backup created successfully!
echo.

echo Step 2: Creating new schema...
echo Please enter your MySQL root password when prompted.
%MYSQL_PATH%\mysql.exe -u root -p db123locations < database_schema_new.sql
if %errorlevel% neq 0 (
    echo ERROR: Schema creation failed!
    pause
    exit /b 1
)
echo New schema created successfully!
echo.

echo Step 3: Migrating data...
echo Please enter your MySQL root password when prompted.
%MYSQL_PATH%\mysql.exe -u root -p db123locations < migrate_legacy_to_new.sql
if %errorlevel% neq 0 (
    echo ERROR: Data migration failed!
    pause
    exit /b 1
)
echo Data migrated successfully!
echo.

echo =========================================
echo Migration completed successfully!
echo =========================================
echo.
echo Next steps:
echo 1. Verify your data in phpMyAdmin
echo 2. Update your PHP application files
echo 3. Test the application
echo.
echo Backup file created: backup_db123locations_%date:~-4,4%%date:~-10,2%%date:~-7,2%.sql
echo.
pause
