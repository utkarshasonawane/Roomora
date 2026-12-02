@echo off
echo Starting ROOMORA Student Accommodation Platform on http://localhost:8000 ...
echo Press Ctrl+C to stop the server.
where php >nul 2>nul
if %errorlevel%==0 (
    start "" http://localhost:8000
    php -S localhost:8000 -t "%~dp0"
) else if exist "%~dp0..\php\php.exe" (
    start "" http://localhost:8000
    "%~dp0..\php\php.exe" -S localhost:8000 -t "%~dp0"
) else (
    echo PHP not found on PATH. Please install PHP or XAMPP to run ROOMORA.
    pause
)
