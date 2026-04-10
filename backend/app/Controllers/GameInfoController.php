<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\GameInfoService;

/**
 * 游戏基本信息控制器
 */
class GameInfoController extends BaseController
{
    private GameInfoService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new GameInfoService();
    }

    public function show(): void
    {
        $info = $this->service->get();
        Response::success($info);
    }

    public function update(): void
    {
        $data = Request::validate([
            'name' => 'required|max:100',
        ]);

        $info = $this->service->update($data);
        
        Logger::operation('game_info', 'update', 1, json_encode($data, JSON_UNESCAPED_UNICODE));
        
        Response::success($info, '更新成功');
    }
}
