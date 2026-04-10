<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\EventService;

/**
 * 公共事件控制器
 */
class EventController extends BaseController
{
    private EventService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new EventService();
    }

    public function index(): void
    {
        $list = $this->service->all();
        Response::success($list);
    }

    public function store(): void
    {
        $data = Request::validate([
            'name' => 'required|max:100',
            'code' => 'required|max:50',
        ]);

        $body = Request::body();
        $event = $this->service->create($body);
        
        Logger::operation('event', 'create', $event['id'], json_encode($body, JSON_UNESCAPED_UNICODE));
        
        Response::success($event, '创建成功');
    }

    public function update(int $id): void
    {
        $data = Request::body();
        
        $event = $this->service->update($id, $data);
        
        if (!$event) {
            Response::error('事件不存在', 404);
        }

        Logger::operation('event', 'update', $id, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($event, '更新成功');
    }

    public function destroy(int $id): void
    {
        $result = $this->service->delete($id);
        
        if (!$result) {
            Response::error('删除失败', 400);
        }

        Logger::operation('event', 'delete', $id, '删除公共事件');
        
        Response::success(null, '删除成功');
    }
}
