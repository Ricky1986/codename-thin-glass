# Docker 生产部署

生产环境只跑两个容器：

| 服务 | 内容 | 端口 |
| --- | --- | --- |
| `nas-go` | Go 单进程：API + `public/` 静态文件 | 仅 Compose 内网 `nas-go:8000`，不映射到宿主机 |
| `nas-web` | Nginx，服务 `nas-web/` 静态文件，`/api/` 反代到 `nas-go` | 宿主机 `127.0.0.1:9527` |

MySQL、SMTP、短信都还是外部的，配置放在 `nas-go/.env`，没有数据库容器。

首次安装不需要先手写数据库配置：`DB_*` 留空启动，nas-go 会进入安装模式，
浏览器打开 `/install.html` 填库信息，安装页会测试连接、建表，并把配置写回 `nas-go/.env`。

## 前置

1. Docker Engine / Docker Desktop + Compose v2。
2. 宿主机上的 `nas-go/` 目录会以可写方式挂进容器（compose 里的
   `./nas-go:/app/nas-go-config`），安装页写的是其中的 `.env`。
   第一次运行不需要先建这个文件，安装完成后它会出现在 `nas-go/.env`。
   从旧环境迁移时，把已有的 `.env` 放到同一位置即可。

## 从 nas-php 迁移

旧目录还在的话，先把运行时数据挪到 nas-go 这边（`nas-go/.env` 已经在用同一套键名）：

```bash
cp nas-php/.env nas-go/.env
cp -a nas-php/data/. nas-go/data/
cp -a nas-php/public/avatar/. nas-go/public/avatar/
cp -a nas-php/public/public-drive/. nas-go/public/public-drive/
```

确认 nas-go 跑起来之后，`nas-php/` 就可以整个删掉了。

## 首次部署到服务器

下面以 Linux 服务器、部署目录 `/opt/codename-thin-glass` 为例；Windows 服务器把命令换成
PowerShell 里的等价写法即可，docker 命令本身一样。

### 1. 把代码放到服务器

服务器能访问 Git 就直接 clone：

```bash
sudo mkdir -p /opt/codename-thin-glass
sudo chown "$USER" /opt/codename-thin-glass
git clone <仓库地址> /opt/codename-thin-glass
```

不能 clone 就从本机推过去（Go 二进制由镜像构建时编译，不需要传构建产物）：

```bash
rsync -av --exclude '.git' \
  ./ user@服务器:/opt/codename-thin-glass/
```

如果线上要沿用现有的 `data/repos.json`、头像等数据，把 `nas-go/data/`、
`nas-go/public/avatar/` 一起传。

### 2. 放好 .env

它被 `.gitignore` 忽略，并且不要进版本库。

全新安装：可以跳过这一步，安装页会创建它。如果先建好空文件也可以。

从旧环境迁移：直接把已有的 `.env` 传上去。

```bash
scp nas-go/.env user@服务器:/opt/codename-thin-glass/nas-go/.env
ssh user@服务器 'chmod 600 /opt/codename-thin-glass/nas-go/.env'
```

### 3. 构建并启动

```bash
cd /opt/codename-thin-glass
docker compose up -d --build
docker compose ps
```

### 4. 首次安装（全新库）

容器起来后，nas-go 发现 `DB_NAME` 为空，会进入安装模式（日志里有
「数据库尚未配置，进入安装模式」）。浏览器打开：

```text
http://127.0.0.1:9527/install.html
```

填写数据库地址、端口、库名、用户名和密码，先点「测试连接」，再点「开始安装」。
安装页会确认库是空的，创建全部数据表，然后把 `DB_*` 写回 `nas-go/.env`。
写完以后 nas-go 会自动重新加载配置，不需要手动重启容器。

> 安装页要传数据库密码，建议在服务器本机或 SSH 隧道里访问，
> 不要在公网 HTTP 地址上填写。装完后安装接口会自动关闭。

安装页写完后，宿主机上的 `nas-go/.env` 就是最终的配置文件：

```bash
ls -l /opt/codename-thin-glass/nas-go/.env   # 应该是普通文件
```

### 5. 在服务器本机验证

```bash
curl -I http://127.0.0.1:9527/
curl -s http://127.0.0.1:9527/api/think      # 应输出 hello,ThinkPHP6!
curl -s http://127.0.0.1:9527/api/install/status   # 安装后应返回 installed:true
docker compose logs --tail=50 nas-go
```

## 启动

```bash
docker compose up -d --build
```

第一次会拉取 `golang:1.23-alpine`、`alpine:3.20` 和 `nginx:1.27-alpine`。
Go 依赖在镜像里 `go mod download`，默认走 `goproxy.cn`；外网环境可以覆盖：

```bash
docker compose build --build-arg GOPROXY=https://proxy.golang.org,direct nas-go
```

检查：

```bash
docker compose ps
curl -I http://127.0.0.1:9527/
curl -s http://127.0.0.1:9527/api/desktop/loadInstanceName
```

日常命令：

```bash
docker compose logs -f nas-go      # 看后端日志（重连、SQL 错误都在这里）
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

公网映射指向 `127.0.0.1:9527` 即可，容器本身不用改。宿主机已有 Nginx 时：

```nginx
server {
    listen 80;
    server_name nas.example.com;

    location / {
        proxy_pass http://127.0.0.1:9527;
        proxy_set_header Host              $host;
        proxy_set_header X-Real-IP         $remote_addr;
        proxy_set_header X-Forwarded-For   $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_read_timeout 60s;
        client_max_body_size 4m;
    }
}
```

frp / 云负载均衡 / 防火墙端口转发同理，目标填 `127.0.0.1:9527`。

> 如果做映射的是**另一个容器**，`127.0.0.1` 在那个容器里指的是它自己。要么让映射容器
> 使用 `network_mode: host`，要么把 compose 的绑定改成 `0.0.0.0:9527:9527`（会直接暴露
> 到所有网卡，确认安全组/防火墙后再改）。

> 本机同时用 `node start` 跑着开发环境时，9527 会被那边的 Nginx 占用。
> 先 `node stop`，再启动 Docker。

## 数据与持久化

| 宿主机 | 容器内 | 用途 |
| --- | --- | --- |
| `nas-go/` | `/app/nas-go-config/` | 配置目录，安装页写其中的 `.env` |
| `nas-go/data/` | `/app/nas-go/data/` | `repos.json` 等应用数据 |
| `nas-go/public/avatar/` | `/app/nas-go/public/avatar/` | 头像上传 |
| `nas-go/public/public-drive/` | `/app/nas-go/public/public-drive/` | 公共盘文件 |

这几个目录是 bind mount，容器以 root 运行，写入的文件在宿主机上也属于 root。
备份时直接拷这几个宿主机目录即可。

## 代码更新

Go 二进制是构建时编译进镜像的，所以改代码后必须重建：

```bash
git pull
docker compose up -d --build
```

只改挂载目录里的数据（头像、repos.json）不用重建。

## 服务器拉不到镜像 / 不能构建

在能联网、架构一致的机器上构建后导出镜像，再传到服务器：

```bash
# 本机
docker compose build
docker save codename-thin-glass/nas-go:latest codename-thin-glass/nas-web:latest \
  -o nas-images.tar

# 服务器
docker load -i nas-images.tar
cd /opt/codename-thin-glass
docker compose up -d --no-build
```

两边 CPU 架构必须一致。服务器是 `linux/amd64` 而本机是 ARM（或反过来）时，构建要加
`docker build --platform linux/amd64 ...`，或者直接在服务器上构建。

## 常见问题

- `port is already allocated`：宿主机 9527 被占用。开发环境的 `node start` 会占它，
  先 `node stop`；其他进程用 `ss -lptn ':9527'` 查。
- 打不开 `install.html` 或接口 502：`docker compose logs nas-go`。全新安装时日志里应有
  「数据库尚未配置，进入安装模式」；没有的话说明 `.env` 里的 `DB_NAME` 已经填了值。
- 安装页提示 `.env` 不可写：确认 `./nas-go` 目录在宿主机上可写，并且 compose 里保留了
  `./nas-go:/app/nas-go-config` 和 `NAS_GO_ENV=/app/nas-go-config/.env`。
- 安装完成后页面一直停在「等待服务重启」：看 `docker compose logs nas-go`。
  建表和写 `.env` 成功后会打印「安装完成，重新加载配置」；若写库失败，修正后可以
  再点一次安装（已建好的空表会继续补齐，不会覆盖数据）。
- 页面能开但接口 502：`docker compose logs nas-go`。多半是 `.env` 里的数据库/端口写错，
  或数据库还在唤醒；启动日志里会看到「数据库暂不可用…后重试」。
- CynosDB serverless 唤醒慢：可以调大 `DB_CONNECT_RETRY_SECONDS`（默认 60）和
  `DB_RETRY_SECONDS`（默认 20）。
- CentOS/RHEL 上挂载目录 `Permission denied`：SELinux 拦了 bind mount，给挂载加
  `:z`，例如 `./nas-go/data:/app/nas-go/data:z`。配置目录同理，
  写成 `./nas-go:/app/nas-go-config:z`，否则安装页写不进去。
- 连不上 MySQL / SMTP / 短信：检查服务器出站安全组，需要放行
  `24584`（云数据库）、`465`（SMTP）、`443`（阿里云短信）。

## Workspace 的 git 仓库

容器里的路径和宿主机不同。要让 `/workspace` 读到宿主机仓库：

1. 在 `docker-compose.yml` 的 `nas-go.volumes` 里加挂载，例如
   `- /srv/git:/srv/git:ro`（只读就够，Workspace 只跑 log/show/rev-parse）。
2. 把仓库写进 `nas-go/data/repos.json` 时用**容器内路径**：

```json
[
  { "name": "thin-glass", "path": "/srv/git/codename-thin-glass" }
]
```

不写 `path` 的那一项会回退到 `/app`（镜像里没有 `.git`），统计会显示为空。

## 目录

```
docker-compose.yml
docker/
└── nas-web/
    ├── Dockerfile
    └── nginx.conf       9527 静态站 + /api/ 反代到 nas-go:8000
nas-go/
├── Dockerfile
├── public/              avatar/、public-drive/
└── data/                repos.json
```
