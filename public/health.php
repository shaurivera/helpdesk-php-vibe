<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getConnection();
    $count = (int) $pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();

    echo json_encode([
        'status' => 'ok',
        'service' => 'helpdesk-php-vibe',
        'php_version' => PHP_VERSION,
        'tickets_count' => $count,
        'timestamp' => gmdate('c'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection failed',
    ], JSON_UNESCAPED_UNICODE);
}
