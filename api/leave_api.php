<?php
require_once __DIR__ . '/../includes/helpers.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? '';

$allowedTypes = ['Medical Leave', 'Casual Leave', 'Academic / Event Leave', 'Emergency Leave', 'Duty Leave'];

function fetch_leave_full(PDO $pdo, int $leaveId): ?array
{
    $sql = 'SELECT l.*, s.full_name, s.email, c.course_name, c.course_code
            FROM leave_applications l
            INNER JOIN students s ON s.student_id = l.student_id
            INNER JOIN courses c ON c.course_id = s.course_id
            WHERE l.leave_id = :id
            LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $leaveId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['raw_start_date'] = $row['start_date'];
    $row['raw_end_date']   = $row['end_date'];
    $row['start_date']     = format_date($row['start_date']);
    $row['end_date']       = format_date($row['end_date']);
    $row['applied_at']     = format_date($row['applied_at'], 'd M Y, h:i A');
    return $row;
}

if ($method === 'GET' && $action === 'view') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id) {
        json_response(false, 'Invalid leave ID.', [], 400);
    }
    $row = fetch_leave_full($pdo, $id);
    if (!$row) {
        json_response(false, 'Leave application not found.', [], 404);
    }
    json_response(true, 'Leave application retrieved.', $row);
}

if ($method !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}

if (!verify_csrf()) {
    json_response(false, 'Invalid security token. Please refresh the page.', [], 403);
}

// INSERT: Submit new leave request
if ($action === 'create') {
    $regNo          = strtoupper(clean_str($_POST['register_no'] ?? ''));
    $leaveType      = clean_str($_POST['leave_type'] ?? '');
    $startDate      = clean_str($_POST['start_date'] ?? '');
    $endDate        = clean_str($_POST['end_date'] ?? '');
    $reason         = clean_text($_POST['reason'] ?? '');
    $supportingNote = clean_str($_POST['supporting_note'] ?? '');

    $errors = [];

    if ($regNo === '') {
        $errors['register_no'] = 'Student / Register number is required.';
    }
    if (!in_array($leaveType, $allowedTypes, true)) {
        $errors['leave_type'] = 'Please select a valid leave type.';
    }
    $sObj = DateTime::createFromFormat('Y-m-d', $startDate);
    $eObj = DateTime::createFromFormat('Y-m-d', $endDate);
    if (!$sObj || $sObj->format('Y-m-d') !== $startDate) {
        $errors['start_date'] = 'Please choose a valid start date.';
    }
    if (!$eObj || $eObj->format('Y-m-d') !== $endDate) {
        $errors['end_date'] = 'Please choose a valid end date.';
    }
    if ($sObj && $eObj && $eObj < $sObj) {
        $errors['end_date'] = 'End date cannot be earlier than the start date.';
    }
    if (mb_strlen($reason) < 10) {
        $errors['reason'] = 'Please provide a clear reason (at least 10 characters).';
    }

    if (!empty($errors)) {
        json_response(false, 'Please correct the highlighted fields.', ['errors' => $errors], 422);
    }

    try {
        $stStmt = $pdo->prepare('SELECT student_id, register_no FROM students WHERE register_no = :reg');
        $stStmt->execute([':reg' => $regNo]);
        $student = $stStmt->fetch();
        if (!$student) {
            json_response(false, 'No student found with Register Number ' . $regNo . '.', ['errors' => ['register_no' => 'Register number not found.']], 404);
        }

        $totalDays = (int)$sObj->diff($eObj)->days + 1;
        $leaveRef  = generate_ref($pdo, 'leave_applications', 'leave_ref', 'LVE');

        $ins = $pdo->prepare(
            'INSERT INTO leave_applications
                (leave_ref, student_id, register_no, leave_type, start_date, end_date, total_days, reason, supporting_note, status)
             VALUES
                (:ref, :sid, :reg, :type, :sdate, :edate, :days, :reason, :note, "Pending")'
        );
        $ins->execute([
            ':ref'    => $leaveRef,
            ':sid'    => (int)$student['student_id'],
            ':reg'    => $student['register_no'],
            ':type'   => $leaveType,
            ':sdate'  => $startDate,
            ':edate'  => $endDate,
            ':days'   => $totalDays,
            ':reason' => $reason,
            ':note'   => $supportingNote !== '' ? $supportingNote : null,
        ]);
        $leaveId = (int)$pdo->lastInsertId();

        json_response(true, 'Leave application submitted! Reference: ' . $leaveRef, [
            'leave' => fetch_leave_full($pdo, $leaveId),
        ], 201);
    } catch (Throwable $ex) {
        json_response(false, 'Failed to save leave application: ' . $ex->getMessage(), [], 500);
    }
}

// UPDATE: Edit a pending leave request
if ($action === 'update') {
    $id             = filter_input(INPUT_POST, 'leave_id', FILTER_VALIDATE_INT);
    $leaveType      = clean_str($_POST['leave_type'] ?? '');
    $startDate      = clean_str($_POST['start_date'] ?? '');
    $endDate        = clean_str($_POST['end_date'] ?? '');
    $reason         = clean_text($_POST['reason'] ?? '');
    $supportingNote = clean_str($_POST['supporting_note'] ?? '');

    if (!$id || !in_array($leaveType, $allowedTypes, true)) {
        json_response(false, 'Invalid leave ID or leave type.', [], 400);
    }
    $sObj = DateTime::createFromFormat('Y-m-d', $startDate);
    $eObj = DateTime::createFromFormat('Y-m-d', $endDate);
    if (!$sObj || !$eObj || $eObj < $sObj) {
        json_response(false, 'End date cannot be earlier than start date.', [], 422);
    }
    if (mb_strlen($reason) < 10) {
        json_response(false, 'Reason must be at least 10 characters.', [], 422);
    }

    try {
        $chk = $pdo->prepare('SELECT status FROM leave_applications WHERE leave_id = :id');
        $chk->execute([':id' => $id]);
        $currentStatus = $chk->fetchColumn();
        if (!$currentStatus) {
            json_response(false, 'Leave application not found.', [], 404);
        }
        if ($currentStatus !== 'Pending') {
            json_response(false, 'Only Pending leave requests can be edited.', [], 409);
        }

        $totalDays = (int)$sObj->diff($eObj)->days + 1;
        $upd = $pdo->prepare(
            'UPDATE leave_applications
             SET leave_type = :type, start_date = :sdate, end_date = :edate,
                 total_days = :days, reason = :reason, supporting_note = :note
             WHERE leave_id = :id'
        );
        $upd->execute([
            ':type'   => $leaveType,
            ':sdate'  => $startDate,
            ':edate'  => $endDate,
            ':days'   => $totalDays,
            ':reason' => $reason,
            ':note'   => $supportingNote !== '' ? $supportingNote : null,
            ':id'     => $id,
        ]);

        json_response(true, 'Leave application updated successfully.', ['leave' => fetch_leave_full($pdo, $id)]);
    } catch (Throwable $ex) {
        json_response(false, 'Failed to update leave application.', [], 500);
    }
}

// UPDATE: Change approval status (Staff Review demo action)
if ($action === 'update_status') {
    $id      = filter_input(INPUT_POST, 'leave_id', FILTER_VALIDATE_INT);
    $status  = clean_str($_POST['status'] ?? '');
    $remarks = clean_str($_POST['reviewer_remarks'] ?? '');

    if (!$id || !in_array($status, ['Pending', 'Approved', 'Rejected'], true)) {
        json_response(false, 'Invalid leave ID or status value.', [], 400);
    }

    try {
        $upd = $pdo->prepare(
            'UPDATE leave_applications SET status = :status, reviewer_remarks = :remarks WHERE leave_id = :id'
        );
        $upd->execute([
            ':status'  => $status,
            ':remarks' => $remarks !== '' ? $remarks : ('Marked as ' . $status . ' via Staff Review.'),
            ':id'      => $id,
        ]);
        if ($upd->rowCount() === 0) {
            json_response(false, 'Leave application not found or already set to ' . $status . '.', [], 404);
        }
        json_response(true, 'Leave request marked as ' . $status . '.', ['leave' => fetch_leave_full($pdo, $id)]);
    } catch (Throwable $ex) {
        json_response(false, 'Failed to update leave status.', [], 500);
    }
}

// DELETE: Remove a leave application
if ($action === 'delete') {
    $id = filter_input(INPUT_POST, 'leave_id', FILTER_VALIDATE_INT);
    if (!$id) {
        json_response(false, 'Invalid leave ID.', [], 400);
    }
    try {
        $find = $pdo->prepare('SELECT leave_ref FROM leave_applications WHERE leave_id = :id');
        $find->execute([':id' => $id]);
        $ref = $find->fetchColumn();
        if (!$ref) {
            json_response(false, 'Leave application not found.', [], 404);
        }

        $del = $pdo->prepare('DELETE FROM leave_applications WHERE leave_id = :id');
        $del->execute([':id' => $id]);

        json_response(true, 'Leave request ' . $ref . ' deleted.');
    } catch (Throwable $ex) {
        json_response(false, 'Failed to delete leave application.', [], 500);
    }
}

json_response(false, 'Unknown leave action.', [], 400);
