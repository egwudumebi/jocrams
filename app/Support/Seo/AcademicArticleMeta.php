<?php

namespace App\Support\Seo;

use App\Models\PublishedArticle;
use App\Support\Settings\SiteBranding;
use Illuminate\Support\Str;

/**
 * Builds Google Scholar (Highwire) citation_* and Dublin Core DC.* meta
 * for published article landing pages — same indexing style as OJS/AJOL.
 */
class AcademicArticleMeta
{
    public function __construct(
        public readonly PublishedArticle $article,
        public readonly string $journalTitle,
        public readonly string $publisherName,
        public readonly ?string $issn,
        public readonly string $language = 'en',
    ) {}

    public static function resolveFromRequest(?string $path = null): ?self
    {
        $path = $path ?? request()->getPathInfo();
        if (! preg_match('#^/articles/([A-Za-z0-9\-]+)/?$#', $path, $matches)) {
            return null;
        }

        $article = PublishedArticle::query()
            ->published()
            ->where('slug', $matches[1])
            ->first();

        if (! $article) {
            return null;
        }

        return self::forArticle($article);
    }

    public static function forArticle(PublishedArticle $article): self
    {
        $journalTitle = SiteBranding::journalFullName()
            ?: (string) config('sicama.journal.full_name', config('app.name'));
        $publisher = SiteBranding::siteName() ?: (string) config('app.name');
        $issn = (string) (config('jocrams.issn') ?: config('sicama.journal.issn') ?: '');

        return new self(
            article: $article,
            journalTitle: $journalTitle,
            publisherName: $publisher,
            issn: $issn !== '' ? $issn : null,
        );
    }

    public function pageTitle(): string
    {
        return $this->article->title.' | '.$this->journalTitle;
    }

    public function description(): string
    {
        $abstract = trim(strip_tags((string) $this->article->abstract));

        return $abstract !== ''
            ? Str::limit($abstract, 300, '…')
            : $this->article->title;
    }

    public function keywords(): string
    {
        $keywords = trim((string) $this->article->keywords);

        return $keywords !== '' ? $keywords : $this->journalTitle;
    }

    public function canonicalUrl(): string
    {
        return rtrim((string) config('app.url'), '/').$this->article->landingPath();
    }

    public function pdfUrl(): ?string
    {
        if (! $this->article->hasPdf()) {
            return null;
        }

        return rtrim((string) config('app.url'), '/').$this->article->pdfPath();
    }

    /** @return list<string> */
    public function authorNames(): array
    {
        return collect($this->article->authors ?? [])
            ->map(function ($author) {
                if (is_string($author)) {
                    return trim($author);
                }

                return trim((string) data_get($author, 'name', ''));
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Flat meta tags for Blade/JS. Repeated keys (authors) appear multiple times.
     *
     * @return list<array{name: string, content: string}>
     */
    public function metaTags(): array
    {
        $article = $this->article;
        $tags = [];

        $push = function (string $name, ?string $content) use (&$tags): void {
            $content = trim((string) $content);
            if ($content !== '') {
                $tags[] = ['name' => $name, 'content' => $content];
            }
        };

        // Google Scholar / Highwire Press
        $push('citation_title', $article->title);
        $push('citation_journal_title', $this->journalTitle);
        $push('citation_publisher', $this->publisherName);
        $push('citation_issn', $this->issn);
        $push('citation_language', $this->language);
        $push('citation_abstract_html_url', $this->canonicalUrl());
        $push('citation_fulltext_html_url', $this->canonicalUrl());
        $push('citation_pdf_url', $this->pdfUrl());
        $push('citation_doi', $article->doi);
        $push('citation_volume', $article->volume_number !== null ? (string) $article->volume_number : null);
        $push('citation_issue', $article->issue_number !== null ? (string) $article->issue_number : null);
        $push('citation_firstpage', $article->page_start !== null ? (string) $article->page_start : null);
        $push('citation_lastpage', $article->page_end !== null ? (string) $article->page_end : null);
        $push('citation_publication_date', optional($article->published_at)?->format('Y/m/d'));
        $push('citation_online_date', optional($article->published_at)?->format('Y/m/d'));

        foreach ($this->authorNames() as $name) {
            $push('citation_author', $name);
        }

        // Dublin Core (OJS-style)
        $push('DC.Format', 'text/html');
        $push('DC.Language', $this->language);
        $push('DC.Title', $article->title);
        $push('DC.Type', 'Text.Serial.Journal');
        $push('DC.Description', $this->description());
        $push('DC.Publisher', $this->publisherName);
        $push('DC.Identifier', $this->canonicalUrl());
        $push('DC.Identifier.URI', $this->canonicalUrl());
        if (filled($article->doi)) {
            $push('DC.Identifier.DOI', (string) $article->doi);
        }
        $push('DC.Date.issued', optional($article->published_at)?->toDateString());
        $push('DC.Date.created', optional($article->published_at)?->toDateString());
        $push('DC.Rights', $article->copyright ?: $article->license);
        $push('DC.Subject', $article->keywords);

        $sourceParts = array_filter([
            $this->journalTitle,
            $this->issn,
            $article->volume_number !== null ? 'Vol '.$article->volume_number : null,
            $article->issue_number !== null ? 'No '.$article->issue_number : null,
            $article->pagesLabel() ? 'pp. '.$article->pagesLabel() : null,
        ]);
        $push('DC.Source', implode('; ', $sourceParts));

        foreach ($this->authorNames() as $name) {
            $push('DC.Creator.PersonalName', $name);
            $push('DC.Creator', $name);
        }

        return $tags;
    }

    /** @return array<string, mixed> */
    public function scholarlyJsonLd(): array
    {
        $authors = array_map(
            fn (string $name) => ['@type' => 'Person', 'name' => $name],
            $this->authorNames(),
        );

        $periodical = array_filter([
            '@type' => 'Periodical',
            'name' => $this->journalTitle,
            'issn' => $this->issn,
        ]);

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'ScholarlyArticle',
            'headline' => $this->article->title,
            'name' => $this->article->title,
            'description' => $this->description(),
            'url' => $this->canonicalUrl(),
            'mainEntityOfPage' => $this->canonicalUrl(),
            'datePublished' => optional($this->article->published_at)?->toDateString(),
            'dateModified' => optional($this->article->updated_at)?->toDateString()
                ?: optional($this->article->published_at)?->toDateString(),
            'keywords' => $this->article->keywords,
            'inLanguage' => $this->language,
            'isPartOf' => $periodical,
            'publisher' => [
                '@type' => 'Organization',
                'name' => $this->publisherName,
            ],
        ];

        if ($authors !== []) {
            $data['author'] = $authors;
        }

        if (filled($this->article->doi)) {
            $data['identifier'] = [
                '@type' => 'PropertyValue',
                'propertyID' => 'DOI',
                'value' => $this->article->doi,
            ];
            $data['sameAs'] = 'https://doi.org/'.ltrim((string) $this->article->doi, '/');
        }

        if ($pdf = $this->pdfUrl()) {
            $data['encoding'] = [
                '@type' => 'MediaObject',
                'contentUrl' => $pdf,
                'encodingFormat' => 'application/pdf',
            ];
        }

        return array_filter(
            $data,
            static fn ($value) => $value !== null && $value !== '' && $value !== [],
        );
    }
}
