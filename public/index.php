<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

$title = 'Analyze Job - Job Analyzer';
$currentPage = 'index';

ob_start();
include dirname(__DIR__) . '/templates/form.php';
include dirname(__DIR__) . '/templates/result.php';
$content = ob_get_clean();

include dirname(__DIR__) . '/templates/layout.php';
