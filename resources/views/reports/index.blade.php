@extends('layouts.app')
@section('title', 'Reports')

@section('content')
{{-- Navy page header — matches Dashboard design system --}}
<div class="im-navy-page-header mb-6" @if(auth()->user()->hasRole('admin')) style="background: var(--im-navy-start);" @endif>
    <div>
        <h2 class="im-navy-page-header__title">{{ auth()->user()->hasRole('admin') ? 'Fleet Reports' : 'Reports Generation' }}</h2>
        <p class="im-navy-page-header__sub">{{ auth()->user()->hasRole('admin') ? 'Review fleet readiness, document compliance, and operating costs.' : 'Export fleet data and metrics to Excel or preview records.' }}</p>
    </div>
    <div class="im-header-date flex-shrink-0">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
        </svg>
        <span>{{ now()->format('l, F j, Y') }}</span>
    </div>
</div>

@if(auth()->user()->hasRole('admin') && $overview)
<style>
    .report-overview { width:100%; margin-bottom:1.5rem; }
    .report-overview .report-overview__toolbar { background:var(--im-navy-start); }
    .report-overview .report-overview__toolbar h3 { color:#fff; }
    .report-overview .report-overview__toolbar p { color:#cbd5e1; }
    .report-overview .maint-btn-submit { background:#2563eb; }
    .report-overview .maint-btn-submit:hover { background:#1d4ed8; }
    .report-overview .maint-panel-card__body { background:#f8fafc; }
    .report-overview__toolbar { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
    .report-overview__actions { display:flex; align-items:end; gap:.75rem; flex-wrap:wrap; }
    .report-overview__actions .maint-field__label { color:#fff; }
    .report-overview__cards { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1rem; margin-top:1.25rem; }
    .report-stat { border:1px solid #e2e8f0; border-left:4px solid var(--im-navy-start); border-radius:10px; padding:1rem; background:#fff; box-shadow:0 2px 5px rgba(15,23,42,.05); }
    .report-stat__label { color:#64748b; font-size:.72rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; }
    .report-stat__value { color:#102a4c; font-size:1.65rem; font-weight:800; line-height:1.2; margin-top:.35rem; }
    .report-stat__meta { color:#64748b; font-size:.75rem; margin-top:.35rem; }
    .report-visuals { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem; margin-top:1rem; }
    .report-chart { min-width:0; border:1px solid #e2e8f0; border-radius:10px; padding:1rem; background:#fff; }
    .report-chart--wide { grid-column:1/-1; }
    .report-chart__title { color:#102a4c; font-size:.9rem; font-weight:800; margin-bottom:1rem; }
    .report-bar-row { display:grid; grid-template-columns:minmax(105px,1fr) 3fr 36px; gap:.65rem; align-items:center; margin:.65rem 0; font-size:.75rem; color:#475569; }
    .report-bar-track { height:9px; border-radius:99px; background:#e8eef6; overflow:hidden; }
    .report-bar-fill { height:100%; border-radius:99px; background:#2563eb; }
    .report-trend { display:grid; grid-template-columns:repeat(6,minmax(60px,1fr)); gap:.75rem; align-items:end; height:150px; }
    .report-trend__month { display:flex; flex-direction:column; align-items:center; justify-content:flex-end; height:100%; gap:.35rem; }
    .report-trend__bars { display:flex; gap:4px; align-items:end; height:110px; }
    .report-trend__bar { width:12px; border-radius:4px 4px 0 0; }
    .report-trend__bar--maintenance { background:#2563eb; }
    .report-trend__bar--fuel { background:#60a5fa; }
    .report-trend__label { font-size:.68rem; color:#64748b; }
    .report-legend { display:flex; gap:1rem; color:#64748b; font-size:.7rem; margin-top:.75rem; }
    .report-legend i { display:inline-block; width:8px; height:8px; border-radius:2px; margin-right:.3rem; }
    .report-note { color:#475569; font-size:.8rem; margin:.75rem 0 0; line-height:1.6; }
    .report-table-wrap { overflow-x:auto; }
    .report-table { width:100%; border-collapse:collapse; font-size:.8rem; }
    .report-table caption { text-align:left; color:#64748b; padding-bottom:.75rem; }
    .report-table th { text-align:left; background:#eff6ff; color:var(--im-navy-start); font-weight:700; }
    .report-table th, .report-table td { padding:.75rem; border-bottom:1px solid #e2e8f0; }
    .report-table .report-number { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .report-table tfoot { font-weight:700; color:var(--im-navy-start); }
    @media(max-width:900px){.report-overview__cards{grid-template-columns:repeat(2,minmax(0,1fr));}.report-visuals{grid-template-columns:1fr}.report-chart--wide{grid-column:auto}}
    @media(max-width:520px){.report-overview__cards{grid-template-columns:1fr}.report-overview__actions{width:100%}.report-overview__actions .maint-field{flex:1}.report-trend{overflow-x:auto;justify-content:start}}
</style>

<section class="maint-panel-card report-overview" aria-labelledby="generalized-report-title">
    <div class="maint-panel-card__header report-overview__toolbar">
        <div>
            <h3 id="generalized-report-title" class="text-lg font-semibold">Fleet Performance Summary</h3>
            <p class="text-sm text-gray-500">Consolidated fleet, compliance, maintenance, and fuel performance for {{ $overview['periodLabel'] }}.</p>
        </div>
        <form method="GET" action="{{ route('reports.index') }}" class="report-overview__actions">
            <div class="maint-field">
                <label for="overview-period" class="maint-field__label">Summary Period</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select id="overview-period" name="overview_period" onchange="this.form.submit()">
                        <option value="monthly" @selected($overviewPeriod === 'monthly')>Monthly</option>
                        <option value="quarterly" @selected($overviewPeriod === 'quarterly')>Quarterly</option>
                        <option value="yearly" @selected($overviewPeriod === 'yearly')>Yearly</option>
                        <option value="all" @selected($overviewPeriod === 'all')>All Time</option>
                    </select>
                </div>
            </div>
            <a href="{{ route('reports.general.pdf', ['period' => $overviewPeriod]) }}" class="maint-btn-submit" aria-label="Download generalized report as PDF">
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M5 20h14"/></svg>
                Download PDF
            </a>
        </form>
    </div>
    <div class="maint-panel-card__body">
        <p class="report-note">Maintenance and fuel totals cover <strong>{{ $overview['periodLabel'] }}</strong>. Fleet and compliance figures show the current records. Generated {{ $overview['generatedAt']->format('M d, Y, g:i A') }}.</p>
        <div class="report-overview__cards">
            <article class="report-stat"><div class="report-stat__label">Fleet</div><div class="report-stat__value">{{ number_format($overview['fleet']['total']) }}</div><div class="report-stat__meta">{{ $overview['fleet']['serviceable'] }} serviceable · {{ $overview['fleet']['unserviceable'] }} unserviceable</div></article>
            <article class="report-stat"><div class="report-stat__label">Maintenance cost</div><div class="report-stat__value">₱{{ number_format($overview['maintenance']['cost'], 2) }}</div><div class="report-stat__meta">{{ $overview['maintenance']['completed'] }} completed · {{ $overview['maintenance']['unpaid'] }} unpaid</div></article>
            <article class="report-stat"><div class="report-stat__label">Fuel consumed</div><div class="report-stat__value">{{ number_format($overview['fuel']['liters'], 2) }} L</div><div class="report-stat__meta">₱{{ number_format($overview['fuel']['cost'], 2) }} recorded expense</div></article>
            <article class="report-stat"><div class="report-stat__label">Documents needing attention</div><div class="report-stat__value">{{ array_sum($overview['compliance']) }}</div><div class="report-stat__meta">Registration and insurance documents expired or due within one month</div></article>
        </div>

        <div class="report-visuals">
            <article class="report-chart report-chart--wide">
                <h4 class="report-chart__title">Registration and insurance compliance</h4>
                <div class="report-table-wrap">
                    <table class="report-table">
                        <caption>Current documents requiring attention; a vehicle may appear in both document categories.</caption>
                        <thead><tr><th scope="col">Document</th><th scope="col" class="report-number">Expired</th><th scope="col" class="report-number">Due within one month</th><th scope="col" class="report-number">Total requiring attention</th></tr></thead>
                        <tbody>
                            <tr><th scope="row">Registration</th><td class="report-number">{{ $overview['compliance']['registrationExpired'] }}</td><td class="report-number">{{ $overview['compliance']['registrationDueSoon'] }}</td><td class="report-number">{{ $overview['compliance']['registrationExpired'] + $overview['compliance']['registrationDueSoon'] }}</td></tr>
                            <tr><th scope="row">Insurance</th><td class="report-number">{{ $overview['compliance']['insuranceExpired'] }}</td><td class="report-number">{{ $overview['compliance']['insuranceDueSoon'] }}</td><td class="report-number">{{ $overview['compliance']['insuranceExpired'] + $overview['compliance']['insuranceDueSoon'] }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </article>
            <article class="report-chart">
                <h4 class="report-chart__title">Fleet by vehicle type</h4>
                @foreach($overview['vehicleTypes'] as $label => $item)
                    <div class="report-bar-row"><span>{{ $label }}</span><div class="report-bar-track"><div class="report-bar-fill" style="width:{{ $item['percent'] }}%"></div></div><strong>{{ $item['count'] }}</strong></div>
                @endforeach
            </article>
            <article class="report-chart">
                <h4 class="report-chart__title">Top assigned offices / departments</h4>
                @forelse($overview['departments'] as $label => $item)
                    <div class="report-bar-row"><span title="{{ $label }}">{{ \Illuminate\Support\Str::limit($label, 22) }}</span><div class="report-bar-track"><div class="report-bar-fill" style="width:{{ $item['percent'] }}%"></div></div><strong>{{ $item['count'] }}</strong></div>
                @empty
                    <p class="text-sm text-gray-500">No assigned vehicle data.</p>
                @endforelse
            </article>
            <article class="report-chart report-chart--wide">
                <h4 class="report-chart__title">Six-month operating cost trend</h4>
                <p class="report-note">The latest six calendar months, including the current month, regardless of the summary period.</p>
                <div class="report-trend" aria-hidden="true">
                    @foreach($overview['monthlyTrend'] as $month)
                        <div class="report-trend__month" title="Maintenance: ₱{{ number_format($month['maintenance'], 2) }}; Fuel: ₱{{ number_format($month['fuel'], 2) }}">
                            <div class="report-trend__bars"><span class="report-trend__bar report-trend__bar--maintenance" style="height:{{ $month['maintenancePercent'] }}%"></span><span class="report-trend__bar report-trend__bar--fuel" style="height:{{ $month['fuelPercent'] }}%"></span></div>
                            <span class="report-trend__label">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="report-legend"><span><i style="background:#2563eb"></i>Maintenance</span><span><i style="background:#60a5fa"></i>Fuel</span></div>
                <div class="report-table-wrap mt-4">
                    <table class="report-table">
                        <caption>Recorded monthly operating costs in Philippine pesos.</caption>
                        <thead><tr><th scope="col">Month</th><th scope="col" class="report-number">Maintenance</th><th scope="col" class="report-number">Fuel</th><th scope="col" class="report-number">Combined cost</th></tr></thead>
                        <tbody>
                            @foreach($overview['monthlyTrend'] as $month)
                                <tr><th scope="row">{{ $month['label'] }}</th><td class="report-number">&#8369;{{ number_format($month['maintenance'], 2) }}</td><td class="report-number">&#8369;{{ number_format($month['fuel'], 2) }}</td><td class="report-number">&#8369;{{ number_format($month['maintenance'] + $month['fuel'], 2) }}</td></tr>
                            @endforeach
                        </tbody>
                        <tfoot><tr><th scope="row">Six-month total</th><td class="report-number">&#8369;{{ number_format($overview['monthlyTrend']->sum('maintenance'), 2) }}</td><td class="report-number">&#8369;{{ number_format($overview['monthlyTrend']->sum('fuel'), 2) }}</td><td class="report-number">&#8369;{{ number_format($overview['monthlyTrend']->sum('maintenance') + $overview['monthlyTrend']->sum('fuel'), 2) }}</td></tr></tfoot>
                    </table>
                </div>
            </article>
        </div>
    </div>
</section>
@endif


@unless(auth()->user()->hasRole('admin'))
<div class="maint-panel-card max-w-4xl">
    <div class="maint-panel-card__header flex items-center space-x-3">
    <div class="maint-form-card__icon" aria-hidden="true">
        <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
    </div>
    <div>
        <h3 class="text-lg font-semibold">Report Settings</h3>
        <p class="text-sm text-gray-500">Choose report type and period, then download or preview.</p>
    </div>
</div>

    <div class="maint-panel-card__body">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="maint-field">
                <label class="maint-field__label">Report Type</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select id="report-type" onchange="setReportPeriodForType()">
                    @if(auth()->user()->hasRole('admin'))
                        <option value="vehicle">Vehicles List</option>
                        <option value="registration">LTO Registrations</option>
                        <option value="insurance">Insurance Policies</option>
                        <option value="maintenance">Maintenance Logs</option>
                        <option value="expense">Expense Reports</option>
                        <option value="all">All Types (Multi-sheet Excel)</option>
                    @elseif(auth()->user()->hasRole('staff1'))
                        <option value="vehicle">Vehicles List</option>
                        <option value="driver">Registration Due Report</option>
                        <option value="insurance_due">Insurance Due Report</option>
                        <option value="registration">LTO Registrations</option>
                        <option value="insurance">Insurance Policies</option>
                    @elseif(auth()->user()->hasRole('staff2'))
                        <option value="maintenance">Maintenance Logs</option>
                        <option value="expense">Expense Reports</option>
                    @endif
                    </select>
                </div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Reporting Period</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select id="report-period" onchange="previewReport()">
                        <option value="monthly">Monthly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="yearly" selected>Yearly</option>
                        <option value="all">All Time</option>
                    </select>
                </div>
            </div>
            
            <div class="maint-field" id="vehicle-category-field">
                <label class="maint-field__label">Vehicle Category</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select id="vehicle-category" onchange="previewReport()">
                        <option value="all">All Type of Vehicle</option>
                        <option value="motorcycle">Motorcycle</option>
                        <option value="four_wheels">Four-Wheel</option>
                        <option value="floater">Heavy Equipment / Floater</option>
                    </select>
                </div>
            </div>

            <div class="maint-field" id="vehicle-sort-field">
                <label class="maint-field__label">Sort Vehicles By</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select id="vehicle-sort" onchange="previewReport()">
                        <option value="file_no">File No.</option>
                        <option value="model">Model</option>
                        <option value="plate_number">Plate No.</option>
                        <option value="registration_due">Registration Due Date</option>
                        <option value="insurance_due">Insurance Expiry / Due Date</option>
                        <option value="office_department">Office / Department</option>
                    </select>
                </div>
            </div>
        </div>

        <p id="due-report-window-hint" class="hidden text-sm text-gray-500 mb-4">Due reports show only the latest document per vehicle, when it expires or was issued within the selected calendar month, quarter, or year. Remarks show renewal status. A record can count in both totals if issued and expiring in the same period.</p>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <button type="button" onclick="generateReport()" class="maint-btn-submit w-full sm:w-auto">
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Download Excel Report
            </button>
            <label id="vehicle-unserviceable-field" for="include-unserviceable" class="hidden inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700">
                <input id="include-unserviceable" type="checkbox" onchange="previewReport()" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Include unserviceable</span>
            </label>
            <label id="maintenance-unpaid-field" for="include-unpaid" class="hidden inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700">
                <input id="include-unpaid" type="checkbox" checked onchange="previewReport()" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Include unpaid requests</span>
            </label>
        </div>

        <div id="previewContainer" class="mt-8 hidden maint-form-section">
            <div class="flex justify-between items-center mb-4">
                <p class="maint-form-section__title mb-0">Data Preview</p>
                <span class="maint-badge maint-badge--info">Sample rows</span>
            </div>
            <div class="maint-table-card">
                <div class="maint-table-card__scroll overflow-x-auto w-full">
                    <table data-auto-refresh-table data-sticky-table="off" class="min-w-full divide-y divide-gray-200">
                        <thead id="previewHead"></thead>
                        <tbody id="previewBody" class="bg-white divide-y divide-gray-200 text-xs text-gray-600"></tbody>
                    </table>
                </div>
            </div>
            <p class="maint-field__hint text-center mt-3">Preview shows structure and first rows only.</p>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        previewReport();
    });

    function setReportPeriodForType() {
        const type = document.getElementById('report-type').value;
        const period = document.getElementById('report-period');
        const allTime = period.querySelector('option[value="all"]');
        allTime.hidden = type === 'driver' || type === 'insurance_due';
        if (type === 'driver' || type === 'insurance_due') period.value = 'quarterly';
        previewReport();
    }

    function generateReport() {
        const type = document.getElementById('report-type').value;
        const period = document.getElementById('report-period').value;
        const category = document.getElementById('vehicle-category').value;
        const sort = document.getElementById('vehicle-sort').value;
        const includeUnpaid = document.getElementById('include-unpaid').checked ? '1' : '0';
        const includeUnserviceable = document.getElementById('include-unserviceable').checked ? '1' : '0';
        window.location.href = `{{ url('/reports') }}/${type}?period=${period}&category=${category}&sort=${sort}&include_unpaid=${includeUnpaid}&include_unserviceable=${includeUnserviceable}`;
    }

    function appendPreviewMessage(target, message, className, colspan = 1) {
        const row = document.createElement('tr');
        const cell = document.createElement('th');
        cell.colSpan = colspan;
        cell.className = className;
        cell.textContent = message;
        row.appendChild(cell);
        target.replaceChildren(row);
    }

    function appendPreviewRows(target, rows, firstColumnClass = '', compact = false, blankMaintenanceReference = false) {
        rows.forEach(rowData => {
            const row = document.createElement('tr');
            row.className = 'hover:bg-gray-50/80';

            rowData.forEach((value, index) => {
                const cell = document.createElement('td');
                cell.className = `px-6 ${compact ? 'py-2' : 'py-3'} whitespace-nowrap ${index === 0 ? firstColumnClass : ''}`;
                const isEmptyFirstColumn = index === 0 && (value === null || value === '' || value === '-');

                if (blankMaintenanceReference && index === 0 && value === '') {
                    cell.textContent = '';
                } else if (isEmptyFirstColumn) {
                    const placeholder = document.createElement('span');
                    placeholder.className = 'text-gray-400';
                    placeholder.textContent = '-';
                    cell.appendChild(placeholder);
                } else {
                    cell.textContent = value ?? '-';
                }

                row.appendChild(cell);
            });

            target.appendChild(row);
        });
    }

    async function previewReport() {
        const type = document.getElementById('report-type').value;
        document.getElementById('due-report-window-hint').classList.toggle('hidden', type !== 'driver' && type !== 'insurance_due');
        const period = document.getElementById('report-period').value;
        const category = document.getElementById('vehicle-category').value;
        const sort = document.getElementById('vehicle-sort').value;
        const container = document.getElementById('previewContainer');
        const head = document.getElementById('previewHead');
        const body = document.getElementById('previewBody');
        const catField = document.getElementById('vehicle-category-field');
        const sortField = document.getElementById('vehicle-sort-field');
        const unpaidField = document.getElementById('maintenance-unpaid-field');
        
        if (type === 'vehicle') {
            catField.style.display = '';
            sortField.style.display = '';
        } else {
            catField.style.display = 'none';
            sortField.style.display = 'none';
        }
        unpaidField.classList.toggle('hidden', type !== 'maintenance');
        document.getElementById('vehicle-unserviceable-field').classList.toggle('hidden', type !== 'vehicle');

        container.classList.remove('hidden');
        head.innerHTML = '<tr><th class="px-6 py-4 text-center text-sm text-gray-400">Loading preview…</th></tr>';
        body.innerHTML = '';

        try {
            const includeUnpaid = document.getElementById('include-unpaid').checked ? '1' : '0';
            const includeUnserviceable = document.getElementById('include-unserviceable').checked ? '1' : '0';
            const response = await fetch(`{{ url('/reports/preview') }}/${type}?period=${period}&category=${category}&sort=${sort}&include_unpaid=${includeUnpaid}&include_unserviceable=${includeUnserviceable}`);
            const data = await response.json();
            body.replaceChildren();

            if (data.grouped) {
                head.replaceChildren(); // Hide global head
                data.groups.forEach(group => {
                    const titleRow = document.createElement('tr');
                    const titleCell = document.createElement('td');
                    titleCell.colSpan = group.headings.length;
                    titleCell.className = 'px-6 py-3 text-left text-sm font-bold bg-gray-100 uppercase tracking-wider';
                    titleCell.textContent = group.title ?? '';
                    titleRow.appendChild(titleCell);
                    body.appendChild(titleRow);

                    const headerRow = document.createElement('tr');
                    group.headings.forEach((heading, index) => {
                        const headerCell = document.createElement('th');
                        headerCell.className = `px-6 py-2 text-left text-xs font-medium bg-gray-50 uppercase tracking-wider ${index === 0 ? 'min-w-[100px] whitespace-nowrap' : ''}`;
                        headerCell.textContent = heading ?? '';
                        headerRow.appendChild(headerCell);
                    });
                    body.appendChild(headerRow);

                    if (group.rows.length === 0) {
                        const emptyRow = document.createElement('tr');
                        const emptyCell = document.createElement('td');
                        emptyCell.colSpan = group.headings.length;
                        emptyCell.className = 'px-6 py-6 text-center text-gray-500';
                        emptyCell.textContent = 'No records found.';
                        emptyRow.appendChild(emptyCell);
                        body.appendChild(emptyRow);
                    } else {
                        appendPreviewRows(body, group.rows, 'min-w-[100px]', true);
                    }
                });
            } else {
                const firstColumnClass = data.fileNoColumn ? 'min-w-[100px] whitespace-nowrap' : '';
                const headerRow = document.createElement('tr');
                data.headings.forEach((heading, index) => {
                    const headerCell = document.createElement('th');
                    headerCell.className = `px-6 py-3 text-left text-xs font-medium uppercase tracking-wider ${index === 0 ? firstColumnClass : ''}`;
                    headerCell.textContent = heading ?? '';
                    headerRow.appendChild(headerCell);
                });
                head.replaceChildren(headerRow);

                if (data.rows.length === 0) {
                    const emptyRow = document.createElement('tr');
                    const emptyCell = document.createElement('td');
                    emptyCell.colSpan = data.headings.length;
                    emptyCell.className = 'px-6 py-10 text-center text-gray-500';
                    emptyCell.textContent = 'No records found.';
                    emptyRow.appendChild(emptyCell);
                    body.appendChild(emptyRow);
                } else {
                    appendPreviewRows(body, data.rows, firstColumnClass, false, type === 'maintenance');
                }
                if ((type === 'driver' || type === 'insurance_due') && data.totals) {
                    appendPreviewRows(body, [
                        ['', '', '', '', 'Total of Vehicles', data.totals.vehicles],
                        ['', '', '', '', 'Total document records', data.totals.records],
                        ['', '', '', '', 'Issued / renewed records', data.totals.renewed],
                        ['', '', '', '', 'Expiring / expired records', data.totals.due],
                    ]);
                }
            }
        } catch (error) {
            appendPreviewMessage(head, 'Failed to load preview.', 'px-6 py-4 text-center text-sm text-red-500');
            body.replaceChildren();
        }
    }
</script>
@endunless
@endsection
