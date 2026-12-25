<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\BookingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends ApiController
{
    public function profile(Request $request): JsonResponse
    {
        $customer = $request->user()->customer;
        if (! $customer) {
            return $this->fail('Customer profile not found.', 404);
        }

        return $this->ok($customer->load('user:id,name,email,phone'), 'Customer profile retrieved.');
    }

    public function bookings(Request $request): JsonResponse
    {
        $customer = $request->user()->customer;
        if (! $customer) {
            return $this->fail('Customer profile not found.', 404);
        }

        $bookings = $customer->bookings()->with(['serviceCategory', 'assignedWorker', 'payment'])->latest()->paginate(15);

        return $this->paginated($bookings, BookingResource::collection($bookings), 'Customer bookings retrieved.');
    }
}
