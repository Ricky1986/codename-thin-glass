# nas-go：多阶段构建，产物是一个静态链接的 Go 二进制。
#
# 构建（在 nas-go/ 目录下）：
#   docker build -t codename-thin-glass/nas-go:latest .
#
# .env 不进镜像，运行时通过环境变量或挂载提供。

FROM golang:1.23-alpine AS build

# 国内构建时默认走 goproxy.cn；在外网环境用
#   --build-arg GOPROXY=https://proxy.golang.org,direct
ARG GOPROXY=https://goproxy.cn,direct
ENV GOPROXY=${GOPROXY} GOTOOLCHAIN=local CGO_ENABLED=0

WORKDIR /src
COPY go.mod go.sum ./
RUN go mod download

COPY . .
RUN go build -trimpath -ldflags="-s -w" -o /out/nas-go .

FROM alpine:3.20

ENV TZ=Asia/Shanghai \
    APP_ROOT=/app \
    PORT=8000

# CA 证书给 HTTPS 出站（短信 / SMTP），git 给 Workspace，tzdata 给时区
RUN apk add --no-cache ca-certificates git tzdata

WORKDIR /app/nas-go
COPY --from=build /out/nas-go /usr/local/bin/nas-go
COPY public /app/nas-go/public

RUN mkdir -p /app/nas-go/data /app/nas-go/public/avatar /app/nas-go/public/public-drive

EXPOSE 8000

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD wget -qO- http://127.0.0.1:8000/think >/dev/null || exit 1

ENTRYPOINT ["/usr/local/bin/nas-go"]
