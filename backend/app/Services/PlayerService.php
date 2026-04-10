<?php

namespace App\Services;

use App\Repositories\PlayerRepository;

class PlayerService
{
    private PlayerRepository $repo;

    public function __construct()
    {
        $this->repo = new PlayerRepository();
    }

    public function paginate(int $page, int $pageSize, string $keyword = ''): array
    {
        return $this->repo->paginate($page, $pageSize, $keyword);
    }

    public function find(int $id): ?array
    {
        $player = $this->repo->find($id);
        if ($player) {
            $player['attributes'] = json_decode($player['attributes_json'] ?? '{}', true);
            $player['inventory'] = json_decode($player['inventory_json'] ?? '[]', true);
            unset($player['attributes_json'], $player['inventory_json']);
        }
        return $player;
    }

    public function update(int $id, array $data): ?array
    {
        if (isset($data['attributes']) && is_array($data['attributes'])) {
            $data['attributes_json'] = json_encode($data['attributes'], JSON_UNESCAPED_UNICODE);
            unset($data['attributes']);
        }
        if (isset($data['inventory']) && is_array($data['inventory'])) {
            $data['inventory_json'] = json_encode($data['inventory'], JSON_UNESCAPED_UNICODE);
            unset($data['inventory']);
        }
        
        // 处理密码更新
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        } else {
            unset($data['password']);
        }
        
        $this->repo->update($id, $data);
        return $this->find($id);
    }

    public function giftItem(int $playerId, int $itemId, int $quantity): array
    {
        $player = $this->find($playerId);
        if (!$player) {
            return ['success' => false, 'message' => '玩家不存在'];
        }

        // 验证物品是否存在
        $itemRepo = new \App\Repositories\ItemRepository();
        $item = $itemRepo->find($itemId);
        if (!$item) {
            return ['success' => false, 'message' => '物品不存在'];
        }

        $inventory = $player['inventory'] ?? [];
        $found = false;
        
        foreach ($inventory as &$invItem) {
            if ($invItem['item_id'] === $itemId) {
                $invItem['quantity'] += $quantity;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $inventory[] = [
                'item_id' => $itemId, 
                'code' => $item['code'] ?? '',
                'name' => $item['name'],
                'quantity' => $quantity
            ];
        }

        $this->repo->update($playerId, [
            'inventory_json' => json_encode($inventory, JSON_UNESCAPED_UNICODE)
        ]);
        
        return ['success' => true, 'message' => "成功赠送 {$item['name']} x{$quantity}"];
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id) > 0;
    }
}
