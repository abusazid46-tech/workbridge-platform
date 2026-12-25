<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use App\Models\Skill;
use App\Models\WorkerAvailability;
use App\Models\WorkerDocument;
use App\Models\WorkerServiceArea;
use App\Services\FileStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $worker = $request->user()->worker()->with(['skills', 'availabilities', 'serviceAreas', 'documents'])->firstOrFail();
        $categories = ServiceCategory::active()->orderBy('sort_order')->get();
        $skills = Skill::where('is_active', true)->orderBy('name')->get();
        $availabilityByDay = $worker->availabilities->keyBy('day_of_week');

        return view('worker.profile', compact('worker', 'categories', 'skills', 'availabilityByDay'));
    }

    public function update(Request $request, FileStorageService $files): RedirectResponse
    {
        $worker = $request->user()->worker()->firstOrFail();

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:60'],
            'qualifications' => ['nullable', 'string', 'max:255'],
            'half_day_rate' => ['required', 'numeric', 'min:100', 'max:100000'],
            'full_day_rate' => ['required', 'numeric', 'min:100', 'max:200000'],
            'hourly_rate' => ['nullable', 'numeric', 'min:50', 'max:50000'],
            'primary_city' => ['required', 'string', 'max:100'],
            'primary_state' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'is_available' => ['nullable', 'boolean'],
            'skills' => ['nullable', 'array'],
            'skills.*' => ['exists:skills,id'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $data = collect($validated)->except(['skills', 'photo'])->all();
        $data['is_available'] = $request->boolean('is_available');

        if ($request->hasFile('photo')) {
            $data['profile_photo_path'] = $files->storePublicMedia(
                $request->file('photo'),
                'worker-photos',
                $worker->profile_photo_path
            );
        }

        $worker->update($data);
        $worker->skills()->sync($validated['skills'] ?? []);

        return back()->with('success', 'Worker profile updated.');
    }

    public function updateAvailability(Request $request): RedirectResponse
    {
        $worker = $request->user()->worker()->firstOrFail();

        $validated = $request->validate([
            'days' => ['required', 'array'],
            'days.*.is_active' => ['nullable', 'boolean'],
            'days.*.start_time' => ['required', 'date_format:H:i'],
            'days.*.end_time' => ['required', 'date_format:H:i'],
            'days.*.supports_half_day' => ['nullable', 'boolean'],
            'days.*.supports_full_day' => ['nullable', 'boolean'],
        ]);

        foreach ($validated['days'] as $day => $config) {
            $dayInt = (int) $day;
            if ($dayInt < 0 || $dayInt > 6) {
                continue;
            }

            WorkerAvailability::updateOrCreate(
                ['worker_id' => $worker->id, 'day_of_week' => $dayInt],
                [
                    'is_active' => ! empty($config['is_active']),
                    'start_time' => $config['start_time'] . ':00',
                    'end_time' => $config['end_time'] . ':00',
                    'supports_half_day' => ! empty($config['supports_half_day']),
                    'supports_full_day' => ! empty($config['supports_full_day']),
                ]
            );
        }

        return back()->with('success', 'Weekly availability schedule saved.');
    }

    public function storeServiceArea(Request $request): RedirectResponse
    {
        $worker = $request->user()->worker()->firstOrFail();

        $validated = $request->validate([
            'city' => ['required', 'string', 'max:100'],
            'area_name' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'radius_km' => ['required', 'integer', 'min:1', 'max:200'],
        ]);

        $worker->serviceAreas()->create($validated);

        return back()->with('success', 'Service area added.');
    }

    public function destroyServiceArea(Request $request, WorkerServiceArea $area): RedirectResponse
    {
        $worker = $request->user()->worker()->firstOrFail();
        abort_unless($area->worker_id === $worker->id, 403);
        $area->delete();

        return back()->with('success', 'Service area removed.');
    }

    public function uploadDocument(Request $request, FileStorageService $files): RedirectResponse
    {
        $worker = $request->user()->worker()->firstOrFail();

        $validated = $request->validate([
            'document_type' => ['required', 'string', 'max:60'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $stored = $files->storePrivateDocument($request->file('document'), 'worker-documents');

        WorkerDocument::create([
            'worker_id' => $worker->id,
            'document_type' => $validated['document_type'],
            'file_path' => $stored['file_path'],
            'original_name' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'verification_status' => 'pending',
        ]);

        return back()->with('success', 'Document uploaded for verification.');
    }
}
