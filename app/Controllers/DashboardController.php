<?php

namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Middleware\AuthMiddleware;
use App\Services\DashboardService;
use App\Services\AttendanceService;
use App\Services\WorkLogService;
use App\Services\NotificationService;
use App\Services\ShiftService;

class DashboardController
{
    private DashboardService $dashboardService;

    public function __construct()
    {
        $this->dashboardService = new DashboardService(
            new AttendanceService(),
            new WorkLogService(),
            new NotificationService(),
            new ShiftService(),
        );
    }

    public function employee(): void
    {
        $payload = AuthMiddleware::authenticate();
        $data = $this->dashboardService->getEmployeeDashboard($payload->sub);
        ResponseHelper::success($data);
    }

    public function admin(): void
    {
        $payload = AuthMiddleware::requireRole('admin', 'super_admin');
        $data = $this->dashboardService->getAdminStats($payload->sub);
        ResponseHelper::success($data);
    }
}
