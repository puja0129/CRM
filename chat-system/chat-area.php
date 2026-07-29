<!-- ===== MAIN CONTENT AREA — VTL Chat System ===== -->
<div id="main-chat-area">

<!-- Empty State -->
<div id="empty-state">
  <div class="empty-icon" style="font-size: 5rem; opacity: 0.15; margin-bottom: 24px;">💬</div>
  <h2 style="font-size: 2rem; font-weight: 300; color: #41525d; margin-bottom: 12px;">VTL Internal Chat</h2>
  <p style="font-size: 14px; color: #667781; max-width: 450px; line-height: 1.6;">Select a team member to start messaging.</p>
</div>

<!-- ===== CHAT WINDOW ===== -->
<div id="chat-window">

  <!-- Chat Header -->
  <div id="chat-header">
    <div style="display:flex;align-items:center;gap:12px">
      <button class="icon-action mobile-menu-btn" style="display:none" onclick="closeChatMobile()" title="Back">
        <i class="bi bi-arrow-left"></i>
      </button>
      <div class="chat-user-info" style="display:flex;align-items:center;gap:10px;cursor:pointer" onclick="openInfoSidebar()">
        <div class="chat-avatar" id="chat-header-avatar" style="background:#8696a0">?</div>
        <div class="details">
          <div class="chat-name" id="chat-header-name">Select a contact</div>
          <div class="chat-sub"  id="chat-header-status">Select a chat to start</div>
        </div>
      </div>
    </div>
    <div class="chat-header-actions">
      <button class="icon-action" onclick="toggleMessageSearch()" title="Search in Chat"><i class="bi bi-search"></i></button>
      <button class="icon-action" onclick="openInfoSidebar()" title="Contact Info & Media"><i class="bi bi-info-circle"></i></button>
      <button class="icon-action" onclick="handleChatAction('menu')" title="More actions"><i class="bi bi-three-dots-vertical"></i></button>
    </div>

  </div>
  
  <!-- Message Search Bar (Hidden by default) -->
  <div id="msg-search-bar" style="display:none; padding:10px 15px; background:var(--bg-header); border-bottom:1px solid var(--border); align-items:center; gap:10px;">
    <i class="bi bi-search" style="color:var(--text-secondary)"></i>
    <input type="text" id="msg-search-input" placeholder="Search messages..." style="flex:1; background:transparent; border:none; color:var(--text-primary); outline:none; font-size:.9rem;" onkeyup="handleMessageSearch(event)">
    <button class="icon-action" onclick="toggleMessageSearch()" title="Close search"><i class="bi bi-x-lg"></i></button>
  </div>

  <!-- Pinned Message Banner -->
  <div id="pinned-message-banner" style="display:none; padding:10px 15px; background:var(--bg-header); border-bottom:1px solid var(--border); border-left:4px solid var(--wa-green); cursor:pointer;" onclick="jumpToPinnedMessage()">
    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
      <div style="flex:1; overflow:hidden;">
        <span style="font-size:0.8rem; font-weight:600; color:var(--text-primary); display:block; margin-bottom:3px;">Pinned Message</span>
        <span id="pinned-message-text" style="font-size:0.85rem; color:var(--text-secondary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; display:block;"></span>
      </div>
      <button class="icon-action" style="padding:0; margin-left:10px;" onclick="event.stopPropagation(); unpinMessage();" title="Unpin"><i class="bi bi-x"></i></button>
    </div>
  </div>

  <!-- ===== SEARCH MESSAGES PANEL (WhatsApp style) ===== -->
  <div id="search-msg-panel">
    <div id="search-msg-header">
      <button class="icon-action" onclick="closeSearchMsgPanel()" title="Close search">
        <i class="bi bi-x-lg"></i>
      </button>
      <span style="font-size:1rem;font-weight:500;color:var(--text-primary)">Search messages</span>
      <div style="position:relative; margin-left:auto; display:flex; align-items:center; gap:5px;">
        <button id="clear-search-date-btn" class="icon-action" title="Clear date" onclick="document.getElementById('search-msg-date-picker').value=''; searchMessagesInChat(); this.style.display='none';" style="display:none; color:var(--danger); font-size:.9rem;">
          <i class="bi bi-calendar-x"></i>
        </button>
        <button class="icon-action" title="Search by date" onclick="document.getElementById('search-msg-date-picker').showPicker()">
          <i class="bi bi-calendar-event"></i>
        </button>
        <input type="date" id="search-msg-date-picker" style="position:absolute;visibility:hidden;width:0;height:0;" onchange="searchMessagesInChat(); document.getElementById('clear-search-date-btn').style.display='inline-block';">
      </div>
    </div>
    <div id="search-msg-input-wrap">
      <div class="search-box" style="margin:0;flex:1">
        <i class="bi bi-search"></i>
        <input type="search" id="search-msg-input" placeholder="Search..." oninput="searchMessagesInChat()">
      </div>
    </div>
    <div id="search-msg-results">
      <div style="padding:60px 20px;text-align:center;color:var(--text-secondary);font-size:.85rem">
        <i class="bi bi-chat-square-text" style="font-size:2.5rem;display:block;margin-bottom:12px;opacity:.4"></i>
        Search for messages with <strong id="search-msg-contact-name">this contact</strong>.
      </div>
    </div>
  </div>

  <!-- Private Mode Banner -->
  <div id="private-banner">
    <i class="bi bi-shield-lock-fill"></i>
    <span>Incognito Mode Active — Messages will self-destruct after viewing.</span>
  </div>

  <!-- Chat Body -->
  <div id="chat-body">
    <!-- Messages loaded via JS -->
  </div>

  <!-- Typing Indicator -->
  <div id="typing-bar">
    <span id="typing-text">typing</span>
    <div class="typing-dots"><span></span><span></span><span></span></div>
  </div>

  <!-- Reply Bar -->
  <div id="reply-bar" style="display:none; align-items:center; justify-content:space-between; background:var(--wa-gray-light); padding:10px 16px; border-left:4px solid var(--wa-green);">
    <div class="reply-bar-inner">
      <div class="reply-bar-name" id="reply-to-name" style="font-weight:bold; color:var(--wa-green);"></div>
      <div class="reply-bar-txt"  id="reply-to-text" style="color:var(--wa-text-secondary); font-size:0.9rem; margin-top:4px;"></div>
    </div>
    <button class="icon-action" onclick="cancelReply()"><i class="bi bi-x-lg"></i></button>
  </div>

  <!-- Mention Suggestions -->
  <div id="mention-suggestions"></div>

  <!-- Input Area -->
  <div id="input-area">
    <button class="input-btn" onclick="toggleEmojiPicker()" id="emoji-btn"><i class="bi bi-emoji-smile"></i></button>
    <button class="input-btn" onclick="document.getElementById('file-input').click()"><i class="bi bi-plus-lg"></i></button>
    
    <div class="text-input-wrap">
      <textarea id="msg-input" placeholder="Type a message..." rows="1"></textarea>
    </div>

    <div class="ephem-toggle" id="view-once-btn" onclick="toggleViewOnceMode()" title="Send as View Once (disappears after opening)" style="cursor:pointer; padding:8px; color:#54656f;">
      <i class="bi bi-1-circle"></i>
    </div>
    <div class="ephem-toggle" id="ephem-btn" onclick="toggleEphemeral()" title="Ephemeral Messages (24h timer)" style="cursor:pointer; padding:8px; color:#54656f;">
      <i class="bi bi-stopwatch"></i>
    </div>

    <button class="input-btn" id="voice-btn" onmousedown="startVoice()" onmouseup="stopVoice()" title="Hold to record voice"><i class="bi bi-mic-fill"></i></button>
    <div id="rec-timer" style="display:none;"><div id="rec-dot" style="background:red; width:10px; height:10px; border-radius:50%; margin-right:5px; animation:typeBlink 1s infinite;"></div> <span id="rec-time">0:00</span></div>
    
    <button class="send-btn" id="send-btn" onclick="sendMessage()"><i class="bi bi-send-fill"></i></button>
  </div>

</div><!-- /chat-window -->

<!-- File Gallery Panel -->
<div id="file-gallery">
  <div class="panel-header">
    <h3>Contact Info</h3>
    <button class="icon-action" style="color:#fff" onclick="toggleFileGallery()"><i class="bi bi-x-lg"></i></button>
  </div>
  <div id="gallery-tabs">
    <div class="g-tab active" data-tab="image"   onclick="setGalleryTab('image')">Media</div>
    <div class="g-tab"        data-tab="file"    onclick="setGalleryTab('file')">Docs</div>
    <div class="g-tab"        data-tab="starred" onclick="setGalleryTab('starred')">Starred</div>
  </div>
  <div id="gallery-body">
    <!-- Gallery items loaded via JS -->
  </div>
</div>

<!-- Info Sidebar -->
<div id="info-sidebar">
  <div class="panel-header" style="justify-content: space-between; padding: 0 15px;">
    <button class="icon-action" style="color:#fff" onclick="closeInfoSidebar()"><i class="bi bi-x-lg"></i></button>
    <h3 style="margin:0; font-size: 1.1rem; flex:1; text-align:center;" id="sidebar-main-title">Contact info</h3>
    <button id="header-edit-btn" class="icon-action" style="color:#fff" onclick="startEditContactName()"><i class="bi bi-pencil"></i></button>
  </div>

  <div id="info-scroll-container" class="scroll-view">
    <!-- 1. Vibrant Header -->
    <div class="vibrant-profile-header" style="padding-top:20px;">
      <div id="info-avatar-container" class="profile-avatar-large">
        <div id="info-avatar">?</div>
      </div>
      
      <div style="text-align:center; margin-top:15px;">
        <h3 id="info-name" style="font-size:1.4rem; font-weight:600; margin:0; color:var(--text-primary)"></h3>
        <!-- Inline Edit for Name -->
        <div id="contact-name-edit-wrap" style="display:none; align-items:center; gap:10px; justify-content:center; margin-top:12px; width:100%; padding:0 20px;">
          <input id="contact-name-input" type="text" maxlength="60" placeholder="Contact name"
                 style="flex:1; max-width:320px; background:transparent; border:none; border-bottom:2px solid var(--wa-green); color:var(--text-primary); font-size:1.05rem; outline:none; padding-bottom:6px;">
          <button class="icon-action" onclick="saveContactName()" title="Save" style="color:var(--wa-green)"><i class="bi bi-check2"></i></button>
          <button class="icon-action" onclick="cancelEditContactName()" title="Cancel" style="color:var(--danger)"><i class="bi bi-x-lg"></i></button>
        </div>
        <div id="info-mobile" style="font-size:1.05rem; color:var(--text-secondary); margin-top:5px; font-weight:400;"></div>
      </div>

      <!-- Action Buttons -->
      <div style="display:flex; justify-content:center; gap:15px; width:100%; margin-top:25px;">
        <div class="info-quick-btn" onclick="toggleMessageSearch()">
          <i class="bi bi-search"></i>
          <span>Search</span>
        </div>
      </div>
    </div>

    <!-- 2. About Section -->
    <div id="info-about-section" class="info-card">
      <div style="color:var(--text-secondary); font-size:.85rem; margin-bottom:8px;">About</div>
      <div id="info-status" style="color:var(--text-primary); font-size:1rem; line-height:1.4;">Available</div>
    </div>

    <!-- 3. Media Card -->
    <div class="info-card" onclick="toggleFileGallery()" style="cursor:pointer">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
        <span style="font-size:.85rem; color:var(--text-secondary);">Media, links and docs</span>
        <div style="display:flex; align-items:center; gap:5px; color:var(--text-secondary); font-size:.85rem;">
            <span id="media-count">0</span> <i class="bi bi-chevron-right"></i>
        </div>
      </div>
      <div id="info-media-grid" class="info-media-preview" style="display:flex; overflow-x:auto; gap:8px; padding-bottom:5px;"></div>
    </div>

    <!-- 4. Settings List -->
    <div class="info-card" style="padding:0;">
        <div class="info-row" onclick="closeInfoSidebar(); toggleFileGallery(); setGalleryTab('starred')">
            <i class="bi bi-star-fill" style="color:#ffbc38"></i>
            <div class="label">Starred messages</div>
            <i class="bi bi-chevron-right" style="font-size:.8rem; opacity:.5"></i>
        </div>
        <div class="info-row" onclick="openNotificationToneSelector()">
            <i class="bi bi-bell-fill" style="color:var(--wa-green)"></i>
            <div class="label">Notifications</div>
            <i class="bi bi-chevron-right" style="font-size:.8rem; opacity:.5"></i>
    </div>

    <!-- 5. Group Info -->
    <div id="info-common-groups-section" class="info-card" style="padding:15px 0;">
        <div style="padding:0 20px 10px; font-size:.85rem; color:var(--text-secondary);">
            Groups in common
        </div>
        <div id="common-groups-list">
            <!-- Mock Group for demo -->
            <div class="participant-item" style="padding: 10px 20px; display:flex; align-items:center; gap:12px;">
                <div class="avatar av-1" style="width:40px; height:40px; border-radius:50%; background:var(--wa-green); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:600;">V</div>
                <div style="flex:1">
                    <div style="font-size:.95rem; color:var(--text-primary); font-weight:500;">VTL CRM Team</div>
                    <div style="font-size:.8rem; color:var(--text-secondary);">Sales, Marketing, Admin</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 6. Bottom Actions -->
    <div class="info-card" style="padding:0;">
        <div class="info-row" onclick="execSidebarChatAction('favourite')">
            <i class="bi bi-heart-fill" style="color:#EE5873;"></i>
            <div class="label">Add to favourites</div>
        </div>
        <div class="info-row" style="color:#ef697a;" onclick="execSidebarChatAction('clear')">
            <i class="bi bi-trash" style="color:#ef697a"></i>
            <div class="label">Clear chat</div>
        </div>
    </div>
  </div>
</div>
</div>


  <!-- Screenshot Alert Bar -->
  <div id="ss-alert-bar">
    <i class="bi bi-camera-fill"></i>
    <span id="ss-alert-text">Screenshot detected!</span>
  </div>

  <!-- Selection Toolbar -->
  <div id="selection-toolbar">
    <button class="icon-action" style="color:#fff" onclick="closeSelectionMode()"><i class="bi bi-x-lg"></i></button>
    <span id="selection-count">0 selected</span>
    <div style="margin-left:auto; display:flex; gap:8px;">
      <button class="icon-action" style="color:#fff" onclick="forwardSelected()" title="Forward"><i class="bi bi-share-fill"></i></button>
    </div>
  </div>
</div> <!-- /main-chat-area -->
