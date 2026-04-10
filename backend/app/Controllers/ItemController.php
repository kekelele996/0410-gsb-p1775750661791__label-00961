<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\ItemService;

/**
 * 物品控制器
 */
class ItemController extends BaseController
{
    private ItemService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new ItemService();
    }

    public function index(): void
    {
        $categoryId = Request::get('category_id');
        $list = $this->service->all($categoryId);
        Response::success($list);
    }

    public function store(): void
    {
        $data = Request::validate([
            'name' => 'required|max:100',
            'code' => 'required|max:50',
            'category_id' => 'required|integer',
        ]);

        $body = Request::body();
        $item = $this->service->create($body);
        
        Logger::operation('item', 'create', $item['id'], json_encode($body, JSON_UNESCAPED_UNICODE));
        
        Response::success($item, '创建成功');
    }

    public function update(int $id): void
    {
        $data = Request::body();
        
        $item = $this->service->update($id, $data);
        
        if (!$item) {
            Response::error('物品不存在', 404);
        }

        Logger::operation('item', 'update', $id, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($item, '更新成功');
    }

    public function destroy(int $id): void
    {
        $result = $this->service->delete($id);
        
        if (!$result) {
            Response::error('删除失败', 400);
        }

        Logger::operation('item', 'delete', $id, '删除物品');
        
        Response::success(null, '删除成功');
    }
}
