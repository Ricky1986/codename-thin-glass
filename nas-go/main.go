// Command nas-go 是原 PHP 后端的 Go 重写版：同样的接口、同样的配置键，
// 单进程同时提供 API 和 public/ 静态文件。
//
// 第一次运行时 .env 里还没有数据库配置，进程会先起一个安装服务：
// 浏览器打开 nas-web 的 /install.html 填库信息，建表并写回 .env 后
// 进程原地重新加载配置，切换成正常服务。
package main

import (
	"context"
	"errors"
	"log"
	"net"
	"net/http"
	"os"
	"os/signal"
	"path/filepath"
	"syscall"
	"time"

	"nas-go/internal/config"
	"nas-go/internal/handler"
	"nas-go/internal/install"
	"nas-go/internal/store"
	"nas-go/internal/web"
)

func main() {
	log.SetFlags(log.LstdFlags)

	// 信号只注册一次，安装完成后还要继续用。
	stop := make(chan os.Signal, 1)
	signal.Notify(stop, os.Interrupt, syscall.SIGTERM)

	for {
		cfg, err := config.Load()
		if err != nil {
			log.Fatalf("读取配置失败: %v", err)
		}
		log.Printf("配置: %s", cfg)

		ensureDir(filepath.Join(cfg.PublicDir, "avatar"))
		ensureDir(filepath.Join(cfg.PublicDir, "public-drive"))
		ensureDir(cfg.DataDir)

		if !cfg.DBConfigured() {
			log.Printf("数据库尚未配置，进入安装模式：请打开 nas-web 的 /install.html")
			done := make(chan struct{}, 1)
			installed := serve(install.New(cfg, done), cfg.Addr, stop, done)
			if installed {
				log.Printf("安装完成，重新加载配置")
				continue
			}
			return
		}

		st, err := store.Open(cfg)
		if err != nil {
			log.Fatalf("%v", err)
		}

		app := handler.New(st, cfg)

		var h http.Handler = app
		h = web.LogRequests(h)
		h = web.Recover(st)(h)
		h = web.CORS(h)

		serve(h, cfg.Addr, stop, nil)
		st.Close()
		return
	}
}

// serve 起 HTTP 服务，直到收到退出信号、安装完成或监听失败。
// installed 为 nil 时，只有信号会结束它。
func serve(h http.Handler, addr string, stop <-chan os.Signal, installed <-chan struct{}) bool {
	ln, err := listenWithRetry(addr)
	if err != nil {
		log.Fatalf("监听 %s 失败: %v", addr, err)
	}

	srv := &http.Server{
		Handler:           h,
		ReadHeaderTimeout: 10 * time.Second,
		IdleTimeout:       120 * time.Second,
	}

	errCh := make(chan error, 1)
	go func() {
		log.Printf("nas-go 监听 %s", addr)
		errCh <- srv.Serve(ln)
	}()

	select {
	case sig := <-stop:
		log.Printf("收到 %s，正在停止...", sig)
		shutdown(srv)
		return false
	case <-installed:
		log.Printf("安装完成，正在切换服务...")
		shutdown(srv)
		return true
	case err := <-errCh:
		if err != nil && !errors.Is(err, http.ErrServerClosed) {
			log.Fatalf("HTTP 服务失败: %v", err)
		}
		return false
	}
}

func shutdown(srv *http.Server) {
	ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
	defer cancel()
	if err := srv.Shutdown(ctx); err != nil {
		log.Printf("停止失败: %v", err)
		// Shutdown 超时还有请求挂着时，强制关掉，别让重新监听卡在端口占用上。
		_ = srv.Close()
	}
}

// listenWithRetry 在安装完成、同一端口立刻重新监听时给内核一点时间。
func listenWithRetry(addr string) (net.Listener, error) {
	var last error
	for i := 0; i < 20; i++ {
		ln, err := net.Listen("tcp", addr)
		if err == nil {
			return ln, nil
		}
		last = err
		if !errors.Is(err, syscall.EADDRINUSE) {
			return nil, err
		}
		time.Sleep(100 * time.Millisecond)
	}
	return nil, last
}

func ensureDir(path string) {
	if err := os.MkdirAll(path, 0o755); err != nil {
		log.Printf("创建目录 %s 失败: %v", path, err)
	}
}
