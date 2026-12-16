/*
 * AI4AI page: language switch (English, French, Kreol Morisien), the learner
 * group picker, and the hero's light background switch.
 *
 * The server already renders the page in the language and group from the
 * address (?lang=, ?for=), so this file only takes over for changes made on
 * the page. All text comes from the JSON that pages/ai4ai.php embeds, the
 * same file the server read.
 *
 * The language applies to this page only. It is kept under its own key, and
 * <html lang> is left alone: the site header and footer stay in English, so
 * the language is set on <main> instead, for screen readers and spell-check.
 */
(() => {
  const main = document.querySelector('main.ai4ai');
  const data = document.getElementById('ai4ai-content');
  if (!main || !data) return;

  let C;
  try { C = JSON.parse(data.textContent); } catch (error) { return; }

  const LANGS = C.languages;
  const HTML_LANG = { en: 'en', fr: 'fr', km: 'mfe' };
  const LANG_KEY = 'ai4ai_lang';
  const S = C.strings;

  const store = {
    get() { try { return localStorage.getItem(LANG_KEY); } catch (error) { return null; } },
    set(value) { try { localStorage.setItem(LANG_KEY, value); } catch (error) { /* not stored */ } },
  };
  const param = (name) => { try { return new URLSearchParams(location.search).get(name); } catch (error) { return null; } };

  // Kreol unless the page says otherwise (pages/ai4ai-content.json, default_language).
  const DEFAULT = main.dataset.defaultLang || C.default_language || 'km';
  let lang = main.dataset.lang || DEFAULT;
  let group = main.dataset.group || '';

  const pick = (text) => (text && text[lang]) || (text && text.en) || '';
  function t(key, vars) {
    let text = pick(S[key]);
    if (vars) Object.keys(vars).forEach((name) => { text = text.replace('{' + name + '}', vars[name]); });
    return text;
  }
  // For the hero's Pause / Play / Replay button (assets/js/ai4ai-hero.js).
  window.ai4aiT = t;

  const esc = (text) => String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const newTab = () => '<span class="visually-hidden" data-t="new_tab"> ' + esc(t('new_tab')) + '</span>' +
    '<svg class="ai4ai-out" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M6 3h7v7M13 3 4 12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';

  const select = document.getElementById('ai4ai-for');
  const form = main.querySelector('.ai4ai-picker');
  const list = document.getElementById('ai4ai-results');
  const status = document.getElementById('ai4ai-status');
  const reset = document.getElementById('ai4ai-reset');
  const title = document.getElementById('ai4ai-courses-title');
  const courseLang = document.getElementById('ai4ai-course-lang');
  const switcher = main.querySelector('.ai4ai-lang');

  function row(key, picked) {
    const p = C.programs[key];
    const total = p.course_count ?? p.courses.length;
    const count = total === 1 ? t('one_course') : t('n_courses', { n: total });
    return '<li class="ai4ai-row' + (picked ? ' is-picked' : '') + '">' +
      '<div><h4 lang="en">' + esc(p.name) + '</h4><p>' + esc(pick(p.blurb)) + '</p></div>' +
      '<p class="ai4ai-meta">' + esc(p.length) + ' · ' + esc(count) + ' · ' + esc(t('free')) + '</p>' +
      '<a href="' + esc(p.url) + '" target="_blank" rel="noopener"><span>' + esc(t('open_pre')) +
      '<span class="visually-hidden"> <span lang="en">' + esc(p.name) + '</span></span> ' + esc(t('open_post')) + '</span>' + newTab() + '</a>' +
      '</li>';
  }

  // No animation on purpose: arrow keys change a select many times in a row,
  // and the list keeps up instantly rather than replaying a transition.
  function renderList() {
    const g = C.groups[group];
    const who = g ? pick(g.who) : '';
    const first = g ? g.picks : ['foundation'];
    const rest = C.order.filter((k) => !first.includes(k));
    list.innerHTML =
      '<div class="ai4ai-group"><h3 class="ai4ai-group-title">' + esc(g ? t('g_for', { who }) : t('g_start')) + '</h3>' +
      '<ul>' + first.map((k) => row(k, !!g)).join('') + '</ul></div>' +
      '<div class="ai4ai-group"><h3 class="ai4ai-group-title">' + esc(g ? t('g_rest') : t('g_all')) + '</h3>' +
      '<ul>' + rest.map((k) => row(k, false)).join('') + '</ul></div>';
    title.textContent = g ? t('title_for', { who }) : t('title_all');
    status.textContent = g ? t('status_for', { who }) : t('status_all');
    reset.hidden = !g;
    select.value = group;
  }

  function renderText() {
    main.querySelectorAll('[data-t]').forEach((el) => { el.textContent = (el.classList.contains('visually-hidden') ? ' ' : '') + t(el.dataset.t); });
    // Trusted markup (<strong>) from the page's own JSON, never visitor input.
    main.querySelectorAll('[data-t-html]').forEach((el) => { el.innerHTML = t(el.dataset.tHtml); });
    main.querySelectorAll('[data-t-aria]').forEach((el) => { el.setAttribute('aria-label', t(el.dataset.tAria)); });
    [...select.options].forEach((o) => { o.textContent = o.value ? pick(C.groups[o.value].label) : t('everyone'); });
    courseLang.textContent = t('course_lang');
    courseLang.hidden = !t('course_lang');
    switcher.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.lang === lang)));
    document.getElementById('google-lang').value = lang;
    main.lang = HTML_LANG[lang];
    document.title = t('doc_title') + (main.dataset.titleSuffix || '');
  }

  // Keeps the address shareable: it always opens what is on screen.
  function writeAddress() {
    try {
      const url = new URL(location.href);
      if (lang === DEFAULT) url.searchParams.delete('lang'); else url.searchParams.set('lang', lang);
      if (group) url.searchParams.set('for', group); else url.searchParams.delete('for');
      history.replaceState(null, '', url);
    } catch (error) { /* address not updated; the page still switches */ }
    const base = reset.getAttribute('href').split(/[?#]/)[0];
    reset.setAttribute('href', base + (lang === DEFAULT ? '' : '?lang=' + lang) + '#ai4ai-courses');
    const hidden = form.querySelector('input[name="lang"]');
    if (hidden) hidden.remove();
    if (lang !== DEFAULT) form.insertAdjacentHTML('afterbegin', '<input type="hidden" name="lang" value="' + esc(lang) + '">');
  }

  function setLang(next, save) {
    lang = LANGS.includes(next) ? next : DEFAULT;
    if (save) store.set(lang);
    renderText();
    renderList();
    writeAddress();
    window.dispatchEvent(new CustomEvent('ai4ai-lang-changed', { detail: { lang } }));
  }

  function choose(next) {
    group = C.groups[next] ? next : '';
    renderList();
    writeAddress();
  }

  select.addEventListener('change', () => choose(select.value));
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    choose(select.value);
    document.getElementById('ai4ai-courses').scrollIntoView({ block: 'start' });
    title.focus({ preventScroll: true });
  });
  reset.addEventListener('click', (event) => { event.preventDefault(); choose(''); select.focus(); });

  switcher.querySelectorAll('button').forEach((button) => {
    button.addEventListener('click', () => setLang(button.dataset.lang, true));
  });
  switcher.hidden = false;

  // An address with ?lang= wins; otherwise the visitor's last choice on this page.
  const saved = store.get();
  if (!param('lang') && saved && saved !== lang && LANGS.includes(saved)) setLang(saved, false);
  // The hero module runs before this file, so tell it the language once now.
  else window.dispatchEvent(new CustomEvent('ai4ai-lang-changed', { detail: { lang } }));
})();




// Hero background switch: dark (default) or light, kept per browser.
(() => {
  const intro = document.querySelector('.ai4ai-intro');
  const button = intro && intro.querySelector('.ai4ai-theme-toggle');
  if (!intro || !button) return;

  const KEY = 'ai4ai-hero-theme';
  const read = () => { try { return localStorage.getItem(KEY); } catch (error) { return null; } };
  const save = (value) => { try { localStorage.setItem(KEY, value); } catch (error) { /* not stored */ } };

  function apply(light) {
    intro.classList.toggle('is-light', light);
    button.setAttribute('aria-pressed', String(light));
  }

  apply(read() === 'light');
  button.hidden = false;
  button.addEventListener('click', () => {
    const light = !intro.classList.contains('is-light');
    apply(light);
    save(light ? 'light' : 'dark');
  });
})();

// Springboard registration video guide: click-to-load so the 14 MB MP4 is
// fetched only when a visitor plays it (and never blocks PHP's single-threaded
// dev server during initial page load).
(() => {
  const wrap = document.getElementById('ai4ai-guide-video');
  const video = wrap && wrap.querySelector('video');
  const playBtn = document.getElementById('ai4ai-guide-play');
  if (!wrap || !video || !playBtn) return;

  function startGuide() {
    // Kreol captions are burned into the video (open captions), so no <track> is added:
    // a default track would show the same words twice.
    if (!video.src && video.dataset.src) {
      video.src = video.dataset.src;
      video.load();
    }
    playBtn.hidden = true;
    const p = video.play();
    if (p && typeof p.catch === 'function') p.catch(() => {});
    video.focus();
  }

  playBtn.addEventListener('click', startGuide);
  video.addEventListener('play', () => {
    if (!video.src && video.dataset.src) startGuide();
    else playBtn.hidden = true;
  });
})();

// Google Career Certificates intake form: progressive inline validation so
// missing or invalid fields show clear trilingual messages adjacent to each field.
(() => {
  const form = document.getElementById('google-request');
  const nameInput = document.getElementById('google-name');
  const emailInput = document.getElementById('google-email');
  const citizenInput = document.getElementById('google-citizen');
  if (!form || !nameInput || !emailInput || !citizenInput) return;

  form.noValidate = true;

  const fields = [
    {
      input: nameInput,
      err: document.getElementById('google-name-error'),
      baseDesc: '',
      valid: () => nameInput.value.trim().length > 0 && nameInput.value.trim().length <= 160,
    },
    {
      input: emailInput,
      err: document.getElementById('google-email-error'),
      baseDesc: 'google-email-hint',
      valid: () => {
        const v = emailInput.value.trim();
        return v.length > 0 && v.length <= 254 && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
      },
    },
    {
      input: citizenInput,
      err: document.getElementById('google-citizen-error'),
      baseDesc: 'google-terms',
      valid: () => citizenInput.checked,
    },
  ];

  function setError(item, show) {
    if (!item.err) return;
    item.err.hidden = !show;
    if (show) {
      item.input.setAttribute('aria-invalid', 'true');
      const ids = [item.baseDesc, item.err.id].filter(Boolean).join(' ');
      item.input.setAttribute('aria-describedby', ids);
    } else {
      item.input.removeAttribute('aria-invalid');
      if (item.baseDesc) item.input.setAttribute('aria-describedby', item.baseDesc);
      else item.input.removeAttribute('aria-describedby');
    }
  }

  fields.forEach((item) => {
    const evt = item.input.type === 'checkbox' ? 'change' : 'input';
    item.input.addEventListener(evt, () => {
      if (item.input.hasAttribute('aria-invalid') && item.valid()) setError(item, false);
    });
  });

  form.addEventListener('submit', (event) => {
    let firstInvalid = null;
    fields.forEach((item) => {
      const ok = item.valid();
      setError(item, !ok);
      if (!ok && !firstInvalid) firstInvalid = item.input;
    });
    if (firstInvalid) {
      event.preventDefault();
      firstInvalid.focus();
    }
  });
})();
