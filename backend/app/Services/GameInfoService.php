<?php

namespace App\Services;

use App\Repositories\GameInfoRepository;

class GameInfoService
{
    private GameInfoRepository $repo;

    public function __construct()
    {
        $this->repo = new GameInfoRepository();
    }

    public function get(): ?array
    {
        $info = $this->repo->find(1);
        if ($info && isset($info['settings_json'])) {
            $info['settings'] = json_decode($info['settings_json'], true);
            unset($info['settings_json']);
        }
        return $info;
    }

    public function update(array $data): ?array
    {
        if (isset($data['settings']) && is_array($data['settings'])) {
            $data['settings_json'] = json_encode($data['settings'], JSON_UNESCAPED_UNICODE);
            unset($data['settings']);
        }
        
        $this->repo->update(1, $data);
        return $this->get();
    }
}
