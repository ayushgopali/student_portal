<?php
require_once __DIR__ . '/includes/helpers.php';
require_login();

$pdo = getDB();
$allStudents = get_all_students($pdo);
$activeStudentId = get_active_student_id($pdo);
$activeStudent = $activeStudentId ? get_student_details($pdo, $activeStudentId) : null;
$feeSummary = $activeStudentId ? get_fee_summary($pdo, $activeStudentId) : null;

$payments = [];
if ($activeStudentId) {
    $stmt = $pdo->prepare('SELECT * FROM fee_payments WHERE student_id = :sid ORDER BY payment_id DESC');
    $stmt->execute([':sid' => $activeStudentId]);
    $payments = $stmt->fetchAll();
}

$pageTitle = 'Fee Payment';
$activeNav = 'fees';
require_once __DIR__ . '/includes/header.php';
?>

<?php if (!$activeStudent): ?>
    <div class="alert alert-warning">Please <a href="admission.php">register a student</a> first to view and pay course fees.</div>
<?php else: ?>
    <!-- Fee Summary Cards -->
    <section class="stats-grid" id="feeStatsGrid">
        <div class="stat-card accent-indigo">
            <span class="stat-label">Course Program</span>
            <div class="stat-value" style="font-size:1.1rem;"><?= e($activeStudent['course_code']) ?></div>
            <span class="stat-meta"><?= e($activeStudent['course_name']) ?></span>
        </div>

        <div class="stat-card accent-sky">
            <span class="stat-label">Total Course Fee</span>
            <div class="stat-value" id="statTotalFee"><?= format_currency($feeSummary['total_fee']) ?></div>
            <span class="stat-meta">Academic Year <?= e(CURRENT_ACADEMIC_YEAR) ?></span>
        </div>

        <div class="stat-card accent-emerald">
            <span class="stat-label">Amount Already Paid</span>
            <div class="stat-value" id="statPaidFee" style="color:var(--success);"><?= format_currency($feeSummary['amount_paid']) ?></div>
            <span class="stat-meta" id="statPaidPct"><?= (int)$feeSummary['percent_paid'] ?>% of total fee</span>
        </div>

        <div class="stat-card <?= $feeSummary['pending_fee'] > 0 ? 'accent-amber' : 'accent-emerald' ?>" id="pendingStatCard">
            <span class="stat-label">Pending Fee</span>
            <div class="stat-value" id="statPendingFee" style="color:<?= $feeSummary['pending_fee'] > 0 ? 'var(--warning)' : 'var(--success)' ?>;">
                <?= format_currency($feeSummary['pending_fee']) ?>
            </div>
            <span class="stat-meta"><span class="badge <?= status_badge_class($feeSummary['fee_status']) ?>" id="statFeeBadge"><?= e($feeSummary['fee_status']) ?></span></span>
        </div>
    </section>

    <div class="grid-sidebar-layout">
        <!-- Payment Form -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h2>Make a Simulated Fee Payment</h2>
                    <p class="muted">Academic simulation only — no real payment gateway is connected.</p>
                </div>
                <span class="badge badge-info">Sandbox Mode</span>
            </div>
            <div class="card-body">
                <div id="feeAlert"></div>

                <div id="paidCompleteBanner" class="alert alert-success" style="<?= $feeSummary['pending_fee'] <= 0 ? '' : 'display:none;' ?>">
                    All course fees for <strong><?= e($activeStudent['full_name']) ?></strong> have been paid in full. You may view or print receipts from the payment history table.
                </div>

                <form id="feePaymentForm" novalidate style="<?= $feeSummary['pending_fee'] <= 0 ? 'display:none;' : '' ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="student_id" value="<?= (int)$activeStudentId ?>">

                    <div class="form-group">
                        <label for="pay_amount">Payment Amount (INR) <span class="req">*</span></label>
                        <input type="number" id="pay_amount" name="amount" class="form-control" step="0.01" min="1"
                               max="<?= e($feeSummary['pending_fee']) ?>" placeholder="Enter amount to pay" required>
                        <div class="chip-row">
                            <button type="button" class="chip-btn" data-pct="0.25">25% of Pending</button>
                            <button type="button" class="chip-btn" data-pct="0.50">50% of Pending</button>
                            <button type="button" class="chip-btn" data-pct="1">Pay Full Pending</button>
                        </div>
                        <div class="field-error"></div>
                    </div>

                    <div class="form-group" style="margin-top:14px;">
                        <label for="payment_method">Payment Method <span class="req">*</span></label>
                        <select id="payment_method" name="payment_method" class="form-control" required>
                            <option value="">— Select Payment Method —</option>
                            <option value="UPI">UPI</option>
                            <option value="Credit/Debit Card">Credit / Debit Card</option>
                            <option value="Net Banking">Net Banking</option>
                            <option value="Demand Draft">Demand Draft</option>
                            <option value="Bank Transfer">Bank Transfer (NEFT/RTGS)</option>
                        </select>
                        <div class="field-error"></div>
                    </div>

                    <!-- Dynamic Method Details Hint (jQuery show/hide) -->
                    <div id="methodHintBox" class="collapsible-section" style="display:none;">
                        <div id="methodHintContent" class="form-hint" style="font-size:0.84rem; color:var(--text-secondary);"></div>
                    </div>

                    <div class="form-group" style="margin-top:14px;">
                        <label for="fee_remarks">Payment Note / Installment Label (Optional)</label>
                        <input type="text" id="fee_remarks" name="remarks" class="form-control" placeholder="e.g., Semester II Tuition Installment">
                        <div class="field-error"></div>
                    </div>

                    <!-- Dynamic Remaining Fee Calculation Box -->
                    <div class="calc-box">
                        <div class="calc-row"><span>Current Pending Fee</span><strong id="calcCurrentPending"><?= format_currency($feeSummary['pending_fee']) ?></strong></div>
                        <div class="calc-row"><span>Amount Entered</span><strong id="calcEntering" style="color:var(--success);">₹0.00</strong></div>
                        <div class="calc-row total"><span>Remaining Fee After Payment</span><span id="calcRemaining"><?= format_currency($feeSummary['pending_fee']) ?></span></div>
                    </div>

                    <div class="btn-row">
                        <button type="submit" class="btn btn-primary" id="paySubmitBtn">Record Simulated Payment</button>
                        <button type="reset" class="btn btn-secondary" id="payResetBtn">Clear</button>
                    </div>
                </form>

                <!-- Receipt output after payment -->
                <div id="latestReceiptBox" style="display:none; margin-top:22px;"></div>
            </div>
        </div>

        <!-- Right: Progress + Payment Info -->
        <div>
            <div class="card">
                <div class="card-header">
                    <h3>Payment Progress</h3>
                </div>
                <div class="card-body">
                    <div style="display:flex; justify-content:space-between; font-weight:600; font-size:0.88rem;">
                        <span>Settlement</span>
                        <span id="progressPctText"><?= (int)$feeSummary['percent_paid'] ?>%</span>
                    </div>
                    <div class="progress-wrap" style="height:12px;">
                        <div class="progress-fill" id="feeProgressBar" style="width:<?= (int)$feeSummary['percent_paid'] ?>%;"></div>
                    </div>
                    <div class="info-list" style="margin-top:16px;">
                        <div><span>Student Name</span><strong><?= e($activeStudent['full_name']) ?></strong></div>
                        <div><span>USN</span><strong><?= e($activeStudent['register_no']) ?></strong></div>
                        <div><span>Department</span><strong><?= e($activeStudent['department']) ?></strong></div>
                        <div><span>Mode of Study</span><strong><?= e($activeStudent['mode_of_study']) ?></strong></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Important Notice</h3>
                </div>
                <div class="card-body">
                    <p class="muted" style="margin:0;">
                        This module simulates fee collection directly against MySQL using a database transaction. Each valid submission generates a unique receipt number (<code>RCP-YYYY-XXXX</code>) and immediately updates your pending balance.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment History Table -->
    <div class="card">
        <div class="card-header">
            <div>
                <h3>Fee Payment History</h3>
                <p class="muted">All recorded transactions for <?= e($activeStudent['full_name']) ?></p>
            </div>
        </div>
        <div class="card-body">
            <div class="table-wrap">
                <table class="data-table" id="paymentsTable">
                    <thead>
                        <tr>
                            <th>Receipt No.</th>
                            <th>Date</th>
                            <th>Method</th>
                            <th>Transaction Ref</th>
                            <th>Amount Paid</th>
                            <th>Remarks</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr class="empty-row"><td colspan="8" class="empty-state">No fee payments recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td><strong><?= e($p['receipt_no']) ?></strong></td>
                                    <td><?= format_date($p['payment_date'], 'd M Y, h:i A') ?></td>
                                    <td><?= e($p['payment_method']) ?></td>
                                    <td><code><?= e($p['transaction_ref']) ?></code></td>
                                    <td><strong style="color:var(--success);"><?= format_currency($p['amount_paid']) ?></strong></td>
                                    <td><?= e($p['remarks']) ?></td>
                                    <td><span class="badge <?= status_badge_class($p['payment_status']) ?>"><?= e($p['payment_status']) ?></span></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-secondary" data-view-receipt="<?= (int)$p['payment_id'] ?>">View Receipt</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script>
$(function () {
    let pendingBalance = <?= json_encode($feeSummary ? (float)$feeSummary['pending_fee'] : 0.0) ?>;

    function updateCalculator() {
        const val = parseFloat($('#pay_amount').val());
        const entering = (!isNaN(val) && val > 0) ? val : 0;
        const remaining = Math.max(0, pendingBalance - entering);

        $('#calcCurrentPending').text(Portal.formatCurrency(pendingBalance));
        $('#calcEntering').text(Portal.formatCurrency(entering));
        $('#calcRemaining').text(Portal.formatCurrency(remaining));

        if (!isNaN(val) && val > pendingBalance) {
            Portal.setFieldState($('#pay_amount'), 'Amount cannot exceed pending fee of ' + Portal.formatCurrency(pendingBalance));
        } else if ($('#pay_amount').val() !== '' && (isNaN(val) || val <= 0)) {
            Portal.setFieldState($('#pay_amount'), 'Amount must be greater than ₹0.');
        } else if ($('#pay_amount').val() !== '') {
            Portal.setFieldState($('#pay_amount'), '');
        }
    }

    function updateSummaryUI(summary) {
        pendingBalance = parseFloat(summary.pending_fee);
        $('#statTotalFee').text(Portal.formatCurrency(summary.total_fee));
        $('#statPaidFee').text(Portal.formatCurrency(summary.amount_paid));
        $('#statPaidPct').text(summary.percent_paid + '% of total fee');
        $('#statPendingFee').text(Portal.formatCurrency(summary.pending_fee));
        $('#progressPctText').text(summary.percent_paid + '%');
        $('#feeProgressBar').css('width', summary.percent_paid + '%');
        $('#pay_amount').attr('max', pendingBalance);

        const $badge = $('#statFeeBadge')
            .removeClass('badge-success badge-warning badge-danger badge-info')
            .addClass(Portal.badgeClass(summary.fee_status))
            .text(summary.fee_status);

        if (pendingBalance <= 0) {
            $('#statPendingFee').css('color', 'var(--success)');
            $('#pendingStatCard').removeClass('accent-amber').addClass('accent-emerald');
            $('#feePaymentForm').slideUp(180);
            $('#paidCompleteBanner').slideDown(180);
        } else {
            $('#statPendingFee').css('color', 'var(--warning)');
            $('#pendingStatCard').removeClass('accent-emerald').addClass('accent-amber');
        }
        updateCalculator();
    }

    $('#pay_amount').on('input change', updateCalculator);

    // Quick-fill amount chips
    $('.chip-btn[data-pct]').on('click', function () {
        const pct = parseFloat($(this).data('pct'));
        const amt = (pendingBalance * pct).toFixed(2);
        $('#pay_amount').val(amt);
        updateCalculator();
    });

    // Dynamic method hint section via jQuery show/hide
    const methodHints = {
        'UPI': '<strong>Simulated UPI Flow:</strong> Enter amount and submit. A virtual reference ID (e.g. <code>TXN-SIM-...</code>) will be generated without contacting any UPI app.',
        'Credit/Debit Card': '<strong>Simulated Card Payment:</strong> No card number is collected or charged. This academic portal records a safe simulated receipt.',
        'Net Banking': '<strong>Simulated Net Banking:</strong> Simulates an instant bank confirmation directly into the college MySQL ledger.',
        'Demand Draft': '<strong>Demand Draft Record:</strong> Logs a simulated DD submission pending registrar acknowledgment.',
        'Bank Transfer': '<strong>Bank Transfer (NEFT/RTGS):</strong> Records a simulated electronic bank transfer entry.'
    };
    $('#payment_method').on('change', function () {
        const m = $(this).val();
        if (m && methodHints[m]) {
            $('#methodHintContent').html(methodHints[m]);
            $('#methodHintBox').slideDown(160);
        } else {
            $('#methodHintBox').slideUp(140);
        }
    });

    $('#payResetBtn').on('click', function () {
        Portal.clearFormErrors($('#feePaymentForm'));
        $('#methodHintBox').slideUp(120);
        setTimeout(updateCalculator, 10);
    });

    $('#feePaymentForm').on('submit', function (ev) {
        ev.preventDefault();
        const $form = $(this);
        Portal.clearFormErrors($form);
        $('#feeAlert').empty();

        const amt = parseFloat($('#pay_amount').val());
        const method = $('#payment_method').val();
        let valid = true;

        if (isNaN(amt) || amt <= 0) {
            valid = Portal.setFieldState($('#pay_amount'), 'Enter a valid amount greater than ₹0.') && valid;
        } else if (amt > pendingBalance) {
            valid = Portal.setFieldState($('#pay_amount'), 'Amount exceeds pending fee of ' + Portal.formatCurrency(pendingBalance)) && valid;
        } else {
            valid = Portal.setFieldState($('#pay_amount'), '') && valid;
        }
        valid = Portal.setFieldState($('#payment_method'), !method ? 'Please select a payment method.' : '') && valid;

        if (!valid) return;

        const $btn = $('#paySubmitBtn').prop('disabled', true).text('Recording Payment...');
        $.ajax({
            url: 'api/fee_api.php?action=pay',
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (res) {
            if (res.success && res.data) {
                const r = res.data.receipt;
                Portal.toast(res.message, 'success');
                Portal.showAlert($('#feeAlert'), res.message, 'success');

                updateSummaryUI(res.data.summary);

                const receiptHtml = Portal.renderReceiptSheet(r) +
                    '<div class="btn-row no-print" style="margin-top:12px;">' +
                    '<button type="button" class="btn btn-primary" onclick="window.print()">Print Receipt</button>' +
                    '<button type="button" class="btn btn-secondary" data-view-receipt="' + r.payment_id + '">Open in Modal</button>' +
                    '</div>';
                $('#latestReceiptBox').html(receiptHtml).slideDown(220);

                // Prepend to table
                $('#paymentsTable tbody .empty-row').remove();
                const rowHtml = `<tr>
                    <td><strong>${Portal.escapeHtml(r.receipt_no)}</strong></td>
                    <td>${Portal.escapeHtml(r.payment_date)}</td>
                    <td>${Portal.escapeHtml(r.payment_method)}</td>
                    <td><code>${Portal.escapeHtml(r.transaction_ref)}</code></td>
                    <td><strong style="color:var(--success);">${Portal.formatCurrency(r.amount_paid)}</strong></td>
                    <td>${Portal.escapeHtml(r.remarks)}</td>
                    <td><span class="badge badge-success">${Portal.escapeHtml(r.payment_status)}</span></td>
                    <td><button type="button" class="btn btn-sm btn-secondary" data-view-receipt="${r.payment_id}">View Receipt</button></td>
                </tr>`;
                $('#paymentsTable tbody').prepend(rowHtml);

                $form[0].reset();
                $('#methodHintBox').hide();
                updateCalculator();
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON || {};
            if (res.data && res.data.errors) {
                $.each(res.data.errors, function (field, msg) {
                    Portal.setFieldState($('[name="' + field + '"]'), msg);
                });
            }
            Portal.showAlert($('#feeAlert'), res.message || 'Payment failed.', 'danger');
            Portal.toast(res.message || 'Payment failed.', 'error');
        }).always(function () {
            $btn.prop('disabled', false).text('Record Simulated Payment');
        });
    });
});
</script>
