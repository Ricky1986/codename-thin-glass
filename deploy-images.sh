#!/usr/bin/env bash
#
# 构建 nas-php / nas-web 镜像并推送到腾讯云容器镜像服务（TCR）。
#
# 用法（Git Bash）：
#   ./deploy-images.sh
#
# 可选环境变量：
#   TCR_REGISTRY   镜像仓库地址，默认 ccr.ccs.tencentyun.com
#   TCR_NAMESPACE  命名空间，默认 keleiyun
#   TCR_USERNAME   腾讯云账号 ID；不设置时脚本会询问
#   DOCKER_DESKTOP Docker Desktop 可执行文件路径；不设置时按常见位置查找
#
# 登录密码一律交互输入（不显示），不落盘、不进环境变量和命令历史。
# 密码留空则跳过登录，沿用本机 ~/.docker/config.json 里已有的凭据。

set -euo pipefail

REGISTRY="${TCR_REGISTRY:-ccr.ccs.tencentyun.com}"
NAMESPACE="${TCR_NAMESPACE:-keleiyun}"
LOCAL_PREFIX="codename-thin-glass"
IMAGES=(nas-php nas-web)
WAIT_SECONDS=180

cd "$(dirname "$0")"

log() { printf '\n==> %s\n' "$*"; }
die() { printf '错误：%s\n' "$*" >&2; exit 1; }

docker_ready() { docker info >/dev/null 2>&1; }

# 找不到 Docker Desktop 时给几个常见路径试一下。
find_docker_desktop() {
  if [[ -n "${DOCKER_DESKTOP:-}" ]]; then
    printf '%s' "$DOCKER_DESKTOP"
    return
  fi
  local candidates=(
    "/c/Program Files/Docker/Docker/Docker Desktop.exe"
    "/c/Program Files/Docker/Docker/Docker Desktop/Docker Desktop.exe"
  )
  # 用户级安装位置：LOCALAPPDATA 是 Windows 路径，转成 Git Bash 路径再判断。
  if [[ -n "${LOCALAPPDATA:-}" ]]; then
    local localappdata
    localappdata=$(cygpath -u "$LOCALAPPDATA" 2>/dev/null || true)
    [[ -n "$localappdata" ]] && candidates+=("$localappdata/Docker/Docker Desktop.exe")
  fi
  local exe
  for exe in "${candidates[@]}"; do
    if [[ -f "$exe" ]]; then
      printf '%s' "$exe"
      return
    fi
  done
}

ensure_docker() {
  if docker_ready; then
    log "Docker 引擎已就绪"
    return
  fi

  local exe
  exe=$(find_docker_desktop)
  [[ -n "$exe" ]] || die "Docker 未运行，且没找到 Docker Desktop。请手动启动后重试，或用 DOCKER_DESKTOP 指定路径。"

  log "启动 Docker Desktop：$exe"
  "$exe" >/dev/null 2>&1 &

  local i
  for ((i = 0; i < WAIT_SECONDS / 3; i++)); do
    docker_ready && break
    sleep 3
  done
  docker_ready || die "等待 ${WAIT_SECONDS}s 后 Docker 引擎仍未就绪。"
  log "Docker 引擎已就绪"
}

login() {
  local username="${TCR_USERNAME:-}"
  if [[ -z "$username" ]]; then
    read -r -p "腾讯云账号ID（TCR 用户名）: " username
    [[ -n "$username" ]] || die "用户名不能为空。"
  fi

  local password
  read -r -s -p "镜像仓库密码（留空跳过登录，沿用已有凭据）: " password
  echo

  if [[ -z "$password" ]]; then
    log "跳过登录，使用本机已有凭据"
    return
  fi

  log "登录 $REGISTRY（用户 $username）"
  printf '%s' "$password" | docker login "$REGISTRY" --username "$username" --password-stdin
}

main() {
  ensure_docker

  log "构建镜像（nas-php、nas-web）"
  docker compose build

  local name
  for name in "${IMAGES[@]}"; do
    log "打标签 $LOCAL_PREFIX/$name:latest -> $REGISTRY/$NAMESPACE/$name:latest"
    docker tag "$LOCAL_PREFIX/$name:latest" "$REGISTRY/$NAMESPACE/$name:latest"
  done

  login

  for name in "${IMAGES[@]}"; do
    log "推送 $REGISTRY/$NAMESPACE/$name:latest"
    docker push "$REGISTRY/$NAMESPACE/$name:latest"
  done

  log "完成"
}

main "$@"
