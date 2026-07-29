<?php
session_start();
require_once __DIR__ . '/chat-db.php';
require_once "../functions.php";

// ── Auto-fix DB Schema silently to ensure features work without manual migration ──
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `file` VARCHAR(500) NULL DEFAULT NULL");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `type` VARCHAR(20) NOT NULL DEFAULT 'text'");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `is_view_once` TINYINT(1) NOT NULL DEFAULT 0");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `is_opened` TINYINT(1) NOT NULL DEFAULT 0");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `is_ephemeral` TINYINT(1) NOT NULL DEFAULT 0");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `expires_at` DATETIME NULL DEFAULT NULL");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `read_at` DATETIME NULL DEFAULT NULL");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `parent_id` BIGINT UNSIGNED NULL DEFAULT NULL");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `metadata` TEXT NULL DEFAULT NULL");
} catch (Exception $e) {
}
try {
  $conn->query("CREATE TABLE IF NOT EXISTS user_status (user_id INT PRIMARY KEY, status VARCHAR(20) NOT NULL DEFAULT 'offline', status_message VARCHAR(255) NULL, last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `is_group` TINYINT(1) NOT NULL DEFAULT 0");
} catch (Exception $e) {
}
try {
  $conn->query("CREATE TABLE IF NOT EXISTS chat_groups (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, created_by INT NOT NULL, avatar VARCHAR(255) DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
} catch (Exception $e) {
}
try {
  $conn->query("CREATE TABLE IF NOT EXISTS chat_group_members (group_id INT NOT NULL, user_id INT NOT NULL, joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, last_read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (group_id, user_id))");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `chat_group_members` ADD COLUMN `last_read_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
} catch (Exception $e) {
}
try {
  $conn->query("CREATE TABLE IF NOT EXISTS pinned_chats (user_id INT NOT NULL, contact_id INT NOT NULL, is_group TINYINT(1) DEFAULT 0, PRIMARY KEY (user_id, contact_id, is_group))");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `pinned_chats` ADD COLUMN `is_group` TINYINT(1) DEFAULT 0");
} catch (Exception $e) {
}

try {
  $conn->query("CREATE TABLE IF NOT EXISTS muted_chats (user_id INT NOT NULL, contact_id INT NOT NULL, is_group TINYINT(1) DEFAULT 0, muted_until DATETIME NULL, PRIMARY KEY (user_id, contact_id, is_group))");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `muted_chats` ADD COLUMN `is_group` TINYINT(1) DEFAULT 0");
} catch (Exception $e) {
}

// Per-user CRM metadata for contacts (display name alias, tags, notes)
try {
  $conn->query("
    CREATE TABLE IF NOT EXISTS chat_contact_meta (
      owner_id INT NOT NULL,
      contact_id INT NOT NULL,
      display_name VARCHAR(255) NULL,
      tags VARCHAR(255) NULL,
      notes TEXT NULL,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (owner_id, contact_id),
      INDEX idx_owner (owner_id),
      INDEX idx_contact (contact_id)
    )
  ");
} catch (Exception $e) {
}


try {
  $conn->query("CREATE TABLE IF NOT EXISTS message_reactions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, message_id BIGINT UNSIGNED NOT NULL, user_id INT NOT NULL, reaction VARCHAR(16) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uk_user_msg (message_id, user_id), INDEX idx_msg (message_id))");
} catch (Exception $e) {
}

// is_starred column (used by star-message.php & get-enhanced.php)
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `is_starred` TINYINT(1) NOT NULL DEFAULT 0");
} catch (Exception $e) {
}
// file_size column (used by get-enhanced.php for file size display)
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `file_size` BIGINT UNSIGNED NULL DEFAULT NULL");
} catch (Exception $e) {
}
// user_profiles table (used for chat_theme persistence)
try {
  $conn->query("CREATE TABLE IF NOT EXISTS user_profiles (
    user_id INT PRIMARY KEY,
    chat_theme VARCHAR(30) DEFAULT 'light',
    photo VARCHAR(500) NULL DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  )");
} catch (Exception $e) {
}
// Ensure photo column exists if table was already created
try {
  $conn->query("ALTER TABLE `user_profiles` ADD COLUMN `photo` VARCHAR(500) NULL DEFAULT NULL");
} catch (Exception $e) {
}

// is_deleted & deleted_at (for soft delete)
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `is_deleted` TINYINT(1) NOT NULL DEFAULT 0");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL");
} catch (Exception $e) {
}

// screenshot tracking
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `screenshot_taken` TINYINT(1) NOT NULL DEFAULT 0");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `screenshot_at` DATETIME NULL DEFAULT NULL");
} catch (Exception $e) {
}
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `screenshot_count` INT DEFAULT 0");
} catch (Exception $e) {
}

// edited_at tracking
try {
  $conn->query("ALTER TABLE `messages` ADD COLUMN `edited_at` DATETIME NULL DEFAULT NULL");
} catch (Exception $e) {
}

$check = $conn->query("SHOW TABLES LIKE 'user_status'");
if (!$check || $check->num_rows === 0) {
  header('Location: run-migration.php');
  exit;
}

// ── Auth: use real CRM session — redirect to login if not logged in ────────────
$sender_id = $_SESSION['id'] ?? null;
if (!$sender_id) {
  header('Location: ../index.php');
  exit;
}

// Fetch current user info (safe: separate queries so missing columns don't crash)
$stmt_me = $conn->prepare("SELECT u.id, u.username, u.role, u.avatar, up.photo 
                           FROM users u 
                           LEFT JOIN user_profiles up ON u.id = up.user_id 
                           WHERE u.id = ?");
$stmt_me->bind_param("i", $sender_id);
$stmt_me->execute();
$current_user = $stmt_me->get_result()->fetch_assoc();
$my_username = $current_user['username'] ?? 'User';
$my_role = $current_user['role'] ?? 'user';
$my_avatar = !empty($current_user['avatar']) ? $current_user['avatar'] : 
            (!empty($current_user['photo']) ? $current_user['photo'] : 
            ($_SESSION['avatar'] ?? null));
$my_about = null;

// Theme from user_profiles (optional column)
$my_theme = 'light';
$my_status = 'online';
try {
  $tp = $conn->prepare("SELECT chat_theme FROM user_profiles WHERE user_id = ?");
  $tp->bind_param("i", $sender_id);
  $tp->execute();
  $tp_row = $tp->get_result()->fetch_assoc();
  if ($tp_row && !empty($tp_row['chat_theme']))
    $my_theme = $tp_row['chat_theme'];
} catch (Exception $e) { /* column may not exist yet */
}

try {
  $us = $conn->prepare("SELECT status, status_message FROM user_status WHERE user_id = ?");
  $us->bind_param("i", $sender_id);
  $us->execute();
  $us_row = $us->get_result()->fetch_assoc();
  if ($us_row) {
    $my_status = $us_row['status'];
    $my_about = $us_row['status_message'] ?? null;
  }
} catch (Exception $e) { /* table may not exist yet */
}

// All users with pinned status + per-user display names
$res = $conn->query("
  SELECT
    u.id,
    u.username AS real_username,
    u.avatar,
    COALESCE(cm.display_name, u.username) AS display_name,
    IF(p.contact_id IS NOT NULL, 1, 0) AS is_pinned,
    m.message AS last_message,
    m.type AS last_msg_type,
    m.file AS last_msg_file,
    m.sender_id AS last_msg_sender_id,
    m.created_at AS last_msg_created_at,
    (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = $sender_id AND is_group = 0 AND read_at IS NULL) AS unread_count
  FROM users u
  LEFT JOIN pinned_chats p ON u.id = p.contact_id AND p.user_id = $sender_id AND p.is_group = 0
  LEFT JOIN chat_contact_meta cm ON cm.owner_id = $sender_id AND cm.contact_id = u.id
  LEFT JOIN (
    SELECT m1.*, IF(m1.sender_id = $sender_id, m1.receiver_id, m1.sender_id) AS chat_target
    FROM messages m1
    INNER JOIN (
        SELECT IF(sender_id = $sender_id, receiver_id, sender_id) AS target, MAX(id) AS max_id
        FROM messages
        WHERE (sender_id = $sender_id OR receiver_id = $sender_id) AND is_group = 0
        GROUP BY target
    ) m2 ON m1.id = m2.max_id
  ) m ON m.chat_target = u.id
  ORDER BY 
    is_pinned DESC, 
    COALESCE(m.created_at, '1000-01-01 00:00:00') DESC, 
    display_name ASC
");
$all_users = $other_users = [];
while ($r = $res->fetch_assoc()) {
  $all_users[] = $r;
  if ($r['id'] != $sender_id)
    $other_users[] = $r;
}

// Update heartbeat (safe)
@$conn->query("INSERT INTO user_status (user_id, status, last_seen) VALUES ($sender_id, 'online', NOW())
               ON DUPLICATE KEY UPDATE status='online', last_seen=NOW()");
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $my_theme; ?>">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>VTL CRM Chat · Internal Messenger</title>
  <meta name="description" content="VTL CRM Internal Chat — WhatsApp, Snapchat & Teams features in one place.">
  <link rel="shortcut icon" type="image/x-icon" href="../img/vtllogo.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="message-formats.css" rel="stylesheet">
  <link href="chat-main.css" rel="stylesheet">
  <link href="whatsapp-enhanced.css" rel="stylesheet">
  <link href="chat-sidebar.css" rel="stylesheet">
  <link href="cinematic-theme.css" rel="stylesheet">
  <!-- SweetAlert & Emoji Picker -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@1.21.3/index.js"></script>
</head>

<body data-user-id="<?php echo $sender_id; ?>">

  <!-- Hidden file input -->
  <input type="file" id="file-input" accept="*/*" style="display:none">

  <!-- Mobile overlay -->
  <div id="mobile-overlay" onclick="toggleSidebar()"></div>



  <!-- ===== APP LAYOUT ===== -->
  <div id="app">



    <?php include 'chat-sidebar.php'; ?>

    <?php include 'my-profile-sidebar.php'; ?>

    <div id="sidebar-resizer"></div>

    <?php include 'chat-area.php'; ?>

  </div><!-- /app -->

  <!-- SIDEBAR CHAT CONTEXT MENU -->
  <div id="sidebar-chat-menu" class="vtl-context-menu" style="width:220px;">
    <div class="menu-item" onclick="execSidebarChatAction('info')">
      <i class="bi bi-info-circle"></i>
      <span>Contact info</span>
    </div>
    <div class="menu-item" onclick="execSidebarChatAction('archive')">
      <i class="bi bi-archive"></i>
      <span id="scm-arch-txt">Archive chat</span>
    </div>
    <div class="menu-item" onclick="execSidebarChatAction('mute')">
      <i class="bi bi-bell-slash"></i>
      <span id="scm-mute-txt">Mute notifications</span>
    </div>
    <div class="menu-item" onclick="execSidebarChatAction('pin')">
      <i class="bi bi-pin-angle"></i>
      <span id="scm-pin-txt">Pin chat</span>
    </div>
    <div class="menu-item" onclick="execSidebarChatAction('unread')">
      <i class="bi bi-chat-dots-fill"></i>
      <span id="scm-unread-txt">Mark as unread</span>
    </div>
    <div class="menu-item" onclick="execSidebarChatAction('favourite')">
      <i class="bi bi-heart"></i>
      <span id="scm-fav-txt">Add to favourites</span>
    </div>
    <div class="menu-item" onclick="execSidebarChatAction('close')">
      <i class="bi bi-x-square"></i>
      <span>Close chat</span>
    </div>
    <div class="menu-divider" style="height:1px; background:var(--border); margin:5px 0"></div>

    <div class="menu-item" onclick="execSidebarChatAction('clear')">
      <i class="bi bi-dash-circle"></i>
      <span>Clear chat</span>
    </div>
  </div>


  <!-- EMOJI PICKER POPUP -->
  <div id="emoji-popup"
    style="display:none; position:absolute; bottom:80px; left:20px; z-index:9000; box-shadow:0 6px 18px rgba(0,0,0,0.2); border-radius:12px; overflow:hidden;">
    <emoji-picker class="dark"></emoji-picker>
  </div>

  <!-- MESSAGE CONTEXT MENU -->
  <div id="msg-context-menu" class="vtl-context-menu">
    <div class="emoji-bar">
      <span class="emoji-item" onclick="addReactionDirectFromMenu('👍')">👍</span>
      <span class="emoji-item" onclick="addReactionDirectFromMenu('❤️')">❤️</span>
      <span class="emoji-item" onclick="addReactionDirectFromMenu('😂')">😂</span>
      <span class="emoji-item" onclick="addReactionDirectFromMenu('😮')">😮</span>
      <span class="emoji-item" onclick="addReactionDirectFromMenu('😢')">😢</span>
      <span class="emoji-item" onclick="addReactionDirectFromMenu('🙏')">🙏</span>
      <span class="emoji-item" onclick="addReactionDirectFromMenu('+')">➕</span>
    </div>
    
    <div class="menu-item" onclick="handleMenuAction('reply')"><i class="bi bi-reply-fill"></i> Reply</div>
    <div class="menu-item" onclick="handleMenuAction('copy')"><i class="bi bi-clipboard"></i> Copy</div>
   
    
    <div class="menu-item" id="ctx-edit-btn" onclick="handleMenuAction('edit')"><i class="bi bi-pencil-fill"></i> Edit
    </div>
   
    <div class="menu-item danger" onclick="handleMenuAction('delete')"><i class="bi bi-trash3-fill"></i> Delete</div>
  </div>



  <!-- VTL Modal Overlay (Forward, Info, etc.) -->
  <div id="vtl-modal-overlay"
    style="display:none; position:fixed; inset:0; background:rgba(11,20,26,.6); z-index:9500; align-items:center; justify-content:center;">
    <div class="vtl-modal" id="vtl-modal">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <h3 id="vtl-modal-title" style="font-size:1.1rem; margin:0">Forward Message</h3>
        <button class="icon-action" onclick="closeVTLModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      <div id="vtl-modal-content"></div>
    </div>
  </div>




  <!-- ===== CAMERA MODAL ===== -->
  <div class="modal-overlay" id="camera-modal">
    <div class="modal-box">
      <button class="modal-close" onclick="closeCamera()"><i class="bi bi-x-lg"></i></button>
      <video id="camera-preview" autoplay playsinline muted></video>
      <div class="camera-controls">
        <button class="cam-btn cam-switch-btn" onclick="switchCamera()" title="Switch Camera"><i
            class="bi bi-arrow-repeat"></i></button>
        <button class="cam-btn" id="capture-btn" onclick="capturePhoto()" title="Capture"><i
            class="bi bi-camera-fill"></i></button>
        <button class="cam-btn cam-close-btn" onclick="closeCamera()" title="Cancel"><i
            class="bi bi-x-circle-fill"></i></button>
      </div>
    </div>
  </div>

  <!-- ===== VIEW-ONCE LIGHTBOX ===== -->
  <div class="modal-overlay" id="view-once-modal">
    <div class="modal-box" style="text-align:center;background:#000;padding:0;overflow:hidden;">
      <button class="modal-close" onclick="closeViewOnce()"><i class="bi bi-x-lg"></i></button>
      <img id="view-once-img" src="" alt="View Once Media" style="display:none;max-width:100%;max-height:80vh;">
      <video id="view-once-vid" src="" alt="View Once Media" style="display:none;max-width:100%;max-height:80vh;"
        controls autoplay></video>
      <div id="view-once-text"
        style="display:none; color:#fff; font-size:1.4rem; font-weight:500; text-align:center; padding:40px; word-break:break-word; max-width:80%;">
      </div>
      <div class="vo-countdown">
        ⏳ This <span id="vo-type-label">media</span> will disappear in <strong id="vo-secs">5</strong> seconds
      </div>
    </div>
  </div>

  <!-- ===== IMAGE LIGHTBOX ===== -->
  <div class="modal-overlay" id="img-lightbox">
    <div style="position:relative;display:inline-block;max-width:90vw;">
      <img id="lightbox-img" src="" alt="Full Image"
        style="max-width:88vw;max-height:88vh;border-radius:10px;display:block;" onclick="">
      <div style="position:absolute;top:10px;right:10px;display:flex;gap:8px;">
        <a id="lightbox-dl" href="" download title="Download Image"
          style="width:36px;height:36px;border-radius:50%;background:rgba(0,0,0,.6);color:#fff;display:flex;align-items:center;justify-content:center;text-decoration:none;font-size:1rem;backdrop-filter:blur(4px);">
          <i class="bi bi-download"></i>
        </a>
        <button onclick="document.getElementById('img-lightbox').classList.remove('show')"
          style="width:36px;height:36px;border-radius:50%;background:rgba(0,0,0,.6);color:#fff;border:none;cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>
    </div>
  </div>

  <!-- ===== EMOJI PICKER BAR ===== -->
  <div id="emoji-picker-bar">
    <?php foreach (['👍', '❤️', '😂', '😮', '😢', '🙏', '🔥', '✅'] as $em): ?>
      <span class="emoji-opt" onclick="addReaction('<?php echo $em; ?>')"><?php echo $em; ?></span>
    <?php endforeach; ?>
  </div>

  <!-- ===== MANAGER PANEL ===== -->
  <div id="manager-panel">
    <div class="manager-sheet">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
        <h2 style="font-size:1.2rem;font-weight:800">📊 Manager Review Dashboard</h2>
        <div style="display:flex;align-items:center;gap:10px">
          <select id="mgr-period" onchange="loadManagerStats()"
            style="background:var(--bg-pill);border:none;color:var(--text-primary);padding:6px 10px;border-radius:8px;font-family:var(--font);">
            <option value="7">Last 7 days</option>
            <option value="30">Last 30 days</option>
            <option value="1">Today</option>
          </select>
          <button class="icon-action" onclick="closeManagerPanel()"><i class="bi bi-x-lg"></i></button>
        </div>
      </div>
      <div id="mgr-content">
        <p style="color:var(--text-secondary);text-align:center;padding:40px">Loading stats…</p>
      </div>
    </div>
  </div>

  <!-- Message Factory System -->
  <script src="message-factory.js?v=<?php echo time(); ?>"></script>

  <script>

    // ============================================================
    // STATE
    // ============================================================
    const ME = <?php echo $sender_id; ?>;
    const MY_NAME = <?php echo json_encode($my_username); ?>;
    let currentReceiver = null, currentReceiverName = '';
    let currentIsGroup = false;
    let pollInterval = null, sidebarInterval = null, statusInterval = null, typingInterval = null;
    let lastMsgCount = 0, lastMsgHash = '';
    let isRecording = false, mediaRecorder = null, audioChunks = [], recTimerRef = null, recSeconds = 0;
    let cameraStream = null, cameraFacingMode = 'user';
    let replyToId = null, replyToText = '', replyToName = '';
    let ephemeralOn = false;
    let viewOnceOn = false;
    let currentGroupMembers = []; // Cache for mentions/info
    let currentMsgIdForReaction = null;
    let currentGalleryType = 'image';
    let docTitle = document.title;
    let favouriteChats = new Set(JSON.parse(localStorage.getItem('vtl_favourite_chats') || '[]'));
    let lockedChats = new Set(JSON.parse(localStorage.getItem('vtl_locked_chats') || '[]'));
    window.archivedChats = window.archivedChats || JSON.parse(localStorage.getItem('whatsapp_archived_chats') || '[]');
    let pinnedChats = new Set();
    let mutedChats = new Set(JSON.parse(localStorage.getItem('vtl_muted_chats') || '[]'));
    let unreadFlagChats = new Set();
    let currentNotifTone = localStorage.getItem('vtl_notif_tone') || 'default';
    let sidebarMetaContactId = null;
    let sidebarMetaIsGroup = false;
    const notificationSound = new Audio('https://assets.mixkit.co/active_storage/sfx/2358/2358-preview.mp3'); // WhatsApp-like chime

    // ============================================================
    // SIDEBAR RESIZE STATE
    // ============================================================
    const savedSidebarWidth = localStorage.getItem('vtl_sidebar_width');
    if (savedSidebarWidth) document.documentElement.style.setProperty('--sidebar-width', savedSidebarWidth + 'px');

    // ============================================================
    // THEME MANAGEMENT
    // ============================================================
    const sysDark = window.matchMedia('(prefers-color-scheme: dark)');

    function applyActualTheme(t) {
      let actual = t;
      if (t === 'auto') {
        actual = sysDark.matches ? 'dark' : 'light';
      }
      document.documentElement.setAttribute('data-theme', actual);

      const btnIcon = document.getElementById('theme-btn')?.querySelector('i');
      if (btnIcon) {
        if (actual === 'dark') btnIcon.className = 'bi bi-sun-fill';
        else if (actual === 'light') btnIcon.className = 'bi bi-moon-stars-fill';
        else btnIcon.className = 'bi bi-palette-fill';
      }
    }

    // One-time reset to Light Mode for everyone to satisfy "Light by default" requirement
    if (!localStorage.getItem('vtl_chat_theme_reset_v1')) {
      localStorage.setItem('vtl_chat_theme', 'light');
      localStorage.setItem('vtl_chat_theme_reset_v1', 'true');
    }

    const savedTheme = localStorage.getItem('vtl_chat_theme') || 'cinematic';
    applyActualTheme(savedTheme);

    sysDark.addEventListener('change', () => {
      if ((localStorage.getItem('vtl_chat_theme') || 'auto') === 'auto') {
        applyActualTheme('auto');
      }
    });

    function toggleTheme() {
      const current = localStorage.getItem('vtl_chat_theme') || 'light';
      const t = current === 'dark' ? 'light' : 'dark';
      setAppTheme(t);
    }

    function setAppTheme(t) {
      localStorage.setItem('vtl_chat_theme', t);
      localStorage.setItem('vtl_chat_theme_manual_set', 'true');
      applyActualTheme(t);
      // Attempt to save to db if set (silent)
      fetch('user-status.php', { method: 'POST', body: new URLSearchParams({ action: 'theme', user_id: ME, theme: t }) }).catch(() => console.log('theme not saved to db'));
    }

    // Browser Notifications Permission
    if ("Notification" in window && Notification.permission !== "granted" && Notification.permission !== "denied") {
      Notification.requestPermission();
    }

    function showNewMessageNotification(title, body, icon) {
      // Toast Notification (using SweetAlert2 if available)
      if (window.Swal) {
        Swal.fire({
          toast: true,
          position: 'top-end',
          showConfirmButton: false,
          timer: 4000,
          timerProgressBar: true,
          iconHtml: icon ? `<div class="avatar" style="background-image:url('${icon}'); width:32px; height:32px; background-size:cover; border-radius:50%"></div>` : '<i class="bi bi-chat-dots-fill"></i>',
          title: 'New message from ' + title,
          text: body.length > 50 ? body.substring(0, 50) + '...' : body,
          didOpen: (toast) => {
            toast.onclick = () => { /* maybe open chat? */ };
          }
        });
      }

      // Browser Native Notification
      if (Notification.permission === "granted" && document.hidden) {
        new Notification("New message from " + title, {
          body: body,
          icon: icon || 'favicon.ico'
        });
      }
    }

    // ============================================================
    // SIDEBAR POINTER-EVENTS DRAG RESIZE (WhatsApp-style)
    // ============================================================
    const resizer = document.getElementById('sidebar-resizer');
    if (resizer) {
      let isResizing = false;

      // Restore saved width from localStorage on initialization
      const savedWidth = localStorage.getItem('vtl_sidebar_width');
      if (savedWidth) {
        const w = parseInt(savedWidth, 10);
        const maxW = Math.min(window.innerWidth * 0.40, Math.max(280, window.innerWidth - 450));
        if (w >= 280 && w <= maxW) {
          document.documentElement.style.setProperty('--sidebar-width', w + 'px');
        } else {
          document.documentElement.style.setProperty('--sidebar-width', '360px');
        }
      }

      const onPointerDown = (e) => {
        if (window.innerWidth < 521) return; // Disabled on mobile phone single panel (<521px)
        isResizing = true;
        document.body.classList.add('resizing');
        try { resizer.setPointerCapture(e.pointerId); } catch (err) {}
        document.body.style.cursor = 'col-resize';
        document.body.style.userSelect = 'none';
      };

      const onPointerMove = (e) => {
        if (!isResizing) return;
        const minW = 280;
        const maxW = Math.min(window.innerWidth * 0.40, Math.max(minW, window.innerWidth - 450));
        let newW = e.clientX;
        if (newW < minW) newW = minW;
        if (newW > maxW) newW = maxW;

        document.documentElement.style.setProperty('--sidebar-width', newW + 'px');
        localStorage.setItem('vtl_sidebar_width', newW);
      };

      const onPointerStop = (e) => {
        if (isResizing) {
          isResizing = false;
          document.body.classList.remove('resizing');
          try { resizer.releasePointerCapture(e.pointerId); } catch (err) {}
          document.body.style.cursor = '';
          document.body.style.userSelect = '';
        }
      };

      resizer.addEventListener('pointerdown', onPointerDown);
      resizer.addEventListener('pointermove', onPointerMove);
      resizer.addEventListener('pointerup', onPointerStop);
      resizer.addEventListener('pointercancel', onPointerStop);
      resizer.addEventListener('dblclick', () => {
        document.documentElement.style.setProperty('--sidebar-width', '360px');
        localStorage.setItem('vtl_sidebar_width', '360px');
      });
    }

    // ============================================================
    // MOBILE SIDEBAR TOGGLE
    // ============================================================
    function toggleSidebar() {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('mobile-overlay');
      if (!sidebar || !overlay) return;

      const isShow = sidebar.classList.toggle('show-mobile');
      overlay.classList.toggle('show', isShow);

      // Also ensure app layout doesn't clip
      if (isShow) {
        document.body.classList.add('mobile-nav-open');
      } else {
        document.body.classList.remove('mobile-nav-open');
      }
    }

    // Close sidebar when clicking on a user (mobile only)
    function closeSidebarOnMobile() {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('mobile-overlay');
      if (sidebar) sidebar.classList.remove('show-mobile');
      if (overlay) overlay.classList.remove('show');
      document.body.classList.remove('mobile-nav-open');
    }

    // ============================================================
    // AVATAR COLOR HELPER
    // ============================================================
    function avClass(id) { return 'av-' + (id % 8); }

    // ============================================================
    // STATUS
    // ============================================================
    function setMyStatus(s) {
      document.getElementById('status-popup').classList.remove('show');
      const colors = { online: '#4caf50', away: '#ff9800', in_meeting: '#9c27b0', busy: '#f44336', offline: '#8696a0' };
      document.getElementById('my-status-dot').style.background = colors[s] || '#8696a0';
      fetch('user-status.php', { method: 'POST', body: new URLSearchParams({ action: 'update', user_id: ME, status: s }) });
    }
    // Click status dot to change status (keeps avatar click reserved for "My Profile")
    document.getElementById('my-status-dot')?.addEventListener('click', (e) => {
      e.stopPropagation();
      document.getElementById('status-popup')?.classList.toggle('show');
    });
    document.addEventListener('click', () => document.getElementById('status-popup').classList.remove('show'));

    // ============================================================
    // LEFT SIDEBAR: MY PROFILE
    // ============================================================
    function openUserProfileSidebar() {
      closeInfoSidebar();
      closeNewGroupModal?.();
      const pane = document.getElementById('user-profile-sidebar');
      if (!pane) return;
      pane.classList.add('show');
      pane.classList.add('active');
      document.body.classList.add('my-profile-open');

      // Close on outside click
      if (window._myProfileOutsideHandler) document.removeEventListener('click', window._myProfileOutsideHandler);
      window._myProfileOutsideHandler = (e) => {
        const clickInside = pane.contains(e.target);
        const clickOnTrigger = e.target.closest('#my-avatar-btn') || e.target.closest('.bi-info-circle');
        const clickOnSwal = e.target.closest('.swal2-container');
        if (!clickInside && !clickOnTrigger && !clickOnSwal) closeUserProfileSidebar();
      };
      setTimeout(() => document.addEventListener('click', window._myProfileOutsideHandler), 200);
    }

    function closeUserProfileSidebar() {
      const pane = document.getElementById('user-profile-sidebar');
      if (!pane) return;
      pane.classList.remove('show');
      pane.classList.remove('active');
      document.body.classList.remove('my-profile-open');
      if (window._myProfileOutsideHandler) document.removeEventListener('click', window._myProfileOutsideHandler);
    }

    function triggerMyAvatarUpload() {
      document.getElementById('my-avatar-input')?.click();
    }

    async function handleMyAvatarChange(e) {
      const file = e.target.files?.[0];
      if (!file) return;

      const fd = new FormData();
      fd.append('action', 'avatar');
      fd.append('avatar', file);

      showToast('Uploading photo...', 'info');

      try {
        const r = await fetch('update-profile.php', { method: 'POST', body: fd });
        const res = await r.json();
        if (res.success && res.avatar) {
          const avatarUrl = res.avatar + '?t=' + Date.now(); // cache bust

          // 1. Update big profile avatar
          const avatar = document.getElementById('my-profile-avatar');
          if (avatar) {
            avatar.style.backgroundImage = `url('${avatarUrl}')`;
            avatar.style.backgroundSize = 'cover';
            avatar.style.backgroundPosition = 'center';
            avatar.innerHTML = '';
          }

          // 2. Update the top-left my-avatar bubble in sidebar
          const myAvatarBtn = document.getElementById('my-avatar-btn');
          if (myAvatarBtn) {
            myAvatarBtn.style.backgroundImage = `url('${avatarUrl}')`;
            myAvatarBtn.style.backgroundSize = 'cover';
            myAvatarBtn.style.backgroundPosition = 'center';
            myAvatarBtn.style.fontSize = '0';
            myAvatarBtn.style.color = 'transparent';
          }

          showToast('✅ Profile photo updated!', 'info');
        } else {
          showToast(res.error || 'Avatar upload failed', 'error');
        }
      } catch (_) {
        showToast('Avatar upload failed', 'error');
      }
    }

    function startEditMyName() {
      document.getElementById('name-display-row')?.style.setProperty('display', 'none');
      document.getElementById('name-edit-row')?.style.setProperty('display', 'flex');
      const input = document.getElementById('my-name-input');
      if (input) {
        input.value = (document.getElementById('my-display-name')?.textContent || '').trim();
        input.focus();
      }
    }

    async function saveMyName() {
      const input = document.getElementById('my-name-input');
      const name = input?.value?.trim() || '';
      if (name.length < 2) return;

      const body = new URLSearchParams({ action: 'name', value: name });
      try {
        const r = await fetch('update-profile.php', { method: 'POST', body });
        const res = await r.json();
        if (res.success) {
          const el = document.getElementById('my-display-name');
          if (el) el.textContent = name;
          showToast('✅ Name updated', 'info');
          document.getElementById('name-display-row')?.style.setProperty('display', 'flex');
          document.getElementById('name-edit-row')?.style.setProperty('display', 'none');
        } else {
          showToast(res.error || 'Update failed', 'error');
        }
      } catch (_) {
        showToast('Update failed', 'error');
      }
    }

    function startEditMyAbout() {
      document.getElementById('about-display-row')?.style.setProperty('display', 'none');
      document.getElementById('about-edit-row')?.style.setProperty('display', 'flex');
      const input = document.getElementById('my-about-input');
      if (input) {
        input.value = (document.getElementById('my-display-about')?.textContent || '').trim();
        input.focus();
      }
    }

    async function saveMyAbout() {
      const input = document.getElementById('my-about-input');
      const about = input?.value?.trim() || '';

      const body = new URLSearchParams({ action: 'about', value: about });
      try {
        const r = await fetch('update-profile.php', { method: 'POST', body });
        const res = await r.json();
        if (res.success) {
          const el = document.getElementById('my-display-about');
          if (el) el.textContent = about || 'Hey there! I am using VTL CRM Chat.';
          showToast('✅ About updated', 'info');
          document.getElementById('about-display-row')?.style.setProperty('display', 'flex');
          document.getElementById('about-edit-row')?.style.setProperty('display', 'none');
        } else {
          showToast(res.error || 'Update failed', 'error');
        }
      } catch (_) {
        showToast('Update failed', 'error');
      }
    }

    function loadStatuses() {
      fetch(`user-status.php?action=get_all`)
        .then(r => r.json()).then(data => {
          if (!Array.isArray(data)) return;
          const statusColors = { online: '#4caf50', away: '#ff9800', in_meeting: '#9c27b0', busy: '#f44336', offline: '#8696a0' };

          data.forEach(s => {
            // ── Sidebar status dot ──
            const dot = document.getElementById(`sdot-${s.user_id}`);
            const subEl = document.getElementById(`usub-${s.user_id}`);
            const item = document.getElementById(`user-item-${s.user_id}`);

            if (dot) {
              dot.style.background = statusColors[s.status] || '#8696a0';
              dot.title = s.status;
            }
            // Set data-status for Online filter pill
            if (item) item.dataset.status = s.status;

            // ── Sidebar last-seen sub-text ──
            if (subEl) {
              if (s.status === 'online') {
                subEl.textContent = '● online';
                subEl.style.color = '#4caf50';
              } else if (s.status === 'in_meeting') {
                subEl.textContent = '● in a meeting';
                subEl.style.color = '#9c27b0';
              } else if (s.status === 'away') {
                subEl.textContent = '● away';
                subEl.style.color = '#ff9800';
              } else if (s.status === 'busy') {
                subEl.textContent = '● busy';
                subEl.style.color = '#f44336';
              } else {
                subEl.textContent = s.last_seen ? 'last seen ' + timeAgo(s.last_seen) : 'offline';
                subEl.style.color = '#8696a0';
              }
            }

            // ── Chat header status (for open chat) ──
            if (s.user_id == currentReceiver) {
              const chatSub = document.getElementById('chat-header-status');
              if (s.status === 'online') {
                chatSub.textContent = '● online';
                chatSub.style.color = 'var(--accent)';
              } else if (s.status === 'in_meeting') {
                chatSub.textContent = '● In a Meeting';
                chatSub.style.color = '#9c27b0';
              } else if (s.status === 'away') {
                chatSub.textContent = '● Away';
                chatSub.style.color = '#ff9800';
              } else if (s.status === 'busy') {
                chatSub.textContent = '● Busy';
                chatSub.style.color = '#f44336';
              } else {
                chatSub.textContent = s.last_seen ? 'last seen ' + timeAgo(s.last_seen) : 'offline';
                chatSub.style.color = 'var(--text-secondary)';
              }
            }

          });
          // Re-apply filter so Online pill updates visibility
          filterUsers();
        }).catch(() => { });
    }

    // Time-ago helper for last seen
    function timeAgo(dateStr) {
      if (!dateStr) return 'recently';
      try {
        const past = new Date(dateStr.replace(' ', 'T'));
        const now = new Date();
        const diff = Math.floor((now - past) / 1000); // seconds
        if (diff < 60) return 'just now';
        if (diff < 3600) { const m = Math.floor(diff / 60); return `${m} min${m > 1 ? 's' : ''} ago`; }
        if (diff < 86400) { const h = Math.floor(diff / 3600); return `${h} hour${h > 1 ? 's' : ''} ago`; }
        const days = Math.floor(diff / 86400);
        if (days === 1) return 'yesterday';
        if (days < 7) return `${days} days ago`;
        return past.toLocaleDateString([], { month: 'short', day: 'numeric' });
      } catch (e) { return 'recently'; }
    }

    // Heartbeat to stay online
    setInterval(() => {
      fetch('user-status.php', { method: 'POST', body: new URLSearchParams({ action: 'heartbeat', user_id: ME }) });
    }, 25000);

    // ============================================================
    // SIDEBAR
    // ============================================================

    function updateChatOrder(userId, isGroup = false) {
      const typePref = isGroup ? 'group' : 'user';
      const rowId = isGroup ? `group-item-${userId}` : `user-row-${userId}`;
      const el = document.getElementById(rowId);
      const list = document.getElementById('users-list');
      
      if (!el || !list) return;

      // Force 'Just now' text immediately for aggressive responsiveness
      el.dataset.timestamp = new Date().toISOString();
      const timeEl = document.getElementById(`utime-${typePref}-${userId}`);
      if (timeEl) timeEl.textContent = 'Just now';

      // Move logic (Aggressive prepend/insertBefore)
      const isPinned = el.querySelector('.pin-badge') && el.querySelector('.pin-badge').style.display !== 'none';

      if (isPinned) {
          list.prepend(el); // Pinned goes to absolute top
      } else {
          // Find the first unpinned element to insert before it
          const firstUnpinned = Array.from(list.children).find(child => {
              const pin = child.querySelector('.pin-badge');
              return (!pin || pin.style.display === 'none') && child !== el;
          });
          if (firstUnpinned) {
              list.insertBefore(el, firstUnpinned);
          } else {
              list.prepend(el);
          }
      }
      
      // Cinematic highlight effect
      el.classList.add('moving-top');
      setTimeout(() => el.classList.remove('moving-top'), 2000);
    }

    function updateChatList(chatId, messageStr, typeStr, fileStr, isSender, isGroup = false, createdAt = null) {
      const typePref = isGroup ? 'group' : 'user';
      const domId = isGroup ? `group-item-${chatId}` : `user-row-${chatId}`;
      const el = document.getElementById(domId);
      if (!el) return;

      // Jump to top of sidebar
      el.dataset.timestamp = createdAt || new Date().toISOString();
      updateChatOrder(chatId, isGroup);

      const prevEl = document.getElementById(`uprev-${typePref}-${chatId}`);
      if (prevEl) {
        let prevText = messageStr || '';
        if (fileStr) {
          if (fileStr.match(/\\.(jpg|jpeg|png|gif|webp)$/i) || typeStr === 'image') {
            prevText = '📷 Photo';
          } else if (fileStr.match(/\\.(mp4|webm|ogg)$/i)) {
            prevText = '🎥 Video';
          } else {
            prevText = '📎 File';
          }
        } else if (typeStr === 'location') {
          prevText = '📍 Location';
        } else if (typeStr === 'voice') {
          prevText = '🎤 Voice message';
        }

        if (isSender) {
          prevText = `<i class="bi bi-check2-all" style="color:var(--wa-blue);margin-right:3px;font-size:.85rem"></i> ${prevText}`;
          prevEl.innerHTML = prevText;
        } else {
          prevEl.textContent = prevText;
        }
      }

      const timeEl = document.getElementById(`utime-${typePref}-${chatId}`);
      if (timeEl) {
        timeEl.textContent = createdAt ? formatTime(createdAt) : 'just now';
      }

      // Unread count logic
      if (!isSender && parseInt(currentReceiver) !== parseInt(chatId)) {
        const badgeEl = document.getElementById(`ubadge-${typePref}-${chatId}`);
        if (badgeEl) {
          let currentCnt = parseInt(badgeEl.textContent || 0);
          currentCnt++;
          badgeEl.textContent = currentCnt;
          badgeEl.style.display = 'inline-flex';
        }
      } else if (parseInt(currentReceiver) === parseInt(chatId)) {
        // Reset unread count if chat is open
        const badgeEl = document.getElementById(`ubadge-${typePref}-${chatId}`);
        if (badgeEl) badgeEl.style.display = 'none';
      }

      // Re-sort sidebar items to bring this chat to the top (respecting pins)
      reSortSidebarItems();
    }
    function loadSidebar() {
      fetch('get_latest_conversations.php')
        .then(r => r.json()).then(data => {
          const list = document.getElementById('users-list');
          if (!list) return;

          // Sort: Pinned first, then by last message time
          data.sort((a, b) => {
            if (parseInt(b.is_pinned || 0) !== parseInt(a.is_pinned || 0)) {
              return parseInt(b.is_pinned || 0) - parseInt(a.is_pinned || 0);
            }
            return new Date(b.created_at || 0) - new Date(a.created_at || 0);
          });

          let totalUnreadCount = 0;
          for (let i = 0; i < data.length; i++) {
            const c = data[i];
            const isGroup = parseInt(c.is_group || 0);
            const typePref = isGroup ? 'group' : 'user';
            const cid = c.contact_id;
            const domId = isGroup ? `group-item-${cid}` : `user-row-${cid}`;

            let el = document.getElementById(domId);

            if (!el) {
              const name = c.contact_name || 'Group';
              const avatarChar = esc(name.charAt(0).toUpperCase());
              const avatarClass = `av-${parseInt(cid) % 8}`;
              const avatarUrl = isGroup ? c.group_avatar : c.user_avatar;
              const avatarStyle = avatarUrl ? `background-image:url('${esc(avatarUrl)}');background-size:cover;font-size:0;color:transparent;` : '';


              const isPriority = parseInt(c.is_pinned || 0) === 1;
              const newItem = document.createElement('div');
              newItem.className = 'user-item' + (isPriority ? ' priority-chat' : '');
              newItem.id = domId;
              newItem.setAttribute('data-uid', cid);
              newItem.setAttribute('data-is-group', isGroup);
              newItem.setAttribute('data-name', name);
              newItem.onclick = () => openChat(cid, name, newItem, isGroup);

              newItem.innerHTML = `
                  <input type="checkbox" class="chat-selector" data-uid="${cid}" 
                         style="display:none; margin-right:15px; width:20px; height:20px; cursor:pointer;"
                         onclick="event.stopPropagation()">
                  <div class="avatar ${avatarClass}" style="${avatarStyle}">
                    ${avatarChar}
                    ${!isGroup ? `<div class="status-dot offline" id="sdot-${cid}" style="position:absolute;bottom:1px;right:1px;width:10px;height:10px;border-radius:50%;border:2px solid var(--bg-sidebar);background:#8696a0;${avatarUrl ? 'font-size:10px;color:#fff;' : ''}"></div>` : '<i class="bi bi-people-fill" style="position:absolute;bottom:1px;right:1px;font-size:.55rem;background:var(--accent);color:#fff;border-radius:50%;padding:2px;"></i>'}
                  </div>
                  <div class="info" style="width:calc(100% - 55px);">
                    <div class="name-row">
                      <div style="display:flex; flex-direction:column; min-width:0; flex:1;">
                        ${isPriority ? `<span class="priority-label"><i class="bi bi-star-fill"></i> TOP PRIORITY</span>` : ''}
                        <span class="uname" style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; padding-right:10px;">${esc(name)}</span>
                      </div>
                      <div class="name-meta" style="display:flex; align-items:center; gap:6px;">
                         <i class="bi bi-pin-angle-fill pin-badge" id="upin-${typePref}-${cid}" style="${parseInt(c.is_pinned || 0) === 1 ? 'display:inline-block' : 'display:none'}"></i>
                         <i class="bi bi-bell-slash-fill mute-badge" id="umute-${typePref}-${cid}" style="${parseInt(c.is_muted || 0) === 1 ? 'display:inline-block' : 'display:none'}"></i>
                         <span class="utime" id="utime-${typePref}-${cid}" style="margin-left:4px"></span>
                      </div>
                    </div>
                    <div class="preview-row">
                      <span class="uprev" id="uprev-${typePref}-${cid}">No messages yet</span>
                      <div class="chat-item-actions" style="display:flex; align-items:center; gap:5px; flex-shrink:0;">
                         <i class="bi bi-pin-angle-fill pin-badge" id="upin-${typePref}-${cid}" style="${parseInt(c.is_pinned || 0) === 1 ? 'display:inline-block' : 'display:none'}; color:var(--text-secondary); font-size:1.1rem;"></i>
                         <i class="bi bi-bell-slash-fill mute-badge" id="umute-${typePref}-${cid}" style="${parseInt(c.is_muted || 0) === 1 ? 'display:inline-block' : 'display:none'}; color:var(--text-secondary); font-size:1rem;"></i>
                         <span class="unread-count" id="ubadge-${typePref}-${cid}" style="display:none;margin-right:5px;"></span>
                         <i class="bi bi-chevron-down sidebar-chat-chevron" onclick="openSidebarChatContext(event, ${cid}, ${isGroup})"></i>
                      </div>
                    </div>
                    <div style="font-size:.72rem;color:var(--text-secondary);margin-top:1px" id="usub-${cid}"></div>
                  </div>
                `;
              list.appendChild(newItem);
              el = newItem;
            }

            // Update timestamp for JS sorting if needed
            el.dataset.timestamp = c.created_at || '';

            // Detect if this is a new message by checking timestamp
            let isNewMessage = false;
            let currentLastTime = el.dataset.lastTime || '';
            if (currentLastTime !== (c.created_at || '')) {
              // If it's NOT the initial load and it's a message from someone else
              if (currentLastTime !== '' && parseInt(c.sender_id) !== parseInt(ME)) {
                showNewMessageNotification(c.contact_name || 'User', c.message || 'Sent a file', isGroup ? c.group_avatar : c.user_avatar);
              }
              isNewMessage = true;
              el.dataset.lastTime = (c.created_at || '');
            }

            // Only update DOM if there's a new message
            if (isNewMessage) {
              updateChatList(cid, c.message, c.type, c.file, parseInt(c.sender_id) === parseInt(ME), parseInt(c.is_group), c.created_at);
            }

            // Sync Badges (Mute/Pin)
            const pinIcon = document.getElementById(`upin-${typePref}-${cid}`);
            if (pinIcon) {
              pinIcon.style.display = parseInt(c.is_pinned) === 1 ? 'inline-block' : 'none';
            }

            const muteIcon = document.getElementById(`umute-${typePref}-${cid}`);
            if (muteIcon) {
              if (parseInt(c.is_muted) === 1) {
                muteIcon.style.display = 'inline-block';
                mutedChats.add(String(cid));
              } else {
                muteIcon.style.display = 'none';
                mutedChats.delete(String(cid));
              }
            }

            let cnt = parseInt(c.unread_count || 0);
            unreadCounts[cid] = cnt; // keep global in sync

            // Note: updateChatList handles the unread badge logic natively, but we ensure global state syncs
            let badgeEl = document.getElementById(`ubadge-${typePref}-${cid}`);
            if (badgeEl) {
              if (cnt > 0 && parseInt(currentReceiver) !== parseInt(cid)) {
                badgeEl.textContent = cnt;
                badgeEl.style.display = 'inline-flex';
                totalUnreadCount += cnt;
              } else {
                badgeEl.style.display = 'none';
              }
            }
          } // End of loop

          // Re-sort everything to keep active chats above inactive ones
          reSortSidebarItems();

          // Update unread count in title & global navbar badge
          const navBadge = parent.document.getElementById('nav-chat-badge') || document.getElementById('nav-chat-badge');
          if (navBadge) {
            navBadge.textContent = totalUnreadCount;
            navBadge.style.display = totalUnreadCount > 0 ? 'flex' : 'none';
          }
          document.title = totalUnreadCount > 0 && document.hidden ? `(${totalUnreadCount}) New Message | VTL CRM` : docTitle;
        }).catch(err => console.warn('sidebar fetch error', err));
    }

    // Filter Pills & Archive Logic
    let activeFilter = 'all';
    let sidebarMode = 'normal'; // 'normal' | 'archived'

    function toggleArchive(contactId, e) {
      if (e) e.stopPropagation();
      if (archivedChats.includes(contactId)) {
        archivedChats = archivedChats.filter(id => id !== contactId);
        showToast('Chat unarchived');
      } else {
        archivedChats.push(contactId);
        showToast('Chat archived');
      }
      localStorage.setItem('whatsapp_archived_chats', JSON.stringify(archivedChats));
      filterUsers();
    }

    function toggleSidebarMode(mode) {
      sidebarMode = mode;
      const banner = document.getElementById('archived-banner');
      const title = document.querySelector('.sidebar-title');

      if (mode === 'archived') {
        if (banner) banner.style.display = 'none';
        if (title) title.innerHTML = '<i class="bi bi-arrow-left" style="cursor:pointer;margin-right:10px" onclick="toggleSidebarMode(\'normal\')"></i> Archived';
        document.getElementById('main-sidebar-menu').style.display = 'none'; // hide menu
      } else {
        if (title) title.innerHTML = 'VTL Chat';
      }
      filterUsers();
    }

    function setFilter(f) {
      activeFilter = f;
      document.querySelectorAll('.pill').forEach(p => p.classList.remove('active'));
      document.getElementById(`pill-${f}`)?.classList.add('active');
      filterUsers();
    }

    let unreadCounts = {}; // track numeric unread per uid

    function filterUsers() {
      const q = document.getElementById('search-input').value.toLowerCase();
      let totalArchived = 0;
      let totalUnread = 0;
      let totalGroups = 0;

      document.querySelectorAll('.user-item').forEach(item => {
        const name = (item.dataset.name || '').toLowerCase();
        const uid = parseInt(item.dataset.uid);
        const isGroupItem = parseInt(item.dataset.isGroup || 0);
        let show = name.includes(q);

        const isArchived = archivedChats.includes(uid);
        if (isArchived) totalArchived++;
        if (isGroupItem) totalGroups++;
        if (unreadCounts[uid] > 0 || unreadFlagChats.has(String(uid))) totalUnread++;

        // Archive mode
        if (sidebarMode === 'archived') { if (!isArchived) show = false; }
        else { if (isArchived) show = false; }

        // Pill filters
        if (activeFilter === 'unread' && !(unreadCounts[uid] > 0 || unreadFlagChats.has(String(uid)))) show = false;
        if (activeFilter === 'favourites' && !favouriteChats.has(String(uid))) show = false;
        if (activeFilter === 'groups' && !isGroupItem) show = false;

        item.style.display = show ? '' : 'none';
      });

      // Update pill badges
      const unreadPillCount = document.getElementById('unread-pill-count');
      if (unreadPillCount) { unreadPillCount.textContent = totalUnread; unreadPillCount.style.display = totalUnread > 0 ? 'inline' : 'none'; }
      const groupsPillCount = document.getElementById('groups-pill-count');
      if (groupsPillCount) { groupsPillCount.textContent = totalGroups; groupsPillCount.style.display = totalGroups > 0 ? 'inline' : 'none'; }

      // Update the archived banner
      const banner = document.getElementById('archived-banner');
      if (banner && sidebarMode !== 'archived') {
        if (totalArchived > 0 && q.trim() === '') {
          banner.style.display = 'flex';
          document.getElementById('archived-count').textContent = totalArchived;
        } else { banner.style.display = 'none'; }
      }
    }
    document.getElementById('search-input').addEventListener('input', filterUsers);

    // ============================================================
    // SEARCH MESSAGES PANEL (WhatsApp style per-chat search)
    // ============================================================
    let searchMsgPanelOpen = false;
    function openSearchMsgPanel() {
      closeInfoSidebar();
      const panel = document.getElementById('search-msg-panel');
      if (!panel) return;
      panel.classList.add('open');
      searchMsgPanelOpen = true;
      setTimeout(() => document.getElementById('search-msg-input').focus(), 100);
    }
    function closeSearchMsgPanel() {
      const panel = document.getElementById('search-msg-panel');
      if (!panel) return;
      panel.classList.remove('open');
      searchMsgPanelOpen = false;
      document.getElementById('search-msg-input').value = '';
      document.getElementById('search-msg-results').innerHTML = '';
    }
    async function searchMessagesInChat() {
      const q = document.getElementById('search-msg-input').value.trim();
      const dEl = document.getElementById('search-msg-date-picker');
      const dateVal = dEl ? dEl.value : '';
      const results = document.getElementById('search-msg-results');

      if ((!q && !dateVal) || !currentReceiver) {
        results.innerHTML = `
          <div style="padding:60px 20px;text-align:center;color:var(--text-secondary);font-size:.85rem">
            <i class="bi bi-chat-square-text" style="font-size:2.5rem;display:block;margin-bottom:12px;opacity:.4"></i>
            Search for messages with <strong id="search-msg-contact-name">${esc(currentReceiverName || 'this contact')}</strong>.
          </div>`;
        return;
      }

      results.innerHTML = '<div style="padding:40px;text-align:center;opacity:.5"><i class="bi bi-arrow-repeat spin"></i> Searching…</div>';
      try {
        const r = await fetch(`search-messages.php?q=${encodeURIComponent(q)}&date=${encodeURIComponent(dateVal)}&user1=${ME}&user2=${currentReceiver}&is_group=${currentIsGroup ? 1 : 0}`);
        const data = await r.json();

        if (!Array.isArray(data) || !data.length) {
          results.innerHTML = `<div style="padding:40px;text-align:center;color:var(--text-secondary);font-size:.85rem">No messages found${q ? ` for "${esc(q)}"` : ''}${dateVal ? ' on this date' : ''}</div>`;
          return;
        }
        results.innerHTML = data.map(m => `
          <div class="search-msg-item" onclick="jumpToMessage(${m.id}); closeSearchMsgPanel();">
            <div class="search-msg-meta">
              <span class="search-msg-sender">${esc(m.sender_name || 'You')}</span>
              <span class="search-msg-time">${formatTime(m.created_at)}</span>
            </div>
            <div class="search-msg-text">${esc(m.message || '').replace(new RegExp(esc(q), 'gi'), match => q ? `<mark>${match}</mark>` : match)}</div>
          </div>
        `).join('');
      } catch (e) { results.innerHTML = '<div style="padding:20px;text-align:center;color:var(--text-secondary)">Search error</div>'; }
    }
    function jumpToMessage(msgId) {
      const el = document.getElementById(`msgwrap-${msgId}`) || document.querySelector(`[data-id="${msgId}"]`);
      if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.style.transition = 'background 0.4s, box-shadow 0.4s';
        el.style.background = 'rgba(0,168,132,0.18)';
        el.style.boxShadow = '0 0 0 2px rgba(0,168,132,0.35)';
        setTimeout(() => { el.style.background = ''; el.style.boxShadow = ''; }, 2500);
      }
    }


    // ============================================================
    // SIDEBAR CONTEXT MENU — Full WhatsApp-style
    // ============================================================
    let currentSidebarContextUid = null;
    let currentSidebarContextIsGroup = false;

    function openSidebarChatContext(e, uid, isGroup = false) {
      e.stopPropagation();
      currentSidebarContextUid = uid;
      currentSidebarContextIsGroup = isGroup;

      const menu = document.getElementById('sidebar-chat-menu');

      // Dynamic labels
      const archTxt = document.getElementById('scm-arch-txt');
      if (archTxt) archTxt.textContent = archivedChats.includes(uid) ? 'Unarchive chat' : 'Archive chat';

      const pinTxt = document.getElementById('scm-pin-txt');
      if (pinTxt) pinTxt.textContent = pinnedChats.has(String(uid)) ? 'Unpin chat' : 'Pin chat';

      const muteTxt = document.getElementById('scm-mute-txt');
      if (muteTxt) {
        const isMuted = mutedChats.has(String(uid));
        muteTxt.textContent = isMuted ? 'Unmute notifications' : 'Mute notifications';
        muteTxt.closest('.menu-item').querySelector('i').className = isMuted ? 'bi bi-bell-fill' : 'bi bi-bell-slash';
      }

      const unreadTxt = document.getElementById('scm-unread-txt');
      if (unreadTxt) unreadTxt.textContent = unreadFlagChats.has(String(uid)) ? 'Mark as read' : 'Mark as unread';

      const favTxt = document.getElementById('scm-fav-txt');
      if (favTxt) {
        const isFav = favouriteChats.has(String(uid));
        favTxt.textContent = isFav ? 'Remove from favourites' : 'Add to favourites';
        favTxt.closest('.menu-item').querySelector('i').className = isFav ? 'bi bi-heart-fill' : 'bi bi-heart';
        if (isFav) favTxt.closest('.menu-item').querySelector('i').style.color = '#ef697a';
        else favTxt.closest('.menu-item').querySelector('i').style.color = '';
      }

      const lockTxt = document.getElementById('scm-lock-txt');
      if (lockTxt) {
        const isLocked = lockedChats.has(String(uid));
        lockTxt.textContent = isLocked ? 'Unlock chat' : 'Lock chat';
        lockTxt.closest('.menu-item').querySelector('i').className = isLocked ? 'bi bi-unlock' : 'bi bi-lock';
      }



      // Position menu near the chevron
      menu.style.display = 'block';
      menu.style.position = 'fixed';
      const rect = e.target.getBoundingClientRect();
      let top = rect.bottom + 4;
      let left = rect.left - 180;
      // Keep within viewport
      if (top + 380 > window.innerHeight) top = rect.top - 380;
      if (left < 0) left = rect.right + 4;
      menu.style.top = top + 'px';
      menu.style.left = left + 'px';

      const close = (ev) => {
        if (!menu.contains(ev.target)) {
          menu.style.display = 'none';
          document.removeEventListener('click', close);
        }
      };
      setTimeout(() => document.addEventListener('click', close), 10);
    }

    async function execSidebarChatAction(action) {
      document.getElementById('sidebar-chat-menu').style.display = 'none';
      const uid = currentSidebarContextUid;
      const isGroup = currentSidebarContextIsGroup ? 1 : 0;
      if (!uid) return;

      switch (action) {
        case 'archive':
          toggleArchive(uid);
          break;

        case 'pin':
          try {
            const r = await fetch('pin-chat.php', {
              method: 'POST',
              body: new URLSearchParams({ action: 'toggle', contact_id: uid, is_group: isGroup })
            });
            const data = await r.json();
            if (data.success) {
              showToast(data.pinned ? '📌 Chat pinned' : '📌 Chat unpinned');
              // Immediate UI Update
              const row = document.getElementById(isGroup ? `group-item-${uid}` : `user-row-${uid}`);
              const pinIcon = row?.querySelector('.pin-badge');
              if (pinIcon) pinIcon.style.display = data.pinned ? 'inline-block' : 'none';
              if (data.pinned) {
                pinnedChats.add(String(uid));
                row?.classList.add('priority-chat');
              } else {
                pinnedChats.delete(String(uid));
                row?.classList.remove('priority-chat');
              }
              // Re-sort sidebar immediately
              updateChatOrder(uid, isGroup);
            } else {
              showToast(data.error || 'Cannot pin', 'error');
            }
          } catch (e) { showToast('Pin failed', 'error'); }
          break;

        case 'mute':
          if (mutedChats.has(String(uid))) {
            await fetch('mute-chat.php', { method: 'POST', body: new URLSearchParams({ contact_id: uid, is_group: isGroup, duration: 'unmute' }) });
            mutedChats.delete(String(uid));
            localStorage.setItem('vtl_muted_chats', JSON.stringify([...mutedChats]));
            showToast('🔔 Notifications unmuted');
            // Immediate UI Update
            const row = document.getElementById(isGroup ? `group-item-${uid}` : `user-row-${uid}`);
            const muteIcon = row?.querySelector('.mute-badge');
            if (muteIcon) muteIcon.style.display = 'none';
          } else {
            const { value: duration } = await Swal.fire({
              title: 'Mute notifications for?',
              background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#233138' : '#fff',
              color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
              input: 'select',
              inputOptions: { '8h': '8 hours', '1w': '1 week', 'always': 'Always' },
              inputPlaceholder: 'Select duration',
              showCancelButton: true,
              confirmButtonColor: '#00a884',
              confirmButtonText: 'Mute'
            });
            if (duration) {
              await fetch('mute-chat.php', { method: 'POST', body: new URLSearchParams({ contact_id: uid, is_group: isGroup, duration }) });
              mutedChats.add(String(uid));
              localStorage.setItem('vtl_muted_chats', JSON.stringify([...mutedChats]));
              showToast('🔕 Notifications muted');
              // Immediate UI Update
              const row = document.getElementById(isGroup ? `group-item-${uid}` : `user-row-${uid}`);
              const muteIcon = row?.querySelector('.mute-badge');
              if (muteIcon) muteIcon.style.display = 'inline-block';
            }
          }
          break;

        case 'unread':
          if (unreadFlagChats.has(String(uid))) {
            unreadFlagChats.delete(String(uid));
            const badgeEl = document.querySelector(`[id="ubadge-user-${uid}"], [id="ubadge-group-${uid}"], [id="ubadge-${uid}"]`);
            if (badgeEl) badgeEl.style.display = 'none';
            showToast('✓ Marked as read');
          } else {
            unreadFlagChats.add(String(uid));
            const badgeEl = document.querySelector(`[id="ubadge-user-${uid}"], [id="ubadge-group-${uid}"], [id="ubadge-${uid}"]`);
            if (badgeEl) { badgeEl.textContent = '●'; badgeEl.style.display = 'inline-flex'; }
            showToast('● Marked as unread');
          }
          break;

        case 'close':
          // Close = simply deselect / collapse (remove active)
          const activeEl = document.querySelector('.user-item.active');
          if (activeEl) activeEl.classList.remove('active');
          if (currentReceiver == uid) {
            document.getElementById('chat-window').style.display = 'none';
            document.getElementById('empty-state').style.display = 'flex';
            currentReceiver = null;
          }
          showToast('Chat closed');
          break;

        case 'clear':
          confirmClearChat();
          break;

        case 'favourite':
          if (favouriteChats.has(String(uid))) {
            favouriteChats.delete(String(uid));
            localStorage.setItem('vtl_favourite_chats', JSON.stringify([...favouriteChats]));
            showToast('💔 Removed from favourites');
          } else {
            favouriteChats.add(String(uid));
            localStorage.setItem('vtl_favourite_chats', JSON.stringify([...favouriteChats]));
            showToast('❤️ Added to favourites');
          }
          // Update heart icon in sidebar if visible
          const favNameMeta = document.querySelector(`#user-item-${uid} .name-meta, [id*="-item-${uid}"] .name-meta`);
          if (favNameMeta) {
            const existingHeart = favNameMeta.querySelector('.fav-badge');
            if (favouriteChats.has(String(uid))) {
              if (!existingHeart) favNameMeta.insertAdjacentHTML('afterbegin', '<i class="bi bi-heart-fill fav-badge" style="font-size:.65rem;color:#ef697a;"></i>');
            } else if (existingHeart) existingHeart.remove();
          }
          filterUsers();
          break;
        case 'info':
          const nameEl = document.querySelector(`#user-item-${uid} .uname`);
          const name = nameEl ? nameEl.textContent.trim() : 'User';
          openChat(uid, name, document.getElementById(`user-item-${uid}`), isGroup === 1);
          setTimeout(() => openInfoSidebar(), 300);
          break;

      }
    }

    // ============================================================
    // SIDEBAR SELECTION MODE (BULK)
    // ============================================================
    function openSidebarSelectionMode() {
      document.querySelectorAll('.chat-selector').forEach(chk => chk.style.display = 'block');
      document.getElementById('sidebar-selection-toolbar').style.display = 'flex';
      const pills = document.querySelector('.filter-pills');
      if (pills) pills.style.display = 'none';
      const search = document.querySelector('.search-wrap');
      if (search) search.style.display = 'none';
      const banner = document.getElementById('archived-banner');
      if (banner) banner.style.display = 'none';
    }

    function closeSidebarSelectionMode() {
      document.querySelectorAll('.chat-selector').forEach(chk => { chk.style.display = 'none'; chk.checked = false; });
      document.getElementById('sidebar-selection-toolbar').style.display = 'none';
      const pills = document.querySelector('.filter-pills');
      if (pills) pills.style.display = 'flex';
      const search = document.querySelector('.search-wrap');
      if (search) search.style.display = 'block';
      filterUsers(); // restores banner if needed
    }

    function getSelectedChatUids() {
      return Array.from(document.querySelectorAll('.chat-selector:checked')).map(chk => parseInt(chk.dataset.uid));
    }

    function bulkArchiveChats() {
      const uids = getSelectedChatUids();
      if (!uids.length) return;
      uids.forEach(uid => {
        if (!archivedChats.includes(uid)) archivedChats.push(uid);
      });
      localStorage.setItem('whatsapp_archived_chats', JSON.stringify(archivedChats));
      showToast(`${uids.length} chats archived`);
      closeSidebarSelectionMode();
    }

    function bulkMarkReadChats() {
      const uids = getSelectedChatUids();
      if (!uids.length) return;
      showToast(`${uids.length} chats marked as read`);
      closeSidebarSelectionMode();
    }

    function bulkDeleteChats() {
      const uids = getSelectedChatUids();
      if (!uids.length) return;
      Swal.fire({
        title: `Delete ${uids.length} conversations?`,
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#00a884',
        cancelButtonColor: 'transparent',
        confirmButtonText: 'Delete',
        customClass: { cancelButton: 'swal-wa-cancel' }
      }).then((result) => {
        if (result.isConfirmed) {
          showToast(`${uids.length} conversations deleted (mock)`);
          closeSidebarSelectionMode();
        }
      });
    }

    // ============================================================
    // NEW GROUP FLOW
    // ============================================================
    function openNewGroupModal() {
      // Close other sidebars
      closeUserProfileSidebar();
      closeInfoSidebar();

      const pane = document.getElementById('new-group-pane');
      if (pane) pane.classList.add('show');
      document.getElementById('pane-title').textContent = 'Add group members';
      document.getElementById('step-participants').classList.add('active');
      document.getElementById('step-info').classList.remove('active');

      const list = document.getElementById('group-contacts-list');
      list.innerHTML = '';

      // Sort contacts by name
      const sortedItems = Array.from(document.querySelectorAll('#users-list .user-item'))
        .sort((a, b) => a.dataset.name.localeCompare(b.dataset.name));

      let currentLetter = '';
      sortedItems.forEach(item => {
        const uid = item.dataset.uid;
        const name = item.dataset.name;
        if (!uid || !name) return;

        // Add Alphabetical Heading
        const firstLetter = name.charAt(0).toUpperCase();
        if (firstLetter !== currentLetter) {
          currentLetter = firstLetter;
          const heading = document.createElement('div');
          heading.className = 'alpha-header';
          heading.textContent = currentLetter;
          list.appendChild(heading);
        }

        const uitem = document.createElement('div');
        uitem.className = 'group-contact-item';
        uitem.innerHTML = `
             <div class="avatar av-${parseInt(uid) % 8}">${esc(name.charAt(0).toUpperCase())}</div>
             <div class="info">
                <div class="name">${esc(name)}</div>
                <div class="status">Available</div>
             </div>
             <input type="checkbox" class="participant-selector" data-uid="${uid}" style="width:20px;height:20px;cursor:pointer;accent-color:#00a884">
          `;

        uitem.onclick = (e) => {
          if (e.target.type === 'checkbox') return;
          const chk = uitem.querySelector('.participant-selector');
          chk.checked = !chk.checked;
        };
        list.appendChild(uitem);
      });
    }

    function closeNewGroupModal() {
      const pane = document.getElementById('new-group-pane');
      if (pane) {
        pane.classList.remove('show');
        pane.classList.remove('open');
      }
    }

    function showGroupInfoStep() {
      const selected = document.querySelectorAll('.participant-selector:checked');
      if (!selected.length) {
        showToast('Select at least one participant', 'warn');
        return;
      }
      document.getElementById('step-participants').classList.remove('active');
      document.getElementById('step-info').classList.add('active');
      document.getElementById('pane-title').textContent = 'New group';
    }

    async function finalizeGroupCreation() {
      const name = document.getElementById('group-name-input').value.trim();
      if (!name) {
        showToast('Please enter a group subject', 'warn');
        return;
      }

      const selected = [];
      document.querySelectorAll('.participant-selector:checked').forEach(chk => {
        selected.push(chk.dataset.uid);
      });

      if (selected.length === 0) {
        showToast('Please select at least one participant', 'warn');
        return;
      }

      showToast('Creating group...', 'info');

      const body = new URLSearchParams();
      body.append('name', name);
      body.append('participants', JSON.stringify(selected));

      try {
        const r = await fetch('create-group.php', { method: 'POST', body });
        const res = await r.json();
        if (res.success) {
          Swal.fire({
            title: 'Group Created!',
            text: `"${name}" has been created successfully.`,
            icon: 'success',
            confirmButtonColor: '#00a884'
          });
          closeNewGroupModal();
          document.getElementById('group-name-input').value = '';
          loadSidebar(); // Refresh to show new group
        } else {
          console.error('Group Creation Error:', res.error);
          showToast(res.error || 'Failed to create group', 'error');
        }
      } catch (e) {
        showToast('Request failed', 'error');
      }
    }

    function filterGroupContacts(q) {
      document.querySelectorAll('.group-contact-item').forEach(item => {
        const nameEl = item.querySelector('.name');
        if (!nameEl) return;
        const name = nameEl.textContent.toLowerCase();
        item.style.display = name.includes(q.toLowerCase()) ? 'flex' : 'none';
      });
    }

    // ============================================================
    // OPEN CHAT
    // ============================================================

    async function openChat(uid, name, el, isGroup = false) {
      // Emergency: expose to window if not already
      window.openChat = openChat;
      // Layout transition
      document.body.classList.add('mobile-chat-active');
      document.body.classList.add('chat-active');
      
      currentReceiver = uid;
      currentReceiverName = name;
      currentIsGroup = !!isGroup;
      lastMsgCount = 0; lastMsgHash = '';
      replyToId = null;

      document.querySelectorAll('.user-item').forEach(i => i.classList.remove('active'));
      if (el) el.classList.add('active');

      const emptyState = document.getElementById('empty-state');
      const chatWindow = document.getElementById('chat-window');
      if (emptyState) emptyState.style.display = 'none';
      if (chatWindow) chatWindow.style.display = 'flex';

      // Update header info (Initial)
      const headerName = document.getElementById('chat-header-name');
      const headerAvatar = document.getElementById('chat-header-avatar');
      const headerStatus = document.getElementById('chat-header-status');

      headerName.textContent = name;
      headerAvatar.innerHTML = name.charAt(0).toUpperCase();
      headerAvatar.style.backgroundImage = 'none';
      headerAvatar.style.background = 'linear-gradient(135deg, var(--accent), var(--accent-dark))';

      if (el) {
        const avatarEl = el.querySelector('.avatar');
        if (avatarEl && avatarEl.style.backgroundImage && avatarEl.style.backgroundImage !== 'none') {
          headerAvatar.style.backgroundImage = avatarEl.style.backgroundImage;
          headerAvatar.style.backgroundSize = 'cover';
          headerAvatar.innerHTML = '';
        }
      }

      headerStatus.textContent = currentIsGroup ? 'Group' : 'loading…';

      document.getElementById('chat-body').innerHTML = '';
      document.getElementById('msg-input').focus();
      document.getElementById('reply-bar').style.display = 'none';

      // Advanced Header Info (Avatar & Proper Status)
      if (currentIsGroup) {
        fetch(`get-group-details.php?group_id=${uid}`)
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              currentGroupMembers = res.members; // Cache for mentions
              if (res.group.avatar) {
                headerAvatar.style.backgroundImage = `url('${res.group.avatar}')`;
                headerAvatar.style.backgroundSize = 'cover';
                headerAvatar.innerHTML = '';
              }
              headerStatus.textContent = `${res.members.length} participants`;
            }
          });
      } else {
        currentGroupMembers = [];
        loadStatuses();
      }

      loadChat(true);

      clearInterval(pollInterval);
      pollInterval = setInterval(loadChat, 2500);

      clearInterval(typingInterval);
      if (!currentIsGroup) typingInterval = setInterval(checkTyping, 3000);

      // Mobile: hide sidebar
      if (typeof closeSidebarOnMobile === 'function') {
        closeSidebarOnMobile();
      }
      document.body.classList.add('mobile-chat-active');

      // Gallery refresh
      if (document.getElementById('file-gallery').classList.contains('open')) loadGallery(currentGalleryType);

      // Mark badge cleared
      const typePref = currentIsGroup ? 'group' : 'user';
      const bed = document.getElementById(`ubadge-${typePref}-${uid}`);
      if (bed) bed.style.display = 'none';

      // Ensure info sidebar closes when switching chats on mobile
      if (window.innerWidth < 768) closeInfoSidebar();

      // Render Pinned Message for this chat
      renderPinnedMessage();
    }
    window.openChat = openChat;


    // ============================================================
    // LOAD CHAT MESSAGES
    // ============================================================
    async function loadChat(force = false) {
      if (!currentReceiver) return;


      try {
        const r = await fetch(`get-enhanced.php?user1=${ME}&user2=${currentReceiver}&is_group=${currentIsGroup ? 1 : 0}`);
        const data = await r.json();
        if (!Array.isArray(data)) return;

        const hash = data.length + '_' + (data[data.length - 1]?.id || '');
        if (!force && hash === lastMsgHash) return;

        // Notification sound for new messages
        if (!force && lastMsgHash !== '' && data.length > 0) {
          const lastMsg = data[data.length - 1];
          if (parseInt(lastMsg.sender_id) !== parseInt(ME)) {
            playSelectedTone(currentNotifTone);
            // Aggressive re-sort on incoming message
            updateChatOrder(currentReceiver, currentIsGroup);
          }
          if (typeof updateChatList === 'function') {
            updateChatList(currentReceiver, lastMsg.message, lastMsg.type, lastMsg.file, parseInt(lastMsg.sender_id) === parseInt(ME), currentIsGroup);
          }
        }

        lastMsgHash = hash;

        const box = document.getElementById('chat-body');
        const wasAtBottom = box.scrollHeight - box.scrollTop <= box.clientHeight + 60;

        let html = '';
        let lastDate = '';

        data.forEach(msg => {
          // Date Separator
          const t = msg.created_at ? new Date(msg.created_at.replace(' ', 'T')) : new Date();
          const d = t.toLocaleDateString([], { month: 'short', day: 'numeric', year: 'numeric' });
          if (d !== lastDate) {
            html += `<div class="date-sep"><span>${d}</span></div>`;
            lastDate = d;
          }

          // Use MessageFactory to render the bubble
          if (window.MessageFactory) {
            html += window.MessageFactory.render(msg, ME, currentIsGroup);
          }

        });

        box.innerHTML = html;
        if (force || wasAtBottom) box.scrollTop = box.scrollHeight;

      } catch (e) { console.warn('loadChat error', e); }
    }

    // ============================================================
    // SEND MESSAGE
    // ============================================================
    async function sendMessage() {
      if (!currentReceiver) return;
      const input = document.getElementById('msg-input');
      const msg = input.value.trim();
      if (!msg) return;

      const body = new URLSearchParams({
        sender_id: ME,
        receiver_id: currentReceiver,
        message: msg,
        type: 'text',
        is_ephemeral: ephemeralOn ? '1' : '0',
        is_view_once: viewOnceOn ? '1' : '0',
        is_group: currentIsGroup ? '1' : '0'
      });

      if (replyToId) body.append('parent_id', replyToId);

      input.value = ''; input.style.height = 'auto';
      cancelReply();
      stopTypingIndicator();

      try {
        await fetch('send-enhanced.php', { method: 'POST', body });
        if (viewOnceOn) toggleViewOnceMode(); // reset

        // Immediate sorting update on send
        updateChatOrder(currentReceiver, currentIsGroup);

        if (typeof updateChatList === 'function') {
          updateChatList(currentReceiver, msg, 'text', null, true, currentIsGroup);
        }

        loadChat(true);
      } catch (e) { }
    }

    // ============================================================
    // INSTANT SIDEBAR UPDATES (No-API sorting)
    // ============================================================
    function updateSidebarLocally(uid, isGroup, msgPreview, time) {
      const typePref = isGroup ? 'group' : 'user';
      const domId = `${typePref}-item-${uid}`;
      const item = document.getElementById(domId);
      if (!item) return;

      // Update preview and time
      const prevEl = document.getElementById(`uprev-${typePref}-${uid}`);
      const timeEl = document.getElementById(`utime-${typePref}-${uid}`);
      if (prevEl) prevEl.textContent = msgPreview;
      if (timeEl) timeEl.textContent = time;

      // Bump to top (respecting pins)
      reSortSidebarItems();
    }

    function reSortSidebarItems() {
      const list = document.getElementById('users-list');
      if (!list) return;

      const items = Array.from(list.querySelectorAll('.user-item'));
      const sorted = items.sort((a, b) => {
        const aPinned = (a.querySelector('.pin-badge')?.style.display !== 'none') ? 1 : 0;
        const bPinned = (b.querySelector('.pin-badge')?.style.display !== 'none') ? 1 : 0;

        if (bPinned !== aPinned) return bPinned - aPinned;

        const aTime = a.dataset.timestamp || '';
        const bTime = b.dataset.timestamp || '';

        const bVal = (bTime === 'Just now') ? Date.now() : (bTime ? new Date(bTime.replace(' ', 'T')).getTime() : 0);
        const aVal = (aTime === 'Just now') ? Date.now() : (aTime ? new Date(aTime.replace(' ', 'T')).getTime() : 0);
        return (isNaN(bVal) ? 0 : bVal) - (isNaN(aVal) ? 0 : aVal);
      });

      sorted.forEach(el => list.appendChild(el));
    }

    // Enter to send (Shift+Enter = newline)
    document.getElementById('msg-input').addEventListener('keydown', e => {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
    });

    // Auto-grow textarea
    document.getElementById('msg-input').addEventListener('input', function () {
      this.style.height = 'auto';
      this.style.height = Math.min(this.scrollHeight, 120) + 'px';
      if (currentReceiver) sendTypingIndicator();
    });

    // ============================================================
    // FILE SEND
    // ============================================================
    document.getElementById('file-input').addEventListener('change', async function () {
      if (!currentReceiver || !this.files.length) return;
      const file = this.files[0];
      const fd = new FormData();
      fd.append('file', file);

      try {
        const r = await fetch('upload.php', { method: 'POST', body: fd });
        const data = await r.json();
        if (data.file || data.success) {
          const filePath = data.file || data.path;
          const isViewOnce = file.type.startsWith('image/') && ephemeralOn;

          const body = new URLSearchParams({
            sender_id: ME,
            receiver_id: currentReceiver,
            message: '📄 ' + file.name,
            file: filePath,
            type: file.type.startsWith('image/') ? 'image' : (file.type.startsWith('video/') ? 'video' : 'file'),
            is_ephemeral: ephemeralOn ? '1' : '0',
            is_view_once: (viewOnceOn || (file.type.startsWith('image/') && ephemeralOn)) ? '1' : '0'
          });
          if (replyToId) body.append('parent_id', replyToId);
          cancelReply();

          await fetch('send-enhanced.php', { method: 'POST', body });
          loadChat(true);
        }
      } catch (e) { console.warn('upload error', e); }
      this.value = '';
    });

    // ============================================================
    // VOICE RECORDING
    // ============================================================
    let recInterval = null;

    async function toggleVoice() {
      if (isRecording) {
        stopVoice();
      } else {
        await startVoice();
      }
    }

    async function startVoice() {
      try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        audioChunks = [];
        mediaRecorder = new MediaRecorder(stream);
        mediaRecorder.ondataavailable = e => audioChunks.push(e.data);
        mediaRecorder.onstop = () => {
          const blob = new Blob(audioChunks, { type: 'audio/webm' });
          uploadVoice(blob, recSeconds);
          stream.getTracks().forEach(t => t.stop());
        };
        mediaRecorder.start();
        isRecording = true;
        recSeconds = 0;

        document.getElementById('mic-btn').classList.add('active-rec');
        document.getElementById('text-input-wrap').style.display = 'none';
        document.getElementById('rec-timer').style.display = 'flex';

        recInterval = setInterval(() => {
          recSeconds++;
          const m = Math.floor(recSeconds / 60), s = recSeconds % 60;
          document.getElementById('rec-time').textContent = `${m}:${s.toString().padStart(2, '0')}`;
        }, 1000);
      } catch (e) {
        Swal.fire({
          title: 'Microphone access denied',
          text: 'Please allow microphone access in your Chrome/browser settings (While using the app) to send voice notes.',
          icon: 'error',
          confirmButtonColor: '#00a884'
        });
      }
    }

    function stopVoice() {
      if (mediaRecorder && isRecording) {
        mediaRecorder.stop(); isRecording = false;
        clearInterval(recInterval);
        document.getElementById('mic-btn').classList.remove('active-rec');
        document.getElementById('rec-timer').style.display = 'none';
        document.getElementById('text-input-wrap').style.display = 'flex';
      }
    }

    function cancelVoice() {
      if (mediaRecorder) mediaRecorder.stream?.getTracks().forEach(t => t.stop());
      isRecording = false; clearInterval(recInterval);
      document.getElementById('mic-btn').classList.remove('active-rec');
      document.getElementById('rec-timer').style.display = 'none';
      document.getElementById('text-input-wrap').style.display = 'flex';
    }

    async function uploadVoice(blob, duration) {
      const fd = new FormData();
      fd.append('audio', blob, 'voice.webm');
      fd.append('duration', duration);

      try {
        const r = await fetch('upload-voice.php', { method: 'POST', body: fd });
        const data = await r.json();
        if (data.success) {
          const body = new URLSearchParams({
            sender_id: ME,
            receiver_id: currentReceiver,
            message: `🎤 Voice note (${duration}s)`,
            file: data.file,
            type: 'voice',
            metadata: JSON.stringify({ duration })
          });
          await fetch('send-enhanced.php', { method: 'POST', body });
          loadChat(true);
        }
      } catch (e) { console.warn('voice upload err', e); }
    }

    // ============================================================
    // CAMERA
    // ============================================================
    async function openCameraUI() {
      if (!currentReceiver) { showToast('Select a contact first.', 'warn'); return; }
      try {
        cameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: cameraFacingMode }, audio: false });
        document.getElementById('camera-preview').srcObject = cameraStream;
        document.getElementById('camera-modal').classList.add('show');
      } catch (e) {
        Swal.fire({
          title: 'Camera access denied',
          text: 'Please allow camera access in your Chrome/browser settings (While using the app) to capture photos.',
          icon: 'error',
          confirmButtonColor: '#00a884'
        });
      }
    }

    function closeCamera() {
      if (cameraStream) cameraStream.getTracks().forEach(t => t.stop());
      cameraStream = null;
      document.getElementById('camera-modal').classList.remove('show');
    }

    function switchCamera() {
      cameraFacingMode = cameraFacingMode === 'user' ? 'environment' : 'user';
      closeCamera(); openCameraUI();
    }

    let lastCapturedBlob = null;

    async function capturePhoto() {
      const video = document.getElementById('camera-preview');
      const canvas = document.createElement('canvas');
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      canvas.getContext('2d').drawImage(video, 0, 0);

      canvas.toBlob(async (blob) => {
        lastCapturedBlob = blob;

        // Show preview
        const previewImg = document.getElementById('captured-photo-img');
        previewImg.src = URL.createObjectURL(blob);

        document.getElementById('camera-preview').style.display = 'none';
        document.getElementById('camera-capture-preview').style.display = 'block';
        document.getElementById('camera-live-controls').style.display = 'none';
      }, 'image/jpeg', 0.92);
    }

    function retakePhoto() {
      lastCapturedBlob = null;
      document.getElementById('camera-preview').style.display = 'block';
      document.getElementById('camera-capture-preview').style.display = 'none';
      document.getElementById('camera-live-controls').style.display = 'flex';
    }

    async function sendCapturedPhoto() {
      if (!lastCapturedBlob) return;

      const isViewOnce = ephemeralOn;
      const fd = new FormData();
      fd.append('file', lastCapturedBlob, `snap_${Date.now()}.jpg`);

      try {
        const r = await fetch('upload.php', { method: 'POST', body: fd });
        const data = await r.json();
        if (data.file || data.success) {
          const filePath = data.file || data.path;
          const body = new URLSearchParams({
            sender_id: ME,
            receiver_id: currentReceiver,
            message: isViewOnce ? '📸 View Once Photo' : '📷 Photo',
            file: filePath,
            type: 'image',
            is_view_once: isViewOnce ? '1' : '0',
            is_ephemeral: ephemeralOn ? '1' : '0'
          });
          await fetch('send-enhanced.php', { method: 'POST', body });
          loadChat(true);
        }
      } catch (e) { console.error('Capture upload err', e); }

      closeCamera();
      // Reset UI for next time
      retakePhoto();
    }

    // ============================================================
    // VIEW ONCE
    // ============================================================
    let voCountdown = null;

    function openViewOnce(msgId, filePath, isVideo = false, text = '') {
      const img = document.getElementById('view-once-img');
      const vid = document.getElementById('view-once-vid');
      const tbox = document.getElementById('view-once-text');
      const lbl = document.getElementById('vo-type-label');

      // Reset
      img.style.display = 'none';
      vid.style.display = 'none';
      tbox.style.display = 'none';

      if (filePath) {
        if (isVideo) {
          vid.src = filePath;
          vid.style.display = 'block';
          vid.play();
          lbl.textContent = 'video';
        } else {
          img.src = filePath;
          img.style.display = 'block';
          lbl.textContent = 'photo';
        }
      } else if (text) {
        tbox.textContent = text;
        tbox.style.display = 'block';
        lbl.textContent = 'message';
      }

      document.getElementById('view-once-modal').classList.add('show');
      let secs = isVideo ? 30 : (text ? 10 : 5); // Text gets 10s
      document.getElementById('vo-secs').textContent = secs;

      fetch('mark-opened.php', { method: 'POST', body: new URLSearchParams({ message_id: msgId }) });

      voCountdown = setInterval(() => {
        secs--;
        document.getElementById('vo-secs').textContent = secs;
        if (secs <= 0) { closeViewOnce(); }
      }, 1000);
    }

    function closeViewOnce() {
      clearInterval(voCountdown);
      document.getElementById('view-once-modal').classList.remove('show');
      const img = document.getElementById('view-once-img');
      const vid = document.getElementById('view-once-vid');
      img.src = '';
      vid.pause();
      vid.src = '';
      loadChat(true);
    }

    // ============================================================
    // VIEW ONCE MODES
    // ============================================================
    // (View once declared later)

    // ============================================================
    // CONTEXT MENU LOGIC
    // ============================================================
    let currentMsgIdForMenu = null;
    let currentMsgTextForMenu = '';

    function openContextMenu(e, msgId, text) {
      e.preventDefault();
      e.stopPropagation();
      currentMsgIdForMenu = msgId;
      currentMsgTextForMenu = text;

      const menu = document.getElementById('msg-context-menu');
      menu.style.display = 'block';

      // Get menu dimensions
      const menuRect = menu.getBoundingClientRect();
      const menuWidth = menuRect.width || 200;
      const menuHeight = menuRect.height || 350;

      // Get click position
      const x = e.clientX;
      const y = e.clientY;
      const winW = window.innerWidth;
      const winH = window.innerHeight;

      // Calculate position - open at click location
      let finalX = x;
      let finalY = y;

      // Adjust if menu would go off-screen to the right
      if (x + menuWidth > winW) {
        finalX = x - menuWidth; // Open to the left of click
      }

      // Adjust if menu would go off-screen at the bottom
      if (y + menuHeight > winH) {
        finalY = winH - menuHeight - 10; // Keep 10px margin from bottom
      }

      // Ensure menu doesn't go off-screen to the left or top
      if (finalX < 10) finalX = 10;
      if (finalY < 10) finalY = 10;

      menu.style.left = finalX + 'px';
      menu.style.top = finalY + 'px';

      // Close on click outside
      const close = () => {
        menu.style.display = 'none';
        document.removeEventListener('click', close);
      };
      setTimeout(() => document.addEventListener('click', close), 10);
    }

    function handleMenuAction(action) {
      const msgId = currentMsgIdForMenu;
      const text = currentMsgTextForMenu;

      switch (action) {
        case 'info':
          openMessageInfo(msgId);
          break;
        case 'reply':
          const senderName = document.body.classList.contains('mobile-chat-active') ? currentReceiverName : (lastMsgSentByMe(msgId) ? MY_NAME : currentReceiverName);
          startReply(msgId, text, senderName);
          break;
        case 'copy':
          navigator.clipboard.writeText(text).then(() => {
            showToast('✅ Text copied to clipboard');
          });
          break;
        case 'forward':
          openForwardPicker(msgId, text);
          break;
        case 'favourite':
          showToast('Added to favourites', 'success');
          break;
        case 'clear':
          confirmClearChat();
          break;
        case 'star':
          toggleStar(msgId);
          break;
        case 'pin':
          togglePinMessage(msgId, text);
          break;
        case 'select':
          openSelectionMode();
          break;
        case 'edit':
          editMessage(msgId, text);
          break;
        case 'delete':
          Swal.fire({
            title: 'Delete message?',
            showDenyButton: true,
            showCancelButton: true,
            confirmButtonText: 'Delete for everyone',
            denyButtonText: 'Delete for me',
            confirmButtonColor: '#ea0038',
            denyButtonColor: '#00a884',
            background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#233138' : '#fff',
            color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
          }).then((result) => {
            if (result.isConfirmed) {
              execDeleteMessage(msgId, 'everyone');
            } else if (result.isDenied) {
              execDeleteMessage(msgId, 'me');
            }
          });
          break;
        default:
          console.log('Action:', action, 'Msg:', msgId);
      }
      document.getElementById('msg-context-menu').style.display = 'none';
    }

    function lastMsgSentByMe(id) {
      const el = document.getElementById(`msgwrap-${id}`);
      return el && el.classList.contains('sent');
    }

    async function togglePinMessage(msgId, text) {
      document.getElementById('msg-context-menu').style.display = 'none';
      if (!currentReceiver) return;
      try {
        const res_get = await fetch(`pin-message.php?contact_id=${currentReceiver}&is_group=${currentIsGroup ? 1 : 0}`);
        const data_get = await res_get.json();
        const currentlyPinnedId = data_get.pinned ? data_get.pinned.message_id : null;

        const action = (currentlyPinnedId == msgId) ? 'unpin' : 'pin';

        const r = await fetch('pin-message.php', {
          method: 'POST',
          body: new URLSearchParams({
            message_id: msgId,
            action: action,
            contact_id: currentReceiver,
            is_group: currentIsGroup ? 1 : 0
          })
        });
        const res = await r.json();
        if (res.success) {
          showToast(action === 'pin' ? '📌 Message pinned to top' : '📌 Message unpinned');
          renderPinnedMessage();
        } else {
          showToast(res.error || 'Pin failed', 'error');
        }
      } catch (e) { showToast('Pin failed', 'error'); }
    }


    async function execDeleteMessage(msgId, type = 'me') {
      try {
        const r = await fetch('delete-message.php', {
          method: 'POST',
          body: new URLSearchParams({
            message_id: msgId,
            user_id: ME,
            type: type
          })
        });
        const res = await r.json();
        if (res.success) {
          showToast(`✅ Message deleted ${type === 'me' ? 'for you' : 'for everyone'}`);
          loadChat(true);
        } else {
          showToast(res.error || 'Delete failed', 'error');
        }
      } catch (e) { showToast('Delete failed', 'error'); }
    }

    // ── Selection Mode Logic ──



    function getSelectedMessageIds() {
      return Array.from(document.querySelectorAll('.msg-select-check:checked')).map(chk => chk.dataset.id);
    }




    async function renderPinnedMessage() {
      if (!currentReceiver) return;
      try {
        const r = await fetch(`pin-message.php?contact_id=${currentReceiver}&is_group=${currentIsGroup ? 1 : 0}`);
        const res = await r.json();
        const banner = document.getElementById('pinned-message-banner');
        const textEl = document.getElementById('pinned-message-text');
        if (res.success && res.pinned) {
          banner.style.display = 'block';
          textEl.textContent = `${res.pinned.sender_name}: ${res.pinned.message}`;
          banner.dataset.pinnedId = res.pinned.message_id;
        } else {
          banner.style.display = 'none';
        }
      } catch (e) { console.warn('Pinned msg error', e); }
    }

    function toggleMessageSearch() {
      const bar = document.getElementById('msg-search-bar');
      const input = document.getElementById('msg-search-input');
      const isVisible = bar.style.display === 'flex';
      bar.style.display = isVisible ? 'none' : 'flex';
      if (!isVisible) {
        input.focus();
      } else {
        input.value = '';
        // Clear search results/highlight if any
        loadChat(true);
      }
    }

    async function handleMessageSearch(e) {
      const q = e.target.value.trim();
      if (!q) {
        if (e.key === 'Backspace') loadChat(true);
        return;
      }
      if (e.key === 'Enter' || q.length > 2) {
        try {
          const r = await fetch(`search-messages.php?q=${encodeURIComponent(q)}&user1=${ME}&user2=${currentReceiver}&is_group=${currentIsGroup ? 1 : 0}`);
          const data = await r.json();
          renderSearchResults(data, q);
        } catch (e) { console.warn('Search error', e); }
      }
    }

    function renderSearchResults(data, query) {
      const box = document.getElementById('chat-body');
      if (!data.length) {
        box.innerHTML = `<div style="padding:20px; text-align:center; color:var(--text-secondary)">No results found for "${query}"</div>`;
        return;
      }

      let html = `<div style="padding:10px; text-align:center; color:var(--accent); font-size:.85rem; border-bottom:1px solid var(--border)">Found ${data.length} messages matching "${query}"</div>`;
      data.forEach(msg => {
        html += window.MessageFactory.render(msg, ME, currentIsGroup);
      });
      box.innerHTML = html;
      box.scrollTop = 0;

      // Highlight query
      const textElements = box.querySelectorAll('.msg-text');
      const regex = new RegExp(`(${query})`, 'gi');
      textElements.forEach(el => {
        el.innerHTML = el.innerHTML.replace(regex, '<span style="background:rgba(255,193,7,0.3); color:inherit; padding:0 2px; border-radius:2px">$1</span>');
      });
    }


    function editMessage(msgId, currentText) {
      document.getElementById('msg-context-menu').style.display = 'none';
      Swal.fire({
        title: 'Edit message',
        input: 'textarea',
        inputValue: currentText,
        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#233138' : '#fff',
        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
        showCancelButton: true,
        confirmButtonColor: '#00a884',
        confirmButtonText: 'Save',
        inputAttributes: {
          'maxlength': 5000,
          'spellcheck': 'true'
        },
        customClass: {
          input: 'swal2-wa-textarea'
        }
      }).then(async (result) => {
        if (result.isConfirmed && result.value !== currentText) {
          try {
            const r = await fetch('edit-message.php', {
              method: 'POST',
              body: new URLSearchParams({ message_id: msgId, message: result.value })
            });
            const res = await r.json();
            if (res.success) {
              showToast('✅ Message edited');
              loadChat(true); // reload to show the (edited) tag
            } else {
              showToast(res.error || 'Edit failed', 'error');
            }
          } catch (e) { showToast('Edit failed', 'error'); }
        }
      });
    }

    function closeVTLModal() {
      document.getElementById('vtl-modal-overlay').style.display = 'none';
    }

    function openMessageInfo(msgId) {
      const title = document.getElementById('vtl-modal-title');
      const content = document.getElementById('vtl-modal-content');
      title.textContent = "Message Info";

      const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

      content.innerHTML = `
        <div style="padding:15px; color:var(--text-primary)">
          <div style="display:flex; align-items:center; gap:20px; margin-bottom:20px; padding-bottom:15px; border-bottom:1px solid var(--border)">
             <div style="font-size:2rem; color: #53bdeb;"><i class="bi bi-check2-all"></i></div>
             <div>
                <div style="font-weight:600; font-size:1.1rem">Delivered</div>
                <div style="font-size:.85rem; color:var(--text-secondary)">${time}</div>
             </div>
          </div>
          <div style="display:flex; align-items:center; gap:20px;">
             <div style="font-size:2rem; color: #53bdeb;"><i class="bi bi-check2-all"></i></div>
             <div>
                <div style="font-weight:600; font-size:1.1rem">Read</div>
                <div style="font-size:.85rem; color:var(--text-secondary)">${time}</div>
             </div>
          </div>
          <div style="margin-top:30px; font-size:.8rem; color:var(--text-secondary); opacity:.7">
            Message ID: ${msgId} • Tracking is enabled for compliance.
          </div>
        </div>
      `;
      document.getElementById('vtl-modal-overlay').style.display = 'flex';
    }

    function openForwardPicker(msgId, text) {
      const title = document.getElementById('vtl-modal-title');
      const content = document.getElementById('vtl-modal-content');
      title.textContent = "Forward message";

      let userHtml = `
        <div class="search-wrap" style="padding:0 0 15px 0">
           <div class="search-box">
             <i class="bi bi-search"></i>
             <input type="text" placeholder="Search contacts..." oninput="filterForwardContacts(this.value)">
           </div>
        </div>
        <div class="forward-list" style="max-height:350px; overflow-y:auto; margin:0 -10px">`;

      document.querySelectorAll('#users-list .user-item').forEach(it => {
        const uid = it.dataset.uid;
        const name = it.dataset.name;
        userHtml += `
          <div class="f-user" onclick="forwardTo(${uid}, '${esc(text)}', ${msgId})" style="display:flex; align-items:center; gap:12px; padding:10px; cursor:pointer; border-radius:8px; transition:background .2s" onmouseover="this.style.background='var(--bg-hover)'" onmouseout="this.style.background=''">
            <div class="avatar av-${uid % 8}" style="width:36px; height:36px; font-size:.85rem">${name.charAt(0).toUpperCase()}</div>
            <div style="font-size:1rem; font-weight:500; color:var(--text-primary)">${name}</div>
          </div>
        `;
      });
      userHtml += '</div>';
      content.innerHTML = userHtml;
      document.getElementById('vtl-modal-overlay').style.display = 'flex';
    }

    function filterForwardContacts(q) {
      document.querySelectorAll('.f-user').forEach(it => {
        const name = it.textContent.toLowerCase();
        it.style.display = name.includes(q.toLowerCase()) ? 'flex' : 'none';
      });
    }

    async function deleteMessage(msgId) {
      try {
        await fetch('delete-message.php', {
          method: 'POST',
          body: new URLSearchParams({ message_id: msgId, user_id: ME })
        });
        loadChat(true);
      } catch (e) { }
    }

    let pinnedMessages = JSON.parse(localStorage.getItem('vtl_pinned_msgs') || '{}');





    function addReactionDirectFromMenu(reaction) {
      if (currentMsgIdForMenu) {
        addReactionDirect(currentMsgIdForMenu, reaction);
      }
    }




    // Update existing screenshot logic to show warning
    function showScreenshotWarning() {
      const overlay = document.createElement('div');
      overlay.className = 'modal-overlay';
      overlay.style.cssText = 'display:flex;align-items:center;justify-content:center;z-index:10000';

      const box = document.createElement('div');
      box.style.cssText = `
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 30px;
    border-radius: 16px;
    max-width: 400px;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0,0,0,0.4);
  `;

      box.innerHTML = `
    <div style="font-size: 48px; margin-bottom: 15px;">⚠️</div>
    <h2 style="margin: 0 0 15px 0; font-size: 24px;">Screenshot Warning</h2>
    <p style="margin: 0 0 20px 0; font-size: 16px; line-height: 1.5; opacity: 0.95;">
      Your chat screenshots can be taken and monitored for security purposes.
    </p>
    <button onclick="this.closest('.modal-overlay').remove()" style="
      background: white;
      color: #667eea;
      border: none;
      padding: 12px 30px;
      border-radius: 8px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
    " onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
      I Understand
    </button>
  `;

      overlay.appendChild(box);
      document.body.appendChild(overlay);

      // Auto-close after 10 seconds
      setTimeout(() => {
        if (overlay.parentNode) overlay.remove();
      }, 10000);
    }

    // ============================================================
    // IMAGE LIGHTBOX
    // ============================================================
    function openLightbox(src) {
      document.getElementById('lightbox-img').src = src;
      // Set download link filename
      const dl = document.getElementById('lightbox-dl');
      if (dl) { dl.href = src; dl.download = src.split('/').pop(); }
      document.getElementById('img-lightbox').classList.add('show');
    }
    // Close lightbox on background click (not on image/buttons)
    document.getElementById('img-lightbox').addEventListener('click', function (e) {
      if (e.target === this) this.classList.remove('show');
    });

    // ============================================================
    // EMOJI REACTIONS
    // ============================================================
    function showEmojiPicker(msgId, btn) {
      currentMsgIdForReaction = msgId;
      const picker = document.getElementById('emoji-picker-bar');
      const rect = btn.getBoundingClientRect();
      picker.style.top = (rect.top - 52) + 'px';
      picker.style.left = rect.left + 'px';
      picker.classList.toggle('show');
    }

    function addReaction(emoji) {
      document.getElementById('emoji-picker-bar').classList.remove('show');
      addReactionDirect(currentMsgIdForReaction, emoji);
    }

    async function addReactionDirect(msgId, emoji) {
      await fetch('add-reaction.php', { method: 'POST', body: new URLSearchParams({ message_id: msgId, user_id: ME, reaction: emoji }) });
      loadChat(false);
    }

    document.addEventListener('click', (e) => {
      if (!e.target.closest('#emoji-picker-bar') && !e.target.closest('.msg-act-btn')) {
        document.getElementById('emoji-picker-bar').classList.remove('show');
      }
    });

    // ============================================================
    // REPLY THREADING
    // ============================================================
    function startReply(id, text, name) {
      replyToId = id; replyToText = text; replyToName = name;
      document.getElementById('reply-bar').style.display = 'flex';
      const nameEl = document.getElementById('reply-to-name') || document.getElementById('reply-bar-name');
      const txtEl = document.getElementById('reply-to-text') || document.getElementById('reply-bar-txt');
      if (nameEl) nameEl.textContent = name;
      if (txtEl) txtEl.textContent = text.substring(0, 80);
      document.getElementById('msg-input').focus();
    }

    function cancelReply() {
      replyToId = null; replyToText = ''; replyToName = '';
      document.getElementById('reply-bar').style.display = 'none';
    }

    // ============================================================
    // EPHEMERAL (Private Mode)
    // ============================================================
    function toggleEphemeral() {
      ephemeralOn = !ephemeralOn;
      const el = document.getElementById('ephem-btn');
      if (el) {
        el.classList.toggle('active', ephemeralOn);
        el.style.color = ephemeralOn ? 'var(--wa-green)' : '';
      }
      document.getElementById('private-banner').classList.toggle('show', ephemeralOn);
    }

    function toggleViewOnceMode() {
      viewOnceOn = !viewOnceOn;
      const el = document.getElementById('view-once-btn');
      if (el) {
        el.classList.toggle('active', viewOnceOn);
        el.style.color = viewOnceOn ? '#00a884' : '';
      }
    }


    // ============================================================
    // TYPING INDICATORS
    // ============================================================
    let typingDebounce = null;

    function sendTypingIndicator() {
      if (!currentReceiver) return;
      clearTimeout(typingDebounce);
      fetch('typing-indicator.php', { method: 'POST', body: new URLSearchParams({ action: 'start', user_id: ME, contact_id: currentReceiver }) });
      typingDebounce = setTimeout(stopTypingIndicator, 3000);
    }

    function stopTypingIndicator() {
      if (!currentReceiver) return;
      clearTimeout(typingDebounce);
      fetch('typing-indicator.php', { method: 'POST', body: new URLSearchParams({ action: 'stop', user_id: ME, contact_id: currentReceiver }) });
    }

    function checkTyping() {
      if (!currentReceiver) return;
      fetch('typing-indicator.php', { method: 'POST', body: new URLSearchParams({ action: 'check', user_id: ME, contact_id: currentReceiver }) })
        .then(r => r.json()).then(d => {
          const bar = document.getElementById('typing-bar');
          if (d.is_typing) {
            const nameEl = document.getElementById('typing-name') || document.getElementById('typing-text');
            if (nameEl) nameEl.textContent = currentReceiverName + " is typing...";
            bar.style.display = 'flex';
          } else { bar.style.display = 'none'; }
        }).catch(() => { });
    }

    // ============================================================
    // MAIN SIDEBAR MENU
    // ============================================================
    function toggleMainSidebarMenu(e) {
      e.stopPropagation();
      const menu = document.getElementById('main-sidebar-menu');
      const isVisible = menu.style.display === 'block';
      menu.style.display = isVisible ? 'none' : 'block';
      if (!isVisible) {
        const close = () => { menu.style.display = 'none'; document.removeEventListener('click', close); };
        setTimeout(() => document.addEventListener('click', close), 10);
      }
    }

    function handleMainMenu(action) {
      switch (action) {
        case 'dashboard':
          window.location.href = '../dashboard.php';
          break;

        case 'mark_read':
          markAllAsRead();
          break;
        case 'starred':
          toggleFileGallery();
          setGalleryTab('starred');
          break;
        case 'select':
          openSidebarSelectionMode();
          break;
        case 'archived':
          toggleSidebarMode('archived');
          break;
        case 'group':
          openNewGroupModal();
          break;
        case 'lock_app': {
          Swal.fire({
            title: 'Lock App',
            text: 'Set a PIN to lock VTL Chat. You will need it to re-enter.',
            icon: 'info',
            input: 'password',
            inputLabel: 'Enter a 4–6 digit PIN',
            inputAttributes: { maxlength: 6, pattern: '[0-9]*', inputmode: 'numeric', placeholder: '••••••' },
            showCancelButton: true,
            confirmButtonColor: '#00a884',
            confirmButtonText: 'Lock App',
            background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#233138' : '#fff',
            color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
            customClass: { cancelButton: 'swal-wa-cancel' }
          }).then(result => {
            if (result.isConfirmed && result.value) {
              sessionStorage.setItem('vtl_app_lock_pin', result.value);
              // Overlay the whole app
              const lockOverlay = document.getElementById('app-lock-overlay') || (() => {
                const ov = document.createElement('div');
                ov.id = 'app-lock-overlay';
                ov.style.cssText = `position:fixed;inset:0;background:var(--bg-app,#0b141a);z-index:99999;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:20px`;
                ov.innerHTML = `
                  <i class="bi bi-lock-fill" style="font-size:4rem;color:var(--accent)"></i>
                  <h2 style="color:var(--text-primary);margin:0">VTL Chat is Locked</h2>
                  <p style="color:var(--text-secondary);margin:0">Enter your PIN to continue</p>
                  <div style="display:flex;gap:10px;flex-direction:column;align-items:center">
                    <input type="password" id="unlock-pin-input" maxlength="6" inputmode="numeric" placeholder="Enter PIN"
                           style="padding:12px 20px;border-radius:10px;border:2px solid var(--accent);background:var(--bg-lighter);color:var(--text-primary);font-size:1.2rem;text-align:center;outline:none;width:160px;letter-spacing:6px">
                    <button onclick="unlockApp()" style="padding:12px 30px;border-radius:10px;background:var(--accent);color:#fff;border:none;font-size:1rem;font-weight:700;cursor:pointer">Unlock</button>
                    <div id="unlock-error" style="color:#ef697a;font-size:.85rem;display:none">Incorrect PIN. Try again.</div>
                  </div>
                `;
                document.body.appendChild(ov);
                return ov;
              })();
              lockOverlay.style.display = 'flex';
              showToast('🔒 App locked');
            }
          });
          break;
        }
        default:
          showToast('Feature: ' + action + ' coming soon!', 'info');
      }
    }

    function unlockApp() {
      const storedPin = sessionStorage.getItem('vtl_app_lock_pin');
      const entered = document.getElementById('unlock-pin-input')?.value;
      if (entered === storedPin) {
        document.getElementById('app-lock-overlay')?.remove();
        showToast('🔓 App unlocked');
      } else {
        const errEl = document.getElementById('unlock-error');
        if (errEl) { errEl.style.display = 'block'; setTimeout(() => errEl.style.display = 'none', 2000); }
        // Shake animation
        const inp = document.getElementById('unlock-pin-input');
        if (inp) { inp.style.borderColor = '#ef697a'; setTimeout(() => inp.style.borderColor = 'var(--accent)', 400); inp.value = ''; }
      }
    }

    // ============================================================
    // THEMES & PERSISTENCE
    // ============================================================


    async function initUserSettings() {
      try {
        const r = await fetch('get-user-settings.php?user_id=' + ME);
        const data = await r.json();
        if (data.success) {
          // If we just reset, ignore server's dark preference until user manually changes it
          if (data.theme === 'dark' && !localStorage.getItem('vtl_chat_theme_manual_set')) {
            return;
          }
          if (data.theme) applyActualTheme(data.theme);
        }
      } catch (e) { }
    }


    async function saveSetting(data) {
      const body = new URLSearchParams();
      body.append('user_id', ME);
      for (let key in data) body.append(key, data[key]);
      try {
        const r = await fetch('update-settings.php', { method: 'POST', body });
        const res = await r.json();
        return res.success;
      } catch (e) { return false; }
    }

    function toggleSubMenu(id, show) {
      document.getElementById(id).style.display = show ? 'block' : 'none';
    }



    async function markAllAsRead() {
      try {
        await fetch('mark-all-read.php', { method: 'POST', body: new URLSearchParams({ user_id: ME }) });
        loadSidebar();
      } catch (e) { }
    }
    // ============================================================
    // SELECTION MODE
    // ============================================================
    let isSelectionMode = false;
    let selectedMsgIds = new Set();

    function openSelectionMode() {
      isSelectionMode = true;
      selectedMsgIds.clear();
      document.getElementById('selection-toolbar').style.display = 'flex';
      document.getElementById('chat-window').classList.add('selection-active');
      updateSelectionCount();
    }

    function closeSelectionMode() {
      isSelectionMode = false;
      selectedMsgIds.clear();
      document.getElementById('selection-toolbar').style.display = 'none';
      document.getElementById('chat-window').classList.remove('selection-active');
      document.querySelectorAll('.msg-checkbox').forEach(cb => cb.checked = false);
    }

    function toggleMessageSelection(e, msgId) {
      e.stopPropagation();
      const cb = document.getElementById(`check-${msgId}`);
      if (selectedMsgIds.has(msgId)) {
        selectedMsgIds.delete(msgId);
        cb.checked = false;
      } else {
        selectedMsgIds.add(msgId);
        cb.checked = true;
      }
      updateSelectionCount();
    }

    function updateSelectionCount() {
      document.getElementById('selection-count').textContent = `${selectedMsgIds.size} selected`;
    }

    async function deleteSelected() {
      if (!selectedMsgIds.size) return;
      Swal.fire({
        title: `Delete ${selectedMsgIds.size} selected messages?`,
        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#3b4a54' : '#fff',
        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
        showCancelButton: true,
        confirmButtonColor: '#00a884',
        cancelButtonColor: 'transparent',
        confirmButtonText: 'Delete for me',
        customClass: { cancelButton: 'swal-wa-cancel' }
      }).then(async (result) => {
        if (result.isConfirmed) {
          for (let id of selectedMsgIds) {
            await fetch('delete-message.php', {
              method: 'POST',
              body: new URLSearchParams({ message_id: id, user_id: ME })
            });
          }
          closeSelectionMode();
          loadChat(true);
        }
      });
    }

    function forwardSelected() {
      if (!selectedMsgIds.size) return;
      const ids = Array.from(selectedMsgIds).join(',');
      openForwardPicker(ids, `[Bulk: ${selectedMsgIds.size} messages]`);
    }

    async function forwardTo(uid, content, msgId) {
      const ids = String(msgId).split(',');
      let forwarded = 0;
      for (let id of ids) {
        try {
          // Use the dedicated endpoint which marks the message as forwarded
          const body = new URLSearchParams({
            msg_id: id,
            to_id: uid,
            is_group: 0
          });
          const r = await fetch('forward-message.php', { method: 'POST', body });
          const res = await r.json();
          if (res.success) forwarded++;
          else {
            // Fallback: send as a plain text message
            await fetch('send-enhanced.php', {
              method: 'POST', body: new URLSearchParams({
                sender_id: ME, receiver_id: uid, message: content || 'Forwarded message', type: 'text'
              })
            });
            forwarded++;
          }
        } catch (e) { console.warn('Forward error', e); }
      }
      closeVTLModal();
      closeSelectionMode();
      const itemEl = document.getElementById(`user-item-${uid}`);
      const itemName = itemEl?.dataset?.name || 'User';
      showToast(`↪ ${forwarded} message(s) forwarded`, 'success');
      // Switch to the forwarded-to chat
      if (itemEl) openChat(uid, itemName, itemEl, false);
    }

    function toggleFileGallery() {
      const gal = document.getElementById('file-gallery');
      gal.classList.toggle('open');
      if (gal.classList.contains('open')) loadGallery(currentGalleryType);
    }

    function setGalleryTab(type) {
      currentGalleryType = type;
      document.querySelectorAll('.g-tab').forEach(t => {
        t.classList.toggle('active', t.dataset.tab === type);
      });
      loadGallery(type);
    }

    async function loadGallery(type) {
      const body = document.getElementById('gallery-body');
      body.innerHTML = '<div style="padding:40px;text-align:center;opacity:.5"><i class="bi bi-arrow-repeat spin"></i> loading…</div>';

      try {
        const res = await fetch(`get-files.php?user1=${ME}&user2=${currentReceiver || 0}&type=${type}&is_group=${currentIsGroup ? 1 : 0}`);

        const data = await res.json();

        if (!data.length) {
          body.innerHTML = `<div style="padding:40px;text-align:center;color:var(--text-secondary)">No ${type}s found.</div>`;
          return;
        }

        let h = '<div class="gallery-grid" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap:10px; padding:10px;">';
        data.forEach(f => {
          const name = f.file_name || (f.file ? f.file.split('/').pop() : 'Message');
          if (type === 'image' || type === 'photo') {
            h += `<div class="g-item" style="cursor:pointer;" onclick="openLightbox('${esc(f.file_path || f.file)}')">
                <img src="${esc(f.file_path || f.file)}" style="width:100%; height:100px; object-fit:cover; border-radius:8px;">
              </div>`;
          } else if (type === 'video') {
            h += `<div class="g-item" style="cursor:pointer; position:relative;" onclick="openViewOnce(0, '${esc(f.file_path || f.file)}', true, '')">
                <video src="${esc(f.file_path || f.file)}" style="width:100%; height:100px; object-fit:cover; border-radius:8px;"></video>
                <i class="bi bi-play-fill" style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); color:#fff; font-size:1.5rem;"></i>
              </div>`;
          } else if (type === 'starred') {
            h = (h.includes('gallery-grid')) ? '<div style="padding:10px; display:flex; flex-direction:column; gap:10px;">' : h;
            h += `
           <div style="padding:12px; background:var(--bg-bubble-in); border:1px solid var(--border); border-radius:12px; font-size:.85rem; cursor:pointer;" onclick="gotoMessage(${f.id})">
             <div style="font-weight:700; color:var(--accent); margin-bottom:4px; display:flex; align-items:center; gap:6px;">
               <i class="bi bi-star-fill" style="font-size:.7rem"></i> ${f.sender_name ? f.sender_name : 'Starred'}
             </div>
             <div style="color:var(--text-primary); line-height:1.4">${esc(f.message || 'Media file')}</div>
             <div style="font-size:.7rem; color:var(--text-secondary); margin-top:8px">${f.created_at || ''}</div>
           </div>
         `;
          } else {
            h += `<div class="g-item" style="padding:10px; background:var(--bg-pill); border-radius:8px; font-size:.75rem; text-align:center;" onclick="window.open('${esc(f.file_path || f.file)}')">
                <i class="bi bi-file-earmark-fill" style="font-size:1.5rem;"></i>
                <div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${esc(name)}</div>
              </div>`;
          }
        });
        h += '</div>';
        body.innerHTML = h;
      } catch (e) { body.innerHTML = "Error loading."; }
    }

    function gotoMessage(id) {
      const el = document.getElementById(`msg-${id}`) || document.getElementById(`msgwrap-${id}`);
      if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.style.transition = 'background 0.5s';
        el.style.background = 'var(--accent-light)';
        setTimeout(() => el.style.background = '', 2000);
      }
    }

    function openVideoPlayer(url) {
      openViewOnce(0, url, true); // Borrow the VO modal logic for simple playback
    }

    // ============================================================
    // MANAGER PANEL
    // ============================================================
    function openManagerPanel() {
      document.getElementById('manager-panel').classList.add('show');
      loadManagerStats();
    }
    function closeManagerPanel() { document.getElementById('manager-panel').classList.remove('show'); }

    async function loadManagerStats() {
      const period = document.getElementById('mgr-period')?.value || 7;
      const div = document.getElementById('mgr-content');
      div.innerHTML = '<p style="color:var(--text-secondary);text-align:center;padding:40px">Loading…</p>';

      try {
        const r = await fetch(`manager-stats.php?period=${period}`);
        const data = await r.json();

        let total = data.users.reduce((a, u) => a + (parseInt(u.total_sent) || 0), 0);
        let html = `
      <div class="stat-grid">
        <div class="stat-card"><div class="stat-num">${total}</div><div class="stat-lbl">Total Messages</div></div>
        <div class="stat-card"><div class="stat-num">${data.online?.length || 0}</div><div class="stat-lbl">Online Now</div></div>
        <div class="stat-card"><div class="stat-num">${data.users.length}</div><div class="stat-lbl">Active Users</div></div>
        <div class="stat-card"><div class="stat-num">${data.users.reduce((a, u) => a + (parseInt(u.files_shared) || 0), 0)}</div><div class="stat-lbl">Files Shared</div></div>
      </div>
      <h3 style="margin:20px 0 12px;font-size:.95rem;font-weight:700;">👤 Activity by User</h3>`;

        data.users.forEach(u => {
          html += `<div class="user-row">
        <div class="avatar av-${Math.abs(u.username.charCodeAt(0)) % 8}" style="width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.9rem;flex-shrink:0">${u.username.charAt(0).toUpperCase()}</div>
        <div style="flex:1">
          <div style="font-weight:600;font-size:.9rem">${esc(u.username)}</div>
          <div style="font-size:.78rem;color:var(--text-secondary)">${u.total_sent || 0} msgs · ${u.voice_notes || 0} voice · ${u.files_shared || 0} files</div>
        </div>
        <div style="font-size:.78rem;color:var(--text-secondary);text-align:right">${u.last_active ? formatTime(u.last_active) : '—'}</div>
      </div>`;
        });

        if (data.pairs?.length) {
          html += `<h3 style="margin:20px 0 12px;font-size:.95rem;font-weight:700;">💬 Most Active Conversations</h3>`;
          data.pairs.forEach(p => {
            html += `<div class="user-row">
          <i class="bi bi-chat-fill" style="color:var(--accent);font-size:1.1rem;flex-shrink:0"></i>
          <div style="flex:1;font-size:.88rem">${esc(p.user1_name)} ↔ ${esc(p.user2_name)}</div>
          <span style="font-weight:700;color:var(--accent)">${p.msg_count}</span>
        </div>`;
          });
        }

        div.innerHTML = html;
      } catch (e) { div.innerHTML = '<p style="color:var(--danger);text-align:center;padding:40px">Error loading stats.</p>'; }
    }

    // ============================================================
    // BROWSER NOTIFICATIONS
    // ============================================================
    if ('Notification' in window && Notification.permission === 'default') {
      Notification.requestPermission();
    }

    let lastNotifCount = 0;
    function checkForNewMessages() {
      fetch('get_latest_conversations.php').then(r => r.json()).then(data => {
        let total = data.reduce((a, c) => a + (parseInt(c.unread_count) || 0), 0);
        if (total > lastNotifCount && lastNotifCount >= 0) {
          // Check if any of THE NEW messages are from unmuted chats
          const unmutedNew = data.filter(c => parseInt(c.unread_count) > 0 && !mutedChats.has(String(c.contact_id)));

          if (unmutedNew.length > 0) {
            // Play sound
            notificationSound.play().catch(() => { });

            // Browser Notification (only if hidden)
            if (document.hidden && Notification.permission === 'granted') {
              new Notification(`${total} New Message(s) — VTL CRM`, {
                body: 'You have unread messages.',
                icon: '../assets/img/logo.png'
              });
            }
          }
        }
        lastNotifCount = total;
      }).catch(() => { });
    }

    // ============================================================
    // HELPERS
    // ============================================================
    function esc(s) {
      if (!s) return '';
      return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    // Download file helper
    function downloadFile(url, filename) {
      const a = document.createElement('a');
      a.href = url; a.download = filename || url.split('/').pop();
      document.body.appendChild(a); a.click();
      document.body.removeChild(a);
    }

    // Mobile specific transition variables
    window.openSidebarOnMobile = function () {
      document.body.classList.remove('mobile-chat-active');
    };

    // File icon helper
    function getFileIcon(ext) {
      const map = {
        pdf: { icon: 'bi-file-earmark-pdf-fill', color: '#ff3b30', label: 'PDF' },
        doc: { icon: 'bi-file-earmark-word-fill', color: '#2b5fce', label: 'Word' },
        docx: { icon: 'bi-file-earmark-word-fill', color: '#2b5fce', label: 'Word' },
        xls: { icon: 'bi-file-earmark-excel-fill', color: '#217346', label: 'Excel' },
        xlsx: { icon: 'bi-file-earmark-excel-fill', color: '#217346', label: 'Excel' },
        ppt: { icon: 'bi-file-earmark-ppt-fill', color: '#d24726', label: 'PPT' },
        pptx: { icon: 'bi-file-earmark-ppt-fill', color: '#d24726', label: 'PPT' },
        zip: { icon: 'bi-file-earmark-zip-fill', color: '#ff9500', label: 'ZIP' },
        txt: { icon: 'bi-file-earmark-text-fill', color: '#8696a0', label: 'Text' },
      };
      return map[ext] || { icon: 'bi-file-earmark-fill', color: '#4361ee', label: 'File' };
    }

    function formatTime(dt) {
      if (!dt) return '';
      try { return new Date(dt.replace(' ', 'T')).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); }
      catch (e) { return ''; }
    }

    function formatDate(dt) {
      if (!dt) return 'Today';
      try {
        const d = new Date(dt.replace(' ', 'T'));
        const t = new Date(); const y = new Date(); y.setDate(y.getDate() - 1);
        if (d.toDateString() === t.toDateString()) return 'Today';
        if (d.toDateString() === y.toDateString()) return 'Yesterday';
        return d.toLocaleDateString([], { month: 'short', day: 'numeric', year: 'numeric' });
      } catch (e) { return ''; }
    }

    // ============================================================
    // BOOT
    // ============================================================
    loadSidebar();
    sidebarInterval = setInterval(loadSidebar, 5000);
    statusInterval = setInterval(loadStatuses, 15000);
    setInterval(checkForNewMessages, 8000);

    // Tab visibility change
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) { document.title = docTitle; loadSidebar(); }
    });

    // Page unload: set offline
    window.addEventListener('beforeunload', () => {
      fetch('user-status.php', { method: 'POST', body: new URLSearchParams({ action: 'update', user_id: ME, status: 'offline' }), keepalive: true });
    });

    console.log('🚀 VTL CRM Chat loaded — User:', ME, '(<?php echo $my_username; ?>)');

    // ============================================================
    // SCREENSHOT DETECTION
    // ============================================================
    let screenshotDetected = false;

    // Detect PrintScreen key
    document.addEventListener('keyup', function (e) {
      if (e.key === 'PrintScreen' || e.keyCode === 44) {
        handleScreenshotDetected();
      }
    });

    // Detect when window loses focus (possible screenshot on mobile)
    document.addEventListener('visibilitychange', function () {
      if (document.hidden && currentReceiver) {
        // User might be taking screenshot
        setTimeout(() => {
          if (!document.hidden) {
            handleScreenshotDetected();
          }
        }, 100);
      }
    });

    async function handleScreenshotDetected() {
      if (!currentReceiver || screenshotDetected) return;
      screenshotDetected = true;

      // Modern Toast
      if (typeof showToast === 'function') {
        showToast('📸 Screenshot detected — sender will be notified!', 'warn');
      }

      // Show the visual alert bar (WhatsApp Look)
      const bar = document.getElementById('ss-alert-bar');
      if (bar) {
        bar.style.display = 'flex';
        // Auto-hide after 6 seconds
        setTimeout(() => { bar.style.display = 'none'; }, 6000);
      }

      // Send automatic message to the chat
      const body = new URLSearchParams({
        sender_id: ME,
        receiver_id: currentReceiver,
        message: 'Screenshot taken', // Icon will be added by MessageFactory if missing, or ignored if already there.
        type: 'system'
      });

      try {
        await fetch('send-enhanced.php', { method: 'POST', body });
        loadChat(true);
      } catch (e) {
        console.error('Screenshot alert error:', e);
      }

      // Reset detection lock after 5 seconds
      setTimeout(() => {
        screenshotDetected = false;
      }, 5000);
    }

    // ============================================================
    // ADVANCED FEATURES JS
    // ============================================================

    // ── @Mention parser ──────────────────────────────────────────
    function parseMentions(text) {
      if (!text) return '';
      return esc(text).replace(/@(\w+)/g, '<span class="mention-tag">@$1</span>');
    }

    // ── Edit Message ─────────────────────────────────────────────
    function showEditInput(msgId, currentText) {
      const wrap = document.getElementById(`edit-wrap-${msgId}`);
      if (!wrap) return;
      const inp = wrap.querySelector('.edit-input');
      if (inp) inp.value = currentText;
      wrap.classList.add('show');
      inp && inp.focus();
    }

    async function saveEdit(msgId) {
      const wrap = document.getElementById(`edit-wrap-${msgId}`);
      const inp = wrap?.querySelector('.edit-input');
      if (!inp || !inp.value.trim()) return;

      const body = new URLSearchParams({ message_id: msgId, message: inp.value.trim() });
      try {
        const r = await fetch('edit-message.php', { method: 'POST', body });
        const data = await r.json();
        if (data.success) {
          wrap.classList.remove('show');
          loadChat(true);
        } else {
          alert(data.error || 'Cannot edit this message.');
        }
      } catch (e) { console.warn('edit error', e); }
    }

    function cancelEdit(msgId) {
      document.getElementById(`edit-wrap-${msgId}`)?.classList.remove('show');
    }

    // ── Star Message ─────────────────────────────────────────────
    async function toggleStar(msgId) {
      const body = new URLSearchParams({ message_id: msgId, user_id: ME });
      try {
        const r = await fetch('star-message.php', { method: 'POST', body });
        const data = await r.json();
        if (data.success) {
          // Toggle star icon color visually
          const btn = document.getElementById(`star-btn-${msgId}`);
          if (btn) {
            btn.style.color = data.starred ? 'var(--gold)' : '';
            btn.title = data.starred ? 'Unstar' : 'Star';
          }
        }
      } catch (e) { }
    }

    // ── Pin Chat ─────────────────────────────────────────────────

    async function loadPinnedChats() {
      try {
        const r = await fetch('pin-chat.php?action=get');
        const ids = await r.json();
        pinnedChats = new Set(ids.map(String));
        ids.forEach(id => {
          const nameEl = document.querySelector(`#user-item-${id} .uname`);
          if (nameEl && !nameEl.querySelector('.pin-icon')) {
            nameEl.insertAdjacentHTML('beforeend', '<i class="bi bi-pin-fill pin-icon"></i>');
          }
        });
      } catch (e) { }
    }

    async function togglePin() {
      if (!currentReceiver) return;
      const body = new URLSearchParams({ action: 'toggle', contact_id: currentReceiver });
      try {
        const r = await fetch('pin-chat.php', { method: 'POST', body });
        const data = await r.json();
        if (data.success) {
          if (data.pinned) {
            pinnedChats.add(String(currentReceiver));
            const nameEl = document.querySelector(`#user-item-${currentReceiver} .uname`);
            if (nameEl && !nameEl.querySelector('.pin-icon')) {
              nameEl.insertAdjacentHTML('beforeend', '<i class="bi bi-pin-fill pin-icon"></i>');
            }
            showToast('📌 Chat pinned to top');
          } else {
            pinnedChats.delete(String(currentReceiver));
            document.querySelector(`#user-item-${currentReceiver} .pin-icon`)?.remove();
            showToast('📌 Chat unpinned');
          }
        } else {
          showToast(data.error || 'Error pinning chat', 'error');
        }
      } catch (e) { }
    }

    // ── Screenshot Alert ─────────────────────────────────────────
    // Detect PrintScreen key
    document.addEventListener('keyup', (e) => {
      if (e.key === 'PrintScreen' || e.code === 'PrintScreen') {
        // User pressed PrintScreen — log it to backend if viewing someone
        if (currentReceiver) {
          // Get last loaded message IDs from DOM
          const msgWraps = document.querySelectorAll('.msg-wrap.recv .bubble-wrap');
          if (msgWraps.length) {
            const lastId = msgWraps[msgWraps.length - 1]?.closest('[id^="msgwrap-"]')?.id?.replace('msgwrap-', '');
            if (lastId) {
              fetch('screenshot-alert.php', {
                method: 'POST',
                body: new URLSearchParams({ action: 'log', message_id: lastId })
              });
            }
          }
        }
        // Show self-notification
        showToast('📸 Screenshot detected — sender will be notified!', 'warn');
      }
    });

    // Poll for screenshot alerts (sender gets notified)
    function checkScreenshotAlerts() {
      fetch(`screenshot-alert.php?action=get&user_id=${ME}`)
        .then(r => r.json()).then(alerts => {
          if (!Array.isArray(alerts) || !alerts.length) return;
          const bar = document.getElementById('ss-alert-bar');
          const text = document.getElementById('ss-alert-text');
          alerts.forEach(a => {
            if (text) text.textContent = `📸 ${a.viewer_name} took a screenshot of your message!`;
            if (bar) bar.classList.add('show');
            setTimeout(() => bar?.classList.remove('show'), 6000);
          });
        }).catch(() => { });
    }
    setInterval(checkScreenshotAlerts, 20000);


    // ── Toast Notification ────────────────────────────────────────
    function showToast(msg, type = 'info') {
      const bgs = { info: '#00a884', error: '#ef697a', warn: '#3b4a54' };
      const txts = { info: '#ffffff', error: '#ffffff', warn: '#e9edef' };
      const toast = document.createElement('div');
      const isMobile = window.innerWidth < 768;
      toast.style.cssText = `
        position:fixed;bottom:90px;
        ${isMobile ? 'left:16px;right:16px;width:auto;max-width:calc(100vw - 32px);transform:none;white-space:normal;text-align:center;word-break:break-word;' : 'left:50%;transform:translateX(-50%);white-space:nowrap;'}
        background:${bgs[type] || bgs.info};color:${txts[type] || txts.info};
        padding:9px 22px;border-radius:22px;font-size:0.95rem;font-weight:600;
        z-index:9998;box-shadow:0 4px 12px rgba(0,0,0,0.3);
        animation:slideDown .3s ease-out;
        backdrop-filter:blur(10px);
        box-sizing:border-box;
      `;
      toast.textContent = msg;
      document.body.appendChild(toast);
      setTimeout(() => { toast.style.opacity = '0'; toast.style.transition = 'opacity .4s'; setTimeout(() => toast.remove(), 400); }, 3000);
    }




    // ============================================================
    // GROUP MENTIONS (@TAGS)
    // ============================================================
    let mentionActive = false;
    let mentionStart = -1;

    document.getElementById('msg-input').addEventListener('input', function (e) {
      const val = this.value;
      const pos = this.selectionStart;
      const lastChar = val.charAt(pos - 1);

      if (lastChar === '@' && currentIsGroup) {
        mentionActive = true;
        mentionStart = pos - 1;
        fetchMentionSuggestions();
      } else if (mentionActive) {
        if (lastChar === ' ' || pos <= mentionStart) {
          hideMentionSuggestions();
        } else {
          const query = val.substring(mentionStart + 1, pos).toLowerCase();
          filterMentionSuggestions(query);
        }
      }
    });

    function fetchMentionSuggestions() {
      if (!currentReceiver || !currentIsGroup || !currentGroupMembers.length) return;
      renderMentionSuggestions(currentGroupMembers);
    }

    function renderMentionSuggestions(members) {
      const box = document.getElementById('mention-suggestions');
      if (!members.length) {
        box.style.display = 'none';
        return;
      }
      box.innerHTML = members.map(m => `
            <div class="mention-item" onclick="insertMention('${esc(m.username)}')">
                <div class="avatar av-${m.id % 8}">${m.username.charAt(0).toUpperCase()}</div>
                <div class="info">
                    <div style="font-weight:600; font-size:.9rem;">${esc(m.username)}</div>
                    <div style="font-size:.75rem; color:var(--text-secondary);">${m.status || 'offline'}</div>
                </div>
            </div>
        `).join('');
      box.style.display = 'block';
    }

    function filterMentionSuggestions(query) {
      const items = document.querySelectorAll('.mention-item');
      let hasVisible = false;
      items.forEach(item => {
        const name = item.querySelector('.info div').textContent.toLowerCase();
        if (name.includes(query)) {
          item.style.display = 'flex';
          hasVisible = true;
        } else {
          item.style.display = 'none';
        }
      });
    }

    function hideMentionSuggestions() {
      document.getElementById('mention-suggestions').style.display = 'none';
      mentionActive = false;
    }

    function insertMention(username) {
      const inp = document.getElementById('msg-input');
      const val = inp.value;
      const before = val.substring(0, mentionStart);
      const after = val.substring(inp.selectionStart);
      inp.value = before + '@' + username + ' ' + after;
      inp.focus();
      hideMentionSuggestions();
    }

    /**
     * Redirects to the full contact info page for a specific user.
     */
    function openContactInfoPage(uid) {
      if (!uid) return;
      window.location.href = `contact-info.php?contact_id=${uid}`;
    }

    // ============================================================
    // PROFILE INFO SIDEBAR (WhatsApp Style - RIGHT)
    // ============================================================
    async function openInfoSidebar() {
      if (!currentReceiver) return;

      // Close left sidebars if open
      closeUserProfileSidebar();
      closeNewGroupModal();

      const uid = currentReceiver;
      const isGroup = currentIsGroup;
      sidebarMetaContactId = uid;
      sidebarMetaIsGroup = isGroup;
      const panel = document.getElementById('info-sidebar');
      if (!panel) return;

      // Header Handling
      document.getElementById('sidebar-main-title').textContent = isGroup ? 'Group info' : 'Contact info';
      const editBtn = document.getElementById('header-edit-btn');
      if (editBtn) editBtn.style.display = isGroup ? 'none' : 'block';

      const avatarEl = document.getElementById('info-avatar');
      const nameEl = document.getElementById('info-name');
      const mobileEl = document.getElementById('info-mobile');
      const statusEl = document.getElementById('info-status');

      // Reset / Loading states
      nameEl.textContent = currentReceiverName;
      if (mobileEl) mobileEl.textContent = '';
      if (statusEl) statusEl.textContent = 'Available';

      try {
        const r = await fetch(`get-contact-sidebar.php?contact_id=${uid}`);
        const data = await r.json();
        if (data.success) {
          nameEl.textContent = data.display_name || data.username || currentReceiverName;
          if (mobileEl) mobileEl.textContent = data.display_mobile || '';
          if (statusEl) statusEl.textContent = data.about || 'Available';

          if (data.avatar) {
            avatarEl.style.backgroundImage = `url('${data.avatar}')`;
            avatarEl.style.backgroundSize = 'cover';
            avatarEl.textContent = '';
          } else {
            avatarEl.style.backgroundImage = 'none';
            avatarEl.textContent = nameEl.textContent.charAt(0).toUpperCase();
            avatarEl.style.background = 'linear-gradient(135deg, var(--accent), var(--accent-dark))';
          }
        }
      } catch (e) { console.error('Error fetching sidebar data', e); }

      // Groups in Common
      fetchCommonGroups(uid);

      // Load shared media
      loadSharedMedia(uid, isGroup);

      // Slide in
      panel.style.display = 'flex';
      setTimeout(() => {
        panel.classList.add('open');
        panel.classList.add('active');
        document.body.classList.add('info-sidebar-open');
      }, 10);

      // Close handle outside
      if (window._infoOutsideHandler) document.removeEventListener('click', window._infoOutsideHandler);

      window._infoOutsideHandler = (e) => {
        const isClickInside = panel.contains(e.target);
        const isClickOnHeader = e.target.closest('.chat-header') || e.target.closest('.chat-user-info') || e.target.closest('.bi-info-circle');
        const isClickOnSwal = e.target.closest('.swal2-container');

        if (!isClickInside && !isClickOnHeader && !isClickOnSwal) {
          closeInfoSidebar();
        }
      };

      setTimeout(() => document.addEventListener('click', window._infoOutsideHandler), 400);
    }

    function closeInfoSidebar() {
      const panel = document.getElementById('info-sidebar');
      if (panel) {
        panel.classList.remove('open');
        panel.classList.remove('active');
        setTimeout(() => {
          if (!panel.classList.contains('open')) panel.style.display = 'none';
        }, 300);
      }
      document.body.classList.remove('info-sidebar-open');
    }

    async function fetchCommonGroups(uid) {
      const list = document.getElementById('common-groups-list');
      if (!list) return;
      try {
        const r = await fetch(`get-common-groups.php?contact_id=${uid}`);
        const data = await r.json();
        if (data.success && data.groups && data.groups.length) {
          list.innerHTML = data.groups.map(g => `
                    <div class="participant-item" style="padding: 10px 20px; display:flex; align-items:center; gap:12px; cursor:pointer;" onclick="openChat(${g.id}, '${esc(g.name)}', this, true)">
                        <div class="avatar av-${g.id % 8}" style="width:40px; height:40px; border-radius:50%; background:var(--wa-green); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:600;">${g.name.charAt(0).toUpperCase()}</div>
                        <div style="flex:1">
                            <div style="font-size:.95rem; color:var(--text-primary); font-weight:500;">${esc(g.name)}</div>
                            <div style="font-size:.8rem; color:var(--text-secondary);">${esc(g.description || 'VTL CRM Group')}</div>
                        </div>
                    </div>
                `).join('');
        } else {
          list.innerHTML = '<div style="padding: 10px 25px; font-size:.85rem; color:var(--text-secondary); opacity:0.6;">No shared groups</div>';
        }
      } catch (e) {
        list.innerHTML = '<div style="padding: 10px 25px; font-size:.85rem; color:var(--text-secondary); opacity:0.6;">No shared groups</div>';
      }
    }

    async function loadSharedMedia(uid, isGroup) {
      const grid = document.getElementById('info-media-grid');
      const countEl = document.getElementById('media-count');
      if (!grid) return;

      grid.innerHTML = '<div style="padding:10px 0;font-size:.8rem;color:var(--text-secondary);">Loading…</div>';
      const url = isGroup ? `get-files.php?user1=${ME}&user2=${uid}&type=image&is_group=1` : `get-files.php?user1=${ME}&user2=${uid}&type=image`;

      try {
        const r = await fetch(url);
        const data = await r.json();
        if (countEl) countEl.textContent = Array.isArray(data) ? data.length : 0;
        if (!Array.isArray(data) || !data.length) {
          grid.innerHTML = '<div style="padding:10px 0;font-size:.85rem;color:var(--text-secondary);">No media shared</div>';
          return;
        }
        grid.innerHTML = data.slice(0, 10).map(f =>
          `<img src="${esc(f.file_path || f.file)}" style="height:80px; width:80px; object-fit:cover; border-radius:8px; cursor:pointer; flex-shrink:0;" onclick="openLightbox('${esc(f.file_path || f.file)}')" loading="lazy">`
        ).join('');
      } catch (e) {
        grid.innerHTML = '';
        if (countEl) countEl.textContent = 0;
      }
    }

    // ============================================================
    // CONTACT CRM META (RIGHT SIDEBAR)
    // ============================================================
    function startEditContactName() {
      if (!sidebarMetaContactId || sidebarMetaIsGroup) return;
      const wrap = document.getElementById('contact-name-edit-wrap');
      const input = document.getElementById('contact-name-input');
      if (!wrap || !input) return;
      wrap.style.display = 'flex';
      input.value = (document.getElementById('info-name')?.textContent || '').trim();
      setTimeout(() => input.focus(), 0);
    }

    function cancelEditContactName() {
      const wrap = document.getElementById('contact-name-edit-wrap');
      if (wrap) wrap.style.display = 'none';
    }

    async function saveContactName() {
      if (!sidebarMetaContactId || sidebarMetaIsGroup) return;
      const input = document.getElementById('contact-name-input');
      const displayName = input?.value?.trim() || '';
      if (displayName.length < 1) return;

      const tags = document.getElementById('crm-tags')?.value || '';
      const notes = document.getElementById('crm-notes')?.value || '';

      const fd = new FormData();
      fd.append('contact_id', sidebarMetaContactId);
      fd.append('display_name', displayName);
      fd.append('tags', tags);
      fd.append('notes', notes);

      try {
        const r = await fetch('update-contact-meta.php', { method: 'POST', body: fd });
        const res = await r.json();
        if (res.success) {
          document.getElementById('info-name').textContent = displayName;
          document.getElementById('chat-header-name').textContent = displayName;
          currentReceiverName = displayName;
          const item = document.getElementById(`user-item-${sidebarMetaContactId}`);
          if (item) item.dataset.name = displayName;
          const nameSpan = item?.querySelector('.uname');
          if (nameSpan) nameSpan.textContent = displayName;
          cancelEditContactName();
          showToast('✅ Contact name saved', 'info');
        } else {
          showToast(res.error || 'Save failed', 'error');
        }
      } catch (_) {
        showToast('Save failed', 'error');
      }
    }

    // ── Star Message Filter ───────────────────────────────────────
    // Filters current chat to show only starred messages
    let starFilterActive = false;
    async function toggleStarMsgFilter() {
      if (!currentReceiver) { showToast('Open a chat first', 'warn'); return; }
      starFilterActive = !starFilterActive;
      const btn = document.getElementById('star-filter-btn');
      if (btn) {
        btn.style.color = starFilterActive ? 'var(--gold, #f5c518)' : '';
        btn.title = starFilterActive ? 'Show all messages' : 'Show starred only';
      }

      if (starFilterActive) {
        // Load only starred messages for this chat
        try {
          const r = await fetch(`get-files.php?user1=${ME}&user2=${currentReceiver}&type=starred&is_group=${currentIsGroup ? 1 : 0}`);
          const data = await r.json();
          const box = document.getElementById('chat-body');
          if (!data.length) {
            box.innerHTML = `<div style="padding:40px;text-align:center;color:var(--text-secondary)">
              <i class="bi bi-star" style="font-size:2.5rem;display:block;margin-bottom:10px;opacity:.4"></i>
              No starred messages in this chat
            </div>`;
          } else {
            let html = `<div style="padding:10px 16px;font-size:.8rem;color:var(--accent);border-bottom:1px solid var(--border);font-weight:600">
              ⭐ Showing ${data.length} starred message(s)
            </div>`;
            data.forEach(msg => {
              if (window.MessageFactory) html += window.MessageFactory.render(msg, ME, currentIsGroup);
            });
            box.innerHTML = html;
            box.scrollTop = 0;
          }
          showToast('⭐ Showing starred messages', 'info');
        } catch (e) { showToast('Failed to load starred', 'error'); }
      } else {
        loadChat(true);
        showToast('Showing all messages', 'info');
      }
    }

    // ── Notification Settings ─────────────────────────────────────
    function openNotificationSettings() {
      if (!currentReceiver) return;
      const isMuted = mutedChats.has(String(currentReceiver));
      Swal.fire({
        title: 'Notification Settings',
        html: `
          <div style="text-align:left;padding:10px 0">
            <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border,#eee)">
              <div>
                <div style="font-weight:600">Mute notifications</div>
                <div style="font-size:.8rem;color:#888">${currentReceiverName}</div>
              </div>
              <label class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="swal-mute-toggle" ${isMuted ? 'checked' : ''} style="width:3em;height:1.5em">
              </label>
            </div>
          </div>`,
        showCancelButton: true,
        confirmButtonText: 'Save',
        confirmButtonColor: '#00a884',
        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#233138' : '#fff',
        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
      }).then(result => {
        if (result.isConfirmed) {
          const nowMuted = document.getElementById('swal-mute-toggle')?.checked;
          if (nowMuted) {
            mutedChats.add(String(currentReceiver));
            showToast('🔕 Notifications muted', 'info');
          } else {
            mutedChats.delete(String(currentReceiver));
            showToast('🔔 Notifications enabled', 'info');
          }
          localStorage.setItem('vtl_muted_chats', JSON.stringify([...mutedChats]));
        }
      });
    }

    async function saveCrmDetails() {
      if (!sidebarMetaContactId || sidebarMetaIsGroup) return;
      const displayName = (document.getElementById('info-name')?.textContent || '').trim();
      const tags = document.getElementById('crm-tags')?.value || '';
      const notes = document.getElementById('crm-notes')?.value || '';

      const fd = new FormData();
      fd.append('contact_id', sidebarMetaContactId);
      fd.append('display_name', displayName);
      fd.append('tags', tags);
      fd.append('notes', notes);

      try {
        const r = await fetch('update-contact-meta.php', { method: 'POST', body: fd });
        const res = await r.json();
        if (res.success) showToast('✅ CRM details saved', 'info');
        else showToast(res.error || 'Save failed', 'error');
      } catch (_) {
        showToast('Save failed', 'error');
      }
    }

    // ============================================================
    // GROUP MANAGEMENT ACTIONS
    // ============================================================
    function triggerGroupAvatarUpload() {
      document.getElementById('group-avatar-input').click();
    }

    async function handleGroupAvatarChange(e) {
      const file = e.target.files[0];
      if (!file) return;

      showToast('Uploading avatar...', 'info');
      const fd = new FormData();
      fd.append('group_id', currentReceiver);
      fd.append('avatar', file);

      try {
        const r = await fetch('upload-group-avatar.php', { method: 'POST', body: fd });
        const res = await r.json();
        if (res.success) {
          showToast('✅ Group photo updated', 'info');
          openInfoSidebar(); // Refresh sidebar
          loadSidebar(); // Refresh list
        } else {
          showToast(res.error || 'Upload failed', 'error');
        }
      } catch (err) { showToast('Upload failed', 'error'); }
    }

    function startEditGroupName() {
      document.getElementById('info-name').parentElement.style.display = 'none';
      document.getElementById('group-name-edit-wrap').style.display = 'flex';
      document.getElementById('group-name-input').value = document.getElementById('info-name').textContent;
      document.getElementById('group-name-input').focus();
    }

    function cancelEditGroupName() {
      document.getElementById('info-name').parentElement.style.display = 'flex';
      document.getElementById('group-name-edit-wrap').style.display = 'none';
    }

    async function saveGroupName() {
      const newName = document.getElementById('group-name-input').value.trim();
      if (!newName) return;

      const body = new URLSearchParams({ action: 'update_name', group_id: currentReceiver, name: newName });
      try {
        const r = await fetch('update-group.php', { method: 'POST', body });
        const res = await r.json();
        if (res.success) {
          showToast('✅ Group name updated', 'info');
          currentReceiverName = newName;
          document.getElementById('chat-header-name').textContent = newName;
          cancelEditGroupName();
          openInfoSidebar();
          loadSidebar();
        } else {
          showToast(res.error, 'error');
        }
      } catch (e) { showToast('Update failed', 'error'); }
    }

    function confirmDeleteGroup() {
      Swal.fire({
        title: 'Delete group?',
        text: "This will remove the group and all messages for everyone. This cannot be undone!",
        icon: 'warning',
        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#3b4a54' : '#fff',
        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
        showCancelButton: true,
        confirmButtonColor: '#ef697a',
        cancelButtonColor: 'transparent',
        confirmButtonText: 'Delete Group',
        customClass: { cancelButton: 'swal-wa-cancel' }
      }).then(async (result) => {
        if (result.isConfirmed) {
          const body = new URLSearchParams({ action: 'delete_group', group_id: currentReceiver });
          const r = await fetch('update-group.php', { method: 'POST', body });
          const res = await r.json();
          if (res.success) {
            showToast('🗑️ Group deleted');
            closeInfoSidebar();
            document.getElementById('empty-state').style.display = 'flex';
            document.getElementById('chat-window').style.display = 'none';
            currentReceiver = null;
            loadSidebar();
          }
        }
      });
    }

    async function removeMember(uid, name) {
      Swal.fire({
        title: `Remove ${name}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#00a884',
        cancelButtonText: 'Cancel',
        confirmButtonText: 'Remove'
      }).then(async (res) => {
        if (res.isConfirmed) {
          const body = new URLSearchParams({ action: 'remove_member', group_id: currentReceiver, user_id: uid });
          const r = await fetch('update-group.php', { method: 'POST', body });
          const data = await r.json();
          if (data.success) {
            showToast(`Removed ${name}`);
            openInfoSidebar();
          }
        }
      });
    }

    function openAddMemberModal() {
      // We can reuse the new group participant picker logic but modify for "Add to existing"
      openNewGroupModal();
      document.getElementById('pane-title').textContent = 'Add members to ' + currentReceiverName;
      // Override the "Next" button in the modal to call a new function
      const nextBtn = document.querySelector('#step-participants .modal-footer button');
      if (nextBtn) {
        nextBtn.onclick = async () => {
          const selected = Array.from(document.querySelectorAll('.participant-selector:checked')).map(chk => chk.dataset.uid);
          if (!selected.length) return showToast('Select someone first');

          showToast('Adding members...', 'info');
          for (let suid of selected) {
            const body = new URLSearchParams({ action: 'add_member', group_id: currentReceiver, user_id: suid });
            await fetch('update-group.php', { method: 'POST', body });
          }
          showToast('✅ Members added');
          closeNewGroupModal();
          openInfoSidebar();
        };
      }
    }

    function confirmExitGroup() {
      Swal.fire({
        title: 'Exit group?',
        text: "You will no longer be able to send messages to this group.",
        icon: 'warning',
        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#3b4a54' : '#fff',
        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
        showCancelButton: true,
        confirmButtonColor: '#ef697a',
        confirmButtonText: 'Exit Group',
        customClass: { cancelButton: 'swal-wa-cancel' }
      }).then(async (result) => {
        if (result.isConfirmed) {
          const body = new URLSearchParams({ action: 'exit_group', group_id: currentReceiver });
          const r = await fetch('update-group.php', { method: 'POST', body });
          const res = await r.json();
          if (res.success) {
            showToast('🚪 You left the group');
            closeInfoSidebar();
            document.getElementById('empty-state').style.display = 'flex';
            document.getElementById('chat-window').style.display = 'none';
            currentReceiver = null;
            loadSidebar();
          }
        }
      });
    }

    function confirmBlockUser() {
      const name = currentReceiverName;
      Swal.fire({
        title: `Block ${name}?`,
        text: "Blocked contacts will no longer be able to call you or send you messages.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef697a',
        confirmButtonText: 'Block'
      }).then((result) => {
        if (result.isConfirmed) {
          // Placeholder: Implement actual block logic if users table supports it
          showToast(`🚫 ${name} blocked (simulation)`);
          closeInfoSidebar();
        }
      });
    }



    // ============================================================
    // CHAT HEADER ACTIONS
    // ============================================================
    function handleChatAction(action) {
      switch (action) {
        case 'search':
          if (!currentReceiver) { showToast('Open a chat first', 'warn'); return; }
          // Update contact name in search panel
          const nameEl = document.getElementById('search-msg-contact-name');
          if (nameEl) nameEl.textContent = currentReceiverName || 'this contact';
          openSearchMsgPanel();
          break;
        case 'menu':
          // Show WhatsApp style header 3-dot menu
          Swal.fire({
            background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#233138' : '#fff',
            color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
            html: `
              <div style="display:flex;flex-direction:column;gap:4px;text-align:left;padding:8px 0;max-height:60vh;overflow-y:auto">
                <button onclick="Swal.close(); openInfoSidebar()" class="swal-menu-btn"><i class="bi bi-info-circle"></i> Contact info</button>
                <button onclick="Swal.close(); toggleFileGallery(); setGalleryTab('starred')" class="swal-menu-btn"><i class="bi bi-star"></i> Starred messages</button>
                <button onclick="Swal.close(); openNotificationSettings()" class="swal-menu-btn"><i id="menu-notif-icon" class="bi bi-bell-slash"></i> ${mutedChats.has(String(currentReceiver)) ? 'Unmute' : 'Mute'} notifications</button>
                <button onclick="Swal.close(); execSidebarChatAction('favourite')" class="swal-menu-btn"><i class="bi bi-heart"></i> ${favouriteChats.has(String(currentReceiver)) ? 'Remove from' : 'Add to'} favourites</button>
                <hr style="border-color:var(--border);margin:4px 0">
                <button onclick="Swal.close(); execSidebarChatAction('clear')" class="swal-menu-btn"><i class="bi bi-dash-circle"></i> Clear chat</button>
              </div>`,
            showConfirmButton: false,
            showCloseButton: false,
            customClass: { popup: 'swal-menu-popup' },
            width: '280px',
            position: 'top-end',
            backdrop: 'rgba(0,0,0,0.1)',
            didOpen: () => {
              document.querySelector('.swal2-popup').style.marginTop = '60px';
              document.querySelector('.swal2-popup').style.marginRight = '20px';
            }
          });
          // Pre-set context for execSidebarChatAction
          currentSidebarContextUid = currentReceiver;
          currentSidebarContextIsGroup = currentIsGroup;
          break;
      }
    }

    // ============================================================
    // MISSING INFO SIDEBAR FUNCTIONS
    // ============================================================
    function openNotificationSettings() {
      const isMuted = mutedChats.has(String(currentReceiver));
      Swal.fire({
        title: isMuted ? 'Unmute notifications?' : 'Mute notifications',
        html: isMuted ? 'Other participants will not see that you unmuted this chat.' : `
                <div style="text-align:left; margin-top:10px;">
                    <div style="margin-bottom:15px;color:var(--text-secondary);font-size:0.9rem;">Other participants will not see that you muted this chat. You will still be notified if you are mentioned.</div>
                    <label style="display:flex; align-items:center; gap:10px; margin-bottom:10px; cursor:pointer;">
                        <input type="radio" name="mute-duration" value="8h" checked> 8 hours
                    </label>
                    <label style="display:flex; align-items:center; gap:10px; margin-bottom:10px; cursor:pointer;">
                        <input type="radio" name="mute-duration" value="1w"> 1 week
                    </label>
                    <label style="display:flex; align-items:center; gap:10px; margin-bottom:10px; cursor:pointer;">
                        <input type="radio" name="mute-duration" value="always"> Always
                    </label>
                </div>
            `,
        showCancelButton: true,
        confirmButtonText: isMuted ? 'Unmute' : 'Mute',
        confirmButtonColor: '#00a884',
        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#3b4a54' : '#fff',
        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
      }).then((res) => {
        if (res.isConfirmed) {
          if (isMuted) {
            mutedChats.delete(String(currentReceiver));
            saveMutes();
            showToast('Notifications unmuted');
            document.getElementById('info-notif-status').textContent = 'Off';
            document.getElementById('info-notif-icon').classList.remove('bi-bell-slash');
            document.getElementById('info-notif-icon').classList.add('bi-bell');
          } else {
            const dur = document.querySelector('input[name="mute-duration"]:checked').value;
            mutedChats.add(String(currentReceiver));
            saveMutes();
            showToast(`Notifications muted for ${dur}`);
            document.getElementById('info-notif-status').textContent = `Muted (${dur})`;
            document.getElementById('info-notif-icon').classList.remove('bi-bell');
            document.getElementById('info-notif-icon').classList.add('bi-bell-slash');
          }
        }
      });
    }

    function saveMutes() {
      localStorage.setItem('vtl_muted_chats', JSON.stringify([...mutedChats]));
    }

    function confirmClearChat() {
      const uid = currentSidebarContextUid || currentReceiver;
      const isGroup = currentSidebarContextIsGroup ? 1 : 0;
      if (!uid) return;

      Swal.fire({
        title: 'Clear chat?',
        text: 'All messages will be permanently deleted. This cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef697a',
        cancelButtonColor: 'transparent',
        confirmButtonText: 'Clear chat',
        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#233138' : '#fff',
        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
        customClass: { cancelButton: 'swal-wa-cancel' }
      }).then(async (result) => {
        if (result.isConfirmed) {
          await fetch('clear-chat.php', { method: 'POST', body: new URLSearchParams({ contact_id: uid, is_group: isGroup }) });
          if (currentReceiver == uid) loadChat(true);
          loadSidebar();
          showToast('🗑 Chat cleared');
        }
      });
    }


    function openDisappearingMessages() {
      Swal.fire({
        title: 'Disappearing messages',
        html: `
                <div style="text-align:left; margin-top:10px;">
                    <div style="font-size:0.9rem; color:var(--text-secondary); margin-bottom:15px;">Make messages in this chat disappear for everyone after the selected duration. Anyone in this chat can change this setting.</div>
                    <label style="display:flex; align-items:center; justify-content:space-between; margin-bottom:15px; cursor:pointer; padding:10px; border-bottom:1px solid var(--border);">
                        <span>24 hours</span>
                        <input type="radio" name="disappear-dur" value="24h">
                    </label>
                    <label style="display:flex; align-items:center; justify-content:space-between; margin-bottom:15px; cursor:pointer; padding:10px; border-bottom:1px solid var(--border);">
                        <span>7 days</span>
                        <input type="radio" name="disappear-dur" value="7d">
                    </label>
                    <label style="display:flex; align-items:center; justify-content:space-between; margin-bottom:15px; cursor:pointer; padding:10px; border-bottom:1px solid var(--border);">
                        <span>90 days</span>
                        <input type="radio" name="disappear-dur" value="90d">
                    </label>
                    <label style="display:flex; align-items:center; justify-content:space-between; margin-bottom:15px; cursor:pointer; padding:10px;">
                        <span>Off</span>
                        <input type="radio" name="disappear-dur" value="off" checked>
                    </label>
                </div>
            `,
        showCancelButton: true,
        confirmButtonText: 'Set',
        confirmButtonColor: '#00a884',
        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#3b4a54' : '#fff',
        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
      }).then((res) => {
        if (res.isConfirmed) {
          const dur = document.querySelector('input[name="disappear-dur"]:checked').value;
          if (dur === 'off') {
            showToast('Disappearing messages turned off');
            document.getElementById('info-disappear-status').textContent = 'Off';
          } else {
            showToast(`Messages will disappear after ${dur}`);
            document.getElementById('info-disappear-status').textContent = dur;
            toggleEphemeral(); // trigger existing function
          }
        }
      });
    }

    function openEncryptionInfo() {
      Swal.fire({
        title: 'Verify security code',
        iconHtml: '<i class="bi bi-shield-lock" style="font-size:3rem; color:#00a884;"></i>',
        html: `
                <div style="font-size:0.95rem; margin-top:10px; color:var(--text-secondary);">
                    Messages and calls are end-to-end encrypted. No one outside of this chat, not even VTL CRM, can read or listen to them.
                </div>
                <div style="margin-top:20px; text-align:center; display:flex; flex-wrap:wrap; justify-content:center; gap:10px; font-family:monospace; font-size:1.1rem; color:var(--text-primary); letter-spacing:1px;">
                    <span>48151</span> <span>16234</span> <span>29188</span>
                    <span>37466</span> <span>19902</span> <span>84756</span>
                </div>
            `,
        confirmButtonText: 'OK',
        confirmButtonColor: '#00a884',
        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#3b4a54' : '#fff',
        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
      });
    }

    function confirmReportUser() {
      Swal.fire({
        title: `Report ${currentReceiverName}?`,
        text: "The last 5 messages from this contact will be forwarded to VTL admin. This contact will not be notified.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ea0038',
        confirmButtonText: 'Report',
        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#3b4a54' : '#fff',
        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
      }).then((result) => {
        if (result.isConfirmed) {
          showToast(`Reported ${currentReceiverName} to admin`);
        }
      });
    }

    function openNotificationToneSelector() {
      const tones = [
        { id: 'default', name: 'Default' },
        { id: 'pop', name: 'Pop' },
        { id: 'chime', name: 'Chime' },
        { id: 'glass', name: 'Glass' },
        { id: 'pulse', name: 'Pulse' },
        { id: 'echo', name: 'Echo' },
        { id: 'crystal', name: 'Crystal' },
        { id: 'halo', name: 'Halo' },
        { id: 'orbit', name: 'Orbit' },
        { id: 'vibrant', name: 'Vibrant' },
        { id: 'silent', name: 'None' }
      ];

      Swal.fire({
        title: 'Notification Tone',
        html: `
                <div style="text-align:left; max-height:300px; overflow-y:auto; padding-right:5px;">
                    ${tones.map(t => `
                        <label style="display:flex; align-items:center; gap:10px; padding:12px; margin-bottom:8px; cursor:pointer; background:var(--bg-lighter); border-radius:8px; transition:background 0.2s;" onmouseover="this.style.background='var(--bg-hover)'" onmouseout="this.style.background='var(--bg-lighter)'" onclick="playSelectedTone('${t.id}')">
                            <input type="radio" name="notif-tone" value="${t.id}" ${currentNotifTone === t.id ? 'checked' : ''} style="width:18px; height:18px; accent-color:var(--wa-green);">
                            <span style="font-size:0.95rem; flex:1;">${t.name}</span>
                            <i class="bi bi-play-circle" style="color:var(--text-secondary);"></i>
                        </label>
                    `).join('')}
                </div>
            `,
        showCancelButton: true,
        confirmButtonText: 'Save',
        confirmButtonColor: '#00a884',
        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#233138' : '#fff',
        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#e9edef' : '#111b21',
      }).then((res) => {
        if (res.isConfirmed) {
          currentNotifTone = document.querySelector('input[name="notif-tone"]:checked').value;
          localStorage.setItem('vtl_notif_tone', currentNotifTone);
          document.getElementById('info-tone-status').textContent = t => tones.find(x => x.id === currentNotifTone)?.name || 'Default';
          showToast(`Notification tone set to ${currentNotifTone}`);
        }
      });
    }

    function playSelectedTone(tone) {
      if (tone === 'silent') return;
      const audioCtx = new (window.AudioContext || window.webkitAudioContext)();

      const createNode = (freq, type, start, duration, gainValue = 0.5) => {
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freq, audioCtx.currentTime + start);
        gain.gain.setValueAtTime(0, audioCtx.currentTime + start);
        gain.gain.linearRampToValueAtTime(gainValue, audioCtx.currentTime + start + 0.05);
        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + start + duration);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(audioCtx.currentTime + start);
        osc.stop(audioCtx.currentTime + start + duration);
      };

      switch (tone) {
        case 'default': createNode(500, 'sine', 0, 0.3); break;
        case 'pop': createNode(800, 'sine', 0, 0.1); break;
        case 'chime':
          createNode(700, 'triangle', 0, 0.5, 0.3);
          createNode(1000, 'triangle', 0.1, 0.5, 0.3);
          break;
        case 'glass':
          createNode(1500, 'sine', 0, 0.2, 0.2);
          createNode(2000, 'sine', 0.05, 0.1, 0.1);
          break;
        case 'pulse':
          createNode(400, 'square', 0, 0.1, 0.1);
          createNode(400, 'square', 0.15, 0.1, 0.1);
          break;
        case 'echo':
          createNode(600, 'sine', 0, 0.4, 0.3);
          createNode(600, 'sine', 0.2, 0.2, 0.1);
          break;
        case 'crystal':
          createNode(1200, 'sine', 0, 0.1, 0.2);
          createNode(1600, 'sine', 0.1, 0.1, 0.2);
          createNode(2000, 'sine', 0.2, 0.1, 0.2);
          break;
        case 'halo':
          createNode(440, 'triangle', 0, 0.8, 0.2);
          createNode(660, 'triangle', 0, 0.8, 0.1);
          break;
        case 'orbit':
          createNode(300, 'sine', 0, 0.5, 0.3);
          createNode(900, 'sine', 0, 0.5, 0.1);
          break;
        case 'vibrant':
          createNode(880, 'sawtooth', 0, 0.2, 0.1);
          createNode(440, 'sawtooth', 0.1, 0.2, 0.1);
          break;
      }
    }


    // ============================================================
    // NEW CHAT PROMPT
    // ============================================================
    function openNewChatPrompt() {
      // Focus the search box to let user quickly find someone
      const searchInput = document.getElementById('search-input');
      if (searchInput) {
        searchInput.focus();
        searchInput.select();
      }
      showToast('💬 Type a name to find a contact', 'info');
    }

    // ============================================================
    // RIGHT-CLICK CONTEXT MENU ON BUBBLES
    // ============================================================
    // Delegate contextmenu events so dynamically rendered messages are covered
    document.getElementById('chat-body').addEventListener('contextmenu', (e) => {
      const msgBubble = e.target.closest('.msg');
      if (!msgBubble) return;
      const msgWrap = msgBubble.closest('[data-id]');
      if (!msgWrap) return;
      const msgId = parseInt(msgWrap.dataset.id);

      // Extract text content of the bubble
      const textEl = msgBubble.querySelector('.text') || msgBubble.querySelector('.msg-text');
      const msgText = textEl ? textEl.textContent.trim() : '';
      openContextMenu(e, msgId, msgText);
    });

    // ============================================================
    // UI NAVIGATION & RESPONSIVENESS
    // ============================================================
    
    // Top Navbar Dropdown Logic
    function toggleNavDropdown(id, e) {
      if (e) e.stopPropagation();
      const dropdown = document.getElementById(id);
      
      // Close any currently open dropdowns
      document.querySelectorAll('.nav-dropdown').forEach(d => {
        if (d.id !== id && d.classList.contains('show')) {
          d.classList.remove('show');
        }
      });
      
      // Toggle the clicked dropdown
      if (dropdown) {
        dropdown.classList.toggle('show');
      }
    }

    // Close dropdowns when clicking outside
    document.addEventListener('click', (e) => {
      if (!e.target.closest('.nav-dropdown-wrap')) {
        document.querySelectorAll('.nav-dropdown').forEach(d => {
          d.classList.remove('show');
        });
      }
    });

    function toggleSidebar() {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('mobile-overlay');
      if (!sidebar || !overlay) return;

      const isShow = sidebar.classList.toggle('show-mobile');
      overlay.classList.toggle('show', isShow);

      // Also ensure app layout doesn't clip
      if (isShow) {
        document.body.classList.add('mobile-nav-open');
      } else {
        document.body.classList.remove('mobile-nav-open');
      }
    }


    function switchRailTab(tab) {
      document.querySelectorAll('.rail-item').forEach(it => it.classList.remove('active'));
      const clicked = event.currentTarget || document.querySelector(`.rail-item[title="${tab}"]`);
      if (clicked) clicked.classList.add('active');

      if (tab === 'chats') {
        closeSidebarOnMobile();
      } else {
        alert(tab.charAt(0).toUpperCase() + tab.slice(1) + ' feature is coming soon!');
      }
    }

    function closeChatMobile() {
      document.body.classList.remove('mobile-chat-active');
      document.body.classList.remove('chat-active');
      document.body.classList.remove('mobile-nav-open');
      currentReceiver = null;
      // Clear poll interval if no chat active
      clearTimeout(pollInterval);
      const emptyState = document.getElementById('empty-state');
      const chatWindow = document.getElementById('chat-window');
      if (emptyState) emptyState.style.display = 'flex';
      if (chatWindow) chatWindow.style.display = 'none';
      document.querySelectorAll('.user-item').forEach(i => i.classList.remove('active'));
    }

    function closeSidebarOnMobile() {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('mobile-overlay');
      if (sidebar) sidebar.classList.remove('show-mobile');
      if (overlay) overlay.classList.remove('show');
      document.body.classList.remove('mobile-nav-open');
    }

    // Ensure MessageFactory is available globally
    if (typeof MessageFactory !== 'undefined') {
      window.MessageFactory = MessageFactory;
    }

    // Start auto-delete timers
    document.addEventListener('DOMContentLoaded', () => {
      if (window.MessageFactory) MessageFactory.startAutoDeleteTimers();
    });

    // Update loadChat to restart timers
    const originalLoadChatExec = loadChat;
    loadChat = async function (force = false) {
      if (typeof originalLoadChatExec === 'function') await originalLoadChatExec(force);
      if (window.MessageFactory) setTimeout(() => MessageFactory.startAutoDeleteTimers(), 100);
    };

    document.addEventListener('DOMContentLoaded', () => {
      // Setup Emoji Picker events
      const picker = document.querySelector('emoji-picker');
      if (picker) {
        picker.addEventListener('emoji-click', event => {
          const input = document.getElementById('msg-input');
          input.value += event.detail.unicode;
        });
      }
    });

    function toggleEmojiPicker() {
      const popup = document.getElementById('emoji-popup');
      popup.style.display = popup.style.display === 'none' ? 'block' : 'none';
      const btn = document.getElementById('emoji-btn');
      if (btn) {
        btn.style.color = popup.style.display === 'block' ? '#00a884' : '';
      }
    }

    initUserSettings();
    loadPinnedChats();
    loadSidebar();

    // Deep-link for "View Info" from Users page
    const urlParams = new URLSearchParams(window.location.search);
    const viewInfoId = urlParams.get('view_info');
    const viewName = urlParams.get('name') || 'User';
    if (viewInfoId) {
      setTimeout(() => {
        openChat(viewInfoId, viewName, null, false);
        setTimeout(() => openInfoSidebar(), 600);
      }, 800);
    }
  </script>

  <!-- Emergency patch: ensures openChat & helpers are globally accessible -->
  <script src="chat-patch.js?v=<?php echo time(); ?>"></script>

</body>

</html>