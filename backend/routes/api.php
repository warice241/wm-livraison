<?php
declare(strict_types=1);

function dispatch_api(PDO $database, string $method, string $path): never
{
    $authController = new AuthController(new User($database));
    $commandeController = new CommandeController(new Commande($database));

    if ($method === 'GET' && $path === '/api/csrf') {
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        send_json(['csrf_token' => $_SESSION['csrf_token']]);
    }

    if ($method === 'POST' && $path === '/api/register') {
        require_csrf_token();
        $authController->register(read_json_body());
    }

    if ($method === 'POST' && $path === '/api/login') {
        require_csrf_token();
        $authController->login(read_json_body());
    }

    if ($method === 'POST' && $path === '/api/logout') {
        require_authenticated_user_id();
        require_csrf_token();
        $authController->logout();
    }

    if ($method === 'GET' && $path === '/api/me') {
        $authController->currentUser(require_authenticated_user_id());
    }

    if ($method === 'GET' && $path === '/api/dashboard') {
        $commandeController->statistics(require_authenticated_user_id());
    }

    if ($method === 'GET' && $path === '/api/commandes') {
        $commandeController->list(require_authenticated_user_id());
    }

    if ($method === 'POST' && $path === '/api/commandes') {
        $userId = require_authenticated_user_id();
        require_csrf_token();
        $commandeController->create($userId, read_json_body());
    }

    if (preg_match('~^/api/commandes/([0-9]+)/statut$~D', $path, $matches) === 1) {
        if ($method === 'PATCH') {
            $userId = require_authenticated_user_id();
            require_csrf_token();
            $id = filter_var($matches[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($id === false) {
                send_json(['error' => 'not_found', 'message' => 'Cette commande est introuvable.'], 404);
            }

            $commandeController->updateStatus($userId, $id, read_json_body());
        }
    }

    if (preg_match('~^/api/commandes/([0-9]+)$~D', $path, $matches) === 1) {
        $id = filter_var($matches[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false) {
            send_json(['error' => 'not_found', 'message' => 'Cette commande est introuvable.'], 404);
        }

        if ($method === 'GET') {
            $commandeController->show(require_authenticated_user_id(), $id);
        }

        if ($method === 'PUT') {
            $userId = require_authenticated_user_id();
            require_csrf_token();
            $commandeController->update($userId, $id, read_json_body());
        }

        if ($method === 'DELETE') {
            $userId = require_authenticated_user_id();
            require_csrf_token();
            $commandeController->delete($userId, $id);
        }
    }

    send_json([
        'error' => 'not_found',
        'message' => 'Cette route API est introuvable.',
    ], 404);
}
