-- 题库：一张表。题目就「题目」和「答案」两部分，都是字符串，没有题型/选项/解析那些。
--
-- 执行（库、账号密码见 nas-php/.env，别把它提交上来）：
--   mysql -h <DB_HOST> -P <DB_PORT> -u <DB_USER> -p <DB_NAME> < sql/question_bank.sql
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

CREATE TABLE IF NOT EXISTS `vb_question` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL COMMENT '归属用户，取 vb_access_token.user_id',
  `question` text NOT NULL COMMENT '题目',
  `answer` text NOT NULL COMMENT '答案',
  `created_time` bigint NOT NULL DEFAULT 0 COMMENT '创建时间，毫秒时间戳',
  `updated_time` bigint NOT NULL DEFAULT 0 COMMENT '更新时间，毫秒时间戳',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COMMENT = '题目';
