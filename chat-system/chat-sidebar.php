<!-- ===== SIDEBAR ===== -->
<div id="sidebar">
  <!-- Header -->
  <div class="sidebar-header">
    <div style="display:flex;align-items:center;gap:10px">
      <?php
      // Resolve avatar URL — path is relative to chat-system/ folder
      $my_avatar_url = '';
      if (!empty($my_avatar)) {
          if (strpos($my_avatar, 'http') === 0) {
              $my_avatar_url = $my_avatar; // absolute URL
          } elseif (strpos($my_avatar, 'uploads/') === 0) {
              if (file_exists(__DIR__ . '/' . $my_avatar)) {
                  $my_avatar_url = $my_avatar;
              } elseif (file_exists(__DIR__ . '/../' . $my_avatar)) {
                  $my_avatar_url = '../' . $my_avatar;
              } else {
                  $my_avatar_url = '../' . $my_avatar;
              }
          } else {
              $my_avatar_url = '../' . $my_avatar;
          }
      }
      ?>
      <div class="my-avatar av-<?php echo $sender_id % 8; ?>" id="my-avatar-btn" title="My Profile"
        onclick="openUserProfileSidebar()" style="position:relative; overflow:hidden; cursor:pointer; flex-shrink:0;">
        <?php if (!empty($my_avatar_url)): ?>
            <img src="<?php echo htmlspecialchars($my_avatar_url); ?>" alt="Profile" style="width:100%; height:100%; object-fit:cover; border-radius:50%; display:block;">
        <?php else: ?>
            <?php echo strtoupper(substr($my_username, 0, 1)); ?>
        <?php endif; ?>
        <div class="status-dot <?php echo $my_status; ?>" id="my-status-dot" style="position:absolute; bottom:0; right:0; z-index:2;"></div>
      </div>
      <span class="sidebar-title" style="font-weight:700; font-size:1.15rem; color:var(--text-primary);">VTL Chat</span>
    </div>
    <div class="sidebar-actions" style="position:relative; display:flex; align-items:center; gap:2px;">
      <button class="icon-action" onclick="openNewChatPrompt()" title="New Chat" id="new-chat-btn"><i
          class="bi bi-chat-left-text"></i></button>
      <button class="icon-action" onclick="openUserProfileSidebar()" title="My Profile"><i
          class="bi bi-info-circle"></i></button>
      <button class="icon-action" onclick="toggleTheme()" title="Toggle Theme" id="theme-btn"><i
          class="bi bi-moon-stars"></i></button>
      <button class="icon-action" onclick="toggleMainSidebarMenu(event)" title="Menu"><i
          class="bi bi-three-dots-vertical"></i></button>
      <button class="icon-action" onclick="openManagerPanel()" title="Chat Analysis Dashboard"><i
          class="bi bi-graph-up"></i></button>
      <a href="../dashboard.php" class="back-btn-circle" title="Back to CRM Dashboard" style="display:flex; align-items:center; justify-content:center; width:28px; height:28px; border-radius:50%; background:#475569; color:#fff; text-decoration:none; transition:transform 0.2s, background 0.2s; font-size:0.85rem; margin-left:4px;" onmouseover="this.style.transform='scale(1.08)'; this.style.background='#334155'" onmouseout="this.style.transform='scale(1)'; this.style.background='#475569'">
        <i class="bi bi-arrow-left"></i>
      </a>

      <!-- Main Sidebar Menu Dropdown -->
      <div id="main-sidebar-menu" class="vtl-context-menu" style="width:200px; right:0; top:45px; left:auto;">
        <div class="menu-item" onclick="handleMainMenu('dashboard')"><i class="bi bi-speedometer2"></i> Back to Dashboard</div>
        <div class="menu-divider"></div>
        <div class="menu-item" onclick="handleMainMenu('group')"><i class="bi bi-people-fill"></i> New group</div>
        <div class="menu-item" onclick="handleMainMenu('archived')"><i class="bi bi-archive-fill"></i> Archived</div>
        <div class="menu-item" onclick="handleMainMenu('starred')"><i class="bi bi-star-fill"></i> Starred messages
        </div>
        <div class="menu-item" onclick="handleMainMenu('select')"><i class="bi bi-check2-square"></i> Select chats</div>
        <div class="menu-item" onclick="handleMainMenu('mark_read')"><i class="bi bi-check-all"></i> Mark all read</div>
      </div>
    </div>
  </div>

  <!-- Status Popup -->
  <div id="status-popup">
    <?php
    $statuses = [
      'online' => ['4caf50', 'Available'],
      'away' => ['ff9800', 'Away'],
      'in_meeting' => ['9c27b0', 'In a Meeting'],
      'busy' => ['f44336', 'Busy'],
      'offline' => ['8696a0', 'Offline'],
    ];
    foreach ($statuses as $key => $val): ?>
      <div class="status-opt" onclick="setMyStatus('<?php echo $key; ?>')">
        <div class="dot" style="background:#<?php echo $val[0]; ?>"></div>
        <span><?php echo $val[1]; ?></span>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Search -->
  <div class="search-wrap">
    <div class="search-box">
      <i class="bi bi-search"></i>
      <input type="text" id="search-input" placeholder="Search or start new chat...">
    </div>
  </div>

  <!-- Filter Pills -->
  <div class="filter-pills">
    <button class="pill active" id="pill-all" onclick="setFilter('all')">All</button>
    <button class="pill" id="pill-unread" onclick="setFilter('unread')">Unread <span id="unread-pill-count"
        class="pill-count" style="display:none"></span></button>
    <button class="pill" id="pill-favourites" onclick="setFilter('favourites')">Favourites</button>
    <button class="pill" id="pill-groups" onclick="setFilter('groups')">Groups <span id="groups-pill-count"
        class="pill-count" style="display:none"></span></button>
    <button class="pill pill-add" onclick="showToast('Custom filters coming soon!','info')" title="Add filter"
      style="padding:4px 10px;font-size:1rem;"><i class="bi bi-plus-lg"></i></button>
  </div>

  <!-- Archived Banner -->
  <div id="archived-banner"
    style="display:none; padding:15px; border-bottom:1px solid var(--border); cursor:pointer; align-items:center; gap:15px; transition:background .2s;"
    onclick="handleMainMenu('archived')">
    <i class="bi bi-archive" style="font-size:1.2rem; color:var(--accent);"></i>
    <span style="font-weight:500; font-size:1.05rem; color:var(--text-primary)">Archived</span>
    <span id="archived-count" style="margin-left:auto; color:var(--accent); font-size:0.9rem; font-weight:600;"></span>
  </div>

  <!-- Users List -->
  <div id="users-list">
    <?php foreach ($other_users as $u):
      $uidx = $u['id'] % 8;
      $is_priority = (isset($u['is_pinned']) && $u['is_pinned']);
      ?>
      <div class="user-item <?php echo $is_priority ? 'priority-chat' : ''; ?>" id="user-row-<?php echo $u['id']; ?>"
        data-uid="<?php echo $u['id']; ?>"
        data-name="<?php echo htmlspecialchars($u['display_name'] ?? $u['real_username'] ?? '', ENT_QUOTES); ?>"
        data-timestamp="<?php echo $u['last_msg_created_at'] ?? ''; ?>" data-status="offline"
        onclick="openChat(<?php echo $u['id']; ?>, this.dataset.name, this)">
        <input type="checkbox" class="chat-selector" data-uid="<?php echo $u['id']; ?>"
          style="display:none; margin-right:15px; width:20px; height:20px; cursor:pointer;"
          onclick="event.stopPropagation()">
        <?php
        // Resolve contact avatar URL
        $contact_avatar_url = '';
        if (!empty($u['avatar'])) {
            if (strpos($u['avatar'], 'http') === 0) {
                $contact_avatar_url = $u['avatar'];
            } elseif (strpos($u['avatar'], 'uploads/') === 0) {
                $contact_avatar_url = $u['avatar']; // relative to chat-system/
            } else {
                $contact_avatar_url = $u['avatar'];
            }
        }
        ?>
        <div class="avatar av-<?php echo $uidx; ?>"
          style="<?php echo !empty($contact_avatar_url) ? "background-image:url('" . htmlspecialchars($contact_avatar_url) . "');background-size:cover;background-position:center;font-size:0;color:transparent;" : ""; ?>">
          <?php echo strtoupper(substr(($u['display_name'] ?? $u['real_username'] ?? '?'), 0, 1)); ?>
          <div class="status-dot offline" id="sdot-<?php echo $u['id']; ?>"
            style="position:absolute;bottom:1px;right:1px;width:10px;height:10px;border-radius:50%;border:2px solid var(--bg-sidebar);background:#8696a0;<?php echo !empty($contact_avatar_url) ? 'color:#fff;font-size:10px;' : ''; ?>">
          </div>
        </div>
        <div class="info" style="width:calc(100% - 55px);">
          <div class="name-row">
            <div style="display:flex; flex-direction:column; min-width:0; flex:1;">
              <?php if ($is_priority): ?>
                <span class="priority-label"><i class="bi bi-star-fill"></i> TOP PRIORITY</span>
              <?php endif; ?>
              <span class="uname"
                style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; padding-right:10px;"><?php echo htmlspecialchars($u['display_name'] ?? $u['real_username'] ?? ''); ?></span>
            </div>
            <span class="utime" id="utime-<?php echo $u['id']; ?>" style="flex-shrink:0;">
              <?php
              if (!empty($u['last_msg_created_at'])) {
                $time = strtotime($u['last_msg_created_at']);
                echo (date('Y-m-d', $time) == date('Y-m-d')) ? date('h:i A', $time) : date('d/m/Y', $time);
              }
              ?>
            </span>
          </div>
          <div class="preview-row">
            <?php
            $prevText = 'No messages yet';
            if (!empty($u['last_message']) || !empty($u['last_msg_file'])) {
              $prevText = htmlspecialchars($u['last_message'] ?: '');
              if (!empty($u['last_msg_file'])) {
                if (preg_match('/\\.(jpg|jpeg|png|gif|webp)$/i', $u['last_msg_file']) || (isset($u['last_msg_type']) && $u['last_msg_type'] == 'image')) {
                  $prevText = '📷 Photo';
                } elseif (preg_match('/\\.(mp4|webm|ogg)$/i', $u['last_msg_file'])) {
                  $prevText = '🎥 Video';
                } else {
                  $prevText = '📎 File';
                }
              } elseif (!empty($u['last_msg_type']) && $u['last_msg_type'] == 'location') {
                $prevText = '📍 Location';
              } elseif (!empty($u['last_msg_type']) && $u['last_msg_type'] == 'voice') {
                $prevText = '🎤 Voice message';
              }

              if (isset($u['last_msg_sender_id']) && $u['last_msg_sender_id'] == $sender_id && $u['last_message'] !== 'Group created') {
                $prevText = 'You: ' . $prevText;
              }
            }
            ?>
            <span class="uprev" id="uprev-<?php echo $u['id']; ?>"
              style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; padding-right:10px;"><?php echo $prevText; ?></span>
            <div class="chat-item-actions" style="display:flex; align-items:center; gap:5px; flex-shrink:0;">
              <i class="bi bi-pin-angle-fill pin-badge" id="upin-<?php echo $u['id']; ?>"
                style="display:<?php echo (isset($u['is_pinned']) && $u['is_pinned']) ? 'inline-block' : 'none'; ?>; color:var(--text-secondary); font-size:1.1rem;"></i>
              <i class="bi bi-bell-slash-fill mute-badge" id="umute-<?php echo $u['id']; ?>"
                style="display:<?php echo (isset($u['is_muted']) && $u['is_muted']) ? 'inline-block' : 'none'; ?>; color:var(--text-secondary); font-size:1rem;"></i>
              <span class="unread-count" id="ubadge-<?php echo $u['id']; ?>"
                style="<?php echo (isset($u['unread_count']) && $u['unread_count'] > 0) ? 'display:inline-flex;' : 'display:none;'; ?>"><?php echo $u['unread_count'] ?? 0; ?></span>
              <i class="bi bi-chevron-down sidebar-chat-chevron"
                onclick="openSidebarChatContext(event, <?php echo $u['id']; ?>, false)"></i>
            </div>
          </div>

          <div style="font-size:.72rem;color:var(--text-secondary);margin-top:1px" id="usub-<?php echo $u['id']; ?>">
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div><!-- /users-list -->

  <!-- Sidebar Selection Toolbar -->
  <!-- New Group Sliding Pane -->
  <div id="new-group-pane" class="sliding-pane left">
    <div class="pane-header clean-style">
      <i class="bi bi-x-lg" style="cursor:pointer;" onclick="closeNewGroupModal()"></i>
      <h3 id="pane-title">Add group members</h3>
    </div>

    <div class="pane-body">
      <!-- Step 1: Select Participants -->
      <div id="step-participants" class="step-content active">
        <div class="search-wrap" style="padding:10px 16px; background:#fff; position:sticky; top:0; z-index:5;">
          <div class="search-box-wa">
            <input type="text" placeholder="Search name or number" oninput="filterGroupContacts(this.value)">
          </div>
        </div>

        <div id="group-contacts-list" style="overflow-y:auto; flex:1;">
          <!-- populated via JS -->
        </div>
        <button class="floating-next" onclick="showGroupInfoStep()"><i class="bi bi-arrow-right"></i></button>
      </div>

      <!-- Step 2: Group Info -->
      <div id="step-info" class="step-content" style="padding:20px; text-align:center;">
        <div class="group-avatar-upload" onclick="alert('Icon upload modal logic to be added')">
          <i class="bi bi-camera-fill"></i>
        </div>
        <div style="margin-top:40px; border-bottom:2px solid var(--accent); padding-bottom:5px;">
          <input type="text" id="group-name-input" placeholder="Group Subject"
            style="width:100%; border:none; background:transparent; font-size:1.1rem; color:var(--text-primary); outline:none;">
        </div>
        <div style="font-size:.8rem; color:var(--text-secondary); text-align:left; margin-top:8px">Provide a group
          subject and optional group icon</div>

        <button class="floating-next" onclick="finalizeGroupCreation()" style="background:#00a884"><i
            class="bi bi-check2"></i></button>
      </div>
    </div>
  </div>

</div><!-- /sidebar -->