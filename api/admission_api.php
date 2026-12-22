<?php
require_once __DIR__ . '/../includes/helpers.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? '';

function fetch_admission_full(PDO $pdo, int $admissionId): ?array
{
    $sql = 'SELECT a.*, s.register_no, s.full_name, s.dob, s.gender, s.email, s.mobile,
                   p.address, c.course_code, c.course_name, c.department, c.total_fee
            FROM admissions a
            INNER JOIN students s ON s.student_id = a.student_id
            INNER JOIN courses c ON c.course_id = a.course_id
            LEFT JOIN student_profiles p ON p.student_id = s.student_id
            WHERE a.admission_id = :id
            LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $admissionId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['dob'] = format_date($row['dob']);
    $row['submitted_at'] = format_date($row['submitted_at'], 'd M Y, h:i A');
    return $row;
}

if ($method === 'GET' && $action === 'view') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id) {
        json_response(false, 'Invalid admission ID.', [], 400);
    }
    try {
        $row = fetch_admission_full($pdo, $id);
        if (!$row) {
            json_response(false, 'Admission record not found.', [], 404);
        }
        json_response(true, 'Admission retrieved.', $row);
    } catch (Throwable $ex) {
        json_response(false, 'Database error while fetching admission.', [], 500);
    }
}

if ($method === 'GET' && $action === 'list') {
    try {
        $sql = 'SELECT a.admission_id, a.application_ref, a.application_status, a.preferred_mode,
                       a.qualifying_exam, a.score_type, a.score_value, a.submitted_at,
                       s.student_id, s.register_no, s.full_name, s.email,
                       c.course_code, c.course_name, c.total_fee
                FROM admissions a
                INNER JOIN students s ON s.student_id = a.student_id
                INNER JOIN courses c ON c.course_id = a.course_id
                ORDER BY a.admission_id DESC';
        $rows = $pdo->query($sql)->fetchAll();
        json_response(true, 'Admissions loaded.', ['admissions' => $rows]);
    } catch (Throwable $ex) {
        json_response(false, 'Failed to load admissions.', [], 500);
    }
}

if ($method !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}

if (!verify_csrf()) {
    json_response(false, 'Security token validation failed. Please refresh and try again.', [], 403);
}

// INSERT: Submit new admission application
if ($action === 'create') {
    $fullName       = clean_str($_POST['full_name'] ?? '');
    $dob            = clean_str($_POST['dob'] ?? '');
    $gender         = clean_str($_POST['gender'] ?? '');
    $email          = strtolower(clean_str($_POST['email'] ?? ''));
    $mobile         = preg_replace('/[\s\-]/', '', clean_str($_POST['mobile'] ?? ''));
    $address        = clean_text($_POST['address'] ?? '');
    $qualifyingExam = clean_str($_POST['qualifying_exam'] ?? '');
    $scoreType      = clean_str($_POST['score_type'] ?? 'Percentage');
    $scoreRaw       = clean_str($_POST['score_value'] ?? '');
    $courseId       = filter_input(INPUT_POST, 'course_id', FILTER_VALIDATE_INT);
    $preferredMode  = clean_str($_POST['preferred_mode'] ?? '');
    $guardianName   = clean_str($_POST['guardian_name'] ?? '');
    $guardianPhone  = preg_replace('/[\s\-]/', '', clean_str($_POST['guardian_phone'] ?? ''));
    $city           = clean_str($_POST['city'] ?? '');
    $state          = clean_str($_POST['state'] ?? '');
    $pincode        = clean_str($_POST['pincode'] ?? '');
    $password       = (string)($_POST['password'] ?? '');
    $confirmPwd     = (string)($_POST['confirm_password'] ?? '');

    $errors = [];

    if ($fullName === '' || mb_strlen($fullName) < 3) {
        $errors['full_name'] = 'Please enter a valid student name (at least 3 characters).';
    }
    $dobObj = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$dobObj || $dobObj->format('Y-m-d') !== $dob) {
        $errors['dob'] = 'Please provide a valid date of birth.';
    } else {
        $age = $dobObj->diff(new DateTime())->y;
        if ($age < 15 || $age > 75) {
            $errors['dob'] = 'Applicant age must be between 15 and 75 years.';
        }
    }
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $errors['gender'] = 'Please select a valid gender.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
        $errors['mobile'] = 'Enter a valid 10-digit mobile number starting with 6–9.';
    }
    if (mb_strlen($address) < 10) {
        $errors['address'] = 'Please enter a complete postal address (min. 10 characters).';
    }
    if ($qualifyingExam === '') {
        $errors['qualifying_exam'] = 'Please select or enter the qualifying examination.';
    }
    if (!in_array($scoreType, ['Percentage', 'CGPA'], true)) {
        $scoreType = 'Percentage';
    }
    if (!is_numeric($scoreRaw)) {
        $errors['score_value'] = 'Enter a numeric score value.';
    } else {
        $scoreVal = (float)$scoreRaw;
        if ($scoreType === 'Percentage' && ($scoreVal < 0 || $scoreVal > 100)) {
            $errors['score_value'] = 'Percentage must be between 0 and 100.';
        } elseif ($scoreType === 'CGPA' && ($scoreVal < 0 || $scoreVal > 10)) {
            $errors['score_value'] = 'CGPA must be between 0 and 10.';
        }
    }
    if (!$courseId) {
        $errors['course_id'] = 'Please select a course.';
    }
    if (!in_array($preferredMode, ['Full-Time On-Campus', 'Part-Time', 'Online / Hybrid'], true)) {
        $errors['preferred_mode'] = 'Please select a preferred mode of study.';
    }
    if ($guardianPhone !== '' && !preg_match('/^[6-9]\d{9}$/', $guardianPhone)) {
        $errors['guardian_phone'] = 'Guardian phone must be a valid 10-digit mobile number.';
    }
    if (strlen($password) < 6) {
        $errors['password'] = 'Portal password must be at least 6 characters.';
    }
    if ($password !== $confirmPwd) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!empty($errors)) {
        json_response(false, 'Please correct the highlighted fields and try again.', ['errors' => $errors], 422);
    }

    try {
        // Verify course exists
        $courseStmt = $pdo->prepare('SELECT course_id, course_code, course_name, total_fee FROM courses WHERE course_id = :id');
        $courseStmt->execute([':id' => $courseId]);
        $course = $courseStmt->fetch();
        if (!$course) {
            json_response(false, 'Selected course does not exist.', ['errors' => ['course_id' => 'Invalid course selected.']], 422);
        }

        // Duplicate email check
        $emailStmt = $pdo->prepare('SELECT student_id FROM students WHERE email = :email');
        $emailStmt->execute([':email' => $email]);
        if ($emailStmt->fetchColumn()) {
            json_response(false, 'An applicant with this email address is already registered.', ['errors' => ['email' => 'Email ID is already registered.']], 409);
        }

        $pdo->beginTransaction();

        $registerNo   = generate_register_no($pdo, $course['course_code']);
        $appRef       = generate_ref($pdo, 'admissions', 'application_ref', 'ADM');
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        // 1. Insert student
        $stStmt = $pdo->prepare(
            'INSERT INTO students (register_no, full_name, dob, gender, email, mobile, password_hash, course_id, mode_of_study)
             VALUES (:reg, :name, :dob, :gender, :email, :mobile, :phash, :course_id, :mode)'
        );
        $stStmt->execute([
            ':reg'       => $registerNo,
            ':name'      => $fullName,
            ':dob'       => $dob,
            ':gender'    => $gender,
            ':email'     => $email,
            ':mobile'    => $mobile,
            ':phash'     => $passwordHash,
            ':course_id' => $courseId,
            ':mode'      => $preferredMode,
        ]);
        $studentId = (int)$pdo->lastInsertId();

        // 2. Insert profile
        $prStmt = $pdo->prepare(
            'INSERT INTO student_profiles
                (student_id, address, city, state, pincode, emergency_contact_name, emergency_contact_phone,
                 qualifying_exam, score_type, score_value, academic_year)
             VALUES
                (:sid, :addr, :city, :state, :pin, :gname, :gphone, :qexam, :stype, :sval, :ayear)'
        );
        $prStmt->execute([
            ':sid'    => $studentId,
            ':addr'   => $address,
            ':city'   => $city !== '' ? $city : null,
            ':state'  => $state !== '' ? $state : null,
            ':pin'    => $pincode !== '' ? $pincode : null,
            ':gname'  => $guardianName !== '' ? $guardianName : null,
            ':gphone' => $guardianPhone !== '' ? $guardianPhone : null,
            ':qexam'  => $qualifyingExam,
            ':stype'  => $scoreType,
            ':sval'   => (float)$scoreRaw,
            ':ayear'  => CURRENT_ACADEMIC_YEAR,
        ]);

        // 3. Insert admission
        $adStmt = $pdo->prepare(
            'INSERT INTO admissions
                (student_id, application_ref, course_id, qualifying_exam, score_type, score_value,
                 preferred_mode, guardian_name, guardian_phone, application_status, remarks)
             VALUES
                (:sid, :ref, :course_id, :qexam, :stype, :sval, :mode, :gname, :gphone, "Submitted", :remarks)'
        );
        $adStmt->execute([
            ':sid'       => $studentId,
            ':ref'       => $appRef,
            ':course_id' => $courseId,
            ':qexam'     => $qualifyingExam,
            ':stype'     => $scoreType,
            ':sval'      => (float)$scoreRaw,
            ':mode'      => $preferredMode,
            ':gname'     => $guardianName !== '' ? $guardianName : null,
            ':gphone'    => $guardianPhone !== '' ? $guardianPhone : null,
            ':remarks'   => 'Application submitted online and awaiting document verification.',
        ]);
        $admissionId = (int)$pdo->lastInsertId();

        $pdo->commit();

        // Sign in newly registered student automatically
        session_regenerate_id(true);
        $_SESSION['auth_student_id']   = $studentId;
        $_SESSION['active_student_id'] = $studentId;

        $summary = fetch_admission_full($pdo, $admissionId);
        json_response(true, 'Admission submitted! Your USN is ' . $registerNo . ' (Ref: ' . $appRef . ').', ['admission' => $summary], 201);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Database error while saving admission: ' . $ex->getMessage(), [], 500);
    }
}

// UPDATE: Change admission status (Staff Review demo action)
if ($action === 'update_status') {
    $id      = filter_input(INPUT_POST, 'admission_id', FILTER_VALIDATE_INT);
    $status  = clean_str($_POST['application_status'] ?? '');
    $remarks = clean_str($_POST['remarks'] ?? '');

    if (!$id || !in_array($status, ['Submitted', 'Under Review', 'Approved', 'Rejected'], true)) {
        json_response(false, 'Invalid admission ID or status.', [], 400);
    }

    try {
        $stmt = $pdo->prepare(
            'UPDATE admissions SET application_status = :status, remarks = :remarks WHERE admission_id = :id'
        );
        $stmt->execute([
            ':status'  => $status,
            ':remarks' => $remarks !== '' ? $remarks : ('Status updated to ' . $status . '.'),
            ':id'      => $id,
        ]);
        if ($stmt->rowCount() === 0) {
            json_response(false, 'Admission record not found or unchanged.', [], 404);
        }
        json_response(true, 'Admission status updated to ' . $status . '.', ['admission' => fetch_admission_full($pdo, $id)]);
    } catch (Throwable $ex) {
        json_response(false, 'Failed to update admission status.', [], 500);
    }
}

// DELETE: Remove an admission record (and student if requested when not the last student)
if ($action === 'delete') {
    $id = filter_input(INPUT_POST, 'admission_id', FILTER_VALIDATE_INT);
    if (!$id) {
        json_response(false, 'Invalid admission ID.', [], 400);
    }
    try {
        $countStmt = $pdo->query('SELECT COUNT(*) FROM students');
        $totalStudents = (int)$countStmt->fetchColumn();

        $find = $pdo->prepare('SELECT student_id, application_ref FROM admissions WHERE admission_id = :id');
        $find->execute([':id' => $id]);
        $adm = $find->fetch();
        if (!$adm) {
            json_response(false, 'Admission record not found.', [], 404);
        }
        if ($totalStudents <= 1) {
            json_response(false, 'Cannot delete the only remaining student record in the portal.', [], 409);
        }

        // Delete student cascades to profile, admission, fee payments, and leaves
        $del = $pdo->prepare('DELETE FROM students WHERE student_id = :sid');
        $del->execute([':sid' => (int)$adm['student_id']]);

        if (!empty($_SESSION['auth_student_id']) && (int)$_SESSION['auth_student_id'] === (int)$adm['student_id']) {
            unset($_SESSION['auth_student_id'], $_SESSION['active_student_id']);
        }
        json_response(true, 'Admission record ' . $adm['application_ref'] . ' deleted successfully.');
    } catch (Throwable $ex) {
        json_response(false, 'Failed to delete admission record.', [], 500);
    }
}

json_response(false, 'Unknown admission action.', [], 400);
