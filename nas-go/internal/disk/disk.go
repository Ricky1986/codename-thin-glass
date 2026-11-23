// Package disk 读目录所在物理盘的容量。
package disk

import (
	"os"
	"path/filepath"
)

// CapacityOf 返回目录所在磁盘的总容量和可用空间。
// 目录还不存在时往上找第一个存在的祖先再问；取不到时两项都是 nil。
func CapacityOf(dir string) (total, free *int64) {
	probe := dir
	for probe != "" {
		if st, err := os.Stat(probe); err == nil && st.IsDir() {
			break
		}
		parent := filepath.Dir(probe)
		if parent == probe {
			break
		}
		probe = parent
	}

	t, f := capacity(probe)
	return t, f
}
