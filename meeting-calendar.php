<?php
// meeting-calendar.php
// Interactive calendar view for all meetings in the CRM.

require_once 'config.php';
require_once 'functions.php';
requireLogin();

$role = getUserRole();
if (!in_array($role, ['admin', 'sales', 'manager'])) {
    die("Access denied.");
}

$user_id = $_SESSION['id'];

// Build SQL Query matching roles
$where = " WHERE 1=1";
$params = [];

if ($role === 'sales') {
    $where .= " AND (m.assigned_to = ? OR m.created_by = ?)";
    $params[] = $user_id;
    $params[] = $user_id;
}

// Fetch all meetings for calendar rendering
$query = "SELECT m.*, l.company_name, l.person_name, l.mobile, l.email, 
                 u1.username AS assigned_user_name 
          FROM meetings m
          LEFT JOIN leads l ON m.lead_id = l.id
          LEFT JOIN users u1 ON m.assigned_to = u1.id
          $where";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$raw_meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$events = [];
foreach ($raw_meetings as $m) {
    // Map status to calendar background colors
    $st = strtolower($m['meeting_status']);
    $color = '#6c757d'; // default gray
    if ($st === 'scheduled') $color = '#4361ee'; // primary blue
    elseif ($st === 'ongoing') $color = '#0ea5e9'; // info cyan
    elseif ($st === 'completed') $color = '#10b981'; // success green
    elseif ($st === 'postponed') $color = '#f59e0b'; // warning yellow
    elseif ($st === 'cancelled') $color = '#ef4444'; // danger red
    elseif ($st === 'no show') $color = '#1e293b'; // dark slate

    $events[] = [
        'id' => $m['id'],
        'title' => $m['company_name'] . ' - ' . $m['meeting_title'],
        'start' => $m['meeting_start'],
        'end' => $m['meeting_end'],
        'backgroundColor' => $color,
        'borderColor' => $color,
        'textColor' => ($st === 'postponed') ? '#1e293b' : '#ffffff',
        'extendedProps' => [
            'meeting_title' => $m['meeting_title'],
            'company_name' => $m['company_name'],
            'person_name' => $m['person_name'],
            'mobile' => $m['mobile'],
            'email' => $m['email'] ?: 'N/A',
            'meeting_type' => $m['meeting_type'],
            'meeting_status' => $m['meeting_status'],
            'assigned_user_name' => $m['assigned_user_name'] ?: 'N/A',
            'meeting_address' => $m['meeting_address'] ?: '',
            'meeting_notes' => $m['meeting_notes'] ?: ''
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meeting Calendar | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    
    <!-- FullCalendar v6 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
    <style>
        #calendar {
            background: #fff;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
            border: 1px solid #f1f5f9;
        }
        .fc-event {
            cursor: pointer;
            padding: 3px 6px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .legend-dot {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <?php include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
                <h5 class="fw-bold mb-0"><i class="bi bi-calendar3 me-2 text-primary"></i>Meeting Calendar</h5>
                <a href="meetings.php" class="btn btn-primary px-4 fw-bold shadow-sm btn-sm"><i class="bi bi-list-ul me-1"></i> DIRECTORY VIEW</a>
            </div>

            <!-- Legend Section -->
            <div class="card shadow-sm border-0 rounded-4 mb-4">
                <div class="card-body p-3 d-flex flex-wrap gap-3 align-items-center justify-content-start">
                    <span class="small fw-bold text-muted text-uppercase me-2">Status Key:</span>
                    <span class="small"><span class="legend-dot" style="background:#4361ee;"></span> Scheduled</span>
                    <span class="small"><span class="legend-dot" style="background:#0ea5e9;"></span> Ongoing</span>
                    <span class="small"><span class="legend-dot" style="background:#10b981;"></span> Completed</span>
                    <span class="small"><span class="legend-dot" style="background:#f59e0b;"></span> Postponed</span>
                    <span class="small"><span class="legend-dot" style="background:#ef4444;"></span> Cancelled</span>
                    <span class="small"><span class="legend-dot" style="background:#1e293b;"></span> No Show</span>
                </div>
            </div>

            <!-- Calendar Container -->
            <div class="row">
                <div class="col-12">
                    <div id="calendar"></div>
                </div>
            </div>

        </div>
        <?php include 'footer.php'; ?>
    </main>

    <!-- MEETING DETAILS MODAL -->
    <div class="modal fade" id="calendarDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 15px;">
                <div class="modal-header bg-primary text-white" style="border-radius: 15px 15px 0 0;">
                    <h6 class="modal-title fw-bold text-white"><i class="bi bi-eye-fill me-2"></i>Meeting Schedule Details</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                        <div class="rounded-4 bg-primary text-white fw-bold fs-4 me-3 d-flex align-items-center justify-content-center" style="width:50px; height:50px;" id="c-avatar">M</div>
                        <div>
                            <h5 class="fw-bold mb-1" id="c-title"></h5>
                            <span class="badge rounded-pill px-3 py-1" id="c-status-badge"></span>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Company</div>
                            <div class="fw-bold" id="c-company"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Person</div>
                            <div class="fw-bold" id="c-person"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Mobile</div>
                            <div class="fw-bold" id="c-mobile"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Email</div>
                            <div class="fw-bold" id="c-email"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Start Time</div>
                            <div class="fw-bold text-primary" id="c-start"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">End Time</div>
                            <div class="fw-bold text-primary" id="c-end"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Meeting Type</div>
                            <div class="fw-bold" id="c-type"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Assigned Staff</div>
                            <div class="fw-bold" id="c-assigned"></div>
                        </div>
                        <div class="col-12" id="c-address-sec">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Meeting Location/Link</div>
                            <p class="mb-0 small text-dark fw-semibold" id="c-address"></p>
                        </div>
                        <div class="col-12" id="c-notes-sec">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Description/Notes</div>
                            <p class="mb-0 small text-dark fw-semibold" id="c-notes"></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                themeSystem: 'standard',
                events: <?= json_encode($events) ?>,
                eventClick: function(info) {
                    var m = info.event.extendedProps;
                    
                    $('#c-title').text(m.meeting_title);
                    $('#c-company').text(m.company_name);
                    $('#c-person').text(m.person_name);
                    $('#c-mobile').text(m.mobile);
                    $('#c-email').text(m.email || 'N/A');
                    
                    // Format output times nicely
                    var startText = formatDateStr(info.event.start);
                    var endText = info.event.end ? formatDateStr(info.event.end) : 'N/A';
                    $('#c-start').text(startText);
                    $('#c-end').text(endText);
                    
                    $('#c-type').text(m.meeting_type);
                    $('#c-assigned').text(m.assigned_user_name || 'N/A');
                    $('#c-status-badge').text(m.meeting_status).attr('class', 'badge rounded-pill px-3 py-1 ' + getStatusStyleClass(m.meeting_status));
                    
                    if(m.meeting_address) {
                        $('#c-address').html(m.meeting_address.replace(/\n/g, '<br>'));
                        $('#c-address-sec').show();
                    } else {
                        $('#c-address-sec').hide();
                    }
                    
                    if(m.meeting_notes) {
                        $('#c-notes').html(m.meeting_notes.replace(/\n/g, '<br>'));
                        $('#c-notes-sec').show();
                    } else {
                        $('#c-notes-sec').hide();
                    }

                    var modal = new bootstrap.Modal(document.getElementById('calendarDetailsModal'));
                    modal.show();
                }
            });
            calendar.render();
        });

        function formatDateStr(dateObj) {
            var d = new Date(dateObj);
            var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            var day = d.getDate();
            var month = months[d.getMonth()];
            var year = d.getFullYear();
            var hours = d.getHours();
            var minutes = d.getMinutes();
            var ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12; // the hour '0' should be '12'
            minutes = minutes < 10 ? '0'+minutes : minutes;
            return day + ' ' + month + ', ' + year + ' ' + hours + ':' + minutes + ' ' + ampm;
        }

        function getStatusStyleClass(status) {
            var st = status.toLowerCase();
            if (st === 'scheduled') return 'bg-primary text-white';
            if (st === 'ongoing') return 'bg-info text-white';
            if (st === 'completed') return 'bg-success text-white';
            if (st === 'postponed') return 'bg-warning text-dark';
            if (st === 'cancelled') return 'bg-danger text-white';
            return 'bg-secondary text-white';
        }
    </script>
</body>
</html>
