<?php

use Illuminate\Foundation\Application;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', health: '/up')
    ->withMiddleware()
    ->withExceptions()
    ->create();

if (PHP_OS_FAMILY === 'Windows') {
    $drive = substr($app->basePath(), 0, 2);
    $app->addAbsoluteCachePathPrefix($drive.'\\');
    $app->addAbsoluteCachePathPrefix($drive.'/');
}

return $app;
