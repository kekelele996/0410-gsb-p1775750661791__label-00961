<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Auth;
use App\Core\Logger;
use App\Services\CheckInService;

class CheckInController extends BaseController
{
    private CheckInService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new CheckInService();
    }

    public function status(): void
    {
        $playerId = Auth::playerId();
        $status = $this->service->getTodayStatus($playerId);

        Response::success($status);
    }

    public function doCheckIn(): void
    {
        $playerId = Auth::playerId();
        $result = $this->service->doCheckIn($playerId);

        if (!$result['success']) {
            Response::error($result['message'], 400);
        }

        Logger::operation('check_in', 'check_in', $playerId, "玩家签到");

        Response::success($result, $result['message']);
    }

    public function calendar(): void
    {
        $playerId = Auth::playerId();
        $year = (int) Request::get('year', date('Y'));
        $month = (int) Request::get('month', date('m'));

        $calendar = $this->service->getMonthCalendar($playerId, $year, $month);

        Response::success($calendar);
    }
}
