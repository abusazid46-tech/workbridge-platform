<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Employer;
use App\Models\Job;
use App\Models\Review;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;
use App\Models\Worker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        $featuredJobs = Job::open()->with('employer')->where('is_featured', true)->latest('published_at')->take(6)->get();
        $latestJobs = Job::open()->with('employer')->latest('published_at')->take(6)->get();
        $categories = ServiceCategory::active()
            ->withCount(['workers' => fn ($q) => $q->where('verification_status', Worker::VERIFICATION_VERIFIED)->where('is_available', true)])
            ->orderBy('sort_order')
            ->take(12)
            ->get();

        $featuredWorkers = Worker::with('serviceCategory')
            ->where('verification_status', Worker::VERIFICATION_VERIFIED)
            ->where('is_available', true)
            ->orderByDesc('is_featured')
            ->orderByDesc('average_rating')
            ->take(6)
            ->get();

        $testimonials = Review::with(['customer.user', 'worker.serviceCategory'])
            ->where('is_approved', true)
            ->whereNotNull('comment')
            ->latest()
            ->take(6)
            ->get();

        $stats = [
            'active_jobs' => Job::open()->count(),
            'verified_employers' => Employer::where('verification_status', Employer::VERIFICATION_VERIFIED)->count(),
            'verified_workers' => Worker::where('verification_status', Worker::VERIFICATION_VERIFIED)->count(),
            'completed_bookings' => ServiceBooking::where('status', ServiceBooking::STATUS_COMPLETED)->count(),
        ];

        return view('public.home', compact('featuredJobs', 'latestJobs', 'categories', 'featuredWorkers', 'testimonials', 'stats'));
    }

    public function jobs(Request $request): View
    {
        $query = Job::open()->with(['employer', 'skills']);

        if ($keyword = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('company_name_snapshot', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        if ($location = trim((string) $request->input('location'))) {
            $query->where(function ($q) use ($location) {
                $q->where('location_city', 'like', "%{$location}%")
                    ->orWhere('location_state', 'like', "%{$location}%");
            });
        }

        if ($category = $request->input('category')) {
            $query->where(function ($q) use ($category) {
                $q->where('service_category_id', $category)
                    ->orWhere('category_name', $category);
            });
        }

        if ($salaryMin = $request->input('salary_min')) {
            $query->where(function ($q) use ($salaryMin) {
                $q->where('salary_max', '>=', (float) $salaryMin)
                    ->orWhere('salary_min', '>=', (float) $salaryMin);
            });
        }

        if ($exp = $request->input('experience')) {
            $query->where('experience_min_years', '<=', (int) $exp);
        }

        if ($type = $request->input('employment_type')) {
            $query->where('employment_type', $type);
        }

        if ($workMode = $request->input('work_mode')) {
            $query->where('work_mode', $workMode);
        }

        if ($days = $request->input('date_posted')) {
            $query->where('created_at', '>=', now()->subDays((int) $days));
        }

        match ($request->input('sort')) {
            'salary_desc' => $query->orderByDesc('salary_max'),
            'deadline' => $query->orderBy('application_deadline'),
            default => $query->latest('published_at')->latest('id'),
        };

        $jobs = $query->paginate(12)->withQueryString();
        $categories = ServiceCategory::active()->orderBy('sort_order')->get();

        return view('public.jobs.index', compact('jobs', 'categories'));
    }

    public function showJob(Job $job): View
    {
        $job->load(['employer', 'skills', 'serviceCategory']);
        $hasApplied = false;

        if (auth()->check() && auth()->user()->jobSeeker) {
            $hasApplied = $job->applications()
                ->where('job_seeker_id', auth()->user()->jobSeeker->id)
                ->exists();
        }

        return view('public.jobs.show', compact('job', 'hasApplied'));
    }

    public function workers(Request $request): View
    {
        $hasApprovedReviews = Review::where('is_approved', true)->exists();

        $query = Worker::with(['serviceCategory', 'skills', 'serviceAreas'])
            ->where('verification_status', Worker::VERIFICATION_VERIFIED);

        if ($keyword = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($keyword) {
                $q->where('full_name', 'like', "%{$keyword}%")
                    ->orWhere('bio', 'like', "%{$keyword}%")
                    ->orWhere('qualifications', 'like', "%{$keyword}%")
                    ->orWhereHas('skills', fn ($sq) => $sq->where('name', 'like', "%{$keyword}%"));
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('service_category_id', $categoryId);
        }

        if ($city = trim((string) $request->input('city'))) {
            $query->where(function ($q) use ($city) {
                $q->where('primary_city', 'like', "%{$city}%")
                    ->orWhere('primary_state', 'like', "%{$city}%")
                    ->orWhereHas('serviceAreas', fn ($aq) => $aq->where('city', 'like', "%{$city}%")->orWhere('postal_code', 'like', "%{$city}%"));
            });
        }

        if ($minExp = $request->input('min_experience')) {
            $query->where('experience_years', '>=', (int) $minExp);
        }

        if ($hasApprovedReviews && ($minRating = $request->input('min_rating'))) {
            $query->where('total_reviews', '>', 0)
                ->where('average_rating', '>=', (float) $minRating);
        }

        if ($request->boolean('available_only')) {
            $query->where('is_available', true);
        }

        match ($request->input('sort')) {
            'experience' => $query->orderByDesc('experience_years'),
            'rate_asc' => $query->orderBy('half_day_rate'),
            'rate_desc' => $query->orderByDesc('half_day_rate'),
            default => $query->orderByDesc('average_rating')->orderByDesc('completed_bookings_count'),
        };

        $workers = $query->paginate(12)->withQueryString();
        $categories = ServiceCategory::active()->orderBy('sort_order')->get();

        return view('public.workers.index', compact('workers', 'categories', 'hasApprovedReviews'));
    }

    public function showWorker(Worker $worker): View
    {
        abort_if($worker->verification_status !== Worker::VERIFICATION_VERIFIED && ! auth()->user()?->hasRole('super_admin'), 404);

        $worker->load([
            'serviceCategory',
            'skills',
            'availabilities' => fn ($q) => $q->orderBy('day_of_week'),
            'serviceAreas',
            'documents' => fn ($q) => $q->where('verification_status', 'verified'),
            'reviews' => fn ($q) => $q->where('is_approved', true)->latest()->take(10),
        ]);

        return view('public.workers.show', compact('worker'));
    }

    public function categories(): View
    {
        $categories = ServiceCategory::active()->withCount(['workers' => fn ($q) => $q->where('verification_status', Worker::VERIFICATION_VERIFIED)])->orderBy('sort_order')->get();

        return view('public.categories', compact('categories'));
    }

    public function about(): View
    {
        return view('public.pages.about');
    }

    public function howItWorks(): View
    {
        return view('public.pages.how-it-works');
    }

    public function forEmployers(): View
    {
        return view('public.pages.for-employers');
    }

    public function forJobSeekers(): View
    {
        return view('public.pages.for-job-seekers');
    }

    public function forWorkers(): View
    {
        return view('public.pages.for-workers');
    }

    public function contact(): View
    {
        return view('public.pages.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        ContactMessage::create($validated);

        return back()->with('success', 'Thank you for contacting us. Your message has been received.');
    }

    public function faq(): View
    {
        return view('public.pages.faq');
    }

    public function privacy(): View
    {
        return view('public.pages.privacy');
    }

    public function terms(): View
    {
        return view('public.pages.terms');
    }

    public function refundPolicy(): View
    {
        return view('public.pages.refund-policy');
    }
}
