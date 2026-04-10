-- WAP纯文字游戏开发平台数据库结构
-- Database: domo

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 游戏基本信息表
DROP TABLE IF EXISTS `game_info`;
CREATE TABLE `game_info` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '游戏名称',
    `description` TEXT COMMENT '游戏简介',
    `level_formula` VARCHAR(255) DEFAULT 'exp >= level * 100' COMMENT '升级公式',
    `settings_json` JSON COMMENT '其他设置(JSON)',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='游戏基本信息';

-- 插入默认游戏信息
INSERT INTO `game_info` (`id`, `name`, `description`, `level_formula`, `settings_json`) VALUES
(1, '我的文字游戏', '这是一个精彩的纯文字冒险游戏', 'exp >= level * 100', '{"max_level": 100, "start_map": 1}');

-- 管理员表
DROP TABLE IF EXISTS `admin_user`;
CREATE TABLE `admin_user` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL COMMENT '用户名',
    `password` VARCHAR(255) NOT NULL COMMENT '密码',
    `nickname` VARCHAR(50) DEFAULT '' COMMENT '昵称',
    `status` TINYINT DEFAULT 1 COMMENT '状态:1启用,0禁用',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员';

-- 插入默认管理员 (密码: admin123)
INSERT INTO `admin_user` (`username`, `password`, `nickname`) VALUES
('admin', '$2y$10$wPFnbHtNJswNsd7OFhW3s.xXmIao1mWzaaEfJBauSJTTtIREZv4ti', '超级管理员');

-- 玩家表
DROP TABLE IF EXISTS `player`;
CREATE TABLE `player` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL COMMENT '用户名',
    `password` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '密码',
    `nickname` VARCHAR(50) DEFAULT '' COMMENT '昵称',
    `level` INT DEFAULT 1 COMMENT '等级',
    `exp` BIGINT DEFAULT 0 COMMENT '经验值',
    `attributes_json` JSON COMMENT '属性数据(JSON)',
    `inventory_json` JSON COMMENT '背包数据(JSON)',
    `quests_json` JSON COMMENT '任务进度数据(JSON)',
    `current_map_id` INT UNSIGNED DEFAULT NULL COMMENT '当前地图ID',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='玩家';

-- 属性定义表
DROP TABLE IF EXISTS `attribute_def`;
CREATE TABLE `attribute_def` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL COMMENT '属性代码',
    `name` VARCHAR(50) NOT NULL COMMENT '属性名称',
    `default_value` VARCHAR(100) DEFAULT '0' COMMENT '默认值',
    `formula` VARCHAR(255) DEFAULT '' COMMENT '计算公式',
    `description` VARCHAR(255) DEFAULT '' COMMENT '描述',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='属性定义';

-- 插入默认属性
INSERT INTO `attribute_def` (`code`, `name`, `default_value`, `formula`, `description`, `sort_order`) VALUES
('hp', '生命值', '100', '', '当前生命值', 1),
('max_hp', '最大生命值', '100', 'base + level * 10', '最大生命值', 2),
('mp', '魔法值', '50', '', '当前魔法值', 3),
('max_mp', '最大魔法值', '50', 'base + level * 5', '最大魔法值', 4),
('attack', '攻击力', '10', 'base + level * 2', '物理攻击力', 5),
('defense', '防御力', '5', 'base + level * 1', '物理防御力', 6),
('speed', '速度', '10', 'base + level * 1', '行动速度', 7),
('gold', '金币', '0', '', '持有金币', 8);

-- 装备类别表
DROP TABLE IF EXISTS `equipment_category`;
CREATE TABLE `equipment_category` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL COMMENT '类别名称',
    `type` VARCHAR(20) NOT NULL COMMENT '类型:weapon武器,armor防具',
    `slot` VARCHAR(50) DEFAULT '' COMMENT '装备槽位',
    `description` VARCHAR(255) DEFAULT '' COMMENT '描述',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='装备类别';

-- 插入默认装备类别
INSERT INTO `equipment_category` (`name`, `type`, `slot`, `description`, `sort_order`) VALUES
('剑', 'weapon', 'main_hand', '单手剑类武器', 1),
('刀', 'weapon', 'main_hand', '单手刀类武器', 2),
('弓', 'weapon', 'both_hand', '双手弓类武器', 3),
('法杖', 'weapon', 'main_hand', '法师专用武器', 4),
('头盔', 'armor', 'head', '头部防具', 10),
('铠甲', 'armor', 'body', '身体防具', 11),
('护腿', 'armor', 'legs', '腿部防具', 12),
('鞋子', 'armor', 'feet', '脚部防具', 13),
('盾牌', 'armor', 'off_hand', '副手盾牌', 14);

-- 技能默认值表
DROP TABLE IF EXISTS `skill_default`;
CREATE TABLE `skill_default` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `damage_target` VARCHAR(50) DEFAULT 'hp' COMMENT '伤害目标属性',
    `cost_target` VARCHAR(50) DEFAULT 'mp' COMMENT '消耗目标属性',
    `damage_formula` VARCHAR(255) DEFAULT 'attack * 1.5 - target.defense' COMMENT '伤害公式',
    `cost_formula` VARCHAR(255) DEFAULT '10' COMMENT '消耗公式',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='技能默认值';

-- 插入默认技能配置
INSERT INTO `skill_default` (`damage_target`, `cost_target`, `damage_formula`, `cost_formula`) VALUES
('hp', 'mp', 'attack * 1.5 - target.defense', '10');

-- 技能表
DROP TABLE IF EXISTS `skill`;
CREATE TABLE `skill` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL COMMENT '技能名称',
    `code` VARCHAR(50) NOT NULL COMMENT '技能代码',
    `description` TEXT COMMENT '技能描述',
    `type` VARCHAR(20) DEFAULT 'active' COMMENT '类型:active主动,passive被动',
    `damage_target` VARCHAR(50) DEFAULT '' COMMENT '伤害目标属性',
    `cost_target` VARCHAR(50) DEFAULT '' COMMENT '消耗目标属性',
    `damage_formula` VARCHAR(255) DEFAULT '' COMMENT '伤害公式',
    `cost_formula` VARCHAR(255) DEFAULT '' COMMENT '消耗公式',
    `cooldown` INT DEFAULT 0 COMMENT '冷却时间(秒)',
    `effects_json` JSON COMMENT '附加效果(JSON)',
    `requirements_json` JSON COMMENT '学习条件(JSON)',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='技能';

-- 插入示例技能
INSERT INTO `skill` (`name`, `code`, `description`, `type`, `damage_target`, `cost_target`, `damage_formula`, `cost_formula`, `cooldown`, `sort_order`) VALUES
('普通攻击', 'normal_attack', '最基础的攻击方式', 'active', 'hp', '', 'attack - target.defense', '0', 0, 1),
('火球术', 'fireball', '发射一个火球攻击敌人', 'active', 'hp', 'mp', 'attack * 2 - target.defense', '15', 3, 2),
('治疗术', 'heal', '恢复自身生命值', 'active', '', 'mp', '', '20', 5, 3);

-- 任务表
DROP TABLE IF EXISTS `quest`;
CREATE TABLE `quest` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL COMMENT '任务名称',
    `description` TEXT COMMENT '任务描述',
    `type` VARCHAR(20) DEFAULT 'main' COMMENT '类型:main主线,side支线,daily日常',
    `level_required` INT DEFAULT 1 COMMENT '等级要求',
    `pre_quest_id` INT UNSIGNED DEFAULT NULL COMMENT '前置任务ID',
    `conditions_json` JSON COMMENT '完成条件(JSON)',
    `rewards_json` JSON COMMENT '奖励(JSON)',
    `npc_id` INT UNSIGNED DEFAULT NULL COMMENT '关联NPC',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='任务';

-- 地图表
DROP TABLE IF EXISTS `map`;
CREATE TABLE `map` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `parent_id` INT UNSIGNED DEFAULT NULL COMMENT '父地图ID',
    `name` VARCHAR(100) NOT NULL COMMENT '地图名称',
    `description` TEXT COMMENT '地图描述',
    `level_required` INT DEFAULT 1 COMMENT '等级要求',
    `events_json` JSON COMMENT '地图事件(JSON)',
    `npcs_json` JSON COMMENT 'NPC列表(JSON)',
    `connections_json` JSON COMMENT '连接的地图(JSON)',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_parent_id` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='地图';

-- 插入示例地图
INSERT INTO `map` (`id`, `parent_id`, `name`, `description`, `level_required`, `sort_order`) VALUES
(1, NULL, '新手村', '冒险者的起点，一个宁静的小村庄', 1, 1),
(2, 1, '村东', '新手村东边，有一片小树林', 1, 1),
(3, 1, '村西', '新手村西边，通往野外的道路', 1, 2),
(4, 1, '村北', '新手村北边，有一个小湖泊', 1, 3),
(5, 1, '村南', '新手村南边，村长的房子在这里', 1, 4),
(6, NULL, '野外森林', '危险的森林区域', 5, 2),
(7, 6, '森林入口', '森林的入口处，偶尔能看到野兔', 5, 1),
(8, 6, '森林深处', '森林深处，有凶猛的野兽出没', 10, 2);

-- 页面模板表
DROP TABLE IF EXISTS `page_template`;
CREATE TABLE `page_template` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL COMMENT '模板代码',
    `name` VARCHAR(50) NOT NULL COMMENT '模板名称',
    `content` TEXT COMMENT '模板内容',
    `variables_json` JSON COMMENT '可用变量(JSON)',
    `is_system` TINYINT DEFAULT 0 COMMENT '是否系统模板',
    `description` VARCHAR(255) DEFAULT '' COMMENT '描述',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='页面模板';

-- 插入默认页面模板
INSERT INTO `page_template` (`code`, `name`, `content`, `variables_json`, `is_system`, `description`) VALUES
('game_main', '游戏主页', '欢迎来到{{game_name}}！\n\n当前位置：{{current_map}}\n\n{{map_description}}\n\n可用操作：\n{{actions}}', '["game_name", "current_map", "map_description", "actions"]', 1, '游戏主界面'),
('player_status', '玩家状态', '【{{nickname}}】 Lv.{{level}}\n\n生命值：{{hp}}/{{max_hp}}\n魔法值：{{mp}}/{{max_mp}}\n攻击力：{{attack}}\n防御力：{{defense}}\n\n经验值：{{exp}}\n金币：{{gold}}', '["nickname", "level", "hp", "max_hp", "mp", "max_mp", "attack", "defense", "exp", "gold"]', 1, '玩家状态页面'),
('inventory', '背包', '【背包】\n\n{{item_list}}\n\n金币：{{gold}}', '["item_list", "gold"]', 1, '背包页面'),
('quest_list', '任务列表', '【任务】\n\n进行中：\n{{active_quests}}\n\n已完成：\n{{completed_quests}}', '["active_quests", "completed_quests"]', 1, '任务列表页面'),
('battle', '战斗界面', '【战斗】\n\n{{player_name}} VS {{enemy_name}}\n\n你的状态：HP {{player_hp}}/{{player_max_hp}}\n敌人状态：HP {{enemy_hp}}/{{enemy_max_hp}}\n\n{{battle_log}}\n\n可用技能：\n{{skills}}', '["player_name", "enemy_name", "player_hp", "player_max_hp", "enemy_hp", "enemy_max_hp", "battle_log", "skills"]', 1, '战斗界面');

-- 物品分类表
DROP TABLE IF EXISTS `item_category`;
CREATE TABLE `item_category` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL COMMENT '分类名称',
    `type` VARCHAR(20) DEFAULT 'consumable' COMMENT '类型:consumable消耗品,equipment装备,material材料,quest任务物品',
    `description` VARCHAR(255) DEFAULT '' COMMENT '描述',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='物品分类';

-- 插入默认物品分类
INSERT INTO `item_category` (`name`, `type`, `description`, `sort_order`) VALUES
('药品', 'consumable', '恢复类消耗品', 1),
('食物', 'consumable', '增益类消耗品', 2),
('武器', 'equipment', '攻击类装备', 10),
('防具', 'equipment', '防御类装备', 11),
('饰品', 'equipment', '特殊装备', 12),
('材料', 'material', '合成材料', 20),
('任务物品', 'quest', '任务相关物品', 30);

-- 物品表
DROP TABLE IF EXISTS `item`;
CREATE TABLE `item` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL COMMENT '分类ID',
    `equipment_category_id` INT UNSIGNED DEFAULT NULL COMMENT '装备类别ID',
    `name` VARCHAR(100) NOT NULL COMMENT '物品名称',
    `code` VARCHAR(50) NOT NULL COMMENT '物品代码',
    `description` TEXT COMMENT '物品描述',
    `effect_formula` VARCHAR(255) DEFAULT '' COMMENT '效果公式',
    `attributes_json` JSON COMMENT '属性加成(JSON)',
    `price_buy` INT DEFAULT 0 COMMENT '购买价格',
    `price_sell` INT DEFAULT 0 COMMENT '出售价格',
    `stackable` TINYINT DEFAULT 1 COMMENT '是否可堆叠',
    `max_stack` INT DEFAULT 99 COMMENT '最大堆叠数',
    `level_required` INT DEFAULT 1 COMMENT '等级要求',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_code` (`code`),
    KEY `idx_category_id` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='物品';

-- 插入示例物品
INSERT INTO `item` (`category_id`, `equipment_category_id`, `name`, `code`, `description`, `effect_formula`, `attributes_json`, `price_buy`, `price_sell`, `stackable`, `level_required`, `sort_order`) VALUES
(1, NULL, '小血瓶', 'small_hp_potion', '恢复少量生命值', 'hp + 100', NULL, 50, 25, 1, 1, 1),
(1, NULL, '中血瓶', 'medium_hp_potion', '恢复中等生命值', 'hp + 300', NULL, 150, 75, 1, 5, 2),
(1, NULL, '大血瓶', 'large_hp_potion', '恢复大量生命值', 'hp + 500', NULL, 300, 150, 1, 10, 3),
(1, NULL, '小蓝瓶', 'small_mp_potion', '恢复少量魔法值', 'mp + 50', NULL, 50, 25, 1, 1, 4),
(3, 1, '新手剑', 'beginner_sword', '新手使用的木剑', '', '{"attack": 5}', 100, 50, 0, 1, 10),
(3, 1, '铁剑', 'iron_sword', '普通的铁剑', '', '{"attack": 15}', 500, 250, 0, 5, 11),
(4, 5, '布甲', 'cloth_armor', '简单的布制铠甲', '', '{"defense": 3, "max_hp": 20}', 80, 40, 0, 1, 20),
(4, 5, '皮甲', 'leather_armor', '皮革制成的铠甲', '', '{"defense": 8, "max_hp": 50}', 300, 150, 0, 5, 21);

-- NPC表
DROP TABLE IF EXISTS `npc`;
CREATE TABLE `npc` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL COMMENT 'NPC名称',
    `type` VARCHAR(20) DEFAULT 'npc' COMMENT '类型:npc普通NPC,monster怪物,boss首领',
    `description` TEXT COMMENT '描述',
    `attributes_json` JSON COMMENT '属性(JSON)',
    `dialog_json` JSON COMMENT '对话内容(JSON)',
    `events_json` JSON COMMENT '触发事件(JSON)',
    `drops_json` JSON COMMENT '掉落物品(JSON)',
    `map_id` INT UNSIGNED DEFAULT NULL COMMENT '所在地图ID',
    `respawn_time` INT DEFAULT 0 COMMENT '重生时间(秒)',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_map_id` (`map_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='NPC';

-- 插入示例NPC
INSERT INTO `npc` (`name`, `type`, `description`, `attributes_json`, `dialog_json`, `map_id`, `sort_order`) VALUES
('村长', 'npc', '新手村的村长，一位和蔼的老人', NULL, '{"greeting": "欢迎来到新手村，年轻的冒险者！", "quest": "我这里有一个任务，你愿意帮忙吗？"}', 5, 1),
('铁匠', 'npc', '村里的铁匠，可以购买武器', NULL, '{"greeting": "需要武器吗？看看我的货物吧！", "shop": true}', 2, 2),
('药剂师', 'npc', '村里的药剂师，出售各种药水', NULL, '{"greeting": "药水、药水，各种药水！", "shop": true}', 3, 3),
('野兔', 'monster', '森林里的野兔，很弱小', '{"hp": 30, "attack": 3, "defense": 1, "exp": 10}', NULL, 7, 10),
('野狼', 'monster', '森林里的野狼，有一定攻击力', '{"hp": 80, "attack": 12, "defense": 5, "exp": 30}', NULL, 8, 11),
('森林熊', 'boss', '森林深处的巨熊，非常危险', '{"hp": 500, "attack": 35, "defense": 20, "exp": 200}', NULL, 8, 20);

-- 公共事件表
DROP TABLE IF EXISTS `public_event`;
CREATE TABLE `public_event` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL COMMENT '事件名称',
    `code` VARCHAR(50) NOT NULL COMMENT '事件代码',
    `trigger_type` VARCHAR(20) DEFAULT 'manual' COMMENT '触发类型:manual手动,auto自动,condition条件',
    `trigger_condition` VARCHAR(255) DEFAULT '' COMMENT '触发条件',
    `conditions_json` JSON COMMENT '执行条件(JSON)',
    `actions_json` JSON COMMENT '执行动作(JSON)',
    `description` VARCHAR(255) DEFAULT '' COMMENT '描述',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='公共事件';

-- 操作日志表
DROP TABLE IF EXISTS `operation_log`;
CREATE TABLE `operation_log` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` INT UNSIGNED DEFAULT NULL COMMENT '操作人ID',
    `module` VARCHAR(50) NOT NULL COMMENT '模块',
    `action` VARCHAR(50) NOT NULL COMMENT '操作',
    `target_id` INT UNSIGNED DEFAULT NULL COMMENT '目标ID',
    `content` TEXT COMMENT '操作内容',
    `ip` VARCHAR(50) DEFAULT '' COMMENT 'IP地址',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_admin_id` (`admin_id`),
    KEY `idx_module` (`module`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='操作日志';

-- 玩家签到表
DROP TABLE IF EXISTS `player_check_in`;
CREATE TABLE `player_check_in` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `player_id` INT UNSIGNED NOT NULL COMMENT '玩家ID',
    `check_in_date` DATE NOT NULL COMMENT '签到日期',
    `consecutive_days` INT DEFAULT 1 COMMENT '连续签到天数',
    `rewards_json` JSON COMMENT '签到奖励(JSON)',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_player_date` (`player_id`, `check_in_date`),
    KEY `idx_player_id` (`player_id`),
    KEY `idx_check_in_date` (`check_in_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='玩家签到记录';

-- 签到奖励配置表
DROP TABLE IF EXISTS `check_in_reward`;
CREATE TABLE `check_in_reward` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `day_type` VARCHAR(20) NOT NULL DEFAULT 'daily' COMMENT '奖励类型:daily按日期,consecutive按连续天数',
    `day_number` INT NOT NULL COMMENT '第N天',
    `rewards_json` JSON NOT NULL COMMENT '奖励内容(JSON)',
    `description` VARCHAR(255) DEFAULT '' COMMENT '奖励描述',
    `status` TINYINT DEFAULT 1 COMMENT '状态',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_type_day` (`day_type`, `day_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='签到奖励配置';

-- 插入默认签到奖励配置
INSERT INTO `check_in_reward` (`day_type`, `day_number`, `rewards_json`, `description`) VALUES
('daily', 1, '{"gold": 100, "exp": 50}', '第1天签到奖励'),
('daily', 2, '{"gold": 150, "exp": 75}', '第2天签到奖励'),
('daily', 3, '{"gold": 200, "exp": 100}', '第3天签到奖励'),
('daily', 4, '{"gold": 250, "exp": 125}', '第4天签到奖励'),
('daily', 5, '{"gold": 300, "exp": 150}', '第5天签到奖励'),
('daily', 6, '{"gold": 350, "exp": 175}', '第6天签到奖励'),
('daily', 7, '{"gold": 400, "exp": 200, "items": [{"code": "small_hp_potion", "count": 3}]}', '第7天签到奖励'),
('daily', 8, '{"gold": 450, "exp": 225}', '第8天签到奖励'),
('daily', 9, '{"gold": 500, "exp": 250}', '第9天签到奖励'),
('daily', 10, '{"gold": 550, "exp": 275}', '第10天签到奖励'),
('daily', 11, '{"gold": 600, "exp": 300}', '第11天签到奖励'),
('daily', 12, '{"gold": 650, "exp": 325}', '第12天签到奖励'),
('daily', 13, '{"gold": 700, "exp": 350}', '第13天签到奖励'),
('daily', 14, '{"gold": 750, "exp": 375, "items": [{"code": "medium_hp_potion", "count": 3}]}', '第14天签到奖励'),
('daily', 15, '{"gold": 800, "exp": 400}', '第15天签到奖励'),
('daily', 16, '{"gold": 850, "exp": 425}', '第16天签到奖励'),
('daily', 17, '{"gold": 900, "exp": 450}', '第17天签到奖励'),
('daily', 18, '{"gold": 950, "exp": 475}', '第18天签到奖励'),
('daily', 19, '{"gold": 1000, "exp": 500}', '第19天签到奖励'),
('daily', 20, '{"gold": 1050, "exp": 525}', '第20天签到奖励'),
('daily', 21, '{"gold": 1100, "exp": 550}', '第21天签到奖励'),
('daily', 22, '{"gold": 1150, "exp": 575}', '第22天签到奖励'),
('daily', 23, '{"gold": 1200, "exp": 600}', '第23天签到奖励'),
('daily', 24, '{"gold": 1250, "exp": 625}', '第24天签到奖励'),
('daily', 25, '{"gold": 1300, "exp": 650}', '第25天签到奖励'),
('daily', 26, '{"gold": 1350, "exp": 675}', '第26天签到奖励'),
('daily', 27, '{"gold": 1400, "exp": 700}', '第27天签到奖励'),
('daily', 28, '{"gold": 1450, "exp": 725}', '第28天签到奖励'),
('daily', 29, '{"gold": 1500, "exp": 750}', '第29天签到奖励'),
('daily', 30, '{"gold": 1550, "exp": 775}', '第30天签到奖励'),
('daily', 31, '{"gold": 1600, "exp": 800, "items": [{"code": "large_hp_potion", "count": 5}]}', '第31天签到奖励'),
('consecutive', 7, '{"gold": 500}', '连续签到7天额外奖励'),
('consecutive', 14, '{"gold": 1000}', '连续签到14天额外奖励'),
('consecutive', 21, '{"gold": 1500}', '连续签到21天额外奖励'),
('consecutive', 28, '{"gold": 2000}', '连续签到28天额外奖励');

SET FOREIGN_KEY_CHECKS = 1;
