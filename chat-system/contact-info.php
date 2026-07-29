<?php
/**
 * contact-info.php
 * WhatsApp Web–style Contact Info & Edit Profile Panel
 * VTL CRM Chat System
 */
session_start();
require_once __DIR__ . '/../config.php';

// ── Auth ──
$me = $_SESSION['id'] ?? null;
if (!$me) {
    header('Location: ../index.php');
    exit;
}

// ── Get contact_id from query string (fallback to logged-in user) ──
$contact_id = intval($_GET['contact_id'] ?? $me);

// ── Ensure columns exist (silent) ──
try { $conn->query("ALTER TABLE `users` ADD COLUMN `avatar` VARCHAR(500) NULL DEFAULT NULL"); } catch (Exception $e) {}
try { $conn->query("CREATE TABLE IF NOT EXISTS user_status (user_id INT PRIMARY KEY, status VARCHAR(20) NOT NULL DEFAULT 'offline', status_message VARCHAR(255) NULL, last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)"); } catch (Exception $e) {}

// ── Fetch contact data ──
$stmt = $conn->prepare("
    SELECT u.id, u.username, u.role, u.avatar,
           us.status_message AS about,
           us.status,
           us.last_seen
    FROM users u
    LEFT JOIN user_status us ON u.id = us.user_id
    WHERE u.id = ?
");
$stmt->bind_param("i", $contact_id);
$stmt->execute();
$contact = $stmt->get_result()->fetch_assoc();

if (!$contact) {
    die('<p style="font-family:sans-serif;padding:40px;color:#666">Contact not found.</p>');
}

// ── Derived data ──
$name       = htmlspecialchars($contact['username'] ?? 'Unknown', ENT_QUOTES);
$about      = htmlspecialchars($contact['about'] ?? 'Hey there! I am using CRM', ENT_QUOTES);
$phone      = '+91 76981 00903'; // Placeholder — extend DB if needed
$avatar_src = !empty($contact['avatar']) ? $contact['avatar'] : null;
$avatar_cls = 'av-' . ($contact_id % 8);
$avatar_char = strtoupper(mb_substr($contact['username'] ?? '?', 0, 1));
$status     = $contact['status'] ?? 'offline';
$last_seen  = $contact['last_seen'] ?? null;
$is_own_profile = ($contact_id == $me);

// ── Theme ──
$theme = 'dark';
try {
    $tp = $conn->prepare("SELECT chat_theme FROM user_profiles WHERE user_id = ?");
    $tp->bind_param("i", $me);
    $tp->execute();
    $row = $tp->get_result()->fetch_assoc();
    if ($row && !empty($row['chat_theme'])) $theme = $row['chat_theme'];
} catch (Exception $e) {}
$saved_theme = 'dark'; // let JS override from localStorage

// ── Common groups (dummy fallback if table missing) ──
$common_groups = [];
try {
    $gs = $conn->prepare("
        SELECT g.id, g.name, g.avatar,
               (SELECT COUNT(*) FROM chat_group_members WHERE group_id = g.id) AS member_count
        FROM chat_groups g
        INNER JOIN chat_group_members m1 ON g.id = m1.group_id AND m1.user_id = ?
        INNER JOIN chat_group_members m2 ON g.id = m2.group_id AND m2.user_id = ?
        LIMIT 5
    ");
    $gs->bind_param("ii", $me, $contact_id);
    $gs->execute();
    $common_groups = $gs->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {}

// Dummy groups if none found
if (empty($common_groups)) {
    $common_groups = [
        ['id' => 1, 'name' => 'VTL Project Team', 'member_count' => 8,  'avatar' => null],
        ['id' => 2, 'name' => 'CRM Updates',       'member_count' => 5,  'avatar' => null],
    ];
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $name ?> · Contact Info — VTL CRM</title>
  <meta name="description" content="Contact profile and info panel for <?= $name ?> in VTL CRM Chat.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="contact-info-style.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

  <!-- ── Background hint (behind the panel) ── -->
  <div id="app-bg">
    <div class="bg-hint">
      <i class="bi bi-shield-lock" style="font-size:3rem;display:block;margin-bottom:12px;opacity:.3"></i>
      Your messages are end-to-end encrypted
    </div>
  </div>

  <!-- ============================================================
       CONTACT INFO PANEL
       ============================================================ -->
  <div id="contact-panel" data-contact-id="<?= $contact_id ?>">

    <!-- ── Header ── -->
    <div id="panel-header">
      <div class="header-left">
        <button class="hdr-btn" id="btn-close-panel" title="Close" aria-label="Close panel">
          <i class="bi bi-arrow-left"></i>
        </button>
        <span class="header-title"><?= $is_own_profile ? 'My profile' : 'Contact info' ?></span>
      </div>
      <?php if ($is_own_profile): ?>
        <button class="hdr-btn" id="btn-edit-header" title="Edit profile" aria-label="Edit profile">
          <i class="bi bi-pencil"></i>
        </button>
      <?php endif; ?>
    </div>

    <!-- ── Scrollable body ── -->
    <div id="panel-scroll">

      <!-- ══════════════════════════════
           1. PROFILE CARD
           ══════════════════════════════ -->
      <div class="section-card profile-card">

        <!-- Avatar -->
        <div class="avatar-wrap">
          <div id="avatar-display"
               class="avatar-initials <?= $avatar_cls ?>"
               style="<?= $avatar_src ? "background-image:url('{$avatar_src}');background-size:cover;background-position:center;font-size:0" : '' ?>">
            <?= $avatar_src ? '' : $avatar_char ?>
          </div>
          <?php if ($is_own_profile): ?>
            <!-- Edit overlay (shown in edit mode) -->
            <div class="avatar-edit-overlay" id="avatar-edit-overlay" title="Change photo">
              <i class="bi bi-camera"></i>
              <span>Change photo</span>
            </div>
            <input type="file" id="avatar-file-input" accept="image/jpeg,image/png,image/gif,image/webp">
          <?php endif; ?>
        </div>

        <!-- Name — VIEW -->
        <div class="contact-name view-only" id="contact-name-view"><?= $name ?></div>

        <!-- Name — EDIT -->
        <?php if ($is_own_profile): ?>
        <div class="edit-only" style="display:none; width:100%; padding: 0 10px;">
          <input type="text"
                 id="edit-name-input"
                 class="edit-name-input"
                 value="<?= $name ?>"
                 maxlength="60"
                 placeholder="Your name"
                 aria-label="Edit name">
          <div style="font-size:.72rem;color:var(--text-secondary);text-align:right;margin-top:3px;padding-right:2px">
            <span id="name-char-count">0</span>/60
          </div>
        </div>
        <?php endif; ?>

        <!-- Phone -->
        <div class="contact-phone view-only"><?= htmlspecialchars($phone) ?></div>

        <!-- Status badge -->
        <div class="view-only" style="margin-top:4px;">
          <?php
          $status_colors = ['online'=>'#4caf50','away'=>'#ff9800','busy'=>'#f44336','in_meeting'=>'#9c27b0','offline'=>'#8696a0'];
          $sc = $status_colors[$status] ?? '#8696a0';
          $sl = ucfirst(str_replace('_',' ',$status));
          ?>
          <span style="display:inline-flex;align-items:center;gap:5px;font-size:.8rem;color:var(--text-secondary)">
            <span style="width:8px;height:8px;border-radius:50%;background:<?= $sc ?>;display:inline-block"></span>
            <?= $sl ?>
          </span>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions view-only">
          <a class="qa-btn" href="index.php?open=<?= $contact_id ?>&action=search" title="Search messages">
            <div class="qa-circle"><i class="bi bi-search"></i></div>
            <span class="qa-label">Search</span>
          </a>
          <a class="qa-btn" href="#" onclick="showToast('📹 Video call coming soon');return false;" title="Video call">
            <div class="qa-circle"><i class="bi bi-camera-video"></i></div>
            <span class="qa-label">Video</span>
          </a>
          <a class="qa-btn" href="#" onclick="showToast('📞 Voice call coming soon');return false;" title="Voice call">
            <div class="qa-circle"><i class="bi bi-telephone"></i></div>
            <span class="qa-label">Voice</span>
          </a>
        </div>

        <?php if ($is_own_profile): ?>
          <!-- Save / Cancel (edit mode) -->
          <div class="edit-action-bar edit-only" id="edit-action-bar" style="display:none">
            <button class="btn-cancel" id="btn-cancel-edit">Cancel</button>
            <button class="btn-save"   id="btn-save-changes">Save</button>
          </div>
        <?php endif; ?>

      </div><!-- /profile-card -->

      <!-- ══════════════════════════════
           2. ABOUT SECTION
           ══════════════════════════════ -->
      <div class="section-card about-section">
        <div class="section-label">About</div>

        <!-- View -->
        <div class="view-only">
          <div class="about-text" id="about-text-view"><?= $about ?></div>
          <div class="about-time">Today</div>
        </div>

        <?php if ($is_own_profile): ?>
          <!-- Edit -->
          <div class="edit-only" style="display:none; width:100%; margin-top:4px;">
            <textarea id="edit-about-input"
                      class="edit-about-input"
                      maxlength="139"
                      placeholder="About / Status message"
                      aria-label="Edit about"><?= $about ?></textarea>
            <div style="font-size:.72rem;color:var(--text-secondary);text-align:right;margin-top:3px">
              <span id="about-char-count">0</span>/139
            </div>
          </div>
        <?php endif; ?>
      </div>

      <!-- ══════════════════════════════
           3. MEDIA SECTION
           ══════════════════════════════ -->
      <div class="section-card media-section">
        <div class="media-header">
          <div class="section-label" style="margin-bottom:0">Media, links and docs</div>
          <div class="media-see-all">
            <span id="media-count-num">—</span>
            <i class="bi bi-chevron-right"></i>
          </div>
        </div>
        <div class="media-strip" id="media-strip">
          <!-- Placeholders while loading -->
          <?php for ($i=0;$i<5;$i++): ?>
          <div class="media-placeholder skeleton"></div>
          <?php endfor; ?>
        </div>
      </div>

      <!-- ══════════════════════════════
           4. SETTINGS LIST
           ══════════════════════════════ -->
      <div class="section-card" style="padding:0">

        <!-- Starred Messages -->
        <div class="info-row" onclick="showToast('⭐ Starred messages coming soon')">
          <div class="info-row-icon"><i class="bi bi-star"></i></div>
          <div class="info-row-body">
            <div class="info-row-label">Starred messages</div>
            <div class="info-row-sub">View all starred messages</div>
          </div>
          <i class="bi bi-chevron-right info-row-arrow"></i>
        </div>

        <!-- Notifications toggle -->
        <div class="info-row" style="cursor:default">
          <div class="info-row-icon"><i class="bi bi-bell"></i></div>
          <div class="info-row-body">
            <div class="info-row-label">Notifications</div>
            <div class="info-row-sub">Show notifications for this chat</div>
          </div>
          <label class="vtl-switch" title="Toggle notifications">
            <input type="checkbox" id="notif-toggle" checked
                   onchange="toggleNotification(this.checked)" aria-label="Toggle notifications">
            <span class="vtl-slider"></span>
          </label>
        </div>

      </div><!-- /settings -->

      <!-- ══════════════════════════════
           5. COMMON GROUPS
           ══════════════════════════════ -->
      <div class="section-card" style="padding:0">
        <div style="padding:14px 20px 6px; display:flex; align-items:center; justify-content:space-between;">
          <span style="font-size:.78rem;font-weight:600;color:var(--accent);text-transform:uppercase;letter-spacing:.06em">Groups in common</span>
          <span id="groups-in-common-count" style="font-size:.8rem;color:var(--text-secondary)"></span>
        </div>
        <div id="common-groups-list">
          <?php foreach ($common_groups as $g):
            $gc  = 'av-' . ($g['id'] % 8);
            $gchr = strtoupper(mb_substr($g['name'] ?? 'G', 0, 1));
            $gmeta = ($g['member_count'] ?? 0) . ' members';
          ?>
          <div class="group-item">
            <div class="group-avatar <?= $gc ?>"
                 style="<?= !empty($g['avatar']) ? "background-image:url('{$g['avatar']}');background-size:cover" : '' ?>">
              <?= empty($g['avatar']) ? $gchr : '' ?>
            </div>
            <div>
              <div class="group-name"><?= htmlspecialchars($g['name']) ?></div>
              <div class="group-meta"><?= htmlspecialchars($gmeta) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- ══════════════════════════════
           6. BOTTOM DANGER ACTIONS
           ══════════════════════════════ -->
      <div class="section-card danger-section">

        <!-- Add to favourites (accent) -->
        <div class="danger-row fav-row" id="btn-add-favourite">
          <i class="bi bi-heart"></i>
          <span>Add to favourites</span>
        </div>

        <!-- Clear chat -->
        <div class="danger-row" id="btn-clear-chat">
          <i class="bi bi-eraser"></i>
          <span>Clear chat</span>
        </div>

        <!-- Block -->
        <div class="danger-row" id="btn-block">
          <i class="bi bi-slash-circle"></i>
          <span>Block <?= $name ?></span>
        </div>

        <!-- Report -->
        <div class="danger-row" id="btn-report">
          <i class="bi bi-flag"></i>
          <span>Report <?= $name ?></span>
        </div>

        <!-- Delete chat -->
        <div class="danger-row" id="btn-delete-chat" style="border-bottom:none">
          <i class="bi bi-trash3"></i>
          <span>Delete chat</span>
        </div>

      </div>

      <!-- Bottom spacer -->
      <div style="height:24px"></div>

    </div><!-- /panel-scroll -->
  </div><!-- /contact-panel -->

  <!-- ══════════════════════════════
       MEDIA LIGHTBOX
       ══════════════════════════════ -->
  <div id="media-lightbox"
       style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.9);z-index:9999;align-items:center;justify-content:center;flex-direction:column"
       onclick="closeLightbox()">
    <img id="lightbox-image" src="" alt="Media preview"
         style="max-width:90vw;max-height:88vh;border-radius:8px;object-fit:contain">
    <button onclick="closeLightbox()"
            style="position:absolute;top:16px;right:20px;background:rgba(255,255,255,.12);border:none;color:#fff;width:40px;height:40px;border-radius:50%;font-size:1.2rem;cursor:pointer;display:flex;align-items:center;justify-content:center">
      <i class="bi bi-x-lg"></i>
    </button>
  </div>

  <!-- ══════════════════════════════
       TOAST
       ══════════════════════════════ -->
  <div id="toast"></div>

  <!-- ══════════════════════════════
       SCRIPTS
       ══════════════════════════════ -->
  <script src="contact-info-script.js?v=<?= time() ?>"></script>
  <script>
    // ── Character counters ──
    const nameInput  = document.getElementById('edit-name-input');
    const aboutInput = document.getElementById('edit-about-input');
    const nameCnt    = document.getElementById('name-char-count');
    const aboutCnt   = document.getElementById('about-char-count');

    if (nameInput && nameCnt) {
      nameCnt.textContent = nameInput.value.length;
      nameInput.addEventListener('input', () => nameCnt.textContent = nameInput.value.length);
    }
    if (aboutInput && aboutCnt) {
      aboutCnt.textContent = aboutInput.value.length;
      aboutInput.addEventListener('input', () => aboutCnt.textContent = aboutInput.value.length);
    }

    // ── Lightbox: show flex when .show class ──
    const lb = document.getElementById('media-lightbox');
    const origOpen = window.openLightbox;
    window.openLightbox = function(src) {
      const lbImg = document.getElementById('lightbox-image');
      if (lbImg) lbImg.src = src;
      if (lb) lb.style.display = 'flex';
    };
    window.closeLightbox = function() {
      if (lb) lb.style.display = 'none';
    };

    // ── Favourites: sync label on load ──
    (function syncFavLabel() {
      const cid  = '<?= $contact_id ?>';
      const favs = JSON.parse(localStorage.getItem('vtl_favourite_chats') || '[]');
      const lbl  = document.querySelector('#btn-add-favourite span');
      if (lbl && favs.includes(cid)) lbl.textContent = 'Remove from favourites';
    })();

    // ── Apply theme from localStorage ──
    (function() {
      const t = localStorage.getItem('chat_theme') || 'dark';
      document.documentElement.setAttribute('data-theme', t);
    })();
  </script>

</body>
</html>
