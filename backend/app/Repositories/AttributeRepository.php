<?php

namespace App\Repositories;

use App\Core\Database;

class AttributeRepository extends BaseRepository
{
    protected string $table = 'attribute_def';

    public function all(): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE status = 1 ORDER BY sort_order ASC, id ASC"
        );
    }
}
