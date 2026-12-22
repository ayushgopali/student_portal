<?php
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}

if (!verify_csrf()) {
    json_response(false, 'Invalid or expired security token. Please refresh the page.', [], 403);
}

$action = $_POST['action'] ?? '';

if ($action === 'switch_student') {
    $studentId = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
    if (!$studentId) {
        json_response(false, 'Invalid student ID.', [], 400);
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT student_id, full_name, register_no FROM students WHERE student_id = :id');
        $stmt->execute([':id' => $studentId]);
        $student = $stmt->fetch();

        if (!$student) {
            json_response(false, 'Student record not found.', [], 404);
        }

        $_SESSION['active_student_id'] = (int)$student['student_id'];
        json_response(true, 'Active student updated.', $student);
    } catch (Throwable $ex) {
        json_response(false, 'Database error: ' . $ex->getMessage(), [], 500);
    }
}

json_response(false, 'Unknown action.', [], 400);
