<?php

namespace App\Services;

use App\Models\WorkLog;

class WorkLogService
{
    public function create(int $userId, array $data): array
    {
        $id = WorkLog::create([
            'user_id'    => $userId,
            'work_date'  => $data['work_date'],
            'task_title' => $data['task_title'],
            'project'    => $data['project'],
            'summary'    => $data['summary'],
            'description'=> $data['description'],
            'status'     => $data['status'] ?? 'in_progress',
            'blockers'   => $data['blockers'] ?? null,
            'remarks'    => $data['remarks'] ?? null,
        ]);
        return WorkLog::findById($id);
    }

    public function update(int $id, int $userId, array $data): array
    {
        if (!WorkLog::belongsToUser($id, $userId)) {
            throw new \RuntimeException('Work log not found or access denied');
        }
        WorkLog::update($id, $data);
        return WorkLog::findById($id);
    }

    public function getUserLogs(int $userId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $items = WorkLog::getUserLogs($userId, $perPage, $offset);
        $total = WorkLog::getUserLogsCount($userId);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function getAllLogs(array $filters, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $items = WorkLog::getAllLogs($filters, $perPage, $offset);
        $total = WorkLog::getAllLogsCount($filters);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function review(int $id, string $adminStatus, ?string $adminRemarks, int $reviewedBy): array
    {
        $log = WorkLog::findById($id);
        if (!$log) {
            throw new \RuntimeException('Work log not found');
        }
        WorkLog::review($id, $adminStatus, $adminRemarks, $reviewedBy);
        return WorkLog::findById($id);
    }

    public function getPendingCount(): int
    {
        return WorkLog::getPendingCount();
    }
}
