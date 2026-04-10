<?php

namespace App\Repositories;

use App\Core\Database;

class PageTemplateRepository extends BaseRepository
{
    protected string $table = 'page_template';

    public function all(): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE status = 1 ORDER BY is_system DESC, id ASC"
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
