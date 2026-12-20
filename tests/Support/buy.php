<?php

/*
| Helper for tests/Concurrency: boots the app in its own process and makes one purchase through the real HTTP stack.
| Usage: php tests/Support/buy.php VND-0001 A1   → prints the HTTP status code.
*/

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);

$request = Request::create("/api/v1/machines/{$argv[1]}/purchase", 'POST', ['slot_code' => $argv[2]], [], [], [
    'HTTP_X_SIMULATOR_KEY' => 'demo-simulator-key',
    'HTTP_ACCEPT' => 'application/json',
]);

echo $kernel->handle($request)->getStatusCode();
