@extends('layouts.app')
@section('title', 'Review Withdrawal Slip')

@section('page_css')
<style>
/* ======= REVIEW PAGE ======= */
.review-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}
.review-header__left h2 {
    font-size: 1.4rem;
    font-weight: 700;
    color: #111827;
}
.review-header__left p {
    font-size: 0.875rem;
    color: #6b7280;
    margin-top: 2px;
}
.review-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.3rem 0.85rem;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.04em;
}
.review-status-badge--pending { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
.review-status-badge--approved { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }

.review-grid {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 1.5rem;
    align-items: start;
}
@media (max-width: 900px) { .review-grid { grid-template-columns: 1fr; } }

.slip-preview-card {
    background: #fff;
    border-radius: 1rem;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 16px rgba(15,23,42,0.07);
    overflow: hidden;
}
.slip-preview-card__header {
    background: linear-gradient(135deg, #1e3a5f, #1e40af);
    padding: 1.1rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}
.slip-preview-card__header h3 { color: #fff; font-size: 1rem; font-weight: 700; }
.slip-preview-card__header p { color: rgba(255,255,255,0.7); font-size: 0.78rem; }
.slip-preview-card__body { padding: 1.5rem; }

.review-field {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    padding: 0.75rem 0;
    border-bottom: 1px solid #f3f4f6;
}
.review-field:last-child { border-bottom: none; }
.review-field__label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #9ca3af;
    width: 130px;
    flex-shrink: 0;
    padding-top: 2px;
}
.review-field__value { font-size: 0.95rem; font-weight: 600; color: #111827; flex: 1; }
.review-field__value--large { font-size: 1.15rem; font-weight: 800; color: #1e40af; }
.review-field__value--muted { font-weight: 500; color: #6b7280; font-style: italic; }

.review-qty-table {
    width: 100%;
    border-collapse: collapse;
    border: 2px solid #1f2937;
    margin-top: 0.5rem;
}
.review-qty-table th {
    background: #1f2937;
    color: #fff;
    padding: 0.55rem 0.75rem;
    font-size: 0.75rem;
    font-weight: 700;
    text-align: center;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
.review-qty-table td {
    border: 1px solid #d1d5db;
    padding: 0.6rem 0.75rem;
    text-align: center;
    font-size: 1rem;
    font-weight: 700;
    color: #111827;
}
.review-qty-table .qty-words td { font-size: 0.8rem; font-weight: 600; color: #6b7280; }

.review-section-label {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #6b7280;
    margin: 1.2rem 0 0.6rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.review-section-label::after { content: ''; flex: 1; height: 1px; background: #e5e7eb; }

.action-panel {
    background: #fff;
    border-radius: 1rem;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 16px rgba(15,23,42,0.07);
    overflow: hidden;
    position: sticky;
    top: 1.5rem;
}
.action-panel__header {
    background: #f9fafb;
    padding: 1rem 1.25rem;
    border-bottom: 1px solid #e5e7eb;
}
.action-panel__header h3 { font-size: 0.95rem; font-weight: 700; color: #111827; }
.action-panel__header p { font-size: 0.8rem; color: #6b7280; margin-top: 2px; }
.action-panel__body { padding: 1.25rem; }

.requester-card {
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    border: 1px solid #bfdbfe;
    border-radius: 0.75rem;
    padding: 0.85rem 1rem;
    margin-bottom: 1.25rem;
}
.requester-card__label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #3b82f6; margin-bottom: 0.4rem; }
.requester-card__name { font-size: 1rem; font-weight: 700; color: #1e40af; }
.requester-card__role { font-size: 0.78rem; color: #3b82f6; margin-top: 2px; }
.requester-card__date { font-size: 0.75rem; color: #6b7280; margin-top: 0.5rem; }

.action-btn-approve {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    width: 100%;
    padding: 0.8rem 1.25rem;
    background: linear-gradient(135deg, #059669, #047857);
    color: #fff;
    border: none;
    border-radius: 0.75rem;
    font-size: 0.95rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 2px 10px rgba(5,150,105,0.3);
    transition: all 0.2s;
    text-decoration: none;
}
.action-btn-approve:hover {
    background: linear-gradient(135deg, #047857, #065f46);
    transform: translateY(-1px);
    box-shadow: 0 4px 16px rgba(5,150,105,0.4);
    color: #fff;
}
.action-btn-back {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    width: 100%;
    padding: 0.7rem 1.25rem;
    background: #fff;
    color: #374151;
    border: 1.5px solid #d1d5db;
    border-radius: 0.75rem;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    margin-top: 0.65rem;
    transition: all 0.15s;
    text-decoration: none;
}
.action-btn-back:hover { background: #f9fafb; border-color: #9ca3af; color: #374151; }

.review-notice {
    background: #fffbeb;
    border: 1px solid #fde68a;
    border-radius: 0.65rem;
    padding: 0.75rem 1rem;
    font-size: 0.8rem;
    color: #92400e;
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    margin-top: 1rem;
}
.review-notice svg { flex-shrink: 0; margin-top: 1px; }
</style>
@endsection

@section('content')
{{-- Page Header --}}
<div class="review-header">
    <div class="review-header__left">
        <h2>Review Withdrawal Slip</h2>
        <p>Review the slip details submitted by the driver before approving.</p>
    </div>
    <div style="margin-left:auto;">
        <span class="review-status-badge {{ $slip->isPending() ? 'review-status-badge--pending' : 'review-status-badge--approved' }}">
            <svg width="10" height="10" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="4"/></svg>
            {{ $slip->isPending() ? 'Pending Approval' : 'Already Approved' }}
        </span>
    </div>
</div>

<div class="review-grid">
    {{-- ===== LEFT: SLIP PREVIEW ===== --}}
    <div class="slip-preview-card">
        <div class="slip-preview-card__header">
            <img src="{{ asset('images/orglogo.png') }}" alt="Org Logo" style="width:40px;height:40px;object-fit:contain;border-radius:6px;background:#fff;padding:2px;">
            <div>
                <h3>OFFICE OF THE MAYOR &ndash; Withdrawal Slip</h3>
                <p>Republic of the Philippines &middot; Province of Davao del Norte &middot; Municipality of Carmen</p>
            </div>
            <div style="margin-left:auto;background:rgba(255,255,255,0.18);border:1px solid rgba(255,255,255,0.35);border-radius:999px;color:#fff;font-size:0.75rem;font-weight:700;padding:0.25rem 0.75rem;white-space:nowrap;">
                Slip #{{ $slip->slip_number ?? '&mdash;' }}
            </div>
        </div>
        <div class="slip-preview-card__body">

            <div class="review-section-label">Slip Information</div>

            <div class="review-field">
                <div class="review-field__label">Slip No.</div>
                <div class="review-field__value review-field__value--large">{{ $slip->slip_number ?? '&mdash;' }}</div>
            </div>
            <div class="review-field">
                <div class="review-field__label">Date</div>
                <div class="review-field__value">{{ $slip->date ? $slip->date->format('F d, Y') : '&mdash;' }}</div>
            </div>
            <div class="review-field">
                <div class="review-field__label">Charged To</div>
                <div class="review-field__value review-field__value--large">{{ $slip->charged_to ?? '&mdash;' }}</div>
            </div>

            <div class="review-section-label">Driver Information</div>

            <div class="review-field">
                <div class="review-field__label">Driver / Operator</div>
                <div class="review-field__value">{{ $slip->driver_name ?? '&mdash;' }}</div>
            </div>
            <div class="review-field">
                <div class="review-field__label">Plate / Body No.</div>
                <div class="review-field__value">{{ $slip->plate_number ?? '&mdash;' }}</div>
            </div>

            <div class="review-section-label">Fuel Request</div>
            <div class="review-field" style="grid-column:1/-1">
                <div class="review-field__label">Department Routing</div>
                <div class="review-field__value">Driver from: {{ $slip->homeDepartment?->name ?? 'Unresolved' }} | Requested by: {{ $slip->requestingDepartment?->name ?? 'Admin fallback' }} | Charged to: {{ $slip->charged_to ?? 'M.O' }}</div>
            </div>

            <table class="review-qty-table">
                <thead>
                    <tr>
                        <th>Quantity</th>
                        <th>Unit</th>
                        <th>Particulars</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ $slip->quantity ? number_format((float)$slip->quantity, 2) : '&mdash;' }}</td>
                        <td>{{ strtoupper($slip->unit ?? 'LITERS') }}</td>
                        <td>{{ strtoupper($slip->particulars ?? 'XCS') }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="review-field" style="margin-top: 1rem;">
                <div class="review-field__label" style="width: auto; padding-right: 1rem;">Purpose / Reason</div>
                <div class="review-field__value" style="font-weight: normal;">{{ $slip->purpose ?? '&mdash;' }}</div>
            </div>

            <div class="review-section-label">Signatories</div>

            <div class="review-field">
                <div class="review-field__label">Approved By</div>
                <div class="review-field__value {{ $slip->approved_by ? '' : 'review-field__value--muted' }}">
                    {{ $slip->approved_by ?? 'Not specified by driver' }}
                </div>
            </div>
            <div class="review-field">
                <div class="review-field__label">Issued By</div>
                <div class="review-field__value {{ $slip->issued_by ? '' : 'review-field__value--muted' }}">
                    {{ $slip->issued_by ?? '&mdash;' }}
                </div>
            </div>
        </div>
    </div>

    {{-- ===== RIGHT: ACTION PANEL ===== --}}
    <div class="action-panel">
        <div class="action-panel__header">
            <h3>Staff Action</h3>
            <p>Review the slip above, then approve or go back.</p>
        </div>
        <div class="action-panel__body">

            {{-- Requester info --}}
            <div class="requester-card">
                <div class="requester-card__label">Request submitted by</div>
                <div class="requester-card__name">{{ $slip->creator?->name ?? $slip->issued_by ?? 'Unknown' }}</div>
                <div class="requester-card__role">Driver</div>
                <div class="requester-card__date">Submitted: {{ $slip->created_at?->format('M d, Y \u00b7 h:i A') ?? '&mdash;' }}</div>
            </div>

            @if($slip->isPending())
            {{-- Approve form --}}
            <form method="POST" action="{{ route('fuel.withdrawal-slip.approve', $slip->fuel_withdrawal_slip_id) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="action-btn-approve">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Approve This Slip
                </button>
            </form>

            <div class="review-notice">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                <span>Once approved, the driver will be able to use this slip in a fuel record and print it.</span>
            </div>

            @else
            <div style="padding:0.75rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:0.65rem;font-size:0.85rem;color:#166534;font-weight:600;text-align:center;margin-bottom:0.75rem;">
                &#10003; This slip has already been approved.
            </div>
            @endif

            <a href="{{ route('fuel.withdrawal-slip.index') }}" class="action-btn-back">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Withdrawal Slips
            </a>
        </div>
    </div>
</div>
@endsection
