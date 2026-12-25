<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Employer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployerController extends ApiController
{
    public function index(): JsonResponse
    {
        $employers = Employer::where('verification_status', Employer::VERIFICATION_VERIFIED)
            ->withCount('jobs')
            ->paginate(15);

        return $this->ok($employers, 'Verified employers retrieved.');
    }

    public function show(Employer $employer): JsonResponse
    {
        $employer->loadCount('jobs');

        return $this->ok($employer, 'Employer profile retrieved.');
    }

    public function profile(Request $request): JsonResponse
    {
        $employer = $request->user()->employer;
        if (! $employer) {
            return $this->fail('Employer profile not found.', 404);
        }

        return $this->ok($employer->load('documents'), 'Employer profile retrieved.');
    }
}
