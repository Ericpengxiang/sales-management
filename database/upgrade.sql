-- 销售管理系统 - 扩展表结构

-- 管理员表
CREATE TABLE IF NOT EXISTS `admins` (
  `id`          int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`    varchar(50)  NOT NULL COMMENT '用户名',
  `password`    varchar(64)  NOT NULL COMMENT 'MD5密码',
  `real_name`   varchar(50)  DEFAULT NULL COMMENT '真实姓名',
  `last_login`  datetime     DEFAULT NULL COMMENT '最后登录时间',
  `create_time` int(11)      DEFAULT NULL,
  `update_time` int(11)      DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 默认管理员 admin/123456
INSERT IGNORE INTO `admins` (`username`, `password`, `real_name`, `create_time`, `update_time`)
VALUES ('admin', '202cb962ac59075b964b07152d234b70', '超级管理员', UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- 产品分类表
CREATE TABLE IF NOT EXISTS `categories` (
  `id`          int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        varchar(50)  NOT NULL COMMENT '分类名称',
  `sort`        int(11)      NOT NULL DEFAULT 0 COMMENT '排序',
  `create_time` int(11)      DEFAULT NULL,
  `update_time` int(11)      DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `categories` (`id`, `name`, `sort`, `create_time`, `update_time`) VALUES
(1, '电子产品', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(2, '办公用品', 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(3, '软件服务', 3, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(4, '硬件设备', 4, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(5, '其他', 5, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- 产品表
CREATE TABLE IF NOT EXISTS `products` (
  `id`          int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` int(11) UNSIGNED NOT NULL DEFAULT 0 COMMENT '分类ID',
  `name`        varchar(100) NOT NULL COMMENT '产品名称',
  `code`        varchar(50)  DEFAULT NULL COMMENT '产品编号',
  `price`       decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT '单价',
  `stock`       int(11)      NOT NULL DEFAULT 0 COMMENT '库存',
  `unit`        varchar(20)  DEFAULT '件' COMMENT '单位',
  `status`      tinyint(1)   NOT NULL DEFAULT 1 COMMENT '状态 1上架 0下架',
  `remark`      text         DEFAULT NULL COMMENT '备注',
  `create_time` int(11)      DEFAULT NULL,
  `update_time` int(11)      DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `products` (`id`, `category_id`, `name`, `code`, `price`, `stock`, `unit`, `status`, `create_time`, `update_time`) VALUES
(1, 1, '笔记本电脑 Pro', 'NB-001', 6999.00, 50, '台', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(2, 1, '无线鼠标', 'MS-001', 89.00, 200, '个', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(3, 2, '办公桌椅套装', 'FN-001', 1299.00, 30, '套', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(4, 3, 'ERP管理软件授权', 'SW-001', 9800.00, 999, '份', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(5, 4, '服务器主机', 'SV-001', 15800.00, 10, '台', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(6, 1, '显示器 27寸', 'MN-001', 1599.00, 80, '台', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(7, 2, 'A4打印纸(箱)', 'PP-001', 168.00, 500, '箱', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(8, 3, '云存储服务(年)', 'CS-001', 2400.00, 999, '份', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- 订单表
CREATE TABLE IF NOT EXISTS `orders` (
  `id`          int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_no`    varchar(30)  NOT NULL COMMENT '订单编号',
  `customer_id` int(11) UNSIGNED NOT NULL COMMENT '客户ID',
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT '订单总金额',
  `status`      tinyint(1)   NOT NULL DEFAULT 0 COMMENT '状态 0待确认 1已确认 2已发货 3已完成 4已取消',
  `remark`      text         DEFAULT NULL COMMENT '备注',
  `created_by`  int(11)      DEFAULT NULL COMMENT '创建人ID',
  `create_time` int(11)      DEFAULT NULL,
  `update_time` int(11)      DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_no` (`order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 订单明细表
CREATE TABLE IF NOT EXISTS `order_items` (
  `id`          int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id`    int(11) UNSIGNED NOT NULL COMMENT '订单ID',
  `product_id`  int(11) UNSIGNED NOT NULL COMMENT '产品ID',
  `product_name` varchar(100) NOT NULL COMMENT '产品名称(快照)',
  `price`       decimal(10,2) NOT NULL COMMENT '单价(快照)',
  `qty`         int(11)      NOT NULL DEFAULT 1 COMMENT '数量',
  `subtotal`    decimal(12,2) NOT NULL COMMENT '小计',
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 插入示例订单数据
INSERT IGNORE INTO `orders` (`id`, `order_no`, `customer_id`, `total_amount`, `status`, `remark`, `created_by`, `create_time`, `update_time`) VALUES
(1, 'ORD20260101001', 1, 8298.00, 3, '年度采购合同', 1, UNIX_TIMESTAMP()-2592000, UNIX_TIMESTAMP()-2592000),
(2, 'ORD20260115002', 2, 15800.00, 3, '服务器采购', 1, UNIX_TIMESTAMP()-1728000, UNIX_TIMESTAMP()-1728000),
(3, 'ORD20260201003', 3, 9800.00, 2, 'ERP系统授权', 1, UNIX_TIMESTAMP()-864000, UNIX_TIMESTAMP()-864000),
(4, 'ORD20260310004', 1, 3198.00, 1, '显示器批量采购', 1, UNIX_TIMESTAMP()-259200, UNIX_TIMESTAMP()-259200),
(5, 'ORD20260320005', 4, 2400.00, 0, '云存储续费', 1, UNIX_TIMESTAMP()-86400, UNIX_TIMESTAMP()-86400),
(6, 'ORD20260325006', 2, 1299.00, 1, '办公家具', 1, UNIX_TIMESTAMP()-43200, UNIX_TIMESTAMP()-43200),
(7, 'ORD20260328007', 5, 6999.00, 0, '笔记本电脑', 1, UNIX_TIMESTAMP()-7200, UNIX_TIMESTAMP()-7200),
(8, 'ORD20260330008', 3, 504.00, 0, '打印纸采购', 1, UNIX_TIMESTAMP()-3600, UNIX_TIMESTAMP()-3600);

INSERT IGNORE INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `price`, `qty`, `subtotal`) VALUES
(1, 1, 1, '笔记本电脑 Pro', 6999.00, 1, 6999.00),
(2, 1, 2, '无线鼠标', 89.00, 15, 1299.00),
(3, 2, 5, '服务器主机', 15800.00, 1, 15800.00),
(4, 3, 4, 'ERP管理软件授权', 9800.00, 1, 9800.00),
(5, 4, 6, '显示器 27寸', 1599.00, 2, 3198.00),
(6, 5, 8, '云存储服务(年)', 2400.00, 1, 2400.00),
(7, 6, 3, '办公桌椅套装', 1299.00, 1, 1299.00),
(8, 7, 1, '笔记本电脑 Pro', 6999.00, 1, 6999.00),
(9, 8, 7, 'A4打印纸(箱)', 168.00, 3, 504.00);

-- 补充客户数据
INSERT IGNORE INTO `customers` (`id`, `name`, `gender`, `phone`, `email`, `company`, `address`, `level`, `status`, `remark`, `create_time`, `update_time`) VALUES
(1, '张伟', 1, '13800138001', 'zhangwei@example.com', '北京科技有限公司', '北京市朝阳区建国路88号', 1, 1, 'VIP大客户', UNIX_TIMESTAMP()-2592000, UNIX_TIMESTAMP()),
(2, '李娜', 2, '13900139002', 'lina@example.com', '上海贸易集团', '上海市浦东新区陆家嘴金融中心', 1, 1, '长期合作伙伴', UNIX_TIMESTAMP()-1728000, UNIX_TIMESTAMP()),
(3, '王强', 1, '13700137003', 'wangqiang@example.com', '广州制造业股份公司', '广州市天河区珠江新城', 2, 1, NULL, UNIX_TIMESTAMP()-864000, UNIX_TIMESTAMP()),
(4, '赵敏', 2, '13600136004', 'zhaomin@example.com', '深圳互联网科技', '深圳市南山区科技园', 2, 1, NULL, UNIX_TIMESTAMP()-432000, UNIX_TIMESTAMP()),
(5, '陈刚', 1, '13500135005', 'chengang@example.com', '杭州电商平台', '杭州市西湖区文三路', 3, 1, NULL, UNIX_TIMESTAMP()-86400, UNIX_TIMESTAMP()),
(6, '刘洋', 1, '13400134006', 'liuyang@example.com', '成都软件开发公司', '成都市高新区天府大道', 3, 0, '暂停合作', UNIX_TIMESTAMP()-43200, UNIX_TIMESTAMP()),
(7, '杨帆', 2, '13300133007', 'yangfan@example.com', '武汉物流集团', '武汉市洪山区光谷大道', 3, 1, NULL, UNIX_TIMESTAMP()-21600, UNIX_TIMESTAMP());
