<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ForceHttpsOnTunnel
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $isLocal = in_array($host, ['localhost', '127.0.0.1'], true)
            || filter_var($host, FILTER_VALIDATE_IP) !== false
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local');

        if ($request->header('x-forwarded-proto') === 'https' || ! $isLocal) {
            URL::forceScheme('https');

            if ($forwardedHost = $request->header('x-forwarded-host')) {
                URL::forceRootUrl('https://' . $forwardedHost);
            }
        }

        return $next($request);
    }
}
