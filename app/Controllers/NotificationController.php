<?php

namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Middleware\AuthMiddleware;
use App\Services\NotificationService;

class NotificationController
{
    private NotificationService $notificationService;

    public function __construct()
    {
        $this->notificationService = new NotificationService();
    }

    public function index(): void
    {
        $payload = AuthMiddleware::authenticate();
        $page = (int)($_GET['page'] ?? 1);
        $result = $this->notificationService->getUserNotifications($payload->sub, max(1, $page));
        ResponseHelper::paginated($result['items'], $result['total'], $result['page'], $result['per_page']);
    }

    public function unreadCount(): void
    {
        $payload = AuthMiddleware::authenticate();
        $count = $this->notificationService->getUnreadCount($payload->sub);
        ResponseHelper::success(['count' => $count]);
    }

    public function recent(): void
    {
        $payload = AuthMiddleware::authenticate();
        $limit = (int)($_GET['limit'] ?? 5);
        $items = $this->notificationService->getRecent($payload->sub, min(20, max(1, $limit)));
        $unreadCount = $this->notificationService->getUnreadCount($payload->sub);
        ResponseHelper::success([
            'notifications' => $items,
            'unread_count'  => $unreadCount,
        ]);
    }

    public function markRead(): void
    {
        $payload = AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        $id = (int)($input['id'] ?? 0);
        if (!$id) {
            ResponseHelper::validationError(['id is required']);
        }
        $result = $this->notificationService->markAsRead($id, $payload->sub);
        ResponseHelper::success(['updated' => $result]);
    }

    public function markAllRead(): void
    {
        $payload = AuthMiddleware::authenticate();
        $count = $this->notificationService->markAllAsRead($payload->sub);
        ResponseHelper::success(['updated' => $count]);
    }

    public function destroy(int $id): void
    {
        $payload = AuthMiddleware::authenticate();
        $result = $this->notificationService->delete($id, $payload->sub);
        if (!$result) {
            ResponseHelper::notFound('Notification not found');
        }
        ResponseHelper::success(null, 'Notification deleted');
    }
}
