@echo off
rem Double-click to prepare and start Sharkyfy. Needs Laragon with MySQL running, and Node.js.
cd /d "%~dp0"
where node >nul 2>nul || for /d %%d in (C:\laragon\bin\nodejs\node-*) do set "PATH=%%d;%PATH%"
node scripts\start.mjs %*
pause
