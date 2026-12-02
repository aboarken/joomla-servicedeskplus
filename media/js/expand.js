/**
 * Long texts (elements marked data-sdp-expand, such as a request's description) show their first
 * part with a "Show more" button under them; the button shows the whole text and then "Show less".
 *
 * Texts that are only a little longer than the shown part are left whole. Without JavaScript the
 * whole text is shown, as before. The button labels come from data-sdp-more and data-sdp-less.
 *
 * @license GNU General Public License version 2 or later
 */
(() => {
  'use strict';

  // Collapse only when at least this much more than the shown part would be hidden (pixels).
  const MIN_HIDDEN = 96;

  const setUp = (text, index) => {
    if (text.dataset.sdpExpandReady) {
      return;
    }

    text.dataset.sdpExpandReady = '1';
    text.classList.add('is-collapsed');

    const shown = text.clientHeight;

    if (text.scrollHeight - shown < MIN_HIDDEN) {
      text.classList.remove('is-collapsed');

      return;
    }

    if (!text.id) {
      text.id = `sdp-expand-${index}`;
    }

    const more = text.dataset.sdpMore || 'Show more';
    const less = text.dataset.sdpLess || 'Show less';
    const bar = document.createElement('div');
    const button = document.createElement('button');

    bar.className = 'sdp-expand-bar';
    button.type = 'button';
    button.className = 'sdp-expand-toggle';
    button.setAttribute('aria-controls', text.id);
    button.setAttribute('aria-expanded', 'false');
    button.textContent = more;
    bar.appendChild(button);
    text.after(bar);

    button.addEventListener('click', () => {
      const collapse = !text.classList.contains('is-collapsed');

      text.classList.toggle('is-collapsed', collapse);
      button.setAttribute('aria-expanded', collapse ? 'false' : 'true');
      button.textContent = collapse ? more : less;

      // After "Show less", keep the start of the text in view.
      if (collapse && text.getBoundingClientRect().top < 0) {
        text.scrollIntoView({ block: 'start' });
      }
    });
  };

  const init = () => document.querySelectorAll('[data-sdp-expand]').forEach(setUp);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
