<?php
// Helper functions for Duplicate Lead Detection, Scanning, Removal, and Merging

if (!function_exists('normalizeMobile')) {
    /**
     * Clean & normalize Mobile number by removing non-digits and stripping leading 91 (12 digits) or 0 (11 digits).
     */
    function normalizeMobile($mobile) {
        if (empty($mobile)) return '';
        $digits = preg_replace('/[^0-9]/', '', (string)$mobile);
        if (strlen($digits) == 12 && substr($digits, 0, 2) === '91') {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) == 11 && substr($digits, 0, 1) === '0') {
            $digits = substr($digits, 1);
        }
        return $digits;
    }
}

if (!function_exists('checkLeadDuplicate')) {
    /**
     * Check if Company Name, Mobile Number, or Person Name already exists in leads table.
     */
    function checkLeadDuplicate($pdo, $company_name, $mobile, $person_name, $exclude_id = 0) {
        $company_clean = trim(mb_strtolower($company_name ?? ''));
        $person_clean  = trim(mb_strtolower($person_name ?? ''));
        $mobile_norm   = normalizeMobile($mobile);

        $exclude_sql = $exclude_id > 0 ? " AND id != " . (int)$exclude_id : "";

        // 1. Check Company Name
        if ($company_clean !== '') {
            $stmt = $pdo->prepare("SELECT id, company_name, person_name, mobile FROM leads WHERE LOWER(TRIM(company_name)) = ?" . $exclude_sql . " LIMIT 1");
            $stmt->execute([$company_clean]);
            $match = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($match) {
                return [
                    'is_duplicate' => true,
                    'matched_field' => 'Company Name',
                    'matched_value' => $match['company_name'],
                    'existing_lead' => $match
                ];
            }
        }

        // 2. Check Mobile Number
        if ($mobile_norm !== '') {
            $stmt = $pdo->prepare("SELECT id, company_name, person_name, mobile FROM leads 
                WHERE (
                    REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(mobile, ' ', ''), '-', ''), '+91', ''), '+', ''), '(', '') = ?
                    OR REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(mobile, ' ', ''), '-', ''), '+91', ''), '+', ''), '(', '') LIKE ?
                )" . $exclude_sql . " LIMIT 1");
            $stmt->execute([$mobile_norm, "%$mobile_norm%"]);
            $match = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($match) {
                return [
                    'is_duplicate' => true,
                    'matched_field' => 'Mobile Number',
                    'matched_value' => $match['mobile'],
                    'existing_lead' => $match
                ];
            }
        }

        // 3. Check Person Name
        if ($person_clean !== '') {
            $stmt = $pdo->prepare("SELECT id, company_name, person_name, mobile FROM leads WHERE LOWER(TRIM(person_name)) = ?" . $exclude_sql . " LIMIT 1");
            $stmt->execute([$person_clean]);
            $match = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($match) {
                return [
                    'is_duplicate' => true,
                    'matched_field' => 'Person Name',
                    'matched_value' => $match['person_name'],
                    'existing_lead' => $match
                ];
            }
        }

        return [
            'is_duplicate' => false,
            'matched_field' => null,
            'matched_value' => null,
            'existing_lead' => null
        ];
    }
}

if (!function_exists('scanDuplicateLeads')) {
    /**
     * Scan leads table to find duplicate Company Names, Mobile Numbers, and Person Names.
     * Keeps the oldest record (smallest ID).
     */
    function scanDuplicateLeads($pdo) {
        $stmt = $pdo->query("SELECT * FROM leads ORDER BY id ASC");
        $all_leads = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $seen_company = []; // company_clean => kept_lead_id
        $seen_mobile  = []; // mobile_norm => kept_lead_id
        $seen_person  = []; // person_clean => kept_lead_id

        $duplicates = []; // List of duplicate lead records with kept_id and reason
        $unique_lead_ids = [];
        $duplicate_ids = [];

        foreach ($all_leads as $lead) {
            $id = (int)$lead['id'];
            $comp_clean   = trim(mb_strtolower($lead['company_name'] ?? ''));
            $pers_clean   = trim(mb_strtolower($lead['person_name'] ?? ''));
            $mob_norm     = normalizeMobile($lead['mobile'] ?? '');

            $is_dup = false;
            $reasons = [];
            $kept_id = null;

            if ($comp_clean !== '' && isset($seen_company[$comp_clean])) {
                $is_dup = true;
                $reasons[] = 'Duplicate Company';
                if (!$kept_id) $kept_id = $seen_company[$comp_clean];
            }

            if ($mob_norm !== '' && isset($seen_mobile[$mob_norm])) {
                $is_dup = true;
                $reasons[] = 'Duplicate Mobile';
                if (!$kept_id) $kept_id = $seen_mobile[$mob_norm];
            }

            if ($pers_clean !== '' && isset($seen_person[$pers_clean])) {
                $is_dup = true;
                $reasons[] = 'Duplicate Person';
                if (!$kept_id) $kept_id = $seen_person[$pers_clean];
            }

            if ($is_dup) {
                $duplicate_ids[] = $id;
                $duplicates[] = [
                    'id' => $id,
                    'company_name' => $lead['company_name'],
                    'person_name' => $lead['person_name'],
                    'mobile' => $lead['mobile'],
                    'kept_id' => $kept_id,
                    'reason' => implode(', ', array_unique($reasons)),
                    'data' => $lead
                ];
            } else {
                $unique_lead_ids[] = $id;
                if ($comp_clean !== '') $seen_company[$comp_clean] = $id;
                if ($mob_norm !== '')   $seen_mobile[$mob_norm]   = $id;
                if ($pers_clean !== '') $seen_person[$pers_clean] = $id;
            }
        }

        return [
            'total_scanned'     => count($all_leads),
            'total_unique'      => count($unique_lead_ids),
            'total_duplicates'  => count($duplicates),
            'duplicate_ids'     => $duplicate_ids,
            'duplicate_records' => $duplicates
        ];
    }
}

if (!function_exists('logActivity')) {
    /**
     * Log user actions to activity_logs table.
     */
    function logActivity($pdo, $user_id, $username, $action, $details) {
        try {
            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, username, action, details) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $username, $action, $details]);
        } catch (Exception $e) {
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }
}

if (!function_exists('removeDuplicateLeads')) {
    /**
     * Remove duplicate lead records, keeping oldest ID. Logs action.
     */
    function removeDuplicateLeads($pdo, $user_id = null, $username = null) {
        $scan = scanDuplicateLeads($pdo);
        $duplicate_ids = $scan['duplicate_ids'];
        $removed_count = count($duplicate_ids);

        if ($removed_count > 0) {
            $chunks = array_chunk($duplicate_ids, 500);
            foreach ($chunks as $chunk) {
                $in_clause = implode(',', array_map('intval', $chunk));
                try { $pdo->exec("UPDATE quotadetail SET lead_id = NULL WHERE lead_id IN ($in_clause)"); } catch (Exception $e) {}
                try { $pdo->exec("DELETE FROM meetings WHERE lead_id IN ($in_clause)"); } catch (Exception $e) {}
                $pdo->exec("DELETE FROM leads WHERE id IN ($in_clause)");
            }

            // Log activity
            $details = "Removed $removed_count duplicate lead records. Kept {$scan['total_unique']} unique leads. Deleted Lead IDs: " . implode(', ', array_slice($duplicate_ids, 0, 50)) . ($removed_count > 50 ? '...' : '');
            logActivity($pdo, $user_id, $username, 'DELETE_DUPLICATE_LEADS', $details);
        }

        return [
            'success'          => true,
            'removed_count'    => $removed_count,
            'remaining_unique' => $scan['total_unique']
        ];
    }
}

if (!function_exists('mergeDuplicateLeads')) {
    /**
     * Merge duplicate lead records into the oldest record (smallest ID).
     */
    function mergeDuplicateLeads($pdo, $user_id = null, $username = null) {
        $scan = scanDuplicateLeads($pdo);
        $duplicate_records = $scan['duplicate_records'];
        $merged_count = count($duplicate_records);

        if ($merged_count > 0) {
            $pdo->beginTransaction();
            try {
                foreach ($duplicate_records as $dup) {
                    $dup_id  = $dup['id'];
                    $kept_id = $dup['kept_id'];
                    $data    = $dup['data'];

                    if ($kept_id && $kept_id != $dup_id) {
                        // Fetch kept lead data
                        $kStmt = $pdo->prepare("SELECT * FROM leads WHERE id = ?");
                        $kStmt->execute([$kept_id]);
                        $keptData = $kStmt->fetch(PDO::FETCH_ASSOC);

                        if ($keptData) {
                            // Update empty fields in kept record with data from duplicate record
                            $fieldsToUpdate = [];
                            $params = [];
                            foreach (['email', 'website', 'followup', 'meeting_datetime', 'meeting_address', 'note', 'remarks'] as $field) {
                                if (empty($keptData[$field]) && !empty($data[$field])) {
                                    $fieldsToUpdate[] = "`$field` = ?";
                                    $params[] = $data[$field];
                                }
                            }

                            if (!empty($fieldsToUpdate)) {
                                $params[] = $kept_id;
                                $upSql = "UPDATE leads SET " . implode(', ', $fieldsToUpdate) . " WHERE id = ?";
                                $upStmt = $pdo->prepare($upSql);
                                $upStmt->execute($params);
                            }

                            // Re-link quotation detail records
                            $qStmt = $pdo->prepare("UPDATE quotadetail SET lead_id = ? WHERE lead_id = ?");
                            $qStmt->execute([$kept_id, $dup_id]);

                            // Re-link meetings
                            $mStmt = $pdo->prepare("UPDATE meetings SET lead_id = ? WHERE lead_id = ?");
                            $mStmt->execute([$kept_id, $dup_id]);

                            // Delete duplicate lead record
                            $delStmt = $pdo->prepare("DELETE FROM leads WHERE id = ?");
                            $delStmt->execute([$dup_id]);
                        }
                    }
                }

                $pdo->commit();

                // Log activity
                $dup_ids = array_column($duplicate_records, 'id');
                $details = "Merged $merged_count duplicate lead records into oldest primary records. Kept {$scan['total_unique']} unique leads. Merged Lead IDs: " . implode(', ', array_slice($dup_ids, 0, 50)) . ($merged_count > 50 ? '...' : '');
                logActivity($pdo, $user_id, $username, 'MERGE_DUPLICATE_LEADS', $details);

            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
        }

        return [
            'success'          => true,
            'merged_count'     => $merged_count,
            'remaining_unique' => $scan['total_unique']
        ];
    }
}
?>
