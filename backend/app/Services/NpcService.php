<?php

namespace App\Services;

use App\Repositories\NpcRepository;

class NpcService
{
    private NpcRepository $repo;

    public function __construct()
    {
        $this->repo = new NpcRepository();
    }

    public function all(?string $type = null, ?int $mapId = null): array
    {
        $npcs = $this->repo->all($type, $mapId);
        foreach ($npcs as &$npc) {
            $this->parseJsonFields($npc);
        }
        return $npcs;
    }

    private function parseJsonFields(array &$npc): void
    {
        if (isset($npc['attributes_json'])) {
            $npc['attributes'] = json_decode($npc['attributes_json'], true);
            unset($npc['attributes_json']);
        }
        if (isset($npc['dialog_json'])) {
            $npc['dialog'] = json_decode($npc['dialog_json'], true);
            unset($npc['dialog_json']);
        }
        if (isset($npc['events_json'])) {
            $npc['events'] = json_decode($npc['events_json'], true);
            unset($npc['events_json']);
        }
        if (isset($npc['drops_json'])) {
            $npc['drops'] = json_decode($npc['drops_json'], true);
            unset($npc['drops_json']);
        }
    }

    public function create(array $data): array
    {
        $this->encodeJsonFields($data);
        // 只保留数据库中存在的字段
        $allowedFields = ['name', 'type', 'description', 'attributes_json', 'dialog_json', 
                          'events_json', 'drops_json', 'map_id', 'respawn_time', 'sort_order', 'status'];
        $filteredData = array_intersect_key($data, array_flip($allowedFields));
        
        $id = $this->repo->create($filteredData);
        $npc = $this->repo->find($id);
        if ($npc) {
            $this->parseJsonFields($npc);
        }
        return $npc;
    }

    public function update(int $id, array $data): ?array
    {
        $this->encodeJsonFields($data);
        // 只保留数据库中存在的字段
        $allowedFields = ['name', 'type', 'description', 'attributes_json', 'dialog_json', 
                          'events_json', 'drops_json', 'map_id', 'respawn_time', 'sort_order', 'status'];
        $filteredData = array_intersect_key($data, array_flip($allowedFields));
        
        $this->repo->update($id, $filteredData);
        $npc = $this->repo->find($id);
        if ($npc) {
            $this->parseJsonFields($npc);
        }
        return $npc;
    }

    private function encodeJsonFields(array &$data): void
    {
        if (isset($data['attributes']) && is_array($data['attributes'])) {
            $data['attributes_json'] = json_encode($data['attributes'], JSON_UNESCAPED_UNICODE);
            unset($data['attributes']);
        }
        if (isset($data['dialog']) && is_array($data['dialog'])) {
            $data['dialog_json'] = json_encode($data['dialog'], JSON_UNESCAPED_UNICODE);
            unset($data['dialog']);
        }
        if (isset($data['events']) && is_array($data['events'])) {
            $data['events_json'] = json_encode($data['events'], JSON_UNESCAPED_UNICODE);
            unset($data['events']);
        }
        if (isset($data['drops']) && is_array($data['drops'])) {
            // 转换drops中的item_id为item code格式
            $drops = [];
            foreach ($data['drops'] as $drop) {
                $drops[] = [
                    'item' => $drop['item_id'] ?? $drop['item'] ?? null,
                    'rate' => (int) ($drop['rate'] ?? 0),
                    'min' => (int) ($drop['min'] ?? 1),
                    'max' => (int) ($drop['max'] ?? 1)
                ];
            }
            $data['drops_json'] = json_encode($drops, JSON_UNESCAPED_UNICODE);
            unset($data['drops']);
        }
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id) > 0;
    }
}
