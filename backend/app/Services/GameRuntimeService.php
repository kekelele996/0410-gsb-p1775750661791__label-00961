<?php

namespace App\Services;

use App\Core\FormulaEngine;
use App\Core\TemplateEngine;
use App\Repositories\PlayerRepository;
use App\Repositories\MapRepository;
use App\Repositories\NpcRepository;
use App\Repositories\ItemRepository;
use App\Repositories\SkillRepository;
use App\Repositories\QuestRepository;
use App\Repositories\GameInfoRepository;
use App\Repositories\AttributeRepository;
use App\Repositories\EventRepository;

/**
 * 游戏运行时服务
 * 处理玩家游戏过程中的所有核心逻辑
 */
class GameRuntimeService
{
    private FormulaEngine $formula;
    private TemplateEngine $template;
    private PlayerRepository $playerRepo;
    private MapRepository $mapRepo;
    private NpcRepository $npcRepo;
    private ItemRepository $itemRepo;
    private SkillRepository $skillRepo;
    private QuestRepository $questRepo;
    private GameInfoRepository $gameInfoRepo;
    private AttributeRepository $attrRepo;
    private EventRepository $eventRepo;
    
    private ?array $gameInfo = null;
    private array $attributeDefs = [];

    public function __construct()
    {
        $this->formula = new FormulaEngine();
        $this->template = new TemplateEngine();
        $this->playerRepo = new PlayerRepository();
        $this->mapRepo = new MapRepository();
        $this->npcRepo = new NpcRepository();
        $this->itemRepo = new ItemRepository();
        $this->skillRepo = new SkillRepository();
        $this->questRepo = new QuestRepository();
        $this->gameInfoRepo = new GameInfoRepository();
        $this->attrRepo = new AttributeRepository();
        $this->eventRepo = new EventRepository();
    }

    /**
     * 获取游戏信息
     */
    public function getGameInfo(): array
    {
        if ($this->gameInfo === null) {
            $this->gameInfo = $this->gameInfoRepo->find(1) ?? [
                'name' => '未命名游戏',
                'description' => '',
                'level_formula' => 'exp >= level * 100'
            ];
        }
        return $this->gameInfo;
    }

    /**
     * 获取属性定义
     */
    public function getAttributeDefs(): array
    {
        if (empty($this->attributeDefs)) {
            $attrs = $this->attrRepo->all();
            foreach ($attrs as $attr) {
                $this->attributeDefs[$attr['code']] = $attr;
            }
        }
        return $this->attributeDefs;
    }

    /**
     * 初始化新玩家
     */
    public function initializePlayer(int $playerId): array
    {
        $player = $this->playerRepo->find($playerId);
        if (!$player) {
            throw new \RuntimeException("Player not found: {$playerId}");
        }

        // 初始化属性
        $attributes = [];
        foreach ($this->getAttributeDefs() as $code => $def) {
            $attributes[$code] = (int) ($def['default_value'] ?? 0);
        }

        // 计算等级相关属性
        $attributes = $this->calculateAttributes($attributes, $player['level'] ?? 1);

        // 设置初始地图
        $gameInfo = $this->getGameInfo();
        $settings = is_string($gameInfo['settings_json']) 
            ? json_decode($gameInfo['settings_json'], true) 
            : ($gameInfo['settings_json'] ?? []);
        $startMapId = $settings['start_map'] ?? 1;

        // 初始化新手礼包物品
        $starterItems = $this->getStarterItems();

        $this->playerRepo->update($playerId, [
            'attributes_json' => json_encode($attributes, JSON_UNESCAPED_UNICODE),
            'inventory_json' => json_encode($starterItems, JSON_UNESCAPED_UNICODE),
            'current_map_id' => $startMapId
        ]);

        return $this->getPlayerState($playerId);
    }

    /**
     * 获取新手初始物品
     */
    private function getStarterItems(): array
    {
        $items = [];
        
        // 新手礼包：小型生命药水x10, 小型魔法药水x5, 木剑x1, 面包x5
        $starterItemCodes = [
            ['code' => 'hp_potion_s', 'quantity' => 10],
            ['code' => 'mp_potion_s', 'quantity' => 5],
            ['code' => 'wood_sword', 'quantity' => 1],
            ['code' => 'bread', 'quantity' => 5],
        ];
        
        foreach ($starterItemCodes as $starter) {
            $item = $this->itemRepo->findByCode($starter['code']);
            if ($item) {
                $items[] = [
                    'item_id' => $item['id'],
                    'code' => $starter['code'],
                    'name' => $item['name'],
                    'quantity' => $starter['quantity']
                ];
            }
        }
        
        return $items;
    }

    /**
     * 获取玩家完整状态
     */
    public function getPlayerState(int $playerId): array
    {
        $player = $this->playerRepo->find($playerId);
        if (!$player) {
            throw new \RuntimeException("Player not found: {$playerId}");
        }

        $player['attributes'] = json_decode($player['attributes_json'] ?? '{}', true);
        $player['inventory'] = json_decode($player['inventory_json'] ?? '[]', true);
        unset($player['attributes_json'], $player['inventory_json']);

        return $player;
    }


    /**
     * 计算玩家属性（应用公式）
     */
    public function calculateAttributes(array $baseAttributes, int $level): array
    {
        $result = $baseAttributes;
        
        foreach ($this->getAttributeDefs() as $code => $def) {
            if (!empty($def['formula'])) {
                $base = $baseAttributes[$code] ?? (int) $def['default_value'];
                $result[$code] = $this->formula->calculateAttribute(
                    $def['formula'],
                    $base,
                    $level,
                    $baseAttributes
                );
            }
        }
        
        return $result;
    }

    /**
     * 检查并处理升级
     */
    public function checkAndLevelUp(int $playerId): array
    {
        $player = $this->getPlayerState($playerId);
        $gameInfo = $this->getGameInfo();
        $levelFormula = $gameInfo['level_formula'] ?? 'exp >= level * 100';
        $maxLevel = $gameInfo['settings_json']['max_level'] ?? 100;
        
        $leveledUp = false;
        $oldLevel = $player['level'];
        
        while ($player['level'] < $maxLevel && 
               $this->formula->checkLevelUp($levelFormula, $player['level'], $player['exp'])) {
            $player['level']++;
            $leveledUp = true;
        }
        
        if ($leveledUp) {
            // 重新计算属性
            $player['attributes'] = $this->calculateAttributes($player['attributes'], $player['level']);
            
            // 升级时恢复HP/MP
            if (isset($player['attributes']['max_hp'])) {
                $player['attributes']['hp'] = $player['attributes']['max_hp'];
            }
            if (isset($player['attributes']['max_mp'])) {
                $player['attributes']['mp'] = $player['attributes']['max_mp'];
            }
            
            $this->playerRepo->update($playerId, [
                'level' => $player['level'],
                'attributes_json' => json_encode($player['attributes'], JSON_UNESCAPED_UNICODE)
            ]);
        }
        
        return [
            'leveled_up' => $leveledUp,
            'old_level' => $oldLevel,
            'new_level' => $player['level'],
            'player' => $player
        ];
    }

    /**
     * 使用物品
     */
    public function useItem(int $playerId, string $itemCode): array
    {
        $player = $this->getPlayerState($playerId);
        $item = $this->itemRepo->findByCode($itemCode);
        
        if (!$item) {
            return ['success' => false, 'message' => '物品不存在'];
        }
        
        // 检查背包中是否有该物品
        $inventory = $player['inventory'];
        $itemIndex = null;
        foreach ($inventory as $index => $invItem) {
            if ($invItem['item_id'] == $item['id']) {
                $itemIndex = $index;
                break;
            }
        }
        
        if ($itemIndex === null || $inventory[$itemIndex]['quantity'] <= 0) {
            return ['success' => false, 'message' => '你没有这个物品'];
        }
        
        // 应用物品效果
        $effects = [];
        if (!empty($item['effect_formula'])) {
            $effects = $this->formula->evaluateItemEffect(
                $item['effect_formula'],
                $player['attributes']
            );
            
            foreach ($effects as $attr => $change) {
                if (isset($player['attributes'][$attr])) {
                    $player['attributes'][$attr] += $change;
                    
                    // 限制不超过最大值
                    $maxAttr = "max_{$attr}";
                    if (isset($player['attributes'][$maxAttr])) {
                        $player['attributes'][$attr] = min(
                            $player['attributes'][$attr],
                            $player['attributes'][$maxAttr]
                        );
                    }
                    
                    // 不能低于0
                    $player['attributes'][$attr] = max(0, $player['attributes'][$attr]);
                }
            }
        }
        
        // 减少物品数量
        $inventory[$itemIndex]['quantity']--;
        if ($inventory[$itemIndex]['quantity'] <= 0) {
            array_splice($inventory, $itemIndex, 1);
        }
        
        // 保存
        $this->playerRepo->update($playerId, [
            'attributes_json' => json_encode($player['attributes'], JSON_UNESCAPED_UNICODE),
            'inventory_json' => json_encode($inventory, JSON_UNESCAPED_UNICODE)
        ]);
        
        return [
            'success' => true,
            'message' => "使用了 {$item['name']}",
            'effects' => $effects,
            'player' => $this->getPlayerState($playerId)
        ];
    }

    /**
     * 使用技能（战斗中）
     */
    public function useSkill(int $playerId, string $skillCode, array $target): array
    {
        $player = $this->getPlayerState($playerId);
        $skill = $this->skillRepo->findByCode($skillCode);
        
        if (!$skill) {
            return ['success' => false, 'message' => '技能不存在'];
        }
        
        // 计算消耗
        $costFormula = $skill['cost_formula'] ?: '0';
        $costTarget = $skill['cost_target'] ?: 'mp';
        $cost = $this->formula->calculateSkillCost($costFormula, $player['attributes']);
        
        // 检查是否有足够资源
        if ($cost > 0 && ($player['attributes'][$costTarget] ?? 0) < $cost) {
            return ['success' => false, 'message' => "{$costTarget}不足"];
        }
        
        // 扣除消耗
        if ($cost > 0) {
            $player['attributes'][$costTarget] -= $cost;
        }
        
        // 计算伤害
        $damage = 0;
        $damageFormula = $skill['damage_formula'];
        if (!empty($damageFormula)) {
            $damage = $this->formula->calculateSkillDamage(
                $damageFormula,
                $player['attributes'],
                $target['attributes'] ?? $target
            );
        }
        
        // 应用伤害到目标
        $damageTarget = $skill['damage_target'] ?: 'hp';
        $targetHp = ($target['attributes'][$damageTarget] ?? $target[$damageTarget] ?? 0) - $damage;
        $targetHp = max(0, $targetHp);
        
        // 保存玩家状态
        $this->playerRepo->update($playerId, [
            'attributes_json' => json_encode($player['attributes'], JSON_UNESCAPED_UNICODE)
        ]);
        
        return [
            'success' => true,
            'skill' => $skill['name'],
            'cost' => $cost,
            'cost_target' => $costTarget,
            'damage' => $damage,
            'damage_target' => $damageTarget,
            'target_remaining_hp' => $targetHp,
            'target_defeated' => $targetHp <= 0,
            'player' => $this->getPlayerState($playerId)
        ];
    }


    /**
     * 移动到地图
     */
    public function moveToMap(int $playerId, int $mapId): array
    {
        $player = $this->getPlayerState($playerId);
        $map = $this->mapRepo->find($mapId);
        
        if (!$map) {
            return ['success' => false, 'message' => '地图不存在'];
        }
        
        // 检查等级要求
        if (($map['level_required'] ?? 1) > $player['level']) {
            return [
                'success' => false,
                'message' => "需要等级 {$map['level_required']} 才能进入"
            ];
        }
        
        // 检查是否可以从当前地图到达
        $currentMap = $this->mapRepo->find($player['current_map_id']);
        $canMove = false;
        
        // 可以移动到子地图
        if ($map['parent_id'] == $player['current_map_id']) {
            $canMove = true;
        }
        // 可以移动到父地图
        elseif ($currentMap && $currentMap['parent_id'] == $mapId) {
            $canMove = true;
        }
        // 可以移动到同级地图
        elseif ($currentMap && $currentMap['parent_id'] == $map['parent_id']) {
            $canMove = true;
        }
        // 检查连接配置
        elseif ($currentMap) {
            $connections = json_decode($currentMap['connections_json'] ?? '[]', true);
            if (in_array($mapId, $connections)) {
                $canMove = true;
            }
        }
        
        if (!$canMove) {
            return ['success' => false, 'message' => '无法到达该地点'];
        }
        
        // 更新位置
        $this->playerRepo->update($playerId, ['current_map_id' => $mapId]);
        
        return [
            'success' => true,
            'message' => "你来到了 {$map['name']}",
            'map' => $map,
            'player' => $this->getPlayerState($playerId)
        ];
    }

    /**
     * 获取当前地图信息和可用操作
     */
    public function getCurrentMapState(int $playerId): array
    {
        $player = $this->getPlayerState($playerId);
        $playerLevel = $player['level'] ?? 1;
        $mapId = $player['current_map_id'] ?? 1;
        $map = $this->mapRepo->find($mapId);
        
        if (!$map) {
            $map = $this->mapRepo->find(1) ?? [
                'id' => 0,
                'name' => '未知地点',
                'description' => '你迷失了方向...'
            ];
        }
        
        // 获取地图中的NPC
        $npcs = $this->npcRepo->findByMapId($mapId);
        
        // 获取可移动的地图
        $childMaps = $this->mapRepo->findByParentId($mapId);
        $parentMap = $map['parent_id'] ? $this->mapRepo->find($map['parent_id']) : null;
        $siblingMaps = $map['parent_id'] ? $this->mapRepo->findByParentId($map['parent_id']) : [];
        
        // 构建可用操作
        $actions = [];
        
        // 记录已添加的地图ID，避免重复
        $addedMapIds = [$mapId];
        
        // NPC交互
        foreach ($npcs as $npc) {
            if ($npc['type'] === 'monster' || $npc['type'] === 'boss') {
                $actions[] = [
                    'type' => 'battle',
                    'label' => "攻击 {$npc['name']}",
                    'target_id' => $npc['id']
                ];
            } else {
                $actions[] = [
                    'type' => 'talk',
                    'label' => "与 {$npc['name']} 交谈",
                    'target_id' => $npc['id']
                ];
            }
        }
        
        // 移动选项 - 检查等级要求
        foreach ($childMaps as $child) {
            if ($child['status'] == 1 && !in_array($child['id'], $addedMapIds)) {
                $levelRequired = $child['level_required'] ?? 1;
                $canEnter = $playerLevel >= $levelRequired;
                $actions[] = [
                    'type' => 'move',
                    'label' => "前往 {$child['name']}" . ($canEnter ? '' : " (需要Lv.{$levelRequired})"),
                    'target_id' => $child['id'],
                    'locked' => !$canEnter,
                    'level_required' => $levelRequired
                ];
                $addedMapIds[] = $child['id'];
            }
        }
        
        if ($parentMap && $parentMap['status'] == 1 && !in_array($parentMap['id'], $addedMapIds)) {
            $levelRequired = $parentMap['level_required'] ?? 1;
            $canEnter = $playerLevel >= $levelRequired;
            $actions[] = [
                'type' => 'move',
                'label' => "返回 {$parentMap['name']}" . ($canEnter ? '' : " (需要Lv.{$levelRequired})"),
                'target_id' => $parentMap['id'],
                'locked' => !$canEnter,
                'level_required' => $levelRequired
            ];
            $addedMapIds[] = $parentMap['id'];
        }
        
        foreach ($siblingMaps as $sibling) {
            if ($sibling['id'] != $mapId && $sibling['status'] == 1 && !in_array($sibling['id'], $addedMapIds)) {
                $levelRequired = $sibling['level_required'] ?? 1;
                $canEnter = $playerLevel >= $levelRequired;
                $actions[] = [
                    'type' => 'move',
                    'label' => "前往 {$sibling['name']}" . ($canEnter ? '' : " (需要Lv.{$levelRequired})"),
                    'target_id' => $sibling['id'],
                    'locked' => !$canEnter,
                    'level_required' => $levelRequired
                ];
                $addedMapIds[] = $sibling['id'];
            }
        }
        
        // 处理地图连接（connections）- 可以连接到任意其他地图
        $connections = $map['connections'] ?? [];
        if (is_string($connections)) {
            $connections = json_decode($connections, true) ?: [];
        }
        
        foreach ($connections as $connectedMapId) {
            if (!in_array($connectedMapId, $addedMapIds)) {
                $connectedMap = $this->mapRepo->find($connectedMapId);
                if ($connectedMap && $connectedMap['status'] == 1) {
                    $levelRequired = $connectedMap['level_required'] ?? 1;
                    $canEnter = $playerLevel >= $levelRequired;
                    $actions[] = [
                        'type' => 'move',
                        'label' => "前往 {$connectedMap['name']}" . ($canEnter ? '' : " (需要Lv.{$levelRequired})"),
                        'target_id' => $connectedMap['id'],
                        'locked' => !$canEnter,
                        'level_required' => $levelRequired
                    ];
                    $addedMapIds[] = $connectedMap['id'];
                }
            }
        }
        
        // 如果当前地图是顶级地图（没有父地图），显示所有其他顶级地图
        if (!$map['parent_id']) {
            $topLevelMaps = $this->mapRepo->findByParentId(null);
            foreach ($topLevelMaps as $topMap) {
                if ($topMap['id'] != $mapId && $topMap['status'] == 1 && !in_array($topMap['id'], $addedMapIds)) {
                    $levelRequired = $topMap['level_required'] ?? 1;
                    $canEnter = $playerLevel >= $levelRequired;
                    $actions[] = [
                        'type' => 'move',
                        'label' => "前往 {$topMap['name']}" . ($canEnter ? '' : " (需要Lv.{$levelRequired})"),
                        'target_id' => $topMap['id'],
                        'locked' => !$canEnter,
                        'level_required' => $levelRequired
                    ];
                    $addedMapIds[] = $topMap['id'];
                }
            }
        }
        
        return [
            'map' => $map,
            'npcs' => $npcs,
            'actions' => $actions,
            'player' => $player
        ];
    }

    /**
     * 与NPC交谈
     */
    public function talkToNpc(int $playerId, int $npcId): array
    {
        $npc = $this->npcRepo->find($npcId);
        
        if (!$npc) {
            return ['success' => false, 'message' => 'NPC不存在'];
        }
        
        $dialog = json_decode($npc['dialog_json'] ?? '{}', true);
        $npcEvents = json_decode($npc['events_json'] ?? '{}', true);
        
        $response = [
            'success' => true,
            'npc' => $npc['name'],
            'message' => $dialog['greeting'] ?? '...',
            'options' => []
        ];
        
        // 优先使用 dialog_json 中的 options
        if (!empty($dialog['options'])) {
            $response['options'] = $dialog['options'];
        } else {
            // 兼容旧格式：如果是商店NPC
            if (!empty($dialog['shop']) || !empty($npcEvents['shop'])) {
                $response['options'][] = [
                    'type' => 'shop',
                    'label' => '查看商品'
                ];
            }
            
            // 如果有任务
            if (!empty($dialog['quest']) || !empty($npcEvents['quest_giver'])) {
                $response['options'][] = [
                    'type' => 'quest',
                    'label' => '查看任务'
                ];
            }
        }
        
        // 更新任务进度（对话）
        $this->updateQuestProgressTalk($playerId, $npcId);
        
        // 触发NPC关联的talk事件
        $eventResult = $this->triggerNpcEvents($playerId, $npcId, 'talk');
        if ($eventResult['triggered']) {
            $response['event_triggered'] = true;
            $response['event_rewards'] = $eventResult['rewards'];
            $response['event_messages'] = $eventResult['messages'];
        }
        
        return $response;
    }

    /**
     * 开始战斗
     */
    public function startBattle(int $playerId, int $npcId): array
    {
        $player = $this->getPlayerState($playerId);
        $npc = $this->npcRepo->find($npcId);
        
        if (!$npc) {
            return ['success' => false, 'message' => '目标不存在'];
        }
        
        // 检查是否可以战斗：monster/boss 类型，或者 NPC 有 battle 对话选项
        $canBattle = in_array($npc['type'], ['monster', 'boss']);
        
        if (!$canBattle) {
            // 检查 NPC 是否有切磋选项
            $dialog = json_decode($npc['dialog_json'] ?? '{}', true);
            $options = $dialog['options'] ?? [];
            foreach ($options as $opt) {
                if (($opt['type'] ?? '') === 'battle') {
                    $canBattle = true;
                    break;
                }
            }
        }
        
        if (!$canBattle) {
            return ['success' => false, 'message' => '无法与该目标战斗'];
        }
        
        $npcAttrs = json_decode($npc['attributes_json'] ?? '{}', true);
        
        // 如果是 NPC 类型且没有战斗属性，给一个默认属性（用于切磋）
        if (empty($npcAttrs) || !isset($npcAttrs['hp'])) {
            $npcAttrs = [
                'hp' => 100,
                'max_hp' => 100,
                'attack' => 15,
                'defense' => 10,
                'speed' => 10,
                'exp' => 0  // 切磋不给经验
            ];
        }
        
        // 获取玩家技能
        $skills = $this->skillRepo->all();
        $activeSkills = array_filter($skills, fn($s) => $s['type'] === 'active' && $s['status'] == 1);
        
        return [
            'success' => true,
            'battle_id' => uniqid('battle_'),
            'player' => $player,
            'enemy' => [
                'id' => $npc['id'],
                'name' => $npc['name'],
                'type' => $npc['type'],
                'attributes' => $npcAttrs
            ],
            'skills' => array_values($activeSkills),
            'log' => ["战斗开始！你遇到了 {$npc['name']}"]
        ];
    }

    /**
     * 战斗回合
     */
    public function battleTurn(int $playerId, string $skillCode, array $enemyState): array
    {
        // 玩家攻击
        $playerResult = $this->useSkill($playerId, $skillCode, $enemyState);
        
        if (!$playerResult['success']) {
            return $playerResult;
        }
        
        $log = ["{$playerResult['skill']} 造成了 {$playerResult['damage']} 点伤害"];
        
        // 检查敌人是否被击败
        if ($playerResult['target_defeated']) {
            // 获取经验和掉落
            $exp = $enemyState['attributes']['exp'] ?? 10;
            $player = $playerResult['player'];
            $player['exp'] += $exp;
            
            $this->playerRepo->update($playerId, ['exp' => $player['exp']]);
            
            // 检查升级
            $levelResult = $this->checkAndLevelUp($playerId);
            
            $log[] = "你击败了敌人！获得 {$exp} 经验值";
            
            if ($levelResult['leveled_up']) {
                $log[] = "恭喜！你升级到了 {$levelResult['new_level']} 级！";
            }
            
            // 处理掉落物品
            $drops = $this->processDrops($playerId, $enemyState);
            if (!empty($drops['items'])) {
                foreach ($drops['items'] as $drop) {
                    $log[] = "获得了 {$drop['name']} x{$drop['quantity']}";
                }
            }
            if ($drops['gold'] > 0) {
                $log[] = "获得了 {$drops['gold']} 金币";
            }
            
            // 更新任务进度
            $this->updateQuestProgressKill($playerId, $enemyState['id']);
            
            // 触发NPC关联的defeat事件
            $npcId = $enemyState['id'] ?? null;
            $eventRewards = [];
            if ($npcId) {
                $eventResult = $this->triggerNpcEvents($playerId, $npcId, 'defeat');
                if ($eventResult['triggered']) {
                    foreach ($eventResult['messages'] as $msg) {
                        $log[] = "【事件】{$msg}";
                    }
                    $eventRewards = $eventResult['rewards'];
                }
            }
            
            return [
                'success' => true,
                'battle_ended' => true,
                'victory' => true,
                'exp_gained' => $exp,
                'leveled_up' => $levelResult['leveled_up'],
                'new_level' => $levelResult['new_level'],
                'drops' => $drops,
                'event_rewards' => $eventRewards,
                'log' => $log,
                'player' => $this->getPlayerState($playerId)
            ];
        }
        
        // 敌人反击
        $enemyDamage = max(1, ($enemyState['attributes']['attack'] ?? 10) - ($playerResult['player']['attributes']['defense'] ?? 0));
        $player = $playerResult['player'];
        $player['attributes']['hp'] -= $enemyDamage;
        
        $log[] = "{$enemyState['name']} 反击造成了 {$enemyDamage} 点伤害";
        
        // 检查玩家是否被击败
        if ($player['attributes']['hp'] <= 0) {
            $player['attributes']['hp'] = 0;
            $this->playerRepo->update($playerId, [
                'attributes_json' => json_encode($player['attributes'], JSON_UNESCAPED_UNICODE)
            ]);
            
            $log[] = "你被击败了...";
            
            return [
                'success' => true,
                'battle_ended' => true,
                'victory' => false,
                'log' => $log,
                'player' => $this->getPlayerState($playerId)
            ];
        }
        
        $this->playerRepo->update($playerId, [
            'attributes_json' => json_encode($player['attributes'], JSON_UNESCAPED_UNICODE)
        ]);
        
        return [
            'success' => true,
            'battle_ended' => false,
            'enemy_hp' => $playerResult['target_remaining_hp'],
            'log' => $log,
            'player' => $this->getPlayerState($playerId)
        ];
    }

    /**
     * 处理怪物掉落
     */
    private function processDrops(int $playerId, array $enemyState): array
    {
        $result = ['items' => [], 'gold' => 0];
        
        // 获取NPC的掉落配置
        $npcId = $enemyState['id'] ?? null;
        if (!$npcId) {
            return $result;
        }
        
        $npc = $this->npcRepo->find($npcId);
        if (!$npc) {
            return $result;
        }
        
        $dropsJson = $npc['drops_json'] ?? null;
        if (!$dropsJson) {
            return $result;
        }
        
        $drops = is_string($dropsJson) ? json_decode($dropsJson, true) : $dropsJson;
        if (!is_array($drops)) {
            return $result;
        }
        
        // 获取玩家当前背包
        $player = $this->getPlayerState($playerId);
        $inventory = $player['inventory'] ?? [];
        
        // 处理每个掉落项
        foreach ($drops as $drop) {
            $itemCode = $drop['item'] ?? null;
            $rate = $drop['rate'] ?? 0;
            $minQty = $drop['min'] ?? 1;
            $maxQty = $drop['max'] ?? 1;
            
            if (!$itemCode || $rate <= 0) {
                continue;
            }
            
            // 随机判断是否掉落
            if (mt_rand(1, 100) > $rate) {
                continue;
            }
            
            // 随机数量
            $quantity = mt_rand($minQty, $maxQty);
            
            // 获取物品信息
            $item = $this->itemRepo->findByCode($itemCode);
            if (!$item) {
                continue;
            }
            
            // 添加到背包
            $inventory = $this->addItemToInventory($inventory, $item, $quantity);
            
            $result['items'][] = [
                'code' => $itemCode,
                'name' => $item['name'],
                'quantity' => $quantity
            ];
        }
        
        // 金币掉落（基于怪物等级/经验）
        $baseGold = $enemyState['attributes']['exp'] ?? 10;
        $goldDrop = mt_rand((int)($baseGold * 0.5), (int)($baseGold * 1.5));
        if ($goldDrop > 0) {
            $result['gold'] = $goldDrop;
            // 更新玩家金币
            $currentGold = $player['attributes']['gold'] ?? 0;
            $player['attributes']['gold'] = $currentGold + $goldDrop;
        }
        
        // 保存背包和金币
        $this->playerRepo->update($playerId, [
            'inventory_json' => json_encode($inventory, JSON_UNESCAPED_UNICODE),
            'attributes_json' => json_encode($player['attributes'], JSON_UNESCAPED_UNICODE)
        ]);
        
        return $result;
    }

    /**
     * 添加物品到背包
     */
    private function addItemToInventory(array $inventory, array $item, int $quantity): array
    {
        $itemId = $item['id'];
        $stackable = $item['stackable'] ?? 1;
        $maxStack = $item['max_stack'] ?? 99;
        
        // 查找背包中是否已有该物品
        $found = false;
        foreach ($inventory as &$invItem) {
            if ($invItem['item_id'] == $itemId && $stackable) {
                // 可堆叠，增加数量
                $newQty = $invItem['quantity'] + $quantity;
                $invItem['quantity'] = min($newQty, $maxStack);
                $found = true;
                break;
            }
        }
        unset($invItem);
        
        // 如果没找到或不可堆叠，添加新条目
        if (!$found) {
            $inventory[] = [
                'item_id' => $itemId,
                'code' => $item['code'],
                'name' => $item['name'],
                'quantity' => min($quantity, $maxStack)
            ];
        }
        
        return $inventory;
    }

    /**
     * 渲染游戏页面
     */
    public function renderPage(int $playerId, string $pageType): string
    {
        $player = $this->getPlayerState($playerId);
        
        return match($pageType) {
            'status' => $this->template->renderPlayerStatus($player),
            'inventory' => $this->renderInventoryPage($player),
            'main' => $this->renderMainPage($playerId),
            default => "未知页面类型: {$pageType}"
        };
    }

    private function renderInventoryPage(array $player): string
    {
        $inventory = $player['inventory'] ?? [];
        $itemDetails = [];
        
        foreach ($inventory as $item) {
            $detail = $this->itemRepo->find($item['item_id']);
            if ($detail) {
                $itemDetails[$item['item_id']] = $detail;
            }
        }
        
        return $this->template->renderInventory(
            $inventory,
            $itemDetails,
            $player['attributes']['gold'] ?? 0
        );
    }

    private function renderMainPage(int $playerId): string
    {
        $state = $this->getCurrentMapState($playerId);
        
        return $this->template->renderGameMain(
            $this->getGameInfo(),
            $state['player'],
            $state['map'],
            $state['actions']
        );
    }

    /**
     * 获取商店物品列表
     */
    public function getShopItems(int $playerId, int $npcId): array
    {
        $npc = $this->npcRepo->find($npcId);
        
        if (!$npc) {
            return ['success' => false, 'message' => 'NPC不存在'];
        }
        
        // 商店配置可能在 dialog_json 或 events_json 中
        $dialog = json_decode($npc['dialog_json'] ?? '{}', true);
        $events = json_decode($npc['events_json'] ?? '{}', true);
        
        $shopConfig = $dialog['shop'] ?? $events['shop'] ?? null;
        
        if (empty($shopConfig)) {
            return ['success' => false, 'message' => '该NPC没有商店'];
        }
        
        $itemCodes = $shopConfig['items'] ?? [];
        
        $items = [];
        foreach ($itemCodes as $code) {
            $item = $this->itemRepo->findByCode($code);
            if ($item && $item['status'] == 1) {
                $items[] = [
                    'code' => $item['code'],
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'price_buy' => $item['price_buy'],
                    'price_sell' => $item['price_sell'],
                    'effect_formula' => $item['effect_formula'],
                    'attributes_json' => $item['attributes_json'],
                    'level_required' => $item['level_required']
                ];
            }
        }
        
        $player = $this->getPlayerState($playerId);
        
        return [
            'success' => true,
            'shop_name' => $npc['name'],
            'items' => $items,
            'player_gold' => $player['attributes']['gold'] ?? 0
        ];
    }

    /**
     * 购买物品
     */
    public function buyItem(int $playerId, int $npcId, string $itemCode, int $quantity = 1): array
    {
        if ($quantity < 1) {
            return ['success' => false, 'message' => '数量无效'];
        }
        
        // 验证商店
        $npc = $this->npcRepo->find($npcId);
        if (!$npc) {
            return ['success' => false, 'message' => 'NPC不存在'];
        }
        
        // 商店配置可能在 dialog_json 或 events_json 中
        $dialog = json_decode($npc['dialog_json'] ?? '{}', true);
        $events = json_decode($npc['events_json'] ?? '{}', true);
        $shopConfig = $dialog['shop'] ?? $events['shop'] ?? null;
        
        if (empty($shopConfig)) {
            return ['success' => false, 'message' => '该NPC没有商店'];
        }
        
        $shopItems = $shopConfig['items'] ?? [];
        if (!in_array($itemCode, $shopItems)) {
            return ['success' => false, 'message' => '该商店不出售此物品'];
        }
        
        // 获取物品信息
        $item = $this->itemRepo->findByCode($itemCode);
        if (!$item) {
            return ['success' => false, 'message' => '物品不存在'];
        }
        
        // 检查等级要求
        $player = $this->getPlayerState($playerId);
        if (($item['level_required'] ?? 1) > $player['level']) {
            return ['success' => false, 'message' => "需要等级 {$item['level_required']} 才能购买"];
        }
        
        // 计算总价
        $totalPrice = $item['price_buy'] * $quantity;
        $playerGold = $player['attributes']['gold'] ?? 0;
        
        if ($playerGold < $totalPrice) {
            return ['success' => false, 'message' => '金币不足'];
        }
        
        // 扣除金币
        $player['attributes']['gold'] = $playerGold - $totalPrice;
        
        // 添加物品到背包
        $inventory = $player['inventory'] ?? [];
        $inventory = $this->addItemToInventory($inventory, $item, $quantity);
        
        // 保存
        $this->playerRepo->update($playerId, [
            'attributes_json' => json_encode($player['attributes'], JSON_UNESCAPED_UNICODE),
            'inventory_json' => json_encode($inventory, JSON_UNESCAPED_UNICODE)
        ]);
        
        return [
            'success' => true,
            'message' => "购买了 {$item['name']} x{$quantity}",
            'item' => $item['name'],
            'quantity' => $quantity,
            'cost' => $totalPrice,
            'player_gold' => $player['attributes']['gold']
        ];
    }

    /**
     * 出售物品
     */
    public function sellItem(int $playerId, string $itemCode, int $quantity = 1): array
    {
        if ($quantity < 1) {
            return ['success' => false, 'message' => '数量无效'];
        }
        
        $player = $this->getPlayerState($playerId);
        $inventory = $player['inventory'] ?? [];
        
        // 查找背包中的物品
        $itemIndex = null;
        $invItem = null;
        foreach ($inventory as $index => $inv) {
            if ($inv['code'] === $itemCode) {
                $itemIndex = $index;
                $invItem = $inv;
                break;
            }
        }
        
        if ($itemIndex === null || !$invItem) {
            return ['success' => false, 'message' => '你没有这个物品'];
        }
        
        if ($invItem['quantity'] < $quantity) {
            return ['success' => false, 'message' => '物品数量不足'];
        }
        
        // 获取物品信息
        $item = $this->itemRepo->findByCode($itemCode);
        if (!$item) {
            return ['success' => false, 'message' => '物品不存在'];
        }
        
        // 检查是否可出售
        if ($item['price_sell'] <= 0) {
            return ['success' => false, 'message' => '该物品无法出售'];
        }
        
        // 计算收益
        $totalPrice = $item['price_sell'] * $quantity;
        
        // 增加金币
        $player['attributes']['gold'] = ($player['attributes']['gold'] ?? 0) + $totalPrice;
        
        // 减少物品数量
        $inventory[$itemIndex]['quantity'] -= $quantity;
        if ($inventory[$itemIndex]['quantity'] <= 0) {
            array_splice($inventory, $itemIndex, 1);
        }
        
        // 保存
        $this->playerRepo->update($playerId, [
            'attributes_json' => json_encode($player['attributes'], JSON_UNESCAPED_UNICODE),
            'inventory_json' => json_encode($inventory, JSON_UNESCAPED_UNICODE)
        ]);
        
        return [
            'success' => true,
            'message' => "出售了 {$item['name']} x{$quantity}，获得 {$totalPrice} 金币",
            'item' => $item['name'],
            'quantity' => $quantity,
            'earned' => $totalPrice,
            'player_gold' => $player['attributes']['gold']
        ];
    }

    /**
     * 获取玩家任务列表
     */
    public function getQuests(int $playerId): array
    {
        $player = $this->getPlayerState($playerId);
        $playerQuests = json_decode($player['quests_json'] ?? '{}', true);
        
        // 获取所有可用任务
        $allQuests = $this->questRepo->all();
        
        $available = [];
        $active = [];
        $completed = [];
        
        foreach ($allQuests as $quest) {
            if ($quest['status'] != 1) continue;
            
            $questId = $quest['id'];
            $questState = $playerQuests[$questId] ?? null;
            
            // 检查等级要求
            if (($quest['level_required'] ?? 1) > $player['level']) {
                continue;
            }
            
            // 检查前置任务
            if (!empty($quest['pre_quest_id'])) {
                $preQuestState = $playerQuests[$quest['pre_quest_id']] ?? null;
                if (!$preQuestState || $preQuestState['status'] !== 'completed') {
                    continue;
                }
            }
            
            $rewards = json_decode($quest['rewards_json'] ?? '{}', true);
            
            // 补充物品奖励的名称
            if (!empty($rewards['items'])) {
                foreach ($rewards['items'] as &$itemReward) {
                    $item = $this->itemRepo->findByCode($itemReward['code']);
                    if ($item) {
                        $itemReward['name'] = $item['name'];
                    } else {
                        $itemReward['name'] = $itemReward['code'];
                    }
                }
                unset($itemReward);
            }
            
            $questInfo = [
                'id' => $quest['id'],
                'name' => $quest['name'],
                'description' => $quest['description'],
                'type' => $quest['type'],
                'level_required' => $quest['level_required'],
                'conditions' => json_decode($quest['conditions_json'] ?? '{}', true),
                'rewards' => $rewards
            ];
            
            if ($questState) {
                $questInfo['progress'] = $questState['progress'] ?? [];
                
                if ($questState['status'] === 'completed') {
                    $completed[] = $questInfo;
                } else {
                    // 检查是否可以完成
                    $questInfo['can_complete'] = $this->checkQuestCompletion($player, $quest, $questState);
                    $active[] = $questInfo;
                }
            } else {
                $available[] = $questInfo;
            }
        }
        
        return [
            'available' => $available,
            'active' => $active,
            'completed' => $completed
        ];
    }

    /**
     * 接受任务
     */
    public function acceptQuest(int $playerId, int $questId): array
    {
        $player = $this->getPlayerState($playerId);
        $quest = $this->questRepo->find($questId);
        
        if (!$quest) {
            return ['success' => false, 'message' => '任务不存在'];
        }
        
        // 检查等级
        if (($quest['level_required'] ?? 1) > $player['level']) {
            return ['success' => false, 'message' => "需要等级 {$quest['level_required']} 才能接受此任务"];
        }
        
        // 检查前置任务
        $playerQuests = json_decode($player['quests_json'] ?? '{}', true);
        if (!empty($quest['pre_quest_id'])) {
            $preQuestState = $playerQuests[$quest['pre_quest_id']] ?? null;
            if (!$preQuestState || $preQuestState['status'] !== 'completed') {
                return ['success' => false, 'message' => '需要先完成前置任务'];
            }
        }
        
        // 检查是否已接受
        if (isset($playerQuests[$questId])) {
            return ['success' => false, 'message' => '你已经接受了这个任务'];
        }
        
        // 接受任务
        $playerQuests[$questId] = [
            'status' => 'active',
            'accepted_at' => date('Y-m-d H:i:s'),
            'progress' => []
        ];
        
        $this->playerRepo->update($playerId, [
            'quests_json' => json_encode($playerQuests, JSON_UNESCAPED_UNICODE)
        ]);
        
        return [
            'success' => true,
            'message' => "接受任务：{$quest['name']}",
            'quest' => [
                'id' => $quest['id'],
                'name' => $quest['name'],
                'description' => $quest['description']
            ]
        ];
    }

    /**
     * 完成任务
     */
    public function completeQuest(int $playerId, int $questId): array
    {
        $player = $this->getPlayerState($playerId);
        $quest = $this->questRepo->find($questId);
        
        if (!$quest) {
            return ['success' => false, 'message' => '任务不存在'];
        }
        
        $playerQuests = json_decode($player['quests_json'] ?? '{}', true);
        $questState = $playerQuests[$questId] ?? null;
        
        if (!$questState || $questState['status'] !== 'active') {
            return ['success' => false, 'message' => '你没有接受这个任务'];
        }
        
        // 检查任务是否完成
        if (!$this->checkQuestCompletion($player, $quest, $questState)) {
            return ['success' => false, 'message' => '任务条件尚未完成'];
        }
        
        // 发放奖励
        $rewards = json_decode($quest['rewards_json'] ?? '{}', true);
        $rewardMessages = [];
        
        // 经验奖励
        if (!empty($rewards['exp'])) {
            $player['exp'] += $rewards['exp'];
            $rewardMessages[] = "经验 +{$rewards['exp']}";
        }
        
        // 金币奖励
        if (!empty($rewards['gold'])) {
            $player['attributes']['gold'] = ($player['attributes']['gold'] ?? 0) + $rewards['gold'];
            $rewardMessages[] = "金币 +{$rewards['gold']}";
        }
        
        // 物品奖励
        $inventory = $player['inventory'] ?? [];
        if (!empty($rewards['items'])) {
            foreach ($rewards['items'] as $itemReward) {
                $item = $this->itemRepo->findByCode($itemReward['code']);
                if ($item) {
                    $inventory = $this->addItemToInventory($inventory, $item, $itemReward['quantity'] ?? 1);
                    $rewardMessages[] = "{$item['name']} x{$itemReward['quantity']}";
                }
            }
        }
        
        // 更新任务状态
        $playerQuests[$questId]['status'] = 'completed';
        $playerQuests[$questId]['completed_at'] = date('Y-m-d H:i:s');
        
        // 保存
        $this->playerRepo->update($playerId, [
            'exp' => $player['exp'],
            'attributes_json' => json_encode($player['attributes'], JSON_UNESCAPED_UNICODE),
            'inventory_json' => json_encode($inventory, JSON_UNESCAPED_UNICODE),
            'quests_json' => json_encode($playerQuests, JSON_UNESCAPED_UNICODE)
        ]);
        
        // 检查升级
        $levelResult = $this->checkAndLevelUp($playerId);
        
        return [
            'success' => true,
            'message' => "完成任务：{$quest['name']}",
            'rewards' => $rewardMessages,
            'leveled_up' => $levelResult['leveled_up'],
            'new_level' => $levelResult['new_level'],
            'player' => $this->getPlayerState($playerId)
        ];
    }

    /**
     * 检查任务是否可以完成
     */
    private function checkQuestCompletion(array $player, array $quest, array $questState): bool
    {
        $conditions = json_decode($quest['conditions_json'] ?? '{}', true);
        $progress = $questState['progress'] ?? [];
        
        // 击杀任务
        if (!empty($conditions['kill'])) {
            $targetId = $conditions['kill']['target'];
            $requiredCount = $conditions['kill']['count'];
            $currentCount = $progress['kill'][$targetId] ?? 0;
            if ($currentCount < $requiredCount) {
                return false;
            }
        }
        
        // 探索任务
        if (!empty($conditions['explore'])) {
            $targetMap = $conditions['explore']['map'];
            if (!in_array($targetMap, $progress['explored'] ?? [])) {
                return false;
            }
        }
        
        // 对话任务
        if (!empty($conditions['talk'])) {
            $targetNpcs = $conditions['talk'];
            $talkedNpcs = $progress['talked'] ?? [];
            foreach ($targetNpcs as $npcId) {
                if (!in_array($npcId, $talkedNpcs)) {
                    return false;
                }
            }
        }
        
        return true;
    }

    /**
     * 更新任务进度（击杀）
     */
    public function updateQuestProgressKill(int $playerId, int $npcId): void
    {
        $player = $this->playerRepo->find($playerId);
        $playerQuests = json_decode($player['quests_json'] ?? '{}', true);
        $updated = false;
        
        foreach ($playerQuests as $questId => &$questState) {
            if ($questState['status'] !== 'active') continue;
            
            $quest = $this->questRepo->find($questId);
            if (!$quest) continue;
            
            $conditions = json_decode($quest['conditions_json'] ?? '{}', true);
            if (!empty($conditions['kill']) && $conditions['kill']['target'] == $npcId) {
                if (!isset($questState['progress']['kill'])) {
                    $questState['progress']['kill'] = [];
                }
                $questState['progress']['kill'][$npcId] = ($questState['progress']['kill'][$npcId] ?? 0) + 1;
                $updated = true;
            }
        }
        
        if ($updated) {
            $this->playerRepo->update($playerId, [
                'quests_json' => json_encode($playerQuests, JSON_UNESCAPED_UNICODE)
            ]);
        }
    }

    /**
     * 更新任务进度（对话）
     */
    public function updateQuestProgressTalk(int $playerId, int $npcId): void
    {
        $player = $this->playerRepo->find($playerId);
        $playerQuests = json_decode($player['quests_json'] ?? '{}', true);
        $updated = false;
        
        foreach ($playerQuests as $questId => &$questState) {
            if ($questState['status'] !== 'active') continue;
            
            $quest = $this->questRepo->find($questId);
            if (!$quest) continue;
            
            $conditions = json_decode($quest['conditions_json'] ?? '{}', true);
            if (!empty($conditions['talk']) && in_array($npcId, $conditions['talk'])) {
                if (!isset($questState['progress']['talked'])) {
                    $questState['progress']['talked'] = [];
                }
                if (!in_array($npcId, $questState['progress']['talked'])) {
                    $questState['progress']['talked'][] = $npcId;
                    $updated = true;
                }
            }
        }
        
        if ($updated) {
            $this->playerRepo->update($playerId, [
                'quests_json' => json_encode($playerQuests, JSON_UNESCAPED_UNICODE)
            ]);
        }
    }

    /**
     * 触发事件
     * @param int $playerId 玩家ID
     * @param int $eventId 事件ID
     * @param array $context 上下文数据（如触发来源等）
     * @return array 执行结果
     */
    public function triggerEvent(int $playerId, int $eventId, array $context = []): array
    {
        $event = $this->eventRepo->find($eventId);
        if (!$event || $event['status'] != 1) {
            return ['success' => false, 'message' => '事件不存在或已禁用', 'rewards' => []];
        }

        $player = $this->getPlayerState($playerId);
        $rewards = [];
        $messages = [];

        // 检查执行条件
        $conditions = json_decode($event['conditions_json'] ?? '[]', true);
        if (!empty($conditions) && !$this->checkEventConditions($conditions, $player, $context)) {
            return ['success' => false, 'message' => '不满足执行条件', 'rewards' => []];
        }

        // 执行动作
        $actions = json_decode($event['actions_json'] ?? '[]', true);
        if (empty($actions)) {
            return ['success' => true, 'message' => '事件无动作', 'rewards' => []];
        }

        foreach ($actions as $action) {
            $result = $this->executeEventAction($playerId, $action, $context);
            if ($result['success']) {
                if (!empty($result['reward'])) {
                    $rewards[] = $result['reward'];
                }
                if (!empty($result['message'])) {
                    $messages[] = $result['message'];
                }
            }
        }

        return [
            'success' => true,
            'event_name' => $event['name'],
            'message' => implode('；', $messages) ?: '事件执行完成',
            'rewards' => $rewards,
            'player' => $this->getPlayerState($playerId)
        ];
    }

    /**
     * 检查事件执行条件
     */
    private function checkEventConditions(array $conditions, array $player, array $context): bool
    {
        foreach ($conditions as $condition) {
            $type = $condition['type'] ?? '';
            $value = $condition['value'] ?? 0;
            $operator = $condition['operator'] ?? '>=';

            switch ($type) {
                case 'level':
                    if (!$this->compareValue($player['level'], $operator, $value)) {
                        return false;
                    }
                    break;
                case 'gold':
                    $gold = $player['attributes']['gold'] ?? 0;
                    if (!$this->compareValue($gold, $operator, $value)) {
                        return false;
                    }
                    break;
                case 'has_item':
                    $itemCode = $condition['item_code'] ?? '';
                    $found = false;
                    foreach ($player['inventory'] ?? [] as $inv) {
                        if (($inv['code'] ?? '') === $itemCode && $inv['quantity'] >= $value) {
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) return false;
                    break;
            }
        }
        return true;
    }

    /**
     * 比较值
     */
    private function compareValue($actual, string $operator, $expected): bool
    {
        return match ($operator) {
            '>=' => $actual >= $expected,
            '>' => $actual > $expected,
            '<=' => $actual <= $expected,
            '<' => $actual < $expected,
            '==' => $actual == $expected,
            '!=' => $actual != $expected,
            default => $actual >= $expected
        };
    }

    /**
     * 执行事件动作
     */
    private function executeEventAction(int $playerId, array $action, array $context): array
    {
        $type = $action['type'] ?? '';
        
        switch ($type) {
            case 'give_item':
                return $this->actionGiveItem($playerId, $action);
            case 'give_gold':
                return $this->actionGiveGold($playerId, $action);
            case 'give_exp':
                return $this->actionGiveExp($playerId, $action);
            case 'heal':
                return $this->actionHeal($playerId, $action);
            case 'teleport':
                return $this->actionTeleport($playerId, $action);
            case 'show_dialog':
                return ['success' => true, 'message' => $action['text'] ?? ''];
            default:
                return ['success' => false, 'message' => "未知动作类型: {$type}"];
        }
    }

    /**
     * 动作：赠送物品
     */
    private function actionGiveItem(int $playerId, array $action): array
    {
        $itemCode = $action['item_code'] ?? '';
        $quantity = (int) ($action['quantity'] ?? 1);

        if (empty($itemCode)) {
            return ['success' => false, 'message' => '物品代码为空'];
        }

        $item = $this->itemRepo->findByCode($itemCode);
        if (!$item) {
            return ['success' => false, 'message' => "物品不存在: {$itemCode}"];
        }

        $player = $this->getPlayerState($playerId);
        $inventory = $player['inventory'] ?? [];
        $inventory = $this->addItemToInventory($inventory, $item, $quantity);

        $this->playerRepo->update($playerId, [
            'inventory_json' => json_encode($inventory, JSON_UNESCAPED_UNICODE)
        ]);

        return [
            'success' => true,
            'message' => "获得 {$item['name']} x{$quantity}",
            'reward' => ['type' => 'item', 'name' => $item['name'], 'quantity' => $quantity]
        ];
    }

    /**
     * 动作：赠送金币
     */
    private function actionGiveGold(int $playerId, array $action): array
    {
        $amount = (int) ($action['amount'] ?? 0);
        if ($amount <= 0) {
            return ['success' => false, 'message' => '金币数量无效'];
        }

        $player = $this->getPlayerState($playerId);
        $currentGold = $player['attributes']['gold'] ?? 0;
        $player['attributes']['gold'] = $currentGold + $amount;

        $this->playerRepo->update($playerId, [
            'attributes_json' => json_encode($player['attributes'], JSON_UNESCAPED_UNICODE)
        ]);

        return [
            'success' => true,
            'message' => "获得 {$amount} 金币",
            'reward' => ['type' => 'gold', 'amount' => $amount]
        ];
    }

    /**
     * 动作：赠送经验
     */
    private function actionGiveExp(int $playerId, array $action): array
    {
        $amount = (int) ($action['amount'] ?? 0);
        if ($amount <= 0) {
            return ['success' => false, 'message' => '经验数量无效'];
        }

        $player = $this->playerRepo->find($playerId);
        $newExp = ($player['exp'] ?? 0) + $amount;

        $this->playerRepo->update($playerId, ['exp' => $newExp]);

        // 检查升级
        $levelResult = $this->checkAndLevelUp($playerId);

        $message = "获得 {$amount} 经验";
        if ($levelResult['leveled_up']) {
            $message .= "，升级到 Lv.{$levelResult['new_level']}！";
        }

        return [
            'success' => true,
            'message' => $message,
            'reward' => ['type' => 'exp', 'amount' => $amount, 'leveled_up' => $levelResult['leveled_up']]
        ];
    }

    /**
     * 动作：治疗
     */
    private function actionHeal(int $playerId, array $action): array
    {
        $hpAmount = (int) ($action['hp'] ?? 0);
        $mpAmount = (int) ($action['mp'] ?? 0);
        $fullRestore = $action['full'] ?? false;

        $player = $this->getPlayerState($playerId);
        $attrs = $player['attributes'];

        if ($fullRestore) {
            if (isset($attrs['max_hp'])) $attrs['hp'] = $attrs['max_hp'];
            if (isset($attrs['max_mp'])) $attrs['mp'] = $attrs['max_mp'];
            $message = 'HP/MP 完全恢复';
        } else {
            if ($hpAmount > 0 && isset($attrs['hp'])) {
                $attrs['hp'] = min($attrs['hp'] + $hpAmount, $attrs['max_hp'] ?? $attrs['hp'] + $hpAmount);
            }
            if ($mpAmount > 0 && isset($attrs['mp'])) {
                $attrs['mp'] = min($attrs['mp'] + $mpAmount, $attrs['max_mp'] ?? $attrs['mp'] + $mpAmount);
            }
            $message = "恢复 HP+{$hpAmount} MP+{$mpAmount}";
        }

        $this->playerRepo->update($playerId, [
            'attributes_json' => json_encode($attrs, JSON_UNESCAPED_UNICODE)
        ]);

        return ['success' => true, 'message' => $message];
    }

    /**
     * 动作：传送
     */
    private function actionTeleport(int $playerId, array $action): array
    {
        $mapId = (int) ($action['map_id'] ?? 0);
        if ($mapId <= 0) {
            return ['success' => false, 'message' => '目标地图无效'];
        }

        $map = $this->mapRepo->find($mapId);
        if (!$map) {
            return ['success' => false, 'message' => '目标地图不存在'];
        }

        $this->playerRepo->update($playerId, ['current_map_id' => $mapId]);

        return [
            'success' => true,
            'message' => "传送到 {$map['name']}"
        ];
    }

    /**
     * 触发NPC关联的事件
     * @param int $playerId 玩家ID
     * @param int $npcId NPC ID
     * @param string $trigger 触发时机 (talk, defeat, battle_start, battle_end)
     * @return array 所有触发事件的结果
     */
    public function triggerNpcEvents(int $playerId, int $npcId, string $trigger): array
    {
        $npc = $this->npcRepo->find($npcId);
        if (!$npc) {
            return ['triggered' => false, 'results' => [], 'debug' => 'NPC not found'];
        }

        $events = json_decode($npc['events_json'] ?? '[]', true);
        
        // 调试：记录events数据
        \App\Core\Logger::info("NPC Events Debug - NPC ID: {$npcId}, Trigger: {$trigger}, Events: " . json_encode($events));
        
        if (empty($events) || !is_array($events)) {
            return ['triggered' => false, 'results' => [], 'debug' => 'No events configured'];
        }

        $results = [];
        $allRewards = [];
        $allMessages = [];

        foreach ($events as $eventConfig) {
            $eventId = $eventConfig['event_id'] ?? null;
            $eventTrigger = $eventConfig['trigger'] ?? '';
            
            \App\Core\Logger::info("Checking event - Event ID: {$eventId}, Event Trigger: {$eventTrigger}, Expected: {$trigger}");

            if (!$eventId || $eventTrigger !== $trigger) {
                continue;
            }

            $result = $this->triggerEvent($playerId, $eventId, [
                'npc_id' => $npcId,
                'trigger' => $trigger
            ]);
            
            \App\Core\Logger::info("Event result: " . json_encode($result));

            if ($result['success']) {
                $results[] = $result;
                if (!empty($result['rewards'])) {
                    $allRewards = array_merge($allRewards, $result['rewards']);
                }
                if (!empty($result['message'])) {
                    $allMessages[] = $result['message'];
                }
            }
        }

        return [
            'triggered' => !empty($results),
            'results' => $results,
            'rewards' => $allRewards,
            'messages' => $allMessages
        ];
    }
}
