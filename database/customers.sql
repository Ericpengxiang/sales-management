-- 销售管理系统 - 客户表（MySQL 5.7+ / 8.0）
CREATE TABLE IF NOT EXISTS `customers` (
  `id`          int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        varchar(50)  NOT NULL             COMMENT '客户姓名',
  `gender`      tinyint(1)   NOT NULL DEFAULT 1   COMMENT '性别 1男 2女',
  `phone`       varchar(20)  NOT NULL             COMMENT '联系电话',
  `email`       varchar(100) DEFAULT NULL         COMMENT '电子邮箱',
  `company`     varchar(100) DEFAULT NULL         COMMENT '所在公司',
  `address`     varchar(255) DEFAULT NULL         COMMENT '联系地址',
  `level`       tinyint(1)   NOT NULL DEFAULT 3   COMMENT '等级 1VIP 2高级 3普通',
  `status`      tinyint(1)   NOT NULL DEFAULT 1   COMMENT '状态 1活跃 0停用',
  `remark`      text         DEFAULT NULL         COMMENT '备注',
  `create_time` int(11)      DEFAULT NULL,
  `update_time` int(11)      DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
