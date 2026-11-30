<script setup>
import { pad2 } from '../utils/format'

defineProps({
  active: Boolean,
})

// 全站热门：从设置页「媒体」标签搬过来的那张静态卡。
// 这 11 首只有歌名，库里没有对应的歌曲条目，所以不挂 id ——
// 列表的点击是按 id 去找歌的，没有它点了就是没反应，也不会报错。
const HOT = [
  '你的爱不离不弃',
  '如鹰展翅上腾',
  '一粒麦子',
  '恩典的记号',
  '只愿得着你',
  '活出爱',
  '抬起我的头',
  '陪我走过春夏秋冬',
  '十字架的传达者',
  '亲眼看见你',
  '我愿为你去',
]
</script>

<template>
  <section class="view" :class="{ active }">
    <header class="hd">
      <div class="hd-title">音频</div>
    </header>

    <div class="hd-sub">
      <span>全站热门 <em>{{ HOT.length }} 首</em></span>
    </div>

    <div class="song-list">
      <div v-for="(title, i) in HOT" :key="title" class="song">
        <div class="song-idx" :data-n="pad2(i + 1)">{{ pad2(i + 1) }}</div>
        <div class="song-main">
          <div class="song-title">{{ title }}</div>
        </div>
      </div>
    </div>
  </section>
</template>
