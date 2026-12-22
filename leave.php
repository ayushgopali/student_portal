<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();

$pdo = getDB();
$allStudents = get_all_students($pdo);
$activeStudentId = get_active_student_id($pdo);
$activeStudent = $activeStudentId ? get_student_details($pdo, $activeStudentId) : null;

$leaves = [];
if ($activeStudentId) {
    $stmt = $pdo->prepare(
        'SELECT * FROM leave_applications WHERE student_id = :sid ORDER BY leave_id DESC'
    );
    $stmt->execute([':sid' => $activeStudentId]);
    $leaves = $stmt->fetchAll();
}

$pageTitle = 'Leave Application';
$activeNav = 'leave';
require_once __DIR__ . '/includes/header.php';
?>

<div class="grid-sidebar-layout">
    <!-- Leave Application Form -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2>Submit Leave Application</h2>
                <p class="muted">Apply for academic, medical, or personal leave and generate a tracking reference number.</p>
            </div>
        </div>
        <div class="card-body">
            <div id="leaveAlert"></div>
            <div id="leaveSuccessCard" style="display:none; margin-bottom:18px;"></div>

            <form id="leaveForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="register_no">USN (Register Number) <span class="req">*</span></label>
                        <input type="text" id="register_no" name="register_no" class="form-control"
                               value="<?= e($activeStudent['register_no'] ?? '') ?>" placeholder="e.g., 1JT24CS001" required>
                        <div class="field-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="leave_type">Leave Type <span class="req">*</span></label>
                        <select id="leave_type" name="leave_type" class="form-control" required>
                            <option value="">— Select Leave Type —</option>
                            <option value="Medical Leave">Medical Leave</option>
                            <option value="Casual Leave">Casual Leave</option>
                            <option value="Academic / Event Leave">Academic / Event Leave</option>
                            <option value="Emergency Leave">Emergency Leave</option>
                            <option value="Duty Leave">Duty Leave</option>
                        </select>
                        <div class="field-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="start_date">Start Date <span class="req">*</span></label>
                        <input type="date" id="start_date" name="start_date" class="form-control" required>
                        <div class="field-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="end_date">End Date <span class="req">*</span></label>
                        <input type="date" id="end_date" name="end_date" class="form-control" required>
                        <div class="field-error"></div>
                    </div>
                </div>

                <!-- Dynamic Duration Display -->
                <div id="leaveDurationBox" class="calc-box" style="display:none; margin:8px 0 14px;">
                    <div class="calc-row total" style="border-top:none; margin-top:0; padding-top:0;">
                        <span>Total Leave Duration</span>
                        <span id="leaveDaysLabel">0 day(s)</span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reason">Reason for Leave <span class="req">*</span></label>
                    <textarea id="reason" name="reason" class="form-control" placeholder="Provide a clear reason for your leave request (minimum 10 characters)." required></textarea>
                    <div class="field-error"></div>
                </div>

                <!-- Collapsible supporting note -->
                <div style="margin-top:10px;">
                    <button type="button" class="section-toggle-btn" id="toggleSupportNoteBtn">+ Add Supporting Reference / Note (Optional)</button>
                    <div class="collapsible-section" id="supportNoteSection" style="display:none;">
                        <div class="form-group">
                            <label for="supporting_note">Supporting Document Reference or Note</label>
                            <input type="text" id="supporting_note" name="supporting_note" class="form-control"
                                   placeholder="e.g., Medical certificate ref #, Event registration ID">
                            <div class="field-error"></div>
                        </div>
                    </div>
                </div>

                <div class="btn-row" style="margin-top:20px;">
                    <button type="submit" class="btn btn-primary" id="leaveSubmitBtn">Submit Leave Request</button>
                    <button type="reset" class="btn btn-secondary" id="leaveResetBtn">Reset</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Info Card -->
    <div>
        <div class="card">
            <div class="card-header"><h3>Leave Guidelines</h3></div>
            <div class="card-body">
                <ul style="margin:0; padding-left:18px; color:var(--text-secondary); display:grid; gap:8px; font-size:0.86rem;">
                    <li>End date must be equal to or later than the start date.</li>
                    <li>Each request receives a unique tracking number (<code>LVE-YYYY-XXXX</code>).</li>
                    <li>Requests start in <strong>Pending</strong> status and can be edited or cancelled before approval.</li>
                    <li>Use the Staff Review controls in the table below to test <strong>Approved</strong> / <strong>Rejected</strong> status transitions.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Leave Applications Table -->
<div class="card">
    <div class="card-header">
        <div>
            <h3>Leave Requests History</h3>
            <p class="muted">Retrieved from MySQL for <?= e($activeStudent['full_name'] ?? 'active student') ?></p>
        </div>
        <span class="muted"><?= count($leaves) ?> request(s)</span>
    </div>
    <div class="card-body">
        <div class="table-wrap">
            <table class="data-table" id="leavesTable">
                <thead>
                    <tr>
                        <th>Leave Ref</th>
                        <th>Leave Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Days</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($leaves)): ?>
                        <tr class="empty-row"><td colspan="7" class="empty-state">No leave applications submitted yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($leaves as $lv): ?>
                            <tr data-leave-row="<?= (int)$lv['leave_id'] ?>">
                                <td><strong><?= e($lv['leave_ref']) ?></strong></td>
                                <td><?= e($lv['leave_type']) ?></td>
                                <td><?= format_date($lv['start_date']) ?></td>
                                <td><?= format_date($lv['end_date']) ?></td>
                                <td><?= (int)$lv['total_days'] ?></td>
                                <td class="status-cell"><span class="badge <?= status_badge_class($lv['status']) ?>"><?= e($lv['status']) ?></span></td>
                                <td>
                                    <div class="btn-row" style="gap:5px;">
                                        <button type="button" class="btn btn-sm btn-secondary" data-view-leave="<?= (int)$lv['leave_id'] ?>">Details</button>
                                        <?php if ($lv['status'] === 'Pending'): ?>
                                            <button type="button" class="btn btn-sm btn-soft" data-edit-leave="<?= (int)$lv['leave_id'] ?>">Edit</button>
                                            <button type="button" class="btn btn-sm btn-success" data-leave-status="Approved" data-leave-id="<?= (int)$lv['leave_id'] ?>" title="Staff Demo: Approve">Approve</button>
                                            <button type="button" class="btn btn-sm btn-danger" data-leave-status="Rejected" data-leave-id="<?= (int)$lv['leave_id'] ?>" title="Staff Demo: Reject">Reject</button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-secondary" style="color:var(--danger);" data-delete-leave="<?= (int)$lv['leave_id'] ?>" data-leave-ref="<?= e($lv['leave_ref']) ?>">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script>
$(function () {
    $('#toggleSupportNoteBtn').on('click', function () {
        const $sec = $('#supportNoteSection');
        $sec.slideToggle(180);
        $(this).text($sec.is(':visible') ? '− Hide Supporting Reference / Note' : '+ Add Supporting Reference / Note (Optional)');
    });

    function calcLeaveDays() {
        const s = $('#start_date').val();
        const e = $('#end_date').val();
        if (!s || !e) {
            $('#leaveDurationBox').slideUp(120);
            return;
        }
        const sDate = new Date(s + 'T00:00:00');
        const eDate = new Date(e + 'T00:00:00');
        if (eDate < sDate) {
            Portal.setFieldState($('#end_date'), 'End date cannot be earlier than start date.');
            $('#leaveDurationBox').slideUp(120);
            return;
        }
        Portal.setFieldState($('#end_date'), '');
        const days = Math.round((eDate - sDate) / 86400000) + 1;
        $('#leaveDaysLabel').text(days + ' day' + (days === 1 ? '' : 's'));
        $('#leaveDurationBox').slideDown(140);
    }

    $('#start_date, #end_date').on('change', function () {
        if ($('#start_date').val()) {
            $('#end_date').attr('min', $('#start_date').val());
        }
        calcLeaveDays();
    });

    $('#leaveResetBtn').on('click', function () {
        Portal.clearFormErrors($('#leaveForm'));
        $('#leaveDurationBox').hide();
        $('#leaveAlert').empty();
    });

    // Submit Leave Request via AJAX
    $('#leaveForm').on('submit', function (ev) {
        ev.preventDefault();
        const $form = $(this);
        Portal.clearFormErrors($form);
        $('#leaveAlert').empty();

        let valid = true;
        valid = Portal.setFieldState($('#register_no'), $.trim($('#register_no').val()) === '' ? 'Register number is required.' : '') && valid;
        valid = Portal.setFieldState($('#leave_type'), !$('#leave_type').val() ? 'Select a leave type.' : '') && valid;

        const s = $('#start_date').val();
        const e = $('#end_date').val();
        valid = Portal.setFieldState($('#start_date'), !s ? 'Select a start date.' : '') && valid;
        if (!e) {
            valid = Portal.setFieldState($('#end_date'), 'Select an end date.') && valid;
        } else if (s && new Date(e) < new Date(s)) {
            valid = Portal.setFieldState($('#end_date'), 'End date cannot be earlier than start date.') && valid;
        } else {
            valid = Portal.setFieldState($('#end_date'), '') && valid;
        }

        const reason = $.trim($('#reason').val());
        valid = Portal.setFieldState($('#reason'), reason.length < 10 ? 'Enter a reason (at least 10 characters).' : '') && valid;

        if (!valid) return;

        const $btn = $('#leaveSubmitBtn').prop('disabled', true).text('Submitting...');
        $.ajax({
            url: 'api/leave_api.php?action=create',
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (res) {
            if (res.success && res.data && res.data.leave) {
                const lv = res.data.leave;
                Portal.toast(res.message, 'success');
                Portal.showAlert($('#leaveAlert'), res.message, 'success');
                $('#leaveSuccessCard').html(Portal.renderLeaveSheet(lv)).slideDown(200);

                $('#leavesTable tbody .empty-row').remove();
                const rowHtml = buildLeaveRow(lv);
                $('#leavesTable tbody').prepend(rowHtml);

                const regKeep = $('#register_no').val();
                $form[0].reset();
                $('#register_no').val(regKeep);
                $('#leaveDurationBox').hide();
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON || {};
            if (res.data && res.data.errors) {
                $.each(res.data.errors, function (field, msg) {
                    Portal.setFieldState($('[name="' + field + '"]'), msg);
                });
            }
            Portal.showAlert($('#leaveAlert'), res.message || 'Could not submit leave request.', 'danger');
            Portal.toast(res.message || 'Leave submission failed.', 'error');
        }).always(function () {
            $btn.prop('disabled', false).text('Submit Leave Request');
        });
    });

    function buildLeaveRow(lv) {
        const pendingBtns = lv.status === 'Pending'
            ? `<button type="button" class="btn btn-sm btn-soft" data-edit-leave="${lv.leave_id}">Edit</button>
               <button type="button" class="btn btn-sm btn-success" data-leave-status="Approved" data-leave-id="${lv.leave_id}">Approve</button>
               <button type="button" class="btn btn-sm btn-danger" data-leave-status="Rejected" data-leave-id="${lv.leave_id}">Reject</button>`
            : '';
        return `<tr data-leave-row="${lv.leave_id}">
            <td><strong>${Portal.escapeHtml(lv.leave_ref)}</strong></td>
            <td>${Portal.escapeHtml(lv.leave_type)}</td>
            <td>${Portal.escapeHtml(lv.start_date)}</td>
            <td>${Portal.escapeHtml(lv.end_date)}</td>
            <td>${Portal.escapeHtml(lv.total_days)}</td>
            <td class="status-cell"><span class="badge ${Portal.badgeClass(lv.status)}">${Portal.escapeHtml(lv.status)}</span></td>
            <td>
                <div class="btn-row" style="gap:5px;">
                    <button type="button" class="btn btn-sm btn-secondary" data-view-leave="${lv.leave_id}">Details</button>
                    ${pendingBtns}
                    <button type="button" class="btn btn-sm btn-secondary" style="color:var(--danger);" data-delete-leave="${lv.leave_id}" data-leave-ref="${Portal.escapeHtml(lv.leave_ref)}">Delete</button>
                </div>
            </td>
        </tr>`;
    }

    // Staff Demo Approve / Reject status update (UPDATE)
    $(document).on('click', '[data-leave-status]', function () {
        const id = $(this).data('leave-id');
        const status = $(this).data('leave-status');
        $.post('api/leave_api.php', {
            action: 'update_status',
            leave_id: id,
            status: status,
            reviewer_remarks: status === 'Approved' ? 'Approved by Faculty Advisor (Demo Action).' : 'Rejected by Faculty Advisor (Demo Action).'
        }).done(function (res) {
            if (res.success && res.data && res.data.leave) {
                Portal.toast(res.message, 'success');
                $('tr[data-leave-row="' + id + '"]').replaceWith(buildLeaveRow(res.data.leave));
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON || {};
            Portal.toast(res.message || 'Status update failed.', 'error');
        });
    });

    // Edit Pending Leave (UPDATE)
    $(document).on('click', '[data-edit-leave]', function () {
        const id = $(this).data('edit-leave');
        $.getJSON('api/leave_api.php', { action: 'view', id: id }).done(function (res) {
            if (!res.success) return Portal.toast(res.message, 'error');
            const lv = res.data;
            const formHtml = `
                <form id="editLeaveForm">
                    <input type="hidden" name="leave_id" value="${lv.leave_id}">
                    <div class="form-group" style="margin-bottom:12px;">
                        <label>Leave Type</label>
                        <select name="leave_type" class="form-control">
                            ${['Medical Leave','Casual Leave','Academic / Event Leave','Emergency Leave','Duty Leave'].map(t =>
                                `<option value="${t}" ${lv.leave_type === t ? 'selected' : ''}>${t}</option>`
                            ).join('')}
                        </select>
                    </div>
                    <div class="form-grid" style="margin-bottom:12px;">
                        <div class="form-group"><label>Start Date</label><input type="date" name="start_date" class="form-control" value="${Portal.escapeHtml(lv.raw_start_date)}" required></div>
                        <div class="form-group"><label>End Date</label><input type="date" name="end_date" class="form-control" value="${Portal.escapeHtml(lv.raw_end_date)}" required></div>
                    </div>
                    <div class="form-group" style="margin-bottom:12px;">
                        <label>Reason</label>
                        <textarea name="reason" class="form-control" required>${Portal.escapeHtml(lv.reason)}</textarea>
                    </div>
                    <div class="form-group" style="margin-bottom:16px;">
                        <label>Supporting Note</label>
                        <input type="text" name="supporting_note" class="form-control" value="${Portal.escapeHtml(lv.supporting_note || '')}">
                    </div>
                    <div class="btn-row" style="justify-content:flex-end;">
                        <button type="button" class="btn btn-secondary" onclick="Portal.closeModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>`;
            Portal.openModal('Edit Leave Request — ' + lv.leave_ref, formHtml, false);
        });
    });

    $(document).on('submit', '#editLeaveForm', function (ev) {
        ev.preventDefault();
        const data = $(this).serialize() + '&action=update';
        $.post('api/leave_api.php', data).done(function (res) {
            if (res.success && res.data && res.data.leave) {
                Portal.toast(res.message, 'success');
                $('tr[data-leave-row="' + res.data.leave.leave_id + '"]').replaceWith(buildLeaveRow(res.data.leave));
                Portal.closeModal();
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON || {};
            Portal.toast(res.message || 'Update failed.', 'error');
        });
    });

    // Delete Leave (DELETE)
    $(document).on('click', '[data-delete-leave]', function () {
        const id = $(this).data('delete-leave');
        const ref = $(this).data('leave-ref');
        Portal.confirmAction('Delete Leave Request', 'Are you sure you want to permanently delete ' + ref + '?', 'Delete').then(function (ok) {
            if (!ok) return;
            $.post('api/leave_api.php', { action: 'delete', leave_id: id }).done(function (res) {
                if (res.success) {
                    Portal.toast(res.message, 'success');
                    $('tr[data-leave-row="' + id + '"]').fadeOut(200, function () { $(this).remove(); });
                }
            }).fail(function (xhr) {
                const res = xhr.responseJSON || {};
                Portal.toast(res.message || 'Delete failed.', 'error');
            });
        });
    });
});
</script>
