#!/usr/bin/env bash
# Starts the Laravel API on all interfaces with upload limits large enough for videos.
# (`php artisan serve` uses php.ini defaults: 2 MB uploads / 8 MB posts, too small for video.)
# Usage: ./serve.sh [port]   -> Android emulator: http://10.0.2.2:8000/api, iOS/macOS: http://127.0.0.1:8000/api
cd "$(dirname "$0")"
PORT="${1:-8000}"
[ -L public/storage ] || php artisan storage:link
cd public
exec php \
  -d upload_max_filesize=300M \
  -d post_max_size=310M \
  -d memory_limit=512M \
  -d max_execution_time=300 \
  -S 0.0.0.0:"$PORT" -t . \
  ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
