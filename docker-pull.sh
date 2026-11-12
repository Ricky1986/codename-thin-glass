#!/usr/bin/env bash
#
# 服务器端：从 TCR 拉取最新镜像，重建并启动容器。
# 对应命令：
#   docker login ccr.ccs.tencentyun.com --username=100006360765
#   docker compose -f docker-compose.yml -f docker-compose.prod.yml pull
#   docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --no-build
#
# 用法（服务器项目目录下）：
#   ./docker-pull.sh
#
# 可选环境变量：
#   TCR_REGISTRY   镜像仓库地址，默认 ccr.ccs.tencentyun.com
#   TCR_USERNAME   腾讯云账号 ID，默认 100006360765（可用环境变量覆盖）
#
# 登录密码交互输入（不显示）；留空则跳过登录，沿用服务器上已有的凭据。
# root 直接执行 docker；普通用户能免 sudo 用 docker 就不用 sudo，否则自动加 sudo。

set -euo pipefail

REGISTRY="${TCR_REGISTRY:-ccr.ccs.tencentyun.com}"
TCR_USER="${TCR_USERNAME:-100006360765}"
COMPOSE_FILES=(-f docker-compose.yml -f docker-compose.prod.yml)

cd "$(dirname "$0")"

log() { printf '\n==> %s\n' "$*"; }
die() { printf '错误：%s\n' "$*" >&2; exit 1; }

for f in docker-compose.yml docker-compose.prod.yml; do
  [[ -f "$f" ]] || die "找不到 $f，请在服务器的项目目录下运行本脚本。"
done

DOCKER=()
if [[ "${EUID:-$(id -u)}" -eq 0 ]] || docker info >/dev/null 2>&1; then
  DOCKER=(docker)
else
  DOCKER=(sudo docker)
fi

dc() { "${DOCKER[@]}" compose "${COMPOSE_FILES[@]}" "$@"; }

login() {
  local password
  read -r -s -p "镜像仓库密码（留空跳过登录，沿用已有凭据）: " password
  echo

  if [[ -z "$password" ]]; then
    log "跳过登录，使用已有凭据"
    return
  fi

  log "登录 $REGISTRY（用户 $TCR_USER）"
  printf '%s' "$password" | "${DOCKER[@]}" login "$REGISTRY" --username "$TCR_USER" --password-stdin
}

main() {
  login

  log "拉取最新镜像"
  dc pull

  log "重建并启动容器"
  dc up -d --no-build

  log "当前状态"
  dc ps
}

main "$@"
