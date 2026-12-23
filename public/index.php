<?php

declare(strict_types=1);

use Foxbox\Pairing\App;
use Foxbox\Pairing\Controller\LessonController;
use Psr\Log\LoggerInterface;

require dirname(__DIR__) . '/vendor/autoload.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');

$app = App::boot();
$method = $_SERVER['REQUEST_METHOD'];
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

try {
    $controller = $app->get(LessonController::class);
    $input = json_decode((string) file_get_contents('php://input'), true);

    // TODO: replace with a real router (backlog #4).
    $response = match (true) {
        $method === 'GET' && $path === '/search'
            => $controller->search((string) ($_GET['q'] ?? '')),
        $method === 'GET' && preg_match('#^/lessons/(\d+)$#', $path, $m) === 1
            => $controller->show((int) $m[1]),
        $method === 'PATCH' && preg_match('#^/lessons/(\d+)$#', $path, $m) === 1
            => $controller->update((int) $m[1], is_array($input) ? $input : []),
        $method === 'POST' && preg_match('#^/lessons/(\d+)/publish$#', $path, $m) === 1
            => $controller->publish((int) $m[1]),
        default
            => ['status' => 404, 'body' => ['success' => false, 'error' => 'Not found']],
    };
} catch (\Throwable $e) {
    $app->get(LoggerInterface::class)->error('Request failed', [
        'request' => $method . ' ' . $path,
        'error' => $e->getMessage(),
    ]);

    $response = ['status' => 500, 'body' => ['success' => false, 'error' => 'Internal Server Error']];
}

http_response_code($response['status']);
header('Content-Type: application/json');
echo json_encode($response['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
