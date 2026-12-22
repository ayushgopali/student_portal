<?php
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();

// If already signed in, go straight to dashboard
if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$redirect = basename($_GET['redirect'] ?? 'index.php');
$allowedRedirects = ['index.php', 'admission.php', 'fees.php', 'leave.php', 'profile.php', 'status.php'];
if (!in_array($redirect, $allowedRedirects, true)) {
    $redirect = 'index.php';
}

$loggedOut = isset($_GET['logged_out']);
$demoStudents = $pdo->query(
    'SELECT s.register_no, s.full_name, s.email, c.course_code
     FROM students s
     INNER JOIN courses c ON c.course_id = s.course_id
     ORDER BY s.student_id ASC
     LIMIT 5'
)->fetchAll();

$pageTitle = 'Student Login';
$activeNav = 'auth';
require_once __DIR__ . '/includes/header.php';
?>

<div class="grid-sidebar-layout" style="max-width:1040px; margin:12px auto;">
    <!-- Sign-In Card -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2>Sign In to Student Portal</h2>
                <p class="muted"><?= e(COLLEGE_NAME) ?> &middot; Enter your USN (<code>1JT24...</code>) or registered Email ID</p>
            </div>
            <span class="badge badge-info">Secure Login</span>
        </div>
        <div class="card-body">
            <?php if ($loggedOut): ?>
                <div class="alert alert-success">You have been logged out successfully. Sign in again to continue.</div>
            <?php endif; ?>

            <div id="loginAlert"></div>

            <form id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

                <div class="form-group" style="margin-bottom:16px;">
                    <label for="login_identifier">USN or Email ID <span class="req">*</span></label>
                    <input type="text" id="login_identifier" name="identifier" class="form-control"
                           placeholder="e.g., 1JT24CS001 or name@jyothyit.ac.in" autocomplete="username" required>
                    <div class="field-error"></div>
                </div>

                <div class="form-group" style="margin-bottom:16px;">
                    <label for="login_password">Password <span class="req">*</span></label>
                    <div style="display:flex; gap:8px;">
                        <input type="password" id="login_password" name="password" class="form-control"
                               placeholder="Enter your portal password" autocomplete="current-password" required>
                        <button type="button" class="btn btn-secondary" id="togglePwdBtn" style="white-space:nowrap;">Show</button>
                    </div>
                    <div class="field-error"></div>
                </div>

                <div class="btn-row" style="margin-top:18px;">
                    <button type="submit" class="btn btn-primary" id="loginSubmitBtn" style="flex:1;">Sign In</button>
                    <a href="admission.php" class="btn btn-soft">New Admission?</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Demo Accounts Helper Card -->
    <div class="card">
        <div class="card-header">
            <div>
                <h3>Demo Student Accounts</h3>
                <p class="muted">Click any student to auto-fill credentials (password: <code>student123</code>)</p>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($demoStudents)): ?>
                <p class="muted">No student accounts found. <a href="install.php">Run database setup</a> or submit a <a href="admission.php">new admission</a>.</p>
            <?php else: ?>
                <div style="display:grid; gap:10px;">
                    <?php foreach ($demoStudents as $ds): ?>
                        <button type="button" class="quick-tile demo-fill-btn"
                                data-usn="<?= e($ds['register_no']) ?>"
                                style="text-align:left; cursor:pointer; width:100%;">
                            <div style="display:flex; justify-content:space-between; align-items:center; width:100%;">
                                <strong><?= e($ds['full_name']) ?></strong>
                                <span class="badge badge-info"><?= e($ds['register_no']) ?></span>
                            </div>
                            <span><?= e($ds['course_code']) ?> &middot; <?= e($ds['email']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="alert alert-info" style="margin-top:16px; margin-bottom:0; font-size:0.82rem;">
                <strong>New student?</strong> Submit the <a href="admission.php">Admission Form</a> to automatically receive a new <code>1JT24...</code> USN and portal password.
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script>
$(function () {
    // Toggle password visibility
    $('#togglePwdBtn').on('click', function () {
        const $pwd = $('#login_password');
        const isHidden = $pwd.attr('type') === 'password';
        $pwd.attr('type', isHidden ? 'text' : 'password');
        $(this).text(isHidden ? 'Hide' : 'Show');
    });

    // Quick-fill demo student account
    $('.demo-fill-btn').on('click', function () {
        const usn = $(this).data('usn');
        $('#login_identifier').val(usn);
        $('#login_password').val('student123');
        Portal.clearFormErrors($('#loginForm'));
        Portal.toast('Demo credentials filled for ' + usn + '. Click Sign In!', 'info');
    });

    // AJAX Login submit
    $('#loginForm').on('submit', function (ev) {
        ev.preventDefault();
        const $form = $(this);
        Portal.clearFormErrors($form);
        $('#loginAlert').empty();

        const idVal = $.trim($('#login_identifier').val());
        const pwVal = $('#login_password').val();
        let valid = true;

        valid = Portal.setFieldState($('#login_identifier'), idVal === '' ? 'Enter your USN or Email ID.' : '') && valid;
        valid = Portal.setFieldState($('#login_password'), pwVal === '' ? 'Enter your password.' : '') && valid;
        if (!valid) return;

        const $btn = $('#loginSubmitBtn').prop('disabled', true).text('Signing In...');
        $.ajax({
            url: 'api/auth_api.php',
            type: 'POST',
            data: $form.serialize() + '&action=login',
            dataType: 'json'
        }).done(function (res) {
            if (res.success) {
                Portal.toast(res.message, 'success');
                window.location.href = (res.data && res.data.redirect) ? res.data.redirect : 'index.php';
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON || {};
            Portal.showAlert($('#loginAlert'), res.message || 'Sign in failed. Please check your credentials.', 'danger');
            Portal.toast(res.message || 'Login failed.', 'error');
        }).always(function () {
            $btn.prop('disabled', false).text('Sign In');
        });
    });
});
</script>
