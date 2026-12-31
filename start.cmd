@echo off
rem Double-click to prepare and start Sharkyfy. Needs Laragon with MySQL running, and Node.js.
rem It opens the built store, the fastest one. To work on the code use "npm run dev" in Frontend\vue-project.
cd /d "%~dp0"
where node >nul 2>nul || for /d %%d in (C:\laragon\bin\nodejs\node-*) do set "PATH=%%d;%PATH%"
node scripts\start.mjs --built %*
pause
