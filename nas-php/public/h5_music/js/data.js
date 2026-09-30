/**
 * 演示数据。
 *
 * 音频用的是 SoundHelix 的公开示例曲（https://www.soundhelix.com/audio-examples），
 * 免费可播、可直接外链，拿来把播放器跑通足够了。
 * 换成真实歌曲只需要改 songs 里的 url，其它字段照抄。
 *
 * 曲名/歌手是编的演示文案，别当成真实的音乐人信息。
 */
window.MUSIC_DATA = (function () {

  // 封面没有图片资源，用渐变顶上；按歌曲顺序轮流取
  var covers = [
    'linear-gradient(135deg, #ff5f6d, #7a1f3d)',
    'linear-gradient(135deg, #4776e6, #1b2a63)',
    'linear-gradient(135deg, #f7971e, #6b3a0c)',
    'linear-gradient(135deg, #11998e, #0b3d38)',
    'linear-gradient(135deg, #8e2de2, #3a1063)',
    'linear-gradient(135deg, #ff6b6b, #6a1f38)',
    'linear-gradient(135deg, #2193b0, #11324a)',
    'linear-gradient(135deg, #c94b4b, #4b134f)'
  ]

  var base = 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-'

  function song(id, title, artist, album, n) {
    return {
      id: id,
      title: title,
      artist: artist,
      album: album,
      url: base + n + '.mp3'
    }
  }

  var songs = [
    song('s1', '夜的序曲', '夜航乐队', '城市夜行', 1),
    song('s2', '雨后的城市', '林间电台', '城市夜行', 2),
    song('s3', '慢速列车', 'Kite', '沿途', 3),
    song('s4', '北纬三十度', '青山与海', '沿途', 4),
    song('s5', '城市之光', '夜航乐队', '城市夜行', 5),
    song('s6', '海边的信号塔', '林间电台', '潮汐', 6),
    song('s7', '无人车站', 'Kite', '沿途', 7),
    song('s8', '夏日回声', '青山与海', '潮汐', 8),
    song('s9', '午夜广播', '夜航乐队', '城市夜行', 9),
    song('s10', '空房间', 'Kite', '沿途', 10),
    song('s11', '雾中行船', '林间电台', '潮汐', 11),
    song('s12', '归途', '青山与海', '潮汐', 12)
  ]

  // 歌词只给前两首配上，用来演示滚动效果；这两首本来是纯音乐，时间轴是编的。
  // 其余歌曲留空，播放页会显示「纯音乐，请欣赏」。
  var lyrics = {
    s1: [
      '[00:00.00]夜的序曲',
      '[00:12.00]城市把灯一盏盏点亮',
      '[00:24.00]风从高架桥上穿过去',
      '[00:36.00]带走白天最后一点声音',
      '[00:50.00]我在窗前站了很久',
      '[01:04.00]直到路灯开始变得模糊',
      '[01:18.00]夜是慢慢铺开的',
      '[01:32.00]像一首没有歌词的歌',
      '[01:50.00]整座城市都在轻轻地呼吸',
      '[02:10.00]而我刚好醒着'
    ].join('\n'),

    s2: [
      '[00:00.00]雨后的城市',
      '[00:14.00]雨停的时候没有人说话',
      '[00:28.00]水洼里倒着一整条街',
      '[00:42.00]路灯碎成好几瓣',
      '[00:58.00]空气里有潮湿的泥土味',
      '[01:14.00]屋檐还在往下滴水',
      '[01:30.00]一下，又一下',
      '[01:48.00]好像谁在数着什么',
      '[02:06.00]天亮之前，城市干净得像新的'
    ].join('\n')
  }

  songs.forEach(function (s) {
    if (lyrics[s.id]) s.lrc = lyrics[s.id]
  })

  var playlists = [
    {
      id: 'p1',
      name: '深夜 emo 电台',
      desc: '凌晨一点以后听的那些歌，适合一个人待着的时候。',
      cover: 0,
      songIds: ['s1', 's9', 's10', 's6', 's11']
    },
    {
      id: 'p2',
      name: '通勤路上',
      desc: '地铁、公交、红绿灯，和一段不长不短的路。',
      cover: 1,
      songIds: ['s2', 's3', 's5', 's12']
    },
    {
      id: 'p3',
      name: '专注工作',
      desc: '没有人声，不抢注意力，适合一直循环。',
      cover: 3,
      songIds: ['s4', 's7', 's8', 's11', 's6', 's10']
    },
    {
      id: 'p4',
      name: '周末清晨',
      desc: '拉开窗帘，先把音乐打开。',
      cover: 2,
      songIds: ['s8', 's12', 's2', 's5']
    }
  ]

  return {
    covers: covers,
    songs: songs,
    playlists: playlists
  }
})()
