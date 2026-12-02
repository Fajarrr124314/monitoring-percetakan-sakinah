@echo off
title Setup Database Laragon - Percetakan Sakinah
echo ======================================================
echo   SETUP DATABASE LARAGON - PERCETAKAN SAKINAH
echo ======================================================
echo.
echo Pastikan Laragon sudah klik "Start All" (MySQL aktif).
echo.

set PHP_BIN=C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe
set MYSQL_BIN=C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe

if not exist "%PHP_BIN%" set PHP_BIN=php
if not exist "%MYSQL_BIN%" set MYSQL_BIN=mysql

echo [1/2] Membuat database MySQL: percetakan_sakinah ...
"%MYSQL_BIN%" -h 127.0.0.1 -u root -e "CREATE DATABASE IF NOT EXISTS percetakan_sakinah CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if errorlevel 1 (
    echo.
    echo GAGAL terhubung ke MySQL! Pastikan Laragon sudah klik Start All.
    pause
    exit /b 1
)

echo [2/2] Menjalankan migrasi tabel & data awal percetakan ...
"%PHP_BIN%" artisan migrate --seed --force
if errorlevel 1 (
    echo.
    echo GAGAL migrasi! Periksa file .env atau pesan di atas.
    pause
    exit /b 1
)

echo.
echo SELESAI! Buka di browser:
echo   http://percetakan-sakinah.test
echo   atau http://localhost/percetakan-sakinah/public
echo.
pause
