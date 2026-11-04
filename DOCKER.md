# Docker 生产部署

生产环境只跑两个容器：

| 服务 | 内容 | 端口 |
| --- | --- | --- |
| `nas-php` | PHP 8.3-FPM + Nginx，服务 `nas-php/public` | 仅 Compose 内网 `nas-php:80`，不映射到宿主机 |
| `nas-web` | Nginx，服务 `nas-web/` 静态文件，`/api/` 反代到 `nas-php` | 宿主机 `127.0.0.1:9527` |

MySQL、SMTP、短信都还是外部的，配置继续放在 `nas-php/.env`，没有数据库容器。

## 前置

1. Docker Engine / Docker Desktop + Compose v2。
2. `nas-php/.env` 必须存在（含数据库、SMTP、短信密钥，已被 `.gitignore` 忽略）。
   这个文件由 compose 的 `configs` 挂进容器；缺失时 `docker compose up` 会直接报错。

## 启动

```bash
docker compose up -d --build
```

第一次会拉取 `php:8.3-fpm`、`composer:2`、`nginx:1.27-alpine` 并在镜像里执行
`composer install`，需要能访问 Docker Hub 和 Packagist。

检查：

```bash
docker compose ps
curl -I http://127.0.0.1:9527/
curl -s http://127.0.0.1:9527/api/desktop/loadInstanceName
```

日常命令：

```bash
docker compose logs -f nas-php     # 看日志（PHP-FPM / 容器内 Nginx 都输出到 stdout/stderr）
docker compose restart
docker compose down                # 停止并删除容器，数据目录仍在宿主机
docker compose up -d --build       # 改完代码后重建
```

## 端口与公网映射

Compose 里只绑回环地址：

```yaml
ports:
  - "127.0.0.1:9527:9527"
```

公网映射（frp、云负载均衡、防火墙转发、宿主机上另起的 Nginx 等）指向
`127.0.0.1:9527` 即可，容器本身不用改。

> 本机同时用 `node start` 跑着开发环境时，9527 会被那边的 Nginx 占用。
> 先 `node stop`，再启动 Docker。

## 数据与持久化

| 宿主机 | 容器内 | 用途 |
| --- | --- | --- |
| `nas-php/.env` | `/var/www/nas-php/.env` | 只读配置（compose `configs`） |
| `nas-php/data/` | `/var/www/nas-php/data/` | `repos.json` 等应用数据 |
| `nas-php/runtime/` | `/var/www/nas-php/runtime/` | 日志、缓存、临时文件 |
| `nas-php/public/avatar/` | `/var/www/nas-php/public/avatar/` | 头像上传 |
| `nas-php/public/public-drive/` | `/var/www/nas-php/public/public-drive/` | 公共盘文件 |

前四个目录是 bind mount，容器启动时 entrypoint 会把它们 chown 给 `www-data`，
保证 PHP 能写。备份时直接拷这几个宿主机目录即可。

## 代码更新

镜像里的代码是构建时 COPY 进去的（`opcache.validate_timestamps=0`），所以改代码后必须重建：

```bash
git pull
docker compose up -d --build
```

只改挂载目录里的数据（头像、repos.json）不用重建。

## Workspace 的 git 仓库

容器里的路径和宿主机不同。要让 `/workspace` 读到宿主机仓库：

1. 在 `docker-compose.yml` 的 `nas-php.volumes` 里加挂载，例如
   `- /srv/git:/srv/git:ro`（只读就够，Workspace 只跑 log/show/rev-parse）。
2. 把仓库写进 `nas-php/data/repos.json` 时用**容器内路径**：

```json
[
  { "name": "thin-glass", "path": "/srv/git/codename-thin-glass" }
]
```

不写 `path` 的那一项会回退到 `/var/www`，镜像里没有 `.git`，统计会显示为空。

## 目录

```
docker-compose.yml
docker/
├── nas-php/
│   ├── Dockerfile
│   ├── nginx.conf       容器内 Nginx（public/ + PHP-FPM）
│   ├── php.ini
│   ├── entrypoint.sh    启动 php-fpm 与 nginx
│   └── healthcheck.php
└── nas-web/
    ├── Dockerfile
    └── nginx.conf       9527 静态站 + /api/ 反代
```
