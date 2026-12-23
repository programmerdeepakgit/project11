document.addEventListener('DOMContentLoaded', () => {
  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }

  // Scroll to top button
  const scrollBtn = document.getElementById('prxScrollTop');
  if (scrollBtn) {
    window.addEventListener('scroll', () => {
      scrollBtn.style.display = window.scrollY > 320 ? 'flex' : 'none';
    });
    scrollBtn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // Newsletter AJAX Form
  const newsForm = document.getElementById('prxNewsletterForm');
  if (newsForm) {
    newsForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const msgEl = document.getElementById('prxNewsletterMsg');
      const formData = new FormData(newsForm);
      try {
        const res = await fetch(newsForm.action, { method: 'POST', body: formData });
        const data = await res.json();
        msgEl.className = 'small mt-2 ' + (data.ok ? 'text-info' : 'text-warning');
        msgEl.textContent = data.message || (data.ok ? 'Subscribed!' : 'Subscription failed.');
        if (data.ok) newsForm.reset();
      } catch {
        msgEl.className = 'small mt-2 text-warning';
        msgEl.textContent = 'Could not process subscription right now.';
      }
    });
  }

  // Gallery Lightbox with keyboard & swipe support
  const lbModal = document.getElementById('prxLightboxModal');
  if (lbModal) {
    const items = Array.from(document.querySelectorAll('.prx-gallery-item'));
    let currentIdx = 0;
    const imgEl = document.getElementById('prxLightboxImg');
    const capEl = document.getElementById('prxLightboxCaption');

    function showImage(idx) {
      if (!items.length) return;
      currentIdx = (idx + items.length) % items.length;
      const item = items[currentIdx];
      imgEl.src = item.dataset.src;
      capEl.textContent = item.dataset.caption || '';
    }

    items.forEach((el, idx) => {
      el.addEventListener('click', () => {
        showImage(idx);
        const modal = bootstrap.Modal.getOrCreateInstance(lbModal);
        modal.show();
      });
    });

    document.getElementById('prxLbPrev')?.addEventListener('click', () => showImage(currentIdx - 1));
    document.getElementById('prxLbNext')?.addEventListener('click', () => showImage(currentIdx + 1));

    let touchStartX = 0;
    lbModal.addEventListener('touchstart', (e) => { touchStartX = e.changedTouches[0].screenX; });
    lbModal.addEventListener('touchend', (e) => {
      const diff = e.changedTouches[0].screenX - touchStartX;
      if (Math.abs(diff) > 40) showImage(diff > 0 ? currentIdx - 1 : currentIdx + 1);
    });
  }
});
