<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\AttributeService;

/**
 * 属性定义控制器
 */
class AttributeController extends BaseController
{
    private AttributeService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new AttributeService();
    }

    public function index(): void
    {
        $list = $this->service->all();
        Response::success($list);
    }

    public function store(): void
    {
        $data = Request::validate([
            'code' => 'required|max:50',
            'name' => 'required|max:50',
        ]);

        $body = Request::body();
        $attribute = $this->service->create($body);
        
        Logger::operation('attribute', 'create', $attribute['id'], json_encode($body, JSON_UNESCAPED_UNICODE));
        
        Response::success($attribute, '创建成功');
    }

    public function update(int $id): void
    {
        $data = Request::body();
        
        $attribute = $this->service->update($id, $data);
        
        if (!$attribute) {
            Response::error('属性不存在', 404);
        }

        Logger::operation('attribute', 'update', $id, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($attribute, '更新成功');
    }

    public function destroy(int $id): void
    {
        $result = $this->service->delete($id);
        
        if (!$result) {
            Response::error('删除失败', 400);
        }

        Logger::operation('attribute', 'delete', $id, '删除属性');
        
        Response::success(null, '删除成功');
    }
}
