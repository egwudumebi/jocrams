<?php

namespace App\Http\Controllers;

use App\Models\PublishedArticle;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $base = rtrim((string) config('app.url'), '/');

        $urls = [
            ['loc' => $base.'/', 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => $base.'/sicama', 'changefreq' => 'monthly', 'priority' => '0.9'],
            ['loc' => $base.'/journal', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => $base.'/journal/editorial-board', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => $base.'/journal/author-guidelines', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => $base.'/articles', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => $base.'/articles/current-issue', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => $base.'/news', 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['loc' => $base.'/events', 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['loc' => $base.'/members', 'changefreq' => 'weekly', 'priority' => '0.6'],
            ['loc' => $base.'/join', 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => $base.'/verify', 'changefreq' => 'yearly', 'priority' => '0.4'],
            ['loc' => $base.'/contact', 'changefreq' => 'yearly', 'priority' => '0.5'],
            ['loc' => $base.'/branches', 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => $base.'/downloads', 'changefreq' => 'monthly', 'priority' => '0.5'],
        ];

        foreach (PublishedArticle::query()->published()->orderByDesc('published_at')->get() as $article) {
            $urls[] = [
                'loc' => $base.$article->landingPath(),
                'changefreq' => 'monthly',
                'priority' => '0.8',
                'lastmod' => optional($article->updated_at)?->toAtomString(),
            ];
        }

        $xml = view('sitemap', ['urls' => $urls])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
