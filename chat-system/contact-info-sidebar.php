<!-- ===== CONTACT INFO SIDEBAR (WhatsApp Style) ===== -->
<div id="info-sidebar">
  <div class="panel-header" style="height: 59px; min-height: 59px; padding: 0 20px; background: var(--bg-header); border-bottom: 1px solid var(--border);">
    <div style="display:flex;align-items:center;gap:20px">
      <button class="icon-action" style="color:var(--text-primary)" onclick="closeInfoSidebar()"><i class="bi bi-x-lg"></i></button>
      <h3 style="margin:0; font-size:1.1rem; font-weight:500;" id="sidebar-main-title">Contact info</h3>
    </div>
  </div>

  <div id="info-scroll-container" class="scroll-view" style="flex:1; overflow-y:auto; background: var(--bg-app-alt);">
    
    <!-- 1. Profile Header Section -->
    <div class="info-section-card profile-header-card" style="background: var(--bg-sidebar); padding: 28px 20px; text-align:center; margin-bottom:10px; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
      <div id="info-avatar-container" class="profile-avatar-large" style="position:relative; width:200px; height:200px; margin:0 auto 20px;">
        <div id="info-avatar" style="width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:5rem; background:var(--accent); color:#fff; background-size:cover; background-position:center;">?</div>
      </div>
      
      <div style="display:flex; align-items:center; justify-content:center; gap:8px;">
        <h3 id="info-name" style="font-size:1.5rem; font-weight:500; margin:0; color:var(--text-primary)">Divya Office</h3>
      </div>
      <div id="info-mobile" style="font-size:1rem; color:var(--text-secondary); margin-top:4px;">+91 76981 00903</div>

      <!-- Specialized Action Buttons (Search, Video, Voice) -->
      <div class="info-quick-actions" style="display:flex; justify-content:center; gap:20px; margin-top:25px;">
        <div class="info-action-btn-circle" onclick="toggleMessageSearch()" title="Search">
          <div class="circle-icon"><i class="bi bi-search"></i></div>
          <span>Search</span>
        </div>
        <div class="info-action-btn-circle" onclick="execSidebarChatAction('video')" title="Video Call">
          <div class="circle-icon"><i class="bi bi-camera-video"></i></div>
          <span>Video</span>
        </div>
        <div class="info-action-btn-circle" onclick="execSidebarChatAction('voice')" title="Voice Call">
          <div class="circle-icon"><i class="bi bi-telephone"></i></div>
          <span>Voice</span>
        </div>
      </div>
    </div>

    <!-- 2. Media Section (Expanded Grid) -->
    <div class="info-section-card" onclick="toggleFileGallery()" style="background: var(--bg-sidebar); padding: 14px 20px; margin-bottom:10px; cursor:pointer;">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
        <span style="font-size:.9rem; font-weight:500; color:var(--text-secondary);">Media, links and docs</span>
        <div style="display:flex; align-items:center; gap:5px; color:var(--text-secondary); font-size:.85rem;">
            <span id="media-count">79</span> <i class="bi bi-chevron-right"></i>
        </div>
      </div>
      <div id="info-media-grid" style="display:grid; grid-template-columns: repeat(3, 1fr); gap:8px; height: auto; max-height: 180px; overflow: hidden;">
          <!-- Thumbnails populated via JS -->
      </div>
    </div>

    <!-- 3. Functional Settings Section (New) -->
    <div class="info-section-card" style="background: var(--bg-sidebar); padding: 0; margin-bottom:10px;">
        <div style="padding: 14px 20px; font-size: 0.9rem; font-weight: 500; color: var(--text-secondary);">Functional Settings</div>
        
        <div class="info-row-wa-new">
            <div style="flex:1;">
                <div class="label">Notification visibility</div>
                <div class="sub-label">Show notifications for this chat</div>
            </div>
            <label class="vtl-switch">
                <input type="checkbox" checked onchange="toggleSetting('notif', this.checked)">
                <span class="vtl-slider"></span>
            </label>
        </div>

        <div class="info-row-wa-new">
            <div style="flex:1;">
                <div class="label">Media visibility</div>
                <div class="sub-label">Show newly downloaded media in your browser's gallery</div>
            </div>
            <label class="vtl-switch">
                <input type="checkbox" checked onchange="toggleSetting('media', this.checked)">
                <span class="vtl-slider"></span>
            </label>
    </div>

    <!-- 4. Contact Preferences (Groups in Common) -->
    <div class="info-section-card" style="background: var(--bg-sidebar); padding: 0; margin-bottom:10px;">
        <div style="padding: 14px 20px; font-size: 0.9rem; font-weight: 500; color: var(--text-secondary);">Contact Preferences</div>
        
        <div id="common-groups-section">
            <div class="info-row-wa-new" style="border-bottom: none;">
                <i class="bi bi-people-fill" style="color: var(--text-secondary); margin-right: 15px;"></i>
                <div style="flex:1;">
                    <div class="label">Groups in common</div>
                </div>
            </div>
            <div id="common-groups-list" style="padding-bottom: 5px;">
                <!-- Populated via JS -->
            </div>
        </div>

        <!-- Action Buttons ARRAY -->
        <div style="padding: 10px 20px 20px;">
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                <button class="pref-btn block-btn" onclick="execSidebarChatAction('block')">
                    <i class="bi bi-slash-circle"></i> Block Contact
                </button>
                <button class="pref-btn clear-btn" onclick="execSidebarChatAction('clear')">
                    <i class="bi bi-trash"></i> Clear Chat
                </button>
                <button class="pref-btn report-btn" onclick="execSidebarChatAction('report')">
                    <i class="bi bi-flag"></i> Report
                </button>
                <button class="pref-btn delete-btn" onclick="execSidebarChatAction('delete')">
                    <i class="bi bi-trash3"></i> Delete
                </button>
            </div>
        </div>
    </div>

  </div> <!-- /scroll-container -->
</div> <!-- /info-sidebar -->

  </div> <!-- /scroll-container -->
</div> <!-- /info-sidebar -->

<style>
/* ── Enhanced Info Sidebar ── */
.info-row-wa-new {
    display: flex;
    align-items: center;
    padding: 14px 20px;
    border-bottom: 1px solid var(--border);
    transition: background .2s;
}
.info-row-wa-new:last-child { border-bottom: none; }
.info-row-wa-new .label { font-size: 0.95rem; color: var(--text-primary); font-weight: 400; }
.info-row-wa-new .sub-label { font-size: 0.8rem; color: var(--text-secondary); margin-top: 2px; }

.info-action-btn-circle {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    min-width: 60px;
}
.info-action-btn-circle .circle-icon {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    border: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--wa-green);
    font-size: 1.2rem;
    transition: background .2s;
}
.info-action-btn-circle:hover .circle-icon { background: var(--bg-hover); }
.info-action-btn-circle span { font-size: 0.8rem; color: var(--wa-green); }

.pref-btn {
    padding: 10px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: transparent;
    color: var(--text-secondary);
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    transition: all .2s;
}
.pref-btn:hover { background: var(--bg-hover); }
.pref-btn.block-btn, .pref-btn.report-btn, .pref-btn.clear-btn, .pref-btn.delete-btn { color: #ef697a; }
.pref-btn.block-btn:hover, .pref-btn.report-btn:hover, .pref-btn.clear-btn:hover, .pref-btn.delete-btn:hover { background: #fff5f5; border-color: #ef697a; }
[data-theme="dark"] .pref-btn:hover { background: #2a3942; }

.common-group-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 10px 20px;
    cursor: pointer;
    transition: background .2s;
}
.common-group-item:hover { background: var(--bg-hover); }
.common-group-item .g-avatar {
    width: 40px; height: 40px; border-radius: 50%;
    background: var(--accent); color: #fff;
    display: flex; align-items: center; justify-content: center;
    background-size: cover;
}
.common-group-item .g-info .g-name { font-size: 0.95rem; color: var(--text-primary); }
.common-group-item .g-info .g-meta { font-size: 0.8rem; color: var(--text-secondary); }
</style>
