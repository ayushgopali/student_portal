<?php
require_once __DIR__ . '/../includes/helpers.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? '';

function fetch_receipt_data(PDO $pdo, int $paymentId): ?array
{
    $sql = 'SELECT fp.*, s.register_no, s.full_name, s.email, c.course_code, c.course_name, c.total_fee
            FROM fee_payments fp
            INNER JOIN students s ON s.student_id = fp.student_id
            INNER JOIN courses c ON c.course_id = s.course_id
            WHERE fp.payment_id = :id
            LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $paymentId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    // Calculate cumulative paid up to and including this payment
    $sumStmt = $pdo->prepare(
        'SELECT COALESCE(SUM(amount_paid), 0)
         FROM fee_payments
         WHERE student_id = :sid AND payment_status = "Completed" AND payment_id <= :pid'
    );
    $sumStmt->execute([':sid' => $row['student_id'], ':pid' => $row['payment_id']]);
    $paidSoFar = (float)$sumStmt->fetchColumn();

    $row['total_paid_so_far'] = round($paidSoFar, 2);
    $row['pending_balance']   = max(0.0, round((float)$row['total_fee'] - $paidSoFar, 2));
    $row['payment_date']      = format_date($row['payment_date'], 'd M Y, h:i A');
    return $row;
}

if ($method === 'GET' && $action === 'receipt') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id) {
        json_response(false, 'Invalid payment ID.', [], 400);
    }
    try {
        $row = fetch_receipt_data($pdo, $id);
        if (!$row) {
            json_response(false, 'Payment receipt not found.', [], 404);
        }
        json_response(true, 'Receipt retrieved.', $row);
    } catch (Throwable $ex) {
        json_response(false, 'Database error while fetching receipt.', [], 500);
    }
}

if ($method === 'GET' && $action === 'summary') {
    $studentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT) ?: get_active_student_id($pdo);
    if (!$studentId) {
        json_response(false, 'No active student selected.', [], 404);
    }
    $summary = get_fee_summary($pdo, $studentId);
    $stmt = $pdo->prepare('SELECT * FROM fee_payments WHERE student_id = :sid ORDER BY payment_id DESC');
    $stmt->execute([':sid' => $studentId]);
    $payments = $stmt->fetchAll();
    json_response(true, 'Fee summary loaded.', ['summary' => $summary, 'payments' => $payments]);
}

if ($method !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}

if (!verify_csrf()) {
    json_response(false, 'Invalid security token. Please refresh the page.', [], 403);
}

// INSERT: Record simulated fee payment
if ($action === 'pay') {
    $studentId = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT) ?: get_active_student_id($pdo);
    $amountRaw = clean_str($_POST['amount'] ?? '');
    $methodSel = clean_str($_POST['payment_method'] ?? '');
    $remarks   = clean_str($_POST['remarks'] ?? '');

    $allowedMethods = ['UPI', 'Credit/Debit Card', 'Net Banking', 'Demand Draft', 'Bank Transfer'];
    $errors = [];

    if (!$studentId) {
        json_response(false, 'No active student selected.', [], 400);
    }
    if (!is_numeric($amountRaw) || (float)$amountRaw <= 0) {
        $errors['amount'] = 'Enter a valid payment amount greater than ₹0.';
    }
    if (!in_array($methodSel, $allowedMethods, true)) {
        $errors['payment_method'] = 'Please select a valid payment method.';
    }
    if (!empty($errors)) {
        json_response(false, 'Please correct the payment details.', ['errors' => $errors], 422);
    }

    $amount = round((float)$amountRaw, 2);

    try {
        $pdo->beginTransaction();

        // Lock student row for consistent balance calculation
        $stCheck = $pdo->prepare(
            'SELECT s.student_id, c.total_fee
             FROM students s
             INNER JOIN courses c ON c.course_id = s.course_id
             WHERE s.student_id = :sid
             FOR UPDATE'
        );
        $stCheck->execute([':sid' => $studentId]);
        $studentRow = $stCheck->fetch();
        if (!$studentRow) {
            $pdo->rollBack();
            json_response(false, 'Student record not found.', [], 404);
        }

        $paidStmt = $pdo->prepare(
            'SELECT COALESCE(SUM(amount_paid), 0) FROM fee_payments WHERE student_id = :sid AND payment_status = "Completed"'
        );
        $paidStmt->execute([':sid' => $studentId]);
        $alreadyPaid = (float)$paidStmt->fetchColumn();
        $pendingFee  = max(0.0, round((float)$studentRow['total_fee'] - $alreadyPaid, 2));

        if ($pendingFee <= 0) {
            $pdo->rollBack();
            json_response(false, 'All course fees are already fully paid for this student.', [], 409);
        }

        if ($amount > $pendingFee) {
            $pdo->rollBack();
            json_response(
                false,
                'Payment amount cannot exceed the pending fee of ' . format_currency($pendingFee) . '.',
                ['errors' => ['amount' => 'Maximum payable amount is ' . format_currency($pendingFee)]],
                422
            );
        }

        $receiptNo = generate_ref($pdo, 'fee_payments', 'receipt_no', 'RCP');
        $txnRef    = 'TXN-SIM-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $finalNote = $remarks !== '' ? $remarks : ('Simulated ' . $methodSel . ' fee payment');

        $ins = $pdo->prepare(
            'INSERT INTO fee_payments (receipt_no, student_id, amount_paid, payment_method, transaction_ref, payment_status, remarks)
             VALUES (:rno, :sid, :amt, :method, :txn, "Completed", :remarks)'
        );
        $ins->execute([
            ':rno'     => $receiptNo,
            ':sid'     => $studentId,
            ':amt'     => $amount,
            ':method'  => $methodSel,
            ':txn'     => $txnRef,
            ':remarks' => $finalNote,
        ]);
        $paymentId = (int)$pdo->lastInsertId();

        $pdo->commit();

        $receipt = fetch_receipt_data($pdo, $paymentId);
        $summary = get_fee_summary($pdo, $studentId);

        json_response(true, 'Simulated payment recorded! Receipt ' . $receiptNo . ' generated.', [
            'receipt' => $receipt,
            'summary' => $summary,
        ], 201);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Payment recording failed: ' . $ex->getMessage(), [], 500);
    }
}

// DELETE: Void/remove a simulated payment record
if ($action === 'delete') {
    $id = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
    if (!$id) {
        json_response(false, 'Invalid payment ID.', [], 400);
    }
    try {
        $find = $pdo->prepare('SELECT student_id, receipt_no FROM fee_payments WHERE payment_id = :id');
        $find->execute([':id' => $id]);
        $row = $find->fetch();
        if (!$row) {
            json_response(false, 'Payment record not found.', [], 404);
        }

        $del = $pdo->prepare('DELETE FROM fee_payments WHERE payment_id = :id');
        $del->execute([':id' => $id]);

        $summary = get_fee_summary($pdo, (int)$row['student_id']);
        json_response(true, 'Payment record ' . $row['receipt_no'] . ' removed.', ['summary' => $summary]);
    } catch (Throwable $ex) {
        json_response(false, 'Failed to delete payment record.', [], 500);
    }
}

json_response(false, 'Unknown fee action.', [], 400);
