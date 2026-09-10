@echo off
rem SPDX-License-Identifier: GPL-3.0-or-later
rem Avvia OSM Map Exporter con il server integrato di PHP.
rem Se php non e' nel PATH, imposta prima la variabile PHP_BIN, ad esempio:
rem   set PHP_BIN=C:\php\php.exe

setlocal
if "%PHP_BIN%"=="" set PHP_BIN=php

if not exist "%~dp0vendor\autoload.php" (
  echo Dipendenze mancanti: esegui prima "composer install".
  exit /b 1
)

echo Avvio di OSM Map Exporter su http://localhost:8080
echo Premi CTRL+C per fermare il server.
start "" http://localhost:8080
"%PHP_BIN%" -S localhost:8080 -t "%~dp0public"
