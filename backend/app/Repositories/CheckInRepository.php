<?php

namespace App\Repositories;

use App\Core\Database;

class CheckInRepository extends BaseRepository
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

    public function getMonthCheckIns(int $playerId, int $year, int $month): array
    {
        $startDate = sprintf('%d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE player_id = ? AND check_in_date BETWEEN ? AND ? ORDER BY check_in_date ASC",
            [$playerId, $startDate, $endDate]
        );
    }

    public function getRewardConfig(string $dayType, int $dayNumber): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM check_in_reward WHERE day_type = ? AND day_number = ? AND status = 1",
            [$dayType, $dayNumber]
        );
    }

    public function getAllRewardConfigs(): array
    {
        return Database::fetchAll(
            "SELECT * FROM check_in_reward WHERE status = 1 ORDER BY day_type, day_number"
        );
    }
}
