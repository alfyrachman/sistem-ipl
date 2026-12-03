<?php

use App\Http\Middleware\ForcePasswordChangeMiddleware;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

$application = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'password.forced' => ForcePasswordChangeMiddleware::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'payment/midtrans/notification',
        ]);

        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->report(function (QueryException $e) {
            $cause = $e->getPrevious()?->getMessage() ?? 'Database error';
            Log::error('Database query gagal: '.$cause.' (SQL: '.$e->getSql().')');
        })->stop();
    })->create();

if (getenv('VERCEL')) {
    $application->useStoragePath('/tmp/storage');
}

return $application;
