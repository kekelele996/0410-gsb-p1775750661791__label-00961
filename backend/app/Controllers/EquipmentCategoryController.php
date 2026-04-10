<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\EquipmentCategoryService;

/**
 * 装备类别控制器
 */
class EquipmentCategoryController extends BaseController
{
    private EquipmentCategoryService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new EquipmentCategoryService();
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
            'name' => 'required|max:50',
            'type' => 'required',
        ]);

        $body = Request::body();
        $category = $this->service->create($body);
        
        Logger::operation('equipment_category', 'create', $category['id'], json_encode($body, JSON_UNESCAPED_UNICODE));
        
        Response::success($category, '创建成功');
    }

    public function update(int $id): void
    {
        $data = Request::body();
        
        $category = $this->service->update($id, $data);
        
        if (!$category) {
            Response::error('类别不存在', 404);
        }

        Logger::operation('equipment_category', 'update', $id, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($category, '更新成功');
    }

    public function destroy(int $id): void
    {
        $result = $this->service->delete($id);
        
        if (!$result) {
            Response::error('删除失败', 400);
        }

        Logger::operation('equipment_category', 'delete', $id, '删除装备类别');
        
        Response::success(null, '删除成功');
    }
}
