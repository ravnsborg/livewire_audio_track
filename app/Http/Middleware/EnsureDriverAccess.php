<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDriverAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->route('driver.login');
        }

        if (! $user->isDriver()) {
            return redirect()->route('dashboard');
        }

        abort_unless($user->driver()->where('status', 'active')->exists(), 403);

        return $next($request);
    }
}
