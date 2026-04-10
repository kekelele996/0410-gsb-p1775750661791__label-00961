<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\CheckinService;

/**
 * 签到控制器
 */
class CheckinController extends BaseController
{
    private CheckinService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new CheckinService();
    }

    /**
     * 获取签到状态
     */
    public function status(int $playerId): void
    {
        try {
            $status = $this->service->getCheckinStatus($playerId);
            Response::success($status);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 500);
        }
    }

    /**
     * 执行签到
     */
    public function checkin(int $playerId): void
    {
        try {
            $result = $this->service->doCheckin($playerId);
            
            if ($result['success']) {
                Response::success($result, $result['message']);
            } else {
                Response::error($result['message'], 400);
            }
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 500);
        }
    }
}
