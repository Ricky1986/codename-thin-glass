# nas-php：PHP-FPM + Nginx 单体镜像
#
# Nginx 在容器内（80）服务 public/ 静态文件，并把 .php 交给同容器的 php-fpm。
# 只在 compose 内部网络暴露，不映射到宿主机端口；对外的 /api/ 由 nas-web 反代。

FROM composer:2 AS composer

FROM php:8.3-fpm

ENV TZ=Asia/Shanghai \
    COMPOSER_ALLOW_SUPERUSER=1

RUN set -eux; \
    printf '#!/bin/sh\nexit 101\n' > /usr/sbin/policy-rc.d; \
    chmod +x /usr/sbin/policy-rc.d; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        nginx \
        git \
        unzip \
        ca-certificates \
        libonig-dev; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring opcache; \
    rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default

COPY --from=composer /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/nas-php

# .dockerignore 排除了 vendor/、runtime/、data/、.env
COPY nas-php/ /var/www/nas-php/

# post-autoload-dump 里的 think service:discover / vendor:publish 会在这里执行
RUN set -eux; \
    composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader; \
    mkdir -p data runtime public/avatar public/public-drive; \
    chown -R www-data:www-data data runtime public/avatar public/public-drive

COPY docker/nas-php/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/nas-php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/nas-php/healthcheck.php /usr/local/bin/healthcheck.php
COPY docker/nas-php/entrypoint.sh /usr/local/bin/entrypoint.sh

# 防御 Windows 检出把 CRLF 带进 shebang
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD php /usr/local/bin/healthcheck.php

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
