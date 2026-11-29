<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectStaffToWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $request->routeIs('filament.admin.auth.logout')) {
            if ($user->isCashier()) {
                return redirect()->to('/pos');
            }
            if ($user->isKitchen()) {
                return redirect()->to('/kds');
            }
        }

        return $next($request);
    }
}
