<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\EmployerDocument;
use App\Services\FileStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $employer = $user->employer()->with('documents')->firstOrCreate(
            ['user_id' => $user->id],
            ['company_name' => $user->name . ' Company', 'slug' => 'company-' . $user->id]
        );

        return view('employer.profile', compact('employer'));
    }

    public function update(Request $request, FileStorageService $files): RedirectResponse
    {
        $user = $request->user();
        $employer = $user->employer()->firstOrFail();

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:160'],
            'industry' => ['nullable', 'string', 'max:120'],
            'company_size' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'tax_id' => ['nullable', 'string', 'max:100'],
            'contact_person' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:4000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            $validated['logo_path'] = $files->storePublicMedia($request->file('logo'), 'employer-logos', $employer->logo_path);
        }

        $employer->update($validated);

        return back()->with('success', 'Company profile updated.');
    }

    public function uploadDocument(Request $request, FileStorageService $files): RedirectResponse
    {
        $employer = $request->user()->employer()->firstOrFail();

        $validated = $request->validate([
            'document_type' => ['required', 'string', 'max:80'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $stored = $files->storePrivateDocument($request->file('document'), 'employer-documents');

        EmployerDocument::create([
            'employer_id' => $employer->id,
            'document_type' => $validated['document_type'],
            'file_path' => $stored['file_path'],
            'original_name' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'verification_status' => 'pending',
        ]);

        return back()->with('success', 'Verification document uploaded.');
    }
}
