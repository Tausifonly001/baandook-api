<?php

namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Helpers\ValidationHelper;
use App\Middleware\AuthMiddleware;
use App\Services\LeaveService;

class LeaveController
{
    private LeaveService $leaveService;

    public function __construct()
    {
        $this->leaveService = new LeaveService();
    }

    public function index(): void
    {
        $payload = AuthMiddleware::authenticate();
        $page = (int)($_GET['page'] ?? 1);
        $result = $this->leaveService->getUserLeaves($payload->sub, max(1, $page));
        ResponseHelper::paginated($result['items'], $result['total'], $result['page'], $result['per_page']);
    }

    public function store(): void
    {
        $payload = AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        $validator = new ValidationHelper($input, [
            'leave_type' => 'required|string|in:CL,SL,EL,PL,ML,LWP,Compoff',
            'start_date' => 'required|date',
            'end_date'   => 'required|date',
            'reason'     => 'required|string|max:500',
        ]);
        if (!$validator->validate()) {
            ResponseHelper::validationError($validator->getErrors());
        }
        try {
            $result = $this->leaveService->apply($payload->sub, $input);
            ResponseHelper::success($result, 'Leave applied successfully', 201);
        } catch (\RuntimeException $e) {
            ResponseHelper::error($e->getMessage(), 400);
        }
    }

    public function balance(): void
    {
        $payload = AuthMiddleware::authenticate();
        $result = $this->leaveService->getBalance($payload->sub);
        ResponseHelper::success($result);
    }
}
