<?php
if (!isset($path_prefix)) {
    $path_prefix = '../';
}
?>
<!-- ===== MY PROFILE SIDEBAR (WhatsApp Style) ===== -->
<div id="user-profile-sidebar" class="sliding-pane left">
  <div class="pane-header profile-header">
    <div style="display:flex; align-items:center; gap:20px;">
        <i class="bi bi-arrow-left" style="cursor:pointer; font-size:1.2rem; color:#fff" onclick="closeUserProfileSidebar()"></i>
        <h3 style="margin:0; color:#fff">Profile</h3>
    </div>
  </div>

  <div class="pane-body scroll-view">
    
    <?php
    $my_profile_avatar_url = '';
    if (!empty($my_avatar)) {
        if (strpos($my_avatar, 'http') === 0) {
            $my_profile_avatar_url = $my_avatar;
        } elseif (strpos($my_avatar, 'uploads/') === 0) {
            if (file_exists(__DIR__ . '/' . $my_avatar)) {
                $my_profile_avatar_url = $my_avatar;
            } elseif (file_exists(__DIR__ . '/../' . $my_avatar)) {
                $my_profile_avatar_url = '../' . $my_avatar;
            } else {
                $my_profile_avatar_url = '../' . $my_avatar;
            }
        } else {
            $my_profile_avatar_url = '../' . $my_avatar;
        }
    }
    ?>
    <!-- 1. Avatar Section -->
    <div class="profile-avatar-section" style="padding: 28px 0; text-align: center; position: relative;">
        <div class="avatar-large-container" style="position: relative; width: 200px; height: 200px; margin: 0 auto;">
            <div id="my-profile-avatar" class="avatar-large av-<?php echo $sender_id % 8; ?>" 
                 style="width:100%; height:100%; border-radius:50%; font-size:5rem; display:flex; align-items:center; justify-content:center; color:#fff; overflow:hidden; position:relative;">
                <?php if (!empty($my_profile_avatar_url)): ?>
                    <img src="<?php echo htmlspecialchars($my_profile_avatar_url); ?>" alt="Profile Photo" style="width:100%; height:100%; object-fit:cover; border-radius:50%; display:block;">
                <?php else: ?>
                    <i class="bi bi-person-fill" style="opacity: 0.8;"></i>
                <?php endif; ?>
            </div>
            <div class="avatar-overlay" onclick="triggerMyAvatarUpload()" style="position:absolute; inset:0; background:rgba(0,0,0,0.4); border-radius:50%; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#fff; cursor:pointer; opacity:0; transition:opacity .3s;">
                <i class="bi bi-camera-fill" style="font-size:1.5rem;"></i>
                <span style="font-size:.7rem; text-transform:uppercase; margin-top:5px;">Change<br>Profile Photo</span>
            </div>
        </div>
        <input type="file" id="my-avatar-input" style="display:none" accept="image/*" onchange="handleMyAvatarChange(event)">
    </div>

    <!-- 2. Name Section -->
    <div class="profile-info-section" style="padding: 14px 30px; background: var(--bg-sidebar); margin-bottom: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
        <div style="color: var(--wa-green); font-size: .85rem; margin-bottom: 14px;">Your name</div>
        <div id="name-display-row" style="display:flex; align-items:center; justify-content:space-between; cursor:pointer;" onclick="startEditMyName()">
            <div id="my-display-name" style="color: var(--text-primary); font-size: 1.05rem;"><?php echo htmlspecialchars($my_username); ?></div>
            <i class="bi bi-pencil" style="color: var(--text-secondary); font-size: 1rem;"></i>
        </div>
        <div id="name-edit-row" style="display:none; align-items:center; gap:10px;">
            <input type="text" id="my-name-input" maxlength="25" style="flex:1; background:transparent; border:none; border-bottom:2px solid var(--wa-green); color:var(--text-primary); font-size:1.05rem; outline:none; padding-bottom:5px;">
            <div style="display:flex; gap:12px;">
                <span id="name-char-count" style="font-size:.75rem; color:var(--text-secondary);">25</span>
                <i class="bi bi-check2" style="color: var(--wa-green); cursor:pointer; font-size:1.4rem;" onclick="saveMyName()"></i>
            </div>
        </div>
    </div>

    <div style="padding: 4px 30px 28px; color: var(--text-secondary); font-size: .85rem; line-height: 1.4;">
        This is not your username or pin. This name will be visible to your VTL CRM contacts.
    </div>

    <!-- 3. About Section -->
    <div class="profile-info-section" style="padding: 14px 30px; background: var(--bg-sidebar); box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
        <div style="color: var(--wa-green); font-size: .85rem; margin-bottom: 14px;">About</div>
        <div id="about-display-row" style="display:flex; align-items:center; justify-content:space-between; cursor:pointer;" onclick="startEditMyAbout()">
            <div id="my-display-about" style="color: var(--text-primary); font-size: 1.05rem;"><?php echo htmlspecialchars($my_about ?? 'Hey there! I am using VTL CRM Chat.'); ?></div>
            <i class="bi bi-pencil" style="color: var(--text-secondary); font-size: 1rem;"></i>
        </div>
        <div id="about-edit-row" style="display:none; align-items:center; gap:10px;">
            <input type="text" id="my-about-input" maxlength="139" style="flex:1; background:transparent; border:none; border-bottom:2px solid var(--wa-green); color:var(--text-primary); font-size:1.05rem; outline:none; padding-bottom:5px;">
            <div style="display:flex; gap:12px;">
                <span id="about-char-count" style="font-size:.75rem; color:var(--text-secondary);">139</span>
                <i class="bi bi-check2" style="color: var(--wa-green); cursor:pointer; font-size:1.4rem;" onclick="saveMyAbout()"></i>
            </div>
        </div>
    </div>


  </div>
</div>

<style>
.profile-avatar-section:hover .avatar-overlay {
    opacity: 1 !important;
}
.sliding-pane {
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: var(--bg-sidebar);
    z-index: 2500;
    transition: left 0.28s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.2s ease, border-color 0.2s ease;
    display: flex;
    flex-direction: column;
    box-shadow: 6px 0 18px rgba(0,0,0,0.12);
    border-right: 1px solid var(--border);
}
.sliding-pane.show {
    left: 0;
}
.sliding-pane.active {
    border-right-color: rgba(0,168,132,0.35);
}
@media (min-width: 768px) {
    #user-profile-sidebar {
        width: var(--sidebar-width, 350px) !important;
        left: calc(-1 * var(--sidebar-width, 350px));
    }
    #user-profile-sidebar.show {
        left: 0;
    }
}
.pane-header.clean-style {
    background: var(--bg-header);
    color: var(--text-primary);
    padding: 60px 20px 20px;
    height: auto;
    display: flex;
    align-items: flex-end;
}
</style>
