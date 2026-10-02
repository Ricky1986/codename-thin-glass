-- 题库：vb_tiku_module(模块) + vb_tiku(题目)。
-- 题目就「题目」和「答案」两部分，都是字符串，没有题型/选项/解析那些。
--
-- 执行（库、账号密码见 nas-php/.env，别把它提交上来）：
--   mysql -h <DB_HOST> -P <DB_PORT> -u <DB_USER> -p <DB_NAME> < sql/tiku.sql
--
-- 之前那版还带 vb_question_bank(分类) 和一堆题型字段，已经砍掉了。要是你已经跑过旧版，
-- 先把旧表清掉再跑本文件 —— 里面不可能有数据，那时候还没有任何写入路径：
--   DROP TABLE IF EXISTS `vb_question_bank`;
--   DROP TABLE IF EXISTS `vb_question`;
--
-- 约定跟库里现有表对齐：
--   * 表前缀 vb_；
--   * 时间戳存毫秒（PHP 侧 intval(microtime(1) * 1000)），vb_note.created_time 就是这个单位，
--     一个库里别混两种时间单位；
--   * 字符集 utf8mb4，题目里可能带 emoji 或生僻字，utf8(3 字节) 存不下。

-- 模块。每道题归属一个模块，模块按人分开。
CREATE TABLE IF NOT EXISTS `vb_tiku_module` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL COMMENT '归属用户，取 vb_access_token.user_id',
  `name` varchar(50) NOT NULL COMMENT '模块名',
  `created_time` bigint NOT NULL DEFAULT 0 COMMENT '创建时间，毫秒时间戳',
  `updated_time` bigint NOT NULL DEFAULT 0 COMMENT '更新时间，毫秒时间戳',
  PRIMARY KEY (`id`),
  -- 同一个人底下不允许重名。代码里加模块前会先查一次给出人话的提示，
  -- 但那里查完到插入之间有窗口，唯一键才是真正兜底的那道
  UNIQUE KEY `uk_user_name` (`user_id`, `name`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COMMENT = '题库模块';

CREATE TABLE IF NOT EXISTS `vb_tiku` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL COMMENT '归属用户，取 vb_access_token.user_id',
  `question` text NOT NULL COMMENT '题目',
  `answer` text NOT NULL COMMENT '答案',
  `created_time` bigint NOT NULL DEFAULT 0 COMMENT '创建时间，毫秒时间戳',
  `updated_time` bigint NOT NULL DEFAULT 0 COMMENT '更新时间，毫秒时间戳',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COMMENT = '题目';

-- 题目挂到模块上。
--
-- 加字段之前建的题会落到 module_id = 0，也就是「不属于任何模块」：
-- 这些题在「全部模块」下照常看得到、翻得到，只是选某个具体模块时不会出现。
-- 要清理的话自己 UPDATE 一遍再挂到模块上，没做自动归拢——归到哪个模块只有你知道。
--
-- 这行不是幂等的（MySQL 没有 ADD COLUMN IF NOT EXISTS），重复执行会报
-- 1060 Duplicate column name，看到这个说明已经加过了，忽略即可。
ALTER TABLE `vb_tiku`
  ADD COLUMN `module_id` int unsigned NOT NULL DEFAULT 0 COMMENT '所属模块，取 vb_tiku_module.id；0 = 未分类' AFTER `user_id`,
  ADD KEY `idx_module` (`module_id`);
