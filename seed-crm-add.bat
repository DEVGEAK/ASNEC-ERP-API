@echo off
REM Script pour ajouter des données CRM sans supprimer les existantes
echo.
echo ═══════════════════════════════════════════════════════════
echo  Ajout de données de test CRM (sans supprimer l'existant)
echo ═══════════════════════════════════════════════════════════
echo.
php artisan crm:seed
pause

