@echo off
REM 🚀 Quick Start Script for Reservation System (Windows)

echo ===============================================================
echo   Systeme de Reservation Spa ^& Services Hotel
echo ===============================================================
echo.

REM Check PHP
echo [1/5] Verification PHP...
php -v
echo.

REM Install dependencies
echo [2/5] Installation des dependances Composer...
call composer install --no-interaction
echo Dependances installees
echo.

REM Create database
echo [3/5] Creation de la base de donnees...
php bin/console doctrine:database:create --if-not-exists
echo Base de donnees creee/verifiee
echo.

REM Run migrations
echo [4/5] Execution des migrations...
php bin/console doctrine:migrations:migrate --no-interaction
echo Migrations executees
echo.

REM Initialize data
echo [5/5] Initialisation des donnees...
php bin/console app:init-data
echo Donnees initialisees
echo.

REM Summary
echo ===============================================================
echo Installation terminee!
echo ===============================================================
echo.
echo Demarrer l'application:
echo   php -S localhost:8000 -t public
echo.
echo Puis accedez a:
echo   http://localhost:8000
echo.
echo Utilisateur de test:
echo   Email: test@example.com
echo   Mot de passe: password123
echo.
echo Documentation:
echo   - README.md (Installation et usage)
echo   - TESTING.md (Scenarios de test)
echo   - ARCHITECTURE.md (Architecture technique)
echo   - IMPLEMENTATION.md (Details d'implementation)
echo.

pause
