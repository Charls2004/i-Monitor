@extends('layouts.app')
@section('title', 'Reports')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">Reports Generation</h2>
    <p class="text-sm text-gray-500 mt-1">Export fleet data and metrics to Excel.</p>
</div>

<div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden max-w-4xl">
    <div class="p-6 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
        <h3 class="font-medium text-gray-900">Report Settings</h3>
    </div>
    
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Report Type</label>
                <select id="report-type" onchange="previewReport()" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border bg-white">
                    <option value="vehicle">Vehicles List</option>
                    @if(auth()->user()->hasAnyRole(['admin', 'staff1']))
                    <option value="registration">LTO Registrations</option>
                    <option value="insurance">Insurance Policies</option>
                    @endif
                    @if(auth()->user()->hasAnyRole(['admin', 'staff2']))
                    <option value="maintenance">Maintenance Logs</option>
                    <option value="expense">Expense Reports</option>
                    @endif
                    <option value="all">All Types (Multi-sheet Excel)</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Reporting Period</label>
                <select id="report-period" onchange="previewReport()" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border bg-white">
                    <option value="monthly">Monthly</option>
                    <option value="quarterly">Quarterly</option>
                    <option value="yearly" selected>Yearly</option>
                    <option value="all">All Time</option>
                </select>
                @if(auth()->user()->hasRole('staff1'))
                <p class="mt-2 text-xs text-gray-500 italic">Reports are filtered based on selected time-frame.</p>
                @endif
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-4 border-t border-gray-100 pt-6">
            <button onclick="generateReport()" class="flex-1 inline-flex justify-center items-center px-4 py-2.5 border border-transparent text-sm font-bold rounded-xl shadow-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all transform hover:-translate-y-0.5 active:translate-y-0">
                <svg class="mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Download Excel Report
            </button>
        </div>

        <div id="previewContainer" class="mt-10 hidden border-t border-gray-100 pt-8 animate-fade-in">
            <div class="flex justify-between items-center mb-4">
                <h4 class="text-sm font-semibold text-gray-900 flex items-center">
                    Data Formation Preview
                    <span class="ml-2 px-2 py-0.5 text-[10px] uppercase font-bold bg-blue-100 text-blue-700 rounded tracking-wider">Sample Rows</span>
                </h4>
                <button onclick="document.getElementById('previewContainer').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="overflow-x-auto border border-gray-200 rounded-lg shadow-inner bg-gray-50">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead id="previewHead" class="bg-gray-100"></thead>
                    <tbody id="previewBody" class="bg-white divide-y divide-gray-200 text-xs text-gray-600"></tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-400 italic text-center">* Preview shows the structure and first few rows of the data only.</p>
        </div>
    </div>
</div>

<style>
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in { animation: fadeIn 0.4s ease-out forwards; }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        previewReport(); // Load initial preview
    });

    function generateReport() {
        const type = document.getElementById('report-type').value;
        const period = document.getElementById('report-period').value;
        window.location.href = `{{ url('/reports') }}/${type}?period=${period}`;
    }

    async function previewReport() {
        const type = document.getElementById('report-type').value;
        const period = document.getElementById('report-period').value;
        const container = document.getElementById('previewContainer');
        const head = document.getElementById('previewHead');
        const body = document.getElementById('previewBody');

        container.classList.remove('hidden');
        head.innerHTML = '<tr><th class="px-6 py-4 text-center text-sm font-normal text-gray-400">Loading live preview...</th></tr>';
        body.innerHTML = '';

        try {
            const response = await fetch(`{{ url('/reports/preview') }}/${type}?period=${period}`);
            const data = await response.json();

            // Render Headings
            head.innerHTML = '<tr class="divide-x divide-gray-200">' + 
                data.headings.map(h => `<th class="px-6 py-3 text-left text-[10px] font-bold text-gray-600 uppercase tracking-widest whitespace-nowrap">${h}</th>`).join('') + 
                '</tr>';
            
            // Render Rows
            if (data.rows.length === 0) {
                body.innerHTML = '<tr><td colspan="100" class="px-6 py-10 text-center text-gray-500">No records found for the selected period.</td></tr>';
            } else {
                body.innerHTML = data.rows.map(row => 
                    '<tr class="divide-x divide-gray-100 hover:bg-gray-50 transition-colors">' + 
                    row.map(cell => `<td class="px-6 py-3 whitespace-nowrap">${cell || '-'}</td>`).join('') + 
                    '</tr>'
                ).join('');
            }
        } catch (error) {
            head.innerHTML = '<tr><th class="px-6 py-4 text-center text-sm font-medium text-red-500">Failed to load data preview. Please try again.</th></tr>';
        }
    }
</script>
@endsection
