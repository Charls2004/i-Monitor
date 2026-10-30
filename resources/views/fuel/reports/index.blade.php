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

<div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200 mb-6">
    <div class="mb-4">
        <h3 class="text-sm font-semibold text-gray-800 uppercase tracking-wide">Filter Reports</h3>
    </div>
    <form id="fuelReportFilters" method="GET" action="{{ route('fuel.reports.index') }}" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="flex flex-col">
                <label class="text-xs font-medium text-gray-700 mb-1">Year</label>
                <select name="year" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All</option>
                    @for($y = now()->year; $y >= 2020; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="flex flex-col">
                <label class="text-xs font-medium text-gray-700 mb-1">Month</label>
                <select name="month" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Months</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ (int) $month === $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                    @endfor
                </select>
            </div>
            <div class="flex flex-col">
                <label class="text-xs font-medium text-gray-700 mb-1">Category</label>
                <select name="category" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $category == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col">
                <label class="text-xs font-medium text-gray-700 mb-1">Type</label>
                <select name="type" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Types</option>
                    <option value="vehicle" {{ $type === 'vehicle' ? 'selected' : '' }}>Vehicles Only</option>
                    <option value="machinery" {{ $type === 'machinery' ? 'selected' : '' }}>Machinery Only</option>
                </select>
            </div>
        </div>

        <div class="pt-4 mt-4 border-t border-gray-100 flex flex-col sm:flex-row justify-end gap-3">
            <a href="{{ route('fuel.reports.index') }}" class="maint-btn-cancel w-full sm:w-auto text-center justify-center flex items-center">Clear Filters</a>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm flex flex-col">
        <span class="text-xs text-gray-500 uppercase font-semibold">Total Liters</span>
        <span id="fuelTotalLiters" class="text-2xl font-bold text-blue-600 mt-1">{{ number_format($totals['liters'], 2) }} L</span>
    </div>
    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm flex flex-col">
        <span class="text-xs text-gray-500 uppercase font-semibold">Total Expenses</span>
        <span id="fuelTotalExpense" class="text-2xl font-bold text-green-600 mt-1">₱{{ number_format($totals['expense'], 2) }}</span>
    </div>
    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm flex flex-col">
        <span class="text-xs text-gray-500 uppercase font-semibold">Average Price / L</span>
        <span id="fuelAveragePrice" class="text-2xl font-bold text-gray-900 mt-1">₱{{ number_format($totals['avg_price'], 2) }}</span>
    </div>
    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm flex flex-col">
        <span class="text-xs text-gray-500 uppercase font-semibold">Transactions (C / I)</span>
        <span id="fuelTransactions" class="text-2xl font-bold text-gray-900 mt-1">{{ $totals['count'] }} <span class="text-sm font-normal text-gray-500 ml-1">({{ $totals['complete_count'] }} / {{ $totals['incomplete_count'] }})</span></span>
    </div>
</div>

<div id="fuelReportPreviewCard" class="maint-table-card mb-6">
    @include('fuel.reports._monthly-preview', ['report' => $report])
</div>

<style>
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
        document.getElementById('fuelTransactions').innerHTML = totals.count + ' <span class="text-sm font-normal text-gray-500 ml-1">(' + totals.complete_count + ' / ' + totals.incomplete_count + ')</span>';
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
