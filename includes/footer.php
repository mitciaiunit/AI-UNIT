<?php
/**
 * Site footer, shared by every page. See includes/navbar.php for the
 * $isHome / in-page-section-link rationale (same pattern reused here,
 * redefined locally so this partial doesn't depend on include order).
 */
$isHome = $isHome ?? false;

$navTarget = static function (string $sectionId) use ($isHome): string {
    if ($isHome) {
        return 'href="#' . $sectionId . '" data-scroll="' . $sectionId . '"';
    }

    return 'href="' . e(url('/') . '#' . $sectionId) . '"';
};
?>
<footer class="footer" role="contentinfo">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <div class="footer-logo"><img src="<?= e(asset('images/MLogo.png')) ?>" alt="Ministry logo" width="896" height="251" loading="lazy" decoding="async" style="width:50%;height:50%;object-fit:contain;" /></div>
        <p data-i18n="footer_brand">Ministry of Information Technology, Communication and Innovation - Republic of Mauritius. Building a smarter, fairer future with AI.</p>
      </div>
      <div class="footer-col"><h2 class="footer-col-title" data-i18n="footer_nav">Navigation</h2><ul>
        <li><a <?= $navTarget('about-combined') ?> data-i18n="footer_about">About Us</a></li>
        <li><a <?= $navTarget('team') ?> data-i18n="footer_team">Meet the Team</a></li>
        <li><a href="<?= e(url('ai-lab')) ?>" data-i18n="nav_ailab">AI Lab</a></li>
        <li><a href="<?= e(url('ai4ai')) ?>" data-i18n="nav_portal">National AI Learning Portal</a></li>
        <li><a <?= $navTarget('action') ?> data-i18n="footer_action">AI in Action</a></li>
        <li><a <?= $navTarget('strategy') ?> data-i18n="footer_framework">AI Framework</a></li>
        <li><a href="<?= e(url('highlights')) ?>" data-i18n="nav_highlights">Highlights</a></li>
      </ul></div>
      <div class="footer-col"><h2 class="footer-col-title" data-i18n="footer_resources">Resources</h2><ul>
        <li><a href="<?= e(url('document/aistrategy')) ?>" data-i18n="footer_strategy">National AI Strategy</a></li>
        <li><a href="<?= e(url('document/fairguidelines')) ?>" data-i18n="footer_fair">FAIR Guidelines</a></li>
        <li><a href="<?= e(url('document/blueprint')) ?>" data-i18n="footer_blueprint">Digital Blueprint</a></li>
        <li><a href="<?= e(url('document/playbook')) ?>" data-i18n="footer_playbook">AI Playbook</a></li>
        <li><a href="https://aimarketplace.govmu.org/" target="_blank" rel="noopener noreferrer"><span data-i18n="nav_marketplace">AI Marketplace</span> <svg class="footer-ext" aria-hidden="true" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg><span class="visually-hidden"> (opens in a new tab)</span></a></li>
      </ul></div>
      <div class="footer-col"><h2 class="footer-col-title" data-i18n="footer_info">Information</h2><ul>
        <li><a href="<?= e(url('privacy-policy')) ?>" data-i18n="footer_privacy">Privacy Policy</a></li>
        <li><a href="<?= e(url('disclaimer')) ?>" data-i18n="footer_disclaimer">Disclaimer</a></li>
        <li><a href="<?= e(url('cookie-policy')) ?>" data-i18n="footer_cookie">Cookie Policy</a></li>
        <li><a href="<?= e(url('accessibility')) ?>" data-i18n="footer_accessibility">Accessibility Statement</a></li>
        <li><a <?= $navTarget('contact') ?> data-i18n="footer_contact">Connect with us</a></li>
      </ul></div>
    </div>
    <div class="footer-disclaimer">
      <p data-i18n="footer_disclaimer_text">The Regional AI Marketplace is a facilitation tool. Listing a company or solution does not constitute an official government endorsement, certification, or guarantee of quality by the Ministry of Information Technology, Communication and Innovation or the Government of Mauritius. Users are encouraged to conduct their own due diligence before entering into technical or financial agreements.</p>
    </div>
    <div class="footer-bottom">
      <p data-i18n="footer_copyright">© 2026 Artificial Intelligence Unit, Republic of Mauritius. Developed at the AI Unit, hosted by the Government Online Centre.</p>
    </div>
  </div>
</footer>
