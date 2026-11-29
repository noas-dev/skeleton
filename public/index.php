<?php

declare(strict_types=1);

use Noas\Kernel\Application;

/** @var Application $app */
$app = require __DIR__ . '/../bootstrap.php';

if (function_exists('frankenphp_handle_request')) {
    while (frankenphp_handle_request(static fn() => $app->run())) {
        gc_collect_cycles();
    }
} else {
    $app->run();
}
