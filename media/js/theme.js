/**
 * Dark mode of the portal: follows the page around it (see "Dark mode" in portal.css).
 *
 * The background behind the portal is measured: when it is dark, data-sdp-theme="dark" is set on
 * <html>, otherwise data-sdp-theme="light". This decides, also over a template's
 * data-bs-theme="dark" that does not actually darken the page. It is checked again when the
 * system setting or the template's theme attributes change. Without JavaScript, only the
 * template's data-bs-theme="dark" applies.
 *
 * @license GNU General Public License version 2 or later
 */
(() => {
  'use strict';

  const html = document.documentElement;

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

  const apply = () => {
    const portal = document.querySelector('.com-servicedeskplus');

    if (!portal) {
      return;
    }

    // The template's own colours: our attribute only changes the portal, never what is measured.
    const background = backgroundOf(portal.parentElement);
    // No background anywhere: the browser's own canvas, dark only under color-scheme: dark.
    const dark = background !== null
      ? luminance(background) < 0.2
      : getComputedStyle(html).colorScheme.trim() === 'dark';

    html.setAttribute('data-sdp-theme', dark ? 'dark' : 'light');
  };

  const start = () => {
    apply();

    if (window.matchMedia) {
      const query = window.matchMedia('(prefers-color-scheme: dark)');

      // Let the template switch first, then measure again.
      const later = () => window.setTimeout(apply, 50);

      if (query.addEventListener) {
        query.addEventListener('change', later);
      }
    }

    if (window.MutationObserver) {
      const observer = new MutationObserver(() => window.setTimeout(apply, 50));

      observer.observe(html, { attributes: true, attributeFilter: ['data-bs-theme', 'class', 'data-theme', 'data-color-scheme'] });

      if (document.body) {
        observer.observe(document.body, { attributes: true, attributeFilter: ['data-bs-theme', 'class', 'data-theme', 'data-color-scheme'] });
      }
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
