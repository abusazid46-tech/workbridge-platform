<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('service_categories', 'image_path')) {
                $table->string('image_path')->nullable()->after('icon');
            }
        });

        Schema::table('service_bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('service_bookings', 'service_title')) {
                $table->string('service_title', 180)->nullable()->after('assigned_worker_id');
            }
            if (! Schema::hasColumn('service_bookings', 'additional_instructions')) {
                $table->text('additional_instructions')->nullable()->after('work_description');
            }
            if (! Schema::hasColumn('service_bookings', 'completion_notes')) {
                $table->text('completion_notes')->nullable()->after('additional_instructions');
            }
            if (! Schema::hasColumn('service_bookings', 'customer_confirmed_at')) {
                $table->timestamp('customer_confirmed_at')->nullable()->after('completed_at');
            }
        });

        Schema::create('booking_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_booking_id')->constrained('service_bookings')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
        });

        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('label', 60)->default('Home');
            $table->string('address_line');
            $table->string('city', 100);
            $table->string('state', 100)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('saved_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_seeker_id')->constrained('job_seekers')->cascadeOnDelete();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['job_seeker_id', 'job_id']);
        });

        Schema::create('cms_contents', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('title', 200);
            $table->longText('body')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_contents');
        Schema::dropIfExists('saved_jobs');
        Schema::dropIfExists('customer_addresses');
        Schema::dropIfExists('booking_photos');

        Schema::table('service_bookings', function (Blueprint $table) {
            $table->dropColumn(['service_title', 'additional_instructions', 'completion_notes', 'customer_confirmed_at']);
        });

        Schema::table('service_categories', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
