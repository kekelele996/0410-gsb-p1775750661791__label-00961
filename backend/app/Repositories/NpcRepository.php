<?php

namespace App\Repositories;

use App\Core\Database;

class NpcRepository extends BaseRepository
{
    protected string $table = 'npc';

    public function all(?string $type = null, ?int $mapId = null): array
    {
        $where = 'n.status = 1';
        $params = [];

        if ($type) {
            $where .= ' AND n.type = ?';
            $params[] = $type;
        }

        if ($mapId) {
            $where .= ' AND n.map_id = ?';
            $params[] = $mapId;
        }

        return Database::fetchAll(
            "SELECT n.*, m.name as map_name 
             FROM {$this->table} n 
             LEFT JOIN map m ON n.map_id = m.id 
             WHERE {$where} 
             ORDER BY n.sort_order ASC, n.id ASC",
            $params
        );
    }

    public function findByMapId(int $mapId): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE map_id = ? AND status = 1 ORDER BY sort_order ASC",
            [$mapId]
        );
    }
}
