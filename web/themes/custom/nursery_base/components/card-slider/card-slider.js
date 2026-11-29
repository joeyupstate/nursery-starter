/**
 * @file
 * Card slider: previous/next buttons over a native scroll-snap track.
 *
 * Buttons scroll by one "page" of visible cards and are disabled at the ends.
 * Touch, trackpad and keyboard scrolling work natively.
 */
((Drupal, once) => {
  Drupal.behaviors.nurseryBaseCardSlider = {
    attach(context) {
      once('card-slider', '[data-card-slider]', context).forEach((slider) => {
        const track = slider.querySelector('[data-card-slider-track]');
        const prev = slider.querySelector('[data-card-slider-prev]');
        const next = slider.querySelector('[data-card-slider-next]');
        if (!track || !prev || !next) {
          return;
        }

        const update = () => {
          const max = track.scrollWidth - track.clientWidth;
          // Small tolerance for sub-pixel rounding and snap padding.
          slider.classList.toggle('is-static', max <= 8);
          prev.disabled = track.scrollLeft <= 8;
          next.disabled = track.scrollLeft >= max - 8;
        };

        const page = (direction) => {
          const slide = track.querySelector('.card-slider__slide');
          const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
          const step = slide ? slide.getBoundingClientRect().width + gap : track.clientWidth;
          const perView = Math.max(1, Math.floor((track.clientWidth + 1) / step));
          track.scrollBy({ left: direction * step * perView, behavior: 'smooth' });
        };

        prev.addEventListener('click', () => page(-1));
        next.addEventListener('click', () => page(1));
        track.addEventListener('scroll', update, { passive: true });
        new ResizeObserver(update).observe(track);
        update();
      });
    },
  };
})(Drupal, once);
