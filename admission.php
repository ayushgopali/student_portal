<?php
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$courses = get_courses($pdo);
$allStudents = get_all_students($pdo);
$activeStudentId = get_active_student_id($pdo);
$activeStudent = $activeStudentId ? get_student_details($pdo, $activeStudentId) : null;

$admissions = $pdo->query(
    'SELECT a.admission_id, a.application_ref, a.application_status, a.preferred_mode, a.submitted_at,
            a.qualifying_exam, a.score_type, a.score_value,
            s.register_no, s.full_name, s.email, c.course_code, c.course_name
     FROM admissions a
     INNER JOIN students s ON s.student_id = a.student_id
     INNER JOIN courses c ON c.course_id = a.course_id
     ORDER BY a.admission_id DESC'
)->fetchAll();

$pageTitle = 'Student Admission & Registration';
$activeNav = 'admission';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Online Admission Application Form</h2>
            <p class="muted">Complete all mandatory fields to register a new student and generate a unique application reference number.</p>
        </div>
        <span class="badge badge-info">Academic Session <?= e(CURRENT_ACADEMIC_YEAR) ?></span>
    </div>
    <div class="card-body">
        <div id="admissionAlert"></div>

        <!-- Formatted Summary Display (shown immediately after successful submission) -->
        <div id="admissionSummaryBox" style="display:none; margin-bottom:22px;"></div>

        <form id="admissionForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <h3 style="margin:0 0 12px; font-size:0.96rem; color:var(--primary);">1. Personal &amp; Contact Information</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label for="full_name">Student Name <span class="req">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="form-control" placeholder="e.g., Ananya Kulkarni" required>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="dob">Date of Birth <span class="req">*</span></label>
                    <input type="date" id="dob" name="dob" class="form-control" required>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="gender">Gender <span class="req">*</span></label>
                    <select id="gender" name="gender" class="form-control" required>
                        <option value="">— Select Gender —</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="mobile">Mobile Number <span class="req">*</span></label>
                    <input type="tel" id="mobile" name="mobile" class="form-control" placeholder="10-digit mobile number" maxlength="10" required>
                    <div class="field-error"></div>
                </div>

                <div class="form-group full-width">
                    <label for="email">Email ID <span class="req">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="student@example.com" required>
                    <div class="field-error"></div>
                </div>

                <div class="form-group full-width">
                    <label for="address">Permanent Address <span class="req">*</span></label>
                    <textarea id="address" name="address" class="form-control" placeholder="House / Flat No., Street, Locality, Landmark" required></textarea>
                    <div class="field-error"></div>
                </div>
            </div>

            <h3 style="margin:20px 0 12px; font-size:0.96rem; color:var(--primary);">2. Academic &amp; Course Selection</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label for="qualifying_exam">Qualifying Examination <span class="req">*</span></label>
                    <select id="qualifying_exam" name="qualifying_exam" class="form-control" required>
                        <option value="">— Select Examination —</option>
                        <option value="Higher Secondary (12th CBSE)">Higher Secondary (12th CBSE)</option>
                        <option value="Higher Secondary (12th ISC)">Higher Secondary (12th ISC)</option>
                        <option value="Higher Secondary (State Board)">Higher Secondary (State Board)</option>
                        <option value="Diploma in Engineering">Diploma in Engineering</option>
                        <option value="B.Sc Computer Science">B.Sc Computer Science</option>
                        <option value="BCA / Bachelor's Degree">BCA / Bachelor's Degree</option>
                        <option value="Other Equivalent Qualification">Other Equivalent Qualification</option>
                    </select>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="score_type">Score Format &amp; Percentage / CGPA <span class="req">*</span></label>
                    <div style="display:grid; grid-template-columns:130px 1fr; gap:8px;">
                        <select id="score_type" name="score_type" class="form-control">
                            <option value="Percentage">Percentage (%)</option>
                            <option value="CGPA">CGPA (out of 10)</option>
                        </select>
                        <input type="number" id="score_value" name="score_value" class="form-control" step="0.01" placeholder="e.g., 88.50" required>
                    </div>
                    <div class="form-hint" id="scoreHint">Enter percentage between 0 and 100.</div>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="course_id">Course Selection <span class="req">*</span></label>
                    <select id="course_id" name="course_id" class="form-control" required>
                        <option value="">— Select Course —</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?= (int)$c['course_id'] ?>"
                                    data-fee="<?= e($c['total_fee']) ?>"
                                    data-dept="<?= e($c['department']) ?>"
                                    data-duration="<?= (int)$c['duration_years'] ?>">
                                <?= e($c['course_name']) ?> (<?= e($c['course_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="preferred_mode">Preferred Mode of Study <span class="req">*</span></label>
                    <select id="preferred_mode" name="preferred_mode" class="form-control" required>
                        <option value="">— Select Mode —</option>
                        <option value="Full-Time On-Campus">Full-Time On-Campus</option>
                        <option value="Part-Time">Part-Time</option>
                        <option value="Online / Hybrid">Online / Hybrid</option>
                    </select>
                    <div class="field-error"></div>
                </div>
            </div>

            <!-- Dynamic Course Fee Preview (jQuery show/hide) -->
            <div id="coursePreviewBox" class="calc-box" style="display:none; margin-top:14px;">
                <div class="calc-row"><span>Department</span><strong id="previewDept">—</strong></div>
                <div class="calc-row"><span>Duration</span><strong id="previewDuration">—</strong></div>
                <div class="calc-row total"><span>Annual / Program Total Fee</span><span id="previewFee">₹0.00</span></div>
            </div>

            <!-- Collapsible Optional Section (jQuery show/hide) -->
            <div style="margin-top:16px;">
                <button type="button" class="section-toggle-btn" id="toggleGuardianBtn">
                    + Add Optional Guardian &amp; Location Details
                </button>
                <div class="collapsible-section" id="guardianSection" style="display:none;">
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label for="city">City</label>
                            <input type="text" id="city" name="city" class="form-control" placeholder="e.g., Bengaluru">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="state">State</label>
                            <input type="text" id="state" name="state" class="form-control" placeholder="e.g., Karnataka">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="pincode">Pincode</label>
                            <input type="text" id="pincode" name="pincode" class="form-control" maxlength="10" placeholder="e.g., 560001">
                            <div class="field-error"></div>
                        </div>
                    </div>
                    <div class="form-grid" style="margin-top:12px;">
                        <div class="form-group">
                            <label for="guardian_name">Guardian / Parent Name</label>
                            <input type="text" id="guardian_name" name="guardian_name" class="form-control" placeholder="Full name">
                            <div class="field-error"></div>
                        </div>
                        <div class="form-group">
                            <label for="guardian_phone">Guardian Mobile Number</label>
                            <input type="tel" id="guardian_phone" name="guardian_phone" class="form-control" maxlength="10" placeholder="10-digit phone number">
                            <div class="field-error"></div>
                        </div>
                    </div>
                </div>
            </div>

            <h3 style="margin:20px 0 12px; font-size:0.96rem; color:var(--primary);">3. Portal Login Credentials</h3>
            <p class="muted" style="margin:-6px 0 12px;">Create a password so you can sign in anytime using your auto-generated <code>1JT24...</code> USN or Email ID.</p>
            <div class="form-grid">
                <div class="form-group">
                    <label for="adm_password">Create Portal Password <span class="req">*</span></label>
                    <input type="password" id="adm_password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
                    <div class="field-error"></div>
                </div>
                <div class="form-group">
                    <label for="adm_confirm_password">Confirm Password <span class="req">*</span></label>
                    <input type="password" id="adm_confirm_password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
                    <div class="field-error"></div>
                </div>
            </div>

            <div class="btn-row" style="margin-top:22px;">
                <button type="submit" class="btn btn-primary" id="admissionSubmitBtn">Submit Admission Application</button>
                <button type="reset" class="btn btn-secondary" id="admissionResetBtn">Reset Form</button>
            </div>
        </form>
    </div>
</div>

<!-- Existing Admissions List -->
<div class="card">
    <div class="card-header">
        <div>
            <h3>Submitted Admission Applications</h3>
            <p class="muted">Records retrieved from MySQL (`admissions` joined with `students` &amp; `courses`)</p>
        </div>
        <span class="muted"><?= count($admissions) ?> total record(s)</span>
    </div>
    <div class="card-body">
        <div class="table-wrap">
            <table class="data-table" id="admissionsTable">
                <thead>
                    <tr>
                        <th>App. Ref No.</th>
                        <th>USN</th>
                        <th>Student Name</th>
                        <th>Course</th>
                        <th>Score</th>
                        <th>Mode</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admissions as $a): ?>
                        <tr>
                            <td><strong><?= e($a['application_ref']) ?></strong></td>
                            <td><?= e($a['register_no']) ?></td>
                            <td><?= e($a['full_name']) ?></td>
                            <td><?= e($a['course_code']) ?></td>
                            <td><?= e($a['score_value']) ?><?= $a['score_type'] === 'CGPA' ? ' CGPA' : '%' ?></td>
                            <td><?= e($a['preferred_mode']) ?></td>
                            <td><span class="badge <?= status_badge_class($a['application_status']) ?>"><?= e($a['application_status']) ?></span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-secondary" data-view-admission="<?= (int)$a['admission_id'] ?>">Summary</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script>
$(function () {
    // jQuery show/hide optional section
    $('#toggleGuardianBtn').on('click', function () {
        const $sec = $('#guardianSection');
        $sec.slideToggle(200);
        const expanded = $sec.is(':visible');
        $(this).text(expanded ? '− Hide Optional Guardian & Location Details' : '+ Add Optional Guardian & Location Details');
    });

    // Dynamic score hint when switching Percentage / CGPA
    $('#score_type').on('change', function () {
        const type = $(this).val();
        if (type === 'CGPA') {
            $('#scoreHint').text('Enter CGPA on a 10-point scale (0 to 10).');
            $('#score_value').attr('placeholder', 'e.g., 8.65');
        } else {
            $('#scoreHint').text('Enter percentage between 0 and 100.');
            $('#score_value').attr('placeholder', 'e.g., 88.50');
        }
    });

    // Dynamic course fee preview
    $('#course_id').on('change', function () {
        const $opt = $(this).find('option:selected');
        const fee = $opt.data('fee');
        if (fee) {
            $('#previewDept').text($opt.data('dept'));
            $('#previewDuration').text($opt.data('duration') + ' Years');
            $('#previewFee').text(Portal.formatCurrency(fee));
            $('#coursePreviewBox').slideDown(160);
        } else {
            $('#coursePreviewBox').slideUp(140);
        }
    });

    // Reset handler
    $('#admissionResetBtn').on('click', function () {
        Portal.clearFormErrors($('#admissionForm'));
        $('#coursePreviewBox').slideUp(120);
        $('#admissionAlert').empty();
    });

    // Client-side validation + AJAX submission
    $('#admissionForm').on('submit', function (ev) {
        ev.preventDefault();
        const $form = $(this);
        Portal.clearFormErrors($form);
        $('#admissionAlert').empty();

        let valid = true;

        const name = $.trim($('#full_name').val());
        valid = Portal.setFieldState($('#full_name'), name.length < 3 ? 'Student name must be at least 3 characters.' : '') && valid;

        const dob = $('#dob').val();
        let dobErr = '';
        if (!dob) {
            dobErr = 'Date of birth is required.';
        } else {
            const birthYear = new Date(dob).getFullYear();
            const age = new Date().getFullYear() - birthYear;
            if (age < 15 || age > 75) dobErr = 'Age must be between 15 and 75 years.';
        }
        valid = Portal.setFieldState($('#dob'), dobErr) && valid;

        valid = Portal.setFieldState($('#gender'), !$('#gender').val() ? 'Please select gender.' : '') && valid;

        const email = $.trim($('#email').val());
        valid = Portal.setFieldState($('#email'), !Portal.isValidEmail(email) ? 'Enter a valid email address.' : '') && valid;

        const mobile = $.trim($('#mobile').val());
        valid = Portal.setFieldState($('#mobile'), !Portal.isValidMobile(mobile) ? 'Enter a valid 10-digit mobile number.' : '') && valid;

        const addr = $.trim($('#address').val());
        valid = Portal.setFieldState($('#address'), addr.length < 10 ? 'Please enter full address (min. 10 characters).' : '') && valid;

        valid = Portal.setFieldState($('#qualifying_exam'), !$('#qualifying_exam').val() ? 'Select qualifying examination.' : '') && valid;

        const sType = $('#score_type').val();
        const sVal = parseFloat($('#score_value').val());
        let scoreErr = '';
        if (isNaN(sVal)) {
            scoreErr = 'Enter a valid numeric score.';
        } else if (sType === 'Percentage' && (sVal < 0 || sVal > 100)) {
            scoreErr = 'Percentage must be between 0 and 100.';
        } else if (sType === 'CGPA' && (sVal < 0 || sVal > 10)) {
            scoreErr = 'CGPA must be between 0 and 10.';
        }
        valid = Portal.setFieldState($('#score_value'), scoreErr) && valid;

        valid = Portal.setFieldState($('#course_id'), !$('#course_id').val() ? 'Select a course.' : '') && valid;
        valid = Portal.setFieldState($('#preferred_mode'), !$('#preferred_mode').val() ? 'Select preferred mode of study.' : '') && valid;

        const gPhone = $.trim($('#guardian_phone').val());
        if (gPhone && !Portal.isValidMobile(gPhone)) {
            valid = Portal.setFieldState($('#guardian_phone'), 'Enter a valid 10-digit guardian phone.') && valid;
        }

        const pwd = $('#adm_password').val();
        const cpwd = $('#adm_confirm_password').val();
        valid = Portal.setFieldState($('#adm_password'), pwd.length < 6 ? 'Password must be at least 6 characters.' : '') && valid;
        valid = Portal.setFieldState($('#adm_confirm_password'), pwd !== cpwd ? 'Passwords do not match.' : '') && valid;

        if (!valid) {
            Portal.showAlert($('#admissionAlert'), 'Please correct the highlighted fields before submitting.', 'danger');
            return;
        }

        const $btn = $('#admissionSubmitBtn').prop('disabled', true).text('Submitting...');

        $.ajax({
            url: 'api/admission_api.php?action=create',
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (res) {
            if (res.success && res.data && res.data.admission) {
                const adm = res.data.admission;
                Portal.toast(res.message, 'success');
                Portal.showAlert($('#admissionAlert'), res.message + ' Active student switched to ' + adm.full_name + ' (' + adm.register_no + ').', 'success');

                // Render formatted printable admission summary
                const sheetHtml = Portal.renderAdmissionSheet(adm) +
                    '<div class="btn-row no-print" style="margin-top:12px;">' +
                    '<button type="button" class="btn btn-primary" onclick="window.print()">Print Summary</button>' +
                    '<a href="fees.php" class="btn btn-success">Proceed to Fee Payment &rarr;</a>' +
                    '<a href="index.php" class="btn btn-secondary">Go to Dashboard</a>' +
                    '</div>';
                $('#admissionSummaryBox').html(sheetHtml).slideDown(220);

                // Prepend new row to admissions table
                const scoreText = adm.score_value + (adm.score_type === 'CGPA' ? ' CGPA' : '%');
                const newRow = `<tr>
                    <td><strong>${Portal.escapeHtml(adm.application_ref)}</strong></td>
                    <td>${Portal.escapeHtml(adm.register_no)}</td>
                    <td>${Portal.escapeHtml(adm.full_name)}</td>
                    <td>${Portal.escapeHtml(adm.course_code)}</td>
                    <td>${Portal.escapeHtml(scoreText)}</td>
                    <td>${Portal.escapeHtml(adm.preferred_mode)}</td>
                    <td><span class="badge badge-info">${Portal.escapeHtml(adm.application_status)}</span></td>
                    <td><button type="button" class="btn btn-sm btn-secondary" data-view-admission="${adm.admission_id}">Summary</button></td>
                </tr>`;
                $('#admissionsTable tbody').prepend(newRow);

                $form[0].reset();
                Portal.clearFormErrors($form);
                $('#coursePreviewBox').hide();
                $('html, body').animate({ scrollTop: $('#admissionSummaryBox').offset().top - 90 }, 300);
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON || {};
            if (res.data && res.data.errors) {
                $.each(res.data.errors, function (field, msg) {
                    Portal.setFieldState($('[name="' + field + '"]'), msg);
                });
            }
            Portal.showAlert($('#admissionAlert'), res.message || 'Submission failed. Please try again.', 'danger');
            Portal.toast(res.message || 'Admission submission failed.', 'error');
        }).always(function () {
            $btn.prop('disabled', false).text('Submit Admission Application');
        });
    });
});
</script>
