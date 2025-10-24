@echo off
REM Script pour réinitialiser et générer les données CRM
echo.
echo ═══════════════════════════════════════════════════════════
echo  Réinitialisation complète des données CRM
echo ═══════════════════════════════════════════════════════════
echo.
echo yes | php artisan crm:seed --fresh
pause

