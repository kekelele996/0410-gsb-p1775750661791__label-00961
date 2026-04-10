<?php

namespace App\Services;

use App\Repositories\PageTemplateRepository;

class PageTemplateService
{
    private PageTemplateRepository $repo;

    public function __construct()
    {
        $this->repo = new PageTemplateRepository();
    }

    public function all(): array
    {
        $templates = $this->repo->all();
        foreach ($templates as &$template) {
            if (isset($template['variables_json'])) {
                $template['variables'] = json_decode($template['variables_json'], true);
                unset($template['variables_json']);
            }
        }
        return $templates;
    }

    public function create(array $data): array
    {
        if (isset($data['variables']) && is_array($data['variables'])) {
            $data['variables_json'] = json_encode($data['variables'], JSON_UNESCAPED_UNICODE);
            unset($data['variables']);
        }
        $data['is_system'] = 0;
        
        $id = $this->repo->create($data);
        return $this->repo->find($id);
    }

    public function update(int $id, array $data): ?array
    {
        if (isset($data['variables']) && is_array($data['variables'])) {
            $data['variables_json'] = json_encode($data['variables'], JSON_UNESCAPED_UNICODE);
            unset($data['variables']);
        }
        
        $this->repo->update($id, $data);
        return $this->repo->find($id);
    }

    public function delete(int $id): bool
    {
        $template = $this->repo->find($id);
        if ($template && $template['is_system']) {
            return false;
        }
        return $this->repo->delete($id) > 0;
    }
}
