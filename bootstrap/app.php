<?php

use App\Http\Middleware\EnsureSuperAdmin;
use Asnec\Tenants\App\Http\Middleware\ResolveTenant;
use Asnec\Users\App\Http\Middleware\AuthenticateWithToken;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\UnauthorizedException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'auth'                   => \App\Http\Middleware\Authenticate::class,
            'admin.auth'             => EnsureSuperAdmin::class,
            'check.token.expiration' => AuthenticateWithToken::class,
            'cors'                   => \Illuminate\Http\Middleware\HandleCors::class,
            'resolve.tenant'         => ResolveTenant::class,
        ]);
        $middleware->api(prepend: [
            \Illuminate\Http\Middleware\HandleCors::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {

                $status = match (true) {
                    $e instanceof NotFoundHttpException => 404,
                    $e instanceof AuthenticationException => 401,
                    $e instanceof UnauthorizedException => 403,
                    $e instanceof MethodNotAllowedException => 405,
                    $e instanceof ValidationException => 422,
                    default => 500,
                };

                $message = match (true) {
                    $e instanceof NotFoundHttpException => "Cette ressource n'existe pas",
                    $e instanceof AuthenticationException => 'Authentification requise',
                    $e instanceof UnauthorizedException => "Vous n'êtes pas habilité à accéder à cette ressource",
                    $e instanceof MethodNotAllowedException => "Cette méthode HTTP n'est pas supportée pour cette route",
                    $e instanceof ValidationException => "Les données envoyées ne sont pas valides",
                    default => "Une erreur inattendue s'est produite",
                };

                if ($e instanceof ValidationException) {
                    $errors = $e->validator->getMessageBag()->toArray();

                    $display_errors = [];

                    foreach ($errors as $value) {
                        $display_errors[] = $value[0];
                    }

                    return response()->json([
                        'status' => false,
                        'msg' => $message,
                        'errors' => $display_errors,
                    ], $status);
                }

                return response()->json([
                    'status' => false,
                    'msg' => $message,
                    'errors' => $e->getMessage(),
                ], $status);
            }
        });
    })->create();
