<?php

use App\Http\Controllers\CurrentIssuePdfController;
use App\Http\Controllers\PublishedArticlePdfController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SwaggerDocumentationController;
use App\Http\Middleware\SetCrawlHeaders;
use Illuminate\Support\Facades\Route;

if (config('openapi.enabled')) {
    Route::get(config('openapi.docs_path', 'docs'), [SwaggerDocumentationController::class, 'ui'])
        ->name('docs.swagger');

    Route::get(config('openapi.json_path', 'docs/openapi.json'), [SwaggerDocumentationController::class, 'json'])
        ->name('docs.openapi');
}

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('/articles/current-issue/pdf', CurrentIssuePdfController::class)
    ->name('articles.current-issue.pdf');

Route::get('/articles/{slug}/pdf', PublishedArticlePdfController::class)
    ->where('slug', '[A-Za-z0-9\-]+')
    ->name('articles.pdf');

Route::view('/{any?}', 'app')
    ->where('any', '.*')
    ->middleware(SetCrawlHeaders::class);
