//go:build windows

package disk

import "golang.org/x/sys/windows"

func capacity(path string) (*int64, *int64) {
	var freeAvailable, total, totalFree uint64
	p, err := windows.UTF16PtrFromString(path)
	if err != nil {
		return nil, nil
	}
	if err := windows.GetDiskFreeSpaceEx(p, &freeAvailable, &total, &totalFree); err != nil {
		return nil, nil
	}
	t := int64(total)
	f := int64(freeAvailable)
	return &t, &f
}
