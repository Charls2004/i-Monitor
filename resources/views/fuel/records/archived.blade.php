@extends('layouts.app')
@section('title', 'Archived Fuel Records')

@section('content')
@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

@if(session('success'))
    <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
        {{ session('success') }}
    </div>
@endif

<div class="im-page-header mb-6 flex flex-col md:flex-row md:items-center justify-between">
    <div class="im-page-header__intro mb-4 md:mb-0">
        <div class="flex items-center gap-2 mb-1">
            <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
            <h2 class="text-2xl font-bold text-gray-900">Archived Fuel Records</h2>
        </div>
        <p class="text-sm text-gray-500">Archived transaction records. Restore a record to make it active again.</p>
    </div>
    <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
        <a href="{{ route('fuel.records.index') }}" class="maint-btn-cancel w-full md:w-auto flex items-center justify-center gap-1.5">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to Records
        </a>
    </div>
</div>

<div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200 mb-6">
    <div class="mb-4">
        <h3 class="text-sm font-semibold text-gray-800 uppercase tracking-wide">Filter Records</h3>
    </div>
    <form method="GET" action="{{ route('fuel.records.archived') }}" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Search -->
            <div class="flex flex-col">
                <label class="text-xs font-medium text-gray-700 mb-1">Search</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Plate, Engine..." class="w-full rounded-md border border-gray-300 bg-white pl-9 pr-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                </div>
            </div>

            <!-- Date Range -->
            <div class="flex flex-col">
                <label class="text-xs font-medium text-gray-700 mb-1">Date Range</label>
                <div class="flex items-center space-x-2">
                    <input type="date" name="start_date" value="{{ $startDate }}" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <span class="text-gray-400 text-sm">to</span>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
            </div>

            <!-- Year -->
            <div class="flex flex-col">
                <label class="text-xs font-medium text-gray-700 mb-1">Year</label>
                <select name="year" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All</option>
                    @for($y = now()->year; $y >= 2020; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <!-- Month -->
            <div class="flex flex-col">
                <label class="text-xs font-medium text-gray-700 mb-1">Month</label>
                <select name="month" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Months</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ (int)$month === $m ? 'selected' : '' }}>{{ date('F', mktime(0,0,0,$m,1)) }}</option>
                    @endfor
                </select>
            </div>

            <!-- Category -->
            <div class="flex flex-col">
                <label class="text-xs font-medium text-gray-700 mb-1">Category</label>
                <select name="category" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $category == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Status -->
            <div class="flex flex-col">
                <label class="text-xs font-medium text-gray-700 mb-1">Status</label>
                <select name="status" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="complete" {{ $statusFilter == 'complete' ? 'selected' : '' }}>Complete</option>
                    <option value="incomplete" {{ $statusFilter == 'incomplete' ? 'selected' : '' }}>Incomplete</option>
                </select>
            </div>

            <!-- Sort -->
            <div class="flex flex-col">
                <label class="text-xs font-medium text-gray-700 mb-1">Sort</label>
                <select name="sort" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="newest" {{ $sort == 'newest' ? 'selected' : '' }}>Newest First</option>
                    <option value="oldest" {{ $sort == 'oldest' ? 'selected' : '' }}>Oldest First</option>
                    <option value="date" {{ $sort == 'date' ? 'selected' : '' }}>Transaction Date</option>
                    <option value="liters" {{ $sort == 'liters' ? 'selected' : '' }}>Liters (High-Low)</option>
                    <option value="amount" {{ $sort == 'amount' ? 'selected' : '' }}>Amount (High-Low)</option>
                    <option value="identifier" {{ $sort == 'identifier' ? 'selected' : '' }}>Vehicle Identifier</option>
                    <option value="category" {{ $sort == 'category' ? 'selected' : '' }}>Category</option>
                </select>
            </div>
        </div>

        <div class="pt-4 mt-4 border-t border-gray-100 flex flex-col sm:flex-row justify-end gap-3">
            <a href="{{ route('fuel.records.archived') }}" class="maint-btn-cancel w-full sm:w-auto text-center justify-center flex items-center">
                Clear
            </a>
            <button type="submit" class="maint-btn-confirm w-full sm:w-auto text-center justify-center flex items-center">
                Filter
            </button>
        </div>
    </form>
</div>

<div class="maint-table-card">
    <div class="maint-table-card__header">
        <h3>Archived Transaction Records</h3>
        <span class="maint-badge maint-badge--info">{{ $records->count() }} records</span>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Asset &amp; Driver</th>
                    <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Liters</th>
                    <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Amount (&#8369;)</th>
                    <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Price/L</th>
                    <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Docs Status</th>
                    <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($records as $record)
                    <tr class="bg-gray-50/50">
                        <td class="px-3 py-3 text-sm">
                            <div class="font-medium">{{ $record->transaction_date ? $record->transaction_date->format('M d, Y') : 'N/A' }}</div>
                            <div class="text-xs text-gray-500">Rep: {{ $record->period_label }}</div>
                        </td>
                        <td class="px-3 py-3 text-sm">
                            <div class="font-medium text-gray-900">{{ $record->vehicle?->fuel_identifier }}</div>
                            <div class="text-xs text-gray-500">{{ $record->vehicle?->fuel_service_category }}</div>
                        </td>
                        <td class="px-3 py-3 text-sm text-right font-medium text-blue-600">{{ number_format($record->liters, 2) }} L</td>
                        <td class="px-3 py-3 text-sm text-right font-medium text-green-600">&#8369;{{ number_format($record->expense_amount, 2) }}</td>
                        <td class="px-3 py-3 text-sm text-right text-gray-600">&#8369;{{ number_format($record->price_per_liter, 2) }}</td>
                        <td class="px-3 py-3 text-sm text-center">
                            @php
                                $docs = $record->documents->pluck('document_type')->toArray();
                                $hasReceiptUpload = in_array('receipt', $docs);
                                $hasSlipUpload = in_array('withdrawal_slip', $docs);
                                $hasTripUpload = in_array('trip_ticket', $docs);
                                $hasReceiptForm = $record->relationLoaded('receipt') ? $record->receipt : $record->receipt()->exists();
                                $hasSlipForm = $record->relationLoaded('withdrawalSlip') ? $record->withdrawalSlip : $record->withdrawalSlip()->exists();
                                $hasTripForm = $record->relationLoaded('tripTicket') ? $record->tripTicket : $record->tripTicket()->exists();

                                $status = $record->record_status;
                                $badgeClass = $status === 'Complete' ? 'bg-green-100 text-green-800' : ($status === 'Incomplete' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800');
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $badgeClass }} mb-1">
                                {{ $status }}
                            </span>
                            <div class="grid grid-cols-2 gap-x-2 text-[10px] text-gray-400 font-medium">
                                <div class="text-right">Form:</div>
                                <div class="flex space-x-1 justify-start">
                                    <span class="{{ $hasReceiptForm ? 'text-green-500 font-bold' : '' }}" title="Receipt Form">R</span>
                                    <span class="{{ $hasSlipForm ? 'text-green-500 font-bold' : '' }}" title="Slip Form">S</span>
                                    <span class="{{ $hasTripForm ? 'text-green-500 font-bold' : '' }}" title="Trip Form">T</span>
                                </div>
                                <div class="text-right">File:</div>
                                <div class="flex space-x-1 justify-start">
                                    <span class="{{ $hasReceiptUpload ? 'text-green-500 font-bold' : '' }}" title="Receipt Upload">R</span>
                                    <span class="{{ $hasSlipUpload ? 'text-green-500 font-bold' : '' }}" title="Slip Upload">S</span>
                                    <span class="{{ $hasTripUpload ? 'text-green-500 font-bold' : '' }}" title="Trip Upload">T</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-right">
                            <div class="flex justify-end space-x-2">
                                <form method="POST" action="{{ route('fuel.records.restore', $record) }}" class="inline-block confirm-action"
                                      data-title="Restore Fuel Record"
                                      data-message="Restore this record back to the active list?"
                                      data-confirm-text="Restore">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="maint-icon-btn maint-icon-btn--edit" title="Restore Record">
                                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-8 text-sm text-gray-500 text-center">No archived fuel records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
