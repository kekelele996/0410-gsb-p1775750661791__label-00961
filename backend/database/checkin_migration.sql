-- 签到模块数据库表结构
-- 用于玩家每日签到功能

-- 玩家签到记录表
DROP TABLE IF EXISTS `player_checkin`;
CREATE TABLE `player_checkin` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `player_id` INT UNSIGNED NOT NULL COMMENT '玩家ID',
    `checkin_date` DATE NOT NULL COMMENT '签到日期',
    `consecutive_days` INT DEFAULT 1 COMMENT '连续签到天数',
    `reward_gold` INT DEFAULT 0 COMMENT '获得金币',
    `reward_exp` INT DEFAULT 0 COMMENT '获得经验',
    `reward_items_json` JSON COMMENT '获得物品(JSON)',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_player_date` (`player_id`, `checkin_date`),
    KEY `idx_player_id` (`player_id`),
    KEY `idx_checkin_date` (`checkin_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='玩家签到记录';

-- 签到奖励配置表（支持按天配置奖励）
DROP TABLE IF EXISTS `checkin_reward`;
CREATE TABLE `checkin_reward` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `day_type` VARCHAR(20) NOT NULL COMMENT '奖励类型:daily每日,consecutive连续签到',
    `day_value` INT DEFAULT 1 COMMENT '天数值（连续签到第几天或每月第几天）',
    `reward_gold` INT DEFAULT 0 COMMENT '金币奖励',
    `reward_exp` INT DEFAULT 0 COMMENT '经验奖励',
    `reward_items_json` JSON COMMENT '物品奖励(JSON)',
    `description` VARCHAR(255) DEFAULT '' COMMENT '奖励描述',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `status` TINYINT DEFAULT 1 COMMENT '状态:1启用,0禁用',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_day_type_value` (`day_type`, `day_value`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='签到奖励配置';

-- 插入默认签到奖励配置
-- 连续签到奖励（连续天数越高，奖励越好）
INSERT INTO `checkin_reward` (`day_type`, `day_value`, `reward_gold`, `reward_exp`, `reward_items_json`, `description`, `sort_order`) VALUES
-- 第1天基础奖励
('consecutive', 1, 100, 50, '[{"code":"small_hp_potion","quantity":1}]', '第1天：基础奖励', 1),
-- 第2天
('consecutive', 2, 120, 60, '[{"code":"small_hp_potion","quantity":2}]', '第2天：奖励提升', 2),
-- 第3天
('consecutive', 3, 150, 80, '[{"code":"small_hp_potion","quantity":2},{"code":"small_mp_potion","quantity":1}]', '第3天：额外药水', 3),
-- 第4天
('consecutive', 4, 180, 100, '[{"code":"small_hp_potion","quantity":3},{"code":"small_mp_potion","quantity":2}]', '第4天：更多药水', 4),
-- 第5天
('consecutive', 5, 220, 130, '[{"code":"medium_hp_potion","quantity":2},{"code":"small_mp_potion","quantity":2}]', '第5天：中瓶药水', 5),
-- 第6天
('consecutive', 6, 260, 160, '[{"code":"medium_hp_potion","quantity":3},{"code":"small_mp_potion","quantity":2}]', '第6天：丰厚奖励', 6),
-- 第7天（周奖励）
('consecutive', 7, 500, 300, '[{"code":"large_hp_potion","quantity":2},{"code":"small_mp_potion","quantity":2}]', '第7天：周奖励！', 7),
-- 第14天（半月奖励）
('consecutive', 14, 800, 500, '[{"code":"large_hp_potion","quantity":5},{"code":"small_mp_potion","quantity":5},{"code":"iron_sword","quantity":1}]', '第14天：半月大奖！', 8),
-- 第21天
('consecutive', 21, 1000, 700, '[{"code":"large_hp_potion","quantity":8},{"code":"small_mp_potion","quantity":8}]', '第21天：超级奖励', 9),
-- 第30天（月奖励）
('consecutive', 30, 2000, 1500, '[{"code":"large_hp_potion","quantity":10},{"code":"small_mp_potion","quantity":10},{"code":"leather_armor","quantity":1}]', '第30天：月度大奖！', 10);

-- 每月固定日期奖励（特殊日期）
INSERT INTO `checkin_reward` (`day_type`, `day_value`, `reward_gold`, `reward_exp`, `reward_items_json`, `description`, `sort_order`) VALUES
-- 每月1日
('daily', 1, 300, 200, '[{"code":"medium_hp_potion","quantity":3}]', '月初奖励', 101),
-- 每月15日
('daily', 15, 400, 250, '[{"code":"medium_hp_potion","quantity":5}]', '月中奖励', 102);
