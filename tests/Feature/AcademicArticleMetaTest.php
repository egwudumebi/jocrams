<?php

namespace Tests\Feature;

use App\Enums\PublishedArticleStatus;
use App\Models\PublishedArticle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicArticleMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_landing_html_includes_scholar_and_dublin_core_meta(): void
    {
        $article = PublishedArticle::query()->create([
            'slug' => 'sample-scholar-indexing-article',
            'title' => 'Sample Scholar Indexing Article',
            'authors' => [
                ['name' => 'Ada Lovelace'],
                ['name' => 'Grace Hopper'],
            ],
            'abstract' => 'An abstract used for Google Scholar and Dublin Core indexing tests.',
            'keywords' => 'indexing, scholarly publishing',
            'published_at' => now()->subDay()->toDateString(),
            'volume_number' => 2,
            'issue_number' => 1,
            'page_start' => 10,
            'page_end' => 20,
            'doi' => '10.1234/jocrams.test.1',
            'status' => PublishedArticleStatus::Published,
            'sort_order' => 1,
        ]);

        $response = $this->get($article->landingPath());

        $response->assertOk();
        $response->assertSee('name="citation_title"', false);
        $response->assertSee('content="Sample Scholar Indexing Article"', false);
        $response->assertSee('name="citation_author"', false);
        $response->assertSee('content="Ada Lovelace"', false);
        $response->assertSee('name="citation_volume"', false);
        $response->assertSee('content="2"', false);
        $response->assertSee('name="citation_doi"', false);
        $response->assertSee('name="DC.Title"', false);
        $response->assertSee('name="DC.Creator.PersonalName"', false);
        $response->assertSee('"@type":"ScholarlyArticle"', false);
    }
}
