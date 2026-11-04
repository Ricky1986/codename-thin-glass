<script setup>
defineProps({
  modelValue: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['update:modelValue', 'search', 'clear'])

function onInput(event) {
  emit('update:modelValue', event.target.value)
  emit('search')
}
</script>

<template>
  <div class="list-search">
    <input type="text" :value="modelValue" placeholder="搜索笔记" @input="onInput">

    <!-- 有词时才出现的清除按钮：清空关键词，回到全部笔记 -->
    <button v-if="modelValue" type="button" class="search-clear" title="退出搜索" @click="emit('clear')">×</button>
  </div>
</template>

<style scoped>
/* 搜索框：在列表面板外面，不随条目滚动 */
.list-search {
  position: relative;
  flex-shrink: 0;
}

.list-search input {
  width: 100%;
  height: 32px;
  /* 右边留出清除按钮的位置，文字长了也不会钻到 × 底下 */
  padding: 0 32px 0 12px;
  font-family: inherit;
  font-size: 13px;
  color: var(--text);
  background: var(--panel-2);
  border: 1px solid var(--border);
  border-radius: 8px;
  outline: none;
  transition: border-color .18s ease, box-shadow .18s ease;
}

.list-search input::placeholder {
  color: var(--faint);
}

.list-search input:hover {
  border-color: var(--border-strong);
}

.list-search input:focus {
  border-color: rgba(91, 141, 239, .55);
  box-shadow: 0 0 0 3px rgba(91, 141, 239, .14);
}

/* 清除搜索：有词才出现，点一下清空并退出搜索 */
.search-clear {
  position: absolute;
  right: 6px;
  top: 50%;
  transform: translateY(-50%);
  width: 20px;
  height: 20px;
  padding: 0;
  display: grid;
  place-items: center;
  font-family: inherit;
  font-size: 16px;
  line-height: 1;
  color: var(--faint);
  background: transparent;
  border: 0;
  border-radius: 4px;
  cursor: pointer;
  transition: color .15s ease, background .15s ease;
}

.search-clear:hover {
  color: var(--text);
  background: var(--panel-hover);
}
</style>
