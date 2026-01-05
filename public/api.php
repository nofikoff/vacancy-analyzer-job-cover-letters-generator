<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Database\Connection;
use App\Repositories\JobRepository;
use App\Services\JobAnalyzer;
use App\Services\OpenAIService;
use Dotenv\Dotenv;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;

header('Content-Type: application/json; charset=utf-8');

$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

$appConfig = require dirname(__DIR__) . '/config/app.php';
$openaiConfig = require dirname(__DIR__) . '/config/openai.php';

$logger = new Logger('api');
$logger->pushHandler(new StreamHandler($appConfig['log_path'] . '/api.log', Logger::DEBUG));

$errorLogger = new Logger('error');
$errorLogger->pushHandler(new StreamHandler($appConfig['log_path'] . '/error.log', Logger::ERROR));

function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function getJsonInput(): array
{
    $input = file_get_contents('php://input');
    if (empty($input)) {
        return [];
    }

    $data = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [];
    }

    return $data;
}

function validateUrl(string $url): bool
{
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function sanitizeString(string $value): string
{
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

try {
    $action = $_GET['action'] ?? '';

    $repository = new JobRepository();
    $openAIService = new OpenAIService($openaiConfig, null, $logger);
    $analyzer = new JobAnalyzer($openAIService, $repository, $logger);

    switch ($action) {
        case 'analyze':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $input = getJsonInput();
            $url = $input['url'] ?? '';
            $description = $input['description'] ?? '';

            if (empty($url) || !validateUrl($url)) {
                jsonResponse(['success' => false, 'error' => 'Invalid URL'], 400);
            }

            if (empty($description) || mb_strlen($description) < 50) {
                jsonResponse(['success' => false, 'error' => 'Job description must be at least 50 characters'], 400);
            }

            $result = $analyzer->analyze($url, $description);

            if ($result['duplicate']) {
                jsonResponse([
                    'success' => false,
                    'duplicate' => true,
                    'message' => $result['message'],
                    'data' => $result['data'],
                ]);
            }

            jsonResponse([
                'success' => $result['success'],
                'data' => $result['data'],
                'error' => $result['error'] ?? null,
            ]);
            break;

        case 'check_duplicate':
            $url = $_GET['url'] ?? '';

            if (empty($url)) {
                jsonResponse(['success' => false, 'error' => 'URL is required'], 400);
            }

            $existing = $analyzer->checkDuplicate($url);

            jsonResponse([
                'success' => true,
                'exists' => $existing !== null,
                'data' => $existing,
            ]);
            break;

        case 'update_comment':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $input = getJsonInput();
            $id = (int)($input['id'] ?? 0);
            $comment = $input['comment'] ?? null;

            if ($id <= 0) {
                jsonResponse(['success' => false, 'error' => 'Invalid ID'], 400);
            }

            if ($comment !== null) {
                $comment = sanitizeString($comment);
            }

            $success = $repository->updateComment($id, $comment);

            jsonResponse(['success' => $success]);
            break;

        case 'delete':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
            }

            $input = getJsonInput();
            $id = (int)($input['id'] ?? 0);

            if ($id <= 0) {
                jsonResponse(['success' => false, 'error' => 'Invalid ID'], 400);
            }

            $success = $repository->delete($id);

            jsonResponse(['success' => $success]);
            break;

        case 'get':
            $id = (int)($_GET['id'] ?? 0);

            if ($id <= 0) {
                jsonResponse(['success' => false, 'error' => 'Invalid ID'], 400);
            }

            $vacancy = $repository->findById($id);

            if ($vacancy === null) {
                jsonResponse(['success' => false, 'error' => 'Not found'], 404);
            }

            jsonResponse(['success' => true, 'data' => $vacancy]);
            break;

        case 'list':
            $filters = [];

            if (!empty($_GET['status'])) {
                $filters['status'] = $_GET['status'];
            }

            if (!empty($_GET['date_filter'])) {
                switch ($_GET['date_filter']) {
                    case '7days':
                        $filters['date_from'] = date('Y-m-d H:i:s', strtotime('-7 days'));
                        break;
                    case '30days':
                        $filters['date_from'] = date('Y-m-d H:i:s', strtotime('-30 days'));
                        break;
                }
            }

            if (!empty($_GET['search'])) {
                $filters['search'] = $_GET['search'];
            }

            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = 20;
            $filters['limit'] = $limit;
            $filters['offset'] = ($page - 1) * $limit;

            $vacancies = $repository->findAll($filters);
            $total = $repository->count($filters);

            jsonResponse([
                'success' => true,
                'data' => $vacancies,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => (int)ceil($total / $limit),
                ],
            ]);
            break;

        case 'statistics':
            $stats = $repository->getStatistics();
            jsonResponse(['success' => true, 'data' => $stats]);
            break;

        default:
            jsonResponse(['success' => false, 'error' => 'Unknown action'], 400);
    }
} catch (Throwable $e) {
    $errorLogger->error($e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
    ]);

    $showError = $appConfig['debug'] ?? false;

    jsonResponse([
        'success' => false,
        'error' => $showError ? $e->getMessage() : 'Internal server error',
    ], 500);
}
