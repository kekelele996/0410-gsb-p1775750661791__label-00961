<?php

namespace App\Services;

use App\Repositories\QuestRepository;

class QuestService
{
    private QuestRepository $repo;

    public function __construct()
    {
        $this->repo = new QuestRepository();
    }

    public function all(?string $type = null): array
    {
        $quests = $this->repo->all($type);
        foreach ($quests as &$quest) {
            if (isset($quest['conditions_json'])) {
                $quest['conditions'] = json_decode($quest['conditions_json'], true);
                unset($quest['conditions_json']);
            }
            if (isset($quest['rewards_json'])) {
                $quest['rewards'] = json_decode($quest['rewards_json'], true);
                unset($quest['rewards_json']);
            }
        }
        return $quests;
    }

    public function create(array $data): array
    {
        if (isset($data['conditions']) && is_array($data['conditions'])) {
            $data['conditions_json'] = json_encode($data['conditions'], JSON_UNESCAPED_UNICODE);
            unset($data['conditions']);
        }
        if (isset($data['rewards']) && is_array($data['rewards'])) {
            $data['rewards_json'] = json_encode($data['rewards'], JSON_UNESCAPED_UNICODE);
            unset($data['rewards']);
        }
        
        $id = $this->repo->create($data);
        return $this->repo->find($id);
    }

    public function update(int $id, array $data): ?array
    {
        if (isset($data['conditions']) && is_array($data['conditions'])) {
            $data['conditions_json'] = json_encode($data['conditions'], JSON_UNESCAPED_UNICODE);
            unset($data['conditions']);
        }
        if (isset($data['rewards']) && is_array($data['rewards'])) {
            $data['rewards_json'] = json_encode($data['rewards'], JSON_UNESCAPED_UNICODE);
            unset($data['rewards']);
        }
        
        $this->repo->update($id, $data);
        return $this->repo->find($id);
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id) > 0;
    }
}
