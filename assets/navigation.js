(() => {
  'use strict';
  const mount = () => {
    const template = document.getElementById('ppn-template');
    const main = document.querySelector('main#main');
    if (!template || !main || main.querySelector('.ppn-navigation')) return;
    const nav = template.content.firstElementChild.cloneNode(true);
    // Brizy uses a paragraph/span for this heading, not necessarily h2.
    const heading = Array.from(main.querySelectorAll('h1,h2,h3,h4,h5,h6,p,span'))
      .find(el => /^related\s+products$/i.test(el.textContent.trim()));
    const section = heading && (heading.closest('section') || heading.closest('.related.products') || heading);
    if (section && main.contains(section)) {
      section.before(nav);
      nav.dataset.placement = 'before-related';
    } else {
      main.append(nav);
      nav.dataset.placement = 'main-end';
    }
    template.remove();
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mount, {once:true});
  else mount();
})();
