<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

/**
 * Static, mostly-content pages that share the full site layout (navbar,
 * footer, cookie banner, accessibility panel, DIVA widget).
 */
final class PageController extends Controller
{
    public function home(): void
    {
        $this->view('home', [
            'title' => '',
            'isHome' => true,
            // /home and / render the same page; both canonicalise to /.
            'canonicalPath' => '/',
            'description' => 'The AI Unit leads the artificial intelligence strategy of Mauritius for the Ministry of Information Technology, Communication and Innovation - AI governance, the Digital Transformation Blueprint 2025-2029, public service modernisation and the national AI framework.',
        ]);
    }

    public function privacyPolicy(): void
    {
        $this->view('privacy-policy', [
            'title' => 'Privacy & Algorithmic Transparency Policy',
            'isHome' => false,
            'description' => 'How the AI Unit collects, uses and protects personal data on this site, and how decisions made with the help of algorithms are kept transparent and accountable.',
        ]);
    }

    public function disclaimer(): void
    {
        $this->view('disclaimer', [
            'title' => 'Disclaimer',
            'isHome' => false,
            'description' => 'Terms of use for the AI Unit website: the status of the information published here, and the limits of listings in the Regional AI Marketplace.',
        ]);
    }

    public function cookiePolicy(): void
    {
        $this->view('cookie-policy', [
            'title' => 'Cookie & Analytics Policy',
            'isHome' => false,
            'description' => 'Which cookies and browser storage this site uses, what each one is for, how long it lasts, and how to control them.',
        ]);
    }

    public function accessibility(): void
    {
        $this->view('accessibility', [
            'title' => 'Accessibility Statement',
            'isHome' => false,
            'description' => 'The AI Unit\'s accessibility commitment: the WCAG 2.1 AA standard applied to this site, the reading and navigation tools built into it, and how to report a barrier.',
        ]);
    }

    /**
     * AI4AI: the national AI for All and Inclusion course finder.
     *
     * All page text and links live in pages/ai4ai-content.json, in English,
     * French and Kreol Morisien. The page is rendered on the server in the
     * language asked for by ?lang= (English otherwise) with the group from
     * ?for= already applied, so a shared link opens as it was shared and the
     * page works without JavaScript. assets/js/ai4ai.js then switches
     * language and group in place, from the same JSON.
     *
     * Search engines index the English page: the canonical drops the query
     * string (see includes/meta.php).
     */
    public function ai4ai(): void
    {
        $content = json_decode(
            (string) file_get_contents(dirname(__DIR__, 2) . '/pages/ai4ai-content.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        // Kreol by default; English and French are one click (or ?lang=) away.
        $default = $content['default_language'];
        $lang = (string) ($_GET['lang'] ?? $default);
        if (!in_array($lang, $content['languages'], true)) {
            $lang = $default;
        }

        $group = (string) ($_GET['for'] ?? '');
        if (!isset($content['groups'][$group])) {
            $group = '';
        }

        // Each language is its own indexable address: /ai4ai for Kreol and
        // ?lang=en / ?lang=fr for the others, linked to each other by hreflang.
        // Google accepts only ISO 639-1 codes in hreflang, and Kreol Morisien
        // has none (its code, mfe, is ISO 639-3), so the Kreol page is the
        // x-default rather than an hreflang of its own.
        $path = static fn (string $code): string => 'ai4ai' . ($code === $default ? '' : '?lang=' . $code);
        $alternates = ['x-default' => canonical_url($path($default))];
        foreach ($content['languages'] as $code) {
            if ($code !== $default) {
                $alternates[$code] = canonical_url($path($code));
            }
        }

        $this->view('ai4ai', [
            // A shared French or English link shows its own title and summary.
            'title' => $content['strings']['doc_title'][$lang] ?: $content['strings']['doc_title']['en'],
            'description' => $content['strings']['meta_description'][$lang] ?: $content['strings']['meta_description']['en'],
            'canonicalPath' => $path($lang),
            'alternates' => $alternates,
            'defaultLang' => $default,
            'navCurrent' => 'ai4ai',
            'ogImage' => 'images/ai4ai/ai4ai-og.jpg',
            'ogImageAlt' => 'AI4AI, written in coloured cubes',
            'pageStyles' => ['ai4ai.css'],
            'pageScripts' => ['ai4ai.js'],
            'ai4ai' => $content,
            'lang' => $lang,
            'group' => $group,
        ]);
    }

    /**
     * Public AI Lab page. Booking is delegated to Calendly; nothing about a
     * booking is stored or processed here, so this action touches no database.
     */
    public function aiLab(): void
    {
        $this->view('ai-lab', [
            'title' => 'AI Lab',
            'description' => 'The AI Lab at the AI Unit - a government-approved innovation lab equipped in partnership with STEMpower, open to secondary and higher education students, technopreneurs and innovators. Book a session online.',
            'isHome' => false,
            'navCurrent' => 'ai-lab',
            'calendlyUrl' => $this->calendlyUrl(),
            'pageStyles' => ['ai-lab.css'],
            'pageScripts' => ['ai-lab.js'],
        ]);
    }

    /**
     * The configured Calendly link, or null when it is unset or not a Calendly
     * URL.
     *
     * Validated rather than trusted because the value is rendered into the page
     * and handed to Calendly's embed script. Restricting it to https on
     * calendly.com means a typo, a leftover placeholder, or a tampered
     * environment variable degrades to the "not yet configured" notice instead
     * of pointing the public at an arbitrary third-party site.
     */
    private function calendlyUrl(): ?string
    {
        $url = trim((string) config('ai_lab.calendly_url'));

        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        if (($parts['scheme'] ?? '') !== 'https') {
            return null;
        }

        if ($host !== 'calendly.com' && !str_ends_with($host, '.calendly.com')) {
            return null;
        }

        return $url;
    }
}
