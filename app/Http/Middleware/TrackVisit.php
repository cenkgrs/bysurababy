<?php

namespace App\Http\Middleware;

use App\Services\Analytics;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Mağaza sayfalarının görüntülenmesini sayar. Panel kullanıcılarının kendi ziyaretleri sayılmaz. */
class TrackVisit
{
    public function __construct(private Analytics $analytics) {}

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($request->isMethod('get') && ! $request->ajax() && $response->getStatusCode() === 200 && ! Auth::guard('admin')->check()) {
            $this->analytics->track($request, 'view');
        }

        return $response;
    }
}
