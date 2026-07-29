/**
 * VTL CRM Message Factory System
 * Handles 10+ different message formats dynamically
 * Fixed: timerHtml, reactHtml undefined vars, reactions, context menu
 */

const MessageFactory = {

    // ============================================================
    // MESSAGE LAYOUTS - Each format has its own template
    // ============================================================

    layouts: {

        // 1. TEXT - Standard chat message
        text: (msg, isSent) => {
            let text = MessageFactory.escapeHtml(msg.message || '');
            // Parse mentions: @username
            text = text.replace(/@(\w+)/g, '<span class="mention-tag">@$1</span>');
            const editedLabel = msg.edited_at ? `<span class="edited-label"> (edited)</span>` : '';
            return `<div class="msg-text">${text}${editedLabel}</div>`;
        },

        // 2. IMAGE - Photo with lightbox
        image: (msg, isSent) => {
            if (!msg.file) return MessageFactory.layouts.text(msg, isSent);
            const fileName = msg.file.split('/').pop();
            const caption  = msg.message && !msg.message.startsWith('📄') && !msg.message.startsWith('📷') && !msg.message.startsWith('📸')
                ? `<div class="img-caption">${MessageFactory.escapeHtml(msg.message)}</div>` : '';
            return `
                <div class="chat-img-wrap">
                    <img src="${msg.file}" class="chat-img" onclick="openLightbox('${msg.file.replace(/'/g,"\\'")}');event.stopPropagation();" loading="lazy" alt="Image">
                    <a href="${msg.file}" download="${fileName}" class="img-dl-btn" title="Download" onclick="event.stopPropagation()">
                        <i class="bi bi-download"></i>
                    </a>
                </div>${caption}`;
        },

        // 3. VIDEO - Inline player
        video: (msg, isSent) => {
            if (!msg.file) return MessageFactory.layouts.text(msg, isSent);
            const fileName = msg.file.split('/').pop();
            return `
                <div style="position:relative;display:inline-block;max-width:280px">
                    <video controls src="${msg.file}" style="max-width:280px;border-radius:8px;display:block" preload="metadata"></video>
                    <a href="${msg.file}" download="${fileName}"
                       style="position:absolute;top:8px;right:8px;background:rgba(0,0,0,.55);color:#fff;width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;text-decoration:none;font-size:.85rem;"
                       title="Download" onclick="event.stopPropagation()">
                        <i class="bi bi-download"></i>
                    </a>
                </div>`;
        },

        // 4. AUDIO/VOICE - Player
        audio: (msg, isSent) => {
            if (!msg.file) return '';
            const meta = msg.metadata || {};
            const duration = meta.duration || '';
            const durText  = duration ? ` · ${duration}s` : '';
            return `
                <div class="voice-player">
                    <i class="bi bi-mic-fill" style="color:var(--accent);font-size:1.1rem;flex-shrink:0"></i>
                    <audio controls preload="none" style="flex:1;height:32px">
                        <source src="${msg.file}">
                    </audio>
                    <span style="font-size:.75rem;color:var(--text-secondary);white-space:nowrap">${durText}</span>
                    <a href="${msg.file}" download class="voice-dl" title="Download voice note" onclick="event.stopPropagation()">
                        <i class="bi bi-download"></i>
                    </a>
                </div>`;
        },

        // 5. VOICE - Same as audio
        voice: (msg, isSent) => MessageFactory.layouts.audio(msg, isSent),

        // 6. DOCUMENT/FILE - File card with icon
        document: (msg, isSent) => {
            if (!msg.file) return MessageFactory.layouts.text(msg, isSent);
            const fileName = msg.file.split('/').pop();
            const ext      = fileName.split('.').pop().toLowerCase();
            const icon     = MessageFactory.getFileIcon(ext);
            const size     = msg.file_size_formatted || MessageFactory.formatFileSize(msg.file_size || 0);
            return `
                <a href="${msg.file}" target="_blank" class="file-card" onclick="event.stopPropagation()">
                    <span class="fi"><i class="bi ${icon.icon}" style="color:${icon.color}"></i></span>
                    <span class="fm">
                        <span class="fn">${MessageFactory.escapeHtml(fileName)}</span>
                        <span class="fs">${size}</span>
                    </span>
                    <span class="dl-btn" onclick="event.preventDefault();event.stopPropagation();MessageFactory.downloadFile('${msg.file}','${fileName}')">
                        <i class="bi bi-download"></i>
                    </span>
                </a>`;
        },

        // 7. FILE - Same as document
        file: (msg, isSent) => MessageFactory.layouts.document(msg, isSent),

        // 8. CODE SNIPPET
        code: (msg, isSent) => {
            const code     = msg.message || '';
            const meta     = msg.metadata || {};
            const language = meta.language || 'code';
            return `
                <div class="code-snippet">
                    <div class="code-header">
                        <i class="bi bi-code-slash"></i>
                        <span>${language}</span>
                        <button onclick="MessageFactory.copyCode(this);event.stopPropagation();" class="copy-code-btn" title="Copy">
                            <i class="bi bi-clipboard"></i>
                        </button>
                    </div>
                    <pre><code class="language-${language}">${MessageFactory.escapeHtml(code)}</code></pre>
                </div>`;
        },

        // 9. LINK - Rich link preview
        link: (msg, isSent) => {
            const meta        = msg.metadata || {};
            const url         = meta.url || msg.message;
            const title       = meta.title || 'Link';
            const description = meta.description || url;
            const image       = meta.image || '';
            return `
                <a href="${url}" target="_blank" class="link-preview" onclick="event.stopPropagation()">
                    ${image ? `<img src="${image}" class="link-img" alt="Preview">` : ''}
                    <div class="link-content">
                        <div class="link-title">${MessageFactory.escapeHtml(title)}</div>
                        <div class="link-desc">${MessageFactory.escapeHtml(description)}</div>
                        <div class="link-url"><i class="bi bi-link-45deg"></i> ${MessageFactory.escapeHtml(url)}</div>
                    </div>
                </a>`;
        },

        // 10. LOCATION
        location: (msg, isSent) => {
            const meta    = msg.metadata || {};
            const lat     = meta.latitude  || 0;
            const lng     = meta.longitude || 0;
            const address = meta.address   || `${lat}, ${lng}`;
            const mapUrl  = `https://www.openstreetmap.org/?mlat=${lat}&mlon=${lng}#map=15/${lat}/${lng}`;
            return `
                <a href="${mapUrl}" target="_blank" class="location-card" onclick="event.stopPropagation()">
                    <div class="location-icon"><i class="bi bi-geo-alt-fill"></i></div>
                    <div class="location-info">
                        <div class="location-title">📍 Location</div>
                        <div class="location-address">${MessageFactory.escapeHtml(address)}</div>
                        <div class="location-coords">${Number(lat).toFixed(6)}, ${Number(lng).toFixed(6)}</div>
                    </div>
                </a>`;
        },

        // 11. CONTACT
        contact: (msg, isSent) => {
            const meta    = msg.metadata || {};
            const name    = meta.name    || 'Contact';
            const phone   = meta.phone   || '';
            const email   = meta.email   || '';
            const company = meta.company || '';
            return `
                <div class="contact-card">
                    <div class="contact-avatar"><i class="bi bi-person-circle"></i></div>
                    <div class="contact-info">
                        <div class="contact-name">${MessageFactory.escapeHtml(name)}</div>
                        ${phone   ? `<div class="contact-detail"><i class="bi bi-telephone"></i> ${phone}</div>`   : ''}
                        ${email   ? `<div class="contact-detail"><i class="bi bi-envelope"></i> ${email}</div>`    : ''}
                        ${company ? `<div class="contact-detail"><i class="bi bi-building"></i> ${company}</div>`  : ''}
                    </div>
                </div>`;
        },

        // 12. SYSTEM - System alerts/notifications
        system: (msg, isSent) => {
            let message = msg.message || '';
            let icon    = (msg.metadata && msg.metadata.icon) ? msg.metadata.icon : '';
            if (!message.startsWith('⚠️') && !message.startsWith('📸') && !message.startsWith('📷') && icon) {
                message = icon + ' ' + message;
            }
            return `
                <div class="system-alert">
                    <span class="system-text">${MessageFactory.escapeHtml(message)}</span>
                </div>`;
        }
    },

    // ============================================================
    // MAIN RENDER FUNCTION
    // ============================================================

    render: function(msg, currentUserId, isGroup = false) {
        const isSent = parseInt(msg.sender_id) === parseInt(currentUserId);
        const cls    = isSent ? 'sent' : 'recv';
        const time   = MessageFactory.formatTime(msg.created_at);

        // Check if message was deleted
        if (msg.is_deleted == 1 || msg.is_deleted === true) {
            return `
                <div class="msg-wrap ${cls}" id="msg-${msg.id}" data-id="${msg.id}" data-type="deleted">
                    <div class="bubble-wrap">
                        <div class="msg text" style="color:var(--text-secondary); font-style:italic; padding-right:60px;">
                            <i class="bi bi-ban"></i> This message was deleted
                            <span class="time">${time}</span>
                        </div>
                    </div>
                </div>`;
        }

        // Determine message type
        let type = msg.type || 'text';
        if (msg.file) {
            const ext = msg.file.split('.').pop().toLowerCase();
            if (['jpg','jpeg','png','gif','webp','bmp'].includes(ext)) type = 'image';
            else if (['mp4','webm','mov','avi'].includes(ext))          type = 'video';
            else if (['mp3','wav','ogg'].includes(ext) || type === 'voice') type = 'audio';
            else if (type === 'image' || type === 'video')              { /* keep */ }
            else type = 'document';
        }

        // System messages — simple centered pill, no bubble
        if (type === 'system') {
            return `
                <div class="msg-wrap system" id="msg-${msg.id}" data-id="${msg.id}" data-type="system">
                    <div class="system-msg-wrap">
                        ${MessageFactory.layouts.system(msg, isSent)}
                    </div>
                </div>`;
        }

        // ── Sender Name (For Groups) ──
        let senderNameHtml = '';
        if (isGroup && !isSent && msg.sender_name) {
            const colors = ['#e91e63', '#9c27b0', '#673ab7', '#3f51b5', '#2196f3', '#03a9f4', '#00bcd4', '#009688', '#4caf50', '#8bc34a', '#cddc39', '#ffeb3b', '#ffc107', '#ff9800', '#ff5722'];
            const color  = colors[parseInt(msg.sender_id) % colors.length];
            senderNameHtml = `<div class="sender-name" style="color:${color}; font-weight:600; font-size:.82rem; margin-bottom:2px; cursor:pointer;">${MessageFactory.escapeHtml(msg.sender_name)}</div>`;
        }

        // ── Reply preview ──
        let replyHtml = '';
        if (msg.parent_id && msg.parent_text) {
            replyHtml = `<div class="reply-preview"><strong>${MessageFactory.escapeHtml(msg.parent_sender||'')}</strong><br>${MessageFactory.escapeHtml((msg.parent_text||'').substring(0,60))}</div>`;
        }

        // ── Ephemeral badge ──
        let ephemeralHtml = '';
        if (msg.is_ephemeral == 1 || msg.is_ephemeral === true) {
            ephemeralHtml = `<div class="ephemeral-badge"><i class="bi bi-fire"></i> 24h</div>`;
        }

        // ── Selection Checkbox ──
        const checkboxHtml = `
            <div class="msg-selection-wrap">
                <input type="checkbox" class="msg-select-check" data-id="${msg.id}" onchange="updateSelectionCount()">
            </div>
        `;

        // ── View Once ──
        let contentHtml = '';
        if (msg.is_view_once == 1 || msg.is_view_once === true) {
            if (msg.is_opened == 1 || msg.is_opened === true) {
                const icon = type === 'text' ? '㊙️' : '📸';
                contentHtml = `<div style="font-size:.82rem;opacity:.5;font-style:italic">${icon} ${type === 'text' ? 'Message' : 'Photo'} opened</div>`;
            } else {
                const isVideo = type === 'video';
                const label   = type === 'text' ? 'Message' : (isVideo ? 'Video' : 'Photo');
                const voIcon  = type === 'text' ? 'bi-chat-dots-fill' : (isVideo ? 'bi-play-circle-fill' : 'bi-eye-fill');
                contentHtml   = `
                    <div class="view-once-wrap" onclick="openViewOnce(${msg.id}, '${(msg.file||'').replace(/'/g,"\\'")}', ${isVideo ? 'true' : 'false'}, '${MessageFactory.escapeHtml(msg.message||'')}');event.stopPropagation();">
                        <i class="bi ${voIcon}" style="font-size:1.5rem"></i>
                        <div>
                            <div style="font-weight:700;font-size:.9rem">View Once ${label}</div>
                            <div style="font-size:.75rem;opacity:.8">Tap to ${type === 'text' ? 'read' : 'view'} · disappears after</div>
                        </div>
                    </div>`;
            }
        } else {
            const layout = MessageFactory.layouts[type] || MessageFactory.layouts.text;
            contentHtml  = layout(msg, isSent);
        }

        // ── Auto-delete timer ──
        let timerHtml = '';
        if (msg.expires_at) {
            timerHtml = `<span class="auto-delete-timer" data-expires="${msg.expires_at}" data-msg-id="${msg.id}"><i class="bi bi-hourglass-split"></i></span>`;
        }

        // ── Read ticks ──
        let ticks = '';
        if (isSent) {
            ticks = msg.read_at
                ? `<span class="tick read">✓✓</span>`
                : `<span class="tick">✓</span>`;
        }

        // ── Reactions ──
        let reactHtml = '';
        if (msg.reactions && msg.reactions.length > 0) {
            const grouped = {};
            msg.reactions.forEach(r => {
                grouped[r.reaction] = (grouped[r.reaction] || 0) + 1;
            });
            const chips = Object.entries(grouped).map(([emoji, count]) =>
                `<span class="react-chip" onclick="addReactionDirect(${msg.id},'${emoji}');event.stopPropagation();">${emoji}${count > 1 ? ' '+count : ''}</span>`
            ).join('');
            reactHtml = `<div class="reactions-row">${chips}</div>`;
        }

        // ── Hover actions ──
        const actionsHtml = `
            <div class="msg-actions">
                <button class="msg-act-btn" onclick="showEmojiPicker(${msg.id},this);event.stopPropagation();" title="React">😊</button>
                <button class="msg-act-btn" onclick="startReply(${msg.id},'${MessageFactory.escapeHtml((msg.message||'📎 Attachment').replace(/'/g,"\\'"))}','${isSent ? 'You' : 'Them'}');event.stopPropagation();" title="Reply"><i class="bi bi-reply-fill"></i></button>
                <button class="msg-act-btn msg-menu-btn" onclick="openContextMenu(event,${msg.id},'${MessageFactory.escapeHtml((msg.message||'').replace(/'/g,"\\'"))}');" title="More">
                    <i class="bi bi-chevron-down"></i>
                </button>
            </div>`;

        // ── Final HTML ──
        return `
            <div class="msg-wrap ${cls}" id="msgwrap-${msg.id}" data-id="${msg.id}" data-type="${type}">
                ${checkboxHtml}
                <div class="bubble-wrap">
                    ${actionsHtml}
                    <div class="msg ${type}">
                        ${senderNameHtml}
                        ${replyHtml}
                        ${ephemeralHtml}
                        <div class="content">${contentHtml}</div>
                        <span class="time">${time}${ticks}${timerHtml}</span>
                    </div>
                </div>
                ${reactHtml}
            </div>`;
    },


    // ============================================================
    // HELPER FUNCTIONS
    // ============================================================

    escapeHtml: function(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = String(text);
        return div.innerHTML;
    },

    formatTime: function(dateStr) {
        if (!dateStr) return '';
        try {
            const d = new Date(dateStr.replace(' ', 'T'));
            return d.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
        } catch(e) { return ''; }
    },

    formatDuration: function(seconds) {
        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = seconds % 60;
        if (h > 0) return `${h}h ${m}m`;
        if (m > 0) return `${m}m ${s}s`;
        return `${s}s`;
    },

    formatFileSize: function(bytes) {
        if (!bytes || bytes === 0) return '';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    },

    getFileIcon: function(ext) {
        const icons = {
            pdf:  {icon: 'bi-file-earmark-pdf-fill',   color: '#e74c3c'},
            doc:  {icon: 'bi-file-earmark-word-fill',  color: '#2980b9'},
            docx: {icon: 'bi-file-earmark-word-fill',  color: '#2980b9'},
            xls:  {icon: 'bi-file-earmark-excel-fill', color: '#27ae60'},
            xlsx: {icon: 'bi-file-earmark-excel-fill', color: '#27ae60'},
            ppt:  {icon: 'bi-file-earmark-ppt-fill',   color: '#e67e22'},
            pptx: {icon: 'bi-file-earmark-ppt-fill',   color: '#e67e22'},
            zip:  {icon: 'bi-file-earmark-zip-fill',   color: '#95a5a6'},
            rar:  {icon: 'bi-file-earmark-zip-fill',   color: '#95a5a6'},
            txt:  {icon: 'bi-file-earmark-text-fill',  color: '#7f8c8d'},
            csv:  {icon: 'bi-file-earmark-spreadsheet-fill', color: '#16a085'},
            sql:  {icon: 'bi-database-fill',           color: '#8e44ad'},
            js:   {icon: 'bi-filetype-js',             color: '#f39c12'},
            php:  {icon: 'bi-filetype-php',            color: '#9b59b6'},
            html: {icon: 'bi-filetype-html',           color: '#e74c3c'},
            css:  {icon: 'bi-filetype-css',            color: '#3498db'},
            json: {icon: 'bi-filetype-json',           color: '#2ecc71'},
            mp4:  {icon: 'bi-file-earmark-play-fill',  color: '#e74c3c'},
            mp3:  {icon: 'bi-file-earmark-music-fill', color: '#9b59b6'},
        };
        return icons[ext] || {icon: 'bi-file-earmark-fill', color: '#95a5a6'};
    },

    copyCode: function(btn) {
        const codeBlock = btn.closest('.code-snippet').querySelector('code');
        const text = codeBlock.textContent;
        navigator.clipboard.writeText(text).then(() => {
            const icon = btn.querySelector('i');
            icon.className = 'bi bi-check2';
            setTimeout(() => { icon.className = 'bi bi-clipboard'; }, 2000);
        });
    },

    downloadFile: function(url, filename) {
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    },

    // ============================================================
    // AUTO-DELETE TIMER SYSTEM
    // ============================================================

    startAutoDeleteTimers: function() {
        const timers = document.querySelectorAll('.auto-delete-timer');
        timers.forEach(timer => {
            if (timer._timerStarted) return;
            timer._timerStarted = true;
            const expiresAt = new Date(timer.dataset.expires.replace(' ', 'T'));
            const msgId     = timer.dataset.msgId;

            const updateTimer = () => {
                const now = new Date();
                const secondsLeft = Math.max(0, Math.floor((expiresAt - now) / 1000));
                if (secondsLeft > 0) {
                    timer.innerHTML = `<i class="bi bi-hourglass-split"></i> ${MessageFactory.formatDuration(secondsLeft)}`;
                    setTimeout(updateTimer, 1000);
                } else {
                    MessageFactory.deleteExpiredMessage(msgId);
                }
            };
            updateTimer();
        });
    },

    deleteExpiredMessage: function(msgId) {
        const msgEl = document.getElementById(`msg-${msgId}`);
        if (msgEl) {
            msgEl.style.opacity = '0';
            msgEl.style.transform = 'scale(0.8)';
            msgEl.style.transition = 'all 0.3s';
            setTimeout(() => msgEl.remove(), 300);
        }
        fetch('delete-expired.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `message_id=${msgId}`
        });
    }
};

// Export for global use
window.MessageFactory = MessageFactory;
