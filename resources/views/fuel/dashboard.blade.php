@extends('layouts.app')
@section('title', 'Fuel Dashboard')

@section('content')
<div class="im-page-header mb-6 flex flex-col md:flex-row md:items-center justify-between">
    <div class="im-page-header__intro mb-4 md:mb-0">
        <h2 class="text-2xl font-bold text-gray-900">Fuel Dashboard</h2>
        <p class="text-sm text-gray-500">Overview of managed assets and monthly fuel consumption.</p>
    </div>
    
    <form method="GET" action="{{ route('fuel.dashboard') }}" class="flex items-center space-x-2">
        <select name="month" class="form-select text-sm font-bold rounded-md border-2 border-gray-400 text-gray-800 bg-gray-50 shadow-sm hover:border-gray-500 focus:border-blue-600 focus:ring-blue-600 px-3 py-2 cursor-pointer transition-colors" onchange="this.form.submit()">
            @for($m = 1; $m <= 12; $m++)
                <option value="{{ $m }}" {{ $currentMonth == $m ? 'selected' : '' }}>
                    {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                </option>
            @endfor
        </select>
        <select name="year" class="form-select text-sm font-bold rounded-md border-2 border-gray-400 text-gray-800 bg-gray-50 shadow-sm hover:border-gray-500 focus:border-blue-600 focus:ring-blue-600 px-3 py-2 cursor-pointer transition-colors" onchange="this.form.submit()">
            @for($y = date('Y'); $y >= 2020; $y--)
                <option value="{{ $y }}" {{ $currentYear == $y ? 'selected' : '' }}>{{ $y }}</option>
            @endfor
        </select>
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="maint-panel-card p-5">
        <p class="text-sm text-gray-500">Managed Vehicles / Machinery</p>
        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $managedVehiclesCount }} / {{ $managedMachineryCount }}</p>
    </div>
    <div class="maint-panel-card p-5">
        <p class="text-sm text-gray-500">Total Liters Issued</p>
        <p class="text-3xl font-bold text-blue-600 mt-1">{{ number_format($monthlyLiters, 2) }} L</p>
    </div>
    <div class="maint-panel-card p-5">
        <p class="text-sm text-gray-500">Total Fuel Expenses</p>
        <p class="text-3xl font-bold text-green-600 mt-1">₱{{ number_format($monthlyExpense, 2) }}</p>
    </div>
    <div class="maint-panel-card p-5">
        <p class="text-sm text-gray-500">Transactions</p>
        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $transactionCount }}</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <div class="maint-panel-card p-5 border-l-4 border-green-500">
        <p class="text-sm text-gray-500">Complete Records</p>
        <p class="text-2xl font-bold text-green-600 mt-1">{{ $completeCount }}</p>
        <p class="text-xs text-gray-400 mt-1">Has receipt, slip, and trip ticket</p>
    </div>
    <div class="maint-panel-card p-5 border-l-4 border-yellow-500">
        <p class="text-sm text-gray-500">Incomplete Records</p>
        <p class="text-2xl font-bold text-yellow-600 mt-1">{{ $incompleteCount }}</p>
        <p class="text-xs text-gray-400 mt-1">Missing required documents</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="maint-table-card">
        <div class="maint-table-card__header" style="background: #1E3A5F !important; color: #fff;">
            <h3 style="color: #fff !important;">Assets by Category</h3>
        </div>
        <div class="p-4">
            @forelse($categoryCounts as $category => $count)
                <div class="flex justify-between items-center py-2 border-b border-gray-100 last:border-0">
                    <span class="text-sm text-gray-700">{{ $category ?: 'Uncategorized' }}</span>
                    <span class="maint-badge maint-badge--info">{{ $count }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">No managed assets yet. <a href="{{ route('fuel.assets.index') }}" class="text-blue-600 hover:underline">Add assets</a></p>
            @endforelse
        </div>
    </div>

    <div class="maint-table-card">
        <div class="maint-table-card__header flex justify-between items-center w-full" style="background: #1E3A5F !important; color: #fff;">
            <h3 style="color: #fff !important;">Recent Fuel Records</h3>
            <a href="{{ route('fuel.records.index') }}" class="text-sm text-gray-200 hover:text-white hover:underline">View all</a>
        </div>
        <div class="maint-table-card__scroll overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Date</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Asset</th>
                        <th class="px-4 py-2 text-right text-xs font-medium uppercase">Liters</th>
                        <th class="px-4 py-2 text-right text-xs font-medium uppercase">Expense</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($recentRecords as $record)
                        <tr>
                            <td class="px-4 py-3 text-sm">{{ $record->transaction_date ? $record->transaction_date->format('M d, Y') : $record->period_label }}</td>
                            <td class="px-4 py-3 text-sm">{{ $record->vehicle?->fuel_identifier }}</td>
                            <td class="px-4 py-3 text-sm text-right">{{ number_format($record->liters, 2) }} L</td>
                            <td class="px-4 py-3 text-sm text-right">₱{{ number_format($record->expense_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-sm text-gray-500 text-center">No fuel records yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
