{{-- ══════════════════════════════════════════════════════════════
     DEFECT REQUEST DETAILS VIEW MODAL (Driver & Department Head)
     ══════════════════════════════════════════════════════════════ --}}
<style>
/* ========== DEFECT REQUEST PREVIEW MODAL ========== */
#previewDefectModalBackdrop {
    position: fixed;
    inset: 0;
    background: rgba(15,23,42,0.65);
    backdrop-filter: blur(3px);
    z-index: 1000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1.5rem 1rem;
    overflow-y: auto;
}
#previewDefectModalBackdrop.is-open {
    display: flex !important;
}
#previewDefectModalContainer {
    background: #fff;
    border-radius: 1rem;
    width: 95%;
    max-width: 660px;
    max-height: 90vh;
    box-shadow: 0 20px 60px rgba(15,23,42,0.3);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    animation: dfModalIn 0.22s ease;
    margin: auto;
}
@keyframes dfModalIn {
    from { opacity: 0; transform: translateY(-14px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}
.df-modal-header {
    background: #1e3a5f;
    padding: 1.1rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    color: #fff;
}
.df-modal-header img {
    width: 40px;
    height: 40px;
    object-fit: contain;
    border-radius: 6px;
    background: #fff;
    padding: 2px;
    flex-shrink: 0;
}
.df-modal-header__info {
    flex: 1;
}
.df-modal-header__caption {
    font-size: 0.68rem;
    color: rgba(255,255,255,0.78);
    font-weight: 500;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    margin-bottom: 2px;
}
.df-modal-header__title {
    font-size: 1rem;
    font-weight: 700;
    color: #fff;
    letter-spacing: 0.02em;
    line-height: 1.25;
}
.df-modal-close-btn {
    margin-left: auto;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 50%;
    width: 2rem;
    height: 2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #fff;
    font-size: 1rem;
    line-height: 1;
    transition: background 0.15s;
    flex-shrink: 0;
}
.df-modal-close-btn:hover {
    background: rgba(255,255,255,0.28);
}
.df-modal-body {
    padding: 1.5rem;
    overflow-y: auto;
    font-size: 0.875rem;
    color: #374151;
}
.df-info-card {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    background: #f9fafb;
    padding: 1rem;
    border-radius: 0.75rem;
    border: 1px solid #e5e7eb;
    margin-bottom: 1rem;
}
.df-field-label {
    display: block;
    font-size: 0.7rem;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 2px;
}
.df-field-value {
    font-weight: 600;
    color: #111827;
}
.df-box-label {
    display: block;
    font-size: 0.7rem;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 0.25rem;
}
.df-box-content {
    background: #f3f4f6;
    padding: 0.5rem 0.75rem;
    border-radius: 0.5rem;
    border: 1px solid #e5e7eb;
    white-space: pre-wrap;
    min-height: 3rem;
    color: #111827;
}

.df-photo-link {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    min-height: 44px;
    padding: 0.65rem 1rem;
    border: 1px solid #93b4dc;
    border-radius: 0.5rem;
    background: #eff6ff;
    color: #1e3a5f;
    font-weight: 600;
    text-decoration: none;
}
.df-photo-link:hover {
    background: #dbeafe;
    border-color: #1e3a5f;
}
.df-photo-link:focus-visible {
    outline: 3px solid #2563eb;
    outline-offset: 3px;
}

/* Items Needed Section */
.df-section-header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.35rem;
}
.df-items-count-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.15rem 0.5rem;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    border-radius: 9999px;
    font-size: 0.7rem;
    font-weight: 600;
}
.df-items-table-wrap {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    overflow-x: auto;
    max-height: 240px;
    overflow-y: auto;
}
.df-items-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.8125rem;
    text-align: left;
}
.df-items-table thead {
    background: #162d4a;
    position: sticky;
    top: 0;
    z-index: 2;
}
.df-items-table thead tr th {
    padding: 0.55rem 0.75rem;
    font-size: 0.6875rem;
    font-weight: 700;
    color: #ffffff !important;
    background: #162d4a !important;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    border-bottom: 1px solid #294565;
    white-space: nowrap;
}
.df-items-table td {
    padding: 0.55rem 0.75rem;
    border-bottom: 1px solid #f3f4f6;
    color: #1f2937;
    vertical-align: middle;
}
.df-items-table tbody tr:last-child td {
    border-bottom: none;
}
.df-items-table tfoot {
    background: #f8fafc;
    border-top: 1.5px solid #e2e8f0;
    font-weight: 600;
}
.df-items-table tfoot td {
    padding: 0.6rem 0.75rem;
    color: #0f172a;
}
.df-no-items {
    padding: 1.25rem;
    text-align: center;
    color: #6b7280;
    font-size: 0.8125rem;
    background: #f9fafb;
    border: 1px dashed #d1d5db;
    border-radius: 0.5rem;
}

/* Modal Footer Buttons */
.df-modal-footer {
    background: #f9fafb;
    padding: 1rem 1.5rem;
    border-top: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.5rem;
}
.df-btn-edit {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.575rem 1.1rem;
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 0.65rem;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(37,99,235,0.2);
    transition: background 0.15s;
}
.df-btn-edit:hover { background: #1d4ed8; }
.df-btn-close {
    display: inline-flex;
    align-items: center;
    padding: 0.575rem 1.1rem;
    background: #fff;
    color: #374151;
    border: 1.5px solid #d1d5db;
    border-radius: 0.65rem;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.df-btn-close:hover { background: #f9fafb; border-color: #9ca3af; }
.df-btn-decline {
    display: inline-flex;
    align-items: center;
    padding: 0.575rem 1.1rem;
    background: #dc2626;
    color: #ffffff !important;
    border: none;
    border-radius: 0.65rem;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s;
}
.df-btn-decline:hover { background: #b91c1c; }
.df-btn-approve {
    display: inline-flex;
    align-items: center;
    padding: 0.575rem 1.1rem;
    background: #16a34a;
    color: #ffffff !important;
    border: none;
    border-radius: 0.65rem;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s;
}
.df-btn-approve:hover { background: #15803d; }

@media (max-width: 640px) {
    #previewDefectModalContainer {
        width: 100%;
        max-width: 100%;
        height: 100%;
        max-height: 100%;
        border-radius: 0;
    }
    .df-info-card {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- Read-Only & Edit Preview Defect Report Modal -->
<div class="hidden" id="previewDefectModalBackdrop">
    <div id="previewDefectModalContainer">
        <div id="previewDefectViewPanel" style="display:flex;flex-direction:column;height:100%;">
            <div class="df-modal-header">
                <img src="{{ asset('images/orglogo.png') }}" alt="Org Logo">
                <div class="df-modal-header__info">
                    <div class="df-modal-header__caption">MUNICIPALITY OF CARMEN — MAINTENANCE</div>
                    <div class="df-modal-header__title" id="previewDefectRef">Defect Request Details — #—</div>
                </div>
                <button type="button" onclick="closePreviewDefectModal()" class="df-modal-close-btn" title="Close">✕</button>
            </div>
            <div class="df-modal-body">
                <div class="df-info-card">
                    <div>
                        <span class="df-field-label">Driver</span>
                        <span class="df-field-value" id="previewDefectDriver">—</span>
                        {{-- Task 3: small gray line only for requests created on behalf --}}
                        <div id="previewDefectFiledByLine" style="display:none; font-size:0.75rem; color:#6b7280; font-weight:normal; margin-top:2px;"></div>
                    </div>
                    <div>
                        <span class="df-field-label">Vehicle</span>
                        <span class="df-field-value" id="previewDefectVehicle">—</span>
                    </div>
                    <div>
                        <span class="df-field-label">Severity</span>
                        <span class="df-field-value" id="previewDefectSeverity">—</span>
                    </div>
                    <div>
                        <span class="df-field-label">Date Observed</span>
                        <span class="df-field-value" id="previewDefectDate">—</span>
                    </div>
                    <div>
                        <span class="df-field-label">Status</span>
                        <span class="df-field-value" id="previewDefectStatus">—</span>
                    </div>
                </div>
                <div style="margin-bottom:1rem;">
                    <span class="df-box-label">Description</span>
                    <div class="df-box-content" id="previewDefectDescription">None</div>
                    <div id="previewDefectEvidenceSection" style="display:none; margin-top:0.75rem;">
                        <a id="previewDefectEvidenceLink" target="_blank" rel="noopener" class="df-photo-link">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <path d="m21 15-5-5L5 21"></path>
                            </svg>
                            View defect photo
                        </a>
                    </div>
                </div>

                {{-- ITEMS NEEDED SECTION --}}
                <div style="margin-bottom:1rem;">
                    <div class="df-section-header">
                        <span class="df-box-label" style="margin-bottom:0;">Items Needed</span>
                        <span class="df-items-count-badge" id="previewDefectItemsCountBadge">0 items</span>
                    </div>
                    <div id="previewDefectItemsWrapper">
                        <div class="df-no-items">No items listed</div>
                    </div>
                </div>

                {{-- ADDITIONAL NOTES --}}
                <div id="previewDefectNotesSection" style="margin-bottom:1rem; display:none;">
                    <span class="df-box-label">Additional Notes</span>
                    <div class="df-box-content" id="previewDefectNotes"></div>
                </div>
            </div>
            <div class="df-modal-footer">
                <button type="button" id="previewEditBtn" onclick="switchToEditDefectMode()" class="df-btn-edit hidden">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 002-2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Edit
                </button>
                <div style="display:flex;gap:0.5rem;align-items:center;margin-left:auto;">
                    <button type="button" onclick="closePreviewDefectModal()" class="df-btn-close">Close</button>
                    @if(auth()->user()->hasRole('department_head'))
                        <form method="POST" id="previewApproveForm" action="" class="confirm-action hidden" style="display:inline;margin:0;"
                              data-confirm-title="Approve this request?"
                              data-confirm-message="It will be sent to staff for maintenance."
                              data-confirm-text="Approve"
                              data-cancel-text="Cancel"
                              data-confirm-variant="success">
                            @csrf @method('PATCH')
                            <button type="submit" class="df-btn-approve">Approve</button>
                        </form>
                        <button type="button" id="previewDeclineBtn" class="df-btn-decline hidden">Decline</button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
