// Command nas-go 是 nas-php 的 Go 重写版：同样的接口、同样的 .env，
// 单进程同时提供 API 和 public/ 静态文件。
package main

import (
	"context"
	"errors"
	"log"
	"net/http"
	"os"
	"os/signal"
	"path/filepath"
	"syscall"
	"time"

	"nas-go/internal/config"
	"nas-go/internal/handler"
	"nas-go/internal/store"
	"nas-go/internal/web"
)

func main() {
	log.SetFlags(log.LstdFlags)

	cfg, err := config.Load()
	if err != nil {
		log.Fatalf("读取配置失败: %v", err)
	}
	log.Printf("配置: %s", cfg)

	ensureDir(filepath.Join(cfg.PublicDir, "avatar"))
	ensureDir(filepath.Join(cfg.PublicDir, "public-drive"))
	ensureDir(cfg.DataDir)

	st, err := store.Open(cfg)
	if err != nil {
		log.Fatalf("%v", err)
	}
	defer st.Close()

	app := handler.New(st, cfg)

	var h http.Handler = app
	h = web.LogRequests(h)
	h = web.Recover(st)(h)
	h = web.CORS(h)

	srv := &http.Server{
		Addr:              cfg.Addr,
		Handler:           h,
		ReadHeaderTimeout: 10 * time.Second,
		IdleTimeout:       120 * time.Second,
	}

	go func() {
		log.Printf("nas-go 监听 %s", cfg.Addr)
		if err := srv.ListenAndServe(); err != nil && !errors.Is(err, http.ErrServerClosed) {
			log.Fatalf("HTTP 服务失败: %v", err)
		}
	}()

	stop := make(chan os.Signal, 1)
	signal.Notify(stop, os.Interrupt, syscall.SIGTERM)
	<-stop

	log.Printf("正在停止...")
	ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
	defer cancel()
	if err := srv.Shutdown(ctx); err != nil {
		log.Printf("停止失败: %v", err)
	}
}

func ensureDir(path string) {
	if err := os.MkdirAll(path, 0o755); err != nil {
		log.Printf("创建目录 %s 失败: %v", path, err)
	}
}
