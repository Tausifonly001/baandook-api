<?php

namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Middleware\AuthMiddleware;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\WorkLogService;

class AdminController
{
    private AttendanceService $attendanceService;
    private WorkLogService $workLogService;

    public function __construct()
    {
        $this->attendanceService = new AttendanceService();
        $this->workLogService = new WorkLogService();
    }

    public function attendanceList(): void
    {
        AuthMiddleware::requireRole('admin', 'super_admin', 'manager');
        $date = $_GET['date'] ?? date('Y-m-d');
        $data = $this->attendanceService->getAllForDate($date);
        ResponseHelper::success($data);
    }

    public function attendanceOverride(): void
    {
        AuthMiddleware::requireRole('admin', 'super_admin');
        $input = json_decode(file_get_contents('php://input'), true);
        $id = (int)($input['id'] ?? 0);
        $status = $input['status'] ?? '';
        if (!$id || !$status) {
            ResponseHelper::validationError(['id and status are required']);
        }
        try {
            $result = $this->attendanceService->adminOverride($id, $status, AuthMiddleware::authenticate()->sub);
            ResponseHelper::success($result, 'Attendance updated');
        } catch (\RuntimeException $e) {
            ResponseHelper::error($e->getMessage(), 400);
        }
    }

    public function workLogs(): void
    {
        AuthMiddleware::requireRole('admin', 'super_admin', 'manager');
        $page = (int)($_GET['page'] ?? 1);
        $filters = [];
        if (!empty($_GET['admin_status'])) $filters['admin_status'] = $_GET['admin_status'];
        if (!empty($_GET['user_id'])) $filters['user_id'] = (int)$_GET['user_id'];
        if (!empty($_GET['date_from'])) $filters['date_from'] = $_GET['date_from'];
        if (!empty($_GET['date_to'])) $filters['date_to'] = $_GET['date_to'];
        $result = $this->workLogService->getAllLogs($filters, max(1, $page));
        ResponseHelper::paginated($result['items'], $result['total'], $result['page'], $result['per_page']);
    }

    public function reviewWorkLog(int $id): void
    {
        AuthMiddleware::requireRole('admin', 'super_admin', 'manager');
        $input = json_decode(file_get_contents('php://input'), true);
        $adminStatus = $input['admin_status'] ?? '';
        $adminRemarks = $input['admin_remarks'] ?? null;
        if (!in_array($adminStatus, ['approved', 'clarification_requested'])) {
            ResponseHelper::validationError(['admin_status must be approved or clarification_requested']);
        }
        try {
            $payload = AuthMiddleware::authenticate();
            $result = $this->workLogService->review($id, $adminStatus, $adminRemarks, $payload->sub);
            ResponseHelper::success($result, 'Work log reviewed');
        } catch (\RuntimeException $e) {
            ResponseHelper::error($e->getMessage(), 400);
        }
    }

    public function employees(): void
    {
        AuthMiddleware::requireRole('admin', 'super_admin');
        $employees = User::getActiveUsers();
        ResponseHelper::success($employees);
    }

    public function employeeDetail(int $id): void
    {
        AuthMiddleware::requireRole('admin', 'super_admin');
        $user = User::findById($id);
        if (!$user) {
            ResponseHelper::notFound('Employee not found');
        }
        unset($user['password']);
        ResponseHelper::success($user);
    }
}
