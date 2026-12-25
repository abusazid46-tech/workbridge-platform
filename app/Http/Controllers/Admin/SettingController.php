<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CmsContent;
use App\Models\ContactMessage;
use App\Models\Review;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = SystemSetting::orderBy('group')->orderBy('key')->get();
        $reviews = Review::with(['customer.user', 'worker', 'booking'])->latest()->paginate(10, ['*'], 'reviews_page');
        $messages = ContactMessage::latest()->paginate(10, ['*'], 'messages_page');
        $auditLogs = AuditLog::with('user')->latest('created_at')->take(25)->get();
        $cmsItems = CmsContent::orderBy('key')->get();

        return view('admin.settings.index', compact('settings', 'reviews', 'messages', 'auditLogs', 'cmsItems'));
    }

    public function storeCms(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:5000'],
        ]);

        CmsContent::updateOrCreate(
            ['key' => $validated['key']],
            [
                'title' => $validated['title'],
                'body' => $validated['body'] ?? null,
                'is_active' => true,
                'updated_by' => $request->user()->id,
            ]
        );

        AuditLog::record('admin.cms.updated', null, null, ['key' => $validated['key']]);

        return back()->with('success', 'CMS content block saved.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:1000'],
        ]);

        foreach ($validated['settings'] as $key => $value) {
            $setting = SystemSetting::where('key', $key)->first();
            if ($setting) {
                $setting->update(['value' => (string) $value]);
                cache()->forget("system_setting:{$key}");
            }
        }

        AuditLog::record('admin.settings.updated', null, null, ['keys' => array_keys($validated['settings'])]);

        return back()->with('success', 'Platform settings saved.');
    }

    public function toggleReview(Review $review): RedirectResponse
    {
        $review->update([
            'is_approved' => ! $review->is_approved,
            'moderated_by' => auth()->id(),
        ]);

        $worker = $review->worker;
        if ($worker) {
            $stats = Review::where('worker_id', $worker->id)->where('is_approved', true)
                ->selectRaw('COUNT(*) as total, AVG(rating) as avg_rating')
                ->first();
            $worker->update([
                'total_reviews' => (int) ($stats->total ?? 0),
                'average_rating' => round((float) ($stats->avg_rating ?? 0), 2),
            ]);
        }

        return back()->with('success', 'Review moderation status updated.');
    }
}
