@echo off
setlocal
set "PHP_INI_SCAN_DIR=%~dp0.php"
php %*
