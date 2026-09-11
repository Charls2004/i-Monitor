@extends('layouts.app')
@section('title', 'Fuel Dashboard')

@section('content')
<style>
    .navy-card-header {
        background-color: #0F1F3D !important;
        color: #ffffff !important;
    }
    .navy-card-header h3,
    .navy-card-header h2 {
        color: #ffffff !important;
    }
</style>

{{-- Top Bar Header: Navy (#0F1F3D / #1E3A5F) background --}}
<div class="mb-6 rounded-xl p-6 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4 navy-card-header" style="background: linear-gradient(135deg, #0F1F3D 0%, #1E3A5F 100%) !important;">
    <div>
        <h2 class="text-2xl font-bold text-white tracking-tight">Fuel Dashboard Overview</h2>
        <p class="text-xs text-slate-300 mt-1">Overview of managed assets and monthly fuel consumption.</p>
    </div>
    
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-2 text-white text-xs font-semibold bg-white/15 px-3 py-2 rounded-lg backdrop-blur-sm border border-white/20 shadow-sm">
            <svg class="w-4 h-4 text-sky-300 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span class="text-slate-100">{{ now()->format('l, F j, Y') }}</span>
        </div>

        <form method="GET" action="{{ route('fuel.dashboard') }}" class="flex items-center gap-2">
            <select name="month" class="text-xs font-bold rounded-lg border border-slate-300 text-slate-900 bg-white shadow-sm hover:bg-slate-50 focus:ring-2 focus:ring-sky-400 px-3 py-2 cursor-pointer transition-all" style="color: #0f172a !important; background-color: #ffffff !important;" onchange="this.form.submit()">
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" style="color: #0f172a !important; background-color: #ffffff !important;" {{ $currentMonth == $m ? 'selected' : '' }}>
                        {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                    </option>
                @endfor
            </select>
            <select name="year" class="text-xs font-bold rounded-lg border border-slate-300 text-slate-900 bg-white shadow-sm hover:bg-slate-50 focus:ring-2 focus:ring-sky-400 px-3 py-2 cursor-pointer transition-all" style="color: #0f172a !important; background-color: #ffffff !important;" onchange="this.form.submit()">
                @for($y = date('Y'); $y >= 2020; $y--)
                    <option value="{{ $y }}" style="color: #0f172a !important; background-color: #ffffff !important;" {{ $currentYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </form>
    </div>
</div>

{{-- Key Metrics Row (4 Stat Cards with thin colored left borders & Lucide outline icons) --}}
<div class="mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Managed Assets Card --}}
        <div class="bg-white border border-slate-200 border-l-4 border-l-blue-500 rounded-xl p-4 shadow-sm hover:shadow transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Managed Assets</span>
                <span class="px-2 py-0.5 text-[10px] font-semibold bg-blue-50 text-blue-700 rounded">Vehicles / Mach.</span>
            </div>
            <div class="mt-3 flex items-center justify-between">
                <div>
                    <span class="text-2xl font-bold text-slate-900 tracking-tight">{{ $managedVehiclesCount }}</span>
                    <span class="text-sm font-semibold text-slate-400">/ {{ $managedMachineryCount }}</span>
                </div>
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0" style="background-color: #dbeafe !important; color: #2563eb !important;">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                        <circle cx="7" cy="17" r="2"/>
                        <path d="M9 17h6"/>
                        <circle cx="17" cy="17" r="2"/>
                    </svg>
                </span>
            </div>
        </div>

        {{-- Total Liters Issued Card --}}
        <div class="bg-white border border-slate-200 border-l-4 border-l-cyan-500 rounded-xl p-4 shadow-sm hover:shadow transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Liters Issued</span>
                <span class="px-2 py-0.5 text-[10px] font-semibold bg-cyan-50 text-cyan-700 rounded">Monthly</span>
            </div>
            <div class="mt-3 flex items-center justify-between">
                <span class="text-2xl font-bold text-cyan-700 tracking-tight">{{ number_format($monthlyLiters, 2) }} <span class="text-sm font-semibold text-slate-500">L</span></span>
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0" style="background-color: #cffaff !important; color: #0891b2 !important;">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z"/>
                    </svg>
                </span>
            </div>
        </div>

        {{-- Fuel Expenses Card --}}
        <div class="bg-white border border-slate-200 border-l-4 border-l-emerald-500 rounded-xl p-4 shadow-sm hover:shadow transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Fuel Expenses</span>
                <span class="px-2 py-0.5 text-[10px] font-semibold bg-emerald-50 text-emerald-700 rounded">Monthly</span>
            </div>
            <div class="mt-3 flex items-center justify-between">
                <span class="text-2xl font-bold text-emerald-600 tracking-tight">₱{{ number_format($monthlyExpense, 2) }}</span>
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl font-black text-xl select-none leading-none flex-shrink-0" style="background-color: #d1fae5 !important; color: #059669 !important;">₱</span>
            </div>
        </div>

        {{-- Total Transactions Card --}}
        <div class="bg-white border border-slate-200 border-l-4 border-l-violet-500 rounded-xl p-4 shadow-sm hover:shadow transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Transactions</span>
                <span class="px-2 py-0.5 text-[10px] font-semibold bg-violet-50 text-violet-700 rounded">Records</span>
            </div>
            <div class="mt-3 flex items-center justify-between">
                <span class="text-2xl font-bold text-slate-900 tracking-tight">{{ $transactionCount }}</span>
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0" style="background-color: #ede9fe !important; color: #7c3aed !important;">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                        <polyline points="10 9 9 9 8 9"/>
                    </svg>
                </span>
            </div>
        </div>
    </div>
</div>

{{-- Record Status Row --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <div class="bg-white border border-slate-200 border-l-4 border-l-emerald-500 rounded-xl p-5 shadow-sm flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Complete Records</span>
                <span class="px-2 py-0.5 text-[10px] font-semibold bg-emerald-50 text-emerald-700 rounded">Verified</span>
            </div>
            <p class="text-2xl font-bold text-emerald-600 tracking-tight">{{ $completeCount }}</p>
            <p class="text-xs text-slate-400 mt-1">Has receipt, slip, and trip ticket</p>
        </div>
        <div class="inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0" style="background-color: #d1fae5 !important; color: #059669 !important;">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
    </div>

    <div class="bg-white border border-slate-200 border-l-4 border-l-amber-500 rounded-xl p-5 shadow-sm flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Incomplete Records</span>
                <span class="px-2 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-700 rounded">Action Needed</span>
            </div>
            <p class="text-2xl font-bold text-amber-600 tracking-tight">{{ $incompleteCount }}</p>
            <p class="text-xs text-slate-400 mt-1">Missing required documents</p>
        </div>
        <div class="inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0" style="background-color: #fef3c7 !important; color: #d97706 !important;">
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
    </div>
</div>

{{-- Lower Section: Tables & Cards --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Assets by Category Card --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 flex items-center justify-between navy-card-header">
            <div class="flex items-center gap-2.5">
                <h3 class="text-sm font-bold text-white">Assets by Category</h3>
                <span class="px-2.5 py-0.5 text-[11px] font-semibold text-white rounded-full" style="background-color: #3b82f6 !important; color: #ffffff !important;">{{ count($categoryCounts) }} Categories</span>
            </div>
            <a href="{{ route('fuel.assets.index') }}" class="text-xs font-bold text-cyan-300 hover:text-white transition-colors">Manage &rarr;</a>
        </div>
        <div class="p-5 divide-y divide-slate-100">
            @forelse($categoryCounts as $category => $count)
                <div class="flex justify-between items-center py-3 first:pt-0 last:pb-0">
                    <span class="text-sm font-semibold text-slate-700">{{ $category ?: 'Uncategorized' }}</span>
                    <span class="px-2.5 py-1 text-xs font-bold bg-blue-50 text-blue-700 rounded-full border border-blue-100">{{ $count }} Assets</span>
                </div>
            @empty
                <div class="py-8 text-center">
                    <svg class="w-8 h-8 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                    <p class="text-sm text-slate-500">No managed assets yet. <a href="{{ route('fuel.assets.index') }}" class="text-blue-600 font-bold hover:underline">Add assets</a></p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Recent Fuel Records --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 flex items-center justify-between navy-card-header">
            <div class="flex items-center gap-2.5">
                <h3 class="text-sm font-bold text-white">Recent Fuel Records</h3>
                <span class="px-2.5 py-0.5 text-[11px] font-semibold text-white rounded-full" style="background-color: #10b981 !important; color: #ffffff !important;">{{ count($recentRecords) }} Logged</span>
            </div>
            <a href="{{ route('fuel.records.index') }}" class="text-xs font-bold text-cyan-300 hover:text-white transition-colors">View All &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Date</th>
                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Asset</th>
                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">Liters</th>
                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">Expense</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentRecords as $record)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-5 py-3.5 text-slate-600 font-medium">{{ $record->transaction_date ? $record->transaction_date->format('M d, Y') : $record->period_label }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $record->vehicle?->fuel_identifier }}</td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-700">{{ number_format($record->liters, 2) }} L</td>
                            <td class="px-5 py-3.5 text-right font-bold text-emerald-600">₱{{ number_format($record->expense_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center">
                                <svg class="w-8 h-8 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <p class="text-sm text-slate-500">No fuel records yet.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
