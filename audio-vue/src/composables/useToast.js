import { ref } from 'vue'

// 轻提示是全局单例：任何组件调用 show()，由 App 里的 ToastHost 统一渲染。
const toasts = ref([])
let seed = 0

export function useToast() {
  function show(message, duration = 1400) {
    const id = ++seed
    toasts.value.push({ id, message })

    setTimeout(() => {
      toasts.value = toasts.value.filter((item) => item.id !== id)
    }, duration)
  }

  return { toasts, show }
}
