<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            if (! Schema::hasColumn('workers', 'qualifications')) {
                $table->string('qualifications', 255)->nullable()->after('experience_years');
            }
        });

        // Remove placeholder .local / dummy phone defaults without inventing synthetic contact details
        DB::table('system_settings')
            ->where('key', 'support_email')
            ->where('value', 'support@workbridge.local')
            ->update(['value' => '']);

        DB::table('system_settings')
            ->where('key', 'support_phone')
            ->where('value', '+91-000-000-0000')
            ->update(['value' => '']);
    }

    public function down(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            if (Schema::hasColumn('workers', 'qualifications')) {
                $table->dropColumn('qualifications');
            }
        });
    }
};
