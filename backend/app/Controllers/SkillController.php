<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\SkillService;

/**
 * 技能控制器
 */
class SkillController extends BaseController
{
    private SkillService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new SkillService();
    }

    public function getDefaults(): void
    {
        $defaults = $this->service->getDefaults();
        Response::success($defaults);
    }

    public function updateDefaults(): void
    {
        $data = Request::body();
        
        $defaults = $this->service->updateDefaults($data);
        
        Logger::operation('skill_default', 'update', 1, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($defaults, '更新成功');
    }

    public function index(): void
    {
        $list = $this->service->all();
        Response::success($list);
    }

    public function store(): void
    {
        $data = Request::validate([
            'name' => 'required|max:50',
            'code' => 'required|max:50',
        ]);

        $body = Request::body();
        $skill = $this->service->create($body);
        
        Logger::operation('skill', 'create', $skill['id'], json_encode($body, JSON_UNESCAPED_UNICODE));
        
        Response::success($skill, '创建成功');
    }

    public function update(int $id): void
    {
        $data = Request::body();
        
        $skill = $this->service->update($id, $data);
        
        if (!$skill) {
            Response::error('技能不存在', 404);
        }

        Logger::operation('skill', 'update', $id, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($skill, '更新成功');
    }

    public function destroy(int $id): void
    {
        $result = $this->service->delete($id);
        
        if (!$result) {
            Response::error('删除失败', 400);
        }

        Logger::operation('skill', 'delete', $id, '删除技能');
        
        Response::success(null, '删除成功');
    }
}
