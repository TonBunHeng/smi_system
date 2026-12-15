<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;

class Preferences
{
    public function handle(Request $request, Closure $next)
    {
        $lang = $request->session()->get('language') ?? Setting::get('language');
        app()->setLocale(in_array($lang, ['km', 'en']) ? $lang : 'km');

        return $next($request);
    }
}
