@echo off
cd /d "%~dp0"
echo Starting PV HDSD ERP Laravel API on http://127.0.0.1:8000 ...
php -d auto_prepend_file="" -S 127.0.0.1:8000 -t public server.php
