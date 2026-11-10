import { ref } from 'vue'

// 轻提示是全局单例：任何组件调用 show()，由 App 里的 ToastHost 统一渲染。
const message = ref('')
let timer = null

export function useToast() {
  function show(text, duration = 1800) {
    message.value = text

    clearTimeout(timer)
    timer = setTimeout(() => {
      message.value = ''
    }, duration)
  }

  return { message, show }
}
