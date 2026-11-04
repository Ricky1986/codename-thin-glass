#!/bin/sh
# 启动 PHP-FPM（后台）和 Nginx（前台，作为容器主进程）。
set -eu

APP_DIR=/var/www/nas-php

# nas-php/.env 在 compose 里以 config 形式挂载。宿主机漏建时 Docker 会把它建成目录，
# 这里给一条明确的报错，别让应用带着空配置跑起来。
if [ -d "$APP_DIR/.env" ]; then
    echo "ERROR: 宿主机缺少 nas-php/.env 文件，Docker 把挂载点建成了目录。" >&2
    echo "       删掉该目录、写好 .env 后再 docker compose up。" >&2
    exit 1
fi

# 这些目录是 bind mount，root 启动时把它们交给 php-fpm 的 www-data。
for dir in data runtime public/avatar public/public-drive; do
    mkdir -p "$APP_DIR/$dir"
    chown -R www-data:www-data "$APP_DIR/$dir" 2>/dev/null || true
done

php-fpm -D

exec nginx -g 'daemon off;'
