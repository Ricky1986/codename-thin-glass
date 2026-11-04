# nas-php：PHP-FPM + Nginx 单体镜像（Alpine 版）
#
# Nginx 在容器内（80）服务 public/ 静态文件，并把 .php 交给同容器的 php-fpm。
# 只在 compose 内部网络暴露，不映射到宿主机端口；对外的 /api/ 由 nas-web 反代。
#
# 用 Alpine 基础镜像而不是 Debian：php:8.3-fpm 为支持容器内编译扩展，自带
# gcc/g++/make 等 PHPIZE_DEPS，基础镜像约 498MB；Alpine 版只有 85MB。
# composer install 放在独立构建阶段，最终镜像里不留 composer 和编译器。

FROM composer:2 AS composer

# 构建阶段：装依赖、执行 composer install；产物整体复制进运行镜像。
FROM php:8.3-fpm-alpine AS vendor

# Alpine 官方 CDN 在国内很慢，换成清华镜像；阿里云 Alpine 源有缺包（perl 404）。
# 不在国内构建时用 --build-arg APK_MIRROR=dl-cdn.alpinelinux.org 覆盖。
ARG APK_MIRROR=mirrors.tuna.tsinghua.edu.cn

ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/nas-php

# composer 优先下载 dist 包，解压需要 unzip；git 是 source 安装时的兜底
RUN set -eux; \
    sed -i "s|dl-cdn.alpinelinux.org|${APK_MIRROR}|g" /etc/apk/repositories; \
    apk add --no-cache git unzip

COPY --from=composer /usr/bin/composer /usr/local/bin/composer

# .dockerignore 排除了 vendor/、runtime/、data/、.env
COPY nas-php/ /var/www/nas-php/

# post-autoload-dump 里的 think service:discover / vendor:publish 会在这里执行
RUN set -eux; \
    composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader; \
    mkdir -p data runtime public/avatar public/public-drive


FROM php:8.3-fpm-alpine

ARG APK_MIRROR=mirrors.tuna.tsinghua.edu.cn

ENV TZ=Asia/Shanghai

# mbstring / opcache / curl / openssl / iconv / fileinfo 已内置于 Alpine 官方镜像，
# 只需编译 pdo_mysql（走内置 mysqlnd，不需要额外 -dev 库）。
# tzdata 供 git 日志按 Asia/Shanghai 输出；$PHPIZE_DEPS 装完立刻删除。
RUN set -eux; \
    sed -i "s|dl-cdn.alpinelinux.org|${APK_MIRROR}|g" /etc/apk/repositories; \
    apk add --no-cache nginx git tzdata; \
    apk add --no-cache --virtual .build-deps $PHPIZE_DEPS; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql; \
    apk del --no-network .build-deps; \
    rm -rf /etc/nginx/http.d/default.conf

WORKDIR /var/www/nas-php

COPY --from=vendor /var/www/nas-php/ /var/www/nas-php/

RUN chown -R www-data:www-data data runtime public/avatar public/public-drive

# Alpine 的 nginx 包从 /etc/nginx/http.d/*.conf 加载站点配置
COPY docker/nas-php/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/nas-php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/nas-php/healthcheck.php /usr/local/bin/healthcheck.php
COPY docker/nas-php/entrypoint.sh /usr/local/bin/entrypoint.sh

# 防御 Windows 检出把 CRLF 带进 shebang
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD php /usr/local/bin/healthcheck.php

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
