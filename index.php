<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();

$pdo = getDB();
$allStudents = get_all_students($pdo);
$activeStudentId = get_active_student_id($pdo);
$activeStudent = $activeStudentId ? get_student_details($pdo, $activeStudentId) : null;
$feeSummary = $activeStudentId ? get_fee_summary($pdo, $activeStudentId) : null;
$leaveSummary = $activeStudentId ? get_leave_summary($pdo, $activeStudentId) : null;

$recentPayments = [];
$recentLeaves = [];
if ($activeStudentId) {
    $pStmt = $pdo->prepare('SELECT * FROM fee_payments WHERE student_id = :sid ORDER BY payment_id DESC LIMIT 5');
    $pStmt->execute([':sid' => $activeStudentId]);
    $recentPayments = $pStmt->fetchAll();

    $lStmt = $pdo->prepare('SELECT * FROM leave_applications WHERE student_id = :sid ORDER BY leave_id DESC LIMIT 5');
    $lStmt->execute([':sid' => $activeStudentId]);
    $recentLeaves = $lStmt->fetchAll();
}

$pageTitle = 'Home / Dashboard';
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<?php if (!$activeStudent): ?>
    <div class="alert alert-warning">
        No student records found in the database. Please <a href="admission.php">submit a new admission application</a> or run <a href="install.php">database setup</a>.
    </div>
<?php else: ?>
    <!-- Welcome Hero Banner -->
    <section class="hero-banner">
        <div>
            <div class="hero-eyebrow">Student Services Dashboard &middot; <?= e(CURRENT_ACADEMIC_YEAR) ?></div>
            <h2>Welcome back, <?= e($activeStudent['full_name']) ?></h2>
            <p>
                <strong><?= e($activeStudent['register_no']) ?></strong> &middot;
                <?= e($activeStudent['course_name']) ?> (<?= e($activeStudent['mode_of_study']) ?>)
            </p>
        </div>
        <div class="hero-actions">
            <a href="fees.php" class="btn btn-light">Pay Course Fees</a>
            <a href="leave.php" class="btn btn-outline-light">Apply for Leave</a>
        </div>
    </section>

    <!-- Key Summary Metrics -->
    <section class="stats-grid">
        <div class="stat-card accent-indigo">
            <span class="stat-label">Admission Status</span>
            <div class="stat-value" style="font-size:1.25rem; margin-top:4px;">
                <span class="badge <?= status_badge_class($activeStudent['application_status'] ?? 'Submitted') ?>" style="font-size:0.86rem;">
                    <?= e($activeStudent['application_status'] ?? 'Submitted') ?>
                </span>
            </div>
            <span class="stat-meta">Ref: <strong><?= e($activeStudent['application_ref'] ?? 'N/A') ?></strong></span>
        </div>

        <div class="stat-card accent-sky">
            <span class="stat-label">Total Program Fee</span>
            <div class="stat-value"><?= format_currency($feeSummary['total_fee']) ?></div>
            <span class="stat-meta"><?= e($activeStudent['course_code']) ?> &middot; <?= (int)$activeStudent['duration_years'] ?> Year Program</span>
        </div>

        <div class="stat-card accent-emerald">
            <span class="stat-label">Amount Paid</span>
            <div class="stat-value" style="color:var(--success);"><?= format_currency($feeSummary['amount_paid']) ?></div>
            <span class="stat-meta"><?= (int)$feeSummary['percent_paid'] ?>% settled (<?= (int)$feeSummary['payment_count'] ?> payment<?= $feeSummary['payment_count'] === 1 ? '' : 's' ?>)</span>
        </div>

        <div class="stat-card <?= $feeSummary['pending_fee'] > 0 ? 'accent-amber' : 'accent-emerald' ?>">
            <span class="stat-label">Pending Fee</span>
            <div class="stat-value" style="color:<?= $feeSummary['pending_fee'] > 0 ? 'var(--warning)' : 'var(--success)' ?>;">
                <?= format_currency($feeSummary['pending_fee']) ?>
            </div>
            <span class="stat-meta">
                Status: <strong><?= e($feeSummary['fee_status']) ?></strong>
                <?php if ($feeSummary['pending_fee'] > 0): ?>
                    &middot; <a href="fees.php">Pay Now</a>
                <?php endif; ?>
            </span>
        </div>
    </section>

    <!-- Main Two-Column Overview -->
    <div class="grid-sidebar-layout">
        <!-- Left: Fee Progress + Recent Activity Tabs -->
        <div>
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>Fee Payment Progress</h3>
                        <p class="muted">Real-time balance retrieved from MySQL database</p>
                    </div>
                    <span class="badge <?= status_badge_class($feeSummary['fee_status']) ?>"><?= e($feeSummary['fee_status']) ?></span>
                </div>
                <div class="card-body">
                    <div style="display:flex; justify-content:space-between; font-size:0.88rem; font-weight:600;">
                        <span>Paid: <?= format_currency($feeSummary['amount_paid']) ?></span>
                        <span><?= (int)$feeSummary['percent_paid'] ?>%</span>
                    </div>
                    <div class="progress-wrap">
                        <div class="progress-fill" style="width:<?= (int)$feeSummary['percent_paid'] ?>%;"></div>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:0.82rem; color:var(--text-muted);">
                        <span>Pending Balance: <?= format_currency($feeSummary['pending_fee']) ?></span>
                        <span>Total Fee: <?= format_currency($feeSummary['total_fee']) ?></span>
                    </div>
                </div>
            </div>

            <!-- Interactive jQuery Activity Tabs -->
            <div class="card" data-tabs-group="dashActivity">
                <div class="card-header">
                    <h3>Recent Service Records</h3>
                    <a href="status.php" class="btn btn-sm btn-soft">View All Status &rarr;</a>
                </div>
                <div class="card-body">
                    <div class="tabs-bar">
                        <button type="button" class="tab-btn active" data-tab-target="#dashTabPayments">Fee Payments (<?= count($recentPayments) ?>)</button>
                        <button type="button" class="tab-btn" data-tab-target="#dashTabLeaves">Leave Applications (<?= count($recentLeaves) ?>)</button>
                    </div>

                    <div id="dashTabPayments" class="tab-pane active">
                        <?php if (empty($recentPayments)): ?>
                            <div class="empty-state">No fee payments recorded yet. <a href="fees.php">Make a simulated payment</a>.</div>
                        <?php else: ?>
                            <div class="table-wrap">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Receipt</th>
                                            <th>Date</th>
                                            <th>Method</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentPayments as $pm): ?>
                                            <tr>
                                                <td><strong><?= e($pm['receipt_no']) ?></strong></td>
                                                <td><?= format_date($pm['payment_date']) ?></td>
                                                <td><?= e($pm['payment_method']) ?></td>
                                                <td><strong><?= format_currency($pm['amount_paid']) ?></strong></td>
                                                <td><span class="badge <?= status_badge_class($pm['payment_status']) ?>"><?= e($pm['payment_status']) ?></span></td>
                                                <td><button type="button" class="btn btn-sm btn-secondary" data-view-receipt="<?= (int)$pm['payment_id'] ?>">Receipt</button></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div id="dashTabLeaves" class="tab-pane">
                        <?php if (empty($recentLeaves)): ?>
                            <div class="empty-state">No leave applications submitted yet. <a href="leave.php">Submit a leave request</a>.</div>
                        <?php else: ?>
                            <div class="table-wrap">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Ref No.</th>
                                            <th>Type</th>
                                            <th>Dates</th>
                                            <th>Days</th>
                                            <th>Status</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentLeaves as $lv): ?>
                                            <tr>
                                                <td><strong><?= e($lv['leave_ref']) ?></strong></td>
                                                <td><?= e($lv['leave_type']) ?></td>
                                                <td><?= format_date($lv['start_date'], 'd M') ?> – <?= format_date($lv['end_date'], 'd M Y') ?></td>
                                                <td><?= (int)$lv['total_days'] ?></td>
                                                <td><span class="badge <?= status_badge_class($lv['status']) ?>"><?= e($lv['status']) ?></span></td>
                                                <td><button type="button" class="btn btn-sm btn-secondary" data-view-leave="<?= (int)$lv['leave_id'] ?>">View</button></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Student Snapshot + Leave Summary + Quick Links -->
        <div>
            <div class="card">
                <div class="card-header">
                    <h3>Student Snapshot</h3>
                    <a href="profile.php" class="btn btn-sm btn-secondary">Edit Profile</a>
                </div>
                <div class="card-body">
                    <div class="info-list">
                        <div><span>Full Name</span><strong><?= e($activeStudent['full_name']) ?></strong></div>
                        <div><span>USN</span><strong><?= e($activeStudent['register_no']) ?></strong></div>
                        <div><span>Course</span><strong><?= e($activeStudent['course_code']) ?></strong></div>
                        <div><span>Department</span><strong><?= e($activeStudent['department']) ?></strong></div>
                        <div><span>Email ID</span><strong><?= e($activeStudent['email']) ?></strong></div>
                        <div><span>Mobile</span><strong><?= e($activeStudent['mobile']) ?></strong></div>
                        <div><span>Mode of Study</span><strong><?= e($activeStudent['mode_of_study']) ?></strong></div>
                        <div>
                            <span>Academic Score</span>
                            <strong>
                                <?= e($activeStudent['score_value']) ?><?= ($activeStudent['score_type'] ?? 'Percentage') === 'CGPA' ? ' CGPA' : '%' ?>
                            </strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Leave Application Status</h3>
                    <a href="leave.php" class="btn btn-sm btn-soft">Apply</a>
                </div>
                <div class="card-body">
                    <div class="grid-3" style="gap:10px; margin-bottom:14px;">
                        <div style="background:var(--warning-soft); border:1px solid var(--warning-border); border-radius:10px; padding:10px; text-align:center;">
                            <div style="font-size:1.3rem; font-weight:800; color:var(--warning);"><?= (int)$leaveSummary['pending'] ?></div>
                            <div style="font-size:0.74rem; font-weight:700; color:#92400e;">PENDING</div>
                        </div>
                        <div style="background:var(--success-soft); border:1px solid var(--success-border); border-radius:10px; padding:10px; text-align:center;">
                            <div style="font-size:1.3rem; font-weight:800; color:var(--success);"><?= (int)$leaveSummary['approved'] ?></div>
                            <div style="font-size:0.74rem; font-weight:700; color:#065f46;">APPROVED</div>
                        </div>
                        <div style="background:var(--danger-soft); border:1px solid var(--danger-border); border-radius:10px; padding:10px; text-align:center;">
                            <div style="font-size:1.3rem; font-weight:800; color:var(--danger);"><?= (int)$leaveSummary['rejected'] ?></div>
                            <div style="font-size:0.74rem; font-weight:700; color:#991b1b;">REJECTED</div>
                        </div>
                    </div>
                    <?php if ($leaveSummary['latest']): ?>
                        <div style="background:var(--bg-subtle); border:1px solid var(--border); border-radius:8px; padding:12px; font-size:0.84rem;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                                <strong>Latest: <?= e($leaveSummary['latest']['leave_ref']) ?></strong>
                                <span class="badge <?= status_badge_class($leaveSummary['latest']['status']) ?>"><?= e($leaveSummary['latest']['status']) ?></span>
                            </div>
                            <div class="muted">
                                <?= e($leaveSummary['latest']['leave_type']) ?> &middot;
                                <?= format_date($leaveSummary['latest']['start_date'], 'd M') ?> – <?= format_date($leaveSummary['latest']['end_date'], 'd M Y') ?>
                                (<?= (int)$leaveSummary['latest']['total_days'] ?> day<?= $leaveSummary['latest']['total_days'] == 1 ? '' : 's' ?>)
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="muted" style="margin:0;">No leave applications submitted yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Quick Services</h3>
                </div>
                <div class="card-body">
                    <div class="quick-links">
                        <a href="admission.php" class="quick-tile">
                            <strong>New Admission</strong>
                            <span>Register &amp; get ref no.</span>
                        </a>
                        <a href="fees.php" class="quick-tile">
                            <strong>Fee Payment</strong>
                            <span>Pay &amp; download receipt</span>
                        </a>
                        <a href="leave.php" class="quick-tile">
                            <strong>Leave Request</strong>
                            <span>Submit &amp; track status</span>
                        </a>
                        <a href="status.php" class="quick-tile">
                            <strong>All Status</strong>
                            <span>Search all records</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
