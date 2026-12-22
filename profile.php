<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();

$pdo = getDB();
$allStudents = get_all_students($pdo);
$activeStudentId = get_active_student_id($pdo);
$activeStudent = $activeStudentId ? get_student_details($pdo, $activeStudentId) : null;

$pageTitle = 'Student Profile';
$activeNav = 'profile';
require_once __DIR__ . '/includes/header.php';
?>

<?php if (!$activeStudent): ?>
    <div class="alert alert-warning">No active student found. Please <a href="admission.php">submit an admission form</a>.</div>
<?php else: ?>
    <!-- Profile Hero Header -->
    <div class="card">
        <div class="card-body">
            <div class="profile-hero">
                <div class="profile-avatar-lg" id="profAvatar">
                    <?= e(strtoupper(substr($activeStudent['full_name'], 0, 1))) ?>
                </div>
                <div style="flex:1; min-width:220px;">
                    <h2 style="margin:0 0 4px;" id="profHeroName"><?= e($activeStudent['full_name']) ?></h2>
                    <p class="muted" style="margin:0 0 8px;">
                        <strong><?= e($activeStudent['register_no']) ?></strong> &middot;
                        <span id="profHeroCourse"><?= e($activeStudent['course_name']) ?></span>
                    </p>
                    <div class="btn-row" style="gap:8px;">
                        <span class="badge <?= status_badge_class($activeStudent['application_status'] ?? 'Submitted') ?>">
                            Admission: <?= e($activeStudent['application_status'] ?? 'Submitted') ?>
                        </span>
                        <span class="badge badge-info" id="profHeroMode"><?= e($activeStudent['mode_of_study']) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabbed Profile Content -->
    <div class="card" data-tabs-group="profileTabs">
        <div class="card-body">
            <div class="tabs-bar">
                <button type="button" class="tab-btn active" data-tab-target="#tabOverview">Personal &amp; Contact Overview</button>
                <button type="button" class="tab-btn" data-tab-target="#tabEdit">Edit Profile</button>
                <button type="button" class="tab-btn" data-tab-target="#tabAcademic">Course &amp; Academic Details</button>
            </div>

            <!-- Overview Tab -->
            <div id="tabOverview" class="tab-pane active">
                <div class="detail-grid" id="profileOverviewGrid">
                    <div class="detail-item"><label>Full Name</label><div><?= e($activeStudent['full_name']) ?></div></div>
                    <div class="detail-item"><label>USN (Register Number)</label><div><strong><?= e($activeStudent['register_no']) ?></strong></div></div>
                    <div class="detail-item"><label>Date of Birth</label><div><?= format_date($activeStudent['dob']) ?></div></div>
                    <div class="detail-item"><label>Gender</label><div><?= e($activeStudent['gender']) ?></div></div>
                    <div class="detail-item"><label>Email ID</label><div id="ovEmail"><?= e($activeStudent['email']) ?></div></div>
                    <div class="detail-item"><label>Mobile Number</label><div id="ovMobile"><?= e($activeStudent['mobile']) ?></div></div>
                    <div class="detail-item"><label>Blood Group</label><div id="ovBlood"><?= e($activeStudent['blood_group'] ?: '—') ?></div></div>
                    <div class="detail-item"><label>Preferred Mode of Study</label><div id="ovMode"><?= e($activeStudent['mode_of_study']) ?></div></div>
                    <div class="detail-item" style="grid-column:1/-1;"><label>Address</label><div id="ovAddress"><?= e($activeStudent['address'] ?: '—') ?></div></div>
                    <div class="detail-item"><label>City / State / Pincode</label><div id="ovLocation"><?= e(trim(($activeStudent['city'] ?? '') . ($activeStudent['state'] ? ', ' . $activeStudent['state'] : '') . ($activeStudent['pincode'] ? ' - ' . $activeStudent['pincode'] : '')) ?: '—') ?></div></div>
                    <div class="detail-item"><label>Emergency Contact</label><div id="ovEmergency"><?= e(trim(($activeStudent['emergency_contact_name'] ?? '') . ($activeStudent['emergency_contact_phone'] ? ' (' . $activeStudent['emergency_contact_phone'] . ')' : '')) ?: '—') ?></div></div>
                    <div class="detail-item" style="grid-column:1/-1;"><label>Bio / Interests</label><div id="ovBio"><?= e($activeStudent['bio'] ?: 'No bio added yet.') ?></div></div>
                </div>
            </div>

            <!-- Edit Profile Tab -->
            <div id="tabEdit" class="tab-pane">
                <div id="profileAlert"></div>
                <form id="profileUpdateForm" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="student_id" value="<?= (int)$activeStudentId ?>">

                    <div class="form-grid">
                        <div class="form-group">
                            <label>USN (Read-Only)</label>
                            <input type="text" class="form-control" value="<?= e($activeStudent['register_no']) ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label>Full Name (Read-Only)</label>
                            <input type="text" class="form-control" value="<?= e($activeStudent['full_name']) ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="prof_email">Email ID <span class="req">*</span></label>
                            <input type="email" id="prof_email" name="email" class="form-control" value="<?= e($activeStudent['email']) ?>" required>
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="prof_mobile">Mobile Number <span class="req">*</span></label>
                            <input type="tel" id="prof_mobile" name="mobile" class="form-control" maxlength="10" value="<?= e($activeStudent['mobile']) ?>" required>
                            <div class="field-error"></div>
                        </div>

                        <div class="form-group">
                            <label for="prof_mode">Preferred Mode of Study <span class="req">*</span></label>
                            <select id="prof_mode" name="mode_of_study" class="form-control" required>
                                <?php foreach (['Full-Time On-Campus', 'Part-Time', 'Online / Hybrid'] as $mode): ?>
                                    <option value="<?= e($mode) ?>" <?= $activeStudent['mode_of_study'] === $mode ? 'selected' : '' ?>><?= e($mode) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="prof_blood">Blood Group</label>
                            <select id="prof_blood" name="blood_group" class="form-control">
                                <option value="">— Select —</option>
                                <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
                                    <option value="<?= e($bg) ?>" <?= ($activeStudent['blood_group'] ?? '') === $bg ? 'selected' : '' ?>><?= e($bg) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="field-error"></div>
                        </div>

                        <div class="form-group full-width">
                            <label for="prof_address">Postal Address <span class="req">*</span></label>
                            <textarea id="prof_address" name="address" class="form-control" required><?= e($activeStudent['address'] ?? '') ?></textarea>
                            <div class="field-error"></div>
                        </div>

                        <div class="form-group">
                            <label for="prof_city">City</label>
                            <input type="text" id="prof_city" name="city" class="form-control" value="<?= e($activeStudent['city'] ?? '') ?>">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="prof_state">State</label>
                            <input type="text" id="prof_state" name="state" class="form-control" value="<?= e($activeStudent['state'] ?? '') ?>">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="prof_pincode">Pincode</label>
                            <input type="text" id="prof_pincode" name="pincode" class="form-control" maxlength="10" value="<?= e($activeStudent['pincode'] ?? '') ?>">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="prof_emerg_name">Emergency Contact Name</label>
                            <input type="text" id="prof_emerg_name" name="emergency_contact_name" class="form-control" value="<?= e($activeStudent['emergency_contact_name'] ?? '') ?>">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="prof_emerg_phone">Emergency Contact Phone</label>
                            <input type="tel" id="prof_emerg_phone" name="emergency_contact_phone" class="form-control" maxlength="10" value="<?= e($activeStudent['emergency_contact_phone'] ?? '') ?>">
                            <div class="field-error"></div>
                        </div>

                        <div class="form-group full-width">
                            <label for="prof_bio">Short Bio / Academic Interests</label>
                            <textarea id="prof_bio" name="bio" class="form-control" maxlength="500" placeholder="Share your interests, skills, or club activities..."><?= e($activeStudent['bio'] ?? '') ?></textarea>
                            <div class="field-error"></div>
                        </div>
                    </div>

                    <div class="btn-row" style="margin-top:20px;">
                        <button type="submit" class="btn btn-primary" id="saveProfileBtn">Save Profile Changes</button>
                    </div>
                </form>
            </div>

            <!-- Academic & Course Tab -->
            <div id="tabAcademic" class="tab-pane">
                <div class="detail-grid">
                    <div class="detail-item"><label>Course Name</label><div><?= e($activeStudent['course_name']) ?></div></div>
                    <div class="detail-item"><label>Course Code</label><div><strong><?= e($activeStudent['course_code']) ?></strong></div></div>
                    <div class="detail-item"><label>Department</label><div><?= e($activeStudent['department']) ?></div></div>
                    <div class="detail-item"><label>Program Duration</label><div><?= (int)$activeStudent['duration_years'] ?> Years</div></div>
                    <div class="detail-item"><label>Total Program Fee</label><div><strong><?= format_currency($activeStudent['total_fee']) ?></strong></div></div>
                    <div class="detail-item"><label>Academic Year</label><div><?= e($activeStudent['academic_year'] ?? CURRENT_ACADEMIC_YEAR) ?></div></div>
                    <div class="detail-item"><label>Qualifying Examination</label><div><?= e($activeStudent['qualifying_exam'] ?? '—') ?></div></div>
                    <div class="detail-item">
                        <label>Score / Percentage / CGPA</label>
                        <div>
                            <strong>
                                <?= e($activeStudent['score_value'] ?? '—') ?><?= ($activeStudent['score_type'] ?? 'Percentage') === 'CGPA' ? ' CGPA' : '%' ?>
                            </strong>
                        </div>
                    </div>
                    <div class="detail-item"><label>Admission Ref No.</label><div><?= e($activeStudent['application_ref'] ?? '—') ?></div></div>
                    <div class="detail-item"><label>Admission Status</label><div><span class="badge <?= status_badge_class($activeStudent['application_status'] ?? 'Submitted') ?>"><?= e($activeStudent['application_status'] ?? 'Submitted') ?></span></div></div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script>
$(function () {
    $('#profileUpdateForm').on('submit', function (ev) {
        ev.preventDefault();
        const $form = $(this);
        Portal.clearFormErrors($form);
        $('#profileAlert').empty();

        let valid = true;
        valid = Portal.setFieldState($('#prof_email'), !Portal.isValidEmail($('#prof_email').val()) ? 'Enter a valid email address.' : '') && valid;
        valid = Portal.setFieldState($('#prof_mobile'), !Portal.isValidMobile($('#prof_mobile').val()) ? 'Enter a valid 10-digit mobile number.' : '') && valid;
        valid = Portal.setFieldState($('#prof_address'), $.trim($('#prof_address').val()).length < 10 ? 'Address must be at least 10 characters.' : '') && valid;

        const ep = $.trim($('#prof_emerg_phone').val());
        if (ep && !Portal.isValidMobile(ep)) {
            valid = Portal.setFieldState($('#prof_emerg_phone'), 'Enter a valid 10-digit emergency phone.') && valid;
        }
        const pin = $.trim($('#prof_pincode').val());
        if (pin && !/^\d{5,10}$/.test(pin)) {
            valid = Portal.setFieldState($('#prof_pincode'), 'Enter a valid numeric pincode.') && valid;
        }

        if (!valid) return;

        const $btn = $('#saveProfileBtn').prop('disabled', true).text('Saving...');
        $.ajax({
            url: 'api/profile_api.php?action=update',
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (res) {
            if (res.success && res.data && res.data.profile) {
                const p = res.data.profile;
                Portal.toast(res.message, 'success');
                Portal.showAlert($('#profileAlert'), res.message, 'success');

                // Live DOM update of Overview tab
                $('#ovEmail').text(p.email);
                $('#ovMobile').text(p.mobile);
                $('#ovBlood').text(p.blood_group || '—');
                $('#ovMode').text(p.mode_of_study);
                $('#profHeroMode').text(p.mode_of_study);
                $('#ovAddress').text(p.address || '—');
                const loc = [p.city, p.state].filter(Boolean).join(', ') + (p.pincode ? ' - ' + p.pincode : '');
                $('#ovLocation').text(loc || '—');
                const em = (p.emergency_contact_name || '') + (p.emergency_contact_phone ? ' (' + p.emergency_contact_phone + ')' : '');
                $('#ovEmergency').text(em.trim() || '—');
                $('#ovBio').text(p.bio || 'No bio added yet.');
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON || {};
            if (res.data && res.data.errors) {
                $.each(res.data.errors, function (field, msg) {
                    Portal.setFieldState($('[name="' + field + '"]'), msg);
                });
            }
            Portal.showAlert($('#profileAlert'), res.message || 'Could not update profile.', 'danger');
            Portal.toast(res.message || 'Profile update failed.', 'error');
        }).always(function () {
            $btn.prop('disabled', false).text('Save Profile Changes');
        });
    });
});
</script>
