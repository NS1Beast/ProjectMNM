@echo off
setlocal enabledelayedexpansion
chcp 65001 >nul
title HanPlay - May chu Hoc tieng Han Cuc bo

cd /d "%~dp0"

echo ============================================================
echo   HanPlay - Khoi dong may chu PHP cuc bo
echo ============================================================
echo.

REM 1. Tu dong tim file php.exe (uu tien PATH, sau do Laragon / XAMPP)
set "PHP_BIN="
where php >nul 2>&1
if %errorlevel%==0 (
    set "PHP_BIN=php"
)

if not defined PHP_BIN (
    for /d %%D in ("D:\Apps\laragon\bin\php\php-*" "C:\laragon\bin\php\php-*" "D:\laragon\bin\php\php-*") do (
        if exist "%%~D\php.exe" set "PHP_BIN=%%~D\php.exe"
    )
)

if not defined PHP_BIN (
    if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
)

if not defined PHP_BIN (
    echo [LOI] Khong tim thay PHP 8.3 tren may!
    echo Vui long cai Laragon hoac them thu muc php.exe vao bien moi truong PATH.
    echo.
    pause
    exit /b 1
)

REM 2. Chon cong trong (mac dinh 8088 -> thu 8089, 8090 neu bi chiem)
set "PORT=8088"
for %%P in (8088 8089 8090 8091) do (
    netstat -ano | findstr /R /C:":%%P .*LISTENING" >nul 2>&1
    if errorlevel 1 (
        set "PORT=%%P"
        goto :port_found
    )
)

:port_found
set "APP_URL=http://127.0.0.1:!PORT!/"

echo  - PHP  : !PHP_BIN!
echo  - URL  : !APP_URL!
echo  - Dung : Nhan Ctrl + C hoac dong cua so nay de tat server.
echo.
echo Dang mo trinh duyet...

REM Mo trinh duyet sau 1 giay de server kip lang nghe
start "" /b powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep -Seconds 1; Start-Process '!APP_URL!'"

"!PHP_BIN!" -S 127.0.0.1:!PORT! -t "%~dp0public"

if errorlevel 1 (
    echo.
    echo [LOI] May chu PHP dung bat ngo. Vui long kiem tra thong bao o tren.
    pause
)
endlocal
