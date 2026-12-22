<?php
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}

if (!verify_csrf()) {
    json_response(false, 'Invalid or expired security token. Please refresh the page.', [], 403);
}

$action = $_POST['action'] ?? '';
$pdo = getDB();

if ($action === 'login') {
    $identifier = clean_str($_POST['identifier'] ?? '');
    $password   = (string)($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        json_response(false, 'Please enter both USN / Email ID and password.', [], 422);
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT s.student_id, s.register_no, s.full_name, s.email, s.password_hash, c.course_code
             FROM students s
             INNER JOIN courses c ON c.course_id = s.course_id
             WHERE UPPER(s.register_no) = UPPER(:id_usn) OR LOWER(s.email) = LOWER(:id_email)
             LIMIT 1'
        );
        $stmt->execute([
            ':id_usn'   => $identifier,
            ':id_email' => $identifier,
        ]);
        $student = $stmt->fetch();

        if (!$student || !password_verify($password, (string)$student['password_hash'])) {
            json_response(false, 'Invalid USN / Email ID or password.', [], 401);
        }

        session_regenerate_id(true);
        $_SESSION['auth_student_id']   = (int)$student['student_id'];
        $_SESSION['active_student_id'] = (int)$student['student_id'];

        $redirect = clean_str($_POST['redirect'] ?? 'index.php');
        $allowedPages = ['index.php', 'admission.php', 'fees.php', 'leave.php', 'profile.php', 'status.php'];
        if (!in_array(basename($redirect), $allowedPages, true)) {
            $redirect = 'index.php';
        }

        json_response(true, 'Welcome back, ' . $student['full_name'] . '!', [
            'student_id' => (int)$student['student_id'],
            'usn'        => $student['register_no'],
            'full_name'  => $student['full_name'],
            'redirect'   => basename($redirect),
        ]);
    } catch (Throwable $ex) {
        json_response(false, 'Authentication error. Please try again.', [], 500);
    }
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    json_response(true, 'You have been logged out safely.');
}

json_response(false, 'Unknown authentication action.', [], 400);
