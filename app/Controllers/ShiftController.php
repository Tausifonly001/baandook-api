<?php

namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Middleware\AuthMiddleware;
use App\Services\ShiftService;

class ShiftController
{
    private ShiftService $shiftService;

    public function __construct()
    {
        $this->shiftService = new ShiftService();
    }

    public function myShift(): void
    {
        $payload = AuthMiddleware::authenticate();
        $shift = $this->shiftService->getMyShift($payload->sub);
        ResponseHelper::success($shift);
    }

    public function schedule(): void
    {
        $payload = AuthMiddleware::authenticate();
        $yearMonth = $_GET['month'] ?? date('Y-m');
        $schedule = $this->shiftService->getSchedule($payload->sub, $yearMonth);
        ResponseHelper::success($schedule);
    }
}
