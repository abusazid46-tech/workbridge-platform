<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Worker;
use App\Models\WorkerServiceArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    public function index(Request $request): View
    {
        $workers = Worker::with(['serviceCategory', 'availabilities', 'serviceAreas'])
            ->when($request->input('q'), function ($q, $search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('primary_city', 'like', "%{$search}%");
            })
            ->orderBy('full_name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.availability.index', compact('workers'));
    }

    public function toggleWorker(Worker $worker): RedirectResponse
    {
        $worker->update(['is_available' => ! $worker->is_available]);
        AuditLog::record('admin.worker.availability_toggled', $worker, null, ['is_available' => $worker->is_available]);

        return back()->with('success', "Availability updated for {$worker->full_name}.");
    }

    public function storeServiceArea(Request $request, Worker $worker): RedirectResponse
    {
        $validated = $request->validate([
            'city' => ['required', 'string', 'max:100'],
            'area_name' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'radius_km' => ['required', 'integer', 'min:1', 'max:200'],
        ]);

        $worker->serviceAreas()->create($validated);
        AuditLog::record('admin.worker.service_area_added', $worker, null, $validated);

        return back()->with('success', "Service area added for {$worker->full_name}.");
    }

    public function destroyServiceArea(WorkerServiceArea $area): RedirectResponse
    {
        AuditLog::record('admin.worker.service_area_removed', $area);
        $area->delete();

        return back()->with('success', 'Service area removed.');
    }
}
