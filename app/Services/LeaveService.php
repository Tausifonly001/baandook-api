<?php

namespace App\Services;

use App\Models\LeaveRequest;

class LeaveService
{
    public function apply(int $userId, array $data): array
    {
        $id = LeaveRequest::create([
            'user_id'    => $userId,
            'leave_type' => $data['leave_type'],
            'start_date' => $data['start_date'],
            'end_date'   => $data['end_date'],
            'reason'     => $data['reason'],
        ]);
        $leave = LeaveRequest::findById($id);
        $this->notifyManager($userId, $leave);
        return $leave;
    }

    public function getUserLeaves(int $userId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $items = LeaveRequest::getUserLeaves($userId, $perPage, $offset);
        $total = LeaveRequest::getUserLeavesCount($userId);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function getBalance(int $userId): array
    {
        return LeaveRequest::getBalance($userId);
    }

    private function notifyManager(int $userId, ?array $leave): void
    {
        if (!$leave) return;
        $userModel = new \App\Models\User();
        $manager = $userModel->getReportingManager($userId);
        if ($manager) {
            \App\Models\Notification::create([
                'user_id'     => $manager['id'],
                'type'        => 'approval',
                'title'       => 'Leave Request',
                'message'     => "{$leave['user_name']} applied for {$leave['leave_type']} leave",
                'action_url'  => "/leaves/review/{$leave['id']}",
                'entity_type' => 'leave_request',
                'entity_id'   => $leave['id'],
            ]);
        }
    }
}
