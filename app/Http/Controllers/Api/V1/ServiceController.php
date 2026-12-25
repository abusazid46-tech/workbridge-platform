<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\ServiceCategory;
use Illuminate\Http\JsonResponse;

class ServiceController extends ApiController
{
    public function categories(): JsonResponse
    {
        $categories = ServiceCategory::active()
            ->withCount(['workers' => fn ($q) => $q->where('verification_status', 'verified')])
            ->orderBy('sort_order')
            ->get();

        return $this->ok($categories, 'Service categories retrieved.');
    }

    public function showCategory(ServiceCategory $category): JsonResponse
    {
        abort_unless($category->is_active, 404);

        return $this->ok($category->loadCount('workers'), 'Service category retrieved.');
    }
}
