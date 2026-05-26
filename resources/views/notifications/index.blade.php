@extends('layouts.app')
@section('title', 'Notifications')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">Notifications</h2>
    <p class="text-sm text-gray-500 mt-1">System alerts, vehicle document expirations, and important messages.</p>
</div>

<div class="maint-table-card">
    <div class="maint-table-card__header">
        <h3>Alerts &amp; Messages</h3>
        <span class="maint-badge maint-badge--info">{{ $notifications->where('is_read', false)->count() }} unread</span>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto w-full">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notification</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Received</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($notifications as $notification)
                    <tr class="hover:bg-gray-50 transition-colors {{ !$notification->is_read ? 'bg-blue-50/50' : '' }}">
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($notification->is_read)
                                <span class="maint-badge maint-badge--info">Read</span>
                            @else
                                <span class="maint-badge maint-badge--repair">Unread</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-medium {{ !$notification->is_read ? 'text-gray-900 font-bold' : 'text-gray-900' }}">{{ $notification->title }}</div>
                            <div class="text-sm text-gray-500 mt-1">{!! $notification->message !!}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                            @if($notification->due_date)
                                {{ \Carbon\Carbon::parse($notification->due_date)->format('M d, Y') }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $notification->created_at->diffForHumans() }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            @if(!$notification->is_read)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}" class="inline">
                                    @csrf
                                    <div class="maint-row-actions">
                                    <button type="submit" class="maint-icon-btn maint-icon-btn--read" title="Mark as read" aria-label="Mark as read">@include('partials.action-icons', ['name' => 'read'])</button>
                                    </div>
                                </form>
                            @else
                                <span class="text-gray-400 italic">Dismissed</span>
                            @endif
                        </td>
                    </tr>
                @endforeach

                @if($notifications->isEmpty())
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500 text-sm">
                            <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            You have no notifications.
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

