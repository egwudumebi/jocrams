<?php

namespace App\Http\Middleware;

use App\Support\Seo\CrawlPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCrawlHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (CrawlPolicy::isPrivatePath($request->getPathInfo())) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return $response;
    }
}
