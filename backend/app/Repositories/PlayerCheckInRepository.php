<?php

namespace App\Repositories;

use App\Core\Database;

class PlayerCheckInRepository extends BaseRepository
{
    protected string $table = 'player_check_in';

    public function findByPlayerAndDate(int $playerId, string $date): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE player_id = ? AND check_in_date = ?",
            [$playerId, $date]
        );
    }

    public function getLastCheckIn(int $playerId): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE player_id = ? ORDER BY check_in_date DESC LIMIT 1",
            [$playerId]
        );
    }

    public function getMonthCheckInRecords(int $playerId, string $yearMonth): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE player_id = ? AND DATE_FORMAT(check_in_date, '%Y-%m') = ?",
            [$playerId, $yearMonth]
        );
    }

    public function countContinuousDays(int $playerId): int
    {
        $lastCheckIn = $this->getLastCheckIn($playerId);
        if (!$lastCheckIn) {
            return 0;
        }

        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        if ($lastCheckIn['check_in_date'] !== $today && $lastCheckIn['check_in_date'] !== $yesterday) {
            return 0;
        }

        return (int) $lastCheckIn['continuous_days'];
    }

    public function createRecord(int $playerId, string $checkInDate, int $continuousDays, array $reward): bool
    {
        $id = Database::insert($this->table, [
            'player_id' => $playerId,
            'check_in_date' => $checkInDate,
            'continuous_days' => $continuousDays,
            'reward_json' => json_encode($reward, JSON_UNESCAPED_UNICODE)
        ]);
        return $id > 0;
    }
}