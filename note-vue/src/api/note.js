import { get, post } from './http'

// 笔记相关接口。响应统一是 { code, msg, data }。
// 统一带 /api 前缀：线上由 nginx 反代到后端（并去掉 /api），
// 开发时由 vite 代理做同样的处理。
export const noteApi = {
  list({ page = 1, pageSize = 20, keyword = '' } = {}) {
    return get('/api/note/list', {
      page,
      page_size: pageSize,
      keyword,
    })
  },

  save({ noteId, content, baseId, hasChanges }) {
    return post('/api/note/save', {
      note_id: noteId,
      content,
      base_id: baseId,
      has_changes: hasChanges ? 1 : 0,
    })
  },

  op(noteId, action) {
    return post('/api/note/op', {
      note_id: noteId,
      action,
    })
  },

  history(noteId) {
    return get('/api/note/history', {
      note_id: noteId,
    })
  },
}
