#!/usr/bin/env bash
set -e

# Sesuaikan port Apache dengan environment variable PORT (Hugging Face = 7860, Render = 10000)
PORT="${PORT:-7860}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Jika user mengisi isi sertifikat CA Aiven di DB_SSL_CA_PEM, tulis ke /tmp/db-ca.pem
if [ -n "${DB_SSL_CA_PEM:-}" ]; then
    printf "%s\n" "$DB_SSL_CA_PEM" > /tmp/db-ca.pem
    export MYSQL_ATTR_SSL_CA=/tmp/db-ca.pem
fi

# Tunggu database siap jika DB_HOST sudah diisi
if [ -n "${DB_HOST:-}" ]; then
    echo "Menunggu koneksi database (${DB_HOST}:${DB_PORT:-3306})..."
    for i in $(seq 1 30); do
        if php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); Illuminate\Support\Facades\DB::connection()->getPdo();" >/dev/null 2>&1; then
            echo "Database siap."
            break
        fi
        sleep 2
    done
fi

# Cache konfigurasi, route, dan view saat container mulai
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Jalankan migrasi & seed otomatis jika database sudah siap
if [ -n "${DB_HOST:-}" ]; then
    php artisan migrate --force

    if [ "${AUTO_SEED:-true}" = "true" ]; then
        TX_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\Transaction::count();" 2>/dev/null || echo "0")
        if [ "$TX_COUNT" = "0" ]; then
            php artisan db:seed --force
        else
            SAVING_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\SavingsTarget::count();" 2>/dev/null || echo "0")
            if [ "$SAVING_COUNT" = "0" ]; then
                php artisan db:seed --class=SavingsTargetSeeder --force
            fi
        fi
    fi
fi

mkdir -p /var/log/apache2 /var/run/apache2 /var/lock/apache2

exec "$@"
