@echo off
REM Rentify public demo: starts the website, the ngrok tunnel and the Telegram bot in 3 windows.
REM Requirements: Laragon "Start All" (MySQL) is running, and APP_URL in .env is the ngrok address.
REM Close the 3 windows to stop everything.

set LARAGON=%~dp0..\..
set PHP=%LARAGON%\bin\php\php-8.3.33-Win32-vs16-x64\php.exe
set NGROK=%LARAGON%\bin\ngrok\ngrok.exe
set PUBLIC_URL=https://lecturer-feel-autograph.ngrok-free.dev

cd /d "%~dp0"

start "Rentify website (port 8000)" "%PHP%" artisan serve --host=0.0.0.0 --port=8000
start "ngrok tunnel" "%NGROK%" http 8000 --url %PUBLIC_URL%
start "Telegram bot" "%PHP%" artisan rentify:telegram-poll

echo.
echo  Website:  %PUBLIC_URL%
echo  Bot:      https://t.me/AmmarCarsbot
echo.
pause
