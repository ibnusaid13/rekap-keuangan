#!/usr/bin/env bash
set -e

# Sesuaikan port Apache dengan environment variable PORT dari cloud host (mis. Render = 10000)
PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Tunggu database siap (berguna saat start bersamaan dengan MySQL di Docker Compose)
echo "Menunggu koneksi database..."
for i in $(seq 1 30); do
    if php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); Illuminate\Support\Facades\DB::connection()->getPdo();" >/dev/null 2>&1; then
        echo "Database siap."
        break
    fi
    sleep 2
done

# Cache konfigurasi, route, dan view saat container mulai
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Jalankan migrasi otomatis
php artisan migrate --force

# Jalankan seeder CSV otomatis hanya jika tabel transactions masih kosong
if [ "${AUTO_SEED:-true}" = "true" ]; then
    TX_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\Transaction::count();" 2>/dev/null || echo "0")
    if [ "$TX_COUNT" = "0" ]; then
        php artisan db:seed --force
    fi
fi

exec "$@"
