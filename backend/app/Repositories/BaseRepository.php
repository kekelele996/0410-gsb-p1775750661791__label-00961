<?php

namespace App\Repositories;

use App\Core\Database;

abstract class BaseRepository
{
    protected string $table;
    protected string $primaryKey = 'id';

    public function find(int $id): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?",
            [$id]
        );
    }

    public function create(array $data): int
    {
        $columns = array_keys($data);
        $filteredData = [];
        
        foreach ($columns as $col) {
            if ($data[$col] !== null) {
                $filteredData[$col] = $data[$col];
            }
        }
        
        return Database::insert($this->table, $filteredData);
    }

    public function update(int $id, array $data): int
    {
        unset($data['id'], $data['created_at']);
        return Database::update($this->table, $data, "{$this->primaryKey} = ?", [$id]);
    }

    public function delete(int $id): int
    {
        return Database::delete($this->table, "{$this->primaryKey} = ?", [$id]);
    }
}
