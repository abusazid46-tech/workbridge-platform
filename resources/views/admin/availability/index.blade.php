@extends('layouts.dashboard')

@section('page-title', 'Worker Availability & Service Areas')

@section('content')
<form method="GET" class="wb-card p-4 flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Search worker name or city" class="wb-input max-w-xs">
    <button type="submit" class="wb-btn-teal">Search</button>
</form>

<div class="space-y-4">
    @forelse($workers as $worker)
        <div class="wb-card p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="font-extrabold text-[#0B1F3A]">{{ $worker->full_name }}</div>
                    <div class="text-xs text-slate-500">{{ $worker->serviceCategory?->name }} &bull; Primary City: {{ $worker->primary_city }} &bull; Verification: {{ $worker->verification_status }}</div>
                </div>
                <form method="POST" action="{{ route('admin.availability.toggle', $worker) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="{{ $worker->is_available ? 'wb-btn-teal' : 'wb-btn-secondary' }} text-xs py-1.5 px-3">
                        {{ $worker->is_available ? 'Available (Click to Pause)' : 'Unavailable (Click to Activate)' }}
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Service Areas</div>
                    <div class="flex flex-wrap gap-2">
                        @forelse($worker->serviceAreas as $area)
                            <span class="inline-flex items-center gap-2 rounded-lg bg-slate-100 px-2.5 py-1 text-xs">
                                {{ $area->city }} {{ $area->postal_code ? '(' . $area->postal_code . ')' : '' }}
                                <form method="POST" action="{{ route('admin.availability.area.destroy', $area) }}" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 font-bold">&times;</button>
                                </form>
                            </span>
                        @empty
                            <span class="text-xs text-slate-400">Primary city only.</span>
                        @endforelse
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.availability.area.store', $worker) }}" class="flex flex-wrap gap-2 items-center">
                    @csrf
                    <input name="city" placeholder="City" required class="wb-input text-xs py-1.5 flex-1">
                    <input name="postal_code" placeholder="PIN" class="wb-input text-xs py-1.5 w-24">
                    <input name="radius_km" type="number" value="15" min="1" required class="wb-input text-xs py-1.5 w-20">
                    <button type="submit" class="wb-btn-secondary text-xs py-1.5 px-3">Add Area</button>
                </form>
            </div>
        </div>
    @empty
        <x-empty-state title="No workers registered yet" description="Workers will appear here once registered." />
    @endforelse
</div>
<div>{{ $workers->links() }}</div>
@endsection
