<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Employer;
use App\Models\Worker;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status', 'pending');

        $employers = Employer::with(['user', 'documents'])
            ->when($status !== 'all', fn ($q) => $q->where('verification_status', $status))
            ->latest()
            ->paginate(10, ['*'], 'employers_page');

        $workers = Worker::with(['user', 'serviceCategory', 'documents'])
            ->when($status !== 'all', fn ($q) => $q->where('verification_status', $status))
            ->latest()
            ->paginate(10, ['*'], 'workers_page');

        return view('admin.verifications.index', compact('employers', 'workers', 'status'));
    }

    public function verifyEmployer(Request $request, Employer $employer, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', Rule::in(['verified', 'rejected', 'pending'])],
            'verification_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $employer->update([
            'verification_status' => $validated['verification_status'],
            'verification_notes' => $validated['verification_notes'] ?? null,
            'verified_at' => $validated['verification_status'] === 'verified' ? now() : null,
            'verified_by' => $request->user()->id,
        ]);

        AuditLog::record('admin.employer.verification_updated', $employer, null, $validated);

        $notifications->notifyUser(
            $employer->user,
            'Employer Verification Update',
            "Your employer verification status is now: {$validated['verification_status']}.",
            'verification',
            route('employer.profile.edit', [], false)
        );

        return back()->with('success', "Employer marked as {$validated['verification_status']}.");
    }

    public function verifyWorker(Request $request, Worker $worker, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', Rule::in(['verified', 'rejected', 'pending'])],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $worker->update([
            'verification_status' => $validated['verification_status'],
            'is_featured' => $request->boolean('is_featured', $worker->is_featured),
            'verified_at' => $validated['verification_status'] === 'verified' ? now() : null,
            'verified_by' => $request->user()->id,
        ]);

        AuditLog::record('admin.worker.verification_updated', $worker, null, $validated);

        $notifications->notifyUser(
            $worker->user,
            'Worker Verification Update',
            "Your worker profile verification status is now: {$validated['verification_status']}.",
            'verification',
            route('worker.profile.edit', [], false)
        );

        return back()->with('success', "Worker marked as {$validated['verification_status']}.");
    }
}
