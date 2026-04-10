<?php

namespace App\Services;

use App\Repositories\CheckinRepository;
use App\Repositories\CheckinRewardRepository;
use App\Repositories\PlayerRepository;
use App\Repositories\ItemRepository;

/**
 * 签到服务
 */
class CheckinService
{
    private CheckinRepository $checkinRepo;
    private CheckinRewardRepository $rewardRepo;
    private PlayerRepository $playerRepo;
    private ItemRepository $itemRepo;

    public function __construct()
    {
        $this->checkinRepo = new CheckinRepository();
        $this->rewardRepo = new CheckinRewardRepository();
        $this->playerRepo = new PlayerRepository();
        $this->itemRepo = new ItemRepository();
    }

    /**
     * 获取玩家签到状态
     */
    public function getCheckinStatus(int $playerId): array
    {
        $today = date('Y-m-d');
        $dayOfMonth = (int) date('j');

        $hasCheckedInToday = $this->checkinRepo->hasCheckedInToday($playerId);

        // 计算当前连续签到天数（如果今天已签到则包含今天，否则是昨天的连续天数）
        $consecutiveDays = $this->calculateCurrentConsecutiveDays($playerId);

        // 计算今日签到后的连续天数（用于奖励预览和签到后显示）
        $nextConsecutiveDays = $hasCheckedInToday ? $consecutiveDays : $consecutiveDays + 1;

        // 计算今日/明日奖励预览
        $previewRewards = $this->rewardRepo->calculateRewards($nextConsecutiveDays, $dayOfMonth);

        // 获取本月签到记录
        $currentMonth = date('Y-m');
        $monthlyCheckins = $this->checkinRepo->findByPlayerAndMonth($playerId, $currentMonth);

        return [
            'has_checked_in_today' => $hasCheckedInToday,
            'consecutive_days' => $consecutiveDays,
            'next_consecutive_days' => $nextConsecutiveDays,
            'today_reward_preview' => $previewRewards,
            'monthly_checkins' => array_map(fn($c) => $c['checkin_date'], $monthlyCheckins),
            'current_month_days' => date('t'), // 本月天数
            'current_day' => (int) date('j')   // 今天几号
        ];
    }

    /**
     * 计算当前连续签到天数（不包含今天的签到）
     * 如果昨天签到过，返回昨天的连续天数
     * 如果昨天没签到，返回0
     */
    private function calculateCurrentConsecutiveDays(int $playerId): int
    {
        $lastCheckin = $this->checkinRepo->findLastCheckin($playerId);

        if (!$lastCheckin) {
            return 0; // 从未签到
        }

        $lastDate = $lastCheckin['checkin_date'];
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $today = date('Y-m-d');

        // 如果上次签到是昨天，返回昨天的连续天数
        if ($lastDate === $yesterday) {
            return (int) $lastCheckin['consecutive_days'];
        }

        // 如果上次签到是今天，返回今天之前的连续天数（即昨天的）
        if ($lastDate === $today) {
            // 今天签到后的连续天数减1就是昨天的连续天数
            return (int) $lastCheckin['consecutive_days'] - 1;
        }

        // 否则连续签到已中断
        return 0;
    }

    /**
     * 执行签到
     */
    public function doCheckin(int $playerId): array
    {
        // 检查今天是否已签到
        if ($this->checkinRepo->hasCheckedInToday($playerId)) {
            return [
                'success' => false,
                'message' => '今天已经签到过了，明天再来吧！'
            ];
        }

        $today = date('Y-m-d');
        $dayOfMonth = (int) date('j');

        // 计算连续签到天数（今天签到后的天数）
        $consecutiveDays = $this->calculateConsecutiveDaysForCheckin($playerId);

        // 计算奖励
        $rewards = $this->rewardRepo->calculateRewards($consecutiveDays, $dayOfMonth);

        // 获取玩家信息
        $player = $this->playerRepo->find($playerId);
        if (!$player) {
            return [
                'success' => false,
                'message' => '玩家不存在'
            ];
        }

        // 解析玩家数据
        $attributes = json_decode($player['attributes_json'] ?? '{}', true);
        $inventory = json_decode($player['inventory_json'] ?? '[]', true);

        // 发放奖励
        $rewardMessages = [];

        // 金币奖励
        if ($rewards['gold'] > 0) {
            $attributes['gold'] = ($attributes['gold'] ?? 0) + $rewards['gold'];
            $rewardMessages[] = "金币 +{$rewards['gold']}";
        }

        // 经验奖励
        if ($rewards['exp'] > 0) {
            $player['exp'] = ($player['exp'] ?? 0) + $rewards['exp'];
            $rewardMessages[] = "经验 +{$rewards['exp']}";
        }

        // 物品奖励
        $rewardItems = [];
        if (!empty($rewards['items'])) {
            foreach ($rewards['items'] as $itemReward) {
                $item = $this->itemRepo->findByCode($itemReward['code']);
                if ($item) {
                    $inventory = $this->addItemToInventory($inventory, $item, $itemReward['quantity'] ?? 1);
                    $rewardItems[] = "{$item['name']} x{$itemReward['quantity']}";
                }
            }
            if (!empty($rewardItems)) {
                $rewardMessages[] = implode(', ', $rewardItems);
            }
        }

        // 创建签到记录
        $this->checkinRepo->createCheckin($playerId, $today, $consecutiveDays, $rewards);

        // 保存玩家数据
        $this->playerRepo->update($playerId, [
            'exp' => $player['exp'],
            'attributes_json' => json_encode($attributes, JSON_UNESCAPED_UNICODE),
            'inventory_json' => json_encode($inventory, JSON_UNESCAPED_UNICODE)
        ]);

        // 检查升级
        $levelUpResult = $this->checkLevelUp($playerId);

        $message = "签到成功！连续签到 {$consecutiveDays} 天";
        if ($consecutiveDays === 7 || $consecutiveDays === 14 || $consecutiveDays === 21 || $consecutiveDays === 30) {
            $message .= " 🎉 达成里程碑！";
        }

        return [
            'success' => true,
            'message' => $message,
            'consecutive_days' => $consecutiveDays,
            'rewards' => $rewardMessages,
            'reward_detail' => $rewards,
            'leveled_up' => $levelUpResult['leveled_up'],
            'new_level' => $levelUpResult['new_level'] ?? null
        ];
    }

    /**
     * 计算签到时的连续天数（今天签到后的天数）
     */
    private function calculateConsecutiveDaysForCheckin(int $playerId): int
    {
        $lastCheckin = $this->checkinRepo->findLastCheckin($playerId);

        if (!$lastCheckin) {
            return 1; // 首次签到
        }

        $lastDate = $lastCheckin['checkin_date'];
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $today = date('Y-m-d');

        // 如果上次签到是昨天，连续天数+1
        if ($lastDate === $yesterday) {
            return (int) $lastCheckin['consecutive_days'] + 1;
        }

        // 如果上次签到是今天（理论上不会走到这里，因为前面会拦截）
        if ($lastDate === $today) {
            return (int) $lastCheckin['consecutive_days'];
        }

        // 否则连续签到中断，重新从1开始
        return 1;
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
     * 检查并处理升级
     */
    private function checkLevelUp(int $playerId): array
    {
        $player = $this->playerRepo->find($playerId);
        if (!$player) {
            return ['leveled_up' => false];
        }

        $gameInfoRepo = new \App\Repositories\GameInfoRepository();
        $gameInfo = $gameInfoRepo->find(1);
        $levelFormula = $gameInfo['level_formula'] ?? 'exp >= level * 100';
        $maxLevel = $gameInfo['settings_json']['max_level'] ?? 100;

        $leveledUp = false;
        $oldLevel = $player['level'];
        $currentLevel = $oldLevel;
        $currentExp = $player['exp'];

        // 解析公式并检查升级
        while ($currentLevel < $maxLevel) {
            $requiredExp = $this->calculateRequiredExp($levelFormula, $currentLevel);
            if ($currentExp >= $requiredExp) {
                $currentLevel++;
                $leveledUp = true;
            } else {
                break;
            }
        }

        if ($leveledUp) {
            // 获取属性定义
            $attrRepo = new \App\Repositories\AttributeRepository();
            $attributes = json_decode($player['attributes_json'] ?? '{}', true);

            // 重新计算属性
            foreach ($attrRepo->all() as $attr) {
                if (!empty($attr['formula'])) {
                    $base = $attributes[$attr['code']] ?? (int) $attr['default_value'];
                    $attributes[$attr['code']] = $this->calculateAttribute($attr['formula'], $base, $currentLevel, $attributes);
                }
            }

            // 升级时恢复HP/MP
            if (isset($attributes['max_hp'])) {
                $attributes['hp'] = $attributes['max_hp'];
            }
            if (isset($attributes['max_mp'])) {
                $attributes['mp'] = $attributes['max_mp'];
            }

            $this->playerRepo->update($playerId, [
                'level' => $currentLevel,
                'attributes_json' => json_encode($attributes, JSON_UNESCAPED_UNICODE)
            ]);
        }

        return [
            'leveled_up' => $leveledUp,
            'old_level' => $oldLevel,
            'new_level' => $currentLevel
        ];
    }

    /**
     * 计算升级所需经验
     */
    private function calculateRequiredExp(string $formula, int $level): int
    {
        // 简单公式解析: exp >= level * 100
        if (str_contains($formula, 'level *')) {
            preg_match('/level\s*\*\s*(\d+)/', $formula, $matches);
            if (isset($matches[1])) {
                return $level * (int) $matches[1];
            }
        }
        return $level * 100;
    }

    /**
     * 计算属性值
     */
    private function calculateAttribute(string $formula, int $base, int $level, array $attributes): int
    {
        // 简单公式解析: base + level * N
        $result = $base;

        if (preg_match('/base\s*\+\s*level\s*\*\s*(\d+)/', $formula, $matches)) {
            $result = $base + $level * (int) $matches[1];
        }

        return $result;
    }
}
