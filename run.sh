#!/usr/bin/env bash
# Boot the Watersense dev server for manual testing — no .env needed.
#
# Usage:  ./run.sh [--fresh] [--alarm]
#           --fresh  wipe database/database.sqlite and re-seed (default: keep existing DB)
#           --alarm  trigger the full anomaly pipeline: new incident + alarm to every teknisi
#
# Then open http://127.0.0.1:8000 and log in as teknisiops@watersense.test / password
# Stop with Ctrl+C. Override the port with: PORT=8010 ./run.sh
set -euo pipefail
cd "$(dirname "$0")"

PORT="${PORT:-8000}"
FRESH=0
ALARM=0
for arg in "$@"; do
  case "$arg" in
    --fresh) FRESH=1 ;;
    --alarm) ALARM=1 ;;
    *) echo "Unknown option: $arg (expected --fresh or --alarm)" >&2; exit 1 ;;
  esac
done

# One ephemeral APP_KEY for this whole run — never written to a .env file.
# Queue runs inline (sync) so queued listeners (incident creation + alarm
# notifications) fire immediately instead of waiting for a queue worker.
APP_KEY="$(php artisan key:generate --show)"
export APP_ENV=local APP_KEY QUEUE_CONNECTION=sync

if [ "$FRESH" = 1 ]; then
  rm -f database/database.sqlite
fi

if [ ! -f database/database.sqlite ]; then
  php artisan migrate --seed
fi

# Make sure the list isn't empty (the factory also creates its own device/business).
php artisan tinker --execute='
if (App\Models\Incident::count() === 0) {
    App\Models\Incident::factory()->create();
}
'

if [ "$ALARM" = 1 ]; then
  echo ">> Triggering the anomaly pipeline (ph 10.5 out of bounds)..."
  php artisan tinker --execute='
$owner = App\Models\User::factory()->create(["role" => App\Enums\Role::PelakuUsaha]);
$business = App\Models\Business::factory()->create(["owner_id" => $owner->id]);
$device = App\Models\Device::factory()->create(["business_id" => $business->id]);
$sensor = App\Models\SensorData::factory()->create(["device_id" => $device->id, "ph" => 10.5]);
event(new App\Events\SensorDataReceived($sensor));
echo "Incidents now: ".App\Models\Incident::count().PHP_EOL;
'
fi

echo
echo "  Login: teknisiops@watersense.test / password"
echo "  URL:   http://127.0.0.1:${PORT}"
echo "  Stop:  Ctrl+C"
echo
export APP_URL="http://127.0.0.1:${PORT}"
exec php artisan serve --port="$PORT"
