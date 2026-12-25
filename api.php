<?php

declare(strict_types=1);

use DoriBot\ApiController;

$app = require __DIR__ . '/src/bootstrap.php';

require_once __DIR__ . '/src/ApiController.php';

$controller = new ApiController($app['pdo'], $app['telegram'], $app['timezone']);
$controller->handle();
