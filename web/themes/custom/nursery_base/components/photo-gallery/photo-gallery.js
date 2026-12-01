/**
 * @file
 * Photo gallery: filter buttons, lightbox and before/after sliders.
 *
 * - Filters (underlined tabs) show only photos whose data-setting matches
 *   (aria-pressed marks the active tab, an underline slides under it, a
 *   live region announces the count).
 * - The lightbox is a native <dialog>: Esc closes, arrow keys and swipes
 *   move between the photos currently shown (before/after photos are
 *   skipped; their slider is the interaction).
 * - Before/after: the range input sets --compare-position.
 */
((Drupal, once) => {
  Drupal.behaviors.nurseryBasePhotoGallery = {
    attach(context) {
      once('photo-gallery', '[data-photo-gallery]', context).forEach((gallery) => {
        const items = [...gallery.querySelectorAll('.photo-gallery__item')];

        // ---- Before/after ----
        gallery.querySelectorAll('[data-compare]').forEach((compare) => {
          const range = compare.querySelector('[data-compare-range]');
          const update = () => compare.style.setProperty('--compare-position', `${range.value}%`);
          range.addEventListener('input', update);
          update();
        });

        // ---- Filters ----
        const filterBar = gallery.querySelector('[data-photo-gallery-filters]');
        const status = gallery.querySelector('[data-photo-gallery-status]');
        if (filterBar) {
          const buttons = [...filterBar.querySelectorAll('[data-filter]')];
          const tabs = filterBar.querySelector('.photo-gallery__tabs');

          // Slide the underline under the pressed tab (and keep it in view
          // when the tabs scroll sideways on phones).
          const moveIndicator = (button, scroll) => {
            tabs.style.setProperty('--indicator-x', `${button.offsetLeft}px`);
            tabs.style.setProperty('--indicator-w', `${button.offsetWidth}px`);
            if (scroll) {
              button.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
            }
          };
          buttons.forEach((button) => {
            button.addEventListener('click', () => {
              const filter = button.dataset.filter;
              buttons.forEach((b) => b.setAttribute('aria-pressed', b.dataset.filter === filter ? 'true' : 'false'));
              moveIndicator(button, true);
              let shown = 0;
              items.forEach((item) => {
                const match = !filter || item.dataset.setting === filter;
                item.hidden = !match;
                shown += match ? 1 : 0;
              });
              if (status) {
                status.textContent = Drupal.formatPlural(shown, 'Showing 1 photo', 'Showing @count photos');
              }
            });
          });
          filterBar.hidden = false;
          moveIndicator(buttons[0], false);
          tabs.classList.add('is-ready');
          window.addEventListener('resize', () => {
            moveIndicator(buttons.find((b) => b.getAttribute('aria-pressed') === 'true'), false);
          });
          // Fonts can change the tab widths after load.
          document.fonts?.ready.then(() => {
            moveIndicator(buttons.find((b) => b.getAttribute('aria-pressed') === 'true'), false);
          });
        }

        // ---- Lightbox ----
        const dialog = gallery.querySelector('[data-photo-lightbox]');
        if (!dialog || typeof dialog.showModal !== 'function') {
          return;
        }
        const image = dialog.querySelector('[data-photo-lightbox-image]');
        const caption = dialog.querySelector('[data-photo-lightbox-caption]');
        const count = dialog.querySelector('[data-photo-lightbox-count]');
        let list = [];
        let index = 0;
        let opener = null;

        const visibleLinks = () => items
          .filter((item) => !item.hidden)
          .map((item) => item.querySelector('[data-photo-gallery-open]'))
          .filter(Boolean);

        function show(i) {
          index = (i + list.length) % list.length;
          const link = list[index];
          const thumb = link.querySelector('img');
          image.src = link.dataset.large;
          image.alt = thumb.alt;
          const figcaption = link.closest('figure').querySelector('figcaption');
          caption.innerHTML = figcaption ? figcaption.innerHTML : '';
          count.textContent = list.length > 1 ? Drupal.t('@n of @total', { '@n': index + 1, '@total': list.length }) : '';
          dialog.classList.toggle('is-single', list.length < 2);
        }

        gallery.addEventListener('click', (event) => {
          const link = event.target.closest('[data-photo-gallery-open]');
          if (!link || event.metaKey || event.ctrlKey || event.shiftKey) {
            return;
          }
          event.preventDefault();
          opener = link;
          list = visibleLinks();
          show(list.indexOf(link));
          dialog.showModal();
          document.documentElement.classList.add('has-photo-lightbox');
        });

        dialog.querySelector('[data-photo-lightbox-prev]').addEventListener('click', () => show(index - 1));
        dialog.querySelector('[data-photo-lightbox-next]').addEventListener('click', () => show(index + 1));
        dialog.querySelector('[data-photo-lightbox-close]').addEventListener('click', () => dialog.close());

        // Click on the backdrop (outside the frame and buttons) closes.
        dialog.addEventListener('click', (event) => {
          if (event.target === dialog) {
            dialog.close();
          }
        });
        dialog.addEventListener('keydown', (event) => {
          if (event.key === 'ArrowLeft') {
            show(index - 1);
          }
          else if (event.key === 'ArrowRight') {
            show(index + 1);
          }
        });
        dialog.addEventListener('close', () => {
          document.documentElement.classList.remove('has-photo-lightbox');
          image.removeAttribute('src');
          opener?.focus();
        });

        // Swipe left/right on touch screens.
        let startX = null;
        dialog.addEventListener('pointerdown', (event) => {
          startX = event.pointerType === 'mouse' ? null : event.clientX;
        });
        dialog.addEventListener('pointerup', (event) => {
          if (startX === null) {
            return;
          }
          const dx = event.clientX - startX;
          startX = null;
          if (Math.abs(dx) > 50 && list.length > 1) {
            show(index + (dx < 0 ? 1 : -1));
          }
        });
      });
    },
  };
})(Drupal, once);
