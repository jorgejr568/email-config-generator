<?php
declare(strict_types=1);

use EmailConfig\Bootstrap\App;

require dirname(__DIR__) . '/vendor/autoload.php';

$appRoot = dirname(__DIR__);
$dotenv = Dotenv\Dotenv::createImmutable($appRoot);
$dotenv->safeLoad();

App::create($_ENV, $appRoot)->run();
