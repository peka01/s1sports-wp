document.addEventListener('DOMContentLoaded', () => {
  const sliders = new Map();
  if (window.Swiper) document.querySelectorAll('.breakdance-swiper-wrapper').forEach(wrapper => {
    const container = wrapper.querySelector('.swiper');
    if (!container || !container.querySelector('.swiper-wrapper')) return;
    const slides = container.querySelectorAll('.swiper-slide').length;
    const advanced = Boolean(wrapper.closest('.bde-advancedslider'));
    const aboutSlider = advanced && ['186', '196'].includes(wrapper.dataset.swiperId);
    const desktop = aboutSlider ? 3 : advanced ? 4 : slides > 4 ? 4 : slides === 3 ? 3 : 1;
    const gap = advanced ? 10 : slides > 4 ? 25 : 20;
    // The slider's own bullets are replaced by the shared dots (one per card), see s1SwiperControls.
    wrapper.querySelector('.swiper-pagination')?.remove();
    const slider = new Swiper(container, {
      slidesPerView: aboutSlider ? 1 : advanced ? 2 : 1,
      spaceBetween: gap,
      breakpoints: {
        480: { slidesPerView: advanced ? 2 : 1, spaceBetween: gap },
        768: { slidesPerView: desktop, spaceBetween: gap }
      },
      loop: advanced,
      rewind: !advanced,
      keyboard: { enabled: true }
    });
    const host = wrapper.parentElement;
    const id = [...host.classList].find(name => /^bde-(?:advancedslider|post-loop)-\d+-\d+$/.test(name));
    if (id) sliders.set(id, slider);
    if (wrapper.dataset.swiperId) sliders.set(wrapper.dataset.swiperId, slider);
    s1SwiperControls(host, slider, id, wrapper.dataset.swiperId);
  });
  document.addEventListener('click', event => {
    const control = event.target.closest('a[data-action]');
    if (!control) return;
    let action;
    try { action = JSON.parse(control.dataset.action); } catch { return; }
    if (action?.type !== 'slider') return;
    const targetId = action.sliderOptions?.elementId || '';
    const slider = sliders.get(targetId) || sliders.get(targetId.match(/(\d+)$/)?.[1]);
    if (!slider) return;
    event.preventDefault();
    if (action.sliderOptions.actionType === 'previous') slider.slidePrev();
    if (action.sliderOptions.actionType === 'next') slider.slideNext();
  });
  document.querySelectorAll('.s1-mirror-language .wpml-ls-item-toggle').forEach(button => {
    button.addEventListener('click', (event) => { event.preventDefault();
      const open = button.getAttribute('aria-expanded') !== 'true';
      document.querySelectorAll('.s1-mirror-language .wpml-ls-item-toggle').forEach(item => {
        item.setAttribute('aria-expanded', 'false');
        item.closest('.wpml-ls-item')?.classList.remove('wpml-ls-item-open');
      });
      button.setAttribute('aria-expanded', String(open));
      button.closest('.wpml-ls-item')?.classList.toggle('wpml-ls-item-open', open);
    });
  });
  document.addEventListener('click', event => {
    if (event.target.closest('.s1-mirror-language')) return;
    document.querySelectorAll('.s1-mirror-language .wpml-ls-item-toggle').forEach(button => {
      button.setAttribute('aria-expanded', 'false');
      button.closest('.wpml-ls-item')?.classList.remove('wpml-ls-item-open');
    });
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.s1-mirror-language .wpml-ls-item-toggle').forEach(button => {
      button.setAttribute('aria-expanded', 'false');
      button.closest('.wpml-ls-item')?.classList.remove('wpml-ls-item-open');
    });
  });
  // "Våra tjänster" dropdown: the chevron toggles it (needed for touch and the mobile menu); Escape or a click elsewhere closes it.
  const subMenus = document.querySelectorAll('.s1-has-sub');
  const closeSubMenus = (except) => subMenus.forEach(item => {
    if (item === except) return;
    item.classList.remove('is-open');
    item.querySelector('.s1-sub-toggle')?.setAttribute('aria-expanded', 'false');
  });
  subMenus.forEach(item => {
    const toggle = item.querySelector('.s1-sub-toggle');
    toggle?.addEventListener('click', (event) => {
      event.preventDefault();
      const open = !item.classList.contains('is-open');
      closeSubMenus(item);
      item.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', String(open));
    });
  });
  document.addEventListener('click', event => { if (!event.target.closest('.s1-has-sub')) closeSubMenus(); });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    subMenus.forEach(item => {
      if (!item.matches('.is-open, :hover, :focus-within')) return;
      item.classList.add('is-dismissed');
      if (item.contains(document.activeElement)) item.querySelector('.s1-sub-toggle')?.focus();
    });
    closeSubMenus();
  });
  // A dismissed dropdown stays closed until the pointer or focus leaves it.
  subMenus.forEach(item => {
    item.addEventListener('mouseleave', () => item.classList.remove('is-dismissed'));
    item.addEventListener('focusout', event => { if (!item.contains(event.relatedTarget)) item.classList.remove('is-dismissed'); });
    item.querySelector('.s1-sub-toggle')?.addEventListener('click', () => item.classList.remove('is-dismissed'));
  });
  document.querySelectorAll('.breakdance-menu-toggle').forEach(button => {
    button.addEventListener('click', (event) => { event.preventDefault();
      const nav = button.closest('.breakdance-menu');
      const open = button.getAttribute('aria-expanded') !== 'true';
      button.setAttribute('aria-expanded', String(open));
      nav?.classList.toggle('breakdance-menu--enabled', open);
      nav?.classList.toggle('breakdance-responsive-menu--open', open);
      nav?.querySelector('.breakdance-menu-list')?.classList.toggle('is-visible', open);
    });
  });
  document.querySelectorAll('form[data-s1-contact]').forEach(form => {
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (!form.reportValidity()) return;
      const data = new FormData(form);
      data.set('action', 's1_contact');
      data.set('nonce', form.dataset.s1Nonce);
      data.set('language', document.documentElement.lang.startsWith('sv') ? 'sv' : 'en');
      const button = form.querySelector('[type="submit"]');
      if (button) button.disabled = true;
      let message = form.querySelector('.s1-form-message');
      if (!message) { message = document.createElement('p'); message.className = 's1-form-message'; message.setAttribute('role', 'status'); form.append(message); }
      try {
        const response = await fetch(form.dataset.s1Endpoint, { method: 'POST', body: data, credentials: 'same-origin' });
        const result = await response.json();
        if (!response.ok || !result.success || !result.data?.saved) throw new Error('submit failed');
        message.textContent = result.data.mail_sent
          ? (document.documentElement.lang.startsWith('sv') ? 'Vi har tagit emot ditt meddelande. Vi återkommer inom 24 timmar!' : 'We have received your message. We will get back to you within 24 hours!')
          : (document.documentElement.lang.startsWith('sv') ? 'Din förfrågan har sparats, men testmejlet kunde inte skickas från den lokala miljön.' : 'Your request was saved, but the test email could not be sent from the local environment.');
        form.reset();
      } catch {
        message.textContent = document.documentElement.lang.startsWith('sv') ? 'Ett fel har inträffat. Vänligen försök igen.' : 'An error has occurred. Please try again.';
      } finally { if (button) button.disabled = false; }
    });
  });
  // College-rekrytering: reviews. A long text is cut with "Läs mer"; two or more reviews scroll sideways, with arrows on the desktop.
  document.querySelectorAll('.s1-reviews').forEach(section => {
    const grid = section.querySelector('.s1-reviews__grid');
    if (!grid) return;
    const cards = [...grid.querySelectorAll('.s1-review')];
    const nav = section.querySelector('.s1-carousel-nav');
    const arrows = nav ? [...nav.querySelectorAll('.s1-reviews__arrow')] : [];
    const row = !grid.classList.contains('s1-reviews__grid--1');
    const updateArrows = () => {
      if (!nav) return;
      const max = grid.scrollWidth - grid.clientWidth;
      nav.hidden = max < 2;
      arrows.forEach(arrow => { arrow.disabled = arrow.dataset.dir === '-1' ? grid.scrollLeft < 2 : grid.scrollLeft > max - 2; });
    };
    // Closed cards in the row share one height, so the names line up; an opened card grows on its own.
    const layout = () => {
      cards.forEach(card => {
        const more = card.querySelector('.s1-review__more');
        const quote = card.querySelector('blockquote');
        if (!more || !quote || card.classList.contains('is-open')) return;
        const clamped = quote.scrollHeight > quote.clientHeight + 2;
        card.classList.toggle('is-clamped', clamped);
        more.hidden = !clamped;
      });
      if (row) {
        cards.forEach(card => { card.style.minHeight = ''; });
        const height = Math.max(0, ...cards.filter(card => !card.classList.contains('is-open')).map(card => card.offsetHeight));
        cards.forEach(card => { card.style.minHeight = height + 'px'; });
      }
      updateArrows();
    };
    cards.forEach(card => {
      const more = card.querySelector('.s1-review__more');
      if (!more) return;
      const label = more.textContent;
      more.addEventListener('click', () => {
        const open = !card.classList.contains('is-open');
        card.classList.toggle('is-open', open);
        card.classList.toggle('is-clamped', !open);
        more.setAttribute('aria-expanded', String(open));
        more.textContent = open ? more.dataset.less : label;
        if (!open && card.getBoundingClientRect().top < 0) card.scrollIntoView({ block: 'start', behavior: 'smooth' });
      });
      // A click in a cut-off text opens it, a click in an opened one closes it again (not when the visitor is selecting text).
      card.querySelector('blockquote')?.addEventListener('click', () => {
        if (card.matches('.is-clamped, .is-open') && !String(window.getSelection?.() || '')) more.click();
      });
    });
    arrows.forEach(arrow => arrow.addEventListener('click', () => {
      const step = (cards[0]?.offsetWidth || grid.clientWidth) + parseFloat(getComputedStyle(grid).columnGap || '0');
      grid.scrollBy({ left: Number(arrow.dataset.dir) * step, behavior: 'smooth' });
    }));
    grid.addEventListener('scroll', updateArrows, { passive: true });
    window.addEventListener('resize', layout);
    window.addEventListener('load', layout);
    grid.querySelectorAll('img').forEach(img => { if (!img.complete) img.addEventListener('load', layout, { once: true }); });
    layout();
  });
  // Articles ("Senaste nytt"): the row of cards scrolls sideways, the arrows on its sides move it one card at a time.
  document.querySelectorAll('.s1-art-carousel').forEach(section => {
    const row = section.querySelector('.s1-art-row');
    const nav = section.querySelector('.s1-carousel-nav');
    if (!row || !nav) return;
    const arrows = [...nav.querySelectorAll('.s1-art-arrow')];
    const update = () => {
      const max = row.scrollWidth - row.clientWidth;
      nav.hidden = max < 2;
      arrows.forEach(arrow => { arrow.disabled = arrow.dataset.dir === '-1' ? row.scrollLeft < 4 : row.scrollLeft > max - 4; });
    };
    arrows.forEach(arrow => arrow.addEventListener('click', () => {
      const card = row.querySelector('.s1-art-card');
      const step = (card ? card.offsetWidth : row.clientWidth) + parseFloat(getComputedStyle(row).columnGap || '0');
      row.scrollBy({ left: Number(arrow.dataset.dir) * step, behavior: 'smooth' });
    }));
    row.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  });
  // Sideways rows (articles, reviews): a dot per card under the row, the cards in view are lit; a click on a dot scrolls to its card.
  document.querySelectorAll('.s1-carousel-stage').forEach(stage => {
    const row = stage.querySelector('.s1-art-row, .s1-reviews__grid');
    if (!row) return;
    const cards = [...row.children];
    if (cards.length < 2) return;
    const sv = document.documentElement.lang.startsWith('sv');
    const dots = document.createElement('div');
    dots.className = 's1-carousel-dots';
    dots.hidden = true;
    dots.setAttribute('role', 'group');
    dots.setAttribute('aria-label', sv ? 'Välj kort' : 'Choose a card');
    const buttons = cards.map((card, i) => {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.className = 's1-carousel-dot';
      dot.setAttribute('aria-label', (sv ? 'Kort ' : 'Card ') + (i + 1) + (sv ? ' av ' : ' of ') + cards.length);
      dot.addEventListener('click', () => {
        const max = row.scrollWidth - row.clientWidth;
        row.scrollTo({ left: Math.min(max, card.offsetLeft - cards[0].offsetLeft), behavior: 'smooth' });
      });
      dots.appendChild(dot);
      return dot;
    });
    stage.after(dots);
    const update = () => {
      dots.hidden = row.scrollWidth - row.clientWidth < 2;
      const box = row.getBoundingClientRect();
      cards.forEach((card, i) => {
        const r = card.getBoundingClientRect();
        const seen = Math.min(r.right, box.right) - Math.max(r.left, box.left);
        const active = seen > r.width * 0.6;
        buttons[i].classList.toggle('is-active', active);
        buttons[i].setAttribute('aria-current', active ? 'true' : 'false');
      });
    };
    row.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    window.addEventListener('load', update);
    update();
  });
  // Våra idrottare: filter on sport (buttons) and on year to the USA / signed (dropdown) together.
  const athleteFilter = document.querySelector('#s1a-filter');
  const athleteGrid = document.querySelector('#my-ajax-loop');
  if (athleteFilter && athleteGrid) {
    const sportButtons = athleteFilter.querySelectorAll('[data-s1a-sport]');
    const statusSelect = athleteFilter.querySelector('[data-s1a-status]');
    const empty = document.querySelector('.s1a-empty');
    let sport = '';
    const apply = () => {
      const status = statusSelect ? statusSelect.value : '';
      let shown = 0;
      athleteGrid.querySelectorAll('.athlete-card-wrapper').forEach(card => {
        const visible = (!sport || card.dataset.sport === sport) && (!status || card.dataset.status === status);
        card.hidden = !visible;
        if (visible) shown += 1;
      });
      if (empty) empty.hidden = shown > 0;
    };
    sportButtons.forEach(button => button.addEventListener('click', () => {
      sport = button.dataset.s1aSport || '';
      sportButtons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
      apply();
    }));
    statusSelect?.addEventListener('change', apply);
  }
});

// Breakdance sliders (Våra kompetenser, Våra idrottare, Om oss, College): the same arrows on the left and right side
// and the same dots (one per card, the cards in view lit) as the article and review rows. The page's own arrow
// buttons under the slider are hidden.
function s1SwiperControls(host, slider, id, swiperId) {
  const sv = document.documentElement.lang.startsWith('sv');
  const slides = [...host.querySelectorAll('.swiper-slide')];
  const n = slides.length;
  if (n < 2) return;
  const loop = Boolean(slider.params.loop);
  document.querySelectorAll('a[data-action*="slider"]').forEach(link => {
    let target = '';
    try { target = JSON.parse(link.dataset.action).sliderOptions?.elementId || ''; } catch { return; }
    if (target !== id && !(swiperId && target.endsWith('-' + swiperId))) return;
    const box = link.closest('.bde-icon')?.parentElement;
    if (box) box.style.display = 'none';
  });
  const icon = path => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + path + '</svg>';
  host.classList.add('s1-carousel-stage', 's1-carousel-stage--slider');
  const nav = document.createElement('div');
  nav.className = 's1-carousel-nav';
  nav.hidden = true;
  nav.innerHTML = '<button type="button" class="s1-carousel-arrow s1-carousel-arrow--prev" aria-label="' + (sv ? 'Föregående' : 'Previous') + '">' + icon('<path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/>') + '</button>'
    + '<button type="button" class="s1-carousel-arrow s1-carousel-arrow--next" aria-label="' + (sv ? 'Nästa' : 'Next') + '">' + icon('<path d="M5 12h14"/><path d="M12 5l7 7-7 7"/>') + '</button>';
  host.appendChild(nav);
  const [prev, next] = nav.querySelectorAll('button');
  prev.addEventListener('click', () => slider.slidePrev());
  next.addEventListener('click', () => slider.slideNext());
  const dots = document.createElement('div');
  dots.className = 's1-carousel-dots';
  dots.hidden = true;
  dots.setAttribute('role', 'group');
  dots.setAttribute('aria-label', sv ? 'Välj kort' : 'Choose a card');
  // On a light background (the white box around Våra kompetenser) the lit dots are dark.
  let el = host;
  while (el && getComputedStyle(el).backgroundColor.replace(/\s/g, '').match(/rgba\(.*,0\)|transparent/)) el = el.parentElement;
  const rgb = el ? getComputedStyle(el).backgroundColor.match(/\d+/g).map(Number) : [0, 0, 0];
  if ((rgb[0] * 299 + rgb[1] * 587 + rgb[2] * 114) / 1000 > 160) dots.classList.add('s1-carousel-dots--light');
  const perView = () => Math.max(1, Math.round(Number(slider.params.slidesPerView) || 1));
  const buttons = slides.map((slide, i) => {
    const dot = document.createElement('button');
    dot.type = 'button';
    dot.className = 's1-carousel-dot';
    dot.setAttribute('aria-label', (sv ? 'Kort ' : 'Card ') + (i + 1) + (sv ? ' av ' : ' of ') + n);
    dot.addEventListener('click', () => loop ? slider.slideToLoop(i) : slider.slideTo(Math.min(i, n - perView())));
    dots.appendChild(dot);
    return dot;
  });
  host.after(dots);
  const update = () => {
    const view = perView();
    const scrolls = n > view;
    nav.hidden = !scrolls;
    dots.hidden = !scrolls;
    const start = loop ? slider.realIndex : Math.min(slider.activeIndex, n - view);
    buttons.forEach((dot, i) => {
      const offset = loop ? (i - start + n) % n : i - start;
      const active = offset >= 0 && offset < view;
      dot.classList.toggle('is-active', active);
      dot.setAttribute('aria-current', active ? 'true' : 'false');
    });
    prev.disabled = !loop && slider.isBeginning;
    next.disabled = !loop && slider.isEnd;
  };
  slider.on('slideChange', update);
  slider.on('resize', update);
  slider.on('breakpoint', update);
  update();
}
