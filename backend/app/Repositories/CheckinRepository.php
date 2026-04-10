<?php

namespace App\Repositories;

use App\Core\Database;

/**
 * 签到记录仓库
 */
class CheckinRepository extends BaseRepository
{
    protected string $table = 'player_checkin';

    /**
     * 获取玩家指定日期的签到记录
     */
    public function findByPlayerAndDate(int $playerId, string $date): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE player_id = ? AND checkin_date = ?",
            [$playerId, $date]
        );
    }

    /**
     * 获取玩家最近一次的签到记录
     */
    public function findLastCheckin(int $playerId): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE player_id = ? ORDER BY checkin_date DESC LIMIT 1",
            [$playerId]
        );
    }

    /**
     * 获取玩家指定月份的签到记录
     */
    public function findByPlayerAndMonth(int $playerId, string $yearMonth): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE player_id = ? AND DATE_FORMAT(checkin_date, '%Y-%m') = ? ORDER BY checkin_date ASC",
            [$playerId, $yearMonth]
        );
    }

    /**
     * 获取玩家连续签到天数
     */
    public function getConsecutiveDays(int $playerId): int
    {
        $lastCheckin = $this->findLastCheckin($playerId);
        
        if (!$lastCheckin) {
            return 0;
        }

        $lastDate = $lastCheckin['checkin_date'];
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $today = date('Y-m-d');

        // 如果上次签到是昨天或今天，返回连续天数
        if ($lastDate === $yesterday || $lastDate === $today) {
            return (int) $lastCheckin['consecutive_days'];
        }

        // 否则连续签到已中断
        return 0;
    }

    /**
     * 检查今天是否已签到
     */
    public function hasCheckedInToday(int $playerId): bool
    {
        $today = date('Y-m-d');
        $record = $this->findByPlayerAndDate($playerId, $today);
        return $record !== null;
    }

    /**
     * 创建签到记录
     */
    public function createCheckin(int $playerId, string $date, int $consecutiveDays, array $rewards): int
    {
        return $this->create([
            'player_id' => $playerId,
            'checkin_date' => $date,
            'consecutive_days' => $consecutiveDays,
            'reward_gold' => $rewards['gold'] ?? 0,
            'reward_exp' => $rewards['exp'] ?? 0,
            'reward_items_json' => json_encode($rewards['items'] ?? [], JSON_UNESCAPED_UNICODE)
        ]);
    }
}
