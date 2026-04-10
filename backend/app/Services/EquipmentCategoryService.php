<?php

namespace App\Services;

use App\Repositories\EquipmentCategoryRepository;

class EquipmentCategoryService
{
    private EquipmentCategoryRepository $repo;

    public function __construct()
    {
        $this->repo = new EquipmentCategoryRepository();
    }

    public function all(?string $type = null): array
    {
        return $this->repo->all($type);
    }

    public function create(array $data): array
    {
        $id = $this->repo->create($data);
        return $this->repo->find($id);
    }

    public function update(int $id, array $data): ?array
    {
        $this->repo->update($id, $data);
        return $this->repo->find($id);
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id) > 0;
    }
}
