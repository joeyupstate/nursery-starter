/**
 * @file
 * Reviews band: shows one review at a time and fades to the next.
 *
 * - Advances every 6 seconds; pauses while the pointer is over the band or
 *   focus is inside it, and while the band is off screen.
 * - Dot buttons pick a review (aria-current marks the one showing).
 * - No autoplay when the visitor prefers reduced motion; the dots still work.
 * - Without JS only the first review shows (see reviews-band.scss).
 */
((Drupal, once) => {
  const INTERVAL = 6000;

  Drupal.behaviors.nurseryBaseReviewsBand = {
    attach(context) {
      once('reviews-band', '[data-reviews-band]', context).forEach((band) => {
        const slides = [...band.querySelectorAll('[data-reviews-band-slide]')];
        const dotsWrap = band.querySelector('[data-reviews-band-dots]');
        if (slides.length < 2 || !dotsWrap) {
          return;
        }

        const dots = slides.map((slide, i) => {
          const dot = document.createElement('button');
          dot.type = 'button';
          dot.className = 'reviews-band__dot';
          dot.setAttribute('aria-label', Drupal.t('Show review @n of @total', { '@n': i + 1, '@total': slides.length }));
          dot.addEventListener('click', () => show(i));
          dotsWrap.append(dot);
          return dot;
        });

        let current = 0;
        function show(index) {
          current = (index + slides.length) % slides.length;
          slides.forEach((slide, i) => {
            const active = i === current;
            slide.classList.toggle('is-active', active);
            slide.setAttribute('aria-hidden', active ? 'false' : 'true');
            dots[i].setAttribute('aria-current', active ? 'true' : 'false');
          });
        }

        show(0);
        dotsWrap.hidden = false;
        band.classList.add('is-ready');

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
          return;
        }

        let hovered = false;
        let focused = false;
        let visible = true;
        band.addEventListener('mouseenter', () => { hovered = true; });
        band.addEventListener('mouseleave', () => { hovered = false; });
        band.addEventListener('focusin', () => { focused = true; });
        band.addEventListener('focusout', () => { focused = band.contains(document.activeElement); });
        new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; }).observe(band);

        setInterval(() => {
          if (!hovered && !focused && visible && !document.hidden) {
            show(current + 1);
          }
        }, INTERVAL);
      });
    },
  };
})(Drupal, once);
