@extends('layouts.dashboard')

@section('page-title', 'Platform Settings, Reviews & Audit Logs')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="wb-card p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">System Settings</h2>
        <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-3">
            @csrf @method('PUT')
            @foreach($settings as $setting)
                <div>
                    <label class="wb-label">{{ $setting->key }} <span class="text-slate-400 font-normal">({{ $setting->group }})</span></label>
                    <input name="settings[{{ $setting->key }}]" value="{{ $setting->value }}" class="wb-input">
                    @if($setting->description)
                        <p class="mt-0.5 text-[11px] text-slate-500">{{ $setting->description }}</p>
                    @endif
                </div>
            @endforeach
            <button type="submit" class="wb-btn-primary">Save Platform Settings</button>
        </form>
    </div>

    <div class="space-y-6">
        <div class="wb-card p-6">
            <h2 class="text-base font-bold text-slate-900 mb-3">Reviews Moderation</h2>
            <div class="space-y-2.5 text-xs">
                @forelse($reviews as $review)
                    <div class="flex items-start justify-between gap-2 rounded border border-slate-200 p-3">
                        <div>
                            <div class="font-semibold">{{ $review->worker?->full_name }} &bull; {{ $review->rating }}/5</div>
                            <p class="text-slate-600">{{ $review->comment }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="wb-btn-secondary text-xs py-1 px-2">{{ $review->is_approved ? 'Hide' : 'Approve' }}</button>
                        </form>
                    </div>
                @empty
                    <p class="text-slate-500">No customer reviews yet.</p>
                @endforelse
            </div>
        </div>

        <div class="wb-card p-6">
            <h2 class="text-base font-bold text-[#0B1F3A] mb-3">Content Management (CMS Blocks)</h2>
            <form method="POST" action="{{ route('admin.cms.store') }}" class="space-y-2.5 mb-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <input name="key" placeholder="Block Key (e.g., home_announcement)" required class="wb-input text-xs">
                    <input name="title" placeholder="Title" required class="wb-input text-xs">
                </div>
                <textarea name="body" rows="2" placeholder="Content body" class="wb-input text-xs"></textarea>
                <button type="submit" class="wb-btn-teal text-xs">Save CMS Block</button>
            </form>
            <div class="space-y-2 text-xs">
                @foreach($cmsItems as $item)
                    <div class="rounded border border-slate-200 p-2.5">
                        <strong>{{ $item->key }}</strong>: {{ $item->title }}
                    </div>
                @endforeach
            </div>
        </div>

        <div class="wb-card p-6">
            <h2 class="text-base font-bold text-[#0B1F3A] mb-3">Audit Logs</h2>
            <div class="space-y-1.5 text-xs max-h-52 overflow-y-auto">
                @forelse($auditLogs as $log)
                    <div class="flex justify-between border-b border-slate-100 pb-1">
                        <span><strong>{{ $log->action }}</strong> ({{ $log->user?->name ?? 'System' }})</span>
                        <span class="text-slate-400">{{ $log->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="text-slate-500">No audit entries yet.</p>
                @endforelse
            </div>
        </div>

        <div class="wb-card p-6">
            <h2 class="text-base font-bold text-slate-900 mb-3">Contact Messages</h2>
            <div class="space-y-2.5 text-xs">
                @forelse($messages as $msg)
                    <div class="rounded border border-slate-200 p-3">
                        <div class="font-semibold">{{ $msg->subject }} &mdash; {{ $msg->name }} ({{ $msg->email }})</div>
                        <p class="mt-1 text-slate-600">{{ $msg->message }}</p>
                    </div>
                @empty
                    <p class="text-slate-500">No contact inquiries yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
