<?php

namespace App\Services;

use App\Repositories\MapRepository;

class MapService
{
    private MapRepository $repo;

    public function __construct()
    {
        $this->repo = new MapRepository();
    }

    public function all(?int $parentId = null): array
    {
        $maps = $this->repo->all($parentId);
        foreach ($maps as &$map) {
            $this->parseJsonFields($map);
        }
        return $maps;
    }

    public function getTree(): array
    {
        $all = $this->repo->allFlat();
        foreach ($all as &$map) {
            $this->parseJsonFields($map);
        }
        return $this->buildTree($all);
    }

    private function buildTree(array $items, ?int $parentId = null): array
    {
        $tree = [];
        foreach ($items as $item) {
            if ($item['parent_id'] == $parentId) {
                $children = $this->buildTree($items, $item['id']);
                if ($children) {
                    $item['children'] = $children;
                }
                $tree[] = $item;
            }
        }
        return $tree;
    }

    private function parseJsonFields(array &$map): void
    {
        if (isset($map['events_json'])) {
            $map['events'] = json_decode($map['events_json'], true);
            unset($map['events_json']);
        }
        if (isset($map['npcs_json'])) {
            $map['npcs'] = json_decode($map['npcs_json'], true);
            unset($map['npcs_json']);
        }
        if (isset($map['connections_json'])) {
            $map['connections'] = json_decode($map['connections_json'], true);
            unset($map['connections_json']);
        }
    }

    public function create(array $data): array
    {
        $this->encodeJsonFields($data);
        $id = $this->repo->create($data);
        return $this->repo->find($id);
    }

    public function update(int $id, array $data): ?array
    {
        $this->encodeJsonFields($data);
        $this->repo->update($id, $data);
        return $this->repo->find($id);
    }

    private function encodeJsonFields(array &$data): void
    {
        if (isset($data['events']) && is_array($data['events'])) {
            $data['events_json'] = json_encode($data['events'], JSON_UNESCAPED_UNICODE);
            unset($data['events']);
        }
        if (isset($data['npcs']) && is_array($data['npcs'])) {
            $data['npcs_json'] = json_encode($data['npcs'], JSON_UNESCAPED_UNICODE);
            unset($data['npcs']);
        }
        if (isset($data['connections']) && is_array($data['connections'])) {
            $data['connections_json'] = json_encode($data['connections'], JSON_UNESCAPED_UNICODE);
            unset($data['connections']);
        }
    }

    public function delete(int $id): bool
    {
        // 检查是否有子地图
        $children = $this->repo->all($id);
        if (!empty($children)) {
            return false;
        }
        return $this->repo->delete($id) > 0;
    }
}
