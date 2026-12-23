document.addEventListener('DOMContentLoaded', () => {
  if (typeof lucide !== 'undefined') lucide.createIcons();

  const bellBadge = document.getElementById('prxNotifCount');
  const bellList = document.getElementById('prxNotifList');
  const toastContainer = document.getElementById('prxToastContainer');
  const pollUrl = window.PRX_POLL_URL;
  const pollMs = (window.PRX_POLL_SECONDS || 20) * 1000;
  let lastSeenId = parseInt(sessionStorage.getItem('prx_last_notif_id') || '0', 10);

  function showToast(title, msg) {
    if (!toastContainer) return;
    const el = document.createElement('div');
    el.className = 'toast show bg-white border shadow-sm mb-2';
    el.innerHTML = `
      <div class="toast-header bg-primary text-white">
        <strong class="me-auto small">${title}</strong>
        <button type="button" class="btn-close btn-close-white" onclick="this.closest('.toast').remove()"></button>
      </div>
      <div class="toast-body small">${msg}</div>
    `;
    toastContainer.appendChild(el);
    setTimeout(() => el.remove(), 6500);
  }

  async function pollNotifications() {
    if (!pollUrl) return;
    try {
      const res = await fetch(pollUrl);
      const data = await res.json();
      if (!data.ok) return;
      if (bellBadge) {
        bellBadge.textContent = data.count;
        bellBadge.style.display = data.count > 0 ? 'inline-block' : 'none';
      }
      if (bellList) {
        bellList.innerHTML = data.items.length
          ? data.items.map(n => `<a class="dropdown-item small py-2 border-bottom text-wrap" href="${n.link_url || '#'}"><div class="fw-semibold">${n.title}</div><div class="text-muted">${n.message}</div></a>`).join('')
          : '<div class="p-3 small text-muted text-center">No unread notifications</div>';
      }
      if (data.items.length) {
        const newestId = parseInt(data.items[0].id, 10);
        if (lastSeenId > 0 && newestId > lastSeenId) {
          showToast(data.items[0].title, data.items[0].message);
        }
        lastSeenId = Math.max(lastSeenId, newestId);
        sessionStorage.setItem('prx_last_notif_id', String(lastSeenId));
      }
    } catch {}
  }

  if (pollUrl) {
    pollNotifications();
    setInterval(pollNotifications, pollMs);
  }
});
