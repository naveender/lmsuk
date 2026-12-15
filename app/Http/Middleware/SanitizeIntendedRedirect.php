<?php

namespace App\Http\Middleware;

use App\Support\SecurityHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SanitizeIntendedRedirect
{
    /**
     * Ensure any stored intended URL remains strictly on the application origin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->session()->has('url.intended')) {
            $intended = $request->session()->get('url.intended');
            if (! is_string($intended)) {
                $request->session()->forget('url.intended');
            } else {
                $safe = SecurityHelper::sanitizeInternalRedirect($intended, $request, '');
                if ($safe === '') {
                    $request->session()->forget('url.intended');
                } elseif ($safe !== $intended) {
                    $request->session()->put('url.intended', $safe);
                }
            }
        }

        return $next($request);
    }
}
