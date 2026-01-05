<?php

declare(strict_types=1);

return [
    'name' => 'Job Analyzer',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'timezone' => 'UTC',
    'log_path' => dirname(__DIR__) . '/logs',
];
