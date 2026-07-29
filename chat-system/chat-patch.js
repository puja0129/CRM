/**
 * VTL CRM Chat — Emergency Patch v2
 * Runs after index.php scripts. Patches missing globals,
 * rebinds click handlers, and wraps openChat with null-safety.
 */
(function () {

  // ── Utility: safely get element ────────────────────────────────
  function $id(id) { return document.getElementById(id); }
  function show(el, d) { if (el) el.style.display = d || 'flex'; }
  function hide(el) { if (el) el.style.display = 'none'; }

  // ── Wait for DOM ────────────────────────────────────────────────
  function ready(fn) {
    if (document.readyState !== 'loading') fn();
    else document.addEventListener('DOMContentLoaded', fn);
  }

  // ── Restore any accidentally removed functions ──────────────────
  // unpinMessage — called from pinned banner close button
  if (typeof window.unpinMessage === 'undefined') {
    window.unpinMessage = async function () {
      var receiver = (typeof currentReceiver !== 'undefined') ? currentReceiver : null;
      var isGrp    = (typeof currentIsGroup  !== 'undefined') ? currentIsGroup  : false;
      if (!receiver) return;
      try {
        var r = await fetch('pin-message.php', {
          method: 'POST',
          body: new URLSearchParams({ action: 'unpin', contact_id: receiver, is_group: isGrp ? 1 : 0 })
        });
        var res = await r.json();
        if (res.success) {
          var banner = $id('pinned-message-banner');
          if (banner) banner.style.display = 'none';
          if (typeof showToast === 'function') showToast('📌 Message unpinned');
        }
      } catch (e) { console.warn('[Patch] unpinMessage error', e); }
    };
    console.log('[Patch] Restored: unpinMessage');
  }

  // jumpToPinnedMessage
  if (typeof window.jumpToPinnedMessage === 'undefined') {
    window.jumpToPinnedMessage = function () {
      var banner = $id('pinned-message-banner');
      if (banner && banner.dataset.pinnedId && typeof window.jumpToMessage === 'function') {
        window.jumpToMessage(banner.dataset.pinnedId);
      }
    };
    console.log('[Patch] Restored: jumpToPinnedMessage');
  }

  // jumpToMessage
  if (typeof window.jumpToMessage === 'undefined') {
    window.jumpToMessage = function (msgId) {
      var el = $id('msgwrap-' + msgId) || document.querySelector('[data-id="' + msgId + '"]');
      if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.style.transition = 'background 0.4s';
        el.style.background = 'rgba(0,168,132,0.18)';
        setTimeout(function () { el.style.background = ''; }, 2500);
      }
    };
    console.log('[Patch] Restored: jumpToMessage');
  }

  // saveMutes
  if (typeof window.saveMutes === 'undefined') {
    window.saveMutes = function () {
      if (typeof mutedChats !== 'undefined') {
        localStorage.setItem('vtl_muted_chats', JSON.stringify([...mutedChats]));
      }
    };
    console.log('[Patch] Restored: saveMutes');
  }

  // confirmClearChat
  if (typeof window.confirmClearChat === 'undefined') {
    window.confirmClearChat = function () {
      var uid = (typeof currentSidebarContextUid !== 'undefined' && currentSidebarContextUid)
              || (typeof currentReceiver !== 'undefined' ? currentReceiver : null);
      if (!uid) return;
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          title: 'Clear chat?',
          text: 'All messages will be permanently deleted.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#ef697a',
          confirmButtonText: 'Clear chat'
        }).then(async function (result) {
          if (result.isConfirmed) {
            var isGroup = (typeof currentSidebarContextIsGroup !== 'undefined' && currentSidebarContextIsGroup) ? 1 : 0;
            await fetch('clear-chat.php', { method: 'POST', body: new URLSearchParams({ contact_id: uid, is_group: isGroup }) });
            if (typeof loadChat  === 'function') loadChat(true);
            if (typeof loadSidebar === 'function') loadSidebar();
            if (typeof showToast === 'function') showToast('🗑 Chat cleared');
          }
        });
      }
    };
    console.log('[Patch] Restored: confirmClearChat');
  }

  // openSelectionMode / closeSelectionMode stubs
  if (typeof window.openSelectionMode === 'undefined') {
    window.openSelectionMode = function () {
      var t = $id('selection-toolbar'); if (t) t.style.display = 'flex';
      if (typeof isSelectionMode !== 'undefined') window.isSelectionMode = true;
    };
  }
  if (typeof window.closeSelectionMode === 'undefined') {
    window.closeSelectionMode = function () {
      var t = $id('selection-toolbar'); if (t) t.style.display = 'none';
      if (typeof isSelectionMode !== 'undefined') window.isSelectionMode = false;
      document.querySelectorAll('.msg-select-check').forEach(function (cb) { cb.checked = false; });
    };
  }
  if (typeof window.updateSelectionCount === 'undefined') {
    window.updateSelectionCount = function () {
      var cnt = document.querySelectorAll('.msg-select-check:checked').length;
      var el = $id('selection-count'); if (el) el.textContent = cnt + ' selected';
    };
  }

  // hideMentionSuggestions
  if (typeof window.hideMentionSuggestions === 'undefined') {
    window.hideMentionSuggestions = function () {
      var box = $id('mention-suggestions'); if (box) box.style.display = 'none';
    };
  }

  // ── Patch openChat with null-safety wrapper ─────────────────────
  ready(function () {
    setTimeout(function () {

      var originalOpenChat = window.openChat;

      if (typeof originalOpenChat !== 'function') {
        console.error('[Patch] CRITICAL: window.openChat is not a function! Chat system cannot open chats.');
        return;
      }

      // Wrap with null-safety and error catching
      window.openChat = async function (uid, name, el, isGroup) {
        isGroup = !!isGroup;
        console.log('[Patch] openChat called — uid:', uid, 'name:', name, 'isGroup:', isGroup);

        // Ensure required DOM elements exist before original openChat runs
        var emptyState = $id('empty-state');
        var chatWindow = $id('chat-window');
        var chatBody   = $id('chat-body');
        var msgInput   = $id('msg-input');
        var replyBar   = $id('reply-bar');
        var fileGallery = $id('file-gallery');

        if (!chatWindow) {
          console.error('[Patch] #chat-window not found in DOM!');
          return;
        }

        try {
          await originalOpenChat(uid, name, el, isGroup);
          console.log('[Patch] openChat completed successfully');
        } catch (err) {
          console.error('[Patch] openChat threw an error:', err);
          // Fallback: manually do the minimum to open the chat
          try {
            if (emptyState) emptyState.style.display = 'none';
            if (chatWindow) chatWindow.style.display = 'flex';
            if (chatBody)   chatBody.innerHTML = '<div style="padding:20px;color:var(--text-secondary);text-align:center">Loading messages…</div>';

            var headerName   = $id('chat-header-name');
            var headerStatus = $id('chat-header-status');
            if (headerName)   headerName.textContent = name || 'Chat';
            if (headerStatus) headerStatus.textContent = isGroup ? 'Group' : '';
            if (msgInput) msgInput.focus();

            // Try to load chat via fetch directly as fallback
            var me = (typeof ME !== 'undefined') ? ME : 0;
            var url = 'get-enhanced.php?user1=' + me + '&user2=' + uid + '&is_group=' + (isGroup ? 1 : 0);
            fetch(url).then(function (r) { return r.json(); }).then(function (data) {
              if (!Array.isArray(data)) return;
              if (typeof window.MessageFactory !== 'undefined' && chatBody) {
                var html = '';
                data.forEach(function (msg) {
                  html += window.MessageFactory.render(msg, me, isGroup);
                });
                chatBody.innerHTML = html;
                chatBody.scrollTop = chatBody.scrollHeight;
              }
            }).catch(function (e) { console.error('[Patch] Fallback fetch failed', e); });
          } catch (fallbackErr) {
            console.error('[Patch] Fallback also failed:', fallbackErr);
          }
        }
      };

      console.log('[Patch] openChat wrapped with null-safety ✓');

      // ── Rebind any unbound sidebar items ──────────────────────
      rebindChatItemClicks();

      // ── Watch for new items (loadSidebar is async/polling) ────
      var list = $id('users-list');
      if (list) {
        var obs = new MutationObserver(function () { rebindChatItemClicks(); });
        obs.observe(list, { childList: true });
        console.log('[Patch] MutationObserver watching #users-list ✓');
      }

    }, 300); // 300ms — gives main script time to set window.openChat
  });

  // ── Rebind click handlers on all .user-item elements ───────────
  function rebindChatItemClicks() {
    var items = document.querySelectorAll('#users-list .user-item');
    if (!items.length) return;

    items.forEach(function (item) {
      if (item._patchBound) return; // already handled
      item._patchBound = true;

      var uid     = item.dataset.uid;
      var name    = item.dataset.name    || 'User';
      var isGroup = item.dataset.isGroup === '1' || item.dataset.isGroup === 'true';

      if (!uid) return;

      // Ensure onclick is set (it should already be, this is a safety net)
      var existingOnclick = item.onclick;
      if (!existingOnclick) {
        item.onclick = function (e) {
          if (e.target.closest('.sidebar-chat-chevron') || (e.target.type === 'checkbox')) return;
          if (typeof window.openChat === 'function') {
            window.openChat(uid, name, item, isGroup);
          }
        };
        console.log('[Patch] Bound click for uid:', uid);
      }
    });
  }

  // ── Global error catcher ────────────────────────────────────────
  window.addEventListener('error', function (e) {
    console.warn('[Patch] JS Error caught:', e.message, '@ line', e.lineno);
  });

  console.log('[Patch] chat-patch.js v2 loaded ✓');

})();
