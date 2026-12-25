<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ServiceCategory;
use App\Services\FileStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServiceCategoryController extends Controller
{
    public function index(): View
    {
        $categories = ServiceCategory::withCount(['workers', 'bookings'])->orderBy('sort_order')->paginate(15);

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request, FileStorageService $files): RedirectResponse
    {
        $validated = $this->validateCategory($request);
        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $files->storePublicMedia($request->file('image'), 'category-images');
        }

        $category = ServiceCategory::create($validated);
        AuditLog::record('admin.category.created', $category, null, $validated);

        return back()->with('success', 'Service category created.');
    }

    public function update(Request $request, ServiceCategory $category, FileStorageService $files): RedirectResponse
    {
        $validated = $this->validateCategory($request);
        $validated['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $oldPublic = $category->image_path && str_starts_with($category->image_path, 'category-images/') ? $category->image_path : null;
            $validated['image_path'] = $files->storePublicMedia($request->file('image'), 'category-images', $oldPublic);
        }

        $category->update($validated);
        AuditLog::record('admin.category.updated', $category, null, $validated);

        return back()->with('success', 'Service category updated.');
    }

    public function toggle(ServiceCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);
        AuditLog::record('admin.category.toggled', $category, null, ['is_active' => $category->is_active]);

        return back()->with('success', 'Category visibility updated.');
    }

    private function validateCategory(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'base_half_day_rate' => ['required', 'numeric', 'min:0'],
            'base_full_day_rate' => ['required', 'numeric', 'min:0'],
            'service_charge_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'booking_fee_amount' => ['required', 'numeric', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);
    }
}
