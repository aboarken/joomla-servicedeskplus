/**
 * Dark mode of the portal (Integration Settings → System → Dark mode; see "Dark mode" in portal.css).
 *
 * Modes (script option com_servicedeskplus.theme.mode):
 *  - auto (default): follow the site template. The background behind the portal is measured:
 *    dark there gives a dark portal, otherwise light. This also decides over a template's
 *    data-bs-theme="dark" that does not actually darken the page.
 *  - system: follow the visitor's device setting (prefers-color-scheme).
 *  - light / dark: always that.
 * The result is set as data-sdp-theme="dark" or "light" on <html>. When it differs from the
 * template's page (for example "dark" on a light template), data-sdp-surface is set too, and the
 * portal gets a background of its own so that its titles and text stay readable.
 * It is checked again when the device setting or the template's theme attributes change.
 * Without JavaScript, only the template's data-bs-theme="dark" applies.
 *
 * @license GNU General Public License version 2 or later
 */
(() => {
  'use strict';

  const html = document.documentElement;
  const MODES = ['auto', 'system', 'light', 'dark'];

  // The mode from Joomla's script options (a JSON block in the page), "auto" when missing.
  const mode = (() => {
    try {
      const options = window.Joomla && typeof window.Joomla.getOptions === 'function'
        ? window.Joomla.getOptions('com_servicedeskplus.theme')
        : Array.from(document.querySelectorAll('script.joomla-script-options'))
          .map((el) => JSON.parse(el.textContent || '{}')['com_servicedeskplus.theme'])
          .find(Boolean);
      const value = options && options.mode;

      return MODES.includes(value) ? value : 'auto';
    } catch (e) {
      return 'auto';
    }
  })();

  // The first background behind the element that is (mostly) not transparent, as [r, g, b].
  const backgroundOf = (element) => {
    for (let el = element; el; el = el.parentElement) {
      const match = getComputedStyle(el).backgroundColor.match(/[\d.]+/g);

      if (match && match.length >= 3 && (match.length < 4 || Number(match[3]) >= 0.5)) {
        return match.slice(0, 3).map(Number);
      }
    }

    return null;
  };

  // Relative luminance (WCAG) of an sRGB colour, 0 (black) to 1 (white).
  const luminance = (rgb) => {
    const [r, g, b] = rgb.map((v) => {
      const c = v / 255;

      return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
  };

  const systemIsDark = () => Boolean(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);

  const apply = () => {
    const portal = document.querySelector('.com-servicedeskplus');

    if (!portal) {
      return;
    }

    // The template's own colours: our attributes only change the portal, never what is measured.
    const background = backgroundOf(portal.parentElement);
    // No background anywhere: the browser's own canvas, dark only under color-scheme: dark.
    const pageIsDark = background !== null
      ? luminance(background) < 0.2
      : getComputedStyle(html).colorScheme.trim() === 'dark';

    const dark = {
      auto: pageIsDark,
      system: systemIsDark(),
      light: false,
      dark: true,
    }[mode];

    html.setAttribute('data-sdp-theme', dark ? 'dark' : 'light');

    if (dark !== pageIsDark) {
      html.setAttribute('data-sdp-surface', dark ? 'dark' : 'light');
    } else {
      html.removeAttribute('data-sdp-surface');
    }
  };

  const start = () => {
    apply();

    // Let the template switch first, then measure again.
    const later = () => window.setTimeout(apply, 50);

    if (window.matchMedia) {
      const query = window.matchMedia('(prefers-color-scheme: dark)');

      if (query.addEventListener) {
        query.addEventListener('change', later);
      }
    }

    if (window.MutationObserver) {
      const observer = new MutationObserver(later);
      const options = { attributes: true, attributeFilter: ['data-bs-theme', 'class', 'data-theme', 'data-color-scheme'] };

      observer.observe(html, options);

      if (document.body) {
        observer.observe(document.body, options);
      }
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
