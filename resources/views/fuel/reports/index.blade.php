@extends('layouts.app')
@section('title', 'Fuel Reports')

@section('content')
<div class="im-page-header mb-6 flex flex-col md:flex-row md:items-center justify-between">
    <div class="im-page-header__intro mb-4 md:mb-0">
        <h2 class="text-2xl font-bold text-gray-900">Fuel Summary Reports</h2>
        <p class="text-sm text-gray-500">Monthly fuel usage and expenses grouped by asset and category.</p>
    </div>
    <div class="flex space-x-2">
        <a href="{{ route('fuel.reports.export', request()->all()) }}" class="maint-btn-confirm flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
            Export CSV
        </a>
    </div>
</div>

<div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200 mb-6">
    <div class="mb-4">
        <h3 class="text-sm font-semibold text-gray-800 uppercase tracking-wide">Filter Reports</h3>
    </div>
    <form method="GET" action="{{ route('fuel.reports.index') }}" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <!-- Date Range -->
            <div class="flex flex-col lg:col-span-2">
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
            <!-- Type -->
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
            <a href="{{ route('fuel.reports.index') }}" class="maint-btn-cancel w-full sm:w-auto text-center justify-center flex items-center">
                Clear Filters
            </a>
            <button type="submit" class="maint-btn-submit w-full sm:w-auto text-center justify-center flex items-center">
                Generate Report
            </button>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm flex flex-col">
        <span class="text-xs text-gray-500 uppercase font-semibold">Total Liters</span>
        <span class="text-2xl font-bold text-blue-600 mt-1">{{ number_format($totals['liters'], 2) }} L</span>
    </div>
    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm flex flex-col">
        <span class="text-xs text-gray-500 uppercase font-semibold">Total Expenses</span>
        <span class="text-2xl font-bold text-green-600 mt-1">₱{{ number_format($totals['expense'], 2) }}</span>
    </div>
    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm flex flex-col">
        <span class="text-xs text-gray-500 uppercase font-semibold">Average Price / L</span>
        <span class="text-2xl font-bold text-gray-900 mt-1">₱{{ number_format($totals['avg_price'], 2) }}</span>
    </div>
    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm flex flex-col">
        <span class="text-xs text-gray-500 uppercase font-semibold">Transactions (C / I)</span>
        <span class="text-2xl font-bold text-gray-900 mt-1">{{ $totals['count'] }} <span class="text-sm font-normal text-gray-500 ml-1">({{ $totals['complete_count'] }} / {{ $totals['incomplete_count'] }})</span></span>
    </div>
</div>

@forelse($grouped as $categoryName => $vehicles)
    <div class="maint-table-card mb-6">
        <div class="maint-table-card__header bg-gray-50 border-b border-gray-200 py-3 px-4">
            <h3 class="text-lg font-bold text-gray-800">{{ $categoryName }}</h3>
            <span class="maint-badge maint-badge--info">{{ $vehicles->count() }} assets</span>
        </div>
        <div class="maint-table-card__scroll overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-white">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Asset Identifier</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Transactions</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Total Liters</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Total Exp (₱)</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Avg Price/L</th>
                        <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Complete Docs</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @php 
                        $catLiters = 0; $catExpense = 0; $catCount = 0; 
                    @endphp
                    @foreach($vehicles as $vehicleId => $stats)
                        @php 
                            $catLiters += $stats['liters'];
                            $catExpense += $stats['expense'];
                            $catCount += $stats['count'];
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $stats['vehicle']->fuel_identifier }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $stats['vehicle']->isMachinery() ? 'Machinery' : 'Vehicle' }}</td>
                            <td class="px-4 py-3 text-sm text-center text-gray-600">{{ $stats['count'] }}</td>
                            <td class="px-4 py-3 text-sm text-right text-blue-600 font-medium">{{ number_format($stats['liters'], 2) }} L</td>
                            <td class="px-4 py-3 text-sm text-right text-green-600 font-medium">₱{{ number_format($stats['expense'], 2) }}</td>
                            <td class="px-4 py-3 text-sm text-right text-gray-600">₱{{ number_format($stats['avg_price'], 2) }}</td>
                            <td class="px-4 py-3 text-sm text-center">
                                @if($stats['incomplete_count'] > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">
                                        {{ $stats['complete_count'] }} / {{ $stats['count'] }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                                        All Complete
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 border-t border-gray-200">
                    <tr>
                        <td colspan="2" class="px-4 py-3 text-sm font-bold text-gray-900 text-right">Category Subtotal:</td>
                        <td class="px-4 py-3 text-sm font-bold text-center text-gray-900">{{ $catCount }}</td>
                        <td class="px-4 py-3 text-sm font-bold text-right text-blue-700">{{ number_format($catLiters, 2) }} L</td>
                        <td class="px-4 py-3 text-sm font-bold text-right text-green-700">₱{{ number_format($catExpense, 2) }}</td>
                        <td class="px-4 py-3 text-sm font-bold text-right text-gray-900">₱{{ $catLiters > 0 ? number_format($catExpense / $catLiters, 2) : '0.00' }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@empty
    <div class="bg-white p-8 text-center rounded-lg border border-gray-200">
        <p class="text-gray-500">No fuel records found for the selected criteria.</p>
    </div>
@endforelse

@endsection
