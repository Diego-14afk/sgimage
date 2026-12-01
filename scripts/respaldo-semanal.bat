@echo off
REM Respaldo semanal de la base de datos del inventario.
REM Lo ejecuta el Programador de tareas de Windows (ver manual / README).
REM Ajuste PHP si cambia la version de PHP en Laragon.

set PHP=C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe
set PROYECTO=%~dp0..

cd /d "%PROYECTO%"
if not exist "storage\logs" mkdir "storage\logs"

echo ===== %date% %time% ===== >> "storage\logs\respaldos.log"
"%PHP%" artisan bd:respaldar >> "storage\logs\respaldos.log" 2>&1
set RESULTADO=%ERRORLEVEL%
echo Codigo de salida: %RESULTADO% >> "storage\logs\respaldos.log"

exit /b %RESULTADO%
