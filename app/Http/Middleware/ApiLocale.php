<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The mobile app chooses Khmer or English with Accept-Language; otherwise the system's default language applies. */
class ApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $lang = $request->getPreferredLanguage(['km', 'en']);
        if (! $request->headers->has('Accept-Language') || ! preg_match('/\b(km|en)\b/i', (string) $request->header('Accept-Language'))) {
            $lang = Setting::get('language');
        }
        app()->setLocale(in_array($lang, ['km', 'en'], true) ? $lang : 'km');

        return $next($request);
    }
}
