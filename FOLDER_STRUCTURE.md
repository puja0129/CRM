# 📁 CRM Project - Folder Structure

```
crm_project/
│
├── 📂 assets/                          # Frontend assets (CSS, JS, images, SCSS)
│   ├── crm_vtl (1).sql                 # Database SQL dump
│   ├── 📂 css/                         # Compiled CSS stylesheets
│   │   ├── bootstrap.min.css
│   │   ├── bootstrap.min.css.map
│   │   ├── crm-responsive.css
│   │   ├── theme.min.css
│   │   └── theme.min.css.map
│   ├── 📂 images/                      # UI images & icons
│   │   ├── 📂 auth/
│   │   ├── 📂 avatar/
│   │   ├── 📂 banner/
│   │   ├── 📂 brand/
│   │   ├── 📂 file-icons/
│   │   ├── 📂 gallery/
│   │   ├── 📂 general/
│   │   ├── 📂 icons/
│   │   ├── 📂 logo/
│   │   ├── 📂 payment/
│   │   ├── 📂 storage-icons/
│   │   ├── favicon.ico
│   │   ├── logo-abbr.png
│   │   └── logo-full.png
│   ├── 📂 js/                          # JavaScript files
│   │   ├── analytics-init.min.js
│   │   ├── apps-calendar-init.min.js
│   │   ├── apps-chat-init.min.js
│   │   ├── apps-email-init.min.js
│   │   ├── apps-notes-init.min.js
│   │   ├── apps-storage-init.min.js
│   │   ├── apps-tasks-init.min.js
│   │   ├── bootstrap.min.js
│   │   ├── common-init.min.js
│   │   ├── customers-create-init.min.js
│   │   ├── customers-init.min.js
│   │   ├── customers-view-init.min.js
│   │   ├── dashboard-init.min.js
│   │   ├── dashboard-init.min.min.js
│   │   ├── invoice-create-init.min.js
│   │   ├── invoice-view-init.min.js
│   │   ├── leads-init.min.js
│   │   ├── leads-view-init.min.js
│   │   ├── payment-init.min.js
│   │   ├── projects-create-init.min.js
│   │   ├── projects-init.min.js
│   │   ├── projects-view-init.min.js
│   │   ├── proposal-create-init.min.js
│   │   ├── proposal-edit-init.min.js
│   │   ├── proposal-init.min.js
│   │   ├── proposal-view-init.min.js
│   │   ├── reports-leads-init.min.js
│   │   ├── reports-project-init.min.js
│   │   ├── reports-sales-init.min.js
│   │   ├── reports-tmesheets-init.min.js
│   │   ├── settings-init.min.js
│   │   ├── theme-customizer-init.min.js
│   │   ├── widgets-charts-init.min.js
│   │   ├── widgets-lists-init.min.js
│   │   ├── widgets-miscellaneous-init.min.js
│   │   ├── widgets-statistics-init.min.js
│   │   └── widgets-tables-init.min.js
│   ├── 📂 scss/                        # SCSS source files
│   │   ├── 📂 bootstrap/
│   │   ├── 📂 themes/
│   │   └── theme.scss
│   └── 📂 vendors/                     # Third-party vendor libraries
│       ├── 📂 css/
│       ├── 📂 fonts/
│       ├── 📂 img/
│       └── 📂 js/
│
├── 📂 chat-system/                     # WhatsApp-style chat module
│   ├── 📂 uploads/                     # Chat file uploads
│   ├── index.php                       # Main chat page
│   ├── chat-area.php                   # Chat conversation area
│   ├── chat-sidebar.php                # Chat contacts sidebar
│   ├── my-profile-sidebar.php          # User profile panel
│   ├── contact-info-sidebar.php        # Contact details panel
│   ├── contact-info.php                # Contact info page
│   │── # --- Chat Actions ---
│   ├── send-enhanced.php               # Send enhanced messages
│   ├── get-enhanced.php                # Retrieve enhanced messages
│   ├── upload.php                      # File upload handler
│   ├── upload-voice.php                # Voice message upload
│   ├── upload-group-avatar.php         # Group avatar upload
│   ├── delete-message.php              # Delete messages
│   ├── edit-message.php                # Edit messages
│   ├── forward-message.php             # Forward messages
│   ├── pin-message.php                 # Pin/unpin messages
│   ├── star-message.php                # Star messages
│   ├── add-reaction.php                # Message reactions
│   ├── search-messages.php             # Search chat messages
│   ├── get-thread.php                  # Get message thread
│   ├── get-message-info.php            # Message info/details
│   │── # --- Chat Management ---
│   ├── clear-chat.php                  # Clear chat history
│   ├── mute-chat.php                   # Mute/unmute chats
│   ├── pin-chat.php                    # Pin chat conversations
│   ├── mark-read.php                   # Mark messages as read
│   ├── mark-all-read.php              # Mark all as read
│   ├── mark-opened.php                 # Mark messages opened
│   ├── screenshot-alert.php            # Screenshot detection
│   ├── typing-indicator.php            # Typing status
│   │── # --- Group Management ---
│   ├── create-group.php                # Create group chat
│   ├── update-group.php                # Update group settings
│   ├── get-group-details.php           # Get group info
│   ├── get-group-members.php           # List group members
│   │── # --- Contacts & Profile ---
│   ├── update-contact.php              # Update contact info
│   ├── update-contact-meta.php         # Update contact metadata
│   ├── update-profile.php              # Update user profile
│   ├── get-contact-sidebar.php         # Contact sidebar data
│   ├── get-common-groups.php           # Common groups list
│   ├── get-user-info.php               # User information
│   ├── get-user-settings.php           # User settings
│   ├── user-status.php                 # Online/offline status
│   │── # --- Utility ---
│   ├── get-files.php                   # File listing
│   ├── get-tasks-chat.php              # Tasks in chat
│   ├── get_latest_conversations.php    # Latest conversations
│   ├── list_accounts.php               # Account listing
│   ├── manager-stats.php               # Manager statistics
│   │── # --- Styles ---
│   ├── chat-main.css                   # Main chat styles
│   ├── chat-sidebar.css                # Sidebar styles
│   ├── cinematic-theme.css             # Cinematic theme
│   ├── glassmorphism-theme.css         # Glassmorphism theme
│   ├── whatsapp-enhanced.css           # WhatsApp enhanced theme
│   ├── message-formats.css             # Message format styles
│   ├── contact-info-style.css          # Contact info styles
│   │── # --- Scripts ---
│   ├── chat-patch.js                   # Chat patches
│   ├── message-factory.js              # Message rendering
│   └── contact-info-script.js          # Contact info logic
│
├── 📂 fpdf/                            # FPDF PDF generation library
│   ├── 📂 doc/                         # Documentation
│   ├── 📂 font/                        # PDF fonts
│   ├── 📂 makefont/                    # Font generation tools
│   ├── 📂 tutorial/                    # Tutorials
│   ├── fpdf.php                        # Main FPDF class
│   ├── fpdf.css                        # FPDF styles
│   ├── FAQ.htm
│   ├── changelog.htm
│   ├── install.txt
│   └── license.txt
│
├── 📂 hr/                              # Human Resources module
│   ├── 📂 payslips/                    # Payslip management
│   │   ├── create.php                  # Create payslip
│   │   ├── generate_modern.php         # Modern payslip generator
│   │   ├── index.php                   # Payslip listing
│   │   ├── view.php                    # View payslip
│   │   ├── payslip-modern.html         # Modern payslip template
│   │   └── template.html               # Basic payslip template
│   ├── index.php                       # HR module entry
│   ├── candidates.php                  # Candidate management
│   ├── employees.php                   # Employee management
│   ├── hr-view.php                     # HR detail view
│   ├── db_check.php                    # Database health check
│   │── # --- Email System ---
│   ├── hr-email.php                    # Compose HR emails
│   ├── hr-email-log.php                # Email log viewer
│   ├── hr-manage-emails.php            # Manage email accounts
│   ├── hr-templates.php                # Email templates
│   ├── mail_config.php                 # Mail configuration
│   ├── process_mail.php                # Mail processor
│   └── send-mail.php                   # Send mail handler
│
├── 📂 img/                             # Project logo images
│   ├── logo.png
│   ├── logo1.jpg
│   ├── vtl.png
│   └── vtllogo.png
│
├── 📂 tech/                            # Tech team task module
│   ├── index.php                       # Tech entry point
│   ├── task-daily.php                  # Daily task board
│   ├── mark-task-done.php              # Mark task complete
│   ├── save-subtask-ajax.php           # Save subtasks (AJAX)
│   └── update-reg-subtask.php          # Update regular subtasks
│
├── 📂 uploads/                         # User-uploaded files
│   ├── 📂 avatars/                     # User avatar images
│   │   └── user_*.{png,jpg,jpeg}       # Profile pictures
│   └── *.{xlsx,xls}                    # Uploaded spreadsheets (leads data)
│
├── 📂 vendor/                          # Composer dependencies
│   ├── autoload.php                    # Composer autoloader
│   ├── 📂 composer/                    # Composer internals
│   ├── 📂 ezyang/                      # HTML Purifier
│   ├── 📂 maennchen/                   # ZipStream
│   ├── 📂 markbaker/                   # Complex/Matrix math
│   ├── 📂 myclabs/                     # PHP Enum
│   ├── 📂 phpmailer/                   # PHPMailer (email)
│   ├── 📂 phpoffice/                   # PhpSpreadsheet (Excel)
│   ├── 📂 psr/                         # PSR interfaces
│   └── 📂 symfony/                     # Symfony components
│
│── # ============================================
│── # 📄 ROOT FILES
│── # ============================================
│
│── # --- Core / Config ---
├── .htaccess                           # Apache URL rewriting rules
├── config.php                          # Database & app configuration
├── composer.json                       # PHP dependency definitions
├── composer.lock                       # Locked dependency versions
├── functions.php                       # Global utility functions
├── styles.css                          # Global custom styles
│
│── # --- Authentication ---
├── index.php                           # Login page (entry point)
├── register.php                        # User registration
├── logout.php                          # Session logout
│
│── # --- Dashboard ---
├── dashboard.php                       # Main dashboard
├── data.php                            # Dashboard data/analytics
│
│── # --- Layout Components ---
├── navbar.php                          # Top navigation bar
├── sidebar.php                         # Left sidebar menu
├── footer.php                          # Page footer
│
│── # --- Lead Management ---
├── leads.php                           # Leads listing page
├── lead-add.php                        # Add new lead
├── lead-edit.php                       # Edit existing lead
├── lead-delete.php                     # Delete lead
├── lead-get-details.php                # Get lead details (AJAX)
├── view-lead.php                       # View lead details
├── update-lead-status.php              # Update lead status
├── leads-export.php                    # Export leads to Excel
├── save_leads_ajax.php                 # Save leads via AJAX
│
│── # --- Task Management ---
├── tasks.php                           # Tasks listing page
├── tasks-add.php                       # Add new task
├── tasks-edit.php                      # Edit task
├── tasks-delete.php                    # Delete task
├── tasks-export.php                    # Export tasks
├── task-daily.php                      # Daily task view
├── task_edit.php                       # Task edit (alternate)
├── task_delete.php                     # Task delete (alternate)
├── update-task-status.php              # Update task status
├── mark-task-done.php                  # Mark task as done
├── save-subtask-ajax.php               # Save subtasks (AJAX)
├── update-subtask.php                  # Update subtask
├── update-reg-subtask.php              # Update regular subtask
│
│── # --- Package / Service Management ---
├── package.php                         # Packages listing
├── package-add.php                     # Add new package
├── package-edit.php                    # Edit package
├── package-delete.php                  # Delete package
│
│── # --- Quotation System ---
├── quotation.php                       # Quotation listing
├── quotation-create.php                # Create new quotation
├── quotation-list.php                  # Quotation list view
├── quotation-detail.php                # Quotation details
├── quotation-view.php                  # View quotation
├── quotation-pdf.php                   # Generate quotation PDF
│
│── # --- User Management ---
├── user-index.php                      # Users listing
├── user-edit.php                       # Edit user
├── user-view.php                       # View user profile
├── user-delete.php                     # Delete user
│
│── # --- Notifications & Email ---
├── notification_count.php              # Notification counter (AJAX)
├── chat_notif_check.php                # Chat notification check
├── process_mail.php                    # Process outgoing mail
│
│── # --- Database & Migration ---
├── check_db.php                        # Database connection check
├── migrate_db.php                      # Database migrations
├── setup_attendance_db.php             # Attendance DB setup
├── sync_avatars.php                    # Sync user avatars
│
│── # --- SQL Schema Files ---
├── email_logs.sql                      # Email logs table schema
├── email_templates.sql                 # Email templates schema
├── emails.sql                          # Emails table schema
├── employee_emails.sql                 # Employee emails schema
├── hr_candidates.sql                   # HR candidates schema
├── payslips.sql                        # Payslips table schema
├── user_profiles (1).sql               # User profiles schema
├── user_status (1).sql                 # User status schema
├── users (2).sql                       # Users table schema
│
│── # --- Misc ---
└── chat-system.zip                     # Chat system backup archive
```

---

## 📊 Module Summary

| Module             | Location          | Description                                      |
|--------------------|-------------------|--------------------------------------------------|
| **Authentication** | Root (`index.php`) | Login, Register, Logout                          |
| **Dashboard**      | Root              | Main analytics & overview dashboard              |
| **Leads**          | Root              | Lead tracking, status updates, import/export     |
| **Tasks**          | Root + `/tech/`   | Task management with subtasks & daily views      |
| **Packages**       | Root              | Service/package CRUD management                  |
| **Quotations**     | Root              | Quotation creation, PDF generation               |
| **Users**          | Root              | User management & profiles                       |
| **HR**             | `/hr/`            | Employees, candidates, payslips, HR emails       |
| **Chat System**    | `/chat-system/`   | Real-time WhatsApp-style messaging               |
| **PDF Generation** | `/fpdf/`          | PDF document generation (FPDF library)           |

## 🔧 Tech Stack

- **Backend:** PHP (vanilla)
- **Frontend:** Bootstrap, Custom CSS/SCSS, JavaScript
- **Database:** MySQL (via WAMP)
- **Dependencies:** Composer (PHPMailer, PhpSpreadsheet, Symfony)
- **PDF:** FPDF library
- **Server:** Apache (WAMP64)
