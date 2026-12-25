<?php

namespace App\Http\Controllers;

use App\Models\BookingPhoto;
use App\Models\EmployerDocument;
use App\Models\JobApplication;
use App\Models\JobSeeker;
use App\Models\Role;
use App\Models\WorkerDocument;
use App\Services\FileStorageService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    public function applicationCv(Request $request, JobApplication $application, FileStorageService $files): StreamedResponse
    {
        $this->authorize('view', $application);

        return $files->downloadPrivateDocument($application->cv_path, $application->cv_original_name);
    }

    public function jobSeekerCv(Request $request, JobSeeker $jobSeeker, FileStorageService $files): StreamedResponse
    {
        $user = $request->user();
        $allowed = $user->hasRole(Role::SUPER_ADMIN)
            || ($user->jobSeeker && $user->jobSeeker->id === $jobSeeker->id);

        abort_unless($allowed, 403, 'Unauthorized CV download.');
        abort_unless((bool) $jobSeeker->cv_path, 404, 'CV not uploaded.');

        return $files->downloadPrivateDocument($jobSeeker->cv_path, $jobSeeker->cv_original_name);
    }

    public function employerDocument(Request $request, EmployerDocument $document, FileStorageService $files): StreamedResponse
    {
        $user = $request->user();
        $allowed = $user->hasRole(Role::SUPER_ADMIN)
            || ($user->employer && $user->employer->id === $document->employer_id);

        abort_unless($allowed, 403, 'Unauthorized document access.');

        return $files->downloadPrivateDocument($document->file_path, $document->original_name);
    }

    public function workerDocument(Request $request, WorkerDocument $document, FileStorageService $files): StreamedResponse
    {
        $user = $request->user();
        $allowed = $user->hasRole(Role::SUPER_ADMIN)
            || ($user->worker && $user->worker->id === $document->worker_id);

        abort_unless($allowed, 403, 'Unauthorized document access.');

        return $files->downloadPrivateDocument($document->file_path, $document->original_name);
    }

    public function bookingPhoto(BookingPhoto $photo, FileStorageService $files): StreamedResponse
    {
        $this->authorize('view', $photo->booking);

        return $files->downloadPrivateDocument($photo->file_path, $photo->original_name);
    }
}
