@php
    use App\Support\Seo\AcademicArticleMeta;
    use App\Support\Seo\CrawlPolicy;
    use App\Support\Seo\StructuredData;
    use App\Support\Settings\SiteBranding;

    try {
        $siteName = SiteBranding::siteName();
        $siteTagline = SiteBranding::siteTagline() ?: SiteBranding::journalFullName();
        $parentOrgName = SiteBranding::parentOrgName();
        $siteLogo = SiteBranding::siteLogoUrl() ?: SiteBranding::defaultLogoUrl();
        $seoBranding = SiteBranding::publicPayload();
    } catch (\Throwable) {
        $siteName = (string) config('app.name', 'JOCRAMS');
        $siteTagline = (string) config('sicama.journal.full_name', 'Journal of Communication Research and Media Studies');
        $parentOrgName = (string) config('sicama.parent_org.short_name', 'SICAMA');
        $siteLogo = url('/images/sicama-logo.png');
        $seoBranding = [
            'site_name' => $siteName,
            'site_tagline' => $siteTagline,
            'site_logo_url' => $siteLogo,
            'journal_full_name' => $siteTagline,
            'parent_org' => [
                'short_name' => $parentOrgName,
                'full_name' => (string) config('sicama.parent_org.full_name', ''),
                'motto' => (string) config('sicama.parent_org.motto', ''),
                'logo_url' => $siteLogo,
            ],
        ];
    }

    $siteDescription = trim($siteTagline.' — the official peer-reviewed journal of '.$parentOrgName.'. Advancing Communication and Media Scholarship for the Good of Society.');
    $pageTitle = $siteName.' — '.$siteTagline;
    $pageKeywords = $siteName.', '.$parentOrgName.', communication research, media studies, academic journal, Nigeria';
    $ogType = 'website';
    $appUrl = rtrim((string) config('app.url'), '/');
    $canonicalUrl = $appUrl.request()->getPathInfo();
    if ($canonicalUrl === $appUrl) {
        $canonicalUrl = $appUrl.'/';
    }
    $robotsContent = CrawlPolicy::robotsContent();
    $logoDimensions = StructuredData::logoDimensions($siteLogo);
    $structuredData = StructuredData::graph($seoBranding, $appUrl, $siteDescription);
    $academicMeta = AcademicArticleMeta::resolveFromRequest();
    $academicMetaTags = [];
    if ($academicMeta) {
        $pageTitle = $academicMeta->pageTitle();
        $siteDescription = $academicMeta->description();
        $pageKeywords = $academicMeta->keywords();
        $canonicalUrl = $academicMeta->canonicalUrl();
        $ogType = 'article';
        $academicMetaTags = $academicMeta->metaTags();
        $structuredData = $academicMeta->scholarlyJsonLd();
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $siteDescription }}">
    <meta name="keywords" content="{{ $pageKeywords }}">
    <meta name="author" content="{{ $siteName }}">
    <meta name="application-name" content="{{ $siteName }}">
    <meta name="robots" content="{{ $robotsContent }}">
    <meta name="googlebot" content="{{ CrawlPolicy::isPrivatePath() ? 'noindex,nofollow' : 'index,follow' }}">
    <meta name="theme-color" content="#0f2744">
    <meta name="generator" content="JOCRAMS Journal Platform">

    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="icon" type="{{ $logoDimensions['mime'] }}" href="{{ $siteLogo }}" sizes="{{ $logoDimensions['width'] }}x{{ $logoDimensions['height'] }}">
    <link rel="apple-touch-icon" href="{{ $siteLogo }}">

    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $siteDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:locale" content="en_NG">
    <meta property="og:image" content="{{ $siteLogo }}">
    <meta property="og:image:secure_url" content="{{ $siteLogo }}">
    <meta property="og:image:type" content="{{ $logoDimensions['mime'] }}">
    <meta property="og:image:width" content="{{ $logoDimensions['width'] }}">
    <meta property="og:image:height" content="{{ $logoDimensions['height'] }}">
    <meta property="og:image:alt" content="{{ $siteName }} logo">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $siteDescription }}">
    <meta name="twitter:image" content="{{ $siteLogo }}">
    <meta name="twitter:image:alt" content="{{ $siteName }} logo">

    @if ($academicMetaTags !== [])
        @include('partials.academic-article-meta', ['academicMetaTags' => $academicMetaTags])
    @endif

    <script type="application/ld+json">@json($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>

    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- JSON payload only (not executable) so production CSP script-src 'self' stays intact --}}
    @include('partials.app-seo-data')
</head>
<body class="font-sans antialiased bg-white text-text-primary">
    <div id="app"></div>
</body>
</html>
