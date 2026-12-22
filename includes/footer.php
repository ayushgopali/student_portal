        </main>

        <footer class="portal-footer">
            <div>
                <strong><?= e(COLLEGE_NAME) ?></strong> &middot; <?= e(COLLEGE_ADDRESS) ?>
            </div>
            <div>
                Support: <a href="mailto:<?= e(COLLEGE_EMAIL) ?>"><?= e(COLLEGE_EMAIL) ?></a> &middot; <?= e(COLLEGE_PHONE) ?>
            </div>
        </footer>
    </div>
</div>

<!-- Reusable Dynamic Modal (Admission Summary / Receipt / Leave Details / Edit) -->
<div class="modal-overlay" id="portalModal" role="dialog" aria-modal="true" aria-labelledby="portalModalTitle" style="display:none;">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="portalModalTitle">Details</h3>
            <div class="modal-header-actions">
                <button type="button" class="btn btn-sm btn-secondary" id="modalPrintBtn" style="display:none;" onclick="window.print()">Print</button>
                <button type="button" class="modal-close" id="modalCloseBtn" aria-label="Close modal">&times;</button>
            </div>
        </div>
        <div class="modal-body" id="portalModalBody">
            <!-- Populated dynamically via jQuery AJAX -->
        </div>
    </div>
</div>

<!-- Reusable Confirm Dialog -->
<div class="modal-overlay" id="confirmModal" role="dialog" aria-modal="true" style="display:none;">
    <div class="modal-dialog modal-sm">
        <div class="modal-header">
            <h3 id="confirmModalTitle">Confirm Action</h3>
            <button type="button" class="modal-close" id="confirmCancelX" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <p id="confirmModalMessage" style="margin:0 0 18px; color:var(--text-secondary);">Are you sure you want to proceed?</p>
            <div class="btn-row" style="justify-content:flex-end;">
                <button type="button" class="btn btn-secondary" id="confirmCancelBtn">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmOkBtn">Confirm</button>
            </div>
        </div>
    </div>
</div>

<!-- Toast Notification Container -->
<div class="toast-container" id="toastContainer" aria-live="polite"></div>

<!-- Local jQuery 3.7.1 + Application JS -->
<script src="assets/js/jquery-3.7.1.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
