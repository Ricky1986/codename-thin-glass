package store

import (
	"context"
	"database/sql/driver"
	"errors"
	"io"
	"testing"
	"time"

	"github.com/go-sql-driver/mysql"
)

func TestIsTransientDBError(t *testing.T) {
	transient := []error{
		&mysql.MySQLError{Number: 9449, Message: "CynosDB serverless instance is resuming, please try connecting again"},
		&mysql.MySQLError{Number: 2006, Message: "server has gone away"},
		&mysql.MySQLError{Number: 2013, Message: "lost connection"},
		&mysql.MySQLError{Number: 1053, Message: "server shutdown in progress"},
		&mysql.MySQLError{Number: 9999, Message: "instance is resuming"},
		driver.ErrBadConn,
		io.EOF,
		errors.New("dial tcp: connection reset by peer"),
		errors.New("write tcp: broken pipe"),
	}
	for _, err := range transient {
		if !isTransientDBError(err) {
			t.Errorf("isTransientDBError(%v) = false, want true", err)
		}
	}

	permanent := []error{
		nil,
		context.Canceled,
		context.DeadlineExceeded,
		&mysql.MySQLError{Number: 1062, Message: "Duplicate entry"},
		&mysql.MySQLError{Number: 1045, Message: "Access denied"},
		errors.New("syntax error"),
	}
	for _, err := range permanent {
		if isTransientDBError(err) {
			t.Errorf("isTransientDBError(%v) = true, want false", err)
		}
	}
}

func TestWithRetryRecovers(t *testing.T) {
	s := &Store{retryWindow: time.Second, retryBase: time.Millisecond}
	attempts := 0

	err := s.withRetry(context.Background(), func() error {
		attempts++
		if attempts < 3 {
			return &mysql.MySQLError{Number: 9449, Message: "resuming"}
		}
		return nil
	})
	if err != nil {
		t.Fatalf("withRetry: %v", err)
	}
	if attempts != 3 {
		t.Fatalf("attempts = %d, want 3", attempts)
	}
}

func TestWithRetryStopsOnPermanentError(t *testing.T) {
	s := &Store{retryWindow: time.Second, retryBase: time.Millisecond}
	attempts := 0

	err := s.withRetry(context.Background(), func() error {
		attempts++
		return &mysql.MySQLError{Number: 1062}
	})
	if err == nil {
		t.Fatal("expected error")
	}
	if attempts != 1 {
		t.Fatalf("attempts = %d, want 1", attempts)
	}
}

func TestWithRetryHonorsContext(t *testing.T) {
	s := &Store{retryWindow: 10 * time.Second, retryBase: 50 * time.Millisecond}
	ctx, cancel := context.WithCancel(context.Background())

	attempts := 0
	err := s.withRetry(ctx, func() error {
		attempts++
		cancel() // 第一次失败后就取消，退避等待应该立刻醒来
		return &mysql.MySQLError{Number: 9449, Message: "resuming"}
	})
	if !errors.Is(err, context.Canceled) {
		t.Fatalf("err = %v, want context.Canceled", err)
	}
	if attempts != 1 {
		t.Fatalf("attempts = %d, want 1", attempts)
	}
}
