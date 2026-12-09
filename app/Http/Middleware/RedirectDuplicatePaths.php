<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The site can also be reached as /index.php and /public/..., which shows the same
 * pages under a second address. Send those requests to the clean address so Google
 * keeps only one copy of each page.
 */
class RedirectDuplicatePaths
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD'], true)
            && preg_match('#^/(index\.php|public)(?=/|\?|$)#', $request->getRequestUri())) {
            $clean = preg_replace('#^/(index\.php|public)#', '', $request->getRequestUri());
            $clean = '/' . ltrim($clean, '/');

            // A plain relative Location: the URL generator would add /index.php or /public again
            return new RedirectResponse($clean, 301);
        }

        return $next($request);
    }
}
