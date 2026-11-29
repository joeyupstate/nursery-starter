/**
 * @file
 * Site header: mobile navigation toggle.
 *
 * - Toggles aria-expanded and the .is-open class on the nav panel.
 * - Escape closes the menu and returns focus to the toggle.
 * - Resets when the viewport grows to the desktop layout.
 */
((Drupal, once) => {
  const desktopQuery = window.matchMedia('(min-width: 64em)');

  Drupal.behaviors.nurseryBaseSiteHeader = {
    attach(context) {
      once('site-header', '[data-site-header]', context).forEach((header) => {
        const toggle = header.querySelector('[data-site-header-toggle]');
        const nav = header.querySelector('[data-site-header-nav]');
        if (!toggle || !nav) {
          return;
        }

        const setOpen = (open) => {
          toggle.setAttribute('aria-expanded', String(open));
          nav.classList.toggle('is-open', open);
        };

        toggle.addEventListener('click', () => {
          setOpen(toggle.getAttribute('aria-expanded') !== 'true');
        });

        header.addEventListener('keydown', (event) => {
          if (event.key === 'Escape' && nav.classList.contains('is-open')) {
            setOpen(false);
            toggle.focus();
          }
        });

        desktopQuery.addEventListener('change', (event) => {
          if (event.matches) {
            setOpen(false);
          }
        });
      });
    },
  };
})(Drupal, once);
