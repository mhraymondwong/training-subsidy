<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', config('app.locale'));
        app()->setLocale(array_key_exists($locale, config('subsidy.locales', [])) ? $locale : 'en');

        return $next($request);
    }
}
