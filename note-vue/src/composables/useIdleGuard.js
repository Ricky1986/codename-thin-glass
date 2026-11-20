import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

// 长时间没有操作就进入空闲：停掉定时保存、锁住编辑区；
// 一有活动立刻退出空闲，并等这一次保存回来再放开编辑，免得请求回调改内容和输入撞车。
const ACTIVITY_EVENTS = ['mousemove', 'mousedown', 'keydown', 'wheel', 'touchstart', 'input', 'scroll']

export function useIdleGuard(
  save,
  { idleLimit = 10 * 60 * 1000, autosaveInterval = 30 * 1000, onLeaveIdle = null } = {},
) {
  const isIdle = ref(false)
  // 退出空闲后、保存返回前盖住编辑区的遮罩
  const idleMaskVisible = ref(false)
  const editorLocked = computed(() => isIdle.value || idleMaskVisible.value)

  let lastActiveAt = Date.now()
  let exiting = false
  let idleTimer = null
  let autosaveTimer = null

  async function leaveIdle() {
    if (exiting) return
    exiting = true

    isIdle.value = false
    idleMaskVisible.value = true

    try {
      // save() 会返回正在进行的那次请求；没有就新发一次
      await save()
    } catch (err) {
      // 保存失败也要放开编辑区
    } finally {
      idleMaskVisible.value = false
      exiting = false
      // 休眠这段时间里别处可能新建/改过笔记，醒来后让调用方补一次刷新
      if (onLeaveIdle) onLeaveIdle()
    }
  }

  // 只负责重置时间戳；capture 让 scroll 这类不冒泡的事件也能收到
  function markActive() {
    lastActiveAt = Date.now()

    // 一有活动就立刻退出空闲
    if (!isIdle.value) return

    leaveIdle()
  }

  function checkIdle() {
    if (isIdle.value) return
    if (Date.now() - lastActiveAt <= idleLimit) return

    isIdle.value = true
    // 进入空闲的这一刻先存一次
    save()
  }

  function onVisibilityChange() {
    // 切回前台按一次操作算，不然刚回来就还是空闲态
    if (!document.hidden) markActive()
  }

  onMounted(() => {
    ACTIVITY_EVENTS.forEach((name) => {
      document.addEventListener(name, markActive, { capture: true, passive: true })
    })

    document.addEventListener('visibilitychange', onVisibilityChange)

    idleTimer = setInterval(checkIdle, 1000)
    autosaveTimer = setInterval(() => {
      // 空闲时停掉定时保存；有操作后 isIdle 变回 false，下一拍照常存
      if (!isIdle.value) save()
    }, autosaveInterval)
  })

  onBeforeUnmount(() => {
    ACTIVITY_EVENTS.forEach((name) => {
      document.removeEventListener(name, markActive, { capture: true, passive: true })
    })

    document.removeEventListener('visibilitychange', onVisibilityChange)

    clearInterval(idleTimer)
    clearInterval(autosaveTimer)
  })

  return { isIdle, idleMaskVisible, editorLocked }
}
