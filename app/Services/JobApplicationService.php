<?php

namespace App\Services;

use App\Models\EmploymentOffer;
use App\Models\Interview;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobSeeker;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobApplicationService
{
    public function __construct(
        private FileStorageService $fileStorage,
        private NotificationService $notifications
    ) {}

    public function apply(Job $job, JobSeeker $jobSeeker, ?string $coverLetter = null, ?UploadedFile $cvFile = null): JobApplication
    {
        if ($job->status !== Job::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'job' => 'This job vacancy is no longer accepting applications.',
            ]);
        }

        if ($job->application_deadline && $job->application_deadline->isPast()) {
            throw ValidationException::withMessages([
                'job' => 'The application deadline for this vacancy has passed.',
            ]);
        }

        return DB::transaction(function () use ($job, $jobSeeker, $coverLetter, $cvFile) {
            $alreadyApplied = JobApplication::withTrashed()
                ->where('job_id', $job->id)
                ->where('job_seeker_id', $jobSeeker->id)
                ->exists();

            if ($alreadyApplied) {
                throw ValidationException::withMessages([
                    'job' => 'You have already applied for this job vacancy.',
                ]);
            }

            $cvPath = $jobSeeker->cv_path;
            $cvName = $jobSeeker->cv_original_name;

            if ($cvFile) {
                $stored = $this->fileStorage->storePrivateDocument($cvFile, 'applications/cvs');
                $cvPath = $stored['file_path'];
                $cvName = $stored['original_name'];
            }

            if (! $cvPath) {
                throw ValidationException::withMessages([
                    'cv' => 'Please upload a PDF resume/CV or attach one in your Job Seeker profile before applying.',
                ]);
            }

            $application = JobApplication::create([
                'job_id' => $job->id,
                'job_seeker_id' => $jobSeeker->id,
                'cv_path' => $cvPath,
                'cv_original_name' => $cvName,
                'cover_letter' => $coverLetter,
                'status' => 'Applied',
                'applied_at' => now(),
            ]);

            if ($job->employer?->user) {
                $this->notifications->notifyUser(
                    $job->employer->user,
                    'New Job Application Received',
                    "{$jobSeeker->user->name} applied for {$job->title}.",
                    'application',
                    route('employer.applicants.index', ['job_id' => $job->id], false),
                    ['job_id' => $job->id, 'application_id' => $application->id]
                );
            }

            $this->notifications->notifyUser(
                $jobSeeker->user,
                'Application Submitted',
                "Your application for {$job->title} at {$job->company_name_snapshot} has been submitted.",
                'application',
                route('job-seeker.applications.index', [], false),
                ['job_id' => $job->id, 'application_id' => $application->id]
            );

            return $application;
        });
    }

    public function updateStatus(JobApplication $application, string $status, ?string $notes = null): JobApplication
    {
        if (! in_array($status, JobApplication::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Invalid application status.']);
        }

        return DB::transaction(function () use ($application, $status, $notes) {
            $application->update([
                'status' => $status,
                'employer_notes' => $notes ?? $application->employer_notes,
                'reviewed_at' => now(),
            ]);

            $seekerUser = $application->jobSeeker?->user;
            if ($seekerUser) {
                $this->notifications->notifyUser(
                    $seekerUser,
                    'Application Status Updated',
                    "Your application for {$application->job->title} is now marked as: {$status}.",
                    'application',
                    route('job-seeker.applications.index', [], false),
                    ['application_id' => $application->id, 'status' => $status]
                );
            }

            return $application->fresh();
        });
    }

    public function scheduleInterview(JobApplication $application, User $scheduler, array $data): Interview
    {
        return DB::transaction(function () use ($application, $scheduler, $data) {
            $interview = Interview::create([
                'job_application_id' => $application->id,
                'scheduled_by' => $scheduler->id,
                'scheduled_at' => $data['scheduled_at'],
                'mode' => $data['mode'],
                'location_or_link' => $data['location_or_link'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'scheduled',
            ]);

            $application->update([
                'status' => 'Interview Scheduled',
                'reviewed_at' => now(),
            ]);

            if ($application->jobSeeker?->user) {
                $this->notifications->notifyUser(
                    $application->jobSeeker->user,
                    'Interview Scheduled',
                    "An interview has been scheduled for {$application->job->title} on {$interview->scheduled_at->format('d M Y, h:i A')}.",
                    'interview',
                    route('job-seeker.applications.index', [], false),
                    ['interview_id' => $interview->id, 'application_id' => $application->id]
                );
            }

            return $interview;
        });
    }

    public function issueOffer(JobApplication $application, array $data): EmploymentOffer
    {
        return DB::transaction(function () use ($application, $data) {
            $offer = EmploymentOffer::updateOrCreate(
                ['job_application_id' => $application->id],
                [
                    'offered_salary' => $data['offered_salary'],
                    'salary_currency' => $data['salary_currency'] ?? 'INR',
                    'joining_date' => $data['joining_date'] ?? null,
                    'offer_details' => $data['offer_details'] ?? null,
                    'status' => 'pending',
                ]
            );

            $application->update([
                'status' => 'Selected',
                'reviewed_at' => now(),
            ]);

            if ($application->jobSeeker?->user) {
                $this->notifications->notifyUser(
                    $application->jobSeeker->user,
                    'Employment Offer Received',
                    "Congratulations! You received an employment offer for {$application->job->title}.",
                    'offer',
                    route('job-seeker.applications.index', [], false),
                    ['offer_id' => $offer->id, 'application_id' => $application->id]
                );
            }

            return $offer;
        });
    }
}
