<?php
declare(strict_types=1);

use EmailConfig\Bootstrap\App;

require dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

App::create($_ENV)->run();
