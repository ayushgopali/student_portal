<?php
require_once __DIR__ . '/../includes/helpers.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? '';

if ($method === 'GET' && $action === 'get') {
    $studentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT) ?: get_active_student_id($pdo);
    if (!$studentId) {
        json_response(false, 'No student selected.', [], 404);
    }
    $details = get_student_details($pdo, $studentId);
    if (!$details) {
        json_response(false, 'Student profile not found.', [], 404);
    }
    json_response(true, 'Profile loaded.', ['profile' => $details]);
}

if ($method !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}

if (!verify_csrf()) {
    json_response(false, 'Invalid security token. Please refresh the page.', [], 403);
}

if ($action === 'update') {
    $studentId     = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT) ?: get_active_student_id($pdo);
    $email         = strtolower(clean_str($_POST['email'] ?? ''));
    $mobile        = preg_replace('/[\s\-]/', '', clean_str($_POST['mobile'] ?? ''));
    $modeOfStudy   = clean_str($_POST['mode_of_study'] ?? '');
    $address       = clean_text($_POST['address'] ?? '');
    $city          = clean_str($_POST['city'] ?? '');
    $state         = clean_str($_POST['state'] ?? '');
    $pincode       = clean_str($_POST['pincode'] ?? '');
    $bloodGroup    = clean_str($_POST['blood_group'] ?? '');
    $emergName     = clean_str($_POST['emergency_contact_name'] ?? '');
    $emergPhone    = preg_replace('/[\s\-]/', '', clean_str($_POST['emergency_contact_phone'] ?? ''));
    $bio           = clean_text($_POST['bio'] ?? '');

    $errors = [];

    if (!$studentId) {
        json_response(false, 'Invalid student ID.', [], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
        $errors['mobile'] = 'Enter a valid 10-digit mobile number starting with 6–9.';
    }
    if (!in_array($modeOfStudy, ['Full-Time On-Campus', 'Part-Time', 'Online / Hybrid'], true)) {
        $errors['mode_of_study'] = 'Please choose a valid study mode.';
    }
    if (mb_strlen($address) < 10) {
        $errors['address'] = 'Address must be at least 10 characters.';
    }
    if ($pincode !== '' && !preg_match('/^\d{5,10}$/', $pincode)) {
        $errors['pincode'] = 'Enter a valid numeric pincode (5–10 digits).';
    }
    if ($emergPhone !== '' && !preg_match('/^[6-9]\d{9}$/', $emergPhone)) {
        $errors['emergency_contact_phone'] = 'Emergency phone must be a valid 10-digit mobile number.';
    }
    if (mb_strlen($bio) > 500) {
        $errors['bio'] = 'Bio cannot exceed 500 characters.';
    }

    if (!empty($errors)) {
        json_response(false, 'Please fix the highlighted profile fields.', ['errors' => $errors], 422);
    }

    try {
        // Ensure email is unique excluding current student
        $dup = $pdo->prepare('SELECT student_id FROM students WHERE email = :email AND student_id <> :sid');
        $dup->execute([':email' => $email, ':sid' => $studentId]);
        if ($dup->fetchColumn()) {
            json_response(false, 'That email address is already used by another student.', ['errors' => ['email' => 'Email already in use.']], 409);
        }

        $pdo->beginTransaction();

        $stUpd = $pdo->prepare(
            'UPDATE students SET email = :email, mobile = :mobile, mode_of_study = :mode WHERE student_id = :sid'
        );
        $stUpd->execute([
            ':email'  => $email,
            ':mobile' => $mobile,
            ':mode'   => $modeOfStudy,
            ':sid'    => $studentId,
        ]);

        // Ensure profile row exists (INSERT ... ON DUPLICATE KEY UPDATE)
        $prChk = $pdo->prepare('SELECT profile_id FROM student_profiles WHERE student_id = :sid');
        $prChk->execute([':sid' => $studentId]);
        if ($prChk->fetchColumn()) {
            $prUpd = $pdo->prepare(
                'UPDATE student_profiles
                 SET address = :addr, city = :city, state = :state, pincode = :pin,
                     blood_group = :bg, emergency_contact_name = :ename,
                     emergency_contact_phone = :ephone, bio = :bio
                 WHERE student_id = :sid'
            );
            $prUpd->execute([
                ':addr'   => $address,
                ':city'   => $city !== '' ? $city : null,
                ':state'  => $state !== '' ? $state : null,
                ':pin'    => $pincode !== '' ? $pincode : null,
                ':bg'     => $bloodGroup !== '' ? $bloodGroup : null,
                ':ename'  => $emergName !== '' ? $emergName : null,
                ':ephone' => $emergPhone !== '' ? $emergPhone : null,
                ':bio'    => $bio !== '' ? $bio : null,
                ':sid'    => $studentId,
            ]);
        } else {
            $prIns = $pdo->prepare(
                'INSERT INTO student_profiles
                    (student_id, address, city, state, pincode, blood_group, emergency_contact_name, emergency_contact_phone, qualifying_exam, score_type, score_value, bio)
                 VALUES
                    (:sid, :addr, :city, :state, :pin, :bg, :ename, :ephone, "N/A", "Percentage", 0, :bio)'
            );
            $prIns->execute([
                ':sid'    => $studentId,
                ':addr'   => $address,
                ':city'   => $city !== '' ? $city : null,
                ':state'  => $state !== '' ? $state : null,
                ':pin'    => $pincode !== '' ? $pincode : null,
                ':bg'     => $bloodGroup !== '' ? $bloodGroup : null,
                ':ename'  => $emergName !== '' ? $emergName : null,
                ':ephone' => $emergPhone !== '' ? $emergPhone : null,
                ':bio'    => $bio !== '' ? $bio : null,
            ]);
        }

        $pdo->commit();

        $updated = get_student_details($pdo, $studentId);
        json_response(true, 'Profile details updated successfully!', ['profile' => $updated]);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to update profile: ' . $ex->getMessage(), [], 500);
    }
}

json_response(false, 'Unknown profile action.', [], 400);
