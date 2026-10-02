/**
 * 静态数据。
 *
 * covers 是封面配色：歌是从 /music/list 拿的（vb_file 里 uri 以 .mp3 结尾的条目，随机 30 首），
 * 库里没有封面图，就用这一组渐变按顺序轮流当封面。
 *
 * rank 是「我最常听」，两个 tab 各写死 30 首，内容互不重复：
 *   week —— 近7日，取库里 id 最小的 30 首
 *   all  —— 所有时间，往后接着取 30 首
 * id 和 url 都是真的，所以点得动、能播；n 是次数，编的（播放次数前端拿不到），
 * 只为了让榜看着像榜，all 的数比 week 大一号，毕竟累积得更久。
 * 歌词没带，播放页会显示「暂无歌词」。
 *
 * 写这个文件的命令（要重新生成就再跑一次，改 LIMIT/OFFSET 决定取哪 30 首）：
 *   mysql -h <host> -P <port> -u <user> -p<pwd> <db> --default-character-set=utf8 -N -B -e "SELECT ..."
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
  ],

  rank: {
    week: [
      { id: '384', n: 137, title: '真爱在呼唤', artist: '野地百合', album: '心的归回', url: 'https://r3.class4ever.com/song/1.mp3' },
      { id: '385', n: 129, title: '创造的大能', artist: '野地百合', album: '心的归回', url: 'https://r3.class4ever.com/song/2.mp3' },
      { id: '386', n: 121, title: '選ばれたもの', artist: 'City Harvest Church', album: '奇跡', url: 'https://r3.class4ever.com/song/3.mp3' },
      { id: '387', n: 118, title: '十一奉献', artist: '顾明明', album: '荒漠甘泉乐侣-365日天天敬拜赞美CD7', url: 'https://r3.class4ever.com/song/4.mp3' },
      { id: '388', n: 112, title: '不再孤独', artist: '姜彬&盼盼', album: '专心仰望你', url: 'https://r3.class4ever.com/song/5.mp3' },
      { id: '389', n: 104, title: '一起奔跑', artist: '新心音乐', album: '牵我的手', url: 'https://r3.class4ever.com/song/6.mp3' },
      { id: '390', n: 99, title: '属灵的争战', artist: '常用诗歌本', album: '赞美诗歌1218首（801-1000）', url: 'https://r3.class4ever.com/song/7.mp3' },
      { id: '391', n: 93, title: '你爱不变', artist: '约书亚乐团', album: '亚洲为耶稣', url: 'https://r3.class4ever.com/song/8.mp3' },
      { id: '392', n: 90, title: '悔改', artist: '华人创作', album: '生命的奇迹', url: 'https://r3.class4ever.com/song/9.mp3' },
      { id: '393', n: 85, title: '没有错过的花季（伴奏）', artist: '约瑟诗歌', album: '你是窑匠我是泥（伴奏）', url: 'https://r3.class4ever.com/song/10.mp3' },
      { id: '394', n: 81, title: '兴起为耶稣', artist: '顾明明', album: '古今圣诗漫谈', url: 'https://r3.class4ever.com/song/11.mp3' },
      { id: '395', n: 76, title: '野地的花', artist: '儿童诗歌', album: '天父世界', url: 'https://r3.class4ever.com/song/12.mp3' },
      { id: '396', n: 72, title: '赞我天父', artist: '古典传统圣乐', album: '新编赞美诗（选）', url: 'https://r3.class4ever.com/song/13.mp3' },
      { id: '397', n: 68, title: '就是你', artist: '约书亚乐团', album: '抓住永恒', url: 'https://r3.class4ever.com/song/14.mp3' },
      { id: '398', n: 63, title: '向高处行', artist: '史茵茵', album: '送给阿嬷的歌', url: 'https://r3.class4ever.com/song/15.mp3' },
      { id: '399', n: 61, title: '大能勇士', artist: '常用诗歌本', album: '赞美诗歌1218首（601-800）', url: 'https://r3.class4ever.com/song/16.mp3' },
      { id: '400', n: 57, title: '颂赞受膏的基督', artist: '常用诗歌本', album: '圣徒诗歌（第101-200首）', url: 'https://r3.class4ever.com/song/17.mp3' },
      { id: '401', n: 54, title: '溪水旁', artist: '颂恩旋律', album: '诗中之诗', url: 'https://r3.class4ever.com/song/18.mp3' },
      { id: '402', n: 50, title: 'Track22', artist: '儿童诗歌', album: '儿童诗歌（未知）', url: 'https://r3.class4ever.com/song/19.mp3' },
      { id: '403', n: 47, title: '求主给我一颗心', artist: '迦南诗歌', album: '迦南诗选2（76-100）', url: 'https://r3.class4ever.com/song/20.mp3' },
      { id: '404', n: 43, title: '难以形容', artist: 'Crescendo音乐事工', album: '宝座前的敬拜', url: 'https://r3.class4ever.com/song/21.mp3' },
      { id: '405', n: 39, title: '与主结伴行', artist: '常用诗歌本', album: '赞美诗歌1218首（601-800）', url: 'https://r3.class4ever.com/song/22.mp3' },
      { id: '406', n: 36, title: '你同在降临（伴奏）', artist: '天匙敬拜', album: '合一祷告', url: 'https://r3.class4ever.com/song/23.mp3' },
      { id: '407', n: 32, title: 'Blessed Is the Man', artist: 'Eden\'s Bridge', album: 'Celtic Psalms', url: 'https://r3.class4ever.com/song/24.mp3' },
      { id: '408', n: 28, title: '求主扶助', artist: '常用诗歌本', album: '新编赞美诗442首（短歌）', url: 'https://r3.class4ever.com/song/25.mp3' },
      { id: '409', n: 24, title: '马槽歌', artist: '儿童诗歌', album: '佳音（童声圣诞歌曲）', url: 'https://r3.class4ever.com/song/26.mp3' },
      { id: '410', n: 21, title: '0243不要问我', artist: '迦南诗歌', album: '迦南诗选（0201-0300）', url: 'https://r3.class4ever.com/song/27.mp3' },
      { id: '411', n: 17, title: '在花园里', artist: '古典传统圣乐', album: '经典音乐河传统圣乐（四）', url: 'https://r3.class4ever.com/song/28.mp3' },
      { id: '412', n: 13, title: '天国荣耀', artist: '华人创作', album: '100中的一只羊原创诗歌', url: 'https://r3.class4ever.com/song/29.mp3' },
      { id: '413', n: 9, title: 'Johannes Passion CD1_06', artist: '巴赫', album: '约翰受难曲（巴赫）CD 1', url: 'https://r3.class4ever.com/song/30.mp3' }
    ],

    all: [
      { id: '414', n: 486, title: 'Go Down Moses', artist: '儿童诗歌', album: '110 Bible Songs For Kids', url: 'https://r3.class4ever.com/song/31.mp3' },
      { id: '415', n: 452, title: '耶和华本为大', artist: '纯音乐', album: '轻弹静想1 - 萨克斯颂赞', url: 'https://r3.class4ever.com/song/32.mp3' },
      { id: '416', n: 431, title: '1703禧年禧年恩惠的禧年', artist: '迦南诗歌', album: '迦南诗选（1701-1800）', url: 'https://r3.class4ever.com/song/33.mp3' },
      { id: '417', n: 407, title: '是否劳倦歌', artist: '常用诗歌本', album: '新编赞美诗442首（301-400）', url: 'https://r3.class4ever.com/song/34.mp3' },
      { id: '418', n: 388, title: 'Elohei Yishei (God of My Salvation)', artist: '以色列', album: 'Show Me Your Glory', url: 'https://r3.class4ever.com/song/35.mp3' },
      { id: '419', n: 364, title: '第0390首', artist: '迦南诗歌', album: '迦南佳音（二）', url: 'https://r3.class4ever.com/song/36.mp3' },
      { id: '420', n: 341, title: '3月26日 我父的家', artist: '主爱协会', album: '珍惜今天（三月份）', url: 'https://r3.class4ever.com/song/37.mp3' },
      { id: '421', n: 322, title: '圣哉！圣哉！圣哉！', artist: '顾明明', album: '古今圣诗漫谈', url: 'https://r3.class4ever.com/song/38.mp3' },
      { id: '422', n: 305, title: '我献上生命给你', artist: 'trinity-worship', album: '直到列国万民看见主', url: 'https://r3.class4ever.com/song/39.mp3' },
      { id: '423', n: 288, title: 'When God Made You', artist: '纯音乐', album: 'How You Live', url: 'https://r3.class4ever.com/song/40.mp3' },
      { id: '424', n: 271, title: '美好的创造', artist: '纯音乐', album: '帐幕时间（三）', url: 'https://r3.class4ever.com/song/41.mp3' },
      { id: '425', n: 256, title: '激斗日记', artist: '611灵粮堂', album: '阿爸 我真爱祢！', url: 'https://r3.class4ever.com/song/42.mp3' },
      { id: '426', n: 243, title: '主为寻浪子', artist: '常用诗歌本', album: '赞美诗歌1218首（601-800）', url: 'https://r3.class4ever.com/song/43.mp3' },
      { id: '427', n: 229, title: '当风暴袭来', artist: '华人创作', album: '天路诗歌（四）', url: 'https://r3.class4ever.com/song/44.mp3' },
      { id: '428', n: 214, title: '谢谢，你耶稣', artist: '儿童诗歌', album: '儿童天地诗歌集（2）', url: 'https://r3.class4ever.com/song/45.mp3' },
      { id: '429', n: 203, title: '黄昏之刻', artist: '古典传统圣乐', album: '葛利果圣乐', url: 'https://r3.class4ever.com/song/46.mp3' },
      { id: '430', n: 191, title: 'たたえよ', artist: 'City Harvest Church', album: '奇跡', url: 'https://r3.class4ever.com/song/47.mp3' },
      { id: '431', n: 180, title: '等待爱', artist: '颂赞创作诗歌', album: '复兴', url: 'https://r3.class4ever.com/song/48.mp3' },
      { id: '432', n: 168, title: '以利沙代', artist: '常用诗歌本', album: '圣徒诗歌（第401-500首）', url: 'https://r3.class4ever.com/song/49.mp3' },
      { id: '433', n: 157, title: '第131首-我们当深深考察自己（哀3：40-41）', artist: '经文诗歌', album: '经文诗歌 - 旧约', url: 'https://r3.class4ever.com/song/50.mp3' },
      { id: '434', n: 149, title: '欢欣喜乐事奉主', artist: '和风音乐', album: '风中传爱（四）', url: 'https://r3.class4ever.com/song/51.mp3' },
      { id: '435', n: 138, title: 'The Lord\'s Prayer', artist: 'Bill & Gloria Gaither', album: '葛培理感恩音乐会（二）', url: 'https://r3.class4ever.com/song/52.mp3' },
      { id: '436', n: 127, title: '不可能的事', artist: 'e麦合唱团', album: '我的春天', url: 'https://r3.class4ever.com/song/53.mp3' },
      { id: '437', n: 118, title: '扶持我', artist: '万国敬拜与赞美', album: '当以感谢进入祂的门', url: 'https://r3.class4ever.com/song/54.mp3' },
      { id: '438', n: 109, title: '敬畏你的荣耀', artist: '新心音乐', album: '敬畏你的荣耀', url: 'https://r3.class4ever.com/song/55.mp3' },
      { id: '439', n: 98, title: '擦干眼泪吧', artist: '有情天音乐', album: '不怕', url: 'https://r3.class4ever.com/song/56.mp3' },
      { id: '440', n: 87, title: '父爱何等深厚', artist: '常用诗歌本', album: '赞美诗歌1218首（1-200）', url: 'https://r3.class4ever.com/song/57.mp3' },
      { id: '441', n: 76, title: '论信心', artist: '池敬安', album: '圣约之歌（二）', url: 'https://r3.class4ever.com/song/58.mp3' },
      { id: '442', n: 65, title: 'Jesus Loves Me', artist: 'WOW', album: 'WOW Hits 2016 (Deluxe Edition)', url: 'https://r3.class4ever.com/song/59.mp3' },
      { id: '443', n: 54, title: 'Steel on Steel', artist: 'Gaither Vocal Band', album: 'I DO Believe', url: 'https://r3.class4ever.com/song/60.mp3' }
    ]
  }
}
