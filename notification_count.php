<?php
// notification_count.php
// Centralized logic for notification badges across all modules.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['id'] ?? 0;
$role = $_SESSION['role'] ?? 'sales';
$today = date('Y-m-d');

$leadNotifyCount = 0;
$taskNotifyCount = 0;
$chatNotifyCount = 0;
$leadDetails = [];
$taskDetails = [];

if ($user_id > 0 && isset($pdo)) {
    // 1. Lead Notifications (Meetings & Follow-ups)
    if ($role !== 'tech') {
        if ($role === 'admin') {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE (DATE(meeting_datetime) = ? OR DATE(followup) = ?) AND status NOT IN ('confirm', 'rejected', 'completed')");
            $stmt->execute([$today, $today]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE (DATE(meeting_datetime) = ? OR DATE(followup) = ?) AND assigned_to = ? AND status NOT IN ('confirm', 'rejected', 'completed')");
            $stmt->execute([$today, $today, $user_id]);
        }
        $leadNotifyCount = $stmt->fetchColumn();

        // Details for Lead dropdown
        if ($leadNotifyCount > 0) {
            $lQuery = ($role === 'admin')
                ? "SELECT id, person_name, company_name, mobile, status, meeting_datetime, followup FROM leads WHERE (DATE(meeting_datetime) = ? OR DATE(followup) = ?) AND status NOT IN ('confirm', 'rejected', 'completed') ORDER BY id DESC LIMIT 5"
                : "SELECT id, person_name, company_name, mobile, status, meeting_datetime, followup FROM leads WHERE (DATE(meeting_datetime) = ? OR DATE(followup) = ?) AND assigned_to = ? AND status NOT IN ('confirm', 'rejected', 'completed') ORDER BY id DESC LIMIT 5";
            $lStmt = $pdo->prepare($lQuery);
            if ($role === 'admin')
                $lStmt->execute([$today, $today]);
            else
                $lStmt->execute([$today, $today, $user_id]);
            $leadDetails = $lStmt->fetchAll();
        }
    }

    // 2. Task Notifications (Daily Tasks)
    if ($role === 'admin') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE DATE(task_date) = ? AND status != 'Done'");
        $stmt->execute([$today]);
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE DATE(task_date) = ? AND assigned_to = ? AND status != 'Done'");
        $stmt->execute([$today, $user_id]);
    }
    $taskNotifyCount = $stmt->fetchColumn();

    if ($taskNotifyCount > 0) {
        $tQuery = ($role === 'admin')
            ? "SELECT id, task_title, task_date FROM tasks WHERE DATE(task_date) = ? AND status != 'Done' LIMIT 5"
            : "SELECT id, task_title, task_date FROM tasks WHERE DATE(task_date) = ? AND assigned_to = ? AND status != 'Done' LIMIT 5";
        $tStmt = $pdo->prepare($tQuery);
        if ($role === 'admin')
            $tStmt->execute([$today]);
        else
            $tStmt->execute([$today, $user_id]);
        $taskDetails = $tStmt->fetchAll();
    }

    // 3. Chat Notifications (Unread Internal Chat - Private & Group)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM messages m
        WHERE m.sender_id != ? 
        AND (
            (m.is_group = 0 AND m.receiver_id = ? AND m.read_at IS NULL)
            OR 
            (m.is_group = 1 AND m.receiver_id IN (SELECT group_id FROM chat_group_members WHERE user_id = ?) 
             AND m.created_at > (SELECT IFNULL(last_read_at, '1970-01-01 00:00:00') FROM chat_group_members WHERE group_id = m.receiver_id AND user_id = ?))
        )
    ");
    $stmt->execute([$user_id, $user_id, $user_id, $user_id]);
    $chatNotifyCount = (int)$stmt->fetchColumn();

    // 4. Details for Chat Dropdown
    $chatDetails = [];
    if ($chatNotifyCount > 0) {
        $cStmt = $pdo->prepare("
            SELECT m.message, m.created_at, u.username as sender_name, u.avatar as sender_avatar, m.is_group
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.sender_id != ? 
            AND (
                (m.is_group = 0 AND m.receiver_id = ? AND m.read_at IS NULL)
                OR 
                (m.is_group = 1 AND m.receiver_id IN (SELECT group_id FROM chat_group_members WHERE user_id = ?) 
                 AND m.created_at > (SELECT IFNULL(last_read_at, '1970-01-01 00:00:00') FROM chat_group_members WHERE group_id = m.receiver_id AND user_id = ?))
            )
            ORDER BY m.created_at DESC
            LIMIT 5
        ");
        $cStmt->execute([$user_id, $user_id, $user_id, $user_id]);
        $chatDetails = $cStmt->fetchAll();
    }

    // 5. Meeting Notifications (Reminders & Timing Checks)
    $meetingNotifyCount = 0;
    $meetingDetails = [];
    $tableExists = false;
    try {
        $q = $pdo->query("SHOW TABLES LIKE 'meetings'");
        $tableExists = ($q && $q->rowCount() > 0);
    } catch (Exception $e) {}

    if ($tableExists) {
        $mCond = " WHERE m.meeting_status NOT IN ('Completed', 'Cancelled')";
        $mParams = [];
        if ($role === 'sales') {
            $mCond .= " AND (m.assigned_to = ? OR m.created_by = ?)";
            $mParams[] = $user_id;
            $mParams[] = $user_id;
        }

        $mStmt = $pdo->prepare("SELECT m.*, l.company_name, l.person_name, l.mobile, l.email 
                                FROM meetings m 
                                LEFT JOIN leads l ON m.lead_id = l.id" . $mCond);
        $mStmt->execute($mParams);
        $allActiveMeetings = $mStmt->fetchAll();

        $currentTime = time();
        $todayStr = date('Y-m-d');

        foreach ($allActiveMeetings as $meeting) {
            $start = strtotime($meeting['meeting_start']);
            $end = strtotime($meeting['meeting_end']);
            
            $diffMins = ($start - $currentTime) / 60; // Minutes until start
            $overdueMins = ($currentTime - $start) / 60; // Minutes since start

            $isToday = (date('Y-m-d', $start) === $todayStr);
            $isOngoing = ($currentTime >= $start && $currentTime <= $end) || ($meeting['meeting_status'] === 'Ongoing');
            $isUpcoming = ($start > $currentTime);

            $reminderLabel = '';
            
            // Overdue check (Scheduled but start time has passed by > 15 mins)
            if ($meeting['meeting_status'] === 'Scheduled' && $overdueMins > 15) {
                $reminderLabel = 'Overdue';
            }
            // Starts in 15 minutes (0 to 15 mins)
            elseif ($isUpcoming && $diffMins > 0 && $diffMins <= 15) {
                $reminderLabel = 'Starts in 15 mins';
            }
            // Starts in 30 minutes (15 to 30 mins)
            elseif ($isUpcoming && $diffMins > 15 && $diffMins <= 30) {
                $reminderLabel = 'Starts in 30 mins';
            }
            // Ongoing
            elseif ($isOngoing) {
                $reminderLabel = 'Ongoing';
            }
            // Today's general meeting
            elseif ($isToday) {
                $reminderLabel = 'Today';
            }

            if ($reminderLabel !== '') {
                $meetingNotifyCount++;
                // Max 5 items for display dropdown
                if (count($meetingDetails) < 5) {
                    $meetingDetails[] = [
                        'id' => $meeting['id'],
                        'title' => $meeting['meeting_title'],
                        'company' => $meeting['company_name'],
                        'person' => $meeting['person_name'],
                        'mobile' => $meeting['mobile'] ?? '',
                        'type' => $meeting['meeting_type'] ?? '',
                        'address' => $meeting['meeting_address'] ?? '',
                        'time' => date('h:i A', $start),
                        'status' => $meeting['meeting_status'],
                        'reminder_label' => $reminderLabel
                    ];
                }
            }
        }
    }
}

$totalGeneralNotif = $leadNotifyCount + $taskNotifyCount + $chatNotifyCount + $meetingNotifyCount;
