<?php

namespace App\Services;

use App\Repositories\SkillRepository;
use App\Repositories\SkillDefaultRepository;

class SkillService
{
    private SkillRepository $repo;
    private SkillDefaultRepository $defaultRepo;

    public function __construct()
    {
        $this->repo = new SkillRepository();
        $this->defaultRepo = new SkillDefaultRepository();
    }

    public function getDefaults(): ?array
    {
        return $this->defaultRepo->find(1);
    }

    public function updateDefaults(array $data): ?array
    {
        $this->defaultRepo->update(1, $data);
        return $this->getDefaults();
    }

    public function all(): array
    {
        $skills = $this->repo->all();
        foreach ($skills as &$skill) {
            if (isset($skill['effects_json'])) {
                $skill['effects'] = json_decode($skill['effects_json'], true);
                unset($skill['effects_json']);
            }
            if (isset($skill['requirements_json'])) {
                $skill['requirements'] = json_decode($skill['requirements_json'], true);
                unset($skill['requirements_json']);
            }
        }
        return $skills;
    }

    public function create(array $data): array
    {
        if (isset($data['effects']) && is_array($data['effects'])) {
            $data['effects_json'] = json_encode($data['effects'], JSON_UNESCAPED_UNICODE);
            unset($data['effects']);
        }
        if (isset($data['requirements']) && is_array($data['requirements'])) {
            $data['requirements_json'] = json_encode($data['requirements'], JSON_UNESCAPED_UNICODE);
            unset($data['requirements']);
        }
        
        $id = $this->repo->create($data);
        return $this->repo->find($id);
    }

    public function update(int $id, array $data): ?array
    {
        if (isset($data['effects']) && is_array($data['effects'])) {
            $data['effects_json'] = json_encode($data['effects'], JSON_UNESCAPED_UNICODE);
            unset($data['effects']);
        }
        if (isset($data['requirements']) && is_array($data['requirements'])) {
            $data['requirements_json'] = json_encode($data['requirements'], JSON_UNESCAPED_UNICODE);
            unset($data['requirements']);
        }
        
        $this->repo->update($id, $data);
        return $this->repo->find($id);
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id) > 0;
    }
}
