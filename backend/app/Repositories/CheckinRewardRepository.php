<?php

namespace App\Repositories;

use App\Core\Database;

/**
 * 签到奖励配置仓库
 */
class CheckinRewardRepository extends BaseRepository
{
    protected string $table = 'checkin_reward';

    /**
     * 获取所有启用的奖励配置
     */
    public function getActiveRewards(): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE status = 1 ORDER BY day_type, day_value ASC"
        );
    }

    /**
     * 根据连续天数获取奖励配置
     */
    public function getRewardByConsecutiveDays(int $days): ?array
    {
        // 先尝试精确匹配
        $reward = Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE day_type = 'consecutive' AND day_value = ? AND status = 1",
            [$days]
        );

        if ($reward) {
            return $reward;
        }

        // 如果没有精确匹配，找小于当前天数的最大配置
        $reward = Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE day_type = 'consecutive' AND day_value < ? AND status = 1 ORDER BY day_value DESC LIMIT 1",
            [$days]
        );

        // 如果还没有，返回第1天的配置
        if (!$reward) {
            $reward = Database::fetchOne(
                "SELECT * FROM {$this->table} WHERE day_type = 'consecutive' AND day_value = 1 AND status = 1"
            );
        }

        return $reward;
    }

    /**
     * 根据日期获取特殊奖励配置
     */
    public function getRewardByDayOfMonth(int $day): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE day_type = 'daily' AND day_value = ? AND status = 1",
            [$day]
        );
    }

    /**
     * 获取指定连续天数的奖励（包括特殊天数）
     */
    public function calculateRewards(int $consecutiveDays, int $dayOfMonth): array
    {
        $rewards = [
            'gold' => 0,
            'exp' => 0,
            'items' => [],
            'description' => ''
        ];

        // 优先检查是否是特殊日期（每月固定日期）
        $dailyReward = $this->getRewardByDayOfMonth($dayOfMonth);
        
        // 获取连续签到奖励
        $consecutiveReward = $this->getRewardByConsecutiveDays($consecutiveDays);

        // 合并奖励（特殊日期奖励 + 连续签到奖励）
        if ($dailyReward) {
            $rewards['gold'] += (int) $dailyReward['reward_gold'];
            $rewards['exp'] += (int) $dailyReward['reward_exp'];
            $dailyItems = json_decode($dailyReward['reward_items_json'] ?? '[]', true);
            $rewards['items'] = array_merge($rewards['items'], $dailyItems);
            $rewards['description'] = $dailyReward['description'];
            $rewards['is_special_day'] = true;
        }

        if ($consecutiveReward) {
            $rewards['gold'] += (int) $consecutiveReward['reward_gold'];
            $rewards['exp'] += (int) $consecutiveReward['reward_exp'];
            $consecutiveItems = json_decode($consecutiveReward['reward_items_json'] ?? '[]', true);
            $rewards['items'] = array_merge($rewards['items'], $consecutiveItems);
            $rewards['consecutive_days'] = $consecutiveDays;
            if (empty($rewards['description'])) {
                $rewards['description'] = $consecutiveReward['description'];
            }
        }

        return $rewards;
    }
}
