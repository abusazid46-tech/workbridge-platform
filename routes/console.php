<?php

use App\Models\Job;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    Job::where('status', Job::STATUS_ACTIVE)
        ->whereNotNull('application_deadline')
        ->whereDate('application_deadline', '<', now()->toDateString())
        ->update(['status' => Job::STATUS_CLOSED]);
})->daily()->name('close-expired-job-vacancies')->withoutOverlapping();
