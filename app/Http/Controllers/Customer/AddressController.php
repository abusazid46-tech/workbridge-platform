<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $customer = $request->user()->customer()->firstOrCreate(['user_id' => $request->user()->id]);
        $addresses = $customer->addresses()->latest()->get();

        return view('customer.addresses.index', compact('customer', 'addresses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = $request->user()->customer()->firstOrCreate(['user_id' => $request->user()->id]);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_default')) {
            $customer->addresses()->update(['is_default' => false]);
        }

        $customer->addresses()->create([
            ...$validated,
            'is_default' => $request->boolean('is_default'),
        ]);

        return back()->with('success', 'Address saved.');
    }

    public function destroy(Request $request, CustomerAddress $address): RedirectResponse
    {
        $customer = $request->user()->customer()->firstOrFail();
        abort_unless($address->customer_id === $customer->id, 403);

        $address->delete();

        return back()->with('success', 'Address removed.');
    }
}
