<?php

namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Helpers\ValidationHelper;
use App\Middleware\AuthMiddleware;
use App\Services\ProfileService;

class ProfileController
{
    private ProfileService $profileService;

    public function __construct()
    {
        $this->profileService = new ProfileService();
    }

    public function show(): void
    {
        $payload = AuthMiddleware::authenticate();
        $profile = $this->profileService->getProfile($payload->sub);
        if (!$profile) {
            ResponseHelper::notFound('Profile not found');
        }
        ResponseHelper::success($profile);
    }

    public function update(): void
    {
        $payload = AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            $result = $this->profileService->updateProfile($payload->sub, $input);
            ResponseHelper::success($result, 'Profile updated');
        } catch (\RuntimeException $e) {
            ResponseHelper::error($e->getMessage(), 400);
        }
    }

    public function uploadPhoto(): void
    {
        $payload = AuthMiddleware::authenticate();
        if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            ResponseHelper::validationError(['Photo upload failed']);
        }
        $file = $_FILES['photo'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowedTypes)) {
            ResponseHelper::validationError(['Invalid file type. Allowed: jpeg, png, gif, webp']);
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            ResponseHelper::validationError(['File size must be less than 5MB']);
        }
        $uploadDir = __DIR__ . '/../../storage/uploads/profiles/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'user_' . $payload->sub . '_' . time() . '.' . $ext;
        $path = $uploadDir . $filename;
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            ResponseHelper::error('Failed to save file', 500);
        }
        $result = $this->profileService->updatePhoto($payload->sub, 'storage/uploads/profiles/' . $filename);
        ResponseHelper::success($result, 'Photo updated');
    }

    public function updatePassword(): void
    {
        $payload = AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        $validator = new ValidationHelper($input, [
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8',
        ]);
        if (!$validator->validate()) {
            ResponseHelper::validationError($validator->getErrors());
        }
        try {
            $this->profileService->updatePassword(
                $payload->sub,
                $input['current_password'],
                $input['new_password']
            );
            ResponseHelper::success(null, 'Password updated');
        } catch (\RuntimeException $e) {
            ResponseHelper::error($e->getMessage(), 400);
        }
    }
}
