@extends('layouts.dashboard')

@section('page-title', 'Notifications')

@section('content')
<div class="flex items-center justify-between">
    <p class="text-sm text-slate-600">Stay updated on applications, interviews, bookings, and verifications.</p>
    <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        <button type="submit" class="wb-btn-secondary">Mark All Read</button>
    </form>
</div>

<div class="wb-card divide-y divide-slate-200">
    @forelse($notifications as $notification)
        <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ is_null($notification->read_at) ? 'bg-indigo-50/40' : '' }}">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="font-semibold text-slate-900">{{ $notification->data['title'] ?? 'Notification' }}</h3>
                    @if(is_null($notification->read_at))
                        <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-[10px] font-bold text-white">NEW</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
            </div>
            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                @csrf
                <button type="submit" class="wb-btn-secondary text-xs">
                    {{ !empty($notification->data['action_url']) ? 'View & Mark Read' : 'Mark Read' }}
                </button>
            </form>
        </div>
    @empty
        <div class="p-8 text-center text-sm text-slate-500">You have no notifications yet.</div>
    @endforelse
</div>

<div>{{ $notifications->links() }}</div>
@endsection
