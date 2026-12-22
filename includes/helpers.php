<?php
/**
 * Shared Helper, Security, Validation & Data Retrieval Utilities
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

/** Escape output for safe HTML rendering (XSS prevention). */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Trim and normalize text input. */
function clean_str($value): string
{
    return trim(preg_replace('/\s+/', ' ', (string)($value ?? '')));
}

/** Preserve newlines for multi-line fields while trimming outer whitespace. */
function clean_text($value): string
{
    return trim((string)($value ?? ''));
}

/** Format INR currency neatly. */
function format_currency($amount): string
{
    $num = (float)($amount ?? 0);
    return '₹' . number_format($num, 2);
}

/** Format date nicely (e.g., 14 May 2004). */
function format_date($dateStr, string $format = 'd M Y'): string
{
    if (!$dateStr) {
        return '—';
    }
    $ts = strtotime((string)$dateStr);
    return $ts ? date($format, $ts) : e($dateStr);
}

/** Get or create session CSRF token. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Verify CSRF token from POST field or HTTP header. */
function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/** Send structured JSON response and exit. */
function json_response(bool $success, string $message = '', array $data = [], int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Map status text to badge CSS class. */
function status_badge_class(string $status): string
{
    $s = strtolower(trim($status));
    if (in_array($s, ['approved', 'completed', 'paid', 'enrolled', 'settled'], true)) {
        return 'badge-success';
    }
    if (in_array($s, ['pending', 'under review', 'partial'], true)) {
        return 'badge-warning';
    }
    if (in_array($s, ['rejected', 'failed', 'unpaid', 'cancelled'], true)) {
        return 'badge-danger';
    }
    return 'badge-info';
}

/** Generate sequential unique reference numbers like ADM-2026-0004. */
function generate_ref(PDO $pdo, string $table, string $column, string $prefix): string
{
    $year = date('Y');
    $like = $prefix . '-' . $year . '-%';
    $stmt = $pdo->prepare("SELECT `$column` FROM `$table` WHERE `$column` LIKE :pattern ORDER BY `$column` DESC LIMIT 1");
    $stmt->execute([':pattern' => $like]);
    $last = $stmt->fetchColumn();

    $nextNum = 1;
    if ($last && preg_match('/(\d+)$/', (string)$last, $m)) {
        $nextNum = ((int)$m[1]) + 1;
    }

    return sprintf('%s-%s-%04d', $prefix, $year, $nextNum);
}

/** Check whether a student is authenticated in the current session. */
function is_logged_in(): bool
{
    return !empty($_SESSION['auth_student_id']);
}

/** Return the authenticated student ID or null. */
function get_logged_in_student_id(): ?int
{
    return !empty($_SESSION['auth_student_id']) ? (int)$_SESSION['auth_student_id'] : null;
}

/** Redirect unauthenticated visitors to login.php (preserving target page). */
function require_login(): void
{
    if (!is_logged_in()) {
        $next = basename($_SERVER['PHP_SELF'] ?? 'index.php');
        header('Location: login.php?redirect=' . urlencode($next));
        exit;
    }
}

/** Map course code to 2-letter VTU/JIT branch prefix for USN generation. */
function branch_code_for_course(string $courseCode): string
{
    $map = [
        'CSE-BT' => 'CS',
        'AI-BT'  => 'AD',
        'ECE-BT' => 'EC',
        'BCA-UG' => 'BC',
        'MCA-PG' => 'MC',
        'MBA-PG' => 'MB',
    ];
    $upper = strtoupper(trim($courseCode));
    return $map[$upper] ?? substr(preg_replace('/[^A-Z]/', '', $upper) . 'XX', 0, 2);
}

/** Generate sequential student USN starting with 1JT24 (e.g. 1JT24CS002). */
function generate_register_no(PDO $pdo, string $courseCode = 'CSE-BT'): string
{
    $prefix = '1JT24';
    $branch = branch_code_for_course($courseCode);
    $stmt = $pdo->prepare('SELECT register_no FROM students WHERE register_no LIKE :pattern ORDER BY register_no DESC');
    $stmt->execute([':pattern' => $prefix . '%']);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $maxSeq = 0;
    foreach ($rows as $usn) {
        if (preg_match('/(\d{3})$/', (string)$usn, $m)) {
            $num = (int)$m[1];
            if ($num > $maxSeq) {
                $maxSeq = $num;
            }
        }
    }

    return sprintf('%s%s%03d', $prefix, $branch, $maxSeq + 1);
}

/** Fetch all available courses. */
function get_courses(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM courses ORDER BY course_name ASC')->fetchAll();
}

/** Fetch all students (lightweight list for active student switcher). */
function get_all_students(PDO $pdo): array
{
    $sql = 'SELECT s.student_id, s.register_no, s.full_name, s.email, c.course_code, c.course_name
            FROM students s
            INNER JOIN courses c ON c.course_id = s.course_id
            ORDER BY s.student_id ASC';
    return $pdo->query($sql)->fetchAll();
}

/** Determine active student ID from authenticated session (strictly when logged in). */
function get_active_student_id(PDO $pdo): ?int
{
    if (!empty($_SESSION['auth_student_id'])) {
        $chk = $pdo->prepare('SELECT student_id FROM students WHERE student_id = :id');
        $chk->execute([':id' => (int)$_SESSION['auth_student_id']]);
        if ($chk->fetchColumn()) {
            return (int)$_SESSION['auth_student_id'];
        }
        // Account removed — clear invalid session
        unset($_SESSION['auth_student_id'], $_SESSION['active_student_id']);
    }

    return null;
}

/** Retrieve complete student record joined with course, profile, and latest admission. */
function get_student_details(PDO $pdo, int $studentId): ?array
{
    $sql = 'SELECT
                s.*,
                c.course_code, c.course_name, c.department, c.duration_years, c.total_fee,
                p.address, p.city, p.state, p.pincode, p.blood_group,
                p.emergency_contact_name, p.emergency_contact_phone,
                p.qualifying_exam, p.score_type, p.score_value, p.academic_year, p.bio,
                p.updated_at AS profile_updated_at,
                a.admission_id, a.application_ref, a.application_status, a.remarks AS admission_remarks,
                a.submitted_at AS admission_submitted_at, a.guardian_name, a.guardian_phone
            FROM students s
            INNER JOIN courses c ON c.course_id = s.course_id
            LEFT JOIN student_profiles p ON p.student_id = s.student_id
            LEFT JOIN admissions a ON a.student_id = s.student_id
            WHERE s.student_id = :id
            ORDER BY a.admission_id DESC
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $studentId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Calculate fee summary for a student. */
function get_fee_summary(PDO $pdo, int $studentId): array
{
    $stmt = $pdo->prepare(
        'SELECT c.total_fee,
                COALESCE(SUM(CASE WHEN fp.payment_status = "Completed" THEN fp.amount_paid ELSE 0 END), 0) AS amount_paid,
                COUNT(fp.payment_id) AS payment_count
         FROM students s
         INNER JOIN courses c ON c.course_id = s.course_id
         LEFT JOIN fee_payments fp ON fp.student_id = s.student_id
         WHERE s.student_id = :id
         GROUP BY s.student_id, c.total_fee'
    );
    $stmt->execute([':id' => $studentId]);
    $row = $stmt->fetch();

    if (!$row) {
        return [
            'total_fee'     => 0.0,
            'amount_paid'   => 0.0,
            'pending_fee'   => 0.0,
            'percent_paid'  => 0,
            'payment_count' => 0,
            'fee_status'    => 'Unpaid',
        ];
    }

    $total = (float)$row['total_fee'];
    $paid = (float)$row['amount_paid'];
    $pending = max(0.0, round($total - $paid, 2));
    $pct = $total > 0 ? min(100, (int)round(($paid / $total) * 100)) : 0;

    $feeStatus = 'Unpaid';
    if ($pending <= 0.0 && $total > 0) {
        $feeStatus = 'Paid';
    } elseif ($paid > 0) {
        $feeStatus = 'Partial';
    }

    return [
        'total_fee'     => $total,
        'amount_paid'   => $paid,
        'pending_fee'   => $pending,
        'percent_paid'  => $pct,
        'payment_count' => (int)$row['payment_count'],
        'fee_status'    => $feeStatus,
    ];
}

/** Calculate leave counts and latest leave for a student. */
function get_leave_summary(PDO $pdo, int $studentId): array
{
    $stmt = $pdo->prepare(
        'SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = "Pending" THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = "Approved" THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN status = "Rejected" THEN 1 ELSE 0 END) AS rejected
         FROM leave_applications
         WHERE student_id = :id'
    );
    $stmt->execute([':id' => $studentId]);
    $counts = $stmt->fetch() ?: ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];

    $latestStmt = $pdo->prepare(
        'SELECT * FROM leave_applications WHERE student_id = :id ORDER BY applied_at DESC, leave_id DESC LIMIT 1'
    );
    $latestStmt->execute([':id' => $studentId]);
    $latest = $latestStmt->fetch() ?: null;

    return [
        'total'    => (int)$counts['total'],
        'pending'  => (int)$counts['pending'],
        'approved' => (int)$counts['approved'],
        'rejected' => (int)$counts['rejected'],
        'latest'   => $latest,
    ];
}
