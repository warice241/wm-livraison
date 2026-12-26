<?php
declare(strict_types=1);

function send_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_body(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== 0) {
        send_json([
            'error' => 'invalid_content_type',
            'message' => 'Le contenu doit être envoyé au format JSON.',
        ], 400);
    }

    try {
        $payload = json_decode(
            file_get_contents('php://input'),
            false,
            512,
            JSON_THROW_ON_ERROR
        );
    } catch (JsonException) {
        send_json([
            'error' => 'invalid_json',
            'message' => 'Le corps de la requête contient un JSON invalide.',
        ], 400);
    }

    if (!$payload instanceof stdClass) {
        send_json([
            'error' => 'invalid_json',
            'message' => 'Le corps de la requête doit être un objet JSON.',
        ], 400);
    }

    return get_object_vars($payload);
}

function require_csrf_token(): void
{
    $expected = $_SESSION['csrf_token'] ?? '';
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (
        !is_string($expected)
        || !is_string($provided)
        || $expected === ''
        || !hash_equals($expected, $provided)
    ) {
        send_json([
            'error' => 'csrf_validation_failed',
            'message' => 'La vérification de sécurité a échoué. Rechargez la page.',
        ], 403);
    }
}
