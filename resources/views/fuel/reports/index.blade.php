@extends('layouts.app')
@section('title', 'Fuel Reports')

@section('content')
<div class="im-page-header mb-6 flex flex-col md:flex-row md:items-center justify-between">
    <div class="im-page-header__intro mb-4 md:mb-0">
        <h2 class="text-2xl font-bold text-gray-900">Fuel Summary Reports</h2>
        <p class="text-sm text-gray-500">Monthly fuel usage and expenses grouped by asset and category.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <button id="fuelExcelDownload" type="button" class="maint-btn-submit flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3v-1m-4-4-4 4m0 0-4-4m4 4V4"/></svg>
            <span>Download Excel</span>
        </button>
    </div>
</div>

<div class="fuel-report-filter-card mb-4">
    <div class="fuel-report-filter-heading">
        <h3>Filter Reports</h3>
    </div>
    <form id="fuelReportFilters" method="GET" action="{{ route('fuel.reports.index') }}">
        <div class="fuel-report-filter-grid">
            <div class="fuel-report-filter-field">
                <label for="fuelReportYear">Year</label>
                <select id="fuelReportYear" name="year">
                    <option value="">All</option>
                    @for($y = now()->year; $y >= 2020; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="fuel-report-filter-field">
                <label for="fuelReportMonth">Month</label>
                <select id="fuelReportMonth" name="month">
                    <option value="">All Months</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ (int) $month === $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                    @endfor
                </select>
            </div>
            <div class="fuel-report-filter-field">
                <label for="fuelReportCategory">Category</label>
                <select id="fuelReportCategory" name="category">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $category == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fuel-report-filter-field">
                <label for="fuelReportType">Type</label>
                <select id="fuelReportType" name="type">
                    <option value="">All Types</option>
                    <option value="vehicle" {{ $type === 'vehicle' ? 'selected' : '' }}>Vehicles Only</option>
                    <option value="machinery" {{ $type === 'machinery' ? 'selected' : '' }}>Machinery Only</option>
                </select>
            </div>
        </div>
    </form>
</div>

<div class="fuel-report-summary-grid mb-6">
    <div class="fuel-report-summary-card">
        <span class="fuel-report-summary-label">Total Liters</span>
        <span id="fuelTotalLiters" class="fuel-report-summary-value">{{ number_format($totals['liters'], 2) }} L</span>
    </div>
    <div class="fuel-report-summary-card">
        <span class="fuel-report-summary-label">Total Expenses</span>
        <span id="fuelTotalExpense" class="fuel-report-summary-value">₱{{ number_format($totals['expense'], 2) }}</span>
    </div>
    <div class="fuel-report-summary-card">
        <span class="fuel-report-summary-label">Average Price / L</span>
        <span id="fuelAveragePrice" class="fuel-report-summary-value">₱{{ number_format($totals['avg_price'], 2) }}</span>
    </div>
    <div class="fuel-report-summary-card">
        <span class="fuel-report-summary-label">Transactions (C / I)</span>
        <span id="fuelTransactions" class="fuel-report-summary-value">{{ $totals['count'] }} <span class="fuel-report-summary-detail">({{ $totals['complete_count'] }} / {{ $totals['incomplete_count'] }})</span></span>
    </div>
</div>

<div id="fuelReportPreviewCard" class="maint-table-card mb-6">
    @include('fuel.reports._monthly-preview', ['report' => $report])
</div>

<style>
.fuel-report-filter-card { padding: 1rem; border: 1px solid #b8cde4; border-radius: .65rem; background: #f1f6fc; box-shadow: 0 1px 3px rgba(30,58,95,.1); }
.fuel-report-filter-heading { margin-bottom: .8rem; }
.fuel-report-filter-heading h3 { color: #1e3a5f; font-size: .8rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
.fuel-report-filter-grid, .fuel-report-summary-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; }
.fuel-report-filter-field { display: flex; align-items: center; gap: .5rem; min-width: 0; }
.fuel-report-filter-field label { flex: none; color: #1e3a5f; font-size: .75rem; font-weight: 700; white-space: nowrap; }
.fuel-report-filter-field select { min-width: 0; width: 100%; border: 1px solid #a9c2df; border-radius: .4rem; background: #fff; color: #1e3a5f; padding: .5rem .65rem; font-size: .8rem; box-shadow: 0 1px 2px rgba(30,58,95,.08); }
.fuel-report-filter-field select:focus { border-color: #2563a0; outline: 2px solid #8bb8e7; outline-offset: 1px; }
.fuel-report-summary-card { display: flex; flex-direction: column; padding: .9rem 1rem; border: 1px solid #b8cde4; border-radius: .6rem; background: #f5f9fe; box-shadow: 0 1px 3px rgba(30,58,95,.08); }
.fuel-report-summary-label { color: #456484; font-size: .7rem; font-weight: 700; text-transform: uppercase; }
.fuel-report-summary-value { margin-top: .25rem; color: #1e3a5f; font-size: 1.4rem; line-height: 1.25; font-weight: 800; font-variant-numeric: tabular-nums; }
.fuel-report-summary-detail { color: #5d7896; font-size: .8rem; font-weight: 500; white-space: nowrap; }
@media (max-width: 900px) { .fuel-report-filter-grid, .fuel-report-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 560px) { .fuel-report-filter-grid, .fuel-report-summary-grid { grid-template-columns: minmax(0, 1fr); } }
.fuel-report-preview { background: #fff; }
.fuel-report-tabs { display: flex; gap: .35rem; padding: .85rem 1rem; border-bottom: 1px solid #e5e7eb; }
.fuel-report-tab { border: 1px solid #cbd5e1; border-radius: .45rem; background: #fff; color: #475569; padding: .45rem .9rem; font-size: .78rem; font-weight: 700; transition: .15s ease; }
.fuel-report-tab:hover { border-color: #2563eb; color: #1d4ed8; }
.fuel-report-tab.is-active { border-color: #1d4ed8; background: #1d4ed8; color: #fff; }
.fuel-report-title { background: #f2df00; color: #111827; padding: .7rem 1rem; text-align: center; font-weight: 800; font-size: .95rem; letter-spacing: .025em; }
.fuel-report-table-scroll { max-height: 70vh; overflow: auto; position: relative; }
.fuel-report-table { width: max-content; min-width: 100%; border-collapse: separate; border-spacing: 0; table-layout: fixed; font-size: .75rem; }
.fuel-report-table th, .fuel-report-table td { min-width: 7.4rem; padding: .55rem .65rem; border-right: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1; background: #fff; vertical-align: middle; }
.fuel-report-table th { position: sticky; top: 0; z-index: 5; background: #eaf0f7; color: #334155; text-align: center; text-transform: uppercase; font-size: .68rem; white-space: nowrap; }
.fuel-report-table .fuel-report-asset-col { position: sticky; left: 0; z-index: 3; width: 17rem; min-width: 17rem; max-width: 17rem; }
.fuel-report-table .fuel-report-unit-col { position: sticky; left: 17rem; z-index: 3; width: 5.5rem; min-width: 5.5rem; max-width: 5.5rem; text-align: center; }
.fuel-report-table thead .fuel-report-asset-col, .fuel-report-table thead .fuel-report-unit-col { z-index: 7; background: #eaf0f7; }
.fuel-report-category-row td { position: static !important; background: #f2df00 !important; color: #111827; font-weight: 800; text-transform: uppercase; letter-spacing: .02em; }
.fuel-report-asset-name { display: block; color: #111827; font-weight: 700; overflow-wrap: anywhere; }
.fuel-report-asset-detail { display: block; color: #64748b; font-size: .68rem; margin-top: .1rem; overflow-wrap: anywhere; }
.fuel-report-value { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.fuel-report-total-row td { background: #f8fafc; font-weight: 800; }
.fuel-report-grand-total { display: flex; justify-content: space-between; gap: 1rem; padding: .8rem 1rem; border-top: 1px solid #cbd5e1; color: #b91c1c; font-size: .78rem; font-weight: 800; }
.fuel-report-grand-total strong { white-space: nowrap; font-variant-numeric: tabular-nums; }
.fuel-report-note, .fuel-report-uncategorized-note { color: #64748b; font-size: .72rem; padding: .75rem 1rem 0; }
.fuel-report-note { padding-bottom: .85rem; }
.fuel-report-empty { display: flex; min-height: 15rem; flex-direction: column; align-items: center; justify-content: center; gap: .75rem; padding: 2rem; color: #64748b; text-align: center; }
.fuel-report-empty svg { width: 2.5rem; height: 2.5rem; color: #94a3b8; }
.fuel-report-loading { min-height: 22rem; padding: 1rem; }
.fuel-report-loading__bar { height: 2rem; margin-bottom: .65rem; border-radius: .35rem; background: linear-gradient(90deg, #edf2f7 25%, #f8fafc 50%, #edf2f7 75%); background-size: 200% 100%; animation: fuel-report-shimmer 1.2s infinite; }
.fuel-report-loading__bar:first-child { height: 3rem; background-color: #f2df00; }
.fuel-report-spinner { width: 1rem; height: 1rem; margin-right: .4rem; border: 2px solid rgba(255,255,255,.45); border-top-color: #fff; border-radius: 50%; animation: fuel-report-spin .7s linear infinite; }
@keyframes fuel-report-shimmer { to { background-position: -200% 0; } }
@keyframes fuel-report-spin { to { transform: rotate(360deg); } }
@media (max-width: 640px) {
    .fuel-report-table .fuel-report-asset-col { width: 13rem; min-width: 13rem; max-width: 13rem; }
    .fuel-report-table .fuel-report-unit-col { left: 13rem; width: 4.5rem; min-width: 4.5rem; max-width: 4.5rem; }
    .fuel-report-grand-total { flex-direction: column; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('fuelReportFilters');
    const previewCard = document.getElementById('fuelReportPreviewCard');
    const excelButton = document.getElementById('fuelExcelDownload');
    let activeMetric = 'liters';
    let activeRequest = null;

    const buildParams = () => new URLSearchParams(new FormData(form));
    const number = value => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value || 0));

    function applyMetric(metric) {
        activeMetric = metric;
        previewCard.querySelectorAll('[data-report-metric]').forEach(button => {
            const selected = button.dataset.reportMetric === metric;
            button.classList.toggle('is-active', selected);
            button.setAttribute('aria-selected', selected ? 'true' : 'false');
        });
        previewCard.querySelectorAll('[data-report-unit]').forEach(cell => cell.textContent = 'LTRS');
        previewCard.querySelectorAll('.fuel-report-value').forEach(cell => cell.textContent = cell.dataset[metric] || '');

        const label = previewCard.querySelector('[data-grand-label]');
        const value = previewCard.querySelector('[data-grand-value]');
        if (label) label.textContent = label.dataset[metric + 'Label'];
        if (value) value.textContent = value.dataset[metric] || '0.00';
    }

    function loadingMarkup() {
        return '<div class="fuel-report-loading" role="status" aria-label="Loading fuel report">' +
            '<div class="fuel-report-loading__bar"></div>'.repeat(8) + '</div>';
    }

    function updateSummary(totals) {
        document.getElementById('fuelTotalLiters').textContent = number(totals.liters) + ' L';
        document.getElementById('fuelTotalExpense').textContent = '₱' + number(totals.expense);
        document.getElementById('fuelAveragePrice').textContent = '₱' + number(totals.avg_price);
        document.getElementById('fuelTransactions').innerHTML = totals.count + ' <span class="fuel-report-summary-detail">(' + totals.complete_count + ' / ' + totals.incomplete_count + ')</span>';
    }

    previewCard.addEventListener('click', function (event) {
        const tab = event.target.closest('[data-report-metric]');
        if (tab) applyMetric(tab.dataset.reportMetric);
    });

    async function refreshReport() {
        activeRequest?.abort();
        activeRequest = new AbortController();
        const params = buildParams();
        previewCard.innerHTML = loadingMarkup();

        try {
            const response = await fetch(@json(route('fuel.reports.preview')) + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeRequest.signal
            });
            if (!response.ok) throw new Error('The report could not be loaded.');
            const data = await response.json();
            previewCard.innerHTML = data.html;
            updateSummary(data.totals);
            applyMetric(activeMetric);
            history.replaceState({}, '', @json(route('fuel.reports.index')) + '?' + params.toString());
        } catch (error) {
            if (error.name === 'AbortError') return;
            previewCard.innerHTML = '<div class="fuel-report-empty" role="alert"><p>We could not load the fuel report. Please try again.</p></div>';
            window.showToast?.(error.message || 'The report could not be loaded.', 'error');
        }
    }

    form.addEventListener('change', function (event) {
        if (event.target.matches('select')) refreshReport();
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        refreshReport();
    });

    excelButton.addEventListener('click', async function () {
        const params = buildParams();
        const original = excelButton.innerHTML;
        excelButton.disabled = true;
        excelButton.innerHTML = '<span class="fuel-report-spinner" aria-hidden="true"></span><span>Generating...</span>';

        try {
            const response = await fetch(@json(route('fuel.reports.excel')) + '?' + params.toString(), {
                headers: { 'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }
            });
            if (!response.ok) throw new Error('The Excel report could not be generated.');
            const blob = await response.blob();
            const disposition = response.headers.get('Content-Disposition') || '';
            const match = disposition.match(/filename\*?=(?:UTF-8''|\")?([^\";]+)/i);
            const filename = match ? decodeURIComponent(match[1].replace(/\"/g, '')) : 'Monthly-Fuel-Consumption.xlsx';
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        } catch (error) {
            window.showToast?.(error.message || 'The Excel report could not be generated.', 'error');
        } finally {
            excelButton.disabled = false;
            excelButton.innerHTML = original;
        }
    });
});
</script>
@endsection
