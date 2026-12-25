@extends('layouts.dashboard')

@section('page-title', 'My Job Applications')

@section('content')
<div class="wb-card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
            <tr>
                <th class="px-4 py-3">Job &amp; Company</th>
                <th class="px-4 py-3">Applied On</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Interviews &amp; Offers</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @forelse($applications as $app)
                <tr>
                    <td class="px-4 py-3">
                        <a href="{{ route('jobs.show', $app->job->slug) }}" class="font-semibold text-slate-900 hover:text-indigo-600">{{ $app->job->title }}</a>
                        <div class="text-xs text-slate-500">{{ $app->job->company_name_snapshot }} &bull; {{ $app->job->location_city }}</div>
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $app->applied_at->format('d M Y') }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$app->status" /></td>
                    <td class="px-4 py-3 text-xs space-y-1">
                        @foreach($app->interviews as $interview)
                            <div class="rounded bg-indigo-50 px-2 py-1 text-indigo-800">
                                Interview: {{ $interview->scheduled_at->format('d M Y, h:i A') }} ({{ $interview->mode }}) &bull; {{ $interview->location_or_link }}
                            </div>
                        @endforeach
                        @if($app->offer)
                            <div class="rounded bg-emerald-50 p-2 text-emerald-900 space-y-1">
                                <div>Offer: <strong>{{ $app->offer->salary_currency }} {{ number_format($app->offer->offered_salary, 0) }}</strong> ({{ $app->offer->status }})</div>
                                @if($app->offer->status === 'pending')
                                    <form method="POST" action="{{ route('job-seeker.offers.respond', $app->offer) }}" class="flex gap-2">
                                        @csrf
                                        <button name="status" value="accepted" class="rounded bg-emerald-600 px-2 py-1 text-[11px] font-semibold text-white">Accept</button>
                                        <button name="status" value="declined" class="rounded bg-rose-600 px-2 py-1 text-[11px] font-semibold text-white">Decline</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right space-x-2">
                        <a href="{{ route('documents.application-cv', $app) }}" class="text-xs font-semibold text-indigo-600 hover:underline">CV</a>
                        @if(!in_array($app->status, ['Withdrawn', 'Rejected', 'Selected'], true))
                            <form method="POST" action="{{ route('job-seeker.applications.withdraw', $app) }}" class="inline" data-confirm="Withdraw this application?">
                                @csrf
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Withdraw</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No job applications found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div>{{ $applications->links() }}</div>
@endsection
