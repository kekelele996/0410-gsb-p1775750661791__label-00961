<?php

namespace App\Repositories;

use App\Core\Database;

class ItemRepository extends BaseRepository
{
    protected string $table = 'item';

    /**
     * 重写 find 方法，包含分类信息
     */
    public function find(int $id): ?array
    {
        return Database::fetchOne(
            "SELECT i.*, c.name as category_name, c.type as category_type 
             FROM {$this->table} i 
             LEFT JOIN item_category c ON i.category_id = c.id 
             WHERE i.id = ?",
            [$id]
        );
    }

    public function all(?int $categoryId = null): array
    {
        $where = 'i.status = 1';
        $params = [];

        if ($categoryId) {
            $where .= ' AND i.category_id = ?';
            $params[] = $categoryId;
        }

        return Database::fetchAll(
            "SELECT i.*, c.name as category_name, c.type as category_type 
             FROM {$this->table} i 
             LEFT JOIN item_category c ON i.category_id = c.id 
             WHERE {$where} 
             ORDER BY i.sort_order ASC, i.id ASC",
            $params
        );
    }

    public function findByCode(string $code): ?array
    {
        return Database::fetchOne(
            "SELECT i.*, c.name as category_name, c.type as category_type 
             FROM {$this->table} i 
             LEFT JOIN item_category c ON i.category_id = c.id 
             WHERE i.code = ? AND i.status = 1",
            [$code]
        );
    }
}
