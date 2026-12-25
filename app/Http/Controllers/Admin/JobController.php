<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Job;
use App\Models\JobApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobController extends Controller
{
    public function index(Request $request): View
    {
        $query = Job::with('employer')->withCount('applications');

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('company_name_snapshot', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $jobs = $query->latest()->paginate(15)->withQueryString();
        $recentApplications = JobApplication::with(['job', 'jobSeeker.user'])->latest('applied_at')->take(10)->get();

        return view('admin.jobs.index', compact('jobs', 'recentApplications'));
    }

    public function update(Request $request, Job $job): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([Job::STATUS_DRAFT, Job::STATUS_ACTIVE, Job::STATUS_PAUSED, Job::STATUS_CLOSED])],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $job->update([
            'status' => $validated['status'],
            'is_featured' => $request->boolean('is_featured'),
        ]);

        AuditLog::record('admin.job.updated', $job, null, $validated);

        return back()->with('success', 'Job vacancy updated by admin.');
    }

    public function destroy(Job $job): RedirectResponse
    {
        AuditLog::record('admin.job.deleted', $job);
        $job->delete();

        return back()->with('success', 'Job vacancy deleted.');
    }
}
