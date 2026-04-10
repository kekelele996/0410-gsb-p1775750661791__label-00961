<?php

namespace App\Repositories;

use App\Core\Database;

class ItemCategoryRepository extends BaseRepository
{
    protected string $table = 'item_category';

    public function all(?string $type = null): array
    {
        $where = 'status = 1';
        $params = [];

        if ($type) {
            $where .= ' AND type = ?';
            $params[] = $type;
        }

        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE {$where} ORDER BY sort_order ASC, id ASC",
            $params
        );
    }
}
