@echo off
rem ============================================================
rem  Auto-runner Queue Worker Laravel (Windows / Laragon)
rem  Menjaga "php artisan queue:work" tetap hidup.
rem  Kalau worker berhenti / crash, otomatis dijalankan lagi.
rem
rem  Bisa diklik dua kali, atau dijalankan otomatis lewat Windows
rem  Task Scheduler (lihat install-queue-worker.ps1).
rem ============================================================
setlocal enableextensions

rem Pindah ke root proyek (satu tingkat di atas folder scripts).
cd /d "%~dp0.."

rem Tentukan php.exe: pakai PATH dulu, kalau tidak ada pakai Laragon.
set "PHP_EXE=php"
where php >nul 2>nul || set "PHP_EXE=C:\laragon\bin\php\php-8.5.12-Win32-vs17-x64\php.exe"

if not exist "storage\logs" mkdir "storage\logs"
set "LOG=storage\logs\queue-worker.log"

echo [%date% %time%] === Queue worker auto-runner dimulai === >> "%LOG%"

:loop
echo [%date% %time%] Menjalankan: %PHP_EXE% artisan queue:work >> "%LOG%"
"%PHP_EXE%" artisan queue:work --tries=0 --timeout=90 --max-time=3600 --sleep=3 >> "%LOG%" 2>&1
echo [%date% %time%] Worker berhenti (kode %errorlevel%). Restart 5 detik lagi... >> "%LOG%"
ping -n 6 127.0.0.1 >nul
goto loop
