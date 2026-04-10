<?php

namespace App\Services;

use App\Repositories\EventRepository;

class EventService
{
    private EventRepository $repo;

    public function __construct()
    {
        $this->repo = new EventRepository();
    }

    public function all(): array
    {
        $events = $this->repo->all();
        foreach ($events as &$event) {
            if (isset($event['conditions_json'])) {
                $event['conditions'] = json_decode($event['conditions_json'], true);
                unset($event['conditions_json']);
            }
            if (isset($event['actions_json'])) {
                $event['actions'] = json_decode($event['actions_json'], true);
                unset($event['actions_json']);
            }
        }
        return $events;
    }

    public function create(array $data): array
    {
        if (isset($data['conditions']) && is_array($data['conditions'])) {
            $data['conditions_json'] = json_encode($data['conditions'], JSON_UNESCAPED_UNICODE);
            unset($data['conditions']);
        }
        if (isset($data['actions']) && is_array($data['actions'])) {
            $data['actions_json'] = json_encode($data['actions'], JSON_UNESCAPED_UNICODE);
            unset($data['actions']);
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
        if (isset($data['actions']) && is_array($data['actions'])) {
            $data['actions_json'] = json_encode($data['actions'], JSON_UNESCAPED_UNICODE);
            unset($data['actions']);
        }
        
        $this->repo->update($id, $data);
        return $this->repo->find($id);
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id) > 0;
    }
}
