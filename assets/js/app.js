/**
 * Integrated College Management Portal
 * Interactive jQuery + JavaScript Utilities, Validation, Calculations & AJAX
 */

window.Portal = (function ($) {
    'use strict';

    const csrfToken = window.PORTAL_CONFIG ? window.PORTAL_CONFIG.csrfToken : '';

    // Automatically attach CSRF token header to all same-origin AJAX requests
    $.ajaxSetup({
        headers: {
            'X-CSRF-Token': csrfToken
        }
    });

    /** Escape HTML strings before inserting into DOM */
    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /** Format INR currency */
    function formatCurrency(val) {
        const num = parseFloat(val || 0);
        return '₹' + num.toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    /** Show toast notification */
    function toast(message, type) {
        type = type || 'info';
        const $el = $('<div class="toast"></div>')
            .addClass('toast-' + type)
            .text(message)
            .hide();
        $('#toastContainer').append($el);
        $el.fadeIn(180);
        setTimeout(function () {
            $el.fadeOut(260, function () {
                $(this).remove();
            });
        }, 3800);
    }

    /** Show inline alert banner inside a target container */
    function showAlert($container, message, type) {
        if (!$container || !$container.length) return;
        const cls = 'alert-' + (type || 'info');
        const $box = $('<div class="alert"></div>').addClass(cls).text(message);
        $container.html($box).hide().slideDown(180);
    }

    /** Open reusable modal */
    function openModal(title, html, showPrint) {
        $('#portalModalTitle').text(title);
        $('#portalModalBody').html(html);
        $('#modalPrintBtn').toggle(Boolean(showPrint));
        $('#portalModal').fadeIn(160);
        $('body').css('overflow', 'hidden');
    }

    /** Close reusable modal */
    function closeModal() {
        $('#portalModal').fadeOut(140);
        $('body').css('overflow', '');
    }

    /** Custom confirmation dialog using Promise */
    function confirmAction(title, message, okLabel) {
        return new Promise(function (resolve) {
            $('#confirmModalTitle').text(title || 'Confirm Action');
            $('#confirmModalMessage').text(message || 'Are you sure?');
            $('#confirmOkBtn').text(okLabel || 'Confirm');
            $('#confirmModal').fadeIn(150);

            function cleanup(result) {
                $('#confirmModal').fadeOut(130);
                $('#confirmOkBtn').off('click.cf');
                $('#confirmCancelBtn, #confirmCancelX').off('click.cf');
                resolve(result);
            }

            $('#confirmOkBtn').on('click.cf', function () { cleanup(true); });
            $('#confirmCancelBtn, #confirmCancelX').on('click.cf', function () { cleanup(false); });
        });
    }

    /** Clear validation error states inside a form */
    function clearFormErrors($form) {
        $form.find('.form-control').removeClass('is-invalid is-valid');
        $form.find('.field-error').text('');
    }

    /** Mark a single field valid or invalid */
    function setFieldState($input, errorMsg) {
        const $err = $input.closest('.form-group').find('.field-error');
        if (errorMsg) {
            $input.removeClass('is-valid').addClass('is-invalid');
            $err.text(errorMsg);
            return false;
        }
        $input.removeClass('is-invalid').addClass('is-valid');
        $err.text('');
        return true;
    }

    /** Validation helpers */
    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(email).trim());
    }

    function isValidMobile(mobile) {
        return /^[6-9]\d{9}$/.test(String(mobile).replace(/[\s\-]/g, ''));
    }

    /** Fetch printable detail modal via AJAX */
    function viewAdmission(admissionId) {
        openModal('Admission Summary', '<p class="muted">Loading admission summary...</p>', true);
        $.getJSON('api/admission_api.php', { action: 'view', id: admissionId })
            .done(function (res) {
                if (!res.success) {
                    $('#portalModalBody').html('<div class="alert alert-danger">' + escapeHtml(res.message) + '</div>');
                    return;
                }
                $('#portalModalBody').html(renderAdmissionSheet(res.data));
            })
            .fail(function () {
                $('#portalModalBody').html('<div class="alert alert-danger">Failed to retrieve admission summary.</div>');
            });
    }

    function viewReceipt(paymentId) {
        openModal('Payment Receipt', '<p class="muted">Loading payment receipt...</p>', true);
        $.getJSON('api/fee_api.php', { action: 'receipt', id: paymentId })
            .done(function (res) {
                if (!res.success) {
                    $('#portalModalBody').html('<div class="alert alert-danger">' + escapeHtml(res.message) + '</div>');
                    return;
                }
                $('#portalModalBody').html(renderReceiptSheet(res.data));
            })
            .fail(function () {
                $('#portalModalBody').html('<div class="alert alert-danger">Failed to retrieve payment receipt.</div>');
            });
    }

    function viewLeave(leaveId) {
        openModal('Leave Application Details', '<p class="muted">Loading leave details...</p>', true);
        $.getJSON('api/leave_api.php', { action: 'view', id: leaveId })
            .done(function (res) {
                if (!res.success) {
                    $('#portalModalBody').html('<div class="alert alert-danger">' + escapeHtml(res.message) + '</div>');
                    return;
                }
                $('#portalModalBody').html(renderLeaveSheet(res.data));
            })
            .fail(function () {
                $('#portalModalBody').html('<div class="alert alert-danger">Failed to retrieve leave application details.</div>');
            });
    }

    function badgeClass(status) {
        const s = String(status || '').toLowerCase();
        if (['approved', 'completed', 'paid', 'enrolled'].includes(s)) return 'badge-success';
        if (['pending', 'under review', 'partial'].includes(s)) return 'badge-warning';
        if (['rejected', 'failed', 'unpaid'].includes(s)) return 'badge-danger';
        return 'badge-info';
    }

    function renderAdmissionSheet(d) {
        const scoreLabel = d.score_type === 'CGPA' ? d.score_value + ' CGPA' : d.score_value + '%';
        return `
            <div class="doc-sheet">
                <div class="doc-header">
                    <div>
                        <h3>${escapeHtml(window.PORTAL_CONFIG.collegeName)}</h3>
                        <p>Official Admission Application Summary</p>
                    </div>
                    <div class="doc-ref">
                        <span class="muted">Application Ref No.</span>
                        <strong>${escapeHtml(d.application_ref)}</strong>
                        <span class="badge ${badgeClass(d.application_status)}">${escapeHtml(d.application_status)}</span>
                    </div>
                </div>
                <div class="detail-grid">
                    <div class="detail-item"><label>Student Name</label><div>${escapeHtml(d.full_name)}</div></div>
                    <div class="detail-item"><label>USN (Register No.)</label><div><strong>${escapeHtml(d.register_no)}</strong></div></div>
                    <div class="detail-item"><label>Date of Birth</label><div>${escapeHtml(d.dob)}</div></div>
                    <div class="detail-item"><label>Gender</label><div>${escapeHtml(d.gender)}</div></div>
                    <div class="detail-item"><label>Email ID</label><div>${escapeHtml(d.email)}</div></div>
                    <div class="detail-item"><label>Mobile Number</label><div>${escapeHtml(d.mobile)}</div></div>
                    <div class="detail-item"><label>Course Selected</label><div>${escapeHtml(d.course_name)} (${escapeHtml(d.course_code)})</div></div>
                    <div class="detail-item"><label>Preferred Mode of Study</label><div>${escapeHtml(d.preferred_mode)}</div></div>
                    <div class="detail-item"><label>Qualifying Examination</label><div>${escapeHtml(d.qualifying_exam)}</div></div>
                    <div class="detail-item"><label>Percentage / CGPA</label><div>${escapeHtml(scoreLabel)}</div></div>
                    <div class="detail-item"><label>Total Program Fee</label><div>${formatCurrency(d.total_fee)}</div></div>
                    <div class="detail-item"><label>Submitted On</label><div>${escapeHtml(d.submitted_at)}</div></div>
                    <div class="detail-item" style="grid-column:1/-1;"><label>Address</label><div>${escapeHtml(d.address)}</div></div>
                    <div class="detail-item"><label>Guardian Name</label><div>${escapeHtml(d.guardian_name || '—')}</div></div>
                    <div class="detail-item"><label>Guardian Phone</label><div>${escapeHtml(d.guardian_phone || '—')}</div></div>
                    <div class="detail-item" style="grid-column:1/-1;"><label>Remarks</label><div>${escapeHtml(d.remarks || '—')}</div></div>
                </div>
                <div class="doc-footer-note">
                    <span>Computer-generated admission summary &middot; No signature required.</span>
                    <span>Academic Portal Record ID #${escapeHtml(d.admission_id)}</span>
                </div>
            </div>
        `;
    }

    function renderReceiptSheet(d) {
        return `
            <div class="doc-sheet">
                <div class="doc-header">
                    <div>
                        <h3>${escapeHtml(window.PORTAL_CONFIG.collegeName)}</h3>
                        <p>Simulated Fee Payment Receipt (Academic Demo)</p>
                    </div>
                    <div class="doc-ref">
                        <span class="muted">Receipt No.</span>
                        <strong>${escapeHtml(d.receipt_no)}</strong>
                        <span class="badge ${badgeClass(d.payment_status)}">${escapeHtml(d.payment_status)}</span>
                    </div>
                </div>
                <div class="detail-grid">
                    <div class="detail-item"><label>Student Name</label><div>${escapeHtml(d.full_name)}</div></div>
                    <div class="detail-item"><label>USN (Register No.)</label><div><strong>${escapeHtml(d.register_no)}</strong></div></div>
                    <div class="detail-item"><label>Course</label><div>${escapeHtml(d.course_name)}</div></div>
                    <div class="detail-item"><label>Payment Date</label><div>${escapeHtml(d.payment_date)}</div></div>
                    <div class="detail-item"><label>Payment Method</label><div>${escapeHtml(d.payment_method)}</div></div>
                    <div class="detail-item"><label>Transaction Reference</label><div><code>${escapeHtml(d.transaction_ref)}</code></div></div>
                    <div class="detail-item"><label>Remarks</label><div style="grid-column:1/-1;">${escapeHtml(d.remarks || 'Simulated fee payment')}</div></div>
                </div>
                <div class="calc-box" style="margin-top:18px;">
                    <div class="calc-row"><span>Total Course Fee</span><strong>${formatCurrency(d.total_fee)}</strong></div>
                    <div class="calc-row"><span>Amount Paid (This Receipt)</span><strong style="color:var(--success);">${formatCurrency(d.amount_paid)}</strong></div>
                    <div class="calc-row"><span>Cumulative Fee Paid</span><strong>${formatCurrency(d.total_paid_so_far)}</strong></div>
                    <div class="calc-row total"><span>Remaining Balance</span><span>${formatCurrency(d.pending_balance)}</span></div>
                </div>
                <div class="doc-footer-note">
                    <span>NOTE: Simulated transaction for educational demonstration. No real payment gateway used.</span>
                    <span>Receipt ID #${escapeHtml(d.payment_id)}</span>
                </div>
            </div>
        `;
    }

    function renderLeaveSheet(d) {
        return `
            <div class="doc-sheet">
                <div class="doc-header">
                    <div>
                        <h3>${escapeHtml(window.PORTAL_CONFIG.collegeName)}</h3>
                        <p>Student Leave Application Record</p>
                    </div>
                    <div class="doc-ref">
                        <span class="muted">Leave Reference No.</span>
                        <strong>${escapeHtml(d.leave_ref)}</strong>
                        <span class="badge ${badgeClass(d.status)}">${escapeHtml(d.status)}</span>
                    </div>
                </div>
                <div class="detail-grid">
                    <div class="detail-item"><label>Student Name</label><div>${escapeHtml(d.full_name)}</div></div>
                    <div class="detail-item"><label>USN (Register No.)</label><div><strong>${escapeHtml(d.register_no)}</strong></div></div>
                    <div class="detail-item"><label>Course</label><div>${escapeHtml(d.course_name)}</div></div>
                    <div class="detail-item"><label>Leave Type</label><div>${escapeHtml(d.leave_type)}</div></div>
                    <div class="detail-item"><label>Start Date</label><div>${escapeHtml(d.start_date)}</div></div>
                    <div class="detail-item"><label>End Date</label><div>${escapeHtml(d.end_date)}</div></div>
                    <div class="detail-item"><label>Total Duration</label><div><strong>${escapeHtml(d.total_days)} day(s)</strong></div></div>
                    <div class="detail-item"><label>Applied On</label><div>${escapeHtml(d.applied_at)}</div></div>
                    <div class="detail-item" style="grid-column:1/-1;"><label>Reason</label><div>${escapeHtml(d.reason)}</div></div>
                    <div class="detail-item" style="grid-column:1/-1;"><label>Supporting Note</label><div>${escapeHtml(d.supporting_note || '—')}</div></div>
                    <div class="detail-item" style="grid-column:1/-1;"><label>Reviewer Remarks</label><div>${escapeHtml(d.reviewer_remarks || 'Awaiting faculty review.')}</div></div>
                </div>
                <div class="doc-footer-note">
                    <span>Status: ${escapeHtml(d.status)}</span>
                    <span>Leave ID #${escapeHtml(d.leave_id)}</span>
                </div>
            </div>
        `;
    }

    // Bind global UI interactions on DOM ready
    $(function () {
        // Mobile sidebar drawer
        $('#menuToggleBtn').on('click', function () {
            $('#portalSidebar, #sidebarBackdrop').addClass('open');
        });
        $('#sidebarCloseBtn, #sidebarBackdrop').on('click', function () {
            $('#portalSidebar, #sidebarBackdrop').removeClass('open');
        });

        // Modal close bindings
        $('#modalCloseBtn').on('click', closeModal);
        $('#portalModal').on('click', function (ev) {
            if (ev.target === this) closeModal();
        });
        $(document).on('keydown', function (ev) {
            if (ev.key === 'Escape') {
                closeModal();
                $('#confirmModal').fadeOut(130);
            }
        });

        // Active student switcher (persists in PHP session via URL / AJAX)
        $('#globalStudentSelect').on('change', function () {
            const studentId = $(this).val();
            $.post('api/session_api.php', { action: 'switch_student', student_id: studentId })
                .done(function (res) {
                    if (res.success) {
                        toast('Switched active student context.', 'info');
                        window.location.href = window.location.pathname;
                    } else {
                        toast(res.message || 'Could not switch student.', 'error');
                    }
                })
                .fail(function () {
                    window.location.href = window.location.pathname + '?student_id=' + encodeURIComponent(studentId);
                });
        });

        // Confirm logout neatly
        $(document).on('click', '.logout-link', function (ev) {
            ev.preventDefault();
            const href = $(this).attr('href');
            confirmAction('Confirm Logout', 'Are you sure you want to sign out of the Jyothy Institute of Technology portal?', 'Logout').then(function (ok) {
                if (ok) window.location.href = href;
            });
        });

        // Reusable jQuery tab navigation
        $(document).on('click', '.tab-btn[data-tab-target]', function () {
            const $btn = $(this);
            const target = $btn.data('tab-target');
            const $group = $btn.closest('[data-tabs-group]');
            $group.find('.tab-btn').removeClass('active');
            $btn.addClass('active');
            $group.find('.tab-pane').removeClass('active').hide();
            $group.find(target).addClass('active').fadeIn(160);
        });

        // Delegated view buttons across tables
        $(document).on('click', '[data-view-admission]', function () {
            viewAdmission($(this).data('view-admission'));
        });
        $(document).on('click', '[data-view-receipt]', function () {
            viewReceipt($(this).data('view-receipt'));
        });
        $(document).on('click', '[data-view-leave]', function () {
            viewLeave($(this).data('view-leave'));
        });
    });

    return {
        toast: toast,
        showAlert: showAlert,
        openModal: openModal,
        closeModal: closeModal,
        confirmAction: confirmAction,
        clearFormErrors: clearFormErrors,
        setFieldState: setFieldState,
        isValidEmail: isValidEmail,
        isValidMobile: isValidMobile,
        formatCurrency: formatCurrency,
        escapeHtml: escapeHtml,
        viewAdmission: viewAdmission,
        viewReceipt: viewReceipt,
        viewLeave: viewLeave,
        renderAdmissionSheet: renderAdmissionSheet,
        renderReceiptSheet: renderReceiptSheet,
        renderLeaveSheet: renderLeaveSheet,
        badgeClass: badgeClass
    };
})(jQuery);
