<?php

namespace App\Repositories;

use App\Core\Database;

class SkillRepository extends BaseRepository
{
    protected string $table = 'skill';

    public function all(): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE status = 1 ORDER BY sort_order ASC, id ASC"
        );
    }

    public function findByCode(string $code): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE code = ? AND status = 1",
            [$code]
        );
    }
}
