<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\CheckInService;

class CheckInController extends BaseController
{
    private CheckInService $service;

    public function __construct()
    {
        $this->service = new CheckInService();
    }

    public function status(int $playerId): void
    {
        $status = $this->service->getCheckInStatus($playerId);
        Response::json($status);
    }

    public function calendar(int $playerId): void
    {
        $yearMonth = Request::get('year_month', date('Y-m'));
        $calendar = $this->service->getMonthCalendar($playerId, $yearMonth);
        Response::json($calendar);
    }

    public function doCheckIn(int $playerId): void
    {
        $result = $this->service->doCheckIn($playerId);
        if (!$result['success']) {
            Response::error($result['message'], 400);
            return;
        }
        Response::json($result['data']);
    }
}