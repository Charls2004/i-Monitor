@extends('layouts.app')
@section('title', 'Reports')

@section('content')
{{-- Navy page header — matches Dashboard design system --}}
<div class="im-navy-page-header mb-6">
    <div>
        <h2 class="im-navy-page-header__title">Reports Generation</h2>
        <p class="im-navy-page-header__sub">Export fleet data and metrics to Excel or preview records.</p>
    </div>
    <div class="im-header-date flex-shrink-0">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
        </svg>
        <span>{{ now()->format('l, F j, Y') }}</span>
    </div>
</div>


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
                    <select id="report-type" onchange="previewReport()">
                    @if(auth()->user()->hasRole('admin'))
                        <option value="vehicle">Vehicles List</option>
                        <option value="registration">LTO Registrations</option>
                        <option value="insurance">Insurance Policies</option>
                        <option value="maintenance">Maintenance Logs</option>
                        <option value="expense">Expense Reports</option>
                        <option value="all">All Types (Multi-sheet Excel)</option>
                    @elseif(auth()->user()->hasRole('staff1'))
                        <option value="vehicle">Vehicles List</option>
                        <option value="registration">LTO Registrations</option>
                        <option value="insurance">Insurance Policies</option>
                        <option value="expense">Expense Reports</option>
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

        <button type="button" onclick="generateReport()" class="maint-btn-submit w-full md:w-auto">
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            Download Excel Report
        </button>

        <div id="previewContainer" class="mt-8 hidden maint-form-section">
            <div class="flex justify-between items-center mb-4">
                <p class="maint-form-section__title mb-0">Data Preview</p>
                <span class="maint-badge maint-badge--info">Sample rows</span>
            </div>
            <div class="maint-table-card">
                <div class="maint-table-card__scroll overflow-x-auto w-full">
                    <table class="min-w-full divide-y divide-gray-200">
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

    function generateReport() {
        const type = document.getElementById('report-type').value;
        const period = document.getElementById('report-period').value;
        const category = document.getElementById('vehicle-category').value;
        const sort = document.getElementById('vehicle-sort').value;
        window.location.href = `{{ url('/reports') }}/${type}?period=${period}&category=${category}&sort=${sort}`;
    }

    async function previewReport() {
        const type = document.getElementById('report-type').value;
        const period = document.getElementById('report-period').value;
        const category = document.getElementById('vehicle-category').value;
        const sort = document.getElementById('vehicle-sort').value;
        const container = document.getElementById('previewContainer');
        const head = document.getElementById('previewHead');
        const body = document.getElementById('previewBody');
        const catField = document.getElementById('vehicle-category-field');
        const sortField = document.getElementById('vehicle-sort-field');
        
        if (type === 'vehicle') {
            catField.style.display = '';
            sortField.style.display = '';
        } else {
            catField.style.display = 'none';
            sortField.style.display = 'none';
        }

        container.classList.remove('hidden');
        head.innerHTML = '<tr><th class="px-6 py-4 text-center text-sm text-gray-400">Loading preview…</th></tr>';
        body.innerHTML = '';

        try {
            const response = await fetch(`{{ url('/reports/preview') }}/${type}?period=${period}&category=${category}&sort=${sort}`);
            const data = await response.json();

            if (data.grouped) {
                let html = '';
                data.groups.forEach(group => {
                    html += `<tr><td colspan="${group.headings.length}" class="px-6 py-3 text-left text-sm font-bold bg-gray-100 uppercase tracking-wider">${group.title}</td></tr>`;
                    html += '<tr>' + group.headings.map((h, index) => `<th class="px-6 py-2 text-left text-xs font-medium bg-gray-50 uppercase tracking-wider ${index === 0 ? 'min-w-[100px] whitespace-nowrap' : ''}">${h}</th>`).join('') + '</tr>';
                    if (group.rows.length === 0) {
                        html += `<tr><td colspan="${group.headings.length}" class="px-6 py-6 text-center text-gray-500">No records found.</td></tr>`;
                    } else {
                        html += group.rows.map(row =>
                            '<tr class="hover:bg-gray-50/80">' + row.map((cell, index) => `<td class="px-6 py-2 whitespace-nowrap ${index === 0 ? 'min-w-[100px]' : ''}">${index === 0 && (cell === null || cell === '' || cell === '-') ? '<span class="text-gray-400">-</span>' : (cell ?? '-')}</td>`).join('') + '</tr>'
                        ).join('');
                    }
                });
                head.innerHTML = ''; // Hide global head
                body.innerHTML = html;
            } else {
                head.innerHTML = '<tr>' + data.headings.map((h, index) => `<th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider ${data.fileNoColumn && index === 0 ? 'min-w-[100px] whitespace-nowrap' : ''}">${h}</th>`).join('') + '</tr>';

                if (data.rows.length === 0) {
                    body.innerHTML = `<tr><td colspan="${data.headings.length}" class="px-6 py-10 text-center text-gray-500">No records found.</td></tr>`;
                } else {
                    body.innerHTML = data.rows.map(row =>
                        '<tr class="hover:bg-gray-50/80">' + row.map((cell, index) => `<td class="px-6 py-3 whitespace-nowrap ${data.fileNoColumn && index === 0 ? 'min-w-[100px]' : ''}">${data.fileNoColumn && index === 0 && (cell === null || cell === '' || cell === '-') ? '<span class="text-gray-400">-</span>' : (cell ?? '-')}</td>`).join('') + '</tr>'
                    ).join('');
                }
            }
        } catch (error) {
            head.innerHTML = '<tr><th class="px-6 py-4 text-center text-sm text-red-500">Failed to load preview.</th></tr>';
        }
    }
</script>
@endsection
