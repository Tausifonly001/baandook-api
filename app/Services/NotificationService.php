<?php

namespace App\Services;

use App\Models\Notification as NotificationModel;

class NotificationService
{
    public function getUserNotifications(int $userId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $items = NotificationModel::getUserNotifications($userId, $perPage, $offset);
        $total = NotificationModel::getUserNotificationsCount($userId);
        $items = array_map(function ($item) {
            $item['id'] = (int)$item['id'];
            $item['is_read'] = (bool)$item['is_read'];
            if ($item['metadata']) {
                $item['metadata'] = json_decode($item['metadata'], true);
            }
            return $item;
        }, $items);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function getUnreadCount(int $userId): int
    {
        return NotificationModel::getUnreadCount($userId);
    }

    public function getRecent(int $userId, int $limit = 5): array
    {
        $items = NotificationModel::getRecent($userId, $limit);
        return array_map(function ($item) {
            $item['id'] = (int)$item['id'];
            $item['is_read'] = (bool)$item['is_read'];
            return $item;
        }, $items);
    }

    public function markAsRead(int $id, int $userId): bool
    {
        return NotificationModel::markAsRead($id, $userId);
    }

    public function markAllAsRead(int $userId): int
    {
        return NotificationModel::markAllAsRead($userId);
    }

    public function delete(int $id, int $userId): bool
    {
        return NotificationModel::delete($id, $userId);
    }
}
