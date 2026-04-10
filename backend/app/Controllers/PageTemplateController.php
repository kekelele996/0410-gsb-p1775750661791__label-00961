<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\PageTemplateService;

/**
 * 页面模板控制器
 */
class PageTemplateController extends BaseController
{
    private PageTemplateService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new PageTemplateService();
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
        $template = $this->service->create($body);
        
        Logger::operation('page_template', 'create', $template['id'], json_encode($body, JSON_UNESCAPED_UNICODE));
        
        Response::success($template, '创建成功');
    }

    public function update(int $id): void
    {
        $data = Request::body();
        
        $template = $this->service->update($id, $data);
        
        if (!$template) {
            Response::error('模板不存在', 404);
        }

        Logger::operation('page_template', 'update', $id, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($template, '更新成功');
    }

    public function destroy(int $id): void
    {
        $result = $this->service->delete($id);
        
        if (!$result) {
            Response::error('系统模板不能删除', 400);
        }

        Logger::operation('page_template', 'delete', $id, '删除页面模板');
        
        Response::success(null, '删除成功');
    }
}
