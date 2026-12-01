/**
 * @file
 * Care guide: ARIA tabs. Picking a tile shows its panel and updates the URL
 * hash, so a link to /growing-guide#care-windmill-palm opens that plant.
 */
((Drupal, once) => {
  Drupal.behaviors.nurseryBaseCareGuide = {
    attach(context) {
      once('care-guide', '[data-care-guide]', context).forEach((guide) => {
        const tablist = guide.querySelector('[data-care-guide-tabs]');
        const tabs = [...guide.querySelectorAll('[role="tab"]')];
        const panels = tabs.map((tab) => guide.querySelector(`#${CSS.escape(tab.getAttribute('aria-controls'))}`));
        if (!tablist || tabs.length < 2 || panels.includes(null)) {
          return;
        }

        function select(index, { focus = false, updateHash = false } = {}) {
          tabs.forEach((tab, i) => {
            const active = i === index;
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.tabIndex = active ? 0 : -1;
            panels[i].hidden = !active;
          });
          if (focus) {
            tabs[index].focus();
          }
          if (updateHash) {
            history.replaceState(null, '', `#${panels[index].id}`);
          }
        }

        tabs.forEach((tab, i) => {
          tab.addEventListener('click', () => select(i, { updateHash: true }));
        });

        tablist.addEventListener('keydown', (event) => {
          const current = tabs.indexOf(document.activeElement);
          if (current < 0) {
            return;
          }
          const keys = {
            ArrowRight: current + 1,
            ArrowDown: current + 1,
            ArrowLeft: current - 1,
            ArrowUp: current - 1,
            Home: 0,
            End: tabs.length - 1,
          };
          if (event.key in keys) {
            event.preventDefault();
            select((keys[event.key] + tabs.length) % tabs.length, { focus: true, updateHash: true });
          }
        });

        function fromHash() {
          const index = panels.findIndex((panel) => `#${panel.id}` === window.location.hash);
          if (index >= 0) {
            select(index);
            guide.scrollIntoView({ block: 'start' });
          }
          return index;
        }

        if (fromHash() < 0) {
          select(0);
        }
        window.addEventListener('hashchange', fromHash);
        tablist.hidden = false;
        guide.classList.add('is-ready');
      });
    },
  };
})(Drupal, once);
