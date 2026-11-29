<?php
/**
 * Page metadata: description, canonical, robots and Open Graph.
 *
 * One partial for the whole site. It is included by includes/header.php (the
 * shared layout) and by the three standalone views that carry their own <head>
 * - document, booklet and video - so those cannot quietly fall behind the
 * pages that use the layout.
 *
 * Everything is driven by variables the controller already passes into the
 * view, alongside $title. Nothing here needs a per-page copy of the tag list:
 *
 *   $title          page title, without the site suffix (existing convention)
 *   $description    one sentence describing THIS page - required for a public
 *                   page; a shared fallback is a wasted search result
 *   $canonicalPath  route path this page should be indexed as, when it differs
 *                   from the requested one (/home canonicalises to /); it may
 *                   carry a query string when that selects a language
 *   $alternates     hreflang => absolute URL, for a page published in several
 *                   languages (AI4AI); every version lists the same set
 *   $ogType         "website" (default) or "article"
 *   $ogImage        asset path for a page-specific card; defaults to the
 *                   site's own social image
 *   $ogImageAlt     description of $ogImage, when a page sets its own card
 *   $noindex        true for anything that must stay out of search results
 */

$noindex = $noindex ?? false;

/*
 * Admin screens and error pages stop here. They get the robots directive and
 * nothing else: a canonical or an og:url for a page that must never be indexed
 * or shared is at best noise, and at worst an invitation to crawl it.
 */
if ($noindex) {
    echo '<meta name="robots" content="noindex, nofollow">' . "\n";

    return;
}

$title = $title ?? '';
$description = trim((string) ($description ?? ''));
$ogType = $ogType ?? 'website';

$canonical = canonical_url($canonicalPath ?? null);

// Falls back to the site name so the card is never blank, but every public
// route passes a real title.
$ogTitle = $title !== '' ? $title . ' - ' . config('site.name') : (string) config('site.full_name');

$ogImagePath = $ogImage ?? 'images/og-image.png';
$ogImageUrl = asset_url($ogImagePath);
$ogImageFile = dirname(__DIR__) . '/public/assets/' . ltrim($ogImagePath, '/');
$ogImageSize = @getimagesize($ogImageFile);
?>
<?php if ($description !== ''): ?>
<meta name="description" content="<?= e($description) ?>">
<?php endif; ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<?php foreach (($alternates ?? []) as $hreflang => $href): ?>
<link rel="alternate" hreflang="<?= e((string) $hreflang) ?>" href="<?= e($href) ?>">
<?php endforeach; ?>
<meta property="og:site_name" content="<?= e((string) config('site.name')) ?>">
<meta property="og:locale" content="en_GB">
<meta property="og:type" content="<?= e($ogType) ?>">
<meta property="og:title" content="<?= e($ogTitle) ?>">
<?php if ($description !== ''): ?>
<meta property="og:description" content="<?= e($description) ?>">
<?php endif; ?>
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($ogImageUrl) ?>">
<?php if ($ogImageSize !== false): ?>
<meta property="og:image:width" content="<?= e((string) $ogImageSize[0]) ?>">
<meta property="og:image:height" content="<?= e((string) $ogImageSize[1]) ?>">
<meta property="og:image:type" content="<?= e($ogImageSize['mime']) ?>">
<?php endif; ?>
<meta property="og:image:alt" content="<?= e($ogImageAlt ?? 'AI Unit - Ministry of Information Technology, Communication and Innovation, Republic of Mauritius') ?>">
<?php
/*
 * Google Search Console ownership check (URL-prefix property for the /aim/
 * site). The token comes from the server's .env, so it can be added or
 * changed without a code release; empty means no tag. Google reads it from
 * the home page; it is harmless on the others. Removing it later makes Google
 * drop the verification: https://support.google.com/webmasters/answer/9008080
 */
$siteVerification = trim((string) env('GOOGLE_SITE_VERIFICATION', ''));
if ($siteVerification !== ''): ?>
<meta name="google-site-verification" content="<?= e($siteVerification) ?>">
<?php endif;

/*
 * Structured data on the home page only: who publishes the site. Facts only,
 * all already shown on the site. The email address is left out on purpose:
 * the site assembles it in JavaScript to keep it from address harvesters.
 */
if ($isHome ?? false):
    $home = canonical_url('');
    $structured = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'GovernmentOrganization',
                '@id' => $home . '#organization',
                'name' => (string) config('site.name'),
                'url' => $home,
                'logo' => asset_url('images/logo.webp'),
                'areaServed' => 'Mauritius',
                'parentOrganization' => [
                    '@type' => 'GovernmentOrganization',
                    'name' => 'Ministry of Information Technology, Communication and Innovation',
                    'url' => 'https://mitci.govmu.org/mitci/',
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $home . '#website',
                'name' => (string) config('site.name'),
                'url' => $home,
                'inLanguage' => 'en',
                'publisher' => ['@id' => $home . '#organization'],
            ],
        ],
    ];
    ?>
<script type="application/ld+json"><?= json_encode($structured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>
