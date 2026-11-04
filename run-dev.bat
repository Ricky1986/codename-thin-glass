@echo off
rem Dev launcher: nas-php (port 8000) + nas-web (nginx, port 9527)
setlocal

rem Repo root (directory of this script)
set "ROOT=%~dp0"

rem nginx is not on PATH; adjust this path to your install location.
rem Do not name this variable NGINX: nginx.exe reads that on Windows.
set "NGINX_EXE=C:\Users\ricky\AppData\Local\Microsoft\WinGet\Packages\nginxinc.nginx_Microsoft.Winget.Source_8wekyb3d8bbwe\nginx-1.31.8\nginx.exe"

rem Backend: ThinkPHP built-in server in its own window (Ctrl+C to stop)
start "nas-php :8000" /D "%ROOT%nas-php" cmd /k php think run

rem Frontend: nginx (config in nas-web-nginx-config/) serves nas-web (9527) and proxies /api/ to nas-php
start "nas-web :9527" /D "%ROOT%nas-web-nginx-config" "%NGINX_EXE%" -p "%ROOT%nas-web-nginx-config" -c nginx.conf
