@echo off
rem Dev stopper: stops nas-php (port 8000) and nas-web (nginx, port 9527).
rem Counterpart of run-dev.bat.
setlocal EnableDelayedExpansion

rem Repo root (directory of this script)
set "ROOT=%~dp0"

rem Keep NGINX_EXE in sync with run-dev.bat.
rem Do not name this variable NGINX: nginx.exe reads that on Windows.
set "NGINX_EXE=C:\Users\ricky\AppData\Local\Microsoft\WinGet\Packages\nginxinc.nginx_Microsoft.Winget.Source_8wekyb3d8bbwe\nginx-1.31.8\nginx.exe"
set "NGINX_DIR=%ROOT%nas-web-nginx-config"

rem --- Frontend: nas-web on 9527 (nginx) -----------------------------------
echo [nas-web :9527] stopping nginx ...
set "LISTEN_PID="
for /f "tokens=5" %%p in ('netstat -ano ^| findstr ":9527 " ^| findstr "LISTENING"') do (
    if not defined LISTEN_PID set "LISTEN_PID=%%p"
)

if not defined LISTEN_PID (
    echo     not running
    rem Drop a pid file left behind by a crash or a forced stop.
    if exist "%NGINX_DIR%\nginx.pid" del /q "%NGINX_DIR%\nginx.pid"
) else (
    if exist "%NGINX_EXE%" (
        if exist "%NGINX_DIR%\nginx.pid" (
            rem Graceful stop; nginx reads the pid path from nginx.conf.
            "%NGINX_EXE%" -p "%NGINX_DIR%" -c nginx.conf -s stop >nul 2>&1
        )
    )

    rem nginx shuts down asynchronously: wait up to ~5s for the port to clear.
    set "LISTEN_PID="
    for /l %%i in (1,1,5) do (
        set "LISTEN_PID="
        for /f "tokens=5" %%p in ('netstat -ano ^| findstr ":9527 " ^| findstr "LISTENING"') do (
            if not defined LISTEN_PID set "LISTEN_PID=%%p"
        )
        if defined LISTEN_PID ping -n 2 127.0.0.1 >nul
    )

    if defined LISTEN_PID (
        echo     port 9527 still held by PID !LISTEN_PID!, forcing stop
        set "NGINX_MASTER="
        if exist "%NGINX_DIR%\nginx.pid" (
            for /f "usebackq delims=" %%m in ("%NGINX_DIR%\nginx.pid") do (
                if not defined NGINX_MASTER set "NGINX_MASTER=%%m"
            )
        )
        if defined NGINX_MASTER (
            taskkill /PID !NGINX_MASTER! /T /F >nul 2>&1
        ) else (
            rem pid file missing: stop nginx processes started from this config dir
            powershell -NoProfile -Command "Get-CimInstance Win32_Process | Where-Object { $_.Name -eq 'nginx.exe' -and $_.CommandLine -like '*nas-web-nginx-config*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }" >nul 2>&1
        )
        ping -n 2 127.0.0.1 >nul
    )

    set "LISTEN_PID="
    for /f "tokens=5" %%p in ('netstat -ano ^| findstr ":9527 " ^| findstr "LISTENING"') do (
        if not defined LISTEN_PID set "LISTEN_PID=%%p"
    )
    if defined LISTEN_PID (
        echo     WARNING: port 9527 is still in use by PID !LISTEN_PID!
    ) else (
        echo     stopped
    )
)

rem --- Backend: nas-php on 8000 (php think run) ----------------------------
echo [nas-php :8000] stopping php ...
set "PHP_PIDS= "
for /f "tokens=5" %%p in ('netstat -ano ^| findstr ":8000 " ^| findstr "LISTENING"') do (
    echo !PHP_PIDS!| findstr /C:" %%p " >nul
    if errorlevel 1 set "PHP_PIDS=!PHP_PIDS!%%p "
)

if "!PHP_PIDS!"==" " (
    echo     not running
) else (
    for %%p in (!PHP_PIDS!) do (
        tasklist /FI "IMAGENAME eq php.exe" /FI "PID eq %%p" /NH | findstr /I /C:"php.exe" >nul
        if errorlevel 1 (
            echo     PID %%p is not php.exe, skipping
        ) else (
            taskkill /PID %%p /T /F >nul 2>&1
            if errorlevel 1 (
                echo     failed to stop PID %%p
            ) else (
                echo     stopped PID %%p
            )
        )
    )
    echo     close the "nas-php :8000" window if it is still open
)

echo Done.
exit /b 0
