/**
 * contact-info-script.js
 * WhatsApp-style Contact Info & Edit Profile Panel — Vanilla JS
 * VTL CRM Chat System
 */

/* ── State ── */
let editMode    = false;
let contactId   = null;
let isSaving    = false;

/* ── Init on DOM ready ── */
document.addEventListener('DOMContentLoaded', () => {
  contactId = parseInt(document.getElementById('contact-panel').dataset.contactId || 0);

  applyTheme();
  loadMediaStrip();
  loadCommonGroups();
  setupAvatarUpload();
  bindHeaderEdit();
  bindEditForm();
  bindDangerActions();
});

/* ============================================================
   THEME
   ============================================================ */
function applyTheme() {
  const saved = localStorage.getItem('chat_theme') || 'dark';
  document.documentElement.setAttribute('data-theme', saved);
}

/* ============================================================
   TOAST
   ============================================================ */
let toastTimer = null;
function showToast(msg, duration = 2800) {
  const t = document.getElementById('toast');
  if (!t) return;
  t.textContent = msg;
  t.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => t.classList.remove('show'), duration);
}

/* ============================================================
   HEADER — Edit toggle
   ============================================================ */
function bindHeaderEdit() {
  const editBtn  = document.getElementById('btn-edit-header');
  const closeBtn = document.getElementById('btn-close-panel');

  if (editBtn)  editBtn.addEventListener('click',  toggleEditMode);
  if (closeBtn) closeBtn.addEventListener('click', closePanelOrBack);
}

function closePanelOrBack() {
  // If opened inside the CRM chat, try to close the sidebar
  if (window.opener) { window.close(); return; }
  // If it has a referrer, go back
  if (document.referrer) { history.back(); return; }
  // Fallback: redirect to chat
  window.location.href = 'index.php';
}

/* ============================================================
   EDIT MODE TOGGLE
   ============================================================ */
function toggleEditMode() {
  editMode = !editMode;
  const panel  = document.getElementById('contact-panel');
  const editBtn = document.getElementById('btn-edit-header');

  if (editMode) {
    panel.classList.add('edit-mode');
    if (editBtn) editBtn.innerHTML = '<i class="bi bi-x-lg"></i>';
    showViewElements(false);
    showEditElements(true);
  } else {
    panel.classList.remove('edit-mode');
    if (editBtn) editBtn.innerHTML = '<i class="bi bi-pencil"></i>';
    showViewElements(true);
    showEditElements(false);
  }
}

function showViewElements(show) {
  document.querySelectorAll('.view-only').forEach(el => {
    el.style.display = show ? '' : 'none';
  });
}

function showEditElements(show) {
  document.querySelectorAll('.edit-only').forEach(el => {
    el.style.display = show ? (el.tagName === 'DIV' ? 'flex' : '') : 'none';
  });
  // Restore input values from displayed text
  if (show) {
    const nameView = document.getElementById('contact-name-view');
    const nameInput = document.getElementById('edit-name-input');
    if (nameView && nameInput) nameInput.value = nameView.textContent.trim();

    const aboutView = document.getElementById('about-text-view');
    const aboutInput = document.getElementById('edit-about-input');
    if (aboutView && aboutInput) aboutInput.value = aboutView.textContent.trim();
  }
}

/* ============================================================
   SAVE / CANCEL
   ============================================================ */
function bindEditForm() {
  const saveBtn   = document.getElementById('btn-save-changes');
  const cancelBtn = document.getElementById('btn-cancel-edit');

  if (saveBtn)   saveBtn.addEventListener('click',   saveChanges);
  if (cancelBtn) cancelBtn.addEventListener('click', () => {
    editMode = true; // toggleEditMode will flip it
    toggleEditMode();
  });
}

async function saveChanges() {
  if (isSaving) return;
  isSaving = true;

  const saveBtn = document.getElementById('btn-save-changes');
  if (saveBtn) { saveBtn.textContent = 'Saving…'; saveBtn.disabled = true; }

  const name  = document.getElementById('edit-name-input')?.value.trim()  || '';
  const about = document.getElementById('edit-about-input')?.value.trim() || '';

  if (name.length < 2) {
    showToast('⚠️ Name must be at least 2 characters');
    resetSaveBtn();
    return;
  }

  try {
    const fd = new FormData();
    fd.append('action',     'save_all');
    fd.append('contact_id', contactId);
    fd.append('name',       name);
    fd.append('about',      about);

    const res  = await fetch('update-contact.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (data.success) {
      // Update view elements
      const nameView = document.getElementById('contact-name-view');
      const aboutView = document.getElementById('about-text-view');
      if (nameView)  nameView.textContent  = name;
      if (aboutView) aboutView.textContent = about || 'Hey there! I am using CRM';

      showToast('✅ Profile updated successfully');
      editMode = true;
      toggleEditMode(); // exit edit mode
    } else {
      showToast('❌ ' + (data.error || 'Save failed'));
    }
  } catch (err) {
    showToast('❌ Network error. Please try again.');
  }

  resetSaveBtn();
}

function resetSaveBtn() {
  isSaving = false;
  const btn = document.getElementById('btn-save-changes');
  if (btn) { btn.textContent = 'Save'; btn.disabled = false; }
}

/* ============================================================
   AVATAR UPLOAD
   ============================================================ */
function setupAvatarUpload() {
  const overlay   = document.getElementById('avatar-edit-overlay');
  const fileInput = document.getElementById('avatar-file-input');

  if (overlay && fileInput) {
    overlay.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', handleAvatarUpload);
  }
}

async function handleAvatarUpload(e) {
  const file = e.target.files[0];
  if (!file) return;

  const allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
  if (!allowed.includes(file.type)) {
    showToast('⚠️ Only JPG, PNG, GIF, WEBP allowed');
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    showToast('⚠️ File too large. Max 5MB');
    return;
  }

  // Show local preview instantly
  const reader = new FileReader();
  reader.onload = ev => {
    const img = document.getElementById('avatar-display');
    if (img) {
      img.style.backgroundImage = `url('${ev.target.result}')`;
      img.style.backgroundSize  = 'cover';
      img.style.backgroundPosition = 'center';
      img.innerHTML = '';
    }
  };
  reader.readAsDataURL(file);

  // Upload to server
  try {
    showToast('⏳ Uploading photo…');
    const fd = new FormData();
    fd.append('action',     'avatar');
    fd.append('contact_id', contactId);
    fd.append('avatar',     file);

    const res  = await fetch('update-contact.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (data.success) {
      showToast('✅ Photo updated');
    } else {
      showToast('❌ ' + (data.error || 'Upload failed'));
    }
  } catch (err) {
    showToast('❌ Upload failed. Check network.');
  }
  e.target.value = '';
}

/* ============================================================
   MEDIA STRIP — load from uploads/media/
   ============================================================ */
async function loadMediaStrip() {
  const strip = document.getElementById('media-strip');
  if (!strip) return;

  try {
    const res  = await fetch(`get-files.php?type=image&contact_id=${contactId}&limit=10`);
    const data = await res.json();

    const files = Array.isArray(data) ? data : (data.files || []);

    if (files.length === 0) {
      strip.innerHTML = '<span style="color:var(--text-secondary);font-size:.82rem;padding:8px 0">No media shared</span>';
      return;
    }

    strip.innerHTML = files.slice(0, 10).map(f => {
      const src = f.file || f.path || f.url || '';
      return `<img class="media-thumb" src="${esc(src)}" alt="media"
                   loading="lazy"
                   onclick="openLightbox('${esc(src)}')"
                   onerror="this.parentNode.removeChild(this)">`;
    }).join('');

    // Update count
    const cnt = document.getElementById('media-count-num');
    if (cnt) cnt.textContent = files.length;

  } catch (_) {
    // Silently fail — show placeholder
    strip.innerHTML = Array(4).fill(`
      <div class="media-placeholder"><i class="bi bi-image"></i></div>
    `).join('');
  }
}

/* ============================================================
   COMMON GROUPS
   ============================================================ */
async function loadCommonGroups() {
  const container = document.getElementById('common-groups-list');
  if (!container || !contactId) return;

  try {
    const res  = await fetch(`get-common-groups.php?contact_id=${contactId}`);
    const data = await res.json();
    const groups = Array.isArray(data) ? data : (data.groups || []);

    if (groups.length === 0) {
      container.innerHTML = `<div style="padding:10px 20px;font-size:.82rem;color:var(--text-secondary)">No groups in common</div>`;
      return;
    }

    container.innerHTML = groups.map((g, i) => {
      const cls   = 'av-' + (parseInt(g.id || i) % 8);
      const char  = esc((g.name || 'G').charAt(0).toUpperCase());
      const count = g.member_count ? `${g.member_count} members` : '';
      return `
        <div class="group-item">
          <div class="group-avatar ${cls}" style="${g.avatar ? `background-image:url('${esc(g.avatar)}');background-size:cover` : ''}">${g.avatar ? '' : char}</div>
          <div>
            <div class="group-name">${esc(g.name || 'Group')}</div>
            <div class="group-meta">${esc(count)}</div>
          </div>
        </div>`;
    }).join('');

    // Update header count
    const countEl = document.getElementById('groups-in-common-count');
    if (countEl) countEl.textContent = groups.length + ' in common';

  } catch (_) {
    if (container) container.innerHTML = `<div style="padding:10px 20px;font-size:.82rem;color:var(--text-secondary)">Could not load groups</div>`;
  }
}

/* ============================================================
   LIGHTBOX
   ============================================================ */
function openLightbox(src) {
  const overlay = document.getElementById('media-lightbox');
  const img     = document.getElementById('lightbox-image');
  if (!overlay || !img) return;
  img.src = src;
  overlay.classList.add('show');
}
function closeLightbox() {
  const overlay = document.getElementById('media-lightbox');
  if (overlay) overlay.classList.remove('show');
}

/* ============================================================
   DANGER ACTIONS
   ============================================================ */
function bindDangerActions() {
  const actions = {
    'btn-add-favourite': () => handleFavourite(),
    'btn-clear-chat':    () => handleClearChat(),
    'btn-block':         () => handleBlock(),
    'btn-report':        () => handleReport(),
    'btn-delete-chat':   () => handleDeleteChat(),
  };
  Object.entries(actions).forEach(([id, fn]) => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('click', fn);
  });
}

function handleFavourite() {
  const favs = JSON.parse(localStorage.getItem('vtl_favourite_chats') || '[]');
  const idx  = favs.indexOf(String(contactId));
  if (idx === -1) {
    favs.push(String(contactId));
    localStorage.setItem('vtl_favourite_chats', JSON.stringify(favs));
    showToast('⭐ Added to favourites');
    const lbl = document.querySelector('#btn-add-favourite span');
    if (lbl) lbl.textContent = 'Remove from favourites';
  } else {
    favs.splice(idx, 1);
    localStorage.setItem('vtl_favourite_chats', JSON.stringify(favs));
    showToast('Removed from favourites');
    const lbl = document.querySelector('#btn-add-favourite span');
    if (lbl) lbl.textContent = 'Add to favourites';
  }
}

function handleClearChat() {
  Swal.fire({
    title: 'Clear Chat?',
    text: 'Clear all messages with this contact? This cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Yes, Clear'
  }).then((result) => {
    if (result.isConfirmed) {
      fetch('clear-chat.php', {
        method: 'POST',
        body: new URLSearchParams({ contact_id: contactId })
      })
      .then(r => r.json())
      .then(d => {
        if (d.success) {
          Swal.fire('Cleared!', 'Chat messages have been removed.', 'success');
        } else {
          Swal.fire('Error', d.error || 'Failed to clear chat', 'error');
        }
      })
      .catch(() => Swal.fire('Error', 'Network error', 'error'));
    }
  });
}

function handleBlock() {
  const name = document.getElementById('contact-name-view')?.textContent || 'this contact';
  Swal.fire({
    title: 'Block Contact?',
    text: `Block ${name}? They won't be able to send you messages.`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Yes, Block'
  }).then((result) => {
    if (result.isConfirmed) {
      Swal.fire('Blocked!', 'Contact has been blocked.', 'success');
    }
  });
}

function handleReport() {
  Swal.fire({
    title: 'Report Contact?',
    text: 'Report this contact to admin?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#4361ee',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Yes, Report'
  }).then((result) => {
    if (result.isConfirmed) {
      Swal.fire('Reported!', 'Contact has been reported to administration.', 'success');
    }
  });
}

function handleDeleteChat() {
  Swal.fire({
    title: 'Delete Chat?',
    text: 'Delete this chat permanently? All messages will be lost.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Yes, Delete'
  }).then((result) => {
    if (result.isConfirmed) {
      Swal.fire({
        title: 'Deleted!',
        text: 'Chat has been deleted.',
        icon: 'success',
        timer: 1200,
        showConfirmButton: false
      });
      setTimeout(() => { window.location.href = 'index.php'; }, 1200);
    }
  });
}

/* ============================================================
   NOTIFICATION TOGGLE
   ============================================================ */
function toggleNotification(checked) {
  showToast(checked ? '🔔 Notifications enabled' : '🔕 Notifications muted');
}

/* ============================================================
   DISAPPEARING MESSAGES
   ============================================================ */
function setDisappearing(val) {
  const labels = { off: 'Disappearing messages off', '24h': '⏱ 24-hour disappearing on', '7d': '⏱ 7-day disappearing on', '90d': '⏱ 90-day disappearing on' };
  showToast(labels[val] || 'Updated');
}

/* ============================================================
   UTIL — XSS-safe escape
   ============================================================ */
function esc(str) {
  if (str == null) return '';
  return String(str)
    .replace(/&/g,'&amp;')
    .replace(/</g,'&lt;')
    .replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;')
    .replace(/'/g,'&#39;');
}
