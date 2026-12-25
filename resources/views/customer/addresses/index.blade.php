@extends('layouts.dashboard')

@section('page-title', 'Saved Service Addresses')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="wb-card p-6 h-fit">
        <h2 class="text-base font-bold text-[#0B1F3A] mb-4">Add New Address</h2>
        <form method="POST" action="{{ route('customer.addresses.store') }}" class="space-y-3">
            @csrf
            <input name="label" placeholder="Label (e.g., Home, Office)" required class="wb-input">
            <input name="address_line" placeholder="House/Flat No., Street, Landmark" required class="wb-input">
            <div class="grid grid-cols-2 gap-2">
                <input name="city" placeholder="City" required class="wb-input">
                <input name="postal_code" placeholder="PIN Code" class="wb-input">
            </div>
            <input name="state" placeholder="State" class="wb-input">
            <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="is_default" value="1"> Set as default address</label>
            <button type="submit" class="wb-btn-teal w-full">Save Address</button>
        </form>
    </div>

    <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
        @forelse($addresses as $address)
            <div class="wb-card p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-[#0B1F3A]">{{ $address->label }}</span>
                        @if($address->is_default)
                            <span class="rounded-full bg-teal-50 px-2.5 py-0.5 text-[10px] font-bold text-teal-800">Default</span>
                        @endif
                    </div>
                    <p class="mt-2 text-sm text-slate-600">{{ $address->address_line }}</p>
                    <p class="text-xs text-slate-500">{{ $address->city }}{{ $address->state ? ', ' . $address->state : '' }} {{ $address->postal_code }}</p>
                </div>
                <form method="POST" action="{{ route('customer.addresses.destroy', $address) }}" class="mt-4 pt-3 border-t border-slate-100" data-confirm="Remove this saved address?">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Remove Address</button>
                </form>
            </div>
        @empty
            <div class="col-span-full">
                <x-empty-state title="No saved addresses yet" description="Save your home or office addresses for one-click booking checkout." />
            </div>
        @endforelse
    </div>
</div>
@endsection
