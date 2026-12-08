<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    protected const LOCALES = ['en', 'ar'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->filled('lang') && in_array($request->query('lang'), self::LOCALES, true)) {
            $request->session()->put('locale', $request->query('lang'));
        }

        app()->setLocale($request->session()->get('locale', 'en'));

        return $next($request);
    }
}
