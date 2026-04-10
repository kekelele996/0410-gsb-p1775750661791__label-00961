<?php

namespace App\Repositories;

use App\Core\Database;

class MapRepository extends BaseRepository
{
    protected string $table = 'map';

    public function all(?int $parentId = null): array
    {
        if ($parentId === null) {
            return Database::fetchAll(
                "SELECT * FROM {$this->table} WHERE parent_id IS NULL AND status = 1 ORDER BY sort_order ASC, id ASC"
            );
        }

        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE parent_id = ? AND status = 1 ORDER BY sort_order ASC, id ASC",
            [$parentId]
        );
    }

    public function allFlat(): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE status = 1 ORDER BY sort_order ASC, id ASC"
        );
    }

    public function findByParentId(?int $parentId): array
    {
        if ($parentId === null) {
            return Database::fetchAll(
                "SELECT * FROM {$this->table} WHERE parent_id IS NULL AND status = 1 ORDER BY sort_order ASC",
                []
            );
        }
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE parent_id = ? AND status = 1 ORDER BY sort_order ASC",
            [$parentId]
        );
    }
}
