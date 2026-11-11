{{-- ══════════════════════════════════════════════════════════════
     SHARED FEEDBACK / REASON MODAL (Decline & Delete)
     ══════════════════════════════════════════════════════════════ --}}
<style>
/* ========== FEEDBACK / REASON MODAL (Scoped) ========== */
#feedbackReasonModalBackdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(4px);
    z-index: 999999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    overflow-y: auto;
}
#feedbackReasonModalBackdrop.is-open {
    display: flex !important;
}
#feedbackReasonModalContainer {
    background: #ffffff;
    border-radius: 1rem;
    width: 100%;
    max-width: 480px;
    box-shadow: 0 25px 60px -15px rgba(15, 23, 42, 0.35);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    animation: fbModalSlideIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    margin: auto;
    position: relative;
    border: 1px solid rgba(226, 232, 240, 0.8);
}
@keyframes fbModalSlideIn {
    from { opacity: 0; transform: translateY(-16px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}
.fb-modal-header {
    background: #1e3a5f;
    padding: 1.15rem 1.4rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    color: #ffffff;
}
.fb-modal-header__info {
    flex: 1;
    min-width: 0;
}
.fb-modal-header__title {
    font-size: 1.1rem;
    font-weight: 700;
    color: #ffffff;
    letter-spacing: -0.01em;
    line-height: 1.25;
    margin: 0;
}
.fb-modal-header__subtitle {
    font-size: 0.775rem;
    color: rgba(255, 255, 255, 0.8);
    font-weight: 500;
    margin-top: 3px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.fb-modal-close-btn {
    background: rgba(255, 255, 255, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.25);
    border-radius: 50%;
    width: 2rem;
    height: 2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #ffffff;
    font-size: 1rem;
    line-height: 1;
    transition: all 0.15s ease;
    flex-shrink: 0;
}
.fb-modal-close-btn:hover {
    background: rgba(255, 255, 255, 0.28);
    transform: scale(1.05);
}
.fb-modal-body {
    padding: 1.35rem 1.4rem 1.1rem;
    background: #ffffff;
}
.fb-warning-box {
    border-radius: 0.5rem;
    padding: 0.75rem 0.9rem;
    margin-bottom: 1.15rem;
    font-size: 0.8125rem;
    line-height: 1.4;
    display: flex;
    align-items: flex-start;
    gap: 0.6rem;
}
.fb-warning-box--decline {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
}
.fb-warning-box--delete {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
}
.fb-warning-box svg {
    width: 1.1rem;
    height: 1.1rem;
    flex-shrink: 0;
    margin-top: 0.1rem;
}
.fb-field-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.7rem;
    font-weight: 700;
    color: #4b5563;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.4rem;
}
.fb-required {
    color: #dc2626;
    margin-left: 0.15rem;
}
.fb-textarea {
    width: 100%;
    border-radius: 0.5rem;
    border: 1px solid #d1d5db;
    background: #f9fafb;
    padding: 0.65rem 0.75rem;
    font-size: 0.875rem;
    line-height: 1.45;
    color: #111827;
    resize: vertical;
    min-height: 5.5rem;
    max-height: 14rem;
    transition: all 0.15s ease;
    outline: none;
    box-sizing: border-box;
}
.fb-textarea:focus {
    background: #ffffff;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
}
.fb-meta-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 0.35rem;
    font-size: 0.75rem;
}
.fb-error-msg {
    color: #dc2626;
    font-size: 0.75rem;
    font-weight: 500;
}
.fb-char-count {
    color: #9ca3af;
    font-size: 0.75rem;
    margin-left: auto;
}
.fb-modal-footer {
    background: #f8fafc;
    padding: 0.9rem 1.4rem;
    border-top: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.fb-btn-cancel {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.55rem 1.15rem;
    background: #ffffff;
    color: #374151;
    border: 1.5px solid #d1d5db;
    border-radius: 0.55rem;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}
.fb-btn-cancel:hover:not(:disabled) {
    background: #f1f5f9;
    border-color: #94a3b8;
    color: #0f172a;
}
.fb-btn-confirm {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    padding: 0.55rem 1.25rem;
    background: #dc2626;
    color: #ffffff !important;
    border: none;
    border-radius: 0.55rem;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(220, 38, 38, 0.25);
    transition: all 0.15s ease;
}
.fb-btn-confirm:hover:not(:disabled) {
    background: #b91c1c;
    box-shadow: 0 3px 8px rgba(185, 28, 28, 0.35);
}
.fb-btn-confirm:disabled {
    background: #fca5a5 !important;
    color: #ffffff !important;
    cursor: not-allowed;
    box-shadow: none;
    opacity: 0.75;
}
.fb-spinner {
    display: inline-block;
    width: 1rem;
    height: 1rem;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-radius: 50%;
    border-top-color: #ffffff;
    animation: fbSpin 0.7s linear infinite;
}
@keyframes fbSpin {
    to { transform: rotate(360deg); }
}
@media (max-width: 480px) {
    #feedbackReasonModalContainer {
        width: 100%;
        max-width: 100%;
        border-radius: 0.875rem;
    }
}
</style>

<div class="hidden" id="feedbackReasonModalBackdrop" role="dialog" aria-modal="true" aria-labelledby="feedbackModalTitle">
    <div id="feedbackReasonModalContainer">
        {{-- Header --}}
        <div class="fb-modal-header">
            <div class="fb-modal-header__info">
                <h3 class="fb-modal-header__title" id="feedbackModalTitle">Decline Request</h3>
                <div class="fb-modal-header__subtitle" id="feedbackModalSubtitle">#MRF-0000 — Vehicle</div>
            </div>
            <button type="button" class="fb-modal-close-btn" id="feedbackModalCloseX" aria-label="Close" title="Close">✕</button>
        </div>

        {{-- Form --}}
        <form id="feedbackReasonForm" method="POST" action="" novalidate>
            @csrf
            <input type="hidden" name="_method" id="feedbackFormMethod" value="DELETE">

            <div class="fb-modal-body">
                {{-- Warning Banner --}}
                <div class="fb-warning-box fb-warning-box--decline" id="feedbackWarningBox">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span id="feedbackWarningText">The driver will be notified with your feedback.</span>
                </div>

                {{-- Textarea Group --}}
                <div>
                    <label for="feedbackReasonInput" class="fb-field-label">
                        <span>Feedback / Reason <span class="fb-required">*</span></span>
                    </label>
                    <textarea id="feedbackReasonInput"
                              name="feedback"
                              class="fb-textarea"
                              rows="3"
                              maxlength="500"
                              placeholder="Please provide feedback or a reason for this action..."
                              required></textarea>
                    <div class="fb-meta-row">
                        <span class="fb-error-msg hidden" id="feedbackErrorMsg">Please enter a reason (at least 3 characters).</span>
                        <span class="fb-char-count"><span id="feedbackCharCount">0</span>/500</span>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="fb-modal-footer">
                <button type="button" class="fb-btn-cancel" id="feedbackCancelBtn">Cancel</button>
                <button type="submit" class="fb-btn-confirm" id="feedbackConfirmBtn" disabled>
                    <span class="fb-spinner hidden" id="feedbackSpinner"></span>
                    <span id="feedbackConfirmText">Confirm Decline</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    let currentOptions = null;
    let isSubmitting = false;

    const backdrop = document.getElementById('feedbackReasonModalBackdrop');
    const container = document.getElementById('feedbackReasonModalContainer');
    const titleEl = document.getElementById('feedbackModalTitle');
    const subtitleEl = document.getElementById('feedbackModalSubtitle');
    const closeXBtn = document.getElementById('feedbackModalCloseX');
    const cancelBtn = document.getElementById('feedbackCancelBtn');
    const form = document.getElementById('feedbackReasonForm');
    const methodInp = document.getElementById('feedbackFormMethod');
    const warningBox = document.getElementById('feedbackWarningBox');
    const warningText = document.getElementById('feedbackWarningText');
    const textarea = document.getElementById('feedbackReasonInput');
    const errorMsg = document.getElementById('feedbackErrorMsg');
    const charCount = document.getElementById('feedbackCharCount');
    const confirmBtn = document.getElementById('feedbackConfirmBtn');
    const confirmText = document.getElementById('feedbackConfirmText');
    const spinner = document.getElementById('feedbackSpinner');

    async function checkDiscard() {
        if (!textarea) return true;
        if (textarea.value.trim().length > 0) {
            return AppDialog.confirm({
                title: 'Discard feedback?',
                message: 'The reason you entered will be lost.',
                confirmText: 'Discard',
                cancelText: 'Cancel',
                variant: 'danger'
            });
        }
        return true;
    }

    window.closeFeedbackReasonModal = async function(force = false) {
        if (!force && !await checkDiscard()) return;
        if (backdrop) {
            backdrop.classList.remove('is-open');
            backdrop.classList.add('hidden');
        }
        document.body.classList.remove('overflow-hidden');
        if (textarea) textarea.value = '';
        if (charCount) charCount.textContent = '0';
        if (errorMsg) errorMsg.classList.add('hidden');
        if (confirmBtn) confirmBtn.disabled = true;
        if (spinner) spinner.classList.add('hidden');
        isSubmitting = false;
        currentOptions = null;
    };

    window.openFeedbackReasonModal = function(options) {
        currentOptions = options || {};
        const isDelete = (currentOptions.actionType === 'delete');

        // Close any other open feedback modal first
        if (backdrop.classList.contains('is-open')) {
            window.closeFeedbackReasonModal(true);
        }

        // Configure wording
        if (isDelete) {
            titleEl.textContent = 'Delete Request';
            warningBox.className = 'fb-warning-box fb-warning-box--delete';
            warningText.textContent = 'This request will be removed. This action cannot be undone.';
            confirmText.textContent = 'Confirm Delete';
        } else {
            titleEl.textContent = 'Decline Request';
            warningBox.className = 'fb-warning-box fb-warning-box--decline';
            warningText.textContent = 'The driver will be notified with your feedback.';
            confirmText.textContent = 'Confirm Decline';
        }

        // Subtitle format: #MRF-0005 - [vehicle plate]
        const rawRef = currentOptions.refNumber || ('MRF-' + String(currentOptions.id || '').padStart(4, '0'));
        const refNo = String(rawRef).replace(/^#/, '');
        const plate = currentOptions.vehiclePlate || currentOptions.plate || 'Vehicle';
        subtitleEl.textContent = `#${refNo} - ${plate}`;

        // Form attributes
        form.action = currentOptions.actionUrl || '';
        methodInp.value = currentOptions.method || 'DELETE';

        // Reset inputs
        textarea.value = '';
        charCount.textContent = '0';
        errorMsg.textContent = 'Please enter a reason.';
        errorMsg.classList.add('hidden');
        confirmBtn.disabled = true;
        spinner.classList.add('hidden');
        isSubmitting = false;

        // Show modal
        backdrop.classList.remove('hidden');
        backdrop.classList.add('is-open');
        document.body.classList.add('overflow-hidden');

        // Auto-focus textarea
        setTimeout(() => {
            textarea.focus();
        }, 60);
    };

    // Textarea input watcher: character count & enable button on >= 3 chars
    if (textarea) {
        textarea.addEventListener('input', function() {
            const val = this.value;
            const trimmed = val.trim();
            charCount.textContent = String(val.length);

            const minLength = Number(currentOptions && currentOptions.minLength) || 3;
            if (trimmed.length >= minLength) {
                confirmBtn.disabled = false;
                errorMsg.classList.add('hidden');
            } else {
                confirmBtn.disabled = true;
            }
        });
    }

    // Close button handlers
    if (closeXBtn) closeXBtn.addEventListener('click', () => window.closeFeedbackReasonModal());
    if (cancelBtn) cancelBtn.addEventListener('click', () => window.closeFeedbackReasonModal());

    // Do nothing when clicking backdrop outside container (prevents accidental closing)
    if (backdrop) {
        backdrop.addEventListener('click', function(e) {
            if (e.target === backdrop) {
                // Dimmed area clicked — do nothing by design
            }
        });
    }

    // Keyboard Esc closes (same as Cancel)
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && backdrop && backdrop.classList.contains('is-open')) {
            window.closeFeedbackReasonModal();
        }
    });

    // Form submit via AJAX
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            if (isSubmitting) return;

            const trimmed = textarea.value.trim();
            if (trimmed.length === 0) {
                errorMsg.textContent = 'Please enter a reason.';
                errorMsg.classList.remove('hidden');
                textarea.focus();
                return;
            }
            const minLength = Number(currentOptions && currentOptions.minLength) || 3;
            if (trimmed.length < minLength) {
                errorMsg.textContent = `Please enter a reason (at least ${minLength} characters).`;
                errorMsg.classList.remove('hidden');
                textarea.focus();
                return;
            }

            isSubmitting = true;
            confirmBtn.disabled = true;
            cancelBtn.disabled = true;
            spinner.classList.remove('hidden');

            const formData = new FormData(form);
            formData.set('feedback', trimmed);

            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(async response => {
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(data.message || (data.errors && Object.values(data.errors).flat().join(', ')) || 'An error occurred while processing the request.');
                }
                return data;
            })
            .then(data => {
                // Success: force close modal
                window.closeFeedbackReasonModal(true);

                // Show Toast Notification
                const msg = data.message || 'Action completed successfully.';
                window.showToast(msg, 'success');

                // If callback provided, call it
                if (currentOptions && typeof currentOptions.onSuccess === 'function') {
                    currentOptions.onSuccess(data);
                }

                // Refresh table if table_html is returned
                if (data.table_html) {
                    const tbody = document.getElementById('defectsTableBody') || document.getElementById('defectRequestsTableBody');
                    if (tbody) tbody.innerHTML = data.table_html;
                } else {
                    // Otherwise reload page to update counters and table cleanly
                    setTimeout(() => window.location.reload(), 400);
                }
            })
            .catch(err => {
                errorMsg.textContent = err.message || 'Failed to submit feedback.';
                errorMsg.classList.remove('hidden');
                confirmBtn.disabled = false;
                cancelBtn.disabled = false;
                spinner.classList.add('hidden');
                isSubmitting = false;
            });
        });
    }

    // Backward compatibility helpers
    window.openDeclineDefectModal = function(id, refNo = '', plate = '') {
        window.openFeedbackReasonModal({
            actionType: 'decline',
            actionUrl: '/department-head/defects/' + id + '/decline',
            minLength: 5,
            refNumber: refNo || ('MRF-' + String(id).padStart(4, '0')),
            vehiclePlate: plate
        });
    };

    window.openAdminDeclineDefectModal = function(id, refNo = '', plate = '') {
        window.openFeedbackReasonModal({
            actionType: 'decline',
            actionUrl: '/maintenance/defect-requests/' + id + '/decline',
            method: 'PATCH',
            minLength: 5,
            refNumber: refNo || ('MRF-' + String(id).padStart(4, '0')),
            vehiclePlate: plate
        });
    };
})();
</script>
