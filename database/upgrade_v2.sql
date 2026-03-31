-- 销售管理系统升级V2：新增销售员角色

-- 销售员表
CREATE TABLE IF NOT EXISTS `salespersons` (
  `id`         int unsigned NOT NULL AUTO_INCREMENT,
  `name`       varchar(50)  NOT NULL DEFAULT '' COMMENT '姓名',
  `username`   varchar(50)  NOT NULL DEFAULT '' COMMENT '登录账号',
  `password`   varchar(64)  NOT NULL DEFAULT '' COMMENT 'MD5密码',
  `phone`      varchar(20)  NOT NULL DEFAULT '',
  `email`      varchar(100) NOT NULL DEFAULT '',
  `region`     varchar(100) NOT NULL DEFAULT '' COMMENT '负责区域',
  `status`     tinyint      NOT NULL DEFAULT 1 COMMENT '1启用 0禁用',
  `last_login` datetime     DEFAULT NULL,
  `created_at` datetime     DEFAULT NULL,
  `updated_at` datetime     DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 在orders表添加salesperson_id字段（如不存在）
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `salesperson_id` int DEFAULT NULL COMMENT '销售员ID';
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `review_status` tinyint NOT NULL DEFAULT 0 COMMENT '管理员审核 0待审核 1通过 2驳回';
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `review_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注';
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `reviewed_at` datetime DEFAULT NULL;

-- 插入示例销售员（密码均为123456的MD5）
INSERT IGNORE INTO `salespersons` (`id`, `name`, `username`, `password`, `phone`, `email`, `region`, `status`, `created_at`) VALUES
(1, '张明', 'zhangming', MD5('123456'), '13811001100', 'zhangming@sales.com', '华北区', 1, NOW()),
(2, '李红', 'lihong', MD5('123456'), '13922002200', 'lihong@sales.com', '华东区', 1, NOW()),
(3, '王磊', 'wanglei', MD5('123456'), '13733003300', 'wanglei@sales.com', '华南区', 1, NOW());

-- 更新已有订单关联销售员
UPDATE `orders` SET `salesperson_id` = 1, `review_status` = 1 WHERE `id` IN (1,2,3,4);
UPDATE `orders` SET `salesperson_id` = 2, `review_status` = 1 WHERE `id` IN (5,6);
UPDATE `orders` SET `salesperson_id` = 3, `review_status` = 0 WHERE `id` IN (7,8);
