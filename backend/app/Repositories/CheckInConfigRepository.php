<?php

namespace App\Repositories;

use App\Core\Database;

class CheckInConfigRepository extends BaseRepository
{
    protected string $table = 'check_in_config';

    public function findAll(): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE status = 1 ORDER BY day ASC"
        );
    }

    public function findByDay(int $day): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE day = ? AND status = 1",
            [$day]
        );
    }
}