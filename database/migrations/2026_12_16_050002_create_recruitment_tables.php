<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('icon', 80)->nullable();
            $table->text('description')->nullable();
            $table->decimal('base_half_day_rate', 10, 2)->default(500.00);
            $table->decimal('base_full_day_rate', 10, 2)->default(900.00);
            $table->decimal('service_charge_percent', 5, 2)->default(5.00);
            $table->decimal('booking_fee_amount', 10, 2)->default(25.00);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->string('category_type', 20)->default('both')->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('job_seekers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('headline')->nullable();
            $table->text('summary')->nullable();
            $table->unsignedSmallInteger('total_experience_years')->default(0);
            $table->string('highest_qualification', 150)->nullable();
            $table->string('current_location', 120)->nullable()->index();
            $table->string('preferred_locations')->nullable();
            $table->decimal('expected_salary_min', 12, 2)->nullable();
            $table->decimal('expected_salary_max', 12, 2)->nullable();
            $table->string('cv_path')->nullable();
            $table->string('cv_original_name')->nullable();
            $table->json('certifications_json')->nullable();
            $table->boolean('is_available_for_hire')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('job_seeker_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_seeker_id')->constrained('job_seekers')->cascadeOnDelete();
            $table->string('institution');
            $table->string('degree');
            $table->string('field_of_study')->nullable();
            $table->unsignedSmallInteger('start_year')->nullable();
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->string('grade', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('job_seeker_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_seeker_id')->constrained('job_seekers')->cascadeOnDelete();
            $table->string('company_name');
            $table->string('job_title');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('job_seeker_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_seeker_id')->constrained('job_seekers')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->string('proficiency', 30)->default('intermediate');
            $table->timestamps();
            $table->unique(['job_seeker_id', 'skill_id']);
        });

        Schema::create('employers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('company_name');
            $table->string('slug')->unique();
            $table->string('industry', 120)->nullable()->index();
            $table->string('company_size', 50)->nullable();
            $table->string('website')->nullable();
            $table->string('registration_number', 100)->nullable();
            $table->string('tax_id', 100)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->string('contact_email', 150)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->string('state', 100)->nullable();
            $table->string('country', 100)->default('India');
            $table->text('description')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('verification_status', 30)->default('pending')->index();
            $table->text('verification_notes')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('employer_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_id')->constrained('employers')->cascadeOnDelete();
            $table->string('document_type', 80);
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('verification_status', 30)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_id')->constrained('employers')->cascadeOnDelete();
            $table->foreignId('service_category_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('company_name_snapshot');
            $table->string('category_name', 120)->index();
            $table->longText('description');
            $table->text('required_qualifications')->nullable();
            $table->unsignedSmallInteger('experience_min_years')->default(0);
            $table->unsignedSmallInteger('experience_max_years')->nullable();
            $table->decimal('salary_min', 12, 2)->nullable();
            $table->decimal('salary_max', 12, 2)->nullable();
            $table->string('salary_currency', 10)->default('INR');
            $table->string('salary_period', 20)->default('monthly');
            $table->string('employment_type', 30)->default('full_time')->index();
            $table->unsignedSmallInteger('vacancies_count')->default(1);
            $table->string('location_city', 100)->index();
            $table->string('location_state', 100)->nullable();
            $table->string('location_country', 100)->default('India');
            $table->string('work_mode', 20)->default('onsite')->index();
            $table->date('application_deadline')->nullable()->index();
            $table->string('status', 20)->default('active')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'work_mode', 'employment_type']);
        });

        Schema::create('job_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['job_id', 'skill_id']);
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('job_seeker_id')->constrained('job_seekers')->cascadeOnDelete();
            $table->string('cv_path');
            $table->string('cv_original_name')->nullable();
            $table->text('cover_letter')->nullable();
            $table->string('status', 40)->default('Applied')->index();
            $table->text('employer_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('applied_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['job_id', 'job_seeker_id']);
        });

        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained('job_applications')->cascadeOnDelete();
            $table->foreignId('scheduled_by')->constrained('users')->cascadeOnDelete();
            $table->dateTime('scheduled_at')->index();
            $table->string('mode', 30)->default('video');
            $table->string('location_or_link')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('scheduled')->index();
            $table->timestamps();
        });

        Schema::create('employment_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->unique()->constrained('job_applications')->cascadeOnDelete();
            $table->decimal('offered_salary', 12, 2);
            $table->string('salary_currency', 10)->default('INR');
            $table->date('joining_date')->nullable();
            $table->text('offer_details')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employment_offers');
        Schema::dropIfExists('interviews');
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('job_skills');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('employer_documents');
        Schema::dropIfExists('employers');
        Schema::dropIfExists('job_seeker_skills');
        Schema::dropIfExists('job_seeker_experiences');
        Schema::dropIfExists('job_seeker_educations');
        Schema::dropIfExists('job_seekers');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('service_categories');
    }
};
