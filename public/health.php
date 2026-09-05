<?php
// Uptime probe for the portfolio's status board (mkado.dev/status.json) and
// external monitors. Opens a real database connection so a dead DB reports as
// down, and says nothing about versions or environment.

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

try {
    (new App\Invoice())->ping();
    echo '{"status":"ok"}';
} catch (Throwable $e) {
    http_response_code(503);
    echo '{"status":"down"}';
}
