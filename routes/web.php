<?php

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\Admin\AvailabilityController as AdminAvailabilityController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\JobController as AdminJobController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ServiceCategoryController as AdminServiceCategoryController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VerificationController as AdminVerificationController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Customer\AddressController as CustomerAddressController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\Employer\ApplicantController as EmployerApplicantController;
use App\Http\Controllers\Employer\DashboardController as EmployerDashboardController;
use App\Http\Controllers\Employer\JobController as EmployerJobController;
use App\Http\Controllers\Employer\ProfileController as EmployerProfileController;
use App\Http\Controllers\JobSeeker\ApplicationController as JobSeekerApplicationController;
use App\Http\Controllers\JobSeeker\DashboardController as JobSeekerDashboardController;
use App\Http\Controllers\JobSeeker\ProfileController as JobSeekerProfileController;
use App\Http\Controllers\JobSeeker\SavedJobController as JobSeekerSavedJobController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\Worker\BookingController as WorkerBookingController;
use App\Http\Controllers\Worker\DashboardController as WorkerDashboardController;
use App\Http\Controllers\Worker\ProfileController as WorkerProfileController;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

// Public Website Routes
Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/jobs', [PublicSiteController::class, 'jobs'])->name('jobs.index');
Route::get('/jobs/{job:slug}', [PublicSiteController::class, 'showJob'])->name('jobs.show');
Route::get('/workers', [PublicSiteController::class, 'workers'])->name('workers.index');
Route::get('/workers/{worker}', [PublicSiteController::class, 'showWorker'])->name('workers.show');
Route::get('/service-categories', [PublicSiteController::class, 'categories'])->name('categories.index');
Route::get('/about-us', [PublicSiteController::class, 'about'])->name('pages.about');
Route::get('/how-it-works', [PublicSiteController::class, 'howItWorks'])->name('pages.how-it-works');
Route::get('/for-employers', [PublicSiteController::class, 'forEmployers'])->name('pages.for-employers');
Route::get('/for-job-seekers', [PublicSiteController::class, 'forJobSeekers'])->name('pages.for-job-seekers');
Route::get('/for-workers', [PublicSiteController::class, 'forWorkers'])->name('pages.for-workers');
Route::get('/contact-us', [PublicSiteController::class, 'contact'])->name('pages.contact');
Route::post('/contact-us', [PublicSiteController::class, 'submitContact'])->middleware('throttle:sensitive')->name('pages.contact.submit');
Route::get('/faq', [PublicSiteController::class, 'faq'])->name('pages.faq');
Route::get('/privacy-policy', [PublicSiteController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms-and-conditions', [PublicSiteController::class, 'terms'])->name('pages.terms');
Route::get('/refund-cancellation-policy', [PublicSiteController::class, 'refundPolicy'])->name('pages.refund');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:sensitive')->name('register.submit');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:sensitive')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:sensitive')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Authenticated Common Routes
Route::middleware(['auth', 'active.user'])->group(function () {
    Route::get('/dashboard', function () {
        return redirect()->route(auth()->user()->dashboardRouteName());
    })->name('dashboard');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/account/settings', [AccountSettingsController::class, 'edit'])->name('account.settings');
    Route::put('/account/settings', [AccountSettingsController::class, 'update'])->name('account.settings.update');
    Route::put('/account/password', [AccountSettingsController::class, 'updatePassword'])->name('account.password.update');

    // Authorized private document downloads
    Route::get('/documents/applications/{application}/cv', [DocumentDownloadController::class, 'applicationCv'])->name('documents.application-cv');
    Route::get('/documents/job-seekers/{jobSeeker}/cv', [DocumentDownloadController::class, 'jobSeekerCv'])->name('documents.job-seeker-cv');
    Route::get('/documents/employers/{document}', [DocumentDownloadController::class, 'employerDocument'])->name('documents.employer');
    Route::get('/documents/workers/{document}', [DocumentDownloadController::class, 'workerDocument'])->name('documents.worker');
    Route::get('/documents/booking-photos/{photo}', [DocumentDownloadController::class, 'bookingPhoto'])->name('documents.booking-photo');
});

// Job Seeker Portal
Route::middleware(['auth', 'active.user', 'role:' . Role::JOB_SEEKER])
    ->prefix('job-seeker')
    ->name('job-seeker.')
    ->group(function () {
        Route::get('/dashboard', [JobSeekerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [JobSeekerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [JobSeekerProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/education', [JobSeekerProfileController::class, 'storeEducation'])->name('profile.education.store');
        Route::delete('/profile/education/{education}', [JobSeekerProfileController::class, 'destroyEducation'])->name('profile.education.destroy');
        Route::post('/profile/experience', [JobSeekerProfileController::class, 'storeExperience'])->name('profile.experience.store');
        Route::delete('/profile/experience/{experience}', [JobSeekerProfileController::class, 'destroyExperience'])->name('profile.experience.destroy');

        Route::get('/applications', [JobSeekerApplicationController::class, 'index'])->name('applications.index');
        Route::post('/jobs/{job}/apply', [JobSeekerApplicationController::class, 'store'])->name('applications.store');
        Route::post('/applications/{application}/withdraw', [JobSeekerApplicationController::class, 'withdraw'])->name('applications.withdraw');
        Route::post('/offers/{offer}/respond', [JobSeekerApplicationController::class, 'respondOffer'])->name('offers.respond');
        Route::get('/saved-jobs', [JobSeekerSavedJobController::class, 'index'])->name('saved-jobs.index');
        Route::post('/saved-jobs/{job}/toggle', [JobSeekerSavedJobController::class, 'toggle'])->name('saved-jobs.toggle');
    });

// Employer Portal
Route::middleware(['auth', 'active.user', 'role:' . Role::EMPLOYER])
    ->prefix('employer')
    ->name('employer.')
    ->group(function () {
        Route::get('/dashboard', [EmployerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [EmployerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [EmployerProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/documents', [EmployerProfileController::class, 'uploadDocument'])->name('profile.documents.store');

        Route::resource('/jobs', EmployerJobController::class)->except(['show']);
        Route::patch('/jobs/{job}/status', [EmployerJobController::class, 'toggleStatus'])->name('jobs.toggle-status');

        Route::get('/applicants', [EmployerApplicantController::class, 'index'])->name('applicants.index');
        Route::patch('/applicants/{application}/status', [EmployerApplicantController::class, 'updateStatus'])->name('applicants.status');
        Route::post('/applicants/{application}/interview', [EmployerApplicantController::class, 'scheduleInterview'])->name('applicants.interview');
        Route::post('/applicants/{application}/offer', [EmployerApplicantController::class, 'issueOffer'])->name('applicants.offer');
        Route::get('/candidates', [EmployerApplicantController::class, 'candidates'])->name('candidates.index');
    });

// Worker / Technician Portal
Route::middleware(['auth', 'active.user', 'role:' . Role::WORKER])
    ->prefix('worker')
    ->name('worker.')
    ->group(function () {
        Route::get('/dashboard', [WorkerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [WorkerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [WorkerProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/availability', [WorkerProfileController::class, 'updateAvailability'])->name('profile.availability.update');
        Route::post('/profile/service-areas', [WorkerProfileController::class, 'storeServiceArea'])->name('profile.areas.store');
        Route::delete('/profile/service-areas/{area}', [WorkerProfileController::class, 'destroyServiceArea'])->name('profile.areas.destroy');
        Route::post('/profile/documents', [WorkerProfileController::class, 'uploadDocument'])->name('profile.documents.store');

        Route::get('/bookings', [WorkerBookingController::class, 'index'])->name('bookings.index');
        Route::post('/bookings/{booking}/respond', [WorkerBookingController::class, 'respond'])->name('bookings.respond');
        Route::patch('/bookings/{booking}/progress', [WorkerBookingController::class, 'updateProgress'])->name('bookings.progress');
        Route::get('/earnings', [WorkerBookingController::class, 'earnings'])->name('earnings.index');
    });

// Customer Portal
Route::middleware(['auth', 'active.user', 'role:' . Role::CUSTOMER])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {
        Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/bookings', [CustomerBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [CustomerBookingController::class, 'create'])->name('bookings.create');
        Route::get('/bookings/professionals', [CustomerBookingController::class, 'availableProfessionals'])->name('bookings.professionals');
        Route::post('/bookings', [CustomerBookingController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{booking}', [CustomerBookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/confirm-completion', [CustomerBookingController::class, 'confirmCompletion'])->name('bookings.confirm-completion');
        Route::post('/bookings/{booking}/cancel', [CustomerBookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/bookings/{booking}/review', [CustomerBookingController::class, 'storeReview'])->name('bookings.review');

        Route::get('/addresses', [CustomerAddressController::class, 'index'])->name('addresses.index');
        Route::post('/addresses', [CustomerAddressController::class, 'store'])->name('addresses.store');
        Route::delete('/addresses/{address}', [CustomerAddressController::class, 'destroy'])->name('addresses.destroy');
    });

// Super Admin Portal
Route::middleware(['auth', 'active.user', 'role:' . Role::SUPER_ADMIN])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus'])->name('users.status');
        Route::get('/users/export', [AdminUserController::class, 'exportCsv'])->name('users.export');

        Route::get('/verifications', [AdminVerificationController::class, 'index'])->name('verifications.index');
        Route::patch('/verifications/employers/{employer}', [AdminVerificationController::class, 'verifyEmployer'])->name('verifications.employer');
        Route::patch('/verifications/workers/{worker}', [AdminVerificationController::class, 'verifyWorker'])->name('verifications.worker');

        Route::get('/categories', [AdminServiceCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminServiceCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [AdminServiceCategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categories/{category}/toggle', [AdminServiceCategoryController::class, 'toggle'])->name('categories.toggle');

        Route::get('/jobs', [AdminJobController::class, 'index'])->name('jobs.index');
        Route::patch('/jobs/{job}', [AdminJobController::class, 'update'])->name('jobs.update');
        Route::delete('/jobs/{job}', [AdminJobController::class, 'destroy'])->name('jobs.destroy');

        Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::post('/bookings/{booking}/assign', [AdminBookingController::class, 'assignWorker'])->name('bookings.assign');
        Route::patch('/bookings/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('bookings.status');
        Route::get('/bookings/export', [AdminBookingController::class, 'exportCsv'])->name('bookings.export');

        Route::get('/availability', [AdminAvailabilityController::class, 'index'])->name('availability.index');
        Route::patch('/availability/workers/{worker}/toggle', [AdminAvailabilityController::class, 'toggleWorker'])->name('availability.toggle');
        Route::post('/availability/workers/{worker}/areas', [AdminAvailabilityController::class, 'storeServiceArea'])->name('availability.area.store');
        Route::delete('/availability/areas/{area}', [AdminAvailabilityController::class, 'destroyServiceArea'])->name('availability.area.destroy');

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');

        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{payment}/record-manual', [AdminPaymentController::class, 'recordManual'])->name('payments.manual');
        Route::post('/payments/{payment}/refund', [AdminPaymentController::class, 'refund'])->name('payments.refund');
        Route::post('/earnings/{earning}/settle', [AdminPaymentController::class, 'settleEarning'])->name('earnings.settle');

        Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [AdminSettingController::class, 'updateSettings'])->name('settings.update');
        Route::post('/cms', [AdminSettingController::class, 'storeCms'])->name('cms.store');
        Route::patch('/reviews/{review}/toggle', [AdminSettingController::class, 'toggleReview'])->name('reviews.toggle');
    });
