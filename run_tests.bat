@echo off
title IP Patent System - Unit Tests
color 0A

echo ========================================
echo    IP PATENT SYSTEM - UNIT TESTS
echo ========================================
echo.
echo Running tests...
echo.

cd /d C:\xampp\htdocs\ip_patent_system

if exist "C:\xampp\php\php.exe" (
    echo Running AuthController tests...
    C:\xampp\php\php.exe phpunit.phar tests/AuthControllerTest.php --colors=always
    
    echo.
    echo Running PatentController tests...
    C:\xampp\php\php.exe phpunit.phar tests/PatentControllerTest.php --colors=always
    
    echo.
    echo Running LicenseController tests...
    C:\xampp\php\php.exe phpunit.phar tests/LicenseControllerTest.php --colors=always
) else (
    echo PHP not found! Please install XAMPP.
    pause
    exit
)

echo.
echo ========================================
echo Tests completed!
echo ========================================
pause