-- 销售管理系统 V3 数据库升级
-- 新增：供应商、库存入库、退货、消息通知、销售报表支持

-- 供应商表
CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT '供应商名称',
  `contact` varchar(50) DEFAULT '' COMMENT '联系人',
  `phone` varchar(20) DEFAULT '' COMMENT '联系电话',
  `email` varchar(100) DEFAULT '' COMMENT '邮箱',
  `address` varchar(200) DEFAULT '' COMMENT '地址',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态 1启用 0禁用',
  `remark` varchar(500) DEFAULT '' COMMENT '备注',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP,
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='供应商表';

-- 库存入库记录表
CREATE TABLE IF NOT EXISTS `stock_in` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL COMMENT '产品ID',
  `product_name` varchar(100) NOT NULL COMMENT '产品名称',
  `supplier_id` int(11) DEFAULT 0 COMMENT '供应商ID',
  `supplier_name` varchar(100) DEFAULT '' COMMENT '供应商名称',
  `qty` int(11) NOT NULL COMMENT '入库数量',
  `unit_price` decimal(10,2) DEFAULT 0.00 COMMENT '入库单价',
  `total_price` decimal(10,2) DEFAULT 0.00 COMMENT '入库总价',
  `batch_no` varchar(50) DEFAULT '' COMMENT '批次号',
  `remark` varchar(500) DEFAULT '' COMMENT '备注',
  `operator` varchar(50) DEFAULT '' COMMENT '操作人',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='库存入库记录';

-- 退货申请表
CREATE TABLE IF NOT EXISTS `returns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL COMMENT '订单ID',
  `order_no` varchar(50) NOT NULL COMMENT '订单编号',
  `salesperson_id` int(11) NOT NULL COMMENT '销售员ID',
  `salesperson_name` varchar(50) DEFAULT '' COMMENT '销售员姓名',
  `customer_id` int(11) NOT NULL COMMENT '客户ID',
  `customer_name` varchar(100) DEFAULT '' COMMENT '客户名称',
  `return_amount` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT '退货金额',
  `reason` varchar(500) NOT NULL COMMENT '退货原因',
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '状态 0待审核 1已批准 2已拒绝',
  `admin_remark` varchar(500) DEFAULT '' COMMENT '管理员备注',
  `apply_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '申请时间',
  `review_time` datetime DEFAULT NULL COMMENT '审核时间',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP,
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='退货申请表';

-- 消息通知表
CREATE TABLE IF NOT EXISTS `notices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL COMMENT '标题',
  `content` text NOT NULL COMMENT '内容',
  `type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '类型 1公告 2通知 3警告',
  `target` tinyint(1) NOT NULL DEFAULT 0 COMMENT '目标 0全体 1指定销售员',
  `target_id` int(11) DEFAULT 0 COMMENT '目标销售员ID（target=1时有效）',
  `is_read` tinyint(1) NOT NULL DEFAULT 0 COMMENT '是否已读（针对指定人）',
  `admin_id` int(11) DEFAULT 1 COMMENT '发布人ID',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='消息通知表';

-- 为产品表添加供应商字段（如不存在）
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `supplier_id` int(11) DEFAULT 0 COMMENT '供应商ID';
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `cost_price` decimal(10,2) DEFAULT 0.00 COMMENT '成本价';
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `unit` varchar(20) DEFAULT '件' COMMENT '单位';

-- 为订单表添加销售员字段（如不存在）
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `salesperson_id` int(11) DEFAULT 0 COMMENT '销售员ID';
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `salesperson_name` varchar(50) DEFAULT '' COMMENT '销售员姓名';

-- 插入供应商测试数据
INSERT INTO `suppliers` (`name`, `contact`, `phone`, `email`, `address`, `remark`) VALUES
('北京优品科技有限公司', '张经理', '010-88886666', 'zhang@youpin.com', '北京市朝阳区建国路88号', '长期合作供应商，信誉良好'),
('上海华联贸易有限公司', '李总', '021-66668888', 'li@hualian.com', '上海市浦东新区陆家嘴金融中心', '主要提供电子类产品'),
('广州南方物资集团', '王主任', '020-77779999', 'wang@nanfang.com', '广州市天河区珠江新城', '华南地区最大供应商'),
('深圳创新电子科技', '陈总监', '0755-33334444', 'chen@chuangxin.com', '深圳市南山区科技园', '专注电子产品供应'),
('杭州阿里供应链', '赵经理', '0571-55556666', 'zhao@ali-supply.com', '杭州市余杭区文一西路969号', '电商平台合作供应商');

-- 插入消息通知测试数据
INSERT INTO `notices` (`title`, `content`, `type`, `target`) VALUES
('Q1销售目标达成通知', '各位销售员，Q1季度销售目标已全面达成，总销售额突破100万元，感谢大家的努力！管理层将在本月底发放季度奖金。', 1, 0),
('新产品上线通知', '公司新引进"智能家居系列"产品，共8款新品，请各销售员及时了解产品特性，更新销售话术。详细资料已上传至系统。', 2, 0),
('库存预警提醒', '当前有3款产品库存低于安全库存线，请相关销售员注意控制订单量，避免超卖。具体产品请查看库存管理页面。', 3, 0),
('销售培训通知', '本周五下午2点将举行线上销售技巧培训，主题为"大客户维护与开发"，请所有销售员准时参加。', 2, 0),
('系统升级公告', '销售管理系统将于本周六凌晨2点进行例行维护升级，预计停机2小时，请提前做好工作安排。', 1, 0);

-- 插入库存入库记录测试数据（需要产品存在后再插入，通过存储过程或应用层处理）
