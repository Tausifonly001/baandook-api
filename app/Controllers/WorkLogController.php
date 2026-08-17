<?php

namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Helpers\ValidationHelper;
use App\Middleware\AuthMiddleware;
use App\Services\WorkLogService;

class WorkLogController
{
    private WorkLogService $workLogService;

    public function __construct()
    {
        $this->workLogService = new WorkLogService();
    }

    public function index(): void
    {
        $payload = AuthMiddleware::authenticate();
        $page = (int)($_GET['page'] ?? 1);
        $result = $this->workLogService->getUserLogs($payload->sub, max(1, $page));
        ResponseHelper::paginated($result['items'], $result['total'], $result['page'], $result['per_page']);
    }

    public function show(int $id): void
    {
        $payload = AuthMiddleware::authenticate();
        $log = \App\Models\WorkLog::findById($id);
        if (!$log || $log['user_id'] != $payload->sub) {
            ResponseHelper::notFound('Work log not found');
        }
        ResponseHelper::success($log);
    }

    public function store(): void
    {
        $payload = AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        $validator = new ValidationHelper($input, [
            'work_date'    => 'required|date',
            'task_title'   => 'required|string|max:255',
            'project'      => 'required|string|max:100',
            'summary'      => 'required|string|min:10|max:500',
            'description'  => 'required|string|min:10',
            'status'       => 'string|in:in_progress,completed,blocked',
        ]);
        if (!$validator->validate()) {
            ResponseHelper::validationError($validator->getErrors());
        }
        try {
            $result = $this->workLogService->create($payload->sub, $input);
            ResponseHelper::success($result, 'Work log created', 201);
        } catch (\RuntimeException $e) {
            ResponseHelper::error($e->getMessage(), 400);
        }
    }

    public function update(int $id): void
    {
        $payload = AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            $result = $this->workLogService->update($id, $payload->sub, $input);
            ResponseHelper::success($result, 'Work log updated');
        } catch (\RuntimeException $e) {
            ResponseHelper::error($e->getMessage(), 400);
        }
    }
}
