/**
 * 封面配色。
 *
 * 歌是从 /music/list 拿的（vb_file 里 uri 以 .mp3 结尾的条目，随机 30 首），
 * 库里没有封面图，就用这一组渐变按顺序轮流当封面。
 */
window.MUSIC_DATA = {
  covers: [
    'linear-gradient(135deg, #ff5f6d, #7a1f3d)',
    'linear-gradient(135deg, #4776e6, #1b2a63)',
    'linear-gradient(135deg, #f7971e, #6b3a0c)',
    'linear-gradient(135deg, #11998e, #0b3d38)',
    'linear-gradient(135deg, #8e2de2, #3a1063)',
    'linear-gradient(135deg, #ff6b6b, #6a1f38)',
    'linear-gradient(135deg, #2193b0, #11324a)',
    'linear-gradient(135deg, #c94b4b, #4b134f)'
  ]
}
