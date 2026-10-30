<div class="maint-table-card">
    <div class="maint-table-card__header">
        <div>
            <h3>Recorded Activity</h3>
            <p>Read-only administrative history</p>
        </div>
        <span class="maint-badge maint-badge--info">{{ $activityLogs->total() }} records</span>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto w-full">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider">Date and Time</th>
                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider">User</th>
                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider">Role</th>
                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider">Action</th>
                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider">Description</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-100">
                @forelse($activityLogs as $activity)
                    <tr class="hover:bg-gray-50/80 transition-colors">
                        <td class="px-5 py-3 text-sm text-gray-600 whitespace-nowrap">
                            <div class="font-medium text-gray-900">{{ $activity->created_at?->format('M d, Y') }}</div>
                            <div class="text-xs text-gray-500">{{ $activity->created_at?->format('h:i A') }}</div>
                        </td>
                        <td class="px-5 py-3 text-sm font-semibold text-gray-900 whitespace-nowrap">{{ $activity->user?->name ?? 'Unknown User' }}</td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <span class="maint-badge maint-badge--info">{{ $activity->user ? ucwords(str_replace('_', ' ', $activity->user->role)) : 'Unknown' }}</span>
                        </td>
                        <td class="px-5 py-3 text-sm text-gray-700 whitespace-nowrap">{{ ucwords(str_replace('_', ' ', $activity->action)) }}</td>
                        <td class="px-5 py-3 text-sm text-gray-700 min-w-[20rem]">{{ $activity->description ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">No activity logs match the selected filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($activityLogs->hasPages())
    <div class="mt-5">{{ $activityLogs->links() }}</div>
@endif
