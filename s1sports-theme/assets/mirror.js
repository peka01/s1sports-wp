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
    const pagination = wrapper.querySelector('.swiper-pagination');
    const slider = new Swiper(container, {
      slidesPerView: aboutSlider ? 1 : advanced ? 2 : 1,
      spaceBetween: gap,
      breakpoints: {
        480: { slidesPerView: advanced ? 2 : 1, spaceBetween: gap },
        768: { slidesPerView: desktop, spaceBetween: gap }
      },
      pagination: pagination ? { el: pagination, clickable: true } : undefined,
      loop: advanced,
      rewind: !advanced,
      keyboard: { enabled: true }
    });
    const host = wrapper.parentElement;
    const id = [...host.classList].find(name => /^bde-(?:advancedslider|post-loop)-\d+-\d+$/.test(name));
    if (id) sliders.set(id, slider);
    if (wrapper.dataset.swiperId) sliders.set(wrapper.dataset.swiperId, slider);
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
      const list = nav?.querySelector('.breakdance-menu-list');
      list?.classList.toggle('is-visible', open);
      // The flash bar on the start page pushes the header down, so the phone menu (fixed at 95px in mirror.css) opens below the header instead.
      const header = button.closest('header');
      if (list && header && document.querySelector('.s1-flash-bar')) {
        const top = Math.max(0, Math.round(header.getBoundingClientRect().bottom));
        list.style.setProperty('top', open ? top + 'px' : '', open ? 'important' : '');
        list.style.setProperty('max-height', open ? 'calc(100dvh - ' + top + 'px)' : '', open ? 'important' : '');
      }
    });
  });
  // Start page flash as a popup or a corner card (inc/flash.php): open after a short pause, and once closed, not again in this browser.
  const flashSeen = key => { try { return localStorage.getItem('s1-flash-' + key) === '1'; } catch (e) { return false; } };
  const flashClose = (box, key) => { try { localStorage.setItem('s1-flash-' + key, '1'); } catch (e) {} };
  document.querySelectorAll('[data-s1-flash]').forEach(box => {
    const key = box.dataset.s1Flash;
    const preview = box.dataset.s1FlashPreview === '1';
    if (!preview && flashSeen(key)) return;
    const isDialog = box.tagName === 'DIALOG';
    const close = () => {
      flashClose(box, key);
      if (isDialog) { if (box.open) box.close(); } else { box.hidden = true; box.classList.remove('is-open'); }
    };
    box.querySelectorAll('[data-s1-flash-close]').forEach(button => button.addEventListener('click', close));
    box.querySelectorAll('.s1-card__button').forEach(link => link.addEventListener('click', () => flashClose(box, key)));
    if (isDialog) {
      box.addEventListener('cancel', () => flashClose(box, key));
      box.addEventListener('click', event => { if (event.target === box) close(); });
    }
    setTimeout(() => {
      if (isDialog) {
        if (typeof box.showModal !== 'function') return;
        box.showModal();
      } else {
        box.hidden = false;
        box.classList.add('is-open');
      }
    }, isDialog ? 1200 : 1800);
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
