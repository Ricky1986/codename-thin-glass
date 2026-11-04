# nas-web：纯静态站，Nginx 直接服务，/api/ 反代到 nas-php 容器。

FROM nginx:1.27-alpine

COPY docker/nas-web/nginx.conf /etc/nginx/conf.d/default.conf
COPY nas-web/ /usr/share/nginx/html/

EXPOSE 9527
