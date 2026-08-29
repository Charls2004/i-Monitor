@extends('layouts.app')
@section('title', 'Archived Defect Reports')

@section('content')
<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">Archived Defect Reports</h2>
        <p class="text-sm text-gray-500">View past maintenance requests that have been completed and archived.</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('driver.defects.index') }}" class="maint-btn-action" style="background: #fff; color: #374151; border: 1px solid #d1d5db;">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to Active Reports
        </a>
    </div>
</div>

<div class="w-full">
    <div class="maint-table-card">
        <div class="maint-table-card__scroll overflow-x-auto w-full">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Ref No.</th>
                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Severity</th>
                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Date Observed</th>
                        <th class="px-4 py-3 text-center text-xs font-medium uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($myReports as $report)
                    <tr class="hover:bg-gray-50/80 transition-colors">
                        <td class="px-4 py-4 whitespace-nowrap text-sm font-bold text-gray-900">{{ $report->ref_number }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $report->vehicle->display_identifier ?? '—' }}</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            @if($report->severity === 'critical')
                                <span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">🔴 Critical</span>
                            @elseif($report->severity === 'moderate')
                                <span class="maint-badge" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">🟡 Moderate</span>
                            @else
                                <span class="maint-badge" style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;">🟢 Minor</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-600">{{ $report->defect_date->format('M d, Y') }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-center">
                            <span class="maint-badge" style="background:#f3f4f6; color:#374151; border:1px solid #d1d5db;">Archived</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">
                            No archived defect reports found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
