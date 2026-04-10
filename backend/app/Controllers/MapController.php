<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\MapService;

/**
 * 地图控制器
 */
class MapController extends BaseController
{
    private MapService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new MapService();
    }

    public function index(): void
    {
        $parentId = Request::get('parent_id');
        $list = $this->service->all($parentId);
        Response::success($list);
    }

    public function tree(): void
    {
        $tree = $this->service->getTree();
        Response::success($tree);
    }

    public function store(): void
    {
        $data = Request::validate([
            'name' => 'required|max:100',
        ]);

        $body = Request::body();
        $map = $this->service->create($body);
        
        Logger::operation('map', 'create', $map['id'], json_encode($body, JSON_UNESCAPED_UNICODE));
        
        Response::success($map, '创建成功');
    }

    public function update(int $id): void
    {
        $data = Request::body();
        
        $map = $this->service->update($id, $data);
        
        if (!$map) {
            Response::error('地图不存在', 404);
        }

        Logger::operation('map', 'update', $id, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($map, '更新成功');
    }

    public function destroy(int $id): void
    {
        $result = $this->service->delete($id);
        
        if (!$result) {
            Response::error('删除失败，请先删除子地图', 400);
        }

        Logger::operation('map', 'delete', $id, '删除地图');
        
        Response::success(null, '删除成功');
    }
}
