<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson()
        );

        $exceptions->render(function (AuthenticationException $exception) {
            return response()->json(['message' => 'Não autenticado.'], 401);
        });

        $exceptions->render(function (AccessDeniedHttpException $exception, Request $request) {
            if ($request->is('api', 'api/*')) {
                return response()->json(['message' => 'Acesso negado.'], 403);
            }
        });

        $exceptions->render(function (HttpException $exception, Request $request) {
            if (! $request->is('api', 'api/*')) {
                return null;
            }

            $status = $exception->getStatusCode();
            $message = match ($status) {
                419 => 'Sessão expirada. Tente novamente.',
                429 => 'Muitas tentativas. Aguarde um minuto e tente novamente.',
                default => null,
            };

            if ($message !== null) {
                return response()->json(['message' => $message], $status, $exception->getHeaders());
            }
        });

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->is('api', 'api/*')) {
                return response()->json(['message' => 'Recurso não encontrado.'], 404);
            }
        });
    })->create();
