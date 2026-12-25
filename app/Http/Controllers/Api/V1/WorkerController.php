<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\WorkerResource;
use App\Models\Worker;
use App\Models\WorkerAvailability;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkerController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Worker::with(['serviceCategory', 'skills'])
            ->where('verification_status', Worker::VERIFICATION_VERIFIED);

        if ($categoryId = $request->query('service_category_id')) {
            $query->where('service_category_id', $categoryId);
        }

        if ($city = trim((string) $request->query('city'))) {
            $query->where('primary_city', 'like', "%{$city}%");
        }

        if ($request->boolean('available_only')) {
            $query->where('is_available', true);
        }

        $workers = $query->orderByDesc('average_rating')->paginate(min((int) $request->query('per_page', 15), 50));

        return $this->paginated($workers, WorkerResource::collection($workers), 'Workers retrieved.');
    }

    public function show(Worker $worker): JsonResponse
    {
        abort_if($worker->verification_status !== Worker::VERIFICATION_VERIFIED, 404);

        return $this->ok(new WorkerResource($worker->load(['serviceCategory', 'skills'])), 'Worker details retrieved.');
    }

    public function updateAvailability(Request $request): JsonResponse
    {
        $worker = $request->user()->worker;
        if (! $worker) {
            return $this->fail('Worker profile not found.', 403);
        }

        $validated = $request->validate([
            'is_available' => ['required', 'boolean'],
            'days' => ['nullable', 'array'],
            'days.*.day_of_week' => ['required_with:days', 'integer', 'between:0,6'],
            'days.*.start_time' => ['required_with:days', 'date_format:H:i'],
            'days.*.end_time' => ['required_with:days', 'date_format:H:i'],
            'days.*.supports_half_day' => ['boolean'],
            'days.*.supports_full_day' => ['boolean'],
            'days.*.is_active' => ['boolean'],
        ]);

        $worker->update(['is_available' => $validated['is_available']]);

        if (! empty($validated['days'])) {
            foreach ($validated['days'] as $day) {
                WorkerAvailability::updateOrCreate(
                    ['worker_id' => $worker->id, 'day_of_week' => $day['day_of_week']],
                    [
                        'start_time' => $day['start_time'] . ':00',
                        'end_time' => $day['end_time'] . ':00',
                        'supports_half_day' => $day['supports_half_day'] ?? true,
                        'supports_full_day' => $day['supports_full_day'] ?? true,
                        'is_active' => $day['is_active'] ?? true,
                    ]
                );
            }
        }

        return $this->ok($worker->fresh('availabilities'), 'Worker availability updated.');
    }
}
