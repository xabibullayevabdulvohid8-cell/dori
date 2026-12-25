@echo off
title DoriBot (@dori_time_bot)
cd /d "%~dp0"
:loop
"C:\OSPanel\modules\php\PHP_8.1\php.exe" ^
  -d extension_dir="C:\OSPanel\modules\php\PHP_8.1\ext" ^
  -d extension=curl ^
  -d extension=pdo_sqlite ^
  -d extension=pdo_mysql ^
  -d extension=mbstring ^
  -d extension=openssl ^
  -d curl.cainfo="C:\OSPanel\userdata\config\cacert.pem" ^
  -d openssl.cafile="C:\OSPanel\userdata\config\cacert.pem" ^
  bot.php
if %ERRORLEVEL% EQU 42 (
  echo [DoriBot] Allaqachon ishlab turibdi.
  exit /b 0
)
echo [DoriBot] To'xtadi. 5 soniyadan keyin qayta ishga tushadi...
timeout /t 5 /nobreak >nul
goto loop
