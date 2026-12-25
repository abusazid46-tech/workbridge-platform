<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Role;
use App\Models\Skill;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JobRecruitmentTest extends TestCase
{
    public function test_employer_can_create_search_and_manage_job_and_job_seeker_can_apply_once(): void
    {
        Storage::fake('local');
        $this->seedCore();

        $employerUser = $this->createUserWithRole(Role::EMPLOYER);
        $seekerUser = $this->createUserWithRole(Role::JOB_SEEKER);
        $otherEmployer = $this->createUserWithRole(Role::EMPLOYER);
        $skill = Skill::firstOrFail();

        // Employer creates job
        $createRes = $this->actingAs($employerUser)->post('/employer/jobs', [
            'title' => 'Senior Solar Technician',
            'category_name' => 'Engineering',
            'description' => 'Install and maintain commercial solar inverter arrays.',
            'required_qualifications' => 'Diploma in Electrical Engineering',
            'experience_min_years' => 2,
            'salary_min' => 25000,
            'salary_max' => 40000,
            'salary_period' => 'monthly',
            'employment_type' => 'full_time',
            'vacancies_count' => 3,
            'location_city' => 'Guwahati',
            'work_mode' => 'onsite',
            'status' => 'active',
            'skills' => [$skill->id],
        ]);
        $createRes->assertRedirect(route('employer.jobs.index'));

        $job = Job::firstOrFail();

        // Other employer cannot edit (IDOR prevention)
        $this->actingAs($otherEmployer)->get("/employer/jobs/{$job->id}/edit")->assertForbidden();

        // Public job search filters work
        $this->get('/jobs?q=Solar&location=Guwahati&work_mode=onsite')
            ->assertOk()
            ->assertSee('Senior Solar Technician');

        // Job seeker applies with PDF CV
        $pdf = UploadedFile::fake()->create('resume.pdf', 200, 'application/pdf');
        $applyRes = $this->actingAs($seekerUser)->post("/job-seeker/jobs/{$job->id}/apply", [
            'cover_letter' => 'I have 3 years of solar inverter experience.',
            'cv' => $pdf,
        ]);
        $applyRes->assertRedirect(route('job-seeker.applications.index'));

        $application = JobApplication::firstOrFail();
        Storage::disk('local')->assertExists($application->cv_path);

        // Duplicate application is prevented
        $dupRes = $this->actingAs($seekerUser)->post("/job-seeker/jobs/{$job->id}/apply", [
            'cover_letter' => 'Applying again.',
            'cv' => UploadedFile::fake()->create('resume2.pdf', 150, 'application/pdf'),
        ]);
        $dupRes->assertSessionHasErrors('job');
        $this->assertEquals(1, JobApplication::count());

        // Employer shortlists, schedules interview, and issues offer
        $this->actingAs($employerUser)->patch("/employer/applicants/{$application->id}/status", [
            'status' => 'Shortlisted',
            'employer_notes' => 'Strong match.',
        ])->assertRedirect();
        $this->assertEquals('Shortlisted', $application->fresh()->status);

        $this->actingAs($employerUser)->post("/employer/applicants/{$application->id}/interview", [
            'scheduled_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'mode' => 'video',
            'location_or_link' => 'https://meet.example.test/solar-1',
        ])->assertRedirect();
        $this->assertEquals('Interview Scheduled', $application->fresh()->status);

        $this->actingAs($employerUser)->post("/employer/applicants/{$application->id}/offer", [
            'offered_salary' => 35000,
            'joining_date' => now()->addDays(15)->toDateString(),
        ])->assertRedirect();
        $this->assertEquals('Selected', $application->fresh()->status);
        $this->assertDatabaseHas('employment_offers', [
            'job_application_id' => $application->id,
            'offered_salary' => 35000,
        ]);
    }
}
