<?php
declare(strict_types=1);

function require_authenticated_user_id(): int
{
    $userId = $_SESSION['user_id'] ?? null;

    if (!is_int($userId) || $userId < 1) {
        send_json([
            'error' => 'authentication_required',
            'message' => 'Vous devez être connecté pour accéder à cette ressource.',
        ], 401);
    }

    return $userId;
}
