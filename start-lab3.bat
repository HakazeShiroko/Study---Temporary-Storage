@echo off
rem Start the Lab 3 Laravel dev server (portable PHP, no PATH changes needed).
rem Usage: double-click, or  start-lab3.bat 8000
setlocal
set PORT=%~1
if "%PORT%"=="" set PORT=8123

set PHP=D:\Web work\_tools\php\php.exe
set PROJECT=D:\Web work\Lab3

if not exist "%PHP%" (
  echo [ERROR] Portable PHP not found: %PHP%
  pause
  exit /b 1
)
if not exist "%PROJECT%\artisan" (
  echo [ERROR] Laravel project not found: %PROJECT%
  pause
  exit /b 1
)

cd /d "%PROJECT%"
echo Starting Campus Events Portal on http://127.0.0.1:%PORT%
echo Keep this window open. Press Ctrl+C to stop the server.
echo.
start "" cmd /c "timeout /t 3 >nul & start http://127.0.0.1:%PORT%"
"%PHP%" artisan serve --host=127.0.0.1 --port=%PORT%
echo.
echo Server stopped.
pause
