<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\NpcService;

/**
 * NPC控制器
 */
class NpcController extends BaseController
{
    private NpcService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new NpcService();
    }

    public function index(): void
    {
        $type = Request::get('type');
        $mapId = Request::get('map_id');
        $list = $this->service->all($type, $mapId);
        Response::success($list);
    }

    public function store(): void
    {
        $data = Request::validate([
            'name' => 'required|max:100',
            'type' => 'required',
        ]);

        $body = Request::body();
        $npc = $this->service->create($body);
        
        Logger::operation('npc', 'create', $npc['id'], json_encode($body, JSON_UNESCAPED_UNICODE));
        
        Response::success($npc, '创建成功');
    }

    public function update(int $id): void
    {
        $data = Request::body();
        
        $npc = $this->service->update($id, $data);
        
        if (!$npc) {
            Response::error('NPC不存在', 404);
        }

        Logger::operation('npc', 'update', $id, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($npc, '更新成功');
    }

    public function destroy(int $id): void
    {
        $result = $this->service->delete($id);
        
        if (!$result) {
            Response::error('删除失败', 400);
        }

        Logger::operation('npc', 'delete', $id, '删除NPC');
        
        Response::success(null, '删除成功');
    }
}
