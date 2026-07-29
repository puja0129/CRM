<style>
    /* Prevent content from being hidden behind fixed footer */
    body { padding-bottom: 70px !important; }

    .site-footer {
        position: fixed;
        bottom: 0;
        right: 0;
        left: 260px;
        height: 50px;
        background: #fff;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        transition: all 0.3s ease;
    }

    body.sidebar-hidden .site-footer { left: 0 !important; }
    @media (max-width: 991px) {
        .site-footer { left: 0 !important; }
    }
</style>

    </main> <footer class="site-footer">
        <p class="fs-11 text-muted fw-medium text-uppercase mb-0">
            Copyright &copy; <script>document.write(new Date().getFullYear());</script>
            <a href="https://vibetechlabs.com/" target="_blank" style="color: #4361ee; text-decoration: none; font-weight: 700;">VIBETECH LABS</a>
        </p>
    </footer>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/vendors/js/daterangepicker.min.js"></script>
    <script src="assets/vendors/js/apexcharts.min.js"></script>
    <script src="assets/vendors/js/circle-progress.min.js"></script>
    <script src="assets/js/theme-custom.js"></script>
    <script src="assets/js/common-init.min.js"></script>
    <script src="assets/js/dashboard-init.min.js"></script>
    <script src="assets/js/theme-customizer-init.min.js"></script>
    <script>
        $(function () {
            if ($.fn.tooltip) $('[data-bs-toggle="tooltip"]').tooltip();

            // ==========================================
            // REAL-TIME CHAT NOTIFICATIONS (POLLING)
            // ==========================================
            let lastUnreadCount = -1; 
            const notificationSound = new Audio('https://assets.mixkit.co/active_storage/sfx/2358/2358-preview.mp3');

            function checkChatNotifications() {
                const isSubfolder = window.location.pathname.includes('/hr/') || window.location.pathname.includes('/tech/') || window.location.pathname.includes('/chat-system/');
                const apiUrl = isSubfolder ? '../chat_notif_check.php' : 'chat_notif_check.php';
                
                $.ajax({
                    url: apiUrl,
                    method: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        const count = parseInt(data.unread_count);
                        
                        // Update Badges
                        updateBadge('nav-chat-badge', count);
                        updateBadge('sidebar-chat-badge', count);
                        
                        // Update Total Notification Badge
                        const leadCount = parseInt($('#nav-general-badge').data('lead-count') || 0);
                        const taskCount = parseInt($('#nav-general-badge').data('task-count') || 0);
                        const total = count + leadCount + taskCount;
                        updateBadge('nav-general-badge', total);

                        // Browser Tab Badge
                        updateTabTitle(count);

                        // Dashboard Widget Update (if exists)
                        if ($('#dash-chat-widget').length) {
                            $('#dash-chat-count').text(count);
                            if (count > 0) {
                                $('#dash-chat-badge').show();
                            } else {
                                $('#dash-chat-badge').hide();
                            }
                            
                            if (data.latest) {
                                $('#dash-chat-sender').text(data.latest.sender_name);
                                $('#dash-chat-preview').text(data.latest.message);
                                $('#dash-chat-time').text(data.latest.time_ago);
                                $('#dash-chat-empty').hide();
                                $('#dash-chat-data').show();
                            } else {
                                $('#dash-chat-empty').show();
                                $('#dash-chat-data').hide();
                            }
                        }

                        // Show Toast if count increased
                        if (lastUnreadCount !== -1 && count > lastUnreadCount && data.latest) {
                            showChatToast(data.latest);
                        }
                        
                        lastUnreadCount = count;
                    },
                    error: function(err) {
                        console.log("Notif check failed", err);
                    }
                });
            }

            function updateBadge(id, count) {
                const badge = $('#' + id);
                if (count > 0) {
                    badge.text(count).show();
                    if (id === 'nav-general-badge') {
                        badge.addClass('animate__pulse animate__infinite');
                    }
                } else {
                    badge.hide();
                }
            }

            function updateTabTitle(count) {
                const originalTitle = document.title.replace(/^\(\d+\)\s/, '');
                if (count > 0) {
                    document.title = `(${count}) ${originalTitle}`;
                } else {
                    document.title = originalTitle;
                }
            }

            function showChatToast(msg) {
                // Play notification sound
                notificationSound.play().catch(function(e) { 
                    console.log("Audio play blocked or failed", e); 
                });

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: `New message from ${msg.sender_name}`,
                        text: msg.message,
                        icon: 'info',
                        toast: true,
                        position: 'bottom-end',
                        showConfirmButton: true,
                        confirmButtonText: 'View Chat',
                        timer: 5000,
                        timerProgressBar: true,
                        didOpen: (toast) => {
                            toast.addEventListener('mouseenter', Swal.stopTimer)
                            toast.addEventListener('mouseleave', Swal.resumeTimer)
                            toast.addEventListener('click', () => {
                                window.location.href = 'chat-system/index.php';
                            })
                        }
                    });
                } else {
                    // Fallback to original custom toast if Swal is missing
                    $('.chat-toast').remove();
                    const toastHtml = `
                        <div class="chat-toast shadow-lg border-0" onclick="window.location.href='chat-system/index.php'">
                            <div class="d-flex align-items-center gap-3">
                                <div class="toast-avatar">
                                    ${msg.sender_avatar ? `<img src="${msg.sender_avatar}" alt="avatar">` : `<i class="bi bi-person-circle"></i>`}
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <div class="fw-bold fs-12 text-dark">${msg.sender_name}</div>
                                    <div class="fs-11 text-muted text-truncate">${msg.message}</div>
                                </div>
                                <div class="toast-close" onclick="event.stopPropagation(); $(this).closest('.chat-toast').fadeOut();">
                                    <i class="bi bi-x-lg"></i>
                                </div>
                            </div>
                        </div>
                    `;
                    $('body').append(toastHtml);
                    $('.chat-toast').fadeIn(300);
                    setTimeout(() => { $('.chat-toast').fadeOut(500, function() { $(this).remove(); }); }, 5000);
                }
            }

            // Start polling every 3 seconds
            setInterval(checkChatNotifications, 3000);
            checkChatNotifications(); // Initial check
        });
    </script>

    <style>
        .chat-toast {
            position: fixed;
            bottom: 80px;
            right: 20px;
            background: #fff;
            padding: 15px 20px;
            border-radius: 12px;
            min-width: 280px;
            max-width: 350px;
            z-index: 9999;
            cursor: pointer;
            border-left: 4px solid #4361ee !important;
            display: none;
            transition: transform 0.2s;
        }
        .chat-toast:hover { transform: translateY(-3px); }
        .toast-avatar { width: 40px; height: 40px; border-radius: 50%; background: #eef2ff; color: #4361ee; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; overflow: hidden; }
        .toast-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .toast-close { color: #cbd5e1; cursor: pointer; padding: 5px; font-size: 10px; }
        .toast-close:hover { color: #ef4444; }
    </style>
</body>
</html>