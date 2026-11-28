<?php
/*
 * AI4AI course finder. Everything shown here comes from pages/ai4ai-content.json
 * (passed in as $ai4ai), in the language $lang, with the learner group $group
 * applied. assets/js/ai4ai.js re-renders the same parts in place when the
 * visitor switches language or group, so the markup hooks below (data-t,
 * data-t-html, data-t-aria and the ids) must stay in step with that file.
 *
 * Only the strings "context" and "fair" carry markup (<strong>). They come from
 * our own JSON, never from a visitor, and are printed as HTML; every other
 * string is escaped.
 */
$S = $ai4ai['strings'];
$P = $ai4ai['programs'];
$G = $ai4ai['groups'];
$htmlLang = ['en' => 'en', 'fr' => 'fr', 'km' => 'mfe'];
// Kreol first: it is the page's default language ($defaultLang).
$langNames = ['km' => ['KM', 'Kreol Morisien', 'mfe'], 'en' => ['EN', 'English', 'en'], 'fr' => ['FR', 'Français', 'fr']];

$t = static function (string $key, array $vars = []) use ($S, $lang): string {
    $text = ($S[$key][$lang] ?? '') !== '' ? $S[$key][$lang] : ($S[$key]['en'] ?? '');
    foreach ($vars as $name => $value) {
        $text = str_replace('{' . $name . '}', $value, $text);
    }
    return $text;
};
$pick = static fn (array $text): string => ($text[$lang] ?? '') !== '' ? $text[$lang] : $text['en'];

$newTab = '<span class="visually-hidden" data-t="new_tab"> ' . e($t('new_tab')) . '</span>'
    . '<svg class="ai4ai-out" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M6 3h7v7M13 3 4 12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';

$who = $group !== '' ? $pick($G[$group]['who']) : '';
$first = $group !== '' ? $G[$group]['picks'] : ['foundation'];
$rest = array_values(array_filter($ai4ai['order'], static fn ($k) => !in_array($k, $first, true)));

$row = static function (string $key, bool $picked) use ($P, $t, $pick, $newTab): string {
    $p = $P[$key];
    $count = count($p['courses']) === 1 ? $t('one_course') : $t('n_courses', ['n' => (string) count($p['courses'])]);
    return '<li class="ai4ai-row' . ($picked ? ' is-picked' : '') . '">'
        . '<div><h4 lang="en">' . e($p['name']) . '</h4><p>' . e($pick($p['blurb'])) . '</p></div>'
        . '<p class="ai4ai-meta">' . e($p['length']) . ' · ' . e($count) . ' · ' . e($t('free')) . '</p>'
        . '<a href="' . e($p['url']) . '" target="_blank" rel="noopener"><span>' . e($t('open_pre'))
        . '<span class="visually-hidden"> <span lang="en">' . e($p['name']) . '</span></span> ' . e($t('open_post')) . '</span>' . $newTab . '</a>'
        . '</li>';
};
?>
<main class="ai4ai" id="main-content" tabindex="-1" lang="<?= e($htmlLang[$lang]) ?>"
      data-lang="<?= e($lang) ?>" data-default-lang="<?= e($defaultLang) ?>" data-group="<?= e($group) ?>"
      data-title-suffix="<?= e(' - ' . (string) config('site.full_name')) ?>">
  <section class="ai4ai-intro" aria-labelledby="ai4ai-title">
    <div class="container ai4ai-hero">
      <div class="ai4ai-stage">
        <h1 class="ai4ai-wordmark" id="ai4ai-title" data-t="h1"><?= e($t('h1')) ?></h1>
        <div class="ai4ai-scene">
          <?php /* Finished frame of the cube animation: shown until the 3D scene draws, and kept if it cannot. */ ?>
          <img class="ai4ai-poster" src="<?= e(asset('images/ai4ai/ai4ai-cube.webp')) ?>"
               width="1200" height="720" alt="" role="presentation" fetchpriority="high">
          <div class="ai4ai-canvas" aria-hidden="true"></div>
          <?php /* Sits under the word, inside the same 5:3 box as the poster and the 3D scene, so it lines up
                   with the letters at every width. The nine squares are the cube's nine glazes, one per
                   learner group. The portal keeps its English name in every language (fr/km fall back). */ ?>
          <p class="ai4ai-portal" lang="en"><span class="ai4ai-portal-cubes" aria-hidden="true"><?= str_repeat('<i></i>', 9) ?></span><span class="ai4ai-portal-name"><?= e($t('portal')) ?></span></p>
          <div class="ai4ai-stage-controls">
            <button class="ai4ai-motion-toggle" type="button" aria-label="Pause AI4AI animation" hidden>Pause</button>
          </div>
        </div>
      </div>

      <div class="ai4ai-hero-copy">
        <div class="ai4ai-toolbar">
          <?php /* Each button names its language in that language. Hidden until ai4ai.js runs: without script, ?lang= links still work. */ ?>
          <div class="ai4ai-lang" role="group" aria-label="<?= e($t('lang_group')) ?>" data-t-aria="lang_group" hidden>
            <?php foreach ($langNames as $code => [$short, $name, $tag]): ?>
            <button type="button" data-lang="<?= e($code) ?>" aria-pressed="<?= $code === $lang ? 'true' : 'false' ?>"><span aria-hidden="true"><?= e($short) ?></span><span class="visually-hidden" lang="<?= e($tag) ?>"><?= e($name) ?></span></button>
            <?php endforeach; ?>
          </div>
          <button class="ai4ai-theme-toggle" type="button" aria-pressed="false" data-t="light" hidden><?= e($t('light')) ?></button>
        </div>

        <p class="ai4ai-lead" data-t="lead"><?= e($t('lead')) ?></p>
        <p class="ai4ai-context" data-t-html="context"><?= $t('context') ?></p>

        <form class="ai4ai-picker" action="<?= e(url('ai4ai')) ?>#ai4ai-courses" method="get">
          <?php if ($lang !== $defaultLang): ?><input type="hidden" name="lang" value="<?= e($lang) ?>"><?php endif; ?>
          <label for="ai4ai-for"><span data-t="label"><?= e($t('label')) ?></span></label>
          <div class="ai4ai-picker-row">
            <select id="ai4ai-for" name="for">
              <option value=""><?= e($t('everyone')) ?></option>
              <?php foreach ($G as $key => $g): ?>
              <option value="<?= e($key) ?>"<?= $key === $group ? ' selected' : '' ?>><?= e($pick($g['label'])) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" data-t="show"><?= e($t('show')) ?></button>
          </div>
          <p class="ai4ai-hint" data-t="hint"><?= e($t('hint')) ?></p>
        </form>
      </div>
    </div>
  </section>

  <section class="ai4ai-section" id="ai4ai-courses" aria-labelledby="ai4ai-courses-title">
    <div class="container ai4ai-courses">
      <div class="ai4ai-courses-aside">
        <h2 class="ai4ai-section-title" id="ai4ai-courses-title" tabindex="-1"><?= e($group !== '' ? $t('title_for', ['who' => $who]) : $t('title_all')) ?></h2>
        <p class="ai4ai-section-intro" data-t="intro"><?= e($t('intro')) ?></p>
        <p class="ai4ai-status" id="ai4ai-status" role="status" aria-live="polite"><?= e($group !== '' ? $t('status_for', ['who' => $who]) : $t('status_all')) ?></p>
        <a class="ai4ai-reset" id="ai4ai-reset" href="<?= e(url('ai4ai') . ($lang !== $defaultLang ? '?lang=' . $lang : '')) ?>#ai4ai-courses" data-t="reset"<?= $group === '' ? ' hidden' : '' ?>><?= e($t('reset')) ?></a>
        <p class="ai4ai-signin">
          <img src="<?= e(asset('images/ai4ai/infosys.svg')) ?>" alt="Infosys Springboard" width="92" height="30">
          <span><span data-t="signin"><?= e($t('signin')) ?></span>
          <strong class="ai4ai-course-lang" id="ai4ai-course-lang"<?= $t('course_lang') === '' ? ' hidden' : '' ?>><?= e($t('course_lang')) ?></strong></span>
        </p>
      </div>
      <div class="ai4ai-results" id="ai4ai-results">
        <div class="ai4ai-group">
          <h3 class="ai4ai-group-title"><?= e($group !== '' ? $t('g_for', ['who' => $who]) : $t('g_start')) ?></h3>
          <ul><?php foreach ($first as $key) { echo $row($key, $group !== ''); } ?></ul>
        </div>
        <div class="ai4ai-group">
          <h3 class="ai4ai-group-title"><?= e($group !== '' ? $t('g_rest') : $t('g_all')) ?></h3>
          <ul><?php foreach ($rest as $key) { echo $row($key, false); } ?></ul>
        </div>
      </div>
    </div>
  </section>

  <section class="ai4ai-section ai4ai-more" aria-labelledby="ai4ai-more-title">
    <div class="container ai4ai-more-grid">
      <div>
        <h2 class="ai4ai-section-title" id="ai4ai-more-title" data-t="more_title"><?= e($t('more_title')) ?></h2>
        <p class="ai4ai-section-intro" data-t="more_intro"><?= e($t('more_intro')) ?></p>
      </div>
      <ul class="ai4ai-more-list">
        <li class="ai4ai-partner">
          <div class="ai4ai-partner-logo"><img src="<?= e(asset('images/ai4ai/aws.png')) ?>" alt="" role="presentation" width="64" height="38"></div>
          <div>
            <h3 lang="en"><?= e($ai4ai['aws']['name']) ?></h3>
            <p data-t="aws_blurb"><?= e($t('aws_blurb')) ?></p>
            <a href="<?= e($ai4ai['aws']['url']) ?>" target="_blank" rel="noopener"><span data-t="aws_link"><?= e($t('aws_link')) ?></span><?= $newTab ?></a>
          </div>
        </li>
        <li class="ai4ai-soon">
          <?php /* Says only that more is coming: no partner is named anywhere in the page source before launch. */ ?>
          <div class="ai4ai-soon-blur" aria-hidden="true"><i></i><i></i><i></i></div>
          <p class="ai4ai-soon-tag" data-t="soon_tag"><?= e($t('soon_tag')) ?></p>
          <h3 data-t="soon_title"><?= e($t('soon_title')) ?></h3>
          <p data-t="soon_text"><?= e($t('soon_text')) ?></p>
        </li>
      </ul>
    </div>
    <div class="container">
      <p class="ai4ai-fair"><span data-t-html="fair"><?= $t('fair') ?></span>
        <a href="<?= e(url('document/fairguidelines')) ?>" target="_self" data-t="fair_link"><?= e($t('fair_link')) ?></a></p>
    </div>
  </section>
</main>
<?php
/*
 * The same JSON for ai4ai.js. JSON_HEX_* keeps "</script>" and quotes inside
 * strings from ending this element early.
 */
?>
<script type="application/json" id="ai4ai-content"><?= json_encode($ai4ai, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script type="module" src="<?= e(asset('js/ai4ai-hero.js')) ?>"></script>
