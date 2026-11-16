<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class EnsureApiAuthenticated
{
    public function handle(Request $request, Closure $next)
    {
        if (!Session::has('api_token')) {
            return redirect('/login')->withErrors(['login' => 'Sesi telah berakhir atau Anda belum login. Silakan login terlebih dahulu.']);
        }

        return $next($request);
    }
}
