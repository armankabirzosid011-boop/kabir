<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
$user = requireAuth();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $db = Database::getInstance();
    if ($method === 'GET') {
        requirePermission('staff.view_all');
        $action = strtolower(trim((string) getParam('action', 'shifts')));
        $staffId = (int) getParam('staff_user_id', 0);
        $date = trim((string) getParam('date', ''));

        if ($action === 'shifts') {
            $where = ['1=1'];
            $params = [];
            if ($staffId) { $where[] = 's.staff_user_id=:staff_id'; $params[':staff_id'] = $staffId; }
            if ($date !== '') { $where[] = 's.shift_date=:date'; $params[':date'] = $date; }
            $stmt = $db->prepare("
                SELECT s.*, u.full_name AS staff_name, u.role AS staff_role
                FROM staff_shifts s
                LEFT JOIN users u ON u.id=s.staff_user_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY s.shift_date ASC, s.start_time ASC
            ");
            $stmt->execute($params);
            successResponse(['items' => $stmt->fetchAll()], 'Staff shifts loaded');
        }
        if ($action === 'attendance') {
            $where = ['1=1'];
            $params = [];
            if ($staffId) { $where[] = 'a.staff_user_id=:staff_id'; $params[':staff_id'] = $staffId; }
            if ($date !== '') { $where[] = 'a.attendance_date=:date'; $params[':date'] = $date; }
            $stmt = $db->prepare("
                SELECT a.*, u.full_name AS staff_name, u.role AS staff_role
                FROM staff_attendance a
                LEFT JOIN users u ON u.id=a.staff_user_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY a.attendance_date DESC
            ");
            $stmt->execute($params);
            successResponse(['items' => $stmt->fetchAll()], 'Staff attendance loaded');
        }
        if ($action === 'leave') {
            $where = ['1=1'];
            $params = [];
            if ($staffId) { $where[] = 'l.staff_user_id=:staff_id'; $params[':staff_id'] = $staffId; }
            $stmt = $db->prepare("
                SELECT l.*, u.full_name AS staff_name, u.role AS staff_role
                FROM staff_leave_requests l
                LEFT JOIN users u ON u.id=l.staff_user_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY l.requested_at DESC
            ");
            $stmt->execute($params);
            successResponse(['items' => $stmt->fetchAll()], 'Staff leave loaded');
        }
        errorResponse('Unknown staff operations action.', 422);
    }

    requireMethod('POST');
    $input = getJsonInput();
    $action = strtolower(trim((string) ($input['action'] ?? '')));

    if ($action === 'create_shift') {
        requirePermission('manage_staff_schedule');
        $staffId = (int) ($input['staff_user_id'] ?? 0);
        $shiftDate = trim((string) ($input['shift_date'] ?? ''));
        if (!$staffId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $shiftDate)) errorResponse('Staff and valid shift date are required.', 422);
        $db->beginTransaction();
        $conflict = $db->prepare("
            SELECT id FROM staff_shifts
            WHERE staff_user_id=:staff_id AND shift_date=:date
              AND status!='cancelled'
            LIMIT 1
        ");
        $conflict->execute([':staff_id' => $staffId, ':date' => $shiftDate]);
        $existingShift = $conflict->fetch();
        if ($existingShift) {
            $db->commit();
            successResponse(['id' => (int) $existingShift['id'], 'duplicate_reused' => true], 'Existing staff shift reused');
        }
        $db->prepare("
            INSERT INTO staff_shifts
                (staff_user_id, shift_date, shift_type, start_time, end_time, department, assigned_location, status, notes, assigned_by)
            VALUES
                (:staff_id, :date, :shift_type, :start_time, :end_time, :department, :location, 'scheduled', :notes, :assigned_by)
        ")->execute([
            ':staff_id' => $staffId,
            ':date' => $shiftDate,
            ':shift_type' => trim((string) ($input['shift_type'] ?? 'morning')),
            ':start_time' => $input['start_time'] ?? null,
            ':end_time' => $input['end_time'] ?? null,
            ':department' => trim((string) ($input['department'] ?? '')) ?: null,
            ':location' => trim((string) ($input['assigned_location'] ?? '')) ?: null,
            ':notes' => trim((string) ($input['notes'] ?? '')) ?: null,
            ':assigned_by' => (int) $user['id'],
        ]);
        $id = (int) $db->lastInsertId();
        logAudit((int) $user['id'], null, 'staff_shift_assigned', 'staff_shift', $id, null, ['staff_user_id' => $staffId, 'shift_date' => $shiftDate]);
        $db->commit();
        successResponse(['id' => $id], 'Staff shift created');
    }

    if ($action === 'record_attendance') {
        requirePermission('manage_staff_schedule');
        $staffId = (int) ($input['staff_user_id'] ?? 0);
        $date = trim((string) ($input['attendance_date'] ?? date('Y-m-d')));
        if (!$staffId) errorResponse('Staff user ID is required.', 422);
        $db->beginTransaction();
        $check = $db->prepare('SELECT id FROM staff_attendance WHERE staff_user_id=:staff_id AND attendance_date=:date');
        $check->execute([':staff_id' => $staffId, ':date' => $date]);
        $attendanceExists = (bool) $check->fetch();
        if ($attendanceExists && empty($input['correction'])) {
            $existingRow = $db->prepare('SELECT id FROM staff_attendance WHERE staff_user_id=:staff_id AND attendance_date=:date');
            $existingRow->execute([':staff_id' => $staffId, ':date' => $date]);
            $existingAttendance = $existingRow->fetch();
            $db->commit();
            successResponse(['id' => (int) $existingAttendance['id'], 'duplicate_reused' => true], 'Existing attendance reused');
        }
        $status = strtolower(trim((string) ($input['attendance_status'] ?? 'present')));
        if (!in_array($status, ['present', 'late', 'absent'], true)) throw new InvalidArgumentException('Invalid attendance status.');
        if ($attendanceExists && !empty($input['correction'])) {
            $existing = $db->prepare('SELECT * FROM staff_attendance WHERE staff_user_id=:staff_id AND attendance_date=:date');
            $existing->execute([':staff_id' => $staffId, ':date' => $date]);
            $old = $existing->fetch();
            $db->prepare("
                UPDATE staff_attendance
                SET check_in_at=:check_in, check_out_at=:check_out, attendance_status=:status,
                    late_minutes=:late_minutes, work_duration_minutes=:work_duration,
                    correction_reason=:correction, recorded_by=:actor,
                    original_check_in_at=COALESCE(original_check_in_at,check_in_at),
                    original_check_out_at=COALESCE(original_check_out_at,check_out_at),
                    updated_at=NOW()
                WHERE staff_user_id=:staff_id AND attendance_date=:date
            ")->execute([
                ':check_in' => $input['check_in_at'] ?? null,
                ':check_out' => $input['check_out_at'] ?? null,
                ':status' => $status,
                ':late_minutes' => max(0, (int) ($input['late_minutes'] ?? 0)),
                ':work_duration' => isset($input['work_duration_minutes']) ? max(0, (int) $input['work_duration_minutes']) : null,
                ':correction' => trim((string) $input['correction']),
                ':actor' => (int) $user['id'],
                ':staff_id' => $staffId,
                ':date' => $date,
            ]);
            logAudit((int) $user['id'], null, 'staff_attendance_corrected', 'staff_attendance', (int) $old['id'], $old, ['attendance_status' => $status]);
            $db->commit();
            successResponse(['staff_user_id' => $staffId, 'attendance_date' => $date], 'Attendance corrected');
        }
        $db->prepare("
            INSERT INTO staff_attendance
                (staff_user_id, attendance_date, check_in_at, check_out_at, attendance_status,
                 late_minutes, work_duration_minutes, recorded_by)
            VALUES
                (:staff_id, :date, :check_in, :check_out, :status, :late_minutes, :work_duration, :actor)
        ")->execute([
            ':staff_id' => $staffId,
            ':date' => $date,
            ':check_in' => $input['check_in_at'] ?? null,
            ':check_out' => $input['check_out_at'] ?? null,
            ':status' => $status,
            ':late_minutes' => max(0, (int) ($input['late_minutes'] ?? 0)),
            ':work_duration' => isset($input['work_duration_minutes']) ? max(0, (int) $input['work_duration_minutes']) : null,
            ':actor' => (int) $user['id'],
        ]);
        $id = (int) $db->lastInsertId();
        logAudit((int) $user['id'], null, 'staff_attendance_created', 'staff_attendance', $id);
        $db->commit();
        successResponse(['id' => $id], 'Attendance recorded');
    }

    if ($action === 'request_leave') {
        $staffId = (int) ($input['staff_user_id'] ?? $user['id']);
        if ($staffId !== (int) $user['id'] && !hasPermission($user, 'manage_staff_leave')) {
            throw new InvalidArgumentException('You may not request leave for another staff member.');
        }
        $start = trim((string) ($input['start_date'] ?? ''));
        $end = trim((string) ($input['end_date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || $end < $start) {
            throw new InvalidArgumentException('Valid leave start and end dates are required.');
        }
        $db->beginTransaction();
        $existingLeave = $db->prepare("
            SELECT id FROM staff_leave_requests
            WHERE staff_user_id=:staff_id AND leave_type=:leave_type
              AND start_date=:start_date AND end_date=:end_date
              AND approval_status='pending'
            LIMIT 1
        ");
        $existingLeave->execute([
            ':staff_id' => $staffId,
            ':leave_type' => trim((string) ($input['leave_type'] ?? 'Annual Leave')),
            ':start_date' => $start,
            ':end_date' => $end,
        ]);
        if ($existingRequest = $existingLeave->fetch()) {
            $db->commit();
            successResponse(['id' => (int) $existingRequest['id'], 'duplicate_reused' => true], 'Existing leave request reused');
        }
        $db->prepare("
            INSERT INTO staff_leave_requests
                (staff_user_id, leave_type, start_date, end_date, reason, approval_status)
            VALUES (:staff_id, :leave_type, :start_date, :end_date, :reason, 'pending')
        ")->execute([
            ':staff_id' => $staffId,
            ':leave_type' => trim((string) ($input['leave_type'] ?? 'Annual Leave')),
            ':start_date' => $start,
            ':end_date' => $end,
            ':reason' => trim((string) ($input['reason'] ?? '')) ?: null,
        ]);
        $id = (int) $db->lastInsertId();
        logAudit((int) $user['id'], null, 'staff_leave_requested', 'staff_leave', $id);
        $db->commit();
        successResponse(['id' => $id], 'Leave request submitted');
    }

    if ($action === 'review_leave') {
        requirePermission('manage_staff_leave');
        $leaveId = (int) ($input['leave_id'] ?? 0);
        $status = strtolower(trim((string) ($input['approval_status'] ?? '')));
        if (!$leaveId || !in_array($status, ['approved', 'rejected', 'cancelled'], true)) errorResponse('Valid leave ID and status are required.', 422);
        $db->beginTransaction();
        $find = $db->prepare('SELECT * FROM staff_leave_requests WHERE id=:id');
        $find->execute([':id' => $leaveId]);
        $leave = $find->fetch();
        if (!$leave) throw new InvalidArgumentException('Leave request not found.');
        if ((int) $leave['staff_user_id'] === (int) $user['id'] && $status !== 'cancelled') {
            throw new InvalidArgumentException('You may not approve or reject your own leave.');
        }
        $db->prepare("
            UPDATE staff_leave_requests
            SET approval_status=:status, approved_by=:actor, approval_date=NOW(),
                rejection_reason=:rejection_reason, updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':status' => $status,
            ':actor' => (int) $user['id'],
            ':rejection_reason' => $status === 'rejected' ? trim((string) ($input['rejection_reason'] ?? '')) ?: null : null,
            ':id' => $leaveId,
        ]);
        logAudit((int) $user['id'], null, 'staff_leave_' . $status, 'staff_leave', $leaveId);
        $db->commit();
        successResponse(['id' => $leaveId, 'approval_status' => $status], 'Leave request reviewed');
    }

    throw new InvalidArgumentException('Unsupported staff operation.');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Staff operations error: ' . $e->getMessage());
    errorResponse('Unable to process staff operation.', 500);
}
