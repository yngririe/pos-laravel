<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
    $middleware->trustProxies(
        at: '*',
        headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR
            | \Illuminate\Http\Request::HEADER_X_FORWARDED_HOST
            | \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT
            | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO
            | \Illuminate\Http\Request::HEADER_X_FORWARDED_AWS_ELB
    );
})
    ->withExceptions(function (Exceptions $exceptions): void {
        // Superadmin and owner pages show how to recover when the database fails.
        $exceptions->render(function (\PDOException $e, Request $request) {
            if ($request->isMethod('GET') && ! $request->expectsJson() && $request->is('super', 'super/*', 'owner', 'owner/*')) {
                return response()->view('super.load-error', [], 503);
            }
        });
        // An expired page (419) goes back with a fresh token instead of a dead end.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            if ($e->getStatusCode() === 419 && ! $request->expectsJson() && $request->is('super/*', 'owner/*')) {
                return back()->with('error_msg', 'This page expired, so nothing changed. Try again.');
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
