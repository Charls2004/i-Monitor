@extends('layouts.app')
@section('title', auth()->user()->role === 'fuel_staff' ? 'Notifications' : 'Reminders')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">{{ auth()->user()->role === 'fuel_staff' ? 'Notifications' : 'Reminders' }}</h2>
    <p class="text-sm text-gray-500 mt-1">System alerts, vehicle document expirations, and important messages.</p>
</div>

<div class="maint-table-card">
    <div class="maint-table-card__header">
        <h3>Alerts &amp; Messages</h3>
        <span class="maint-badge maint-badge--info">{{ $unreadCount }} unread</span>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto w-full">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ auth()->user()->role === 'fuel_staff' ? 'Notification' : 'Reminder' }}</th>
                    @if(auth()->user()->role !== 'fuel_staff')
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                    @endif
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time Left</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($notifications as $notification)
                    <tr class="hover:bg-gray-50 transition-colors bg-blue-50/50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="maint-badge maint-badge--repair">Unread</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-bold text-gray-900">{{ $notification->title }}</div>
                            <div class="text-sm text-gray-500 mt-1">{!! $notification->message !!}</div>
                        </td>
                        @if(auth()->user()->role !== 'fuel_staff')
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                            @if($notification->due_date)
                                {{ \Carbon\Carbon::parse($notification->due_date)->format('M d, Y') }}
                            @else
                                -
                            @endif
                        </td>
                        @endif
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            @if($notification->due_date)
                                @php
                                    $daysLeft = \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($notification->due_date)->startOfDay(), false);
                                @endphp
                                @if($daysLeft > 0)
                                    <span class="text-orange-600 font-medium">{{ (int)$daysLeft }} {{ Str::plural('day', (int)$daysLeft) }} left</span>
                                @elseif($daysLeft == 0)
                                    <span class="text-red-600 font-bold">Due today</span>
                                @else
                                    <span class="text-red-600 font-bold">{{ abs((int)$daysLeft) }} {{ Str::plural('day', abs((int)$daysLeft)) }} overdue</span>
                                @endif
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="maint-row-actions justify-end">
                                @if(in_array($notification->expiry_type, ['registration', 'insurance'], true) && $notification->vehicle_id)
                                    <a href="{{ route('notifications.update-document', $notification) }}" class="maint-icon-btn maint-icon-btn--edit" title="Update vehicle document" aria-label="Update vehicle document">
                                        @include('partials.action-icons', ['name' => 'edit'])
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('notifications.read', $notification) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="maint-icon-btn maint-icon-btn--read" title="Mark as read" aria-label="Mark as read">@include('partials.action-icons', ['name' => 'read'])</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach

                @if($notifications->isEmpty())
                    <tr>
                        <td colspan="{{ auth()->user()->role === 'fuel_staff' ? '4' : '5' }}" class="px-6 py-12 text-center text-gray-500 text-sm">
                            <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            <p class="font-medium text-gray-600">No active {{ auth()->user()->role === 'fuel_staff' ? 'notifications' : 'reminders' }}.</p>
                            <p class="text-gray-400 mt-1 text-xs">You're all caught up! New alerts will appear here when documents are due.</p>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    @if($notifications->hasPages())
    <div class="mt-4">
        {{ $notifications->links() }}
    </div>
    @endif
</div>
@endsection
