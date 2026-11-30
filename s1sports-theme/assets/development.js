// Development Golf / Tennis pages: event filter and event details dialog.
document.addEventListener('DOMContentLoaded', () => {
  const events = document.querySelector('.s1d-events');
  if (events) {
    const buttons = events.querySelectorAll('[data-s1d-filter]');
    const cards = events.querySelectorAll('[data-s1d-status]');
    const empty = events.querySelector('.s1d-empty[data-empty-upcoming]');
    const apply = (value) => {
      let shown = 0;
      buttons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.s1dFilter === value)));
      cards.forEach((card) => {
        const visible = value === 'all' || card.dataset.s1dStatus === value;
        card.hidden = !visible;
        if (visible) shown += 1;
      });
      if (empty) {
        empty.textContent = value === 'past' ? empty.dataset.emptyPast : empty.dataset.emptyUpcoming;
        empty.hidden = shown > 0;
      }
    };
    buttons.forEach((button) => button.addEventListener('click', () => apply(button.dataset.s1dFilter)));
    apply(events.dataset.s1dDefault || 'upcoming');
  }

  // Photo slideshow inside an event dialog. Started on first open, when the dialog has a size.
  const startGallery = (root) => {
    if (root.dataset.s1dReady || typeof window.Swiper !== 'function') return;
    root.dataset.s1dReady = '1';
    const sv = document.documentElement.lang.startsWith('sv');
    const mainEl = root.querySelector('.s1d-gallery__main');
    const thumbsEl = root.querySelector('.s1d-gallery__thumbs');
    const count = root.querySelector('.s1d-gallery__count');
    const total = mainEl.querySelectorAll('.swiper-slide').length;
    if (total < 2) return;
    const thumbs = thumbsEl ? new window.Swiper(thumbsEl, { slidesPerView: 'auto', spaceBetween: 8, watchSlidesProgress: true, slideToClickedSlide: true }) : null;
    new window.Swiper(mainEl, {
      spaceBetween: 12,
      keyboard: { enabled: true, onlyInViewport: true },
      navigation: { prevEl: root.querySelector('.s1d-gallery__prev'), nextEl: root.querySelector('.s1d-gallery__next') },
      thumbs: thumbs ? { swiper: thumbs } : undefined,
      a11y: {
        prevSlideMessage: sv ? 'Föregående bild' : 'Previous photo',
        nextSlideMessage: sv ? 'Nästa bild' : 'Next photo',
        slideLabelMessage: sv ? 'Bild {{index}} av {{slidesLength}}' : 'Photo {{index}} of {{slidesLength}}'
      },
      on: {
        slideChange(swiper) { if (count) count.textContent = (swiper.activeIndex + 1) + ' / ' + total; }
      }
    });
  };

  let opener = null;
  // Keep the page behind still while a window is open. iPhone Safari ignores overflow:hidden on the page,
  // so the body is pinned in place and the scroll position restored on close.
  let lockedAt = 0;
  const lock = () => {
    lockedAt = window.scrollY;
    document.documentElement.classList.add('s1d-lock');
    Object.assign(document.body.style, { position: 'fixed', top: -lockedAt + 'px', left: '0', right: '0', width: '100%' });
  };
  const unlock = () => {
    document.documentElement.classList.remove('s1d-lock');
    ['position', 'top', 'left', 'right', 'width'].forEach((prop) => document.body.style.removeProperty(prop));
    window.scrollTo({ top: lockedAt, behavior: 'instant' });
  };
  const openDialog = (dialog, trigger) => {
    if (!dialog || typeof dialog.showModal !== 'function' || dialog.open) return;
    opener = trigger || null;
    lock();
    dialog.showModal();
    const panel = dialog.querySelector('.s1d-modal__panel');
    if (panel) panel.scrollTop = 0;
    dialog.querySelectorAll('[data-s1d-gallery]').forEach(startGallery);
  };
  document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-s1d-open]');
    if (!trigger) return;
    openDialog(document.getElementById(trigger.dataset.s1dOpen), trigger);
  });
  // A link to the page with #s1d-event-<id> (for example from the flash card) opens that event's window directly.
  const openFromHash = () => {
    if (!/^#s1d-event-\d+$/.test(location.hash)) return;
    const dialog = document.getElementById(location.hash.slice(1));
    if (!dialog || dialog.tagName !== 'DIALOG') return;
    const row = document.querySelector('[data-s1d-open="' + dialog.id + '"]');
    // A previous event is hidden under "Kommande": show all so the row is there behind the window.
    if (row?.closest('[data-s1d-status]')?.hidden && events) events.querySelector('[data-s1d-filter="all"]')?.click();
    row?.closest('[data-s1d-status]')?.scrollIntoView({ block: 'center' });
    // Drop the #… so the browser does not scroll to it again, and a reload does not reopen the window.
    history.replaceState(null, '', location.pathname + location.search);
    openDialog(dialog, row);
  };
  openFromHash();
  window.addEventListener('hashchange', openFromHash);
  document.querySelectorAll('dialog.s1d-modal').forEach((dialog) => {
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => {
      unlock();
      if (opener) opener.focus({ preventScroll: true });
      opener = null;
    });
  });
});
