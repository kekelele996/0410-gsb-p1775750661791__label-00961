<?php

namespace App\Services;

use App\Repositories\ItemRepository;

class ItemService
{
    private ItemRepository $repo;

    public function __construct()
    {
        $this->repo = new ItemRepository();
    }

    public function all(?int $categoryId = null): array
    {
        $items = $this->repo->all($categoryId);
        foreach ($items as &$item) {
            if (isset($item['attributes_json'])) {
                $item['attributes'] = json_decode($item['attributes_json'], true);
                unset($item['attributes_json']);
            }
        }
        return $items;
    }

    public function create(array $data): array
    {
        // 过滤掉不属于 item 表的字段
        unset($data['id'], $data['category_name'], $data['category_type'], $data['created_at'], $data['updated_at']);
        
        if (isset($data['attributes']) && is_array($data['attributes'])) {
            $data['attributes_json'] = json_encode($data['attributes'], JSON_UNESCAPED_UNICODE);
            unset($data['attributes']);
        }
        
        $id = $this->repo->create($data);
        return $this->repo->find($id);
    }

    public function update(int $id, array $data): ?array
    {
        // 过滤掉不属于 item 表的字段（JOIN 查询附加的字段）
        unset($data['id'], $data['category_name'], $data['category_type'], $data['created_at'], $data['updated_at']);
        
        if (isset($data['attributes']) && is_array($data['attributes'])) {
            $data['attributes_json'] = json_encode($data['attributes'], JSON_UNESCAPED_UNICODE);
            unset($data['attributes']);
        }
        
        $this->repo->update($id, $data);
        return $this->repo->find($id);
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id) > 0;
    }
}
