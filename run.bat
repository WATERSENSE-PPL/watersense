@echo off
rem Boot the Watersense dev server for manual testing — no .env needed.
rem
rem Usage:  run.bat [--fresh] [--alarm]
rem           --fresh  wipe database\database.sqlite and re-seed (default: keep existing DB)
rem           --alarm  trigger the full anomaly pipeline: new incident + alarm to every teknisi
rem
rem Then open http://127.0.0.1:8000 and log in as teknisiops@watersense.test / password
rem Stop with Ctrl+C. Override the port with: set PORT=8010 && run.bat
setlocal
cd /d "%~dp0"

if not defined PORT set PORT=8000
set FRESH=0
set ALARM=0

if /i "%~1"=="--fresh" (set FRESH=1) else if /i "%~1"=="--alarm" (set ALARM=1)
if /i "%~2"=="--fresh" (set FRESH=1) else if /i "%~2"=="--alarm" (set ALARM=1)

rem One ephemeral APP_KEY for this whole run — never written to a .env file.
for /f "delims=" %%k in ('php artisan key:generate --show') do set "APP_KEY=%%k"
set "APP_ENV=local"
rem Queue runs inline (sync) so listeners (incident creation + alarms) fire immediately.
set "QUEUE_CONNECTION=sync"
set "APP_URL=http://127.0.0.1:%PORT%"

if "%FRESH%"=="1" if exist database\database.sqlite del /q database\database.sqlite

if not exist database\database.sqlite php artisan migrate --seed

rem Make sure the list isn't empty (the factory also creates its own device/business).
php artisan tinker --execute="if (App\Models\Incident::count() === 0) { App\Models\Incident::factory()->create(); }"

if "%ALARM%"=="1" php artisan tinker --execute="$o = App\Models\User::factory()->create(['role' => App\Enums\Role::PelakuUsaha]); $b = App\Models\Business::factory()->create(['owner_id' => $o->id]); $d = App\Models\Device::factory()->create(['business_id' => $b->id]); $s = App\Models\SensorData::factory()->create(['device_id' => $d->id, 'ph' => 10.5]); event(new App\Events\SensorDataReceived($s)); echo 'Incidents now: '.App\Models\Incident::count().PHP_EOL;"

echo.
echo   Login: teknisiops@watersense.test / password
echo   URL:   http://127.0.0.1:%PORT%
echo   Stop:  Ctrl+C
echo.
php artisan serve --port=%PORT%
