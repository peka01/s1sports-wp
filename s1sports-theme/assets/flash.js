// The "flash" card in the corner (inc/flash.php): slides in after a short pause; once closed, not again in this browser until its heading or link changes.
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-s1-flash]').forEach(box => {
    const store = 's1-flash-' + box.dataset.s1Flash;
    const remember = () => { try { localStorage.setItem(store, '1'); } catch (e) {} };
    let seen = false;
    try { seen = localStorage.getItem(store) === '1'; } catch (e) {}
    if (seen && box.dataset.s1FlashPreview !== '1') return;
    box.querySelector('[data-s1-flash-close]')?.addEventListener('click', () => { remember(); box.hidden = true; box.classList.remove('is-open'); });
    box.querySelector('.s1-card__button')?.addEventListener('click', remember);
    setTimeout(() => { box.hidden = false; box.classList.add('is-open'); }, 1800);
  });
});
