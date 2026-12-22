<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();

$pdo = getDB();
$allStudents = get_all_students($pdo);
$activeStudentId = get_active_student_id($pdo);
$activeStudent = $activeStudentId ? get_student_details($pdo, $activeStudentId) : null;

$scope = ($_GET['scope'] ?? 'mine') === 'all' ? 'all' : 'mine';

if ($scope === 'all' || !$activeStudentId) {
    $admissions = $pdo->query(
        'SELECT a.*, s.register_no, s.full_name, s.email, c.course_code, c.course_name
         FROM admissions a
         INNER JOIN students s ON s.student_id = a.student_id
         INNER JOIN courses c ON c.course_id = a.course_id
         ORDER BY a.admission_id DESC'
    )->fetchAll();

    $payments = $pdo->query(
        'SELECT fp.*, s.register_no, s.full_name, c.course_code
         FROM fee_payments fp
         INNER JOIN students s ON s.student_id = fp.student_id
         INNER JOIN courses c ON c.course_id = s.course_id
         ORDER BY fp.payment_id DESC'
    )->fetchAll();

    $leaves = $pdo->query(
        'SELECT l.*, s.full_name, c.course_code
         FROM leave_applications l
         INNER JOIN students s ON s.student_id = l.student_id
         INNER JOIN courses c ON c.course_id = s.course_id
         ORDER BY l.leave_id DESC'
    )->fetchAll();
} else {
    $aStmt = $pdo->prepare(
        'SELECT a.*, s.register_no, s.full_name, s.email, c.course_code, c.course_name
         FROM admissions a
         INNER JOIN students s ON s.student_id = a.student_id
         INNER JOIN courses c ON c.course_id = a.course_id
         WHERE a.student_id = :sid
         ORDER BY a.admission_id DESC'
    );
    $aStmt->execute([':sid' => $activeStudentId]);
    $admissions = $aStmt->fetchAll();

    $pStmt = $pdo->prepare(
        'SELECT fp.*, s.register_no, s.full_name, c.course_code
         FROM fee_payments fp
         INNER JOIN students s ON s.student_id = fp.student_id
         INNER JOIN courses c ON c.course_id = s.course_id
         WHERE fp.student_id = :sid
         ORDER BY fp.payment_id DESC'
    );
    $pStmt->execute([':sid' => $activeStudentId]);
    $payments = $pStmt->fetchAll();

    $lStmt = $pdo->prepare(
        'SELECT l.*, s.full_name, c.course_code
         FROM leave_applications l
         INNER JOIN students s ON s.student_id = l.student_id
         INNER JOIN courses c ON c.course_id = s.course_id
         WHERE l.student_id = :sid
         ORDER BY l.leave_id DESC'
    );
    $lStmt->execute([':sid' => $activeStudentId]);
    $leaves = $lStmt->fetchAll();
}

$pageTitle = 'Application & Request Status';
$activeNav = 'status';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card" data-tabs-group="statusTabs">
    <div class="card-header">
        <div>
            <h2>Consolidated Status Tracker</h2>
            <p class="muted">
                Viewing <?= $scope === 'all' ? 'all students across the college database' : 'records for ' . e($activeStudent['full_name'] ?? 'active student') ?>
            </p>
        </div>
        <div class="btn-row">
            <a href="status.php?scope=mine" class="btn btn-sm <?= $scope === 'mine' ? 'btn-primary' : 'btn-secondary' ?>">My Records</a>
            <a href="status.php?scope=all" class="btn btn-sm <?= $scope === 'all' ? 'btn-primary' : 'btn-secondary' ?>">All Students</a>
        </div>
    </div>

    <div class="card-body">
        <div class="table-toolbar">
            <div class="tabs-bar" style="margin-bottom:0; border-bottom:none;">
                <button type="button" class="tab-btn active" data-tab-target="#stTabAdm">Admissions (<?= count($admissions) ?>)</button>
                <button type="button" class="tab-btn" data-tab-target="#stTabFee">Fee Payments (<?= count($payments) ?>)</button>
                <button type="button" class="tab-btn" data-tab-target="#stTabLeave">Leave Requests (<?= count($leaves) ?>)</button>
            </div>
            <input type="search" id="statusSearchInput" class="form-control search-input" placeholder="Search ref no., name, course, status...">
        </div>

        <!-- Admissions Tab -->
        <div id="stTabAdm" class="tab-pane active">
            <div class="table-wrap">
                <table class="data-table searchable-table">
                    <thead>
                        <tr>
                            <th>App. Ref No.</th>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Score</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($admissions)): ?>
                            <tr><td colspan="7" class="empty-state">No admission records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($admissions as $a): ?>
                                <tr data-adm-row="<?= (int)$a['admission_id'] ?>">
                                    <td><strong><?= e($a['application_ref']) ?></strong></td>
                                    <td><?= e($a['full_name']) ?><br><small class="muted"><?= e($a['register_no']) ?></small></td>
                                    <td><?= e($a['course_code']) ?></td>
                                    <td><?= e($a['score_value']) ?><?= $a['score_type'] === 'CGPA' ? ' CGPA' : '%' ?></td>
                                    <td><?= format_date($a['submitted_at']) ?></td>
                                    <td class="adm-status-cell"><span class="badge <?= status_badge_class($a['application_status']) ?>"><?= e($a['application_status']) ?></span></td>
                                    <td>
                                        <div class="btn-row" style="gap:5px;">
                                            <button type="button" class="btn btn-sm btn-secondary" data-view-admission="<?= (int)$a['admission_id'] ?>">View Summary</button>
                                            <select class="form-control" style="width:auto; padding:4px 8px; font-size:0.78rem;" data-change-adm-status="<?= (int)$a['admission_id'] ?>" title="Staff Review Status Update">
                                                <?php foreach (['Submitted','Under Review','Approved','Rejected'] as $stOpt): ?>
                                                    <option value="<?= e($stOpt) ?>" <?= $a['application_status'] === $stOpt ? 'selected' : '' ?>><?= e($stOpt) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="button" class="btn btn-sm btn-secondary" style="color:var(--danger);" data-delete-adm="<?= (int)$a['admission_id'] ?>" data-adm-ref="<?= e($a['application_ref']) ?>">Delete</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Fee Payments Tab -->
        <div id="stTabFee" class="tab-pane">
            <div class="table-wrap">
                <table class="data-table searchable-table">
                    <thead>
                        <tr>
                            <th>Receipt No.</th>
                            <th>Student</th>
                            <th>Method</th>
                            <th>Transaction Ref</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="8" class="empty-state">No fee payment records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($payments as $p): ?>
                                <tr data-pay-row="<?= (int)$p['payment_id'] ?>">
                                    <td><strong><?= e($p['receipt_no']) ?></strong></td>
                                    <td><?= e($p['full_name']) ?><br><small class="muted"><?= e($p['register_no']) ?></small></td>
                                    <td><?= e($p['payment_method']) ?></td>
                                    <td><code><?= e($p['transaction_ref']) ?></code></td>
                                    <td><strong style="color:var(--success);"><?= format_currency($p['amount_paid']) ?></strong></td>
                                    <td><?= format_date($p['payment_date']) ?></td>
                                    <td><span class="badge <?= status_badge_class($p['payment_status']) ?>"><?= e($p['payment_status']) ?></span></td>
                                    <td>
                                        <div class="btn-row" style="gap:5px;">
                                            <button type="button" class="btn btn-sm btn-secondary" data-view-receipt="<?= (int)$p['payment_id'] ?>">Receipt</button>
                                            <button type="button" class="btn btn-sm btn-secondary" style="color:var(--danger);" data-delete-pay="<?= (int)$p['payment_id'] ?>" data-pay-ref="<?= e($p['receipt_no']) ?>">Delete</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Leave Requests Tab -->
        <div id="stTabLeave" class="tab-pane">
            <div class="table-wrap">
                <table class="data-table searchable-table">
                    <thead>
                        <tr>
                            <th>Leave Ref</th>
                            <th>Student</th>
                            <th>Leave Type</th>
                            <th>Dates</th>
                            <th>Days</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($leaves)): ?>
                            <tr><td colspan="7" class="empty-state">No leave application records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($leaves as $lv): ?>
                                <tr data-st-leave-row="<?= (int)$lv['leave_id'] ?>">
                                    <td><strong><?= e($lv['leave_ref']) ?></strong></td>
                                    <td><?= e($lv['full_name']) ?><br><small class="muted"><?= e($lv['register_no']) ?></small></td>
                                    <td><?= e($lv['leave_type']) ?></td>
                                    <td><?= format_date($lv['start_date'], 'd M') ?> – <?= format_date($lv['end_date'], 'd M Y') ?></td>
                                    <td><?= (int)$lv['total_days'] ?></td>
                                    <td class="st-leave-status-cell"><span class="badge <?= status_badge_class($lv['status']) ?>"><?= e($lv['status']) ?></span></td>
                                    <td>
                                        <div class="btn-row" style="gap:5px;">
                                            <button type="button" class="btn btn-sm btn-secondary" data-view-leave="<?= (int)$lv['leave_id'] ?>">View Details</button>
                                            <select class="form-control" style="width:auto; padding:4px 8px; font-size:0.78rem;" data-change-leave-status="<?= (int)$lv['leave_id'] ?>" title="Staff Review Status Update">
                                                <?php foreach (['Pending','Approved','Rejected'] as $lOpt): ?>
                                                    <option value="<?= e($lOpt) ?>" <?= $lv['status'] === $lOpt ? 'selected' : '' ?>><?= e($lOpt) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="button" class="btn btn-sm btn-secondary" style="color:var(--danger);" data-st-delete-leave="<?= (int)$lv['leave_id'] ?>" data-leave-ref="<?= e($lv['leave_ref']) ?>">Delete</button>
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
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script>
$(function () {
    // Live search filter across visible tables
    $('#statusSearchInput').on('input', function () {
        const q = $(this).val().toLowerCase().trim();
        $('.searchable-table tbody tr').each(function () {
            const text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(q) !== -1);
        });
    });

    // Update admission status (UPDATE)
    $(document).on('change', '[data-change-adm-status]', function () {
        const $sel = $(this);
        const id = $sel.data('change-adm-status');
        const newStatus = $sel.val();
        $.post('api/admission_api.php', {
            action: 'update_status',
            admission_id: id,
            application_status: newStatus
        }).done(function (res) {
            if (res.success) {
                Portal.toast(res.message, 'success');
                $('tr[data-adm-row="' + id + '"] .adm-status-cell').html(
                    '<span class="badge ' + Portal.badgeClass(newStatus) + '">' + Portal.escapeHtml(newStatus) + '</span>'
                );
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON || {};
            Portal.toast(res.message || 'Status update failed.', 'error');
        });
    });

    // Delete admission (DELETE)
    $(document).on('click', '[data-delete-adm]', function () {
        const id = $(this).data('delete-adm');
        const ref = $(this).data('adm-ref');
        Portal.confirmAction('Delete Admission Record', 'Delete ' + ref + ' and all associated student records?', 'Delete').then(function (ok) {
            if (!ok) return;
            $.post('api/admission_api.php', { action: 'delete', admission_id: id }).done(function (res) {
                if (res.success) {
                    Portal.toast(res.message, 'success');
                    $('tr[data-adm-row="' + id + '"]').fadeOut(200, function () { $(this).remove(); });
                }
            }).fail(function (xhr) {
                const res = xhr.responseJSON || {};
                Portal.toast(res.message || 'Delete failed.', 'error');
            });
        });
    });

    // Delete payment (DELETE)
    $(document).on('click', '[data-delete-pay]', function () {
        const id = $(this).data('delete-pay');
        const ref = $(this).data('pay-ref');
        Portal.confirmAction('Delete Payment Record', 'Remove simulated payment receipt ' + ref + '? Pending fee will update accordingly.', 'Delete').then(function (ok) {
            if (!ok) return;
            $.post('api/fee_api.php', { action: 'delete', payment_id: id }).done(function (res) {
                if (res.success) {
                    Portal.toast(res.message, 'success');
                    $('tr[data-pay-row="' + id + '"]').fadeOut(200, function () { $(this).remove(); });
                }
            }).fail(function (xhr) {
                const res = xhr.responseJSON || {};
                Portal.toast(res.message || 'Delete failed.', 'error');
            });
        });
    });

    // Update leave status (UPDATE)
    $(document).on('change', '[data-change-leave-status]', function () {
        const $sel = $(this);
        const id = $sel.data('change-leave-status');
        const newStatus = $sel.val();
        $.post('api/leave_api.php', {
            action: 'update_status',
            leave_id: id,
            status: newStatus
        }).done(function (res) {
            if (res.success) {
                Portal.toast(res.message, 'success');
                $('tr[data-st-leave-row="' + id + '"] .st-leave-status-cell').html(
                    '<span class="badge ' + Portal.badgeClass(newStatus) + '">' + Portal.escapeHtml(newStatus) + '</span>'
                );
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON || {};
            Portal.toast(res.message || 'Leave status update failed.', 'error');
        });
    });

    // Delete leave (DELETE)
    $(document).on('click', '[data-st-delete-leave]', function () {
        const id = $(this).data('st-delete-leave');
        const ref = $(this).data('leave-ref');
        Portal.confirmAction('Delete Leave Request', 'Permanently delete leave application ' + ref + '?', 'Delete').then(function (ok) {
            if (!ok) return;
            $.post('api/leave_api.php', { action: 'delete', leave_id: id }).done(function (res) {
                if (res.success) {
                    Portal.toast(res.message, 'success');
                    $('tr[data-st-leave-row="' + id + '"]').fadeOut(200, function () { $(this).remove(); });
                }
            }).fail(function (xhr) {
                const res = xhr.responseJSON || {};
                Portal.toast(res.message || 'Delete failed.', 'error');
            });
        });
    });
});
</script>
