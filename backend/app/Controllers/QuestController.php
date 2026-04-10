<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\QuestService;

/**
 * 任务控制器
 */
class QuestController extends BaseController
{
    private QuestService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new QuestService();
    }

    public function index(): void
    {
        $type = Request::get('type');
        $list = $this->service->all($type);
        Response::success($list);
    }

    public function store(): void
    {
        $data = Request::validate([
            'name' => 'required|max:100',
        ]);

        $body = Request::body();
        $quest = $this->service->create($body);
        
        Logger::operation('quest', 'create', $quest['id'], json_encode($body, JSON_UNESCAPED_UNICODE));
        
        Response::success($quest, '创建成功');
    }

    public function update(int $id): void
    {
        $data = Request::body();
        
        $quest = $this->service->update($id, $data);
        
        if (!$quest) {
            Response::error('任务不存在', 404);
        }

        Logger::operation('quest', 'update', $id, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($quest, '更新成功');
    }

    public function destroy(int $id): void
    {
        $result = $this->service->delete($id);
        
        if (!$result) {
            Response::error('删除失败', 400);
        }

        Logger::operation('quest', 'delete', $id, '删除任务');
        
        Response::success(null, '删除成功');
    }
}
