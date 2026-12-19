<?php

namespace App\Support\Seo;

class CrawlPolicy
{
    /**
     * Paths that must never be indexed (admin, member portal, payment return, API docs).
     */
    public static function isPrivatePath(?string $path = null): bool
    {
        $path = '/'.ltrim((string) ($path ?? request()->getPathInfo()), '/');
        $path = rtrim($path, '/') ?: '/';

        if ($path === '/') {
            return false;
        }

        return (bool) preg_match(
            '#^/(admin|member|api|payments/return|docs)(/|$)#i',
            $path,
        );
    }

    public static function robotsContent(?string $path = null): string
    {
        if (self::isPrivatePath($path)) {
            return 'noindex,nofollow,noarchive';
        }

        return 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1';
    }
}
