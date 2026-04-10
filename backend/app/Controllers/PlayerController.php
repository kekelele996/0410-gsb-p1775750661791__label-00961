<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\PlayerService;

/**
 * 玩家管理控制器
 */
class PlayerController extends BaseController
{
    private PlayerService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new PlayerService();
    }

    public function index(): void
    {
        $page = (int) Request::get('page', 1);
        $pageSize = (int) Request::get('page_size', 20);
        $keyword = Request::get('keyword', '');

        $result = $this->service->paginate($page, $pageSize, $keyword);
        
        Response::paginate($result['items'], $result['total'], $page, $pageSize);
    }

    public function show(int $id): void
    {
        $player = $this->service->find($id);
        
        if (!$player) {
            Response::error('玩家不存在', 404);
        }

        Response::success($player);
    }

    public function update(int $id): void
    {
        $data = Request::body();
        
        $player = $this->service->update($id, $data);
        
        if (!$player) {
            Response::error('玩家不存在', 404);
        }

        Logger::operation('player', 'update', $id, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($player, '更新成功');
    }

    public function gift(int $id): void
    {
        $data = Request::validate([
            'item_id' => 'required',
            'quantity' => 'required',
        ]);

        $result = $this->service->giftItem($id, (int) $data['item_id'], (int) $data['quantity']);
        
        if (!$result['success']) {
            Response::error($result['message'], 400);
        }

        Logger::operation('player', 'gift', $id, "赠送物品ID:{$data['item_id']},数量:{$data['quantity']}");
        
        Response::success(null, $result['message']);
    }

    public function destroy(int $id): void
    {
        $result = $this->service->delete($id);
        
        if (!$result) {
            Response::error('删除失败', 400);
        }

        Logger::operation('player', 'delete', $id, '删除玩家');
        
        Response::success(null, '删除成功');
    }
}
