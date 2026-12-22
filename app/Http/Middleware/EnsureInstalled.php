<?php

namespace App\Http\Middleware;

use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next)
    {
        if (! Installer::installed() && ! $request->is('kurulum')) {
            return redirect('/kurulum');
        }

        return $next($request);
    }
}
