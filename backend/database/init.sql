-- =====================================================
-- WAP纯文字游戏开发平台 - 完整初始化数据
-- 执行: mysql -u domo -p domo < init.sql
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 清空所有表数据
TRUNCATE TABLE `operation_log`;
TRUNCATE TABLE `public_event`;
TRUNCATE TABLE `npc`;
TRUNCATE TABLE `item`;
TRUNCATE TABLE `item_category`;
TRUNCATE TABLE `page_template`;
TRUNCATE TABLE `map`;
TRUNCATE TABLE `quest`;
TRUNCATE TABLE `skill`;
TRUNCATE TABLE `skill_default`;
TRUNCATE TABLE `equipment_category`;
TRUNCATE TABLE `attribute_def`;
TRUNCATE TABLE `player`;
TRUNCATE TABLE `admin_user`;
TRUNCATE TABLE `game_info`;

-- =====================================================
-- 1. 游戏基本信息
-- =====================================================
INSERT INTO `game_info` (`id`, `name`, `description`, `level_formula`, `settings_json`) VALUES
(1, '剑与魔法', '这是一个充满奇幻冒险的纯文字RPG游戏。在这里，你将扮演一名初出茅庐的冒险者，踏上探索未知世界的旅程。', 
'exp >= level * level * 50', 
'{"max_level": 100, "start_map": 1, "start_gold": 100, "start_hp": 100, "start_mp": 50}');

-- =====================================================
-- 2. 管理员账号 (密码: admin123)
-- =====================================================
INSERT INTO `admin_user` (`username`, `password`, `nickname`, `status`) VALUES
('admin', '$2y$10$wPFnbHtNJswNsd7OFhW3s.xXmIao1mWzaaEfJBauSJTTtIREZv4ti', '超级管理员', 1);

-- =====================================================
-- 3. 属性定义 - 完整的RPG属性系统
-- =====================================================
INSERT INTO `attribute_def` (`code`, `name`, `default_value`, `formula`, `description`, `sort_order`, `status`) VALUES
-- 基础生存属性
('hp', '生命值', '100', '', '当前生命值，归零则死亡', 1, 1),
('max_hp', '最大生命值', '100', 'base + level * 10 + vit * 5', '生命值上限', 2, 1),
('mp', '魔法值', '50', '', '当前魔法值，释放技能消耗', 3, 1),
('max_mp', '最大魔法值', '50', 'base + level * 5 + int * 3', '魔法值上限', 4, 1),
-- 战斗属性
('attack', '攻击力', '10', 'base + level * 2 + str * 2', '物理攻击力', 10, 1),
('magic_attack', '魔法攻击', '5', 'base + level * 1 + int * 2', '魔法攻击力', 11, 1),
('defense', '防御力', '5', 'base + level * 1 + vit * 1', '物理防御力', 12, 1),
('magic_defense', '魔法防御', '3', 'base + level * 1 + int * 1', '魔法防御力', 13, 1),
('speed', '速度', '10', 'base + agi * 2', '行动速度，影响战斗顺序', 14, 1),
('critical', '暴击率', '5', 'base + agi * 0.5', '暴击概率百分比', 15, 1),
('dodge', '闪避率', '3', 'base + agi * 0.3', '闪避概率百分比', 16, 1),
-- 基础属性点
('str', '力量', '5', '', '增加物理攻击', 20, 1),
('vit', '体质', '5', '', '增加生命和防御', 21, 1),
('agi', '敏捷', '5', '', '增加速度和暴击', 22, 1),
('int', '智力', '5', '', '增加魔法攻击和魔法值', 23, 1),
-- 经济属性
('gold', '金币', '100', '', '持有金币数量', 30, 1),
('exp', '经验值', '0', '', '当前经验值', 31, 1);

-- =====================================================
-- 4. 装备类别 - 武器和防具分类
-- =====================================================
INSERT INTO `equipment_category` (`name`, `type`, `slot`, `description`, `sort_order`, `status`) VALUES
-- 武器类
('单手剑', 'weapon', 'main_hand', '平衡型单手武器，可配盾牌', 1, 1),
('双手剑', 'weapon', 'both_hand', '高伤害双手武器', 2, 1),
('单手刀', 'weapon', 'main_hand', '高暴击单手武器', 3, 1),
('匕首', 'weapon', 'main_hand', '高速度轻型武器', 4, 1),
('长枪', 'weapon', 'both_hand', '远程物理武器', 5, 1),
('弓箭', 'weapon', 'both_hand', '远程射击武器', 6, 1),
('法杖', 'weapon', 'both_hand', '魔法攻击武器', 7, 1),
('魔杖', 'weapon', 'main_hand', '轻型魔法武器', 8, 1),
-- 防具类
('头盔', 'armor', 'head', '头部防具', 10, 1),
('帽子', 'armor', 'head', '轻型头部装备', 11, 1),
('重甲', 'armor', 'body', '高防御身体防具', 12, 1),
('轻甲', 'armor', 'body', '平衡型身体防具', 13, 1),
('布甲', 'armor', 'body', '魔法型身体防具', 14, 1),
('护腿', 'armor', 'legs', '腿部防具', 15, 1),
('战靴', 'armor', 'feet', '重型脚部防具', 16, 1),
('布鞋', 'armor', 'feet', '轻型脚部防具', 17, 1),
('盾牌', 'armor', 'off_hand', '副手防御装备', 18, 1),
('护符', 'armor', 'accessory', '特殊饰品', 19, 1),
('戒指', 'armor', 'ring', '手指饰品', 20, 1);

-- =====================================================
-- 5. 技能默认值
-- =====================================================
INSERT INTO `skill_default` (`damage_target`, `cost_target`, `damage_formula`, `cost_formula`) VALUES
('hp', 'mp', 'attack * 1.5 - target.defense * 0.5', '10');

-- =====================================================
-- 6. 技能列表 - 丰富的技能系统
-- =====================================================
INSERT INTO `skill` (`name`, `code`, `description`, `type`, `damage_target`, `cost_target`, `damage_formula`, `cost_formula`, `cooldown`, `effects_json`, `requirements_json`, `sort_order`, `status`) VALUES
-- 基础技能
('普通攻击', 'normal_attack', '最基础的物理攻击', 'active', 'hp', '', 'attack - target.defense * 0.5', '0', 0, NULL, NULL, 1, 1),
('防御姿态', 'defend', '提高自身防御力一回合', 'active', '', '', '', '0', 0, '{"buff": "defense", "value": 50, "duration": 1}', NULL, 2, 1),
-- 战士技能
('猛击', 'heavy_strike', '蓄力后发动强力一击', 'active', 'hp', 'mp', 'attack * 2 - target.defense * 0.3', '15', 2, NULL, '{"level": 3}', 10, 1),
('旋风斩', 'whirlwind', '旋转攻击周围所有敌人', 'active', 'hp', 'mp', 'attack * 1.5 - target.defense * 0.4', '25', 4, '{"aoe": true}', '{"level": 8}', 11, 1),
('战吼', 'war_cry', '提升自身攻击力', 'active', '', 'mp', '', '20', 5, '{"buff": "attack", "value": 30, "duration": 3}', '{"level": 5}', 12, 1),
-- 法师技能
('火球术', 'fireball', '发射一个火球攻击敌人', 'active', 'hp', 'mp', 'magic_attack * 2 - target.magic_defense * 0.3', '20', 2, '{"element": "fire"}', '{"level": 2}', 20, 1),
('冰冻术', 'ice_bolt', '发射冰箭冻结敌人', 'active', 'hp', 'mp', 'magic_attack * 1.8 - target.magic_defense * 0.3', '18', 2, '{"element": "ice", "debuff": "speed", "value": -20, "duration": 2}', '{"level": 4}', 21, 1),
('雷击', 'lightning', '召唤雷电攻击敌人', 'active', 'hp', 'mp', 'magic_attack * 2.5 - target.magic_defense * 0.2', '30', 3, '{"element": "lightning"}', '{"level": 10}', 22, 1),
('火焰风暴', 'fire_storm', '召唤火焰风暴攻击所有敌人', 'active', 'hp', 'mp', 'magic_attack * 2 - target.magic_defense * 0.2', '50', 6, '{"element": "fire", "aoe": true}', '{"level": 15}', 23, 1),
-- 治疗技能
('治疗术', 'heal', '恢复自身生命值', 'active', '', 'mp', '', '25', 3, '{"heal": "hp", "value": "magic_attack * 2"}', '{"level": 3}', 30, 1),
('群体治疗', 'mass_heal', '恢复全体队友生命值', 'active', '', 'mp', '', '50', 6, '{"heal": "hp", "value": "magic_attack * 1.5", "aoe": true}', '{"level": 12}', 31, 1),
('复活术', 'resurrect', '复活一名倒下的队友', 'active', '', 'mp', '', '100', 10, '{"resurrect": true, "hp_percent": 30}', '{"level": 20}', 32, 1),
-- 被动技能
('强健体魄', 'tough_body', '永久增加最大生命值', 'passive', '', '', '', '', 0, '{"passive_buff": "max_hp", "value": 50}', '{"level": 5}', 40, 1),
('魔力亲和', 'mana_affinity', '永久增加最大魔法值', 'passive', '', '', '', '', 0, '{"passive_buff": "max_mp", "value": 30}', '{"level": 5}', 41, 1);

-- =====================================================
-- 7. 地图系统 - 完整的游戏世界
-- =====================================================
INSERT INTO `map` (`id`, `parent_id`, `name`, `description`, `level_required`, `events_json`, `npcs_json`, `connections_json`, `sort_order`, `status`) VALUES
-- 新手村 (父地图)
(1, NULL, '新手村', '宁静祥和的小村庄，是所有冒险者旅程的起点。村民们热情友善，这里有你需要的一切基础设施。', 1, NULL, NULL, '[2,3,4,5]', 1, 1),
(2, 1, '村东·杂货铺', '村东的杂货铺，出售各种日常用品和基础药水。店主是个和蔼的老奶奶。', 1, NULL, '[2]', '[1,6]', 1, 1),
(3, 1, '村西·铁匠铺', '叮叮当当的打铁声从这里传出，铁匠老王正在锻造武器。', 1, NULL, '[3]', '[1,7]', 2, 1),
(4, 1, '村北·训练场', '新手冒险者的训练场地，可以在这里练习战斗技巧。', 1, NULL, '[4]', '[1]', 3, 1),
(5, 1, '村南·村长家', '村长的住所，有什么问题都可以来这里咨询。', 1, NULL, '[1]', '[1,8]', 4, 1),
-- 新手村周边
(6, 1, '村东小路', '通往东边森林的小路，偶尔能看到野兔出没。', 1, NULL, NULL, '[2,10]', 5, 1),
(7, 1, '村西农田', '村民们耕种的农田，有时会有害虫出没。', 1, NULL, NULL, '[3]', 6, 1),
(8, 1, '村南大道', '通往王城的主干道，商队经常从这里经过。', 1, NULL, NULL, '[5,20]', 7, 1),
-- 东部森林 (父地图)
(10, NULL, '幽暗森林', '村子东边的森林，树木茂密，阳光难以穿透。传说深处有凶猛的野兽。', 3, NULL, NULL, '[11,12,13]', 10, 1),
(11, 10, '森林入口', '森林的入口处，还能看到村子的炊烟。这里有一些弱小的野兽。', 3, NULL, '[10,11]', '[6,10,12]', 1, 1),
(12, 10, '森林小径', '蜿蜒的林间小路，两旁长满了蘑菇和野花。', 5, NULL, '[12]', '[11,13]', 2, 1),
(13, 10, '森林深处', '森林的深处，光线昏暗，不时传来野兽的嚎叫。', 8, NULL, '[13,14]', '[12,14]', 3, 1),
(14, 10, '古树之下', '一棵参天古树矗立于此，树下有一个神秘的洞穴入口。', 10, '{"discover_cave": true}', '[15]', '[13,30]', 4, 1),
-- 王城 (父地图)
(20, NULL, '艾尔王城', '繁华的王国首都，高大的城墙守护着城内的居民。这里有各种商店和冒险者公会。', 10, NULL, NULL, '[21,22,23,24]', 20, 1),
(21, 20, '城门广场', '王城的入口广场，人来人往十分热闹。', 10, NULL, '[20]', '[8,20,22]', 1, 1),
(22, 20, '商业街', '繁华的商业街道，两旁店铺林立。', 10, NULL, '[21,22,23]', '[21,23,24]', 2, 1),
(23, 20, '冒险者公会', '冒险者们聚集的地方，可以接取各种任务。', 10, NULL, '[24,25]', '[22]', 3, 1),
(24, 20, '王城旅馆', '舒适的旅馆，可以在这里休息恢复。', 10, NULL, '[26]', '[22]', 4, 1),
-- 地下洞穴 (父地图)
(30, NULL, '神秘洞穴', '古树下的神秘洞穴，据说通往地下世界。', 12, NULL, NULL, '[31,32]', 30, 1),
(31, 30, '洞穴入口', '洞穴的入口，潮湿阴暗，能听到水滴声。', 12, NULL, '[30]', '[14,32]', 1, 1),
(32, 30, '地下河', '一条地下河流经此处，河水冰冷刺骨。', 15, NULL, '[31,32]', '[31,33]', 2, 1),
(33, 30, '宝藏室', '传说中的宝藏室，但有强大的守卫。', 20, '{"boss_room": true}', '[33]', '[32]', 3, 1);

-- =====================================================
-- 8. 物品分类
-- =====================================================
INSERT INTO `item_category` (`id`, `name`, `type`, `description`, `sort_order`, `status`) VALUES
(1, '恢复药品', 'consumable', '恢复生命值或魔法值的消耗品', 1, 1),
(2, '增益药品', 'consumable', '临时提升属性的消耗品', 2, 1),
(3, '食物', 'consumable', '恢复少量生命的食物', 3, 1),
(4, '武器', 'equipment', '攻击类装备', 10, 1),
(5, '防具', 'equipment', '防御类装备', 11, 1),
(6, '饰品', 'equipment', '特殊效果装备', 12, 1),
(7, '材料', 'material', '合成和任务材料', 20, 1),
(8, '任务物品', 'quest', '任务相关的特殊物品', 30, 1),
(9, '宝石', 'material', '镶嵌用宝石', 21, 1);

-- =====================================================
-- 9. 物品列表 - 丰富的道具系统
-- =====================================================
INSERT INTO `item` (`category_id`, `equipment_category_id`, `name`, `code`, `description`, `effect_formula`, `attributes_json`, `price_buy`, `price_sell`, `stackable`, `max_stack`, `level_required`, `sort_order`, `status`) VALUES
-- 恢复药品
(1, NULL, '小型生命药水', 'hp_potion_s', '恢复50点生命值', 'hp + 50', NULL, 30, 15, 1, 99, 1, 1, 1),
(1, NULL, '中型生命药水', 'hp_potion_m', '恢复150点生命值', 'hp + 150', NULL, 80, 40, 1, 99, 5, 2, 1),
(1, NULL, '大型生命药水', 'hp_potion_l', '恢复400点生命值', 'hp + 400', NULL, 200, 100, 1, 99, 15, 3, 1),
(1, NULL, '小型魔法药水', 'mp_potion_s', '恢复30点魔法值', 'mp + 30', NULL, 35, 17, 1, 99, 1, 4, 1),
(1, NULL, '中型魔法药水', 'mp_potion_m', '恢复80点魔法值', 'mp + 80', NULL, 90, 45, 1, 99, 5, 5, 1),
(1, NULL, '大型魔法药水', 'mp_potion_l', '恢复200点魔法值', 'mp + 200', NULL, 220, 110, 1, 99, 15, 6, 1),
(1, NULL, '万能药水', 'full_potion', '完全恢复生命和魔法', 'hp = max_hp, mp = max_mp', NULL, 500, 250, 1, 20, 20, 7, 1),
-- 增益药品
(2, NULL, '力量药剂', 'str_potion', '临时增加10点攻击力，持续5回合', '', '{"attack": 10, "duration": 5}', 100, 50, 1, 20, 5, 10, 1),
(2, NULL, '防御药剂', 'def_potion', '临时增加10点防御力，持续5回合', '', '{"defense": 10, "duration": 5}', 100, 50, 1, 20, 5, 11, 1),
(2, NULL, '敏捷药剂', 'agi_potion', '临时增加10点速度，持续5回合', '', '{"speed": 10, "duration": 5}', 100, 50, 1, 20, 5, 12, 1),
-- 食物
(3, NULL, '面包', 'bread', '简单的面包，恢复20点生命', 'hp + 20', NULL, 10, 5, 1, 99, 1, 20, 1),
(3, NULL, '烤肉', 'roast_meat', '美味的烤肉，恢复50点生命', 'hp + 50', NULL, 25, 12, 1, 99, 1, 21, 1),
(3, NULL, '高级料理', 'gourmet', '精心烹饪的料理，恢复100点生命和50点魔法', 'hp + 100, mp + 50', NULL, 80, 40, 1, 50, 10, 22, 1);

-- 武器
INSERT INTO `item` (`category_id`, `equipment_category_id`, `name`, `code`, `description`, `effect_formula`, `attributes_json`, `price_buy`, `price_sell`, `stackable`, `max_stack`, `level_required`, `sort_order`, `status`) VALUES
(4, 1, '木剑', 'wood_sword', '新手用的木制练习剑', '', '{"attack": 3}', 50, 25, 0, 1, 1, 30, 1),
(4, 1, '铁剑', 'iron_sword', '普通的铁制长剑', '', '{"attack": 8}', 200, 100, 0, 1, 5, 31, 1),
(4, 1, '钢剑', 'steel_sword', '锋利的钢制长剑', '', '{"attack": 15}', 500, 250, 0, 1, 10, 32, 1),
(4, 1, '秘银剑', 'mithril_sword', '用秘银打造的魔法长剑', '', '{"attack": 25, "magic_attack": 10}', 1500, 750, 0, 1, 20, 33, 1),
(4, 2, '巨剑', 'great_sword', '需要双手挥舞的巨型剑', '', '{"attack": 20}', 800, 400, 0, 1, 12, 34, 1),
(4, 4, '匕首', 'dagger', '轻便的短刃武器', '', '{"attack": 5, "speed": 5, "critical": 3}', 150, 75, 0, 1, 3, 35, 1),
(4, 6, '短弓', 'short_bow', '新手用的短弓', '', '{"attack": 6}', 180, 90, 0, 1, 3, 36, 1),
(4, 6, '长弓', 'long_bow', '射程更远的长弓', '', '{"attack": 12}', 450, 225, 0, 1, 8, 37, 1),
(4, 7, '学徒法杖', 'apprentice_staff', '魔法学徒使用的法杖', '', '{"magic_attack": 8, "max_mp": 20}', 300, 150, 0, 1, 5, 38, 1),
(4, 7, '智者法杖', 'sage_staff', '蕴含智慧力量的法杖', '', '{"magic_attack": 18, "max_mp": 50, "int": 3}', 1200, 600, 0, 1, 15, 39, 1),
-- 防具
(5, 9, '布帽', 'cloth_hat', '简单的布制帽子', '', '{"defense": 1, "magic_defense": 2}', 40, 20, 0, 1, 1, 50, 1),
(5, 9, '皮帽', 'leather_hat', '皮革制成的帽子', '', '{"defense": 3, "max_hp": 10}', 120, 60, 0, 1, 5, 51, 1),
(5, 9, '铁盔', 'iron_helm', '铁制头盔', '', '{"defense": 6, "max_hp": 20}', 350, 175, 0, 1, 10, 52, 1),
(5, 14, '布衣', 'cloth_armor', '简单的布制衣服', '', '{"defense": 2, "magic_defense": 3}', 60, 30, 0, 1, 1, 53, 1),
(5, 13, '皮甲', 'leather_armor', '皮革制成的轻甲', '', '{"defense": 5, "max_hp": 15}', 200, 100, 0, 1, 5, 54, 1),
(5, 12, '铁甲', 'iron_armor', '坚固的铁制铠甲', '', '{"defense": 12, "max_hp": 30, "speed": -2}', 600, 300, 0, 1, 10, 55, 1),
(5, 18, '木盾', 'wood_shield', '木制的简易盾牌', '', '{"defense": 3}', 80, 40, 0, 1, 3, 56, 1),
(5, 18, '铁盾', 'iron_shield', '坚固的铁盾', '', '{"defense": 8, "max_hp": 15}', 400, 200, 0, 1, 10, 57, 1),
-- 饰品
(6, 19, '生命护符', 'hp_amulet', '增加最大生命值的护符', '', '{"max_hp": 30}', 300, 150, 0, 1, 5, 60, 1),
(6, 19, '魔力护符', 'mp_amulet', '增加最大魔法值的护符', '', '{"max_mp": 20}', 300, 150, 0, 1, 5, 61, 1),
(6, 20, '力量戒指', 'str_ring', '增加攻击力的戒指', '', '{"attack": 5}', 400, 200, 0, 1, 8, 62, 1),
(6, 20, '敏捷戒指', 'agi_ring', '增加速度的戒指', '', '{"speed": 5, "dodge": 2}', 400, 200, 0, 1, 8, 63, 1);

-- 材料
INSERT INTO `item` (`category_id`, `equipment_category_id`, `name`, `code`, `description`, `effect_formula`, `attributes_json`, `price_buy`, `price_sell`, `stackable`, `max_stack`, `level_required`, `sort_order`, `status`) VALUES
(7, NULL, '野兔皮', 'rabbit_fur', '野兔的毛皮，可以出售', '', NULL, 0, 5, 1, 99, 1, 70, 1),
(7, NULL, '狼牙', 'wolf_fang', '野狼的尖牙，制作材料', '', NULL, 0, 15, 1, 99, 1, 71, 1),
(7, NULL, '熊掌', 'bear_paw', '森林熊的熊掌，珍贵材料', '', NULL, 0, 50, 1, 99, 1, 72, 1),
(7, NULL, '铁矿石', 'iron_ore', '普通的铁矿石', '', NULL, 20, 10, 1, 99, 1, 73, 1),
(7, NULL, '秘银矿石', 'mithril_ore', '稀有的秘银矿石', '', NULL, 200, 100, 1, 99, 10, 74, 1),
(7, NULL, '魔法水晶', 'magic_crystal', '蕴含魔力的水晶', '', NULL, 150, 75, 1, 99, 8, 75, 1),
-- 宝石
(9, NULL, '红宝石', 'ruby', '火属性宝石，增加攻击', '', '{"attack": 3}', 500, 250, 1, 20, 10, 80, 1),
(9, NULL, '蓝宝石', 'sapphire', '水属性宝石，增加魔法', '', '{"magic_attack": 3}', 500, 250, 1, 20, 10, 81, 1),
(9, NULL, '绿宝石', 'emerald', '风属性宝石，增加速度', '', '{"speed": 3}', 500, 250, 1, 20, 10, 82, 1),
(9, NULL, '黄宝石', 'topaz', '地属性宝石，增加防御', '', '{"defense": 3}', 500, 250, 1, 20, 10, 83, 1),
-- 任务物品
(8, NULL, '村长的信', 'village_letter', '村长写给王城冒险者公会的推荐信', '', NULL, 0, 0, 0, 1, 1, 90, 1),
(8, NULL, '神秘钥匙', 'mystery_key', '打开神秘洞穴宝藏室的钥匙', '', NULL, 0, 0, 0, 1, 1, 91, 1),
(8, NULL, '古老卷轴', 'ancient_scroll', '记载着古老秘密的卷轴', '', NULL, 0, 0, 0, 1, 1, 92, 1);

-- =====================================================
-- 10. NPC和怪物
-- =====================================================
INSERT INTO `npc` (`id`, `name`, `type`, `description`, `attributes_json`, `dialog_json`, `events_json`, `drops_json`, `map_id`, `respawn_time`, `sort_order`, `status`) VALUES
-- 新手村NPC
(1, '村长老李', 'npc', '新手村的村长，一位慈祥的老人，对每位冒险者都很照顾。', NULL, 
'{"greeting": "欢迎来到新手村，年轻的冒险者！我是这里的村长。", "options": [{"type": "quest", "label": "接受任务"}, {"type": "talk", "label": "了解村子"}]}', 
'{"quest_giver": [1, 2]}', NULL, 5, 0, 1, 1),

(2, '杂货店老板娘', 'npc', '村东杂货铺的老板娘，出售各种日常用品。', NULL,
'{"greeting": "欢迎光临！需要什么尽管说。", "options": [{"type": "shop", "label": "购买物品"}]}',
'{"shop": {"items": ["hp_potion_s", "mp_potion_s", "bread", "roast_meat"]}}', NULL, 2, 0, 2, 1),

(3, '铁匠老王', 'npc', '村西铁匠铺的铁匠，可以购买和强化武器。', NULL,
'{"greeting": "叮叮当当！需要武器吗？", "options": [{"type": "shop", "label": "购买武器"}, {"type": "talk", "label": "强化装备"}]}',
'{"shop": {"items": ["wood_sword", "iron_sword", "dagger", "short_bow", "cloth_armor", "leather_armor", "wood_shield"]}}', NULL, 3, 0, 3, 1),

(4, '训练师杰克', 'npc', '训练场的教官，可以学习新技能。', NULL,
'{"greeting": "想变强吗？来训练吧！", "options": [{"type": "quest", "label": "查看任务"}, {"type": "battle", "label": "切磋一下"}]}',
'{"trainer": true}', NULL, 4, 0, 4, 1),

-- 新手村怪物
(100, '训练木桩', 'monster', '训练场的木桩，适合新手练习战斗。', 
'{"hp": 50, "max_hp": 50, "attack": 5, "defense": 2, "speed": 5, "exp": 15}', NULL, NULL,
'[{"item": "hp_potion_s", "rate": 30, "min": 1, "max": 1}]', 4, 30, 100, 1),

(101, '稻草人', 'monster', '村子里用来吓唬鸟的稻草人，不知为何动了起来。', 
'{"hp": 40, "max_hp": 40, "attack": 8, "defense": 1, "speed": 3, "exp": 12}', NULL, NULL,
'[{"item": "bread", "rate": 40, "min": 1, "max": 2}]', 7, 30, 101, 1),

-- 森林NPC
(10, '猎人汤姆', 'npc', '在森林入口巡逻的猎人。', NULL,
'{"greeting": "小心森林里的野兽！", "options": [{"type": "quest", "label": "接受狩猎任务"}, {"type": "talk", "label": "询问森林情况"}]}',
'{"quest_giver": [3]}', NULL, 11, 0, 10, 1),

(15, '神秘老人', 'npc', '古树下的神秘老人，似乎知道很多秘密。', NULL,
'{"greeting": "年轻人，你找到这里来了...", "options": [{"type": "quest", "label": "询问洞穴"}, {"type": "talk", "label": "请教修炼"}]}',
'{"quest_giver": [5]}', NULL, 14, 0, 15, 1);

-- 怪物
INSERT INTO `npc` (`id`, `name`, `type`, `description`, `attributes_json`, `dialog_json`, `events_json`, `drops_json`, `map_id`, `respawn_time`, `sort_order`, `status`) VALUES
(11, '野兔', 'monster', '森林里的野兔，胆小但数量众多。', 
'{"hp": 30, "max_hp": 30, "attack": 3, "defense": 1, "speed": 12, "exp": 10}', NULL, NULL,
'[{"item": "rabbit_fur", "rate": 50, "min": 1, "max": 2}, {"item": "bread", "rate": 10, "min": 1, "max": 1}]', 11, 30, 20, 1),

(12, '野狼', 'monster', '森林中的野狼，有一定攻击力。',
'{"hp": 80, "max_hp": 80, "attack": 12, "defense": 5, "speed": 15, "exp": 30}', NULL, NULL,
'[{"item": "wolf_fang", "rate": 40, "min": 1, "max": 2}, {"item": "hp_potion_s", "rate": 15, "min": 1, "max": 1}]', 12, 60, 21, 1),

(13, '森林熊', 'monster', '森林深处的巨熊，非常危险。',
'{"hp": 200, "max_hp": 200, "attack": 25, "defense": 15, "speed": 8, "exp": 80}', NULL, NULL,
'[{"item": "bear_paw", "rate": 30, "min": 1, "max": 1}, {"item": "hp_potion_m", "rate": 20, "min": 1, "max": 1}]', 13, 120, 22, 1),

(14, '毒蛇', 'monster', '森林中的毒蛇，攻击带有毒素。',
'{"hp": 50, "max_hp": 50, "attack": 15, "defense": 3, "speed": 18, "exp": 25}', NULL,
'{"poison": {"damage": 5, "duration": 3}}',
'[{"item": "mp_potion_s", "rate": 20, "min": 1, "max": 1}]', 12, 45, 23, 1),

-- 洞穴怪物
(30, '洞穴蝙蝠', 'monster', '洞穴中的蝙蝠群。',
'{"hp": 40, "max_hp": 40, "attack": 8, "defense": 2, "speed": 20, "exp": 15}', NULL, NULL,
'[{"item": "magic_crystal", "rate": 5, "min": 1, "max": 1}]', 31, 30, 30, 1),

(31, '石像鬼', 'monster', '守护洞穴的石像鬼。',
'{"hp": 150, "max_hp": 150, "attack": 20, "defense": 25, "speed": 5, "exp": 60}', NULL, NULL,
'[{"item": "iron_ore", "rate": 40, "min": 1, "max": 3}]', 32, 90, 31, 1),

(32, '水元素', 'monster', '地下河中的水元素生物。',
'{"hp": 120, "max_hp": 120, "attack": 18, "magic_attack": 22, "defense": 10, "magic_defense": 20, "speed": 12, "exp": 55}', NULL, NULL,
'[{"item": "sapphire", "rate": 10, "min": 1, "max": 1}, {"item": "mp_potion_m", "rate": 25, "min": 1, "max": 1}]', 32, 90, 32, 1),

-- Boss
(33, '洞穴守护者', 'boss', '守护宝藏室的远古守护者，实力强大。',
'{"hp": 1000, "max_hp": 1000, "attack": 45, "magic_attack": 35, "defense": 30, "magic_defense": 25, "speed": 10, "exp": 500}', NULL,
'{"boss": true, "skills": ["heavy_strike", "war_cry"]}',
'[{"item": "mystery_key", "rate": 100, "min": 1, "max": 1}, {"item": "mithril_ore", "rate": 50, "min": 2, "max": 5}, {"item": "ruby", "rate": 30, "min": 1, "max": 1}]', 33, 600, 40, 1);

-- 王城NPC
INSERT INTO `npc` (`id`, `name`, `type`, `description`, `attributes_json`, `dialog_json`, `events_json`, `drops_json`, `map_id`, `respawn_time`, `sort_order`, `status`) VALUES
(20, '城门守卫', 'npc', '守护王城大门的士兵。', NULL,
'{"greeting": "欢迎来到艾尔王城！请遵守城内秩序。", "options": [{"type": "talk", "label": "询问城内情况"}]}',
NULL, NULL, 21, 0, 50, 1),

(21, '武器商人', 'npc', '商业街的武器商人，出售高级武器。', NULL,
'{"greeting": "最好的武器都在这里！", "options": [{"type": "shop", "label": "购买武器"}]}',
'{"shop": {"items": ["steel_sword", "great_sword", "long_bow", "sage_staff", "iron_armor", "iron_helm", "iron_shield"]}}', NULL, 22, 0, 51, 1),

(22, '药剂师', 'npc', '商业街的药剂师，出售各种药水。', NULL,
'{"greeting": "需要药水吗？我这里应有尽有！", "options": [{"type": "shop", "label": "购买药水"}]}',
'{"shop": {"items": ["hp_potion_m", "hp_potion_l", "mp_potion_m", "mp_potion_l", "str_potion", "def_potion", "agi_potion"]}}', NULL, 22, 0, 52, 1),

(23, '饰品商人', 'npc', '出售各种饰品的神秘商人。', NULL,
'{"greeting": "这些饰品都有神奇的力量...", "options": [{"type": "shop", "label": "购买饰品"}]}',
'{"shop": {"items": ["hp_amulet", "mp_amulet", "str_ring", "agi_ring"]}}', NULL, 22, 0, 53, 1),

(24, '公会接待员', 'npc', '冒险者公会的接待员。', NULL,
'{"greeting": "欢迎来到冒险者公会！有什么可以帮您的？", "options": [{"type": "quest", "label": "查看任务"}, {"type": "talk", "label": "了解公会"}]}',
'{"quest_giver": [4, 6, 7]}', NULL, 23, 0, 54, 1),

(25, '公会会长', 'npc', '冒险者公会的会长，一位退役的传奇冒险者。', NULL,
'{"greeting": "年轻人，想成为真正的冒险者吗？", "options": [{"type": "quest", "label": "接受挑战"}, {"type": "talk", "label": "请教经验"}]}',
'{"quest_giver": [8]}', NULL, 23, 0, 55, 1),

(26, '旅馆老板', 'npc', '王城旅馆的老板。', NULL,
'{"greeting": "欢迎入住！需要休息吗？", "options": [{"type": "rest", "label": "休息(50金币)"}, {"type": "talk", "label": "打听消息"}]}',
'{"inn": {"cost": 50, "heal": "full"}}', NULL, 24, 0, 56, 1);

-- =====================================================
-- 11. 任务系统
-- =====================================================
INSERT INTO `quest` (`id`, `name`, `description`, `type`, `level_required`, `pre_quest_id`, `conditions_json`, `rewards_json`, `npc_id`, `sort_order`, `status`) VALUES
-- 新手村任务线
(1, '初出茅庐', '村长希望你能先熟悉一下村子的环境，和村里的各位打个招呼。', 'main', 1, NULL,
'{"talk": [2, 3, 4]}',
'{"exp": 50, "gold": 50, "items": [{"code": "hp_potion_s", "quantity": 5}]}', 1, 1, 1),

(2, '前往王城', '村长给了你一封推荐信，希望你能带去王城的冒险者公会。', 'main', 3, 1,
'{"deliver": {"item": "village_letter", "npc": 24}}',
'{"exp": 200, "gold": 100}', 1, 2, 1),

-- 狩猎任务
(3, '野兔狩猎', '猎人汤姆希望你能帮忙清理一些森林入口的野兔。', 'side', 2, NULL,
'{"kill": {"target": 11, "count": 5}}',
'{"exp": 80, "gold": 30, "items": [{"code": "hp_potion_s", "quantity": 3}]}', 10, 10, 1),

(4, '狼群威胁', '森林中的狼群最近变得很活跃，需要有人去处理。', 'side', 5, NULL,
'{"kill": {"target": 12, "count": 3}}',
'{"exp": 150, "gold": 80, "items": [{"code": "leather_armor", "quantity": 1}]}', 24, 11, 1),

-- 洞穴任务线
(5, '古树的秘密', '神秘老人告诉你古树下有一个洞穴，里面藏着宝藏。', 'main', 10, 2,
'{"explore": {"map": 31}}',
'{"exp": 300, "gold": 200}', 15, 20, 1),

(6, '洞穴探索', '公会希望有人能探索神秘洞穴并带回情报。', 'side', 12, 5,
'{"explore": {"map": 32}}',
'{"exp": 400, "gold": 300, "items": [{"code": "hp_potion_l", "quantity": 3}]}', 24, 21, 1),

(7, '击败守护者', '传说洞穴深处有一个强大的守护者，击败它就能获得宝藏。', 'main', 18, 6,
'{"kill": {"target": 33, "count": 1}}',
'{"exp": 1000, "gold": 1000, "items": [{"code": "mithril_sword", "quantity": 1}]}', 24, 22, 1),

-- 日常任务
(8, '公会试炼', '公会会长设置的试炼，证明你的实力。', 'daily', 10, NULL,
'{"kill": {"target": 13, "count": 2}}',
'{"exp": 200, "gold": 150}', 25, 30, 1),

-- 新手村任务
(10, '训练场试炼', '训练师杰克希望你能在训练场击败3个训练木桩，证明你的实力。', 'main', 1, NULL,
'{"kill": {"target": 100, "count": 3}}',
'{"exp": 30, "gold": 20, "items": [{"code": "hp_potion_s", "quantity": 3}]}', 4, 0, 1),

(11, '农田害虫', '村西农田出现了稻草人作乱，请帮忙清理2个稻草人。', 'side', 1, NULL,
'{"kill": {"target": 101, "count": 2}}',
'{"exp": 25, "gold": 15}', 1, 1, 1);

-- =====================================================
-- 12. 页面模板
-- =====================================================
INSERT INTO `page_template` (`code`, `name`, `content`, `variables_json`, `is_system`, `description`, `status`) VALUES
('game_main', '游戏主页', 
'【{{game_name}}】

📍 当前位置：{{current_map}}

{{map_description}}

━━━━━━━━━━━━━━━━━━━━
可用操作：
{{actions}}
━━━━━━━━━━━━━━━━━━━━', 
'["game_name", "current_map", "map_description", "actions"]', 1, '游戏主界面', 1),

('player_status', '玩家状态', 
'【{{nickname}}】 Lv.{{level}} {{class}}

━━━━ 生命状态 ━━━━
❤️ HP: {{hp}} / {{max_hp}}
💧 MP: {{mp}} / {{max_mp}}

━━━━ 战斗属性 ━━━━
⚔️ 攻击: {{attack}}  |  🛡️ 防御: {{defense}}
✨ 魔攻: {{magic_attack}}  |  🔮 魔防: {{magic_defense}}
💨 速度: {{speed}}  |  🎯 暴击: {{critical}}%

━━━━ 基础属性 ━━━━
💪 力量: {{str}}  |  ❤️ 体质: {{vit}}
🏃 敏捷: {{agi}}  |  📚 智力: {{int}}

━━━━ 其他信息 ━━━━
📊 经验: {{exp}} / {{next_level_exp}}
💰 金币: {{gold}}', 
'["nickname", "level", "class", "hp", "max_hp", "mp", "max_mp", "attack", "defense", "magic_attack", "magic_defense", "speed", "critical", "str", "vit", "agi", "int", "exp", "next_level_exp", "gold"]', 1, '玩家状态页面', 1),

('inventory', '背包', 
'【🎒 背包】

💰 金币: {{gold}}

━━━━ 物品列表 ━━━━
{{item_list}}

━━━━━━━━━━━━━━━━━━━━
提示：点击物品可以使用或查看详情', 
'["item_list", "gold"]', 1, '背包页面', 1),

('quest_list', '任务列表', 
'【📜 任务】

━━━━ 进行中 ━━━━
{{active_quests}}

━━━━ 已完成 ━━━━
{{completed_quests}}

━━━━ 可接取 ━━━━
{{available_quests}}', 
'["active_quests", "completed_quests", "available_quests"]', 1, '任务列表页面', 1),

('battle', '战斗界面', 
'【⚔️ 战斗】

{{player_name}} VS {{enemy_name}}

━━━━ 状态 ━━━━
你: HP {{player_hp}}/{{player_max_hp}} | MP {{player_mp}}/{{player_max_mp}}
敌: HP {{enemy_hp}}/{{enemy_max_hp}}

━━━━ 战斗记录 ━━━━
{{battle_log}}

━━━━ 可用技能 ━━━━
{{skills}}', 
'["player_name", "enemy_name", "player_hp", "player_max_hp", "player_mp", "player_max_mp", "enemy_hp", "enemy_max_hp", "battle_log", "skills"]', 1, '战斗界面', 1),

('shop', '商店', 
'【🏪 {{shop_name}}】

{{shop_greeting}}

━━━━ 商品列表 ━━━━
{{item_list}}

━━━━━━━━━━━━━━━━━━━━
💰 你的金币: {{gold}}', 
'["shop_name", "shop_greeting", "item_list", "gold"]', 1, '商店页面', 1),

('skill_list', '技能列表', 
'【✨ 技能】

━━━━ 已学技能 ━━━━
{{learned_skills}}

━━━━ 可学技能 ━━━━
{{available_skills}}', 
'["learned_skills", "available_skills"]', 1, '技能列表页面', 1);

-- =====================================================
-- 13. 公共事件
-- =====================================================
INSERT INTO `public_event` (`name`, `code`, `trigger_type`, `trigger_condition`, `conditions_json`, `actions_json`, `description`, `sort_order`, `status`) VALUES
('新手礼包', 'newbie_gift', 'auto', 'player.level == 1 && !player.received_newbie_gift',
'{"level": 1}',
'[{"type": "give_item", "item_code": "hp_potion_s", "quantity": 10}, {"type": "give_item", "item_code": "mp_potion_s", "quantity": 5}, {"type": "give_item", "item_code": "wood_sword", "quantity": 1}, {"type": "give_gold", "amount": 100}, {"type": "set_flag", "flag": "received_newbie_gift", "value": true}]',
'新玩家首次登录时赠送新手礼包', 1, 1),

('升级奖励', 'level_up_reward', 'condition', 'player.just_leveled_up',
NULL,
'[{"type": "heal", "target": "hp", "value": "max_hp"}, {"type": "heal", "target": "mp", "value": "max_mp"}, {"type": "show_message", "message": "恭喜升级！生命和魔法已完全恢复！"}]',
'玩家升级时自动恢复满状态', 2, 1),

('发现洞穴', 'discover_cave', 'manual', '',
'{"map": 14, "level": 10}',
'[{"type": "show_dialog", "title": "发现洞穴", "content": "你在古树下发现了一个隐藏的洞穴入口..."}, {"type": "unlock_map", "map_id": 30}]',
'在古树下发现神秘洞穴', 3, 1),

('Boss战前提示', 'boss_warning', 'auto', 'player.current_map == 33',
'{"map": 33}',
'[{"type": "show_dialog", "title": "危险警告", "content": "前方有强大的敌人！确保你已经做好充分准备。"}]',
'进入Boss房间时的警告', 4, 1),

('每日登录', 'daily_login', 'auto', 'is_new_day',
NULL,
'[{"type": "give_gold", "amount": 50}, {"type": "give_item", "item_code": "hp_potion_s", "quantity": 3}, {"type": "show_message", "message": "每日登录奖励：50金币 + 3瓶小型生命药水"}]',
'每日首次登录奖励', 5, 1);

-- =====================================================
-- 完成初始化
-- =====================================================
SET FOREIGN_KEY_CHECKS = 1;

-- 显示初始化完成信息
SELECT '数据库初始化完成！' AS message;
SELECT COUNT(*) AS '属性数量' FROM attribute_def;
SELECT COUNT(*) AS '装备类别数量' FROM equipment_category;
SELECT COUNT(*) AS '技能数量' FROM skill;
SELECT COUNT(*) AS '地图数量' FROM map;
SELECT COUNT(*) AS '物品数量' FROM item;
SELECT COUNT(*) AS 'NPC数量' FROM npc;
SELECT COUNT(*) AS '任务数量' FROM quest;
SELECT COUNT(*) AS '页面模板数量' FROM page_template;
SELECT COUNT(*) AS '公共事件数量' FROM public_event;
