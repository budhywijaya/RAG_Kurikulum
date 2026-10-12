@echo off
REM Menjalankan worker antrean (jendela terpisah) dan server web Laravel.
cd /d "%~dp0"
start "RAG Kurikulum - worker" php artisan queue:work --timeout=1860 --tries=1
php artisan serve --host=127.0.0.1 --port=8000
