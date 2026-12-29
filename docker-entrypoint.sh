#!/bin/sh
# RankGrow container entrypoint (Render Docker / any Docker host).
# 1. Self-initialize the cloud database (idempotent; failures are logged
#    and never prevent Apache from starting).
# 2. Point Apache at $PORT (Render provides it) and start in foreground.
set -u

if [ -n "${DB_HOST:-}" ]; then
    php /var/www/html/database/init_cloud.php || \
        echo "[RankGrow] Database initialization did not complete; starting Apache anyway."
fi

PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:[0-9]+>/:${PORT}>/" /etc/apache2/sites-available/*.conf

exec apache2-foreground
