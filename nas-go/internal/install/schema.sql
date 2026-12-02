-- 首次安装时由 install.html 调用的建表脚本。
--
-- 表名和列名与 nas-go 实际查询保持一致，统一 utf8mb4 / InnoDB。
-- 所有语句都是 CREATE TABLE IF NOT EXISTS，安装中途失败可以直接重试。
-- 注释里不要出现英文分号，安装器按行去注释后以分号拆分语句。

CREATE TABLE IF NOT EXISTS `vb_user` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(63) DEFAULT NULL COMMENT '用户名，唯一；没设过是 NULL',
  `password` varchar(255) DEFAULT NULL COMMENT '旧版密码哈希，nas-go 不再使用',
  `salt` varchar(32) DEFAULT NULL COMMENT '旧版密码盐，nas-go 不再使用',
  `mobile` varchar(20) DEFAULT NULL COMMENT '手机号，登录用',
  `email` varchar(255) DEFAULT NULL COMMENT '安全邮箱',
  `display_name` varchar(255) NOT NULL DEFAULT '' COMMENT '显示名',
  `avatar` varchar(255) DEFAULT NULL COMMENT 'public/avatar 下的文件名',
  `sign` varchar(255) NOT NULL DEFAULT '' COMMENT '签名',
  `dist_id` int unsigned NOT NULL DEFAULT 0 COMMENT '地区 id，遗留字段',
  `sex` tinyint unsigned NOT NULL DEFAULT 0 COMMENT '0 未填 / 1 男 / 2 女',
  `birthday` date DEFAULT NULL COMMENT '生日，没填是 NULL',
  `age_is_public` tinyint unsigned NOT NULL DEFAULT 0 COMMENT '0 不公开 / 1 公开年龄',
  `create_at` int unsigned NOT NULL DEFAULT 0 COMMENT '注册时间，unix 秒',
  `profile_jobs` longtext COMMENT '工作经历 JSON',
  `profile_education` longtext COMMENT '教育经历 JSON',
  `profile_residence` longtext COMMENT '居住历史 JSON',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_mobile` (`mobile`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_create_at` (`create_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户';

CREATE TABLE IF NOT EXISTS `vb_user_access_token` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `access_token` varchar(128) NOT NULL COMMENT '登录令牌',
  `user_id` int unsigned NOT NULL,
  `update_at` bigint NOT NULL DEFAULT 0 COMMENT '签发时间，unix 秒',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_access_token` (`access_token`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='登录令牌';

CREATE TABLE IF NOT EXISTS `vb_user_sms_password` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `sms_password` varchar(16) NOT NULL DEFAULT '' COMMENT '短信验证码',
  `create_time` bigint NOT NULL DEFAULT 0 COMMENT '生成时间，unix 秒',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='短信验证码';

CREATE TABLE IF NOT EXISTS `vb_user_email_code` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `email` varchar(255) NOT NULL DEFAULT '' COMMENT '待绑定的邮箱',
  `code` varchar(16) NOT NULL DEFAULT '' COMMENT '邮箱验证码',
  `create_time` bigint NOT NULL DEFAULT 0 COMMENT '生成时间，unix 秒',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='邮箱验证码';

CREATE TABLE IF NOT EXISTS `vb_user_username_record` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(63) NOT NULL COMMENT '用过的用户名',
  `user_id` int unsigned NOT NULL,
  `create_time` bigint NOT NULL DEFAULT 0 COMMENT '第一次使用时间，unix 秒',
  `change_time` bigint NOT NULL DEFAULT 0 COMMENT '最近一次使用时间，unix 秒',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户名占用记录';

CREATE TABLE IF NOT EXISTS `vb_user_snapshot` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `snapshot` longtext NOT NULL COMMENT 'vb_user 整行的 JSON 快照',
  `create_time` bigint NOT NULL DEFAULT 0 COMMENT '创建时间，unix 秒',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='个人资料快照';

CREATE TABLE IF NOT EXISTS `vb_user_app_option` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `desktop_mobile_grid` longtext COMMENT '移动桌面网格 JSON',
  `desktop_mobile` longtext COMMENT '移动桌面站点 JSON',
  `desktop_web` longtext COMMENT '桌面图标 JSON',
  `desktop_web_recent` longtext COMMENT '最近使用的应用 JSON',
  `video_auto_next` tinyint NOT NULL DEFAULT 0 COMMENT '视频连播 0 关 / 1 开',
  `tiku_options` longtext COMMENT '题库页面偏好 JSON',
  `profile_scopes` longtext COMMENT '主页公开范围 JSON',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户页面偏好';

CREATE TABLE IF NOT EXISTS `vb_system_option` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(64) NOT NULL COMMENT '配置项名',
  `value` longtext COMMENT '配置项值',
  PRIMARY KEY (`id`),
  KEY `idx_key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='站点配置';

CREATE TABLE IF NOT EXISTS `vb_system_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `content` varchar(1000) NOT NULL DEFAULT '' COMMENT '操作说明',
  `create_time` bigint NOT NULL DEFAULT 0 COMMENT '创建时间，unix 秒',
  PRIMARY KEY (`id`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统操作日志';

CREATE TABLE IF NOT EXISTS `vb_file` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '' COMMENT '文件名，不含后缀',
  `length` bigint unsigned NOT NULL DEFAULT 0 COMMENT '字节数',
  `uri` varchar(500) NOT NULL DEFAULT '' COMMENT '文件地址',
  `is_public` tinyint unsigned NOT NULL DEFAULT 0 COMMENT '0 私有 / 1 公开',
  `create_at` int unsigned NOT NULL DEFAULT 0 COMMENT '入库时间，unix 秒',
  PRIMARY KEY (`id`),
  KEY `idx_public` (`is_public`),
  KEY `idx_create_at` (`create_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='文件';

CREATE TABLE IF NOT EXISTS `vb_file_index` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `file_id` int unsigned NOT NULL,
  `content` longtext COMMENT '文件名、标签、歌词或正文拼成的检索文本',
  PRIMARY KEY (`id`),
  KEY `idx_file` (`file_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='文件搜索索引';

CREATE TABLE IF NOT EXISTS `vb_file_metadata` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `file_id` int unsigned NOT NULL,
  `name` varchar(64) NOT NULL DEFAULT '' COMMENT '元信息名，如 author / album / lyric',
  `value` longtext COMMENT '元信息值',
  PRIMARY KEY (`id`),
  KEY `idx_file` (`file_id`),
  KEY `idx_file_name` (`file_id`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='文件元信息';

CREATE TABLE IF NOT EXISTS `vb_file_user_rel` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `file_id` int unsigned NOT NULL,
  `visit_count` int unsigned NOT NULL DEFAULT 0 COMMENT '累计播放次数',
  `last_visit_time` bigint NOT NULL DEFAULT 0 COMMENT '最近播放时间，unix 秒',
  `is_liked` tinyint unsigned NOT NULL DEFAULT 0 COMMENT '0 未喜欢 / 1 已喜欢',
  `liked_updated_time` bigint DEFAULT NULL COMMENT '点喜欢的时间，取消后为 NULL',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_file` (`user_id`, `file_id`),
  KEY `idx_file` (`file_id`),
  KEY `idx_file_liked` (`file_id`, `is_liked`),
  KEY `idx_user_liked` (`user_id`, `is_liked`, `liked_updated_time`),
  KEY `idx_user_visit` (`user_id`, `visit_count`, `last_visit_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户与文件的关系';

CREATE TABLE IF NOT EXISTS `vb_file_visit_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `file_id` int unsigned NOT NULL,
  `visit_time` bigint NOT NULL DEFAULT 0 COMMENT '播放时间，unix 秒',
  PRIMARY KEY (`id`),
  KEY `idx_user_time` (`user_id`, `visit_time`),
  KEY `idx_user_file` (`user_id`, `file_id`),
  KEY `idx_file` (`file_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='文件播放记录';

CREATE TABLE IF NOT EXISTS `vb_file_comment` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `file_id` int NOT NULL,
  `user_id` int NOT NULL DEFAULT 0,
  `author` varchar(64) NOT NULL DEFAULT '',
  `content` varchar(1000) NOT NULL,
  `create_time` bigint NOT NULL DEFAULT 0,
  `is_deleted` tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_file_comment_file` (`file_id`, `is_deleted`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='视频评论';

CREATE TABLE IF NOT EXISTS `vb_note` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `created_time` bigint NOT NULL DEFAULT 0 COMMENT '创建时间，毫秒时间戳',
  `is_pinned` tinyint NOT NULL DEFAULT 0 COMMENT '0 未置顶 / 1 置顶',
  `is_starred` tinyint NOT NULL DEFAULT 0 COMMENT '0 未收藏 / 1 收藏',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`, `is_pinned`, `created_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='笔记';

CREATE TABLE IF NOT EXISTS `vb_note_wikilog` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `note_id` int unsigned NOT NULL,
  `content` longtext COMMENT '这一版正文',
  `created_time` bigint NOT NULL DEFAULT 0 COMMENT '创建时间，毫秒时间戳',
  PRIMARY KEY (`id`),
  KEY `idx_note_time` (`note_id`, `created_time`),
  KEY `idx_note_id` (`note_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='笔记历史版本';

CREATE TABLE IF NOT EXISTS `vb_tiku_module` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL COMMENT '归属用户',
  `name` varchar(50) NOT NULL COMMENT '模块名',
  `created_time` bigint NOT NULL DEFAULT 0 COMMENT '创建时间，毫秒时间戳',
  `updated_time` bigint NOT NULL DEFAULT 0 COMMENT '更新时间，毫秒时间戳',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_name` (`user_id`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='题库模块';

CREATE TABLE IF NOT EXISTS `vb_tiku` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL COMMENT '归属用户',
  `module_id` int unsigned NOT NULL DEFAULT 0 COMMENT '所属模块，0 表示未分类',
  `question` text NOT NULL COMMENT '题目',
  `answer` text NOT NULL COMMENT '答案',
  `tag` varchar(100) DEFAULT NULL COMMENT '自定义标记',
  `created_time` bigint NOT NULL DEFAULT 0 COMMENT '创建时间，毫秒时间戳',
  `updated_time` bigint NOT NULL DEFAULT 0 COMMENT '更新时间，毫秒时间戳',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_module` (`module_id`),
  KEY `idx_user_tag` (`user_id`, `tag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='题目';

CREATE TABLE IF NOT EXISTS `vb_wiki_meta` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL DEFAULT '' COMMENT '词条名',
  `relationship` longtext COMMENT '正文里引用到的其他词条 id，JSON 数组',
  `is_deleted` tinyint NOT NULL DEFAULT 0 COMMENT '0 正常 / 1 已删除',
  `created_at` bigint NOT NULL DEFAULT 0 COMMENT '创建时间，unix 秒',
  PRIMARY KEY (`id`),
  KEY `idx_name` (`name`),
  KEY `idx_deleted` (`is_deleted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Wiki 词条';

CREATE TABLE IF NOT EXISTS `vb_wiki` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `namo_id` int unsigned NOT NULL COMMENT '所属词条',
  `content` longtext COMMENT '这一版正文',
  `created_at` bigint NOT NULL DEFAULT 0 COMMENT '创建时间，unix 秒',
  PRIMARY KEY (`id`),
  KEY `idx_namo` (`namo_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Wiki 正文版本';

CREATE TABLE IF NOT EXISTS `vb_wiki_user_visit` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `meta_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `visit_time` bigint NOT NULL DEFAULT 0 COMMENT '浏览时间，unix 秒',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`, `id`),
  KEY `idx_meta` (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Wiki 浏览记录';
