const DEFAULT_KEYWORDS = [
    'communication research',
    'media studies',
    'academic journal',
    'SICAMA',
    'JOCRAMS',
    'scholarship',
    'Nigeria',
].join(', ');

/** @type {Record<string, string>} */
const managedMetaTags = {};

/** @type {HTMLLinkElement | null} */
let canonicalLink = null;

/** @type {HTMLScriptElement | null} */
let jsonLdScript = null;

/** @type {HTMLMetaElement[]} */
let academicMetaElements = [];

function absoluteUrl(value, origin) {
    if (!value) {
        return null;
    }

    if (value.startsWith('http://') || value.startsWith('https://')) {
        return value;
    }

    return `${origin}${value.startsWith('/') ? value : `/${value}`}`;
}

function setMeta(attr, key, content) {
    if (content === null || content === undefined || content === '') {
        return;
    }

    const selector = `meta[${attr}="${key}"]`;
    let element = document.head.querySelector(selector);

    if (!element) {
        element = document.createElement('meta');
        element.setAttribute(attr, key);
        document.head.appendChild(element);
    }

    element.setAttribute('content', String(content));
    managedMetaTags[`${attr}:${key}`] = String(content);
}

function setLink(rel, href) {
    if (!href) {
        return;
    }

    if (!canonicalLink) {
        canonicalLink = document.head.querySelector('link[rel="canonical"]');

        if (!canonicalLink) {
            canonicalLink = document.createElement('link');
            canonicalLink.setAttribute('rel', 'canonical');
            document.head.appendChild(canonicalLink);
        }
    }

    canonicalLink.setAttribute('href', href);
}

function setJsonLd(data) {
    if (!data) {
        if (jsonLdScript) {
            jsonLdScript.remove();
            jsonLdScript = null;
        }

        return;
    }

    if (!jsonLdScript) {
        jsonLdScript = document.createElement('script');
        jsonLdScript.setAttribute('type', 'application/ld+json');
        document.head.appendChild(jsonLdScript);
    }

    jsonLdScript.textContent = JSON.stringify(data);
}

/**
 * @param {object} options
 * @param {string} options.title
 * @param {string} [options.description]
 * @param {string} [options.image]
 * @param {string} [options.url]
 * @param {string} [options.type]
 * @param {string} [options.robots]
 * @param {string} [options.keywords]
 * @param {string} [options.siteName]
 * @param {string} [options.locale]
 * @param {object|null} [options.jsonLd]
 */
export function applySeo(options) {
    const origin = window.location.origin;
    const title = options.title || options.siteName || 'JOCRAMS';
    const description = options.description || '';
    const image = absoluteUrl(options.image, origin);
    const url = options.url || `${origin}${window.location.pathname}${window.location.search}`;
    const type = options.type || 'website';
    const robots = options.robots || 'index,follow';
    const keywords = options.keywords || DEFAULT_KEYWORDS;
    const siteName = options.siteName || 'JOCRAMS';
    const locale = options.locale || 'en_NG';

    document.title = title;

    setMeta('name', 'description', description);
    setMeta('name', 'keywords', keywords);
    setMeta('name', 'robots', robots);
    setMeta('name', 'author', siteName);
    setMeta('name', 'application-name', siteName);
    setMeta('name', 'theme-color', '#0f2744');

    setMeta('property', 'og:title', title);
    setMeta('property', 'og:description', description);
    setMeta('property', 'og:type', type);
    setMeta('property', 'og:url', url);
    setMeta('property', 'og:site_name', siteName);
    setMeta('property', 'og:locale', locale);
    if (image) {
        setMeta('property', 'og:image', image);
        setMeta('property', 'og:image:alt', title);
    }

    setMeta('name', 'twitter:card', image ? 'summary_large_image' : 'summary');
    setMeta('name', 'twitter:title', title);
    setMeta('name', 'twitter:description', description);
    if (image) {
        setMeta('name', 'twitter:image', image);
        setMeta('name', 'twitter:image:alt', title);
    }

    setLink('canonical', url);
    setJsonLd(options.jsonLd ?? null);
    setAcademicMetaTags(options.academicMetaTags || []);
}

/**
 * Replace Google Scholar / Dublin Core tags used for article indexing.
 * @param {Array<{name: string, content: string}>} tags
 */
export function setAcademicMetaTags(tags) {
    academicMetaElements.forEach((element) => element.remove());
    academicMetaElements = [];
    document.head.querySelectorAll('meta[data-academic-meta="1"]').forEach((element) => element.remove());

    if (!Array.isArray(tags) || tags.length === 0) {
        return;
    }

    tags.forEach((tag) => {
        if (!tag?.name || tag.content === null || tag.content === undefined || tag.content === '') {
            return;
        }

        const element = document.createElement('meta');
        element.setAttribute('name', tag.name);
        element.setAttribute('content', String(tag.content));
        element.setAttribute('data-academic-meta', '1');
        document.head.appendChild(element);
        academicMetaElements.push(element);
    });
}

/**
 * Build Highwire citation_* + Dublin Core tags from a published article payload.
 * @param {object} article
 * @param {object} [options]
 */
export function buildAcademicMetaTags(article, options = {}) {
    const origin = options.origin || window.location.origin;
    const journalTitle = options.journalTitle || article.journal_title || options.siteName || '';
    const publisher = options.publisher || article.publisher || options.siteName || '';
    const issn = options.issn || article.issn || '';
    const landingUrl = absoluteUrl(article.landing_url || window.location.pathname, origin);
    const pdfUrl = absoluteUrl(article.pdf_url, origin);
    const authors = Array.isArray(article.authors)
        ? article.authors.map((author) => (typeof author === 'string' ? author : author?.name)).filter(Boolean)
        : (article.author_name ? [article.author_name] : []);
    const published = (article.published_at || article.date_published || '').toString();
    const citationDate = published ? published.replace(/-/g, '/') : '';
    const abstract = (article.abstract || article.title || '').toString().slice(0, 300);

    /** @type {Array<{name: string, content: string}>} */
    const tags = [];
    const push = (name, content) => {
        if (content !== null && content !== undefined && String(content).trim() !== '') {
            tags.push({ name, content: String(content).trim() });
        }
    };

    push('citation_title', article.title);
    push('citation_journal_title', journalTitle);
    push('citation_publisher', publisher);
    push('citation_issn', issn);
    push('citation_language', 'en');
    push('citation_abstract_html_url', landingUrl);
    push('citation_fulltext_html_url', landingUrl);
    push('citation_pdf_url', pdfUrl);
    push('citation_doi', article.doi);
    push('citation_volume', article.volume_number);
    push('citation_issue', article.issue_number);
    push('citation_firstpage', article.page_start);
    push('citation_lastpage', article.page_end);
    push('citation_publication_date', citationDate);
    push('citation_online_date', citationDate);
    authors.forEach((name) => push('citation_author', name));

    push('DC.Format', 'text/html');
    push('DC.Language', 'en');
    push('DC.Title', article.title);
    push('DC.Type', 'Text.Serial.Journal');
    push('DC.Description', abstract);
    push('DC.Publisher', publisher);
    push('DC.Identifier', landingUrl);
    push('DC.Identifier.URI', landingUrl);
    push('DC.Identifier.DOI', article.doi);
    push('DC.Date.issued', published);
    push('DC.Date.created', published);
    push('DC.Rights', article.copyright || article.license);
    push('DC.Subject', article.keywords);
    push('DC.Source', [journalTitle, issn, article.volume_number != null ? `Vol ${article.volume_number}` : null, article.issue_number != null ? `No ${article.issue_number}` : null].filter(Boolean).join('; '));
    authors.forEach((name) => {
        push('DC.Creator.PersonalName', name);
        push('DC.Creator', name);
    });

    return tags;
}

function buildLogoImageObject(logoUrl, siteName) {
    return {
        '@type': 'ImageObject',
        '@id': `${logoUrl}#logo`,
        url: logoUrl,
        contentUrl: logoUrl,
        width: 1024,
        height: 1024,
        caption: `${siteName} logo`,
    };
}

export function buildOrganizationJsonLd(branding, origin) {
    const siteName = branding.site_name || 'JOCRAMS';
    const description = branding.site_tagline || branding.journal_full_name || '';
    const logoUrl = absoluteUrl(branding.site_logo_url || '/images/sicama-logo.png', origin);

    return {
        '@context': 'https://schema.org',
        '@type': 'Organization',
        '@id': `${origin}/#organization`,
        name: siteName,
        url: origin,
        logo: buildLogoImageObject(logoUrl, siteName),
        image: logoUrl,
        description,
        parentOrganization: branding.parent_org?.full_name
            ? {
                '@type': 'Organization',
                name: branding.parent_org.full_name,
                alternateName: branding.parent_org.short_name,
            }
            : undefined,
    };
}

export function buildArticleJsonLd({
    title,
    description,
    url,
    image,
    datePublished,
    dateModified,
    authorName,
    authors,
    publisherName,
    publisherLogo,
    keywords,
    scholarly = false,
}) {
    const authorList = Array.isArray(authors) && authors.length
        ? authors.map((name) => ({ '@type': 'Person', name }))
        : (authorName ? [{ '@type': 'Person', name: authorName }] : undefined);

    const logoUrl = publisherLogo || image;

    return {
        '@context': 'https://schema.org',
        '@type': scholarly ? 'ScholarlyArticle' : 'Article',
        headline: title,
        description,
        url,
        mainEntityOfPage: url,
        image,
        datePublished,
        dateModified: dateModified || datePublished,
        keywords: keywords || undefined,
        author: authorList,
        publisher: publisherName
            ? {
                '@type': 'Organization',
                name: publisherName,
                logo: logoUrl ? buildLogoImageObject(logoUrl, publisherName) : undefined,
            }
            : undefined,
        isPartOf: publisherName
            ? {
                '@type': 'Periodical',
                name: publisherName,
            }
            : undefined,
    };
}

export function buildEventJsonLd({ title, description, url, image, startDate, endDate, locationName }) {
    return {
        '@context': 'https://schema.org',
        '@type': 'Event',
        name: title,
        description,
        url,
        image,
        startDate,
        endDate,
        eventAttendanceMode: 'https://schema.org/OfflineEventAttendanceMode',
        location: locationName
            ? {
                '@type': 'Place',
                name: locationName,
            }
            : undefined,
    };
}
