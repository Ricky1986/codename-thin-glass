import { get, post } from './http'

// 笔记相关接口。响应统一是 { code, msg, data }。
export const noteApi = {
  list({ page = 1, pageSize = 20, keyword = '' } = {}) {
    return get('/note/list', {
      page,
      page_size: pageSize,
      keyword,
    })
  },

  save({ noteId, content, baseId, hasChanges }) {
    return post('/note/save', {
      note_id: noteId,
      content,
      base_id: baseId,
      has_changes: hasChanges ? 1 : 0,
    })
  },

  op(noteId, action) {
    return post('/note/op', {
      note_id: noteId,
      action,
    })
  },

  history(noteId) {
    return get('/note/history', {
      note_id: noteId,
    })
  },
}
