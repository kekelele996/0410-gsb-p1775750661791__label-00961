<?php

namespace App\Repositories;

use App\Core\Database;

class PlayerRepository extends BaseRepository
{
    protected string $table = 'player';

    public function paginate(int $page, int $pageSize, string $keyword = ''): array
    {
        $offset = ($page - 1) * $pageSize;
        $params = [];
        $where = '1=1';

        if ($keyword) {
            $where .= ' AND (username LIKE ? OR nickname LIKE ?)';
            $params[] = "%{$keyword}%";
            $params[] = "%{$keyword}%";
        }

        $total = Database::fetchOne(
            "SELECT COUNT(*) as cnt FROM {$this->table} WHERE {$where}",
            $params
        )['cnt'];

        $items = Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE {$where} ORDER BY id DESC LIMIT {$pageSize} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => (int) $total];
    }

    public function findByUsername(string $username): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE username = ?",
            [$username]
        );
    }
}
