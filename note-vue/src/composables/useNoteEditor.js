import { ref } from 'vue'
import { writeClipboard } from '../utils/clipboard'

// 右侧编辑区：当前笔记、保存、冲突、历史版本。
// 保存/置顶/加星会通过 list 提供的接口就地更新左列，避免整表重拉把滚动位置冲掉。
export function useNoteEditor({ api, toast, list }) {
  const currentNoteId = ref(-1)
  // 当前笔记正在编辑的那一版 wikilog 的 id；还没存过 / 新建笔记时为 -1
  const currentWikilogId = ref(-1)
  const content = ref('')
  // 上次保存（或刚打开）时的内容，用来判断编辑区是不是真的改过
  const savedContent = ref('')
  const saveAble = ref(false)
  const currentIsPinned = ref(false)
  const currentIsStarred = ref(false)

  // 正在保存；退出空闲时要等这一次回来再放开编辑
  const saving = ref(false)

  // 历史版本面板是否展开 + 当前笔记的历史版本
  const history = ref([])
  const historyLoading = ref(false)
  const historyOpen = ref(false)
  // 冲突过的 wikilog id（库里比基线新的那些版本），历史面板里给它们标「由其他界面保存」
  const conflictWikilogIds = ref([])

  // 正在弹窗查看的历史版本，null 表示弹窗没开
  const historyPreview = ref(null)
  // 复制按钮是否处于「已复制」的短暂反馈态
  const copied = ref(false)

  // 同一时刻只保留一个保存请求；重复调用拿的是同一个 promise
  let inflight = null
  // 历史版本请求的序号，切笔记后丢掉旧响应
  let historySeq = 0

  function markDirty() {
    // 方向键、Shift 这类不改内容的按键不会走到这里；
    // 拿内容跟上次存下的比，真变了才点亮按钮
    saveAble.value = content.value !== savedContent.value && content.value.trim() !== ''
  }

  // 编辑区输入 / 程序化修改（缩进、剪切）都走这里
  function setContent(value) {
    content.value = value
    markDirty()
  }

  function resetCurrent() {
    currentNoteId.value = -1
    currentWikilogId.value = -1
    content.value = ''
    savedContent.value = ''
    saveAble.value = false
    currentIsPinned.value = false
    currentIsStarred.value = false
    history.value = []
    historyPreview.value = null
    // 新建的笔记没有 id，历史面板留着也打不开，一并收起
    historyOpen.value = false
  }

  function create() {
    // 先存掉正在编辑的这条，再开新的
    saveBeforeSwitch()
    resetCurrent()
  }

  // 把另一块编辑区的状态整体接过来：左侧「关闭」时用它把右侧的笔记留在主编辑区，
  // 右侧没保存的改动跟着 content / savedContent / saveAble 一起过来
  function adopt(other) {
    currentNoteId.value = other.currentNoteId.value
    currentWikilogId.value = other.currentWikilogId.value
    content.value = other.content.value
    savedContent.value = other.savedContent.value
    saveAble.value = other.saveAble.value
    currentIsPinned.value = other.currentIsPinned.value
    currentIsStarred.value = other.currentIsStarred.value
    history.value = [...other.history.value]
    historyLoading.value = other.historyLoading.value
    historyOpen.value = other.historyOpen.value
    historyPreview.value = other.historyPreview.value
    conflictWikilogIds.value = [...other.conflictWikilogIds.value]
  }

  function changeCurrent(item) {
    // 换到另一条笔记前，先把当前这条没保存的改动存掉，否则会直接丢掉
    if (Number(item.note_id) !== Number(currentNoteId.value)) {
      saveBeforeSwitch()
    }

    saveAble.value = false
    currentNoteId.value = item.note_id
    // 列表带的是这条笔记最新版本的 id，保存前拿它判断库里有没有被别处写过更新的版本
    currentWikilogId.value = Number(item.wikilog_id)
    content.value = item.content
    savedContent.value = item.content
    currentIsPinned.value = Number(item.is_pinned) === 1
    currentIsStarred.value = Number(item.is_starred) === 1

    // 弹窗里是上一条笔记的版本，换笔记就关掉
    historyPreview.value = null

    // 面板开着时跟着换到新笔记的历史版本
    if (historyOpen.value) getHistory()
  }

  // 切到别的笔记（或新建）之前，把编辑区里还没保存的改动先存掉
  function saveBeforeSwitch() {
    const value = content.value

    // 没改动、或只剩空白，就跟 save() 里「空内容不存」的规则一样跳过
    if (value === savedContent.value || !value.trim()) return

    const noteId = currentNoteId.value
    const baseId = currentWikilogId.value

    // 不能直接调 save()：它的回调会把 currentNoteId / savedContent 写回成这条笔记，
    // 可那时编辑区已经换到下一条了。参数在这里定死，发请求后立刻切走是安全的。
    api.save({ noteId, content: value, baseId, hasChanges: true })
      .then((res) => {
        if (res.code !== 200 || !res.data) return

        // 切走前的保存也可能撞上别处写的新版本：只记标记、提示一声，不在这里开历史面板
        if (res.data.conflict) {
          conflictWikilogIds.value.push(Number(res.data.conflict_wikilog_id))
          toast('产生冲突日志')
        }

        if (noteId === -1) {
          // 新建的这条刚落到库里，本地列表里还没有它，重新拉一遍才看得见
          list.reload()
        } else {
          // 只把这条的预览换成刚存的内容，不走整表重拉：别把正在往下翻的列表弹回顶部
          list.setItemContent(noteId, value)
          list.setItemWikilogId(noteId, res.data.id)
        }
      })
      .catch(() => {
        // 切走前的保存失败就安静放弃，不打断正在进行的切换
      })
  }

  // 有没有冲突由后端判断：带上手里那一版的 id（base_id），
  // 后端发现库里有更新的版本会返回 conflict，前端再决定怎么处理。
  // 本地没改动时 has_changes=0，后端不写库，只把库里最新那版带回来。
  function save() {
    // 上一次还没回来，返回同一个 promise，调用方可以等它结束
    if (inflight) return inflight

    const noteId = currentNoteId.value
    const hasChanges = saveAble.value

    // 新建的空笔记没有要存的，也不用去后端探测
    if (noteId === -1 && !hasChanges) return Promise.resolve()

    saving.value = true

    inflight = (async () => {
      try {
        const res = await api.save({
          noteId,
          content: content.value,
          baseId: currentWikilogId.value,
          hasChanges,
        })

        if (res.code !== 200 || !res.data) return

        // 本地没改动：有更新就把库里那版换进编辑区，否则什么也不做
        if (!hasChanges) {
          if (res.data.conflict) {
            content.value = res.data.content
            savedContent.value = res.data.content
            currentWikilogId.value = Number(res.data.id)
            list.setItemContent(res.data.note_id, res.data.content)
            list.setItemWikilogId(res.data.note_id, res.data.id)
          }
          return
        }

        currentNoteId.value = res.data.note_id
        currentWikilogId.value = Number(res.data.id)
        list.setItemContent(res.data.note_id, res.data.content)
        list.setItemWikilogId(res.data.note_id, res.data.id)
        list.reload()
        saveAble.value = false
        savedContent.value = content.value

        if (res.data.conflict) {
          // 后端已经存下了本地这版；把别处写的那版在历史里标出来，让人自己挑
          conflictWikilogIds.value.push(Number(res.data.conflict_wikilog_id))
          historyOpen.value = true
          getHistory()
          toast('产生冲突日志')
        } else if (historyOpen.value) {
          // 刚存下的这版也要出现在历史里
          getHistory()
        }
      } catch (err) {
        // 请求失败也要解锁，不能一直卡在 saving
      } finally {
        saving.value = false
        inflight = null
      }
    })()

    return inflight
  }

  // 转存为新笔记：把当前内容当成一条新笔记存一份，存完编辑区停在新笔记上（原笔记不动）
  function saveAsNew() {
    // 空内容转存只会多出一条空笔记，和「不允许保存空内容」保持一致
    if (!content.value.trim()) return

    // 转存是原样复制，跟「有没有改过」无关，所以得自己把 saveAble 那道闸打开，
    // 否则刚打开一条笔记就转存会静默什么都不发生
    saveAble.value = true

    // 后端建的是裸行，置顶/加星都不会跟过去；本地这两个状态跟着清掉
    currentIsPinned.value = false
    currentIsStarred.value = false

    currentNoteId.value = -1
    currentWikilogId.value = -1

    save()
  }

  async function runOp(action) {
    const noteId = currentNoteId.value

    try {
      const res = await api.op(noteId, action)
      if (res.code !== 200) return

      if (action === 'pin' || action === 'unpin') {
        currentIsPinned.value = action === 'pin'
        list.reload()
        toast(action === 'pin' ? '已置顶' : '已取消置顶')
        return
      }

      const starred = action === 'star' ? 1 : 0
      currentIsStarred.value = starred === 1
      // 加星不改排序，就地改这一条，别把已经滚出来的几页冲掉
      list.setItemStar(noteId, starred)
      toast(starred ? '已加星' : '已取消加星')
    } catch (err) {
      // 操作失败保持原状态
    }
  }

  function pin() {
    return runOp('pin')
  }

  function unpin() {
    return runOp('unpin')
  }

  function star() {
    return runOp('star')
  }

  function unstar() {
    return runOp('unstar')
  }

  async function getHistory() {
    // 还没存过的新笔记没有历史版本
    if (currentNoteId.value === -1) {
      history.value = []
      historyLoading.value = false
      return
    }

    const noteId = currentNoteId.value
    const mySeq = ++historySeq
    historyLoading.value = true

    try {
      const res = await api.history(noteId)
      if (mySeq !== historySeq) return

      if (res.code === 200) {
        history.value = res.data || []
      }
    } catch (err) {
      // 请求失败就保留上一次的结果，面板里至少还有内容
    } finally {
      if (mySeq === historySeq) historyLoading.value = false
    }
  }

  // 展开/收起 textarea 右侧的历史版本面板
  function toggleHistory() {
    // 新建但还没保存的笔记没有 id，也就没有历史；按钮是置灰的，这里再挡一道
    if (currentNoteId.value === -1) return

    historyOpen.value = !historyOpen.value

    if (historyOpen.value) {
      getHistory()
    }
  }

  function closeHistory() {
    historyOpen.value = false
  }

  // 点某个历史版本：只弹窗看内容，不碰编辑区
  function previewHistory(item) {
    historyPreview.value = item
    copied.value = false
  }

  function closeHistoryPreview() {
    historyPreview.value = null
  }

  // 把弹窗里这一版的内容写进剪贴板
  function copyHistory() {
    if (!historyPreview.value) return

    writeClipboard(historyPreview.value.content)

    // 按钮上闪一下「已复制」——这页没有 layer.msg 可用了
    copied.value = true
    setTimeout(() => {
      copied.value = false
    }, 1500)
  }

  return {
    currentNoteId,
    currentWikilogId,
    content,
    savedContent,
    saveAble,
    currentIsPinned,
    currentIsStarred,
    saving,
    history,
    historyLoading,
    historyOpen,
    conflictWikilogIds,
    historyPreview,
    copied,
    markDirty,
    setContent,
    create,
    adopt,
    resetCurrent,
    changeCurrent,
    save,
    saveAsNew,
    pin,
    unpin,
    star,
    unstar,
    getHistory,
    toggleHistory,
    closeHistory,
    previewHistory,
    closeHistoryPreview,
    copyHistory,
  }
}
