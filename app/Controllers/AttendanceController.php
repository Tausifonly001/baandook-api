<?php

namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Middleware\AuthMiddleware;
use App\Services\AttendanceService;

class AttendanceController
{
    private AttendanceService $attendanceService;

    public function __construct()
    {
        $this->attendanceService = new AttendanceService();
    }

    public function checkIn(): void
    {
        $payload = AuthMiddleware::authenticate();
        try {
            $result = $this->attendanceService->checkIn($payload->sub);
            ResponseHelper::success($result, 'Check-in successful');
        } catch (\RuntimeException $e) {
            ResponseHelper::error($e->getMessage(), 400);
        }
    }

    public function checkOut(): void
    {
        $payload = AuthMiddleware::authenticate();
        try {
            $result = $this->attendanceService->checkOut($payload->sub);
            ResponseHelper::success($result, 'Check-out successful');
        } catch (\RuntimeException $e) {
            ResponseHelper::error($e->getMessage(), 400);
        }
    }

    public function today(): void
    {
        $payload = AuthMiddleware::authenticate();
        $result = $this->attendanceService->getTodayStatus($payload->sub);
        ResponseHelper::success($result, $result ? 'Today status retrieved' : 'Not checked in today');
    }

    public function history(): void
    {
        $payload = AuthMiddleware::authenticate();
        $page = (int)($_GET['page'] ?? 1);
        $perPage = (int)($_GET['per_page'] ?? 20);
        $result = $this->attendanceService->getHistory($payload->sub, max(1, $page), min(50, max(1, $perPage)));
        ResponseHelper::paginated($result['items'], $result['total'], $result['page'], $result['per_page']);
    }

    public function stats(): void
    {
        $payload = AuthMiddleware::authenticate();
        $yearMonth = $_GET['month'] ?? null;
        $result = $this->attendanceService->getMonthlyStats($payload->sub, $yearMonth);
        ResponseHelper::success($result);
    }
}
