<script setup>
import { usePlayer } from '../composables/usePlayer'

defineProps({
  active: Boolean,
})

const { recentCount } = usePlayer()

// 头像由站点根目录的 /static 提供，不走打包；写成变量，Vite 才不会在
// 构建时把它当成需要解析的本地资源。
const avatar = '/static/ricky.jpg'
</script>

<template>
  <section class="view" :class="{ active }">
    <div class="mine-hd">
      <img class="avatar" :src="avatar" alt="">
      <div class="mine-meta">
        <div class="mine-name">Ricky</div>
        <div class="mine-sub">
          {{ recentCount ? `最近播放 ${recentCount} 首` : '还没有听过歌' }}
        </div>
      </div>
    </div>
  </section>
</template>
