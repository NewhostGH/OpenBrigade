<?php

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Tells whether an uncaught exception comes from plugin code (see bootstrap/app.php). */
class PluginFailure
{
    public static function causedBy(Throwable $e, Request $request): bool
    {
        // Normal control flow (validation, auth, deliberate abort()) is not a plugin failure.
        if ($e instanceof ValidationException || $e instanceof AuthenticationException
            || $e instanceof AuthorizationException || $e instanceof HttpExceptionInterface) {
            return false;
        }

        $dir = base_path('plugins').DIRECTORY_SEPARATOR;
        $route = $request->route();
        if ($route !== null && str_starts_with(ltrim((string) $route->getActionName(), '\\'), 'ObPlugin\\')) {
            return true;
        }

        for ($t = $e; $t !== null; $t = $t->getPrevious()) {
            if (str_contains($t->getFile(), $dir) || str_contains($t->getMessage(), '/plugins/')) {
                return true;
            }
            foreach (array_slice($t->getTrace(), 0, 25) as $frame) {
                if (isset($frame['file']) && str_starts_with($frame['file'], $dir)) {
                    return true;
                }
            }
        }

        return false;
    }
}
