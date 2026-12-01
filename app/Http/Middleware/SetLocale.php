<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the language chosen with the EN/AR switcher (stored in the session by LanguageController)
 * to every web request [Course: Lecture 06 localization].
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale(session('locale', config('app.locale')));

        return $next($request);
    }
}
